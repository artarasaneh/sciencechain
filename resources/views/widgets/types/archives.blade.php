@php
    // برای type=archives، `content` دقیقاً همون الگوی content-JSON است.
    //
    // فهرست بایگانی ماهانه بر اساس published_at واقعیِ نوشته‌ها — طبق
    // RULES.md ۱.۱/۴.۵، گروه‌بندی توی PHP بعد از fetch انجام می‌شه (نه با
    // DATE_FORMAT/strftime توی SQL) چون این دو تابع بین MySQL (تولید) و
    // SQLite (تست) دیالکت متفاوت دارن — دقیقاً همون درسی که در ابزارک
    // «ابر برچسب» با having() یاد گرفتیم.
    $ac = json_decode($widget->content ?? '{}', true) ?: [];
    $showAsDropdown = (bool) ($ac['showAsDropdown'] ?? false);
    $showCount = (bool) ($ac['showCount'] ?? false);

    $months = \App\Models\Post::where('status', 'published')
        ->whereNotNull('published_at')
        ->pluck('published_at')
        ->groupBy(fn ($d) => $d->format('Y-m'))
        ->map(fn ($group, $key) => [
            'month' => $key,
            'label' => $group->first()->translatedFormat('F Y'),
            'count' => $group->count(),
        ])
        ->sortKeysDesc()
        ->values();

    $pbcClasses = ['site-footer__widget', 'footer-archives'];
    if ($pbcRemoveContainer ?? false) $pbcClasses[] = 'pbc-widget-bare';
    if ($pbcCenterMobile ?? false) $pbcClasses[] = 'pbc-widget-center-mobile';
    if ($pbcHideMobile ?? false) $pbcClasses[] = 'pbc-widget-hide-mobile';
@endphp
<div class="{{ implode(' ', $pbcClasses) }}" data-widget-id="{{ $widget->id }}" data-widget-type="archives">
    <{{ $pbcTitleTag ?? 'h5' }} class="footer-contacts__title pbc-widget-title h5" @if($pbcHideTitle ?? false) style="display:none" @endif>{{ $widget->title }}</{{ $pbcTitleTag ?? 'h5' }}>

    @if($months->isNotEmpty())
        <div data-widget-content>
            @if($showAsDropdown)
                <select class="pbc-archives-select" onchange="if(this.value) window.location.href=this.value">
                    <option value="">~ انتخاب ماه ~</option>
                    @foreach($months as $m)
                        <option value="{{ route('blog.index', ['month' => $m['month']]) }}">{{ $m['label'] }}@if($showCount) ({{ $m['count'] }})@endif</option>
                    @endforeach
                </select>
            @else
                <ul class="footer-links__list">
                    @foreach($months as $m)
                        <li class="footer-links__item">
                            <a href="{{ route('blog.index', ['month' => $m['month']]) }}" class="footer-links__link">{{ $m['label'] }}@if($showCount) <span class="pbc-archives-count">({{ $m['count'] }})</span>@endif</a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    @endif
</div>
@if(! empty($pbcContainerCss))
    <style>{!! $pbcContainerCss !!}</style>
@endif
