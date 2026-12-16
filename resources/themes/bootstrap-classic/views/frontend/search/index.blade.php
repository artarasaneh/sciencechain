@extends('frontend.layouts.app')

@section('title', ($keyword ? \App\Support\BlogSearchSettings::titlePrefix() . ': ' . $keyword : 'جستجو') . ' | ' . bs_site_title())

@section('page-content')
@php
    // تنظیمات «وبلاگ ‹ صفحه جستجو» (پنل Customizer)
    $bsSrPrefix = \App\Support\BlogSearchSettings::titlePrefix();
    $bsSrFull = \App\Support\BlogSearchSettings::sidebar() === 'full-width';
@endphp
<div id="bsBlogSearch" class="{{ $bsSrFull ? 'container-fluid px-4 py-4' : 'container py-4' }}" style="{{ ($bsSrFull || bs_sidebar_classes(\App\Support\BlogSearchSettings::sidebar())['active']) ? '' : 'max-width:800px;' }}">
    <h1 class="h5 mb-4" style="overflow-wrap:break-word;word-break:break-word;">
        @if($keyword)
            <span id="bsBlogSearchPrefix">{{ $bsSrPrefix }}</span>: «{{ $keyword }}»
        @else
            جستجو در مطالب
        @endif
    </h1>

    @php $bsSbc = bs_sidebar_classes(\App\Support\BlogSearchSettings::sidebar()); @endphp
    <div class="row g-4 bs-sbl-row" id="bsBlogRow">
    @include('frontend.partials._sidebar_col', ['bsSbClass' => $bsSbc['right'], 'bsSbSide' => 'right'])
    <div class="{{ $bsSbc['main'] }} bs-sbl-main">
    <form action="{{ route('search') }}" method="GET" class="d-flex gap-2 mb-4">
        <input type="search" name="q" class="form-control" placeholder="عبارت جستجو..." value="{{ $keyword }}" minlength="2">
        {{-- دامنه‌ی ویجت «جستجو»ی آرت‌منتور (همه/محصولات/برگه‌ها/…) با جستجوی دوباره از همین صفحه حفظ می‌شود --}}
        @if(!empty($scopeToken))<input type="hidden" name="pbs" value="{{ $scopeToken }}">@endif
        <button type="submit" class="btn btn-primary">جستجو</button>
    </form>

    @php $bsSrList = ($results ?? null) ?? $posts; @endphp
    @if($bsSrList === null)
        <div class="alert alert-light border text-center py-4">حداقل ۲ حرف برای جستجو وارد کنید.</div>
    @elseif($bsSrList->isEmpty())
        <div class="alert alert-light border text-center py-4" style="overflow-wrap:break-word;word-break:break-word;">نتیجه‌ای برای «{{ $keyword }}» یافت نشد.</div>
    @elseif(!empty($results))
        {{-- فرم ویجت «جستجو»ی آرت‌منتور: همان رکوردهای نتایج زنده‌ی ویجت (نوشته/محصول/برگه/پروژه) --}}
        <p class="text-muted small mb-3">{{ $results->total() }} نتیجه یافت شد</p>
        <div class="list-group">
            @foreach($results as $item)
                <a href="{{ $item['url'] }}" class="list-group-item list-group-item-action">
                    <div class="d-flex align-items-start justify-content-between gap-2 mb-1">
                        <h2 class="h6 mb-0">{!! \App\Http\Controllers\Front\SearchController::highlight($item['title'], $keyword) !!}</h2>
                        @if($item['label'] !== '')<span class="badge text-bg-light border fw-normal flex-shrink-0">{{ $item['label'] }}</span>@endif
                    </div>
                    @if($item['excerpt'] !== '')
                        <p class="small text-muted mb-1">{!! \App\Http\Controllers\Front\SearchController::highlight(\Illuminate\Support\Str::limit($item['excerpt'], 140), $keyword) !!}</p>
                    @endif
                    @if($item['meta'] !== '')<span class="small text-muted">{{ $item['meta'] }}</span>@endif
                </a>
            @endforeach
        </div>
        <div class="mt-4">
            {{ $results->links('pagination::bootstrap-5') }}
        </div>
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
