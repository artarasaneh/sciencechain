<?php

namespace Modules\MultiVendor\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\MultiVendor\Models\Vendor;
use Modules\Shop\Models\Order;

class OrderController extends Controller
{
    /** لیست سفارشات فروشنده */
    public function index(Request $request): View
    {
        /** @var Vendor $vendor */
        $vendor = $request->attributes->get('vendor');

        // اگر Livewire نصب است از component استفاده می‌شود
        return view('multi-vendor::vendor.orders.index', compact('vendor'));
    }

    /**
     * جزئیات سفارش.
     *
     * سفارش چندفروشنده‌ای (`vendor_id` نال، فروشنده روی اقلام): فقط اقلام و
     * جمعِ خودِ این فروشنده نشان داده می‌شود، نه محصول و مبلغ فروشنده‌ی دیگر.
     */
    public function show(Request $request, Order $order): View
    {
        /** @var Vendor $vendor */
        $vendor = $request->attributes->get('vendor');
        abort_unless(Order::ofVendor($vendor->id)->whereKey($order->id)->exists(), 403);

        $shared = (int) $order->vendor_id !== (int) $vendor->id;

        $order->load([
            'items' => fn ($i) => $shared ? $i->where('vendor_id', $vendor->id) : $i,
            'user',
        ]);

        $vendorTotal = $shared ? (int) $order->items->sum('total') : (int) $order->total;

        return view('multi-vendor::vendor.orders.show', compact('order', 'vendor', 'shared', 'vendorTotal'));
    }

    /** تغییر وضعیت سفارش توسط فروشنده (ارسال، تحویل) */
    public function updateStatus(Request $request, Order $order): RedirectResponse
    {
        /** @var Vendor $vendor */
        $vendor = $request->attributes->get('vendor');
        abort_unless((int) $order->vendor_id === (int) $vendor->id, 403);

        $request->validate([
            'status'        => 'required|in:processing,shipped,delivered',
            'tracking_code' => 'nullable|string|max:100',
            'carrier'       => 'nullable|string|max:60',
        ]);

        $updateData = ['status' => $request->status];

        if ($request->status === 'shipped') {
            $updateData['tracking_code'] = $request->tracking_code;
            $updateData['carrier']       = $request->carrier;
            $updateData['shipped_at']    = now();
        }

        if ($request->status === 'delivered') {
            $updateData['delivered_at'] = now();
        }

        $order->update($updateData);

        return redirect()->route('vendor.orders.show', $order)
            ->with('success', 'وضعیت سفارش بروزرسانی شد.');
    }
}
