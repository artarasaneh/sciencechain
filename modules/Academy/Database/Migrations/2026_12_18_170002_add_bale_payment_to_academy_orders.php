<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('academy_orders', function (Blueprint $table): void {
            $table->json('bale_attempt')->nullable();
            $table->string('bale_payload', 33)->nullable()->unique();
            $table->string('bale_charge_id', 191)->nullable()->unique();
            $table->string('bale_tracking', 191)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('academy_orders', function (Blueprint $table): void {
            $table->dropUnique(['bale_charge_id']);
            $table->dropUnique(['bale_payload']);
            $table->dropColumn(['bale_attempt', 'bale_payload', 'bale_charge_id', 'bale_tracking']);
        });
    }
};
