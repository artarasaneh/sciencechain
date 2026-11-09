@extends('frontend.layouts.app')

@php
    // تنظیمات «پروژه‌ها ‹ تنظیمات برای هر نوشته» — app/Support/ProjectSingleSettings.php
    // (نقشه‌ی کامل فایل‌های این بخش: بالای project-single-settings.blade.php)
    $bsPsFeat = \App\Support\ProjectSingleSettings::features();
    $bsPsOn = fn (string $f) => \App\Support\ProjectSingleSettings::isFeatureOn($f, $bsPsFeat);
    $bsPsSb = \App\Support\ProjectSingleSettings::sidebar();
    $bsPsRelCols = \App\Support\ProjectSingleSettings::relatedColumns();
    $bsPsRelCls = \App\Support\ProjectSingleSettings::relatedColumnClass($bsPsRelCols);
    $bsPsRelTitle = \App\Support\ProjectSingleSettings::relatedTitle();
    $bsPjArchive = trim((string) \App\Models\Setting::get('bootstrap_theme_project_archive_title', 'پروژه ها')) ?: 'پروژه ها';
@endphp
@section('title', $project->title . ' | ' . bs_site_title())

@section('page-content')
@include('frontend.partials._title_bar', ['bsTbTitle' => $project->title, 'bsTbCrumbs' => [['خانه', url('/')], [$bsPjArchive, route('projects.index')], [$project->title, null]]])
<div id="bsProjSingle" class="bs-proj-single {{ ($bsPsSb === 'full-width') ? 'container-fluid px-4 py-4' : 'container py-4' }}">
    <nav aria-label="breadcrumb" class="mb-3 bs-tb-inline">
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="{{ url('/') }}" class="text-decoration-none">خانه</a></li>
            <li class="breadcrumb-item"><a href="{{ route('projects.index') }}" class="text-decoration-none">{{ $bsPjArchive }}</a></li>
            <li class="breadcrumb-item active">{{ $project->title }}</li>
        </ol>
    </nav>
    @php $bsSbc = bs_sidebar_classes($bsPsSb); @endphp
    <div class="row g-4 bs-sbl-row" id="bsBlogRow">
    @include('frontend.partials._sidebar_col', ['bsSbClass' => $bsSbc['right'], 'bsSbSide' => 'right'])
    <div class="{{ $bsSbc['main'] }} bs-sbl-main">
    <article>
@php $bsInlineH1Tag = \App\Support\TitleBreadcrumb::inlineTitleTag(); @endphp{{-- سئو: یک h1 در صفحه — TitleBreadcrumb::barHoldsH1() --}}
        <{{ $bsInlineH1Tag }} class="h3 mb-3 bs-proj-s-title bs-tb-inline">{{ $project->title }}</{{ $bsInlineH1Tag }}>
        <div class="d-flex align-items-center gap-3 small bs-mutedtxt mb-4 flex-wrap bs-proj-s-meta">
            <span class="bs-proj-s-date" data-bs-ps="date" @if(! $bsPsOn('date')) style="display:none" @endif><i class="fa-regular fa-calendar me-1 bs-proj-s-meta-icon"></i>{{ $project->published_at?->format('Y/m/d') }}</span>
            <span class="bs-proj-s-author" data-bs-ps="author" @if(! $bsPsOn('author')) style="display:none" @endif><i class="fa-regular fa-user me-1 bs-proj-s-meta-icon"></i>{{ $project->user->display_name ?? $project->user->name ?? '' }}</span>
            {{-- «دسته بندی ها» — یکسان‌سازی ۲۰۲۶-۱۰-۲۰ (تصمیم کاربر: taxonomy کامل پروژه‌ها)، عیناً الگوی posts/show.blade.php --}}
            @if($project->category)
                <a class="bs-proj-s-category badge bg-primary-subtle text-primary text-decoration-none" data-bs-ps="categories" @if(! $bsPsOn('categories')) style="display:none" @endif href="{{ route('project-category.show', $project->category->slug) }}">{{ $project->category->name }}</a>
            @endif
        </div>
        @if($project->featured_image)
            <img data-bs-ps="featured-image" src="{{ asset('storage/' . $project->featured_image) }}" class="img-fluid rounded mb-4 w-100 bs-proj-s-image" alt="{{ $project->title }}" style="aspect-ratio:16/8;object-fit:cover;{{ $bsPsOn('featured-image') ? '' : 'display:none;' }}">
        @endif
        <div class="fs-6 lh-lg">{!! $project->content !!}</div>

        {{-- «برچسب ها» — یکسان‌سازی ۲۰۲۶-۱۰-۲۰ (تصمیم کاربر: taxonomy کامل پروژه‌ها)، عیناً الگوی posts/show.blade.php --}}
        @if($project->tags->isNotEmpty())
            <div class="d-flex flex-wrap gap-2 mt-4 bs-proj-s-tags" data-bs-ps="tags" @if(! $bsPsOn('tags')) style="display:none" @endif>
                @foreach($project->tags as $tag)
                    <a href="{{ route('project-tag.show', $tag->slug) }}" class="badge text-decoration-none" style="background:{{ $tag->color ?? '#6c757d' }};">#{{ $tag->name }}</a>
                @endforeach
            </div>
        @endif

        {{-- «عمومی ‹ آیکون‌های اشتراک‌گذاری» ‹ نوع پست «Portfolio» — 🐛 قبلاً هیچ صفحه‌ای این نوع را رندر نمی‌کرد (audit «عمومی» ۲۰۲۶-۱۰-۱۵) --}}
        @include('frontend.partials._share_icons', ['bsShareType' => 'portfolio', 'bsShareTitle' => $project->title])
    </article>
    @if($prev || $next)
        <div class="d-flex justify-content-between gap-3 mt-4 pt-3 border-top bs-proj-s-nav" data-bs-ps="prev-next" @if(! $bsPsOn('prev-next')) style="display:none !important" @endif>
            <div>@if($prev)<small class="d-block bs-mutedtxt bs-proj-s-nav-subtitle">پروژه قبلی</small><a href="{{ route('projects.show', $prev->slug) }}" class="text-decoration-none small bs-proj-s-nav-title"><i class="fa-solid fa-arrow-right ms-1 bs-proj-s-nav-icon"></i> {{ $prev->title }}</a>@endif</div>
            <div>@if($next)<small class="d-block bs-mutedtxt bs-proj-s-nav-subtitle">پروژه بعدی</small><a href="{{ route('projects.show', $next->slug) }}" class="text-decoration-none small bs-proj-s-nav-title">{{ $next->title }} <i class="fa-solid fa-arrow-left me-1 bs-proj-s-nav-icon"></i></a>@endif</div>
        </div>
    @endif
    @if($related->isNotEmpty())
        <div class="mt-5 bs-proj-s-related" id="bsPsRelated" @if($bsPsRelCols === 'none') style="display:none" @endif>
            <h2 class="h5 border-bottom pb-2 mb-4 bs-proj-s-related-title" id="bsPsRelatedTitle">{{ $bsPsRelTitle }}</h2>
            <div class="row g-4">
                @foreach($related as $r)
                    <div class="{{ $bsPsRelCls }}" data-bs-ps-relcol>
                        <div class="card h-100 border-0 shadow-sm bs-proj-s-rel-post">
                            @if($r->featured_image)<a href="{{ route('projects.show', $r->slug) }}"><img src="{{ asset('storage/' . $r->featured_image) }}" class="card-img-top bs-proj-s-rel-image" alt="" style="aspect-ratio:16/10;object-fit:cover;"></a>@endif
                            <div class="card-body"><a href="{{ route('projects.show', $r->slug) }}" class="text-decoration-none text-dark"><h3 class="h6 mb-0 bs-proj-s-rel-title">{{ $r->title }}</h3></a><div class="small bs-mutedtxt mt-2 bs-proj-s-rel-meta">{{ $r->published_at?->format('Y/m/d') }}</div></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
    </div>
    @include('frontend.partials._sidebar_col', ['bsSbClass' => $bsSbc['left'], 'bsSbSide' => 'left'])
    </div>
</div>

{{-- دکمه‌ی مداد ویرایش (فقط ادمین) --}}
@include('frontend.partials._admin_edit_pencils', [
    'bsEditSettingsPage' => 'project-single-settings',
    'bsEditMap' => [
        ['#bsProjSingle', 'نوار کناری / کانتینر', 'pbcProjectSingleSidebarBtn', 'project-single-container'],
        ['.bs-proj-s-title', 'عنوان', null, 'project-single-title'],
        ['.bs-proj-s-date', 'تاریخ', null, 'project-single-date'],
        ['.bs-proj-s-meta', 'متا', 'pbcProjectSingleMetaBlockEnabled', 'project-single-meta'],
        ['.bs-proj-s-meta-icon', 'آیکون متا', null, 'project-single-meta-icon'],
        ['.bs-proj-s-image', 'تصویر', null, 'project-single-image'],
        ['.bs-proj-s-nav', 'قبلی / بعدی', null, 'project-single-nav-container'],
        ['.bs-proj-s-nav-icon', 'آیکون‌های قبلی/بعدی', null, 'project-single-nav-icons'],
        ['.bs-proj-s-nav-title', 'عنوان‌های قبلی/بعدی', null, 'project-single-nav-titles'],
        ['.bs-proj-s-nav-subtitle', 'عنوان فرعی', null, 'project-single-nav-subtitle'],
        ['#bsPsRelated', 'ستون‌های مرتبط', 'pbcProjectSingleRelatedColumnsBtn', 'project-single-related-container'],
        ['#bsPsRelatedTitle', 'عنوان مرتبط', 'pbcProjectSingleRelatedTitle', 'project-single-related-title'],
        ['.bs-proj-s-rel-post', 'پروژه‌های مرتبط', null, 'project-single-related-posts'],
        ['.bs-proj-s-rel-image', 'تصاویر مرتبط', null, 'project-single-related-images'],
        ['.bs-proj-s-rel-title', 'عنوان‌های مرتبط', null, 'project-single-related-titles'],
        ['.bs-proj-s-rel-meta', 'متای مرتبط', null, 'project-single-related-meta']
    ],
])
@endsection
