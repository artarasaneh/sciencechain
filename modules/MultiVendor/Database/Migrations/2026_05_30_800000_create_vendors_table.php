<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vendors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('shop_name');
            $table->string('slug')->unique();
            $table->string('logo')->nullable();
            $table->string('banner')->nullable();
            $table->text('description')->nullable();
            $table->string('short_description', 300)->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('email', 191)->nullable();
            $table->string('website')->nullable();
            $table->text('address')->nullable();
            $table->enum('status', ['pending', 'active', 'suspended', 'rejected'])->default('pending')->index();
            $table->decimal('commission_rate', 5, 2)->nullable()->comment('override نرخ کمیسیون — null یعنی از قانون global');
            $table->decimal('rating', 3, 2)->default(0);
            $table->unsignedInteger('review_count')->default(0);
            $table->unsignedBigInteger('total_sales')->default(0)->comment('تومان');
            $table->unsignedInteger('total_orders')->default(0);
            $table->boolean('is_verified')->default(false);
            $table->timestamp('verified_at')->nullable();
            $table->json('documents')->nullable()->comment('مدارک آپلودشده');
            $table->text('rejection_reason')->nullable();
            $table->string('payout_method', 30)->nullable()->comment('bank_transfer|wallet');
            $table->json('payout_details')->nullable()->comment('شماره شبا، نام صاحب حساب');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'is_verified']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vendors');
    }
};
