{{-- «سربرگ ‹ عنوان و راهنمای مسیر» ‹ «موقعیت سربرگ: پوشش …» — ارتفاع واقعی سربرگ (از بالای نوار بالا/سربرگ تا بالای نوار
     عنوان) ⇒ --bs-hp-h؛ CSS در _header_title_breadcrumb_styles نوار عنوان رو به همین اندازه زیر سربرگ بالا می‌کشه. همیشه
     اندازه می‌گیره (پیش‌نمایش زنده کلاس پوشش رو بدون بارگذاری عوض می‌کنه)؛ ارتفاع‌ها با offsetHeight (چسبان/translate بی‌اثر).
     فهرست همه‌ی فایل‌های این بخش: بالای resources/views/admin/themes/bootstrap-customizer/header-title-breadcrumb.blade.php --}}
<script>
(function () {
    var tb = document.getElementById('bsTitleBar'); if (!tb) return;
    var sel = ['.bsc-topbar:not(.bsc-bar)', '#bsMobBefore', '.bsc-main-header', '.bsc-bar-bottombar', '#bsMobAfter', '#bsHdrDash'];
    function measure() {
        var h = 0;
        sel.forEach(function (s) { document.querySelectorAll(s).forEach(function (el) { if (el.offsetParent !== null || getComputedStyle(el).position === 'fixed') h += el.offsetHeight; }); });
        document.documentElement.style.setProperty('--bs-hp-h', h + 'px');
    }
    measure();
    window.addEventListener('load', measure);
    window.addEventListener('resize', measure);
    if (window.ResizeObserver) { var ro = new ResizeObserver(measure); sel.forEach(function (s) { document.querySelectorAll(s).forEach(function (el) { ro.observe(el); }); }); }
})();
</script>
