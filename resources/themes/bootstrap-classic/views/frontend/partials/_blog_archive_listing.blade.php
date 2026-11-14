{{-- «وبلاگ ‹ تنظیمات بایگانی» — بدنه‌ی مشترک فهرست پست‌ها (عنوان/راهنمای مسیر + نوار کناری + گرید + صفحه‌بندی +
     توضیحات + استایل + مداد ویرایش ادمین). مصرف‌کننده‌ها: frontend/posts/index.blade.php (/blog)،
     frontend/category/show.blade.php (/{دسته‌بندی}/{slug})، frontend/tag/show.blade.php (/tag/{slug}).
     یکسان‌سازی ۲۰۲۶-۱۰-۲۰ (تصمیم کاربر): قبلاً category/tag دو فایل کاملاً جدا و دستی‌نویس بودن، هیچ‌کدام از
     تنظیمات «وبلاگ ‹ تنظیمات بایگانی» (الگو/نوارکناری/چکیده/توضیحات‌بعدی) را نمی‌خواندن — حالا هر سه صفحه
     از همین یک بدنه استفاده می‌کنن، منبع واحد App\Support\BlogArchiveSettings.

     ورودی‌ها:
       $posts                      پیجینیتور پست‌ها (اجباری)
       $bsBlogArchiveTbTitle       عنوان نوار/breadcrumb/h1 (پیش‌فرض «وبلاگ»)
       $bsBlogArchiveTbCrumbs      آرایه‌ی [برچسب، آدرس|null] — برای _title_bar و breadcrumb ساده
       $bsBlogArchiveUseTitleType  true فقط برای /blog — ویژگی «نوع عنوان» مخصوص خودش (تصویر/کدکوتاه/برگه) را هم
                                   اجرا می‌کند؛ false (پیش‌فرض، دسته‌بندی/برچسب) ⇒ breadcrumb+h1 ساده‌ی همیشه‌نمایان
       $bsBlogArchiveH1Html        HTML دلخواه داخل h1 به‌جای متن ساده‌ی $bsBlogArchiveTbTitle (برچسب‌ها: نشان رنگی)
       $bsBlogArchiveDesc          متن توضیحات (توضیح دسته‌بندی/برچسب، یا فیلتر دسته‌ی /blog؛ '' = هیچ) --}}
@php
    $bsBlogArchiveTbTitle ??= 'وبلاگ';
    $bsBlogArchiveTbCrumbs ??= [['خانه', url('/')], ['وبلاگ', null]];
    $bsBlogArchiveUseTitleType ??= false;
    $bsBlogArchiveH1Html ??= null;
    $bsBlogArchiveDesc ??= '';

    $bsBlogTitleOff = false;
    $bsBlogTitleCustom = '';
    if ($bsBlogArchiveUseTitleType) {
        // فقط /blog: ویژگی «نوع عنوان» (تصویر/کد کوتاه/برگه‌ی دلخواه) — app/Support/BlogArchiveSettings.php
        $bsBlogTitleType = \App\Support\BlogArchiveSettings::titleType();
        $bsBlogTitleOff = $bsBlogTitleType === 'disabled';
        $bsBlogTitleCustom = \App\Support\BlogArchiveSettings::titleContentFor($bsBlogTitleType, \App\Support\BlogArchiveSettings::titleImage(), \App\Support\BlogArchiveSettings::titleShortcode(), \App\Support\BlogArchiveSettings::titlePage());
        if (request()->filled('bs_preview_title_page')) {
            $bsBlogTitleCustom = \App\Support\BlogArchiveSettings::titleContentFor('custom-page-content', null, null, request('bs_preview_title_page'));
        }
        if ($bsBlogTitleCustom !== '') { $bsBlogTitleOff = true; }
        $bsBlogTbOverride = \App\Support\BlogArchiveSettings::titleBarOverride($bsBlogTitleType, $bsBlogTitleCustom);
        if ($bsBlogTbOverride !== null) { request()->attributes->set(\App\Support\TitleBreadcrumb::TYPE_OVERRIDE_ATTR, $bsBlogTbOverride); }
    }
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
    $bsBlogLayout = \App\Support\BlogArchiveSettings::layout(\App\Support\BlogArchiveSettings::pattern(), \App\Support\BlogArchiveSettings::imageSize(), \App\Support\BlogArchiveSettings::dualImageHeight());
    // ۲۰۲۶-۱۱-۱۰ (سئو، کنیبالیزیشن): توضیح دسته/برچسب فقط روی صفحه‌ی ۱ — قبلاً همان متن (گاهی یک مقاله‌ی کامل) روی
    // صفحه‌ی ۲، ۳، … هم تکرار می‌شد ⇒ چند آدرس با محتوای اصلی یکسان (App\Support\ArchiveSeo::currentPage())
    $bsBlogCatDesc = \App\Support\ArchiveSeo::currentPage() >= 2 ? '' : $bsBlogArchiveDesc;
    // 🐛 ۲۰۲۶-۱۱-۱۰: توضیح دسته/برچسبی که HTML است (مثلاً درون‌ریزی از Botble/وردپرس) قبلاً escape و به‌صورت کد خام
    // چاپ می‌شد. حالا HTML ⇒ همان مدل اعتماد محتوای نوشته/برگه ({!! !!}، ورودی فقط مدیر) داخل <div> (نه <p> — بلوک‌های
    // <p>/<nav> داخل <p> نامعتبرند)؛ متن ساده دقیقاً مثل قبل escape داخل <p>.
    $bsBlogCatDescIsHtml = $bsBlogCatDesc !== strip_tags($bsBlogCatDesc);
    $bsBlogDescAfter = \App\Support\BlogArchiveSettings::descriptionAfter();
    $bsBlogIsAdmin = auth()->check() && auth()->user()->hasAnyRole(['admin', 'super-admin']);
@endphp
@include('frontend.partials._title_bar', ['bsTbTitle' => $bsBlogArchiveTbTitle, 'bsTbCrumbs' => $bsBlogArchiveTbCrumbs])
<div class="{{ $bsBlogContainer }} bs-blog-container" id="bsBlogContainer" style="{{ $bsBlogContainerStyle }}">
    @if($bsBlogArchiveUseTitleType)
        <div id="bsBlogTitleBlock" class="mb-3" @if($bsBlogTitleCustom === '') style="display:none" @endif>{!! $bsBlogTitleCustom !!}</div>
    @endif
    <nav aria-label="breadcrumb" class="mb-3 bs-tb-inline" id="bsBlogBreadcrumb" @if($bsBlogTitleOff) style="display:none" @endif>
        <ol class="breadcrumb small">
            @foreach($bsBlogArchiveTbCrumbs as $bsBlogArchiveI => $bsBlogArchiveC)
                <li class="breadcrumb-item{{ $bsBlogArchiveI === count($bsBlogArchiveTbCrumbs) - 1 ? ' active' : '' }}">
                    @if(! empty($bsBlogArchiveC[1]))<a href="{{ $bsBlogArchiveC[1] }}" class="text-decoration-none">{{ $bsBlogArchiveC[0] }}</a>@else{{ $bsBlogArchiveC[0] }}@endif
                </li>
            @endforeach
        </ol>
    </nav>
@php $bsInlineH1Tag = \App\Support\TitleBreadcrumb::inlineTitleTag(); @endphp{{-- سئو: یک h1 در صفحه — TitleBreadcrumb::barHoldsH1() --}}
    <{{ $bsInlineH1Tag }} class="h4 mb-4 bs-tb-inline" id="bsBlogTitle" @if($bsBlogTitleOff) style="display:none" @endif>{!! $bsBlogArchiveH1Html ?? e($bsBlogArchiveTbTitle) !!}</{{ $bsInlineH1Tag }}>
    @php $bsSbc = bs_sidebar_classes((string) $bsBlogSb); @endphp
    <div class="row g-4 bs-sbl-row" id="bsBlogRow">
    @include('frontend.partials._sidebar_col', ['bsSbClass' => $bsSbc['right'], 'bsSbSide' => 'right'])
    <div class="{{ $bsSbc['main'] }} bs-sbl-main">

    {{-- توضیحات (دسته/برچسب): بالای نوشته‌ها یا («توضیحات بعدی») بعد از صفحه‌بندی --}}
    <span id="bsBlogDescTop" hidden></span>
    @if($bsBlogCatDesc !== '' && ! $bsBlogDescAfter)@if($bsBlogCatDescIsHtml)<div class="bs-mutedtxt mb-4 bs-blog-cat-desc" id="bsBlogCatDesc">{!! $bsBlogCatDesc !!}</div>@else<p class="bs-mutedtxt mb-4 bs-blog-cat-desc" id="bsBlogCatDesc">{{ $bsBlogCatDesc }}</p>@endif @endif
    @if($posts->isEmpty())
        <div class="alert alert-light border text-center py-5">مطلبی یافت نشد.</div>
    @else
        <div class="{{ $bsBlogLayout['grid'] }}" id="bsBlogGrid" style="{{ $bsBlogLayout['style'] }}">
            @foreach($posts as $post)
                @php [$bsBlogItemCls, $bsBlogCardCls] = \App\Support\BlogArchiveSettings::itemClasses($bsBlogLayout, $loop->index); @endphp
                <div class="{{ $bsBlogItemCls }}">
                    <div class="card h-100 border-0 shadow-sm bs-blog-post {{ $bsBlogCardCls }}">
                        @if($post->featured_image)
                            <a href="{{ route('blog.show', $post->slug) }}" class="position-relative d-block overflow-hidden bs-blog-img">
                                <img src="{{ asset('storage/' . $post->featured_image) }}"{!! \App\Support\ResponsiveImage::attrs($post->featured_image, $loop->index < 2, \App\Support\ResponsiveImage::SIZES_CARD) !!} class="card-img-top bs-blog-image" alt="{{ $post->title }}">
                                <span class="bs-blog-hover-icon"><i class="{{ $bsBlogHoverIcon }}" data-bs-blog-hover-icon></i></span>
                            </a>
                        @elseif($bsBlogPlaceholder)
                            <a href="{{ route('blog.show', $post->slug) }}" class="d-flex align-items-center justify-content-center bg-light text-muted bs-blog-placeholder">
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
                                <p class="small bs-mutedtxt flex-grow-1 bs-blog-excerpt" data-bs-blog-excerpt @if($bsBlogIsAdmin) data-full="{{ trim(preg_replace('/\s+/u', ' ', (string) ($post->excerpt ?: strip_tags((string) $post->content)))) }}" @endif>{{ $ex }}</p>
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
    @if($bsBlogCatDesc !== '' && $bsBlogDescAfter)@if($bsBlogCatDescIsHtml)<div class="bs-mutedtxt mt-4 mb-0 bs-blog-cat-desc" id="bsBlogCatDesc">{!! $bsBlogCatDesc !!}</div>@else<p class="bs-mutedtxt mt-4 mb-0 bs-blog-cat-desc" id="bsBlogCatDesc">{{ $bsBlogCatDesc }}</p>@endif @endif
    <span id="bsBlogDescBottom" hidden></span>
    </div>
    @include('frontend.partials._sidebar_col', ['bsSbClass' => $bsSbc['left'], 'bsSbSide' => 'left'])
    </div>
</div>
<style>
    /* «اندازه تصویر» (متغیر نسبت روی #bsBlogGrid — BlogArchiveSettings::layout) */
    .bs-blog-image { aspect-ratio: var(--bs-blog-ratio, 16/9); object-fit: cover; }
    .bs-blog-placeholder { aspect-ratio: var(--bs-blog-ph-ratio, 16/9); }
    /* «الگو» — کارت تصویر کنار متن (h) / بندانگشتی (compact) / متن روی تصویر (overlay) */
    .bs-blog-card-h, .bs-blog-card-compact, .bs-blog-card-overlay { overflow: hidden; }
    .bs-blog-card-h .card-img-top, .bs-blog-card-compact .card-img-top, .bs-blog-card-overlay .card-img-top { border-radius: 0; }
    @media (min-width: 768px) {
        .bs-blog-card-h { flex-direction: row; }
        .bs-blog-card-h > .bs-blog-img, .bs-blog-card-h > .bs-blog-placeholder { flex: 0 0 50%; max-width: 50%; align-self: flex-start; }
        .bs-blog-grid-zigzag > .bs-blog-item:nth-child(even) > .bs-blog-card-h { flex-direction: row-reverse; }
        /* «ارتفاع تصاویر دوتایی»: تصویرِ کنار متن هم‌ارتفاع متن */
        .bs-blog-dual .bs-blog-card-h > .bs-blog-img, .bs-blog-dual .bs-blog-card-h > .bs-blog-placeholder { align-self: stretch; aspect-ratio: auto; min-height: 220px; }
        .bs-blog-dual .bs-blog-card-h .bs-blog-image { height: 100%; aspect-ratio: auto; }
    }
    .bs-blog-card-compact { flex-direction: row; }
    .bs-blog-card-compact > .bs-blog-img, .bs-blog-card-compact > .bs-blog-placeholder { flex: 0 0 120px; max-width: 120px; align-self: flex-start; }
    .bs-blog-card-overlay:has(> .bs-blog-img, > .bs-blog-placeholder) { position: relative; }
    .bs-blog-card-overlay:has(> .bs-blog-img, > .bs-blog-placeholder) > .bs-blog-package { position: absolute; inset: auto 0 0 0; background: linear-gradient(to bottom, rgba(0,0,0,0), rgba(0,0,0,.78)); pointer-events: none; }
    .bs-blog-card-overlay:has(> .bs-blog-img, > .bs-blog-placeholder) > .bs-blog-package a { pointer-events: auto; }
    :where(.bs-blog-card-overlay:has(> .bs-blog-img, > .bs-blog-placeholder) > .bs-blog-package) { color: #fff; }
    .bs-blog-card-overlay:has(> .bs-blog-img, > .bs-blog-placeholder) > .bs-blog-package .text-dark { color: #fff !important; }
    .bs-blog-card-overlay:has(> .bs-blog-img, > .bs-blog-placeholder) > .bs-blog-package .bs-mutedtxt { color: rgba(255,255,255,.8); }
    /* «الگو» — شبکه‌ها */
    .bs-blog-grid-narrow { max-width: calc(720px + var(--bs-gutter-x)); margin-inline: auto; }
    .bs-blog-grid-slider { flex-wrap: nowrap; overflow-x: auto; scroll-snap-type: x mandatory; scrollbar-width: thin; padding-bottom: .5rem; }
    .bs-blog-grid-slider > .bs-blog-item { scroll-snap-align: start; }
    .bs-blog-grid-masonry { display: block; margin: 0; column-gap: 1.5rem; }
    .bs-blog-grid-masonry > .bs-blog-item { display: inline-block; width: 100%; padding: 0; margin: 0 0 1.5rem; break-inside: avoid; }
    .bs-blog-grid-masonry .bs-blog-post { height: auto !important; }
    @media (min-width: 768px) { .bs-blog-grid-masonry { column-count: 2; } }
    @media (min-width: 992px) { .bs-blog-grid-masonry-3 { column-count: 3; } .bs-blog-grid-masonry-4 { column-count: 4; } }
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
