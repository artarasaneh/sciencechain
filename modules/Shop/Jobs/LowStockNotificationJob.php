<?php

namespace Modules\Shop\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Modules\Shop\Models\StockAlert;
use Modules\Shop\Notifications\LowStockNotification;

class LowStockNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries   = 3;
    public int $timeout = 60;

    public function __construct(private readonly StockAlert $alert) {}

    public function handle(): void
    {
        $this->alert->loadMissing(['product', 'variation', 'warehouse']);

        // ارسال نوتیفیکیشن به ادمین‌ها
        $admins = \App\Models\User::role(['admin', 'super-admin'])->get();

        if ($admins->isEmpty()) {
            Log::warning('[LowStockNotification] هیچ ادمینی برای ارسال نوتیفیکیشن وجود ندارد.');
            return;
        }

        Notification::send($admins, new LowStockNotification($this->alert));

        // ثبت زمان آخرین نوتیفیکیشن
        $this->alert->update(['notified_at' => now()]);

        Log::info('[LowStockNotification] ارسال شد.', [
            'product_id'   => $this->alert->product_id,
            'warehouse_id' => $this->alert->warehouse_id,
            'current_stock'=> $this->alert->current_stock,
            'alert_type'   => $this->alert->alert_type,
        ]);
    }

    public function failed(\Throwable $e): void
    {
        Log::error('[LowStockNotification] خطا در ارسال نوتیفیکیشن.', [
            'alert_id' => $this->alert->id,
            'error'    => $e->getMessage(),
        ]);
    }
}
