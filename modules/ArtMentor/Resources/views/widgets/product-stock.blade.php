{{--
    ویجت «موجودی محصول» (product-stock) — رندرر PHP سایت و کانواس (قانون ۴.۷). هم‌ارز JS: js/widgets/product-stock.js
    سه حالت: موجود / رو به اتمام (موجودی ≤ «آستانه‌ی کم بودن») / ناموجود، هر کدام با رنگ و متن خودش.
    {n} در متن‌ها = تعداد (ارقام فارسی). محصول متغیر: وضعیت متغیر پیش‌فرض، و بی‌پیش‌فرض فقط موجود/ناموجود کل محصول؛ با انتخاب متغیر product.js همین
    عنصر را از داده‌ی متغیر به‌روز می‌کند (data-* متن‌ها روی خود عنصر است تا JS متن ساختگی نسازد).
    role="status" ⇒ تغییر وضعیت بعد از انتخاب متغیر برای صفحه‌خوان اعلام می‌شود.
--}}
@include('artmentor::widgets._product-helpers')
@php
    $c  = is_array($content ?? null) ? $content : [];
    $ps = is_array($c['psStyle'] ?? null) ? $c['psStyle'] : [];
    $product = \Modules\ArtMentor\Support\ProductTemplate::product($loopRecord ?? null);
    $uid = pbProductWid($widget ?? [], 'pb-ps-');
    $sel = '#' . $uid;

    $inText  = trim((string) ($c['inText'] ?? 'موجود در انبار')) ?: 'موجود در انبار';
    $lowText = trim((string) ($c['lowText'] ?? 'تنها {n} عدد در انبار باقی مانده')) ?: 'تنها {n} عدد در انبار باقی مانده';
    $outText = trim((string) ($c['outText'] ?? 'ناموجود')) ?: 'ناموجود';
    $low = max(0, (int) ($c['lowThreshold'] ?? 5));
    $showQty = ($c['showQuantity'] ?? true) !== false;

    $state = 'in';
    $qty = null;
    $summary = null; // [وضعیت، متن] همه‌ی متغیرها — بعد از «پاک کردن انتخاب» (product.js)
    if ($product) {
        $src = $product;
        $vars = $product->relationLoaded('variations') ? $product->variations->where('is_active', true) : collect();
        if ($vars->isNotEmpty()) {
            // محصول متغیر بدون انتخاب: فقط «موجود/ناموجود» کل محصول؛ «تنها ۵ عدد» یکی از متغیرها اینجا گمراه‌کننده بود
            $any = $vars->contains(fn ($v) => $v->isInStock());
            $summary = $any ? ['in', $inText] : ['out', $outText];
            $src = $vars->firstWhere('is_default', true);
        }
        if ($src) {
            $inStock = $src->isInStock();
            $qty = $src->manage_stock ? max(0, (int) $src->stock) : null;
            $state = !$inStock ? 'out' : (($qty !== null && $low > 0 && $qty <= $low) ? 'low' : 'in');
        } else {
            $state = $summary[0];
        }
    }
    $text = $product && !$src ? $summary[1] : match ($state) {
        'out' => $outText,
        'low' => str_replace('{n}', pbProductFa((int) $qty), $lowText),
        default => $inText . (($showQty && $qty !== null) ? ' · ' . pbProductFa($qty) . ' عدد' : ''),
    };

    $bp = [[], [], []];
    foreach (['in' => 'inColor', 'low' => 'lowColor', 'out' => 'outColor'] as $st => $key) {
        if ($v = pbProductColor($ps[$key] ?? null)) $bp[0][] = [$sel . '.is-' . $st, ['color:' . $v]];
    }
    pbProductTypoRules($bp, $sel, $ps['typography'] ?? null);
@endphp
{!! pbProductAssets() !!}
@if (!$product)
    {!! pbProductEmpty('موجودی محصول') !!}
@else
{!! pbProductStyle($bp) !!}
<p class="pb-ps is-{{ $state }}{{ ($c['showIcon'] ?? true) !== false ? ' pb-ps--icon' : '' }}" id="{{ $uid }}" role="status" data-pb-product-stock data-product-id="{{ $product->id }}"
   data-in="{{ $inText }}" data-low="{{ $lowText }}" data-out="{{ $outText }}" data-low-threshold="{{ $low }}" data-show-qty="{{ $showQty ? 1 : 0 }}" @if($summary) data-summary-state="{{ $summary[0] }}" data-summary-text="{{ $summary[1] }}" @endif>{{ $text }}</p>
@endif
