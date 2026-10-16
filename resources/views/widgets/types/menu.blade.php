@php
    $pbcClasses = ['site-footer__widget', 'footer-links'];
    if ($pbcRemoveContainer ?? false) $pbcClasses[] = 'pbc-widget-bare';
    if ($pbcCenterMobile ?? false) $pbcClasses[] = 'pbc-widget-center-mobile';
    if ($pbcHideMobile ?? false) $pbcClasses[] = 'pbc-widget-hide-mobile';
@endphp
<div class="{{ implode(' ', $pbcClasses) }}" data-widget-id="{{ $widget->id }}">
    <{{ $pbcTitleTag ?? 'h5' }} class="footer-links__title pbc-widget-title h5" @if($pbcHideTitle ?? false) style="display:none" @endif>{{ $widget->title }}</{{ $pbcTitleTag ?? 'h5' }}>
    <ul class="footer-links__list" data-widget-content>
        @foreach($widget->items as $item)
            <li class="footer-links__item">
                <a href="{{ $item->url ?? '#' }}"
                   class="footer-links__link"
                   @if($item->target === '_blank') target="_blank" rel="noopener noreferrer" @endif>
                    {{ $item->title }}
                </a>
            </li>
        @endforeach
    </ul>
</div>
@if(! empty($pbcContainerCss))
    <style>{!! $pbcContainerCss !!}</style>
@endif
