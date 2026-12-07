<?php

namespace Modules\Shop\Console\Commands;

use Illuminate\Console\Command;
use Modules\Shop\Models\Order;
use Modules\Shop\Models\Payment;
use Modules\Shop\Services\OrderService;

/**
 * لغو خودکار سفارشات pending که پرداخت نشده‌اند
 * php artisan shop:cancel-unpaid [--hours=24]
 */
class CancelUnpaidOrdersCommand extends Command
{
    protected $signature   = 'shop:cancel-unpaid {--hours=24 : ساعت‌های قدیمی‌تر از این مقدار لغو می‌شوند}';
    protected $description = 'لغو خودکار سفارشات پرداخت‌نشده قدیمی';

    public function __construct(private readonly OrderService $orderService)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $hours     = (int) $this->option('hours');
        $threshold = now()->subHours($hours);

        $orders = Order::where('status', Order::STATUS_PENDING)
            ->where('payment_status', Order::PAYMENT_UNPAID)
            ->where('created_at', '<', $threshold)
            // فیش کارت‌به‌کارتی که منتظر ادمین است پرداخت‌نشده نیست، بررسی‌نشده است:
            // لغو خودکارش یعنی مشتریِ پول‌داده سفارشش را از دست بدهد.
            ->whereDoesntHave('payment', fn ($q) => $q->where('status', Payment::STATUS_AWAITING_REVIEW))
            ->get();

        if ($orders->isEmpty()) {
            $this->info('سفارش منقضی‌شده‌ای یافت نشد.');
            return self::SUCCESS;
        }

        $count = 0;

        foreach ($orders as $order) {
            try {
                $this->orderService->cancel(
                    $order,
                    "لغو خودکار: پرداخت در {$hours} ساعت انجام نشد.",
                );
                $count++;
                $this->line("  ✓ {$order->order_number} لغو شد.");
            } catch (\Throwable $e) {
                $this->warn("  ✗ {$order->order_number}: {$e->getMessage()}");
            }
        }

        $this->info("تعداد {$count} سفارش لغو شد.");

        return self::SUCCESS;
    }
}
