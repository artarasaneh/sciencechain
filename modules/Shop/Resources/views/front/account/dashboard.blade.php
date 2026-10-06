@extends('frontend.layouts.app')
@section('title', 'حساب کاربری')

@section('content')
<div class="block-space block-space--layout--after-header"></div>
<div class="block">
    <div class="container container--max--xl" dir="rtl">
        <div class="row">
            @include('shop::front.account._sidebar')

            <div class="col-12 col-lg-9 mt-4 mt-lg-0">
                @if(session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif

                <div class="dashboard">
                    <div class="dashboard__orders card">
                        <div class="card-header">
                            <h5>سفارشات اخیر</h5>
                        </div>
                        <div class="card-divider"></div>
                        <div class="card-table">
                            <div class="table-responsive-sm">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>شماره سفارش</th>
                                            <th>تاریخ</th>
                                            <th>وضعیت</th>
                                            <th>مبلغ</th>
                                            <th></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($recentOrders as $order)
                                        <tr>
                                            <td><a href="{{ route('shop.orders.show', $order) }}">{{ $order->order_number }}</a></td>
                                            <td>{{ $order->created_at->format('Y/m/d') }}</td>
                                            <td>{{ \Modules\Shop\Models\Order::statusLabel($order->status) }}</td>
                                            <td>{{ number_format($order->total) }} تومان</td>
                                            <td><a href="{{ route('shop.orders.show', $order) }}">جزئیات</a></td>
                                        </tr>
                                        @empty
                                        <tr><td colspan="5">هنوز سفارشی ثبت نشده است.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <div class="dashboard__orders card mt-4">
                        <div class="card-header">
                            <h5>خلاصه حساب</h5>
                        </div>
                        <div class="card-divider"></div>
                        <div class="card-table">
                            <div class="table-responsive-sm">
                                <table>
                                    <tbody>
                                        <tr><th>تعداد سفارش</th><td>{{ $stats['orders_count'] }}</td></tr>
                                        <tr>
                                            <th>موجودی کیف پول</th>
                                            <td>{{ number_format($stats['wallet_balance']) }} تومان — <a href="{{ route('shop.account.wallet.charge') }}">شارژ کیف پول</a></td>
                                        </tr>
                                        <tr>
                                            <th>امتیاز</th>
                                            <td>{{ number_format($stats['loyalty_points']) }} — <a href="{{ route('shop.account.points') }}">مشاهده تاریخچه</a></td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <div class="dashboard__orders card mt-4">
                        <div class="card-header d-flex align-items-center justify-content-between">
                            <h5>علاقه‌مندی‌ها</h5>
                            <a href="{{ route('shop.account.wishlist') }}" class="small">مشاهده همه ({{ $stats['wishlist_count'] }})</a>
                        </div>
                        <div class="card-divider"></div>
                        <div class="card-body card-body--padding--2">
                            @forelse($recentWishlist as $item)
                            <div class="d-flex align-items-center py-2 border-bottom" style="gap:.75rem">
                                <img src="{{ $item->product?->main_image_url }}" style="width:48px;height:48px;object-fit:cover;border-radius:.25rem;flex-shrink:0">
                                <a href="{{ $item->product ? route('shop.show', $item->product->slug) : '#' }}" class="small flex-grow-1">{{ $item->product?->title }}</a>
                            </div>
                            @empty
                            <p class="text-center text-muted py-3 mb-0">هنوز محصولی به علاقه‌مندی‌ها اضافه نکرده‌اید.</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="block-space block-space--layout--before-footer"></div>
@endsection
