// پاپ‌آپ پالت رنگ («انتخاب‌کننده‌ی رنگ») — طبق قانون ۴.۹ RULES.md از
// bootstrap-customizer.js به این فایل مستقل منتقل شد (کاملاً خالص JS/DOM،
// بدون هیچ وابستگی به edit()/update()ی PHP).
//
// Color Picker: عیناً پورت‌شده از openColorPicker/cp* در
// modules/ArtMentor/Resources/js/pagebuilder.js (تأیید کاربر برای استفاده‌ی
// دوباره، به‌جای بازنویسی) — همان تبدیل‌های HEX/RGB/HSV و همان تعامل
// gradient+hue+alpha، فقط به‌صورت وانیلا (بدون Alpine) و با یک گزینه‌ی
// `opaque` جدید: چون `--bs-primary`/`--bs-secondary` باید همیشه یک رنگ
// توپر باشند (نه نیمه‌شفاف روی دکمه‌ها)، اسلایدر آلفا و حالت‌های دارای
// آلفا (RGBA/HSLA) برای همین دو فیلد مخفی می‌شوند؛ خودِ موتور رنگ عمداً
// alpha را همیشه پشتیبانی می‌کند تا این فایل برای فیلدهای بعدی (که شاید
// شفافیت هم بخواهند) بدون تغییر قابل استفاده دوباره باشد.
import { makeDraggable } from './popup-utils.js';

// ───────────────────────── HEX/RGB/HSV helpers ─────────────────────────
// (پورت مستقیم _hexToRgb/_rgbToHsv/_hsvToRgb/_toHex از pagebuilder.js)
function hexToRgb(hex) {
    hex = (hex || '#000').replace('#', '');
    if (hex.length === 3) hex = hex.split('').map(c => c + c).join('');
    if (hex.length === 6) hex += 'ff';
    return {
        r: parseInt(hex.substr(0, 2), 16),
        g: parseInt(hex.substr(2, 2), 16),
        b: parseInt(hex.substr(4, 2), 16),
        a: parseInt(hex.substr(6, 2), 16) / 255,
    };
}
function rgbToHsv(r, g, b) {
    r /= 255; g /= 255; b /= 255;
    const max = Math.max(r, g, b), min = Math.min(r, g, b), d = max - min;
    let h = 0, s = max === 0 ? 0 : d / max, v = max;
    if (d !== 0) {
        if (max === r) h = ((g - b) / d + (g < b ? 6 : 0)) / 6;
        else if (max === g) h = ((b - r) / d + 2) / 6;
        else h = ((r - g) / d + 4) / 6;
    }
    return { h: Math.round(h * 360), s: Math.round(s * 100), v: Math.round(v * 100) };
}
function hsvToRgb(h, s, v) {
    h /= 360; s /= 100; v /= 100;
    const i = Math.floor(h * 6), f = h * 6 - i,
        p = v * (1 - s), q = v * (1 - f * s), t = v * (1 - (1 - f) * s);
    let r, g, b;
    switch (i % 6) {
        case 0: r = v; g = t; b = p; break;
        case 1: r = q; g = v; b = p; break;
        case 2: r = p; g = v; b = t; break;
        case 3: r = p; g = q; b = v; break;
        case 4: r = t; g = p; b = v; break;
        case 5: r = v; g = p; b = q; break;
    }
    return { r: Math.round(r * 255), g: Math.round(g * 255), b: Math.round(b * 255) };
}
function toHex(r, g, b, a = 1) {
    const h = n => n.toString(16).padStart(2, '0').toUpperCase();
    return '#' + h(r) + h(g) + h(b) + (a < 1 ? h(Math.round(a * 255)) : '');
}

// ───────────────────────── Color Picker popup (singleton) ─────────────────────────
// یک نمونه‌ی مشترک از پاپ‌آپ برای کل صفحه (دقیقاً مثل ArtMentor که فقط یک
// colorPicker سراسری دارد) — با هر بار `open()` روی سواچ متفاوت، دوباره
// جای‌گذاری و مقداردهی می‌شود.
export function createColorPicker() {
    const state = { h: 0, s: 100, v: 100, a: 1, format: 'hex', swatches: [], exactRgb: null };
    let onChange = null;
    let dragging = false;
    let gradientRect = null;

    const el = document.createElement('div');
    el.className = 'pbc-cp';
    el.innerHTML = `
        <div class="pbc-cp-header">
            <span class="pbc-cp-title">انتخاب کننده رنگ</span>
            <div class="pbc-cp-tools">
                <button type="button" data-act="eyedropper" title="قطره‌چکان"><i class="fa-solid fa-eye-dropper"></i></button>
                <button type="button" data-act="save" title="ذخیره رنگ"><i class="fa-solid fa-plus"></i></button>
                <button type="button" data-act="reset" title="بازنشانی"><i class="fa-solid fa-rotate-left"></i></button>
            </div>
        </div>
        <div class="pbc-cp-gradient"><div class="pbc-cp-dot"></div></div>
        <div class="pbc-cp-sliders-row">
            <div class="pbc-cp-preview-dot"></div>
            <div class="pbc-cp-sliders">
                <div class="pbc-cp-slider-wrap pbc-cp-hue-wrap">
                    <input type="range" class="pbc-cp-slider pbc-cp-hue" min="0" max="360" step="1">
                </div>
                <div class="pbc-cp-slider-wrap pbc-cp-alpha-wrap" style="display:none">
                    <div class="pbc-cp-alpha-bg"></div>
                    <div class="pbc-cp-alpha-fg"></div>
                    <input type="range" class="pbc-cp-slider pbc-cp-alpha" min="0" max="100" step="1">
                </div>
            </div>
        </div>
        <div class="pbc-cp-format-row">
            <div class="pbc-cp-format-tabs">
                <button type="button" data-format="hex" class="active">HEX</button>
                <button type="button" data-format="rgba">RGB</button>
                <button type="button" data-format="hsla">HSL</button>
            </div>
            <input type="text" class="pbc-cp-hex-input" spellcheck="false">
        </div>
        <div class="pbc-cp-swatches"></div>
    `;
    document.body.appendChild(el);

    const gradientEl = el.querySelector('.pbc-cp-gradient');
    const dotEl = el.querySelector('.pbc-cp-dot');
    const previewDotEl = el.querySelector('.pbc-cp-preview-dot');
    const hueEl = el.querySelector('.pbc-cp-hue');
    const alphaWrapEl = el.querySelector('.pbc-cp-alpha-wrap');
    const alphaEl = el.querySelector('.pbc-cp-alpha');
    const alphaFgEl = el.querySelector('.pbc-cp-alpha-fg');
    const hexInputEl = el.querySelector('.pbc-cp-hex-input');
    const formatTabsEl = el.querySelector('.pbc-cp-format-tabs');
    const swatchesEl = el.querySelector('.pbc-cp-swatches');
    makeDraggable(el.querySelector('.pbc-cp-header'), el);

    // 🐛 باگ واقعی پیدا شد (audit «ماوس جادویی»، ۲۰۲۶-۱۰-۰۶): تایپ یک رنگ
    // دقیق (مثلاً #AA1100) و ذخیره، مقدار کمی جابه‌جا می‌شد (مثلاً
    // #AB1100) — چون `currentHex()`/`currentDisplayValue()` همیشه RGB رو
    // از `state.h/s/v` (که s/v به عدد صحیح ۰-۱۰۰ گرد می‌شن) دوباره
    // می‌ساختن، حتی وقتی ورودی اصلی یک HEX/RGB دقیق بود که از قبل RGB
    // صحیح رو داشت. رفع شد با نگه‌داشتن RGB دقیق (`state.exactRgb`) هر
    // وقت از مسیر HEX/RGB مستقیم (تایپ، eyedropper، سواچ ذخیره‌شده) ست
    // می‌شه؛ فقط وقتی کاربر واقعاً گرادیان/هیو رو با ماوس بکشه (که ذاتاً
    // محدود به شبکه‌ی HSV صحیح‌عددیه) `exactRgb` باطل می‌شه و به رفت‌وبرگشت
    // قبلی برمی‌گرده (آلفا مستثناست — تغییر آلفا به‌تنهایی RGB رو خراب
    // نمی‌کنه، پس exactRgb رو باطل نمی‌کنه).
    function getRgb() {
        return state.exactRgb || hsvToRgb(state.h, state.s, state.v);
    }
    function currentHex() {
        const { r, g, b } = getRgb();
        return toHex(r, g, b, state.a);
    }
    function currentDisplayValue() {
        const { r, g, b } = getRgb();
        if (state.format === 'rgba') {
            return state.a < 1 ? `rgba(${r}, ${g}, ${b}, ${state.a.toFixed(2)})` : `rgb(${r}, ${g}, ${b})`;
        }
        if (state.format === 'hsla') {
            return state.a < 1 ? `hsla(${state.h}, ${state.s}%, ${Math.round(state.v * (2 - state.s / 100) / 2)}%, ${state.a.toFixed(2)})` : `hsl(${state.h}, ${state.s}%, ${state.v}%)`;
        }
        return currentHex();
    }
    function render() {
        const hex = currentHex();
        gradientEl.style.background = `linear-gradient(to bottom, transparent 0%, #000 100%), linear-gradient(to right, #fff 0%, hsl(${state.h},100%,50%) 100%)`;
        dotEl.style.left = state.s + '%';
        dotEl.style.top = (100 - state.v) + '%';
        previewDotEl.style.background = hex;
        hueEl.value = state.h;
        alphaEl.value = Math.round(state.a * 100);
        alphaFgEl.style.background = `linear-gradient(to right, transparent, ${hex.substring(0, 7)})`;
        if (document.activeElement !== hexInputEl) hexInputEl.value = currentDisplayValue();
        formatTabsEl.querySelectorAll('button').forEach(b => b.classList.toggle('active', b.dataset.format === state.format));
        swatchesEl.innerHTML = state.swatches.map(sw =>
            `<div class="pbc-cp-swatch" style="background:${sw}" title="${sw}" data-swatch="${sw}"></div>`
        ).join('');
        swatchesEl.style.display = state.swatches.length ? 'flex' : 'none';
    }
    function parseColor(val) {
        if (!val) { state.h = 0; state.s = 0; state.v = 0; state.a = 1; state.exactRgb = null; return; }
        val = val.trim();
        let r = 0, g = 0, b = 0, a = 1;
        let hasExactRgb = false;
        if (val.startsWith('#')) {
            const c = hexToRgb(val); r = c.r; g = c.g; b = c.b; a = state.opaque ? 1 : c.a;
            hasExactRgb = true;
        } else if (val.startsWith('rgb')) {
            const m = val.match(/rgba?\((\d+)[, ]+(\d+)[, ]+(\d+)(?:[, ]+([\d.]+))?\)/);
            if (m) { r = +m[1]; g = +m[2]; b = +m[3]; a = state.opaque ? 1 : (m[4] !== undefined ? +m[4] : 1); hasExactRgb = true; }
        } else if (val.startsWith('hsl')) {
            const m = val.match(/hsla?\((\d+)[, ]+(\d+)%[, ]+(\d+)%(?:[, ]+([\d.]+))?\)/);
            if (m) {
                const hsv = (() => {
                    const hh = +m[1], ss = +m[2] / 100, ll = +m[3] / 100;
                    const v2 = ll + ss * Math.min(ll, 1 - ll);
                    const s2 = v2 === 0 ? 0 : 2 * (1 - ll / v2);
                    return { h: hh, s: Math.round(s2 * 100), v: Math.round(v2 * 100) };
                })();
                state.h = hsv.h; state.s = hsv.s; state.v = hsv.v;
                state.a = state.opaque ? 1 : (m[4] !== undefined ? +m[4] : 1);
                state.exactRgb = null;
                return;
            }
        }
        const hsv = rgbToHsv(r, g, b);
        state.h = hsv.h; state.s = hsv.s; state.v = hsv.v; state.a = a;
        state.exactRgb = hasExactRgb ? { r, g, b } : null;
    }
    function commit() {
        render();
        if (typeof onChange === 'function') onChange(currentHex());
    }
    function applyGradientEvent(e) {
        const rect = gradientRect;
        if (!rect) return;
        const x = Math.max(0, Math.min(1, (e.clientX - rect.left) / rect.width));
        const y = Math.max(0, Math.min(1, (e.clientY - rect.top) / rect.height));
        state.s = Math.round(x * 100);
        state.v = Math.round((1 - y) * 100);
        state.exactRgb = null; // کاربر دستی گرادیان رو کشیده — دیگه رنگ دقیقِ ورودی معنی نداره
        commit();
    }

    gradientEl.addEventListener('mousedown', e => {
        e.preventDefault();
        dragging = true;
        gradientRect = gradientEl.getBoundingClientRect();
        applyGradientEvent(e);
    });
    window.addEventListener('mousemove', e => { if (dragging) applyGradientEvent(e); });
    window.addEventListener('mouseup', () => { dragging = false; });

    hueEl.addEventListener('input', () => { state.h = +hueEl.value; state.exactRgb = null; commit(); });
    alphaEl.addEventListener('input', () => { state.a = +alphaEl.value / 100; commit(); });

    formatTabsEl.addEventListener('click', e => {
        const btn = e.target.closest('button[data-format]');
        if (!btn) return;
        state.format = btn.dataset.format;
        render();
    });
    hexInputEl.addEventListener('keydown', e => { if (e.key === 'Enter') applyHexInput(); });
    hexInputEl.addEventListener('blur', applyHexInput);
    function applyHexInput() {
        let val = hexInputEl.value.trim();
        if (state.format === 'hex') {
            if (!val.startsWith('#')) val = '#' + val;
            if (!/^#[0-9A-Fa-f]{6}([0-9A-Fa-f]{2})?$/.test(val)) return;
        }
        parseColor(val);
        commit();
    }

    el.querySelector('[data-act="save"]').addEventListener('click', () => {
        const hex = currentHex();
        if (!state.swatches.includes(hex)) {
            state.swatches.unshift(hex);
            if (state.swatches.length > 14) state.swatches.pop();
        }
        render();
    });
    // باگ ۳ (audit پاپ‌آپ GSE، ۲۰۲۶-۱۰-۰۳): دکمه‌ی «حذف کل رنگ» گم شده بود —
    // عیناً پورت cpReset() از pagebuilder.js (مقدار رو کاملاً خالی می‌کند و
    // پاپ‌آپ را می‌بندد، نه فقط برمی‌گرداند به مقدار قبلی).
    el.querySelector('[data-act="reset"]').addEventListener('click', () => {
        if (typeof onChange === 'function') onChange('');
        close();
    });
    el.querySelector('[data-act="eyedropper"]').addEventListener('click', async () => {
        if (!window.EyeDropper) return;
        try {
            const result = await new window.EyeDropper().open();
            parseColor(result.sRGBHex);
            commit();
        } catch (e) { /* کاربر لغو کرد */ }
    });
    swatchesEl.addEventListener('click', e => {
        const sw = e.target.closest('[data-swatch]');
        if (!sw) return;
        parseColor(sw.dataset.swatch);
        commit();
    });

    document.addEventListener('mousedown', e => {
        if (el.style.display !== 'block') return;
        if (el.contains(e.target)) return;
        close();
    });
    document.addEventListener('keydown', e => {
        if (e.key === 'Escape') close();
    });

    function close() { el.style.display = 'none'; onChange = null; }

    function open(triggerEl, initialValue, opaque, changeCb) {
        state.opaque = !!opaque;
        alphaWrapEl.style.display = opaque ? 'none' : '';
        // RGBA/HSLA فقط با آلفا معنی دارن؛ در حالت opaque همون HEX/RGB/HSL
        // ساده کافیه، ولی تب‌ها رو دست‌نخورده می‌ذاریم (فقط مقدار نمایشی
        // بدون آلفا محاسبه می‌شه، بالا در currentDisplayValue).
        parseColor(initialValue);
        onChange = changeCb;
        render();

        el.style.display = 'block';
        const rect = triggerEl.getBoundingClientRect();
        let x = rect.right + 10, y = rect.top - 10;
        const POPUP_W = 272, POPUP_H = 430;
        if (x + POPUP_W > window.innerWidth) x = rect.left - POPUP_W - 8;
        if (x < 8) x = 8;
        if (y + POPUP_H > window.innerHeight) y = window.innerHeight - POPUP_H - 8;
        if (y < 8) y = 8;
        el.style.left = Math.round(x) + 'px';
        el.style.top = Math.round(y) + 'px';
    }

    return { open, close };
}
