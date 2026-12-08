<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ماژول آموزش (۲۰۲۶-۱۲-۰۷): ثبت‌نام‌ها، یعنی «چه کسی به کدام دوره دسترسی دارد».
 *
 * یک ردیف برای هر (کاربر، دوره): خرید دوباره بعد از انقضا همان ردیف را تمدید می‌کند و
 * لغو (استرداد، لغو سفارش، تصمیم مدیر) ردیف را پاک نمی‌کند، فقط `revoked_at` می‌گیرد تا
 * تاریخچه بماند.
 */
return new class extends Migration
{
    /**
     * ساخت جدول.
     */
    public function up(): void
    {
        if (Schema::hasTable('course_enrollments')) {
            return;
        }
        Schema::create('course_enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->string('source', 20)->comment('purchase | free | manual | migration');
            $table->unsignedBigInteger('order_id')->nullable()->index()->comment('سفارش فروشگاه');
            $table->unsignedBigInteger('amount_paid')->default(0)->comment('به همان واحد مبلغ سفارش فروشگاه');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('expires_at')->nullable()->comment('null = مادام‌العمر');
            $table->timestamp('revoked_at')->nullable();
            $table->string('revoke_reason')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->unsignedBigInteger('last_lesson_id')->nullable();
            $table->unsignedTinyInteger('progress_percent')->default(0);
            $table->unsignedBigInteger('legacy_sale_id')->nullable()->unique();
            $table->timestamps();
            $table->unique(['user_id', 'course_id']);
        });
    }

    /**
     * حذف جدول (فقط با «حذف ماژول»).
     */
    public function down(): void
    {
        Schema::dropIfExists('course_enrollments');
    }
};
