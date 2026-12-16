/* ═══ runtime ویجت «کاروسل رسانه» (media-carousel) آرت‌منتور — ۲۰۲۶-۱۲-۰۹، کد خودمان ═══
   رندرر PHP: modules/ArtMentor/Resources/views/widgets/media-carousel.blade.php (منطق: Support\MediaCarousel)؛
   CSS پایه: public/css/artmentor/media-carousel.css؛ لایت‌باکس: public/js/artmentor/lightbox.js.
   مصرف‌کننده‌ها: سایت و کانواس نسخه‌ی ۲ ویرایشگر (همان صفحه در iframe؛ canvas-frame.js بعد از هر رندر بخش
   pbInitScope و pbMediaCarousel.state/restore را صدا می‌زند تا اسلاید فعلی با هر ویرایش به اول برنگردد).

   رفتار (برچسب‌ها از پنل فارسی المنتور کاربر):
   - «پوسته»: چرخشی (چند اسلاید کنار هم)، نمایش اسلاید (یک اسلاید + نوار «تصاویر بند انگشتی‌ها»)، کاور جریان
     (اسلاید وسط رو‌به‌رو و بقیه چرخیده در عمق). «جلوه»: اسلاید، محو، مکعب.
   - بدون کپی اسلاید: هر اسلاید با transform خودش در «فاصله‌ی حلقوی» از موقعیت فعلی جا می‌گیرد ⇒ «حلقه بی نهایت»
     بی‌درز است، لایت‌باکس/فوکوس/خواندن صفحه‌خوان هر اسلاید را یک‌بار می‌بیند و مارک‌آپ سرور همان مارک‌آپ نهایی است.
   - کشیدن با لمس/قلم/موس (در کانواس ویرایشگر کشیدن با موس ویجت را جابه‌جا می‌کند، مثل خودِ المنتور ⇒ آن‌جا فقط
     پیکان/نقطه)، کلیدهای جهت با رعایت راست‌به‌چپ، «پخش خودکار» که با هاور/فوکوس مکث، با تعامل (اگر «مکث در تعامل»)
     قطع و بیرون از دید/تب پنهان/«کاهش حرکت» اجرا نمی‌شود.
   - مقدارهای ریسپانسیو (تعداد در هر مشاهده، تعداد پیمایش، فاصله، نسبت بندانگشتی) متغیر CSS هر نقطه‌ی شکست‌اند و
     با هر تغییر اندازه دوباره خوانده می‌شوند ⇒ همان @media سایت، بی‌منطق جدا برای دستگاه.
   - window.pbMediaCarousel: init(scope)، state(nodes)/restore(scope, state)، show(el, index). */
(function () {
  'use strict';
  if (window.pbMediaCarousel) return;

  var SEL = '[data-pb-mcar]';
  var FA = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];

  function toArray(list) { return Array.prototype.slice.call(list || []); }
  function faDigits(n) { return String(n).replace(/[0-9]/g, function (d) { return FA[+d]; }); }
  function mod(a, n) { return ((a % n) + n) % n; }
  function attr(el, k) { return el.getAttribute('data-' + k); }
  function reducedMotion() {
    return !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
  }
  function cssNum(el, name, def) {
    var v = parseFloat(getComputedStyle(el).getPropertyValue(name));
    return isFinite(v) ? v : def;
  }
  // کانواس نسخه‌ی ۲ (canvas-frame.js ‹ window.pbCanvasAgent)
  function inCanvas() { return !!window.pbCanvasAgent; }

  // منحنی «ease» خودِ CSS ‏(cubic-bezier(.25,.1,.25,1)) — حرکت با requestAnimationFrame است تا چرخش/عمق کاور جریان و
  // مکعب در هر فریم از همان موقعیت حساب شود.
  function bezier(x1, y1, x2, y2) {
    function A(a, b) { return 1 - 3 * b + 3 * a; }
    function B(a, b) { return 3 * b - 6 * a; }
    function C(a) { return 3 * a; }
    function at(t, a, b) { return ((A(a, b) * t + B(a, b)) * t + C(a)) * t; }
    function slope(t, a, b) { return 3 * A(a, b) * t * t + 2 * B(a, b) * t + C(a); }
    return function (x) {
      if (x <= 0) return 0;
      if (x >= 1) return 1;
      var t = x;
      for (var i = 0; i < 8; i++) {
        var s = slope(t, x1, x2);
        if (Math.abs(s) < 1e-6) break;
        t -= (at(t, x1, x2) - x) / s;
      }
      return at(t, y1, y2);
    };
  }
  var ease = bezier(0.25, 0.1, 0.25, 1);

  // ───────────────────────────── نوار اسلاید ─────────────────────────────
  /**
   * یک نوار اسلاید: اسلایدر اصلی یا نوار بندانگشتی‌ها.
   * @param {HTMLElement} vp  .pb-mcar__viewport
   * @param {{effect: string, centered: boolean, loop: boolean, speed: number, spvVar: string, gapVar: string,
   *          scrollVar: (string|null), ratioVar: (string|null), onChange: Function, onSettle: Function,
   *          onInteract: Function}} o
   */
  function Strip(vp, o) {
    this.vp = vp;
    this.o = o;
    this.track = vp.querySelector('.pb-mcar__track');
    this.slides = toArray(this.track ? this.track.children : []).filter(function (c) {
      return c.classList.contains('pb-mcar__slide');
    });
    this.n = this.slides.length;
    this.pos = 0;
    this.index = 0;
    this.anim = 0;
    this.dragged = 0;
    this.active = null;   // بندانگشتی‌ها: شماره‌ی اسلاید اصلی (کلاس is-active)
    var fx = o.effect;
    this.stack = fx === 'fade' || fx === 'cube';
    if (fx === 'coverflow' || fx === 'cube') {
      this.slides.forEach(function (s) {
        if (!s.querySelector(':scope > .pb-mcar__shade')) {
          var sh = document.createElement('span');
          sh.className = 'pb-mcar__shade';
          sh.setAttribute('aria-hidden', 'true');
          s.appendChild(sh);
        }
      });
    }
    this.measure();
    this.bindDrag();
  }

  /** اندازه‌ها و مقدارهای ریسپانسیو را از CSS همین لحظه می‌خواند. */
  Strip.prototype.measure = function () {
    var o = this.o;
    this.rtl = getComputedStyle(this.vp).direction === 'rtl';
    this.W = this.vp.clientWidth || 1;
    this.spv = this.stack ? 1 : Math.max(1, cssNum(this.vp, o.spvVar, 1));
    this.gap = this.stack ? 0 : Math.max(0, cssNum(this.vp, o.gapVar, 0));
    this.group = o.scrollVar ? Math.max(1, Math.round(cssNum(this.vp, o.scrollVar, 1))) : 1;
    this.w = Math.max(1, (this.W - (this.spv - 1) * this.gap) / this.spv);
    this.step = this.stack ? this.W : this.w + this.gap;
    this.centered = !!o.centered && !this.stack;
    // حلقه فقط وقتی بی‌درز است که هیچ اسلایدی هم‌زمان دو جا لازم نباشد
    this.loop = !!o.loop && this.n > 1 && (this.stack || this.n >= Math.ceil(this.spv) + 1);
    this.max = (this.centered || this.stack) ? this.n - 1 : Math.max(0, Math.ceil(this.n - this.spv - 1e-6));
    var w = this.w;
    this.slides.forEach(function (s) { s.style.width = w + 'px'; });
    if (o.ratioVar) {
      var r = cssNum(this.vp, o.ratioVar, 16 / 9);
      this.vp.style.height = (w / (r > 0 ? r : 16 / 9)) + 'px';
    }
    if (!this.loop && this.index > this.max) { this.index = this.max; this.pos = this.max; }
  };

  /** چیزی برای جابه‌جایی نیست (همه‌ی اسلایدها جا شده‌اند) ⇒ پیکان/صفحه‌گذاری پنهان. */
  Strip.prototype.locked = function () {
    return this.n < 2 || (!this.loop && this.max <= 0);
  };

  /** نقطه‌های توقف (هر «صفحه»ی صفحه‌گذاری). @returns {number[]} */
  Strip.prototype.snaps = function () {
    var s = [], g = this.group, i;
    if (this.loop) {
      for (i = 0; i < this.n; i += g) s.push(i);
      return s;
    }
    for (i = 0; i < this.max; i += g) s.push(i);
    s.push(this.max);
    return s;
  };

  /** شماره‌ی واقعی اسلاید فعلی (۰…n-1). */
  Strip.prototype.real = function () {
    return this.loop ? mod(Math.round(this.index), this.n) : Math.round(this.index);
  };

  /** شماره‌ی صفحه‌ی فعلی در snaps(). */
  Strip.prototype.page = function () {
    var s = this.snaps(), r = this.real(), p = 0;
    for (var i = 0; i < s.length; i++) if (s[i] <= r + 1e-6) p = i;
    return p;
  };

  /** فاصله‌ی اسلاید i از موقعیت فعلی (به واحد اسلاید)، در حلقه کوتاه‌ترین فاصله‌ی حلقوی. */
  Strip.prototype.offset = function (i) {
    var d = i - this.pos;
    if (!this.loop) return d;
    var lo = (this.centered || this.stack) ? -this.n / 2 : -1;
    return mod(d - lo, this.n) + lo;
  };

  /** جای هر اسلاید را از this.pos می‌نویسد. */
  Strip.prototype.render = function () {
    var self = this, fx = this.o.effect, sign = this.rtl ? -1 : 1;
    var base = this.centered ? (this.W - this.w) / 2 : 0;
    var half = (this.spv + 1) / 2;
    var cur = this.active !== null ? this.active : this.real();
    this.slides.forEach(function (el, i) {
      var d = self.offset(i), ad = Math.abs(d);
      var t = '', z = '', op = '', vis, shade = null, grad = '';
      if (fx === 'fade') {
        vis = ad < 1;
        op = String(Math.max(0, 1 - ad));
        z = ad < 0.5 ? '2' : '1';
      } else if (fx === 'cube') {
        vis = ad < 1;
        // هر وجه دور محور وسط مکعب (نصف عرض پشت صفحه) می‌چرخد
        el.style.transformOrigin = '50% 50% ' + (-self.W / 2) + 'px';
        t = 'rotateY(' + (sign * d * 90) + 'deg)';
        z = ad < 0.5 ? '2' : '1';
        shade = Math.min(1, ad);
      } else {
        var x = base + d * self.step;
        t = 'translate3d(' + (sign * x) + 'px,0,0)';
        vis = self.centered ? ad < half : (d > -1 && d < self.spv);
        if (fx === 'coverflow') {
          // اسلاید کناری رو به اسلاید وسط می‌چرخد و عقب می‌رود؛ لبه‌ی نزدیک به وسط سایه می‌گیرد
          var m = -d * self.step / self.w;
          t += ' translateZ(' + (-100 * Math.abs(m)) + 'px) rotateY(' + (sign * 50 * m) + 'deg)';
          z = String(Math.max(0, self.n - Math.abs(Math.round(m))));
          shade = Math.min(1, Math.abs(m));
          grad = (sign * d < 0) ? 'to left' : 'to right';
        }
      }
      el.style.transform = t;
      el.style.opacity = op;
      el.style.zIndex = z;
      el.style.visibility = vis ? '' : 'hidden';
      if (shade !== null) {
        var sh = el.querySelector(':scope > .pb-mcar__shade');
        if (sh) {
          sh.style.opacity = String(shade);
          sh.style.backgroundImage = grad ? 'linear-gradient(' + grad + ',rgba(0,0,0,.5),rgba(0,0,0,0))' : '';
        }
      }
      // فقط اسلایدهای دیده‌شده در ترتیب Tab و برای صفحه‌خوان
      var hidden = !vis || (self.stack && ad >= 0.5);
      if (el.inert !== hidden) el.inert = hidden;
      if (hidden) el.setAttribute('aria-hidden', 'true'); else el.removeAttribute('aria-hidden');
      el.classList.toggle('is-active', i === cur);
    });
  };

  Strip.prototype.stop = function () {
    if (this.anim) cancelAnimationFrame(this.anim);
    this.anim = 0;
  };

  /**
   * رفتن به اسلاید target (در حلقه هر عدد صحیح؛ اسلاید واقعی = باقی‌مانده‌ی تقسیم).
   * @param {number} target
   * @param {boolean} animate
   */
  Strip.prototype.goTo = function (target, animate) {
    if (!this.n) return;
    if (!this.loop) target = Math.max(0, Math.min(this.max, target));
    this.index = target;
    this.stop();
    var from = this.pos, self = this, dur = this.o.speed;
    if (!animate || from === target || dur <= 0 || reducedMotion()) {
      this.settle();
    } else {
      var t0 = 0;
      var tick = function (now) {
        if (!t0) t0 = now;
        var p = Math.min(1, (now - t0) / dur);
        self.pos = from + (target - from) * ease(p);
        self.render();
        if (p < 1) self.anim = requestAnimationFrame(tick);
        else { self.anim = 0; self.settle(); }
      };
      this.anim = requestAnimationFrame(tick);
      this.render();
    }
    if (this.o.onChange) this.o.onChange(this);
  };

  Strip.prototype.settle = function () {
    if (this.loop) this.index = mod(this.index, this.n);
    this.pos = this.index;
    this.render();
    if (this.o.onSettle) this.o.onSettle(this);
  };

  Strip.prototype.next = function () { this.goTo(this.index + this.group, true); };
  Strip.prototype.prev = function () { this.goTo(this.index - this.group, true); };

  /** صفحه‌ی k صفحه‌گذاری. */
  Strip.prototype.goToPage = function (k) {
    var s = this.snaps();
    if (k < 0 || k >= s.length) return;
    this.goTo(this.loop ? this.index + (s[k] - this.real()) : s[k], true);
  };

  /** رفتن به اسلاید واقعی i از کوتاه‌ترین راه (همگام‌سازی بندانگشتی‌ها). */
  Strip.prototype.goToReal = function (i, animate) {
    if (!this.loop) { this.goTo(i, animate); return; }
    var delta = mod(i - this.real() + this.n / 2, this.n) - this.n / 2;
    this.goTo(this.index + Math.round(delta), animate);
  };

  /** کشیدن با لمس/قلم/موس (افقی؛ کشیدن عمودی اسکرول صفحه می‌ماند — touch-action: pan-y در CSS). */
  Strip.prototype.bindDrag = function () {
    var self = this, vp = this.vp, st = null;
    vp.addEventListener('pointerdown', function (e) {
      if (e.button !== 0 || self.locked()) return;
      if (e.pointerType === 'mouse' && inCanvas()) return;
      if (e.target instanceof Element && e.target.closest('.pb-mcar__arrow')) return;
      st = { id: e.pointerId, x: e.clientX, y: e.clientY, pos: self.pos, start: self.index, on: false, hist: [] };
    });
    vp.addEventListener('pointermove', function (e) {
      if (!st || e.pointerId !== st.id) return;
      var dx = e.clientX - st.x, dy = e.clientY - st.y;
      if (!st.on) {
        if (Math.abs(dx) < 6 && Math.abs(dy) < 6) return;
        if (Math.abs(dy) > Math.abs(dx)) { st = null; return; }
        st.on = true;
        self.stop();
        st.pos = self.pos;
        st.start = Math.round(self.index);
        st.x = e.clientX;
        dx = 0;
        try { vp.setPointerCapture(e.pointerId); } catch (_) { /* قلم/لمسِ تمام‌شده */ }
        vp.classList.add('is-dragging');
        if (self.o.onInteract) self.o.onInteract();
      }
      e.preventDefault();
      var p = st.pos - (self.rtl ? -dx : dx) / self.step;
      if (!self.loop) {
        if (p < 0) p /= 3;
        else if (p > self.max) p = self.max + (p - self.max) / 3;
      }
      self.pos = p;
      self.render();
      st.hist.push({ x: e.clientX, t: e.timeStamp });
      if (st.hist.length > 6) st.hist.shift();
    });
    var end = function (e) {
      if (!st || e.pointerId !== st.id) return;
      var s = st;
      st = null;
      if (!s.on) return;
      vp.classList.remove('is-dragging');
      self.dragged = Date.now();
      var h = s.hist, v = 0;
      if (h.length > 1) {
        var a = h[0], b = h[h.length - 1];
        if (e.timeStamp - b.t < 120) v = (b.x - a.x) / Math.max(1, b.t - a.t);
      }
      var fwdV = -(self.rtl ? -v : v);           // سرعت رو به جلو (px/ms)
      var moved = self.pos - s.pos;              // جابه‌جایی رو به جلو (اسلاید)
      var g = self.group, target = s.start;
      if (Math.abs(moved) > 0.5 || (Math.abs(fwdV) > 0.3 && Math.abs(moved) > 0.02)) {
        var fwd = Math.abs(fwdV) > 0.3 ? fwdV > 0 : moved > 0;
        var steps = Math.max(1, Math.round(Math.abs(moved) / g));
        target = s.start + (fwd ? 1 : -1) * steps * g;
      }
      self.goTo(target, true);
    };
    vp.addEventListener('pointerup', end);
    vp.addEventListener('pointercancel', end);
    // بعد از کشیدن، کلیکِ رها کردن لینک/لایت‌باکس را باز نکند
    vp.addEventListener('click', function (e) {
      if (self.dragged && Date.now() - self.dragged < 400) { e.preventDefault(); e.stopPropagation(); }
    }, true);
    vp.addEventListener('dragstart', function (e) { e.preventDefault(); });
  };

  // ───────────────────────────── ویجت ─────────────────────────────
  /** @param {HTMLElement} root  عنصر [data-pb-mcar] */
  function Carousel(root) {
    this.root = root;
    var skin = attr(root, 'skin') || 'carousel';
    var fx = skin === 'coverflow' ? 'coverflow' : (attr(root, 'effect') || 'slide');
    var speed = parseInt(attr(root, 'speed'), 10);
    this.speed = isNaN(speed) ? 500 : Math.max(0, speed);
    this.autoplay = attr(root, 'autoplay') === '1';
    var delay = parseInt(attr(root, 'delay'), 10);
    this.delay = isNaN(delay) ? 5000 : Math.max(300, delay);
    this.pauseHover = attr(root, 'pause-hover') === '1';
    this.stopOnInteract = attr(root, 'pause-interaction') === '1';
    this.hover = false;
    this.focus = false;
    this.stopped = false;
    this.visible = true;
    this.lightbox = false;
    this.timer = 0;
    var self = this, loop = attr(root, 'loop') === '1';

    var mainVp = root.querySelector(':scope > .pb-mcar__main > .pb-mcar__viewport');
    this.main = new Strip(mainVp, {
      effect: fx,
      centered: fx === 'coverflow',
      loop: loop,
      speed: this.speed,
      spvVar: '--mc-spv',
      gapVar: '--mc-gap',
      scrollVar: '--mc-scroll',
      ratioVar: null,
      onChange: function () { self.update(); },
      onSettle: function () { self.schedule(); },
      onInteract: function () { self.interacted(); }
    });

    var thumbsVp = root.querySelector(':scope > .pb-mcar__thumbs > .pb-mcar__viewport');
    if (thumbsVp) {
      this.thumbs = new Strip(thumbsVp, {
        effect: 'slide',
        centered: attr(root, 'thumbs-centered') === '1',
        loop: loop,
        speed: this.speed,
        spvVar: '--mc-tspv',
        gapVar: '--mc-tgap',
        scrollVar: null,
        ratioVar: '--mc-tratio',
        onChange: null,
        onSettle: null,
        onInteract: function () { self.interacted(); }
      });
      thumbsVp.addEventListener('click', function (e) {
        var s = e.target instanceof Element ? e.target.closest('.pb-mcar__slide') : null;
        var i = s ? self.thumbs.slides.indexOf(s) : -1;
        if (i < 0) return;
        e.preventDefault();
        self.interacted();
        self.main.goToReal(i, true);
      });
    }

    this.prevBtn = root.querySelector(':scope > .pb-mcar__main > .pb-mcar__viewport > .pb-mcar__arrow--prev');
    this.nextBtn = root.querySelector(':scope > .pb-mcar__main > .pb-mcar__viewport > .pb-mcar__arrow--next');
    this.pag = root.querySelector(':scope > .pb-mcar__main > .pb-mcar__pagination');
    this.pagType = this.pag ? (attr(this.pag, 'type') || 'bullets') : '';
    this.live = mainVp.querySelector(':scope > .pb-mcar__track');

    this.bind();
    this.main.render();
    if (this.thumbs) this.thumbs.render();
    this.update();
    root.classList.add('is-ready');
    this.schedule();
  }

  Carousel.prototype.bind = function () {
    var self = this, root = this.root;
    if (this.prevBtn) this.prevBtn.addEventListener('click', function () { self.interacted(); self.main.prev(); });
    if (this.nextBtn) this.nextBtn.addEventListener('click', function () { self.interacted(); self.main.next(); });
    root.addEventListener('keydown', function (e) {
      if (e.altKey || e.ctrlKey || e.metaKey || e.shiftKey) return;
      var t = e.target;
      if (t instanceof Element && t.closest('input, textarea, select, [contenteditable]')) return;
      var fwd = self.main.rtl ? 'ArrowLeft' : 'ArrowRight', back = self.main.rtl ? 'ArrowRight' : 'ArrowLeft';
      if (e.key !== fwd && e.key !== back) return;
      e.preventDefault();
      self.interacted();
      if (e.key === fwd) self.main.next(); else self.main.prev();
    });
    root.addEventListener('mouseenter', function () { self.hover = true; self.schedule(); });
    root.addEventListener('mouseleave', function () { self.hover = false; self.schedule(); });
    root.addEventListener('focusin', function () { self.focus = true; self.schedule(); });
    root.addEventListener('focusout', function (e) {
      if (!root.contains(e.relatedTarget)) { self.focus = false; self.schedule(); }
    });
    // لایت‌باکس: تصویرِ «فایل رسانه» و هر اسلاید ویدیو؛ گروه = همه‌ی اسلایدهای همین ویجت به ترتیب خودشان
    root.addEventListener('click', function (e) {
      var a = e.target instanceof Element ? e.target.closest('[data-pb-mlb]') : null;
      // (کانواس لینک‌ها را در فاز capture بی‌اثر می‌کند ⇒ defaultPrevented این‌جا ملاک نیست؛ کلیکِ بعد از کشیدن
      // پیش‌تر در خودِ نوار متوقف شده است)
      if (!a || !root.contains(a)) return;
      if (!window.pbLightbox) return; // بی‌اسکریپت لایت‌باکس ⇒ همان لینک (تصویر/صفحه‌ی ویدیو)
      e.preventDefault();
      var links = toArray(root.querySelectorAll(':scope > .pb-mcar__main [data-pb-mlb]'));
      var items = links.map(function (l) {
        return {
          type: attr(l, 'lb-type') || 'image',
          src: l.getAttribute('href') || '',
          embed: attr(l, 'lb-embed') || '',
          file: attr(l, 'lb-file') || '',
          caption: attr(l, 'lb-caption') || '',
          alt: (l.querySelector('img') || {}).alt || ''
        };
      });
      self.lightbox = true;
      self.schedule();
      window.pbLightbox.open(items, Math.max(0, links.indexOf(a)), {
        from: root,
        opener: a,
        onClose: function () { self.lightbox = false; self.schedule(); }
      });
    });
    document.addEventListener('visibilitychange', function () { self.schedule(); });
    if ('IntersectionObserver' in window) {
      new IntersectionObserver(function (entries) {
        self.visible = entries[entries.length - 1].isIntersecting;
        self.schedule();
      }).observe(root);
    }
    var queued = false;
    var onResize = function () {
      if (queued) return;
      queued = true;
      requestAnimationFrame(function () {
        queued = false;
        self.main.measure();
        self.main.render();
        if (self.thumbs) { self.thumbs.measure(); self.thumbs.render(); }
        self.update();
      });
    };
    if ('ResizeObserver' in window) new ResizeObserver(onResize).observe(this.main.vp);
    else window.addEventListener('resize', onResize);
  };

  /** پیکان‌ها، صفحه‌گذاری، همگام‌سازی بندانگشتی‌ها و aria-live بعد از هر تغییر اسلاید. */
  Carousel.prototype.update = function () {
    var m = this.main, root = this.root;
    root.classList.toggle('is-locked', m.locked());
    if (this.prevBtn) this.prevBtn.disabled = !m.loop && m.index <= 0;
    if (this.nextBtn) this.nextBtn.disabled = !m.loop && m.index >= m.max;
    if (this.thumbs) {
      // بندانگشتیِ فعال همیشه اسلاید اصلی است، حتی وقتی نوار بی‌حلقه به انتهایش چسبیده
      this.thumbs.active = m.real();
      this.thumbs.goToReal(m.real(), true);
    }
    this.paginate();
    if (this.live) this.live.setAttribute('aria-live', this.running() ? 'off' : 'polite');
  };

  Carousel.prototype.paginate = function () {
    var box = this.pag, m = this.main;
    if (!box) return;
    var snaps = m.snaps(), p = m.page(), self = this;
    if (this.pagType === 'bullets') {
      if (box.children.length !== snaps.length) {
        box.textContent = '';
        snaps.forEach(function (s, k) {
          var b = document.createElement('button');
          b.type = 'button';
          b.className = 'pb-mcar__dot';
          b.setAttribute('aria-label', 'رفتن به اسلاید ' + faDigits(k + 1));
          b.addEventListener('click', function () { self.interacted(); self.main.goToPage(k); });
          box.appendChild(b);
        });
      }
      toArray(box.children).forEach(function (b, k) {
        b.classList.toggle('is-active', k === p);
        b.setAttribute('aria-current', k === p ? 'true' : 'false');
      });
    } else if (this.pagType === 'fraction') {
      var cur = box.querySelector('.pb-mcar__frac-cur'), tot = box.querySelector('.pb-mcar__frac-total');
      if (!cur || !tot) {
        box.textContent = '';
        cur = document.createElement('span');
        cur.className = 'pb-mcar__frac-cur';
        tot = document.createElement('span');
        tot.className = 'pb-mcar__frac-total';
        box.append(cur, ' / ', tot);
      }
      cur.textContent = faDigits(p + 1);
      tot.textContent = faDigits(snaps.length);
    } else if (this.pagType === 'progressbar') {
      var fill = box.querySelector('.pb-mcar__progress-fill');
      if (!fill) {
        fill = document.createElement('span');
        fill.className = 'pb-mcar__progress-fill';
        box.appendChild(fill);
      }
      fill.style.transform = 'scaleX(' + ((p + 1) / Math.max(1, snaps.length)) + ')';
    }
  };

  Carousel.prototype.running = function () {
    return this.autoplay && !this.stopped && !reducedMotion() && !this.main.locked();
  };

  Carousel.prototype.interacted = function () {
    if (this.stopOnInteract) this.stopped = true;
    this.schedule();
  };

  /** نوبت بعدی پخش خودکار (از پایان حرکت شمرده می‌شود). */
  Carousel.prototype.schedule = function () {
    clearTimeout(this.timer);
    this.timer = 0;
    if (!this.running() || (this.pauseHover && this.hover) || this.focus || !this.visible || document.hidden || this.lightbox || this.main.anim) return;
    var self = this, m = this.main;
    this.timer = setTimeout(function () {
      self.timer = 0;
      if (!m.loop && m.index >= m.max) m.goTo(0, true); // بی‌حلقه: بعد از آخری به اولی برمی‌گردد
      else m.next();
    }, this.delay);
  };

  // ───────────────────────────── API ─────────────────────────────
  function init(root) {
    if (!root || root._pbMcar) return;
    try { root._pbMcar = new Carousel(root); } catch (e) { console.error('[pb-media-carousel]', e); }
  }
  function within(scope) {
    if (!scope || !scope.querySelectorAll) return [];
    var list = toArray(scope.querySelectorAll(SEL));
    if (scope.matches && scope.matches(SEL)) list.unshift(scope);
    return list;
  }

  window.pbMediaCarousel = {
    init: function (scope) { within(scope || document).forEach(init); },
    /**
     * کانواس: قبل از جایگزینی HTML یک بخش ⇒ اسلاید فعلی هر کاروسل (کلید = شناسه‌ی ویجت).
     * @param {Node[]|Element} nodes
     */
    state: function (nodes) {
      var st = null;
      (Array.isArray(nodes) ? nodes : [nodes]).forEach(function (n) {
        within(n).forEach(function (root) {
          if (!root._pbMcar) return;
          st = st || {};
          st[attr(root, 'wid')] = root._pbMcar.main.real();
        });
      });
      return st;
    },
    /** کانواس: همان اسلاید روی HTML تازه، بی‌انیمیشن. */
    restore: function (scope, st) {
      if (!st) return;
      within(scope).forEach(function (root) {
        var i = st[attr(root, 'wid')];
        init(root);
        if (root._pbMcar && typeof i === 'number') {
          root._pbMcar.main.goToReal(i, false);
          root._pbMcar.update();
        }
      });
    },
    /** کانواس: نشان دادن اسلاید i (ویرایش همان «مورد» در پنل). */
    show: function (el, i) {
      var root = el && el.closest ? (el.matches(SEL) ? el : el.querySelector(SEL)) : null;
      if (!root) return false;
      init(root);
      if (!root._pbMcar) return false;
      root._pbMcar.main.goToReal(i, true);
      return true;
    }
  };

  if (window.pbOnScope) {
    window.pbOnScope(function (scan) { toArray(scan(SEL)).forEach(init); });
  } else if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () { window.pbMediaCarousel.init(document); });
  } else {
    window.pbMediaCarousel.init(document);
  }
})();
