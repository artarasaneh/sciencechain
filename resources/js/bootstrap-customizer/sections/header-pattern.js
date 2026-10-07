// «سربرگ ‹ سربرگ (الگوی دلخواه)» (بوت‌استرپ کاستومایزر) — کل JS این بخش در یک فایل:
// کلیدهای draft، listenerهای ۵ فیلد و ارسال پیش‌نمایش زنده‌ی دو دراپ‌داون الگو
// (با هر تغییر + دوباره بعد از هر لود آیفریم — resendHeaderPatternPreview).
// bootstrap-customizer.js فقط import و صدا می‌زنه. این بخش GSE_TARGETS نداره.
// فهرست همه‌ی فایل‌های این بخش: بالای
// resources/views/admin/themes/bootstrap-customizer/header-pattern.blade.php

/**
 * کلیدهای draft دو دراپ‌داون الگو — داخل literal اصلی draft با spread، دقیقاً
 * همون جای قبلی (قبل از کلیدهای «پاورقی ‹ الگوی دلخواه»).
 */
export function headerPatternDraft() {
    return {
        header_pattern_select: document.getElementById('pbcHeaderPatternSelect').value,
        header_pattern_tablet_mobile: document.getElementById('pbcHeaderPatternTabletMobile').value,
    };
}

/**
 * کلیدهای draft «سربرگ چسبان» — با spread دقیقاً همون جای قبلی (بعد از کلیدهای
 * پاورقی) تا ترتیب payload انتشار عوض نشه.
 */
export function headerPatternStickyDraft() {
    return {
        header_sticky_enabled: document.getElementById('pbcHeaderStickyEnabled').checked,
        header_sticky_smart: document.getElementById('pbcHeaderStickySmart').checked,
        header_sticky_custom_select: document.getElementById('pbcHeaderStickyCustomSelect').value,
    };
}

/**
 * سیم‌کشی رفتار پنل. ترتیب ثبت listenerها روی هر المان همون قبلیه (اول draft،
 * بعد پیش‌نمایش زنده‌ی الگو).
 * @param {{draft: Object, sendPreview: Function}} deps
 */
export function initHeaderPatternSection({ draft, sendPreview }) {
    /* «سربرگ چسبان» پیش‌فرض خاموشه؛ با روشن‌شدنش «چسبان هوشمند»/«چسبان
       دلخواه» با هم نمایان می‌شن (طبق عکس مرجع، بدون تودرتویی بیشتر). */
    document.getElementById('pbcHeaderPatternSelect').addEventListener('change', function () {
        draft.header_pattern_select = this.value;
    });
    document.getElementById('pbcHeaderPatternTabletMobile').addEventListener('change', function () {
        draft.header_pattern_tablet_mobile = this.value;
    });
    const headerStickyFields = document.getElementById('pbcHeaderStickyFields');
    document.getElementById('pbcHeaderStickyEnabled').addEventListener('change', function () {
        draft.header_sticky_enabled = this.checked;
        // «سربرگ (چسبان)» ‹ «ساخت سربرگ چسبان دلخواه» هم انتخاب برگه رو لازم داره (sections/header-sticky.js)
        headerStickyFields.style.display = (this.checked || draft.sticky_page_type === 'custom') ? '' : 'none';
        resendHeaderStickyPreview(draft, sendPreview);
    });
    document.getElementById('pbcHeaderStickySmart').addEventListener('change', function () {
        draft.header_sticky_smart = this.checked;
        resendHeaderStickyPreview(draft, sendPreview);
    });
    document.getElementById('pbcHeaderStickyCustomSelect').addEventListener('change', function () {
        draft.header_sticky_custom_select = this.value;
        resendHeaderStickyPreview(draft, sendPreview);
    });
    // پیش‌نمایش زنده‌ی «الگوی دلخواه» سربرگ (همون پیام قبلی؛ شاخه‌ی مشترک
    // header_pattern/footer_pattern در listener لایوت قالب)
    [['pbcHeaderPatternSelect', 'pbcHeaderPatternTabletMobile', 'header_pattern']].forEach(([a, b, f]) => {
        [a, b].forEach(id => document.getElementById(id).addEventListener('change', () => sendPreview(f, { desktop: document.getElementById(a).value, mobile: document.getElementById(b).value })));
    });
}

/**
 * 🐛 قانون ۴.۱: پیش‌نمایش زنده‌ی دو دراپ‌داون الگو قبلاً در بلوک iframe load
 * دوباره ارسال نمی‌شد، پس با ناوبری داخل آیفریم الگوی انتخاب‌شده (منتشرنشده) گم
 * می‌شد. از داخل بلوک iframe.addEventListener('load', ...) صدا زده می‌شه.
 */
export function resendHeaderPatternPreview(draft, sendPreview) {
    sendPreview('header_pattern', { desktop: draft.header_pattern_select, mobile: draft.header_pattern_tablet_mobile });
    resendHeaderStickyPreview(draft, sendPreview);
}

/**
 * پیش‌نمایش زنده‌ی «سربرگ چسبان دلخواه» (سه فیلد «سربرگ چسبان») — با هر تغییر و
 * بعد از هر لود آیفریم.
 */
function resendHeaderStickyPreview(draft, sendPreview) {
    sendPreview('header_sticky', { enabled: draft.header_sticky_enabled, smart: draft.header_sticky_smart, select: draft.header_sticky_custom_select });
}
