{{--
    ویجت «متای محصول» (product-meta) — رندرر PHP سایت و کانواس (قانون ۴.۷). هم‌ارز JS: js/widgets/product-meta.js
    شناسه‌ی کالا (SKU)، دسته‌ها، برچسب‌ها، برند — <dl> معنایی (عنوان/مقدار). دسته‌ها به آرشیو فروشگاه با همان
    پارامتر سایت (shop.index?category=…؛ route ‏shop.category وجود ندارد — CLAUDE.md) و برچسب‌ها به ?tag=… لینک می‌شوند.
    SKU با انتخاب متغیر عوض می‌شود ([data-pb-product-sku] ← product.js).
--}}
@include('artmentor::widgets._product-helpers')
@php
    $c  = is_array($content ?? null) ? $content : [];
    $ps = is_array($c['pmStyle'] ?? null) ? $c['pmStyle'] : [];
    $product = \Modules\ArtMentor\Support\ProductTemplate::product($loopRecord ?? null);
    $uid = pbProductWid($widget ?? [], 'pb-pm-');
    $sel = '#' . $uid;
    $layout = ($c['layout'] ?? 'stacked') === 'inline' ? 'inline' : 'stacked';
    $lbl = fn ($k, $d) => trim((string) ($c[$k] ?? $d)) ?: $d;
    $catUrl = fn ($slug) => \Illuminate\Support\Facades\Route::has('shop.category') ? route('shop.category', $slug) : null;
    $brandUrl = fn ($slug) => ($slug && \Illuminate\Support\Facades\Route::has('shop.index')) ? route('shop.index', ['brand' => $slug]) : null;
    $link = fn (?string $url, string $text, string $rel = '') => $url ? '<a href="' . e($url) . '"' . ($rel ? ' rel="' . $rel . '"' : '') . '>' . e($text) . '</a>' : e($text);

    $rows = [];
    if ($product) {
        if (($c['showSku'] ?? true) !== false) {
            $sku = (string) ($product->sku ?? '');
            $def = $product->relationLoaded('variations') ? $product->variations->firstWhere('is_default', true) : null;
            if ($def && (string) $def->sku !== '') $sku = (string) $def->sku;
            if ($sku !== '') $rows[] = ['sku', $lbl('skuLabel', 'شناسه‌ی کالا'), '<span data-pb-product-sku data-product-id="' . (int) $product->id . '" dir="ltr">' . e($sku) . '</span>'];
        }
        if (($c['showCategories'] ?? true) !== false) {
            $cats = $product->categories->filter(fn ($t) => !isset($t->is_active) || $t->is_active);
            if ($cats->isNotEmpty()) {
                $rows[] = ['cat', $lbl('categoriesLabel', 'دسته'), $cats->map(fn ($t) => $link($catUrl($t->slug), (string) $t->name, 'tag'))->implode('<span class="pb-pm__sep">، </span>')];
            }
        }
        if (($c['showTags'] ?? true) !== false && $product->tags->isNotEmpty()) {
            $rows[] = ['tag', $lbl('tagsLabel', 'برچسب'), $product->tags->map(fn ($t) => e($t->name))->implode('<span class="pb-pm__sep">، </span>')];
        }
        if (($c['showBrand'] ?? true) !== false) {
            $brands = $product->brandValues();
            if ($brands) {
                $rows[] = ['brand', $lbl('brandLabel', 'برند'), collect($brands)->map(fn ($b) => $link($brandUrl($b['slug'] ?? null), (string) $b['name']))->implode('<span class="pb-pm__sep">، </span>')];
            }
        }
    }

    $bp = [[], [], []];
    if ($v = pbProductColor($ps['labelColor'] ?? null)) $bp[0][] = [$sel . ' .pb-pm__label', ['color:' . $v]];
    if ($v = pbProductColor($ps['valueColor'] ?? null)) $bp[0][] = [$sel . ' .pb-pm__value', ['color:' . $v]];
    if ($v = pbProductColor($ps['linkColor'] ?? null)) $bp[0][] = [$sel . ' .pb-pm__value a', ['color:' . $v]];
    if ($v = pbProductColor($ps['dividerColor'] ?? null)) $bp[0][] = [$sel, ['--pb-pm-divider:' . $v]];
    if (($v = pbProductSize($ps['gap'] ?? null)) !== null) $bp[0][] = [$sel, ['--pb-pm-gap:' . $v]];
    pbProductTypoRules($bp, $sel, $ps['typography'] ?? null);
@endphp
{!! pbProductAssets() !!}
@if (!$product)
    {!! pbProductEmpty('متای محصول') !!}
@elseif ($rows)
{!! pbProductStyle($bp) !!}
<dl class="pb-pm pb-pm--{{ $layout }}" id="{{ $uid }}">
    @foreach ($rows as [$key, $label, $value])
        <div class="pb-pm__row pb-pm__row--{{ $key }}"><dt class="pb-pm__label">{{ $label }}:</dt><dd class="pb-pm__value">{!! $value !!}</dd></div>
    @endforeach
</dl>
@endif
