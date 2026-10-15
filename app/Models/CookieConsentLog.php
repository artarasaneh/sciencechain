<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * یک ردیف اثبات رضایت کوکی (ناشناس) — App\Support\CookieConsent.
 */
class CookieConsentLog extends Model
{
    protected $table = 'cookie_consents';

    public const UPDATED_AT = null;

    /**
     * @var list<string>
     */
    protected $fillable = ['consent_id', 'categories', 'action', 'version', 'ip_hash'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['categories' => 'array', 'version' => 'integer'];
    }
}
