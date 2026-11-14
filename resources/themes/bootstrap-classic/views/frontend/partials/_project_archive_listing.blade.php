{{-- «پروژه‌ها ‹ تنظیمات بایگانی» — بدنه‌ی مشترک فهرست پروژه‌ها (عنوان/راهنمای مسیر + نوار کناری + گرید +
     صفحه‌بندی + توضیحات + استایل + مداد ویرایش ادمین). مصرف‌کننده‌ها: frontend/projects/index.blade.php
     (/projects)، frontend/project-category/show.blade.php، frontend/project-tag/show.blade.php.
     یکسان‌سازی ۲۰۲۶-۱۰-۲۰ (تصمیم کاربر، عیناً الگوی frontend/partials/_blog_archive_listing.blade.php):
     صفحات taxonomy جدید از همین یک بدنه استفاده می‌کنن، منبع واحد App\Support\ProjectArchiveSettings.

     ورودی‌ها:
       $projects                     پیجینیتور پروژه‌ها (اجباری)
       $bsPjArchiveTbTitle           عنوان نوار/breadcrumb/h1 (پیش‌فرض ProjectArchiveSettings::archiveTitle())
       $bsPjArchiveTbCrumbs          آرایه‌ی [برچسب، آدرس|null] — برای _title_bar و breadcrumb ساده
       $bsPjArchiveUseTitleType      true فقط برای /projects — ویژگی «نوع عنوان» مخصوص خودش را هم اجرا می‌کند
       $bsPjArchiveH1Html            HTML دلخواه داخل h1 به‌جای متن ساده (برچسب‌ها: نشان رنگی)
       $bsPjArchiveDesc              متن توضیحات (توضیح دسته‌بندی/برچسب، یا توضیح بایگانی کلی؛ '' = هیچ) --}}
@php
    $bsPjArchiveTbTitle ??= \App\Support\ProjectArchiveSettings::archiveTitle();
    $bsPjArchiveTbCrumbs ??= [['خانه', url('/')], [$bsPjArchiveTbTitle, null]];
    $bsPjArchiveUseTitleType ??= false;
    $bsPjArchiveH1Html ??= null;
    $bsPjArchiveDesc ??= '';

    $bsPjTitleOff = false;
    $bsPjTitleCustom = '';
    if ($bsPjArchiveUseTitleType) {
        // فقط /projects: ویژگی «نوع عنوان» (تصویر/کد کوتاه/برگه‌ی دلخواه) — app/Support/ProjectArchiveSettings.php
        $bsPjTitleType = \App\Support\ProjectArchiveSettings::titleType();
        $bsPjTitleOff = $bsPjTitleType === 'disabled';
        $bsPjTitleCustom = \App\Support\ProjectArchiveSettings::titleContentFor($bsPjTitleType, \App\Support\ProjectArchiveSettings::titleImage(), \App\Support\ProjectArchiveSettings::titleShortcode(), \App\Support\ProjectArchiveSettings::titlePage());
        if (request()->filled('bs_preview_title_page')) {
            $bsPjTitleCustom = \App\Support\ProjectArchiveSettings::titleContentFor('custom-page-content', null, null, request('bs_preview_title_page'));
        }
        if ($bsPjTitleCustom !== '') { $bsPjTitleOff = true; }
        $bsPjTbOverride = \App\Support\ProjectArchiveSettings::titleBarOverride($bsPjTitleType, $bsPjTitleCustom);
        if ($bsPjTbOverride !== null) { request()->attributes->set(\App\Support\TitleBreadcrumb::TYPE_OVERRIDE_ATTR, $bsPjTbOverride); }
    }
    $bsPjSb = \App\Support\ProjectArchiveSettings::sidebar();
    $bsPjContainer = $bsPjSb === 'full-width' ? 'container-fluid px-4 py-4' : 'container py-4';
    $bsPjContainerStyle = $bsPjSb === 'centered' ? 'max-width:960px;' : '';
    $bsPjExcerptBy = \App\Support\ProjectArchiveSettings::excerptBy();
    $bsPjExcerptLen = \App\Support\ProjectArchiveSettings::excerptLength();
    $bsPjReadmore = \App\Support\ProjectArchiveSettings::readmoreText();
    $bsPjReadmoreIcon = \App\Support\ProjectArchiveSettings::readmoreIcon();
    $bsPjHoverIcon = \App\Support\ProjectArchiveSettings::hoverIcon();
    $bsPjPlaceholder = \App\Support\ProjectArchiveSettings::placeholderEnabled();
    $bsPjExcerpt = fn ($p) => \App\Support\ProjectArchiveSettings::excerptFor($p, $bsPjExcerptBy, $bsPjExcerptLen);
    $bsPjLayout = \App\Support\ProjectArchiveSettings::layout(\App\Support\ProjectArchiveSettings::pattern(), \App\Support\ProjectArchiveSettings::dualImageHeight());
    $bsPjDesc = $bsPjArchiveDesc !== '' ? $bsPjArchiveDesc : \App\Support\ProjectArchiveSettings::archiveDescription();
    // ۲۰۲۶-۱۱-۱۰ (سئو، کنیبالیزیشن): توضیح فقط روی صفحه‌ی ۱ بایگانی (مثل _blog_archive_listing)
    if (\App\Support\ArchiveSeo::currentPage() >= 2) { $bsPjDesc = ''; }
    $bsPjDescAfter = \App\Support\ProjectArchiveSettings::descriptionAfter();
    $bsPjIsAdmin = auth()->check() && auth()->user()->hasAnyRole(['admin', 'super-admin']);
@endphp
@include('frontend.partials._title_bar', ['bsTbTitle' => $bsPjArchiveTbTitle, 'bsTbCrumbs' => $bsPjArchiveTbCrumbs])
<div class="{{ $bsPjContainer }} bs-proj-container" id="bsProjContainer" style="{{ $bsPjContainerStyle }}">
    @if($bsPjArchiveUseTitleType)
        <div id="bsProjTitleBlock" class="mb-3" @if($bsPjTitleCustom === '') style="display:none" @endif>{!! $bsPjTitleCustom !!}</div>
    @endif
    <nav aria-label="breadcrumb" class="mb-3 bs-tb-inline" id="bsProjBreadcrumb" @if($bsPjTitleOff) style="display:none" @endif>
        <ol class="breadcrumb small">
            @foreach($bsPjArchiveTbCrumbs as $bsPjArchiveI => $bsPjArchiveC)
                <li class="breadcrumb-item{{ $bsPjArchiveI === count($bsPjArchiveTbCrumbs) - 1 ? ' active' : '' }}" @if($bsPjArchiveI === count($bsPjArchiveTbCrumbs) - 1) style="overflow-wrap:break-word;word-break:break-word;" id="bsProjBreadcrumbActive" @endif>
                    @if(! empty($bsPjArchiveC[1]))<a href="{{ $bsPjArchiveC[1] }}" class="text-decoration-none">{{ $bsPjArchiveC[0] }}</a>@else{{ $bsPjArchiveC[0] }}@endif
                </li>
            @endforeach
        </ol>
    </nav>
@php $bsInlineH1Tag = \App\Support\TitleBreadcrumb::inlineTitleTag(); @endphp{{-- سئو: یک h1 در صفحه — TitleBreadcrumb::barHoldsH1() --}}
    <{{ $bsInlineH1Tag }} class="h4 mb-2 bs-tb-inline" id="bsProjTitle" style="overflow-wrap:break-word;word-break:break-word;{{ $bsPjTitleOff ? 'display:none' : '' }}">{!! $bsPjArchiveH1Html ?? e($bsPjArchiveTbTitle) !!}</{{ $bsInlineH1Tag }}>
    <span id="bsProjDescTop" hidden></span>
    {{-- «توضیحات بعدی»: بالای گرید یا («توضیحات بعدی» فعال) بعد از گرید+صفحه‌بندی — عیناً وبلاگ --}}
    @if(! $bsPjDescAfter)
        <p class="text-muted mb-4 bs-proj-desc" id="bsProjDesc" style="overflow-wrap:break-word;word-break:break-word;{{ $bsPjDesc === '' ? 'display:none' : '' }}">{{ $bsPjDesc }}</p>
    @endif
    @php $bsSbc = bs_sidebar_classes($bsPjSb); @endphp
    <div class="row g-4 bs-sbl-row" id="bsBlogRow">
    @include('frontend.partials._sidebar_col', ['bsSbClass' => $bsSbc['right'], 'bsSbSide' => 'right'])
    <div class="{{ $bsSbc['main'] }} bs-sbl-main">
    @if($projects->isEmpty())
        <div class="alert alert-light border text-center py-5">پروژه‌ای یافت نشد.</div>
    @else
        <div class="{{ $bsPjLayout['grid'] }}" id="bsProjGrid" style="{{ $bsPjLayout['style'] }}">
            @foreach($projects as $p)
                @php [$bsPjItemCls, $bsPjCardCls] = \App\Support\ProjectArchiveSettings::itemClasses($bsPjLayout, $loop->index); @endphp
                <div class="{{ $bsPjItemCls }}">
                    <div class="card h-100 border-0 shadow-sm bs-proj-post {{ $bsPjCardCls }}">
                        @if($p->featured_image)
                            <a href="{{ route('projects.show', $p->slug) }}" class="position-relative d-block overflow-hidden bs-proj-img">
                                <img src="{{ asset('storage/' . $p->featured_image) }}" class="card-img-top bs-proj-image" alt="{{ $p->title }}">
                                <span class="bs-proj-hover"><i class="{{ $bsPjHoverIcon }} bs-proj-icon" data-bs-proj-hover-icon></i></span>
                            </a>
                        @elseif($bsPjPlaceholder)
                            <a href="{{ route('projects.show', $p->slug) }}" class="d-flex align-items-center justify-content-center bg-light text-muted bs-proj-placeholder"><i class="fa-regular fa-image fa-2x"></i></a>
                        @endif
                        <div class="card-body d-flex flex-column bs-proj-package">
                            <a href="{{ route('projects.show', $p->slug) }}" class="text-decoration-none text-dark"><h2 class="h6 bs-proj-title">{{ $p->title }}</h2></a>
                            @if($bsPjExcerptLen > 0 && ($ex = $bsPjExcerpt($p)) !== '')
                                <p class="small bs-mutedtxt flex-grow-1 bs-proj-excerpt" data-bs-proj-excerpt @if($bsPjIsAdmin) data-full="{{ trim(preg_replace('/\s+/u', ' ', (string) ($p->excerpt ?: strip_tags((string) $p->content)))) }}" @endif>{{ $ex }}</p>
                            @endif
                            <a href="{{ route('projects.show', $p->slug) }}" class="small text-decoration-none mt-1 align-self-start bs-proj-readmore" style="overflow-wrap:break-word;word-break:break-word;"><span data-bs-proj-readmore>{{ $bsPjReadmore }}</span> <i class="{{ $bsPjReadmoreIcon }} ms-1 bs-proj-readmore-icon" data-bs-proj-readmore-icon></i></a>
                            <div class="small bs-mutedtxt mt-2 bs-proj-meta">
                                <span class="bs-proj-meta-avatar"><i class="fa-regular fa-user me-1"></i></span><span class="bs-proj-meta-author">{{ $p->user->display_name ?? $p->user->name ?? '' }}</span>
                                <span class="mx-1">·</span><span class="bs-proj-meta-date"><i class="fa-regular fa-calendar me-1"></i>{{ $p->published_at?->format('Y/m/d') }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
        <div class="mt-4">{{ $projects->links('pagination::bootstrap-5') }}</div>
    @endif
    </div>
    @include('frontend.partials._sidebar_col', ['bsSbClass' => $bsSbc['left'], 'bsSbSide' => 'left'])
    </div>
    @if($bsPjDescAfter)
        <p class="text-muted mt-4 mb-0 bs-proj-desc" id="bsProjDesc" style="overflow-wrap:break-word;word-break:break-word;{{ $bsPjDesc === '' ? 'display:none' : '' }}">{{ $bsPjDesc }}</p>
    @endif
    <span id="bsProjDescBottom" hidden></span>
</div>
<style>
    /* «الگو» (ProjectArchiveSettings::layout — عیناً منطق/CSS وبلاگ، فقط پیشوند bs-proj-) */
    .bs-proj-image { aspect-ratio: var(--bs-blog-ratio, 16/9); object-fit: cover; }
    .bs-proj-placeholder { aspect-ratio: var(--bs-blog-ph-ratio, 16/9); }
    .bs-proj-card-h, .bs-proj-card-compact, .bs-proj-card-overlay { overflow: hidden; }
    .bs-proj-card-h .card-img-top, .bs-proj-card-compact .card-img-top, .bs-proj-card-overlay .card-img-top { border-radius: 0; }
    @media (min-width: 768px) {
        .bs-proj-card-h { flex-direction: row; }
        .bs-proj-card-h > .bs-proj-img, .bs-proj-card-h > .bs-proj-placeholder { flex: 0 0 50%; max-width: 50%; align-self: flex-start; }
        .bs-blog-grid-zigzag > .bs-proj-item:nth-child(even) > .bs-proj-card-h { flex-direction: row-reverse; }
        .bs-blog-dual .bs-proj-card-h > .bs-proj-img, .bs-blog-dual .bs-proj-card-h > .bs-proj-placeholder { align-self: stretch; aspect-ratio: auto; min-height: 220px; }
        .bs-blog-dual .bs-proj-card-h .bs-proj-image { height: 100%; aspect-ratio: auto; }
    }
    .bs-proj-card-compact { flex-direction: row; }
    .bs-proj-card-compact > .bs-proj-img, .bs-proj-card-compact > .bs-proj-placeholder { flex: 0 0 120px; max-width: 120px; align-self: flex-start; }
    .bs-proj-card-overlay:has(> .bs-proj-img, > .bs-proj-placeholder) { position: relative; }
    .bs-proj-card-overlay:has(> .bs-proj-img, > .bs-proj-placeholder) > .bs-proj-package { position: absolute; inset: auto 0 0 0; background: linear-gradient(to bottom, rgba(0,0,0,0), rgba(0,0,0,.78)); pointer-events: none; }
    .bs-proj-card-overlay:has(> .bs-proj-img, > .bs-proj-placeholder) > .bs-proj-package a { pointer-events: auto; }
    :where(.bs-proj-card-overlay:has(> .bs-proj-img, > .bs-proj-placeholder) > .bs-proj-package) { color: #fff; }
    .bs-proj-card-overlay:has(> .bs-proj-img, > .bs-proj-placeholder) > .bs-proj-package .text-dark { color: #fff !important; }
    .bs-proj-card-overlay:has(> .bs-proj-img, > .bs-proj-placeholder) > .bs-proj-package .bs-mutedtxt { color: rgba(255,255,255,.8); }
    .bs-blog-grid-narrow { max-width: calc(720px + var(--bs-gutter-x)); margin-inline: auto; }
    .bs-blog-grid-slider { flex-wrap: nowrap; overflow-x: auto; scroll-snap-type: x mandatory; scrollbar-width: thin; padding-bottom: .5rem; }
    .bs-blog-grid-slider > .bs-proj-item { scroll-snap-align: start; }
    .bs-blog-grid-masonry { display: block; margin: 0; column-gap: 1.5rem; }
    .bs-blog-grid-masonry > .bs-proj-item { display: inline-block; width: 100%; padding: 0; margin: 0 0 1.5rem; break-inside: avoid; }
    .bs-blog-grid-masonry .bs-proj-post { height: auto !important; }
    @media (min-width: 768px) { .bs-blog-grid-masonry { column-count: 2; } }
    @media (min-width: 992px) { .bs-blog-grid-masonry-3 { column-count: 3; } .bs-blog-grid-masonry-4 { column-count: 4; } }
    .bs-proj-hover { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; background: rgba(0,0,0,.35); font-size: 1.5rem; opacity: 0; transition: opacity .25s ease; }
    :where(.bs-proj-icon) { color: #fff; }
    .bs-proj-img:hover .bs-proj-hover { opacity: 1; }
</style>

{{-- دکمه‌ی مداد ویرایش (فقط ادمین) --}}
@include('frontend.partials._admin_edit_pencils', [
    'bsEditSettingsPage' => 'project-archive-settings',
    'bsEditMap' => [
        ['#bsProjBreadcrumb', 'نوع عنوان', 'pbcProjectTitleTypeBtn', null],
        ['#bsProjTitleBlock', 'نوع عنوان (محتوای سفارشی)', 'pbcProjectTitleTypeBtn', null],
        ['#bsProjTitle', 'عنوان بایگانی', 'pbcProjectArchiveTitle', null],
        ['.bs-proj-desc', 'توضیحات بایگانی', 'pbcProjectArchiveDescription', null],
        ['#bsProjContainer', 'نوار کناری / کانتینر', 'pbcProjectSidebarBtn', 'project-archive-container'],
        ['#bsProjGrid', 'الگو', 'pbcProjectPatternBtn', null],
        ['.bs-proj-post', 'کارت پروژه', 'pbcProjectPostsPerPageNum', 'project-archive-posts'],
        ['.bs-proj-image', 'تصویر', null, 'project-archive-image'],
        ['.bs-proj-placeholder', 'جایگزین تصویر', 'pbcProjectPlaceholderEnabled', null],
        ['.bs-proj-icon', 'آیکون هاور', 'pbcProjectHoverIconPick', 'project-archive-icon'],
        ['.bs-proj-title', 'عنوان', null, 'project-archive-title'],
        ['.bs-proj-excerpt', 'چکیده', 'pbcProjectExcerptLengthNum', 'project-archive-excerpt'],
        ['.bs-proj-readmore', 'ادامه مطلب', 'pbcProjectReadmoreText', 'project-archive-readmore'],
        ['.bs-proj-readmore-icon', 'آیکون ادامه مطلب', 'pbcProjectReadmoreIconPick', 'project-archive-readmore-icon'],
        ['.bs-proj-meta', 'متا', null, 'project-archive-meta'],
        ['.bs-proj-meta-avatar', 'آواتار', null, 'project-archive-meta-avatar'],
        ['.bs-proj-meta-author', 'نویسنده', null, 'project-archive-meta-author'],
        ['.bs-proj-meta-date', 'تاریخ', null, 'project-archive-meta-date']
    ],
])
