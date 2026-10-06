<?php

namespace Modules\Aggregator\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AggSyncLog extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'agg_sync_logs';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'agg_site_id',
        'event_type',
        'status',
        'payload_size_bytes',
        'error_message',
    ];

    // -------------------------------------------------------------------------
    // Relationships
    // -------------------------------------------------------------------------

    public function site(): BelongsTo
    {
        return $this->belongsTo(AggSite::class, 'agg_site_id');
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    /** ثبت یک رویداد sync */
    public static function record(
        ?int $siteId,
        string $eventType,
        string $status,
        ?int $payloadSizeBytes = null,
        ?string $errorMessage = null,
    ): self {
        return self::create([
            'agg_site_id'         => $siteId,
            'event_type'          => $eventType,
            'status'              => $status,
            'payload_size_bytes'  => $payloadSizeBytes,
            'error_message'       => $errorMessage,
        ]);
    }
}
