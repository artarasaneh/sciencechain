{{-- نشان کنار سرِ ردیف جلسه در صفحه‌ی دوره (vendor/academy/front/course): «پخش/مشاهده» برای جلسه‌ی باز، قفل برای بقیه.
     فقط نشان است، نه دکمه: کل سرِ ردیف (summary) جلسه را باز و همین‌جا پخش می‌کند. ورودی‌ها: $scLesson، $scOpen. --}}
@if($scOpen)
    <span class="sc-lesson-play"><i aria-hidden="true" class="fa-solid {{ $scLesson->type === \Modules\Academy\Models\CourseLesson::TYPE_VIDEO ? 'fa-play' : 'fa-eye' }}"></i><span>{{ $scLesson->type === \Modules\Academy\Models\CourseLesson::TYPE_VIDEO ? 'پخش' : 'مشاهده' }}</span></span>
@else
    <span class="sc-lesson-lock" title="پس از ثبت‌نام در دوره"><i class="fa-solid fa-lock" aria-hidden="true"></i><span class="visually-hidden">قفل؛ پس از ثبت‌نام در دوره</span></span>
@endif
