{{-- «عمومی ‹ طرح‌بندی» — پیش‌نمایش زنده‌ی سمت سایت (داخل <script> اصلی layouts/app.blade.php، بدون تگ <script> خودش؛ طبق قانون ۴.۱۰ RULES.md). نقشه‌ی فایل‌ها: بالای resources/views/admin/themes/bootstrap-customizer/general-layout.blade.php --}}
function bscGeneralLayoutPreview(field, value) {
    var msg = { field: field, value: value }, root = document.documentElement;
    if (msg.field === 'layout_extras') {
        var lx = msg.value || {};
        var lw = parseInt(lx.siteWidth, 10);
        if (lw > 0) { document.body.style.setProperty('--bsc-site-width', Math.max(320, Math.min(3000, lw)) + 'px'); document.body.classList.add('bsc-site-width'); }
        document.body.classList.toggle('bsc-sticky-sidebar', !!lx.stickySidebar);
        document.body.classList.toggle('bsc-no-responsive', !!lx.disableResponsive);
    } else if (msg.field === 'layout_mode') {
        document.body.className = document.body.className.replace(/\blayout-\S+/g, '').trim();
        document.body.classList.add('layout-' + msg.value);
    }
}
