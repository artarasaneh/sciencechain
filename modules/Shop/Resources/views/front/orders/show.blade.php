@extends('frontend.layouts.app')

@section('title', 'سفارش ' . $order->order_number)

@section('content')
<div class="max-w-3xl mx-auto py-10 px-4">

    {{-- Header --}}
    <div class="flex items-center justify-between mb-6">
        <div>
            <a href="{{ route('shop.orders.index') }}" class="text-sm text-indigo-600 hover:underline">← سفارشات من</a>
            <h1 class="text-2xl font-bold text-gray-900 mt-1">{{ $order->order_number }}</h1>
        </div>
        @if($order->isPaid())
        <a href="{{ route('shop.orders.invoice', $order) }}"
           class="px-4 py-2 border border-gray-300 text-gray-700 rounded-lg text-sm hover:bg-gray-50">
            دانلود فاکتور
        </a>
        @endif
    </div>

    @if(session('success'))
    <div class="mb-4 bg-green-50 border border-green-200 text-green-700 rounded-lg p-3 text-sm">{{ session('success') }}</div>
    @endif
    @if(session('error'))
    <div class="mb-4 bg-red-50 border border-red-200 text-red-700 rounded-lg p-3 text-sm">{{ session('error') }}</div>
    @endif

    {{-- Timeline وضعیت --}}
    <div class="bg-white rounded-xl shadow-sm p-5 mb-6">
        <h2 class="font-semibold text-gray-800 mb-4">وضعیت سفارش</h2>
        <ol class="flex items-center w-full text-xs text-center text-gray-500">
            @php
                $steps = ['pending' => 'ثبت', 'processing' => 'پردازش', 'shipped' => 'ارسال', 'delivered' => 'تحویل', 'completed' => 'تکمیل'];
                $currentIndex = array_search($order->status, array_keys($steps));
            @endphp
            @foreach($steps as $key => $label)
            @php $idx = $loop->index; $active = $currentIndex !== false && $idx <= $currentIndex; @endphp
            <li class="flex flex-col items-center flex-1">
                <div class="flex items-center w-full">
                    @if(!$loop->first)<div class="flex-1 h-0.5 {{ $active ? 'bg-indigo-600' : 'bg-gray-200' }}"></div>@endif
                    <div class="flex-shrink-0 w-8 h-8 rounded-full flex items-center justify-center
                        {{ $active ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-400' }}">
                        {{ $idx + 1 }}
                    </div>
                    @if(!$loop->last)<div class="flex-1 h-0.5 {{ $active ? 'bg-indigo-600' : 'bg-gray-200' }}"></div>@endif
                </div>
                <p class="mt-1 {{ $active ? 'text-indigo-600 font-medium' : '' }}">{{ $label }}</p>
            </li>
            @endforeach
        </ol>

        @if($order->tracking_code)
        <div class="mt-4 p-3 bg-blue-50 rounded-lg text-sm text-blue-700">
            کد رهگیری: <span class="font-mono font-bold">{{ $order->tracking_code }}</span>
            @if($order->carrier) — {{ $order->carrier }} @endif
        </div>
        @endif
    </div>

    {{-- آیتم‌ها --}}
    <div class="bg-white rounded-xl shadow-sm overflow-hidden mb-6">
        <div class="px-5 py-4 border-b border-gray-100">
            <h2 class="font-semibold text-gray-800">کالاها</h2>
        </div>
        @foreach($order->items as $item)
        <div class="flex items-center gap-4 px-5 py-4 border-b border-gray-50">
            @if($item->product_image)
            <img src="{{ asset('storage/' . $item->product_image) }}" class="w-16 h-16 rounded-lg object-cover">
            @else
            <div class="w-16 h-16 bg-gray-100 rounded-lg"></div>
            @endif
            <div class="flex-1">
                <p class="font-medium text-gray-800">{{ $item->product_title }}</p>
                <p class="text-xs text-gray-500">× {{ $item->quantity }}</p>
            </div>
            <p class="font-semibold text-gray-900">{{ number_format($item->total) }} {{ \Modules\Shop\Support\Currency::label() }}</p>
        </div>
        @endforeach
        <div class="px-5 py-4 bg-gray-50 space-y-2 text-sm">
            <div class="flex justify-between text-gray-600"><span>جمع کالاها</span><span>{{ number_format($order->subtotal) }}</span></div>
            @if($order->coupon_discount > 0)
            <div class="flex justify-between text-green-600"><span>تخفیف</span><span>−{{ number_format($order->coupon_discount) }}</span></div>
            @endif
            <div class="flex justify-between text-gray-600"><span>هزینه ارسال</span><span>{{ number_format($order->shipping_cost) }}</span></div>
            <div class="flex justify-between font-bold text-gray-900 border-t border-gray-200 pt-2"><span>جمع نهایی</span><span>{{ number_format($order->total) }} {{ \Modules\Shop\Support\Currency::label() }}</span></div>
        </div>
    </div>

    {{-- درخواست لغو --}}
    @if($order->isPending())
    <div class="bg-red-50 border border-red-200 rounded-xl p-5">
        <h3 class="font-semibold text-red-700 mb-3">لغو سفارش</h3>
        <form method="POST" action="{{ route('shop.orders.cancel', $order) }}"
              onsubmit="return confirm('آیا مطمئن هستید؟')">
            @csrf
            <input type="text" name="reason" placeholder="دلیل لغو (اختیاری)"
                   class="w-full border border-red-200 rounded-lg px-3 py-2 text-sm mb-3 bg-white">
            <button class="px-4 py-2 bg-red-600 text-white rounded-lg text-sm hover:bg-red-700">
                لغو این سفارش
            </button>
        </form>
    </div>
    @endif
</div>
@endsection
