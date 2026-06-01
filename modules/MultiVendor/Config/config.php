<?php

return [
    /*
     * نرخ کمیسیون پیش‌فرض (درصد) — اگر قانون دقیق‌تری تعریف نشده باشد
     */
    'default_commission_rate' => env('VENDOR_COMMISSION_RATE', 10),

    /*
     * تعداد روز تا آزادسازی کمیسیون پس از تحویل سفارش
     */
    'commission_clear_days' => env('VENDOR_COMMISSION_CLEAR_DAYS', 14),

    /*
     * کارمزد تسویه (درصد)
     */
    'payout_fee_rate' => env('VENDOR_PAYOUT_FEE', 0),

    /*
     * حداقل مبلغ درخواست تسویه (تومان)
     */
    'min_payout_amount' => env('VENDOR_MIN_PAYOUT', 100_000),

    /*
     * پنل فروشنده — اجازه ویرایش محصول توسط خود فروشنده
     */
    'vendor_can_manage_products' => env('VENDOR_MANAGE_PRODUCTS', true),

    /*
     * تایید دستی محصولات جدید فروشنده توسط ادمین
     */
    'product_approval_required' => env('VENDOR_PRODUCT_APPROVAL', false),

    /*
     * آستانه کم‌موجودی نمایش هشدار در پنل فروشنده
     */
    'low_stock_threshold' => env('VENDOR_LOW_STOCK', 5),
];
