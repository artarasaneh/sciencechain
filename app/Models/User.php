<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, HasRoles;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'display_name',
        'email',
        'password',
        'bio',
        'avatar',
        'phone',
        'is_active',
        'last_login_at',
        'settings',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at'     => 'datetime',
            'password'          => 'hashed',
            'is_active'         => 'boolean',
            'settings'          => 'array',
        ];
    }

    // -------------------------------------------------------------------------
    // Relationships
    // -------------------------------------------------------------------------

    /**
     * مطالب منتشر‌شده توسط این کاربر
     */
    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    /**
     * دیدگاه‌های ارسال‌شده توسط این کاربر
     */
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    // -------------------------------------------------------------------------
    // Accessors
    // -------------------------------------------------------------------------

    /**
     * آدرس کامل آواتار؛ اگر نداشت، آواتار پیش‌فرض مبتنی بر حروف اول نام
     */
    public function getAvatarUrlAttribute(): string
    {
        if ($this->avatar) {
            return Storage::url($this->avatar);
        }

        $initials = $this->getInitials();
        $encoded  = urlencode($initials);

        return "https://ui-avatars.com/api/?name={$encoded}&background=random&color=fff&size=128";
    }

    // -------------------------------------------------------------------------
    // Scopes
    // -------------------------------------------------------------------------

    /**
     * فقط کاربران فعال
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    // -------------------------------------------------------------------------
    // Methods
    // -------------------------------------------------------------------------

    /**
     * آیا حساب فعال است؟ مقدار خالیِ ستون (ردیف قدیمی) فعال حساب می‌شود، همان پیش‌فرض migration.
     *
     * ورود (LoginRequest) و نشست باز (EnsureUserIsActive) هر دو از همین تصمیم می‌گیرند.
     *
     * @return bool
     */
    public function isActive(): bool
    {
        return (bool) ($this->is_active ?? true);
    }

    /**
     * زمان آخرین ورود را به لحظه‌ی جاری تنظیم می‌کند
     */
    public function updateLastLogin(): void
    {
        $this->timestamps = false;
        $this->update(['last_login_at' => now()]);
        $this->timestamps = true;
    }

    /**
     * حروف اول نام نمایشی یا نام کاربر را برمی‌گرداند
     */
    private function getInitials(): string
    {
        $name  = $this->display_name ?? $this->name;
        $words = explode(' ', trim($name));

        if (count($words) >= 2) {
            return mb_strtoupper(mb_substr($words[0], 0, 1) . mb_substr($words[1], 0, 1));
        }

        return mb_strtoupper(mb_substr($name, 0, 2));
    }
}
