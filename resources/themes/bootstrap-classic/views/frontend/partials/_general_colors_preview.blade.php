{{-- «عمومی ‹ رنگ‌ها و طرح‌ها» — پیش‌نمایش زنده‌ی سمت سایت (داخل <script> اصلی layouts/app.blade.php، بدون تگ <script> خودش؛ طبق قانون ۴.۱۰ RULES.md). نقشه‌ی فایل‌ها: بالای resources/views/admin/themes/bootstrap-customizer/general-colors.blade.php --}}
function bscGeneralColorsPreview(field, value) {
    var msg = { field: field, value: value }, root = document.documentElement;
    if (msg.field === 'primary_color') {
        root.style.setProperty('--bs-primary', msg.value);
        var m = /^#([0-9a-f]{2})([0-9a-f]{2})([0-9a-f]{2})$/i.exec(msg.value);
        if (m) root.style.setProperty('--bs-primary-rgb', parseInt(m[1],16)+','+parseInt(m[2],16)+','+parseInt(m[3],16));
    } else if (msg.field === 'secondary_color') {
        root.style.setProperty('--bs-secondary', msg.value);
        var m2 = /^#([0-9a-f]{2})([0-9a-f]{2})([0-9a-f]{2})$/i.exec(msg.value);
        if (m2) root.style.setProperty('--bs-secondary-rgb', parseInt(m2[1],16)+','+parseInt(m2[2],16)+','+parseInt(m2[3],16));
    } else if (msg.field === 'dark_mode') {
        root.setAttribute('data-bs-theme', msg.value ? 'dark' : 'light');
    }
}
