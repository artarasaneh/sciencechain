{{-- ═══ runtime سایتِ ویجت‌های «جلوه‌های تعاملی» آرت‌منتور (۲۰۲۶-۱۱-۰۷) ═══
     سکانس اسکرول ([data-pb-seq]) · گالری سه‌بعدی ([data-pb-g3d] + نمایشگر) · کارت‌های پشته‌ای ([data-pb-deck])
     · کره‌ی نقطه‌ای ([data-pb-globe]). از partials/_runtime_scripts.blade.php include می‌شود؛ همه با pbOnScope
     ثبت شده‌اند تا محتوای «رندر با تأخیر»/الگوها هم راه بیفتد. بدون وابستگی خارجی. --}}
<script>
(function () {
  'use strict';
  if (window.pbEffectsRuntime) return;
  window.pbEffectsRuntime = true;
  var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  function clamp(v, a, b) { return v < a ? a : v > b ? b : v; }
  function toFa(s) { return String(s).replace(/\d/g, function (d) { return '۰۱۲۳۴۵۶۷۸۹'[d]; }); }
  function hexRgb(h, f) {
    var m = String(h || '').trim().match(/^#?([0-9a-f]{3}|[0-9a-f]{6})$/i);
    if (!m) return f; var x = m[1]; if (x.length === 3) x = x.replace(/./g, '$&$&');
    return [parseInt(x.slice(0, 2), 16), parseInt(x.slice(2, 4), 16), parseInt(x.slice(4, 6), 16)];
  }
  /** پیشرفت اسکرول یک بخش چسبان (۰..۱) — بخش بلند با فرزند sticky */
  function progressOf(sec, sticky) {
    var stickTop = parseFloat(getComputedStyle(sticky).top) || 0;
    var travel = sec.offsetHeight - sticky.offsetHeight;
    if (travel <= 0) return 0;
    return clamp((stickTop - sec.getBoundingClientRect().top) / travel, 0, 1);
  }

  /* ───────────────────────── سکانس اسکرول ───────────────────────── */
  function initSeq(section) {
    if (section.__pbInit) return; section.__pbInit = true;
    var canvas = section.querySelector('.pb-seq__canvas');
    var ctx = canvas.getContext('2d', { alpha: false });
    var loader = section.querySelector('.pb-seq__loader');
    var cnt = loader && loader.querySelector('[data-count]');
    var bar = loader && loader.querySelector('[data-bar]');
    var hint = section.querySelector('.pb-seq__hint');
    var N = parseInt(section.dataset.frames, 10) || 100;
    var PAD = parseInt(section.dataset.pad, 10) || 3;
    var START = parseInt(section.dataset.start, 10) || 0;
    var LAND = section.dataset.path || '', PORT = section.dataset.pathPortrait || LAND;
    if (!LAND) return;
    var mq = window.matchMedia('(orientation: portrait)');
    var PATH = mq.matches ? PORT : LAND;
    var FX = parseFloat(section.dataset.focusX); if (isNaN(FX)) FX = .5;
    var FY = parseFloat(section.dataset.focusY); if (isNaN(FY)) FY = .5;
    var SM = reduceMotion ? 1 : (parseFloat(section.dataset.smoothing) || .14);
    var BG = section.dataset.bg || '#0b0b0c';
    var frames = [], ready = [], gate = {}, gateLeft = 0, gateOpen = !loader, setId = 0;
    var target = 0, cur = 0, last = -1, progress = 0, cw = 0, ch = 0, raf = null, queue = [], active = 0;
    function src(i) { return PATH.replace('{i}', ('000000' + (i + START)).slice(-PAD)); }
    function settled(i) {
      if (gateOpen || !gate[i]) return;
      gateLeft--; var tot = Object.keys(gate).length, p = (tot - gateLeft) / tot;
      if (cnt) cnt.textContent = toFa(Math.round(p * 100));
      if (bar) bar.style.transform = 'scaleX(' + p + ')';
      if (gateLeft === 0) { gateOpen = true; loader.classList.add('is-done'); document.body.classList.remove('pb-seq-loading'); draw(true); }
    }
    function order() {
      var seen = {}, out = [];
      [8, 4, 2, 1].forEach(function (st) {
        for (var i = 0; i < N; i += st) if (!seen[i]) { seen[i] = 1; out.push(i); }
        if (!seen[N - 1]) { seen[N - 1] = 1; out.push(N - 1); }
      });
      return out;
    }
    function pump() { while (active < 6 && queue.length) { active++; load(queue.shift()); } }
    function load(i) {
      var my = setId, img = new Image();
      img.decoding = 'async';
      img.onload = function () {
        var done = function () { if (my !== setId) return; active--; pump(); ready[i] = true; draw(i === 0 || last === -1); settled(i); };
        if (img.decode) img.decode().then(done, done); else done();
      };
      img.onerror = function () { if (my !== setId) return; active--; pump(); settled(i); };
      img.src = src(i); frames[i] = img;
    }
    function loadSet() {
      setId++; frames = []; ready = []; active = 0; last = -1;
      var o = order();
      if (!gateOpen) { gate = {}; gateLeft = 0; o.forEach(function (i) { if (i % 4 === 0 || i === N - 1) { gate[i] = 1; gateLeft++; } }); }
      queue = o; pump();
    }
    function nearest(i) {
      if (ready[i]) return i;
      for (var d = 1; d < N; d++) { if (i - d >= 0 && ready[i - d]) return i - d; if (i + d < N && ready[i + d]) return i + d; }
      return -1;
    }
    function resize() {
      var dpr = Math.min(window.devicePixelRatio || 1, 2), r = canvas.getBoundingClientRect();
      cw = Math.round(r.width * dpr); ch = Math.round(r.height * dpr);
      if (canvas.width !== cw || canvas.height !== ch) { canvas.width = cw; canvas.height = ch; ctx.imageSmoothingEnabled = true; ctx.imageSmoothingQuality = 'high'; }
      draw(true);
    }
    function render(force) {
      var base = Math.round(cur);
      if (!force && base === last) return;
      var a = nearest(base); if (a === -1) return;
      var img = frames[a], iw = img.naturalWidth, ih = img.naturalHeight; if (!iw || !ih) return;
      ctx.globalAlpha = 1; ctx.fillStyle = BG; ctx.fillRect(0, 0, cw, ch);
      var s = Math.max(cw / iw, ch / ih), dw = iw * s, dh = ih * s;
      ctx.drawImage(img, (cw - dw) * FX, (ch - dh) * FY, dw, dh);
      last = base;
    }
    function read() {
      var total = section.offsetHeight - window.innerHeight;
      progress = total > 0 ? clamp(-section.getBoundingClientRect().top / total, 0, 1) : 0;
      target = progress * (N - 1);
      if (hint) hint.classList.toggle('is-hidden', progress > .02);
    }
    function tick() {
      var d = target - cur;
      if (Math.abs(d) < .01) { cur = target; render(false); raf = null; return; }
      cur += d * SM; render(false); raf = requestAnimationFrame(tick);
    }
    function draw(force) { if (force) { last = -1; render(true); } if (raf === null) raf = requestAnimationFrame(tick); }
    if (loader) document.body.classList.add('pb-seq-loading');
    loadSet();
    mq.addEventListener && mq.addEventListener('change', function (e) { var nx = e.matches ? PORT : LAND; if (nx !== PATH) { PATH = nx; loadSet(); } });
    read(); cur = target;
    window.addEventListener('scroll', function () { read(); draw(false); }, { passive: true });
    window.addEventListener('resize', resize);
    if ('ResizeObserver' in window) new ResizeObserver(resize).observe(canvas);
    resize();
  }

  /* ───────────────────────── گالری سه‌بعدی ───────────────────────── */
  function initG3d(sec) {
    if (sec.__pbInit) return; sec.__pbInit = true;
    var sticky = sec.querySelector('.pb-g3d__sticky');
    var items = Array.prototype.slice.call(sec.querySelectorAll('.pb-g3d__item'));
    var N = items.length; if (!N) return;
    var update;
    if (sec.dataset.pbG3d === 'tunnel') {
      var cur = 0, target = 0, raf = null;
      var place = function () {
        var vw = window.innerWidth, vh = window.innerHeight, D = Math.max(620, vw * .55);
        var sx = vw < 768 ? .16 : .3, sy = vw < 768 ? .12 : .2;
        items.forEach(function (it, i) {
          var a = i * 2.05 + .6, x = Math.cos(a) * vw * sx, y = Math.sin(a) * vh * sy;
          var z = -i * D + cur * (N - 1) * D + D * .15;
          var op = z < 0 ? clamp(1 + z / (D * 2.6), 0, 1) : clamp(1 - z / (D * .5), 0, 1);
          it.style.setProperty('--b', (z < 0 ? clamp(1 + z / (D * 3), .35, 1) : 1).toFixed(3));
          it.style.transform = 'translate3d(' + x.toFixed(1) + 'px,' + y.toFixed(1) + 'px,' + z.toFixed(1) + 'px) rotateY(' + (-x / vw * 26).toFixed(2) + 'deg)';
          it.style.opacity = op.toFixed(3);
          it.style.visibility = op < .01 ? 'hidden' : 'visible';
          it.style.zIndex = String(1000 + Math.round(z));
          it.style.pointerEvents = op > .6 ? 'auto' : 'none';
        });
      };
      var loop = function () {
        cur += (target - cur) * (reduceMotion ? 1 : .12); place();
        if (Math.abs(target - cur) > .0004) raf = requestAnimationFrame(loop); else { cur = target; place(); raf = null; }
      };
      update = function () { target = progressOf(sec, sticky); if (raf === null) raf = requestAnimationFrame(loop); };
      place(); window.addEventListener('resize', place);
    } else {
      var stage = sec.querySelector('.pb-g3d__stage'), ring = sec.querySelector('.pb-g3d__ring');
      var STEP = 360 / N, scrollAngle = 0, drag = 0, dragT = 0, c2 = 0, raf2 = null;
      var render = function () {
        ring.style.setProperty('--angle', (-c2).toFixed(2) + 'deg');
        items.forEach(function (it, i) {
          var rel = ((i * STEP - c2) % 360 + 540) % 360 - 180;
          it.style.setProperty('--f', Math.max(0, Math.cos(rel * Math.PI / 180)).toFixed(3));
          it.style.pointerEvents = Math.abs(rel) < STEP * .6 ? 'auto' : 'none';
        });
      };
      var loop2 = function () {
        drag += (dragT - drag) * .14; var t = scrollAngle + drag;
        c2 += (t - c2) * (reduceMotion ? 1 : .12); render();
        if (Math.abs(t - c2) > .02 || Math.abs(dragT - drag) > .02) raf2 = requestAnimationFrame(loop2); else { c2 = t; render(); raf2 = null; }
      };
      var kick = function () { if (raf2 === null) raf2 = requestAnimationFrame(loop2); };
      update = function () { scrollAngle = progressOf(sec, sticky) * STEP * (N - 1); kick(); };
      var down = false, sx0 = 0, sd = 0, moved = 0;
      stage.addEventListener('pointerdown', function (e) { down = true; moved = 0; sx0 = e.clientX; sd = dragT; stage.classList.add('is-dragging'); });
      window.addEventListener('pointermove', function (e) { if (!down) return; var dx = e.clientX - sx0; moved = Math.max(moved, Math.abs(dx)); dragT = sd - dx * .25; kick(); });
      window.addEventListener('pointerup', function () { if (!down) return; down = false; stage.classList.remove('is-dragging'); dragT = Math.round((scrollAngle + dragT) / STEP) * STEP - scrollAngle; kick(); });
      stage.addEventListener('click', function (e) { if (moved > 6) { e.stopPropagation(); e.preventDefault(); } }, true);
      render();
    }
    var tick = false;
    var req = function () { if (tick) return; tick = true; requestAnimationFrame(function () { tick = false; var r = sec.getBoundingClientRect(), vh = window.innerHeight; if (r.bottom > -vh * .5 && r.top < vh * 1.5) update(); }); };
    window.addEventListener('scroll', req, { passive: true });
    window.addEventListener('resize', req);
    req();
    if (sec.dataset.lightboxOn === '1') {
      items.forEach(function (it) { it.addEventListener('click', function (e) { if (e.defaultPrevented) return; e.preventDefault(); pbLightbox(sec, it); }); });
    }
  }

  /* نمایشگر تمام‌صفحه (یک نمونه، با اولین کلیک ساخته می‌شود) */
  var lb = null, lbImg, lbDots, lbList = [], lbIdx = 0, lbOpener = null;
  function svgBtn(path) { return '<svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="' + path + '" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>'; }
  function buildLb() {
    lb = document.createElement('div');
    lb.className = 'pb-lb'; lb.setAttribute('aria-hidden', 'true'); lb.setAttribute('role', 'dialog'); lb.setAttribute('aria-modal', 'true'); lb.setAttribute('aria-label', 'نمایش تصویر');
    lb.innerHTML = '<div class="pb-lb__backdrop" data-lb-close></div><figure class="pb-lb__figure"><img class="pb-lb__img" alt=""></figure>'
      + '<button type="button" class="pb-lb__btn pb-lb__close" data-lb-close aria-label="بستن">' + svgBtn('M6 6l12 12M18 6L6 18') + '</button>'
      + '<button type="button" class="pb-lb__btn pb-lb__prev" data-lb-step="-1" aria-label="تصویر قبلی">' + svgBtn('M9 5l7 7-7 7') + '</button>'
      + '<button type="button" class="pb-lb__btn pb-lb__next" data-lb-step="1" aria-label="تصویر بعدی">' + svgBtn('M15 5l-7 7 7 7') + '</button>'
      + '<div class="pb-lb__dots" aria-hidden="true"></div>';
    document.body.appendChild(lb);
    lbImg = lb.querySelector('.pb-lb__img'); lbDots = lb.querySelector('.pb-lb__dots');
    lb.querySelectorAll('[data-lb-close]').forEach(function (n) { n.addEventListener('click', closeLb); });
    lb.querySelectorAll('[data-lb-step]').forEach(function (n) { n.addEventListener('click', function () { showLb(lbIdx + parseInt(n.getAttribute('data-lb-step'), 10)); }); });
    document.addEventListener('keydown', function (e) {
      if (!lb.classList.contains('is-open')) return;
      if (e.key === 'Escape') closeLb(); else if (e.key === 'ArrowLeft') showLb(lbIdx + 1); else if (e.key === 'ArrowRight') showLb(lbIdx - 1);
    });
    var tx = null;
    lb.addEventListener('touchstart', function (e) { tx = e.touches[0].clientX; }, { passive: true });
    lb.addEventListener('touchend', function (e) { if (tx === null) return; var dx = e.changedTouches[0].clientX - tx; tx = null; if (Math.abs(dx) > 50) showLb(lbIdx + (dx > 0 ? 1 : -1)); });
  }
  function showLb(i, fromEl) {
    lbIdx = (i + lbList.length) % lbList.length;
    var item = lbList[lbIdx]; lbImg.src = item.src; lbImg.alt = item.alt;
    Array.prototype.forEach.call(lbDots.children, function (d, k) { d.classList.toggle('is-active', k === lbIdx); });
    if (fromEl && !reduceMotion) {
      var go = function () {
        var to = lbImg.getBoundingClientRect(), fr = fromEl.getBoundingClientRect(); if (!to.width) return;
        lbImg.style.transition = 'none';
        lbImg.style.transform = 'translate(' + (fr.left - to.left) + 'px,' + (fr.top - to.top) + 'px) scale(' + (fr.width / to.width) + ',' + (fr.height / to.height) + ')';
        lbImg.getBoundingClientRect();
        lbImg.style.transition = 'transform .6s cubic-bezier(.16,1,.3,1)'; lbImg.style.transform = 'none';
      };
      if (lbImg.complete && lbImg.naturalWidth) go(); else lbImg.onload = function () { lbImg.onload = null; go(); };
    } else { lbImg.style.transform = 'none'; }
  }
  function pbLightbox(sec, btn) {
    if (!lb) buildLb();
    lb.style.setProperty('--pb-lb-accent', sec.dataset.accent || '#ff6a00');
    lbList = Array.prototype.map.call(sec.querySelectorAll('.pb-g3d__item img'), function (im) { return { src: im.getAttribute('src'), alt: im.alt }; });
    lbDots.innerHTML = lbList.map(function () { return '<span></span>'; }).join('');
    lbOpener = btn; lb.classList.add('is-open'); lb.setAttribute('aria-hidden', 'false'); document.body.classList.add('pb-lb-locked');
    showLb(parseInt(btn.getAttribute('data-g3d-lb'), 10) || 0, btn.querySelector('img'));
    lb.querySelector('.pb-lb__close').focus({ preventScroll: true });
  }
  function closeLb() {
    lb.classList.remove('is-open'); lb.setAttribute('aria-hidden', 'true'); document.body.classList.remove('pb-lb-locked');
    if (lbOpener) lbOpener.focus({ preventScroll: true });
  }

  /* ───────────────────────── کارت‌های پشته‌ای ───────────────────────── */
  function initDeck(section) {
    if (section.__pbInit) return; section.__pbInit = true;
    var cards = Array.prototype.slice.call(section.querySelectorAll('.pb-deck__card'));
    var steps = Array.prototype.slice.call(section.querySelectorAll('.pb-deck__step'));
    var COUNT = cards.length; if (!COUNT) return;
    var HOLD = .4, SMOOTH = reduceMotion ? 1 : .14, TILT = (reduceMotion || section.dataset.tilt !== '1') ? 0 : 4;
    var target = 0, current = 0, tx = 0, ty = 0, ttx = 0, tty = 0, raf = null;
    function ease(t) { return t < .5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2; }
    function progress() { var total = section.offsetHeight - window.innerHeight; return total > 0 ? clamp(-section.getBoundingClientRect().top / total, 0, 1) : 0; }
    function posFrom(p) {
      if (COUNT < 2) return 0;
      var f = p * (COUNT - 1), i = Math.min(Math.floor(f), COUNT - 2), t = f - i, h = HOLD / 2;
      return i + ease(clamp((t - h) / (1 - HOLD), 0, 1));
    }
    function render() {
      var lift = cards[0].offsetHeight * 1.08, tilt = 'rotateX(' + tx.toFixed(2) + 'deg) rotateY(' + ty.toFixed(2) + 'deg) ', nf = Math.round(current);
      for (var i = 0; i < COUNT; i++) {
        var c = cards[i], d = i - current, tr, op, fl = 'none';
        if (d < 0) {
          var e = clamp(-d, 0, 1), ee = e * e;
          tr = 'translate3d(0,' + (-ee * lift).toFixed(1) + 'px,' + (e * 140).toFixed(1) + 'px) rotateX(' + (-e * 16).toFixed(2) + 'deg)';
          op = clamp(1 - (e - .75) / .25, 0, 1);
        } else {
          tr = 'translate3d(0,' + (-d * 30).toFixed(1) + 'px,' + (-d * 130).toFixed(1) + 'px)';
          op = d > 2.6 ? 0 : clamp(1 - d * .26, 0, 1);
          if (d > .02 && !reduceMotion) fl = 'blur(' + (d * 2).toFixed(2) + 'px) brightness(' + (1 - d * .22).toFixed(3) + ')';
        }
        c.style.transform = tilt + tr; c.style.opacity = op.toFixed(3); c.style.filter = fl;
        c.style.zIndex = String(100 - Math.round(d * 10)); c.classList.toggle('is-front', i === nf);
      }
      for (var k = 0; k < steps.length; k++) {
        steps[k].style.setProperty('--fill', clamp(current - k + 1, 0, 1).toFixed(3));
        if (k === nf) steps[k].setAttribute('aria-current', 'step'); else steps[k].removeAttribute('aria-current');
      }
    }
    function tick() {
      current += (target - current) * SMOOTH; tx += (ttx - tx) * .08; ty += (tty - ty) * .08; render();
      if (Math.abs(target - current) < .0005 && Math.abs(ttx - tx) < .01 && Math.abs(tty - ty) < .01) { current = target; render(); raf = null; return; }
      raf = requestAnimationFrame(tick);
    }
    function kick() { if (raf === null) raf = requestAnimationFrame(tick); }
    function onScroll() { target = posFrom(progress()); kick(); }
    if (TILT && window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
      section.addEventListener('pointermove', function (e) { tty = (e.clientX / window.innerWidth - .5) * TILT * 2; ttx = -(e.clientY / window.innerHeight - .5) * TILT; kick(); });
      section.addEventListener('pointerleave', function () { ttx = 0; tty = 0; kick(); });
    }
    steps.forEach(function (btn) {
      btn.addEventListener('click', function () {
        var i = parseInt(btn.getAttribute('data-go'), 10), total = section.offsetHeight - window.innerHeight;
        window.scrollTo({ top: section.getBoundingClientRect().top + window.scrollY + total * (i / Math.max(1, COUNT - 1)), behavior: reduceMotion ? 'auto' : 'smooth' });
      });
    });
    window.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('resize', function () { render(); onScroll(); });
    onScroll(); current = target; render();
  }

  /* ───────────────────────── کره‌ی نقطه‌ای ───────────────────────── */
  function initGlobe(cv) {
    if (cv.__pbInit) return; cv.__pbInit = true;
    var ctx = cv.getContext('2d');
    var N = parseInt(cv.dataset.dots, 10) || 1100, A = parseInt(cv.dataset.arcs, 10); if (isNaN(A)) A = 8;
    var dot = hexRgb(cv.dataset.dot, [255, 120, 60]), arc = hexRgb(cv.dataset.arc, [255, 170, 110]);
    var par = cv.dataset.particle || '#fff', glow = hexRgb(cv.dataset.glow, [255, 106, 0]);
    var pts = [], GA = Math.PI * (3 - Math.sqrt(5));
    for (var n = 0; n < N; n++) { var y = 1 - (n / (N - 1)) * 2, rr = Math.sqrt(1 - y * y), th = GA * n; pts.push([Math.cos(th) * rr, y, Math.sin(th) * rr]); }
    var arcs = [], seed = 7, guard = 0;
    function rnd() { seed = (seed * 16807) % 2147483647; return seed / 2147483647; }
    while (arcs.length < A && guard++ < 20000) {
      var P = pts[Math.floor(rnd() * N)], Q = pts[Math.floor(rnd() * N)], dt = P[0] * Q[0] + P[1] * Q[1] + P[2] * Q[2];
      if (dt < Math.cos(70 * Math.PI / 180) || dt > Math.cos(35 * Math.PI / 180)) continue;
      arcs.push([P, Q, rnd()]);
    }
    var rot = 0, tilt = -.35, vel = reduceMotion ? 0 : (parseFloat(cv.dataset.speed) || 28) / 10000, dragging = false, lastX = 0, visible = false, size = 0, dpr = 1;
    function resize() { dpr = Math.min(window.devicePixelRatio || 1, 2); size = cv.getBoundingClientRect().width; cv.width = cv.height = Math.round(size * dpr); }
    function proj(p) { var cr = Math.cos(rot), sr = Math.sin(rot), ct = Math.cos(tilt), st = Math.sin(tilt), x = p[0] * cr - p[2] * sr, z = p[0] * sr + p[2] * cr, yy = p[1] * ct - z * st; return [x, yy, p[1] * st + z * ct]; }
    function slerp(a, b, t) { var d = clamp(a[0] * b[0] + a[1] * b[1] + a[2] * b[2], -1, 1), om = Math.acos(d), so = Math.sin(om), k1 = Math.sin((1 - t) * om) / so, k2 = Math.sin(t * om) / so; return [a[0] * k1 + b[0] * k2, a[1] * k1 + b[1] * k2, a[2] * k1 + b[2] * k2]; }
    function frame(now) {
      requestAnimationFrame(frame);
      if (!visible || !size) return;
      if (!dragging) rot += vel;
      var W = cv.width, R = W * .42, c = W / 2;
      ctx.clearRect(0, 0, W, W);
      var g = ctx.createRadialGradient(c, c, R * .7, c, c, R * 1.08), gs = glow.join(',');
      g.addColorStop(0, 'rgba(' + gs + ',0)'); g.addColorStop(.85, 'rgba(' + gs + ',.10)'); g.addColorStop(1, 'rgba(' + gs + ',0)');
      ctx.fillStyle = g; ctx.beginPath(); ctx.arc(c, c, R * 1.08, 0, 7); ctx.fill();
      for (var i = 0; i < N; i++) {
        var q = proj(pts[i]), front = (q[2] + 1) / 2, s = (front * 1.3 + .35) * dpr;
        ctx.fillStyle = front > .5
          ? 'rgba(' + dot[0] + ',' + Math.min(255, dot[1] + Math.round(front * 60)) + ',' + dot[2] + ',' + (.25 + front * .75).toFixed(3) + ')'
          : 'rgba(' + dot[0] + ',' + Math.min(255, dot[1] + 20) + ',' + Math.min(255, dot[2] + 20) + ',' + (front * .35).toFixed(3) + ')';
        ctx.fillRect(c + q[0] * R - s / 2, c + q[1] * R - s / 2, s, s);
      }
      ctx.lineWidth = 1.4 * dpr; ctx.lineCap = 'round';
      arcs.forEach(function (ar) {
        var ph = ((now / 2600) + ar[2]) % 1, first = true;
        ctx.beginPath();
        for (var k = 0; k <= 40; k++) {
          var t = k / 40, m = slerp(ar[0], ar[1], t), l = 1 + Math.sin(t * Math.PI) * .1, q2 = proj([m[0] * l, m[1] * l, m[2] * l]);
          if (q2[2] < -.15) { first = true; continue; }
          var X = c + q2[0] * R, Y = c + q2[1] * R;
          if (first) { ctx.moveTo(X, Y); first = false; } else ctx.lineTo(X, Y);
        }
        ctx.strokeStyle = 'rgba(' + arc.join(',') + ',.28)'; ctx.stroke();
        var mm = slerp(ar[0], ar[1], ph), l2 = 1 + Math.sin(ph * Math.PI) * .1, qq = proj([mm[0] * l2, mm[1] * l2, mm[2] * l2]);
        if (qq[2] > -.1) { ctx.fillStyle = par; ctx.beginPath(); ctx.arc(c + qq[0] * R, c + qq[1] * R, 2.6 * dpr, 0, 7); ctx.fill(); }
      });
    }
    if (cv.dataset.drag === '1') {
      cv.addEventListener('pointerdown', function (e) { dragging = true; lastX = e.clientX; cv.setPointerCapture(e.pointerId); });
      cv.addEventListener('pointermove', function (e) { if (!dragging) return; rot -= (e.clientX - lastX) * .008; lastX = e.clientX; });
      cv.addEventListener('pointerup', function () { dragging = false; });
      cv.addEventListener('pointercancel', function () { dragging = false; });
    }
    if ('IntersectionObserver' in window) new IntersectionObserver(function (es) { visible = es[0].isIntersecting; }).observe(cv); else visible = true;
    resize(); window.addEventListener('resize', resize);
    requestAnimationFrame(frame);
  }

  /* ───────────────── جلوه‌های حرکتی کانتینر (data-pb-*) ───────────────── */
  function json(el, k) { try { return JSON.parse(el.getAttribute(k) || '{}'); } catch (e) { return {}; } }
  var finePointer = window.matchMedia('(hover: hover) and (pointer: fine)').matches;
  /** افکت ماوس (چرخش/حرکت/مقیاس) + بازتاب نور — هم‌ارز applyMouseTrack() کانواس */
  function initMouse(el) {
    if (el.__pbMouse || reduceMotion || !finePointer) return; el.__pbMouse = true;
    var o = json(el, 'data-pb-mouse'), sp = o.speed || 1, raf = null, px = .5, py = .5, on = !o.hover;
    if (o.glare) {
      if (getComputedStyle(el).position === 'static') el.style.position = 'relative';
      var g = document.createElement('span'); g.className = 'pb-glare'; g.setAttribute('aria-hidden', 'true');
      g.style.setProperty('--pb-glare', o.glare); el.appendChild(g);
    }
    el.style.transition = 'transform .6s cubic-bezier(.16,1,.3,1)';
    function apply() {
      raf = null;
      var x = (px - .5) * 2, y = (py - .5) * 2;
      if (!on) { el.style.transform = ''; el.style.setProperty('--go', '0'); return; }
      if (o.effect === 'move') el.style.transform = 'translate(' + (x * sp * 10).toFixed(2) + 'px,' + (y * sp * 10).toFixed(2) + 'px)';
      else if (o.effect === 'scale') el.style.transform = 'scale(' + (1 + Math.abs(x) * sp * .05).toFixed(4) + ')';
      else el.style.transform = 'perspective(1100px) rotateX(' + (-y * sp * 9).toFixed(2) + 'deg) rotateY(' + (x * sp * 9).toFixed(2) + 'deg)';
      el.style.setProperty('--gx', (px * 100).toFixed(1) + '%'); el.style.setProperty('--gy', (py * 100).toFixed(1) + '%'); el.style.setProperty('--go', '1');
    }
    function move(e) { var r = el.getBoundingClientRect(); px = (e.clientX - r.left) / r.width; py = (e.clientY - r.top) / r.height; if (!raf) raf = requestAnimationFrame(apply); }
    if (o.hover) {
      el.addEventListener('pointerenter', function () { on = true; el.style.transition = 'transform .15s linear'; });
      el.addEventListener('pointermove', move);
      el.addEventListener('pointerleave', function () { on = false; el.style.transition = 'transform .6s cubic-bezier(.16,1,.3,1)'; px = py = .5; apply(); });
    } else window.addEventListener('pointermove', move, { passive: true });
  }
  /** پس‌زمینه بعد از اسکرول / خط پیشرفت / متغیر اسکرول / کلاس وسط صفحه */
  var sbEls = [], progEls = [], varEls = [], centerEls = [], fxTick = false;
  function fxUpdate() {
    fxTick = false;
    var y = window.scrollY || window.pageYOffset, vh = window.innerHeight, mid = vh / 2;
    sbEls.forEach(function (el) { el.classList.toggle('pb-scrolled', y > el.__sbOff); });
    progEls.forEach(function (el) { var r = el.getBoundingClientRect(); el.__bar.style.transform = 'scaleY(' + clamp((mid - r.top) / r.height, 0, 1).toFixed(4) + ')'; });
    varEls.forEach(function (el) { var r = el.getBoundingClientRect(); if (r.bottom < -vh || r.top > 2 * vh) return; el.style.setProperty('--pb-scroll', (-clamp(((r.top + r.height / 2) - mid) / vh, -1, 1)).toFixed(3)); });
    centerEls.forEach(function (el) { var r = el.getBoundingClientRect(); el.classList.toggle('pb-is-current', r.top < mid && r.bottom > mid); });
  }
  function fxRequest() { if (!fxTick) { fxTick = true; requestAnimationFrame(fxUpdate); } }
  function initScrollFx(scan) {
    scan('[data-pb-scrollbg]').forEach(function (el) {
      if (el.__pbSb) return; el.__pbSb = true;
      var v = json(el, 'data-pb-scrollbg-v'); el.__sbOff = parseInt(el.getAttribute('data-pb-scrollbg'), 10) || 0;
      el.style.setProperty('--pb-sbg', v.color || 'transparent'); el.style.setProperty('--pb-sblur', (v.blur || 0) + 'px');
      sbEls.push(el);
    });
    scan('[data-pb-progress]').forEach(function (el) {
      if (el.__pbProg) return; el.__pbProg = true;
      var o = json(el, 'data-pb-progress');
      if (getComputedStyle(el).position === 'static') el.style.position = 'relative';
      var rail = document.createElement('span'); rail.className = 'pb-prog'; rail.setAttribute('aria-hidden', 'true');
      rail.style.cssText = (o.side === 'left' ? 'left:' : 'right:') + (o.offset || 0) + 'px;width:' + (o.width || 1) + 'px;background:' + (o.track || 'transparent');
      var bar = document.createElement('span'); bar.style.background = 'linear-gradient(to bottom, transparent, ' + (o.color || '#ff6a00') + ')';
      rail.appendChild(bar); el.appendChild(rail); el.__bar = bar; progEls.push(el);
    });
    scan('[data-pb-scrollvar]').forEach(function (el) { if (!el.__pbVar) { el.__pbVar = true; varEls.push(el); } });
    scan('[data-pb-center]').forEach(function (el) { if (!el.__pbCen) { el.__pbCen = true; centerEls.push(el); } });
    fxRequest();
  }
  window.addEventListener('scroll', fxRequest, { passive: true });
  window.addEventListener('resize', fxRequest);

  /** «بازگشت به بالا»: حلقه = پیشرفت اسکرول کل صفحه؛ کلیک ⇒ بالای صفحه */
  var bttEls = [];
  function bttUpdate() {
    var max = document.documentElement.scrollHeight - window.innerHeight, p = max > 0 ? Math.min(1, (window.scrollY || 0) / max) : 0;
    bttEls.forEach(function (b) { b.style.setProperty('--p', p.toFixed(4)); });
  }
  function initBtt(el) {
    if (el.__pbInit) return; el.__pbInit = true;
    var b = el.querySelector('.pb-btt__btn');
    b.addEventListener('click', function () { window.scrollTo({ top: 0, behavior: reduceMotion ? 'auto' : 'smooth' }); });
    bttEls.push(b);
    if (bttEls.length === 1) { window.addEventListener('scroll', function () { requestAnimationFrame(bttUpdate); }, { passive: true }); window.addEventListener('resize', bttUpdate); }
    bttUpdate();
  }

  /** ویجت «نوشته‌ها» ‹ فیلتر دسته‌ها + جستجو + ویژه + «بیشتر» (pbPostsFilterWrap) */
  function initPostFilter(w) {
    if (w.__pbInit) return; w.__pbInit = true;
    var items = Array.prototype.slice.call(w.querySelectorAll('.pb-post')), cats = w.querySelectorAll('.pb-posts-cat');
    var ind = w.querySelector('.pb-posts-cats-ind'), input = w.querySelector('.pb-posts-search input');
    var empty = w.querySelector('.pb-posts-empty'), more = w.querySelector('.pb-posts-more'), pp = parseInt(w.dataset.pp, 10) || 0;
    var st = { cat: '', q: '', shown: pp }, featured = w.classList.contains('pb-posts--featured');
    var norm = function (s) { return String(s || '').toLowerCase().replace(/[يى]/g, 'ی').replace(/ك/g, 'ک').replace(/\s+/g, ' ').trim(); };
    try { var u = new URLSearchParams(location.search); st.cat = u.get('cat') || ''; st.q = u.get('q') || ''; if (input) input.value = st.q; } catch (e) {}
    function moveInd() { var on = w.querySelector('.pb-posts-cat[aria-selected="true"]'); if (!ind) return; if (!on) { ind.style.width = '0'; return; } ind.style.left = on.offsetLeft + 'px'; ind.style.width = on.offsetWidth + 'px'; }
    function render() {
      Array.prototype.forEach.call(cats, function (b) { b.setAttribute('aria-selected', b.dataset.cat === st.cat ? 'true' : 'false'); });
      moveInd();
      var q = norm(st.q), plain = !st.cat && !q, n = 0, shownCount = 0;
      items.forEach(function (it) {
        var ok = (!st.cat || it.dataset.cat === st.cat) && (!q || norm(it.dataset.search).indexOf(q) >= 0);
        var feat = featured && plain && ok && n === 0;
        it.classList.toggle('pb-post--featured', feat);
        if (ok) n++;
        var limitIdx = feat ? -1 : shownCount;
        var vis = ok && (!pp || feat || limitIdx < st.shown);
        if (ok && !feat) shownCount++;
        it.hidden = !vis;
      });
      if (empty) empty.hidden = n > 0;
      if (more) more.hidden = !pp || (shownCount <= st.shown);
      try { var u = new URLSearchParams(); if (st.cat) u.set('cat', st.cat); if (st.q) u.set('q', st.q); var s = u.toString(); if (cats.length || input) history.replaceState(null, '', location.pathname + (s ? '?' + s : '')); } catch (e) {}
    }
    Array.prototype.forEach.call(cats, function (b) { b.addEventListener('click', function () { st.cat = b.dataset.cat; st.shown = pp; render(); }); });
    var t = null;
    if (input) input.addEventListener('input', function () { clearTimeout(t); t = setTimeout(function () { st.q = input.value.trim(); st.shown = pp; render(); }, 180); });
    if (more) more.addEventListener('click', function () { st.shown += pp; render(); });
    window.addEventListener('resize', moveInd);
    if (document.fonts && document.fonts.ready) document.fonts.ready.then(moveInd);
    render();
  }

  /** «نوار پیشرفت مطالعه»: پیشرفت خواندن کل صفحه یا المان هدف */
  function initRp(el) {
    if (el.__pbInit) return; el.__pbInit = true;
    var bar = el.querySelector('span'), sel = el.dataset.target, tick = false;
    function upd() {
      tick = false;
      var t = sel ? document.querySelector(sel) : null, p;
      if (t) { var r = t.getBoundingClientRect(), vh = window.innerHeight; p = clamp((vh * .4 - r.top) / Math.max(1, r.height - vh * .4), 0, 1); }
      else { var max = document.documentElement.scrollHeight - window.innerHeight; p = max > 0 ? clamp((window.scrollY || 0) / max, 0, 1) : 0; }
      bar.style.transform = 'scaleX(' + p.toFixed(4) + ')';
    }
    window.addEventListener('scroll', function () { if (!tick) { tick = true; requestAnimationFrame(upd); } }, { passive: true });
    window.addEventListener('resize', upd); upd();
  }

  function boot() {
    var on = window.pbOnScope || function (f) { f(function (s) { return document.querySelectorAll(s); }); };
    on(function (scan) {
      scan('[data-pb-seq]').forEach(initSeq);
      scan('[data-pb-g3d]').forEach(initG3d);
      scan('[data-pb-deck]').forEach(initDeck);
      scan('[data-pb-globe]').forEach(initGlobe);
      scan('[data-pb-mouse]').forEach(initMouse);
      initScrollFx(scan);
      scan('[data-pb-btt]').forEach(initBtt);
      scan('[data-pb-postfilter]').forEach(initPostFilter);
      scan('[data-pb-rp]').forEach(initRp);
    });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot); else boot();
})();
</script>
