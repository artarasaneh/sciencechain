@extends('admin.layouts.app')

@section('title', 'مدیریت قالب‌ها')

@section('content')
<div class="container-fluid">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0">مدیریت قالب‌ها</h1>
    </div>

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if ($themes->isEmpty())
        <div class="alert alert-warning">
            هیچ قالبی ثبت نشده است. دستور <code>php artisan db:seed --class=ThemeSeeder</code> را اجرا کنید.
        </div>
    @else
        <div class="row g-4">
            @foreach ($themes as $theme)
                <div class="col-12 col-md-6 col-xl-4">
                    <div class="card h-100 {{ $theme->is_active ? 'border-success border-2' : '' }}">
                        @if ($theme->preview_image)
                            <img src="{{ asset($theme->preview_image) }}" class="card-img-top" alt="{{ $theme->name }}" style="height:200px;object-fit:cover;">
                        @else
                            <div class="d-flex align-items-center justify-content-center bg-light text-secondary" style="height:200px;">
                                <i class="fa-regular fa-image fa-3x"></i>
                            </div>
                        @endif
                        <div class="card-body">
                            <div class="d-flex align-items-start justify-content-between mb-2">
                                <h5 class="card-title mb-0">{{ $theme->name }}</h5>
                                @if ($theme->is_active)
                                    <span class="badge bg-success">فعال</span>
                                @endif
                            </div>
                            <p class="card-text text-muted small">{{ $theme->description }}</p>
                            <ul class="list-unstyled small text-muted mb-0">
                                <li><strong>Slug:</strong> {{ $theme->slug }}</li>
                                <li><strong>ورژن:</strong> {{ $theme->version }}</li>
                                @if ($theme->author)
                                    <li><strong>سازنده:</strong> {{ $theme->author }}</li>
                                @endif
                            </ul>
                        </div>
                        <div class="card-footer bg-transparent d-flex gap-2">
                            @if ($theme->is_active)
                                <button class="btn btn-success flex-fill" disabled>
                                    <i class="fa-solid fa-check me-1"></i> قالب فعال
                                </button>
                                <a href="{{ route('admin.themes.customize') }}" class="btn btn-outline-primary flex-fill">
                                    <i class="fa-solid fa-sliders me-1"></i> سفارشی‌سازی
                                </a>
                            @else
                                <form action="{{ route('admin.themes.activate', $theme) }}" method="POST" class="flex-fill">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-primary w-100"
                                        onclick="return confirm('آیا از فعال‌سازی قالب «{{ $theme->name }}» مطمئن هستید؟')">
                                        <i class="fa-solid fa-wand-magic-sparkles me-1"></i> فعال‌سازی
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
