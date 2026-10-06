{{-- ═══ «فرم جستجوی سربرگ» — تأخیر رندر فرم‌های مخفی + آینه‌ی JS ═══
     یک‌بار از <head> لایوت تم، بعد از _delay_render_core، include می‌شه.
     - رندر PHP (منبع واحد): App\Support\HeaderSearchForm
     - bsHeaderSearchDeferred(): آینه‌ی HeaderSearchForm::hidden() برای پیش‌نمایش
       زنده‌ی المان «جستجو» (bscRenderTopbarElement).
     - فقط فرم‌های مخفی (کشویی المان «جستجو»، منوی موبایل) — تصمیم کاربر.
       ساخت با اولین تعامل (bsOnFirstInteraction) یا قبل از باز شدن
       کشویی/بوم خاموشی که فرم داخلشه (show.bs.dropdown / show.bs.offcanvas). --}}
<script>
    var BSC_HS_DELAY = @json(\App\Support\HeaderSearchForm::delayEnabled());

    /* آینه‌ی HeaderSearchForm::hidden() */
    function bsHeaderSearchDeferred(formHtml) {
        return (BSC_HS_DELAY && !window.bsInteracted) ? '<template class="bs-hs-tpl">' + formHtml + '</template>' : formHtml;
    }

    /* ساخت یک‌باره (idempotent) */
    function bsHeaderSearchHydrate() {
        document.querySelectorAll('template.bs-hs-tpl').forEach(function (t) { t.replaceWith(t.content.cloneNode(true)); });
    }
    bsOnFirstInteraction(bsHeaderSearchHydrate);
    // ضمانت: قبل از باز شدن کشویی (المان «جستجو») یا بوم خاموش (منوی موبایل) فرم ساخته می‌شه
    ['show.bs.dropdown', 'show.bs.offcanvas'].forEach(function (ev) {
        document.addEventListener(ev, function (e) {
            var box = ev === 'show.bs.dropdown' ? (e.target && e.target.parentElement) : e.target;
            if (box && box.querySelector && box.querySelector('template.bs-hs-tpl')) bsHeaderSearchHydrate();
        });
    });
</script>
