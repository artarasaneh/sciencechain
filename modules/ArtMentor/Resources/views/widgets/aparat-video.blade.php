{{--
    ویجت «ویدیوی آپارات» (aparat-video) — ۲۰۲۶-۱۱-۲۴ (قانون ۴.۷: فایل مستقل).
    ورودی «لینک یا کد آپارات» هر شکلی را می‌پذیرد (آدرس صفحه‌ی ویدیو، کد امبد اسکریپتی/iframe، یا فقط شناسه) و
    همیشه پخش‌کننده‌ی iframe رسمی آپارات ساخته می‌شود — App\Support\AparatEmbed (همان که امبدهای قدیمی محتوا را تبدیل می‌کند).
    بدون شناسه‌ی معتبر روی سایت هیچ چیزی چاپ نمی‌شود (نه جعبه‌ی خالی).
--}}
@php
    $apHash = \App\Support\AparatEmbed::hash((string) ($content['url'] ?? ''));
    $apMax = (int) ($content['maxWidth'] ?? 0);
@endphp
@if($apHash !== null)
    <div class="pb-aparat-wrap" style="width:100%;{{ $apMax > 0 ? 'max-width:' . $apMax . 'px;margin-inline:auto;' : '' }}">
        {!! \App\Support\AparatEmbed::iframe($apHash, (string) ($content['title'] ?? ''), (bool) ($content['showTitle'] ?? true)) !!}
    </div>
@endif
