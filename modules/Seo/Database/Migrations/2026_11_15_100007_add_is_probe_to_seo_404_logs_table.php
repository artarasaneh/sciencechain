<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ماژول سئو ‹ خطاهای ۴۰۴ (۲۰۲۶-۱۱-۱۵): جداکردن «اسکن ربات/هکر» از «لینک شکسته‌ی واقعی».
 *
 * چرا؟ روی سایت واقعی در یک روز ۵۶۴ ردیف ثبت شد که دوسومش اسکن دنبال فایل‌های بک‌دور بود
 * (`/llw.php`, `/wp-content/plugins/.../wp_filemanager.php`, …). چون ربات‌ها هر روز همان آدرس‌ها را
 * دوباره می‌زنند، «آخرین بازدید»شان همیشه تازه می‌ماند و با پر شدن سقف ۲٬۰۰۰ ردیفی،
 * ۴۰۴های واقعیِ کم‌بازدید حذف می‌شدند. افزایشی و قابل‌تکرار (RULES.md ۴.۱۱).
 */
return new class extends Migration
{
    /**
     * افزودن ستون + پرکردن مقدار برای ردیف‌های موجود.
     */
    public function up(): void
    {
        if (! Schema::hasTable('seo_404_logs')) {
            return;
        }
        if (! Schema::hasColumn('seo_404_logs', 'is_probe')) {
            Schema::table('seo_404_logs', function (Blueprint $table) {
                $table->boolean('is_probe')->default(false)->after('path_hash')->index()->comment('اسکن خودکار ربات/هکر، نه لینک شکسته‌ی واقعی');
            });
            // ردیف‌های قبلی هم دسته‌بندی شوند (لاگ موجود کاربر همین الان پر از اسکن است)
            foreach (\Modules\Seo\Models\Seo404Log::query()->select(['id', 'path'])->cursor() as $row) {
                if (\Modules\Seo\Support\RedirectService::isProbe($row->path)) {
                    \Modules\Seo\Models\Seo404Log::whereKey($row->id)->update(['is_probe' => true]);
                }
            }
        }
    }

    /**
     * حذف ستون.
     */
    public function down(): void
    {
        if (! Schema::hasTable('seo_404_logs') || ! Schema::hasColumn('seo_404_logs', 'is_probe')) {
            return;
        }
        // ایندکس باید اول برداشته شود، وگرنه sqlite روی drop ستونِ ایندکس‌دار خطا می‌دهد
        Schema::table('seo_404_logs', function (Blueprint $table) {
            try {
                $table->dropIndex(['is_probe']);
            } catch (\Throwable) {
                // ایندکس از قبل نیست
            }
        });
        Schema::table('seo_404_logs', fn (Blueprint $table) => $table->dropColumn('is_probe'));
    }
};
