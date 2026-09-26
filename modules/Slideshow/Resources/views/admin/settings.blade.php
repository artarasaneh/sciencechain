@extends('admin.layouts.app')
@section('title', 'تنظیمات ماژول اسلایدشو')

@section('content')
<div class="p-6 max-w-2xl space-y-6">

    <div class="flex items-center gap-3">
        <a href="{{ route('admin.slideshow.index') }}" class="text-gray-400 hover:text-gray-600 transition">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
        </a>
        <h1 class="text-2xl font-bold text-gray-900">تنظیمات ماژول اسلایدشو</h1>
    </div>

    {{-- پیام --}}
    @if(session('success'))
    <div class="bg-green-50 border border-green-200 text-green-800 rounded-lg px-4 py-3 text-sm">
        {{ session('success') }}
    </div>
    @endif

    {{-- بخش الف: وضعیت نصب --}}
    <div class="bg-white rounded-xl shadow-sm p-6">
        <h2 class="text-base font-semibold text-gray-800 mb-4">وضعیت ماژول</h2>

        @if($settings->get('is_installed') === '1')
        <div class="flex items-center justify-between p-4 bg-green-50 border border-green-200 rounded-lg">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 bg-green-100 rounded-full flex items-center justify-center">
                    <svg class="w-4 h-4 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                </div>
                <div>
                    <p class="font-medium text-green-800 text-sm">ماژول نصب شده است</p>
                    <p class="text-xs text-green-600">اسلایدشو در صفحه اصلی نمایش داده می‌شود.</p>
                </div>
            </div>
            <form action="{{ route('admin.slideshow.uninstall') }}" method="POST"
                  onsubmit="return confirm('ماژول غیرفعال می‌شود. اسلایدها حذف نمی‌شوند.')">
                @csrf
                <button type="submit"
                        class="px-4 py-2 bg-red-50 text-red-600 border border-red-200 rounded-lg text-sm hover:bg-red-100 transition">
                    غیرفعال کردن ماژول
                </button>
            </form>
        </div>
        @else
        <div class="flex items-center justify-between p-4 bg-gray-50 border border-gray-200 rounded-lg">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 bg-gray-100 rounded-full flex items-center justify-center">
                    <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </div>
                <div>
                    <p class="font-medium text-gray-700 text-sm">ماژول نصب نشده است</p>
                    <p class="text-xs text-gray-500">اسلایدشو در صفحه اصلی نمایش داده نمی‌شود.</p>
                </div>
            </div>
            <form action="{{ route('admin.slideshow.install') }}" method="POST">
                @csrf
                <button type="submit"
                        class="px-4 py-2 bg-indigo-600 text-white rounded-lg text-sm hover:bg-indigo-700 transition">
                    نصب ماژول
                </button>
            </form>
        </div>
        @endif
    </div>

    {{-- بخش ب: تنظیمات نمایش --}}
    <div class="bg-white rounded-xl shadow-sm p-6">
        <h2 class="text-base font-semibold text-gray-800 mb-4">تنظیمات نمایش</h2>

        <form action="{{ route('admin.slideshow.settings.update') }}" method="POST" class="space-y-5" id="slideshowSettingsForm">
            @csrf

            {{-- لایه‌ی روی تصویر (Overlay) --}}
            @php
                $overlayPalette = [
                    '#000000', '#1a1a2e', '#111827', '#333333', '#7c3aed',
                    '#db2777', '#e52727', '#0d9488', '#0284c7', '#78350f',
                ];
                $currentOverlayColor   = $settings->get('overlay_color', '#000000');
                $currentOverlayOpacity = $settings->get('overlay_opacity', '52');
            @endphp
            <div class="py-3 border-b border-gray-100">
                <p class="text-sm font-medium text-gray-700 mb-1">لایه‌ی روی تصویر (Overlay)</p>
                <p class="text-xs text-gray-400 mb-3">
                    رنگ و شفافیت لایه‌ای که روی تصویر اسلایدها می‌نشیند — برای حذف کامل، شفافیت را صفر کنید.
                </p>

                <div class="flex items-center gap-2 mb-3">
                    <input type="color" id="overlayColorPicker" class="border border-gray-300 rounded-lg"
                           value="{{ $currentOverlayColor }}" style="width:48px;height:38px;padding:2px;">
                    <input type="text" id="overlayColorText" value="{{ $currentOverlayColor }}" maxlength="7"
                           class="w-28 border border-gray-300 rounded-lg px-3 py-1.5 text-sm text-center focus:ring-2 focus:ring-indigo-500" style="direction:ltr;">
                    <input type="hidden" name="overlay_color" id="overlayColorInput" value="{{ $currentOverlayColor }}">
                </div>

                <div class="flex flex-wrap gap-2 mb-4">
                    @foreach ($overlayPalette as $swatch)
                        <button type="button" class="overlay-swatch-btn" data-color="{{ $swatch }}"
                                style="width:26px;height:26px;border-radius:6px;border:2px solid #fff;box-shadow:0 0 0 1px #ddd;background:{{ $swatch }};cursor:pointer;"
                                title="{{ $swatch }}"></button>
                    @endforeach
                </div>

                <div class="flex items-center justify-between mb-2">
                    <label class="text-xs text-gray-500">شفافیت لایه</label>
                    <span class="text-xs text-gray-500"><span id="overlayOpacityValue">{{ $currentOverlayOpacity }}</span>٪</span>
                </div>
                <input type="range" name="overlay_opacity" id="overlayOpacityRange" min="0" max="100" step="1"
                       value="{{ $currentOverlayOpacity }}" class="w-full">
                <p class="text-xs text-gray-400 mt-1">۰٪ یعنی لایه کاملاً حذف و تصویر بدون هیچ تیرگی نمایش داده می‌شود.</p>

                {{-- پیش‌نمایش زنده --}}
                <div class="mt-3 rounded-lg overflow-hidden relative" style="height:110px;background:linear-gradient(135deg,#C9A84C,#7c3aed 60%,#0d9488);">
                    <div id="overlayPreviewLayer" class="absolute inset-0"></div>
                    <div class="absolute inset-0 flex items-center justify-center">
                        <span class="text-white text-sm font-medium" style="text-shadow:0 1px 4px rgba(0,0,0,.5);">پیش‌نمایش لایه روی تصویر</span>
                    </div>
                </div>
            </div>

            {{-- پخش خودکار --}}
            <div class="flex items-center justify-between py-3 border-b border-gray-100">
                <div>
                    <p class="text-sm font-medium text-gray-700">پخش خودکار (Autoplay)</p>
                    <p class="text-xs text-gray-400">اسلایدها به صورت خودکار تغییر کنند</p>
                </div>
                <label class="relative inline-flex items-center cursor-pointer">
                    <input type="checkbox" name="autoplay" value="1"
                           {{ $settings->get('autoplay') === '1' ? 'checked' : '' }}
                           class="sr-only peer">
                    <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-indigo-600"></div>
                </label>
            </div>

            {{-- فاصله زمانی --}}
            <div class="flex items-center justify-between py-3 border-b border-gray-100">
                <div>
                    <p class="text-sm font-medium text-gray-700">فاصله بین اسلایدها</p>
                    <p class="text-xs text-gray-400">به میلی‌ثانیه (۵۰۰۰ = ۵ ثانیه)</p>
                </div>
                <input type="number" name="interval" value="{{ $settings->get('interval', '5000') }}"
                       min="1000" max="30000" step="500"
                       class="w-28 border border-gray-300 rounded-lg px-3 py-1.5 text-sm text-center focus:ring-2 focus:ring-indigo-500">
            </div>

            {{-- نمایش فلش --}}
            <div class="flex items-center justify-between py-3 border-b border-gray-100">
                <div>
                    <p class="text-sm font-medium text-gray-700">نمایش دکمه‌های فلش</p>
                    <p class="text-xs text-gray-400">فلش قبلی و بعدی کنار اسلایدشو</p>
                </div>
                <label class="relative inline-flex items-center cursor-pointer">
                    <input type="checkbox" name="show_arrows" value="1"
                           {{ $settings->get('show_arrows') === '1' ? 'checked' : '' }}
                           class="sr-only peer">
                    <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-indigo-600"></div>
                </label>
            </div>

            {{-- نمایش نقاط --}}
            <div class="flex items-center justify-between py-3">
                <div>
                    <p class="text-sm font-medium text-gray-700">نمایش نقاط (Dots)</p>
                    <p class="text-xs text-gray-400">نشانگرهای پایین اسلایدشو</p>
                </div>
                <label class="relative inline-flex items-center cursor-pointer">
                    <input type="checkbox" name="show_dots" value="1"
                           {{ $settings->get('show_dots') === '1' ? 'checked' : '' }}
                           class="sr-only peer">
                    <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-indigo-600"></div>
                </label>
            </div>

            <div class="pt-3 border-t border-gray-100">
                <button type="submit"
                        class="px-6 py-2.5 bg-indigo-600 text-white rounded-lg text-sm font-medium hover:bg-indigo-700 transition">
                    ذخیره تنظیمات
                </button>
            </div>
        </form>
    </div>

</div>

@push('scripts')
<script>
(function () {
    var picker  = document.getElementById('overlayColorPicker');
    var text    = document.getElementById('overlayColorText');
    var hidden  = document.getElementById('overlayColorInput');
    var range   = document.getElementById('overlayOpacityRange');
    var rangeVal= document.getElementById('overlayOpacityValue');
    var preview = document.getElementById('overlayPreviewLayer');
    var swatches = document.querySelectorAll('.overlay-swatch-btn');

    function hexToRgb(hex) {
        hex = hex.replace('#', '');
        return [parseInt(hex.substr(0,2),16), parseInt(hex.substr(2,2),16), parseInt(hex.substr(4,2),16)];
    }

    function updatePreview() {
        var rgb = hexToRgb(hidden.value);
        var alpha = (parseInt(range.value, 10) || 0) / 100;
        preview.style.background = 'rgba(' + rgb.join(',') + ',' + alpha + ')';
        rangeVal.textContent = range.value;
    }

    function applyColor(hex) {
        if (!/^#[0-9a-fA-F]{6}$/.test(hex)) return;
        picker.value = hex;
        text.value = hex;
        hidden.value = hex;
        updatePreview();
    }

    picker.addEventListener('input', function () { applyColor(picker.value); });
    text.addEventListener('input', function () {
        var v = text.value.trim();
        if (v[0] !== '#') v = '#' + v;
        if (/^#[0-9a-fA-F]{6}$/.test(v)) applyColor(v);
    });
    swatches.forEach(function (btn) {
        btn.addEventListener('click', function () { applyColor(btn.dataset.color); });
    });
    range.addEventListener('input', updatePreview);

    updatePreview();
})();
</script>
@endpush
@endsection
