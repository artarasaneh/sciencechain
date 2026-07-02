<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('agg_raw_products', function (Blueprint $table) {
            $table->string('slug')->nullable()->unique()->after('title')
                ->comment('برای صفحه عمومی محصول /products/{slug} — فقط برای سایت‌های active قابل نمایش است');
        });
    }

    public function down(): void
    {
        Schema::table('agg_raw_products', function (Blueprint $table) {
            $table->dropColumn('slug');
        });
    }
};
