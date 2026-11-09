{{-- ═══ runtime مشترک آرت‌منتور — بخش «اسکریپت» (ذرات/انیمیشن ورود/تب/آکاردئون/شمارنده/اسلایدرها/سبد منو/...) ═══
     مصرف‌کننده‌ها: render.blade.php (داخل @push('scripts')، با $page) و App\Support\BuilderRuntime::tail()
     (بدون $page — محتوای آرت‌منتوری داخل صفحه‌های قالب). همه‌ی اسکن‌ها با pbOnScope ثبت شدن، پس
     window.pbInitScope(root) محتوایی رو که دیرتر وارد DOM می‌شه هم راه می‌ندازه. --}}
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
  </script>

  {{-- ۲۰۲۶-۱۱-۰۹ سئو فاز ۳: قبلاً tsParticles از cdn.jsdelivr.net و render-blocking روی هر صفحه‌ی دارای محتوای
       آرت‌منتوری لود می‌شد (نقض قانون «بدون CDN» + کند کردن همه‌ی صفحه‌ها، حتی بدون ذرات). حالا همان tsParticles 2.x
       self-hosted (resources/js/bs-particles.js، مشترک با ذرات قالب) فقط وقتی [data-particles] در صفحه هست، بعداً لود می‌شود. --}}
  <script>
    window.pbLoadParticles = window.pbLoadParticles || function (cb) {
      if (window.pbParticlesLoad) { cb(); return; }
      window.addEventListener('bsParticlesReady', cb, { once: true });
      if (!document.getElementById('bsParticlesLib')) {
        var s = document.createElement('script'); s.type = 'module'; s.id = 'bsParticlesLib';
        s.src = @json(\Illuminate\Support\Facades\Vite::asset('resources/js/bs-particles.js'));
        document.head.appendChild(s);
      }
    };
    // ── «سرعت و عملکرد ‹ عناصر سازنده صفحه بدون سئو» (۲۰۲۶-۱۰-۰۶) ──────────
    // هر اسکن اولیه‌ی این runtime (پیدا کردن ویجت‌ها/کانتینرها و بستن
    // listener/تایمر/موقعیت اولیه) با pbOnScope ثبت می‌شه: یک‌بار همین الان
    // روی کل سند، و دوباره با pbInitScope(root) فقط روی فرزندان یک کانتینرِ
    // «رندر با تأخیر» که بعداً از <template> ساخته می‌شن — بدون اجرای دوباره
    // روی ویجت‌هایی که قبلاً راه‌اندازی شدن (listener/تایمر تکراری).
    window.pbScopeInits = window.pbScopeInits || [];
    window.pbOnScope = function (init) {
      window.pbScopeInits.push(init);
      init(function (sel) { return document.querySelectorAll(sel); });
    };
    window.pbInitScope = function (root) {
      // کانتینرِ تأخیریِ تودرتو که زودتر از والدش ساخته و راه‌اندازی شده
      // (data-pb-scoped خودش) از اسکن والد کنار گذاشته می‌شه ⇒ هیچ‌وقت دوبار.
      root.setAttribute('data-pb-scoped', '');
      var scan = function (sel) {
        var list = Array.prototype.filter.call(root.querySelectorAll(sel), function (el) {
          return el.closest('[data-pb-scoped]') === root;
        });
        if (root.matches && root.matches(sel)) list.unshift(root);
        return list;
      };
      window.pbScopeInits.forEach(function (init) { init(scan); });
    };
    // IntersectionObserver for entrance animations
    // 🐛 ۲۰۲۶-۱۱-۰۸ — المان بلندتر از ۵ برابر صفحه (مثلاً ستون متن بلند روی موبایل) هیچ‌وقت به ۲۰٪ دیده‌شدن
    // نمی‌رسید ⇒ انیمیشن هرگز اجرا نمی‌شد و با «ظهور نرم» (پیش‌فرض پنهان) کل محتوا نامرئی می‌ماند.
    // حالا: ۲۰٪ خودِ المان یا ۲۰٪ ارتفاع صفحه، هر کدام زودتر.
    pbOnScope(function (scan) { scan('[data-entrance]').forEach(el => {
      const obs = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
          if (entry.isIntersecting && (entry.intersectionRatio >= 0.2 || entry.intersectionRect.height >= window.innerHeight * 0.2)) {
            const anim = el.dataset.entrance;
            const duration = el.dataset.entranceDuration || 1000;
            const delay = el.dataset.entranceDelay || 0;
            el.style.animationDuration = duration + 'ms';
            el.style.animationDelay = delay + 'ms';
            el.classList.add('pb-anim-' + anim);
            obs.disconnect();
          }
        });
      }, { threshold: [0, 0.02, 0.05, 0.1, 0.2] });
      obs.observe(el);
    }); });
    // Block reveal
    pbOnScope(function (scan) { scan('[data-reveal]').forEach(el => {
      const obs = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
          if (entry.isIntersecting) {
            el.classList.add('pb-reveal-active');
            obs.disconnect();
          }
        });
      }, { threshold: 0.2 });
      obs.observe(el);
    }); });
    // Particles
    pbOnScope(function (scan) { const pEls = scan('[data-particles]'); if (!pEls.length) return; window.pbLoadParticles(function () { pEls.forEach(el => {
      const cfg = JSON.parse(el.dataset.particles);
      window.pbParticlesLoad(el.id, {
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
    }); }); });
    // Scroll parallax (lightweight)
    pbOnScope(function (scan) {
    const parallaxEls = scan('[data-parallax]');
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
    });
  </script>

  <!-- ── Image Carousel base CSS ──────────────────────────────────────────
       ادامه‌ی رفع باگ: ترنزیشن ترک باید فقط از طریق CSS تعریف بشه، نه
       inline style — دقیقاً همون درسِ مستندشده‌ی «چرخ‌وفلک حلقه» (پایین‌تر)
       که یک‌بار قبلاً همین باگ رو داشت و رفع کرد؛ اینجا با فراموشی همون
       درس، دوباره تکرار شده بود: تنظیم مستقیم `track.style.transition`
       برای غیرفعال‌کردن موقتِ انیمیشن (موقع snap-back)، ترنزیشن پایه رو
       برای همیشه پاک می‌کرد و `transitionend` دیگه هیچ‌وقت شلیک نمی‌شد —
       یعنی چرخش نامحدود هیچ‌وقت snap-back نمی‌شد و `current` بی‌نهایت رشد
       می‌کرد (دقیقاً همون «سرعت به‌هم‌ریخته»/«چیزی نشون داده نمی‌شه»ی
       گزارش‌شده). رفع شد با یک کلاس موقتِ `!important`، نه دستکاری inline. -->
  <style>
    .pb-image-carousel-track { transition: transform .4s ease; }
    .pb-image-carousel-track.pb-imgcar-no-transition { transition: none !important; }
    /* مدت زمان transform ترک اسلاید (حالت «اسلاید») و opacity هر اسلاید
       (حالت «محو») از این به بعد inline و مخصوص هر نمونه‌ست («سرعت حرکت
       (ms)» ریجه — چون چند ویجت اسلاید ممکنه هم‌زمان روی یک صفحه با
       سرعت‌های متفاوت باشن، یک قانون CSS مشترک دیگه کافی نیست. کلاس زیر
       فقط برای غیرفعال‌سازی موقتِ transition موقع snap-back لازمه —
       دقیقاً همون درسِ «چرخ‌وفلک حلقه»/«چرخ‌وفلک تصویر» بالا. */
    .pb-slides-track.pb-slides-no-transition { transition: none !important; }
    /* ادامه ۱۸۳ — اسپینر صفحه‌بندی AJAX «شبکه حلقه» (روی کلیک/اسکرول بی‌نهایت) */
    @keyframes pbSpin { from { transform: rotate(0deg); } to { transform: rotate(360deg); } }
    @keyframes pbSlideAnimFade { from { opacity: 0; } to { opacity: 1; } }
    @keyframes pbSlideAnimUp { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: translateY(0); } }
    @keyframes pbSlideAnimDown { from { opacity: 0; transform: translateY(-30px); } to { opacity: 1; transform: translateY(0); } }
    @keyframes pbSlideAnimRight { from { opacity: 0; transform: translateX(-30px); } to { opacity: 1; transform: translateX(0); } }
    @keyframes pbSlideAnimLeft { from { opacity: 0; transform: translateX(30px); } to { opacity: 1; transform: translateX(0); } }
    @keyframes pbSlideAnimZoom { from { opacity: 0; transform: scale(.85); } to { opacity: 1; transform: scale(1); } }
    /* کلاس pb-slide-anim-play با JS به‌ازای هر بار فعال‌شدنِ اسلاید toggle
       می‌شه (remove+reflow+add) تا انیمیشن هر بار از نو پخش بشه — یک
       attribute selector ساده فقط یک‌بار (موقع لود صفحه) پخش می‌شد. */
    .pb-slides-content[data-pb-slide-anim="fade"].pb-slide-anim-play { animation: pbSlideAnimFade .7s ease both; }
    .pb-slides-content[data-pb-slide-anim="up"].pb-slide-anim-play { animation: pbSlideAnimUp .7s ease both; }
    .pb-slides-content[data-pb-slide-anim="down"].pb-slide-anim-play { animation: pbSlideAnimDown .7s ease both; }
    .pb-slides-content[data-pb-slide-anim="right"].pb-slide-anim-play { animation: pbSlideAnimRight .7s ease both; }
    .pb-slides-content[data-pb-slide-anim="left"].pb-slide-anim-play { animation: pbSlideAnimLeft .7s ease both; }
    .pb-slides-content[data-pb-slide-anim="zoom"].pb-slide-anim-play { animation: pbSlideAnimZoom .7s ease both; }
  </style>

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

    // ── IMAGE CAROUSEL (بازطراحی ۲۰۲۶-۰۹-۱۹) ────────────────────────────────
    // نسخه‌ی ساده‌شده‌ی همون تکنیک اثبات‌شده‌ی «چرخ‌وفلک حلقه» پایین‌تر (ترک
    // واقعی + کلون‌های سرور-ساخته برای چرخش بی‌درز + snap-back بی‌صدا روی
    // transitionend) — مستقل و مخصوص همین ویجت، بدون وابستگی به pbLoopCar*.
    function pbImgCarSlideWidth(car) {
      var vp = car.querySelector('.pb-image-carousel-viewport');
      var spv = parseInt(car.dataset.spv) || 1;
      var gap = parseInt(car.dataset.gap) || 0;
      if (!vp) return 0;
      return (vp.clientWidth - gap * (spv - 1)) / spv;
    }
    function pbImgCarSyncSlideWidths(car) {
      var w = pbImgCarSlideWidth(car);
      car.querySelectorAll('.pb-image-carousel-slide').forEach(function (s) {
        s.style.width = w + 'px';
      });
    }
    function pbImgCarUpdateDots(car, realIndex) {
      car.querySelectorAll('.pb-image-carousel-dot').forEach(function (d, i) {
        d.style.background = i === realIndex ? '#fff' : 'rgba(255,255,255,.5)';
      });
    }
    function pbImgCarSetPosition(car, index, animate) {
      var track = car.querySelector('.pb-image-carousel-track');
      if (!track) return;
      pbImgCarSyncSlideWidths(car); // همیشه تازه محاسبه می‌شه — هیچ‌وقت stale/صفر نمی‌مونه
      var w = pbImgCarSlideWidth(car);
      var gap = parseInt(car.dataset.gap) || 0;
      if (!animate) track.classList.add('pb-imgcar-no-transition');
      track.style.transform = 'translateX(' + (-index * (w + gap)) + 'px)';
      car.dataset.current = index;
      if (!animate) {
        void track.offsetWidth;
        track.classList.remove('pb-imgcar-no-transition');
      }
      var clones = parseInt(car.dataset.leadingClones) || 0;
      var realCount = parseInt(car.dataset.realCount) || 1;
      var realIndex = ((index - clones) % realCount + realCount) % realCount;
      pbImgCarUpdateDots(car, realIndex);
    }
    function pbImgCarStep(car, dir) {
      var current = parseInt(car.dataset.current) || 0;
      var target = current + dir;
      if (car.dataset.infinite !== '1') {
        var realCount = parseInt(car.dataset.realCount) || 0;
        var spv = parseInt(car.dataset.spv) || 1;
        var maxIndex = Math.max(0, realCount - spv);
        target = Math.max(0, Math.min(maxIndex, target));
      } else {
        // ایمنیِ اضافه — حتی اگه snap-backِ transitionend به هر دلیلی
        // شلیک نکنه، اینجا نمی‌ذاریم current هیچ‌وقت نامحدود رشد کنه.
        var clones2 = parseInt(car.dataset.leadingClones) || 0;
        var realCount2 = parseInt(car.dataset.realCount) || 1;
        var total = clones2 * 2 + realCount2;
        if (target < 0 || target >= total) target = ((target % total) + total) % total;
      }
      pbImgCarSetPosition(car, target, true);
    }
    function pbImgCarNext(uid) {
      var car = document.getElementById(uid);
      if (car) pbImgCarStep(car, 1);
    }
    function pbImgCarPrev(uid) {
      var car = document.getElementById(uid);
      if (car) pbImgCarStep(car, -1);
    }
    function pbImgCarGoDot(uid, dotIdx) {
      var car = document.getElementById(uid);
      if (!car) return;
      var clones = parseInt(car.dataset.leadingClones) || 0;
      pbImgCarSetPosition(car, clones + dotIdx, true);
    }
    function pbImgCarAutoTick(uid) {
      var car = document.getElementById(uid);
      if (!car) return;
      if (car.dataset.infinite === '1') { pbImgCarNext(uid); return; }
      var realCount = parseInt(car.dataset.realCount) || 0;
      var spv = parseInt(car.dataset.spv) || 1;
      var current = parseInt(car.dataset.current) || 0;
      var maxIndex = Math.max(0, realCount - spv);
      if (current >= maxIndex) { pbImgCarSetPosition(car, 0, true); }
      else { pbImgCarNext(uid); }
    }
    function pbImgCarSnapIfNeeded(car) {
      if (!car || car.dataset.infinite !== '1') return;
      var realCount = parseInt(car.dataset.realCount) || 0;
      var clones = parseInt(car.dataset.leadingClones) || 0;
      var current = parseInt(car.dataset.current) || 0;
      if (current >= clones + realCount) {
        pbImgCarSetPosition(car, current - realCount, false);
      } else if (current < clones) {
        pbImgCarSetPosition(car, current + realCount, false);
      }
    }
    pbOnScope(function (scan) { scan('.pb-image-carousel-track').forEach(function (track) {
      track.addEventListener('transitionend', function (e) {
        if (e.target !== track) return;
        pbImgCarSnapIfNeeded(track.closest('.pb-image-carousel'));
      });
    }); });
    pbOnScope(function (scan) { scan('.pb-image-carousel').forEach(function (car) {
      pbImgCarSetPosition(car, parseInt(car.dataset.current) || 0, false);
    }); });
    window.addEventListener('resize', function () {
      document.querySelectorAll('.pb-image-carousel').forEach(function (car) {
        pbImgCarSetPosition(car, parseInt(car.dataset.current) || 0, false);
      });
    });
    window.addEventListener('load', function () {
      // بازچینشِ عرض بعد از لود کامل تصاویر/فونت — همون fallback ایمنیِ
      // «هیچ‌وقت عرض صفر روی هوا نمونه» که باعث باگ گزارش‌شده‌ی «هیچی
      // نشون داده نمی‌شه» بود.
      document.querySelectorAll('.pb-image-carousel').forEach(function (car) {
        pbImgCarSetPosition(car, parseInt(car.dataset.current) || 0, false);
      });
    });
    pbOnScope(function (scan) { scan('.pb-image-carousel[data-autoplay="1"]').forEach(function (car) {
      var speed = parseInt(car.dataset.autoplaySpeed) || 3000;
      var timer = setInterval(function () { pbImgCarAutoTick(car.id); }, speed);
      if (car.dataset.pauseHover === '1') {
        car.addEventListener('mouseenter', function () { clearInterval(timer); });
        car.addEventListener('mouseleave', function () { timer = setInterval(function () { pbImgCarAutoTick(car.id); }, speed); });
      }
    }); });

    // ── LOOP CAROUSEL (widget «چرخ و فلک حلقه») ─────────────────────────────
    // برخلاف IMAGE CAROUSEL بالا (که یک اسلاید در هر لحظه با فید محو/ظاهر
    // می‌شه)، این یک ترک واقعیِ transform-based با N اسلاید هم‌زمان در دیده،
    // اسکرول چندتایی، و حلقه‌ی بی‌نهایتِ واقعی (کلون‌پدینگ + snap-back بی‌صدا
    // موقع رسیدن به ناحیه‌ی کلون) است — تکنیک استاندارد carousel هایی مثل
    // Swiper/Slick، نه اختراع جدید. عرض واقعی هر اسلاید همیشه با
    // getBoundingClientRect() اندازه‌گیری می‌شه (نه یک درصد ثابت)، پس با
    // تغییر breakpoint (که فقط flex-basis اسلایدها رو با CSS عوض می‌کنه، نه
    // DOM رو) خودکار درست کار می‌کنه.
    function pbLoopCarSlideWidth(car) {
      var track = car.querySelector('.pb-loop-carousel-track');
      var slide = track ? track.querySelector('.pb-loop-carousel-slide') : null;
      if (!slide) return 0;
      var gap = parseFloat(car.dataset.gap) || 0;
      // ادامه ۱۸۵ — «عمودی؟»: فقط برای ویجت محصولات حرفه‌ای
      // (data-vertical="1")؛ چرخ‌وفلک حلقه هیچ‌وقت این attribute رو
      // emit نمی‌کنه، پس این شاخه‌ی جدید براش کاملاً بی‌اثره.
      var rect = slide.getBoundingClientRect();
      return (car.dataset.vertical === '1' ? rect.height : rect.width) + gap;
    }
    // ادامه ۱۸۶ — 🐛 رفع باگ واقعی: «عمودی؟» قبلاً یک ارتفاع ثابت
    // دلخواه (۵۰۰px) روی ویوپورت می‌ذاشت. رفتار واقعی (طبق توضیح کاربر):
    // ارتفاع باید متناسب با اندازه‌ی واقعیِ خودِ کارت (عکس+متن) باشه، نه
    // یک عدد ساختگی. اسلایدها در PHP دیگه basis درصدی ندارن (flex:0 0
    // auto — اندازه‌ی طبیعی خودشون)؛ این تابع بعد از رندر، ارتفاع واقعیِ
    // یک اسلاید رو با getBoundingClientRect می‌خونه (دقیقاً همون فلسفه‌ی
    // pbLoopCarSlideWidth بالا) و ویوپورت رو دقیقاً به اندازه‌ی spv عدد
    // از همون کارت‌های واقعی (+ gap بینشون) محدود می‌کنه.
    function pbLoopCarSyncVerticalHeight(car) {
      if (car.dataset.vertical !== '1') return;
      var viewport = car.querySelector('.pb-loop-carousel-viewport');
      var track = car.querySelector('.pb-loop-carousel-track');
      var slide = track ? track.querySelector('.pb-loop-carousel-slide') : null;
      if (!viewport || !slide) return;
      var gap = parseFloat(car.dataset.gap) || 0;
      var spv = parseInt(car.dataset.spv) || 1;
      var slideH = slide.getBoundingClientRect().height;
      if (slideH <= 0) return;
      viewport.style.height = (spv * slideH + (spv - 1) * gap) + 'px';
    }
    function pbLoopCarUpdateDots(car, realIndex) {
      var sts = parseInt(car.dataset.sts) || 1;
      var dots = car.querySelectorAll('.pb-loop-carousel-dot');
      if (!dots.length) return;
      var activeDot = Math.round(realIndex / sts) % dots.length;
      if (activeDot < 0) activeDot += dots.length;
      dots.forEach(function(d, i) { d.classList.toggle('active', i === activeDot); });
    }
    // ادامه ۱۸۱ — «تعداد اسلایدها برای اسکرول» ریسپانسیو (فقط برای
    // ویجت محصولات حرفه‌ای — چرخ‌وفلک حلقه هیچ‌وقت data-sts-tablet/-mobile
    // رو emit نمی‌کنه، پس این تابع براش کاملاً بی‌اثره، بدون رگرسیون).
    // data-sts خودش «مقدار فعلی resolve‌شده»‌ست که pbLoopCarStep/GoDot
    // مستقیم ازش می‌خونن؛ این تابع فقط قبل از هر positioning دوباره
    // حسابش می‌کنه.
    function pbLoopCarSyncSts(car) {
      // ⚠️ باگ رفع‌شده: نسخه‌ی اول فقط وقتی وارد بازه‌ی تبلت/موبایل
      // می‌شد data-sts رو overwrite می‌کرد و مقدار دسکتاپ رو هیچ‌جا نگه
      // نمی‌داشت — با برگشت resize به بالای ۱۰۲۴px، دیگه هیچ راهی برای
      // برگشتن به مقدار اصلی دسکتاپ نبود (تأیید شد با resize واقعی).
      // رفع: همیشه از سه مقدار پایه‌ی ثابت (desktop/tablet/mobile، که
      // هیچ‌کدوم هیچ‌وقت overwrite نمی‌شن) دوباره محاسبه می‌شه، نه از
      // خودِ data-sts که مقدار «فعلی resolve‌شده»‌ست.
      var desktop = car.dataset.stsDesktop || car.dataset.sts;
      var stsT = car.dataset.stsTablet, stsM = car.dataset.stsMobile;
      var w = window.innerWidth;
      if (w <= 767 && stsM) car.dataset.sts = stsM;
      else if (w <= 1024 && stsT) car.dataset.sts = stsT;
      else car.dataset.sts = desktop;
    }
    // ادامه ۱۸۱ — «پانارومای سه‌بعدی»: فقط وقتی data-panorama="1" باشه
    // فعال می‌شه (فقط ویجت محصولات حرفه‌ای این attribute رو ست می‌کنه،
    // چرخ‌وفلک حلقه دست‌نخورده می‌مونه). به‌جای translateX ساده روی هر
    // اسلاید، بر اساس فاصله‌ی هر اسلاید از اسلاید فعلی، rotateY/translateZ/
    // opacity جدا اعمال می‌شه — یک لایه‌ی افزوده روی همون موتور
    // position‌دهی، نه بازنویسیش.
    function pbLoopCarApplyPanorama(car, index) {
      if (car.dataset.panorama !== '1') return;
      var track = car.querySelector('.pb-loop-carousel-track');
      if (!track) return;
      var slides = track.querySelectorAll('.pb-loop-carousel-slide');
      slides.forEach(function (slide, i) {
        var offset = i - index;
        var abs = Math.abs(offset);
        if (abs > 3) { slide.style.opacity = '0'; slide.style.transform = ''; return; }
        var rotate = offset * -22;
        var tz = -abs * 60;
        var scale = 1 - abs * 0.12;
        slide.style.transformOrigin = offset < 0 ? 'right center' : 'left center';
        slide.style.transform = 'rotateY(' + rotate + 'deg) translateZ(' + tz + 'px) scale(' + scale + ')';
        slide.style.opacity = String(Math.max(0.35, 1 - abs * 0.25));
        slide.style.zIndex = String(100 - abs);
      });
    }
    // ادامه ۱۸۵ — «نمایش سرریز»: فقط guard شده با data-show-overflow="1"
    // (ویجت محصولات حرفه‌ای)؛ اسلایدهایی که خارج از بازه‌ی «در دید»
    // (index تا index+spv-1) هستن (یعنی همون پیک نیمه‌دیده‌ی دو طرف) کم‌رنگ
    // می‌شن — دقیقاً همون معنایی که کاربر توضیح داد: «محصولات قبل از اول
    // و بعد از آخر، کمرنگ و نصفه».
    function pbLoopCarApplyOverflowDim(car, index) {
      if (car.dataset.showOverflow !== '1') return;
      var track = car.querySelector('.pb-loop-carousel-track');
      if (!track) return;
      var slides = track.querySelectorAll('.pb-loop-carousel-slide');
      var spv = parseInt(car.dataset.spv) || 1;
      slides.forEach(function (slide, i) {
        var inView = (i >= index && i < index + spv);
        slide.style.opacity = inView ? '1' : '0.35';
      });
    }
    // ادامه ۱۸۵ — «حالت محوشدگی»: یک افتِ محو کوتاه روی خودِ ترک، هم‌زمان
    // با هر جابجایی واقعی (animate=true) — نه یک کراس‌فید کامل جدا
    // (که نیاز به بازطراحی معماری position‌دهیِ translateX/Y-محور موتور
    // فعلی داشت؛ این یک ساده‌سازیِ آگاهانه است). فقط برای data-fade-effect="1".
    function pbLoopCarApplyFade(car) {
      if (car.dataset.fadeEffect !== '1') return;
      var track = car.querySelector('.pb-loop-carousel-track');
      if (!track) return;
      track.style.opacity = '0.35';
      setTimeout(function () { track.style.opacity = '1'; }, 260);
    }
    function pbLoopCarSetPosition(car, index, animate) {
      var track = car.querySelector('.pb-loop-carousel-track');
      if (!track) return;
      pbLoopCarSyncSts(car);
      if (animate) pbLoopCarApplyFade(car);
      var vertical = car.dataset.vertical === '1';
      var w = pbLoopCarSlideWidth(car);
      // ⚠️ باگ واقعی که اینجا رفع شد: نسخه‌ی اول با
      // `track.style.transition = 'none'` بعد `= ''` سعی می‌کرد ترنزیشن رو
      // موقتاً خاموش/روشن کنه — ولی `style.transition = ''` مقدار inline
      // اصلی (که همون‌جا توی همون attribute نوشته شده بود) رو برای همیشه
      // پاک می‌کنه، برنمی‌گردونه. نتیجه: همون اولین فراخوانیِ بی‌انیمیشن
      // (که دقیقاً روی هر کاروسل، لحظه‌ی لود صفحه اتفاق می‌افته) ترنزیشن رو
      // برای همیشه از بین می‌برد — یعنی نه هیچ حرکت بعدی‌ای واقعاً انیمیت
      // می‌شد، نه (مهم‌تر) `transitionend` دیگه هیچ‌وقت fire می‌شد، پس
      // منطق snap-back حلقه‌ی بی‌نهایت هم عملاً هیچ‌وقت اجرا نمی‌شد —
      // تأیید شد با تست زنده (current بی‌وقفه از مرز کلون رد می‌شد، بدون
      // برگشت). رفع: به‌جای نوشتن روی خودِ inline transition، یک کلاس
      // (`pb-no-transition`, با `!important`) موقت اضافه/حذف می‌شه —
      // مقدار inline اصلی هیچ‌وقت لمس نمی‌شه، پس همیشه درست برمی‌گرده.
      if (!animate) track.classList.add('pb-no-transition');
      track.style.transform = vertical
        ? ('translateY(' + (-index * w) + 'px)')
        : ('translateX(' + (-index * w) + 'px)');
      car.dataset.current = index;
      if (!animate) {
        // force reflow قبل از حذف کلاس — وگرنه مرورگر این جهش بی‌انیمیشن
        // رو با ترنزیشن بعدی قاطی می‌کنه (پرش دیداری).
        void track.offsetWidth;
        track.classList.remove('pb-no-transition');
      }
      var clones = parseInt(car.dataset.leadingClones) || 0;
      var realCount = parseInt(car.dataset.realCount) || 1;
      var realIndex = ((index - clones) % realCount + realCount) % realCount;
      pbLoopCarUpdateDots(car, realIndex);
      pbLoopCarApplyPanorama(car, index);
      pbLoopCarApplyOverflowDim(car, index);
      // ادامه ۱۸۹ — کلاس «اسلاید وسط» تب استایل محصولات حرفه‌ای؛ فقط اسلایدِ
      // جاری (index خام، شامل کلون‌ها) این کلاس رو می‌گیره. بی‌ضرر برای
      // چرخ‌وفلک حلقه چون فقط CSS تولیدشده‌ی خودِ محصولات حرفه‌ای بهش گوش می‌ده.
      track.querySelectorAll('.pb-loop-carousel-slide').forEach(function (s, i) {
        s.classList.toggle('pb-pp-slide-center', i === index);
      });
    }
    function pbLoopCarStep(car, dir) {
      var sts = parseInt(car.dataset.sts) || 1;
      var current = parseInt(car.dataset.current) || 0;
      var target = current + dir * sts;
      if (car.dataset.infinite !== '1') {
        var realCount = parseInt(car.dataset.realCount) || 0;
        var spv = parseInt(car.dataset.spv) || 1;
        var maxIndex = Math.max(0, realCount - spv);
        target = Math.max(0, Math.min(maxIndex, target));
      }
      pbLoopCarSetPosition(car, target, true);
    }
    function pbLoopCarNext(uid) {
      var car = document.getElementById(uid);
      if (car) pbLoopCarStep(car, 1);
    }
    function pbLoopCarPrev(uid) {
      var car = document.getElementById(uid);
      if (car) pbLoopCarStep(car, -1);
    }
    function pbLoopCarGoDot(uid, dotIdx) {
      var car = document.getElementById(uid);
      if (!car) return;
      var sts = parseInt(car.dataset.sts) || 1;
      var clones = parseInt(car.dataset.leadingClones) || 0;
      pbLoopCarSetPosition(car, clones + dotIdx * sts, true);
    }
    function pbLoopCarAutoTick(uid) {
      var car = document.getElementById(uid);
      if (!car) return;
      if (car.dataset.infinite === '1') { pbLoopCarNext(uid); return; }
      var realCount = parseInt(car.dataset.realCount) || 0;
      var spv = parseInt(car.dataset.spv) || 1;
      var current = parseInt(car.dataset.current) || 0;
      var maxIndex = Math.max(0, realCount - spv);
      if (current >= maxIndex) { pbLoopCarSetPosition(car, 0, true); }
      else { pbLoopCarNext(uid); }
    }
    // ادامه ۱۸۸ — «افکت پارالاکس». دو مؤلفه‌ی مستقل (اسکرول-محور،
    // ماوس-محور) که هر کدوم فقط روی خودِ transform ریشه‌ی .pb-loop-carousel
    // اعمال می‌شن — عمداً **نه** روی .pb-loop-carousel-track، چون اون
    // element از قبل transform خودش (translateX/Y موقعیت اسلاید) رو داره؛
    // اگه پارالاکس هم همون‌جا می‌نشست، این دو با هم تصادم می‌کردن (هر کدوم
    // آخر بنویسه، اون یکی رو پاک می‌کنه). فرمول‌ها عیناً همون فرمول‌های
    // اثبات‌شده‌ی pagebuilder.js's applyScrollParallax/applyMouseTrack
    // (برای موشن‌افکتِ کانتینر) — این‌بار مستقل و مخصوص خودِ این کاروسل،
    // چون اون سیستم روی advanced.motionEffects کانتینرهاست، نه ویجت‌ها.
    function pbLoopCarUpdateParallaxTransform(car) {
      var parts = [];
      if (car._pbParallaxScroll) parts.push(car._pbParallaxScroll);
      if (car._pbParallaxMouse) parts.push(car._pbParallaxMouse);
      car.style.transform = parts.join(' ');
    }
    function pbLoopCarApplyScrollParallax() {
      document.querySelectorAll('.pb-loop-carousel[data-parallax]').forEach(function(car) {
        var mode = car.dataset.parallax;
        var isVertical = mode.indexOf('vertical') === 0;
        var isHorizontal = mode.indexOf('horizontal') === 0;
        if (!isVertical && !isHorizontal) return;
        var rect = car.getBoundingClientRect();
        var vh = window.innerHeight || document.documentElement.clientHeight;
        var progress = 1 - (rect.top + rect.height) / (vh + rect.height);
        var clamped = Math.max(0, Math.min(1, progress));
        var offset = (clamped - 0.5) * 200; // معادل speed=4 در موشن‌افکت کانتینر (speed*50)
        car._pbParallaxScroll = isHorizontal
          ? ('translateX(' + offset.toFixed(2) + 'px)')
          : ('translateY(' + offset.toFixed(2) + 'px)');
        pbLoopCarUpdateParallaxTransform(car);
      });
    }
    function pbLoopCarBindMouseParallax(car) {
      var mode = car.dataset.parallax || '';
      if (mode.indexOf('mouse') === -1) return;
      car.addEventListener('mousemove', function(e) {
        var rect = car.getBoundingClientRect();
        var x = (e.clientX - (rect.left + rect.width / 2)) / (rect.width / 2);
        var y = (e.clientY - (rect.top + rect.height / 2)) / (rect.height / 2);
        car._pbParallaxMouse = 'perspective(1000px) rotateX(' + (-y * 4).toFixed(2) + 'deg) rotateY(' + (x * 4).toFixed(2) + 'deg)';
        pbLoopCarUpdateParallaxTransform(car);
      });
      car.addEventListener('mouseleave', function() {
        car._pbParallaxMouse = '';
        pbLoopCarUpdateParallaxTransform(car);
      });
    }
    // Snap-back بی‌صدا: وقتی ترک وارد ناحیه‌ی کلون (ابتدا/انتهای واقعیِ
    // padding‌شده) شد، بلافاصله بعد از پایان ترنزیشن، بدون هیچ انیمیشنی به
    // موقعیت واقعیِ معادلش می‌پره — از دید کاربر کاملاً بی‌درز/نامرئیه.
    pbOnScope(function (scan) { scan('.pb-loop-carousel-track').forEach(function(track) {
      track.addEventListener('transitionend', function(e) {
        if (e.target !== track) return;
        var car = track.closest('.pb-loop-carousel');
        if (!car || car.dataset.infinite !== '1') return;
        var realCount = parseInt(car.dataset.realCount) || 0;
        var clones = parseInt(car.dataset.leadingClones) || 0;
        var current = parseInt(car.dataset.current) || 0;
        if (current >= clones + realCount) {
          pbLoopCarSetPosition(car, current - realCount, false);
        } else if (current < clones) {
          pbLoopCarSetPosition(car, current + realCount, false);
        }
      });
    }); });
    // موقعیت اولیه (بدون انیمیشن) — چون عرض واقعی اسلاید فقط بعد از لود
    // کامل CSS/فونت قابل‌اندازه‌گیریه، نه در لحظه‌ی همین inline script.
    pbOnScope(function (scan) { scan('.pb-loop-carousel').forEach(function(car) {
      // پانارومای سه‌بعدی نیاز به perspective روی ویوپورت +
      // preserve-3d روی ترک داره وگرنه rotateY/translateZ خودِ اسلایدها
      // مسطح رندر می‌شن (بدون هیچ عمق واقعی) — یک‌بار موقع init ست می‌شه.
      if (car.dataset.panorama === '1') {
        var vp = car.querySelector('.pb-loop-carousel-viewport');
        var tr = car.querySelector('.pb-loop-carousel-track');
        if (vp) vp.style.perspective = '1200px';
        if (tr) tr.style.transformStyle = 'preserve-3d';
      }
      pbLoopCarSyncVerticalHeight(car);
      pbLoopCarSetPosition(car, parseInt(car.dataset.current) || 0, false);
      pbLoopCarBindMouseParallax(car);
    }); });
    window.addEventListener('resize', function() {
      document.querySelectorAll('.pb-loop-carousel').forEach(function(car) {
        pbLoopCarSyncVerticalHeight(car);
        pbLoopCarSetPosition(car, parseInt(car.dataset.current) || 0, false);
      });
      pbLoopCarApplyScrollParallax();
    });
    window.addEventListener('scroll', pbLoopCarApplyScrollParallax, { passive: true });
    pbLoopCarApplyScrollParallax();
    pbOnScope(function (scan) { scan('.pb-loop-carousel[data-autoplay="1"]').forEach(function(car) {
      var speed = parseInt(car.dataset.autoplaySpeed) || 4000;
      var timer = setInterval(function() { pbLoopCarAutoTick(car.id); }, speed);
      if (car.dataset.pauseHover === '1') {
        car.addEventListener('mouseenter', function() { clearInterval(timer); });
        car.addEventListener('mouseleave', function() { timer = setInterval(function() { pbLoopCarAutoTick(car.id); }, speed); });
      }
    }); });
    // ادامه ۱۸۴ — 🐛 رفع «فلش/نقطه با نزدیک‌شدن موس ناپدید می‌شن». به‌جای
    // :hover خام (که با عبور موس از ناحیه‌ی مرده‌ی بین کاروسل و فلش/نقطه‌ی
    // بیرون‌نشسته قطع می‌شد)، کلاس pb-hover-active با یک مهلت کوتاه
    // (300ms) قبل از حذف اضافه/برداشته می‌شه — عبور کوتاه موس از ناحیه‌ی
    // مرده دیگه اصلاً حس نمی‌شه، چون mouseleave واقعی فقط با گذشتن این
    // مهلت (بدون mouseenter دوباره) واقعاً opacity رو صفر می‌کنه.
    pbOnScope(function (scan) { scan('.pb-loop-carousel[data-arrows-hover="1"], .pb-loop-carousel[data-dots-hover="1"]').forEach(function(car) {
      var hideTimer = null;
      car.addEventListener('mouseenter', function() {
        if (hideTimer) { clearTimeout(hideTimer); hideTimer = null; }
        car.classList.add('pb-hover-active');
      });
      car.addEventListener('mouseleave', function() {
        hideTimer = setTimeout(function() { car.classList.remove('pb-hover-active'); }, 300);
      });
    }); });
    // ادامه ۱۸۵ — «غلطک موس؟»: هر چرخش غلطک روی کاروسل، یک قدمِ
    // pbLoopCarStep واقعی (همون تابعی که فلش‌ها هم صدا می‌زنن) رو صدا
    // می‌زنه؛ یک قفل کوتاه (۷۰۰ms) جلوی چند-قدم-با-یک-چرخش رو می‌گیره —
    // فقط برای data-mouse-wheel="1" (ویجت محصولات حرفه‌ای).
    pbOnScope(function (scan) { scan('.pb-loop-carousel[data-mouse-wheel="1"]').forEach(function(car) {
      var wheelLock = false;
      car.addEventListener('wheel', function(e) {
        e.preventDefault();
        if (wheelLock) return;
        wheelLock = true;
        pbLoopCarStep(car, e.deltaY > 0 ? 1 : -1);
        setTimeout(function() { wheelLock = false; }, 700);
      }, { passive: false });
    }); });

    // ── SLIDES (widget «اسلاید») ────────────────────────────────────────────
    // حالت «لغزشی» عیناً تکنیک اثبات‌شده و رفع‌باگ‌شده‌ی «کاروسل تصویر»
    // (ترک+direction:ltr+کلاس no-transition+محافظ mod-wrap) با spv=1؛ حالت
    // «محو شونده» چون هر لحظه فقط یک اسلاید دیده می‌شه، به کلون نیازی نداره —
    // فقط opacity هر لایه رو toggle می‌کنه و با modulo ساده می‌چرخه.
    function pbSlidesPlayEntrance(car, index) {
      var slideEl = car.dataset.mode === 'fade'
        ? car.querySelector('.pb-slides-fade-slide[data-slide-index="' + index + '"]')
        : car.querySelectorAll('.pb-slides-track-slide')[index];
      if (!slideEl) return;
      var content = slideEl.querySelector('.pb-slides-content[data-pb-slide-anim]');
      if (!content) return;
      content.classList.remove('pb-slide-anim-play');
      void content.offsetWidth;
      content.classList.add('pb-slide-anim-play');
    }
    function pbSlidesFadeGo(car, index) {
      var realCount = parseInt(car.dataset.realCount) || 1;
      index = ((index % realCount) + realCount) % realCount;
      car.querySelectorAll('.pb-slides-fade-slide').forEach(function (s) {
        s.style.opacity = (parseInt(s.dataset.slideIndex) === index) ? '1' : '0';
      });
      car.dataset.current = index;
      pbSlidesUpdateDots(car, index);
      pbSlidesPlayEntrance(car, index);
    }
    function pbSlidesUpdateDots(car, realIndex) {
      car.querySelectorAll('.pb-slides-dot').forEach(function (d, i) {
        d.style.background = i === realIndex ? '#fff' : 'rgba(255,255,255,.5)';
      });
    }
    function pbSlidesSetPosition(car, index, animate) {
      var track = car.querySelector('.pb-slides-track');
      if (!track) return;
      var w = car.querySelector('.pb-slides-viewport').clientWidth;
      if (!animate) track.classList.add('pb-slides-no-transition');
      track.style.transform = 'translateX(' + (-index * w) + 'px)';
      car.dataset.current = index;
      if (!animate) {
        void track.offsetWidth;
        track.classList.remove('pb-slides-no-transition');
      }
      var clones = parseInt(car.dataset.leadingClones) || 0;
      var realCount = parseInt(car.dataset.realCount) || 1;
      var realIndex = ((index - clones) % realCount + realCount) % realCount;
      pbSlidesUpdateDots(car, realIndex);
      pbSlidesPlayEntrance(car, index);
    }
    function pbSlidesSnapIfNeeded(car) {
      if (!car || car.dataset.infinite !== '1') return;
      var realCount = parseInt(car.dataset.realCount) || 0;
      var clones = parseInt(car.dataset.leadingClones) || 0;
      var current = parseInt(car.dataset.current) || 0;
      if (current >= clones + realCount) {
        pbSlidesSetPosition(car, current - realCount, false);
      } else if (current < clones) {
        pbSlidesSetPosition(car, current + realCount, false);
      }
    }
    function pbSlidesStep(car, dir) {
      if (car.dataset.mode === 'fade') {
        var current = parseInt(car.dataset.current) || 0;
        var realCount0 = parseInt(car.dataset.realCount) || 1;
        var target0 = current + dir;
        if (car.dataset.infinite !== '1') target0 = Math.max(0, Math.min(realCount0 - 1, target0));
        pbSlidesFadeGo(car, target0);
        return;
      }
      var current = parseInt(car.dataset.current) || 0;
      var target = current + dir;
      if (car.dataset.infinite !== '1') {
        var realCount = parseInt(car.dataset.realCount) || 0;
        target = Math.max(0, Math.min(realCount - 1, target));
      } else {
        var clones2 = parseInt(car.dataset.leadingClones) || 0;
        var realCount2 = parseInt(car.dataset.realCount) || 1;
        var total = clones2 * 2 + realCount2;
        if (target < 0 || target >= total) target = ((target % total) + total) % total;
      }
      pbSlidesSetPosition(car, target, true);
    }
    // «مکث در تعامل»: با اولین ناوبری دستی (پیکان/نقطه)، تایمر پخش‌خودکار
    // برای همیشه متوقف می‌شه — تایمر روی خودِ المان (car._pbAutoplayTimer)
    // نگه داشته می‌شه تا از اینجا هم قابل clearInterval باشه.
    function pbSlidesStopAutoplay(car) {
      if (car.dataset.pauseInteraction === '1' && car._pbAutoplayTimer) {
        clearInterval(car._pbAutoplayTimer);
        car._pbAutoplayTimer = null;
        car._pbAutoplayStopped = true;
      }
    }
    function pbSlidesNext(uid) {
      var car = document.getElementById(uid);
      if (!car) return;
      pbSlidesStopAutoplay(car);
      pbSlidesStep(car, 1);
    }
    function pbSlidesPrev(uid) {
      var car = document.getElementById(uid);
      if (!car) return;
      pbSlidesStopAutoplay(car);
      pbSlidesStep(car, -1);
    }
    function pbSlidesGoDot(uid, dotIdx) {
      var car = document.getElementById(uid);
      if (!car) return;
      pbSlidesStopAutoplay(car);
      if (car.dataset.mode === 'fade') { pbSlidesFadeGo(car, dotIdx); return; }
      var clones = parseInt(car.dataset.leadingClones) || 0;
      pbSlidesSetPosition(car, clones + dotIdx, true);
    }
    function pbSlidesAutoTick(uid) {
      var car = document.getElementById(uid);
      if (!car) return;
      if (car.dataset.infinite === '1') { pbSlidesNext(uid); return; }
      var realCount = parseInt(car.dataset.realCount) || 0;
      var current = parseInt(car.dataset.current) || 0;
      if (current >= realCount - 1) {
        if (car.dataset.mode === 'fade') pbSlidesFadeGo(car, 0);
        else pbSlidesSetPosition(car, 0, true);
      } else {
        pbSlidesNext(uid);
      }
    }
    pbOnScope(function (scan) { scan('.pb-slides-track').forEach(function (track) {
      track.addEventListener('transitionend', function (e) {
        if (e.target !== track) return;
        pbSlidesSnapIfNeeded(track.closest('.pb-slides'));
      });
    }); });
    function pbSlidesInitAll(scan) {
      // scan: محدوده‌ی pbOnScope (یا کل سند — مثلاً وقتی از رویداد load صدا زده می‌شه)
      if (typeof scan !== 'function') scan = function (sel) { return document.querySelectorAll(sel); };
      scan('.pb-slides--slide').forEach(function (car) {
        pbSlidesSetPosition(car, parseInt(car.dataset.current) || 0, false);
      });
      scan('.pb-slides--fade').forEach(function (car) {
        pbSlidesPlayEntrance(car, parseInt(car.dataset.current) || 0);
      });
    }
    pbOnScope(pbSlidesInitAll);
    window.addEventListener('resize', function () {
      document.querySelectorAll('.pb-slides--slide').forEach(function (car) {
        pbSlidesSetPosition(car, parseInt(car.dataset.current) || 0, false);
      });
    });
    window.addEventListener('load', pbSlidesInitAll);
    pbOnScope(function (scan) { scan('.pb-slides[data-autoplay="1"]').forEach(function (car) {
      var speed = parseInt(car.dataset.autoplaySpeed) || 5000;
      car._pbAutoplayTimer = setInterval(function () { pbSlidesAutoTick(car.id); }, speed);
      if (car.dataset.pauseHover === '1') {
        car.addEventListener('mouseenter', function () {
          if (car._pbAutoplayTimer) clearInterval(car._pbAutoplayTimer);
        });
        car.addEventListener('mouseleave', function () {
          // اگه «مکث در تعامل» قبلاً برای همیشه متوقفش کرده، دیگه با
          // برداشتن موس دوباره روشن نشه.
          if (car.dataset.pauseInteraction === '1' && car._pbAutoplayStopped) return;
          car._pbAutoplayTimer = setInterval(function () { pbSlidesAutoTick(car.id); }, speed);
        });
      }
    }); });

    // ── IMAGE LIGHTBOX (widget «تصویر»، پیوند = «فایل رسانه») ──────────────
    // کلیک روی عکس، خودِ عکس رو در سایز اصلی به‌صورت پاپ‌آپ نشون می‌ده —
    // بدون هیچ کتابخانه‌ی خارجی، یک overlay ساده‌ی vanilla JS.
    function pbOpenLightbox(url) {
      var overlay = document.createElement('div');
      overlay.style.cssText = 'position:fixed;inset:0;z-index:99999;background:rgba(0,0,0,.85);display:flex;align-items:center;justify-content:center;cursor:zoom-out;padding:24px;box-sizing:border-box';
      var img = document.createElement('img');
      img.src = url;
      img.style.cssText = 'max-width:100%;max-height:100%;object-fit:contain;border-radius:6px;box-shadow:0 20px 60px rgba(0,0,0,.5)';
      overlay.appendChild(img);
      function close() {
        overlay.remove();
        document.removeEventListener('keydown', onEsc);
      }
      function onEsc(e) { if (e.key === 'Escape') close(); }
      overlay.addEventListener('click', close);
      document.addEventListener('keydown', onEsc);
      document.body.appendChild(overlay);
    }
    pbOnScope(function (scan) { scan('[data-pb-lightbox]').forEach(function(a) {
      a.addEventListener('click', function(e) {
        e.preventDefault();
        pbOpenLightbox(a.getAttribute('href'));
      });
    }); });

    // ── GALLERY FILTER (widget «گالری»، حالت «چندگانه») ─────────────────────
    // نوار فیلتر با onclick مستقیم (نه addEventListener سراسری) صدا زده
    // می‌شه، چون تعداد نوار/دکمه به‌ازای هر ویجت گالری متفاوته — دقیقاً
    // همون سبک pbCarNext/pbToggleReadMore این فایل.
    function pbGalleryFilter(btn, groupKey) {
      var bar = btn.closest('[data-pb-gallery-filters]');
      var grid = bar.nextElementSibling;
      bar.querySelectorAll('button').forEach(function(b) {
        b.classList.remove('pb-gallery-filter-active');
        b.style.background = '#f1f5f9';
        b.style.color = '#374151';
      });
      btn.classList.add('pb-gallery-filter-active');
      btn.style.background = '#1967d2';
      btn.style.color = '#fff';
      grid.querySelectorAll('[data-pb-gallery-item]').forEach(function(item) {
        var show = groupKey === 'all' || item.getAttribute('data-pb-gallery-group') === groupKey;
        item.style.display = show ? '' : 'none';
      });
    }

    // ── VIDEO OVERLAY PLAY (widget «ویدیو»، «پوشش روی تصویر») ───────────────
    // کلیک روی خودِ پوشش، پخش واقعی <video>/<iframe> کناریش رو شروع می‌کنه
    // و خودِ پوشش رو مخفی می‌کنه — بعدش نوار کنترل واقعی ویدیو کاملاً در
    // دسترسه (تا قبل از این، پوشش همیشه روی کنترل‌ها می‌موند و راهی برای
    // پخش وجود نداشت).
    pbOnScope(function (scan) { scan('[data-pb-video-overlay]').forEach(function(overlay) {
      overlay.addEventListener('click', function() {
        var wrap  = overlay.parentElement;
        var media = wrap ? wrap.querySelector('video, iframe') : null;
        overlay.style.display = 'none';
        if (!media) return;
        if (media.tagName === 'VIDEO') {
          media.play().catch(function () {});
        } else if (media.tagName === 'IFRAME') {
          try {
            var url = new URL(media.src);
            url.searchParams.set('autoplay', '1');
            media.src = url.toString();
          } catch (e) {}
        }
      });
    }); });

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
    pbOnScope(function (scan) { scan('[data-target][data-duration]').forEach(function(el) {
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
    }); });

    // ── COUNTDOWN ─────────────────────────────────────────────────────────
    pbOnScope(function (scan) { scan('[data-target]').forEach(function(el) {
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
    }); });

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

    // ── ADD TO CART (ویجت «افزودن به سبد خرید») ──────────────────────────────
    // واقعاً روی endpoint واقعی سبد خرید (POST /cart/add، بدون نیاز به لاگین
    // — دقیقاً مثل هر مهمانِ واقعیِ فروشگاه) و علاقه‌مندی‌ها (POST
    // /account/wishlist/{id}/toggle، نیازمند لاگین) سوار می‌شه. «مقایسه»
    // چون هیچ backend واقعی‌ای توی این پروژه نداره، فقط پیام واقعی می‌ده —
    // ادعای عملکردی که وجود نداره نمی‌کنه.
    function pbCartAdd(btn) {
      var productId = btn.getAttribute('data-product-id');
      if (!productId || productId === '0') { return; }
      var wrap = btn.closest('.pb-add-to-cart');
      var qtyInput = wrap ? wrap.querySelector('.pb-cart-qty-input') : null;
      var qty = qtyInput ? Math.max(1, parseInt(qtyInput.value, 10) || 1) : 1;
      var originalHtml = btn.innerHTML;
      btn.disabled = true;
      fetch('/cart/add', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
        body: JSON.stringify({ product_id: productId, quantity: qty })
      })
      .then(function(r) { return r.json().then(function(d) { return { ok: r.ok, data: d }; }); })
      .then(function(res) {
        if (res.ok && res.data.success) {
          btn.innerHTML = '<span>افزوده شد ✓</span>';
          setTimeout(function() { btn.innerHTML = originalHtml; btn.disabled = false; }, 1500);
          // ویجت «سبد خرید منو» (اگه روی همین صفحه باشه) رو از این افزودن
          // مطلع می‌کنه — پایه‌ی «بروزرسانی/باز‌کردن خودکار سبد خرید».
          document.dispatchEvent(new CustomEvent('pb:cart-updated', { detail: { count: res.data.count } }));
        } else {
          alert(res.data.message || 'خطا در افزودن به سبد خرید');
          btn.disabled = false;
        }
      })
      .catch(function() { alert('خطا در ارتباط با سرور'); btn.disabled = false; });
    }

    function pbCartQtyStep(btn, dir) {
      var wrap  = btn.closest('.pb-cart-qty');
      var input = wrap ? wrap.querySelector('.pb-cart-qty-input') : null;
      if (!input) return;
      input.value = Math.max(1, (parseInt(input.value, 10) || 1) + dir);
    }

    function pbWishlistToggle(btn) {
      var productId = btn.getAttribute('data-product-id');
      if (!productId || productId === '0') return;
      fetch('/account/wishlist/' + productId + '/toggle', {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }
      })
      .then(function(r) {
        if (r.status === 401 || r.redirected) {
          alert('برای افزودن به علاقه‌مندی‌ها ابتدا وارد حساب کاربری خود شوید.');
          return null;
        }
        return r.json();
      })
      .then(function(d) {
        if (!d) return;
        var icon = btn.querySelector('i');
        if (icon) icon.className = d.in_wishlist ? 'mdi mdi-heart' : 'mdi mdi-heart-outline';
        btn.style.color = d.in_wishlist ? '#ef4444' : '#374151';
        btn.style.borderColor = d.in_wishlist ? '#ef4444' : '#e2e8f0';
      })
      .catch(function() { alert('خطا در ارتباط با سرور'); });
    }

    // ── CART MENU (ویجت «سبد خرید منو») ──────────────────────────────────
    // باز/بسته‌کردن پنل (کلیک یا هاور)، حذف واقعی یک آیتم (DELETE
    // /cart/{item}/remove — همون endpoint واقعی CartController)، و
    // بروزرسانی/بازکردن خودکار بعد از هر افزودن واقعی در جای دیگه‌ی همین
    // صفحه (رویداد سراسری pb:cart-updated که pbCartAdd() هم dispatch
    // می‌کنه). خودِ HTML (پنل/آیتم‌ها/دکمه‌ها) همیشه توسط
    // pbRenderCartMenuInner() سمت PHP ساخته می‌شه — این تابع‌ها فقط
    // نمایش/عدم‌نمایش و رفرش زنده رو مدیریت می‌کنن.
    function pbCartMenuToggle(wrap, forceOpen) {
      var panel = wrap.querySelector('.pb-cart-menu-panel');
      if (!panel) return;
      var open = (forceOpen === undefined) ? !wrap.classList.contains('pb-cart-menu--open') : forceOpen;
      wrap.classList.toggle('pb-cart-menu--open', open);
      if (wrap.getAttribute('data-cart-type') === 'side') {
        panel.style.transform = open ? 'translateX(0)' : (wrap.getAttribute('data-cart-position') === 'left' ? 'translateX(-100%)' : 'translateX(100%)');
      } else {
        panel.style.opacity    = open ? '1' : '0';
        panel.style.visibility = open ? 'visible' : 'hidden';
        panel.style.transform  = open ? 'translateY(0)' : 'translateY(-6px)';
      }
    }

    function pbCartMenuTriggerClick(btn) {
      var wrap = btn.closest('.pb-cart-menu');
      if (!wrap || wrap.getAttribute('data-open-trigger') === 'hover') return;
      pbCartMenuToggle(wrap);
    }

    function pbCartMenuClose(btn) {
      var wrap = btn.closest('.pb-cart-menu');
      if (wrap) pbCartMenuToggle(wrap, false);
    }

    function pbCartMenuRemoveItem(btn) {
      var itemId = btn.getAttribute('data-cart-item-id');
      if (!itemId) return;
      fetch('/cart/' + itemId + '/remove', {
        method: 'DELETE',
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }
      })
      .then(function(r) { return r.json(); })
      .then(function(d) {
        document.dispatchEvent(new CustomEvent('pb:cart-updated', { detail: { count: d.count } }));
      })
      .catch(function() { alert('خطا در ارتباط با سرور'); });
    }

    function pbCartMenuRefresh(wrap) {
      var widgetId = wrap.getAttribute('data-cart-menu-id');
      if (!widgetId) return;
      var url = window.pbWidgetPageUrl('cart', wrap) + '?widget_id=' + encodeURIComponent(widgetId);
      fetch(url, { cache: 'no-store' })
        .then(function(r) { return r.json(); })
        .then(function(d) {
          if (d && d.html) {
            var wasOpen = wrap.classList.contains('pb-cart-menu--open');
            var tmp = document.createElement('div');
            tmp.innerHTML = d.html;
            var newWrap = tmp.firstElementChild;
            if (newWrap && wrap.parentNode) {
              wrap.parentNode.replaceChild(newWrap, wrap);
              if (wasOpen) pbCartMenuToggle(newWrap, true);
            }
          }
        })
        .catch(function() {});
    }

    // «باز کردن سبد خرید: روی هاور» — با مهلت ۳۰۰ میلی‌ثانیه‌ای قبل از
    // بسته‌شدن (همون الگوی اثبات‌شده‌ی این پروژه برای زیرمنوهای هاور، تا
    // یک عبور کوتاه موس روی فاصله‌ی بین آیکون و پنل باعث بسته‌شدن نشه).
    document.addEventListener('mouseover', function(e) {
      var wrap = e.target.closest && e.target.closest('.pb-cart-menu[data-open-trigger="hover"]');
      if (!wrap) return;
      if (e.relatedTarget && wrap.contains(e.relatedTarget)) return;
      clearTimeout(wrap._pbCartHoverTimer);
      pbCartMenuToggle(wrap, true);
    });
    document.addEventListener('mouseout', function(e) {
      var wrap = e.target.closest && e.target.closest('.pb-cart-menu[data-open-trigger="hover"]');
      if (!wrap) return;
      if (e.relatedTarget && wrap.contains(e.relatedTarget)) return;
      wrap._pbCartHoverTimer = setTimeout(function() { pbCartMenuToggle(wrap, false); }, 300);
    });

    // «باز کردن سبد خرید: با کلیک» — کلیک بیرون از پنل، بسته‌اش می‌کنه.
    document.addEventListener('click', function(e) {
      document.querySelectorAll('.pb-cart-menu[data-open-trigger="click"].pb-cart-menu--open').forEach(function(wrap) {
        if (!wrap.contains(e.target)) pbCartMenuToggle(wrap, false);
      });
    });

    // «بروزرسانی خودکار سبد خرید» / «باز کردن خودکار سبد خرید» — هر دو
    // روی همین یک رویداد سراسری سوارن؛ اگه هر دو با هم فعال باشن، اول
    // رفرش (که کل نود رو جایگزین می‌کنه) بعد باز کردن اجرا می‌شه.
    document.addEventListener('pb:cart-updated', function() {
      document.querySelectorAll('.pb-cart-menu').forEach(function(wrap) {
        var id          = wrap.getAttribute('data-cart-menu-id');
        var autoUpdate  = wrap.getAttribute('data-auto-update') === '1';
        var autoOpen    = wrap.getAttribute('data-auto-open') === '1';
        if (autoUpdate) pbCartMenuRefresh(wrap);
        if (autoOpen) {
          setTimeout(function() {
            var fresh = document.querySelector('.pb-cart-menu[data-cart-menu-id="' + id + '"]');
            if (fresh) pbCartMenuToggle(fresh, true);
          }, autoUpdate ? 400 : 0);
        }
      });
    });

    // ⚠️ هیچ backend واقعی‌ای برای «مقایسه محصولات» توی این پروژه وجود
    // نداره (تأییدشده با جست‌وجوی کامل کدبیس) — این دکمه فقط یک پیام
    // واقعی می‌ده، ادعای دروغ نمی‌کنه.
    function pbCompareClick() {
      alert('قابلیت «مقایسه محصولات» هنوز در این سایت پیاده‌سازی نشده است.');
    }

    // ── PRODUCTS WIDGET — AJAX pagination (ادامه ۱۷۹) ────────────────────────
    // قبلاً هر کلیک روی شماره‌ی صفحه یک <a href> ساده به همون URL با یک
    // query-string جدید بود — یعنی کل صفحه رفرش می‌شد. الان فقط همون یک
    // ویجت (data-container-id) رو دوباره از سرور می‌گیره و جایگزین می‌کنه؛
    // `pbRenderProductsGridInner()` (تولیدکننده‌ی این markup، هم برای این
    // فایل هم برای پیش‌نمایش کانواس) این تابع رو مستقیم صدا می‌زنه، پس
    // باید همیشه (نه فقط شرطی) تعریف بشه.
    function pbProductsGoPage(el, widgetId, page) {
      var root = document.querySelector('[data-container-id="' + widgetId + '"]');
      if (!root) return false;
      var pageParam = 'products_page_' + widgetId;
      var url = window.pbWidgetPageUrl('products', root)
              + '?widget_id=' + encodeURIComponent(widgetId)
              + '&' + pageParam + '=' + encodeURIComponent(page);
      root.style.opacity = '0.5';
      fetch(url, { cache: 'no-store' })
        .then(function(r) { return r.json(); })
        .then(function(data) {
          if (data && data.html) {
            root.innerHTML = data.html;
            root.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
          }
        })
        .catch(function() {})
        .finally(function() { root.style.opacity = ''; });
      return false;
    }

    // ── LOOP GRID — AJAX pagination (ادامه ۱۸۳، فاز ۳) ────────────────────
    // سه حالت: شماره‌دار با loadType=ajax (جایگزینی .pb-ci + صفحه‌بندی)،
    // «روی کلیک بارگذاری کنید» (افزودن به انتهای .pb-ci)، «اسکرول بی‌نهایت»
    // (همون افزودن، با IntersectionObserver به‌جای کلیک دکمه). هر سه از
    // همون endpoint مشترک (loopGridWidgetPage) استفاده می‌کنن.
    function pbLoopGridFetchPage(containerId, targetPage) {
      var root = document.querySelector('[data-container-id="' + containerId + '"]');
      if (!root) return Promise.reject();
      var url = window.pbWidgetPageUrl('loopgrid', root)
              + '?container_id=' + encodeURIComponent(containerId)
              + '&target_page=' + encodeURIComponent(targetPage);
      return fetch(url, { cache: 'no-store' }).then(function (r) { return r.json(); });
    }
    function pbLoopGridReplacePagination(containerId, paginationHtml) {
      var root = document.querySelector('[data-container-id="' + containerId + '"]');
      if (!root) return;
      var old = root.querySelector('[data-loop-pagination="' + containerId + '"]');
      if (old) {
        if (paginationHtml) { old.outerHTML = paginationHtml; }
        else { old.remove(); }
      } else if (paginationHtml) {
        root.insertAdjacentHTML('beforeend', paginationHtml);
      }
    }

    // شماره‌دار (loadType=ajax): جایگزینی کامل .pb-ci + صفحه‌بندی.
    function pbLoopGridGoPage(containerId, pageParam, targetPage, perInstance) {
      var root = document.querySelector('[data-container-id="' + containerId + '"]');
      var ci = root ? root.querySelector('.pb-ci') : null;
      if (!root || !ci) return false;
      root.style.opacity = '0.5';
      pbLoopGridFetchPage(containerId, targetPage).then(function (data) {
        if (data && typeof data.itemsHtml === 'string') {
          ci.innerHTML = data.itemsHtml;
          pbLoopGridReplacePagination(containerId, data.paginationHtml || '');
          window.pbInitScope(ci);
          root.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
      }).catch(function () {}).finally(function () { root.style.opacity = ''; });
      return false;
    }

    // «روی کلیک بارگذاری کنید»: افزودن آیتم‌های صفحه‌ی بعد به انتهای .pb-ci.
    function pbLoopGridLoadMore(btn) {
      var containerId = btn.dataset.container;
      var nextPage = (parseInt(btn.dataset.page) || 1) + 1;
      var root = document.querySelector('[data-container-id="' + containerId + '"]');
      var ci = root ? root.querySelector('.pb-ci') : null;
      var wrap = btn.closest('.pb-loop-loadmore-wrap');
      var spinner = wrap ? wrap.querySelector('.pb-loop-ajax-spinner') : null;
      var noMore = wrap ? wrap.querySelector('.pb-loop-ajax-nomore') : null;
      if (!root || !ci) return;
      btn.style.display = 'none';
      if (spinner) spinner.style.display = 'block';
      pbLoopGridFetchPage(containerId, nextPage).then(function (data) {
        if (data && typeof data.itemsHtml === 'string') {
          ci.insertAdjacentHTML('beforeend', data.itemsHtml);
          window.pbInitScope(ci);
        }
        if (data && data.paginationHtml) {
          // صفحه‌ی بعدی هم «بیشتر» دارد — دکمه را با page/wrap تازه جایگزین کن.
          wrap.outerHTML = data.paginationHtml;
        } else if (noMore) {
          if (spinner) spinner.style.display = 'none';
          noMore.style.display = 'block';
        }
      }).catch(function () {
        btn.style.display = '';
        if (spinner) spinner.style.display = 'none';
      });
    }

    // «اسکرول بی‌نهایت»: sentinel وارد دید می‌شه → صفحه‌ی بعد fetch می‌شه.
    pbOnScope(function (scan) { scan('.pb-loop-infinite-sentinel').forEach(function (sentinel) {
      var containerId = sentinel.dataset.container;
      var loading = false;
      var obs = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
          if (!entry.isIntersecting || loading) return;
          loading = true;
          var wrap = sentinel.closest('.pb-loop-infinite-wrap');
          var spinner = wrap ? wrap.querySelector('.pb-loop-ajax-spinner') : null;
          var noMore = wrap ? wrap.querySelector('.pb-loop-ajax-nomore') : null;
          var root = document.querySelector('[data-container-id="' + containerId + '"]');
          var ci = root ? root.querySelector('.pb-ci') : null;
          var nextPage = (parseInt(sentinel.dataset.page) || 1) + 1;
          if (spinner) spinner.style.display = 'block';
          pbLoopGridFetchPage(containerId, nextPage).then(function (data) {
            if (data && typeof data.itemsHtml === 'string' && ci) {
              ci.insertAdjacentHTML('beforeend', data.itemsHtml);
              window.pbInitScope(ci);
            }
            obs.disconnect();
            if (data && data.paginationHtml) {
              wrap.outerHTML = data.paginationHtml;
              // sentinel تازه (از paginationHtml جدید) باید خودش دوباره observe بشه.
              var fresh = document.querySelector('.pb-loop-infinite-sentinel[data-container="' + containerId + '"]');
              if (fresh) window.pbInitScope(fresh.parentElement || fresh);
            } else {
              if (spinner) spinner.style.display = 'none';
              if (noMore) noMore.style.display = 'block';
            }
          }).catch(function () {
            loading = false;
            if (spinner) spinner.style.display = 'none';
          });
        });
      }, { rootMargin: '200px' });
      obs.observe(sentinel);
    }); });

    // ── POSTS WIDGET — AJAX pagination (۲۰۲۶-۱۰-۲۰) ────────────────────────
    // ویجت «نوشته‌ها» یک widget معمولیه (نه containerType جدا با `.pb-ci`
    // خودش مثل شبکه حلقه)، پس شماره‌دارهای ajax از همون الگوی ساده‌ی
    // pbProductsGoPage (جایگزینی کامل innerHTML ویجت) استفاده می‌کنن؛
    // «روی کلیک بارگذاری کنید»/«اسکرول بی‌نهایت» آیتم‌های صفحه‌ی بعد رو به
    // انتهای `.pb-posts-grid`/`.pb-posts-fullcontent` موجود append می‌کنن.
    function pbPostsGoPage(containerId, pageParam, targetPage) {
      var root = document.querySelector('[data-container-id="' + containerId + '"]');
      if (!root) return false;
      var url = window.pbWidgetPageUrl('posts', root)
              + '?widget_id=' + encodeURIComponent(containerId)
              + '&' + pageParam + '=' + encodeURIComponent(targetPage);
      root.style.opacity = '0.5';
      fetch(url, { cache: 'no-store' })
        .then(function (r) { return r.json(); })
        .then(function (data) {
          if (data && data.html) {
            root.innerHTML = data.html;
            root.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            window.pbInitScope(root);
          }
        })
        .catch(function () {})
        .finally(function () { root.style.opacity = ''; });
      return false;
    }
    function pbPostsFetchPage(containerId, targetPage) {
      var root = document.querySelector('[data-container-id="' + containerId + '"]');
      if (!root) return Promise.reject();
      var url = window.pbWidgetPageUrl('posts', root)
              + '?widget_id=' + encodeURIComponent(containerId)
              + '&target_page=' + encodeURIComponent(targetPage);
      return fetch(url, { cache: 'no-store' }).then(function (r) { return r.json(); });
    }
    function pbPostsItemsRoot(root) {
      return root ? root.querySelector('.pb-posts-grid, .pb-posts-fullcontent') : null;
    }
    function pbPostsReplacePagination(containerId, paginationHtml) {
      var root = document.querySelector('[data-container-id="' + containerId + '"]');
      if (!root) return;
      var old = root.querySelector('[data-posts-pagination="' + containerId + '"]');
      if (old) {
        if (paginationHtml) { old.outerHTML = paginationHtml; }
        else { old.remove(); }
      } else if (paginationHtml) {
        root.insertAdjacentHTML('beforeend', paginationHtml);
      }
    }

    // «روی کلیک بارگذاری کنید»: افزودن آیتم‌های صفحه‌ی بعد به انتهای گرید.
    function pbPostsLoadMore(btn) {
      var containerId = btn.dataset.container;
      var nextPage = (parseInt(btn.dataset.page) || 1) + 1;
      var root = document.querySelector('[data-container-id="' + containerId + '"]');
      var itemsRoot = pbPostsItemsRoot(root);
      var wrap = btn.closest('.pb-posts-loadmore-wrap');
      var spinner = wrap ? wrap.querySelector('.pb-posts-ajax-spinner') : null;
      var noMore = wrap ? wrap.querySelector('.pb-posts-ajax-nomore') : null;
      if (!root || !itemsRoot) return;
      btn.style.display = 'none';
      if (spinner) spinner.style.display = 'block';
      pbPostsFetchPage(containerId, nextPage).then(function (data) {
        if (data && typeof data.itemsHtml === 'string') {
          itemsRoot.insertAdjacentHTML('beforeend', data.itemsHtml);
          window.pbInitScope(itemsRoot);
        }
        if (data && data.paginationHtml) {
          wrap.outerHTML = data.paginationHtml;
        } else if (noMore) {
          if (spinner) spinner.style.display = 'none';
          noMore.style.display = 'block';
        }
      }).catch(function () {
        btn.style.display = '';
        if (spinner) spinner.style.display = 'none';
      });
    }

    // «اسکرول بی‌نهایت»: sentinel وارد دید می‌شه → صفحه‌ی بعد fetch می‌شه.
    pbOnScope(function (scan) { scan('.pb-posts-infinite-sentinel').forEach(function (sentinel) {
      var containerId = sentinel.dataset.container;
      var loading = false;
      var obs = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
          if (!entry.isIntersecting || loading) return;
          loading = true;
          var wrap = sentinel.closest('.pb-posts-infinite-wrap');
          var spinner = wrap ? wrap.querySelector('.pb-posts-ajax-spinner') : null;
          var noMore = wrap ? wrap.querySelector('.pb-posts-ajax-nomore') : null;
          var root = document.querySelector('[data-container-id="' + containerId + '"]');
          var itemsRoot = pbPostsItemsRoot(root);
          var nextPage = (parseInt(sentinel.dataset.page) || 1) + 1;
          if (spinner) spinner.style.display = 'block';
          pbPostsFetchPage(containerId, nextPage).then(function (data) {
            if (data && typeof data.itemsHtml === 'string' && itemsRoot) {
              itemsRoot.insertAdjacentHTML('beforeend', data.itemsHtml);
              window.pbInitScope(itemsRoot);
            }
            obs.disconnect();
            if (data && data.paginationHtml) {
              wrap.outerHTML = data.paginationHtml;
              var fresh = document.querySelector('.pb-posts-infinite-sentinel[data-container="' + containerId + '"]');
              if (fresh) window.pbInitScope(fresh.parentElement || fresh);
            } else {
              if (spinner) spinner.style.display = 'none';
              if (noMore) noMore.style.display = 'block';
            }
          }).catch(function () {
            loading = false;
            if (spinner) spinner.style.display = 'none';
          });
        });
      }, { rootMargin: '200px' });
      obs.observe(sentinel);
    }); });

    // ── LIGHTBOX (pure JS, no jQuery) ─────────────────────────────────────
    // overlay یک‌بار (با اولین لینک) ساخته می‌شه؛ لینک‌ها با pbOnScope بسته
    // می‌شن تا لینک‌های داخل کانتینرِ «رندر با تأخیر» هم بعد از ساخت کار
    // کنن. گروه گالری موقع باز شدن از کل سند خونده می‌شه (نه یک‌بار موقع لود)
    // ⇒ لینک‌های تازه‌ساخته هم جزو همون گالری حساب می‌شن.
    (function() {
      var ov = null, img, cap, cur = null, curGroup = null;
      function build() {
        ov = document.createElement('div');
        ov.style.cssText = 'position:fixed;inset:0;background:rgba(0,0,0,.88);z-index:99999;display:none;align-items:center;justify-content:center';
        img = document.createElement('img');
        img.style.cssText = 'max-width:90vw;max-height:88vh;object-fit:contain;border-radius:6px;box-shadow:0 0 40px rgba(0,0,0,.6)';
        var close = document.createElement('div');
        close.innerHTML = '&#10005;';
        close.style.cssText = 'position:absolute;top:16px;left:16px;color:#fff;font-size:28px;cursor:pointer;line-height:1;user-select:none';
        cap = document.createElement('div');
        cap.style.cssText = 'position:absolute;bottom:16px;left:50%;transform:translateX(-50%);color:#fff;font-size:13px;opacity:.8;text-align:center;pointer-events:none';
        ov.append(img, close, cap);
        document.body.appendChild(ov);
        ov.addEventListener('click', function(e) { if (e.target === ov) hide(); });
        close.addEventListener('click', hide);
        document.addEventListener('keydown', function(e) {
          if (ov.style.display === 'none') return;
          if (e.key === 'Escape') hide();
          if (e.key === 'ArrowRight') nav(-1);
          if (e.key === 'ArrowLeft') nav(1);
        });
      }
      function show(a) {
        cur = a;
        curGroup = Array.prototype.filter.call(document.querySelectorAll('[data-lightbox]'), function(x) { return x.dataset.lightbox === a.dataset.lightbox; });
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
      pbOnScope(function (scan) {
        var links = scan('[data-lightbox]');
        if (!links.length) return;
        if (!ov) build();
        links.forEach(function(a) {
          a.addEventListener('click', function(e) { e.preventDefault(); show(a); });
        });
      });
    })();
  </script>
  {{-- ویجت‌های «جلوه‌های تعاملی» — runtime سایت --}}
  @include('artmentor::partials.widget-runtime.scripts')
