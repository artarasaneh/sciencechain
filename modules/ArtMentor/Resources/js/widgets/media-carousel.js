// ── ویجت «کاروسل رسانه» (media-carousel؛ Media Carousel المنتور) — گام ۶ نقشه‌ی راه، ویجت ۲ از ۱۱، ۲۰۲۶-۱۲-۰۹ ─────────
// قانون ۴.۷ RULES.md: دیتای پیش‌فرض و عملیات فهرست اسلایدها همین‌جاست. رندرر (سایت + کانواس نسخه‌ی ۲):
// views/widgets/media-carousel.blade.php — منطق: Support/MediaCarousel.php — پنل: partials/widget-settings/media-carousel.blade.php
// — runtime: public/js/artmentor/media-carousel.js. پیش‌فرض‌ها همان fallbackهای رندرر PHP و پنل المنتور کاربرند
// (پوسته «چرخشی»، ۵ «مورد» خالی، جلوه «اسلاید»، پیکان‌ها «نمایش»، صفحه‌گذاری «نقطه»، مدت انتقال ۵۰۰، پخش خودکار ۵۰۰۰،
// حلقه/توقف با موس/مکث در تعامل «بله»، پوشش «هیچکدام»، رزولوشن «کامل»، تناسب «کاور»، لیزی لود «خیر»، نسبت ۲۱:۹).
import { size, fillDefaults } from './_product.js';
import { esc } from './_util.js';

/** شناسه‌ی پایدار هر اسلاید (کلید x-for پنل). @returns {string} */
export function itemId() {
    return 'mc' + Math.random().toString(36).slice(2, 9);
}

/** یک «مورد» تازه. @returns {object} */
export function newSlide() {
    return { _id: itemId(), type: 'image', src: '', alt: '', caption: '', linkType: '', link: '', newTab: false, nofollow: false, video: '' };
}

/** @returns {{top: string, right: string, bottom: string, left: string, unit: string, linked: boolean}} */
function box(unit = 'px') {
    return { top: '', right: '', bottom: '', left: '', unit, linked: true };
}

/** @returns {object} */
export function defaultContent() {
    return {
        skin: 'carousel',          // carousel «چرخشی» | slideshow | coverflow «کاور جریان»
        mcName: '',                // «Slides Name» — نام دسترس‌پذیر کاروسل (خالی ⇒ «کاروسل رسانه»)
        slides: [1, 2, 3, 4, 5].map(newSlide),
        effect: 'slide',           // slide | fade | cube (در کاور جریان نیست)
        slidesPerView: '',         // '' = «پیشفرض» (۳/۲/۱) — ریسپانسیو
        slidesToScroll: '',        // '' = «پیشفرض» (۱) — ریسپانسیو
        height: size(''),          // خالی ⇒ ۲۳۰px (نمایش اسلاید ۴۵۰px) — ریسپانسیو
        width: size('', '%'),      // خالی ⇒ ۱۰۰٪ — ریسپانسیو
        // «تصاویر بند انگشتی‌ها» (نمایش اسلاید)
        thumbsPerView: '',         // '' = «پیشفرض» (۵/۴/۳) — ریسپانسیو
        thumbsRatio: '219',
        thumbsCentered: false,
        // «گزینه‌های اضافی»
        arrows: true,
        pagination: 'bullets',     // '' | bullets | fraction | progressbar
        speed: 500,
        autoplay: true,
        autoplaySpeed: 5000,
        loop: true,
        pauseOnHover: true,
        pauseOnInteraction: true,
        overlay: '',               // '' | text | icon
        overlayIcon: 'search-plus',
        overlayAnimation: 'fade',
        imageSize: 'full',         // small | medium | large | full «کامل» | custom «سفارشی»
        imageWidth: '',            // «سفارشی»: عرض هدف (px)
        imageFit: 'cover',         // cover | contain | auto
        lazyLoad: false,
        // تب استایل
        mcStyle: {
            spaceBetween: size(10), slideBg: '', slideBorderWidth: box(), slideRadius: size(''), slideBorderColor: '', slidePadding: box(),
            arrowsSize: size(20), arrowsColor: '',
            paginationPosition: 'outside', dotsSpace: size(''), dotsSize: size(''), dotsColor: '', dotsActive: '',
            playColor: '', playSize: size(''), playShadow: { enabled: false, color: 'rgba(0,0,0,0.3)', x: 0, y: 0, blur: 10 },
            lbColor: '', lbUi: '', lbUiHover: '', lbVideoWidth: size('', '%'),
        },
    };
}

/** @param {object} content */
export function backfillContent(content) {
    const d = defaultContent();
    if (!Array.isArray(content.slides)) content.slides = d.slides;
    delete d.slides;
    fillDefaults(content, d);
    content.slides.forEach((s) => {
        fillDefaults(s, newSlide());
        if (!s._id) s._id = itemId();
    });
}

/** کانواس قدیمی (?canvas=v1): پیش‌نمایش ساده؛ ظاهر و رفتار واقعی فقط در کانواس جدید و سایت. @param {object} widget */
export function renderHTML(widget) {
    const n = ((widget.content && widget.content.slides) || []).length;
    return `<div class="pb-product-empty" style="padding:16px;border:1px dashed #d0d5dd;border-radius:8px;color:#667085;font-size:13px;text-align:center">کاروسل رسانه: ${esc(String(n))} اسلاید — ظاهر واقعی در کانواس جدید و سایت.</div>`;
}
