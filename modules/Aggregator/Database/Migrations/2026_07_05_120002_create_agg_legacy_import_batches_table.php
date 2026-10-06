<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * فاز ۵ — وضعیت/شمارش هر اجرای import کاتالوگ قدیمی Botble را نگه می‌دارد.
 * started_at/completed_at توسط دستور export برای محدود کردن SQL خروجی فقط
 * به ردیف‌های همین batch استفاده می‌شود (Safeguard 2 — بدون full-table dump).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agg_legacy_import_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agg_site_id')->constrained('agg_sites')->cascadeOnDelete();
            $table->enum('status', ['processing', 'completed', 'failed'])->default('processing')->index();
            $table->unsignedInteger('total_processed')->default(0);
            $table->unsignedInteger('created_count')->default(0);
            $table->unsignedInteger('updated_count')->default(0);
            $table->unsignedInteger('skipped_count')->default(0);
            $table->json('skipped_json')->nullable()->comment('لیست ردیف‌های skip شده: [{external_product_id, reason}]');
            $table->unsignedInteger('images_verified_ok')->default(0);
            $table->unsignedInteger('images_verified_broken')->default(0);
            $table->json('broken_images_json')->nullable()->comment('لیست محصولاتی که image_url آن‌ها 404/خطا داد');
            $table->text('failure_message')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agg_legacy_import_batches');
    }
};
