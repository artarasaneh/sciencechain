<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * «وبلاگ ‹ تنظیمات بایگانی» (بوت‌استرپ کاستومایزر) — منبع واحد مقادیر
 * محاسبه‌شده‌ی این بخش برای رندر واقعی سایت.
 *
 * فهرست کامل فایل‌های این بخش: بالای
 * resources/views/admin/themes/bootstrap-customizer/blog-archive-settings.blade.php
 *
 * مصرف‌کننده (یکسان‌سازی ۲۰۲۶-۱۰-۲۰): frontend/partials/_blog_archive_listing.blade.php — بدنه‌ی
 * مشترک /blog (posts/index.blade.php)، /{دسته‌بندی}/{slug} (category/show.blade.php)، و /tag/{slug}
 * (tag/show.blade.php). مارک‌آپ خودش همین‌جا نمی‌ماند، طبق RULES.md ۴.۱۰.۶ جابه‌جا نشد.
 */
class BlogArchiveSettings
{
    private static function get(string $key, mixed $default = null): mixed
    {
        return Setting::get('bootstrap_theme_blog_archive_' . $key, $default);
    }

    /**
     * «الگو» (۱۵ کاشی پنل) ⇒ چیدمان واقعی — برداشت تأییدشده‌ی کاربر از کاشی‌ها (۲۰۲۶-۱۰-۱۷). '' = «~ انتخاب ~» = چیدمان
     * قبلی (سه ستون). cols: کلاس ستون Bootstrap هر نوشته؛ card: v (تصویر بالا) / h (تصویر کنار متن) / compact (بندانگشتی
     * کنار متن) / overlay (متن روی تصویر)؛ grid: zigzag / masonry(-3|-4) / narrow / slider؛ ratio: نسبت پیش‌فرض تصویر؛
     * first: چیدمان متفاوت نوشته‌ی اول. منبع واحد PHP و پیش‌نمایش زنده (JSON در _blog_archive_settings_preview).
     */
    public const PATTERNS = [
        '' => ['cols' => 'col-md-6 col-lg-4', 'card' => 'v'],
        'pattern-1' => ['cols' => 'col-12', 'card' => 'v'],
        'pattern-2' => ['cols' => 'col-12', 'card' => 'h'],
        'pattern-3' => ['cols' => 'col-12', 'card' => 'compact', 'ratio' => '1/1'],
        'pattern-4' => ['cols' => 'col-md-6', 'card' => 'v'],
        'pattern-5' => ['cols' => 'col-md-6', 'card' => 'overlay', 'ratio' => '4/5'],
        'pattern-6' => ['cols' => 'col-md-6 col-lg-4', 'card' => 'v'],
        'pattern-7' => ['cols' => 'col-sm-6 col-lg-3', 'card' => 'v'],
        'pattern-8' => ['cols' => 'col-12', 'card' => 'h', 'grid' => 'zigzag'],
        'pattern-9' => ['cols' => 'col-md-6 col-lg-4', 'card' => 'v', 'first' => ['cols' => 'col-12', 'card' => 'h']],
        'pattern-10' => ['cols' => '', 'card' => 'v', 'grid' => 'masonry masonry-4', 'ratio' => 'auto'],
        'pattern-11' => ['cols' => '', 'card' => 'v', 'grid' => 'masonry masonry-3', 'ratio' => 'auto'],
        'pattern-12' => ['cols' => 'col-md-6', 'card' => 'overlay'],
        'pattern-13' => ['cols' => 'col-12', 'card' => 'v', 'grid' => 'narrow'],
        'pattern-14' => ['cols' => 'col-10 col-sm-6 col-lg-3', 'card' => 'v', 'grid' => 'slider'],
        'pattern-15' => ['cols' => 'col-10 col-sm-6 col-lg-3', 'card' => 'overlay', 'grid' => 'slider', 'ratio' => '1/1'],
    ];

    /**
     * «اندازه تصویر» ⇒ نسبت قاب تصویر، با همون معنای اندازه‌های وردپرس/Xtra: اندازه‌ی «برش سخت» (thumbnail، codevz_W_H)
     * ⇒ قاب W/H با object-fit:cover؛ اندازه‌ی «نرم» (medium/large/…، codevz_600_9999) ⇒ نسبت طبیعی خودِ تصویر (auto).
     * 'default' ⇒ نسبت الگو (پیش‌فرض ۱۶:۹). این پروژه نسخه‌های چندگانه‌ی تصویر نمی‌سازه ⇒ فقط شکل قاب، نه وضوح فایل.
     */
    public const IMAGE_SIZE_RATIOS = [
        'thumbnail' => '1/1', 'medium' => 'auto', 'medium_large' => 'auto', 'large' => 'auto',
        '1536x1536' => 'auto', '2048x2048' => 'auto', 'codevz_360_320' => '9/8', 'codevz_600_600' => '1/1',
        'codevz_1200_200' => '6/1', 'codevz_1200_500' => '12/5', 'codevz_600_1000' => '3/5', 'codevz_600_9999' => 'auto',
    ];

    /** «الگو» ذخیره‌شده؛ مقدار ناشناخته ⇒ '' (چیدمان قبلی). */
    /**
     * ۲۰۲۶-۱۱-۱۰ — «قالب بایگانی دسته (آرت‌منتور)»: شناسه‌ی برگه‌ی آرت‌منتوری که صفحه‌ی هر دسته‌بندی وبلاگ با آن
     * نمایش داده می‌شود (null = قالب پیش‌فرض). هم‌الگوی BlogSingleSettings::templatePageId(). پیش‌نمایش زنده‌ی
     * کاستومایزر (فقط مدیر): ?bs_pv_archive_tpl=page:N|''. مصرف: Front\CategoryController::show() ⇒ artmentor::category-archive
     */
    public static function templatePageId(): ?int
    {
        $v = (string) self::get('template', '');
        $req = request();
        if ($req->has('bs_pv_archive_tpl') && auth()->check() && auth()->user()->hasAnyRole(['admin', 'super-admin'])) {
            $v = (string) $req->query('bs_pv_archive_tpl', '');
        }

        return preg_match('/^page:(\d+)$/', $v, $m) ? (int) $m[1] : null;
    }

    /**
     * برگه‌ی «قالب بایگانی» (فقط وقتی آرت‌منتور فعال است و برگه واقعاً محتوای آرت‌منتوری دارد) — مشترک دسته و برچسب
     * (۲۰۲۶-۱۱-۱۴: صفحه‌ی برچسب هم با همین قالب).
     *
     * @return ?\App\Models\Page
     */
    public static function templatePage(): ?\App\Models\Page
    {
        $id = self::templatePageId();
        if ($id === null || ! module_active('art-mentor') || ! view()->exists('artmentor::category-archive')) {
            return null;
        }
        $page = \App\Models\Page::find($id);

        return ($page && ! empty($page->config['containers'])) ? $page : null;
    }

    public static function pattern(): string
    {
        $p = (string) self::get('pattern', '');

        return array_key_exists($p, self::PATTERNS) ? $p : '';
    }

    /** «اندازه تصویر» ذخیره‌شده. */
    public static function imageSize(): string
    {
        return (string) self::get('image_size', 'default');
    }

    /** «ارتفاع تصاویر دوتایی»: تصویرِ کنار متن هم‌ارتفاع متن (تصمیم کاربر ۲۰۲۶-۱۰-۱۷)؛ پیش‌فرض فعال. */
    public static function dualImageHeight(): bool
    {
        return filter_var(self::get('dual_image_height', true), FILTER_VALIDATE_BOOLEAN);
    }

    /** «توضیحات بعدی»: توضیح دسته بعد از نوشته‌ها و صفحه‌بندی به‌جای بالای نوشته‌ها (تصمیم کاربر ۲۰۲۶-۱۰-۱۷). */
    public static function descriptionAfter(): bool
    {
        return filter_var(self::get('description_after', false), FILTER_VALIDATE_BOOLEAN);
    }

    /** توضیحات دسته‌ی فیلترشده‌ی بایگانی (/blog?category={id})؛ '' وقتی دسته یا توضیحی نیست. */
    public static function categoryDescription(): string
    {
        $id = (int) request('category');

        return $id > 0 ? trim((string) \App\Models\Category::whereKey($id)->value('description')) : '';
    }

    /**
     * چیدمان نهایی گرید: ['grid' => کلاس‌های #bsBlogGrid، 'style' => متغیرهای نسبت، 'pattern' => تعریف الگو].
     * آینه‌ی JS: bscBlogArchiveLayout در _blog_archive_settings_preview.blade.php.
     */
    public static function layout(string $pattern, string $imageSize, bool $dual): array
    {
        $p = self::PATTERNS[$pattern] ?? self::PATTERNS[''];
        $ratio = $imageSize !== 'default' && isset(self::IMAGE_SIZE_RATIOS[$imageSize]) ? self::IMAGE_SIZE_RATIOS[$imageSize] : ($p['ratio'] ?? '16/9');
        $grid = 'row g-4';
        foreach (array_filter(explode(' ', $p['grid'] ?? '')) as $g) {
            $grid .= ' bs-blog-grid-' . $g;
        }

        return [
            'grid' => $grid . ($dual ? ' bs-blog-dual' : ''),
            'style' => '--bs-blog-ratio:' . $ratio . ';--bs-blog-ph-ratio:' . ($ratio === 'auto' ? '16/9' : $ratio) . ';',
            'pattern' => $p,
        ];
    }

    /** کلاس ستون + کلاس کارت نوشته‌ی شماره‌ی $i (از صفر) در این چیدمان. */
    public static function itemClasses(array $layout, int $i): array
    {
        $p = $i === 0 && isset($layout['pattern']['first']) ? $layout['pattern']['first'] : $layout['pattern'];

        return [trim('bs-blog-item ' . $p['cols']), 'bs-blog-card-' . $p['card']];
    }

    /** بلندترین ضلع «نوع عنوان: تصویر دلخواه» ذخیره‌شده (px) — تمام‌عرض بالای آرشیو نمایش داده می‌شه. */
    public const IMAGE_MAX_SIDE = 1920;

    /**
     * «نوع عنوان: تصویر دلخواه» — فایل واقعی با کوچک‌سازی (App\Support\BrandingImageUpload)، نه data-URI با سقف
     * ~۴۰KB (۲۰۲۶-۱۰-۱۷؛ همون روش «سربرگ ‹ عنوان و راهنمای مسیر»). مقدار data-URI قدیمی همچنان رندر می‌شه.
     *
     * @throws \InvalidArgumentException فایل نامعتبر (پیام فارسی برای کاربر)
     */
    public static function storeImage(UploadedFile $file): string
    {
        return BrandingImageUpload::store($file, 'blog_title_', self::IMAGE_MAX_SIDE, 'تصویر');
    }

    public static function titleType(): string
    {
        return (string) self::get('title_type', 'default');
    }

    public static function titleImage(): string
    {
        return (string) self::get('title_image', '');
    }

    public static function titleShortcode(): string
    {
        return (string) self::get('title_shortcode', '');
    }

    public static function titlePage(): string
    {
        return (string) self::get('title_page', '');
    }

    /**
     * محتوای سفارشی جای راهنمای مسیر و عنوان می‌نشیند؛ محتوای خالی = پیش‌فرض.
     */
    public static function titleContentFor(string $type, ?string $image, ?string $shortcode, mixed $pageId): string
    {
        if ($type === 'custom-image' && $image) {
            return '<img src="' . e($image) . '" alt="" class="img-fluid w-100 rounded">';
        }
        if ($type === 'custom-shortcode' && $shortcode) {
            return $shortcode;
        }
        if ($type === 'custom-page-content' && is_numeric($pageId)) {
            return PatternPage::html((int) $pageId);
        }
        return '';
    }

    /**
     * «نوع عنوان» بایگانی جای «سربرگ ‹ عنوان و راهنمای مسیر ‹ نوع عنوان» رو روی همین صفحه می‌گیره (تصمیم کاربر
     * ۲۰۲۶-۱۰-۱۷، الگوی Xtra): «پیش‌فرض» ⇒ تنظیم سراسری (null)؛ «غیرفعال» ⇒ نوار سراسری هم پنهان؛ «عنوان و راهنمای
     * مسیر» ⇒ نوار سراسری نمایش داده می‌شه؛ محتوای دلخواهِ غیرخالی سر جای فعلیش (داخل کانتینر) و نوار سراسری پنهان.
     * آینه‌ی JS: bscBlogArchiveSettingsPreview.
     */
    public static function titleBarOverride(string $type, string $customHtml): ?string
    {
        if ($customHtml !== '') {
            return 'disabled';
        }

        return in_array($type, ['disabled', 'title-breadcrumb'], true) ? $type : null;
    }

    public static function sidebar(): string
    {
        // «~ پیش‌فرض ~» ⇒ «عمومی ‹ طرح‌بندی ‹ نوار کناری»
        return GeneralLayout::resolveSidebar((string) self::get('sidebar', 'default'));
    }

    /**
     * «تعداد پست‌ها در هر صفحه» — همان clamp سمت سرور (۱–۵۰) که قانون `blog_archive_posts_per_page`
     * (BootstrapCustomizerController) اجازه می‌دهد. منبع واحد برای /blog، /{دسته‌بندی}/{slug} و
     * /tag/{slug} (یکسان‌سازی ۲۰۲۶-۱۰-۲۰).
     */
    public static function postsPerPage(): int
    {
        return max(1, min(50, (int) self::get('posts_per_page', 4)));
    }

    public static function excerptBy(): string
    {
        return self::get('excerpt_by', 'words') === 'chars' ? 'chars' : 'words';
    }

    public static function excerptLength(): int
    {
        return max(0, min(200, (int) self::get('excerpt_length', 20)));
    }

    public static function readmoreText(): string
    {
        return trim((string) self::get('readmore_text', 'ادامه مطلب')) ?: 'ادامه مطلب';
    }

    public static function readmoreIcon(): string
    {
        return trim((string) self::get('readmore_icon', '')) ?: 'fa-solid fa-arrow-left';
    }

    public static function hoverIcon(): string
    {
        return trim((string) self::get('hover_icon', '')) ?: 'fa-solid fa-link';
    }

    public static function placeholderEnabled(): bool
    {
        return filter_var(self::get('placeholder_enabled', true), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * چکیده: خلاصه‌ی دستی نوشته، وگرنه متن محتوا بدون تگ.
     */
    public static function excerptFor(mixed $post, string $excerptBy, int $excerptLength): string
    {
        $src = trim((string) ($post->excerpt ?: strip_tags((string) $post->content)));
        $src = trim(preg_replace('/\s+/u', ' ', $src));
        return $excerptBy === 'chars' ? Str::limit($src, $excerptLength) : Str::words($src, $excerptLength);
    }
}
