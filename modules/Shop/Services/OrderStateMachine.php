<?php

namespace Modules\Shop\Services;

use Modules\Shop\Models\Order;
use RuntimeException;

/**
 * انتقال‌های مجاز وضعیت سفارش را کنترل می‌کند
 */
class OrderStateMachine
{
    /**
     * نقشه انتقال‌های مجاز: from → [to, ...]
     *
     * @var array<string, string[]>
     */
    private array $transitions = [
        Order::STATUS_PENDING          => [Order::STATUS_PROCESSING, Order::STATUS_CANCELLED],
        Order::STATUS_PROCESSING       => [Order::STATUS_SHIPPED,   Order::STATUS_CANCELLED],
        Order::STATUS_SHIPPED          => [Order::STATUS_DELIVERED],
        Order::STATUS_DELIVERED        => [Order::STATUS_COMPLETED, Order::STATUS_REFUND_REQUESTED],
        Order::STATUS_REFUND_REQUESTED => [Order::STATUS_REFUNDED,  Order::STATUS_COMPLETED],
        Order::STATUS_COMPLETED        => [],
        Order::STATUS_CANCELLED        => [],
        Order::STATUS_REFUNDED         => [],
    ];

    /**
     * بررسی مجاز بودن انتقال
     */
    public function canTransition(string $from, string $to): bool
    {
        return in_array($to, $this->transitions[$from] ?? [], true);
    }

    /**
     * انتقال با exception در صورت غیرمجاز بودن
     *
     * @throws RuntimeException
     */
    public function transition(Order $order, string $to): void
    {
        $from = $order->status;

        if (! $this->canTransition($from, $to)) {
            $fromLabel = Order::statusLabel($from);
            $toLabel   = Order::statusLabel($to);
            throw new RuntimeException(
                "انتقال وضعیت از «{$fromLabel}» به «{$toLabel}» مجاز نیست."
            );
        }
    }

    /**
     * لیست انتقال‌های مجاز از وضعیت فعلی
     *
     * @return string[]
     */
    public function allowedFrom(string $status): array
    {
        return $this->transitions[$status] ?? [];
    }
}
