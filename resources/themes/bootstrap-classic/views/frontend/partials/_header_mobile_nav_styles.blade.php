{{-- «سربرگ ‹ ثابت (ناوبری موبایل)» — CSS نوار ثابت پایین صفحه‌ی موبایل (#bsMobNav) — داخل <style> اصلی
     layouts/app.blade.php، همون جای قبلی. فهرست همه‌ی فایل‌های این بخش: بالای
     resources/views/admin/themes/bootstrap-customizer/header-mobile-nav.blade.php --}}
        /* «ثابت (ناوبری موبایل)» */
        .bs-mn { position: fixed; bottom: 0; left: 0; right: 0; z-index: 1040; display: flex; justify-content: space-around; align-items: center; background: var(--bs-body-bg); border-top: 1px solid var(--bs-border-color); padding: .4rem .25rem; }
        .bs-mn[hidden], .bs-mn [hidden] { display: none !important; }
        .bs-mn-link { display: flex; flex-direction: column; align-items: center; gap: 2px; text-decoration: none; color: var(--bs-secondary-color); background: none; border: 0; padding: .25rem .5rem; border-radius: .5rem; font-size: .75rem; }
        .bs-mn-link.is-active { color: var(--bs-primary); }
        .bs-mn-shape .bs-mn-link.is-active { background: rgba(var(--bs-primary-rgb), .12); }
        .bs-mn-icon { font-size: 1.3rem; line-height: 1; }
        .bs-mn-inline { display: none; }
        .bs-mn-link:has(.bs-mn-inline) { flex-direction: row; }
        .bs-mn-link:has(.bs-mn-inline) .bs-mn-inline { display: inline; }
        .bs-mn-inner { position: absolute; bottom: 100%; right: .5rem; left: .5rem; background: var(--bs-body-bg); border: 1px solid var(--bs-border-color); border-radius: .5rem .5rem 0 0; padding: .5rem; display: flex; flex-direction: column; box-shadow: 0 -4px 12px rgba(0,0,0,.12); }
        .bs-mn-inner a { padding: .5rem; text-decoration: none; color: var(--bs-body-color); }
        .bs-mn a:not([href]) { cursor: default; }
        /* ارتفاع واقعی نوار: --bs-mn-h (_header_mobile_nav_scripts)؛ ۶۴px فقط پیش از اندازه‌گیری. دکمه‌های ثابت پائین صفحه
           («پاورقی ‹ تنظیمات بیشتر» .bs-fx، دکمه‌ی کوکی، نوار خرید چسبان محصول) بالای نوار می‌شینن، نه زیرش (۲۰۲۶-۱۰-۱۶) */
        @media (max-width: 991.98px) {
            body:has(.bs-mn:not([hidden])) { padding-bottom: var(--bs-mn-h, 64px); }
            body:has(.bs-mn:not([hidden])) :is(.bs-fx, .bsc-cc-fab) { bottom: calc(var(--bs-mn-h, 64px) + 1rem); }
            body:has(.bs-mn:not([hidden])) #bsStickyBar { bottom: var(--bs-mn-h, 64px); }
        }
