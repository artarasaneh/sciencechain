{{-- «سربرگ ‹ ثابت (ناوبری موبایل)» — باز/بسته‌شدن «منوهای داخلی» با دکمه‌ی «گسترش» (data-bs-mn-expand) و
     بسته‌شدن با کلیک بیرون. فهرست همه‌ی فایل‌های این بخش: بالای
     resources/views/admin/themes/bootstrap-customizer/header-mobile-nav.blade.php --}}
<script>
document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-bs-mn-expand]'), nav = document.getElementById('bsMobNav'); if (!nav) return;
    var inner = nav.querySelector('.bs-mn-inner');
    if (b) { inner.hidden = !inner.hidden; b.setAttribute('aria-expanded', inner.hidden ? 'false' : 'true'); return; }
    if (inner && !inner.hidden && !e.target.closest('.bs-mn-inner')) { inner.hidden = true; var eb = nav.querySelector('[data-bs-mn-expand]'); if (eb) eb.setAttribute('aria-expanded', 'false'); }
});
// 🐛 ارتفاع واقعی نوار ⇒ --bs-mn-h (فاصله‌ی پائین صفحه + دکمه‌های ثابت پاورقی/کوکی در _header_mobile_nav_styles) — قبلاً
// ۶۴px ثابت بود و نوار بلندتر (آیکون/عنوان بزرگ) انتهای صفحه رو می‌پوشوند؛ «برو بالا»/«تماس سریع» هم زیر نوار می‌رفتن (۲۰۲۶-۱۰-۱۶)
(function () {
    function watch() {
        var nav = document.getElementById('bsMobNav'); if (!nav) return;
        var set = function () { document.documentElement.style.setProperty('--bs-mn-h', nav.offsetHeight + 'px'); };
        set();
        if (window.ResizeObserver) new ResizeObserver(set).observe(nav);
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', watch); else watch();
})();
</script>
