<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const OLD_VALUES = ['handshake', 'bulk_import', 'incremental_sync'];

    private const NEW_VALUES = [
        'handshake',
        'bulk_import',
        'incremental_sync',
        'canonical_created',
        'merge_requested',
        'merge_owner_approved',
        'merge_owner_rejected',
        'merge_admin_approved',
        'merge_admin_rejected',
        'merge_unlinked',
    ];

    public function up(): void
    {
        $enum = implode(',', array_map(fn ($v) => "'{$v}'", self::NEW_VALUES));
        DB::statement("ALTER TABLE agg_sync_logs MODIFY event_type ENUM({$enum}) NOT NULL");
    }

    public function down(): void
    {
        $enum = implode(',', array_map(fn ($v) => "'{$v}'", self::OLD_VALUES));
        DB::statement("ALTER TABLE agg_sync_logs MODIFY event_type ENUM({$enum}) NOT NULL");
    }
};
