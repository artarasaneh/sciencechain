<?php

namespace Modules\MultiVendor\Http\Livewire;

use Livewire\Component;
use Livewire\WithPagination;
use Modules\MultiVendor\Models\Vendor;
use Modules\Shop\Models\Order;

/** لیست سفارشات فروشنده با فیلتر live */
class VendorOrderList extends Component
{
    use WithPagination;

    public Vendor $vendor;
    public string $search = '';
    public string $status = '';
    public string $from   = '';
    public string $to     = '';

    public function mount(Vendor $vendor): void
    {
        $this->vendor = $vendor;
    }

    public function updatingSearch(): void { $this->resetPage(); }
    public function updatingStatus(): void { $this->resetPage(); }

    public function render(): \Illuminate\View\View
    {
        $query = Order::where('vendor_id', $this->vendor->id)
            ->where('is_sub_order', true)
            ->with(['user'])
            ->when($this->search, fn ($q) => $q->where('order_number', 'like', "%{$this->search}%")
                ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$this->search}%")))
            ->when($this->status, fn ($q) => $q->where('status', $this->status))
            ->when($this->from,   fn ($q) => $q->whereDate('created_at', '>=', $this->from))
            ->when($this->to,     fn ($q) => $q->whereDate('created_at', '<=', $this->to))
            ->latest();

        $statusCounts = Order::where('vendor_id', $this->vendor->id)
            ->where('is_sub_order', true)
            ->selectRaw('status, COUNT(*) as cnt')
            ->groupBy('status')
            ->pluck('cnt', 'status');

        return view('multi-vendor::livewire.vendor-order-list', [
            'orders'       => $query->paginate(20),
            'statusCounts' => $statusCounts,
        ]);
    }
}
