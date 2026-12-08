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
     * انتقال‌های اضافه برای سفارشی که همه‌ی اقلامش را ماژولی تحویل می‌دهد (`Order::fulfilledByModules()`)
     * — ۲۰۲۶-۱۲-۰۸. چنین سفارشی ارسال ندارد: ماژول بعد از تحویل (دادن دسترسی دوره) آن را از «در حال
     * پردازش» به «تکمیل شده» می‌برد، و چون تکمیل‌شده برای سفارش فیزیکی پایانی است، «مرجوع شده» تنها راه
     * پنل برای پس‌گرفتن چیزی است که ماژول داده (شنونده‌ی ماژول روی `OrderStatusChanged` آن را می‌بندد).
     *
     * @var array<string, string[]>
     */
    private array $moduleFulfilled = [
        Order::STATUS_PROCESSING => [Order::STATUS_COMPLETED],
        Order::STATUS_COMPLETED  => [Order::STATUS_REFUNDED],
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

        if (! $this->canTransition($from, $to) && ! $this->moduleAllows($order, $to)) {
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

    /**
     * انتقال‌های مجاز همین سفارش: `allowedFrom()` به‌اضافه‌ی انتقال‌های سفارشِ تحویل‌شده با ماژول.
     *
     * @return string[]
     */
    public function allowedFor(Order $order): array
    {
        $allowed = $this->allowedFrom($order->status);

        foreach ($this->moduleFulfilled[$order->status] ?? [] as $to) {
            if (! in_array($to, $allowed, true) && $this->moduleAllows($order, $to)) {
                $allowed[] = $to;
            }
        }

        return $allowed;
    }

    /**
     * انتقال فقط برای سفارشِ تحویل‌شده با ماژول مجاز است؟ پرس‌وجوی اقلام فقط وقتی که لازم شود.
     */
    private function moduleAllows(Order $order, string $to): bool
    {
        return in_array($to, $this->moduleFulfilled[$order->status] ?? [], true)
            && $order->fulfilledByModules();
    }
}
