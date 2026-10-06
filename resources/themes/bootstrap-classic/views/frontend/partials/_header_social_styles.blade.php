{{-- «سربرگ ‹ شبکه‌های اجتماعی» — CSS «آیکون‌ها در هاور» و «حالت رنگ» (داخل <style>
     اصلی layouts/app.blade.php، بعد از .bsc-el-social-link و قبل از <style>های GSE تا
     کاشی «آیکون‌ها» غالب بمونه). کلاس‌های <body> از App\Support\HeaderSocial::bodyClasses().
     فهرست همه‌ی فایل‌های این بخش: بالای resources/views/admin/themes/bootstrap-customizer/header-social.blade.php
     هدف‌ها: لینک‌های المان «شبکه‌های اجتماعی» نوار بالا (.bsc-el-social-link) و آیکون‌های منوی
     موبایل (.bs-mm-social .bs-share-icon). همه با :where() روی body تا specificity پایین بمونه. --}}
        /* حالت رنگ (نوار بالا) — دقیقاً همون سیستم bs-share-mode-* «آیکون‌های اشتراک‌گذاری»:
           با هر حالتی جز «پیش‌فرض»، لینک‌ها ظاهر پایه‌ی .bs-share-icon رو می‌گیرن (منوی موبایل از قبل داره) */
        :where(body.bs-sc-primary, body.bs-sc-primary-hover, body.bs-sc-primary-bg, body.bs-sc-primary-bg-hover) .bsc-el-social-link { width: 36px; height: 36px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; text-decoration: none; transition: background .2s, color .2s; border: 1px solid #dee2e6; color: #6c757d; background: transparent; }
        :where(body.bs-sc-primary) .bsc-el-social-link { color: var(--bs-primary); border-color: var(--bs-primary); }
        :where(body.bs-sc-primary-hover) .bsc-el-social-link:hover { color: var(--bs-primary); border-color: var(--bs-primary); }
        :where(body.bs-sc-primary-bg) .bsc-el-social-link { background: var(--bs-primary); color: #fff; border-color: var(--bs-primary); }
        :where(body.bs-sc-primary-bg-hover) .bsc-el-social-link { background: #e9ecef; }
        :where(body.bs-sc-primary-bg-hover) .bsc-el-social-link:hover { background: var(--bs-primary); color: #fff; border-color: var(--bs-primary); }
        /* آیکون‌ها در هاور (نوار بالا + منوی موبایل) — مشخصات تأییدشده‌ی کاربر (۲۰۲۶-۱۰-۰۶) */
        :where(body[class*=" bs-sh-"]) :is(.bsc-el-social-link, .bs-mm-social .bs-share-icon) { transition: transform .3s, background .2s, color .2s; }
        :where(body.bs-sh-zoom-in) :is(.bsc-el-social-link, .bs-mm-social .bs-share-icon):hover { transform: scale(1.15); }
        :where(body.bs-sh-zoom-out) :is(.bsc-el-social-link, .bs-mm-social .bs-share-icon):hover { transform: scale(.9); }
        :where(body.bs-sh-bottom-to-top) :is(.bsc-el-social-link, .bs-mm-social .bs-share-icon):hover { transform: translateY(-4px); }
        :where(body.bs-sh-top-to-bottom) :is(.bsc-el-social-link, .bs-mm-social .bs-share-icon):hover { transform: translateY(4px); }
        :where(body.bs-sh-right-to-left) :is(.bsc-el-social-link, .bs-mm-social .bs-share-icon):hover { transform: translateX(-4px); }
        :where(body.bs-sh-left-to-right) :is(.bsc-el-social-link, .bs-mm-social .bs-share-icon):hover { transform: translateX(4px); }
        :where(body.bs-sh-rotate, body.bs-sh-rotate-horizontal, body.bs-sh-rotate-vertical) :is(.bsc-el-social-link, .bs-mm-social .bs-share-icon) { transition: transform .5s, background .2s, color .2s; }
        :where(body.bs-sh-rotate) :is(.bsc-el-social-link, .bs-mm-social .bs-share-icon):hover { transform: rotate(360deg); }
        :where(body.bs-sh-rotate-horizontal) :is(.bsc-el-social-link, .bs-mm-social .bs-share-icon):hover { transform: rotateY(360deg); }
        :where(body.bs-sh-rotate-vertical) :is(.bsc-el-social-link, .bs-mm-social .bs-share-icon):hover { transform: rotateX(360deg); }
        :where(body.bs-sh-shake-infinite) :is(.bsc-el-social-link, .bs-mm-social .bs-share-icon):hover { animation: bsSnShake .4s linear infinite; }
        :where(body.bs-sh-blink-infinite) :is(.bsc-el-social-link, .bs-mm-social .bs-share-icon):hover { animation: bsSnBlink .8s ease-in-out infinite; }
        :where(body.bs-sh-fast-hit) :is(.bsc-el-social-link, .bs-mm-social .bs-share-icon):hover { animation: bsSnHit .3s ease-out 1; }
        @keyframes bsSnShake { 0%, 100% { transform: translateX(0); } 25% { transform: translateX(-3px); } 75% { transform: translateX(3px); } }
        @keyframes bsSnBlink { 0%, 100% { opacity: 1; } 50% { opacity: .3; } }
        @keyframes bsSnHit { 0%, 100% { transform: scale(1); } 50% { transform: scale(1.25); } }
