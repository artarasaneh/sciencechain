<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('slideshow_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        // مقادیر پیش‌فرض
        DB::table('slideshow_settings')->insert([
            ['key' => 'is_installed', 'value' => '1', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'autoplay',     'value' => '1', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'interval',     'value' => '5000', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'show_arrows',  'value' => '1', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'show_dots',    'value' => '1', 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('slideshow_settings');
    }
};
