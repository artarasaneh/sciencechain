@extends('multi-vendor::vendor.layouts.app')
@section('title', 'سفارشات')

@section('content')
<div class="p-6">
    <h1 class="text-xl font-bold text-gray-900 mb-6">سفارشات من</h1>

    @if(class_exists(\Livewire\Livewire::class))
        @livewire('vendor-order-list', ['vendor' => $vendor])
    @else
        {{-- Alpine fallback --}}
        <div x-data="{ search: '', status: '' }">
            <div class="bg-white rounded-xl shadow-sm p-4 mb-4 flex flex-wrap gap-3">
                <input type="text" x-model="search" placeholder="شماره سفارش..."
                       class="flex-1 min-w-40 border border-gray-300 rounded-lg px-3 py-2 text-sm">
                <select x-model="status" class="border border-gray-300 rounded-lg px-3 py-2 text-sm">
                    <option value="">همه وضعیت‌ها</option>
                    @foreach(['processing' => 'در حال پردازش','shipped' => 'ارسال شده','delivered' => 'تحویل شده','completed' => 'تکمیل','cancelled' => 'لغو'] as $v => $l)
                    <option value="{{ $v }}">{{ $l }}</option>
                    @endforeach
                </select>
            </div>

            <div class="bg-white rounded-xl shadow-sm overflow-hidden">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">شماره سفارش</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">مشتری</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">مبلغ</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">وضعیت</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">تاریخ</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse(\Modules\Shop\Models\Order::ofVendor($vendor->id)->withSum(['items as vendor_items_total' => fn ($i) => $i->where('vendor_id', $vendor->id)], 'total')->with('user')->latest()->paginate(20) as $order)
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 font-mono text-indigo-700">{{ $order->order_number }}</td>
                            <td class="px-4 py-3">{{ $order->user?->name ?? '—' }}</td>
                            <td class="px-4 py-3">{{ number_format($order->vendor_id === null ? (int) $order->vendor_items_total : $order->total) }}</td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 rounded-full text-xs bg-gray-100 text-gray-700">
                                    {{ \Modules\Shop\Models\Order::statusLabel($order->status) }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-gray-500 text-xs">{{ $order->created_at->diffForHumans() }}</td>
                            <td class="px-4 py-3">
                                <a href="{{ route('vendor.orders.show', $order) }}"
                                   class="text-xs text-indigo-600 hover:underline">جزئیات</a>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="6" class="px-4 py-8 text-center text-gray-400">سفارشی وجود ندارد</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection
