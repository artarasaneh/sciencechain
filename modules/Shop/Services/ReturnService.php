<?php

namespace Modules\Shop\Services;

use Illuminate\Support\Str;
use Modules\Shop\Events\ReturnRefunded;
use Modules\Shop\Models\Order;
use Modules\Shop\Models\OrderItem;
use Modules\Shop\Models\ReturnRequest;

class ReturnService
{
    public function __construct(private readonly WalletService $walletService) {}

    /**
     * ثبت درخواست مرجوعی
     *
     * @param array{reason:string, description?:string, images?:array} $data
     * @throws \RuntimeException
     */
    public function create(int $userId, int $orderItemId, array $data): ReturnRequest
    {
        $item = OrderItem::with('order')->findOrFail($orderItemId);

        if ($item->order->user_id !== $userId) {
            throw new \RuntimeException('دسترسی غیرمجاز.');
        }

        if (! in_array($item->order->status, [Order::STATUS_DELIVERED, Order::STATUS_COMPLETED], true)) {
            throw new \RuntimeException('فقط سفارشات تحویل‌شده قابل مرجوعی هستند.');
        }

        if (ReturnRequest::where('order_item_id', $orderItemId)->exists()) {
            throw new \RuntimeException('برای این آیتم قبلاً درخواست مرجوعی ثبت شده است.');
        }

        return ReturnRequest::create([
            'return_number' => 'RET-' . strtoupper(Str::random(8)),
            'order_id'      => $item->order_id,
            'order_item_id' => $orderItemId,
            'user_id'       => $userId,
            'reason'        => $data['reason'],
            'description'   => $data['description'] ?? null,
            'images'        => $data['images'] ?? null,
            'status'        => ReturnRequest::STATUS_PENDING,
        ]);
    }

    /**
     * تأیید درخواست توسط ادمین
     */
    public function approve(ReturnRequest $request, ?string $adminNote = null): void
    {
        $request->update([
            'status'     => ReturnRequest::STATUS_APPROVED,
            'admin_note' => $adminNote,
        ]);
    }

    /**
     * رد درخواست توسط ادمین
     */
    public function reject(ReturnRequest $request, string $reason): void
    {
        $request->update([
            'status'     => ReturnRequest::STATUS_REJECTED,
            'admin_note' => $reason,
        ]);
    }

    /**
     * پردازش استرداد وجه
     *
     * بعد از ثبت، `ReturnRefunded` شلیک می‌شود تا ماژولی که با این قلم چیزی داده (دسترسی دوره) پسش بگیرد
     * (۲۰۲۶-۱۲-۰۸).
     *
     * @throws \RuntimeException
     */
    public function processRefund(
        ReturnRequest $request,
        int $amount,
        string $method = 'wallet'
    ): void {
        if ($request->status !== ReturnRequest::STATUS_RECEIVED) {
            throw new \RuntimeException('ابتدا باید کالا دریافت شده باشد.');
        }

        if ($method === 'wallet') {
            $this->walletService->charge(
                userId:        $request->user_id,
                amount:        $amount,
                description:   "استرداد مرجوعی {$request->return_number}",
                referenceType: ReturnRequest::class,
                referenceId:   $request->id,
            );
        }

        $request->update([
            'status'        => ReturnRequest::STATUS_REFUNDED,
            'refund_amount' => $amount,
            'refund_method' => $method,
        ]);

        event(new ReturnRefunded($request));
    }

    /**
     * تغییر وضعیت به «کالا دریافت شد»
     */
    public function markReceived(ReturnRequest $request): void
    {
        $request->update(['status' => ReturnRequest::STATUS_RECEIVED]);
    }
}
