@php
    // برای type=gallery، `content` دقیقاً همون الگوی content-JSON است.
    // برخلاف اکثر ابزارک‌های این خانواده، این‌بار دیتای اصلی (تصاویر/
    // آیتم‌ها) کاملاً داخل خودِ ویجت ذخیره می‌شه (نه وابسته به مدل واقعیِ
    // دیگه‌ای مثل Post/Menu) — پس رندر واقعی هر ۶ طرح‌بندی + هر دو نوع
    // (تصویر/قابل‌لینک) کامل پیاده‌سازی شده، بدون هیچ «هانست گپ»ی.
    $g = json_decode($widget->content ?? '{}', true) ?: [];
    $type = ($g['type'] ?? 'image') === 'linkable' ? 'linkable' : 'image';
    $images = is_array($g['images'] ?? null) ? $g['images'] : [];
    $items = is_array($g['items'] ?? null) ? $g['items'] : [];
    $layout = in_array($g['layout'] ?? '', ['grid', 'masonry', 'mosaic', 'justified', 'mosaic-alt', 'carousel']) ? $g['layout'] : 'grid';
    $hoverEffect = ($g['hoverEffect'] ?? 'none') === 'icon' ? 'icon' : 'none';
    $slidesToShow = max(1, (int) ($g['slidesToShow'] ?? 1));
    $imagesGap = (int) ($g['imagesGap'] ?? 10);
    $icon = $g['icon'] ?? '';
    $mobileTwoCol = (bool) ($g['mobileTwoCol'] ?? false);

    // نرمال‌سازی به یک لیست یکنواخت {image,link,title} — فارغ از نوع،
    // تا رندرر پایین فقط یک مسیر داشته باشه.
    $entries = $type === 'linkable'
        ? collect($items)->filter(fn ($it) => ! empty($it['image']))->values()
        : collect($images)->filter()->map(fn ($url) => ['image' => $url, 'link' => '', 'title' => ''])->values();

    $pbcClasses = [
        'site-footer__widget', 'footer-gallery', 'pbc-gallery-' . $layout,
        $mobileTwoCol ? 'pbc-gallery-mobile-2col' : '',
    ];
    if ($pbcRemoveContainer ?? false) $pbcClasses[] = 'pbc-widget-bare';
    if ($pbcCenterMobile ?? false) $pbcClasses[] = 'pbc-widget-center-mobile';
    if ($pbcHideMobile ?? false) $pbcClasses[] = 'pbc-widget-hide-mobile';
    $pbcClasses = array_values(array_filter($pbcClasses));
@endphp
<div class="{{ implode(' ', $pbcClasses) }}" data-widget-id="{{ $widget->id }}" data-widget-type="gallery">
    <{{ $pbcTitleTag ?? 'h5' }} class="footer-contacts__title pbc-widget-title h5" @if($pbcHideTitle ?? false) style="display:none" @endif>{{ $widget->title }}</{{ $pbcTitleTag ?? 'h5' }}>

    <div data-widget-content>
        @if($entries->isNotEmpty())
            @php
                $itemMarkup = function ($entry) use ($hoverEffect, $icon) {
                    $img = '<img src="' . e($entry['image']) . '" alt="' . e($entry['title'] ?? '') . '" loading="lazy">';
                    $overlay = '<span class="pbc-gallery-overlay">'
                        . ($hoverEffect === 'icon' && $icon ? '<span class="pbc-gallery-icon"><i class="' . e($icon) . '"></i></span>' : '')
                        . '</span>';
                    $inner = $img . $overlay;
                    return ! empty($entry['link'])
                        ? '<a href="' . e($entry['link']) . '" class="pbc-gallery-item">' . $inner . '</a>'
                        : '<div class="pbc-gallery-item">' . $inner . '</div>';
                };
            @endphp
            @if($layout === 'carousel')
                <div class="pbc-gallery-carousel-wrap" data-gc-slides="{{ $slidesToShow }}">
                    <button type="button" class="pbc-gallery-prev" data-gc-prev aria-label="قبلی"><i class="fa-solid fa-chevron-right"></i></button>
                    <div class="pbc-gallery-viewport">
                        <div class="pbc-gallery-track" style="gap:{{ $imagesGap }}px" data-gc-track>
                            @foreach($entries as $entry)
                                <div style="flex:0 0 calc({{ 100 / $slidesToShow }}% - {{ $imagesGap }}px)">
                                    {!! $itemMarkup($entry) !!}
                                </div>
                            @endforeach
                        </div>
                    </div>
                    <button type="button" class="pbc-gallery-next" data-gc-next aria-label="بعدی"><i class="fa-solid fa-chevron-left"></i></button>
                    <div class="pbc-gallery-dots" data-gc-dots>
                        @for($i = 0; $i < ceil($entries->count() / $slidesToShow); $i++)
                            <button type="button" class="pbc-gallery-dot{{ $i === 0 ? ' is-active' : '' }}" data-gc-dot="{{ $i }}"></button>
                        @endfor
                    </div>
                </div>
            @else
                <div class="pbc-gallery-grid-wrap" style="gap:{{ $imagesGap }}px">
                    @foreach($entries as $entry)
                        {!! $itemMarkup($entry) !!}
                    @endforeach
                </div>
            @endif
        @endif
    </div>
</div>
@if(! empty($pbcContainerCss))
    <style>{!! $pbcContainerCss !!}</style>
@endif
@php
    $settings = $widget->settings ?? [];
    $styles = $settings['stylesByTarget'] ?? [];
@endphp
@if(! empty($styles['galleryImages']))
    <style>{!! bs_global_style_css($styles['galleryImages'], '[data-widget-id="' . $widget->id . '"] .pbc-gallery-item') !!}</style>
@endif
@if(! empty($styles['galleryOverlay']))
    <style>{!! bs_global_style_css($styles['galleryOverlay'], '[data-widget-id="' . $widget->id . '"] .pbc-gallery-overlay') !!}</style>
@endif
@if(! empty($styles['galleryIcon']))
    <style>{!! bs_global_style_css($styles['galleryIcon'], '[data-widget-id="' . $widget->id . '"] .pbc-gallery-icon') !!}</style>
@endif
@if($layout === 'carousel')
    @once
        <script>
            if (!window.pbcGalleryCarouselInit) {
                window.pbcGalleryCarouselInit = true;
                document.addEventListener('click', function (e) {
                    var wrap = e.target.closest('.pbc-gallery-carousel-wrap');
                    if (!wrap) return;
                    var track = wrap.querySelector('[data-gc-track]');
                    var perSlide = parseInt(wrap.getAttribute('data-gc-slides'), 10) || 1;
                    var itemW = track.children[0] ? track.children[0].getBoundingClientRect().width + 16 : 200;
                    var dots = wrap.querySelectorAll('[data-gc-dot]');
                    function setActiveDot() {
                        var idx = Math.round(track.scrollLeft / (itemW * perSlide));
                        dots.forEach(function (d, i) { d.classList.toggle('is-active', i === idx); });
                    }
                    if (e.target.closest('[data-gc-prev]')) {
                        track.scrollBy({ left: itemW * perSlide, behavior: 'smooth' });
                        setTimeout(setActiveDot, 300);
                    } else if (e.target.closest('[data-gc-next]')) {
                        track.scrollBy({ left: -itemW * perSlide, behavior: 'smooth' });
                        setTimeout(setActiveDot, 300);
                    } else if (e.target.closest('[data-gc-dot]')) {
                        var dotIdx = parseInt(e.target.closest('[data-gc-dot]').getAttribute('data-gc-dot'), 10);
                        track.scrollTo({ left: dotIdx * itemW * perSlide, behavior: 'smooth' });
                        setTimeout(setActiveDot, 300);
                    }
                });
            }
        </script>
    @endonce
@endif
