@extends('admin.layouts.app')

@section('title', 'سفارش ' . $order->order_number)

@section('content')
<div class="p-6 max-w-6xl mx-auto">

    {{-- Header --}}
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-xl font-bold text-gray-900">{{ $order->order_number }}</h1>
            <p class="text-sm text-gray-500 mt-1">{{ $order->created_at->format('Y/m/d H:i') }}</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('admin.shop.orders.invoice', $order) }}"
               class="px-4 py-2 border border-gray-300 text-gray-700 rounded-lg text-sm hover:bg-gray-50">
                دانلود فاکتور PDF
            </a>
            <a href="{{ route('admin.shop.orders.edit', $order) }}"
               class="px-4 py-2 bg-indigo-600 text-white rounded-lg text-sm hover:bg-indigo-700">
                تغییر وضعیت
            </a>
        </div>
    </div>

    @if(session('success'))
    <div class="mb-4 bg-green-50 border border-green-200 text-green-700 rounded-lg p-3 text-sm">{{ session('success') }}</div>
    @endif
    @if(session('error'))
    <div class="mb-4 bg-red-50 border border-red-200 text-red-700 rounded-lg p-3 text-sm">{{ session('error') }}</div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        {{-- ستون اصلی --}}
        <div class="lg:col-span-2 space-y-6">

            {{-- آیتم‌های سفارش --}}
            <div class="bg-white rounded-xl shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-100">
                    <h2 class="font-semibold text-gray-800">آیتم‌های سفارش ({{ $order->items->count() }})</h2>
                </div>
                <div class="divide-y divide-gray-100">
                    @foreach($order->items as $item)
                    <div class="flex items-center gap-4 px-5 py-4">
                        @if($item->product_image)
                        <img src="{{ asset('storage/' . $item->product_image) }}" class="w-14 h-14 rounded-lg object-cover">
                        @else
                        <div class="w-14 h-14 bg-gray-100 rounded-lg flex items-center justify-center text-gray-400 text-xs">تصویر</div>
                        @endif
                        <div class="flex-1">
                            <p class="font-medium text-gray-800">{{ $item->product_title }}</p>
                            @if($item->product_snapshot['variation'] ?? null)
                            <p class="text-xs text-gray-500">{{ json_encode($item->product_snapshot['variation']) }}</p>
                            @endif
                            <p class="text-xs text-gray-400">SKU: {{ $item->product_snapshot['sku'] ?? '—' }}</p>
                        </div>
                        <div class="text-right">
                            <p class="text-sm font-semibold">{{ number_format($item->unit_price) }} {{ \Modules\Shop\Support\Currency::label() }}</p>
                            <p class="text-xs text-gray-500">× {{ $item->quantity }}</p>
                            <p class="text-sm font-bold text-indigo-700">{{ number_format($item->total) }}</p>
                        </div>
                    </div>
                    @endforeach
                </div>
                {{-- خلاصه مالی --}}
                <div class="bg-gray-50 px-5 py-4 space-y-2 text-sm">
                    <div class="flex justify-between text-gray-600"><span>جمع کالاها</span><span>{{ number_format($order->subtotal) }} {{ \Modules\Shop\Support\Currency::label() }}</span></div>
                    @if($order->coupon_discount > 0)
                    <div class="flex justify-between text-green-600"><span>تخفیف کوپن ({{ $order->coupon_code }})</span><span>−{{ number_format($order->coupon_discount) }}</span></div>
                    @endif
                    <div class="flex justify-between text-gray-600"><span>هزینه ارسال</span><span>{{ number_format($order->shipping_cost) }} {{ \Modules\Shop\Support\Currency::label() }}</span></div>
                    <div class="flex justify-between font-bold text-gray-900 border-t border-gray-200 pt-2"><span>جمع کل</span><span>{{ number_format($order->total) }} {{ \Modules\Shop\Support\Currency::label() }}</span></div>
                </div>
            </div>

            {{-- تاریخچه وضعیت --}}
            <div class="bg-white rounded-xl shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-100">
                    <h2 class="font-semibold text-gray-800">تاریخچه وضعیت</h2>
                </div>
                <div class="px-5 py-4">
                    <ol class="relative border-r border-gray-200 mr-3 space-y-4">
                        @foreach($order->statusHistory as $history)
                        <li class="mr-6">
                            <span class="absolute -right-3 flex items-center justify-center w-6 h-6 bg-indigo-100 rounded-full">
                                <span class="w-2 h-2 bg-indigo-600 rounded-full"></span>
                            </span>
                            <div class="pr-2">
                                <p class="text-sm font-medium text-gray-800">
                                    {{ \Modules\Shop\Models\Order::statusLabel($history->to_status) }}
                                    @if($history->from_status)
                                    <span class="text-gray-400 text-xs font-normal">از {{ \Modules\Shop\Models\Order::statusLabel($history->from_status) }}</span>
                                    @endif
                                </p>
                                @if($history->comment)
                                <p class="text-xs text-gray-500 mt-0.5">{{ $history->comment }}</p>
                                @endif
                                <p class="text-xs text-gray-400 mt-0.5">{{ $history->created_at->format('Y/m/d H:i') }}</p>
                            </div>
                        </li>
                        @endforeach
                    </ol>
                </div>
            </div>

            {{-- یادداشت‌ها --}}
            <div class="bg-white rounded-xl shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-100">
                    <h2 class="font-semibold text-gray-800">یادداشت‌ها</h2>
                </div>
                <div class="px-5 py-4">
                    @forelse($order->notes as $note)
                    <div class="mb-3 p-3 {{ $note->is_private ? 'bg-yellow-50 border border-yellow-100' : 'bg-blue-50 border border-blue-100' }} rounded-lg text-sm">
                        <p class="text-gray-800">{{ $note->note }}</p>
                        <p class="text-xs text-gray-400 mt-1">{{ $note->created_at->format('Y/m/d H:i') }} — {{ $note->user?->name ?? 'سیستم' }}</p>
                    </div>
                    @empty
                    <p class="text-sm text-gray-400">یادداشتی ثبت نشده.</p>
                    @endforelse

                    <form method="POST" action="{{ route('admin.shop.orders.note', $order) }}" class="mt-4">
                        @csrf
                        <textarea name="note" rows="2" required placeholder="یادداشت جدید..."
                                  class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm"></textarea>
                        <div class="flex items-center justify-between mt-2">
                            <label class="flex items-center gap-2 text-sm text-gray-600">
                                <input type="checkbox" name="is_private" value="1" checked class="rounded"> خصوصی
                            </label>
                            <button class="px-4 py-1.5 bg-indigo-600 text-white rounded-lg text-sm">ثبت یادداشت</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- ستون کناری --}}
        <div class="space-y-6">
            {{-- وضعیت فعلی --}}
            <div class="bg-white rounded-xl shadow-sm p-5">
                <h3 class="font-semibold text-gray-800 mb-3">وضعیت</h3>
                @php $color = \Modules\Shop\Models\Order::statusColor($order->status) @endphp
                <span class="inline-flex px-3 py-1 rounded-full text-sm font-medium bg-{{ $color }}-100 text-{{ $color }}-800 mb-3">
                    {{ \Modules\Shop\Models\Order::statusLabel($order->status) }}
                </span>
                <div class="text-sm text-gray-600 mt-2">
                    <div class="flex justify-between py-1"><span>پرداخت</span>
                        <span class="{{ $order->payment_status === 'paid' ? 'text-green-600' : 'text-red-500' }}">
                            {{ \Modules\Shop\Models\Order::paymentStatusLabel($order->payment_status) }}
                        </span>
                    </div>
                    @if($order->tracking_code)
                    <div class="flex justify-between py-1"><span>کد رهگیری</span><span class="font-mono">{{ $order->tracking_code }}</span></div>
                    @endif
                    {{-- تأیید دستی پرداخت: چه کسی و کی (ManualPaymentService) --}}
                    @if($manual = ($order->payment?->gateway_data['manual_confirmation'] ?? null))
                    <div class="flex justify-between py-1"><span>تأیید دستی پرداخت</span>
                        <span>{{ \App\Models\User::find($manual['by'] ?? 0)?->name ?? '—' }} · {{ $manual['at'] ?? '' }}</span>
                    </div>
                    @endif
                    {{-- پرداخت آفلاین: فیش از دیسک خصوصی، فقط از مسیر ادمین --}}
                    @if($order->payment?->gateway === 'offline')
                    @php
                        $offlineData = $order->payment->gateway_data ?? [];
                        $hasReceipt  = \Modules\Shop\Payments\OfflineReceipts::locate($order->payment) !== null;
                    @endphp
                    <div class="flex justify-between py-1"><span>فیش واریز</span>
                        @if($hasReceipt)
                        <a href="{{ route('admin.shop.payments.receipt', $order->payment) }}" target="_blank" rel="noopener noreferrer" class="text-indigo-600 hover:underline">مشاهده</a>
                        @else
                        <span class="text-red-500">ندارد</span>
                        @endif
                    </div>
                    @if(($offlineData['account_number'] ?? '') !== '')
                    <div class="flex justify-between py-1"><span>شماره حساب/پیگیری</span><span class="font-mono">{{ $offlineData['account_number'] }}</span></div>
                    @endif
                    @if(($offlineData['transfer_date'] ?? '') !== '')
                    <div class="flex justify-between py-1"><span>تاریخ واریز</span><span>{{ $offlineData['transfer_date'] }}</span></div>
                    @endif
                    <div class="flex justify-between py-1"><span>بررسی فیش</span>
                        @if($order->payment->isAwaitingReview())
                        <span class="text-red-500">در انتظار</span>
                        @elseif($order->payment->isCompleted())
                        <span class="text-green-600">تأییدشده</span>
                        @elseif($order->payment->isFailed())
                        <span class="text-red-500">ردشده</span>
                        @else
                        <span class="text-gray-400">فیشی ثبت نشده</span>
                        @endif
                    </div>
                    @endif
                </div>

                {{-- تأیید/رد فیش: تا تأیید، سفارش پرداخت‌نشده و دانلود بسته است --}}
                @if($order->payment?->gateway === 'offline' && $order->payment->isAwaitingReview() && $order->status === \Modules\Shop\Models\Order::STATUS_PENDING)
                <div class="mt-3 pt-3 border-t border-gray-100 space-y-2">
                    <form method="POST" action="{{ route('admin.shop.payments.approve', $order->payment) }}"
                          onsubmit="return confirm('فیش با حساب بانکی تطبیق داده شد؟ با تأیید، دانلود برای مشتری باز می‌شود.')">
                        @csrf
                        <button class="w-full py-2 bg-indigo-600 text-white rounded-lg text-sm">تأیید فیش</button>
                    </form>
                    <form method="POST" action="{{ route('admin.shop.payments.reject', $order->payment) }}"
                          onsubmit="return confirm('فیش رد و سفارش لغو شود؟')">
                        @csrf
                        <input type="text" name="reason" placeholder="دلیل رد فیش..." required maxlength="500"
                               class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm mb-2">
                        <button class="w-full py-2 bg-red-50 border border-red-200 text-red-600 rounded-lg text-sm hover:bg-red-100">رد فیش</button>
                    </form>
                </div>
                {{-- پول بیرون از سایت رسیده (کارت‌به‌کارت خارج از سایت، سفارش منتقل‌شده):
                     همان نتیجه‌ی تأیید فیش — پرداخت‌شده و «در حال پردازش» (ManualPaymentService) --}}
                @elseif(! $order->isPaid() && ! in_array($order->status, [\Modules\Shop\Models\Order::STATUS_CANCELLED, \Modules\Shop\Models\Order::STATUS_REFUNDED], true) && $order->payment_status !== \Modules\Shop\Models\Order::PAYMENT_REFUNDED)
                <div class="mt-3 pt-3 border-t border-gray-100">
                    <form method="POST" action="{{ route('admin.shop.orders.confirm-payment', $order) }}"
                          onsubmit="return confirm('مبلغ این سفارش را بیرون از سایت دریافت کرده‌اید؟ پرداخت به نام شما ثبت و سفارش پرداخت‌شده{{ $order->status === \Modules\Shop\Models\Order::STATUS_PENDING ? ' و «در حال پردازش»' : '' }} می‌شود.')">
                        @csrf
                        <button class="w-full py-2 bg-indigo-600 text-white rounded-lg text-sm">تأیید پرداخت</button>
                    </form>
                </div>
                @endif
            </div>

            {{-- اطلاعات مشتری --}}
            <div class="bg-white rounded-xl shadow-sm p-5">
                <h3 class="font-semibold text-gray-800 mb-3">مشتری</h3>
                <p class="text-sm font-medium text-gray-800">{{ $order->user?->name }}</p>
                <p class="text-sm text-gray-500">{{ $order->user?->email }}</p>
            </div>

            {{-- آدرس ارسال --}}
            @if($order->shipping_address)
            <div class="bg-white rounded-xl shadow-sm p-5">
                <h3 class="font-semibold text-gray-800 mb-3">آدرس ارسال</h3>
                <div class="text-sm text-gray-600 space-y-1">
                    <p>{{ $order->shipping_address['receiver_name'] ?? '' }}</p>
                    <p>{{ $order->shipping_address['phone'] ?? '' }}</p>
                    <p>{{ $order->shipping_address['province'] ?? '' }}، {{ $order->shipping_address['city'] ?? '' }}</p>
                    <p>{{ $order->shipping_address['address'] ?? '' }}</p>
                </div>
            </div>
            @endif

            {{-- Lغو سریع --}}
            @if(in_array(\Modules\Shop\Models\Order::STATUS_CANCELLED, $allowedTransitions))
            <form method="POST" action="{{ route('admin.shop.orders.cancel', $order) }}"
                  onsubmit="return confirm('آیا از لغو این سفارش مطمئن هستید؟')">
                @csrf
                @method('DELETE')
                <input type="text" name="reason" placeholder="دلیل لغو..."
                       class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm mb-2">
                <button class="w-full py-2 bg-red-50 border border-red-200 text-red-600 rounded-lg text-sm hover:bg-red-100">
                    لغو سفارش
                </button>
            </form>
            @endif
        </div>
    </div>
</div>
@endsection
