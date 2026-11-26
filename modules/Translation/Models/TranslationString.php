<?php

namespace Modules\Translation\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * ترجمه‌ی یک رشته (مقدار یک تنظیم یا یک متن ثابت قالب) در یک زبان.
 *
 * @property string $locale
 * @property string $group
 * @property string $key
 * @property string|null $value
 */
class TranslationString extends Model
{
    public const GROUP_SETTING = 'setting';

    public const GROUP_THEME = 'theme';

    protected $table = 'translation_strings';

    /** @var list<string> */
    protected $fillable = ['locale', 'group', 'key', 'value'];
}
