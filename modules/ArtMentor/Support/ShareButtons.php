<?php

namespace Modules\ArtMentor\Support;

use App\Models\Page;
use App\Models\Post;
use App\Support\PageSeo;
use App\Support\SocialLabels;

/**
 * ویجت «دکمه‌های اشتراک‌گذاری» (share-buttons) — هم‌ارز رفتار Share Buttons المنتور پرو، با کد خودمان
 * (هیچ کد/CSS المنتور؛ ۲۰۲۶-۱۲-۰۹، گام ۴ نقشه‌ی راه).
 *
 * نقشه‌ی فایل‌ها:
 *  - رندر سایت + کانواس نسخه‌ی ۲ (iframe همان صفحه): views/widgets/share-buttons.blade.php
 *  - CSS/JS سایت: public/css/artmentor/share-buttons.css و public/js/artmentor/share-buttons.js
 *    (پنجره‌ی اشتراک، «کپی لینک»، «چاپ»، «اشتراک با گوشی» = navigator.share)
 *  - پیش‌فرض‌ها: Resources/js/widgets/share-buttons.js — پنل: partials/widget-settings/share-buttons.blade.php
 *
 * آیکون‌ها: Font Awesome Free (brands/solid) که از قبل در فرانت‌اند هست (CC BY 4.0 / OFL — CREDITS.md).
 * شبکه‌های ازکارافتاده‌ی فهرست المنتور (اسکایپ، StumbleUpon، Digg، Mix، Pocket) عمداً نیامده‌اند.
 */
final class ShareButtons
{
    /**
     * شبکه‌ها: کلید ⇒ [نام فارسی، کلاس آیکون، رنگ رسمی برند].
     * «print»/«copy»/«device» لینک نیستند؛ رفتارشان در share-buttons.js است.
     *
     * @var array<string, array{0: string, 1: string, 2: string}>
     */
    public const NETWORKS = [
        'telegram'  => ['تلگرام', 'fa-brands fa-telegram', '#26a5e4'],
        'whatsapp'  => ['واتساپ', 'fa-brands fa-whatsapp', '#25d366'],
        'x'         => ['توییتر', 'fa-brands fa-x-twitter', '#000000'],
        'linkedin'  => ['لینکدین', 'fa-brands fa-linkedin-in', '#0a66c2'],
        'facebook'  => ['فیسبوک', 'fa-brands fa-facebook-f', '#1877f2'],
        'pinterest' => ['پینترست', 'fa-brands fa-pinterest-p', '#e60023'],
        'reddit'    => ['ردیت', 'fa-brands fa-reddit-alien', '#ff4500'],
        'threads'   => ['تردز', 'fa-brands fa-threads', '#000000'],
        'bluesky'   => ['بلواسکای', 'fa-brands fa-bluesky', '#1185fe'],
        'tumblr'    => ['تامبلر', 'fa-brands fa-tumblr', '#36465d'],
        'vk'        => ['وی‌کی', 'fa-brands fa-vk', '#0077ff'],
        'xing'      => ['زینگ', 'fa-brands fa-xing', '#026466'],
        'email'     => ['ایمیل', 'fa-solid fa-envelope', '#5f6b7a'],
        'print'     => ['چاپ', 'fa-solid fa-print', '#5f6b7a'],
        'copy'      => ['کپی لینک', 'fa-solid fa-link', '#5f6b7a'],
        'device'    => ['اشتراک‌گذاری', 'fa-solid fa-share-nodes', '#5f6b7a'],
    ];

    /** دکمه‌هایی که با اسکریپت کار می‌کنند، نه لینک. */
    public const ACTIONS = ['print', 'copy', 'device'];

    public const SKINS = ['gradient', 'minimal', 'framed', 'boxed', 'flat'];

    public const SHAPES = ['square', 'rounded', 'circle'];

    public const VIEWS = ['icon-text', 'icon', 'text'];

    /**
     * نام فارسی شبکه (همان منبع واحد نام‌های شبکه‌های اجتماعی سایت در صورت وجود).
     */
    public static function label(string $network): string
    {
        if (isset(SocialLabels::LABELS[$network])) {
            return SocialLabels::LABELS[$network];
        }

        return self::NETWORKS[$network][0] ?? $network;
    }

    /**
     * فهرست شبکه‌ها برای پنل ویرایشگر (دراپ‌داون + آیکون ردیف‌ها) — تنها منبع؛ JS نسخه‌ی دوم ندارد.
     *
     * @return array<string, array{0: string, 1: string}>  کلید ⇒ [نام در پنل، کلاس آیکون]
     */
    public static function panelNetworks(): array
    {
        $panel = ['x' => 'X (توییتر)', 'device' => 'اشتراک با گوشی'];
        $out = [];
        foreach (self::NETWORKS as $key => [$name, $icon]) {
            $out[$key] = [$panel[$key] ?? $name, $icon];
        }

        return $out;
    }

    /**
     * چه چیزی به اشتراک گذاشته شود: آدرس، عنوان و تصویر (برای پینترست).
     *
     * «صفحه‌ی فعلی» = آدرس رسمی رکورد جاری (نوشته/محصول/برگه)، نه url()->current() — تا در کانواس ویرایشگر
     * (که از endpoint رندر کانواس می‌آید) و در «شبکه حلقه» (هر آیتم نوشته‌ی خودش) همان لینکی ساخته شود که سایت
     * می‌سازد، و پارامترهای کمپین (utm) آدرس بازدیدکننده هم پخش نشود.
     *
     * @param  array<string, mixed>  $content
     * @param  array<string, mixed>|null  $loopRecord
     * @return array{url: string, title: string, image: string}
     */
    public static function target(array $content, ?array $loopRecord): array
    {
        [$url, $title, $image] = self::recordTarget($loopRecord);

        if (($content['shareUrlType'] ?? 'current') === 'custom') {
            $custom = trim((string) ($content['shareUrl'] ?? ''));
            if ($custom !== '' && preg_match('#^https?://#i', $custom)) {
                $url = $custom;
            }
        }

        return ['url' => $url, 'title' => $title, 'image' => $image];
    }

    /**
     * @param  array<string, mixed>|null  $loopRecord
     * @return array{0: string, 1: string, 2: string}
     */
    private static function recordTarget(?array $loopRecord): array
    {
        $model = $loopRecord['model'] ?? null;
        $source = $loopRecord['source'] ?? '';
        try {
            if ($source === 'posts' && $model instanceof Post && $model->slug) {
                return [route('blog.show', $model->slug), (string) $model->title,
                    $model->featured_image ? asset('storage/' . $model->featured_image) : ''];
            }
            if ($source === 'products' && $model && ($model->slug ?? null) && \Illuminate\Support\Facades\Route::has('shop.show')) {
                $img = $model->mainImage->image_path ?? null;

                return [route('shop.show', $model->slug), (string) $model->title, $img ? asset('storage/' . $img) : ''];
            }
            // برگه‌های سیستمی (سربرگ/پاورقی‌ساز «__…__») داخل هر صفحه‌ی سایت رندر می‌شوند ⇒ همان صفحه
            if ($source === 'pages' && $model instanceof Page && $model->slug && ! str_starts_with((string) $model->slug, '__')) {
                return [PageSeo::isFrontPage($model) ? url('/') : route('page.show', $model->slug), (string) $model->title, ''];
            }
        } catch (\Throwable) {
            // رکورد نمونه‌ی ذخیره‌نشده (پیش‌نمایش الگوی حلقه) یا route غایب ⇒ آدرس همین درخواست
        }

        return [url()->current(), function_exists('bs_site_title') ? (string) bs_site_title() : (string) config('app.name'), ''];
    }

    /**
     * آدرس اشتراک یک شبکه؛ برای دکمه‌های اسکریپتی (چاپ/کپی/گوشی) null.
     *
     * @param  array{url: string, title: string, image: string}  $t
     */
    public static function href(string $network, array $t): ?string
    {
        $u = rawurlencode($t['url']);
        $ti = rawurlencode($t['title']);
        $both = rawurlencode(trim($t['title'] . ' ' . $t['url']));

        return match ($network) {
            'telegram'  => 'https://t.me/share/url?url=' . $u . '&text=' . $ti,
            'whatsapp'  => 'https://wa.me/?text=' . $both,
            'x'         => 'https://twitter.com/intent/tweet?url=' . $u . '&text=' . $ti,
            'linkedin'  => 'https://www.linkedin.com/sharing/share-offsite/?url=' . $u,
            'facebook'  => 'https://www.facebook.com/sharer/sharer.php?u=' . $u,
            'pinterest' => 'https://pinterest.com/pin/create/button/?url=' . $u
                . ($t['image'] !== '' ? '&media=' . rawurlencode($t['image']) : '') . '&description=' . $ti,
            'reddit'    => 'https://www.reddit.com/submit?url=' . $u . '&title=' . $ti,
            'threads'   => 'https://www.threads.net/intent/post?text=' . $both,
            'bluesky'   => 'https://bsky.app/intent/compose?text=' . $both,
            'tumblr'    => 'https://www.tumblr.com/widgets/share/tool?canonicalUrl=' . $u . '&title=' . $ti,
            'vk'        => 'https://vk.com/share.php?url=' . $u . '&title=' . $ti,
            'xing'      => 'https://www.xing.com/spi/shares/new?url=' . $u,
            'email'     => 'mailto:?subject=' . $ti . '&body=' . $u,
            default     => null,
        };
    }

    /**
     * CSS و JS پایه — فقط اولین ویجت هر درخواست (هر رندر کانواس یک درخواست تازه است ⇒ آنجا هم می‌آید؛
     * اسکریپت خودش از اجرای دوباره جلوگیری می‌کند).
     */
    public static function assets(): string
    {
        $attrs = request()->attributes;
        if ($attrs->get('pb_share_assets')) {
            return '';
        }
        $attrs->set('pb_share_assets', true);

        return '<link rel="stylesheet" href="' . e(\App\Support\BuilderRuntime::asset('css/artmentor/share-buttons.css')) . '">'
             . '<script src="' . e(\App\Support\BuilderRuntime::asset('js/artmentor/share-buttons.js')) . '" defer></script>';
    }
}
