<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agg_sync_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agg_site_id')->nullable()->constrained('agg_sites')->nullOnDelete();
            $table->enum('event_type', ['handshake', 'bulk_import', 'incremental_sync']);
            $table->enum('status', ['success', 'failed']);
            $table->unsignedInteger('payload_size_bytes')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['agg_site_id', 'event_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agg_sync_logs');
    }
};
