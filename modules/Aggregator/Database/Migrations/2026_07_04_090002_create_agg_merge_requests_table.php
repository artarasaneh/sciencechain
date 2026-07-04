<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agg_merge_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agg_raw_product_id')->constrained('agg_raw_products')->cascadeOnDelete();
            $table->foreignId('agg_canonical_product_id')->constrained('agg_canonical_products')->cascadeOnDelete();
            $table->foreignId('requested_by_user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('confidence_score')->nullable()->comment('null یعنی درخواست دستی بوده، نه پیشنهاد خودکار');
            $table->enum('status', [
                'pending_owner_approval',
                'pending_admin_approval',
                'approved',
                'rejected',
            ])->default('pending_owner_approval')->index();
            $table->timestamp('owner_decided_at')->nullable();
            $table->foreignId('owner_decided_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('admin_decided_at')->nullable();
            $table->foreignId('admin_decided_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('rejection_reason')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agg_merge_requests');
    }
};
