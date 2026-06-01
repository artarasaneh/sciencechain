<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vendor_commissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('order_item_id')->index();
            $table->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('product_id')->nullable()->index();
            $table->unsignedBigInteger('gross_amount')->comment('قیمت فروش آیتم');
            $table->decimal('commission_rate', 5, 2);
            $table->unsignedBigInteger('commission_amount')->comment('مبلغ کمیسیون پلتفرم');
            $table->unsignedBigInteger('net_amount')->comment('سهم فروشنده');
            $table->enum('status', ['pending', 'cleared', 'paid', 'refunded'])->default('pending')->index();
            $table->timestamp('cleared_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index(['vendor_id', 'status']);
            $table->index(['order_id', 'vendor_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vendor_commissions');
    }
};
