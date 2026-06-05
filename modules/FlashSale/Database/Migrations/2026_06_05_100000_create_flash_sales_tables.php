<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('flash_sales', function (Blueprint $table) {
            $table->id();
            $table->string('title')->comment('عنوان حراج');
            $table->string('subtitle')->nullable()->comment('زیرعنوان');
            $table->string('background_image')->nullable()->comment('تصویر پس‌زمینه');
            $table->dateTime('starts_at')->comment('زمان شروع');
            $table->dateTime('ends_at')->comment('زمان پایان');
            $table->boolean('is_active')->default(true)->comment('وضعیت فعال');
            $table->timestamps();
        });

        Schema::create('flash_sale_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('flash_sale_id')->constrained('flash_sales')->cascadeOnDelete();
            $table->unsignedBigInteger('product_id')->index();
            $table->unsignedBigInteger('sale_price')->comment('قیمت حراج (تومان)');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['flash_sale_id', 'product_id']);
        });

        Schema::create('flash_sale_settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->string('value');
            $table->timestamp('updated_at')->nullable();
        });

        // نصب پیش‌فرض: غیرفعال تا زمانی که ادمین نصب کند
        \Illuminate\Support\Facades\DB::table('flash_sale_settings')->insert([
            ['key' => 'is_installed', 'value' => '0', 'updated_at' => now()],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('flash_sale_items');
        Schema::dropIfExists('flash_sales');
        Schema::dropIfExists('flash_sale_settings');
    }
};
