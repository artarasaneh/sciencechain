// پنل «سفارشی‌سازی زنده — بوت‌استرپ کلاسیک» (resources/views/admin/themes/
// bootstrap-customizer.blade.php). این صفحه کاملاً مستقل است (بدون Alpine/
// لایوت ادمین)، برای همین منطقش این‌جا، جدا از app.js/pagebuilder.js، به‌عنوان
// یک ورودی Vite جدا نگه داشته می‌شود.
//
// طبق قانون ۴.۹ RULES.md: پاپ‌آپ پالت رنگ (createColorPicker) و پاپ‌آپ
// عمومی استایل («GSE» — initGsePopup) چون کاملاً خالص JS/DOM‌ان (بدون
// وابستگی به edit()/update()ی PHP)، به فایل‌های مستقل زیر `customizer/`
// منتقل شدند. جزئیات کامل پورت از pagebuilder.js و تاریخچه‌ی رفع باگ‌ها:
// CHANGELOG-ARCHIVE.md.
import CodeMirror from 'codemirror';
import 'codemirror/lib/codemirror.css';
import 'codemirror/mode/css/css.js';
// «سربرگ ‹ شبکه‌های اجتماعی» — drag-reorder واقعی روی لیست آیتم‌ها؛
// همون کتابخانه‌ی از قبل نصب‌شده‌ی ArtMentor (pagebuilder.js)، این‌بار
// در یک ورودی Vite جدا import می‌شه چون این صفحه باندل جدایی داره.
import Sortable from 'sortablejs';
// طبق قانون ۴.۸ RULES.md — GSE_TARGETS['shop-archive-*'] به یک ماژول مستقل
// منتقل شده (ر.ک. تعریف GSE_TARGETS و merge آن پایین‌تر در همین فایل).
import { SHOP_ARCHIVE_GSE_TARGETS } from './bootstrap-customizer/gse-targets-shop-archive.js';
import { GENERAL_COLORS_GSE_TARGETS } from './bootstrap-customizer/gse-targets-general-colors.js';
// طبق قانون ۴.۸ RULES.md — GSE_TARGETS['shop-single-*'] به یک ماژول مستقل
// منتقل شده (ر.ک. تعریف GSE_TARGETS و merge آن پایین‌تر در همین فایل).
import { SHOP_SINGLE_GSE_TARGETS } from './bootstrap-customizer/gse-targets-shop-single.js';
// طبق قانون ۴.۸ RULES.md — GSE_TARGETS['shop-account-*'] به یک ماژول مستقل
// منتقل شده (ر.ک. تعریف GSE_TARGETS و merge آن پایین‌تر در همین فایل).
import { SHOP_ACCOUNT_GSE_TARGETS } from './bootstrap-customizer/gse-targets-shop-account.js';
// طبق قانون ۴.۸ RULES.md — GSE_TARGETS['shop-more-*'] به یک ماژول مستقل
// منتقل شده (ر.ک. تعریف GSE_TARGETS و merge آن پایین‌تر در همین فایل).
import { SHOP_MORE_STYLING_GSE_TARGETS } from './bootstrap-customizer/gse-targets-shop-more-styling.js';
// طبق قانون ۴.۸ RULES.md — GSE_TARGETS['menus'|'h1'..'h6'|'paragraphs']
// (صفحه‌ی «تایپوگرافی») به یک ماژول مستقل منتقل شده.
import { TYPOGRAPHY_GSE_TARGETS } from './bootstrap-customizer/gse-targets-typography.js';
// طبق قانون ۴.۸ RULES.md — GSE_TARGETS['page-loading-*'] (صفحه‌ی «عمومی ‹
// بارگذاری صفحه») به یک ماژول مستقل منتقل شده.
import { PAGE_LOADING_GSE_TARGETS } from './bootstrap-customizer/gse-targets-page-loading.js';
// طبق قانون ۴.۸ RULES.md — GSE_TARGETS['share-*'] (صفحه‌ی «عمومی ‹
// آیکون‌های اشتراک‌گذاری») به یک ماژول مستقل منتقل شده.
import { SHARE_ICONS_GSE_TARGETS } from './bootstrap-customizer/gse-targets-share-icons.js';
// «سربرگ ‹ لوگو» — کل JS این بخش (GSE، draft، رفتار پنل، پیش‌نمایش) در یک ماژول.
import { HEADER_LOGO_GSE_TARGETS, headerLogoDraft, initHeaderLogoSection, resendHeaderLogoPreview } from './bootstrap-customizer/sections/header-logo.js';
import { blogArchiveSettingsDraft, initBlogArchiveSettingsSection, resendBlogArchiveSettingsPreview } from './bootstrap-customizer/sections/blog-archive-settings.js';
// «وبلاگ ‹ تنظیمات برای هر نوشته» — کل JS این بخش (draft، رفتار پنل، پیش‌نمایش) در یک ماژول.
import { blogSingleSettingsDraft, initBlogSingleSettingsSection, resendBlogSingleSettingsPreview } from './bootstrap-customizer/sections/blog-single-settings.js';
import { blogSearchDraft, initBlogSearchSection, resendBlogSearchPreview } from './bootstrap-customizer/sections/blog-search.js';
import { projectArchiveSettingsDraft, initProjectArchiveSettingsSection, resendProjectArchiveSettingsPreview } from './bootstrap-customizer/sections/project-archive-settings.js';
// «پروژه‌ها ‹ تنظیمات برای هر نوشته» — کل JS این بخش (draft، رفتار پنل، پیش‌نمایش) در یک ماژول.
import { projectSingleSettingsDraft, initProjectSingleSettingsSection, resendProjectSingleSettingsPreview } from './bootstrap-customizer/sections/project-single-settings.js';
import { PROJECT_SINGLE_STYLING_GSE_TARGETS, projectSingleStylingDraft, initProjectSingleStylingSection } from './bootstrap-customizer/sections/project-single-styling.js';
// «سربرگ ‹ شبکه‌های اجتماعی» — کل JS این بخش (GSE، draft، repeater پنل) در یک ماژول.
import { HEADER_SOCIAL_GSE_TARGETS, headerSocialDraft, initHeaderSocialSection, resendHeaderSocialPreview } from './bootstrap-customizer/sections/header-social.js';
// «سربرگ ‹ سربرگ (الگوی دلخواه)» — کل JS این بخش (draft، listenerها، پیش‌نمایش الگوها) در یک ماژول.
import { headerPatternDraft, headerPatternStickyDraft, initHeaderPatternSection, resendHeaderPatternPreview } from './bootstrap-customizer/sections/header-pattern.js';
import { footerPatternDraft, initFooterPatternSection, initFooterPatternLivePreview, resendFooterPatternPreview } from './bootstrap-customizer/sections/footer-pattern.js';
// «سربرگ ‹ سربرگ (اصلی)» — سه ناحیه‌ی این بخش (نمونه‌ی 'main' موتور مشترک نوارها).
import { initHeaderMainSection } from './bootstrap-customizer/sections/header-main.js';
import { initHeaderBottomSection } from './bootstrap-customizer/sections/header-bottom.js';
// طبق قانون ۴.۱۰ RULES.md — «پاورقی ‹ پاورقی (نوار بالا)»: نقشه‌ی فایل‌ها بالای admin/themes/bootstrap-customizer/footer-top.blade.php
import { initFooterTopSection } from './bootstrap-customizer/sections/footer-top.js';
// طبق قانون ۴.۱۰ RULES.md — «پاورقی ‹ پاورقی (نوار پائین)»: نقشه‌ی فایل‌ها بالای admin/themes/bootstrap-customizer/footer-bottom.blade.php
import { initFooterBottomSection } from './bootstrap-customizer/sections/footer-bottom.js';
// «سربرگ ‹ سربرگ (چسبان)» — طبق قانون ۴.۱۰ RULES.md، کل JS این بخش در یک ماژول.
import { HEADER_STICKY_GSE_TARGETS, headerStickyDraft, initHeaderStickyLivePreview, initHeaderStickySection, resendHeaderStickyPreview } from './bootstrap-customizer/sections/header-sticky.js';
// «سربرگ ‹ سربرگ (موبایل)» — طبق قانون ۴.۱۰ RULES.md، کل JS این بخش در یک ماژول.
import { registerHeaderMobileGseTargets, headerMobileDraft, initHeaderMobileSection, initHeaderMobileZones, resendHeaderMobilePreview } from './bootstrap-customizer/sections/header-mobile.js';
// «سربرگ ‹ سربرگ (تنظیمات بیشتر)» — طبق قانون ۴.۱۰ RULES.md، کل JS این بخش در یک ماژول.
import { registerHeaderExtraGseTargets, headerExtraDraft, initHeaderExtraSection, initHeaderExtraLivePreview, resendHeaderExtraPreview } from './bootstrap-customizer/sections/header-extra.js';
// «سربرگ ‹ ثابت (ناوبری موبایل)» — طبق قانون ۴.۱۰ RULES.md (نقشه‌ی فایل‌ها: بالای header-mobile-nav.blade.php)
import { registerHeaderMobileNavGseTargets, headerMobileNavDraft, initHeaderMobileNavSection, initHeaderMobileNavPreviewAndLists, resendHeaderMobileNavPreview } from './bootstrap-customizer/sections/header-mobile-nav.js';
// «سربرگ ‹ ثابت (سمت چسبان)» — طبق قانون ۴.۱۰ RULES.md (نقشه‌ی فایل‌ها: بالای header-sticky-side.blade.php)
import { headerStickySideDraft, initHeaderStickySideSection } from './bootstrap-customizer/sections/header-sticky-side.js';
// «سربرگ ‹ عنوان و راهنمای مسیر» — طبق قانون ۴.۱۰ RULES.md (نقشه‌ی فایل‌ها: بالای header-title-breadcrumb.blade.php)
import { registerHeaderTitleBreadcrumbGseTargets, headerTitleBreadcrumbDraft, initHeaderTitleBreadcrumbSection, initHeaderTitleBreadcrumbLivePreview, resendHeaderTitleBreadcrumbPreview } from './bootstrap-customizer/sections/header-title-breadcrumb.js';
// «سربرگ ‹ عنوان و راهنمای مسیر (جداکننده)» — طبق قانون ۴.۱۰ RULES.md (نقشه‌ی فایل‌ها: بالای header-title-breadcrumb-divider.blade.php)
import { registerHeaderTitleDividerGseTargets, headerTitleDividerDraft, initHeaderTitleDividerSection, initHeaderTitleDividerLivePreview, resendHeaderTitleDividerPreview } from './bootstrap-customizer/sections/header-title-breadcrumb-divider.js';
import { registerFooterDividerGseTargets, footerDividerDraft, initFooterDividerSection, initFooterDividerLivePreview, resendFooterDividerPreview } from './bootstrap-customizer/sections/footer-divider.js';
import { FOOTER_WIDGETS_GSE_TARGETS, footerWidgetsDraft, initFooterWidgetsSection, initFooterWidgetsLivePreview } from './bootstrap-customizer/sections/footer-widgets.js';
import { registerFooterExtraGseTargets, footerExtraDraft, initFooterExtraSection, initFooterExtraLivePreview, resendFooterExtraPreview } from './bootstrap-customizer/sections/footer-extra.js';
// طبق قانون ۴.۱۰ RULES.md — «وبلاگ ‹ استایل دهی به آرشیو» در sections/blog-archive-styling.js (همین نقطه)
import { BLOG_ARCHIVE_STYLING_GSE_TARGETS } from './bootstrap-customizer/sections/blog-archive-styling.js';
import { PROJECT_ARCHIVE_STYLING_GSE_TARGETS } from './bootstrap-customizer/sections/project-archive-styling.js';
// طبق قانون ۴.۹ RULES.md — makeDraggable (مشترک بین پاپ‌آپ رنگ/آیکون/GSE)
import { makeDraggable } from './customizer/popup-utils.js';
// طبق قانون ۴.۹ RULES.md — پاپ‌آپ پالت رنگ، خودش از popup-utils import می‌کند
import { createColorPicker } from './customizer/color-picker.js';
// طبق قانون ۴.۹ RULES.md — پاپ‌آپ عمومی استایل («GSE»)
import { initGsePopup } from './customizer/gse-popup.js';
// طبق قانون ۴.۱۰ RULES.md — بخش «فهرست‌ها» به یک ماژول مستقل منتقل شده
// (نقشه‌ی کامل فایل‌های این بخش بالای resources/js/bootstrap-customizer/sections/menus.js).
import { initMenusSection, menusEscapeHtml } from './bootstrap-customizer/sections/menus.js';
// طبق قانون ۴.۱۰ RULES.md — بخش «ابزارک‌ها» به یک ماژول مستقل منتقل شده
// (نقشه‌ی کامل فایل‌های این بخش بالای resources/js/bootstrap-customizer/sections/widgets.js).
import { initWidgetsSection } from './bootstrap-customizer/sections/widgets.js';

// ───────────────────────── پاپ‌آپ عمومی استایل («GSE») ─────────────────────────
// پورت مستقیم شکل دیتای newPartStyleDefault()ی ArtMentor — این‌بار عیناً با
// همون تودرتوی normal/hover هر بخش (نه فقط یک حالت)، چون این پاپ‌آپ الان بین
// چند «هدف» مختلف (کل سایت/دکمه‌ها/تصاویر/...) به‌اشتراک گذاشته می‌شه و هرکدوم
// تنظیمِ خودشون رو دارن که آیا تب هاور/بخش «نمایش و موقعیت» نشون داده بشه یا نه
// (GSE_TARGETS پایین‌تر). داده همیشه کامل (هر ۷ بخش + normal/hover) ذخیره
// می‌شه؛ فقط UI بر اساس تنظیمِ هدف، بخش‌های غیرمرتبط رو مخفی می‌کنه.
const GSE_STATEFUL_GROUPS = ['typography', 'background', 'sizes', 'spacing', 'border', 'shadow', 'display'];
function gseDefaultData() {
    const typoSide = () => ({
        align: '', fontFamily: '', fontWeight: '', fontStyle: '', textTransform: '',
        fontSize: { value: '', unit: 'px' },
        lineHeight: { value: '', unit: 'px' },
        letterSpacing: { value: '', unit: 'px' },
        color: '',
    });
    const bgSide = () => ({
        image: '',
        gradient: { angle: 90, stops: [{ color: '', position: 0 }, { color: '', position: 50 }, { color: '', position: 100 }] },
        size: '', mode: '', position: '', repeat: '', priority: '',
    });
    const sizeSide = () => ({ width: { value: '', unit: 'px' }, height: { value: '', unit: 'px' } });
    const spaceSide = () => ({
        padding: { top: '', right: '', bottom: '', left: '', unit: 'px', linked: true },
        margin: { top: '', right: '', bottom: '', left: '', unit: 'px', linked: true },
    });
    const borderSide = () => ({ type: '', color: '', width: { value: '', unit: 'px' }, radius: { value: '', unit: 'px' } });
    const shadowSide = () => ({ x: '', y: '', blur: '', spread: '', color: '', inset: false });
    const displaySide = () => ({ position: '', display: '', float: '', zIndex: '', opacity: '', rotate: '' });
    return {
        typography: { normal: typoSide(), hover: typoSide() },
        background: { normal: bgSide(), hover: bgSide() },
        sizes: { normal: sizeSide(), hover: sizeSide() },
        spacing: { normal: spaceSide(), hover: spaceSide() },
        border: { normal: borderSide(), hover: borderSide() },
        shadow: { normal: shadowSide(), hover: shadowSide() },
        display: { normal: displaySide(), hover: displaySide() },
        customCss: '',
        // «پاپ‌آپ ID» (Capture253) — فقط برای هدف‌های `idPopup:true`
        // (شاخص/جداکننده‌منو/شاخص‌داخلی) معنی داره؛ متن یا آیکون دلخواهِ
        // خودِ شاخص، مستقل از state عادی/هاور (چون این هدف‌ها اصلاً
        // هاور ندارن).
        customText: '',
        customIcon: '',
    };
}
// کاتالوگ «هدف»های پاپ‌آپ — هرکدوم یک کاشی در «استایل کلی سایت» است.
// hasHover/hasDisplay تعیین می‌کنه تب هاور/بخش «نمایش و موقعیت» توی UI
// دیده بشه یا نه (طبق درخواست دقیق کاربر برای هرکدوم)؛ selector همون
// چیزیه که سمت PHP (bs_global_style_css) روش CSS تولید می‌کنه.
// «عمومی ‹ رنگ‌ها و طرح‌ها» (۱۱ کاشی: whole-site/buttons/images/hint-text/
// input-text/sidebar/widgets/headings/links/heading-shape-1/heading-shape-2)
// طبق قانون ۴.۸ RULES.md به یک ماژول مستقل منتقل شده
// (gse-targets-general-colors.js) و پایین‌تر merge می‌شه.
const GSE_TARGETS = {
    // صفحه‌ی «سربرگ ‹ لوگو» ('logo'/'logo-alt-text') — در
    // bootstrap-customizer/sections/header-logo.js (پایین‌تر merge می‌شه).
    // صفحه‌ی «سربرگ ‹ شبکه‌های اجتماعی» ('social-icons'/'social-container') — در
    // bootstrap-customizer/sections/header-social.js؛ با spread همین‌جا (نه
    // Object.assign در انتها) تا ترتیب کلیدهای GSE و payload انتشار عوض نشه.
    ...HEADER_SOCIAL_GSE_TARGETS,
    // صفحه‌ی «سربرگ ‹ نوار بالا» — بخش «طرح‌های سطر» (۵ کاشی). فقط
    // «کانتینر» دستور صریح داره (بدون هاور)؛ ۴ تای دیگه (ردیف داخلی/چپ/
    // راست/وسط) بدون اطلاعات مرجع، فعلاً همون پیش‌فرض «بدون هاور» گرفتن —
    // در پایان این کار به کاربر یادآوری شد که عکس مرجع این ۴ تا رو بفرسته.
    'topbar-row-container': { label: 'کانتینر',      hasHover: false, hasDisplay: true, selector: null, draftKey: 'topbar_row_container_style' },
    'topbar-row-inner-row': { label: 'ردیف داخلی',   hasHover: false, hasDisplay: true, selector: null, draftKey: 'topbar_row_inner_row_style' },
    'topbar-row-left':      { label: 'چپ',           hasHover: false, hasDisplay: true, selector: null, draftKey: 'topbar_row_left_style' },
    'topbar-row-right':     { label: 'راست',         hasHover: false, hasDisplay: true, selector: null, draftKey: 'topbar_row_right_style' },
    'topbar-row-center':    { label: 'وسط',          hasHover: false, hasDisplay: true, selector: null, draftKey: 'topbar_row_center_style' },
    // بخش «طرح منو» (۱۴ کاشی) — تب‌شناور طبق دستور دقیق کاربر برای ۸ تا؛
    // «شاخص»/«جداکننده منو»/«شاخص داخلی» بدون اطلاعات مرجع، پیش‌فرض بدون
    // هاور — یادآوری در پایان کار.
    'topbar-menu-container':     { label: 'کانتینر',       hasHover: false, hasDisplay: true, selector: null, draftKey: 'topbar_menu_container_style' },
    'topbar-menu-list':          { label: 'لیست منوها',    hasHover: false, hasDisplay: true, selector: null, draftKey: 'topbar_menu_list_style' },
    'topbar-menu-items':         { label: 'منوها',         hasHover: true,  hasDisplay: true, selector: null, draftKey: 'topbar_menu_items_style' },
    'topbar-menu-shape':         { label: 'شکل',           hasHover: false, hasDisplay: true, selector: null, draftKey: 'topbar_menu_shape_style' },
    'topbar-menu-subtitle':      { label: 'زیرنویس',       hasHover: true,  hasDisplay: true, selector: null, draftKey: 'topbar_menu_subtitle_style' },
    'topbar-menu-icons':         { label: 'آیکون‌ها',      hasHover: true,  hasDisplay: true, selector: null, draftKey: 'topbar_menu_icons_style' },
    'topbar-menu-dropdown':      { label: 'آبشاری',        hasHover: false, hasDisplay: true, selector: null, draftKey: 'topbar_menu_dropdown_style' },
    'topbar-menu-inner-items':   { label: 'منوهای داخلی',  hasHover: true,  hasDisplay: true, selector: null, draftKey: 'topbar_menu_inner_items_style' },
    // «شاخص»/«جداکننده منو»/«شاخص داخلی» (Capture253) — طبق تصریح دقیق
    // کاربر، این ۳ تا (و کلون‌های `main-`/`bottombar-`/`mobilehdr-`شون،
    // چون `idPopup` هم مثل بقیه‌ی فیلدها با `...orig` کلون می‌شه) یک
    // پاپ‌آپ ساده‌تر («پاپ‌آپ ID») به‌عنوان حالت اولیه دارن، نه پاپ‌آپ
    // کامل GSE — با کلیک آیکون چشم، سوییچ به پاپ‌آپ کامل انجام می‌شه.
    'topbar-menu-indicator':     { label: 'شاخص',          hasHover: false, hasDisplay: true, selector: null, draftKey: 'topbar_menu_indicator_style', idPopup: true },
    'topbar-menu-divider':       { label: 'جداکننده منو',  hasHover: false, hasDisplay: true, selector: null, draftKey: 'topbar_menu_divider_style', idPopup: true },
    'topbar-menu-inner-indicator': { label: 'شاخص داخلی',  hasHover: false, hasDisplay: true, selector: null, draftKey: 'topbar_menu_inner_indicator_style', idPopup: true },
    'topbar-menu-level3':        { label: 'سطح سوم',       hasHover: false, hasDisplay: true, selector: null, draftKey: 'topbar_menu_level3_style' },
    'topbar-menu-megamenu':      { label: 'مگامنو',        hasHover: false, hasDisplay: true, selector: null, draftKey: 'topbar_menu_megamenu_style' },
    'topbar-menu-title':         { label: 'عنوان',         hasHover: false, hasDisplay: true, selector: null, draftKey: 'topbar_menu_title_style' },
    // «سربرگ ‹ نوار بالا» — «طرح شعار» المان «لوگو» (بدون هاور). چون
    // repeater المان‌ها می‌تونه چند آیتم «لوگو» داشته باشه ولی GSE فقط
    // یک state مشترک به‌ازای هر هدف داره، همه‌ی آیتم‌های «لوگو» فعلاً یک
    // استایل شعار مشترک دارن — ساده‌سازی گزارش‌شده.
    'topbar-el-logo-slogan': { label: 'طرح شعار', hasHover: false, hasDisplay: true, selector: '.bsc-topbar-logo-slogan', draftKey: 'topbar_el_logo_slogan_style' },
    // دقیقاً همون منطق بالا، برای المان «لوگوی جایگزین».
    'topbar-el-logo-alt-slogan': { label: 'طرح شعار', hasHover: false, hasDisplay: true, selector: '.bsc-topbar-logo-alt-slogan', draftKey: 'topbar_el_logo_alt_slogan_style' },
    // المان «تصویر» — رندر واقعی هنوز ساخته نشده (فعلاً فقط UI+ذخیره،
    // طبق همون روش «فیلدها اول، رندر واقعی قدم بعدی»)، پس selector:null.
    'topbar-el-image-style': { label: 'طرح تصویر', hasHover: false, hasDisplay: true, selector: null, draftKey: 'topbar_el_image_style' },
    // المان «جستجو» (Capture95) — رندر واقعی هنوز ساخته نشده، پس هر ۸
    // هدف selector:null دارن؛ هیچ‌کدوم تب شناور نمی‌گیرن (طبق تصریح کاربر).
    'topbar-el-search-icon':            { label: 'آیکون',                hasHover: false, hasDisplay: true, selector: '.bsc-el-search-icon', draftKey: 'topbar_el_search_icon_style' },
    'topbar-el-search-box':             { label: 'جستجو',                hasHover: false, hasDisplay: true, selector: '.bsc-el-search-box', draftKey: 'topbar_el_search_box_style' },
    'topbar-el-search-input-icon':      { label: 'آیکون داخل ورودی',      hasHover: false, hasDisplay: true, selector: '.bsc-el-search-input-icon', draftKey: 'topbar_el_search_input_icon_style' },
    'topbar-el-search-input':           { label: 'ورودی',                hasHover: false, hasDisplay: true, selector: '.bsc-el-search-input', draftKey: 'topbar_el_search_input_style' },
    'topbar-el-search-category-select': { label: 'انتخاب دسته‌بندی',      hasHover: false, hasDisplay: true, selector: null, draftKey: 'topbar_el_search_category_select_style' },
    'topbar-el-search-category-list':   { label: 'فهرست دسته‌بندی‌ها',    hasHover: false, hasDisplay: true, selector: null, draftKey: 'topbar_el_search_category_list_style' },
    'topbar-el-search-container':       { label: 'کانتینر',              hasHover: false, hasDisplay: true, selector: '.bsc-el-search', draftKey: 'topbar_el_search_container_style' },
    'topbar-el-search-post-icon':       { label: 'آیکون پست‌ها',         hasHover: false, hasDisplay: true, selector: null, draftKey: 'topbar_el_search_post_icon_style' },
    // المان «دکمه» (Capture229) — رندر واقعی هنوز ساخته نشده.
    'topbar-el-button-icon': { label: 'آیکون', hasHover: false, hasDisplay: true, selector: '.bsc-el-button-icon', draftKey: 'topbar_el_button_icon_style' },
    'topbar-el-button-box':  { label: 'دکمه',  hasHover: false, hasDisplay: true, selector: '.bsc-el-button', draftKey: 'topbar_el_button_box_style' },
    // المان «خط آزاد» (Capture230) — رندر واقعی هنوز ساخته نشده.
    'topbar-el-divider-style': { label: 'طرح خط', hasHover: false, hasDisplay: true, selector: null, draftKey: 'topbar_el_divider_style' },
    // المان «پاپ‌آپ ورود» (Capture96) — رندر واقعی هنوز ساخته نشده. فقط
    // «آیکون»/«دکمه» طبق تصریح دقیق کاربر تب شناور دارن، بقیه‌ی ۸ تا نه.
    'topbar-el-login-button':       { label: 'دکمه',                    hasHover: true,  hasDisplay: true, selector: null, draftKey: 'topbar_el_login_button_style' },
    'topbar-el-login-icon':         { label: 'آیکون',                   hasHover: true,  hasDisplay: true, selector: null, draftKey: 'topbar_el_login_icon_style' },
    'topbar-el-login-container':    { label: 'کانتینر',                 hasHover: false, hasDisplay: true, selector: null, draftKey: 'topbar_el_login_container_style' },
    'topbar-el-login-inner-content':{ label: 'محتوای کانتینر داخلی',    hasHover: false, hasDisplay: true, selector: null, draftKey: 'topbar_el_login_inner_content_style' },
    'topbar-el-login-forms':        { label: 'فرم‌ها',                  hasHover: false, hasDisplay: true, selector: null, draftKey: 'topbar_el_login_forms_style' },
    'topbar-el-login-input':        { label: 'ورودی متن',               hasHover: false, hasDisplay: true, selector: null, draftKey: 'topbar_el_login_input_style' },
    'topbar-el-login-form-title':   { label: 'عنوان فرم',               hasHover: false, hasDisplay: true, selector: null, draftKey: 'topbar_el_login_form_title_style' },
    'topbar-el-login-buttons':      { label: 'دکمه‌ها',                 hasHover: false, hasDisplay: true, selector: null, draftKey: 'topbar_el_login_buttons_style' },
    'topbar-el-login-post-buttons': { label: 'دکمه‌ها بعد از ورود',     hasHover: false, hasDisplay: true, selector: null, draftKey: 'topbar_el_login_post_buttons_style' },
    'topbar-el-login-links':        { label: 'لینک‌ها',                 hasHover: false, hasDisplay: true, selector: null, draftKey: 'topbar_el_login_links_style' },
    // المان «آیکون و متن» (Capture235) — طبق تصریح دقیق کاربر، هر دو
    // کاشی («آیکون»، «عنوان») تب شناور دارن.
    'topbar-el-icon-text-icon':  { label: 'آیکون', hasHover: true, hasDisplay: true, selector: null, draftKey: 'topbar_el_icon_text_icon_style' },
    'topbar-el-icon-text-title': { label: 'عنوان', hasHover: true, hasDisplay: true, selector: null, draftKey: 'topbar_el_icon_text_title_style' },
    // المان «آیکون، متن و زیرنویس» (Capture97) — طبق تصریح دقیق کاربر،
    // هر ۴ کاشی تب شناور دارن.
    'topbar-el-icon-subtitle-container': { label: 'کانتینر',  hasHover: true, hasDisplay: true, selector: null, draftKey: 'topbar_el_icon_subtitle_container_style' },
    'topbar-el-icon-subtitle-title':     { label: 'عنوان',    hasHover: true, hasDisplay: true, selector: null, draftKey: 'topbar_el_icon_subtitle_title_style' },
    'topbar-el-icon-subtitle-subtitle':  { label: 'زیرنویس',  hasHover: true, hasDisplay: true, selector: null, draftKey: 'topbar_el_icon_subtitle_subtitle_style' },
    'topbar-el-icon-subtitle-icon':      { label: 'آیکون',    hasHover: true, hasDisplay: true, selector: null, draftKey: 'topbar_el_icon_subtitle_icon_style' },
    // المان «فروشگاه (سبد خرید)» (Capture238) — طبق تصریح دقیق کاربر،
    // هیچ‌کدوم از ۵ کاشی تب شناور ندارن.
    'topbar-el-shop-cart-container': { label: 'کانتینر',           hasHover: false, hasDisplay: true, selector: '.bsc-el-cart', draftKey: 'topbar_el_shop_cart_container_style' },
    'topbar-el-shop-cart-icon':      { label: 'آیکون',             hasHover: false, hasDisplay: true, selector: '.bsc-el-cart-icon', draftKey: 'topbar_el_shop_cart_icon_style' },
    'topbar-el-shop-cart-title':     { label: 'عنوان',             hasHover: false, hasDisplay: true, selector: '.bsc-el-cart-title', draftKey: 'topbar_el_shop_cart_title_style' },
    'topbar-el-shop-cart-count':     { label: 'تعداد',             hasHover: false, hasDisplay: true, selector: '.bsc-el-cart-count', draftKey: 'topbar_el_shop_cart_count_style' },
    'topbar-el-shop-cart-dropdown':  { label: 'سبد خرید کشویی',    hasHover: false, hasDisplay: true, selector: null, draftKey: 'topbar_el_shop_cart_dropdown_style' },
    // المان «فروشگاه (علاقمندی‌ها)» — طبق درخواست صریح کاربر، عیناً
    // مطابق «فروشگاه (سبد خرید)»، فقط برچسب‌ها با موضوع علاقمندی‌ها.
    'topbar-el-shop-wishlist-container': { label: 'کانتینر',            hasHover: false, hasDisplay: true, selector: null, draftKey: 'topbar_el_shop_wishlist_container_style' },
    'topbar-el-shop-wishlist-icon':      { label: 'آیکون',              hasHover: false, hasDisplay: true, selector: null, draftKey: 'topbar_el_shop_wishlist_icon_style' },
    'topbar-el-shop-wishlist-title':     { label: 'عنوان',              hasHover: false, hasDisplay: true, selector: null, draftKey: 'topbar_el_shop_wishlist_title_style' },
    'topbar-el-shop-wishlist-count':     { label: 'تعداد',              hasHover: false, hasDisplay: true, selector: null, draftKey: 'topbar_el_shop_wishlist_count_style' },
    'topbar-el-shop-wishlist-dropdown':  { label: 'علاقمندی‌های کشویی', hasHover: false, hasDisplay: true, selector: null, draftKey: 'topbar_el_shop_wishlist_dropdown_style' },
    // المان «فروشگاه (مقایسه)» — عیناً مطابق «فروشگاه (سبد خرید)»، فقط
    // برچسب‌ها با موضوع مقایسه.
    'topbar-el-shop-compare-container': { label: 'کانتینر',       hasHover: false, hasDisplay: true, selector: null, draftKey: 'topbar_el_shop_compare_container_style' },
    'topbar-el-shop-compare-icon':      { label: 'آیکون',         hasHover: false, hasDisplay: true, selector: null, draftKey: 'topbar_el_shop_compare_icon_style' },
    'topbar-el-shop-compare-title':     { label: 'عنوان',         hasHover: false, hasDisplay: true, selector: null, draftKey: 'topbar_el_shop_compare_title_style' },
    'topbar-el-shop-compare-count':     { label: 'تعداد',         hasHover: false, hasDisplay: true, selector: null, draftKey: 'topbar_el_shop_compare_count_style' },
    'topbar-el-shop-compare-dropdown':  { label: 'مقایسه کشویی',  hasHover: false, hasDisplay: true, selector: null, draftKey: 'topbar_el_shop_compare_dropdown_style' },
    // المان «محتوای کشویی» (Capture239) — طبق تصریح دقیق کاربر، «آبشاری»
    // بدون تب شناور، «آیکون» با تب شناور.
    'topbar-el-dropdown-content-cascade': { label: 'آبشاری', hasHover: false, hasDisplay: true, selector: null, draftKey: 'topbar_el_dropdown_content_cascade_style' },
    'topbar-el-dropdown-content-icon':    { label: 'آیکون',  hasHover: true,  hasDisplay: true, selector: null, draftKey: 'topbar_el_dropdown_content_icon_style' },
    // المان «نوار کناری بوم خاموش» — طبق تصریح دقیق کاربر، «نوار کناری
    // مخفی» بدون تب شناور، «آیکون» با تب شناور.
    'topbar-el-offcanvas-sidebar-hidden': { label: 'نوار کناری مخفی', hasHover: false, hasDisplay: true, selector: null, draftKey: 'topbar_el_offcanvas_sidebar_hidden_style' },
    'topbar-el-offcanvas-sidebar-icon':   { label: 'آیکون',           hasHover: true,  hasDisplay: true, selector: null, draftKey: 'topbar_el_offcanvas_sidebar_icon_style' },
    // المان «آواتار کاربر وارد شده» (Capture243) — طبق تصریح دقیق کاربر،
    // بدون تب شناور.
    'topbar-el-avatar-style': { label: 'آواتار', hasHover: false, hasDisplay: true, selector: null, draftKey: 'topbar_el_avatar_style' },
    ...HEADER_STICKY_GSE_TARGETS, // «سربرگ ‹ سربرگ (چسبان)» — sections/header-sticky.js
};
// «سربرگ (اصلی)» و «سربرگ (نوار پائین)» طبق درخواست صریح کاربر باید
// ۱۰۰٪ همون محتوای «سربرگ (نوار بالا)» رو داشته باشن (فقط دستور کلی/
// عنوان صفحه فرق داره). به‌جای هزاران خط کپی دستی، هر ۶۹ هدف GSE که با
// `topbar-` شروع می‌شن (المان‌ها + طرح‌های سطر + طرح منو) این‌جا به‌صورت
// مکانیکی به دو خانواده‌ی موازی `main-*`/`bottombar-*` کلون می‌شن —
// دقیقاً همون label/hasHover/hasDisplay، فقط پیشوند کلید و draftKey
// عوض می‌شه. اگه فردا یک هدف GSE جدید به یک المان نوار بالا اضافه بشه،
// همین‌جا خودکار برای هر سه صفحه هم اضافه می‌شه، بدون نیاز به سه‌جا
// دستکاری.
// «پاورقی (نوار بالا)»/«پاورقی (نوار پائین)» — طبق تصریح دقیق کاربر
// ۱۰۰٪ منطبق با «سربرگ (نوار بالا)» — دو zonePrefix جدید (`foottop`/
// `footbtm`) به همین حلقه‌ی خودکار موجود اضافه شدن؛ همون ۶۹ هدف GSE
// (المان‌ها + طرح‌های سطر + طرح منو) بدون نیاز به دست‌کاری جدا کلون می‌شن.
['main', 'bottombar', 'mobilehdr', 'foottop', 'footbtm'].forEach(zonePrefix => {
    Object.keys(GSE_TARGETS).forEach(key => {
        if (!key.startsWith('topbar-')) return;
        const newKey = zonePrefix + '-' + key.slice('topbar-'.length);
        const orig = GSE_TARGETS[key];
        GSE_TARGETS[newKey] = { ...orig, draftKey: zonePrefix + '_' + orig.draftKey.slice('topbar_'.length) };
    });
});
// «سربرگ ‹ سربرگ (موبایل)» — ۳ برچسب «طرح‌های سطر» + ۸ کاشی Offcanvas: sections/header-mobile.js (همین نقطه، همون ترتیب)
registerHeaderMobileGseTargets(GSE_TARGETS);
// «سربرگ ‹ سربرگ (تنظیمات بیشتر)» — ۳ کاشی: sections/header-extra.js (همین نقطه، همون ترتیب)
registerHeaderExtraGseTargets(GSE_TARGETS);
// «سربرگ ‹ ثابت (ناوبری موبایل)» — ۷ کاشی: sections/header-mobile-nav.js (همین نقطه، همون ترتیب)
registerHeaderMobileNavGseTargets(GSE_TARGETS);
// «سربرگ ‹ عنوان و راهنمای مسیر» — ۶ کاشی: sections/header-title-breadcrumb.js (همین نقطه، همون ترتیب)
registerHeaderTitleBreadcrumbGseTargets(GSE_TARGETS);
// «سربرگ ‹ عنوان و راهنمای مسیر (جداکننده)» — کاشی «جداکننده»: sections/header-title-breadcrumb-divider.js (همین نقطه)
registerHeaderTitleDividerGseTargets(GSE_TARGETS);
// «پاورقی ‹ پاورقی (جداکننده)» — کاشی «جداکننده»: sections/footer-divider.js (همین نقطه)
registerFooterDividerGseTargets(GSE_TARGETS);
// «پاورقی ‹ ابزارک‌ها» — طبق قانون ۴.۱۰ RULES.md در sections/footer-widgets.js (همین نقطه)
Object.assign(GSE_TARGETS, FOOTER_WIDGETS_GSE_TARGETS);
// «پاورقی ‹ تنظیمات بیشتر» (Capture265) — ۴ کاشی: sections/footer-extra.js (همین نقطه، همون ترتیب)
registerFooterExtraGseTargets(GSE_TARGETS);
// «وبلاگ ‹ استایل دهی به آرشیو» — طبق قانون ۴.۱۰ RULES.md در sections/blog-archive-styling.js (همین نقطه)
Object.assign(GSE_TARGETS, BLOG_ARCHIVE_STYLING_GSE_TARGETS);
// «وبلاگ ‹ طرح‌ها برای هر نوشته» — گروه اصلی (بدون هدر).
GSE_TARGETS['blog-single-container']  = { label: 'کانتینر',    hasHover: false, hasDisplay: true, selector: '.bs-blog-single', draftKey: 'blog_single_container_style' };
GSE_TARGETS['blog-single-title']      = { label: 'عنوان',      hasHover: false, hasDisplay: true, selector: '.bs-bsg-title', draftKey: 'blog_single_title_style' };
GSE_TARGETS['blog-single-title-meta'] = { label: 'متای عنوان', hasHover: true,  hasDisplay: true, selector: '.bs-bsg-title-meta', draftKey: 'blog_single_title_meta_style' };
GSE_TARGETS['blog-single-image']      = { label: 'تصویر',      hasHover: false, hasDisplay: true, selector: '.bs-bsg-image', draftKey: 'blog_single_image_style' };
GSE_TARGETS['blog-single-meta']       = { label: 'متا',        hasHover: true,  hasDisplay: true, selector: '.bs-bsg-meta', draftKey: 'blog_single_meta_style' };
GSE_TARGETS['blog-single-meta-icon']  = { label: 'آیکون متا',  hasHover: false, hasDisplay: true, selector: '.bs-bsg-meta-icon', draftKey: 'blog_single_meta_icon_style' };
// «مطالب قبلی و بعدی».
GSE_TARGETS['blog-single-nav-container'] = { label: 'کانتینر',      hasHover: false, hasDisplay: true, selector: '.bs-bsg-nav', draftKey: 'blog_single_nav_container_style' };
GSE_TARGETS['blog-single-nav-icons']     = { label: 'آیکون‌ها',     hasHover: true,  hasDisplay: true, selector: '.bs-bsg-nav-icon', draftKey: 'blog_single_nav_icons_style' };
GSE_TARGETS['blog-single-nav-titles']    = { label: 'عنوان‌ها',     hasHover: true,  hasDisplay: true, selector: '.bs-bsg-nav-title', draftKey: 'blog_single_nav_titles_style' };
GSE_TARGETS['blog-single-nav-subtitle']  = { label: 'عنوان فرعی',   hasHover: false, hasDisplay: true, selector: '.bs-bsg-nav-subtitle', draftKey: 'blog_single_nav_subtitle_style' };
// «نوشته‌های مرتبط و دیدگاه‌ها».
GSE_TARGETS['blog-single-related-container']       = { label: 'کانتینر',       hasHover: false, hasDisplay: true, selector: '.bs-bsg-related', draftKey: 'blog_single_related_container_style' };
GSE_TARGETS['blog-single-related-title']           = { label: 'عنوان',         hasHover: false, hasDisplay: true, selector: '.bs-bsg-related-title', draftKey: 'blog_single_related_title_style' };
GSE_TARGETS['blog-single-related-heading-shape-1'] = { label: 'شکل عنوان ۱',   hasHover: false, hasDisplay: true, selector: null, draftKey: 'blog_single_related_heading_shape_1_style' };
GSE_TARGETS['blog-single-related-heading-shape-2'] = { label: 'شکل عنوان ۲',   hasHover: false, hasDisplay: true, selector: null, draftKey: 'blog_single_related_heading_shape_2_style' };
GSE_TARGETS['blog-single-related-posts']           = { label: 'نوشته‌ها',      hasHover: true,  hasDisplay: true, selector: '.bs-bsg-rel-post', draftKey: 'blog_single_related_posts_style' };
GSE_TARGETS['blog-single-related-images']          = { label: 'تصاویر',       hasHover: true,  hasDisplay: true, selector: '.bs-bsg-rel-image', draftKey: 'blog_single_related_images_style' };
GSE_TARGETS['blog-single-related-titles']          = { label: 'عنوان‌ها',      hasHover: true,  hasDisplay: true, selector: '.bs-bsg-rel-title', draftKey: 'blog_single_related_titles_style' };
GSE_TARGETS['blog-single-related-meta']            = { label: 'متا',          hasHover: false, hasDisplay: true, selector: '.bs-bsg-rel-meta', draftKey: 'blog_single_related_meta_style' };
GSE_TARGETS['blog-single-related-meta-links']      = { label: 'لینک‌های متا',  hasHover: true,  hasDisplay: true, selector: '.bs-bsg-rel-meta-link', draftKey: 'blog_single_related_meta_links_style' };
GSE_TARGETS['blog-single-comments']                = { label: 'دیدگاه‌ها',     hasHover: false, hasDisplay: true, selector: '.bs-bsg-comments', draftKey: 'blog_single_comments_style' };
// «پروژه‌ها ‹ استایل دهی آرشیو» — طبق قانون ۴.۱۰ RULES.md در sections/project-archive-styling.js (همین نقطه)
Object.assign(GSE_TARGETS, PROJECT_ARCHIVE_STYLING_GSE_TARGETS);
// «پروژه‌ها ‹ طرح‌ها برای هر نوشته» — طبق قانون ۴.۱۰ RULES.md در sections/project-single-styling.js (همین نقطه)
Object.assign(GSE_TARGETS, PROJECT_SINGLE_STYLING_GSE_TARGETS);
// «عمومی ‹ رنگ‌ها و طرح‌ها» — طبق قانون ۴.۸ RULES.md به یک ماژول مستقل
// منتقل شده (gse-targets-general-colors.js) و این‌جا merge می‌شه.
Object.assign(GSE_TARGETS, GENERAL_COLORS_GSE_TARGETS);
// «فروشگاه ‹ استایل دهی آرشیوی» (Capture ۱۴۴) — طبق قانون ۴.۸ RULES.md به
// یک ماژول مستقل منتقل شده (gse-targets-shop-archive.js) و این‌جا merge می‌شه.
Object.assign(GSE_TARGETS, SHOP_ARCHIVE_GSE_TARGETS);
// «فروشگاه ‹ طرح‌ها برای هر نوشته» — طبق قانون ۴.۸ RULES.md به یک ماژول
// مستقل منتقل شده (gse-targets-shop-single.js) و این‌جا merge می‌شه.
Object.assign(GSE_TARGETS, SHOP_SINGLE_GSE_TARGETS);
// «فروشگاه ‹ صفحه حساب کاربری» — طبق قانون ۴.۸ RULES.md به یک ماژول
// مستقل منتقل شده (gse-targets-shop-account.js) و این‌جا merge می‌شه.
Object.assign(GSE_TARGETS, SHOP_ACCOUNT_GSE_TARGETS);
// «فروشگاه ‹ طرح دهی بیشتر» — طبق قانون ۴.۸ RULES.md به یک ماژول مستقل
// منتقل شده (gse-targets-shop-more-styling.js) و این‌جا merge می‌شه.
Object.assign(GSE_TARGETS, SHOP_MORE_STYLING_GSE_TARGETS);
// «تایپوگرافی» (منوها/H1..H6/پاراگراف‌ها) — طبق قانون ۴.۸ RULES.md به یک
// ماژول مستقل منتقل شده (gse-targets-typography.js) و این‌جا merge می‌شه.
Object.assign(GSE_TARGETS, TYPOGRAPHY_GSE_TARGETS);
// «عمومی ‹ بارگذاری صفحه» (بارگذاری صفحه/پس‌زمینه) — طبق قانون ۴.۸ RULES.md
// به یک ماژول مستقل منتقل شده (gse-targets-page-loading.js) و این‌جا merge می‌شه.
Object.assign(GSE_TARGETS, PAGE_LOADING_GSE_TARGETS);
// «عمومی ‹ آیکون‌های اشتراک‌گذاری» (عنوان/کانتینر/آیکون‌ها/عنوان درون خطی) —
// طبق قانون ۴.۸ RULES.md به یک ماژول مستقل منتقل شده
// (gse-targets-share-icons.js) و این‌جا merge می‌شه.
Object.assign(GSE_TARGETS, SHARE_ICONS_GSE_TARGETS);
// «سربرگ ‹ لوگو» (لوگو/لوگوی جایگزین) — sections/header-logo.js، این‌جا merge می‌شه.
Object.assign(GSE_TARGETS, HEADER_LOGO_GSE_TARGETS);
// ادغام سطحی-عمیق مقدار ذخیره‌شده روی پیش‌فرض — تا کلیدهای گم‌شده (مثلاً
// یک ذخیره‌ی قدیمی‌تر قبل از اضافه‌شدن یک فیلد جدید) کرش نکنن.
function gseDeepMerge(base, saved) {
    if (!saved || typeof saved !== 'object') return base;
    const out = Array.isArray(base) ? base.slice() : { ...base };
    for (const k in saved) {
        if (saved[k] && typeof saved[k] === 'object' && !Array.isArray(saved[k]) && base[k] && typeof base[k] === 'object') {
            out[k] = gseDeepMerge(base[k], saved[k]);
        } else if (saved[k] !== undefined) {
            out[k] = saved[k];
        }
    }
    return out;
}
// طبق درخواست صریح کاربر («فونت‌هایی که روی آرت‌منتور داریم رو اینجا هم
// بیاریم چون آیکون‌ها برامون خیلی مهم هستن») — عیناً همون آرایه‌ی
// FA_ICONS که ArtMentor برای انتخاب‌گر آیکون واقعی‌اش استفاده می‌کنه
// (modules/ArtMentor/Resources/js/pagebuilder.js، ۲۸۱ آیکون Font
// Awesome، ۱۱ دسته)، کپی‌شده به این باندل جدا (دو Vite entry مستقلن،
// امکان import مشترک بدون تغییر ساختار pagebuilder.js نبود). هر تغییر
// آینده باید هر دو کپی رو هم‌زمان به‌روز کنه.
const FA_ICONS = [
    {cls:'fa-solid fa-star',          name:'star',            cat:'basic'},
    {cls:'fa-regular fa-star',        name:'star',            cat:'basic'},
    {cls:'fa-solid fa-heart',         name:'heart',           cat:'basic'},
    {cls:'fa-regular fa-heart',       name:'heart',           cat:'basic'},
    {cls:'fa-solid fa-check',         name:'check',           cat:'basic'},
    {cls:'fa-solid fa-xmark',         name:'xmark',           cat:'basic'},
    {cls:'fa-solid fa-plus',          name:'plus',            cat:'basic'},
    {cls:'fa-solid fa-minus',         name:'minus',           cat:'basic'},
    {cls:'fa-solid fa-circle-check',  name:'circle-check',    cat:'basic'},
    {cls:'fa-solid fa-circle-xmark',  name:'circle-xmark',    cat:'basic'},
    {cls:'fa-solid fa-circle-info',   name:'circle-info',     cat:'basic'},
    {cls:'fa-solid fa-circle-plus',   name:'circle-plus',     cat:'basic'},
    {cls:'fa-solid fa-circle-minus',  name:'circle-minus',    cat:'basic'},
    {cls:'fa-solid fa-circle',        name:'circle',          cat:'basic'},
    {cls:'fa-regular fa-circle',      name:'circle',          cat:'basic'},
    {cls:'fa-solid fa-square',        name:'square',          cat:'basic'},
    {cls:'fa-regular fa-square',      name:'square',          cat:'basic'},
    {cls:'fa-solid fa-square-check',  name:'square-check',    cat:'basic'},
    {cls:'fa-solid fa-ban',           name:'ban',             cat:'basic'},
    {cls:'fa-solid fa-bolt',          name:'bolt',            cat:'basic'},
    {cls:'fa-solid fa-fire',          name:'fire',            cat:'basic'},
    {cls:'fa-solid fa-gem',           name:'gem',             cat:'basic'},
    {cls:'fa-solid fa-crown',         name:'crown',           cat:'basic'},
    {cls:'fa-solid fa-flag',          name:'flag',            cat:'basic'},
    {cls:'fa-solid fa-bookmark',      name:'bookmark',        cat:'basic'},
    {cls:'fa-regular fa-bookmark',    name:'bookmark',        cat:'basic'},
    {cls:'fa-solid fa-tag',           name:'tag',             cat:'basic'},
    {cls:'fa-solid fa-tags',          name:'tags',            cat:'basic'},
    {cls:'fa-solid fa-bell',          name:'bell',            cat:'basic'},
    {cls:'fa-regular fa-bell',        name:'bell',            cat:'basic'},
    {cls:'fa-solid fa-thumbs-up',     name:'thumbs-up',       cat:'basic'},
    {cls:'fa-solid fa-thumbs-down',   name:'thumbs-down',     cat:'basic'},
    {cls:'fa-solid fa-hand-pointer',  name:'hand-pointer',    cat:'basic'},
    {cls:'fa-solid fa-eye',           name:'eye',             cat:'basic'},
    {cls:'fa-regular fa-eye',         name:'eye',             cat:'basic'},
    {cls:'fa-solid fa-eye-slash',     name:'eye-slash',       cat:'basic'},
    {cls:'fa-solid fa-lock',          name:'lock',            cat:'basic'},
    {cls:'fa-solid fa-lock-open',     name:'lock-open',       cat:'basic'},
    {cls:'fa-solid fa-key',           name:'key',             cat:'basic'},
    {cls:'fa-solid fa-shield',        name:'shield',          cat:'basic'},
    {cls:'fa-solid fa-shield-halved', name:'shield-halved',   cat:'basic'},
    {cls:'fa-solid fa-magnifying-glass',name:'search',        cat:'basic'},
    {cls:'fa-solid fa-filter',        name:'filter',          cat:'basic'},
    {cls:'fa-solid fa-sliders',       name:'sliders',         cat:'basic'},
    {cls:'fa-solid fa-gear',          name:'gear',            cat:'basic'},
    {cls:'fa-solid fa-gears',         name:'gears',           cat:'basic'},
    {cls:'fa-solid fa-wrench',        name:'wrench',          cat:'basic'},
    {cls:'fa-solid fa-screwdriver',   name:'screwdriver',     cat:'basic'},
    {cls:'fa-solid fa-hammer',        name:'hammer',          cat:'basic'},
    {cls:'fa-solid fa-trash',         name:'trash',           cat:'basic'},
    {cls:'fa-regular fa-trash-can',   name:'trash-can',       cat:'basic'},
    {cls:'fa-solid fa-pen',           name:'pen',             cat:'basic'},
    {cls:'fa-solid fa-pen-to-square', name:'pen-to-square',   cat:'basic'},
    {cls:'fa-solid fa-pencil',        name:'pencil',          cat:'basic'},
    {cls:'fa-solid fa-copy',          name:'copy',            cat:'basic'},
    {cls:'fa-solid fa-paste',         name:'paste',           cat:'basic'},
    {cls:'fa-solid fa-cut',           name:'scissors',        cat:'basic'},
    {cls:'fa-solid fa-share',         name:'share',           cat:'basic'},
    {cls:'fa-solid fa-upload',        name:'upload',          cat:'basic'},
    {cls:'fa-solid fa-download',      name:'download',        cat:'basic'},
    {cls:'fa-solid fa-link',          name:'link',            cat:'basic'},
    {cls:'fa-solid fa-ellipsis',      name:'ellipsis',        cat:'basic'},
    {cls:'fa-solid fa-ellipsis-vertical',name:'ellipsis-vertical',cat:'basic'},
    {cls:'fa-solid fa-arrow-right',   name:'arrow-right',     cat:'arrows'},
    {cls:'fa-solid fa-arrow-left',    name:'arrow-left',      cat:'arrows'},
    {cls:'fa-solid fa-arrow-up',      name:'arrow-up',        cat:'arrows'},
    {cls:'fa-solid fa-arrow-down',    name:'arrow-down',      cat:'arrows'},
    {cls:'fa-solid fa-arrows-left-right',name:'arrows-left-right',cat:'arrows'},
    {cls:'fa-solid fa-arrows-up-down',name:'arrows-up-down',  cat:'arrows'},
    {cls:'fa-solid fa-chevron-right', name:'chevron-right',   cat:'arrows'},
    {cls:'fa-solid fa-chevron-left',  name:'chevron-left',    cat:'arrows'},
    {cls:'fa-solid fa-chevron-up',    name:'chevron-up',      cat:'arrows'},
    {cls:'fa-solid fa-chevron-down',  name:'chevron-down',    cat:'arrows'},
    {cls:'fa-solid fa-angle-right',   name:'angle-right',     cat:'arrows'},
    {cls:'fa-solid fa-angle-left',    name:'angle-left',      cat:'arrows'},
    {cls:'fa-solid fa-angle-up',      name:'angle-up',        cat:'arrows'},
    {cls:'fa-solid fa-angle-down',    name:'angle-down',      cat:'arrows'},
    {cls:'fa-solid fa-angles-right',  name:'angles-right',    cat:'arrows'},
    {cls:'fa-solid fa-angles-left',   name:'angles-left',     cat:'arrows'},
    {cls:'fa-solid fa-rotate-right',  name:'rotate-right',    cat:'arrows'},
    {cls:'fa-solid fa-rotate-left',   name:'rotate-left',     cat:'arrows'},
    {cls:'fa-solid fa-turn-up',       name:'turn-up',         cat:'arrows'},
    {cls:'fa-solid fa-turn-down',     name:'turn-down',       cat:'arrows'},
    {cls:'fa-solid fa-reply',         name:'reply',           cat:'arrows'},
    {cls:'fa-solid fa-forward',       name:'forward',         cat:'arrows'},
    {cls:'fa-solid fa-backward',      name:'backward',        cat:'arrows'},
    {cls:'fa-solid fa-up-right-from-square',name:'external-link',cat:'arrows'},
    {cls:'fa-solid fa-house',         name:'house',           cat:'arrows'},
    {cls:'fa-solid fa-map',           name:'map',             cat:'arrows'},
    {cls:'fa-solid fa-location-dot',  name:'location-dot',    cat:'arrows'},
    {cls:'fa-solid fa-compass',       name:'compass',         cat:'arrows'},
    {cls:'fa-solid fa-route',         name:'route',           cat:'arrows'},
    {cls:'fa-solid fa-envelope',      name:'envelope',        cat:'comm'},
    {cls:'fa-regular fa-envelope',    name:'envelope',        cat:'comm'},
    {cls:'fa-solid fa-envelope-open', name:'envelope-open',   cat:'comm'},
    {cls:'fa-solid fa-phone',         name:'phone',           cat:'comm'},
    {cls:'fa-solid fa-phone-flip',    name:'phone-flip',      cat:'comm'},
    {cls:'fa-solid fa-mobile',        name:'mobile',          cat:'comm'},
    {cls:'fa-solid fa-mobile-screen', name:'mobile-screen',   cat:'comm'},
    {cls:'fa-solid fa-message',       name:'message',         cat:'comm'},
    {cls:'fa-regular fa-message',     name:'message',         cat:'comm'},
    {cls:'fa-solid fa-comments',      name:'comments',        cat:'comm'},
    {cls:'fa-regular fa-comments',    name:'comments',        cat:'comm'},
    {cls:'fa-solid fa-comment',       name:'comment',         cat:'comm'},
    {cls:'fa-solid fa-paper-plane',   name:'paper-plane',     cat:'comm'},
    {cls:'fa-regular fa-paper-plane', name:'paper-plane',     cat:'comm'},
    {cls:'fa-solid fa-at',            name:'at',              cat:'comm'},
    {cls:'fa-solid fa-hashtag',       name:'hashtag',         cat:'comm'},
    {cls:'fa-solid fa-share-nodes',   name:'share-nodes',     cat:'comm'},
    {cls:'fa-solid fa-rss',           name:'rss',             cat:'comm'},
    {cls:'fa-solid fa-satellite-dish',name:'satellite-dish',  cat:'comm'},
    {cls:'fa-solid fa-play',          name:'play',            cat:'media'},
    {cls:'fa-solid fa-pause',         name:'pause',           cat:'media'},
    {cls:'fa-solid fa-stop',          name:'stop',            cat:'media'},
    {cls:'fa-solid fa-forward-step',  name:'forward-step',    cat:'media'},
    {cls:'fa-solid fa-backward-step', name:'backward-step',   cat:'media'},
    {cls:'fa-solid fa-volume-high',   name:'volume-high',     cat:'media'},
    {cls:'fa-solid fa-volume-low',    name:'volume-low',      cat:'media'},
    {cls:'fa-solid fa-volume-xmark',  name:'volume-xmark',    cat:'media'},
    {cls:'fa-solid fa-music',         name:'music',           cat:'media'},
    {cls:'fa-solid fa-headphones',    name:'headphones',      cat:'media'},
    {cls:'fa-solid fa-microphone',    name:'microphone',      cat:'media'},
    {cls:'fa-solid fa-video',         name:'video',           cat:'media'},
    {cls:'fa-solid fa-camera',        name:'camera',          cat:'media'},
    {cls:'fa-regular fa-image',       name:'image',           cat:'media'},
    {cls:'fa-solid fa-images',        name:'images',          cat:'media'},
    {cls:'fa-solid fa-film',          name:'film',            cat:'media'},
    {cls:'fa-solid fa-photo-film',    name:'photo-film',      cat:'media'},
    {cls:'fa-solid fa-podcast',       name:'podcast',         cat:'media'},
    {cls:'fa-solid fa-radio',         name:'radio',           cat:'media'},
    {cls:'fa-solid fa-tv',            name:'tv',              cat:'media'},
    {cls:'fa-solid fa-cart-shopping', name:'cart-shopping',   cat:'commerce'},
    {cls:'fa-solid fa-cart-plus',     name:'cart-plus',       cat:'commerce'},
    {cls:'fa-solid fa-bag-shopping',  name:'bag-shopping',    cat:'commerce'},
    {cls:'fa-solid fa-store',         name:'store',           cat:'commerce'},
    {cls:'fa-solid fa-shop',          name:'shop',            cat:'commerce'},
    {cls:'fa-solid fa-credit-card',   name:'credit-card',     cat:'commerce'},
    {cls:'fa-solid fa-money-bill',    name:'money-bill',      cat:'commerce'},
    {cls:'fa-solid fa-dollar-sign',   name:'dollar-sign',     cat:'commerce'},
    {cls:'fa-solid fa-percent',       name:'percent',         cat:'commerce'},
    {cls:'fa-solid fa-receipt',       name:'receipt',         cat:'commerce'},
    {cls:'fa-solid fa-ticket',        name:'ticket',          cat:'commerce'},
    {cls:'fa-solid fa-gift',          name:'gift',            cat:'commerce'},
    {cls:'fa-solid fa-box',           name:'box',             cat:'commerce'},
    {cls:'fa-solid fa-boxes-stacked', name:'boxes',           cat:'commerce'},
    {cls:'fa-solid fa-truck',         name:'truck',           cat:'commerce'},
    {cls:'fa-solid fa-truck-fast',    name:'truck-fast',      cat:'commerce'},
    {cls:'fa-solid fa-warehouse',     name:'warehouse',       cat:'commerce'},
    {cls:'fa-solid fa-chart-line',    name:'chart-line',      cat:'commerce'},
    {cls:'fa-solid fa-chart-bar',     name:'chart-bar',       cat:'commerce'},
    {cls:'fa-solid fa-chart-pie',     name:'chart-pie',       cat:'commerce'},
    {cls:'fa-solid fa-trophy',        name:'trophy',          cat:'commerce'},
    {cls:'fa-solid fa-award',         name:'award',           cat:'commerce'},
    {cls:'fa-solid fa-medal',         name:'medal',           cat:'commerce'},
    {cls:'fa-solid fa-handshake',     name:'handshake',       cat:'commerce'},
    {cls:'fa-solid fa-briefcase',     name:'briefcase',       cat:'commerce'},
    {cls:'fa-solid fa-building',      name:'building',        cat:'commerce'},
    {cls:'fa-solid fa-industry',      name:'industry',        cat:'commerce'},
    {cls:'fa-solid fa-user',          name:'user',            cat:'people'},
    {cls:'fa-regular fa-user',        name:'user',            cat:'people'},
    {cls:'fa-solid fa-users',         name:'users',           cat:'people'},
    {cls:'fa-solid fa-user-plus',     name:'user-plus',       cat:'people'},
    {cls:'fa-solid fa-user-check',    name:'user-check',      cat:'people'},
    {cls:'fa-solid fa-user-tie',      name:'user-tie',        cat:'people'},
    {cls:'fa-solid fa-user-circle',   name:'user-circle',     cat:'people'},
    {cls:'fa-solid fa-person',        name:'person',          cat:'people'},
    {cls:'fa-solid fa-child',         name:'child',           cat:'people'},
    {cls:'fa-solid fa-baby',          name:'baby',            cat:'people'},
    {cls:'fa-solid fa-address-card',  name:'address-card',    cat:'people'},
    {cls:'fa-solid fa-id-card',       name:'id-card',         cat:'people'},
    {cls:'fa-solid fa-id-badge',      name:'id-badge',        cat:'people'},
    {cls:'fa-solid fa-graduation-cap',name:'graduation-cap',  cat:'people'},
    {cls:'fa-solid fa-stethoscope',   name:'stethoscope',     cat:'people'},
    {cls:'fa-solid fa-file',          name:'file',            cat:'files'},
    {cls:'fa-regular fa-file',        name:'file',            cat:'files'},
    {cls:'fa-solid fa-file-lines',    name:'file-lines',      cat:'files'},
    {cls:'fa-solid fa-file-pdf',      name:'file-pdf',        cat:'files'},
    {cls:'fa-solid fa-file-image',    name:'file-image',      cat:'files'},
    {cls:'fa-solid fa-file-video',    name:'file-video',      cat:'files'},
    {cls:'fa-solid fa-file-audio',    name:'file-audio',      cat:'files'},
    {cls:'fa-solid fa-file-code',     name:'file-code',       cat:'files'},
    {cls:'fa-solid fa-file-zipper',   name:'file-zipper',     cat:'files'},
    {cls:'fa-solid fa-folder',        name:'folder',          cat:'files'},
    {cls:'fa-regular fa-folder',      name:'folder',          cat:'files'},
    {cls:'fa-solid fa-folder-open',   name:'folder-open',     cat:'files'},
    {cls:'fa-solid fa-paperclip',     name:'paperclip',       cat:'files'},
    {cls:'fa-solid fa-newspaper',     name:'newspaper',       cat:'files'},
    {cls:'fa-solid fa-book',          name:'book',            cat:'files'},
    {cls:'fa-solid fa-book-open',     name:'book-open',       cat:'files'},
    {cls:'fa-solid fa-bookmark',      name:'bookmark',        cat:'files'},
    {cls:'fa-solid fa-clipboard',     name:'clipboard',       cat:'files'},
    {cls:'fa-regular fa-clipboard',   name:'clipboard',       cat:'files'},
    {cls:'fa-solid fa-list',          name:'list',            cat:'files'},
    {cls:'fa-solid fa-list-ul',       name:'list-ul',         cat:'files'},
    {cls:'fa-solid fa-list-check',    name:'list-check',      cat:'files'},
    {cls:'fa-solid fa-table',         name:'table',           cat:'files'},
    {cls:'fa-solid fa-laptop',        name:'laptop',          cat:'tech'},
    {cls:'fa-solid fa-desktop',       name:'desktop',         cat:'tech'},
    {cls:'fa-solid fa-tablet',        name:'tablet',          cat:'tech'},
    {cls:'fa-solid fa-keyboard',      name:'keyboard',        cat:'tech'},
    {cls:'fa-solid fa-mouse',         name:'mouse',           cat:'tech'},
    {cls:'fa-solid fa-print',         name:'print',           cat:'tech'},
    {cls:'fa-solid fa-database',      name:'database',        cat:'tech'},
    {cls:'fa-solid fa-server',        name:'server',          cat:'tech'},
    {cls:'fa-solid fa-code',          name:'code',            cat:'tech'},
    {cls:'fa-solid fa-terminal',      name:'terminal',        cat:'tech'},
    {cls:'fa-solid fa-bug',           name:'bug',             cat:'tech'},
    {cls:'fa-solid fa-wifi',          name:'wifi',            cat:'tech'},
    {cls:'fa-solid fa-bluetooth',     name:'bluetooth',       cat:'tech'},
    {cls:'fa-solid fa-battery-full',  name:'battery-full',    cat:'tech'},
    {cls:'fa-solid fa-plug',          name:'plug',            cat:'tech'},
    {cls:'fa-solid fa-power-off',     name:'power-off',       cat:'tech'},
    {cls:'fa-solid fa-cloud',         name:'cloud',           cat:'tech'},
    {cls:'fa-solid fa-cloud-arrow-up',name:'cloud-upload',    cat:'tech'},
    {cls:'fa-solid fa-cloud-arrow-down',name:'cloud-download',cat:'tech'},
    {cls:'fa-solid fa-robot',         name:'robot',           cat:'tech'},
    {cls:'fa-solid fa-microchip',     name:'microchip',       cat:'tech'},
    {cls:'fa-solid fa-satellite',     name:'satellite',       cat:'tech'},
    {cls:'fa-solid fa-sun',           name:'sun',             cat:'nature'},
    {cls:'fa-regular fa-sun',         name:'sun',             cat:'nature'},
    {cls:'fa-solid fa-moon',          name:'moon',            cat:'nature'},
    {cls:'fa-solid fa-snowflake',     name:'snowflake',       cat:'nature'},
    {cls:'fa-solid fa-cloud-sun',     name:'cloud-sun',       cat:'nature'},
    {cls:'fa-solid fa-cloud-rain',    name:'cloud-rain',      cat:'nature'},
    {cls:'fa-solid fa-wind',          name:'wind',            cat:'nature'},
    {cls:'fa-solid fa-tree',          name:'tree',            cat:'nature'},
    {cls:'fa-solid fa-leaf',          name:'leaf',            cat:'nature'},
    {cls:'fa-solid fa-seedling',      name:'seedling',        cat:'nature'},
    {cls:'fa-solid fa-spa',           name:'spa',             cat:'nature'},
    {cls:'fa-solid fa-earth-asia',    name:'earth-asia',      cat:'nature'},
    {cls:'fa-solid fa-earth-americas',name:'earth-americas',  cat:'nature'},
    {cls:'fa-solid fa-car',           name:'car',             cat:'nature'},
    {cls:'fa-solid fa-plane',         name:'plane',           cat:'nature'},
    {cls:'fa-solid fa-bicycle',       name:'bicycle',         cat:'nature'},
    {cls:'fa-solid fa-ship',          name:'ship',            cat:'nature'},
    {cls:'fa-solid fa-train',         name:'train',           cat:'nature'},
    {cls:'fa-solid fa-heart-pulse',   name:'heart-pulse',     cat:'health'},
    {cls:'fa-solid fa-pills',         name:'pills',           cat:'health'},
    {cls:'fa-solid fa-syringe',       name:'syringe',         cat:'health'},
    {cls:'fa-solid fa-hospital',      name:'hospital',        cat:'health'},
    {cls:'fa-solid fa-kit-medical',   name:'kit-medical',     cat:'health'},
    {cls:'fa-solid fa-dumbbell',      name:'dumbbell',        cat:'health'},
    {cls:'fa-solid fa-utensils',      name:'utensils',        cat:'health'},
    {cls:'fa-solid fa-mug-hot',       name:'mug-hot',         cat:'health'},
    {cls:'fa-solid fa-pizza-slice',   name:'pizza-slice',     cat:'health'},
    {cls:'fa-solid fa-burger',        name:'burger',          cat:'health'},
    {cls:'fa-solid fa-apple-whole',   name:'apple',           cat:'health'},
    {cls:'fa-solid fa-glass-water',   name:'glass-water',     cat:'health'},
    {cls:'fa-brands fa-instagram',    name:'instagram',       cat:'brands'},
    {cls:'fa-brands fa-facebook',     name:'facebook',        cat:'brands'},
    {cls:'fa-brands fa-facebook-f',   name:'facebook-f',      cat:'brands'},
    {cls:'fa-brands fa-x-twitter',    name:'x-twitter',       cat:'brands'},
    {cls:'fa-brands fa-twitter',      name:'twitter',         cat:'brands'},
    {cls:'fa-brands fa-telegram',     name:'telegram',        cat:'brands'},
    {cls:'fa-brands fa-whatsapp',     name:'whatsapp',        cat:'brands'},
    {cls:'fa-brands fa-youtube',      name:'youtube',         cat:'brands'},
    {cls:'fa-brands fa-linkedin',     name:'linkedin',        cat:'brands'},
    {cls:'fa-brands fa-linkedin-in',  name:'linkedin-in',     cat:'brands'},
    {cls:'fa-brands fa-github',       name:'github',          cat:'brands'},
    {cls:'fa-brands fa-gitlab',       name:'gitlab',          cat:'brands'},
    {cls:'fa-brands fa-tiktok',       name:'tiktok',          cat:'brands'},
    {cls:'fa-brands fa-pinterest',    name:'pinterest',       cat:'brands'},
    {cls:'fa-brands fa-snapchat',     name:'snapchat',        cat:'brands'},
    {cls:'fa-brands fa-discord',      name:'discord',         cat:'brands'},
    {cls:'fa-brands fa-slack',        name:'slack',           cat:'brands'},
    {cls:'fa-brands fa-wordpress',    name:'wordpress',       cat:'brands'},
    {cls:'fa-brands fa-google',       name:'google',          cat:'brands'},
    {cls:'fa-brands fa-google-play',  name:'google-play',     cat:'brands'},
    {cls:'fa-brands fa-apple',        name:'apple',           cat:'brands'},
    {cls:'fa-brands fa-android',      name:'android',         cat:'brands'},
    {cls:'fa-brands fa-windows',      name:'windows',         cat:'brands'},
    {cls:'fa-brands fa-paypal',       name:'paypal',          cat:'brands'},
    {cls:'fa-brands fa-stripe',       name:'stripe',          cat:'brands'},
    {cls:'fa-brands fa-cc-visa',      name:'cc-visa',         cat:'brands'},
    {cls:'fa-brands fa-cc-mastercard',name:'cc-mastercard',   cat:'brands'},
    {cls:'fa-brands fa-spotify',      name:'spotify',         cat:'brands'},
    {cls:'fa-brands fa-amazon',       name:'amazon',          cat:'brands'},
    {cls:'fa-brands fa-dropbox',      name:'dropbox',         cat:'brands'},
    {cls:'fa-brands fa-sketch',       name:'sketch',          cat:'brands'},
    {cls:'fa-brands fa-figma',        name:'figma',           cat:'brands'},
    {cls:'fa-brands fa-npm',          name:'npm',             cat:'brands'},
];
const FA_ICON_CATEGORIES = [
    { id: 'all', label: 'همه' }, { id: 'basic', label: 'پایه' }, { id: 'arrows', label: 'فلش‌ها' },
    { id: 'comm', label: 'ارتباط' }, { id: 'media', label: 'رسانه' }, { id: 'commerce', label: 'تجارت' },
    { id: 'people', label: 'افراد' }, { id: 'files', label: 'فایل‌ها' }, { id: 'tech', label: 'تکنولوژی' },
    { id: 'nature', label: 'طبیعت' }, { id: 'health', label: 'سلامت' }, { id: 'brands', label: 'برندها' },
];
function escapeHtml(str) {
    return String(str ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
}
// «سربرگ ‹ نوار بالا» — لیست کامل «المان»هایی که هر آیتم هر ناحیه
// (چپ/وسط/راست) می‌تونه ازش انتخاب کنه (طبق عکس مرجع، ۲۰ نوع + «انتخاب»).
const TOPBAR_ELEMENT_TYPES = [
    { value: '', label: 'انتخاب' },
    { value: 'logo', label: 'لوگو' },
    { value: 'logo-alt', label: 'لوگوی جایگزین' },
    { value: 'menu', label: 'منو' },
    { value: 'image', label: 'تصویر' },
    { value: 'search', label: 'جستجو' },
    { value: 'button', label: 'دکمه' },
    { value: 'divider', label: 'خط آزاد' },
    { value: 'social', label: 'شبکه‌های اجتماعی' },
    { value: 'login-popup', label: 'پاپ‌آپ ورود' },
    { value: 'icon-text', label: 'آیکون و متن' },
    { value: 'icon-subtitle', label: 'آیکون، متن و زیرنویس' },
    { value: 'shop-cart', label: 'فروشگاه (سبد خرید)' },
    { value: 'shop-wishlist', label: 'فروشگاه (علاقمندی‌ها)' },
    { value: 'shop-compare', label: 'فروشگاه (مقایسه)' },
    { value: 'dropdown-content', label: 'محتوای کشویی' },
    { value: 'offcanvas-sidebar', label: 'نوار کناری بوم خاموش' },
    { value: 'custom-template', label: 'الگوی دلخواه' },
    { value: 'custom-shortcode', label: 'کد کوتاه دلخواه' },
    { value: 'logged-in-avatar', label: 'آواتار کاربر وارد شده' },
    { value: 'language-switcher', label: 'انتخاب زبان' },
];
function topbarElementLabel(type) {
    const found = TOPBAR_ELEMENT_TYPES.find(t => t.value === type);
    return found ? found.label : 'انتخاب';
}
// انواع المانی که فعلاً فیلد اختصاصی خودشون رو دارن (بقیه فقط دراپ‌داون
// «المان» رو نشون می‌دن، منتظر عکس/توضیح بعدی).
const TOPBAR_TYPES_WITH_FIELDS = ['logo', 'logo-alt', 'menu', 'image', 'search', 'button', 'divider', 'social', 'login-popup', 'icon-text', 'icon-subtitle', 'shop-cart', 'shop-wishlist', 'shop-compare', 'dropdown-content', 'offcanvas-sidebar', 'custom-template', 'custom-shortcode', 'logged-in-avatar', 'language-switcher'];
// «سربرگ ‹ نوار بالا» ‹ المان «منو» — کدام منو نشون داده بشه.
const TOPBAR_MENU_OPTIONS = [
    { value: '', label: 'انتخاب' },
    { value: 'first', label: 'اول' },
    { value: 'second', label: 'دوم' },
    { value: 'single-page', label: 'تک صفحه' },
    { value: 'footer', label: 'پاورقی' },
    { value: 'mobile', label: 'موبایل' },
    { value: 'custom-2', label: 'دلخواه دوم' },
    { value: 'custom-3', label: 'دلخواه سوم' },
    { value: 'custom-4', label: 'دلخواه چهارم' },
    { value: 'custom-5', label: 'دلخواه پنجم' },
    { value: 'custom-6', label: 'دلخواه ششم' },
    { value: 'custom-7', label: 'دلخواه هفتم' },
    { value: 'custom-8', label: 'دلخواه هشتم' },
];
// «سربرگ ‹ نوار بالا» ‹ المان «منو» — نحوه‌ی نمایش (افکت باز شدن زیرمنو).
const TOPBAR_MENU_TYPE_OPTIONS = [
    { value: 'default', label: '~ پیش‌فرض ~' },
    { value: 'fade-left', label: 'محو شونده چپ' },
    { value: 'fade-right', label: 'محو شونده راست' },
    { value: 'fullscreen', label: 'تمام صفحه' },
    { value: 'dropdown', label: 'آبشاری' },
    { value: 'slide-left', label: 'منوی اسلایدی چپ' },
    { value: 'slide-right', label: 'منو اسلایدی راست' },
    { value: 'dots-left', label: 'نقطه های عمودی در چپ' },
    { value: 'dots-right', label: 'نقطه های عمودی در راست' },
];
// «سربرگ ‹ نوار بالا» ‹ المان «جستجو» — نحوه‌ی نمایش باکس جستجو.
const TOPBAR_SEARCH_TYPE_OPTIONS = [
    { value: 'dropdown', label: 'آبشاری' },
    { value: 'fullscreen', label: 'تمام صفحه' },
    { value: 'form-1', label: 'فرم اول' },
    { value: 'form-2', label: 'فرم دوم' },
];
// «سربرگ ‹ نوار بالا» ‹ المان «خط آزاد» — شکل ظاهری جداکننده.
const TOPBAR_DIVIDER_TYPE_OPTIONS = [
    { value: 'default', label: 'پیش‌فرض' },
    { value: 'full-height', label: 'ارتفاع کامل' },
    { value: 'slash', label: 'اسلش' },
    { value: 'horizontal', label: 'افقی' },
];
// «سربرگ ‹ عنوان و راهنمای مسیر (جداکننده)» (Capture259) — ۶۵ حالت،
// نسخه‌ی خیلی گسترده‌تر از همون ۱۶ شکل `SHAPE_DIVIDERS`ی ویجت «جدا
// کننده»ی آرت‌منتور (`modules/ArtMentor/Resources/js/pagebuilder.js`) —
// طبق تصریح کاربر، عمداً یک دیکشنری کاملاً مستقل و جدا، نه reuse/گسترش
// همون شیء قدیمی (چون این پروژه‌ی جداییه با دامنه‌ی خیلی بزرگ‌تر). هر
// مسیر با viewBox یکسان `0 0 1000 100` و به همون قرارداد ArtMentor
// (`M...Z`، همیشه ختم به `L1000,100 L0,100 Z`) رسم شده. کلید `disabled`
// (اولین آیتم) هیچ path ای نداره — با آیکون مخصوص «غیرفعال» (همون
// window+eye-slash که در «ثابت سمت چسبان»/«سربرگ چسبان» استفاده شده)
// به‌جای SVG رندر می‌شه.
// ⚠️ تفسیر گزارش‌شده: با توجه به وضوح تصویر مرجع، اکثر شکل‌ها با اطمینان
// قابل‌تشخیص بودن (موج/زیگزاگ/کوهستان/کمان/دندانه)؛ چندتایی از شکل‌های
// «تخت» (flat) که در عکس تقریباً یکسان به‌نظر می‌رسیدن، با تفاوت خیلی
// جزئی (ارتفاع/کمی انحنا) از هم متمایز شدن — این‌ها بهترین برآورد از
// روی تصویرن، نه رونوشت دقیق پیکسل‌به‌پیکسل؛ اگه هرکدوم با نسخه‌ی واقعی
// فرق داشت، گزارش بدید تا اصلاح بشه.
const TITLE_DIVIDER_SHAPES = {
    'small-bump': 'M0,55 Q450,40 500,50 Q550,60 1000,50 L1000,100 L0,100 Z',
    'sharp-bump': 'M0,55 Q470,30 500,45 Q530,60 1000,50 L1000,100 L0,100 Z',
    'diagonal-rise': 'M0,70 L1000,30 L1000,100 L0,100 Z',
    'wave-basin': 'M0,40 C250,80 750,80 1000,40 L1000,100 L0,100 Z',
    'gentle-wave-1': 'M0,45 C250,20 750,70 1000,45 L1000,100 L0,100 Z',
    'gentle-wave-2': 'M0,45 C250,70 750,20 1000,45 L1000,100 L0,100 Z',
    'flat-curve-1': 'M0,60 Q500,50 1000,60 L1000,100 L0,100 Z',
    'flat-1': 'M0,55 L1000,55 L1000,100 L0,100 Z',
    'diagonal-fall': 'M0,30 L1000,70 L1000,100 L0,100 Z',
    'flat-2': 'M0,58 L1000,58 L1000,100 L0,100 Z',
    'flat-curve-2': 'M0,50 Q500,45 1000,50 L1000,100 L0,100 Z',
    'zigzag-round': 'M0,60 Q50,40 100,60 Q150,40 200,60 Q250,40 300,60 Q350,40 400,60 Q450,40 500,60 Q550,40 600,60 Q650,40 700,60 Q750,40 800,60 Q850,40 900,60 Q950,40 1000,60 L1000,100 L0,100 Z',
    'zigzag-sharp': 'M0,60 L50,35 L100,60 L150,35 L200,60 L250,35 L300,60 L350,35 L400,60 L450,35 L500,60 L550,35 L600,60 L650,35 L700,60 L750,35 L800,60 L850,35 L900,60 L950,35 L1000,60 L1000,100 L0,100 Z',
    'zigzag-wide': 'M0,55 L100,30 L200,55 L300,30 L400,55 L500,30 L600,55 L700,30 L800,55 L900,30 L1000,55 L1000,100 L0,100 Z',
    'flat-3': 'M0,62 L1000,62 L1000,100 L0,100 Z',
    'arc-asymmetric': 'M0,40 Q300,80 500,55 Q700,30 1000,60 L1000,100 L0,100 Z',
    'fine-teeth': 'M0,55 L20,45 L40,55 L60,45 L80,55 L100,45 L120,55 L140,45 L160,55 L180,45 L200,55 L220,45 L240,55 L260,45 L280,55 L300,45 L320,55 L340,45 L360,55 L380,45 L400,55 L420,45 L440,55 L460,45 L480,55 L500,45 L520,55 L540,45 L560,55 L580,45 L600,55 L620,45 L640,55 L660,45 L680,55 L700,45 L720,55 L740,45 L760,55 L780,45 L800,55 L820,45 L840,55 L860,45 L880,55 L900,45 L920,55 L940,45 L960,55 L980,45 L1000,55 L1000,100 L0,100 Z',
    'flat-4': 'M0,50 L1000,50 L1000,100 L0,100 Z',
    'flat-curve-3': 'M0,58 Q500,52 1000,58 L1000,100 L0,100 Z',
    'tent-peak': 'M0,60 L480,15 L520,15 L1000,60 L1000,100 L0,100 Z',
    'double-peak': 'M0,55 L250,20 L500,55 L750,20 L1000,55 L1000,100 L0,100 Z',
    'rolling-hills': 'M0,50 Q125,30 250,50 Q375,70 500,50 Q625,30 750,50 Q875,70 1000,50 L1000,100 L0,100 Z',
    'jagged-small': 'M0,55 L100,40 L180,50 L260,35 L340,48 L420,32 L500,45 L580,30 L660,42 L740,28 L820,40 L900,30 L1000,42 L1000,100 L0,100 Z',
    'flat-step-1': 'M0,45 L0,50 L1000,50 L1000,100 L0,100 Z',
    'layered-hills': 'M0,55 Q250,35 500,55 Q750,75 1000,55 L1000,100 L0,100 Z',
    'mountain-range': 'M0,60 L100,20 L180,50 L280,10 L380,45 L480,25 L580,55 L680,15 L780,48 L880,28 L1000,50 L1000,100 L0,100 Z',
    'jagged-scallop': 'M0,55 Q50,35 100,55 Q150,35 200,55 Q250,35 300,55 Q350,20 400,55 Q450,35 500,55 Q550,35 600,55 Q650,20 700,55 Q750,35 800,55 Q850,35 900,55 Q950,35 1000,55 L1000,100 L0,100 Z',
    'noise-texture-1': 'M0,60 L30,50 L60,58 L90,45 L120,55 L150,42 L180,57 L210,48 L240,60 L270,44 L300,56 L330,50 L360,59 L390,46 L420,54 L450,58 L480,45 L510,56 L540,50 L570,60 L600,47 L630,55 L660,44 L690,58 L720,50 L750,56 L780,46 L810,60 L840,48 L870,55 L900,44 L930,58 L960,50 L1000,55 L1000,100 L0,100 Z',
    'wide-arc': 'M0,30 Q500,90 1000,30 L1000,100 L0,100 Z',
    'comb-spikes': 'M0,60 L20,20 L25,60 L45,20 L50,60 L70,20 L75,60 L95,20 L100,60 L120,20 L125,60 L145,20 L150,60 L170,20 L175,60 L195,20 L200,60 L220,20 L225,60 L245,20 L250,60 L270,20 L275,60 L295,20 L300,60 L320,20 L325,60 L345,20 L350,60 L370,20 L375,60 L395,20 L400,60 L420,20 L425,60 L445,20 L450,60 L470,20 L475,60 L495,20 L500,60 L520,20 L525,60 L545,20 L550,60 L570,20 L575,60 L595,20 L600,60 L620,20 L625,60 L645,20 L650,60 L670,20 L675,60 L695,20 L700,60 L720,20 L725,60 L745,20 L750,60 L770,20 L775,60 L795,20 L800,60 L820,20 L825,60 L845,20 L850,60 L870,20 L875,60 L895,20 L900,60 L920,20 L925,60 L945,20 L950,60 L970,20 L975,60 L995,20 L1000,60 L1000,100 L0,100 Z',
    'flat-step-2': 'M0,52 L1000,52 L1000,100 L0,100 Z',
    'three-peaks': 'M0,60 L150,20 L300,60 L500,15 L700,60 L850,25 L1000,55 L1000,100 L0,100 Z',
    'smooth-arc': 'M0,55 Q500,25 1000,55 L1000,100 L0,100 Z',
    'single-peak': 'M0,60 L400,60 L500,10 L600,60 L1000,60 L1000,100 L0,100 Z',
    'smooth-peak': 'M0,58 Q500,10 1000,58 L1000,100 L0,100 Z',
    'smooth-hill': 'M0,50 Q500,70 1000,50 L1000,100 L0,100 Z',
    'flat-layered': 'M0,52 Q500,58 1000,52 L1000,100 L0,100 Z',
    'skyline-texture': 'M0,60 L15,45 L30,55 L45,35 L60,50 L75,30 L90,52 L105,40 L120,58 L135,32 L150,48 L165,38 L180,55 L195,42 L210,60 L225,35 L240,50 L255,45 L270,58 L285,38 L300,52 L315,42 L330,60 L345,35 L360,48 L375,55 L390,40 L405,58 L420,35 L435,50 L450,45 L465,60 L480,38 L495,52 L510,42 L525,58 L540,35 L555,50 L570,45 L585,60 L600,38 L615,52 L630,42 L645,58 L660,35 L675,50 L690,45 L705,60 L720,38 L735,52 L750,42 L765,58 L780,35 L795,50 L810,45 L825,60 L840,38 L855,52 L870,42 L885,58 L900,35 L915,50 L930,45 L945,60 L960,38 L975,52 L1000,45 L1000,100 L0,100 Z',
    'flat-wave-1': 'M0,55 Q500,50 1000,55 L1000,100 L0,100 Z',
    'gentle-wave-3': 'M0,50 Q250,55 500,50 Q750,45 1000,50 L1000,100 L0,100 Z',
    'camel-1': 'M0,60 Q150,30 300,55 Q450,75 500,55 Q550,35 700,55 Q850,75 1000,55 L1000,100 L0,100 Z',
    'camel-2': 'M0,55 Q200,20 400,55 Q500,75 600,55 Q800,20 1000,55 L1000,100 L0,100 Z',
    'mountain-layered': 'M0,55 L150,35 L300,55 L450,25 L600,55 L750,35 L900,55 L1000,45 L1000,100 L0,100 Z',
    'flat-5': 'M0,58 L1000,58 L1000,100 L0,100 Z',
    'flat-wave-2': 'M0,55 Q500,60 1000,55 L1000,100 L0,100 Z',
    'noise-fine': 'M0,58 L25,50 L50,58 L75,50 L100,58 L125,50 L150,58 L175,50 L200,58 L225,50 L250,58 L275,50 L300,58 L325,50 L350,58 L375,50 L400,58 L425,50 L450,58 L475,50 L500,58 L525,50 L550,58 L575,50 L600,58 L625,50 L650,58 L675,50 L700,58 L725,50 L750,58 L775,50 L800,58 L825,50 L850,58 L875,50 L900,58 L925,50 L950,58 L975,50 L1000,58 L1000,100 L0,100 Z',
    'flat-6': 'M0,60 L1000,60 L1000,100 L0,100 Z',
    'diagonal-dip-left': 'M0,80 Q100,30 200,60 L1000,55 L1000,100 L0,100 Z',
    'torn-step': 'M0,55 L400,55 L420,40 L440,55 L1000,55 L1000,100 L0,100 Z',
    'flag-tear': 'M0,60 L150,60 L180,25 L210,55 L1000,55 L1000,100 L0,100 Z',
    'flat-7': 'M0,58 L1000,58 L1000,100 L0,100 Z',
    'flat-8': 'M0,55 L1000,55 L1000,100 L0,100 Z',
    'dashed-edge': 'M0,55 L40,55 L50,48 L90,48 L100,55 L140,55 L150,48 L190,48 L200,55 L240,55 L250,48 L290,48 L300,55 L340,55 L350,48 L390,48 L400,55 L440,55 L450,48 L490,48 L500,55 L540,55 L550,48 L590,48 L600,55 L640,55 L650,48 L690,48 L700,55 L740,55 L750,48 L790,48 L800,55 L840,55 L850,48 L890,48 L900,55 L940,55 L950,48 L990,48 L1000,55 L1000,100 L0,100 Z',
    'flat-9': 'M0,52 L1000,52 L1000,100 L0,100 Z',
    'diagonal-steep': 'M0,20 L1000,75 L1000,100 L0,100 Z',
    'flat-10': 'M0,55 L1000,55 L1000,100 L0,100 Z',
    'flat-11': 'M0,58 L1000,58 L1000,100 L0,100 Z',
    'jagged-fine': 'M0,60 L20,42 L40,60 L60,42 L80,60 L100,42 L120,60 L140,42 L160,60 L180,42 L200,60 L220,42 L240,60 L260,42 L280,60 L300,42 L320,60 L340,42 L360,60 L380,42 L400,60 L420,42 L440,60 L460,42 L480,60 L500,42 L520,60 L540,42 L560,60 L580,42 L600,60 L620,42 L640,60 L660,42 L680,60 L700,42 L720,60 L740,42 L760,60 L780,42 L800,60 L820,42 L840,60 L860,42 L880,60 L900,42 L920,60 L940,42 L960,60 L980,42 L1000,60 L1000,100 L0,100 Z',
    'diagonal-fall-2': 'M0,35 L1000,65 L1000,100 L0,100 Z',
    'flat-12': 'M0,56 L1000,56 L1000,100 L0,100 Z',
    'flat-tiny-wave': 'M0,58 Q500,52 1000,58 L1000,100 L0,100 Z',
    'flat-13': 'M0,54 L1000,54 L1000,100 L0,100 Z',
    'noise-texture-2': 'M0,58 L30,52 L60,58 L90,50 L120,56 L150,48 L180,57 L210,51 L240,58 L270,49 L300,56 L330,52 L360,58 L390,50 L420,55 L450,58 L480,49 L510,56 L540,52 L570,58 L600,50 L630,55 L660,49 L690,57 L720,52 L750,56 L780,50 L810,58 L840,51 L870,55 L900,49 L930,57 L960,52 L1000,55 L1000,100 L0,100 Z',
    'arc-dip': 'M0,45 Q500,80 1000,45 L1000,100 L0,100 Z',
    'flat-tiny-peak': 'M0,55 L470,55 L500,45 L530,55 L1000,55 L1000,100 L0,100 Z',
};
const TITLE_DIVIDER_NAMES = {
    disabled: 'غیرفعال',
    'small-bump': 'برجستگی کوچک', 'sharp-bump': 'برجستگی تیز', 'diagonal-rise': 'مورب صعودی',
    'wave-basin': 'حوضچه موج', 'gentle-wave-1': 'موج ملایم ۱', 'gentle-wave-2': 'موج ملایم ۲',
    'flat-curve-1': 'تخت با انحنای ملایم ۱', 'flat-1': 'تخت ۱', 'diagonal-fall': 'مورب نزولی',
    'flat-2': 'تخت ۲', 'flat-curve-2': 'تخت با انحنای ملایم ۲', 'zigzag-round': 'زیگزاگ گرد',
    'zigzag-sharp': 'زیگزاگ تیز', 'zigzag-wide': 'زیگزاگ پهن', 'flat-3': 'تخت ۳',
    'arc-asymmetric': 'کمانی نامتقارن', 'fine-teeth': 'دندانه‌ی ریز', 'flat-4': 'تخت ۴',
    'flat-curve-3': 'تخت با انحنای ملایم ۳', 'tent-peak': 'قله‌ی چادری', 'double-peak': 'دو قله',
    'rolling-hills': 'تپه‌های موجی', 'jagged-small': 'دندانه‌های ناهموار کوچک', 'flat-step-1': 'تخت با پله ۱',
    'layered-hills': 'تپه‌های لایه‌ای', 'mountain-range': 'رشته‌کوه', 'jagged-scallop': 'دندانه‌ی موجی',
    'noise-texture-1': 'بافت نامنظم ۱', 'wide-arc': 'کمان پهن', 'comb-spikes': 'شانه‌ای',
    'flat-step-2': 'تخت با پله ۲', 'three-peaks': 'سه قله', 'smooth-arc': 'کمان نرم',
    'single-peak': 'تک قله', 'smooth-peak': 'قله‌ی نرم', 'smooth-hill': 'تپه‌ی نرم',
    'flat-layered': 'تخت لایه‌ای', 'skyline-texture': 'افق شهری', 'flat-wave-1': 'تخت با موج ملایم ۱',
    'gentle-wave-3': 'موج ملایم ۳', 'camel-1': 'دو کوهانه ۱', 'camel-2': 'دو کوهانه ۲',
    'mountain-layered': 'کوهستان لایه‌ای', 'flat-5': 'تخت ۵', 'flat-wave-2': 'تخت با موج ملایم ۲',
    'noise-fine': 'بافت ریز', 'flat-6': 'تخت ۶', 'diagonal-dip-left': 'فرورفتگی مورب چپ',
    'torn-step': 'بریدگی کوچک', 'flag-tear': 'پرچمی', 'flat-7': 'تخت ۷', 'flat-8': 'تخت ۸',
    'dashed-edge': 'لبه‌ی بریده‌بریده', 'flat-9': 'تخت ۹', 'diagonal-steep': 'مورب تند',
    'flat-10': 'تخت ۱۰', 'flat-11': 'تخت ۱۱', 'jagged-fine': 'دندانه‌ی ریز تیز',
    'diagonal-fall-2': 'مورب نزولی ۲', 'flat-12': 'تخت ۱۲', 'flat-tiny-wave': 'تخت با موج جزئی',
    'flat-13': 'تخت ۱۳', 'noise-texture-2': 'بافت نامنظم ۲', 'arc-dip': 'کمان فرورفته',
    'flat-tiny-peak': 'تخت با قله‌ی جزئی',
};
// «سربرگ ‹ نوار بالا» ‹ المان «شبکه‌های اجتماعی» — نحوه‌ی نمایش آیکون‌ها.
const TOPBAR_SOCIAL_TYPE_OPTIONS = [
    { value: 'static', label: 'استاتیک' },
    { value: 'dropdown', label: 'آبشاری' },
    { value: 'popup', label: 'پاپ‌آپ' },
];
// «سربرگ ‹ نوار بالا» ‹ المان «فروشگاه (سبد خرید)» — موقعیت شمارش.
const TOPBAR_SHOP_CART_COUNT_POSITION_OPTIONS = [
    { value: 'default', label: 'پیش‌فرض' },
    { value: 'disabled', label: 'غیرفعال' },
    { value: 'top-right', label: 'راست بالا' },
    { value: 'middle-right', label: 'راست وسط' },
    { value: 'bottom-right', label: 'راست پائین' },
    { value: 'top-center', label: 'وسط بالا' },
    { value: 'bottom-center', label: 'وسط پائین' },
    { value: 'top-left', label: 'چپ بالا' },
    { value: 'middle-left', label: 'چپ وسط' },
    { value: 'bottom-left', label: 'چپ پائین' },
];
// «سربرگ ‹ نوار بالا» ‹ المان «نوار کناری بوم خاموش» — مکان.
const TOPBAR_OFFCANVAS_SIDEBAR_POSITION_OPTIONS = [
    { value: 'left', label: 'چپ' },
    { value: 'right', label: 'راست' },
];
const FONT_FAMILIES = [
    { value: '', label: 'پیش‌فرض' },
    { value: 'Roboto', label: 'Roboto' },
    { value: 'Open Sans', label: 'Open Sans' },
    { value: 'Lato', label: 'Lato' },
    { value: 'Montserrat', label: 'Montserrat' },
    { value: 'Poppins', label: 'Poppins' },
    { value: 'Inter', label: 'Inter' },
    { value: 'Playfair Display', label: 'Playfair Display' },
    // طبق پیشنهاد کاربر («فونت‌های آرت‌منتور رو اینجا هم بیاریم») —
    // فونت‌های آیکونیِ از قبل self-hosted در همین پروژه (همون‌هایی که
    // ArtMentor برای ویجت «آیکون» استفاده می‌کنه)، این‌بار به‌عنوان یک
    // انتخاب واقعی «خانواده فونت» هم در دسترسن (برای چاپ گلیف‌های آیکون
    // به‌صورت متن معمولی، وقتی کاراکتر Unicode/Private-Use درست تایپ بشه).
    { value: 'Font Awesome 6 Free', label: 'Font Awesome (آیکون)' },
    { value: 'Material Design Icons', label: 'Material Design Icons (آیکون)' },
    { value: 'tabler-icons', label: 'Tabler Icons (آیکون)' },
];

// ───────────────────────── صفحه‌ی customizer ─────────────────────────
document.addEventListener('DOMContentLoaded', function () {
    const iframe = document.getElementById('pbc-preview');
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
    const updateUrl = window.pbcUpdateUrl;
    const colorPicker = createColorPicker();

    function sendPreview(field, value) {
        if (!iframe.contentWindow) return;
        iframe.contentWindow.postMessage({ source: 'pb-customizer', field, value }, window.location.origin);
    }
    // «فروشگاه ‹ اطلاعیه فروشگاه» — نوار اعلان سراسری (پیش‌نمایش زنده)
    function sendShopNoticePreview() {
        sendPreview('shop_notice', { enabled: draft.shop_notice_enabled, text: draft.shop_notice_text });
    }
    // «فروشگاه ‹ تصاویر محصول» — برش تصاویر بندانگشتی (پیش‌نمایش زنده)
    function sendShopImagesPreview() {
        sendPreview('shop_images', {
            mode: draft.shop_images_crop_mode,
            w: draft.shop_images_crop_ratio_width,
            h: draft.shop_images_crop_ratio_height,
        });
    }
    // «سیاست حفظ حریم خصوصی صفحه»/«شرایط و ضوابط صفحه»: مقدار ذخیره‌شده
    // همیشه 'default' یا 'page:ID' است؛ چون سمت کلاینت فقط id/title صفحات
    // رو داریم (نه url نهایی)، یک نگاشت id→slug از همون دو لیست آماده‌ی
    // صفحات (header_pattern_pages/header_pattern_plain_pages) می‌سازیم تا
    // پیش‌نمایش زنده بتونه href واقعی رو بدون round-trip به سرور بسازه.
    const pbcPageSlugMap = {};
    [].concat(window.pbcHeaderPatternPages || [], window.pbcHeaderPatternPlainPages || []).forEach(p => {
        pbcPageSlugMap[p.id] = p.slug;
    });
    function pbcResolvePageUrl(ref) {
        const m = /^page:(\d+)$/.exec(ref || '');
        if (!m) return null;
        const slug = pbcPageSlugMap[m[1]];
        return slug ? '/' + slug : null;
    }
    // «فروشگاه ‹ تسویه‌حساب/سبد» — مراحل/تلفن/فیلدهای اجباری/قوانین/برچسب دکمه/محصولات مرتبط سبد (پیش‌نمایش زنده)
    function sendShopCheckoutPreview() {
        sendPreview('shop_checkout', {
            steps: draft.shop_archive_checkout_steps,
            phone: draft.shop_checkout_field_phone,
            company: draft.shop_checkout_field_company,
            address2: draft.shop_checkout_field_address2,
            highlight: draft.shop_checkout_highlight_required,
            termsText: draft.shop_checkout_terms_text,
            termsUrl: pbcResolvePageUrl(draft.shop_checkout_terms_page),
            privacyText: draft.shop_checkout_privacy_text,
            privacyUrl: pbcResolvePageUrl(draft.shop_checkout_privacy_page),
            trCheckout: draft.shop_archive_translate_checkout,
            cartRelated: draft.shop_archive_cart_related_products_enabled,
            orderNumber: draft.shop_archive_cart_order_number_enabled,
        });
    }
    // «فروشگاه ‹ تنظیمات برای هر نوشته» — چیدمان/تگ عنوان/ستون مشابه‌ها/نوار چسبان (پیش‌نمایش زنده)
    function sendShopSinglePreview() {
        sendPreview('shop_single', {
            layout: draft.shop_single_layout,
            titleTag: draft.shop_single_title_tag,
            relCols: draft.shop_single_related_items_columns,
            sticky: draft.shop_single_sticky_add_to_cart,
            sidebar: draft.shop_single_sidebar,
            countdownTitle: draft.shop_single_countdown_title,
            more: {
                disabledFeatures: draft.shop_single_disable_features || [],
                flexAdd: draft.shop_single_flexbox_add_to_cart,
                ajaxAdd: draft.shop_single_ajax_add_to_cart,
                genericHtml: draft.shop_single_generic_content_after_meta,
                trustTitle: draft.shop_single_trust_badges_title,
                trustImage: draft.shop_single_trust_badges_image,
                phoneBox: draft.shop_single_phone_help_box,
                recent: draft.shop_single_recently_viewed,
                liveVisitors: draft.shop_single_live_visitors,
                priced: draft.shop_single_priced_or_numeric,
            },
            tabs: {
                layout: draft.shop_single_product_tabs_layout,
                sticky: draft.shop_single_sticky_tabs,
                icons: draft.shop_single_tab_icon_toggle,
                brandOn: draft.shop_single_brand_tab,
                shipOn: draft.shop_single_shipping_returns_tab,
                shipTitle: draft.shop_single_shipping_returns_tab_title,
                shipContent: draft.shop_single_shipping_returns_content,
                sizeOn: draft.shop_single_size_guide_tab,
                sizeTitle: draft.shop_single_size_guide_tab_title,
                sizeContent: draft.shop_single_size_guide_content,
                sizeHtml: draft.shop_single_size_guide_html,
                faqOn: draft.shop_single_faq_tab,
                faqTitle: draft.shop_single_faq_tab_title,
                faqContent: draft.shop_single_faq_content,
                faqItems: draft.shop_single_faq_items,
            },
        });
    }
    // «فروشگاه ‹ تنظیمات بایگانی» — ستون‌ها/تعداد در صفحه/تگ عنوان (پیش‌نمایش زنده)
    function sendShopArchivePreview() {
        sendPreview('shop_archive', {
            columns: draft.shop_archive_columns,
            perPage: draft.shop_archive_products_per_page,
            titleTag: draft.shop_archive_title_tag,
            sidebar: draft.shop_archive_sidebar,
            titleType: draft.shop_archive_title_type,
            categoryBar: draft.shop_archive_category_bar,
            imageHover: draft.shop_archive_image_hover_effect,
            priced: draft.shop_single_priced_or_numeric,
            catalog: {
                shopView: draft.shop_catalog_shop_view,
                categoryView: draft.shop_catalog_category_view,
                defaultSort: draft.shop_catalog_default_sort,
            },
            more: {
                widgetToggle: draft.shop_archive_widget_toggle_behavior,
                gridToggle: draft.shop_archive_grid_display_change,
                freeShipOn: draft.shop_archive_free_shipping_bar_enabled,
                freeShipTitle: draft.shop_archive_translate_free_shipping,
                saleAnimOn: draft.shop_archive_sale_animation_enabled,
                saleAnimText: draft.shop_archive_sale_animation_text,
                descBelow: draft.shop_archive_description_below,
                accordionDropdown: draft.shop_archive_accordion_dropdown,
            },
            cardIcons: {
                wishlist: draft.shop_archive_wishlist_icon_enabled,
                compare: draft.shop_archive_compare_icon_enabled,
                quickview: draft.shop_archive_quickview_icon_enabled,
                centered: draft.shop_archive_hover_icons_centered,
                soldOutBadge: draft.shop_archive_sold_out_badge_enabled,
                hideSoldOutBuy: draft.shop_archive_hide_sold_out_purchase,
                addToCartTitle: draft.shop_archive_add_to_cart_title,
                trSoldOut: draft.shop_archive_translate_sold_out,
                trQuick: draft.shop_archive_translate_quickview,
            },
            cardOpts: {
                shortTitle: draft.shop_archive_short_title_enabled,
                shortDesc: draft.shop_archive_short_description_enabled,
                subtitle: draft.shop_archive_product_subtitle,
                mobileTwoCol: draft.shop_archive_mobile_two_col,
            },
            saleBadge: draft.shop_archive_sale_badge,
            newBadgeEnabled: draft.shop_archive_new_badge_enabled,
            newBadgeDays: draft.shop_archive_new_badge_days,
            titleImage: draft.shop_archive_title_image,
            titleShortcode: draft.shop_archive_title_shortcode,
            titlePage: draft.shop_archive_title_page,
        });
    }

    // سلکتور کاشی‌های نوارها (المان‌ها/طرح سطر/طرح منو/منوی کشویی موبایل) از سمت سرور: bs_bar_gse_selectors()
    Object.keys(GSE_TARGETS).forEach(k => {
        const sel = (window.pbcBarGseSelectors || {})[GSE_TARGETS[k].draftKey.replace(/_style$/, '') + '_style'];
        if (sel && GSE_TARGETS[k].selector === null) GSE_TARGETS[k].selector = sel;
    });
    /* ───────────── پاپ‌آپ عمومی استایل — state + منطق عمومی مسیر ───────────── */
    function gseParseInitial(raw) {
        try { return raw ? JSON.parse(raw) : {}; } catch (e) { return {}; }
    }
    // دیتای «کل سایت» ذخیره‌شده قبل از این رفع (تخت/بدون normal-hover) رو
    // به شکل جدید مهاجرت می‌ده — دقیقاً همون منطق bs_normalize_style_data()ی
    // سمت PHP، این‌بار سمت کلاینت؛ بدون این، مقادیر قدیمی توی پاپ‌آپ خالی
    // به نظر می‌رسیدن (چون gseDeepMerge کلیدهای تخت رو کنار normal/hover
    // می‌ذاشت، نه توش) و با اولین «انتشار» بدون تغییر واقعاً پاک می‌شدن.
    function gseNormalizeStyleData(raw) {
        if (!raw || typeof raw !== 'object') return raw;
        const out = { ...raw };
        GSE_STATEFUL_GROUPS.forEach(section => {
            const sec = out[section];
            if (!sec || typeof sec !== 'object') return;
            if ('normal' in sec || 'hover' in sec) return;
            out[section] = { normal: sec, hover: {} };
        });
        return out;
    }
    // نام متغیر سراسری اولیه‌ی هر هدف رو از روی `draftKey`ش می‌سازه
    // (`global_style` → `pbcInitialGlobalStyle`) — تا با اضافه‌شدن هدف
    // جدید به GSE_TARGETS، نیازی به تکرار دستی این نگاشت نباشه.
    function gseInitialWindowVar(draftKey) {
        const pascal = draftKey.split('_').map(w => w.charAt(0).toUpperCase() + w.slice(1)).join('');
        return window['pbcInitial' + pascal];
    }
    const gse = {
        open: false,
        breakpoint: 'desktop',
        state: 'normal', // عادی/هاور — فقط برای هدف‌هایی که hasHover دارن معنی داره
        idPopupExpanded: false, // «پاپ‌آپ ID» — فقط برای هدف‌های idPopup:true؛ true یعنی کاربر با آیکون چشم سوییچ کرده به پاپ‌آپ کامل GSE
        typoIcon: null,
        currentTarget: 'whole-site',
        dataByTarget: Object.fromEntries(Object.entries(GSE_TARGETS).map(([key, cfg]) => [
            key,
            gseDeepMerge(gseDefaultData(), gseNormalizeStyleData(gseParseInitial(gseInitialWindowVar(cfg.draftKey)))),
        ])),
    };
    // «حالت نمونه» — وقتی currentTarget به‌شکل «widget:{id}:{subKey}»
    // باشه، یعنی این پاپ‌آپ داره استایل یک بخش خاص (کانتینر/لوگو/محتوا/
    // دکمه/...) از یک نمونه‌ی واقعی ابزارک رو ویرایش می‌کنه، نه یک هدف
    // سراسری از GSE_TARGETS — هر ویجت می‌تونه چند subKey مستقل داشته
    // باشه (نه فقط یکی مثل کانتینر)، برای همین دیتا با کلید ترکیبی
    // `id:subKey` توی gseWidgetInstances نگه داشته می‌شه، نه dataByTarget.
    // بقیه‌ی کل مکانیزم GSE (gsePathParent/gseGet/gseSet/رندر پاپ‌آپ)
    // چون همه از همین getter عمومی می‌خونن، بدون تغییر اضافه برای این
    // حالت هم کار می‌کنه.
    const gseWidgetInstances = {};
    const WIDGET_GSE_SUBTARGETS = {
        container: { label: 'کانتینر', hasHover: true, hoverLabel: 'شناور' },
        logo: { label: 'لوگو', hasHover: false },
        content: { label: 'محتوا', hasHover: false },
        button: { label: 'دکمه', hasHover: true, hoverLabel: 'شناور' },
        icons: { label: 'آیکون‌ها', hasHover: true, hoverLabel: 'شناور' },
        innerIcons: { label: 'آیکون‌های داخلی', hasHover: true, hoverLabel: 'شناور' },
        socialTitle: { label: 'عنوان اجتماعی', hasHover: true, hoverLabel: 'شناور' },
        // «ساعات کاری» — هر ۷ تا طبق تصریح دقیق کاربر بدون تب شناور؛
        // «itemBox» عمداً subKey جداییه از دکمه‌ی «کانتینر»ی سراسری
        // (که رفتار متفاوتی داره: روی w.settings.containerStyle می‌شینه
        // و هاور داره) — با اینکه هر دو برچسب فارسی «کانتینر» رو دارن،
        // این یکی روی ردیفِ هر آیتم اثر می‌ذاره، نه روی کل ویجت.
        itemBox: { label: 'کانتینر', hasHover: false },
        line: { label: 'خط', hasHover: false },
        left: { label: 'چپ', hasHover: false },
        right: { label: 'راست', hasHover: false },
        badge: { label: 'نشان', hasHover: false },
        subtitle: { label: 'زیرنویس', hasHover: false },
        icon: { label: 'آیکون', hasHover: false },
        // «شبکه‌های اجتماعی» — «آیکون‌ها»/«آیکون‌های داخلی» عمداً همون
        // subKey‌های «درباره ما» رو reuse می‌کنن (چون کلیدِ ذخیره‌سازی
        // واقعی همیشه با id ویجت ترکیب می‌شه — `id:subKey` — پس هیچ
        // تداخل دیتایی بین دو نوع ویجت مختلف نیست، فقط لیبل/رفتار
        // مشترکه)؛ «کانتینر»ِ این ویجت (روی لیست آیکون‌ها اثر می‌ذاره،
        // نه کل جعبه‌ی بیرونی) و «عنوان درون خط» (لیبل متفاوت از
        // «عنوان اجتماعی»ی about، با اینکه مفهوماً مشابهه) subKey تازه
        // می‌گیرن.
        innerContainer: { label: 'کانتینر', hasHover: false },
        inlineTitle: { label: 'عنوان درون خط', hasHover: true, hoverLabel: 'شناور' },
        // «لیست شیک» — «کانتینر» (هر ردیف) و «آیکون‌ها» عیناً subKeyهای
        // itemBox/iconsِ بالا رو reuse می‌کنن (بدون تداخل، چون کلید
        // ذخیره‌سازی همیشه با id ویجت ترکیب می‌شه)؛ «عنوان»/«زیرنویس»
        // اینجا (بر خلاف itemBox/subtitleِ «ساعات کاری») باید تب شناور
        // داشته باشن، پس subKey جدا و مستقل می‌گیرن.
        itemTitle: { label: 'عنوان', hasHover: true, hoverLabel: 'شناور' },
        itemSubtitle: { label: 'زیرنویس', hasHover: true, hoverLabel: 'شناور' },
        // «منوی دلخواه» — «آیکون‌ها» طبق تصریح کاربر بدون تب شناور
        // (نه subKey مشترک `icons`ی بالا که hasHover:true داره)؛
        // «لینک‌ها» با تب شناور، subKey مستقل (نه همون هدف سراسریِ
        // `links`ی GSE_TARGETS که سطح کل سایته، نه یک نمونه‌ی ویجت).
        menuIcons: { label: 'آیکون‌ها', hasHover: false },
        menuLinks: { label: 'لینک‌ها', hasHover: true, hoverLabel: 'شناور' },
        // «ورود - ثبت‌نام» — طبق تصریح دقیق کاربر: «کانتینر»/«ورودی متن»
        // بدون تب شناور، «دکمه‌ها»/«لینک‌ها» با تب شناور. «کانتینر» اینجا
        // عمداً subKey جدا و مستقلیه (نه هدف سراسریِ همیشگیِ انتهای هر
        // ویجت که hasHover:true داره) — دقیقاً همون قرارداد «دو کانتینر
        // هم‌نام، دو subKey متفاوت»ی «ساعات کاری».
        authContainer: { label: 'کانتینر', hasHover: false },
        authInputs: { label: 'ورودی متن', hasHover: false },
        authButtons: { label: 'دکمه‌ها', hasHover: true, hoverLabel: 'شناور' },
        authLinks: { label: 'لینک‌ها', hasHover: true, hoverLabel: 'شناور' },
        // «پست‌ها و چرخ‌و‌فلک» — هر ۷ تا طبق تصریح دقیق کاربر با تب
        // شناور. «pc» = پیشوند «post carousel»، برای جلوگیری از تداخل
        // نام با subKeyهای مشابه («عنوان»/«محتوا»/«آیکون‌ها») ویجت‌های
        // دیگه‌ی این خانواده که برخی‌شون بدون هاورن.
        pcOverlay: { label: 'روکش', hasHover: true, hoverLabel: 'شناور' },
        pcIcons: { label: 'آیکون‌ها', hasHover: true, hoverLabel: 'شناور' },
        pcContent: { label: 'محتوا', hasHover: true, hoverLabel: 'شناور' },
        pcTitle: { label: 'عنوان', hasHover: true, hoverLabel: 'شناور' },
        pcDot: { label: 'نقطه چرخ و فلک', hasHover: true, hoverLabel: 'شناور' },
        pcPrevIcon: { label: 'آیکون قبلی چرخ و فلک', hasHover: true, hoverLabel: 'شناور' },
        pcNextIcon: { label: 'آیکون بعدی چرخ و فلک', hasHover: true, hoverLabel: 'شناور' },
        // «گالری» — طبق تصریح دقیق کاربر: «تصاویر» با تب شناور، «روکش»/
        // «آیکون» بدون تب شناور.
        galleryImages: { label: 'تصاویر', hasHover: true, hoverLabel: 'شناور' },
        galleryOverlay: { label: 'روکش', hasHover: false },
        galleryIcon: { label: 'آیکون', hasHover: false },
    };
    function widgetsGseTargetKey(id, subKey) { return 'widget:' + id + ':' + subKey; }
    function widgetsGseParseTarget(currentTarget) {
        const parts = currentTarget.split(':');
        return { id: parts[1], subKey: parts[2] };
    }
    Object.defineProperty(gse, 'data', { get() {
        if (gse.currentTarget.indexOf('widget:') !== 0) return gse.dataByTarget[gse.currentTarget];
        const { id, subKey } = widgetsGseParseTarget(gse.currentTarget);
        return gseWidgetInstances[id + ':' + subKey];
    } });
    Object.defineProperty(gse, 'target', { get() {
        if (gse.currentTarget.indexOf('widget:') !== 0) return GSE_TARGETS[gse.currentTarget];
        const { subKey } = widgetsGseParseTarget(gse.currentTarget);
        const cfg = WIDGET_GSE_SUBTARGETS[subKey] || { label: subKey, hasHover: false };
        return { hasDisplay: false, selector: null, draftKey: null, idPopup: false, ...cfg };
    } });

    // دسترسی/نویسش generic روی یک dot-path — هم ریسپانسیو (پسوند خواهر
    // _tablet/_mobile، کانوانسیون getResponsiveField خودِ ArtMentor) هم
    // state-aware (عادی/هاور، به‌شکل تودرتوی normal/hover زیرِ هر گروه،
    // چون خودِ newPartStyleDefault هم دقیقاً همین تودرتو رو داره).
    function gsePathParent(path) {
        let parts = path.split('.');
        if (GSE_STATEFUL_GROUPS.includes(parts[0])) {
            parts = [parts[0], gse.state, ...parts.slice(1)];
        }
        const field = parts.pop();
        let obj = gse.data;
        for (const p of parts) { if (obj == null) return { obj: null, field }; obj = obj[p]; }
        return { obj, field };
    }
    function gseGet(path) {
        const { obj, field } = gsePathParent(path);
        if (obj == null) return undefined;
        if (gse.breakpoint === 'desktop') return obj[field];
        const bpKey = field + '_' + gse.breakpoint;
        return (obj[bpKey] !== undefined && obj[bpKey] !== null) ? obj[bpKey] : obj[field];
    }
    // پیش‌نمایش زنده‌ی GSE — چون هر تغییر هر فیلدی (رنگ/عدد/اسلایدر/
    // دراپ‌داون/چک‌باکس) از همین یک تابع مرکزی رد می‌شه، این تنها جای
    // لازم برای وصل‌کردن هر ۱۲ هدفِ دارای سلکتور واقعی (کل سایت/دکمه‌ها/
    // تصاویر/متن راهنماها/متن ورودی/عنوان‌ها/لینک‌ها/منوها/H1..H6/
    // پاراگراف‌ها/لوگو/لوگوی جایگزین) به پیش‌نمایش زنده‌ست — بدون نیاز
    // به سیم‌کشی جدا برای هر UI control. اهداف بدون سلکتور (نوار کناری،
    // ابزارک‌ها، ...) رد می‌شن چون چیزی روی سایت واقعی برای هدف گرفتن
    // ندارن، پس پیام فرستادن بی‌فایده‌ست.
    let gseLivePreviewTimer = null;
    function gseSet(path, value) {
        const { obj, field } = gsePathParent(path);
        if (obj == null) return;
        if (gse.breakpoint === 'desktop') obj[field] = value;
        else obj[field + '_' + gse.breakpoint] = value;
        // «حالت نمونه» (کانتینر یک ویجت واقعی): سلکتور از data-widget-id
        // خودِ همون نمونه محاسبه می‌شه (نه یک Setting سراسری)؛ علاوه بر
        // پیش‌نمایش زنده، این ویجت رو هم dirty علامت می‌زنه (دکمه‌ی
        // «اجرا» ظاهر بشه) — چون ذخیره‌ی واقعی این تغییر با «انتشار»ِ
        // کل پنل انجام نمی‌شه، با ذخیره‌ی مستقل خودِ ویجت (اجرا/انجام‌شد).
        if (gse.currentTarget.indexOf('widget:') === 0) {
            const { id: widgetId, subKey } = widgetsGseParseTarget(gse.currentTarget);
            clearTimeout(gseLivePreviewTimer);
            gseLivePreviewTimer = setTimeout(() => sendPreview('gse_style', { key: 'widget-' + widgetId + '-' + subKey, data: gse.data }), 120);
            if (typeof widgetsMarkDirty === 'function') widgetsMarkDirty(widgetId);
            return;
        }
        const target = GSE_TARGETS[gse.currentTarget];
        if (target && target.selector !== null) {
            clearTimeout(gseLivePreviewTimer);
            const key = target.draftKey;
            const data = gse.dataByTarget[gse.currentTarget];
            gseLivePreviewTimer = setTimeout(() => sendPreview('gse_style', { key, data }), 120);
        }
    }

    const draft = {
        primary_color: document.getElementById('pbcPrimaryHex').value,
        secondary_color: document.getElementById('pbcSecondaryHex').value,
        dark_mode: document.getElementById('pbcDarkMode').checked,
        custom_css: window.pbcInitialCustomCss || '',
        // همون آبجکت‌های زنده‌ی gse.dataByTarget — چون رفرنسن، هر تغییری
        // که تو پاپ‌آپ (هر هدفی) اعمال بشه خودکار توی payload انتشار هم
        // منعکس می‌شه، بدون نیاز به sync دستی جدا. با یک حلقه روی همون
        // GSE_TARGETS ساخته می‌شه تا اضافه‌شدن هدف جدید نیازی به تکرار
        // دستی این لیست نداشته باشه.
        ...Object.fromEntries(Object.entries(GSE_TARGETS).map(([key, cfg]) => [cfg.draftKey, gse.dataByTarget[key]])),
        layout_mode: window.pbcInitialLayoutMode || 'full-width',
        sidebar_layout: window.pbcInitialSidebarLayout || 'none',
        ...headerStickySideDraft(), // «سربرگ ‹ ثابت (سمت چسبان)» — sections/header-sticky-side.js
        site_width: window.pbcInitialSiteWidth || 1140,
        mobile_width: window.pbcInitialMobileWidth || 767,
        tablet_width: window.pbcInitialTabletWidth || 1024,
        disable_responsive: !!window.pbcInitialDisableResponsive,
        sticky_sidebar: !!window.pbcInitialStickySidebar,
        page_loading_enabled: !!window.pbcInitialPageLoadingEnabled,
        page_loading_effect: window.pbcInitialPageLoadingEffect || 'fade',
        page_loading_type: window.pbcInitialPageLoadingType || 'image',
        page_loading_image: window.pbcInitialPageLoadingImage || '',
        page_404_description: window.pbcInitialPage404Description || '',
        page_404_button_text: window.pbcInitialPage404ButtonText || '',
        share_post_types: Array.from(document.querySelectorAll('[data-share-post-type]:checked')).map(el => el.dataset.sharePostType),
        share_icons_enabled: Array.from(document.querySelectorAll('[data-share-icon]:checked')).map(el => el.dataset.shareIcon),
        share_title: window.pbcInitialShareTitle || '',
        share_color_mode: window.pbcInitialShareColorMode || 'primary-bg',
        share_inline_title_enabled: !!window.pbcInitialShareInlineTitleEnabled,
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
        magic_mouse_type: window.pbcInitialMagicMouseType || 'disabled',
        mm1_hide_default_cursor: document.getElementById('pbcMm1HideDefaultCursor').checked,
        mm1_inverse_color: document.getElementById('pbcMm1InverseColor').checked,
        mm1_elements: Array.from(document.querySelectorAll('[data-mm1-element]:checked')).map(el => el.dataset.mm1Element),
        mm1_inner_ring_color: window.pbcInitialMm1InnerRingColor || '',
        mm1_outer_circle_color: window.pbcInitialMm1OuterCircleColor || '',
        mm1_hover_color: window.pbcInitialMm1HoverColor || '',
        mm1_outer_circle_enabled: document.getElementById('pbcMm1OuterCircleEnabled').checked,
        mm1_inner_ring_enabled: document.getElementById('pbcMm1InnerRingEnabled').checked,
        mm1_hover_enabled: document.getElementById('pbcMm1HoverEnabled').checked,
        ...Object.assign({}, ...[2, 3, 4, 5, 6, 7].map(n => ({
            ['mm' + n + '_hide_default_cursor']: document.getElementById('pbcMm' + n + 'HideDefaultCursor').checked,
            ['mm' + n + '_color_1']: window['pbcInitialMm' + n + 'Color1'] || '',
            ['mm' + n + '_color_2']: window['pbcInitialMm' + n + 'Color2'] || '',
        }))),
        cookie_notice_position: document.getElementById('pbcCookieNoticePosition').value,
        custom_codes_css: window.pbcInitialCustomCodesCss || '',
        custom_codes_js: window.pbcInitialCustomCodesJs || '',
        custom_codes_before_head: window.pbcInitialCustomCodesBeforeHead || '',
        custom_codes_before_body: window.pbcInitialCustomCodesBeforeBody || '',
        seo_page_title_tag: document.getElementById('pbcSeoPageTitleTag').value,
        seo_widgets_title_tag: document.getElementById('pbcSeoWidgetsTitleTag').value,
        seo_footer_widgets_title_tag: document.getElementById('pbcSeoFooterWidgetsTitleTag').value,
        seo_meta_tags_enabled: document.getElementById('pbcSeoMetaTagsEnabled').checked,
        seo_short_description: document.getElementById('pbcSeoShortDescription').value,
        seo_keywords: document.getElementById('pbcSeoKeywords').value,
        ...Object.fromEntries(Array.from(document.querySelectorAll('[data-speed-delay-toggle]')).map(el => ['speed_delay_' + el.dataset.speedDelayToggle, el.checked])),
        speed_cache_widgets_enabled: document.getElementById('pbcSpeedCacheWidgetsEnabled').checked,
        typo_custom_font_name: document.getElementById('pbcTypoFontName').value,
        typo_custom_font_otf: document.getElementById('pbcTypoFontOtfUrl').value,
        typo_custom_font_ttf: document.getElementById('pbcTypoFontTtfUrl').value,
        typo_custom_font_woff: document.getElementById('pbcTypoFontWoffUrl').value,
        typo_custom_font_woff2: document.getElementById('pbcTypoFontWoff2Url').value,
        typo_custom_font_svg: document.getElementById('pbcTypoFontSvgUrl').value,
        typo_wp_editor_font_family: document.getElementById('pbcTypoWpFontFamily').value,
        typo_disable_google_fonts: document.getElementById('pbcTypoDisableGoogleFonts').checked,
        ...headerLogoDraft(), // «سربرگ ‹ لوگو» — sections/header-logo.js
        ...headerPatternDraft(), // «سربرگ ‹ سربرگ (الگوی دلخواه)» — sections/header-pattern.js
        ...footerPatternDraft(), // «پاورقی ‹ پاورقی (الگوی دلخواه)» — sections/footer-pattern.js
        ...headerPatternStickyDraft(), // «سربرگ ‹ سربرگ (الگوی دلخواه)» ‹ سربرگ چسبان — sections/header-pattern.js
        ...headerStickyDraft(), // «سربرگ ‹ سربرگ (چسبان)» — sections/header-sticky.js
        ...headerMobileDraft(), // «سربرگ ‹ سربرگ (موبایل)» — sections/header-mobile.js
        ...headerExtraDraft(), // «سربرگ ‹ سربرگ (تنظیمات بیشتر)» — sections/header-extra.js
        ...headerMobileNavDraft(), // «سربرگ ‹ ثابت (ناوبری موبایل)» — sections/header-mobile-nav.js
        ...headerTitleBreadcrumbDraft(), // «سربرگ ‹ عنوان و راهنمای مسیر» — sections/header-title-breadcrumb.js
        ...headerTitleDividerDraft(), // «سربرگ ‹ عنوان و راهنمای مسیر (جداکننده)» — sections/header-title-breadcrumb-divider.js
        ...footerDividerDraft(), // «پاورقی ‹ پاورقی (جداکننده)» — sections/footer-divider.js
        ...footerWidgetsDraft(), // «پاورقی ‹ ابزارک‌ها» — sections/footer-widgets.js
        ...footerExtraDraft(), // «پاورقی ‹ پاورقی (تنظیمات بیشتر)» — sections/footer-extra.js
        ...blogArchiveSettingsDraft(), // «وبلاگ ‹ تنظیمات بایگانی» — sections/blog-archive-settings.js
        ...blogSingleSettingsDraft(), // «وبلاگ ‹ تنظیمات برای هر نوشته» — sections/blog-single-settings.js
        ...blogSearchDraft(), // «وبلاگ ‹ صفحه جستجو» — sections/blog-search.js
        ...projectArchiveSettingsDraft(), // «پروژه‌ها ‹ تنظیمات بایگانی» — sections/project-archive-settings.js
        ...projectSingleSettingsDraft(), // «پروژه‌ها ‹ تنظیمات برای هر نوشته» — sections/project-single-settings.js
        ...projectSingleStylingDraft(), // «پروژه‌ها ‹ طرح‌ها برای هر نوشته» — sections/project-single-styling.js
        shop_archive_title_type: window.pbcInitialShopTitleType || 'default',
        shop_archive_sidebar: window.pbcInitialShopSidebar || 'default',
        shop_archive_title_image: document.getElementById('pbcShopTitleImageUrl').value,
        shop_archive_title_shortcode: document.getElementById('pbcShopTitleShortcode').value,
        shop_archive_title_page: document.getElementById('pbcShopTitlePage').value,
        shop_archive_columns: window.pbcInitialShopColumns || '3',
        shop_archive_products_per_page: +document.getElementById('pbcShopProductsPerPageNum').value,
        shop_archive_title_tag: document.getElementById('pbcShopTitleTag').value,
        shop_archive_category_bar: document.getElementById('pbcShopCategoryBar').value,
        shop_archive_image_hover_effect: document.getElementById('pbcShopImageHoverEffect').value,
        shop_archive_widget_toggle_behavior: document.getElementById('pbcShopWidgetToggleBehavior').value,
        shop_archive_mobile_two_col: document.getElementById('pbcShopMobileTwoCol').classList.contains('is-active'),
        shop_archive_description_below: document.getElementById('pbcShopDescriptionBelow').classList.contains('is-active'),
        shop_archive_accordion_dropdown: document.getElementById('pbcShopAccordionDropdown').classList.contains('is-active'),
        shop_archive_grid_display_change: document.getElementById('pbcShopGridDisplayChange').classList.contains('is-active'),
        shop_archive_new_badge_enabled: document.getElementById('pbcShopNewBadgeEnabled').classList.contains('is-active'),
        shop_archive_new_badge_days: +document.getElementById('pbcShopNewBadgeDaysNum').value,
        shop_archive_short_title_enabled: document.getElementById('pbcShopShortTitleEnabled').classList.contains('is-active'),
        shop_archive_short_description_enabled: document.getElementById('pbcShopShortDescriptionEnabled').classList.contains('is-active'),
        shop_archive_cart_notice_enabled: document.getElementById('pbcShopCartNoticeEnabled').classList.contains('is-active'),
        shop_archive_product_subtitle: document.getElementById('pbcShopProductSubtitle').value,
        shop_archive_add_to_cart_title: document.getElementById('pbcShopAddToCartTitle').value,
        shop_archive_wishlist_icon_enabled: document.getElementById('pbcShopWishlistIconEnabled').classList.contains('is-active'),
        shop_archive_hover_icons_centered: document.getElementById('pbcShopHoverIconsCentered').classList.contains('is-active'),
        shop_archive_compare_icon_enabled: document.getElementById('pbcShopCompareIconEnabled').classList.contains('is-active'),
        shop_archive_quickview_icon_enabled: document.getElementById('pbcShopQuickviewIconEnabled').classList.contains('is-active'),
        shop_archive_sale_animation_enabled: document.getElementById('pbcShopSaleAnimationEnabled').classList.contains('is-active'),
        shop_archive_sale_animation_text: document.getElementById('pbcShopSaleAnimationText').value,
        shop_archive_sale_badge: document.getElementById('pbcShopSaleBadge').value,
        shop_archive_sold_out_badge_enabled: document.getElementById('pbcShopSoldOutBadgeEnabled').classList.contains('is-active'),
        shop_archive_hide_sold_out_purchase: document.getElementById('pbcShopHideSoldOutPurchase').classList.contains('is-active'),
        shop_archive_cart_order_number_enabled: document.getElementById('pbcShopCartOrderNumberEnabled').classList.contains('is-active'),
        shop_archive_cart_related_products_enabled: document.getElementById('pbcShopCartRelatedProductsEnabled').classList.contains('is-active'),
        shop_archive_free_shipping_bar_enabled: document.getElementById('pbcShopFreeShippingBarEnabled').classList.contains('is-active'),
        shop_archive_checkout_steps: document.getElementById('pbcShopCheckoutSteps').value,
        shop_archive_translate_sold_out: document.getElementById('pbcShopTranslateSoldOut').value,
        shop_archive_translate_quickview: document.getElementById('pbcShopTranslateQuickview').value,
        shop_archive_translate_free_shipping: document.getElementById('pbcShopTranslateFreeShipping').value,
        shop_archive_translate_checkout: document.getElementById('pbcShopTranslateCheckout').value,
        shop_single_sidebar: window.pbcInitialShopSingleSidebar || 'none',
        shop_single_faq_items: JSON.parse(JSON.stringify(window.pbcInitialShopSingleFaqItems || [])),
        shop_single_layout: document.getElementById('pbcShopSingleLayout').value,
        shop_single_title_tag: document.getElementById('pbcShopSingleTitleTag').value,
        shop_single_live_visitors: document.getElementById('pbcShopSingleLiveVisitors').value,
        shop_single_countdown_title: document.getElementById('pbcShopSingleCountdownTitle').value,
        shop_single_disable_features: Array.from(document.querySelectorAll('[data-shop-single-disable-feature]:checked')).map(el => el.dataset.shopSingleDisableFeature),
        shop_single_priced_or_numeric: document.getElementById('pbcShopSinglePricedOrNumeric').classList.contains('is-active'),
        shop_single_flexbox_add_to_cart: document.getElementById('pbcShopSingleFlexboxAddToCart').classList.contains('is-active'),
        shop_single_ajax_add_to_cart: document.getElementById('pbcShopSingleAjaxAddToCart').classList.contains('is-active'),
        shop_single_sticky_add_to_cart: document.getElementById('pbcShopSingleStickyAddToCart').classList.contains('is-active'),
        shop_single_generic_content_after_meta: document.getElementById('pbcShopSingleGenericContentAfterMeta').value,
        shop_single_trust_badges_title: document.getElementById('pbcShopSingleTrustBadgesTitle').value,
        shop_single_trust_badges_image: document.getElementById('pbcShopSingleTrustBadgesImageUrl').value,
        shop_single_phone_help_box: document.getElementById('pbcShopSinglePhoneHelpBox').classList.contains('is-active'),
        shop_single_product_tabs_layout: document.getElementById('pbcShopSingleProductTabsLayout').value,
        shop_single_sticky_tabs: document.getElementById('pbcShopSingleStickyTabs').classList.contains('is-active'),
        shop_single_tab_icon_toggle: document.getElementById('pbcShopSingleTabIconToggle').classList.contains('is-active'),
        shop_single_brand_tab: document.getElementById('pbcShopSingleBrandTab').classList.contains('is-active'),
        shop_single_size_guide_tab: document.getElementById('pbcShopSingleSizeGuideTab').classList.contains('is-active'),
        shop_single_size_guide_tab_title: document.getElementById('pbcShopSingleSizeGuideTabTitle').value,
        shop_single_size_guide_content: document.getElementById('pbcShopSingleSizeGuideContent').value,
        shop_single_size_guide_html: document.getElementById('pbcShopSingleSizeGuideHtml').value,
        shop_single_faq_tab: document.getElementById('pbcShopSingleFaqTab').classList.contains('is-active'),
        shop_single_faq_tab_title: document.getElementById('pbcShopSingleFaqTabTitle').value,
        shop_single_faq_content: document.getElementById('pbcShopSingleFaqContent').value,
        shop_single_shipping_returns_tab: document.getElementById('pbcShopSingleShippingReturnsTab').classList.contains('is-active'),
        shop_single_shipping_returns_tab_title: document.getElementById('pbcShopSingleShippingReturnsTabTitle').value,
        shop_single_shipping_returns_content: document.getElementById('pbcShopSingleShippingReturnsContent').value,
        shop_single_related_items_columns: window.pbcInitialShopSingleRelatedItemsColumns || 'col-4',
        shop_single_recently_viewed: document.getElementById('pbcShopSingleRecentlyViewed').classList.contains('is-active'),
        shop_notice_enabled: document.getElementById('pbcShopNoticeEnabled').classList.contains('is-active'),
        shop_notice_text: document.getElementById('pbcShopNoticeText').value,
        shop_catalog_shop_view: window.pbcInitialShopCatalogShopView || 'products',
        shop_catalog_category_view: window.pbcInitialShopCatalogCategoryView || 'products',
        shop_catalog_default_sort: window.pbcInitialShopCatalogDefaultSort || 'default',
        shop_images_crop_mode: (document.querySelector('input[name="pbcShopImagesCropRadio"]:checked') || {}).value || '',
        shop_images_crop_ratio_width: Number(document.getElementById('pbcShopImagesCropWidth').value) || 3,
        shop_images_crop_ratio_height: Number(document.getElementById('pbcShopImagesCropHeight').value) || 4,
        shop_checkout_field_company: window.pbcInitialShopCheckoutCompany || 'optional',
        shop_checkout_field_address2: window.pbcInitialShopCheckoutAddress2 || 'optional',
        shop_checkout_field_phone: window.pbcInitialShopCheckoutPhone || 'required',
        shop_checkout_highlight_required: document.getElementById('pbcShopCheckoutHighlightRequired').checked,
        shop_checkout_privacy_page: window.pbcInitialShopCheckoutPrivacyPage || 'default',
        shop_checkout_terms_page: window.pbcInitialShopCheckoutTermsPage || 'default',
        shop_checkout_privacy_text: document.getElementById('pbcShopCheckoutPrivacyText').value,
        shop_checkout_terms_text: document.getElementById('pbcShopCheckoutTermsText').value,
        site_identity_title: document.getElementById('pbcSiteIdentityTitle').value,
        site_identity_tagline: document.getElementById('pbcSiteIdentityTagline').value,
        site_identity_icon: document.getElementById('pbcSiteIdentityIconUrl').value,
        ...headerSocialDraft(), // «سربرگ ‹ شبکه‌های اجتماعی» — sections/header-social.js
        home_display: document.querySelector('input[name="pbcHomeDisplayRadio"]:checked')?.value || 'static-page',
        home_front_page: document.getElementById('pbcHomeFrontPageSelect').value,
        home_posts_page: document.getElementById('pbcHomePostsPageSelect').value,
    };

    /* ───────────── ناوبری چندسطحی پنل ───────────── */
    const pages = document.querySelectorAll('.pbc-page');
    // ⚠️ درخواست صریح کاربر: وقتی «سربرگ (موبایل)» در حال ویرایشه، عرض
    // ناحیه‌ی پیش‌نمایش باید خودکار به اندازه‌ی موبایل کوچیک بشه — دقیقاً
    // با شبیه‌سازی یک کلیک واقعی روی دکمه‌ی «موبایل»ی سوییچر دستگاه
    // موجود (تا از همون منطق/کلاس‌های تأییدشده reuse بشه، نه یک مکانیزم
    // موازی جدید). با خروج از این صفحه، به «دسکتاپ» برمی‌گرده.
    let mobilePageDeviceOverride = false;
    function showPage(name) {
        pages.forEach(p => p.classList.toggle('is-active', p.dataset.page === name));
        document.querySelector('.pbc-body').scrollTop = 0;
        if (name === 'extra-css') initCodeMirrorIfNeeded();
        // «وبلاگ»/«پروژه‌ها»: باز شدن صفحه‌ی تنظیمات، آیفریم را به صفحه‌ی واقعی مربوطه می‌برد (اگر از قبل آنجا نیست)
        const pvMap = { 'blog-archive-settings': window.pbcPvBlog, 'blog-archive-styling': window.pbcPvBlog, 'blog-single-settings': window.pbcPvBlogPost, 'blog-single-styling': window.pbcPvBlogPost, 'blog-search': window.pbcPvSearch, 'project-archive-settings': window.pbcPvProjects, 'project-archive-styling': window.pbcPvProjects, 'project-single-settings': window.pbcPvProject, 'project-single-styling': window.pbcPvProject };
        if (pvMap[name]) {
            try {
                const cur = iframe.contentWindow.location.pathname + iframe.contentWindow.location.search;
                const want = pvMap[name];
                const path = cur.split('?')[0];
                const projBase = (window.pbcPvProjects || '/projects');
                let same;
                if (name.startsWith('project-single')) same = path.startsWith(projBase + '/');
                else if (name.startsWith('blog-single')) same = path !== '/' && path !== '/blog' && path !== projBase && !path.startsWith(projBase + '/') && path !== '/search' && path.split('/').length === 2;
                else same = path === want.split('?')[0];
                if (!same) iframe.src = want;
            } catch (e) { iframe.src = pvMap[name]; }
        }
        if (name === 'header-mobile') {
            if (!mobilePageDeviceOverride) {
                mobilePageDeviceOverride = true;
                const mobileBtn = document.querySelector('.pbc-device-btn[data-device="mobile"]');
                if (mobileBtn && !mobileBtn.classList.contains('is-active')) mobileBtn.click();
            }
        } else if (mobilePageDeviceOverride) {
            mobilePageDeviceOverride = false;
            const desktopBtn = document.querySelector('.pbc-device-btn[data-device="desktop"]');
            if (desktopBtn) desktopBtn.click();
        }
        // ⚠️ «فروشگاه ‹ تسویه حساب»: طبق تصریح صریح کاربر («مهم‌ترین
        // قسمت این بخش»)، باز شدن این صفحه باید iframe پیش‌نمایش رو
        // خودکار به صفحه‌ی واقعی تسویه‌حساب سایت ببره — چون هیچ‌کدوم از
        // فیلدهای این صفحه (نام شرکت/ادامه‌ی آدرس/تلفن/سیاست حریم
        // خصوصی/شرایط و ضوابط) توی صفحه‌ی اصلی سایت دیده نمی‌شن. فقط اگه
        // iframe از قبل زیرمجموعه‌ی /checkout نباشه ناوبری می‌کنه — تا با
        // گشتن دستی کاربر داخل مراحل مختلف تسویه‌حساب (آدرس/ارسال/کوپن/
        // مرور نهایی) تداخل نکنه.
        if (name === 'shop-checkout' && window.pbcShopCheckoutUrl) {
            let alreadyOnCheckout = false;
            try {
                alreadyOnCheckout = iframe.contentWindow.location.pathname.indexOf('/checkout') === 0;
            } catch (e) { /* دسترسی به contentWindow موقتاً ممکنه در دسترس نباشه */ }
            if (!alreadyOnCheckout) iframe.src = window.pbcShopCheckoutUrl;
        }
        // ⚠️ «عمومی ‹ صفحه خطا ۴۰۴»: دقیقاً همون دلیل «فروشگاه ‹ تسویه
        // حساب» بالا — «توضیحات»/«دکمه» این صفحه توی صفحه‌ی اصلی سایت
        // دیده نمی‌شن (قانون ۴.۱ RULES.md نقض می‌شد: پیش‌نمایش زنده‌ی این
        // دو فیلد سیم‌کشی شده بود ولی چون iframe هیچ‌وقت روی یک ۴۰۴ واقعی
        // نمی‌رفت، کاربر هیچ‌وقت نتیجه رو قبل از انتشار نمی‌دید). یک مسیر
        // عمداً ناموجود (با الگوی `__..__` دقیقاً مثل اسلاگ‌های داخلی
        // رزرو‌شده‌ی `__header__`/`__footer__` همین پروژه) تا همیشه ۴۰۴
        // واقعی رندر بشه.
        if (name === 'general-404') {
            let alreadyOn404Preview = false;
            try {
                alreadyOn404Preview = iframe.contentWindow.location.pathname === '/__bsc-404-preview__';
            } catch (e) { /* دسترسی به contentWindow موقتاً ممکنه در دسترس نباشه */ }
            if (!alreadyOn404Preview) iframe.src = '/__bsc-404-preview__';
        }
    }
    document.querySelectorAll('[data-goto]').forEach(elm => {
        elm.addEventListener('click', () => {
            const target = elm.dataset.goto;
            if (target === 'placeholder') {
                document.getElementById('pbcPlaceholderTitle').textContent = elm.dataset.placeholderTitle || '';
                document.getElementById('pbcPlaceholderBack').dataset.goto = 'root';
            }
            showPage(target);
        });
    });
    document.getElementById('pbcPlaceholderBack').addEventListener('click', function () {
        showPage(this.dataset.goto || 'root');
    });

    /* ───────────── رنگ پایه / رنگ دوم — پاپ‌آپ رنگ واقعی ───────────── */
    function wireColorField(swatchId, hexId, field) {
        const swatchEl = document.getElementById(swatchId);
        const hexEl = document.getElementById(hexId);

        function applyValue(value) {
            if (!/^#[0-9a-fA-F]{6}$/.test(value)) return;
            swatchEl.style.background = value;
            hexEl.value = value;
            draft[field] = value;
            sendPreview(field, value);
        }
        swatchEl.style.background = hexEl.value;
        swatchEl.addEventListener('click', () => {
            colorPicker.open(swatchEl, hexEl.value, true, (hex) => applyValue(hex.substring(0, 7)));
        });
        hexEl.addEventListener('input', () => {
            let v = hexEl.value.trim();
            if (v[0] !== '#') v = '#' + v;
            applyValue(v);
        });
    }
    wireColorField('pbcPrimaryPicker', 'pbcPrimaryHex', 'primary_color');
    wireColorField('pbcSecondaryPicker', 'pbcSecondaryHex', 'secondary_color');

    document.getElementById('pbcDarkMode').addEventListener('change', function () {
        draft.dark_mode = this.checked;
        sendPreview('dark_mode', this.checked);
    });

    /* ───────────── CSS اضافی — CodeMirror ───────────── */
    let cssEditor = null;
    let cssDebounceTimer = null;
    function initCodeMirrorIfNeeded() {
        const textareaEl = document.getElementById('pbcCustomCssTextarea');
        if (!textareaEl) return;
        if (cssEditor) {
            // صفحه از display:none به block برگشته — CodeMirror ابعاد
            // واقعی رو موقع ساخته‌شدن روی یک المان مخفی اشتباه محاسبه
            // می‌کنه؛ refresh() دقیقاً همون رفعیه که برای همین مشکل در
            // ArtMentor (_pbInitCodeMirror) هم استفاده شده.
            setTimeout(() => cssEditor.refresh(), 30);
            return;
        }
        cssEditor = CodeMirror.fromTextArea(textareaEl, {
            mode: 'css',
            theme: 'default',
            lineNumbers: true,
            lineWrapping: true,
            tabSize: 2,
            indentUnit: 2,
            direction: 'ltr',
        });
        cssEditor.setSize('100%', 260);
        cssEditor.on('change', () => {
            const css = cssEditor.getValue();
            draft.custom_css = css;
            clearTimeout(cssDebounceTimer);
            cssDebounceTimer = setTimeout(() => sendPreview('custom_css', css), 250);
        });
    }

    // هر بار iframe از نو لود بشه (کلیک روی یک لینک داخلش)، مقادیر draft
    // فعلی دوباره اعمال می‌شن تا پیش‌نمایش گم نشه — شامل هر فیلدی که
    // پیش‌نمایش زنده داره، نه فقط ۴ تای اول.
    iframe.addEventListener('load', function () {
        sendPreview('primary_color', draft.primary_color);
        sendPreview('secondary_color', draft.secondary_color);
        sendPreview('dark_mode', draft.dark_mode);
        resendBlogArchiveSettingsPreview(draft, sendPreview); // «وبلاگ ‹ تنظیمات بایگانی» — sections/blog-archive-settings.js
        resendBlogSingleSettingsPreview(draft, sendPreview); // «وبلاگ ‹ تنظیمات برای هر نوشته» — sections/blog-single-settings.js
        resendBlogSearchPreview(draft, sendPreview); // «وبلاگ ‹ صفحه جستجو» — sections/blog-search.js
        resendProjectArchiveSettingsPreview(draft, sendPreview); // «پروژه‌ها ‹ تنظیمات بایگانی» — sections/project-archive-settings.js (🐛 رفع شد: قبلاً نبود)
        resendProjectSingleSettingsPreview(draft, sendPreview); // «پروژه‌ها ‹ تنظیمات برای هر نوشته» — sections/project-single-settings.js (🐛 رفع شد: قبلاً نبود)
        sendPreview('custom_css', draft.custom_css);
        sendPreview('layout_mode', draft.layout_mode);
        sendLayoutExtrasPreview();
        resendHeaderLogoPreview(draft, sendPreview); // «سربرگ ‹ لوگو» — sections/header-logo.js
        resendHeaderSocialPreview(draft, sendPreview); // «سربرگ ‹ شبکه‌های اجتماعی» — sections/header-social.js
        resendHeaderPatternPreview(draft, sendPreview); // «سربرگ ‹ سربرگ (الگوی دلخواه)» — sections/header-pattern.js
        resendFooterPatternPreview(draft, sendPreview); // «پاورقی ‹ پاورقی (الگوی دلخواه)» — sections/footer-pattern.js
        resendHeaderStickyPreview(draft, sendPreview); // «سربرگ ‹ سربرگ (چسبان)» — sections/header-sticky.js
        resendHeaderMobilePreview(draft, sendPreview); // «سربرگ ‹ سربرگ (موبایل)» — sections/header-mobile.js
        resendHeaderExtraPreview(draft, sendPreview); // «سربرگ ‹ سربرگ (تنظیمات بیشتر)» — sections/header-extra.js
        resendHeaderMobileNavPreview(draft, sendPreview); // «سربرگ ‹ ثابت (ناوبری موبایل)» — sections/header-mobile-nav.js
        resendHeaderTitleBreadcrumbPreview(draft, sendPreview); // «سربرگ ‹ عنوان و راهنمای مسیر» — sections/header-title-breadcrumb.js
        resendHeaderTitleDividerPreview(draft, sendPreview); // «سربرگ ‹ عنوان و راهنمای مسیر (جداکننده)» — sections/header-title-breadcrumb-divider.js
        resendFooterDividerPreview(draft, sendPreview); // «پاورقی ‹ پاورقی (جداکننده)» — sections/footer-divider.js
        sendPreview('custom_codes_css', draft.custom_codes_css);
        sendPreview('page_404_description', draft.page_404_description);
        sendPreview('page_404_button_text', draft.page_404_button_text);
        // 🐛 قبلاً اینجا نبود — پیش‌نمایش زنده‌ی «پیغام کوکی» بعد از هر
        // ناوبری داخل آیفریم گم می‌شد (دقیقاً همون کلاس باگِ «طرح‌بندی»،
        // RULES.md ۴.۱). رفع شد با اضافه‌کردنش به همین بلوک.
        sendPreview('cookie_notice', { position: draft.cookie_notice_position });
        // 🐛 همون کلاس باگ (audit «عمومی» ۲۰۲۶-۱۰-۱۵): پیش‌نمایش «آیکون‌های اشتراک‌گذاری» هم با
        // ناوبری داخل آیفریم (مثلاً رفتن به یک نوشته — تنها جایی که این نوار دیده می‌شه) گم می‌شد.
        sendSharePreview();
        resendFooterExtraPreview(draft, sendPreview); // «پاورقی ‹ تنظیمات بیشتر» — sections/footer-extra.js
        sendPreview('topbar_left', draft.header_topbar_left);
        sendPreview('topbar_center', draft.header_topbar_center);
        sendPreview('topbar_right', draft.header_topbar_right);
        // 🐛 قانون ۴.۱: قبلاً فقط «نوار بالا» این‌جا دوباره ارسال می‌شد؛ ناحیه‌های بقیه‌ی
        // نوارهای موتور مشترک (اصلی، نوار پائین، موبایل، پاورقی بالا/پائین) با ناوبری داخل
        // آیفریم تغییرات منتشرنشده‌شون رو از دست می‌دادن. [پیشوند پیش‌نمایش، پایه‌ی کلید draft]
        [['main', 'header_main'], ['bottombar', 'header_bottom'], ['mobilehdr', 'mobile_header'], ['foottop', 'footer_top'], ['footbtm', 'footer_bottom']].forEach(([zp, base]) => {
            ['left', 'center', 'right'].forEach(z => { if (draft[base + '_' + z] !== undefined) sendPreview(zp + '_' + z, draft[base + '_' + z]); });
        });
        sendShopArchivePreview();
        sendShopSinglePreview();
        sendShopCheckoutPreview();
        sendShopImagesPreview();
        sendShopNoticePreview();
        sendSiteIdentityPreview();
        Object.entries(GSE_TARGETS).forEach(([key, cfg]) => {
            if (cfg.selector !== null) sendPreview('gse_style', { key: cfg.draftKey, data: gse.dataByTarget[key] });
        });
    });

    /* ───────────── جمع/باز کردن پنل ───────────── */
    document.getElementById('pbcPanelToggle').addEventListener('click', function () {
        const panel = this.closest('.pbc-panel');
        panel.classList.toggle('collapsed');
        this.querySelector('i').style.transform = panel.classList.contains('collapsed') ? 'rotate(0deg)' : 'rotate(180deg)';
    });

    /* ───────────── دستگاه پیش‌نمایش ───────────── */
    const previewWrap = document.getElementById('pbcPreviewWrap');
    document.querySelectorAll('.pbc-device-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.querySelectorAll('.pbc-device-btn').forEach(b => b.classList.remove('is-active'));
            btn.classList.add('is-active');
            previewWrap.classList.remove('is-tablet', 'is-mobile');
            if (btn.dataset.device === 'tablet') previewWrap.classList.add('is-tablet');
            if (btn.dataset.device === 'mobile') previewWrap.classList.add('is-mobile');
        });
    });

    /* ───────────── انتشار (ذخیره‌ی واقعی) ───────────── */
    document.getElementById('pbcPublishBtn').addEventListener('click', function () {
        const btn = this;
        btn.disabled = true;
        btn.textContent = 'در حال انتشار...';

        fetch(updateUrl, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'Content-Type': 'application/json',
                'Accept': 'application/json',
            },
            body: JSON.stringify(draft),
        })
            .then(res => res.json())
            .then(data => {
                btn.textContent = data.success ? 'منتشر شد ✓' : 'خطا در انتشار';
                if (!data.success && data.errors) alert('انتشار انجام نشد:\n' + Object.values(data.errors).flat().join('\n'));
                setTimeout(() => {
                    btn.disabled = false;
                    btn.textContent = 'انتشار';
                }, 1800);
                if (data.success) iframe.contentWindow.location.reload();
            })
            .catch(() => {
                btn.disabled = false;
                btn.textContent = 'انتشار';
                alert('خطا در ارتباط با سرور.');
            });
    });

    /* ═════════════════════ پاپ‌آپ عمومی استایل («GSE») ═════════════════════
       طبق قانون ۴.۹ RULES.md: gseRender/gseOpen/accordionها و سیم‌کشیِ
       کامل پاپ‌آپ به resources/js/customizer/gse-popup.js منتقل شدن —
       این‌جا فقط initGsePopup با وابستگی‌هایش صدا زده می‌شه. gse/GSE_TARGETS/
       gseGet/gseSet (که به draft/ویجت‌ها/پیش‌نمایش فروشگاه گره خوردن) همچنان
       همین‌جا تعریف می‌شن. */
    const { gseOpen, gseClose, gseRender, gseSwatchStyle, gseFocusTarget } = initGsePopup({
        gseGet, gseSet, gse, GSE_TARGETS, colorPicker, openIconPicker, iframe, sendPreview,
        fontFamilies: FONT_FAMILIES,
    });

    /* ═════════════════════ «طرح‌بندی» — دراپ‌داون ۴گزینه‌ای (Capture #82) ═════════════════════
       این بخش واقعاً روی HTML/CSS سایت اعمال می‌شه (رفع‌شده در ادامه‌ی
       بعدی همین جلسه — کامنت قدیمی «هنوز پیاده نشده» اینجا اشتباه مونده
       بود، اصلاح شد)، پس sendPreview هم داره. */
    const layoutBtn = document.getElementById('pbcLayoutBtn');
    const layoutMenu = document.getElementById('pbcLayoutMenu');
    const layoutBtnLabel = document.getElementById('pbcLayoutBtnLabel');
    layoutBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        layoutMenu.classList.toggle('is-open');
    });
    layoutMenu.querySelectorAll('[data-layout]').forEach(opt => {
        opt.addEventListener('click', () => {
            draft.layout_mode = opt.dataset.layout;
            layoutBtnLabel.textContent = opt.dataset.label;
            layoutMenu.querySelectorAll('[data-layout]').forEach(o => o.classList.toggle('active', o === opt));
            layoutMenu.classList.remove('is-open');
            sendPreview('layout_mode', draft.layout_mode);
        });
    });
    document.addEventListener('click', (e) => {
        if (!layoutMenu.contains(e.target) && e.target !== layoutBtn && !layoutBtn.contains(e.target)) {
            layoutMenu.classList.remove('is-open');
        }
    });

    /* ═════════════════════ «نوار کناری» — دراپ‌داون ۶گزینه‌ای (Capture #83) ═════════════════════
       عیناً همون معماری «طرح‌بندی» بالا — فقط انتخاب/ذخیره، اعمال واقعی
       (کشیدن نوار کناری از ماژول ابزارک‌ها) قدم بعدی است. */
    const sidebarBtn = document.getElementById('pbcSidebarBtn');
    const sidebarMenu = document.getElementById('pbcSidebarMenu');
    const sidebarBtnLabel = document.getElementById('pbcSidebarBtnLabel');
    sidebarBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        sidebarMenu.classList.toggle('is-open');
    });
    sidebarMenu.querySelectorAll('[data-sidebar]').forEach(opt => {
        opt.addEventListener('click', () => {
            draft.sidebar_layout = opt.dataset.sidebar;
            sidebarBtnLabel.textContent = opt.dataset.label;
            sidebarMenu.querySelectorAll('[data-sidebar]').forEach(o => o.classList.toggle('active', o === opt));
            sidebarMenu.classList.remove('is-open');
        });
    });
    document.addEventListener('click', (e) => {
        if (!sidebarMenu.contains(e.target) && e.target !== sidebarBtn && !sidebarBtn.contains(e.target)) {
            sidebarMenu.classList.remove('is-open');
        }
    });

    /* ═════════════════════ «سربرگ ‹ ثابت (سمت چسبان)» — دراپ‌داون ۳گزینه‌ای (Capture256) ═════════════════════
       طبق قانون ۴.۱۰ RULES.md — sections/header-sticky-side.js (همین نقطه، همون ترتیب listenerها) */
    initHeaderStickySideSection({ draft });

    /* ═════════════════════ «سربرگ ‹ عنوان و راهنمای مسیر» (Capture103) ═════════════════════
       دو دراپ‌داون متن‌محور، عیناً همون معماری «نوار کناری» بالا. */
    function wireTextGridDropdown(btnId, menuId, labelId, optAttr, draftField) {
        const btn = document.getElementById(btnId);
        const menu = document.getElementById(menuId);
        const label = document.getElementById(labelId);
        btn.addEventListener('click', (e) => {
            e.stopPropagation();
            menu.classList.toggle('is-open');
        });
        menu.querySelectorAll('[data-' + optAttr + ']').forEach(opt => {
            opt.addEventListener('click', () => {
                draft[draftField] = opt.dataset[optAttr.replace(/-([a-z])/g, (_, c) => c.toUpperCase())];
                label.textContent = opt.dataset.label;
                menu.querySelectorAll('[data-' + optAttr + ']').forEach(o => o.classList.toggle('active', o === opt));
                menu.classList.remove('is-open');
            });
        });
        document.addEventListener('click', (e) => {
            if (!menu.contains(e.target) && e.target !== btn && !btn.contains(e.target)) {
                menu.classList.remove('is-open');
            }
        });
    }
    // طبق قانون ۴.۱۰ RULES.md — sections/header-title-breadcrumb.js (همین نقطه، همون ترتیب listenerها).
    // wireTextGridDropdown (بالا) و wireNumRangePair (پایین) کمکی‌های مشترک چندبخشی‌ان و همین‌جا می‌مونن.
    initHeaderTitleBreadcrumbSection({ draft, sendPreview, wirePillToggle, openIconPicker, wireOptionalColorSwatch, wireTextGridDropdown, wireNumRangePair });
    function wireNumRangePair(numId, rangeId, field) {
        const num = document.getElementById(numId);
        const range = document.getElementById(rangeId);
        num.addEventListener('input', () => { draft[field] = +num.value; range.value = num.value; });
        range.addEventListener('input', () => { draft[field] = +range.value; num.value = range.value; });
    }

    /* ═════════════════════ انتخاب‌گر جداکننده‌ی مشترک (Capture259/104) ═════════════════════
       تابع عمومی — چون «عنوان و راهنمای مسیر (جداکننده)» و «پاورقی
       (جداکننده)» طبق تصریح دقیق کاربر ۱۰۰٪ یکسانن (همون ۶۶ کاشی از
       `TITLE_DIVIDER_SHAPES` مشترک + همون پنل تنظیمات ۹فیلدی)، به‌جای
       کپی کامل این بلوک، یک تابع پارامتری با `idPrefix` (برای
       `document.getElementById('pbc' + idPrefix + 'Btn')` و بقیه‌ی
       idها) و `draftPrefix` (برای کلید dataی `draft`) نوشته شد — عیناً
       همون فلسفه‌ی `zonePrefix`ی سیستم المان‌های نوار بالا. رنگ حالت
       فعال طبق قانون همیشگی پروژه آبی برنده، نه نارنجیِ عکس مرجع. */
    function wireDividerPicker(idPrefix, draftPrefix) {
        const btn = document.getElementById('pbc' + idPrefix + 'Btn');
        const menu = document.getElementById('pbc' + idPrefix + 'Menu');
        const btnLabel = document.getElementById('pbc' + idPrefix + 'BtnLabel');
        const btnIcon = document.getElementById('pbc' + idPrefix + 'BtnIcon');
        const grid = document.getElementById('pbc' + idPrefix + 'Grid');
        const settingsBody = document.getElementById('pbc' + idPrefix + 'SettingsBody');
        const attrName = 'data-' + idPrefix.replace(/([A-Z])/g, (m, c, i) => (i ? '-' : '') + c.toLowerCase());
        const dataAttr = attrName.slice('data-'.length);
        const dataProp = dataAttr.replace(/-([a-z])/g, (_, c) => c.toUpperCase());
        function tileHtml(key) {
            const name = TITLE_DIVIDER_NAMES[key] || key;
            const active = draft[draftPrefix] === key ? 'active' : '';
            if (key === 'disabled') {
                return `<button type="button" class="pbc-divider-tile is-disabled-tile ${active}" ${attrName}="disabled" title="${escapeHtml(name)}"><i class="mdi mdi-eye-off-outline"></i></button>`;
            }
            return `<button type="button" class="pbc-divider-tile ${active}" ${attrName}="${key}" title="${escapeHtml(name)}"><svg viewBox="0 0 1000 100" preserveAspectRatio="none"><path d="${TITLE_DIVIDER_SHAPES[key]}"></path></svg></button>`;
        }
        function renderGrid() {
            const keys = ['disabled', ...Object.keys(TITLE_DIVIDER_SHAPES)];
            grid.innerHTML = keys.map(tileHtml).join('');
        }
        function applySelection(key) {
            draft[draftPrefix] = key;
            btnLabel.textContent = TITLE_DIVIDER_NAMES[key] || key;
            if (key === 'disabled') {
                btnIcon.innerHTML = '<i class="mdi mdi-eye-off-outline" aria-hidden="true"></i>';
            } else {
                btnIcon.innerHTML = `<svg viewBox="0 0 1000 100" preserveAspectRatio="none" style="width:20px;height:14px;fill:#4d94ff"><path d="${TITLE_DIVIDER_SHAPES[key]}"></path></svg>`;
            }
            // پنل تنظیمات همون یک جداکننده‌ی انتخاب‌شده (Capture104) —
            // فقط وقتی یک شکل واقعی (نه «غیرفعال») انتخاب شده باشه نمایان می‌شه.
            if (settingsBody) settingsBody.style.display = key === 'disabled' ? 'none' : '';
        }
        renderGrid();
        applySelection(draft[draftPrefix]);
        btn.addEventListener('click', (e) => {
            e.stopPropagation();
            menu.classList.toggle('is-open');
        });
        grid.addEventListener('click', (e) => {
            const tile = e.target.closest('[' + attrName + ']');
            if (!tile) return;
            const key = tile.dataset[dataProp];
            applySelection(key);
            grid.querySelectorAll('[' + attrName + ']').forEach(t => t.classList.toggle('active', t.dataset[dataProp] === key));
            menu.classList.remove('is-open');
        });
        document.addEventListener('click', (e) => {
            if (!menu.contains(e.target) && e.target !== btn && !btn.contains(e.target)) {
                menu.classList.remove('is-open');
            }
        });
        if (settingsBody) {
            document.getElementById('pbc' + idPrefix + 'Transform').addEventListener('change', function () {
                draft[draftPrefix + '_transform'] = this.value;
            });
            wireWidthPair('pbc' + idPrefix + 'WidthNum', 'pbc' + idPrefix + 'WidthRange', draftPrefix + '_width');
            wireWidthPair('pbc' + idPrefix + 'HeightNum', 'pbc' + idPrefix + 'HeightRange', draftPrefix + '_height');
            wireWidthPair('pbc' + idPrefix + 'HeightTabletNum', 'pbc' + idPrefix + 'HeightTabletRange', draftPrefix + '_height_tablet');
            wireWidthPair('pbc' + idPrefix + 'HeightMobileNum', 'pbc' + idPrefix + 'HeightMobileRange', draftPrefix + '_height_mobile');
            wireOptionalColorSwatch('pbc' + idPrefix + 'Color1', draftPrefix + '_color_1');
            wireOptionalColorSwatch('pbc' + idPrefix + 'Color2', draftPrefix + '_color_2');
            wireOptionalColorSwatch('pbc' + idPrefix + 'Color3', draftPrefix + '_color_3');
            wirePillToggle('pbc' + idPrefix + 'GapEnabled', draftPrefix + '_gap_enabled');
            wirePillToggle('pbc' + idPrefix + 'PriorityTop', draftPrefix + '_priority_top');
        }
    }
    // «سربرگ ‹ عنوان و راهنمای مسیر (جداکننده)» — طبق قانون ۴.۱۰ RULES.md در sections/header-title-breadcrumb-divider.js (همین نقطه)
    initHeaderTitleDividerSection({ wireDividerPicker });
    // «پاورقی ‹ پاورقی (جداکننده)» — طبق قانون ۴.۱۰ RULES.md در sections/footer-divider.js (همین نقطه)
    initFooterDividerSection({ wireDividerPicker });

    // پیش‌نمایش زنده‌ی «چسبان»
    initHeaderStickyLivePreview({ draft, sendPreview }); // «سربرگ ‹ سربرگ (چسبان)» — sections/header-sticky.js
    initFooterExtraLivePreview({ draft, sendPreview }); // «پاورقی ‹ تنظیمات بیشتر» — sections/footer-extra.js

    /* ───────────── «پاورقی ‹ ابزارک‌ها» ─────────────
       کل رفتار این بخش در bootstrap-customizer/sections/footer-widgets.js. */
    initFooterWidgetsSection({ draft, sendPreview, wireOptionalColorSwatch, wireNumRangePair });

    /* ───────────── «پاورقی ‹ پاورقی (تنظیمات بیشتر)» ─────────────
       کل رفتار این بخش در bootstrap-customizer/sections/footer-extra.js. */
    initFooterExtraSection({ draft, wirePillToggle, openIconPicker });

    /* ───────────── «وبلاگ ‹ تنظیمات بایگانی» ─────────────
       کل رفتار این بخش در bootstrap-customizer/sections/blog-archive-settings.js.
       bcGridRects/BLOG_ARCHIVE_PATTERNS/blogPatternLabel/renderBlogPatternTile این‌جا
       می‌مونن چون «پروژه‌ها» (پایین‌تر) عیناً همین‌ها رو reuse می‌کنه. */
    function bcGridRects(cols, rows, x0, y0, w, h, gap) {
        gap = gap === undefined ? 4 : gap;
        const cw = (w - gap * (cols - 1)) / cols;
        const ch = (h - gap * (rows - 1)) / rows;
        const rects = [];
        for (let r = 0; r < rows; r++) {
            for (let c = 0; c < cols; c++) {
                rects.push([x0 + c * (cw + gap), y0 + r * (ch + gap), cw, ch]);
            }
        }
        return rects;
    }
    const BLOG_ARCHIVE_PATTERNS = {
        'pattern-1': [[4, 8, 92, 32], [4, 44, 60, 5], [4, 53, 44, 5]],
        'pattern-2': [[4, 8, 46, 54], [54, 10, 42, 8], [54, 22, 42, 5], [54, 30, 42, 5], [54, 38, 42, 5]],
        'pattern-3': [[4, 8, 14, 14], [22, 10, 74, 5], [22, 18, 50, 4], [4, 30, 14, 14], [22, 32, 74, 5], [22, 40, 50, 4]],
        'pattern-4': [[4, 8, 44, 32], [52, 8, 44, 32], [4, 44, 44, 5], [52, 44, 44, 5]],
        'pattern-5': [[4, 8, 44, 54], [52, 8, 44, 54]],
        'pattern-6': bcGridRects(3, 2, 4, 8, 92, 60),
        'pattern-7': bcGridRects(4, 2, 4, 8, 92, 60),
        'pattern-8': [[4, 10, 44, 6], [4, 20, 44, 4], [4, 27, 44, 4], [4, 34, 30, 4], [52, 8, 44, 26], [52, 36, 44, 26]],
        'pattern-9': [[35, 8, 30, 22], [4, 34, 28, 28], [36, 34, 28, 28], [68, 34, 28, 28]],
        'pattern-10': bcGridRects(4, 4, 4, 8, 92, 60),
        'pattern-11': bcGridRects(3, 3, 4, 8, 92, 60),
        'pattern-12': bcGridRects(2, 2, 4, 8, 92, 60),
        'pattern-13': [[10, 15, 80, 40]],
        'pattern-14': bcGridRects(4, 1, 4, 25, 92, 20),
        'pattern-15': bcGridRects(4, 1, 4, 25, 92, 20),
    };
    function blogPatternLabel(key) {
        return key ? ('الگو ' + key.split('-')[1]) : '~ انتخاب ~';
    }
    function renderBlogPatternTile(key) {
        const rects = BLOG_ARCHIVE_PATTERNS[key] || [];
        const label = blogPatternLabel(key);
        const svgRects = rects.map(r => '<rect x="' + r[0] + '" y="' + r[1] + '" width="' + r[2] + '" height="' + r[3] + '" rx="1.5" fill="#94a3b8"></rect>').join('');
        return '<button type="button" class="pbc-pattern-tile" data-blog-pattern="' + key + '" title="' + label + '">'
            + '<svg viewBox="0 0 100 70" xmlns="http://www.w3.org/2000/svg">'
            + '<rect x="0" y="0" width="100" height="70" fill="#f1f5f9"></rect>'
            + '<rect x="0" y="0" width="100" height="6" fill="#e2e8f0"></rect>'
            + svgRects
            + '</svg><span>' + label + '</span></button>';
    }
    initBlogArchiveSettingsSection({ draft, sendPreview, wireTextGridDropdown, wireNumRangePair, wirePillToggle, wireImageUploadField, openIconPicker, BLOG_ARCHIVE_PATTERNS, renderBlogPatternTile, blogPatternLabel });

    // طبق قانون ۴.۱۰ RULES.md — sections/blog-single-settings.js (همین نقطه، همون ترتیب listenerها)
    initBlogSingleSettingsSection({ draft, sendPreview, wireTextGridDropdown, wirePillToggle });

    // طبق قانون ۴.۱۰ RULES.md — sections/blog-search.js (همین نقطه، همون ترتیب listenerها)
    initBlogSearchSection({ draft, sendPreview, wireTextGridDropdown, wireNumRangePair });

    // طبق قانون ۴.۱۰ RULES.md — sections/project-archive-settings.js (همین نقطه، همون ترتیب listenerها)
    initProjectArchiveSettingsSection({ draft, sendPreview, wireTextGridDropdown, wireNumRangePair, wirePillToggle, openIconPicker, BLOG_ARCHIVE_PATTERNS, renderBlogPatternTile, blogPatternLabel });

    // طبق قانون ۴.۱۰ RULES.md — sections/project-single-settings.js (همین نقطه، همون ترتیب
    // listenerها؛ تریگر پیش‌نمایش دلگیشنیِ قبلاً جداافتاده‌ی این بخش هم همین‌جا ادغام شد)
    initProjectSingleSettingsSection({ draft, sendPreview, wireTextGridDropdown, wirePillToggle });

    // طبق قانون ۴.۱۰ RULES.md — sections/project-single-styling.js (همین نقطه، همون ترتیب listenerها)
    initProjectSingleStylingSection({ draft });

    /* ═════════════════════ «فروشگاه ‹ تنظیمات بایگانی» (Capture299) ═════════════════════
       «نوع عنوان»/«نوارکناری» عیناً همون wireTextGridDropdown سایر
       بخش‌ها (data-shop-title-type/data-shop-sidebar)؛ «تعداد ستون‌های
       فروشگاه» هم چون یک گرید متن‌محور ساده‌ست، از همون تابع عمومی
       استفاده می‌کنه. بقیه یا select ساده‌ن یا عدد+اسلایدر استاندارد. */
    wireTextGridDropdown('pbcShopTitleTypeBtn', 'pbcShopTitleTypeMenu', 'pbcShopTitleTypeBtnLabel', 'shop-title-type', 'shop_archive_title_type');
    wireTextGridDropdown('pbcShopSidebarBtn', 'pbcShopSidebarMenu', 'pbcShopSidebarBtnLabel', 'shop-sidebar', 'shop_archive_sidebar');
    wireTextGridDropdown('pbcShopColumnsBtn', 'pbcShopColumnsMenu', 'pbcShopColumnsBtnLabel', 'shop-columns', 'shop_archive_columns');
    wireNumRangePair('pbcShopProductsPerPageNum', 'pbcShopProductsPerPageRange', 'shop_archive_products_per_page');
    document.getElementById('pbcShopTitleTag').addEventListener('change', function () {
        draft.shop_archive_title_tag = this.value;
    });
    // پیش‌نمایش زنده: بعد از هر تغییر ستون‌ها/تعداد/تگ عنوان (draft قبلاً توسط wire* به‌روز شده)
    ['pbcShopColumnsMenu', 'pbcShopSidebarMenu', 'pbcShopTitleTypeMenu'].forEach(id => document.getElementById(id).addEventListener('click', () => setTimeout(sendShopArchivePreview, 0)));
    ['pbcShopProductsPerPageNum', 'pbcShopProductsPerPageRange'].forEach(id => document.getElementById(id).addEventListener('input', () => setTimeout(sendShopArchivePreview, 0)));
    document.getElementById('pbcShopTitleTag').addEventListener('change', () => setTimeout(sendShopArchivePreview, 0));
    // فیلدهای «نوع عنوان» سفارشی: نمایش فقط برای گزینه‌ی مربوطه + پیش‌نمایش زنده
    function syncShopTitleFields() {
        const t = draft.shop_archive_title_type;
        document.getElementById('pbcShopTitleImageField').style.display = t === 'custom-image' ? '' : 'none';
        document.getElementById('pbcShopTitleShortcodeField').style.display = t === 'custom-shortcode' ? '' : 'none';
        document.getElementById('pbcShopTitlePageField').style.display = t === 'custom-page-content' ? '' : 'none';
    }
    document.getElementById('pbcShopTitleTypeMenu').addEventListener('click', () => setTimeout(syncShopTitleFields, 0));
    wireImageUploadField('pbcShopTitleImagePick', 'pbcShopTitleImageFile', 'pbcShopTitleImageUrl', 'shop_archive_title_image', () => sendShopArchivePreview());
    document.getElementById('pbcShopTitleShortcode').addEventListener('input', function () {
        draft.shop_archive_title_shortcode = this.value;
        sendShopArchivePreview();
    });
    document.getElementById('pbcShopTitlePage').addEventListener('change', function () {
        draft.shop_archive_title_page = this.value;
        sendShopArchivePreview();
    });
    document.getElementById('pbcShopCategoryBar').addEventListener('change', function () {
        draft.shop_archive_category_bar = this.value;
        sendShopArchivePreview();
    });
    document.getElementById('pbcShopImageHoverEffect').addEventListener('change', function () {
        draft.shop_archive_image_hover_effect = this.value;
        sendShopArchivePreview();
    });
    document.getElementById('pbcShopWidgetToggleBehavior').addEventListener('change', function () {
        draft.shop_archive_widget_toggle_behavior = this.value;
    });
    // ۴ توگل بدون section-bar (بین «تغییر وضعیت ابزارک‌ها» و «نشان جدید»)
    wirePillToggle('pbcShopMobileTwoCol', 'shop_archive_mobile_two_col');
    // پیش‌نمایش زنده‌ی گزینه‌های کارت محصول (draft قبلاً توسط wirePillToggle به‌روز شده)
    ['pbcShopMobileTwoCol', 'pbcShopShortTitleEnabled', 'pbcShopShortDescriptionEnabled'].forEach(id => document.getElementById(id).addEventListener('click', () => setTimeout(sendShopArchivePreview, 0)));
    document.getElementById('pbcShopProductSubtitle').addEventListener('change', () => setTimeout(sendShopArchivePreview, 0));
    wirePillToggle('pbcShopDescriptionBelow', 'shop_archive_description_below');
    wirePillToggle('pbcShopAccordionDropdown', 'shop_archive_accordion_dropdown');
    wirePillToggle('pbcShopGridDisplayChange', 'shop_archive_grid_display_change');
    // «نشان جدید»
    wirePillToggle('pbcShopNewBadgeEnabled', 'shop_archive_new_badge_enabled');
    wireNumRangePair('pbcShopNewBadgeDaysNum', 'pbcShopNewBadgeDaysRange', 'shop_archive_new_badge_days');
    // «عنوان و توضیحات»
    wirePillToggle('pbcShopShortTitleEnabled', 'shop_archive_short_title_enabled');
    wirePillToggle('pbcShopShortDescriptionEnabled', 'shop_archive_short_description_enabled');
    wirePillToggle('pbcShopCartNoticeEnabled', 'shop_archive_cart_notice_enabled');
    document.getElementById('pbcShopProductSubtitle').addEventListener('change', function () {
        draft.shop_archive_product_subtitle = this.value;
    });
    document.getElementById('pbcShopAddToCartTitle').addEventListener('input', function () {
        draft.shop_archive_add_to_cart_title = this.value;
    });
    // «آیکون‌های هاور»
    wirePillToggle('pbcShopWishlistIconEnabled', 'shop_archive_wishlist_icon_enabled');
    wirePillToggle('pbcShopHoverIconsCentered', 'shop_archive_hover_icons_centered');
    wirePillToggle('pbcShopCompareIconEnabled', 'shop_archive_compare_icon_enabled');
    wirePillToggle('pbcShopQuickviewIconEnabled', 'shop_archive_quickview_icon_enabled');
    // «تنظیمات فروش»
    wirePillToggle('pbcShopSaleAnimationEnabled', 'shop_archive_sale_animation_enabled');
    document.getElementById('pbcShopSaleAnimationText').addEventListener('input', function () {
        draft.shop_archive_sale_animation_text = this.value;
    });
    document.getElementById('pbcShopSaleBadge').addEventListener('change', function () {
        draft.shop_archive_sale_badge = this.value;
        sendShopArchivePreview();
    });
    // پیش‌نمایش زنده‌ی بج «جدید» (draft قبلاً توسط wirePillToggle/wireNumRangePair به‌روز شده)
    document.getElementById('pbcShopNewBadgeEnabled').addEventListener('click', () => setTimeout(sendShopArchivePreview, 0));
    ['pbcShopNewBadgeDaysNum', 'pbcShopNewBadgeDaysRange'].forEach(id => document.getElementById(id).addEventListener('input', () => setTimeout(sendShopArchivePreview, 0)));
    // «فروخته شده»
    wirePillToggle('pbcShopSoldOutBadgeEnabled', 'shop_archive_sold_out_badge_enabled');
    ['pbcShopWishlistIconEnabled', 'pbcShopHoverIconsCentered', 'pbcShopCompareIconEnabled', 'pbcShopQuickviewIconEnabled', 'pbcShopSoldOutBadgeEnabled', 'pbcShopHideSoldOutPurchase'].forEach(id => document.getElementById(id).addEventListener('click', () => setTimeout(sendShopArchivePreview, 0)));
    ['pbcShopGridDisplayChange', 'pbcShopFreeShippingBarEnabled', 'pbcShopSaleAnimationEnabled', 'pbcShopDescriptionBelow', 'pbcShopAccordionDropdown'].forEach(id => document.getElementById(id).addEventListener('click', () => setTimeout(sendShopArchivePreview, 0)));
    document.getElementById('pbcShopWidgetToggleBehavior').addEventListener('change', () => setTimeout(sendShopArchivePreview, 0));
    ['pbcShopSaleAnimationText', 'pbcShopTranslateFreeShipping'].forEach(id => document.getElementById(id).addEventListener('input', () => setTimeout(sendShopArchivePreview, 0)));
    ['pbcShopAddToCartTitle', 'pbcShopTranslateSoldOut', 'pbcShopTranslateQuickview'].forEach(id => document.getElementById(id).addEventListener('input', () => setTimeout(sendShopArchivePreview, 0)));
    wirePillToggle('pbcShopHideSoldOutPurchase', 'shop_archive_hide_sold_out_purchase');
    // «نسخه حساب و پرداخت»
    wirePillToggle('pbcShopCartOrderNumberEnabled', 'shop_archive_cart_order_number_enabled');
    wirePillToggle('pbcShopCartRelatedProductsEnabled', 'shop_archive_cart_related_products_enabled');
    document.getElementById('pbcShopCartRelatedProductsEnabled').addEventListener('click', () => setTimeout(sendShopCheckoutPreview, 0));
    document.getElementById('pbcShopCartOrderNumberEnabled').addEventListener('click', () => setTimeout(sendShopCheckoutPreview, 0));
    document.getElementById('pbcShopCheckoutSteps').addEventListener('change', () => setTimeout(sendShopCheckoutPreview, 0));
    document.getElementById('pbcShopTranslateCheckout').addEventListener('input', () => setTimeout(sendShopCheckoutPreview, 0));
    document.getElementById('pbcShopCheckoutPhoneMenu').addEventListener('click', () => setTimeout(sendShopCheckoutPreview, 0));
    document.getElementById('pbcShopCheckoutCompanyMenu').addEventListener('click', () => setTimeout(sendShopCheckoutPreview, 0));
    document.getElementById('pbcShopCheckoutAddress2Menu').addEventListener('click', () => setTimeout(sendShopCheckoutPreview, 0));
    document.getElementById('pbcShopCheckoutHighlightRequired').addEventListener('change', () => setTimeout(sendShopCheckoutPreview, 0));
    ['pbcShopCheckoutPrivacyText', 'pbcShopCheckoutTermsText'].forEach(id => document.getElementById(id).addEventListener('input', () => setTimeout(sendShopCheckoutPreview, 0)));
    wirePillToggle('pbcShopFreeShippingBarEnabled', 'shop_archive_free_shipping_bar_enabled');
    document.getElementById('pbcShopCheckoutSteps').addEventListener('change', function () {
        draft.shop_archive_checkout_steps = this.value;
    });
    // «ترجمه»
    document.getElementById('pbcShopTranslateSoldOut').addEventListener('input', function () {
        draft.shop_archive_translate_sold_out = this.value;
    });
    document.getElementById('pbcShopTranslateQuickview').addEventListener('input', function () {
        draft.shop_archive_translate_quickview = this.value;
    });
    document.getElementById('pbcShopTranslateFreeShipping').addEventListener('input', function () {
        draft.shop_archive_translate_free_shipping = this.value;
    });
    document.getElementById('pbcShopTranslateCheckout').addEventListener('input', function () {
        draft.shop_archive_translate_checkout = this.value;
    });

    /* ═════════════════════ «فروشگاه ‹ تنظیمات برای هر نوشته» (اولین بخش) ═════════════════════
       «نوارکناری» عیناً همون wireTextGridDropdown سایر بخش‌ها. */
    wireTextGridDropdown('pbcShopSingleSidebarBtn', 'pbcShopSingleSidebarMenu', 'pbcShopSingleSidebarBtnLabel', 'shop-single-sidebar', 'shop_single_sidebar');
    document.getElementById('pbcShopSingleLayout').addEventListener('change', function () {
        draft.shop_single_layout = this.value;
    });
    document.getElementById('pbcShopSingleTitleTag').addEventListener('change', function () {
        draft.shop_single_title_tag = this.value;
    });
    document.getElementById('pbcShopSingleLiveVisitors').addEventListener('change', function () {
        draft.shop_single_live_visitors = this.value;
        this.title = this.options[this.selectedIndex].text;
    });
    document.getElementById('pbcShopSingleCountdownTitle').addEventListener('input', function () {
        draft.shop_single_countdown_title = this.value;
        setTimeout(sendShopSinglePreview, 0);
    });
    document.querySelectorAll('[data-shop-single-disable-feature]').forEach(el => {
        el.addEventListener('change', () => {
            draft.shop_single_disable_features = Array.from(document.querySelectorAll('[data-shop-single-disable-feature]:checked')).map(e => e.dataset.shopSingleDisableFeature);
        });
    });
    wirePillToggle('pbcShopSinglePricedOrNumeric', 'shop_single_priced_or_numeric');
    document.getElementById('pbcShopSinglePricedOrNumeric').addEventListener('click', () => setTimeout(() => { sendShopSinglePreview(); sendShopArchivePreview(); }, 0));
    document.getElementById('pbcShopSingleLiveVisitors').addEventListener('change', () => setTimeout(sendShopSinglePreview, 0));
    document.getElementById('pbcShopSingleSidebarMenu').addEventListener('click', () => setTimeout(sendShopSinglePreview, 0));
    // پیش‌نمایش زنده‌ی ویژگی‌های گالری/سبد/بلوک‌های محتوایی صفحه‌ی محصول (draft قبلاً به‌روز شده)
    document.querySelectorAll('[data-shop-single-disable-feature]').forEach(el => el.addEventListener('change', () => setTimeout(sendShopSinglePreview, 0)));
    ['pbcShopSingleFlexboxAddToCart', 'pbcShopSingleAjaxAddToCart', 'pbcShopSinglePhoneHelpBox', 'pbcShopSingleRecentlyViewed'].forEach(id => document.getElementById(id).addEventListener('click', () => setTimeout(sendShopSinglePreview, 0)));
    ['pbcShopSingleGenericContentAfterMeta', 'pbcShopSingleTrustBadgesTitle', 'pbcShopSingleTrustBadgesImageUrl'].forEach(id => { const el = document.getElementById(id); if (el) el.addEventListener('input', () => setTimeout(sendShopSinglePreview, 0)); });
    wirePillToggle('pbcShopSingleFlexboxAddToCart', 'shop_single_flexbox_add_to_cart');
    wirePillToggle('pbcShopSingleAjaxAddToCart', 'shop_single_ajax_add_to_cart');
    wirePillToggle('pbcShopSingleStickyAddToCart', 'shop_single_sticky_add_to_cart');
    // پیش‌نمایش زنده‌ی صفحه‌ی تک محصول (draft قبلاً توسط wire*/change به‌روز شده)
    ['pbcShopSingleLayout', 'pbcShopSingleTitleTag'].forEach(id => document.getElementById(id).addEventListener('change', () => setTimeout(sendShopSinglePreview, 0)));
    document.getElementById('pbcShopSingleRelatedItemsColumnsMenu').addEventListener('click', () => setTimeout(sendShopSinglePreview, 0));
    document.getElementById('pbcShopSingleStickyAddToCart').addEventListener('click', () => setTimeout(sendShopSinglePreview, 0));
    document.getElementById('pbcShopSingleProductTabsLayout').addEventListener('change', () => setTimeout(sendShopSinglePreview, 0));
    ['pbcShopSingleStickyTabs', 'pbcShopSingleShippingReturnsTab'].forEach(id => document.getElementById(id).addEventListener('click', () => setTimeout(sendShopSinglePreview, 0)));
    ['pbcShopSingleShippingReturnsTabTitle', 'pbcShopSingleShippingReturnsContent'].forEach(id => document.getElementById(id).addEventListener('input', () => setTimeout(sendShopSinglePreview, 0)));
    document.getElementById('pbcShopSingleGenericContentAfterMeta').addEventListener('input', function () {
        draft.shop_single_generic_content_after_meta = this.value;
    });
    // «فروشگاه ‹ تنظیمات برای هر نوشته» — ادامه (Capture۱۴۶).
    document.getElementById('pbcShopSingleTrustBadgesTitle').addEventListener('input', function () {
        draft.shop_single_trust_badges_title = this.value;
    });
    wireImageUploadField('pbcShopSingleTrustBadgesImagePick', 'pbcShopSingleTrustBadgesImageFile', 'pbcShopSingleTrustBadgesImageUrl', 'shop_single_trust_badges_image');
    wirePillToggle('pbcShopSinglePhoneHelpBox', 'shop_single_phone_help_box');
    document.getElementById('pbcShopSingleProductTabsLayout').addEventListener('change', function () {
        draft.shop_single_product_tabs_layout = this.value;
    });
    wirePillToggle('pbcShopSingleStickyTabs', 'shop_single_sticky_tabs');
    document.getElementById('pbcShopSingleTabIconToggle').addEventListener('click', () => setTimeout(sendShopSinglePreview, 0));
    document.getElementById('pbcShopSingleBrandTab').addEventListener('click', () => setTimeout(sendShopSinglePreview, 0));
    wirePillToggle('pbcShopSingleTabIconToggle', 'shop_single_tab_icon_toggle');
    wirePillToggle('pbcShopSingleBrandTab', 'shop_single_brand_tab');
    wirePillToggle('pbcShopSingleSizeGuideTab', 'shop_single_size_guide_tab');
    document.getElementById('pbcShopSingleSizeGuideHtml').addEventListener('input', function () { draft.shop_single_size_guide_html = this.value; setTimeout(sendShopSinglePreview, 0); });
    document.getElementById('pbcShopSingleSizeGuideTab').addEventListener('click', () => setTimeout(sendShopSinglePreview, 0));
    document.getElementById('pbcShopSingleSizeGuideTabTitle').addEventListener('input', () => setTimeout(sendShopSinglePreview, 0));
    document.getElementById('pbcShopSingleSizeGuideContent').addEventListener('change', () => setTimeout(sendShopSinglePreview, 0));
    document.getElementById('pbcShopSingleSizeGuideTabTitle').addEventListener('input', function () {
        draft.shop_single_size_guide_tab_title = this.value;
    });
    document.getElementById('pbcShopSingleSizeGuideContent').addEventListener('change', function () {
        draft.shop_single_size_guide_content = this.value;
    });
    wirePillToggle('pbcShopSingleFaqTab', 'shop_single_faq_tab');
    // لیست پرسش/پاسخ «سوالات متداول» (repeater)
    function renderFaqItems() {
        const box = document.getElementById('pbcShopSingleFaqItems');
        box.innerHTML = '';
        draft.shop_single_faq_items.forEach((it, i) => {
            const row = document.createElement('div');
            row.style.cssText = 'border:1px solid #333e4d;border-radius:6px;padding:8px;margin-bottom:6px';
            row.innerHTML = '<div style="display:flex;gap:6px;margin-bottom:6px"><input type="text" class="pb-input" data-faq-q placeholder="پرسش" style="flex:1"><button type="button" class="pbc-btn-small" data-faq-del title="حذف" style="flex:none">✕</button></div><textarea class="pb-input" data-faq-a placeholder="پاسخ" style="width:100%;min-height:60px;height:auto"></textarea>';
            row.querySelector('[data-faq-q]').value = it.q || '';
            row.querySelector('[data-faq-a]').value = it.a || '';
            row.querySelector('[data-faq-q]').addEventListener('input', function () { draft.shop_single_faq_items[i].q = this.value; setTimeout(sendShopSinglePreview, 0); });
            row.querySelector('[data-faq-a]').addEventListener('input', function () { draft.shop_single_faq_items[i].a = this.value; setTimeout(sendShopSinglePreview, 0); });
            row.querySelector('[data-faq-del]').addEventListener('click', () => { draft.shop_single_faq_items.splice(i, 1); renderFaqItems(); sendShopSinglePreview(); });
            box.appendChild(row);
        });
    }
    renderFaqItems();
    document.getElementById('pbcShopSingleFaqAdd').addEventListener('click', () => {
        if (draft.shop_single_faq_items.length >= 50) return;
        draft.shop_single_faq_items.push({ q: '', a: '' });
        renderFaqItems();
        sendShopSinglePreview();
    });
    ['pbcShopSingleFaqTab'].forEach(id => document.getElementById(id).addEventListener('click', () => setTimeout(sendShopSinglePreview, 0)));
    document.getElementById('pbcShopSingleFaqTabTitle').addEventListener('input', () => setTimeout(sendShopSinglePreview, 0));
    document.getElementById('pbcShopSingleFaqContent').addEventListener('change', () => setTimeout(sendShopSinglePreview, 0));
    document.getElementById('pbcShopSingleFaqTabTitle').addEventListener('input', function () {
        draft.shop_single_faq_tab_title = this.value;
    });
    document.getElementById('pbcShopSingleFaqContent').addEventListener('change', function () {
        draft.shop_single_faq_content = this.value;
    });
    wirePillToggle('pbcShopSingleShippingReturnsTab', 'shop_single_shipping_returns_tab');
    document.getElementById('pbcShopSingleShippingReturnsTabTitle').addEventListener('input', function () {
        draft.shop_single_shipping_returns_tab_title = this.value;
    });
    document.getElementById('pbcShopSingleShippingReturnsContent').addEventListener('input', function () {
        draft.shop_single_shipping_returns_content = this.value;
    });
    wireTextGridDropdown('pbcShopSingleRelatedItemsColumnsBtn', 'pbcShopSingleRelatedItemsColumnsMenu', 'pbcShopSingleRelatedItemsColumnsBtnLabel', 'shop-single-related-items-columns', 'shop_single_related_items_columns');
    wirePillToggle('pbcShopSingleRecentlyViewed', 'shop_single_recently_viewed');

    /* ───────────── «فروشگاه ‹ اطلاعیه فروشگاه» ───────────── */
    document.getElementById('pbcShopNoticeText').addEventListener('input', function () {
        draft.shop_notice_text = this.value;
    });
    wirePillToggle('pbcShopNoticeEnabled', 'shop_notice_enabled');
    document.getElementById('pbcShopNoticeText').addEventListener('input', () => setTimeout(sendShopNoticePreview, 0));
    document.getElementById('pbcShopNoticeEnabled').addEventListener('click', () => setTimeout(sendShopNoticePreview, 0));

    /* ───────────── «فروشگاه ‹ کاتالوگ محصول» ───────────── */
    wireTextGridDropdown('pbcShopCatalogShopViewBtn', 'pbcShopCatalogShopViewMenu', 'pbcShopCatalogShopViewBtnLabel', 'shop-catalog-shop-view', 'shop_catalog_shop_view');
    wireTextGridDropdown('pbcShopCatalogCategoryViewBtn', 'pbcShopCatalogCategoryViewMenu', 'pbcShopCatalogCategoryViewBtnLabel', 'shop-catalog-category-view', 'shop_catalog_category_view');
    wireTextGridDropdown('pbcShopCatalogDefaultSortBtn', 'pbcShopCatalogDefaultSortMenu', 'pbcShopCatalogDefaultSortBtnLabel', 'shop-catalog-default-sort', 'shop_catalog_default_sort');
    ['pbcShopCatalogShopViewMenu', 'pbcShopCatalogCategoryViewMenu', 'pbcShopCatalogDefaultSortMenu'].forEach(id => document.getElementById(id).addEventListener('click', () => setTimeout(sendShopArchivePreview, 0)));

    /* ───────────── «فروشگاه ‹ تصاویر محصول» ─────────────
       طبق درخواست صریح کاربر: این ۳ رادیو رفتار toggle دارن — کلیک اول
       تیک می‌خوره (انتخاب عادی رادیویی)، کلیک دوم روی همون گزینه‌ی
       از‌قبل‌انتخاب‌شده تیکش رو پاک می‌کنه (هیچ گزینه‌ای انتخاب نمی‌مونه).
       چون HTML رادیوی استاندارد این رفتار رو ذاتاً نداره (کلیک روی
       گزینه‌ی از‌قبل‌تیک‌خورده هیچ کاری نمی‌کنه)، با `mousedown` وضعیت
       *قبل از* کلیک ذخیره می‌شه، بعد توی `click` (که بعد از اعمال‌شدن
       رفتار پیش‌فرض مرورگر اجرا می‌شه) اگه قبلاً تیک‌خورده بوده، دستی
       `checked=false` می‌کنیم. */
    const pbcCropWidthInput = document.getElementById('pbcShopImagesCropWidth');
    const pbcCropHeightInput = document.getElementById('pbcShopImagesCropHeight');
    document.querySelectorAll('input[name="pbcShopImagesCropRadio"]').forEach(function (radio) {
        radio.addEventListener('mousedown', function () {
            this._pbcWasChecked = this.checked;
        });
        radio.addEventListener('click', function () {
            if (this._pbcWasChecked) {
                this.checked = false;
                draft.shop_images_crop_mode = '';
                pbcCropWidthInput.disabled = true;
                pbcCropHeightInput.disabled = true;
                return;
            }
            draft.shop_images_crop_mode = this.value;
            const isCustom = this.value === 'custom';
            pbcCropWidthInput.disabled = !isCustom;
            pbcCropHeightInput.disabled = !isCustom;
        });
    });
    pbcCropWidthInput.addEventListener('input', function () {
        draft.shop_images_crop_ratio_width = Number(this.value) || 1;
    });
    pbcCropHeightInput.addEventListener('input', function () {
        draft.shop_images_crop_ratio_height = Number(this.value) || 1;
    });
    // پیش‌نمایش زنده (draft قبلاً توسط هندلرهای بالا به‌روز شده)
    document.querySelectorAll('input[name="pbcShopImagesCropRadio"]').forEach(r => r.addEventListener('click', () => setTimeout(sendShopImagesPreview, 0)));
    [pbcCropWidthInput, pbcCropHeightInput].forEach(el => el.addEventListener('input', () => setTimeout(sendShopImagesPreview, 0)));

    /* ───────────── «فروشگاه ‹ تسویه حساب» ───────────── */
    wireTextGridDropdown('pbcShopCheckoutCompanyBtn', 'pbcShopCheckoutCompanyMenu', 'pbcShopCheckoutCompanyBtnLabel', 'shop-checkout-company', 'shop_checkout_field_company');
    wireTextGridDropdown('pbcShopCheckoutAddress2Btn', 'pbcShopCheckoutAddress2Menu', 'pbcShopCheckoutAddress2BtnLabel', 'shop-checkout-address2', 'shop_checkout_field_address2');
    wireTextGridDropdown('pbcShopCheckoutPhoneBtn', 'pbcShopCheckoutPhoneMenu', 'pbcShopCheckoutPhoneBtnLabel', 'shop-checkout-phone', 'shop_checkout_field_phone');
    document.getElementById('pbcShopCheckoutHighlightRequired').addEventListener('change', function () {
        draft.shop_checkout_highlight_required = this.checked;
    });
    // «سیاست حفظ حریم خصوصی صفحه»/«شرایط و ضوابط صفحه»: عیناً همون
    // renderPatternOptionsJs()ی «الگوی دلخواه»/«محتوای کشویی» — چون این
    // دو select استاتیک/غیرِ‌repeater هستن، محتواشون یک‌بار موقع لود
    // پر می‌شه (نه هر بار render مجدد یک آیتم).
    const pbcCheckoutPrivacyPageSelect = document.getElementById('pbcShopCheckoutPrivacyPage');
    pbcCheckoutPrivacyPageSelect.innerHTML = renderPatternOptionsJs(draft.shop_checkout_privacy_page);
    pbcCheckoutPrivacyPageSelect.addEventListener('change', function () {
        draft.shop_checkout_privacy_page = this.value;
        setTimeout(sendShopCheckoutPreview, 0);
    });
    const pbcCheckoutTermsPageSelect = document.getElementById('pbcShopCheckoutTermsPage');
    pbcCheckoutTermsPageSelect.innerHTML = renderPatternOptionsJs(draft.shop_checkout_terms_page);
    pbcCheckoutTermsPageSelect.addEventListener('change', function () {
        draft.shop_checkout_terms_page = this.value;
        setTimeout(sendShopCheckoutPreview, 0);
    });
    document.getElementById('pbcShopCheckoutPrivacyText').addEventListener('input', function () {
        draft.shop_checkout_privacy_text = this.value;
    });
    document.getElementById('pbcShopCheckoutTermsText').addEventListener('input', function () {
        draft.shop_checkout_terms_text = this.value;
    });

    /* ═════════════════════ «هویت سایت» (Capture277) ═════════════════════
       عنوان/معرفی: input های ساده. نمادک سایت: عیناً همون
       `wireImageUploadField` + الگوی پیش‌نمایش/حذفِ «سربرگ ‹ لوگو» —
       با یک تفاوت: برچسب دکمه‌ی انتخاب («انتخاب آیکون سایت» ↔ «تغییر
       تصویر») طبق تصریح دقیق کاربر با وجود/عدم‌وجود تصویر عوض می‌شه.
       ⚠️ به‌روزرسانی (۲۰۲۶-۱۰-۰۴): این کامنت قبلاً می‌گفت این فیلدها
       «بدون sendPreview»ان چون هیچ اثر واقعی روی سایت ندارن — این دیگه
       درست نیست؛ از کامیت ۷e62d1d (۲۰۲۶-۰۹-۳۰) هر سه فیلد (عنوان/معرفی/
       آیکون) اثر واقعی روی سایت منتشرشده دارن (`<title>`, `.bs-tagline`,
       favicon) و `sendSiteIdentityPreview()` پایین همین فایل پیش‌نمایش
       زنده‌شون رو می‌فرسته. */
    document.getElementById('pbcSiteIdentityTitle').addEventListener('input', function () {
        draft.site_identity_title = this.value;
    });
    document.getElementById('pbcSiteIdentityTagline').addEventListener('input', function () {
        draft.site_identity_tagline = this.value;
    });
    function syncSiteIdentityIconPreview(val) {
        const wrap = document.getElementById('pbcSiteIdentityIconPreview');
        const img = document.getElementById('pbcSiteIdentityIconPreviewImg');
        const pickBtn = document.getElementById('pbcSiteIdentityIconPick');
        if (val) { img.src = val; wrap.style.display = ''; pickBtn.textContent = 'تغییر تصویر'; }
        else { wrap.style.display = 'none'; pickBtn.textContent = 'انتخاب آیکون سایت'; }
    }
    wireImageUploadField('pbcSiteIdentityIconPick', 'pbcSiteIdentityIconFile', 'pbcSiteIdentityIconUrl', 'site_identity_icon', syncSiteIdentityIconPreview);
    document.getElementById('pbcSiteIdentityIconRemove').addEventListener('click', () => {
        document.getElementById('pbcSiteIdentityIconUrl').value = '';
        draft.site_identity_icon = '';
        syncSiteIdentityIconPreview('');
    });

    // 🐛 رفع‌شده (commit جدا، قبل از جداسازی زیر): initMenusSection حالا
    // menusApiFetch/menusApiErrorMessage را return می‌کند — این دو قبلاً برای
    // بخش «ابزارک‌ها» export نشده بودن (ر.ک. sections/menus.js).
    const { menusApiFetch, menusApiErrorMessage } = initMenusSection({ iframe, showPage, openIconPicker });

    // طبق قانون ۴.۱۰ RULES.md — بخش «ابزارک‌ها» به یک ماژول مستقل منتقل شده
    // (نقشه‌ی کامل فایل‌های این بخش بالای resources/js/bootstrap-customizer/sections/widgets.js).
    initWidgetsSection({
        menusApiFetch, menusApiErrorMessage, escapeHtml, sendPreview, showPage,
        openIconPicker, renderPatternOptionsJs, gseOpen, widgetsGseTargetKey,
        gseWidgetInstances, gseDeepMerge, gseDefaultData, gseNormalizeStyleData,
    });

    /* ═════════════════════ خط سوم «طرح‌بندی» — عرض سایت/موبایل/تبلت + دو سوییچ ═════════════════════
       فقط انتخاب/ذخیره — اعمال واقعی این عددها روی breakpoint های CSS
       سایت قدم بعدی است. */
    function wireWidthPair(numId, rangeId, field) {
        const num = document.getElementById(numId);
        const range = document.getElementById(rangeId);
        // طبق درخواست صریح کاربر: باکس عدد همیشه خالی نمایش داده بشه —
        // حتی وقتی مقدار واقعی (پیش‌فرض یا قبلاً ذخیره‌شده) در
        // draft[field] موجوده؛ فقط نمایشه، مقدار واقعی دست‌نخورده
        // می‌مونه و همون‌طور توی «انتشار» ارسال می‌شه. میله‌ی لغزنده
        // (که همیشه یک موقعیت واقعی داره، نمی‌تونه «خالی» باشه) موقعیت
        // درست رو نشون می‌ده.
        num.value = '';
        range.value = draft[field];
        num.addEventListener('input', () => {
            if (num.value === '') return; // خالی‌کردن دستی = «همون مقدار قبلی/پیش‌فرض بمونه»
            draft[field] = +num.value;
            range.value = draft[field];
        });
        range.addEventListener('input', () => {
            draft[field] = +range.value;
            num.value = range.value;
        });
    }
    wireWidthPair('pbcSiteWidthNum', 'pbcSiteWidthRange', 'site_width');
    wireWidthPair('pbcMobileWidthNum', 'pbcMobileWidthRange', 'mobile_width');
    wireWidthPair('pbcTabletWidthNum', 'pbcTabletWidthRange', 'tablet_width');

    function wireBoolGroup(groupId, field) {
        const group = document.getElementById(groupId);
        const buttons = group.querySelectorAll('button');
        buttons.forEach(btn => btn.classList.toggle('active', (btn.dataset.val === '1') === !!draft[field]));
        buttons.forEach(btn => {
            btn.addEventListener('click', () => {
                draft[field] = btn.dataset.val === '1';
                buttons.forEach(b => b.classList.toggle('active', b === btn));
            });
        });
    }
    wireBoolGroup('pbcDisableResponsiveGroup', 'disable_responsive');
    wireBoolGroup('pbcStickySidebarGroup', 'sticky_sidebar');
    // پیش‌نمایش زنده‌ی «عرض سایت» / «نوار کناری چسبان» / «غیرفعال‌سازی واکنشگرا»
    function sendLayoutExtrasPreview() {
        sendPreview('layout_extras', { siteWidth: draft.site_width, stickySidebar: draft.sticky_sidebar, disableResponsive: draft.disable_responsive });
    }
    ['pbcSiteWidthNum', 'pbcSiteWidthRange'].forEach(id => document.getElementById(id).addEventListener('input', () => setTimeout(sendLayoutExtrasPreview, 0)));
    ['pbcDisableResponsiveGroup', 'pbcStickySidebarGroup'].forEach(id => document.getElementById(id).addEventListener('click', () => setTimeout(sendLayoutExtrasPreview, 0)));

    /* ═════════════════════ «عمومی ‹ بارگذاری صفحه» (Capture #196/#197) ═════════════════════
       سوییچ اصلی نمایش/عدم‌نمایش بقیه‌ی فیلدها رو کنترل می‌کنه؛ فیلد
       «تصویر» فقط وقتی «نوع» روی «تصویر»ه نشون داده می‌شه. */
    const pageLoadingFields = document.getElementById('pbcPageLoadingFields');
    const pageLoadingEnabled = document.getElementById('pbcPageLoadingEnabled');
    pageLoadingFields.style.display = draft.page_loading_enabled ? '' : 'none';
    pageLoadingEnabled.addEventListener('change', function () {
        draft.page_loading_enabled = this.checked;
        pageLoadingFields.style.display = this.checked ? '' : 'none';
    });

    document.getElementById('pbcPageLoadingEffect').addEventListener('change', function () {
        draft.page_loading_effect = this.value;
    });

    const pageLoadingImageField = document.getElementById('pbcPageLoadingImageField');
    document.getElementById('pbcPageLoadingType').addEventListener('change', function () {
        draft.page_loading_type = this.value;
        pageLoadingImageField.style.display = this.value === 'image' ? '' : 'none';
    });

    // این صفحه‌ی مستقل media picker واقعی آرت‌منتور رو نداره (همون
    // محدودیت مستندشده‌ی فیلد «تصویر پس‌زمینه»‌ی پاپ‌آپ GSE) — «بارگذاری»
    // یک <input type=file> واقعی رو باز می‌کنه و فایل رو با FileReader به
    // data-URI تبدیل می‌کنه، بدون نیاز به endpoint سرور جدید. برای
    // گرافیک‌های کوچیک (اسپینر/آیکون/لوگو) کاملاً کاربردیه. یک تابع
    // عمومی، به‌جای تکرار همین ۳ رویداد برای هر فیلد آپلود جدا.
    // سقف تصویر بارگذاری‌شده (data-URI) — ستون settings.value از نوع TEXT است؛ بزرگ‌تر از این رد می‌شود و راهنما نمایش داده می‌شود
    const PBC_MAX_DATA_URI = 45000;
    function pbcImageTooBig(dataUri) {
        if (String(dataUri).length <= PBC_MAX_DATA_URI) return false;
        alert('حجم تصویر بیش از حد مجاز است (حداکثر حدود ۳۰ کیلوبایت). تصویر کوچک‌تر انتخاب کنید یا آدرس مستقیم تصویر را در کادر آدرس بگذارید.');
        return true;
    }
    function wireImageUploadField(pickId, fileId, urlId, draftKey, onChange) {
        const urlEl = document.getElementById(urlId);
        const fileEl = document.getElementById(fileId);
        urlEl.addEventListener('input', () => { draft[draftKey] = urlEl.value; if (onChange) onChange(urlEl.value); });
        // 🐛 اگه کاربر بخواد همون فایل قبلی رو دوباره انتخاب کنه (یا فایلی با
        // همون مسیر، مثلاً بعد از ویرایش و ذخیره‌ی دوباره با همون اسم)،
        // مرورگرها رویداد change رو دوباره fire نمی‌کنن چون از نظر خودِ
        // input هیچی عوض نشده — نتیجه: «جایگزین کردن» عملاً کار نمی‌کرد.
        // ریست کردن value درست قبل از باز کردن دیالوگ، این تشخیص رو
        // همیشه از نو مجبور می‌کنه.
        document.getElementById(pickId).addEventListener('click', () => { fileEl.value = ''; fileEl.click(); });
        fileEl.addEventListener('change', function () {
            const file = this.files && this.files[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = () => {
                if (pbcImageTooBig(reader.result)) { fileEl.value = ''; return; }
                urlEl.value = reader.result;
                draft[draftKey] = reader.result;
                if (onChange) onChange(reader.result);
            };
            reader.readAsDataURL(file);
        });
    }
    // پیش‌نمایش زنده‌ی «بارگذاری صفحه» (نمایش کوتاه پوشش + افکت خروج)
    function sendPageLoadingPreview() {
        sendPreview('page_loading', { enabled: draft.page_loading_enabled, effect: draft.page_loading_effect, type: draft.page_loading_type, image: draft.page_loading_image });
    }
    pageLoadingEnabled.addEventListener('change', () => setTimeout(sendPageLoadingPreview, 0));
    document.getElementById('pbcPageLoadingEffect').addEventListener('change', () => setTimeout(sendPageLoadingPreview, 0));
    document.getElementById('pbcPageLoadingType').addEventListener('change', () => setTimeout(sendPageLoadingPreview, 0));
    wireImageUploadField('pbcPageLoadingImagePick', 'pbcPageLoadingImageFile', 'pbcPageLoadingImageUrl', 'page_loading_image', () => sendPageLoadingPreview());

    /* ═════════════════════ «عمومی ‹ صفحه خطا ۴۰۴» (Capture #198) ═════════════════════
       برخلاف بقیه‌ی این پنل، این دو فیلد واقعاً به errors/404.blade.php
       همین قالب وصلن (نه فقط UI+ذخیره). */
    document.getElementById('pbc404Description').addEventListener('input', function () {
        draft.page_404_description = this.value;
        sendPreview('page_404_description', this.value);
    });
    document.getElementById('pbc404ButtonText').addEventListener('input', function () {
        draft.page_404_button_text = this.value;
        sendPreview('page_404_button_text', this.value);
    });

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

    /* ═════════════════════ «عمومی ‹ ماوس جادویی» — «شکل اولیه» ═════════════════════
       فقط دراپ‌داون + ذخیره؛ محتوای اختصاصی هر ۷ نوع هنوز مشخص نشده، پس
       با انتخاب هر نوعی (غیر از غیرفعال) یک یادداشت صادقانه نمایش داده
       می‌شه، نه یک پنجره‌ی جعلی. */
    const magicMouseNote = document.getElementById('pbcMagicMouseNote');
    const magicMousePanels = Object.fromEntries(
        [1, 2, 3, 4, 5, 6, 7].map(n => ['type-' + n, document.getElementById('pbcMagicMouseType' + n + 'Panel')])
    );
    document.getElementById('pbcMagicMouseType').addEventListener('change', function () {
        draft.magic_mouse_type = this.value;
        Object.entries(magicMousePanels).forEach(([key, el]) => { el.style.display = this.value === key ? '' : 'none'; });
        magicMouseNote.style.display = (this.value === 'disabled' || magicMousePanels[this.value]) ? 'none' : '';
    });

    /* ───────────── «ماوس جادویی ‹ نوع ۱» ───────────── */
    document.getElementById('pbcMm1HideDefaultCursor').addEventListener('change', function () {
        draft.mm1_hide_default_cursor = this.checked;
    });
    document.getElementById('pbcMm1InverseColor').addEventListener('change', function () {
        draft.mm1_inverse_color = this.checked;
    });
    document.querySelectorAll('[data-mm1-element]').forEach(el => {
        el.addEventListener('change', () => {
            draft.mm1_elements = Array.from(document.querySelectorAll('[data-mm1-element]:checked')).map(e => e.dataset.mm1Element);
        });
    });
    document.getElementById('pbcMm1OuterCircleEnabled').addEventListener('change', function () {
        draft.mm1_outer_circle_enabled = this.checked;
    });
    document.getElementById('pbcMm1InnerRingEnabled').addEventListener('change', function () {
        draft.mm1_inner_ring_enabled = this.checked;
    });
    document.getElementById('pbcMm1HoverEnabled').addEventListener('change', function () {
        draft.mm1_hover_enabled = this.checked;
    });
    // باکس‌های رنگ اختیاری (بدون مقدار پیش‌فرض) — همون colorPicker
    // singleton موجود، با opaque:false (چون این رنگ‌ها می‌تونن شفافیت هم
    // داشته باشن، مثل رنگ‌های پاپ‌آپ GSE) + الگوی شطرنجیِ «هیچ رنگی ست
    // نشده» به‌جای پرشدگی تخت.
    function wireOptionalColorSwatch(swatchId, draftKey) {
        const swatchEl = document.getElementById(swatchId);
        if (!swatchEl) return; // نوع‌هایی مثل «نوع ۴» (بدون رنگ) یا «نوع ۷» (فقط رنگ ۱) این باکس رو اصلاً ندارن
        function applyStyle(value) {
            if (value) {
                swatchEl.style.backgroundImage = 'none';
                swatchEl.style.backgroundColor = value;
            } else {
                swatchEl.style.backgroundColor = 'transparent';
                swatchEl.style.backgroundImage = 'repeating-conic-gradient(#4a4a4a 0% 25%, #2a2a2a 0% 50%)';
                swatchEl.style.backgroundSize = '10px 10px';
            }
        }
        applyStyle(draft[draftKey]);
        swatchEl.addEventListener('click', () => {
            colorPicker.open(swatchEl, draft[draftKey] || '', false, (val) => {
                draft[draftKey] = val;
                applyStyle(val);
            });
        });
    }
    wireOptionalColorSwatch('pbcMm1InnerRingColor', 'mm1_inner_ring_color');
    wireOptionalColorSwatch('pbcMm1OuterCircleColor', 'mm1_outer_circle_color');
    wireOptionalColorSwatch('pbcMm1HoverColor', 'mm1_hover_color');

    /* ───────────── «ماوس جادویی ‹ نوع ۲/نوع ۳» — عیناً همون ۳ فیلد ───────────── */
    [2, 3, 4, 5, 6, 7].forEach(n => {
        document.getElementById('pbcMm' + n + 'HideDefaultCursor').addEventListener('change', function () {
            draft['mm' + n + '_hide_default_cursor'] = this.checked;
        });
        // نوع۴ (بدون رنگ) و نوع۷ (فقط رنگ ۱) این باکس‌ها رو ندارن —
        // wireOptionalColorSwatch خودش وقتی عنصر پیدا نشه بی‌صدا رد می‌شه.
        wireOptionalColorSwatch('pbcMm' + n + 'Color1', 'mm' + n + '_color_1');
        wireOptionalColorSwatch('pbcMm' + n + 'Color2', 'mm' + n + '_color_2');
    });

    /* ───────────── «عمومی ‹ پیغام کوکی» ─────────────
       🐛 قبلاً دو listener جدا روی همین select بودن — یکی اینجا (فقط
       toggle یادداشت صادقانه)، یکی اشتباهاً وسط بلوک «بارگذاری صفحه»
       (فقط sendPreview) — احتمالاً از یک راند قدیمی‌تر «پیش‌نمایش زنده
       برای فیلدهای قبلی» که listener این‌جا رو ندید و یک کپی جدید
       ساخت. هر دو ادغام شدن تو همین یک listener. */
    const cookieNoticeNote = document.getElementById('pbcCookieNoticeNote');
    document.getElementById('pbcCookieNoticePosition').addEventListener('change', function () {
        draft.cookie_notice_position = this.value;
        cookieNoticeNote.style.display = this.value === 'disabled' ? 'none' : '';
        sendPreview('cookie_notice', { position: this.value });
    });

    /* ───────────── «عمومی ‹ کدهای دلخواه» — ۴ فیلد جدا از «CSS اضافی» ─────────────
       فقط «کد CSS دلخواه» پیش‌نمایش زنده می‌گیره — CSS همیشه امن و
       بی‌ضرره برای اجرای مکرر روی هر keystroke (فقط جایگزینی یک تگ
       <style>). «کد JS دلخواه»/«قبل از بسته‌شدن head/body» عمداً پیش‌نمایش
       زنده نگرفتن: اجرای مکرر و تکراری اسکریپت دلخواه (یا تزریق HTML
       خام) روی هر keystroke می‌تونه اثرات جانبی جمع‌شونده/غیرقابل‌برگشت
       داشته باشه (event listener تکراری، بار جاوااسکریپت چندباره) —
       برخلاف CSS که هر بار کامل جایگزین می‌شه بدون اثر جانبی. */
    let customCodesCssDebounceTimer = null;
    [
        ['pbcCustomCodesCss', 'custom_codes_css'],
        ['pbcCustomCodesJs', 'custom_codes_js'],
        ['pbcCustomCodesBeforeHead', 'custom_codes_before_head'],
        ['pbcCustomCodesBeforeBody', 'custom_codes_before_body'],
    ].forEach(([elId, key]) => {
        document.getElementById(elId).addEventListener('input', function () {
            draft[key] = this.value;
            if (key === 'custom_codes_css') {
                clearTimeout(customCodesCssDebounceTimer);
                customCodesCssDebounceTimer = setTimeout(() => sendPreview('custom_codes_css', this.value), 250);
            }
        });
    });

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

    /* ───────────── «عمومی ‹ سرعت و عملکرد» ───────────── */
    document.querySelectorAll('[data-speed-delay-toggle]').forEach(el => {
        el.addEventListener('change', function () {
            draft['speed_delay_' + this.dataset.speedDelayToggle] = this.checked;
        });
    });
    document.getElementById('pbcSpeedCacheWidgetsEnabled').addEventListener('change', function () {
        draft.speed_cache_widgets_enabled = this.checked;
    });

    /* ───────────── «تایپوگرافی» ─────────────
       دو کارت «افزودن» (بارگذاری فونت دلخواه / افزودن فونت به ویرایشگر
       وردپرس) — هرکدوم یک آیتم تکی (نه یک repeater چندتایی، چون عکس
       مرجع فقط یک کارتِ «در حال افزودن» رو نشون می‌ده، نه لیستی از
       فونت‌های قبلاً اضافه‌شده). دکمه‌ی «+ افزودن» کارت رو باز می‌کنه؛
       «✕» مقادیر رو پاک و کارت رو می‌بنده؛ «▲» فقط بدنه رو جمع/باز
       می‌کنه (دیتا دست‌نخورده می‌مونه). آیکون‌های «⧉ کپی»/«☰ جابه‌جایی»
       صرفاً تزئینی‌ان (چون با یک آیتم تکی، کپی/ری‌اردر معنی نداره) —
       طبق عکس مرجع نگه داشته شدن ولی به هیچ رفتاری وصل نیستن. */
    function wireFontAddCard(addBtnId, cardId, bodyId, closeId, collapseId, fields) {
        const addBtn = document.getElementById(addBtnId);
        const card = document.getElementById(cardId);
        const body = document.getElementById(bodyId);
        addBtn.addEventListener('click', () => {
            card.style.display = card.style.display === 'none' ? '' : 'none';
        });
        document.getElementById(closeId).addEventListener('click', () => {
            fields.forEach(f => {
                const el = document.getElementById(f.id);
                el.value = '';
                draft[f.key] = '';
            });
            card.style.display = 'none';
        });
        document.getElementById(collapseId).addEventListener('click', function () {
            const collapsed = body.style.display === 'none';
            body.style.display = collapsed ? '' : 'none';
            this.querySelector('i').classList.toggle('fa-chevron-up', collapsed);
            this.querySelector('i').classList.toggle('fa-chevron-down', !collapsed);
        });
    }
    wireFontAddCard('pbcTypoAddCustomFontBtn', 'pbcTypoCustomFontCard', 'pbcTypoCustomFontBody', 'pbcTypoCustomFontClose', 'pbcTypoCustomFontCollapse', [
        { id: 'pbcTypoFontName', key: 'typo_custom_font_name' },
        { id: 'pbcTypoFontOtfUrl', key: 'typo_custom_font_otf' },
        { id: 'pbcTypoFontTtfUrl', key: 'typo_custom_font_ttf' },
        { id: 'pbcTypoFontWoffUrl', key: 'typo_custom_font_woff' },
        { id: 'pbcTypoFontWoff2Url', key: 'typo_custom_font_woff2' },
        { id: 'pbcTypoFontSvgUrl', key: 'typo_custom_font_svg' },
    ]);
    wireFontAddCard('pbcTypoAddWpFontBtn', 'pbcTypoWpFontCard', 'pbcTypoWpFontBody', 'pbcTypoWpFontClose', 'pbcTypoWpFontCollapse', [
        { id: 'pbcTypoWpFontFamily', key: 'typo_wp_editor_font_family' },
    ]);
    document.getElementById('pbcTypoFontName').addEventListener('input', function () { draft.typo_custom_font_name = this.value; });
    document.getElementById('pbcTypoWpFontFamily').addEventListener('input', function () { draft.typo_wp_editor_font_family = this.value; });
    wireImageUploadField('pbcTypoFontOtfPick', 'pbcTypoFontOtfFile', 'pbcTypoFontOtfUrl', 'typo_custom_font_otf');
    wireImageUploadField('pbcTypoFontTtfPick', 'pbcTypoFontTtfFile', 'pbcTypoFontTtfUrl', 'typo_custom_font_ttf');
    wireImageUploadField('pbcTypoFontWoffPick', 'pbcTypoFontWoffFile', 'pbcTypoFontWoffUrl', 'typo_custom_font_woff');
    wireImageUploadField('pbcTypoFontWoff2Pick', 'pbcTypoFontWoff2File', 'pbcTypoFontWoff2Url', 'typo_custom_font_woff2');
    wireImageUploadField('pbcTypoFontSvgPick', 'pbcTypoFontSvgFile', 'pbcTypoFontSvgUrl', 'typo_custom_font_svg');
    document.getElementById('pbcTypoDisableGoogleFonts').addEventListener('change', function () {
        draft.typo_disable_google_fonts = this.checked;
    });

    /* ───────────── «سربرگ ‹ لوگو» ─────────────
       کل رفتار این بخش در bootstrap-customizer/sections/header-logo.js. */
    initHeaderLogoSection({ draft, sendPreview, wireImageUploadField });

    /* ───────────── «سربرگ ‹ سربرگ (الگوی دلخواه)» ─────────────
       کل رفتار این بخش در bootstrap-customizer/sections/header-pattern.js. */
    initHeaderPatternSection({ draft, sendPreview });
    // «پاورقی ‹ پاورقی (الگوی دلخواه)» — طبق قانون ۴.۱۰ RULES.md در sections/footer-pattern.js (همین نقطه)
    initFooterPatternSection({ draft });

    /* ───────────── «سربرگ ‹ سربرگ (چسبان)» (Capture245) ─────────────
       طبق قانون ۴.۱۰ RULES.md — sections/header-sticky.js (همین نقطه، همون ترتیب). */
    initHeaderStickySection({ draft });

    /* ───────────── «سربرگ ‹ سربرگ (موبایل)» (Capture98) ───────────── */
    function wirePillToggle(id, field) {
        document.getElementById(id).addEventListener('click', function () {
            const active = !this.classList.contains('is-active');
            this.classList.toggle('is-active', active);
            this.textContent = active ? 'فعال' : 'غیرفعال';
            draft[field] = active;
        });
    }
    // طبق قانون ۴.۱۰ RULES.md — sections/header-mobile.js (همین نقطه، همون ترتیب listenerها)
    initHeaderMobileSection({ draft, sendPreview, wirePillToggle });

    /* ───────────── «سربرگ ‹ سربرگ (تنظیمات بیشتر)» (Capture99) ───────────── */
    // طبق قانون ۴.۱۰ RULES.md — sections/header-extra.js (همین نقطه، همون ترتیب listenerها)
    initHeaderExtraSection({ draft, wirePillToggle, openIconPicker });

    /* ───────────── «سربرگ ‹ ثابت (ناوبری موبایل)» (Capture100/101/102) ─────────────
       دو repeater مستقل، هر دو عیناً همون معماری `#pbcSocialList»
       (رندر/درگ/دلگیشن جدا، چون شکل آیتم‌هاشون فرق داره): «موارد»
       (عنوان+نوع(آیکون/تصویر)+آیکون‌یا‌تصویر+لینک+زبانه‌جدید) و
       «منوهای داخلی» (فقط عنوان+لینک). */
    // طبق قانون ۴.۱۰ RULES.md — sections/header-mobile-nav.js (همین نقطه، همون ترتیب listenerها)
    initHeaderMobileNavSection({ draft, wirePillToggle });
    // پیش‌نمایش زنده‌ی «تنظیمات صفحه خانه»: صفحه اصلی با مقادیر پیش‌نویس (بدون ذخیره) دوباره بارگذاری می‌شود
    ['change', 'click'].forEach(ev => document.querySelector('[data-page="home-settings"]').addEventListener(ev, () => setTimeout(() => {
        iframe.src = '/?bs_pv_display=' + encodeURIComponent(draft.home_display || 'static-page') + '&bs_pv_front=' + encodeURIComponent(draft.home_front_page || '');
    }, 200)));
    // پیش‌نمایش زنده‌ی «هویت سایت»
    function sendSiteIdentityPreview() {
        sendPreview('site_identity', { title: draft.site_identity_title, tagline: draft.site_identity_tagline, icon: draft.site_identity_icon });
    }
    ['click', 'input', 'change'].forEach(ev => document.querySelector('[data-page="site-identity"]').addEventListener(ev, () => setTimeout(sendSiteIdentityPreview, 200)));
    // پیش‌نمایش زنده‌ی «عنوان و راهنمای مسیر»: نوار + ذرات طبق قانون ۴.۱۰ RULES.md در sections/header-title-breadcrumb.js
    // (همین نقطه)؛ جداکننده (بخش جدای «عنوان و راهنمای مسیر (جداکننده)») درست پایینش.
    initHeaderTitleBreadcrumbLivePreview({ draft, sendPreview });
    // جداکننده: طبق قانون ۴.۱۰ RULES.md در sections/header-title-breadcrumb-divider.js (همین نقطه)
    initHeaderTitleDividerLivePreview({ draft, sendPreview });
    // پیش‌نمایش زنده‌ی «پاورقی ‹ ابزارک‌ها ‹ ذرات» — sections/footer-widgets.js (همین نقطه)
    initFooterWidgetsLivePreview({ draft, sendPreview });
    // پیش‌نمایش زنده‌ی «پاورقی ‹ پاورقی (جداکننده)» — sections/footer-divider.js (همین نقطه)
    initFooterDividerLivePreview({ draft, sendPreview });
    // پیش‌نمایش زنده‌ی «تنظیمات بیشتر سربرگ»: افکت‌های منو + بنر — sections/header-extra.js (همین نقطه)
    initHeaderExtraLivePreview({ draft, sendPreview });
    // پیش‌نمایش زنده‌ی «الگوی دلخواه» پاورقی — sections/footer-pattern.js (همین نقطه؛ سربرگ: sections/header-pattern.js)
    initFooterPatternLivePreview({ sendPreview });
    // پیش‌نمایش زنده‌ی «ثابت (ناوبری موبایل)» + دو repeater «موارد»/«منوهای داخلی» — sections/header-mobile-nav.js (همین نقطه)
    initHeaderMobileNavPreviewAndLists({ draft, sendPreview, wireWidthPair, openIconPicker, escapeHtml, pbcImageTooBig });

    /* ───────────── انتخاب‌گر عمومی کتابخانه‌ی آیکون (Font Awesome) ─────────────
       طبق درخواست صریح کاربر — عیناً همون FA_ICONS/فیلتر/دسته‌بندیِ
       انتخاب‌گر واقعی آیکون ArtMentor (نه لیست کوچیک ۱۵تایی قبلی)،
       پورت‌شده به یک اورلی تمام‌صفحه‌ی وانیلا (همون اسکلت بصری
       `#gseOverlay`: زمینه‌ی تیره + کارت سفید گردگوشه). یک نمونه‌ی
       مشترک برای کل صفحه (نه هر آیتم جدا)، چون فقط همیشه یکی هم‌زمان
       باز می‌مونه. */
    const iconPickerOverlay = document.getElementById('pbcIconPickerOverlay');
    const iconPickerSearch = document.getElementById('pbcIconPickerSearch');
    const iconPickerChips = document.getElementById('pbcIconPickerChips');
    const iconPickerGrid = document.getElementById('pbcIconPickerGrid');
    makeDraggable(iconPickerOverlay.querySelector('.pbc-icon-picker-header'), iconPickerOverlay.querySelector('.pbc-icon-picker-card'));
    let iconPickerState = { category: 'all', onSelect: null };
    function filteredFaIcons() {
        const q = (iconPickerSearch.value || '').toLowerCase().trim();
        return FA_ICONS.filter(ic => {
            if (iconPickerState.category !== 'all' && ic.cat !== iconPickerState.category) return false;
            if (q && !ic.name.includes(q) && !ic.cls.includes(q)) return false;
            return true;
        });
    }
    function renderIconPickerGrid() {
        const list = filteredFaIcons();
        iconPickerGrid.innerHTML = list.length === 0
            ? `<div style="text-align:center;padding:48px 0;color:#6b7686;grid-column:1/-1">آیکونی یافت نشد</div>`
            : list.map(ic => `
                <button type="button" title="${escapeHtml(ic.cls)}" data-icon-pick="${escapeHtml(ic.cls)}">
                    <i class="${ic.cls}"></i>
                    <span>${escapeHtml(ic.name)}</span>
                </button>`).join('');
    }
    function renderIconPickerChips() {
        iconPickerChips.innerHTML = FA_ICON_CATEGORIES.map(cat =>
            `<button type="button" class="${iconPickerState.category === cat.id ? 'active' : ''}" data-icon-cat="${cat.id}">${cat.label}</button>`
        ).join('');
    }
    function openIconPicker(onSelect) {
        iconPickerState = { category: 'all', onSelect };
        iconPickerSearch.value = '';
        renderIconPickerChips();
        renderIconPickerGrid();
        iconPickerOverlay.classList.add('is-open');
        iconPickerSearch.focus();
    }
    function closeIconPicker() {
        iconPickerOverlay.classList.remove('is-open');
        iconPickerState.onSelect = null;
    }
    iconPickerSearch.addEventListener('input', renderIconPickerGrid);
    iconPickerChips.addEventListener('click', function (e) {
        const btn = e.target.closest('[data-icon-cat]');
        if (!btn) return;
        iconPickerState.category = btn.dataset.iconCat;
        renderIconPickerChips();
        renderIconPickerGrid();
    });
    iconPickerGrid.addEventListener('click', function (e) {
        const btn = e.target.closest('[data-icon-pick]');
        if (!btn || !iconPickerState.onSelect) return;
        iconPickerState.onSelect(btn.dataset.iconPick);
        closeIconPicker();
    });
    document.getElementById('pbcIconPickerClose').addEventListener('click', closeIconPicker);
    iconPickerOverlay.addEventListener('click', function (e) { if (e.target === iconPickerOverlay) closeIconPicker(); });
    window.addEventListener('keydown', function (e) { if (e.key === 'Escape' && iconPickerOverlay.classList.contains('is-open')) closeIconPicker(); });

    /* ───────────── «سربرگ ‹ شبکه‌های اجتماعی» ─────────────
       کل رفتار این بخش در bootstrap-customizer/sections/header-social.js. */
    initHeaderSocialSection({ draft, sendPreview, openIconPicker, escapeHtml, pbcImageTooBig });

    /* ───────────── «تنظیمات صفحه خانه» (Capture163) ───────────── */
    document.querySelectorAll('input[name="pbcHomeDisplayRadio"]').forEach(radio => {
        radio.addEventListener('change', function () {
            draft.home_display = this.value;
            document.getElementById('pbcHomeStaticFields').style.display = this.value === 'static-page' ? '' : 'none';
        });
    });
    document.getElementById('pbcHomeFrontPageSelect').addEventListener('change', function () { draft.home_front_page = this.value; });
    document.getElementById('pbcHomePostsPageSelect').addEventListener('change', function () { draft.home_posts_page = this.value; });

    /* ───────────── «سربرگ ‹ نوار بالا» — سه ناحیه‌ی مستقل (چپ/وسط/راست) ─────────────
       عمداً به‌جای کپی سه‌باره‌ی منطق repeater «شبکه‌های اجتماعی»، یک
       factory عمومی نوشته شد — چون آیتم‌های این‌جا خیلی ساده‌ترن (فقط
       `{id, type}`، بدون آیکون/تصویر/عنوان جدا)، ولی رفتار repeater
       (افزودن/حذف/کپی/جمع‌کردن/درگ) عیناً همونه. */
    // مقدار پیش‌فرض فیلدهای اختصاصیِ المان «لوگو» (Capture مربوط به «حالت
    // انتخاب منو» — طبق تصریح کاربر، هر نوع المان توضیح/فیلدهای مجزای
    // خودش رو داره؛ فعلاً فقط «لوگو» مشخص شده، بقیه در ادامه میان).
    function defaultLogoFields() {
        return {
            size: { value: '', unit: 'px' },
            stickySize: { value: '', unit: 'px' },
            slogan: '',
            visibility: 'default',
            stickyVisibility: 'default',
            gap: { top: '', right: '', bottom: '', left: '', unit: 'px', linked: true },
        };
    }
    // مقدار پیش‌فرض فیلدهای اختصاصیِ المان «منو» — عیناً همون سادگی
    // `defaultLogoFields()`: روی هر آیتمی (نه فقط نوع «منو») spread
    // می‌شه، داده‌ی بلااستفاده برای بقیه‌ی انواع بی‌ضرره.
    function defaultMenuFields() {
        return { menu: '', menuType: 'default', disableDots: false };
    }
    // مقدار پیش‌فرض فیلدهای اختصاصیِ المان «تصویر» (Capture225).
    function defaultImageFields() {
        return { image: '', imageSize: { value: '', unit: 'px' }, link: '', linkNewTab: false };
    }
    // مقدار پیش‌فرض فیلدهای اختصاصیِ المان «جستجو» (Capture95). طبق
    // تصریح کاربر، «فقط محصولات؟»/«انتخاب دسته‌بندی؟»/«جستجو ایجکس؟»
    // پیش‌فرض روشن‌ان (عکس مرجع هر سه رو «فعال» نشون داد).
    function defaultSearchFields() {
        return {
            searchType: 'dropdown', searchIcon: '', iconSize: { value: '', unit: 'px' },
            searchTitle: '', trendItems: '', trendTitle: '', trendingStyling: false,
            onlyProducts: true, categorySelect: true, ajaxSearch: true,
            ajaxCount: '', noImage: false, placeholderIcon: '',
        };
    }
    // مقدار پیش‌فرض فیلدهای اختصاصیِ المان «دکمه» (Capture229). «لینک»/
    // «زبانه جدید؟» از قبل به‌عنوان فیلد عمومی (`defaultImageFields`)
    // موجودن و دوباره استفاده می‌شن — فقط سه فیلد واقعاً مخصوص دکمه.
    function defaultButtonFields() {
        return { buttonText: '', buttonIcon: '', iconPosition: 'before' };
    }
    // مقدار پیش‌فرض فیلدهای اختصاصیِ المان «خط آزاد» (Capture230).
    function defaultDividerFields() {
        return { dividerType: 'default' };
    }
    // مقدار پیش‌فرض فیلدهای اختصاصیِ المان «شبکه‌های اجتماعی» (Capture231)
    // — این المان جدا از صفحه‌ی مستقل «سربرگ ‹ شبکه‌های اجتماعی» است؛
    // اینجا فقط نوع نمایش + چیدمان ستونی تنظیم می‌شن، بقیه (لیست شبکه‌ها،
    // آیکون‌ها، طرح) از همون صفحه‌ی مستقل میان (دکمه‌ی «تنظیمات» به اونجا
    // لینک می‌ده).
    function defaultSocialFields() {
        return { socialType: 'static', socialColumnar: false };
    }
    // مقدار پیش‌فرض فیلدهای اختصاصیِ المان «پاپ‌آپ ورود» (Capture96).
    // «مکان قرار گرفتن آیکون» از همون فیلد مشترک `iconPosition` (که با
    // `defaultButtonFields()` روی هر آیتمی از قبل حاضره) استفاده می‌کنه —
    // نیازی به فیلد جدا نیست.
    function defaultLoginPopupFields() {
        return {
            loginButtonText: '', redirectUrl: '', afterLoginButtonText: '',
            loginIcon: '', popupWidth: { value: '', unit: 'px' }, bannerPosition: '',
            loginEnabled: false, registerEnabled: false, recoveryEnabled: false, adminEnabled: false,
            messageEnabled: false,
        };
    }
    // مقدار پیش‌فرض فیلدهای اختصاصیِ المان «آیکون و متن» (Capture235).
    // «لینک»/«زبانه جدید؟» از همون فیلد عمومی `defaultImageFields()`
    // (که روی هر آیتمی از قبل حاضره) reuse می‌شن.
    function defaultIconTextFields() {
        return { iconTextIcon: '', iconTextTitle: '' };
    }
    // مقدار پیش‌فرض فیلدهای اختصاصیِ المان «آیکون، متن و زیرنویس»
    // (Capture97). نام فیلدها عمداً با پیشوند `iconSubtitle` جدا از
    // فیلدهای مشابه «آیکون و متن» (`iconTextIcon`/`iconTextTitle`) نگه
    // داشته شدن — چون هر دو المان روی یک آبجکت مشترک (`items[idx]`)
    // spread می‌شن.
    function defaultIconSubtitleFields() {
        return { iconSubtitleIcon: '', iconSubtitleTitle: '', iconSubtitleSubtitle: '' };
    }
    // مقدار پیش‌فرض فیلدهای اختصاصیِ المان «فروشگاه (سبد خرید)»
    // (Capture238).
    function defaultShopCartFields() {
        return { shopCartIcon: '', shopCartTitle: '', shopCartHint: '', countPosition: 'default', shopCartDisplay: 'link' };
    }
    // مقدار پیش‌فرض فیلدهای اختصاصیِ المان‌های «فروشگاه (علاقمندی‌ها)»/
    // «فروشگاه (مقایسه)» — طبق درخواست صریح کاربر، عیناً مطابق «فروشگاه
    // (سبد خرید)»؛ `countPosition` تکرار نشد چون همون فیلد مشترک از
    // `defaultShopCartFields()` روی هر آیتمی از قبل حاضره (این سه المان
    // هیچ‌وقت هم‌زمان روی یک آیتم فعال نیستن، پس اشتراک بی‌خطره).
    function defaultShopWishlistFields() {
        return { shopWishlistIcon: '', shopWishlistTitle: '', shopWishlistHint: '', shopWishlistDisplay: 'link' };
    }
    function defaultShopCompareFields() {
        return { shopCompareIcon: '', shopCompareTitle: '', shopCompareHint: '', shopCompareDisplay: 'link' };
    }
    // مقدار پیش‌فرض فیلدهای اختصاصیِ المان «محتوای کشویی» (Capture239).
    function defaultDropdownContentFields() {
        return { dropdownContentSelect: 'default', dropdownContentIcon: '' };
    }
    // مقدار پیش‌فرض فیلدهای اختصاصیِ المان «نوار کناری بوم خاموش».
    function defaultOffcanvasSidebarFields() {
        return { offcanvasSidebarPosition: 'left', offcanvasSidebarIcon: '' };
    }
    // مقدار پیش‌فرض فیلدهای اختصاصیِ المان «الگوی دلخواه» (Capture239).
    // «الگو» طبق تصریح کاربر از همون `renderPatternOptionsJs()` (که برای
    // «محتوای کشویی» ساخته شده) reuse می‌شه.
    function defaultCustomTemplateFields() {
        return { customTemplateSelect: 'default', customTemplateSize: { value: '', unit: 'px' } };
    }
    // مقدار پیش‌فرض فیلدهای اختصاصیِ المان «کد کوتاه دلخواه».
    function defaultCustomShortcodeFields() {
        return { customShortcodeCode: '' };
    }
    // مقدار پیش‌فرض فیلدهای اختصاصیِ المان «آواتار کاربر وارد شده»
    // (Capture243). «لینک» از همون فیلد عمومی موجود reuse می‌شه.
    function defaultLoggedInAvatarFields() {
        return { avatarSize: { value: 40, unit: 'px' } };
    }
    // مقدار پیش‌فرض فیلدهای اختصاصیِ المان «انتخاب زبان» (آخرین المان
    // نوار بالا). «عنوان» یک textbox معمولی با placeholder «نام ترجمه
    // شود» است (نه دکمه — تشخیص از روی رنگ/شکل یکسانش با بقیه‌ی
    // input های متنی این پنل، نه حدس؛ در عکس مرجع این متن به‌خاطر وابستگی
    // این المان به افزونه‌ی WPML یک placeholder توضیحیه، نه مقدار واقعی).
    function defaultLanguageSwitcherFields() {
        return {
            languageTitle: '', languageToggleModeEnabled: false, languageShowFlag: false,
            languageCurrentColor: '', languageBgColor: '', languageInnerColor: '',
        };
    }
    // «باکس رنگ اختیاری» — عیناً همون الگوی چک‌دار (checkered) که برای
    // «ماوس جادویی» ساخته شده بود، این‌بار به‌عنوان یک تابع عمومی برای
    // استفاده‌ی هر فیلد رنگیِ اختیاری داخل ردیف‌های داینامیک (که بر خلاف
    // ماوس جادویی، id ثابت Blade ندارن، بلکه از دلیگیشن کلیک استفاده
    // می‌کنن).
    function optionalColorSwatchStyle(value) {
        return value
            ? `background-image:none;background-color:${value}`
            : `background-color:transparent;background-image:repeating-conic-gradient(#4a4a4a 0% 25%, #2a2a2a 0% 50%);background-size:10px 10px`;
    }
    // دقیقاً همون منطق closure سمت PHP («$renderPatternOptions» در
    // bootstrap-customizer.blade.php، صفحه‌ی «سربرگ (الگوی دلخواه)») —
    // چون فیلد «محتوا»ی «محتوای کشویی» طبق تصریح کاربر باید عیناً همون
    // رفتار «انتخاب سربرگ» رو داشته باشه، ولی این‌بار داخل یک قالب JS
    // داینامیک رندر می‌شه، همون دو گروه از `window.pbcHeaderPatternPages`/
    // `window.pbcHeaderPatternPlainPages` (که در Blade ست شدن) خونده
    // می‌شن.
    function renderPatternOptionsJs(currentValue) {
        let html = `<option value="default" ${currentValue === 'default' ? 'selected' : ''}>~ پیش‌فرض ~</option>`;
        html += '<optgroup label="کتابخانه المنتور">';
        (window.pbcHeaderPatternPages || []).forEach(p => {
            const val = 'page:' + p.id;
            html += `<option value="${val}" ${currentValue === val ? 'selected' : ''}>${escapeHtml(p.title)}</option>`;
        });
        html += '</optgroup><optgroup label="برگه‌ها">';
        (window.pbcHeaderPatternPlainPages || []).forEach(p => {
            const val = 'page:' + p.id;
            html += `<option value="${val}" ${currentValue === val ? 'selected' : ''}>${escapeHtml(p.title)}</option>`;
        });
        html += '</optgroup>';
        return html;
    }
    function getNestedField(obj, path) {
        return path.split('.').reduce((o, k) => (o == null ? undefined : o[k]), obj);
    }
    function setNestedField(obj, path, value) {
        const parts = path.split('.');
        let cur = obj;
        for (let i = 0; i < parts.length - 1; i++) cur = cur[parts[i]];
        cur[parts[parts.length - 1]] = value;
    }
    // فیلدهای اختصاصی المان «لوگو» — طبق عکس «حالت انتخاب منو»:
    // اندازه/اندازه در چسبان (دو ستون، عدد+اسلایدر)، شعار لوگو (textarea)،
    // طرح شعار (تریگر GSE بدون تب شناور)، قابلیت نمایش/در حالت چسبان
    // (دو دراپ‌داون هم‌ردیف)، فضای خارجی المان (۴ باکس + دکمه‌ی زنجیر —
    // طبق تصریح کاربر، پیش‌فرض کاملاً خالی، بدون عدد نمایانی).
    // بلوک مشترک «در حالت چسبان» + «قابلیت نمایش» + «فضای خارجی المان» —
    // این سه فیلد روی هر نوع المانی یکسانن (لوگو/لوگوی جایگزین/منو/...)
    // چون از `defaultLogoFields()` (که global-به-هر-آیتمه) میان؛ برای
    // جلوگیری از تکرار سه‌باره‌ی این بلوک، یک تابع مشترک استخراج شد.
    function topbarVisibilityStickyGapHtml(item) {
        const g = item.gap;
        return `
            <div style="display:flex;gap:10px;margin-bottom:12px">
                <div style="flex:1">
                    <div class="pbc-field-hint" style="margin:0 0 4px">در حالت چسبان</div>
                    <select class="pbc-select" style="width:100%" data-tb-field="stickyVisibility">
                        <option value="default" ${item.stickyVisibility === 'default' ? 'selected' : ''}>~ پیش‌فرض ~</option>
                        <option value="show-sticky" ${item.stickyVisibility === 'show-sticky' ? 'selected' : ''}>نمایش در حالت چسبان</option>
                        <option value="hide-sticky" ${item.stickyVisibility === 'hide-sticky' ? 'selected' : ''}>مخفی کردن حالت چسبنده</option>
                    </select>
                </div>
                <div style="flex:1">
                    <div class="pbc-field-hint" style="margin:0 0 4px">قابلیت نمایش</div>
                    <select class="pbc-select" style="width:100%" data-tb-field="visibility">
                        <option value="default" ${item.visibility === 'default' ? 'selected' : ''}>~ پیش‌فرض ~</option>
                        <option value="logged-in" ${item.visibility === 'logged-in' ? 'selected' : ''}>نمایش برای کاربران وارد شده</option>
                        <option value="logged-out" ${item.visibility === 'logged-out' ? 'selected' : ''}>نمایش برای کاربران وارد نشده</option>
                    </select>
                </div>
            </div>
            <div class="pbc-field-label" style="margin-bottom:4px">
                <span>فضای خارجی المان</span>
                <button type="button" class="pb-link-btn ${g.linked ? 'active' : ''}" data-tb-gap-link title="اتصال/جدا کردن"><i class="fa-solid ${g.linked ? 'fa-link' : 'fa-link-slash'}"></i></button>
            </div>
            <p class="pbc-field-hint" style="margin:0 0 6px">[ برای هم‌ترازی خودکار المان اینجا کلیک کنید ]</p>
            <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:6px">
                <input type="number" class="pbc-color-hex" style="width:100%;text-align:center" placeholder="" data-tb-field="gap.top" value="${escapeHtml(g.top)}">
                <input type="number" class="pbc-color-hex" style="width:100%;text-align:center" placeholder="" data-tb-field="gap.right" value="${escapeHtml(g.right)}">
                <input type="number" class="pbc-color-hex" style="width:100%;text-align:center" placeholder="" data-tb-field="gap.bottom" value="${escapeHtml(g.bottom)}">
                <input type="number" class="pbc-color-hex" style="width:100%;text-align:center" placeholder="" data-tb-field="gap.left" value="${escapeHtml(g.left)}">
            </div>
            <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:6px;margin-top:2px">
                <span style="font-size:9px;color:#6b7686;text-align:center">بالا</span>
                <span style="font-size:9px;color:#6b7686;text-align:center">راست</span>
                <span style="font-size:9px;color:#6b7686;text-align:center">پایین</span>
                <span style="font-size:9px;color:#6b7686;text-align:center">چپ</span>
            </div>`;
    }
    function topbarLogoFieldsHtml(item, gseKey) {
        return `
            <div class="pbc-field-label" style="margin-bottom:6px">
                <span style="display:flex;align-items:center;gap:4px">اندازه در چسبان <i class="fa-solid fa-gear" style="font-size:9px;color:#6b7686" title="تنظیمات (فعلاً تزئینی)"></i></span>
                <span>اندازه</span>
            </div>
            <div style="display:flex;gap:10px;margin-bottom:12px">
                <div style="flex:1">
                    <input type="number" class="pbc-color-hex" style="width:100%;text-align:center" placeholder="" data-tb-field="stickySize.value" value="${escapeHtml(item.stickySize.value)}">
                    <input type="range" class="pb-slider" style="width:100%;margin-top:6px" min="0" max="200" data-tb-field="stickySize.value" value="${item.stickySize.value || 0}">
                </div>
                <div style="flex:1">
                    <input type="number" class="pbc-color-hex" style="width:100%;text-align:center" placeholder="" data-tb-field="size.value" value="${escapeHtml(item.size.value)}">
                    <input type="range" class="pb-slider" style="width:100%;margin-top:6px" min="0" max="200" data-tb-field="size.value" value="${item.size.value || 0}">
                </div>
            </div>
            <div class="pbc-field-label" style="margin-bottom:6px"><span>شعار لوگو</span></div>
            <textarea class="pbc-input" rows="4" style="width:100%;min-height:80px;resize:vertical;margin-bottom:12px" data-tb-field="slogan">${escapeHtml(item.slogan)}</textarea>
            <div class="pbc-field-label" style="margin-bottom:12px">
                <span>طرح شعار</span>
                <button type="button" class="pbc-social-icon-preview" data-gse-open="${gseKey}" title="طرح شعار"><i class="fa-regular fa-square"></i></button>
            </div>
            ${topbarVisibilityStickyGapHtml(item)}`;
    }
    // «سربرگ ‹ نوار بالا» ‹ المان «منو» (Capture224). آیکون مداد کنار
    // دراپ‌داون «منو» طبق تصریح کاربر یک لینک واقعی به صفحه‌ی مدیریت
    // منوهای سایت (`admin.menus.index`) است که در تب جدید باز می‌شه —
    // `window.pbcAdminMenusUrl` در بلید همین صفحه ست می‌شه.
    function topbarMenuFieldsHtml(item) {
        return `
            <div class="pbc-field-label" style="margin-bottom:12px">
                <span>منو</span>
                <div style="display:flex;gap:6px">
                    <select class="pbc-select" data-tb-field="menu">
                        ${TOPBAR_MENU_OPTIONS.map(o => `<option value="${o.value}" ${item.menu === o.value ? 'selected' : ''}>${escapeHtml(o.label)}</option>`).join('')}
                    </select>
                    <a href="${escapeHtml(window.pbcAdminMenusUrl)}" target="_blank" rel="noopener" class="pbc-social-icon-preview" style="text-decoration:none" title="ساخت/ویرایش منوهای سایت (تب جدید)"><i class="fa-regular fa-pen-to-square"></i></a>
                </div>
            </div>
            <div class="pbc-field-label" style="margin-bottom:12px">
                <span>نوع</span>
                <select class="pbc-select" data-tb-field="menuType">
                    ${TOPBAR_MENU_TYPE_OPTIONS.map(o => `<option value="${o.value}" ${item.menuType === o.value ? 'selected' : ''}>${escapeHtml(o.label)}</option>`).join('')}
                </select>
            </div>
            <div class="pbc-info-note" style="margin:0 0 12px">برای مشاهده کامل استایل منوها به پایین صفحه بروید؛ هر نوع منو برای هماهنگی کامل با قالب سایت شما، به تنظیمات و استایل‌های اختصاصی نیاز دارد.</div>
            <div class="pbc-field-label" style="margin-bottom:12px">
                <span>غیرفعال کردن نقطه‌ها</span>
                <label class="pbc-switch">
                    <input type="checkbox" data-tb-field="disableDots" ${item.disableDots ? 'checked' : ''}>
                    <span class="pbc-switch-track"></span>
                </label>
            </div>
            ${topbarVisibilityStickyGapHtml(item)}`;
    }
    // «سربرگ ‹ نوار بالا» ‹ المان «تصویر» (Capture225). دکمه‌ی بارگذاری +
    // پیش‌نمایش عیناً همون الگوی اثبات‌شده‌ی «سربرگ ‹ لوگو» (باکس تصویر
    // بالای فیلد، دکمه‌ی گرد قرمز ✕ برای حذف) — این‌بار به‌شکل یک بلوک
    // ثابت با `data-tb-image-preview` که روی هر keystroke (نه فقط با
    // رندر کامل) زنده آپدیت می‌شه، دقیقاً مثل syncHeaderLogoPreview.
    function topbarImageFieldsHtml(item, idx, listElId, zonePrefix) {
        const fileInputId = 'pbcTbImageFile_' + listElId + '_' + idx;
        return `
            <div data-tb-image-preview style="position:relative;margin:0 0 12px;${item.image ? '' : 'display:none'}">
                <img data-tb-image-preview-img src="${escapeHtml(item.image)}" style="max-width:100%;border-radius:6px;display:block">
                <button type="button" data-tb-image-remove title="حذف" style="position:absolute;top:6px;left:6px;width:22px;height:22px;border-radius:50%;background:#e74c3c;color:#fff;border:none;cursor:pointer;font-size:12px;line-height:1;padding:0">✕</button>
            </div>
            <div class="pbc-field-label" style="margin-bottom:12px">
                <span>تصویر</span>
                <div style="display:flex;align-items:center;gap:6px;flex:1;min-width:0;margin-right:10px">
                    <button type="button" class="pbc-btn-small" data-tb-image-pick="${fileInputId}">بارگذاری</button>
                    <input type="file" id="${fileInputId}" accept="image/*" style="display:none">
                    <input type="text" class="pbc-color-hex" style="flex:1;min-width:0" data-tb-field="image" value="${escapeHtml(item.image)}" placeholder="فایلی انتخاب نشده">
                </div>
            </div>
            <div class="pbc-field-label" style="margin-bottom:6px">
                <span>اندازه</span>
                <input type="number" class="pbc-color-hex" style="flex:1;margin-right:10px" placeholder="" data-tb-field="imageSize.value" value="${escapeHtml(item.imageSize.value)}">
            </div>
            <input type="range" class="pb-slider" style="width:100%;margin-bottom:12px" min="0" max="500" data-tb-field="imageSize.value" value="${item.imageSize.value || 0}">
            <div class="pbc-field-label" style="margin-bottom:12px">
                <span>لینک</span>
                <input type="text" class="pbc-color-hex" style="flex:1;margin-right:10px" dir="ltr" data-tb-field="link" value="${escapeHtml(item.link)}">
            </div>
            <div class="pbc-field-label" style="margin-bottom:12px">
                <span>زبانه جدید؟</span>
                <label class="pbc-switch">
                    <input type="checkbox" data-tb-field="linkNewTab" ${item.linkNewTab ? 'checked' : ''}>
                    <span class="pbc-switch-track"></span>
                </label>
            </div>
            <div class="pbc-field-label" style="margin-bottom:12px">
                <span>طرح تصویر</span>
                <button type="button" class="pbc-social-icon-preview" data-gse-open="${zonePrefix}-el-image-style" title="طرح تصویر"><i class="fa-regular fa-square"></i></button>
            </div>
            ${topbarVisibilityStickyGapHtml(item)}`;
    }
    // یک دکمه‌ی تک‌پیل «فعال/غیرفعال» (Capture95) — به‌جای `.pbc-switch`
    // (که فقط یک پیل کوچیک بی‌متنه)، این دکمه‌ی جدید متن حالتش رو داخل
    // خودش نشون می‌ده؛ `data-tb-pill` عمومیه، هر فیلد بولینِ آینده‌ای هم
    // می‌تونه ازش استفاده کنه.
    function topbarPillToggleHtml(item, field, label) {
        const active = !!item[field];
        return `
            <div class="pbc-field-label" style="margin-bottom:12px">
                <span>${escapeHtml(label)}</span>
                <button type="button" class="pbc-toggle-pill ${active ? 'is-active' : ''}" data-tb-pill="${field}">${active ? 'فعال' : 'غیرفعال'}</button>
            </div>`;
    }
    // کاشی GSE مشترک — قبلاً فقط داخل `topbarSearchFieldsHtml` تعریف شده
    // بود؛ چون «دکمه» (و هر المان بعدی) هم بهش نیاز داره، به سطح مشترک
    // منتقل شد تا تکرار نشه.
    function gseTile(key, label, icon, bordered) {
        return `<div class="pbc-tile${bordered ? ' pbc-tile-bordered' : ''}" data-gse-open="${key}" title="${escapeHtml(label)}"><i class="${icon}"></i><span>${escapeHtml(label)}</span></div>`;
    }
    // «سربرگ ‹ نوار بالا» ‹ المان «جستجو» (Capture95). طبق تصریح کاربر:
    // «آیکون» = آیکونِ کنار باکس جستجو (خودِ ظاهر بیرونی)، «آیکون داخل
    // ورودی» = آیکونِ داخل کادر جستجو کنار متن نگهدارنده — دو هدف GSE
    // کاملاً جدا. سه توگل (فقط محصولات؟/انتخاب دسته‌بندی؟/جستجو ایجکس؟)
    // زیرمجموعه‌ی شرطی دارن؛ «استایل پرطرفدارها» (Trending Styling)
    // چون در عکس مرجع هیچ زیرمجموعه‌ای نشونش داده نشده، فقط یک توگل
    // مستقل موند (بدون حدس زدن محتوای زیرمجموعه‌ی احتمالی).
    function topbarSearchFieldsHtml(item, zonePrefix) {
        // «آیتم‌های/عنوان پرطرفدار»، «استایل پرطرفدارها» و کاشی «آیکون»
        // طبق تصریح کاربر فقط برای نوع آبشاری/تمام‌صفحه معنی دارن (یعنی
        // حالتی که جستجو از پشت یک آیکون کوچیک باز می‌شه)؛ «جستجو»/
        // «آیکون داخل ورودی»/«ورودی» چون همیشه یک باکس ورودی واقعی دارن،
        // در هر ۴ نوع معنی دارن و همیشه نمایش داده می‌شن.
        const isOverlayType = item.searchType === 'dropdown' || item.searchType === 'fullscreen';
        return `
            <div class="pbc-field-label" style="margin-bottom:12px">
                <span>نوع</span>
                <select class="pbc-select" data-tb-field="searchType">
                    ${TOPBAR_SEARCH_TYPE_OPTIONS.map(o => `<option value="${o.value}" ${item.searchType === o.value ? 'selected' : ''}>${escapeHtml(o.label)}</option>`).join('')}
                </select>
            </div>
            <div class="pbc-field-label" style="margin-bottom:12px">
                <span>آیکون</span>
                <button type="button" class="pbc-btn-small" data-tb-icon-pick="searchIcon">انتخاب</button>
            </div>
            <div class="pbc-field-label" style="margin-bottom:6px">
                <span>اندازه</span>
                <input type="number" class="pbc-color-hex" style="flex:1;margin-right:10px" placeholder="" data-tb-field="iconSize.value" value="${escapeHtml(item.iconSize.value)}">
            </div>
            <input type="range" class="pb-slider" style="width:100%;margin-bottom:12px" min="0" max="100" data-tb-field="iconSize.value" value="${item.iconSize.value || 0}">
            <div class="pbc-field-label" style="margin-bottom:12px">
                <span>عنوان</span>
                <input type="text" class="pbc-color-hex" style="flex:1;margin-right:10px" data-tb-field="searchTitle" value="${escapeHtml(item.searchTitle)}">
            </div>
            ${isOverlayType ? `
            <div style="display:flex;gap:10px;margin-bottom:12px">
                <div style="flex:1">
                    <div class="pbc-field-hint" style="margin:0 0 4px">آیتم‌های پرطرفدار</div>
                    <input type="text" class="pbc-color-hex" style="width:100%" data-tb-field="trendItems" value="${escapeHtml(item.trendItems)}">
                </div>
                <div style="flex:1">
                    <div class="pbc-field-hint" style="margin:0 0 4px">عنوان پرطرفدار</div>
                    <input type="text" class="pbc-color-hex" style="width:100%" data-tb-field="trendTitle" value="${escapeHtml(item.trendTitle)}">
                </div>
            </div>
            ${topbarPillToggleHtml(item, 'trendingStyling', 'استایل پرطرفدارها')}
            <div class="pbc-grid" style="padding:0 0 12px">
                ${gseTile((zonePrefix + '-el-search-icon'), 'آیکون', 'fa-regular fa-image', true)}
                ${gseTile((zonePrefix + '-el-search-box'), 'جستجو', 'fa-solid fa-magnifying-glass', true)}
                ${gseTile((zonePrefix + '-el-search-input-icon'), 'آیکون داخل ورودی', 'fa-regular fa-image', true)}
                ${gseTile((zonePrefix + '-el-search-input'), 'ورودی', 'fa-regular fa-square', true)}
            </div>` : `
            <div class="pbc-grid" style="padding:0 0 12px">
                ${gseTile((zonePrefix + '-el-search-box'), 'جستجو', 'fa-solid fa-magnifying-glass', true)}
                ${gseTile((zonePrefix + '-el-search-input-icon'), 'آیکون داخل ورودی', 'fa-regular fa-image', true)}
                ${gseTile((zonePrefix + '-el-search-input'), 'ورودی', 'fa-regular fa-square', true)}
            </div>`}
            ${topbarPillToggleHtml(item, 'onlyProducts', 'فقط محصولات؟')}
            ${item.onlyProducts ? topbarPillToggleHtml(item, 'categorySelect', 'انتخاب دسته‌بندی؟') : ''}
            ${(item.onlyProducts && item.categorySelect) ? `
            <div class="pbc-grid" style="padding:0 0 12px">
                ${gseTile((zonePrefix + '-el-search-category-select'), 'انتخاب دسته‌بندی', 'fa-solid fa-list', true)}
                ${gseTile((zonePrefix + '-el-search-category-list'), 'فهرست دسته‌بندی‌ها', 'fa-solid fa-list-ul', true)}
            </div>` : ''}
            ${topbarPillToggleHtml(item, 'ajaxSearch', 'جستجو ایجکس؟')}
            ${item.ajaxSearch ? `
            <div class="pbc-field-label" style="margin-bottom:6px">
                <span>تعداد</span>
                <input type="number" class="pbc-color-hex" style="flex:1;margin-right:10px" placeholder="" data-tb-field="ajaxCount" value="${escapeHtml(item.ajaxCount)}">
            </div>
            <input type="range" class="pb-slider" style="width:100%;margin-bottom:12px" min="0" max="50" data-tb-field="ajaxCount" value="${item.ajaxCount || 0}">
            ${topbarPillToggleHtml(item, 'noImage', 'بدون تصویر')}
            <div class="pbc-field-label" style="margin-bottom:12px">
                <span>نگهدارنده</span>
                <button type="button" class="pbc-btn-small" data-tb-icon-pick="placeholderIcon">انتخاب</button>
            </div>` : ''}
            <div class="pbc-grid" style="padding:0 0 12px">
                ${gseTile((zonePrefix + '-el-search-container'), 'کانتینر', 'fa-regular fa-square', true)}
                ${gseTile((zonePrefix + '-el-search-post-icon'), 'آیکون پست‌ها', 'fa-regular fa-image', true)}
            </div>
            ${topbarVisibilityStickyGapHtml(item)}`;
    }
    // «سربرگ ‹ نوار بالا» ‹ المان «دکمه» (Capture229). «لینک»/«زبانه
    // جدید؟» از همون فیلد عمومی «تصویر» reuse می‌شن (بدون تکرار داده).
    // طبق درخواست صریح کاربر، دراپ‌داون «مکان قرار گرفتن آیکون» به «مکان
    // آیکون» تغییر نام داده شد (فقط لیبل، مقدارهای ذخیره‌شده دست‌نخورده).
    function topbarButtonFieldsHtml(item, zonePrefix) {
        return `
            <div class="pbc-field-label" style="margin-bottom:12px">
                <span>دکمه</span>
                <input type="text" class="pbc-color-hex" style="flex:1;margin-right:10px" data-tb-field="buttonText" value="${escapeHtml(item.buttonText)}">
            </div>
            <div class="pbc-field-label" style="margin-bottom:12px">
                <span>لینک</span>
                <input type="text" class="pbc-color-hex" style="flex:1;margin-right:10px" dir="ltr" data-tb-field="link" value="${escapeHtml(item.link)}">
            </div>
            <div class="pbc-field-label" style="margin-bottom:12px">
                <span>زبانه جدید؟</span>
                <label class="pbc-switch">
                    <input type="checkbox" data-tb-field="linkNewTab" ${item.linkNewTab ? 'checked' : ''}>
                    <span class="pbc-switch-track"></span>
                </label>
            </div>
            <div class="pbc-field-label" style="margin-bottom:12px">
                <span>آیکون</span>
                <button type="button" class="pbc-btn-small" data-tb-icon-pick="buttonIcon">انتخاب</button>
            </div>
            <div class="pbc-field-label" style="margin-bottom:12px">
                <span>مکان آیکون</span>
                <select class="pbc-select" data-tb-field="iconPosition">
                    <option value="before" ${item.iconPosition === 'before' ? 'selected' : ''}>قبل از عنوان</option>
                    <option value="after" ${item.iconPosition === 'after' ? 'selected' : ''}>بعد از عنوان</option>
                </select>
            </div>
            <div class="pbc-grid" style="padding:0 0 12px">
                ${gseTile((zonePrefix + '-el-button-icon'), 'آیکون', 'fa-regular fa-image', true)}
                ${gseTile((zonePrefix + '-el-button-box'), 'دکمه', 'fa-regular fa-square', true)}
            </div>
            ${topbarVisibilityStickyGapHtml(item)}`;
    }
    // «سربرگ ‹ نوار بالا» ‹ المان «خط آزاد» (Capture230). «طرح خط» فقط
    // یک هدف GSE تنهاست (نه جفت‌کاشی)، پس از همون دکمه‌ی مربعِ کوچیک
    // (`.pbc-social-icon-preview`) استفاده شد — دقیقاً مثل «طرح شعار»/
    // «طرح تصویر».
    function topbarDividerFieldsHtml(item, zonePrefix) {
        return `
            <div class="pbc-field-label" style="margin-bottom:12px">
                <span>نوع</span>
                <select class="pbc-select" data-tb-field="dividerType">
                    ${TOPBAR_DIVIDER_TYPE_OPTIONS.map(o => `<option value="${o.value}" ${item.dividerType === o.value ? 'selected' : ''}>${escapeHtml(o.label)}</option>`).join('')}
                </select>
            </div>
            <div class="pbc-field-label" style="margin-bottom:12px">
                <span>طرح خط</span>
                <button type="button" class="pbc-social-icon-preview" data-gse-open="${zonePrefix}-el-divider-style" title="طرح خط"><i class="fa-solid fa-minus"></i></button>
            </div>
            ${topbarVisibilityStickyGapHtml(item)}`;
    }
    // «سربرگ ‹ نوار بالا» ‹ المان «شبکه‌های اجتماعی» (Capture231). دکمه‌ی
    // «تنظیمات شبکه‌های اجتماعی» طبق تصریح صریح کاربر مستقیم به صفحه‌ی
    // مستقل «سربرگ ‹ شبکه‌های اجتماعی» (که لیست کامل شبکه‌ها/آیکون‌ها/طرح
    // رو داره) می‌بره — با `data-tb-goto`، یک delegated click جدید که
    // داخل `createElementZoneRepeater` (که به `showPage` دسترسی داره،
    // چون هر دو داخل همون closure سطح‌بالای DOMContentLoaded‌ان) اضافه شد.
    function topbarSocialElementFieldsHtml(item) {
        return `
            <div class="pbc-field-label" style="margin-bottom:12px">
                <span>نوع</span>
                <select class="pbc-select" data-tb-field="socialType">
                    ${TOPBAR_SOCIAL_TYPE_OPTIONS.map(o => `<option value="${o.value}" ${item.socialType === o.value ? 'selected' : ''}>${escapeHtml(o.label)}</option>`).join('')}
                </select>
            </div>
            ${topbarPillToggleHtml(item, 'socialColumnar', 'ستونی')}
            <button type="button" class="pbc-btn-small" style="width:100%;text-align:center;margin-bottom:12px" data-tb-goto="header-social"><i class="fa-solid fa-gear"></i> تنظیمات شبکه‌های اجتماعی</button>
            ${topbarVisibilityStickyGapHtml(item)}`;
    }
    // کاشی/توگل یک سلولِ گرید ۲×۲ فعال/غیرفعال — فقط برای المان «پاپ‌آپ
    // ورود» (Capture96) لازم شد؛ ۴ سلول (ورود/ثبت‌نام/Recovery/Admin) در
    // یک گرید ۲ستونه (طبق درخواست صریح کاربر برای جلوگیری از بیرون‌زدگی
    // از خط پنل — عیناً همون کادر ۳۰۰px قفل).
    function loginPopupToggleCell(item, field, label) {
        const active = !!item[field];
        return `
            <div style="text-align:center">
                <div style="font-size:11px;font-weight:700;color:#cfd6df;margin-bottom:6px">${escapeHtml(label)}</div>
                <button type="button" class="pbc-toggle-pill ${active ? 'is-active' : ''}" style="width:100%" data-tb-pill="${field}">${active ? 'فعال' : 'غیرفعال'}</button>
            </div>`;
    }
    // «سربرگ ‹ نوار بالا» ‹ المان «پاپ‌آپ ورود» (Capture96). ۱۰ کاشی GSE —
    // طبق تصریح دقیق کاربر، فقط «آیکون»/«دکمه» تب شناور دارن، بقیه نه.
    function topbarLoginPopupFieldsHtml(item, zonePrefix) {
        return `
            <div class="pbc-field-label" style="margin-bottom:12px">
                <span>دکمه</span>
                <input type="text" class="pbc-color-hex" style="flex:1;margin-right:10px" data-tb-field="loginButtonText" value="${escapeHtml(item.loginButtonText)}">
            </div>
            <div style="display:flex;gap:10px;margin-bottom:12px">
                <div style="flex:1">
                    <div class="pbc-field-hint" style="margin:0 0 4px">تغییر مسیر URL</div>
                    <input type="text" class="pbc-color-hex" style="width:100%" dir="ltr" data-tb-field="redirectUrl" value="${escapeHtml(item.redirectUrl)}">
                </div>
                <div style="flex:1">
                    <div class="pbc-field-hint" style="margin:0 0 4px">دکمه after login</div>
                    <input type="text" class="pbc-color-hex" style="width:100%" data-tb-field="afterLoginButtonText" value="${escapeHtml(item.afterLoginButtonText)}">
                </div>
            </div>
            <div class="pbc-field-label" style="margin-bottom:12px">
                <span>آیکون</span>
                <button type="button" class="pbc-btn-small" data-tb-icon-pick="loginIcon">انتخاب</button>
            </div>
            <div class="pbc-field-label" style="margin-bottom:12px">
                <span>مکان قرار گرفتن آیکون</span>
                <select class="pbc-select" data-tb-field="iconPosition">
                    <option value="before" ${item.iconPosition === 'before' ? 'selected' : ''}>قبل از عنوان</option>
                    <option value="after" ${item.iconPosition === 'after' ? 'selected' : ''}>بعد از عنوان</option>
                </select>
            </div>
            <div class="pbc-field-label" style="margin-bottom:6px">
                <span>عرض پاپ آپ</span>
                <input type="number" class="pbc-color-hex" style="flex:1;margin-right:10px" placeholder="" data-tb-field="popupWidth.value" value="${escapeHtml(item.popupWidth.value)}">
            </div>
            <input type="range" class="pb-slider" style="width:100%;margin-bottom:12px" min="0" max="800" data-tb-field="popupWidth.value" value="${item.popupWidth.value || 0}">
            <div class="pbc-field-label" style="margin-bottom:12px">
                <span>بنر</span>
                <select class="pbc-select" data-tb-field="bannerPosition">
                    <option value="" ${item.bannerPosition === '' ? 'selected' : ''}>~ انتخاب ~</option>
                    <option value="left" ${item.bannerPosition === 'left' ? 'selected' : ''}>چپ</option>
                    <option value="right" ${item.bannerPosition === 'right' ? 'selected' : ''}>راست</option>
                </select>
            </div>
            <div style="display:grid;grid-template-columns:repeat(2,1fr);gap:8px;margin-bottom:12px">
                ${loginPopupToggleCell(item, 'loginEnabled', 'ورود')}
                ${loginPopupToggleCell(item, 'registerEnabled', 'ثبت‌نام')}
                ${loginPopupToggleCell(item, 'recoveryEnabled', 'Recovery')}
                ${loginPopupToggleCell(item, 'adminEnabled', 'Admin')}
            </div>
            <div class="pbc-grid" style="padding:0 0 12px">
                ${gseTile((zonePrefix + '-el-login-button'), 'دکمه', 'fa-regular fa-square', true)}
                ${gseTile((zonePrefix + '-el-login-icon'), 'آیکون', 'fa-regular fa-image', true)}
            </div>
            <div class="pbc-grid" style="padding:0 0 12px">
                ${gseTile((zonePrefix + '-el-login-container'), 'کانتینر', 'fa-regular fa-square', true)}
                ${gseTile((zonePrefix + '-el-login-inner-content'), 'محتوای کانتینر داخلی', 'fa-solid fa-layer-group', true)}
            </div>
            <div class="pbc-grid" style="padding:0 0 12px">
                ${gseTile((zonePrefix + '-el-login-forms'), 'فرم‌ها', 'fa-regular fa-rectangle-list', true)}
                ${gseTile((zonePrefix + '-el-login-input'), 'ورودی متن', 'fa-regular fa-square', true)}
            </div>
            <div class="pbc-grid" style="padding:0 0 12px">
                ${gseTile((zonePrefix + '-el-login-form-title'), 'عنوان فرم', 'fa-solid fa-heading', true)}
                ${gseTile((zonePrefix + '-el-login-buttons'), 'دکمه‌ها', 'fa-regular fa-square', true)}
            </div>
            <div class="pbc-grid" style="padding:0 0 12px">
                ${gseTile((zonePrefix + '-el-login-post-buttons'), 'دکمه‌ها بعد از ورود', 'fa-regular fa-square', true)}
                ${gseTile((zonePrefix + '-el-login-links'), 'لینک‌ها', 'fa-solid fa-link', true)}
            </div>
            <div class="pbc-field-label" style="margin-bottom:12px">
                <span>پیغام</span>
                <label class="pbc-switch">
                    <input type="checkbox" data-tb-field="messageEnabled" ${item.messageEnabled ? 'checked' : ''}>
                    <span class="pbc-switch-track"></span>
                </label>
            </div>
            ${topbarVisibilityStickyGapHtml(item)}`;
    }
    // «سربرگ ‹ نوار بالا» ‹ المان «آیکون و متن» (Capture235). طبق قانون
    // سراسری پروژه، علامت سوال کنار «عنوان» حذف شد (با اینکه عکس مرجع
    // نشونش می‌داد).
    function topbarIconTextFieldsHtml(item, zonePrefix) {
        return `
            <div class="pbc-field-label" style="margin-bottom:12px">
                <span>آیکون</span>
                <button type="button" class="pbc-btn-small" data-tb-icon-pick="iconTextIcon">انتخاب</button>
            </div>
            <div class="pbc-field-label" style="margin-bottom:6px"><span>عنوان</span></div>
            <textarea class="pbc-input" rows="4" style="width:100%;min-height:100px;resize:vertical;margin-bottom:12px" placeholder="I am a text" data-tb-field="iconTextTitle">${escapeHtml(item.iconTextTitle)}</textarea>
            <div class="pbc-field-label" style="margin-bottom:12px">
                <span>لینک</span>
                <input type="text" class="pbc-color-hex" style="flex:1;margin-right:10px" dir="ltr" data-tb-field="link" value="${escapeHtml(item.link)}">
            </div>
            <div class="pbc-field-label" style="margin-bottom:12px">
                <span>زبانه جدید؟</span>
                <label class="pbc-switch">
                    <input type="checkbox" data-tb-field="linkNewTab" ${item.linkNewTab ? 'checked' : ''}>
                    <span class="pbc-switch-track"></span>
                </label>
            </div>
            <div class="pbc-grid" style="padding:0 0 12px">
                ${gseTile((zonePrefix + '-el-icon-text-icon'), 'آیکون', 'fa-regular fa-image', true)}
                ${gseTile((zonePrefix + '-el-icon-text-title'), 'عنوان', 'fa-solid fa-font', true)}
            </div>
            ${topbarVisibilityStickyGapHtml(item)}`;
    }
    // «سربرگ ‹ نوار بالا» ‹ المان «آیکون، متن و زیرنویس» (Capture97).
    // طبق قانون سراسری پروژه، علامت سوال کنار «عنوان»/«زیرنویس» (که عکس
    // مرجع نشونشون می‌داد) حذف شد.
    function topbarIconSubtitleFieldsHtml(item, zonePrefix) {
        return `
            <div class="pbc-field-label" style="margin-bottom:12px">
                <span>آیکون</span>
                <button type="button" class="pbc-btn-small" data-tb-icon-pick="iconSubtitleIcon">انتخاب</button>
            </div>
            <div class="pbc-field-label" style="margin-bottom:6px"><span>عنوان</span></div>
            <textarea class="pbc-input" rows="4" style="width:100%;min-height:100px;resize:vertical;margin-bottom:12px" placeholder="I am a text" data-tb-field="iconSubtitleTitle">${escapeHtml(item.iconSubtitleTitle)}</textarea>
            <div class="pbc-field-label" style="margin-bottom:6px"><span>زیرنویس</span></div>
            <textarea class="pbc-input" rows="4" style="width:100%;min-height:100px;resize:vertical;margin-bottom:12px" placeholder="I am text 2" data-tb-field="iconSubtitleSubtitle">${escapeHtml(item.iconSubtitleSubtitle)}</textarea>
            <div class="pbc-field-label" style="margin-bottom:12px">
                <span>لینک</span>
                <input type="text" class="pbc-color-hex" style="flex:1;margin-right:10px" dir="ltr" data-tb-field="link" value="${escapeHtml(item.link)}">
            </div>
            <div class="pbc-field-label" style="margin-bottom:12px">
                <span>زبانه جدید؟</span>
                <label class="pbc-switch">
                    <input type="checkbox" data-tb-field="linkNewTab" ${item.linkNewTab ? 'checked' : ''}>
                    <span class="pbc-switch-track"></span>
                </label>
            </div>
            <div class="pbc-grid" style="padding:0 0 12px">
                ${gseTile((zonePrefix + '-el-icon-subtitle-title'), 'عنوان', 'fa-solid fa-font', true)}
                ${gseTile((zonePrefix + '-el-icon-subtitle-container'), 'کانتینر', 'fa-regular fa-square', true)}
            </div>
            <div class="pbc-grid" style="padding:0 0 12px">
                ${gseTile((zonePrefix + '-el-icon-subtitle-icon'), 'آیکون', 'fa-regular fa-image', true)}
                ${gseTile((zonePrefix + '-el-icon-subtitle-subtitle'), 'زیرنویس', 'fa-regular fa-square', true)}
            </div>
            ${topbarVisibilityStickyGapHtml(item)}`;
    }
    // «سربرگ ‹ نوار بالا» ‹ المان «فروشگاه (سبد خرید)» (Capture238).
    // «Count position» → «موقعیت شمارش»، «Dropdown Cart» → «سبد خرید
    // کشویی» (هر دو ترجمه‌ی صریح کاربر). «سبد خرید کشویی» یک هدف تنهاست
    // (نه جفت‌کاشی)، پس از همون دکمه‌ی مربعِ کوچیک تک‌هدفه استفاده شد —
    // دقیقاً مثل «طرح خط»/«طرح شعار».
    function topbarShopCartFieldsHtml(item, zonePrefix) {
        return `
            <div class="pbc-field-label" style="margin-bottom:12px">
                <span>آیکون</span>
                <button type="button" class="pbc-btn-small" data-tb-icon-pick="shopCartIcon">انتخاب</button>
            </div>
            <div class="pbc-field-label" style="margin-bottom:12px">
                <span>عنوان</span>
                <input type="text" class="pbc-color-hex" style="flex:1;margin-right:10px" data-tb-field="shopCartTitle" value="${escapeHtml(item.shopCartTitle)}">
            </div>
            <div class="pbc-field-label" style="margin-bottom:12px">
                <span>متن راهنما</span>
                <input type="text" class="pbc-color-hex" style="flex:1;margin-right:10px" data-tb-field="shopCartHint" value="${escapeHtml(item.shopCartHint)}">
            </div>
            <div class="pbc-field-label" style="margin-bottom:12px">
                <span>موقعیت شمارش</span>
                <select class="pbc-select" data-tb-field="countPosition">
                    ${TOPBAR_SHOP_CART_COUNT_POSITION_OPTIONS.map(o => `<option value="${o.value}" ${item.countPosition === o.value ? 'selected' : ''}>${escapeHtml(o.label)}</option>`).join('')}
                </select>
            </div>
            <div class="pbc-grid" style="padding:0 0 12px">
                ${gseTile((zonePrefix + '-el-shop-cart-icon'), 'آیکون', 'fa-regular fa-image', true)}
                ${gseTile((zonePrefix + '-el-shop-cart-container'), 'کانتینر', 'fa-regular fa-square', true)}
            </div>
            <div class="pbc-grid" style="padding:0 0 12px">
                ${gseTile((zonePrefix + '-el-shop-cart-count'), 'تعداد', 'fa-solid fa-hashtag', true)}
                ${gseTile((zonePrefix + '-el-shop-cart-title'), 'عنوان', 'fa-solid fa-font', true)}
            </div>
            <div class="pbc-field-label" style="margin-bottom:12px">
                <span>نمایش</span>
                <select class="pbc-select" data-tb-field="shopCartDisplay">
                    <option value="link" ${(item.shopCartDisplay || 'link') === 'link' ? 'selected' : ''}>لینک به سبد خرید</option>
                    <option value="dropdown" ${item.shopCartDisplay === 'dropdown' ? 'selected' : ''}>کشویی (مینی‌سبد)</option>
                </select>
            </div>
            <div class="pbc-field-label" style="margin-bottom:12px">
                <span>سبد خرید کشویی</span>
                <button type="button" class="pbc-social-icon-preview" data-gse-open="${zonePrefix}-el-shop-cart-dropdown" title="سبد خرید کشویی"><i class="fa-solid fa-cart-shopping"></i></button>
            </div>
            ${topbarVisibilityStickyGapHtml(item)}`;
    }
    // «سربرگ ‹ نوار بالا» ‹ المان‌های «فروشگاه (علاقمندی‌ها)»/«فروشگاه
    // (مقایسه)» — طبق درخواست صریح کاربر، عیناً مطابق «فروشگاه (سبد
    // خرید)» بالا؛ فقط لیبل‌ها/کلیدهای GSE با موضوع علاقمندی‌ها/مقایسه.
    function topbarShopWishlistFieldsHtml(item, zonePrefix) {
        return `
            <div class="pbc-field-label" style="margin-bottom:12px">
                <span>آیکون</span>
                <button type="button" class="pbc-btn-small" data-tb-icon-pick="shopWishlistIcon">انتخاب</button>
            </div>
            <div class="pbc-field-label" style="margin-bottom:12px">
                <span>عنوان</span>
                <input type="text" class="pbc-color-hex" style="flex:1;margin-right:10px" data-tb-field="shopWishlistTitle" value="${escapeHtml(item.shopWishlistTitle)}">
            </div>
            <div class="pbc-field-label" style="margin-bottom:12px">
                <span>متن راهنما</span>
                <input type="text" class="pbc-color-hex" style="flex:1;margin-right:10px" data-tb-field="shopWishlistHint" value="${escapeHtml(item.shopWishlistHint)}">
            </div>
            <div class="pbc-field-label" style="margin-bottom:12px">
                <span>موقعیت شمارش</span>
                <select class="pbc-select" data-tb-field="countPosition">
                    ${TOPBAR_SHOP_CART_COUNT_POSITION_OPTIONS.map(o => `<option value="${o.value}" ${item.countPosition === o.value ? 'selected' : ''}>${escapeHtml(o.label)}</option>`).join('')}
                </select>
            </div>
            <div class="pbc-grid" style="padding:0 0 12px">
                ${gseTile((zonePrefix + '-el-shop-wishlist-icon'), 'آیکون', 'fa-regular fa-image', true)}
                ${gseTile((zonePrefix + '-el-shop-wishlist-container'), 'کانتینر', 'fa-regular fa-square', true)}
            </div>
            <div class="pbc-grid" style="padding:0 0 12px">
                ${gseTile((zonePrefix + '-el-shop-wishlist-count'), 'تعداد', 'fa-solid fa-hashtag', true)}
                ${gseTile((zonePrefix + '-el-shop-wishlist-title'), 'عنوان', 'fa-solid fa-font', true)}
            </div>
            <div class="pbc-field-label" style="margin-bottom:12px">
                <span>نمایش</span>
                <select class="pbc-select" data-tb-field="shopWishlistDisplay">
                    <option value="link" ${(item.shopWishlistDisplay || 'link') === 'link' ? 'selected' : ''}>لینک به علاقمندی‌ها</option>
                    <option value="dropdown" ${item.shopWishlistDisplay === 'dropdown' ? 'selected' : ''}>کشویی (لیست کوتاه)</option>
                </select>
            </div>
            <div class="pbc-field-label" style="margin-bottom:12px">
                <span>علاقمندی‌های کشویی</span>
                <button type="button" class="pbc-social-icon-preview" data-gse-open="${zonePrefix}-el-shop-wishlist-dropdown" title="علاقمندی‌های کشویی"><i class="fa-regular fa-heart"></i></button>
            </div>
            ${topbarVisibilityStickyGapHtml(item)}`;
    }
    function topbarShopCompareFieldsHtml(item, zonePrefix) {
        return `
            <div class="pbc-field-label" style="margin-bottom:12px">
                <span>آیکون</span>
                <button type="button" class="pbc-btn-small" data-tb-icon-pick="shopCompareIcon">انتخاب</button>
            </div>
            <div class="pbc-field-label" style="margin-bottom:12px">
                <span>عنوان</span>
                <input type="text" class="pbc-color-hex" style="flex:1;margin-right:10px" data-tb-field="shopCompareTitle" value="${escapeHtml(item.shopCompareTitle)}">
            </div>
            <div class="pbc-field-label" style="margin-bottom:12px">
                <span>متن راهنما</span>
                <input type="text" class="pbc-color-hex" style="flex:1;margin-right:10px" data-tb-field="shopCompareHint" value="${escapeHtml(item.shopCompareHint)}">
            </div>
            <div class="pbc-field-label" style="margin-bottom:12px">
                <span>موقعیت شمارش</span>
                <select class="pbc-select" data-tb-field="countPosition">
                    ${TOPBAR_SHOP_CART_COUNT_POSITION_OPTIONS.map(o => `<option value="${o.value}" ${item.countPosition === o.value ? 'selected' : ''}>${escapeHtml(o.label)}</option>`).join('')}
                </select>
            </div>
            <div class="pbc-grid" style="padding:0 0 12px">
                ${gseTile((zonePrefix + '-el-shop-compare-icon'), 'آیکون', 'fa-regular fa-image', true)}
                ${gseTile((zonePrefix + '-el-shop-compare-container'), 'کانتینر', 'fa-regular fa-square', true)}
            </div>
            <div class="pbc-grid" style="padding:0 0 12px">
                ${gseTile((zonePrefix + '-el-shop-compare-count'), 'تعداد', 'fa-solid fa-hashtag', true)}
                ${gseTile((zonePrefix + '-el-shop-compare-title'), 'عنوان', 'fa-solid fa-font', true)}
            </div>
            <div class="pbc-field-label" style="margin-bottom:12px">
                <span>نمایش</span>
                <select class="pbc-select" data-tb-field="shopCompareDisplay">
                    <option value="link" ${(item.shopCompareDisplay || 'link') === 'link' ? 'selected' : ''}>لینک به مقایسه</option>
                    <option value="dropdown" ${item.shopCompareDisplay === 'dropdown' ? 'selected' : ''}>کشویی (لیست کوتاه)</option>
                </select>
            </div>
            <div class="pbc-field-label" style="margin-bottom:12px">
                <span>مقایسه کشویی</span>
                <button type="button" class="pbc-social-icon-preview" data-gse-open="${zonePrefix}-el-shop-compare-dropdown" title="مقایسه کشویی"><i class="fa-solid fa-code-compare"></i></button>
            </div>
            ${topbarVisibilityStickyGapHtml(item)}`;
    }
    // «سربرگ ‹ نوار بالا» ‹ المان «محتوای کشویی» (Capture239). دراپ‌داون
    // «محتوا» طبق تصریح دقیق کاربر عیناً همون رفتار «انتخاب سربرگ»ی
    // صفحه‌ی «سربرگ (الگوی دلخواه)» رو داره (`renderPatternOptionsJs`).
    // علامت سوال کنار «محتوا» (که عکس مرجع نشون می‌داد) طبق قانون
    // سراسری این پنل حذف شد.
    function topbarDropdownContentFieldsHtml(item, zonePrefix) {
        return `
            <div class="pbc-field-label" style="margin-bottom:12px">
                <span>محتوا</span>
                <select class="pbc-select" data-tb-field="dropdownContentSelect">${renderPatternOptionsJs(item.dropdownContentSelect)}</select>
            </div>
            <div class="pbc-field-label" style="margin-bottom:12px">
                <span>آیکون</span>
                <button type="button" class="pbc-btn-small" data-tb-icon-pick="dropdownContentIcon">انتخاب</button>
            </div>
            <div class="pbc-grid" style="padding:0 0 12px">
                ${gseTile((zonePrefix + '-el-dropdown-content-cascade'), 'آبشاری', 'fa-regular fa-square', true)}
                ${gseTile((zonePrefix + '-el-dropdown-content-icon'), 'آیکون', 'fa-regular fa-image', true)}
            </div>
            ${topbarVisibilityStickyGapHtml(item)}`;
    }
    // «سربرگ ‹ نوار بالا» ‹ المان «نوار کناری بوم خاموش». کادر راهنمای
    // زرد/طلایی عکس مرجع طبق روال همیشگی این پنل با کلاس آبی
    // `.pbc-info-note` جایگزین شد.
    function topbarOffcanvasSidebarFieldsHtml(item, zonePrefix) {
        return `
            <div class="pbc-field-label" style="margin-bottom:12px">
                <span>مکان</span>
                <select class="pbc-select" data-tb-field="offcanvasSidebarPosition">
                    ${TOPBAR_OFFCANVAS_SIDEBAR_POSITION_OPTIONS.map(o => `<option value="${o.value}" ${item.offcanvasSidebarPosition === o.value ? 'selected' : ''}>${escapeHtml(o.label)}</option>`).join('')}
                </select>
            </div>
            <div class="pbc-field-label" style="margin-bottom:12px">
                <span>آیکون</span>
                <button type="button" class="pbc-btn-small" data-tb-icon-pick="offcanvasSidebarIcon">انتخاب</button>
            </div>
            <div class="pbc-grid" style="padding:0 0 12px">
                ${gseTile((zonePrefix + '-el-offcanvas-sidebar-icon'), 'آیکون', 'fa-regular fa-image', true)}
                ${gseTile((zonePrefix + '-el-offcanvas-sidebar-hidden'), 'نوار کناری مخفی', 'fa-regular fa-square', true)}
            </div>
            <p class="pbc-info-note" style="margin:0 0 12px">برای افزودن ابزارک‌ها در ناحیه بوم خاموش، به بخش نمایش ابزارک‌ها بروید.</p>
            ${topbarVisibilityStickyGapHtml(item)}`;
    }
    // «سربرگ ‹ نوار بالا» ‹ المان «الگوی دلخواه» (Capture239). «الگو»
    // طبق تصریح دقیق کاربر عیناً همون رفتار «انتخاب سربرگ» رو داره —
    // از همون `renderPatternOptionsJs()`ی «محتوای کشویی» reuse شد.
    function topbarCustomTemplateFieldsHtml(item) {
        return `
            <div class="pbc-field-label" style="margin-bottom:12px">
                <span>الگو</span>
                <select class="pbc-select" data-tb-field="customTemplateSelect">${renderPatternOptionsJs(item.customTemplateSelect)}</select>
            </div>
            <div class="pbc-field-label" style="margin-bottom:6px">
                <span>اندازه</span>
                <input type="number" class="pbc-color-hex" style="flex:1;margin-right:10px" placeholder="" data-tb-field="customTemplateSize.value" value="${escapeHtml(item.customTemplateSize.value)}">
            </div>
            <input type="range" class="pb-slider" style="width:100%;margin-bottom:12px" min="0" max="500" data-tb-field="customTemplateSize.value" value="${item.customTemplateSize.value || 0}">
            ${topbarVisibilityStickyGapHtml(item)}`;
    }
    // «سربرگ ‹ نوار بالا» ‹ المان «کد کوتاه دلخواه».
    function topbarCustomShortcodeFieldsHtml(item) {
        return `
            <div class="pbc-field-label" style="margin-bottom:6px"><span>کد کوتاه دلخواه</span></div>
            <textarea class="pbc-input" rows="5" style="width:100%;min-height:100px;resize:vertical;margin-bottom:12px" placeholder="Insert shortcode or HTML" data-tb-field="customShortcodeCode">${escapeHtml(item.customShortcodeCode)}</textarea>
            ${topbarVisibilityStickyGapHtml(item)}`;
    }
    // «سربرگ ‹ نوار بالا» ‹ المان «آواتار کاربر وارد شده» (Capture243).
    // «آواتار» یک هدف تنهاست (نه جفت‌کاشی)، پس از همون دکمه‌ی مربعِ
    // کوچیک تک‌هدفه استفاده شد — دقیقاً مثل «طرح خط»/«سبد خرید کشویی».
    function topbarLoggedInAvatarFieldsHtml(item, zonePrefix) {
        return `
            <div class="pbc-field-label" style="margin-bottom:6px">
                <span>اندازه</span>
                <input type="number" class="pbc-color-hex" style="flex:1;margin-right:10px" placeholder="" data-tb-field="avatarSize.value" value="${escapeHtml(item.avatarSize.value)}">
            </div>
            <input type="range" class="pb-slider" style="width:100%;margin-bottom:12px" min="0" max="200" data-tb-field="avatarSize.value" value="${item.avatarSize.value || 0}">
            <div class="pbc-field-label" style="margin-bottom:12px">
                <span>لینک</span>
                <input type="text" class="pbc-color-hex" style="flex:1;margin-right:10px" dir="ltr" data-tb-field="link" value="${escapeHtml(item.link)}">
            </div>
            <div class="pbc-field-label" style="margin-bottom:12px">
                <span>آواتار</span>
                <button type="button" class="pbc-social-icon-preview" data-gse-open="${zonePrefix}-el-avatar-style" title="آواتار"><i class="fa-regular fa-user"></i></button>
            </div>
            ${topbarVisibilityStickyGapHtml(item)}`;
    }
    // «سربرگ ‹ نوار بالا» ‹ المان «انتخاب زبان» — آخرین نوع «المان» نوار
    // بالا. کادر راهنمای زرد/طلاییِ عکس مرجع (وابستگی به WPML) طبق روال
    // همیشگی این پنل با `.pbc-info-note` آبی جایگزین شد. سه ردیف رنگی
    // پایانی («Current language»/«پس‌زمینه»/«Inner color») برخلاف بقیه‌ی
    // این پنل، پاپ‌آپ GSE نیستن — پاپ‌آپ ساده‌ی انتخاب رنگ (همون سیستم
    // «باکس رنگ اختیاری»ی ماوس جادویی، پورت‌شده برای ردیف‌های داینامیک).
    function topbarLanguageSwitcherFieldsHtml(item) {
        return `
            <div class="pbc-info-note" style="margin:0 0 12px">مطمئن شوید که WPML فعال است و حداقل دو زبان تنظیم شده است.</div>
            <div class="pbc-field-label" style="margin-bottom:12px">
                <span>عنوان</span>
                <input type="text" class="pbc-color-hex" style="flex:1;margin-right:10px" placeholder="نام ترجمه شود" data-tb-field="languageTitle" value="${escapeHtml(item.languageTitle)}">
            </div>
            ${topbarPillToggleHtml(item, 'languageToggleModeEnabled', 'حالت تغییر وضعیت')}
            ${topbarPillToggleHtml(item, 'languageShowFlag', 'پرچم')}
            <div class="pbc-field-label" style="margin-bottom:12px">
                <span>Current language</span>
                <button type="button" class="pbc-color-swatch-optional" style="${optionalColorSwatchStyle(item.languageCurrentColor)}" data-tb-color-pick="languageCurrentColor"></button>
            </div>
            <div class="pbc-field-label" style="margin-bottom:12px">
                <span>پس زمینه</span>
                <button type="button" class="pbc-color-swatch-optional" style="${optionalColorSwatchStyle(item.languageBgColor)}" data-tb-color-pick="languageBgColor"></button>
            </div>
            <div class="pbc-field-label" style="margin-bottom:12px">
                <span>Inner color</span>
                <button type="button" class="pbc-color-swatch-optional" style="${optionalColorSwatchStyle(item.languageInnerColor)}" data-tb-color-pick="languageInnerColor"></button>
            </div>
            ${topbarVisibilityStickyGapHtml(item)}`;
    }
    // ثبت مشترک هر ۳ ناحیه — طبق درخواست صریح کاربر («تمام المان‌ها باید
    // بین چپ/وسط/راست قابل‌جابجایی باشن»)، هر ۳ نمونه‌ی SortableJS یک
    // `group` مشترک می‌گیرن؛ این registry اجازه می‌ده onEnd هر نمونه به
    // items/render/syncDraft ناحیه‌ی مبدأ **و** مقصد دسترسی داشته باشه،
    // چون این دو تا closure کاملاً جدا (دو فراخوانی مستقل از همین تابع)ان.
    const topbarZoneRegistry = {};
    function createElementZoneRepeater(listElId, addBtnId, initialItems, headerLabel, draftKey, previewField, zonePrefix = 'topbar') {
        const listEl = document.getElementById(listElId);
        let items = (initialItems || []).map(it => ({
            id: it.id || ('el' + Math.random().toString(36).slice(2)), type: it.type || '', open: false,
            ...defaultLogoFields(), ...defaultMenuFields(), ...defaultImageFields(), ...defaultSearchFields(), ...defaultButtonFields(), ...defaultDividerFields(), ...defaultSocialFields(), ...defaultLoginPopupFields(), ...defaultIconTextFields(), ...defaultIconSubtitleFields(), ...defaultShopCartFields(), ...defaultShopWishlistFields(), ...defaultShopCompareFields(), ...defaultDropdownContentFields(), ...defaultOffcanvasSidebarFields(), ...defaultCustomTemplateFields(), ...defaultCustomShortcodeFields(), ...defaultLoggedInAvatarFields(), ...defaultLanguageSwitcherFields(), ...(it.type ? it : {}),
        }));
        let sortable = null;
        function syncDraft() {
            const clean = items.map(({ open, ...rest }) => rest);
            draft[draftKey] = clean;
            if (previewField) sendPreview(previewField, clean);
        }
        function renderItem(item, idx) {
            if (!item.open) {
                const title = topbarElementLabel(item.type);
                return `
                    <div class="pbc-social-row" data-idx="${idx}">
                        <button type="button" data-tb-remove="${idx}" title="حذف"><i class="fa-solid fa-xmark"></i></button>
                        <button type="button" data-tb-duplicate="${idx}" title="کپی"><i class="fa-regular fa-copy"></i></button>
                        <span class="pbc-social-row-title" data-tb-expand="${idx}" title="${escapeHtml(title)}">${escapeHtml(title)}</span>
                        <button type="button" data-tb-expand="${idx}" title="باز کردن"><i class="fa-solid fa-chevron-left"></i></button>
                        <button type="button" class="pbc-social-drag-handle" title="جابه‌جایی"><i class="fa-solid fa-bars"></i></button>
                    </div>`;
            }
            // وقتی نوعی انتخاب شده، هدر کارت اسم همون المان رو نشون می‌ده
            // (نه دیگه متن عمومی «افزودن ...» — طبق عکس مرجع «حالت انتخاب
            // منو» که هدرش «لوگو» بود).
            const cardHeaderText = item.type ? topbarElementLabel(item.type) : headerLabel;
            return `
                <div class="pbc-font-card" data-idx="${idx}" style="margin:0 0 8px">
                    <div class="pbc-font-card-header">
                        <span>${escapeHtml(cardHeaderText)}</span>
                        <div class="pbc-font-card-header-icons">
                            <button type="button" data-tb-remove="${idx}" title="حذف"><i class="fa-solid fa-xmark"></i></button>
                            <button type="button" data-tb-duplicate="${idx}" title="کپی"><i class="fa-regular fa-copy"></i></button>
                            <button type="button" data-tb-collapse="${idx}" title="جمع‌کردن"><i class="fa-solid fa-chevron-up"></i></button>
                            <button type="button" class="pbc-social-drag-handle" title="جابه‌جایی"><i class="fa-solid fa-bars"></i></button>
                        </div>
                    </div>
                    <div class="pbc-font-card-body">
                        <div class="pbc-field-label" style="margin-bottom:${TOPBAR_TYPES_WITH_FIELDS.includes(item.type) ? '12px' : '0'}">
                            <span>المان</span>
                            <select class="pbc-select" data-tb-field="type">
                                ${TOPBAR_ELEMENT_TYPES.map(t => `<option value="${t.value}" ${item.type === t.value ? 'selected' : ''}>${escapeHtml(t.label)}</option>`).join('')}
                            </select>
                        </div>
                        ${item.type === 'logo' ? topbarLogoFieldsHtml(item, zonePrefix + '-el-logo-slogan') : ''}
                        ${item.type === 'logo-alt' ? topbarLogoFieldsHtml(item, zonePrefix + '-el-logo-alt-slogan') : ''}
                        ${item.type === 'menu' ? topbarMenuFieldsHtml(item) : ''}
                        ${item.type === 'image' ? topbarImageFieldsHtml(item, idx, listElId, zonePrefix) : ''}
                        ${item.type === 'search' ? topbarSearchFieldsHtml(item, zonePrefix) : ''}
                        ${item.type === 'button' ? topbarButtonFieldsHtml(item, zonePrefix) : ''}
                        ${item.type === 'divider' ? topbarDividerFieldsHtml(item, zonePrefix) : ''}
                        ${item.type === 'social' ? topbarSocialElementFieldsHtml(item) : ''}
                        ${item.type === 'login-popup' ? topbarLoginPopupFieldsHtml(item, zonePrefix) : ''}
                        ${item.type === 'icon-text' ? topbarIconTextFieldsHtml(item, zonePrefix) : ''}
                        ${item.type === 'icon-subtitle' ? topbarIconSubtitleFieldsHtml(item, zonePrefix) : ''}
                        ${item.type === 'shop-cart' ? topbarShopCartFieldsHtml(item, zonePrefix) : ''}
                        ${item.type === 'shop-wishlist' ? topbarShopWishlistFieldsHtml(item, zonePrefix) : ''}
                        ${item.type === 'shop-compare' ? topbarShopCompareFieldsHtml(item, zonePrefix) : ''}
                        ${item.type === 'dropdown-content' ? topbarDropdownContentFieldsHtml(item, zonePrefix) : ''}
                        ${item.type === 'offcanvas-sidebar' ? topbarOffcanvasSidebarFieldsHtml(item, zonePrefix) : ''}
                        ${item.type === 'custom-template' ? topbarCustomTemplateFieldsHtml(item) : ''}
                        ${item.type === 'custom-shortcode' ? topbarCustomShortcodeFieldsHtml(item) : ''}
                        ${item.type === 'logged-in-avatar' ? topbarLoggedInAvatarFieldsHtml(item, zonePrefix) : ''}
                        ${item.type === 'language-switcher' ? topbarLanguageSwitcherFieldsHtml(item) : ''}
                    </div>
                </div>`;
        }
        function render() {
            listEl.innerHTML = items.map((item, idx) => renderItem(item, idx)).join('');
            if (sortable) sortable.destroy();
            sortable = Sortable.create(listEl, {
                handle: '.pbc-social-drag-handle',
                animation: 150,
                group: 'pbc-' + zonePrefix + '-elements',
                // native HTML5 DnD بین چند drop zone خواهر (سه ناحیه‌ی
                // چپ/وسط/راست) طبق تجربه‌ی مستندشده‌ی همین پروژه (ادامه۳۱
                // در CLAUDE.md، برای جابجایی کانتینرها) رفتار dragover/
                // dragenter/dragleave ناپایدار داره؛ forceFallback باعث
                // می‌شه SortableJS از منطق mouse/pointer خودش استفاده کنه
                // که هم قابل‌اعتمادتره هم قابل‌تست با شبیه‌سازی موس واقعی.
                forceFallback: true,
                onEnd: function (evt) {
                    const fromReg = topbarZoneRegistry[evt.from.id];
                    const toReg = topbarZoneRegistry[evt.to.id];
                    if (!fromReg || !toReg) return;
                    if (evt.from === evt.to) {
                        if (evt.oldIndex === evt.newIndex) return;
                        const moved = fromReg.items.splice(evt.oldIndex, 1)[0];
                        fromReg.items.splice(evt.newIndex, 0, moved);
                        fromReg.syncDraft();
                        fromReg.render();
                        return;
                    }
                    // جابجایی واقعی بین دو ناحیه‌ی مجزا (مثلاً راست→چپ) —
                    // آیتم از آرایه‌ی مبدأ حذف و به آرایه‌ی مقصد اضافه
                    // می‌شه؛ هر دو ناحیه دوباره از روی دیتای واقعی‌شون
                    // render/syncDraft می‌شن (بدون تکیه به جابجایی خامِ DOM
                    // خودِ SortableJS).
                    const moved = fromReg.items.splice(evt.oldIndex, 1)[0];
                    toReg.items.splice(evt.newIndex, 0, moved);
                    fromReg.syncDraft();
                    toReg.syncDraft();
                    fromReg.render();
                    toReg.render();
                },
            });
        }
        topbarZoneRegistry[listElId] = { get items() { return items; }, render, syncDraft };
        listEl.addEventListener('click', function (e) {
            const removeBtn = e.target.closest('[data-tb-remove]');
            if (removeBtn) { items.splice(+removeBtn.dataset.tbRemove, 1); syncDraft(); render(); return; }
            const dupBtn = e.target.closest('[data-tb-duplicate]');
            if (dupBtn) {
                const i = +dupBtn.dataset.tbDuplicate;
                items.splice(i + 1, 0, { ...items[i], id: 'el' + Math.random().toString(36).slice(2) });
                syncDraft(); render(); return;
            }
            const expandBtn = e.target.closest('[data-tb-expand]');
            if (expandBtn) { items[+expandBtn.dataset.tbExpand].open = true; render(); return; }
            const collapseBtn = e.target.closest('[data-tb-collapse]');
            if (collapseBtn) { items[+collapseBtn.dataset.tbCollapse].open = false; render(); return; }
            const gapLinkBtn = e.target.closest('[data-tb-gap-link]');
            if (gapLinkBtn) {
                const idx = +gapLinkBtn.closest('[data-idx]').dataset.idx;
                items[idx].gap.linked = !items[idx].gap.linked;
                syncDraft(); render(); return;
            }
            const imgPickBtn = e.target.closest('[data-tb-image-pick]');
            if (imgPickBtn) {
                const fileEl = document.getElementById(imgPickBtn.dataset.tbImagePick);
                fileEl.value = ''; // اجازه‌ی انتخاب دوباره‌ی همون فایل
                fileEl.click();
                return;
            }
            const imgRemoveBtn = e.target.closest('[data-tb-image-remove]');
            if (imgRemoveBtn) {
                const idx = +imgRemoveBtn.closest('[data-idx]').dataset.idx;
                items[idx].image = '';
                syncDraft(); render(); return;
            }
            const pillBtn = e.target.closest('[data-tb-pill]');
            if (pillBtn) {
                const idx = +pillBtn.closest('[data-idx]').dataset.idx;
                const field = pillBtn.dataset.tbPill;
                items[idx][field] = !items[idx][field];
                syncDraft(); render(); return;
            }
            const iconPickBtn = e.target.closest('[data-tb-icon-pick]');
            if (iconPickBtn) {
                const idx = +iconPickBtn.closest('[data-idx]').dataset.idx;
                const field = iconPickBtn.dataset.tbIconPick;
                openIconPicker(cls => { items[idx][field] = cls; syncDraft(); render(); });
                return;
            }
            const gotoBtn = e.target.closest('[data-tb-goto]');
            if (gotoBtn) { showPage(gotoBtn.dataset.tbGoto); return; }
            const colorPickBtn = e.target.closest('[data-tb-color-pick]');
            if (colorPickBtn) {
                const idx = +colorPickBtn.closest('[data-idx]').dataset.idx;
                const field = colorPickBtn.dataset.tbColorPick;
                colorPicker.open(colorPickBtn, items[idx][field] || '', false, (val) => {
                    items[idx][field] = val;
                    syncDraft();
                    colorPickBtn.setAttribute('style', optionalColorSwatchStyle(val));
                });
                return;
            }
        });
        // اندازه/اندازه در چسبان (عدد+اسلایدر) نیاز به sync دوطرفه‌ی فوری
        // دارن (بدون رندر دوباره، وگرنه فوکوس گم می‌شه) — دقیقاً همون
        // الگوی «هم‌ردیف عدد و اسلایدر» که در بقیه‌ی این پنل استفاده شده.
        listEl.addEventListener('input', function (e) {
            const field = e.target.closest('[data-tb-field]');
            if (!field) return;
            const idx = +field.closest('[data-idx]').dataset.idx;
            const fieldVal = field.type === 'checkbox' ? field.checked : field.value;
            setNestedField(items[idx], field.dataset.tbField, fieldVal);
            syncDraft();
            const twinSelector = field.type === 'range' ? 'input[type=number]' : 'input[type=range]';
            // طبق قانون تک‌خطی، عدد و اسلایدر الان همیشه هم‌والد مستقیم
            // نیستن (عدد کنار لیبل، اسلایدر خط بعد) — دامنه‌ی جستجو تا
            // کل کارت آیتم گسترش یافت؛ چون `data-tb-field` هر فیلد داخل
            // یک آیتم منحصربه‌فرده، بی‌خطره.
            const twin = field.closest('[data-idx]').querySelector(twinSelector + '[data-tb-field="' + field.dataset.tbField + '"]');
            if (twin) twin.value = field.value;
            // پیش‌نمایش تصویر «تصویر» باید با هر keystroke زنده بشه، بدون
            // یک render() کامل (که فوکوس باکس آدرس رو گم می‌کرد) — دقیقاً
            // همون منطق syncHeaderLogoPreview صفحه‌ی «سربرگ ‹ لوگو».
            if (field.dataset.tbField === 'image') {
                const card = field.closest('[data-idx]');
                const wrap = card.querySelector('[data-tb-image-preview]');
                const img = card.querySelector('[data-tb-image-preview-img]');
                if (wrap && img) {
                    if (field.value) { img.src = field.value; wrap.style.display = ''; } else { wrap.style.display = 'none'; }
                }
            }
        });
        listEl.addEventListener('change', function (e) {
            if (e.target.type === 'file' && e.target.id.startsWith('pbcTbImageFile_')) {
                const idx = +e.target.closest('[data-idx]').dataset.idx;
                const file = e.target.files && e.target.files[0];
                if (!file) return;
                const reader = new FileReader();
                reader.onload = () => { if (pbcImageTooBig(reader.result)) { e.target.value = ''; return; } items[idx].image = reader.result; syncDraft(); render(); };
                reader.readAsDataURL(file);
                return;
            }
            const field = e.target.closest('[data-tb-field]');
            if (!field) return;
            const idx = +field.closest('[data-idx]').dataset.idx;
            const path = field.dataset.tbField;
            const fieldVal = field.type === 'checkbox' ? field.checked : field.value;
            setNestedField(items[idx], path, fieldVal);
            syncDraft();
            if (path.startsWith('gap.') && items[idx].gap.linked) {
                const val = field.value;
                ['top', 'right', 'bottom', 'left'].forEach(side => { items[idx].gap[side] = val; });
                render();
                return;
            }
            if (path === 'type' || path === 'searchType') render();
        });
        document.getElementById(addBtnId).addEventListener('click', () => {
            items.push({ id: 'el' + Math.random().toString(36).slice(2), type: '', open: true, ...defaultLogoFields(), ...defaultMenuFields(), ...defaultImageFields(), ...defaultSearchFields(), ...defaultButtonFields(), ...defaultDividerFields(), ...defaultSocialFields(), ...defaultLoginPopupFields(), ...defaultIconTextFields(), ...defaultIconSubtitleFields(), ...defaultShopCartFields(), ...defaultShopWishlistFields(), ...defaultShopCompareFields(), ...defaultDropdownContentFields(), ...defaultOffcanvasSidebarFields(), ...defaultCustomTemplateFields(), ...defaultCustomShortcodeFields(), ...defaultLoggedInAvatarFields(), ...defaultLanguageSwitcherFields() });
            syncDraft();
            render();
        });
        syncDraft();
        render();
    }
    createElementZoneRepeater('pbcTopbarLeftList', 'pbcTopbarLeftAddBtn', window.pbcInitialHeaderTopbarLeft, 'افزودن المان به سمت چپ', 'header_topbar_left', 'topbar_left', 'topbar');
    createElementZoneRepeater('pbcTopbarCenterList', 'pbcTopbarCenterAddBtn', window.pbcInitialHeaderTopbarCenter, 'افزودن المان به ناحیه وسط', 'header_topbar_center', 'topbar_center', 'topbar');
    createElementZoneRepeater('pbcTopbarRightList', 'pbcTopbarRightAddBtn', window.pbcInitialHeaderTopbarRight, 'افزودن المان به سمت راست', 'header_topbar_right', 'topbar_right', 'topbar');
    // «سربرگ (اصلی)» و «سربرگ (نوار پائین)» — طبق درخواست صریح کاربر
    // («کلیه آیتم‌های سربرگ (نوار بالا) ... را به سربرگ اصلی و سربرگ
    // نوار پائین کپی کن ... محتویات داخلی ۱۰۰٪ شبیه به هم است»)، عیناً
    // همون سه ناحیه‌ی چپ/وسط/راست، همون ۲۰ نوع المان، فقط با Setting/
    // GSE-key مستقل (`zonePrefix` جدا: 'main'/'bottombar') تا استایل و
    // محتوای هر سه صفحه کاملاً مستقل از هم بمونه.
    // «سربرگ ‹ سربرگ (اصلی)» — sections/header-main.js (همین نقطه، همون ترتیب)
    initHeaderMainSection({ createElementZoneRepeater });
    // «سربرگ ‹ سربرگ (نوار پائین)» — sections/header-bottom.js (همین نقطه، همون ترتیب)
    initHeaderBottomSection({ createElementZoneRepeater });
    // «پاورقی ‹ پاورقی (نوار بالا)» — sections/footer-top.js (همین نقطه، همون ترتیب)
    initFooterTopSection({ createElementZoneRepeater });
    // «پاورقی ‹ پاورقی (نوار پائین)» — sections/footer-bottom.js (همین نقطه، همون ترتیب)
    initFooterBottomSection({ createElementZoneRepeater });
    // «سربرگ (موبایل)» ‹ «اجزای سربرگ موبایل» — sections/header-mobile.js (همین نقطه، همون ترتیب)
    initHeaderMobileZones({ createElementZoneRepeater });

    /* ═════════════════════ کاشی «جعبه‌ای» (استایل کلی سایت) — رفتارش رو از
       همون «طرح‌بندی» می‌گیره (تصمیم صریح کاربر) — یعنی مستقیم
       layout_mode رو به 'boxed' ست می‌کنه، نه یک پاپ‌آپ جدا. هر دو UI
       (این کاشی + دراپ‌داون «طرح‌بندی») روی یک Setting واحدن، پس با هم
       sync می‌شن. ═════════════════════ */
    const boxedTile = document.getElementById('pbcSetBoxedLayout');
    boxedTile.addEventListener('click', () => {
        draft.layout_mode = 'boxed';
        boxedTile.classList.add('active');
        layoutBtnLabel.textContent = 'جعبه‌ای';
        layoutMenu.querySelectorAll('[data-layout]').forEach(o => o.classList.toggle('active', o.dataset.layout === 'boxed'));
        sendPreview('layout_mode', 'boxed');
    });
    // برعکسش هم درست باشه: اگه کاربر از خودِ دراپ‌داون «طرح‌بندی» یک
    // گزینه‌ی غیر از «جعبه‌ای» رو انتخاب کرد، کادر آبیِ این کاشی خاموش بشه.
    layoutMenu.querySelectorAll('[data-layout]').forEach(opt => {
        opt.addEventListener('click', () => {
            boxedTile.classList.toggle('active', opt.dataset.layout === 'boxed');
        });
    });

    /* ═════════════════════ لینک مستقیم به یک بخش پنل (دکمه‌ی مداد روی سایت) ═════════════════════
       از صفحه‌ی محصول (فقط برای ادمین) دکمه‌ی مداد کنار هر المان می‌گذارد و با این
       پارامترها پنل را روی همان بخش باز می‌کند:
         ?goto=<data-page>   صفحه‌ی پنل (مثلاً shop-single-settings)
         &field=<id>         فیلدی که باید اسکرول و برجسته شود (فقط id امن یا disable-features)
         &gse=<کلید هدف>     پاپ‌آپ استایل همان المان
         &preview=<مسیر>     صفحه‌ای که آیفریم پیش‌نمایش باید نشان بدهد (فقط مسیر همین سایت) */
    // باز کردن یک بخش پنل: صفحه + (اختیاری) فیلد برجسته + (اختیاری) پاپ‌آپ استایل
    function pbcOpenTarget(go, field, gseKey) {
        if (!go || !Array.from(document.querySelectorAll('.pbc-page')).some(p => p.dataset.page === go)) return false;
        showPage(go);
        if (field && /^[A-Za-z0-9_-]+$/.test(field)) {
            setTimeout(() => {
                const el = field === 'disable-features'
                    ? document.querySelector('[data-shop-single-disable-feature]')
                    : document.getElementById(field);
                if (!el) return;
                el.scrollIntoView({ block: 'center' });
                const box = el.closest('.pbc-field') || el;
                box.style.transition = 'box-shadow .3s';
                box.style.boxShadow = '0 0 0 2px #1967d2';
                setTimeout(() => { box.style.boxShadow = ''; }, 2200);
            }, 80);
        }
        if (gseKey && GSE_TARGETS[gseKey]) gseOpen(gseKey);
        return true;
    }
    (function openFromQuery() {
        const q = new URLSearchParams(window.location.search);
        const go = q.get('goto'), field = q.get('field'), gseKey = q.get('gse');
        let pv = q.get('preview');
        // بعد از رفرش: آخرین صفحه‌ای که در آیفریم پیش‌نمایش بوده (ذخیره‌شده در آدرس/سشن)
        if (!pv) { try { pv = sessionStorage.getItem('pbcPreviewPath'); } catch (e) { /* بدون storage */ } }
        const validPreview = pv && pv.charAt(0) === '/' && pv.charAt(1) !== '/';
        pbcOpenTarget(go, field, gseKey);
        // بعد از showPage تا ناوبری خودکار «تسویه حساب» به مرحله‌ی اول، آدرس درخواستی را بازنویسی نکند
        if (validPreview) iframe.src = pv;
        // لینک مستقیم به پاپ‌آپ استایل: بعد از لود شدن آیفریم روی المان هدف تمرکز شود
        if (gseKey && GSE_TARGETS[gseKey]) {
            iframe.addEventListener('load', function onFirstLoad() {
                iframe.removeEventListener('load', onFirstLoad);
                setTimeout(() => gseFocusTarget(GSE_TARGETS[gseKey]), 300);
            });
        }
    })();
    // حفظ صفحه‌ی پیش‌نمایش با رفرش: هر ناوبری آیفریم مسیرش را در آدرس پنل (?preview=) و sessionStorage نگه می‌دارد
    iframe.addEventListener('load', function () {
        try {
            const loc = iframe.contentWindow.location;
            const path = loc.pathname + loc.search;
            if (path.charAt(0) !== '/') return;
            sessionStorage.setItem('pbcPreviewPath', path);
            const u = new URL(window.location.href);
            u.search = '?preview=' + encodeURIComponent(path);
            window.history.replaceState(null, '', u.toString());
        } catch (e) { /* آیفریم cross-origin یا هنوز خالی */ }
    });
    // دکمه‌ی مداد داخل آیفریم پیش‌نمایش (پیام از سایت) → همان بخش پنل باز شود
    window.addEventListener('message', function (e) {
        if (e.origin !== window.location.origin || !e.data || e.data.source !== 'pb-edit') return;
        pbcOpenTarget(String(e.data.page || ''), e.data.field ? String(e.data.field) : null, e.data.gse ? String(e.data.gse) : null);
    });
});
