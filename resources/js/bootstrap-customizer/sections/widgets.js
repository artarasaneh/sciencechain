// «ابزارک‌ها» (بوت‌استرپ کاستومایزر) — پنل واقعی مدیریت Widget/WidgetZone
// (دقیقاً همون تصمیم معماری «فهرست‌ها» — ر.ک. sections/menus.js). کل JS این
// بخش در همین فایل: widgetsPanel + کاتالوگ + همه‌ی توابع widgets*/WIDGET_*.
// bootstrap-customizer.js فقط import و initWidgetsSection() رو صدا می‌زنه،
// بلافاصله بعد از initMenusSection() (ترتیب اجرای قبلی حفظ شده).
//
// از ۲۰۲۶-۱۰-۱۱، به دستور صریح کاربر، نوع «HTML» طبق RULES.md ۴.۱۰ (الگوی
// مرجع: header-logo) به `./widgets/html.js` منتقل شده — اولین زیرفایلِ
// per-type (نقشه‌ی کامل همون فایل). بقیه‌ی ۱۸ نوع هنوز همین‌جا هستن؛
// الگوی مشابه برای هرکدوم، هروقت لمس شدن.
// نقشه‌ی کامل فایل‌های این بخش:
// ① پنل (ظاهر):     resources/views/admin/themes/bootstrap-customizer/widgets.blade.php
// ② پنل (رفتار JS): همین فایل
// ③ ذخیره (PHP):     WidgetController/WidgetZoneController/WidgetAssignmentController
//                    (مستقل از BootstrapCustomizerController، چون سیستم واقعی
//                    Widget/WidgetZone است، نه یک Setting کاستومایزر)
// ④ رندر سایت:       resources/views/widgets/{zone,list,types/*}.blade.php
//                    (از app/Services/WidgetManager.php صدا زده می‌شه)
// نقاط اتصال مشترک («دست نزن» طبق قانون ۴.۱۰.۶ — فقط همین‌جا ذکر می‌شن):
// WIDGET_GSE_SUBTARGETS/widgetsGseTargetKey/widgetsGseParseTarget/gseWidgetInstances
// (در bootstrap-customizer.js می‌مونن، چون داخل موتور مشترک GSE instance‌محور
// تنیده شدن، نه مخصوص همین بخش)؛ initGsePopup/gseOpen (customizer/gse-popup.js).
//
// 🐛 رفع‌شده (در commit جدا): menusApiFetch/menusApiErrorMessage قبلاً export
// نشده بودن (فقط menusEscapeHtml export شده بود) — هر فراخوانی AJAX این بخش
// (بارگذاری zoneها/افزودن/کپی/حذف/ذخیره‌ی ابزارک) با «menusApiFetch is not
// defined» می‌شکست. حالا initMenusSection هر دو را return می‌کند.

import { menusEscapeHtml } from './menus.js';
// طبق قانون ۴.۱۰ RULES.md (الگوی مرجع: header-logo) — نوع ابزارک «HTML»
// به یک ماژول مستقل منتقل شده (نقشه‌ی کامل بالای همون فایل).
import {
    widgetsRenderHtmlFields, widgetsRenderPlainHtmlFields,
    widgetsWireHtmlEvents, widgetsWirePlainHtmlEvents,
} from './widgets/html.js';
// طبق قانون ۴.۱۰ RULES.md (الگوی مرجع: header-logo) — نوع ابزارک «RSS»
// به یک ماژول مستقل منتقل شده (نقشه‌ی کامل بالای همون فایل).
import { widgetsRenderRssFields, widgetsWireRssEvents } from './widgets/rss.js';
// طبق قانون ۴.۱۰ RULES.md (الگوی مرجع: header-logo) — نوع ابزارک «آخرین
// دیدگاه‌ها» به یک ماژول مستقل منتقل شده (نقشه‌ی کامل بالای همون فایل).
import { widgetsRenderRecentCommentsFields, widgetsWireRecentCommentsEvents } from './widgets/recent-comments.js';
// طبق قانون ۴.۱۰ RULES.md (الگوی مرجع: header-logo) — نوع ابزارک «ابر
// برچسب» به یک ماژول مستقل منتقل شده (نقشه‌ی کامل بالای همون فایل).
import { widgetsRenderTagCloudFields, widgetsWireTagCloudEvents } from './widgets/tag-cloud.js';
// طبق قانون ۴.۱۰ RULES.md (الگوی مرجع: header-logo) — نوع ابزارک
// «اطلاعات» به یک ماژول مستقل منتقل شده (نقشه‌ی کامل بالای همون فایل).
import { widgetsRenderInfoFields } from './widgets/info.js';
// طبق قانون ۴.۱۰ RULES.md (الگوی مرجع: header-logo) — نوع ابزارک
// «بایگانی‌ها» به یک ماژول مستقل منتقل شده (نقشه‌ی کامل بالای همون فایل).
import { widgetsRenderArchivesFields, widgetsWireArchivesEvents } from './widgets/archives.js';
// طبق قانون ۴.۱۰ RULES.md (الگوی مرجع: header-logo) — نوع ابزارک
// «برگه‌ها» به یک ماژول مستقل منتقل شده (نقشه‌ی کامل بالای همون فایل).
import { widgetsRenderPagesFields, widgetsWirePagesEvents } from './widgets/pages.js';
// طبق قانون ۴.۱۰ RULES.md (الگوی مرجع: header-logo) — نوع ابزارک
// «تصویر» به یک ماژول مستقل منتقل شده (نقشه‌ی کامل بالای همون فایل).
import { widgetsRenderImageFields, widgetsWireImageEvents } from './widgets/image.js';
// طبق قانون ۴.۱۰ RULES.md (الگوی مرجع: header-logo) — نوع ابزارک
// «تقویم» به یک ماژول مستقل منتقل شده (نقشه‌ی کامل بالای همون فایل).
import { widgetsRenderCalendarFields } from './widgets/calendar.js';
// طبق قانون ۴.۱۰ RULES.md (الگوی مرجع: header-logo) — نوع ابزارک
// «جستجو» به یک ماژول مستقل منتقل شده (نقشه‌ی کامل بالای همون فایل).
import { widgetsRenderSearchFields } from './widgets/search.js';
// طبق قانون ۴.۱۰ RULES.md (الگوی مرجع: header-logo) — نوع ابزارک
// «جستجوی محصول» به یک ماژول مستقل منتقل شده (نقشه‌ی کامل بالای همون فایل).
import { widgetsRenderProductSearchFields } from './widgets/product-search.js';
// طبق قانون ۴.۱۰ RULES.md (الگوی مرجع: header-logo) — نوع ابزارک
// «دسته‌ها» به یک ماژول مستقل منتقل شده (نقشه‌ی کامل بالای همون فایل).
import { widgetsRenderCategoriesFields, widgetsWireCategoriesEvents } from './widgets/categories.js';
// طبق قانون ۴.۱۰ RULES.md (الگوی مرجع: header-logo) — نوع ابزارک
// «دسته‌های محصولات» به یک ماژول مستقل منتقل شده (نقشه‌ی کامل بالای همون فایل).
import { widgetsRenderProductCategoriesFields, widgetsWireProductCategoriesEvents } from './widgets/product-categories.js';
// طبق قانون ۴.۱۰ RULES.md (الگوی مرجع: header-logo) — نوع ابزارک
// «سبد خرید» به یک ماژول مستقل منتقل شده (نقشه‌ی کامل بالای همون فایل).
import { widgetsRenderCartFields, widgetsWireCartEvents } from './widgets/cart.js';
// طبق قانون ۴.۱۰ RULES.md (الگوی مرجع: header-logo) — نوع ابزارک
// «صوت» به یک ماژول مستقل منتقل شده (نقشه‌ی کامل بالای همون فایل).
import { widgetsRenderAudioFields, widgetsWireAudioEvents } from './widgets/audio.js';
// طبق قانون ۴.۱۰ RULES.md (الگوی مرجع: header-logo) — نوع ابزارک
// «فیلم» به یک ماژول مستقل منتقل شده (نقشه‌ی کامل بالای همون فایل).
import { widgetsRenderVideoFields, widgetsWireVideoEvents } from './widgets/video.js';
// طبق قانون ۴.۱۰ RULES.md (الگوی مرجع: header-logo) — نوع ابزارک
// «فهرست راهبردی» به یک ماژول مستقل منتقل شده (نقشه‌ی کامل بالای همون فایل).
import { widgetsRenderNavMenuFields, widgetsWireNavMenuEvents } from './widgets/nav-menu.js';
// طبق قانون ۴.۱۰ RULES.md (الگوی مرجع: header-logo) — نوع ابزارک
// «فهرست محصولات» به یک ماژول مستقل منتقل شده (نقشه‌ی کامل بالای همون فایل).
import { widgetsRenderProductListFields, widgetsWireProductListEvents } from './widgets/product-list.js';
// طبق قانون ۴.۱۰ RULES.md (الگوی مرجع: header-logo) — نوع ابزارک «فهرست
// محصولات اخیراً مشاهده شده» به یک ماژول مستقل منتقل شده (نقشه‌ی کامل
// بالای همون فایل).
import { widgetsRenderRecentlyViewedFields, widgetsWireRecentlyViewedEvents } from './widgets/recently-viewed.js';
// طبق قانون ۴.۱۰ RULES.md (الگوی مرجع: header-logo) — نوع ابزارک «فیلتر
// محصولات بر اساس امتیاز» به یک ماژول مستقل منتقل شده (نقشه‌ی کامل
// بالای همون فایل).
import { widgetsRenderProductRatingFilterFields } from './widgets/product-rating-filter.js';
// طبق قانون ۴.۱۰ RULES.md (الگوی مرجع: header-logo) — نوع ابزارک «فیلتر
// محصولات بر اساس قیمت» به یک ماژول مستقل منتقل شده (نقشه‌ی کامل بالای
// همون فایل).
import { widgetsRenderProductPriceFilterFields } from './widgets/product-price-filter.js';
// طبق قانون ۴.۱۰ RULES.md (الگوی مرجع: header-logo) — نوع ابزارک «فیلترهای
// فعال محصول» به یک ماژول مستقل منتقل شده (نقشه‌ی کامل بالای همون فایل).
import { widgetsRenderProductActiveFiltersFields } from './widgets/product-active-filters.js';
// طبق قانون ۴.۱۰ RULES.md (الگوی مرجع: header-logo) — نوع ابزارک «فیلتر کردن
// محصولات بر اساس صفت» به یک ماژول مستقل منتقل شده (نقشه‌ی کامل بالای همون فایل).
import { widgetsBackfillProductAttributeFilter, widgetsRenderProductAttributeFilterFields, widgetsWireProductAttributeFilterEvents } from './widgets/product-attribute-filter.js';
// طبق قانون ۴.۱۰ RULES.md (الگوی مرجع: header-logo) — نوع ابزارک «محصولات بر اساس
// لیست امتیاز» به یک ماژول مستقل منتقل شده (نقشه‌ی کامل بالای همون فایل).
import { widgetsRenderProductTopRatedFields, widgetsWireProductTopRatedEvents } from './widgets/product-top-rated.js';
// طبق قانون ۴.۱۰ RULES.md (الگوی مرجع: header-logo) — نوع ابزارک «نقدهای محصول
// اخیر» به یک ماژول مستقل منتقل شده (نقشه‌ی کامل بالای همون فایل).
import { widgetsRenderProductRecentReviewsFields, widgetsWireProductRecentReviewsEvents } from './widgets/product-recent-reviews.js';
// طبق قانون ۴.۱۰ RULES.md (الگوی مرجع: header-logo) — ویرایشگر نوع ابزارک «نوشته‌های
// تازه» (recent_posts) در یک ماژول مستقل ساخته شده (نقشه‌ی کامل بالای همون فایل).
import { widgetsRenderRecentPostsFields, widgetsWireRecentPostsEvents } from './widgets/recent-posts.js';
// طبق قانون ۴.۱۰ RULES.md (الگوی مرجع: header-logo) — نوع ابزارک «کتابخانه آرت منتور»
// به یک ماژول مستقل منتقل شده (نقشه‌ی کامل بالای همون فایل).
import { widgetsRenderArtmentorLibraryFields, widgetsWireArtmentorLibraryEvents } from './widgets/artmentor-library.js';

/**
 * سیم‌کشی کامل پنل «ابزارک‌ها».
 * @param {{
 *   menusApiFetch: Function, menusApiErrorMessage: Function, escapeHtml: Function,
 *   sendPreview: Function, showPage: Function, openIconPicker: Function,
 *   renderPatternOptionsJs: Function, gseOpen: Function, widgetsGseTargetKey: Function,
 * }} deps
 */
export function initWidgetsSection({
    menusApiFetch, menusApiErrorMessage, escapeHtml, sendPreview, showPage,
    openIconPicker, renderPatternOptionsJs, gseOpen, widgetsGseTargetKey,
    // 🐛 رفع‌شده: widgetsOpenInstanceGse این چهار تا رو استفاده می‌کرد ولی پاس
    // داده نمی‌شدن ⇒ دکمه‌ی «کانتینر» هر ابزارک با «gseWidgetInstances is not
    // defined» می‌شکست و پاپ‌آپ GSE باز نمی‌شد.
    gseWidgetInstances, gseDeepMerge, gseDefaultData, gseNormalizeStyleData,
}) {

    /* ═══════════════════════════════════════════════════════════════
       «ابزارک‌ها» — روی همون سیستم واقعیِ Widget/WidgetZone کار می‌کنه
       (نه یک Setting تزئینی)، دقیقاً همون تصمیم معماری «فهرست‌ها».
       🐛 رفع‌شده (کامنت کهنه، چک نهایی ۲۰۲۶-۱۰-۱۹): اینجا قبلاً می‌گفت
       «فقط zoneهای فوتر نمایش داده می‌شن»، ولی خودِ `WidgetAssignmentController::panelZones()`
       از اول (PR #129) هم `sidebar` هم `offcanvas` رو هم برمی‌گردونه و این‌جا
       بدون فیلتر اضافه‌ای رندر می‌شن — لیست واقعیِ zoneهای این پنل:
       `footer-col-%` + `sidebar` + `offcanvas` (`header`/`footer-social` که
       در DB هم واقعاً وجود دارن، عمداً از فیلتر همون متد کنترلر بیرون‌اند).
       ═══════════════════════════════════════════════════════════════ */
    const widgetsPanel = { zones: [], currentZoneName: null };

    // کاتالوگ کامل انواع ابزارک — دقیقاً همون ۵۲ آیتمِ عکس/توضیح کاربر،
    // به همون ترتیب. فقط ۸ تا (روی ۵ نوع واقعیِ menu/social/html/
    // recent_posts) واقعاً رندر دارن؛ بقیه فقط ظاهری‌ان طبق پاسخ صریح
    // کاربر («حتی ظاهر رو هم بسازی مشکلی نیست، بعداً یادآوری کن ناتمومه»).
    // «متن» عمداً روی type واقعیِ html می‌شینه، نه text — چون رندرر واقعیِ
    // text.blade.php با escape ساده ({{ }}) نمایش می‌ده (فرمت‌های ویرایشگر
    // دیداری روش کار نمی‌کنن)، در حالی که html.blade.php دقیقاً بدون
    // escape ({!! !!}) رندر می‌شه — طبق تصمیم صریح کاربر بعد از دیدن این
    // تفاوت واقعی.
    const WIDGET_CATALOG = [
        { label: 'منوی طبقه بندی', type: 'menu' },
        // «بدون جعبه» پشت‌صحنه هم روی type=html می‌شینه (دقیقاً همون
        // رندرر بدون-escape که «متن» ازش استفاده می‌کنه)، ولی ویرایشگرش
        // ساده‌تره (بدون فیلد عنوان، بدون تب دیداری/کد) — طبق عکس ۱۲۷
        // که فقط یک باکس متنی ساده نشون داد. چون سه alias دیگه‌ی همین
        // type=html (متن/HTML سفارشی/HTML ساده) ویرایشگر «کامل» می‌خوان،
        // یک فلگ variant:'plain' موقع ساخت توی settings.editorVariant
        // ذخیره می‌شه تا widgetsRenderEditor بفهمه کدوم فرم رو نشون بده.
        { label: 'بدون جعبه', type: 'html', variant: 'plain' },
        { label: 'تبلیغات انحصاری', type: null },
        { label: 'تبلیغات ساده', type: 'ads' },
        { label: 'خبرنامه', type: null },
        { label: 'درباره ما', type: 'about' },
        { label: 'ساعات کاری', type: 'hours' },
        { label: 'شبکه های اجتماعی', type: 'social' },
        { label: 'لیست شیک', type: 'fancy-list' },
        { label: 'منوی دلخواه', type: 'custom-menu' },
        { label: 'لیست منوی دلخواه', type: 'custom-menu-list' },
        { label: 'لیست نوشته ها', type: 'posts-list' },
        { label: 'محتوای صفحه', type: 'page-content' },
        { label: 'نمونه کارها', type: 'portfolio' },
        { label: 'ورود-ثبت نام', type: 'login-register' },
        { label: 'پست ها و چرخ و فلک', type: 'post-carousel' },
        { label: 'گالری', type: 'gallery' },
        { label: 'HTML سفارشی', type: 'html' },
        { label: 'HTML ساده', type: 'html' },
        { label: 'RSS', type: 'rss' },
        { label: 'اسلایدر', type: null },
        { label: 'آخرین دیدگاه ها', type: 'recent_comments' },
        { label: 'ابر برچسب', type: 'tag_cloud' },
        { label: 'ابرچسب محصول', type: null },
        { label: 'اطلاعات', type: 'info' },
        { label: 'بایگانی ها', type: 'archives' },
        { label: 'برگه ها', type: 'pages' },
        { label: 'بلوک', type: null },
        { label: 'بندانگشتی برند آرت شاپ', type: null },
        { label: 'تصویر', type: 'image' },
        { label: 'تقویم', type: 'calendar' },
        { label: 'توضیحات برند آرت شاپ', type: null },
        { label: 'جستجو', type: 'search' },
        { label: 'جستجوی محصول', type: 'product_search' },
        { label: 'دسته ها', type: 'categories' },
        { label: 'دسته های محصول', type: 'product_categories' },
        { label: 'سبد خرید', type: 'cart' },
        { label: 'صوت', type: 'audio' },
        { label: 'فیلم', type: 'video' },
        { label: 'فهرست راهبردی', type: 'nav-menu' },
        { label: 'فهرست محصولات', type: 'product-list' },
        { label: 'فهرست محصولات اخیراً مشاهده شده', type: 'recently-viewed' },
        { label: 'فیلتر محصولات بر اساس امتیاز', type: 'product-rating-filter' },
        { label: 'فیلتر محصولات بر اساس قیمت', type: 'product-price-filter' },
        { label: 'فیلترهای فعال محصول', type: 'product-active-filters' },
        { label: 'فیلتر کردن محصولات بر اساس صفت', type: 'product-attribute-filter' },
        { label: 'متن', type: 'html' },
        { label: 'محصولات بر اساس لیست امتیاز', type: 'product-top-rated' },
        { label: 'منوی لایه ای برند آرت شاپ', type: null },
        { label: 'نقدهای محصول اخیر', type: 'product-recent-reviews' },
        { label: 'نوشته های تازه', type: 'recent_posts' },
        { label: 'کتابخانه آرت منتور', type: 'artmentor-library' },
        { label: 'سوییچر زبان', type: 'language-switcher' },
    ];
    const WIDGET_TYPE_LABELS = { menu: 'منو', social: 'شبکه اجتماعی', html: 'HTML', text: 'متن', recent_posts: 'نوشته‌های تازه', links: 'پیوندها', about: 'درباره ما', ads: 'تبلیغات ساده', hours: 'ساعات کاری', 'fancy-list': 'لیست شیک', 'custom-menu-list': 'لیست منوی دلخواه', 'posts-list': 'لیست نوشته ها', 'page-content': 'محتوای صفحه', 'custom-menu': 'منوی دلخواه', portfolio: 'نمونه کارها', 'login-register': 'ورود-ثبت نام', 'post-carousel': 'پست ها و چرخ و فلک', gallery: 'گالری', rss: 'RSS', recent_comments: 'آخرین دیدگاه‌ها', tag_cloud: 'ابر برچسب', info: 'اطلاعات', archives: 'بایگانی‌ها', pages: 'برگه‌ها', image: 'تصویر', calendar: 'تقویم', search: 'جستجو', product_search: 'جستجوی محصول', categories: 'دسته‌ها', product_categories: 'دسته‌های محصولات', cart: 'سبد خرید', audio: 'صوت', video: 'فیلم', 'nav-menu': 'فهرست راهبردی', 'product-list': 'فهرست محصولات', 'recently-viewed': 'فهرست محصولات اخیراً مشاهده شده', 'product-rating-filter': 'فیلتر محصولات بر اساس امتیاز', 'product-price-filter': 'فیلتر محصولات بر اساس قیمت', 'product-active-filters': 'فیلترهای فعال محصول', 'product-attribute-filter': 'فیلتر کردن محصولات بر اساس صفت', 'product-top-rated': 'محصولات بر اساس لیست امتیاز', 'product-recent-reviews': 'نقدهای محصول اخیر', 'artmentor-library': 'کتابخانه آرت منتور', 'language-switcher': 'سوییچر زبان' };

    // «درباره ما» — گزینه‌های ۳ دراپ‌داون، دقیقاً طبق متن دقیق کاربر
    const ABOUT_LOCATION_OPTIONS = [['left', 'چپ'], ['right', 'راست'], ['center', 'وسط']];
    const ABOUT_HOVER_EFFECTS = [
        ['default', 'پیشفرض'], ['zoom-in', 'بزرگ نمایی'], ['zoom-out', 'کوچک نمایی'],
        ['top-to-bottom', 'بالا به پائین'], ['bottom-to-top', 'پائین به بالا'],
        ['left-to-right', 'چپ به راست'], ['right-to-left', 'راست به چپ'],
        ['rotate', 'چرخش'], ['shake-infinite', 'لرزش بی‌نهایت'], ['blink-infinite', 'چشمک‌زن بی‌نهایت'],
        ['quick-punch', 'ضربه سریع'], ['spin-horizontal', 'چرخیدن افقی'], ['spin-vertical', 'چرخیدن عمودی'],
    ];
    const ABOUT_COLOR_MODES = [
        ['primary', 'رنگ اصلی'], ['primary-hover', 'رنگ‌های اصلی در هاور'],
        ['primary-bg', 'رنگ اصلی در پس‌زمینه'], ['primary-bg-hover', 'رنگ اصلی پس‌زمینه در هاور'],
    ];
    const ABOUT_HINT_POSITIONS = [['default', 'پیشفرض'], ['top', 'بالا'], ['bottom', 'پائین'], ['left', 'چپ'], ['right', 'راست']];

    // «لیست شیک» ‹ «شناور» — دقیقاً ۱۰ گزینه‌ی طبق متن دقیق کاربر؛
    // مستقل از ABOUT_HOVER_EFFECTS (که اسم‌های متفاوتی داره)، چون این
    // ویجت افکت‌های هاورِ کاملاً متفاوتی می‌خواد.
    const FANCY_LIST_HOVER_EFFECTS = [
        ['none', 'هیچکدام'], ['zoom-in', 'بزرگ نمایی'], ['zoom-out', 'کوچک نمایی'],
        ['blur', 'بلور'], ['flash', 'فلش'], ['pulse', 'جاذب'], ['shake', 'تکان خوردن'],
        ['bounce-in', 'بزرگ نمایی و ظهور'], ['fade-out', 'کوچک نمایی و محو شدن'], ['sink', 'فشار دادن داخل'],
    ];

    // «لیست منوی دلخواه» ‹ «ستون‌ها».
    const CUSTOM_MENU_LIST_COLUMNS = [['1', '۱ ستون'], ['2', '۲ ستون'], ['3', '۳ ستون']];

    // «لیست نوشته‌ها» — دراپ‌داون‌های دقیقاً طبق متن کاربر. مقادیر
    // `orderBy`/`metaCompare` عمداً همون رشته‌های خام WP_Query هستن
    // (نه ترجمه‌شده)، چون این‌ها پارامترهای فنی‌ان، نه متن نمایشی.
    const POSTS_LIST_POST_TYPES = [
        ['post', 'نوشته‌ها'], ['page', 'برگه‌ها'], ['attachment', 'رسانه‌ها'], ['project', 'پروژه‌ها'],
        ['floating-elements', 'عناصر شناور'], ['my-templates', 'قالب‌های من'], ['size-guide', 'راهنمای اندازه'],
        ['faq', 'سوالات متداول'], ['product', 'محصولات'],
    ];
    const POSTS_LIST_ORDERBY = ['none', 'ID', 'author', 'title', 'name', 'date', 'modified', 'parent', 'rand', 'comment-count', 'menu-order', 'meta-value', 'meta-value-num'].map(v => [v, v]);
    const POSTS_LIST_ORDER = [['desc', 'نزولی'], ['asc', 'صعودی']];
    const POSTS_LIST_TAXONOMY = [['category', 'دسته‌ها'], ['tag', 'برچسب‌ها'], ['structure', 'ساختار']];
    const POSTS_LIST_META_COMPARE = ['=', '!=', '>', '>=', '<', '<=', 'Like', 'Not Like', 'In', 'Not In', 'Exists', 'Not Exists'].map(v => [v, v]);

    // «پست‌ها و چرخ‌و‌فلک» — گزینه‌های ۴ کاشیِ «طرح‌بندی» + دو دراپ‌داون
    // دقیقاً طبق متن کاربر.
    const POST_CAROUSEL_LAYOUTS = [
        ['carousel', 'کاروسل'], ['list', 'ردیف عمودی'],
        ['list-2col', 'ردیف عمودی دوستونه'], ['grid', 'تصویر بالا، متن پایین'],
    ];
    const POST_CAROUSEL_DETAILS = [
        ['none-hover', 'بدون هاور'],
        ['icon-hover', 'نمایش آیکون در هاور'],
        ['icon-title-hover', 'نمایش آیکون و عنوان در هاور'],
        ['icon-title-desc-hover', 'نمایش آیکون و عنوان و توضیحات در هاور'],
        ['title-excerpt-hover', 'نمایش عنوان و چکیده در هاور'],
        ['title-desc-excerpt-hover', 'نمایش عنوان و توضیحات و چکیده در هاور'],
        ['no-hover-after', 'بدون حالت شناور، عنوان و توضیحات بعد از تصویر'],
        ['icon-hover-after', 'نمایش آیکون در حالت شناور، عنوان و توضیحات بعد از تصویر'],
        ['icon-hover-after-excerpt', 'نمایش آیکون در حالت شناور، عنوان و توضیحات و چکیده بعد از تصویر'],
        ['no-hover-after-excerpt', 'بدون حالت شناور، عنوان و توضیحات و چکیده بعد از تصویر'],
        ['meta-on-image', 'متا روی عکس، عنوان بعد از تصویر'],
        ['desc-on-image', 'توضیحات روی تصویر، عنوان و چکیده بعد از تصویر'],
        ['no-image-meta', 'بدون عکس، عنوان و متا'],
        ['no-image-meta-excerpt', 'بدون عکس، عنوان، متا و خلاصه'],
    ];
    const POST_CAROUSEL_HOVER_VISIBILITY = [
        ['show-on-hover', 'نمایش روکش در هاور'],
        ['hide-on-hover', 'مخفی کردن روکش در هاور'],
        ['always-visible', 'نمایش دائمی روکش جزئیات'],
    ];
    // «گالری» — گزینه‌های دراپ‌داون‌ها + ۶ کاشیِ «طرح‌بندی» (۳تاـ۳تا در
    // دو ردیف). طبق تصریح دقیق کاربر، هر ۶ تا الزاماً عکس واقعی
    // (SVG دست‌ساز، نه آیکون ساده) دارن؛ اسامی کلید بر اساس اصطلاحات
    // رایج انتخاب‌گر طرح‌بندی گالری (Grid/Masonry/Mosaic/Justified) +
    // تنها برچسبی که خودِ عکس مرجع صریح نشون می‌داد («Carousel»، کاشی
    // ششم) گزارش‌شده — نه حدسِ کورکورانه.
    const GALLERY_LAYOUTS = [
        ['grid', 'شبکه‌ای یکنواخت'], ['masonry', 'ماسونری'], ['mosaic', 'موزاییک'],
        ['justified', 'ردیف‌های افقی'], ['mosaic-alt', 'موزاییک معکوس'], ['carousel', 'کاروسل'],
    ];
    const GALLERY_HOVER_OPTIONS = [['none', 'بدون هاور'], ['icon', 'نمایش آیکون در هاور']];
    const GALLERY_LAYOUT_SVG = {
        grid: '<svg viewBox="0 0 60 40" width="42" height="28"><rect x="2" y="2" width="17" height="17" fill="#7688a0"/><rect x="21" y="2" width="17" height="17" fill="#7688a0"/><rect x="40" y="2" width="17" height="17" fill="#7688a0"/><rect x="2" y="21" width="17" height="17" fill="#5a6b80"/><rect x="21" y="21" width="17" height="17" fill="#5a6b80"/><rect x="40" y="21" width="17" height="17" fill="#5a6b80"/></svg>',
        masonry: '<svg viewBox="0 0 60 40" width="42" height="28"><rect x="2" y="2" width="17" height="36" fill="#7688a0"/><rect x="21" y="2" width="17" height="20" fill="#5a6b80"/><rect x="21" y="24" width="17" height="14" fill="#455063"/><rect x="40" y="2" width="17" height="14" fill="#455063"/><rect x="40" y="18" width="17" height="20" fill="#5a6b80"/></svg>',
        mosaic: '<svg viewBox="0 0 60 40" width="42" height="28"><rect x="2" y="2" width="28" height="24" fill="#7688a0"/><rect x="32" y="2" width="13" height="11" fill="#5a6b80"/><rect x="47" y="2" width="11" height="11" fill="#455063"/><rect x="32" y="15" width="26" height="11" fill="#5a6b80"/><rect x="2" y="28" width="18" height="10" fill="#455063"/><rect x="22" y="28" width="18" height="10" fill="#5a6b80"/><rect x="42" y="28" width="16" height="10" fill="#7688a0"/></svg>',
        justified: '<svg viewBox="0 0 60 40" width="42" height="28"><rect x="2" y="2" width="24" height="11" fill="#7688a0"/><rect x="28" y="2" width="30" height="11" fill="#5a6b80"/><rect x="2" y="15" width="34" height="11" fill="#455063"/><rect x="38" y="15" width="20" height="11" fill="#7688a0"/><rect x="2" y="28" width="18" height="10" fill="#5a6b80"/><rect x="22" y="28" width="36" height="10" fill="#455063"/></svg>',
        'mosaic-alt': '<svg viewBox="0 0 60 40" width="42" height="28"><rect x="2" y="2" width="13" height="11" fill="#455063"/><rect x="17" y="2" width="11" height="11" fill="#5a6b80"/><rect x="30" y="2" width="28" height="24" fill="#7688a0"/><rect x="2" y="15" width="26" height="11" fill="#5a6b80"/><rect x="2" y="28" width="16" height="10" fill="#7688a0"/><rect x="20" y="28" width="18" height="10" fill="#5a6b80"/><rect x="40" y="28" width="18" height="10" fill="#455063"/></svg>',
        carousel: '<svg viewBox="0 0 60 40" width="42" height="28"><path d="M2 20l6-6v12z" fill="#8fa0b3"/><rect x="12" y="8" width="12" height="24" rx="2" fill="#5a6b80"/><rect x="26" y="4" width="14" height="32" rx="2" fill="#7688a0"/><rect x="42" y="8" width="12" height="24" rx="2" fill="#5a6b80"/><path d="M58 20l-6-6v12z" fill="#8fa0b3"/></svg>',
    };

    const POST_CAROUSEL_LAYOUT_SVG = {
        carousel: '<svg viewBox="0 0 64 36" width="48" height="27"><path d="M4 18l6-6v12z" fill="#8fa0b3"/><rect x="15" y="6" width="12" height="24" rx="2" fill="#5a6b80"/><rect x="30" y="3" width="14" height="30" rx="2" fill="#7688a0"/><rect x="47" y="6" width="12" height="24" rx="2" fill="#5a6b80"/><path d="M60 18l-6-6v12z" fill="#8fa0b3"/></svg>',
        list: '<svg viewBox="0 0 60 36" width="45" height="27"><rect x="4" y="4" width="10" height="8" rx="1" fill="#7688a0"/><rect x="18" y="5" width="30" height="2.5" fill="#5a6b80"/><rect x="18" y="9" width="20" height="2" fill="#455063"/><rect x="4" y="15" width="10" height="8" rx="1" fill="#7688a0"/><rect x="18" y="16" width="30" height="2.5" fill="#5a6b80"/><rect x="18" y="20" width="20" height="2" fill="#455063"/><rect x="4" y="26" width="10" height="8" rx="1" fill="#7688a0"/><rect x="18" y="27" width="30" height="2.5" fill="#5a6b80"/><rect x="18" y="31" width="20" height="2" fill="#455063"/></svg>',
        'list-2col': '<svg viewBox="0 0 60 24" width="45" height="18"><rect x="2" y="1" width="8" height="7" rx="1" fill="#7688a0"/><rect x="12" y="2" width="16" height="2" fill="#5a6b80"/><rect x="12" y="5" width="10" height="1.6" fill="#455063"/><rect x="2" y="11" width="8" height="7" rx="1" fill="#7688a0"/><rect x="12" y="12" width="16" height="2" fill="#5a6b80"/><rect x="12" y="15" width="10" height="1.6" fill="#455063"/><rect x="32" y="1" width="8" height="7" rx="1" fill="#7688a0"/><rect x="42" y="2" width="16" height="2" fill="#5a6b80"/><rect x="42" y="5" width="10" height="1.6" fill="#455063"/><rect x="32" y="11" width="8" height="7" rx="1" fill="#7688a0"/><rect x="42" y="12" width="16" height="2" fill="#5a6b80"/><rect x="42" y="15" width="10" height="1.6" fill="#455063"/></svg>',
        grid: '<svg viewBox="0 0 60 33" width="45" height="25"><rect x="4" y="4" width="24" height="16" rx="2" fill="#7688a0"/><rect x="4" y="23" width="24" height="2.5" fill="#5a6b80"/><rect x="4" y="28" width="16" height="2" fill="#455063"/><rect x="32" y="4" width="24" height="16" rx="2" fill="#7688a0"/><rect x="32" y="23" width="24" height="2.5" fill="#5a6b80"/><rect x="32" y="28" width="16" height="2" fill="#455063"/></svg>',
    };

    // «منوی دلخواه» ‹ «طرح».
    const CUSTOM_MENU_LAYOUTS = [['vertical', 'عمودی'], ['horizontal', 'افقی']];
    // «منو» — طبق پاسخ صریح کاربر به AskUserQuestion («لیست پویا از
    // فهرست‌های واقعی»)، برخلاف متن اولیه (اول/تک‌صفحه/دوم/پاورقی/
    // موبایل/دلخواه۱-۱۰ — که هیچ‌کدوم معادل واقعی نداشتن)، این دراپ‌داون
    // مستقیم از جدول واقعی `menus` پر می‌شه (`window.pbcCustomMenus`).
    function renderCustomMenuOptionsJs(currentValue) {
        let html = `<option value="" ${!currentValue ? 'selected' : ''}>~ انتخاب ~</option>`;
        (window.pbcCustomMenus || []).forEach(m => {
            const val = 'menu:' + m.id;
            html += `<option value="${val}" ${currentValue === val ? 'selected' : ''}>${escapeHtml(m.name)}</option>`;
        });
        return html;
    }

    async function widgetsLoadZones() {
        const { data } = await menusApiFetch(window.pbcWidgetsPanelZonesUrl);
        const freshZones = Array.isArray(data) ? data : [];
        // حفظ وضعیت «باز/بسته»ی هر ویجتی که همین الان توی حافظه بود —
        // یک رفرش کامل لیست (بعد از toggle-active مثلاً) نباید آکاردئون
        // بازِ یک ویجت دیگه رو بی‌صدا ببنده.
        freshZones.forEach(zone => {
            const oldZone = widgetsPanel.zones.find(z => z.name === zone.name);
            if (!oldZone) return;
            zone.widgets.forEach(w => {
                const oldW = oldZone.widgets.find(ow => ow.id === w.id);
                if (oldW) w.open = oldW.open;
            });
        });
        widgetsPanel.zones = freshZones;
        widgetsRenderZoneList();
    }
    function widgetsRenderZoneList() {
        const wrap = document.getElementById('pbcWidgetsZoneList');
        wrap.innerHTML = widgetsPanel.zones.map(z => (
            '<div class="pbc-menu-row" data-zone-name="' + z.name + '"><span>' + menusEscapeHtml(z.label)
            + '<small>' + z.widgets.length + ' ابزارک</small></span><i class="ti ti-caret-left"></i></div>'
        )).join('');
        wrap.querySelectorAll('[data-zone-name]').forEach(row => {
            row.addEventListener('click', () => widgetsOpenZone(row.dataset.zoneName));
        });
    }
    document.querySelector('[data-goto="widgets"]').addEventListener('click', widgetsLoadZones);

    function widgetsCurrentZone() {
        return widgetsPanel.zones.find(z => z.name === widgetsPanel.currentZoneName);
    }
    function widgetsFindWidget(id) {
        const zone = widgetsCurrentZone();
        return zone ? zone.widgets.find(w => String(w.id) === String(id)) : null;
    }
    function widgetsOpenZone(zoneName) {
        widgetsPanel.currentZoneName = zoneName;
        const zone = widgetsCurrentZone();
        document.getElementById('pbcWidgetsZoneCrumb').textContent = 'ابزارک‌ها - ' + zone.label;
        document.getElementById('pbcWidgetsZoneIntro').textContent = 'افزودن ابزارک در این قسمت برای نمایش در ' + zone.label + ' است.';
        widgetsRenderZoneWidgets();
        showPage('widgets-zone');
    }

    /* ───────────── رندر لیست ویجت‌های یک zone — ردیف جمع‌شده یا ویرایشگر باز ───────────── */
    function widgetsRenderZoneWidgets() {
        const zone = widgetsCurrentZone();
        const list = document.getElementById('pbcWidgetsZoneList2');
        list.innerHTML = zone.widgets.map(w => w.open ? widgetsRenderEditor(w) : widgetsRenderRow(w)).join('');
        widgetsWireRowEvents(list);
        zone.widgets.forEach(w => { if (w.open) widgetsWireEditorEvents(w); });
    }
    function widgetsRenderRow(w) {
        return '<li class="pbc-menu-node" data-widget-id="' + w.id + '">'
            + '<div class="pbc-menu-node-row">'
            + '<span class="pbc-menu-node-dot' + (w.is_active ? '' : ' is-inactive') + '"></span>'
            + '<span class="pbc-menu-node-info" data-widget-expand="' + w.id + '" style="cursor:pointer">' + menusEscapeHtml(WIDGET_TYPE_LABELS[w.type] || w.type) + '</span>'
            + '<div class="pbc-menu-node-actions">'
            + '<button type="button" class="pbc-menu-node-btn" data-widget-action="duplicate" title="کپی کردن"><i class="ti ti-copy-check"></i></button>'
            + '<button type="button" class="pbc-menu-node-btn is-danger" data-widget-action="remove" title="حذف از این ناحیه"><i class="ti ti-square-x"></i></button>'
            + '</div></div></li>';
    }
    function widgetsWireRowEvents(list) {
        list.querySelectorAll('[data-widget-expand]').forEach(el => {
            el.addEventListener('click', () => {
                const w = widgetsFindWidget(el.dataset.widgetExpand);
                if (!w) return;
                w.open = true;
                widgetsRenderZoneWidgets();
            });
        });
        // کپی کامل یک ویجت (تمام محتوا/تنظیماتش) دقیقا زیر خودش در همون
        // zone — جایگزین دکمه‌ی قبلیِ فعال/غیرفعال (طبق درخواست صریح
        // کاربر). آرایه‌ی محلی zone.widgets هم دستی sync می‌شه (نه فقط
        // یک reload کامل) تا کپی فوری و بدون پرش دیده بشه.
        list.querySelectorAll('[data-widget-action="duplicate"]').forEach(btn => {
            btn.addEventListener('click', async () => {
                const id = btn.closest('[data-widget-id]').dataset.widgetId;
                const zone = widgetsCurrentZone();
                const url = window.pbcWidgetsDuplicateUrlTemplate.replace('__ZONE__', zone.name).replace('__ID__', id);
                const { ok, data } = await menusApiFetch(url, { method: 'POST' });
                if (!ok) { alert('کپی کردن ابزارک با خطا مواجه شد.' + (menusApiErrorMessage(data, '') ? '\n' + menusApiErrorMessage(data, '') : '')); return; }
                const idx = zone.widgets.findIndex(w => String(w.id) === String(id));
                const newWidget = { ...data.widget, open: false, dirty: false };
                zone.widgets.splice(idx + 1, 0, newWidget);
                widgetsRenderZoneWidgets();
                widgetsRenderZoneList();
            });
        });
        list.querySelectorAll('[data-widget-action="remove"]').forEach(btn => {
            btn.addEventListener('click', async () => {
                if (!confirm('این ابزارک از این ناحیه حذف بشه؟')) return;
                const id = btn.closest('[data-widget-id]').dataset.widgetId;
                await menusApiFetch(window.pbcWidgetsUnassignUrlTemplate.replace('__ZONE__', widgetsPanel.currentZoneName).replace('__ID__', id), { method: 'DELETE' });
                const zone = widgetsCurrentZone();
                zone.widgets = zone.widgets.filter(w => String(w.id) !== String(id));
                widgetsRenderZoneWidgets();
                widgetsRenderZoneList();
            });
        });
    }

    /* ───────────── ویرایشگر تمام «متن» (Capture124) — عنوان + دیداری/کد + ۴ سوییچ + کانتینر ───────────── */
    function widgetsRenderEditor(w) {
        // 🐛 دفاعی: اگه سمت سرور به هر دلیلی `[]` (آرایه‌ی خالی، نه `{}`)
        // برگرده، `w.settings || {}` چون `[]` در JS truthy‌ست همون آرایه رو
        // نگه می‌داره — بعد هر کلید بولینی که روش ست بشه از JSON.stringify
        // گم می‌شه (فقط ایندکس عددی آرایه سریالایز می‌شه، نه پراپرتی رشته‌ای).
        w.settings = (w.settings && !Array.isArray(w.settings)) ? w.settings : {};
        // برای type=about، content یک رشته‌ی JSON خامه (دقیقاً مثل social)
        // — اولین بار که آکاردئون باز می‌شه، به یک آبجکت واقعی parse
        // می‌شه و همون‌جا می‌مونه؛ فقط لحظه‌ی ذخیره دوباره stringify می‌شه.
        if (w.type === 'about' && (typeof w.content !== 'object' || w.content === null)) {
            try { w.content = w.content ? JSON.parse(w.content) : {}; } catch (e) { w.content = {}; }
            w.content.icons = Array.isArray(w.content.icons) ? w.content.icons : [];
        }
        // «تبلیغات ساده» هم دقیقاً همون الگوی content-به-شکل-JSON-string رو
        // داره (مثل about/social) — یک نوع واقعی مستقل و کوچیک (فقط
        // لوگو/لینک/تبلیغات دلخواه)، نه یک variant دیگه از html/about.
        if (w.type === 'ads' && (typeof w.content !== 'object' || w.content === null)) {
            try { w.content = w.content ? JSON.parse(w.content) : {}; } catch (e) { w.content = {}; }
        }
        // «ساعات کاری» هم همون الگو، با یک ریپیتر آیتم (هر آیتم فقط
        // چپ/راست متنی + سه فیلد آیکون‌محض).
        if (w.type === 'hours' && (typeof w.content !== 'object' || w.content === null)) {
            try { w.content = w.content ? JSON.parse(w.content) : {}; } catch (e) { w.content = {}; }
            w.content.items = Array.isArray(w.content.items) ? w.content.items : [];
        }
        // «لیست شیک» هم همون الگو (توضیحات + آیکون پیشفرض + شناور +
        // آرایه‌ی آیتم‌های عنوان/زیرنویس/آیکون/لینک).
        if (w.type === 'fancy-list' && (typeof w.content !== 'object' || w.content === null)) {
            try { w.content = w.content ? JSON.parse(w.content) : {}; } catch (e) { w.content = {}; }
            w.content.items = Array.isArray(w.content.items) ? w.content.items : [];
        }
        // «لیست منوی دلخواه» — همون الگو، آیتم‌ها این‌بار فقط عنوان/
        // آیکون/لینک (بدون زیرنویس/newTab جدا، چون «زبانه جدید؟» اینجا
        // یک سوییچ سطح-ویجته که روی همه‌ی آیتم‌ها یکسان اثر می‌ذاره).
        if (w.type === 'custom-menu-list' && (typeof w.content !== 'object' || w.content === null)) {
            try { w.content = w.content ? JSON.parse(w.content) : {}; } catch (e) { w.content = {}; }
            w.content.items = Array.isArray(w.content.items) ? w.content.items : [];
        }
        // «لیست نوشته‌ها» — همون الگوی content-JSON، ولی بدون ریپیتر
        // (یک فرم تخت از فیلدهای WP_Query-محور).
        if (w.type === 'posts-list' && (typeof w.content !== 'object' || w.content === null)) {
            try { w.content = w.content ? JSON.parse(w.content) : {}; } catch (e) { w.content = {}; }
        }
        // «محتوای صفحه» — ساده‌ترین ویجت تا این‌جا: فقط یک فیلد
        // (`page`، دقیقاً همون قرارداد `header_pattern_select`:
        // 'default' یا 'page:{id}').
        if (w.type === 'page-content' && (typeof w.content !== 'object' || w.content === null)) {
            try { w.content = w.content ? JSON.parse(w.content) : {}; } catch (e) { w.content = {}; }
        }
        // «منوی دلخواه» — همون الگو: `menu` ('' یا 'menu:{id}')،
        // `disableDefaultStyles`، `layout`.
        if (w.type === 'custom-menu' && (typeof w.content !== 'object' || w.content === null)) {
            try { w.content = w.content ? JSON.parse(w.content) : {}; } catch (e) { w.content = {}; }
        }
        // «نمونه کارها» — همون الگو: نوع پست (متنی آزاد)، تعداد، ستون‌ها
        // (2/3)، ترتیب (desc/asc).
        if (w.type === 'portfolio' && (typeof w.content !== 'object' || w.content === null)) {
            try { w.content = w.content ? JSON.parse(w.content) : {}; } catch (e) { w.content = {}; }
        }
        // «ورود - ثبت‌نام» — همون الگو: ۴ توگل رفتاری سطح-محتوا +
        // ۱۴ باکس متنی (لیبل/متن دکمه/لینک دلخواه).
        if (w.type === 'login-register' && (typeof w.content !== 'object' || w.content === null)) {
            try { w.content = w.content ? JSON.parse(w.content) : {}; } catch (e) { w.content = {}; }
        }
        // «پست‌ها و چرخ‌و‌فلک» — همون الگو: طرح‌بندی + چند فیلد
        // عددی/متنی + آیکون + دو دراپ‌داون.
        if (w.type === 'post-carousel' && (typeof w.content !== 'object' || w.content === null)) {
            try { w.content = w.content ? JSON.parse(w.content) : {}; } catch (e) { w.content = {}; }
        }
        // «گالری» — همون الگو + دو آرایه‌ی مستقل (images برای نوع «گالری
        // تصویر»، items برای نوع «گالری قابل لینک»).
        if (w.type === 'gallery' && (typeof w.content !== 'object' || w.content === null)) {
            try { w.content = w.content ? JSON.parse(w.content) : {}; } catch (e) { w.content = {}; }
            w.content.images = Array.isArray(w.content.images) ? w.content.images : [];
            w.content.items = Array.isArray(w.content.items) ? w.content.items : [];
        }
        // «RSS» — همون الگوی content-JSON (بدون ریپیتر، فرم تخت مثل
        // «لیست نوشته‌ها»).
        if (w.type === 'rss' && (typeof w.content !== 'object' || w.content === null)) {
            try { w.content = w.content ? JSON.parse(w.content) : {}; } catch (e) { w.content = {}; }
        }
        // «آخرین دیدگاه‌ها» — همون الگوی content-JSON، فقط یک فیلد (count).
        if (w.type === 'recent_comments' && (typeof w.content !== 'object' || w.content === null)) {
            try { w.content = w.content ? JSON.parse(w.content) : {}; } catch (e) { w.content = {}; }
        }
        // «ابر برچسب» — همون الگوی content-JSON (taxonomy/showCount).
        if (w.type === 'tag_cloud' && (typeof w.content !== 'object' || w.content === null)) {
            try { w.content = w.content ? JSON.parse(w.content) : {}; } catch (e) { w.content = {}; }
        }
        // «بایگانی‌ها» — همون الگوی content-JSON (showAsDropdown/showCount).
        if (w.type === 'archives' && (typeof w.content !== 'object' || w.content === null)) {
            try { w.content = w.content ? JSON.parse(w.content) : {}; } catch (e) { w.content = {}; }
        }
        // «دسته‌ها» — همون الگوی content-JSON (showAsDropdown/showCount/showHierarchy).
        if (w.type === 'categories' && (typeof w.content !== 'object' || w.content === null)) {
            try { w.content = w.content ? JSON.parse(w.content) : {}; } catch (e) { w.content = {}; }
        }
        // «دسته‌های محصولات» — همون الگوی content-JSON (sortBy/showAsDropdown/
        // showCount/showHierarchy/showCurrentChildrenOnly/hideEmpty/maxDepth).
        if (w.type === 'product_categories' && (typeof w.content !== 'object' || w.content === null)) {
            try { w.content = w.content ? JSON.parse(w.content) : {}; } catch (e) { w.content = {}; }
        }
        // «سبد خرید» — همون الگوی content-JSON (فقط hideWhenEmpty).
        if (w.type === 'cart' && (typeof w.content !== 'object' || w.content === null)) {
            try { w.content = w.content ? JSON.parse(w.content) : {}; } catch (e) { w.content = {}; }
        }
        // «صوت» — همون الگوی content-JSON (فقط audio)، عیناً «تصویر».
        if (w.type === 'audio' && (typeof w.content !== 'object' || w.content === null)) {
            try { w.content = w.content ? JSON.parse(w.content) : {}; } catch (e) { w.content = {}; }
        }
        // «فیلم» — همون الگوی content-JSON (فقط video)، عیناً «تصویر»/«صوت».
        if (w.type === 'video' && (typeof w.content !== 'object' || w.content === null)) {
            try { w.content = w.content ? JSON.parse(w.content) : {}; } catch (e) { w.content = {}; }
        }
        // «فهرست راهبردی» — همون الگوی content-JSON (فقط menu)، عیناً «منوی دلخواه».
        if (w.type === 'nav-menu' && (typeof w.content !== 'object' || w.content === null)) {
            try { w.content = w.content ? JSON.parse(w.content) : {}; } catch (e) { w.content = {}; }
        }
        // «فهرست محصولات» — همون الگوی content-JSON (count/display/sortBy/order/hideFree/showHidden).
        if (w.type === 'product-list' && (typeof w.content !== 'object' || w.content === null)) {
            try { w.content = w.content ? JSON.parse(w.content) : {}; } catch (e) { w.content = {}; }
        }
        // «فهرست محصولات اخیراً مشاهده شده» — همون الگوی content-JSON (فقط count).
        if (w.type === 'recently-viewed' && (typeof w.content !== 'object' || w.content === null)) {
            try { w.content = w.content ? JSON.parse(w.content) : {}; } catch (e) { w.content = {}; }
        }
        // «محصولات بر اساس لیست امتیاز» — همون الگوی content-JSON (فقط count).
        if (w.type === 'product-top-rated' && (typeof w.content !== 'object' || w.content === null)) {
            try { w.content = w.content ? JSON.parse(w.content) : {}; } catch (e) { w.content = {}; }
        }
        // «نقدهای محصول اخیر» — همون الگوی content-JSON (فقط count).
        if (w.type === 'product-recent-reviews' && (typeof w.content !== 'object' || w.content === null)) {
            try { w.content = w.content ? JSON.parse(w.content) : {}; } catch (e) { w.content = {}; }
        }
        // «کتابخانه آرت منتور» — همون الگوی content-JSON (فقط pattern)، عیناً «فهرست راهبردی».
        if (w.type === 'artmentor-library' && (typeof w.content !== 'object' || w.content === null)) {
            try { w.content = w.content ? JSON.parse(w.content) : {}; } catch (e) { w.content = {}; }
        }
        // «نوشته‌های تازه» — همون الگوی content-JSON (فقط count)؛ content قدیمیِ غیر-JSON ⇒ {}.
        if (w.type === 'recent_posts' && (typeof w.content !== 'object' || w.content === null)) {
            try { w.content = w.content ? JSON.parse(w.content) : {}; } catch (e) { w.content = {}; }
            if (typeof w.content !== 'object' || w.content === null) w.content = {};
        }
        // «فیلتر کردن محصولات بر اساس صفت» — content-JSON (attribute/display/queryType) + پیش‌فرض‌ها.
        if (w.type === 'product-attribute-filter') {
            if (typeof w.content !== 'object' || w.content === null) {
                try { w.content = w.content ? JSON.parse(w.content) : {}; } catch (e) { w.content = {}; }
            }
            widgetsBackfillProductAttributeFilter(w);
        }
        // «برگه‌ها» — همون الگوی content-JSON (orderBy/exclude).
        if (w.type === 'pages' && (typeof w.content !== 'object' || w.content === null)) {
            try { w.content = w.content ? JSON.parse(w.content) : {}; } catch (e) { w.content = {}; }
        }
        // «تصویر» — همون الگوی content-JSON (فقط image).
        if (w.type === 'image' && (typeof w.content !== 'object' || w.content === null)) {
            try { w.content = w.content ? JSON.parse(w.content) : {}; } catch (e) { w.content = {}; }
        }
        // «شبکه‌های اجتماعی» — نوع واقعی از قبل موجود (social.blade.php
        // قدیمی یک آرایه‌ی خامِ {url,label,icon} بود؛ الان شکل کامل‌تری
        // می‌گیره: {icons:[...], location, hintTextPosition, ...}). چون
        // هیچ ویجت واقعی موجودی از این نوع نبود، این تغییر شکل بدون
        // نیاز به migration دیتای قدیمی امن بود.
        if (w.type === 'social' && (typeof w.content !== 'object' || w.content === null)) {
            try { w.content = w.content ? JSON.parse(w.content) : {}; } catch (e) { w.content = {}; }
            w.content.icons = Array.isArray(w.content.icons) ? w.content.icons : [];
        }
        const inner = (w.type === 'html' && w.settings.editorVariant === 'plain') ? widgetsRenderPlainHtmlFields(w)
            : w.type === 'html' ? widgetsRenderHtmlFields(w)
            : w.type === 'about' ? widgetsRenderAboutFields(w)
            : w.type === 'ads' ? widgetsRenderAdsFields(w)
            : w.type === 'hours' ? widgetsRenderHoursFields(w)
            : w.type === 'social' ? widgetsRenderSocialFields(w)
            : w.type === 'fancy-list' ? widgetsRenderFancyListFields(w)
            : w.type === 'custom-menu-list' ? widgetsRenderCustomMenuListFields(w)
            : w.type === 'posts-list' ? widgetsRenderPostsListFields(w)
            : w.type === 'page-content' ? widgetsRenderPageContentFields(w)
            : w.type === 'custom-menu' ? widgetsRenderCustomMenuFields(w)
            : w.type === 'portfolio' ? widgetsRenderPortfolioFields(w)
            : w.type === 'login-register' ? widgetsRenderLoginRegisterFields(w)
            : w.type === 'post-carousel' ? widgetsRenderPostCarouselFields(w)
            : w.type === 'gallery' ? widgetsRenderGalleryFields(w)
            : w.type === 'rss' ? widgetsRenderRssFields(w)
            : w.type === 'recent_comments' ? widgetsRenderRecentCommentsFields(w)
            : w.type === 'tag_cloud' ? widgetsRenderTagCloudFields(w)
            : w.type === 'info' ? widgetsRenderInfoFields(w)
            : w.type === 'archives' ? widgetsRenderArchivesFields(w)
            : w.type === 'pages' ? widgetsRenderPagesFields(w)
            : w.type === 'image' ? widgetsRenderImageFields(w)
            : w.type === 'calendar' ? widgetsRenderCalendarFields(w)
            : w.type === 'search' ? widgetsRenderSearchFields(w)
            : w.type === 'product_search' ? widgetsRenderProductSearchFields(w)
            : w.type === 'categories' ? widgetsRenderCategoriesFields(w)
            : w.type === 'product_categories' ? widgetsRenderProductCategoriesFields(w)
            : w.type === 'cart' ? widgetsRenderCartFields(w)
            : w.type === 'audio' ? widgetsRenderAudioFields(w)
            : w.type === 'video' ? widgetsRenderVideoFields(w)
            : w.type === 'nav-menu' ? widgetsRenderNavMenuFields(w)
            : w.type === 'product-list' ? widgetsRenderProductListFields(w)
            : w.type === 'recently-viewed' ? widgetsRenderRecentlyViewedFields(w)
            : w.type === 'product-rating-filter' ? widgetsRenderProductRatingFilterFields(w)
            : w.type === 'product-price-filter' ? widgetsRenderProductPriceFilterFields(w)
            : w.type === 'product-active-filters' ? widgetsRenderProductActiveFiltersFields(w)
            : w.type === 'product-attribute-filter' ? widgetsRenderProductAttributeFilterFields(w)
            : w.type === 'product-top-rated' ? widgetsRenderProductTopRatedFields(w)
            : w.type === 'product-recent-reviews' ? widgetsRenderProductRecentReviewsFields(w)
            : w.type === 'recent_posts' ? widgetsRenderRecentPostsFields(w)
            : w.type === 'artmentor-library' ? widgetsRenderArtmentorLibraryFields(w)
            : '<p class="pbc-info-note">ویرایشگر این نوع ابزارک هنوز ساخته نشده — این بخش از امور ناتمام باقی‌مونده.</p>';
        return '<li class="pbc-widget-editor-node" data-widget-editor-id="' + w.id + '">'
            + '<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px">'
            + '<button type="button" data-widget-collapse="' + w.id + '" style="background:none;border:none;color:#9aa4b2;cursor:pointer;font-size:14px">▲</button>'
            // طبق درخواست صریح کاربر: این هدر همیشه فقط نام نوع ابزارک
            // (کاتالوگ) رو نشون می‌ده، هرگز متن باکس «عنوان» رو — تا با
            // تغییر عنوان دلخواه کاربر عوض نشه.
            + '<strong style="font-size:13px;color:#dfe4ea" data-widget-header-title>' + menusEscapeHtml(WIDGET_TYPE_LABELS[w.type] || w.type) + '</strong>'
            + '</div>'
            + inner
            + '<div class="pbc-widget-toggle-row" style="border-bottom:none">'
            + '<label style="margin:0;font-size:11px;color:#dfe4ea">کانتینر</label>'
            + '<button type="button" class="pbc-social-icon-preview pbc-social-icon-preview-sm" data-widget-container-btn="' + w.id + '" title="طرح کانتینر"><i class="fa-regular fa-square"></i></button>'
            + '</div>'
            + '<div style="display:flex;align-items:center;justify-content:space-between;margin-top:8px;padding-top:10px;border-top:1px solid #2a3444">'
            + '<div style="display:flex;align-items:center;gap:12px">'
            + '<a href="javascript:void(0)" data-widget-delete="' + w.id + '" style="color:#e74c3c;font-size:12px;text-decoration:none">حذف</a>'
            + '<a href="javascript:void(0)" data-widget-finish="' + w.id + '" style="color:#4d94ff;font-size:12px;text-decoration:none">انجام شد</a>'
            + '</div>'
            + '<button type="button" class="pbc-btn-small" data-widget-run="' + w.id + '" style="display:' + (w.dirty ? '' : 'none') + '">اجرا</button>'
            + '</div></li>';
    }
    /* ───────────── ابزارک «درباره ما» (Capture125/126) ───────────── */
    function widgetsAboutDropdown(field, label, options, value) {
        return '<div class="pbc-widget-toggle-row">'
            + '<label style="margin:0;font-size:11px;color:#dfe4ea">' + label + '</label>'
            + '<select class="pbc-select" data-widget-about-field="' + field + '" style="max-width:130px">'
            + options.map(([v, l]) => '<option value="' + v + '"' + (value === v ? ' selected' : '') + '>' + menusEscapeHtml(l) + '</option>').join('')
            + '</select></div>';
    }
    function widgetsAboutIconItem(item, idx) {
        if (!item.open) {
            const title = (item.title || '').trim() || '(بدون عنوان)';
            return '<div class="pbc-social-row" data-widget-icon-idx="' + idx + '">'
                + '<button type="button" data-widget-icon-remove="' + idx + '" title="حذف"><i class="fa-solid fa-xmark"></i></button>'
                + '<button type="button" data-widget-icon-duplicate="' + idx + '" title="کپی"><i class="fa-regular fa-copy"></i></button>'
                + '<span class="pbc-social-row-title" data-widget-icon-expand="' + idx + '" title="' + menusEscapeHtml(title) + '">' + menusEscapeHtml(title) + '</span>'
                + '<button type="button" data-widget-icon-expand="' + idx + '" title="باز کردن"><i class="fa-solid fa-chevron-left"></i></button>'
                + '<button type="button" class="pbc-social-drag-handle" title="جابه‌جایی"><i class="fa-solid fa-bars"></i></button>'
                + '</div>';
        }
        return '<div class="pbc-font-card" data-widget-icon-idx="' + idx + '" style="margin:0 0 8px">'
            + '<div class="pbc-font-card-header"><span>در حال ویرایش</span>'
            + '<div class="pbc-font-card-header-icons">'
            + '<button type="button" data-widget-icon-remove="' + idx + '" title="حذف"><i class="fa-solid fa-xmark"></i></button>'
            + '<button type="button" data-widget-icon-duplicate="' + idx + '" title="کپی"><i class="fa-regular fa-copy"></i></button>'
            + '<button type="button" data-widget-icon-collapse="' + idx + '" title="جمع‌کردن"><i class="fa-solid fa-chevron-up"></i></button>'
            + '<button type="button" class="pbc-social-drag-handle" title="جابه‌جایی"><i class="fa-solid fa-bars"></i></button>'
            + '</div></div>'
            + '<div class="pbc-font-card-body">'
            + '<div class="pbc-field-label" style="margin-bottom:10px"><span>عنوان</span>'
            + '<input type="text" class="pbc-color-hex" style="flex:1;max-width:160px" data-widget-icon-field="title" value="' + menusEscapeHtml(item.title || '') + '"></div>'
            + '<div class="pbc-field-label" style="margin-bottom:10px"><span>آیکون</span>'
            + '<div style="display:flex;align-items:center;gap:8px">'
            + '<button type="button" class="pbc-social-icon-preview" data-widget-icon-pick="' + idx + '"><i class="' + (item.icon || 'fa-solid fa-star') + '"></i></button>'
            + '<button type="button" class="pbc-btn-small" data-widget-icon-pick="' + idx + '">انتخاب</button>'
            + '</div></div>'
            + '<div class="pbc-field-label"><span>لینک</span>'
            + '<input type="text" class="pbc-color-hex" style="flex:1;max-width:160px" dir="ltr" data-widget-icon-field="link" value="' + menusEscapeHtml(item.link || '') + '"></div>'
            + '</div></div>';
    }
    function widgetsRenderAboutFields(w) {
        const c = w.content;
        const s = w.settings;
        const toggle = (field, label) => (
            '<div class="pbc-widget-toggle-row">'
            + '<label style="margin:0;font-size:11px;color:#dfe4ea">' + label + '</label>'
            + '<button type="button" class="pbc-toggle-pill pbc-toggle-pill-sm' + (s[field] ? ' is-active' : '') + '" data-widget-toggle="' + field + '">' + (s[field] ? 'فعال' : 'غیرفعال') + '</button>'
            + '</div>'
        );
        const aboutToggle = (field, label) => (
            '<div class="pbc-widget-toggle-row">'
            + '<label style="margin:0;font-size:11px;color:#dfe4ea">' + label + '</label>'
            + '<button type="button" class="pbc-toggle-pill pbc-toggle-pill-sm' + (c[field] ? ' is-active' : '') + '" data-widget-about-toggle="' + field + '">' + (c[field] ? 'فعال' : 'غیرفعال') + '</button>'
            + '</div>'
        );
        const gseBtn = (subKey, label) => (
            '<div class="pbc-widget-toggle-row">'
            + '<label style="margin:0;font-size:11px;color:#dfe4ea">' + label + '</label>'
            + '<button type="button" class="pbc-social-icon-preview pbc-social-icon-preview-sm" data-widget-sub-gse="' + subKey + '" title="طرح ' + label + '"><i class="fa-regular fa-square"></i></button>'
            + '</div>'
        );
        return '<div class="pbc-widget-toggle-row">'
            + '<label style="margin:0;font-size:11px;color:#dfe4ea">عنوان:</label>'
            + '<input type="text" class="pbc-input" data-widget-field="title" value="' + menusEscapeHtml(w.title || '') + '" style="flex:1;margin-right:8px">'
            + '</div>'
            + widgetsAboutDropdown('location', 'مکان', ABOUT_LOCATION_OPTIONS, c.location || 'right')
            + '<div class="pbc-widget-toggle-row">'
            + '<label style="margin:0;font-size:11px;color:#dfe4ea">لوگو</label>'
            + '<div style="display:flex;align-items:center;gap:6px;flex:1;max-width:170px;margin-right:8px">'
            + '<button type="button" class="pbc-btn-small" data-widget-about-logo-pick>بارگذاری</button>'
            + '<input type="text" class="pbc-input" data-widget-about-field="logo" value="' + menusEscapeHtml(c.logo || '') + '" style="flex:1;min-width:0">'
            + '</div></div>'
            + '<div class="pbc-field" style="padding:7px 0">'
            + '<div style="display:flex;align-items:center;justify-content:space-between">'
            + '<label style="margin:0;font-size:11px;color:#dfe4ea">اندازه لوگو</label>'
            + '<input type="number" class="pbc-input" data-widget-about-num="logoSize" value="' + ((c.logoSize && c.logoSize.value !== undefined && c.logoSize.value !== '') ? c.logoSize.value : '') + '" style="width:50px;flex:none">'
            + '</div>'
            + '<input type="range" class="pb-slider" min="16" max="300" data-widget-about-range="logoSize" value="' + ((c.logoSize && c.logoSize.value) ? c.logoSize.value : 60) + '" style="width:100%;margin-top:8px">'
            + '</div>'
            + '<div class="pbc-field" style="padding:10px 0">'
            + '<label style="display:block;margin:0 0 6px;font-size:11px;color:#dfe4ea">محتوا</label>'
            + '<textarea class="pbc-input" data-widget-about-field="content" style="width:100%;min-height:70px;resize:vertical" rows="3">' + menusEscapeHtml(c.content || '') + '</textarea>'
            + '</div>'
            + '<div class="pbc-widget-toggle-row">'
            + '<label style="margin:0;font-size:11px;color:#dfe4ea">دکمه</label>'
            + '<input type="text" class="pbc-input" data-widget-about-field="buttonText" value="' + menusEscapeHtml(c.buttonText || '') + '" style="flex:1;max-width:150px;margin-right:8px">'
            + '</div>'
            + '<div class="pbc-widget-toggle-row">'
            + '<label style="margin:0;font-size:11px;color:#dfe4ea">لینک</label>'
            + '<input type="text" class="pbc-input" dir="ltr" data-widget-about-field="buttonLink" value="' + menusEscapeHtml(c.buttonLink || '') + '" style="flex:1;max-width:150px;margin-right:8px">'
            + '</div>'
            + '<div data-widget-icons-list style="margin-top:8px">' + c.icons.map((it, idx) => widgetsAboutIconItem(it, idx)).join('') + '</div>'
            + '<div class="pbc-field" style="padding:8px 0;text-align:center">'
            + '<button type="button" class="pbc-btn-small" data-widget-icon-add>+ آیکون‌ها</button>'
            + '</div>'
            + widgetsAboutDropdown('iconsHoverEffect', 'آیکون‌ها در هاور', ABOUT_HOVER_EFFECTS, c.iconsHoverEffect || 'default')
            + widgetsAboutDropdown('colorMode', 'حالت رنگ', ABOUT_COLOR_MODES, c.colorMode || 'primary')
            + widgetsAboutDropdown('hintTextPosition', 'متن راهنما', ABOUT_HINT_POSITIONS, c.hintTextPosition || 'default')
            + aboutToggle('inlineTitle', 'عنوان درون خط')
            + gseBtn('logo', 'لوگو')
            + gseBtn('content', 'محتوا')
            + gseBtn('button', 'دکمه')
            + gseBtn('icons', 'آیکون‌ها')
            + gseBtn('innerIcons', 'آیکون‌های داخلی')
            + gseBtn('socialTitle', 'عنوان اجتماعی')
            + toggle('hideTitle', 'عنوان پنهان شود؟')
            + toggle('removeContainer', 'کانتینر حذف شود؟')
            + toggle('centerMobile', 'وسط چین شدن در موبایل؟')
            + toggle('hideMobile', 'در موبایل مخفی شود؟');
    }
    let widgetsAboutIconSortable = null;
    function widgetsWireAboutEvents(w, node) {
        const c = w.content;

        node.querySelectorAll('[data-widget-about-field]').forEach(el => {
            el.addEventListener('input', () => {
                c[el.dataset.widgetAboutField] = el.value;
                widgetsMarkDirty(w.id);
            });
        });
        node.querySelectorAll('select[data-widget-about-field]').forEach(el => {
            el.addEventListener('change', () => {
                c[el.dataset.widgetAboutField] = el.value;
                widgetsMarkDirty(w.id);
            });
        });
        const logoNum = node.querySelector('[data-widget-about-num="logoSize"]');
        const logoRange = node.querySelector('[data-widget-about-range="logoSize"]');
        if (logoNum && logoRange) {
            const setLogoSize = (v) => {
                c.logoSize = { value: v === '' ? '' : Number(v), unit: 'px' };
                widgetsMarkDirty(w.id);
            };
            logoNum.addEventListener('input', () => { logoRange.value = logoNum.value || 60; setLogoSize(logoNum.value); });
            logoRange.addEventListener('input', () => { logoNum.value = logoRange.value; setLogoSize(logoRange.value); });
        }
        const logoPickBtn = node.querySelector('[data-widget-about-logo-pick]');
        if (logoPickBtn) {
            logoPickBtn.addEventListener('click', () => {
                window.openMediaPicker({
                    folder: 'widgets',
                    multiple: false,
                    onSelect: (file) => {
                        c.logo = file.url;
                        const logoInput = node.querySelector('[data-widget-about-field="logo"]');
                        if (logoInput) logoInput.value = file.url;
                        widgetsMarkDirty(w.id);
                    },
                });
            });
        }
        node.querySelectorAll('[data-widget-about-toggle]').forEach(btn => {
            btn.addEventListener('click', () => {
                const field = btn.dataset.widgetAboutToggle;
                c[field] = !c[field];
                btn.classList.toggle('is-active', c[field]);
                btn.textContent = c[field] ? 'فعال' : 'غیرفعال';
                widgetsMarkDirty(w.id);
            });
        });

        // ───── ریپیتر آیکون‌ها ─────
        const iconsListEl = node.querySelector('[data-widget-icons-list]');
        function renderIconsList() {
            iconsListEl.innerHTML = c.icons.map((it, idx) => widgetsAboutIconItem(it, idx)).join('');
            if (widgetsAboutIconSortable) widgetsAboutIconSortable.destroy();
            widgetsAboutIconSortable = Sortable.create(iconsListEl, {
                handle: '.pbc-social-drag-handle',
                animation: 150,
                onEnd: (evt) => {
                    if (evt.oldIndex === evt.newIndex) return;
                    const moved = c.icons.splice(evt.oldIndex, 1)[0];
                    c.icons.splice(evt.newIndex, 0, moved);
                    widgetsMarkDirty(w.id);
                    renderIconsList();
                },
            });
            wireIconsListEvents();
        }
        function wireIconsListEvents() {
            iconsListEl.querySelectorAll('[data-widget-icon-expand]').forEach(el => {
                el.addEventListener('click', () => { c.icons[+el.dataset.widgetIconExpand].open = true; renderIconsList(); });
            });
            iconsListEl.querySelectorAll('[data-widget-icon-collapse]').forEach(el => {
                el.addEventListener('click', () => { c.icons[+el.dataset.widgetIconCollapse].open = false; renderIconsList(); });
            });
            iconsListEl.querySelectorAll('[data-widget-icon-remove]').forEach(el => {
                el.addEventListener('click', () => { c.icons.splice(+el.dataset.widgetIconRemove, 1); widgetsMarkDirty(w.id); renderIconsList(); });
            });
            iconsListEl.querySelectorAll('[data-widget-icon-duplicate]').forEach(el => {
                el.addEventListener('click', () => {
                    const idx = +el.dataset.widgetIconDuplicate;
                    c.icons.splice(idx + 1, 0, { ...c.icons[idx], open: false });
                    widgetsMarkDirty(w.id);
                    renderIconsList();
                });
            });
            iconsListEl.querySelectorAll('[data-widget-icon-field]').forEach(el => {
                el.addEventListener('input', () => {
                    const idx = +el.closest('[data-widget-icon-idx]').dataset.widgetIconIdx;
                    c.icons[idx][el.dataset.widgetIconField] = el.value;
                    if (el.dataset.widgetIconField === 'title') {
                        const rowTitle = iconsListEl.querySelector('[data-widget-icon-idx="' + idx + '"] .pbc-social-row-title');
                        // فقط وقتی جمع‌شده — که اصلاً نمایش داده نمی‌شه چون در حالت باز هستیم؛ نگه‌داری برای سازگاری
                    }
                    widgetsMarkDirty(w.id);
                });
            });
            iconsListEl.querySelectorAll('[data-widget-icon-pick]').forEach(el => {
                el.addEventListener('click', () => {
                    const idx = +el.dataset.widgetIconPick;
                    openIconPicker(cls => {
                        c.icons[idx].icon = cls;
                        widgetsMarkDirty(w.id);
                        renderIconsList();
                    });
                });
            });
        }
        renderIconsList();
        node.querySelector('[data-widget-icon-add]').addEventListener('click', () => {
            c.icons.push({ title: '', icon: 'fa-solid fa-star', link: '', open: true });
            widgetsMarkDirty(w.id);
            renderIconsList();
        });
    }

    /* ───────────── ابزارک «تبلیغات ساده» (Capture128) — لوگو+لینک+محتوای دلخواه ───────────── */
    function widgetsRenderAdsFields(w) {
        const c = w.content;
        const s = w.settings;
        const toggle = (field, label) => (
            '<div class="pbc-widget-toggle-row">'
            + '<label style="margin:0;font-size:11px;color:#dfe4ea">' + label + '</label>'
            + '<button type="button" class="pbc-toggle-pill pbc-toggle-pill-sm' + (s[field] ? ' is-active' : '') + '" data-widget-toggle="' + field + '">' + (s[field] ? 'فعال' : 'غیرفعال') + '</button>'
            + '</div>'
        );
        return '<div class="pbc-widget-toggle-row">'
            + '<label style="margin:0;font-size:11px;color:#dfe4ea">عنوان:</label>'
            + '<input type="text" class="pbc-input" data-widget-field="title" value="' + menusEscapeHtml(w.title || '') + '" style="flex:1;margin-right:8px">'
            + '</div>'
            + '<div class="pbc-widget-toggle-row">'
            + '<label style="margin:0;font-size:11px;color:#dfe4ea">لوگو</label>'
            + '<div style="display:flex;align-items:center;gap:6px;flex:1;max-width:170px;margin-right:8px">'
            + '<button type="button" class="pbc-btn-small" data-widget-ads-logo-pick>بارگذاری</button>'
            + '<input type="text" class="pbc-input" data-widget-ads-field="logo" value="' + menusEscapeHtml(c.logo || '') + '" style="flex:1;min-width:0">'
            + '</div></div>'
            + '<div class="pbc-widget-toggle-row">'
            + '<label style="margin:0;font-size:11px;color:#dfe4ea">لینک</label>'
            + '<input type="text" class="pbc-input" dir="ltr" data-widget-ads-field="link" value="' + menusEscapeHtml(c.link || '') + '" style="flex:1;max-width:170px;margin-right:8px">'
            + '</div>'
            + '<div class="pbc-field" style="padding:10px 0">'
            + '<label style="display:block;margin:0 0 6px;font-size:11px;color:#dfe4ea">تبلیغات دلخواه</label>'
            + '<textarea class="pbc-input" data-widget-ads-field="adsContent" style="width:100%;min-height:90px;resize:vertical" rows="4">' + menusEscapeHtml(c.adsContent || '') + '</textarea>'
            + '</div>'
            + toggle('hideTitle', 'عنوان پنهان شود؟')
            + toggle('removeContainer', 'کانتینر حذف شود؟')
            + toggle('centerMobile', 'وسط چین شدن در موبایل؟')
            + toggle('hideMobile', 'در موبایل مخفی شود؟');
    }
    function widgetsWireAdsEvents(w, node) {
        const c = w.content;
        const logoInput = node.querySelector('[data-widget-ads-field="logo"]');
        const linkInput = node.querySelector('[data-widget-ads-field="link"]');
        const contentInput = node.querySelector('[data-widget-ads-field="adsContent"]');
        if (logoInput) {
            logoInput.addEventListener('input', () => {
                c.logo = logoInput.value;
                sendPreview('widget_ads_logo', { id: w.id, logo: c.logo });
                widgetsMarkDirty(w.id);
            });
        }
        if (linkInput) {
            linkInput.addEventListener('input', () => {
                c.link = linkInput.value;
                sendPreview('widget_ads_link', { id: w.id, link: c.link });
                widgetsMarkDirty(w.id);
            });
        }
        // «تبلیغات دلخواه» رو رندرر واقعی بدون escape چاپ می‌کنه (دقیقاً
        // مثل type=html) — چون این باکس برای کدهای بنر/تبلیغ دلخواهه، نه
        // متن ساده؛ پیش‌نمایش زنده هم باید همون رفتار رو داشته باشه.
        if (contentInput) {
            contentInput.addEventListener('input', () => {
                c.adsContent = contentInput.value;
                sendPreview('widget_ads_content', { id: w.id, html: c.adsContent });
                widgetsMarkDirty(w.id);
            });
        }
        const logoPickBtn = node.querySelector('[data-widget-ads-logo-pick]');
        if (logoPickBtn) {
            logoPickBtn.addEventListener('click', () => {
                window.openMediaPicker({
                    folder: 'widgets',
                    multiple: false,
                    onSelect: (file) => {
                        c.logo = file.url;
                        if (logoInput) logoInput.value = file.url;
                        sendPreview('widget_ads_logo', { id: w.id, logo: c.logo });
                        widgetsMarkDirty(w.id);
                    },
                });
            });
        }
    }

    /* ───────────── ابزارک «ساعات کاری» (Capture129/130) ───────────── */
    // مرجع مشترک هم برای رندر واقعی PHP (hours.blade.php) هم برای
    // پیش‌نمایش زنده‌ی این تابع — کلاس‌ها باید عیناً یکی باشن تا هدف‌های
    // GSE (که سلکتورشون از همین کلاس‌ها میاد) هر دو طرف یکسان اثر کنن.
    function widgetsHoursBuildBodyHtml(c) {
        let html = '';
        if (c.description) html += '<p class="pbc-hours-description">' + menusEscapeHtml(c.description) + '</p>';
        if (c.items && c.items.length) {
            html += '<ul class="pbc-hours-list">';
            c.items.forEach((item, i) => {
                html += '<li class="pbc-hours-item">';
                if (item.icon) html += '<span class="pbc-hours-icon"><i class="' + item.icon + '"></i></span>';
                html += '<span class="pbc-hours-left">' + menusEscapeHtml(item.left || '') + '</span>';
                html += '<span class="pbc-hours-right">' + menusEscapeHtml(item.right || '') + '</span>';
                if (item.badgeIcon) html += '<span class="pbc-hours-badge"><i class="' + item.badgeIcon + '"></i></span>';
                if (item.subtitleIcon) html += '<span class="pbc-hours-subtitle"><i class="' + item.subtitleIcon + '"></i></span>';
                html += '</li>';
                if (c.lineBetween && i < c.items.length - 1) {
                    html += '<li class="pbc-hours-divider-item" aria-hidden="true"><span class="pbc-hours-line"></span></li>';
                }
            });
            html += '</ul>';
        }
        return html;
    }
    function widgetsHoursIconField(item, field, label) {
        return '<div class="pbc-field-label" style="margin-bottom:10px"><span>' + label + '</span>'
            + '<div style="display:flex;align-items:center;gap:8px">'
            + '<button type="button" class="pbc-social-icon-preview" data-widget-hours-icon-pick="' + field + '"><i class="' + (item[field] || 'fa-solid fa-star') + '"></i></button>'
            + '<button type="button" class="pbc-btn-small" data-widget-hours-icon-pick="' + field + '">انتخاب</button>'
            + '</div></div>';
    }
    function widgetsHoursItemRow(item, idx) {
        if (!item.open) {
            const title = [item.left, item.right].filter(v => (v || '').trim()).join(' - ').trim() || '(بدون عنوان)';
            return '<div class="pbc-social-row" data-widget-hours-idx="' + idx + '">'
                + '<button type="button" data-widget-hours-remove="' + idx + '" title="حذف"><i class="fa-solid fa-xmark"></i></button>'
                + '<button type="button" data-widget-hours-duplicate="' + idx + '" title="کپی"><i class="fa-regular fa-copy"></i></button>'
                + '<span class="pbc-social-row-title" data-widget-hours-expand="' + idx + '" title="' + menusEscapeHtml(title) + '">' + menusEscapeHtml(title) + '</span>'
                + '<button type="button" data-widget-hours-expand="' + idx + '" title="باز کردن"><i class="fa-solid fa-chevron-left"></i></button>'
                + '<button type="button" class="pbc-social-drag-handle" title="جابه‌جایی"><i class="fa-solid fa-bars"></i></button>'
                + '</div>';
        }
        return '<div class="pbc-font-card" data-widget-hours-idx="' + idx + '" style="margin:0 0 8px">'
            + '<div class="pbc-font-card-header"><span>در حال افزودن</span>'
            + '<div class="pbc-font-card-header-icons">'
            + '<button type="button" data-widget-hours-remove="' + idx + '" title="حذف"><i class="fa-solid fa-xmark"></i></button>'
            + '<button type="button" data-widget-hours-duplicate="' + idx + '" title="کپی"><i class="fa-regular fa-copy"></i></button>'
            + '<button type="button" data-widget-hours-collapse="' + idx + '" title="جمع‌کردن"><i class="fa-solid fa-chevron-up"></i></button>'
            + '<button type="button" class="pbc-social-drag-handle" title="جابه‌جایی"><i class="fa-solid fa-bars"></i></button>'
            + '</div></div>'
            + '<div class="pbc-font-card-body">'
            + '<div class="pbc-field-label" style="margin-bottom:10px"><span>چپ</span>'
            + '<input type="text" class="pbc-color-hex" style="flex:1;max-width:160px" data-widget-hours-field="left" value="' + menusEscapeHtml(item.left || '') + '"></div>'
            + '<div class="pbc-field-label" style="margin-bottom:10px"><span>راست</span>'
            + '<input type="text" class="pbc-color-hex" style="flex:1;max-width:160px" data-widget-hours-field="right" value="' + menusEscapeHtml(item.right || '') + '"></div>'
            + widgetsHoursIconField(item, 'subtitleIcon', 'زیرنویس')
            + widgetsHoursIconField(item, 'badgeIcon', 'نشان')
            + widgetsHoursIconField(item, 'icon', 'آیکون')
            + '</div></div>';
    }
    function widgetsRenderHoursFields(w) {
        const c = w.content;
        const s = w.settings;
        const toggle = (field, label) => (
            '<div class="pbc-widget-toggle-row">'
            + '<label style="margin:0;font-size:11px;color:#dfe4ea">' + label + '</label>'
            + '<button type="button" class="pbc-toggle-pill pbc-toggle-pill-sm' + (s[field] ? ' is-active' : '') + '" data-widget-toggle="' + field + '">' + (s[field] ? 'فعال' : 'غیرفعال') + '</button>'
            + '</div>'
        );
        const hoursToggle = (field, label) => (
            '<div class="pbc-widget-toggle-row">'
            + '<label style="margin:0;font-size:11px;color:#dfe4ea">' + label + '</label>'
            + '<button type="button" class="pbc-toggle-pill pbc-toggle-pill-sm' + (c[field] ? ' is-active' : '') + '" data-widget-hours-toggle="' + field + '">' + (c[field] ? 'فعال' : 'غیرفعال') + '</button>'
            + '</div>'
        );
        // ردیف‌های فشرده‌ی ۷گانه‌ی طرح (کانتینر/خط/چپ/راست/نشان/زیرنویس/
        // آیکون) — طبق درخواست صریح کاربر، فونت لیبل این‌ها محسوسا ریزتر
        // از بقیه‌ی فیلدهاست (کلاس pbc-gse-trigger-row، ۹.۵px به‌جای ۱۱px
        // استاندارد) تا هم خودشون به‌عنوان یک گروه فشرده و مجزا خونا
        // باشن، هم گیج‌کننده با فیلدهای محتوایی بالاتر قاطی نشن.
        const gseBtn = (subKey, label) => (
            '<div class="pbc-widget-toggle-row pbc-gse-trigger-row">'
            + '<label style="margin:0;color:#dfe4ea">' + label + '</label>'
            + '<button type="button" class="pbc-social-icon-preview pbc-social-icon-preview-sm" data-widget-sub-gse="' + subKey + '" title="طرح ' + label + '"><i class="fa-regular fa-square"></i></button>'
            + '</div>'
        );
        return '<div class="pbc-widget-toggle-row">'
            + '<label style="margin:0;font-size:11px;color:#dfe4ea">عنوان:</label>'
            + '<input type="text" class="pbc-input" data-widget-field="title" value="' + menusEscapeHtml(w.title || '') + '" style="flex:1;margin-right:8px">'
            + '</div>'
            + '<div class="pbc-field" style="padding:10px 0">'
            + '<label style="display:block;margin:0 0 6px;font-size:11px;color:#dfe4ea">توضیحات</label>'
            + '<textarea class="pbc-input" data-widget-hours-field="description" style="width:100%;min-height:70px;resize:vertical" rows="3">' + menusEscapeHtml(c.description || '') + '</textarea>'
            + '</div>'
            + '<div data-widget-hours-list style="margin-top:4px">' + c.items.map((it, idx) => widgetsHoursItemRow(it, idx)).join('') + '</div>'
            + '<div class="pbc-field" style="padding:8px 0;text-align:center">'
            + '<button type="button" class="pbc-btn-small" data-widget-hours-add>+ افزودن</button>'
            + '</div>'
            + hoursToggle('lineBetween', 'خط بین')
            + gseBtn('itemBox', 'کانتینر')
            + gseBtn('line', 'خط')
            + gseBtn('left', 'چپ')
            + gseBtn('right', 'راست')
            + gseBtn('badge', 'نشان')
            + gseBtn('subtitle', 'زیرنویس')
            + gseBtn('icon', 'آیکون')
            + toggle('hideTitle', 'عنوان پنهان شود؟')
            + toggle('removeContainer', 'کانتینر حذف شود؟')
            + toggle('centerMobile', 'وسط چین شدن در موبایل؟')
            + toggle('hideMobile', 'در موبایل مخفی شود؟');
    }
    let widgetsHoursItemSortable = null;
    function widgetsWireHoursEvents(w, node) {
        const c = w.content;
        const sendBody = () => sendPreview('widget_hours_body', { id: w.id, html: widgetsHoursBuildBodyHtml(c) });

        const descEl = node.querySelector('[data-widget-hours-field="description"]');
        if (descEl) {
            descEl.addEventListener('input', () => {
                c.description = descEl.value;
                sendBody();
                widgetsMarkDirty(w.id);
            });
        }
        node.querySelectorAll('[data-widget-hours-toggle]').forEach(btn => {
            btn.addEventListener('click', () => {
                const field = btn.dataset.widgetHoursToggle;
                c[field] = !c[field];
                btn.classList.toggle('is-active', c[field]);
                btn.textContent = c[field] ? 'فعال' : 'غیرفعال';
                sendBody();
                widgetsMarkDirty(w.id);
            });
        });

        // ───── ریپیتر آیتم‌های ساعات کاری ─────
        const listEl = node.querySelector('[data-widget-hours-list]');
        function renderList() {
            listEl.innerHTML = c.items.map((it, idx) => widgetsHoursItemRow(it, idx)).join('');
            if (widgetsHoursItemSortable) widgetsHoursItemSortable.destroy();
            widgetsHoursItemSortable = Sortable.create(listEl, {
                handle: '.pbc-social-drag-handle',
                animation: 150,
                onEnd: (evt) => {
                    if (evt.oldIndex === evt.newIndex) return;
                    const moved = c.items.splice(evt.oldIndex, 1)[0];
                    c.items.splice(evt.newIndex, 0, moved);
                    widgetsMarkDirty(w.id);
                    sendBody();
                    renderList();
                },
            });
            wireListEvents();
        }
        function wireListEvents() {
            listEl.querySelectorAll('[data-widget-hours-expand]').forEach(el => {
                el.addEventListener('click', () => { c.items[+el.dataset.widgetHoursExpand].open = true; renderList(); });
            });
            listEl.querySelectorAll('[data-widget-hours-collapse]').forEach(el => {
                el.addEventListener('click', () => { c.items[+el.dataset.widgetHoursCollapse].open = false; renderList(); });
            });
            listEl.querySelectorAll('[data-widget-hours-remove]').forEach(el => {
                el.addEventListener('click', () => {
                    c.items.splice(+el.dataset.widgetHoursRemove, 1);
                    widgetsMarkDirty(w.id);
                    sendBody();
                    renderList();
                });
            });
            listEl.querySelectorAll('[data-widget-hours-duplicate]').forEach(el => {
                el.addEventListener('click', () => {
                    const idx = +el.dataset.widgetHoursDuplicate;
                    c.items.splice(idx + 1, 0, { ...c.items[idx], open: false });
                    widgetsMarkDirty(w.id);
                    sendBody();
                    renderList();
                });
            });
            listEl.querySelectorAll('[data-widget-hours-field]').forEach(el => {
                el.addEventListener('input', () => {
                    const idx = +el.closest('[data-widget-hours-idx]').dataset.widgetHoursIdx;
                    c.items[idx][el.dataset.widgetHoursField] = el.value;
                    sendBody();
                    widgetsMarkDirty(w.id);
                });
            });
            listEl.querySelectorAll('[data-widget-hours-icon-pick]').forEach(el => {
                el.addEventListener('click', () => {
                    const idx = +el.closest('[data-widget-hours-idx]').dataset.widgetHoursIdx;
                    const field = el.dataset.widgetHoursIconPick;
                    openIconPicker(cls => {
                        c.items[idx][field] = cls;
                        widgetsMarkDirty(w.id);
                        sendBody();
                        renderList();
                    });
                });
            });
        }
        renderList();
        node.querySelector('[data-widget-hours-add]').addEventListener('click', () => {
            c.items.push({ left: '', right: '', subtitleIcon: '', badgeIcon: '', icon: '', open: true });
            widgetsMarkDirty(w.id);
            sendBody();
            renderList();
        });
    }

    /* ───────────── ابزارک «لیست شیک» (Capture133/134) ─────────────
       نوع واقعی جدید (fancy-list) — عنوان+توضیحات+ریپیتر آیتم (عنوان/
       زیرنویس/آیکون/لینک) + آیکون پیشفرض (fallback وقتی آیتم آیکون
       خودش رو نداره) + دراپ‌داون «شناور» (افکت هاور روی هر آیتم). */
    function widgetsFancyListBuildBodyHtml(c) {
        let html = '';
        if (c.description) html += '<p class="pbc-fancy-list-description">' + menusEscapeHtml(c.description) + '</p>';
        const items = c.items || [];
        if (items.length) {
            const hoverClass = (c.hoverEffect && c.hoverEffect !== 'none') ? ' pbc-fl-hover-' + c.hoverEffect : '';
            html += '<ul class="pbc-fancy-list">';
            items.forEach(item => {
                const icon = item.icon || c.defaultIcon || '';
                const isLink = !!(item.link || '').trim();
                const tag = isLink ? 'a' : 'div';
                html += '<li class="pbc-fancy-list-item' + hoverClass + '">'
                    + '<' + tag + (isLink ? ' href="' + menusEscapeHtml(item.link) + '"' + (item.linkNewTab ? ' target="_blank" rel="noopener"' : '') : '') + ' class="pbc-fancy-list-link">'
                    + (icon ? '<span class="pbc-fancy-list-icon"><i class="' + icon + '"></i></span>' : '')
                    + '<span class="pbc-fancy-list-text">'
                    + (item.title ? '<span class="pbc-fancy-list-title">' + menusEscapeHtml(item.title) + '</span>' : '')
                    + (item.subtitle ? '<span class="pbc-fancy-list-subtitle">' + menusEscapeHtml(item.subtitle) + '</span>' : '')
                    + '</span></' + tag + '></li>';
            });
            html += '</ul>';
        }
        return html;
    }
    function widgetsFancyListItemRow(item, idx) {
        if (!item.open) {
            const title = (item.title || '').trim() || '(بدون عنوان)';
            return '<div class="pbc-social-row" data-widget-fl-idx="' + idx + '">'
                + '<button type="button" data-widget-fl-remove="' + idx + '" title="حذف"><i class="fa-solid fa-xmark"></i></button>'
                + '<button type="button" data-widget-fl-duplicate="' + idx + '" title="کپی"><i class="fa-regular fa-copy"></i></button>'
                + '<span class="pbc-social-row-title" data-widget-fl-expand="' + idx + '" title="' + menusEscapeHtml(title) + '">' + menusEscapeHtml(title) + '</span>'
                + '<button type="button" data-widget-fl-expand="' + idx + '" title="باز کردن"><i class="fa-solid fa-chevron-left"></i></button>'
                + '<button type="button" class="pbc-social-drag-handle" title="جابه‌جایی"><i class="fa-solid fa-bars"></i></button>'
                + '</div>';
        }
        return '<div class="pbc-font-card" data-widget-fl-idx="' + idx + '" style="margin:0 0 8px">'
            + '<div class="pbc-font-card-header"><span>در حال ویرایش</span>'
            + '<div class="pbc-font-card-header-icons">'
            + '<button type="button" data-widget-fl-remove="' + idx + '" title="حذف"><i class="fa-solid fa-xmark"></i></button>'
            + '<button type="button" data-widget-fl-duplicate="' + idx + '" title="کپی"><i class="fa-regular fa-copy"></i></button>'
            + '<button type="button" data-widget-fl-collapse="' + idx + '" title="جمع‌کردن"><i class="fa-solid fa-chevron-up"></i></button>'
            + '<button type="button" class="pbc-social-drag-handle" title="جابه‌جایی"><i class="fa-solid fa-bars"></i></button>'
            + '</div></div>'
            + '<div class="pbc-font-card-body">'
            + '<div class="pbc-field-label" style="margin-bottom:10px"><span>عنوان</span>'
            + '<input type="text" class="pbc-color-hex" style="flex:1;max-width:160px" data-widget-fl-field="title" value="' + menusEscapeHtml(item.title || '') + '"></div>'
            + '<div class="pbc-field-label" style="margin-bottom:10px"><span>زیرنویس</span>'
            + '<input type="text" class="pbc-color-hex" style="flex:1;max-width:160px" data-widget-fl-field="subtitle" value="' + menusEscapeHtml(item.subtitle || '') + '"></div>'
            + '<div class="pbc-field-label" style="margin-bottom:10px"><span>آیکون</span>'
            + '<div style="display:flex;align-items:center;gap:8px">'
            + '<button type="button" class="pbc-social-icon-preview" data-widget-fl-icon-pick="' + idx + '"><i class="' + (item.icon || 'fa-solid fa-star') + '"></i></button>'
            + '<button type="button" class="pbc-btn-small" data-widget-fl-icon-pick="' + idx + '">انتخاب</button>'
            + '</div></div>'
            + '<div class="pbc-field-label" style="margin-bottom:10px"><span>لینک</span>'
            + '<input type="text" class="pbc-color-hex" style="flex:1;max-width:160px" dir="ltr" data-widget-fl-field="link" value="' + menusEscapeHtml(item.link || '') + '"></div>'
            + '<div class="pbc-field-label"><span>در صفحه جدید باز شود؟</span>'
            + '<button type="button" class="pbc-toggle-pill pbc-toggle-pill-sm' + (item.linkNewTab ? ' is-active' : '') + '" data-widget-fl-newtab="' + idx + '">' + (item.linkNewTab ? 'فعال' : 'غیرفعال') + '</button></div>'
            + '</div></div>';
    }
    function widgetsRenderFancyListFields(w) {
        const c = w.content;
        const s = w.settings;
        const toggle = (field, label) => (
            '<div class="pbc-widget-toggle-row">'
            + '<label style="margin:0;font-size:11px;color:#dfe4ea">' + label + '</label>'
            + '<button type="button" class="pbc-toggle-pill pbc-toggle-pill-sm' + (s[field] ? ' is-active' : '') + '" data-widget-toggle="' + field + '">' + (s[field] ? 'فعال' : 'غیرفعال') + '</button>'
            + '</div>'
        );
        const gseBtn = (subKey, label) => (
            '<div class="pbc-widget-toggle-row">'
            + '<label style="margin:0;font-size:11px;color:#dfe4ea">' + label + '</label>'
            + '<button type="button" class="pbc-social-icon-preview pbc-social-icon-preview-sm" data-widget-sub-gse="' + subKey + '" title="طرح ' + label + '"><i class="fa-regular fa-square"></i></button>'
            + '</div>'
        );
        return '<div class="pbc-widget-toggle-row">'
            + '<label style="margin:0;font-size:11px;color:#dfe4ea">عنوان:</label>'
            + '<input type="text" class="pbc-input" data-widget-field="title" value="' + menusEscapeHtml(w.title || '') + '" style="flex:1;margin-right:8px">'
            + '</div>'
            + '<div class="pbc-field" style="padding:10px 0">'
            + '<label style="display:block;margin:0 0 6px;font-size:11px;color:#dfe4ea">توضیحات</label>'
            + '<textarea class="pbc-input" data-widget-fl-field-top="description" style="width:100%;min-height:70px;resize:vertical" rows="3">' + menusEscapeHtml(c.description || '') + '</textarea>'
            + '</div>'
            + '<div data-widget-fl-list style="margin-top:4px">' + c.items.map((it, idx) => widgetsFancyListItemRow(it, idx)).join('') + '</div>'
            + '<div class="pbc-field" style="padding:8px 0;text-align:center">'
            + '<button type="button" class="pbc-btn-small" data-widget-fl-add>+ افزودن</button>'
            + '</div>'
            + '<div class="pbc-field-label" style="margin:10px 16px"><span>آیکون پیشفرض</span>'
            + '<div style="display:flex;align-items:center;gap:8px">'
            + '<button type="button" class="pbc-social-icon-preview" data-widget-fl-default-icon-pick><i class="' + (c.defaultIcon || 'fa-solid fa-star') + '"></i></button>'
            + '<button type="button" class="pbc-btn-small" data-widget-fl-default-icon-pick>انتخاب</button>'
            + '</div></div>'
            + gseBtn('itemBox', 'کانتینر')
            + gseBtn('itemTitle', 'عنوان')
            + gseBtn('itemSubtitle', 'زیرنویس')
            + gseBtn('icons', 'آیکون‌ها')
            + widgetsAboutDropdown('hoverEffect', 'شناور', FANCY_LIST_HOVER_EFFECTS, c.hoverEffect || 'none')
            + toggle('hideTitle', 'عنوان پنهان شود؟')
            + toggle('removeContainer', 'کانتینر حذف شود؟')
            + toggle('centerMobile', 'وسط چین شدن در موبایل؟')
            + toggle('hideMobile', 'در موبایل مخفی شود؟');
    }
    let widgetsFancyListItemSortable = null;
    function widgetsWireFancyListEvents(w, node) {
        const c = w.content;
        const sendBody = () => sendPreview('widget_fancy_list_body', { id: w.id, html: widgetsFancyListBuildBodyHtml(c) });

        const descEl = node.querySelector('[data-widget-fl-field-top="description"]');
        if (descEl) {
            descEl.addEventListener('input', () => {
                c.description = descEl.value;
                sendBody();
                widgetsMarkDirty(w.id);
            });
        }
        node.querySelectorAll('select[data-widget-about-field]').forEach(el => {
            el.addEventListener('change', () => {
                c[el.dataset.widgetAboutField] = el.value;
                sendBody();
                widgetsMarkDirty(w.id);
            });
        });
        node.querySelectorAll('[data-widget-fl-default-icon-pick]').forEach(el => {
            el.addEventListener('click', () => {
                openIconPicker(cls => {
                    c.defaultIcon = cls;
                    widgetsMarkDirty(w.id);
                    sendBody();
                    node.querySelectorAll('[data-widget-fl-default-icon-pick] i').forEach(i => { i.className = cls; });
                });
            });
        });

        // ───── ریپیتر آیتم‌های لیست شیک ─────
        const listEl = node.querySelector('[data-widget-fl-list]');
        function renderList() {
            listEl.innerHTML = c.items.map((it, idx) => widgetsFancyListItemRow(it, idx)).join('');
            if (widgetsFancyListItemSortable) widgetsFancyListItemSortable.destroy();
            widgetsFancyListItemSortable = Sortable.create(listEl, {
                handle: '.pbc-social-drag-handle',
                animation: 150,
                onEnd: (evt) => {
                    if (evt.oldIndex === evt.newIndex) return;
                    const moved = c.items.splice(evt.oldIndex, 1)[0];
                    c.items.splice(evt.newIndex, 0, moved);
                    widgetsMarkDirty(w.id);
                    sendBody();
                    renderList();
                },
            });
            wireListEvents();
        }
        function wireListEvents() {
            listEl.querySelectorAll('[data-widget-fl-expand]').forEach(el => {
                el.addEventListener('click', () => { c.items[+el.dataset.widgetFlExpand].open = true; renderList(); });
            });
            listEl.querySelectorAll('[data-widget-fl-collapse]').forEach(el => {
                el.addEventListener('click', () => { c.items[+el.dataset.widgetFlCollapse].open = false; renderList(); });
            });
            listEl.querySelectorAll('[data-widget-fl-remove]').forEach(el => {
                el.addEventListener('click', () => {
                    c.items.splice(+el.dataset.widgetFlRemove, 1);
                    widgetsMarkDirty(w.id);
                    sendBody();
                    renderList();
                });
            });
            listEl.querySelectorAll('[data-widget-fl-duplicate]').forEach(el => {
                el.addEventListener('click', () => {
                    const idx = +el.dataset.widgetFlDuplicate;
                    c.items.splice(idx + 1, 0, { ...c.items[idx], open: false });
                    widgetsMarkDirty(w.id);
                    sendBody();
                    renderList();
                });
            });
            listEl.querySelectorAll('[data-widget-fl-field]').forEach(el => {
                el.addEventListener('input', () => {
                    const idx = +el.closest('[data-widget-fl-idx]').dataset.widgetFlIdx;
                    c.items[idx][el.dataset.widgetFlField] = el.value;
                    sendBody();
                    widgetsMarkDirty(w.id);
                });
            });
            listEl.querySelectorAll('[data-widget-fl-newtab]').forEach(btn => {
                btn.addEventListener('click', () => {
                    const idx = +btn.dataset.widgetFlNewtab;
                    c.items[idx].linkNewTab = !c.items[idx].linkNewTab;
                    btn.classList.toggle('is-active', c.items[idx].linkNewTab);
                    btn.textContent = c.items[idx].linkNewTab ? 'فعال' : 'غیرفعال';
                    sendBody();
                    widgetsMarkDirty(w.id);
                });
            });
            listEl.querySelectorAll('[data-widget-fl-icon-pick]').forEach(el => {
                el.addEventListener('click', () => {
                    const idx = +el.closest('[data-widget-fl-idx]').dataset.widgetFlIdx;
                    openIconPicker(cls => {
                        c.items[idx].icon = cls;
                        widgetsMarkDirty(w.id);
                        sendBody();
                        renderList();
                    });
                });
            });
        }
        renderList();
        node.querySelector('[data-widget-fl-add]').addEventListener('click', () => {
            c.items.push({ title: '', subtitle: '', icon: '', link: '', linkNewTab: false, open: true });
            widgetsMarkDirty(w.id);
            sendBody();
            renderList();
        });
    }

    /* ───────────── ابزارک «لیست منوی دلخواه» (Capture135/136) ─────────────
       نوع واقعی جدید (custom-menu-list) — عیناً معماری «لیست شیک»، با
       آیتم ساده‌تر (فقط عنوان/آیکون/لینک، بدون زیرنویس) + «زبانه جدید؟»
       این‌بار یک سوییچ سطح-ویجته (روی همه‌ی آیتم‌ها یکسان اثر می‌ذاره،
       نه per-item) + دراپ‌داون «ستون‌ها» + سوییچ «۲ ستونه شدن محصولات
       در موبایل؟». «آیکون‌ها» عیناً subKey `icons`ی «درباره ما»/«لیست
       شیک» رو reuse می‌کنه (تب شناور، طبق تصریح کاربر). */
    function widgetsCustomMenuListBuildBodyHtml(c) {
        const items = c.items || [];
        if (!items.length) return '';
        let html = '<ul class="pbc-cml-list' + (c.columns && c.columns !== '1' ? ' pbc-cml-cols-' + c.columns : '') + '">';
        items.forEach(item => {
            const icon = item.icon || c.defaultIcon || '';
            const isLink = !!(item.link || '').trim();
            const tag = isLink ? 'a' : 'div';
            html += '<li class="pbc-cml-item">'
                + '<' + tag + (isLink ? ' href="' + menusEscapeHtml(item.link) + '"' + (c.newTab ? ' target="_blank" rel="noopener"' : '') : '') + ' class="pbc-cml-link">'
                + (icon ? '<span class="pbc-cml-icon"><i class="' + icon + '"></i></span>' : '')
                + (item.title ? '<span class="pbc-cml-title">' + menusEscapeHtml(item.title) + '</span>' : '')
                + '</' + tag + '></li>';
        });
        html += '</ul>';
        return html;
    }
    function widgetsCustomMenuListItemRow(item, idx) {
        if (!item.open) {
            const title = (item.title || '').trim() || '(بدون عنوان)';
            return '<div class="pbc-social-row" data-widget-cml-idx="' + idx + '">'
                + '<button type="button" data-widget-cml-remove="' + idx + '" title="حذف"><i class="fa-solid fa-xmark"></i></button>'
                + '<button type="button" data-widget-cml-duplicate="' + idx + '" title="کپی"><i class="fa-regular fa-copy"></i></button>'
                + '<span class="pbc-social-row-title" data-widget-cml-expand="' + idx + '" title="' + menusEscapeHtml(title) + '">' + menusEscapeHtml(title) + '</span>'
                + '<button type="button" data-widget-cml-expand="' + idx + '" title="باز کردن"><i class="fa-solid fa-chevron-left"></i></button>'
                + '<button type="button" class="pbc-social-drag-handle" title="جابه‌جایی"><i class="fa-solid fa-bars"></i></button>'
                + '</div>';
        }
        return '<div class="pbc-font-card" data-widget-cml-idx="' + idx + '" style="margin:0 0 8px">'
            + '<div class="pbc-font-card-header"><span>در حال افزودن</span>'
            + '<div class="pbc-font-card-header-icons">'
            + '<button type="button" data-widget-cml-remove="' + idx + '" title="حذف"><i class="fa-solid fa-xmark"></i></button>'
            + '<button type="button" data-widget-cml-duplicate="' + idx + '" title="کپی"><i class="fa-regular fa-copy"></i></button>'
            + '<button type="button" data-widget-cml-collapse="' + idx + '" title="جمع‌کردن"><i class="fa-solid fa-chevron-up"></i></button>'
            + '<button type="button" class="pbc-social-drag-handle" title="جابه‌جایی"><i class="fa-solid fa-bars"></i></button>'
            + '</div></div>'
            + '<div class="pbc-font-card-body">'
            + '<div class="pbc-field-label" style="margin-bottom:10px"><span>عنوان</span>'
            + '<input type="text" class="pbc-color-hex" style="flex:1;max-width:160px" data-widget-cml-field="title" value="' + menusEscapeHtml(item.title || '') + '"></div>'
            + '<div class="pbc-field-label" style="margin-bottom:10px"><span>آیکون</span>'
            + '<div style="display:flex;align-items:center;gap:8px">'
            + '<button type="button" class="pbc-social-icon-preview" data-widget-cml-icon-pick="' + idx + '"><i class="' + (item.icon || 'fa-solid fa-star') + '"></i></button>'
            + '<button type="button" class="pbc-btn-small" data-widget-cml-icon-pick="' + idx + '">انتخاب</button>'
            + '</div></div>'
            + '<div class="pbc-field-label"><span>لینک</span>'
            + '<input type="text" class="pbc-color-hex" style="flex:1;max-width:160px" dir="ltr" data-widget-cml-field="link" value="' + menusEscapeHtml(item.link || '') + '"></div>'
            + '</div></div>';
    }
    function widgetsRenderCustomMenuListFields(w) {
        const c = w.content;
        const s = w.settings;
        const toggle = (field, label) => (
            '<div class="pbc-widget-toggle-row">'
            + '<label style="margin:0;font-size:11px;color:#dfe4ea">' + label + '</label>'
            + '<button type="button" class="pbc-toggle-pill pbc-toggle-pill-sm' + (s[field] ? ' is-active' : '') + '" data-widget-toggle="' + field + '">' + (s[field] ? 'فعال' : 'غیرفعال') + '</button>'
            + '</div>'
        );
        const cmlToggle = (field, label) => (
            '<div class="pbc-widget-toggle-row">'
            + '<label style="margin:0;font-size:11px;color:#dfe4ea">' + label + '</label>'
            + '<button type="button" class="pbc-toggle-pill pbc-toggle-pill-sm' + (c[field] ? ' is-active' : '') + '" data-widget-cml-toggle="' + field + '">' + (c[field] ? 'فعال' : 'غیرفعال') + '</button>'
            + '</div>'
        );
        const gseBtn = (subKey, label) => (
            '<div class="pbc-widget-toggle-row">'
            + '<label style="margin:0;font-size:11px;color:#dfe4ea">' + label + '</label>'
            + '<button type="button" class="pbc-social-icon-preview pbc-social-icon-preview-sm" data-widget-sub-gse="' + subKey + '" title="طرح ' + label + '"><i class="fa-regular fa-square"></i></button>'
            + '</div>'
        );
        return '<div class="pbc-widget-toggle-row">'
            + '<label style="margin:0;font-size:11px;color:#dfe4ea">عنوان:</label>'
            + '<input type="text" class="pbc-input" data-widget-field="title" value="' + menusEscapeHtml(w.title || '') + '" style="flex:1;margin-right:8px">'
            + '</div>'
            + '<div data-widget-cml-list style="margin-top:4px">' + c.items.map((it, idx) => widgetsCustomMenuListItemRow(it, idx)).join('') + '</div>'
            + '<div class="pbc-field" style="padding:8px 0;text-align:center">'
            + '<button type="button" class="pbc-btn-small" data-widget-cml-add>+ افزودن</button>'
            + '</div>'
            + '<div class="pbc-field-label" style="margin:10px 16px"><span>آیکون پیشفرض</span>'
            + '<div style="display:flex;align-items:center;gap:8px">'
            + '<button type="button" class="pbc-social-icon-preview" data-widget-cml-default-icon-pick><i class="' + (c.defaultIcon || 'fa-solid fa-star') + '"></i></button>'
            + '<button type="button" class="pbc-btn-small" data-widget-cml-default-icon-pick>انتخاب</button>'
            + '</div></div>'
            + gseBtn('icons', 'آیکون‌ها')
            + widgetsAboutDropdown('columns', 'ستون‌ها', CUSTOM_MENU_LIST_COLUMNS, c.columns || '1')
            + cmlToggle('mobileTwoColProducts', '۲ ستونه شدن محصولات در موبایل؟')
            + cmlToggle('newTab', 'زبانه جدید؟')
            + toggle('hideTitle', 'عنوان پنهان شود؟')
            + toggle('removeContainer', 'کانتینر حذف شود؟')
            + toggle('centerMobile', 'وسط چین شدن در موبایل؟')
            + toggle('hideMobile', 'در موبایل مخفی شود؟');
    }
    let widgetsCustomMenuListItemSortable = null;
    function widgetsWireCustomMenuListEvents(w, node) {
        const c = w.content;
        const sendBody = () => sendPreview('widget_custom_menu_list_body', { id: w.id, html: widgetsCustomMenuListBuildBodyHtml(c) });

        node.querySelectorAll('select[data-widget-about-field]').forEach(el => {
            el.addEventListener('change', () => {
                c[el.dataset.widgetAboutField] = el.value;
                sendBody();
                widgetsMarkDirty(w.id);
            });
        });
        node.querySelectorAll('[data-widget-cml-toggle]').forEach(btn => {
            btn.addEventListener('click', () => {
                const field = btn.dataset.widgetCmlToggle;
                c[field] = !c[field];
                btn.classList.toggle('is-active', c[field]);
                btn.textContent = c[field] ? 'فعال' : 'غیرفعال';
                sendBody();
                widgetsMarkDirty(w.id);
            });
        });
        node.querySelectorAll('[data-widget-cml-default-icon-pick]').forEach(el => {
            el.addEventListener('click', () => {
                openIconPicker(cls => {
                    c.defaultIcon = cls;
                    widgetsMarkDirty(w.id);
                    sendBody();
                    node.querySelectorAll('[data-widget-cml-default-icon-pick] i').forEach(i => { i.className = cls; });
                });
            });
        });

        // ───── ریپیتر آیتم‌های لیست منوی دلخواه ─────
        const listEl = node.querySelector('[data-widget-cml-list]');
        function renderList() {
            listEl.innerHTML = c.items.map((it, idx) => widgetsCustomMenuListItemRow(it, idx)).join('');
            if (widgetsCustomMenuListItemSortable) widgetsCustomMenuListItemSortable.destroy();
            widgetsCustomMenuListItemSortable = Sortable.create(listEl, {
                handle: '.pbc-social-drag-handle',
                animation: 150,
                onEnd: (evt) => {
                    if (evt.oldIndex === evt.newIndex) return;
                    const moved = c.items.splice(evt.oldIndex, 1)[0];
                    c.items.splice(evt.newIndex, 0, moved);
                    widgetsMarkDirty(w.id);
                    sendBody();
                    renderList();
                },
            });
            wireListEvents();
        }
        function wireListEvents() {
            listEl.querySelectorAll('[data-widget-cml-expand]').forEach(el => {
                el.addEventListener('click', () => { c.items[+el.dataset.widgetCmlExpand].open = true; renderList(); });
            });
            listEl.querySelectorAll('[data-widget-cml-collapse]').forEach(el => {
                el.addEventListener('click', () => { c.items[+el.dataset.widgetCmlCollapse].open = false; renderList(); });
            });
            listEl.querySelectorAll('[data-widget-cml-remove]').forEach(el => {
                el.addEventListener('click', () => {
                    c.items.splice(+el.dataset.widgetCmlRemove, 1);
                    widgetsMarkDirty(w.id);
                    sendBody();
                    renderList();
                });
            });
            listEl.querySelectorAll('[data-widget-cml-duplicate]').forEach(el => {
                el.addEventListener('click', () => {
                    const idx = +el.dataset.widgetCmlDuplicate;
                    c.items.splice(idx + 1, 0, { ...c.items[idx], open: false });
                    widgetsMarkDirty(w.id);
                    sendBody();
                    renderList();
                });
            });
            listEl.querySelectorAll('[data-widget-cml-field]').forEach(el => {
                el.addEventListener('input', () => {
                    const idx = +el.closest('[data-widget-cml-idx]').dataset.widgetCmlIdx;
                    c.items[idx][el.dataset.widgetCmlField] = el.value;
                    sendBody();
                    widgetsMarkDirty(w.id);
                });
            });
            listEl.querySelectorAll('[data-widget-cml-icon-pick]').forEach(el => {
                el.addEventListener('click', () => {
                    const idx = +el.closest('[data-widget-cml-idx]').dataset.widgetCmlIdx;
                    openIconPicker(cls => {
                        c.items[idx].icon = cls;
                        widgetsMarkDirty(w.id);
                        sendBody();
                        renderList();
                    });
                });
            });
        }
        renderList();
        node.querySelector('[data-widget-cml-add]').addEventListener('click', () => {
            c.items.push({ title: '', icon: '', link: '', open: true });
            widgetsMarkDirty(w.id);
            sendBody();
            renderList();
        });
    }

    /* ───────────── ابزارک «لیست نوشته‌ها» (Capture137) ─────────────
       نوع واقعی جدید (posts-list) — بر خلاف بقیه‌ی ویجت‌های این ادامه،
       بدون ریپیتر: یک فرم تخت از فیلدهای WP_Query-محور (نوع پست/تعداد/
       ترتیب/فیلتر دسته‌بندی/متا/ادامه‌مطلب). طبق عکس مرجع، هر فیلد
       (حتی موارد کوتاه مثل «کلاس») لیبل روی یک خط + کنترل تمام‌عرض روی
       خط بعد داره — نه الگوی فشرده‌ی هم‌خطِ بقیه‌ی سوییچ‌ها، عیناً همون
       الگوی «توضیحات»ی هورز/لیست‌شیک. فعلاً فقط UI+ذخیره؛ اتصال واقعی
       به یک کوئری محتوای واقعی (چون اکثر «نوع پست»های عکس مثل «عناصر
       شناور»/«قالب‌های من»/«راهنمای اندازه» اصلاً معادل واقعی توی این
       پروژه ندارن) قدم بعدیه. */
    function widgetsRenderPostsListFields(w) {
        const c = w.content;
        const s = w.settings;
        const field = (key, label) => (
            '<div class="pbc-field" style="padding:10px 0">'
            + '<label style="display:block;margin:0 0 6px;font-size:11px;color:#dfe4ea">' + label + '</label>'
            + '<input type="text" class="pbc-input" data-widget-pl-field="' + key + '" value="' + menusEscapeHtml(c[key] || '') + '" style="width:100%">'
            + '</div>'
        );
        const select = (key, label, options) => (
            '<div class="pbc-field" style="padding:10px 0">'
            + '<label style="display:block;margin:0 0 6px;font-size:11px;color:#dfe4ea">' + label + '</label>'
            + '<select class="pbc-select" data-widget-pl-field="' + key + '" style="width:100%">'
            + options.map(([v, l]) => '<option value="' + v + '"' + (c[key] === v ? ' selected' : '') + '>' + menusEscapeHtml(l) + '</option>').join('')
            + '</select></div>'
        );
        const toggle = (fld, label) => (
            '<div class="pbc-widget-toggle-row">'
            + '<label style="margin:0;font-size:11px;color:#dfe4ea">' + label + '</label>'
            + '<button type="button" class="pbc-toggle-pill pbc-toggle-pill-sm' + (s[fld] ? ' is-active' : '') + '" data-widget-toggle="' + fld + '">' + (s[fld] ? 'فعال' : 'غیرفعال') + '</button>'
            + '</div>'
        );
        return '<div class="pbc-widget-toggle-row">'
            + '<label style="margin:0;font-size:11px;color:#dfe4ea">عنوان:</label>'
            + '<input type="text" class="pbc-input" data-widget-field="title" value="' + menusEscapeHtml(w.title || '') + '" style="flex:1;margin-right:8px">'
            + '</div>'
            + field('htmlId', 'شناسه')
            + field('htmlClass', 'کلاس')
            + select('postType', 'نوع پست', POSTS_LIST_POST_TYPES)
            + field('postsCount', 'تعداد نوشته‌ها')
            + field('postsPerLoad', 'تعداد نوشته‌ها برای نمایش یکباره')
            + select('orderBy', 'ترتیب نمایش', POSTS_LIST_ORDERBY)
            + select('order', 'ترتیب', POSTS_LIST_ORDER)
            + '<p class="pbc-field-hint" style="padding:0 0 4px">فقط از یک گزینه در لیست زیر استفاده کنید</p>'
            + field('categoryInclude', 'شامل شناسه دسته بندی')
            + field('categoryExclude', 'نادیده گرفتن دسته بندی با شناسه')
            + select('taxonomy', 'رده بندی ها', POSTS_LIST_TAXONOMY)
            + field('slug', 'نامک را وارد کنید')
            + field('metaKey', 'کلید واژه متا')
            + field('metaValue', 'مقدار متا')
            + select('metaCompare', 'متای مقایسه', POSTS_LIST_META_COMPARE)
            + field('readMoreText', 'ادامه مطلب')
            + field('readMoreLink', 'لینک ادامه مطلب')
            + toggle('hideTitle', 'عنوان پنهان شود؟')
            + toggle('removeContainer', 'کانتینر حذف شود؟')
            + toggle('centerMobile', 'وسط چین شدن در موبایل؟')
            + toggle('hideMobile', 'در موبایل مخفی شود؟');
    }
    function widgetsWirePostsListEvents(w, node) {
        const c = w.content;
        node.querySelectorAll('[data-widget-pl-field]').forEach(el => {
            const evtName = el.tagName === 'SELECT' ? 'change' : 'input';
            el.addEventListener(evtName, () => {
                c[el.dataset.widgetPlField] = el.value;
                widgetsMarkDirty(w.id);
            });
        });
    }

    /* ───────────── ابزارک «محتوای صفحه» (Capture138) ─────────────
       نوع واقعی جدید (page-content) — ساده‌ترین ویجت تا این‌جا: فقط
       عنوان + یک دراپ‌داون «برگه» که طبق تصریح دقیق کاربر («مانند
       آیتم انتخاب سربرگ... همان موارد را فراخوانی می‌کند») عیناً از
       همون `renderPatternOptionsJs()`ی «سربرگ ‹ الگوی دلخواه»/«سربرگ
       (موبایل)» reuse می‌کنه — بدون هیچ کد جدیدی برای ساخت گزینه‌ها. */
    function widgetsRenderPageContentFields(w) {
        const c = w.content;
        const s = w.settings;
        const toggle = (field, label) => (
            '<div class="pbc-widget-toggle-row">'
            + '<label style="margin:0;font-size:11px;color:#dfe4ea">' + label + '</label>'
            + '<button type="button" class="pbc-toggle-pill pbc-toggle-pill-sm' + (s[field] ? ' is-active' : '') + '" data-widget-toggle="' + field + '">' + (s[field] ? 'فعال' : 'غیرفعال') + '</button>'
            + '</div>'
        );
        return '<div class="pbc-widget-toggle-row">'
            + '<label style="margin:0;font-size:11px;color:#dfe4ea">عنوان:</label>'
            + '<input type="text" class="pbc-input" data-widget-field="title" value="' + menusEscapeHtml(w.title || '') + '" style="flex:1;margin-right:8px">'
            + '</div>'
            + '<div class="pbc-field">'
            + '<div class="pbc-field-label">'
            + '<span>برگه</span>'
            + '<select class="pbc-select" data-widget-pc-field="page">' + renderPatternOptionsJs(c.page || 'default') + '</select>'
            + '</div></div>'
            + toggle('hideTitle', 'عنوان پنهان شود؟')
            + toggle('removeContainer', 'کانتینر حذف شود؟')
            + toggle('centerMobile', 'وسط چین شدن در موبایل؟')
            + toggle('hideMobile', 'در موبایل مخفی شود؟');
    }
    function widgetsWirePageContentEvents(w, node) {
        const c = w.content;
        node.querySelectorAll('[data-widget-pc-field]').forEach(el => {
            el.addEventListener('change', () => {
                c[el.dataset.widgetPcField] = el.value;
                widgetsMarkDirty(w.id);
            });
        });
    }

    /* ───────────── ابزارک «منوی دلخواه» (Capture139) ─────────────
       نوع واقعی جدید (custom-menu) — طبق پاسخ صریح کاربر به
       AskUserQuestion، دراپ‌داون «منو» یک لیست پویای واقعی از جدول
       `menus` است (نه ۱۵ گزینه‌ی ثابت جای‌گیرنده‌ی متن اولیه). رندر
       واقعی، درخت کامل آیتم‌های همون فهرست واقعی (`Menu.items`، دقیقاً
       همون شکل داده‌ای که «فهرست‌ها» تولید می‌کنه: label/url/target/
       is_active/children) رو بازگو می‌کنه. */
    function widgetsRenderCustomMenuFields(w) {
        const c = w.content;
        const s = w.settings;
        const toggle = (field, label) => (
            '<div class="pbc-widget-toggle-row">'
            + '<label style="margin:0;font-size:11px;color:#dfe4ea">' + label + '</label>'
            + '<button type="button" class="pbc-toggle-pill pbc-toggle-pill-sm' + (s[field] ? ' is-active' : '') + '" data-widget-toggle="' + field + '">' + (s[field] ? 'فعال' : 'غیرفعال') + '</button>'
            + '</div>'
        );
        const cmToggle = (field, label) => (
            '<div class="pbc-widget-toggle-row">'
            + '<label style="margin:0;font-size:11px;color:#dfe4ea">' + label + '</label>'
            + '<button type="button" class="pbc-toggle-pill pbc-toggle-pill-sm' + (c[field] ? ' is-active' : '') + '" data-widget-cm-toggle="' + field + '">' + (c[field] ? 'فعال' : 'غیرفعال') + '</button>'
            + '</div>'
        );
        const gseBtn = (subKey, label) => (
            '<div class="pbc-widget-toggle-row">'
            + '<label style="margin:0;font-size:11px;color:#dfe4ea">' + label + '</label>'
            + '<button type="button" class="pbc-social-icon-preview pbc-social-icon-preview-sm" data-widget-sub-gse="' + subKey + '" title="طرح ' + label + '"><i class="fa-regular fa-square"></i></button>'
            + '</div>'
        );
        return '<div class="pbc-widget-toggle-row">'
            + '<label style="margin:0;font-size:11px;color:#dfe4ea">عنوان:</label>'
            + '<input type="text" class="pbc-input" data-widget-field="title" value="' + menusEscapeHtml(w.title || '') + '" style="flex:1;margin-right:8px">'
            + '</div>'
            + '<div class="pbc-widget-toggle-row">'
            + '<label style="margin:0;font-size:11px;color:#dfe4ea">منو</label>'
            + '<select class="pbc-select" data-widget-cm-field="menu">' + renderCustomMenuOptionsJs(c.menu || '') + '</select>'
            + '</div>'
            + cmToggle('disableDefaultStyles', 'استایل‌های پیشفرض غیرفعال شوند؟')
            + '<div class="pbc-widget-toggle-row">'
            + '<label style="margin:0;font-size:11px;color:#dfe4ea">طرح</label>'
            + '<select class="pbc-select" data-widget-cm-field="layout">' + CUSTOM_MENU_LAYOUTS.map(([v, l]) => '<option value="' + v + '"' + ((c.layout || 'vertical') === v ? ' selected' : '') + '>' + l + '</option>').join('') + '</select>'
            + '</div>'
            + gseBtn('menuIcons', 'آیکون‌ها')
            + gseBtn('menuLinks', 'لینک‌ها')
            + toggle('hideTitle', 'عنوان پنهان شود؟')
            + toggle('removeContainer', 'کانتینر حذف شود؟')
            + toggle('centerMobile', 'وسط چین شدن در موبایل؟')
            + toggle('hideMobile', 'در موبایل مخفی شود؟');
    }
    function widgetsWireCustomMenuEvents(w, node) {
        const c = w.content;
        node.querySelectorAll('[data-widget-cm-field]').forEach(el => {
            el.addEventListener('change', () => {
                c[el.dataset.widgetCmField] = el.value;
                widgetsMarkDirty(w.id);
            });
        });
        node.querySelectorAll('[data-widget-cm-toggle]').forEach(btn => {
            btn.addEventListener('click', () => {
                const field = btn.dataset.widgetCmToggle;
                c[field] = !c[field];
                btn.classList.toggle('is-active', c[field]);
                btn.textContent = c[field] ? 'فعال' : 'غیرفعال';
                widgetsMarkDirty(w.id);
            });
        });
    }

    /* ───────────── ابزارک «نمونه کارها» (Capture140) ─────────────
       نوع واقعی جدید (portfolio) — عنوان/نوع‌پست(متنی آزاد)/تعداد +
       دو جفت چک‌باکسِ متقابلاً‌منحصر («ستون‌ها»: ۲/۳، «ترتیب»: DESC/ASC)
       + ۴ سوییچ مشترک. ⚠️ فقط UI+ذخیره — این پروژه هیچ مدل/جدول واقعی
       برای «نمونه کار»/Portfolio نداره (طبق تأیید مستقیم `class_exists`)؛
       چون «نوع پست» اینجا برخلاف «لیست نوشته‌ها» یک باکس متنیِ آزاده (نه
       دراپ‌داون بسته)، رندرر واقعی فقط وقتی مقدار دقیقاً 'post' باشه
       (یعنی ادمین صراحتاً نوشته‌های واقعی رو خواسته) کوئری واقعی می‌زنه؛
       برای هر مقدار دیگه (از جمله پیش‌فرض 'portfolio') چیزی رندر
       نمی‌شه — نه یک خروجی جعلی. */
    function widgetsRenderPortfolioFields(w) {
        const c = w.content;
        const s = w.settings;
        const toggle = (field, label) => (
            '<div class="pbc-widget-toggle-row">'
            + '<label style="margin:0;font-size:11px;color:#dfe4ea">' + label + '</label>'
            + '<button type="button" class="pbc-toggle-pill pbc-toggle-pill-sm' + (s[field] ? ' is-active' : '') + '" data-widget-toggle="' + field + '">' + (s[field] ? 'فعال' : 'غیرفعال') + '</button>'
            + '</div>'
        );
        const field = (key, label, defaultValue) => (
            '<div class="pbc-field" style="padding:10px 0">'
            + '<label style="display:block;margin:0 0 6px;font-size:11px;color:#dfe4ea">' + label + '</label>'
            + '<input type="text" class="pbc-input" data-widget-pf-field="' + key + '" value="' + menusEscapeHtml(c[key] || defaultValue || '') + '" style="width:100%">'
            + '</div>'
        );
        const checkPair = (groupKey, options, label, defaultValue) => (
            '<div class="pbc-field-label">'
            + '<span>' + label + '</span>'
            + '<div style="display:flex;flex-direction:column;gap:4px">'
            + options.map(([v, l]) => (
                '<label style="display:flex;align-items:center;gap:6px;cursor:pointer;font-size:11px;color:#dfe4ea;justify-content:flex-end">'
                + l
                + '<input type="checkbox" class="pbc-checkbox" data-widget-pf-radio="' + groupKey + '" data-widget-pf-radio-value="' + v + '"' + ((c[groupKey] || defaultValue) === v ? ' checked' : '') + '>'
                + '</label>'
            )).join('')
            + '</div></div>'
        );
        return '<div class="pbc-widget-toggle-row">'
            + '<label style="margin:0;font-size:11px;color:#dfe4ea">عنوان:</label>'
            + '<input type="text" class="pbc-input" data-widget-field="title" value="' + menusEscapeHtml(w.title || '') + '" style="flex:1;margin-right:8px">'
            + '</div>'
            + field('postType', 'نوع پست', 'portfolio')
            + field('count', 'تعداد', '9')
            + checkPair('columns', [['2', '۲ ستونه'], ['3', '۳ ستونه']], 'ستون‌ها', '3')
            + checkPair('order', [['desc', 'DESC'], ['asc', 'ASC']], 'ترتیب', 'desc')
            + toggle('hideTitle', 'عنوان پنهان شود؟')
            + toggle('removeContainer', 'کانتینر حذف شود؟')
            + toggle('centerMobile', 'وسط چین شدن در موبایل؟')
            + toggle('hideMobile', 'در موبایل مخفی شود؟');
    }
    function widgetsWirePortfolioEvents(w, node) {
        const c = w.content;
        node.querySelectorAll('[data-widget-pf-field]').forEach(el => {
            el.addEventListener('input', () => {
                c[el.dataset.widgetPfField] = el.value;
                widgetsMarkDirty(w.id);
            });
        });
        node.querySelectorAll('[data-widget-pf-radio]').forEach(cb => {
            cb.addEventListener('change', () => {
                const group = cb.dataset.widgetPfRadio;
                const value = cb.dataset.widgetPfRadioValue;
                c[group] = value;
                node.querySelectorAll('[data-widget-pf-radio="' + group + '"]').forEach(sib => {
                    sib.checked = sib.dataset.widgetPfRadioValue === value;
                });
                widgetsMarkDirty(w.id);
            });
        });
    }

    /* ───────────── ابزارک «ورود - ثبت‌نام» (Capture141) ─────────────
       نوع واقعی جدید (login-register) — بر خلاف بقیه‌ی ابزارک‌های این
       ادامه، این‌بار پروژه واقعاً یک سیستم احراز هویت کامل و فعال داره
       (`login`/`register`/`password.email`/`logout`، همون route هایی
       که صفحات واقعی `auth/login.blade.php`/`auth/register.blade.php`/
       `auth/forgot-password.blade.php` ازشون استفاده می‌کنن) — پس رندر
       واقعی این ویجت هم واقعاً به همون route های واقعی وصل شد (فرم‌های
       POST واقعی با CSRF واقعی)، نه یک UI+ذخیره‌ی تنها.

       چهار توگل رفتاری («فرم ورود؟»/«فرم ثبت‌نام؟»/«تنظیم مجدد رمز
       عبور؟»/«نمایش فرم برای مدیر؟») سطح-محتوا هستن (نه سطح-تنظیمات)،
       چون مستقیم رفتار خروجی رو کنترل می‌کنن. تفسیر گزارش‌شده (نه حدسِ
       کورکورانه، بر اساس معنای واقعی این فیلد در ویجت مرجع Login|Register
       المنتور که این ابزارک دقیقاً از روش الگو گرفته): «نمایش فرم برای
       مدیر؟» یعنی وقتی بازدیدکننده از قبل لاگین کرده، پیش‌فرض (خاموش)
       به‌جای فرم‌ها فقط لینک «خروج» رو نشون بده؛ روشن‌کردنش همیشه فرم رو
       نشون می‌ده (صرف‌نظر از وضعیت لاگین) — برای تست/دیدن ظاهر ویجت
       توسط خودِ ادمین.

       سه لیبل ایمیل جدا («نام کاربری»، «ایمیل شما»، «ایمیل») دقیقاً
       مطابق سه فیلد متفاوتِ همون ویجت مرجع: «نام کاربری» = لیبل فیلد
       ایمیل/یوزرنیم فرم ورود، «ایمیل شما» = لیبل فیلد ایمیل فرم بازیابی
       رمز، «ایمیل» = لیبل فیلد ایمیل فرم ثبت‌نام.

       ⚠️ محدودیت آگاهانه: «تغییر مسیر URL» فقط ذخیره می‌شه — اعمال
       واقعیش نیازمند دست‌بردن توی کنترلرهای مشترک و امنیتیِ
       `AuthenticatedSessionController`/`RegisteredUserController` (که
       صفحه‌ی واقعی `/login`/`/register` سایت هم همون‌ها رو استفاده
       می‌کنه) بود؛ به‌جای ریسک‌کردن رفتار ورود/ثبت‌نام واقعی کل سایت،
       این فیلد فقط ذخیره می‌شه، و بعد از ورود/ثبت‌نام واقعی همون منطق
       نقش-محورِ موجودِ سایت (ادمین→داشبورد، مشتری→حساب کاربری) اجرا
       می‌شه — دقیقاً همون رفتار صفحه‌ی واقعی `/login`. */
    function widgetsRenderLoginRegisterFields(w) {
        const c = w.content;
        const s = w.settings;
        const toggle = (field, label) => (
            '<div class="pbc-widget-toggle-row">'
            + '<label style="margin:0;font-size:11px;color:#dfe4ea">' + label + '</label>'
            + '<button type="button" class="pbc-toggle-pill pbc-toggle-pill-sm' + (s[field] ? ' is-active' : '') + '" data-widget-toggle="' + field + '">' + (s[field] ? 'فعال' : 'غیرفعال') + '</button>'
            + '</div>'
        );
        const lrToggle = (field, label, defaultValue) => {
            const active = c[field] === undefined ? !!defaultValue : !!c[field];
            return '<div class="pbc-widget-toggle-row">'
                + '<label style="margin:0;font-size:11px;color:#dfe4ea">' + label + '</label>'
                + '<button type="button" class="pbc-toggle-pill pbc-toggle-pill-sm' + (active ? ' is-active' : '') + '" data-widget-lr-toggle="' + field + '">' + (active ? 'فعال' : 'غیرفعال') + '</button>'
                + '</div>';
        };
        const field = (key, label, defaultValue) => (
            '<div class="pbc-field" style="padding:10px 0">'
            + '<label style="display:block;margin:0 0 6px;font-size:11px;color:#dfe4ea">' + label + '</label>'
            + '<input type="text" class="pbc-input" data-widget-lr-field="' + key + '" value="' + menusEscapeHtml(c[key] !== undefined ? c[key] : (defaultValue || '')) + '" style="width:100%">'
            + '</div>'
        );
        const gseBtn = (subKey, label) => (
            '<div class="pbc-widget-toggle-row">'
            + '<label style="margin:0;font-size:11px;color:#dfe4ea">' + label + '</label>'
            + '<button type="button" class="pbc-social-icon-preview pbc-social-icon-preview-sm" data-widget-sub-gse="' + subKey + '" title="طرح ' + label + '"><i class="fa-regular fa-square"></i></button>'
            + '</div>'
        );
        return '<div class="pbc-widget-toggle-row">'
            + '<label style="margin:0;font-size:11px;color:#dfe4ea">عنوان:</label>'
            + '<input type="text" class="pbc-input" data-widget-field="title" value="' + menusEscapeHtml(w.title || '') + '" style="flex:1;margin-right:8px">'
            + '</div>'
            + lrToggle('loginEnabled', 'فرم ورود؟', true)
            + lrToggle('registerEnabled', 'فرم ثبت‌نام؟', false)
            + lrToggle('resetEnabled', 'تنظیم مجدد رمز عبور؟', false)
            + lrToggle('showForAdmin', 'نمایش فرم برای مدیر؟', false)
            + field('redirectUrl', 'تغییر مسیر URL')
            + field('gdprText', 'تأیید GDPR')
            + field('gdprError', 'خطای GDPR')
            + field('usernameLabel', 'نام کاربری', 'نام کاربری یا ایمیل')
            + field('passwordLabel', 'کلمه عبور', 'کلمه عبور')
            + field('yourEmailLabel', 'ایمیل شما', 'ایمیل شما')
            + field('emailLabel', 'ایمیل', 'ایمیل')
            + field('loginButtonText', 'دکمه ورود', 'ورود')
            + field('registerButtonText', 'دکمه عضویت', 'عضویت')
            + field('resetButtonText', 'دکمه بازیابی رمز عبور', 'بازیابی رمز عبور')
            + field('customLoginLink', 'لینک ورود دلخواه')
            + field('forgotPasswordLink', 'لینک فراموشی رمز عبور')
            + field('registerLink', 'لینک عضویت')
            + field('logoutText', 'خروج', 'خروج')
            + gseBtn('authContainer', 'کانتینر')
            + gseBtn('authInputs', 'ورودی متن')
            + gseBtn('authButtons', 'دکمه‌ها')
            + gseBtn('authLinks', 'لینک‌ها')
            + toggle('hideTitle', 'عنوان پنهان شود؟')
            + toggle('removeContainer', 'کانتینر حذف شود؟')
            + toggle('centerMobile', 'وسط چین شدن در موبایل؟')
            + toggle('hideMobile', 'در موبایل مخفی شود؟');
    }
    /* ───────────── ابزارک «پست‌ها و چرخ‌و‌فلک» (Capture142) ─────────────
       نوع واقعی جدید (post-carousel) — فقط UI+ذخیره؛ این پروژه فعلاً
       موتور رندر واقعیِ چرخ‌و‌فلک (با ۱۴ حالت جزئیات + ۳ حالت شناور)
       نداره، دقیقاً همون محدودیت مستندشده‌ی «لیست نوشته‌ها»/«نمونه
       کارها» (اول UI کامل، اعمال واقعی روی خروجی قدم بعدیه).

       ⚠️ تصحیح گزارش‌شده (نه حدس کورکورانه): سومین فیلد عدد+اسلایدر رو
       متن کاربر «فقط پست» نامید، ولی خودِ عکس مرجع (Capture142) به‌وضوح
       «فضا پست‌ها» (فاصله‌ی بین پست‌ها) رو نشون می‌ده — یک شباهت تایپی
       بین «فقط» و «فضا». چون عکس منبع اصلی‌تره، همین («فضا پست‌ها»)
       پیاده‌سازی شد.

       انتخاب‌گر «طرح‌بندی»: طبق تصریح دقیق کاربر («الزاماً باید عکس
       گذاشته بشه»)، هر ۴ گزینه یک SVG کوچیک دست‌ساز (نه آیکون فونت)
       داره که واقعاً چیدمان اون طرح رو نشون می‌ده؛ حالت انتخاب‌شده کادر
       آبی (`#1967d2`) می‌گیره — دقیقاً طبق تصریح. */
    function widgetsRenderPostCarouselFields(w) {
        const c = w.content;
        const s = w.settings;
        const toggle = (field, label, defaultValue) => {
            const active = s[field] === undefined ? !!defaultValue : !!s[field];
            return '<div class="pbc-widget-toggle-row">'
                + '<label style="margin:0;font-size:11px;color:#dfe4ea">' + label + '</label>'
                + '<button type="button" class="pbc-toggle-pill pbc-toggle-pill-sm' + (active ? ' is-active' : '') + '" data-widget-toggle="' + field + '">' + (active ? 'فعال' : 'غیرفعال') + '</button>'
                + '</div>';
        };
        const pcToggle = (field, label) => (
            '<div class="pbc-widget-toggle-row">'
            + '<label style="margin:0;font-size:11px;color:#dfe4ea">' + label + '</label>'
            + '<button type="button" class="pbc-toggle-pill pbc-toggle-pill-sm' + (c[field] ? ' is-active' : '') + '" data-widget-pc-toggle="' + field + '">' + (c[field] ? 'فعال' : 'غیرفعال') + '</button>'
            + '</div>'
        );
        const field = (key, label) => (
            '<div class="pbc-field" style="padding:10px 0">'
            + '<label style="display:block;margin:0 0 6px;font-size:11px;color:#dfe4ea">' + label + '</label>'
            + '<input type="text" class="pbc-input" data-widget-pc-field="' + key + '" value="' + menusEscapeHtml(c[key] || '') + '" style="width:100%">'
            + '</div>'
        );
        const select = (key, label, options, defaultValue) => (
            '<div class="pbc-field" style="padding:10px 0">'
            + '<label style="display:block;margin:0 0 6px;font-size:11px;color:#dfe4ea">' + label + '</label>'
            + '<select class="pbc-select" data-widget-pc-field="' + key + '" style="width:100%">'
            + options.map(([v, l]) => '<option value="' + v + '"' + ((c[key] || defaultValue) === v ? ' selected' : '') + '>' + menusEscapeHtml(l) + '</option>').join('')
            + '</select></div>'
        );
        const numSlider = (key, label, max) => (
            '<div class="pbc-widget-toggle-row">'
            + '<label style="margin:0;font-size:11px;color:#dfe4ea">' + label + '</label>'
            + '<div style="display:flex;align-items:center;gap:6px;flex:1;margin-right:8px;max-width:200px">'
            + '<input type="range" class="pbc-slider" min="0" max="' + max + '" value="' + (parseInt(c[key], 10) || 0) + '" style="flex:1" data-widget-pc-range="' + key + '">'
            + '<input type="number" class="pbc-input" min="0" max="' + max + '" value="' + menusEscapeHtml(c[key] || '') + '" style="width:56px;flex:none" data-widget-pc-field="' + key + '">'
            + '</div></div>'
        );
        const gseBtn = (subKey, label) => (
            '<div class="pbc-widget-toggle-row">'
            + '<label style="margin:0;font-size:11px;color:#dfe4ea">' + label + '</label>'
            + '<button type="button" class="pbc-social-icon-preview pbc-social-icon-preview-sm" data-widget-sub-gse="' + subKey + '" title="طرح ' + label + '"><i class="fa-regular fa-square"></i></button>'
            + '</div>'
        );
        const layoutGrid = '<div class="pbc-field" style="padding:10px 0">'
            + '<label style="display:block;margin:0 0 8px;font-size:11px;color:#dfe4ea;text-align:center">طرح بندی</label>'
            + '<div class="pbc-layout-tile-grid">'
            + POST_CAROUSEL_LAYOUTS.map(([v, l]) => (
                '<button type="button" class="pbc-layout-tile' + ((c.layout || 'grid') === v ? ' is-active' : '') + '" data-widget-pc-layout="' + v + '" title="' + menusEscapeHtml(l) + '">'
                + POST_CAROUSEL_LAYOUT_SVG[v]
                + '</button>'
            )).join('')
            + '</div></div>';
        return '<div class="pbc-widget-toggle-row">'
            + '<label style="margin:0;font-size:11px;color:#dfe4ea">عنوان:</label>'
            + '<input type="text" class="pbc-input" data-widget-field="title" value="' + menusEscapeHtml(w.title || '') + '" style="flex:1;margin-right:8px">'
            + '</div>'
            + layoutGrid
            + field('imageSize', 'اندازه تصویر')
            + numSlider('postsCount', 'تعداد پست ها', 50)
            + numSlider('slidesToShow', 'تعداد اسلایدها برای نمایش', 10)
            + numSlider('postsGap', 'فضا پست ها', 100)
            + field('postTypes', 'پست تایپ ها')
            + field('categoryId', 'شناسه دسته بندی')
            + pcToggle('singleLineTitle', 'تک خطی شدن عنوان')
            + '<div class="pbc-widget-toggle-row">'
            + '<label style="margin:0;font-size:11px;color:#dfe4ea">آیکون</label>'
            + '<button type="button" class="pbc-btn-small" data-widget-pc-icon-pick><i class="' + (c.icon || 'fa-regular fa-star') + '" style="margin-left:6px"></i>انتخاب</button>'
            + '</div>'
            + select('postDetails', 'جزئیات پست ها', POST_CAROUSEL_DETAILS, 'title-desc-excerpt-hover')
            + select('hoverVisibility', 'قابلیت نمایش حالت شناور', POST_CAROUSEL_HOVER_VISIBILITY, 'show-on-hover')
            + gseBtn('pcOverlay', 'روکش')
            + gseBtn('pcIcons', 'آیکون‌ها')
            + gseBtn('pcContent', 'محتوا')
            + gseBtn('pcTitle', 'عنوان')
            + gseBtn('pcDot', 'نقطه چرخ و فلک')
            + gseBtn('pcPrevIcon', 'آیکون قبلی چرخ و فلک')
            + gseBtn('pcNextIcon', 'آیکون بعدی چرخ و فلک')
            + toggle('hideTitle', 'عنوان پنهان شود؟', false)
            + toggle('removeContainer', 'کانتینر حذف شود؟', false)
            + toggle('centerMobile', 'وسط چین شدن در موبایل؟', true)
            + toggle('hideMobile', 'در موبایل مخفی شود؟', false);
    }
    function widgetsWirePostCarouselEvents(w, node) {
        const c = w.content;
        node.querySelectorAll('[data-widget-pc-field]').forEach(el => {
            const evtName = el.tagName === 'SELECT' ? 'change' : 'input';
            el.addEventListener(evtName, () => {
                c[el.dataset.widgetPcField] = el.value;
                widgetsMarkDirty(w.id);
                const sib = node.querySelector('[data-widget-pc-range="' + el.dataset.widgetPcField + '"]');
                if (sib) sib.value = el.value || 0;
            });
        });
        node.querySelectorAll('[data-widget-pc-range]').forEach(el => {
            el.addEventListener('input', () => {
                const key = el.dataset.widgetPcRange;
                c[key] = el.value;
                const sib = node.querySelector('[data-widget-pc-field="' + key + '"]');
                if (sib) sib.value = el.value;
                widgetsMarkDirty(w.id);
            });
        });
        node.querySelectorAll('[data-widget-pc-toggle]').forEach(btn => {
            btn.addEventListener('click', () => {
                const field = btn.dataset.widgetPcToggle;
                c[field] = !c[field];
                btn.classList.toggle('is-active', c[field]);
                btn.textContent = c[field] ? 'فعال' : 'غیرفعال';
                widgetsMarkDirty(w.id);
            });
        });
        node.querySelectorAll('[data-widget-pc-layout]').forEach(btn => {
            btn.addEventListener('click', () => {
                c.layout = btn.dataset.widgetPcLayout;
                node.querySelectorAll('[data-widget-pc-layout]').forEach(sib => {
                    sib.classList.toggle('is-active', sib.dataset.widgetPcLayout === c.layout);
                });
                widgetsMarkDirty(w.id);
            });
        });
        const iconBtn = node.querySelector('[data-widget-pc-icon-pick]');
        if (iconBtn) {
            iconBtn.addEventListener('click', () => {
                openIconPicker(cls => {
                    c.icon = cls;
                    iconBtn.querySelector('i').className = cls;
                    widgetsMarkDirty(w.id);
                });
            });
        }
    }

    /* ───────────── ابزارک «گالری» (Capture143) ─────────────
       نوع واقعی جدید (gallery) — دو زیرنوع مستقل: «گالری تصویر» (آرایه‌ی
       ساده‌ی URL، چندانتخابیِ واقعی از `openMediaPicker({multiple:true})`)
       و «گالری قابل لینک» (ریپیتر آیتم‌های عنوان/تصویر‌تکی/لینک).

       ⚠️ تفسیر گزارش‌شده (نه حدس کورکورانه): توضیح متن کاربر برای فیلد
       «تصویر» هر آیتمِ «گالری قابل لینک» عیناً همون جمله‌ی «سه عکس در هر
       ردیف» بخش «گالری تصویر» رو تکرار کرده بود — ولی چون خودِ فیلد
       «تصویر» (نه «تصاویر») مفرده و مفهوم «گالری قابل لینک» یعنی هر
       تصویر لینک مستقل خودش رو داره، این به‌عنوان «هر آیتم دقیقاً یک
       تصویر» تفسیر شد (نه چندتصویری per-item) — تکرار جمله احتمالاً از
       توضیح مشترک مکانیزم پیکر رسانه اومده، نه یک قصد واقعی چندتصویری. */
    function widgetsRenderGalleryFields(w) {
        const c = w.content;
        const s = w.settings;
        const toggle = (field, label, defaultValue) => {
            const active = s[field] === undefined ? !!defaultValue : !!s[field];
            return '<div class="pbc-widget-toggle-row">'
                + '<label style="margin:0;font-size:11px;color:#dfe4ea">' + label + '</label>'
                + '<button type="button" class="pbc-toggle-pill pbc-toggle-pill-sm' + (active ? ' is-active' : '') + '" data-widget-toggle="' + field + '">' + (active ? 'فعال' : 'غیرفعال') + '</button>'
                + '</div>';
        };
        const galToggle = (field, label) => (
            '<div class="pbc-widget-toggle-row">'
            + '<label style="margin:0;font-size:11px;color:#dfe4ea">' + label + '</label>'
            + '<button type="button" class="pbc-toggle-pill pbc-toggle-pill-sm' + (c[field] ? ' is-active' : '') + '" data-widget-gal-toggle="' + field + '">' + (c[field] ? 'فعال' : 'غیرفعال') + '</button>'
            + '</div>'
        );
        const select = (key, label, options, defaultValue) => (
            '<div class="pbc-field" style="padding:10px 0">'
            + '<label style="display:block;margin:0 0 6px;font-size:11px;color:#dfe4ea">' + label + '</label>'
            + '<select class="pbc-select" data-widget-gal-field="' + key + '" style="width:100%">'
            + options.map(([v, l]) => '<option value="' + v + '"' + ((c[key] || defaultValue) === v ? ' selected' : '') + '>' + menusEscapeHtml(l) + '</option>').join('')
            + '</select></div>'
        );
        const numSlider = (key, label, max) => (
            '<div class="pbc-widget-toggle-row">'
            + '<label style="margin:0;font-size:11px;color:#dfe4ea">' + label + '</label>'
            + '<div style="display:flex;align-items:center;gap:6px;flex:1;margin-right:8px;max-width:200px">'
            + '<input type="range" class="pbc-slider" min="0" max="' + max + '" value="' + (parseInt(c[key], 10) || 0) + '" style="flex:1" data-widget-gal-range="' + key + '">'
            + '<input type="number" class="pbc-input" min="0" max="' + max + '" value="' + menusEscapeHtml(c[key] || '') + '" style="width:56px;flex:none" data-widget-gal-field="' + key + '">'
            + '</div></div>'
        );
        const gseBtn = (subKey, label) => (
            '<div class="pbc-widget-toggle-row">'
            + '<label style="margin:0;font-size:11px;color:#dfe4ea">' + label + '</label>'
            + '<button type="button" class="pbc-social-icon-preview pbc-social-icon-preview-sm" data-widget-sub-gse="' + subKey + '" title="طرح ' + label + '"><i class="fa-regular fa-square"></i></button>'
            + '</div>'
        );
        const layoutGrid = '<div class="pbc-field" style="padding:10px 0">'
            + '<label style="display:block;margin:0 0 8px;font-size:11px;color:#dfe4ea;text-align:center">طرح بندی</label>'
            + '<div class="pbc-layout-tile-grid pbc-layout-tile-grid-3col">'
            + GALLERY_LAYOUTS.map(([v, l]) => (
                '<button type="button" class="pbc-layout-tile' + ((c.layout || 'grid') === v ? ' is-active' : '') + '" data-widget-gal-layout="' + v + '" title="' + menusEscapeHtml(l) + '">'
                + GALLERY_LAYOUT_SVG[v]
                + '</button>'
            )).join('')
            + '</div></div>';
        return '<div class="pbc-widget-toggle-row">'
            + '<label style="margin:0;font-size:11px;color:#dfe4ea">عنوان:</label>'
            + '<input type="text" class="pbc-input" data-widget-field="title" value="' + menusEscapeHtml(w.title || '') + '" style="flex:1;margin-right:8px">'
            + '</div>'
            + select('type', 'نوع', [['image', 'گالری تصویر'], ['linkable', 'گالری قابل لینک']], 'image')
            + '<div data-widget-gal-type-body>' + widgetsGalleryTypeBodyHtml(c) + '</div>'
            + layoutGrid
            + select('hoverEffect', 'شناور', GALLERY_HOVER_OPTIONS, 'none')
            + numSlider('slidesToShow', 'تعداد اسلایدها برای نمایش', 10)
            + numSlider('imagesGap', 'فاصله بین تصاویر', 100)
            + '<div class="pbc-widget-toggle-row">'
            + '<label style="margin:0;font-size:11px;color:#dfe4ea">آیکون</label>'
            + '<div style="position:relative;display:inline-block">'
            + '<button type="button" class="pbc-btn-small" data-widget-gal-icon-pick><i class="' + (c.icon || 'fa-regular fa-star') + '" style="margin-left:6px"></i>انتخاب</button>'
            + (c.icon ? '<button type="button" data-widget-gal-icon-clear title="حذف آیکون" style="position:absolute;top:-6px;right:-6px;width:16px;height:16px;border-radius:50%;background:#e53935;border:none;color:#fff;font-size:9px;line-height:1;cursor:pointer">✕</button>' : '')
            + '</div></div>'
            + gseBtn('galleryImages', 'تصاویر')
            + gseBtn('galleryOverlay', 'روکش')
            + gseBtn('galleryIcon', 'آیکون')
            + galToggle('mobileTwoCol', '۲ ستونه شدن محصولات در موبایل؟')
            + toggle('hideTitle', 'عنوان پنهان شود؟', false)
            + toggle('removeContainer', 'کانتینر حذف شود؟', false)
            + toggle('centerMobile', 'وسط چین شدن در موبایل؟', true)
            + toggle('hideMobile', 'در موبایل مخفی شود؟', false);
    }
    function widgetsGalleryThumbGridHtml(urls) {
        if (!urls.length) return '';
        return '<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:6px;margin-top:8px">'
            + urls.map((url, idx) => (
                '<div style="position:relative;aspect-ratio:1;border-radius:6px;overflow:hidden;background:#141a22">'
                + '<img src="' + menusEscapeHtml(url) + '" style="width:100%;height:100%;object-fit:cover">'
                + '<button type="button" data-widget-gal-img-remove="' + idx + '" style="position:absolute;top:2px;left:2px;width:16px;height:16px;border-radius:50%;background:#e53935;border:none;color:#fff;font-size:9px;line-height:1;cursor:pointer">✕</button>'
                + '</div>'
            )).join('')
            + '</div>';
    }
    function widgetsGalleryTypeBodyHtml(c) {
        if ((c.type || 'image') === 'linkable') {
            return '<div class="pbc-field" style="padding:10px 0">'
                + '<label style="display:block;margin:0 0 6px;font-size:11px;color:#dfe4ea">گالری قابل لینک</label>'
                + '<button type="button" class="pbc-btn-small" data-widget-gal-add-item>تصاویر <i class="fa-solid fa-plus" style="margin-right:4px"></i></button>'
                + '<div data-widget-gal-items-list style="margin-top:10px">' + c.items.map((it, idx) => widgetsGalleryItemRow(it, idx)).join('') + '</div>'
                + '</div>';
        }
        return '<div class="pbc-field" style="padding:10px 0">'
            + '<label style="display:block;margin:0 0 6px;font-size:11px;color:#dfe4ea">گالری تصاویر</label>'
            + '<button type="button" class="pbc-btn-small" data-widget-gal-add-images>افزودن به گالری</button>'
            + '<div data-widget-gal-image-thumbs>' + widgetsGalleryThumbGridHtml(c.images) + '</div>'
            + '</div>';
    }
    function widgetsGalleryItemRow(item, idx) {
        return '<div class="pbc-font-card" data-widget-gal-item-idx="' + idx + '" style="margin:0 0 8px">'
            + '<div class="pbc-font-card-header"><span>آیتم ' + (idx + 1) + '</span>'
            + '<div class="pbc-font-card-header-icons">'
            + '<button type="button" data-widget-gal-item-remove="' + idx + '" title="حذف"><i class="fa-solid fa-xmark"></i></button>'
            + '</div></div>'
            + '<div class="pbc-font-card-body">'
            + '<div class="pbc-field-label" style="margin-bottom:10px"><span>عنوان</span>'
            + '<input type="text" class="pbc-color-hex" style="flex:1;max-width:160px" data-widget-gal-item-field="title" value="' + menusEscapeHtml(item.title || '') + '"></div>'
            + '<div class="pbc-field-label" style="margin-bottom:10px;align-items:flex-start"><span>تصویر</span>'
            + '<div style="display:flex;flex-direction:column;align-items:flex-end;gap:6px">'
            + '<button type="button" class="pbc-btn-small" data-widget-gal-item-image-pick="' + idx + '">افزودن تصویر</button>'
            + (item.image ? '<div style="width:60px;height:60px;border-radius:6px;overflow:hidden;background:#141a22"><img src="' + menusEscapeHtml(item.image) + '" style="width:100%;height:100%;object-fit:cover"></div>' : '')
            + '</div></div>'
            + '<div class="pbc-field-label"><span>لینک</span>'
            + '<input type="text" class="pbc-color-hex" style="flex:1;max-width:160px" dir="ltr" data-widget-gal-item-field="link" value="' + menusEscapeHtml(item.link || '') + '"></div>'
            + '</div></div>';
    }
    function widgetsWireGalleryEvents(w, node) {
        const c = w.content;
        const typeBodyEl = node.querySelector('[data-widget-gal-type-body]');

        // ───── بدنه‌ی وابسته به «نوع» (گالری تصویر / گالری قابل لینک) ─────
        // دقیقاً همون الگوی ریپیتر «لیست منوی دلخواه»: یک تابع محلی که
        // فقط همین یک container رو دوباره می‌سازه و رویدادهای داخلش رو
        // دوباره وایر می‌کنه — بدون دست‌زدن به بقیه‌ی فیلدهای ویجت.
        function renderTypeBody() {
            typeBodyEl.innerHTML = widgetsGalleryTypeBodyHtml(c);
            wireTypeBodyEvents();
        }
        function renderImageThumbs() {
            const thumbsEl = typeBodyEl.querySelector('[data-widget-gal-image-thumbs]');
            if (!thumbsEl) return;
            thumbsEl.innerHTML = widgetsGalleryThumbGridHtml(c.images);
            wireImageThumbEvents();
        }
        function wireImageThumbEvents() {
            typeBodyEl.querySelectorAll('[data-widget-gal-img-remove]').forEach(btn => {
                btn.addEventListener('click', () => {
                    c.images.splice(+btn.dataset.widgetGalImgRemove, 1);
                    widgetsMarkDirty(w.id);
                    renderImageThumbs();
                });
            });
        }
        function renderItemsList() {
            const listEl = typeBodyEl.querySelector('[data-widget-gal-items-list]');
            if (!listEl) return;
            listEl.innerHTML = c.items.map((it, idx) => widgetsGalleryItemRow(it, idx)).join('');
            wireItemsListEvents();
        }
        function wireItemsListEvents() {
            const listEl = typeBodyEl.querySelector('[data-widget-gal-items-list]');
            if (!listEl) return;
            listEl.querySelectorAll('[data-widget-gal-item-remove]').forEach(btn => {
                btn.addEventListener('click', () => {
                    c.items.splice(+btn.dataset.widgetGalItemRemove, 1);
                    widgetsMarkDirty(w.id);
                    renderItemsList();
                });
            });
            listEl.querySelectorAll('[data-widget-gal-item-field]').forEach(el => {
                el.addEventListener('input', () => {
                    const idx = +el.closest('[data-widget-gal-item-idx]').dataset.widgetGalItemIdx;
                    c.items[idx][el.dataset.widgetGalItemField] = el.value;
                    widgetsMarkDirty(w.id);
                });
            });
            listEl.querySelectorAll('[data-widget-gal-item-image-pick]').forEach(btn => {
                btn.addEventListener('click', () => {
                    const idx = +btn.dataset.widgetGalItemImagePick;
                    window.openMediaPicker({
                        folder: 'widgets',
                        multiple: false,
                        onSelect: (file) => {
                            c.items[idx].image = file.url;
                            widgetsMarkDirty(w.id);
                            renderItemsList();
                        },
                    });
                });
            });
        }
        function wireTypeBodyEvents() {
            const addImagesBtn = typeBodyEl.querySelector('[data-widget-gal-add-images]');
            if (addImagesBtn) {
                addImagesBtn.addEventListener('click', () => {
                    window.openMediaPicker({
                        folder: 'widgets',
                        multiple: true,
                        onSelect: (files) => {
                            const list = Array.isArray(files) ? files : [files];
                            list.forEach(f => c.images.push(f.url));
                            widgetsMarkDirty(w.id);
                            renderImageThumbs();
                        },
                    });
                });
            }
            wireImageThumbEvents();
            const addItemBtn = typeBodyEl.querySelector('[data-widget-gal-add-item]');
            if (addItemBtn) {
                addItemBtn.addEventListener('click', () => {
                    c.items.push({ title: '', image: '', link: '' });
                    widgetsMarkDirty(w.id);
                    renderItemsList();
                });
            }
            wireItemsListEvents();
        }
        wireTypeBodyEvents();

        node.querySelectorAll('[data-widget-gal-field]').forEach(el => {
            const evtName = el.tagName === 'SELECT' ? 'change' : 'input';
            el.addEventListener(evtName, () => {
                c[el.dataset.widgetGalField] = el.value;
                widgetsMarkDirty(w.id);
                if (el.dataset.widgetGalField === 'type') { renderTypeBody(); return; }
                const sib = node.querySelector('[data-widget-gal-range="' + el.dataset.widgetGalField + '"]');
                if (sib) sib.value = el.value || 0;
            });
        });
        node.querySelectorAll('[data-widget-gal-range]').forEach(el => {
            el.addEventListener('input', () => {
                const key = el.dataset.widgetGalRange;
                c[key] = el.value;
                const sib = node.querySelector('[data-widget-gal-field="' + key + '"]');
                if (sib) sib.value = el.value;
                widgetsMarkDirty(w.id);
            });
        });
        node.querySelectorAll('[data-widget-gal-toggle]').forEach(btn => {
            btn.addEventListener('click', () => {
                const field = btn.dataset.widgetGalToggle;
                c[field] = !c[field];
                btn.classList.toggle('is-active', c[field]);
                btn.textContent = c[field] ? 'فعال' : 'غیرفعال';
                widgetsMarkDirty(w.id);
            });
        });
        node.querySelectorAll('[data-widget-gal-layout]').forEach(btn => {
            btn.addEventListener('click', () => {
                c.layout = btn.dataset.widgetGalLayout;
                node.querySelectorAll('[data-widget-gal-layout]').forEach(sib => {
                    sib.classList.toggle('is-active', sib.dataset.widgetGalLayout === c.layout);
                });
                widgetsMarkDirty(w.id);
            });
        });
        // ───── آیکون: انتخاب/حذف با دستکاری مستقیم DOM (بدون رندر
        // مجدد کل بدنه) — فقط کلاسِ <i> و نمایش/عدم‌نمایش نشان قرمز
        // «حذف آیکون» عوض می‌شن.
        const iconBtn = node.querySelector('[data-widget-gal-icon-pick]');
        const iconWrap = iconBtn ? iconBtn.parentElement : null;
        function syncIconClearBadge() {
            if (!iconWrap) return;
            let clearBtn = iconWrap.querySelector('[data-widget-gal-icon-clear]');
            if (c.icon && !clearBtn) {
                clearBtn = document.createElement('button');
                clearBtn.type = 'button';
                clearBtn.setAttribute('data-widget-gal-icon-clear', '');
                clearBtn.title = 'حذف آیکون';
                clearBtn.style.cssText = 'position:absolute;top:-6px;right:-6px;width:16px;height:16px;border-radius:50%;background:#e53935;border:none;color:#fff;font-size:9px;line-height:1;cursor:pointer';
                clearBtn.textContent = '✕';
                clearBtn.addEventListener('click', () => {
                    c.icon = '';
                    if (iconBtn) iconBtn.querySelector('i').className = 'fa-regular fa-star';
                    widgetsMarkDirty(w.id);
                    syncIconClearBadge();
                });
                iconWrap.appendChild(clearBtn);
            } else if (!c.icon && clearBtn) {
                clearBtn.remove();
            }
        }
        if (iconBtn) {
            iconBtn.addEventListener('click', () => {
                openIconPicker(cls => {
                    c.icon = cls;
                    iconBtn.querySelector('i').className = cls;
                    widgetsMarkDirty(w.id);
                    syncIconClearBadge();
                });
            });
        }
        const existingIconClearBtn = node.querySelector('[data-widget-gal-icon-clear]');
        if (existingIconClearBtn) {
            existingIconClearBtn.addEventListener('click', () => {
                c.icon = '';
                if (iconBtn) iconBtn.querySelector('i').className = 'fa-regular fa-star';
                widgetsMarkDirty(w.id);
                syncIconClearBadge();
            });
        }
    }

    function widgetsWireLoginRegisterEvents(w, node) {
        const c = w.content;
        node.querySelectorAll('[data-widget-lr-field]').forEach(el => {
            el.addEventListener('input', () => {
                c[el.dataset.widgetLrField] = el.value;
                widgetsMarkDirty(w.id);
            });
        });
        node.querySelectorAll('[data-widget-lr-toggle]').forEach(btn => {
            btn.addEventListener('click', () => {
                const field = btn.dataset.widgetLrToggle;
                c[field] = !(c[field] === undefined ? btn.classList.contains('is-active') : c[field]);
                btn.classList.toggle('is-active', c[field]);
                btn.textContent = c[field] ? 'فعال' : 'غیرفعال';
                widgetsMarkDirty(w.id);
            });
        });
    }

    /* ───────────── ابزارک «شبکه‌های اجتماعی» (Capture131/132) ─────────────
       نوع واقعی از قبل موجود (social)، فقط شکل content کامل‌تر شد. */
    function widgetsSocialBuildBodyHtml(c) {
        const icons = (c.icons || []).filter(it => (it.link || '').trim() !== '');
        if (!icons.length) return '';
        let html = '<ul class="pbc-social-list">';
        icons.forEach(item => {
            html += '<li class="pbc-social-item">'
                + '<a href="' + menusEscapeHtml(item.link) + '"' + (item.linkNewTab ? ' target="_blank" rel="noopener"' : '') + ' class="pbc-social-link">'
                + (item.icon ? '<i class="pbc-social-icon ' + item.icon + '"></i>' : '')
                + (c.inlineTitle && item.title ? '<span class="pbc-social-icon-title">' + menusEscapeHtml(item.title) + '</span>' : '')
                + '</a></li>';
        });
        html += '</ul>';
        return html;
    }
    function widgetsSocialIconItem(item, idx) {
        if (!item.open) {
            const title = (item.title || '').trim() || '(بدون عنوان)';
            return '<div class="pbc-social-row" data-widget-social-icon-idx="' + idx + '">'
                + '<button type="button" data-widget-social-icon-remove="' + idx + '" title="حذف"><i class="fa-solid fa-xmark"></i></button>'
                + '<button type="button" data-widget-social-icon-duplicate="' + idx + '" title="کپی"><i class="fa-regular fa-copy"></i></button>'
                + '<span class="pbc-social-row-title" data-widget-social-icon-expand="' + idx + '" title="' + menusEscapeHtml(title) + '">' + menusEscapeHtml(title) + '</span>'
                + '<button type="button" data-widget-social-icon-expand="' + idx + '" title="باز کردن"><i class="fa-solid fa-chevron-left"></i></button>'
                + '<button type="button" class="pbc-social-drag-handle" title="جابه‌جایی"><i class="fa-solid fa-bars"></i></button>'
                + '</div>';
        }
        return '<div class="pbc-font-card" data-widget-social-icon-idx="' + idx + '" style="margin:0 0 8px">'
            + '<div class="pbc-font-card-header"><span>در حال ویرایش</span>'
            + '<div class="pbc-font-card-header-icons">'
            + '<button type="button" data-widget-social-icon-remove="' + idx + '" title="حذف"><i class="fa-solid fa-xmark"></i></button>'
            + '<button type="button" data-widget-social-icon-duplicate="' + idx + '" title="کپی"><i class="fa-regular fa-copy"></i></button>'
            + '<button type="button" data-widget-social-icon-collapse="' + idx + '" title="جمع‌کردن"><i class="fa-solid fa-chevron-up"></i></button>'
            + '<button type="button" class="pbc-social-drag-handle" title="جابه‌جایی"><i class="fa-solid fa-bars"></i></button>'
            + '</div></div>'
            + '<div class="pbc-font-card-body">'
            + '<div class="pbc-field-label" style="margin-bottom:10px"><span>عنوان</span>'
            + '<input type="text" class="pbc-color-hex" style="flex:1;max-width:160px" data-widget-social-icon-field="title" value="' + menusEscapeHtml(item.title || '') + '"></div>'
            + '<div class="pbc-field-label" style="margin-bottom:10px"><span>آیکون</span>'
            + '<div style="display:flex;align-items:center;gap:8px">'
            + '<button type="button" class="pbc-social-icon-preview" data-widget-social-icon-pick="' + idx + '"><i class="' + (item.icon || 'fa-solid fa-star') + '"></i></button>'
            + '<button type="button" class="pbc-btn-small" data-widget-social-icon-pick="' + idx + '">انتخاب</button>'
            + '</div></div>'
            + '<div class="pbc-field-label" style="margin-bottom:10px"><span>لینک</span>'
            + '<input type="text" class="pbc-color-hex" style="flex:1;max-width:160px" dir="ltr" data-widget-social-icon-field="link" value="' + menusEscapeHtml(item.link || '') + '"></div>'
            + '<div class="pbc-field-label"><span>باز شدن در پنجره جدید؟</span>'
            + '<button type="button" class="pbc-toggle-pill pbc-toggle-pill-sm' + (item.linkNewTab ? ' is-active' : '') + '" data-widget-social-icon-newtab="' + idx + '">' + (item.linkNewTab ? 'فعال' : 'غیرفعال') + '</button></div>'
            + '</div></div>';
    }
    function widgetsRenderSocialFields(w) {
        const c = w.content;
        const s = w.settings;
        const toggle = (field, label) => (
            '<div class="pbc-widget-toggle-row">'
            + '<label style="margin:0;font-size:11px;color:#dfe4ea">' + label + '</label>'
            + '<button type="button" class="pbc-toggle-pill pbc-toggle-pill-sm' + (s[field] ? ' is-active' : '') + '" data-widget-toggle="' + field + '">' + (s[field] ? 'فعال' : 'غیرفعال') + '</button>'
            + '</div>'
        );
        const socialToggle = (field, label) => (
            '<div class="pbc-widget-toggle-row">'
            + '<label style="margin:0;font-size:11px;color:#dfe4ea">' + label + '</label>'
            + '<button type="button" class="pbc-toggle-pill pbc-toggle-pill-sm' + (c[field] ? ' is-active' : '') + '" data-widget-social-toggle="' + field + '">' + (c[field] ? 'فعال' : 'غیرفعال') + '</button>'
            + '</div>'
        );
        const gseBtn = (subKey, label) => (
            '<div class="pbc-widget-toggle-row">'
            + '<label style="margin:0;font-size:11px;color:#dfe4ea">' + label + '</label>'
            + '<button type="button" class="pbc-social-icon-preview pbc-social-icon-preview-sm" data-widget-sub-gse="' + subKey + '" title="طرح ' + label + '"><i class="fa-regular fa-square"></i></button>'
            + '</div>'
        );
        return '<div class="pbc-widget-toggle-row">'
            + '<label style="margin:0;font-size:11px;color:#dfe4ea">عنوان:</label>'
            + '<input type="text" class="pbc-input" data-widget-field="title" value="' + menusEscapeHtml(w.title || '') + '" style="flex:1;margin-right:8px">'
            + '</div>'
            + '<div data-widget-social-icons-list style="margin-top:8px">' + c.icons.map((it, idx) => widgetsSocialIconItem(it, idx)).join('') + '</div>'
            + '<div class="pbc-field" style="padding:8px 0;text-align:center">'
            + '<button type="button" class="pbc-btn-small" data-widget-social-icon-add>+ آیکون‌ها</button>'
            + '</div>'
            + widgetsAboutDropdown('location', 'مکان', ABOUT_LOCATION_OPTIONS, c.location || 'right')
            + widgetsAboutDropdown('hintTextPosition', 'متن راهنما', ABOUT_HINT_POSITIONS, c.hintTextPosition || 'default')
            + widgetsAboutDropdown('hoverEffect', 'شناور', ABOUT_HOVER_EFFECTS, c.hoverEffect || 'default')
            + socialToggle('inlineTitle', 'عنوان درون خط')
            + widgetsAboutDropdown('colorMode', 'حالت رنگ', ABOUT_COLOR_MODES, c.colorMode || 'primary')
            + gseBtn('innerContainer', 'کانتینر')
            + gseBtn('icons', 'آیکون‌ها')
            + gseBtn('innerIcons', 'آیکون‌های داخلی')
            + gseBtn('inlineTitle', 'عنوان درون خط')
            + toggle('hideTitle', 'عنوان پنهان شود؟')
            + toggle('removeContainer', 'کانتینر حذف شود؟')
            + toggle('centerMobile', 'وسط چین شدن در موبایل؟')
            + toggle('hideMobile', 'در موبایل مخفی شود؟');
    }
    let widgetsSocialIconSortable = null;
    function widgetsWireSocialEvents(w, node) {
        const c = w.content;
        const sendBody = () => sendPreview('widget_social_body', { id: w.id, html: widgetsSocialBuildBodyHtml(c) });

        node.querySelectorAll('[data-widget-social-toggle]').forEach(btn => {
            btn.addEventListener('click', () => {
                const field = btn.dataset.widgetSocialToggle;
                c[field] = !c[field];
                btn.classList.toggle('is-active', c[field]);
                btn.textContent = c[field] ? 'فعال' : 'غیرفعال';
                sendBody();
                widgetsMarkDirty(w.id);
            });
        });
        node.querySelectorAll('select[data-widget-about-field]').forEach(el => {
            el.addEventListener('change', () => {
                c[el.dataset.widgetAboutField] = el.value;
                widgetsMarkDirty(w.id);
            });
        });

        // ───── ریپیتر آیکون‌ها ─────
        const iconsListEl = node.querySelector('[data-widget-social-icons-list]');
        function renderIconsList() {
            iconsListEl.innerHTML = c.icons.map((it, idx) => widgetsSocialIconItem(it, idx)).join('');
            if (widgetsSocialIconSortable) widgetsSocialIconSortable.destroy();
            widgetsSocialIconSortable = Sortable.create(iconsListEl, {
                handle: '.pbc-social-drag-handle',
                animation: 150,
                onEnd: (evt) => {
                    if (evt.oldIndex === evt.newIndex) return;
                    const moved = c.icons.splice(evt.oldIndex, 1)[0];
                    c.icons.splice(evt.newIndex, 0, moved);
                    widgetsMarkDirty(w.id);
                    sendBody();
                    renderIconsList();
                },
            });
            wireIconsListEvents();
        }
        function wireIconsListEvents() {
            iconsListEl.querySelectorAll('[data-widget-social-icon-expand]').forEach(el => {
                el.addEventListener('click', () => { c.icons[+el.dataset.widgetSocialIconExpand].open = true; renderIconsList(); });
            });
            iconsListEl.querySelectorAll('[data-widget-social-icon-collapse]').forEach(el => {
                el.addEventListener('click', () => { c.icons[+el.dataset.widgetSocialIconCollapse].open = false; renderIconsList(); });
            });
            iconsListEl.querySelectorAll('[data-widget-social-icon-remove]').forEach(el => {
                el.addEventListener('click', () => {
                    c.icons.splice(+el.dataset.widgetSocialIconRemove, 1);
                    widgetsMarkDirty(w.id);
                    sendBody();
                    renderIconsList();
                });
            });
            iconsListEl.querySelectorAll('[data-widget-social-icon-duplicate]').forEach(el => {
                el.addEventListener('click', () => {
                    const idx = +el.dataset.widgetSocialIconDuplicate;
                    c.icons.splice(idx + 1, 0, { ...c.icons[idx], open: false });
                    widgetsMarkDirty(w.id);
                    sendBody();
                    renderIconsList();
                });
            });
            iconsListEl.querySelectorAll('[data-widget-social-icon-field]').forEach(el => {
                el.addEventListener('input', () => {
                    const idx = +el.closest('[data-widget-social-icon-idx]').dataset.widgetSocialIconIdx;
                    c.icons[idx][el.dataset.widgetSocialIconField] = el.value;
                    sendBody();
                    widgetsMarkDirty(w.id);
                });
            });
            iconsListEl.querySelectorAll('[data-widget-social-icon-newtab]').forEach(btn => {
                btn.addEventListener('click', () => {
                    const idx = +btn.dataset.widgetSocialIconNewtab;
                    c.icons[idx].linkNewTab = !c.icons[idx].linkNewTab;
                    btn.classList.toggle('is-active', c.icons[idx].linkNewTab);
                    btn.textContent = c.icons[idx].linkNewTab ? 'فعال' : 'غیرفعال';
                    sendBody();
                    widgetsMarkDirty(w.id);
                });
            });
            iconsListEl.querySelectorAll('[data-widget-social-icon-pick]').forEach(el => {
                el.addEventListener('click', () => {
                    const idx = +el.dataset.widgetSocialIconPick;
                    openIconPicker(cls => {
                        c.icons[idx].icon = cls;
                        widgetsMarkDirty(w.id);
                        sendBody();
                        renderIconsList();
                    });
                });
            });
        }
        renderIconsList();
        node.querySelector('[data-widget-social-icon-add]').addEventListener('click', () => {
            c.icons.push({ title: '', icon: 'fa-solid fa-star', link: '', linkNewTab: false, open: true });
            widgetsMarkDirty(w.id);
            sendBody();
            renderIconsList();
        });
    }

    // مستقیم توی گروه GSE استفاده می‌شه (فراخوانی از gseSet) — دکمه‌ی
    // «اجرا» رو بدون رندر کامل مجدد (که مکالمه‌ی تایپ داخل ویرایشگر
    // متن رو قطع می‌کرد) نمایان می‌کنه.
    function widgetsMarkDirty(id) {
        const w = widgetsFindWidget(id);
        if (!w) return;
        w.dirty = true;
        const runBtn = document.querySelector('[data-widget-editor-id="' + id + '"] [data-widget-run]');
        if (runBtn) runBtn.style.display = '';
    }

    // باز کردن پاپ‌آپ GSE روی یک بخش خاص (subKey) از یک نمونه‌ی ویجت —
    // اگه دیتای این subKey قبلاً بارگذاری نشده باشه از روی مقدار
    // ذخیره‌شده‌ی واقعی (getStore) مقداردهی اولیه می‌شه؛ بعدش رفرنس زنده
    // با setStore جایگزین محل ذخیره‌ی واقعی (settings.containerStyle یا
    // settings.stylesByTarget[subKey]) می‌شه، پس هر ادیت همون لحظه هم
    // روی دیتای واقعی ویجت هم روی پیش‌نمایش زنده اثر می‌کنه.
    function widgetsOpenInstanceGse(w, subKey, getStore, setStore) {
        const key = w.id + ':' + subKey;
        if (!gseWidgetInstances[key]) {
            gseWidgetInstances[key] = gseDeepMerge(gseDefaultData(), gseNormalizeStyleData(getStore() || {}));
        }
        setStore(gseWidgetInstances[key]);
        gseOpen(widgetsGseTargetKey(w.id, subKey));
    }

    async function widgetsSave(id) {
        const w = widgetsFindWidget(id);
        if (!w) return;
        // برای type=about، content سمت کلاینت یک آبجکته (بعد از parse-
        // on-open) — دقیقاً مثل social، باید موقع ارسال دوباره به رشته‌ی
        // JSON تبدیل بشه؛ column واقعی content همیشه فقط string می‌پذیره.
        const contentPayload = (w.type === 'about' || w.type === 'ads' || w.type === 'hours' || w.type === 'social' || w.type === 'fancy-list' || w.type === 'custom-menu-list' || w.type === 'posts-list' || w.type === 'page-content' || w.type === 'custom-menu' || w.type === 'portfolio' || w.type === 'login-register' || w.type === 'post-carousel' || w.type === 'gallery' || w.type === 'rss' || w.type === 'recent_comments' || w.type === 'tag_cloud' || w.type === 'archives' || w.type === 'pages' || w.type === 'image' || w.type === 'categories' || w.type === 'product_categories' || w.type === 'cart' || w.type === 'audio' || w.type === 'video' || w.type === 'nav-menu' || w.type === 'product-list' || w.type === 'recently-viewed' || w.type === 'product-attribute-filter' || w.type === 'product-top-rated' || w.type === 'product-recent-reviews' || w.type === 'recent_posts' || w.type === 'artmentor-library') ? JSON.stringify(w.content || {}) : w.content;
        const { ok, data } = await menusApiFetch(window.pbcWidgetsUpdateUrlTemplate.replace('__ID__', id), {
            method: 'PUT',
            body: JSON.stringify({ title: w.title, type: w.type, content: contentPayload, settings: w.settings, is_active: w.is_active }),
        });
        if (!ok) { alert('ذخیره‌ی ابزارک با خطا مواجه شد.' + (menusApiErrorMessage(data, '') ? '\n' + menusApiErrorMessage(data, '') : '')); return false; }
        w.dirty = false;
        return true;
    }

    function widgetsWireEditorEvents(w) {
        const node = document.querySelector('[data-widget-editor-id="' + w.id + '"]');
        if (!node) return;

        node.querySelector('[data-widget-collapse]').addEventListener('click', () => {
            w.open = false;
            widgetsRenderZoneWidgets();
        });

        const titleInput = node.querySelector('[data-widget-field="title"]');
        if (titleInput) {
            titleInput.addEventListener('input', () => {
                w.title = titleInput.value;
                // هدر آکاردئون عمداً دست‌نخورده می‌مونه (همیشه فقط نام
                // نوع ابزارک) — طبق درخواست صریح کاربر، دیگه از عنوان
                // دلخواه تبعیت نمی‌کنه.
                sendPreview('widget_title', { id: w.id, text: w.title });
                widgetsMarkDirty(w.id);
            });
        }

        // طبق قانون ۴.۱۰ RULES.md — سیم‌کشی نوع «HTML» (هم «بدون جعبه» هم
        // «HTML سفارشی»ی CodeMirror) به widgets/html.js منتقل شده.
        if (w.type === 'html' && w.settings.editorVariant === 'plain') widgetsWirePlainHtmlEvents(w, node, { sendPreview, widgetsMarkDirty });
        if (w.type === 'html' && w.settings.editorVariant !== 'plain') widgetsWireHtmlEvents(w, node, { sendPreview, widgetsMarkDirty });

        if (w.type === 'about') widgetsWireAboutEvents(w, node);
        if (w.type === 'ads') widgetsWireAdsEvents(w, node);
        if (w.type === 'hours') widgetsWireHoursEvents(w, node);
        if (w.type === 'social') widgetsWireSocialEvents(w, node);
        if (w.type === 'fancy-list') widgetsWireFancyListEvents(w, node);
        if (w.type === 'custom-menu-list') widgetsWireCustomMenuListEvents(w, node);
        if (w.type === 'posts-list') widgetsWirePostsListEvents(w, node);
        if (w.type === 'page-content') widgetsWirePageContentEvents(w, node);
        if (w.type === 'custom-menu') widgetsWireCustomMenuEvents(w, node);
        if (w.type === 'portfolio') widgetsWirePortfolioEvents(w, node);
        if (w.type === 'login-register') widgetsWireLoginRegisterEvents(w, node);
        if (w.type === 'post-carousel') widgetsWirePostCarouselEvents(w, node);
        if (w.type === 'gallery') widgetsWireGalleryEvents(w, node);
        if (w.type === 'rss') widgetsWireRssEvents(w, node, { widgetsMarkDirty });
        if (w.type === 'recent_comments') widgetsWireRecentCommentsEvents(w, node, { widgetsMarkDirty });
        if (w.type === 'tag_cloud') widgetsWireTagCloudEvents(w, node, { widgetsMarkDirty });
        if (w.type === 'archives') widgetsWireArchivesEvents(w, node, { widgetsMarkDirty });
        if (w.type === 'categories') widgetsWireCategoriesEvents(w, node, { widgetsMarkDirty });
        if (w.type === 'product_categories') widgetsWireProductCategoriesEvents(w, node, { widgetsMarkDirty });
        if (w.type === 'cart') widgetsWireCartEvents(w, node, { widgetsMarkDirty });
        if (w.type === 'audio') widgetsWireAudioEvents(w, node, { widgetsMarkDirty });
        if (w.type === 'video') widgetsWireVideoEvents(w, node, { widgetsMarkDirty });
        if (w.type === 'nav-menu') widgetsWireNavMenuEvents(w, node, { widgetsMarkDirty });
        if (w.type === 'product-list') widgetsWireProductListEvents(w, node, { widgetsMarkDirty });
        if (w.type === 'recently-viewed') widgetsWireRecentlyViewedEvents(w, node, { widgetsMarkDirty });
        if (w.type === 'product-attribute-filter') widgetsWireProductAttributeFilterEvents(w, node, { widgetsMarkDirty });
        if (w.type === 'product-top-rated') widgetsWireProductTopRatedEvents(w, node, { widgetsMarkDirty });
        if (w.type === 'product-recent-reviews') widgetsWireProductRecentReviewsEvents(w, node, { widgetsMarkDirty });
        if (w.type === 'recent_posts') widgetsWireRecentPostsEvents(w, node, { widgetsMarkDirty });
        if (w.type === 'artmentor-library') widgetsWireArtmentorLibraryEvents(w, node, { widgetsMarkDirty });
        if (w.type === 'pages') widgetsWirePagesEvents(w, node, { widgetsMarkDirty });
        if (w.type === 'image') widgetsWireImageEvents(w, node, { widgetsMarkDirty });

        node.querySelectorAll('[data-widget-toggle]').forEach(btn => {
            btn.addEventListener('click', () => {
                const field = btn.dataset.widgetToggle;
                w.settings[field] = !w.settings[field];
                btn.classList.toggle('is-active', w.settings[field]);
                btn.textContent = w.settings[field] ? 'فعال' : 'غیرفعال';
                const previewField = { hideTitle: 'widget_hide_title', removeContainer: 'widget_remove_container', centerMobile: 'widget_center_mobile', hideMobile: 'widget_hide_mobile' }[field];
                if (previewField) {
                    sendPreview(previewField, field === 'hideTitle' ? { id: w.id, hidden: w.settings[field] } : { id: w.id, value: w.settings[field] });
                }
                widgetsMarkDirty(w.id);
            });
        });

        const containerBtn = node.querySelector('[data-widget-container-btn]');
        if (containerBtn) {
            containerBtn.addEventListener('click', () => {
                widgetsOpenInstanceGse(w, 'container', () => w.settings.containerStyle, (v) => { w.settings.containerStyle = v; });
            });
        }
        // دکمه‌های استایلِ فیلدهای مخصوص هر نوع (مثلاً لوگو/محتوا/دکمه/
        // آیکون‌ها در «درباره ما») — همه از همون مکانیزم عمومی چندهدفه
        // استفاده می‌کنن، دیتاشون توی w.settings.stylesByTarget[subKey].
        node.querySelectorAll('[data-widget-sub-gse]').forEach(btn => {
            btn.addEventListener('click', () => {
                const subKey = btn.dataset.widgetSubGse;
                w.settings.stylesByTarget = w.settings.stylesByTarget || {};
                widgetsOpenInstanceGse(
                    w, subKey,
                    () => w.settings.stylesByTarget[subKey],
                    (v) => { w.settings.stylesByTarget[subKey] = v; }
                );
            });
        });

        node.querySelector('[data-widget-delete]').addEventListener('click', async () => {
            if (!confirm('این ابزارک کاملاً حذف بشه؟ این کار غیرقابل‌بازگشته.')) return;
            const { ok, data } = await menusApiFetch(window.pbcWidgetsDestroyUrlTemplate.replace('__ID__', w.id), { method: 'DELETE' });
            if (!ok) { alert('حذف با خطا مواجه شد.' + (menusApiErrorMessage(data, '') ? '\n' + menusApiErrorMessage(data, '') : '')); return; }
            const zone = widgetsCurrentZone();
            zone.widgets = zone.widgets.filter(item => item.id !== w.id);
            widgetsRenderZoneWidgets();
            widgetsRenderZoneList();
        });

        node.querySelector('[data-widget-finish]').addEventListener('click', async () => {
            if (w.dirty) {
                const ok = await widgetsSave(w.id);
                if (!ok) return;
            }
            w.open = false;
            widgetsRenderZoneWidgets();
        });

        const runBtn = node.querySelector('[data-widget-run]');
        if (runBtn) {
            runBtn.addEventListener('click', async () => {
                const ok = await widgetsSave(w.id);
                if (ok) runBtn.style.display = 'none';
            });
        }
    }

    /* ───────────── پاپ‌آپ «افزودن ابزارک» ───────────── */
    function widgetsOpenPicker() {
        document.getElementById('pbcWidgetPickerSearch').value = '';
        widgetsRenderPickerList('');
        document.getElementById('pbcWidgetPickerOverlay').classList.add('is-open');
    }
    document.getElementById('pbcWidgetsAddBtn').addEventListener('click', widgetsOpenPicker);
    document.getElementById('pbcWidgetPickerClose').addEventListener('click', () => {
        document.getElementById('pbcWidgetPickerOverlay').classList.remove('is-open');
    });
    document.getElementById('pbcWidgetPickerSearch').addEventListener('input', function () {
        widgetsRenderPickerList(this.value);
    });
    function widgetsRenderPickerList(query) {
        const q = (query || '').trim();
        const list = document.getElementById('pbcWidgetPickerList');
        const items = WIDGET_CATALOG.filter(w => q === '' || w.label.includes(q));
        document.getElementById('pbcWidgetPickerEmpty').style.display = items.length === 0 ? '' : 'none';
        list.innerHTML = items.map((w, idx) => (
            '<div class="pbc-menu-row" style="cursor:default" data-widget-catalog-idx="' + WIDGET_CATALOG.indexOf(w) + '">'
            + '<span>' + menusEscapeHtml(w.label) + '</span>'
            + '<button type="button" class="pbc-btn-small" data-widget-add="' + WIDGET_CATALOG.indexOf(w) + '" style="padding:2px 10px">+</button>'
            + '</div>'
        )).join('');
        list.querySelectorAll('[data-widget-add]').forEach(btn => {
            btn.addEventListener('click', () => widgetsAddFromCatalog(+btn.dataset.widgetAdd));
        });
    }
    async function widgetsAddFromCatalog(idx) {
        const entry = WIDGET_CATALOG[idx];
        if (!entry.type) {
            alert('«' + entry.label + '» هنوز پیاده‌سازی نشده — این بخش از امور ناتمام باقی‌مونده.');
            return;
        }
        const settings = entry.variant ? { editorVariant: entry.variant } : {};
        const { ok, data } = await menusApiFetch(window.pbcWidgetsStoreUrl, {
            method: 'POST',
            body: JSON.stringify({ title: entry.label, type: entry.type, settings, is_active: true }),
        });
        if (!ok) { alert('ساخت ابزارک با خطا مواجه شد.' + (menusApiErrorMessage(data, '') ? '\n' + menusApiErrorMessage(data, '') : '')); return; }
        await menusApiFetch(window.pbcWidgetsAssignUrlTemplate.replace('__ZONE__', widgetsPanel.currentZoneName), {
            method: 'POST',
            body: JSON.stringify({ widget_id: data.widget.id }),
        });
        document.getElementById('pbcWidgetPickerOverlay').classList.remove('is-open');
        await widgetsLoadZones();
        widgetsRenderZoneWidgets();
    }
}
