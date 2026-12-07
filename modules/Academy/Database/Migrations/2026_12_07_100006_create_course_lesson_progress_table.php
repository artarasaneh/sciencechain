<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ماژول آموزش (۲۰۲۶-۱۲-۰۷): پیشرفت هر دانشجو در هر جلسه (جای پخش و تکمیل).
 */
return new class extends Migration
{
    /**
     * ساخت جدول.
     */
    public function up(): void
    {
        if (Schema::hasTable('course_lesson_progress')) {
            return;
        }
        Schema::create('course_lesson_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('lesson_id')->constrained('course_lessons')->cascadeOnDelete();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->unsignedInteger('position_seconds')->default(0);
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'lesson_id']);
            $table->index(['user_id', 'course_id']);
        });
    }

    /**
     * حذف جدول (فقط با «حذف ماژول»).
     */
    public function down(): void
    {
        Schema::dropIfExists('course_lesson_progress');
    }
};
