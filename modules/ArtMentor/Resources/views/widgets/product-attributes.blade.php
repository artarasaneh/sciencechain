{{--
    ویجت «اطلاعات تکمیلی» (product-attributes) — رندرر PHP سایت و کانواس (قانون ۴.۷). هم‌ارز JS: js/widgets/product-attributes.js
    جدول ویژگی‌های محصول (رنگ، اندازه، جنس، …) + وزن و ابعاد — ProductTemplate::attributeRows (همان داده‌ی زبانه‌ی
    «اطلاعات تکمیلی» در ویجت «زبانه‌های محصول»). <table> با <th scope="row"> ⇒ صفحه‌خوان عنوان هر ردیف را می‌خواند.
--}}
@include('artmentor::widgets._product-helpers')
@php
    $c  = is_array($content ?? null) ? $content : [];
    $ps = is_array($c['paStyle'] ?? null) ? $c['paStyle'] : [];
    $product = \Modules\ArtMentor\Support\ProductTemplate::product($loopRecord ?? null);
    $uid = pbProductWid($widget ?? [], 'pb-pa-');
    $sel = '#' . $uid;
    $rows = $product ? \Modules\ArtMentor\Support\ProductTemplate::attributeRows($product, ($c['showWeight'] ?? true) !== false, ($c['showDimensions'] ?? true) !== false) : [];

    $bp = [[], [], []];
    if ($v = pbProductColor($ps['labelColor'] ?? null)) $bp[0][] = [$sel . ' th', ['color:' . $v]];
    if ($v = pbProductColor($ps['valueColor'] ?? null)) $bp[0][] = [$sel . ' td', ['color:' . $v]];
    if ($v = pbProductColor($ps['borderColor'] ?? null)) $bp[0][] = [$sel, ['--pb-pa-border:' . $v]];
    if ($v = pbProductColor($ps['stripeBg'] ?? null)) $bp[0][] = [$sel, ['--pb-pa-stripe:' . $v]];
    if (($v = pbProductSize($ps['cellPadding'] ?? null)) !== null) $bp[0][] = [$sel, ['--pb-pa-pad:' . $v]];
    pbProductTypoRules($bp, $sel . ' th', $ps['labelTypography'] ?? null);
    pbProductTypoRules($bp, $sel . ' td', $ps['valueTypography'] ?? null);
@endphp
{!! pbProductAssets() !!}
@if (!$product)
    {!! pbProductEmpty('اطلاعات تکمیلی') !!}
@elseif ($rows)
{!! pbProductStyle($bp) !!}
@include('artmentor::widgets._product-attributes-table', ['rows' => $rows, 'uid' => $uid, 'striped' => ($c['striped'] ?? true) !== false])
@endif
