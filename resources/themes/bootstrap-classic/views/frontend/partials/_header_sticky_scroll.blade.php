{{-- «سربرگ ‹ سربرگ (چسبان)» — اسکریپت سایت:
     ۱) چیدن عناصر چسبان روی هم: --bsc-st-off-main (ارتفاع نوار بالای چسبان) و --bsc-st-off-bot
        (نوار بالا + سربرگ چسبان، هر کدوم که چسبانه) روی <html>؛ با بارگذاری/تغییر اندازه/اسکرول
        و از پیش‌نمایش زنده (window.bscStickyOffsets) دوباره حساب می‌شه.
     ۲) «چسبان هوشمند»: با اسکرول رو به پایین عناصر چسبان مخفی، رو به بالا دوباره نمایان (body.bsc-st-hidden).
     فهرست همه‌ی فایل‌های این بخش: بالای resources/views/admin/themes/bootstrap-customizer/header-sticky.blade.php --}}
<script>
(function () {
    function h(el) { return el && el.offsetParent !== null ? el.getBoundingClientRect().height : 0; }
    function offsets() {
        var b = document.body, r = document.documentElement.style;
        var top = b.classList.contains('bsc-st-top') ? h(document.querySelector('.bsc-topbar:not(.bsc-bar)')) : 0;
        var main = b.classList.contains('bsc-st-main') ? h(document.querySelector('.bsc-main-header')) : 0;
        r.setProperty('--bsc-st-off-main', top + 'px');
        r.setProperty('--bsc-st-off-bot', (top + main) + 'px');
    }
    window.bscStickyOffsets = offsets;
    offsets();
    window.addEventListener('load', offsets);
    window.addEventListener('resize', offsets);
    var last = window.scrollY;
    window.addEventListener('scroll', function () {
        offsets();
        var b = document.body; if (!b.classList.contains('bsc-st-smart')) return;
        var y = window.scrollY;
        b.classList.toggle('bsc-st-hidden', y > last && y > 120);
        last = y;
    }, { passive: true });
})();
</script>
