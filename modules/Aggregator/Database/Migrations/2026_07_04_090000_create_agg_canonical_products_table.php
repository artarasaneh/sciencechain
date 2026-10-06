<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agg_canonical_products', function (Blueprint $table) {
            $table->id();
            $table->string('title')->comment('از اولین raw product که این canonical را ساخته — با merge بعدی تغییر نمی‌کند');
            $table->text('representative_image_url')->nullable();
            $table->foreignId('created_by_agg_site_id')->nullable()->constrained('agg_sites')->nullOnDelete()
                ->comment('صرفاً اطلاعاتی — سایتی که این canonical را (به‌صورت first-mover) ایجاد کرد');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agg_canonical_products');
    }
};
