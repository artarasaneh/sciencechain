{{-- «عمومی ‹ صفحه خطا ۴۰۴» — پیش‌نمایش زنده‌ی سمت سایت (داخل <script> اصلی layouts/app.blade.php، بدون تگ <script> خودش؛ طبق قانون ۴.۱۰ RULES.md). نقشه‌ی فایل‌ها: بالای resources/views/admin/themes/bootstrap-customizer/page-404.blade.php --}}
function bscPage404Preview(field, value) {
    var msg = { field: field, value: value }, root = document.documentElement;
    if (msg.field === 'page_404_description') {
        var descEl = document.getElementById('bs404Description');
        if (descEl) descEl.textContent = msg.value || '';
    } else if (msg.field === 'page_404_button_text') {
        var btnEl = document.getElementById('bs404ButtonText');
        if (btnEl) btnEl.textContent = msg.value || '';
    }
}
