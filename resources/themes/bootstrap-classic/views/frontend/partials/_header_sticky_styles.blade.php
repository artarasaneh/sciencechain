{{-- «سربرگ ‹ سربرگ (چسبان)» — CSS چسبان/هوشمند (داخل <style> اصلی layouts/app.blade.php، همون جای قبلی).
     کلاس‌های <body> از App\Support\HeaderSticky. فهرست همه‌ی فایل‌های این بخش: بالای
     resources/views/admin/themes/bootstrap-customizer/header-sticky.blade.php
     «نوار بالا» = فقط .bsc-topbar:not(.bsc-bar) — نوارهای موتور مشترک (اصلی/نوار پائین/موبایل/پاورقی)
     هم کلاس bsc-topbar دارن ولی همیشه bsc-bar هم دارن (۲۰۲۶-۱۰-۰۷، یافته‌ی ۲). --}}
        /* «سربرگ ‹ چسبان» */
        body.bsc-st-main .bsc-main-header { position: sticky; top: 0; z-index: 1020; }
        body.bsc-st-top .bsc-topbar:not(.bsc-bar) { position: sticky; top: 0; z-index: 1021; }
        body.bsc-st-smart .bsc-main-header, body.bsc-st-smart .bsc-topbar:not(.bsc-bar) { transition: transform .3s ease; }
        body.bsc-st-hidden .bsc-main-header, body.bsc-st-hidden .bsc-topbar:not(.bsc-bar) { transform: translateY(-110%); }
