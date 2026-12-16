// ── «پیش‌تنظیم‌های» بخش «محصول» پنل المان‌ها — قالب تک‌محصول، ۲۰۲۶-۱۲-۰۸ ─────────────
// قاعده‌ی کاربر: ویجت تکراری نساز (PR 199 تکراری‌ها را ادغام کرد). «عنوان محصول»، «توضیح کوتاه»،
// «توضیحات محصول» و «محصولات مرتبط» ویجت تازه نیستند: همان «عنوان»/«محتوای نوشته»/«محصولات» با چند مقدار
// پیش‌فرض متفاوت‌اند. data-widget-type پنل «پایه:پیش‌تنظیم» است (مثلاً heading:product-title) و
// defaultWidget() پایه را می‌سازد و این مقادیر را رویش می‌گذارد ⇒ ویجت ذخیره‌شده همان نوع پایه است.

/** @type {Record<string, {label: string, content: object}>} */
export const PRESETS = {
    'heading:product-title': {
        label: 'عنوان محصول',
        content: { text: 'عنوان محصول', tag: 'h1', dynamicSource: 'title', fontSize: { value: 28, unit: 'px' }, fontWeight: 700 },
    },
    'post-content:product-short': {
        label: 'توضیح کوتاه محصول',
        content: { placeholderNote: false, productField: 'short' },
    },
    'post-content:product-description': {
        label: 'توضیحات محصول',
        content: { placeholderNote: false, productField: 'description' },
    },
    'products:related': {
        label: 'محصولات مرتبط',
        content: { querySource: 'related', columns: 4, rows: 1 },
    },
};

/**
 * «پایه:پیش‌تنظیم» ⇒ [نوع پایه، پیش‌تنظیم یا null]
 * @param {string} type
 * @returns {[string, ({label: string, content: object}|null)]}
 */
export function splitPreset(type) {
    const s = String(type ?? '');
    const i = s.indexOf(':');
    if (i < 0) return [s, null];
    return [s.slice(0, i), PRESETS[s] || null];
}
