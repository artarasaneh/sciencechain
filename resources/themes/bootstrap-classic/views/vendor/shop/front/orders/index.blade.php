@extends('frontend.layouts.app')

@section('title', 'سفارش‌های من | ' . bs_site_title())

@section('page-content')
<div class="container py-4 bs-account-container">
    <div class="row g-4">
        <div class="col-lg-3">
            @include('shop::front.account._sidebar')
        </div>
        <div class="col-lg-9 bs-account-content">
            <h1 class="h5 mb-4">سفارش‌های من</h1>

            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif

            @if($orders->isEmpty())
                <div class="alert alert-light border text-center py-5">هنوز سفارشی ثبت نکرده‌اید.</div>
            @else
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr><th>شماره سفارش</th><th>تاریخ</th><th>تعداد اقلام</th><th>وضعیت</th><th>مبلغ</th><th></th></tr>
                        </thead>
                        <tbody>
                            @foreach($orders as $order)
                                <tr>
                                    <td>{{ $order->order_number }}</td>
                                    <td>{{ $order->created_at->format('Y/m/d') }}</td>
                                    <td>{{ $order->items->count() }}</td>
                                    <td><span class="badge bg-secondary">{{ \Modules\Shop\Models\Order::statusLabel($order->status) }}</span></td>
                                    <td>{{ \App\Support\Price::number($order->total) }} تومان</td>
                                    <td><a href="{{ route('shop.orders.show', $order) }}" class="btn btn-sm btn-outline-primary">جزئیات</a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-3">
                    {{ $orders->links('pagination::bootstrap-5') }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
