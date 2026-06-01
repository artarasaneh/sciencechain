@extends('frontend.layouts.app')
@section('title', 'جزئیات مرجوعی')

@section('content')
<div class="max-w-6xl mx-auto px-4 py-8 flex gap-6" dir="rtl">
    @include('shop::front.account._sidebar')

    <main class="flex-1 min-w-0">
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 space-y-5">
            <div class="flex items-center justify-between border-b border-gray-100 pb-4">
                <div>
                    <h1 class="font-bold text-gray-800">{{ $returnRequest->return_number }}</h1>
                    <p class="text-xs text-gray-400 mt-1">{{ $returnRequest->created_at->diffForHumans() }}</p>
                </div>
                @php $color = \Modules\Shop\Models\ReturnRequest::statusColor($returnRequest->status) @endphp
                <span class="text-sm px-3 py-1 rounded-full bg-{{ $color }}-100 text-{{ $color }}-700">
                    {{ \Modules\Shop\Models\ReturnRequest::statusLabel($returnRequest->status) }}
                </span>
            </div>

            <div class="grid grid-cols-2 gap-4 text-sm">
                <div>
                    <p class="text-gray-500 text-xs mb-1">محصول</p>
                    <p class="font-medium text-gray-800">{{ $returnRequest->orderItem?->product_title }}</p>
                </div>
                <div>
                    <p class="text-gray-500 text-xs mb-1">سفارش</p>
                    <p class="font-medium text-gray-800">{{ $returnRequest->order?->order_number }}</p>
                </div>
                <div>
                    <p class="text-gray-500 text-xs mb-1">دلیل</p>
                    <p class="text-gray-700">{{ \Modules\Shop\Models\ReturnRequest::reasonLabel($returnRequest->reason) }}</p>
                </div>
                @if($returnRequest->refund_amount)
                <div>
                    <p class="text-gray-500 text-xs mb-1">مبلغ استرداد</p>
                    <p class="font-bold text-green-600">{{ number_format($returnRequest->refund_amount) }} تومان</p>
                </div>
                @endif
            </div>

            @if($returnRequest->description)
            <div>
                <p class="text-gray-500 text-xs mb-1">توضیحات</p>
                <p class="text-sm text-gray-700 bg-gray-50 rounded-xl p-3">{{ $returnRequest->description }}</p>
            </div>
            @endif

            @if($returnRequest->admin_note)
            <div class="bg-blue-50 border border-blue-100 rounded-xl p-3">
                <p class="text-xs font-medium text-blue-700 mb-1">پاسخ پشتیبانی</p>
                <p class="text-sm text-blue-800">{{ $returnRequest->admin_note }}</p>
            </div>
            @endif

            <a href="{{ route('shop.account.returns') }}"
               class="inline-block text-sm text-indigo-600 hover:underline">← بازگشت به لیست</a>
        </div>
    </main>
</div>
@endsection
