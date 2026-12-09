{{-- کارت دوره‌ی صفحه‌ی اول، به شکل کارت سایت قبلی (Rocket LMS). ورودی: $course با category، instructor و
     (وقتی فروشگاه فعال است) product. جلسه‌ی «پیشرفت» روی تصویر کارت قبلی داده‌ای نداشت و این‌جا نیست. --}}
@php
    $scCourseUrl = route('academy.course', $course->slug);
    $scProduct = ! $course->is_free && $course->relationLoaded('product') ? $course->product : null;
    $scOnSale = $scProduct !== null && (int) $scProduct->compare_price > (int) $scProduct->price;
    $scInstructor = $course->instructor;
    $scInstructorUrl = $scInstructor && $scInstructor->status === 'published' && $scInstructor->slug && \Illuminate\Support\Facades\Route::has('teams.show')
        ? route('teams.show', $scInstructor->slug) : null;
    $scMinutes = (int) $course->duration_minutes;
    $scDate = $course->published_at ?? $course->created_at;
@endphp
<article class="sc-course-card">
    <div class="sc-course-media">
        <span class="sc-badge">دوره</span>
        @if($scOnSale)
            <span class="sc-badge sc-badge-sale">{{ (int) $scProduct->discount_percent }}٪ تخفیف</span>
        @endif
        <a href="{{ $scCourseUrl }}" tabindex="-1" aria-hidden="true">
            @if($course->cover)
                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($course->cover) }}"{!! \App\Support\ResponsiveImage::attrs($course->cover, false, \App\Support\ResponsiveImage::SIZES_CARD) !!} alt="{{ $course->title }}">
            @else
                <span class="sc-course-noimg"><i class="fa-solid fa-graduation-cap" aria-hidden="true"></i></span>
            @endif
        </a>
    </div>
    <div class="sc-course-body">
        @if($scInstructor)
            <div class="sc-course-instructor">
                <span class="sc-avatar">
                    @if($scInstructor->photoUrl())
                        <img src="{{ $scInstructor->photoUrl() }}" alt="" width="40" height="40" loading="lazy">
                    @else
                        {{ mb_substr($scInstructor->name, 0, 1) }}
                    @endif
                </span>
                @if($scInstructorUrl)
                    <a href="{{ $scInstructorUrl }}">{{ $scInstructor->name }}</a>
                @else
                    <span>{{ $scInstructor->name }}</span>
                @endif
            </div>
        @endif
        <a href="{{ $scCourseUrl }}" class="sc-course-title-link">
            <h3 class="sc-course-title">{{ $course->title }}</h3>
        </a>
        @if($course->category)
            <span class="sc-course-cat">در <a href="{{ route('academy.category', $course->category->slug) }}">{{ $course->category->name }}</a></span>
        @endif
        <div class="sc-course-meta">
            @if($scMinutes > 0)
                <span><i class="fa-regular fa-clock" aria-hidden="true"></i>{{ \App\Support\JalaliDate::faDigits(intdiv($scMinutes, 60) . ':' . str_pad((string) ($scMinutes % 60), 2, '0', STR_PAD_LEFT)) }} ساعت</span>
                <span class="sc-course-meta-sep" aria-hidden="true"></span>
            @endif
            @if($scDate)
                <span><i class="fa-regular fa-calendar" aria-hidden="true"></i>{{ \App\Support\JalaliDate::formatLong($scDate) }}</span>
            @endif
        </div>
        <div class="sc-course-price">
            @if($course->is_free)
                <span class="sc-price">رایگان</span>
            @elseif($scProduct)
                <span class="sc-price">{{ \Modules\Academy\Support\CoursePrice::format($scProduct->price) }}</span>
                @if($scOnSale)
                    <span class="sc-price-old">{{ number_format((float) $scProduct->compare_price) }}</span>
                @endif
            @endif
        </div>
    </div>
</article>
