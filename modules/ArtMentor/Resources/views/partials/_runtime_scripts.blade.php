{{-- ═══ runtime مشترک آرت‌منتور — بخش «اسکریپت» (ذرات/انیمیشن ورود/تب/آکاردئون/شمارنده/اسلایدرها/سبد منو/...) ═══
     مصرف‌کننده‌ها: render.blade.php (داخل @push('scripts')، با $page) و App\Support\BuilderRuntime::tail()
     (بدون $page — محتوای آرت‌منتوری داخل صفحه‌های قالب). همه‌ی اسکن‌ها با pbOnScope ثبت شدن، پس
     window.pbInitScope(root) محتوایی رو که دیرتر وارد DOM می‌شه هم راه می‌ندازه.
     ۲۰۲۶-۱۱-۱۰ (کاهش حجم HTML): کد ثابت runtime دیگر inline نیست — public/js/artmentor/runtime-core.js، runtime-widgets.js
     و effects.js با ?v=filemtime (BuilderRuntime::asset) در کش مرورگر؛ اسکریپت‌های کلاسیک هم‌زمان در همان جای قبلی ⇒ ترتیب/زمان
     اجرا و مرز خطای هر بلوک دقیقاً مثل قبل. CSS بلوک «Image Carousel/اسلاید» به public/css/artmentor/runtime.css رفت. --}}
  <script>
    // endpointهای صفحه‌محور ویجت‌های «سبد خرید منو»/«محصولات»: شناسه‌ی برگه از نزدیک‌ترین [data-pb-page]
    // (الگوها/سربرگ/پاورقی آرت‌منتوری داخل صفحه‌های قالب)، وگرنه برگه‌ی آرت‌منتوری همین صفحه.
    window.PB_WIDGET_PAGE_URLS = { cart: @json(\Illuminate\Support\Facades\Route::has('builder.cart-menu.widget-page') ? route('builder.cart-menu.widget-page', '__PBPAGE__') : ''), products: @json(\Illuminate\Support\Facades\Route::has('builder.products.widget-page') ? route('builder.products.widget-page', '__PBPAGE__') : ''), loopgrid: @json(\Illuminate\Support\Facades\Route::has('builder.loop-grid.widget-page') ? route('builder.loop-grid.widget-page', '__PBPAGE__') : ''), posts: @json(\Illuminate\Support\Facades\Route::has('builder.posts.widget-page') ? route('builder.posts.widget-page', '__PBPAGE__') : '') };
    window.PB_DEFAULT_PAGE = @json(isset($page) && $page ? $page->getRouteKey() : null);
    window.pbWidgetPageUrl = function (kind, el) {
      var w = el && el.closest ? el.closest('[data-pb-page]') : null;
      var id = w ? w.getAttribute('data-pb-page') : window.PB_DEFAULT_PAGE;
      return window.PB_WIDGET_PAGE_URLS[kind].replace('__PBPAGE__', encodeURIComponent(id));
    };
    // ۲۰۲۶-۱۱-۱۰: مقادیر پویایی که runtime استاتیک (public/js/artmentor/*.js) لازم دارد
    window.PB_CSRF = @json(csrf_token());
    window.PB_PARTICLES_URL = @json(\Illuminate\Support\Facades\Vite::asset('resources/js/bs-particles.js'));
  </script>

  {{-- ۲۰۲۶-۱۱-۰۹ سئو فاز ۳: tsParticles self-hosted (resources/js/bs-particles.js) فقط وقتی [data-particles] در صفحه هست — pbLoadParticles در runtime-core.js --}}
  <script src="{{ \App\Support\BuilderRuntime::asset('js/artmentor/runtime-core.js') }}"></script>
  <script src="{{ \App\Support\BuilderRuntime::asset('js/artmentor/runtime-widgets.js') }}"></script>
  {{-- ویجت‌های «جلوه‌های تعاملی» — runtime سایت --}}
  @include('artmentor::partials.widget-runtime.scripts')
  {{-- ویجت «نمونه کار»: فیلتر متحرک و مَیسونری (کد خودمان، ۲۰۲۶-۱۲-۰۸) — همین فایل در کانواس ویرایشگر هم لود می‌شود --}}
  <script src="{{ \App\Support\BuilderRuntime::asset('js/artmentor/portfolio.js') }}"></script>
  {{-- ویجت‌های تودرتو: تب‌بندی/آکاردئون/کاروسل (کیبورد، انیمیشن، اسلایدها) — window.pbNested؛ کانواس نسخه‌ی ۲ هم همین را دارد --}}
  <script src="{{ \App\Support\BuilderRuntime::asset('js/artmentor/nested.js') }}"></script>
