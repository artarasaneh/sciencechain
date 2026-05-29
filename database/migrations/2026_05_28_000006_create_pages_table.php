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
        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->string('title')->comment('عنوان صفحه');
            $table->string('slug')->unique()->comment('اسلاگ یکتا');
            $table->longText('content')->comment('محتوای صفحه');
            $table->string('template')->default('default')->comment('قالب صفحه');
            $table->enum('status', ['draft', 'published'])->default('draft')->comment('وضعیت انتشار');
            $table->string('meta_title')->nullable()->comment('عنوان متا');
            $table->string('meta_description')->nullable()->comment('توضیحات متا');
            $table->integer('order_column')->default(0)->comment('ترتیب نمایش');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pages');
    }
};
