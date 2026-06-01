<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vendor_payout_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payout_id')->constrained('vendor_payouts')->cascadeOnDelete();
            $table->foreignId('commission_id')->constrained('vendor_commissions');
            $table->unsignedBigInteger('amount');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vendor_payout_items');
    }
};
