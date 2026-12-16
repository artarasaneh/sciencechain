/* ═══ لایت‌باکس رسانه‌ی آرت‌منتور (تصویر + ویدیو) — ۲۰۲۶-۱۲-۰۹، کد خودمان ═══
   اولین مصرف‌کننده: ویجت «کاروسل رسانه» (public/js/artmentor/media-carousel.js)؛ CSS: public/css/artmentor/lightbox.css. کلاس‌ها .pb-mlb (نه .pb-lb که لایت‌باکس گالری سه‌بعدی در effects.css است).
   رنگ‌ها از متغیرهای CSS ویجتِ بازکننده خوانده می‌شوند (تب استایل ‹ لایت‌باکس):
     --mc-lb-bg (پس‌زمینه)، --mc-lb-ui (رنگ دکمه‌ها)، --mc-lb-ui-hover، --mc-lb-vw (عرض ویدیو).
   رفتار: نمایش گروهی با قبلی/بعدی (کلیدهای جهت با رعایت راست‌به‌چپ، کشیدن لمسی)، شمارنده، زیرنویس، Esc، کلیک روی
   پس‌زمینه، تله‌ی فوکوس و برگشت فوکوس به بازکننده، قفل اسکرول. ویدیو فقط بعد از باز شدن بار می‌شود (iframe/‏<video>)
   و با رفتن به مورد دیگر یا بستن کاملاً برداشته می‌شود (صدا ادامه پیدا نمی‌کند).
   API: window.pbLightbox.open(items, index, {from, opener, onClose})، close()، isOpen().
   هر item: {type: 'image'|'video', src, embed, file, caption, alt}. */
(function () {
  'use strict';
  if (window.pbLightbox) return;

  var FA = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
  function faDigits(n) { return String(n).replace(/[0-9]/g, function (d) { return FA[+d]; }); }
  var SVG = function (d) {
    return '<svg viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="1.75"'
      + ' stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' + d + '</svg>';
  };
  var ICON_CLOSE = SVG('<path d="M18 6 6 18M6 6l12 12"/>');
  var ICON_RIGHT = SVG('<path d="m9 6 6 6-6 6"/>');
  var ICON_LEFT = SVG('<path d="m15 6-6 6 6 6"/>');

  var box = null, stage = null, figure = null, cap = null, counter = null, prevB = null, nextB = null, closeB = null;
  var items = [], idx = 0, opts = {}, lastFocus = null, rtl = false, prevOverflow = '';

  function el(tag, cls) {
    var e = document.createElement(tag);
    if (cls) e.className = cls;
    return e;
  }

  function build() {
    box = el('div', 'pb-mlb');
    box.setAttribute('role', 'dialog');
    box.setAttribute('aria-modal', 'true');
    box.setAttribute('aria-label', 'نمایش رسانه');
    box.hidden = true;

    var bar = el('div', 'pb-mlb__bar');
    counter = el('span', 'pb-mlb__counter');
    closeB = el('button', 'pb-mlb__btn pb-mlb__close');
    closeB.type = 'button';
    closeB.setAttribute('aria-label', 'بستن');
    closeB.innerHTML = ICON_CLOSE;
    bar.append(counter, closeB);

    stage = el('div', 'pb-mlb__stage');
    figure = el('figure', 'pb-mlb__figure');
    cap = el('figcaption', 'pb-mlb__caption');
    stage.appendChild(figure);

    prevB = el('button', 'pb-mlb__btn pb-mlb__nav pb-mlb__nav--prev');
    prevB.type = 'button';
    prevB.setAttribute('aria-label', 'مورد قبلی');
    nextB = el('button', 'pb-mlb__btn pb-mlb__nav pb-mlb__nav--next');
    nextB.type = 'button';
    nextB.setAttribute('aria-label', 'مورد بعدی');

    box.append(bar, stage, prevB, nextB);
    document.body.appendChild(box);

    closeB.addEventListener('click', close);
    prevB.addEventListener('click', function () { go(-1); });
    nextB.addEventListener('click', function () { go(1); });
    box.addEventListener('click', function (e) {
      if (e.target === box || e.target === stage || e.target === figure) close();
    });
    box.addEventListener('keydown', onKey);

    // کشیدن افقی روی صحنه ⇒ قبلی/بعدی
    var sx = null, sy = 0;
    stage.addEventListener('pointerdown', function (e) {
      if (e.pointerType === 'mouse') return;
      sx = e.clientX; sy = e.clientY;
    });
    stage.addEventListener('pointerup', function (e) {
      if (sx === null) return;
      var dx = e.clientX - sx, dy = e.clientY - sy;
      sx = null;
      if (Math.abs(dx) < 50 || Math.abs(dy) > Math.abs(dx)) return;
      var forward = rtl ? dx > 0 : dx < 0;
      go(forward ? 1 : -1);
    });
    stage.addEventListener('pointercancel', function () { sx = null; });
  }

  function onKey(e) {
    if (e.key === 'Escape') { e.preventDefault(); close(); return; }
    if (e.key === 'ArrowLeft' || e.key === 'ArrowRight') {
      e.preventDefault();
      var forward = (e.key === 'ArrowLeft') === rtl;
      go(forward ? 1 : -1);
      return;
    }
    if (e.key === 'Tab') {
      // تله‌ی فوکوس: فقط دکمه‌ها و پخش‌کننده‌ی ویدیو
      var f = Array.prototype.filter.call(box.querySelectorAll('button, iframe, video, [tabindex]'), function (n) {
        return !n.hidden && n.offsetParent !== null && n.tabIndex >= 0;
      });
      if (!f.length) return;
      var first = f[0], last = f[f.length - 1];
      if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
      else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
    }
  }

  /** رنگ‌های تب استایل ویجت بازکننده ⇒ متغیرهای همین لایت‌باکس. */
  function theme(from) {
    var map = { '--mc-lb-bg': '--pb-mlb-bg', '--mc-lb-ui': '--pb-mlb-ui', '--mc-lb-ui-hover': '--pb-mlb-ui-hover', '--mc-lb-vw': '--pb-mlb-vw' };
    var cs = from ? getComputedStyle(from) : null;
    Object.keys(map).forEach(function (k) {
      var v = cs ? cs.getPropertyValue(k).trim() : '';
      if (v) box.style.setProperty(map[k], v); else box.style.removeProperty(map[k]);
    });
  }

  function render() {
    var it = items[idx] || {};
    figure.textContent = '';
    var media;
    if (it.type === 'video') {
      media = el('div', 'pb-mlb__video');
      if (it.embed) {
        var ifr = el('iframe');
        ifr.src = it.embed;
        ifr.title = it.caption || it.alt || 'ویدیو';
        ifr.setAttribute('allow', 'autoplay; fullscreen; picture-in-picture; encrypted-media');
        ifr.setAttribute('allowfullscreen', '');
        ifr.setAttribute('referrerpolicy', 'strict-origin-when-cross-origin');
        media.appendChild(ifr);
      } else if (it.file) {
        var v = el('video');
        v.src = it.file;
        v.controls = true;
        v.autoplay = true;
        v.playsInline = true;
        media.appendChild(v);
      }
    } else {
      media = el('img', 'pb-mlb__img');
      media.src = it.src;
      media.alt = it.alt || '';
      media.decoding = 'async';
    }
    figure.appendChild(media);
    if (it.caption) {
      cap.textContent = it.caption;
      figure.appendChild(cap);
    }
    var many = items.length > 1;
    prevB.hidden = nextB.hidden = counter.hidden = !many;
    counter.textContent = faDigits(idx + 1) + ' / ' + faDigits(items.length);
    // پیش‌بارگذاری تصویرهای کناری
    [idx - 1, idx + 1].forEach(function (k) {
      var n = items[(k + items.length) % items.length];
      if (many && n && n.type !== 'video' && n.src) { var im = new Image(); im.src = n.src; }
    });
  }

  function go(dir) {
    if (items.length < 2) return;
    idx = (idx + dir + items.length) % items.length;
    render();
  }

  /**
   * @param {Array<object>} list
   * @param {number} index
   * @param {{from?: Element, opener?: Element, onClose?: Function}} o
   */
  function open(list, index, o) {
    if (!list || !list.length) return;
    if (!box) build();
    if (!box.hidden) close();
    items = list;
    idx = Math.max(0, Math.min(list.length - 1, index || 0));
    opts = o || {};
    lastFocus = opts.opener || document.activeElement;
    rtl = getComputedStyle(opts.from || document.documentElement).direction === 'rtl';
    box.dir = rtl ? 'rtl' : 'ltr';
    prevB.innerHTML = rtl ? ICON_RIGHT : ICON_LEFT;
    nextB.innerHTML = rtl ? ICON_LEFT : ICON_RIGHT;
    theme(opts.from);
    render();
    prevOverflow = document.documentElement.style.overflow;
    document.documentElement.style.overflow = 'hidden';
    box.hidden = false;
    requestAnimationFrame(function () { box.classList.add('is-open'); });
    closeB.focus({ preventScroll: true });
  }

  function close() {
    if (!box || box.hidden) return;
    box.classList.remove('is-open');
    box.hidden = true;
    figure.textContent = ''; // ویدیو متوقف و برداشته می‌شود
    document.documentElement.style.overflow = prevOverflow;
    var done = opts.onClose;
    opts = {};
    if (lastFocus && lastFocus.focus && document.contains(lastFocus)) lastFocus.focus({ preventScroll: true });
    lastFocus = null;
    if (done) done();
  }

  window.pbLightbox = {
    open: open,
    close: close,
    isOpen: function () { return !!(box && !box.hidden); }
  };
})();
