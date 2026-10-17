// «پاورقی ‹ ابزارک‌ها» (بوت‌استرپ کاستومایزر) — کل JS این بخش در یک فایل:
// کاشی‌های GSE، کلیدهای draft، رفتار پنل (ستون‌ها + ذرات) و پیش‌نمایش زنده‌ی
// ذرات. bootstrap-customizer.js فقط import و صدا می‌زنه.
// فهرست همه‌ی فایل‌های این بخش: بالای
// resources/views/admin/themes/bootstrap-customizer/footer-widgets.blade.php
//
// «ذرات» عیناً پورت‌شده از همون بخش «عنوان و راهنمای مسیر» (رنج‌ها/پیش‌فرض‌های
// یکسان)، این‌بار یک فیلد مستقل صفحه‌ی جداگانه.

// GSE_TARGETS['footer-widgets-*'] — طبق تصریح دقیق کاربر، فقط «لینک‌ها» تب
// شناور داره. («شکل عنوان ۱/۲» — مفهوم قالب وردپرسی بدون هیچ مارک‌آپی در این قالب — ۲۰۲۶-۱۰-۱۵ حذف شدند.)
export const FOOTER_WIDGETS_GSE_TARGETS = {
    'footer-widgets-container':       { label: 'کانتینر',        hasHover: false, hasDisplay: true, selector: '.bs-fw-container', draftKey: 'footer_widgets_container_style' },
    'footer-widgets-inner-row':       { label: 'ردیف داخلی',     hasHover: false, hasDisplay: true, selector: '.bs-fw-inner-row', draftKey: 'footer_widgets_inner_row_style' },
    'footer-widgets-widgets':         { label: 'ابزارک‌ها',      hasHover: false, hasDisplay: true, selector: '.bs-fw-col', draftKey: 'footer_widgets_widgets_style' },
    'footer-widgets-titles':          { label: 'عنوان‌ها',       hasHover: false, hasDisplay: true, selector: '.site-footer .pbc-widget-title', draftKey: 'footer_widgets_titles_style' },
    'footer-widgets-links':           { label: 'لینک‌ها',        hasHover: true,  hasDisplay: true, selector: '.site-footer .bs-fw-col a', draftKey: 'footer_widgets_links_style' },
};

/**
 * کلیدهای draft این بخش (مقدار اولیه از DOM پنل) — داخل literal اصلی draft
 * با spread، دقیقاً همون جای قبلی.
 */
export function footerWidgetsDraft() {
    return {
        footer_widgets_columns: document.getElementById('pbcFooterWidgetsColumns').value,
        footer_widgets_particles_enabled: document.getElementById('pbcFooterWidgetsParticlesEnabled').classList.contains('is-active'),
        footer_widgets_particles_color: window.pbcInitialFooterWidgetsParticlesColor || '',
        footer_widgets_particles_shape: document.getElementById('pbcFooterWidgetsParticlesShape').value,
        footer_widgets_particles_size_min: +document.getElementById('pbcFooterWidgetsParticlesSizeMin').value,
        footer_widgets_particles_size_max: +document.getElementById('pbcFooterWidgetsParticlesSizeMax').value,
        footer_widgets_particles_density: +document.getElementById('pbcFooterWidgetsParticlesDensityNum').value,
        footer_widgets_particles_speed: +document.getElementById('pbcFooterWidgetsParticlesSpeedNum').value,
        footer_widgets_particles_opacity: +document.getElementById('pbcFooterWidgetsParticlesOpacityNum').value,
    };
}

/**
 * سیم‌کشی رفتار پنل («ستون‌ها» + بخش «ذرات»).
 * @param {{draft: Object, sendPreview: Function, wireOptionalColorSwatch: Function, wireNumRangePair: Function}} deps
 */
export function initFooterWidgetsSection({ draft, sendPreview, wireOptionalColorSwatch, wireNumRangePair }) {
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
    // 🐛 «اندازه ذرات» قبلاً بی‌محدودیت (`+'' = 0` با باکس خالی، یا بیشتر از ۵۰) ⇒ «انتشار» ۴۲۲ ⇒ محدود به min/max خودِ باکس
    // (همون قانون سرور ۱–۵۰، عدد صحیح)؛ خالی/نامعتبر نادیده، باکس بعد از ترک فوکوس اصلاح می‌شه.
    ['Min', 'Max'].forEach(k => {
        const el = document.getElementById('pbcFooterWidgetsParticlesSize' + k), field = 'footer_widgets_particles_size_' + k.toLowerCase();
        el.addEventListener('input', () => {
            if (el.value.trim() === '' || !Number.isFinite(+el.value)) return;
            draft[field] = Math.min(+el.max, Math.max(+el.min, Math.round(+el.value)));
        });
        el.addEventListener('change', () => { el.value = draft[field]; });
    });
    wireNumRangePair('pbcFooterWidgetsParticlesDensityNum', 'pbcFooterWidgetsParticlesDensityRange', 'footer_widgets_particles_density', true);
    wireNumRangePair('pbcFooterWidgetsParticlesSpeedNum', 'pbcFooterWidgetsParticlesSpeedRange', 'footer_widgets_particles_speed', true);
    wireNumRangePair('pbcFooterWidgetsParticlesOpacityNum', 'pbcFooterWidgetsParticlesOpacityRange', 'footer_widgets_particles_opacity', true);
}

/**
 * پیش‌نمایش زنده‌ی «پاورقی ‹ ابزارک‌ها ‹ ذرات» — همون نقطه‌ی قبلی (بعد از
 * initFooterExtraLivePreview). «ستون‌ها» پیام جدایش (`footer_columns`) مستقیم
 * از داخل initFooterWidgetsSection ارسال می‌شه، نه از اینجا.
 * @param {{draft: Object, sendPreview: Function}} deps
 */
export function initFooterWidgetsLivePreview({ draft, sendPreview }) {
    ['click', 'input', 'change'].forEach(ev => document.querySelector('[data-page="footer-widgets"]').addEventListener(ev, () => setTimeout(() => sendPreview('footer_particles', particlesPayload(draft)), 200)));
}

/**
 * payload پیام footer_particles — مشترک بین پیش‌نمایش زنده و resend بلوک iframe load.
 * @param {Object} draft
 * @returns {Object}
 */
function particlesPayload(draft) {
    return { enabled: draft.footer_widgets_particles_enabled, color: draft.footer_widgets_particles_color, shape: draft.footer_widgets_particles_shape, sizeMin: draft.footer_widgets_particles_size_min, sizeMax: draft.footer_widgets_particles_size_max, density: draft.footer_widgets_particles_density, speed: draft.footer_widgets_particles_speed, opacity: draft.footer_widgets_particles_opacity };
}

/**
 * 🐛 قانون ۴.۱: «ستون‌ها» و «ذرات» قبلاً در بلوک iframe.addEventListener('load', ...) دوباره ارسال نمی‌شدن ⇒ با ناوبری داخل
 * آیفریم، تغییر منتشرنشده گم می‌شد و پاورقی به حالت منتشرشده برمی‌گشت. از همون بلوک صدا زده می‌شه.
 * @param {Object} draft
 * @param {Function} sendPreview
 */
export function resendFooterWidgetsPreview(draft, sendPreview) {
    sendPreview('footer_columns', draft.footer_widgets_columns);
    sendPreview('footer_particles', particlesPayload(draft));
}
