<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ماژول آموزش (۲۰۲۶-۱۲-۰۷): نگاشت شناسه‌ی سامانه‌ی قبلی به شناسه‌ی تازه، برای چیزهایی که
 * جدولشان مال هسته یا ماژول دیگری است (کاربر، سفارش، نوشته، …). جدول‌های خود ماژول ستون
 * `legacy_id` دارند و این‌جا نمی‌آیند.
 *
 * این جدول اجازه می‌دهد ورود داده تکرارپذیر باشد بدون اینکه ستونی به جدول‌های هسته اضافه شود.
 */
return new class extends Migration
{
    /**
     * ساخت جدول.
     */
    public function up(): void
    {
        if (Schema::hasTable('academy_legacy_map')) {
            return;
        }
        Schema::create('academy_legacy_map', function (Blueprint $table) {
            $table->id();
            $table->string('source', 32)->comment('مثلاً rocketlms');
            $table->string('entity', 32)->comment('user | order | post | …');
            $table->unsignedBigInteger('legacy_id');
            $table->unsignedBigInteger('local_id');
            $table->timestamp('created_at')->nullable();
            $table->unique(['source', 'entity', 'legacy_id']);
            $table->index(['entity', 'local_id']);
        });
    }

    /**
     * حذف جدول (فقط با «حذف ماژول»).
     */
    public function down(): void
    {
        Schema::dropIfExists('academy_legacy_map');
    }
};
