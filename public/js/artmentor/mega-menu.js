/* ═══ runtime ویجت «منو» آرت‌منتور (mega-menu؛ ۲۰۲۶-۱۲-۰۹، کد خودمان — هیچ کد المنتور) ═══
   رندرر PHP: modules/ArtMentor/Resources/views/widgets/mega-menu.blade.php؛ CSS پایه: public/css/artmentor/mega-menu.css.
   مصرف‌کننده‌ها: سایت (با pbOnScope) و کانواس نسخه‌ی ۲ ویرایشگر (همان HTML در iframe؛ canvas-frame.js بعد از هر رندر بخش
   pbMegaMenu.state/restore را صدا می‌زند و موردی را که کاربر داخلش ویرایش می‌کند با hold/reveal باز نگه می‌دارد).

   - افقی: «باز شدن با» هاور (ورود موس؛ بستن با ۲۰۰ms تأخیر تا رفتن به محتوا ممکن باشد) یا کلیک؛ دکمه‌ی نشانگر در هر دو
     حالت باز/بسته می‌کند (لمسی). «تمام عرض» ⇒ محتوای کشویی هم‌عرض پنجره (بی‌اسکرول‌بار، سمت درست در RTL)؛ «متناسب با
     محتوا» ⇒ زیر همان مورد و داخل پنجره. «اسکرول افقی» روشن ⇒ نوار overflow دارد ⇒ محتوای کشویی fixed و جایش با اسکرول.
   - کرکره‌ای (دکمه‌ی منو دیده می‌شود): دکمه فهرست را باز/بسته می‌کند و هر مورد مثل آکاردئون زیر خودش باز می‌شود؛ هاور اثری ندارد.
   - کیبورد (الگوی Disclosure Navigation Menu در WAI-ARIA APG): Esc مورد باز (یا فهرست کرکره‌ای) را می‌بندد و فوکوس را
     برمی‌گرداند؛ چپ/راست بین موارد سطح اول (در RTL چپ = بعدی)، Home/End، پایین روی دکمه ⇒ باز و فوکوس اولین لینک محتوا؛
     رفتن فوکوس بیرون از منو ⇒ بسته شدن.
   - «فعال»: موردِ باز، یا موردی که پیوندش همین صفحه است (canonical، وگرنه آدرس) ⇒ .is-current و aria-current.
   - window.pbMegaMenu: init(root)، state(root)/restore(root, st)، reveal(el, pin)، hold(el). */
(function () {
  'use strict';
  if (window.pbMegaMenu) return;

  var CLOSE_DELAY = 200;
  var SWITCH_DELAY = 160; // موس در مسیر کادرِ باز از روی مورد دیگری رد می‌شود ⇒ فقط اگر این‌قدر بماند عوض شود
  var AIM_IDLE = 350;     // موس در «مثلث امن» ایستاد ⇒ دیگر هدف‌گیری حساب نمی‌شود
  var instances = [];
  // آخرین جای موس (برای «هدف‌گیری» به سمت کادر کشویی؛ رویداد سند، پس روی لایه‌های ویرایشگر کانواس هم به‌روز است)
  var ptr = { x: null, y: null, t: 0 };
  document.addEventListener('mousemove', function (e) { ptr.x = e.clientX; ptr.y = e.clientY; ptr.t = Date.now(); }, { passive: true, capture: true });
  /** نقطه‌ی (x,y) داخل مثلث abc؟ */
  function inTri(x, y, ax, ay, bx, by, cx, cy) {
    var d1 = (x - bx) * (ay - by) - (ax - bx) * (y - by);
    var d2 = (x - cx) * (by - cy) - (bx - cx) * (y - cy);
    var d3 = (x - ax) * (cy - ay) - (cx - ax) * (y - ay);
    return !(((d1 < 0) || (d2 < 0) || (d3 < 0)) && ((d1 > 0) || (d2 > 0) || (d3 > 0)));
  }

  function toArray(list) { return Array.prototype.slice.call(list || []); }
  function kids(el, cls) {
    return el ? toArray(el.children).filter(function (c) { return c.classList.contains(cls); }) : [];
  }
  function kid(el, cls) { return kids(el, cls)[0] || null; }
  function isRtl(el) { return getComputedStyle(el).direction === 'rtl'; }
  function plainKey(e) { return !(e.altKey || e.ctrlKey || e.metaKey); }

  // ناحیه‌ی محتوای پنجره (بدون اسکرول‌بار و در RTL با اسکرول‌بار چپ هم درست): یک عنصر fixed با left/right صفر
  var probe = null;
  function viewport() {
    if (!probe || !probe.isConnected) {
      probe = document.createElement('div');
      probe.setAttribute('aria-hidden', 'true');
      probe.style.cssText = 'position:fixed;left:0;right:0;top:0;height:0;margin:0;padding:0;border:0;visibility:hidden;pointer-events:none';
      (document.body || document.documentElement).appendChild(probe);
    }
    var r = probe.getBoundingClientRect();
    return { left: r.left, width: r.width };
  }

  function normUrl(href) {
    try {
      var u = new URL(href, location.href);
      return u.origin + (u.pathname.replace(/\/+$/, '') || '/');
    } catch (e) { return ''; }
  }
  function currentUrl() {
    var c = document.querySelector('link[rel="canonical"]');
    return normUrl(c && c.href ? c.href : location.href);
  }

  // محتوای تازه‌نمایان: ویجت‌هایی که اندازه را با resize حساب می‌کنند (اسلایدر/نمودار داخل مگامنو) دوباره اندازه بگیرند
  var resizeQueued = false;
  function announceShown(el) {
    if (el) el.dispatchEvent(new CustomEvent('pb:nested-shown', { bubbles: true }));
    if (resizeQueued) return;
    resizeQueued = true;
    requestAnimationFrame(function () { resizeQueued = false; window.dispatchEvent(new Event('resize')); });
  }

  /** @param {HTMLElement} root  عنصر [data-pb-mm] */
  function Menu(root) {
    this.root = root;
    this.toggle = kid(root, 'pb-mm__toggle');
    this.list = kid(root, 'pb-mm__list');
    this.items = kids(this.list, 'pb-mm__item');
    this.hover = root.getAttribute('data-open-on') !== 'click';
    this.full = root.getAttribute('data-width') !== 'fit';
    this.timer = null;
    this.pinned = null; // فقط کانواس: موردی که کاربر داخلش ویرایش می‌کند باز می‌ماند
    this.bind();
    this.markCurrent();
    instances.push(this);
  }

  Menu.prototype.title = function (li) { return kid(li, 'pb-mm__title'); };
  Menu.prototype.dd = function (li) { return kid(li, 'pb-mm__dd'); };
  Menu.prototype.trigger = function (li) {
    var t = this.title(li);
    return t ? t.querySelector('.pb-mm__trigger') : null;
  };
  /** اولین کنترل فوکوس‌پذیر عنوان یک مورد (لینک یا دکمه). */
  Menu.prototype.focusable = function (li) {
    var t = this.title(li);
    return t ? t.querySelector('a.pb-mm__link, button.pb-mm__link, .pb-mm__ind') : null;
  };
  /** موس وارد مورد شد (حالت هاور): کشویی‌اش باز، وگرنه بقیه بسته. */
  Menu.prototype.enter = function (li) {
    if (this.dd(li)) this.open(li);
    else this.closeAll();
  };
  /**
   * موس به سمت کادر کشوییِ li می‌رود؟ روی خودِ کادر (یا لایه‌ای که ویرایشگر کانواس رویش کشیده) ⇒ بله؛ داخل مثلث بین نقطه‌ی
   * خروج از مورد و دو گوشه‌ی بالای کادر و هنوز در حرکت ⇒ بله (الگوی شناخته‌شده‌ی «مثلث امن» منوهای بزرگ).
   * @param {HTMLElement} li
   * @returns {boolean}
   */
  Menu.prototype.aiming = function (li) {
    var dd = this.dd(li);
    if (!dd || ptr.x === null) return false;
    var r = dd.getBoundingClientRect();
    if (r.width <= 0 || r.height <= 0) return false;
    if (ptr.x >= r.left && ptr.x <= r.right && ptr.y >= r.top && ptr.y <= r.bottom) return true;
    var a = this.aimFrom;
    if (!a || a.x === null || Date.now() - ptr.t > AIM_IDLE) return false;
    return inTri(ptr.x, ptr.y, a.x, a.y - 4, r.left - 8, r.top + 4, r.right + 8, r.top + 4);
  };
  /** بستن li بعد از مکث، مگر موس برگشته یا هنوز به سمت کادرش می‌رود. */
  Menu.prototype.wait = function (li) {
    var self = this;
    clearTimeout(this.timer);
    this.timer = setTimeout(function () {
      if (!li.classList.contains('is-open') || li.matches(':hover')) return;
      if (self.aiming(li)) { self.wait(li); return; }
      self.close(li);
    }, CLOSE_DELAY);
  };
  Menu.prototype.openItem = function () {
    for (var i = 0; i < this.items.length; i++) if (this.items[i].classList.contains('is-open')) return this.items[i];
    return null;
  };

  /** حالت کرکره‌ای: دکمه‌ی منو دیده می‌شود (طرح «کرکره‌ای» یا زیر نقطه‌ی انفصال). */
  Menu.prototype.stacked = function () {
    return !!this.toggle && getComputedStyle(this.toggle).display !== 'none';
  };
  Menu.prototype.expanded = function () { return this.root.classList.contains('is-expanded'); };

  Menu.prototype.bind = function () {
    var self = this;
    if (this.toggle) {
      this.toggle.addEventListener('click', function () { self.expand(!self.expanded(), { focusFirst: false }); });
    }
    this.items.forEach(function (li) {
      var trig = self.trigger(li);
      if (trig) {
        trig.addEventListener('click', function (e) {
          e.preventDefault();
          // حالت هاور با موس: موردی که موس رویش است و با هاور باز شده با کلیک بسته نشود (کلیک برای انتخاب/رفتن است)
          if (li.classList.contains('is-open') && !(self.hover && !self.stacked() && li.matches(':hover'))) self.close(li);
          else self.open(li);
        });
      }
      li.addEventListener('mouseenter', function () {
        if (!self.hover || self.stacked()) return;
        clearTimeout(self.timer);
        var cur = self.openItem();
        // موس از مورد باز به سمت کادرش می‌رود و در راه از روی این مورد رد می‌شود ⇒ فقط با مکث عوض شود
        if (cur && cur !== li && self.aiming(cur)) {
          self.timer = setTimeout(function () { if (li.matches(':hover')) self.enter(li); else self.wait(cur); }, SWITCH_DELAY);
          return;
        }
        self.enter(li);
      });
      li.addEventListener('mouseleave', function () {
        if (!self.hover || self.stacked() || !li.classList.contains('is-open')) return;
        self.aimFrom = { x: ptr.x, y: ptr.y };
        self.wait(li);
      });
    });
    this.root.addEventListener('keydown', function (e) { self.onKey(e); });
    this.root.addEventListener('focusout', function (e) {
      var to = e.relatedTarget;
      if (to && !self.root.contains(to)) self.closeAll();
    });
  };

  Menu.prototype.onKey = function (e) {
    if (!plainKey(e)) return;
    if (e.key === 'Escape') {
      var li = this.openItem();
      if (li) {
        e.preventDefault();
        var trig = this.trigger(li);
        this.close(li, { force: true });
        if (trig) trig.focus({ preventScroll: true });
      } else if (this.expanded()) {
        e.preventDefault();
        this.expand(false);
        if (this.toggle) this.toggle.focus({ preventScroll: true });
      }
      return;
    }
    // جابه‌جایی بین موارد سطح اول (فقط وقتی فوکوس روی عنوان یک مورد است)
    var self = this;
    var tops = this.items.map(function (it) { return self.focusable(it); });
    var at = -1;
    this.items.forEach(function (it, k) { var t = self.title(it); if (t && t.contains(e.target)) at = k; });
    if (at < 0) return;
    var vertical = this.stacked();
    var next = vertical ? 'ArrowDown' : (isRtl(this.root) ? 'ArrowLeft' : 'ArrowRight');
    var prev = vertical ? 'ArrowUp' : (next === 'ArrowLeft' ? 'ArrowRight' : 'ArrowLeft');
    var n = this.items.length;
    var to = -1;
    if (e.key === 'Home') to = 0;
    else if (e.key === 'End') to = n - 1;
    else if (e.key === next) to = (at + 1) % n;
    else if (e.key === prev) to = (at - 1 + n) % n;
    else if (!vertical && e.key === 'ArrowDown' && e.target.classList.contains('pb-mm__trigger')) {
      e.preventDefault();
      var item = this.items[at];
      this.open(item);
      var dd = this.dd(item);
      var first = dd ? dd.querySelector('a[href], button:not([disabled]), input, select, textarea, [tabindex]:not([tabindex="-1"])') : null;
      if (first) first.focus({ preventScroll: true });
      return;
    }
    if (to < 0 || !tops[to]) return;
    e.preventDefault();
    tops[to].focus({ preventScroll: true });
  };

  /**
   * @param {HTMLElement} li
   * @param {{silent?: boolean}} [opts]
   */
  Menu.prototype.open = function (li, opts) {
    opts = opts || {};
    var dd = this.dd(li);
    if (!dd) return false;
    var self = this;
    this.items.forEach(function (it) { if (it !== li && it.classList.contains('is-open')) self.close(it, { force: true, quiet: true }); });
    if (li.classList.contains('is-open')) { this.place(li); return false; }
    li.classList.add('is-open');
    var trig = this.trigger(li);
    if (trig) trig.setAttribute('aria-expanded', 'true');
    this.place(li);
    if (!opts.silent) announceShown(dd);
    return true;
  };

  /**
   * @param {HTMLElement} li
   * @param {{force?: boolean, quiet?: boolean}} [opts]
   */
  Menu.prototype.close = function (li, opts) {
    opts = opts || {};
    if (!li.classList.contains('is-open')) return;
    // کانواس: موردِ در حال ویرایش با هاور/کلیک بیرون بسته نمی‌شود (فقط با Esc یا باز شدن مورد دیگر، که بعد برمی‌گردد)
    if (li === this.pinned && !opts.force) return;
    li.classList.remove('is-open');
    var trig = this.trigger(li);
    if (trig) trig.setAttribute('aria-expanded', 'false');
    var dd = this.dd(li);
    if (dd) dd.style.cssText = '';
    if (!opts.quiet) this.settle();
  };

  Menu.prototype.closeAll = function () {
    var self = this;
    this.items.forEach(function (it) { self.close(it, { quiet: true }); });
    this.settle();
  };

  /** کانواس: اگر چیزی باز نیست و موردی سنجاق شده، دوباره (بی‌انیمیشن) باز شود. */
  Menu.prototype.settle = function () {
    var p = this.pinned;
    if (!p || !p.isConnected || this.openItem()) return;
    this.instant();
    this.open(p, { silent: true });
  };

  /** یک فریم بدون انیمیشن ورود (برگرداندن حالت بعد از رندر دوباره در کانواس). */
  Menu.prototype.instant = function () {
    var root = this.root;
    root.setAttribute('data-instant', '');
    requestAnimationFrame(function () { requestAnimationFrame(function () { root.removeAttribute('data-instant'); }); });
  };

  /**
   * دکمه‌ی منو (حالت کرکره‌ای).
   * @param {boolean} on
   */
  Menu.prototype.expand = function (on) {
    this.root.classList.toggle('is-expanded', !!on);
    if (this.toggle) this.toggle.setAttribute('aria-expanded', on ? 'true' : 'false');
    if (on) {
      this.placeList();
      announceShown(this.list);
    } else {
      this.clearList();
      var self = this;
      this.items.forEach(function (it) { self.close(it, { quiet: true }); });
    }
  };

  /** فهرست کرکره‌ای «تمام عرض»: هم‌عرض پنجره زیر دکمه. */
  Menu.prototype.placeList = function () {
    this.clearList();
    if (!this.full || !this.stacked()) return;
    var vp = viewport();
    var r = this.root.getBoundingClientRect();
    // right:auto ⇒ در RTL هم left برنده است (left + right + width ⇒ مرورگر left را نادیده می‌گیرد)
    this.list.style.left = (vp.left - r.left - this.root.clientLeft) + 'px';
    this.list.style.right = 'auto';
    this.list.style.width = vp.width + 'px';
  };
  Menu.prototype.clearList = function () {
    this.list.style.left = '';
    this.list.style.right = '';
    this.list.style.width = '';
  };

  /**
   * جای محتوای کشویی یک مورد باز (حالت افقی).
   * @param {HTMLElement} li
   */
  Menu.prototype.place = function (li) {
    var dd = this.dd(li);
    if (!dd || !li.classList.contains('is-open')) return;
    dd.style.cssText = '';
    if (this.stacked()) { this.root.classList.remove('is-fixed'); return; }
    var fixed = getComputedStyle(this.list).overflowX !== 'visible';
    this.root.classList.toggle('is-fixed', fixed);
    var vp = viewport();
    var titleRect = this.title(li).getBoundingClientRect();
    if (this.full) {
      if (fixed) {
        dd.style.top = titleRect.bottom + 'px';
        dd.style.left = vp.left + 'px';
      } else {
        var r = this.root.getBoundingClientRect();
        dd.style.left = (vp.left - r.left - this.root.clientLeft) + 'px';
      }
      dd.style.right = 'auto';
      dd.style.width = vp.width + 'px';
      return;
    }
    // «متناسب با محتوا»: زیر همان مورد، از سمت شروع؛ بیرون‌زدگی از پنجره جبران می‌شود
    if (fixed) {
      var lr = li.getBoundingClientRect();
      dd.style.top = titleRect.bottom + 'px';
      dd.style.insetInlineStart = 'auto';
      dd.style.left = (isRtl(this.root) ? lr.right - dd.offsetWidth : lr.left) + 'px';
    }
    var d = dd.getBoundingClientRect();
    var shift = 0;
    if (d.right > vp.left + vp.width) shift = vp.left + vp.width - d.right;
    if (d.left + shift < vp.left) shift = vp.left - d.left;
    if (shift) dd.style.transform = 'translateX(' + Math.round(shift) + 'px)';
  };

  /** همه‌ی موقعیت‌ها بعد از تغییر اندازه/اسکرول. */
  Menu.prototype.relayout = function () {
    if (!this.stacked() && this.expanded()) this.expand(false);
    if (this.expanded()) this.placeList();
    var li = this.openItem();
    if (li) this.place(li);
  };

  Menu.prototype.markCurrent = function () {
    var here = currentUrl();
    if (!here) return;
    var self = this;
    this.items.forEach(function (li) {
      var t = self.title(li);
      var a = t ? t.querySelector('a.pb-mm__link[href]') : null;
      var on = !!a && a.getAttribute('href').charAt(0) !== '#' && normUrl(a.href) === here;
      li.classList.toggle('is-current', on);
      if (a) { if (on) a.setAttribute('aria-current', 'page'); else a.removeAttribute('aria-current'); }
    });
  };

  Menu.prototype.state = function () {
    var li = this.openItem();
    return {
      open: li ? parseInt(li.getAttribute('data-index'), 10) : -1,
      exp: this.expanded(),
      pin: this.pinned ? parseInt(this.pinned.getAttribute('data-index'), 10) : -1
    };
  };
  Menu.prototype.byIndex = function (i) {
    for (var k = 0; k < this.items.length; k++) if (parseInt(this.items[k].getAttribute('data-index'), 10) === i) return this.items[k];
    return null;
  };
  Menu.prototype.restore = function (st) {
    if (!st) return;
    this.instant();
    if (st.exp && this.stacked()) this.expand(true);
    this.pinned = st.pin >= 0 ? this.byIndex(st.pin) : null;
    var li = st.open >= 0 ? this.byIndex(st.open) : null;
    if (li) this.open(li, { silent: true });
    else this.settle();
  };

  // ────────────────────────────── ثبت و API ──────────────────────────────
  var SEL = '[data-pb-mm]';
  function ensure(el) {
    if (!el.__pbMm) el.__pbMm = new Menu(el);
    return el.__pbMm;
  }
  function each(root, fn) {
    root = root || document;
    var list = root.querySelectorAll ? toArray(root.querySelectorAll(SEL)) : [];
    if (root.matches && root.matches(SEL)) list.unshift(root);
    list.forEach(function (el) { fn(ensure(el), el); });
  }
  function live() {
    instances = instances.filter(function (m) { return m.root.isConnected; });
    return instances;
  }

  /** مورد(های) منویی که el داخل محتوای کشویی‌شان است (از بیرونی به درونی). */
  function hostsOf(el) {
    var out = [];
    for (var n = el; n && n.nodeType === 1; n = n.parentElement) {
      if (n.classList.contains('pb-mm__dd')) {
        var li = n.parentElement;
        var list = li && li.parentElement;
        var root = list && list.parentElement;
        if (root && root.matches(SEL)) out.unshift({ menu: ensure(root), li: li });
      }
    }
    return out;
  }

  document.addEventListener('click', function (e) {
    live().forEach(function (m) {
      if (m.root.contains(e.target)) return;
      m.closeAll();
      if (m.expanded() && !(m.pinned && m.pinned.isConnected)) m.expand(false);
    });
  });
  var rafQueued = false;
  function relayoutAll() {
    if (rafQueued) return;
    rafQueued = true;
    requestAnimationFrame(function () {
      rafQueued = false;
      live().forEach(function (m) { m.relayout(); });
    });
  }
  window.addEventListener('resize', relayoutAll);
  // اسکرول صفحه یا نوار اسکرول‌دار: فقط محتوای fixed جابه‌جا می‌شود
  window.addEventListener('scroll', function () {
    live().forEach(function (m) { if (m.root.classList.contains('is-fixed') && m.openItem()) m.place(m.openItem()); });
  }, { passive: true, capture: true });

  window.pbMegaMenu = {
    /** همه‌ی منوهای داخل root (و خودش) را راه بینداز. */
    init: function (root) { each(root, function () {}); },
    /** مورد باز/فهرست کرکره‌ای/سنجاق همه‌ی نمونه‌های داخل root، بر اساس شناسه‌ی ویجت. */
    state: function (root) {
      var st = {};
      each(root, function (m, el) {
        var wid = el.getAttribute('data-wid');
        if (wid) st[wid] = m.state();
      });
      return st;
    },
    /** برگرداندن state() روی HTML تازه (بی‌انیمیشن). */
    restore: function (root, st) {
      if (!st) return;
      each(root, function (m, el) {
        var wid = el.getAttribute('data-wid');
        if (wid && Object.prototype.hasOwnProperty.call(st, wid)) m.restore(st[wid]);
      });
    },
    /**
     * مورد(های) منویی که el داخل محتوایشان است باز شوند (انتخاب گره/باز کردن «مورد» در پنل ویرایشگر).
     * @param {Element} el
     * @param {boolean} [pin]  کانواس: همان مورد سنجاق شود تا با بیرون رفتن موس بسته نشود
     * @returns {boolean} چیزی عوض شد
     */
    reveal: function (el, pin) {
      var changed = false;
      hostsOf(el).forEach(function (h) {
        if (pin) h.menu.pinned = h.li;
        if (h.menu.stacked() && !h.menu.expanded()) { h.menu.expand(true); changed = true; }
        h.menu.instant();
        if (h.menu.open(h.li, { silent: true })) changed = true;
      });
      return changed;
    },
    /**
     * فقط کانواس: موردی که el (گره‌ی انتخاب‌شده) داخل محتوای کشویی‌اش است سنجاق می‌شود؛ انتخاب گره‌ای بیرون از این منو
     * سنجاق قبلی را رها و (اگر موس روی منو نیست) می‌بندد. انتخاب خودِ ویجت منو یا هیچ‌چیز (مثلاً گره‌ی انتخاب‌شده تازه حذف
     * شد) سنجاق فعلی را نگه می‌دارد — مثل المنتور، مورد باز (از ردیف پنل یا محتوای در حال ویرایش) با هر تغییر تنظیمات بسته نشود.
     * @param {Element|null} el
     */
    hold: function (el) {
      var hosts = el ? hostsOf(el) : [];
      live().forEach(function (m) {
        var mine = null;
        hosts.forEach(function (h) { if (h.menu === m) mine = h.li; });
        if (!mine && (!el || el === m.root || el === m.root.closest('[data-container-id]'))) return;
        if (m.pinned === mine) return;
        var old = m.pinned;
        m.pinned = mine;
        if (mine) { m.instant(); m.open(mine, { silent: true }); }
        else if (old && old.isConnected && !m.root.matches(':hover')) m.close(old);
      });
    }
  };

  if (window.pbOnScope) {
    window.pbOnScope(function (scan) { toArray(scan(SEL)).forEach(ensure); });
  } else if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () { window.pbMegaMenu.init(document); });
  } else {
    window.pbMegaMenu.init(document);
  }
})();
