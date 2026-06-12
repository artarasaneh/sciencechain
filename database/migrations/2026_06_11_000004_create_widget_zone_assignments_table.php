<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('widget_zone_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('widget_id')->constrained()->cascadeOnDelete();
            $table->string('zone_name');
            $table->foreign('zone_name')->references('name')->on('widget_zones')->cascadeOnDelete();
            $table->unsignedInteger('order')->default(0);
            $table->timestamps();

            $table->unique(['widget_id', 'zone_name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('widget_zone_assignments');
    }
};
