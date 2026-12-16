{{--
    ویجت «تصاویر محصول» (product-images) — رندرر PHP سایت و کانواس (قانون ۴.۷). هم‌ارز JS: js/widgets/product-images.js
    رفتار (کیبورد، سوایپ، زوم، لایت‌باکس، تصویر متغیر): public/js/artmentor/product.js ‹ Gallery

    استانداردها:
    - همه‌ی تصاویر در HTML هستند (موتور جست‌وجو و بی‌جاوااسکریپت همه را می‌بیند)؛ فقط اولی با
      fetchpriority=high (نامزد LCP)، بقیه lazy. width/height و srcset از ResponsiveImage ⇒ بدون CLS.
    - الگوی carousel دسترس‌پذیر (WAI-ARIA APG): region با aria-roledescription، اسلاید = group «۱ از ۴»،
      دکمه‌های قبلی/بعدی با برچسب، تصاویر کوچک دکمه با aria-current. لایت‌باکس = <dialog> بومی (Esc، تله‌ی فوکوس).
    - RTL: «بعدی» در سمت چپ؛ کلید ← در RTL جلو می‌رود.
--}}
@include('artmentor::widgets._product-helpers')
@php
    $c  = is_array($content ?? null) ? $content : [];
    $ps = is_array($c['pimgStyle'] ?? null) ? $c['pimgStyle'] : [];
    $product = \Modules\ArtMentor\Support\ProductTemplate::product($loopRecord ?? null);
    $uid = pbProductWid($widget ?? [], 'pb-pg-');
    $sel = '#' . $uid;

    // 🐛 ۲۰۲۶-۱۲-۰۸ — مقدار پیش‌فرض قبلاً فقط داخل شرط بود ⇒ کلید نبود = شرط درست و بعد خواندن همان کلید ناموجود (warning)
    $thumbsPos = $c['thumbsPosition'] ?? 'bottom';
    if (! in_array($thumbsPos, ['bottom', 'side', 'none'], true)) {
        $thumbsPos = 'bottom';
    }
    // «نسبت تصویر اصلی» (main، پیش‌فرض از ۲۰۲۶-۱۲-۰۸): قاب = نسبت تصویر اول و بقیه کامل (contain) داخلش ⇒ عکس محصول
    // بریده نمی‌شود (قبلاً ۱:۱ + cover دو طرف عکس افقی را می‌برید). کلید نبود = main.
    $ratioRaw = (string) ($c['imageRatio'] ?? 'main');
    $ratio = preg_match('/^(\d+)\/(\d+)$/', $ratioRaw) ? $ratioRaw : (in_array($ratioRaw, ['auto', 'main'], true) ? $ratioRaw : '1/1');
    $fit = ($c['imageFit'] ?? ($ratio === 'main' ? 'contain' : 'cover')) === 'contain' ? 'contain' : 'cover';
    $cols = max(2, min(8, (int) ($c['thumbsColumns'] ?? 5)));
    $colsT = is_numeric($c['thumbsColumns_tablet'] ?? null) ? max(2, min(8, (int) $c['thumbsColumns_tablet'])) : null;
    $colsM = is_numeric($c['thumbsColumns_mobile'] ?? null) ? max(2, min(8, (int) $c['thumbsColumns_mobile'])) : null;

    $slides = [];
    if ($product) {
        $imgs = $product->relationLoaded('images') ? $product->images : $product->images()->get();
        // تصویر اصلی (is_main) همیشه اول — همان تصویری که og:image و اسکیما دارند
        $imgs = $imgs->sortByDesc(fn ($i) => (int) $i->is_main)->values();
        foreach ($imgs as $img) {
            $slides[] = ['path' => (string) $img->image_path, 'url' => asset('storage/' . ltrim((string) $img->image_path, '/')), 'alt' => trim((string) $img->alt) ?: (string) $product->title];
        }
        if (!$slides) {
            $modulePath = \Modules\Shop\Support\ProductImages::pathFor($product);
            $slides[] = $modulePath !== null
                ? ['path' => $modulePath, 'url' => asset('storage/' . $modulePath), 'alt' => (string) $product->title]
                : ['path' => null, 'url' => \Modules\Shop\Models\Product::PLACEHOLDER_IMAGE, 'alt' => (string) $product->title];
        }
    }
    $count = count($slides);
    $discount = $product ? (int) $product->discount_percent : 0;

    // sizes: ستون تصاویر در صفحه‌ی محصول معمولاً نیمی از عرض محتوا (موبایل تمام‌عرض)
    $sizes = '(max-width:' . PB_BREAKPOINT_MOBILE . 'px) 100vw, (max-width:' . PB_BREAKPOINT_TABLET . 'px) 60vw, 620px';

    $bp = [[], [], []];
    if ($ratio === 'main') {
        // نسبت تصویر اول، محدود به ۳:۴ تا ۱۶:۱۰ (عکس خیلی بلند/پهن قاب غیرعادی نسازد)؛ ابعاد خوانده نشد ⇒ ۱:۱
        [$mw, $mh] = !empty($slides[0]['path']) ? \App\Support\ImageAttrs::size($slides[0]['path']) : [0, 0];
        $r = ($mw > 0 && $mh > 0) ? max(0.75, min(1.6, $mw / $mh)) : 1.0;
        if (abs($r - 1.0) > 0.001) {
            $bp[0][] = [$sel . ' .pb-pg__slide', ['aspect-ratio:' . round($r, 4)]];
        }
    } elseif ($ratio === 'auto') {
        // «اصلی تصویر»: هر تصویر با نسبت خودش (قاب هم‌قد بلندترین تصویر)
        $bp[0][] = [$sel . ' .pb-pg__slide', ['aspect-ratio:auto', 'align-self:center']];
        $bp[0][] = [$sel . ' .pb-pg__img', ['height:auto']];
    } elseif ($ratio !== '1/1') {
        $bp[0][] = [$sel . ' .pb-pg__slide', ['aspect-ratio:' . $ratio]];
    }
    if ($fit === 'contain') $bp[0][] = [$sel . ' .pb-pg__img', ['object-fit:contain']];
    if (($v = pbProductSize($ps['radius'] ?? null)) !== null) $bp[0][] = [$sel . ' .pb-pg__stage', ['border-radius:' . $v]];
    if (($v = pbProductSize($ps['thumbRadius'] ?? null)) !== null) $bp[0][] = [$sel . ' .pb-pg__thumb', ['border-radius:' . $v]];
    if (($v = pbProductSize($ps['gap'] ?? null)) !== null) $bp[0][] = [$sel, ['--pb-pg-gap:' . $v]];
    if ($v = pbProductColor($ps['stageBg'] ?? null)) $bp[0][] = [$sel . ' .pb-pg__stage', ['background-color:' . $v]];
    if ($v = pbProductColor($ps['thumbBorder'] ?? null)) $bp[0][] = [$sel, ['--pb-pg-thumb-border:' . $v]];
    if ($v = pbProductColor($ps['thumbActive'] ?? null)) $bp[0][] = [$sel, ['--pb-pg-thumb-active:' . $v]];
    if ($v = pbProductColor($ps['badgeBg'] ?? null)) $bp[0][] = [$sel . ' .pb-pg__badge', ['background-color:' . $v]];
    if ($v = pbProductColor($ps['badgeColor'] ?? null)) $bp[0][] = [$sel . ' .pb-pg__badge', ['color:' . $v]];
    $bp[0][] = [$sel, ['--pb-pg-cols:' . $cols]];
    if ($colsT !== null) $bp[1][] = [$sel, ['--pb-pg-cols:' . $colsT]];
    if ($colsM !== null) $bp[2][] = [$sel, ['--pb-pg-cols:' . $colsM]];
@endphp
{!! pbProductAssets() !!}
@if (!$product)
    {!! pbProductEmpty('تصاویر محصول') !!}
@else
{!! pbProductStyle($bp) !!}
<div class="pb-pg pb-pg--thumbs-{{ $thumbsPos }}{{ $count > 1 ? '' : ' pb-pg--single' }}" id="{{ $uid }}" data-pb-product-gallery data-product-id="{{ $product->id }}"
     data-pbpg-zoom="{{ ($c['zoom'] ?? true) !== false ? '1' : '0' }}" data-pbpg-lightbox="{{ ($c['lightbox'] ?? true) !== false ? '1' : '0' }}">
    <div class="pb-pg__stage" role="region" aria-roledescription="گالری" aria-label="{{ 'تصاویر ' . $product->title }}">
        @if (($c['showBadge'] ?? true) !== false && $discount > 0)
            <span class="pb-pg__badge" data-pb-pg-badge>{{ pbProductFa($discount) }}٪ تخفیف</span>
        @endif
        @if (($c['zoom'] ?? true) !== false)
            {{-- لایه‌ی زوم: تصویر اصلی با اندازه‌ی واقعی (product.js)؛ فقط وقتی تصویر از قاب بزرگ‌تر است --}}
            <span class="pb-pg__zoom" aria-hidden="true"></span>
        @endif
        <div class="pb-pg__track" aria-live="polite">
            @foreach ($slides as $i => $s)
                <figure class="pb-pg__slide{{ $i === 0 ? ' is-active' : '' }}" role="group" aria-roledescription="تصویر" aria-label="{{ pbProductFa($i + 1) }} از {{ pbProductFa($count) }}" data-index="{{ $i }}" @if($i) aria-hidden="true" @endif>
                    <a class="pb-pg__link" href="{{ $s['url'] }}" data-pb-pg-open @if($i) tabindex="-1" @endif aria-label="{{ 'نمایش بزرگ: ' . $s['alt'] }}">
                        <img class="pb-pg__img" src="{{ $s['url'] }}" alt="{{ $s['alt'] }}"{!! $s['path'] ? \App\Support\ResponsiveImage::attrs($s['path'], $i === 0 && \App\Support\ResponsiveImage::claimFirst(), $sizes) : ($i ? ' loading="lazy" decoding="async"' : '') !!}>
                    </a>
                </figure>
            @endforeach
        </div>
        @if ($count > 1 && ($c['showArrows'] ?? true) !== false)
            <button type="button" class="pb-pg__nav pb-pg__nav--prev" data-pb-pg-prev aria-label="تصویر قبلی"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M9 6l6 6-6 6"/></svg></button>
            <button type="button" class="pb-pg__nav pb-pg__nav--next" data-pb-pg-next aria-label="تصویر بعدی"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M15 6l-6 6 6 6"/></svg></button>
        @endif
    </div>
    @if ($count > 1 && $thumbsPos !== 'none')
        <div class="pb-pg__thumbs" role="group" aria-label="تصاویر کوچک">
            @foreach ($slides as $i => $s)
                <button type="button" class="pb-pg__thumb{{ $i === 0 ? ' is-active' : '' }}" data-pb-pg-thumb="{{ $i }}" aria-label="{{ 'تصویر ' . pbProductFa($i + 1) }}" @if($i === 0) aria-current="true" @endif>
                    @php($thumbSet = $s['path'] ? \App\Support\ResponsiveImage::srcset($s['path']) : '')
                    <img src="{{ $s['url'] }}" alt="" width="120" height="120" loading="lazy" decoding="async"@if($thumbSet !== '') srcset="{{ $thumbSet }}" sizes="120px"@endif>
                </button>
            @endforeach
        </div>
    @endif
</div>
@endif
