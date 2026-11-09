{{-- ═══ runtime مشترک آرت‌منتور — بخش «سر» (CSS پایه‌ی ویجت‌ها + اندازه‌ی واقعی viewport) ═══
     مصرف‌کننده‌ها: render.blade.php (صفحه‌ی آرت‌منتوری کامل، داخل @push('styles')) و
     App\Support\BuilderRuntime (هر جای دیگه‌ی سایت که محتوای آرت‌منتوری رندر می‌شه: الگوهای دلخواه،
     سربرگ/پاورقی آرت‌منتوری). فقط قوانین عمومی — CSS خاص هر صفحه (.site__body، واکنشگرا/دلخواه)
     مال خودِ render.blade.php است. --}}
  <link rel="stylesheet" href="{{ asset('css/builder-animations.css') }}?v={{ @filemtime(real_public_path('css/builder-animations.css')) ?: 1 }}">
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
  <style id="pb-runtime-css">
    @@media (min-width: 1025px) { .pb-hide-desktop { display:none !important; } }
    @@media (min-width: 768px) and (max-width: 1024px) { .pb-hide-tablet { display:none !important; } }
    @@media (max-width: 767px) { .pb-hide-mobile { display:none !important; } }
    /* LOOP CAROUSEL — base visual styling (functional layout is inline
       per-instance in pbRenderLoopCarouselItems(); این‌ها فقط ظاهر ثابت
       فلش/نقاط‌ان که نیازی به دیتای per-instance ندارن). */
    .pb-loop-carousel-arrow {
      position: absolute; top: 50%; transform: translateY(-50%);
      background: rgba(0,0,0,.45); color: #fff; border: none; border-radius: 50%;
      width: 36px; height: 36px; cursor: pointer; font-size: 15px;
      display: flex; align-items: center; justify-content: center; z-index: 2;
    }
    .pb-loop-carousel-arrow--prev { right: 10px; }
    .pb-loop-carousel-arrow--next { left: 10px; }
    .pb-loop-carousel-dots {
      display: flex; justify-content: center; gap: 6px; margin-top: 14px;
    }
    .pb-loop-carousel-dot {
      width: 9px; height: 9px; border-radius: 50%; border: none; padding: 0;
      cursor: pointer; background: #cbd5e1; transition: background .2s;
    }
    .pb-loop-carousel-dot.active { background: #1967d2; }
    .pb-loop-carousel-track.pb-no-transition { transition: none !important; }
    /* ادامه ۱۸۲/۱۸۳ — 🐛 رفع باگ واقعی گزارش‌شده: «نمایش در حالت شناور»
       اولش با خالص :hover ساخته شده بود. وقتی arrowsInside/dotsInside
       خاموشه (پیش‌فرض)، فلش/نقطه بیرون از جعبه‌ی اصلی کاروسل می‌شینن
       (افست منفی) — یعنی بین لبه‌ی واقعیِ کاروسل و جایی که فلش/نقطه
       شروع می‌شه یک «ناحیه‌ی مرده» خالی هست که هیچ عنصری توش نیست. با
       عبور موس از این ناحیه (حتی یک لحظه، حین رفتن از روی اسلایدها به
       سمت خودِ نقطه‌ها) کلاس :hover ریشه قطع می‌شه و opacity فوراً صفر
       می‌شه — درست همون لحظه‌ای که موس داره به فلش/نقطه می‌رسه، انگار
       «با نزدیک‌شدن موس ناپدید می‌شن». دقیقاً همون کلاس مشکلِ «ناحیه‌ی
       مرده‌ی هاور» که قبلاً برای زیرمنوی nav-menu هم پیش اومده بود
       (ادامه ۱۵۵) — رفع مشابه: به‌جای :hover خام، یک کلاس JS-محور
       (.pb-hover-active) با یک مهلت کوتاه (grace period) قبل از مخفی
       شدن، تا عبور کوتاه از ناحیه‌ی مرده اصلاً حس نشه. */
    .pb-loop-carousel[data-arrows-hover="1"] .pb-loop-carousel-arrow { opacity: 0; transition: opacity .2s ease; }
    .pb-loop-carousel[data-arrows-hover="1"].pb-hover-active .pb-loop-carousel-arrow { opacity: 1; }
    .pb-loop-carousel[data-dots-hover="1"] .pb-loop-carousel-dots { opacity: 0; transition: opacity .2s ease; }
    .pb-loop-carousel[data-dots-hover="1"].pb-hover-active .pb-loop-carousel-dots { opacity: 1; }
    /* ادامه ۱۸۳ — «طرح‌ها»ی نقطه‌ها (۷ حالت). «پیش‌فرض» عمداً چیزی
       override نمی‌کنه — دقیقاً همون .pb-loop-carousel-dot پایه (که خودِ
       چرخ‌وفلک حلقه هم ازش استفاده می‌کنه، رگرسیون‌نگرفتنش تضمینه). */
    .pb-dots--circle .pb-loop-carousel-dot { width: 7px; height: 7px; transition: all .2s; }
    .pb-dots--circle .pb-loop-carousel-dot.active { width: 11px; height: 11px; }
    .pb-dots--circle2 .pb-loop-carousel-dot { background: transparent; border: 2px solid #cbd5e1; box-sizing: border-box; }
    .pb-dots--circle2 .pb-loop-carousel-dot.active { background: #1967d2; border-color: #1967d2; }
    .pb-dots--ring .pb-loop-carousel-dot.active { box-shadow: 0 0 0 3px rgba(25,103,210,.25); }
    .pb-dots--square .pb-loop-carousel-dot { border-radius: 2px; }
    .pb-dots--diamond .pb-loop-carousel-dot { border-radius: 2px; transform: rotate(45deg); }
    .pb-dots--line .pb-loop-carousel-dot { width: 12px; height: 3px; border-radius: 2px; transition: all .2s; }
    .pb-dots--line .pb-loop-carousel-dot.active { width: 22px; }
    /* ادامه ۱۸۵ — «غیرفعال‌سازی لینک‌های اسلاید؟» */
    .pb-loop-carousel--no-links .pb-loop-carousel-slide a { pointer-events: none; }
  </style>
  {{-- ویجت‌های «جلوه‌های تعاملی» (سکانس اسکرول/گالری سه‌بعدی/کارت‌های پشته‌ای/کره‌ی نقطه‌ای) --}}
  @include('artmentor::partials.widget-runtime.effects-css')
