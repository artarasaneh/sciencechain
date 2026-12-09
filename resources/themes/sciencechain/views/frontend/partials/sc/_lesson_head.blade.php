{{-- سرِ ردیف یک جلسه در «ویدیوهای دوره»ی صفحه‌ی دوره (vendor/academy/front/course): آیکون، عنوان و نشان‌ها.
     ورودی‌ها: $scLesson، $scIcon (کلاس Font Awesome)، $scDone (جلسه تمام شده)، $scBadge (نشان «رایگان» برای پیش‌نمایش). --}}
<span class="sc-lesson-icon"><i class="fa-solid {{ $scIcon }}" aria-hidden="true"></i></span>
<span class="sc-lesson-title">{{ $scLesson->title }}</span>
@if($scDone)
    <span class="sc-lesson-done" title="تمام شده"><i class="fa-solid fa-circle-check" aria-hidden="true"></i><span class="visually-hidden">تمام شده</span></span>
@elseif($scBadge)
    <span class="sc-lesson-badge">رایگان</span>
@endif
