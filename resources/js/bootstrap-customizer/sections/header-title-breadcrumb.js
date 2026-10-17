// «سربرگ ‹ عنوان و راهنمای مسیر» (بوت‌استرپ کاستومایزر) — JS مخصوص این بخش.
// wirePillToggle/openIconPicker/wireOptionalColorSwatch/wireTextGridDropdown/wireNumRangePair کمکی‌های مشترک
// bootstrap-customizer.js‌ان و به‌صورت پارامتر میان. فهرست همه‌ی فایل‌های این بخش: بالای
// resources/views/admin/themes/bootstrap-customizer/header-title-breadcrumb.blade.php
import { uploadBrandingImage } from '../branding-image-upload.js';

/** آینه‌ی App\\Support\\TitleBreadcrumb::IMAGE_MAX_SIDE (کوچک‌سازی در مرورگر پیش از ارسال). */
const TITLE_IMAGE_MAX_SIDE = 1920;

/**
 * GSE_TARGETS این بخش — همون نقطه‌ی قبلی (بعد از «ثابت (ناوبری موبایل)») و همون ترتیب، تا ترتیب کلیدهای
 * *_style در payload انتشار ثابت بمونه.
 * @param {Object} GSE_TARGETS
 */
export function registerHeaderTitleBreadcrumbGseTargets(GSE_TARGETS) {
    // «سربرگ ‹ عنوان و راهنمای مسیر» (Capture103) — طبق تصریح دقیق کاربر،
    // فقط «راهنمای مسیر» تب شناور داره.
    GSE_TARGETS['title-breadcrumb-container']      = { label: 'کانتینر',        hasHover: false, hasDisplay: true, selector: null, draftKey: 'title_breadcrumb_container_style' };
    GSE_TARGETS['title-breadcrumb-inner-row']      = { label: 'ردیف داخلی',     hasHover: false, hasDisplay: true, selector: null, draftKey: 'title_breadcrumb_inner_row_style' };
    GSE_TARGETS['title-breadcrumb-title']          = { label: 'عنوان',          hasHover: false, hasDisplay: true, selector: null, draftKey: 'title_breadcrumb_title_style' };
    GSE_TARGETS['title-breadcrumb-container-br']   = { label: 'کانتینر BR',     hasHover: false, hasDisplay: true, selector: null, draftKey: 'title_breadcrumb_container_br_style' };
    GSE_TARGETS['title-breadcrumb-inner-row-br']   = { label: 'ردیف داخلی BR',  hasHover: false, hasDisplay: true, selector: null, draftKey: 'title_breadcrumb_inner_row_br_style' };
    GSE_TARGETS['title-breadcrumb-path']           = { label: 'راهنمای مسیر',   hasHover: true,  hasDisplay: true, selector: null, draftKey: 'title_breadcrumb_path_style' };
}

/**
 * کلیدهای draft این بخش — با spread در همون جای قبلی literal اصلی draft.
 * @returns {Object}
 */
export function headerTitleBreadcrumbDraft() {
    return {
        title_breadcrumb_header_position: window.pbcInitialTitleHeaderPos || 'default',
        title_breadcrumb_type: window.pbcInitialTitleType || 'default',
        title_breadcrumb_custom_image: document.getElementById('pbcTitleCustomImageUrl').value,
        title_breadcrumb_custom_shortcode: document.getElementById('pbcTitleCustomShortcode').value,
        title_breadcrumb_custom_page: document.getElementById('pbcTitleCustomPage').value,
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
    };
}

/**
 * listenerهای پنل (همون ترتیب قبلی): دو دراپ‌داون متن‌محور (موقعیت سربرگ / نوع عنوان)، مکان، مخفی کردن راهنمای مسیر،
 * نوع صفحه اصلی، دو آیکون، و «ذرات» (عیناً پورت‌شده از «ذرات پس‌زمینه»ی تب پیشرفته‌ی کانتینر آرت‌منتور).
 * @param {{draft: Object, sendPreview: Function, wirePillToggle: Function, openIconPicker: Function, wireOptionalColorSwatch: Function, wireTextGridDropdown: Function, wireNumRangePair: Function}} deps
 */
export function initHeaderTitleBreadcrumbSection({ draft, sendPreview, wirePillToggle, openIconPicker, wireOptionalColorSwatch, wireTextGridDropdown, wireNumRangePair }) {
    wireTextGridDropdown('pbcTitleHeaderPosBtn', 'pbcTitleHeaderPosMenu', 'pbcTitleHeaderPosBtnLabel', 'title-header-pos', 'title_breadcrumb_header_position');
    wireTextGridDropdown('pbcTitleTypeBtn', 'pbcTitleTypeMenu', 'pbcTitleTypeBtnLabel', 'title-type', 'title_breadcrumb_type');
    // RULES.md ۲.۲: متن تریگر با «…» کوتاه می‌شه، پس متن کامل گزینه‌ی انتخابی همیشه در title دکمه می‌مونه.
    [['pbcTitleHeaderPosBtn', 'pbcTitleHeaderPosMenu'], ['pbcTitleTypeBtn', 'pbcTitleTypeMenu']].forEach(([btnId, menuId]) => {
        document.querySelectorAll('#' + menuId + ' .pbc-sidebar-opt').forEach(opt => opt.addEventListener('click', () => {
            document.getElementById(btnId).title = opt.dataset.label;
        }));
    });

    // «نوع عنوان» دلخواه: فقط فیلد گزینه‌ی انتخابی دیده می‌شه (۲۰۲۶-۱۰-۱۶)
    function syncTitleCustomFields() {
        const t = draft.title_breadcrumb_type;
        document.getElementById('pbcTitleCustomImageField').style.display = t === 'custom-image' ? '' : 'none';
        document.getElementById('pbcTitleCustomShortcodeField').style.display = t === 'custom-shortcode' ? '' : 'none';
        document.getElementById('pbcTitleCustomPageField').style.display = t === 'custom-page-content' ? '' : 'none';
    }
    document.getElementById('pbcTitleTypeMenu').addEventListener('click', () => setTimeout(syncTitleCustomFields, 0));
    const titleImageUrl = document.getElementById('pbcTitleCustomImageUrl');
    titleImageUrl.addEventListener('input', function () { draft.title_breadcrumb_custom_image = this.value; });
    document.getElementById('pbcTitleCustomImagePick').addEventListener('click', () => document.getElementById('pbcTitleCustomImageFile').click());
    document.getElementById('pbcTitleCustomImageFile').addEventListener('change', function () {
        const file = this.files && this.files[0];
        if (!file) return;
        // فایل واقعی روی سرور با کوچک‌سازی خودکار (uploadTitleBreadcrumbImage) — نه data-URI با سقف حجم
        const pick = document.getElementById('pbcTitleCustomImagePick');
        pick.textContent = '…'; pick.disabled = true;
        uploadBrandingImage(file, window.pbcTitleImageUploadUrl, TITLE_IMAGE_MAX_SIDE)
            .then(url => { titleImageUrl.value = url; draft.title_breadcrumb_custom_image = url; sendPreview('title_bar', titleBarPayload(draft)); })
            .catch(err => alert(err.message))
            .finally(() => { pick.textContent = 'بارگذاری'; pick.disabled = false; this.value = ''; });
    });
    document.getElementById('pbcTitleCustomShortcode').addEventListener('input', function () { draft.title_breadcrumb_custom_shortcode = this.value; });
    document.getElementById('pbcTitleCustomPage').addEventListener('change', function () { draft.title_breadcrumb_custom_page = this.value; });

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
            document.getElementById('pbcTitleHomeIconClear').style.display = '';
            // 🐛 ۲۰۲۶-۱۰-۰۸: پیکر بیرون از صفحه‌ی بخشه و listener صفحه قبل از انتخاب می‌فرسته — بعد از انتخاب خودمون می‌فرستیم.
            sendPreview('title_bar', titleBarPayload(draft));
        });
    });
    // ✕ حذف آیکون ⇒ برگشت به پیش‌فرض سایت (fa-solid fa-house)؛ پیام پیش‌نمایش رو listener کلیک صفحه می‌فرسته
    document.getElementById('pbcTitleHomeIconClear').addEventListener('click', function () {
        const btn = document.getElementById('pbcTitleHomeIconPick');
        btn.dataset.icon = '';
        btn.innerHTML = '<i class="fa-solid fa-house"></i>';
        draft.title_breadcrumb_home_icon = '';
        this.style.display = 'none';
    });
    document.getElementById('pbcTitleSeparatorIconPick').addEventListener('click', function () {
        const btn = this;
        openIconPicker(cls => {
            btn.dataset.icon = cls;
            btn.innerHTML = '<i class="' + cls + '"></i>';
            draft.title_breadcrumb_separator_icon = cls;
            document.getElementById('pbcTitleSeparatorIconClear').style.display = '';
            // 🐛 ۲۰۲۶-۱۰-۰۸: پیکر بیرون از صفحه‌ی بخشه و listener صفحه قبل از انتخاب می‌فرسته — بعد از انتخاب خودمون می‌فرستیم.
            sendPreview('title_bar', titleBarPayload(draft));
        });
    });
    // ✕ حذف آیکون ⇒ برگشت به پیش‌فرض سایت (fa-solid fa-angle-left)؛ پیام پیش‌نمایش رو listener کلیک صفحه می‌فرسته
    document.getElementById('pbcTitleSeparatorIconClear').addEventListener('click', function () {
        const btn = document.getElementById('pbcTitleSeparatorIconPick');
        btn.dataset.icon = '';
        btn.innerHTML = '<i class="fa-solid fa-angle-left"></i>';
        draft.title_breadcrumb_separator_icon = '';
        this.style.display = 'none';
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
    // 🐛 (۲۰۲۶-۱۰-۱۷، همون رفع «پاورقی ‹ ابزارک‌ها ‹ ذرات») عدد بیرون از بازه یا باکس خالی (`+'' = 0`) قبلاً مستقیم در draft
    // می‌رفت ⇒ «انتشار» ۴۲۲ و همه‌ی تغییرات دیگه‌ی همون انتشار ذخیره نمی‌شدن ⇒ محدود به min/max خودِ باکس (۱–۵۰، عدد صحیح).
    ['Min', 'Max'].forEach(k => {
        const el = document.getElementById('pbcTitleParticlesSize' + k), field = 'title_breadcrumb_particles_size_' + k.toLowerCase();
        el.addEventListener('input', () => {
            if (el.value.trim() === '' || !Number.isFinite(+el.value)) return;
            draft[field] = Math.min(+el.max, Math.max(+el.min, Math.round(+el.value)));
        });
        el.addEventListener('change', () => { el.value = draft[field]; });
    });
    wireNumRangePair('pbcTitleParticlesDensityNum', 'pbcTitleParticlesDensityRange', 'title_breadcrumb_particles_density', true);
    wireNumRangePair('pbcTitleParticlesSpeedNum', 'pbcTitleParticlesSpeedRange', 'title_breadcrumb_particles_speed', true);
    wireNumRangePair('pbcTitleParticlesOpacityNum', 'pbcTitleParticlesOpacityRange', 'title_breadcrumb_particles_opacity', true);
}

/**
 * payload پیام 'title_bar' (مشترک بین ارسال زنده، انتخاب آیکون و resend بلوک iframe load).
 * @param {Object} draft
 * @returns {Object}
 */
function titleBarPayload(draft) {
    return { type: draft.title_breadcrumb_type, location: draft.title_breadcrumb_location, hideBreadcrumb: draft.title_breadcrumb_hide, homeType: draft.title_breadcrumb_home_type, homeIcon: draft.title_breadcrumb_home_icon, sepIcon: draft.title_breadcrumb_separator_icon, headerPos: draft.title_breadcrumb_header_position, customImage: draft.title_breadcrumb_custom_image, customShortcode: draft.title_breadcrumb_custom_shortcode, customPage: draft.title_breadcrumb_custom_page };
}

/**
 * payload پیام 'title_particles'.
 * @param {Object} draft
 * @returns {Object}
 */
function titleParticlesPayload(draft) {
    return { enabled: draft.title_breadcrumb_particles_enabled, color: draft.title_breadcrumb_particles_color, shape: draft.title_breadcrumb_particles_shape, sizeMin: draft.title_breadcrumb_particles_size_min, sizeMax: draft.title_breadcrumb_particles_size_max, density: draft.title_breadcrumb_particles_density, speed: draft.title_breadcrumb_particles_speed, opacity: draft.title_breadcrumb_particles_opacity };
}

/**
 * 🐛 یافته‌ی audit ۲۰۲۶-۱۰-۰۸ (RULES.md ۴.۱): پیش‌نمایش این بخش در بلوک iframe load دوباره ارسال نمی‌شد، پس با
 * ناوبری داخل آیفریم نوار/کلاس‌های body/ذرات به وضعیت منتشرشده برمی‌گشتن. از بلوک iframe load صدا زده می‌شه.
 * @param {Object} draft
 * @param {Function} sendPreview
 */
export function resendHeaderTitleBreadcrumbPreview(draft, sendPreview) {
    sendPreview('title_bar', titleBarPayload(draft));
    sendPreview('title_particles', titleParticlesPayload(draft));
}

/**
 * پیش‌نمایش زنده‌ی نوار + ذرات (با هر click/input/change در صفحه‌ی این بخش) — همون نقطه‌ی قبلی.
 * @param {{draft: Object, sendPreview: Function}} deps
 */
export function initHeaderTitleBreadcrumbLivePreview({ draft, sendPreview }) {
    function sendTitleBarPreview() {
        sendPreview('title_bar', titleBarPayload(draft));
    }
    function sendTitleParticlesPreview() {
        sendPreview('title_particles', titleParticlesPayload(draft));
    }
    ['click', 'input', 'change'].forEach(ev => {
        document.querySelector('[data-page="header-title-breadcrumb"]').addEventListener(ev, () => setTimeout(() => { sendTitleBarPreview(); sendTitleParticlesPreview(); }, 200));
    });
}
