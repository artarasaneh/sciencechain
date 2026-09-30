@extends('frontend.layouts.app')

@php
    // تنظیمات «پروژه‌ها ‹ تنظیمات بایگانی» (پنل Customizer)
    $bsPjGet = fn (string $k, $d = null) => \App\Models\Setting::get('bootstrap_theme_project_' . $k, $d);
    $bsPjTitle = trim((string) $bsPjGet('archive_title', 'پروژه ها')) ?: 'پروژه ها';
    $bsPjTitleOff = $bsPjGet('title_type', 'default') === 'disabled';
    $bsPjSb = (string) $bsPjGet('sidebar', 'default');
    $bsPjContainer = $bsPjSb === 'full-width' ? 'container-fluid px-4 py-4' : 'container py-4';
    $bsPjContainerStyle = $bsPjSb === 'centered' ? 'max-width:960px;' : '';
    $bsPjExcerptBy = $bsPjGet('excerpt_by', 'words') === 'chars' ? 'chars' : 'words';
    $bsPjExcerptLen = max(0, min(200, (int) $bsPjGet('excerpt_length', 20)));
    $bsPjReadmore = trim((string) $bsPjGet('readmore_text', 'اطلاعات بیشتر')) ?: 'اطلاعات بیشتر';
    $bsPjReadmoreIcon = trim((string) $bsPjGet('readmore_icon', '')) ?: 'fa-solid fa-arrow-left';
    $bsPjHoverIcon = trim((string) $bsPjGet('hover_icon', '')) ?: 'fa-solid fa-link';
    $bsPjPlaceholder = filter_var($bsPjGet('placeholder_enabled', true), FILTER_VALIDATE_BOOLEAN);
    $bsPjDesc = trim((string) $bsPjGet('archive_description', ''));
    $bsPjExcerpt = function ($p) use ($bsPjExcerptBy, $bsPjExcerptLen): string {
        $src = trim(preg_replace('/\s+/u', ' ', (string) ($p->excerpt ?: strip_tags((string) $p->content))));
        return $bsPjExcerptBy === 'chars' ? \Illuminate\Support\Str::limit($src, $bsPjExcerptLen) : \Illuminate\Support\Str::words($src, $bsPjExcerptLen);
    };
@endphp
@section('title', $bsPjTitle . ' | ' . bs_site_title())

@section('page-content')
@include('frontend.partials._title_bar', ['bsTbTitle' => $bsPjTitle, 'bsTbCrumbs' => [['خانه', url('/')], [$bsPjTitle, null]]])
<div class="{{ $bsPjContainer }} bs-proj-container" id="bsProjContainer" style="{{ $bsPjContainerStyle }}">
    <nav aria-label="breadcrumb" class="mb-3 bs-tb-inline" id="bsProjBreadcrumb" @if($bsPjTitleOff) style="display:none" @endif>
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="{{ url('/') }}" class="text-decoration-none">خانه</a></li>
            <li class="breadcrumb-item active">{{ $bsPjTitle }}</li>
        </ol>
    </nav>
    <h1 class="h4 mb-2 bs-tb-inline" id="bsProjTitle" @if($bsPjTitleOff) style="display:none" @endif>{{ $bsPjTitle }}</h1>
    @if($bsPjDesc !== '')<p class="text-muted mb-4 bs-proj-desc">{{ $bsPjDesc }}</p>@endif
    @php $bsSbc = bs_sidebar_classes($bsPjSb); @endphp
    <div class="row g-4 bs-sbl-row" id="bsBlogRow">
    @include('frontend.partials._sidebar_col', ['bsSbClass' => $bsSbc['right'], 'bsSbSide' => 'right'])
    <div class="{{ $bsSbc['main'] }} bs-sbl-main">
    @if($projects->isEmpty())
        <div class="alert alert-light border text-center py-5">پروژه‌ای یافت نشد.</div>
    @else
        <div class="row g-4" id="bsProjGrid">
            @foreach($projects as $p)
                <div class="col-md-6 col-lg-4">
                    <div class="card h-100 border-0 shadow-sm bs-proj-post">
                        @if($p->featured_image)
                            <a href="{{ route('projects.show', $p->slug) }}" class="position-relative d-block overflow-hidden">
                                <img src="{{ asset('storage/' . $p->featured_image) }}" class="card-img-top bs-proj-image" alt="{{ $p->title }}" style="aspect-ratio:16/10;object-fit:cover;">
                                <span class="bs-proj-hover"><i class="{{ $bsPjHoverIcon }} bs-proj-icon" data-bs-proj-hover-icon></i></span>
                            </a>
                        @elseif($bsPjPlaceholder)
                            <a href="{{ route('projects.show', $p->slug) }}" class="d-flex align-items-center justify-content-center bg-light text-muted bs-proj-placeholder" style="aspect-ratio:16/10;"><i class="fa-regular fa-image fa-2x"></i></a>
                        @endif
                        <div class="card-body d-flex flex-column">
                            <a href="{{ route('projects.show', $p->slug) }}" class="text-decoration-none text-dark"><h2 class="h6 bs-proj-title">{{ $p->title }}</h2></a>
                            @if($bsPjExcerptLen > 0 && ($ex = $bsPjExcerpt($p)) !== '')
                                <p class="small bs-mutedtxt flex-grow-1 bs-proj-excerpt" data-bs-proj-excerpt data-full="{{ trim(preg_replace('/\s+/u', ' ', (string) ($p->excerpt ?: strip_tags((string) $p->content)))) }}">{{ $ex }}</p>
                            @endif
                            <a href="{{ route('projects.show', $p->slug) }}" class="small text-decoration-none mt-1 align-self-start bs-proj-readmore"><span data-bs-proj-readmore>{{ $bsPjReadmore }}</span> <i class="{{ $bsPjReadmoreIcon }} ms-1 bs-proj-readmore-icon" data-bs-proj-readmore-icon></i></a>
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
</div>
<style>
    .bs-proj-hover { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; background: rgba(0,0,0,.35); font-size: 1.5rem; opacity: 0; transition: opacity .25s ease; }
    :where(.bs-proj-icon) { color: #fff; }
    a:hover > .bs-proj-hover { opacity: 1; }
</style>

{{-- دکمه‌ی مداد ویرایش (فقط ادمین) --}}
@include('frontend.partials._admin_edit_pencils', [
    'bsEditSettingsPage' => 'project-archive-settings',
    'bsEditMap' => [
        ['#bsProjBreadcrumb', 'نوع عنوان', 'pbcProjectTitleTypeBtn', null],
        ['#bsProjTitle', 'عنوان بایگانی', 'pbcProjectArchiveTitle', null],
        ['.bs-proj-desc', 'توضیحات بایگانی', 'pbcProjectArchiveDescription', null],
        ['#bsProjContainer', 'نوار کناری / کانتینر', 'pbcProjectSidebarBtn', 'project-archive-container'],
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
@endsection
