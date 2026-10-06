{{-- ═══ «پنل مخفی سربرگ» (المان «محتوای کشویی») — تأخیر رندر ═══
     یک‌بار از <head> لایوت تم، بعد از _delay_render_core، include می‌شه.
     رندر PHP: App\Support\HeaderHiddenPanel. محتوای برگه داخل
     <template class="bs-hp-tpl"> تا اولین تعامل (bsOnFirstInteraction) یا
     قبل از باز شدن همون کشویی (show.bs.dropdown). آینه‌ی JS عمداً تأخیر
     نداره — دلیلش در کامنت کلاس PHP. --}}
<script>
    /* ساخت یک‌باره (idempotent) */
    function bsHeaderHiddenPanelHydrate() {
        document.querySelectorAll('template.bs-hp-tpl').forEach(function (t) { t.replaceWith(t.content.cloneNode(true)); });
    }
    bsOnFirstInteraction(bsHeaderHiddenPanelHydrate);
    // ضمانت: حتی بدون هیچ رویداد تعاملی، قبل از باز شدن پنل محتوا ساخته می‌شه
    document.addEventListener('show.bs.dropdown', function (e) {
        var box = e.target && e.target.parentElement;
        if (box && box.querySelector('template.bs-hp-tpl')) bsHeaderHiddenPanelHydrate();
    });
</script>
