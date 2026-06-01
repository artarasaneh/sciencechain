<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // parent order برای تقسیم سفارش چند فروشنده
            $table->unsignedBigInteger('parent_order_id')->nullable()->after('vendor_id')->index();
            $table->boolean('is_sub_order')->default(false)->after('parent_order_id')->index();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['parent_order_id', 'is_sub_order']);
        });
    }
};
