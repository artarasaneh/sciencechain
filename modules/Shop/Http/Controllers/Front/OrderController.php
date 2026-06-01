<?php

namespace Modules\Shop\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Shop\Models\Order;
use Modules\Shop\Services\InvoiceService;
use Modules\Shop\Services\OrderService;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService   $orderService,
        private readonly InvoiceService $invoiceService,
    ) {}

    /** لیست سفارشات کاربر */
    public function index(Request $request): View
    {
        $query = Order::forUser(auth()->id())->with(['items'])->latest();

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        $orders = $query->paginate(10)->withQueryString();

        return view('shop::front.orders.index', compact('orders'));
    }

    /** جزئیات سفارش کاربر */
    public function show(Order $order): View|RedirectResponse
    {
        $this->authorizeOrder($order);

        $order->load(['items', 'statusHistory', 'payment']);

        return view('shop::front.orders.show', compact('order'));
    }

    /** دانلود فاکتور */
    public function invoice(Order $order): \Illuminate\Http\Response|RedirectResponse
    {
        $this->authorizeOrder($order);

        if (! $order->isPaid()) {
            return back()->with('error', 'فاکتور فقط برای سفارشات پرداخت‌شده قابل دانلود است.');
        }

        return $this->invoiceService->download($order);
    }

    /** درخواست لغو */
    public function cancel(Request $request, Order $order): RedirectResponse
    {
        $this->authorizeOrder($order);

        if (! $order->isPending()) {
            return back()->with('error', 'این سفارش قابل لغو نیست.');
        }

        $reason = $request->input('reason', 'درخواست مشتری');

        try {
            $this->orderService->cancel($order, $reason, auth()->id());
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'سفارش شما لغو شد.');
    }

    /** بررسی مالکیت سفارش */
    private function authorizeOrder(Order $order): void
    {
        if ($order->user_id !== auth()->id()) {
            abort(403);
        }
    }
}
