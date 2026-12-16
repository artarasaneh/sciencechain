{{--
    ویجت «قیمت محصول» (product-price) — رندرر PHP سایت و کانواس (قانون ۴.۷). هم‌ارز JS: js/widgets/product-price.js
    - قیمت قبل از تخفیف در <del> و قیمت فعلی در <ins>، هر کدام با متن مخفی برای صفحه‌خوان (خط‌خوردگی را نمی‌خواند).
    - محصول متغیر: پیش‌فرض متغیرِ «پیش‌فرض»؛ اگر نداشت و قیمت‌ها فرق داشتند بازه‌ی «کمترین تا بیشترین».
      با انتخاب متغیر در «افزودن به سبد»، product.js همین عنصر را از داده‌ی متغیر به‌روز می‌کند ([data-pb-product-price]);
      با «پاک کردن انتخاب» خلاصه‌ی همه‌ی متغیرها (data-summary) برمی‌گردد، نه قیمت متغیر پیش‌فرض.
    - ارقام فارسی (ProductTemplate::money)؛ بازه با «تا» نه خط تیره (عدد–عدد در RTL برعکس خوانده می‌شد).
--}}
@include('artmentor::widgets._product-helpers')
@php
    $c  = is_array($content ?? null) ? $content : [];
    $ps = is_array($c['ppStyle'] ?? null) ? $c['ppStyle'] : [];
    $product = \Modules\ArtMentor\Support\ProductTemplate::product($loopRecord ?? null);
    $uid = pbProductWid($widget ?? [], 'pb-pp-');
    $sel = '#' . $uid;
    $money = fn ($v) => \Modules\ArtMentor\Support\ProductTemplate::money($v);

    $price = $compare = 0;
    $range = null;
    $summary = null; // HTML خلاصه‌ی متغیرها برای «پاک کردن انتخاب»
    if ($product) {
        $price = (int) $product->price;
        $compare = (int) ($product->compare_price ?? 0);
        $vars = $product->relationLoaded('variations') ? $product->variations->where('is_active', true) : collect();
        if ($vars->isNotEmpty()) {
            $min = (int) $vars->min('price');
            $max = (int) $vars->max('price');
            $summary = $min !== $max
                ? '<span class="pb-pp__price"><span class="pb-sr">بازه‌ی قیمت: </span>' . e(\Modules\ArtMentor\Support\ProductTemplate::number($min)) . ' تا ' . e($money($max)) . '</span>'
                : '<ins class="pb-pp__price">' . e($money($min)) . '</ins>';
            $def = $vars->firstWhere('is_default', true);
            if ($def) {
                $price = (int) $def->price;
                $compare = (int) ($def->compare_price ?? 0);
            } elseif ($min !== $max) {
                $range = [$min, $max];
            } else {
                $price = $min;
                $compare = (int) ($vars->first()->compare_price ?? 0);
            }
        }
    }
    $onSale = $range === null && $compare > $price && $price > 0;
    $pct = $onSale ? (int) round(($compare - $price) / $compare * 100) : 0;
    $showCompare = ($c['showCompare'] ?? true) !== false;
    $showBadge = ($c['showDiscount'] ?? true) !== false;
    $layout = ($c['layout'] ?? 'inline') === 'stacked' ? 'stacked' : 'inline';

    $bp = [[], [], []];
    // تراز (۳.۴ RULES.md؛ سایت RTL ⇒ راست = آغاز). ردیفی: justify-content؛ «زیر هم»: align-items.
    $alignMap = $layout === 'stacked'
        ? ['right' => 'flex-start', 'center' => 'center', 'left' => 'flex-end', 'justify' => 'stretch']
        : ['right' => 'flex-start', 'center' => 'center', 'left' => 'flex-end', 'justify' => 'space-between'];
    foreach (pbProductAlign($c) as $i => $a) {
        if ($a !== '') $bp[$i][] = [$sel, [($layout === 'stacked' ? 'align-items:' : 'justify-content:') . $alignMap[$a]]];
    }
    if ($v = pbProductColor($ps['priceColor'] ?? null)) $bp[0][] = [$sel . ' .pb-pp__price', ['color:' . $v]];
    pbProductTypoRules($bp, $sel . ' .pb-pp__price', $ps['priceTypography'] ?? null);
    if ($v = pbProductColor($ps['compareColor'] ?? null)) $bp[0][] = [$sel . ' .pb-pp__compare', ['color:' . $v]];
    pbProductTypoRules($bp, $sel . ' .pb-pp__compare', $ps['compareTypography'] ?? null);
    if ($v = pbProductColor($ps['badgeBg'] ?? null)) $bp[0][] = [$sel . ' .pb-pp__badge', ['background-color:' . $v]];
    if ($v = pbProductColor($ps['badgeColor'] ?? null)) $bp[0][] = [$sel . ' .pb-pp__badge', ['color:' . $v]];
    if (($v = pbProductSize($ps['gap'] ?? null)) !== null) $bp[0][] = [$sel, ['gap:' . $v]];
@endphp
{!! pbProductAssets() !!}
@if (!$product)
    {!! pbProductEmpty('قیمت محصول') !!}
@else
{!! pbProductStyle($bp) !!}
<p class="pb-pp pb-pp--{{ $layout }}" id="{{ $uid }}" data-pb-product-price data-product-id="{{ $product->id }}" data-currency="{{ \Modules\ArtMentor\Support\ProductTemplate::currency() }}" data-show-compare="{{ $showCompare ? 1 : 0 }}" data-show-badge="{{ $showBadge ? 1 : 0 }}" @if($summary !== null) data-summary="{{ $summary }}" @endif>
    @if ($range)
        <span class="pb-pp__price"><span class="pb-sr">بازه‌ی قیمت: </span>{{ \Modules\ArtMentor\Support\ProductTemplate::number($range[0]) }} تا {{ $money($range[1]) }}</span>
    @else
        @if ($onSale && $showCompare)
            <del class="pb-pp__compare"><span class="pb-sr">قیمت اصلی: </span>{{ $money($compare) }}</del>
        @endif
        <ins class="pb-pp__price">@if($onSale)<span class="pb-sr">قیمت فعلی: </span>@endif{{ $money($price) }}</ins>
        @if ($onSale && $showBadge)
            <span class="pb-pp__badge">{{ pbProductFa($pct) }}٪</span>
        @endif
    @endif
</p>
@endif
