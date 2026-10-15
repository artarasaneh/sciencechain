{{-- «عمومی ‹ آیکون‌های اشتراک‌گذاری» — پیش‌نمایش زنده‌ی سمت سایت (داخل <script> اصلی layouts/app.blade.php، بدون تگ <script> خودش؛ طبق قانون ۴.۱۰ RULES.md). نقشه‌ی فایل‌ها: بالای resources/views/admin/themes/bootstrap-customizer/share-icons.blade.php --}}
function bscShareIconsPreview(field, value) {
    var msg = { field: field, value: value }, root = document.documentElement;
    if (msg.field === 'share_icons') {
        var sv2 = msg.value || {}, slot = document.getElementById('bsShareSlot');
        if (!slot) return;
        var SH = { facebook: ['fa-brands fa-facebook-f', '#1877f2', 'فیسبوک'], pinterest: ['fa-brands fa-pinterest-p', '#e60023', 'پینترست'], whatsapp: ['fa-brands fa-whatsapp', '#25d366', 'واتساپ'], telegram: ['fa-brands fa-telegram', '#26a5e4', 'تلگرام'], twitter: ['fa-brands fa-x-twitter', '#000000', 'توییتر'], reddit: ['fa-brands fa-reddit-alien', '#ff4500', 'ردیت'], linkedin: ['fa-brands fa-linkedin-in', '#0a66c2', 'لینکدین'], email: ['fa-regular fa-envelope', '#6c757d', 'ایمیل'], print: ['fa-solid fa-print', '#6c757d', 'چاپ'], shortlink: ['fa-solid fa-link', '#6c757d', 'کپی لینک'], device: ['fa-solid fa-share-nodes', '#6c757d', 'اشتراک‌گذاری'] };
        var stype = slot.getAttribute('data-share-type'), sIcons = sv2.icons || [];
        var esc = function (t) { return String(t).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); };
        if ((sv2.types || []).indexOf(stype) === -1 || !sIcons.length) { slot.innerHTML = ''; }
        else {
            var head = (sv2.title || '').trim();
            var html = '<div class="bs-share d-flex flex-wrap align-items-center gap-2 my-4 bs-share-mode-' + esc(sv2.colorMode || 'primary-bg') + '" id="bsShare">';
            if (head) html += '<span class="bs-share-title ' + (sv2.inlineTitle ? 'bs-share-inline-title' : 'w-100 fw-bold') + '">' + esc(head) + '</span>';
            sIcons.forEach(function (k) { if (SH[k]) html += '<a href="#" class="bs-share-icon" title="' + SH[k][2] + '" data-share-key="' + k + '" style="--bs-share-brand: ' + SH[k][1] + '"><i class="' + SH[k][0] + '"></i></a>'; });
            slot.innerHTML = html + '</div>';
            slot.querySelectorAll('[data-share-key="device"]').forEach(function (a) { a.style.display = 'none'; });
            if (window.bsShareShowDevice) window.bsShareShowDevice();
        }
    }
}
