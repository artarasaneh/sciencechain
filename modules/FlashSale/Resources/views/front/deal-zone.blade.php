{{--
    بخش Deal Zone با داده‌های واقعی از ماژول FlashSale
    متغیرها: $sale (FlashSale model با items.product.mainImage eager-loaded)
--}}
<div class="block-space block-space--layout--divider-nl"></div>
<div class="block block-sale" id="flash-sale-block">
    <div class="block-sale__content">
        <div class="block-sale__header">
            <div class="block-sale__title">{{ $sale->title }}</div>
            @if($sale->subtitle)
            <div class="block-sale__subtitle">{{ $sale->subtitle }}</div>
            @endif
            <div class="block-sale__timer"
                 data-ends-at="{{ $sale->ends_at->timestamp }}"
                 id="flash-sale-timer">
                <div class="timer">
                    <div class="timer__part">
                        <div class="timer__part-value timer__part-value--days">00</div>
                        <div class="timer__part-label">روز</div>
                    </div>
                    <div class="timer__dots"></div>
                    <div class="timer__part">
                        <div class="timer__part-value timer__part-value--hours">00</div>
                        <div class="timer__part-label">ساعت</div>
                    </div>
                    <div class="timer__dots"></div>
                    <div class="timer__part">
                        <div class="timer__part-value timer__part-value--minutes">00</div>
                        <div class="timer__part-label">دقیقه</div>
                    </div>
                    <div class="timer__dots"></div>
                    <div class="timer__part">
                        <div class="timer__part-value timer__part-value--seconds">00</div>
                        <div class="timer__part-label">ثانیه</div>
                    </div>
                </div>
            </div>
            <div class="block-sale__controls">
                <div class="arrow block-sale__arrow block-sale__arrow--prev arrow--prev">
                    <button class="arrow__button" type="button">
                        <svg width="7" height="11"><path d="M6.7,0.3L6.7,0.3c-0.4-0.4-0.9-0.4-1.3,0L0,5.5l5.4,5.2c0.4,0.4,0.9,0.3,1.3,0l0,0c0.4-0.4,0.4-1,0-1.3l-4-3.9l4-3.9C7.1,1.2,7.1,0.6,6.7,0.3z"/></svg>
                    </button>
                </div>
                <div class="block-sale__link">
                    <a href="{{ route('shop.index') }}">مشاهده همه</a>
                </div>
                <div class="arrow block-sale__arrow block-sale__arrow--next arrow--next">
                    <button class="arrow__button" type="button">
                        <svg width="7" height="11"><path d="M0.3,10.7L0.3,10.7c0.4,0.4,0.9,0.4,1.3,0L7,5.5L1.6,0.3C1.2-0.1,0.7,0,0.3,0.3l0,0c-0.4,0.4-0.4,1,0,1.3l4,3.9l-4,3.9C-0.1,9.8-0.1,10.4,0.3,10.7z"/></svg>
                    </button>
                </div>
                <div class="decor block-sale__header-decor decor--type--center">
                    <div class="decor__body">
                        <div class="decor__start"></div>
                        <div class="decor__end"></div>
                        <div class="decor__center"></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="block-sale__body">
            <div class="decor block-sale__body-decor decor--type--bottom">
                <div class="decor__body">
                    <div class="decor__start"></div>
                    <div class="decor__end"></div>
                    <div class="decor__center"></div>
                </div>
            </div>
            <div class="block-sale__image"
                 style="background-image: url('{{ $sale->background_url }}');"></div>
            <div class="container">
                <div class="block-sale__carousel">
                    <div class="owl-carousel">
                        @foreach($sale->items as $item)
                        @php
                            $product   = $item->product;
                            if (!$product) continue;
                            $imgUrl    = $product->mainImage
                                ? asset('storage/' . $product->mainImage->image_path)
                                : ($product->image
                                    ? \Illuminate\Support\Facades\Storage::disk('public')->url($product->image)
                                    : theme_asset('images/products/product-1-245x245.jpg'));
                            $productUrl  = route('shop.show', $product->slug);
                            $discountPct = $item->discount_percent;
                        @endphp
                        <div class="block-sale__item">
                            <div class="product-card">
                                <div class="product-card__actions-list">
                                    <button class="product-card__action product-card__action--wishlist"
                                            type="button" aria-label="افزودن به علاقه‌مندی">
                                        <svg width="16" height="16">
                                            <path d="M13.9,8.4l-5.4,5.4c-0.3,0.3-0.7,0.3-1,0L2.1,8.4c-1.5-1.5-1.5-3.8,0-5.3C2.8,2.4,3.8,2,4.8,2s1.9,0.4,2.6,1.1L8,3.7l0.6-0.6C9.3,2.4,10.3,2,11.3,2c1,0,1.9,0.4,2.6,1.1C15.4,4.6,15.4,6.9,13.9,8.4z"/>
                                        </svg>
                                    </button>
                                </div>
                                <div class="product-card__image">
                                    <div class="image image--type--product">
                                        <a href="{{ $productUrl }}" class="image__body">
                                            <img class="image__tag" src="{{ $imgUrl }}" alt="{{ $product->title }}">
                                        </a>
                                    </div>
                                </div>
                                <div class="product-card__info">
                                    <div class="product-card__name">
                                        <div>
                                            @if($discountPct > 0)
                                            <div class="product-card__badges">
                                                <div class="tag-badge tag-badge--sale">{{ $discountPct }}%</div>
                                            </div>
                                            @endif
                                            <a href="{{ $productUrl }}">{{ $product->title }}</a>
                                        </div>
                                    </div>
                                    @if($product->sku)
                                    <div class="product-card__meta">
                                        <span class="product-card__meta-title">کد:</span> {{ $product->sku }}
                                    </div>
                                    @endif
                                </div>
                                <div class="product-card__footer">
                                    <div class="product-card__prices">
                                        <div class="product-card__price product-card__price--new">
                                            {{ number_format($item->sale_price) }} تومان
                                        </div>
                                        <div class="product-card__price product-card__price--old">
                                            {{ number_format($product->price) }} تومان
                                        </div>
                                    </div>
                                    <a href="{{ $productUrl }}" class="product-card__addtocart-icon"
                                       aria-label="مشاهده محصول">
                                        <svg width="20" height="20">
                                            <circle cx="7" cy="17" r="2"/><circle cx="15" cy="17" r="2"/>
                                            <path d="M20,4.4V5l-1.8,6.3c-0.1,0.4-0.5,0.7-1,0.7H6.7c-0.4,0-0.8-0.3-1-0.7L3.3,3.9C3.1,3.3,2.6,3,2.1,3H0.4C0.2,3,0,2.8,0,2.6V1.4C0,1.2,0.2,1,0.4,1h2.5c1,0,1.8,0.6,2.1,1.6L5.1,3l2.3,6.8c0,0.1,0.2,0.2,0.3,0.2h8.6c0.1,0,0.3-0.1,0.3-0.2l1.3-4.4C17.9,5.2,17.7,5,17.5,5H9.4C9.2,5,9,4.8,9,4.6V3.4C9,3.2,9.2,3,9.4,3h9.2C19.4,3,20,3.6,20,4.4z"/>
                                        </svg>
                                    </a>
                                </div>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
/* تایمر واقعی بر اساس ends_at از سرور */
$(function () {
    var timerEl  = $('#flash-sale-timer');
    if (!timerEl.length) return;

    var endsAt   = parseInt(timerEl.data('ends-at'), 10) * 1000;
    var interval;

    var pad = function (n) { return String(Math.floor(n)).padStart(2, '0'); };

    var tick = function () {
        var left = Math.max(0, Math.floor((endsAt - Date.now()) / 1000));
        var d    = Math.floor(left / 86400);
        var h    = Math.floor((left % 86400) / 3600);
        var m    = Math.floor((left % 3600) / 60);
        var s    = left % 60;

        timerEl.find('.timer__part-value--days').text(pad(d));
        timerEl.find('.timer__part-value--hours').text(pad(h));
        timerEl.find('.timer__part-value--minutes').text(pad(m));
        timerEl.find('.timer__part-value--seconds').text(pad(s));

        if (left <= 0) {
            clearInterval(interval);
            $('#flash-sale-block').slideUp(400); /* مخفی شدن با اتمام حراج */
        }
    };

    tick();
    interval = setInterval(tick, 1000);
});
</script>
@endpush
