{{-- «سربرگ ‹ سربرگ (چسبان)» — پیش‌نمایش زنده‌ی سمت سایت (داخل <script> اصلی layouts/app.blade.php،
     بدون تگ <script> خودش). آینه‌ی App\Support\HeaderSticky؛ از شاخه‌ی listener 'sticky_header' صدا زده می‌شه.
     فهرست همه‌ی فایل‌های این بخش: بالای resources/views/admin/themes/bootstrap-customizer/header-sticky.blade.php --}}
function bscHeaderStickyPagePreview(value) {
    var stv = value || {}, stT = stv.type, sb = document.body;
    sb.classList.toggle('bsc-st-main', stT === null || stT === undefined || ['main-sticky', 'all-headers', 'topbar-plus-main', 'bottombar-plus-main', 'custom'].indexOf(stT) !== -1);
    sb.classList.toggle('bsc-st-top', ['topbar-sticky', 'all-headers', 'topbar-plus-main', 'topbar-plus-bottombar'].indexOf(stT) !== -1);
    sb.classList.toggle('bsc-st-bot', ['bottombar-sticky', 'all-headers', 'bottombar-plus-main', 'topbar-plus-bottombar'].indexOf(stT) !== -1);
    sb.classList.toggle('bsc-st-smart', !!stv.smart && (sb.classList.contains('bsc-st-main') || sb.classList.contains('bsc-st-top') || sb.classList.contains('bsc-st-bot')));
    if (!sb.classList.contains('bsc-st-smart')) sb.classList.remove('bsc-st-hidden');
    if (window.bscStickyOffsets) window.bscStickyOffsets();
}
