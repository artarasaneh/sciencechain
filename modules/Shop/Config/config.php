<?php

return [
    'name'     => 'Shop',
    // واحد همه‌ی مبلغ‌های فروشگاه: IRT = تومان (همان که فرم محصول و ویترین می‌گویند)، IRR = ریال.
    // درگاهی که ریال می‌خواهد از `Modules\Shop\Support\Currency::toRials()` تبدیل می‌کند.
    'currency' => env('SHOP_CURRENCY', 'IRT'),
    'tax_rate' => env('SHOP_TAX_RATE', 0),
];
