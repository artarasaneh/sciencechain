<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agg_category_product', function (Blueprint $table) {
            $table->foreignId('category_id')->constrained('agg_categories')->cascadeOnDelete();
            $table->foreignId('agg_raw_product_id')->constrained('agg_raw_products')->cascadeOnDelete();
            $table->timestamps();

            $table->primary(['category_id', 'agg_raw_product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agg_category_product');
    }
};
