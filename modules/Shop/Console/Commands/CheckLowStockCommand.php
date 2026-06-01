<?php

namespace Modules\Shop\Console\Commands;

use Illuminate\Console\Command;
use Modules\Shop\Jobs\LowStockNotificationJob;
use Modules\Shop\Models\StockAlert;

/**
 * بررسی هشدارهای کم‌موجودی و ارسال نوتیفیکیشن
 * php artisan shop:check-low-stock
 */
class CheckLowStockCommand extends Command
{
    protected $signature   = 'shop:check-low-stock';
    protected $description = 'بررسی هشدارهای کم‌موجودی و ارسال نوتیفیکیشن به ادمین';

    public function handle(): int
    {
        $alerts = StockAlert::unnotified()
            ->with(['product', 'variation', 'warehouse'])
            ->get();

        if ($alerts->isEmpty()) {
            $this->info('هیچ هشدار فعالی وجود ندارد.');
            return self::SUCCESS;
        }

        $count = 0;
        foreach ($alerts as $alert) {
            LowStockNotificationJob::dispatch($alert);
            $count++;
            $this->line("  → {$alert->product?->title} | موجودی: {$alert->current_stock}");
        }

        $this->info("تعداد {$count} هشدار ارسال شد.");

        return self::SUCCESS;
    }
}
