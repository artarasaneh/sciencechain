<?php

namespace Modules\Shop\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Modules\Shop\Models\StockAlert;

class LowStockNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly StockAlert $alert) {}

    /** @return array<int, string> */
    public function via(mixed $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(mixed $notifiable): MailMessage
    {
        $product   = $this->alert->product;
        $variation = $this->alert->variation;
        $warehouse = $this->alert->warehouse;

        $productName = $product->title ?? 'محصول نامشخص';
        if ($variation) {
            $productName .= " ({$variation->sku})";
        }

        $subject = $this->alert->alert_type === 'out'
            ? "⚠️ اتمام موجودی: {$productName}"
            : "🔔 کم‌موجودی: {$productName}";

        $message = $this->alert->alert_type === 'out'
            ? "موجودی محصول به صفر رسیده است."
            : "موجودی محصول به حد هشدار ({$this->alert->threshold} عدد) رسیده است.";

        return (new MailMessage)
            ->subject($subject)
            ->greeting('ادمین عزیز')
            ->line($message)
            ->line("**محصول:** {$productName}")
            ->line("**موجودی فعلی:** {$this->alert->current_stock} عدد")
            ->line("**انبار:** {$warehouse?->name}")
            ->action('مشاهده در پنل مدیریت', url('/admin'))
            ->salutation('با احترام، سیستم CMS');
    }

    /**
     * @return array{type: string, product_id: int, product_name: string, current_stock: int, threshold: int, warehouse: string|null, alert_type: string}
     */
    public function toArray(mixed $notifiable): array
    {
        return [
            'type'          => 'low_stock',
            'product_id'    => $this->alert->product_id,
            'product_name'  => $this->alert->product?->title ?? '',
            'current_stock' => $this->alert->current_stock,
            'threshold'     => $this->alert->threshold,
            'warehouse'     => $this->alert->warehouse?->name,
            'alert_type'    => $this->alert->alert_type,
        ];
    }
}
