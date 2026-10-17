// «پاورقی ‹ پاورقی (تنظیمات بیشتر)» (بوت‌استرپ کاستومایزر) — JS مخصوص این بخش.
// wirePillToggle و openIconPicker کمکی‌های مشترک bootstrap-customizer.js‌ان و به‌صورت پارامتر میان.
// فهرست همه‌ی فایل‌های این بخش: بالای
// resources/views/admin/themes/bootstrap-customizer/footer-extra.blade.php

/**
 * GSE_TARGETS این بخش — همون نقطه‌ی قبلی (بعد از «پاورقی ‹ ابزارک‌ها») و همون ترتیب، تا ترتیب کلیدهای
 * *_style در payload انتشار ثابت بمونه.
 * @param {Object} GSE_TARGETS
 */
export function registerFooterExtraGseTargets(GSE_TARGETS) {
    // «پاورقی ‹ تنظیمات بیشتر» (Capture265) — طبق تصریح دقیق کاربر، «بازگشت
    // به بالا»/«آیکون تماس» با تب شناور، «پاورقی»/«تماس» بدون هاور.
    GSE_TARGETS['footer-extra-back-to-top'] = { label: 'بازگشت به بالا', hasHover: true,  hasDisplay: true, selector: '.bs-fx-backtotop', draftKey: 'footer_extra_back_to_top_style' };
    GSE_TARGETS['footer-extra-container']   = { label: 'پاورقی',         hasHover: false, hasDisplay: true, selector: '.bs-fx', draftKey: 'footer_extra_container_style' };
    GSE_TARGETS['footer-extra-contact-icon']= { label: 'آیکون تماس',     hasHover: true,  hasDisplay: true, selector: '.bs-fx-contact-icon', draftKey: 'footer_extra_contact_icon_style' };
    GSE_TARGETS['footer-extra-contact']     = { label: 'تماس',           hasHover: false, hasDisplay: true, selector: '.bs-fx-contact', draftKey: 'footer_extra_contact_style' };
}

/**
 * کلیدهای draft این بخش — با spread در همون جای قبلی literal اصلی draft.
 * @returns {Object}
 */
export function footerExtraDraft() {
    return {
        footer_extra_enabled: document.getElementById('pbcFooterExtraEnabled').classList.contains('is-active'),
        footer_extra_back_to_top_icon: document.getElementById('pbcFooterExtraBackToTopIconPick').dataset.icon || '',
        footer_extra_quick_contact_select: document.getElementById('pbcFooterExtraQuickContactSelect').value,
        footer_extra_direct_link: document.getElementById('pbcFooterExtraDirectLink').value,
        footer_extra_contact_icon: document.getElementById('pbcFooterExtraContactIconPick').dataset.icon || '',
    };
}

/**
 * listenerهای پنل (همون ترتیب قبلی).
 * @param {{draft: Object, wirePillToggle: Function, openIconPicker: Function}} deps
 */
export function initFooterExtraSection({ draft, wirePillToggle, openIconPicker }) {
    wirePillToggle('pbcFooterExtraEnabled', 'footer_extra_enabled');
    document.getElementById('pbcFooterExtraBackToTopIconPick').addEventListener('click', function () {
        const btn = this;
        openIconPicker(cls => {
            btn.dataset.icon = cls;
            btn.innerHTML = '<i class="' + cls + '"></i>';
            draft.footer_extra_back_to_top_icon = cls;
        });
    });
    document.getElementById('pbcFooterExtraQuickContactSelect').addEventListener('change', function () {
        draft.footer_extra_quick_contact_select = this.value;
    });
    // مداد «تماس سریع»: ویرایش همون برگه‌ی انتخاب‌شده (تب جدید)
    document.getElementById('pbcFooterExtraQuickContactEdit').addEventListener('click', function () {
        const m = /^page:(\d+)$/.exec(draft.footer_extra_quick_contact_select || '');
        if (m) window.open(this.dataset.editUrl.replace('__ID__', m[1]), '_blank');
    });
    // (تصمیم کاربر ۲۰۲۶-۱۰-۱۷) فقط آدرس امن — آینه‌ی App\Support\FooterExtra::SAFE_LINK_PATTERN. مقدار نامعتبر وارد draft
    // نمی‌شه (وگرنه «انتشار» ۴۲۲ می‌داد و همه‌ی تغییرات دیگه هم ذخیره نمی‌شدن) و راهنما زیر فیلد نشون داده می‌شه.
    const FX_SAFE_LINK = /^(https?:\/\/|\/\/|\/|#|tel:|mailto:|sms:|whatsapp:)/i;
    const linkHint = document.getElementById('pbcFooterExtraDirectLinkHint');
    document.getElementById('pbcFooterExtraDirectLink').addEventListener('input', function () {
        const v = this.value.trim();
        const ok = v === '' || FX_SAFE_LINK.test(v);
        linkHint.style.display = ok ? 'none' : '';
        if (ok) draft.footer_extra_direct_link = this.value;
    });
    document.getElementById('pbcFooterExtraContactIconPick').addEventListener('click', function () {
        const btn = this;
        openIconPicker(cls => {
            btn.dataset.icon = cls;
            btn.innerHTML = '<i class="' + cls + '"></i>';
            draft.footer_extra_contact_icon = cls;
        });
    });
}

/**
 * پیام پیش‌نمایش این بخش از روی draft (همه‌ی فیلدها یک‌جا) — هم با هر تغییر پنل، هم در بلوک iframe
 * load (bootstrap-customizer.js) تا با ناوبری داخل آیفریم گم نشه (قانون ۴.۱).
 * @param {Object} draft
 * @param {Function} sendPreview
 */
export function resendFooterExtraPreview(draft, sendPreview) {
    sendPreview('footer_extra', { enabled: draft.footer_extra_enabled, link: draft.footer_extra_direct_link, contactIcon: draft.footer_extra_contact_icon, topIcon: draft.footer_extra_back_to_top_icon, quickContact: draft.footer_extra_quick_contact_select });
}

/**
 * سیم‌کشی پیش‌نمایش زنده‌ی این بخش (همون ۳ listener قبلی، با همون تأخیرهای setTimeout).
 * @param {{draft: Object, sendPreview: Function}} deps
 */
export function initFooterExtraLivePreview({ draft, sendPreview }) {
    const send = () => resendFooterExtraPreview(draft, sendPreview);
    ['pbcFooterExtraEnabled', 'pbcFooterExtraBackToTopIconPick', 'pbcFooterExtraContactIconPick'].forEach(id => document.getElementById(id).addEventListener('click', () => setTimeout(send, 400)));
    document.getElementById('pbcFooterExtraDirectLink').addEventListener('input', () => setTimeout(send, 0));
    document.getElementById('pbcFooterExtraQuickContactSelect').addEventListener('change', () => setTimeout(send, 0));
}
