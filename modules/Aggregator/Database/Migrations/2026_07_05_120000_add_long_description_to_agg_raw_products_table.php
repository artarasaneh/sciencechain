<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * فاز ۵ (Legacy Botble Import) — ستون description موجود فقط توضیح کوتاه را
 * نگه می‌داشت. محصولات Botble یک فیلد content جدا (مقاله SEO بلند/HTML) هم
 * دارند که نباید با description ادغام یا truncate شود، پس ستون جدا اضافه شد.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('agg_raw_products', function (Blueprint $table) {
            $table->longText('long_description')->nullable()->after('description');
        });
    }

    public function down(): void
    {
        Schema::table('agg_raw_products', function (Blueprint $table) {
            $table->dropColumn('long_description');
        });
    }
};
