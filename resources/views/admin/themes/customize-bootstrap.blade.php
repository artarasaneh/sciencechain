@extends('admin.layouts.app')

@section('title', 'سفارشی‌سازی قالب بوت‌استرپ')

@section('content')
<div class="container-fluid">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h1 class="h3 mb-1">سفارشی‌سازی قالب بوت‌استرپ کلاسیک</h1>
            <p class="text-muted mb-0">رنگ اصلی و رنگ فوتر قالب — لوگو از تنظیمات سراسری سایت خوانده می‌شود</p>
        </div>
        <a href="{{ route('admin.themes.index') }}" class="btn btn-outline-secondary">
            <i class="fa-solid fa-arrow-right me-1"></i> بازگشت به قالب‌ها
        </a>
    </div>

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="alert alert-info d-flex align-items-center gap-2">
        <i class="fa-solid fa-circle-info"></i>
        <div>
            لوگوی سایت (هدر و فاوآیکون) برای همه‌ی قالب‌ها مشترک است — از
            <a href="{{ route('admin.settings.footer') }}">تنظیمات برندینگ</a> قابل تغییر است.
        </div>
    </div>

    <form method="POST" action="{{ route('admin.themes.customize.bootstrap.update') }}">
        @csrf

        @php
            $colorPalette = [
                '#0d6efd', '#6610f2', '#6f42c1', '#d63384', '#dc3545',
                '#fd7e14', '#ffc107', '#198754', '#20c997', '#0dcaf0',
                '#212529', '#495057', '#343a40', '#1a1a2e', '#0f172a',
            ];
        @endphp

        <div class="card mb-4">
            <div class="card-header"><strong>رنگ‌بندی قالب</strong></div>
            <div class="card-body">
                <div class="row g-4">
                    <div class="col-12 col-lg-6">
                        <label class="fw-bold mb-2 d-block">رنگ اصلی سایت (دکمه‌ها، لینک‌ها)</label>
                        <div class="d-flex align-items-center gap-2 mb-3">
                            <input type="color" id="primaryColorPicker" class="form-control form-control-color"
                                   value="{{ $selected['primary_color'] }}" style="width:56px;height:44px;">
                            <input type="text" id="primaryColorText" class="form-control" style="max-width:140px;direction:ltr;text-align:left;"
                                   value="{{ $selected['primary_color'] }}" maxlength="7">
                            <input type="hidden" name="primary_color" id="primaryColorInput" value="{{ $selected['primary_color'] }}">
                        </div>
                        <div class="d-flex flex-wrap gap-2" data-palette-for="primary">
                            @foreach ($colorPalette as $swatch)
                                <button type="button" class="color-swatch-btn" data-color="{{ $swatch }}"
                                        style="width:28px;height:28px;border-radius:6px;border:2px solid #fff;box-shadow:0 0 0 1px #ddd;background:{{ $swatch }};cursor:pointer;"
                                        title="{{ $swatch }}"></button>
                            @endforeach
                        </div>
                    </div>

                    <div class="col-12 col-lg-6">
                        <label class="fw-bold mb-2 d-block">رنگ پس‌زمینه فوتر</label>
                        <div class="d-flex align-items-center gap-2 mb-3">
                            <input type="color" id="footerColorPicker" class="form-control form-control-color"
                                   value="{{ $selected['footer_bg_color'] }}" style="width:56px;height:44px;">
                            <input type="text" id="footerColorText" class="form-control" style="max-width:140px;direction:ltr;text-align:left;"
                                   value="{{ $selected['footer_bg_color'] }}" maxlength="7">
                            <input type="hidden" name="footer_bg_color" id="footerColorInput" value="{{ $selected['footer_bg_color'] }}">
                        </div>
                        <div class="d-flex flex-wrap gap-2" data-palette-for="footer">
                            @foreach ($colorPalette as $swatch)
                                <button type="button" class="color-swatch-btn" data-color="{{ $swatch }}"
                                        style="width:28px;height:28px;border-radius:6px;border:2px solid #fff;box-shadow:0 0 0 1px #ddd;background:{{ $swatch }};cursor:pointer;"
                                        title="{{ $swatch }}"></button>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="mt-4 p-3 rounded" style="background:#f8f9fa;">
                    <p class="text-muted small mb-2">پیش‌نمایش:</p>
                    <div class="d-flex align-items-center gap-3 flex-wrap">
                        <button type="button" id="previewPrimaryBtn" class="btn" style="background:{{ $selected['primary_color'] }};color:#fff;border:none;padding:.5rem 1.5rem;border-radius:.375rem;">
                            افزودن به سبد خرید
                        </button>
                        <div id="previewFooterBox" style="background:{{ $selected['footer_bg_color'] }};color:#fff;padding:.5rem 1.5rem;border-radius:.375rem;">
                            نمونه‌ی فوتر
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <button type="submit" class="btn btn-primary">
            <i class="fa-solid fa-floppy-disk me-1"></i> ذخیره تغییرات
        </button>
    </form>
</div>
@endsection

@push('scripts')
<script>
(function () {
    function setupColorGroup(prefix) {
        var picker = document.getElementById(prefix + 'ColorPicker');
        var text   = document.getElementById(prefix + 'ColorText');
        var hidden = document.getElementById(prefix + 'ColorInput');
        var swatches = document.querySelectorAll('[data-palette-for="' + prefix + '"] .color-swatch-btn');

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
    }

    function updatePreview() {
        document.getElementById('previewPrimaryBtn').style.background = document.getElementById('primaryColorInput').value;
        document.getElementById('previewFooterBox').style.background = document.getElementById('footerColorInput').value;
    }

    setupColorGroup('primary');
    setupColorGroup('footer');
})();
</script>
@endpush
