{{-- ستون «نوار کناری» صفحات وبلاگ — ابزارک‌های ناحیه‌ی «سایدبار» (مدیریت از پنل «ابزارک‌ها»). ورودی: $bsSbClass، $bsSbSide (right|left)
     🐛 رفع‌شده ۲۰۲۶-۱۰-۱۹: این partial از دو طرف (راست/چپ) بدون قید include می‌شد؛ طرفی که `bs_sidebar_classes()`
     بی‌اثرش کرده (کلاس `d-none`، مثلاً حالت «راست»/«چپ»/«بدون نوار کناری») هم‌چنان همون ابزارک‌ها رو واقعی رندر
     می‌کرد — نتیجه: id تکراری در DOM (هر ابزارک دو بار، یکی پنهان با d-none) + یک WidgetManager::getZone/
     WidgetCache::render اضافه و بی‌فایده در هر بار بار شدن صفحه. حالا فقط طرفی که واقعاً نمایان است
     (`$bsSbClass !== 'd-none'`) ابزارک‌ها رو می‌خونه/رندر می‌کنه. --}}
<aside class="{{ $bsSbClass }} bs-sbl-col bs-sbl-{{ $bsSbSide }}" data-sbl-side="{{ $bsSbSide }}">
@if($bsSbClass !== 'd-none')
    @php
        try {
            $bsSbWidgets = app(\App\Services\WidgetManager::class)->getZone('sidebar');
        } catch (\Throwable $e) {
            $bsSbWidgets = collect();
        }
    @endphp
    {{-- «سرعت و عملکرد ‹ Cache Widgets» (App\Support\WidgetCache) --}}
    {{-- تگ عنوان = «عمومی ‹ برچسب‌های سئو و عنوان ‹ عنوان ابزارک‌ها» (در کلید کش هم، تا تغییرش کش را دور بزند) --}}
    @php $bsSbTitleTag = \App\Support\SeoLabels::widgetTitleTag('sidebar'); @endphp
    {!! \App\Support\WidgetCache::render('zone:sidebar:list:' . $bsSbTitleTag, $bsSbWidgets, fn () => view('widgets.list', ['widgets' => $bsSbWidgets, 'pbcTitleTag' => $bsSbTitleTag])->render()) !!}
@endif
</aside>
