@extends('frontend.layouts.app')

@section('title', 'وبلاگ | ' . bs_site_title())

@section('page-content')
@include('frontend.partials._title_bar', ['bsTbTitle' => 'وبلاگ', 'bsTbCrumbs' => [['خانه', url('/')], ['وبلاگ', null]]])
@php
    // تنظیمات «وبلاگ ‹ تنظیمات بایگانی» (پنل Customizer) — app/Support/BlogArchiveSettings.php
    $bsBlogTitleType = \App\Support\BlogArchiveSettings::titleType();
    $bsBlogTitleOff = $bsBlogTitleType === 'disabled';
    $bsBlogTitleCustom = \App\Support\BlogArchiveSettings::titleContentFor($bsBlogTitleType, \App\Support\BlogArchiveSettings::titleImage(), \App\Support\BlogArchiveSettings::titleShortcode(), \App\Support\BlogArchiveSettings::titlePage());
    // درخواست پیش‌نمایش زنده‌ی پنل برای انتخاب برگه
    if (request()->filled('bs_preview_title_page')) {
        $bsBlogTitleCustom = \App\Support\BlogArchiveSettings::titleContentFor('custom-page-content', null, null, request('bs_preview_title_page'));
    }
    if ($bsBlogTitleCustom !== '') { $bsBlogTitleOff = true; }
    $bsBlogSb = \App\Support\BlogArchiveSettings::sidebar();
    $bsBlogContainer = $bsBlogSb === 'full-width' ? 'container-fluid px-4 py-4' : 'container py-4';
    $bsBlogContainerStyle = $bsBlogSb === 'centered' ? 'max-width:960px;' : '';
    $bsBlogExcerptBy = \App\Support\BlogArchiveSettings::excerptBy();
    $bsBlogExcerptLen = \App\Support\BlogArchiveSettings::excerptLength();
    $bsBlogReadmore = \App\Support\BlogArchiveSettings::readmoreText();
    $bsBlogReadmoreIcon = \App\Support\BlogArchiveSettings::readmoreIcon();
    $bsBlogHoverIcon = \App\Support\BlogArchiveSettings::hoverIcon();
    $bsBlogPlaceholder = \App\Support\BlogArchiveSettings::placeholderEnabled();
    $bsBlogExcerpt = fn ($post) => \App\Support\BlogArchiveSettings::excerptFor($post, $bsBlogExcerptBy, $bsBlogExcerptLen);
@endphp
<div class="{{ $bsBlogContainer }} bs-blog-container" id="bsBlogContainer" style="{{ $bsBlogContainerStyle }}">
    <div id="bsBlogTitleBlock" class="mb-3" @if($bsBlogTitleCustom === '') style="display:none" @endif>{!! $bsBlogTitleCustom !!}</div>
    <nav aria-label="breadcrumb" class="mb-3 bs-tb-inline" id="bsBlogBreadcrumb" @if($bsBlogTitleOff) style="display:none" @endif>
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="{{ url('/') }}" class="text-decoration-none">خانه</a></li>
            <li class="breadcrumb-item active">وبلاگ</li>
        </ol>
    </nav>

    <h1 class="h4 mb-4 bs-tb-inline" id="bsBlogTitle" @if($bsBlogTitleOff) style="display:none" @endif>وبلاگ</h1>
    @php $bsSbc = bs_sidebar_classes((string) $bsBlogSb); @endphp
    <div class="row g-4 bs-sbl-row" id="bsBlogRow">
    @include('frontend.partials._sidebar_col', ['bsSbClass' => $bsSbc['right'], 'bsSbSide' => 'right'])
    <div class="{{ $bsSbc['main'] }} bs-sbl-main">

    @if($posts->isEmpty())
        <div class="alert alert-light border text-center py-5">مطلبی یافت نشد.</div>
    @else
        <div class="row g-4" id="bsBlogGrid">
            @foreach($posts as $post)
                <div class="col-md-6 col-lg-4">
                    <div class="card h-100 border-0 shadow-sm bs-blog-post">
                        @if($post->featured_image)
                            <a href="{{ route('blog.show', $post->slug) }}" class="position-relative d-block overflow-hidden bs-blog-img">
                                <img src="{{ asset('storage/' . $post->featured_image) }}" class="card-img-top bs-blog-image" alt="{{ $post->title }}" style="aspect-ratio:16/9;object-fit:cover;">
                                <span class="bs-blog-hover-icon"><i class="{{ $bsBlogHoverIcon }}" data-bs-blog-hover-icon></i></span>
                            </a>
                        @elseif($bsBlogPlaceholder)
                            <a href="{{ route('blog.show', $post->slug) }}" class="d-flex align-items-center justify-content-center bg-light text-muted bs-blog-placeholder" style="aspect-ratio:16/9;">
                                <i class="fa-regular fa-image fa-2x"></i>
                            </a>
                        @endif
                        <div class="card-body d-flex flex-column bs-blog-package">
                            @if($post->category)
                                <a href="{{ route('category.show', $post->category->slug) }}" class="badge bg-primary-subtle text-primary text-decoration-none mb-2 align-self-start">{{ $post->category->name }}</a>
                            @endif
                            <a href="{{ route('blog.show', $post->slug) }}" class="text-decoration-none text-dark">
                                <h2 class="h6 bs-blog-title">{{ $post->title }}</h2>
                            </a>
                            @if($bsBlogExcerptLen > 0 && ($ex = $bsBlogExcerpt($post)) !== '')
                                <p class="small bs-mutedtxt flex-grow-1 bs-blog-excerpt" data-bs-blog-excerpt data-full="{{ trim(preg_replace('/\s+/u', ' ', (string) ($post->excerpt ?: strip_tags((string) $post->content)))) }}">{{ $ex }}</p>
                            @endif
                            <a href="{{ route('blog.show', $post->slug) }}" class="small text-decoration-none mt-1 align-self-start bs-blog-readmore"><span data-bs-blog-readmore>{{ $bsBlogReadmore }}</span> <i class="{{ $bsBlogReadmoreIcon }} ms-1 bs-blog-readmore-icon" data-bs-blog-readmore-icon></i></a>
                            <div class="small bs-mutedtxt mt-2 bs-blog-meta">
                                <span class="bs-blog-meta-avatar"><i class="fa-regular fa-user me-1"></i></span><span class="bs-blog-meta-title">{{ $post->user->display_name ?? $post->user->name ?? '' }}</span>
                                <span class="mx-1">·</span>
                                <span class="bs-blog-meta-date"><i class="fa-regular fa-calendar me-1"></i>{{ $post->published_at?->format('Y/m/d') }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-4 bs-blog-pagination">
            {{ $posts->links('pagination::bootstrap-5') }}
        </div>
    @endif
    </div>
    @include('frontend.partials._sidebar_col', ['bsSbClass' => $bsSbc['left'], 'bsSbSide' => 'left'])
    </div>
</div>
<style>
    .bs-blog-hover-icon { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; background: rgba(0,0,0,.35); font-size: 1.5rem; opacity: 0; transition: opacity .25s ease; }
    :where(.bs-blog-hover-icon) { color: #fff; }
    .bs-blog-img:hover .bs-blog-hover-icon { opacity: 1; }
</style>

{{-- دکمه‌ی مداد ویرایش (فقط ادمین) — منطق مشترک در partial --}}
@include('frontend.partials._admin_edit_pencils', [
    'bsEditSettingsPage' => 'blog-archive-settings',
    'bsEditMap' => [
        ['#bsBlogBreadcrumb', 'نوع عنوان', 'pbcBlogTitleTypeBtn', null],
        ['#bsBlogTitleBlock', 'نوع عنوان (محتوای سفارشی)', 'pbcBlogTitleTypeBtn', null],
        ['#bsBlogContainer', 'نوار کناری / کانتینر', 'pbcBlogSidebarBtn', 'blog-archive-container'],
        ['#bsBlogGrid', 'الگو', 'pbcBlogPatternBtn', null],
        ['.bs-blog-post', 'کارت نوشته', 'pbcBlogPostsPerPageNum', 'blog-archive-posts'],
        ['.bs-blog-image', 'تصویر', 'pbcBlogImageSize', 'blog-archive-image'],
        ['.bs-blog-placeholder', 'جایگزین تصویر', 'pbcBlogPlaceholderEnabled', null],
        ['.bs-blog-hover-icon', 'آیکون هاور', 'pbcBlogHoverIconPick', 'blog-archive-hover-icon'],
        ['.bs-blog-package', 'بسته بندی', null, 'blog-archive-package'],
        ['.bs-blog-title', 'عنوان', null, 'blog-archive-title'],
        ['.bs-blog-excerpt', 'چکیده', 'pbcBlogExcerptLengthNum', 'blog-archive-excerpt'],
        ['.bs-blog-readmore', 'ادامه مطلب', 'pbcBlogReadmoreText', 'blog-archive-readmore'],
        ['.bs-blog-readmore-icon', 'آیکون ادامه مطلب', 'pbcBlogReadmoreIconPick', 'blog-archive-readmore-icon'],
        ['.bs-blog-meta', 'متا', null, 'blog-archive-meta-container'],
        ['.bs-blog-meta-avatar', 'آواتار', null, 'blog-archive-meta-avatar'],
        ['.bs-blog-meta-title', 'نام نویسنده', null, 'blog-archive-meta-title'],
        ['.bs-blog-meta-date', 'تاریخ', null, 'blog-archive-meta-date'],
        ['.bs-blog-pagination', 'صفحه بندی', null, 'blog-archive-pagination']
    ],
])
@endsection
