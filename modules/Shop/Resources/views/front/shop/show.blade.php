@extends('frontend.layouts.theme')

{{-- عنوان سئوی دستی پنل محصول (product_metas) — Modules\Shop\Support\ProductSeo (۲۰۲۶-۱۲-۰۷) --}}
@section('title', \Modules\Shop\Support\ProductSeo::title($product) . ' | ' . site_name())

@section('content')
            {{-- breadcrumb --}}
            <div class="block-header block-header--has-breadcrumb block-header--has-title">
                <div class="container">
                    <div class="block-header__body">
                        <nav class="breadcrumb block-header__breadcrumb" aria-label="breadcrumb">
                            <ol class="breadcrumb__list">
                                <li class="breadcrumb__spaceship-safe-area" role="presentation"></li>
                                <li class="breadcrumb__item breadcrumb__item--parent breadcrumb__item--first">
                                    <a href="{{ route('home') }}" class="breadcrumb__item-link">خانه</a>
                                </li>
                                <li class="breadcrumb__item breadcrumb__item--parent">
                                    <a href="{{ route('shop.index') }}" class="breadcrumb__item-link">فروشگاه</a>
                                </li>
                                @foreach($product->categories->take(1) as $cat)
                                <li class="breadcrumb__item breadcrumb__item--parent">
                                    <a href="{{ \App\Support\Permalinks::productCategoryUrl($cat->slug) }}" class="breadcrumb__item-link">{{ $cat->name }}</a>
                                </li>
                                @endforeach
                                <li class="breadcrumb__item breadcrumb__item--current breadcrumb__item--last" aria-current="page">
                                    <span class="breadcrumb__item-link">{{ Str::limit($product->title, 40) }}</span>
                                </li>
                                <li class="breadcrumb__title-safe-area" role="presentation"></li>
                            </ol>
                        </nav>
                    </div>
                </div>
            </div>

            <div class="block">
                <div class="container">
                    <div class="product product--layout--full">
                        <div class="product__body">
                            <div class="product__card product__card--one"></div>
                            <div class="product__card product__card--two"></div>

                            {{-- گالری تصاویر --}}
                            <div class="product-gallery product-gallery--layout--product-full product__gallery" data-layout="product-full">
                                <div class="product-gallery__featured">
                                    @php
                                        // سایز 245x245 عمداً انتخاب شده، نه 500x500: تم دموی فعلی برای محصولات
                                        // ۵ و ۶ اصلاً فایل placeholder با سایز 500x500 ندارد (فقط تا 245x245) —
                                        // همان چیزی که باعث می‌شد گالری محصولاتی که هیچ تصویری آپلود نکرده‌اند
                                        // و id شان به این دو می‌رسید، عکس لود نکند. سایز 245x245 برای هر ۶ مورد
                                        // موجود است و دقیقاً همان سایزی است که front/shop/index.blade.php هم
                                        // برای همین fallback استفاده می‌کند.
                                        $placeholders = ['product-1-245x245.jpg','product-2-245x245.jpg','product-3-245x245.jpg','product-4-245x245.jpg','product-5-245x245.jpg','product-6-245x245.jpg'];
                                        $mainImg = $product->mainImage
                                            ? asset('storage/' . $product->mainImage->image_path)
                                            : theme_asset('images/products/' . $placeholders[$product->id % 6]);
                                        $allImages = $product->images->count()
                                            ? $product->images->map(fn($img) => asset('storage/' . $img->image_path))
                                            : collect([theme_asset('images/products/' . $placeholders[$product->id % 6])]);
                                    @endphp
                                    <div class="owl-carousel" id="product-gallery-main">
                                        @foreach($allImages as $imgUrl)
                                        <div class="image image--type--product">
                                            <div class="image__body">
                                                <img class="image__tag" src="{{ $imgUrl }}"
                                                     alt="{{ $product->title }}"
                                                     onerror="this.src='{{ theme_asset('images/products/' . $placeholders[$product->id % 6]) }}'">
                                            </div>
                                        </div>
                                        @endforeach
                                    </div>
                                </div>
                                @if($allImages->count() > 1)
                                <div class="product-gallery__thumbnails">
                                    <div class="d-flex flex-wrap gap-2 mt-2" id="product-thumbnails">
                                        @foreach($allImages as $i => $imgUrl)
                                        <div class="product-gallery__thumbnails-item {{ $i === 0 ? 'active' : '' }}"
                                             data-img="{{ $imgUrl }}" data-index="{{ $i }}">
                                            <img src="{{ $imgUrl }}" alt=""
                                                 onerror="this.src='{{ theme_asset('images/products/' . $placeholders[$product->id % 6]) }}'">
                                        </div>
                                        @endforeach
                                    </div>
                                </div>
                                @endif
                            </div>

                            {{-- هدر محصول --}}
                            <div class="product__header">
                                <h1 class="product__title">{{ $product->title }}</h1>
                            </div>

                            {{-- توضیح کوتاه --}}
                            @if($product->short_description)
                            <div class="product__main">
                                <div class="product__excerpt">{{ $product->short_description }}</div>
                            </div>
                            @endif

                            {{-- اطلاعات قیمت و خرید --}}
                            <div class="product__info">
                                <div class="product__info-card">
                                    <div class="product__info-body">

                                        {{-- بج --}}
                                        @if($product->compare_price && $product->compare_price > $product->price)
                                        @php $discount = round((1 - $product->price / $product->compare_price) * 100) @endphp
                                        <div class="product__badge tag-badge tag-badge--sale">{{ $discount }}٪ تخفیف</div>
                                        @elseif($product->is_featured)
                                        <div class="product__badge tag-badge tag-badge--hot">ویژه</div>
                                        @endif

                                        {{-- قیمت --}}
                                        @php
                                            // وضعیت اولیه‌ی موجودی: تنوعِ پیش‌فرض (یا اولین تنوع) اگر محصول
                                            // متغیر باشد، وگرنه خودِ محصول — دقیقاً همان منطقی که JS پایین
                                            // (updateStockUI) با تغییر تنوع دوباره اجرا می‌کند.
                                            $defaultVariation = $product->variations->firstWhere('is_default', true)
                                                ?? $product->variations->first();
                                            $initialInStock = $defaultVariation
                                                ? $defaultVariation->isInStock()
                                                : $product->isInStock();
                                        @endphp
                                        <div class="product__prices-stock">
                                            <div class="product__prices">
                                                @if($product->compare_price && $product->compare_price > $product->price)
                                                <div class="product__price product__price--old">
                                                    {{ number_format($product->compare_price) }} تومان
                                                </div>
                                                @endif
                                                <div class="product__price product__price--current" id="current-price">
                                                    {{ number_format($product->price) }} تومان
                                                </div>
                                            </div>
                                            <div class="status-badge status-badge--style--{{ $initialInStock ? 'success' : 'failure' }} product__stock status-badge--has-text" id="stock-badge">
                                                <div class="status-badge__body">
                                                    <div class="status-badge__text" id="stock-badge-text">
                                                        {{ $initialInStock ? 'موجود' : 'ناموجود' }}
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        {{-- متا: SKU --}}
                                        <div class="product__meta">
                                            <table>
                                                @if($product->sku)
                                                <tr><th>کد محصول</th><td>{{ $product->sku }}</td></tr>
                                                @endif
                                                @foreach($product->categories as $cat)
                                                <tr><th>دسته‌بندی</th><td><a href="{{ \App\Support\Permalinks::productCategoryUrl($cat->slug) }}">{{ $cat->name }}</a></td></tr>
                                                @endforeach
                                                @if($product->weight)
                                                <tr><th>وزن</th><td>{{ $product->weight }} گرم</td></tr>
                                                @endif
                                                {{-- مشخصات (ویژگی‌های انتخاب‌شده برای این محصول — چه در تنوع‌ها
                                                     استفاده بشن چه نه، دقیقاً مثل تب «اطلاعات بیشتر» ووکامرس) --}}
                                                @foreach($product->attributeLinks as $link)
                                                    @continue(! $link->attribute || empty($link->value_ids))
                                                    @php
                                                        $valueTexts = $link->attribute->values
                                                            ->whereIn('id', $link->value_ids)
                                                            ->pluck('value');
                                                    @endphp
                                                    @if($valueTexts->isNotEmpty())
                                                    <tr>
                                                        <th>{{ $link->attribute->name }}</th>
                                                        <td>{{ $valueTexts->implode('، ') }}</td>
                                                    </tr>
                                                    @endif
                                                @endforeach
                                            </table>
                                        </div>
                                    </div>

                                    {{-- فرم خرید --}}
                                    <div class="product-form product__form">
                                        <div class="product-form__body">
                                            {{-- تنوع‌ها --}}
                                            @if($product->variations->count() > 0)
                                            @php
                                                $attrGroups = [];
                                                foreach($product->variations as $v) {
                                                    $attrs = is_array($v->attributes) ? $v->attributes : (json_decode($v->attributes ?? '[]', true) ?? []);
                                                    foreach($attrs as $key => $val) {
                                                        $attrGroups[$key][$val] = true;
                                                    }
                                                }
                                                $varsJson = $product->variations->map(fn($v) => [
                                                    'id'         => $v->id,
                                                    'price'      => $v->price,
                                                    'stock'      => $v->stock,
                                                    'is_default' => $v->is_default,
                                                    'attributes' => (object)(is_array($v->attributes) ? $v->attributes : (json_decode($v->attributes ?? '[]', true) ?? [])),
                                                    'image'      => ! empty($v->images[0]) ? asset('storage/' . $v->images[0]) : null,
                                                    'in_stock'   => $v->isInStock(),
                                                ])->values()->toJson(JSON_UNESCAPED_UNICODE);
                                            @endphp
                                            <script>var productVariations = {!! $varsJson !!};</script>
                                            @foreach($attrGroups as $attrKey => $attrValues)
                                            <div class="product-form__row">
                                                <div class="product-form__title">{{ $attrKey }}</div>
                                                <div class="product-form__control">
                                                    <div class="input-radio-label">
                                                        <div class="input-radio-label__list">
                                                            @foreach(array_keys($attrValues) as $val)
                                                            <label class="input-radio-label__item">
                                                                <input type="radio" name="attr_{{ Str::slug($attrKey) }}"
                                                                       class="input-radio-label__input variation-attr"
                                                                       value="{{ $val }}"
                                                                       data-attr-key="{{ $attrKey }}"
                                                                       {{ $loop->first ? 'checked' : '' }}>
                                                                <span class="input-radio-label__title">{{ $val }}</span>
                                                            </label>
                                                            @endforeach
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            @endforeach
                                            @endif
                                        </div>
                                    </div>

                                    {{-- تعداد و افزودن به سبد --}}
                                    <div class="product__actions">
                                        <div class="product__actions-item product__actions-item--quantity">
                                            <div class="input-number">
                                                <div class="input-number__sub" id="qty-sub"></div>
                                                <input class="input-number__input form-control form-control-lg"
                                                       type="number" min="1" value="1" id="qty-input">
                                                <div class="input-number__add" id="qty-add"></div>
                                            </div>
                                        </div>
                                        <div class="product__actions-item product__actions-item--addtocart">
                                            <button class="btn btn-primary btn-lg btn-block" id="add-to-cart-btn"
                                                    data-product="{{ $product->id }}" {{ $initialInStock ? '' : 'disabled' }}>
                                                {{ $initialInStock ? 'افزودن به سبد خرید' : 'ناموجود' }}
                                            </button>
                                        </div>
                                    </div>
                                    <div id="add-to-cart-msg"></div>

                                    {{-- افزودن به مقایسه --}}
                                    @php $inCompare = in_array($product->id, session('compare_products', []), true); @endphp
                                    <form action="{{ route('shop.compare.toggle', $product) }}" method="POST" class="mt-2">
                                        @csrf
                                        <button type="submit" class="btn btn-sm {{ $inCompare ? 'btn-secondary' : 'btn-outline-secondary' }}">
                                            {{ $inCompare ? 'حذف از مقایسه' : 'افزودن به مقایسه' }}
                                        </button>
                                    </form>

                                    {{-- امکانات فروشگاه --}}
                                    <div class="product__shop-features shop-features">
                                        <ul class="shop-features__list">
                                            <li class="shop-features__item">
                                                <div class="shop-features__item-icon">
                                                    <svg width="40" height="40" viewBox="0 0 40 40" fill="none"><path d="M20 2C10.059 2 2 10.059 2 20s8.059 18 18 18 18-8.059 18-18S29.941 2 20 2zm0 4a14 14 0 110 28A14 14 0 0120 6zm-1 6v9.586l5.707 5.707-1.414 1.414L17 22.414V12h2z" fill="currentColor"/></svg>
                                                </div>
                                                <div class="shop-features__info">
                                                    <div class="shop-features__item-title">ارسال سریع</div>
                                                    <div class="shop-features__item-subtitle">در سریع‌ترین زمان ممکن</div>
                                                </div>
                                            </li>
                                            <li class="shop-features__divider" role="presentation"></li>
                                            <li class="shop-features__item">
                                                <div class="shop-features__item-icon">
                                                    <svg width="40" height="40" viewBox="0 0 40 40" fill="none"><path d="M20 2C10.059 2 2 10.059 2 20s8.059 18 18 18 18-8.059 18-18S29.941 2 20 2zm-2 26l-6-6 1.414-1.414L18 25.172l10.586-10.586L30 16 18 28z" fill="currentColor"/></svg>
                                                </div>
                                                <div class="shop-features__info">
                                                    <div class="shop-features__item-title">ضمانت اصالت کالا</div>
                                                    <div class="shop-features__item-subtitle">محصولات اصل و تضمین شده</div>
                                                </div>
                                            </li>
                                            <li class="shop-features__divider" role="presentation"></li>
                                            <li class="shop-features__item">
                                                <div class="shop-features__item-icon">
                                                    <svg width="40" height="40" viewBox="0 0 40 40" fill="none"><path d="M20 2C10.059 2 2 10.059 2 20s8.059 18 18 18 18-8.059 18-18S29.941 2 20 2zm1 5v14H10v-2h9V7h2zm-1 25c-1.1 0-2-.9-2-2s.9-2 2-2 2 .9 2 2-.9 2-2 2z" fill="currentColor"/></svg>
                                                </div>
                                                <div class="shop-features__info">
                                                    <div class="shop-features__item-title">۷ روز ضمانت بازگشت</div>
                                                    <div class="shop-features__item-subtitle">بدون قید و شرط</div>
                                                </div>
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- تب‌ها: توضیحات --}}
                    @if($product->description)
                    <div class="block-space block-space--layout--divider-nl"></div>
                    <div class="block">
                        <div class="product-tabs product-tabs--layout--full">
                            <div class="product-tabs__pane product-tabs__pane--active">
                                <div class="product-tabs__head">
                                    <ul class="product-tabs__list">
                                        <li class="product-tabs__item product-tabs__item--active">
                                            <a href="#">توضیحات محصول</a>
                                        </li>
                                    </ul>
                                </div>
                                <div class="product-tabs__content">
                                    <div class="product-tabs__pane product-tabs__pane--active">
                                        <div class="typography">
                                            {!! $product->description !!}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    @endif

                    {{-- محصولات مشابه --}}
                    @if($related->count() > 0)
                    <div class="block-space block-space--layout--divider-nl"></div>
                    <div class="block">
                        <div class="block-header block-header--has-title">
                            <div class="block-header__body">
                                <h2 class="block-header__title">محصولات مشابه</h2>
                            </div>
                        </div>
                        <div class="products-view__list products-list products-list--grid--4" data-layout="grid" data-with-features="false">
                            <div class="products-list__content">
                                @foreach($related as $rp)
                                @php
                                    $rpFallback = theme_asset('images/products/product-' . ($rp->id % 6 + 1) . '-245x245.jpg');
                                    $rpSrc = $rp->mainImage ? asset('storage/' . $rp->mainImage->image_path) : $rpFallback;
                                @endphp
                                <div class="products-list__item">
                                    <div class="product-card">
                                        <div class="product-card__image">
                                            <div class="image image--type--product">
                                                <a href="{{ route('shop.show', $rp->slug) }}" class="image__body">
                                                    <img class="image__tag" src="{{ $rpSrc }}" alt="{{ $rp->title }}"
                                                         onerror="this.onerror=null;this.src='{{ $rpFallback }}'">
                                                </a>
                                            </div>
                                        </div>
                                        <div class="product-card__info">
                                            <div class="product-card__name">
                                                <a href="{{ route('shop.show', $rp->slug) }}">{{ $rp->title }}</a>
                                            </div>
                                        </div>
                                        <div class="product-card__footer">
                                            <div class="product-card__prices">
                                                <div class="product-card__price product-card__price--current">
                                                    {{ number_format($rp->price) }} تومان
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                    @endif

                    <div class="block-space block-space--layout--before-footer"></div>
                </div>
            </div>
        <script>
        (function() {
            // تنوع‌های محصول
            var variations = (typeof productVariations !== 'undefined') ? productVariations : [];
            var selectedVariationId = null;

            function getSelectedAttrs() {
                var attrs = {};
                document.querySelectorAll('.variation-attr:checked').forEach(function(el) {
                    attrs[el.dataset.attrKey] = el.value;
                });
                return attrs;
            }

            function findVariation(attrs) {
                return variations.find(function(v) {
                    return Object.keys(attrs).every(function(k) { return v.attributes[k] === attrs[k]; });
                });
            }

            function updatePrice(v) {
                if (!v) return;
                selectedVariationId = v.id;
                var el = document.getElementById('current-price');
                if (el) el.textContent = new Intl.NumberFormat('fa-IR').format(v.price) + ' تومان';
            }

            // بج «موجود/ناموجود» و دکمه‌ی افزودن به سبد را با موجودیِ خودِ
            // متغیرِ انتخاب‌شده (v.in_stock — که سمت سرور از ProductVariation::isInStock()
            // محاسبه شده) هماهنگ می‌کند؛ کاملاً مستقل از موجودی بقیه‌ی متغیرها.
            function updateStockUI(v) {
                if (!v) return;
                var badge     = document.getElementById('stock-badge');
                var badgeText = document.getElementById('stock-badge-text');
                var btn       = document.getElementById('add-to-cart-btn');

                if (badge) {
                    badge.classList.toggle('status-badge--style--success', !!v.in_stock);
                    badge.classList.toggle('status-badge--style--failure', !v.in_stock);
                }
                if (badgeText) badgeText.textContent = v.in_stock ? 'موجود' : 'ناموجود';
                if (btn) {
                    btn.disabled = !v.in_stock;
                    btn.textContent = v.in_stock ? 'افزودن به سبد خرید' : 'ناموجود';
                }
            }

            // عکس متغیر انتخاب‌شده را در گالری نشان می‌دهد — بدون حذف هیچ‌کدام از
            // عکس‌های اصلی محصول؛ فقط یک اسلاید/thumbnail اختصاصیِ «عکس متغیر» را
            // (یک‌بار) می‌سازد/به‌روزرسانی می‌کند و به‌جای بقیه فعالش می‌کند. وقتی
            // متغیر انتخاب‌شده عکس مخصوص خودش را ندارد، به اولین عکس اصلی برمی‌گردد.
            function showVariationImage(v) {
                var gallery = document.getElementById('product-gallery-main');
                var thumbs  = document.getElementById('product-thumbnails');
                if (!gallery) return;

                var originalSlides = Array.prototype.slice.call(
                    gallery.querySelectorAll('.image:not([data-variation-slide])')
                );

                if (!v || !v.image) {
                    // بدون عکس اختصاصی: برگشت به اولین عکس اصلی محصول
                    gallery.querySelectorAll('.image').forEach(function(el) {
                        el.style.display = (el === originalSlides[0]) ? '' : 'none';
                    });
                    if (thumbs) {
                        var firstOriginalThumb = thumbs.querySelector('.product-gallery__thumbnails-item:not([data-variation-thumb])');
                        thumbs.querySelectorAll('.product-gallery__thumbnails-item').forEach(function(t) {
                            t.classList.toggle('active', t === firstOriginalThumb);
                        });
                    }
                    return;
                }

                var slide = gallery.querySelector('.image[data-variation-slide]');
                if (!slide) {
                    slide = document.createElement('div');
                    slide.className = 'image image--type--product';
                    slide.setAttribute('data-variation-slide', '1');
                    slide.innerHTML = '<div class="image__body"><img class="image__tag" alt=""></div>';
                    // عمداً آخر لیست اضافه می‌شود، نه اول: thumbnailهای اصلی از
                    // قبل با data-index ثابت (بر اساس ترتیب اولیه‌ی رندر PHP)
                    // ساخته و click-listenerشان یک‌بار در بارگذاری صفحه بسته شده
                    // — اضافه‌کردن به ابتدای لیست، ایندکس همه‌ی عکس‌های اصلی را
                    // یکی جابه‌جا می‌کرد و کلیک روی thumbnailهای قبلی را خراب می‌کرد.
                    gallery.appendChild(slide);
                }
                slide.querySelector('.image__tag').src = v.image;

                gallery.querySelectorAll('.image').forEach(function(el) {
                    el.style.display = (el === slide) ? '' : 'none';
                });

                if (thumbs) {
                    var thumb = thumbs.querySelector('.product-gallery__thumbnails-item[data-variation-thumb]');
                    if (!thumb) {
                        thumb = document.createElement('div');
                        thumb.className = 'product-gallery__thumbnails-item';
                        thumb.setAttribute('data-variation-thumb', '1');
                        thumb.innerHTML = '<img alt="">';
                        thumbs.appendChild(thumb);
                        // این thumbnail بعد از اجرای حلقه‌ی click-binding اصلی ساخته شده،
                        // پس باید جدا listener بگیرد؛ چون slide/thumb هر بار دوباره
                        // ساخته نمی‌شوند (فقط src‌شان آپدیت می‌شود)، همین یک‌بار کافی است.
                        thumb.addEventListener('click', function() {
                            gallery.querySelectorAll('.image').forEach(function(el) {
                                el.style.display = (el === slide) ? '' : 'none';
                            });
                            thumbs.querySelectorAll('.product-gallery__thumbnails-item').forEach(function(t) {
                                t.classList.toggle('active', t === thumb);
                            });
                        });
                    }
                    thumb.querySelector('img').src = v.image;
                    thumbs.querySelectorAll('.product-gallery__thumbnails-item').forEach(function(t) {
                        t.classList.toggle('active', t === thumb);
                    });
                }
            }

            document.querySelectorAll('.variation-attr').forEach(function(el) {
                el.addEventListener('change', function() {
                    var match = findVariation(getSelectedAttrs());
                    if (match) {
                        updatePrice(match);
                        showVariationImage(match);
                        updateStockUI(match);
                    }
                });
            });

            // init default variation
            if (variations.length) {
                var def = variations.find(function(v){ return v.is_default; }) || variations[0];
                if (def) { selectedVariationId = def.id; }
            }

            // تعداد
            var qtyInput = document.getElementById('qty-input');
            document.getElementById('qty-sub').addEventListener('click', function() {
                var v = parseInt(qtyInput.value) || 1;
                if (v > 1) qtyInput.value = v - 1;
            });
            document.getElementById('qty-add').addEventListener('click', function() {
                var v = parseInt(qtyInput.value) || 1;
                qtyInput.value = v + 1;
            });

            // گالری thumbnails
            document.querySelectorAll('.product-gallery__thumbnails-item').forEach(function(thumb) {
                thumb.addEventListener('click', function() {
                    var img = this.dataset.img;
                    var idx = parseInt(this.dataset.index);
                    var items = document.querySelectorAll('#product-gallery-main .image__tag');
                    if (items[idx]) {
                        // hide all, show clicked
                        items.forEach(function(i, n) {
                            i.closest('.image').style.display = n === idx ? '' : 'none';
                        });
                    }
                    document.querySelectorAll('.product-gallery__thumbnails-item').forEach(function(t) { t.classList.remove('active'); });
                    this.classList.add('active');
                });
            });
            // init: hide non-first gallery items
            var galleryItems = document.querySelectorAll('#product-gallery-main .image');
            galleryItems.forEach(function(item, i) { if (i > 0) item.style.display = 'none'; });

            // افزودن به سبد
            var btn = document.getElementById('add-to-cart-btn');
            var cartMiniUrl  = '{{ route('shop.cart.mini') }}';
            var cartIndexUrl = '{{ route('shop.cart.index') }}';

            function updateCartBadge(count, subtotal) {
                var badges = document.querySelectorAll('.js-cart-count');
                badges.forEach(function(b) {
                    b.textContent = count;
                    b.style.display = count > 0 ? '' : 'none';
                });
                var sub = document.querySelector('.js-cart-subtotal');
                if (sub) sub.textContent = count > 0 ? subtotal.toLocaleString('fa-IR') + ' تومان' : 'خالی';
            }

            function refreshDropcartShow(data) {
                var dc = document.getElementById('dropcart-container');
                if (!dc) return;
                var html = '';
                if (!data.items || data.items.length === 0) {
                    html = '<div style="padding:20px;text-align:center;color:#888;">سبد خرید خالی است</div>';
                    html += '<div class="dropcart__actions"><a href="' + cartIndexUrl + '" class="btn btn-secondary btn-sm">مشاهده سبد</a></div>';
                    dc.innerHTML = html; return;
                }
                html += '<ul class="dropcart__list">';
                data.items.forEach(function(item, i) {
                    if (i > 0) html += '<li class="dropcart__divider" role="presentation"></li>';
                    var img = item.image ? '<img class="image__tag" src="' + item.image + '" alt="">' : '<div style="width:70px;height:70px;background:#f5f5f5;border-radius:4px;"></div>';
                    html += '<li class="dropcart__item">';
                    html += '<div class="dropcart__item-image image image--type--product"><a class="image__body" href="#">' + img + '</a></div>';
                    html += '<div class="dropcart__item-info"><div class="dropcart__item-name">' + item.title.replace(/&/g,'&amp;').replace(/</g,'&lt;') + '</div>';
                    html += '<div class="dropcart__item-meta"><div class="dropcart__item-quantity">' + item.quantity + '</div>';
                    html += '<div class="dropcart__item-price">' + parseInt(item.line_total).toLocaleString('fa-IR') + ' تومان</div></div></div>';
                    html += '<button type="button" class="dropcart__item-remove js-dropcart-remove" data-item-id="' + item.id + '">';
                    html += '<svg width="10" height="10"><path d="M8.8,8.8L8.8,8.8c-0.4,0.4-1,0.4-1.4,0L5,6.4L2.6,8.8c-0.4,0.4-1,0.4-1.4,0l0,0c-0.4-0.4-0.4-1,0-1.4L3.6,5L1.2,2.6c-0.4-0.4-0.4-1,0-1.4l0,0c0.4-0.4,1-0.4,1.4,0L5,3.6l2.4-2.4c0.4-0.4,1-0.4,1.4,0l0,0c0.4,0.4,0.4,1,0,1.4L6.4,5l2.4,2.4C9.2,7.8,9.2,8.4,8.8,8.8z"/></svg></button></li>';
                });
                html += '</ul><div class="dropcart__totals"><table><tr><th>جمع</th><td>' + parseInt(data.subtotal).toLocaleString('fa-IR') + ' تومان</td></tr></table></div>';
                html += '<div class="dropcart__actions"><a href="' + cartIndexUrl + '" class="btn btn-secondary">مشاهده سبد</a></div>';
                dc.innerHTML = html;
            }

            function loadMiniCart() {
                fetch(cartMiniUrl, { headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content } })
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    updateCartBadge(data.count, data.subtotal);
                    refreshDropcartShow(data);
                });
            }

            // حذف از mini-cart
            document.addEventListener('click', function(e) {
                if (e.target.closest('.js-dropcart-remove')) {
                    var removeBtn = e.target.closest('.js-dropcart-remove');
                    var itemId = removeBtn.dataset.itemId;
                    var token  = document.querySelector('meta[name=csrf-token]').content;
                    fetch('/cart/' + itemId + '/remove', {
                        method: 'DELETE',
                        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': token }
                    })
                    .then(function(r) { return r.json(); })
                    .then(function(data) {
                        if (data.success) loadMiniCart();
                    });
                }
            });

            if (btn) {
                btn.addEventListener('click', function() {
                    var qty = parseInt(qtyInput.value) || 1;
                    var productId = btn.dataset.product;
                    var token = document.querySelector('meta[name=csrf-token]').content;
                    btn.disabled = true;
                    btn.textContent = 'در حال افزودن...';

                    fetch('/cart/add', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
                        body: JSON.stringify({ product_id: productId, quantity: qty, variation_id: selectedVariationId })
                    })
                    .then(function(r) { return r.json(); })
                    .then(function(data) {
                        btn.disabled = false;
                        btn.textContent = 'افزودن به سبد خرید';
                        var msg = document.getElementById('add-to-cart-msg');
                        if (data.success) {
                            msg.className = 'success';
                            msg.textContent = data.message || 'محصول به سبد اضافه شد.';
                            updateCartBadge(data.count, 0);
                            loadMiniCart();
                        } else {
                            msg.className = 'error';
                            msg.textContent = data.message || 'خطایی رخ داد.';
                        }
                        setTimeout(function() { msg.className = ''; msg.textContent = ''; }, 4000);
                    })
                    .catch(function() {
                        btn.disabled = false;
                        btn.textContent = 'افزودن به سبد خرید';
                        var msg = document.getElementById('add-to-cart-msg');
                        msg.className = 'error';
                        msg.textContent = 'خطا در اتصال. دوباره تلاش کنید.';
                    });
                });
            }
        })();
        </script>
        <!-- /content -->
@endsection
