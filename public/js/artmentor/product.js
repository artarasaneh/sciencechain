/* ═══ runtime ویجت‌های «محصول» آرت‌منتور (قالب تک‌محصول، ۲۰۲۶-۱۲-۰۸) ═══
   رندررها: modules/ArtMentor/Resources/views/widgets/product-*.blade.php و _product-variations.blade.php
   CSS: public/css/artmentor/product.css. اولین ویجت محصولِ هر صفحه این فایل را با defer می‌آورد؛ در کانواس ویرایشگر
   (iframe همان صفحه) بعد از هر بازرندر بخش، pbInitScope(بخش) دوباره صدا زده می‌شود ⇒ هر بخش تازه راه می‌افتد.
   کد از خودمان؛ بدون وابستگی.

   - Gallery: تصویر قبلی/بعدی، تصاویر کوچک، کیبورد (پیکان‌ها جهت‌آگاه: در RTL ← یعنی بعدی، Home/End)، سوایپ لمسی،
     زوم با موس (فقط دستگاه دارای hover و اشاره‌گر دقیق)، لایت‌باکس با <dialog> بومی (Esc، تله‌ی فوکوس، برگشت فوکوس)،
     و تصویر متغیر انتخاب‌شده.
   - Tabs: الگوی WAI-ARIA Tabs با فعال‌سازی خودکار و roving tabindex؛ پنل‌های بسته hidden="until-found" ⇒ جست‌وجوی
     مرورگر زبانه را باز می‌کند (beforematch). لینک #reviews زبانه‌ی دیدگاه‌ها را باز می‌کند.
   - Variations: هر تغییر ⇒ رویداد pb:product-variation {productId, variation|null}؛ قیمت، موجودی، شناسه‌ی کالا،
     دکمه‌ی سبد و سقف تعداد همین محصول به‌روز می‌شوند. */
(function () {
  'use strict';
  if (window.pbProductRuntime) return;
  window.pbProductRuntime = true;

  var FA = '۰۱۲۳۴۵۶۷۸۹';
  function fa(s) { return String(s).replace(/[0-9]/g, function (d) { return FA[+d]; }); }
  /** هم‌ارز App\Support\Price: صفحه‌ی فارسی ⇒ ارقام فارسی + «٬»، وگرنه 1,850,000 */
  var FA_PAGE = /^fa/i.test(document.documentElement.lang || 'fa');
  function money(n, cur) {
    var s = Math.round(Number(n || 0)).toString();
    s = FA_PAGE ? fa(s.replace(/\B(?=(\d{3})+(?!\d))/g, '٬')) : s.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    return s + (cur ? ' ' + cur : '');
  }
  function isRtl(el) { return getComputedStyle(el).direction === 'rtl'; }
  function toArray(list) { return Array.prototype.slice.call(list || []); }
  function reducedMotion() { return !!(window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches); }
  function svg(d) { return '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="' + d + '"/></svg>'; }
  /** «بعدی» برای یک کلید پیکان: در RTL پیکان چپ جلو می‌رود. 1 | -1 | 0 */
  function arrowStep(e, rtl) {
    if (e.key === 'ArrowLeft') return rtl ? 1 : -1;
    if (e.key === 'ArrowRight') return rtl ? -1 : 1;
    return 0;
  }

  /* ───────────────────────── لایت‌باکس (یکی برای کل صفحه) ───────────────────────── */
  var LB = null;
  function lightbox() {
    if (LB) return LB;
    var d = document.createElement('dialog');
    d.className = 'pb-pg-lb';
    d.setAttribute('aria-label', 'نمایش تصویر');
    d.innerHTML = '<span class="pb-pg-lb__count" aria-live="polite"></span>'
      + '<figure class="pb-pg-lb__fig"><img class="pb-pg-lb__img" alt=""></figure>'
      + '<button type="button" class="pb-pg-lb__btn pb-pg-lb__prev" aria-label="تصویر قبلی">' + svg('M9 6l6 6-6 6') + '</button>'
      + '<button type="button" class="pb-pg-lb__btn pb-pg-lb__next" aria-label="تصویر بعدی">' + svg('M15 6l-6 6 6 6') + '</button>'
      + '<button type="button" class="pb-pg-lb__btn pb-pg-lb__close" aria-label="بستن">' + svg('M6 6l12 12M18 6L6 18') + '</button>';
    document.body.appendChild(d);
    var img = d.querySelector('.pb-pg-lb__img');
    var count = d.querySelector('.pb-pg-lb__count');
    var state = { items: [], i: 0 };
    function show(i) {
      var n = state.items.length;
      state.i = (i + n) % n;
      var it = state.items[state.i];
      img.src = it.src;
      img.alt = it.alt;
      count.textContent = fa((state.i + 1) + ' / ' + n);
      d.querySelector('.pb-pg-lb__prev').hidden = n < 2;
      d.querySelector('.pb-pg-lb__next').hidden = n < 2;
    }
    d.querySelector('.pb-pg-lb__prev').addEventListener('click', function () { show(state.i - 1); });
    d.querySelector('.pb-pg-lb__next').addEventListener('click', function () { show(state.i + 1); });
    d.querySelector('.pb-pg-lb__close').addEventListener('click', function () { d.close(); });
    // کلیک روی پس‌زمینه (هر جا جز تصویر و دکمه‌ها) ⇒ بستن
    d.addEventListener('click', function (e) { if (e.target === d || e.target.classList.contains('pb-pg-lb__fig')) d.close(); });
    d.addEventListener('keydown', function (e) {
      var step = arrowStep(e, isRtl(d));
      if (step) { e.preventDefault(); show(state.i + step); }
    });
    swipe(d.querySelector('.pb-pg-lb__fig'), function (step) { show(state.i + step); });
    d.addEventListener('close', function () {
      document.documentElement.classList.remove('pb-lb-open');
      if (state.onClose) state.onClose(state.i);
    });
    LB = {
      open: function (items, i, onClose) {
        state.items = items;
        state.onClose = onClose;
        show(i);
        document.documentElement.classList.add('pb-lb-open');
        if (typeof d.showModal === 'function') d.showModal(); else d.setAttribute('open', '');
        d.querySelector('.pb-pg-lb__close').focus();
      }
    };
    return LB;
  }

  /** سوایپ افقی لمسی/قلم روی el ⇒ cb(1 = بعدی | -1 = قبلی). برمی‌گرداند: آیا آخرین اشاره سوایپ بود؟ */
  function swipe(el, cb) {
    var x0 = null, y0 = 0, swiped = false;
    el.addEventListener('pointerdown', function (e) {
      if (e.pointerType === 'mouse') return;
      x0 = e.clientX; y0 = e.clientY; swiped = false;
    });
    el.addEventListener('pointerup', function (e) {
      if (x0 === null) return;
      var dx = e.clientX - x0, dy = e.clientY - y0;
      x0 = null;
      if (Math.abs(dx) > 40 && Math.abs(dx) > Math.abs(dy) * 1.5) {
        swiped = true;
        // RTL: کشیدن به راست تصویر بعدی (که از چپ می‌آید) را می‌آورد
        cb((dx > 0) === isRtl(el) ? 1 : -1);
      }
    });
    el.addEventListener('pointercancel', function () { x0 = null; });
    return function () { var s = swiped; swiped = false; return s; };
  }

  /* ───────────────────────── گالری ───────────────────────── */
  function Gallery(root) {
    var stage = root.querySelector('.pb-pg__stage');
    var slides = toArray(root.querySelectorAll('.pb-pg__slide'));
    var thumbs = toArray(root.querySelectorAll('[data-pb-pg-thumb]'));
    var thumbBox = root.querySelector('.pb-pg__thumbs');
    var current = 0;
    if (!stage || !slides.length) return;
    var first = slides[0].querySelector('.pb-pg__img');
    var original = first ? { src: first.getAttribute('src'), srcset: first.getAttribute('srcset'), href: slides[0].querySelector('a').getAttribute('href') } : null;

    function go(i, focusThumb) {
      var n = slides.length;
      i = (i + n) % n;
      slides.forEach(function (s, k) {
        var on = k === i;
        s.classList.toggle('is-active', on);
        if (on) s.removeAttribute('aria-hidden'); else s.setAttribute('aria-hidden', 'true');
        var a = s.querySelector('a');
        if (a) { if (on) a.removeAttribute('tabindex'); else a.setAttribute('tabindex', '-1'); }
      });
      thumbs.forEach(function (t, k) {
        t.classList.toggle('is-active', k === i);
        if (k === i) t.setAttribute('aria-current', 'true'); else t.removeAttribute('aria-current');
      });
      current = i;
      // تصویر کوچک فعال را داخل نوار خودش در دید بیاور (بدون اسکرول صفحه)
      var t = thumbs[i];
      if (t && thumbBox) {
        var side = thumbBox.scrollHeight > thumbBox.clientHeight + 1 && thumbBox.scrollWidth <= thumbBox.clientWidth + 1;
        var box = thumbBox.getBoundingClientRect(), r = t.getBoundingClientRect();
        if (side) {
          if (r.top < box.top || r.bottom > box.bottom) thumbBox.scrollTop += r.top - box.top - (box.height - r.height) / 2;
        } else if (r.left < box.left || r.right > box.right) {
          thumbBox.scrollLeft += r.left - box.left - (box.width - r.width) / 2;
        }
        if (focusThumb) t.focus();
      }
    }

    var prev = root.querySelector('[data-pb-pg-prev]');
    var next = root.querySelector('[data-pb-pg-next]');
    if (prev) prev.addEventListener('click', function () { go(current - 1); });
    if (next) next.addEventListener('click', function () { go(current + 1); });
    thumbs.forEach(function (t, k) { t.addEventListener('click', function () { go(k); }); });
    root.addEventListener('keydown', function (e) {
      if (!e.target.closest('.pb-pg__stage, .pb-pg__thumbs')) return;
      var onThumb = !!e.target.closest('[data-pb-pg-thumb]');
      var step = arrowStep(e, isRtl(root));
      if (!step && (e.key === 'ArrowDown' || e.key === 'ArrowUp') && root.classList.contains('pb-pg--thumbs-side') && onThumb) step = e.key === 'ArrowDown' ? 1 : -1;
      if (step) { e.preventDefault(); go(current + step, onThumb); }
      else if (e.key === 'Home') { e.preventDefault(); go(0, onThumb); }
      else if (e.key === 'End') { e.preventDefault(); go(slides.length - 1, onThumb); }
    });
    var wasSwipe = swipe(stage, function (step) { go(current + step); });

    // زوم با موس (۲۰۲۶-۱۲-۰۸): لایه‌ی .pb-pg__zoom با تصویر اصلی (href لینک)، روی محتوای واقعی تصویر (contain ⇒ بدون
    // نوارهای خالی). بزرگ‌نمایی = اندازه‌ی واقعی تصویر ÷ اندازه‌ی نمایش، حداکثر ۲٫۵؛ تصویری که از قاب بزرگ‌تر نیست
    // (کمتر از ۱٫۳۵ برابر) زوم نمی‌شود — قبلاً نسخه‌ی کوچک دو برابر می‌شد و تار و «بریده» دیده می‌شد.
    var canHover = window.matchMedia && matchMedia('(hover: hover) and (pointer: fine)').matches;
    var zoomEl = stage.querySelector('.pb-pg__zoom');
    if (zoomEl && root.getAttribute('data-pbpg-zoom') === '1' && canHover && !reducedMotion()) {
      var natural = {}; // href ⇒ {w,h} | 'loading'
      function full(i) {
        var a = slides[i] && slides[i].querySelector('a');
        return a ? a.getAttribute('href') : '';
      }
      function measure(src, done) {
        if (!src) return;
        var n = natural[src];
        if (n && n !== 'loading') { done(n); return; }
        if (n === 'loading') return;
        natural[src] = 'loading';
        var im = new Image();
        im.onload = function () { natural[src] = { w: im.naturalWidth, h: im.naturalHeight }; done(natural[src]); };
        im.onerror = function () { natural[src] = { w: 0, h: 0 }; };
        im.src = src;
      }
      /** جعبه‌ی محتوای واقعی تصویر فعال (با object-fit) نسبت به stage */
      function box(n) {
        var img = slides[current].querySelector('.pb-pg__img');
        if (!img) return null;
        var r = img.getBoundingClientRect(), sr = stage.getBoundingClientRect();
        var fit = getComputedStyle(img).objectFit;
        var w = r.width, h = r.height;
        if (fit === 'contain' && n.w && n.h) {
          var k = Math.min(r.width / n.w, r.height / n.h);
          w = n.w * k; h = n.h * k;
        }
        return { x: r.left - sr.left + (r.width - w) / 2, y: r.top - sr.top + (r.height - h) / 2, w: w, h: h, cover: fit !== 'contain' };
      }
      function off() { stage.classList.remove('is-zooming'); }
      function update(e) {
        var src = full(current);
        var n = natural[src];
        if (!n || n === 'loading') { measure(src, function () { stage.classList.toggle('can-zoom', true); }); off(); return; }
        var b = box(n);
        if (!b || !n.w) { off(); return; }
        // cs = مقیاس نمایش فعلی تصویر (cover بزرگ‌تر از قاب است)؛ f = بزرگ‌نمایی نسبت به آن، تا اندازه‌ی واقعی
        var cs = b.cover ? Math.max(b.w / n.w, b.h / n.h) : b.w / n.w;
        var f = Math.min(2.5, 1 / cs);
        stage.classList.toggle('can-zoom', f >= 1.35);
        if (f < 1.35 || e.pointerType !== 'mouse' || !e.target.closest('.pb-pg__link')) { off(); return; }
        var sr = stage.getBoundingClientRect();
        var px = (e.clientX - sr.left - b.x) / b.w, py = (e.clientY - sr.top - b.y) / b.h;
        if (px < 0 || py < 0 || px > 1 || py > 1) { off(); return; }
        zoomEl.style.left = b.x + 'px'; zoomEl.style.top = b.y + 'px';
        zoomEl.style.width = b.w + 'px'; zoomEl.style.height = b.h + 'px';
        zoomEl.style.backgroundImage = 'url("' + src.replace(/"/g, '%22') + '")';
        zoomEl.style.backgroundSize = (n.w * cs * f) + 'px ' + (n.h * cs * f) + 'px';
        zoomEl.style.backgroundPosition = (px * 100) + '% ' + (py * 100) + '%';
        stage.classList.add('is-zooming');
      }
      stage.addEventListener('pointerenter', function () { measure(full(current), function () {}); });
      stage.addEventListener('pointermove', update);
      stage.addEventListener('pointerleave', off);
    }

    // لایت‌باکس
    stage.addEventListener('click', function (e) {
      var a = e.target.closest('[data-pb-pg-open]');
      if (!a) return;
      if (wasSwipe()) { e.preventDefault(); return; }
      if (root.getAttribute('data-pbpg-lightbox') !== '1') return;
      e.preventDefault();
      stage.classList.remove('is-zooming');
      var items = slides.map(function (s) {
        var link = s.querySelector('a'), img = s.querySelector('img');
        return { src: link.getAttribute('href'), alt: img ? img.getAttribute('alt') : '' };
      });
      lightbox().open(items, current, function (i) { go(i); });
    });

    // تصویر متغیر انتخاب‌شده
    document.addEventListener('pb:product-variation', function (e) {
      var d = e.detail || {};
      if (String(d.productId) !== root.getAttribute('data-product-id') || !original) return;
      var v = d.variation;
      var src = v && v.images && v.images[0];
      var img = slides[0].querySelector('.pb-pg__img'), link = slides[0].querySelector('a');
      if (!src) {
        img.setAttribute('src', original.src);
        if (original.srcset) img.setAttribute('srcset', original.srcset);
        link.setAttribute('href', original.href);
        if (!v) go(0);
        return;
      }
      var idx = slides.findIndex(function (s) { return s.querySelector('a').getAttribute('href') === src; });
      if (idx >= 0) { go(idx); return; }
      img.removeAttribute('srcset');
      img.setAttribute('src', src);
      link.setAttribute('href', src);
      go(0);
    });
  }

  /* ───────────────────────── زبانه‌ها ─────────────────────────
     دسکتاپ: WAI-ARIA Tabs. موبایل با «آکاردئون» (.pb-pt--acc، زیر ۷۶۸px): سرتیترهای [data-pb-acc] هر بخش را
     جدا باز/بسته می‌کنند و پنل‌ها نقش region می‌گیرند. انتخاب بین دو حالت هم‌گام می‌ماند: زبانه‌ی انتخاب‌شده
     در موبایل باز است و آخرین بخشِ بازشده در دسکتاپ زبانه‌ی انتخاب‌شده می‌شود. */
  function Tabs(root) {
    var list = root.querySelector('[role="tablist"]');
    if (!list) return;
    var tabs = toArray(list.querySelectorAll('[role="tab"]'));
    var accs = toArray(root.querySelectorAll('[data-pb-acc]'));
    var mq = accs.length && window.matchMedia ? window.matchMedia('(max-width: 767px)') : null;
    function panelOf(el) { return document.getElementById(el.getAttribute('aria-controls')); }
    function keyOf(el) { return el.getAttribute('data-pb-tab') || el.getAttribute('data-pb-acc'); }
    function accOf(key) { return accs.find(function (b) { return b.getAttribute('data-pb-acc') === key; }) || null; }
    function tabOf(key) { return tabs.find(function (t) { return t.getAttribute('data-pb-tab') === key; }) || null; }
    function isAcc() { return !!(mq && mq.matches); }
    function show(p, on) { if (!p) return; if (on) p.removeAttribute('hidden'); else p.setAttribute('hidden', 'until-found'); }
    function mark(tab) {
      tabs.forEach(function (t) {
        var on = t === tab;
        t.setAttribute('aria-selected', on ? 'true' : 'false');
        t.tabIndex = on ? 0 : -1;
      });
    }
    function select(tab, focus) {
      mark(tab);
      tabs.forEach(function (t) { show(panelOf(t), t === tab); });
      accs.forEach(function (b) { b.setAttribute('aria-expanded', keyOf(b) === keyOf(tab) ? 'true' : 'false'); });
      if (focus) tab.focus();
    }
    function setOpen(b, open) {
      b.setAttribute('aria-expanded', open ? 'true' : 'false');
      show(panelOf(b), open);
      if (open) { var t = tabOf(keyOf(b)); if (t) mark(t); }
    }
    function current() { return tabs.find(function (t) { return t.getAttribute('aria-selected') === 'true'; }) || tabs[0]; }
    function applyMode() {
      var acc = isAcc();
      tabs.forEach(function (t) {
        var p = panelOf(t), b = accOf(keyOf(t));
        if (!p) return;
        if (acc && b) { p.setAttribute('role', 'region'); p.setAttribute('aria-labelledby', b.id); p.removeAttribute('tabindex'); }
        else { p.setAttribute('role', 'tabpanel'); p.setAttribute('aria-labelledby', t.id); p.tabIndex = 0; }
      });
      if (acc) accs.forEach(function (b) { show(panelOf(b), b.getAttribute('aria-expanded') === 'true'); });
      else select(current(), false);
    }
    tabs.forEach(function (t) {
      t.addEventListener('click', function () { select(t, false); });
      var p = panelOf(t);
      // جست‌وجوی مرورگر (Ctrl+F) متنی را در پنل بسته پیدا کرد ⇒ همان زبانه/بخش
      if (p) p.addEventListener('beforematch', function () {
        var b = accOf(keyOf(t));
        if (isAcc() && b) setOpen(b, true); else select(t, false);
      });
    });
    accs.forEach(function (b) {
      b.addEventListener('click', function () { setOpen(b, b.getAttribute('aria-expanded') !== 'true'); });
    });
    list.addEventListener('keydown', function (e) {
      var i = tabs.indexOf(document.activeElement);
      if (i < 0) return;
      var step = arrowStep(e, isRtl(root)), to = -1;
      if (step) to = (i + step + tabs.length) % tabs.length;
      else if (e.key === 'Home') to = 0;
      else if (e.key === 'End') to = tabs.length - 1;
      if (to >= 0) { e.preventDefault(); select(tabs[to], true); }
    });
    if (mq) {
      applyMode();
      if (mq.addEventListener) mq.addEventListener('change', applyMode); else if (mq.addListener) mq.addListener(applyMode);
    }
    /** باز کردن یک بخش با کلید (لینک #reviews)؛ عنصری که باید فوکوس/اسکرول شود برمی‌گردد */
    root.pbSelectTab = function (key) {
      var b = accOf(key);
      if (isAcc() && b) { setOpen(b, true); return b; }
      var t = tabOf(key);
      if (t) select(t, false);
      return t;
    };
  }

  /** #reviews (لینک «امتیاز محصول» یا آدرس) ⇒ زبانه‌ی دیدگاه‌ها باز، اسکرول و فوکوس */
  function openReviews(smooth) {
    var target = document.getElementById('reviews');
    if (!target) return false;
    var tabsRoot = target.closest('[data-pb-product-tabs]');
    var tab = tabsRoot && tabsRoot.pbSelectTab ? tabsRoot.pbSelectTab('reviews') : null;
    // آکاردئون موبایل: خودِ سرتیتر «دیدگاه‌ها» (بالای کل زبانه‌ها ممکن است چند صفحه بالاتر باشد)
    var anchor = tab && tab.hasAttribute('data-pb-acc') ? tab : (tabsRoot || target);
    // سربرگ چسبان/ثابت قالب (هر چه بالای صفحه ثابت مانده) نباید زبانه‌ها را بپوشاند
    var top = anchor.getBoundingClientRect().top + window.scrollY - stickyOffset() - 16;
    var behavior = smooth && !reducedMotion() ? 'smooth' : 'auto';
    window.scrollTo({ top: Math.max(0, top), behavior: behavior });
    if (tab) tab.focus({ preventScroll: true });
    // سربرگی که فقط بعد از اسکرول چسبان می‌شود: بعد از پایان اسکرول اگر هنوز روی زبانه‌هاست، کمی بالاتر بیا
    var done = false;
    function fix() {
      if (done) return; done = true;
      var cover = stickyOffset(), r = anchor.getBoundingClientRect();
      if (r.top < cover + 8) window.scrollBy({ top: r.top - cover - 16, behavior: 'auto' });
    }
    if (behavior === 'smooth' && 'onscrollend' in window) window.addEventListener('scrollend', fix, { once: true });
    setTimeout(fix, behavior === 'smooth' ? 900 : 50);
    return true;
  }
  /** ارتفاع لایه‌های fixed/sticky که الان بالای صفحه چسبیده‌اند (سربرگ قالب، نوار ادمین) */
  function stickyOffset() {
    var max = 0;
    toArray(document.elementsFromPoint ? document.elementsFromPoint(window.innerWidth / 2, 1) : []).forEach(function (el) {
      for (var n = el; n && n !== document.body; n = n.parentElement) {
        var pos = getComputedStyle(n).position;
        if (pos === 'fixed' || pos === 'sticky') { max = Math.max(max, n.getBoundingClientRect().bottom); break; }
      }
    });
    return Math.min(max, window.innerHeight / 2);
  }
  document.addEventListener('click', function (e) {
    var a = e.target.closest && e.target.closest('a[href="#reviews"]');
    if (a && openReviews(true)) e.preventDefault();
  });

  /* ───────────────────────── متغیرها ─────────────────────────
     دو شکل با یک منطق (widgets/_product-variations.blade.php): select (پیش‌فرض) و buttons (رادیو).
     - refresh(): گزینه‌ای که با انتخاب ویژگی‌های دیگر هیچ متغیری ندارد غیرفعال، و آنکه فقط متغیر ناموجود دارد
       «(ناموجود)» می‌شود — هم‌ارز ProductTemplate::optionStates() تا بار اول و بعد از هر تغییر یکی باشند.
     - کلیک «افزودن به سبد» با انتخاب ناقص (فاز capture، پیش از onclick دکمه) ⇒ پیام زیر ویژگی انتخاب‌نشده و فوکوس. */
  function Variations(root) {
    var dataEl = root.querySelector('.pb-pv__data');
    var data = [];
    try { data = JSON.parse(dataEl ? dataEl.textContent : '[]') || []; } catch (err) { data = []; }
    var productId = root.getAttribute('data-product-id');
    var groups = toArray(root.querySelectorAll('[data-attr]'));
    var wrap = root.closest('[data-pb-atc]');
    var btn = wrap ? wrap.querySelector('.pb-cart-add-btn') : null;
    var qty = wrap ? wrap.querySelector('.pb-cart-qty-input') : null;
    var reset = root.querySelector('[data-pb-pv-reset]');

    function valueOf(g) {
      var s = g.querySelector('select');
      if (s) return s.value;
      var c = g.querySelector('input:checked');
      return c ? c.value : '';
    }
    function selection() {
      var sel = {}, complete = true, any = false;
      groups.forEach(function (g) {
        var v = valueOf(g);
        if (v !== '') { sel[g.getAttribute('data-attr')] = v; any = true; } else complete = false;
      });
      return { sel: sel, complete: complete, any: any };
    }
    /** متغیرهایی که با انتخاب sel جور درمی‌آیند (ویژگیِ نبود در متغیر = «هر مقدار») */
    function matching(sel) {
      return data.filter(function (v) {
        return Object.keys(sel).every(function (k) { return !(k in v.attrs) || String(v.attrs[k]) === sel[k]; });
      });
    }
    function setError(g, msg) {
      var err = g.querySelector('.pb-pv__error');
      g.classList.toggle('is-invalid', !!msg);
      var ctl = g.querySelector('select') || g;
      if (msg) ctl.setAttribute('aria-invalid', 'true'); else ctl.removeAttribute('aria-invalid');
      if (err) { err.textContent = msg || ''; err.hidden = !msg; }
    }
    function refresh(sel) {
      groups.forEach(function (g) {
        var name = g.getAttribute('data-attr');
        var others = {};
        Object.keys(sel).forEach(function (k) { if (k !== name) others[k] = sel[k]; });
        var pool = matching(others);
        toArray(g.querySelectorAll('option[value]:not([value=""]), input[type="radio"]')).forEach(function (o) {
          var hits = pool.filter(function (v) { return !(name in v.attrs) || String(v.attrs[name]) === o.value; });
          var inStock = hits.some(function (v) { return v.inStock; });
          o.disabled = !hits.length;
          if (o.tagName === 'OPTION') {
            o.textContent = (o.getAttribute('data-label') || o.value) + (hits.length && !inStock ? ' (ناموجود)' : '');
          } else {
            var lab = o.closest('.pb-pv__opt');
            if (lab) lab.classList.toggle('is-oos', !inStock);
          }
        });
      });
    }
    function apply(dispatch) {
      var s = selection();
      var hits = s.complete ? matching(s.sel) : [];
      var v = hits[0] || null;
      refresh(s.sel);
      groups.forEach(function (g) {
        var cur = g.querySelector('[data-pb-pv-current]');
        var val = valueOf(g);
        if (cur) cur.textContent = val ? ': ' + val : '';
        if (val) setError(g, '');
      });
      if (reset) reset.hidden = !s.any;
      if (btn) {
        btn.setAttribute('data-variation-id', v ? v.id : '');
        btn.disabled = !!(v && !v.inStock);
        // متن دکمه = spanِ بدون فرزند (span آیکون، <i>/<svg> دارد)
        var label = toArray(btn.querySelectorAll('span')).filter(function (x) { return !x.children.length; }).pop() || btn;
        label.textContent = v && !v.inStock ? 'ناموجود' : (btn.getAttribute('data-label') || label.textContent);
      }
      if (qty) {
        var max = v && v.stock !== null && v.stock !== undefined ? Math.max(1, Math.min(100, v.stock)) : 100;
        qty.max = max;
        if ((parseInt(qty.value, 10) || 1) > max) qty.value = max;
      }
      if (dispatch) document.dispatchEvent(new CustomEvent('pb:product-variation', { detail: { productId: productId, variation: v } }));
      return v;
    }
    root.addEventListener('change', function (e) { if (e.target.classList.contains('pb-pv__input')) apply(true); });
    if (reset) reset.addEventListener('click', function () {
      groups.forEach(function (g) {
        var s = g.querySelector('select');
        if (s) s.value = '';
        toArray(g.querySelectorAll('input:checked')).forEach(function (i) { i.checked = false; });
        setError(g, '');
      });
      apply(true);
      var first = root.querySelector('.pb-pv__input:not(:disabled)');
      if (first) first.focus();
    });
    // کلیک روی دکمه‌ی سبد با انتخاب ناقص: پیام زیر اولین ویژگی خالی + فوکوس (به‌جای دکمه‌ی غیرفعالِ بی‌توضیح)
    if (wrap && btn) wrap.addEventListener('click', function (e) {
      if (!e.target.closest || e.target.closest('.pb-cart-add-btn') !== btn) return;
      var missing = groups.filter(function (g) { return valueOf(g) === ''; });
      if (!missing.length) return;
      e.preventDefault();
      e.stopPropagation();
      missing.forEach(function (g) {
        setError(g, 'لطفاً «' + g.getAttribute('data-attr') + '» را انتخاب کنید.');
      });
      var f = missing[0].querySelector('select, input:not(:disabled)');
      if (f) {
        // از نوار چسبان موبایل هم می‌آید (ردیف خرید بیرون از دید) ⇒ ویژگی را وسط صفحه بیاور، بعد فوکوس بی‌پرش
        var r = missing[0].getBoundingClientRect();
        if (r.top < stickyOffset() || r.bottom > window.innerHeight) missing[0].scrollIntoView({ block: 'center', behavior: reducedMotion() ? 'auto' : 'smooth' });
        f.focus({ preventScroll: true });
      }
    }, true);
    // مرورگر هنگام «بازگشت» ممکن است انتخاب قبلی را برگرداند ⇒ فقط اگر با حالت سرور فرق داشت اعلام کن
    var initial = btn ? btn.getAttribute('data-variation-id') : '';
    var v0 = apply(false);
    if (String(v0 ? v0.id : '') !== String(initial || '')) apply(true);
  }

  /* قیمت/موجودی/شناسه‌ی کالا ⇐ متغیر انتخاب‌شده (null ⇒ حالت اولیه‌ی سرور) */
  var originals = new WeakMap();
  function remember(el) { if (!originals.has(el)) originals.set(el, { html: el.innerHTML, cls: el.className }); return originals.get(el); }
  function priceHtml(el, v) {
    var cur = el.getAttribute('data-currency') || '';
    var onSale = v.compare > v.price && v.price > 0;
    var h = '';
    if (onSale && el.getAttribute('data-show-compare') === '1') h += '<del class="pb-pp__compare"><span class="pb-sr">قیمت اصلی: </span>' + money(v.compare, cur) + '</del>';
    h += '<ins class="pb-pp__price">' + (onSale ? '<span class="pb-sr">قیمت فعلی: </span>' : '') + money(v.price, cur) + '</ins>';
    if (onSale && el.getAttribute('data-show-badge') === '1') h += '<span class="pb-pp__badge">' + fa(Math.round((v.compare - v.price) / v.compare * 100)) + '٪</span>';
    return h;
  }
  function stockState(el, v) {
    var low = parseInt(el.getAttribute('data-low-threshold'), 10) || 0;
    if (!v.inStock) return ['out', el.getAttribute('data-out')];
    if (v.stock !== null && v.stock !== undefined && low > 0 && v.stock <= low) return ['low', (el.getAttribute('data-low') || '').replace('{n}', fa(v.stock))];
    var t = el.getAttribute('data-in') || '';
    if (el.getAttribute('data-show-qty') === '1' && v.stock !== null && v.stock !== undefined) t += ' · ' + fa(v.stock) + ' عدد';
    return ['in', t];
  }
  document.addEventListener('pb:product-variation', function (e) {
    var d = e.detail || {}, v = d.variation;
    var sel = '[data-product-id="' + String(d.productId).replace(/"/g, '') + '"]';
    // بدون متغیر (پاک کردن انتخاب) ⇒ خلاصه‌ی همه‌ی متغیرها (data-summary*)، نه حالت متغیر پیش‌فرضِ بار اول
    toArray(document.querySelectorAll('[data-pb-product-price]' + sel)).forEach(function (el) {
      var o = remember(el);
      el.innerHTML = v ? priceHtml(el, v) : (el.getAttribute('data-summary') || o.html);
    });
    toArray(document.querySelectorAll('[data-pb-product-stock]' + sel)).forEach(function (el) {
      var o = remember(el);
      if (!v) {
        var ss = el.getAttribute('data-summary-state');
        if (ss) { el.className = o.cls.replace(/\bis-(in|low|out)\b/, 'is-' + ss); el.textContent = el.getAttribute('data-summary-text') || ''; }
        else { el.innerHTML = o.html; el.className = o.cls; }
        return;
      }
      var st = stockState(el, v);
      el.className = o.cls.replace(/\bis-(in|low|out)\b/, 'is-' + st[0]);
      el.textContent = st[1];
    });
    toArray(document.querySelectorAll('[data-pb-buybar-price]')).forEach(function (el) {
      if (el.closest('[data-pb-buybar]').getAttribute('data-product-id') !== String(d.productId)) return;
      el.textContent = v ? money(v.price, el.getAttribute('data-currency') || '') : (el.getAttribute('data-summary') || '');
    });
    toArray(document.querySelectorAll('[data-pb-product-sku]' + sel)).forEach(function (el) {
      var o = remember(el);
      el.innerHTML = v && v.sku ? '' : o.html;
      if (v && v.sku) el.textContent = v.sku;
    });
  });

  /* ───────────────────────── نوار چسبان خرید (موبایل) ─────────────────────────
     widgets/_product-buy-bar.blade.php. به body منتقل می‌شود (transform/انیمیشنِ کانتینرهای والد position:fixed
     را به خودشان می‌چسباند). وقتی ردیف خرید اصلی بالای صفحه رفته .is-on می‌گیرد؛ دکمه‌اش همان دکمه‌ی اصلی را
     کلیک می‌کند و متن/غیرفعال بودن آن را آینه می‌کند. هر صفحه یک نوار: نوار قبلی (رندر دوباره‌ی کانواس) حذف می‌شود. */
  function BuyBar(bar) {
    var owner = bar.parentElement;
    var atc = owner ? owner.querySelector('.pb-add-to-cart--buy') : null;
    var main = atc ? atc.querySelector('.pb-cart-add-btn') : null;
    var btn = bar.querySelector('[data-pb-buybar-btn]');
    if (!atc || !main || !btn) return;
    toArray(document.querySelectorAll('body > [data-pb-buybar]')).forEach(function (old) { if (old !== bar) old.remove(); });
    document.body.appendChild(bar);
    var root = document.documentElement;
    root.classList.add('pb-has-buybar');
    function setOn(on) {
      if (!atc.isConnected) { bar.remove(); root.classList.remove('pb-has-buybar', 'pb-buybar-on'); return; }
      bar.classList.toggle('is-on', on);
      root.classList.toggle('pb-buybar-on', on);
    }
    function sync() {
      btn.disabled = main.disabled;
      if (main.getAttribute('aria-busy') === 'true') btn.setAttribute('aria-busy', 'true'); else btn.removeAttribute('aria-busy');
      var label = toArray(main.querySelectorAll('span')).filter(function (x) { return !x.children.length; }).pop() || main;
      var t = (label.textContent || '').trim();
      var mine = btn.querySelector('span') || btn;
      if (t && mine.textContent !== t) mine.textContent = t;
      btn.title = t;
    }
    sync();
    if (window.MutationObserver) new MutationObserver(sync).observe(main, { attributes: true, attributeFilter: ['disabled', 'aria-busy'], childList: true, subtree: true, characterData: true });
    if ('IntersectionObserver' in window) {
      new IntersectionObserver(function (entries) {
        var e = entries[entries.length - 1];
        setOn(!e.isIntersecting && e.boundingClientRect.top < 0);
      }).observe(atc);
    }
    btn.addEventListener('click', function () {
      if (main.disabled) return;
      main.click();
    });
  }

  /* ───────────────────────── راه‌اندازی ───────────────────────── */
  function once(el, key) { if (el[key]) return false; el[key] = true; return true; }
  function init(scan) {
    scan('[data-pb-product-gallery]').forEach(function (el) { if (once(el, '_pbGallery')) Gallery(el); });
    scan('[data-pb-product-tabs]').forEach(function (el) { if (once(el, '_pbTabs')) Tabs(el); });
    scan('[data-pb-variations]').forEach(function (el) { if (once(el, '_pbVars')) Variations(el); });
    // بعد از Variations (متن/حالت اولیه‌ی دکمه‌ی اصلی را آن می‌نشاند)
    scan('[data-pb-buybar]').forEach(function (el) { if (once(el, '_pbBuyBar')) BuyBar(el); });
  }
  function start() {
    if (typeof window.pbOnScope === 'function') window.pbOnScope(init);
    else init(function (sel) { return document.querySelectorAll(sel); });
    if (location.hash === '#reviews') {
      openReviews(false);
      // پرش خودِ مرورگر به #reviews (بعد از load، داخل پنل) سرتیتر زبانه/بخش را بالای دید می‌برد ⇒ دوباره
      if (document.readyState !== 'complete') window.addEventListener('load', function () { setTimeout(function () { openReviews(false); }, 0); }, { once: true });
    }
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start); else start();
})();
