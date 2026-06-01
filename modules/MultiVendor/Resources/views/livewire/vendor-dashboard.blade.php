{{-- Livewire component: VendorDashboard --}}
<div>
    {{-- Period selector --}}
    <div class="flex gap-2 mb-4">
        @foreach(['today' => 'امروز', 'week' => 'این هفته', 'month' => 'این ماه'] as $p => $label)
        <button wire:click="setPeriod('{{ $p }}')"
                class="px-3 py-1 rounded-lg text-sm transition
                       {{ $period === $p ? 'bg-indigo-600 text-white' : 'bg-white text-gray-600 border border-gray-200 hover:bg-gray-50' }}">
            {{ $label }}
        </button>
        @endforeach
    </div>

    {{-- Quick stats --}}
    <div class="grid grid-cols-3 gap-4 mb-5">
        <div class="bg-white rounded-xl shadow-sm p-4">
            <p class="text-xs text-gray-500">درآمد دوره</p>
            <p class="text-xl font-bold text-indigo-600">{{ number_format(collect($chartData['revenue'])->sum()) }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm p-4">
            <p class="text-xs text-gray-500">سفارشات دوره</p>
            <p class="text-xl font-bold text-emerald-600">{{ collect($chartData['orders'])->sum() }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm p-4">
            <p class="text-xs text-gray-500">موجودی قابل تسویه</p>
            <p class="text-xl font-bold text-amber-600">{{ number_format($availableBalance) }}</p>
        </div>
    </div>

    {{-- Chart --}}
    <div class="bg-white rounded-xl shadow-sm p-5"
         x-data="vendorLivewireChart(@js($chartData))"
         x-init="render()"
         wire:key="chart-{{ $period }}">
        <div id="vendor-lw-chart" class="h-56"></div>
    </div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
<script>
function vendorLivewireChart(data) {
    return {
        chart: null,
        render() {
            if (this.chart) { this.chart.destroy(); }
            this.chart = new ApexCharts(document.querySelector('#vendor-lw-chart'), {
                series: [
                    { name: 'درآمد', type: 'area', data: data.revenue },
                    { name: 'سفارشات', type: 'bar', data: data.orders },
                ],
                chart: { height: 224, toolbar: { show: false }, fontFamily: 'inherit' },
                colors: ['#6366f1', '#10b981'],
                fill: { type: ['gradient', 'solid'], gradient: { opacityFrom: 0.4, opacityTo: 0.05 } },
                xaxis: { categories: data.labels, labels: { style: { fontSize: '10px' } } },
                yaxis: [
                    { labels: { formatter: v => new Intl.NumberFormat('fa-IR').format(v) } },
                    { opposite: true, title: { text: 'سفارشات' } },
                ],
                stroke: { curve: 'smooth', width: [2, 0] },
                dataLabels: { enabled: false },
                grid: { borderColor: '#f3f4f6' },
                legend: { position: 'top' },
            });
            this.chart.render();
        }
    };
}
</script>
@endpush
