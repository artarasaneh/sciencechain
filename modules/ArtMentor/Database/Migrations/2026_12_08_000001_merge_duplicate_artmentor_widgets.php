<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Modules\ArtMentor\Support\LegacyWidgets;

/**
 * ادغام ویجت‌های تکراری آرت‌منتور — ۲۰۲۶-۱۲-۰۸.
 *
 * ویجت‌های حذف‌شده از پنل «المان‌ها» (فهرست کامل: `LegacyWidgets::MAP`) در همه‌ی برگه‌ها/قالب‌ها/
 * سربرگ و پاورقی (`pages.config`) و نوشته‌های ساخته‌شده با آرت‌منتور (`posts.builder_data`) به ویجت
 * باقی‌مانده تبدیل می‌شوند. منطق تبدیل فقط در `LegacyWidgets` است (همان که رندرر هم صدا می‌زند).
 *
 * ایمنی برای سایت مشتری (RULES.md ۴.۱۱):
 *  - قبل از هر بازنویسی، JSON اصلی ردیف در `storage/app/artmentor-backups/widget-merge-2026-12-08/`
 *    ذخیره می‌شود (`{table}-{id}.json`) ⇒ برگشت دستیِ هر صفحه ممکن است؛
 *  - فقط ردیف‌هایی که واقعاً نوع قدیمی دارند خوانده/نوشته می‌شوند (پیش‌فیلتر رشته‌ای)؛
 *  - قابل‌تکرار است: بار دوم چیزی برای تبدیل نیست و پشتیبان موجود بازنویسی نمی‌شود؛
 *  - اگر این migration اجرا نشود یا بعداً دیتای قدیمی برسد، رندرر همان تبدیل را لحظه‌ی رندر انجام
 *    می‌دهد ⇒ سایت هرگز ویجت ناشناخته نشان نمی‌دهد.
 */
return new class extends Migration
{
    /**
     * تبدیل ویجت‌های قدیمی به ویجت باقی‌مانده.
     */
    public function up(): void
    {
        $pattern = '/"widget"\s*:\s*"(' . implode('|', array_map('preg_quote', array_keys(LegacyWidgets::MAP))) . ')"/';
        $backupDir = storage_path('app/artmentor-backups/widget-merge-2026-12-08');

        foreach ([['pages', 'config'], ['posts', 'builder_data']] as [$table, $column]) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $column)) {
                continue;
            }
            DB::table($table)->select('id', $column)->orderBy('id')->chunk(100, function ($rows) use ($table, $column, $pattern, $backupDir) {
                foreach ($rows as $row) {
                    $raw = $row->{$column};
                    if (! is_string($raw) || $raw === '' || ! preg_match($pattern, $raw)) {
                        continue;
                    }
                    $cfg = json_decode($raw, true);
                    if (! is_array($cfg)) {
                        continue;
                    }
                    $changed = 0;
                    $cfg = LegacyWidgets::upgradeTree($cfg, $changed);
                    if ($changed === 0) {
                        continue;
                    }
                    File::ensureDirectoryExists($backupDir);
                    $backup = $backupDir . '/' . $table . '-' . $row->id . '.json';
                    if (! File::exists($backup)) {
                        File::put($backup, $raw);
                    }
                    DB::table($table)->where('id', $row->id)->update([
                        $column => json_encode($cfg, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    ]);
                }
            });
        }
    }

    /**
     * برگشت خودکار ندارد: ویجت‌های قدیمی دیگر در کد نیستند. نسخه‌ی اصلی هر ردیف در پوشه‌ی پشتیبان بالا است.
     */
    public function down(): void
    {
        // عمداً خالی
    }
};
