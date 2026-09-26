<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>سفارشی‌سازی زنده — Red Shop</title>
    {{-- Font Awesome + فونت Vazirmatn — self-hosted، از همون باندل ادمین --}}
    <script>
        window.rcUpdateUrl = @json(route('admin.themes.customize.update'));
    </script>
    @vite(['resources/js/app.js', 'resources/js/redshop-customizer.js'])
    <style>
        /* ⚠️ این شِل (پنل تیره + iframe زنده + دستگاه‌های پیش‌نمایش) عیناً
           همون ساختار admin/themes/bootstrap-customizer.blade.php است —
           طبق درخواست صریح کاربر که هر قالبی «سفارشی‌سازی» بشه باید همین
           شکل رو داشته باشه. عرض پنل (300px) هم دقیقاً همون عرض #pb-left-panel
           در ArtMentor است، نه یک عدد دلخواه جدید. */
        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; height: 100%; font-family: 'Vazirmatn', Tahoma, sans-serif; }
        body { display: flex; overflow: hidden; background: #eef1f4; text-align: right; }

        .pbc-preview-wrap {
            flex: 1 1 auto; display: flex; align-items: stretch; justify-content: center;
            background: #dfe3e7; padding: 0; transition: padding .25s;
        }
        .pbc-preview-wrap.is-tablet { padding: 24px; }
        .pbc-preview-wrap.is-mobile { padding: 24px; }
        #pbc-preview { width: 100%; height: 100%; border: 0; background: #fff; transition: width .25s, box-shadow .25s; }
        .pbc-preview-wrap.is-tablet #pbc-preview { max-width: 820px; box-shadow: 0 0 0 1px #c7ccd1, 0 10px 30px rgba(0,0,0,.15); }
        .pbc-preview-wrap.is-mobile #pbc-preview { max-width: 400px; box-shadow: 0 0 0 1px #c7ccd1, 0 10px 30px rgba(0,0,0,.15); }

        .pbc-panel {
            flex: 0 0 300px; display: flex; flex-direction: column;
            background: #1b2430; color: #e6e9ee; height: 100%;
        }
        @media (max-width: 1024px) { .pbc-panel { flex: 0 0 260px; } }

        .pbc-topbar {
            display: flex; align-items: center; justify-content: space-between;
            padding: 12px 16px; border-bottom: 1px solid #2b3542; flex: none;
        }
        .pbc-topbar .pbc-title { font-weight: 700; font-size: 14px; }
        .pbc-btn-close { background: transparent; border: none; color: #9aa4b2; font-size: 18px; cursor: pointer; line-height: 1; padding: 4px; }
        .pbc-btn-close:hover { color: #fff; }
        .pbc-btn-publish { background: #0d6efd; color: #fff; border: none; border-radius: 6px; padding: 7px 16px; font-size: 13px; font-weight: 600; cursor: pointer; }
        .pbc-btn-publish:hover { background: #0b5ed7; }
        .pbc-btn-publish:disabled { opacity: .6; cursor: default; }

        .pbc-status { padding: 10px 16px; font-size: 12px; color: #9aa4b2; border-bottom: 1px solid #2b3542; flex: none; }

        .pbc-body { flex: 1 1 auto; overflow-y: auto; }

        /* آکاردئون — برخلاف بوت‌استرپ که چندسطحی/drill-down است، این‌جا
           چون فقط ۴ بخش واقعی داریم (رنگ‌ها/هدر/فوتر/صفحه‌اول)، یک لیست
           تخت از آکاردئون‌هاست، نه یک درخت ناوبری. */
        .pbc-accordion-header {
            display: flex; align-items: center; justify-content: space-between;
            padding: 14px 16px; border-bottom: 1px solid #2b3542; cursor: pointer;
            font-weight: 700; font-size: 13.5px; color: #fff;
        }
        .pbc-accordion-header:hover { background: #222d3b; }
        .pbc-accordion-header .pbc-chevron { color: #6b7686; font-size: 12px; transition: transform .15s; }
        .pbc-accordion-header.is-open .pbc-chevron { transform: rotate(-90deg); }
        .pbc-accordion-body { display: none; border-bottom: 1px solid #2b3542; padding: 14px 16px; }
        .pbc-accordion-body.is-open { display: block; }

        .pbc-radio-row { display: flex; align-items: center; gap: 8px; padding: 8px 0; font-size: 13px; color: #dfe4ea; cursor: pointer; }
        .pbc-radio-row input[type=radio] { accent-color: #0d6efd; width: 15px; height: 15px; cursor: pointer; flex: none; }

        .pbc-field-label { font-size: 13px; color: #cfd6df; margin-bottom: 8px; display: block; }

        .pbc-devices {
            flex: none; display: flex; align-items: center; justify-content: center; gap: 6px;
            padding: 10px; border-top: 1px solid #2b3542;
        }
        .pbc-device-btn { background: transparent; border: none; color: #8a94a3; font-size: 16px; padding: 8px 14px; border-radius: 6px; cursor: pointer; }
        .pbc-device-btn:hover { color: #fff; }
        .pbc-device-btn.is-active { background: #232d3a; color: #fff; }

        /* انتخاب‌گر رنگ داخل‌صفحه‌ای (نسخه‌ی تیره، هماهنگ با پنل) — دو
           نمونه‌ی همیشه-نمایان (نه پاپ‌آپ)، فقط گرادیان+هیو، بدون آلفا/
           فرمت/سواچ چون رنگ اصلی/دوم قالب همیشه توپرن. */
        .tc-cp-gradient {
            width: 100%; height: 130px; border-radius: 8px; position: relative;
            cursor: crosshair; border: 1px solid #333e4d;
        }
        .tc-cp-dot {
            position: absolute; width: 14px; height: 14px; border-radius: 50%;
            border: 2.5px solid #fff; box-shadow: 0 0 0 1px rgba(0,0,0,0.35), 0 1px 4px rgba(0,0,0,0.4);
            transform: translate(-50%,-50%); pointer-events: none;
        }
        .tc-cp-hue-wrap {
            margin-top: 8px; position: relative; height: 13px; border-radius: 7px; overflow: hidden;
            border: 1px solid #333e4d;
            background: linear-gradient(to right,#f00 0%,#ff0 17%,#0f0 33%,#0ff 50%,#00f 67%,#f0f 83%,#f00 100%);
        }
        input[type=range].tc-cp-slider {
            -webkit-appearance: none; appearance: none; position: absolute; inset: 0;
            width: 100%; height: 100%; background: transparent; cursor: pointer; border: none; outline: none; margin: 0;
        }
        input[type=range].tc-cp-slider::-webkit-slider-thumb {
            -webkit-appearance: none; width: 15px; height: 15px; border-radius: 50%;
            background: #fff; border: 2px solid #fff;
            box-shadow: 0 0 0 1px rgba(0,0,0,0.35), 0 1px 4px rgba(0,0,0,0.35); cursor: pointer;
        }
        input[type=range].tc-cp-slider::-moz-range-thumb {
            width: 15px; height: 15px; border-radius: 50%; background: #fff; border: 2px solid #fff;
            box-shadow: 0 0 0 1px rgba(0,0,0,0.35), 0 1px 4px rgba(0,0,0,0.35); cursor: pointer;
        }

        .pbc-color-row { display: flex; align-items: center; gap: 8px; margin-top: 10px; }
        .pbc-color-swatch { width: 32px; height: 32px; border-radius: 6px; border: 2px solid #333e4d; padding: 0; flex: none; }
        .pbc-color-hex {
            flex: 1; background: #232d3a; border: 1px solid #333e4d; color: #fff;
            border-radius: 6px; padding: 6px 10px; font-size: 12px; direction: ltr; text-align: left;
        }
    </style>
</head>
<body>

    <aside class="pbc-panel">
        <div class="pbc-topbar">
            <a href="{{ route('admin.themes.index') }}" class="pbc-btn-close" title="بازگشت به صفحه انتخاب قالب‌ها">✕</a>
            <span class="pbc-title">پیش‌نمایش زنده — Red Shop</span>
            <button type="button" class="pbc-btn-publish" id="pbcPublishBtn">انتشار</button>
        </div>

        <div class="pbc-status">
            تغییرات فقط پس از «انتشار» روی سایت واقعی ذخیره می‌شن — تا آن زمان فقط همین پیش‌نمایش را می‌بینید.
        </div>

        <div class="pbc-body">

            {{-- ═══ رنگ‌ها ═══ --}}
            <div class="pbc-accordion-header is-open" data-accordion>رنگ‌ها <span class="pbc-chevron">‹</span></div>
            <div class="pbc-accordion-body is-open">

                <label class="pbc-field-label">رنگ اصلی</label>
                <div class="tc-cp" id="rcPrimaryPicker">
                    <div class="tc-cp-gradient"><div class="tc-cp-dot"></div></div>
                    <div class="tc-cp-hue-wrap"><input type="range" class="tc-cp-slider tc-cp-hue" min="0" max="360" step="1"></div>
                </div>
                <div class="pbc-color-row">
                    <button type="button" class="pbc-color-swatch" id="rcPrimarySwatch" style="background:{{ $selected['primary_color'] }}"></button>
                    <input type="text" class="pbc-color-hex" id="rcPrimaryHex" value="{{ $selected['primary_color'] }}" maxlength="7">
                </div>

                <label class="pbc-field-label" style="margin-top:20px">رنگ دوم</label>
                <div class="tc-cp" id="rcSecondaryPicker">
                    <div class="tc-cp-gradient"><div class="tc-cp-dot"></div></div>
                    <div class="tc-cp-hue-wrap"><input type="range" class="tc-cp-slider tc-cp-hue" min="0" max="360" step="1"></div>
                </div>
                <div class="pbc-color-row">
                    <button type="button" class="pbc-color-swatch" id="rcSecondarySwatch" style="background:{{ $selected['secondary_color'] }}"></button>
                    <input type="text" class="pbc-color-hex" id="rcSecondaryHex" value="{{ $selected['secondary_color'] }}" maxlength="7">
                </div>
            </div>

            {{-- ═══ حالت هدر ═══ --}}
            <div class="pbc-accordion-header" data-accordion>حالت هدر <span class="pbc-chevron">‹</span></div>
            <div class="pbc-accordion-body">
                @foreach ($headerVariants as $key => $variant)
                    <label class="pbc-radio-row">
                        <input type="radio" name="header_variant" value="{{ $key }}" {{ $selected['header'] === $key ? 'checked' : '' }}>
                        {{ $variant['label'] }}
                    </label>
                @endforeach
            </div>

            {{-- ═══ حالت فوتر ═══ --}}
            <div class="pbc-accordion-header" data-accordion>حالت فوتر <span class="pbc-chevron">‹</span></div>
            <div class="pbc-accordion-body">
                @foreach ($footerVariants as $key => $variant)
                    <label class="pbc-radio-row">
                        <input type="radio" name="footer_variant" value="{{ $key }}" {{ $selected['footer'] === $key ? 'checked' : '' }}>
                        {{ $variant['label'] }}
                    </label>
                @endforeach
                <p style="font-size:11px;color:#6b7686;margin:8px 0 0">فعلاً فقط یک حالت برای فوتر پیاده‌سازی شده؛ حالت‌های بیشتر بعداً اضافه می‌شوند.</p>
            </div>

            {{-- ═══ چیدمان صفحه‌ی اول ═══ --}}
            <div class="pbc-accordion-header" data-accordion>چیدمان صفحه‌ی اول <span class="pbc-chevron">‹</span></div>
            <div class="pbc-accordion-body">
                @foreach ($homeVariants as $key => $variant)
                    <label class="pbc-radio-row">
                        <input type="radio" name="home_variant" value="{{ $key }}" {{ $selected['home'] === $key ? 'checked' : '' }}>
                        {{ $variant['label'] }}
                    </label>
                @endforeach
            </div>

        </div>

        <div class="pbc-devices">
            <button type="button" class="pbc-device-btn is-active" data-device="desktop" title="دسکتاپ">🖥️</button>
            <button type="button" class="pbc-device-btn" data-device="tablet" title="تبلت">📱</button>
            <button type="button" class="pbc-device-btn" data-device="mobile" title="موبایل">📲</button>
        </div>
    </aside>

    <div class="pbc-preview-wrap" id="pbcPreviewWrap">
        <iframe id="pbc-preview" src="{{ url('/') }}" title="پیش‌نمایش زنده"></iframe>
    </div>

</body>
</html>
