@extends('frontend.layouts.app')

@section('title', ($keyword ? (trim((string) \App\Models\Setting::get('bootstrap_theme_blog_search_title_prefix', 'نتایج جستجو برای')) ?: 'نتایج جستجو برای') . ': ' . $keyword : 'جستجو') . ' | ' . bs_site_title())

@section('page-content')
@php
    // تنظیمات «وبلاگ ‹ صفحه جستجو» (پنل Customizer)
    $bsSrPrefix = trim((string) \App\Models\Setting::get('bootstrap_theme_blog_search_title_prefix', 'نتایج جستجو برای')) ?: 'نتایج جستجو برای';
    $bsSrFull = \App\Models\Setting::get('bootstrap_theme_blog_search_sidebar', 'default') === 'full-width';
@endphp
<div id="bsBlogSearch" class="{{ $bsSrFull ? 'container-fluid px-4 py-4' : 'container py-4' }}" style="{{ ($bsSrFull || bs_sidebar_classes((string) \App\Models\Setting::get('bootstrap_theme_blog_search_sidebar', 'default'))['active']) ? '' : 'max-width:800px;' }}">
    <h1 class="h5 mb-4">
        @if($keyword)
            <span id="bsBlogSearchPrefix">{{ $bsSrPrefix }}</span>: «{{ $keyword }}»
        @else
            جستجو در مطالب
        @endif
    </h1>

    @php $bsSbc = bs_sidebar_classes((string) \App\Models\Setting::get('bootstrap_theme_blog_search_sidebar', 'default')); @endphp
    <div class="row g-4 bs-sbl-row" id="bsBlogRow">
    @include('frontend.partials._sidebar_col', ['bsSbClass' => $bsSbc['right'], 'bsSbSide' => 'right'])
    <div class="{{ $bsSbc['main'] }} bs-sbl-main">
    <form action="{{ route('search') }}" method="GET" class="d-flex gap-2 mb-4">
        <input type="search" name="q" class="form-control" placeholder="عبارت جستجو..." value="{{ $keyword }}" minlength="2">
        <button type="submit" class="btn btn-primary">جستجو</button>
    </form>

    @if($posts === null)
        <div class="alert alert-light border text-center py-4">حداقل ۲ حرف برای جستجو وارد کنید.</div>
    @elseif($posts->isEmpty())
        <div class="alert alert-light border text-center py-4">نتیجه‌ای برای «{{ $keyword }}» یافت نشد.</div>
    @else
        <p class="text-muted small mb-3">{{ $posts->total() }} نتیجه یافت شد</p>
        <div class="list-group">
            @foreach($posts as $post)
                <a href="{{ route('blog.show', $post->slug) }}" class="list-group-item list-group-item-action">
                    <h2 class="h6 mb-1">{!! \App\Http\Controllers\Front\SearchController::highlight($post->title, $keyword) !!}</h2>
                    @if($post->excerpt)
                        <p class="small text-muted mb-1">{!! \App\Http\Controllers\Front\SearchController::highlight(\Illuminate\Support\Str::limit($post->excerpt, 140), $keyword) !!}</p>
                    @endif
                    <span class="small text-muted">{{ $post->published_at?->format('Y/m/d') }}</span>
                </a>
            @endforeach
        </div>
        <div class="mt-4">
            {{ $posts->links('pagination::bootstrap-5') }}
        </div>
    @endif
    </div>
    @include('frontend.partials._sidebar_col', ['bsSbClass' => $bsSbc['left'], 'bsSbSide' => 'left'])
    </div>
</div>

{{-- دکمه‌ی مداد ویرایش (فقط ادمین) — منطق مشترک در partial --}}
@include('frontend.partials._admin_edit_pencils', [
    'bsEditSettingsPage' => 'blog-search',
    'bsEditMap' => [
        ['#bsBlogSearch', 'نوار کناری', 'pbcBlogSearchSidebarBtn', null],
        ['#bsBlogSearchPrefix', 'پیشوند عنوان', 'pbcBlogSearchTitlePrefix', null]
    ],
])
@endsection
