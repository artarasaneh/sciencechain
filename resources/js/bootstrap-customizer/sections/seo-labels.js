// «عمومی ‹ برچسب‌های سئو و عنوان» (بوت‌استرپ کاستومایزر) — کل JS پنل این بخش (RULES.md ۴.۱۰). bootstrap-customizer.js فقط
// import و در همون نقطه‌ی قبلی صدا می‌زنه (ترتیب اجرا و listenerها عیناً قبلی).
// فهرست همه‌ی فایل‌های این بخش: بالای resources/views/admin/themes/bootstrap-customizer/seo-labels.blade.php

// پیش‌نمایش زنده ندارد: سه دراپ‌داون تگ Honest Gap‌اند و متا تگ‌ها در <head> نمایش بصری ندارند.

/** کلیدهای draft — spread در همون جای قبلی. */
export function seoLabelsDraft() {
    return {
        seo_page_title_tag: document.getElementById('pbcSeoPageTitleTag').value,
        seo_widgets_title_tag: document.getElementById('pbcSeoWidgetsTitleTag').value,
        seo_footer_widgets_title_tag: document.getElementById('pbcSeoFooterWidgetsTitleTag').value,
        seo_meta_tags_enabled: document.getElementById('pbcSeoMetaTagsEnabled').checked,
        seo_short_description: document.getElementById('pbcSeoShortDescription').value,
        seo_keywords: document.getElementById('pbcSeoKeywords').value,
    };
}

/**
 * ۳ دراپ‌داون تگ + سوییچ متا + توضیحات/کلیدواژه‌ها.
 * @param {{draft: Object}} deps
 */
export function initSeoLabelsSection({ draft }) {
    /* ───────────── «عمومی ‹ برچسب‌های سئو و عنوان» ───────────── */
    [
        ['pbcSeoPageTitleTag', 'seo_page_title_tag'],
        ['pbcSeoWidgetsTitleTag', 'seo_widgets_title_tag'],
        ['pbcSeoFooterWidgetsTitleTag', 'seo_footer_widgets_title_tag'],
    ].forEach(([elId, key]) => {
        document.getElementById(elId).addEventListener('change', function () {
            draft[key] = this.value;
        });
    });
    const seoMetaFields = document.getElementById('pbcSeoMetaFields');
    document.getElementById('pbcSeoMetaTagsEnabled').addEventListener('change', function () {
        draft.seo_meta_tags_enabled = this.checked;
        seoMetaFields.style.display = this.checked ? '' : 'none';
    });
    document.getElementById('pbcSeoShortDescription').addEventListener('input', function () {
        draft.seo_short_description = this.value;
    });
    document.getElementById('pbcSeoKeywords').addEventListener('input', function () {
        draft.seo_keywords = this.value;
    });
}
