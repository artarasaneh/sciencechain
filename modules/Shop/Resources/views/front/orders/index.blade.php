@extends('frontend.layouts.app')

@section('title', 'سفارشات من')

@section('content')
<div class="max-w-4xl mx-auto py-10 px-4">
    <h1 class="text-2xl font-bold text-gray-900 mb-6">سفارشات من</h1>

    {{-- فیلتر --}}
    <div class="flex gap-2 mb-6 flex-wrap">
        @foreach(['' => 'همه', 'pending' => 'در انتظار', 'processing' => 'پردازش', 'shipped' => 'ارسال', 'delivered' => 'تحویل', 'completed' => 'تکمیل', 'cancelled' => 'لغو شده'] as $s => $label)
        <a href="{{ route('shop.orders.index', $s ? ['status' => $s] : []) }}"
           class="px-3 py-1.5 rounded-full text-sm {{ request('status', '') === $s ? 'bg-indigo-600 text-white' : 'bg-white border border-gray-300 text-gray-600 hover:bg-gray-50' }}">
            {{ $label }}
        </a>
        @endforeach
    </div>

    @forelse($orders as $order)
    <div class="bg-white rounded-xl shadow-sm mb-4 overflow-hidden">
        <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100">
            <div>
                <span class="font-mono font-semibold text-gray-900">{{ $order->order_number }}</span>
                <span class="text-xs text-gray-400 mr-2">{{ $order->created_at->diffForHumans() }}</span>
            </div>
            @php $color = \Modules\Shop\Models\Order::statusColor($order->status) @endphp
            <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium bg-{{ $color }}-100 text-{{ $color }}-800">
                {{ \Modules\Shop\Models\Order::statusLabel($order->status) }}
            </span>
        </div>

        <div class="px-5 py-4 flex items-center gap-4">
            {{-- تصاویر کوچک محصولات --}}
            <div class="flex -space-x-2 rtl:space-x-reverse">
                @foreach($order->items->take(3) as $item)
                @if($item->product_image)
                <img src="{{ asset('storage/' . $item->product_image) }}" class="w-10 h-10 rounded-lg object-cover border-2 border-white">
                @endif
                @endforeach
                @if($order->items->count() > 3)
                <div class="w-10 h-10 rounded-lg bg-gray-100 flex items-center justify-center text-xs text-gray-500 border-2 border-white">
                    +{{ $order->items->count() - 3 }}
                </div>
                @endif
            </div>

            <div class="flex-1">
                <p class="text-sm text-gray-600">{{ $order->items->count() }} کالا</p>
                <p class="font-semibold text-gray-900">{{ number_format($order->total) }} ریال</p>
            </div>

            <div class="flex gap-2">
                <a href="{{ route('shop.orders.show', $order) }}"
                   class="px-3 py-1.5 text-indigo-600 border border-indigo-200 rounded-lg text-sm hover:bg-indigo-50">
                    جزئیات
                </a>
                @if($order->isPaid())
                <a href="{{ route('shop.orders.invoice', $order) }}"
                   class="px-3 py-1.5 text-gray-600 border border-gray-200 rounded-lg text-sm hover:bg-gray-50">
                    فاکتور
                </a>
                @endif
            </div>
        </div>

        @if($order->tracking_code)
        <div class="px-5 py-2 bg-blue-50 text-xs text-blue-700 border-t border-blue-100">
            کد رهگیری: <span class="font-mono font-semibold">{{ $order->tracking_code }}</span>
            @if($order->carrier) — {{ $order->carrier }} @endif
        </div>
        @endif
    </div>
    @empty
    <div class="bg-white rounded-xl shadow-sm p-12 text-center">
        <p class="text-gray-400 mb-4">هنوز سفارشی ثبت نکرده‌اید.</p>
        <a href="{{ url('/') }}" class="px-6 py-2.5 bg-indigo-600 text-white rounded-lg text-sm hover:bg-indigo-700">
            شروع خرید
        </a>
    </div>
    @endforelse

    <div class="mt-4">{{ $orders->links() }}</div>
</div>
@endsection
