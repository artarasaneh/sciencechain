{{-- «سربرگ ‹ سربرگ (چسبان)» — پیش‌نمایش زنده‌ی سمت سایت (داخل <script> اصلی layouts/app.blade.php،
     بدون تگ <script> خودش). آینه‌ی App\Support\HeaderSticky؛ از شاخه‌ی listener 'sticky_header' صدا زده می‌شه.
     فهرست همه‌ی فایل‌های این بخش: بالای resources/views/admin/themes/bootstrap-customizer/header-sticky.blade.php --}}
var BSC_CS_PAGE = @json(\App\Support\HeaderSticky::customPreviewState());
function bscHeaderStickyPagePreview(value) {
    var stv = value || {}, stT = stv.type, sb = document.body;
    sb.classList.toggle('bsc-st-main', stT === null || stT === undefined || ['main-sticky', 'all-headers', 'topbar-plus-main', 'bottombar-plus-main'].indexOf(stT) !== -1);
    sb.classList.toggle('bsc-st-top', ['topbar-sticky', 'all-headers', 'topbar-plus-main', 'topbar-plus-bottombar'].indexOf(stT) !== -1);
    sb.classList.toggle('bsc-st-bot', ['bottombar-sticky', 'all-headers', 'bottombar-plus-main', 'topbar-plus-bottombar'].indexOf(stT) !== -1);
    sb.classList.toggle('bsc-st-smart', !!stv.smart && (sb.classList.contains('bsc-st-main') || sb.classList.contains('bsc-st-top') || sb.classList.contains('bsc-st-bot')));
    // «موبایل چسبان» (آینه‌ی HeaderSticky::mobileClass())
    sb.classList.toggle('bsc-stm-on', stv.mobile === 'sticky' || stv.mobile === 'smart-sticky');
    sb.classList.toggle('bsc-stm-smart', stv.mobile === 'smart-sticky');
    if (!(window.bscStickySmartOn ? window.bscStickySmartOn() : sb.classList.contains('bsc-st-smart'))) sb.classList.remove('bsc-st-hidden');
    if (window.bscStickyOffsets) window.bscStickyOffsets();
    // «ساخت سربرگ چسبان دلخواه» → موتور سربرگ چسبان دلخواهِ «الگوی دلخواه» (_header_custom_sticky_preview)
    window.bscCsPage = { custom: stT === 'custom', smart: !!stv.smart };
    if (typeof bscHeaderStickyPreview === 'function') bscHeaderStickyPreview(window.bscCsLast || BSC_CS_PATTERN);
}
