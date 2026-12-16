@extends('frontend.layouts.app')

@section('title', 'سفارش ' . $order->order_number . ' | ' . bs_site_title())

@section('page-content')
<div class="container py-4 bs-account-container">
    <div class="row g-4">
        <div class="col-lg-3">
            @include('shop::front.account._sidebar')
        </div>
        <div class="col-lg-9 bs-account-content">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h5 mb-0">سفارش {{ $order->order_number }}</h1>
                <span class="badge bg-secondary fs-6">{{ \Modules\Shop\Models\Order::statusLabel($order->status) }}</span>
            </div>

            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif

            <div class="card mb-3">
                <div class="card-header fw-bold">اقلام سفارش</div>
                <ul class="list-group list-group-flush">
                    @foreach($order->items as $item)
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <div class="d-flex align-items-center gap-2">
                                @if($item->product_snapshot['image'] ?? null)
                                    <img src="{{ asset('storage/' . $item->product_snapshot['image']) }}" alt="" width="48" height="48" style="object-fit:cover;border-radius:4px;">
                                @endif
                                <span>{{ $item->product_snapshot['title'] ?? '' }} × {{ $item->quantity }}</span>
                            </div>
                            <span>{{ \App\Support\Price::number($item->total) }} تومان</span>
                        </li>
                    @endforeach
                </ul>
                {{-- جمع، تخفیف کوپن و ارسال (۲۰۲۶-۱۲-۰۸): بی این ردیف‌ها مشتریِ کوپن‌دار اقلام را با قیمت کامل و «مبلغ کل»ِ کمتر می‌دید، بی هیچ توضیحی --}}
                @if($order->coupon_discount > 0 || $order->shipping_cost > 0)
                    <div class="card-body border-top d-flex flex-column gap-2">
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">جمع محصولات</span>
                            <span>{{ \App\Support\Price::number($order->subtotal) }} تومان</span>
                        </div>
                        @if($order->coupon_discount > 0)
                            <div class="d-flex justify-content-between text-danger">
                                <span>تخفیف</span>
                                <span>- {{ \App\Support\Price::number($order->coupon_discount) }} تومان</span>
                            </div>
                        @endif
                        @if($order->shipping_cost > 0)
                            <div class="d-flex justify-content-between">
                                <span class="text-muted">هزینه ارسال</span>
                                <span>{{ \App\Support\Price::number($order->shipping_cost) }} تومان</span>
                            </div>
                        @endif
                    </div>
                @endif
                <div class="card-footer d-flex justify-content-between fw-bold">
                    <span>مبلغ کل</span>
                    <span class="text-primary">{{ \App\Support\Price::number($order->total) }} تومان</span>
                </div>
            </div>

            @if($order->shipping_address)
                <div class="card mb-3">
                    <div class="card-header fw-bold">آدرس تحویل</div>
                    <div class="card-body small">
                        {{ $order->shipping_address['receiver_name'] ?? '' }} —
                        {{ $order->shipping_address['province'] ?? '' }}، {{ $order->shipping_address['city'] ?? '' }}،
                        {{ $order->shipping_address['address'] ?? '' }}
                    </div>
                </div>
            @endif

            @if($order->statusHistory->isNotEmpty())
                <div class="card mb-3">
                    <div class="card-header fw-bold">پیگیری وضعیت</div>
                    <ul class="list-group list-group-flush">
                        @foreach($order->statusHistory as $history)
                            <li class="list-group-item small d-flex justify-content-between">
                                <span>{{ $history->comment ?: \Modules\Shop\Models\Order::statusLabel($history->to_status) }}</span>
                                <span class="bs-muted">{{ \Illuminate\Support\Carbon::parse($history->created_at)->format('Y/m/d H:i') }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="d-flex gap-2">
                @if($order->isPaid())
                    <a href="{{ route('shop.orders.invoice', $order) }}" class="btn btn-outline-secondary btn-sm">
                        <i class="fa-solid fa-file-invoice me-1"></i> دانلود فاکتور
                    </a>
                @endif
                @if($order->isPending())
                    <form action="{{ route('shop.orders.cancel', $order) }}" method="POST" onsubmit="return confirm('آیا از لغو این سفارش مطمئن هستید؟');">
                        @csrf
                        <button type="submit" class="btn btn-outline-danger btn-sm">لغو سفارش</button>
                    </form>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
