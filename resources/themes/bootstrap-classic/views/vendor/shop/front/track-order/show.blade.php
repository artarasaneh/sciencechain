@extends('frontend.layouts.theme')

@section('title', 'پیگیری سفارش | ' . bs_site_title())

@section('content')
<div class="container py-4" style="max-width:700px;">
    <h1 class="h5 mb-4">پیگیری سفارش</h1>

    @if(session('error') || $errors->any())
        <div class="alert alert-danger">{{ session('error') ?? $errors->first() }}</div>
    @endif

    <div class="card mb-4">
        <div class="card-body">
            <form action="{{ route('shop.track-order.track') }}" method="POST">
                @csrf
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small">شماره سفارش</label>
                        <input type="text" name="order_number" class="form-control" value="{{ old('order_number') }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small">ایمیل حساب کاربری</label>
                        <input type="email" name="email" class="form-control" value="{{ old('email') }}" required>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary mt-3">پیگیری سفارش</button>
            </form>
        </div>
    </div>

    @isset($order)
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <strong>سفارش {{ $order->order_number }}</strong>
                <span class="badge bg-secondary">{{ \Modules\Shop\Models\Order::statusLabel($order->status) }}</span>
            </div>
            <ul class="list-group list-group-flush">
                @foreach($order->items as $item)
                    <li class="list-group-item d-flex justify-content-between">
                        <span>{{ $item->product_snapshot['title'] ?? '' }} × {{ $item->quantity }}</span>
                        <span>{{ number_format($item->total) }} تومان</span>
                    </li>
                @endforeach
            </ul>
            <div class="card-footer d-flex justify-content-between fw-bold">
                <span>مبلغ کل</span>
                <span class="text-primary">{{ number_format($order->total) }} تومان</span>
            </div>
        </div>
    @endisset
</div>
@endsection
