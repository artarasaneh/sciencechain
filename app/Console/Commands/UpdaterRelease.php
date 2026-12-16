<?php

namespace App\Console\Commands;

use App\Support\AppVersion;
use App\Updater\UpdatePackage;
use App\Updater\UpdatePaths;
use App\Updater\UpdateSignature;
use FilesystemIterator;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use ZipArchive;

/**
 * ساخت بسته‌ی زیپ امضاشده‌ی آپدیت از روی commit فعلی (HEAD) — روی سیستم
 * توسعه‌دهنده. بسته همیشه از یک کپی تمیز ساخته می‌شود (git archive)، نه از
 * پوشه‌ی کاری، تا فایل‌های commit‌نشده/محلی/dev وارد بسته نشوند:
 *
 *   git archive HEAD → composer install --no-dev → npm ci && npm run build
 *   → حذف مسیرهای توسعه/محافظت‌شده → مانیفست + هش → امضا → zip
 *
 * راهنمای کامل: docs/UPDATER.md
 */
class UpdaterRelease extends Command
{
    protected $signature = 'artacms:release
        {--from= : tag/commit انتشار قبلی، برای حذف فایل‌هایی که از آن به بعد پاک شده‌اند}
        {--delta : بسته‌ی کوچک: فقط فایل‌های تغییرکرده از --from (vendor فقط اگر composer.lock عوض شده)}
        {--min-version= : کمترین نسخه‌ای که این بسته رویش نصب می‌شود}
        {--key= : مسیر کلید خصوصی (پیش‌فرض ~/.artacms/update-signing.key)}
        {--output= : پوشه‌ی خروجی (پیش‌فرض storage/app/releases)}
        {--reuse-assets : به‌جای npm ci/build، public/build فعلی پوشه‌ی کاری کپی شود}
        {--allow-dirty : اجازه‌ی ساخت با تغییرات commit‌نشده (که داخل بسته نمی‌روند)}
        {--keep-build : پوشه‌ی موقت ساخت پاک نشود}';

    protected $description = 'ساخت بسته‌ی زیپ امضاشده‌ی آپدیت ArtaCMS از روی HEAD';

    /** پوشه‌هایی که روی سایت دقیقاً هم‌شکل بسته می‌شوند (فایل اضافه = حذف) */
    private const MIRROR_DIRS = ['vendor', 'public/build'];

    /**
     * @return int
     */
    public function handle(): int
    {
        try {
            return $this->build();
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
    }

    /**
     * @return int
     */
    private function build(): int
    {
        $version = AppVersion::current();
        if ($version === '0.0.0') {
            throw new RuntimeException('فایل VERSION معتبر نیست.');
        }

        $publicKey = (string) config('updater.public_key');
        if ($publicKey === '') {
            throw new RuntimeException('کلید عمومی در config/updater.php نیست — اول `php artisan artacms:keygen` را اجرا کنید.');
        }

        $secret = $this->secretKey();
        $this->ensureGitState($version);

        $output = $this->option('output') ?: storage_path('app/releases');
        $build  = $output . '/build-' . $version;
        File::deleteDirectory($build);
        File::ensureDirectoryExists($build);

        $this->info("ساخت بسته‌ی نسخه‌ی {$version} ...");

        // 🐛🔴 ۲۰۲۶-۱۱-۱۵: قبلاً این یک پایپ بود (`git archive … | tar -x`) و shell() فقط
        // وضعیت خروج **آخرین** دستور پایپ را می‌بیند، یعنی tar. اگر git archive وسط کار
        // می‌مرد، tar همان جریان ناقص را باز می‌کرد و موفق خارج می‌شد ⇒ «✓ استخراج HEAD»
        // روی یک درخت ناقص چاپ می‌شد. بار اول با شکست مرموز `npm run build`
        // («Could not resolve ../menus.js» در حالی که فایل در مخزن بود و پوشه‌ی sections
        // صفر فایل داشت) خودش را نشان داد — ولی سناریوی بدتر این بود که build موفق شود و
        // یک بسته‌ی **ناقص** روی سایت زنده نصب شود.
        // حالا دو مرحله‌ی جدا، هرکدام با وضعیت خروج واقعی خودش، به‌علاوه‌ی یک وارسی سلامت.
        $tar = $build . '.tar';
        @unlink($tar);
        $this->shell('git archive --format=tar -o ' . escapeshellarg($tar) . ' HEAD', base_path(), 120, 'استخراج HEAD (آرشیو)');
        $this->shell('tar -xf ' . escapeshellarg($tar) . ' -C ' . escapeshellarg($build), base_path(), 120, 'استخراج HEAD (بازکردن)');
        @unlink($tar);
        $this->assertExtracted($build);
        $this->shell('composer install --no-dev --optimize-autoloader --no-interaction --no-scripts --no-progress', $build, 1200, 'composer install --no-dev');

        if ($this->option('reuse-assets')) {
            if (! File::exists(public_path('build/manifest.json'))) {
                throw new RuntimeException('public/build/manifest.json در پوشه‌ی کاری نیست — اول npm run build.');
            }
            File::copyDirectory(public_path('build'), $build . '/public/build');
            $this->line('  ✓ public/build از پوشه‌ی کاری کپی شد');
        } else {
            $this->shell('npm ci --no-audit --no-fund', $build, 1800, 'npm ci');
            $this->shell('npm run build', $build, 1800, 'npm run build');
        }

        $files      = $this->collectFiles($build);
        $minVersion = $this->option('min-version') ?: null;
        $mirror     = self::MIRROR_DIRS;

        if ($this->option('delta')) {
            [$files, $mirror, $fromVersion] = $this->deltaOnly($files);
            // بسته‌ی delta فقط روی نسخه‌ی --from یا بالاتر درست است
            if ($minVersion === null || AppVersion::compare($fromVersion, $minVersion) > 0) {
                $minVersion = $fromVersion;
            }
        }

        $deleted = $this->deletedSince($files);

        $manifest = [
            'product'     => config('updater.product'),
            'version'     => $version,
            'min_version' => $minVersion,
            'php'         => $this->phpRequirement($build),
            'released_at' => now()->toIso8601String(),
            'notes'       => $this->changelogNotes($version),
            'mirror'      => $mirror,
            'files'       => $files,
            'deleted'     => $deleted,
        ];

        $json      = json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $signature = UpdateSignature::sign($json, $secret);
        if (! UpdateSignature::verify($json, $signature, $publicKey)) {
            throw new RuntimeException('کلید خصوصی با کلید عمومی config/updater.php جفت نیست — بسته ساخته نشد.');
        }

        $zipPath = $output . "/artacms-update-{$version}.zip";
        $this->writeZip($zipPath, $json, $signature, $build, array_keys($files));

        if (! $this->option('keep-build')) {
            File::deleteDirectory($build);
        }

        $this->newLine();
        $this->info('✓ بسته ساخته شد: ' . $zipPath);
        $this->line('  نوع: ' . ($this->option('delta') ? "delta (فقط روی {$minVersion} به بالا)" : 'کامل') . ' | فایل‌ها: ' . count($files) . ' | حذفی: ' . count($deleted) . ' | حجم: ' . round(filesize($zipPath) / 1048576, 1) . ' MB');
        if ($manifest['notes'] === []) {
            $this->warn("  ⚠️ در CHANGELOG.md بخشی برای [{$version}] پیدا نشد — بسته بدون یادداشت انتشار است.");
        }

        return self::SUCCESS;
    }

    /**
     * @return string
     */
    private function secretKey(): string
    {
        $path = $this->option('key') ?: UpdaterKeygen::defaultKeyPath();
        if (! File::exists($path)) {
            throw new RuntimeException("کلید خصوصی پیدا نشد: {$path}");
        }

        return trim(File::get($path));
    }

    /**
     * @param  string  $version
     * @return void
     */
    private function ensureGitState(string $version): void
    {
        $status = Process::path(base_path())->run('git status --porcelain');
        if (! $status->successful()) {
            throw new RuntimeException('اینجا یک مخزن git نیست؛ بسته فقط از روی یک commit ساخته می‌شود.');
        }

        if (trim($status->output()) !== '') {
            if (! $this->option('allow-dirty')) {
                throw new RuntimeException('تغییرات commit‌نشده وجود دارد — بسته از HEAD ساخته می‌شود و این تغییرات داخلش نمی‌روند. اول commit کنید (یا --allow-dirty).');
            }
            $this->warn('⚠️ تغییرات commit‌نشده داخل بسته نمی‌روند.');
        }

        $headVersion = Process::path(base_path())->run('git show HEAD:VERSION');
        if (trim($headVersion->output()) !== $version) {
            throw new RuntimeException("فایل VERSION در HEAD با نسخه‌ی پوشه‌ی کاری ({$version}) یکی نیست — VERSION را commit کنید.");
        }
    }

    /**
     * @param  string  $command
     * @param  string  $cwd
     * @param  int  $timeout
     * @param  string  $label
     * @return void
     */
    private function shell(string $command, string $cwd, int $timeout, string $label): void
    {
        $this->line("  … {$label}");
        $result = Process::path($cwd)->timeout($timeout)->run($command);

        if (! $result->successful()) {
            throw new RuntimeException("{$label} ناموفق بود:\n" . trim($result->errorOutput() ?: $result->output()));
        }
        $this->line("  ✓ {$label}");
    }

    /**
     * همه‌ی فایل‌های بسته با sha256 و اندازه — بدون مسیرهای توسعه و محافظت‌شده.
     *
     * @param  string  $build
     * @return array<string, array{sha256: string, size: int}>
     */
    private function collectFiles(string $build): array
    {
        $exclude = (array) config('updater.release_exclude', []);
        $include = (array) config('updater.release_include', []);
        $paths   = new UpdatePaths($build, $build . '/public', (array) config('updater.protected', []));
        $files   = [];
        $skipped = 0;

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($build, FilesystemIterator::SKIP_DOTS),
        );

        foreach ($iterator as $file) {
            $relative = UpdatePaths::fromFilesystem(substr($file->getPathname(), strlen($build) + 1));

            if ($file->isLink()) {
                $skipped++;
                continue;
            }
            // پوشه‌های VCS (مثلاً وقتی composer پکیجی را از source/git نصب کرده)
            if (preg_match('#(^|/)\.(git|svn|hg)(/|$)#', $relative) === 1) {
                continue;
            }
            // 🐛 ۲۰۲۶-۱۱-۱۵: آشغال‌های سیستم‌عامل. مک وقتی پوشه‌ی موقت build در Finder باز
            // باشد مدام .DS_Store می‌نویسد — بین لحظه‌ی محاسبه‌ی sha256 و لحظه‌ی زیپ‌شدن
            // تغییر می‌کردند و نصب روی سایت با «فایل .DS_Store با امضای بسته نمی‌خواند
            // (بسته خراب یا دستکاری‌شده است)» رد می‌شد. ۸ مورد در بسته‌ی ۰٫۹٫۱۰ بود.
            // در هر عمقی حذف می‌شوند (نه با fnmatch که از '/' رد نمی‌شود).
            if (preg_match('#(^|/)(\.DS_Store|Thumbs\.db|\._.+)$#', $relative) === 1) {
                continue;
            }
            if (! $file->isFile() || UpdatePaths::normalize($relative) === null) {
                continue;
            }
            if (UpdatePaths::matches($relative, $exclude) && ! in_array($relative, $include, true)) {
                continue;
            }
            if ($paths->isProtected($relative)) {
                continue;
            }

            $files[$relative] = [
                'sha256' => hash_file('sha256', $file->getPathname()),
                'size'   => $file->getSize(),
            ];
        }

        if ($skipped > 0) {
            $this->warn("  ⚠️ {$skipped} لینک نمادین نادیده گرفته شد.");
        }
        ksort($files);

        return $files;
    }

    /**
     * محدود کردن بسته به تغییرات --from..HEAD. public/build همیشه کامل (خروجی
     * build در git نیست)، vendor فقط اگر composer.lock عوض شده (آن‌وقت کامل).
     * پوشه‌ی هم‌شکلی که کامل داخل بسته نیست هرگز mirror نمی‌شود — وگرنه
     * کل محتوای آن روی سایت حذف می‌شد.
     *
     * @param  array<string, array{sha256: string, size: int}>  $files
     * @return array{0: array<string, array{sha256: string, size: int}>, 1: array<int, string>, 2: string}
     */
    private function deltaOnly(array $files): array
    {
        $from = $this->option('from');
        if (! $from) {
            throw new RuntimeException('--delta بدون --from معنی ندارد (تغییرات نسبت به کدام انتشار؟).');
        }

        $fromVersion = trim(Process::path(base_path())->run('git show ' . escapeshellarg($from . ':VERSION'))->output());
        if (! AppVersion::isValid($fromVersion)) {
            throw new RuntimeException("فایل VERSION در {$from} پیدا نشد — --from باید tag/commit یک انتشار نسخه‌دار باشد.");
        }

        $result = Process::path(base_path())->run(
            'git diff --no-renames --name-only --diff-filter=ACMRT ' . escapeshellarg($from) . ' HEAD'
        );
        if (! $result->successful()) {
            throw new RuntimeException("مرجع --from={$from} در git پیدا نشد.");
        }

        $changed = array_flip(array_filter(preg_split('/\r\n|\n|\r/', trim($result->output())) ?: []));
        $vendor  = isset($changed['composer.lock']);

        $delta = array_filter($files, fn ($meta, $path) => isset($changed[$path])
            || in_array($path, ['VERSION', 'CHANGELOG.md'], true)
            || str_starts_with($path, 'public/build/')
            || ($vendor && str_starts_with($path, 'vendor/')), ARRAY_FILTER_USE_BOTH);

        $mirror = $vendor ? self::MIRROR_DIRS : array_values(array_diff(self::MIRROR_DIRS, ['vendor']));

        return [$delta, $mirror, $fromVersion];
    }

    /**
     * فایل‌هایی که از انتشار قبلی (--from) تا HEAD در git پاک شده‌اند.
     *
     * @param  array<string, mixed>  $files
     * @return array<int, string>
     */
    private function deletedSince(array $files): array
    {
        $from = $this->option('from');
        if (! $from) {
            $this->warn('  ⚠️ --from داده نشد؛ فایل‌های پاک‌شده از کد، روی سایت مشتری باقی می‌مانند (به‌جز vendor و public/build).');

            return [];
        }

        $result = Process::path(base_path())->run(
            'git diff --no-renames --name-only --diff-filter=D ' . escapeshellarg($from) . ' HEAD'
        );
        if (! $result->successful()) {
            throw new RuntimeException("مرجع --from={$from} در git پیدا نشد.");
        }

        $exclude = (array) config('updater.release_exclude', []);
        $deleted = [];
        foreach (preg_split('/\r\n|\n|\r/', trim($result->output())) ?: [] as $path) {
            if ($path === '' || isset($files[$path]) || UpdatePaths::normalize($path) === null) {
                continue;
            }
            if (UpdatePaths::matches($path, $exclude) || UpdatePaths::matches($path, (array) config('updater.protected', []))) {
                continue;
            }
            $deleted[] = $path;
        }

        return $deleted;
    }

    /**
     * کمترین نسخه‌ی PHP از composer.json (مثلاً ^8.2 → 8.2).
     *
     * @param  string  $build
     * @return string|null
     */
    private function phpRequirement(string $build): ?string
    {
        $composer = json_decode((string) @file_get_contents($build . '/composer.json'), true);
        $php      = (string) ($composer['require']['php'] ?? '');

        return preg_match('/(\d+\.\d+(?:\.\d+)?)/', $php, $m) === 1 ? $m[1] : null;
    }

    /**
     * خطوط «- ...» زیر عنوان «## [X.Y.Z]» در CHANGELOG.md.
     *
     * @param  string  $version
     * @return array<int, string>
     */
    private function changelogNotes(string $version): array
    {
        $changelog = base_path('CHANGELOG.md');
        if (! File::exists($changelog)) {
            return [];
        }

        $notes   = [];
        $inside  = false;
        foreach (preg_split('/\r\n|\n|\r/', File::get($changelog)) ?: [] as $line) {
            if (str_starts_with($line, '## ')) {
                $inside = str_starts_with($line, '## [' . $version . ']');
                continue;
            }
            if ($inside && preg_match('/^\s*[-*]\s+(.+)$/u', $line, $m) === 1) {
                $notes[] = trim($m[1]);
            }
        }

        return $notes;
    }

    /**
     * @param  string  $zipPath
     * @param  string  $manifest
     * @param  string  $signature
     * @param  string  $build
     * @param  array<int, string>  $files
     * @return void
     */
    private function writeZip(string $zipPath, string $manifest, string $signature, string $build, array $files): void
    {
        @unlink($zipPath);

        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::EXCL) !== true) {
            throw new RuntimeException("ساخت فایل زیپ ممکن نشد: {$zipPath}");
        }

        $zip->addFromString(UpdatePackage::MANIFEST, $manifest);
        $zip->addFromString(UpdatePackage::SIGNATURE, $signature);
        foreach ($files as $relative) {
            $zip->addFile($build . '/' . $relative, UpdatePackage::FILES_PREFIX . $relative);
        }

        if (! $zip->close()) {
            throw new RuntimeException('نوشتن فایل زیپ کامل نشد.');
        }
    }

    /**
     * وارسی سلامت استخراج: چند مسیر که در هر نسخه‌ای باید باشند.
     *
     * استخراج ناقص قبلاً بی‌صدا رد می‌شد (توضیح بالای فراخوان). این وارسی ارزان است و
     * جلوی ساخته‌شدن بسته از یک درخت نصفه را می‌گیرد.
     */
    private function assertExtracted(string $build): void
    {
        foreach (['artisan', 'composer.json', 'package.json', 'app', 'resources', 'routes'] as $must) {
            if (! file_exists($build . '/' . $must)) {
                throw new RuntimeException("استخراج HEAD ناقص بود — «{$must}» در پوشه‌ی موقت نیست.");
            }
        }

        $tracked = (int) trim((string) shell_exec('cd ' . escapeshellarg(base_path()) . ' && git ls-files | wc -l'));
        $got = iterator_count(new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($build, FilesystemIterator::SKIP_DOTS)
        ));
        if ($tracked > 0 && $got < (int) ($tracked * 0.9)) {
            throw new RuntimeException("استخراج HEAD ناقص بود — {$got} فایل به‌جای ~{$tracked}.");
        }
    }
}
