<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tax_rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tax_class_id')->constrained('tax_classes')->cascadeOnDelete();
            $table->string('name');
            $table->decimal('rate', 5, 2)->unsigned()->comment('درصد مالیات مثلاً 9.00');
            $table->string('country', 5)->default('IR');
            $table->string('province', 60)->nullable()->comment('خالی = همه استان‌ها');
            $table->string('city', 60)->nullable()->comment('خالی = همه شهرها');
            $table->boolean('is_compound')->default(false)->comment('مالیات مرکب روی مالیات قبلی');
            $table->unsignedTinyInteger('priority')->default(1)->comment('اولویت محاسبه');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['tax_class_id', 'country', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tax_rates');
    }
};
