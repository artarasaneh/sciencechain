<?php

return [
    /*
     * آستانه کم‌موجودی — محصولاتی با موجودی کمتر از این عدد کم‌موجود محسوب می‌شوند
     */
    'low_stock_threshold' => env('ANALYTICS_LOW_STOCK_THRESHOLD', 10),

    /*
     * مدت انتظار قبل از ثبت سبد به‌عنوان رها‌شده (ساعت)
     */
    'abandoned_cart_hours' => env('ANALYTICS_ABANDONED_CART_HOURS', 24),

    /*
     * TTL کش Redis برای گزارش‌ها (ثانیه)
     */
    'cache_ttl' => env('ANALYTICS_CACHE_TTL', 3600),

    /*
     * ایمیل دریافت‌کننده گزارش هفتگی
     */
    'weekly_report_email' => env('ANALYTICS_WEEKLY_REPORT_EMAIL', env('MAIL_FROM_ADDRESS')),

    /*
     * تعداد محصولات برتر در گزارش
     */
    'top_products_limit' => 20,

    /*
     * تعداد مشتریان برتر در گزارش
     */
    'top_customers_limit' => 20,

    /*
     * فعال‌سازی ردیابی بازدید محصولات
     */
    'track_product_views' => env('ANALYTICS_TRACK_VIEWS', true),
];
