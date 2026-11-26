<?php

namespace Modules\Translation\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * اجرای خودکار migrationهای اجرانشده‌ی ماژول (۲۰۲۶-۱۱-۱۵).
 *
 * چرا؟ روی هاست اشتراکی بدون SSH، تنها راه اجرای migration یا دکمه‌ی «به‌روزرسانی» ماژول است (که در فایل‌های
 * **هسته** است و با زیپ ماژول به‌روز نمی‌شود) یا یک cron دستی. نتیجه‌اش این بود که کاربر فایل‌ها را جایگزین
 * می‌کرد ولی جدول/ستون تازه ساخته نمی‌شد و بخش جدید کار نمی‌کرد.
 *
 * این کلاس فقط وقتی مدیر یک صفحه‌ی «زبان‌ها» را باز می‌کند اجرا می‌شود، فقط migrationهای **همین ماژول** را
 * می‌بیند، و هر فایل را حداکثر یک‌بار اجرا می‌کند (در جدول `migrations` ثبت می‌شود). هیچ‌وقت چیزی drop نمی‌کند.
 */
class TranslationSelfMigrate
{
    /** کلید قفل: جلوگیری از اجرای هم‌زمان در دو درخواست. */
    private const LOCK = 'translation_self_migrate_lock';

    /**
     * migrationهای اجرانشده‌ی ماژول (نام فایل بدون پسوند).
     *
     * @return array<int, string>
     */
    public static function pending(): array
    {
        if (! Schema::hasTable('migrations')) {
            return [];
        }
        $done = DB::table('migrations')->pluck('migration')->all();

        return array_values(array_diff(self::files(), $done));
    }

    /**
     * اجرای migrationهای اجرانشده. خروجی: نام آن‌هایی که اجرا شدند.
     *
     * @return array<int, string>
     */
    public static function run(): array
    {
        $pending = self::pending();
        if ($pending === []) {
            return [];
        }

        $lock = Cache::lock(self::LOCK, 60);
        if (! $lock->get()) {
            return []; // درخواست دیگری همین الان دارد اجرا می‌کند
        }

        $applied = [];
        try {
            $batch = (int) DB::table('migrations')->max('batch') + 1;
            foreach ($pending as $name) {
                $path = module_path('translation', 'Database/Migrations/' . $name . '.php');
                if (! is_file($path)) {
                    continue;
                }
                // هر migration این ماژول خودش با hasTable/hasColumn محافظت شده ⇒ اجرای دوباره بی‌خطر است
                (require $path)->up();
                DB::table('migrations')->insert(['migration' => $name, 'batch' => $batch]);
                $applied[] = $name;
            }
        } catch (\Throwable $e) {
            report($e);
        } finally {
            $lock->release();
        }

        return $applied;
    }

    /**
     * نام فایل همه‌ی migrationهای ماژول (مرتب بر اساس تاریخ نام).
     *
     * @return array<int, string>
     */
    private static function files(): array
    {
        $files = glob(module_path('translation', 'Database/Migrations') . '/*.php') ?: [];
        $names = array_map(fn ($f) => basename($f, '.php'), $files);
        sort($names);

        return $names;
    }
}
