<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Modules\Seo\Models\Seo404Log;
use Modules\Seo\Support\RedirectService;

/**
 * دسته‌بندی دوباره‌ی ردیف‌های موجود لاگ ۴۰۴ با قاعده‌ی تازه‌ی «شبیه کد» (۲۰۲۶-۱۱-۲۱).
 *
 * چرا لازم است: ستون `is_probe` فقط موقع **ثبت** پر می‌شود، پس صدها ردیفی که از قبل در لاگ سایت
 * زنده نشسته‌اند (تکه‌های جاوااسکریپت ویجت «منوی ناوبری» که یک خزنده به‌جای لینک برداشته) همچنان
 * در تب «لینک شکسته‌ی واقعی» می‌مانند. این migration آن‌ها را به تب «اسکن ربات» می‌برد.
 *
 * فقط `is_probe` را از false به true می‌برد؛ هیچ ردیفی حذف نمی‌شود و هیچ‌چیز برعکس نمی‌شود.
 */
return new class extends Migration
{
    /**
     * دسته‌بندی دوباره.
     */
    public function up(): void
    {
        if (! Schema::hasTable('seo_404_logs') || ! Schema::hasColumn('seo_404_logs', 'is_probe')) {
            return;
        }

        $ids = [];
        Seo404Log::query()->where('is_probe', false)->select(['id', 'path'])
            ->chunkById(500, function ($rows) use (&$ids) {
                foreach ($rows as $row) {
                    if (RedirectService::looksLikeCode((string) $row->path)) {
                        $ids[] = $row->id;
                    }
                }
            });

        foreach (array_chunk($ids, 500) as $chunk) {
            Seo404Log::whereIn('id', $chunk)->update(['is_probe' => true]);
        }
    }

    /**
     * برگشت‌پذیر نیست: کدام ردیف قبلاً false بوده را نگه نمی‌داریم و اهمیتی هم ندارد
     * (دسته‌بندی فقط یک نما است، نه داده‌ی محتوایی).
     */
    public function down(): void
    {
        // no-op
    }
};
