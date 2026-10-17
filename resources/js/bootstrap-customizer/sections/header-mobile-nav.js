// «سربرگ ‹ ثابت (ناوبری موبایل)» (بوت‌استرپ کاستومایزر) — JS مخصوص این بخش.
// wirePillToggle/wireWidthPair/openIconPicker/escapeHtml کمکی‌های مشترک bootstrap-customizer.js‌ان
// و به‌صورت پارامتر میان. فهرست همه‌ی فایل‌های این بخش: بالای
// resources/views/admin/themes/bootstrap-customizer/header-mobile-nav.blade.php
import Sortable from 'sortablejs';
import { uploadBrandingImage } from '../branding-image-upload.js';

/** آینه‌ی App\\Support\\HeaderMobileNav::IMAGE_MAX_SIDE (کوچک‌سازی در مرورگر پیش از ارسال). */
const MOBILE_NAV_IMAGE_MAX_SIDE = 256;

/**
 * GSE_TARGETS این بخش — همون نقطه‌ی قبلی (بعد از «سربرگ (تنظیمات بیشتر)») و همون ترتیب، تا ترتیب کلیدهای
 * *_style در payload انتشار ثابت بمونه.
 * @param {Object} GSE_TARGETS
 */
export function registerHeaderMobileNavGseTargets(GSE_TARGETS) {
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
}

/**
 * کلیدهای draft این بخش — با spread در همون جای قبلی literal اصلی draft.
 * @returns {Object}
 */
export function headerMobileNavDraft() {
    return {
        mobile_nav_enabled: document.getElementById('pbcMobileNavEnabled').classList.contains('is-active'),
        mobile_nav_items: [],
        mobile_nav_items_title_mode: document.getElementById('pbcMobileNavItemsTitleMode').value,
        mobile_nav_active_style_enabled: document.getElementById('pbcMobileNavActiveStyleEnabled').classList.contains('is-active'),
        mobile_nav_expand_enabled: document.getElementById('pbcMobileNavExpandEnabled').classList.contains('is-active'),
        mobile_nav_expand_icon: document.getElementById('pbcMobileNavExpandIconPick').dataset.icon || '',
        mobile_nav_expand_icon_position: document.getElementById('pbcMobileNavExpandIconPosition').value,
        mobile_nav_expand_icon_size: window.pbcInitialMobileNavExpandIconSize,
        mobile_nav_inner_menus: [],
    };
}

/**
 * listenerهای پنل (سوییچ «فعال»، حالت عنوان موارد، شکل فعال) — همون ترتیب قبلی.
 * دو repeater مستقل، هر دو عیناً همون معماری `#pbcSocialList` (رندر/درگ/دلگیشن جدا، چون شکل آیتم‌هاشون
 * فرق داره): «موارد» (عنوان+نوع(آیکون/تصویر)+آیکون‌یا‌تصویر+لینک+زبانه‌جدید) و «منوهای داخلی» (فقط عنوان+لینک).
 * @param {{draft: Object, wirePillToggle: Function}} deps
 */
export function initHeaderMobileNavSection({ draft, wirePillToggle }) {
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
}

/**
 * payload پیام پیش‌نمایش 'mobile_nav' (مشترک بین ارسال زنده و resend بلوک iframe load).
 * @param {Object} draft
 * @returns {Object}
 */
function mobileNavPreviewPayload(draft) {
    return { enabled: draft.mobile_nav_enabled, items: draft.mobile_nav_items, titleMode: draft.mobile_nav_items_title_mode, activeShape: draft.mobile_nav_active_style_enabled, expand: draft.mobile_nav_expand_enabled, expandIcon: draft.mobile_nav_expand_icon, expandPos: draft.mobile_nav_expand_icon_position, expandSize: draft.mobile_nav_expand_icon_size, inner: draft.mobile_nav_inner_menus };
}

/**
 * 🐛 یافته‌ی audit ۲۰۲۶-۱۰-۰۷ (RULES.md ۴.۱): پیش‌نمایش این بخش در بلوک iframe load دوباره ارسال نمی‌شد،
 * پس با ناوبری داخل آیفریم نوار به وضعیت منتشرشده برمی‌گشت. از بلوک iframe load صدا زده می‌شه.
 * @param {Object} draft
 * @param {Function} sendPreview
 */
export function resendHeaderMobileNavPreview(draft, sendPreview) {
    sendPreview('mobile_nav', mobileNavPreviewPayload(draft));
}

/**
 * پیش‌نمایش زنده + «باز شدن» (آیکون/موقعیت/اندازه) + دو repeater «موارد»/«منوهای داخلی» — همون ترتیب قبلی.
 * @param {{draft: Object, sendPreview: Function, wireWidthPair: Function, openIconPicker: Function, escapeHtml: Function}} deps
 */
export function initHeaderMobileNavPreviewAndLists({ draft, sendPreview, wireWidthPair, openIconPicker, escapeHtml }) {
    // پیش‌نمایش زنده‌ی «ثابت (ناوبری موبایل)»
    function sendMobileNavPreview() {
        sendPreview('mobile_nav', mobileNavPreviewPayload(draft));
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
            expandIconClear.style.display = '';
            // 🐛 ۲۰۲۶-۱۰-۰۸: listener صفحه پیش‌نمایش رو ۱۲۰ms بعد از کلیک روی همین دکمه می‌فرسته (قبل از انتخاب آیکون)،
            // پس انتخاب پیکر (بیرون از صفحه‌ی بخش) تا تعامل بعدی دیده نمی‌شد — بعد از انتخاب خودمون می‌فرستیم.
            sendMobileNavPreview();
        });
    });
    // ✕ حذف آیکون «باز شدن» ⇒ برگشت به پیش‌فرض سایت (fa-solid fa-bars)؛ پیام پیش‌نمایش رو listener کلیک صفحه می‌فرسته
    const expandIconClear = document.getElementById('pbcMobileNavExpandIconClear');
    expandIconClear.addEventListener('click', function () {
        const btn = document.getElementById('pbcMobileNavExpandIconPick');
        btn.dataset.icon = '';
        btn.innerHTML = '<i class="fa-regular fa-image"></i>';
        draft.mobile_nav_expand_icon = '';
        this.style.display = 'none';
    });
    document.getElementById('pbcMobileNavExpandIconPosition').addEventListener('change', function () {
        draft.mobile_nav_expand_icon_position = this.value;
    });
    wireWidthPair('pbcMobileNavExpandIconSizeNum', 'pbcMobileNavExpandIconSizeRange', 'mobile_nav_expand_icon_size', true);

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
            // 🐛 ۲۰۲۶-۱۰-۰۸: همون علت آیکون «باز شدن» — پیکر بیرون از صفحه‌ی بخشه، پس بعد از انتخاب خودمون می‌فرستیم.
            openIconPicker(cls => { mobileNavItems[i].icon = cls; syncMobileNavItemsDraft(); renderMobileNavItemsList(); sendMobileNavPreview(); });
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
            // فایل واقعی روی سرور (uploadHeaderMobileNavImage) با کوچک‌سازی خودکار — نه data-URI داخل JSON لیست با سقف ~۳۰KB
            const pickBtn = mobileNavItemsListEl.querySelector('[data-mni-image-pick="' + idx + '"]');
            if (pickBtn) { pickBtn.textContent = '…'; pickBtn.disabled = true; }
            uploadBrandingImage(file, window.pbcHeaderMobileNavImageUploadUrl, MOBILE_NAV_IMAGE_MAX_SIDE)
                .then(url => { mobileNavItems[idx].image = url; syncMobileNavItemsDraft(); sendMobileNavPreview(); })
                .catch(err => alert(err.message))
                .finally(() => renderMobileNavItemsList());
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
}
