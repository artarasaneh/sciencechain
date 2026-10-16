// «سربرگ ‹ شبکه‌های اجتماعی» (بوت‌استرپ کاستومایزر) — کل JS این بخش در یک فایل:
// کاشی‌های GSE، کلیدهای draft و repeater پنل (افزودن/کپی/حذف/جمع‌وباز/درگ،
// آیکون یا تصویر هر آیتم) + سه دراپ‌داون. bootstrap-customizer.js فقط import
// و صدا می‌زنه. پیش‌نمایش زنده: هر تغییر لیست ← sendPreview('header_social_networks')،
// هر تغییر سه دراپ‌داون ← sendPreview('header_social_style')
// (frontend/partials/_header_social_preview.blade.php).
// فهرست همه‌ی فایل‌های این بخش: بالای
// resources/views/admin/themes/bootstrap-customizer/header-social.blade.php
import Sortable from 'sortablejs';
import { uploadBrandingImage } from '../branding-image-upload.js';

// بلندترین ضلع «تصویر» آیتم — آینه‌ی App\Support\HeaderSocial::IMAGE_MAX_SIDE
const SOCIAL_IMAGE_MAX_SIDE = 256;

// GSE_TARGETS['social-icons'|'social-container'] — بخش «طرح». تصمیم کاربر
// (۲۰۲۶-۱۰-۰۶): روی المان «شبکه‌های اجتماعی» نوار بالا + آیکون‌های منوی موبایل
// (قبلاً selector:null بود — بی‌اثر). آینه‌ی PHP/JS در $bsGseSelectors/BSC_GSE_SELECTORS لایوت.
export const HEADER_SOCIAL_GSE_TARGETS = {
    'social-icons':     { label: 'آیکون‌ها', hasHover: true,  hasDisplay: true, selector: '.bsc-el-social-link, .bs-mm-social .bs-share-icon', draftKey: 'social_icons_style' },
    'social-container': { label: 'کانتینر',  hasHover: false, hasDisplay: true, selector: '.bsc-el-social, .bs-mm-social', draftKey: 'social_container_style' },
};

/**
 * کلیدهای draft این بخش — داخل literal اصلی draft با spread، دقیقاً همون جای
 * قبلی. header_social_networks با [] شروع می‌شه و initHeaderSocialSection()
 * با syncSocialDraft() پرش می‌کنه (همون رفتار قبلی).
 */
export function headerSocialDraft() {
    return {
        header_social_networks: [],
        header_social_hover_effect: document.getElementById('pbcSocialHoverEffect').value,
        header_social_color_mode: document.getElementById('pbcSocialColorMode').value,
        header_social_hint_position: document.getElementById('pbcSocialHintPosition').value,
    };
}

/**
 * سیم‌کشی رفتار پنل. انتخاب‌گر آیکون (openIconPicker) مشترک بین چند بخشه و
 * در bootstrap-customizer.js می‌مونه؛ این‌جا فقط به‌عنوان وابستگی گرفته می‌شه.
 * @param {{draft: Object, sendPreview: Function, openIconPicker: Function, escapeHtml: Function}} deps
 */
export function initHeaderSocialSection({ draft, sendPreview, openIconPicker, escapeHtml }) {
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
        // 🐛 قانون ۴.۱: قبلاً هیچ پیش‌نمایش زنده‌ای نداشت (فقط بعد از انتشار دیده می‌شد)
        sendPreview('header_social_networks', draft.header_social_networks);
    }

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
            // فایل واقعی روی سرور (uploadHeaderSocialImage) — نه data-URI داخل JSON لیست با سقف ~۳۰KB
            const pickBtn = socialListEl.querySelector('[data-social-image-pick="' + idx + '"]');
            if (pickBtn) { pickBtn.textContent = '…'; pickBtn.disabled = true; }
            uploadBrandingImage(file, window.pbcHeaderSocialImageUploadUrl, SOCIAL_IMAGE_MAX_SIDE)
                .then(url => { socialItems[idx].image = url; syncSocialDraft(); })
                .catch(err => alert(err.message))
                .finally(() => renderSocialList());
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
    document.getElementById('pbcSocialHoverEffect').addEventListener('change', function () { draft.header_social_hover_effect = this.value; resendHeaderSocialStylePreview(draft, sendPreview); });
    document.getElementById('pbcSocialColorMode').addEventListener('change', function () { draft.header_social_color_mode = this.value; resendHeaderSocialStylePreview(draft, sendPreview); });
    document.getElementById('pbcSocialHintPosition').addEventListener('change', function () { draft.header_social_hint_position = this.value; resendHeaderSocialStylePreview(draft, sendPreview); });
}

/**
 * پیش‌نمایش زنده‌ی لیست بعد از هر لود آیفریم (قانون ۴.۱ RULES.md) — از داخل
 * بلوک iframe.addEventListener('load', ...) صدا زده می‌شه.
 */
export function resendHeaderSocialPreview(draft, sendPreview) {
    sendPreview('header_social_networks', draft.header_social_networks);
    resendHeaderSocialStylePreview(draft, sendPreview);
}

/**
 * پیش‌نمایش زنده‌ی سه دراپ‌داون (افکت هاور، حالت رنگ، متن راهنما) — یک پیام برای هر سه.
 */
function resendHeaderSocialStylePreview(draft, sendPreview) {
    sendPreview('header_social_style', {
        hoverEffect: draft.header_social_hover_effect,
        colorMode: draft.header_social_color_mode,
        hintPosition: draft.header_social_hint_position,
    });
}
