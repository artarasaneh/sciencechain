// «عمومی ‹ برچسب سفید» (بوت‌استرپ کاستومایزر) — کل JS پنل این بخش (RULES.md ۴.۱۰). bootstrap-customizer.js فقط
// import و در همون نقطه‌ی قبلی صدا می‌زنه.
// فهرست همه‌ی فایل‌های این بخش: بالای resources/views/admin/themes/bootstrap-customizer/white-label.blade.php

// پیش‌نمایش زنده فقط برای «سازنده» (پاورقی سایت داخل آیفریم)؛ آیکون منو/نام هسته/کارت قالب روی پنل مدیریت‌اند،
// نه سایت ⇒ چیزی در آیفریم برای نشان دادن ندارند (بعد از «انتشار» در همان صفحه‌های مدیریت دیده می‌شوند).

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
 * ۲ تصویر + ۵ متن؛ نام/لینک سازنده ⇒ پیش‌نمایش زنده‌ی پاورقی.
 * @param {{draft: Object, sendPreview: Function, wireImageUploadField: Function}} deps
 */
export function initWhiteLabelSection({ draft, sendPreview, wireImageUploadField }) {
    wireImageUploadField('pbcWlMenuIconPick', 'pbcWlMenuIconFile', 'pbcWlMenuIconUrl', 'wl_menu_icon');
    wireImageUploadField('pbcWlThemeImagePick', 'pbcWlThemeImageFile', 'pbcWlThemeImageUrl', 'wl_theme_image');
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
