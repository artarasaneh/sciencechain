{{-- «سربرگ ‹ سربرگ (چسبان)» — CSS چسبان/هوشمند (داخل <style> اصلی layouts/app.blade.php، همون جای قبلی).
     کلاس‌های <body> از App\Support\HeaderSticky. فهرست همه‌ی فایل‌های این بخش: بالای
     resources/views/admin/themes/bootstrap-customizer/header-sticky.blade.php
     «نوار بالا» = فقط .bsc-topbar:not(.bsc-bar) — نوارهای موتور مشترک (اصلی/نوار پائین/موبایل/پاورقی)
     هم کلاس bsc-topbar دارن ولی همیشه bsc-bar هم دارن (۲۰۲۶-۱۰-۰۷، یافته‌ی ۲). --}}
        /* «سربرگ ‹ چسبان» — چند عنصر چسبان روی هم چیده می‌شن (نوار بالا ← سربرگ ← نوار پائین)؛
           فاصله‌ی هر کدوم از بالا (--bsc-st-off-*) رو اسکریپت _header_sticky_scroll حساب می‌کنه.
           🐛 --bsc-admin-bar (۳۲px، فقط برای مدیر واردشده — frontend/partials/_admin_toolbar.blade.php): قبلاً ۳۲px بالای
           هر عنصر چسبان زیر نوار ادمین سراسری می‌رفت؛ بازدیدکننده/آیفریم پیش‌نمایش ⇒ ۰ ⇒ بدون تغییر. */
        body.bsc-st-main .bsc-main-header { position: sticky; top: calc(var(--bsc-admin-bar, 0px) + var(--bsc-st-off-main, 0px)); z-index: 1020; }
        body.bsc-st-top .bsc-topbar:not(.bsc-bar) { position: sticky; top: var(--bsc-admin-bar, 0px); z-index: 1021; }
        body.bsc-st-bot .bsc-bar-bottombar { position: sticky; top: calc(var(--bsc-admin-bar, 0px) + var(--bsc-st-off-bot, 0px)); z-index: 1019; }
        body.bsc-st-smart .bsc-main-header, body.bsc-st-smart .bsc-topbar:not(.bsc-bar), body.bsc-st-smart .bsc-bar-bottombar { transition: transform .3s ease; }
        body.bsc-st-hidden.bsc-st-main .bsc-main-header { transform: translateY(calc(-110% - var(--bsc-admin-bar, 0px) - var(--bsc-st-off-main, 0px))); }
        body.bsc-st-hidden.bsc-st-top .bsc-topbar:not(.bsc-bar) { transform: translateY(calc(-110% - var(--bsc-admin-bar, 0px))); }
        body.bsc-st-hidden.bsc-st-bot .bsc-bar-bottombar { transform: translateY(calc(-110% - var(--bsc-admin-bar, 0px) - var(--bsc-st-off-bot, 0px))); }
        /* «موبایل چسبان» (زیر ۹۹۲px): جای تنظیم دسکتاپ فقط سربرگ (با نوار موبایل داخلش) چسبانه */
        @media (max-width: 991.98px) {
            body.bsc-stm-on .bsc-main-header { position: sticky; top: var(--bsc-admin-bar, 0px); z-index: 1020; }
            body.bsc-stm-on[class] .bsc-topbar:not(.bsc-bar), body.bsc-stm-on[class] .bsc-bar-bottombar { position: static; transform: none; }
            body.bsc-stm-on.bsc-st-hidden .bsc-main-header { transform: translateY(calc(-110% - var(--bsc-admin-bar, 0px))); }
            body.bsc-stm-smart .bsc-main-header { transition: transform .3s ease; }
        }
