// پنل «سفارشی‌سازی زنده — بوت‌استرپ کلاسیک» (resources/views/admin/themes/
// bootstrap-customizer.blade.php). این صفحه کاملاً مستقل است (بدون Alpine/
// لایوت ادمین)، برای همین منطقش این‌جا، جدا از app.js/pagebuilder.js، به‌عنوان
// یک ورودی Vite جدا نگه داشته می‌شود.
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
import CodeMirror from 'codemirror';
import 'codemirror/lib/codemirror.css';
import 'codemirror/mode/css/css.js';
// «سربرگ ‹ شبکه‌های اجتماعی» — drag-reorder واقعی روی لیست آیتم‌ها؛
// همون کتابخانه‌ی از قبل نصب‌شده‌ی ArtMentor (pagebuilder.js)، این‌بار
// در یک ورودی Vite جدا import می‌شه چون این صفحه باندل جدایی داره.
import Sortable from 'sortablejs';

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

// ───────────────────────── قابلیت جابجایی پاپ‌آپ‌ها ─────────────────────────
// طبق درخواست صریح کاربر: هیچ پاپ‌آپی نباید در یک مکان ثابت/فیکس بمونه —
// همه باید با گرفتن هدرشون قابل کشیدن به هر جای صفحه باشن. یک تابع عمومی
// و مشترک برای هر سه پاپ‌آپ این فایل (رنگ، آیکون، GSE) — نه سه پیاده‌سازی
// جدا. `handleEl` قسمتیه که کاربر می‌گیره (هدر پاپ‌آپ)؛ `cardEl` خودِ
// کارتیه که باید جابجا بشه (نه overlay/backdrop). کلیک روی دکمه/اینپوت
// داخل هدر (مثلاً دکمه‌ی بستن) عمداً درگ رو شروع نمی‌کنه.
function makeDraggable(handleEl, cardEl) {
    if (!handleEl || !cardEl) return;
    let dragging = false, startX = 0, startY = 0, startLeft = 0, startTop = 0;
    handleEl.style.cursor = 'move';
    handleEl.addEventListener('mousedown', function (e) {
        if (e.target.closest('button, input, select, a, textarea')) return;
        const rect = cardEl.getBoundingClientRect();
        // اولین بار که درگ می‌شه، کارت (که معمولاً با flex والدش
        // وسط‌چین شده) به موقعیت مطلقِ فعلیِ خودش «قفل» می‌شه — وگرنه با
        // اولین حرکت موس، به‌خاطر flex والدش می‌پره جای دیگه.
        cardEl.style.position = 'fixed';
        cardEl.style.margin = '0';
        cardEl.style.left = rect.left + 'px';
        cardEl.style.top = rect.top + 'px';
        dragging = true;
        startX = e.clientX; startY = e.clientY;
        startLeft = rect.left; startTop = rect.top;
        e.preventDefault();
    });
    document.addEventListener('mousemove', function (e) {
        if (!dragging) return;
        const rect = cardEl.getBoundingClientRect();
        let newLeft = startLeft + (e.clientX - startX);
        let newTop = startTop + (e.clientY - startY);
        // همیشه بخشی از کارت (حداقل ۸۰px از هدرش) قابل‌دیدن/گرفتن بمونه.
        newLeft = Math.max(80 - rect.width, Math.min(newLeft, window.innerWidth - 80));
        newTop = Math.max(0, Math.min(newTop, window.innerHeight - 40));
        cardEl.style.left = newLeft + 'px';
        cardEl.style.top = newTop + 'px';
    });
    document.addEventListener('mouseup', function () { dragging = false; });
}

// ───────────────────────── Color Picker popup (singleton) ─────────────────────────
// یک نمونه‌ی مشترک از پاپ‌آپ برای کل صفحه (دقیقاً مثل ArtMentor که فقط یک
// colorPicker سراسری دارد) — با هر بار `open()` روی سواچ متفاوت، دوباره
// جای‌گذاری و مقداردهی می‌شود.
function createColorPicker() {
    const state = { h: 0, s: 100, v: 100, a: 1, format: 'hex', swatches: [] };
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

    function currentHex() {
        const { r, g, b } = hsvToRgb(state.h, state.s, state.v);
        return toHex(r, g, b, state.a);
    }
    function currentDisplayValue() {
        const { r, g, b } = hsvToRgb(state.h, state.s, state.v);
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
        if (!val) { state.h = 0; state.s = 0; state.v = 0; state.a = 1; return; }
        val = val.trim();
        let r = 0, g = 0, b = 0, a = 1;
        if (val.startsWith('#')) {
            const c = hexToRgb(val); r = c.r; g = c.g; b = c.b; a = state.opaque ? 1 : c.a;
        } else if (val.startsWith('rgb')) {
            const m = val.match(/rgba?\((\d+)[, ]+(\d+)[, ]+(\d+)(?:[, ]+([\d.]+))?\)/);
            if (m) { r = +m[1]; g = +m[2]; b = +m[3]; a = state.opaque ? 1 : (m[4] !== undefined ? +m[4] : 1); }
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
                return;
            }
        }
        const hsv = rgbToHsv(r, g, b);
        state.h = hsv.h; state.s = hsv.s; state.v = hsv.v; state.a = a;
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

    hueEl.addEventListener('input', () => { state.h = +hueEl.value; commit(); });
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
const GSE_TARGETS = {
    'whole-site':  { label: 'استایل کلی سایت', hasHover: false, hasDisplay: false, selector: 'body',                    draftKey: 'global_style' },
    'buttons':     { label: 'دکمه‌ها',           hasHover: true,  hasDisplay: true,  selector: '.btn',                    draftKey: 'buttons_style' },
    'images':      { label: 'تصاویر',            hasHover: false, hasDisplay: true,  selector: 'img',                     draftKey: 'images_style' },
    // ۸ کاشی باقی‌مونده‌ی این ادامه — هر ۸ تا دقیقاً همون پاپ‌آپ عمومی
    // (۸ آکاردئون کامل، از جمله «نمایش و موقعیت») رو می‌گیرن؛ فقط دوتاشون
    // (متن ورودی/لینک‌ها) طبق تصریح کاربر تب هاور دارن — «متن ورودی» با
    // برچسب سفارشی «تمرکز» به‌جای «شناور» (فقط اسم عوض می‌شه، مکانیزم
    // زیرینش عیناً همون :hover قبلی می‌مونه، طبق تأکید صریح کاربر).
    'hint-text':   { label: 'متن راهنماها',      hasHover: false, hasDisplay: true,  selector: '::placeholder',           draftKey: 'hint_text_style' },
    'input-text':  { label: 'متن ورودی',         hasHover: true,  hasDisplay: true,  selector: 'input, textarea, select', draftKey: 'input_text_style', hoverLabel: 'تمرکز' },
    'sidebar':     { label: 'نوار کناری',         hasHover: false, hasDisplay: true,  selector: null,                     draftKey: 'sidebar_style' },
    'widgets':     { label: 'ابزارک‌ها',          hasHover: false, hasDisplay: true,  selector: null,                     draftKey: 'widgets_style' },
    'headings':    { label: 'عنوان‌ها',           hasHover: false, hasDisplay: true,  selector: 'h1, h2, h3, h4, h5, h6',  draftKey: 'headings_style' },
    'links':       { label: 'لینک‌ها',            hasHover: true,  hasDisplay: true,  selector: 'a',                       draftKey: 'links_style' },
    'heading-shape-1': { label: 'شکل عنوان ۱',    hasHover: false, hasDisplay: true,  selector: null,                     draftKey: 'heading_shape_1_style' },
    'heading-shape-2': { label: 'شکل عنوان ۲',    hasHover: false, hasDisplay: true,  selector: null,                     draftKey: 'heading_shape_2_style' },
    // بخش «طرح» صفحه‌ی «عمومی ‹ بارگذاری صفحه» — دو کاشی، هر دو بدون هاور.
    'page-loading-loader': { label: 'بارگذاری صفحه', hasHover: false, hasDisplay: true, selector: '.bsc-pl-loader', draftKey: 'page_loading_loader_style' },
    'page-loading-bg':     { label: 'پس‌زمینه',       hasHover: false, hasDisplay: true, selector: '.bsc-pl', draftKey: 'page_loading_bg_style' },
    // بخش «طرح» صفحه‌ی «عمومی ‹ آیکون‌های اشتراک‌گذاری» (Capture #83) —
    // طبق تصریح کاربر: «عنوان»/«کانتینر» بدون هاور، «آیکون‌ها»/«عنوان
    // درون خطی» با هاور.
    'share-title':        { label: 'عنوان',            hasHover: false, hasDisplay: true, selector: '.bs-share-title', draftKey: 'share_title_style' },
    'share-container':    { label: 'کانتینر',           hasHover: false, hasDisplay: true, selector: '.bs-share', draftKey: 'share_container_style' },
    'share-icons':        { label: 'آیکون‌ها',           hasHover: true,  hasDisplay: true, selector: '.bs-share-icon', draftKey: 'share_icons_style' },
    'share-inline-title': { label: 'عنوان درون خطی',    hasHover: true,  hasDisplay: true, selector: '.bs-share-inline-title', draftKey: 'share_inline_title_style' },
    // صفحه‌ی «تایپوگرافی» — «کل سایت»/«عنوان‌ها»/«لینک‌ها» همون هدف‌های
    // بالا رو reuse می‌کنن (کاشی‌های اضافه‌ی همون یک Setting، نه دیتای
    // جدا)؛ ۸ تای زیر برای این صفحه جدیدن، هر کدوم با سلکتور واقعی و
    // بی‌ابهام (h1..h6، پاراگراف، منوی هدر).
    'menus':       { label: 'منوها',    hasHover: false, hasDisplay: true, selector: '.navbar-nav .nav-link', draftKey: 'menus_style' },
    'h1':          { label: 'H1',       hasHover: false, hasDisplay: true, selector: 'h1', draftKey: 'h1_style' },
    'h2':          { label: 'H2',       hasHover: false, hasDisplay: true, selector: 'h2', draftKey: 'h2_style' },
    'h3':          { label: 'H3',       hasHover: false, hasDisplay: true, selector: 'h3', draftKey: 'h3_style' },
    'h4':          { label: 'H4',       hasHover: false, hasDisplay: true, selector: 'h4', draftKey: 'h4_style' },
    'h5':          { label: 'H5',       hasHover: false, hasDisplay: true, selector: 'h5', draftKey: 'h5_style' },
    'h6':          { label: 'H6',       hasHover: false, hasDisplay: true, selector: 'h6', draftKey: 'h6_style' },
    'paragraphs':  { label: 'پاراگراف‌ها', hasHover: false, hasDisplay: true, selector: 'p', draftKey: 'paragraphs_style' },
    // صفحه‌ی «سربرگ ‹ لوگو» — بخش «طرح»، دو کاشی با سلکتور واقعی و
    // بی‌ابهام (تگ <img> واقعی لوگو، و خودِ <a> برای حالت متنیِ جایگزین
    // وقتی تصویری تنظیم نشده).
    'logo':          { label: 'لوگو',           hasHover: false, hasDisplay: true, selector: '.navbar-brand img', draftKey: 'logo_style' },
    'logo-alt-text': { label: 'لوگوی جایگزین', hasHover: false, hasDisplay: true, selector: '.navbar-brand',     draftKey: 'logo_alt_text_style' },
    // صفحه‌ی «سربرگ ‹ شبکه‌های اجتماعی» — بخش «طرح». این پروژه هنوز
    // مارک‌آپ واقعی‌ای برای این ویجت نداره (مثل «نوار کناری»/«ابزارک‌ها»
    // قبلی)، پس فقط UI+ذخیره؛ selector:null.
    'social-icons':     { label: 'آیکون‌ها', hasHover: true,  hasDisplay: true, selector: null, draftKey: 'social_icons_style' },
    'social-container': { label: 'کانتینر',  hasHover: false, hasDisplay: true, selector: null, draftKey: 'social_container_style' },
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
    // «سربرگ (چسبان)» (Capture245) — طبق تصریح دقیق کاربر، فقط «منوها»
    // تب شناور داره.
    'sticky-container':         { label: 'کانتینر',            hasHover: false, hasDisplay: true, selector: null, draftKey: 'sticky_container_style' },
    'sticky-inner-row':         { label: 'ردیف داخلی',         hasHover: false, hasDisplay: true, selector: null, draftKey: 'sticky_inner_row_style' },
    'sticky-mobile-container':  { label: 'کانتینر موبایل',      hasHover: false, hasDisplay: true, selector: null, draftKey: 'sticky_mobile_container_style' },
    'sticky-mobile-inner-row':  { label: 'ردیف داخلی موبایل',   hasHover: false, hasDisplay: true, selector: null, draftKey: 'sticky_mobile_inner_row_style' },
    'sticky-menus':             { label: 'منوها',               hasHover: true,  hasDisplay: true, selector: null, draftKey: 'sticky_menus_style' },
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
// «سربرگ (موبایل)» (Capture98) طبق تصریح کاربر بخش «طرح‌های سطر»ش
// همون ۵ کاشی رو داره ولی ۳ تای «چپ»/«راست»/«وسط» به «چپ‌چین»/
// «راست‌چین»/«وسط‌چین» تغییر برچسب دادن (کلید/hasHover همون کلونِ
// خودکار بالا می‌مونه، فقط این ۳ لیبل override می‌شن).
GSE_TARGETS['mobilehdr-row-left'].label = 'چپ‌چین';
GSE_TARGETS['mobilehdr-row-right'].label = 'راست‌چین';
GSE_TARGETS['mobilehdr-row-center'].label = 'وسط‌چین';
// «سربرگ (موبایل)» ‹ «منوی کشویی Offcanvas بالایی» — طبق تصریح دقیق
// کاربر، هیچ‌کدوم تب شناور ندارن.
GSE_TARGETS['mobile-above-container']    = { label: 'کانتینر',                          hasHover: false, hasDisplay: true, selector: null, draftKey: 'mobile_above_container_style' };
GSE_TARGETS['mobile-above-account-icon'] = { label: 'تصویر یا آیکون حساب کاربری',        hasHover: false, hasDisplay: true, selector: null, draftKey: 'mobile_above_account_icon_style' };
GSE_TARGETS['mobile-above-search-input'] = { label: 'ورودی جستجو',                       hasHover: false, hasDisplay: true, selector: null, draftKey: 'mobile_above_search_input_style' };
GSE_TARGETS['mobile-above-search-icon']  = { label: 'آیکون جستجو',                       hasHover: false, hasDisplay: true, selector: null, draftKey: 'mobile_above_search_icon_style' };
// «سربرگ (موبایل)» ‹ «منوی کشویی Offcanvas زیرین» — طبق تصریح دقیق
// کاربر، فقط «آیکون‌ها» تب شناور داره.
GSE_TARGETS['mobile-below-container']  = { label: 'کانتینر',           hasHover: false, hasDisplay: true, selector: null, draftKey: 'mobile_below_container_style' };
GSE_TARGETS['mobile-below-text-style'] = { label: 'طرح متن',           hasHover: false, hasDisplay: true, selector: null, draftKey: 'mobile_below_text_style' };
GSE_TARGETS['mobile-below-social']     = { label: 'شبکه‌های اجتماعی',  hasHover: false, hasDisplay: true, selector: null, draftKey: 'mobile_below_social_style' };
GSE_TARGETS['mobile-below-icons']      = { label: 'آیکون‌ها',          hasHover: true,  hasDisplay: true, selector: null, draftKey: 'mobile_below_icons_style' };
// «سربرگ (تنظیمات بیشتر)» (Capture99) — طبق تصریح دقیق کاربر، فقط
// «آیکون» (بنر سربرگ) تب شناور داره.
GSE_TARGETS['header-extra-container']  = { label: 'کانتینر سربرگ', hasHover: false, hasDisplay: true, selector: null, draftKey: 'header_extra_container_style' };
GSE_TARGETS['header-extra-banner-icon']= { label: 'آیکون',         hasHover: true,  hasDisplay: true, selector: null, draftKey: 'header_extra_banner_icon_style' };
GSE_TARGETS['header-extra-banner-top'] = { label: 'بنر بالا',      hasHover: false, hasDisplay: true, selector: null, draftKey: 'header_extra_banner_top_style' };
// «ثابت (ناوبری موبایل)» (Capture100/101/102) — طبق تصریح دقیق کاربر:
// «کانتینر» بدون هاور؛ «لینک‌ها»/«آیکون‌ها»/«عنوان» با هاور؛ سه کاشی
// «منوهای داخلی»: «منو» بدون هاور، «آیکون»/«موارد منو» با هاور.
GSE_TARGETS['mobile-nav-container'] = { label: 'کانتینر',   hasHover: false, hasDisplay: true, selector: null, draftKey: 'mobile_nav_container_style' };
GSE_TARGETS['mobile-nav-links']     = { label: 'لینک‌ها',    hasHover: true,  hasDisplay: true, selector: null, draftKey: 'mobile_nav_links_style' };
GSE_TARGETS['mobile-nav-icons']     = { label: 'آیکون‌ها',   hasHover: true,  hasDisplay: true, selector: null, draftKey: 'mobile_nav_icons_style' };
GSE_TARGETS['mobile-nav-title']     = { label: 'عنوان',      hasHover: true,  hasDisplay: true, selector: null, draftKey: 'mobile_nav_title_style' };
GSE_TARGETS['mobile-nav-inner-icon']  = { label: 'آیکون',      hasHover: true,  hasDisplay: true, selector: null, draftKey: 'mobile_nav_inner_icon_style' };
GSE_TARGETS['mobile-nav-inner-menu']  = { label: 'منو',        hasHover: false, hasDisplay: true, selector: null, draftKey: 'mobile_nav_inner_menu_style' };
GSE_TARGETS['mobile-nav-inner-items'] = { label: 'موارد منو',  hasHover: true,  hasDisplay: true, selector: null, draftKey: 'mobile_nav_inner_items_style' };
// «سربرگ ‹ عنوان و راهنمای مسیر» (Capture103) — طبق تصریح دقیق کاربر،
// فقط «راهنمای مسیر» تب شناور داره.
GSE_TARGETS['title-breadcrumb-container']      = { label: 'کانتینر',        hasHover: false, hasDisplay: true, selector: null, draftKey: 'title_breadcrumb_container_style' };
GSE_TARGETS['title-breadcrumb-inner-row']      = { label: 'ردیف داخلی',     hasHover: false, hasDisplay: true, selector: null, draftKey: 'title_breadcrumb_inner_row_style' };
GSE_TARGETS['title-breadcrumb-title']          = { label: 'عنوان',          hasHover: false, hasDisplay: true, selector: null, draftKey: 'title_breadcrumb_title_style' };
GSE_TARGETS['title-breadcrumb-container-br']   = { label: 'کانتینر BR',     hasHover: false, hasDisplay: true, selector: null, draftKey: 'title_breadcrumb_container_br_style' };
GSE_TARGETS['title-breadcrumb-inner-row-br']   = { label: 'ردیف داخلی BR',  hasHover: false, hasDisplay: true, selector: null, draftKey: 'title_breadcrumb_inner_row_br_style' };
GSE_TARGETS['title-breadcrumb-path']           = { label: 'راهنمای مسیر',   hasHover: true,  hasDisplay: true, selector: null, draftKey: 'title_breadcrumb_path_style' };
// «عنوان و راهنمای مسیر (جداکننده)» ‹ پنل تنظیمات همون یک جداکننده‌ی
// انتخاب‌شده (Capture104) — دکمه‌ی «جداکننده» پایین پنل، بدون هاور.
GSE_TARGETS['title-breadcrumb-divider-style'] = { label: 'جداکننده', hasHover: false, hasDisplay: true, selector: null, draftKey: 'title_breadcrumb_divider_style' };
// «پاورقی ‹ جداکننده» — ۱۰۰٪ منطبق با بالا، طبق تصریح کاربر.
GSE_TARGETS['footer-divider-style'] = { label: 'جداکننده', hasHover: false, hasDisplay: true, selector: null, draftKey: 'footer_divider_style' };
// «پاورقی ‹ ابزارک‌ها» (Capture264) — طبق تصریح دقیق کاربر، فقط «لینک‌ها» تب شناور داره.
GSE_TARGETS['footer-widgets-container']       = { label: 'کانتینر',        hasHover: false, hasDisplay: true, selector: '.bs-fw-container', draftKey: 'footer_widgets_container_style' };
GSE_TARGETS['footer-widgets-inner-row']       = { label: 'ردیف داخلی',     hasHover: false, hasDisplay: true, selector: '.bs-fw-inner-row', draftKey: 'footer_widgets_inner_row_style' };
GSE_TARGETS['footer-widgets-widgets']         = { label: 'ابزارک‌ها',      hasHover: false, hasDisplay: true, selector: '.bs-fw-col', draftKey: 'footer_widgets_widgets_style' };
GSE_TARGETS['footer-widgets-titles']          = { label: 'عنوان‌ها',       hasHover: false, hasDisplay: true, selector: '.site-footer .pbc-widget-title', draftKey: 'footer_widgets_titles_style' };
GSE_TARGETS['footer-widgets-heading-shape-1'] = { label: 'شکل عنوان ۱',    hasHover: false, hasDisplay: true, selector: null, draftKey: 'footer_widgets_heading_shape_1_style' };
GSE_TARGETS['footer-widgets-heading-shape-2'] = { label: 'شکل عنوان ۲',    hasHover: false, hasDisplay: true, selector: null, draftKey: 'footer_widgets_heading_shape_2_style' };
GSE_TARGETS['footer-widgets-links']           = { label: 'لینک‌ها',        hasHover: true,  hasDisplay: true, selector: '.site-footer .bs-fw-col a', draftKey: 'footer_widgets_links_style' };
// «پاورقی ‹ تنظیمات بیشتر» (Capture265) — طبق تصریح دقیق کاربر، «بازگشت
// به بالا»/«آیکون تماس» با تب شناور، «پاورقی»/«تماس» بدون هاور.
GSE_TARGETS['footer-extra-back-to-top'] = { label: 'بازگشت به بالا', hasHover: true,  hasDisplay: true, selector: '.bs-fx-backtotop', draftKey: 'footer_extra_back_to_top_style' };
GSE_TARGETS['footer-extra-container']   = { label: 'پاورقی',         hasHover: false, hasDisplay: true, selector: '.bs-fx', draftKey: 'footer_extra_container_style' };
GSE_TARGETS['footer-extra-contact-icon']= { label: 'آیکون تماس',     hasHover: true,  hasDisplay: true, selector: '.bs-fx-contact-icon', draftKey: 'footer_extra_contact_icon_style' };
GSE_TARGETS['footer-extra-contact']     = { label: 'تماس',           hasHover: false, hasDisplay: true, selector: '.bs-fx-contact', draftKey: 'footer_extra_contact_style' };
// «وبلاگ ‹ استایل دهی به آرشیو» — طبق تصریح دقیق کاربر، «کانتینر»/
// «چکیده» (گروه اصلی) و هر ۴ کاشی «متا نوشته‌ها» بدون تب شناور؛
// بقیه‌ی گروه اصلی با تب شناور.
GSE_TARGETS['blog-archive-container']     = { label: 'کانتینر',           hasHover: false, hasDisplay: true, selector: '.bs-blog-container', draftKey: 'blog_archive_container_style' };
GSE_TARGETS['blog-archive-posts']         = { label: 'نوشته‌ها',           hasHover: true,  hasDisplay: true, selector: '.bs-blog-post', draftKey: 'blog_archive_posts_style' };
GSE_TARGETS['blog-archive-image']         = { label: 'تصویر',             hasHover: true,  hasDisplay: true, selector: '.bs-blog-image', draftKey: 'blog_archive_image_style' };
GSE_TARGETS['blog-archive-hover-icon']    = { label: 'آیکون هاور',        hasHover: true,  hasDisplay: true, selector: '.bs-blog-hover-icon', draftKey: 'blog_archive_hover_icon_style' };
GSE_TARGETS['blog-archive-package']       = { label: 'بسته بندی',         hasHover: true,  hasDisplay: true, selector: '.bs-blog-package', draftKey: 'blog_archive_package_style' };
GSE_TARGETS['blog-archive-title']         = { label: 'عنوان',             hasHover: true,  hasDisplay: true, selector: '.bs-blog-title', draftKey: 'blog_archive_title_style' };
GSE_TARGETS['blog-archive-pagination']    = { label: 'صفحه بندی',         hasHover: true,  hasDisplay: true, selector: '.bs-blog-pagination .page-link', draftKey: 'blog_archive_pagination_style' };
GSE_TARGETS['blog-archive-readmore']      = { label: 'ادامه مطلب',        hasHover: true,  hasDisplay: true, selector: '.bs-blog-readmore', draftKey: 'blog_archive_readmore_style' };
GSE_TARGETS['blog-archive-readmore-icon'] = { label: 'آیکون ادامه مطلب',  hasHover: true,  hasDisplay: true, selector: '.bs-blog-readmore-icon', draftKey: 'blog_archive_readmore_icon_style' };
GSE_TARGETS['blog-archive-excerpt']       = { label: 'چکیده',             hasHover: false, hasDisplay: true, selector: '.bs-blog-excerpt', draftKey: 'blog_archive_excerpt_style' };
GSE_TARGETS['blog-archive-meta-container']= { label: 'کانتینر',           hasHover: false, hasDisplay: true, selector: '.bs-blog-meta', draftKey: 'blog_archive_meta_container_style' };
GSE_TARGETS['blog-archive-meta-avatar']   = { label: 'آواتار',            hasHover: false, hasDisplay: true, selector: '.bs-blog-meta-avatar', draftKey: 'blog_archive_meta_avatar_style' };
GSE_TARGETS['blog-archive-meta-title']    = { label: 'عنوان',             hasHover: false, hasDisplay: true, selector: '.bs-blog-meta-title', draftKey: 'blog_archive_meta_title_style' };
GSE_TARGETS['blog-archive-meta-date']     = { label: 'تاریخ',             hasHover: false, hasDisplay: true, selector: '.bs-blog-meta-date', draftKey: 'blog_archive_meta_date_style' };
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
// «پروژه‌ها ‹ استایل دهی آرشیو» (Capture276).
GSE_TARGETS['project-archive-container']     = { label: 'کانتینر',           hasHover: false, hasDisplay: true, selector: null, draftKey: 'project_archive_container_style' };
GSE_TARGETS['project-archive-posts']         = { label: 'نوشته‌ها',          hasHover: true,  hasDisplay: true, selector: null, draftKey: 'project_archive_posts_style' };
GSE_TARGETS['project-archive-icon']          = { label: 'آیکون',             hasHover: true,  hasDisplay: true, selector: null, draftKey: 'project_archive_icon_style' };
GSE_TARGETS['project-archive-image']         = { label: 'تصویر',             hasHover: true,  hasDisplay: true, selector: null, draftKey: 'project_archive_image_style' };
GSE_TARGETS['project-archive-title']         = { label: 'عنوان',             hasHover: true,  hasDisplay: true, selector: null, draftKey: 'project_archive_title_style' };
GSE_TARGETS['project-archive-meta']          = { label: 'متا',               hasHover: false, hasDisplay: true, selector: null, draftKey: 'project_archive_meta_style' };
GSE_TARGETS['project-archive-readmore']      = { label: 'ادامه مطلب',        hasHover: true,  hasDisplay: true, selector: null, draftKey: 'project_archive_readmore_style' };
GSE_TARGETS['project-archive-readmore-icon'] = { label: 'آیکون ادامه مطلب',  hasHover: true,  hasDisplay: true, selector: null, draftKey: 'project_archive_readmore_icon_style' };
GSE_TARGETS['project-archive-meta-avatar']   = { label: 'آواتار',            hasHover: false, hasDisplay: true, selector: null, draftKey: 'project_archive_meta_avatar_style' };
GSE_TARGETS['project-archive-meta-author']   = { label: 'نویسنده',           hasHover: false, hasDisplay: true, selector: null, draftKey: 'project_archive_meta_author_style' };
GSE_TARGETS['project-archive-meta-date']     = { label: 'تاریخ',             hasHover: false, hasDisplay: true, selector: null, draftKey: 'project_archive_meta_date_style' };
GSE_TARGETS['project-archive-excerpt']       = { label: 'چکیده',             hasHover: false, hasDisplay: true, selector: null, draftKey: 'project_archive_excerpt_style' };
// «پروژه‌ها ‹ طرح‌ها برای هر نوشته» — گروه اصلی (بدون هدر).
GSE_TARGETS['project-single-container']  = { label: 'کانتینر',    hasHover: false, hasDisplay: true, selector: null, draftKey: 'project_single_container_style' };
GSE_TARGETS['project-single-title']      = { label: 'عنوان',      hasHover: false, hasDisplay: true, selector: null, draftKey: 'project_single_title_style' };
GSE_TARGETS['project-single-date']       = { label: 'تاریخ',      hasHover: true,  hasDisplay: true, selector: null, draftKey: 'project_single_date_style' };
GSE_TARGETS['project-single-image']      = { label: 'تصویر',      hasHover: false, hasDisplay: true, selector: null, draftKey: 'project_single_image_style' };
GSE_TARGETS['project-single-meta']       = { label: 'متا',        hasHover: true,  hasDisplay: true, selector: null, draftKey: 'project_single_meta_style' };
GSE_TARGETS['project-single-meta-icon']  = { label: 'آیکون متا',  hasHover: false, hasDisplay: true, selector: null, draftKey: 'project_single_meta_icon_style' };
// «مطالب قبلی و بعدی».
GSE_TARGETS['project-single-nav-container'] = { label: 'کانتینر',      hasHover: false, hasDisplay: true, selector: null, draftKey: 'project_single_nav_container_style' };
GSE_TARGETS['project-single-nav-icons']     = { label: 'آیکون‌ها',     hasHover: true,  hasDisplay: true, selector: null, draftKey: 'project_single_nav_icons_style' };
GSE_TARGETS['project-single-nav-titles']    = { label: 'عنوان‌ها',     hasHover: true,  hasDisplay: true, selector: null, draftKey: 'project_single_nav_titles_style' };
GSE_TARGETS['project-single-nav-subtitle']  = { label: 'عنوان فرعی',   hasHover: false, hasDisplay: true, selector: null, draftKey: 'project_single_nav_subtitle_style' };
// «نوشته‌های مرتبط و دیدگاه‌ها».
GSE_TARGETS['project-single-related-container']       = { label: 'کانتینر',       hasHover: false, hasDisplay: true, selector: null, draftKey: 'project_single_related_container_style' };
GSE_TARGETS['project-single-related-title']           = { label: 'عنوان',         hasHover: false, hasDisplay: true, selector: null, draftKey: 'project_single_related_title_style' };
GSE_TARGETS['project-single-related-heading-shape-1'] = { label: 'شکل عنوان ۱',   hasHover: false, hasDisplay: true, selector: null, draftKey: 'project_single_related_heading_shape_1_style' };
GSE_TARGETS['project-single-related-heading-shape-2'] = { label: 'شکل عنوان ۲',   hasHover: false, hasDisplay: true, selector: null, draftKey: 'project_single_related_heading_shape_2_style' };
GSE_TARGETS['project-single-related-posts']           = { label: 'نوشته‌ها',      hasHover: true,  hasDisplay: true, selector: null, draftKey: 'project_single_related_posts_style' };
GSE_TARGETS['project-single-related-images']          = { label: 'تصاویر',       hasHover: true,  hasDisplay: true, selector: null, draftKey: 'project_single_related_images_style' };
GSE_TARGETS['project-single-related-titles']          = { label: 'عنوان‌ها',      hasHover: true,  hasDisplay: true, selector: null, draftKey: 'project_single_related_titles_style' };
GSE_TARGETS['project-single-related-meta']            = { label: 'متا',          hasHover: false, hasDisplay: true, selector: null, draftKey: 'project_single_related_meta_style' };
GSE_TARGETS['project-single-related-meta-links']      = { label: 'لینک‌های متا',  hasHover: true,  hasDisplay: true, selector: null, draftKey: 'project_single_related_meta_links_style' };
GSE_TARGETS['project-single-comments']                = { label: 'دیدگاه‌ها',     hasHover: false, hasDisplay: true, selector: null, draftKey: 'project_single_comments_style' };
// «فروشگاه ‹ استایل دهی آرشیوی» (Capture ۱۴۴) — عیناً همون معماری
// «وبلاگ/پروژه‌ها ‹ استایل دهی آرشیو» (پاپ‌آپ عمومی GSE، فقط UI+ذخیره
// فعلاً، selector:null چون رندر واقعی محصولات این قالب هنوز ساخته نشده).
GSE_TARGETS['shop-archive-products']            = { label: 'محصولات',              hasHover: true,  hasDisplay: true, selector: '.bs-arch-product', draftKey: 'shop_archive_products_style' };
GSE_TARGETS['shop-archive-container']           = { label: 'کانتینر',              hasHover: false, hasDisplay: true, selector: '.bs-arch-container', draftKey: 'shop_archive_container_style' };
GSE_TARGETS['shop-archive-title']               = { label: 'عنوان',                hasHover: true,  hasDisplay: true, selector: '.bs-arch-title', draftKey: 'shop_archive_title_style' };
GSE_TARGETS['shop-archive-image']               = { label: 'تصویر',                hasHover: true,  hasDisplay: true, selector: '.bs-arch-image', draftKey: 'shop_archive_image_style' };
GSE_TARGETS['shop-archive-sale-badge']          = { label: 'نشان حراجی',           hasHover: true,  hasDisplay: true, selector: '.bs-arch-sale-badge', draftKey: 'shop_archive_sale_badge_style' };
GSE_TARGETS['shop-archive-category']            = { label: 'دسته‌بندی',             hasHover: false, hasDisplay: true, selector: '.bs-arch-category', draftKey: 'shop_archive_category_style' };
GSE_TARGETS['shop-archive-short-description']   = { label: 'توضیحات کوتاه',        hasHover: false, hasDisplay: true, selector: '.bs-arch-short-desc', draftKey: 'shop_archive_short_description_style' };
GSE_TARGETS['shop-archive-new-badge']           = { label: 'نشان جدید',            hasHover: true,  hasDisplay: true, selector: '.bs-arch-new-badge', draftKey: 'shop_archive_new_badge_style' };
GSE_TARGETS['shop-archive-price']               = { label: 'قیمت',                 hasHover: false, hasDisplay: true, selector: '.bs-arch-price', draftKey: 'shop_archive_price_style' };
GSE_TARGETS['shop-archive-rating']              = { label: 'ستاره‌ها',              hasHover: true,  hasDisplay: true, selector: '.bs-arch-rating', draftKey: 'shop_archive_rating_style' };
GSE_TARGETS['shop-archive-add-to-cart']         = { label: 'افزودن به سبد',        hasHover: true,  hasDisplay: true, selector: '.bs-arch-add', draftKey: 'shop_archive_add_to_cart_style' };
GSE_TARGETS['shop-archive-sale-price']          = { label: 'قیمت - حراج',          hasHover: false, hasDisplay: true, selector: '.bs-arch-sale-price', draftKey: 'shop_archive_sale_price_style' };
GSE_TARGETS['shop-archive-view-toggle']         = { label: 'تغییر نمایش به حالت شبکه‌ای', hasHover: true,  hasDisplay: true, selector: '.bs-arch-view-toggle', draftKey: 'shop_archive_view_toggle_style' };
GSE_TARGETS['shop-archive-result-count']        = { label: 'تعداد نتایج',          hasHover: false, hasDisplay: true, selector: '.bs-arch-result-count', draftKey: 'shop_archive_result_count_style' };
GSE_TARGETS['shop-archive-wishlist']            = { label: 'علاقمندی‌ها',           hasHover: true,  hasDisplay: true, selector: '.bs-arch-wishlist', draftKey: 'shop_archive_wishlist_style' };
GSE_TARGETS['shop-archive-icons']               = { label: 'آیکون‌ها',              hasHover: true,  hasDisplay: true, selector: '.bs-arch-icon', draftKey: 'shop_archive_icons_style' };
GSE_TARGETS['shop-archive-quickview']           = { label: 'نمایش سریع',           hasHover: true,  hasDisplay: true, selector: '.bs-arch-quickview', draftKey: 'shop_archive_quickview_style' };
GSE_TARGETS['shop-archive-compare']             = { label: 'مقایسه',               hasHover: true,  hasDisplay: true, selector: '.bs-arch-compare', draftKey: 'shop_archive_compare_style' };
GSE_TARGETS['shop-archive-category-bar-icon']   = { label: 'آیکون نوار دسته‌بندی',  hasHover: true,  hasDisplay: true, selector: '.bs-arch-catbar-icon', draftKey: 'shop_archive_category_bar_icon_style' };
GSE_TARGETS['shop-archive-category-bar-items']  = { label: 'موارد نوار دسته‌بندی',  hasHover: true,  hasDisplay: true, selector: '.bs-arch-catbar-item', draftKey: 'shop_archive_category_bar_items_style' };
GSE_TARGETS['shop-archive-sale-animation']      = { label: 'متحرک فروش',           hasHover: false, hasDisplay: true, selector: '.bs-arch-sale-anim', draftKey: 'shop_archive_sale_animation_style' };
GSE_TARGETS['shop-archive-popup']               = { label: 'پاپ آپ',               hasHover: false, hasDisplay: true, selector: '.bs-arch-popup', draftKey: 'shop_archive_popup_style' };
GSE_TARGETS['shop-archive-cart-mini-popup']     = { label: 'سبد خرید کوچک پاپ‌آپ',  hasHover: false, hasDisplay: true, selector: '.bs-arch-cart-mini', draftKey: 'shop_archive_cart_mini_popup_style' };
GSE_TARGETS['shop-archive-cart-notice']         = { label: 'اعلان سبد خرید',       hasHover: false, hasDisplay: true, selector: '.bs-arch-cart-notice', draftKey: 'shop_archive_cart_notice_style' };
// «فروشگاه ‹ طرح‌ها برای هر نوشته» — عیناً همون معماری «فروشگاه ‹
// استایل دهی آرشیوی» (پاپ‌آپ عمومی GSE، فقط UI+ذخیره فعلاً)؛ کلیدهای
// کاملاً مستقل از shop-archive-* با اینکه بعضی مفاهیم (کانتینر/عنوان/
// تصویر/قیمت/مقایسه/علاقمندی‌ها) تکراری‌ان — طبق قانون «دو کانتینر
// هم‌نام، دو subKey متفاوت».
GSE_TARGETS['shop-single-inner-column']       = { label: 'ستون داخلی',      hasHover: false, hasDisplay: true, selector: '.bs-single-info', draftKey: 'shop_single_inner_column_style' };
GSE_TARGETS['shop-single-style-container']    = { label: 'کانتینر',         hasHover: false, hasDisplay: true, selector: '.bs-single-container', draftKey: 'shop_single_style_container_style' };
GSE_TARGETS['shop-single-style-title']        = { label: 'عنوان',           hasHover: true,  hasDisplay: true, selector: '.bs-single-title', draftKey: 'shop_single_style_title_style' };
GSE_TARGETS['shop-single-style-image']        = { label: 'تصویر',           hasHover: true,  hasDisplay: true, selector: '.bs-single-image', draftKey: 'shop_single_style_image_style' };
GSE_TARGETS['shop-single-sale-price']         = { label: 'قیمت - حراج',     hasHover: false, hasDisplay: true, selector: '.bs-single-sale-price', draftKey: 'shop_single_sale_price_style' };
GSE_TARGETS['shop-single-style-price']        = { label: 'قیمت',            hasHover: false, hasDisplay: true, selector: '.bs-single-price', draftKey: 'shop_single_style_price_style' };
GSE_TARGETS['shop-single-style-add-to-cart']  = { label: 'افزودن به سبد',   hasHover: true,  hasDisplay: true, selector: '.bs-single-add-to-cart', draftKey: 'shop_single_style_add_to_cart_style' };
GSE_TARGETS['shop-single-variations']         = { label: 'متغیرها',         hasHover: true,  hasDisplay: true, selector: '.bs-single-variations', draftKey: 'shop_single_variations_style' };
GSE_TARGETS['shop-single-meta-links']         = { label: 'لینک های متا',    hasHover: true,  hasDisplay: true, selector: '.bs-single-meta a', draftKey: 'shop_single_meta_links_style' };
GSE_TARGETS['shop-single-right-text']         = { label: 'متن راست',        hasHover: false, hasDisplay: true, selector: '.bs-single-right-text', draftKey: 'shop_single_right_text_style' };
GSE_TARGETS['shop-single-positive']           = { label: 'مثبت',            hasHover: false, hasDisplay: true, selector: '.bs-single-positive', draftKey: 'shop_single_positive_style' };
GSE_TARGETS['shop-single-negative']           = { label: 'منفی',            hasHover: false, hasDisplay: true, selector: '.bs-single-negative', draftKey: 'shop_single_negative_style' };
GSE_TARGETS['shop-single-quantity-input']     = { label: 'ورودی تعداد',     hasHover: false, hasDisplay: true, selector: '.bs-single-qty', draftKey: 'shop_single_quantity_input_style' };
GSE_TARGETS['shop-single-style-compare']      = { label: 'مقایسه',          hasHover: true,  hasDisplay: true, selector: '.bs-single-compare', draftKey: 'shop_single_style_compare_style' };
GSE_TARGETS['shop-single-style-wishlist']     = { label: 'علاقمندی ها',     hasHover: true,  hasDisplay: true, selector: '.bs-single-wishlist', draftKey: 'shop_single_style_wishlist_style' };
GSE_TARGETS['shop-single-tabs-active']        = { label: 'زبانه فعال',      hasHover: false, hasDisplay: true, selector: '.bs-single-tabs .nav-link.active', draftKey: 'shop_single_tabs_active_style' };
GSE_TARGETS['shop-single-tabs']               = { label: 'زبانه ها',        hasHover: true,  hasDisplay: true, selector: '.bs-single-tabs .nav-link', draftKey: 'shop_single_tabs_style' };
GSE_TARGETS['shop-single-tab-content']        = { label: 'محتوا زبانه',     hasHover: false, hasDisplay: true, selector: '.bs-single-tab-content', draftKey: 'shop_single_tab_content_style' };
GSE_TARGETS['shop-single-sticky-add-to-cart'] = { label: 'افزودن به سبد خرید', hasHover: true, hasDisplay: true, selector: '.bs-single-sticky-cart', draftKey: 'shop_single_sticky_add_to_cart_style' };
// «فروشگاه ‹ صفحه حساب کاربری» — عیناً همون معماری، کلیدهای مستقل.
GSE_TARGETS['shop-account-content']    = { label: 'محتوا',          hasHover: false, hasDisplay: true, selector: '.bs-account-content', draftKey: 'shop_account_content_style' };
GSE_TARGETS['shop-account-container']  = { label: 'کانتینر',        hasHover: false, hasDisplay: true, selector: '.bs-account-container', draftKey: 'shop_account_container_style' };
GSE_TARGETS['shop-account-user-info']  = { label: 'اطلاعات کاربر',  hasHover: false, hasDisplay: true, selector: '.bs-account-userinfo', draftKey: 'shop_account_user_info_style' };
GSE_TARGETS['shop-account-pagination'] = { label: 'صفحه‌بندی',      hasHover: true,  hasDisplay: true, selector: '.bs-account-content .page-link', draftKey: 'shop_account_pagination_style' };
GSE_TARGETS['shop-account-menus']      = { label: 'منوها',          hasHover: true,  hasDisplay: true, selector: '.bs-account-menu .list-group-item', draftKey: 'shop_account_menus_style' };
// «فروشگاه ‹ طرح دهی بیشتر» — عیناً همون معماری، کلیدهای مستقل.
GSE_TARGETS['shop-more-messages-icon']  = { label: 'آیکون پیام‌ها',      hasHover: true,  hasDisplay: true, selector: '.bs-msg-icon', draftKey: 'shop_more_messages_icon_style' };
GSE_TARGETS['shop-more-message']        = { label: 'پیغام',              hasHover: false, hasDisplay: true, selector: '.bs-msg', draftKey: 'shop_more_message_style' };
GSE_TARGETS['shop-more-cart-remove']    = { label: 'حذف از سبد خرید',    hasHover: true,  hasDisplay: true, selector: '.bs-cart-remove', draftKey: 'shop_more_cart_remove_style' };
GSE_TARGETS['shop-more-payment-coupon'] = { label: 'کوپن پرداخت',        hasHover: false, hasDisplay: true, selector: '.bs-pay-coupon', draftKey: 'shop_more_payment_coupon_style' };
GSE_TARGETS['shop-more-cart-images']    = { label: 'تصاویر سبد خرید',    hasHover: true,  hasDisplay: true, selector: '.bs-cart-img', draftKey: 'shop_more_cart_images_style' };
GSE_TARGETS['shop-account-icons']      = { label: 'آیکون‌ها',        hasHover: true,  hasDisplay: true, selector: '.bs-account-icon', draftKey: 'shop_account_icons_style' };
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
    // «فروشگاه ‹ تسویه‌حساب/سبد» — مراحل/تلفن/فیلدهای اجباری/قوانین/برچسب دکمه/محصولات مرتبط سبد (پیش‌نمایش زنده)
    function sendShopCheckoutPreview() {
        sendPreview('shop_checkout', {
            steps: draft.shop_archive_checkout_steps,
            phone: draft.shop_checkout_field_phone,
            company: draft.shop_checkout_field_company,
            address2: draft.shop_checkout_field_address2,
            highlight: draft.shop_checkout_highlight_required,
            termsText: draft.shop_checkout_terms_text,
            privacyText: draft.shop_checkout_privacy_text,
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
    // «وبلاگ ‹ تنظیمات بایگانی» — عنوان/نوارکناری/تعداد/چکیده/ادامه مطلب/آیکون‌ها (پیش‌نمایش زنده)
    function sendBlogArchivePreview() {
        sendPreview('blog_archive', {
            titleType: draft.blog_archive_title_type,
            titleImage: draft.blog_archive_title_image,
            titleShortcode: draft.blog_archive_title_shortcode,
            titlePage: draft.blog_archive_title_page,
            sidebar: draft.blog_archive_sidebar,
            perPage: draft.blog_archive_posts_per_page,
            placeholder: draft.blog_archive_placeholder_enabled,
            excerptBy: draft.blog_archive_excerpt_by,
            excerptLen: draft.blog_archive_excerpt_length,
            readmoreText: draft.blog_archive_readmore_text,
            readmoreIcon: draft.blog_archive_readmore_icon,
            hoverIcon: draft.blog_archive_hover_icon,
        });
    }
    // «وبلاگ ‹ تنظیمات برای هر نوشته» — نوارکناری/ویژگی‌ها/نوشته‌های مرتبط (پیش‌نمایش زنده)
    function sendBlogSinglePreview() {
        sendPreview('blog_single', {
            sidebar: draft.blog_single_sidebar,
            features: draft.blog_single_features,
            relCols: draft.blog_single_related_columns,
            relTitle: draft.blog_single_related_title,
        });
    }
    // «وبلاگ ‹ صفحه جستجو» — پیشوند عنوان/نوارکناری (پیش‌نمایش زنده؛ ترتیب و تعداد نیاز به کوئری دارند، بعد از «انتشار» اعمال می‌شوند)
    function sendBlogSearchPreview() {
        sendPreview('blog_search', { sidebar: draft.blog_search_sidebar, prefix: draft.blog_search_title_prefix });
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
        header_sticky_side: window.pbcInitialHeaderStickySide || 'disabled',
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
        header_logo_override: document.getElementById('pbcHeaderLogoUrl').value,
        header_logo_alt_image: document.getElementById('pbcHeaderLogoAltUrl').value,
        header_logo_shape_effect_enabled: document.getElementById('pbcHeaderLogoShapeEnabled').checked,
        header_logo_shape_resize: document.getElementById('pbcHeaderLogoShapeResize').value,
        header_logo_shape_tayesh: document.getElementById('pbcHeaderLogoShapeTayesh').value,
        header_pattern_select: document.getElementById('pbcHeaderPatternSelect').value,
        header_pattern_tablet_mobile: document.getElementById('pbcHeaderPatternTabletMobile').value,
        footer_pattern_select: document.getElementById('pbcFooterPatternSelect').value,
        footer_pattern_tablet_mobile: document.getElementById('pbcFooterPatternTabletMobile').value,
        header_sticky_enabled: document.getElementById('pbcHeaderStickyEnabled').checked,
        header_sticky_smart: document.getElementById('pbcHeaderStickySmart').checked,
        header_sticky_custom_select: document.getElementById('pbcHeaderStickyCustomSelect').value,
        sticky_page_type: document.getElementById('pbcStickyPageType').value,
        sticky_page_smart_enabled: document.getElementById('pbcStickyPageSmartEnabled').classList.contains('is-active'),
        sticky_page_mobile_type: document.getElementById('pbcStickyPageMobileType').value,
        mobile_header_before: document.getElementById('pbcMobileHeaderBefore').value,
        mobile_header_after: document.getElementById('pbcMobileHeaderAfter').value,
        mobile_above_search_form_enabled: document.getElementById('pbcMobileAboveSearchFormEnabled').classList.contains('is-active'),
        mobile_above_account_enabled: document.getElementById('pbcMobileAboveAccountEnabled').classList.contains('is-active'),
        mobile_below_social_enabled: document.getElementById('pbcMobileBelowSocialEnabled').classList.contains('is-active'),
        mobile_below_color_mode: document.getElementById('pbcMobileBelowColorMode').value,
        mobile_below_custom_text: document.getElementById('pbcMobileBelowCustomText').value,
        menu_hover_bg_overlay_enabled: document.getElementById('pbcMenuHoverBgOverlayEnabled').classList.contains('is-active'),
        menu_hover_opacity_enabled: document.getElementById('pbcMenuHoverOpacityEnabled').classList.contains('is-active'),
        menu_hover_effect: document.getElementById('pbcMenuHoverEffect').value,
        menu_dropdown_effect: document.getElementById('pbcMenuDropdownEffect').value,
        menu_inner_effect: document.getElementById('pbcMenuInnerEffect').value,
        header_extra_dashboard_select: document.getElementById('pbcHeaderExtraDashboardSelect').value,
        header_banner_select: document.getElementById('pbcHeaderBannerSelect').value,
        header_banner_content: document.getElementById('pbcHeaderBannerContent').value,
        header_banner_always_show: document.getElementById('pbcHeaderBannerAlwaysShow').classList.contains('is-active'),
        header_banner_icon: document.getElementById('pbcHeaderBannerIconPick').dataset.icon || '',
        mobile_nav_enabled: document.getElementById('pbcMobileNavEnabled').classList.contains('is-active'),
        mobile_nav_items: [],
        mobile_nav_items_title_mode: document.getElementById('pbcMobileNavItemsTitleMode').value,
        mobile_nav_active_style_enabled: document.getElementById('pbcMobileNavActiveStyleEnabled').classList.contains('is-active'),
        mobile_nav_expand_enabled: document.getElementById('pbcMobileNavExpandEnabled').classList.contains('is-active'),
        mobile_nav_expand_icon: document.getElementById('pbcMobileNavExpandIconPick').dataset.icon || '',
        mobile_nav_expand_icon_position: document.getElementById('pbcMobileNavExpandIconPosition').value,
        mobile_nav_expand_icon_size: window.pbcInitialMobileNavExpandIconSize,
        mobile_nav_inner_menus: [],
        title_breadcrumb_header_position: window.pbcInitialTitleHeaderPos || 'default',
        title_breadcrumb_type: window.pbcInitialTitleType || 'default',
        title_breadcrumb_location: document.getElementById('pbcTitleLocation').value,
        title_breadcrumb_hide: document.getElementById('pbcTitleHideBreadcrumb').classList.contains('is-active'),
        title_breadcrumb_home_type: document.getElementById('pbcTitleHomeType').value,
        title_breadcrumb_home_icon: document.getElementById('pbcTitleHomeIconPick').dataset.icon || '',
        title_breadcrumb_separator_icon: document.getElementById('pbcTitleSeparatorIconPick').dataset.icon || '',
        title_breadcrumb_particles_enabled: document.getElementById('pbcTitleParticlesEnabled').classList.contains('is-active'),
        title_breadcrumb_particles_color: window.pbcInitialTitleParticlesColor || '',
        title_breadcrumb_particles_shape: document.getElementById('pbcTitleParticlesShape').value,
        title_breadcrumb_particles_size_min: +document.getElementById('pbcTitleParticlesSizeMin').value,
        title_breadcrumb_particles_size_max: +document.getElementById('pbcTitleParticlesSizeMax').value,
        title_breadcrumb_particles_density: +document.getElementById('pbcTitleParticlesDensityNum').value,
        title_breadcrumb_particles_speed: +document.getElementById('pbcTitleParticlesSpeedNum').value,
        title_breadcrumb_particles_opacity: +document.getElementById('pbcTitleParticlesOpacityNum').value,
        title_breadcrumb_divider: window.pbcInitialTitleDivider || 'disabled',
        title_breadcrumb_divider_transform: document.getElementById('pbcTitleDividerTransform').value,
        title_breadcrumb_divider_width: window.pbcInitialTitleDividerWidth || 100,
        title_breadcrumb_divider_height: window.pbcInitialTitleDividerHeight || 100,
        title_breadcrumb_divider_height_tablet: window.pbcInitialTitleDividerHeightTablet || 100,
        title_breadcrumb_divider_height_mobile: window.pbcInitialTitleDividerHeightMobile || 100,
        title_breadcrumb_divider_color_1: window.pbcInitialTitleDividerColor1 || '',
        title_breadcrumb_divider_color_2: window.pbcInitialTitleDividerColor2 || '',
        title_breadcrumb_divider_color_3: window.pbcInitialTitleDividerColor3 || '',
        title_breadcrumb_divider_gap_enabled: document.getElementById('pbcTitleDividerGapEnabled').classList.contains('is-active'),
        title_breadcrumb_divider_priority_top: document.getElementById('pbcTitleDividerPriorityTop').classList.contains('is-active'),
        footer_divider: window.pbcInitialFooterDivider || 'disabled',
        footer_divider_transform: document.getElementById('pbcFooterDividerTransform').value,
        footer_divider_width: window.pbcInitialFooterDividerWidth || 100,
        footer_divider_height: window.pbcInitialFooterDividerHeight || 100,
        footer_divider_height_tablet: window.pbcInitialFooterDividerHeightTablet || 100,
        footer_divider_height_mobile: window.pbcInitialFooterDividerHeightMobile || 100,
        footer_divider_color_1: window.pbcInitialFooterDividerColor1 || '',
        footer_divider_color_2: window.pbcInitialFooterDividerColor2 || '',
        footer_divider_color_3: window.pbcInitialFooterDividerColor3 || '',
        footer_divider_gap_enabled: document.getElementById('pbcFooterDividerGapEnabled').classList.contains('is-active'),
        footer_divider_priority_top: document.getElementById('pbcFooterDividerPriorityTop').classList.contains('is-active'),
        footer_widgets_columns: document.getElementById('pbcFooterWidgetsColumns').value,
        footer_widgets_particles_enabled: document.getElementById('pbcFooterWidgetsParticlesEnabled').classList.contains('is-active'),
        footer_widgets_particles_color: window.pbcInitialFooterWidgetsParticlesColor || '',
        footer_widgets_particles_shape: document.getElementById('pbcFooterWidgetsParticlesShape').value,
        footer_widgets_particles_size_min: +document.getElementById('pbcFooterWidgetsParticlesSizeMin').value,
        footer_widgets_particles_size_max: +document.getElementById('pbcFooterWidgetsParticlesSizeMax').value,
        footer_widgets_particles_density: +document.getElementById('pbcFooterWidgetsParticlesDensityNum').value,
        footer_widgets_particles_speed: +document.getElementById('pbcFooterWidgetsParticlesSpeedNum').value,
        footer_widgets_particles_opacity: +document.getElementById('pbcFooterWidgetsParticlesOpacityNum').value,
        footer_extra_enabled: document.getElementById('pbcFooterExtraEnabled').classList.contains('is-active'),
        footer_extra_back_to_top_icon: document.getElementById('pbcFooterExtraBackToTopIconPick').dataset.icon || '',
        footer_extra_quick_contact_select: document.getElementById('pbcFooterExtraQuickContactSelect').value,
        footer_extra_direct_link: document.getElementById('pbcFooterExtraDirectLink').value,
        footer_extra_contact_icon: document.getElementById('pbcFooterExtraContactIconPick').dataset.icon || '',
        blog_archive_title_type: window.pbcInitialBlogTitleType || 'default',
        blog_archive_sidebar: window.pbcInitialBlogSidebar || 'default',
        blog_archive_title_image: document.getElementById('pbcBlogTitleImageUrl').value,
        blog_archive_title_shortcode: document.getElementById('pbcBlogTitleShortcode').value,
        blog_archive_title_page: document.getElementById('pbcBlogTitlePage').value,
        blog_archive_pattern: window.pbcInitialBlogPattern || '',
        blog_archive_description_after: document.getElementById('pbcBlogDescriptionAfter').classList.contains('is-active'),
        blog_archive_placeholder_enabled: document.getElementById('pbcBlogPlaceholderEnabled').classList.contains('is-active'),
        blog_archive_dual_image_height: document.getElementById('pbcBlogDualImageHeight').classList.contains('is-active'),
        blog_archive_image_size: document.getElementById('pbcBlogImageSize').value,
        blog_archive_posts_per_page: +document.getElementById('pbcBlogPostsPerPageNum').value,
        blog_archive_excerpt_by: document.getElementById('pbcBlogExcerptBy').value,
        blog_archive_excerpt_length: +document.getElementById('pbcBlogExcerptLengthNum').value,
        blog_archive_readmore_text: document.getElementById('pbcBlogReadmoreText').value,
        blog_archive_readmore_icon: document.getElementById('pbcBlogReadmoreIconPick').dataset.icon || '',
        blog_archive_hover_icon: document.getElementById('pbcBlogHoverIconPick').dataset.icon || '',
        blog_single_sidebar: window.pbcInitialBlogSingleSidebar || 'default',
        blog_single_features: Array.from(document.querySelectorAll('[data-blog-single-feature]:checked')).map(el => el.dataset.blogSingleFeature),
        blog_single_title_meta_enabled: document.getElementById('pbcBlogSingleTitleMetaEnabled').classList.contains('is-active'),
        blog_single_meta_block_enabled: document.getElementById('pbcBlogSingleMetaBlockEnabled').classList.contains('is-active'),
        blog_single_related_columns: window.pbcInitialBlogSingleRelatedColumns || '3',
        blog_single_related_image_size: document.getElementById('pbcBlogSingleRelatedImageSize').value,
        blog_single_related_title: document.getElementById('pbcBlogSingleRelatedTitle').value,
        blog_search_sidebar: window.pbcInitialBlogSearchSidebar || 'default',
        blog_search_title_prefix: document.getElementById('pbcBlogSearchTitlePrefix').value,
        blog_search_post_types: document.getElementById('pbcBlogSearchPostTypes').value,
        blog_search_posts_per_page: +document.getElementById('pbcBlogSearchPostsPerPageNum').value,
        blog_search_sort_order: document.getElementById('pbcBlogSearchSortOrder').value,
        blog_search_sort_by: document.getElementById('pbcBlogSearchSortBy').value,
        project_module_disabled: document.getElementById('pbcProjectModuleDisabled').classList.contains('is-active'),
        project_slug: document.getElementById('pbcProjectSlug').value,
        project_archive_title: document.getElementById('pbcProjectArchiveTitle').value,
        project_category_slug: document.getElementById('pbcProjectCategorySlug').value,
        project_category_title: document.getElementById('pbcProjectCategoryTitle').value,
        project_tag_slug: document.getElementById('pbcProjectTagSlug').value,
        project_tag_title: document.getElementById('pbcProjectTagTitle').value,
        project_title_type: window.pbcInitialProjectTitleType || 'default',
        project_sidebar: window.pbcInitialProjectSidebar || 'default',
        project_pattern: window.pbcInitialProjectPattern || '',
        project_archive_description: document.getElementById('pbcProjectArchiveDescription').value,
        project_placeholder_enabled: document.getElementById('pbcProjectPlaceholderEnabled').classList.contains('is-active'),
        project_dual_image_height: document.getElementById('pbcProjectDualImageHeight').classList.contains('is-active'),
        project_posts_per_page: +document.getElementById('pbcProjectPostsPerPageNum').value,
        project_order: document.getElementById('pbcProjectOrder').value,
        project_orderby: document.getElementById('pbcProjectOrderby').value,
        project_excerpt_length: +document.getElementById('pbcProjectExcerptLengthNum').value,
        project_excerpt_by: document.getElementById('pbcProjectExcerptBy').value,
        project_readmore_text: document.getElementById('pbcProjectReadmoreText').value,
        project_readmore_icon: document.getElementById('pbcProjectReadmoreIconPick').dataset.icon || '',
        project_hover_icon: document.getElementById('pbcProjectHoverIconPick').dataset.icon || '',
        project_single_sidebar: window.pbcInitialProjectSingleSidebar || 'default',
        project_single_features: Array.from(document.querySelectorAll('[data-project-single-feature]:checked')).map(el => el.dataset.projectSingleFeature),
        project_single_title_meta_enabled: document.getElementById('pbcProjectSingleTitleMetaEnabled').classList.contains('is-active'),
        project_single_meta_block_enabled: document.getElementById('pbcProjectSingleMetaBlockEnabled').classList.contains('is-active'),
        project_single_related_columns: window.pbcInitialProjectSingleRelatedColumns || '3',
        project_single_related_title: document.getElementById('pbcProjectSingleRelatedTitle').value,
        project_single_style_enabled: document.getElementById('pbcProjectSingleStyleEnabled').classList.contains('is-active'),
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
        header_social_networks: [],
        header_social_hover_effect: document.getElementById('pbcSocialHoverEffect').value,
        header_social_color_mode: document.getElementById('pbcSocialColorMode').value,
        header_social_hint_position: document.getElementById('pbcSocialHintPosition').value,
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
        sendBlogArchivePreview();
        sendBlogSinglePreview();
        sendBlogSearchPreview();
        sendPreview('custom_css', draft.custom_css);
        sendPreview('layout_mode', draft.layout_mode);
        sendPreview('header_logo_override', draft.header_logo_override);
        sendPreview('header_logo_alt_image', draft.header_logo_alt_image);
        sendPreview('custom_codes_css', draft.custom_codes_css);
        sendPreview('page_404_description', draft.page_404_description);
        sendPreview('page_404_button_text', draft.page_404_button_text);
        sendPreview('topbar_left', draft.header_topbar_left);
        sendPreview('topbar_center', draft.header_topbar_center);
        sendPreview('topbar_right', draft.header_topbar_right);
        sendShopArchivePreview();
        sendShopSinglePreview();
        sendShopCheckoutPreview();
        sendShopImagesPreview();
        sendShopNoticePreview();
        Object.entries(GSE_TARGETS).forEach(([key, cfg]) => {
            if (cfg.selector !== null) sendPreview('gse_style', { key: cfg.draftKey, data: gse.dataByTarget[key] });
        });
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

    /* ═════════════════════ پاپ‌آپ «استایل کلی سایت» — رندر + سیم‌کشی ═════════════════════
       چون این صفحه Alpine ندارد (تصمیم معماری ثبت‌شده‌ی بالای همین فایل)،
       به‌جای reactivity خودکار، هر تغییر state با gseRender() کل UI رو از
       نو با مقادیر واقعی پر می‌کنه — دقیقاً همون کاری که Alpine خودش پشت
       صحنه انجام می‌داد، فقط این‌جا صریح/دستی. */
    const gseOverlay = document.getElementById('gseOverlay');
    const gseCard = document.getElementById('gseCard');
    makeDraggable(document.getElementById('gseHeader'), gseCard);

    function gseSwatchStyle(el, value) {
        el.style.backgroundColor = value || 'transparent';
        el.style.backgroundImage = value ? 'none' : '';
    }

    function gseRender() {
        // فیلدهای متن/عدد/textarea ساده
        gseCard.querySelectorAll('[data-gse-field]').forEach(el => {
            const v = gseGet(el.dataset.gseField);
            el.value = (v === undefined || v === null) ? '' : v;
        });
        gseCard.querySelectorAll('[data-gse-select]').forEach(el => {
            el.value = gseGet(el.dataset.gseSelect) || '';
        });
        gseCard.querySelectorAll('[data-gse-checkbox]').forEach(el => {
            el.checked = !!gseGet(el.dataset.gseCheckbox);
        });
        // فیلدهای {value,unit} — عدد+اسلایدر مشترک
        gseCard.querySelectorAll('[data-gse-size-num]').forEach(el => {
            const sz = gseGet(el.dataset.gseSizeNum) || { value: '' };
            el.value = sz.value === undefined || sz.value === null ? '' : sz.value;
        });
        gseCard.querySelectorAll('[data-gse-size-range]').forEach(el => {
            const sz = gseGet(el.dataset.gseSizeRange) || { value: '' };
            el.value = sz.value || 0;
        });
        // فیلدهای عددی ساده (سایه: x/y/blur/spread — بدون unit)
        gseCard.querySelectorAll('[data-gse-plain]').forEach(el => {
            const v = gseGet(el.dataset.gsePlain);
            el.value = (v === '' || v === undefined || v === null) ? '' : v;
        });
        gseCard.querySelectorAll('[data-gse-plain-range]').forEach(el => {
            el.value = gseGet(el.dataset.gsePlainRange) || 0;
        });
        // باکس‌های رنگ
        gseCard.querySelectorAll('[data-gse-color]').forEach(el => {
            gseSwatchStyle(el, gseGet(el.dataset.gseColor));
        });
        // دکمه‌های btn-group (تراز/سبک‌فونت/تبدیل‌حروف)
        gseCard.querySelectorAll('[data-gse-btn]').forEach(el => {
            const cur = gseGet(el.dataset.gseBtn);
            el.classList.toggle('active', (cur || '') === (el.dataset.gseVal || ''));
        });
        // ردیف‌های فاصله (پدینگ/مارجین)
        gseCard.querySelectorAll('[data-gse-spacing]').forEach(row => {
            const box = gseGet('spacing.' + row.dataset.gseSpacing) || {};
            row.querySelectorAll('[data-gse-spacing-side]').forEach(el => {
                const side = el.dataset.gseSpacingSide;
                el.value = (box[side] === '' || box[side] === undefined || box[side] === null) ? '' : box[side];
            });
            row.querySelectorAll('[data-gse-spacing-range-side]').forEach(el => {
                const side = el.dataset.gseSpacingRangeSide;
                el.value = box[side] || 0;
            });
            const linkBtn = row.querySelector('[data-gse-spacing-link]');
            if (linkBtn) linkBtn.classList.toggle('active', !!box.linked);
        });
        // سوییچر ریسپانسیو
        gseCard.parentElement.querySelectorAll('[data-gse-bp]').forEach(el => {
            el.classList.toggle('active', el.dataset.gseBp === gse.breakpoint);
        });
        // سوییچر عادی/هاور (فقط برای هدف‌هایی که hasHover دارن نمایان است)
        gseCard.parentElement.querySelectorAll('[data-gse-state-btn]').forEach(el => {
            el.classList.toggle('active', el.dataset.gseStateBtn === gse.state);
        });
        // «پاپ‌آپ ID» — پیش‌نمایش آیکون دلخواه (رشته‌ی کلاس فونت‌اوسام
        // ذخیره‌شده در `customIcon`، نه یک data-gse-* عمومی، چون این تنها
        // فیلد آیکونیِ کل سیستم GSE هست).
        const idIconBtn = document.getElementById('gseIdCustomIconBtn');
        if (idIconBtn) {
            const iconCls = gseGet('customIcon') || '';
            idIconBtn.innerHTML = iconCls ? '<i class="' + iconCls + '"></i>' : '<i class="fa-regular fa-image"></i>';
        }
    }

    // ── رنگ‌ها (استفاده‌ی دوباره از colorPicker singleton، با opaque=false
    //    چون سایه/گرادیانت این پاپ‌آپ برخلاف رنگ اصلی/دوم قالب می‌تونن
    //    شفافیت هم داشته باشن) ──
    gseCard.querySelectorAll('[data-gse-color]').forEach(swatchEl => {
        swatchEl.addEventListener('click', () => {
            const path = swatchEl.dataset.gseColor;
            colorPicker.open(swatchEl, gseGet(path) || '', false, (val) => {
                gseSet(path, val);
                gseSwatchStyle(swatchEl, val);
            });
        });
    });

    // ── فیلدهای متن/عدد/textarea ساده ──
    gseCard.querySelectorAll('[data-gse-field]').forEach(el => {
        el.addEventListener('input', () => gseSet(el.dataset.gseField, el.value));
    });
    gseCard.querySelectorAll('[data-gse-select]').forEach(el => {
        el.addEventListener('change', () => gseSet(el.dataset.gseSelect, el.value));
    });
    gseCard.querySelectorAll('[data-gse-checkbox]').forEach(el => {
        el.addEventListener('change', () => gseSet(el.dataset.gseCheckbox, el.checked));
    });

    // ── فیلدهای {value,unit} — عدد و اسلایدر با هم‌گام‌سازی دوطرفه ──
    // ⚠️ عمداً querySelectorAll (نه querySelector تکی): از وقتی «پاپ‌آپ
    // ID» (Capture253) ساخته شد، `typography.fontSize` می‌تونه هم‌زمان
    // توی پنل ساده هم توی آکاردئون کامل حاضر باشه (دو المان با یک
    // path)؛ apply() هر دو نمونه رو با هم sync نگه می‌داره.
    function gseWireSizePair(path) {
        const nums = gseCard.querySelectorAll('[data-gse-size-num="' + path + '"]');
        const ranges = gseCard.querySelectorAll('[data-gse-size-range="' + path + '"]');
        function apply(v) {
            const cur = gseGet(path) || { unit: 'px' };
            gseSet(path, { value: v === '' ? '' : +v, unit: cur.unit || 'px' });
            nums.forEach(n => { n.value = v; });
            ranges.forEach(r => { r.value = v || 0; });
        }
        nums.forEach(num => num.addEventListener('input', () => apply(num.value)));
        ranges.forEach(range => range.addEventListener('input', () => apply(range.value)));
    }
    ['typography.fontSize', 'typography.lineHeight', 'typography.letterSpacing', 'sizes.width', 'sizes.height', 'border.radius', 'border.width']
        .forEach(gseWireSizePair);

    // ── فیلدهای عددی ساده (سایه + نمایش/موقعیت) ──
    ['shadow.x', 'shadow.y', 'shadow.blur', 'shadow.spread', 'display.opacity', 'display.rotate'].forEach(path => {
        const num = gseCard.querySelector('[data-gse-plain="' + path + '"]');
        const range = gseCard.querySelector('[data-gse-plain-range="' + path + '"]');
        if (num) num.addEventListener('input', () => { const v = num.value === '' ? '' : +num.value; gseSet(path, v); if (range) range.value = v || 0; });
        if (range) range.addEventListener('input', () => { gseSet(path, +range.value); if (num) num.value = range.value; });
    });

    // ── دکمه‌های btn-group (تراز/سبک‌فونت/تبدیل‌حروف) ──
    gseCard.querySelectorAll('[data-gse-btn]').forEach(btn => {
        btn.addEventListener('click', () => {
            gseSet(btn.dataset.gseBtn, btn.dataset.gseVal || '');
            gseRender();
        });
    });

    // ── ردیف‌های فاصله (پدینگ/مارجین) — عیناً منطق updateSpacingField
    //    خودِ ArtMentor: وقتی linked=true، ویرایش یک سمت هر ۴ سمت رو
    //    یکسان می‌کنه. ──
    gseCard.querySelectorAll('[data-gse-spacing]').forEach(row => {
        const path = 'spacing.' + row.dataset.gseSpacing;
        function updateSide(side, val) {
            const box = { ...(gseGet(path) || {}) };
            const num = val === '' ? '' : +val;
            if (box.linked) {
                box.top = box.right = box.bottom = box.left = num;
            } else {
                box[side] = num;
            }
            gseSet(path, box);
            gseRender();
        }
        row.querySelectorAll('[data-gse-spacing-side]').forEach(el => {
            el.addEventListener('input', () => updateSide(el.dataset.gseSpacingSide, el.value));
        });
        row.querySelectorAll('[data-gse-spacing-range-side]').forEach(el => {
            el.addEventListener('input', () => updateSide(el.dataset.gseSpacingRangeSide, el.value));
        });
        const linkBtn = row.querySelector('[data-gse-spacing-link]');
        if (linkBtn) {
            linkBtn.addEventListener('click', () => {
                const box = { ...(gseGet(path) || {}) };
                box.linked = !box.linked;
                gseSet(path, box);
                gseRender();
            });
        }
    });

    // ── تایپوگرافی پیشرفته: ۶ آیکون → پنل مربوطه ──
    const typoPanels = {
        align: document.getElementById('gseTypoAlign'),
        fontWeight: document.getElementById('gseTypoWeight'),
        fontStyle: document.getElementById('gseTypoFontStyle'),
        textTransform: document.getElementById('gseTypoTransform'),
        lineHeight: document.getElementById('gseTypoLineHeight'),
        letterSpacing: document.getElementById('gseTypoLetterSpacing'),
    };
    document.querySelectorAll('[data-gse-typo-icon]').forEach(btn => {
        btn.addEventListener('click', () => {
            const key = btn.dataset.gseTypoIcon;
            const wasActive = gse.typoIcon === key;
            gse.typoIcon = wasActive ? null : key;
            document.querySelectorAll('.gse-typo-icon').forEach(b => b.classList.toggle('active', b.dataset.gseTypoIcon === gse.typoIcon));
            Object.entries(typoPanels).forEach(([k, el]) => {
                if (!el) return;
                const show = gse.typoIcon === k;
                el.style.display = show ? (k === 'lineHeight' || k === 'letterSpacing' ? 'flex' : '') : 'none';
            });
        });
    });
    document.getElementById('gseTypoAdvToggle').addEventListener('click', function () {
        const panel = document.getElementById('gseTypoAdv');
        const open = panel.style.display !== 'none';
        panel.style.display = open ? 'none' : 'block';
        this.querySelector('i').className = open ? 'mdi mdi-chevron-down' : 'mdi mdi-chevron-up';
    });
    document.getElementById('gseBgAdvToggle').addEventListener('click', function () {
        const panel = document.getElementById('gseBgAdv');
        const open = panel.style.display !== 'none';
        panel.style.display = open ? 'none' : 'grid';
        this.querySelector('i').className = open ? 'mdi mdi-chevron-down' : 'mdi mdi-chevron-up';
    });

    // ── دراپ‌داون فونت‌های نصب‌شده (همون FONT_FAMILIES خودِ ArtMentor) ──
    const gseFontMenu = document.getElementById('gseFontMenu');
    gseFontMenu.innerHTML = FONT_FAMILIES.map(f =>
        '<button type="button" data-font="' + f.value + '" style="display:block;width:100%;text-align:right;padding:6px 8px;border:none;background:none;cursor:pointer;font-size:12px;color:#1e293b;border-radius:4px">' + f.label + '</button>'
    ).join('');
    document.getElementById('gseFontMenuBtn').addEventListener('click', (e) => {
        e.stopPropagation();
        gseFontMenu.style.display = gseFontMenu.style.display === 'none' ? 'block' : 'none';
    });
    gseFontMenu.addEventListener('click', (e) => {
        const btn = e.target.closest('button[data-font]');
        if (!btn) return;
        gseSet('typography.fontFamily', btn.dataset.font);
        gseFontMenu.style.display = 'none';
        gseRender();
    });
    document.addEventListener('click', (e) => {
        if (!gseFontMenu.contains(e.target) && e.target.id !== 'gseFontMenuBtn') gseFontMenu.style.display = 'none';
    });

    // ── آکاردئون‌های پاپ‌آپ ──
    gseCard.querySelectorAll('[data-gse-accordion]').forEach(header => {
        header.addEventListener('click', () => {
            const key = header.dataset.gseAccordion;
            const body = gseCard.querySelector('[data-gse-body="' + key + '"]');
            const open = body.style.display !== 'none';
            body.style.display = open ? 'none' : 'block';
            header.querySelector('.gse-chevron').textContent = open ? '▼' : '▲';
        });
    });

    // ── سوییچر ریسپانسیو ──
    document.querySelectorAll('[data-gse-bp]').forEach(btn => {
        btn.addEventListener('click', () => {
            gse.breakpoint = btn.dataset.gseBp;
            gseRender();
        });
    });

    // ── سوییچر عادی/هاور (فقط هدف‌هایی که hasHover دارن این جفت رو نشون می‌دن) ──
    document.querySelectorAll('[data-gse-state-btn]').forEach(btn => {
        btn.addEventListener('click', () => {
            gse.state = btn.dataset.gseStateBtn;
            gseRender();
        });
    });

    // ── باز/بسته‌شدن پاپ‌آپ — عمومی/چندهدفه ──
    const gseTitleEl = document.getElementById('gseTitle');
    const gseStateTabsEl = document.getElementById('gseStateTabs');
    const gseStateNormalBtn = document.getElementById('gseStateNormalBtn');
    const gseDisplaySectionEl = document.getElementById('gseDisplaySection');
    const gseStateHoverBtn = document.getElementById('gseStateHoverBtn');
    const gseIdSimplePanelEl = document.getElementById('gseIdSimplePanel');
    const gseAccordionsWrapEl = document.getElementById('gseAccordionsWrap');
    const gseIdPopupHeaderExtraEl = document.getElementById('gseIdPopupHeaderExtra');
    const gseBpRowEl = document.querySelector('#gseHeader .pb-part-bp-row');
    // «پاپ‌آپ ID» (Capture253) — نمایش/عدم‌نمایش پنل ساده در برابر
    // آکاردئون‌های کامل GSE؛ از هم `gseOpen()` هم کلیک آیکون چشم صدا
    // زده می‌شه، پس یک تابع مشترکه (نه تکرار منطق).
    function gseApplyIdPopupVisibility() {
        const target = gse.target;
        const simpleMode = !!(target.idPopup && !gse.idPopupExpanded);
        gseIdSimplePanelEl.style.display = simpleMode ? '' : 'none';
        gseAccordionsWrapEl.style.display = simpleMode ? 'none' : '';
        gseIdPopupHeaderExtraEl.style.display = (target.idPopup && simpleMode) ? 'flex' : 'none';
        gseBpRowEl.style.display = simpleMode ? 'none' : '';
    }
    function gseOpen(targetKey) {
        gse.currentTarget = targetKey || 'whole-site';
        gse.state = 'normal';
        gse.breakpoint = 'desktop';
        gse.idPopupExpanded = false;
        const target = gse.target;
        if (target.hasHover) {
            gseTitleEl.style.display = 'none';
            gseStateTabsEl.style.display = 'flex';
            gseStateNormalBtn.textContent = target.label;
            gseStateHoverBtn.textContent = target.hoverLabel || 'شناور';
        } else {
            gseTitleEl.style.display = '';
            gseStateTabsEl.style.display = 'none';
            gseTitleEl.textContent = target.label;
        }
        gseDisplaySectionEl.style.display = target.hasDisplay ? '' : 'none';
        gseApplyIdPopupVisibility();
        gse.open = true;
        gseOverlay.classList.add('is-open');
        gseRender();
        setTimeout(() => gseFocusTarget(target), 80);
    }
    // المانِ همین هدف در آیفریم پیش‌نمایش: اسکرول به وسط، قاب نقطه‌چین موقت، و کنار زدن پاپ‌آپ اگر روی آن افتاده باشد
    // (قبلاً پاپ‌آپِ وسط‌چین می‌توانست دقیقاً روی المان بنشیند و کاربر اثر تغییر را نمی‌دید)
    function gseFocusTarget(target) {
        if (!target || !target.selector) return;
        let doc;
        try { doc = iframe.contentDocument; } catch (e) { return; }
        if (!doc) return;
        const el = Array.from(doc.querySelectorAll(target.selector)).find(n => n.getClientRects().length);
        if (!el) return;
        el.scrollIntoView({ block: 'center', inline: 'nearest' });
        const prevOutline = el.style.outline, prevOffset = el.style.outlineOffset;
        el.style.outline = '2px dashed #1967d2'; el.style.outlineOffset = '2px';
        setTimeout(() => { el.style.outline = prevOutline; el.style.outlineOffset = prevOffset; }, 2000);
        setTimeout(() => {
            const fb = iframe.getBoundingClientRect(), r = el.getBoundingClientRect();
            const box = { l: fb.left + r.left - 16, t: fb.top + r.top - 16, r: fb.left + r.right + 16, b: fb.top + r.bottom + 16 };
            const c = gseCard.getBoundingClientRect();
            const overlaps = c.left < box.r && c.right > box.l && c.top < box.b && c.bottom > box.t;
            if (!overlaps) return;
            const W = window.innerWidth, gap = 12;
            const spaceLeft = box.l - gap, spaceRight = W - box.r - gap;
            let newLeft;
            if (spaceLeft >= c.width) newLeft = box.l - c.width - gap;
            else if (spaceRight >= c.width) newLeft = box.r + gap;
            else newLeft = spaceLeft > spaceRight ? Math.max(8, box.l - c.width - gap) : Math.min(W - c.width - 8, box.r + gap);
            gseCard.style.position = 'fixed'; gseCard.style.margin = '0';
            gseCard.style.left = Math.max(8, Math.min(newLeft, W - c.width - 8)) + 'px';
            gseCard.style.top = Math.max(8, Math.min(c.top, window.innerHeight - c.height - 8)) + 'px';
        }, 250);
    }
    function gseClose() {
        gse.open = false;
        gseOverlay.classList.remove('is-open');
        sendPreview('shop_popup', { type: 'close' }); // بستن پاپ‌آپ نمونه‌ی پیش‌نمایش (نمایش سریع/مینی‌سبد)
    }
    // «پاپ‌آپ ID» — آیکون چشم (سوییچ به پاپ‌آپ کامل GSE، طبق تصریح دقیق
    // کاربر) و آیکون رفرش (بازنشانی فیلدهای پنل ساده‌ی همین هدف به
    // مقدار خالی — تصمیم گزارش‌شده، چون کاربر رفتار دقیق این آیکون رو
    // مشخص نکرده بود).
    document.getElementById('gseIdPopupEyeBtn').addEventListener('click', () => {
        gse.idPopupExpanded = true;
        gseApplyIdPopupVisibility();
        gseRender();
    });
    document.getElementById('gseIdPopupResetBtn').addEventListener('click', () => {
        const data = gse.dataByTarget[gse.currentTarget];
        data.customText = '';
        data.customIcon = '';
        data.typography.normal.color = '';
        data.typography.normal.fontSize = { value: '', unit: 'px' };
        data.typography.normal.fontFamily = '';
        data.spacing.normal.padding = { top: '', right: '', bottom: '', left: '', unit: 'px', linked: true };
        data.spacing.normal.margin = { top: '', right: '', bottom: '', left: '', unit: 'px', linked: true };
        gseRender();
    });
    // آیکون‌پیکر «شاخص دلخواه» — همون کتابخانه‌ی مشترک آیکون آرت‌منتور.
    document.getElementById('gseIdCustomIconBtn').addEventListener('click', () => {
        openIconPicker(cls => {
            gseSet('customIcon', cls);
            gseRender();
        });
    });
    // هر کاشی `id="pbcOpen<PascalTargetKey>Style"` داره — از روی کلید
    // GSE_TARGETS ساخته می‌شه، نیازی به تکرار دستی برای هر هدف جدید نیست.
    // 🐛 رفع باگ واقعی (پیدا‌شده هنگام ساخت «سربرگ ‹ نوار بالا»): نسخه‌ی
    // قبلی این وایرینگ یک‌بار در بارگذاری اولیه‌ی صفحه `querySelectorAll`
    // می‌زد — یعنی هر کاشی/دکمه‌ای که *بعداً* داینامیک رندر بشه (مثلاً
    // دکمه‌ی «طرح شعار» داخل آیتم‌های repeater المان‌ها، که هر بار
    // `render()` صدا زده بشه از نو ساخته می‌شه) هیچ‌وقت listener نمی‌گرفت.
    // با یک delegation واحد و دائمی روی `document` رفع شد — هم قرارداد
    // قدیمی id (`pbcOpen<PascalKey>Style`) هم `data-gse-open="<key>"` رو
    // پوشش می‌ده، برای کاشی‌های استاتیک و داینامیک هر دو، بدون نیاز به
    // wiring مجدد بعد از هر رندر.
    document.addEventListener('click', function (e) {
        const dataEl = e.target.closest('[data-gse-open]');
        if (dataEl && GSE_TARGETS[dataEl.dataset.gseOpen]) {
            gseOpen(dataEl.dataset.gseOpen);
            // «پاپ آپ»/«سبد خرید کوچک پاپ‌آپ» آرشیو: پاپ‌آپ نمونه در آیفریم باز شود تا اثر استایل دیده شود
            if (dataEl.dataset.gseOpen === 'shop-archive-popup') sendPreview('shop_popup', { type: 'qv' });
            if (dataEl.dataset.gseOpen === 'shop-archive-cart-mini-popup') sendPreview('shop_popup', { type: 'mini' });
            return;
        }
        const idEl = e.target.closest('[id^="pbcOpen"][id$="Style"]');
        if (idEl) {
            const match = Object.keys(GSE_TARGETS).find(key =>
                'pbcOpen' + key.split('-').map(w => w.charAt(0).toUpperCase() + w.slice(1)).join('') + 'Style' === idEl.id
            );
            if (match) gseOpen(match);
        }
    });
    document.getElementById('gseCloseBtn').addEventListener('click', gseClose);
    gseOverlay.addEventListener('click', (e) => { if (e.target === gseOverlay) gseClose(); });
    window.addEventListener('keydown', (e) => { if (e.key === 'Escape' && gse.open) gseClose(); });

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
       عیناً همون معماری «طرح‌بندی»/«نوار کناری» بالا، با این تفاوت که
       این‌یکی روی خودِ دکمه‌ی تریگر هم آیکون (نه فقط متن) عوض می‌کنه. */
    const stickySideBtn = document.getElementById('pbcStickySideBtn');
    const stickySideMenu = document.getElementById('pbcStickySideMenu');
    const stickySideBtnLabel = document.getElementById('pbcStickySideBtnLabel');
    const stickySideBtnIcon = document.getElementById('pbcStickySideBtnIcon');
    stickySideBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        stickySideMenu.classList.toggle('is-open');
    });
    stickySideMenu.querySelectorAll('[data-sticky-side]').forEach(opt => {
        opt.addEventListener('click', () => {
            draft.header_sticky_side = opt.dataset.stickySide;
            stickySideBtnLabel.textContent = opt.dataset.label;
            stickySideBtnIcon.className = opt.dataset.icon;
            stickySideMenu.querySelectorAll('[data-sticky-side]').forEach(o => o.classList.toggle('active', o === opt));
            stickySideMenu.classList.remove('is-open');
        });
    });
    document.addEventListener('click', (e) => {
        if (!stickySideMenu.contains(e.target) && e.target !== stickySideBtn && !stickySideBtn.contains(e.target)) {
            stickySideMenu.classList.remove('is-open');
        }
    });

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
    wireTextGridDropdown('pbcTitleHeaderPosBtn', 'pbcTitleHeaderPosMenu', 'pbcTitleHeaderPosBtnLabel', 'title-header-pos', 'title_breadcrumb_header_position');
    wireTextGridDropdown('pbcTitleTypeBtn', 'pbcTitleTypeMenu', 'pbcTitleTypeBtnLabel', 'title-type', 'title_breadcrumb_type');

    document.getElementById('pbcTitleLocation').addEventListener('change', function () {
        draft.title_breadcrumb_location = this.value;
    });
    wirePillToggle('pbcTitleHideBreadcrumb', 'title_breadcrumb_hide');
    document.getElementById('pbcTitleHomeType').addEventListener('change', function () {
        draft.title_breadcrumb_home_type = this.value;
    });
    document.getElementById('pbcTitleHomeIconPick').addEventListener('click', function () {
        const btn = this;
        openIconPicker(cls => {
            btn.dataset.icon = cls;
            btn.innerHTML = '<i class="' + cls + '"></i>';
            draft.title_breadcrumb_home_icon = cls;
        });
    });
    document.getElementById('pbcTitleSeparatorIconPick').addEventListener('click', function () {
        const btn = this;
        openIconPicker(cls => {
            btn.dataset.icon = cls;
            btn.innerHTML = '<i class="' + cls + '"></i>';
            draft.title_breadcrumb_separator_icon = cls;
        });
    });

    /* ذرات — عیناً پورت‌شده از «ذرات پس‌زمینه»ی تب پیشرفته‌ی کانتینر
       آرت‌منتور (همون رنج‌ها/پیش‌فرض‌ها)، این‌بار یک فیلد مستقل صفحه. */
    document.getElementById('pbcTitleParticlesEnabled').addEventListener('click', function () {
        const active = !this.classList.contains('is-active');
        this.classList.toggle('is-active', active);
        this.textContent = active ? 'فعال' : 'غیرفعال';
        draft.title_breadcrumb_particles_enabled = active;
        document.getElementById('pbcTitleParticlesBody').style.display = active ? '' : 'none';
    });
    wireOptionalColorSwatch('pbcTitleParticlesColorSwatch', 'title_breadcrumb_particles_color');
    document.getElementById('pbcTitleParticlesShape').addEventListener('change', function () {
        draft.title_breadcrumb_particles_shape = this.value;
    });
    document.getElementById('pbcTitleParticlesSizeMin').addEventListener('input', function () {
        draft.title_breadcrumb_particles_size_min = +this.value;
    });
    document.getElementById('pbcTitleParticlesSizeMax').addEventListener('input', function () {
        draft.title_breadcrumb_particles_size_max = +this.value;
    });
    function wireNumRangePair(numId, rangeId, field) {
        const num = document.getElementById(numId);
        const range = document.getElementById(rangeId);
        num.addEventListener('input', () => { draft[field] = +num.value; range.value = num.value; });
        range.addEventListener('input', () => { draft[field] = +range.value; num.value = range.value; });
    }
    wireNumRangePair('pbcTitleParticlesDensityNum', 'pbcTitleParticlesDensityRange', 'title_breadcrumb_particles_density');
    wireNumRangePair('pbcTitleParticlesSpeedNum', 'pbcTitleParticlesSpeedRange', 'title_breadcrumb_particles_speed');
    wireNumRangePair('pbcTitleParticlesOpacityNum', 'pbcTitleParticlesOpacityRange', 'title_breadcrumb_particles_opacity');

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
    wireDividerPicker('TitleDivider', 'title_breadcrumb_divider');
    wireDividerPicker('FooterDivider', 'footer_divider');

    // پیش‌نمایش زنده‌ی «چسبان» و «پاورقی ‹ تنظیمات بیشتر»
    function sendStickyPreview() { sendPreview('sticky_header', { type: draft.sticky_page_type, smart: draft.sticky_page_smart_enabled }); }
    document.getElementById('pbcStickyPageType').addEventListener('change', () => setTimeout(sendStickyPreview, 0));
    document.getElementById('pbcStickyPageSmartEnabled').addEventListener('click', () => setTimeout(sendStickyPreview, 0));
    function sendFooterExtraPreview() {
        sendPreview('footer_extra', { enabled: draft.footer_extra_enabled, link: draft.footer_extra_direct_link, contactIcon: draft.footer_extra_contact_icon, topIcon: draft.footer_extra_back_to_top_icon });
    }
    ['pbcFooterExtraEnabled', 'pbcFooterExtraBackToTopIconPick', 'pbcFooterExtraContactIconPick'].forEach(id => document.getElementById(id).addEventListener('click', () => setTimeout(sendFooterExtraPreview, 400)));
    document.getElementById('pbcFooterExtraDirectLink').addEventListener('input', () => setTimeout(sendFooterExtraPreview, 0));

    /* ═════════════════════ «پاورقی ‹ ابزارک‌ها» (Capture264/105) ═════════════════════
       «ذرات» عیناً پورت‌شده از همون بخش «عنوان و راهنمای مسیر» (رنج‌ها/
       پیش‌فرض‌های یکسان)، این‌بار یک فیلد مستقل صفحه‌ی جداگانه. */
    document.getElementById('pbcFooterWidgetsColumns').addEventListener('change', function () {
        draft.footer_widgets_columns = this.value;
        sendPreview('footer_columns', this.value);
    });
    document.getElementById('pbcFooterWidgetsParticlesEnabled').addEventListener('click', function () {
        const active = !this.classList.contains('is-active');
        this.classList.toggle('is-active', active);
        this.textContent = active ? 'فعال' : 'غیرفعال';
        draft.footer_widgets_particles_enabled = active;
        document.getElementById('pbcFooterWidgetsParticlesBody').style.display = active ? '' : 'none';
    });
    wireOptionalColorSwatch('pbcFooterWidgetsParticlesColorSwatch', 'footer_widgets_particles_color');
    document.getElementById('pbcFooterWidgetsParticlesShape').addEventListener('change', function () {
        draft.footer_widgets_particles_shape = this.value;
    });
    document.getElementById('pbcFooterWidgetsParticlesSizeMin').addEventListener('input', function () {
        draft.footer_widgets_particles_size_min = +this.value;
    });
    document.getElementById('pbcFooterWidgetsParticlesSizeMax').addEventListener('input', function () {
        draft.footer_widgets_particles_size_max = +this.value;
    });
    wireNumRangePair('pbcFooterWidgetsParticlesDensityNum', 'pbcFooterWidgetsParticlesDensityRange', 'footer_widgets_particles_density');
    wireNumRangePair('pbcFooterWidgetsParticlesSpeedNum', 'pbcFooterWidgetsParticlesSpeedRange', 'footer_widgets_particles_speed');
    wireNumRangePair('pbcFooterWidgetsParticlesOpacityNum', 'pbcFooterWidgetsParticlesOpacityRange', 'footer_widgets_particles_opacity');

    /* ═════════════════════ «پاورقی ‹ تنظیمات بیشتر» (Capture265) ═════════════════════ */
    wirePillToggle('pbcFooterExtraEnabled', 'footer_extra_enabled');
    document.getElementById('pbcFooterExtraBackToTopIconPick').addEventListener('click', function () {
        const btn = this;
        openIconPicker(cls => {
            btn.dataset.icon = cls;
            btn.innerHTML = '<i class="' + cls + '"></i>';
            draft.footer_extra_back_to_top_icon = cls;
        });
    });
    document.getElementById('pbcFooterExtraQuickContactSelect').addEventListener('change', function () {
        draft.footer_extra_quick_contact_select = this.value;
    });
    document.getElementById('pbcFooterExtraDirectLink').addEventListener('input', function () {
        draft.footer_extra_direct_link = this.value;
    });
    document.getElementById('pbcFooterExtraContactIconPick').addEventListener('click', function () {
        const btn = this;
        openIconPicker(cls => {
            btn.dataset.icon = cls;
            btn.innerHTML = '<i class="' + cls + '"></i>';
            draft.footer_extra_contact_icon = cls;
        });
    });

    /* ═════════════════════ «وبلاگ ‹ تنظیمات بایگانی» ═════════════════════
       «نوع عنوان»/«نوارکناری»: عیناً همون تابع عمومی `wireTextGridDropdown`
       (سربرگ ‹ عنوان و راهنمای مسیر) — دو Setting کاملاً مستقل، فقط
       صدا زدن دوباره‌ی همون تابع.
       «الگو»: انتخاب‌گر ۱۵کاشیِ جدید — mockup صفحه‌ی ژنریک (بدون معنای
       معنایی خاص هرکدوم، عکس مرجع هیچ اسمی نداد)، با یک تابع کمکی
       `bcGridRects()` که مستطیل‌های هم‌فاصله‌ی هر تعداد ستون×ردیف رو
       محاسبه می‌کنه — به‌جای مختصات دستی برای هر کاشی. */
    wireTextGridDropdown('pbcBlogTitleTypeBtn', 'pbcBlogTitleTypeMenu', 'pbcBlogTitleTypeBtnLabel', 'blog-title-type', 'blog_archive_title_type');
    wireTextGridDropdown('pbcBlogSidebarBtn', 'pbcBlogSidebarMenu', 'pbcBlogSidebarBtnLabel', 'blog-sidebar', 'blog_archive_sidebar');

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
    const blogPatternGrid = document.getElementById('pbcBlogPatternGrid');
    Object.keys(BLOG_ARCHIVE_PATTERNS).forEach(key => {
        blogPatternGrid.insertAdjacentHTML('beforeend', renderBlogPatternTile(key));
    });
    function applyBlogPatternSelection(key) {
        draft.blog_archive_pattern = key;
        document.getElementById('pbcBlogPatternBtnLabel').textContent = blogPatternLabel(key);
        blogPatternGrid.querySelectorAll('[data-blog-pattern]').forEach(t => t.classList.toggle('active', t.dataset.blogPattern === key));
    }
    blogPatternGrid.querySelectorAll('[data-blog-pattern]').forEach(tile => {
        tile.addEventListener('click', () => {
            applyBlogPatternSelection(tile.dataset.blogPattern);
            document.getElementById('pbcBlogPatternMenu').classList.remove('is-open');
        });
    });
    applyBlogPatternSelection(window.pbcInitialBlogPattern || '');
    document.getElementById('pbcBlogPatternBtn').addEventListener('click', (e) => {
        e.stopPropagation();
        document.getElementById('pbcBlogPatternMenu').classList.toggle('is-open');
    });
    document.addEventListener('click', (e) => {
        const menu = document.getElementById('pbcBlogPatternMenu');
        const btn = document.getElementById('pbcBlogPatternBtn');
        if (!menu.contains(e.target) && e.target !== btn && !btn.contains(e.target)) {
            menu.classList.remove('is-open');
        }
    });

    wirePillToggle('pbcBlogDescriptionAfter', 'blog_archive_description_after');
    wirePillToggle('pbcBlogPlaceholderEnabled', 'blog_archive_placeholder_enabled');
    wirePillToggle('pbcBlogDualImageHeight', 'blog_archive_dual_image_height');
    document.getElementById('pbcBlogImageSize').addEventListener('change', function () {
        draft.blog_archive_image_size = this.value;
    });
    wireNumRangePair('pbcBlogPostsPerPageNum', 'pbcBlogPostsPerPageRange', 'blog_archive_posts_per_page');
    document.getElementById('pbcBlogExcerptBy').addEventListener('change', function () {
        draft.blog_archive_excerpt_by = this.value;
    });
    wireNumRangePair('pbcBlogExcerptLengthNum', 'pbcBlogExcerptLengthRange', 'blog_archive_excerpt_length');
    document.getElementById('pbcBlogReadmoreText').addEventListener('input', function () {
        draft.blog_archive_readmore_text = this.value;
    });
    document.getElementById('pbcBlogReadmoreIconPick').addEventListener('click', function () {
        const btn = this;
        openIconPicker(cls => {
            btn.dataset.icon = cls;
            btn.innerHTML = '<i class="' + cls + '"></i>';
            draft.blog_archive_readmore_icon = cls;
            sendBlogArchivePreview();
        });
    });
    document.getElementById('pbcBlogHoverIconPick').addEventListener('click', function () {
        const btn = this;
        openIconPicker(cls => {
            btn.dataset.icon = cls;
            btn.innerHTML = '<i class="' + cls + '"></i>';
            draft.blog_archive_hover_icon = cls;
            sendBlogArchivePreview();
        });
    });
    // پیش‌نمایش زنده‌ی «وبلاگ ‹ تنظیمات بایگانی» (draft قبلاً توسط wire* به‌روز شده)
    ['pbcBlogTitleTypeMenu', 'pbcBlogSidebarMenu', 'pbcBlogPlaceholderEnabled'].forEach(id => document.getElementById(id).addEventListener('click', () => setTimeout(sendBlogArchivePreview, 0)));
    // فیلدهای «نوع عنوان» سفارشی: نمایش فقط برای گزینه‌ی مربوطه + پیش‌نمایش زنده
    function syncBlogTitleFields() {
        const t = draft.blog_archive_title_type;
        document.getElementById('pbcBlogTitleImageField').style.display = t === 'custom-image' ? '' : 'none';
        document.getElementById('pbcBlogTitleShortcodeField').style.display = t === 'custom-shortcode' ? '' : 'none';
        document.getElementById('pbcBlogTitlePageField').style.display = t === 'custom-page-content' ? '' : 'none';
    }
    document.getElementById('pbcBlogTitleTypeMenu').addEventListener('click', () => setTimeout(syncBlogTitleFields, 0));
    wireImageUploadField('pbcBlogTitleImagePick', 'pbcBlogTitleImageFile', 'pbcBlogTitleImageUrl', 'blog_archive_title_image', () => sendBlogArchivePreview());
    document.getElementById('pbcBlogTitleShortcode').addEventListener('input', function () {
        draft.blog_archive_title_shortcode = this.value;
        sendBlogArchivePreview();
    });
    document.getElementById('pbcBlogTitlePage').addEventListener('change', function () {
        draft.blog_archive_title_page = this.value;
        sendBlogArchivePreview();
    });
    ['pbcBlogPostsPerPageNum', 'pbcBlogPostsPerPageRange', 'pbcBlogExcerptLengthNum', 'pbcBlogExcerptLengthRange', 'pbcBlogReadmoreText'].forEach(id => document.getElementById(id).addEventListener('input', () => setTimeout(sendBlogArchivePreview, 0)));
    document.getElementById('pbcBlogExcerptBy').addEventListener('change', () => setTimeout(sendBlogArchivePreview, 0));
    document.getElementById('pbcBlogReadmoreIconPick').addEventListener('click', () => setTimeout(sendBlogArchivePreview, 400));

    /* ═════════════════════ «وبلاگ ‹ تنظیمات برای هر نوشته» ═════════════════════
       «نوارکناری»/«نوشته‌های مرتبط»: دوباره از `wireTextGridDropdown`
       (بدون تغییر تابع) با Settingهای کاملاً مستقل. «ویژگی‌ها»: عیناً
       الگوی `data-share-post-type` که برای «آیکون‌های اشتراک‌گذاری»
       ساخته شده بود. */
    wireTextGridDropdown('pbcBlogSingleSidebarBtn', 'pbcBlogSingleSidebarMenu', 'pbcBlogSingleSidebarBtnLabel', 'blog-single-sidebar', 'blog_single_sidebar');
    wireTextGridDropdown('pbcBlogSingleRelatedColumnsBtn', 'pbcBlogSingleRelatedColumnsMenu', 'pbcBlogSingleRelatedColumnsBtnLabel', 'blog-single-related-columns', 'blog_single_related_columns');
    document.querySelectorAll('[data-blog-single-feature]').forEach(el => {
        el.addEventListener('change', () => {
            draft.blog_single_features = Array.from(document.querySelectorAll('[data-blog-single-feature]:checked')).map(e => e.dataset.blogSingleFeature);
        });
    });
    wirePillToggle('pbcBlogSingleTitleMetaEnabled', 'blog_single_title_meta_enabled');
    wirePillToggle('pbcBlogSingleMetaBlockEnabled', 'blog_single_meta_block_enabled');
    document.getElementById('pbcBlogSingleRelatedImageSize').addEventListener('change', function () {
        draft.blog_single_related_image_size = this.value;
    });
    document.getElementById('pbcBlogSingleRelatedTitle').addEventListener('input', function () {
        draft.blog_single_related_title = this.value;
    });
    // پیش‌نمایش زنده‌ی «تنظیمات برای هر نوشته» (draft قبلاً توسط wire* به‌روز شده)
    ['pbcBlogSingleSidebarMenu', 'pbcBlogSingleRelatedColumnsMenu'].forEach(id => document.getElementById(id).addEventListener('click', () => setTimeout(sendBlogSinglePreview, 0)));
    document.querySelectorAll('[data-blog-single-feature]').forEach(el => el.addEventListener('change', () => setTimeout(sendBlogSinglePreview, 0)));
    document.getElementById('pbcBlogSingleRelatedTitle').addEventListener('input', () => setTimeout(sendBlogSinglePreview, 0));

    /* ═════════════════════ «وبلاگ ‹ صفحه جستجو» ═════════════════════ */
    wireTextGridDropdown('pbcBlogSearchSidebarBtn', 'pbcBlogSearchSidebarMenu', 'pbcBlogSearchSidebarBtnLabel', 'blog-search-sidebar', 'blog_search_sidebar');
    document.getElementById('pbcBlogSearchTitlePrefix').addEventListener('input', function () {
        draft.blog_search_title_prefix = this.value;
        sendBlogSearchPreview();
    });
    document.getElementById('pbcBlogSearchSidebarMenu').addEventListener('click', () => setTimeout(sendBlogSearchPreview, 0));
    document.getElementById('pbcBlogSearchPostTypes').addEventListener('input', function () {
        draft.blog_search_post_types = this.value;
    });
    wireNumRangePair('pbcBlogSearchPostsPerPageNum', 'pbcBlogSearchPostsPerPageRange', 'blog_search_posts_per_page');
    document.getElementById('pbcBlogSearchSortOrder').addEventListener('change', function () {
        draft.blog_search_sort_order = this.value;
    });
    document.getElementById('pbcBlogSearchSortBy').addEventListener('change', function () {
        draft.blog_search_sort_by = this.value;
    });

    /* ═════════════════════ «پروژه‌ها» (Archive Settings) ═════════════════════
       بخش بالایی (نامک/عنوان‌ها): input های ساده. بخش پایینی سنگین از
       فیلدهای «وبلاگ» reuse می‌کنه: `wireTextGridDropdown` دوباره برای
       نوع‌عنوان/نوارکناری، و یک نسخه‌ی مستقل (ولی reuse-کننده‌ی همون
       دیکشنری/تابع رندر `BLOG_ARCHIVE_PATTERNS`/`renderBlogPatternTile`/
       `blogPatternLabel`) برای «الگو» — چون کاربر صریح گفت «توضیحات
       کافی آن در قسمت وبلاگ گفته شده»، یعنی همون ۱۵ mockup، نه چیز
       جدید. */
    wirePillToggle('pbcProjectModuleDisabled', 'project_module_disabled');
    document.getElementById('pbcProjectSlug').addEventListener('input', function () {
        draft.project_slug = this.value;
    });
    document.getElementById('pbcProjectArchiveTitle').addEventListener('input', function () {
        draft.project_archive_title = this.value;
    });
    document.getElementById('pbcProjectCategorySlug').addEventListener('input', function () {
        draft.project_category_slug = this.value;
    });
    document.getElementById('pbcProjectCategoryTitle').addEventListener('input', function () {
        draft.project_category_title = this.value;
    });
    document.getElementById('pbcProjectTagSlug').addEventListener('input', function () {
        draft.project_tag_slug = this.value;
    });
    document.getElementById('pbcProjectTagTitle').addEventListener('input', function () {
        draft.project_tag_title = this.value;
    });
    wireTextGridDropdown('pbcProjectTitleTypeBtn', 'pbcProjectTitleTypeMenu', 'pbcProjectTitleTypeBtnLabel', 'project-title-type', 'project_title_type');
    wireTextGridDropdown('pbcProjectSidebarBtn', 'pbcProjectSidebarMenu', 'pbcProjectSidebarBtnLabel', 'project-sidebar', 'project_sidebar');

    const projectPatternGrid = document.getElementById('pbcProjectPatternGrid');
    Object.keys(BLOG_ARCHIVE_PATTERNS).forEach(key => {
        projectPatternGrid.insertAdjacentHTML('beforeend', renderBlogPatternTile(key));
    });
    function applyProjectPatternSelection(key) {
        draft.project_pattern = key;
        document.getElementById('pbcProjectPatternBtnLabel').textContent = blogPatternLabel(key);
        projectPatternGrid.querySelectorAll('[data-blog-pattern]').forEach(t => t.classList.toggle('active', t.dataset.blogPattern === key));
    }
    projectPatternGrid.querySelectorAll('[data-blog-pattern]').forEach(tile => {
        tile.addEventListener('click', () => {
            applyProjectPatternSelection(tile.dataset.blogPattern);
            document.getElementById('pbcProjectPatternMenu').classList.remove('is-open');
        });
    });
    applyProjectPatternSelection(window.pbcInitialProjectPattern || '');
    document.getElementById('pbcProjectPatternBtn').addEventListener('click', (e) => {
        e.stopPropagation();
        document.getElementById('pbcProjectPatternMenu').classList.toggle('is-open');
    });
    document.addEventListener('click', (e) => {
        const menu = document.getElementById('pbcProjectPatternMenu');
        const btn = document.getElementById('pbcProjectPatternBtn');
        if (!menu.contains(e.target) && e.target !== btn && !btn.contains(e.target)) {
            menu.classList.remove('is-open');
        }
    });

    document.getElementById('pbcProjectArchiveDescription').addEventListener('input', function () {
        draft.project_archive_description = this.value;
    });
    wirePillToggle('pbcProjectPlaceholderEnabled', 'project_placeholder_enabled');
    wirePillToggle('pbcProjectDualImageHeight', 'project_dual_image_height');
    wireNumRangePair('pbcProjectPostsPerPageNum', 'pbcProjectPostsPerPageRange', 'project_posts_per_page');
    document.getElementById('pbcProjectOrder').addEventListener('change', function () {
        draft.project_order = this.value;
    });
    document.getElementById('pbcProjectOrderby').addEventListener('change', function () {
        draft.project_orderby = this.value;
    });
    wireNumRangePair('pbcProjectExcerptLengthNum', 'pbcProjectExcerptLengthRange', 'project_excerpt_length');
    document.getElementById('pbcProjectExcerptBy').addEventListener('change', function () {
        draft.project_excerpt_by = this.value;
    });
    document.getElementById('pbcProjectReadmoreText').addEventListener('input', function () {
        draft.project_readmore_text = this.value;
    });
    document.getElementById('pbcProjectReadmoreIconPick').addEventListener('click', function () {
        const btn = this;
        openIconPicker(cls => {
            btn.dataset.icon = cls;
            btn.innerHTML = '<i class="' + cls + '"></i>';
            draft.project_readmore_icon = cls;
        });
    });
    document.getElementById('pbcProjectHoverIconPick').addEventListener('click', function () {
        const btn = this;
        openIconPicker(cls => {
            btn.dataset.icon = cls;
            btn.innerHTML = '<i class="' + cls + '"></i>';
            draft.project_hover_icon = cls;
        });
    });

    /* ═════════════════════ «پروژه‌ها ‹ تنظیمات برای هر نوشته» ═════════════════════
       عیناً معماری «وبلاگ ‹ تنظیمات برای هر نوشته» — همون
       `wireTextGridDropdown`/`data-*-feature` checkbox، فقط با
       IDهای/Settingهای مستقل. */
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

    /* ═════════════════════ «پروژه‌ها ‹ طرح‌ها برای هر نوشته» ═════════════════════
       عیناً معماری «وبلاگ ‹ طرح‌ها برای هر نوشته»، با یک توگل مادر
       جدید («طرح نوشته‌های تکی») که کل بدنه‌ی ۲۰کاشی رو نمایان/پنهان
       می‌کنه — همون الگوی `pbcMobileNavEnabled`/`pbcMobileNavBody». */
    document.getElementById('pbcProjectSingleStyleEnabled').addEventListener('click', function () {
        const active = !this.classList.contains('is-active');
        this.classList.toggle('is-active', active);
        this.textContent = active ? 'فعال' : 'غیرفعال';
        draft.project_single_style_enabled = active;
        document.getElementById('pbcProjectSingleStyleBody').style.display = active ? '' : 'none';
    });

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
    ['pbcShopGridDisplayChange', 'pbcShopFreeShippingBarEnabled', 'pbcShopSaleAnimationEnabled', 'pbcShopDescriptionBelow'].forEach(id => document.getElementById(id).addEventListener('click', () => setTimeout(sendShopArchivePreview, 0)));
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
    });
    const pbcCheckoutTermsPageSelect = document.getElementById('pbcShopCheckoutTermsPage');
    pbcCheckoutTermsPageSelect.innerHTML = renderPatternOptionsJs(draft.shop_checkout_terms_page);
    pbcCheckoutTermsPageSelect.addEventListener('change', function () {
        draft.shop_checkout_terms_page = this.value;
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
       تصویر») طبق تصریح دقیق کاربر با وجود/عدم‌وجود تصویر عوض می‌شه —
       بدون `sendPreview`، چون این فیلد فقط UI+ذخیره‌ست. */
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

    /* ═════════════════════ «فهرست‌ها» — پنل واقعی مدیریت منو ═════════════════════
       طبق تصمیم صریح کاربر («روی همون سیستم واقعی منو کار کنه»)، این
       بخش هیچ Setting بوت‌استرپی نداره و اصلاً به draft/publish وصل
       نیست — مستقیم AJAX روی همون Menu/MenuController واقعی
       (namespace admin.menus.*) کار می‌کنه. معماری درخت/Sortable عیناً
       پورت وانیلا-جاوااسکریپتِ `menuItemsManager()`ی Alpine از
       admin/menus/edit.blade.php است (همون الگوریتم path/splice/
       group مشترک برای drag تودرتو). */
    const menusPanel = {
        csrf: document.querySelector('meta[name="csrf-token"]')?.content || '',
        menus: [],
        locations: [],
        currentMenu: null, // {id, name, location, items, routeOptions, categoryOptions}
        sortables: [],
        editingPath: null,
        pickerPagesResults: [],
        pickerPagesSelected: new Set(),
        pickerPostsResults: [],
        pickerPostsSelected: new Set(),
        pickerProductsResults: [],
        pickerProductsSelected: new Set(),
        pickerCategoriesSelected: new Set(),
        pickerTagsSelected: new Set(),
        pickerProductCategoriesSelected: new Set(),
        pickerProductTagsSelected: new Set(),
        pickerRoutesSelected: new Set(),
        // طبق تصمیم صریح کاربر (سؤال ۴، گزینه ۱): این ۴ توگل فقط UI محلی
        // هستن. فقط «هدف پیوند» (target) واقعاً روی سرور ذخیره می‌شه چون
        // از قبل توی schema واقعی وجود داره؛ صفت‌عنوان/کلاس‌CSS/XFN/توضیح
        // اصلاً همچین فیلدی توی Menu.items ندارن، پس مقدارشون هیچ‌وقت به
        // سرور فرستاده نمی‌شه — فقط برای دیدن/تجربه‌ی محلی نگه داشته می‌شن.
        advanced: { target: true, titleAttr: false, cssClass: false, xfn: false, description: false },
    };

    function menusEscapeHtml(str) {
        const div = document.createElement('div');
        div.textContent = str ?? '';
        return div.innerHTML;
    }

    async function menusApiFetch(url, options = {}) {
        const headers = { Accept: 'application/json', 'X-CSRF-TOKEN': menusPanel.csrf, ...(options.headers || {}) };
        if (options.body) headers['Content-Type'] = 'application/json';
        const res = await fetch(url, { ...options, headers });
        const data = await res.json().catch(() => ({}));
        // فهرست‌ها فوراً روی سایت ذخیره می‌شوند (بدون «انتشار») → پیش‌نمایش بعد از هر تغییر موفق دوباره بارگذاری شود
        if (res.ok && options.method && options.method !== 'GET') {
            clearTimeout(window.__pbcMenusReloadTimer);
            window.__pbcMenusReloadTimer = setTimeout(() => { try { iframe.contentWindow.location.reload(); } catch (e) { /* آیفریم آماده نیست */ } }, 400);
        }
        return { ok: res.ok, data };
    }

    function menusApiErrorMessage(data, fallback) {
        if (data?.message) return data.message;
        if (data?.errors) return Object.values(data.errors).flat().join(' | ');
        return fallback;
    }

    /* ───────────── سطح ۲ — لیست فهرست‌ها + خلاصه‌ی مکان‌ها ───────────── */
    async function menusLoadPanelData() {
        const { data } = await menusApiFetch(window.pbcMenusPanelDataUrl);
        menusPanel.menus = data.menus || [];
        menusPanel.locations = data.locations || [];
        menusRenderMenuList();
        menusRenderLocationsSummary();
        menusPopulateCreateLocationSelect();
    }

    function menusRenderMenuList() {
        const wrap = document.getElementById('pbcMenusList');
        if (menusPanel.menus.length === 0) {
            wrap.innerHTML = '<p class="pbc-info-note">هنوز فهرستی ساخته نشده.</p>';
            return;
        }
        wrap.innerHTML = menusPanel.menus.map(menu => {
            const loc = menusPanel.locations.find(l => l.menu && l.menu.id === menu.id);
            return '<div class="pbc-menu-row" data-menu-id="' + menu.id + '">'
                + '<div><strong>' + menusEscapeHtml(menu.name) + '</strong>'
                + (loc ? '<small>(درحال‌حاضر تخصیص‌یافته روی : ' + menusEscapeHtml(loc.label) + ')</small>' : '<small>(بدون مکان تخصیص‌یافته)</small>')
                + '</div><i class="ti ti-caret-left"></i></div>';
        }).join('');
        wrap.querySelectorAll('[data-menu-id]').forEach(row => {
            row.addEventListener('click', () => menusOpenEditor(+row.dataset.menuId));
        });
    }

    function menusRenderLocationsSummary() {
        document.getElementById('pbcMenusLocationsSummary').textContent =
            'بوسیله‌ی شما می‌توان فهرست‌ها را در ' + menusPanel.locations.length + ' مکان نمایش داد.';
    }

    function menusPopulateCreateLocationSelect() {
        const sel = document.getElementById('pbcMenusCreateLocation');
        sel.innerHTML = menusPanel.locations.map(l => '<option value="' + l.key + '">' + menusEscapeHtml(l.label) + ' (' + l.key + ')</option>').join('')
            + '<option value="">— بدون مکان (خودم می‌نویسم) —</option>';
    }

    document.getElementById('pbcMenusCreateToggle').addEventListener('click', () => {
        const form = document.getElementById('pbcMenusCreateForm');
        form.style.display = form.style.display === 'none' ? '' : 'none';
    });
    document.getElementById('pbcMenusCreateCancel').addEventListener('click', () => {
        document.getElementById('pbcMenusCreateForm').style.display = 'none';
    });
    document.getElementById('pbcMenusCreateSubmit').addEventListener('click', async () => {
        const name = document.getElementById('pbcMenusCreateName').value.trim();
        let location = document.getElementById('pbcMenusCreateLocation').value;
        const errEl = document.getElementById('pbcMenusCreateError');
        errEl.style.display = 'none';
        if (!name) { errEl.textContent = 'نام فهرست را وارد کنید.'; errEl.style.display = ''; return; }
        if (!location) {
            location = prompt('یک مکان دلخواه برای این فهرست بنویسید (فقط حروف لاتین کوچک، عدد، خط تیره و زیرخط):', '') || '';
            if (!location) return;
        }
        const { ok, data } = await menusApiFetch(window.pbcMenusStoreUrl, { method: 'POST', body: JSON.stringify({ name, location }) });
        if (!ok) {
            errEl.textContent = menusApiErrorMessage(data, 'خطا در ایجاد فهرست.');
            errEl.style.display = '';
            return;
        }
        document.getElementById('pbcMenusCreateForm').style.display = 'none';
        document.getElementById('pbcMenusCreateName').value = '';
        await menusLoadPanelData();
        menusOpenEditor(data.menu.id);
    });

    document.getElementById('pbcMenusViewAllLocations').addEventListener('click', () => {
        showPage('menus-locations');
        menusRenderLocationsAdvanced();
    });

    /* ───────────── سطح ۳ — نمای پیشرفته‌ی مکان‌ها ───────────── */
    function menusRenderLocationsAdvanced() {
        const wrap = document.getElementById('pbcMenusLocationsBody');
        wrap.innerHTML = menusPanel.locations.map(loc => {
            const options = ['<option value="">~ گزینش ~</option>']
                .concat(menusPanel.menus.map(m => '<option value="' + m.id + '"' + (loc.menu && loc.menu.id === m.id ? ' selected' : '') + '>' + menusEscapeHtml(m.name) + '</option>'))
                .join('');
            return '<div class="pbc-field">'
                + '<label class="pb-label" style="display:block;margin:0 0 4px;font-size:12.5px;color:#dfe4ea">' + menusEscapeHtml(loc.label) + '</label>'
                + '<select class="pbc-select" style="width:100%" data-location-select="' + loc.key + '">' + options + '</select>'
                + '<a href="javascript:void(0)" data-location-link="' + loc.key + '" style="display:block;margin-top:6px;font-size:11.5px;color:#4d94ff;text-decoration:none">'
                + (loc.menu ? 'ویرایش فهرست' : '+ ایجاد فهرست تازه') + '</a>'
                + '<p data-location-error="' + loc.key + '" style="color:#e74c3c;font-size:11px;margin-top:4px;display:none"></p>'
                + '</div>';
        }).join('');

        wrap.querySelectorAll('[data-location-select]').forEach(sel => {
            sel.addEventListener('change', async () => {
                const key = sel.dataset.locationSelect;
                const loc = menusPanel.locations.find(l => l.key === key);
                const errEl = wrap.querySelector('[data-location-error="' + key + '"]');
                errEl.style.display = 'none';
                const menuId = sel.value;
                if (!menuId) { sel.value = loc.menu ? loc.menu.id : ''; return; }
                const menu = menusPanel.menus.find(m => m.id === +menuId);
                const { ok, data } = await menusApiFetch(window.pbcMenusUpdateUrlTemplate.replace('__ID__', menuId), {
                    method: 'PUT',
                    body: JSON.stringify({ name: menu?.name, location: key }),
                });
                if (!ok) {
                    errEl.textContent = menusApiErrorMessage(data, 'این مکان قبلاً به فهرست دیگری اختصاص دارد.');
                    errEl.style.display = '';
                    sel.value = loc.menu ? loc.menu.id : '';
                    return;
                }
                await menusLoadPanelData();
                menusRenderLocationsAdvanced();
            });
        });
        wrap.querySelectorAll('[data-location-link]').forEach(link => {
            link.addEventListener('click', () => {
                const key = link.dataset.locationLink;
                const loc = menusPanel.locations.find(l => l.key === key);
                if (loc.menu) {
                    menusOpenEditor(loc.menu.id);
                } else {
                    showPage('menus');
                    document.getElementById('pbcMenusCreateForm').style.display = '';
                    document.getElementById('pbcMenusCreateLocation').value = key;
                }
            });
        });
    }

    /* ───────────── سطح ۳ — ویرایشگر یک فهرست ───────────── */
    async function menusOpenEditor(menuId) {
        const url = window.pbcMenusPanelShowUrlTemplate.replace('__ID__', menuId);
        const { ok, data } = await menusApiFetch(url);
        if (!ok) { alert('این فهرست پیدا نشد.'); return; }
        menusPanel.currentMenu = data;
        document.getElementById('pbcMenusEditorCrumb').textContent = 'فهرست‌ها - ' + data.name;
        document.getElementById('pbcMenusEditorName').value = data.name;
        document.getElementById('pbcMenusEditorAutoAddTopPages').checked = !!data.auto_add_new_pages;
        menusRenderEditorLocation();
        menusRenderTree();
        showPage('menus-editor');
    }
    document.getElementById('pbcMenusEditorAutoAddTopPages').addEventListener('change', async function () {
        await menusApiFetch(window.pbcMenusAutoAddUrlTemplate.replace('__ID__', menusPanel.currentMenu.id), {
            method: 'PATCH',
            body: JSON.stringify({ auto_add_new_pages: this.checked }),
        });
    });

    // مکان‌های فهرست — طبق ویدیوی مرجع، یک لیست رادیویی مستقیم روی خودِ
    // صفحه‌ی ویرایشگر (نه پشتِ چرخ‌دنده، نه یک ناوبری جدا به صفحه‌ی
    // دیگه). چون schema واقعی تک‌مکانیه (نه چندمکانی مثل وردپرس)، از
    // radio استفاده می‌شه نه checkbox — صادق به ساختار واقعی دیتابیس.
    function menusRenderEditorLocation() {
        const list = document.getElementById('pbcMenusEditorLocationList');
        list.innerHTML = menusPanel.locations.map(loc => {
            const takenByOther = loc.menu && loc.menu.id !== menusPanel.currentMenu.id;
            return '<label style="display:flex;align-items:center;gap:6px;padding:4px 0;font-size:12px;color:' + (takenByOther ? '#6b7684' : '#dfe4ea') + ';cursor:pointer">'
                + '<input type="radio" name="pbcMenusEditorLocationRadio" value="' + loc.key + '"' + (loc.key === menusPanel.currentMenu.location ? ' checked' : '') + '>'
                + menusEscapeHtml(loc.label) + (takenByOther ? ' <small style="color:#6b7684">(فعلی: ' + menusEscapeHtml(loc.menu.name) + ')</small>' : '')
                + '</label>';
        }).join('');
        list.querySelectorAll('input[name="pbcMenusEditorLocationRadio"]').forEach(radio => {
            radio.addEventListener('change', async () => {
                const errEl = document.getElementById('pbcMenusEditorLocationError');
                errEl.style.display = 'none';
                const { ok, data } = await menusApiFetch(window.pbcMenusUpdateUrlTemplate.replace('__ID__', menusPanel.currentMenu.id), {
                    method: 'PUT',
                    body: JSON.stringify({ name: menusPanel.currentMenu.name, location: radio.value }),
                });
                if (!ok) {
                    errEl.textContent = menusApiErrorMessage(data, 'این مکان قبلاً به فهرست دیگری اختصاص دارد.');
                    errEl.style.display = '';
                    radio.checked = false;
                    const prev = list.querySelector('input[value="' + menusPanel.currentMenu.location + '"]');
                    if (prev) prev.checked = true;
                    return;
                }
                menusPanel.currentMenu.location = radio.value;
                await menusLoadPanelData();
                menusRenderEditorLocation();
            });
        });
    }
    document.getElementById('pbcMenusEditorGearBtn').addEventListener('click', (e) => {
        e.stopPropagation();
        document.getElementById('pbcMenusEditorGearMenu').classList.toggle('is-open');
    });
    document.addEventListener('click', (e) => {
        const menu = document.getElementById('pbcMenusEditorGearMenu');
        const btn = document.getElementById('pbcMenusEditorGearBtn');
        if (menu && !menu.contains(e.target) && e.target !== btn && !btn.contains(e.target)) {
            menu.classList.remove('is-open');
        }
    });

    let menusNameSaveTimer = null;
    document.getElementById('pbcMenusEditorName').addEventListener('input', function () {
        const val = this.value;
        clearTimeout(menusNameSaveTimer);
        menusNameSaveTimer = setTimeout(async () => {
            await menusApiFetch(window.pbcMenusUpdateUrlTemplate.replace('__ID__', menusPanel.currentMenu.id), {
                method: 'PUT',
                body: JSON.stringify({ name: val, location: menusPanel.currentMenu.location }),
            });
            menusPanel.currentMenu.name = val;
        }, 500);
    });

    document.getElementById('pbcMenusEditorDelete').addEventListener('click', async () => {
        if (!confirm('این فهرست کامل حذف شود؟ این عمل قابل بازگشت نیست.')) return;
        await menusApiFetch(window.pbcMenusDestroyUrlTemplate.replace('__ID__', menusPanel.currentMenu.id), { method: 'DELETE' });
        await menusLoadPanelData();
        showPage('menus');
    });

    /* ───────────── «گزینه‌های نمایش پیشرفته فهرست» — طبق تصمیم کاربر،
       فقط «هدف پیوند» واقعیه؛ بقیه فقط UI محلی‌ان ───────────── */
    const MENUS_ADVANCED_TOGGLES = [
        { key: 'target', label: 'هدف پیوند' },
        { key: 'titleAttr', label: 'صفت عنوان' },
        { key: 'cssClass', label: 'کلاس CSS' },
        { key: 'xfn', label: 'پیوندهای همسو (XFN)' },
        { key: 'description', label: 'توضیح' },
    ];
    function menusRenderAdvancedToggles() {
        const wrap = document.getElementById('pbcMenusEditorAdvancedToggles');
        wrap.innerHTML = MENUS_ADVANCED_TOGGLES.map(t => (
            '<label style="display:flex;align-items:center;gap:6px;font-size:11.5px;color:#cfd6df;cursor:pointer">'
            + '<input type="checkbox" class="pbc-checkbox" data-advanced-toggle="' + t.key + '"' + (menusPanel.advanced[t.key] ? ' checked' : '') + '>'
            + t.label + '</label>'
        )).join('');
        wrap.querySelectorAll('[data-advanced-toggle]').forEach(cb => {
            cb.addEventListener('change', () => {
                menusPanel.advanced[cb.dataset.advancedToggle] = cb.checked;
                menusRenderTree();
            });
        });
    }

    /* ───────────── درخت آیتم‌ها — path/splice/Sortable، عیناً پورت‌شده
       از menuItemsManager()ی Alpine (admin/menus/edit.blade.php) ───────────── */
    function menusGetNodeByPath(path) {
        let node = null;
        let arr = menusPanel.currentMenu.items;
        for (let i = 0; i < path.length; i++) {
            node = arr[path[i]];
            arr = node?.children || [];
        }
        return node;
    }
    function menusArrayFor(parentPath) {
        if (!parentPath || parentPath.length === 0) return menusPanel.currentMenu.items;
        const node = menusGetNodeByPath(parentPath);
        if (!node.children) node.children = [];
        return node.children;
    }

    function menusRenderTree() {
        const root = document.getElementById('pbcMenusEditorTree');
        const emptyEl = document.getElementById('pbcMenusEditorEmpty');
        root.innerHTML = '';
        const items = menusPanel.currentMenu.items || [];
        emptyEl.style.display = items.length === 0 ? '' : 'none';
        items.forEach((node, index) => root.appendChild(menusBuildNodeElement(node, [index])));
        setTimeout(() => menusInitSortables(), 0);
    }

    function menusBuildNodeElement(node, path) {
        const depth = path.length;
        const isActive = node.is_active !== false;
        const pathStr = JSON.stringify(path);

        const li = document.createElement('li');
        li.className = 'pbc-menu-node';
        li.dataset.path = pathStr;

        const row = document.createElement('div');
        row.className = 'pbc-menu-node-row';
        row.innerHTML = '<span class="pbc-menu-node-handle" title="جابجایی">⠿</span>'
            + '<span class="pbc-menu-node-dot' + (isActive ? '' : ' is-inactive') + '"></span>'
            + '<span class="pbc-menu-node-info">' + menusEscapeHtml(node.label) + '<small>' + menusEscapeHtml(node.url || '') + '</small>'
            + (node.target === '_blank' ? ' <small>(تب جدید)</small>' : '') + '</span>';

        // طبق درخواست صریح کاربر: آیکون به‌جای متن (جای کمتری اشغال کنه
        // تا اسم/محتوای آیتم بهتر خونده بشه) — title هرکدوم متن کامل
        // عمل رو نگه می‌داره (همون قانون همیشگی «ثابت بودن دکمه‌ها»).
        // هر ۴ آیکون داخل یک wrapper مستقل با gap کوچیک‌تر از خودِ ردیف
        // قرار می‌گیرن (نه مستقیم توی row) — چون ردیف اصلی gap:8px داره،
        // بدون این wrapper فاصله‌ی بین خودِ آیکون‌ها هم برابر فاصله‌ی
        // handle/dot/info می‌شد؛ کاربر صریح خواست فقط آیکون‌ها به هم
        // نزدیک‌تر بشن (حذف سمت چپ سرجاش بمونه، بقیه بهش نزدیک بشن) تا
        // فضای بیشتری برای اسم/محتوای آیتم آزاد بشه.
        const actionsWrap = document.createElement('div');
        actionsWrap.className = 'pbc-menu-node-actions';

        const toggleBtn = document.createElement('button');
        toggleBtn.type = 'button'; toggleBtn.className = 'pbc-menu-node-btn';
        toggleBtn.title = isActive ? 'غیرفعال کردن' : 'فعال کردن';
        toggleBtn.innerHTML = '<i class="ti ti-article-off"></i>';
        toggleBtn.addEventListener('click', () => menusToggleActive(path));
        actionsWrap.appendChild(toggleBtn);

        if (depth < 3) {
            const addChildBtn = document.createElement('button');
            addChildBtn.type = 'button'; addChildBtn.className = 'pbc-menu-node-btn';
            addChildBtn.title = 'افزودن زیرمنو';
            addChildBtn.innerHTML = '<i class="ti ti-menu-3"></i>';
            addChildBtn.addEventListener('click', () => menusOpenPicker(path));
            actionsWrap.appendChild(addChildBtn);
        }

        const editBtn = document.createElement('button');
        editBtn.type = 'button'; editBtn.className = 'pbc-menu-node-btn';
        editBtn.title = 'ویرایش';
        editBtn.innerHTML = '<i class="ti ti-filter-2-edit"></i>';
        editBtn.addEventListener('click', () => menusToggleEditForm(li, path));
        actionsWrap.appendChild(editBtn);

        const delBtn = document.createElement('button');
        delBtn.type = 'button'; delBtn.className = 'pbc-menu-node-btn is-danger';
        delBtn.title = 'حذف';
        delBtn.innerHTML = '<i class="ti ti-square-x"></i>';
        delBtn.addEventListener('click', () => menusDeleteNode(path));
        actionsWrap.appendChild(delBtn);

        row.appendChild(actionsWrap);

        li.appendChild(row);

        if (depth < 3) {
            const childUl = document.createElement('ul');
            childUl.className = 'pbc-menu-children';
            childUl.dataset.parentPath = pathStr;
            childUl.dataset.depth = String(depth + 1);
            (node.children || []).forEach((child, idx) => childUl.appendChild(menusBuildNodeElement(child, [...path, idx])));
            li.appendChild(childUl);
        }

        return li;
    }

    function menusToggleEditForm(li, path) {
        const existing = li.querySelector(':scope > .pbc-menu-edit-form');
        if (existing) { existing.remove(); menusPanel.editingPath = null; return; }
        li.querySelectorAll('.pbc-menu-edit-form').forEach(f => f.remove());
        const node = menusGetNodeByPath(path);
        menusPanel.editingPath = path;

        const form = document.createElement('div');
        form.className = 'pbc-menu-edit-form';
        form.innerHTML = '<input type="text" class="pb-input" data-field="label" placeholder="برچسب" value="' + menusEscapeHtml(node.label) + '">'
            + '<input type="text" class="pb-input" dir="ltr" data-field="url" placeholder="آدرس URL" value="' + menusEscapeHtml(node.url || '') + '">'
            + (menusPanel.advanced.target
                ? '<select class="pbc-select" data-field="target"><option value="_self"' + (node.target !== '_blank' ? ' selected' : '') + '>همان تب</option><option value="_blank"' + (node.target === '_blank' ? ' selected' : '') + '>تب جدید</option></select>'
                : '')
            + (menusPanel.advanced.titleAttr ? '<input type="text" class="pb-input" data-field="_titleAttr" placeholder="صفت عنوان (توضیحی، ذخیره نمی‌شود)">' : '')
            + (menusPanel.advanced.cssClass ? '<input type="text" class="pb-input" dir="ltr" data-field="_cssClass" placeholder="کلاس CSS (توضیحی، ذخیره نمی‌شود)">' : '')
            + (menusPanel.advanced.xfn ? '<input type="text" class="pb-input" dir="ltr" data-field="_xfn" placeholder="پیوندهای همسو / XFN (توضیحی، ذخیره نمی‌شود)">' : '')
            + (menusPanel.advanced.description ? '<textarea class="pb-input" data-field="_description" placeholder="توضیح (توضیحی، ذخیره نمی‌شود)" rows="2" style="resize:vertical"></textarea>' : '')
            + '<div style="display:flex;gap:8px"><button type="button" class="pbc-btn-small" data-action="save">ذخیره</button><button type="button" class="pbc-btn-small" data-action="cancel">انصراف</button></div>';

        form.querySelector('[data-action="save"]').addEventListener('click', () => {
            node.label = form.querySelector('[data-field="label"]').value.trim() || node.label;
            node.url = form.querySelector('[data-field="url"]').value.trim() || null;
            const targetField = form.querySelector('[data-field="target"]');
            if (targetField) node.target = targetField.value;
            menusRenderTree();
            menusPersist();
        });
        form.querySelector('[data-action="cancel"]').addEventListener('click', () => { menusPanel.editingPath = null; menusRenderTree(); });

        li.appendChild(form);
    }

    function menusToggleActive(path) {
        const node = menusGetNodeByPath(path);
        node.is_active = node.is_active === false;
        menusRenderTree();
        menusPersist();
    }

    function menusDeleteNode(path) {
        if (!confirm('این آیتم (و زیرمنوهایش) حذف شود؟')) return;
        const parentPath = path.slice(0, -1);
        const arr = menusArrayFor(parentPath);
        arr.splice(path[path.length - 1], 1);
        menusRenderTree();
        menusPersist();
    }

    function menusInitSortables() {
        menusPanel.sortables.forEach(s => s.destroy());
        menusPanel.sortables = [];
        const tree = document.getElementById('pbcMenusEditorTree');
        const lists = [tree, ...tree.querySelectorAll('.pbc-menu-children')];
        lists.forEach(ul => {
            menusPanel.sortables.push(Sortable.create(ul, {
                group: 'pbc-menu-items',
                handle: '.pbc-menu-node-handle',
                animation: 150,
                forceFallback: true,
                fallbackTolerance: 3,
                onMove: (evt) => menusHandleMove(evt),
                onEnd: (evt) => menusHandleEnd(evt),
            }));
        });
    }
    function menusHandleMove(evt) {
        const toDepth = parseInt(evt.to.dataset.depth || '1', 10);
        if (toDepth > 3) return false;
        if (toDepth === 3 && evt.dragged?.dataset?.path) {
            const draggedNode = menusGetNodeByPath(JSON.parse(evt.dragged.dataset.path));
            if (draggedNode?.children?.length > 0) return false;
        }
        return true;
    }
    function menusHandleEnd(evt) {
        const fromPath = JSON.parse(evt.from.dataset.parentPath || '[]');
        const toPath = JSON.parse(evt.to.dataset.parentPath || '[]');
        const fromArr = menusArrayFor(fromPath);
        const toArr = menusArrayFor(toPath);
        const [moved] = fromArr.splice(evt.oldIndex, 1);
        toArr.splice(evt.newIndex, 0, moved);
        menusRenderTree();
        menusPersist();
    }

    async function menusPersist() {
        const savingEl = document.getElementById('pbcMenusEditorSaving');
        savingEl.style.display = '';
        const { ok, data } = await menusApiFetch(window.pbcMenusItemsUpdateUrlTemplate.replace('__ID__', menusPanel.currentMenu.id), {
            method: 'PUT',
            body: JSON.stringify({ items: menusPanel.currentMenu.items }),
        });
        if (!ok || !data.success) {
            alert('ذخیره‌سازی با خطا مواجه شد.' + (menusApiErrorMessage(data, '') ? '\n' + menusApiErrorMessage(data, '') : ''));
        } else {
            menusPanel.currentMenu.items = data.items;
        }
        savingEl.style.display = 'none';
        await menusLoadPanelData();
    }

    // فیلتر سمت-کلاینتِ لیست‌های آماده (دسته‌ها/برچسب‌ها/دسته‌بندی
    // محصولات/برچسب‌های محصولات/پیوندهای میانبر) — این‌ها بر خلاف
    // برگه‌ها/نوشته‌ها/محصولات، از اول کامل و بدون serversearch لود
    // می‌شن، پس «جستجو» یعنی فیلتر ردیف‌های همون DOM موجود، نه fetch
    // جدید. وضعیت چک‌باکس‌ها (Set های انتخاب) دست‌نخورده می‌مونه چون
    // فقط نمایش (`display`) عوض می‌شه، نه دیتا.
    function menusFilterCheckRows(listId, query) {
        const q = (query || '').trim();
        document.querySelectorAll('#' + listId + ' .pbc-menu-picker-check-row').forEach(row => {
            const text = row.querySelector('span').textContent;
            row.style.display = (q === '' || text.includes(q)) ? '' : 'none';
        });
    }
    [
        ['pbcMenuPickerCategoriesSearch', 'pbcMenuPickerCategoriesSearchBtn', 'pbcMenuPickerCategoriesList'],
        ['pbcMenuPickerTagsSearch', 'pbcMenuPickerTagsSearchBtn', 'pbcMenuPickerTagsList'],
        ['pbcMenuPickerProductCategoriesSearch', 'pbcMenuPickerProductCategoriesSearchBtn', 'pbcMenuPickerProductCategoriesList'],
        ['pbcMenuPickerProductTagsSearch', 'pbcMenuPickerProductTagsSearchBtn', 'pbcMenuPickerProductTagsList'],
        ['pbcMenuPickerRoutesSearch', 'pbcMenuPickerRoutesSearchBtn', 'pbcMenuPickerRoutesList'],
    ].forEach(([inputId, btnId, listId]) => {
        const input = document.getElementById(inputId);
        input.addEventListener('input', () => menusFilterCheckRows(listId, input.value));
        document.getElementById(btnId).addEventListener('click', () => menusFilterCheckRows(listId, input.value));
    });

    /* ───────────── پاپ‌آپ «افزودن موارد» ───────────── */
    let menusPickerParentPath = [];
    function menusOpenPicker(parentPath) {
        menusPickerParentPath = parentPath || [];
        menusPanel.pickerPagesSelected.clear();
        menusPanel.pickerPostsSelected.clear();
        menusPanel.pickerProductsSelected.clear();
        menusPanel.pickerCategoriesSelected.clear();
        menusPanel.pickerTagsSelected.clear();
        menusPanel.pickerProductCategoriesSelected.clear();
        menusPanel.pickerProductTagsSelected.clear();
        menusPanel.pickerRoutesSelected.clear();
        document.getElementById('pbcMenuPickerCustomLabel').value = '';
        document.getElementById('pbcMenuPickerCustomUrl').value = '';
        document.getElementById('pbcMenuPickerGroupSearch').value = '';
        menusApplyPickerGroupFilter('');
        ['pbcMenuPickerPagesSearch', 'pbcMenuPickerPostsSearch', 'pbcMenuPickerProductsSearch',
         'pbcMenuPickerCategoriesSearch', 'pbcMenuPickerTagsSearch', 'pbcMenuPickerProductCategoriesSearch',
         'pbcMenuPickerProductTagsSearch', 'pbcMenuPickerRoutesSearch'].forEach(id => {
            document.getElementById(id).value = '';
        });
        menusRenderPickerCategories();
        menusRenderPickerTags();
        menusRenderPickerProductCategories();
        menusRenderPickerProductTags();
        menusRenderPickerRoutes();
        menusSearchPickerPages('');
        menusSearchPickerPosts('');
        menusSearchPickerProducts('');
        document.getElementById('pbcMenuPickerOverlay').classList.add('is-open');
    }
    document.getElementById('pbcMenusEditorAddItemsBtn').addEventListener('click', () => menusOpenPicker([]));
    document.getElementById('pbcMenuPickerClose').addEventListener('click', () => {
        document.getElementById('pbcMenuPickerOverlay').classList.remove('is-open');
    });
    // طبق قانون دائمی این پنل: فقط یک آکاردئون می‌تونه باز بمونه —
    // کلیک روی هرکدوم، همه‌ی بقیه رو می‌بنده، بعد اگه خودش قبلاً بسته
    // بود بازش می‌کنه (کلیک دوباره روی همون یکی که بازه، می‌بندتش).
    document.querySelectorAll('.pbc-menu-picker-accordion-head').forEach(head => {
        head.addEventListener('click', () => {
            const body = document.getElementById('pbcMenuPicker' + head.dataset.pickerSection.charAt(0).toUpperCase() + head.dataset.pickerSection.slice(1) + 'Body');
            const wasOpen = body.classList.contains('is-open');
            document.querySelectorAll('.pbc-menu-picker-accordion-body').forEach(b => b.classList.remove('is-open'));
            if (!wasOpen) body.classList.add('is-open');
        });
    });
    // جستجوی سراسریِ گروه‌ها — عیناً همون الگوی جستجوی «پنل لیست
    // المان‌ها»ی آرت‌منتور (فیلتر روی عنوان گروه‌ها، نه یک جستجوی
    // متقاطع همه‌ی محتوا).
    function menusApplyPickerGroupFilter(query) {
        const q = (query || '').trim();
        const heads = Array.from(document.querySelectorAll('[data-picker-group]'));
        let anyVisible = false;
        heads.forEach(head => {
            const body = document.getElementById('pbcMenuPicker' + head.dataset.pickerSection.charAt(0).toUpperCase() + head.dataset.pickerSection.slice(1) + 'Body');
            const matches = q === '' || head.textContent.includes(q);
            head.style.display = matches ? '' : 'none';
            if (body) body.style.display = matches ? '' : 'none';
            if (matches) anyVisible = true;
        });
        document.getElementById('pbcMenuPickerGroupEmpty').style.display = anyVisible ? 'none' : '';
    }
    document.getElementById('pbcMenuPickerGroupSearch').addEventListener('input', function () {
        menusApplyPickerGroupFilter(this.value);
    });

    function menusAddNodesToTree(nodes) {
        if (nodes.length === 0) return;
        const arr = menusArrayFor(menusPickerParentPath);
        nodes.forEach(n => arr.push({ label: n.label, url: n.url, target: '_self', is_active: true, children: [] }));
        menusRenderTree();
        menusPersist();
        document.getElementById('pbcMenuPickerOverlay').classList.remove('is-open');
    }

    document.getElementById('pbcMenuPickerCustomAdd').addEventListener('click', () => {
        const label = document.getElementById('pbcMenuPickerCustomLabel').value.trim();
        const url = document.getElementById('pbcMenuPickerCustomUrl').value.trim();
        if (!label) { alert('عنوان را وارد کنید.'); return; }
        menusAddNodesToTree([{ label, url: url || null }]);
    });

    let menusPickerPagesTimer = null;
    document.getElementById('pbcMenuPickerPagesSearch').addEventListener('input', function () {
        clearTimeout(menusPickerPagesTimer);
        const q = this.value;
        menusPickerPagesTimer = setTimeout(() => menusSearchPickerPages(q), 250);
    });
    // دکمه‌ی جستجو — طبق درخواست صریح کاربر، همیشه کنار باکس متنی هست
    // (یک خط)، جدا از دیبانس خودکار، برای جستجوی فوری با کلیک.
    document.getElementById('pbcMenuPickerPagesSearchBtn').addEventListener('click', () => {
        clearTimeout(menusPickerPagesTimer);
        menusSearchPickerPages(document.getElementById('pbcMenuPickerPagesSearch').value);
    });
    let menusPickerPagesRequestId = 0;
    async function menusSearchPickerPages(q) {
        // 🐛 پاسخ‌های fetch ممکنه به ترتیب ارسال نرسن — بدون این محافظ،
        // یک جستجوی قدیمی‌تر (مثلاً همون q='' اولیه‌ی باز شدن پاپ‌آپ)
        // می‌تونه دیرتر از یک جستجوی جدیدتر برگرده و لیست فیلترشده رو
        // بی‌صدا با نتیجه‌ی قدیمی/کامل بازنویسی کنه.
        const requestId = ++menusPickerPagesRequestId;
        const { data } = await menusApiFetch(window.pbcMenusPagesSearchUrl + '?q=' + encodeURIComponent(q || ''));
        if (requestId !== menusPickerPagesRequestId) return;
        menusPanel.pickerPagesResults = Array.isArray(data) ? data : [];
        menusRenderPickerPages();
    }
    function menusRenderPickerPages() {
        const list = document.getElementById('pbcMenuPickerPagesList');
        if (menusPanel.pickerPagesResults.length === 0) {
            list.innerHTML = '<p style="font-size:11.5px;color:#6b7684;padding:6px 0">برگه‌ای پیدا نشد.</p>';
            return;
        }
        list.innerHTML = menusPanel.pickerPagesResults.map(p => (
            '<label class="pbc-menu-picker-check-row"><span>' + menusEscapeHtml(p.label) + '</span>'
            + '<input type="checkbox" class="pbc-checkbox" data-page-id="' + p.id + '"' + (menusPanel.pickerPagesSelected.has(p.id) ? ' checked' : '') + '></label>'
        )).join('');
        list.querySelectorAll('[data-page-id]').forEach(cb => {
            cb.addEventListener('change', () => {
                const id = +cb.dataset.pageId;
                if (cb.checked) menusPanel.pickerPagesSelected.add(id); else menusPanel.pickerPagesSelected.delete(id);
            });
        });
    }
    document.getElementById('pbcMenuPickerPagesAdd').addEventListener('click', () => {
        const nodes = menusPanel.pickerPagesResults.filter(p => menusPanel.pickerPagesSelected.has(p.id));
        menusAddNodesToTree(nodes);
    });

    // «نوشته‌ها» — عیناً همون الگوی «برگه‌ها» (جستجوی debounce‌شده +
    // sequence-guard در برابر race condition پاسخ‌های fetch).
    let menusPickerPostsTimer = null;
    document.getElementById('pbcMenuPickerPostsSearch').addEventListener('input', function () {
        clearTimeout(menusPickerPostsTimer);
        const q = this.value;
        menusPickerPostsTimer = setTimeout(() => menusSearchPickerPosts(q), 250);
    });
    document.getElementById('pbcMenuPickerPostsSearchBtn').addEventListener('click', () => {
        clearTimeout(menusPickerPostsTimer);
        menusSearchPickerPosts(document.getElementById('pbcMenuPickerPostsSearch').value);
    });
    let menusPickerPostsRequestId = 0;
    async function menusSearchPickerPosts(q) {
        const requestId = ++menusPickerPostsRequestId;
        const { data } = await menusApiFetch(window.pbcMenusPostsSearchUrl + '?q=' + encodeURIComponent(q || ''));
        if (requestId !== menusPickerPostsRequestId) return;
        menusPanel.pickerPostsResults = Array.isArray(data) ? data : [];
        menusRenderPickerPosts();
    }
    function menusRenderPickerPosts() {
        const list = document.getElementById('pbcMenuPickerPostsList');
        if (menusPanel.pickerPostsResults.length === 0) {
            list.innerHTML = '<p style="font-size:11.5px;color:#6b7684;padding:6px 0">نوشته‌ای پیدا نشد.</p>';
            return;
        }
        list.innerHTML = menusPanel.pickerPostsResults.map(p => (
            '<label class="pbc-menu-picker-check-row"><span>' + menusEscapeHtml(p.label) + '</span>'
            + '<input type="checkbox" class="pbc-checkbox" data-post-id="' + p.id + '"' + (menusPanel.pickerPostsSelected.has(p.id) ? ' checked' : '') + '></label>'
        )).join('');
        list.querySelectorAll('[data-post-id]').forEach(cb => {
            cb.addEventListener('change', () => {
                const id = +cb.dataset.postId;
                if (cb.checked) menusPanel.pickerPostsSelected.add(id); else menusPanel.pickerPostsSelected.delete(id);
            });
        });
    }
    document.getElementById('pbcMenuPickerPostsAdd').addEventListener('click', () => {
        const nodes = menusPanel.pickerPostsResults.filter(p => menusPanel.pickerPostsSelected.has(p.id));
        menusAddNodesToTree(nodes);
    });

    // «محصولات» — عیناً همون الگو، از `Modules\Shop\Models\Product` واقعی.
    let menusPickerProductsTimer = null;
    document.getElementById('pbcMenuPickerProductsSearch').addEventListener('input', function () {
        clearTimeout(menusPickerProductsTimer);
        const q = this.value;
        menusPickerProductsTimer = setTimeout(() => menusSearchPickerProducts(q), 250);
    });
    document.getElementById('pbcMenuPickerProductsSearchBtn').addEventListener('click', () => {
        clearTimeout(menusPickerProductsTimer);
        menusSearchPickerProducts(document.getElementById('pbcMenuPickerProductsSearch').value);
    });
    let menusPickerProductsRequestId = 0;
    async function menusSearchPickerProducts(q) {
        const requestId = ++menusPickerProductsRequestId;
        const { data } = await menusApiFetch(window.pbcMenusProductsSearchUrl + '?q=' + encodeURIComponent(q || ''));
        if (requestId !== menusPickerProductsRequestId) return;
        menusPanel.pickerProductsResults = Array.isArray(data) ? data : [];
        menusRenderPickerProducts();
    }
    function menusRenderPickerProducts() {
        const list = document.getElementById('pbcMenuPickerProductsList');
        if (menusPanel.pickerProductsResults.length === 0) {
            list.innerHTML = '<p style="font-size:11.5px;color:#6b7684;padding:6px 0">محصولی پیدا نشد.</p>';
            return;
        }
        list.innerHTML = menusPanel.pickerProductsResults.map(p => (
            '<label class="pbc-menu-picker-check-row"><span>' + menusEscapeHtml(p.label) + '</span>'
            + '<input type="checkbox" class="pbc-checkbox" data-product-id="' + p.id + '"' + (menusPanel.pickerProductsSelected.has(p.id) ? ' checked' : '') + '></label>'
        )).join('');
        list.querySelectorAll('[data-product-id]').forEach(cb => {
            cb.addEventListener('change', () => {
                const id = +cb.dataset.productId;
                if (cb.checked) menusPanel.pickerProductsSelected.add(id); else menusPanel.pickerProductsSelected.delete(id);
            });
        });
    }
    document.getElementById('pbcMenuPickerProductsAdd').addEventListener('click', () => {
        const nodes = menusPanel.pickerProductsResults.filter(p => menusPanel.pickerProductsSelected.has(p.id));
        menusAddNodesToTree(nodes);
    });

    function menusRenderPickerCategories() {
        const list = document.getElementById('pbcMenuPickerCategoriesList');
        const opts = menusPanel.currentMenu.categoryOptions || [];
        if (opts.length === 0) { list.innerHTML = '<p style="font-size:11.5px;color:#6b7684;padding:6px 0">دسته‌بندی‌ای وجود ندارد.</p>'; return; }
        list.innerHTML = opts.map((o, idx) => (
            '<label class="pbc-menu-picker-check-row"><span>' + menusEscapeHtml(o.label) + '</span>'
            + '<input type="checkbox" class="pbc-checkbox" data-cat-idx="' + idx + '"' + (menusPanel.pickerCategoriesSelected.has(idx) ? ' checked' : '') + '></label>'
        )).join('');
        list.querySelectorAll('[data-cat-idx]').forEach(cb => {
            cb.addEventListener('change', () => {
                const idx = +cb.dataset.catIdx;
                if (cb.checked) menusPanel.pickerCategoriesSelected.add(idx); else menusPanel.pickerCategoriesSelected.delete(idx);
            });
        });
    }
    document.getElementById('pbcMenuPickerCategoriesAdd').addEventListener('click', () => {
        const opts = menusPanel.currentMenu.categoryOptions || [];
        const nodes = opts.filter((o, idx) => menusPanel.pickerCategoriesSelected.has(idx));
        menusAddNodesToTree(nodes);
    });

    // «برچسب‌ها» (تگ‌های واقعیِ وبلاگ) — دقیقاً همون الگوی «دسته‌ها».
    function menusRenderPickerTags() {
        const list = document.getElementById('pbcMenuPickerTagsList');
        const opts = menusPanel.currentMenu.tagOptions || [];
        if (opts.length === 0) { list.innerHTML = '<p style="font-size:11.5px;color:#6b7684;padding:6px 0">برچسبی وجود ندارد.</p>'; return; }
        list.innerHTML = opts.map((o, idx) => (
            '<label class="pbc-menu-picker-check-row"><span>' + menusEscapeHtml(o.label) + '</span>'
            + '<input type="checkbox" class="pbc-checkbox" data-tag-idx="' + idx + '"' + (menusPanel.pickerTagsSelected.has(idx) ? ' checked' : '') + '></label>'
        )).join('');
        list.querySelectorAll('[data-tag-idx]').forEach(cb => {
            cb.addEventListener('change', () => {
                const idx = +cb.dataset.tagIdx;
                if (cb.checked) menusPanel.pickerTagsSelected.add(idx); else menusPanel.pickerTagsSelected.delete(idx);
            });
        });
    }
    document.getElementById('pbcMenuPickerTagsAdd').addEventListener('click', () => {
        const opts = menusPanel.currentMenu.tagOptions || [];
        const nodes = opts.filter((o, idx) => menusPanel.pickerTagsSelected.has(idx));
        menusAddNodesToTree(nodes);
    });

    // «دسته‌بندی محصولات» — دقیقاً همون الگو، از `ProductCategory` واقعی.
    function menusRenderPickerProductCategories() {
        const list = document.getElementById('pbcMenuPickerProductCategoriesList');
        const opts = menusPanel.currentMenu.productCategoryOptions || [];
        if (opts.length === 0) { list.innerHTML = '<p style="font-size:11.5px;color:#6b7684;padding:6px 0">دسته‌بندی محصولی وجود ندارد.</p>'; return; }
        list.innerHTML = opts.map((o, idx) => (
            '<label class="pbc-menu-picker-check-row"><span>' + menusEscapeHtml(o.label) + '</span>'
            + '<input type="checkbox" class="pbc-checkbox" data-pcat-idx="' + idx + '"' + (menusPanel.pickerProductCategoriesSelected.has(idx) ? ' checked' : '') + '></label>'
        )).join('');
        list.querySelectorAll('[data-pcat-idx]').forEach(cb => {
            cb.addEventListener('change', () => {
                const idx = +cb.dataset.pcatIdx;
                if (cb.checked) menusPanel.pickerProductCategoriesSelected.add(idx); else menusPanel.pickerProductCategoriesSelected.delete(idx);
            });
        });
    }
    document.getElementById('pbcMenuPickerProductCategoriesAdd').addEventListener('click', () => {
        const opts = menusPanel.currentMenu.productCategoryOptions || [];
        const nodes = opts.filter((o, idx) => menusPanel.pickerProductCategoriesSelected.has(idx));
        menusAddNodesToTree(nodes);
    });

    // «برچسب‌های محصولات» — دقیقاً همون الگو، از `ProductTag` واقعی.
    // ⚠️ لینک این آیتم‌ها (طبق محدودیت واقعی مستندشده در کنترلر) به
    // صفحه‌ی عمومیِ فروشگاه اشاره می‌کنه، نه یک آرشیو فیلترشده — چون
    // هیچ route ای برای فیلتر محصولات بر اساس برچسب وجود نداره.
    function menusRenderPickerProductTags() {
        const list = document.getElementById('pbcMenuPickerProductTagsList');
        const opts = menusPanel.currentMenu.productTagOptions || [];
        if (opts.length === 0) { list.innerHTML = '<p style="font-size:11.5px;color:#6b7684;padding:6px 0">برچسب محصولی وجود ندارد.</p>'; return; }
        list.innerHTML = opts.map((o, idx) => (
            '<label class="pbc-menu-picker-check-row"><span>' + menusEscapeHtml(o.label) + '</span>'
            + '<input type="checkbox" class="pbc-checkbox" data-ptag-idx="' + idx + '"' + (menusPanel.pickerProductTagsSelected.has(idx) ? ' checked' : '') + '></label>'
        )).join('');
        list.querySelectorAll('[data-ptag-idx]').forEach(cb => {
            cb.addEventListener('change', () => {
                const idx = +cb.dataset.ptagIdx;
                if (cb.checked) menusPanel.pickerProductTagsSelected.add(idx); else menusPanel.pickerProductTagsSelected.delete(idx);
            });
        });
    }
    document.getElementById('pbcMenuPickerProductTagsAdd').addEventListener('click', () => {
        const opts = menusPanel.currentMenu.productTagOptions || [];
        const nodes = opts.filter((o, idx) => menusPanel.pickerProductTagsSelected.has(idx));
        menusAddNodesToTree(nodes);
    });

    function menusRenderPickerRoutes() {
        const list = document.getElementById('pbcMenuPickerRoutesList');
        const opts = menusPanel.currentMenu.routeOptions || [];
        if (opts.length === 0) { list.innerHTML = '<p style="font-size:11.5px;color:#6b7684;padding:6px 0">روتی در دسترس نیست.</p>'; return; }
        list.innerHTML = opts.map((o, idx) => (
            '<label class="pbc-menu-picker-check-row"><span>' + menusEscapeHtml(o.label) + '</span>'
            + '<input type="checkbox" class="pbc-checkbox" data-route-idx="' + idx + '"' + (menusPanel.pickerRoutesSelected.has(idx) ? ' checked' : '') + '></label>'
        )).join('');
        list.querySelectorAll('[data-route-idx]').forEach(cb => {
            cb.addEventListener('change', () => {
                const idx = +cb.dataset.routeIdx;
                if (cb.checked) menusPanel.pickerRoutesSelected.add(idx); else menusPanel.pickerRoutesSelected.delete(idx);
            });
        });
    }
    document.getElementById('pbcMenuPickerRoutesAdd').addEventListener('click', () => {
        const opts = menusPanel.currentMenu.routeOptions || [];
        const nodes = opts.filter((o, idx) => menusPanel.pickerRoutesSelected.has(idx)).map(o => ({ label: o.label, url: o.url }));
        menusAddNodesToTree(nodes);
    });

    // بارگذاری اولیه‌ی لیست فهرست‌ها — همون لحظه‌ی لود صفحه (نه فقط موقع
    // ناوبری)، چون این پنل هیچ داده‌ی server-render شده‌ای نداره.
    menusLoadPanelData();
    // «نمایش خصوصیات پیشرفته فهرست» یک تنظیم سراسری/مشترکه (نه مخصوص یک
    // فهرست خاص) — چرخ‌دنده‌ش الان روی صفحه‌ی اول «فهرست‌ها» نشسته، پس
    // فقط یک‌بار همین‌جا رندر می‌شه، نه هر بار که یک فهرست خاص باز می‌شه.
    menusRenderAdvancedToggles();

    /* ═══════════════════════════════════════════════════════════════
       «ابزارک‌ها» — روی همون سیستم واقعیِ Widget/WidgetZone کار می‌کنه
       (نه یک Setting تزئینی)، دقیقاً همون تصمیم معماری «فهرست‌ها».
       فقط zoneهای واقعیِ فوتر (footer-col-1/2/3) نمایش داده می‌شن، چون
       فقط همین‌ها توی مرجع کاربر دیده شدن.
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
        { label: 'RSS', type: null },
        { label: 'اسلایدر', type: null },
        { label: 'آخرین دیدگاه ها', type: null },
        { label: 'ابر برچسب', type: null },
        { label: 'ابرچسب محصول', type: null },
        { label: 'اطلاعات', type: null },
        { label: 'بایگانی ها', type: null },
        { label: 'برگه ها', type: null },
        { label: 'بلوک', type: null },
        { label: 'بندانگشتی برند آرت شاپ', type: null },
        { label: 'تصویر', type: null },
        { label: 'تقویم', type: null },
        { label: 'توضیحات برند آرت شاپ', type: null },
        { label: 'جستجو', type: null },
        { label: 'جستجوی محصول', type: null },
        { label: 'دسته ها', type: null },
        { label: 'دسته های محصول', type: null },
        { label: 'سبد خرید', type: null },
        { label: 'صوت', type: null },
        { label: 'فیلم', type: null },
        { label: 'فهرست راهبردی', type: null },
        { label: 'فهرست محصولات', type: null },
        { label: 'فهرست محصولات اخیراً مشاهده شده', type: null },
        { label: 'فیلتر محصولات بر اساس امتیاز', type: null },
        { label: 'فیلتر محصولات بر اساس قیمت', type: null },
        { label: 'فیلترهای فعال محصول', type: null },
        { label: 'فیلتر کردن محصولات بر اساس صفت', type: null },
        { label: 'متن', type: 'html' },
        { label: 'محصولات بر اساس لیست امتیاز', type: null },
        { label: 'منوی لایه ای برند آرت شاپ', type: null },
        { label: 'نقدهای محصول اخیر', type: null },
        { label: 'نوشته های تازه', type: 'recent_posts' },
        { label: 'کتابخانه آرت منتور', type: null },
    ];
    const WIDGET_TYPE_LABELS = { menu: 'منو', social: 'شبکه اجتماعی', html: 'HTML', text: 'متن', recent_posts: 'نوشته‌های تازه', links: 'پیوندها', about: 'درباره ما', ads: 'تبلیغات ساده', hours: 'ساعات کاری', 'fancy-list': 'لیست شیک', 'custom-menu-list': 'لیست منوی دلخواه', 'posts-list': 'لیست نوشته ها', 'page-content': 'محتوای صفحه', 'custom-menu': 'منوی دلخواه', portfolio: 'نمونه کارها', 'login-register': 'ورود-ثبت نام', 'post-carousel': 'پست ها و چرخ و فلک', gallery: 'گالری' };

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
    /* «بدون جعبه» (Capture127) — ساده‌ترین ویرایشگر: فقط یک باکس متنی
       ساده (بدون عنوان، بدون تب دیداری/کد/رسانه) + ۴ سوییچ مشترک. */
    function widgetsRenderPlainHtmlFields(w) {
        const s = w.settings;
        const toggle = (field, label) => (
            '<div class="pbc-widget-toggle-row">'
            + '<label style="margin:0;font-size:11px;color:#dfe4ea">' + label + '</label>'
            + '<button type="button" class="pbc-toggle-pill pbc-toggle-pill-sm' + (s[field] ? ' is-active' : '') + '" data-widget-toggle="' + field + '">' + (s[field] ? 'فعال' : 'غیرفعال') + '</button>'
            + '</div>'
        );
        return '<div class="pbc-field" style="padding:10px 0">'
            + '<label style="display:block;margin:0 0 6px;font-size:11px;color:#dfe4ea">محتوا</label>'
            + '<textarea class="pbc-input" data-widget-plain-content style="width:100%;min-height:90px;resize:vertical" rows="4">' + menusEscapeHtml(w.content || '') + '</textarea>'
            + '</div>'
            + toggle('hideTitle', 'عنوان پنهان شود؟')
            + toggle('removeContainer', 'کانتینر حذف شود؟')
            + toggle('centerMobile', 'وسط چین شدن در موبایل؟')
            + toggle('hideMobile', 'در موبایل مخفی شود؟');
    }
    function widgetsRenderHtmlFields(w) {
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
            + '<div class="pbc-field" style="padding:10px 0">'
            + '<div style="display:flex;align-items:center;gap:6px;margin-bottom:0">'
            + '<button type="button" class="pbc-rt-tab is-active" data-rt-tab="visual">دیداری</button>'
            + '<button type="button" class="pbc-rt-tab" data-rt-tab="code">کد</button>'
            + '<button type="button" class="pbc-btn-small" data-widget-media="' + w.id + '" style="margin-right:auto"><i class="fa-solid fa-photo-film"></i> افزودن رسانه</button>'
            + '</div>'
            + '<div class="pbc-rt-toolbar">'
            + '<button type="button" data-rt-cmd="createLink" title="لینک"><i class="fa-solid fa-link"></i></button>'
            + '<button type="button" data-rt-cmd="insertOrderedList" title="لیست شماره‌دار"><i class="fa-solid fa-list-ol"></i></button>'
            + '<button type="button" data-rt-cmd="insertUnorderedList" title="لیست"><i class="fa-solid fa-list-ul"></i></button>'
            + '<button type="button" data-rt-cmd="italic" title="ایتالیک"><i class="fa-solid fa-italic"></i></button>'
            + '<button type="button" data-rt-cmd="bold" title="ضخیم"><i class="fa-solid fa-bold"></i></button>'
            + '</div>'
            + '<div class="pbc-rt-visual" contenteditable="true" data-rt-visual>' + (w.content || '') + '</div>'
            + '<textarea class="pbc-rt-code" data-rt-code style="display:none">' + menusEscapeHtml(w.content || '') + '</textarea>'
            + '</div>'
            + toggle('hideTitle', 'عنوان پنهان شود؟')
            + toggle('removeContainer', 'کانتینر حذف شود؟')
            + toggle('centerMobile', 'وسط چین شدن در موبایل؟')
            + toggle('hideMobile', 'در موبایل مخفی شود؟');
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
        const contentPayload = (w.type === 'about' || w.type === 'ads' || w.type === 'hours' || w.type === 'social' || w.type === 'fancy-list' || w.type === 'custom-menu-list' || w.type === 'posts-list' || w.type === 'page-content' || w.type === 'custom-menu' || w.type === 'portfolio' || w.type === 'login-register' || w.type === 'post-carousel' || w.type === 'gallery') ? JSON.stringify(w.content || {}) : w.content;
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

        // «بدون جعبه» — باکس متنی ساده، بدون تب دیداری/کد. رندرر واقعی
        // (type=html) این محتوا رو بدون escape چاپ می‌کنه، پس پیش‌نمایش
        // زنده هم باید دقیقاً همون رفتار رو داشته باشه (نه escape‌شده).
        const plainContentEl = node.querySelector('[data-widget-plain-content]');
        if (plainContentEl) {
            plainContentEl.addEventListener('input', () => {
                w.content = plainContentEl.value;
                sendPreview('widget_content', { id: w.id, html: w.content });
                widgetsMarkDirty(w.id);
            });
        }

        // دیداری/کد — دو نمای مستقل از یک محتوای واحد؛ سوییچ تب فقط
        // نمایش/عدم‌نمایش رو عوض می‌کنه، هر دو همیشه sync هستن.
        const visualEl = node.querySelector('[data-rt-visual]');
        const codeEl = node.querySelector('[data-rt-code]');
        const tabButtons = node.querySelectorAll('[data-rt-tab]');
        if (visualEl && codeEl) {
            tabButtons.forEach(btn => {
                btn.addEventListener('click', () => {
                    tabButtons.forEach(b => b.classList.toggle('is-active', b === btn));
                    const isVisual = btn.dataset.rtTab === 'visual';
                    visualEl.style.display = isVisual ? '' : 'none';
                    codeEl.style.display = isVisual ? 'none' : '';
                });
            });
            const onContentChange = (html) => {
                w.content = html;
                sendPreview('widget_content', { id: w.id, html: w.content });
                widgetsMarkDirty(w.id);
            };
            visualEl.addEventListener('input', () => {
                codeEl.value = visualEl.innerHTML;
                onContentChange(visualEl.innerHTML);
            });
            codeEl.addEventListener('input', () => {
                visualEl.innerHTML = codeEl.value;
                onContentChange(codeEl.value);
            });
            node.querySelectorAll('[data-rt-cmd]').forEach(btn => {
                btn.addEventListener('click', () => {
                    visualEl.focus();
                    const cmd = btn.dataset.rtCmd;
                    if (cmd === 'createLink') {
                        const url = prompt('آدرس لینک؟', 'https://');
                        if (!url) return;
                        document.execCommand('createLink', false, url);
                    } else {
                        document.execCommand(cmd, false, null);
                    }
                    codeEl.value = visualEl.innerHTML;
                    onContentChange(visualEl.innerHTML);
                });
            });
            const mediaBtn = node.querySelector('[data-widget-media]');
            if (mediaBtn) {
                mediaBtn.addEventListener('click', () => {
                    window.openMediaPicker({
                        folder: 'widgets',
                        multiple: false,
                        onSelect: (file) => {
                            visualEl.focus();
                            visualEl.innerHTML += '<img src="' + file.url + '" alt="' + menusEscapeHtml(file.name || '') + '" style="max-width:100%">';
                            codeEl.value = visualEl.innerHTML;
                            onContentChange(visualEl.innerHTML);
                        },
                    });
                });
            }
        }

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
    document.getElementById('pbcCookieNoticePosition').addEventListener('change', function () {
        draft.cookie_notice_position = this.value;
        sendPreview('cookie_notice', { position: this.value });
    });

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

    /* ───────────── «عمومی ‹ پیغام کوکی» ───────────── */
    const cookieNoticeNote = document.getElementById('pbcCookieNoticeNote');
    document.getElementById('pbcCookieNoticePosition').addEventListener('change', function () {
        draft.cookie_notice_position = this.value;
        cookieNoticeNote.style.display = this.value === 'disabled' ? 'none' : '';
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
       «لوگو» یک override واقعیه (طبق تصمیم صریح کاربر): وقتی ست بشه،
       جایگزین لوگوی سراسری سایت روی همین قالب می‌شه؛ خالی‌کردنش (×)
       برمی‌گردونه به لوگوی پیش‌فرض. «لوگوی جایگزین» فعلاً فقط
       UI+ذخیره (مقصود دقیقش هنوز روشن نیست — گزارش شد). */
    function syncHeaderLogoPreview(val) {
        const wrap = document.getElementById('pbcHeaderLogoPreview');
        const img = document.getElementById('pbcHeaderLogoPreviewImg');
        if (val) { img.src = val; wrap.style.display = ''; } else { wrap.style.display = 'none'; }
        sendPreview('header_logo_override', val);
    }
    wireImageUploadField('pbcHeaderLogoPick', 'pbcHeaderLogoFile', 'pbcHeaderLogoUrl', 'header_logo_override', syncHeaderLogoPreview);
    document.getElementById('pbcHeaderLogoRemove').addEventListener('click', () => {
        document.getElementById('pbcHeaderLogoUrl').value = '';
        draft.header_logo_override = '';
        syncHeaderLogoPreview('');
    });
    wireImageUploadField('pbcHeaderLogoAltPick', 'pbcHeaderLogoAltFile', 'pbcHeaderLogoAltUrl', 'header_logo_alt_image', val => sendPreview('header_logo_alt_image', val));
    const headerLogoShapeFields = document.getElementById('pbcHeaderLogoShapeFields');
    const headerLogoShapeStateText = document.getElementById('pbcHeaderLogoShapeStateText');
    document.getElementById('pbcHeaderLogoShapeEnabled').addEventListener('change', function () {
        draft.header_logo_shape_effect_enabled = this.checked;
        headerLogoShapeFields.style.display = this.checked ? '' : 'none';
        headerLogoShapeStateText.textContent = this.checked ? 'فعال' : 'غیرفعال';
    });
    document.getElementById('pbcHeaderLogoShapeResize').addEventListener('change', function () {
        draft.header_logo_shape_resize = this.value;
    });
    document.getElementById('pbcHeaderLogoShapeTayesh').addEventListener('change', function () {
        draft.header_logo_shape_tayesh = this.value;
    });

    /* ───────────── «سربرگ ‹ سربرگ (الگوی دلخواه)» ─────────────
       «سربرگ چسبان» پیش‌فرض خاموشه؛ با روشن‌شدنش «چسبان هوشمند»/«چسبان
       دلخواه» با هم نمایان می‌شن (طبق عکس مرجع، بدون تودرتویی بیشتر). */
    document.getElementById('pbcHeaderPatternSelect').addEventListener('change', function () {
        draft.header_pattern_select = this.value;
    });
    document.getElementById('pbcHeaderPatternTabletMobile').addEventListener('change', function () {
        draft.header_pattern_tablet_mobile = this.value;
    });
    document.getElementById('pbcFooterPatternSelect').addEventListener('change', function () {
        draft.footer_pattern_select = this.value;
    });
    document.getElementById('pbcFooterPatternTabletMobile').addEventListener('change', function () {
        draft.footer_pattern_tablet_mobile = this.value;
    });
    const headerStickyFields = document.getElementById('pbcHeaderStickyFields');
    document.getElementById('pbcHeaderStickyEnabled').addEventListener('change', function () {
        draft.header_sticky_enabled = this.checked;
        headerStickyFields.style.display = this.checked ? '' : 'none';
    });
    document.getElementById('pbcHeaderStickySmart').addEventListener('change', function () {
        draft.header_sticky_smart = this.checked;
    });
    document.getElementById('pbcHeaderStickyCustomSelect').addEventListener('change', function () {
        draft.header_sticky_custom_select = this.value;
    });

    /* ───────────── «سربرگ ‹ سربرگ (چسبان)» (Capture245) ───────────── */
    document.getElementById('pbcStickyPageType').addEventListener('change', function () {
        draft.sticky_page_type = this.value;
    });
    document.getElementById('pbcStickyPageSmartEnabled').addEventListener('click', function () {
        const active = !this.classList.contains('is-active');
        this.classList.toggle('is-active', active);
        this.textContent = active ? 'فعال' : 'غیرفعال';
        draft.sticky_page_smart_enabled = active;
    });
    document.getElementById('pbcStickyPageMobileType').addEventListener('change', function () {
        draft.sticky_page_mobile_type = this.value;
    });

    /* ───────────── «سربرگ ‹ سربرگ (موبایل)» (Capture98) ───────────── */
    function wirePillToggle(id, field) {
        document.getElementById(id).addEventListener('click', function () {
            const active = !this.classList.contains('is-active');
            this.classList.toggle('is-active', active);
            this.textContent = active ? 'فعال' : 'غیرفعال';
            draft[field] = active;
        });
    }
    document.getElementById('pbcMobileHeaderBefore').addEventListener('change', function () {
        draft.mobile_header_before = this.value;
    });
    document.getElementById('pbcMobileHeaderAfter').addEventListener('change', function () {
        draft.mobile_header_after = this.value;
    });
    wirePillToggle('pbcMobileAboveSearchFormEnabled', 'mobile_above_search_form_enabled');
    wirePillToggle('pbcMobileAboveAccountEnabled', 'mobile_above_account_enabled');
    wirePillToggle('pbcMobileBelowSocialEnabled', 'mobile_below_social_enabled');
    // پیش‌نمایش زنده‌ی «سربرگ ‹ موبایل» (منوی کشویی بالایی/زیرین + برگه‌ی قبل/بعد)
    function sendMobileOffcanvasPreview() {
        sendPreview('mobile_offcanvas', { aboveSearch: draft.mobile_above_search_form_enabled, aboveAccount: draft.mobile_above_account_enabled, belowSocial: draft.mobile_below_social_enabled, colorMode: draft.mobile_below_color_mode, customText: draft.mobile_below_custom_text });
    }
    ['pbcMobileAboveSearchFormEnabled', 'pbcMobileAboveAccountEnabled', 'pbcMobileBelowSocialEnabled'].forEach(id => document.getElementById(id).addEventListener('click', () => setTimeout(sendMobileOffcanvasPreview, 0)));
    document.getElementById('pbcMobileBelowColorMode').addEventListener('change', () => setTimeout(sendMobileOffcanvasPreview, 0));
    document.getElementById('pbcMobileBelowCustomText').addEventListener('input', () => setTimeout(sendMobileOffcanvasPreview, 0));
    document.getElementById('pbcMobileHeaderBefore').addEventListener('change', function () { sendPreview('mobile_header_pattern', { slot: 'before', select: this.value }); });
    document.getElementById('pbcMobileHeaderAfter').addEventListener('change', function () { sendPreview('mobile_header_pattern', { slot: 'after', select: this.value }); });
    document.getElementById('pbcMobileBelowColorMode').addEventListener('change', function () {
        draft.mobile_below_color_mode = this.value;
    });
    document.getElementById('pbcMobileBelowCustomText').addEventListener('input', function () {
        draft.mobile_below_custom_text = this.value;
    });

    /* ───────────── «سربرگ ‹ سربرگ (تنظیمات بیشتر)» (Capture99) ───────────── */
    wirePillToggle('pbcMenuHoverBgOverlayEnabled', 'menu_hover_bg_overlay_enabled');
    wirePillToggle('pbcMenuHoverOpacityEnabled', 'menu_hover_opacity_enabled');
    document.getElementById('pbcMenuHoverEffect').addEventListener('change', function () {
        draft.menu_hover_effect = this.value;
    });
    document.getElementById('pbcMenuDropdownEffect').addEventListener('change', function () {
        draft.menu_dropdown_effect = this.value;
    });
    document.getElementById('pbcMenuInnerEffect').addEventListener('change', function () {
        draft.menu_inner_effect = this.value;
    });
    document.getElementById('pbcHeaderExtraDashboardSelect').addEventListener('change', function () {
        draft.header_extra_dashboard_select = this.value;
    });
    document.getElementById('pbcHeaderBannerSelect').addEventListener('change', function () {
        draft.header_banner_select = this.value;
    });
    document.getElementById('pbcHeaderBannerContent').addEventListener('input', function () {
        draft.header_banner_content = this.value;
    });
    wirePillToggle('pbcHeaderBannerAlwaysShow', 'header_banner_always_show');
    document.getElementById('pbcHeaderBannerIconPick').addEventListener('click', function () {
        const btn = this;
        openIconPicker(cls => {
            btn.dataset.icon = cls;
            btn.innerHTML = '<i class="' + cls + '"></i>';
            draft.header_banner_icon = cls;
        });
    });

    /* ───────────── «سربرگ ‹ ثابت (ناوبری موبایل)» (Capture100/101/102) ─────────────
       دو repeater مستقل، هر دو عیناً همون معماری `#pbcSocialList»
       (رندر/درگ/دلگیشن جدا، چون شکل آیتم‌هاشون فرق داره): «موارد»
       (عنوان+نوع(آیکون/تصویر)+آیکون‌یا‌تصویر+لینک+زبانه‌جدید) و
       «منوهای داخلی» (فقط عنوان+لینک). */
    document.getElementById('pbcMobileNavEnabled').addEventListener('click', function () {
        const active = !this.classList.contains('is-active');
        this.classList.toggle('is-active', active);
        this.textContent = active ? 'فعال' : 'غیرفعال';
        draft.mobile_nav_enabled = active;
        document.getElementById('pbcMobileNavBody').style.display = active ? '' : 'none';
    });
    document.getElementById('pbcMobileNavItemsTitleMode').addEventListener('change', function () {
        draft.mobile_nav_items_title_mode = this.value;
    });
    wirePillToggle('pbcMobileNavActiveStyleEnabled', 'mobile_nav_active_style_enabled');
    // پیش‌نمایش زنده‌ی «تنظیمات صفحه خانه»: صفحه اصلی با مقادیر پیش‌نویس (بدون ذخیره) دوباره بارگذاری می‌شود
    ['change', 'click'].forEach(ev => document.querySelector('[data-page="home-settings"]').addEventListener(ev, () => setTimeout(() => {
        iframe.src = '/?bs_pv_display=' + encodeURIComponent(draft.home_display || 'static-page') + '&bs_pv_front=' + encodeURIComponent(draft.home_front_page || '');
    }, 200)));
    // پیش‌نمایش زنده‌ی «پروژه‌ها» (بایگانی + تک‌پروژه)
    function sendProjectArchivePreview() {
        sendPreview('project_archive', { titleType: draft.project_title_type, sidebar: draft.project_sidebar, perPage: draft.project_posts_per_page, placeholder: draft.project_placeholder_enabled, excerptBy: draft.project_excerpt_by, excerptLen: draft.project_excerpt_length, readmoreText: draft.project_readmore_text, readmoreIcon: draft.project_readmore_icon, hoverIcon: draft.project_hover_icon });
    }
    function sendProjectSinglePreview() {
        sendPreview('project_single', { sidebar: draft.project_single_sidebar, features: draft.project_single_features, relatedColumns: draft.project_single_related_columns, relatedTitle: draft.project_single_related_title });
    }
    ['click', 'input', 'change'].forEach(ev => {
        document.querySelector('[data-page="project-archive-settings"]').addEventListener(ev, () => setTimeout(sendProjectArchivePreview, 250));
        document.querySelector('[data-page="project-single-settings"]').addEventListener(ev, () => setTimeout(sendProjectSinglePreview, 250));
    });
    // پیش‌نمایش زنده‌ی «هویت سایت»
    function sendSiteIdentityPreview() {
        sendPreview('site_identity', { title: draft.site_identity_title, tagline: draft.site_identity_tagline, icon: draft.site_identity_icon });
    }
    ['click', 'input', 'change'].forEach(ev => document.querySelector('[data-page="site-identity"]').addEventListener(ev, () => setTimeout(sendSiteIdentityPreview, 200)));
    // پیش‌نمایش زنده‌ی «عنوان و راهنمای مسیر» (نوار + ذرات + جداکننده)
    function sendTitleBarPreview() {
        sendPreview('title_bar', { type: draft.title_breadcrumb_type, location: draft.title_breadcrumb_location, hideBreadcrumb: draft.title_breadcrumb_hide, homeType: draft.title_breadcrumb_home_type, homeIcon: draft.title_breadcrumb_home_icon, sepIcon: draft.title_breadcrumb_separator_icon, headerPos: draft.title_breadcrumb_header_position });
    }
    function sendTitleParticlesPreview() {
        sendPreview('title_particles', { enabled: draft.title_breadcrumb_particles_enabled, color: draft.title_breadcrumb_particles_color, shape: draft.title_breadcrumb_particles_shape, sizeMin: draft.title_breadcrumb_particles_size_min, sizeMax: draft.title_breadcrumb_particles_size_max, density: draft.title_breadcrumb_particles_density, speed: draft.title_breadcrumb_particles_speed, opacity: draft.title_breadcrumb_particles_opacity });
    }
    function sendTitleDividerPreview() {
        sendPreview('title_divider', { shape: draft.title_breadcrumb_divider, transform: draft.title_breadcrumb_divider_transform, width: draft.title_breadcrumb_divider_width, height: draft.title_breadcrumb_divider_height, color1: draft.title_breadcrumb_divider_color_1, gap: draft.title_breadcrumb_divider_gap_enabled, priorityTop: draft.title_breadcrumb_divider_priority_top });
    }
    ['click', 'input', 'change'].forEach(ev => {
        document.querySelector('[data-page="header-title-breadcrumb"]').addEventListener(ev, () => setTimeout(() => { sendTitleBarPreview(); sendTitleParticlesPreview(); }, 200));
        document.querySelector('[data-page="header-title-breadcrumb-divider"]').addEventListener(ev, () => setTimeout(sendTitleDividerPreview, 150));
    });
    // پیش‌نمایش زنده‌ی «پاورقی ‹ ابزارک‌ها ‹ ذرات»
    function sendFooterParticlesPreview() {
        sendPreview('footer_particles', { enabled: draft.footer_widgets_particles_enabled, color: draft.footer_widgets_particles_color, shape: draft.footer_widgets_particles_shape, sizeMin: draft.footer_widgets_particles_size_min, sizeMax: draft.footer_widgets_particles_size_max, density: draft.footer_widgets_particles_density, speed: draft.footer_widgets_particles_speed, opacity: draft.footer_widgets_particles_opacity });
    }
    ['click', 'input', 'change'].forEach(ev => document.querySelector('[data-page="footer-widgets"]').addEventListener(ev, () => setTimeout(sendFooterParticlesPreview, 200)));
    // پیش‌نمایش زنده‌ی «پاورقی ‹ جداکننده»
    function sendFooterDividerPreview() {
        sendPreview('footer_divider', { shape: draft.footer_divider, transform: draft.footer_divider_transform, width: draft.footer_divider_width, height: draft.footer_divider_height, color1: draft.footer_divider_color_1, gap: draft.footer_divider_gap_enabled, priorityTop: draft.footer_divider_priority_top });
    }
    ['click', 'input', 'change'].forEach(ev => document.querySelector('[data-page="footer-divider"]').addEventListener(ev, () => setTimeout(sendFooterDividerPreview, 150)));
    // پیش‌نمایش زنده‌ی «تنظیمات بیشتر سربرگ»: افکت‌های منو + بنر
    function sendMenuEffectsPreview() {
        sendPreview('menu_effects', { hover: draft.menu_hover_effect, dropdown: draft.menu_dropdown_effect, inner: draft.menu_inner_effect, opacity: draft.menu_hover_opacity_enabled, overlay: draft.menu_hover_bg_overlay_enabled });
    }
    function sendBannerPreview() {
        sendPreview('header_banner', { select: draft.header_banner_select, content: draft.header_banner_content, always: draft.header_banner_always_show, icon: draft.header_banner_icon });
    }
    ['click', 'input', 'change'].forEach(ev => document.querySelector('[data-page="header-extra"]').addEventListener(ev, () => setTimeout(() => { sendMenuEffectsPreview(); sendBannerPreview(); }, 150)));
    // پیش‌نمایش زنده‌ی «الگوی دلخواه» سربرگ/پاورقی
    [['pbcHeaderPatternSelect', 'pbcHeaderPatternTabletMobile', 'header_pattern'], ['pbcFooterPatternSelect', 'pbcFooterPatternTabletMobile', 'footer_pattern']].forEach(([a, b, f]) => {
        [a, b].forEach(id => document.getElementById(id).addEventListener('change', () => sendPreview(f, { desktop: document.getElementById(a).value, mobile: document.getElementById(b).value })));
    });
    // پیش‌نمایش زنده‌ی «ثابت (ناوبری موبایل)»
    function sendMobileNavPreview() {
        sendPreview('mobile_nav', { enabled: draft.mobile_nav_enabled, items: draft.mobile_nav_items, titleMode: draft.mobile_nav_items_title_mode, activeShape: draft.mobile_nav_active_style_enabled, expand: draft.mobile_nav_expand_enabled, expandIcon: draft.mobile_nav_expand_icon, expandPos: draft.mobile_nav_expand_icon_position, expandSize: draft.mobile_nav_expand_icon_size, inner: draft.mobile_nav_inner_menus });
    }
    window.sendMobileNavPreview = sendMobileNavPreview;
    ['click', 'input', 'change'].forEach(ev => document.querySelector('[data-page="header-fixed-mobile-nav"]').addEventListener(ev, () => setTimeout(sendMobileNavPreview, 120)));
    document.getElementById('pbcMobileNavExpandEnabled').addEventListener('click', function () {
        const active = !this.classList.contains('is-active');
        this.classList.toggle('is-active', active);
        this.textContent = active ? 'فعال' : 'غیرفعال';
        draft.mobile_nav_expand_enabled = active;
        document.getElementById('pbcMobileNavExpandBody').style.display = active ? '' : 'none';
    });
    document.getElementById('pbcMobileNavExpandIconPick').addEventListener('click', function () {
        const btn = this;
        openIconPicker(cls => {
            btn.dataset.icon = cls;
            btn.innerHTML = '<i class="' + cls + '"></i>';
            draft.mobile_nav_expand_icon = cls;
        });
    });
    document.getElementById('pbcMobileNavExpandIconPosition').addEventListener('change', function () {
        draft.mobile_nav_expand_icon_position = this.value;
    });
    wireWidthPair('pbcMobileNavExpandIconSizeNum', 'pbcMobileNavExpandIconSizeRange', 'mobile_nav_expand_icon_size');

    let mobileNavItems = (window.pbcInitialMobileNavItems || []).map(it => ({
        id: it.id || ('mni' + Math.random().toString(36).slice(2)),
        title: it.title || '', type: it.type || 'icon', icon: it.icon || 'fa-solid fa-house',
        image: it.image || '', link: it.link || '', newTab: !!it.newTab, open: false,
    }));
    const mobileNavItemsListEl = document.getElementById('pbcMobileNavItemsList');
    let mobileNavItemsSortable = null;
    function syncMobileNavItemsDraft() {
        draft.mobile_nav_items = mobileNavItems.map(({ open, ...rest }) => rest);
    }
    function mobileNavItemIconFieldHtml(item, idx) {
        return `
            <div class="pbc-field-label" style="margin-bottom:10px">
                <span>آیکون</span>
                <div style="display:flex;align-items:center;gap:8px">
                    <button type="button" class="pbc-social-icon-preview" data-mni-icon-open="${idx}"><i class="${item.icon}"></i></button>
                    <button type="button" class="pbc-btn-small" data-mni-icon-open="${idx}">انتخاب</button>
                </div>
            </div>`;
    }
    function mobileNavItemImageFieldHtml(item, idx) {
        return `
            <div class="pbc-field-label" style="margin-bottom:10px">
                <span>تصویر</span>
                <div style="display:flex;align-items:center;gap:6px;flex:1;max-width:190px;margin-right:10px">
                    <button type="button" class="pbc-btn-small" data-mni-image-pick="${idx}">بارگذاری</button>
                    <input type="file" id="pbcMobileNavItemImageFile_${idx}" accept="image/*" style="display:none">
                    <input type="text" class="pbc-color-hex" style="flex:1;min-width:0" data-mni-field="image" value="${escapeHtml(item.image)}" placeholder="فایلی انتخاب نشده">
                </div>
            </div>`;
    }
    function renderMobileNavItem(item, idx) {
        if (!item.open) {
            const title = item.title.trim() || '(بدون عنوان)';
            return `
                <div class="pbc-social-row" data-idx="${idx}">
                    <button type="button" data-mni-remove="${idx}" title="حذف"><i class="fa-solid fa-xmark"></i></button>
                    <button type="button" data-mni-duplicate="${idx}" title="کپی"><i class="fa-regular fa-copy"></i></button>
                    <span class="pbc-social-row-title" data-mni-expand="${idx}" title="${escapeHtml(title)}">${escapeHtml(title)}</span>
                    <button type="button" data-mni-expand="${idx}" title="باز کردن"><i class="fa-solid fa-chevron-left"></i></button>
                    <button type="button" class="pbc-social-drag-handle" title="جابه‌جایی"><i class="fa-solid fa-bars"></i></button>
                </div>`;
        }
        return `
            <div class="pbc-font-card" data-idx="${idx}" style="margin:0 0 8px">
                <div class="pbc-font-card-header">
                    <span>افزودن</span>
                    <div class="pbc-font-card-header-icons">
                        <button type="button" data-mni-remove="${idx}" title="حذف"><i class="fa-solid fa-xmark"></i></button>
                        <button type="button" data-mni-duplicate="${idx}" title="کپی"><i class="fa-regular fa-copy"></i></button>
                        <button type="button" data-mni-collapse="${idx}" title="جمع‌کردن"><i class="fa-solid fa-chevron-up"></i></button>
                        <button type="button" class="pbc-social-drag-handle" title="جابه‌جایی"><i class="fa-solid fa-bars"></i></button>
                    </div>
                </div>
                <div class="pbc-font-card-body">
                    <div class="pbc-field-label" style="margin-bottom:10px">
                        <span>عنوان</span>
                        <input type="text" class="pbc-color-hex" style="flex:1;max-width:160px" data-mni-field="title" value="${escapeHtml(item.title)}">
                    </div>
                    <div class="pbc-field-label" style="margin-bottom:10px">
                        <span>نوع</span>
                        <select class="pbc-select" data-mni-field="type">
                            <option value="icon" ${item.type === 'icon' ? 'selected' : ''}>آیکون</option>
                            <option value="image" ${item.type === 'image' ? 'selected' : ''}>تصویر</option>
                        </select>
                    </div>
                    ${item.type === 'image' ? mobileNavItemImageFieldHtml(item, idx) : mobileNavItemIconFieldHtml(item, idx)}
                    <div class="pbc-field-label" style="margin-bottom:10px">
                        <span>لینک</span>
                        <input type="text" class="pbc-color-hex" style="flex:1;max-width:160px" dir="ltr" data-mni-field="link" value="${escapeHtml(item.link)}">
                    </div>
                    <div class="pbc-field-label">
                        <span>زبانه جدید؟</span>
                        <button type="button" class="pbc-toggle-pill ${item.newTab ? 'is-active' : ''}" data-mni-newtab="${idx}">${item.newTab ? 'فعال' : 'غیرفعال'}</button>
                    </div>
                </div>
            </div>`;
    }
    function renderMobileNavItemsList() {
        mobileNavItemsListEl.innerHTML = mobileNavItems.map((item, idx) => renderMobileNavItem(item, idx)).join('');
        if (mobileNavItemsSortable) mobileNavItemsSortable.destroy();
        mobileNavItemsSortable = Sortable.create(mobileNavItemsListEl, {
            handle: '.pbc-social-drag-handle',
            animation: 150,
            onEnd: function (evt) {
                if (evt.oldIndex === evt.newIndex) return;
                const moved = mobileNavItems.splice(evt.oldIndex, 1)[0];
                mobileNavItems.splice(evt.newIndex, 0, moved);
                syncMobileNavItemsDraft();
                renderMobileNavItemsList();
            },
        });
    }
    mobileNavItemsListEl.addEventListener('click', function (e) {
        const removeBtn = e.target.closest('[data-mni-remove]');
        if (removeBtn) { mobileNavItems.splice(+removeBtn.dataset.mniRemove, 1); syncMobileNavItemsDraft(); renderMobileNavItemsList(); return; }
        const dupBtn = e.target.closest('[data-mni-duplicate]');
        if (dupBtn) {
            const i = +dupBtn.dataset.mniDuplicate;
            mobileNavItems.splice(i + 1, 0, { ...mobileNavItems[i], id: 'mni' + Math.random().toString(36).slice(2) });
            syncMobileNavItemsDraft(); renderMobileNavItemsList(); return;
        }
        const expandBtn = e.target.closest('[data-mni-expand]');
        if (expandBtn) { mobileNavItems[+expandBtn.dataset.mniExpand].open = true; renderMobileNavItemsList(); return; }
        const collapseBtn = e.target.closest('[data-mni-collapse]');
        if (collapseBtn) { mobileNavItems[+collapseBtn.dataset.mniCollapse].open = false; renderMobileNavItemsList(); return; }
        const iconOpenBtn = e.target.closest('[data-mni-icon-open]');
        if (iconOpenBtn) {
            const i = +iconOpenBtn.dataset.mniIconOpen;
            openIconPicker(cls => { mobileNavItems[i].icon = cls; syncMobileNavItemsDraft(); renderMobileNavItemsList(); });
            return;
        }
        const imgPickBtn = e.target.closest('[data-mni-image-pick]');
        if (imgPickBtn) { document.getElementById('pbcMobileNavItemImageFile_' + imgPickBtn.dataset.mniImagePick).click(); return; }
        const newTabBtn = e.target.closest('[data-mni-newtab]');
        if (newTabBtn) {
            const i = +newTabBtn.dataset.mniNewtab;
            mobileNavItems[i].newTab = !mobileNavItems[i].newTab;
            syncMobileNavItemsDraft(); renderMobileNavItemsList();
            return;
        }
    });
    mobileNavItemsListEl.addEventListener('input', function (e) {
        const field = e.target.closest('[data-mni-field]');
        if (!field || field.tagName === 'SELECT') return;
        const idx = +field.closest('[data-idx]').dataset.idx;
        mobileNavItems[idx][field.dataset.mniField] = field.value;
        syncMobileNavItemsDraft();
    });
    mobileNavItemsListEl.addEventListener('change', function (e) {
        if (e.target.type === 'file' && e.target.id.startsWith('pbcMobileNavItemImageFile_')) {
            const idx = +e.target.id.split('_')[1];
            const file = e.target.files && e.target.files[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = () => { if (pbcImageTooBig(reader.result)) { e.target.value = ''; return; } mobileNavItems[idx].image = reader.result; syncMobileNavItemsDraft(); renderMobileNavItemsList(); };
            reader.readAsDataURL(file);
            return;
        }
        const field = e.target.closest('[data-mni-field]');
        if (field && field.tagName === 'SELECT') {
            const idx = +field.closest('[data-idx]').dataset.idx;
            mobileNavItems[idx][field.dataset.mniField] = field.value;
            syncMobileNavItemsDraft(); renderMobileNavItemsList();
        }
    });
    document.getElementById('pbcMobileNavItemsAddBtn').addEventListener('click', () => {
        mobileNavItems.push({ id: 'mni' + Math.random().toString(36).slice(2), title: '', type: 'icon', icon: 'fa-solid fa-house', image: '', link: '', newTab: false, open: true });
        syncMobileNavItemsDraft();
        renderMobileNavItemsList();
    });
    syncMobileNavItemsDraft();
    renderMobileNavItemsList();

    let mobileNavInner = (window.pbcInitialMobileNavInner || []).map(it => ({
        id: it.id || ('mnn' + Math.random().toString(36).slice(2)),
        title: it.title || '', link: it.link || '', open: false,
    }));
    const mobileNavInnerListEl = document.getElementById('pbcMobileNavInnerList');
    let mobileNavInnerSortable = null;
    function syncMobileNavInnerDraft() {
        draft.mobile_nav_inner_menus = mobileNavInner.map(({ open, ...rest }) => rest);
    }
    function renderMobileNavInnerItem(item, idx) {
        if (!item.open) {
            const title = item.title.trim() || '(بدون عنوان)';
            return `
                <div class="pbc-social-row" data-idx="${idx}">
                    <button type="button" data-mnn-remove="${idx}" title="حذف"><i class="fa-solid fa-xmark"></i></button>
                    <button type="button" data-mnn-duplicate="${idx}" title="کپی"><i class="fa-regular fa-copy"></i></button>
                    <span class="pbc-social-row-title" data-mnn-expand="${idx}" title="${escapeHtml(title)}">${escapeHtml(title)}</span>
                    <button type="button" data-mnn-expand="${idx}" title="باز کردن"><i class="fa-solid fa-chevron-left"></i></button>
                    <button type="button" class="pbc-social-drag-handle" title="جابه‌جایی"><i class="fa-solid fa-bars"></i></button>
                </div>`;
        }
        return `
            <div class="pbc-font-card" data-idx="${idx}" style="margin:0 0 8px">
                <div class="pbc-font-card-header">
                    <span>افزودن</span>
                    <div class="pbc-font-card-header-icons">
                        <button type="button" data-mnn-remove="${idx}" title="حذف"><i class="fa-solid fa-xmark"></i></button>
                        <button type="button" data-mnn-duplicate="${idx}" title="کپی"><i class="fa-regular fa-copy"></i></button>
                        <button type="button" data-mnn-collapse="${idx}" title="جمع‌کردن"><i class="fa-solid fa-chevron-up"></i></button>
                        <button type="button" class="pbc-social-drag-handle" title="جابه‌جایی"><i class="fa-solid fa-bars"></i></button>
                    </div>
                </div>
                <div class="pbc-font-card-body">
                    <div class="pbc-field-label" style="margin-bottom:10px">
                        <span>عنوان</span>
                        <input type="text" class="pbc-color-hex" style="flex:1;max-width:160px" data-mnn-field="title" value="${escapeHtml(item.title)}">
                    </div>
                    <div class="pbc-field-label">
                        <span>لینک</span>
                        <input type="text" class="pbc-color-hex" style="flex:1;max-width:160px" dir="ltr" data-mnn-field="link" value="${escapeHtml(item.link)}">
                    </div>
                </div>
            </div>`;
    }
    function renderMobileNavInnerList() {
        mobileNavInnerListEl.innerHTML = mobileNavInner.map((item, idx) => renderMobileNavInnerItem(item, idx)).join('');
        if (mobileNavInnerSortable) mobileNavInnerSortable.destroy();
        mobileNavInnerSortable = Sortable.create(mobileNavInnerListEl, {
            handle: '.pbc-social-drag-handle',
            animation: 150,
            onEnd: function (evt) {
                if (evt.oldIndex === evt.newIndex) return;
                const moved = mobileNavInner.splice(evt.oldIndex, 1)[0];
                mobileNavInner.splice(evt.newIndex, 0, moved);
                syncMobileNavInnerDraft();
                renderMobileNavInnerList();
            },
        });
    }
    mobileNavInnerListEl.addEventListener('click', function (e) {
        const removeBtn = e.target.closest('[data-mnn-remove]');
        if (removeBtn) { mobileNavInner.splice(+removeBtn.dataset.mnnRemove, 1); syncMobileNavInnerDraft(); renderMobileNavInnerList(); return; }
        const dupBtn = e.target.closest('[data-mnn-duplicate]');
        if (dupBtn) {
            const i = +dupBtn.dataset.mnnDuplicate;
            mobileNavInner.splice(i + 1, 0, { ...mobileNavInner[i], id: 'mnn' + Math.random().toString(36).slice(2) });
            syncMobileNavInnerDraft(); renderMobileNavInnerList(); return;
        }
        const expandBtn = e.target.closest('[data-mnn-expand]');
        if (expandBtn) { mobileNavInner[+expandBtn.dataset.mnnExpand].open = true; renderMobileNavInnerList(); return; }
        const collapseBtn = e.target.closest('[data-mnn-collapse]');
        if (collapseBtn) { mobileNavInner[+collapseBtn.dataset.mnnCollapse].open = false; renderMobileNavInnerList(); return; }
    });
    mobileNavInnerListEl.addEventListener('input', function (e) {
        const field = e.target.closest('[data-mnn-field]');
        if (!field) return;
        const idx = +field.closest('[data-idx]').dataset.idx;
        mobileNavInner[idx][field.dataset.mnnField] = field.value;
        syncMobileNavInnerDraft();
    });
    document.getElementById('pbcMobileNavInnerAddBtn').addEventListener('click', () => {
        mobileNavInner.push({ id: 'mnn' + Math.random().toString(36).slice(2), title: '', link: '', open: true });
        syncMobileNavInnerDraft();
        renderMobileNavInnerList();
    });
    syncMobileNavInnerDraft();
    renderMobileNavInnerList();

    /* ───────────── «سربرگ ‹ شبکه‌های اجتماعی» ─────────────
       اولین repeater واقعیِ چندآیتمی این پنل (بقیه‌ی کارت‌های «افزودن»
       این فایل — فونت دلخواه، ویرایشگر وردپرس — عمداً تک‌آیتمی بودن،
       چون عکس مرجعشون فقط یک کارت نشون می‌داد؛ این‌جا عکس صراحتاً یک
       لیست با چند آیتم واقعی نشون داد). `open` فقط state نمایشیه، هیچ‌وقت
       ذخیره نمی‌شه (با هر انتشار از دیتای ارسالی حذف می‌شه). درگ-جابه‌جایی
       واقعی با SortableJS (`handle:'.pbc-social-drag-handle'`) — چون هر
       بار `renderSocialList()` کل innerHTML رو از نو می‌سازه، نمونه‌ی
       Sortable هم باید هر بار بعد از رندر از نو ساخته بشه. */
    let socialItems = (window.pbcInitialHeaderSocialNetworks || []).map(it => ({
        id: it.id || ('sn' + Math.random().toString(36).slice(2)),
        title: it.title || '', type: it.type || 'icon', icon: it.icon || 'fa-brands fa-facebook-f',
        image: it.image || '', link: it.link || '', open: false,
    }));
    const socialListEl = document.getElementById('pbcSocialList');
    let socialSortable = null;

    function syncSocialDraft() {
        draft.header_social_networks = socialItems.map(({ open, ...rest }) => rest);
    }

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

    function socialIconFieldHtml(item, idx) {
        return `
            <div class="pbc-field-label" style="margin-bottom:10px">
                <span>آیکون</span>
                <div style="display:flex;align-items:center;gap:8px">
                    <button type="button" class="pbc-social-icon-preview" data-social-icon-open="${idx}"><i class="${item.icon}"></i></button>
                    <button type="button" class="pbc-btn-small" data-social-icon-open="${idx}">انتخاب</button>
                </div>
            </div>`;
    }
    function socialImageFieldHtml(item, idx) {
        return `
            <div class="pbc-field-label" style="margin-bottom:10px">
                <span>تصویر</span>
                <div style="display:flex;align-items:center;gap:6px;flex:1;max-width:190px;margin-right:10px">
                    <button type="button" class="pbc-btn-small" data-social-image-pick="${idx}">بارگذاری</button>
                    <input type="file" id="pbcSocialImageFile_${idx}" accept="image/*" style="display:none">
                    <input type="text" class="pbc-color-hex" style="flex:1;min-width:0" data-social-field="image" value="${escapeHtml(item.image)}" placeholder="فایلی انتخاب نشده">
                </div>
            </div>`;
    }
    function renderSocialItem(item, idx) {
        if (!item.open) {
            const title = item.title.trim() || '(بدون عنوان)';
            return `
                <div class="pbc-social-row" data-idx="${idx}">
                    <button type="button" data-social-remove="${idx}" title="حذف"><i class="fa-solid fa-xmark"></i></button>
                    <button type="button" data-social-duplicate="${idx}" title="کپی"><i class="fa-regular fa-copy"></i></button>
                    <span class="pbc-social-row-title" data-social-expand="${idx}" title="${escapeHtml(title)}">${escapeHtml(title)}</span>
                    <button type="button" data-social-expand="${idx}" title="باز کردن"><i class="fa-solid fa-chevron-left"></i></button>
                    <button type="button" class="pbc-social-drag-handle" title="جابه‌جایی"><i class="fa-solid fa-bars"></i></button>
                </div>`;
        }
        return `
            <div class="pbc-font-card" data-idx="${idx}" style="margin:0 0 8px">
                <div class="pbc-font-card-header">
                    <span>افزودن</span>
                    <div class="pbc-font-card-header-icons">
                        <button type="button" data-social-remove="${idx}" title="حذف"><i class="fa-solid fa-xmark"></i></button>
                        <button type="button" data-social-duplicate="${idx}" title="کپی"><i class="fa-regular fa-copy"></i></button>
                        <button type="button" data-social-collapse="${idx}" title="جمع‌کردن"><i class="fa-solid fa-chevron-up"></i></button>
                        <button type="button" class="pbc-social-drag-handle" title="جابه‌جایی"><i class="fa-solid fa-bars"></i></button>
                    </div>
                </div>
                <div class="pbc-font-card-body">
                    <div class="pbc-field-label" style="margin-bottom:10px">
                        <span>عنوان</span>
                        <input type="text" class="pbc-color-hex" style="flex:1;max-width:160px" data-social-field="title" value="${escapeHtml(item.title)}">
                    </div>
                    <div class="pbc-field-label" style="margin-bottom:10px">
                        <span>نوع</span>
                        <select class="pbc-select" data-social-field="type">
                            <option value="icon" ${item.type === 'icon' ? 'selected' : ''}>آیکون</option>
                            <option value="image" ${item.type === 'image' ? 'selected' : ''}>تصویر</option>
                        </select>
                    </div>
                    ${item.type === 'image' ? socialImageFieldHtml(item, idx) : socialIconFieldHtml(item, idx)}
                    <div class="pbc-field-label">
                        <span>لینک</span>
                        <input type="text" class="pbc-color-hex" style="flex:1;max-width:160px" dir="ltr" data-social-field="link" value="${escapeHtml(item.link)}">
                    </div>
                </div>
            </div>`;
    }
    function renderSocialList() {
        socialListEl.innerHTML = socialItems.map((item, idx) => renderSocialItem(item, idx)).join('');
        if (socialSortable) socialSortable.destroy();
        socialSortable = Sortable.create(socialListEl, {
            handle: '.pbc-social-drag-handle',
            animation: 150,
            onEnd: function (evt) {
                if (evt.oldIndex === evt.newIndex) return;
                const moved = socialItems.splice(evt.oldIndex, 1)[0];
                socialItems.splice(evt.newIndex, 0, moved);
                syncSocialDraft();
                renderSocialList();
            },
        });
    }
    socialListEl.addEventListener('click', function (e) {
        const removeBtn = e.target.closest('[data-social-remove]');
        if (removeBtn) { socialItems.splice(+removeBtn.dataset.socialRemove, 1); syncSocialDraft(); renderSocialList(); return; }
        const dupBtn = e.target.closest('[data-social-duplicate]');
        if (dupBtn) {
            const i = +dupBtn.dataset.socialDuplicate;
            socialItems.splice(i + 1, 0, { ...socialItems[i], id: 'sn' + Math.random().toString(36).slice(2) });
            syncSocialDraft(); renderSocialList(); return;
        }
        const expandBtn = e.target.closest('[data-social-expand]');
        if (expandBtn) { socialItems[+expandBtn.dataset.socialExpand].open = true; renderSocialList(); return; }
        const collapseBtn = e.target.closest('[data-social-collapse]');
        if (collapseBtn) { socialItems[+collapseBtn.dataset.socialCollapse].open = false; renderSocialList(); return; }
        const iconOpenBtn = e.target.closest('[data-social-icon-open]');
        if (iconOpenBtn) {
            const i = +iconOpenBtn.dataset.socialIconOpen;
            openIconPicker(cls => { socialItems[i].icon = cls; syncSocialDraft(); renderSocialList(); });
            return;
        }
        const imgPickBtn = e.target.closest('[data-social-image-pick]');
        if (imgPickBtn) { document.getElementById('pbcSocialImageFile_' + imgPickBtn.dataset.socialImagePick).click(); return; }
    });
    socialListEl.addEventListener('input', function (e) {
        const field = e.target.closest('[data-social-field]');
        if (!field || field.tagName === 'SELECT') return;
        const idx = +field.closest('[data-idx]').dataset.idx;
        socialItems[idx][field.dataset.socialField] = field.value;
        syncSocialDraft();
    });
    socialListEl.addEventListener('change', function (e) {
        if (e.target.type === 'file' && e.target.id.startsWith('pbcSocialImageFile_')) {
            const idx = +e.target.id.split('_')[1];
            const file = e.target.files && e.target.files[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = () => { if (pbcImageTooBig(reader.result)) { e.target.value = ''; return; } socialItems[idx].image = reader.result; syncSocialDraft(); renderSocialList(); };
            reader.readAsDataURL(file);
            return;
        }
        const field = e.target.closest('[data-social-field]');
        if (field && field.tagName === 'SELECT') {
            const idx = +field.closest('[data-idx]').dataset.idx;
            socialItems[idx][field.dataset.socialField] = field.value;
            syncSocialDraft(); renderSocialList();
        }
    });
    document.getElementById('pbcSocialAddBtn').addEventListener('click', () => {
        socialItems.push({ id: 'sn' + Math.random().toString(36).slice(2), title: '', type: 'icon', icon: 'fa-brands fa-facebook-f', image: '', link: '', open: true });
        syncSocialDraft();
        renderSocialList();
    });
    syncSocialDraft();
    renderSocialList();
    document.getElementById('pbcSocialHoverEffect').addEventListener('change', function () { draft.header_social_hover_effect = this.value; });
    document.getElementById('pbcSocialColorMode').addEventListener('change', function () { draft.header_social_color_mode = this.value; });
    document.getElementById('pbcSocialHintPosition').addEventListener('change', function () { draft.header_social_hint_position = this.value; });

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
        return { shopCartIcon: '', shopCartTitle: '', shopCartHint: '', countPosition: 'default' };
    }
    // مقدار پیش‌فرض فیلدهای اختصاصیِ المان‌های «فروشگاه (علاقمندی‌ها)»/
    // «فروشگاه (مقایسه)» — طبق درخواست صریح کاربر، عیناً مطابق «فروشگاه
    // (سبد خرید)»؛ `countPosition` تکرار نشد چون همون فیلد مشترک از
    // `defaultShopCartFields()` روی هر آیتمی از قبل حاضره (این سه المان
    // هیچ‌وقت هم‌زمان روی یک آیتم فعال نیستن، پس اشتراک بی‌خطره).
    function defaultShopWishlistFields() {
        return { shopWishlistIcon: '', shopWishlistTitle: '', shopWishlistHint: '' };
    }
    function defaultShopCompareFields() {
        return { shopCompareIcon: '', shopCompareTitle: '', shopCompareHint: '' };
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
    createElementZoneRepeater('pbcHeaderMainLeftList', 'pbcHeaderMainLeftAddBtn', window.pbcInitialHeaderMainLeft, 'افزودن المان به سمت چپ', 'header_main_left', 'main_left', 'main');
    createElementZoneRepeater('pbcHeaderMainCenterList', 'pbcHeaderMainCenterAddBtn', window.pbcInitialHeaderMainCenter, 'افزودن المان به ناحیه وسط', 'header_main_center', 'main_center', 'main');
    createElementZoneRepeater('pbcHeaderMainRightList', 'pbcHeaderMainRightAddBtn', window.pbcInitialHeaderMainRight, 'افزودن المان به سمت راست', 'header_main_right', 'main_right', 'main');
    createElementZoneRepeater('pbcHeaderBottomLeftList', 'pbcHeaderBottomLeftAddBtn', window.pbcInitialHeaderBottomLeft, 'افزودن المان به سمت چپ', 'header_bottom_left', 'bottombar_left', 'bottombar');
    createElementZoneRepeater('pbcHeaderBottomCenterList', 'pbcHeaderBottomCenterAddBtn', window.pbcInitialHeaderBottomCenter, 'افزودن المان به ناحیه وسط', 'header_bottom_center', 'bottombar_center', 'bottombar');
    createElementZoneRepeater('pbcHeaderBottomRightList', 'pbcHeaderBottomRightAddBtn', window.pbcInitialHeaderBottomRight, 'افزودن المان به سمت راست', 'header_bottom_right', 'bottombar_right', 'bottombar');
    // «پاورقی (نوار بالا)»/«پاورقی (نوار پائین)» — طبق تصریح دقیق کاربر
    // ۱۰۰٪ منطبق با «سربرگ (نوار بالا)»، عیناً همون الگوی main/bottombar
    // بالا، با دو zonePrefix تازه (`foottop`/`footbtm`).
    createElementZoneRepeater('pbcFooterTopLeftList', 'pbcFooterTopLeftAddBtn', window.pbcInitialFooterTopLeft, 'افزودن المان به سمت چپ', 'footer_top_left', 'foottop_left', 'foottop');
    createElementZoneRepeater('pbcFooterTopCenterList', 'pbcFooterTopCenterAddBtn', window.pbcInitialFooterTopCenter, 'افزودن المان به ناحیه وسط', 'footer_top_center', 'foottop_center', 'foottop');
    createElementZoneRepeater('pbcFooterTopRightList', 'pbcFooterTopRightAddBtn', window.pbcInitialFooterTopRight, 'افزودن المان به سمت راست', 'footer_top_right', 'foottop_right', 'foottop');
    createElementZoneRepeater('pbcFooterBottomLeftList', 'pbcFooterBottomLeftAddBtn', window.pbcInitialFooterBottomLeft, 'افزودن المان به سمت چپ', 'footer_bottom_left', 'footbtm_left', 'footbtm');
    createElementZoneRepeater('pbcFooterBottomCenterList', 'pbcFooterBottomCenterAddBtn', window.pbcInitialFooterBottomCenter, 'افزودن المان به ناحیه وسط', 'footer_bottom_center', 'footbtm_center', 'footbtm');
    createElementZoneRepeater('pbcFooterBottomRightList', 'pbcFooterBottomRightAddBtn', window.pbcInitialFooterBottomRight, 'افزودن المان به سمت راست', 'footer_bottom_right', 'footbtm_right', 'footbtm');
    // «سربرگ (موبایل)» ‹ «اجزای سربرگ موبایل» — طبق درخواست صریح کاربر
    // («دقیقا شامل موارد و زیرمجموعه‌های ... در بخش سربرگ»)، عیناً همون
    // ۲۰ نوع المان، فقط برچسب دکمه‌های افزودن کوتاه‌تره (طبق عکس) و
    // zonePrefix مستقل `mobilehdr` داره.
    createElementZoneRepeater('pbcMobileHeaderLeftList', 'pbcMobileHeaderLeftAddBtn', window.pbcInitialMobileHeaderLeft, 'افزودن چپ', 'mobile_header_left', 'mobilehdr_left', 'mobilehdr');
    createElementZoneRepeater('pbcMobileHeaderCenterList', 'pbcMobileHeaderCenterAddBtn', window.pbcInitialMobileHeaderCenter, 'افزودن وسط چین', 'mobile_header_center', 'mobilehdr_center', 'mobilehdr');
    createElementZoneRepeater('pbcMobileHeaderRightList', 'pbcMobileHeaderRightAddBtn', window.pbcInitialMobileHeaderRight, 'افزودن راست', 'mobile_header_right', 'mobilehdr_right', 'mobilehdr');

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
