<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * دیدگاه برای برگه‌ها — ۲۰۲۶-۱۱-۱۶.
 *
 * ── تصمیم معماری (کاربر، ۲۰۲۶-۱۱-۱۶) ───────────────────────────────────────
 * ستون افزایشی `page_id` به‌جای چندریختی کامل (`commentable_type/_id`). چرا:
 * چندریختی یعنی backfill هزاران ردیف موجود + بازنویسی هر ۱۰ مصرف‌کننده‌ی
 * `post_id`؛ روی سایت مشتری که فقط با زیپ آپدیت می‌شود (قانون ۴.۱۱) ریسکش
 * بالاست. با این روش ردیف‌های موجود اصلاً دست نمی‌خورند و **کد نسخه‌ی قبل هم
 * با ستون اضافه هنوز کار می‌کند** (قانون ۴.۱۱.۲) — چون دیدگاه برگه `post_id`
 * تهی دارد و رابطه‌ی `Post::comments()` هرگز به آن نمی‌خورد.
 *
 * `post_id` نال‌پذیر می‌شود (دیدگاه برگه پستی ندارد). این تنها تغییر روی یک
 * ستون موجود است و چون از NOT NULL به NULL می‌رود، هیچ داده‌ای رد نمی‌شود.
 *
 * `pages.is_commentable` قرینه‌ی `posts.is_commentable` است ولی پیش‌فرضش
 * **false** است، نه true: برگه‌های موجود («تماس با ما»، «درباره ما»، …) نباید
 * بعد از آپدیت ناگهان فرم دیدگاه بگیرند.
 *
 * همه‌ی مراحل با `hasColumn` محافظت شده‌اند تا تکرارپذیر باشند (قانون ۴.۱۱.۲).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('comments') && ! Schema::hasColumn('comments', 'page_id')) {
            Schema::table('comments', function (Blueprint $table) {
                $table->foreignId('page_id')->nullable()->after('post_id')
                    ->constrained('pages')->cascadeOnDelete()->comment('برگه‌ی مربوطه (به‌جای post_id)');
            });
        }

        // دیدگاه برگه پستی ندارد ⇒ post_id باید تهی‌پذیر شود
        if (Schema::hasTable('comments') && Schema::hasColumn('comments', 'post_id')) {
            Schema::table('comments', function (Blueprint $table) {
                $table->foreignId('post_id')->nullable()->comment('مطلب مربوطه')->change();
            });
        }

        if (Schema::hasTable('pages') && ! Schema::hasColumn('pages', 'is_commentable')) {
            Schema::table('pages', function (Blueprint $table) {
                $table->boolean('is_commentable')->default(false)->after('status')
                    ->comment('امکان ارسال دیدگاه برای این برگه');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('comments') && Schema::hasColumn('comments', 'page_id')) {
            Schema::table('comments', function (Blueprint $table) {
                $table->dropForeign(['page_id']);
                $table->dropColumn('page_id');
            });
        }

        if (Schema::hasTable('pages') && Schema::hasColumn('pages', 'is_commentable')) {
            Schema::table('pages', function (Blueprint $table) {
                $table->dropColumn('is_commentable');
            });
        }

        // post_id عمداً به NOT NULL برنمی‌گردد: اگر دیدگاه برگه‌ای ساخته شده
        // باشد، برگرداندنش داده را می‌شکند.
    }
};
