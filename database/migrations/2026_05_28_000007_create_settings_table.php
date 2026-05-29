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
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique()->comment('کلید تنظیم');
            $table->text('value')->nullable()->comment('مقدار تنظیم');
            $table->string('type')->default('string')->comment('نوع داده: string, integer, boolean, json');
            $table->string('group')->default('general')->comment('گروه‌بندی تنظیمات');
            $table->string('description')->nullable()->comment('توضیحات تنظیم');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
