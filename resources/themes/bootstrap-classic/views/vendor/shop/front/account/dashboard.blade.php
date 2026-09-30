@extends('frontend.layouts.app')

@section('title', 'حساب کاربری | ' . site_name())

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
                            <div class="small text-muted">سفارش‌ها</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card text-center border-0 shadow-sm">
                        <div class="card-body">
                            <div class="fs-4 fw-bold text-primary">{{ $stats['wishlist_count'] }}</div>
                            <div class="small text-muted">علاقه‌مندی</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card text-center border-0 shadow-sm">
                        <div class="card-body">
                            <div class="fs-6 fw-bold text-primary">{{ number_format($stats['wallet_balance']) }}</div>
                            <div class="small text-muted">موجودی کیف پول (تومان)</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card text-center border-0 shadow-sm">
                        <div class="card-body">
                            <div class="fs-4 fw-bold text-primary">{{ $stats['loyalty_points'] }}</div>
                            <div class="small text-muted">امتیاز وفاداری</div>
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
                    <div class="card-body text-center text-muted py-4">هنوز سفارشی ثبت نکرده‌اید.</div>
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
                                        <td>{{ number_format($order->total) }} تومان</td>
                                        <td><a href="{{ route('shop.orders.show', $order) }}" class="small">جزئیات</a></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
