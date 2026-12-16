@extends('frontend.layouts.app')

@section('title', 'حساب کاربری | ' . bs_site_title())

@section('page-content')
<div class="container py-4 bs-account-container">
    <div class="row g-4">
        <div class="col-lg-3">
            @include('shop::front.account._sidebar')
        </div>

        <div class="col-lg-9 bs-account-content">
            <h1 class="h5 mb-4">سلام {{ auth()->user()->name }} 👋</h1>

            <div class="row g-3 mb-4">
                <div class="col-6 col-md-3">
                    <div class="card text-center border-0 shadow-sm">
                        <div class="card-body">
                            <div class="fs-4 fw-bold text-primary">{{ $stats['orders_count'] }}</div>
                            <div class="small bs-muted">سفارش‌ها</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card text-center border-0 shadow-sm">
                        <div class="card-body">
                            <div class="fs-4 fw-bold text-primary">{{ $stats['wishlist_count'] }}</div>
                            <div class="small bs-muted">علاقه‌مندی</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card text-center border-0 shadow-sm">
                        <div class="card-body">
                            <div class="fs-6 fw-bold text-primary">{{ \App\Support\Price::number($stats['wallet_balance']) }}</div>
                            <div class="small bs-muted">موجودی کیف پول (تومان)</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card text-center border-0 shadow-sm">
                        <div class="card-body">
                            <div class="fs-4 fw-bold text-primary">{{ $stats['loyalty_points'] }}</div>
                            <div class="small bs-muted">امتیاز وفاداری</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header fw-bold d-flex justify-content-between align-items-center">
                    آخرین سفارش‌ها
                    <a href="{{ route('shop.orders.index') }}" class="small">مشاهده همه</a>
                </div>
                @if($recentOrders->isEmpty())
                    <div class="card-body text-center bs-muted py-4">هنوز سفارشی ثبت نکرده‌اید.</div>
                @else
                    <div class="table-responsive">
                        <table class="table mb-0 align-middle">
                            <thead>
                                <tr><th>شماره سفارش</th><th>تاریخ</th><th>وضعیت</th><th>مبلغ</th><th></th></tr>
                            </thead>
                            <tbody>
                                @foreach($recentOrders as $order)
                                    <tr>
                                        <td>{{ $order->order_number }}</td>
                                        <td>{{ $order->created_at->format('Y/m/d') }}</td>
                                        <td><span class="badge bg-secondary">{{ \Modules\Shop\Models\Order::statusLabel($order->status) }}</span></td>
                                        <td>{{ \App\Support\Price::number($order->total) }} تومان</td>
                                        <td><a href="{{ route('shop.orders.show', $order) }}" class="small">جزئیات</a></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <div class="card mt-4">
                <div class="card-header fw-bold d-flex justify-content-between align-items-center">
                    علاقه‌مندی‌ها
                    <a href="{{ route('shop.account.wishlist') }}" class="small">مشاهده همه ({{ $stats['wishlist_count'] }})</a>
                </div>
                @if($recentWishlist->isEmpty())
                    <div class="card-body text-center bs-muted py-4">هنوز محصولی به علاقه‌مندی‌ها اضافه نکرده‌اید.</div>
                @else
                    <ul class="list-group list-group-flush">
                        @foreach($recentWishlist as $item)
                            <li class="list-group-item d-flex align-items-center gap-2">
                                <img src="{{ $item->product?->main_image_url }}" alt="" width="44" height="44" style="object-fit:cover;border-radius:4px;">
                                <a href="{{ $item->product ? route('shop.show', $item->product->slug) : '#' }}" class="small flex-grow-1 text-reset text-decoration-none">{{ $item->product?->title }}</a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
