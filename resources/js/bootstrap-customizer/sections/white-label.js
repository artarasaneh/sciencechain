// «عمومی ‹ برچسب سفید» (بوت‌استرپ کاستومایزر) — کل JS پنل این بخش (RULES.md ۴.۱۰). bootstrap-customizer.js فقط
// import و در همون نقطه‌ی قبلی صدا می‌زنه (ترتیب اجرا و listenerها عیناً قبلی).
// فهرست همه‌ی فایل‌های این بخش: بالای resources/views/admin/themes/bootstrap-customizer/white-label.blade.php

// ⚠️ Honest Gap: هیچ‌کدام از فیلدها روی سایت اثری ندارند (فقط UI+ذخیره) ⇒ پیش‌نمایش زنده/resend ندارد.

/** کلیدهای draft — spread در همون جای قبلی. */
export function whiteLabelDraft() {
    return {
        ...Object.fromEntries(Array.from(document.querySelectorAll('[data-wl-toggle]')).map(el => ['wl_' + el.dataset.wlToggle, el.checked])),
        wl_admin_confirmation_enabled: document.getElementById('pbcWlAdminConfirmation').checked,
        wl_menu_icon: document.getElementById('pbcWlMenuIconUrl').value,
        wl_welcome_logo: document.getElementById('pbcWlWelcomeLogoUrl').value,
        wl_theme_name: document.getElementById('pbcWlThemeName').value,
        wl_theme_description: document.getElementById('pbcWlThemeDescription').value,
        wl_theme_image: document.getElementById('pbcWlThemeImageUrl').value,
        wl_plugin_name: document.getElementById('pbcWlPluginName').value,
        wl_plugin_description: document.getElementById('pbcWlPluginDescription').value,
        wl_author_name: document.getElementById('pbcWlAuthorName').value,
        wl_author_link: document.getElementById('pbcWlAuthorLink').value,
    };
}

/**
 * ۱۲ سوییچ + تأیید ادمین + ۳ تصویر + ۶ متن.
 * @param {{draft: Object, wireImageUploadField: Function}} deps
 */
export function initWhiteLabelSection({ draft, wireImageUploadField }) {
    /* ═════════════════════ «عمومی ‹ برچسب سفید» (Capture #83 ادامه) ═════════════════════ */
    document.querySelectorAll('[data-wl-toggle]').forEach(el => {
        el.addEventListener('change', function () {
            draft['wl_' + this.dataset.wlToggle] = this.checked;
        });
    });
    document.getElementById('pbcWlAdminConfirmation').addEventListener('change', function () {
        draft.wl_admin_confirmation_enabled = this.checked;
    });
    wireImageUploadField('pbcWlMenuIconPick', 'pbcWlMenuIconFile', 'pbcWlMenuIconUrl', 'wl_menu_icon');
    wireImageUploadField('pbcWlWelcomeLogoPick', 'pbcWlWelcomeLogoFile', 'pbcWlWelcomeLogoUrl', 'wl_welcome_logo');
    wireImageUploadField('pbcWlThemeImagePick', 'pbcWlThemeImageFile', 'pbcWlThemeImageUrl', 'wl_theme_image');
    [
        ['pbcWlThemeName', 'wl_theme_name'],
        ['pbcWlThemeDescription', 'wl_theme_description'],
        ['pbcWlPluginName', 'wl_plugin_name'],
        ['pbcWlPluginDescription', 'wl_plugin_description'],
        ['pbcWlAuthorName', 'wl_author_name'],
        ['pbcWlAuthorLink', 'wl_author_link'],
    ].forEach(([elId, key]) => {
        document.getElementById(elId).addEventListener('input', function () {
            draft[key] = this.value;
        });
    });
}
