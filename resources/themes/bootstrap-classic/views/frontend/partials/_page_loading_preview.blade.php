{{-- «عمومی ‹ بارگذاری صفحه» — پیش‌نمایش زنده‌ی سمت سایت (داخل <script> اصلی layouts/app.blade.php، بدون تگ <script> خودش؛ طبق قانون ۴.۱۰ RULES.md). نقشه‌ی فایل‌ها: بالای resources/views/admin/themes/bootstrap-customizer/page-loading.blade.php --}}
function bscPageLoadingPreview(field, value) {
    var msg = { field: field, value: value }, root = document.documentElement;
    if (msg.field === 'page_loading') {
        var pv = msg.value || {}, plEl = document.getElementById('bscPageLoading');
        if (plEl) plEl.remove();
        if (pv.enabled) {
            plEl = document.createElement('div'); plEl.id = 'bscPageLoading'; plEl.className = 'bsc-pl bsc-pl-' + (pv.effect || 'fade');
            var pl = document.createElement('div'); pl.className = 'bsc-pl-loader';
            if (pv.type === 'image') pl.innerHTML = pv.image ? '<img src="' + String(pv.image).replace(/"/g, '&quot;') + '" alt="">' : '<span class="bsc-pl-spin"></span>';
            else if (pv.type === 'percentage') pl.innerHTML = '<span class="bsc-pl-pct">100%</span>';
            plEl.appendChild(pl); document.body.insertBefore(plEl, document.body.firstChild);
            // نمایش کوتاه برای دیدن افکت؛ بعد حذف
            setTimeout(function () { plEl.classList.add('is-done'); setTimeout(function () { plEl.classList.add('is-gone'); }, 900); }, 900);
        }
    }
}
