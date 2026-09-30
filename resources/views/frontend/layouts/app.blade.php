@extends('layouts.app')

@push('head')
    @php
        // «عمومی ‹ برچسب‌های سئو و عنوان»: توضیحات/کلیدواژه‌ی پیش‌فرض سراسری (فقط وقتی صفحه خودش ندارد)
        if (filter_var(\App\Models\Setting::get('bootstrap_theme_seo_meta_tags_enabled', true), FILTER_VALIDATE_BOOLEAN)) {
            $bsSeoDesc = trim((string) \App\Models\Setting::get('bootstrap_theme_seo_short_description', ''));
            $bsSeoKeys = array_values(array_filter(array_map('trim', preg_split('/[,،\n]+/u', (string) \App\Models\Setting::get('bootstrap_theme_seo_keywords', '')))));
            if ($bsSeoDesc !== '' && (! SEOMeta::getDescription() || SEOMeta::getDescription() === config('seotools.meta.defaults.description'))) { SEOMeta::setDescription($bsSeoDesc); }
            if ($bsSeoKeys && ! SEOMeta::getKeywords()) { SEOMeta::setKeywords($bsSeoKeys); }
        }
    @endphp
    {{-- SEO Tools --}}
    {!! SEOMeta::generate() !!}
    {!! OpenGraph::generate() !!}
@endpush

@push('styles')
    {{-- Alpine.js --}}
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>
        .prose { line-height: 2; }
        .prose p { margin-bottom: 1.25rem; }
        .prose h2 { font-size: 1.25rem; font-weight: 700; margin: 2rem 0 1rem; color: #1f2937; }
        .prose h3 { font-size: 1.1rem; font-weight: 600; margin: 1.5rem 0 0.75rem; }
        .prose img { border-radius: .5rem; max-width: 100%; }
        .prose blockquote { border-right: 4px solid #2563eb; padding-right: 1rem; color: #6b7280; font-style: italic; }
        .prose ul { list-style: disc; padding-right: 1.5rem; margin-bottom: 1rem; }
        .prose ol { list-style: decimal; padding-right: 1.5rem; margin-bottom: 1rem; }
        .prose a { color: #2563eb; text-decoration: underline; }
        .line-clamp-2 { display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
        .line-clamp-3 { display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; }
        mark { background-color: #fef08a; border-radius: 2px; padding: 0 2px; }
    </style>
@endpush

@section('content')
    @if(session('success'))
        <div class="container" style="padding-top:1rem">
            <div class="alert alert-success">{{ session('success') }}</div>
        </div>
    @endif
    @if(session('error'))
        <div class="container" style="padding-top:1rem">
            <div class="alert alert-danger">{{ session('error') }}</div>
        </div>
    @endif

    @yield('page-content')
@endsection
