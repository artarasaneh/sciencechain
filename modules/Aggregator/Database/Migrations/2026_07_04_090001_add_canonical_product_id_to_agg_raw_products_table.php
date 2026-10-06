<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('agg_raw_products', function (Blueprint $table) {
            $table->foreignId('canonical_product_id')->nullable()->after('external_parent_id')
                ->constrained('agg_canonical_products')->nullOnDelete()
                ->comment('null یعنی هنوز به هیچ canonical product ای متصل نشده — نمایش عادی و مستقل در /products');
        });
    }

    public function down(): void
    {
        Schema::table('agg_raw_products', function (Blueprint $table) {
            $table->dropConstrainedForeignId('canonical_product_id');
        });
    }
};
