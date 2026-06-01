<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('variation_id')->nullable()->constrained('product_variations')->nullOnDelete();
            $table->foreignId('warehouse_id')->constrained('warehouses')->cascadeOnDelete();
            $table->enum('type', [
                'purchase',
                'sale',
                'return',
                'adjustment',
                'transfer_in',
                'transfer_out',
            ]);
            $table->integer('quantity')->comment('مثبت = ورودی، منفی = خروجی');
            $table->integer('quantity_before')->comment('موجودی قبل از جابجایی');
            $table->integer('quantity_after')->comment('موجودی بعد از جابجایی');
            $table->string('reference_type')->nullable()->comment('App\\Models\\Order etc');
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->unsignedInteger('unit_cost')->nullable()->comment('بهای تمام‌شده واحد');
            $table->text('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['product_id', 'warehouse_id']);
            $table->index(['reference_type', 'reference_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
