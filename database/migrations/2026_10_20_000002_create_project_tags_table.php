<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * «پروژه‌ها ‹ برچسب» — taxonomy مستقل خودِ پروژه‌ها (تصمیم کاربر ۲۰۲۶-۱۰-۲۰)، عیناً شکل `tags` (وبلاگ).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_tags', function (Blueprint $table) {
            $table->id();
            $table->string('name')->comment('نام برچسب');
            $table->string('slug')->unique()->comment('اسلاگ یکتا');
            $table->string('description')->nullable()->comment('توضیحات برچسب');
            $table->string('color')->nullable()->comment('رنگ نمایشی برچسب');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_tags');
    }
};
