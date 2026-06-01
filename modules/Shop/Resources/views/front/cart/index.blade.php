<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>سبد خرید | {{ config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ theme_asset('vendor/bootstrap/css/bootstrap.css') }}">
    <link rel="stylesheet" href="{{ theme_asset('css/style.rtl.css') }}">
    <link rel="stylesheet" href="{{ theme_asset('css/style.header-classic-variant-one.rtl.css') }}" media="(min-width: 1200px)">
    <link rel="stylesheet" href="{{ theme_asset('css/style.mobile-header-variant-one.rtl.css') }}" media="(max-width: 1199px)">
    <link rel="stylesheet" href="{{ theme_asset('vendor/fontawesome/css/all.min.css') }}">
    <style>
        body { font-family: 'Vazirmatn', sans-serif; }
        .cart-table img { width: 80px; height: 80px; object-fit: cover; border-radius: 4px; }
        .input-number { display:flex; align-items:center; border:1px solid #ddd; border-radius:4px; overflow:hidden; width:110px; }
        .input-number__input { border:none; text-align:center; width:100%; padding:5px 0; outline:none; font-size:.9rem; }
        .input-number__add, .input-number__sub { width:30px; height:34px; display:flex; align-items:center; justify-content:center; background:#f5f5f5; cursor:pointer; user-select:none; font-size:1rem; }
        .input-number__add:hover, .input-number__sub:hover { background:#eee; }
        .cart__empty { text-align:center; padding:80px 0; }
    </style>
</head>
<body>
<div class="site">

    {{-- هدر کوچک --}}
    <header class="site__header d-none d-lg-block">
        <div class="header">
            <div class="header__megamenu-area megamenu-area"></div>
            <div class="header__topbar-start-bg"></div>
            <div class="header__topbar-end-bg"></div>
            <div class="header__topbar-start">
                <div class="topbar topbar--spaceship-start">
                    <div class="topbar__item-text">
                        <a href="{{ route('home') }}" class="topbar__link">{{ config('app.name') }}</a>
                    </div>
                </div>
            </div>
            <div class="header__logo">
                <div class="logo">
                    <a href="{{ route('home') }}" class="logo__image">
                        <span style="font-size:1.3rem;font-weight:700;color:#e52727;">{{ config('app.name') }}</span>
                    </a>
                </div>
            </div>
            <div class="header__search">
                <form action="{{ route('search') }}" method="GET" class="search search--location--header">
                    <div class="search__body">
                        <input class="search__input" name="q" placeholder="جستجوی محصول..." value="{{ request('q') }}">
                        <button class="search__button search__button--start" type="submit" aria-label="جستجو">
                            <svg class="search__button-icon" width="20" height="20">
                                <path d="M19.2,17.8c0,0-0.2,0.5-0.5,0.8c-0.4,0.4-0.9,0.6-0.9,0.6s-0.9,0.7-2.8-1.6c-1.1-1.4-2.2-2.8-3.1-3.9C10.9,14.5,9.5,15,8,15c-3.9,0-7-3.1-7-7s3.1-7,7-7s7,3.1,7,7c0,1.5-0.5,2.9-1.3,4c1.1,0.8,2.5,2,4,3.1C20,16.8,19.2,17.8,19.2,17.8z M8,3C5.2,3,3,5.2,3,8c0,2.8,2.2,5,5,5c2.8,0,5-2.2,5-5C13,5.2,10.8,3,8,3z"/>
                            </svg>
                        </button>
                    </div>
                </form>
            </div>
            <div class="header__indicators">
                @php
                    try {
                        $hCount = app(\Modules\Shop\Services\CartService::class)->count();
                        $hSub   = app(\Modules\Shop\Services\CartService::class)->summary()['subtotal'];
                        $hItems = app(\Modules\Shop\Services\CartService::class)->getCart()->items;
                    } catch (\Throwable) { $hCount = 0; $hSub = 0; $hItems = collect(); }
                    $hSummary = ['subtotal' => $hSub];
                @endphp
                <div class="indicator indicator--trigger--click">
                    <a href="{{ route('shop.cart.index') }}" class="indicator__button">
                        <span class="indicator__icon">
                            <svg width="32" height="32">
                                <circle cx="10.5" cy="27.5" r="2.5"/><circle cx="23.5" cy="27.5" r="2.5"/>
                                <path d="M26.4,21H11.2C10,21,9,20.2,8.8,19.1L5.4,4.8C5.3,4.3,4.9,4,4.4,4H1C0.4,4,0,3.6,0,3s0.4-1,1-1h3.4C5.8,2,7,3,7.3,4.3l3.4,14.3c0.1,0.2,0.3,0.4,0.5,0.4h15.2c0.2,0,0.4-0.1,0.5-0.4l3.1-10c0.1-0.2,0-0.4-0.1-0.4C29.8,8.1,29.7,8,29.5,8H14c-0.6,0-1-0.4-1-1s0.4-1,1-1h15.5c0.8,0,1.5,0.4,2,1c0.5,0.6,0.6,1.5,0.4,2.2l-3.1,10C28.5,20.3,27.5,21,26.4,21z"/>
                            </svg>
                            <span class="indicator__counter js-cart-count" style="{{ $hCount > 0 ? '' : 'display:none' }}">{{ $hCount }}</span>
                        </span>
                        <span class="indicator__title">سبد خرید</span>
                        <span class="indicator__value js-cart-subtotal">{{ $hCount > 0 ? number_format($hSub) . ' تومان' : 'خالی' }}</span>
                    </a>
                    <div class="indicator__content">
                        <div class="dropcart" id="dropcart-container">
                            @include('frontend.shop._dropcart', ['headerItems' => $hItems, 'headerSummary' => $hSummary])
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <div class="site__body">
        {{-- breadcrumb --}}
        <div class="block-header block-header--has-breadcrumb block-header--has-title">
            <div class="container">
                <div class="block-header__body">
                    <nav class="breadcrumb block-header__breadcrumb" aria-label="breadcrumb">
                        <ol class="breadcrumb__list">
                            <li class="breadcrumb__item breadcrumb__item--parent">
                                <a href="{{ route('home') }}" class="breadcrumb__item-link">خانه</a>
                            </li>
                            <li class="breadcrumb__item breadcrumb__item--parent">
                                <a href="{{ route('shop.index') }}" class="breadcrumb__item-link">فروشگاه</a>
                            </li>
                            <li class="breadcrumb__item breadcrumb__item--active">
                                <a href="{{ route('shop.cart.index') }}" class="breadcrumb__item-link">سبد خرید</a>
                            </li>
                        </ol>
                    </nav>
                    <h1 class="block-header__title">سبد خرید</h1>
                </div>
            </div>
        </div>

        <div class="block">
            <div class="container">

                {{-- پیام موفقیت / خطا --}}
                @if(session('success'))
                    <div class="alert alert-success mb-4">{{ session('success') }}</div>
                @endif
                @if(session('error'))
                    <div class="alert alert-danger mb-4">{{ session('error') }}</div>
                @endif

                @if($cart->isEmpty())
                    {{-- سبد خالی --}}
                    <div class="cart__empty">
                        <svg xmlns="http://www.w3.org/2000/svg" width="100" height="100" viewBox="0 0 100 100" fill="none">
                            <circle cx="35" cy="82" r="8" stroke="#ccc" stroke-width="4"/>
                            <circle cx="75" cy="82" r="8" stroke="#ccc" stroke-width="4"/>
                            <path d="M5 10H18L32 60H78L90 25H25" stroke="#ccc" stroke-width="4" stroke-linecap="round"/>
                        </svg>
                        <h3 class="mt-4 mb-2" style="color:#999;">سبد خرید خالی است</h3>
                        <p class="text-muted mb-4">هنوز محصولی به سبد خرید اضافه نکرده‌اید.</p>
                        <a href="{{ route('shop.index') }}" class="btn btn-primary">بازگشت به فروشگاه</a>
                    </div>
                @else
                    <div class="row">
                        {{-- جدول سبد خرید --}}
                        <div class="col-12 col-lg-8">
                            <table class="cart-table">
                                <thead class="cart-table__head">
                                    <tr>
                                        <th class="cart-table__column cart-table__column--image">تصویر</th>
                                        <th class="cart-table__column cart-table__column--product">محصول</th>
                                        <th class="cart-table__column cart-table__column--price">قیمت</th>
                                        <th class="cart-table__column cart-table__column--quantity">تعداد</th>
                                        <th class="cart-table__column cart-table__column--total">جمع</th>
                                        <th class="cart-table__column cart-table__column--remove"></th>
                                    </tr>
                                </thead>
                                <tbody class="cart-table__body">
                                    @foreach($cart->items as $item)
                                    <tr class="cart-table__row" id="cart-row-{{ $item->id }}" data-price="{{ $item->price }}">
                                        {{-- تصویر --}}
                                        <td class="cart-table__column cart-table__column--image">
                                            <div class="image image--type--product">
                                                <a href="#" class="image__body">
                                                    @if($item->product->main_image_url ?? null)
                                                        <img src="{{ $item->product->main_image_url }}" alt="{{ $item->product->title }}">
                                                    @else
                                                        <div style="width:80px;height:80px;background:#f5f5f5;border-radius:4px;"></div>
                                                    @endif
                                                </a>
                                            </div>
                                        </td>

                                        {{-- نام محصول --}}
                                        <td class="cart-table__column cart-table__column--product">
                                            <a href="#" class="cart-table__product-name">{{ $item->product->title }}</a>
                                            @if($item->variation)
                                                <ul class="cart-table__options">
                                                    <li>{{ $item->variation->name }}</li>
                                                </ul>
                                            @endif
                                        </td>

                                        {{-- قیمت واحد --}}
                                        <td class="cart-table__column cart-table__column--price" data-title="قیمت">
                                            {{ number_format($item->price) }} تومان
                                        </td>

                                        {{-- تعداد --}}
                                        <td class="cart-table__column cart-table__column--quantity" data-title="تعداد">
                                            <div class="input-number">
                                                <button type="button" class="input-number__sub js-qty-change"
                                                        data-item-id="{{ $item->id }}"
                                                        data-action="decrease">−</button>
                                                <input class="input-number__input js-qty-input"
                                                       type="number"
                                                       min="1" max="100"
                                                       value="{{ $item->quantity }}"
                                                       data-item-id="{{ $item->id }}">
                                                <button type="button" class="input-number__add js-qty-change"
                                                        data-item-id="{{ $item->id }}"
                                                        data-action="increase">+</button>
                                            </div>
                                        </td>

                                        {{-- جمع ردیف --}}
                                        <td class="cart-table__column cart-table__column--total" data-title="جمع">
                                            <span class="js-row-total" data-item-id="{{ $item->id }}">
                                                {{ number_format($item->line_total) }} تومان
                                            </span>
                                        </td>

                                        {{-- حذف --}}
                                        <td class="cart-table__column cart-table__column--remove">
                                            <button type="button"
                                                    class="cart-table__remove btn btn-sm btn-icon btn-muted js-remove-item"
                                                    data-item-id="{{ $item->id }}"
                                                    title="حذف">
                                                <svg width="12" height="12">
                                                    <path d="M10.8,10.8L10.8,10.8c-0.4,0.4-1,0.4-1.4,0L6,7.4L2.6,10.8c-0.4,0.4-1,0.4-1.4,0l0,0c-0.4-0.4-0.4-1,0-1.4L4.6,6L1.2,2.6c-0.4-0.4-0.4-1,0-1.4l0,0c0.4-0.4,1-0.4,1.4,0L6,4.6l3.4-3.4c0.4-0.4,1-0.4,1.4,0l0,0c0.4,0.4,0.4,1,0,1.4L7.4,6l3.4,3.4C11.2,9.8,11.2,10.4,10.8,10.8z"/>
                                                </svg>
                                            </button>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>

                            {{-- دکمه‌های پایین جدول --}}
                            <div class="cart__actions mt-3 d-flex justify-content-between flex-wrap gap-2">
                                <a href="{{ route('shop.index') }}" class="btn btn-light">
                                    ← ادامه خرید
                                </a>
                                <form action="{{ route('shop.cart.clear') }}" method="POST">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger btn-sm"
                                            onclick="return confirm('سبد خرید پاک شود؟')">
                                        پاک کردن سبد
                                    </button>
                                </form>
                            </div>

                            {{-- کد تخفیف --}}
                            <div class="cart__coupon-form mt-4">
                                <form action="{{ route('shop.cart.coupon.apply') }}" method="POST" class="d-flex gap-2">
                                    @csrf
                                    <input type="text" name="code" class="form-control"
                                           placeholder="کد تخفیف"
                                           value="{{ $summary['coupon_code'] ?? '' }}"
                                           style="max-width:200px;">
                                    <button type="submit" class="btn btn-secondary">اعمال</button>
                                    @if(!empty($summary['coupon_code']))
                                        <form action="{{ route('shop.cart.coupon.remove') }}" method="POST" class="d-inline">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-outline-secondary">حذف کوپن</button>
                                        </form>
                                    @endif
                                </form>
                            </div>
                        </div>

                        {{-- خلاصه سفارش --}}
                        <div class="col-12 col-lg-4 mt-4 mt-lg-0">
                            <div class="card" id="cart-totals">
                                <div class="card-body">
                                    <h5 class="card-title mb-3">خلاصه سفارش</h5>
                                    <table class="table table-sm">
                                        <tbody>
                                            <tr>
                                                <th>جمع کالاها</th>
                                                <td class="text-end js-summary-subtotal">
                                                    {{ number_format($summary['subtotal']) }} تومان
                                                </td>
                                            </tr>
                                            @if($summary['discount'] > 0)
                                            <tr class="text-success">
                                                <th>تخفیف</th>
                                                <td class="text-end">−{{ number_format($summary['discount']) }} تومان</td>
                                            </tr>
                                            @endif
                                            @if($summary['shipping'] > 0)
                                            <tr>
                                                <th>ارسال</th>
                                                <td class="text-end">{{ number_format($summary['shipping']) }} تومان</td>
                                            </tr>
                                            @endif
                                            <tr class="fw-bold border-top">
                                                <th>مجموع</th>
                                                <td class="text-end js-summary-total">
                                                    {{ number_format($summary['total']) }} تومان
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>

                                    @auth
                                        <a href="{{ route('shop.checkout.address') }}"
                                           class="btn btn-primary w-100 mt-2">ادامه و پرداخت</a>
                                    @else
                                        <a href="{{ route('login') }}"
                                           class="btn btn-primary w-100 mt-2">ورود برای پرداخت</a>
                                    @endauth
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Footer ساده --}}
    <footer class="site__footer">
        <div class="site-footer">
            <div class="site-footer__bottom">
                <div class="container">
                    <div class="site-footer__bottom-row">
                        <div class="site-footer__copyright">
                            © {{ date('Y') }} {{ config('app.name') }} — تمامی حقوق محفوظ است.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </footer>
</div>

<script src="{{ theme_asset('vendor/jquery/jquery.min.js') }}"></script>
<script src="{{ theme_asset('vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
<script src="{{ theme_asset('js/main.js') }}"></script>

<script>
(function($) {
    var CSRF          = $('meta[name="csrf-token"]').attr('content');
    var cartRemoveBase= '{{ url('cart') }}/';
    var cartUpdateBase= '{{ url('cart') }}/';
    var cartMiniUrl   = '{{ route('shop.cart.mini') }}';
    var cartIndexUrl  = '{{ route('shop.cart.index') }}';

    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' } });

    /* ── حذف ردیف ── */
    $(document).on('click', '.js-remove-item', function() {
        var btn    = $(this);
        var itemId = btn.data('item-id');

        $.ajax({
            url    : cartRemoveBase + itemId + '/remove',
            method : 'DELETE',
            headers: { 'X-CSRF-TOKEN': CSRF },
            success: function(res) {
                if (res.success) {
                    $('#cart-row-' + itemId).fadeOut(300, function() { $(this).remove(); });
                    updateHeaderCount(res.count);
                    if (res.count === 0) {
                        setTimeout(function() { location.reload(); }, 400);
                    }
                }
            }
        });
    });

    /* ── تغییر تعداد با دکمه +/- ── */
    $(document).on('click', '.js-qty-change', function() {
        var btn    = $(this);
        var itemId = btn.data('item-id');
        var $input = $('[data-item-id="' + itemId + '"].js-qty-input');
        var qty    = parseInt($input.val());

        if (btn.data('action') === 'increase') qty++;
        else qty = Math.max(1, qty - 1);

        $input.val(qty);
        updateQty(itemId, qty);
    });

    /* ── تغییر مستقیم input ── */
    $(document).on('change', '.js-qty-input', function() {
        var $input = $(this);
        var itemId = $input.data('item-id');
        var qty    = Math.max(1, parseInt($input.val()) || 1);
        $input.val(qty);
        updateQty(itemId, qty);
    });

    function updateQty(itemId, qty) {
        $.ajax({
            url    : cartUpdateBase + itemId + '/update',
            method : 'PATCH',
            headers: { 'X-CSRF-TOKEN': CSRF },
            data   : { quantity: qty },
            success: function(res) {
                if (res.success && res.summary) {
                    var price     = parseInt($('#cart-row-' + itemId).data('price')) || 0;
                    var lineTotal = price * qty;
                    $('[data-item-id="' + itemId + '"].js-row-total').text(numberFormat(lineTotal) + ' تومان');
                    $('.js-summary-subtotal').text(numberFormat(res.summary.subtotal) + ' تومان');
                    $('.js-summary-total').text(numberFormat(res.summary.total) + ' تومان');
                    updateHeaderCount(res.summary.items_count, res.summary.subtotal);
                }
            }
        });
    }

    /* ── حذف از mini-cart ── */
    $(document).on('click', '.js-dropcart-remove', function() {
        var itemId = $(this).data('item-id');
        $.ajax({
            url    : cartRemoveBase + itemId + '/remove',
            method : 'DELETE',
            headers: { 'X-CSRF-TOKEN': CSRF },
            success: function(res) {
                if (res.success) {
                    updateHeaderCount(res.count);
                    refreshDropcart();
                    if (res.count === 0) location.reload();
                }
            }
        });
    });

    function updateHeaderCount(count, subtotal) {
        var $counts = $('.js-cart-count');
        $counts.text(count);
        count > 0 ? $counts.show() : $counts.hide();
        if (subtotal !== undefined) {
            $('.js-cart-subtotal').text(count > 0 ? numberFormat(subtotal) + ' تومان' : 'خالی');
        }
    }

    function refreshDropcart() {
        $.ajax({
            url    : cartMiniUrl,
            method : 'GET',
            headers: { 'X-CSRF-TOKEN': CSRF },
            success: function(data) {
                updateHeaderCount(data.count, data.subtotal);
                if ($('#dropcart-container').length) renderDropcart(data);
            }
        });
    }

    function renderDropcart(data) {
        var $dc = $('#dropcart-container');
        var html = '';
        if (!data.items || data.items.length === 0) {
            html = '<div style="padding:20px;text-align:center;color:#888;">سبد خرید خالی است</div>';
            html += '<div class="dropcart__actions"><a href="' + cartIndexUrl + '" class="btn btn-secondary btn-sm">مشاهده سبد</a></div>';
            $dc.html(html); return;
        }
        html += '<ul class="dropcart__list">';
        data.items.forEach(function(item, i) {
            if (i > 0) html += '<li class="dropcart__divider" role="presentation"></li>';
            var img = item.image ? '<img class="image__tag" src="' + item.image + '" alt="">' : '<div style="width:70px;height:70px;background:#f5f5f5;border-radius:4px;"></div>';
            html += '<li class="dropcart__item">';
            html += '<div class="dropcart__item-image image image--type--product"><a class="image__body" href="#">' + img + '</a></div>';
            html += '<div class="dropcart__item-info"><div class="dropcart__item-name">' + escHtml(item.title) + '</div>';
            html += '<div class="dropcart__item-meta"><div class="dropcart__item-quantity">' + item.quantity + '</div>';
            html += '<div class="dropcart__item-price">' + numberFormat(item.line_total) + ' تومان</div></div></div>';
            html += '<button type="button" class="dropcart__item-remove js-dropcart-remove" data-item-id="' + item.id + '">';
            html += '<svg width="10" height="10"><path d="M8.8,8.8L8.8,8.8c-0.4,0.4-1,0.4-1.4,0L5,6.4L2.6,8.8c-0.4,0.4-1,0.4-1.4,0l0,0c-0.4-0.4-0.4-1,0-1.4L3.6,5L1.2,2.6c-0.4-0.4-0.4-1,0-1.4l0,0c0.4-0.4,1-0.4,1.4,0L5,3.6l2.4-2.4c0.4-0.4,1-0.4,1.4,0l0,0c0.4,0.4,0.4,1,0,1.4L6.4,5l2.4,2.4C9.2,7.8,9.2,8.4,8.8,8.8z"/></svg></button>';
            html += '</li>';
        });
        html += '</ul><div class="dropcart__totals"><table><tr><th>جمع</th><td>' + numberFormat(data.subtotal) + ' تومان</td></tr></table></div>';
        html += '<div class="dropcart__actions"><a href="' + cartIndexUrl + '" class="btn btn-secondary">مشاهده سبد</a></div>';
        $dc.html(html);
    }

    function numberFormat(n) { return parseInt(n).toLocaleString('fa-IR'); }
    function escHtml(s) { return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }

})(jQuery);
</script>
</body>
</html>
