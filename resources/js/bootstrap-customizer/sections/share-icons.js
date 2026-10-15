// «عمومی ‹ آیکون‌های اشتراک‌گذاری» (بوت‌استرپ کاستومایزر) — کل JS پنل این بخش (RULES.md ۴.۱۰). bootstrap-customizer.js فقط
// import و در همون نقطه‌ی قبلی صدا می‌زنه (ترتیب اجرا و listenerها عیناً قبلی).
// فهرست همه‌ی فایل‌های این بخش: بالای resources/views/admin/themes/bootstrap-customizer/share-icons.blade.php

// GSE_TARGETS['share-title'|'share-container'|'share-icons'|'share-inline-title']
// — طبق قانون ۴.۸ RULES.md، جدا شده از bootstrap-customizer.js (که
// GSE_TARGETS اصلی رو تعریف می‌کنه) و اونجا با
// Object.assign(GSE_TARGETS, SHARE_ICONS_GSE_TARGETS) merge می‌شه.
//
// صفحه‌ی «عمومی ‹ آیکون‌های اشتراک‌گذاری» — بخش «طرح»، ۴ کاشی. «آیکون‌ها»
// و «عنوان درون خطی» (hasHover:true) حالت هاور هم دارن، «عنوان»/«کانتینر»
// ندارن.
export const SHARE_ICONS_GSE_TARGETS = {
    'share-title':        { label: 'عنوان',            hasHover: false, hasDisplay: true, selector: '.bs-share-title', draftKey: 'share_title_style' },
    'share-container':    { label: 'کانتینر',           hasHover: false, hasDisplay: true, selector: '.bs-share', draftKey: 'share_container_style' },
    'share-icons':        { label: 'آیکون‌ها',           hasHover: true,  hasDisplay: true, selector: '.bs-share-icon', draftKey: 'share_icons_style' },
    'share-inline-title': { label: 'عنوان درون خطی',    hasHover: true,  hasDisplay: true, selector: '.bs-share-inline-title', draftKey: 'share_inline_title_style' },
};

/** کلیدهای draft — spread در همون جای قبلی. */
export function shareIconsDraft() {
    return {
        share_post_types: Array.from(document.querySelectorAll('[data-share-post-type]:checked')).map(el => el.dataset.sharePostType),
        share_icons_enabled: Array.from(document.querySelectorAll('[data-share-icon]:checked')).map(el => el.dataset.shareIcon),
        share_title: window.pbcInitialShareTitle || '',
        share_color_mode: window.pbcInitialShareColorMode || 'primary-bg',
        share_inline_title_enabled: !!window.pbcInitialShareInlineTitleEnabled,
    };
}

/**
 * نوع پست/آیکون‌ها/عنوان/حالت رنگ/عنوان درون خطی + پیش‌نمایش زنده.
 * @param {{draft: Object, sendPreview: Function}} deps
 */
export function initShareIconsSection({ draft, sendPreview }) {
    /* ═════════════════════ «عمومی ‹ آیکون‌های اشتراک‌گذاری» (Capture #83) ═════════════════════ */
    document.querySelectorAll('[data-share-post-type]').forEach(el => {
        el.addEventListener('change', () => {
            draft.share_post_types = Array.from(document.querySelectorAll('[data-share-post-type]:checked')).map(e => e.dataset.sharePostType);
        });
    });
    document.querySelectorAll('[data-share-icon]').forEach(el => {
        el.addEventListener('change', () => {
            draft.share_icons_enabled = Array.from(document.querySelectorAll('[data-share-icon]:checked')).map(e => e.dataset.shareIcon);
        });
    });
    document.getElementById('pbcShareTitle').addEventListener('input', function () {
        draft.share_title = this.value;
    });
    // پیش‌نمایش زنده‌ی «آیکون‌های اشتراک‌گذاری»
    function sendSharePreview() {
        sendPreview('share_icons', { types: draft.share_post_types, icons: draft.share_icons_enabled, title: draft.share_title, colorMode: draft.share_color_mode, inlineTitle: draft.share_inline_title_enabled });
    }
    document.querySelectorAll('[data-share-post-type],[data-share-icon],#pbcShareColorMode,#pbcShareInlineTitleEnabled').forEach(el => el.addEventListener('change', () => setTimeout(sendSharePreview, 0)));
    document.getElementById('pbcShareTitle').addEventListener('input', () => setTimeout(sendSharePreview, 0));
    document.getElementById('pbcShareColorMode').addEventListener('change', function () {
        draft.share_color_mode = this.value;
    });
    const shareInlineTitleTile = document.getElementById('pbcOpenShareInlineTitleStyle');
    document.getElementById('pbcShareInlineTitleEnabled').addEventListener('change', function () {
        draft.share_inline_title_enabled = this.checked;
        shareInlineTitleTile.style.display = this.checked ? '' : 'none';
    });
}

/**
 * ارسال دوباره بعد از ناوبری داخل آیفریم (🐛 audit ۲۰۲۶-۱۰-۱۵).
 * @param {Object} draft
 * @param {Function} sendPreview
 */
export function resendShareIconsPreview(draft, sendPreview) {
    sendPreview('share_icons', { types: draft.share_post_types, icons: draft.share_icons_enabled, title: draft.share_title, colorMode: draft.share_color_mode, inlineTitle: draft.share_inline_title_enabled });
}
