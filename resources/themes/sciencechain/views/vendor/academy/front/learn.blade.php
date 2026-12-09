{{-- جای academy::front.learn هسته در قالب ساینس‌چین: صفحه‌ی جداگانه‌ی پخش جلسه دیگر نیست.
     درخواست صاحب سایت ۲۰۲۶-۱۲-۰۹: «هر فایلی که کلیک می‌شود و قرار است پخش شود در همان صفحه‌ی اصلی دوره پخش شود و به
     لینک جدیدی نرود». پخش‌کننده در خود صفحه‌ی دوره است (vendor/academy/front/course + js/sc-course.js).
     کنترلر هسته (LearnController::show) دست نخورده و همچنان همه‌ی سنجش‌ها را می‌کند: مهمان روی جلسه‌ی قفل ⇐ ورود،
     کاربر بی‌ثبت‌نام ⇐ صفحه‌ی دوره، و نشانی فایل را همان لحظه امضا می‌کند. این ویو فقط شکل پاسخ را عوض می‌کند:
     - درخواست اسکریپت صفحه‌ی دوره (X-Requested-With: XMLHttpRequest): JSON کوچک با نشانی امضاشده و جای پخش. کش صفحه‌ی
       مهمان درخواست ajax را کش نمی‌کند، پس نشانی امضاشده هر بار تازه است و در HTML صفحه‌ی دوره نمی‌ماند.
     - باز کردن مستقیم آدرس (پیوند «دوره‌های من»، «ادامه‌ی یادگیری»، نشانک): ریدایرکت ۳۰۲ به همان جلسه در صفحه‌ی دوره
       (#lesson-{id})؛ اسکریپت آن‌جا جلسه را باز می‌کند. این ریدایرکت از داخل ویو است چون کنترلر مال هسته است؛ جای
       درستش LearnController در Arta-CMS است و وقتی آن‌جا آمد این فایل باید حذف شود. --}}
@php
    $scCourseUrl = route('academy.course', $course->slug) . '#lesson-' . $lesson->id;

    if (! request()->ajax()) {
        abort(redirect()->to($scCourseUrl));
    }

    $scEnrolled = $enrollment !== null;
    $scData = [
        'id'          => $lesson->id,
        'type'        => $lesson->type,
        'src'         => $mediaUrl,
        'playable'    => (bool) $playable,
        'position'    => (int) $position,
        'done'        => in_array($lesson->id, $completed, true),
        'saveUrl'     => $scEnrolled ? route('academy.lesson.position', [$course->slug, $lesson->id]) : null,
        'completeUrl' => $scEnrolled ? route('academy.lesson.complete', [$course->slug, $lesson->id]) : null,
        'next'        => $next !== null && ($scEnrolled || $next->is_preview) ? $next->id : null,
    ];
@endphp
{!! json_encode($scData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}
