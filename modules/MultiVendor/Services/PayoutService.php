<?php

namespace Modules\MultiVendor\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\MultiVendor\Models\Vendor;
use Modules\MultiVendor\Models\VendorCommission;
use Modules\MultiVendor\Models\VendorPayout;
use Modules\MultiVendor\Models\VendorPayoutItem;

class PayoutService
{
    public function __construct(private readonly CommissionService $commissionService) {}

    /**
     * درخواست تسویه توسط فروشنده
     *
     * @throws \RuntimeException
     * @throws \Throwable
     */
    public function requestPayout(Vendor $vendor, ?array $accountDetails = null): VendorPayout
    {
        $available = $this->commissionService->getAvailableBalance($vendor);
        $minAmount = (int) config('multi-vendor.min_payout_amount', 100_000);

        if ($available < $minAmount) {
            throw new \RuntimeException(
                "موجودی قابل تسویه ({$available} تومان) کمتر از حداقل ({$minAmount} تومان) است."
            );
        }

        // بررسی درخواست pending موجود
        if ($vendor->payouts()->where('status', VendorPayout::STATUS_PENDING)->exists()) {
            throw new \RuntimeException('یک درخواست تسویه در حال بررسی دارید. لطفاً منتظر بمانید.');
        }

        $fee        = $this->calculateFee($available);
        $netAmount  = $available - $fee;
        $details    = $accountDetails ?? $vendor->payout_details ?? [];

        return DB::transaction(function () use ($vendor, $available, $fee, $netAmount, $details) {
            $payout = VendorPayout::create([
                'vendor_id'       => $vendor->id,
                'amount'          => $available,
                'fee'             => $fee,
                'net_amount'      => $netAmount,
                'method'          => $vendor->payout_method ?? 'bank_transfer',
                'account_details' => $details,
                'status'          => VendorPayout::STATUS_PENDING,
                'requested_at'    => now(),
            ]);

            // اتصال کمیسیون‌های cleared به این payout
            $commissions = $vendor->commissions()
                ->where('status', VendorCommission::STATUS_CLEARED)
                ->get();

            foreach ($commissions as $commission) {
                VendorPayoutItem::create([
                    'payout_id'     => $payout->id,
                    'commission_id' => $commission->id,
                    'amount'        => $commission->net_amount,
                ]);
            }

            return $payout;
        });
    }

    /**
     * تایید و پردازش پرداخت توسط ادمین
     */
    public function processPayout(VendorPayout $payout, int $adminId, string $referenceNumber, ?string $notes = null): VendorPayout
    {
        if ($payout->status !== VendorPayout::STATUS_PENDING) {
            throw new \RuntimeException("این تسویه در وضعیت {$payout->statusLabel()} است و قابل پردازش نیست.");
        }

        return DB::transaction(function () use ($payout, $adminId, $referenceNumber, $notes) {
            $payout->update([
                'status'           => VendorPayout::STATUS_COMPLETED,
                'reference_number' => $referenceNumber,
                'notes'            => $notes,
                'processed_at'     => now(),
                'processed_by'     => $adminId,
            ]);

            // علامت‌گذاری کمیسیون‌ها به‌عنوان paid
            $commissions = $payout->items()->with('commission')->get()
                ->map(fn ($pi) => $pi->commission)
                ->filter();

            $this->commissionService->markAsPaid($commissions);

            // بروزرسانی آمار vendor
            $payout->vendor->increment('total_sales', $payout->net_amount);

            return $payout->fresh();
        });
    }

    /**
     * رد و ناموفق اعلام کردن تسویه
     */
    public function failPayout(VendorPayout $payout, string $reason, int $adminId): VendorPayout
    {
        $payout->update([
            'status'       => VendorPayout::STATUS_FAILED,
            'notes'        => $reason,
            'processed_at' => now(),
            'processed_by' => $adminId,
        ]);

        // برگرداندن کمیسیون‌ها به cleared
        $commissionIds = $payout->items()->pluck('commission_id');
        VendorCommission::whereIn('id', $commissionIds)
            ->where('status', VendorCommission::STATUS_PAID)
            ->update(['status' => VendorCommission::STATUS_CLEARED, 'paid_at' => null]);

        return $payout->fresh();
    }

    /**
     * محاسبه کارمزد تسویه
     */
    public function calculateFee(int $amount): int
    {
        $rate = (float) config('multi-vendor.payout_fee_rate', 0);

        return (int) round($amount * $rate / 100);
    }

    /**
     * تاریخچه تسویه‌های فروشنده
     */
    public function getPayoutHistory(Vendor $vendor, int $limit = 20): Collection
    {
        return $vendor->payouts()
            ->latest('requested_at')
            ->limit($limit)
            ->get();
    }

    /**
     * جمع تسویه‌های تکمیل‌شده برای یک فروشنده
     */
    public function getTotalPaid(Vendor $vendor): int
    {
        return (int) $vendor->payouts()
            ->where('status', VendorPayout::STATUS_COMPLETED)
            ->sum('net_amount');
    }
}
