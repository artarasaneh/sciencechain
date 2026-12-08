<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ماژول آموزش (۲۰۲۶-۱۲-۰۷): گواهی‌های صادرشده.
 *
 * `legacy_code` شماره‌ی گواهی در سامانه‌ی قبلی است: گواهی‌های چاپ‌شده همان شماره را دارند و
 * صفحه‌ی استعلام باید با آن هم پیدایشان کند.
 */
return new class extends Migration
{
    /**
     * ساخت جدول.
     */
    public function up(): void
    {
        if (Schema::hasTable('course_certificates')) {
            return;
        }
        Schema::create('course_certificates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->string('code', 32)->unique();
            $table->string('legacy_code', 32)->nullable()->unique();
            $table->timestamp('issued_at');
            $table->json('snapshot')->nullable()->comment('نام دانشجو و عنوان دوره در لحظه‌ی صدور');
            $table->timestamps();
            $table->unique(['user_id', 'course_id']);
        });
    }

    /**
     * حذف جدول (فقط با «حذف ماژول»).
     */
    public function down(): void
    {
        Schema::dropIfExists('course_certificates');
    }
};
