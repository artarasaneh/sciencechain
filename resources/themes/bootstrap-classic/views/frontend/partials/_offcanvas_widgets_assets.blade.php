{{-- ═══ «ابزارک‌های بوم خاموش» — CSS + تأخیر رندر + آینه‌ی JS ═══
     یک‌بار از <head> لایوت تم، بعد از _delay_render_core، include می‌شه.
     - رندر PHP (منبع واحد): App\Support\OffcanvasWidgets
     - bsOffcanvasWidgetsHtml(): آینه‌ی OffcanvasWidgets::render() برای پیش‌نمایش
       زنده‌ی المان «نوار کناری بوم خاموش» (bscRenderTopbarElement). ابزارک‌ها
       فقط سمت سرور رندر می‌شن ⇒ HTML آماده در BSC_OC_WIDGETS_HTML.
     - تأخیر («سرعت و عملکرد ‹ اجزای تأخیر رندر ‹ ابزارک‌های بوم خاموش»):
       ابزارک‌ها داخل <template class="bs-oc-tpl"> تا اولین تعامل
       (bsOnFirstInteraction) یا باز شدن پنل (show.bs.offcanvas). --}}
<style>
    .bsc-oc-widgets { margin-top: 1rem; padding-top: 1rem; border-top: 1px solid var(--bs-border-color); }
</style>
<script>
    var BSC_OC_WIDGETS_DELAY = @json(\App\Support\OffcanvasWidgets::delayEnabled());
    // فقط برای ادمین (کاستومایزر فقط-ادمینه و آینه فقط در پیش‌نمایش زنده اجرا
    // می‌شه) — بازدیدکننده‌ها HTML تکراری ابزارک‌ها رو در <head> دریافت نمی‌کنن.
    var BSC_OC_WIDGETS_HTML = @json(auth()->check() && auth()->user()->hasAnyRole(['admin', 'super-admin']) ? \App\Support\OffcanvasWidgets::innerHtml() : '');

    /* آینه‌ی OffcanvasWidgets::render() */
    function bsOffcanvasWidgetsHtml() {
        if (BSC_OC_WIDGETS_HTML === '') return '';
        var body = (BSC_OC_WIDGETS_DELAY && !window.bsInteracted) ? '<template class="bs-oc-tpl">' + BSC_OC_WIDGETS_HTML + '</template>' : BSC_OC_WIDGETS_HTML;
        return '<div class="bsc-oc-widgets">' + body + '</div>';
    }

    /* ساخت یک‌باره (idempotent) */
    function bsOffcanvasWidgetsHydrate() {
        document.querySelectorAll('template.bs-oc-tpl').forEach(function (t) { t.replaceWith(t.content.cloneNode(true)); });
    }
    bsOnFirstInteraction(bsOffcanvasWidgetsHydrate);
    // ضمانت: حتی بدون هیچ رویداد تعاملی، قبل از باز شدن پنل ابزارک‌ها ساخته می‌شن
    document.addEventListener('show.bs.offcanvas', function (e) {
        if (e.target && e.target.querySelector && e.target.querySelector('template.bs-oc-tpl')) bsOffcanvasWidgetsHydrate();
    });
</script>
