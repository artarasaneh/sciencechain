<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('analytics_snapshots', function (Blueprint $table) {
            $table->id();
            $table->date('date')->index();
            $table->enum('type', ['daily', 'weekly', 'monthly'])->default('daily');
            $table->unsignedBigInteger('revenue')->default(0);
            $table->unsignedInteger('orders_count')->default(0);
            $table->unsignedBigInteger('avg_order_value')->default(0);
            $table->unsignedInteger('new_customers')->default(0);
            $table->unsignedInteger('returning_customers')->default(0);
            $table->unsignedInteger('total_visitors')->default(0);
            $table->json('top_products')->nullable();
            $table->json('top_categories')->nullable();
            $table->json('data')->nullable(); // داده‌های اضافی
            $table->timestamps();

            $table->unique(['date', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('analytics_snapshots');
    }
};
