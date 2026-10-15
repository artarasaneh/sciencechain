// «عمومی ‹ طرح‌بندی» (بوت‌استرپ کاستومایزر) — کل JS پنل این بخش (RULES.md ۴.۱۰). bootstrap-customizer.js فقط
// import و در همون نقطه‌ی قبلی صدا می‌زنه (ترتیب اجرا و listenerها عیناً قبلی).
// فهرست همه‌ی فایل‌های این بخش: بالای resources/views/admin/themes/bootstrap-customizer/general-layout.blade.php

/** کلیدهای draft (۱/۲) — قبل از headerStickySideDraft() در literal اصلی (ترتیب کلیدها عیناً قبلی). */
export function generalLayoutDraft() {
    return {
        layout_mode: window.pbcInitialLayoutMode || 'full-width',
        sidebar_layout: window.pbcInitialSidebarLayout || 'none',
    };
}

/** کلیدهای draft (۲/۲) — بعد از headerStickySideDraft(). */
export function generalLayoutWidthsDraft() {
    return {
        site_width: window.pbcInitialSiteWidth || 1140,
        mobile_width: window.pbcInitialMobileWidth || 767,
        tablet_width: window.pbcInitialTabletWidth || 1024,
        disable_responsive: !!window.pbcInitialDisableResponsive,
        sticky_sidebar: !!window.pbcInitialStickySidebar,
    };
}

/**
 * دراپ‌داون‌های «طرح‌بندی» (۴ گزینه) و «نوار کناری» (۶ گزینه).
 * @param {{draft: Object, sendPreview: Function}} deps
 */
export function initGeneralLayoutMenus({ draft, sendPreview }) {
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
}

/**
 * عرض سایت/موبایل/تبلت + «غیرفعال‌سازی واکنشگرا»/«نوار کناری چسبان» + پیش‌نمایش زنده.
 * @param {{draft: Object, sendPreview: Function, wireWidthPair: Function}} deps
 */
export function initGeneralLayoutExtras({ draft, sendPreview, wireWidthPair }) {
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
}

/**
 * ارسال دوباره بعد از ناوبری داخل آیفریم.
 * @param {Object} draft
 * @param {Function} sendPreview
 */
export function resendGeneralLayoutPreview(draft, sendPreview) {
    sendPreview('layout_mode', draft.layout_mode);
    sendPreview('layout_extras', { siteWidth: draft.site_width, stickySidebar: draft.sticky_sidebar, disableResponsive: draft.disable_responsive });
}
