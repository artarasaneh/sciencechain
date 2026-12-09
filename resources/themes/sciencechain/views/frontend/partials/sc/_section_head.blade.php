{{-- سرتیتر یک بخش صفحه‌ی اول: عنوان، زیرعنوان «#…» و دکمه‌ی «مشاهده همه». ورودی: $scTitle، $scHint، $scMoreUrl (اختیاری)،
     $scMoreLabel (اختیاری)، $scHeadingId (اختیاری، برای aria-labelledby). --}}
<div class="sc-section-head">
    <div>
        <h2 class="sc-section-title" @isset($scHeadingId) id="{{ $scHeadingId }}" @endisset>{{ $scTitle }}</h2>
        @if(!empty($scHint))
            <p class="sc-section-hint">{{ $scHint }}</p>
        @endif
    </div>
    @if(!empty($scMoreUrl))
        <a href="{{ $scMoreUrl }}" class="sc-btn sc-btn-outline">{{ $scMoreLabel ?? 'مشاهده همه' }}</a>
    @endif
</div>
