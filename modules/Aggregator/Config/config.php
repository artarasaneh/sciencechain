<?php

return [
    /*
     * تعداد درخواست مجاز sync برای هر site_id در هر دقیقه
     */
    'sync_rate_limit_per_minute' => env('AGGREGATOR_SYNC_RATE_LIMIT', 60),

    /*
     * تعداد آیتم در هر صفحه هنگام pull کردن کاتالوگ از TouchVers
     */
    'bulk_import_per_page' => env('AGGREGATOR_BULK_IMPORT_PER_PAGE', 50),

    /*
     * تعداد تلاش مجدد job وارد کردن دسته‌ای در صورت شکست
     */
    'bulk_import_max_tries' => env('AGGREGATOR_BULK_IMPORT_MAX_TRIES', 3),

    /*
     * حذف نرم (soft delete) رکوردهای agg_raw_products به‌جای حذف کامل —
     * هم‌راستا با سایر جداول پروژه (مثل vendors, categories)
     */
    'soft_delete_products' => true,

    /*
     * کلاس پیاده‌ساز فعلی ProductMatchingStrategy — جایگزینی با یک استراتژی
     * مبتنی بر AI در آینده فقط با تغییر همین مقدار انجام می‌شود
     */
    'matching_strategy' => env('AGGREGATOR_MATCHING_STRATEGY', \Modules\Aggregator\Services\Matching\SimpleTextMatchingStrategy::class),

    /*
     * حداقل امتیاز اطمینان (۰ تا ۱۰۰) که بالاتر از آن یک پیشنهاد تطبیق خودکار
     * به فروشنده نمایش داده می‌شود
     */
    'matching_confidence_threshold' => env('AGGREGATOR_MATCHING_THRESHOLD', 60),
];
