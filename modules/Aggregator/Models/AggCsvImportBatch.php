<?php

namespace Modules\Aggregator\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * وضعیت یک آپلود CSV — از پیش‌نمایش تا تأیید و پردازش (فاز ۴، بخش ۲.C).
 */
class AggCsvImportBatch extends Model
{
    protected $table = 'agg_csv_import_batches';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'agg_site_id',
        'uploaded_by_user_id',
        'original_filename',
        'stored_path',
        'status',
        'total_rows',
        'valid_rows',
        'invalid_rows',
        'created_count',
        'updated_count',
        'skipped_count',
        'errors_json',
        'failure_message',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'errors_json' => 'array',
        ];
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(AggSite::class, 'agg_site_id');
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by_user_id');
    }
}
