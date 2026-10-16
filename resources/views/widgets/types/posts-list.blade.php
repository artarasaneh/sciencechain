@php
    // برای type=posts-list، `content` دقیقاً همون الگوی type=about/ads/
    // hours است — یک رشته‌ی JSON از فیلدهای WP_Query-محور.
    //
    // ⚠️ فقط UI+ذخیره — رندر واقعی فقط برای «نوع پست»=«نوشته‌ها» پیاده
    // شده، چون تنها گزینه‌ای از ۹ گزینه‌ی دراپ‌داونه که واقعاً معادل
    // یک مدل Eloquent در این پروژه داره (App\Models\Post). بقیه (رسانه‌ها/
    // پروژه‌ها/عناصر شناور/قالب‌های من/راهنمای اندازه/سوالات متداول/
    // محصولات) هیچ‌کدوم هنوز مدل/کوئری واقعی معادل ندارن — به‌جای جعل،
    // برای این حالت‌ها هیچی رندر نمی‌شه (نه یک لیست ساختگی).
    $pl = json_decode($widget->content ?? '{}', true) ?: [];
    $postType = $pl['postType'] ?? 'post';
    $postsCount = (int) ($pl['postsCount'] ?? 5);
    if ($postsCount < 1) $postsCount = 5;
    $orderBy = $pl['orderBy'] ?? 'date';
    $order = strtolower($pl['order'] ?? 'desc') === 'asc' ? 'asc' : 'desc';
    $categoryInclude = array_filter(array_map('trim', explode(',', $pl['categoryInclude'] ?? '')));
    $categoryExclude = array_filter(array_map('trim', explode(',', $pl['categoryExclude'] ?? '')));
    $readMoreText = $pl['readMoreText'] ?? '';
    $readMoreLink = $pl['readMoreLink'] ?? '';

    $posts = collect();
    if ($postType === 'post') {
        $query = \App\Models\Post::published();
        if (! empty($categoryInclude)) $query->whereIn('category_id', $categoryInclude);
        if (! empty($categoryExclude)) $query->whereNotIn('category_id', $categoryExclude);
        $orderColumn = match ($orderBy) {
            'title', 'name' => 'title',
            'ID' => 'id',
            'modified' => 'updated_at',
            default => 'published_at',
        };
        if ($orderBy === 'rand') {
            $query->inRandomOrder();
        } else {
            $query->orderBy($orderColumn, $order);
        }
        $posts = $query->limit($postsCount)->get();
    }

    $pbcClasses = ['site-footer__widget', 'footer-posts-list'];
    if ($pbcRemoveContainer ?? false) $pbcClasses[] = 'pbc-widget-bare';
    if ($pbcCenterMobile ?? false) $pbcClasses[] = 'pbc-widget-center-mobile';
    if ($pbcHideMobile ?? false) $pbcClasses[] = 'pbc-widget-hide-mobile';
    // «کلاس» — دقیقاً مثل فیلد استاندارد CSS Class خودِ ابزارک‌های
    // وردپرس، مستقیم به کلاس‌های واقعی wrapper اضافه می‌شه (نه یک
    // data-attribute جدا).
    if (! empty($pl['htmlClass'])) {
        $pbcClasses = array_merge($pbcClasses, preg_split('/\s+/', trim($pl['htmlClass'])));
    }
@endphp
<div class="{{ implode(' ', $pbcClasses) }}"
    @if(! empty($pl['htmlId'])) id="{{ $pl['htmlId'] }}" @endif
    data-widget-id="{{ $widget->id }}" data-widget-type="posts-list">
    <{{ $pbcTitleTag ?? 'h5' }} class="footer-contacts__title pbc-widget-title h5" @if($pbcHideTitle ?? false) style="display:none" @endif>{{ $widget->title }}</{{ $pbcTitleTag ?? 'h5' }}>

    <div data-widget-content>
        @if($posts->isNotEmpty())
            <ul class="pbc-posts-list">
                @foreach($posts as $post)
                    <li class="pbc-posts-list-item">
                        <a href="{{ route('blog.show', $post->slug) }}" class="pbc-posts-list-link">{{ $post->title }}</a>
                    </li>
                @endforeach
            </ul>
            @if($readMoreText !== '' && $readMoreLink !== '')
                <a href="{{ $readMoreLink }}" class="pbc-posts-list-readmore">{{ $readMoreText }}</a>
            @endif
        @endif
    </div>
</div>
@if(! empty($pbcContainerCss))
    <style>{!! $pbcContainerCss !!}</style>
@endif
