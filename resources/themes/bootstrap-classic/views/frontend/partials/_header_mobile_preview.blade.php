{{-- «سربرگ ‹ سربرگ (موبایل)» — پیش‌نمایش زنده‌ی سمت سایت (داخل <script> اصلی layouts/app.blade.php، بدون تگ
     <script> خودش). شاخه‌های listener 'mobile_offcanvas' / 'mobile_header_pattern' فقط این دو تابع رو صدا می‌زنن.
     BSC_MM_COLOR_MODE / bscSocialMobileMode مال بخش «شبکه‌های اجتماعی» (_header_social_preview.blade.php)ان؛
     BSC_PAGE_URL مشترکه. فهرست همه‌ی فایل‌های این بخش: بالای
     resources/views/admin/themes/bootstrap-customizer/header-mobile.blade.php --}}
function bscHeaderMobileOffcanvasPreview(value) {
        var mv = value || {};
        var mAbove = document.querySelector('.bs-mm-above');
        if (mAbove) { var mS = mAbove.querySelector('.bs-mm-search'), mA = mAbove.querySelector('.bs-mm-account'); if (mS) { if (mv.aboveSearch) mS.style.removeProperty('display'); else mS.style.setProperty('display', 'none', 'important'); } if (mA) mA.style.display = mv.aboveAccount ? '' : 'none'; }
        var mSoc = document.querySelector('.bs-mm-social-wrap'); if (mSoc) mSoc.style.display = mv.belowSocial ? '' : 'none';
        var mBelow = document.querySelector('.bs-mm-below'); if (mBelow) {
            var mm = mv.colorMode && mv.colorMode !== 'default' && mv.colorMode !== 'disabled' ? mv.colorMode : '';
            var mbox = mBelow.querySelector('.bs-mm-social'); if (mbox) { BSC_MM_COLOR_MODE = mv.colorMode || 'default'; mbox.className = 'bs-mm-social d-flex flex-wrap gap-2 bs-share-mode-' + bscSocialMobileMode(BSC_MM_COLOR_MODE) + (mv.colorMode === 'disabled' ? ' bs-mm-plain' : ''); }
            var mt = mBelow.querySelector('.bs-mm-below-text'); if (mt) mt.textContent = mv.customText || '';
        }
}
function bscHeaderMobilePatternPreview(value) {
        var mpEl = document.getElementById(value.slot === 'after' ? 'bsMobAfter' : 'bsMobBefore');
        if (mpEl) {
            var mpId = String(value.select || '').indexOf('page:') === 0 ? String(value.select).slice(5) : '';
            if (!mpId) mpEl.innerHTML = ''; else fetch(BSC_PAGE_URL + '/' + encodeURIComponent(mpId), { credentials: 'same-origin' }).then(function (r) { return r.text(); }).then(function (t) { mpEl.innerHTML = t; });
        }
}
