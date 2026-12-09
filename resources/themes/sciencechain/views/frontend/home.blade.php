{{-- صفحه‌ی اول ساینس‌چین — بخش‌های دارای داده‌ی واقعیِ صفحه‌ی اول سایت قبلی (Rocket LMS)، به همان ترتیب:
     هیرو، آمار، جدیدترین/پرفروش‌ترین/رایگان، بنر، محصولات فروشگاه (فقط اگر محصول غیردوره‌ای هست)، مدرسان، دو بنر، وبلاگ.
     بخش‌های نمایشی Rocket (اشتراک، انجمن، مدرس‌یاب، امتیاز، ویدیو، نظرات، سازمان‌ها) عمداً نیامده‌اند: در سایت جدید
     صفحه/داده‌ای ندارند (تصمیم صاحب سایت، ۲۰۲۶-۱۲-۰۹). بخشی که داده ندارد رندر نمی‌شود. راهنما: docs/site/theme/README.md --}}
@extends('frontend.layouts.theme')

@section('title', bs_site_title() . (bs_site_tagline() !== '' ? ' | ' . bs_site_tagline() : ' | صفحه اصلی'))
@php \App\Support\SeoContext::set('home'); @endphp

@php
    use Illuminate\Support\Facades\Route;

    $scAcademy = module_active('academy') && class_exists(\Modules\Academy\Models\Course::class) && Route::has('academy.catalog');
    $scNewest = $scBest = $scFree = $scInstructors = collect();
    $scStats = [];
    if ($scAcademy) {
        try {
            $scShopReady = \Modules\Academy\Support\CourseCatalog::shopReady();
            $scBase = function () use ($scShopReady) {
                $q = \Modules\Academy\Models\Course::query()->published()->with(['category', 'instructor']);

                return $scShopReady ? $q->with('product') : $q;
            };
            // همان ترتیب فهرست دوره‌ها (CourseCatalog): تازه‌ترین بر اساس زمان انتشار، وگرنه زمان ساخت
            $scLatest = fn ($q) => $q->orderByRaw('COALESCE(published_at, created_at) DESC')->orderByDesc('id');

            $scNewest = $scLatest($scBase())->limit(12)->get();
            // «پرفروش‌ترین» = همان sort=bestsellers فهرست دوره‌ها: بیشترین ثبت‌نام لغونشده
            $scBest = $scLatest($scBase()
                ->withCount(['enrollments as sc_students_count' => fn ($q) => $q->whereNull('revoked_at')])
                ->orderByDesc('sc_students_count'))->limit(12)->get();
            $scFree = $scLatest($scBase()->where('is_free', true))->limit(12)->get();

            $scStats = \Illuminate\Support\Facades\Cache::remember('sc_home_stats', 600, function () {
                $ids = \Modules\Academy\Models\Course::query()->published()->pluck('id');

                return [
                    'instructors' => \Modules\Academy\Models\Course::query()->whereIn('id', $ids)->whereNotNull('instructor_id')->distinct()->count('instructor_id'),
                    'students'    => \Modules\Academy\Models\CourseEnrollment::query()->active()->distinct()->count('user_id'),
                    'lessons'     => \Modules\Academy\Models\CourseLesson::query()->whereIn('course_id', $ids)
                        ->where('status', \Modules\Academy\Models\CourseLesson::STATUS_PUBLISHED)->count(),
                    'courses'     => $ids->count(),
                ];
            });

            $scInstructorIds = \Modules\Academy\Models\Course::query()->published()->whereNotNull('instructor_id')->distinct()->pluck('instructor_id');
            $scInstructors = \App\Models\TeamMember::query()->published()->whereIn('id', $scInstructorIds)->ordered()->get();
        } catch (\Throwable $e) {
            report($e);
        }
    }

    $scProducts = collect();
    if (module_active('shop') && Route::has('shop.show')) {
        try {
            $scProducts = \Modules\Shop\Models\Product::with(['mainImage'])->published()->orderByDesc('id')->limit(8)->get();
        } catch (\Throwable $e) {
            report($e);
        }
    }

    $scPosts = isset($latestPosts) ? $latestPosts->take(3) : collect();
    if ($scPosts->isNotEmpty()) {
        $scPosts->loadCount(['comments as sc_comments_count' => fn ($q) => $q->approved()]);
        $scPosts->loadMissing('user');
    }

    $scCatalogUrl = $scAcademy ? route('academy.catalog') : null;
    $scStatCards = [
        ['key' => 'instructors', 'icon' => 'fa-solid fa-chalkboard-user', 'cls' => 'is-teacher', 'title' => 'مربیان ماهر', 'desc' => 'از مربیان با تجربه یاد بگیرید.'],
        ['key' => 'students', 'icon' => 'fa-solid fa-user-graduate', 'cls' => 'is-student', 'title' => 'دانشجویان خوشحال', 'desc' => 'در دوره‌های ما ثبت‌نام کرده و مهارت‌های خود را بهبود بخشیدند.'],
        ['key' => 'lessons', 'icon' => 'fa-solid fa-circle-play', 'cls' => 'is-video', 'title' => 'جلسه‌های آموزشی', 'desc' => 'هر وقت و هر جا که خواستید ببینید.'],
        ['key' => 'courses', 'icon' => 'fa-solid fa-book-open-reader', 'cls' => 'is-course', 'title' => 'دوره‌های ویدیویی', 'desc' => 'بدون هیچ محدودیت جغرافیایی و زمانی یاد بگیرید.'],
    ];
@endphp

@push('scripts')
    <script defer src="{{ theme_asset('js/sciencechain.js') }}"></script>
@endpush

@section('content')
<div class="sc-home">

{{-- ═══ هیرو ═══ --}}
<section class="sc-hero">
    <div class="container">
        <div class="row align-items-center flex-column-reverse flex-md-row">
            <div class="col-12 col-md-7 col-lg-6">
                <h1 class="sc-hero-title">از تدریس و آموزش دیدن لذت ببرین</h1>
                <p class="sc-hero-text">آکادمی آموزشی ما، با هدف توانمندسازی شما برای موفقیت در دنیای مدرن، دوره‌های آموزشی متنوع و کاربردی را ارائه می‌دهد. از دوره‌های تخصصی در حوزه فناوری اطلاعات و دیجیتال مارکتینگ تا مهارت‌های نرم و رهبری، ما به شما کمک می‌کنیم تا مهارت‌های جدید کسب کنید و آینده‌ی حرفه‌ای خود را بسازید.</p>
                <form action="{{ $scCatalogUrl ?? route('search') }}" method="GET" class="sc-hero-search" role="search">
                    <input type="search" name="{{ $scCatalogUrl ? 'search' : 'q' }}" placeholder="جستجوی دوره‌ها..." aria-label="جستجوی دوره‌ها" maxlength="100">
                    <button type="submit" class="sc-btn sc-btn-primary sc-btn-pill">جستجو</button>
                </form>
            </div>
            <div class="col-12 col-md-5 col-lg-6">
                <div class="sc-hero-art">
                    <img src="{{ theme_asset('img/hero-learning.webp') }}" srcset="{{ theme_asset('img/hero-learning-480.webp') }} 480w, {{ theme_asset('img/hero-learning.webp') }} 740w" sizes="(min-width: 992px) 520px, (min-width: 768px) 40vw, 90vw" width="740" height="740" alt="دانشجویی که روی مبل با لپ‌تاپ درس می‌خواند" fetchpriority="high">
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ═══ آمار ═══ --}}
@php $scStatCards = array_values(array_filter($scStatCards, fn ($c) => (int) ($scStats[$c['key']] ?? 0) > 0)); @endphp
@if($scStatCards !== [])
<section class="sc-stats" aria-label="آمار آکادمی">
    <div class="container">
        <div class="row g-3 g-lg-4 justify-content-center">
            @foreach($scStatCards as $scCard)
                <div class="col-6 col-lg-3">
                    <div class="sc-stat">
                        <span class="sc-stat-icon {{ $scCard['cls'] }}"><i class="{{ $scCard['icon'] }}" aria-hidden="true"></i></span>
                        <strong class="sc-stat-number">{{ \App\Support\JalaliDate::faDigits(number_format((int) $scStats[$scCard['key']])) }}</strong>
                        <span class="sc-stat-title">{{ $scCard['title'] }}</span>
                        <span class="sc-stat-desc">{{ $scCard['desc'] }}</span>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- ═══ سه فهرست دوره ═══ --}}
@php
    $scCourseSections = [
        ['id' => 'newest', 'title' => 'جدیدترین دوره‌ها', 'hint' => '#دوره‌های تازه منتشر شده', 'url' => $scCatalogUrl, 'courses' => $scNewest],
        ['id' => 'bestsellers', 'title' => 'پرفروش‌ترین دوره‌ها', 'hint' => '#از دوره‌های پرفروش یاد بگیرید', 'url' => $scCatalogUrl ? route('academy.catalog', ['sort' => 'bestsellers']) : null, 'courses' => $scBest],
        ['id' => 'free', 'title' => 'دوره‌های رایگان', 'hint' => '#فرصت‌های یادگیری رایگان را از دست ندهید', 'url' => $scCatalogUrl ? route('academy.catalog', ['free' => 'on']) : null, 'courses' => $scFree],
    ];
@endphp
@foreach($scCourseSections as $scSection)
    @if($scSection['courses']->isNotEmpty())
        <section class="sc-section" aria-labelledby="sc-h-{{ $scSection['id'] }}">
            <div class="container">
                @include('frontend.partials.sc._section_head', ['scTitle' => $scSection['title'], 'scHint' => $scSection['hint'], 'scMoreUrl' => $scSection['url'], 'scHeadingId' => 'sc-h-' . $scSection['id']])
                <div class="sc-carousel" data-sc-carousel>
                    <div class="sc-carousel-track">
                        @foreach($scSection['courses'] as $course)
                            <div class="sc-carousel-item">
                                @include('frontend.partials.sc._course_card', ['course' => $course])
                            </div>
                        @endforeach
                    </div>
                    <div class="sc-carousel-dots" aria-hidden="true"></div>
                </div>
            </div>
        </section>
    @endif
@endforeach

{{-- ═══ بنر «آینده از اینجا شروع می شود» ═══ --}}
<section class="sc-section sc-section-tight">
    <div class="container">
        <a href="{{ auth()->check() && $scCatalogUrl ? $scCatalogUrl : route('login') }}" class="sc-banner">
            <img src="{{ theme_asset('img/banner-future.webp') }}" width="1400" height="338" loading="lazy" alt="آینده از اینجا شروع می شود؛ یاد بگیرید، رشد کنید، موفق شوید">
        </a>
    </div>
</section>

{{-- ═══ محصولات فروشگاه (فقط محصولات غیردوره‌ای منتشرشده) ═══ --}}
@if($scProducts->isNotEmpty())
<section class="sc-section" aria-labelledby="sc-h-products">
    <div class="container">
        @include('frontend.partials.sc._section_head', ['scTitle' => 'محصولات فروشگاه', 'scHint' => 'کالاهای فیزیکی و مجازی را کاوش کنید', 'scMoreUrl' => route('shop.index'), 'scMoreLabel' => 'تمام محصولات', 'scHeadingId' => 'sc-h-products'])
        <div class="sc-carousel" data-sc-carousel>
            <div class="sc-carousel-track">
                @foreach($scProducts as $scProduct)
                    <div class="sc-carousel-item">
                        <article class="sc-course-card">
                            <div class="sc-course-media">
                                <a href="{{ route('shop.show', $scProduct->slug) }}" tabindex="-1" aria-hidden="true">
                                    <img src="{{ $scProduct->main_image_url }}" alt="{{ $scProduct->title }}" loading="lazy">
                                </a>
                            </div>
                            <div class="sc-course-body">
                                <a href="{{ route('shop.show', $scProduct->slug) }}" class="sc-course-title-link"><h3 class="sc-course-title">{{ $scProduct->title }}</h3></a>
                                <div class="sc-course-price"><span class="sc-price">{{ $scProduct->formatted_price }}</span></div>
                            </div>
                        </article>
                    </div>
                @endforeach
            </div>
            <div class="sc-carousel-dots" aria-hidden="true"></div>
        </div>
    </div>
</section>
@endif

{{-- ═══ مدرسان ═══ --}}
@if($scInstructors->isNotEmpty())
<section class="sc-section" id="instructors" aria-labelledby="sc-h-instructors">
    <div class="container">
        @include('frontend.partials.sc._section_head', ['scTitle' => 'مربیان', 'scHint' => '#از مربیان با تجربه و ماهر یاد بگیرید', 'scHeadingId' => 'sc-h-instructors'])
        <div class="sc-carousel sc-carousel-instructors" data-sc-carousel>
            <div class="sc-carousel-track">
                @foreach($scInstructors as $scMember)
                    @php $scMemberUrl = $scMember->slug && Route::has('teams.show') ? route('teams.show', $scMember->slug) : null; @endphp
                    <div class="sc-carousel-item">
                        <div class="sc-instructor">
                            <span class="sc-instructor-avatar">
                                @if($scMember->photoUrl())
                                    <img src="{{ $scMember->photoUrl() }}" alt="{{ $scMember->name }}" width="110" height="110" loading="lazy">
                                @else
                                    {{ mb_substr($scMember->name, 0, 1) }}
                                @endif
                            </span>
                            <h3 class="sc-instructor-name">
                                @if($scMemberUrl)<a href="{{ $scMemberUrl }}">{{ $scMember->name }}</a>@else{{ $scMember->name }}@endif
                            </h3>
                            @if($scMember->position)
                                <p class="sc-instructor-role">{{ $scMember->position }}</p>
                            @endif
                            @if($scMemberUrl)
                                <a href="{{ $scMemberUrl }}" class="sc-btn sc-btn-primary sc-btn-sm">پروفایل</a>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="sc-carousel-dots" aria-hidden="true"></div>
        </div>
    </div>
</section>
@endif

{{-- ═══ دو بنر ═══ --}}
<section class="sc-section sc-section-tight">
    <div class="container">
        <div class="row g-4">
            <div class="col-12 col-md-6">
                <div class="sc-banner"><img src="{{ theme_asset('img/banner-certificate.webp') }}" width="540" height="265" loading="lazy" alt="به زودی، با همکاری یکی از دانشگاه‌های معتبر کشور: مدرک دانشگاهی بلاکچین"></div>
            </div>
            <div class="col-12 col-md-6">
                @if($scCatalogUrl)
                    <a href="{{ $scCatalogUrl }}" class="sc-banner"><img src="{{ theme_asset('img/banner-money.webp') }}" width="540" height="265" loading="lazy" alt="راهی ترسیم کرده‌ایم که در پایان این راه شیرین و لذت‌بخش خالق پول شوید"></a>
                @else
                    <div class="sc-banner"><img src="{{ theme_asset('img/banner-money.webp') }}" width="540" height="265" loading="lazy" alt="راهی ترسیم کرده‌ایم که در پایان این راه شیرین و لذت‌بخش خالق پول شوید"></div>
                @endif
            </div>
        </div>
    </div>
</section>

{{-- ═══ وبلاگ ═══ --}}
@if($scPosts->isNotEmpty())
<section class="sc-section" aria-labelledby="sc-h-blog">
    <div class="container">
        @include('frontend.partials.sc._section_head', ['scTitle' => 'وبلاگ', 'scHint' => '#آخرین اخبار و مقالات را کاوش کنید', 'scMoreUrl' => route('blog.index'), 'scMoreLabel' => 'پست‌های وبلاگ', 'scHeadingId' => 'sc-h-blog'])
        <div class="row g-4">
            @foreach($scPosts as $scPost)
                <div class="col-12 col-md-6 col-lg-4">
                    <article class="sc-post-card">
                        <div class="sc-post-media">
                            <a href="{{ route('blog.show', $scPost->slug) }}" tabindex="-1" aria-hidden="true">
                                @if($scPost->featured_image)
                                    <img src="{{ asset('storage/' . $scPost->featured_image) }}"{!! \App\Support\ResponsiveImage::attrs($scPost->featured_image, false, \App\Support\ResponsiveImage::SIZES_CARD) !!} alt="{{ $scPost->title }}">
                                @else
                                    <img src="{{ theme_asset('img/logo.webp') }}" alt="" class="sc-post-noimg" loading="lazy">
                                @endif
                            </a>
                            @if($scPost->published_at)
                                <span class="sc-post-date"><i class="fa-regular fa-calendar" aria-hidden="true"></i>{{ \App\Support\JalaliDate::formatLong($scPost->published_at) }}</span>
                            @endif
                        </div>
                        <div class="sc-post-body">
                            <a href="{{ route('blog.show', $scPost->slug) }}" class="sc-course-title-link"><h3 class="sc-post-title">{{ $scPost->title }}</h3></a>
                            @if($scPost->excerpt)
                                <p class="sc-post-excerpt">{{ \Illuminate\Support\Str::limit(strip_tags($scPost->excerpt), 110) }}</p>
                            @endif
                            <div class="sc-post-foot">
                                <span><i class="fa-regular fa-user" aria-hidden="true"></i>{{ $scPost->user?->name ?? bs_site_title() }}</span>
                                <span><i class="fa-regular fa-comment" aria-hidden="true"></i>{{ \App\Support\JalaliDate::faDigits((string) (int) $scPost->sc_comments_count) }}</span>
                            </div>
                        </div>
                    </article>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

</div>
@endsection
