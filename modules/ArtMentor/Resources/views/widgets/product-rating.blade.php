{{--
    ویجت «امتیاز محصول» (product-rating) — رندرر PHP سایت و کانواس (قانون ۴.۷). هم‌ارز JS: js/widgets/product-rating.js
    میانگین و تعداد دیدگاه‌های تأییدشده (ProductTemplate::rating). وجود این ویجت در قالب یعنی امتیاز روی صفحه دیده
    می‌شود ⇒ aggregateRating اسکیمای Product هم خروجی می‌گیرد (ProductTemplate::viewData) — قاعده‌ی گوگل: امتیازی
    که در داده‌ی ساختاریافته است باید روی صفحه هم باشد.
    «لینک به دیدگاه‌ها» به #reviews می‌رود؛ product.js زبانه‌ی دیدگاه‌ها را (اگر هست) باز و فوکوس می‌کند.
--}}
@include('artmentor::widgets._product-helpers')
@php
    $c  = is_array($content ?? null) ? $content : [];
    $ps = is_array($c['prStyle'] ?? null) ? $c['prStyle'] : [];
    $product = \Modules\ArtMentor\Support\ProductTemplate::product($loopRecord ?? null);
    $uid = pbProductWid($widget ?? [], 'pb-pr-');
    $sel = '#' . $uid;
    $rating = $product ? \Modules\ArtMentor\Support\ProductTemplate::rating($product) : ['avg' => 0, 'count' => 0];
    $hide = !empty($c['hideEmpty']) && $rating['count'] === 0;
    $label = trim((string) ($c['countLabel'] ?? 'دیدگاه')) ?: 'دیدگاه';
    $countText = $rating['count'] > 0 ? pbProductFa($rating['count']) . ' ' . $label : 'هنوز ' . $label . 'ی ثبت نشده';

    $bp = [[], [], []];
    // تراز (۳.۴ RULES.md؛ سایت RTL ⇒ راست = آغاز؛ «کشیده» = ستاره‌ها یک سر، تعداد سر دیگر)
    $alignMap = ['right' => 'flex-start', 'center' => 'center', 'left' => 'flex-end', 'justify' => 'space-between'];
    foreach (pbProductAlign($c) as $i => $a) {
        if ($a !== '') $bp[$i][] = [$sel, ['justify-content:' . $alignMap[$a]]];
    }
    if ($v = pbProductColor($ps['starColor'] ?? null)) $bp[0][] = [$sel, ['--pb-star:' . $v]];
    if ($v = pbProductColor($ps['emptyColor'] ?? null)) $bp[0][] = [$sel, ['--pb-star-empty:' . $v]];
    foreach (['' => 0, '_tablet' => 1, '_mobile' => 2] as $sfx => $i) {
        if (($v = pbProductSize($ps['starSize' . $sfx] ?? null)) !== null) $bp[$i][] = [$sel, ['--pb-star-size:' . $v]];
    }
    if (($v = pbProductSize($ps['starGap'] ?? null)) !== null) $bp[0][] = [$sel, ['--pb-star-gap:' . $v]];
    if ($v = pbProductColor($ps['textColor'] ?? null)) $bp[0][] = [$sel . ' .pb-pr__count', ['color:' . $v]];
    pbProductTypoRules($bp, $sel . ' .pb-pr__count', $ps['textTypography'] ?? null);
@endphp
{!! pbProductAssets() !!}
@if (!$product)
    {!! pbProductEmpty('امتیاز محصول') !!}
@elseif (!$hide)
{!! pbProductStyle($bp) !!}
<div class="pb-pr" id="{{ $uid }}">
    {!! pbProductStars((float) $rating['avg']) !!}
    @if ($rating['count'] > 0)
        <span class="pb-pr__avg" aria-hidden="true">{{ pbProductFa(rtrim(rtrim(number_format($rating['avg'], 1, '٫', ''), '0'), '٫')) }}</span>
    @endif
    @if (($c['showCount'] ?? true) !== false)
        @if (($c['linkToReviews'] ?? true) !== false)
            <a class="pb-pr__count" href="#reviews" data-pb-reviews-link>({{ $countText }})</a>
        @else
            <span class="pb-pr__count">({{ $countText }})</span>
        @endif
    @endif
</div>
@endif
