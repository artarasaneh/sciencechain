{{-- ═══ runtime مشترک آرت‌منتور — بخش «سر» (CSS پایه‌ی ویجت‌ها + اندازه‌ی واقعی viewport) ═══
     مصرف‌کننده‌ها: render.blade.php (صفحه‌ی آرت‌منتوری کامل، داخل @push('styles')) و
     App\Support\BuilderRuntime (هر جای دیگه‌ی سایت که محتوای آرت‌منتوری رندر می‌شه: الگوهای دلخواه،
     سربرگ/پاورقی آرت‌منتوری). فقط قوانین عمومی — CSS خاص هر صفحه (.site__body، واکنشگرا/دلخواه)
     مال خودِ render.blade.php است.
     ۲۰۲۶-۱۱-۱۰ (کاهش حجم HTML): CSS ثابت runtime دیگر inline نیست — public/css/artmentor/runtime.css و effects.css با
     ?v=filemtime (BuilderRuntime::asset) در کش مرورگر می‌مانند؛ فقط اسکریپت کوچک --pb-vw100 (باید هم‌زمان در <head> اجرا شود) inline است. --}}
  <link rel="stylesheet" href="{{ asset('css/builder-animations.css') }}?v={{ @filemtime(real_public_path('css/builder-animations.css')) ?: 1 }}">
  {{-- Stretch Rows' full-bleed breakout (below) needs the TRUE viewport
       width, but the 100vw CSS unit is defined relative to the initial
       containing block, which on most browsers INCLUDES the vertical
       scrollbar's own width — while document.documentElement.clientWidth
       (and every plain % value elsewhere on the page) EXCLUDES it. On any
       page with a vertical scrollbar this mismatch shifts a 100vw-based
       breakout a few px off the real edge on both sides — invisible on
       its own, but enough to push a small border-radius corner entirely
       off-screen. Measuring the real value in JS and feeding it back in
       as a CSS custom property (with 100vw as the no-JS fallback) is the
       standard fix.
       ⚠️ This block runs synchronously here in <head>, before <body> even
       exists — at that exact instant there's nothing on the page yet to
       force a scrollbar, so clientWidth measures the viewport as if it had
       no scrollbar (the same wrong, scrollbar-included number as 100vw).
       The real value only becomes knowable once <body> has actually laid
       out and the browser has decided whether it needs a scrollbar — hence
       the DOMContentLoaded re-measure below, which is what actually fixes
       it; the initial call just avoids an undefined variable in the
       instant before that fires. Also re-measures on resize/orientation
       change so it stays correct across breakpoints. --}}
  <script>
    (function () {
      function setPbViewportWidth() {
        document.documentElement.style.setProperty('--pb-vw100', document.documentElement.clientWidth + 'px');
      }
      setPbViewportWidth();
      document.addEventListener('DOMContentLoaded', setPbViewportWidth);
      window.addEventListener('resize', setPbViewportWidth);
    })();
  </script>
  <link rel="stylesheet" id="pb-runtime-css" href="{{ \App\Support\BuilderRuntime::asset('css/artmentor/runtime.css') }}">
  {{-- ویجت‌های تودرتو (تب‌بندی/آکاردئون/کاروسل، ۲۰۲۶-۱۲-۰۸) — چیدمان پایه؛ رنگ/فاصله‌ی هر نمونه در <style> خودش --}}
  <link rel="stylesheet" href="{{ \App\Support\BuilderRuntime::asset('css/artmentor/nested.css') }}">
  {{-- ویجت‌های «جلوه‌های تعاملی» (سکانس اسکرول/گالری سه‌بعدی/کارت‌های پشته‌ای/کره‌ی نقطه‌ای) --}}
  @include('artmentor::partials.widget-runtime.effects-css')
