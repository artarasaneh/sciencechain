<?php

namespace Modules\Shop\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Modules\Shop\Jobs\LowStockNotificationJob;
use Modules\Shop\Models\Product;
use Modules\Shop\Models\ProductVariation;
use Modules\Shop\Models\StockAlert;
use Modules\Shop\Models\StockMovement;
use Modules\Shop\Models\Warehouse;

class StockService
{
    public function __construct(
        private readonly Warehouse $defaultWarehouse
    ) {}

    /**
     * رزرو موجودی هنگام ثبت سفارش (کاهش نرم — موجودی واقعی کم نمی‌شود)
     *
     * @throws \RuntimeException اگر موجودی کافی نباشد
     */
    public function reserve(
        int $productId,
        int $quantity,
        ?int $variationId = null,
        ?int $warehouseId = null,
        ?int $orderId = null
    ): StockMovement {
        return DB::transaction(function () use ($productId, $quantity, $variationId, $warehouseId, $orderId) {
            $warehouse = $this->resolveWarehouse($warehouseId);

            $this->checkAvailability($productId, $quantity, $variationId, $warehouse->id);

            return $this->recordMovement(
                productId:    $productId,
                variationId:  $variationId,
                warehouseId:  $warehouse->id,
                type:         StockMovement::TYPE_SALE,
                quantity:     -$quantity,
                referenceId:  $orderId,
                referenceType: $orderId ? 'Modules\Shop\Models\Order' : null,
                note:         'رزرو برای سفارش',
            );
        });
    }

    /**
     * آزاد کردن رزرو هنگام لغو سفارش
     */
    public function release(
        int $productId,
        int $quantity,
        ?int $variationId = null,
        ?int $warehouseId = null,
        ?int $orderId = null
    ): StockMovement {
        return DB::transaction(function () use ($productId, $quantity, $variationId, $warehouseId, $orderId) {
            $warehouse = $this->resolveWarehouse($warehouseId);

            return $this->recordMovement(
                productId:    $productId,
                variationId:  $variationId,
                warehouseId:  $warehouse->id,
                type:         StockMovement::TYPE_RETURN,
                quantity:     +$quantity,
                referenceId:  $orderId,
                referenceType: $orderId ? 'Modules\Shop\Models\Order' : null,
                note:         'بازگشت موجودی — لغو سفارش',
            );
        });
    }

    /**
     * کاهش قطعی موجودی پس از تحویل واقعی
     */
    public function deduct(
        int $productId,
        int $quantity,
        ?int $variationId = null,
        ?int $warehouseId = null,
        string $note = '',
        ?int $orderId = null
    ): StockMovement {
        return DB::transaction(function () use ($productId, $quantity, $variationId, $warehouseId, $note, $orderId) {
            $warehouse = $this->resolveWarehouse($warehouseId);

            $this->checkAvailability($productId, $quantity, $variationId, $warehouse->id);

            $movement = $this->recordMovement(
                productId:    $productId,
                variationId:  $variationId,
                warehouseId:  $warehouse->id,
                type:         StockMovement::TYPE_SALE,
                quantity:     -$quantity,
                referenceId:  $orderId,
                referenceType: $orderId ? 'Modules\Shop\Models\Order' : null,
                note:         $note ?: 'کاهش موجودی فروش',
            );

            $this->syncStockField($productId, $variationId, $warehouse->id, $movement->quantity_after);
            $this->checkAndUpdateAlerts($productId, $variationId, $warehouse->id, $movement->quantity_after);

            return $movement;
        });
    }

    /**
     * افزایش موجودی — خرید / دریافت کالا
     */
    public function restock(
        int $productId,
        int $quantity,
        ?int $variationId = null,
        ?int $warehouseId = null,
        int $unitCost = 0,
        string $note = ''
    ): StockMovement {
        return DB::transaction(function () use ($productId, $quantity, $variationId, $warehouseId, $unitCost, $note) {
            $warehouse = $this->resolveWarehouse($warehouseId);

            $movement = $this->recordMovement(
                productId:    $productId,
                variationId:  $variationId,
                warehouseId:  $warehouse->id,
                type:         StockMovement::TYPE_PURCHASE,
                quantity:     +$quantity,
                unitCost:     $unitCost,
                note:         $note ?: 'ورود موجودی',
            );

            $this->syncStockField($productId, $variationId, $warehouse->id, $movement->quantity_after);

            return $movement;
        });
    }

    /**
     * تعدیل دستی موجودی
     */
    public function adjust(
        int $productId,
        int $newQuantity,
        ?int $variationId = null,
        ?int $warehouseId = null,
        string $note = 'تعدیل دستی'
    ): StockMovement {
        return DB::transaction(function () use ($productId, $newQuantity, $variationId, $warehouseId, $note) {
            $warehouse  = $this->resolveWarehouse($warehouseId);
            $currentQty = $this->getStock($productId, $variationId, $warehouse->id);
            $diff       = $newQuantity - $currentQty;

            $movement = $this->recordMovement(
                productId:    $productId,
                variationId:  $variationId,
                warehouseId:  $warehouse->id,
                type:         StockMovement::TYPE_ADJUSTMENT,
                quantity:     $diff,
                note:         $note,
            );

            $this->syncStockField($productId, $variationId, $warehouse->id, $newQuantity);
            $this->checkAndUpdateAlerts($productId, $variationId, $warehouse->id, $newQuantity);

            return $movement;
        });
    }

    /**
     * انتقال موجودی بین دو انبار
     */
    public function transfer(
        int $productId,
        int $quantity,
        int $fromWarehouseId,
        int $toWarehouseId,
        ?int $variationId = null,
        string $note = ''
    ): array {
        return DB::transaction(function () use ($productId, $quantity, $fromWarehouseId, $toWarehouseId, $variationId, $note) {
            $this->checkAvailability($productId, $quantity, $variationId, $fromWarehouseId);

            $out = $this->recordMovement(
                productId:    $productId,
                variationId:  $variationId,
                warehouseId:  $fromWarehouseId,
                type:         StockMovement::TYPE_TRANSFER_OUT,
                quantity:     -$quantity,
                note:         $note ?: "انتقال به انبار #{$toWarehouseId}",
            );

            $in = $this->recordMovement(
                productId:    $productId,
                variationId:  $variationId,
                warehouseId:  $toWarehouseId,
                type:         StockMovement::TYPE_TRANSFER_IN,
                quantity:     +$quantity,
                note:         $note ?: "انتقال از انبار #{$fromWarehouseId}",
            );

            $this->syncStockField($productId, $variationId, $fromWarehouseId, $out->quantity_after);
            $this->syncStockField($productId, $variationId, $toWarehouseId, $in->quantity_after);

            return ['out' => $out, 'in' => $in];
        });
    }

    /**
     * بررسی موجودی کافی پیش از ثبت عملیات
     *
     * @throws \RuntimeException
     */
    public function checkAvailability(
        int $productId,
        int $requiredQty,
        ?int $variationId = null,
        ?int $warehouseId = null
    ): void {
        $warehouse = $this->resolveWarehouse($warehouseId);
        $available = $this->getStock($productId, $variationId, $warehouse->id);

        if ($available < $requiredQty) {
            throw new \RuntimeException(
                "موجودی کافی نیست. موجودی فعلی: {$available} — مورد نیاز: {$requiredQty}"
            );
        }
    }

    /**
     * موجودی فعلی یک محصول/تنوع در یک انبار
     */
    public function getStock(int $productId, ?int $variationId = null, ?int $warehouseId = null): int
    {
        $warehouse = $this->resolveWarehouse($warehouseId);

        $last = StockMovement::where('product_id', $productId)
            ->where('variation_id', $variationId)
            ->where('warehouse_id', $warehouse->id)
            ->latest('id')
            ->first();

        return $last ? $last->quantity_after : 0;
    }

    /**
     * موجودی یک محصول در تمام انبارها
     *
     * @return array<int, int>  [warehouse_id => quantity]
     */
    public function getStockAllWarehouses(int $productId, ?int $variationId = null): array
    {
        return Warehouse::active()->get()->mapWithKeys(function (Warehouse $w) use ($productId, $variationId) {
            return [$w->id => $this->getStock($productId, $variationId, $w->id)];
        })->all();
    }

    // ─── Private Helpers ────────────────────────────────────────────────────────

    /**
     * ثبت حرکت موجودی با محاسبه quantity_before و quantity_after
     */
    private function recordMovement(
        int $productId,
        ?int $variationId,
        int $warehouseId,
        string $type,
        int $quantity,
        ?int $referenceId = null,
        ?string $referenceType = null,
        int $unitCost = 0,
        string $note = ''
    ): StockMovement {
        $before = $this->getStock($productId, $variationId, $warehouseId);
        $after  = $before + $quantity;

        return StockMovement::create([
            'product_id'    => $productId,
            'variation_id'  => $variationId,
            'warehouse_id'  => $warehouseId,
            'type'          => $type,
            'quantity'      => $quantity,
            'quantity_before' => $before,
            'quantity_after'  => $after,
            'reference_type'  => $referenceType,
            'reference_id'    => $referenceId,
            'unit_cost'       => $unitCost ?: null,
            'note'            => $note,
            'created_by'      => Auth::id(),
            'created_at'      => now(),
        ]);
    }

    /**
     * همگام‌سازی فیلد stock روی مدل Product/ProductVariation
     */
    private function syncStockField(int $productId, ?int $variationId, int $warehouseId, int $quantity): void
    {
        // فقط انبار پیش‌فرض stock محصول را به‌روز می‌کند
        $default = Warehouse::where('is_default', true)->first();
        if (! $default || $default->id !== $warehouseId) {
            return;
        }

        if ($variationId) {
            ProductVariation::where('id', $variationId)->update([
                'stock'        => max(0, $quantity),
                'stock_status' => $quantity > 0 ? 'in_stock' : 'out_of_stock',
            ]);
        } else {
            Product::where('id', $productId)->update([
                'stock'        => max(0, $quantity),
                'stock_status' => $quantity > 0 ? 'in_stock' : 'out_of_stock',
            ]);
        }
    }

    /**
     * بررسی و به‌روزرسانی هشدارهای کم‌موجودی
     */
    private function checkAndUpdateAlerts(
        int $productId,
        ?int $variationId,
        int $warehouseId,
        int $currentQty
    ): void {
        $alert = StockAlert::firstOrNew([
            'product_id'   => $productId,
            'variation_id' => $variationId,
            'warehouse_id' => $warehouseId,
        ]);

        if (! $alert->exists) {
            $alert->threshold = 5; // آستانه پیش‌فرض
        }

        $alert->current_stock = $currentQty;
        $alert->alert_type    = $currentQty <= 0 ? 'out' : 'low';

        if ($currentQty <= $alert->threshold) {
            $alert->save();
            // ارسال نوتیفیکیشن اگر ۲۴ ساعت گذشته باشد
            if ($alert->needsNotification()) {
                LowStockNotificationJob::dispatch($alert);
            }
        }
    }

    /**
     * انبار پیش‌فرض را برمی‌گرداند یا یافتن انبار با ID
     *
     * @throws \RuntimeException اگر هیچ انباری وجود نداشته باشد
     */
    private function resolveWarehouse(?int $warehouseId): Warehouse
    {
        if ($warehouseId) {
            return Warehouse::findOrFail($warehouseId);
        }

        $warehouse = Warehouse::where('is_default', true)->where('is_active', true)->first()
            ?? Warehouse::where('is_active', true)->first();

        if (! $warehouse) {
            throw new \RuntimeException('هیچ انباری در سیستم ثبت نشده است.');
        }

        return $warehouse;
    }
}
