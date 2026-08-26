<?php

namespace Modules\Shop\Listeners;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Modules\Shop\Events\PaymentFailed;
use Modules\Shop\Events\PaymentSucceeded;
use Modules\Shop\Models\CartItem;

/**
 * فاز ۶ این Listener کامل می‌شود — StockService هنوز وجود ندارد
 * اکنون موجودی مستقیم از product کم/زیاد می‌شود
 */
class StockReservation implements ShouldQueue
{
    use InteractsWithQueue;

    public string $queue = 'default';

    /**
     * کاهش موجودی هنگام موفقیت پرداخت
     */
    public function handleSucceeded(PaymentSucceeded $event): void
    {
        $payment = $event->payment;

        // cart_id از gateway_data یا session در فاز ۵ پر می‌شود
        $cartId = $payment->gateway_data['cart_id'] ?? null;

        if (! $cartId) {
            return;
        }

        $items = CartItem::where('cart_id', $cartId)->with('product', 'variation')->get();

        foreach ($items as $item) {
            if ($item->variation) {
                if ($item->variation->manage_stock) {
                    $item->variation->decrement('stock', $item->quantity);
                }
            } elseif ($item->product?->manage_stock) {
                $item->product->decrement('stock', $item->quantity);
            }
        }
    }

    /**
     * آزادسازی رزرو هنگام شکست پرداخت
     */
    public function handleFailed(PaymentFailed $event): void
    {
        // فاز ۶: StockService::release($cartId)
    }
}
