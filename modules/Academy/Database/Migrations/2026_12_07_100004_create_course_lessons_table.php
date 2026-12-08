<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ماژول آموزش (۲۰۲۶-۱۲-۰۷): جلسه‌های هر دوره.
 *
 * فایل جلسه می‌تواند بیرون از سایت بماند (مثلاً یک هاست دانلود جدا): `media` فقط آدرس و
 * ارائه‌دهنده را نگه می‌دارد و آدرس قابل‌پخش لحظه‌ی نمایش ساخته می‌شود
 * (`Modules\Academy\Support\LessonMediaUrl`)، نه در دیتابیس.
 */
return new class extends Migration
{
    /**
     * ساخت جدول.
     */
    public function up(): void
    {
        if (Schema::hasTable('course_lessons')) {
            return;
        }
        Schema::create('course_lessons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->foreignId('section_id')->nullable()->constrained('course_sections')->nullOnDelete();
            $table->string('title');
            $table->string('type', 10)->default('video')->comment('video | text | file');
            $table->longText('body')->nullable();
            $table->json('media')->nullable()->comment('{provider: external, url, duration}');
            $table->json('attachments')->nullable();
            $table->boolean('is_preview')->default(false)->comment('پیش‌نمایش رایگان بدون ثبت‌نام');
            $table->integer('sort')->default(0);
            $table->string('status', 20)->default('published');
            $table->unsignedBigInteger('legacy_id')->nullable()->unique();
            $table->timestamps();
            $table->index(['course_id', 'sort']);
        });
    }

    /**
     * حذف جدول (فقط با «حذف ماژول»).
     */
    public function down(): void
    {
        Schema::dropIfExists('course_lessons');
    }
};
