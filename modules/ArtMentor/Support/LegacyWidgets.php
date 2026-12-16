<?php

namespace Modules\ArtMentor\Support;

/**
 * ادغام ویجت‌های تکراری آرت‌منتور (۲۰۲۶-۱۲-۰۸) — تنها جای نگاشت «نوع قدیم ⇐ نوع باقی‌مانده».
 *
 * چند ویجت پنل «المان‌ها» یک کار را می‌کردند (دو گالری، دو سبد خرید هدر، چند فهرست نوشته/محصول).
 * طبق تصمیم کاربر، ویجتی که در فهرست بالاتر است می‌ماند و قابلیت‌های جامانده‌ی بقیه به آن اضافه
 * می‌شود. ویجت‌های قدیمیِ ذخیره‌شده در صفحه‌های واقعی (شش سایت زنده) با همین کلاس به نوع باقی‌مانده
 * تبدیل می‌شوند، در سه نقطه — همه با همین یک پیاده‌سازی (نه کپی در JS):
 *   ۱. migration `2026_12_08_000001_merge_duplicate_artmentor_widgets` (یک‌بار، با نسخه‌ی پشتیبان)؛
 *   ۲. ابتدای `pbRenderWidget()` (اگر بعد از آپدیت هنوز دیتای قدیمی برسد: تب باز قبل از آپدیت،
 *      قالب واردشده، خروجی دستیار هوشمند) ⇒ سایت هیچ‌وقت ویجت ناشناخته نمی‌بیند؛
 *   ۳. بارگذاری ویرایشگر (`PageBuilderController`/`PostBuilderController`) ⇒ ذخیره‌ی بعدی نوع تازه را می‌نویسد.
 *
 * هر تابع `from*()` فقط شکل `content` را عوض می‌کند؛ `id`، `style`، `advanced` و بقیه‌ی کلیدهای
 * ویجت دست‌نخورده می‌مانند تا استایل/کلاس/انیمیشنی که کاربر روی ویجت گذاشته حفظ شود.
 */
final class LegacyWidgets
{
    /**
     * نوع قدیمی ⇐ نوع باقی‌مانده.
     *
     * @var array<string, string>
     */
    public const MAP = [
        'image-gallery' => 'gallery',
        'header-cart' => 'cart-menu',
        'posts-grid' => 'posts',
        'posts-list' => 'posts',
        'products-pro' => 'products',
        'products-grid' => 'products',
    ];

    /**
     * آیا این نوع ویجت حذف و ادغام شده است؟
     */
    public static function isLegacy(?string $type): bool
    {
        return $type !== null && isset(self::MAP[$type]);
    }

    /**
     * آیا این گره‌ی ویجت باید ارتقا یابد؟ نوع حذف‌شده (MAP) یا تب‌بندی/آکاردئون متنی قبل از
     * نسخه‌ی تودرتو (۲۰۲۶-۱۲-۰۸، `NestedWidgets::isLegacyShape`) — نوع دومی عوض نمی‌شود، شکلش عوض می‌شود.
     *
     * @param  array<mixed>  $widget
     */
    public static function needsUpgrade(array $widget): bool
    {
        return (($widget['type'] ?? 'widget') === 'widget' && self::isLegacy($widget['widget'] ?? null))
            || NestedWidgets::isLegacyShape($widget);
    }

    /**
     * ارتقای کل درخت سازنده (config صفحه یا builder_data نوشته).
     *
     * @param  array<mixed>  $config
     * @param  int  $changed  تعداد ویجت‌های تبدیل‌شده (برای گزارش migration)
     * @return array<mixed>
     */
    public static function upgradeTree(array $config, int &$changed = 0): array
    {
        return self::walk($config, $changed);
    }

    /**
     * تبدیل یک ویجت قدیمی به ویجت(های) جایگزین. ویجت غیرقدیمی بدون تغییر برمی‌گردد.
     *
     * خروجی یک لیست است چون بعضی ویجت‌ها به دو ویجت تبدیل می‌شوند (مثلاً «عنوان بخش» یک ویجت
     * «عنوان» جدا می‌شود، همان کاری که در المنتور با یک ویجت Heading انجام می‌شود).
     *
     * @param  array<mixed>  $widget
     * @return list<array<mixed>>
     */
    public static function upgrade(array $widget): array
    {
        $type = $widget['widget'] ?? null;
        if (NestedWidgets::isLegacyShape($widget)) {
            return [NestedWidgets::upgradeLegacy($widget)];
        }
        if (($widget['type'] ?? 'widget') !== 'widget' || ! self::isLegacy($type)) {
            return [$widget];
        }
        $content = is_array($widget['content'] ?? null) ? $widget['content'] : [];

        return match ($type) {
            'image-gallery' => [self::retype($widget, 'gallery', self::fromImageGallery($content))],
            'header-cart' => [self::retype($widget, 'cart-menu', self::fromHeaderCart($content))],
            'posts-grid' => self::upgradePostsGrid($widget, $content),
            'posts-list' => [self::retype($widget, 'posts', self::fromPostsList($content))],
            'products-pro' => [self::retype($widget, 'products', self::fromProductsPro($content))],
            'products-grid' => self::upgradeProductsGrid($widget, $content),
            default => [$widget],
        };
    }

    /**
     * جست‌وجوی بازگشتی؛ هر لیستِ گره که ویجت قدیمی داشته باشد با flatMap بازسازی می‌شود.
     *
     * @param  array<mixed>  $node
     * @return array<mixed>
     */
    private static function walk(array $node, int &$changed): array
    {
        if (array_is_list($node)) {
            $out = [];
            foreach ($node as $item) {
                if (is_array($item) && ($item['type'] ?? null) === 'widget' && self::needsUpgrade($item)) {
                    $changed++;
                    foreach (self::upgrade($item) as $replacement) {
                        // پنل‌های تودرتو هم کانتینرند و می‌توانند ویجت قدیمی داشته باشند
                        $out[] = self::walk($replacement, $changed);
                    }

                    continue;
                }
                $out[] = is_array($item) ? self::walk($item, $changed) : $item;
            }

            return $out;
        }
        foreach ($node as $key => $value) {
            // `content` ویجت داده‌ی خودِ ویجت است، نه زیردرخت سازنده (همان قرارداد migration ۲۰۲۶-۱۱-۲۵)
            if (is_array($value) && $key !== 'content') {
                $node[$key] = self::walk($value, $changed);
            }
        }

        return $node;
    }

    /**
     * @param  array<mixed>  $widget
     * @param  array<mixed>  $content
     * @return array<mixed>
     */
    private static function retype(array $widget, string $newType, array $content): array
    {
        $widget['widget'] = $newType;
        $widget['content'] = $content;

        return $widget;
    }

    /**
     * «گالری تصاویر» (image-gallery) ⇐ «گالری» (gallery، حالت مفرد).
     *
     * ارتفاع ثابت و انحنای گوشه‌ی تصاویر که فقط در ویجت قدیمی بود، حالا گزینه‌ی خودِ «گالری» است
     * (`imageRatio: 'fixed'` + `imageHeight`، و `borderRadius`). لایت‌باکس ویجت قدیمی یعنی کلیک روی
     * تصویر ⇒ لایت‌باکس گروهی؛ معادلش در «گالری» پیوند «فایل رسانه» + لایت‌باکس روشن است.
     *
     * @param  array<mixed>  $c
     * @return array<mixed>
     */
    private static function fromImageGallery(array $c): array
    {
        $images = [];
        foreach ((array) ($c['images'] ?? []) as $img) {
            $src = is_array($img) ? (string) ($img['src'] ?? '') : (is_string($img) ? $img : '');
            if (trim($src) === '') {
                continue;
            }
            $images[] = ['src' => $src, 'alt' => is_array($img) ? (string) ($img['alt'] ?? '') : ''];
        }
        $lightbox = ($c['lightbox'] ?? true) !== false;

        return [
            'galleryType' => 'single',
            'images' => $images,
            'groups' => [],
            'columns' => max(1, (int) ($c['columns'] ?? 3)),
            'gap' => max(0, (int) ($c['gap'] ?? 12)),
            'imageRatio' => 'fixed',
            'imageHeight' => max(20, (int) ($c['imgHeight'] ?? 200)),
            'borderRadius' => max(0, (int) ($c['borderRadius'] ?? 8)),
            'link' => $lightbox ? 'file' : 'none',
            'lightbox' => true,
            'captionSource' => 'none',
        ];
    }

    /**
     * «سبد خرید» هدر (header-cart، بخش سربرگ) ⇐ «سبد خرید منو» (cart-menu، فروشگاه).
     *
     * رفتار ویجت قدیمی حفظ می‌شود: کلیک = رفتن به صفحه‌ی سبد (`cartType: 'link'`، بدون پنل کشویی)،
     * همان آیکون Font Awesome، همان رنگ/اندازه‌ی آیکون، رنگ حباب و متن «سبد خرید». پیش‌فرض‌ها همان
     * مقادیری است که رندرر PHP قدیمی برای کلید غایب به کار می‌برد (حباب `#6366f1`، نه پیش‌فرض JS).
     * گزینه‌های پنل کشویی با پیش‌فرض‌های «سبد خرید منو» پر می‌شوند تا اگر کاربر بعداً نوع را به
     * «جانبی/کوچک» عوض کند، پنل کامل داشته باشد.
     *
     * @param  array<mixed>  $c
     * @return array<mixed>
     */
    private static function fromHeaderCart(array $c): array
    {
        return [
            'iconType' => 'library', 'iconSvg' => '', 'iconClass' => 'fa-solid fa-cart-shopping',
            'showCount' => 'bubble',
            'hideIfEmpty' => false,
            'showSubtotal' => false,
            'align' => '',
            'cartType' => 'link',
            'openTrigger' => 'click',
            'cartPosition' => 'right',
            'closeIconEnabled' => false, 'closeIconType' => 'library', 'closeIconSvg' => '', 'closeIconClass' => 'mdi mdi-close', 'closeIconPosition' => 'left',
            'removeItemIconEnabled' => false, 'removeItemIconPlacement' => 'middle',
            'priceQtyPosition' => 'top',
            'cartDivider' => false,
            'viewCartEnabled' => true, 'viewCartAlign' => '',
            'checkoutEnabled' => true, 'checkoutAlign' => '',
            'buttonsVerticalPosition' => 'top',
            'autoOpenCart' => false,
            'autoUpdateCart' => true,
            'cartUrl' => (string) ($c['cartUrl'] ?? '/cart'),
            'iconSize' => max(10, min(64, (int) ($c['iconSize'] ?? 22))),
            'iconColor' => (string) ($c['iconColor'] ?? '#1e293b'),
            'badgeColor' => (string) ($c['badgeColor'] ?? '#6366f1'),
            'showLabel' => ! empty($c['showLabel']),
        ];
    }

    /**
     * «شبکه مطالب» (posts-grid) ⇐ «نوشته‌ها» (posts)؛ «عنوان» بخش، اگر داشت ⇐ یک ویجت «عنوان» جدا بالای آن.
     *
     * @param  array<mixed>  $widget
     * @param  array<mixed>  $c
     * @return list<array<mixed>>
     */
    private static function upgradePostsGrid(array $widget, array $c): array
    {
        $posts = self::retype($widget, 'posts', self::fromPostsGrid($c));
        $title = trim((string) ($c['title'] ?? ''));
        if ($title === '') {
            return [$posts];
        }
        $adv = is_array($widget['advanced'] ?? null) ? $widget['advanced'] : [];

        return [self::headingFor($widget, $title, $adv), $posts];
    }

    /**
     * ظاهر کارت قدیمی با تنظیمات خودِ «نوشته‌ها» بازسازی می‌شود (پوسته‌ی کلاسیک + «باکس»): کادر ۱px
     * `#e2e8f0`، انحنا و پس‌زمینه‌ی کارت، فاصله‌ی داخلی ۱۴، تصویر تمام‌عرض با ارتفاع ثابت ۱۸۰ و گوشه‌های
     * بالای هم‌انحنای کارت (جای overflow:hidden قدیمی)، «بیشتر بخوانید» بنفش.
     *
     * @param  array<mixed>  $c
     * @return array<mixed>
     */
    private static function fromPostsGrid(array $c): array
    {
        $radius = max(0, (int) ($c['cardRadius'] ?? 10));
        $inner = max(0, $radius - 1);
        $content = array_replace(self::postsBase(), [
            'columns' => max(1, min((int) ($c['columns'] ?? 3), 6)),
            'postsPerPage' => max(1, min((int) ($c['count'] ?? 6), 24)),
            'imagePosition' => (($c['showImage'] ?? true) !== false) ? 'top' : 'none',
            'imageResolution' => 'full',
            'imageWidth' => 100,
            'imageWidthUnit' => '%',
            'imageHeight' => 180,
            'showExcerpt' => ($c['showExcerpt'] ?? true) !== false,
            // قدیمی ۸۰ نویسه می‌برید؛ «نوشته‌ها» بر حسب واژه است ⇒ ≈ ۱۳ واژه‌ی فارسی
            'excerptLength' => 13,
            'showReadMore' => true,
            'readMoreText' => (string) ($c['btnText'] ?? 'بیشتر بخوانید'),
            'metaItems' => self::postsMeta($c),
        ], self::postsQuery($c, false));
        $content['postsStyle'] = array_replace($content['postsStyle'], [
            'columnGap' => ['value' => 20, 'unit' => 'px'],
            'rowGap' => ['value' => 20, 'unit' => 'px'],
            'boxBorderWidth' => ['top' => 1, 'right' => 1, 'bottom' => 1, 'left' => 1, 'unit' => 'px', 'linked' => true],
            'boxBorderColor' => '#e2e8f0',
            'boxBorderRadius' => ['value' => $radius, 'unit' => 'px'],
            'boxBgColor' => (string) ($c['cardBg'] ?? '#ffffff'),
            'boxContentPadding' => ['top' => 14, 'right' => 14, 'bottom' => 14, 'left' => 14, 'unit' => 'px', 'linked' => true],
            'imageBorderRadius' => ['tl' => $inner, 'tr' => $inner, 'br' => 0, 'bl' => 0, 'linked' => false, 'unit' => 'px'],
            'imageSpacingStyle' => ['value' => 0, 'unit' => 'px'],
            'readMoreColor' => '#6366f1',
            'readMoreSpacingStyle' => ['value' => 10, 'unit' => 'px'],
        ]);

        return $content;
    }

    /**
     * «لیست مطالب» (posts-list) ⇐ «نوشته‌ها» (posts): یک ستون، تصویر کنار متن با عرض/ارتفاع px، خط جداکننده‌ی
     * زیر هر ردیف (کادر پایین «باکس»)، «پیام عدم وجود نتیجه» و صفحه‌بندی عددی با همان پارامتر `posts_page_{id}`
     * (پیوندهای صفحه‌های ۲، ۳… که قبلاً ایندکس شده‌اند همان می‌مانند).
     *
     * @param  array<mixed>  $c
     * @return array<mixed>
     */
    private static function fromPostsList(array $c): array
    {
        $numbers = ($c['paginationType'] ?? 'none') === 'numbers';
        $content = array_replace(self::postsBase(), [
            'columns' => 1,
            'postsPerPage' => max(1, min((int) ($c['count'] ?? 5), 20)),
            // در RTL ردیف flex از راست شروع می‌شود ⇒ «چپ» یعنی تصویر اول ردیف = سمت راست، همان جای قبلی
            'imagePosition' => (($c['showImage'] ?? true) !== false) ? 'left' : 'none',
            'imageResolution' => 'full',
            'imageWidth' => max(20, min((int) ($c['imageWidth'] ?? 120), 1200)),
            'imageWidthUnit' => 'px',
            'imageHeight' => max(20, min((int) ($c['imgHeight'] ?? 90), 2000)),
            'showExcerpt' => ($c['showExcerpt'] ?? true) !== false,
            'excerptLength' => max(1, (int) ($c['excerptWords'] ?? 20)),
            'showReadMore' => ($c['showReadMore'] ?? true) !== false,
            'readMoreText' => (string) ($c['btnText'] ?? 'بیشتر بخوانید'),
            'metaItems' => self::postsMeta($c),
            'nothingFoundMessage' => (string) ($c['noResultsMessage'] ?? 'موردی یافت نشد'),
            'paginationType' => $numbers ? 'numbers' : 'none',
        ], self::postsQuery($c, true));
        $content['pagination']['perInstance'] = true;
        $divider = ($c['divider'] ?? true) !== false;
        $content['postsStyle'] = array_replace($content['postsStyle'], [
            'columnGap' => ['value' => 0, 'unit' => 'px'],
            'rowGap' => ['value' => 0, 'unit' => 'px'],
            'boxBorderWidth' => ['top' => 0, 'right' => 0, 'bottom' => $divider ? 1 : 0, 'left' => 0, 'unit' => 'px', 'linked' => false],
            'boxBorderColor' => $divider ? '#f1f5f9' : '',
            'boxPadding' => ['top' => 12, 'right' => 0, 'bottom' => 12, 'left' => 0, 'unit' => 'px', 'linked' => false],
            'imageBorderRadius' => ['tl' => 6, 'tr' => 6, 'br' => 6, 'bl' => 6, 'linked' => true, 'unit' => 'px'],
            'imageSpacingStyle' => ['value' => 0, 'unit' => 'px'],
            'readMoreColor' => '#6366f1',
            'readMoreSpacingStyle' => ['value' => 5, 'unit' => 'px'],
        ]);

        return $content;
    }

    /**
     * سه کلید نمایش قدیمی ⇐ آیتم‌های «داده‌ها»، به همان ترتیب نمایش قبلی (دسته، تاریخ، نویسنده).
     *
     * @param  array<mixed>  $c
     * @return list<array{type: string}>
     */
    private static function postsMeta(array $c): array
    {
        $meta = [];
        if (($c['showCategory'] ?? true) !== false) {
            $meta[] = ['type' => 'category'];
        }
        if (($c['showDate'] ?? true) !== false) {
            $meta[] = ['type' => 'date'];
        }
        if (! empty($c['showAuthor'])) {
            $meta[] = ['type' => 'author'];
        }

        return $meta;
    }

    /**
     * دسته (نامک) و مرتب‌سازی قدیمی ⇐ آکاردئون «کوئری». دسته به معیار «دسته‌بندی/برچسب» تبدیل می‌شود تا در پنل
     * دیده و ویرایش شود. نامک ناموجود: «شبکه مطالب» قبلاً فیلتر را نادیده می‌گرفت (همه‌ی نوشته‌ها) ولی «لیست
     * مطالب» هیچ نشان نمی‌داد ⇒ برای دومی همان نامک (کلید قدیمی‌ای که pbLoopGridQuery هنوز می‌فهمد) می‌ماند.
     *
     * @param  array<mixed>  $c
     * @return array<string, mixed>
     */
    private static function postsQuery(array $c, bool $unknownSlugMatchesNothing): array
    {
        $orderBy = (string) ($c['orderBy'] ?? 'latest');
        $q = [
            'orderBy' => $orderBy === 'popular' ? 'popular' : 'date',
            'order' => 'desc',
            'featuredOnly' => $orderBy === 'featured',
        ];
        $slug = trim((string) ($c['category'] ?? ''));
        if ($slug === '') {
            return $q;
        }
        $cat = null;
        try {
            $cat = \App\Models\Category::where('slug', $slug)->first(['id', 'name']);
        } catch (\Throwable) {
            // نصب نیمه‌کاره/جدول ناموجود: مثل نامک ناموجود رفتار شود
        }
        if ($cat) {
            $q['includeBy'] = [['type' => 'term', 'items' => [['id' => (int) $cat->id, 'label' => (string) $cat->name]]]];
        } elseif ($unknownSlugMatchesNothing) {
            $q['category'] = $slug;
        }

        return $q;
    }

    /**
     * عنوان بخشِ «شبکه مطالب» ⇐ ویجت «عنوان» (h2، ۲۲px، ضخیم، `#1e293b`، راست، ۲۰px فاصله تا شبکه).
     * نمایش در دستگاه‌ها هم‌سان ویجت اصلی است تا عنوانِ یک شبکه‌ی پنهان تنها نماند.
     *
     * @param  array<mixed>  $widget
     * @param  array<mixed>  $adv
     * @return array<mixed>
     */
    private static function headingFor(array $widget, string $title, array $adv): array
    {
        $grad = ['type' => 'linear', 'angle' => 135, 'stops' => [['color' => '#1967d2', 'position' => 0], ['color' => '#8b5cf6', 'position' => 100]]];
        $radius = ['tl' => '', 'tr' => '', 'br' => '', 'bl' => '', 'unit' => 'px', 'linked' => true];
        $width = ['top' => 0, 'right' => 0, 'bottom' => 0, 'left' => 0, 'linked' => true];
        $dir = ['top' => 0, 'right' => 0, 'bottom' => 0, 'left' => 0, 'unit' => 'px', 'linked' => true];
        $shape = ['type' => 'none', 'color' => '#ffffff', 'width' => 100, 'height' => 100, 'flip' => false, 'front' => false];
        $shadow = ['enabled' => false, 'x' => '', 'y' => '', 'blur' => '', 'spread' => '', 'color' => 'rgba(0,0,0,0.1)', 'inset' => false];

        return [
            'id' => ((string) ($widget['id'] ?? 'w')) . '_title',
            'type' => 'widget',
            'widget' => 'heading',
            'content' => [
                'text' => $title, 'tag' => 'h2', 'color' => '#1e293b', 'colorHover' => '', 'colorHoverTransitionDuration' => 300,
                'align' => 'right', 'fontFamily' => '', 'fontSize' => ['value' => 22, 'unit' => 'px'], 'fontWeight' => 700,
                'textTransform' => '', 'fontStyle' => '', 'textDecoration' => '',
                'lineHeight' => ['value' => '', 'unit' => 'px'], 'letterSpacing' => ['value' => '', 'unit' => 'px'], 'wordSpacing' => ['value' => '', 'unit' => 'px'],
                'textShadow' => ['enabled' => false, 'color' => 'rgba(0,0,0,0.3)', 'blur' => 0, 'offsetX' => 0, 'offsetY' => 0],
                'blendMode' => '', 'dynamicSource' => '',
            ],
            'style' => [
                'background' => ['type' => 'color', 'color' => '', 'gradient' => $grad],
                'backgroundHover' => ['type' => 'color', 'color' => '', 'gradient' => $grad],
                'backgroundHoverTransitionDuration' => 300,
                'border' => ['type' => 'none', 'width' => $width, 'color' => '#e5e7eb', 'radius' => $radius],
                'borderHover' => ['type' => 'none', 'width' => $width, 'color' => '#e5e7eb', 'radius' => $radius, 'transitionDuration' => 300],
                'shadow' => $shadow,
                'shadowHover' => $shadow,
                'shapeDividers' => ['top' => $shape, 'bottom' => $shape],
                'padding' => ['top' => '', 'right' => '', 'bottom' => '', 'left' => '', 'unit' => 'px', 'linked' => true],
                'margin' => array_replace($dir, ['bottom' => 20, 'linked' => false]),
            ],
            'advanced' => [
                'cssId' => '', 'cssClass' => '', 'customCss' => '',
                'hideDesktop' => ! empty($adv['hideDesktop']),
                'hideTablet' => ! empty($adv['hideTablet']),
                'hideMobile' => ! empty($adv['hideMobile']),
            ],
        ];
    }

    /**
     * «محصولات حرفه‌ای» (products-pro) ⇐ «محصولات».
     *
     * «نوع محصولات» ⇐ «منبع»؛ «محدودیت» ⇐ ستون×ردیف (تقسیم دقیق اگر ممکن باشد)؛ «انتخاب دسته» ⇐ معیار «شرط»؛
     * «مرتب با»/«ترتیب»، کل «چرخ و فلک» و استایل ۱۹ بخش عیناً منتقل می‌شوند. اندازه‌های کارت قدیمی (تصویر ۱۸۰،
     * عنوان/قیمت ۱۳px) اگر کاربر خودش چیزی نگذاشته بود، در همان «استایل اجزا» نوشته می‌شوند تا کارت عوض نشود.
     *
     * @param  array<mixed>  $c
     * @return array<mixed>
     */
    private static function fromProductsPro(array $c): array
    {
        $limit = max(1, min((int) ($c['limit'] ?? 8), 50));
        [$cols, $rows] = self::productsColumnsRows($limit);
        $source = match ((string) ($c['queryType'] ?? 'all')) {
            'featured' => 'featured',
            'sale' => 'on_sale',
            'best_selling' => 'best_selling',
            'top' => ($c['topCriterion'] ?? 'best_selling') === 'top_rated' ? 'top_rated' : 'best_selling',
            default => 'latest', // «محصولات» و «محصولات جدید»: هر دو فقط با مرتب‌سازی مشخص می‌شدند
        };
        $terms = [];
        foreach ((array) ($c['termItems'] ?? []) as $t) {
            if (is_array($t) && (int) ($t['id'] ?? 0) > 0) {
                $terms[] = ['type' => 'category', 'id' => (int) $t['id'], 'label' => (string) ($t['label'] ?? $t['id'])];
            }
        }
        $orderBy = (string) ($c['orderBy'] ?? 'date');

        $content = array_replace(self::productsBase(), [
            // auto-fill با حداقل ۲۰۰px: تبلت حداکثر ۳ ستون، موبایل ۱ ستون
            'columns' => $cols, 'columns_tablet' => min($cols, 3), 'columns_mobile' => 1, 'rows' => $rows,
            'querySource' => $source,
            'activeFilterRows' => $terms ? ['term'] : [],
            'termItems' => $terms,
            'orderBy' => in_array($orderBy, ['date', 'id', 'popularity', 'random', 'rating', 'title'], true) ? $orderBy : 'date',
            'order' => ($c['order'] ?? 'desc') === 'asc' ? 'asc' : 'desc',
            'carouselEnabled' => ! empty($c['carouselEnabled']),
            'carouselType' => ($c['carouselType'] ?? 'default') === 'panorama3d' ? 'panorama3d' : 'default',
        ]);
        if (is_array($c['carousel'] ?? null)) {
            $content['carousel'] = $c['carousel'];
        }
        $ps = is_array($c['partStyles'] ?? null) ? $c['partStyles'] : [];
        $ps = self::partStyleDefault($ps, 'image', 'sizes', 'height', ['value' => 180, 'unit' => 'px']);
        $ps = self::partStyleDefault($ps, 'title', 'typography', 'fontSize', ['value' => 13, 'unit' => 'px']);
        $ps = self::partStyleDefault($ps, 'priceCurrent', 'typography', 'fontSize', ['value' => 13, 'unit' => 'px']);
        $content['partStyles'] = $ps;

        return $content;
    }

    /**
     * «شبکه محصولات» (products-grid) ⇐ «محصولات» (+ ویجت «عنوان» جدا برای عنوان بخش، مثل «شبکه مطالب»).
     *
     * @param  array<mixed>  $widget
     * @param  array<mixed>  $c
     * @return list<array<mixed>>
     */
    private static function upgradeProductsGrid(array $widget, array $c): array
    {
        $products = self::retype($widget, 'products', self::fromProductsGrid($c));
        $title = trim((string) ($c['title'] ?? ''));
        if ($title === '') {
            return [$products];
        }
        $adv = is_array($widget['advanced'] ?? null) ? $widget['advanced'] : [];

        return [self::headingFor($widget, $title, $adv), $products];
    }

    /**
     * ستون‌ها ثابت می‌مانند (ویجت قدیمی در همه‌ی عرض‌ها همان تعداد ستون را داشت ⇒ ریسپانسیو خالی)، تعداد ⇐ ردیف‌ها.
     * توگل‌های نمایش و رنگ بنفش قیمت/دکمه و پس‌زمینه/انحنای کارت به «استایل اجزا» می‌روند.
     *
     * @param  array<mixed>  $c
     * @return array<mixed>
     */
    private static function fromProductsGrid(array $c): array
    {
        $count = max(1, min((int) ($c['count'] ?? 8), 24));
        $cols = max(1, min((int) ($c['columns'] ?? 4), 6));
        $orderBy = (string) ($c['orderBy'] ?? 'latest');
        $content = array_replace(self::productsBase(), [
            'columns' => $cols,
            'rows' => max(1, min((int) ceil($count / $cols), 12)),
            'querySource' => $orderBy === 'featured' ? 'featured' : 'latest',
            // قدیمی بر اساس created_at مرتب می‌کرد؛ «شناسه» همان ترتیب ساخت است («تاریخ» = published_at فرق دارد)
            'orderBy' => in_array($orderBy, ['price_asc', 'price_desc'], true) ? 'price' : 'id',
            'order' => $orderBy === 'price_asc' ? 'asc' : 'desc',
            'showAddToCart' => ($c['showAddToCart'] ?? true) !== false,
        ]);
        $catId = (int) ($c['category'] ?? 0);
        if ($catId > 0) {
            $label = (string) $catId;
            try {
                $label = (string) (\Modules\Shop\Models\ProductCategory::whereKey($catId)->value('name') ?? $label);
            } catch (\Throwable) {
                // جدول ناموجود (ماژول فروشگاه نصب نیست): شناسه به‌جای نام
            }
            $content['activeFilterRows'] = ['term'];
            $content['termItems'] = [['type' => 'category', 'id' => $catId, 'label' => $label]];
        }

        $none = ['position' => '', 'display' => 'none', 'float' => '', 'zIndex' => '', 'opacity' => '', 'rotate' => ''];
        $ps = [];
        if (($c['showImage'] ?? true) === false) {
            $ps['image']['display']['normal'] = $none;
        }
        $showPrice = ($c['showPrice'] ?? true) !== false;
        if (! $showPrice) {
            $ps['priceCurrent']['display']['normal'] = $none;
        }
        if (! $showPrice || ($c['showComparePrice'] ?? true) === false) {
            $ps['priceRegular']['display']['normal'] = $none;
        }
        $ps['priceCurrent']['typography']['normal']['color'] = '#6366f1';
        $ps['addToCart']['background']['normal'] = self::partBackground('#6366f1');
        $bg = strtolower(trim((string) ($c['cardBg'] ?? '#ffffff')));
        if ($bg !== '' && ! in_array($bg, ['#ffffff', '#fff', 'white'], true)) {
            $ps['container']['background']['normal'] = self::partBackground($bg);
        }
        $radius = max(0, (int) ($c['cardRadius'] ?? 10));
        if ($radius !== 10) {
            $ps['container']['border']['normal'] = ['type' => '', 'color' => '', 'width' => ['value' => '', 'unit' => 'px'], 'radius' => ['value' => $radius, 'unit' => 'px']];
            // جای overflow:hidden کارت قدیمی: گوشه‌ی بالای تصویر هم‌انحنای داخلی کارت
            $inner = max(0, $radius - 1);
            $ps['image']['customCss'] = "selector{border-radius:{$inner}px {$inner}px 0 0 !important}";
        }
        $content['partStyles'] = $ps;

        return $content;
    }

    /**
     * محدودیت تعداد ⇐ [ستون، ردیف]. ستونی که دقیقاً بخش‌پذیر باشد (ترجیح ۴، بعد ۵، ۳، ۶، ۲) تا همان تعداد
     * محصول بیاید؛ وگرنه ۴ ستون و ردیف رو به بالا (حداکثر ۳ محصول بیشتر).
     *
     * @return array{0: int, 1: int}
     */
    private static function productsColumnsRows(int $limit): array
    {
        foreach ([4, 5, 3, 6, 2] as $cols) {
            if ($limit % $cols === 0 && intdiv($limit, $cols) <= 12) {
                return [$cols, intdiv($limit, $cols)];
            }
        }
        if ($limit <= 12) {
            return [$limit <= 6 ? $limit : 4, $limit <= 6 ? 1 : (int) ceil($limit / 4)];
        }

        return [4, min(12, (int) ceil($limit / 4))];
    }

    /**
     * یک مقدار «استایل اجزا» را فقط وقتی کاربر خودش چیزی نگذاشته بنویس (حالت عادی، دسکتاپ).
     *
     * @param  array<mixed>  $ps
     * @param  array<string, mixed>  $value
     * @return array<mixed>
     */
    private static function partStyleDefault(array $ps, string $part, string $group, string $field, array $value): array
    {
        $cur = $ps[$part][$group]['normal'][$field]['value'] ?? '';
        if ($cur === '' || $cur === null) {
            $ps[$part][$group]['normal'][$field] = $value;
        }

        return $ps;
    }

    /**
     * پس‌زمینه‌ی تک‌رنگ یک بخش «استایل اجزا» — شکل کامل `newPartStyleDefault().background` در pagebuilder.js
     * (رنگ = استاپ اول گرادیانت؛ بقیه خالی ⇒ رنگ ساده).
     *
     * @return array<string, mixed>
     */
    private static function partBackground(string $color): array
    {
        return [
            'image' => '',
            'gradient' => ['angle' => 90, 'stops' => [
                ['color' => $color, 'position' => 0], ['color' => '', 'position' => 50], ['color' => '', 'position' => 100],
            ]],
            'size' => '', 'mode' => '', 'position' => '', 'repeat' => '', 'priority' => '',
        ];
    }

    /**
     * مقادیر پیش‌فرض ویجت «محصولات» (آینه‌ی `defaultWidget('products')` در pagebuilder.js، بدون «استایل اجزا» و
     * جزئیات «چرخ و فلک» که ویرایشگر و رندرر خودشان پیش‌فرض می‌گذارند).
     *
     * @return array<string, mixed>
     */
    private static function productsBase(): array
    {
        return [
            'columns' => 4, 'columns_tablet' => null, 'columns_mobile' => null, 'rows' => 4,
            'paginationEnabled' => false,
            'querySource' => 'current_query', 'queryMode' => 'include', 'activeFilterRows' => [],
            'termItems' => [], 'authorItems' => [], 'manualProductItems' => [],
            'relatedRefProductId' => null, 'relatedRefProductLabel' => '',
            'orderBy' => '', 'order' => 'desc',
            'showAddToCart' => false,
            'carouselEnabled' => false, 'carouselType' => 'default',
        ];
    }

    /**
     * مقادیر پیش‌فرض کامل ویجت «نوشته‌ها» (آینه‌ی `defaultWidget('posts')` در pagebuilder.js) تا پنل ویرایشگر
     * روی ویجت تبدیل‌شده هیچ کلید غایبی نخواند. فقط کلیدهایی که نگاشت عوض می‌کند بعداً جایگزین می‌شوند.
     *
     * @return array<string, mixed>
     */
    private static function postsBase(): array
    {
        $typo = ['fontFamily' => '', 'fontWeight' => '', 'textTransform' => '', 'fontStyle' => '', 'textDecoration' => '',
            'fontSize' => ['value' => '', 'unit' => 'px'], 'lineHeight' => ['value' => '', 'unit' => 'px'],
            'letterSpacing' => ['value' => '', 'unit' => 'px'], 'wordSpacing' => ['value' => '', 'unit' => 'px']];
        $box4 = ['top' => '', 'right' => '', 'bottom' => '', 'left' => '', 'unit' => 'px', 'linked' => true];
        $zero4 = ['top' => 0, 'right' => 0, 'bottom' => 0, 'left' => 0, 'unit' => 'px', 'linked' => true];
        $corners = ['tl' => '', 'tr' => '', 'br' => '', 'bl' => '', 'linked' => true, 'unit' => 'px'];
        $shadow = ['enabled' => false, 'x' => 0, 'y' => 0, 'blur' => 0, 'spread' => 0, 'color' => 'rgba(0,0,0,.2)', 'inset' => false];
        $grad = ['type' => 'linear', 'angle' => 90, 'stops' => [['color' => '#1967d2', 'position' => 0], ['color' => '#6e8efb', 'position' => 100]]];
        $border = ['type' => 'none', 'color' => '', 'width' => $zero4];

        return [
            'skin' => 'classic', 'columns' => 3, 'postsPerPage' => 6, 'imagePosition' => 'top', 'masonry' => false,
            'showImage' => true, 'equalHeight' => false, 'rowGap' => ['value' => 35, 'unit' => 'px'], 'showThumbnail' => false,
            'imageResolution' => 'medium', 'imageWidth' => 100, 'imageWidthUnit' => '%', 'imageHeight' => '',
            'showTitle' => true, 'titleTag' => 'h3', 'showExcerpt' => true, 'excerptLength' => 25,
            'showReadMore' => true, 'readMoreText' => 'مطالعه بیشتر این مقاله »', 'openInNewTab' => false,
            'metaItems' => [], 'metaSeparator' => '',
            'filterBar' => false, 'filterAllLabel' => 'همه', 'searchBox' => false, 'searchPlaceholder' => 'جستجو',
            'relatedToCurrent' => false, 'currentArchive' => false, 'featuredFirst' => false, 'clientPerPage' => 0, 'moreText' => 'بیشتر',
            'emptyText' => 'مطلبی با این مشخصات پیدا نشد.', 'cardTilt' => false, 'cardGlareColor' => 'rgba(255,210,170,.12)', 'cardEntrance' => '',
            'includeExclude' => 'include', 'includeBy' => [], 'dateFilter' => 'all', 'dateFrom' => '', 'dateTo' => '',
            'orderBy' => 'date', 'order' => 'desc', 'ignoreSticky' => true, 'featuredOnly' => false, 'queryId' => '',
            'nothingFoundMessage' => 'موردی یافت نشد',
            'paginationType' => 'none',
            'pagination' => [
                'pageLimit' => 5, 'shorten' => false, 'prevLabel' => 'قبلی', 'nextLabel' => 'بعد',
                'align' => 'center', 'loadType' => 'reload', 'perInstance' => false, 'spinner' => true,
                'buttonText' => 'بیشتر بدانید در اینجا', 'showIcon' => true, 'iconPosition' => 'end', 'iconGap' => ['value' => 18, 'unit' => 'px'],
                'buttonId' => '', 'noMoreAlign' => 'center', 'noMoreCustomEnabled' => false, 'noMoreMessage' => 'پست دیگری برای نمایش وجود ندارد',
            ],
            'postsStyle' => [
                'columnGap' => ['value' => '', 'unit' => 'px'], 'rowGap' => ['value' => '', 'unit' => 'px'], 'align' => '',
                'boxBorderWidth' => $zero4, 'boxBorderRadius' => ['value' => '', 'unit' => 'px'],
                'boxPadding' => $box4, 'boxContentPadding' => $box4,
                'boxShadow' => $shadow, 'boxShadowHover' => $shadow,
                'boxBgColor' => '', 'boxBgColorHover' => '', 'boxBorderColor' => '', 'boxBorderColorHover' => '',
                'imageBorderRadius' => $corners, 'imageSpacingStyle' => ['value' => 20, 'unit' => 'px'],
                'metaColor' => '', 'metaSeparatorColor' => '', 'metaTypography' => $typo, 'metaSpacingStyle' => ['value' => '', 'unit' => 'px'],
                'readMoreColor' => '', 'readMoreTypography' => $typo, 'readMoreSpacingStyle' => ['value' => '', 'unit' => 'px'],
                'btnAlign' => '', 'btnTypography' => $typo,
                'btnTextShadow' => ['enabled' => false, 'color' => 'rgba(0,0,0,.3)', 'offsetX' => 0, 'offsetY' => 0, 'blur' => 0],
                'btnTextColor' => '', 'btnTextColorHover' => '', 'btnBgType' => 'color', 'btnBgTypeHover' => 'color',
                'btnBgColor' => '', 'btnBgColorHover' => '', 'btnBgGradient' => $grad, 'btnBgGradientHover' => $grad,
                'btnBoxShadow' => $shadow, 'btnBoxShadowHover' => $shadow,
                'btnBorder' => $border, 'btnBorderHover' => $border,
                'btnBorderRadius' => $corners, 'btnPadding' => $box4,
                'noMoreTypography' => $typo, 'noMoreColor' => '', 'noMoreSpinnerColor' => '', 'noMoreSpacingStyle' => ['value' => '', 'unit' => 'px'],
            ],
        ];
    }
}
