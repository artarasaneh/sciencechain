{{-- سرِ ردیف یک جلسه در «جلسه‌های دوره»ی صفحه‌ی دوره (vendor/academy/front/course): شماره، عنوان، نشان‌ها و نوع جلسه.
     ورودی‌ها: $scLesson، $scNum (شماره‌ی جلسه در کل دوره، با رقم فارسی)، $scDone (جلسه تمام شده)، $scBadge (نشان «رایگان»
     برای پیش‌نمایش). مدت هر جلسه در داده‌ی آکادمی نیست؛ پس به‌جای مدت، نوع جلسه (ویدیو/متن/فایل) می‌آید. --}}
@php
    $scType = [
        \Modules\Academy\Models\CourseLesson::TYPE_VIDEO => ['fa-solid fa-film', 'ویدیو'],
        \Modules\Academy\Models\CourseLesson::TYPE_TEXT => ['fa-regular fa-file-lines', 'متن'],
        \Modules\Academy\Models\CourseLesson::TYPE_FILE => ['fa-solid fa-file-arrow-down', 'فایل'],
    ][$scLesson->type] ?? ['fa-solid fa-film', 'ویدیو'];
@endphp
<span class="sc-lesson-num">{{ $scNum }}</span>
<span class="sc-lesson-title">{{ $scLesson->title }}</span>
@if($scDone)
    <span class="sc-lesson-done" title="تمام شده"><i class="fa-solid fa-circle-check" aria-hidden="true"></i><span class="visually-hidden">تمام شده</span></span>
@elseif($scBadge)
    <span class="sc-lesson-badge">رایگان</span>
@endif
<span class="sc-lesson-type"><i class="{{ $scType[0] }}" aria-hidden="true"></i><span>{{ $scType[1] }}</span></span>
