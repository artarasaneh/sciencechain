// «عمومی ‹ برچسب سفید» (بوت‌استرپ کاستومایزر) — کل JS پنل این بخش (RULES.md ۴.۱۰). bootstrap-customizer.js فقط
// import و در همون نقطه‌ی قبلی صدا می‌زنه.
// فهرست همه‌ی فایل‌های این بخش: بالای resources/views/admin/themes/bootstrap-customizer/white-label.blade.php

import { uploadBrandingImage } from '../branding-image-upload.js';

// پیش‌نمایش زنده فقط برای «سازنده» (پاورقی سایت داخل آیفریم)؛ آیکون منو/نام هسته/کارت قالب روی پنل مدیریت‌اند،
// نه سایت ⇒ چیزی در آیفریم برای نشان دادن ندارند (بعد از «انتشار» در همان صفحه‌های مدیریت دیده می‌شوند).

// بلندترین ضلع هر تصویر — آینه‌ی App\Support\WhiteLabel::storeMenuIcon()/storeThemeImage() (سرور هم دوباره اعمال می‌کنه)
const MENU_ICON_MAX_SIDE = 256;
const THEME_IMAGE_MAX_SIDE = 1200;

/** کلیدهای draft — spread در همون جای قبلی. */
export function whiteLabelDraft() {
    return {
        wl_menu_icon: document.getElementById('pbcWlMenuIconUrl').value,
        wl_theme_name: document.getElementById('pbcWlThemeName').value,
        wl_theme_description: document.getElementById('pbcWlThemeDescription').value,
        wl_theme_image: document.getElementById('pbcWlThemeImageUrl').value,
        wl_plugin_name: document.getElementById('pbcWlPluginName').value,
        wl_author_name: document.getElementById('pbcWlAuthorName').value,
        wl_author_link: document.getElementById('pbcWlAuthorLink').value,
    };
}

/**
 * دکمه‌ی «بارگذاری»: فایل واقعی به سرور (uploadBrandingImage) — نه data-URI داخل DB با سقف ~۳۰KB
 * (۲۰۲۶-۱۰-۱۹، همون الگوی sections/header-logo.js). کادر آدرس همچنان آدرس دستی/قدیمی رو قبول می‌کنه.
 */
function wireWlUploadField(draft, pickId, fileId, urlId, draftKey, uploadUrl, maxSide) {
    const urlEl = document.getElementById(urlId);
    const fileEl = document.getElementById(fileId);
    const pickEl = document.getElementById(pickId);
    urlEl.addEventListener('input', () => { draft[draftKey] = urlEl.value; });
    pickEl.addEventListener('click', () => { fileEl.value = ''; fileEl.click(); });
    fileEl.addEventListener('change', function () {
        const file = this.files && this.files[0];
        if (!file) return;
        const label = pickEl.textContent;
        pickEl.textContent = '…'; pickEl.disabled = true;
        uploadBrandingImage(file, uploadUrl, maxSide)
            .then(url => { urlEl.value = url; draft[draftKey] = url; })
            .catch(err => alert(err.message))
            .finally(() => { pickEl.textContent = label; pickEl.disabled = false; fileEl.value = ''; });
    });
}

/**
 * ۲ تصویر + ۵ متن؛ نام/لینک سازنده ⇒ پیش‌نمایش زنده‌ی پاورقی.
 * @param {{draft: Object, sendPreview: Function}} deps
 */
export function initWhiteLabelSection({ draft, sendPreview }) {
    wireWlUploadField(draft, 'pbcWlMenuIconPick', 'pbcWlMenuIconFile', 'pbcWlMenuIconUrl', 'wl_menu_icon', window.pbcWlMenuIconUploadUrl, MENU_ICON_MAX_SIDE);
    wireWlUploadField(draft, 'pbcWlThemeImagePick', 'pbcWlThemeImageFile', 'pbcWlThemeImageUrl', 'wl_theme_image', window.pbcWlThemeImageUploadUrl, THEME_IMAGE_MAX_SIDE);
    [
        ['pbcWlThemeName', 'wl_theme_name'],
        ['pbcWlThemeDescription', 'wl_theme_description'],
        ['pbcWlPluginName', 'wl_plugin_name'],
        ['pbcWlAuthorName', 'wl_author_name'],
        ['pbcWlAuthorLink', 'wl_author_link'],
    ].forEach(([elId, key]) => {
        document.getElementById(elId).addEventListener('input', function () {
            draft[key] = this.value;
            if (key === 'wl_author_name' || key === 'wl_author_link') resendWhiteLabelPreview(draft, sendPreview);
        });
    });
}

/**
 * ارسال (دوباره، بعد از ناوبری داخل آیفریم) سازنده‌ی پاورقی.
 * @param {Object} draft
 * @param {Function} sendPreview
 */
export function resendWhiteLabelPreview(draft, sendPreview) {
    sendPreview('wl_author', { name: draft.wl_author_name, link: draft.wl_author_link });
}
