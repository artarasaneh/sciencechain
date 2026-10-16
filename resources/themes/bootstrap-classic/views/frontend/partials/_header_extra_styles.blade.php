{{-- «سربرگ ‹ سربرگ (تنظیمات بیشتر)» — CSS «بنر سربرگ» + «افکت‌های شناور منو» (داخل <style> اصلی layouts/app.blade.php،
     همون جای قبلی؛ کلاس‌های body از App\Support\HeaderExtra::bodyClasses()). فهرست همه‌ی فایل‌های این بخش: بالای resources/views/admin/themes/bootstrap-customizer/header-extra.blade.php --}}
        .bs-banner { background: var(--bs-primary); color: #fff; }
        .bs-banner[hidden] { display: none !important; }
        .bs-banner-close { filter: invert(1) grayscale(1) brightness(2); }
        /* «سربرگ ‹ تنظیمات بیشتر ‹ افکت‌های شناور منو» */
        :where(.navbar-nav .nav-link, .bsc-el-menu .nav-link) { transition: transform .25s ease, text-shadow .25s ease, opacity .25s ease; }
        body.bs-mh-rotate-up-1 :is(.navbar-nav .nav-link, .bsc-el-menu .nav-link):hover { transform: rotate(-5deg) translateY(-2px); }
        body.bs-mh-rotate-up-2 :is(.navbar-nav .nav-link, .bsc-el-menu .nav-link):hover { transform: rotate(5deg) translateY(-3px); }
        body.bs-mh-rotate-down :is(.navbar-nav .nav-link, .bsc-el-menu .nav-link):hover { transform: rotate(5deg) translateY(2px); }
        body.bs-mh-rotate-right :is(.navbar-nav .nav-link, .bsc-el-menu .nav-link):hover { transform: rotate(8deg); }
        body.bs-mh-rotate-left :is(.navbar-nav .nav-link, .bsc-el-menu .nav-link):hover { transform: rotate(-8deg); }
        body.bs-mh-clock-rotate :is(.navbar-nav .nav-link, .bsc-el-menu .nav-link):hover { transform: rotate(360deg); transition-duration: .7s; }
        body.bs-mh-zoom-in :is(.navbar-nav .nav-link, .bsc-el-menu .nav-link):hover { transform: scale(1.15); }
        body.bs-mh-zoom-out :is(.navbar-nav .nav-link, .bsc-el-menu .nav-link):hover { transform: scale(.9); }
        body.bs-mh-glitch :is(.navbar-nav .nav-link, .bsc-el-menu .nav-link):hover { animation: bsGlitch .35s steps(2) infinite; }
        body.bs-mh-neon :is(.navbar-nav .nav-link, .bsc-el-menu .nav-link):hover { text-shadow: 0 0 6px currentColor, 0 0 14px var(--bs-primary); }
        @keyframes bsGlitch { 0% { transform: translate(0); text-shadow: 2px 0 #f0f, -2px 0 #0ff; } 50% { transform: translate(-2px, 1px); text-shadow: -2px 0 #f0f, 2px 0 #0ff; } 100% { transform: translate(2px, -1px); } }
        body.bs-mo :is(.navbar-nav, .bsc-el-menu):hover .nav-link:not(:hover) { opacity: .45; }
        body.bs-mbo.bs-mbo-on::after { content: ''; position: fixed; inset: 0; background: rgba(0,0,0,.35); z-index: 1000; pointer-events: none; }
        /* بالای پوشش: سربرگ + نوار بالا + نوار پائین سربرگ، و هر نوار دیگه‌ای (مثلاً پاورقی) فقط وقتی منوی کشویی خودش بازه
           (bs-mbo-raise در _header_extra_scripts) — قبلاً .bsc-topbar همه‌ی نوارها رو بالا نگه می‌داشت (۲۰۲۶-۱۰-۰۷). */
        body.bs-mbo .bsc-main-header, body.bs-mbo .bsc-topbar:not(.bsc-bar), body.bs-mbo .bsc-bar-bottombar, body.bs-mbo .bs-mbo-raise { position: relative; z-index: 1030; }
        /* 🐛 افکت‌ها با ویژگی‌های مستقل translate/scale/rotate، نه transform — منوی کشویی نوارها (.bsc-bar) رو Popper با
           transform درون‌خطی جا می‌ده و انیمیشنِ transform اون رو تا آخر (fill both) خنثی می‌کرد ⇒ منو ۳۸px بالا روی دکمه‌ی
           خودش می‌افتاد؛ ویژگی‌های مستقل با transform جمع می‌شن (۲۰۲۶-۱۰-۱۶). */
        @keyframes bsddFadeBottom { from { opacity: 0; translate: 0 12px; } to { opacity: 1; translate: none; } }
        @keyframes bsddFadeTop { from { opacity: 0; translate: 0 -12px; } to { opacity: 1; translate: none; } }
        @keyframes bsddFadeRight { from { opacity: 0; translate: 12px 0; } to { opacity: 1; translate: none; } }
        @keyframes bsddFadeLeft { from { opacity: 0; translate: -12px 0; } to { opacity: 1; translate: none; } }
        @keyframes bsddZoomIn { from { opacity: 0; scale: .8; } to { opacity: 1; scale: none; } }
        @keyframes bsddZoomOut { from { opacity: 0; scale: 1.2; } to { opacity: 1; scale: none; } }
        @keyframes bsddDiagL { from { opacity: 0; translate: 12px 12px; } to { opacity: 1; translate: none; } }
        @keyframes bsddDiagR { from { opacity: 0; translate: -12px 12px; } to { opacity: 1; translate: none; } }
        @keyframes bsddOpenBottom { from { opacity: 0; scale: 1 0; transform-origin: top; } to { opacity: 1; scale: none; transform-origin: top; } }
        @keyframes bsddOpenLeft { from { opacity: 0; scale: 0 1; transform-origin: right; } to { opacity: 1; scale: none; transform-origin: right; } }
        @keyframes bsddOpenRight { from { opacity: 0; scale: 0 1; transform-origin: left; } to { opacity: 1; scale: none; transform-origin: left; } }
        @keyframes bsddFade { from { opacity: 0; } to { opacity: 1; } }
        @keyframes bsddCollapse { from { opacity: 0; max-height: 0; overflow: hidden; } to { opacity: 1; max-height: 600px; } }
        @keyframes bsddRotateIn { from { rotate: y 90deg; } to { rotate: none; } }
        @keyframes bsddRotateInFade { from { opacity: 0; rotate: y 90deg; } to { opacity: 1; rotate: none; } }
        body.bs-md-fade-bottom .dropdown-menu.show { animation: bsddFadeBottom .25s ease both; } body.bs-md-fade-top .dropdown-menu.show { animation: bsddFadeTop .25s ease both; }
        body.bs-md-fade-right .dropdown-menu.show { animation: bsddFadeRight .25s ease both; } body.bs-md-fade-left .dropdown-menu.show { animation: bsddFadeLeft .25s ease both; }
        body.bs-md-zoom-in .dropdown-menu.show { animation: bsddZoomIn .25s ease both; } body.bs-md-zoom-out .dropdown-menu.show { animation: bsddZoomOut .25s ease both; }
        body.bs-md-diagonal-left .dropdown-menu.show { animation: bsddDiagL .25s ease both; } body.bs-md-diagonal-right .dropdown-menu.show { animation: bsddDiagR .25s ease both; }
        body.bs-md-open-bottom .dropdown-menu.show { animation: bsddOpenBottom .25s ease both; } body.bs-md-open-left .dropdown-menu.show { animation: bsddOpenLeft .25s ease both; }
        body.bs-md-open-right .dropdown-menu.show { animation: bsddOpenRight .25s ease both; } body.bs-md-fade .dropdown-menu.show { animation: bsddFade .35s ease both; }
        body.bs-md-collapse .dropdown-menu.show { animation: bsddCollapse .3s ease both; }
        /* 🐛 «افکت منوهای داخلی»: سطح سوم (.bsc-el-level3، bs_bar_menu_child_html) با هاور/فوکوس باز می‌شه و هرگز کلاس
           .show نمی‌گیره ⇒ قبلاً هیچ گزینه‌ای اثر نداشت (و فقط ۳ تا از ۸ گزینه CSS داشتن) — ۲۰۲۶-۱۰-۱۶ */
        body[class*="bs-mi-"] .bsc-el-sub:is(:hover, :focus-within) > .bsc-el-level3 { animation-duration: .25s; animation-timing-function: ease; animation-fill-mode: both; }
        body.bs-mi-fade-bottom .bsc-el-sub:is(:hover, :focus-within) > .bsc-el-level3 { animation-name: bsddFadeBottom; }
        body.bs-mi-fade-top .bsc-el-sub:is(:hover, :focus-within) > .bsc-el-level3 { animation-name: bsddFadeTop; }
        body.bs-mi-fade-right .bsc-el-sub:is(:hover, :focus-within) > .bsc-el-level3 { animation-name: bsddFadeRight; }
        body.bs-mi-fade-left .bsc-el-sub:is(:hover, :focus-within) > .bsc-el-level3 { animation-name: bsddFadeLeft; }
        body.bs-mi-zoom-in .bsc-el-sub:is(:hover, :focus-within) > .bsc-el-level3 { animation-name: bsddZoomIn; }
        body.bs-mi-zoom-out .bsc-el-sub:is(:hover, :focus-within) > .bsc-el-level3 { animation-name: bsddZoomOut; }
        body.bs-mi-rotate-in .bsc-el-sub:is(:hover, :focus-within) > .bsc-el-level3 { animation-name: bsddRotateIn; }
        body.bs-mi-rotate-in-fade .bsc-el-sub:is(:hover, :focus-within) > .bsc-el-level3 { animation-name: bsddRotateInFade; }
        /* «پیشخوان اضافی سربرگ» — پنل کشویی زیر سربرگ + زبانه‌ی «پیشخوان» (_header_extra_dashboard) */
        .bs-hdash { position: relative; z-index: 1015; }
        .bs-hdash[hidden], .bs-hdash-panel[hidden] { display: none !important; }
        .bs-hdash-panel { background: var(--bs-body-bg); border-bottom: 1px solid var(--bs-border-color); box-shadow: 0 6px 16px rgba(0,0,0,.06); }
        .bs-hdash-tab-wrap { position: absolute; top: 100%; left: 50%; transform: translateX(-50%); }
        .bs-hdash-tab { display: inline-flex; align-items: center; gap: .4rem; white-space: nowrap; padding: .2rem .9rem; font-size: .8rem; line-height: 1.6; color: var(--bs-body-color); background: var(--bs-body-bg); border: 1px solid var(--bs-border-color); border-top: 0; border-radius: 0 0 .5rem .5rem; box-shadow: 0 4px 8px rgba(0,0,0,.06); cursor: pointer; }
        .bs-hdash-caret { font-size: .65rem; transition: transform .2s ease; }
        .bs-hdash.is-open .bs-hdash-caret { transform: rotate(180deg); }
