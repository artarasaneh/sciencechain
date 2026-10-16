@php
    // برای type=pages، `content` دقیقاً همون الگوی content-JSON است.
    //
    // فهرست واقعی برگه‌های منتشرشده (App\Models\Page::published())، با
    // «چینش بر اساس» (عنوان/ترتیب نمایش واقعیِ order_column/شناسه) و
    // «استثناها» (شناسهٔ برگه‌ها، جدا شده با کاما — نادیده گرفته می‌شن).
    $pc = json_decode($widget->content ?? '{}', true) ?: [];
    $orderBy = $pc['orderBy'] ?? 'title';
    $excludeIds = collect(explode(',', (string) ($pc['exclude'] ?? '')))
        ->map(fn ($v) => trim($v))
        ->filter(fn ($v) => $v !== '' && ctype_digit($v))
        ->map(fn ($v) => (int) $v)
        ->values();

    $pagesQuery = \App\Models\Page::published();
    if ($excludeIds->isNotEmpty()) {
        $pagesQuery->whereNotIn('id', $excludeIds);
    }
    $pages = match ($orderBy) {
        'menu_order' => $pagesQuery->orderBy('order_column')->get(),
        'id'         => $pagesQuery->orderBy('id')->get(),
        default      => $pagesQuery->orderBy('title')->get(),
    };

    $pbcClasses = ['site-footer__widget', 'footer-pages'];
    if ($pbcRemoveContainer ?? false) $pbcClasses[] = 'pbc-widget-bare';
    if ($pbcCenterMobile ?? false) $pbcClasses[] = 'pbc-widget-center-mobile';
    if ($pbcHideMobile ?? false) $pbcClasses[] = 'pbc-widget-hide-mobile';
@endphp
<div class="{{ implode(' ', $pbcClasses) }}" data-widget-id="{{ $widget->id }}" data-widget-type="pages">
    <{{ $pbcTitleTag ?? 'h5' }} class="footer-contacts__title pbc-widget-title h5" @if($pbcHideTitle ?? false) style="display:none" @endif>{{ $widget->title }}</{{ $pbcTitleTag ?? 'h5' }}>

    @if($pages->isNotEmpty())
        <ul class="footer-links__list" data-widget-content>
            @foreach($pages as $page)
                <li class="footer-links__item">
                    <a href="{{ route('page.show', $page->slug) }}" class="footer-links__link">{{ $page->title }}</a>
                </li>
            @endforeach
        </ul>
    @endif
</div>
@if(! empty($pbcContainerCss))
    <style>{!! $pbcContainerCss !!}</style>
@endif
