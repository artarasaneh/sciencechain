<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('abandoned_carts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('cart_id')->unique()->index();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('email', 191)->nullable()->index();
            $table->unsignedSmallInteger('items_count')->default(0);
            $table->unsignedBigInteger('total_value')->default(0);
            $table->timestamp('abandoned_at')->nullable()->index();
            $table->timestamp('reminder_sent_at')->nullable();
            $table->timestamp('recovered_at')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('abandoned_carts');
    }
};
