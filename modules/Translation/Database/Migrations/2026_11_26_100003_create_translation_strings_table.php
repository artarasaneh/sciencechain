<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ترجمه‌ی رشته‌ها:
 * - group=`setting` ⇒ ترجمه‌ی مقدار یک کلید `settings` (عنوان سایت، شعار، متن دکمه‌های
 *   کاستومایزر، …). خواندنش از دل `Setting::get()` انجام می‌شود، پس هر جای سایت که
 *   همان تنظیم را می‌خواند خودبه‌خود ترجمه را می‌گیرد.
 * - group=`theme` ⇒ ترجمه‌ی یک رشته‌ی ثابت قالب که در `settings` نیست.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('translation_strings')) {
            Schema::create('translation_strings', function (Blueprint $table) {
                $table->id();
                $table->string('locale', 12);
                $table->string('group', 32)->default('setting');
                $table->string('key', 191);
                $table->longText('value')->nullable();
                $table->timestamps();

                $table->unique(['locale', 'group', 'key'], 'translation_strings_unique');
                $table->index(['locale', 'group'], 'translation_strings_locale_group_index');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('translation_strings');
    }
};
