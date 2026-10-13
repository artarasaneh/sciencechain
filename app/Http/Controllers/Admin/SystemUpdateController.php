<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SystemUpdate;
use App\Support\AppVersion;
use App\Updater\Updater;
use App\Updater\UpdatePaths;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

/**
 * صفحه‌ی «به‌روزرسانی سیستم» — آپلود زیپ امضاشده و اجرای مرحله‌ای آپدیت.
 * فقط super-admin. مسیرهای این کنترلر از حالت تعمیر مستثنا هستند
 * (bootstrap/app.php) تا آپدیت وسط حالت تعمیر ادامه پیدا کند.
 */
class SystemUpdateController extends Controller
{
    /**
     * @return Updater
     */
    private function updater(): Updater
    {
        return new Updater(UpdatePaths::forApp());
    }

    /**
     * @param  Request  $request
     * @return void
     */
    private function authorizeSuperAdmin(Request $request): void
    {
        abort_unless($request->user()?->hasRole('super-admin'), 403, 'فقط مدیر ارشد (super-admin) اجازه‌ی آپدیت سیستم را دارد.');
    }

    /**
     * @param  Request  $request
     * @return View
     */
    public function index(Request $request): View
    {
        $this->authorizeSuperAdmin($request);

        $active = SystemUpdate::whereIn('status', array_merge([SystemUpdate::READY], SystemUpdate::RUNNING))
            ->latest('id')
            ->first();

        return view('admin.updates.index', [
            'currentVersion' => AppVersion::current(),
            'active'         => $active,
            'history'        => SystemUpdate::latest('id')->limit(20)->get(),
            'requirements'   => $this->requirements(),
        ]);
    }

    /**
     * دریافت تکه‌ای فایل زیپ — بسته‌ی کامل ده‌ها مگابایت است و حد آپلود
     * بیشتر هاست‌های اشتراکی (upload_max_filesize) خیلی کمتر؛ مرورگر فایل را
     * به تکه‌های کوچک‌تر از آن حد می‌شکند و پشت سر هم می‌فرستد. با رسیدن
     * تکه‌ی آخر، بسته اعتبارسنجی می‌شود.
     *
     * @param  Request  $request
     * @return JsonResponse
     */
    public function upload(Request $request): JsonResponse
    {
        $this->authorizeSuperAdmin($request);

        $data = $request->validate([
            'upload_id' => ['required', 'string', 'regex:/^[a-zA-Z0-9]{16,64}$/'],
            'index'     => ['required', 'integer', 'min:0'],
            'total'     => ['required', 'integer', 'min:1', 'max:5000'],
            'chunk'     => ['required', 'file'],
        ], [
            'chunk.uploaded' => 'ارسال یک تکه از فایل ناموفق بود.',
        ]);

        $dir  = storage_path('app/updates/incoming');
        $part = $dir . '/' . $data['upload_id'] . '.part';
        $meta = $dir . '/' . $data['upload_id'] . '.json';
        $index = (int) $data['index'];
        $total = (int) $data['total'];

        if (! is_dir($dir) && ! @mkdir($dir, 0755, true)) {
            return response()->json(['message' => 'ساخت پوشه‌ی موقت در storage ممکن نشد (دسترسی نوشتن storage را بررسی کنید).'], 422);
        }

        if ($index === 0) {
            $this->cleanupIncoming($dir);
            @unlink($part);
        } else {
            $expected = (int) (json_decode((string) @file_get_contents($meta), true)['next'] ?? -1);
            if ($expected !== $index || $index >= $total) {
                return response()->json(['message' => 'ترتیب تکه‌های فایل به هم خورد؛ دوباره بارگذاری کنید.'], 422);
            }
        }

        $in  = fopen($request->file('chunk')->getRealPath(), 'rb');
        $out = fopen($part, 'ab');
        if ($in === false || $out === false) {
            return response()->json(['message' => 'ذخیره‌ی فایل در storage ممکن نشد.'], 422);
        }
        stream_copy_to_stream($in, $out);
        fclose($in);
        fclose($out);
        file_put_contents($meta, json_encode(['next' => $index + 1]));

        if ($index + 1 < $total) {
            return response()->json(['received' => $index + 1]);
        }

        try {
            $update = $this->updater()->prepare($part, $request->user()->id);
        } catch (Throwable $e) {
            report($e);

            return response()->json(['message' => $e->getMessage()], 422);
        } finally {
            @unlink($part);
            @unlink($meta);
        }

        session()->flash('success', "بسته‌ی نسخه‌ی {$update->to_version} بررسی و تأیید شد. برای شروع، دکمه‌ی «شروع به‌روزرسانی» را بزنید.");

        return response()->json(['done' => true]);
    }

    /**
     * پاک کردن تکه‌های نیمه‌کاره‌ی قدیمی‌تر از یک روز.
     *
     * @param  string  $dir
     * @return void
     */
    private function cleanupIncoming(string $dir): void
    {
        foreach (glob($dir . '/*') ?: [] as $file) {
            if (is_file($file) && filemtime($file) < time() - 86400) {
                @unlink($file);
            }
        }
    }

    /**
     * بزرگ‌ترین تکه‌ی امن برای این سرور (کمی کمتر از حد آپلود PHP، حداکثر ۸MB).
     *
     * @return int
     */
    public static function chunkBytes(): int
    {
        $limit = min(self::iniBytes('upload_max_filesize'), self::iniBytes('post_max_size'));

        return (int) max(256 * 1024, min(8 * 1024 * 1024, $limit * 0.8));
    }

    /**
     * @param  string  $key
     * @return int
     */
    private static function iniBytes(string $key): int
    {
        $value = trim((string) ini_get($key));
        if ($value === '' || $value === '0' || $value === '-1') {
            return PHP_INT_MAX;
        }

        $number = (float) $value;

        return (int) match (strtolower(substr($value, -1))) {
            'g'     => $number * 1024 ** 3,
            'm'     => $number * 1024 ** 2,
            'k'     => $number * 1024,
            default => $number,
        };
    }

    /**
     * @param  Request  $request
     * @param  SystemUpdate  $systemUpdate
     * @return JsonResponse
     */
    public function start(Request $request, SystemUpdate $systemUpdate): JsonResponse
    {
        $this->authorizeSuperAdmin($request);

        try {
            $this->updater()->start($systemUpdate);
        } catch (Throwable $e) {
            report($e);

            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json($this->state($systemUpdate->refresh()));
    }

    /**
     * @param  Request  $request
     * @param  SystemUpdate  $systemUpdate
     * @return JsonResponse
     */
    public function step(Request $request, SystemUpdate $systemUpdate): JsonResponse
    {
        $this->authorizeSuperAdmin($request);

        $progress = $this->updater()->step($systemUpdate);

        return response()->json($progress + $this->state($systemUpdate->refresh()));
    }

    /**
     * @param  Request  $request
     * @param  SystemUpdate  $systemUpdate
     * @return RedirectResponse
     */
    public function cancel(Request $request, SystemUpdate $systemUpdate): RedirectResponse
    {
        $this->authorizeSuperAdmin($request);

        try {
            $this->updater()->cancel($systemUpdate);
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'آپدیت لغو شد؛ هیچ تغییری روی سایت اعمال نشد.');
    }

    /**
     * دانلود پشتیبان SQL دیتابیسِ قبل از آپدیت.
     *
     * @param  Request  $request
     * @param  SystemUpdate  $systemUpdate
     * @return BinaryFileResponse
     */
    public function backup(Request $request, SystemUpdate $systemUpdate): BinaryFileResponse
    {
        $this->authorizeSuperAdmin($request);

        $file = $systemUpdate->workPath('backup/database.sql');
        abort_unless(is_file($file), 404, 'پشتیبان دیتابیس این آپدیت موجود نیست.');

        return response()->download($file, "artacms-backup-before-{$systemUpdate->to_version}.sql");
    }

    /**
     * وضعیت قابل نمایش برای صفحه.
     *
     * @param  SystemUpdate  $update
     * @return array<string, mixed>
     */
    private function state(SystemUpdate $update): array
    {
        return [
            'status'      => $update->status,
            'label'       => self::statusLabel($update->status),
            'log'         => $update->log,
            'error'       => $update->error,
            'running'     => $update->isRunning(),
            'has_backup'  => is_file($update->workPath('backup/database.sql')),
            'backup_url'  => route('admin.system-update.backup', $update),
        ];
    }

    /**
     * @param  string  $status
     * @return string
     */
    public static function statusLabel(string $status): string
    {
        return match ($status) {
            SystemUpdate::READY       => 'آماده‌ی شروع',
            SystemUpdate::STAGING     => 'استخراج و بررسی فایل‌ها',
            SystemUpdate::BACKING_UP  => 'پشتیبان‌گیری از دیتابیس',
            SystemUpdate::SWAPPING    => 'جایگذاری فایل‌های جدید',
            SystemUpdate::MIGRATING   => 'به‌روزرسانی دیتابیس',
            SystemUpdate::FINALIZING  => 'پاک‌سازی و پایان',
            SystemUpdate::COMPLETED   => 'انجام شد',
            SystemUpdate::FAILED      => 'ناموفق (بدون تغییر)',
            SystemUpdate::ROLLED_BACK => 'برگشت به نسخه‌ی قبل',
            default                   => $status,
        };
    }

    /**
     * پیش‌نیازهای سرور برای نمایش در صفحه.
     *
     * @return array<int, array{label: string, ok: bool, value: string}>
     */
    private function requirements(): array
    {
        return [
            ['label' => 'نسخه‌ی PHP', 'ok' => version_compare(PHP_VERSION, '8.2.0', '>='), 'value' => PHP_VERSION],
            ['label' => 'افزونه‌ی zip', 'ok' => class_exists(\ZipArchive::class), 'value' => class_exists(\ZipArchive::class) ? 'فعال' : 'غیرفعال'],
            ['label' => 'افزونه‌ی sodium (امضا)', 'ok' => function_exists('sodium_crypto_sign_verify_detached'), 'value' => function_exists('sodium_crypto_sign_verify_detached') ? 'فعال' : 'غیرفعال'],
            ['label' => 'کلید عمومی آپدیت', 'ok' => (string) config('updater.public_key') !== '', 'value' => (string) config('updater.public_key') !== '' ? 'تنظیم شده' : 'تنظیم نشده'],
            ['label' => 'حداکثر حجم آپلود', 'ok' => true, 'value' => ini_get('upload_max_filesize') . ' / ' . ini_get('post_max_size')],
            ['label' => 'دسترسی نوشتن storage', 'ok' => is_writable(storage_path('app')), 'value' => is_writable(storage_path('app')) ? 'دارد' : 'ندارد'],
        ];
    }
}
