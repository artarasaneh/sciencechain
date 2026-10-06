{{-- ستون «نوار کناری» صفحات وبلاگ — ابزارک‌های ناحیه‌ی «سایدبار» (مدیریت از پنل «ابزارک‌ها»). ورودی: $bsSbClass، $bsSbSide (right|left) --}}
@php
    try {
        $bsSbWidgets = app(\App\Services\WidgetManager::class)->getZone('sidebar');
    } catch (\Throwable $e) {
        $bsSbWidgets = collect();
    }
@endphp
<aside class="{{ $bsSbClass }} bs-sbl-col bs-sbl-{{ $bsSbSide }}" data-sbl-side="{{ $bsSbSide }}">
    {{-- «سرعت و عملکرد ‹ Cache Widgets» (App\Support\WidgetCache) --}}
    {!! \App\Support\WidgetCache::render('zone:sidebar:list', $bsSbWidgets, fn () => view('widgets.list', ['widgets' => $bsSbWidgets])->render()) !!}
</aside>
