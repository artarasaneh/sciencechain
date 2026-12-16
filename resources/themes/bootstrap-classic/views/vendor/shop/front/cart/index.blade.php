@extends('frontend.layouts.theme')

@section('title', 'سبد خرید | ' . bs_site_title())

@section('content')
<div class="container py-4">
    <h1 class="h4 mb-4">سبد خرید</h1>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show bs-msg"><i class="fa-solid fa-circle-check bs-msg-icon me-1"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show bs-msg"><i class="fa-solid fa-triangle-exclamation bs-msg-icon me-1"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if($cart->isEmpty())
        <div class="text-center py-5">
            <i class="fa-solid fa-cart-shopping fa-3x text-muted mb-3"></i>
            <p class="text-muted mb-4">سبد خرید شما خالی است.</p>
            <a href="{{ route('shop.index') }}" class="btn btn-primary">مشاهده فروشگاه</a>
        </div>
    @else
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>محصول</th>
                                <th>قیمت واحد</th>
                                <th style="width:140px;">تعداد</th>
                                <th>جمع</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($cart->items as $item)
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <img src="{{ $item->product->main_image_url ?? '' }}" alt="" width="56" height="56" class="bs-cart-img" style="object-fit:cover;border-radius:4px;">
                                            <span>{{ $item->product->title ?? '' }}</span>
                                        </div>
                                    </td>
                                    <td>{{ \App\Support\Price::number($item->price) }} تومان</td>
                                    <td>
                                        <form action="{{ route('shop.cart.update', $item->id) }}" method="POST" class="d-flex align-items-center gap-1">
                                            @csrf
                                            @method('PATCH')
                                            <input type="number" name="quantity" value="{{ $item->quantity }}" min="1" max="100" class="form-control form-control-sm" style="width:70px;" onchange="this.form.submit()">
                                        </form>
                                    </td>
                                    <td class="fw-bold">{{ \App\Support\Price::number($item->line_total) }} تومان</td>
                                    <td>
                                        <form action="{{ route('shop.cart.remove', $item->id) }}" method="POST">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger bs-cart-remove">
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="d-flex justify-content-between">
                    <a href="{{ route('shop.index') }}" class="btn btn-outline-secondary btn-sm">
                        <i class="fa-solid fa-arrow-right me-1"></i> ادامه‌ی خرید
                    </a>
                    <form action="{{ route('shop.cart.clear') }}" method="POST">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-outline-danger btn-sm">خالی‌کردن سبد</button>
                    </form>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header fw-bold">خلاصه سفارش</div>
                    <div class="card-body">
                        @if($summary['coupon_code'])
                            <form action="{{ route('shop.cart.coupon.remove') }}" method="POST" class="d-flex justify-content-between align-items-center mb-3 small bs-pay-coupon">
                                @csrf
                                @method('DELETE')
                                <span>کد تخفیف: <strong>{{ $summary['coupon_code'] }}</strong></span>
                                <button type="submit" class="btn btn-sm btn-link text-danger p-0">حذف</button>
                            </form>
                        @else
                            <form action="{{ route('shop.cart.coupon.apply') }}" method="POST" class="d-flex gap-2 mb-3 bs-pay-coupon">
                                @csrf
                                <input type="text" name="code" class="form-control form-control-sm" placeholder="کد تخفیف">
                                <button type="submit" class="btn btn-sm btn-outline-primary">اعمال</button>
                            </form>
                        @endif

                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">جمع محصولات</span>
                            <span>{{ \App\Support\Price::number($summary['subtotal']) }} تومان</span>
                        </div>
                        @if($summary['discount'] > 0)
                            <div class="d-flex justify-content-between mb-2 text-danger">
                                <span>تخفیف</span>
                                <span>- {{ \App\Support\Price::number($summary['discount']) }} تومان</span>
                            </div>
                        @endif
                        {{-- سبد مجازی (دوره، فایل) ارسال ندارد؛ «در مرحله بعد» گام ارسالی را وعده می‌داد که نمی‌آید (۲۰۲۶-۱۲-۰۸) --}}
                        @if($cart->needsShipping())
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">هزینه ارسال</span>
                            <span>{{ $summary['shipping'] > 0 ? \App\Support\Price::number($summary['shipping']) . ' تومان' : 'در مرحله بعد' }}</span>
                        </div>
                        @endif
                        <hr>
                        <div class="d-flex justify-content-between fw-bold fs-5 mb-3">
                            <span>مبلغ قابل پرداخت</span>
                            <span class="text-primary">{{ \App\Support\Price::number($summary['total']) }} تومان</span>
                        </div>
                        <a href="{{ route('shop.checkout.address') }}" class="btn btn-primary w-100" data-bs-checkout-label>{{ trim((string) \App\Models\Setting::get('bootstrap_theme_shop_archive_translate_checkout', 'تسویه حساب')) ?: 'تسویه حساب' }}</a>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- محصولات مرتبط سبد (تنظیم «محصولات مرتبط سبد خرید») --}}
    @php
        $bsCartRelOn = filter_var(\App\Models\Setting::get('bootstrap_theme_shop_archive_cart_related_products_enabled', true), FILTER_VALIDATE_BOOLEAN);
        $bsCartRel = collect();
        if (! $cart->isEmpty()) {
            $bsInCart = $cart->items->pluck('product_id')->all();
            $bsCatIds = \Modules\Shop\Models\Product::whereIn('id', $bsInCart)->with('categories:id')->get()->flatMap(fn ($p) => $p->categories->pluck('id'))->unique()->all();
            $bsCartRel = \Modules\Shop\Models\Product::with('mainImage')->published()->whereNotIn('id', $bsInCart)
                ->whereHas('categories', fn ($q) => $q->whereIn('product_categories.id', $bsCatIds))->limit(4)->get();
        }
    @endphp
    @if($bsCartRel->isNotEmpty())
        <div id="bsCartRelated" class="mt-5" @if(!$bsCartRelOn) style="display:none" @endif>
            <h2 class="h5 border-bottom pb-2 mb-4">شاید بپسندید</h2>
            <div class="row g-4">
                @foreach($bsCartRel as $rp)
                    <div class="col-6 col-md-3"><div class="card h-100 border-0 shadow-sm">
                        <a href="{{ route('shop.show', $rp->slug) }}"><img src="{{ $rp->main_image_url }}" class="bs-thumb card-img-top" alt="{{ $rp->title }}"></a>
                        <div class="card-body"><a href="{{ route('shop.show', $rp->slug) }}" class="text-decoration-none text-dark"><h3 class="h6 mb-2 text-truncate">{{ $rp->title }}</h3></a><span class="fw-bold text-primary">{{ $rp->formatted_price }}</span></div>
                    </div></div>
                @endforeach
            </div>
        </div>
    @endif
</div>

{{-- دکمه‌ی مداد ویرایش (فقط ادمین) — منطق مشترک در partial --}}
@include('frontend.partials._admin_edit_pencils', [
    'bsEditSettingsPage' => 'shop-archive-settings',
    'bsEditMap' => [
        ['.bs-msg', 'پیام', 'pbcShopCartNoticeEnabled', 'shop-more-message'],
        ['.bs-msg-icon', 'آیکون پیام', null, 'shop-more-messages-icon'],
        ['.bs-cart-img', 'تصویر سبد', null, 'shop-more-cart-images'],
        ['.bs-cart-remove', 'حذف از سبد', null, 'shop-more-cart-remove'],
        ['.bs-pay-coupon', 'کد تخفیف', null, 'shop-more-payment-coupon'],
        ['[data-bs-checkout-label]', 'دکمه‌ی تسویه حساب', 'pbcShopTranslateCheckout', null],
        ['#bsCartRelated', 'محصولات مرتبط سبد', 'pbcShopCartRelatedProductsEnabled', null]
    ],
])
@endsection
