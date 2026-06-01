<?php

namespace Modules\ShopAnalytics\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Modules\ShopAnalytics\Mail\AbandonedCartMail;
use Modules\ShopAnalytics\Models\AbandonedCart;

/**
 * شناسایی سبدهای رها شده، ثبت در جدول و ارسال ایمیل یادآوری
 */
class AbandonedCartJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries   = 3;
    public int $timeout = 120;

    public function handle(): void
    {
        $hours     = (int) config('shop-analytics.abandoned_cart_hours', 24);
        $threshold = now()->subHours($hours);

        // پیدا کردن سبدهای فعال که در ۲۴ ساعت گذشته آپدیت نشده‌اند
        $abandoned = DB::table('carts')
            ->join('cart_items', 'cart_items.cart_id', '=', 'carts.id')
            ->leftJoin('users', 'users.id', '=', 'carts.user_id')
            ->where('carts.updated_at', '<=', $threshold)
            // سبدهایی که سفارش ثبت نشده
            ->whereNotExists(function ($q) {
                $q->from('orders')
                  ->whereColumn('orders.user_id', 'carts.user_id')
                  ->where('orders.created_at', '>', DB::raw('carts.updated_at'));
            })
            ->selectRaw('
                carts.id as cart_id,
                carts.user_id,
                users.email,
                carts.updated_at as abandoned_at,
                COUNT(cart_items.id) as items_count,
                SUM(cart_items.price * cart_items.quantity) as total_value
            ')
            ->groupBy('carts.id', 'carts.user_id', 'users.email', 'carts.updated_at')
            ->having('items_count', '>', 0)
            ->get();

        $newlyAbandoned = 0;
        $emailsSent     = 0;

        foreach ($abandoned as $row) {
            // ثبت یا آپدیت رکورد
            $cart = AbandonedCart::firstOrCreate(
                ['cart_id' => $row->cart_id],
                [
                    'user_id'      => $row->user_id,
                    'email'        => $row->email,
                    'items_count'  => $row->items_count,
                    'total_value'  => (int) $row->total_value,
                    'abandoned_at' => $row->abandoned_at,
                ]
            );

            if ($cart->wasRecentlyCreated) {
                $newlyAbandoned++;
            }

            // ارسال ایمیل اگر هنوز ارسال نشده و ایمیل دارد
            if ($cart->email && is_null($cart->reminder_sent_at) && is_null($cart->recovered_at)) {
                try {
                    Mail::to($cart->email)->queue(new AbandonedCartMail($cart));
                    $cart->update(['reminder_sent_at' => now()]);
                    $emailsSent++;
                } catch (\Throwable $e) {
                    Log::warning("AbandonedCartJob: خطا در ارسال ایمیل به {$cart->email}", [
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }

        Log::info("AbandonedCartJob: {$newlyAbandoned} سبد رها جدید ثبت شد | {$emailsSent} ایمیل ارسال شد");
    }
}
