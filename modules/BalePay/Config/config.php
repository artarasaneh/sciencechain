<?php

/**
 * پیکربندی «پرداخت با بله».
 *
 * مقدارها از «تنظیمات» خوانده می‌شوند (نه فقط `.env`) تا مدیر بتواند از پنل
 * عوضشان کند بدون دیپلوی.
 */
return [
    'bot_token'      => env('BALE_BOT_TOKEN', ''),
    'bot_username'   => env('BALE_BOT_USERNAME', ''),
    'provider_token' => env('BALE_PROVIDER_TOKEN', ''),
    'webhook_secret' => env('BALE_WEBHOOK_SECRET', ''),
    'api_base'       => env('BALE_API_BASE', 'https://tapi.bale.ai'),

    /** مبلغ سفارش در این پروژه به تومان است و بله ریال می‌خواهد */
    'rial_multiplier' => 10,
];
