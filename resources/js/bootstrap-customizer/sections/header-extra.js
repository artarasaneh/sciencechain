// «سربرگ ‹ سربرگ (تنظیمات بیشتر)» (بوت‌استرپ کاستومایزر) — JS مخصوص این بخش.
// wirePillToggle و openIconPicker کمکی‌های مشترک bootstrap-customizer.js‌ان و به‌صورت پارامتر میان.
// فهرست همه‌ی فایل‌های این بخش: بالای
// resources/views/admin/themes/bootstrap-customizer/header-extra.blade.php

/**
 * GSE_TARGETS این بخش — همون نقطه‌ی قبلی (بعد از «سربرگ (موبایل)») و همون ترتیب، تا ترتیب کلیدهای
 * *_style در payload انتشار ثابت بمونه.
 * @param {Object} GSE_TARGETS
 */
export function registerHeaderExtraGseTargets(GSE_TARGETS) {
    // «سربرگ (تنظیمات بیشتر)» (Capture99) — طبق تصریح دقیق کاربر، فقط
    // «آیکون» (بنر سربرگ) تب شناور داره.
    GSE_TARGETS['header-extra-container']  = { label: 'کانتینر سربرگ', hasHover: false, hasDisplay: true, selector: null, draftKey: 'header_extra_container_style' };
    GSE_TARGETS['header-extra-banner-icon']= { label: 'آیکون',         hasHover: true,  hasDisplay: true, selector: null, draftKey: 'header_extra_banner_icon_style' };
    GSE_TARGETS['header-extra-banner-top'] = { label: 'بنر بالا',      hasHover: false, hasDisplay: true, selector: null, draftKey: 'header_extra_banner_top_style' };
}

/**
 * کلیدهای draft این بخش — با spread در همون جای قبلی literal اصلی draft.
 * @returns {Object}
 */
export function headerExtraDraft() {
    return {
        menu_hover_bg_overlay_enabled: document.getElementById('pbcMenuHoverBgOverlayEnabled').classList.contains('is-active'),
        menu_hover_opacity_enabled: document.getElementById('pbcMenuHoverOpacityEnabled').classList.contains('is-active'),
        menu_hover_effect: document.getElementById('pbcMenuHoverEffect').value,
        menu_dropdown_effect: document.getElementById('pbcMenuDropdownEffect').value,
        menu_inner_effect: document.getElementById('pbcMenuInnerEffect').value,
        header_extra_dashboard_select: document.getElementById('pbcHeaderExtraDashboardSelect').value,
        header_banner_select: document.getElementById('pbcHeaderBannerSelect').value,
        header_banner_content: document.getElementById('pbcHeaderBannerContent').value,
        header_banner_always_show: document.getElementById('pbcHeaderBannerAlwaysShow').classList.contains('is-active'),
        header_banner_icon: document.getElementById('pbcHeaderBannerIconPick').dataset.icon || '',
    };
}

/**
 * listenerهای پنل (همون ترتیب قبلی).
 * @param {{draft: Object, wirePillToggle: Function, openIconPicker: Function}} deps
 */
export function initHeaderExtraSection({ draft, wirePillToggle, openIconPicker }) {
    wirePillToggle('pbcMenuHoverBgOverlayEnabled', 'menu_hover_bg_overlay_enabled');
    wirePillToggle('pbcMenuHoverOpacityEnabled', 'menu_hover_opacity_enabled');
    document.getElementById('pbcMenuHoverEffect').addEventListener('change', function () {
        draft.menu_hover_effect = this.value;
    });
    document.getElementById('pbcMenuDropdownEffect').addEventListener('change', function () {
        draft.menu_dropdown_effect = this.value;
    });
    document.getElementById('pbcMenuInnerEffect').addEventListener('change', function () {
        draft.menu_inner_effect = this.value;
    });
    document.getElementById('pbcHeaderExtraDashboardSelect').addEventListener('change', function () {
        draft.header_extra_dashboard_select = this.value;
    });
    document.getElementById('pbcHeaderBannerSelect').addEventListener('change', function () {
        draft.header_banner_select = this.value;
        syncBannerEditBtn();
    });
    // مداد «بنر بالا»: برگه‌ی انتخاب‌شده در ویرایشگر آرت‌منتور (زبانه‌ی جدید)؛ روی «پیش‌فرض» غیرفعال
    const bannerEditBtn = document.getElementById('pbcHeaderBannerEditBtn');
    function syncBannerEditBtn() {
        const on = String(draft.header_banner_select || '').startsWith('page:');
        bannerEditBtn.style.opacity = on ? '' : '.4';
        bannerEditBtn.style.cursor = on ? '' : 'not-allowed';
        bannerEditBtn.setAttribute('aria-disabled', on ? 'false' : 'true');
    }
    bannerEditBtn.addEventListener('click', function () {
        const sel = String(draft.header_banner_select || '');
        if (!sel.startsWith('page:')) return;
        window.open(this.dataset.editUrl.replace('__ID__', encodeURIComponent(sel.slice(5))), '_blank', 'noopener');
    });
    document.getElementById('pbcHeaderBannerContent').addEventListener('input', function () {
        draft.header_banner_content = this.value;
    });
    wirePillToggle('pbcHeaderBannerAlwaysShow', 'header_banner_always_show');
    document.getElementById('pbcHeaderBannerIconPick').addEventListener('click', function () {
        const btn = this;
        openIconPicker(cls => {
            btn.dataset.icon = cls;
            btn.innerHTML = '<i class="' + cls + '"></i>';
            draft.header_banner_icon = cls;
            bannerIconClear.style.display = '';
        });
    });
    // ✕ حذف آیکون بنر (پیام پیش‌نمایش رو listener کلیک صفحه می‌فرسته)
    const bannerIconClear = document.getElementById('pbcHeaderBannerIconClear');
    bannerIconClear.addEventListener('click', function () {
        const btn = document.getElementById('pbcHeaderBannerIconPick');
        btn.dataset.icon = '';
        btn.innerHTML = '<i class="fa-regular fa-image"></i>';
        draft.header_banner_icon = '';
        this.style.display = 'none';
    });
}

/**
 * پیش‌نمایش زنده‌ی افکت‌های منو + بنر (با هر click/input/change در صفحه‌ی این بخش) — همون نقطه‌ی قبلی.
 * @param {{draft: Object, sendPreview: Function}} deps
 */
export function initHeaderExtraLivePreview({ draft, sendPreview }) {
    ['click', 'input', 'change'].forEach(ev => document.querySelector('[data-page="header-extra"]').addEventListener(ev, () => setTimeout(() => resendHeaderExtraPreview(draft, sendPreview), 150)));
}

/**
 * پیام‌های پیش‌نمایش این بخش از روی draft — هم با هر تغییر پنل، هم در بلوک iframe load
 * (bootstrap-customizer.js) تا با ناوبری داخل آیفریم گم نشن (قانون ۴.۱).
 * @param {Object} draft
 * @param {Function} sendPreview
 */
export function resendHeaderExtraPreview(draft, sendPreview) {
    sendPreview('menu_effects', { hover: draft.menu_hover_effect, dropdown: draft.menu_dropdown_effect, inner: draft.menu_inner_effect, opacity: draft.menu_hover_opacity_enabled, overlay: draft.menu_hover_bg_overlay_enabled });
    sendPreview('header_banner', { select: draft.header_banner_select, content: draft.header_banner_content, always: draft.header_banner_always_show, icon: draft.header_banner_icon });
    sendPreview('header_dashboard', { select: draft.header_extra_dashboard_select });
}
