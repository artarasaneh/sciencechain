<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ماژول آموزش (۲۰۲۶-۱۲-۰۷): ردیف‌هایی از سامانه‌ی قبلی که عمداً وارد نشدند.
 *
 * حساب‌هایی که کنار گذاشته شدند (مثلاً ثبت‌نام بی‌استفاده‌ی ربات‌گونه)، در حساب دیگری ادغام
 * شدند یا در مبدأ حذف‌شده بودند، و فروش، گواهی و سفارشی که صاحبش وارد نشد (`no_owner`). دامپ خام
 * روز تعویض پاک می‌شود، پس بدون این جدول بازگرداندن یکی از آن‌ها دیگر ممکن نبود
 * (`academy:legacy-restore`). هش رمز هرگز اینجا ذخیره نمی‌شود:
 * حساب بازگردانده با «فراموشی رمز» وارد می‌شود. پیشنهاد: یک سال بعد از تعویض پاک شود.
 */
return new class extends Migration
{
    /**
     * ساخت جدول.
     */
    public function up(): void
    {
        if (Schema::hasTable('academy_legacy_records')) {
            return;
        }
        Schema::create('academy_legacy_records', function (Blueprint $table) {
            $table->id();
            $table->string('source', 32)->comment('مثلاً rocketlms');
            $table->string('entity', 32)->comment('user | …');
            $table->unsignedBigInteger('legacy_id');
            $table->string('reason', 32)->comment('skipped | merged | deleted | no_owner');
            $table->unsignedBigInteger('merged_into')->nullable()->comment('شناسه‌ی تازه‌ی حسابی که در آن ادغام شد');
            $table->json('payload')->comment('ردیف خام مبدأ بدون هش رمز');
            $table->timestamps();
            $table->unique(['source', 'entity', 'legacy_id']);
            $table->index(['entity', 'reason']);
        });
    }

    /**
     * حذف جدول (فقط با «حذف ماژول»).
     */
    public function down(): void
    {
        Schema::dropIfExists('academy_legacy_records');
    }
};
