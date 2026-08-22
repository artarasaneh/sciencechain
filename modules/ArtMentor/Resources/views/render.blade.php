@include('artmentor::partials._render_functions')

@php
$allContainers = $page->config['containers'] ?? [];
$responsiveCss = pbBuildResponsiveCss($allContainers);
$customCss     = pbBuildCustomCss($allContainers);
@endphp

@extends('frontend.layouts.app')

@section('title', $page->title)

@push('styles')
  <link rel="stylesheet" href="{{ asset('css/builder-animations.css') }}">
  <script>
    // Stretch Rows' full-bleed breakout (below) needs the TRUE viewport
    // width, but the 100vw CSS unit is defined relative to the initial
    // containing block, which on most browsers INCLUDES the vertical
    // scrollbar's own width — while document.documentElement.clientWidth
    // (and every plain % value elsewhere on the page) EXCLUDES it. On any
    // page with a vertical scrollbar this mismatch shifts a 100vw-based
    // breakout a few px off the real edge on both sides — invisible on
    // its own, but enough to push a small border-radius corner entirely
    // off-screen. Measuring the real value in JS and feeding it back in
    // as a CSS custom property (with 100vw as the no-JS fallback) is the
    // standard fix.
    // ⚠️ This block runs synchronously here in <head>, before <body> even
    // exists — at that exact instant there's nothing on the page yet to
    // force a scrollbar, so clientWidth measures the viewport as if it had
    // no scrollbar (the same wrong, scrollbar-included number as 100vw).
    // The real value only becomes knowable once <body> has actually laid
    // out and the browser has decided whether it needs a scrollbar — hence
    // the DOMContentLoaded re-measure below, which is what actually fixes
    // it; the initial call just avoids an undefined variable in the
    // instant before that fires. Also re-measures on resize/orientation
    // change so it stays correct across breakpoints.
    (function () {
      function setPbViewportWidth() {
        document.documentElement.style.setProperty('--pb-vw100', document.documentElement.clientWidth + 'px');
      }
      setPbViewportWidth();
      document.addEventListener('DOMContentLoaded', setPbViewportWidth);
      window.addEventListener('resize', setPbViewportWidth);
    })();
  </script>
  <style>
    .site__body { padding: 0 !important; }
    @@media (min-width: 1025px) { .pb-hide-desktop { display:none !important; } }
    @@media (min-width: 768px) and (max-width: 1024px) { .pb-hide-tablet { display:none !important; } }
    @@media (max-width: 767px) { .pb-hide-mobile { display:none !important; } }
    /* RESPONSIVE WIDTH/PADDING/MARGIN OVERRIDES */
    {!! $responsiveCss !!}
    /* HOVER + CUSTOM CSS */
    {!! $customCss !!}
  </style>
@endpush

@section('page-content')
  @foreach($page->config['containers'] ?? [] as $container)
    {!! renderContainer($container) !!}
  @endforeach
@endsection

@push('scripts')

  <!-- Particles + entrance animation runtime (lightweight, public version) -->
  <script src="https://cdn.jsdelivr.net/npm/tsparticles@2/tsparticles.bundle.min.js"></script>
  <script>
    // IntersectionObserver for entrance animations
    document.querySelectorAll('[data-entrance]').forEach(el => {
      const obs = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
          if (entry.isIntersecting) {
            const anim = el.dataset.entrance;
            const duration = el.dataset.entranceDuration || 1000;
            const delay = el.dataset.entranceDelay || 0;
            el.style.animationDuration = duration + 'ms';
            el.style.animationDelay = delay + 'ms';
            el.classList.add('pb-anim-' + anim);
            obs.disconnect();
          }
        });
      }, { threshold: 0.2 });
      obs.observe(el);
    });
    // Block reveal
    document.querySelectorAll('[data-reveal]').forEach(el => {
      const obs = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
          if (entry.isIntersecting) {
            el.classList.add('pb-reveal-active');
            obs.disconnect();
          }
        });
      }, { threshold: 0.2 });
      obs.observe(el);
    });
    // Particles
    document.querySelectorAll('[data-particles]').forEach(el => {
      const cfg = JSON.parse(el.dataset.particles);
      tsParticles.load(el.id, {
        particles: {
          number:  { value: cfg.density },
          color:   { value: cfg.color },
          move:    { speed: cfg.speed },
          opacity: { value: cfg.opacity ?? 1 },
          shape:   { type: cfg.shape || 'circle' },
          size:    { value: { min: cfg.sizeMin ?? 2, max: cfg.sizeMax ?? 5 } }
        },
        background: { color: 'transparent' }
      });
    });
    // Scroll parallax (lightweight)
    const parallaxEls = document.querySelectorAll('[data-parallax]');
    if (parallaxEls.length) {
      window.addEventListener('scroll', () => {
        requestAnimationFrame(() => {
          parallaxEls.forEach(el => {
            const cfg = JSON.parse(el.dataset.parallax);
            const rect = el.getBoundingClientRect();
            const progress = 1 - (rect.top / window.innerHeight);
            const offset = (progress - 0.5) * cfg.speed * 50;
            el.style.transform = cfg.direction === 'horizontal'
              ? `translateX(${offset}px)` : `translateY(${offset}px)`;
          });
        });
      });
    }
  </script>

  <!-- ── Widget interactive JS: Tabs / Accordion / Countdown / Counter ── -->
  <script>
    // ── TABS ──────────────────────────────────────────────────────────────
    function pbSwitchTab(uid, idx, btn) {
      var tabContainer = btn.parentElement;
      var contentWrap = tabContainer.nextElementSibling;
      if (!contentWrap) return;
      // deactivate all buttons — restore inactive styles from data attributes
      tabContainer.querySelectorAll('button[data-tab]').forEach(function(b) {
        b.style.fontWeight = b.dataset.inactiveWeight || '500';
        b.style.background = b.dataset.inactiveBg || '#f1f5f9';
        b.style.color = b.dataset.inactiveColor || '#374151';
      });
      // activate clicked button
      btn.style.fontWeight = btn.dataset.activeWeight || '700';
      btn.style.background = btn.dataset.activeBg || '#6366f1';
      btn.style.color = btn.dataset.activeColor || '#ffffff';
      // hide all content panels, show active
      contentWrap.querySelectorAll('[id^="' + uid + '_content_"]').forEach(function(el) {
        el.style.display = 'none';
      });
      var active = document.getElementById(uid + '_content_' + idx);
      if (active) active.style.display = 'block';
    }

    // ── ACCORDION ─────────────────────────────────────────────────────────
    function pbToggleAcc(contentId, headerEl) {
      var content = document.getElementById(contentId);
      if (!content) return;
      var isOpen = content.style.display !== 'none';
      content.style.display = isOpen ? 'none' : 'block';
      var icon = headerEl.querySelector('i[data-icon-open]');
      if (icon) {
        icon.className = isOpen ? icon.dataset.iconClose : icon.dataset.iconOpen;
      }
    }

    // ── TOGGLE (independent items) ─────────────────────────────────────────
    function pbToggleItem(contentId, headerEl) {
      var content = document.getElementById(contentId);
      if (!content) return;
      var isOpen = content.style.display !== 'none';
      content.style.display = isOpen ? 'none' : 'block';
      var icon = headerEl.querySelector('i[data-icon-open]');
      if (icon) {
        icon.className = isOpen ? icon.dataset.iconClose : icon.dataset.iconOpen;
      }
    }

    // ── IMAGE CAROUSEL ────────────────────────────────────────────────────
    function pbCarGo(uid, idx) {
      var car = document.getElementById(uid);
      if (!car) return;
      var count = parseInt(car.dataset.count) || 1;
      idx = ((idx % count) + count) % count;
      car.dataset.current = idx;
      car.querySelectorAll('img[data-slide]').forEach(function(img) {
        img.style.opacity = parseInt(img.dataset.slide) === idx ? '1' : '0';
      });
      var dots = car.querySelectorAll('[id^="' + uid + '_dot_"]');
      dots.forEach(function(d, i) {
        d.style.background = i === idx ? '#fff' : 'rgba(255,255,255,.5)';
      });
    }
    function pbCarPrev(uid) {
      var car = document.getElementById(uid);
      if (!car) return;
      pbCarGo(uid, parseInt(car.dataset.current || 0) - 1);
    }
    function pbCarNext(uid) {
      var car = document.getElementById(uid);
      if (!car) return;
      pbCarGo(uid, parseInt(car.dataset.current || 0) + 1);
    }
    document.querySelectorAll('[data-autoplay="1"][data-interval]').forEach(function(car) {
      var interval = parseInt(car.dataset.interval) || 3000;
      var timer = setInterval(function() { pbCarNext(car.id); }, interval);
      car.addEventListener('mouseenter', function() { clearInterval(timer); });
      car.addEventListener('mouseleave', function() { timer = setInterval(function() { pbCarNext(car.id); }, interval); });
    });

    // ── READ MORE ─────────────────────────────────────────────────────────
    function pbToggleReadMore(uid) {
      var preview = document.getElementById(uid + '_preview');
      var full    = document.getElementById(uid + '_full');
      var btn     = document.getElementById(uid + '_btn');
      if (!preview || !full || !btn) return;
      var expanded = full.style.display !== 'none';
      preview.style.display = expanded ? 'block' : 'none';
      full.style.display    = expanded ? 'none'  : 'block';
      btn.textContent = expanded ? btn.dataset.more : btn.dataset.less;
    }

    // ── COUNTER ANIMATION ─────────────────────────────────────────────────
    document.querySelectorAll('[data-target][data-duration]').forEach(function(el) {
      var target = parseInt(el.dataset.target) || 0;
      var duration = parseInt(el.dataset.duration) || 2000;
      var prefix = '', suffix = '';
      var full = el.textContent;
      // extract prefix/suffix from rendered text
      var m = full.match(/^(.*?)(\d+)(.*?)$/);
      if (m) { prefix = m[1]; suffix = m[3]; }
      var start = null;
      var obs = new IntersectionObserver(function(entries) {
        entries.forEach(function(entry) {
          if (entry.isIntersecting) {
            obs.disconnect();
            function step(ts) {
              if (!start) start = ts;
              var progress = Math.min((ts - start) / duration, 1);
              var ease = 1 - Math.pow(1 - progress, 3);
              el.textContent = prefix + Math.round(target * ease) + suffix;
              if (progress < 1) requestAnimationFrame(step);
            }
            requestAnimationFrame(step);
          }
        });
      }, {threshold: 0.3});
      obs.observe(el);
    });

    // ── COUNTDOWN ─────────────────────────────────────────────────────────
    document.querySelectorAll('[data-target]').forEach(function(el) {
      if (!el.id.startsWith('cd_') || !el.dataset.target) return;
      var uid = el.id;
      var targetDate = new Date(el.dataset.target).getTime();
      if (isNaN(targetDate)) return;
      function update() {
        var now = Date.now();
        var diff = Math.max(0, targetDate - now);
        var days    = Math.floor(diff / 86400000);
        var hours   = Math.floor((diff % 86400000) / 3600000);
        var minutes = Math.floor((diff % 3600000)  / 60000);
        var seconds = Math.floor((diff % 60000)    / 1000);
        function pad(n) { return String(n).padStart(2, '0'); }
        ['days','hours','minutes','seconds'].forEach(function(k, i) {
          var v = [days, hours, minutes, seconds][i];
          var block = document.getElementById(uid + '_' + k);
          if (block) block.querySelector('.cd-digit').textContent = pad(v);
        });
        if (diff > 0) setTimeout(update, 1000);
      }
      update();
    });

    // ── FORM SUBMIT (Builder Contact Forms) ──────────────────────────────────
    function pbFormSubmit(e, widgetId) {
      e.preventDefault();
      var form = e.target;
      var success = document.getElementById('success_' + widgetId);
      var error   = document.getElementById('error_' + widgetId);
      var btn     = form.querySelector('button[type="submit"]');
      var originalText = btn ? btn.textContent : '';

      if (success) success.style.display = 'none';
      if (error)   error.style.display   = 'none';
      if (btn) { btn.disabled = true; btn.textContent = 'در حال ارسال...'; }

      var data = new FormData(form);
      data.set('_token', '{{ csrf_token() }}');

      fetch('/form-submit', {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
        body: data
      })
      .then(function(r) { return r.json(); })
      .then(function(res) {
        if (res.success) {
          if (success) { success.style.display = 'block'; }
          form.reset();
        } else {
          if (error) { error.style.display = 'block'; }
        }
      })
      .catch(function() { if (error) error.style.display = 'block'; })
      .finally(function() {
        if (btn) { btn.disabled = false; btn.textContent = originalText; }
      });
    }

    // ── LIGHTBOX (pure JS, no jQuery) ─────────────────────────────────────
    (function() {
      var links = document.querySelectorAll('[data-lightbox]');
      if (!links.length) return;
      // collect galleries
      var galleries = {};
      links.forEach(function(a) {
        var g = a.dataset.lightbox;
        if (!galleries[g]) galleries[g] = [];
        galleries[g].push(a);
      });
      // build overlay
      var ov = document.createElement('div');
      ov.style.cssText = 'position:fixed;inset:0;background:rgba(0,0,0,.88);z-index:99999;display:none;align-items:center;justify-content:center';
      var img = document.createElement('img');
      img.style.cssText = 'max-width:90vw;max-height:88vh;object-fit:contain;border-radius:6px;box-shadow:0 0 40px rgba(0,0,0,.6)';
      var close = document.createElement('div');
      close.innerHTML = '&#10005;';
      close.style.cssText = 'position:absolute;top:16px;left:16px;color:#fff;font-size:28px;cursor:pointer;line-height:1;user-select:none';
      var cap = document.createElement('div');
      cap.style.cssText = 'position:absolute;bottom:16px;left:50%;transform:translateX(-50%);color:#fff;font-size:13px;opacity:.8;text-align:center;pointer-events:none';
      ov.append(img, close, cap);
      document.body.appendChild(ov);
      var cur = null, curGroup = null;
      function show(a) {
        cur = a; curGroup = galleries[a.dataset.lightbox];
        img.src = a.href;
        cap.textContent = a.dataset.title || '';
        ov.style.display = 'flex';
        document.body.style.overflow = 'hidden';
      }
      function hide() {
        ov.style.display = 'none';
        document.body.style.overflow = '';
      }
      function nav(dir) {
        if (!curGroup) return;
        var i = curGroup.indexOf(cur) + dir;
        if (i < 0) i = curGroup.length - 1;
        if (i >= curGroup.length) i = 0;
        show(curGroup[i]);
      }
      ov.addEventListener('click', function(e) { if (e.target === ov) hide(); });
      close.addEventListener('click', hide);
      document.addEventListener('keydown', function(e) {
        if (ov.style.display === 'none') return;
        if (e.key === 'Escape') hide();
        if (e.key === 'ArrowRight') nav(-1);
        if (e.key === 'ArrowLeft') nav(1);
      });
      links.forEach(function(a) {
        a.addEventListener('click', function(e) { e.preventDefault(); show(a); });
      });
    })();
  </script>
@endpush
