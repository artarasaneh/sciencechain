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

    /*
     * تعداد ردیف معتبر CSV که بالاتر از آن، commit به‌صورت صف (queue) پردازش
     * می‌شود به‌جای مسدود کردن درخواست HTTP ادمین (فاز ۴)
     */
    'csv_import_row_threshold' => env('AGGREGATOR_CSV_IMPORT_ROW_THRESHOLD', 500),

    /*
     * تعداد تلاش مجدد job پردازش CSV در صورت شکست
     */
    'csv_import_max_tries' => env('AGGREGATOR_CSV_IMPORT_MAX_TRIES', 3),

    /*
     * فاز ۵ — آدرس پایه‌ی self-hosted که فایل‌های تصویر کاتالوگ قدیمی Botble
     * (کپی‌شده دستی توسط صاحب سایت) زیر آن قرار دارند
     */
    'legacy_import_image_base_url' => env('AGGREGATOR_LEGACY_IMAGE_BASE_URL', 'https://touchvitrin.com/storage/'),

    /*
     * فاز ۵ — آدرس پایه‌ی صفحه محصول عمومی همین ماژول برای ساخت product_url
     */
    'legacy_import_product_base_url' => env('AGGREGATOR_LEGACY_PRODUCT_BASE_URL', 'https://touchvitrin.com/products/'),

    /*
     * فاز ۵ — تعداد تلاش مجدد job وارد کردن کاتالوگ قدیمی در صورت شکست
     */
    'legacy_import_max_tries' => env('AGGREGATOR_LEGACY_IMPORT_MAX_TRIES', 3),

    /*
     * فاز ۵ — timeout (ثانیه) و همزمانی برای verify کردن هر image_url با HTTP واقعی
     */
    'legacy_import_http_timeout' => env('AGGREGATOR_LEGACY_IMPORT_HTTP_TIMEOUT', 8),
    'legacy_import_http_concurrency' => env('AGGREGATOR_LEGACY_IMPORT_HTTP_CONCURRENCY', 20),
];
