<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('variation_id')->nullable()->constrained('product_variations')->nullOnDelete();
            $table->foreignId('warehouse_id')->constrained('warehouses')->cascadeOnDelete();
            $table->unsignedInteger('threshold')->default(5)->comment('آستانه هشدار');
            $table->integer('current_stock')->default(0);
            $table->enum('alert_type', ['low', 'out'])->default('low');
            $table->timestamp('notified_at')->nullable()->comment('آخرین زمان ارسال نوتیفیکیشن');
            $table->timestamps();

            $table->unique(['product_id', 'variation_id', 'warehouse_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_alerts');
    }
};
