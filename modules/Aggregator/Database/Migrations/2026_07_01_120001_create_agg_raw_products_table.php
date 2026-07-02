<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agg_raw_products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agg_site_id')->constrained('agg_sites')->cascadeOnDelete();
            $table->unsignedBigInteger('external_product_id')->comment('شناسه محصول در ووکامرس');
            $table->unsignedBigInteger('external_parent_id')->nullable()->comment('برای تنوع (variation) — شناسه محصول والد');
            $table->string('title');
            $table->text('description')->nullable();
            $table->decimal('price', 12, 2);
            $table->integer('stock_quantity')->nullable();
            $table->string('stock_status');
            $table->string('sku')->nullable();
            $table->string('barcode_gtin')->nullable();
            $table->text('image_url')->nullable()->comment('لینک تصویر — hotlink، بدون میزبانی مجدد در این فاز');
            $table->text('product_url')->comment('لینک بازگشت به محصول در سایت فروشنده');
            $table->string('category_raw')->nullable()->comment('دسته‌بندی خام — بدون نگاشت به دسته‌های خودمان در این فاز');
            $table->json('attributes_json')->nullable()->comment('ویژگی‌های تنوع مثل رنگ/سایز');
            $table->boolean('is_variation')->default(false);
            $table->json('raw_payload')->comment('payload کامل خام برای دیباگ');
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['agg_site_id', 'external_product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agg_raw_products');
    }
};
