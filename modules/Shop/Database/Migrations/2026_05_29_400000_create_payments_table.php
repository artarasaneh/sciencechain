<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            // order_id فاز ۵ پر می‌شود — در لحظه ساخت payment هنوز order وجود ندارد
            $table->unsignedBigInteger('order_id')->nullable()->index();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('gateway', 30); // zarinpal | idpay | stripe | offline
            $table->unsignedBigInteger('amount');   // به ریال/تومان
            $table->string('currency', 10)->default('IRR');
            $table->string('status', 20)->default('pending');
            // pending | processing | completed | failed | refunded
            $table->string('payment_ref', 64)->unique(); // رفرنس داخلی یکتا
            $table->string('transaction_id')->nullable();
            $table->string('ref_id')->nullable();
            $table->string('card_number', 20)->nullable();
            $table->json('gateway_data')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('initiated_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
