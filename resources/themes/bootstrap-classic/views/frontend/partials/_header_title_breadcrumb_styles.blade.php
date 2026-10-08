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
        .bs-tb .bs-fdiv { position: absolute; left: 0; right: 0; bottom: -1px; margin: 0; }
        @media (min-width: 992px) { body.bs-hp-overlay-desktop .bsc-main-header, body.bs-hp-overlay-desktop .bsc-topbar, body.bs-hp-overlay-desktop-tablet .bsc-main-header, body.bs-hp-overlay-desktop-tablet .bsc-topbar { position: absolute !important; left: 0; right: 0; z-index: 1030; background: transparent !important; } body.bs-hp-overlay-desktop .bs-tb, body.bs-hp-overlay-desktop-tablet .bs-tb { padding-top: 7rem; } }
        @media (min-width: 768px) and (max-width: 991.98px) { body.bs-hp-overlay-desktop-tablet .bsc-main-header, body.bs-hp-overlay-desktop-tablet .bsc-topbar { position: absolute !important; left: 0; right: 0; z-index: 1030; background: transparent !important; } body.bs-hp-overlay-desktop-tablet .bs-tb { padding-top: 7rem; } }
        body.bs-hp-overlay-all .bsc-main-header, body.bs-hp-overlay-all .bsc-topbar { position: absolute !important; left: 0; right: 0; z-index: 1030; background: transparent !important; } body.bs-hp-overlay-all .bs-tb { padding-top: 7rem; }
