<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Modules\ArtMentor\Support\LegacyWidgets;

/**
 * «تب‌بندی» و «آکاردئون» تودرتو — ۲۰۲۶-۱۲-۰۸.
 *
 * تب‌بندی/آکاردئون قدیمی متن هر تب را در `content.items[].content` داشت؛ نسخه‌ی تازه برای هر تب/آیتم
 * یک کانتینر واقعی دارد (`children`) تا هر ویجتی داخلش برود. این migration هر تب‌بندی/آکاردئون قدیمی
 * را در برگه‌ها/قالب‌ها/سربرگ و پاورقی (`pages.config`) و نوشته‌های آرت‌منتوری (`posts.builder_data`)
 * با همان ظاهر به شکل تازه می‌برد: متن هر تب ⇒ یک ویجت «متن» داخل کانتینر همان تب، رنگ/انحنا ⇒
 * کلیدهای استایل تازه. منطق فقط در `NestedWidgets::upgradeLegacy()` (از راه `LegacyWidgets`) است —
 * همان که رندرر لحظه‌ی رندر و ویرایشگر هنگام بارگذاری صدا می‌زنند.
 *
 * ایمنی برای سایت مشتری (RULES.md ۴.۱۱): پیش‌فیلتر رشته‌ای (فقط ردیف‌های دارای tabs/accordion)،
 * پشتیبان JSON اصلی هر ردیف در `storage/app/artmentor-backups/nested-widgets-2026-12-08/{table}-{id}.json`
 * قبل از بازنویسی، و قابل‌تکرار (بار دوم چیزی برای تبدیل نیست؛ پشتیبان موجود بازنویسی نمی‌شود).
 */
return new class extends Migration
{
    /**
     * تبدیل تب‌بندی/آکاردئون متنی به نسخه‌ی تودرتو.
     */
    public function up(): void
    {
        $pattern = '/"widget"\s*:\s*"(tabs|accordion)"/';
        $backupDir = storage_path('app/artmentor-backups/nested-widgets-2026-12-08');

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
     * برگشت خودکار ندارد (شکل قدیمی دیگر ویرایشگر ندارد)؛ نسخه‌ی اصلی هر ردیف در پوشه‌ی پشتیبان بالا است.
     */
    public function down(): void
    {
        // عمداً خالی
    }
};
