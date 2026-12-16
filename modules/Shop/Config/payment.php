<?php

return [

    /*
    |--------------------------------------------------------------------------
    | درگاه پیش‌فرض
    |--------------------------------------------------------------------------
    */
    'default_gateway' => env('PAYMENT_GATEWAY', 'zarinpal'),

    /*
    |--------------------------------------------------------------------------
    | تنظیمات درگاه‌ها
    |--------------------------------------------------------------------------
    */
    'gateways' => [

        'zarinpal' => [
            'enabled'     => (bool) env('ZARINPAL_ENABLED', true),
            'label'       => 'زرین‌پال',
            'merchant_id' => env('ZARINPAL_MERCHANT_ID', 'XXXXXXXX-XXXX-XXXX-XXXX-XXXXXXXXXXXX'),
            'sandbox'     => (bool) env('ZARINPAL_SANDBOX', true),
        ],

        'idpay' => [
            'enabled'        => (bool) env('IDPAY_ENABLED', false),
            'label'          => 'آیدی‌پی',
            'api_key'        => env('IDPAY_API_KEY', ''),
            'sandbox'        => (bool) env('IDPAY_SANDBOX', true),
            'webhook_secret' => env('IDPAY_WEBHOOK_SECRET', ''),
        ],

        'stripe' => [
            'enabled'        => (bool) env('STRIPE_ENABLED', false),
            'label'          => 'Stripe (ارزی)',
            'secret_key'     => env('STRIPE_SECRET_KEY', ''),
            'webhook_secret' => env('STRIPE_WEBHOOK_SECRET', ''),
            'currency'       => env('STRIPE_CURRENCY', 'usd'),
        ],

        // کارت‌به‌کارت. اطلاعات حساب از «پنل ‹ فروشگاه ‹ تنظیمات پرداخت» یا
        // .env سرور می‌آید، هرگز از کد. تا شماره کارت یا شبا ست نشده، این گزینه
        // اصلاً در تسویه‌حساب دیده نمی‌شود (`PaymentSettings::apply()`): روش
        // پرداختی با کارت ساختگی از نبودش بدتر است.
        'offline' => [
            'enabled' => (bool) env('OFFLINE_PAYMENT_ENABLED', true),
            'label'   => 'کارت به کارت',
            // فیش واریز اطلاعات بانکی مشتری است: دیسک خصوصی، هرگز `public`
            // (ریشه‌ی آن زیر ریشه‌ی وب است). دانلود فقط از مسیر ادمین.
            'receipt_disk' => env('OFFLINE_RECEIPT_DISK', 'local'),
            'bank_accounts' => [
                [
                    'bank'    => 'بانک ملت',
                    'card'    => env('OFFLINE_CARD_1', ''),
                    'sheba'   => env('OFFLINE_SHEBA_1', ''),
                    'owner'   => env('OFFLINE_OWNER_1', ''),
                ],
            ],
        ],

    ],

];
