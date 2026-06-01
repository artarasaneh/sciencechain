<?php

namespace Modules\Shop\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Shop\Models\Product;
use Modules\Shop\Models\StockMovement;
use Modules\Shop\Models\Warehouse;
use Modules\Shop\Services\StockService;

class StockMovementController extends Controller
{
    public function __construct(private readonly StockService $stockService) {}

    /** تاریخچه کل جابجایی‌ها با فیلتر */
    public function index(Request $request): View
    {
        $query = StockMovement::with(['product', 'variation', 'warehouse', 'creator'])
            ->orderByDesc('id');

        if ($request->filled('product_id')) {
            $query->where('product_id', $request->product_id);
        }

        if ($request->filled('warehouse_id')) {
            $query->where('warehouse_id', $request->warehouse_id);
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('from')) {
            $query->whereDate('created_at', '>=', $request->from);
        }

        if ($request->filled('to')) {
            $query->whereDate('created_at', '<=', $request->to);
        }

        $movements  = $query->paginate(30)->withQueryString();
        $warehouses = Warehouse::active()->get();

        return view('shop::admin.stock.movements', compact('movements', 'warehouses'));
    }

    /** فرم تعدیل دستی موجودی */
    public function adjustForm(): View
    {
        $warehouses = Warehouse::active()->get();
        $products   = Product::published()->orderBy('title')->get(['id', 'title', 'sku']);

        return view('shop::admin.stock.adjust', compact('warehouses', 'products'));
    }

    /** پردازش تعدیل موجودی */
    public function adjust(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'product_id'   => ['required', 'exists:products,id'],
            'variation_id' => ['nullable', 'exists:product_variations,id'],
            'warehouse_id' => ['required', 'exists:warehouses,id'],
            'new_quantity' => ['required', 'integer', 'min:0'],
            'note'         => ['nullable', 'string', 'max:500'],
        ]);

        $this->stockService->adjust(
            productId:   $data['product_id'],
            newQuantity: $data['new_quantity'],
            variationId: $data['variation_id'] ?? null,
            warehouseId: $data['warehouse_id'],
            note:        $data['note'] ?? 'تعدیل دستی توسط ادمین',
        );

        return redirect()->route('admin.shop.stock.movements')
            ->with('success', 'موجودی با موفقیت تعدیل شد.');
    }

    /** فرم ورود موجودی (خرید) */
    public function restockForm(): View
    {
        $warehouses = Warehouse::active()->get();
        $products   = Product::orderBy('title')->get(['id', 'title', 'sku']);

        return view('shop::admin.stock.restock', compact('warehouses', 'products'));
    }

    /** پردازش ورود موجودی */
    public function restock(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'product_id'   => ['required', 'exists:products,id'],
            'variation_id' => ['nullable', 'exists:product_variations,id'],
            'warehouse_id' => ['required', 'exists:warehouses,id'],
            'quantity'     => ['required', 'integer', 'min:1'],
            'unit_cost'    => ['nullable', 'integer', 'min:0'],
            'note'         => ['nullable', 'string', 'max:500'],
        ]);

        $this->stockService->restock(
            productId:   $data['product_id'],
            quantity:    $data['quantity'],
            variationId: $data['variation_id'] ?? null,
            warehouseId: $data['warehouse_id'],
            unitCost:    $data['unit_cost'] ?? 0,
            note:        $data['note'] ?? '',
        );

        return redirect()->route('admin.shop.stock.movements')
            ->with('success', "موجودی {$data['quantity']} عدد اضافه شد.");
    }

    /** فرم انتقال بین انبارها */
    public function transferForm(): View
    {
        $warehouses = Warehouse::active()->get();
        $products   = Product::orderBy('title')->get(['id', 'title', 'sku']);

        return view('shop::admin.stock.transfer', compact('warehouses', 'products'));
    }

    /** پردازش انتقال موجودی */
    public function transfer(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'product_id'        => ['required', 'exists:products,id'],
            'variation_id'      => ['nullable', 'exists:product_variations,id'],
            'from_warehouse_id' => ['required', 'exists:warehouses,id'],
            'to_warehouse_id'   => ['required', 'exists:warehouses,id', 'different:from_warehouse_id'],
            'quantity'          => ['required', 'integer', 'min:1'],
            'note'              => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $this->stockService->transfer(
                productId:       $data['product_id'],
                quantity:        $data['quantity'],
                fromWarehouseId: $data['from_warehouse_id'],
                toWarehouseId:   $data['to_warehouse_id'],
                variationId:     $data['variation_id'] ?? null,
                note:            $data['note'] ?? '',
            );
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.shop.stock.movements')
            ->with('success', 'انتقال موجودی با موفقیت انجام شد.');
    }

    /** نمایش جزئیات یک جابجایی */
    public function show(StockMovement $movement): View
    {
        $movement->loadMissing(['product', 'variation', 'warehouse', 'creator']);

        return view('shop::admin.stock.show', compact('movement'));
    }
}
