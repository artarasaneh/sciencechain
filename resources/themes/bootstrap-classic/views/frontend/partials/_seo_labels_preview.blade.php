{{-- «عمومی ‹ برچسب‌های سئو و عنوان» — پیش‌نمایش زنده‌ی تگ عنوان ابزارک‌ها (داخل <script> اصلی layouts/app.blade.php، بدون تگ <script> خودش؛ طبق قانون ۴.۱۰ RULES.md). همان تقسیم App\Support\SeoLabels::widgetTitleTag: داخل .site-footer = فوتر، بقیه = «عنوان ابزارک‌ها». نقشه‌ی فایل‌ها: بالای resources/views/admin/themes/bootstrap-customizer/seo-labels.blade.php --}}
function bscSeoWidgetTitleTagPreview(v) {
    v = v || {};
    var ok = /^(h[1-6]|p|div)$/;
    Array.prototype.forEach.call(document.querySelectorAll('.pbc-widget-title'), function (el) {
        var tag = el.closest('.site-footer') ? v.footer : v.sidebar;
        if (!ok.test(tag || '') || el.tagName.toLowerCase() === tag) return;
        var nw = document.createElement(tag);
        Array.prototype.forEach.call(el.attributes, function (a) { nw.setAttribute(a.name, a.value); });
        while (el.firstChild) nw.appendChild(el.firstChild);
        el.parentNode.replaceChild(nw, el);
    });
}
