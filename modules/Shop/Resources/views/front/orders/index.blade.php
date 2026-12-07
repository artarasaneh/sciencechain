@extends('shop::front.account.layout')

@section('title', 'سفارشات من')

@section('account-content')
<div class="card">
    <div class="card-header"><h5>سفارشات من</h5></div>
    <div class="card-divider"></div>
    <div class="card-body card-body--padding--2">
        <div class="d-flex flex-wrap mb-3" style="gap:.5rem">
            @foreach(['' => 'همه', 'pending' => 'در انتظار', 'processing' => 'پردازش', 'shipped' => 'ارسال', 'delivered' => 'تحویل', 'completed' => 'تکمیل', 'cancelled' => 'لغو شده'] as $s => $label)
            <a href="{{ route('shop.orders.index', $s ? ['status' => $s] : []) }}"
               class="btn btn-sm {{ request('status', '') === $s ? 'btn-primary' : 'btn-outline-secondary' }}">
                {{ $label }}
            </a>
            @endforeach
        </div>

        @forelse($orders as $order)
        <div class="card mb-3">
            <div class="card-body d-flex align-items-center justify-content-between flex-wrap" style="gap:1rem">
                <div>
                    <p class="mb-0 font-weight-bold">{{ $order->order_number }}</p>
                    <p class="mb-0 text-muted small">{{ $order->created_at->diffForHumans() }} — {{ $order->items->count() }} کالا</p>
                    @if($order->tracking_code)
                    <p class="mb-0 small text-muted">
                        کد رهگیری: {{ $order->tracking_code }}
                        @if($order->carrier) — {{ $order->carrier }} @endif
                    </p>
                    @endif
                </div>
                <div class="d-flex align-items-center flex-wrap" style="gap:1rem">
                    <span class="badge badge-light">{{ \Modules\Shop\Models\Order::statusLabel($order->status) }}</span>
                    <span class="font-weight-bold">{{ number_format($order->total) }} {{ \Modules\Shop\Support\Currency::label() }}</span>
                    <a href="{{ route('shop.orders.show', $order) }}" class="btn btn-outline-secondary btn-sm">جزئیات</a>
                    @if($order->isPaid())
                    <a href="{{ route('shop.orders.invoice', $order) }}" class="btn btn-outline-secondary btn-sm">فاکتور</a>
                    @endif
                </div>
            </div>
        </div>
        @empty
        <div class="text-center text-muted py-5">
            <p>هنوز سفارشی ثبت نکرده‌اید.</p>
            <a href="{{ url('/') }}" class="btn btn-primary btn-sm">شروع خرید</a>
        </div>
        @endforelse

        <div class="mt-3">{{ $orders->links() }}</div>
    </div>
</div>
@endsection
