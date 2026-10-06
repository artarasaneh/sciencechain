<?php

namespace Modules\Aggregator\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * وضعیت یک اجرای import کاتالوگ قدیمی Botble (فاز ۵).
 */
class AggLegacyImportBatch extends Model
{
    protected $table = 'agg_legacy_import_batches';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'agg_site_id',
        'status',
        'total_processed',
        'created_count',
        'updated_count',
        'skipped_count',
        'skipped_json',
        'images_verified_ok',
        'images_verified_broken',
        'broken_images_json',
        'failure_message',
        'started_at',
        'completed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'skipped_json'   => 'array',
            'broken_images_json' => 'array',
            'started_at'     => 'datetime',
            'completed_at'   => 'datetime',
        ];
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(AggSite::class, 'agg_site_id');
    }
}
