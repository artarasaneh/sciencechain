// پاپ‌آپ عمومی استایل («GSE») — طبق قانون ۴.۹ RULES.md از
// bootstrap-customizer.js به این فایل مستقل منتقل شد (gseOpen/gseRender/
// آکاردئون‌های GSE، کاملاً خالص JS/DOM، بدون هیچ وابستگی به edit()/update()ی
// PHP — فقط از/به یک آبجکت `gse` (و از همون‌جا به `draft`ی اصلی) می‌خونه/
// می‌نویسه).
//
// این ماژول خودش state (`gse`)/دیتای `GSE_TARGETS`/منطق خوانش-نویسیِ
// dot-path (`gseGet`/`gseSet`) رو نمی‌سازه — این‌ها همچنان توی
// bootstrap-customizer.js می‌مونن چون عمیقاً به `draft`/ویجت‌ها/پیش‌نمایش
// زنده‌ی فروشگاه گره خوردن (دقیقاً همون چیزی که قانون ۴.۹ گفته این
// کامپوننت «از/به یک آبجکت draft می‌خونه/می‌نویسه» بدون این‌که خودش
// بخشی از اون ساختار باشه). initGsePopup() این‌ها رو به‌عنوان وابستگی
// می‌گیره و فقط رندر/تعامل خودِ پاپ‌آپ (آکاردئون‌ها، سوییچر ریسپانسیو/
// عادی-شناور، باز/بسته‌شدن، تمرکز روی المان در پیش‌نمایش) رو پیاده می‌کند.
import { makeDraggable } from './popup-utils.js';

/**
 * @param {object} deps
 * @param {(path:string)=>any} deps.gseGet
 * @param {(path:string, value:any)=>void} deps.gseSet
 * @param {object} deps.gse - آبجکت state زنده‌ی GSE (از bootstrap-customizer.js)
 * @param {object} deps.GSE_TARGETS - کاتالوگ هدف‌های GSE
 * @param {{open:Function, close:Function}} deps.colorPicker - نمونه‌ی createColorPicker()
 * @param {(cb:(cls:string)=>void)=>void} deps.openIconPicker
 * @param {HTMLIFrameElement} deps.iframe - آیفریم پیش‌نمایش
 * @param {(field:string, value:any)=>void} deps.sendPreview
 * @param {{value:string,label:string}[]} deps.fontFamilies
 * @returns {{gseOpen:Function, gseClose:Function, gseRender:Function, gseSwatchStyle:Function, gseFocusTarget:Function}}
 */
export function initGsePopup({ gseGet, gseSet, gse, GSE_TARGETS, colorPicker, openIconPicker, iframe, sendPreview, fontFamilies }) {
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
    gseFontMenu.innerHTML = fontFamilies.map(f =>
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

    // ── آکاردئون‌های پاپ‌آپ (قانون ۳.۱: فقط یک آکاردئون هم‌زمان باز بمونه) ──
    // ⚠️ فقط ۸ آکاردئون اصلی (داخل gseAccordionsWrap) انحصاری می‌شن؛ پنل
    // ساده‌ی «پاپ‌آپ ID» (۲ آکاردئون «تغییرپذیری»/«فضا و فاصله» داخل
    // gseIdSimplePanel) طبق تصمیم صریح کاربر یک گروه جدا و مستثناست —
    // هر دو عمداً هم‌زمان پیش‌فرض بازن و با کلیک بسته نمی‌شن.
    // همگام‌سازی اولیه‌ی کلاس is-open با وضعیت واقعی نمایش بدنه — برای
    // آکاردئون‌هایی که پیش‌فرض باز هستن (idPopupCustomize/idPopupSpacing)
    // قبل از اولین کلیک هم رنگ هدر درست باشه.
    document.querySelectorAll('[data-gse-accordion]').forEach(header => {
        const body = gseCard.querySelector('[data-gse-body="' + header.dataset.gseAccordion + '"]');
        if (body) header.classList.toggle('is-open', body.style.display !== 'none');
    });
    const gseMainAccordionHeaders = Array.from(document.getElementById('gseAccordionsWrap').querySelectorAll('[data-gse-accordion]'));
    gseMainAccordionHeaders.forEach(header => {
        header.addEventListener('click', () => {
            const key = header.dataset.gseAccordion;
            const body = gseCard.querySelector('[data-gse-body="' + key + '"]');
            const wasOpen = body.style.display !== 'none';
            gseMainAccordionHeaders.forEach(h => {
                gseCard.querySelector('[data-gse-body="' + h.dataset.gseAccordion + '"]').style.display = 'none';
                h.querySelector('.gse-chevron').textContent = '▼';
                h.classList.remove('is-open');
            });
            if (!wasOpen) {
                body.style.display = 'block';
                header.querySelector('.gse-chevron').textContent = '▲';
                header.classList.add('is-open');
            }
        });
    });
    // پنل ساده‌ی «پاپ‌آپ ID» — توگل مستقل، بدون بستن خودکار هم‌گروهی‌ها.
    document.getElementById('gseIdSimplePanel').querySelectorAll('[data-gse-accordion]').forEach(header => {
        header.addEventListener('click', () => {
            const key = header.dataset.gseAccordion;
            const body = gseCard.querySelector('[data-gse-body="' + key + '"]');
            const open = body.style.display !== 'none';
            body.style.display = open ? 'none' : 'block';
            header.querySelector('.gse-chevron').textContent = open ? '▼' : '▲';
            header.classList.toggle('is-open', !open);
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
            // باگ ۴: title هم همراه متن ست می‌شه تا با برچسب بلند، متن
            // کامل با هاور (تولتیپ مرورگر) در دسترس بمونه — طبق قانون ۲.۲.
            gseStateNormalBtn.textContent = target.label;
            gseStateNormalBtn.title = target.label;
            gseStateHoverBtn.textContent = target.hoverLabel || 'شناور';
            gseStateHoverBtn.title = target.hoverLabel || 'شناور';
        } else {
            gseTitleEl.style.display = '';
            gseStateTabsEl.style.display = 'none';
            gseTitleEl.textContent = target.label;
            gseTitleEl.title = target.label;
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

    return { gseOpen, gseClose, gseRender, gseSwatchStyle, gseFocusTarget };
}
