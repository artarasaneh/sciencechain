<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipping_methods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('zone_id')->constrained('shipping_zones')->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('carrier')->nullable();
            $table->enum('type', ['flat', 'weight', 'cart_total', 'free'])->default('flat');
            $table->unsignedInteger('cost')->default(0)->comment('هزینه پایه به تومان');
            $table->unsignedInteger('free_shipping_threshold')->nullable()->comment('حد ارسال رایگان');
            $table->decimal('min_weight', 8, 3)->unsigned()->nullable()->comment('حداقل وزن kg');
            $table->decimal('max_weight', 8, 3)->unsigned()->nullable()->comment('حداکثر وزن kg');
            $table->unsignedInteger('min_order')->nullable()->comment('حداقل مبلغ سفارش');
            $table->unsignedInteger('max_order')->nullable()->comment('حداکثر مبلغ سفارش');
            $table->unsignedTinyInteger('estimated_days_min')->default(1);
            $table->unsignedTinyInteger('estimated_days_max')->default(5);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('order')->default(0)->comment('ترتیب نمایش');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipping_methods');
    }
};
