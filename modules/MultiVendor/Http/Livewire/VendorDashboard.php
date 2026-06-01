<?php

namespace Modules\MultiVendor\Http\Livewire;

use Livewire\Component;
use Modules\MultiVendor\Models\Vendor;
use Modules\MultiVendor\Services\CommissionService;
use Modules\MultiVendor\Services\VendorService;

/**
 * داشبورد live پنل فروشنده
 * نیاز به: composer require livewire/livewire
 */
class VendorDashboard extends Component
{
    public Vendor $vendor;
    public string $period = 'month'; // today | week | month

    public function mount(Vendor $vendor): void
    {
        $this->vendor = $vendor;
    }

    public function setPeriod(string $period): void
    {
        $this->period = $period;
    }

    public function render(VendorService $vendorService, CommissionService $commissionService): \Illuminate\View\View
    {
        $stats = $vendorService->getDashboardStats($this->vendor);

        $chartData = $this->getSalesChart();

        return view('multi-vendor::livewire.vendor-dashboard', [
            'stats'             => $stats,
            'availableBalance'  => $commissionService->getAvailableBalance($this->vendor),
            'pendingBalance'    => $commissionService->getPendingBalance($this->vendor),
            'chartData'         => $chartData,
            'period'            => $this->period,
        ]);
    }

    /** @return array{labels:array,revenue:array,orders:array} */
    private function getSalesChart(): array
    {
        $from = match ($this->period) {
            'today' => today()->startOfDay(),
            'week'  => now()->startOfWeek(),
            default => now()->startOfMonth(),
        };

        $rows = \Illuminate\Support\Facades\DB::table('orders')
            ->where('vendor_id', $this->vendor->id)
            ->where('created_at', '>=', $from)
            ->whereIn('payment_status', ['paid', 'partial_refund'])
            ->selectRaw('DATE(created_at) as date, SUM(total) as revenue, COUNT(*) as cnt')
            ->groupByRaw('DATE(created_at)')
            ->orderBy('date')
            ->get()
            ->keyBy('date');

        $days   = (int) now()->diffInDays($from) + 1;
        $labels = $revenue = $orders = [];

        for ($i = $days - 1; $i >= 0; $i--) {
            $date     = now()->subDays($i)->toDateString();
            $labels[] = $date;
            $revenue[]= (int) ($rows[$date]->revenue ?? 0);
            $orders[] = (int) ($rows[$date]->cnt ?? 0);
        }

        return compact('labels', 'revenue', 'orders');
    }
}
