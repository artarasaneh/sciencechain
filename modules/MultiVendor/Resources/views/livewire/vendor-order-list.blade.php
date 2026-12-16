{{-- Livewire component: VendorOrderList --}}
<div>
    <div class="flex flex-wrap gap-3 mb-4">
        <input wire:model.live.debounce.300ms="search" type="text"
               placeholder="شماره سفارش..."
               class="flex-1 min-w-40 border border-gray-300 rounded-lg px-3 py-2 text-sm">
        <select wire:model.live="status" class="border border-gray-300 rounded-lg px-3 py-2 text-sm">
            <option value="">همه وضعیت‌ها</option>
            @foreach(['processing' => 'در حال پردازش','shipped' => 'ارسال شده','delivered' => 'تحویل شده','completed' => 'تکمیل','cancelled' => 'لغو'] as $v => $l)
            <option value="{{ $v }}">{{ $l }}</option>
            @endforeach
        </select>
        <input wire:model.live="from" type="date" class="border border-gray-300 rounded-lg px-3 py-2 text-sm">
        <input wire:model.live="to"   type="date" class="border border-gray-300 rounded-lg px-3 py-2 text-sm">
    </div>

    {{-- Status tabs --}}
    <div class="flex gap-2 mb-4 text-xs">
        @foreach($statusCounts as $s => $cnt)
        <span class="px-2 py-1 rounded bg-gray-100 text-gray-600">
            {{ \Modules\Shop\Models\Order::statusLabel($s) }}: {{ $cnt }}
        </span>
        @endforeach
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
                @forelse($orders as $order)
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-3 font-mono text-indigo-700 text-xs">{{ $order->order_number }}</td>
                    <td class="px-4 py-3">{{ $order->user?->name ?? '—' }}</td>
                    <td class="px-4 py-3">{{ number_format($order->vendor_id === null ? (int) $order->vendor_items_total : $order->total) }}</td>
                    <td class="px-4 py-3">
                        <span class="px-2 py-0.5 rounded-full text-xs bg-gray-100 text-gray-700">
                            {{ \Modules\Shop\Models\Order::statusLabel($order->status) }}
                        </span>
                    </td>
                    <td class="px-4 py-3 text-gray-400 text-xs">{{ $order->created_at->diffForHumans() }}</td>
                    <td class="px-4 py-3">
                        <a href="{{ route('vendor.orders.show', $order) }}" class="text-xs text-indigo-600 hover:underline">جزئیات</a>
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" class="px-4 py-8 text-center text-gray-400">سفارشی یافت نشد</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="px-4 py-3">{{ $orders->links() }}</div>
    </div>

    <div wire:loading class="fixed bottom-4 left-4 bg-indigo-600 text-white px-4 py-2 rounded-lg text-sm shadow">
        در حال بارگذاری...
    </div>
</div>
