{{-- «عمومی ‹ طرح‌بندی» — پیش‌نمایش زنده‌ی سمت سایت (داخل <script> اصلی layouts/app.blade.php، بدون تگ <script> خودش؛ طبق قانون ۴.۱۰ RULES.md). نقشه‌ی فایل‌ها: بالای resources/views/admin/themes/bootstrap-customizer/general-layout.blade.php --}}
// «نوار کناری» عمومی = مقدار «~ پیش‌فرض ~» نوار کناری بخش‌های وبلاگ/نوشته/جستجو/پروژه‌ها (آینه‌ی JS
// App\Support\GeneralLayout::resolveSidebar). bscSbReplay = آخرین پیش‌نمایش «پیش‌فرض»ِ هر بخش (یکی به ازای هر
// تابع — بعد از هر لود آیفریم هر ۵ بخش پشت‌سرهم فرستاده می‌شوند و هر کدام فقط روی صفحه‌ی خودش اثر دارد)، تا با تغییر
// زنده‌ی نوار کناری عمومی (پیام layout_sidebar) همه با مقدار تازه دوباره اجرا شوند — مستقل از ترتیب پیام‌ها.
var BSC_GLOBAL_SIDEBAR = @json(\App\Support\GeneralLayout::sidebar()), bscSbReplay = [];
function bscSbResolve(v, fn) {
    v = v || {};
    bscSbReplay = bscSbReplay.filter(function (r) { return r.fn !== fn; });
    if (v.sidebar === 'default') {
        bscSbReplay.push({ fn: fn, v: v });
        return Object.assign({}, v, { sidebar: BSC_GLOBAL_SIDEBAR });
    }
    return v;
}
function bscGeneralLayoutPreview(field, value) {
    var msg = { field: field, value: value }, root = document.documentElement;
    if (msg.field === 'layout_extras') {
        var lx = msg.value || {};
        var lw = parseInt(lx.siteWidth, 10);
        if (lw > 0) { document.body.style.setProperty('--bsc-site-width', Math.max(320, Math.min(3000, lw)) + 'px'); document.body.classList.add('bsc-site-width'); }
        document.body.classList.toggle('bsc-sticky-sidebar', !!lx.stickySidebar);
        document.body.classList.toggle('bsc-no-responsive', !!lx.disableResponsive);
    } else if (msg.field === 'layout_sidebar') {
        BSC_GLOBAL_SIDEBAR = msg.value || 'none';
        bscSbReplay.slice().forEach(function (r) { r.fn(r.v); });
    } else if (msg.field === 'layout_mode') {
        document.body.className = document.body.className.replace(/\blayout-\S+/g, '').trim();
        document.body.classList.add('layout-' + msg.value);
    }
}
