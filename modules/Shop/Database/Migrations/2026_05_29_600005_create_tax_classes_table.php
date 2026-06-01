<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tax_classes', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->timestamps();
        });

        // افزودن tax_class_id به جدول products
        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('tax_class_id')
                ->nullable()
                ->after('status')
                ->constrained('tax_classes')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropConstrainedForeignId('tax_class_id');
        });

        Schema::dropIfExists('tax_classes');
    }
};
