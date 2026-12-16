/* ═══ runtime ویجت «پاپ‌آپ» آرت‌منتور (۲۰۲۶-۱۲-۰۹، کد خودمان — نه XTRA، نه المنتور) ═══
   رندرر PHP: modules/ArtMentor/Resources/views/widgets/popup.blade.php؛ CSS: public/css/artmentor/popup.css؛
   نقشه‌ی کامل فایل‌ها: Modules\ArtMentor\Support\Popup. مصرف‌کننده‌ها: سایت و کانواس نسخه‌ی ۲ ویرایشگر (همان صفحه در
   iframe؛ canvas-frame.js با pbPopup.state/restore/reveal/homeOf کار می‌کند).

   باز شدن:
   - کلیک روی لینکی که ‎#شناسه‌ی واحد‎ همین صفحه است یا المانی با کلاس هم‌نام شناسه (یا data-pb-popup-open)؛
   - آدرس صفحه با همان ‎#شناسه‎؛
   - خودکار (فقط سایت، نه ویرایشگر): «حالت نمایش؟» = به محض باز شدن / کامل لود شدن صفحه، یکبار در هر بازدید از سایت
     (sessionStorage) یا
     همیشه؛ و جدا از آن پس از N ثانیه، پس از N٪ اسکرول، هنگام ترک صفحه (موس از لبه‌ی بالای پنجره بیرون رود) —
     هر کدام زودتر برسد، بقیه در همان بارگذاری خاموش می‌شوند.
   بسته شدن: دکمه‌ی بستن، کلیک روی روکش صفحه و Esc (دو تای آخر قابل خاموش‌کردن)، لینک ‎#close-popup‎ یا
   [data-pb-popup-close] داخل پاپ‌آپ.

   کادر باز به انتهای <body> می‌رود (یک کامنت جایش می‌ماند) تا transform/فیلتر/z-index اجداد آن را نبُرد یا زیر
   سربرگ چسبان نیندازد؛ بعد از بستن به همان‌جا برمی‌گردد. فوکوس داخل کادر می‌چرخد و بعد از بستن به بازکننده برمی‌گردد.

   «پنل کناری» (off-canvas، ۲۰۲۶-۱۲-۰۹، widgets/off-canvas.blade.php) همین runtime را دارد با دو تفاوت:
   - data-toggle="1": لینک ‎#نام‎ وقتی پنل باز است (بیرون یا داخل پنل) آن را می‌بندد؛
   - بستن کلاس is-closing می‌گذارد تا keyframe خروج (off-canvas.css) پخش شود؛ مدتش از همان keyframe در این عرض صفحه
     (ریسپانسیو) خوانده می‌شود و اگر خروجی نیست (animation-name: none) بی‌مکث پنهان می‌شود.

   «عملیات» لینک (معادل Actions المنتور؛ انتخاب‌گر ⚡ کنار فیلدهای لینک ویرایشگر، partials/widget-settings/_link_action):
   ‎#نام‎ = پیش‌فرض (پاپ‌آپ: باز کردن؛ پنل کناری: باز/بسته کردن)، ‎#نام:open‎ = باز کردن، ‎#نام:close‎ = بستن،
   ‎#نام:toggle‎ = باز/بسته کردن — برای هر دو ویجت، داخل یا بیرون کادر. */
(function () {
  'use strict';
  if (window.pbPopup) return;

  var SEL = '[data-pb-popup]';
  var html = document.documentElement;
  /** کانواس ویرایشگر (partials/_canvas_frame_head) — بی‌خودکار، بی‌فوکوس، بی‌ذخیره‌ی دفعات */
  var inCanvas = html.classList.contains('pb-canvas');
  var stack = [];    // کادرهای باز، آخری = رو
  var waiting = [];  // خودکارهایی که پشت یک پاپ‌آپ باز منتظرند
  var locks = 0;

  function toArray(list) { return Array.prototype.slice.call(list || []); }
  function attr(el, k) { return el.getAttribute('data-' + k) || ''; }
  function rec(root) {
    if (!root.__pbPop) root.__pbPop = { mark: null, opener: null, timer: 0, armed: false, cleanup: null };
    return root.__pbPop;
  }
  function isOpen(root) { return stack.indexOf(root) !== -1; }
  function dialogOf(root) {
    for (var i = 0; i < root.children.length; i++) if (root.children[i].classList.contains('pb-popup__dialog')) return root.children[i];
    return null;
  }

  /** wrapper ویجتِ صاحب این کادر (سر جایش یا جای کامنتش وقتی به <body> رفته). */
  function homeOf(root) {
    var r = root.__pbPop;
    if (r && r.mark) return r.mark.parentNode;
    return root.parentNode;
  }

  /** «مخفی در دسکتاپ/تبلت/موبایل» تب پیشرفته روی wrapper است ⇒ در همان دستگاه باز نشود. */
  function available(root) {
    var h = homeOf(root);
    return !!(h && h.nodeType === 1 && h.isConnected && getComputedStyle(h).display !== 'none');
  }

  // ── قفل اسکرول صفحه ──
  function lock() {
    if (locks++ > 0) return;
    if (window.innerWidth > html.clientWidth) html.classList.add('pb-popup-gutter');
    html.classList.add('pb-popup-lock');
  }
  function unlock() {
    if (locks === 0 || --locks > 0) return;
    html.classList.remove('pb-popup-lock', 'pb-popup-gutter');
  }

  function focusables(dialog) {
    return toArray(dialog.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), iframe, [tabindex]:not([tabindex="-1"]), [contenteditable="true"]'))
      .filter(function (el) { return el.offsetWidth || el.offsetHeight || el.getClientRects().length; });
  }

  /** نام دسترس‌پذیر کادر = اولین عنوان داخلش (اگر هست). */
  function label(root, dialog) {
    var h = dialog.querySelector('h1, h2, h3, h4, h5, h6');
    if (!h) return;
    if (!h.id) h.id = root.id + '-title';
    dialog.setAttribute('aria-labelledby', h.id);
    dialog.removeAttribute('aria-label');
  }

  /**
   * @param {HTMLElement} root
   * @param {{instant?: boolean, focus?: boolean, opener?: Element|null}} [opts]
   */
  function open(root, opts) {
    opts = opts || {};
    if (!root || isOpen(root)) return false;
    var r = rec(root);
    var dialog = dialogOf(root);
    if (!dialog) return false;
    if (r.timer) { clearTimeout(r.timer); r.timer = 0; }
    root.classList.remove('is-closing');
    if (root.parentNode !== document.body || !r.mark) {
      r.mark = document.createComment('pb-popup');
      root.parentNode.insertBefore(r.mark, root);
      document.body.appendChild(root);
    }
    if (opts.instant) root.classList.add('pb-popup--instant');
    root.hidden = false;
    void root.offsetWidth; // حالت بسته یک بار رسم شود تا انتقال اجرا شود
    root.classList.add('is-open');
    if (opts.instant) requestAnimationFrame(function () { root.classList.remove('pb-popup--instant'); });
    stack.push(root);
    if (attr(root, 'lock') === '1') { r.locked = true; lock(); }
    r.opener = opts.opener || (document.activeElement !== document.body ? document.activeElement : null);
    label(root, dialog);
    if (opts.focus !== false && !inCanvas) {
      try { dialog.focus({ preventScroll: true }); } catch (e) { dialog.focus(); }
    }
    // محتوای تازه‌نمایان: اسلایدر/نمودار/کاروسلی که پنهان اندازه گرفته بود دوباره بسنجد (+ کانواس: علامت‌ها)
    root.dispatchEvent(new CustomEvent('pb:nested-shown', { bubbles: true }));
    requestAnimationFrame(function () { window.dispatchEvent(new Event('resize')); });
    root.dispatchEvent(new CustomEvent('pb:popup-open', { bubbles: true }));
    return true;
  }

  /**
   * @param {HTMLElement} root
   * @param {{instant?: boolean}} [opts]
   */
  function close(root, opts) {
    opts = opts || {};
    var i = stack.indexOf(root);
    if (i === -1) return false;
    stack.splice(i, 1);
    var r = rec(root);
    root.classList.remove('is-open');
    if (r.locked) { r.locked = false; unlock(); }
    // صدا/ویدیوی داخل کادر بسته ادامه ندهد
    toArray(root.querySelectorAll('video, audio')).forEach(function (m) { try { m.pause(); } catch (e) { /* بی‌اهمیت */ } });
    var done = function () {
      r.timer = 0;
      root.hidden = true;
      root.classList.remove('pb-popup--instant', 'is-closing');
      if (r.mark) {
        if (r.mark.parentNode) { r.mark.parentNode.insertBefore(root, r.mark); r.mark.parentNode.removeChild(r.mark); }
        else if (root.parentNode) root.parentNode.removeChild(root); // جای اصلی دیگر نیست (بخش دوباره رندر شد)
        r.mark = null;
      }
    };
    var dur = opts.instant ? 0 : (parseInt(attr(root, 'duration'), 10) || 0);
    if (dur > 0 && root.hasAttribute('data-pb-offcanvas')) {
      // پنل کناری: keyframe و مدت خروجِ همین عرض صفحه (ریسپانسیو) — نبودش ⇒ بی‌مکث
      root.classList.add('is-closing');
      var dialog = dialogOf(root);
      var cs = dialog ? getComputedStyle(dialog) : null;
      dur = cs && cs.animationName && cs.animationName !== 'none' ? Math.round((parseFloat(cs.animationDuration) || 0) * 1000) : 0;
    }
    if (dur > 0) r.timer = setTimeout(done, dur); else done();
    if (!inCanvas && r.opener && r.opener.isConnected && typeof r.opener.focus === 'function') {
      try { r.opener.focus({ preventScroll: true }); } catch (e) { /* بی‌اهمیت */ }
    }
    r.opener = null;
    root.dispatchEvent(new CustomEvent('pb:popup-close', { bubbles: true }));
    if (!stack.length && waiting.length) {
      var next = waiting.shift();
      setTimeout(function () { if (!stack.length) fire(next); else waiting.unshift(next); }, 400);
    }
    return true;
  }

  // ── نمایش خودکار ──
  // «حالت نمایش؟» (پنل XTRA): open-* = به محض باز شدن صفحه، load-* = به محض کامل لود شدن؛ *-once = یک بار در هر
  // بازدید از سایت (تصمیم کاربر ۲۰۲۶-۱۲-۰۹، نه «یک بار برای همیشه»): sessionStorage ⇒ رفتن به برگه‌های دیگر و reload
  // دوباره بازش نمی‌کند، بستن زبانه و آمدن دوباره (بازدید تازه) بازش می‌کند. «یکبار» همه‌ی نمایش‌های خودکار همان پاپ‌آپ
  // (زمان/اسکرول/ترک صفحه هم) را یک‌باره می‌کند.
  function onceMode(root) { var m = attr(root, 'mode'); return m === 'open-once' || m === 'load-once'; }
  function storeKey(root) { return 'pbPopup:' + (attr(root, 'wid') || attr(root, 'pb-popup')); }
  function allowed(root) {
    if (!onceMode(root)) return true;
    try { return !window.sessionStorage.getItem(storeKey(root)); } catch (e) { return true; } // ذخیره‌سازی بسته ⇒ مثل «همیشه»
  }
  function remember(root) {
    if (!onceMode(root)) return;
    try { window.sessionStorage.setItem(storeKey(root), String(Date.now())); } catch (e) { /* بی‌اهمیت */ }
  }

  /** نمایش خودکار (حداکثر یک بار در هر بارگذاری صفحه). */
  function fire(root) {
    if (!root.isConnected || isOpen(root) || !available(root)) return;
    if (stack.length) { if (waiting.indexOf(root) === -1) waiting.push(root); return; }
    remember(root);
    open(root, { focus: true });
  }

  /** راه‌اندازی تریگرهای خودکار یک پاپ‌آپ (فقط سایت): حالت نمایش + زمان + اسکرول + ترک صفحه؛ اولی برنده است. */
  function arm(root) {
    var r = rec(root);
    if (r.armed || inCanvas) return;
    var mode = attr(root, 'mode');
    var delay = parseFloat(attr(root, 'delay'));
    var scroll = parseFloat(attr(root, 'scroll'));
    var exit = attr(root, 'exit') === '1';
    if (!mode && isNaN(delay) && isNaN(scroll) && !exit) return;
    if (!allowed(root)) return;
    r.armed = true;
    var timer = 0;
    var done = false;
    function go() {
      if (done) return;
      done = true;
      clearTimeout(timer);
      window.removeEventListener('scroll', onScroll);
      window.removeEventListener('load', go);
      document.removeEventListener('DOMContentLoaded', go);
      document.removeEventListener('mouseout', onLeave);
      fire(root);
    }
    function onScroll() {
      var max = Math.max(1, document.documentElement.scrollHeight - window.innerHeight);
      if ((window.scrollY || window.pageYOffset) / max * 100 >= scroll) go();
    }
    function onLeave(e) {
      if (!e.relatedTarget && e.clientY <= 0) go();
    }
    if (mode === 'open-once' || mode === 'open-always') {
      if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', go);
      else setTimeout(go, 0);
    } else if (mode === 'load-once' || mode === 'load-always') {
      if (document.readyState === 'complete') setTimeout(go, 0);
      else window.addEventListener('load', go);
    }
    if (!isNaN(delay)) timer = setTimeout(go, delay * 1000);
    if (!isNaN(scroll)) { window.addEventListener('scroll', onScroll, { passive: true }); onScroll(); }
    if (exit) document.addEventListener('mouseout', onLeave);
  }

  function init(root) {
    rec(root);
    arm(root);
  }

  function all() { return toArray(document.querySelectorAll(SEL)); }

  /**
   * «عملیات» لینک a برای کادر id: 'default' (‎#id‎)، 'open' | 'close' | 'toggle' (‎#id:…‎) یا '' (ربطی ندارد).
   * فقط لنگرهای همین صفحه.
   */
  function linkAction(a, id) {
    if (!id || !a) return '';
    var href = a.getAttribute('href') || '';
    var h = href.charAt(0) === '#' ? href : (a.host === location.host && a.pathname === location.pathname ? a.hash : '');
    try { h = decodeURIComponent(h); } catch (e) { /* همان خام */ }
    if (h === '#' + id) return 'default';
    var m = /^#(.+):(open|close|toggle)$/.exec(h);
    return m && m[1] === id ? m[2] : '';
  }

  /** عملیات نهایی روی کادر root ('default' ⇒ پنل کناری: toggle، پاپ‌آپ: open). */
  function resolve(root, action) {
    return action === 'default' ? (attr(root, 'toggle') === '1' ? 'toggle' : 'open') : action;
  }

  /** پاپ‌آپی که این کلیک بازش می‌کند (لینک ‎#شناسه، کلاس هم‌نام، data-pb-popup-open). */
  function triggered(t) {
    var link = t.closest('a[href]');
    var list = all();
    for (var i = 0; i < list.length; i++) {
      var root = list[i];
      var id = attr(root, 'pb-popup');
      if (!id || root.contains(t)) continue;
      var action = link ? linkAction(link, id) : '';
      if (action) return { root: root, el: link, action: action };
      var by = t.closest('[data-pb-popup-open="' + id + '"]');
      if (!by) {
        try { by = t.closest('.' + (window.CSS && CSS.escape ? CSS.escape(id) : id)); } catch (e) { by = null; }
        // کلاس‌های خودِ ویجت (pb-widget …) هرگز بازکننده نیستند
        if (by && by.closest(SEL)) by = null;
      }
      if (by) return { root: root, el: by };
    }
    return null;
  }

  document.addEventListener('click', function (e) {
    var t = e.target instanceof Element ? e.target : null;
    if (!t) return;
    var root = t.closest(SEL);
    if (root && isOpen(root)) {
      if (t.closest('.pb-popup__close') || t.closest('a[href="#close-popup"], [data-pb-popup-close]')) {
        e.preventDefault();
        close(root);
        return;
      }
      if (t.classList.contains('pb-popup__backdrop')) {
        if (attr(root, 'overlay-close') === '1') close(root);
        return;
      }
      // لینکی داخل همین کادر به خودش: بستن/تغییر وضعیت (پنل کناری: ‎#نام‎ هم)
      var own = resolve(root, linkAction(t.closest('a[href]'), attr(root, 'pb-popup')));
      if (own === 'close' || own === 'toggle') {
        e.preventDefault();
        close(root);
        return;
      }
      if (own === 'open') { e.preventDefault(); return; }
    }
    var hit = triggered(t);
    if (!hit || !available(hit.root)) return;
    e.preventDefault();
    var act = resolve(hit.root, hit.action || 'default');
    if (isOpen(hit.root)) {
      if (act === 'close' || act === 'toggle') close(hit.root);
      return;
    }
    if (act !== 'close') open(hit.root, { opener: hit.el });
  });

  document.addEventListener('keydown', function (e) {
    var top = stack[stack.length - 1];
    if (!top) return;
    if (e.key === 'Escape' || e.key === 'Esc') {
      if (attr(top, 'esc') === '1') { e.preventDefault(); close(top); }
      return;
    }
    if (e.key !== 'Tab' || inCanvas) return;
    var dialog = dialogOf(top);
    if (!dialog) return;
    var list = focusables(dialog);
    if (!list.length) { e.preventDefault(); dialog.focus(); return; }
    var first = list[0];
    var last = list[list.length - 1];
    var a = document.activeElement;
    if (!dialog.contains(a)) { e.preventDefault(); first.focus(); }
    else if (e.shiftKey && (a === first || a === dialog)) { e.preventDefault(); last.focus(); }
    else if (!e.shiftKey && a === last) { e.preventDefault(); first.focus(); }
  });

  function openHash() {
    if (inCanvas) return;
    var id = '';
    try { id = decodeURIComponent((location.hash || '').slice(1)); } catch (e) { return; }
    id = id.replace(/:(open|toggle)$/, '');
    if (!id) return;
    all().some(function (root) {
      if (attr(root, 'pb-popup') !== id || !available(root)) return false;
      open(root, { focus: true });
      return true;
    });
  }

  /**
   * کادرِ wrapper ویجت el (سر جایش یا به <body> رفته)، وگرنه نزدیک‌ترین کادر پاپ‌آپی که el داخلش است.
   * wrapper اول بررسی می‌شود: پاپ‌آپِ داخل پاپ‌آپ دیگر، closest کادر بیرونی را برمی‌گرداند.
   */
  function rootFor(el) {
    if (!el || el.nodeType !== 1) return null;
    if (el.classList.contains('pb-widget-popup')) {
      var i;
      for (i = 0; i < el.children.length; i++) if (el.children[i].matches(SEL)) return el.children[i];
      var list = all();
      for (i = 0; i < list.length; i++) {
        var r = list[i].__pbPop;
        if (r && r.mark && r.mark.parentNode === el) return list[i];
      }
      return null;
    }
    return el.closest(SEL);
  }

  /** کادرهای بازِ (به <body> رفته) متعلق به گره‌های nodes. */
  function portaledIn(nodes) {
    return stack.filter(function (root) {
      var r = root.__pbPop;
      return r && r.mark && nodes.some(function (n) { return n === r.mark.parentNode || (n.nodeType === 1 && n.contains(r.mark)); });
    });
  }

  window.pbPopup = {
    init: function (scope) {
      scope = scope || document;
      var list = toArray(scope.querySelectorAll ? scope.querySelectorAll(SEL) : []);
      if (scope.matches && scope.matches(SEL)) list.unshift(scope);
      list.forEach(init);
    },
    open: function (target, opts) { return open(typeof target === 'string' ? all().filter(function (r) { return attr(r, 'pb-popup') === target; })[0] : rootFor(target), opts); },
    close: function (target, opts) { return close(rootFor(target) || stack[stack.length - 1], opts); },
    isOpen: function (target) { var r = rootFor(target); return !!(r && isOpen(r)); },
    homeOf: homeOf,
    portaledIn: portaledIn,
    /**
     * کانواس: قبل از جایگزینی HTML یک بخش ⇒ شناسه‌ی ویجت پاپ‌آپ‌های باز آن (تا بعد از رندر دوباره باز بمانند) و
     * برداشتن فوری کادرهای قدیمی‌شان از <body>.
     * @param {Node[]} nodes
     */
    state: function (nodes) {
      var wids = [];
      portaledIn(nodes).forEach(function (root) {
        wids.push(attr(root, 'wid'));
        close(root, { instant: true });
      });
      return wids.length ? { open: wids } : null;
    },
    /** کانواس: باز کردن بی‌انیمیشن و بی‌فوکوسِ همان پاپ‌آپ‌ها روی HTML تازه. */
    restore: function (scope, st) {
      if (!st || !st.open || !scope || !scope.querySelectorAll) return;
      var list = toArray(scope.querySelectorAll(SEL));
      if (scope.matches && scope.matches(SEL)) list.unshift(scope);
      list.forEach(function (root) {
        if (st.open.indexOf(attr(root, 'wid')) !== -1) open(root, { instant: true, focus: false });
      });
    },
    /** کانواس: گره‌ی انتخاب‌شده خودِ ویجت پاپ‌آپ یا داخل آن است ⇒ پاپ‌آپ باز شود. */
    reveal: function (el) {
      var root = rootFor(el);
      if (!root || isOpen(root)) return false;
      return open(root, { focus: false });
    }
  };

  if (window.pbOnScope) {
    window.pbOnScope(function (scan) { toArray(scan(SEL)).forEach(init); });
  } else if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () { window.pbPopup.init(document); });
  } else {
    window.pbPopup.init(document);
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', openHash);
  else openHash();
  window.addEventListener('hashchange', openHash);
})();
