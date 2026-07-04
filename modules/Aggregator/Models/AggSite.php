<?php

namespace Modules\Aggregator\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AggSite extends Model
{
    use HasFactory;

    protected $table = 'agg_sites';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'site_name',
        'site_url',
        'site_id',
        'secret_key_hash',
        'connection_type',
        'is_primary_store',
        'status',
        'plugin_version',
        'last_synced_at',
        'rejection_reason',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'secret_key_hash',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'last_synced_at'   => 'datetime',
            'is_primary_store' => 'boolean',
        ];
    }

    // -------------------------------------------------------------------------
    // Relationships
    // -------------------------------------------------------------------------

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function rawProducts(): HasMany
    {
        return $this->hasMany(AggRawProduct::class, 'agg_site_id');
    }

    public function syncLogs(): HasMany
    {
        return $this->hasMany(AggSyncLog::class, 'agg_site_id');
    }
}
