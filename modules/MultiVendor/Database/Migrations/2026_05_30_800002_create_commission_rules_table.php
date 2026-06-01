<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('commission_rules', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->enum('type', ['global', 'vendor', 'category', 'product'])->default('global');
            $table->unsignedBigInteger('reference_id')->nullable()->comment('vendor_id | product_category_id | product_id');
            $table->decimal('rate', 5, 2)->comment('درصد کمیسیون');
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedTinyInteger('priority')->default(0)->comment('عدد بزرگ‌تر = اولویت بالاتر');
            $table->timestamps();

            $table->index(['type', 'reference_id', 'is_active']);
        });

        // ثبت قانون global پیش‌فرض
        \Illuminate\Support\Facades\DB::table('commission_rules')->insert([
            'name'       => 'کمیسیون پیش‌فرض',
            'type'       => 'global',
            'rate'       => config('multi-vendor.default_commission_rate', 10),
            'is_active'  => true,
            'priority'   => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('commission_rules');
    }
};
