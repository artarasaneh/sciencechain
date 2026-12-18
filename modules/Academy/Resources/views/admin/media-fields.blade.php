@php
    $existingUrl = $media['url'] ?? null;
    $externalUrl = is_string($existingUrl) && preg_match('~^https?://~i', $existingUrl) ? $existingUrl : null;
    $hasMedia = \Modules\Academy\Support\CourseMedia::isUploaded($media) || ($existingUrl && $existingUrl !== '#');
@endphp
<div data-academy-media class="space-y-3">
    @include('academy::admin.field', [
        'name' => $prefix.'_source', 'label' => $sourceLabel, 'value' => 'keep',
        'options' => ['keep' => $hasMedia ? 'حفظ منبع فعلی' : 'انتخاب نشده', 'upload' => 'آپلود ویدیو', 'external' => 'لینک خارجی', 'none' => 'بدون رسانه'],
    ])
    @if($hasMedia)
        <div data-academy-current>
            @if($externalUrl)
                <p dir="ltr" class="small text-break text-secondary">{{ $externalUrl }}</p>
            @else
                <p class="small text-secondary">{{ \Modules\Academy\Support\CourseMedia::isUploaded($media) ? 'ویدیو آپلود شده است.' : 'رسانهٔ فعلی ذخیره شده است.' }}</p>
            @endif
        </div>
    @endif
    <div data-academy-source="external">
        @include('academy::admin.field', [
            'name' => $prefix.'_url', 'label' => $urlLabel, 'value' => $externalUrl, 'type' => 'url', 'dir' => 'ltr',
        ])
    </div>
    <div data-academy-source="upload">
        @include('academy::admin.field', [
            'name' => $prefix.'_file', 'label' => 'فایل ویدیو', 'value' => null, 'type' => 'file',
            'accept' => 'video/mp4,video/webm,.mp4,.webm',
            'hint' => 'MP4 یا WebM، حداکثر '.\Modules\Academy\Support\CourseMedia::videoLimitMb().' مگابایت',
        ])
    </div>
</div>
