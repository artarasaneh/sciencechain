<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * افزودن ستون گالری تصاویر به جدول محصولات
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            // عکس شاخص — اگر ستون image وجود نداشت اضافه کن
            if (! Schema::hasColumn('products', 'image')) {
                $table->string('image')->nullable()->comment('مسیر تصویر شاخص');
            }
            // گالری تصاویر
            if (! Schema::hasColumn('products', 'gallery')) {
                $table->json('gallery')->nullable()->comment('آرایه JSON مسیر تصاویر گالری');
            }
        });
    }

    /**
     * حذف ستون‌های image و gallery از جدول محصولات
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['image', 'gallery']);
        });
    }
};
