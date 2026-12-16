<?php

namespace App\Updater;

use App\Models\SystemUpdate;
use App\Support\AppVersion;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;
use Throwable;
use ZipArchive;

/**
 * موتور آپدیت مرحله‌ای — بدون ترمینال، از داخل پنل ادمین، روی هاست اشتراکی.
 *
 * ترتیب مراحل (هر مرحله در یک یا چند درخواست کوتاه):
 *   prepare()  آپلود + اعتبارسنجی امضا/نسخه/مسیرها + بررسی دسترسی نوشتن
 *   start()    حالت تعمیر
 *   STAGING    استخراج فایل‌ها در پوشه‌ی موقت + چک هش هر فایل — سایت دست‌نخورده
 *   BACKING_UP پشتیبان SQL کامل دیتابیس
 *   SWAPPING   جایگذاری فایل‌ها با rename (سریع، در یک درخواست). نسخه‌ی قبلی هر
 *              فایل به پوشه‌ی پشتیبان منتقل و هر عمل در ژورنال ثبت می‌شود؛ هر
 *              خطا = برگشت کامل فایل‌ها از روی ژورنال
 *   MIGRATING  migrate --force با کد جدید (درخواست تازه)؛ خطا = برگشت فایل‌ها
 *   FINALIZING پاک‌سازی کش‌ها، خروج از حالت تعمیر، پاک‌سازی فایل‌های موقت
 *
 * داده‌ی سایت (دیتابیس، .env، storage، آپلودها) هرگز بازنویسی نمی‌شود؛ فقط
 * migrationهای جدید روی دیتابیس اجرا می‌شوند.
 */
class Updater
{
    private const JOURNAL = 'swap-journal.jsonl';

    /**
     * @param  UpdatePaths  $paths
     * @param  string|null  $publicKey  پیش‌فرض: config('updater.public_key')
     */
    public function __construct(
        private readonly UpdatePaths $paths,
        private readonly ?string $publicKey = null,
    ) {}

    /**
     * دریافت زیپ آپلودشده، اعتبارسنجی کامل و ساخت رکورد آپدیت آماده‌ی شروع.
     *
     * @param  string  $zipPath  مسیر موقت فایل آپلودشده
     * @param  int|null  $userId
     * @return SystemUpdate
     */
    public function prepare(string $zipPath, ?int $userId = null): SystemUpdate
    {
        if (SystemUpdate::whereIn('status', array_merge([SystemUpdate::READY], SystemUpdate::RUNNING))->exists()) {
            throw new RuntimeException('یک آپدیت دیگر آماده یا در حال اجراست؛ اول آن را تمام یا لغو کنید.');
        }

        $current = AppVersion::current($this->paths->basePath());
        $update  = SystemUpdate::create([
            'from_version' => $current,
            'to_version'   => '0.0.0',
            'status'       => SystemUpdate::READY,
            'user_id'      => $userId,
        ]);

        try {
            File::ensureDirectoryExists($update->workPath());
            if (! @copy($zipPath, $update->workPath('package.zip'))) {
                throw new RuntimeException('ذخیره‌ی فایل بسته در storage ممکن نشد (دسترسی نوشتن storage را بررسی کنید).');
            }

            $package = $this->openPackage($update);
            $this->preflight($package);

            $update->fill([
                'to_version' => $package->version(),
                'notes'      => $package->notes(),
                'file_count' => count($package->files()),
            ]);
            $update->appendLog("بسته‌ی نسخه‌ی {$package->version()} معتبر است (" . count($package->files()) . ' فایل، امضا تأیید شد).');
            $update->save();
        } catch (Throwable $e) {
            File::deleteDirectory($update->workPath());
            $update->delete();
            throw $e;
        }

        return $update;
    }

    /**
     * شروع آپدیت: حالت تعمیر و رفتن به مرحله‌ی استخراج.
     *
     * @param  SystemUpdate  $update
     * @return void
     */
    public function start(SystemUpdate $update): void
    {
        if ($update->status !== SystemUpdate::READY) {
            throw new RuntimeException('این آپدیت در وضعیت شروع نیست.');
        }

        if (config('updater.maintenance')) {
            Artisan::call('down', ['--retry' => 60]);
            $update->appendLog('سایت به حالت تعمیر رفت.');
        }

        $update->fill([
            'status'     => SystemUpdate::STAGING,
            'cursor'     => ['index' => 0],
            'started_at' => now(),
        ])->save();
    }

    /**
     * لغو آپدیتی که هنوز به سایت دست نزده (آماده/استخراج/پشتیبان).
     *
     * @param  SystemUpdate  $update
     * @return void
     */
    public function cancel(SystemUpdate $update): void
    {
        if (! in_array($update->status, [SystemUpdate::READY, SystemUpdate::STAGING, SystemUpdate::BACKING_UP], true)) {
            throw new RuntimeException('این آپدیت در این مرحله قابل لغو نیست.');
        }

        $this->fail($update, 'به درخواست مدیر لغو شد.');
    }

    /**
     * اجرای مرحله‌ی بعدی. فراخواننده (صفحه‌ی ادمین) تا done=true تکرار می‌کند.
     *
     * @param  SystemUpdate  $update
     * @return array{status: string, percent: int, done: bool, busy?: bool}
     */
    public function step(SystemUpdate $update): array
    {
        if (! $update->isRunning()) {
            return $this->progress($update);
        }

        $lock = fopen($update->workPath('step.lock'), 'c');
        if ($lock === false || ! flock($lock, LOCK_EX | LOCK_NB)) {
            return $this->progress($update) + ['busy' => true];
        }

        @set_time_limit(120);
        @ignore_user_abort(true);

        try {
            $update->refresh();
            $deadline = microtime(true) + (float) config('updater.step_seconds', 8);

            match ($update->status) {
                SystemUpdate::STAGING    => $this->guard($update, fn () => $this->stage($update, $deadline), false),
                SystemUpdate::BACKING_UP => $this->guard($update, fn () => $this->backup($update, $deadline), false),
                SystemUpdate::SWAPPING   => $this->guard($update, fn () => $this->swap($update), true),
                SystemUpdate::MIGRATING  => $this->guard($update, fn () => $this->migrate($update), true),
                SystemUpdate::FINALIZING => $this->finalize($update),
                default                  => null,
            };
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }

        return $this->progress($update->refresh());
    }

    /**
     * درصد و وضعیت برای نوار پیشرفت.
     *
     * @param  SystemUpdate  $update
     * @return array{status: string, percent: int, done: bool}
     */
    public function progress(SystemUpdate $update): array
    {
        $c = $update->cursor ?? [];

        $percent = match ($update->status) {
            SystemUpdate::READY      => 0,
            SystemUpdate::STAGING    => (int) (40 * (($c['index'] ?? 0) / max(1, $update->file_count))),
            SystemUpdate::BACKING_UP => 40 + (int) (20 * (($c['table'] ?? 0) / max(1, count($c['tables'] ?? [])))),
            SystemUpdate::SWAPPING   => 60,
            SystemUpdate::MIGRATING  => 80,
            SystemUpdate::FINALIZING => 95,
            default                  => 100,
        };

        return [
            'status'  => $update->status,
            'percent' => $percent,
            'done'    => ! $update->isRunning() && $update->status !== SystemUpdate::READY,
        ];
    }

    // ─── مراحل ────────────────────────────────────────────────────────────────

    /**
     * اجرای یک مرحله با مدیریت خطا: قبل از جایگذاری = شکست ساده (سایت
     * دست‌نخورده)، بعد از جایگذاری = برگشت فایل‌ها.
     *
     * @param  SystemUpdate  $update
     * @param  callable  $work
     * @param  bool  $afterSwap
     * @return void
     */
    private function guard(SystemUpdate $update, callable $work, bool $afterSwap): void
    {
        try {
            $work();
        } catch (Throwable $e) {
            report($e);
            $afterSwap ? $this->rollback($update, $e->getMessage()) : $this->fail($update, $e->getMessage());
        }
    }

    /**
     * STAGING — استخراج فایل‌های بسته در پوشه‌ی موقت با چک هش.
     *
     * @param  SystemUpdate  $update
     * @param  float  $deadline
     * @return void
     */
    private function stage(SystemUpdate $update, float $deadline): void
    {
        $package = $this->openPackage($update);
        $files   = $package->files();
        $paths   = array_keys($files);
        $index   = (int) ($update->cursor['index'] ?? 0);
        $staging = $update->workPath('staging');

        $zip = new ZipArchive();
        if ($zip->open($package->zipPath(), ZipArchive::RDONLY) !== true) {
            throw new RuntimeException('باز کردن بسته ممکن نشد.');
        }

        try {
            for (; $index < count($paths); $index++) {
                $relative = $paths[$index];

                if (! $this->paths->isProtected($relative)) {
                    $this->extractVerified($zip, $relative, $files[$relative], $staging . '/' . $relative);
                }

                if (microtime(true) >= $deadline) {
                    $index++;
                    break;
                }
            }
        } finally {
            $zip->close();
        }

        if ($index >= count($paths)) {
            $backup = new DatabaseBackup(DB::connection(), $this->dbBackupFile($update), (int) config('updater.backup_chunk_rows', 500));
            File::ensureDirectoryExists($update->workPath('backup'));
            $update->appendLog('همه‌ی فایل‌ها استخراج و هش‌ها تأیید شد. شروع پشتیبان دیتابیس...');
            $update->fill(['status' => SystemUpdate::BACKING_UP, 'cursor' => $backup->begin()])->save();

            return;
        }

        $update->fill(['cursor' => ['index' => $index]])->save();
    }

    /**
     * استخراج یک فایل از زیپ و تطبیق sha256/اندازه با مانیفست امضاشده.
     *
     * @param  ZipArchive  $zip
     * @param  string  $relative
     * @param  array{sha256: string, size: int}  $meta
     * @param  string  $destination
     * @return void
     */
    private function extractVerified(ZipArchive $zip, string $relative, array $meta, string $destination): void
    {
        $in = $zip->getStream(UpdatePackage::FILES_PREFIX . $relative);
        if ($in === false) {
            throw new RuntimeException("فایل {$relative} داخل بسته خوانده نشد.");
        }

        File::ensureDirectoryExists(dirname($destination));
        $out = fopen($destination, 'wb');
        if ($out === false) {
            fclose($in);
            throw new RuntimeException("نوشتن فایل موقت {$relative} ممکن نشد.");
        }

        $hash = hash_init('sha256');
        $size = 0;
        while (! feof($in)) {
            $chunk = fread($in, 1 << 16);
            if ($chunk === false) {
                break;
            }
            hash_update($hash, $chunk);
            $size += strlen($chunk);
            fwrite($out, $chunk);
        }
        fclose($in);
        fclose($out);

        if ($size !== $meta['size'] || ! hash_equals($meta['sha256'], hash_final($hash))) {
            throw new RuntimeException("فایل {$relative} با امضای بسته نمی‌خواند (بسته خراب یا دستکاری‌شده است).");
        }
    }

    /**
     * BACKING_UP — پشتیبان مرحله‌ای دیتابیس.
     *
     * @param  SystemUpdate  $update
     * @param  float  $deadline
     * @return void
     */
    private function backup(SystemUpdate $update, float $deadline): void
    {
        $backup = new DatabaseBackup(DB::connection(), $this->dbBackupFile($update), (int) config('updater.backup_chunk_rows', 500));
        $result = $backup->step($update->cursor, $deadline);

        if ($result['done']) {
            $update->appendLog('پشتیبان دیتابیس کامل شد (' . count($result['cursor']['tables']) . ' جدول، ' . $result['cursor']['rows'] . ' ردیف).');
            $update->fill(['status' => SystemUpdate::SWAPPING, 'cursor' => ['swap_started' => false]])->save();

            return;
        }

        $update->fill(['cursor' => $result['cursor']])->save();
    }

    /**
     * SWAPPING — جایگذاری همه‌ی فایل‌ها در یک درخواست، با ژورنال برای برگشت.
     * اگر درخواست قبلی وسط همین مرحله مرده باشد (swap_started)، به‌جای تکرار،
     * از روی ژورنال برمی‌گردد.
     *
     * @param  SystemUpdate  $update
     * @return void
     */
    private function swap(SystemUpdate $update): void
    {
        if ($update->cursor['swap_started'] ?? false) {
            throw new RuntimeException('جایگذاری فایل‌ها در درخواست قبلی نیمه‌کاره ماند.');
        }

        $update->fill(['cursor' => ['swap_started' => true]])->save();

        $package = $this->openPackage($update);
        $staging = $update->workPath('staging');
        $backup  = $update->workPath('backup/files');
        $journal = fopen($update->workPath(self::JOURNAL), 'ab');
        if ($journal === false) {
            throw new RuntimeException('ساخت ژورنال جایگذاری ممکن نشد.');
        }

        try {
            foreach (array_keys($package->files()) as $relative) {
                if ($this->paths->isProtected($relative)) {
                    continue;
                }

                $target  = $this->paths->target($relative);
                $existed = file_exists($target);

                // ژورنال همیشه قبل از عمل — اگر درخواست وسط کار بمیرد، برگشت
                // از روی وجود/نبودِ نسخه‌ی پشتیبان تصمیم می‌گیرد
                $this->journal($journal, ['op' => 'put', 'path' => $relative, 'existed' => $existed]);
                if ($existed) {
                    $this->move($target, $backup . '/' . $relative);
                }
                $this->move($staging . '/' . $relative, $target);
            }

            $files = $package->files();
            foreach (array_merge($package->deleted(), $this->mirrorLeftovers($package)) as $relative) {
                if (isset($files[$relative]) || $this->paths->isProtected($relative)) {
                    continue;
                }

                $target = $this->paths->target($relative);
                if (is_file($target)) {
                    $this->journal($journal, ['op' => 'delete', 'path' => $relative]);
                    $this->move($target, $backup . '/' . $relative);
                }
            }
        } finally {
            fclose($journal);
        }

        $this->clearBootstrapCache();
        $update->appendLog('فایل‌های نسخه‌ی ' . $update->to_version . ' جایگذاری شدند.');
        $update->fill(['status' => SystemUpdate::MIGRATING, 'cursor' => null])->save();
    }

    /**
     * فایل‌های پوشه‌های هم‌شکل (vendor، public/build) روی سایت که در بسته
     * نیستند — مثلاً پکیج حذف‌شده یا asset هش‌دار قدیمی Vite.
     *
     * @param  UpdatePackage  $package
     * @return array<int, string>
     */
    private function mirrorLeftovers(UpdatePackage $package): array
    {
        $files     = $package->files();
        $leftovers = [];

        foreach ($package->mirror() as $dir) {
            $root = $this->paths->target($dir);
            if (! is_dir($root) || $this->paths->isProtected($dir)) {
                continue;
            }

            // محافظ: پوشه‌ای که هیچ فایلی از آن در بسته نیست هرگز پاک‌سازی نمی‌شود
            $prefix = $dir . '/';
            if (! array_filter(array_keys($files), fn ($p) => str_starts_with($p, $prefix))) {
                continue;
            }

            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS),
            );
            foreach ($iterator as $file) {
                $relative = $dir . '/' . UpdatePaths::fromFilesystem(substr($file->getPathname(), strlen($root) + 1));
                if (! isset($files[$relative]) && ($file->isFile() || $file->isLink())) {
                    $leftovers[] = $relative;
                }
            }
        }

        return $leftovers;
    }

    /**
     * MIGRATING — فقط migrationهایی که روی همین سایت اجرا نشده‌اند.
     *
     * @param  SystemUpdate  $update
     * @return void
     */
    private function migrate(SystemUpdate $update): void
    {
        $code   = Artisan::call('migrate', ['--force' => true]);
        $output = trim(Artisan::output());

        $update->appendLog('اجرای migrationها:' . ($output !== '' ? "\n" . $output : ' (چیزی برای اجرا نبود)'));

        if ($code !== 0) {
            throw new RuntimeException('اجرای migrationها ناموفق بود.');
        }

        $update->fill(['status' => SystemUpdate::FINALIZING])->save();
    }

    /**
     * FINALIZING — پاک‌سازی کش‌ها، خروج از حالت تعمیر، حذف فایل‌های موقت.
     * خطای این مرحله آپدیت را برنمی‌گرداند (کد و دیتابیس از قبل کامل‌اند).
     *
     * @param  SystemUpdate  $update
     * @return void
     */
    private function finalize(SystemUpdate $update): void
    {
        try {
            Artisan::call('optimize:clear');
        } catch (Throwable $e) {
            report($e);
            $update->appendLog('⚠️ پاک‌سازی کش کامل نشد: ' . $e->getMessage());
        }

        $this->resetOpcache();
        $this->bringUp($update);

        File::deleteDirectory($update->workPath('staging'));
        @unlink($update->workPath('package.zip'));
        @unlink($update->workPath(self::JOURNAL));
        @unlink($update->workPath('step.lock'));
        $this->pruneOldBackups($update);

        $update->appendLog("آپدیت به نسخه‌ی {$update->to_version} با موفقیت تمام شد.");
        $update->fill(['status' => SystemUpdate::COMPLETED, 'finished_at' => now(), 'cursor' => null])->save();
    }

    // ─── شکست و برگشت ────────────────────────────────────────────────────────

    /**
     * شکست قبل از جایگذاری — هیچ فایلی از سایت عوض نشده.
     *
     * @param  SystemUpdate  $update
     * @param  string  $reason
     * @return void
     */
    private function fail(SystemUpdate $update, string $reason): void
    {
        $this->bringUp($update);
        File::deleteDirectory($update->workPath());

        $update->appendLog('❌ ' . $reason . ' — هیچ تغییری روی سایت اعمال نشد.');
        $update->fill([
            'status'      => SystemUpdate::FAILED,
            'error'       => $reason,
            'cursor'      => null,
            'finished_at' => now(),
        ])->save();
    }

    /**
     * برگشت فایل‌ها از روی ژورنال (به ترتیب معکوس). دیتابیس برگردانده نمی‌شود:
     * migrationها افزایشی‌اند و کد قبلی با ستون/جدول اضافه کار می‌کند؛ فایل
     * پشتیبان کامل دیتابیس برای بازگردانی دستی نگه داشته می‌شود.
     *
     * @param  SystemUpdate  $update
     * @param  string  $reason
     * @return void
     */
    private function rollback(SystemUpdate $update, string $reason): void
    {
        $restoreErrors = 0;
        $journalFile   = $update->workPath(self::JOURNAL);
        $lines         = is_file($journalFile) ? file($journalFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : [];
        $backup        = $update->workPath('backup/files');

        foreach (array_reverse($lines ?: []) as $line) {
            $entry = json_decode($line, true);
            if (! is_array($entry) || ! isset($entry['path'])) {
                continue;
            }

            $relative = (string) $entry['path'];
            $target   = $this->paths->target($relative);
            $saved    = $backup . '/' . $relative;
            $isPut    = ($entry['op'] ?? '') === 'put';

            try {
                if (is_file($saved)) {
                    // نسخه‌ی قبلی پشتیبان شده بود → فایل فعلی (جدید) کنار برود و قبلی برگردد
                    if (file_exists($target)) {
                        @unlink($target);
                    }
                    $this->move($saved, $target);
                } elseif ($isPut && ! ($entry['existed'] ?? false) && is_file($target)) {
                    // فایلی که قبلاً نبود و آپدیت ساخته بود
                    @unlink($target);
                }
                // در غیر این صورت عمل هنوز انجام نشده بود؛ فایل اصلی سر جایش است
            } catch (Throwable $e) {
                $restoreErrors++;
                report($e);
            }
        }

        $this->clearBootstrapCache();
        $this->resetOpcache();
        $this->bringUp($update);
        File::deleteDirectory($update->workPath('staging'));
        @unlink($journalFile);

        $message = '❌ ' . $reason . ' — فایل‌ها به نسخه‌ی ' . $update->from_version . ' برگشتند.';
        if ($restoreErrors > 0) {
            $message .= " ⚠️ {$restoreErrors} فایل برنگشت؛ از پشتیبان storage/app/updates/{$update->id}/backup/files دستی برگردانید.";
        }
        $message .= ' پشتیبان کامل دیتابیس قبل از آپدیت: storage/app/updates/' . $update->id . '/backup/database.sql';

        $update->appendLog($message);
        $update->fill([
            'status'      => SystemUpdate::ROLLED_BACK,
            'error'       => $reason,
            'cursor'      => null,
            'finished_at' => now(),
        ])->save();
    }

    // ─── ابزارها ──────────────────────────────────────────────────────────────

    /**
     * @param  SystemUpdate  $update
     * @return UpdatePackage
     */
    private function openPackage(SystemUpdate $update): UpdatePackage
    {
        return UpdatePackage::open(
            $update->workPath('package.zip'),
            $this->publicKey ?? (string) config('updater.public_key'),
            $update->from_version,
        );
    }

    /**
     * قبل از هر تغییری مطمئن شو همه‌ی مقصدها قابل نوشتن‌اند.
     *
     * @param  UpdatePackage  $package
     * @return void
     */
    private function preflight(UpdatePackage $package): void
    {
        $blocked = [];
        $checked = [];

        foreach (array_merge(array_keys($package->files()), $package->deleted()) as $relative) {
            if ($this->paths->isProtected($relative)) {
                continue;
            }

            $target = $this->paths->target($relative);
            if (file_exists($target) && ! is_writable($target)) {
                $blocked[] = $relative;
            }

            // نزدیک‌ترین پوشه‌ی موجود باید قابل نوشتن باشد (rename/ساخت فایل)
            $dir = dirname($target);
            while (! is_dir($dir) && $dir !== dirname($dir)) {
                $dir = dirname($dir);
            }
            if (! isset($checked[$dir])) {
                $checked[$dir] = true;
                if (! is_writable($dir)) {
                    $blocked[] = $dir;
                }
            }

            if (count($blocked) >= 5) {
                break;
            }
        }

        if ($blocked !== []) {
            throw new RuntimeException('PHP اجازه‌ی نوشتن این مسیرها را ندارد (از File Manager هاست دسترسی را ۷۵۵/۶۴۴ کنید): ' . implode('، ', $blocked));
        }
    }

    /**
     * جابه‌جایی فایل؛ اگر rename بین دو پارتیشن ممکن نبود، copy+unlink.
     *
     * @param  string  $from
     * @param  string  $to
     * @return void
     */
    private function move(string $from, string $to): void
    {
        File::ensureDirectoryExists(dirname($to));

        if (@rename($from, $to)) {
            return;
        }
        if (@copy($from, $to) && @unlink($from)) {
            return;
        }

        throw new RuntimeException('جابه‌جایی فایل ممکن نشد: ' . $to);
    }

    /**
     * @param  resource  $handle
     * @param  array<string, mixed>  $entry
     * @return void
     */
    private function journal($handle, array $entry): void
    {
        fwrite($handle, json_encode($entry, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n");
        fflush($handle);
    }

    /**
     * کش‌های bootstrap (لیست پکیج‌ها/سرویس‌ها/config/route) به کد قبلی اشاره
     * می‌کنند؛ لاراول در درخواست بعدی از روی کد جدید دوباره می‌سازدشان.
     *
     * @return void
     */
    private function clearBootstrapCache(): void
    {
        foreach (glob($this->paths->basePath() . '/bootstrap/cache/*.php') ?: [] as $file) {
            @unlink($file);
        }
    }

    /**
     * @return void
     */
    private function resetOpcache(): void
    {
        if (function_exists('opcache_reset')) {
            @opcache_reset();
        }
    }

    /**
     * @param  SystemUpdate  $update
     * @return void
     */
    private function bringUp(SystemUpdate $update): void
    {
        if (! config('updater.maintenance') || ! app()->maintenanceMode()->active()) {
            return;
        }

        try {
            Artisan::call('up');
            $update->appendLog('سایت از حالت تعمیر خارج شد.');
        } catch (Throwable $e) {
            report($e);
            $update->appendLog('⚠️ خروج از حالت تعمیر ناموفق بود؛ فایل‌های storage/framework/down و storage/framework/maintenance.php را از File Manager حذف کنید.');
        }
    }

    /**
     * @param  SystemUpdate  $update
     * @return string
     */
    private function dbBackupFile(SystemUpdate $update): string
    {
        return $update->workPath('backup/database.sql');
    }

    /**
     * فقط پشتیبان N آپدیت آخر (شامل همین) نگه داشته می‌شود — آپدیت‌های
     * برگشت‌خورده هم پشتیبان چندصدمگابایتی دارند و نباید روی هاست انباشته شوند.
     *
     * @param  SystemUpdate  $update
     * @return void
     */
    private function pruneOldBackups(SystemUpdate $update): void
    {
        $keep = max(1, (int) config('updater.keep_backups', 1));

        SystemUpdate::whereIn('status', [SystemUpdate::COMPLETED, SystemUpdate::ROLLED_BACK])
            ->where('id', '!=', $update->id)
            ->orderByDesc('id')
            ->skip($keep - 1)
            ->take(PHP_INT_MAX)
            ->pluck('id')
            ->each(fn ($id) => File::deleteDirectory(storage_path('app/updates/' . $id)));
    }
}
