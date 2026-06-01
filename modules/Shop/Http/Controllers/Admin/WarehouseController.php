<?php

namespace Modules\Shop\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Shop\Models\StockMovement;
use Modules\Shop\Models\Warehouse;

class WarehouseController extends Controller
{
    /** لیست انبارها */
    public function index(): View
    {
        $warehouses = Warehouse::withCount('stockAlerts')->latest()->paginate(20);

        return view('shop::admin.warehouses.index', compact('warehouses'));
    }

    /** فرم ایجاد انبار */
    public function create(): View
    {
        return view('shop::admin.warehouses.create');
    }

    /** ذخیره انبار جدید */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name'         => ['required', 'string', 'max:100'],
            'code'         => ['required', 'string', 'max:20', 'unique:warehouses,code'],
            'manager_name' => ['nullable', 'string', 'max:100'],
            'phone'        => ['nullable', 'string', 'max:20'],
            'address'      => ['nullable', 'string', 'max:300'],
            'province'     => ['nullable', 'string', 'max:60'],
            'city'         => ['nullable', 'string', 'max:60'],
            'postal_code'  => ['nullable', 'string', 'max:10'],
            'is_default'   => ['boolean'],
            'is_active'    => ['boolean'],
        ]);

        $warehouse = Warehouse::create($data);

        if ($request->boolean('is_default')) {
            $warehouse->makeDefault();
        }

        return redirect()->route('admin.shop.warehouses.index')
            ->with('success', 'انبار با موفقیت ایجاد شد.');
    }

    /** نمایش جزئیات انبار و تاریخچه جابجایی */
    public function show(Warehouse $warehouse): View
    {
        $movements = $warehouse->stockMovements()
            ->with(['product', 'variation', 'creator'])
            ->paginate(30);

        return view('shop::admin.warehouses.show', compact('warehouse', 'movements'));
    }

    /** فرم ویرایش */
    public function edit(Warehouse $warehouse): View
    {
        return view('shop::admin.warehouses.edit', compact('warehouse'));
    }

    /** به‌روزرسانی انبار */
    public function update(Request $request, Warehouse $warehouse): RedirectResponse
    {
        $data = $request->validate([
            'name'         => ['required', 'string', 'max:100'],
            'code'         => ['required', 'string', 'max:20', "unique:warehouses,code,{$warehouse->id}"],
            'manager_name' => ['nullable', 'string', 'max:100'],
            'phone'        => ['nullable', 'string', 'max:20'],
            'address'      => ['nullable', 'string', 'max:300'],
            'province'     => ['nullable', 'string', 'max:60'],
            'city'         => ['nullable', 'string', 'max:60'],
            'postal_code'  => ['nullable', 'string', 'max:10'],
            'is_active'    => ['boolean'],
        ]);

        $warehouse->update($data);

        if ($request->boolean('is_default')) {
            $warehouse->makeDefault();
        }

        return redirect()->route('admin.shop.warehouses.index')
            ->with('success', 'انبار به‌روزرسانی شد.');
    }

    /** حذف انبار */
    public function destroy(Warehouse $warehouse): RedirectResponse
    {
        if ($warehouse->is_default) {
            return back()->with('error', 'انبار پیش‌فرض را نمی‌توان حذف کرد.');
        }

        if ($warehouse->stockMovements()->exists()) {
            return back()->with('error', 'این انبار دارای تاریخچه موجودی است و قابل حذف نیست.');
        }

        $warehouse->delete();

        return redirect()->route('admin.shop.warehouses.index')
            ->with('success', 'انبار حذف شد.');
    }

    /** گزارش موجودی فعلی انبار */
    public function stockReport(Warehouse $warehouse): View
    {
        // آخرین موجودی هر محصول در این انبار
        $stocks = StockMovement::select('product_id', 'variation_id')
            ->selectRaw('MAX(id) as last_movement_id')
            ->where('warehouse_id', $warehouse->id)
            ->groupBy('product_id', 'variation_id')
            ->with(['product', 'variation'])
            ->get()
            ->map(function ($row) use ($warehouse) {
                $last = StockMovement::find($row->last_movement_id);
                return [
                    'product'       => $row->product,
                    'variation'     => $row->variation,
                    'current_stock' => $last?->quantity_after ?? 0,
                ];
            })
            ->sortByDesc('current_stock');

        return view('shop::admin.warehouses.stock-report', compact('warehouse', 'stocks'));
    }
}
