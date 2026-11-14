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
    protected $fillable = ['name', 'slug', 'position', 'photo', 'description', 'short_bio', 'content', 'phone', 'email', 'user_email', 'address', 'location',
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

    /**
     * عضو تیمِ منتشرشده‌ی متناظر با یک کاربر (نویسنده‌ی نوشته) — از روی ایمیل: اول «ایمیل حساب نویسنده»، بعد ایمیل تماس.
     *
     * @param  ?User  $user
     * @return ?self
     */
    public static function forUser(?User $user): ?self
    {
        if (! $user) {
            return null;
        }
        // صفحه‌ی نوشته کاربر را با ستون‌های محدود (بدون email) بار می‌کند ⇒ در آن صورت ایمیل جدا خوانده شود
        $email = array_key_exists('email', $user->getAttributes()) ? $user->email : User::whereKey($user->getKey())->value('email');
        $email = mb_strtolower(trim((string) $email));
        if ($email === '') {
            return null;
        }
        // حافظه‌ی همین درخواست (نوار متا + جعبه‌ی نویسنده + اسکیما ⇒ یک کوئری)
        $memo = request()->attributes->get('team_member_by_email', []);
        if (! array_key_exists($email, $memo)) {
            $memo[$email] = self::published()
                ->where(fn ($q) => $q->whereRaw('LOWER(user_email) = ?', [$email])->orWhereRaw('LOWER(email) = ?', [$email]))
                ->orderByRaw('CASE WHEN LOWER(user_email) = ? THEN 0 ELSE 1 END', [$email])->first();
            request()->attributes->set('team_member_by_email', $memo);
        }

        return $memo[$email];
    }

    /**
     * معرفی کوتاه برای جعبه‌ی نویسنده: «معرفی کوتاه» وگرنه ابتدای «معرفی پروفایل» (۲۰۰ حرف).
     *
     * @return string
     */
    public function shortBio(): string
    {
        $bio = trim((string) $this->short_bio);
        if ($bio !== '') {
            return $bio;
        }
        $desc = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $this->description)));

        return mb_strlen($desc) > 200 ? rtrim(mb_substr($desc, 0, 200)) . '…' : $desc;
    }

    /**
     * آدرس صفحه‌ی عضو.
     *
     * @return string
     */
    public function url(): string
    {
        return route('teams.show', $this->slug);
    }
}
