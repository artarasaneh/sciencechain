<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ماژول آموزش (۲۰۲۶-۱۲-۰۷): دوره‌ها.
 *
 * قیمت عمداً اینجا نیست: دوره‌ی پولی یک محصول مجازی فروشگاه دارد (`product_id`) و قیمت فقط
 * همان‌جاست، تا دو منبع قیمت از هم جدا نیفتند. `product_id` کلید خارجی ندارد چون ماژول
 * فروشگاه ممکن است نصب نباشد (دوره‌ی رایگان بدون آن کار می‌کند).
 */
return new class extends Migration
{
    /**
     * ساخت جدول.
     */
    public function up(): void
    {
        if (Schema::hasTable('courses')) {
            return;
        }
        Schema::create('courses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->nullable()->constrained('course_categories')->nullOnDelete();
            // مدرس = یک «عضو تیم» هسته (team_members). جدول جدا فقط اگر فاز چندمدرسی بیاید.
            $table->unsignedBigInteger('instructor_id')->nullable()->index();
            $table->unsignedBigInteger('product_id')->nullable()->unique()->comment('محصول مجازی فروشگاه');
            $table->string('title');
            $table->string('slug', 191)->unique();
            $table->text('excerpt')->nullable();
            $table->longText('body')->nullable();
            $table->string('cover')->nullable()->comment('مسیر نسبی دیسک public');
            $table->json('intro_video')->nullable()->comment('{provider, url, duration}');
            $table->string('level', 20)->nullable();
            $table->unsignedInteger('duration_minutes')->nullable();
            $table->boolean('is_free')->default(false);
            $table->unsignedInteger('access_days')->nullable()->comment('null = دسترسی مادام‌العمر');
            $table->string('status', 20)->default('draft')->index();
            $table->timestamp('published_at')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->unsignedBigInteger('legacy_id')->nullable()->unique();
            $table->timestamps();
        });
    }

    /**
     * حذف جدول (فقط با «حذف ماژول»).
     */
    public function down(): void
    {
        Schema::dropIfExists('courses');
    }
};
