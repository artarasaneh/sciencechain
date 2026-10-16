{{-- «سربرگ ‹ سربرگ (تنظیمات بیشتر)» — پیش‌نمایش زنده‌ی سمت سایت (داخل <script> اصلی layouts/app.blade.php، بدون تگ
     <script> خودش). شاخه‌های listener 'menu_effects' / 'header_banner' فقط این دو تابع رو صدا می‌زنن؛ BSC_PAGE_URL مشترکه.
     فهرست همه‌ی فایل‌های این بخش: بالای resources/views/admin/themes/bootstrap-customizer/header-extra.blade.php --}}
function bscHeaderExtraMenuEffectsPreview(value) {
        var me = value || {}, mb = document.body;
        mb.className = mb.className.replace(/\bbs-m[hdi]-\S+/g, '').replace(/\s+/g, ' ').trim();
        if (me.hover && me.hover !== 'default') mb.classList.add('bs-mh-' + me.hover);
        if (me.dropdown && me.dropdown !== 'default') mb.classList.add('bs-md-' + me.dropdown);
        if (me.inner && me.inner !== 'default') mb.classList.add('bs-mi-' + me.inner);
        mb.classList.toggle('bs-mo', !!me.opacity); mb.classList.toggle('bs-mbo', !!me.overlay);
}
function bscHeaderExtraDashboardPreview(value) {
    var w = document.getElementById('bsHdrDash'); if (!w) return;
    var body = w.querySelector('.bs-hdash-body');
    var id = String((value || {}).select || '').indexOf('page:') === 0 ? String(value.select).slice(5) : '';
    window.bscHdashSeq = (window.bscHdashSeq || 0) + 1; var seq = window.bscHdashSeq;
    var apply = function (html) { if (window.bscHdashSeq !== seq) return; body.innerHTML = html; w.hidden = html.trim() === ''; };
    if (!id) { apply(''); return; }
    fetch(BSC_PAGE_URL + '/' + encodeURIComponent(id), { credentials: 'same-origin' }).then(function (r) { return r.text(); }).then(apply);
}
function bscHeaderExtraBannerPreview(value) {
        var bv2 = value || {}, bn = document.getElementById('bsHdrBanner');
        if (bn) {
            var pid2 = String(bv2.select || '').indexOf('page:') === 0 ? String(bv2.select).slice(5) : '', bbody = bn.querySelector('.bs-banner-body');
            var setBanner = function (html, isHtml) {
                if (isHtml) bbody.innerHTML = html; else bbody.textContent = html;
                bn.hidden = !(bbody.textContent.trim() !== '' || (isHtml && html.trim() !== ''));
            };
            var bic = bn.querySelector('.bs-banner-icon'); bic.className = 'bs-banner-icon ' + (bv2.icon || ''); bic.hidden = !bv2.icon;
            bn.querySelector('.bs-banner-close').hidden = !!bv2.always;
            // 🐛 مثل سایت (nl2br(e($bsBnText))): متن escape و هر خط جدید <br> — قبلاً textContent یک‌خطی می‌کرد
            var bnText = bscEscapeHtml((bv2.content || '').trim()).replace(/\r?\n/g, '<br>\n');
            // 🐛 برگه‌ی بی‌محتوا/منتشرنشده (پیش‌نویس) ⇒ مثل سایت (HeaderExtra::bannerPage() === '') «محتوا» — قبلاً بنر پنهان می‌شد (۲۰۲۶-۱۰-۱۶)
            if (pid2) fetch(BSC_PAGE_URL + '/' + encodeURIComponent(pid2), { credentials: 'same-origin' }).then(function (r) { return r.text(); }).then(function (t) { setBanner(t !== '' ? t : bnText, true); });
            else setBanner(bnText, true);
        }
}
