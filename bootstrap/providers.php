<?php

return [
    App\Providers\AppServiceProvider::class,
    App\Providers\ModuleServiceProvider::class,
    // Telescope پکیج require-dev است؛ روی نصب production (composer install --no-dev،
    // یعنی همه‌ی بسته‌های آپدیت) کلاسش وجود ندارد و ثبت بی‌شرط کل سایت را می‌خواباند
    ...(class_exists(\Laravel\Telescope\TelescopeApplicationServiceProvider::class)
        ? [App\Providers\TelescopeServiceProvider::class]
        : []),
];
