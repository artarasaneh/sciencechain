@extends('frontend.layouts.theme')

@section('title', 'سبد خرید | ' . site_name())

@section('content')
<div class="container py-4">
    <h1 class="h4 mb-4">سبد خرید</h1>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show">{{ session('error') }}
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
                                            <img src="{{ $item->product->main_image_url ?? '' }}" alt="" width="56" height="56" style="object-fit:cover;border-radius:4px;">
                                            <span>{{ $item->product->title ?? '' }}</span>
                                        </div>
                                    </td>
                                    <td>{{ number_format($item->price) }} تومان</td>
                                    <td>
                                        <form action="{{ route('shop.cart.update', $item->id) }}" method="POST" class="d-flex align-items-center gap-1">
                                            @csrf
                                            @method('PATCH')
                                            <input type="number" name="quantity" value="{{ $item->quantity }}" min="1" max="100" class="form-control form-control-sm" style="width:70px;" onchange="this.form.submit()">
                                        </form>
                                    </td>
                                    <td class="fw-bold">{{ number_format($item->line_total) }} تومان</td>
                                    <td>
                                        <form action="{{ route('shop.cart.remove', $item->id) }}" method="POST">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">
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
                            <form action="{{ route('shop.cart.coupon.remove') }}" method="POST" class="d-flex justify-content-between align-items-center mb-3 small">
                                @csrf
                                @method('DELETE')
                                <span>کد تخفیف: <strong>{{ $summary['coupon_code'] }}</strong></span>
                                <button type="submit" class="btn btn-sm btn-link text-danger p-0">حذف</button>
                            </form>
                        @else
                            <form action="{{ route('shop.cart.coupon.apply') }}" method="POST" class="d-flex gap-2 mb-3">
                                @csrf
                                <input type="text" name="code" class="form-control form-control-sm" placeholder="کد تخفیف">
                                <button type="submit" class="btn btn-sm btn-outline-primary">اعمال</button>
                            </form>
                        @endif

                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">جمع محصولات</span>
                            <span>{{ number_format($summary['subtotal']) }} تومان</span>
                        </div>
                        @if($summary['discount'] > 0)
                            <div class="d-flex justify-content-between mb-2 text-danger">
                                <span>تخفیف</span>
                                <span>- {{ number_format($summary['discount']) }} تومان</span>
                            </div>
                        @endif
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">هزینه ارسال</span>
                            <span>{{ $summary['shipping'] > 0 ? number_format($summary['shipping']) . ' تومان' : 'در مرحله بعد' }}</span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between fw-bold fs-5 mb-3">
                            <span>مبلغ قابل پرداخت</span>
                            <span class="text-primary">{{ number_format($summary['total']) }} تومان</span>
                        </div>
                        <a href="{{ route('shop.checkout.address') }}" class="btn btn-primary w-100">ادامه‌ی فرآیند خرید</a>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
