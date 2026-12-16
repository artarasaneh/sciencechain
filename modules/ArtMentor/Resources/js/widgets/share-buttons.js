// ── ویجت «دکمه‌های اشتراک‌گذاری» (share-buttons) — گام ۴ نقشه‌ی راه، ۲۰۲۶-۱۲-۰۹ ─────────────────────────
// قانون ۴.۷ RULES.md: دیتای پیش‌فرض و عملیات فهرست شبکه‌ها همین‌جاست. رندرر (سایت + کانواس نسخه‌ی ۲):
// views/widgets/share-buttons.blade.php — منطق: Support/ShareButtons.php — پنل: partials/widget-settings/share-buttons.blade.php
import { typographyDefault, size, fillDefaults } from './_product.js';
import { esc } from './_util.js';

// فهرست شبکه‌ها (نام، آیکون، رنگ، آدرس اشتراک) فقط در PHP است (Support\ShareButtons::NETWORKS)؛ پنل آن را
// با @js از panelNetworks() می‌گیرد ⇒ نسخه‌ی دوم در JS وجود ندارد.

/** شناسه‌ی پایدار هر ردیف (کلید x-for پنل؛ رندرر PHP نادیده‌اش می‌گیرد). @returns {string} */
export function itemId() {
    return 'sb' + Math.random().toString(36).slice(2, 9);
}

/** @returns {object} */
export function defaultContent() {
    return {
        items: ['telegram', 'whatsapp', 'x'].map((network) => ({ _id: itemId(), network, label: '' })),
        view: 'icon-text',      // icon-text | icon | text
        showLabel: true,
        skin: 'gradient',       // gradient | minimal | framed | boxed | flat
        shape: 'square',        // square | rounded | circle
        columns: '0',           // '0' = خودکار، '1'…'6' (ریسپانسیو: columns_tablet / columns_mobile)
        align: '',              // '' | right | center | left | justify (ریسپانسیو)
        shareUrlType: 'current', // current | custom
        shareUrl: '',
        sbStyle: {
            columnGap: size(10), rowGap: size(10),
            buttonSize: '',          // ضریب اندازه (۱ = ۱۴px)
            iconSize: size('', 'em'), buttonHeight: size('', 'em'), borderWidth: size('', 'px'),
            colorSource: 'official', // official | custom
            primaryColor: '', secondaryColor: '', primaryColorHover: '', secondaryColorHover: '',
            typography: typographyDefault(),
            textPadding: size('', 'em'),
        },
    };
}

/** @param {object} content */
export function backfillContent(content) {
    fillDefaults(content, defaultContent());
    (content.items || []).forEach((it) => { if (!it._id) it._id = itemId(); });
}

/**
 * شبکه‌ی بعدی که هنوز در فهرست نیست (برای «افزودن»).
 * @param {object} content
 * @param {string[]} keys  کلیدهای شبکه به ترتیب پنل
 */
export function nextNetwork(content, keys) {
    const used = new Set((content.items || []).map((i) => i.network));
    return keys.find((k) => !used.has(k)) || keys[0] || 'telegram';
}

/** کانواس قدیمی (?canvas=v1): پیش‌نمایش ساده؛ ظاهر واقعی فقط در کانواس جدید و سایت. @param {object} widget */
export function renderHTML(widget) {
    const items = (widget.content && widget.content.items) || [];
    const names = items.map((i) => esc(i.label || i.network)).join('، ');
    return `<div class="pb-product-empty" style="padding:16px;border:1px dashed #d0d5dd;border-radius:8px;color:#667085;font-size:13px;text-align:center">دکمه‌های اشتراک‌گذاری: ${names || '—'} — ظاهر واقعی در کانواس جدید و سایت.</div>`;
}
