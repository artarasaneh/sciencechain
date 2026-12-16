@extends('frontend.layouts.app')

@section('title', ($post->meta_title ?: $post->title) . ' | ' . bs_site_title())

@section('page-content')
@include('frontend.partials._title_bar', ['bsTbTitle' => $post->title, 'bsTbCrumbs' => array_values(array_filter([['خانه', url('/')], ['وبلاگ', route('blog.index')], $post->category ? [$post->category->name, route('category.show', $post->category->slug)] : null, [$post->title, null]]))])
@php
    // تنظیمات «وبلاگ ‹ تنظیمات برای هر نوشته» (پنل Customizer) — app/Support/BlogSingleSettings.php
    $bsSgFeat = \App\Support\BlogSingleSettings::features();
    $bsSgOn = fn (string $f) => \App\Support\BlogSingleSettings::isFeatureOn($f, $bsSgFeat);
    $bsSgSb = \App\Support\BlogSingleSettings::sidebar();
    $bsSgRelCols = \App\Support\BlogSingleSettings::relatedColumns();
    $bsSgRelCls = \App\Support\BlogSingleSettings::relatedColumnClass($bsSgRelCols);
    $bsSgRelTitle = \App\Support\BlogSingleSettings::relatedTitle();
    $bsSgTitleMeta = \App\Support\BlogSingleSettings::titleMetaEnabled();
    $bsSgMetaBlock = \App\Support\BlogSingleSettings::metaBlockEnabled();
    $bsSgRelImgRatio = \App\Support\BlogSingleSettings::relatedImageAspectRatio(\App\Support\BlogSingleSettings::relatedImageSize());
@endphp
<div id="bsBlogSingle" class="bs-blog-single {{ $bsSgSb === 'full-width' ? 'container-fluid px-4 py-4' : 'container py-4' }}" style="{{ ($bsSgSb === 'full-width' || bs_sidebar_classes((string) $bsSgSb)['active']) ? '' : 'max-width:900px;' }}">
    <nav aria-label="breadcrumb" class="mb-3 bs-tb-inline">
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="{{ url('/') }}" class="text-decoration-none">خانه</a></li>
            <li class="breadcrumb-item"><a href="{{ route('blog.index') }}" class="text-decoration-none">وبلاگ</a></li>
            @if($post->category)
                <li class="breadcrumb-item"><a href="{{ route('category.show', $post->category->slug) }}" class="text-decoration-none">{{ $post->category->name }}</a></li>
            @endif
            <li class="breadcrumb-item active">{{ $post->title }}</li>
        </ol>
    </nav>

    @php $bsSbc = bs_sidebar_classes((string) $bsSgSb); @endphp
    <div class="row g-4 bs-sbl-row" id="bsBlogRow">
    @include('frontend.partials._sidebar_col', ['bsSbClass' => $bsSbc['right'], 'bsSbSide' => 'right'])
    <div class="{{ $bsSbc['main'] }} bs-sbl-main">
    <article>
@php $bsInlineH1Tag = \App\Support\TitleBreadcrumb::inlineTitleTag(); @endphp{{-- سئو: یک h1 در صفحه — TitleBreadcrumb::barHoldsH1() --}}
        <{{ $bsInlineH1Tag }} class="h3 mb-3 bs-bsg-title bs-tb-inline">{{ $post->title }}</{{ $bsInlineH1Tag }}>

        <div id="bsBsgTitleMeta" class="d-flex align-items-center gap-3 small bs-mutedtxt mb-4 flex-wrap bs-bsg-title-meta{{ $bsSgMetaBlock ? ' bs-bsg-meta-block' : '' }}">
            <span class="bs-bsg-meta" data-bs-sg="author" @if(!$bsSgOn('author')) style="display:none" @endif><i class="fa-regular fa-user me-1 bs-bsg-meta-icon"></i><span class="bs-bsg-meta-label" @if(!$bsSgTitleMeta) style="display:none" @endif>منتشر شده توسط </span>@php $bsAuthorMember = \App\Models\TeamMember::forUser($post->user); @endphp @if($bsAuthorMember)<a href="{{ $bsAuthorMember->url() }}" class="text-reset" rel="author">{{ $post->user->display_name ?? $post->user->name ?? '' }}</a> @else {{ $post->user->display_name ?? $post->user->name ?? '' }} @endif</span>
            <span class="bs-bsg-meta" data-bs-sg="date" @if(!$bsSgOn('date')) style="display:none" @endif><i class="fa-regular fa-calendar me-1 bs-bsg-meta-icon"></i><span class="bs-bsg-meta-label" @if(!$bsSgTitleMeta) style="display:none" @endif>منتشر شده در </span>{{ $post->published_at?->format('Y/m/d') }}</span>
            <span class="bs-bsg-meta" data-bs-sg="views" @if(!$bsSgOn('views')) style="display:none" @endif><i class="fa-regular fa-eye me-1 bs-bsg-meta-icon"></i>{{ number_format($post->view_count) }} بازدید</span>
            @if($post->category)
                <a class="bs-bsg-meta badge bg-primary-subtle text-primary text-decoration-none" data-bs-sg="categories" @if(!$bsSgOn('categories')) style="display:none" @endif href="{{ route('category.show', $post->category->slug) }}">{{ $post->category->name }}</a>
            @endif
        </div>

        @if($post->featured_image)
            <img data-bs-sg="featured-image" src="{{ asset('storage/' . $post->featured_image) }}"{!! \App\Support\ResponsiveImage::attrs($post->featured_image, true, \App\Support\ResponsiveImage::SIZES_CONTENT) !!} class="img-fluid rounded mb-4 w-100 bs-bsg-image" alt="{{ $post->title }}" style="aspect-ratio:16/8;object-fit:cover;{{ $bsSgOn('featured-image') ? '' : 'display:none;' }}">
        @endif

        {{-- 🐛 ۲۰۲۶-۱۲-۰۸ — متن نوشته‌ای که با آرت‌منتور چیدمان گرفته (کانتینر/ویجت، نه فقط متن ساده) runtime آرت‌منتور
             (CSS پایه + اسکریپت‌های تعاملی) را فقط وقتی می‌گرفت که سربرگ/پاورقی‌ساز هم روی صفحه بود. --}}
        @if(str_contains((string) $post->content, 'data-container-id=') && view()->exists('artmentor::partials._runtime_head')){!! \App\Support\BuilderRuntime::open() !!}@endif
        <div class="fs-6 lh-lg ar-content">{!! \App\Support\ContentImages::optimize($post->content) !!}</div>
        {{-- ماژول سئو ‹ تب «اسکیما»: سؤالات متداول قابل‌مشاهده (همان FAQPage در JSON-LD) --}}
        {!! \App\Support\SeoExtension::get()?->faqHtml($post) !!}

        @if($post->tags->isNotEmpty())
            <div class="d-flex flex-wrap gap-2 mt-4" data-bs-sg="tags" @if(!$bsSgOn('tags')) style="display:none" @endif>
                @foreach($post->tags as $tag)
                    <a href="{{ route('tag.show', $tag->slug) }}" class="badge text-decoration-none" style="background:{{ $tag->color ?? '#6c757d' }};">#{{ $tag->name }}</a>
                @endforeach
            </div>
        @endif

        @include('frontend.posts._author_box')

        @include('frontend.partials._share_icons', ['bsShareType' => 'post', 'bsShareTitle' => $post->title])
    </article>

    {{-- ═══ نوشته‌ی قبلی / بعدی ═══ --}}
    @if(($prevPost ?? null) || ($nextPost ?? null))
        <div class="d-flex justify-content-between gap-3 mt-4 pt-3 border-top bs-bsg-nav" data-bs-sg="prev-next" @if(!$bsSgOn('prev-next')) style="display:none !important" @endif>
            <div>@if($prevPost ?? null)<small class="d-block bs-mutedtxt bs-bsg-nav-subtitle">نوشته قبلی</small><a href="{{ route('blog.show', $prevPost->slug) }}" class="text-decoration-none small bs-bsg-nav-title"><i class="fa-solid fa-arrow-right ms-1 bs-bsg-nav-icon"></i> {{ $prevPost->title }}</a>@endif</div>
            <div>@if($nextPost ?? null)<small class="d-block bs-mutedtxt bs-bsg-nav-subtitle">نوشته بعدی</small><a href="{{ route('blog.show', $nextPost->slug) }}" class="text-decoration-none small bs-bsg-nav-title">{{ $nextPost->title }} <i class="fa-solid fa-arrow-left me-1 bs-bsg-nav-icon"></i></a>@endif</div>
        </div>
    @endif

    {{-- ═══ مطالب مرتبط ═══ --}}
    @if($relatedPosts->isNotEmpty())
        <div class="mt-5 bs-bsg-related" id="bsSgRelated" @if($bsSgRelCols === 'none') style="display:none" @endif>{!! \App\Support\RelatedPosts::open() !!}
            <h2 class="h5 border-bottom pb-2 mb-4 bs-bsg-related-title" id="bsSgRelatedTitle">{{ $bsSgRelTitle }}</h2>
            <div class="row g-4">
                @foreach($relatedPosts as $related)
                    <div class="{{ $bsSgRelCls }}" data-bs-sg-relcol>
                        <div class="card h-100 border-0 shadow-sm bs-bsg-rel-post">
                            @if($related->featured_image)
                                <a href="{{ route('blog.show', $related->slug) }}">
                                    <img src="{{ asset('storage/' . $related->featured_image) }}"{!! \App\Support\ResponsiveImage::attrs($related->featured_image, false, \App\Support\ResponsiveImage::SIZES_CARD) !!} class="card-img-top bs-bsg-rel-image" alt="{{ $related->title }}" style="aspect-ratio:{{ $bsSgRelImgRatio ?? '16/9' }};object-fit:cover;">
                                </a>
                            @endif
                            <div class="card-body">
                                <a href="{{ route('blog.show', $related->slug) }}" class="text-decoration-none text-dark">
                                    <h3 class="h6 mb-0 bs-bsg-rel-title">{{ $related->title }}</h3>
                                </a>
                                <div class="small bs-mutedtxt mt-2 bs-bsg-rel-meta">
                                    <span>{{ $related->published_at?->format('Y/m/d') }}</span>
                                    @if($related->category)
                                        <a href="{{ route('category.show', $related->category->slug) }}" class="text-decoration-none mx-1 bs-bsg-rel-meta-link">{{ $related->category->name }}</a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        {!! \App\Support\RelatedPosts::close() !!}</div>
        {{-- «سرعت و عملکرد ‹ بخش پست‌های مرتبط»: ساخت محتوای template نزدیک دید --}}
        @if(\App\Support\RelatedPosts::delayEnabled())
            @include('frontend.partials._related_posts_assets')
        @endif
    @endif

    {{-- ═══ دیدگاه‌ها ═══ --}}
    <div class="mt-5 bs-bsg-comments" id="bsPostComments">{!! \App\Support\PostComments::open() !!}
        <h2 class="h5 border-bottom pb-2 mb-4">دیدگاه‌ها ({{ $post->comments->count() }})</h2>

        @forelse($post->comments as $comment)
            <div class="d-flex gap-3 mb-4">
                {{-- بدون آواتار: src خالی باعث درخواست دوباره‌ی خودِ صفحه می‌شد ⇒ حرف اول نام به‌جای تصویر --}}
                @if(! empty($comment->user?->avatar_url))
                    <img src="{{ $comment->user->avatar_url }}" alt="{{ $comment->author_name ?? $comment->user->name }}" width="44" height="44" loading="lazy" decoding="async" class="rounded-circle" style="object-fit:cover;" onerror="this.style.display='none'">
                @else
                    <span class="rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0 bg-light text-secondary fw-bold" style="width:44px;height:44px" aria-hidden="true">{{ mb_substr(trim((string) ($comment->author_name ?? $comment->user?->name ?? '?')), 0, 1) ?: '?' }}</span>
                @endif
                <div class="flex-grow-1">
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <strong>{{ $comment->user->display_name ?? $comment->user->name ?? $comment->author_name }}</strong>
                        <span class="small text-muted">{{ $comment->created_at->format('Y/m/d H:i') }}</span>
                    </div>
                    <p class="mb-0">{{ $comment->content }}</p>

                    @foreach($comment->replies as $reply)
                        <div class="d-flex gap-3 mt-3 ms-4 border-start ps-3">
                            <div class="flex-grow-1">
                                <div class="d-flex align-items-center gap-2 mb-1">
                                    <strong class="small">{{ $reply->user->display_name ?? $reply->user->name ?? $reply->author_name }}</strong>
                                    <span class="small text-muted">{{ $reply->created_at->format('Y/m/d H:i') }}</span>
                                </div>
                                <p class="mb-0 small">{{ $reply->content }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @empty
            <p class="text-muted">هنوز دیدگاهی ثبت نشده — اولین نفر باشید.</p>
        @endforelse

        @if($post->is_commentable && \App\Support\CommentSettings::allowed())
            @auth
                <form action="{{ route('comments.store') }}" method="POST" class="mt-4">
                    @csrf
                    @include('partials._spam_fields')
                    <input type="hidden" name="post_id" value="{{ $post->id }}">
                    <div class="mb-3">
                        <label class="form-label small">دیدگاه شما</label>
                        <textarea name="content" class="form-control @error('content') is-invalid @enderror" rows="4" required minlength="5"></textarea>
                        @error('content')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <button type="submit" class="btn btn-primary">ارسال دیدگاه</button>
                </form>
            @else
                <div class="alert alert-light border small">
                    برای ارسال دیدگاه، ابتدا <a href="{{ route('login') }}">وارد حساب کاربری</a> شوید.
                </div>
            @endauth
        @endif
    {!! \App\Support\PostComments::close() !!}</div>
    {{-- «سرعت و عملکرد ‹ بخش نظرات پست‌ها»: ساخت محتوای template نزدیک دید --}}
    @if(\App\Support\PostComments::deferred())
        @include('frontend.partials._post_comments_assets')
    @endif
    </div>
    @include('frontend.partials._sidebar_col', ['bsSbClass' => $bsSbc['left'], 'bsSbSide' => 'left'])
    </div>
</div>

{{-- دکمه‌ی مداد ویرایش (فقط ادمین) — منطق مشترک در partial --}}
@include('frontend.partials._admin_edit_pencils', [
    'bsEditSettingsPage' => 'blog-single-settings',
    'bsEditMap' => [
        ['#bsBlogSingle', 'نوار کناری / کانتینر', 'pbcBlogSingleSidebarBtn', 'blog-single-container'],
        ['.bs-bsg-title', 'عنوان', null, 'blog-single-title'],
        ['.bs-bsg-title-meta', 'متای عنوان', 'pbcBlogSingleTitleMetaEnabled', 'blog-single-title-meta'],
        ['.bs-bsg-meta', 'متا', 'pbcBlogSingleMetaBlockEnabled', 'blog-single-meta'],
        ['.bs-bsg-meta-icon', 'آیکون متا', null, 'blog-single-meta-icon'],
        ['.bs-bsg-image', 'تصویر', null, 'blog-single-image'],
        ['.bs-bsg-nav', 'قبلی / بعدی', null, 'blog-single-nav-container'],
        ['.bs-bsg-nav-icon', 'آیکون‌های قبلی/بعدی', null, 'blog-single-nav-icons'],
        ['.bs-bsg-nav-title', 'عنوان‌های قبلی/بعدی', null, 'blog-single-nav-titles'],
        ['.bs-bsg-nav-subtitle', 'عنوان فرعی', null, 'blog-single-nav-subtitle'],
        ['#bsSgRelated', 'ستون‌های مرتبط', 'pbcBlogSingleRelatedColumnsBtn', 'blog-single-related-container'],
        ['#bsSgRelatedTitle', 'عنوان مرتبط', 'pbcBlogSingleRelatedTitle', 'blog-single-related-title'],
        ['.bs-bsg-rel-post', 'نوشته‌های مرتبط', null, 'blog-single-related-posts'],
        ['.bs-bsg-rel-image', 'تصاویر مرتبط', 'pbcBlogSingleRelatedImageSize', 'blog-single-related-images'],
        ['.bs-bsg-rel-title', 'عنوان‌های مرتبط', null, 'blog-single-related-titles'],
        ['.bs-bsg-rel-meta', 'متای مرتبط', null, 'blog-single-related-meta'],
        ['.bs-bsg-rel-meta-link', 'لینک‌های متا', null, 'blog-single-related-meta-links'],
        ['.bs-bsg-comments', 'دیدگاه‌ها', null, 'blog-single-comments'],
        ['#bsShare', 'اشتراک‌گذاری (کانتینر)', 'pbcShareColorMode', 'share-container', 'general-share-icons'],
        ['.bs-share-title', 'عنوان اشتراک‌گذاری', 'pbcShareTitle', 'share-title', 'general-share-icons'],
        ['.bs-share-icon', 'آیکون‌های اشتراک‌گذاری', null, 'share-icons']
    ],
])
@endsection
