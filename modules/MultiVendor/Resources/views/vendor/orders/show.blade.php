@extends('multi-vendor::vendor.layouts.app')
@section('title', 'سفارش ' . $order->order_number)

@section('content')
<div class="p-6 space-y-5 max-w-3xl">

    <div class="flex items-center justify-between">
        <h1 class="text-xl font-bold text-gray-900">سفارش {{ $order->order_number }}</h1>
        <a href="{{ route('vendor.orders.index') }}" class="text-sm text-indigo-600 hover:underline">← بازگشت</a>
    </div>

    {{-- وضعیت + تغییر --}}
    <div class="bg-white rounded-xl shadow-sm p-5" x-data="{ editing: false }">
        <div class="flex items-center justify-between mb-4">
            <div>
                <span class="text-sm text-gray-500">وضعیت: </span>
                <span class="font-semibold">{{ \Modules\Shop\Models\Order::statusLabel($order->status) }}</span>
            </div>
            {{-- سفارش چندفروشنده‌ای: وضعیت مال همه است، یک فروشنده عوضش نمی‌کند --}}
            @if(! ($shared ?? false) && in_array($order->status, ['processing', 'shipped']))
            <button @click="editing = !editing"
                    class="text-sm text-indigo-600 hover:underline">تغییر وضعیت</button>
            @endif
        </div>

        <div x-show="editing" class="border-t border-gray-100 pt-4">
            <form method="POST" action="{{ route('vendor.orders.update-status', $order) }}" class="flex flex-wrap gap-3 items-end">
                @csrf @method('PATCH')
                <div>
                    <label class="text-xs text-gray-500">وضعیت جدید</label>
                    <select name="status" class="mt-1 border border-gray-300 rounded-lg px-3 py-2 text-sm">
                        @if($order->status === 'processing')
                        <option value="shipped">ارسال شده</option>
                        @endif
                        @if($order->status === 'shipped')
                        <option value="delivered">تحویل داده شده</option>
                        @endif
                    </select>
                </div>
                <div>
                    <label class="text-xs text-gray-500">کد رهگیری</label>
                    <input type="text" name="tracking_code" placeholder="اختیاری"
                           class="mt-1 border border-gray-300 rounded-lg px-3 py-2 text-sm">
                </div>
                <button type="submit" class="px-4 py-2 bg-indigo-600 text-white text-sm rounded-lg hover:bg-indigo-700">
                    ثبت
                </button>
            </form>
        </div>
    </div>

    {{-- آیتم‌ها --}}
    <div class="bg-white rounded-xl shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 font-semibold text-gray-700">اقلام سفارش</div>
        <table class="w-full text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">محصول</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">تعداد</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">قیمت واحد</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">جمع</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach($order->items as $item)
                @php $snap = $item->product_snapshot; @endphp
                <tr>
                    <td class="px-4 py-3 font-medium text-gray-900">{{ $snap['title'] ?? "محصول #{$item->product_id}" }}</td>
                    <td class="px-4 py-3">{{ $item->quantity }}</td>
                    <td class="px-4 py-3">{{ number_format($item->unit_price) }}</td>
                    <td class="px-4 py-3 font-semibold">{{ number_format($item->total) }}</td>
                </tr>
                @endforeach
            </tbody>
            <tfoot class="bg-gray-50 font-semibold">
                <tr>
                    <td colspan="3" class="px-4 py-3 text-left">{{ ($shared ?? false) ? 'جمع اقلام شما' : 'جمع کل' }}</td>
                    <td class="px-4 py-3 text-indigo-600">{{ number_format($vendorTotal ?? $order->total) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>

    {{-- آدرس --}}
    @if($order->shipping_address)
    <div class="bg-white rounded-xl shadow-sm p-5">
        <p class="text-sm font-semibold text-gray-700 mb-2">آدرس تحویل</p>
        <p class="text-sm text-gray-600">{{ $order->shipping_address['full_address'] ?? json_encode($order->shipping_address) }}</p>
    </div>
    @endif

</div>
@endsection
