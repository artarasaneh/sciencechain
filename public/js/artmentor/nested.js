/* ═══ runtime ویجت‌های تودرتوی آرت‌منتور: «تب‌بندی»، «آکاردئون» و «کاروسل» (۲۰۲۶-۱۲-۰۸، کد خودمان) ═══
   رندرر PHP: modules/ArtMentor/Resources/views/widgets/{tabs,accordion,nested-carousel}.blade.php؛ CSS پایه:
   public/css/artmentor/nested.css. مصرف‌کننده‌ها: سایت (partials/_runtime_scripts، با pbOnScope) و کانواس نسخه‌ی ۲ ویرایشگر
   (همان صفحه‌ی سایت در iframe؛ canvas-frame.js بعد از هر رندر بخش pbInitScope و pbNested.state/restore را صدا می‌زند تا
   تب/آیتم/اسلایدِ باز با هر ویرایش به اول برنگردد).

   - تب‌بندی (الگوی Tabs در WAI-ARIA APG): کلیک/فوکوس تب ⇒ پنل خودش؛ کلیدهای جهت با رعایت راست‌به‌چپ (در RTL چپ = بعدی)،
     بالا/پایین برای تب‌های عمودی و حالت آکاردئونیِ زیر نقطه‌ی شکست، Home/End؛ فقط تب فعال در ترتیب Tab است.
   - آکاردئون: <details> بومی (بی‌JS هم کار می‌کند)؛ اینجا فقط انیمیشن ارتفاع (Web Animations API، مدت از data-duration)،
     «حداکثر یک آیتم باز» و کلیدهای بالا/پایین/Home/End بین عنوان‌ها.
   - کاروسل: اسکرول بومی با scroll-snap (کشیدن لمسی/ترک‌پد و RTL با خودِ مرورگر)؛ فلش‌ها/نقطه‌ها/کسر/نوار پیشرفت،
     حلقه (بعد از آخری ⇒ اولی)، پخش خودکار که با هاور/فوکوس مکث و با تعامل کاربر قطع می‌شود و بیرون از دید یا با
     «کاهش حرکت» اجرا نمی‌شود. هیچ اسلایدی کپی نمی‌شود.
   - window.pbNested: init(root)، state(root)/restore(root, state) و reveal(el) (باز کردن تب/آیتم/اسلایدی که el داخلش
     است — برای لینک #شناسه و انتخاب گره در ویرایشگر). */
(function () {
  'use strict';
  if (window.pbNested) return;

  var FA = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];

  function toArray(list) { return Array.prototype.slice.call(list || []); }
  function kids(el, cls) {
    return el ? toArray(el.children).filter(function (c) { return c.classList.contains(cls); }) : [];
  }
  function kid(el, cls) { return kids(el, cls)[0] || null; }
  function faDigits(n) { return String(n).replace(/[0-9]/g, function (d) { return FA[+d]; }); }
  function reducedMotion() {
    return !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
  }
  function isRtl(el) { return getComputedStyle(el).direction === 'rtl'; }
  function plainKey(e) { return !(e.altKey || e.ctrlKey || e.metaKey); }

  // محتوای تازه‌نمایان (تب/آیتم باز شد): ویجت‌هایی که اندازه را با resize پنجره حساب می‌کنند (اسلایدرها، نمودارها، …)
  // دوباره اندازه بگیرند — مثل سایت‌سازهای دیگر. یک رویداد در هر فریم بس است.
  var resizeQueued = false;
  function announceShown(el) {
    if (el) el.dispatchEvent(new CustomEvent('pb:nested-shown', { bubbles: true }));
    if (resizeQueued) return;
    resizeQueued = true;
    requestAnimationFrame(function () {
      resizeQueued = false;
      window.dispatchEvent(new Event('resize'));
    });
  }

  // ────────────────────────────── تب‌بندی ──────────────────────────────
  /** @param {HTMLElement} root  عنصر [data-pb-ntabs] */
  function Tabs(root) {
    this.root = root;
    this.nav = kid(root, 'pb-ntabs__nav');
    this.tabs = kids(this.nav, 'pb-ntabs__tab');
    this.panels = kids(kid(root, 'pb-ntabs__panels'), 'pb-ntabs__panel');
    var start = parseInt(root.getAttribute('data-active'), 10);
    this.index = isNaN(start) ? 0 : Math.max(0, Math.min(this.tabs.length - 1, start));
    this.bind();
  }

  Tabs.prototype.bind = function () {
    var self = this;
    this.tabs.forEach(function (tab, i) {
      tab.addEventListener('click', function () { self.select(i, { reveal: true }); });
    });
    if (this.nav) this.nav.addEventListener('keydown', function (e) { self.onKey(e); });
  };

  /** حالت آکاردئونی زیر نقطه‌ی شکست: نوار تب‌ها display:contents می‌شود. */
  Tabs.prototype.stacked = function () {
    return !!this.nav && getComputedStyle(this.nav).display === 'contents';
  };

  Tabs.prototype.onKey = function (e) {
    var i = this.tabs.indexOf(e.target);
    if (i < 0 || !plainKey(e)) return;
    var n = this.tabs.length;
    var vertical = this.nav.getAttribute('aria-orientation') === 'vertical' || this.stacked();
    var nextKey = isRtl(this.nav) ? 'ArrowLeft' : 'ArrowRight';
    var prevKey = nextKey === 'ArrowLeft' ? 'ArrowRight' : 'ArrowLeft';
    var to = -1;
    if (e.key === 'Home') to = 0;
    else if (e.key === 'End') to = n - 1;
    else if (vertical ? e.key === 'ArrowDown' : e.key === nextKey) to = (i + 1) % n;
    else if (vertical ? e.key === 'ArrowUp' : e.key === prevKey) to = (i - 1 + n) % n;
    if (to < 0) return;
    e.preventDefault();
    this.select(to, { focus: true, reveal: true });
  };

  /**
   * @param {number} i
   * @param {{focus?: boolean, reveal?: boolean, silent?: boolean}} [opts]
   */
  Tabs.prototype.select = function (i, opts) {
    opts = opts || {};
    if (i < 0 || i >= this.tabs.length) return;
    var changed = i !== this.index;
    this.tabs.forEach(function (tab, k) {
      var on = k === i;
      tab.classList.toggle('is-active', on);
      tab.setAttribute('aria-selected', on ? 'true' : 'false');
      tab.tabIndex = on ? 0 : -1;
    });
    this.panels.forEach(function (panel, k) {
      var on = k === i;
      panel.classList.toggle('is-active', on);
      panel.hidden = !on;
    });
    this.index = i;
    this.root.setAttribute('data-active', String(i));
    if (opts.focus) this.tabs[i].focus({ preventScroll: true });
    if (opts.reveal) this.keepTabInView(this.tabs[i]);
    if (changed && !opts.silent) announceShown(this.panels[i]);
  };

  /** نوار تب اسکرول‌شونده: تب انتخاب‌شده را بدون جابه‌جا کردن خودِ صفحه در دید نگه دار. */
  Tabs.prototype.keepTabInView = function (tab) {
    var nav = this.nav;
    if (!nav || !tab || nav.scrollWidth <= nav.clientWidth + 1) return;
    var nr = nav.getBoundingClientRect();
    var tr = tab.getBoundingClientRect();
    if (tr.left < nr.left) nav.scrollLeft -= (nr.left - tr.left);
    else if (tr.right > nr.right) nav.scrollLeft += (tr.right - nr.right);
  };

  Tabs.prototype.state = function () { return this.index; };
  Tabs.prototype.restore = function (i) {
    if (typeof i === 'number' && i !== this.index) this.select(i, { silent: true });
  };

  // ────────────────────────────── آکاردئون ──────────────────────────────
  /** @param {HTMLElement} root  عنصر [data-pb-nacc] */
  function Accordion(root) {
    this.root = root;
    this.items = kids(root, 'pb-nacc__item');
    this.maxOne = root.getAttribute('data-max') === 'one';
    var d = parseInt(root.getAttribute('data-duration'), 10);
    this.duration = isNaN(d) ? 400 : Math.max(0, d);
    this.syncing = false;
    this.bind();
  }

  Accordion.prototype.bind = function () {
    var self = this;
    this.items.forEach(function (item) {
      var header = kid(item, 'pb-nacc__header');
      if (!header) return;
      header.addEventListener('click', function (e) {
        e.preventDefault();
        self.toggle(item, !self.isOpen(item), true);
      });
      header.addEventListener('keydown', function (e) { self.onKey(e, item); });
      // باز شدن از بیرون (جست‌وجوی متن مرورگر، اسکریپت دیگر) ⇒ قاعده‌ی «حداکثر یکی» هم رعایت شود
      item.addEventListener('toggle', function () {
        if (self.syncing || !item.open) return;
        announceShown(kid(item, 'pb-nacc__panel'));
        if (self.maxOne) self.items.forEach(function (o) { if (o !== item && o.open) self.toggle(o, false, false); });
      });
    });
  };

  /** باز، یا در حال باز شدن (نه در حال بسته شدن). */
  Accordion.prototype.isOpen = function (item) {
    return item.open && !item.__pbClosing;
  };

  Accordion.prototype.onKey = function (e, item) {
    if (!plainKey(e)) return;
    var i = this.items.indexOf(item);
    var n = this.items.length;
    var to = -1;
    if (e.key === 'ArrowDown') to = (i + 1) % n;
    else if (e.key === 'ArrowUp') to = (i - 1 + n) % n;
    else if (e.key === 'Home') to = 0;
    else if (e.key === 'End') to = n - 1;
    if (to < 0) return;
    e.preventDefault();
    var header = kid(this.items[to], 'pb-nacc__header');
    if (header) header.focus();
  };

  Accordion.prototype.setOpen = function (item, open) {
    this.syncing = true;
    item.open = open;
    this.syncing = false;
  };

  /**
   * @param {HTMLDetailsElement} item
   * @param {boolean} open
   * @param {boolean} animate
   */
  Accordion.prototype.toggle = function (item, open, animate) {
    var self = this;
    var panel = kid(item, 'pb-nacc__panel');
    if (open === this.isOpen(item)) return;
    if (open && this.maxOne) {
      this.items.forEach(function (o) { if (o !== item && self.isOpen(o)) self.toggle(o, false, animate); });
    }
    var from = null;
    if (item.__pbAnim) {
      // تغییر جهت وسط انیمیشن: از همان ارتفاع فعلی ادامه بده
      from = panel ? panel.getBoundingClientRect().height : null;
      item.__pbAnim.cancel();
    }
    item.__pbClosing = false;
    var useAnim = animate && panel && this.duration > 0 && !reducedMotion() && typeof panel.animate === 'function';

    if (open) {
      this.setOpen(item, true);
      if (useAnim) this.animate(item, panel, from === null ? 0 : from, null);
      announceShown(panel);
      return;
    }
    if (!useAnim) { this.setOpen(item, false); return; }
    item.__pbClosing = true;
    this.animate(item, panel, from, 0, function () {
      item.__pbClosing = false;
      self.setOpen(item, false);
    });
  };

  /** ارتفاع پنل از from تا to (null = اندازه‌ی طبیعی)، با فاصله‌ی داخلی و فاصله از عنوان. */
  Accordion.prototype.animate = function (item, panel, from, to, done) {
    var cs = getComputedStyle(panel);
    var full = { height: panel.offsetHeight + 'px', paddingTop: cs.paddingTop, paddingBottom: cs.paddingBottom, marginTop: cs.marginTop };
    var zero = { height: '0px', paddingTop: '0px', paddingBottom: '0px', marginTop: '0px' };
    var start = from === null ? full : (from === 0 ? zero : Object.assign({}, full, { height: from + 'px' }));
    var end = to === 0 ? zero : full;
    panel.style.overflow = 'hidden';
    var anim = panel.animate([start, end], { duration: this.duration, easing: 'cubic-bezier(.4, 0, .2, 1)' });
    item.__pbAnim = anim;
    var clean = function () {
      if (item.__pbAnim === anim) item.__pbAnim = null;
      panel.style.overflow = '';
    };
    anim.onfinish = function () { clean(); if (done) done(); };
    anim.oncancel = clean;
  };

  Accordion.prototype.state = function () {
    var self = this;
    return this.items.map(function (item, i) { return self.isOpen(item) ? i : -1; }).filter(function (i) { return i >= 0; });
  };
  Accordion.prototype.restore = function (open) {
    if (!Array.isArray(open)) return;
    var self = this;
    this.items.forEach(function (item, i) {
      if (item.__pbAnim) item.__pbAnim.cancel();
      item.__pbClosing = false;
      self.setOpen(item, open.indexOf(i) >= 0);
    });
  };

  // ────────────────────────────── کاروسل ──────────────────────────────
  /** @param {HTMLElement} root  عنصر [data-pb-ncar] */
  function Carousel(root) {
    this.root = root;
    this.viewport = kid(root, 'pb-ncar__viewport');
    this.track = kid(this.viewport, 'pb-ncar__track');
    this.slides = kids(this.track, 'pb-ncar__slide');
    this.prevBtn = kid(this.viewport, 'pb-ncar__arrow--prev');
    this.nextBtn = kid(this.viewport, 'pb-ncar__arrow--next');
    var pag = kid(root, 'pb-ncar__pagination');
    this.dots = kids(kid(pag, 'pb-ncar__dots'), 'pb-ncar__dot');
    var frac = kid(pag, 'pb-ncar__fraction');
    this.fracCurrent = frac ? frac.querySelector('.pb-ncar__fraction-current') : null;
    this.fracTotal = frac ? frac.querySelector('.pb-ncar__fraction-total') : null;
    var prog = kid(pag, 'pb-ncar__progress');
    this.progressBar = prog ? prog.querySelector('.pb-ncar__progress-bar') : null;

    var attr = function (k, d) { var v = parseInt(root.getAttribute(k), 10); return isNaN(v) ? d : v; };
    this.autoplay = attr('data-autoplay', 0);
    this.speed = attr('data-speed', 500);
    this.step = Math.max(1, attr('data-scroll', 1));
    this.loop = root.getAttribute('data-loop') === '1';
    this.pauseHover = root.getAttribute('data-pause-hover') !== '0';
    this.pauseInteraction = root.getAttribute('data-pause-interaction') !== '0';

    this.index = 0;
    this.max = 0;
    this.frame = 0;        // انیمیشن اسکرول در جریان
    this.scrollFrame = 0;  // رویداد scroll (یکی در هر فریم)
    this.timer = 0;
    this.hover = false;
    this.focus = false;
    this.offscreen = false;
    this.stopped = false;
    this.held = false;     // فقط ویرایشگر: المانی داخل همین کاروسل انتخاب شده (pbNested.hold)
    this.lastWidth = -1;
    if (!this.track) return;
    this.bind();
    this.measure();
    this.schedule();
  }

  Carousel.prototype.bind = function () {
    var self = this;
    var track = this.track;
    if (this.prevBtn) this.prevBtn.addEventListener('click', function () { self.interacted(); self.prev(); });
    if (this.nextBtn) this.nextBtn.addEventListener('click', function () { self.interacted(); self.next(); });
    this.dots.forEach(function (dot, i) {
      dot.addEventListener('click', function () { self.interacted(); self.goTo(i, true); });
    });
    track.addEventListener('scroll', function () {
      if (self.frame || self.scrollFrame) return;
      self.scrollFrame = requestAnimationFrame(function () {
        self.scrollFrame = 0;
        if (self.frame) return;
        self.index = self.indexFromScroll();
        self.update();
      });
    }, { passive: true });
    // کشیدن/چرخ موس/لمس: انیمیشن خودمان را رها کن و پخش خودکار را (طبق تنظیم) قطع کن
    ['pointerdown', 'wheel', 'touchstart'].forEach(function (type) {
      track.addEventListener(type, function () { self.cancelAnim(); self.interacted(); }, { passive: true });
    });
    this.root.addEventListener('mouseenter', function () { self.hover = true; self.schedule(); });
    this.root.addEventListener('mouseleave', function () { self.hover = false; self.schedule(); });
    this.root.addEventListener('focusin', function () { self.focus = true; self.schedule(); });
    this.root.addEventListener('focusout', function (e) {
      if (e.relatedTarget && self.root.contains(e.relatedTarget)) return;
      self.focus = false;
      self.schedule();
    });
    if (window.ResizeObserver) {
      new ResizeObserver(function () { self.onResize(); }).observe(track);
    } else {
      window.addEventListener('resize', function () { self.onResize(); });
    }
    if (this.autoplay > 0 && window.IntersectionObserver) {
      new IntersectionObserver(function (entries) {
        self.offscreen = !entries[entries.length - 1].isIntersecting;
        self.schedule();
      }).observe(this.root);
    }
    document.addEventListener('visibilitychange', function () { self.schedule(); });
  };

  /** تعداد اسلاید در دید (از --pb-ncar-spv همان نقطه‌ی شکست فعلی). */
  Carousel.prototype.perView = function () {
    var v = parseFloat(getComputedStyle(this.root).getPropertyValue('--pb-ncar-spv'));
    return v >= 1 ? Math.floor(v) : 1;
  };

  Carousel.prototype.measure = function () {
    this.max = Math.max(0, this.slides.length - this.perView());
    this.root.classList.toggle('is-static', this.max === 0);
    this.index = Math.min(this.index, this.max);
    this.update();
  };

  Carousel.prototype.onResize = function () {
    var w = this.track.clientWidth;
    if (w === this.lastWidth) return;
    var first = this.lastWidth < 0;
    this.lastWidth = w;
    this.measure();
    // ستون‌ها عوض شدند (چرخش گوشی، نقطه‌ی شکست): همان اسلاید را بی‌انیمیشن سر جایش نگه دار
    if (!first && w > 0) this.goTo(this.index, false);
  };

  /** فاصله‌ی شروع اسلاید i از شروع نمایشگر، در واحد scrollLeft (RTL منفی). */
  Carousel.prototype.offsetOf = function (i) {
    var tr = this.track.getBoundingClientRect();
    var sr = this.slides[i].getBoundingClientRect();
    var rtl = isRtl(this.track);
    var delta = rtl ? (tr.right - sr.right) : (sr.left - tr.left);
    return this.track.scrollLeft + (rtl ? -delta : delta);
  };

  Carousel.prototype.maxScroll = function () {
    var m = Math.max(0, this.track.scrollWidth - this.track.clientWidth);
    return isRtl(this.track) ? -m : m;
  };

  Carousel.prototype.clampScroll = function (x) {
    var m = this.maxScroll();
    return m < 0 ? Math.min(0, Math.max(m, x)) : Math.max(0, Math.min(m, x));
  };

  Carousel.prototype.indexFromScroll = function () {
    if (!this.slides.length) return 0;
    var pos = this.track.scrollLeft;
    var end = this.maxScroll();
    if (Math.abs(end) > 1 && Math.abs(pos - end) <= 1) return this.max;
    var best = 0;
    var bestDist = Infinity;
    for (var i = 0; i <= this.max; i++) {
      var d = Math.abs(this.offsetOf(i) - pos);
      if (d < bestDist) { bestDist = d; best = i; }
    }
    return best;
  };

  /**
   * @param {number} i
   * @param {boolean} animate
   */
  Carousel.prototype.goTo = function (i, animate) {
    if (!this.slides.length) return;
    this.index = Math.max(0, Math.min(this.max, i));
    this.update();
    this.scrollTo(this.clampScroll(this.offsetOf(this.index)), animate);
  };

  Carousel.prototype.next = function () {
    if (this.max === 0) return;
    this.goTo(this.index >= this.max ? (this.loop ? 0 : this.max) : Math.min(this.max, this.index + this.step), true);
  };

  Carousel.prototype.prev = function () {
    if (this.max === 0) return;
    this.goTo(this.index <= 0 ? (this.loop ? this.max : 0) : Math.max(0, this.index - this.step), true);
  };

  Carousel.prototype.cancelAnim = function () {
    if (!this.frame) return;
    cancelAnimationFrame(this.frame);
    this.frame = 0;
    this.track.classList.remove('is-animating');
  };

  /** اسکرول نرم با مدت «سرعت انتقال» (scrollTo({behavior:'smooth'}) مدت قابل‌تنظیم ندارد). */
  Carousel.prototype.scrollTo = function (target, animate) {
    var self = this;
    var track = this.track;
    this.cancelAnim();
    var start = track.scrollLeft;
    var dist = target - start;
    if (Math.abs(dist) < 1) return;
    track.classList.add('is-animating');
    if (!animate || this.speed <= 0 || reducedMotion()) {
      track.scrollLeft = target;
      this.frame = requestAnimationFrame(function () { self.frame = 0; track.classList.remove('is-animating'); });
      return;
    }
    var t0 = 0;
    var duration = this.speed;
    var tick = function (now) {
      if (!t0) t0 = now;
      var p = Math.min(1, (now - t0) / duration);
      var e = p < 0.5 ? 4 * p * p * p : 1 - Math.pow(-2 * p + 2, 3) / 2;
      track.scrollLeft = start + dist * e;
      if (p < 1) { self.frame = requestAnimationFrame(tick); return; }
      self.frame = 0;
      track.classList.remove('is-animating');
    };
    this.frame = requestAnimationFrame(tick);
  };

  Carousel.prototype.update = function () {
    var self = this;
    this.dots.forEach(function (dot, k) {
      dot.hidden = k > self.max;
      if (k === self.index) dot.setAttribute('aria-current', 'true');
      else dot.removeAttribute('aria-current');
    });
    if (this.fracCurrent) this.fracCurrent.textContent = faDigits(this.index + 1);
    if (this.fracTotal) this.fracTotal.textContent = faDigits(this.max + 1);
    if (this.progressBar) this.progressBar.style.width = ((this.index + 1) / (this.max + 1) * 100).toFixed(3) + '%';
    if (this.prevBtn) this.prevBtn.disabled = !this.loop && this.index <= 0;
    if (this.nextBtn) this.nextBtn.disabled = !this.loop && this.index >= this.max;
  };

  Carousel.prototype.interacted = function () {
    if (this.pauseInteraction && this.autoplay > 0) {
      this.stopped = true;
      this.schedule();
    }
  };

  Carousel.prototype.schedule = function () {
    var self = this;
    clearTimeout(this.timer);
    this.timer = 0;
    if (this.autoplay <= 0 || this.max === 0 || this.stopped || this.held || this.focus || this.offscreen || document.hidden) return;
    if (this.pauseHover && this.hover) return;
    if (reducedMotion() || !this.root.isConnected) return;
    if (!this.loop && this.index >= this.max) return;
    this.timer = setTimeout(function () {
      self.next();
      self.schedule();
    }, this.autoplay);
  };

  Carousel.prototype.state = function () { return this.index; };
  Carousel.prototype.restore = function (i) {
    if (typeof i === 'number') { this.measure(); this.goTo(i, false); }
  };

  // ────────────────────────────── ثبت و API ──────────────────────────────
  var KINDS = [
    { sel: '[data-pb-ntabs]', key: 'tabs', Ctor: Tabs },
    { sel: '[data-pb-nacc]', key: 'acc', Ctor: Accordion },
    { sel: '[data-pb-ncar]', key: 'car', Ctor: Carousel }
  ];

  function ensure(el, kind) {
    if (!el.__pbNested) el.__pbNested = new kind.Ctor(el);
    return el.__pbNested;
  }
  function kindOf(el) {
    for (var i = 0; i < KINDS.length; i++) if (el.matches(KINDS[i].sel)) return KINDS[i];
    return null;
  }
  function each(root, fn) {
    root = root || document;
    KINDS.forEach(function (kind) {
      var list = toArray(root.querySelectorAll(kind.sel));
      if (root.matches && root.matches(kind.sel)) list.unshift(root);
      list.forEach(function (el) { fn(el, kind); });
    });
  }

  /** تب/آیتم/اسلایدی که el داخلش است (از بیرونی‌ترین به درونی‌ترین) باز شود. */
  function reveal(el) {
    var chain = [];
    for (var n = el; n && n.nodeType === 1; n = n.parentElement) chain.unshift(n);
    var changed = false;
    chain.forEach(function (node) {
      var cl = node.classList;
      var host;
      if (cl.contains('pb-ntabs__panel')) {
        host = node.parentElement && node.parentElement.parentElement;
        if (host && host.matches('[data-pb-ntabs]')) {
          var t = ensure(host, KINDS[0]);
          var ti = t.panels.indexOf(node);
          if (ti >= 0 && ti !== t.index) { t.select(ti, { reveal: true }); changed = true; }
        }
      } else if (cl.contains('pb-nacc__item')) {
        host = node.parentElement;
        if (host && host.matches('[data-pb-nacc]') && !node.open) {
          ensure(host, KINDS[1]).toggle(node, true, false);
          changed = true;
        }
      } else if (cl.contains('pb-ncar__slide')) {
        host = node.parentElement && node.parentElement.parentElement && node.parentElement.parentElement.parentElement;
        if (host && host.matches('[data-pb-ncar]')) {
          var c = ensure(host, KINDS[2]);
          var si = c.slides.indexOf(node);
          if (si >= 0) {
            c.measure();
            // اسلاید از قبل در دید است ⇒ تکان نخور
            var visible = si >= c.index && si < c.index + (c.slides.length - c.max);
            if (!visible) { c.goTo(si, false); changed = true; }
          }
        }
      }
    });
    return changed;
  }

  function revealHash() {
    var id = decodeURIComponent((location.hash || '').slice(1));
    if (!id) return;
    var target = document.getElementById(id);
    if (!target) return;
    // لینک مستقیم به خودِ عنوان تب
    if (target.classList.contains('pb-ntabs__tab')) {
      var host = target.parentElement && target.parentElement.parentElement;
      if (host && host.matches('[data-pb-ntabs]')) {
        var t = ensure(host, KINDS[0]);
        t.select(t.tabs.indexOf(target), { reveal: true });
      }
      return;
    }
    if (reveal(target)) requestAnimationFrame(function () { target.scrollIntoView({ block: 'start' }); });
  }

  window.pbNested = {
    /** همه‌ی ویجت‌های تودرتوی داخل root (و خودش) را راه بینداز. */
    init: function (root) { each(root, function (el, kind) { ensure(el, kind); }); },
    /** تب فعال/آیتم‌های باز/اسلاید فعلی همه‌ی نمونه‌های داخل root، بر اساس شناسه‌ی ویجت. */
    state: function (root) {
      var st = {};
      each(root, function (el, kind) {
        var wid = el.getAttribute('data-wid');
        if (wid && el.__pbNested) st[kind.key + ':' + wid] = el.__pbNested.state();
      });
      return st;
    },
    /** برگرداندن state() روی HTML تازه (بی‌انیمیشن). */
    restore: function (root, st) {
      if (!st) return;
      each(root, function (el, kind) {
        var wid = el.getAttribute('data-wid');
        var key = kind.key + ':' + wid;
        if (wid && Object.prototype.hasOwnProperty.call(st, key)) ensure(el, kind).restore(st[key]);
      });
    },
    reveal: reveal,
    /**
     * فقط کانواس ویرایشگر: پخش خودکار کاروسلی که el (المان انتخاب‌شده) داخلش است مکث کند تا اسلاید زیر
     * دست کاربر جابه‌جا نشود؛ بقیه‌ی کاروسل‌ها مثل سایت ادامه می‌دهند. el خالی ⇒ همه آزاد.
     */
    hold: function (el) {
      each(document, function (node, kind) {
        if (kind.key !== 'car' || !node.__pbNested) return;
        var c = node.__pbNested;
        var on = !!(el && node.contains(el));
        if (c.held === on) return;
        c.held = on;
        c.schedule();
      });
    }
  };

  if (window.pbOnScope) {
    window.pbOnScope(function (scan) {
      KINDS.forEach(function (kind) { toArray(scan(kind.sel)).forEach(function (el) { ensure(el, kind); }); });
    });
  } else if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () { window.pbNested.init(document); });
  } else {
    window.pbNested.init(document);
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', revealHash);
  else revealHash();
  window.addEventListener('hashchange', revealHash);
})();
