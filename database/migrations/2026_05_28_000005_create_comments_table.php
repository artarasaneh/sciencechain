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
        Schema::create('comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained('posts')->cascadeOnDelete()->comment('مطلب مربوطه');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete()->comment('کاربر ارسال‌کننده');
            $table->foreignId('parent_id')->nullable()->constrained('comments')->cascadeOnDelete()->comment('دیدگاه والد');
            $table->string('author_name')->nullable()->comment('نام نویسنده مهمان');
            $table->string('author_email')->nullable()->comment('ایمیل نویسنده مهمان');
            $table->text('content')->comment('متن دیدگاه');
            $table->enum('status', ['pending', 'approved', 'spam'])->default('pending')->comment('وضعیت دیدگاه');
            $table->string('ip_address')->nullable()->comment('آدرس IP');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('comments');
    }
};
