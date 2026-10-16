@php
    // برای type=product_categories، `content` دقیقاً همون الگوی
    // content-JSON است. فهرست واقعی از App\Support\WidgetProductCategories
    // (همون ProductCategory که ابزارک «ابر برچسب» هم برای
    // taxonomy=product_category ازش استفاده می‌کنه؛ توضیح کامل منطق
    // hideEmpty/hierarchy/maxDepth/currentChildrenOnly در همون فایل).
    $pcc = json_decode($widget->content ?? '{}', true) ?: [];

    $productCategories = \App\Support\WidgetProductCategories::build([
        'sortBy' => $pcc['sortBy'] ?? 'name',
        'hierarchy' => (bool) ($pcc['showHierarchy'] ?? false),
        'hideEmpty' => (bool) ($pcc['hideEmpty'] ?? false),
        'currentChildrenOnly' => (bool) ($pcc['showCurrentChildrenOnly'] ?? false),
        'maxDepth' => (int) ($pcc['maxDepth'] ?? 0),
    ]);
    $showAsDropdown = (bool) ($pcc['showAsDropdown'] ?? false);
    $showCount = (bool) ($pcc['showCount'] ?? false);

    $pbcClasses = ['site-footer__widget', 'footer-product-categories'];
    if ($pbcRemoveContainer ?? false) $pbcClasses[] = 'pbc-widget-bare';
    if ($pbcCenterMobile ?? false) $pbcClasses[] = 'pbc-widget-center-mobile';
    if ($pbcHideMobile ?? false) $pbcClasses[] = 'pbc-widget-hide-mobile';
@endphp
<div class="{{ implode(' ', $pbcClasses) }}" data-widget-id="{{ $widget->id }}" data-widget-type="product_categories">
    <{{ $pbcTitleTag ?? 'h5' }} class="footer-contacts__title pbc-widget-title h5" @if($pbcHideTitle ?? false) style="display:none" @endif>{{ $widget->title }}</{{ $pbcTitleTag ?? 'h5' }}>

    @if($productCategories->isNotEmpty())
        <div data-widget-content>
            @if($showAsDropdown)
                <select class="pbc-archives-select" onchange="if(this.value) window.location.href=this.value">
                    <option value="">~ انتخاب دسته ~</option>
                    @foreach($productCategories as $cat)
                        <option value="{{ route('shop.category', $cat['slug']) }}">{{ str_repeat('— ', $cat['depth']) }}{{ $cat['name'] }}@if($showCount) ({{ $cat['count'] }})@endif</option>
                    @endforeach
                </select>
            @else
                <ul class="footer-links__list">
                    @foreach($productCategories as $cat)
                        <li class="footer-links__item" @if($cat['depth'] > 0) style="margin-right:{{ $cat['depth'] * 14 }}px" @endif>
                            <a href="{{ route('shop.category', $cat['slug']) }}" class="footer-links__link">{{ $cat['name'] }}@if($showCount) <span class="pbc-archives-count">({{ $cat['count'] }})</span>@endif</a>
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
