{{--
    ویجت «ناوبری نوشته» (post-navigation) — رندرر PHP سایت و کانواس نسخه‌ی ۲ (قانون ۴.۷؛ ۲۰۲۶-۱۲-۰۹).
    قبلی/بعدی: Modules\ArtMentor\Support\PostNavigation (نوشته، محصول، یا نوشته‌ی نمونه روی برگه‌ی قالب).
    CSS پایه: public/css/artmentor/post-navigation.css — پیش‌فرض‌ها: js/widgets/post-navigation.js

    ساختار (راست‌به‌چپ: قبلی سمت راست، بعدی سمت چپ):
      nav.pb-postnav > .pb-postnav__prev > a[rel=prev] > .pb-postnav__arrow + .pb-postnav__text(.pb-postnav__label + .pb-postnav__title)
                     > .pb-postnav__sep (فقط با «حاشیه‌ها»)
                     > .pb-postnav__next > a[rel=next] > .pb-postnav__text + .pb-postnav__arrow
    طرفی که نوشته‌ای ندارد خالی می‌ماند (جایش حفظ می‌شود، مثل المنتور).
--}}
@include('artmentor::widgets._product-helpers')
@php

    $c  = is_array($content ?? null) ? $content : [];
    $st = is_array($c['pnStyle'] ?? null) ? $c['pnStyle'] : [];
    $uid = pbProductWid($widget ?? [], 'pb-pn-');
    $sel = '#' . $uid;

    $ctx = \Modules\ArtMentor\Support\PostNavigation::context($c, $loopRecord ?? null);
    $showLabel = ($c['showLabel'] ?? true) !== false;
    $showArrow = ($c['showArrow'] ?? true) !== false;
    $showTitle = ($c['showTitle'] ?? true) !== false;
    $borders   = ($c['showBorders'] ?? true) !== false;
    // دو آیکون جدا مثل المنتور؛ کلید نبود (داده‌ی بی‌مقدار) ⇒ پیش‌فرض، رشته‌ی خالی ⇒ بدون پیکان آن سمت
    $arrows = [
        'prev' => \Modules\ArtMentor\Support\NestedWidgets::icon($c['prevIcon'] ?? 'fa-solid fa-angle-right'),
        'next' => \Modules\ArtMentor\Support\NestedWidgets::icon($c['nextIcon'] ?? 'fa-solid fa-angle-left'),
    ];
    $labels = [
        'prev' => trim((string) ($c['prevLabel'] ?? 'قبلی')),
        'next' => trim((string) ($c['nextLabel'] ?? 'بعد')),
    ];
    $noun = $ctx['kind'] === 'products' ? 'محصول' : 'نوشته';

    $bp = [[], [], []];
    foreach (['labelColor' => '--pb-pn-label', 'labelColorHover' => '--pb-pn-label-h', 'titleColor' => '--pb-pn-title', 'titleColorHover' => '--pb-pn-title-h',
              'arrowColor' => '--pb-pn-arrow', 'arrowColorHover' => '--pb-pn-arrow-h', 'borderColor' => '--pb-pn-border'] as $k => $var) {
        if ($v = pbProductColor($st[$k] ?? null)) {
            $bp[0][] = [$sel, [$var . ':' . $v]];
        }
    }
    \Modules\ArtMentor\Support\NestedWidgets::sizeRule($bp, $sel, '--pb-pn-arrow-size:%s', $st, 'arrowSize');
    \Modules\ArtMentor\Support\NestedWidgets::sizeRule($bp, $sel, '--pb-pn-arrow-gap:%s', $st, 'arrowGap');
    \Modules\ArtMentor\Support\NestedWidgets::sizeRule($bp, $sel, '--pb-pn-border-w:%s', $st, 'borderWidth');
    \Modules\ArtMentor\Support\NestedWidgets::sizeRule($bp, $sel, '--pb-pn-spacing:%s', $st, 'borderSpacing');
    pbProductTypoRules($bp, $sel . ' .pb-postnav__label', $st['labelTypography'] ?? null);
    pbProductTypoRules($bp, $sel . ' .pb-postnav__title', $st['titleTypography'] ?? null);
@endphp
{!! \Modules\ArtMentor\Support\PostNavigation::assets() !!}
{!! pbProductStyle($bp) !!}
<nav class="pb-postnav{{ $borders ? ' pb-postnav--borders' : '' }}" id="{{ $uid }}" aria-label="ناوبری {{ $noun }}">
@foreach (['prev', 'next'] as $side)
    <div class="pb-postnav__{{ $side }}">
    @if ($ctx[$side])
        @php($pbPnText = $showLabel || $showTitle)
        <a class="pb-postnav__link" href="{{ $ctx[$side]['url'] }}" rel="{{ $side }}"@unless($pbPnText) aria-label="{{ ($side === 'prev' ? $noun . ' قبلی: ' : $noun . ' بعدی: ') . $ctx[$side]['title'] }}"@endunless>
            @if ($showArrow && $side === 'prev' && $arrows[$side] !== '')<span class="pb-postnav__arrow" aria-hidden="true">{!! $arrows[$side] !!}</span>@endif
            @if ($pbPnText)
            <span class="pb-postnav__text">
                @if ($showLabel && $labels[$side] !== '')<span class="pb-postnav__label">{{ $labels[$side] }}</span>@endif
                @if ($showTitle)<span class="pb-postnav__title">{{ $ctx[$side]['title'] }}</span>@endif
            </span>
            @endif
            @if ($showArrow && $side === 'next' && $arrows[$side] !== '')<span class="pb-postnav__arrow" aria-hidden="true">{!! $arrows[$side] !!}</span>@endif
        </a>
    @endif
    </div>
    @if ($side === 'prev' && $borders)<span class="pb-postnav__sep" aria-hidden="true"></span>@endif
@endforeach
</nav>
