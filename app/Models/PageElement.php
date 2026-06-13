<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PageElement extends Model
{
    /** @var list<string> */
    protected $fillable = ['section_id', 'type', 'order_index', 'content', 'settings'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'content'  => 'array',
            'settings' => 'array',
        ];
    }

    /** @return BelongsTo<PageSection, $this> */
    public function section(): BelongsTo
    {
        return $this->belongsTo(PageSection::class, 'section_id');
    }
}
