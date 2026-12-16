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
        // ویجت‌های تودرتو (تب/آکاردئون/کاروسل — public/js/artmentor/nested.js): تب فعال، آیتم‌های باز و اسلاید
        // فعلی با هر رندر دوباره‌ی بخش به حالت اول برنگردند (کاربر روی تب ۲ ویرایش می‌کند)
        let nestedState = null;
        let popupState = null;
        let mediaState = null; // «کاروسل رسانه»: اسلاید فعلی (public/js/artmentor/media-carousel.js)
        let megaState = null;  // «منو»: مورد باز، فهرست کرکره‌ای باز، مورد سنجاق‌شده (public/js/artmentor/mega-menu.js)
        if (!sec) {
            sec = { start: document.createComment('pb-s:' + id), end: document.createComment('/pb-s:' + id) };
            host.insertBefore(sec.start, tail);
            host.insertBefore(sec.end, tail);
            sections.set(id, sec);
        } else {
            const old = nodesOf(sec);
            // پاپ‌آپ باز همین بخش: اول بی‌انیمیشن به جایش برگردد (وگرنه کادر قدیمی در <body> می‌ماند) تا بعد از رندر
            // دوباره باز شود؛ تب/آکاردئون داخلش هم بعد از برگشتن حالتشان خوانده می‌شود
            if (window.pbPopup) popupState = window.pbPopup.state(old);
            if (window.pbMediaCarousel) mediaState = window.pbMediaCarousel.state(old.filter((n) => n instanceof Element));
            if (window.pbMegaMenu) old.forEach((n) => { if (n instanceof Element) megaState = Object.assign(megaState || {}, window.pbMegaMenu.state(n)); });
            old.forEach((n) => {
                if (n instanceof Element && window.pbNested) nestedState = Object.assign(nestedState || {}, window.pbNested.state(n));
                n.remove();
            });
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
            if (nestedState && el.tagName !== 'SCRIPT' && el.tagName !== 'STYLE' && window.pbNested) {
                try { window.pbNested.restore(el, nestedState); } catch (e) { console.error('[pb-canvas] nested state', e); }
            }
            if (popupState && el.tagName !== 'SCRIPT' && el.tagName !== 'STYLE' && window.pbPopup) {
                try { window.pbPopup.restore(el, popupState); } catch (e) { console.error('[pb-canvas] popup state', e); }
            }
            if (mediaState && el.tagName !== 'SCRIPT' && el.tagName !== 'STYLE' && window.pbMediaCarousel) {
                try { window.pbMediaCarousel.restore(el, mediaState); } catch (e) { console.error('[pb-canvas] media carousel state', e); }
            }
            if (megaState && el.tagName !== 'SCRIPT' && el.tagName !== 'STYLE' && window.pbMegaMenu) {
                try { window.pbMegaMenu.restore(el, megaState); } catch (e) { console.error('[pb-canvas] mega menu state', e); }
            }
        });
    }

    /**
     * «الگوی آیتم حلقه» (Support\LoopItemCanvas): ناحیه‌ی بخش‌ها خانه‌ی اول شبکه‌ی میزبان است و خانه‌های بعدی
     * همان الگو با رکوردهای بعدی‌اند (data-pb-loop-ghost). با هر رندر از همان پیش‌نویس تازه می‌شوند؛ بیرون از
     * ناحیه‌ی بخش‌ها هستند ⇒ هاور/انتخاب نمی‌گیرند (inSections).
     * @param {string} html
     */
    function putLoopGhosts(html) {
        let n = host.nextElementSibling;
        while (n && n.hasAttribute('data-pb-loop-ghost')) { const next = n.nextElementSibling; n.remove(); n = next; }
        const tpl = document.createElement('template');
        tpl.innerHTML = html;
        const cells = Array.from(tpl.content.children);
        host.after(tpl.content);
        cells.forEach((el) => {
            activateScripts(el);
            if (typeof window.pbInitScope === 'function') {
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
        if (window.pbPopup) window.pbPopup.state(nodesOf(sec)); // پاپ‌آپ باز این بخش در <body> نماند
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
        placeZones();
    }

    // ── ۱ب. فاصله‌گذار ناحیه‌های «افزودن کانتینر» ─────────────────────────────
    // خودِ ناحیه (دکمه‌ی «+» ← نوع چیدمان ← ۱۸ ساختار، همان کانواس قدیمی) در پنجره‌ی والد
    // شناور است (index.blade.php ‹ #pb-canvas-addzone / #pb-canvas-before)؛ اینجا فقط یک
    // فاصله‌گذار هم‌ارتفاعش در جریان صفحه می‌گذاریم تا همان‌قدر جا باز شود — مثل انتخاب‌گر
    // ساختار. 'end' = پایین آخرین بخش (یا برگه‌ی خالی)، 'before' = بالای یک بخش. با
    // chrome(false) (تست برابری) هیچ‌کدام در صفحه نیستند.
    /** @type {Object<string, {el: HTMLElement, h: number, id: string|null}>} */
    const zones = {};

    /**
     * فاصله‌گذار یک ناحیه (یک بار ساخته می‌شود).
     * @param {string} name
     * @returns {{el: HTMLElement, h: number, id: string|null}}
     */
    function zoneOf(name) {
        if (!zones[name]) {
            const el = document.createElement('pb-canvas-zone');
            el.setAttribute('data-pb-canvas-zone', name);
            el.style.cssText = 'display:block;width:100%;height:0;margin:0;padding:0;border:0;';
            zones[name] = { el, h: 0, id: null };
        }
        return zones[name];
    }

    /** گذاشتن/برداشتن فاصله‌گذارها؛ فقط وقتی جایشان واقعاً عوض شده DOM را دست می‌زند. */
    function placeZones() {
        Object.keys(zones).forEach((name) => {
            const z = zones[name];
            const sec = name === 'before' && z.id ? sections.get(z.id) : null;
            // الگوی آیتم حلقه: ناحیه‌ی بخش‌ها خانه‌ی اول شبکه است ⇒ فاصله‌گذار «انتها» ارتفاع آن ردیف شبکه را
            // عوض می‌کرد (همه‌ی کارت‌های آن ردیف بلند می‌شدند). فقط برای الگوی خالی می‌ماند (تنها راه شروع).
            const loopFull = name === 'end' && editor.PB_CANVAS_LOOP_ITEM && sections.size > 0;
            if (chromeOff || !z.h || loopFull || (name === 'before' && !sec)) { z.el.remove(); return; }
            if (name === 'end') {
                if (z.el.parentNode !== host || z.el.previousSibling !== tail) host.insertBefore(z.el, tail.nextSibling);
            } else if (z.el.parentNode !== host || z.el.nextSibling !== sec.start) {
                host.insertBefore(z.el, sec.start);
            }
            z.el.style.height = z.h + 'px';
        });
    }

    /**
     * آیا المان داخل یکی از بخش‌های این برگه است (نه سربرگ/پاورقی قالب)؟
     * @param {Element} el
     * @returns {boolean}
     */
    function inSections(el) {
        let top = el;
        while (top) {
            // کادر باز پاپ‌آپ به <body> رفته (public/js/artmentor/popup.js) ⇒ از جای اصلی‌اش (wrapper ویجت) ادامه
            const home = portaledHome(top);
            if (home) { top = home; continue; }
            if (top.parentNode === host) break;
            top = top.parentNode;
        }
        return !!top && sectionRoots.has(top);
    }

    // ── پاپ‌آپ (۲۰۲۶-۱۲-۰۹) ─────────────────────────────────────────────────
    // کادر باز پاپ‌آپ روی سایت و این‌جا به انتهای <body> می‌رود (تا transform/z-index اجداد آن را نبُرد)؛ جای اصلی‌اش
    // یک کامنت داخل wrapper ویجت است. ابزار ویرایشگر آن را جزو همان بخش می‌داند. در ویرایشگر پاپ‌آپ وقتی باز است
    // که خودش یا چیزی داخلش انتخاب شده باشد (یا روی تریگرش کلیک شود، مثل سایت)؛ زیر روکش صفحه‌اش خط/دکمه‌ای نیست.

    /**
     * wrapper ویجتِ کادر پاپ‌آپی که به <body> رفته؛ برای هر المان دیگر null.
     * @param {Node} n
     * @returns {Element|null}
     */
    function portaledHome(n) {
        if (!window.pbPopup || !n || n.nodeType !== 1 || n.parentNode !== document.body || !n.hasAttribute('data-pb-popup')) return null;
        const home = window.pbPopup.homeOf(n);
        return home && home !== n.parentNode && home.nodeType === 1 ? home : null;
    }

    /**
     * کادرهای باز پاپ‌آپ همین بخش‌ها (به ترتیب باز شدن؛ آخری = رو).
     * @returns {Element[]}
     */
    function openPopups() {
        return Array.from(document.querySelectorAll('body > [data-pb-popup].is-open')).filter((p) => inSections(p));
    }

    /**
     * آیا el داخل کادر پاپ‌آپ root است (خودِ wrapper ویجت پاپ‌آپ هم حساب می‌شود)؟
     * @param {Element|null} el
     * @param {Element} root
     * @returns {boolean}
     */
    function insidePopup(el, root) {
        const home = window.pbPopup ? window.pbPopup.homeOf(root) : null;
        for (let n = el; n;) {
            if (n === root || n === home) return true;
            n = portaledHome(n) || n.parentNode;
        }
        return false;
    }

    /**
     * زیر روکش صفحه‌ی پاپ‌آپ باز است (outline/دکمه‌ای رویش کشیده نمی‌شود).
     * @param {Element} el
     * @param {Element|null} top  کادر روی همه (openPopups آخری)
     * @returns {boolean}
     */
    function covered(el, top) {
        return !!top && !insidePopup(el, top);
    }

    /** @returns {Element|null} کادر باز روی همه (ابزار خاموش ⇒ null) */
    function topPopup() {
        if (chromeOff) return null;
        const list = openPopups();
        return list.length ? list[list.length - 1] : null;
    }

    /**
     * ریشه‌های DOM بخش‌ها + کادرهای باز پاپ‌آپ آن‌ها (که بیرون از ناحیه‌ی بخش‌ها، در <body> هستند).
     * @returns {Element[]}
     */
    function treeRoots() {
        const out = [];
        sections.forEach((sec) => nodesOf(sec).forEach((n) => { if (n instanceof Element) out.push(n); }));
        return out.concat(openPopups());
    }

    /**
     * انتخاب عوض شد ⇒ پاپ‌آپ‌هایی که انتخاب داخلشان نیست بسته و پاپ‌آپ انتخاب باز شود.
     * @param {Element|null} el
     */
    function syncPopups(el) {
        if (!window.pbPopup) return;
        openPopups().forEach((root) => { if (!insidePopup(el, root)) window.pbPopup.close(root); });
        if (el && !heldClosed.has(el.getAttribute('data-container-id')) && window.pbPopup.reveal(el)) scheduleMarks();
    }

    /**
     * «Editing Mode» خاموشِ پنل کناری (pagebuilder.js ‹ setOffCanvasEditing): این ویجت‌ها با رندر دوباره/انتخاب دوباره‌ی
     * همان گره خودکار باز نشوند تا کاربر صفحه‌ی زیرش را ببیند. با انتخاب گره‌ی دیگر یا کلیک روی جای‌نگه‌دارش پاک می‌شود.
     * @type {Set<string>}
     */
    const heldClosed = new Set();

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
            const found = el.closest('[data-container-id]');
            if (!found) {
                // کادر باز پاپ‌آپ (در <body>): فاصله‌ی داخلی/دکمه‌ی بستنِ کادر = خودِ ویجت پاپ‌آپ؛ روکش صفحه = هیچ
                const root = el.closest('[data-pb-popup]');
                const home = root && el.closest('.pb-popup__dialog') ? portaledHome(root) : null;
                if (!home) return null;
                el = home;
                continue;
            }
            el = found;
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
        // سند کامل، نه فقط host: کادر باز پاپ‌آپ در <body> است
        const list = document.querySelectorAll('[data-container-id="' + CSS.escape(id) + '"]');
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
  /* ویجت: خط‌چین آبی برند (#1967d2)، نه خاکستری — درخواست کاربر ۲۰۲۶-۱۲-۰۹: «خطوط رنگی تا بدانیم روی کدام بخش هستیم» */
  .box.widget { outline: 1px dashed #1967d2; outline-offset: -1px; }
  /* نوار بخش (درخواست کاربر ۲۰۲۶-۱۲-۰۹): پایین صاف و چسبیده به خط بخش، بالا فقط ۳px گرد (نه ذوزنقه‌ی المنتور)؛
     وقتی بالای خط جا نیست (.below) زیر همان خط می‌آید و گردی به پایین می‌رود. رنگ = خط بخش #3b82f6 (انتخاب کاربر
     روی کارت «طرح ب»): هر دستگیره هم‌رنگ خط خودش — مربع گوشه قرمز، مداد ویجت آبی #1967d2. */
  .chip { position: absolute; display: none; height: 24px; align-items: stretch; border-radius: 3px 3px 0 0; overflow: hidden;
          background: #3b82f6; direction: ltr; pointer-events: auto; transform: translateX(-50%); white-space: nowrap;
          font: 500 11px/24px Vazirmatn, Tahoma, sans-serif; }
  .chip.below { border-radius: 0 0 3px 3px; }
  .chip button, .chip .handle { width: 26px; height: 24px; border: 0; padding: 0; margin: 0; cursor: pointer; color: #fff;
          background: rgba(255,255,255,0.1); display: flex; align-items: center; justify-content: center; }
  .chip .handle { background: transparent; cursor: move; }
  /* آیکون‌های Tabler (MIT) ۱۶px — «+» متنی ۱۲px خیلی ریز بود */
  .chip svg { width: 16px; height: 16px; display: block; fill: none; stroke: currentColor; stroke-width: 2;
          stroke-linecap: round; stroke-linejoin: round; pointer-events: none; }
  .chip button:hover { background: rgba(255,255,255,0.25); }
  .chip button.danger:hover { background: #dc2626; }
  .chip .sep { width: 1px; background: rgba(255,255,255,0.3); margin: 3px 0; }
  .corner { position: absolute; display: none; width: 18px; height: 18px; background: #e0004f; border: 0; padding: 0;
          color: #fff; cursor: pointer; pointer-events: auto; align-items: center; justify-content: center; }
  .corner:hover { background: #b8003f; }
  .pencil { position: absolute; display: none; width: 18px; height: 18px; background: #1967d2; border: 0; padding: 0;
          color: #fff; cursor: pointer; pointer-events: auto; align-items: center; justify-content: center; }
  .pencil:hover { background: #1557b0; }
  /* آیکون‌ها: ویجت = Tabler «edit» (MIT، خطی)؛ کانتینر = جعبه با محتوا روی شبکه‌ی ۱۲px (تار نشود)؛ نه مداد توپر المنتور */
  .corner svg, .pencil svg { width: 12px; height: 12px; display: block; fill: none; stroke: currentColor; stroke-width: 2;
          stroke-linecap: round; stroke-linejoin: round; }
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
<div class="layer" id="trail"></div>
<div class="box" id="hover"></div>
<div class="box" id="sel"></div>
<div class="chip" id="chip">
  <button type="button" data-act="add-before" title="افزودن کانتینر قبل" aria-label="افزودن کانتینر قبل"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg></button><span class="sep"></span>
  <span class="handle" data-act="settings" title="ویرایش / جابه‌جایی (راست‌کلیک: منو)"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 9l3 3l-3 3M15 12h6M6 9l-3 3l3 3M3 12h6M9 18l3 3l3 -3M12 15v6M15 6l-3 -3l-3 3M12 3v6"/></svg></span><span class="sep"></span>
  <button type="button" class="danger" data-act="delete" title="حذف" aria-label="حذف"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 6l-12 12M6 6l12 12"/></svg></button>
</div>
<button type="button" class="corner" id="corner" data-act="settings" title="ویرایش کانتینر (راست‌کلیک: منو)" aria-label="ویرایش کانتینر"><svg viewBox="0 0 12 12" aria-hidden="true"><rect x="1.5" y="1.5" width="9" height="9" rx="1.5" stroke-width="1"/><rect x="4" y="4" width="4" height="4" fill="currentColor" stroke="none"/></svg></button>
<button type="button" class="pencil" id="pencil" data-act="select" title="ویرایش (راست‌کلیک: منو)" aria-label="ویرایش"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 7h-1a2 2 0 0 0 -2 2v9a2 2 0 0 0 2 2h9a2 2 0 0 0 2 -2v-1"/><path d="M20.385 6.585a2.1 2.1 0 0 0 -2.97 -2.97l-8.415 8.385v3h3l8.385 -8.415z"/><path d="M16 5l3 3"/></svg></button>
`;
    const $ = (id) => shadow.getElementById(id);
    /** «+» با دو خط نازک (متن «+» در فونت‌های مختلف ضخامت/جای متفاوت دارد) */
    const PLUS_ICON = '<svg viewBox="0 0 12 12" aria-hidden="true"><path d="M6 1v10M1 6h10" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" fill="none"/></svg>';
    const ui = { hover: $('hover'), sel: $('sel'), chip: $('chip'), corner: $('corner'), pencil: $('pencil'), trail: $('trail'), structure: $('structure'), empties: $('empties'), drop: $('drop'), resizers: $('resizers'), ghost: $('ghost'), src: $('src') };

    let hoverId = null;
    let selectedId = null;
    let chromeOff = false;
    /** @type {{id: string, x0: number, y0: number, active: boolean, pointerId: number}|null} کشیدن گره */
    let drag = null;
    /** @type {object|null} کشیدن دستگیره‌ی عرض */
    let resizing = null;
    /** کلیکِ بعد از پایان یک کشیدن نباید «انتخاب/تنظیمات» حساب شود */
    let suppressClick = false;
    /** آخرین انتخابِ ناشی از کلیک داخل همین صفحه (select() ویرایشگر بعداً و ناهمگام می‌رسد) */
    let clickSel = { id: undefined, t: 0 };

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
     * دیده نمی‌شود چون داخل پنل یک ویجت تودرتوی بسته است (آیتم بسته‌ی آکاردئون/تب پنهان).
     * @param {Element} el
     * @returns {boolean}
     */
    function concealed(el) {
        if (typeof el.checkVisibility === 'function') return !el.checkVisibility();
        const d = el.closest('details:not([open])');
        return !!(d && !el.closest('summary'));
    }

    /** جعبه‌ی دور پنل ویجت‌های تودرتو (tabs/accordion/nested-carousel/popup.blade.php) */
    const PANE_WRAP = '.pb-ntabs__panel, .pb-nacc__panel, .pb-ncar__slide, .pb-popup__body';

    /**
     * کادر دیدنی یک المان: بخشی از اسلاید کاروسل که بیرون از نمایشگر کاروسل است (overflow) بریده می‌شود
     * تا خط‌چین/انتخاب روی محتوای کناری صفحه کشیده نشود. بیرون کامل ⇒ عرض صفر.
     * @param {Element} el
     * @returns {{left: number, top: number, right: number, bottom: number, width: number, height: number}}
     */
    function rectOf(el) {
        // گره‌ی داخل آیتم بسته‌ی آکاردئون (<details> بسته): کروم آن را با content-visibility:hidden پنهان می‌کند و
        // getBoundingClientRect هنوز جای «فرضی»اش را (روی عنوان آیتم بعدی) می‌دهد ⇒ مثل display:none بی‌کادر.
        if (concealed(el)) return { left: 0, top: 0, right: 0, bottom: 0, width: 0, height: 0 };
        // پنلِ ویجت تودرتو: قاب دیدنی همان جعبه‌ی پنل/اسلاید است (با فاصله‌ی داخلی‌اش)، نه کانتینر بی‌فاصله‌ی
        // داخلش — وگرنه outline هاور/انتخاب درست روی لبه‌ی متن و دکمه‌های داخل تب می‌نشست
        const wrap = el.parentElement;
        let r = el.getBoundingClientRect();
        // ویجت پاپ‌آپ با کادر باز: قاب = خودِ کادر (wrapper سر جایش جای خالی ویرایشگر است)
        if (el.classList.contains('pb-widget-popup') && window.pbPopup && window.pbPopup.isOpen(el)) {
            const d = document.querySelector('body > [data-pb-popup].is-open[data-wid="' + CSS.escape(el.getAttribute('data-container-id') || '') + '"] > .pb-popup__dialog');
            if (d) r = d.getBoundingClientRect();
        }
        if (wrap && wrap.childElementCount === 1 && wrap.matches(PANE_WRAP)) {
            const w = wrap.getBoundingClientRect();
            if (w.width && w.height) r = w;
        }
        let left = r.left, top = r.top, right = r.right, bottom = r.bottom;
        for (let t = el.parentElement && el.parentElement.closest('.pb-ncar__track'); t; t = t.parentElement && t.parentElement.closest('.pb-ncar__track')) {
            const c = t.getBoundingClientRect();
            left = Math.max(left, c.left); right = Math.min(right, c.right);
            top = Math.max(top, c.top); bottom = Math.min(bottom, c.bottom);
        }
        const width = Math.max(0, right - left);
        const height = Math.max(0, bottom - top);
        return { left, top, right: left + width, bottom: top + height, width, height };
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

    /** ارتفاع نوار بخش (.chip) */
    const CHIP_H = 24;

    /** گره‌ی صاحب هر دکمه (نوار بخش / گوشه‌ی کانتینر / مداد ویجت) در این فریم */
    const owner = { chip: null, corner: null, pencil: null };

    /**
     * @param {HTMLElement} el
     * @param {boolean} on
     */
    function show(el, on) {
        el.style.display = on ? (el.classList.contains('chip') || el.classList.contains('pencil') || el.classList.contains('corner') ? 'flex' : 'block') : 'none';
    }

    /**
     * رسم outline هاور/انتخاب و دکمه‌های کوچک — هر فریم (ارزان: چند getBoundingClientRect)،
     * تا با اسلایدر/انیمیشن/اسکرول همیشه روی المان بماند.
     */
    function drawFocus() {
        const top = topPopup();
        const outline = (box, id) => {
            const el = id && !chromeOff ? elementOf(id) : null;
            if (!el || covered(el, top)) { show(box, false); return; }
            const r = rectOf(el);
            if (!r.width) { show(box, false); return; }
            box.className = 'box ' + (kindOf(id) || 'widget');
            place(box, r);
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
                const vis = id ? elementOf(id) : null;
                const k = vis && !covered(vis, top) && rectOf(vis).width ? kindOf(id) : null;
                if (k) owner[k === 'sec' ? 'chip' : (k === 'inner' ? 'corner' : 'pencil')] = id;
            }
        }
        show(ui.chip, !!owner.chip);
        show(ui.corner, !!owner.corner);
        show(ui.pencil, !!owner.pencil);
        if (owner.chip) {
            const r = rectOf(elementOf(owner.chip));
            // بالای خط جا نیست (بخش اول زیر لبه‌ی iframe یا اسکرول‌شده) ⇒ زیر همان خط (خط ۲px داخل کادر است)
            const below = r.top < CHIP_H;
            ui.chip.classList.toggle('below', below);
            ui.chip.style.left = (r.left + r.width / 2) + 'px';
            ui.chip.style.top = (below ? Math.max(0, r.top + 2) : r.top - CHIP_H) + 'px';
        }
        if (owner.corner) {
            const r = rectOf(elementOf(owner.corner));
            ui.corner.style.left = (r.right - 18) + 'px';
            ui.corner.style.top = r.top + 'px';
        }
        if (owner.pencil) {
            const r = rectOf(elementOf(owner.pencil));
            ui.pencil.style.left = r.left + 'px';
            ui.pencil.style.top = r.top + 'px';
        }
        drawTrail(busy, top);
    }

    /**
     * «کجا هستم؟»: کانتینرهای دربرگیرنده‌ی گره‌ی زیر موس (والد، والدِ والد … تا بخش) فقط با خط رنگی خودشان
     * (بخش = آبی توپر، کانتینر داخلی/پنل = قرمز خط‌چین) — بدون دکمه، تا دکمه‌ها روی هم نیفتند. ویجت‌های
     * میانی (خودِ زبانه‌ها/آکاردئون/کاروسل) خط نمی‌گیرند؛ پنلشان قاب خودش را دارد. درخواست کاربر ۲۰۲۶-۱۲-۰۹.
     * @param {boolean} busy  وسط کشیدن/تغییر عرض ⇒ هیچ
     * @param {Element|null} top  کادر باز پاپ‌آپ (گره‌های زیر روکشش خط نمی‌گیرند)
     */
    function drawTrail(busy, top) {
        const ids = [];
        const b = bridge();
        if (b && hoverId && !chromeOff && !busy) {
            let info = b.info(hoverId);
            for (let p = info && info.parent; p; p = info && info.parent) {
                info = b.info(p);
                if (!info) break;
                if (info.type !== 'widget' && p !== selectedId) ids.push(p);
            }
        }
        const boxes = ui.trail.children;
        while (boxes.length < ids.length) ui.trail.appendChild(document.createElement('div'));
        for (let i = 0; i < boxes.length; i++) {
            const el = i < ids.length ? elementOf(ids[i]) : null;
            const r = el && !covered(el, top) ? rectOf(el) : null;
            if (!r || !r.width) { boxes[i].style.display = 'none'; continue; }
            boxes[i].className = 'box ' + kindOf(ids[i]);
            place(boxes[i], r);
            boxes[i].style.display = 'block';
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
        if (chromeOff) return;
        const b = bridge();
        if (!b) return;
        const top = topPopup();
        treeRoots().forEach((root) => {
            const all = [root, ...root.querySelectorAll('[data-container-id]')];
            all.forEach((el) => {
                const id = el.getAttribute('data-container-id');
                if (!id) return;
                const info = b.info(id);
                if (!info) return;
                if (covered(el, top)) return;
                const r = rectOf(el);
                if (r.bottom < 0 || r.top > window.innerHeight || r.width === 0) return;
                if (info.type === 'widget') {
                    // ویجت پاپ‌آپ باز: قابش خودِ کادر است (rectOf) ⇒ جای خالی‌اش روی محتوای کادر کشیده نشود
                if (el.hasAttribute('data-pb-canvas-empty') && !(el.classList.contains('pb-widget-popup') && window.pbPopup && window.pbPopup.isOpen(el))) {
                        const ph = document.createElement('div');
                        ph.className = 'placeholder';
                        ph.textContent = info.label || '';
                        place(ph, r);
                        ui.empties.appendChild(ph);
                    }
                    return;
                }
                // پنلِ تب/آیتم/اسلاید خط‌چین ثابت ندارد: قاب خودِ ویجت (حاشیه‌ی پنل/اسلاید) همان راهنماست و
                // خط‌چینِ چسبیده به محتوا روی لبه‌ی ویجت‌های داخلش می‌افتاد (گزارش کاربر ۲۰۲۶-۱۲-۰۸)
                if (info.depth > 0 && !info.pane) {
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
                    const cr = rectOf(ci);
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
    }

    /**
     * شبکه/چرخ و فلک حلقه: نشان گوشه‌ی بالا — بدون الگو «الگو: انتخاب نشده» با لینک «انتخاب» (پنل همان شبکه)، با الگو
     * «الگو: …» با لینک «ویرایش» (container-node.blade.php ‹ .pb-loop-template-badge).
     * @param {Element} el
     * @param {string} id
     * @param {object} info
     * @param {DOMRect} r
     */
    function drawLoop(el, id, info, r) {
        const badge = document.createElement('div');
        badge.className = 'loop-badge';
        const name = document.createElement('span');
        const edit = document.createElement('a');
        if (!info.loop.templatePageId) {
            // 🐛 ۲۰۲۶-۱۲-۰۹ — راهنمای وسط‌چینِ قبلی روی پیام خودِ سایت («هنوز الگویی برای این شبکه حلقه انتخاب نشده
            // است»، که رندرر داخل همین شبکه می‌گذارد) می‌افتاد و دو متن روی هم خوانا نبود ⇒ همان نشان گوشه‌ی بالا
            badge.title = 'از پنل تنظیمات سمت راست، «یک الگو ایجاد کنید» یا از الگوهای موجود یکی را انتخاب کنید';
            name.textContent = 'الگو: انتخاب نشده';
            edit.textContent = 'انتخاب';
            edit.addEventListener('click', (ev) => { ev.stopPropagation(); ev.preventDefault(); bridge()?.select(id); });
        } else {
            badge.title = 'این الگو روی سایت منتشرشده به‌ازای هر رکورد واقعی تکرار می‌شود';
            name.textContent = 'الگو: ' + (info.loop.templateName || 'بدون نام');
            edit.textContent = 'ویرایش';
            edit.addEventListener('click', (ev) => { ev.stopPropagation(); ev.preventDefault(); bridge()?.editLoopTemplate(info.loop.templatePageId); });
        }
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
        document.querySelectorAll('[data-pb-canvas-empty]').forEach((el) => el.removeAttribute('data-pb-canvas-empty'));
        if (!b || chromeOff) return;
        const marks = [];
        treeRoots().forEach((root) => {
            [root, ...root.querySelectorAll('[data-container-id]')].forEach((el) => {
                const info = b.info(el.getAttribute('data-container-id'));
                if (!info) return;
                // ویجتِ داخل تب/آیتم بسته (جدِ display:none) «خالی» نیست؛ فقط فعلاً دیده نمی‌شود
                if (info.type !== 'widget' ? info.empty : (el.offsetHeight === 0 && el.getClientRects().length > 0 && !concealed(el))) marks.push(el);
            });
        });
        marks.forEach((el) => el.setAttribute('data-pb-canvas-empty', ''));
        // جای انتخاب‌گر ساختار (پنجره‌ی والد روی همین کادر می‌کشدش)
        host.querySelectorAll('[data-pb-canvas-picker]').forEach((el) => el.removeAttribute('data-pb-canvas-picker'));
        const pick = b.pickerId ? b.pickerId() : null;
        const pel = pick ? elementOf(pick) : null;
        if (pel) pel.setAttribute('data-pb-canvas-picker', '');
    }

    let structureDirty = true;
    /** جابه‌جایی فعلی لایه نسبت به inset:0 (پیکسل) */
    const hostShift = { x: 0, y: 0 };
    /**
     * مبدأ لایه = مبدأ مختصات getBoundingClientRect. iframe راست‌به‌چپ که خودش اسکرول دارد اسکرول‌بارش را
     * سمت چپ می‌گذارد و «fixed; inset:0» از بعد از آن (x=۱۵) شروع می‌شود ⇒ همه‌ی خطوط راهنما ۱۵px به راست
     * می‌افتادند و پنل زبانه از خط‌چین کانتینرش بیرون‌زده دیده می‌شد (گزارش تست ویندوز کاربر ۲۰۲۶-۱۲-۰۹).
     */
    function alignHost() {
        const o = ovHost.getBoundingClientRect();
        if (!o.left && !o.top) return;
        hostShift.x -= o.left;
        hostShift.y -= o.top;
        ovHost.style.left = hostShift.x + 'px';
        ovHost.style.top = hostShift.y + 'px';
        structureDirty = true;
    }

    /** حلقه‌ی رسم: outline کانونی هر فریم، ساختار فقط وقتی چیزی جابه‌جا شده. */
    function frame() {
        alignHost();
        drawFocus();
        if (structureDirty) { structureDirty = false; drawStructure(); }
        requestAnimationFrame(frame);
    }
    const markStructure = () => { structureDirty = true; };
    // تصویر/فونتی که دیرتر می‌رسد اندازه‌ی گره را عوض می‌کند ⇒ «بی‌اندازه»ها دوباره سنجیده شوند
    let marksTimer = null;
    const scheduleMarks = () => { clearTimeout(marksTimer); marksTimer = setTimeout(() => { markEmpties(); markStructure(); }, 120); };
    document.addEventListener('load', (e) => { if (e.target && e.target.tagName === 'IMG') scheduleMarks(); }, true);
    // تب/آیتمِ تازه‌نمایان (nested.js): ویجت‌ها و کانتینرهای خالی داخلش حالا اندازه دارند
    document.addEventListener('pb:nested-shown', scheduleMarks);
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

    // راست‌کلیک روی مداد ویجت / مربع گوشه‌ی کانتینر / نوار بخش ⇒ همان منوی راست‌کلیکِ خودِ گره (با «حذف»).
    // رویدادِ داخل shadow برای سند به ovHost retarget می‌شود و nodeFrom چیزی پیدا نمی‌کرد ⇒ منوی مرورگر می‌آمد.
    shadow.addEventListener('contextmenu', (e) => {
        e.preventDefault();
        const btn = e.target instanceof Element ? e.target.closest('[data-act]') : null;
        const id = btn ? ownerOf(btn) : null;
        if (!id) return;
        e.stopPropagation();
        bridge()?.contextMenu(id, e.clientX, e.clientY);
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
        // جای خالی ویجت پاپ‌آپ: انتخاب تکراری (همان گره) select() را دوباره صدا نمی‌زند ⇒ این‌جا باز شود
        if (node && !chromeOff && node.classList.contains('pb-widget-popup') && window.pbPopup) {
            heldClosed.delete(node.getAttribute('data-container-id'));
            if (window.pbPopup.reveal(node)) {
                scheduleMarks();
                bridge()?.popupShown?.(node.getAttribute('data-container-id'));
            }
        }
        clickSel = { id: node ? node.getAttribute('data-container-id') : null, t: performance.now() };
        bridge()?.select(clickSel.id);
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
        const node = popupDropNode(nodeFrom(target));
        if (node === false) return null;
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
        // ردیف فقط وقتی واقعاً flex ردیفی (یا گرید) است — مثل بقیه‌ی همین فایل. «پوسته‌ی شفاف» متن ساده‌ی نوشته
        // block است و flexDirection پیش‌فرضِ «row» آن را ردیف نشان می‌داد (Support\PostContent::canvasSection).
        const cs = getComputedStyle(area);
        const isRow = cs.display.includes('grid') || (cs.display.includes('flex') && cs.flexDirection.startsWith('row'));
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

    /**
     * رها کردن وقتی پاپ‌آپی باز است: زیر روکش صفحه‌اش هیچ (false)؛ روی قاب/فاصله‌ی داخلی کادر ⇒ داخل کانتینر محتوایش.
     * @param {Element|null} node
     * @returns {Element|null|false}
     */
    function popupDropNode(node) {
        const top = topPopup();
        if (!top) return node;
        if (!node || covered(node, top)) return false;
        if (node.classList.contains('pb-widget-popup')) {
            const pane = top.querySelector(':scope > .pb-popup__dialog > .pb-popup__body > [data-container-id]');
            return pane && insidePopup(node, top) ? pane : node;
        }
        return node;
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
        const node = popupDropNode(nodeFrom(contentAt(x, y)));
        if (node === false) return null;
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
                // پنل تب/آکاردئون/اسلاید جای خودش را عوض نمی‌کند ⇒ لبه‌اش هم یعنی «داخلش»
                d = info.pane ? slotIn(id, x, y, dragId)
                    : ((nearEdge || info.loop) ? slotIn(info.parent, x, y, dragId) : slotIn(id, x, y, dragId));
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
    let pendingReveal = null; // شناسه‌ی پنلی که reveal خواست ولی هنوز در HTML کانواس نیست (بعد از رندر بعدی باز می‌شود)

    /**
     * تب/آیتم/اسلاید/مورد منوی یک پنل را نشان بده — بدون عوض کردن انتخاب.
     * @param {string} id  شناسه‌ی کانتینر پنل
     * @param {boolean} wait  اگر هنوز رندر نشده، بعد از رندر بعدی (apply) دوباره امتحان شود
     */
    function revealPane(id, wait) {
        const el = elementOf(id);
        if (!el) { if (wait) pendingReveal = id; return; }
        if (window.pbNested && window.pbNested.reveal(el)) scheduleMarks();
        // «منو»: کلیک روی «مورد #n» در پنل ⇒ محتوای کشویی همان مورد باز و سنجاق
        if (window.pbMegaMenu && window.pbMegaMenu.reveal(el, true)) scheduleMarks();
        const r = el.getBoundingClientRect();
        if (r.bottom < 0 || r.top > window.innerHeight) el.scrollIntoView({ block: 'center', behavior: 'smooth' });
    }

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
            if (typeof res.loopGhosts === 'string') putLoopGhosts(res.loopGhosts);
            applyOrder(order);
            // نمونه‌های تازه‌ی کاروسل (HTML تازه) هم مکث انتخاب را بگیرند
            if (window.pbNested && window.pbNested.hold) window.pbNested.hold(selectedId ? elementOf(selectedId) : null);
            // «منو»: موردی که گره‌ی انتخاب‌شده داخل محتوای کشویی‌اش است باز بماند
            if (window.pbMegaMenu) window.pbMegaMenu.hold(selectedId ? elementOf(selectedId) : null);
            // پنلی که هنگام reveal هنوز رندر نشده بود (مثلاً «محتوای کشویی» همین الان روشن شد) ⇒ حالا باز شود
            if (pendingReveal) { const id = pendingReveal; pendingReveal = null; revealPane(id, false); }
            markEmpties();
            markStructure();
        },
        /** @param {string[]} order */
        order(order) { applyOrder(order); markEmpties(); markStructure(); },
        /** @param {string|null} id */
        select(id) {
            if (id !== selectedId) heldClosed.clear();
            selectedId = id;
            const el = elementOf(id);
            // پاپ‌آپ: انتخاب از بیرون صفحه (پنل، ناوبر، کلید) ⇒ فقط وقتی خودش یا چیزی داخلش انتخاب است باز می‌ماند.
            // انتخابِ ناشی از کلیک داخل صفحه نه: آن‌جا رفتار خودِ سایت (تریگر، ×، روکش، Esc) حاکم است — این تابع
            // ناهمگام و بعد از popup.js می‌رسد و تریگری را که تازه باز کرده بود می‌بست
            if (!(clickSel.id === (id ?? null) && performance.now() - clickSel.t < 2000)) syncPopups(el);
            // گره‌ی داخل تب/آیتم بسته یا اسلاید بیرون از دید ⇒ همان تب/آیتم/اسلاید باز شود
            if (el && window.pbNested && window.pbNested.reveal(el)) scheduleMarks();
            // کاروسلی که انتخاب داخلش است (یا خودش) موقع ویرایش خودکار ورق نخورد
            if (window.pbNested && window.pbNested.hold) window.pbNested.hold(el);
            // «منو»: گره‌ی داخل محتوای کشویی ⇒ همان مورد باز و سنجاق (هاور/کلیک بیرون نمی‌بندد) تا انتخاب عوض شود
            if (window.pbMegaMenu) { window.pbMegaMenu.hold(el); if (el && window.pbMegaMenu.reveal(el)) scheduleMarks(); }
            if (el) {
                const r = el.getBoundingClientRect();
                if (r.bottom < 0 || r.top > window.innerHeight) el.scrollIntoView({ block: 'center', behavior: 'smooth' });
            }
        },
        /** ابزار ویرایشگر خاموش/روشن (تست برابری: فقط محتوا مقایسه شود). */
        chrome(on) {
            chromeOff = !on;
            document.documentElement.classList.toggle('pb-canvas-chrome-off', chromeOff);
            placeZones();
            markEmpties();
            markStructure();
        },
        /**
         * تب/آیتم/اسلایدِ یک پنل را نشان بده (کلیک روی آیتم در پنل تنظیمات) — بدون عوض کردن انتخاب.
         * @param {string} id  شناسه‌ی کانتینر پنل
         */
        reveal(id) { revealPane(id, true); },
        /**
         * کادر کشوی باز «مگامنو» (یا نتایج زنده‌ی «جستجو») روی این کادر (مختصات iframe) افتاده است؟ ⇒ لایه‌ی شناور «افزودن کانتینر» ویرایشگر
         * پنهان شود؛ وگرنه روی کشو می‌نشست و المانی که داخل کشو رها می‌شد به بخش تازه‌ی پایین صفحه می‌رفت.
         * @param {{left:number, top:number, width:number, height?:number}|null} r
         * @returns {boolean}
         */
        covered(r) {
            if (!r) return false;
            const right = r.left + r.width, bottom = r.top + (r.height || 0);
            // ۲۰۲۶-۱۲-۰۹ — کشوی باز نتایج زنده‌ی «جستجو» هم (search.js ‹ .pb-sw__results بدون hidden)
            return Array.from(document.querySelectorAll('.pb-mm__item.is-open > .pb-mm__dd, .pb-sw__results:not([hidden])')).some((dd) => {
                const d = dd.getBoundingClientRect();
                return d.width > 0 && d.height > 0 && d.left < right && d.right > r.left && d.top < bottom && d.bottom > r.top;
            });
        },
        /** @returns {number} تعداد بخش‌های رندرشده */
        count() { return sections.size; },
        /** @returns {boolean} پاپ‌آپی در کانواس باز است (لایه‌های شناور ویرایشگر روی روکشش پنهان می‌شوند) */
        popupOpen() { return !!topPopup(); },
        /**
         * «Editing Mode» پنل کناری (و پاپ‌آپ): کادر ویجت id را باز یا بسته کن، بی‌آنکه انتخاب عوض شود.
         * @param {string} id  شناسه‌ی ویجت
         * @param {boolean} on
         */
        /**
         * «کاروسل رسانه»: باز کردن «مورد» i در پنل ⇒ همان اسلاید در کانواس.
         * @param {string} id  شناسه‌ی ویجت
         * @param {number} i
         */
        mediaSlide(id, i) {
            const el = elementOf(id);
            if (el && window.pbMediaCarousel) window.pbMediaCarousel.show(el, i);
        },
        popupShow(id, on) {
            const el = elementOf(id);
            if (!el || !window.pbPopup) return;
            if (on) {
                heldClosed.delete(id);
                if (window.pbPopup.reveal(el)) scheduleMarks();
            } else {
                heldClosed.add(id);
                if (window.pbPopup.isOpen(el)) { window.pbPopup.close(el); scheduleMarks(); }
            }
        },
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
        /**
         * ارتفاع ناحیه‌ی «افزودن کانتینر» شناور (پنجره‌ی والد) ⇒ همان‌قدر جا در صفحه.
         * @param {'end'|'before'} name
         * @param {number} px      ۰ ⇒ ناحیه بسته است
         * @param {string|null} [id]  برای 'before': بخشی که ناحیه بالایش باز می‌شود
         * @returns {{left: number, top: number, width: number, height: number}|null} کادر فاصله‌گذار
         */
        zone(name, px, id) {
            const z = zoneOf(name);
            const h = Math.max(0, Math.ceil(px || 0));
            const target = id ?? null;
            if (z.h !== h || z.id !== target) {
                z.h = h;
                z.id = target;
                placeZones();
                markStructure();
            }
            if (!z.el.isConnected) return null;
            const r = z.el.getBoundingClientRect();
            return { left: r.left, top: r.top, width: r.width, height: r.height };
        },
    };

    requestAnimationFrame(frame);
    bridge()?.ready();
})();
