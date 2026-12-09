{{-- صفحه‌ی دوره در قالب ساینس‌چین، جای academy::front.course هسته. کنترلر، داده، قانون دسترسی و سئو همان هسته‌اند.
     چیدمان (درخواست صاحب سایت ۲۰۲۶-۱۲-۰۹: «صفحه‌ی دوره مثل roocket.ir/series/…؛ چیدمانش را بردار»): فقط چیدمان، با رنگ،
     فونت و کد خود ساینس‌چین. از CSS، تصویر، آیکون، متن یا مارک‌آپ آن سایت چیزی برداشته نشده است.
     - کارت بالا: عنوان، خلاصه، دکمه‌ی اصلی + «مشاهده‌ی سرفصل‌ها»، قیمت؛ کنارش ویدیوی معرفی (یا کاور)؛ پایینش مدرس، دسته،
       تاریخ و اشتراک‌گذاری.
     - ستون اصلی: نوار بخش‌ها (پیوند درون‌صفحه، نه تب؛ از 992px می‌چسبد)، «توضیحات» کوتاه‌شده با «ادامه‌ی مطلب»، بعد
       «جلسه‌های دوره» با فصل‌های آکاردئونی. ترتیب «اول توضیحات» انتخاب صاحب سایت است (کارت ۲۰۲۶-۱۲-۰۹) و جای «اول
       ویدیوها»ی درخواست قبلی را گرفت.
     - ستون کنار: کاشی‌های مشخصات و کارت مدرس؛ در موبایل بعد از جلسه‌ها.
     - بخش‌هایی از آن چیدمان که آکادمی داده‌اش را ندارد ساخته نشده‌اند (نه جای خالی، نه داده‌ی ساختگی): دیدگاه و پرسش،
       امتیاز ستاره‌ای، پرسش‌های متداول، شمارنده‌ی پسند/اعلان، وضعیت گواهی.
     - پخش در همین صفحه (درخواست ۲۰۲۶-۱۲-۰۹: «به لینک جدیدی نرود»): باز کردن جلسه‌ی باز (پیش‌نمایش یا ثبت‌نام‌شده)
       ویدیو را زیر سرِ همان جلسه می‌گذارد. js/sc-course.js نشانی امضاشده را همان لحظه از مسیر academy.learn هسته
       می‌گیرد (کنترلر هسته دسترسی را می‌سنجد؛ ویوی vendor/academy/front/learn قالب برای ajax فقط JSON می‌دهد و باز
       کردن مستقیمش را به #lesson-{id} همین صفحه برمی‌گرداند). نشانی ویدیوی هیچ جلسه‌ای در HTML این صفحه نیست؛ فقط
       ویدیوی معرفی، که عمومی است. جای پخش و «تمام شد» با همان مسیرهای هسته ذخیره می‌شوند.
     - فصل‌ها و متن جلسه‌ها <details> هستند: بدون JS هم باز می‌شوند و متن بسته هم در HTML هست. متن جلسه‌ی «متنی» خودِ
       محتواست و فقط به دسترسی‌دار نشان داده می‌شود؛ در متن جلسه‌ی قفل نشانی‌ها پنهان‌اند (مثلاً پیوند فایل پروژه).
     - متن جلسه‌ها توضیح ساده‌ی سایت قبلی است، نه HTML (چند تا مثال کد HTML دارند): به‌صورت متن و با حفظ خط‌ها چاپ می‌شود.
     - JSON-LD دوره را کنترلر (CourseSeo) و BreadcrumbList را _title_bar می‌سازند؛ دست نخورده‌اند. یک H1. --}}
@extends('frontend.layouts.app')

@section('title', $course->title . ' | ' . bs_site_title())

@section('page-content')
@php
    use Modules\Academy\Models\CourseLesson;

    $acTitleTag = \App\Support\TitleBreadcrumb::inlineTitleTag();
    $acCover = $course->cover ? \Illuminate\Support\Facades\Storage::disk('public')->url($course->cover) : null;
    $acIntro = is_array($course->intro_video) ? $course->intro_video : [];
    $acIntroUrl = trim((string) ($acIntro['url'] ?? ''));
    $acIntroExt = strtolower(pathinfo((string) parse_url($acIntroUrl, PHP_URL_PATH), PATHINFO_EXTENSION));
    $acIntroPlayable = $acIntroUrl !== '' && in_array($acIntro['provider'] ?? '', ['local', 'external'], true)
        && in_array($acIntroExt, ['mp4', 'm4v', 'webm', 'ogv', 'mov'], true);
    // چند دوره‌ی قدیمی به‌جای ویدیوی معرفی نشانی یک تصویر دارند: آن ویدیو نیست و پیوند «ویدیوی معرفی» نمی‌گیرد
    $acIntroLink = ! $acIntroPlayable && $acIntroUrl !== ''
        && ! in_array($acIntroExt, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'avif', 'svg'], true);
    if ($acIntroPlayable && ($acIntro['provider'] ?? '') === 'external') {
        // ویدیوی معرفی روی هاست فایل‌ها هم پشت همان دروازه‌ی امضاست
        $acIntroUrl = app(\Modules\Academy\Support\LessonMediaUrl::class)->sign($acIntroUrl);
    }
    $acLessons = $outline->lessons()->count();
    $acPreviews = $outline->previewCount();
    $acLevels = ['beginner' => 'مقدماتی', 'intermediate' => 'متوسط', 'advanced' => 'پیشرفته', 'expert' => 'پیشرفته'];
    $acOnSale = $product !== null && (int) $product->compare_price > (int) $product->price;

    $scEnrolled = $enrollment !== null;
    $scFa = fn ($n) => \App\Support\JalaliDate::faDigits((string) $n);
    $scMinutes = (int) $course->duration_minutes;
    $scDuration = $scMinutes > 0
        ? trim((intdiv($scMinutes, 60) > 0 ? $scFa(intdiv($scMinutes, 60)) . ' ساعت' : '')
            . (intdiv($scMinutes, 60) > 0 && $scMinutes % 60 > 0 ? ' و ' : '')
            . ($scMinutes % 60 > 0 ? $scFa($scMinutes % 60) . ' دقیقه' : ''))
        : null;
    $scInstructor = $course->instructor;
    $scInstructorUrl = $scInstructor && $scInstructor->slug && \Illuminate\Support\Facades\Route::has('teams.show') && $scInstructor->status === 'published'
        ? route('teams.show', $scInstructor->slug) : null;
    $scPublished = $course->published_at ?? null;
    $scAbout = trim(strip_tags((string) $course->body)) !== '';
    $scGroups = $outline->groups();
    $scOrdinals = ['اول', 'دوم', 'سوم', 'چهارم', 'پنجم', 'ششم', 'هفتم', 'هشتم', 'نهم', 'دهم', 'یازدهم', 'دوازدهم',
        'سیزدهم', 'چهاردهم', 'پانزدهم', 'شانزدهم', 'هفدهم', 'هجدهم', 'نوزدهم', 'بیستم'];
    // «ادامه/شروع یادگیری» و «تماشای جلسه‌های رایگان» جلسه را همین‌جا باز می‌کنند (همان انتخاب LearnController::startLesson)
    $scStart = $enrollment
        ? (($enrollment->last_lesson_id ? $outline->find((int) $enrollment->last_lesson_id) : null) ?? $outline->lessons()->first())
        : null;
    $scFirstPreview = $outline->lessons()->first(fn (CourseLesson $l) => (bool) $l->is_preview);
    // اشتراک‌گذاری: شبکه‌ها و ترتیبشان همان «عمومی ‹ آیکون‌های اشتراک‌گذاری» سایت؛ فقط آن‌هایی که پیوند ساده‌اند
    $scShareMap = \App\Support\ShareIcons::map(route('academy.course', $course->slug), (string) $course->title);
    $scShare = array_values(array_filter(\App\Support\ShareIcons::icons(),
        fn ($k) => isset($scShareMap[$k]) && ! in_array($k, ['print', 'shortlink', 'device'], true)));

    // متن زیر جلسه: متن ساده ⇒ escape، خط‌ها با white-space:pre-line. نشانی‌ها برای دسترسی‌دار پیوند می‌شوند و در جلسه‌ی قفل پنهان.
    $scLessonText = function (CourseLesson $lesson, bool $open): string {
        $text = e(trim(str_replace(["\r\n", "\r"], "\n", (string) $lesson->body)));

        // نقطه/پرانتز/گیومه‌ی بسته‌ی پایان جمله جزو نشانی نیست
        return (string) preg_replace_callback('~https?://[^\s<>"\']+?(?=[.,;:!?)»]*(?:\s|$|&quot;|&#039;))~u', fn ($m) => $open
            ? '<a href="' . $m[0] . '" target="_blank" rel="noopener nofollow">' . $m[0] . '</a>'
            : '(پیوند پس از ثبت‌نام)', $text);
    };
    // کاشی‌های ستون کنار، فقط با داده‌ی واقعی (۴ کاشی ⇒ دوتایی، بقیه سه‌تایی)
    $scTiles = array_values(array_filter([
        $scDuration ? ['fa-regular fa-clock', 'مدت دوره', $scDuration] : null,
        ['fa-solid fa-film', 'جلسه‌ها', $acLessons > 0 ? $scFa($acLessons) : 'به‌زودی'],
        $students > 0 ? ['fa-solid fa-user-graduate', 'دانشجو', $scFa($students)] : null,
        $course->is_free || $product ? ['fa-solid fa-tag', 'نوع دوره', $course->is_free ? 'رایگان' : 'نقدی'] : null,
        $course->level ? ['fa-solid fa-signal', 'سطح', $acLevels[$course->level] ?? $course->level] : null,
        ['fa-regular fa-calendar-check', 'دسترسی', $course->access_days ? $scFa($course->access_days) . ' روز' : 'همیشگی'],
    ]));
    $scNum = 0;
@endphp
@includeIf('frontend.partials._title_bar', ['bsTbTitle' => $course->title, 'bsTbCrumbs' => $crumbs])

<div class="sc-cp">
    <div class="container">
        <nav aria-label="breadcrumb" class="sc-cp-crumbs bs-tb-inline">
            <ol class="breadcrumb mb-0">
                @foreach($crumbs as $scI => $scCrumb)
                    <li class="breadcrumb-item{{ $scI === count($crumbs) - 1 ? ' active' : '' }}"@if($scI === count($crumbs) - 1) aria-current="page"@endif>
                        @if(! empty($scCrumb[1]))<a href="{{ $scCrumb[1] }}">{{ $scCrumb[0] }}</a>@else{{ $scCrumb[0] }}@endif
                    </li>
                @endforeach
            </ol>
        </nav>

        {{-- ═══ کارت بالا: متن و دکمه‌ها، کنارش ویدیوی معرفی یا کاور ═══ --}}
        <section class="sc-cp-card sc-cp-hero" aria-label="معرفی دوره">
            <div class="sc-cp-hero-grid{{ $acIntroPlayable || $acCover ? '' : ' no-media' }}">
                <div class="sc-cp-hero-body">
                    <{{ $acTitleTag }} class="sc-cp-title">{{ $course->title }}</{{ $acTitleTag }}>
                    @if(trim((string) $course->excerpt) !== '')
                        <p class="sc-cp-excerpt">{{ trim(strip_tags((string) $course->excerpt)) }}</p>
                    @endif

                    @if($enrollment)
                        <div class="sc-cp-progress">
                            <div class="sc-cp-progress-label"><span>پیشرفت شما</span><span data-sc-progress-label>{{ $scFa((int) $enrollment->progress_percent) }}٪</span></div>
                            <div class="progress" role="progressbar" aria-label="پیشرفت" aria-valuenow="{{ (int) $enrollment->progress_percent }}" aria-valuemin="0" aria-valuemax="100">
                                <div class="progress-bar" data-sc-progress-bar style="width: {{ (int) $enrollment->progress_percent }}%"></div>
                            </div>
                        </div>
                    @endif

                    <div class="sc-cp-actions">
                        <div class="sc-cp-cta">
                            @if($enrollment)
                                @if($scStart)
                                    <a href="#lesson-{{ $scStart->id }}" data-sc-open="{{ $scStart->id }}" class="sc-btn sc-btn-primary"><i class="fa-solid fa-play" aria-hidden="true"></i>{{ $enrollment->last_lesson_id ? 'ادامه‌ی یادگیری' : 'شروع یادگیری' }}</a>
                                @endif
                            @elseif($course->is_free)
                                <form method="POST" action="{{ route('academy.enroll', $course->slug) }}">
                                    @csrf
                                    <button type="submit" class="sc-btn sc-btn-primary"><i class="fa-solid fa-graduation-cap" aria-hidden="true"></i>ثبت‌نام رایگان</button>
                                </form>
                            @elseif($product)
                                @if($inCart)
                                    <a href="{{ route('shop.cart.index') }}" class="sc-btn sc-btn-primary"><i class="fa-solid fa-cart-shopping" aria-hidden="true"></i>در سبد خرید است؛ تکمیل خرید</a>
                                @else
                                    <form method="POST" action="{{ route('academy.buy', $course->slug) }}">
                                        @csrf
                                        <button type="submit" class="sc-btn sc-btn-primary"><i class="fa-solid fa-cart-shopping" aria-hidden="true"></i>خرید دوره</button>
                                    </form>
                                @endif
                            @endif

                            @if(! $enrollment && $scFirstPreview)
                                <a href="#lesson-{{ $scFirstPreview->id }}" data-sc-open="{{ $scFirstPreview->id }}" class="sc-cp-link"><i class="fa-solid fa-circle-play" aria-hidden="true"></i>تماشای جلسه‌های رایگان</a>
                            @elseif($acLessons > 0)
                                <a href="#sc-lessons" class="sc-cp-link"><i class="fa-solid fa-list-ul" aria-hidden="true"></i>مشاهده‌ی سرفصل‌ها</a>
                            @endif
                            @if($acIntroLink)
                                <a href="{{ $acIntroUrl }}" class="sc-cp-link" target="_blank" rel="noopener nofollow"><i class="fa-solid fa-film" aria-hidden="true"></i>ویدیوی معرفی</a>
                            @endif
                        </div>

                        @if(! $enrollment)
                            @if($course->is_free)
                                <div class="sc-cp-price is-free">رایگان</div>
                            @elseif($product)
                                <div class="sc-cp-price">
                                    @if($acOnSale)
                                        <span class="sc-cp-off">{{ $scFa((int) $product->discount_percent) }}٪</span>
                                        <del>{{ number_format((float) $product->compare_price) }}</del>
                                    @endif
                                    <span>{{ \Modules\Academy\Support\CoursePrice::format($product->price) }}</span>
                                </div>
                            @endif
                        @endif
                    </div>

                    @if($enrollment && ! $scStart)
                        <div class="sc-cp-note">جلسه‌های این دوره هنوز منتشر نشده‌اند.</div>
                    @endif
                    @if($enrollment && $enrollment->expires_at)
                        <div class="sc-cp-note">دسترسی تا {{ \App\Support\JalaliDate::format($enrollment->expires_at) }}</div>
                    @endif
                    @if(! $enrollment && ! $course->is_free && ! $product)
                        <div class="sc-cp-note">این دوره الان فروخته نمی‌شود.</div>
                    @endif
                </div>

                @if($acIntroPlayable || $acCover)
                    <div class="sc-cp-hero-media">
                        @if($acIntroPlayable)
                            <video controls preload="none" playsinline src="{{ $acIntroUrl }}"@if($acCover) poster="{{ $acCover }}"@endif aria-label="ویدیوی معرفی {{ $course->title }}"></video>
                        @else
                            <img src="{{ $acCover }}"{!! \App\Support\ResponsiveImage::attrs($course->cover, true, '(max-width: 767px) 100vw, 420px') !!} alt="{{ $course->title }}">
                        @endif
                    </div>
                @endif
            </div>

            <div class="sc-cp-hero-foot">
                <ul class="sc-cp-meta">
                    @if($scInstructor)
                        <li>
                            @if($scInstructor->photoUrl())
                                <img src="{{ $scInstructor->photoUrl() }}" alt="" width="28" height="28" loading="lazy">
                            @else
                                <i class="fa-regular fa-user" aria-hidden="true"></i>
                            @endif
                            <span>مدرس: @if($scInstructorUrl)<a href="{{ $scInstructorUrl }}">{{ $scInstructor->name }}</a>@else{{ $scInstructor->name }}@endif</span>
                        </li>
                    @endif
                    @if($course->category)
                        <li><i class="fa-regular fa-folder" aria-hidden="true"></i><a href="{{ route('academy.category', $course->category->slug) }}">{{ $course->category->name }}</a></li>
                    @endif
                    @if($scPublished)
                        <li><i class="fa-regular fa-calendar" aria-hidden="true"></i>{{ \App\Support\JalaliDate::formatLong($scPublished) }}</li>
                    @endif
                </ul>
                @if(count($scShare) > 0)
                    <div class="sc-cp-share">
                        <span>اشتراک‌گذاری:</span>
                        @foreach($scShare as $scKey)
                            <a href="{{ $scShareMap[$scKey][1] }}" target="_blank" rel="noopener" title="{{ $scShareMap[$scKey][3] }}" aria-label="اشتراک در {{ $scShareMap[$scKey][3] }}"><i class="{{ $scShareMap[$scKey][0] }}" aria-hidden="true"></i></a>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>

        <div class="sc-cp-layout">
            {{-- ═══ ستون اصلی: نوار بخش‌ها، توضیحات، جلسه‌ها ═══ --}}
            <div class="sc-cp-main">
                @if($scAbout)
                    <nav class="sc-cp-card sc-cp-nav" aria-label="بخش‌های صفحه" data-sc-nav>
                        <a href="#sc-about" class="is-active">توضیحات</a>
                        <a href="#sc-lessons">جلسه‌های دوره</a>
                    </nav>

                    <section class="sc-cp-card sc-cp-section" id="sc-about" aria-labelledby="sc-h-about">
                        <h2 class="sc-cp-section-title" id="sc-h-about">توضیحات</h2>
                        {{-- بلند باشد، js/sc-course.js کوتاهش می‌کند و «ادامه‌ی مطلب» را نشان می‌دهد؛ بی‌JS کامل دیده می‌شود --}}
                        <div class="sc-cp-about ar-content" id="sc-about-body" data-sc-clamp>{!! \App\Support\ContentImages::optimize($course->body) !!}</div>
                        <button type="button" class="sc-cp-more" data-sc-more aria-controls="sc-about-body" aria-expanded="false" hidden><span>ادامه‌ی مطلب</span><i class="fa-solid fa-chevron-down" aria-hidden="true"></i></button>
                    </section>
                @endif

                <section class="sc-cp-card sc-cp-section" id="sc-lessons" aria-labelledby="sc-h-lessons" data-sc-lessons data-auth="{{ auth()->check() ? 1 : 0 }}" data-login-url="{{ \Illuminate\Support\Facades\Route::has('login') ? route('login') : '' }}" data-total="{{ $acLessons }}">
                    <div class="sc-cp-section-head">
                        <h2 class="sc-cp-section-title" id="sc-h-lessons">جلسه‌های دوره</h2>
                        @if($acLessons > 0)
                            <span class="sc-cp-section-hint">{{ $scFa($acLessons) }} جلسه@if($acPreviews > 0 && ! $scEnrolled)، {{ $scFa($acPreviews) }} رایگان@endif</span>
                        @endif
                    </div>
                    @if($acLessons === 0)
                        <p class="sc-cp-empty">جلسه‌های این دوره هنوز منتشر نشده‌اند.</p>
                    @endif
                    <div class="sc-chapters">
                        @foreach($scGroups as $scG => $scGroup)
                            {{-- فصل: آکاردئون بسته (مثل چیدمان مرجع)؛ دوره‌ی تک‌فصلی باز. JS با باز کردن یک جلسه، فصلش را هم باز می‌کند. --}}
                            <details class="sc-chapter"@if(count($scGroups) === 1) open @endif>
                                <summary class="sc-chapter-head">
                                    @if($scGroup['section'])
                                        <span class="sc-chapter-label">فصل {{ $scOrdinals[$scG] ?? $scFa($scG + 1) }}</span>
                                        <h3 class="sc-chapter-title">{{ $scGroup['section']->title }}</h3>
                                    @else
                                        <h3 class="sc-chapter-title">{{ count($scGroups) === 1 ? 'جلسه‌ها' : 'جلسه‌های دیگر' }}</h3>
                                    @endif
                                    <span class="sc-chapter-count">{{ $scFa(count($scGroup['lessons'])) }} جلسه</span>
                                    <i class="fa-solid fa-chevron-down sc-chapter-chevron" aria-hidden="true"></i>
                                </summary>
                                <ul class="sc-lessons">
                                    @foreach($scGroup['lessons'] as $scLesson)
                                        @php
                                            $scNum++;
                                            $scOpen = $scEnrolled || $scLesson->is_preview;
                                            $scDone = in_array($scLesson->id, $completed, true);
                                            $scHasText = trim((string) $scLesson->body) !== ''
                                                && ($scLesson->type !== CourseLesson::TYPE_TEXT || $scOpen);
                                            $scHead = ['scLesson' => $scLesson, 'scNum' => $scFa($scNum), 'scDone' => $scDone, 'scBadge' => ! $scEnrolled && $scLesson->is_preview];
                                        @endphp
                                        <li class="sc-lesson{{ $scOpen ? ' is-open' : ' is-locked' }}{{ $scDone ? ' is-done' : '' }}" id="lesson-{{ $scLesson->id }}">
                                            @if($scOpen || $scHasText)
                                                {{-- جلسه‌ی باز: باز کردن همین ردیف ویدیو را همین‌جا پخش می‌کند (js/sc-course.js). جلسه‌ی قفل فقط متنش را دارد. --}}
                                                <details class="sc-lesson-main"@if($scOpen) data-sc-lesson="{{ $scLesson->id }}" data-url="{{ route('academy.learn', [$course->slug, $scLesson->id]) }}"@endif>
                                                    <summary class="sc-lesson-head">
                                                        @include('frontend.partials.sc._lesson_head', $scHead)
                                                        @include('frontend.partials.sc._lesson_state', ['scLesson' => $scLesson, 'scOpen' => $scOpen])
                                                        <i class="fa-solid fa-chevron-down sc-lesson-chevron" aria-hidden="true"></i>
                                                    </summary>
                                                    <div class="sc-lesson-body">
                                                        @if($scOpen)
                                                            <div class="sc-lesson-player" hidden></div>
                                                        @endif
                                                        @if($scHasText)
                                                            <div class="sc-lesson-text">{!! $scLessonText($scLesson, $scOpen) !!}</div>
                                                        @endif
                                                        @if($scOpen)
                                                            <div class="sc-lesson-tools" hidden></div>
                                                        @endif
                                                    </div>
                                                </details>
                                            @else
                                                <div class="sc-lesson-main">
                                                    <div class="sc-lesson-head">
                                                        @include('frontend.partials.sc._lesson_head', $scHead)
                                                        @include('frontend.partials.sc._lesson_state', ['scLesson' => $scLesson, 'scOpen' => false])
                                                    </div>
                                                </div>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            </details>
                        @endforeach
                    </div>
                </section>
            </div>

            {{-- ═══ ستون کنار: مشخصات و مدرس (در موبایل بعد از جلسه‌ها) ═══ --}}
            <aside class="sc-cp-side" aria-label="مشخصات دوره">
                <div class="sc-cp-card sc-cp-stats">
                    <ul class="sc-cp-tiles{{ in_array(count($scTiles), [2, 4], true) ? ' is-2col' : '' }}">
                        @foreach($scTiles as $scTile)
                            <li><i class="{{ $scTile[0] }}" aria-hidden="true"></i><span class="sc-cp-tile-label">{{ $scTile[1] }}</span><span class="sc-cp-tile-value">{{ $scTile[2] }}</span></li>
                        @endforeach
                    </ul>
                </div>

                @if($scInstructor)
                    <div class="sc-cp-card sc-cp-teacher">
                        @if($scInstructor->photoUrl())
                            <img src="{{ $scInstructor->photoUrl() }}" alt="{{ $scInstructor->name }}" width="88" height="88" loading="lazy">
                        @endif
                        <h2 class="sc-cp-teacher-name">{{ $scInstructor->name }}</h2>
                        <div class="sc-cp-teacher-role">{{ $scInstructor->position ?: 'مدرس دوره' }}</div>
                        @if($scInstructor->shortBio() !== '')
                            <p class="sc-cp-teacher-bio">{{ $scInstructor->shortBio() }}</p>
                        @endif
                        @if($scInstructorUrl)
                            <a href="{{ $scInstructorUrl }}" class="sc-btn sc-btn-outline">پروفایل مدرس</a>
                        @endif
                    </div>
                @endif
            </aside>
        </div>
    </div>
</div>
<script defer src="{{ theme_asset('js/sc-course.js') }}"></script>
@endsection
