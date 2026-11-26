<?php

namespace Modules\Translation\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * پیوند یک رکورد محتوا به یک زبان و یک گروه ترجمه.
 *
 * @property string $translatable_type
 * @property int $translatable_id
 * @property string $locale
 * @property string $group_uuid
 */
class TranslationLink extends Model
{
    protected $table = 'translation_links';

    /** @var list<string> */
    protected $fillable = ['translatable_type', 'translatable_id', 'locale', 'group_uuid'];

    /** @return MorphTo<Model, $this> */
    public function translatable(): MorphTo
    {
        return $this->morphTo();
    }
}
