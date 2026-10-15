{{-- «عمومی ‹ برچسب سفید» — پیش‌نمایش زنده‌ی سمت سایت (داخل <script> اصلی layouts/app.blade.php، بدون تگ <script> خودش؛ طبق قانون ۴.۱۰ RULES.md). همان منطق App\Support\WhiteLabel::author(). نقشه‌ی فایل‌ها: بالای resources/views/admin/themes/bootstrap-customizer/white-label.blade.php --}}
function bscWhiteLabelPreview(field, value) {
    var credit = document.getElementById('bsWlCredit');
    if (field !== 'wl_author' || !credit) return;
    var name = String(value.name || '').trim(), link = String(value.link || '').trim();
    if (name === '') { name = @json(\App\Support\WhiteLabel::DEFAULT_AUTHOR_NAME); link = @json(\App\Support\WhiteLabel::DEFAULT_AUTHOR_LINK); }
    else if (!/^https?:\/\//i.test(link)) { link = ''; }
    var el = document.createElement(link ? 'a' : 'span');
    el.textContent = name;
    if (link) { el.href = link; el.target = '_blank'; el.rel = 'noopener'; }
    credit.textContent = 'طراحی و توسعه توسط ';
    credit.appendChild(el);
}
