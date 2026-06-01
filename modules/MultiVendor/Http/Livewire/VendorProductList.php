<?php

namespace Modules\MultiVendor\Http\Livewire;

use Livewire\Component;
use Livewire\WithPagination;
use Modules\MultiVendor\Models\Vendor;
use Modules\Shop\Models\Product;

/** لیست محصولات فروشنده با جستجو و فیلتر live */
class VendorProductList extends Component
{
    use WithPagination;

    public Vendor $vendor;
    public string $search  = '';
    public string $status  = '';
    public string $sortBy  = 'created_at';
    public string $sortDir = 'desc';

    public function mount(Vendor $vendor): void
    {
        $this->vendor = $vendor;
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function sort(string $field): void
    {
        if ($this->sortBy === $field) {
            $this->sortDir = $this->sortDir === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortBy  = $field;
            $this->sortDir = 'desc';
        }
    }

    public function toggleStatus(int $productId): void
    {
        $product = Product::where('id', $productId)
            ->where('seller_id', $this->vendor->user_id)
            ->firstOrFail();

        $product->update([
            'status' => $product->status === 'published' ? 'draft' : 'published',
        ]);
    }

    public function render(): \Illuminate\View\View
    {
        $query = Product::where('seller_id', $this->vendor->user_id)
            ->when($this->search, fn ($q) => $q->where('title', 'like', "%{$this->search}%")
                ->orWhere('sku', 'like', "%{$this->search}%"))
            ->when($this->status, fn ($q) => $q->where('status', $this->status))
            ->orderBy($this->sortBy, $this->sortDir);

        return view('multi-vendor::livewire.vendor-product-list', [
            'products' => $query->paginate(20),
        ]);
    }
}
