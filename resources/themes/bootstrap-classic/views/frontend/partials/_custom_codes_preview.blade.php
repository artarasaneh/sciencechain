{{-- «عمومی ‹ کدهای دلخواه» — پیش‌نمایش زنده‌ی سمت سایت (داخل <script> اصلی layouts/app.blade.php، بدون تگ <script> خودش؛ طبق قانون ۴.۱۰ RULES.md). نقشه‌ی فایل‌ها: بالای resources/views/admin/themes/bootstrap-customizer/custom-codes.blade.php --}}
function bscCustomCodesPreview(field, value) {
    var msg = { field: field, value: value }, root = document.documentElement;
    if (msg.field === 'custom_codes_css') {
        // باید قبل از liveCss (پیش‌نمایش CSS اضافی) بیاد، طبق همون
        // اولویت واقعیِ bsc-custom-codes-css/bsc-custom-css روی سایت
        // منتشرشده.
        bscEnsureLiveStyleTag('pbc-custom-codes-css-live', 'pbc-custom-css-live').textContent = msg.value || '';
    }
}
