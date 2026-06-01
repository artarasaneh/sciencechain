<?php

namespace Modules\Shop\Services;

use Illuminate\Support\Facades\DB;
use Modules\Shop\Models\LoyaltyPoint;
use Modules\Shop\Models\LoyaltyTransaction;
use Modules\Shop\Models\Order;

class LoyaltyService
{
    /** هر ۱۰۰۰ تومان خرید = ۱ امتیاز */
    private const EARN_RATE = 1000;

    /** هر ۱۰ امتیاز = ۱۰۰۰ تومان تخفیف */
    private const REDEEM_RATE = 10;

    /**
     * کسب امتیاز برای سفارش تکمیل‌شده
     */
    public function earnForOrder(Order $order): LoyaltyTransaction
    {
        $points = (int) floor($order->total / self::EARN_RATE);

        return $this->earn(
            userId:        $order->user_id,
            points:        $points,
            referenceType: Order::class,
            referenceId:   $order->id,
            note:          "خرید سفارش {$order->order_number}",
            expiresAt:     now()->addYear(),
        );
    }

    /**
     * افزایش امتیاز
     */
    public function earn(
        int $userId,
        int $points,
        string $note = '',
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?\DateTimeInterface $expiresAt = null,
    ): LoyaltyTransaction {
        if ($points <= 0) {
            throw new \RuntimeException('امتیاز باید بیشتر از صفر باشد.');
        }

        return DB::transaction(function () use ($userId, $points, $note, $referenceType, $referenceId, $expiresAt) {
            $record = LoyaltyPoint::lockForUpdate()->firstOrCreate(
                ['user_id' => $userId],
                ['points' => 0, 'total_earned' => 0, 'total_redeemed' => 0],
            );

            $record->increment('points', $points);
            $record->increment('total_earned', $points);

            return LoyaltyTransaction::create([
                'user_id'        => $userId,
                'type'           => 'earn',
                'points'         => $points,
                'reference_type' => $referenceType,
                'reference_id'   => $referenceId,
                'note'           => $note,
                'expires_at'     => $expiresAt,
                'created_at'     => now(),
            ]);
        });
    }

    /**
     * استفاده از امتیاز — مبلغ معادل (تومان) را برمی‌گرداند
     *
     * @throws \RuntimeException
     */
    public function redeem(
        int $userId,
        int $points,
        string $note = '',
        ?string $referenceType = null,
        ?int $referenceId = null,
    ): int {
        if ($points <= 0) {
            throw new \RuntimeException('تعداد امتیاز باید بیشتر از صفر باشد.');
        }

        return DB::transaction(function () use ($userId, $points, $note, $referenceType, $referenceId) {
            $record = LoyaltyPoint::lockForUpdate()->where('user_id', $userId)->first();

            if (! $record || $record->points < $points) {
                throw new \RuntimeException(
                    "امتیاز کافی ندارید. امتیاز فعلی: " . ($record?->points ?? 0)
                );
            }

            $record->decrement('points', $points);
            $record->increment('total_redeemed', $points);

            LoyaltyTransaction::create([
                'user_id'        => $userId,
                'type'           => 'redeem',
                'points'         => -$points,
                'reference_type' => $referenceType,
                'reference_id'   => $referenceId,
                'note'           => $note,
                'created_at'     => now(),
            ]);

            // محاسبه ارزش ریالی
            return (int) floor($points / self::REDEEM_RATE) * 1000;
        });
    }

    /**
     * امتیاز فعلی کاربر
     */
    public function getPoints(int $userId): int
    {
        return LoyaltyPoint::where('user_id', $userId)->value('points') ?? 0;
    }

    /**
     * معادل ریالی امتیاز داده‌شده
     */
    public function pointsToAmount(int $points): int
    {
        return (int) floor($points / self::REDEEM_RATE) * 1000;
    }

    /**
     * انقضای امتیازات منقضی‌شده
     */
    public function expireOldPoints(): int
    {
        $expired = LoyaltyTransaction::where('type', 'earn')
            ->where('expires_at', '<', now())
            ->whereNull('expired_at')
            ->get();

        $count = 0;
        foreach ($expired as $tx) {
            if ($tx->points <= 0) {
                continue;
            }

            DB::transaction(function () use ($tx, &$count) {
                $record = LoyaltyPoint::lockForUpdate()->where('user_id', $tx->user_id)->first();
                if (! $record) {
                    return;
                }

                $deduct = min($record->points, $tx->points);
                if ($deduct > 0) {
                    $record->decrement('points', $deduct);
                    LoyaltyTransaction::create([
                        'user_id'    => $tx->user_id,
                        'type'       => 'expire',
                        'points'     => -$deduct,
                        'note'       => 'انقضای خودکار امتیاز',
                        'created_at' => now(),
                    ]);
                }

                $count++;
            });
        }

        return $count;
    }
}
