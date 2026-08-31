@extends('admin.layouts.app')

@section('title', 'سفارشی‌سازی قالب')

@section('content')
<div class="container-fluid">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h1 class="h3 mb-1">سفارشی‌سازی قالب</h1>
            <p class="text-muted mb-0">انتخاب حالت نمایش هدر، فوتر و صفحه‌ی اول برای قالب فعال</p>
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

    <form method="POST" action="{{ route('admin.themes.customize.update') }}">
        @csrf

        {{-- هدر --}}
        <div class="card mb-4">
            <div class="card-header"><strong>حالت هدر</strong></div>
            <div class="card-body">
                <div class="row g-3">
                    @foreach ($headerVariants as $key => $variant)
                        <div class="col-12 col-sm-6 col-lg-4">
                            <label class="card h-100 mb-0" style="cursor:pointer;{{ $selected['header'] === $key ? 'border-color:#0d6efd;border-width:2px;' : '' }}">
                                <div class="d-flex align-items-center justify-content-center bg-light text-secondary" style="height:100px;">
                                    <i class="fa-solid fa-window-maximize fa-2x"></i>
                                </div>
                                <div class="card-body d-flex align-items-center gap-2">
                                    <input type="radio" name="header_variant" value="{{ $key }}" class="form-check-input mt-0"
                                        {{ $selected['header'] === $key ? 'checked' : '' }}>
                                    <span>{{ $variant['label'] }}</span>
                                </div>
                            </label>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- فوتر --}}
        <div class="card mb-4">
            <div class="card-header"><strong>حالت فوتر</strong></div>
            <div class="card-body">
                <div class="row g-3">
                    @foreach ($footerVariants as $key => $variant)
                        <div class="col-12 col-sm-6 col-lg-4">
                            <label class="card h-100 mb-0" style="cursor:pointer;{{ $selected['footer'] === $key ? 'border-color:#0d6efd;border-width:2px;' : '' }}">
                                <div class="d-flex align-items-center justify-content-center bg-light text-secondary" style="height:100px;">
                                    <i class="fa-solid fa-table-columns fa-2x"></i>
                                </div>
                                <div class="card-body d-flex align-items-center gap-2">
                                    <input type="radio" name="footer_variant" value="{{ $key }}" class="form-check-input mt-0"
                                        {{ $selected['footer'] === $key ? 'checked' : '' }}>
                                    <span>{{ $variant['label'] }}</span>
                                </div>
                            </label>
                        </div>
                    @endforeach
                </div>
                <p class="text-muted small mb-0 mt-2">
                    فعلاً فقط یک حالت برای فوتر پیاده‌سازی شده؛ حالت‌های بیشتر بعداً اضافه می‌شوند.
                </p>
            </div>
        </div>

        {{-- صفحه اول --}}
        <div class="card mb-4">
            <div class="card-header"><strong>چیدمان صفحه‌ی اول</strong></div>
            <div class="card-body">
                <div class="row g-3">
                    @foreach ($homeVariants as $key => $variant)
                        <div class="col-12 col-sm-6 col-lg-4">
                            <label class="card h-100 mb-0" style="cursor:pointer;{{ $selected['home'] === $key ? 'border-color:#0d6efd;border-width:2px;' : '' }}">
                                <div class="d-flex align-items-center justify-content-center bg-light text-secondary" style="height:100px;">
                                    <i class="fa-solid fa-house fa-2x"></i>
                                </div>
                                <div class="card-body d-flex align-items-center gap-2">
                                    <input type="radio" name="home_variant" value="{{ $key }}" class="form-check-input mt-0"
                                        {{ $selected['home'] === $key ? 'checked' : '' }}>
                                    <span>{{ $variant['label'] }}</span>
                                </div>
                            </label>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <button type="submit" class="btn btn-primary">
            <i class="fa-solid fa-floppy-disk me-1"></i> ذخیره تغییرات
        </button>
    </form>
</div>
@endsection
