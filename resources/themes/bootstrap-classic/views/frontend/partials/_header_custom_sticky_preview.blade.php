{{-- «سربرگ ‹ سربرگ (الگوی دلخواه)» ‹ سربرگ چسبان دلخواه — پیش‌نمایش زنده‌ی سمت سایت (داخل
     <script> اصلی layouts/app.blade.php، بدون تگ <script> خودش). فیلد header_sticky از
     sections/header-pattern.js. فهرست همه‌ی فایل‌های این بخش: بالای
     resources/views/admin/themes/bootstrap-customizer/header-pattern.blade.php --}}
var BSC_CS_PATTERN = @json(\App\Support\HeaderCustomSticky::patternPreviewState());
function bscHeaderStickyPreview(v) {
    v = v || {};
    window.bscCsLast = v;
    var el = document.getElementById('bsCustomSticky');
    if (!el) return;
    // «سربرگ ‹ سربرگ (چسبان)» ‹ «ساخت سربرگ چسبان دلخواه» هم همین موتور رو روشن می‌کنه
    // (آینه‌ی App\Support\HeaderCustomSticky؛ وضعیت اون صفحه از _header_sticky_preview)
    var pg = window.bscCsPage || (typeof BSC_CS_PAGE !== 'undefined' ? BSC_CS_PAGE : { custom: false, smart: false });
    var on = v.enabled || pg.custom;
    el.dataset.smart = (v.smart || (pg.custom && pg.smart)) ? '1' : '0';
    var id = on && String(v.select || '').indexOf('page:') === 0 ? String(v.select).slice(5) : '';
    window.bscCsSeq = (window.bscCsSeq || 0) + 1; var seq = window.bscCsSeq;
    var apply = function (html) {
        if (window.bscCsSeq !== seq) return; // پاسخ کهنه‌ی درخواست قبلی
        el.innerHTML = html; el.hidden = html.trim() === '';
        if (window.bscCustomStickyUpdate) window.bscCustomStickyUpdate();
    };
    if (!id) { apply(''); return; }
    fetch(BSC_PAGE_URL + '/' + encodeURIComponent(id), { credentials: 'same-origin' }).then(function (r) { return r.text(); }).then(apply);
}
