{{-- ═══ «شعار لوگو» — تأخیر رندر بدون جابه‌جایی + آینه‌ی JS ═══
     یک‌بار از <head> لایوت تم، بعد از _delay_render_core، include می‌شه.
     - رندر PHP (منبع واحد): App\Support\LogoSlogan
     - bsLogoSloganHtml(): آینه‌ی دقیق LogoSlogan::render() — برای پیش‌نمایش
       زنده‌ی المان‌های «لوگو»/«لوگوی جایگزین» (bscRenderTopbarElement).
     - تأخیر («سرعت و عملکرد ‹ اجزای تأخیر رندر ‹ متن راهنمای لوگو»): span
       بدون text node؛ ::before همون متن رو نامرئی چیدمان می‌کنه تا جعبه از
       اول اندازه‌ی نهایی رو داشته باشه (CLS صفر). با اولین تعامل
       (bsOnFirstInteraction)، text node واقعی ساخته می‌شه. --}}
<style>
    [data-bs-defer-text]::before { content: attr(data-bs-defer-text); visibility: hidden; }
</style>
<script>
    var BSC_SLOGAN_DELAY = @json(\App\Support\LogoSlogan::delayEnabled());

    /* آینه‌ی LogoSlogan::render() */
    function bsLogoSloganHtml(slogan, cls) {
        var E = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[c]; }); };
        slogan = (slogan == null ? '' : String(slogan)).trim();
        if (slogan === '') return '';
        return (BSC_SLOGAN_DELAY && !window.bsInteracted)
            ? '<span class="' + E(cls) + '" data-bs-defer-text="' + E(slogan) + '"></span>'
            : '<span class="' + E(cls) + '">' + E(slogan) + '</span>';
    }

    bsOnFirstInteraction(function () {
        document.querySelectorAll('[data-bs-defer-text]').forEach(function (el) {
            el.textContent = el.getAttribute('data-bs-defer-text');
            el.removeAttribute('data-bs-defer-text');
        });
    });
</script>
