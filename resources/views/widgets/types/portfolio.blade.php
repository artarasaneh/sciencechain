@php
    // برای type=portfolio، `content` دقیقاً همون الگوی content-JSON است.
    //
    // ⚠️ فقط UI+ذخیره — این پروژه هیچ مدل/جدول واقعی برای «نمونه کار»
    // نداره. چون «نوع پست» اینجا یک باکس متنیِ آزاده (نه دراپ‌داون
    // بسته‌ی «لیست نوشته‌ها»)، فقط وقتی ادمین دقیقاً 'post' تایپ کنه
    // (یعنی صراحتاً نوشته‌های واقعی رو بخواد) کوئری واقعی زده می‌شه؛
    // برای هر مقدار دیگه (از جمله پیش‌فرض 'portfolio') چیزی رندر
    // نمی‌شه — نه یک خروجی جعلی.
    $pf = json_decode($widget->content ?? '{}', true) ?: [];
    $postType = $pf['postType'] ?? 'portfolio';
    $count = (int) ($pf['count'] ?? 9);
    if ($count < 1) $count = 9;
    $columns = ($pf['columns'] ?? '3') === '2' ? '2' : '3';
    $order = ($pf['order'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

    $posts = collect();
    if ($postType === 'post') {
        $posts = \App\Models\Post::published()
            ->orderBy('published_at', $order)
            ->limit($count)
            ->get();
    }

    $pbcClasses = ['site-footer__widget', 'footer-portfolio'];
    if ($pbcRemoveContainer ?? false) $pbcClasses[] = 'pbc-widget-bare';
    if ($pbcCenterMobile ?? false) $pbcClasses[] = 'pbc-widget-center-mobile';
    if ($pbcHideMobile ?? false) $pbcClasses[] = 'pbc-widget-hide-mobile';
@endphp
<div class="{{ implode(' ', $pbcClasses) }}" data-widget-id="{{ $widget->id }}" data-widget-type="portfolio">
    <{{ $pbcTitleTag ?? 'h5' }} class="footer-contacts__title pbc-widget-title h5" @if($pbcHideTitle ?? false) style="display:none" @endif>{{ $widget->title }}</{{ $pbcTitleTag ?? 'h5' }}>

    <div data-widget-content>
        @if($posts->isNotEmpty())
            <ul class="pbc-portfolio-list pbc-portfolio-cols-{{ $columns }}">
                @foreach($posts as $post)
                    <li class="pbc-portfolio-item">
                        @if(! empty($post->featured_image))
                            <a href="{{ route('blog.show', $post->slug) }}" class="pbc-portfolio-thumb">
                                <img src="{{ asset('storage/' . $post->featured_image) }}" alt="{{ $post->title }}" loading="lazy">
                            </a>
                        @endif
                        <a href="{{ route('blog.show', $post->slug) }}" class="pbc-portfolio-title">{{ $post->title }}</a>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</div>
@if(! empty($pbcContainerCss))
    <style>{!! $pbcContainerCss !!}</style>
@endif
