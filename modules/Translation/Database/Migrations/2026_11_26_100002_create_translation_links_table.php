<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * پیوند «هر رکورد محتوا ↔ یک زبان ↔ یک گروه ترجمه».
 *
 * چرا جدول جدا و نه ستون روی خودِ جدول‌های محتوا؟ محتوا در چند جا زندگی می‌کند
 * (`posts`, `pages`, `products` ماژول فروشگاه، `menus`, `widgets`, …) و ماژول نباید
 * جدول‌های هسته/ماژول‌های دیگر را تغییر بدهد؛ این‌طور با نصب/حذف ماژول هیچ جدول
 * دیگری دست نمی‌خورد.
 *
 * قاعده‌ی تفسیر داده:
 * - رکوردی که هیچ ردیفی اینجا ندارد ⇒ متعلق به زبان پیش‌فرض و بدون ترجمه
 *   (یعنی کل محتوای سایت‌های موجود، بدون هیچ migration داده‌ای، سر جایش می‌ماند).
 * - رکوردهای یک `group_uuid` = نسخه‌های یک محتوا در زبان‌های مختلف.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('translation_links')) {
            Schema::create('translation_links', function (Blueprint $table) {
                $table->id();
                $table->string('translatable_type', 191);
                $table->unsignedBigInteger('translatable_id');
                $table->string('locale', 12);
                $table->uuid('group_uuid');
                $table->timestamps();

                // هر رکورد محتوا فقط یک زبان دارد
                $table->unique(['translatable_type', 'translatable_id'], 'translation_links_model_unique');
                // در هر گروه، هر زبان فقط یک نسخه دارد
                $table->unique(['translatable_type', 'group_uuid', 'locale'], 'translation_links_group_locale_unique');
                $table->index(['translatable_type', 'locale'], 'translation_links_type_locale_index');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('translation_links');
    }
};
