@extends('multi-vendor::vendor.layouts.app')
@section('title', 'داشبورد')

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
@endpush

@section('content')
<div class="p-6 space-y-6">

    {{-- KPI Cards --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white rounded-xl shadow-sm p-5 border-r-4 border-indigo-500">
            <p class="text-xs text-gray-500">موجودی قابل تسویه</p>
            <p class="text-2xl font-bold text-indigo-600 mt-1">{{ number_format($availableBalance) }}</p>
            <p class="text-xs text-gray-400">تومان</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm p-5 border-r-4 border-amber-500">
            <p class="text-xs text-gray-500">موجودی در انتظار</p>
            <p class="text-2xl font-bold text-amber-600 mt-1">{{ number_format($pendingBalance) }}</p>
            <p class="text-xs text-gray-400">تومان</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm p-5 border-r-4 border-emerald-500">
            <p class="text-xs text-gray-500">کل سفارشات</p>
            <p class="text-2xl font-bold text-emerald-600 mt-1">{{ number_format($vendor->total_orders) }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm p-5 border-r-4 border-sky-500">
            <p class="text-xs text-gray-500">امتیاز فروشگاه</p>
            <p class="text-2xl font-bold text-sky-600 mt-1">{{ number_format($vendor->rating, 1) }}</p>
            <p class="text-xs text-gray-400">از ۵ — {{ $vendor->review_count }} نظر</p>
        </div>
    </div>

    @if(class_exists(\Livewire\Livewire::class))
        {{-- Livewire Component --}}
        @livewire('vendor-dashboard', ['vendor' => $vendor])
    @else
        {{-- Alpine.js fallback --}}
        <div class="bg-white rounded-xl shadow-sm p-5" x-data="vendorChart()" x-init="init()">
            <div class="flex items-center justify-between mb-4">
                <h2 class="font-semibold text-gray-800">نمودار فروش</h2>
                <div class="flex gap-2 text-sm">
                    @foreach(['today' => 'امروز', 'week' => 'این هفته', 'month' => 'این ماه'] as $p => $label)
                    <button @click="period = '{{ $p }}'; loadChart()"
                            :class="period === '{{ $p }}' ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-600'"
                            class="px-3 py-1 rounded-lg text-xs transition">{{ $label }}</button>
                    @endforeach
                </div>
            </div>
            <div id="vendor-chart" class="h-56"></div>
        </div>
    @endif

    {{-- سفارشات اخیر --}}
    <div class="bg-white rounded-xl shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 font-semibold text-gray-700">سفارشات اخیر</div>
        <table class="w-full text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">شماره سفارش</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">مشتری</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">مبلغ</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">وضعیت</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">تاریخ</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse(\Modules\Shop\Models\Order::ofVendor($vendor->id)->withSum(['items as vendor_items_total' => fn ($i) => $i->where('vendor_id', $vendor->id)], 'total')->with('user')->latest()->limit(8)->get() as $order)
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-3 font-mono text-indigo-700">
                        <a href="{{ route('vendor.orders.show', $order) }}" class="hover:underline">{{ $order->order_number }}</a>
                    </td>
                    <td class="px-4 py-3 text-gray-700">{{ $order->user?->name ?? 'ناشناس' }}</td>
                    <td class="px-4 py-3">{{ number_format($order->vendor_id === null ? (int) $order->vendor_items_total : $order->total) }}</td>
                    <td class="px-4 py-3">
                        <span class="px-2 py-0.5 rounded-full text-xs bg-gray-100 text-gray-700">
                            {{ \Modules\Shop\Models\Order::statusLabel($order->status) }}
                        </span>
                    </td>
                    <td class="px-4 py-3 text-gray-500 text-xs">{{ $order->created_at->diffForHumans() }}</td>
                </tr>
                @empty
                <tr><td colspan="5" class="px-4 py-6 text-center text-gray-400">سفارشی دریافت نشده</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

</div>

@unless(class_exists(\Livewire\Livewire::class))
<script>
function vendorChart() {
    return {
        period: 'month',
        chart: null,
        async init() { await this.loadChart(); },
        async loadChart() {
            // بارگذاری از API آنالیتیک در صورت نصب ماژول ShopAnalytics
            this.chart?.destroy();
            this.chart = new ApexCharts(document.querySelector('#vendor-chart'), {
                series: [{ name: 'درآمد', data: [] }],
                chart: { type: 'area', height: 224, toolbar: { show: false }, fontFamily: 'inherit' },
                colors: ['#6366f1'],
                xaxis: { categories: [] },
                dataLabels: { enabled: false },
                stroke: { curve: 'smooth', width: 2 },
                fill: { type: 'gradient', gradient: { opacityFrom: 0.3, opacityTo: 0.05 } },
                grid: { borderColor: '#f3f4f6' },
            });
            this.chart.render();
        }
    };
}
</script>
@endunless
@endsection
