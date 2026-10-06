<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * فاز ۵ — افزودن مقدار legacy_botble_import به enum موجود event_type
 * (همان الگوی 2026_07_05_110000_add_csv_bulk_import_event_type_to_agg_sync_logs_table.php،
 * چون doctrine/dbal نصب نیست).
 */
return new class extends Migration
{
    private const OLD_VALUES = [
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
        'csv_bulk_import',
    ];

    private const NEW_VALUES = [
        ...self::OLD_VALUES,
        'legacy_botble_import',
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
