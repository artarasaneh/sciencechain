// پنل «سفارشی‌سازی زنده — Red Shop» (resources/views/admin/themes/
// customize.blade.php). دقیقاً همون شِل (پنل تیره + iframe زنده + دکمه‌ی
// «انتشار» + دستگاه‌های پیش‌نمایش) که bootstrap-customizer.blade.php داره —
// طبق درخواست صریح کاربر، هر قالبی که «سفارشی‌سازی» بشه باید همین شکل رو
// داشته باشه. تفاوت اصلی با آن فایل: به‌جای یک پاپ‌آپ رنگ singleton، اینجا
// دو نمونه‌ی کاملاً مستقل و همیشه-نمایان (inline) از انتخاب‌گر گرادیان+هیو
// لازم است (رنگ اصلی/دوم با هم دیده می‌شن، نه یکی‌یکی با کلیک).

// ───────────────────────── HEX/RGB/HSV helpers (برای خودِ پیکر) ─────────────────────────
function hexToRgb(hex) {
    hex = (hex || '#000').replace('#', '');
    if (hex.length === 3) hex = hex.split('').map(c => c + c).join('');
    return {
        r: parseInt(hex.substr(0, 2), 16),
        g: parseInt(hex.substr(2, 2), 16),
        b: parseInt(hex.substr(4, 2), 16),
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
function toHex(r, g, b) {
    const h = n => n.toString(16).padStart(2, '0').toUpperCase();
    return '#' + h(r) + h(g) + h(b);
}

// یک نمونه‌ی مستقل و همیشه-نمایان از پیکر (نه پاپ‌آپ singleton) —
// عیناً همون منطق gradient+hue خودِ createColorPicker در
// bootstrap-customizer.js، فقط بدون display:none/positioning.
function createInlinePicker(rootEl, initialHex, onChange) {
    const gradientEl = rootEl.querySelector('.tc-cp-gradient');
    const dotEl = rootEl.querySelector('.tc-cp-dot');
    const hueEl = rootEl.querySelector('.tc-cp-hue');
    const state = { h: 0, s: 100, v: 100 };
    let dragging = false;

    function render() {
        gradientEl.style.background =
            `linear-gradient(to bottom, transparent 0%, #000 100%), linear-gradient(to right, #fff 0%, hsl(${state.h},100%,50%) 100%)`;
        dotEl.style.left = state.s + '%';
        dotEl.style.top = (100 - state.v) + '%';
        hueEl.value = state.h;
    }
    function currentHex() {
        const { r, g, b } = hsvToRgb(state.h, state.s, state.v);
        return toHex(r, g, b);
    }
    function setFromHex(hex) {
        const { r, g, b } = hexToRgb(hex);
        const hsv = rgbToHsv(r, g, b);
        state.h = hsv.h; state.s = hsv.s; state.v = hsv.v;
        render();
    }
    function commit() {
        render();
        if (typeof onChange === 'function') onChange(currentHex());
    }
    function applyGradientEvent(e) {
        const rect = gradientEl.getBoundingClientRect();
        const x = Math.max(0, Math.min(1, (e.clientX - rect.left) / rect.width));
        const y = Math.max(0, Math.min(1, (e.clientY - rect.top) / rect.height));
        state.s = Math.round(x * 100);
        state.v = Math.round((1 - y) * 100);
        commit();
    }

    gradientEl.addEventListener('mousedown', e => { e.preventDefault(); dragging = true; applyGradientEvent(e); });
    window.addEventListener('mousemove', e => { if (dragging) applyGradientEvent(e); });
    window.addEventListener('mouseup', () => { dragging = false; });
    hueEl.addEventListener('input', () => { state.h = +hueEl.value; commit(); });

    setFromHex(initialHex);
    return { setFromHex };
}

// ───────────────────────── صفحه‌ی customizer ─────────────────────────
document.addEventListener('DOMContentLoaded', function () {
    const iframe = document.getElementById('pbc-preview');
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
    const updateUrl = window.rcUpdateUrl;

    function sendPreview(field, value) {
        if (!iframe.contentWindow) return;
        iframe.contentWindow.postMessage({ source: 'pb-customizer', field, value }, window.location.origin);
    }

    const draft = {
        primary_color: document.getElementById('rcPrimaryHex').value,
        secondary_color: document.getElementById('rcSecondaryHex').value,
        header_variant: document.querySelector('input[name="header_variant"]:checked')?.value,
        footer_variant: document.querySelector('input[name="footer_variant"]:checked')?.value,
        home_variant: document.querySelector('input[name="home_variant"]:checked')?.value,
    };

    /* ───────────── آکاردئون‌های پنل (فقط ۴ بخش واقعی، بدون درخت چندسطحی) ───────────── */
    document.querySelectorAll('.pbc-accordion-header').forEach(function (header) {
        header.addEventListener('click', function () {
            const body = header.nextElementSibling;
            const isOpen = body.classList.contains('is-open');
            body.classList.toggle('is-open', !isOpen);
            header.classList.toggle('is-open', !isOpen);
        });
    });

    /* ───────────── رنگ اصلی / رنگ دوم — دو پیکر مستقل و همیشه-نمایان ───────────── */
    function wireColorGroup(pickerRootId, hexId, swatchId, field) {
        const hexEl = document.getElementById(hexId);
        const swatchEl = document.getElementById(swatchId);

        function applyValue(value) {
            if (!/^#[0-9a-fA-F]{6}$/.test(value)) return;
            hexEl.value = value;
            swatchEl.style.background = value;
            draft[field] = value;
            sendPreview(field, value);
        }

        const picker = createInlinePicker(document.getElementById(pickerRootId), hexEl.value, applyValue);
        swatchEl.style.background = hexEl.value;

        hexEl.addEventListener('input', function () {
            let v = hexEl.value.trim();
            if (v[0] !== '#') v = '#' + v;
            if (!/^#[0-9a-fA-F]{6}$/.test(v)) return;
            applyValue(v);
            picker.setFromHex(v);
        });
    }
    wireColorGroup('rcPrimaryPicker', 'rcPrimaryHex', 'rcPrimarySwatch', 'primary_color');
    wireColorGroup('rcSecondaryPicker', 'rcSecondaryHex', 'rcSecondarySwatch', 'secondary_color');

    /* ───────────── حالت هدر / فوتر / صفحه‌ی اول — فقط انتخاب (بدون پیش‌نمایش زنده،
       چون این‌ها فایل CSS جدا لود می‌کنن، نه یک CSS variable ساده) ───────────── */
    ['header_variant', 'footer_variant', 'home_variant'].forEach(function (name) {
        document.querySelectorAll('input[name="' + name + '"]').forEach(function (radio) {
            radio.addEventListener('change', function () { draft[name] = this.value; });
        });
    });

    // هر بار iframe از نو لود بشه (کلیک روی یک لینک داخلش)، رنگ‌های
    // پیش‌نویس فعلی دوباره اعمال می‌شن تا پیش‌نمایش گم نشه.
    iframe.addEventListener('load', function () {
        sendPreview('primary_color', draft.primary_color);
        sendPreview('secondary_color', draft.secondary_color);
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
});
