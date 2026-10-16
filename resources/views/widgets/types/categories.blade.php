@php
    // برای type=categories، `content` دقیقاً همون الگوی content-JSON است
    // (showAsDropdown/showCount/showHierarchy). فهرست واقعی از
    // App\Support\WidgetCategories (همون Category که ابزارک «ابر برچسب»
    // هم برای taxonomy=category ازش استفاده می‌کنه؛ توضیح کامل Honest Gap
    // و منطق سلسله‌مراتب در همون فایل).
    $cc = json_decode($widget->content ?? '{}', true) ?: [];
    $showAsDropdown = (bool) ($cc['showAsDropdown'] ?? false);
    $showCount = (bool) ($cc['showCount'] ?? false);
    $showHierarchy = (bool) ($cc['showHierarchy'] ?? false);

    $categories = \App\Support\WidgetCategories::build($showHierarchy);

    $pbcClasses = ['site-footer__widget', 'footer-categories'];
    if ($pbcRemoveContainer ?? false) $pbcClasses[] = 'pbc-widget-bare';
    if ($pbcCenterMobile ?? false) $pbcClasses[] = 'pbc-widget-center-mobile';
    if ($pbcHideMobile ?? false) $pbcClasses[] = 'pbc-widget-hide-mobile';
@endphp
<div class="{{ implode(' ', $pbcClasses) }}" data-widget-id="{{ $widget->id }}" data-widget-type="categories">
    <{{ $pbcTitleTag ?? 'h5' }} class="footer-contacts__title pbc-widget-title h5" @if($pbcHideTitle ?? false) style="display:none" @endif>{{ $widget->title }}</{{ $pbcTitleTag ?? 'h5' }}>

    @if($categories->isNotEmpty())
        <div data-widget-content>
            @if($showAsDropdown)
                <select class="pbc-archives-select" onchange="if(this.value) window.location.href=this.value">
                    <option value="">~ انتخاب دسته ~</option>
                    @foreach($categories as $cat)
                        <option value="{{ route('category.show', $cat['slug']) }}">{{ str_repeat('— ', $cat['depth']) }}{{ $cat['name'] }}@if($showCount) ({{ $cat['count'] }})@endif</option>
                    @endforeach
                </select>
            @else
                <ul class="footer-links__list">
                    @foreach($categories as $cat)
                        <li class="footer-links__item" @if($cat['depth'] > 0) style="margin-right:{{ $cat['depth'] * 14 }}px" @endif>
                            <a href="{{ route('category.show', $cat['slug']) }}" class="footer-links__link">{{ $cat['name'] }}@if($showCount) <span class="pbc-archives-count">({{ $cat['count'] }})</span>@endif</a>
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
