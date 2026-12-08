<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ماژول آموزش (۲۰۲۶-۱۲-۰۷): فصل‌های هر دوره (سرفصل).
 */
return new class extends Migration
{
    /**
     * ساخت جدول.
     */
    public function up(): void
    {
        if (Schema::hasTable('course_sections')) {
            return;
        }
        Schema::create('course_sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->string('title');
            $table->integer('sort')->default(0);
            $table->boolean('is_published')->default(true);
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
        Schema::dropIfExists('course_sections');
    }
};
