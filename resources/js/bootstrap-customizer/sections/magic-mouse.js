// «عمومی ‹ ماوس جادویی» (بوت‌استرپ کاستومایزر) — کل JS پنل این بخش (RULES.md ۴.۱۰). bootstrap-customizer.js فقط
// import و در همون نقطه‌ی قبلی صدا می‌زنه (ترتیب اجرا و listenerها عیناً قبلی).
// فهرست همه‌ی فایل‌های این بخش: بالای resources/views/admin/themes/bootstrap-customizer/magic-mouse.blade.php

// ⚠️ Honest Gap: روی سایت اثری ندارد (فقط UI+ذخیره) ⇒ پیش‌نمایش زنده/resend ندارد.

/** کلیدهای draft — spread در همون جای قبلی. */
export function magicMouseDraft() {
    return {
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
    };
}

/**
 * دراپ‌داون نوع + پنل‌های نوع ۱..۷ (سوییچ‌ها، چک‌باکس‌ها، باکس‌های رنگ اختیاری).
 * @param {{draft: Object, wireOptionalColorSwatch: Function}} deps
 */
export function initMagicMouseSection({ draft, wireOptionalColorSwatch }) {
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
}
