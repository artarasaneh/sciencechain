<?php

namespace Modules\Shop\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Shop\Models\Order;
use Modules\Shop\Models\OrderNote;
use Modules\Shop\Services\InvoiceService;
use Modules\Shop\Services\ManualPaymentService;
use Modules\Shop\Services\OrderService;
use Modules\Shop\Services\OrderStateMachine;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService         $orderService,
        private readonly InvoiceService       $invoiceService,
        private readonly OrderStateMachine    $stateMachine,
        private readonly ManualPaymentService $manualPayments,
    ) {}

    /** لیست سفارشات با فیلتر پیشرفته */
    public function index(Request $request): View
    {
        $query = Order::with(['user'])->latest();

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($payment = $request->query('payment_status')) {
            // «منتظر بررسی فیش» وضعیت پرداخت است، نه سفارش (سفارش همان unpaid است)
            $payment === \Modules\Shop\Models\Payment::STATUS_AWAITING_REVIEW
                ? $query->whereHas('payment', fn ($q) => $q->where('status', $payment))
                : $query->where('payment_status', $payment);
        }

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                  ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%")
                                                     ->orWhere('email', 'like', "%{$search}%"));
            });
        }

        if ($from = $request->query('from')) {
            $query->whereDate('created_at', '>=', $from);
        }

        if ($to = $request->query('to')) {
            $query->whereDate('created_at', '<=', $to);
        }

        $orders   = $query->paginate(20)->withQueryString();
        $statuses = [
            Order::STATUS_PENDING, Order::STATUS_PROCESSING, Order::STATUS_SHIPPED,
            Order::STATUS_DELIVERED, Order::STATUS_COMPLETED, Order::STATUS_CANCELLED,
        ];

        return view('shop::admin.orders.index', compact('orders', 'statuses'));
    }

    /** جزئیات سفارش */
    public function show(Order $order): View
    {
        $order->load(['items', 'user', 'statusHistory', 'notes', 'payment']);
        $allowedTransitions = $this->stateMachine->allowedFor($order);

        return view('shop::admin.orders.show', compact('order', 'allowedTransitions'));
    }

    /** فرم ویرایش وضعیت */
    public function edit(Order $order): View
    {
        $order->load(['items', 'user']);
        $allowedTransitions = $this->stateMachine->allowedFor($order);

        return view('shop::admin.orders.edit', compact('order', 'allowedTransitions'));
    }

    /**
     * تغییر وضعیت سفارش، و ذخیره‌ی کد رهگیری
     *
     * کد رهگیری و شرکت حمل فقط ذخیره می‌شوند؛ وضعیت همانی است که مدیر انتخاب کرده، با یادداشت و تیک اطلاع‌رسانی خودش
     * (۲۰۲۶-۱۲-۰۸). فرم کد فعلی را از پیش پر می‌کند و پیش از این هر کد غیرخالی کل فرم را به `addTracking()` می‌سپرد:
     * وضعیت انتخاب‌شده، یادداشت و تیک نادیده می‌ماند و سفارشی که کد داشت دیگر از «ارسال شده» جلو نمی‌رفت. گزینه‌ی
     * «بدون تغییر وضعیت» (مقدار خالی) فقط کد رهگیری را عوض می‌کند، مثلاً برای اصلاح کد اشتباه.
     */
    public function update(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'status'          => ['nullable', 'string'],
            'comment'         => ['nullable', 'string', 'max:500'],
            'notify_customer' => ['nullable', 'boolean'],
            'tracking_code'   => ['nullable', 'string', 'max:100'],
            'carrier'         => ['nullable', 'string', 'max:60'],
        ]);

        $status   = (string) ($data['status'] ?? '');
        $tracking = trim((string) ($data['tracking_code'] ?? ''));

        if ($status === '' && $tracking === '') {
            return back()->with('error', 'وضعیتی انتخاب نشده و کد رهگیری‌ای هم وارد نشده است.');
        }

        $message = $status !== '' ? 'وضعیت سفارش به‌روز شد.' : 'کد رهگیری ذخیره شد.';

        try {
            if ($status !== '') {
                // اعتبار انتقال پیش از ذخیره‌ی کد، تا انتقالِ ردشده چیزی را عوض نکند
                $this->stateMachine->transition($order, $status);
            }

            if ($tracking !== '') {
                // پیش از تغییر وضعیت، تا ایمیل «ارسال شد» کد تازه را ببیند
                $this->orderService->saveTracking($order, $tracking, trim((string) ($data['carrier'] ?? '')));
            }

            if ($status === Order::STATUS_PROCESSING && ! $order->isPaid()) {
                // پول بیرون از سایت رسیده: «در حال پردازش» = پرداخت دستی تأییدشده، مثل تأیید فیش
                $this->manualPayments->confirm(
                    $order,
                    $request->user()?->id,
                    $data['comment'] ?? '',
                    (bool) ($data['notify_customer'] ?? true),
                );
                $message = 'پرداخت به‌صورت دستی تأیید شد و سفارش «در حال پردازش» است.';
            } elseif ($status !== '') {
                $this->orderService->changeStatus(
                    $order,
                    $status,
                    $data['comment'] ?? '',
                    (bool) ($data['notify_customer'] ?? true),
                );
            }
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.shop.orders.show', $order)
            ->with('success', $message);
    }

    /**
     * تأیید دستی پرداخت (پول بیرون از سایت رسیده): سفارش پرداخت‌شده و اگر «در انتظار»
     * بود «در حال پردازش» می‌شود. سفارشی که از قبل «تکمیل» ولی پرداخت‌نشده منتقل شده
     * هم با همین پرداخت‌شده می‌شود.
     */
    public function confirmPayment(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'comment' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $order = $this->manualPayments->confirm($order, $request->user()?->id, $data['comment'] ?? '');
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        $message = 'پرداخت به‌صورت دستی تأیید شد؛ وضعیت سفارش: «' . Order::statusLabel($order->status) . '».';

        return redirect()->route('admin.shop.orders.show', $order)->with('success', $message);
    }

    /** لغو سفارش */
    public function cancel(Request $request, Order $order): RedirectResponse
    {
        $reason = $request->input('reason', '');

        try {
            $this->orderService->cancel($order, $reason);
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.shop.orders.show', $order)
            ->with('success', 'سفارش لغو شد.');
    }

    /** دانلود فاکتور PDF */
    public function invoice(Order $order): \Illuminate\Http\Response
    {
        return $this->invoiceService->download($order);
    }

    /** ثبت یادداشت ادمین */
    public function storeNote(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'note'       => ['required', 'string', 'max:1000'],
            'is_private' => ['nullable', 'boolean'],
        ]);

        OrderNote::create([
            'order_id'   => $order->id,
            'user_id'    => auth()->id(),
            'note'       => $data['note'],
            'is_private' => $data['is_private'] ?? true,
            'created_at' => now(),
        ]);

        return back()->with('success', 'یادداشت ثبت شد.');
    }

    /** Bulk actions: تغییر وضعیت گروهی */
    public function bulkAction(Request $request): RedirectResponse
    {
        $request->validate([
            'ids'    => ['required', 'array'],
            'ids.*'  => ['integer'],
            'action' => ['required', 'string'],
        ]);

        $orders = Order::whereIn('id', $request->ids)->get();
        $count  = 0;
        $unpaid = 0;

        foreach ($orders as $order) {
            // تکمیل گروهی پرداخت **تأیید نمی‌کند**: یک انتخاب اشتباه در لیست
            // نباید دانلودِ ده‌ها سفارش پرداخت‌نشده (مثلاً منتقل‌شده) را باز کند.
            if ($request->action === 'complete' && ! $order->isPaid()) {
                $unpaid++;
                continue;
            }

            try {
                match ($request->action) {
                    'cancel'  => $this->orderService->cancel($order),
                    'ship'    => $this->orderService->changeStatus($order, Order::STATUS_SHIPPED),
                    'deliver' => $this->orderService->changeStatus($order, Order::STATUS_DELIVERED),
                    'complete'=> $this->orderService->changeStatus($order, Order::STATUS_COMPLETED),
                    default   => null,
                };
                $count++;
            } catch (\Throwable) {
                // skip invalid transitions
            }
        }

        $message = "{$count} سفارش به‌روز شد.";
        if ($unpaid > 0) {
            $message .= " {$unpaid} سفارش پرداخت‌نشده تکمیل نشد؛ هر کدام را از صفحه‌ی خودش با «تأیید پرداخت» پرداخت‌شده کنید.";
        }

        return back()->with('success', $message);
    }
}
