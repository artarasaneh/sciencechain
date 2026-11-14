<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * عضو تیم — صفحه‌ی اختصاصی در /teams/{slug}.
 */
class TeamMember extends Model
{
    /** پیشوند ثابت آدرس صفحه‌ی اعضا. */
    public const URL_PREFIX = 'teams';

    /** شبکه‌های اجتماعی قابل ثبت ⇒ [کلید => [برچسب, آیکون Font Awesome]]. */
    public const SOCIALS = [
        'instagram' => ['اینستاگرام', 'fa-brands fa-instagram'],
        'linkedin'  => ['لینکدین', 'fa-brands fa-linkedin-in'],
        'telegram'  => ['تلگرام', 'fa-brands fa-telegram'],
        'twitter'   => ['ایکس (توییتر)', 'fa-brands fa-x-twitter'],
        'facebook'  => ['فیسبوک', 'fa-brands fa-facebook-f'],
    ];

    /** @var list<string> */
    protected $fillable = ['name', 'slug', 'position', 'photo', 'description', 'content', 'phone', 'email', 'address', 'location',
        'website', 'socials', 'status', 'sort_order', 'seo_title', 'seo_description', 'noindex'];

    /**
     * @return array<string,string>
     */
    protected function casts(): array
    {
        return ['socials' => 'array', 'noindex' => 'boolean'];
    }

    /**
     * فقط اعضای منتشرشده.
     *
     * @param  Builder  $query
     * @return Builder
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published');
    }

    /**
     * ترتیب نمایش (ترتیب، سپس شناسه).
     *
     * @param  Builder  $query
     * @return Builder
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    /**
     * آدرس تصویر (مسیر نسبی دیسک public یا آدرس کامل).
     *
     * @return ?string
     */
    public function photoUrl(): ?string
    {
        if (! $this->photo) {
            return null;
        }

        return preg_match('#^(https?:)?//|^/#', $this->photo) ? $this->photo : asset('storage/' . $this->photo);
    }

    /**
     * شبکه‌های اجتماعی پرشده ⇒ [کلید => آدرس].
     *
     * @return array<string,string>
     */
    public function filledSocials(): array
    {
        return array_filter(array_intersect_key((array) ($this->socials ?? []), self::SOCIALS), fn ($v) => is_string($v) && trim($v) !== '');
    }
}
