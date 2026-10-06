<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('agg_raw_products', function (Blueprint $table) {
            $table->boolean('is_visible')->default(true)->after('slug')
                ->comment('هم فروشنده هم ادمین می‌توانند این را عوض کنند — کنترل نمایش عمومی هر محصول جدا از وضعیت کلی سایت');
        });
    }

    public function down(): void
    {
        Schema::table('agg_raw_products', function (Blueprint $table) {
            $table->dropColumn('is_visible');
        });
    }
};
