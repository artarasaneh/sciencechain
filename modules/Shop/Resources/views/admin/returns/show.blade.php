@extends('admin.layouts.app')
@section('title', 'بررسی مرجوعی')
@section('page-title', 'بررسی: ' . $returnRequest->return_number)

@section('content')

<div class="max-w-2xl space-y-5">
    @if(session('success'))
        <div class="bg-green-50 border border-green-200 text-green-800 rounded-lg px-4 py-3 text-sm">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="bg-red-50 border border-red-200 text-red-800 rounded-lg px-4 py-3 text-sm">{{ session('error') }}</div>
    @endif

    {{-- اطلاعات --}}
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 space-y-3 text-sm">
        @php $color = \Modules\Shop\Models\ReturnRequest::statusColor($returnRequest->status) @endphp
        <div class="flex items-center justify-between">
            <p class="font-mono font-semibold text-gray-800">{{ $returnRequest->return_number }}</p>
            <span class="text-xs px-2.5 py-1 rounded-full bg-{{ $color }}-100 text-{{ $color }}-700">
                {{ \Modules\Shop\Models\ReturnRequest::statusLabel($returnRequest->status) }}
            </span>
        </div>
        <div class="grid grid-cols-2 gap-3">
            <div><p class="text-gray-400 text-xs">کاربر</p><p class="text-gray-800">{{ $returnRequest->user?->name }}</p></div>
            <div><p class="text-gray-400 text-xs">سفارش</p><p class="font-mono text-gray-800">{{ $returnRequest->order?->order_number }}</p></div>
            <div><p class="text-gray-400 text-xs">محصول</p><p class="text-gray-800">{{ $returnRequest->orderItem?->product_title }}</p></div>
            <div><p class="text-gray-400 text-xs">دلیل</p><p class="text-gray-800">{{ \Modules\Shop\Models\ReturnRequest::reasonLabel($returnRequest->reason) }}</p></div>
        </div>
        @if($returnRequest->description)
            <div><p class="text-gray-400 text-xs mb-1">توضیحات</p>
            <p class="text-gray-700 bg-gray-50 rounded-lg p-3 text-xs">{{ $returnRequest->description }}</p></div>
        @endif
    </div>

    {{-- اقدامات --}}
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 space-y-3">
        <h2 class="text-sm font-semibold text-gray-700">اقدامات</h2>

        @if($returnRequest->status === 'pending')
        <div class="flex gap-2">
            <form method="POST" action="{{ route('admin.shop.returns.approve', $returnRequest) }}" class="flex-1">
                @csrf
                <input type="text" name="admin_note" placeholder="یادداشت (اختیاری)"
                       class="w-full border border-gray-200 rounded-lg px-3 py-1.5 text-sm mb-2 focus:outline-none focus:ring-2 focus:ring-green-400">
                <button class="w-full bg-green-600 hover:bg-green-700 text-white text-sm py-2 rounded-lg transition">تأیید درخواست</button>
            </form>
            <form method="POST" action="{{ route('admin.shop.returns.reject', $returnRequest) }}" class="flex-1">
                @csrf
                <input type="text" name="admin_note" placeholder="دلیل رد (الزامی)" required
                       class="w-full border border-gray-200 rounded-lg px-3 py-1.5 text-sm mb-2 focus:outline-none focus:ring-2 focus:ring-red-400">
                <button class="w-full bg-red-600 hover:bg-red-700 text-white text-sm py-2 rounded-lg transition">رد درخواست</button>
            </form>
        </div>
        @endif

        @if($returnRequest->status === 'approved')
        <form method="POST" action="{{ route('admin.shop.returns.received', $returnRequest) }}">
            @csrf
            <button class="bg-indigo-600 hover:bg-indigo-700 text-white text-sm px-4 py-2 rounded-lg transition">تأیید دریافت کالا</button>
        </form>
        @endif

        @if($returnRequest->status === 'received')
        <form method="POST" action="{{ route('admin.shop.returns.refund', $returnRequest) }}" class="space-y-2">
            @csrf
            <div class="grid grid-cols-2 gap-2">
                <input type="number" name="refund_amount" placeholder="مبلغ استرداد (تومان)" required min="1"
                       class="border border-gray-200 rounded-lg px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400">
                <select name="refund_method" class="border border-gray-200 rounded-lg px-3 py-1.5 text-sm focus:outline-none">
                    <option value="wallet">کیف پول</option>
                    <option value="bank">حساب بانکی</option>
                    <option value="original_method">روش پرداخت اصلی</option>
                </select>
            </div>
            <button class="bg-emerald-600 hover:bg-emerald-700 text-white text-sm px-4 py-2 rounded-lg transition">پردازش استرداد</button>
        </form>
        @endif
    </div>
</div>

@endsection
