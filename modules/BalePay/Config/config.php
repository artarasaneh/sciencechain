<?php

/**
 * پیکربندی «پرداخت با بله».
 *
 * مقدارها از «تنظیمات» خوانده می‌شوند (نه فقط `.env`) تا مدیر بتواند از پنل
 * عوضشان کند بدون دیپلوی.
 */
return [
    /** خاموش‌کردن درگاه بدون پاک‌کردن توکن‌ها (پنل: فروشگاه ‹ تنظیمات بله‌پی) */
    'enabled'        => (bool) env('BALE_ENABLED', true),
    'bot_token'      => env('BALE_BOT_TOKEN', ''),
    'bot_username'   => env('BALE_BOT_USERNAME', ''),
    'provider_token' => env('BALE_PROVIDER_TOKEN', ''),
    'webhook_secret' => env('BALE_WEBHOOK_SECRET', ''),
    'api_base'       => env('BALE_API_BASE', 'https://tapi.bale.ai'),

    // واحد مبلغ از فروشگاه می‌آید (`shop.currency`)، نه از اینجا: بله فقط ریال صحیح می‌پذیرد
    // و `Modules\Shop\Support\Currency::toRials()` تبدیلش می‌کند.
];
