{{-- «سربرگ ‹ عنوان و راهنمای مسیر» — CSS نوار عنوان (#bsTitleBar) + موقعیت سربرگ «پوشش» (body.bs-hp-overlay-*) — داخل
     <style> اصلی layouts/app.blade.php، همون جای قبلی؛ کلاس‌های body از App\Support\TitleBreadcrumb::bodyClasses().
     قانون `.bs-tb .bs-fdiv` جایگاه جداکننده‌ی بخش «(جداکننده)» داخل نوارِ همین بخشه. فهرست همه‌ی فایل‌های این بخش: بالای
     resources/views/admin/themes/bootstrap-customizer/header-title-breadcrumb.blade.php --}}
        /* «عنوان و راهنمای مسیر» — نوار عنوان */
        body.bs-tb-on:not(.bs-tb-keep-title) .bs-tb-inline, body.bs-tb-on.bs-tb-keep-title nav.bs-tb-inline, body.bs-tb-off .bs-tb-inline { display: none !important; }
        .bs-tb { position: relative; padding: 2.5rem 0; background: var(--bs-tertiary-bg); text-align: center; overflow: hidden; }
        .bs-tb[hidden], .bs-tb [hidden] { display: none !important; }
        .bs-tb-particles { position: absolute; inset: 0; z-index: 0; pointer-events: none; }
        .bs-tb-inner { position: relative; z-index: 1; }
        .bs-tb-title { font-size: 1.75rem; margin: 0 0 .5rem; }
        .bs-tb-br .breadcrumb { justify-content: center; background: none; padding: 0; margin: 0; }
        .bs-tb-sep { padding: 0 .5rem; font-size: .7em; opacity: .7; display: inline-flex; align-items: center; }
        .bs-tb .breadcrumb-item::before { display: none; } .bs-tb .breadcrumb-item + .breadcrumb-item { padding: 0; }
        .bs-tb-l-row .bs-tb-inner { display: flex; justify-content: space-between; align-items: center; gap: 1rem; }
        .bs-tb-l-row .bs-tb-title { margin: 0; } .bs-tb-l-row .bs-tb-br .breadcrumb { justify-content: flex-end; }
        .bs-tb-l-start { text-align: start; } .bs-tb-l-start .bs-tb-br .breadcrumb { justify-content: flex-start; }
        .bs-tb-l-bcleft .bs-tb-br .breadcrumb { justify-content: flex-start; direction: ltr; }
        /* «(جداکننده)»: 🐛 قبلاً position:absolute ته نوار ⇒ جداکننده‌ی بلند (پیش‌فرض ۱۰۰px) روی عنوان/راهنمای مسیر می‌افتاد و
           با رنگ پیش‌فرض (پس‌زمینه‌ی صفحه) کاملاً پنهانشون می‌کرد. حالا در جریان صفحه، چسبیده به لبه‌ی پائین نوار، با همون فاصله‌ی
           ۲٫۵rem از محتوا؛ فقط روی «نوع عنوان» دلخواه (تصویر/…) روی لبه‌ی پائین محتوا می‌شینه — ۲۰۲۶-۱۰-۱۶ */
        .bs-tb .bs-fdiv { position: relative; z-index: 1; margin: 2.5rem 0 -1px; }
        .bs-tb:has(> .bs-tb-divider .bs-fdiv) { padding-bottom: 0; }
        .bs-tb.is-custom .bs-fdiv { position: absolute; left: 0; right: 0; bottom: -1px; margin-top: 0; }
        /* «نوع عنوان» دلخواه (تصویر/کد کوتاه/محتوای برگه): محتوا جای نوار، بدون فاصله/پس‌زمینه‌ی نوار؛ در «پوشش» سربرگ روی خودِ محتوا */
        .bs-tb:not(.is-custom) > .bs-tb-custom-body, .bs-tb.is-custom > .bs-tb-particles, .bs-tb.is-custom > .bs-tb-inner { display: none !important; }
        .bs-tb.is-custom { padding: 0; background: none; text-align: initial; }
        body[class*="bs-hp-overlay"] #bsTitleBar.is-custom { padding-top: 0; }
        /* «موقعیت سربرگ: پوشش …» — 🐛 قبلاً نوار بالا و سربرگ هر دو position:absolute بدون top ⇒ هر دو در بالای صفحه روی هم
           می‌افتادن، navbar داخلی (bg-body) سفید می‌موند و چسبان بودن سربرگ از کار می‌افتاد. حالا عناصر سربرگ سر جای خودشون
           (چسبان هم کار می‌کنه) و خودِ نوار عنوان به اندازه‌ی ارتفاع واقعی سربرگ (--bs-hp-h، _header_title_breadcrumb_scripts)
           زیرشون بالا کشیده می‌شه؛ پس‌زمینه‌ها شفاف تا وقتی سربرگ چسبیده نشده (bsc-st-stuck) — ۲۰۲۶-۱۰-۱۶ */
        @media (min-width: 992px) {
            :where(body.bs-hp-overlay-desktop, body.bs-hp-overlay-desktop-tablet) :where(.bsc-main-header, .bsc-topbar:not(.bsc-bar), .bsc-bar-bottombar) { position: relative; z-index: 1030; }
            body:is(.bs-hp-overlay-desktop, .bs-hp-overlay-desktop-tablet):not(.bsc-st-stuck) :is(.bsc-main-header, .bsc-main-header .navbar, .bsc-topbar:not(.bsc-bar), .bsc-bar-bottombar) { background: transparent !important; }
            body:is(.bs-hp-overlay-desktop, .bs-hp-overlay-desktop-tablet) #bsTitleBar { margin-top: calc(-1 * var(--bs-hp-h, 0px)); padding-top: calc(2.5rem + var(--bs-hp-h, 0px)); }
        }
        @media (min-width: 768px) and (max-width: 991.98px) {
            :where(body.bs-hp-overlay-desktop-tablet) :where(.bsc-main-header, .bsc-topbar:not(.bsc-bar), .bsc-bar-bottombar) { position: relative; z-index: 1030; }
            body.bs-hp-overlay-desktop-tablet:not(.bsc-st-stuck) :is(.bsc-main-header, .bsc-main-header .navbar, .bsc-topbar:not(.bsc-bar), .bsc-bar-bottombar) { background: transparent !important; }
            body.bs-hp-overlay-desktop-tablet #bsTitleBar { margin-top: calc(-1 * var(--bs-hp-h, 0px)); padding-top: calc(2.5rem + var(--bs-hp-h, 0px)); }
        }
        :where(body.bs-hp-overlay-all) :where(.bsc-main-header, .bsc-topbar:not(.bsc-bar), .bsc-bar-bottombar) { position: relative; z-index: 1030; }
        body.bs-hp-overlay-all:not(.bsc-st-stuck) :is(.bsc-main-header, .bsc-main-header .navbar, .bsc-topbar:not(.bsc-bar), .bsc-bar-bottombar) { background: transparent !important; }
        body.bs-hp-overlay-all #bsTitleBar { margin-top: calc(-1 * var(--bs-hp-h, 0px)); padding-top: calc(2.5rem + var(--bs-hp-h, 0px)); }
