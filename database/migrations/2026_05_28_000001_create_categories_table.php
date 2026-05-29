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
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable()->comment('توضیحات دسته‌بندی');
            $table->foreignId('parent_id')->nullable()->constrained('categories')->nullOnDelete()->comment('دسته‌بندی والد');
            $table->string('meta_title')->nullable()->comment('عنوان متا');
            $table->string('meta_description')->nullable()->comment('توضیحات متا');
            $table->integer('order_column')->default(0)->comment('ترتیب نمایش');
            $table->boolean('is_active')->default(true)->comment('وضعیت فعال بودن');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
