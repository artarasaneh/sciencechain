// ═══ کانواس آرت‌منتور (نسخه‌ی ۲) — اسکریپت داخل iframe ════════════════════════
// قاعده‌ی کاربر (۲۰۲۶-۱۲-۰۸): «هیچ تفاوتی بین صفحه‌ی ویرایشگر و صفحه‌ی منتشرشده نباید
// باشد؛ تنها فرق، خودِ ابزار ویرایشگر است.»
//
// این iframe خودِ صفحه‌ی منتشرشده است (artmentor::render با همان layout/CSS/JS قالب).
// HTML هر بخش را سرور با همان PageRenderer سایت می‌سازد (PageBuilderController::
// canvasRender) و این اسکریپت فقط:
//   ۱. بخش‌ها را بدون هیچ wrapper اضافه جای نشانگر #pb-canvas-anchor می‌گذارد/عوض می‌کند،
//      اسکریپت‌های داخل HTML را مثل بار اول صفحه اجرا می‌کند و runtime سایت را با
//      pbInitScope روی همان بخش راه می‌اندازد (اسلایدر/تب/شمارنده/… دقیقاً مثل سایت)؛
//   ۲. ابزار ویرایشگر (outline هاور/انتخاب، دکمه‌های کوچک) را روی یک لایه‌ی جدا
//      (shadow DOM، position:fixed، بیرون از <body>) می‌کشد — هیچ جایی در چیدمان نمی‌گیرد
//      و هاور/کلیک محتوا را نمی‌کشد (برخلاف pointer-events:none کانواس قدیمی)؛
//   ۳. کلیک را در فاز capture می‌گیرد: المان انتخاب می‌شود، رفتار خودِ صفحه (تب، آکاردئون،
//      اسلایدر، پخش ویدیو) مثل سایت اجرا می‌شود، اما ناوبری لینک، ارسال فرم و اکشن‌های
//      سمت سرور (افزودن به سبد) اجرا نمی‌شوند — تفاوت ناگزیر و اعلام‌شده.
//
// وضعیت (config، انتخاب، تاریخچه) فقط در ویرایشگر (پنجره‌ی والد، Alpine) است؛ این فایل
// از طریق window.parent.pbCanvasBridge با آن حرف می‌زند و API خودش را در
// window.pbCanvasAgent می‌گذارد.

(function () {
    const editor = (window.parent && window.parent !== window) ? window.parent : null;
    const anchor = document.getElementById('pb-canvas-anchor');
    if (!editor || !anchor) return;

    /** @returns {object|null} پل ویرایشگر (pagebuilder.js ‹ canvasBridge) */
    const bridge = () => editor.pbCanvasBridge || null;

    // ── ۱. ناحیه‌ی بخش‌ها ─────────────────────────────────────────────────
    // نشانگر با یک کامنت عوض می‌شود: کامنت روی هیچ selector CSS (:first-child، +، ~)
    // اثر ندارد، پس ساختار DOM برای CSS دقیقاً مثل سایت است.
    const host = anchor.parentNode;
    const tail = document.createComment('pb-canvas-end');
    host.replaceChild(tail, anchor);

    /** @type {Map<string, {start: Comment, end: Comment}>} */
    const sections = new Map();
    /** @type {WeakSet<Element>} المان‌های ریشه‌ی هر بخش */
    const sectionRoots = new WeakSet();

    /**
     * گره‌های بین دو کامنت مرز یک بخش.
     * @param {{start: Comment, end: Comment}} sec
     * @returns {Node[]}
     */
    function nodesOf(sec) {
        const out = [];
        for (let n = sec.start.nextSibling; n && n !== sec.end; n = n.nextSibling) out.push(n);
        return out;
    }

    /**
     * اسکریپت‌های HTML تزریق‌شده اجرا نمی‌شوند (innerHTML)؛ روی سایت اجرا می‌شوند ⇒
     * هر <script> با یک نسخه‌ی تازه عوض می‌شود تا دقیقاً مثل بار اول صفحه اجرا شود.
     * @param {Element} root
     */
    function activateScripts(root) {
        const list = root.tagName === 'SCRIPT' ? [root] : Array.from(root.querySelectorAll('script'));
        list.forEach((old) => {
            const s = document.createElement('script');
            for (const a of old.attributes) s.setAttribute(a.name, a.value);
            s.async = false;
            s.textContent = old.textContent;
            old.replaceWith(s);
        });
    }

    /**
     * جایگزینی (یا افزودن) HTML یک بخش.
     * @param {string} id
     * @param {string} html
     */
    function putSection(id, html) {
        const tpl = document.createElement('template');
        tpl.innerHTML = html;
        const frag = tpl.content;
        const roots = Array.from(frag.children);

        let sec = sections.get(id);
        if (!sec) {
            sec = { start: document.createComment('pb-s:' + id), end: document.createComment('/pb-s:' + id) };
            host.insertBefore(sec.start, tail);
            host.insertBefore(sec.end, tail);
            sections.set(id, sec);
        } else {
            nodesOf(sec).forEach((n) => n.remove());
        }
        host.insertBefore(frag, sec.end);

        roots.forEach((el) => {
            sectionRoots.add(el);
            if (el.tagName === 'SCRIPT') activateScripts(el);
        });
        roots.forEach((el) => { if (el.tagName !== 'SCRIPT') activateScripts(el); });
        roots.forEach((el) => {
            if (el.tagName !== 'SCRIPT' && el.tagName !== 'STYLE' && typeof window.pbInitScope === 'function') {
                try { window.pbInitScope(el); } catch (e) { console.error('[pb-canvas] runtime init', e); }
            }
        });
    }

    /**
     * حذف کامل یک بخش.
     * @param {string} id
     */
    function removeSection(id) {
        const sec = sections.get(id);
        if (!sec) return;
        nodesOf(sec).forEach((n) => n.remove());
        sec.start.remove();
        sec.end.remove();
        sections.delete(id);
    }

    /**
     * چیدن بخش‌ها به ترتیب config و حذف بخش‌های حذف‌شده.
     * @param {string[]} order
     */
    function applyOrder(order) {
        const keep = new Set(order);
        Array.from(sections.keys()).forEach((id) => { if (!keep.has(id)) removeSection(id); });
        order.forEach((id) => {
            const sec = sections.get(id);
            if (!sec) return;
            const nodes = [sec.start, ...nodesOf(sec), sec.end];
            nodes.forEach((n) => host.insertBefore(n, tail));
        });
    }

    /**
     * آیا المان داخل یکی از بخش‌های این برگه است (نه سربرگ/پاورقی قالب)؟
     * @param {Element} el
     * @returns {boolean}
     */
    function inSections(el) {
        let top = el;
        while (top && top.parentNode !== host) top = top.parentNode;
        return !!top && sectionRoots.has(top);
    }

    /**
     * نزدیک‌ترین گره‌ی config (کانتینر/ویجت) به یک المان. آیتم‌های شبکه‌ی حلقه شناسه‌ی
     * گره‌های الگو را دارند که در این برگه نیستند ⇒ تا اولین جدِ موجود بالا می‌رود.
     * @param {EventTarget|null} target
     * @returns {Element|null}
     */
    function nodeFrom(target) {
        let el = target instanceof Element ? target : (target && target.parentElement) || null;
        const b = bridge();
        while (el) {
            el = el.closest('[data-container-id]');
            if (!el) return null;
            if (inSections(el) && b && b.has(el.getAttribute('data-container-id'))) return el;
            el = el.parentElement;
        }
        return null;
    }

    /**
     * المان یک گره در بخش‌ها.
     * @param {string|null} id
     * @returns {Element|null}
     */
    function elementOf(id) {
        if (!id) return null;
        const list = host.querySelectorAll('[data-container-id="' + CSS.escape(id) + '"]');
        for (const el of list) if (inSections(el)) return el;
        return null;
    }

    // ── ۲. لایه‌ی ابزار ویرایشگر ─────────────────────────────────────────
    // تگ سفارشی + shadow DOM ⇒ هیچ CSS قالب رویش اثر ندارد و هیچ CSS آن به صفحه نشت
    // نمی‌کند. بیرون از <body> (فرزند <html>) ⇒ selectorهای body > * دست نمی‌خورند.
    const ovHost = document.createElement('pb-canvas-overlay');
    ovHost.style.cssText = 'all:initial;position:fixed;inset:0;pointer-events:none;z-index:2147483646;display:block';
    document.documentElement.appendChild(ovHost);
    const shadow = ovHost.attachShadow({ mode: 'open' });
    // رنگ‌ها/اندازه‌ها عیناً همان کانواس قدیمی (index.blade.php: .pb-container-overlay،
    // .pb-corner-settings، .pb-widget-edit-btn) و CLAUDE.md «UI / رنگ‌بندی».
    shadow.innerHTML = `
<style>
  :host { all: initial; }
  .box { position: absolute; box-sizing: border-box; pointer-events: none; display: none; }
  .box.sec { outline: 2px solid #3b82f6; outline-offset: -2px; }
  .box.inner { outline: 1px dashed #e0004f; outline-offset: -1px; }
  .box.widget { outline: 1px dashed #6e6e6e; outline-offset: -1px; }
  .chip { position: absolute; display: none; height: 24px; align-items: stretch; border-radius: 6px; overflow: hidden;
          background: #64748b; direction: ltr; pointer-events: auto; transform: translateX(-50%); white-space: nowrap;
          font: 500 11px/24px Vazirmatn, Tahoma, sans-serif; }
  .chip button, .chip .handle { width: 24px; height: 24px; border: 0; padding: 0; margin: 0; cursor: pointer; color: #fff;
          background: rgba(255,255,255,0.1); display: flex; align-items: center; justify-content: center; font-size: 12px; }
  .chip .handle { width: auto; padding: 0 8px; background: transparent; cursor: move; }
  .chip button:hover { background: rgba(255,255,255,0.25); }
  .chip button.danger:hover { background: rgba(239,68,68,0.6); }
  .chip .sep { width: 1px; background: rgba(255,255,255,0.3); margin: 3px 0; }
  .corner { position: absolute; display: none; width: 18px; height: 18px; background: #e0004f; border: 0; padding: 0;
          cursor: pointer; pointer-events: auto; }
  .pencil { position: absolute; display: none; width: 18px; height: 18px; background: #6e6e6e; border: 0; padding: 0;
          color: #fff; cursor: pointer; pointer-events: auto; align-items: center; justify-content: center; }
  .pencil:hover { background: #555; }
  .pencil svg { width: 10px; height: 10px; fill: currentColor; }
  .empty { position: absolute; display: none; box-sizing: border-box; border: 1px dashed #B0B8C1; pointer-events: none;
          align-items: center; justify-content: center; }
  /* مینیمال (درخواست کاربر ۲۰۲۶-۱۲-۰۸): فقط خط آبی دور دایره و «+» نازک — نه دایره‌ی توپر */
  .empty button { pointer-events: auto; width: 28px; height: 28px; border-radius: 50%; border: 1.5px solid #1967d2; padding: 0;
          background: transparent; color: #1967d2; cursor: pointer; display: flex; align-items: center; justify-content: center;
          transition: background-color .15s; }
  .empty button:hover { background: rgba(25,103,210,0.08); }
  .empty button svg { width: 12px; height: 12px; display: block; }
  .placeholder { position: absolute; box-sizing: border-box; border: 1px dashed #cbd5e1; background: #f1f5f9; color: #94a3b8;
          display: flex; align-items: center; justify-content: center; pointer-events: none;
          font: 12px/1.4 Vazirmatn, Tahoma, sans-serif; overflow: hidden; white-space: nowrap; text-overflow: ellipsis; }
  .drop { position: absolute; display: none; background: #1967d2; pointer-events: none; border-radius: 2px; }
  .structure { position: absolute; box-sizing: border-box; outline: 1px dashed #B0B8C1; outline-offset: -1px; pointer-events: none; }
  .resize { position: absolute; width: 10px; pointer-events: auto; cursor: col-resize; display: flex; justify-content: center; }
  .resize::after { content: ''; width: 2px; height: 100%; background: #1967d2; opacity: 0; transition: opacity .15s; border-radius: 1px; }
  .resize:hover::after, .resize.active::after { opacity: 1; }
  .ghost { position: absolute; display: none; pointer-events: none; padding: 0 10px; height: 26px; border-radius: 13px;
          background: #1967d2; color: #fff; font: 500 12px/26px Vazirmatn, Tahoma, sans-serif; white-space: nowrap;
          box-shadow: 0 4px 12px rgba(0,0,0,.2); direction: rtl; }
  .src { position: absolute; display: none; pointer-events: none; background: rgba(25,103,210,0.08); outline: 2px dashed #1967d2;
          outline-offset: -2px; }
  .loop-hint { position: absolute; box-sizing: border-box; display: flex; flex-direction: column; align-items: center; justify-content: center;
          gap: 6px; padding: 12px; color: #94a3b8; pointer-events: none; text-align: center;
          font: 12px/1.6 Vazirmatn, Tahoma, sans-serif; direction: rtl; }
  .loop-badge { position: absolute; display: flex; align-items: center; gap: 6px; height: 22px; padding: 0 8px; border-radius: 0 0 0 6px;
          background: #e0004f; color: #fff; font: 500 11px/22px Vazirmatn, Tahoma, sans-serif; white-space: nowrap; direction: rtl;
          pointer-events: auto; transform: translateX(-100%); }
  .loop-badge a { color: #fff; text-decoration: underline; cursor: pointer; }
</style>
<div class="layer" id="structure"></div>
<div class="layer" id="empties"></div>
<div class="layer" id="resizers"></div>
<div class="src" id="src"></div>
<div class="drop" id="drop"></div>
<div class="ghost" id="ghost"></div>
<div class="box" id="hover"></div>
<div class="box" id="sel"></div>
<div class="chip" id="chip">
  <button type="button" data-act="add-before" title="افزودن کانتینر قبل">+</button><span class="sep"></span>
  <span class="handle" data-act="settings" title="ویرایش">&#x2725;</span><span class="sep"></span>
  <button type="button" class="danger" data-act="delete" title="حذف">&#10005;</button>
</div>
<button type="button" class="corner" id="corner" data-act="settings" title="ویرایش"></button>
<button type="button" class="pencil" id="pencil" data-act="select" title="ویرایش"><svg viewBox="0 0 512 512"><path d="M362.7 19.3 314.3 67.7l130 130 48.4-48.4c25-25 25-65.5 0-90.5L453.3 19.3c-25-25-65.5-25-90.5 0zM291.7 90.3 58.6 323.5c-10.4 10.4-18 23.3-22.2 37.4L1 481.2c-2.5 8.5-.2 17.6 6 23.8s15.3 8.5 23.7 6.1l120.3-35.4c14.1-4.2 27-11.8 37.4-22.2L421.7 220.3z"/></svg></button>
`;
    const $ = (id) => shadow.getElementById(id);
    /** «+» با دو خط نازک (متن «+» در فونت‌های مختلف ضخامت/جای متفاوت دارد) */
    const PLUS_ICON = '<svg viewBox="0 0 12 12" aria-hidden="true"><path d="M6 1v10M1 6h10" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" fill="none"/></svg>';
    const ui = { hover: $('hover'), sel: $('sel'), chip: $('chip'), corner: $('corner'), pencil: $('pencil'), structure: $('structure'), empties: $('empties'), drop: $('drop'), resizers: $('resizers'), ghost: $('ghost'), src: $('src') };

    let hoverId = null;
    let selectedId = null;
    let chromeOff = false;
    /** @type {{id: string, x0: number, y0: number, active: boolean, pointerId: number}|null} کشیدن گره */
    let drag = null;
    /** @type {object|null} کشیدن دستگیره‌ی عرض */
    let resizing = null;
    /** کلیکِ بعد از پایان یک کشیدن نباید «انتخاب/تنظیمات» حساب شود */
    let suppressClick = false;

    /**
     * نوع گره برای رنگ outline: بخش (عمق ۰) / کانتینر داخلی / ویجت.
     * @param {string} id
     * @returns {'sec'|'inner'|'widget'|null}
     */
    function kindOf(id) {
        const info = bridge() ? bridge().info(id) : null;
        if (!info) return null;
        if (info.type === 'widget') return 'widget';
        return info.depth === 0 ? 'sec' : 'inner';
    }

    /**
     * @param {HTMLElement} box
     * @param {DOMRect} r
     */
    function place(box, r) {
        box.style.left = r.left + 'px';
        box.style.top = r.top + 'px';
        box.style.width = r.width + 'px';
        box.style.height = r.height + 'px';
    }

    /** گره‌ی صاحب هر دکمه (نوار بخش / گوشه‌ی کانتینر / مداد ویجت) در این فریم */
    const owner = { chip: null, corner: null, pencil: null };

    /**
     * @param {HTMLElement} el
     * @param {boolean} on
     */
    function show(el, on) {
        el.style.display = on ? (el.classList.contains('chip') || el.classList.contains('pencil') ? 'flex' : 'block') : 'none';
    }

    /**
     * رسم outline هاور/انتخاب و دکمه‌های کوچک — هر فریم (ارزان: چند getBoundingClientRect)،
     * تا با اسلایدر/انیمیشن/اسکرول همیشه روی المان بماند.
     */
    function drawFocus() {
        const outline = (box, id) => {
            const el = id && !chromeOff ? elementOf(id) : null;
            if (!el) { show(box, false); return; }
            box.className = 'box ' + (kindOf(id) || 'widget');
            place(box, el.getBoundingClientRect());
            show(box, true);
        };
        outline(ui.hover, hoverId !== selectedId ? hoverId : null);
        outline(ui.sel, selectedId);

        // دکمه‌ها مثل کانواس قدیمی (.pb-hovered / .pb-selected): هم گره‌ی زیر موس و هم گره‌ی
        // انتخاب‌شده دکمه‌ی خودشان را دارند؛ هم‌نوع بودند ⇒ زیر موس. وسط کشیدن هیچ‌کدام.
        const busy = (drag && drag.active) || resizing;
        owner.chip = owner.corner = owner.pencil = null;
        if (!chromeOff && !busy) {
            for (const id of [selectedId, hoverId]) {
                const k = id && elementOf(id) ? kindOf(id) : null;
                if (k) owner[k === 'sec' ? 'chip' : (k === 'inner' ? 'corner' : 'pencil')] = id;
            }
        }
        show(ui.chip, !!owner.chip);
        show(ui.corner, !!owner.corner);
        show(ui.pencil, !!owner.pencil);
        if (owner.chip) {
            const r = elementOf(owner.chip).getBoundingClientRect();
            ui.chip.style.left = (r.left + r.width / 2) + 'px';
            ui.chip.style.top = Math.max(0, r.top - 24) + 'px';
        }
        if (owner.corner) {
            const r = elementOf(owner.corner).getBoundingClientRect();
            ui.corner.style.left = (r.right - 18) + 'px';
            ui.corner.style.top = r.top + 'px';
        }
        if (owner.pencil) {
            const r = elementOf(owner.pencil).getBoundingClientRect();
            ui.pencil.style.left = r.left + 'px';
            ui.pencil.style.top = r.top + 'px';
        }
    }

    /**
     * گره‌ی صاحب دکمه‌ای که کلیک/کشیده شده.
     * @param {Element} btn
     * @returns {string|null}
     */
    function ownerOf(btn) {
        if (btn.closest('#chip')) return owner.chip;
        if (btn.closest('#corner')) return owner.corner;
        if (btn.closest('#pencil')) return owner.pencil;
        return null;
    }

    /**
     * خط‌چین ثابت کانتینرهای داخلی + جای خالی کانتینرهای بدون فرزند (همان رفتار کانواس
     * قدیمی). کانتینر خالی روی سایت ارتفاع صفر دارد؛ در ویرایشگر باید جای افزودن داشته
     * باشد ⇒ این تنها جایی است که ویرایشگر روی چیدمان اثر می‌گذارد (min-height روی
     * .pb-ci همان کانتینر، با data-pb-canvas-empty) — تفاوت ناگزیر و اعلام‌شده.
     */
    function drawStructure() {
        ui.structure.textContent = '';
        ui.empties.textContent = '';
        if (!resizing) ui.resizers.textContent = '';
        host.toggleAttribute('data-pb-canvas-empty-page', !chromeOff && sections.size === 0);
        if (chromeOff) return;
        const b = bridge();
        if (!b) return;
        if (sections.size === 0) {
            // برگه‌ی خالی: جای «افزودن ساختار» (همان انتخاب‌گر سراسری نوار بالا)
            const hr = host.getBoundingClientRect();
            const e = document.createElement('div');
            e.className = 'empty';
            e.style.display = 'flex';
            place(e, { left: hr.left + 24, top: hr.top + 24, width: Math.max(0, hr.width - 48), height: 152 });
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.innerHTML = PLUS_ICON;
            btn.title = 'افزودن ساختار';
            btn.addEventListener('click', (ev) => { ev.stopPropagation(); bridge()?.addSection(); });
            e.appendChild(btn);
            ui.empties.appendChild(e);
            return;
        }
        sections.forEach((sec) => {
            nodesOf(sec).forEach((root) => {
                if (!(root instanceof Element)) return;
                const all = [root, ...root.querySelectorAll('[data-container-id]')];
                all.forEach((el) => {
                    const id = el.getAttribute('data-container-id');
                    if (!id) return;
                    const info = b.info(id);
                    if (!info) return;
                    const r = el.getBoundingClientRect();
                    if (r.bottom < 0 || r.top > window.innerHeight || r.width === 0) return;
                    if (info.type === 'widget') {
                        if (el.hasAttribute('data-pb-canvas-empty')) {
                            const ph = document.createElement('div');
                            ph.className = 'placeholder';
                            ph.textContent = info.label || '';
                            place(ph, r);
                            ui.empties.appendChild(ph);
                        }
                        return;
                    }
                    if (info.depth > 0) {
                        const box = document.createElement('div');
                        box.className = 'structure';
                        place(box, r);
                        ui.structure.appendChild(box);
                    }
                    if (info.loop) { drawLoop(el, id, info, r); return; }
                    if (!resizing && !(drag && drag.active)) drawResizers(el, id);
                    if (info.picker) return;
                    if (info.empty) {
                        const ci = el.querySelector(':scope > .pb-ci') || el;
                        const cr = ci.getBoundingClientRect();
                        const e = document.createElement('div');
                        e.className = 'empty';
                        e.style.display = 'flex';
                        place(e, cr);
                        const btn = document.createElement('button');
                        btn.type = 'button';
                        btn.innerHTML = PLUS_ICON;
                        btn.title = 'افزودن المان';
                        btn.addEventListener('click', (ev) => { ev.stopPropagation(); bridge()?.addWidgetTo(id); });
                        e.appendChild(btn);
                        ui.empties.appendChild(e);
                    }
                });
            });
        });
    }

    /**
     * شبکه/چرخ و فلک حلقه: بدون الگو ⇒ همان راهنمای کانواس قدیمی؛ با الگو ⇒ نشان «الگو: …»
     * با لینک «ویرایش» (container-node.blade.php ‹ .pb-loop-template-badge).
     * @param {Element} el
     * @param {string} id
     * @param {object} info
     * @param {DOMRect} r
     */
    function drawLoop(el, id, info, r) {
        if (!info.loop.templatePageId) {
            const hint = document.createElement('div');
            hint.className = 'loop-hint';
            hint.textContent = 'هنوز الگویی برای این ' + (info.loop.kind === 'loop-carousel' ? 'چرخ و فلک حلقه' : 'شبکه حلقه')
                + ' انتخاب نشده — از پنل تنظیمات سمت راست، «یک الگو ایجاد کنید» یا از الگوهای موجود یکی را انتخاب کنید';
            place(hint, r);
            ui.empties.appendChild(hint);
            return;
        }
        const badge = document.createElement('div');
        badge.className = 'loop-badge';
        badge.title = 'این الگو روی سایت منتشرشده به‌ازای هر رکورد واقعی تکرار می‌شود';
        const name = document.createElement('span');
        name.textContent = 'الگو: ' + (info.loop.templateName || 'بدون نام');
        const edit = document.createElement('a');
        edit.textContent = 'ویرایش';
        edit.addEventListener('click', (ev) => { ev.stopPropagation(); ev.preventDefault(); bridge()?.editLoopTemplate(info.loop.templatePageId); });
        badge.append(name, edit);
        badge.style.left = r.right + 'px';
        badge.style.top = Math.max(0, r.top) + 'px';
        ui.empties.appendChild(badge);
    }

    /**
     * دستگیره‌ی تغییر عرض بین دو کانتینر کنار هم در یک ردیف (همان .pb-resize-handle کانواس
     * قدیمی). از چیدمان واقعی خوانده می‌شود: ردیفی که در موبایل ستونی شده دستگیره ندارد.
     * @param {Element} el  کانتینر والد
     * @param {string} id
     */
    function drawResizers(el, id) {
        const b = bridge();
        const area = el.querySelector(':scope > .pb-ci');
        if (!b || !area) return;
        const cs = getComputedStyle(area);
        if (!cs.display.includes('flex') || !cs.flexDirection.startsWith('row')) return;
        const kids = Array.from(area.children).filter((k) => {
            const i = b.info(k.getAttribute('data-container-id'));
            return i && i.parent === id;
        });
        for (let i = 0; i < kids.length - 1; i++) {
            const ia = b.info(kids[i].getAttribute('data-container-id'));
            const ib = b.info(kids[i + 1].getAttribute('data-container-id'));
            if (ia.type === 'widget' || ib.type === 'widget') continue;
            const ra = kids[i].getBoundingClientRect();
            const rb = kids[i + 1].getBoundingClientRect();
            const top = Math.max(ra.top, rb.top);
            const bottom = Math.min(ra.bottom, rb.bottom);
            if (bottom - top < 8) continue; // شکسته به سطر بعد (wrap) ⇒ کنار هم نیستند
            const x = ra.left > rb.left ? (rb.right + ra.left) / 2 : (ra.right + rb.left) / 2;
            const h = document.createElement('div');
            h.className = 'resize';
            h.dataset.a = kids[i].getAttribute('data-container-id');
            h.dataset.b = kids[i + 1].getAttribute('data-container-id');
            h.dataset.parent = id;
            place(h, { left: x - 5, top, width: 10, height: bottom - top });
            ui.resizers.appendChild(h);
        }
    }

    /**
     * علامت‌گذاری گره‌های «بی‌اندازه» برای جای خالی ویرایشگر: کانتینر بدون فرزند، و ویجتی
     * که روی سایت هیچ چیزی نشان نمی‌دهد (مثلاً «تصویر» بدون فایل، «لنگر»، HTML خالی) —
     * وگرنه در کانواس نامرئی و غیرقابل‌انتخاب می‌شد. اندازه بدون علامت‌ها سنجیده می‌شود.
     */
    function markEmpties() {
        const b = bridge();
        host.querySelectorAll('[data-pb-canvas-empty]').forEach((el) => el.removeAttribute('data-pb-canvas-empty'));
        if (!b || chromeOff) return;
        const marks = [];
        sections.forEach((sec) => nodesOf(sec).forEach((root) => {
            if (!(root instanceof Element)) return;
            [root, ...root.querySelectorAll('[data-container-id]')].forEach((el) => {
                const info = b.info(el.getAttribute('data-container-id'));
                if (!info) return;
                if (info.type !== 'widget' ? info.empty : (el.offsetHeight === 0 && getComputedStyle(el).display !== 'none')) marks.push(el);
            });
        }));
        marks.forEach((el) => el.setAttribute('data-pb-canvas-empty', ''));
        // جای انتخاب‌گر ساختار (پنجره‌ی والد روی همین کادر می‌کشدش)
        host.querySelectorAll('[data-pb-canvas-picker]').forEach((el) => el.removeAttribute('data-pb-canvas-picker'));
        const pick = b.pickerId ? b.pickerId() : null;
        const pel = pick ? elementOf(pick) : null;
        if (pel) pel.setAttribute('data-pb-canvas-picker', '');
    }

    let structureDirty = true;
    /** حلقه‌ی رسم: outline کانونی هر فریم، ساختار فقط وقتی چیزی جابه‌جا شده. */
    function frame() {
        drawFocus();
        if (structureDirty) { structureDirty = false; drawStructure(); }
        requestAnimationFrame(frame);
    }
    const markStructure = () => { structureDirty = true; };
    // تصویر/فونتی که دیرتر می‌رسد اندازه‌ی گره را عوض می‌کند ⇒ «بی‌اندازه»ها دوباره سنجیده شوند
    let marksTimer = null;
    const scheduleMarks = () => { clearTimeout(marksTimer); marksTimer = setTimeout(() => { markEmpties(); markStructure(); }, 120); };
    document.addEventListener('load', (e) => { if (e.target && e.target.tagName === 'IMG') scheduleMarks(); }, true);
    if (document.fonts && document.fonts.addEventListener) document.fonts.addEventListener('loadingdone', scheduleMarks);
    window.addEventListener('scroll', markStructure, { passive: true, capture: true });
    window.addEventListener('resize', markStructure);
    new ResizeObserver(markStructure).observe(document.body);

    shadow.addEventListener('click', (e) => {
        if (suppressClick) { e.stopPropagation(); return; }
        const btn = e.target.closest('[data-act]');
        const id = btn ? ownerOf(btn) : null;
        if (!id) return;
        e.stopPropagation();
        const b = bridge();
        if (!b) return;
        const act = btn.getAttribute('data-act');
        if (act === 'delete') b.remove(id);
        else if (act === 'add-before') b.addBefore(id);
        else if (act === 'settings') b.settings(id);
        else b.select(id);
    });

    // ── ۳. رویدادهای محتوا ────────────────────────────────────────────────
    // اکشن‌هایی که روی سایت چیزی را سمت سرور عوض می‌کنند (سبد خرید) در ویرایشگر
    // هرگز اجرا نمی‌شوند.
    const SIDE_EFFECTS = '.pb-cart-add-btn, .pb-add-to-cart button, [data-pb-cart-remove], .pb-cart-menu-remove';

    document.addEventListener('click', (e) => {
        if (suppressClick) { e.preventDefault(); e.stopPropagation(); return; }
        const t = e.target instanceof Element ? e.target : null;
        const link = t && t.closest('a[href]');
        if (link) {
            const href = link.getAttribute('href') || '';
            // فقط لنگرهای همان صفحه (#…) مثل سایت رفتار می‌کنند؛ هر ناوبری دیگری نه.
            if (!href.startsWith('#') || link.target === '_blank') e.preventDefault();
        }
        if (t && t.closest(SIDE_EFFECTS)) {
            e.preventDefault();
            e.stopPropagation();
        }
        const node = nodeFrom(t);
        bridge()?.select(node ? node.getAttribute('data-container-id') : null);
    }, true);

    document.addEventListener('submit', (e) => { e.preventDefault(); e.stopPropagation(); }, true);

    document.addEventListener('contextmenu', (e) => {
        const node = nodeFrom(e.target);
        if (!node) return;
        e.preventDefault();
        e.stopPropagation();
        bridge()?.contextMenu(node.getAttribute('data-container-id'), e.clientX, e.clientY);
    }, true);

    document.addEventListener('mouseover', (e) => {
        // موس روی دکمه‌های لایه‌ی ویرایشگر ⇒ گره‌ی فعلی حفظ شود (وگرنه دکمه زیر موس محو می‌شود)
        if (e.target === ovHost) return;
        const node = nodeFrom(e.target);
        hoverId = node ? node.getAttribute('data-container-id') : null;
    }, true);
    document.documentElement.addEventListener('mouseleave', () => { hoverId = null; });

    // میان‌برهای صفحه‌کلید ویرایشگر (Ctrl+Z، Delete، …) روی سند والد گوش می‌دهند؛
    // وقتی فوکوس داخل iframe است همان رویداد به والد فرستاده می‌شود.
    document.addEventListener('keydown', (e) => {
        const a = document.activeElement;
        if (a && (a.tagName === 'INPUT' || a.tagName === 'TEXTAREA' || a.tagName === 'SELECT' || a.isContentEditable)) return;
        if (bridge()?.keydown(e)) e.preventDefault();
    }, true);

    // ── رها کردن المان از پنل «المان‌ها» (پنجره‌ی والد) روی iframe ─────────────
    // پنل همان dragstart قبلی را دارد (dataTransfer «text/widget»)؛ اینجا فقط محل رها
    // شدن روی HTML واقعی صفحه حساب می‌شود — همان الگوریتم computeDropPosition کانواس
    // قدیمی (pagebuilder.js ‹ initElementPanelDrag)، روی فرزندان .pb-ci هر کانتینر.

    /**
     * @param {number} x
     * @param {number} y
     * @param {EventTarget} target
     * @returns {{parentId: string|null, index: number|null, line: object|null}|null}
     */
    function computeDrop(x, y, target) {
        const b = bridge();
        if (!b) return null;
        const node = nodeFrom(target);
        if (!node) {
            // بیرون از هر بخش ⇒ بخش تازه بین بخش‌ها (یا ته صفحه)
            const hr = host.getBoundingClientRect();
            if (x < hr.left || x > hr.right) return null;
            const d = slotIn(null, x, y, null);
            return d ? { parentId: null, index: d.index, line: d.line } : { parentId: null, index: null, line: null };
        }
        const id = node.getAttribute('data-container-id');
        const info = b.info(id);
        if (info.loop) return null; // شبکه/چرخ‌وفلک حلقه فرزند دستی نمی‌پذیرد (کانواس قدیمی هم)
        const parentId = info.type === 'widget' ? info.parent : id;
        const parentEl = elementOf(parentId);
        if (!parentEl) return null;
        const area = parentEl.querySelector(':scope > .pb-ci') || parentEl;
        const kids = Array.from(area.children).filter((el) => {
            const i = b.info(el.getAttribute('data-container-id'));
            return i && i.parent === parentId;
        });
        if (!kids.length) {
            const r = area.getBoundingClientRect();
            return { parentId, index: 0, line: { vertical: false, y: r.top + r.height / 2, left: r.left, right: r.right } };
        }
        const dir = getComputedStyle(area).flexDirection;
        const isRow = dir === 'row' || dir === 'row-reverse';
        let rtl = true;
        if (isRow && kids.length > 1) {
            const a = kids[0].getBoundingClientRect();
            const z = kids[kids.length - 1].getBoundingClientRect();
            rtl = ((a.left + a.right) / 2) > ((z.left + z.right) / 2);
        }
        for (let i = 0; i < kids.length; i++) {
            const r = kids[i].getBoundingClientRect();
            if (isRow) {
                const mid = (r.left + r.right) / 2;
                if (rtl ? (x > mid) : (x < mid)) return { parentId, index: i, line: { vertical: true, x: rtl ? r.right : r.left, top: r.top, bottom: r.bottom } };
            } else if (y < (r.top + r.bottom) / 2) {
                return { parentId, index: i, line: { vertical: false, y: r.top, left: r.left, right: r.right } };
            }
        }
        const last = kids[kids.length - 1].getBoundingClientRect();
        return isRow
            ? { parentId, index: kids.length, line: { vertical: true, x: rtl ? last.left : last.right, top: last.top, bottom: last.bottom } }
            : { parentId, index: kids.length, line: { vertical: false, y: last.bottom, left: last.left, right: last.right } };
    }

    /** @param {object|null} line */
    function drawDropLine(line) {
        if (!line) { ui.drop.style.display = 'none'; return; }
        if (line.vertical) place(ui.drop, { left: line.x - 2, top: line.top, width: 4, height: line.bottom - line.top });
        else place(ui.drop, { left: line.left, top: line.y - 2, width: line.right - line.left, height: 4 });
        ui.drop.style.display = 'block';
    }

    const isWidgetDrag = (e) => !!(e.dataTransfer && Array.from(e.dataTransfer.types || []).includes('text/widget'));
    document.addEventListener('dragover', (e) => {
        if (!isWidgetDrag(e)) return;
        e.preventDefault();
        e.dataTransfer.dropEffect = 'copy';
        const d = computeDrop(e.clientX, e.clientY, e.target === ovHost ? contentAt(e.clientX, e.clientY) : e.target);
        drawDropLine(d && d.line);
    }, true);
    document.addEventListener('dragleave', (e) => { if (!e.relatedTarget) drawDropLine(null); }, true);
    document.addEventListener('drop', (e) => {
        if (!isWidgetDrag(e)) return;
        e.preventDefault();
        e.stopPropagation();
        drawDropLine(null);
        const d = computeDrop(e.clientX, e.clientY, e.target === ovHost ? contentAt(e.clientX, e.clientY) : e.target);
        if (d) bridge()?.dropWidget(e.dataTransfer.getData('text/widget'), d.parentId, d.index);
    }, true);

    // ── ۴. جابه‌جایی گره‌ها با کشیدن (کانواس قدیمی: SortableJS + .pb-drag-handle) ──────
    // دستگیره‌ها همان‌هاست: نوار بخش، گوشه‌ی کانتینر داخلی، مداد ویجت — و مثل المنتور خودِ
    // ویجت. کلیک ساده (کمتر از ۶px حرکت) همان کار قبلی را می‌کند (انتخاب/تنظیمات). محل رها
    // شدن از چیدمان واقعی صفحه حساب می‌شود؛ ترتیب «کنار هم» و «به داخل کانتینر دیگر» هر دو.

    /**
     * فرزندان مستقیم یک کانتینر (یا بخش‌های ریشه) به ترتیب DOM، بدون گره‌ی در حال کشیدن.
     * @param {string|null} parentId
     * @param {string|null} skipId
     * @returns {{area: Element, kids: Element[]}|null}
     */
    function childrenOf(parentId, skipId) {
        const b = bridge();
        if (!parentId) {
            const kids = [];
            sections.forEach((sec) => nodesOf(sec).forEach((n) => {
                if (n instanceof Element && n.hasAttribute('data-container-id') && n.getAttribute('data-container-id') !== skipId) kids.push(n);
            }));
            return { area: host, kids };
        }
        const parentEl = elementOf(parentId);
        if (!parentEl) return null;
        const area = parentEl.querySelector(':scope > .pb-ci') || parentEl;
        // فرزند مستقیم config ممکن است در HTML یک لفافه داشته باشد ⇒ با شناسه‌ی والد فیلتر می‌شود
        const kids = Array.from(area.querySelectorAll('[data-container-id]')).filter((el) => {
            const id = el.getAttribute('data-container-id');
            const i = id && b.info(id);
            return i && i.parent === parentId && id !== skipId && inSections(el);
        });
        return { area, kids };
    }

    /**
     * جای رها شدن بین فرزندان یک کانتینر (ردیف/ستون/گرید، راست‌به‌چپ یا چپ‌به‌راست).
     * @param {string|null} parentId
     * @param {number} x
     * @param {number} y
     * @param {string|null} skipId
     * @returns {{parentId: string|null, index: number, line: object}|null}
     */
    function slotIn(parentId, x, y, skipId) {
        const c = childrenOf(parentId, skipId);
        if (!c) return null;
        const { area, kids } = c;
        if (!kids.length) {
            const r = area.getBoundingClientRect();
            return { parentId, index: 0, line: { vertical: false, y: r.top + r.height / 2, left: r.left, right: r.right } };
        }
        const cs = parentId ? getComputedStyle(area) : null;
        const isRow = !!cs && ((cs.display.includes('flex') && cs.flexDirection.startsWith('row')) || cs.display.includes('grid'));
        if (!isRow) {
            for (let i = 0; i < kids.length; i++) {
                const r = kids[i].getBoundingClientRect();
                if (y < (r.top + r.bottom) / 2) return { parentId, index: i, line: { vertical: false, y: r.top, left: r.left, right: r.right } };
            }
            const r = kids[kids.length - 1].getBoundingClientRect();
            return { parentId, index: kids.length, line: { vertical: false, y: r.bottom, left: r.left, right: r.right } };
        }
        // ردیف/گرید: فقط آیتم‌های همان سطرِ زیر موس (گرید یا ردیف wrap‌شده چند سطر دارد)
        const rects = kids.map((k) => k.getBoundingClientRect());
        let row = rects.map((r, i) => i).filter((i) => y >= rects[i].top && y <= rects[i].bottom);
        if (!row.length) {
            let best = 0;
            rects.forEach((r, i) => { if (Math.abs((r.top + r.bottom) / 2 - y) < Math.abs((rects[best].top + rects[best].bottom) / 2 - y)) best = i; });
            row = rects.map((r, i) => i).filter((i) => rects[i].top < rects[best].bottom && rects[i].bottom > rects[best].top);
        }
        const rtl = getComputedStyle(area).direction === 'rtl';
        for (const i of row) {
            const r = rects[i];
            const mid = (r.left + r.right) / 2;
            if (rtl ? x > mid : x < mid) return { parentId, index: i, line: { vertical: true, x: rtl ? r.right : r.left, top: r.top, bottom: r.bottom } };
        }
        const i = row[row.length - 1];
        const r = rects[i];
        return { parentId, index: i + 1, line: { vertical: true, x: rtl ? r.left : r.right, top: r.top, bottom: r.bottom } };
    }

    /**
     * المان محتوای زیر یک نقطه، از زیر لایه‌ی ابزار (دکمه‌ی «+» کانتینر خالی و … روی
     * shadow DOM هستند و elementFromPoint خودِ میزبان لایه را برمی‌گرداند).
     * @param {number} x
     * @param {number} y
     * @returns {Element|null}
     */
    function contentAt(x, y) {
        return document.elementsFromPoint(x, y).find((el) => el !== ovHost && el !== document.documentElement) || null;
    }

    /**
     * آیا گره‌ی id خودِ ancestorId یا نوه‌ی آن است؟
     * @param {string} id
     * @param {string} ancestorId
     * @returns {boolean}
     */
    function within(id, ancestorId) {
        const b = bridge();
        for (let cur = id; cur; cur = (b.info(cur) || {}).parent) if (cur === ancestorId) return true;
        return false;
    }

    /**
     * محل رها کردن گره‌ی در حال کشیدن زیر موس.
     * @param {number} x
     * @param {number} y
     * @param {string} dragId
     * @returns {{parentId: string|null, index: number, line: object}|null}
     */
    function computeMove(x, y, dragId) {
        const b = bridge();
        if (!b) return null;
        const node = nodeFrom(contentAt(x, y));
        let d;
        if (!node) {
            const hr = host.getBoundingClientRect();
            if (x < hr.left || x > hr.right) return null;
            d = slotIn(null, x, y, dragId);
        } else {
            const id = node.getAttribute('data-container-id');
            if (within(id, dragId)) return null; // روی خودش/فرزندانش ⇒ بی‌اثر
            const info = b.info(id);
            if (info.type === 'widget') {
                d = slotIn(info.parent, x, y, dragId);
            } else {
                // نزدیک لبه‌ی کانتینر (در جهت چیدمان والدش) ⇒ کنار آن؛ وگرنه داخل آن
                const r = node.getBoundingClientRect();
                const pArea = info.parent ? (elementOf(info.parent)?.querySelector(':scope > .pb-ci')) : null;
                const pcs = pArea ? getComputedStyle(pArea) : null;
                const parentRow = !!pcs && ((pcs.display.includes('flex') && pcs.flexDirection.startsWith('row')) || pcs.display.includes('grid'));
                const size = parentRow ? r.width : r.height;
                const pos = parentRow ? x - r.left : y - r.top;
                const edge = Math.min(24, size * 0.25);
                const nearEdge = pos < edge || pos > size - edge;
                d = (nearEdge || info.loop) ? slotIn(info.parent, x, y, dragId) : slotIn(id, x, y, dragId);
            }
        }
        if (!d || !b.canMove(dragId, d.parentId)) return null;
        return d;
    }

    /** @param {string} id */
    function startDrag(id) {
        const b = bridge();
        const info = b && b.info(id);
        if (!info) return;
        drag.active = true;
        document.documentElement.classList.add('pb-canvas-dragging');
        try { document.documentElement.setPointerCapture(drag.pointerId); } catch (e) { /* موس از قبل رها شده */ }
        window.getSelection()?.removeAllRanges();
        ui.ghost.textContent = info.type === 'widget' ? (info.label || 'المان') : (info.depth === 0 ? 'بخش' : 'کانتینر');
        ui.ghost.style.display = 'block';
        const el = elementOf(id);
        if (el) { place(ui.src, el.getBoundingClientRect()); ui.src.style.display = 'block'; }
        markStructure();
    }

    /** پایان کشیدن (رها کردن یا لغو با Esc). @param {boolean} commit @param {number} x @param {number} y */
    function endDrag(commit, x, y) {
        const d = drag;
        drag = null;
        drawDropLine(null);
        ui.ghost.style.display = 'none';
        ui.src.style.display = 'none';
        document.documentElement.classList.remove('pb-canvas-dragging');
        if (!d || !d.active) return;
        try { document.documentElement.releasePointerCapture(d.pointerId); } catch (e) { /* قبلاً آزاد شده */ }
        suppressClick = true;
        setTimeout(() => { suppressClick = false; }, 60);
        markStructure();
        if (!commit) return;
        const m = computeMove(x, y, d.id);
        if (m) bridge()?.moveNode(d.id, m.parentId, m.index);
    }

    /**
     * شروع احتمالی کشیدن (تا ۶px حرکت هنوز کلیک است).
     * @param {string} id
     * @param {PointerEvent} e
     */
    function armDrag(id, e) {
        if (e.button !== 0 || chromeOff) return;
        drag = { id, x0: e.clientX, y0: e.clientY, active: false, pointerId: e.pointerId };
    }

    // دستگیره‌های لایه‌ی ویرایشگر (نوار بخش، گوشه، مداد) + دستگیره‌ی عرض
    shadow.addEventListener('pointerdown', (e) => {
        const rz = e.target.closest('.resize');
        if (rz) { startResize(rz, e); e.stopPropagation(); return; }
        const btn = e.target.closest('.chip .handle, .corner, .pencil');
        const id = btn ? ownerOf(btn) : null;
        if (id) armDrag(id, e);
    });

    // خودِ ویجت (مثل المنتور)؛ فیلدهای فرم و متن قابل‌ویرایش دست نمی‌خورند
    document.addEventListener('pointerdown', (e) => {
        const t = e.target instanceof Element ? e.target : null;
        if (!t || t === ovHost || t.closest('input, textarea, select, [contenteditable=""], [contenteditable="true"]')) return;
        const node = nodeFrom(t);
        const info = node && bridge()?.info(node.getAttribute('data-container-id'));
        if (info && info.type === 'widget') armDrag(node.getAttribute('data-container-id'), e);
    }, true);

    // کشیدن بومی تصویر/لینک داخل محتوا جای کشیدن ویرایشگر را می‌گرفت
    document.addEventListener('dragstart', (e) => {
        const t = e.target instanceof Element ? e.target : (e.target && e.target.parentElement);
        if (t && inSections(t)) e.preventDefault();
    }, true);

    window.addEventListener('pointermove', (e) => {
        if (resizing) { moveResize(e); return; }
        if (!drag) return;
        if (!drag.active) {
            if (Math.hypot(e.clientX - drag.x0, e.clientY - drag.y0) < 6) return;
            startDrag(drag.id);
            if (!drag || !drag.active) return;
        }
        e.preventDefault();
        ui.ghost.style.left = (e.clientX + 12) + 'px';
        ui.ghost.style.top = (e.clientY + 12) + 'px';
        const m = computeMove(e.clientX, e.clientY, drag.id);
        drawDropLine(m && m.line);
    }, true);

    window.addEventListener('pointerup', (e) => {
        if (resizing) { endResize(); return; }
        if (drag) endDrag(true, e.clientX, e.clientY);
    }, true);
    window.addEventListener('pointercancel', () => { if (resizing) endResize(); if (drag) endDrag(false, 0, 0); }, true);
    window.addEventListener('keydown', (e) => { if (e.key === 'Escape' && drag && drag.active) { e.stopPropagation(); endDrag(false, 0, 0); } }, true);

    // ── ۵. تغییر عرض ستون‌ها (کانواس قدیمی: interact.js ‹ initResize) ────────────────
    // همان محاسبه: از عرض لحظه‌ی شروع + کل جابه‌جایی موس، کمینه ۱۰٪ والد، درصد گردشده؛
    // در پایان layout.width هر دو کانتینر (پنجره‌ی والد). وسط کشیدن فقط style همین دو المان.

    /** @param {HTMLElement} h @param {PointerEvent} e */
    function startResize(h, e) {
        if (e.button !== 0) return;
        const a = elementOf(h.dataset.a);
        const bEl = elementOf(h.dataset.b);
        const parent = elementOf(h.dataset.parent);
        const area = parent && (parent.querySelector(':scope > .pb-ci') || parent);
        if (!a || !bEl || !area) return;
        const ra = a.getBoundingClientRect();
        const rb = bEl.getBoundingClientRect();
        // «چپ» و «راست» از دید موس، نه ترتیب DOM (صفحه راست‌به‌چپ است)
        const [left, right] = ra.left < rb.left ? [[h.dataset.a, a, a.offsetWidth], [h.dataset.b, bEl, bEl.offsetWidth]] : [[h.dataset.b, bEl, bEl.offsetWidth], [h.dataset.a, a, a.offsetWidth]];
        resizing = { h, x0: e.clientX, left, right, total: left[2] + right[2], parentW: area.offsetWidth, pending: null, pointerId: e.pointerId };
        h.classList.add('active');
        document.documentElement.classList.add('pb-canvas-resizing');
        try { document.documentElement.setPointerCapture(e.pointerId); } catch (err) { /* بی‌اهمیت */ }
    }

    /** @param {PointerEvent} e */
    function moveResize(e) {
        const r = resizing;
        const dx = e.clientX - r.x0;
        if (Math.abs(dx) < 4 && !r.pending) return;
        e.preventDefault();
        let lw = r.left[2] + dx;
        let rw = r.right[2] - dx;
        const min = r.parentW * 0.10;
        if (lw < min) { lw = min; rw = r.total - min; }
        if (rw < min) { rw = min; lw = r.total - min; }
        const lp = Math.round((lw / r.parentW) * 100);
        const rp = Math.round((rw / r.parentW) * 100);
        r.left[1].style.width = lp + '%';
        r.left[1].style.flexBasis = lp + '%';
        r.right[1].style.width = rp + '%';
        r.right[1].style.flexBasis = rp + '%';
        r.pending = { [r.left[0]]: lp, [r.right[0]]: rp };
        const box = r.h.getBoundingClientRect();
        const lr = r.left[1].getBoundingClientRect();
        r.h.style.left = (lr.right + ((r.right[1].getBoundingClientRect().left - lr.right) / 2) - box.width / 2) + 'px';
    }

    function endResize() {
        const r = resizing;
        resizing = null;
        r.h.classList.remove('active');
        document.documentElement.classList.remove('pb-canvas-resizing');
        try { document.documentElement.releasePointerCapture(r.pointerId); } catch (e) { /* بی‌اهمیت */ }
        suppressClick = true;
        setTimeout(() => { suppressClick = false; }, 60);
        if (r.pending) bridge()?.resize(r.pending);
        markStructure();
    }

    // ── API برای ویرایشگر ─────────────────────────────────────────────────
    window.pbCanvasAgent = {
        /**
         * اعمال نتیجه‌ی canvasRender.
         * @param {{responsiveCss: string, customCss: string, sections: Object<string,string>}} res
         * @param {string[]} order
         */
        apply(res, order) {
            document.getElementById('pb-canvas-responsive-css').textContent = res.responsiveCss || '';
            document.getElementById('pb-canvas-custom-css').textContent = res.customCss || '';
            Object.keys(res.sections || {}).forEach((id) => putSection(id, res.sections[id]));
            applyOrder(order);
            markEmpties();
            markStructure();
        },
        /** @param {string[]} order */
        order(order) { applyOrder(order); markEmpties(); markStructure(); },
        /** @param {string|null} id */
        select(id) {
            selectedId = id;
            const el = elementOf(id);
            if (el) {
                const r = el.getBoundingClientRect();
                if (r.bottom < 0 || r.top > window.innerHeight) el.scrollIntoView({ block: 'center', behavior: 'smooth' });
            }
        },
        /** ابزار ویرایشگر خاموش/روشن (تست برابری: فقط محتوا مقایسه شود). */
        chrome(on) {
            chromeOff = !on;
            document.documentElement.classList.toggle('pb-canvas-chrome-off', chromeOff);
            markEmpties();
            markStructure();
        },
        /** @returns {number} تعداد بخش‌های رندرشده */
        count() { return sections.size; },
        /**
         * کادر ناحیه‌ی فرزندان یک کانتینر در مختصات iframe (برای انتخاب‌گر ساختار).
         * @param {string} id
         * @returns {{left: number, top: number, width: number, height: number}|null}
         */
        rectOf(id) {
            const el = elementOf(id);
            if (!el) return null;
            const r = (el.querySelector(':scope > .pb-ci') || el).getBoundingClientRect();
            return { left: r.left, top: r.top, width: r.width, height: r.height };
        },
        /** جای انتخاب‌گر ساختار عوض شد (باز/بسته) ⇒ علامت‌ها و لایه دوباره. */
        refresh() { markEmpties(); markStructure(); },
        /**
         * ارتفاع انتخاب‌گر ساختار شناور (پنجره‌ی والد) ⇒ همان‌قدر جا در کانتینر خالی.
         * @param {number} px
         */
        pickerHeight(px) {
            document.documentElement.style.setProperty('--pb-canvas-picker-h', px + 'px');
            markStructure();
        },
    };

    requestAnimationFrame(frame);
    bridge()?.ready();
})();
