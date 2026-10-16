@php
    // برای type=post-carousel، `content` دقیقاً همون الگوی content-JSON
    // است. ⚠️ رندر واقعی محدود و آگاهانه‌ست — دقیقاً همون روش «لیست
    // نوشته‌ها»/«نمونه کارها»: فقط وقتی `postTypes` دقیقاً 'post' باشه
    // یک کوئری واقعی زده می‌شه؛ برای هر مقدار دیگه چیزی رندر نمی‌شه.
    // از ۱۴ حالت «جزئیات پست» فقط یک زیرمجموعه‌ی نماینده (نمایش/عدم
    // نمایش چکیده، نمایش/عدم نمایش آیکون، عنوان روی تصویر یا زیرش) واقعاً
    // پیاده‌سازی شده — پوشش کامل هر ۱۴ ترکیب یک کار جدا و بزرگ‌تره.
    // ناوبری چرخ‌و‌فلک (طرح=کاروسل) با اسکرول واقعی + دکمه‌های
    // قبلی/بعدی/نقطه‌ها ساخته شده (اسکرول بومی مرورگر، نه کلون‌سازی
    // بی‌نهایت مثل موتور کاروسل تصویر آرت‌منتور — برای این پاس، بی‌نهایت
    // نبودنش یک محدودیت آگاهانه‌ست).
    $pc = json_decode($widget->content ?? '{}', true) ?: [];
    $layout = in_array($pc['layout'] ?? '', ['carousel', 'list', 'list-2col', 'grid']) ? $pc['layout'] : 'grid';
    $postsCount = (int) ($pc['postsCount'] ?? 6);
    if ($postsCount < 1) $postsCount = 6;
    $slidesToShow = (int) ($pc['slidesToShow'] ?? 1);
    if ($slidesToShow < 1) $slidesToShow = 1;
    $postsGap = (int) ($pc['postsGap'] ?? 16);
    $postTypes = $pc['postTypes'] ?? '';
    $categoryId = $pc['categoryId'] ?? '';
    $singleLineTitle = (bool) ($pc['singleLineTitle'] ?? false);
    $icon = $pc['icon'] ?? '';
    $postDetails = $pc['postDetails'] ?? 'title-desc-excerpt-hover';
    $hoverVisibility = $pc['hoverVisibility'] ?? 'show-on-hover';
    $showExcerpt = str_contains($postDetails, 'excerpt');
    $showIcon = ! empty($icon) && str_contains($postDetails, 'icon');
    $titleOnImage = in_array($postDetails, ['meta-on-image', 'desc-on-image']);

    $posts = collect();
    if ($postTypes === 'post') {
        $q = \App\Models\Post::published();
        if ($categoryId !== '' && ctype_digit((string) $categoryId)) {
            $q->where('category_id', (int) $categoryId);
        }
        $posts = $q->latest('published_at')->limit($postsCount)->get();
    }

    $pbcClasses = ['site-footer__widget', 'footer-post-carousel', 'pbc-pc-' . $layout, 'pbc-pc-hover-' . $hoverVisibility];
    if ($pbcRemoveContainer ?? false) $pbcClasses[] = 'pbc-widget-bare';
    if ($pbcCenterMobile ?? false) $pbcClasses[] = 'pbc-widget-center-mobile';
    if ($pbcHideMobile ?? false) $pbcClasses[] = 'pbc-widget-hide-mobile';
@endphp
<div class="{{ implode(' ', $pbcClasses) }}" data-widget-id="{{ $widget->id }}" data-widget-type="post-carousel">
    <{{ $pbcTitleTag ?? 'h5' }} class="footer-contacts__title pbc-widget-title h5" @if($pbcHideTitle ?? false) style="display:none" @endif>{{ $widget->title }}</{{ $pbcTitleTag ?? 'h5' }}>

    <div data-widget-content>
        @if($posts->isNotEmpty())
            @if($layout === 'carousel')
                <div class="pbc-pc-carousel-wrap" data-pc-slides="{{ $slidesToShow }}">
                    <button type="button" class="pbc-pc-prev" data-pc-prev aria-label="قبلی"><i class="fa-solid fa-chevron-right"></i></button>
                    <div class="pbc-pc-viewport">
                        <div class="pbc-pc-track" style="gap:{{ $postsGap }}px" data-pc-track>
                            @foreach($posts as $post)
                                <div class="pbc-pc-item" style="flex:0 0 calc({{ 100 / $slidesToShow }}% - {{ $postsGap }}px)">
                                    <a href="{{ route('blog.show', $post->slug) }}" class="pbc-pc-media">
                                        @if(! empty($post->featured_image))
                                            <img src="{{ asset('storage/' . $post->featured_image) }}" alt="{{ $post->title }}" loading="lazy">
                                        @endif
                                        @if($showIcon)<span class="pbc-pc-icon"><i class="{{ $icon }}"></i></span>@endif
                                        @if($titleOnImage)<span class="pbc-pc-overlay">{{ $post->title }}</span>@endif
                                    </a>
                                    <div class="pbc-pc-content">
                                        @unless($titleOnImage)
                                            <a href="{{ route('blog.show', $post->slug) }}" class="pbc-pc-title{{ $singleLineTitle ? ' pbc-pc-title-1line' : '' }}">{{ $post->title }}</a>
                                        @endunless
                                        @if($showExcerpt && ! empty($post->excerpt))
                                            <p class="pbc-pc-excerpt">{{ $post->excerpt }}</p>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    <button type="button" class="pbc-pc-next" data-pc-next aria-label="بعدی"><i class="fa-solid fa-chevron-left"></i></button>
                    <div class="pbc-pc-dots" data-pc-dots>
                        @for($i = 0; $i < ceil($posts->count() / $slidesToShow); $i++)
                            <button type="button" class="pbc-pc-dot{{ $i === 0 ? ' is-active' : '' }}" data-pc-dot="{{ $i }}"></button>
                        @endfor
                    </div>
                </div>
            @else
                <div class="pbc-pc-list-wrap" style="gap:{{ $postsGap }}px">
                    @foreach($posts as $post)
                        <div class="pbc-pc-item">
                            <a href="{{ route('blog.show', $post->slug) }}" class="pbc-pc-media">
                                @if(! empty($post->featured_image))
                                    <img src="{{ asset('storage/' . $post->featured_image) }}" alt="{{ $post->title }}" loading="lazy">
                                @endif
                                @if($showIcon)<span class="pbc-pc-icon"><i class="{{ $icon }}"></i></span>@endif
                                @if($titleOnImage)<span class="pbc-pc-overlay">{{ $post->title }}</span>@endif
                            </a>
                            <div class="pbc-pc-content">
                                @unless($titleOnImage)
                                    <a href="{{ route('blog.show', $post->slug) }}" class="pbc-pc-title{{ $singleLineTitle ? ' pbc-pc-title-1line' : '' }}">{{ $post->title }}</a>
                                @endunless
                                @if($showExcerpt && ! empty($post->excerpt))
                                    <p class="pbc-pc-excerpt">{{ $post->excerpt }}</p>
                                @endif
                            </div>
                        </div>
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
    $pcCssMap = [
        'pcOverlay' => '.pbc-pc-overlay', 'pcIcons' => '.pbc-pc-icon', 'pcContent' => '.pbc-pc-content',
        'pcTitle' => '.pbc-pc-title', 'pcDot' => '.pbc-pc-dot', 'pcPrevIcon' => '.pbc-pc-prev', 'pcNextIcon' => '.pbc-pc-next',
    ];
@endphp
@foreach($pcCssMap as $pcKey => $pcSelector)
    @if(! empty($styles[$pcKey]))
        <style>{!! bs_global_style_css($styles[$pcKey], '[data-widget-id="' . $widget->id . '"] ' . $pcSelector) !!}</style>
    @endif
@endforeach
@if($layout === 'carousel')
    @once
        <script>
            if (!window.pbcPostCarouselInit) {
                window.pbcPostCarouselInit = true;
                document.addEventListener('click', function (e) {
                    var wrap = e.target.closest('.pbc-pc-carousel-wrap');
                    if (!wrap) return;
                    var track = wrap.querySelector('[data-pc-track]');
                    var perSlide = parseInt(wrap.getAttribute('data-pc-slides'), 10) || 1;
                    var itemW = track.children[0] ? track.children[0].getBoundingClientRect().width + 16 : 200;
                    var dots = wrap.querySelectorAll('[data-pc-dot]');
                    function setActiveDot() {
                        var idx = Math.round(track.scrollLeft / (itemW * perSlide));
                        dots.forEach(function (d, i) { d.classList.toggle('is-active', i === idx); });
                    }
                    if (e.target.closest('[data-pc-prev]')) {
                        track.scrollBy({ left: itemW * perSlide, behavior: 'smooth' });
                        setTimeout(setActiveDot, 300);
                    } else if (e.target.closest('[data-pc-next]')) {
                        track.scrollBy({ left: -itemW * perSlide, behavior: 'smooth' });
                        setTimeout(setActiveDot, 300);
                    } else if (e.target.closest('[data-pc-dot]')) {
                        var dotIdx = parseInt(e.target.closest('[data-pc-dot]').getAttribute('data-pc-dot'), 10);
                        track.scrollTo({ left: dotIdx * itemW * perSlide, behavior: 'smooth' });
                        setTimeout(setActiveDot, 300);
                    }
                });
            }
        </script>
    @endonce
@endif
