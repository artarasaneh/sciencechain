<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('return_requests', function (Blueprint $table) {
            $table->id();
            $table->string('return_number', 20)->unique();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('order_item_id')->constrained('order_items')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->enum('reason', [
                'defective', 'wrong_item', 'not_as_described', 'changed_mind', 'other',
            ]);
            $table->text('description')->nullable();
            $table->json('images')->nullable();
            $table->enum('status', [
                'pending', 'approved', 'rejected', 'received', 'refunded',
            ])->default('pending');
            $table->text('admin_note')->nullable();
            $table->unsignedInteger('refund_amount')->nullable();
            $table->string('refund_method', 30)->nullable()->comment('wallet/bank/original_method');
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('return_requests');
    }
};
