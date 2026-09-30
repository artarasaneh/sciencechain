@extends('frontend.layouts.app')

@section('title', 'وبلاگ | ' . bs_site_title())

@section('page-content')
@include('frontend.partials._title_bar', ['bsTbTitle' => 'وبلاگ', 'bsTbCrumbs' => [['خانه', url('/')], ['وبلاگ', null]]])
@php
    // تنظیمات «وبلاگ ‹ تنظیمات بایگانی» (پنل Customizer)
    $bsBlogGet = fn (string $k, $d = null) => \App\Models\Setting::get('bootstrap_theme_blog_archive_' . $k, $d);
    $bsBlogTitleType = $bsBlogGet('title_type', 'default');
    $bsBlogTitleOff = $bsBlogTitleType === 'disabled';
    // «تصویر/کد کوتاه/محتوای برگه‌ی دلخواه»: محتوای سفارشی جای راهنمای مسیر و عنوان می‌نشیند؛ محتوای خالی = پیش‌فرض
    $bsTitleContentFor = function (string $type, ?string $image, ?string $shortcode, $pageId): string {
        if ($type === 'custom-image' && $image) {
            return '<img src="' . e($image) . '" alt="" class="img-fluid w-100 rounded">';
        }
        if ($type === 'custom-shortcode' && $shortcode) {
            return $shortcode;
        }
        if ($type === 'custom-page-content' && is_numeric($pageId)) {
            return (string) \App\Models\Page::where('id', (int) $pageId)->where('status', 'published')->value('content');
        }
        return '';
    };
    $bsBlogTitleCustom = $bsTitleContentFor($bsBlogTitleType, (string) $bsBlogGet('title_image', ''), (string) $bsBlogGet('title_shortcode', ''), $bsBlogGet('title_page', ''));
    // درخواست پیش‌نمایش زنده‌ی پنل برای انتخاب برگه
    if (request()->filled('bs_preview_title_page')) {
        $bsBlogTitleCustom = $bsTitleContentFor('custom-page-content', null, null, request('bs_preview_title_page'));
    }
    if ($bsBlogTitleCustom !== '') { $bsBlogTitleOff = true; }
    $bsBlogSb = $bsBlogGet('sidebar', 'default');
    $bsBlogContainer = $bsBlogSb === 'full-width' ? 'container-fluid px-4 py-4' : 'container py-4';
    $bsBlogContainerStyle = $bsBlogSb === 'centered' ? 'max-width:960px;' : '';
    $bsBlogExcerptBy = $bsBlogGet('excerpt_by', 'words') === 'chars' ? 'chars' : 'words';
    $bsBlogExcerptLen = max(0, min(200, (int) $bsBlogGet('excerpt_length', 20)));
    $bsBlogReadmore = trim((string) $bsBlogGet('readmore_text', 'ادامه مطلب')) ?: 'ادامه مطلب';
    $bsBlogReadmoreIcon = trim((string) $bsBlogGet('readmore_icon', '')) ?: 'fa-solid fa-arrow-left';
    $bsBlogHoverIcon = trim((string) $bsBlogGet('hover_icon', '')) ?: 'fa-solid fa-link';
    $bsBlogPlaceholder = filter_var($bsBlogGet('placeholder_enabled', true), FILTER_VALIDATE_BOOLEAN);
    // چکیده: خلاصه‌ی دستی نوشته، وگرنه متن محتوا بدون تگ
    $bsBlogExcerpt = function ($post) use ($bsBlogExcerptBy, $bsBlogExcerptLen): string {
        $src = trim((string) ($post->excerpt ?: strip_tags((string) $post->content)));
        $src = trim(preg_replace('/\s+/u', ' ', $src));
        return $bsBlogExcerptBy === 'chars'
            ? \Illuminate\Support\Str::limit($src, $bsBlogExcerptLen)
            : \Illuminate\Support\Str::words($src, $bsBlogExcerptLen);
    };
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
