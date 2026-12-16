{{-- صفحه‌ی دوره (Http/Controllers/Front/CourseController::show). چیدمان از روی صفحه‌ی محصول قالب: دو ستون بالا (رسانه، و
     عنوان/مشخصات/قیمت)، و زیرش توضیح و سرفصل با ستون مدرس. --}}
@extends('frontend.layouts.app')

@section('title', $course->title . ' | ' . bs_site_title())

@section('page-content')
@php
    $acTitleTag = \App\Support\TitleBreadcrumb::inlineTitleTag();
    $acCover = $course->cover ? \Illuminate\Support\Facades\Storage::disk('public')->url($course->cover) : null;
    $acIntro = is_array($course->intro_video) ? $course->intro_video : [];
    $acIntroUrl = trim((string) ($acIntro['url'] ?? ''));
    $acIntroPath = (string) parse_url($acIntroUrl, PHP_URL_PATH);
    $acIntroPlayable = $acIntroUrl !== '' && in_array($acIntro['provider'] ?? '', ['local', 'external'], true)
        && in_array(strtolower(pathinfo($acIntroPath, PATHINFO_EXTENSION)), ['mp4', 'm4v', 'webm', 'ogv', 'mov'], true);
    if ($acIntroPlayable && ($acIntro['provider'] ?? '') === 'external') {
        // ویدیوی معرفی روی هاست فایل‌ها هم پشت همان دروازه‌ی امضاست
        $acIntroUrl = app(\Modules\Academy\Support\LessonMediaUrl::class)->sign($acIntroUrl);
    }
    $acLessons = $outline->lessons()->count();
    $acPreviews = $outline->previewCount();
    $acLevels = ['beginner' => 'مقدماتی', 'intermediate' => 'متوسط', 'advanced' => 'پیشرفته', 'expert' => 'پیشرفته'];
    $acOnSale = $product !== null && (int) $product->compare_price > (int) $product->price;
@endphp
@includeIf('frontend.partials._title_bar', ['bsTbTitle' => $course->title, 'bsTbCrumbs' => $crumbs])
<div class="container py-4 ac-course">
    @include('academy::front.partials.crumbs', ['title' => $course->title, 'crumbs' => $crumbs, 'heading' => false])

    <div class="row g-4 g-lg-5 align-items-start">
        <div class="col-lg-6 ac-course-media">
            @if($acIntroPlayable)
                <video class="w-100 rounded bg-black" controls preload="none" playsinline src="{{ $acIntroUrl }}"@if($acCover) poster="{{ $acCover }}"@endif></video>
            @elseif($acCover)
                <img src="{{ $acCover }}"{!! \App\Support\ResponsiveImage::attrs($course->cover, true, \App\Support\ResponsiveImage::SIZES_CONTENT) !!} class="img-fluid rounded w-100" alt="{{ $course->title }}" style="aspect-ratio:16/9;object-fit:cover;">
            @endif
            @if(! $acIntroPlayable && $acIntroUrl !== '')
                <a href="{{ $acIntroUrl }}" class="btn btn-outline-secondary btn-sm mt-2" target="_blank" rel="noopener nofollow"><i class="fa-solid fa-circle-play me-1" aria-hidden="true"></i>ویدیوی معرفی</a>
            @endif
        </div>

        <div class="col-lg-6 ac-course-info">
            <{{ $acTitleTag }} class="h3 mb-3">{{ $course->title }}</{{ $acTitleTag }}>
            @if(trim((string) $course->excerpt) !== '')
                <p class="text-secondary mb-4">{{ trim(strip_tags((string) $course->excerpt)) }}</p>
            @endif

            <ul class="list-unstyled small mb-4 ac-course-facts">
                @if($course->instructor)
                    <li class="mb-2"><i class="fa-regular fa-user me-2" aria-hidden="true"></i>مدرس:
                        @if($course->instructor->slug && \Illuminate\Support\Facades\Route::has('teams.show') && $course->instructor->status === 'published')
                            <a href="{{ route('teams.show', $course->instructor->slug) }}" class="text-decoration-none">{{ $course->instructor->name }}</a>
                        @else
                            {{ $course->instructor->name }}
                        @endif
                    </li>
                @endif
                @if($course->category)
                    <li class="mb-2"><i class="fa-regular fa-folder me-2" aria-hidden="true"></i>دسته: <a href="{{ route('academy.category', $course->category->slug) }}" class="text-decoration-none">{{ $course->category->name }}</a></li>
                @endif
                @if($acLessons > 0)
                    <li class="mb-2"><i class="fa-regular fa-circle-play me-2" aria-hidden="true"></i>{{ $acLessons }} جلسه@if($acPreviews > 0 && ! $enrollment) ({{ $acPreviews }} جلسه‌ی رایگان)@endif</li>
                @else
                    <li class="mb-2"><i class="fa-regular fa-circle-play me-2" aria-hidden="true"></i>جلسه‌ها هنوز منتشر نشده‌اند</li>
                @endif
                @if($course->duration_minutes)
                    <li class="mb-2"><i class="fa-regular fa-clock me-2" aria-hidden="true"></i>مدت:
                        @if(intdiv((int) $course->duration_minutes, 60) > 0){{ intdiv((int) $course->duration_minutes, 60) }} ساعت@endif
                        @if((int) $course->duration_minutes % 60 > 0)@if(intdiv((int) $course->duration_minutes, 60) > 0) و @endif{{ (int) $course->duration_minutes % 60 }} دقیقه@endif
                    </li>
                @endif
                @if($course->level)
                    <li class="mb-2"><i class="fa-solid fa-signal me-2" aria-hidden="true"></i>سطح: {{ $acLevels[$course->level] ?? $course->level }}</li>
                @endif
                @if($students > 0)
                    <li class="mb-2"><i class="fa-solid fa-user-graduate me-2" aria-hidden="true"></i>{{ $students }} دانشجو</li>
                @endif
                <li class="mb-2"><i class="fa-regular fa-calendar-check me-2" aria-hidden="true"></i>دسترسی: {{ $course->access_days ? $course->access_days . ' روز' : 'همیشگی' }}</li>
            </ul>

            <div class="card border-0 shadow-sm ac-course-action">
                <div class="card-body">
                    @if($enrollment)
                        <div class="d-flex justify-content-between small mb-1"><span>پیشرفت شما</span><span>{{ (int) $enrollment->progress_percent }}٪</span></div>
                        <div class="progress mb-3" role="progressbar" aria-label="پیشرفت" aria-valuenow="{{ (int) $enrollment->progress_percent }}" aria-valuemin="0" aria-valuemax="100" style="height:8px;">
                            <div class="progress-bar" style="width: {{ (int) $enrollment->progress_percent }}%"></div>
                        </div>
                        <a href="{{ route('academy.learn', $course->slug) }}" class="btn btn-primary w-100">{{ $enrollment->last_lesson_id ? 'ادامه‌ی یادگیری' : 'شروع یادگیری' }}</a>
                        @if($enrollment->expires_at)
                            <div class="small text-secondary mt-2">دسترسی تا {{ \App\Support\JalaliDate::format($enrollment->expires_at) }}</div>
                        @endif
                    @elseif($course->is_free)
                        <div class="fs-5 fw-bold mb-3">رایگان</div>
                        <form method="POST" action="{{ route('academy.enroll', $course->slug) }}">
                            @csrf
                            <button type="submit" class="btn btn-primary w-100">ثبت‌نام رایگان</button>
                        </form>
                    @elseif($product)
                        <div class="d-flex align-items-center gap-2 mb-3">
                            <span class="fs-5 fw-bold">{{ \Modules\Academy\Support\CoursePrice::format($product->price) }}</span>
                            @if($acOnSale)
                                <span class="text-decoration-line-through text-secondary">{{ \App\Support\Price::number((float) $product->compare_price) }}</span>
                                <span class="badge bg-danger">{{ (int) $product->discount_percent }}٪</span>
                            @endif
                        </div>
                        @if($inCart)
                            <a href="{{ route('shop.cart.index') }}" class="btn btn-outline-primary w-100">در سبد خرید است؛ تکمیل خرید</a>
                        @else
                            <form method="POST" action="{{ route('academy.buy', $course->slug) }}">
                                @csrf
                                <button type="submit" class="btn btn-primary w-100">خرید دوره</button>
                            </form>
                        @endif
                    @else
                        <div class="text-secondary">این دوره الان فروخته نمی‌شود.</div>
                    @endif

                    @if(! $enrollment && $acPreviews > 0)
                        <a href="{{ route('academy.learn', $course->slug) }}" class="btn btn-link w-100 mt-2">تماشای جلسه‌های رایگان</a>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 g-lg-5 mt-1">
        <div class="col-lg-8">
            {{-- سرفصل‌ها اول: توضیح بعضی دوره‌ها هزاران پیکسل است و سرفصل زیرش گم می‌شد (تصمیم کاربر ۲۰۲۶-۱۲-۰۷) --}}
            @if($acLessons > 0)
                <section class="mb-5 ac-course-outline">
                    <h2 class="h5 mb-3">سرفصل‌ها</h2>
                    @include('academy::front.partials.curriculum', ['course' => $course, 'outline' => $outline, 'enrolled' => $enrollment !== null, 'completed' => $completed, 'current' => null])
                </section>
            @endif

            @if(trim(strip_tags((string) $course->body)) !== '')
                <section class="mb-5 ac-course-body">
                    <h2 class="h5 mb-3">درباره‌ی این دوره</h2>
                    <div class="fs-6 lh-lg ar-content">{!! \App\Support\ContentImages::optimize($course->body) !!}</div>
                </section>
            @endif
        </div>

        @if($course->instructor)
            <aside class="col-lg-4 ac-course-instructor">
                <div class="card border-0 shadow-sm">
                    <div class="card-body text-center">
                        @if($course->instructor->photoUrl())
                            <img src="{{ $course->instructor->photoUrl() }}" class="rounded-circle mb-3" alt="{{ $course->instructor->name }}" width="96" height="96" style="object-fit:cover;" loading="lazy">
                        @endif
                        <h2 class="h6 mb-1">{{ $course->instructor->name }}</h2>
                        @if($course->instructor->position)
                            <div class="small text-secondary mb-2">{{ $course->instructor->position }}</div>
                        @endif
                        @if(trim(strip_tags((string) $course->instructor->short_bio)) !== '')
                            <p class="small mb-0">{{ trim(strip_tags((string) $course->instructor->short_bio)) }}</p>
                        @endif
                    </div>
                </div>
            </aside>
        @endif
    </div>
</div>
@endsection
