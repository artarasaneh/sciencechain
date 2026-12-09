{{-- صفحه‌ی دوره در قالب ساینس‌چین، جای academy::front.course هسته. کنترلر، داده، قانون دسترسی و سئو همان هسته‌اند.
     درخواست صاحب سایت ۲۰۲۶-۱۲-۰۹: «مثل سایت آنلاین، ولی ویدیوها به‌صورت تب نباشد؛ اول ویدیوها و بعد متن توضیحات، و متن
     زیر هر ویدیو آکاردئونی که باز و بسته می‌شود».
     - بالای صفحه نوار تیره با کاور دوره (مثل سایت قبلی): عنوان، خلاصه، مدرس، دسته، تعداد جلسه و دانشجو.
     - ستون کنار: ویدیوی معرفی (یا کاور)، قیمت و دکمه‌ی خرید/ثبت‌نام/ادامه، مشخصات دوره، مدرس. با CSS grid
       (.sc-cp-layout)، بدون تکرار مارک‌آپ: در موبایل کارت خرید درست بعد از نوار بالا می‌آید و مشخصات و مدرس بعد از
       ویدیوها و توضیحات.
     - «ویدیوهای دوره» پیش از «درباره‌ی این دوره» (تصمیم ۲۰۲۶-۱۲-۰۷ هم همین بود). متن هر جلسه در <details>: بدون JS،
       با صفحه‌کلید هم باز می‌شود، و متن بسته هم در HTML هست.
     - دسترسی همان هسته: دکمه‌ی پخش فقط برای جلسه‌ی پیش‌نمایش یا ثبت‌نام‌شده‌ها و به صفحه‌ی پخش (academy.learn) می‌رود که
       خودش دوباره دسترسی را می‌سنجد؛ نشانی ویدیوی هیچ جلسه‌ای در این صفحه نیست (فقط ویدیوی معرفی، که عمومی است و امضا
       می‌شود). متن جلسه‌ی «متنی» خودِ محتواست و فقط به دسترسی‌دار نشان داده می‌شود؛ در متن جلسه‌ی قفل نشانی‌ها پنهان‌اند
       (مثلاً پیوند فایل پروژه).
     - متن جلسه‌ها توضیح ساده‌ی سایت قبلی است، نه HTML (چند تا مثال کد HTML دارند): به‌صورت متن و با حفظ خط‌ها چاپ می‌شود.
     - JSON-LD دوره را کنترلر (CourseSeo) و BreadcrumbList را _title_bar می‌سازند؛ دست نخورده‌اند. --}}
@extends('frontend.layouts.app')

@section('title', $course->title . ' | ' . bs_site_title())

@section('page-content')
@php
    use Modules\Academy\Models\CourseLesson;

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
    $scIcons = [CourseLesson::TYPE_VIDEO => 'fa-film', CourseLesson::TYPE_FILE => 'fa-file-arrow-down', CourseLesson::TYPE_TEXT => 'fa-file-lines'];

    // متن زیر جلسه: متن ساده ⇒ escape، خط‌ها با white-space:pre-line. نشانی‌ها برای دسترسی‌دار پیوند می‌شوند و در جلسه‌ی قفل پنهان.
    $scLessonText = function (CourseLesson $lesson, bool $open): string {
        $text = e(trim(str_replace(["\r\n", "\r"], "\n", (string) $lesson->body)));

        // نقطه/پرانتز/گیومه‌ی بسته‌ی پایان جمله جزو نشانی نیست
        return (string) preg_replace_callback('~https?://[^\s<>"\']+?(?=[.,;:!?)»]*(?:\s|$|&quot;|&#039;))~u', fn ($m) => $open
            ? '<a href="' . $m[0] . '" target="_blank" rel="noopener nofollow">' . $m[0] . '</a>'
            : '(پیوند پس از ثبت‌نام)', $text);
    };
@endphp
@includeIf('frontend.partials._title_bar', ['bsTbTitle' => $course->title, 'bsTbCrumbs' => $crumbs])

<div class="sc-cp">
    {{-- ═══ نوار بالا ═══ --}}
    <section class="sc-cp-hero">
        @if($acCover)
            <div class="sc-cp-hero-bg" style="background-image: url('{{ $acCover }}');" aria-hidden="true"></div>
        @endif
        <div class="container">
            <div class="sc-cp-hero-inner">
                <nav aria-label="breadcrumb" class="sc-cp-crumbs bs-tb-inline">
                    <ol class="breadcrumb mb-0">
                        @foreach($crumbs as $scI => $scCrumb)
                            <li class="breadcrumb-item{{ $scI === count($crumbs) - 1 ? ' active' : '' }}"@if($scI === count($crumbs) - 1) aria-current="page"@endif>
                                @if(! empty($scCrumb[1]))<a href="{{ $scCrumb[1] }}">{{ $scCrumb[0] }}</a>@else{{ $scCrumb[0] }}@endif
                            </li>
                        @endforeach
                    </ol>
                </nav>
                <{{ $acTitleTag }} class="sc-cp-title">{{ $course->title }}</{{ $acTitleTag }}>
                @if(trim((string) $course->excerpt) !== '')
                    <p class="sc-cp-excerpt">{{ trim(strip_tags((string) $course->excerpt)) }}</p>
                @endif
                <ul class="sc-cp-hero-meta">
                    @if($scInstructor)
                        <li>
                            @if($scInstructor->photoUrl())
                                <img src="{{ $scInstructor->photoUrl() }}" alt="" width="32" height="32" loading="lazy">
                            @else
                                <i class="fa-regular fa-user" aria-hidden="true"></i>
                            @endif
                            @if($scInstructorUrl)<a href="{{ $scInstructorUrl }}">{{ $scInstructor->name }}</a>@else{{ $scInstructor->name }}@endif
                        </li>
                    @endif
                    @if($course->category)
                        <li><i class="fa-regular fa-folder" aria-hidden="true"></i><a href="{{ route('academy.category', $course->category->slug) }}">{{ $course->category->name }}</a></li>
                    @endif
                    @if($acLessons > 0)
                        <li><i class="fa-solid fa-film" aria-hidden="true"></i>{{ $scFa($acLessons) }} جلسه</li>
                    @endif
                    @if($students > 0)
                        <li><i class="fa-solid fa-user-graduate" aria-hidden="true"></i>{{ $scFa($students) }} دانشجو</li>
                    @endif
                </ul>
            </div>
        </div>
    </section>

    <div class="container">
        <div class="sc-cp-layout">
            {{-- ═══ کارت خرید (ستون کنار؛ در موبایل بلافاصله بعد از نوار بالا) ═══ --}}
            <div class="sc-cp-buy">
                <div class="sc-cp-box">
                    @if($acIntroPlayable || $acCover)
                        <div class="sc-cp-buy-media">
                            @if($acIntroPlayable)
                                <video controls preload="none" playsinline src="{{ $acIntroUrl }}"@if($acCover) poster="{{ $acCover }}"@endif aria-label="ویدیوی معرفی {{ $course->title }}"></video>
                            @else
                                <img src="{{ $acCover }}"{!! \App\Support\ResponsiveImage::attrs($course->cover, true, '(max-width: 991px) 100vw, 370px') !!} alt="{{ $course->title }}">
                            @endif
                        </div>
                    @endif
                    <div class="sc-cp-buy-body">
                        @if(! $acIntroPlayable && $acIntroUrl !== '')
                            <a href="{{ $acIntroUrl }}" class="sc-cp-intro-link" target="_blank" rel="noopener nofollow"><i class="fa-solid fa-circle-play" aria-hidden="true"></i>ویدیوی معرفی</a>
                        @endif

                        @if($enrollment)
                            <div class="sc-cp-progress">
                                <div class="sc-cp-progress-label"><span>پیشرفت شما</span><span>{{ $scFa((int) $enrollment->progress_percent) }}٪</span></div>
                                <div class="progress" role="progressbar" aria-label="پیشرفت" aria-valuenow="{{ (int) $enrollment->progress_percent }}" aria-valuemin="0" aria-valuemax="100">
                                    <div class="progress-bar" style="width: {{ (int) $enrollment->progress_percent }}%"></div>
                                </div>
                            </div>
                            <a href="{{ route('academy.learn', $course->slug) }}" class="sc-btn sc-btn-primary sc-btn-block">{{ $enrollment->last_lesson_id ? 'ادامه‌ی یادگیری' : 'شروع یادگیری' }}</a>
                            @if($enrollment->expires_at)
                                <div class="sc-cp-note">دسترسی تا {{ \App\Support\JalaliDate::format($enrollment->expires_at) }}</div>
                            @endif
                        @elseif($course->is_free)
                            <div class="sc-cp-price is-free">رایگان</div>
                            <form method="POST" action="{{ route('academy.enroll', $course->slug) }}">
                                @csrf
                                <button type="submit" class="sc-btn sc-btn-primary sc-btn-block">ثبت‌نام رایگان</button>
                            </form>
                        @elseif($product)
                            <div class="sc-cp-price">
                                <span>{{ \Modules\Academy\Support\CoursePrice::format($product->price) }}</span>
                                @if($acOnSale)
                                    <del>{{ number_format((float) $product->compare_price) }}</del>
                                    <span class="sc-cp-off">{{ $scFa((int) $product->discount_percent) }}٪</span>
                                @endif
                            </div>
                            @if($inCart)
                                <a href="{{ route('shop.cart.index') }}" class="sc-btn sc-btn-primary sc-btn-block">در سبد خرید است؛ تکمیل خرید</a>
                            @else
                                <form method="POST" action="{{ route('academy.buy', $course->slug) }}">
                                    @csrf
                                    <button type="submit" class="sc-btn sc-btn-primary sc-btn-block">خرید دوره</button>
                                </form>
                            @endif
                        @else
                            <div class="sc-cp-note">این دوره الان فروخته نمی‌شود.</div>
                        @endif

                        @if(! $enrollment && $acPreviews > 0)
                            <a href="{{ route('academy.learn', $course->slug) }}" class="sc-btn sc-btn-outline sc-btn-block">تماشای جلسه‌های رایگان</a>
                        @endif
                    </div>
                </div>
            </div>

            {{-- ═══ ستون اصلی: اول ویدیوها، بعد توضیحات ═══ --}}
            <div class="sc-cp-main">
                <section class="sc-cp-section" aria-labelledby="sc-h-lessons">
                    <div class="sc-cp-section-head">
                        <h2 class="sc-cp-section-title" id="sc-h-lessons">ویدیوهای دوره</h2>
                        @if($acLessons > 0)
                            <span class="sc-cp-section-hint">{{ $scFa($acLessons) }} جلسه@if($acPreviews > 0 && ! $scEnrolled)، {{ $scFa($acPreviews) }} رایگان@endif</span>
                        @endif
                    </div>
                    @if($acLessons === 0)
                        <p class="sc-cp-empty">ویدیوهای این دوره هنوز منتشر نشده‌اند.</p>
                    @endif
                    @foreach($outline->groups() as $scGroup)
                        <div class="sc-chapter">
                            @if($scGroup['section'])
                                <div class="sc-chapter-head">
                                    <span class="sc-chapter-icon"><i class="fa-solid fa-table-cells-large" aria-hidden="true"></i></span>
                                    <h3 class="sc-chapter-title">{{ $scGroup['section']->title }}</h3>
                                    <span class="sc-chapter-count">{{ $scFa(count($scGroup['lessons'])) }} جلسه</span>
                                </div>
                            @endif
                            <ul class="sc-lessons">
                                @foreach($scGroup['lessons'] as $scLesson)
                                    @php
                                        $scOpen = $scEnrolled || $scLesson->is_preview;
                                        $scDone = in_array($scLesson->id, $completed, true);
                                        $scHasText = trim((string) $scLesson->body) !== ''
                                            && ($scLesson->type !== CourseLesson::TYPE_TEXT || $scOpen);
                                    @endphp
                                    <li class="sc-lesson{{ $scOpen ? ' is-open' : ' is-locked' }}">
                                        @if($scHasText)
                                            <details class="sc-lesson-main">
                                                <summary class="sc-lesson-head">
                                                    @include('frontend.partials.sc._lesson_head', ['scLesson' => $scLesson, 'scIcon' => $scIcons[$scLesson->type] ?? 'fa-film', 'scDone' => $scDone, 'scBadge' => ! $scEnrolled && $scLesson->is_preview])
                                                    <i class="fa-solid fa-chevron-down sc-lesson-chevron" aria-hidden="true"></i>
                                                </summary>
                                                <div class="sc-lesson-text">{!! $scLessonText($scLesson, $scOpen) !!}</div>
                                            </details>
                                        @else
                                            <div class="sc-lesson-main">
                                                <div class="sc-lesson-head">
                                                    @include('frontend.partials.sc._lesson_head', ['scLesson' => $scLesson, 'scIcon' => $scIcons[$scLesson->type] ?? 'fa-film', 'scDone' => $scDone, 'scBadge' => ! $scEnrolled && $scLesson->is_preview])
                                                </div>
                                            </div>
                                        @endif
                                        <div class="sc-lesson-action">
                                            @if($scOpen)
                                                <a href="{{ route('academy.learn', [$course->slug, $scLesson->id]) }}" class="sc-lesson-play" aria-label="{{ $scLesson->type === CourseLesson::TYPE_VIDEO ? 'پخش' : 'مشاهده' }} «{{ $scLesson->title }}»">
                                                    <i class="fa-solid {{ $scLesson->type === CourseLesson::TYPE_VIDEO ? 'fa-play' : 'fa-eye' }}" aria-hidden="true"></i><span>{{ $scLesson->type === CourseLesson::TYPE_VIDEO ? 'پخش' : 'مشاهده' }}</span>
                                                </a>
                                            @else
                                                <span class="sc-lesson-lock" title="پس از ثبت‌نام در دوره"><i class="fa-solid fa-lock" aria-hidden="true"></i><span class="visually-hidden">قفل؛ پس از ثبت‌نام در دوره</span></span>
                                            @endif
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach
                </section>

                @if(trim(strip_tags((string) $course->body)) !== '')
                    <section class="sc-cp-section" aria-labelledby="sc-h-about">
                        <div class="sc-cp-section-head">
                            <h2 class="sc-cp-section-title" id="sc-h-about">درباره‌ی این دوره</h2>
                        </div>
                        <div class="sc-cp-about ar-content">{!! \App\Support\ContentImages::optimize($course->body) !!}</div>
                    </section>
                @endif
            </div>

            {{-- ═══ مشخصات و مدرس (ستون کنار؛ در موبایل بعد از توضیحات) ═══ --}}
            <aside class="sc-cp-side">
                <div class="sc-cp-box sc-cp-specs">
                    <h2 class="sc-cp-box-title">مشخصات دوره</h2>
                    <ul>
                        @if($scDuration)
                            <li><span><i class="fa-regular fa-clock" aria-hidden="true"></i>مدت زمان</span><span>{{ $scDuration }}</span></li>
                        @endif
                        <li><span><i class="fa-solid fa-film" aria-hidden="true"></i>جلسه‌ها</span><span>{{ $acLessons > 0 ? $scFa($acLessons) : 'هنوز منتشر نشده' }}</span></li>
                        @if($students > 0)
                            <li><span><i class="fa-solid fa-user-graduate" aria-hidden="true"></i>دانشجو</span><span>{{ $scFa($students) }}</span></li>
                        @endif
                        @if($course->level)
                            <li><span><i class="fa-solid fa-signal" aria-hidden="true"></i>سطح</span><span>{{ $acLevels[$course->level] ?? $course->level }}</span></li>
                        @endif
                        <li><span><i class="fa-regular fa-calendar-check" aria-hidden="true"></i>دسترسی</span><span>{{ $course->access_days ? $scFa($course->access_days) . ' روز' : 'همیشگی' }}</span></li>
                        @if($scPublished)
                            <li><span><i class="fa-regular fa-calendar" aria-hidden="true"></i>تاریخ انتشار</span><span>{{ \App\Support\JalaliDate::formatLong($scPublished) }}</span></li>
                        @endif
                        @if($course->category)
                            <li><span><i class="fa-regular fa-folder" aria-hidden="true"></i>دسته</span><a href="{{ route('academy.category', $course->category->slug) }}">{{ $course->category->name }}</a></li>
                        @endif
                    </ul>
                </div>

                @if($scInstructor)
                    <div class="sc-cp-box sc-cp-teacher">
                        @if($scInstructor->photoUrl())
                            <img src="{{ $scInstructor->photoUrl() }}" alt="{{ $scInstructor->name }}" width="96" height="96" loading="lazy">
                        @endif
                        <h2 class="sc-cp-teacher-name">{{ $scInstructor->name }}</h2>
                        @if($scInstructor->position)
                            <div class="sc-cp-teacher-role">{{ $scInstructor->position }}</div>
                        @endif
                        @if(trim(strip_tags((string) $scInstructor->short_bio)) !== '')
                            <p class="sc-cp-teacher-bio">{{ trim(strip_tags((string) $scInstructor->short_bio)) }}</p>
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
@endsection
