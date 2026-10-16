@php
    // type=product-attribute-filter — content-JSON: attribute (شناسه‌ی ویژگی واقعی)،
    // display (list|dropdown)، queryType (and|or). منطق در
    // App\Support\WidgetAttributeFilter (RULES.md ۴.۵: ویژگی ناموجود ⇒ هیچ‌چیز).
    $paf = json_decode($widget->content ?? '{}', true) ?: [];
    $af = \App\Support\WidgetAttributeFilter::build($paf);

    $pbcClasses = ['site-footer__widget', 'footer-product-attribute-filter'];
    if ($pbcRemoveContainer ?? false) $pbcClasses[] = 'pbc-widget-bare';
    if ($pbcCenterMobile ?? false) $pbcClasses[] = 'pbc-widget-center-mobile';
    if ($pbcHideMobile ?? false) $pbcClasses[] = 'pbc-widget-hide-mobile';
@endphp
<div class="{{ implode(' ', $pbcClasses) }}" data-widget-id="{{ $widget->id }}" data-widget-type="product-attribute-filter">
    <{{ $pbcTitleTag ?? 'h5' }} class="footer-contacts__title pbc-widget-title h5" @if($pbcHideTitle ?? false) style="display:none" @endif>{{ $widget->title }}</{{ $pbcTitleTag ?? 'h5' }}>

    @if($af && ! empty($af['items']))
        @if($af['display'] === 'dropdown')
            {{-- select بومی (تم فعال select2 نداره)؛ انتخاب = رفتن به URL فیلترشده --}}
            <select class="form-select form-select-sm" data-widget-content aria-label="{{ $af['name'] }}"
                    onchange="if (this.value) window.location.href = this.value">
                <option value="{{ $af['anyUrl'] }}">هر {{ $af['name'] }}</option>
                @foreach($af['items'] as $item)
                    <option value="{{ $item['url'] }}" @selected($item['active'])>{{ $item['label'] }} ({{ $item['count'] }})</option>
                @endforeach
            </select>
        @else
            {{-- مارک‌آپ عیناً «فیلتر محصولات بر اساس امتیاز» (footer-links__*)؛ مقدار
                 فعال پررنگ و کلیک دوباره‌اش = برداشتن همون مقدار. --}}
            <ul class="footer-links__list" data-widget-content>
                @foreach($af['items'] as $item)
                    <li class="footer-links__item">
                        <a href="{{ $item['url'] }}" class="footer-links__link{{ $item['active'] ? ' fw-bold text-primary' : '' }}" rel="nofollow">
                            <span>{{ $item['label'] }} ({{ $item['count'] }})</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    @endif
</div>
@if(! empty($pbcContainerCss))
    <style>{!! $pbcContainerCss !!}</style>
@endif
