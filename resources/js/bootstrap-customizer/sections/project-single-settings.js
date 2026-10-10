// «پروژه‌ها ‹ تنظیمات برای هر نوشته» (بوت‌استرپ کاستومایزر) — کل JS این بخش در یک فایل:
// کلیدهای draft، رفتار پنل (نوارکناری، ویژگی‌ها، دو toggle متا، ستون‌های مرتبط، عنوان مرتبط)
// و ارسال دوباره‌ی پیش‌نمایش بعد از لود آیفریم.
// bootstrap-customizer.js فقط import و صدا می‌زنه.
// فهرست همه‌ی فایل‌های این بخش: بالای
// resources/views/admin/themes/bootstrap-customizer/project-single-settings.blade.php
//
// «نوارکناری»/«نوشته‌های مرتبط»: عیناً همون تابع `wireTextGridDropdown` و همون الگوی
// «وبلاگ ‹ تنظیمات برای هر نوشته». «ویژگی‌ها»: عیناً الگوی `data-project-single-feature`.
// ⚠️ GSE_TARGETS['project-single-*']/project_single_style_enabled سمت PHP/JS به «پروژه‌ها ‹
// طرح‌ها برای هر نوشته» (زیربخش خواهر GSE-only، خارج از scope همین جداسازی) تعلق دارن —
// اینجا منتقل نشدن.
// ⚠️ project_single_title_meta_enabled/project_single_meta_block_enabled «هانست گپ»‌ان
// (RULES.md ۴.۵) — ذخیره می‌شن ولی هیچ اثر رندری ندارن، پس در payload پیش‌نمایش هم نیستن
// (عیناً همون رفتار قبل از جداسازی، دست‌نخورده).
// ⚠️ تریگر پیش‌نمایش این بخش، برخلاف خواهرهای تازه‌تر (مثل blog-single-settings.js)، الگوی
// قدیمی‌تر «دلگیشن روی کل .pbc-page» است (نه لیسنر مجزا روی هر فیلد) — عیناً همون‌طور جابه‌جا
// شد، چون جداسازی رفتار را عوض نمی‌کند.

/**
 * کلیدهای draft این بخش (مقدار اولیه از DOM پنل) — داخل literal اصلی draft
 * با spread، دقیقاً همون جای قبلی (project_single_style_enabled متعلق به زیربخش
 * خواهر «طرح‌ها»ست و همونجا، جدا از این تابع، باقی می‌مونه).
 */
export function projectSingleSettingsDraft() {
    return {
        project_single_sidebar: window.pbcInitialProjectSingleSidebar || 'default',
        project_single_features: Array.from(document.querySelectorAll('[data-project-single-feature]:checked')).map(el => el.dataset.projectSingleFeature),
        project_single_title_meta_enabled: document.getElementById('pbcProjectSingleTitleMetaEnabled').classList.contains('is-active'),
        project_single_meta_block_enabled: document.getElementById('pbcProjectSingleMetaBlockEnabled').classList.contains('is-active'),
        project_single_related_columns: window.pbcInitialProjectSingleRelatedColumns || '3',
        project_single_related_title: document.getElementById('pbcProjectSingleRelatedTitle').value,
    };
}

/** پیش‌نمایش زنده‌ی «پروژه‌ها ‹ تنظیمات برای هر نوشته» — نوارکناری/ویژگی‌ها/نوشته‌های مرتبط. */
function sendProjectSingleSettingsPreview(draft, sendPreview) {
    sendPreview('project_single', {
        sidebar: draft.project_single_sidebar,
        features: draft.project_single_features,
        relatedColumns: draft.project_single_related_columns,
        relatedTitle: draft.project_single_related_title,
    });
}

/**
 * سیم‌کشی رفتار پنل این بخش.
 * @param {{draft: Object, sendPreview: Function, wireTextGridDropdown: Function, wirePillToggle: Function}} deps
 */
export function initProjectSingleSettingsSection({ draft, sendPreview, wireTextGridDropdown, wirePillToggle }) {
    wireTextGridDropdown('pbcProjectSingleSidebarBtn', 'pbcProjectSingleSidebarMenu', 'pbcProjectSingleSidebarBtnLabel', 'project-single-sidebar', 'project_single_sidebar');
    wireTextGridDropdown('pbcProjectSingleRelatedColumnsBtn', 'pbcProjectSingleRelatedColumnsMenu', 'pbcProjectSingleRelatedColumnsBtnLabel', 'project-single-related-columns', 'project_single_related_columns');
    document.querySelectorAll('[data-project-single-feature]').forEach(el => {
        el.addEventListener('change', () => {
            draft.project_single_features = Array.from(document.querySelectorAll('[data-project-single-feature]:checked')).map(e => e.dataset.projectSingleFeature);
        });
    });
    wirePillToggle('pbcProjectSingleTitleMetaEnabled', 'project_single_title_meta_enabled');
    wirePillToggle('pbcProjectSingleMetaBlockEnabled', 'project_single_meta_block_enabled');
    document.getElementById('pbcProjectSingleRelatedTitle').addEventListener('input', function () {
        draft.project_single_related_title = this.value;
    });
    // پیش‌نمایش زنده: دلگیشن روی کل صفحه‌ی پنل (الگوی قدیمی‌تر این بخش، قبل از جداسازی؛
    // عیناً دست‌نخورده نگه داشته شد — ۲۵۰ms debounce روی هر click/input/change داخل پنل).
    const sendProjectSinglePreview = () => sendProjectSingleSettingsPreview(draft, sendPreview);
    ['click', 'input', 'change'].forEach(ev => {
        document.querySelector('[data-page="project-single-settings"]').addEventListener(ev, () => setTimeout(sendProjectSinglePreview, 250));
    });
}

/**
 * پیش‌نمایش زنده‌ی این بخش بعد از هر لود آیفریم (قانون ۴.۱ RULES.md).
 * 🐛 رفع شد: قبلاً این بخش اصلاً اینجا صدا زده نمی‌شد — با ناوبری داخل آیفریم،
 * پیش‌نمایش «تنظیمات برای هر نوشته» به رندر پیش‌فرض برمی‌گشت (تا تعامل بعدی با پنل).
 */
export function resendProjectSingleSettingsPreview(draft, sendPreview) {
    sendProjectSingleSettingsPreview(draft, sendPreview);
}
