@extends('admin.layouts.app')

@section('title', 'تغییر وضعیت — ' . $order->order_number)

@section('content')
<div class="p-6 max-w-xl mx-auto">
    <h1 class="text-xl font-bold text-gray-900 mb-6">تغییر وضعیت سفارش</h1>
    <p class="text-sm text-gray-500 mb-4">شماره سفارش: <span class="font-mono font-semibold">{{ $order->order_number }}</span></p>

    @if(session('error'))
    <div class="mb-4 bg-red-50 border border-red-200 text-red-700 rounded-lg p-3 text-sm">{{ session('error') }}</div>
    @endif

    <form method="POST" action="{{ route('admin.shop.orders.update', $order) }}" class="bg-white rounded-xl shadow-sm p-6 space-y-4">
        @csrf
        @method('PATCH')

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">وضعیت جدید</label>
            <select name="status" required class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                @foreach($allowedTransitions as $st)
                <option value="{{ $st }}">{{ \Modules\Shop\Models\Order::statusLabel($st) }}</option>
                @endforeach
                @if(! empty($allowedTransitions))
                {{-- آخرین گزینه، تا انتخاب پیش‌فرض همان اولین انتقال بماند؛ فقط کد رهگیری را ذخیره می‌کند --}}
                <option value="">بدون تغییر وضعیت (فقط کد رهگیری)</option>
                @endif
            </select>
            @if(empty($allowedTransitions))
            <p class="text-xs text-gray-400 mt-1">این سفارش وضعیت نهایی دارد و قابل تغییر نیست.</p>
            @elseif(! $order->isPaid() && in_array(\Modules\Shop\Models\Order::STATUS_PROCESSING, $allowedTransitions, true))
            <p class="text-xs text-gray-500 mt-1">این سفارش پرداخت‌نشده است: «در حال پردازش» پرداخت را به نام شما دستی تأییدشده ثبت می‌کند و سفارش پرداخت‌شده می‌شود.</p>
            @endif
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">کد رهگیری (اختیاری)</label>
            <input type="text" name="tracking_code" value="{{ $order->tracking_code }}"
                   placeholder="مثال: 123456789"
                   class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">شرکت حمل (اختیاری)</label>
            <input type="text" name="carrier" value="{{ $order->carrier }}"
                   placeholder="مثال: پست، تیپاکس"
                   class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">یادداشت (اختیاری)</label>
            <textarea name="comment" rows="3" placeholder="توضیحات برای مشتری یا ادمین..."
                      class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm"></textarea>
        </div>

        <label class="flex items-center gap-2 text-sm text-gray-600">
            {{-- چک‌باکسِ تیک‌نخورده چیزی نمی‌فرستد و کنترلر نبودنش را «بله» می‌خواند --}}
            <input type="hidden" name="notify_customer" value="0">
            <input type="checkbox" name="notify_customer" value="1" checked class="rounded border-gray-300">
            ارسال ایمیل اطلاع‌رسانی به مشتری
        </label>

        <div class="flex gap-3 pt-2">
            <button type="submit" {{ empty($allowedTransitions) ? 'disabled' : '' }}
                    class="flex-1 py-2.5 bg-indigo-600 text-white rounded-lg text-sm font-medium hover:bg-indigo-700 disabled:opacity-50">
                ذخیره تغییرات
            </button>
            <a href="{{ route('admin.shop.orders.show', $order) }}"
               class="flex-1 py-2.5 border border-gray-300 text-gray-700 rounded-lg text-sm font-medium text-center hover:bg-gray-50">
                انصراف
            </a>
        </div>
    </form>
</div>
@endsection
