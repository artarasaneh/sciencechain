@php
    // برای type=tag_cloud، `content` دقیقاً همون الگوی content-JSON است.
    //
    // ⚠️ طبق RULES.md ۴.۵ (Honest Gap): دراپ‌داون «رده» ۱۱ گزینه داره، ولی
    // فقط ۴ تا معادل داده‌ی واقعی در این پروژه دارن — دسته‌ها/برچسب‌ها (وبلاگ)،
    // دسته‌بندی محصولات/برندها (ماژول Shop). بقیه (دسته‌بندی‌ها، دسته‌های پیوند،
    // برچسب محصولات، رنگ/جنس/سایز محصولات، انواع فونت) هیچ مدل/رابطه‌ی واقعی
    // معادل ندارن (Category/Tag ریشه قبلاً دسته‌ها/برچسب‌های وبلاگن؛
    // ProductAttribute وردپرسی-وار دینامیکه، بدون هیچ ردیف seed‌شده یا
    // slug قراردادیِ قابل‌اتکا برای «رنگ»/«جنس»/«سایز»؛ ProductTag مدل واقعی
    // داره ولی هیچ route واقعی برای مرور محصولات بر اساس تگ وجود نداره).
    // برای این گزینه‌ها به‌جای جعل، هیچی رندر نمی‌شه.
    $tc = json_decode($widget->content ?? '{}', true) ?: [];
    $taxonomy = $tc['taxonomy'] ?? 'category';
    $showCount = (bool) ($tc['showCount'] ?? false);

    // 🐛 having() روی یک ستون withCount (ساب‌کوئری، نه یک GROUP BY واقعی)
    // توی SQLite خطای «HAVING clause on a non-aggregate query» می‌ده (توی
    // MySQL هم غیراستانداردِ بی‌نتیجه‌ست) — فیلتر صفرها بعد از ->get() با
    // Collection انجام می‌شه، نه توی SQL.
    $terms = collect();
    if ($taxonomy === 'category') {
        $terms = \App\Models\Category::active()
            ->withCount(['posts' => fn ($q) => $q->published()])
            ->get()
            ->filter(fn ($c) => $c->posts_count > 0)
            ->map(fn ($c) => ['name' => $c->name, 'count' => $c->posts_count, 'url' => route('category.show', $c->slug)]);
    } elseif ($taxonomy === 'tag') {
        $terms = \App\Models\Tag::withCount(['posts' => fn ($q) => $q->published()])
            ->get()
            ->filter(fn ($t) => $t->posts_count > 0)
            ->map(fn ($t) => ['name' => $t->name, 'count' => $t->posts_count, 'url' => route('tag.show', $t->slug)]);
    } elseif ($taxonomy === 'product_category') {
        $terms = \Modules\Shop\Models\ProductCategory::active()
            ->withCount(['products' => fn ($q) => $q->published()])
            ->get()
            ->filter(fn ($c) => $c->products_count > 0)
            ->map(fn ($c) => ['name' => $c->name, 'count' => $c->products_count, 'url' => route('shop.category', $c->slug)]);
    } elseif ($taxonomy === 'brand') {
        $terms = \Modules\Shop\Models\Brand::where('is_active', true)
            ->withCount(['products' => fn ($q) => $q->published()])
            ->get()
            ->filter(fn ($b) => $b->products_count > 0)
            ->map(fn ($b) => ['name' => $b->name, 'count' => $b->products_count, 'url' => route('shop.index', ['brand' => $b->slug])]);
    }

    $pbcClasses = ['site-footer__widget', 'footer-tag-cloud'];
    if ($pbcRemoveContainer ?? false) $pbcClasses[] = 'pbc-widget-bare';
    if ($pbcCenterMobile ?? false) $pbcClasses[] = 'pbc-widget-center-mobile';
    if ($pbcHideMobile ?? false) $pbcClasses[] = 'pbc-widget-hide-mobile';
@endphp
<div class="{{ implode(' ', $pbcClasses) }}" data-widget-id="{{ $widget->id }}" data-widget-type="tag_cloud">
    <{{ $pbcTitleTag ?? 'h5' }} class="footer-contacts__title pbc-widget-title h5" @if($pbcHideTitle ?? false) style="display:none" @endif>{{ $widget->title }}</{{ $pbcTitleTag ?? 'h5' }}>

    @if($terms->isNotEmpty())
        <div class="pbc-tag-cloud" data-widget-content>
            @foreach($terms as $term)
                <a href="{{ $term['url'] }}" class="pbc-tag-cloud-item">{{ $term['name'] }}@if($showCount)<span class="pbc-tag-cloud-count">({{ $term['count'] }})</span>@endif</a>
            @endforeach
        </div>
    @endif
</div>
@if(! empty($pbcContainerCss))
    <style>{!! $pbcContainerCss !!}</style>
@endif
