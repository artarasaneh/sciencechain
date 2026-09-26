{{--
  اسلایدشو داینامیک — partial برای include در صفحه اصلی
  متغیرهای ورودی: $slides (Collection), $settings (Collection key=>value)
--}}
@if($slides->isNotEmpty())
<section class="slideshow-section" id="main-slideshow"
    data-autoplay="{{ $settings->get('autoplay', '1') }}"
    data-interval="{{ $settings->get('interval', '5000') }}"
    data-show-arrows="{{ $settings->get('show_arrows', '1') }}"
    data-show-dots="{{ $settings->get('show_dots', '1') }}">

    @php
        // رنگ/شفافیت لایه‌ی روی تصویر از تنظیمات ماژول (پیش‌فرض همان مقدار
        // قبلی: مشکی با ۵۲٪ شفافیت) — تنظیم‌پذیر از admin/slideshow/settings،
        // opacity=0 یعنی لایه کاملاً حذف شود.
        $overlayHex = ltrim($settings->get('overlay_color', '#000000'), '#');
        $overlayR = hexdec(substr($overlayHex, 0, 2));
        $overlayG = hexdec(substr($overlayHex, 2, 2));
        $overlayB = hexdec(substr($overlayHex, 4, 2));
        $overlayAlpha = ((int) $settings->get('overlay_opacity', '52')) / 100;
    @endphp
    <style>
        :root {
            --slide-overlay: rgba({{ $overlayR }}, {{ $overlayG }}, {{ $overlayB }}, {{ $overlayAlpha }});
            --accent-color: #C9A84C;
            --accent-hover: #e8c76a;
            --text-primary: #FFFFFF;
            --text-secondary: rgba(255,255,255,0.82);
            --subtitle-bg: rgba(201, 168, 76, 0.18);
            --subtitle-border: #C9A84C;
            --btn-bg: #C9A84C;
            --btn-text: #1a1a1a;
            --btn-hover-bg: #e8c76a;
            --slide-height: 90vh;
            --font-title: 'Playfair Display', 'Vazirmatn', serif;
            --font-body: 'Vazirmatn', 'Segoe UI', sans-serif;
        }
        .slideshow-section {
            position: relative;
            width: 100%;
            height: var(--slide-height);
            overflow: hidden;
            direction: rtl;
        }
        .slideshow-wrapper {
            position: relative;
            width: 100%;
            height: 100%;
        }
        .slide {
            position: absolute;
            inset: 0;
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            opacity: 0;
            transition: opacity 0.8s ease;
            pointer-events: none;
        }
        .slide.active {
            opacity: 1;
            pointer-events: auto;
        }
        .slide-overlay {
            position: absolute;
            inset: 0;
            background: var(--slide-overlay);
        }
        .slide-content {
            position: relative;
            z-index: 2;
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            justify-content: center;
            height: 100%;
            padding: 0 8% 0 4%;
            max-width: 700px;
        }
        .slide.active .slide-content {
            animation: slideIn 0.9s ease forwards;
        }
        .slide-subtitle {
            display: inline-block;
            font-family: var(--font-body);
            font-size: 0.9rem;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: var(--accent-color);
            background: var(--subtitle-bg);
            border: 1px solid var(--subtitle-border);
            border-radius: 50px;
            padding: 6px 18px;
            margin-bottom: 1.2rem;
        }
        .slide-title {
            font-family: var(--font-title);
            font-size: clamp(2.2rem, 5vw, 4rem);
            font-weight: 700;
            color: var(--text-primary);
            line-height: 1.2;
            margin-bottom: 1.2rem;
            text-shadow: 0 2px 16px rgba(0,0,0,0.35);
        }
        .slide-description {
            font-family: var(--font-body);
            font-size: clamp(1rem, 2vw, 1.2rem);
            color: var(--text-secondary);
            line-height: 1.8;
            margin-bottom: 2rem;
            max-width: 520px;
        }
        .slide-btn,
        .slide-btn:link,
        .slide-btn:visited {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            background: #C9A84C !important;
            color: #1a1a1a !important;
            font-family: var(--font-body);
            font-weight: 700;
            font-size: 1rem;
            padding: 14px 36px;
            border-radius: 4px;
            text-decoration: none !important;
            letter-spacing: 0.04em;
            transition: background 0.25s, transform 0.2s, box-shadow 0.25s;
            box-shadow: 0 4px 24px rgba(201,168,76,0.25);
        }
        .slide-btn:hover,
        .slide-btn:focus {
            background: #e8c76a !important;
            color: #1a1a1a !important;
            transform: translateY(-2px);
            box-shadow: 0 8px 32px rgba(201,168,76,0.4);
        }
        @keyframes slideIn {
            from { opacity: 0; transform: translateY(30px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        .slide-arrow {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            z-index: 10;
            background: rgba(201,168,76,0.15);
            border: 1px solid rgba(201,168,76,0.4);
            color: #C9A84C;
            width: 52px; height: 52px;
            border-radius: 50%;
            cursor: pointer;
            transition: all 0.25s;
            display: flex; align-items: center; justify-content: center;
        }
        .slide-arrow:hover { background: #C9A84C; color: #1a1a1a; }
        .slide-arrow.prev { right: 24px; }
        .slide-arrow.next { left: 24px; }
        .slide-dots {
            position: absolute;
            bottom: 28px;
            left: 50%;
            transform: translateX(-50%);
            display: flex; gap: 10px;
            z-index: 10;
        }
        .slide-dot {
            width: 10px; height: 10px;
            border-radius: 50%;
            background: rgba(255,255,255,0.4);
            border: 1px solid rgba(201,168,76,0.5);
            cursor: pointer;
            transition: all 0.25s;
        }
        .slide-dot.active {
            background: #C9A84C;
            transform: scale(1.3);
        }
        @media (max-width: 768px) {
            .slideshow-section { height: 70vh; }
            .slide-content { padding: 0 5%; align-items: center; text-align: center; }
        }
    </style>

    <div class="slideshow-wrapper">
        @foreach($slides as $index => $slide)
        <div class="slide {{ $index === 0 ? 'active' : '' }}"
             style="background-image: url('{{ $slide->getImageUrl() }}')">
            <div class="slide-overlay"></div>
            <div class="slide-content">
                @if($slide->subtitle)
                <span class="slide-subtitle">{{ $slide->subtitle }}</span>
                @endif

                <h2 class="slide-title">{{ $slide->title }}</h2>

                @if($slide->description)
                <p class="slide-description">{{ $slide->description }}</p>
                @endif

                @if($slide->button_text && $slide->button_url)
                <a href="{{ $slide->button_url }}" class="slide-btn">
                    {{ $slide->button_text }}
                </a>
                @endif
            </div>
        </div>
        @endforeach

        {{-- فلش‌های ناوبری --}}
        @if($settings->get('show_arrows') === '1')
        <button class="slide-arrow prev" aria-label="قبلی" onclick="slideshowPrev()">
            <svg width="14" height="14" viewBox="0 0 14 14" fill="currentColor">
                <path d="M11 7L5 13 3.6 11.6 8.2 7 3.6 2.4 5 1z"/>
            </svg>
        </button>
        <button class="slide-arrow next" aria-label="بعدی" onclick="slideshowNext()">
            <svg width="14" height="14" viewBox="0 0 14 14" fill="currentColor">
                <path d="M3 7l6-6 1.4 1.4L5.8 7l4.6 4.6L9 13z"/>
            </svg>
        </button>
        @endif

        {{-- نقاط ناوبری --}}
        @if($settings->get('show_dots') === '1')
        <div class="slide-dots" id="slideshow-dots">
            @foreach($slides as $index => $slide)
            <div class="slide-dot {{ $index === 0 ? 'active' : '' }}"
                 onclick="slideshowGoTo({{ $index }})"
                 aria-label="اسلاید {{ $index + 1 }}"></div>
            @endforeach
        </div>
        @endif
    </div>

    <script>
    (function() {
        var slides    = document.querySelectorAll('#main-slideshow .slide');
        var dots      = document.querySelectorAll('#slideshow-dots .slide-dot');
        var section   = document.getElementById('main-slideshow');
        var current   = 0;
        var total     = slides.length;
        var autoplay  = section.dataset.autoplay === '1';
        var interval  = parseInt(section.dataset.interval) || 5000;
        var timer     = null;

        function goTo(index) {
            slides[current].classList.remove('active');
            if (dots[current]) dots[current].classList.remove('active');
            current = (index + total) % total;
            slides[current].classList.add('active');
            if (dots[current]) dots[current].classList.add('active');
        }

        window.slideshowNext = function() { goTo(current + 1); };
        window.slideshowPrev = function() { goTo(current - 1); };
        window.slideshowGoTo = function(i) { goTo(i); };

        function startTimer() {
            if (autoplay && total > 1) {
                timer = setInterval(function() { goTo(current + 1); }, interval);
            }
        }

        function stopTimer() { clearInterval(timer); }

        section.addEventListener('mouseenter', stopTimer);
        section.addEventListener('mouseleave', startTimer);

        startTimer();
    })();
    </script>
</section>
@endif
