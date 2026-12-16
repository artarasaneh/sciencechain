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
                        <svg width="7" height="11" viewBox="0 0 7 11" aria-hidden="true"><path d="M7 1.4 5.6 0 0 5.5 5.6 11 7 9.6 2.9 5.5z"/></svg>
                    </button>
                </div>
                <div class="block-sale__link">
                    <a href="{{ route('shop.index') }}">مشاهده همه</a>
                </div>
                <div class="arrow block-sale__arrow block-sale__arrow--next arrow--next">
                    <button class="arrow__button" type="button">
                        <svg width="7" height="11" viewBox="0 0 7 11" aria-hidden="true"><path d="M0 1.4 1.4 0 7 5.5 1.4 11 0 9.6 4.1 5.5z"/></svg>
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
                                    : asset('images/placeholders/product.svg'));
                            $productUrl  = route('shop.show', $product->slug);
                            $discountPct = $item->discount_percent;
                        @endphp
                        <div class="block-sale__item">
                            <div class="product-card">
                                <div class="product-card__actions-list">
                                    <button class="product-card__action product-card__action--wishlist"
                                            type="button" aria-label="افزودن به علاقه‌مندی">
                                        <svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" aria-hidden="true"><path d="M8 13.8 2.6 8.4a3.3 3.3 0 0 1 4.7-4.7l.7.7.7-.7a3.3 3.3 0 0 1 4.7 4.7z"/></svg>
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
                                            {{ \App\Support\Price::number($item->sale_price) }} تومان
                                        </div>
                                        <div class="product-card__price product-card__price--old">
                                            {{ \App\Support\Price::number($product->price) }} تومان
                                        </div>
                                    </div>
                                    <a href="{{ $productUrl }}" class="product-card__addtocart-icon"
                                       aria-label="مشاهده محصول">
                                        <svg width="20" height="20" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 2h2.6l2.3 9.5h10.6L19 4.5H4.4"/><circle cx="7.5" cy="16.5" r="1.5"/><circle cx="15" cy="16.5" r="1.5"/></svg>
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
