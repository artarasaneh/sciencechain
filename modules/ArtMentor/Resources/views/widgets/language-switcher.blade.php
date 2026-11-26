{{--
    ویجت «سوییچر زبان» — رندرر PHP (قانون ۴.۷). هم‌ارز JS: js/widgets/language-switcher.js

    خودِ لیست زبان‌ها و لینک‌هایش در پارشال مشترک `translation::switcher` ساخته می‌شود — همان
    پارشالی که ویجت هسته (`widgets/types/language-switcher.blade.php`) و کامپوننت
    `<x-language-switcher />` هم از آن استفاده می‌کنند (منبع واحد).

    بدون ماژول «چندزبانگی» یا با یک زبان، عمداً **هیچ** خروجی ندارد (قانون ۴.۵).
--}}
@php
    $c = $content ?? [];
    $pbLsStyle = ($c['style'] ?? 'inline') === 'dropdown' ? 'dropdown' : 'inline';
@endphp
@if(module_active('translation') && view()->exists('translation::switcher'))
    @include('translation::switcher', [
        'style'     => $pbLsStyle,
        'showFlag'  => ($c['showFlag'] ?? true) ? true : false,
        'labelMode' => ($c['labelMode'] ?? 'native') === 'code' ? 'code' : 'native',
    ])
@endif
