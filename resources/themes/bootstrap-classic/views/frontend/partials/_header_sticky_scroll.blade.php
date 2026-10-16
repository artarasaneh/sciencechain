{{-- «سربرگ ‹ سربرگ (چسبان)» — اسکریپت سایت:
     ۱) چیدن عناصر چسبان روی هم: --bsc-st-off-main (ارتفاع نوار بالای چسبان) و --bsc-st-off-bot
        (نوار بالا + سربرگ چسبان، هر کدوم که چسبانه) روی <html>؛ با بارگذاری/تغییر اندازه/اسکرول
        و از پیش‌نمایش زنده (window.bscStickyOffsets) دوباره حساب می‌شه.
     ۲) «چسبان هوشمند»: با اسکرول رو به پایین عناصر چسبان مخفی، رو به بالا دوباره نمایان (body.bsc-st-hidden)؛
        زیر ۹۹۲px با «موبایل چسبان» (bsc-stm-on) تنظیم هوشمند خودِ موبایل (bsc-stm-smart) ملاکه.
     ۳) حالت «چسبیده» (bsc-st-stuck*) برای ۵ کاشی «طرح» (HeaderSticky::gseSelectors()).
     فهرست همه‌ی فایل‌های این بخش: بالای resources/views/admin/themes/bootstrap-customizer/header-sticky.blade.php --}}
<script>
(function () {
    var mq = window.matchMedia('(max-width:991.98px)'); // عمداً بدون فاصله بعد از «:» — نسخه‌ی با فاصله نشانگر اسکریپت «ناوبری ثابت موبایل» در تست‌هاست
    function mobileOn() { return mq.matches && document.body.classList.contains('bsc-stm-on'); }
    // «چسبان هوشمند» مؤثر: زیر ۹۹۲px با «موبایل چسبان» تنظیم خودِ موبایل، وگرنه تنظیم دسکتاپ
    function smartOn() { var b = document.body; return mobileOn() ? b.classList.contains('bsc-stm-smart') : b.classList.contains('bsc-st-smart'); }
    window.bscStickySmartOn = smartOn;
    function h(el) { return el && el.offsetParent !== null ? el.getBoundingClientRect().height : 0; }
    function offsets() {
        var b = document.body, r = document.documentElement.style;
        var top = b.classList.contains('bsc-st-top') ? h(document.querySelector('.bsc-topbar:not(.bsc-bar)')) : 0;
        var main = b.classList.contains('bsc-st-main') ? h(document.querySelector('.bsc-main-header')) : 0;
        r.setProperty('--bsc-st-off-main', top + 'px');
        r.setProperty('--bsc-st-off-bot', (top + main) + 'px');
    }
    // حالت «چسبیده»: نشانگر صفر-ارتفاع درست قبل از سربرگ؛ وقتی سربرگ چسبانه و نشانگر بالاتر از جای
    // چسبیدنش رفته، کلاس‌های body bsc-st-stuck / -d (۹۹۲px به بالا) / -m (زیرش) — سلکتورهای ۵ کاشی «طرح».
    var hdr = document.querySelector('.bsc-main-header'), mark = null;
    if (hdr) { mark = document.createElement('div'); mark.id = 'bsStStuckMark'; mark.style.height = '0'; hdr.parentNode.insertBefore(mark, hdr); }
    function stuck() {
        var b = document.body, mob = mobileOn();
        var on = !!mark && (mob || b.classList.contains('bsc-st-main')) && window.scrollY > 0;
        if (on) {
            // جای چسبیدن = نوار ادمین (اگه هست) + نوار بالای چسبان (فقط دسکتاپ)
            var off = (parseFloat(getComputedStyle(document.documentElement).getPropertyValue('--bsc-admin-bar')) || 0)
                + (mob ? 0 : parseFloat(document.documentElement.style.getPropertyValue('--bsc-st-off-main')) || 0);
            on = mark.getBoundingClientRect().top < off;
        }
        b.classList.toggle('bsc-st-stuck', on);
        b.classList.toggle('bsc-st-stuck-d', on && !mq.matches);
        b.classList.toggle('bsc-st-stuck-m', on && mq.matches);
    }
    window.bscStickyOffsets = function () { offsets(); stuck(); };
    offsets(); stuck();
    window.addEventListener('load', window.bscStickyOffsets);
    window.addEventListener('resize', window.bscStickyOffsets);
    var last = window.scrollY;
    window.addEventListener('scroll', function () {
        offsets(); stuck();
        var b = document.body; if (!smartOn()) { b.classList.remove('bsc-st-hidden'); return; }
        var y = window.scrollY;
        b.classList.toggle('bsc-st-hidden', y > last && y > 120);
        last = y;
    }, { passive: true });
})();
</script>
