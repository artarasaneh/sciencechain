<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete()->comment('نویسنده');
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete()->comment('دسته‌بندی');
            $table->string('title')->comment('عنوان مطلب');
            $table->string('slug')->unique()->comment('اسلاگ یکتا');
            $table->text('excerpt')->nullable()->comment('خلاصه مطلب');
            $table->longText('content')->comment('محتوای کامل');
            $table->string('featured_image')->nullable()->comment('تصویر شاخص');
            $table->enum('status', ['draft', 'published', 'archived', 'scheduled'])->default('draft')->comment('وضعیت انتشار');
            $table->boolean('is_featured')->default(false)->comment('مطلب ویژه');
            $table->boolean('is_commentable')->default(true)->comment('امکان ارسال دیدگاه');
            $table->string('meta_title')->nullable()->comment('عنوان متا');
            $table->string('meta_description')->nullable()->comment('توضیحات متا');
            $table->string('meta_keywords')->nullable()->comment('کلمات کلیدی متا');
            $table->unsignedBigInteger('view_count')->default(0)->comment('تعداد بازدید');
            $table->timestamp('published_at')->nullable()->comment('زمان انتشار');
            $table->timestamp('scheduled_at')->nullable()->comment('زمان انتشار زمان‌بندی شده');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('posts');
    }
};
