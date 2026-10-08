// «سربرگ ‹ ثابت (سمت چسبان)» (بوت‌استرپ کاستومایزر) — JS مخصوص این بخش.
// بدون GSE_TARGETS و بدون resend: این بخش کاشی GSE و پیش‌نمایش زنده نداره (Honest Gap — فقط انتخاب + ذخیره).
// فهرست همه‌ی فایل‌های این بخش: بالای
// resources/views/admin/themes/bootstrap-customizer/header-sticky-side.blade.php

/**
 * کلیدهای draft این بخش — با spread در همون جای قبلی literal اصلی draft.
 * @returns {Object}
 */
export function headerStickySideDraft() {
    return {
        header_sticky_side: window.pbcInitialHeaderStickySide || 'disabled',
    };
}

/**
 * دراپ‌داون ۳گزینه‌ای «سمت ثابت» — عیناً همون معماری «طرح‌بندی»/«نوار کناری» صفحه‌ی «عمومی»، با این تفاوت که
 * این‌یکی روی خودِ دکمه‌ی تریگر هم آیکون (نه فقط متن) عوض می‌کنه. همون ترتیب listenerهای قبلی.
 * @param {{draft: Object}} deps
 */
export function initHeaderStickySideSection({ draft }) {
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
}
