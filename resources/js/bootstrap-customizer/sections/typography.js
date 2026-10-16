// «تایپوگرافی» (بوت‌استرپ کاستومایزر) — کل JS پنل این بخش (RULES.md ۴.۱۰). bootstrap-customizer.js فقط
// import و در همون نقطه‌ی قبلی صدا می‌زنه.
// فهرست همه‌ی فایل‌های این بخش: بالای resources/views/admin/themes/bootstrap-customizer/typography.blade.php

import Sortable from 'sortablejs';

// GSE_TARGETS['menus'|'h1'..'h6'|'paragraphs'] — در bootstrap-customizer.js با
// Object.assign(GSE_TARGETS, TYPOGRAPHY_GSE_TARGETS) merge می‌شه.
//
// صفحه‌ی «تایپوگرافی» — «کل سایت»/«عنوان‌ها»/«لینک‌ها» (کاشی‌های دیگه‌ی
// همون صفحه) همون هدف‌های از‌قبل‌موجودِ whole-site/headings/links را
// reuse می‌کنن (در GSE_TARGETS پایه‌ی bootstrap-customizer.js)، پس این‌جا
// تکرار نمی‌شن. این ۸ هدف زیر، تازه‌ان — هرکدوم با سلکتور واقعی و
// بی‌ابهام (h1..h6، پاراگراف، منوی هدر).
// آینه‌ی App\Support\Typography::headingSelector — 🐛 سلکتور ساده‌ی `h1` به کلاس‌های .hN بوت‌استرپ می‌باخت
// (`<h1 class="h3">` عنوان صفحه‌ها)؛ `:is(...)` ویژگی 0,1,1 دارد. همین سلکتور برای پیدا کردن المان در آیفریم هم هست.
const HEADING_TAGS = 'h1, h2, h3, h4, h5, h6';
/** @param {number} n */
function headingSelector(n) { return ':is(h' + n + ', .h' + n + ':not(' + HEADING_TAGS + '))'; }

export const TYPOGRAPHY_GSE_TARGETS = {
    'menus':       { label: 'منوها',       hasHover: false, hasDisplay: true, selector: '.navbar-nav .nav-link', draftKey: 'menus_style' },
    'h1':          { label: 'H1',          hasHover: false, hasDisplay: true, selector: headingSelector(1), draftKey: 'h1_style' },
    'h2':          { label: 'H2',          hasHover: false, hasDisplay: true, selector: headingSelector(2), draftKey: 'h2_style' },
    'h3':          { label: 'H3',          hasHover: false, hasDisplay: true, selector: headingSelector(3), draftKey: 'h3_style' },
    'h4':          { label: 'H4',          hasHover: false, hasDisplay: true, selector: headingSelector(4), draftKey: 'h4_style' },
    'h5':          { label: 'H5',          hasHover: false, hasDisplay: true, selector: headingSelector(5), draftKey: 'h5_style' },
    'h6':          { label: 'H6',          hasHover: false, hasDisplay: true, selector: headingSelector(6), draftKey: 'h6_style' },
    'paragraphs':  { label: 'پاراگراف‌ها', hasHover: false, hasDisplay: true, selector: 'p', draftKey: 'paragraphs_style' },
};

/** پسوندهای فونت — همان App\Support\CustomFonts::FORMATS (ترتیب نمایش). */
const FONT_FORMATS = ['woff2', 'woff', 'ttf', 'otf', 'eot', 'svg'];
const FONT_WEIGHTS = ['100', '200', '300', '400', '500', '600', '700', '800', '900'];
const FAMILY_RE = /^[\p{L}\p{N} _-]{1,64}$/u;

/** کلیدهای draft — spread در همون جای قبلی literal اصلی draft. */
export function typographyDraft() {
    return {
        typo_custom_fonts: JSON.parse(JSON.stringify(window.pbcInitialTypoCustomFonts || [])),
        typo_editor_fonts: (window.pbcInitialTypoEditorFonts || []).slice(),
        typo_google_fonts_enabled: document.getElementById('pbcTypoGoogleFontsEnabled').checked,
        typo_google_fonts: document.getElementById('pbcTypoGoogleFonts').value,
    };
}

/** «نام» یا «نام:وزن،وزن» جداشده با ; یا خط — آینه‌ی CustomFonts::googleFonts (فقط نام‌ها). */
function googleFamilies(raw) {
    return String(raw || '').split(/[\n;|]+/).map(l => l.split(':')[0].trim()).filter(f => FAMILY_RE.test(f));
}

/** escape برای قرار دادن متن کاربر در HTML کارت‌ها. */
function esc(v) {
    return String(v == null ? '' : v).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
}

/** هدر مشترک کارت‌ها — هر چهار آیکون عملکرد واقعی دارند. */
function cardHeader(title) {
    return '<div class="pbc-font-card-header"><span class="pbc-font-card-title">' + esc(title) + '</span><div class="pbc-font-card-header-icons">'
        + '<button type="button" data-act="remove" title="حذف"><i class="fa-solid fa-xmark"></i></button>'
        + '<button type="button" data-act="copy" title="کپی"><i class="fa-regular fa-copy"></i></button>'
        + '<button type="button" data-act="collapse" title="جمع‌کردن"><i class="fa-solid fa-chevron-up"></i></button>'
        + '<button type="button" data-act="drag" class="pbc-font-drag" title="جابه‌جایی (بکشید)" style="cursor:grab"><i class="fa-solid fa-bars"></i></button>'
        + '</div></div>';
}

/**
 * «بارگذاری فونت‌های دلخواه» (آپلود واقعی + @font-face)، «افزودن فونت به Arta CMS» (فونت ویرایشگرها) و
 * «بارگذاری فونت‌های گوگل» — با پیش‌نمایش زنده (پیام typo_fonts) و فهرست مشترک فونت پاپ‌آپ استایل.
 * @param {{draft: Object, sendPreview: Function, csrfToken: string}} deps
 */
export function initTypographySection({ draft, sendPreview, csrfToken }) {
    const customList = document.getElementById('pbcTypoCustomFontList');
    const editorList = document.getElementById('pbcTypoEditorFontList');
    const googleOn = document.getElementById('pbcTypoGoogleFontsEnabled');
    const googleInput = document.getElementById('pbcTypoGoogleFonts');
    const collapsed = { custom: new Set(), editor: new Set() };

    /* ── فهرست مشترک فونت‌ها (datalist) برای فیلد «نوع فونت» پاپ‌آپ استایل ── */
    let datalist = document.getElementById('pbcFontFamiliesList');
    if (!datalist) {
        datalist = document.createElement('datalist');
        datalist.id = 'pbcFontFamiliesList';
        document.body.appendChild(datalist);
    }
    document.querySelectorAll('[data-gse-field="typography.fontFamily"]').forEach(el => el.setAttribute('list', 'pbcFontFamiliesList'));
    function allFamilies() {
        const fams = (window.pbcTypoFontFamilies || []).slice();
        draft.typo_custom_fonts.forEach(f => { if (FAMILY_RE.test(f.family || '') && Object.keys(f.files || {}).length) fams.push(f.family); });
        if (draft.typo_google_fonts_enabled) fams.push(...googleFamilies(draft.typo_google_fonts));
        fams.push(...draft.typo_editor_fonts.filter(f => FAMILY_RE.test(f)));
        return [...new Set(fams)];
    }

    function changed() {
        datalist.innerHTML = allFamilies().map(f => '<option value="' + esc(f) + '"></option>').join('');
        sendPreview('typo_fonts', { fonts: draft.typo_custom_fonts, google: { enabled: draft.typo_google_fonts_enabled, families: draft.typo_google_fonts } });
    }

    /* ── کارت «بارگذاری فونت‌های دلخواه» ── */
    function customCard(f, i) {
        let rows = '<div class="pbc-field-label" style="margin-bottom:10px"><span>نام CSS فونت</span>'
            + '<input type="text" class="pbc-color-hex" data-k="family" style="flex:1;max-width:160px" value="' + esc(f.family) + '"></div>'
            + '<div class="pbc-field-label" style="margin-bottom:10px"><span>وزن</span><select class="pbc-select" data-k="weight">'
            + FONT_WEIGHTS.map(w => '<option value="' + w + '"' + (String(f.weight || '400') === w ? ' selected' : '') + '>' + w + '</option>').join('') + '</select></div>'
            + '<div class="pbc-field-label" style="margin-bottom:10px"><span>سبک</span><select class="pbc-select" data-k="style">'
            + [['normal', 'معمولی'], ['italic', 'ایتالیک']].map(([v, l]) => '<option value="' + v + '"' + ((f.style || 'normal') === v ? ' selected' : '') + '>' + l + '</option>').join('') + '</select></div>';
        FONT_FORMATS.forEach(ext => {
            rows += '<div class="pbc-field-label" style="margin-bottom:10px"><span>' + ext + '</span>'
                + '<div style="display:flex;align-items:center;gap:6px;flex:1;max-width:190px;margin-right:10px">'
                + '<button type="button" class="pbc-btn-small" data-pick="' + ext + '">بارگذاری</button>'
                + '<input type="file" data-file="' + ext + '" accept=".' + ext + '" style="display:none">'
                + '<input type="text" class="pbc-color-hex" data-url="' + ext + '" style="flex:1;min-width:0" placeholder="فایلی انتخاب نشده" value="' + esc((f.files || {})[ext]) + '">'
                + '</div></div>';
        });
        return '<div class="pbc-font-card" data-i="' + i + '">' + cardHeader(f.family || 'فونت جدید')
            + '<div class="pbc-font-card-body" style="' + (collapsed.custom.has(i) ? 'display:none' : '') + '">' + rows + '</div></div>';
    }
    function renderCustom() {
        customList.innerHTML = draft.typo_custom_fonts.map(customCard).join('');
        customList.querySelectorAll('.pbc-font-card').forEach(card => {
            if (collapsed.custom.has(+card.dataset.i)) card.querySelector('[data-act="collapse"] i').className = 'fa-solid fa-chevron-down';
        });
    }

    /* ── کارت «افزودن فونت به Arta CMS» ── */
    function editorCard(name, i) {
        return '<div class="pbc-font-card" data-i="' + i + '">' + cardHeader(name || 'فونت جدید')
            + '<div class="pbc-font-card-body" style="' + (collapsed.editor.has(i) ? 'display:none' : '') + '">'
            + '<div class="pbc-field-label"><span>خانواده فونت</span><div style="display:flex;align-items:center;gap:6px;flex:1;max-width:190px;margin-right:10px">'
            + '<button type="button" class="pbc-btn-small" data-act="pick" title="انتخاب از فونت‌های موجود"><i class="fa-regular fa-folder-open"></i></button>'
            + '<input type="text" class="pbc-color-hex" data-k="name" style="flex:1;min-width:0" value="' + esc(name) + '"></div></div>'
            + '<div class="pbc-font-pick" style="display:none;margin-top:10px;max-height:180px;overflow:auto;border:1px solid #333e4d;border-radius:6px"></div>'
            + '</div></div>';
    }
    function renderEditor() {
        editorList.innerHTML = draft.typo_editor_fonts.map(editorCard).join('');
        editorList.querySelectorAll('.pbc-font-card').forEach(card => {
            if (collapsed.editor.has(+card.dataset.i)) card.querySelector('[data-act="collapse"] i').className = 'fa-solid fa-chevron-down';
        });
    }

    /* ── رفتار مشترک آیکون‌های هدر: حذف / کپی / جمع‌کردن (کشیدن با Sortable) ── */
    function wireList(list, key, kind, render) {
        list.addEventListener('click', e => {
            const btn = e.target.closest('[data-act]');
            if (!btn) return;
            const card = btn.closest('.pbc-font-card');
            const i = +card.dataset.i;
            const arr = draft[key];
            if (btn.dataset.act === 'remove') {
                arr.splice(i, 1);
                collapsed[kind] = new Set([...collapsed[kind]].filter(c => c !== i).map(c => (c > i ? c - 1 : c)));
                render(); changed();
            } else if (btn.dataset.act === 'copy') {
                arr.splice(i + 1, 0, JSON.parse(JSON.stringify(arr[i])));
                collapsed[kind] = new Set([...collapsed[kind]].map(c => (c > i ? c + 1 : c)));
                render(); changed();
            } else if (btn.dataset.act === 'collapse') {
                const body = card.querySelector('.pbc-font-card-body');
                const hide = body.style.display !== 'none';
                body.style.display = hide ? 'none' : '';
                btn.querySelector('i').className = hide ? 'fa-solid fa-chevron-down' : 'fa-solid fa-chevron-up';
                if (hide) collapsed[kind].add(i); else collapsed[kind].delete(i);
            }
        });
        Sortable.create(list, {
            handle: '.pbc-font-drag', animation: 150,
            onEnd(ev) {
                if (ev.oldIndex === ev.newIndex) return;
                const arr = draft[key];
                arr.splice(ev.newIndex, 0, arr.splice(ev.oldIndex, 1)[0]);
                collapsed[kind] = new Set();
                render(); changed();
            },
        });
    }
    wireList(customList, 'typo_custom_fonts', 'custom', renderCustom);
    wireList(editorList, 'typo_editor_fonts', 'editor', renderEditor);

    /* ── فیلدهای کارت فونت دلخواه + آپلود واقعی ── */
    customList.addEventListener('input', e => {
        const card = e.target.closest('.pbc-font-card');
        if (!card) return;
        const f = draft.typo_custom_fonts[+card.dataset.i];
        if (e.target.dataset.k) {
            f[e.target.dataset.k] = e.target.value;
            if (e.target.dataset.k === 'family') card.querySelector('.pbc-font-card-title').textContent = e.target.value || 'فونت جدید';
        } else if (e.target.dataset.url) {
            f.files = f.files || {};
            if (e.target.value.trim() === '') delete f.files[e.target.dataset.url]; else f.files[e.target.dataset.url] = e.target.value.trim();
        } else return;
        changed();
    });
    customList.addEventListener('change', e => {
        const card = e.target.closest('.pbc-font-card');
        if (!card) return;
        const f = draft.typo_custom_fonts[+card.dataset.i];
        if (e.target.tagName === 'SELECT') { f[e.target.dataset.k] = e.target.value; changed(); return; }
        const ext = e.target.dataset.file;
        const file = ext && e.target.files && e.target.files[0];
        if (!file) return;
        const btn = card.querySelector('[data-pick="' + ext + '"]');
        const label = btn.textContent;
        btn.textContent = '…'; btn.disabled = true;
        const fd = new FormData();
        fd.append('format', ext);
        fd.append('file', file);
        fetch(window.pbcTypoFontUploadUrl, { method: 'POST', headers: { 'X-CSRF-TOKEN': csrfToken, Accept: 'application/json' }, body: fd })
            .then(r => r.json().then(j => ({ ok: r.ok, j })))
            .then(({ ok, j }) => {
                if (!ok || !j.url) throw new Error((j.errors && Object.values(j.errors)[0][0]) || j.message || 'بارگذاری ناموفق بود.');
                f.files = f.files || {};
                f.files[ext] = j.url;
                card.querySelector('[data-url="' + ext + '"]').value = j.url;
                if (!f.family) {
                    f.family = file.name.replace(/\.[^.]+$/, '').replace(/[^\p{L}\p{N} _-]+/gu, ' ').trim().slice(0, 64);
                    card.querySelector('[data-k="family"]').value = f.family;
                    card.querySelector('.pbc-font-card-title').textContent = f.family || 'فونت جدید';
                }
                changed();
            })
            .catch(err => alert(err.message))
            .finally(() => { btn.textContent = label; btn.disabled = false; e.target.value = ''; });
    });
    customList.addEventListener('click', e => {
        const pick = e.target.closest('[data-pick]');
        if (pick) pick.closest('.pbc-font-card').querySelector('[data-file="' + pick.dataset.pick + '"]').click();
    });

    /* ── فیلد و آیکون پوشه‌ی کارت «افزودن فونت به Arta CMS» ── */
    editorList.addEventListener('input', e => {
        if (e.target.dataset.k !== 'name') return;
        const card = e.target.closest('.pbc-font-card');
        draft.typo_editor_fonts[+card.dataset.i] = e.target.value.trim();
        card.querySelector('.pbc-font-card-title').textContent = e.target.value || 'فونت جدید';
        changed();
    });
    editorList.addEventListener('click', e => {
        const card = e.target.closest('.pbc-font-card');
        if (!card) return;
        const box = card.querySelector('.pbc-font-pick');
        if (e.target.closest('[data-act="pick"]')) {
            const open = box.style.display === 'none';
            box.style.display = open ? '' : 'none';
            if (open) box.innerHTML = allFamilies().map(f => '<button type="button" class="pbc-font-pick-opt" data-fam="' + esc(f) + '" style="display:block;width:100%;text-align:right;background:none;border:0;border-bottom:1px solid #2b3644;color:#dfe4ea;padding:6px 10px;cursor:pointer;font-family:\'' + esc(f) + '\',Vazirmatn,sans-serif;white-space:nowrap;overflow:hidden;text-overflow:ellipsis" title="' + esc(f) + '">' + esc(f) + '</button>').join('');
            return;
        }
        const opt = e.target.closest('.pbc-font-pick-opt');
        if (opt) {
            const input = card.querySelector('[data-k="name"]');
            input.value = opt.dataset.fam;
            input.dispatchEvent(new Event('input', { bubbles: true }));
            box.style.display = 'none';
        }
    });

    /* ── دکمه‌های «+ افزودن» ── */
    document.getElementById('pbcTypoAddCustomFontBtn').addEventListener('click', () => {
        draft.typo_custom_fonts.push({ family: '', weight: '400', style: 'normal', files: {} });
        renderCustom();
        customList.lastElementChild.querySelector('[data-k="family"]').focus();
    });
    document.getElementById('pbcTypoAddEditorFontBtn').addEventListener('click', () => {
        draft.typo_editor_fonts.push('');
        renderEditor();
        editorList.lastElementChild.querySelector('[data-k="name"]').focus();
    });

    /* ── «بارگذاری فونت‌های گوگل» ── */
    const googleFields = document.getElementById('pbcTypoGoogleFields');
    googleOn.addEventListener('change', function () {
        draft.typo_google_fonts_enabled = this.checked;
        googleFields.style.display = this.checked ? '' : 'none';
        changed();
    });
    googleInput.addEventListener('input', function () { draft.typo_google_fonts = this.value; changed(); });

    renderCustom();
    renderEditor();
    datalist.innerHTML = allFamilies().map(f => '<option value="' + esc(f) + '"></option>').join('');
}

/**
 * ارسال دوباره‌ی فونت‌ها بعد از ناوبری داخل آیفریم.
 * @param {Object} draft
 * @param {Function} sendPreview
 */
export function resendTypographyPreview(draft, sendPreview) {
    sendPreview('typo_fonts', { fonts: draft.typo_custom_fonts, google: { enabled: draft.typo_google_fonts_enabled, families: draft.typo_google_fonts } });
}
