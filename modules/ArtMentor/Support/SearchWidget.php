<?php

namespace Modules\ArtMentor\Support;

use App\Support\BuilderRuntime;
use App\Support\JalaliDate;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

/**
 * ویجت «جستجو» (search-bar؛ Search المنتور پرو با نتایج زنده) — گام ۶ نقشه‌ی راه، ویجت ۵ از ۱۱ (۲۰۲۶-۱۲-۰۹).
 * به تصمیم کاربر همان «نوار جستجو»ی قبلی (سربرگ‌ساز) در جای خودش ارتقا یافت، نه ویجت دوم. رفتار و برچسب‌ها از سه فیلم
 * پنل فارسی المنتور کاربر بازسازی شده‌اند؛ هیچ کد/CSS المنتور.
 *
 * داده: content.sv = 2 یعنی ساختار تازه. بدون sv = نوار جستجوی قدیمی (placeholder، action، paramName، bgColor، iconColor،
 * width، borderRadius) ⇒ normalize() همان ظاهر را روی فیلدهای تازه می‌نشاند (رندر سایت تا پیش از ذخیره‌ی دوباره هم درست
 * است؛ ویرایشگر همین نگاشت را در js/widgets/search-bar.js ‹ backfillContent انجام می‌دهد).
 *
 * نتایج زنده: تنظیمات کوئری/نتایج ویجت در یک «توکن» امضاشده (HMAC با APP_KEY) روی خود ویجت می‌نشیند و endpoint عمومی
 * builder.search.results فقط همان را اجرا می‌کند ⇒ سربرگ/پاورقی (که برگه نیستند) و پیش‌نویس ذخیره‌نشده‌ی کانواس هم کار
 * می‌کنند و بازدیدکننده نمی‌تواند کوئری دلخواه بسازد. کوئری هر منبع همان pbLoopGridQuery شبکه‌ی حلقه است با کلید _search
 * (فیلتر مشمول/محروم، تاریخ، مرتب‌سازی یکسان)؛ «همه» = نوشته + محصول + برگه + پروژه، ادغام و مرتب‌شده.
 *
 * صفحه‌ی نتایج بعد از Enter: فرم بخش «کوئری» را هم در یک توکن کوتاه امضاشده (فیلد پنهان PAGE_PARAM) می‌فرستد و
 * Front\SearchController با pageResults() همان رکوردها را فهرست می‌کند (نه فقط نوشته‌ها)؛ نوشته‌های بی‌فیلتر ⇒ بدون
 * توکن، همان صفحه‌ی جستجوی معمول سایت.
 *
 * نقشه‌ی فایل‌ها:
 *  - رندر سایت و کانواس نسخه‌ی ۲: views/widgets/search-bar.blade.php
 *  - CSS/رفتار سایت: public/css/artmentor/search.css، public/js/artmentor/search.js
 *  - پیش‌فرض‌ها و نگاشت داده‌ی قدیمی در ویرایشگر: Resources/js/widgets/search-bar.js؛ پنل: partials/widget-settings/search-bar.blade.php
 *  - endpoint: PageBuilderController::searchResults (مسیر عمومی، throttle)
 */
final class SearchWidget
{
    /** نسخه‌ی داده‌ی ویجت (بدون آن = نوار جستجوی قدیمی). */
    public const VERSION = 2;

    /** منابع «کوئری». */
    public const SOURCES = ['all', 'posts', 'products', 'pages', 'projects'];

    /** منابع «همه» به ترتیب ادغام. */
    private const KINDS = ['posts', 'products', 'pages', 'projects'];

    /** تگ‌های مجاز «پیام نبود نتیجه». */
    public const NO_RESULTS_TAGS = ['h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'span', 'p'];

    /** حداکثر طول عبارت جستجو. */
    private const MAX_TERM = 100;

    /** حداکثر صفحه‌ی نتایج (حتی بدون «محدودیت صفحه»). */
    private const MAX_PAGES = 50;

    /** نام فیلد پنهان دامنه‌ی ویجت در فرم ⇒ صفحه‌ی نتایج سایت (Front\SearchController). */
    public const PAGE_PARAM = 'pbs';

    /**
     * برچسب‌های فهرست‌های پنل (و تست‌ها). «ماشه»ی پنل المنتور کاربر (ترجمه‌ی ماشینی Submit Trigger) ⇒ «ارسال با»؛
     * «تایپ کردن» (ترجمه‌ی ماشینی Type) ⇒ «نوع».
     *
     * @return array<string, array<string, string>>
     */
    public static function labels(): array
    {
        return [
            'trigger' => ['button' => 'دکمه ثبت', 'enter' => 'کلید Enter', 'both' => 'هر دو'],
            'source' => ['all' => 'همه', 'products' => 'محصولات', 'posts' => 'نوشته‌ها', 'pages' => 'برگه‌ها', 'projects' => 'پروژه‌ها'],
            'pagination' => ['none' => 'هیچکدام', 'numbers' => 'شماره', 'prev_next' => 'قبلی/بعدی', 'numbers_prev_next' => 'شماره + قبلی/بعدی'],
            'noResultsTag' => ['h1' => 'H1', 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4', 'h5' => 'H5', 'h6' => 'H6', 'div' => 'div', 'span' => 'span', 'p' => 'p'],
            'dropdownWidth' => ['field' => 'فیلد جستجو', 'widget' => 'عرض ویجت'],
            'date' => ['all' => 'همه', 'last-day' => 'روز گذشته', 'last-week' => 'هفته گذشته', 'last-month' => 'ماه گذشته', 'last-3-months' => 'سه ماه گذشته', 'last-year' => 'سال گذشته', 'custom' => 'دلخواه'],
            'orderBy' => ['date' => 'تاریخ', 'title' => 'عنوان', 'menu_order' => 'ترتیب منو', 'modified' => 'آخرین ویرایش', 'comment_count' => 'شمارش دیدگاه', 'random' => 'تصادفی'],
            'order' => ['desc' => 'نزولی', 'asc' => 'صعودی'],
        ];
    }

    /** پیام پیش‌فرض «پیام نبود نتیجه» (متن پنل کاربر، با نگارش درست). */
    public const NO_RESULTS_MSG = 'به نظر می‌رسد نمی‌توانیم آنچه را به دنبالش هستید پیدا کنیم.';

    /**
     * محتوای ویجت ⇒ شکل تازه (داده‌ی قدیمی نگاشت می‌شود؛ کلیدهای جاافتاده پیش‌فرض می‌گیرند).
     *
     * @param  array<string, mixed>  $c
     * @return array<string, mixed>
     */
    public static function normalize(array $c): array
    {
        if ((int) ($c['sv'] ?? 0) < self::VERSION) {
            $c = self::fromLegacy($c);
        }
        $c['swStyle'] = is_array($c['swStyle'] ?? null) ? $c['swStyle'] : [];

        return $c + [
            'placeholder' => 'برای جستجو تایپ کنید...',
            'inputIcon' => '',
            'autocomplete' => false,
            'clearIcon' => 'fa-solid fa-xmark',
            'trigger' => 'both',
            'buttonText' => 'جستجو',
            'buttonIcon' => '',
            'liveResults' => false,
            'templatePageId' => null,
            'minChars' => 3,
            'columns' => 1,
            'perPage' => 6,
            'equalHeight' => false,
            'loader' => false,
            'noResults' => true,
            'noResultsMsg' => self::NO_RESULTS_MSG,
            'noResultsTag' => 'div',
            'source' => 'all',
            'includeExclude' => 'include',
            'includeBy' => [],
            'excludeItems' => [],
            'dateFilter' => 'all',
            'orderBy' => 'date',
            'order' => 'desc',
            'paginationType' => 'none',
            'pageLimit' => 5,
            'shorten' => false,
            'prevLabel' => 'قبلی',
            'nextLabel' => 'بعدی',
        ];
    }

    /**
     * نوار جستجوی قدیمی ⇒ فیلدهای تازه با همان ظاهر: آیکون ذره‌بین در ابتدای فیلد (رنگ iconColor)، بدون دکمه (ارسال با
     * Enter)، پس‌زمینه/گوشه/عرض/حاشیه‌ی ۱px، فاصله‌ی داخلی ۸×۱۲، متن ۱۴px و نگهدارنده‌ی خاکستری همان قبلی (مقایسه‌ی
     * تصویری قبل/بعد روی یک برگه، ۲۰۲۶-۱۲-۰۹). مقصد و نام پارامتر قدیمی حفظ می‌شوند.
     *
     * @param  array<string, mixed>  $c
     * @return array<string, mixed>
     */
    public static function fromLegacy(array $c): array
    {
        $box = fn ($v, string $unit = 'px') => ['top' => $v, 'right' => $v, 'bottom' => $v, 'left' => $v, 'unit' => $unit, 'linked' => true];
        $st = is_array($c['swStyle'] ?? null) ? $c['swStyle'] : [];
        $bg = trim((string) ($c['bgColor'] ?? '#f1f5f9'));
        $st += [
            'fieldBg' => ['type' => 'classic', 'color' => $bg !== '' ? $bg : '#f1f5f9'],
            'fieldBorder' => ['type' => 'solid', 'width' => $box(1), 'color' => '#e2e8f0'],
            'fieldRadius' => $box(is_numeric($c['borderRadius'] ?? null) ? (int) $c['borderRadius'] : 8),
            'fieldPadding' => ['top' => 8, 'right' => 12, 'bottom' => 8, 'left' => 12, 'unit' => 'px', 'linked' => false],
            'fieldIconColor' => trim((string) ($c['iconColor'] ?? '')) ?: '#6366f1',
            'fieldColor' => '#374151',
            // نوار قدیمی: متن ۱۴px و رنگ پیش‌فرض نگهدارنده‌ی مرورگر
            'fieldTypo' => ['fontSize' => ['value' => 14, 'unit' => 'px'], 'lineHeight' => ['value' => 24, 'unit' => 'px']],
            'placeholderColor' => '#757575',
        ];
        $w = trim((string) ($c['width'] ?? ''));
        if ($w !== '' && ! isset($st['widgetWidth']) && preg_match('/^(\d+(?:\.\d+)?)(px|%|em|rem|vw)?$/', $w, $m)) {
            $st['widgetWidth'] = ['value' => $m[1] + 0, 'unit' => $m[2] ?? 'px'];
        }
        $c['swStyle'] = $st;
        $c += [
            'placeholder' => 'جستجو کنید...',
            'inputIcon' => 'fa-solid fa-magnifying-glass',
            'trigger' => 'enter',
            'source' => 'posts',
        ];
        $c['sv'] = self::VERSION;

        return $c;
    }

    /**
     * مقصد فرم (Enter / دکمه)، نام پارامتر و «دامنه»ی صفحه‌ی نتایج: مقصد دست‌نوشته‌ی نوار قدیمی ⇐ فروشگاه برای «محصولات»ِ
     * بدون فیلتر ⇐ صفحه‌ی جستجوی سایت. دامنه (سوم) توکن امضاشده‌ی کوئری ویجت است که در فیلد پنهان PAGE_PARAM می‌رود تا صفحه‌ی
     * نتایج بعد از Enter همان رکوردهای نتایج زنده را نشان دهد (منبع/مشمول/محروم/تاریخ/ترتیب)؛ نوشته‌های بی‌فیلتر ⇒ خالی
     * (همان صفحه‌ی جستجوی معمول سایت، آدرس تمیز).
     *
     * @param  array<string, mixed>  $c  خروجی normalize()
     * @return array{0: string, 1: string, 2: string}
     */
    public static function action(array $c): array
    {
        $param = preg_match('/^[A-Za-z0-9_-]{1,40}$/', (string) ($c['paramName'] ?? '')) ? (string) $c['paramName'] : 'q';
        $custom = MegaMenuWidget::safeUrl($c['action'] ?? '');
        if ($custom !== '' && $custom !== '/search') {
            return [$custom, $param, ''];
        }
        $scope = self::pageScope($c);
        // «محصولات» بدون هیچ فیلتری ⇒ صفحه‌ی فروشگاه (?q= را خودش می‌فهمد)؛ با فیلتر ⇒ صفحه‌ی جستجو با همان دامنه
        if ($scope === ['source' => 'products'] && Route::has('shop.index') && self::shopActive()) {
            return [route('shop.index'), $param, ''];
        }
        $search = Route::has('search') ? route('search') : url('/search');
        // صفحه‌ی جستجوی سایت فقط q را می‌خواند ⇒ دامنه فقط وقتی پارامتر همان q است
        if ($scope === [] || $param !== 'q') {
            return [$search, $param, ''];
        }

        return [$search, $param, self::token($scope)];
    }

    /**
     * فقط بخش «کوئری» تنظیمات (بدون مقادیر پیش‌فرض، برای توکن کوتاه)؛ نوشته‌های بی‌فیلتر ⇒ [] (نیازی به دامنه نیست).
     *
     * @param  array<string, mixed>  $c  خروجی normalize()
     * @return array<string, mixed>
     */
    public static function pageScope(array $c): array
    {
        $s = self::settings($c);
        $scope = ['source' => $s['source']];
        if ($s['ie'] === 'exclude') {
            $scope['ie'] = 'exclude';
        }
        // دسته/نویسنده و انتخاب دستی فقط با یک منبع معنا دارند (find)
        if ($s['source'] !== 'all') {
            if ($s['by']) {
                $scope['by'] = $s['by'];
            }
            if ($s['ex']) {
                $scope['ex'] = $s['ex'];
            }
        }
        if ($s['df'] !== 'all') {
            $scope['df'] = $s['df'];
            if ($s['df'] === 'custom') {
                $scope['dfr'] = $s['dfr'];
                $scope['dto'] = $s['dto'];
            }
        }
        if ($s['ob'] !== 'date') {
            $scope['ob'] = $s['ob'];
        }
        if ($s['o'] !== 'desc') {
            $scope['o'] = 'asc';
        }
        if (! isset($scope['by']) && ! isset($scope['ex'])) {
            unset($scope['ie']);
        }

        return $scope === ['source' => 'posts'] ? [] : $scope;
    }

    /**
     * صفحه‌ی نتایج سایت (Front\SearchController، بعد از Enter) با دامنه‌ی ویجت: همان find() نتایج زنده، به‌شکل داده‌ی ساده
     * برای قالب صفحه (نوع، عنوان، پیوند، خلاصه، تاریخ شمسی یا قیمت).
     *
     * @param  array<string, mixed>  $scope  توکن رمزگشایی‌شده‌ی pageScope()
     * @return array{0: list<array{kind: string, label: string, title: string, url: string, excerpt: string, meta: string}>, 1: int}
     */
    public static function pageResults(array $scope, string $term, int $page, int $perPage): array
    {
        if (! function_exists('pbLoopGridQuery')) {
            view('artmentor::partials._render_functions')->render();
        }
        $s = [
            'source' => MegaMenuWidget::pick($scope['source'] ?? null, self::SOURCES, 'all'),
            'ie' => ($scope['ie'] ?? 'include') === 'exclude' ? 'exclude' : 'include',
            'by' => is_array($scope['by'] ?? null) ? $scope['by'] : [],
            'ex' => array_values(array_filter(array_map('intval', is_array($scope['ex'] ?? null) ? $scope['ex'] : []))),
            'df' => MegaMenuWidget::pick($scope['df'] ?? null, array_keys(self::labels()['date']), 'all'),
            'dfr' => (string) ($scope['dfr'] ?? ''),
            'dto' => (string) ($scope['dto'] ?? ''),
            'ob' => MegaMenuWidget::pick($scope['ob'] ?? null, array_keys(self::labels()['orderBy']), 'date'),
            'o' => ($scope['o'] ?? 'desc') === 'asc' ? 'asc' : 'desc',
        ];
        [$rows, $total] = self::find($s, mb_substr(trim($term), 0, self::MAX_TERM), max(1, $page), max(1, min(50, $perPage)));
        $labels = ['posts' => 'نوشته', 'products' => 'محصول', 'pages' => 'برگه', 'projects' => 'پروژه'];
        $items = [];
        foreach ($rows as $r) {
            $m = $r['model'];
            if ($r['source'] === 'products') {
                $meta = (string) (pbLoopRecordField($r, 'price') ?? '');
            } else {
                $at = $r['source'] === 'pages' ? $m->created_at : ($m->published_at ?? $m->created_at);
                $meta = $at ? JalaliDate::format($at) : '';
            }
            $excerpt = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) (pbLoopRecordField($r, 'excerpt') ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');
            $items[] = [
                'kind' => $r['source'],
                'label' => $labels[$r['source']] ?? '',
                'title' => (string) (pbLoopRecordField($r, 'title') ?? ''),
                'url' => (string) (pbLoopRecordField($r, 'link') ?? '#'),
                'excerpt' => $excerpt,
                'meta' => $meta,
            ];
        }

        return [$items, $total];
    }

    // ── توکن نتایج زنده ───────────────────────────────────────────────────

    /**
     * تنظیمات لازم برای اجرای نتایج زنده (فقط شناسه‌ها، نه برچسب‌های پنل).
     *
     * @param  array<string, mixed>  $c  خروجی normalize()
     * @return array<string, mixed>
     */
    public static function settings(array $c): array
    {
        $ids = fn ($items) => array_values(array_filter(array_map('intval', array_column(is_array($items) ? $items : [], 'id'))));
        $crit = [];
        foreach ((array) ($c['includeBy'] ?? []) as $cr) {
            $type = (string) ($cr['type'] ?? '');
            $i = $ids($cr['items'] ?? []);
            if (in_array($type, ['term', 'author'], true) && $i) {
                $crit[] = ['type' => $type, 'items' => array_map(fn ($id) => ['id' => $id], $i)];
            }
        }
        $num = fn ($v, int $def, int $min, int $max) => is_numeric($v) ? max($min, min($max, (int) $v)) : $def;
        $pp = $num($c['perPage'] ?? null, 6, 1, 50);

        return [
            'source' => MegaMenuWidget::pick($c['source'] ?? null, self::SOURCES, 'all'),
            'ie' => ($c['includeExclude'] ?? 'include') === 'exclude' ? 'exclude' : 'include',
            'by' => $crit,
            // «انتخاب دستی» فقط زیر «محروم کردن» است (پنل)
            'ex' => ($c['includeExclude'] ?? 'include') === 'exclude' ? $ids($c['excludeItems'] ?? []) : [],
            'df' => MegaMenuWidget::pick($c['dateFilter'] ?? null, array_keys(self::labels()['date']), 'all'),
            'dfr' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($c['dateFrom'] ?? '')) ? $c['dateFrom'] : '',
            'dto' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($c['dateTo'] ?? '')) ? $c['dateTo'] : '',
            'ob' => MegaMenuWidget::pick($c['orderBy'] ?? null, array_keys(self::labels()['orderBy']), 'date'),
            'o' => ($c['order'] ?? 'desc') === 'asc' ? 'asc' : 'desc',
            'tpl' => is_numeric($c['templatePageId'] ?? null) ? (int) $c['templatePageId'] : 0,
            'min' => $num($c['minChars'] ?? null, 3, 1, 20),
            'pp' => [$pp, $ppT = $num($c['perPage_tablet'] ?? null, $pp, 1, 50), $num($c['perPage_mobile'] ?? null, $ppT, 1, 50)],
            'nr' => ($c['noResults'] ?? true) !== false,
            'nm' => trim((string) ($c['noResultsMsg'] ?? '')) !== '' ? (string) $c['noResultsMsg'] : self::NO_RESULTS_MSG,
            'nt' => MegaMenuWidget::pick($c['noResultsTag'] ?? null, self::NO_RESULTS_TAGS, 'div'),
            'pg' => MegaMenuWidget::pick($c['paginationType'] ?? null, array_keys(self::labels()['pagination']), 'none'),
            'pl' => $num($c['pageLimit'] ?? null, 5, 1, self::MAX_PAGES),
            'sh' => ! empty($c['shorten']),
            'pv' => trim((string) ($c['prevLabel'] ?? '')) !== '' ? (string) $c['prevLabel'] : 'قبلی',
            'nx' => trim((string) ($c['nextLabel'] ?? '')) !== '' ? (string) $c['nextLabel'] : 'بعدی',
        ];
    }

    /**
     * تنظیمات ⇒ توکن امضاشده (base64url(json).hmac).
     *
     * @param  array<string, mixed>  $settings
     */
    public static function token(array $settings): string
    {
        $payload = rtrim(strtr(base64_encode((string) json_encode($settings, JSON_UNESCAPED_UNICODE)), '+/', '-_'), '=');

        return $payload . '.' . self::sign($payload);
    }

    /**
     * توکن ⇒ تنظیمات؛ امضای نادرست/دست‌کاری‌شده ⇒ null.
     *
     * @return array<string, mixed>|null
     */
    public static function decode(string $token): ?array
    {
        if (strlen($token) > 8000 || substr_count($token, '.') !== 1) {
            return null;
        }
        [$payload, $sig] = explode('.', $token);
        if (! hash_equals(self::sign($payload), $sig)) {
            return null;
        }
        $json = base64_decode(strtr($payload, '-_', '+/'), true);
        $data = $json !== false ? json_decode($json, true) : null;

        return is_array($data) ? $data : null;
    }

    // ── جستجو ─────────────────────────────────────────────────────────────

    /**
     * عبارت جستجو را روی کوئری یک منبع اعمال می‌کند (از pbLoopGridQuery با کلید _search). نویسه‌های % و _ عبارت
     * حرفی حساب می‌شوند (ESCAPE '!' — در MySQL/MariaDB و SQLite یکسان).
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $q
     */
    public static function applyKeyword($q, string $kind, string $term): void
    {
        $term = mb_substr(trim($term), 0, self::MAX_TERM);
        if ($term === '') {
            return;
        }
        $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term) . '%';
        $cols = match ($kind) {
            'products' => ['title', 'sku', 'short_description'],
            'projects' => ['title', 'excerpt'],
            'pages' => ['title', 'meta_description'],
            default => ['title', 'excerpt', 'content'],
        };
        $table = $q->getModel()->getTable();
        $q->where(function ($w) use ($cols, $like, $table) {
            foreach ($cols as $i => $col) {
                $w->{$i ? 'orWhereRaw' : 'whereRaw'}($table . '.' . $col . " LIKE ? ESCAPE '!'", [$like]);
            }
        });
        if ($kind === 'pages') {
            // الگوهای آیتم حلقه و برگه‌های سیستمی (__…__) در نتایج نیایند
            $q->whereRaw($table . ".slug NOT LIKE '!_!_%' ESCAPE '!'");
            if (self::hasTemplateType()) {
                $q->whereNull($table . '.template_type');
            }
        }
    }

    /**
     * نتایج یک صفحه ⇒ [رکوردها (هر کدام {source, model})، کل].
     *
     * @param  array<string, mixed>  $s  خروجی settings()
     * @return array{0: list<array{source: string, model: mixed}>, 1: int}
     */
    public static function find(array $s, string $term, int $page, int $perPage): array
    {
        $source = (string) ($s['source'] ?? 'all');
        $kinds = $source === 'all' ? self::KINDS : [$source];
        $kinds = array_values(array_filter($kinds, fn ($k) => $k !== 'products' || self::shopActive()));
        $single = count($kinds) === 1;
        $orderBy = (string) ($s['ob'] ?? 'date');
        $order = ($s['o'] ?? 'desc') === 'asc' ? 'asc' : 'desc';
        // «همه»: مرتب‌سازی‌هایی که فقط یک منبع دارد (دیدگاه/ترتیب منو) ⇒ تاریخ
        if (! $single && in_array($orderBy, ['comment_count', 'menu_order'], true)) {
            $orderBy = 'date';
        }

        $rows = [];
        $total = 0;
        foreach ($kinds as $kind) {
            $lg = [
                'source' => $kind,
                'includeExclude' => $s['ie'] ?? 'include',
                // دسته/برچسب و نویسنده شناسه‌های هر منبع‌اند ⇒ فقط با یک منبع مشخص (پنل هم برای «همه» نشانشان نمی‌دهد)
                'includeBy' => $single ? (array) ($s['by'] ?? []) : [],
                'dateFilter' => $s['df'] ?? 'all',
                'dateFrom' => $s['dfr'] ?? '',
                'dateTo' => $s['dto'] ?? '',
                'orderBy' => $orderBy,
                'order' => $order,
                '_search' => $term,
            ];
            if ($single && ! empty($s['ex'])) {
                $lg['excludeIds'] = implode(',', array_map('intval', (array) $s['ex']));
            }
            // تک‌منبع ⇒ همان صفحه؛ چند منبع ⇒ از هر کدام به اندازه‌ی تا ته همین صفحه، بعد ادغام
            [$items, $n] = $single ? pbLoopGridQuery($lg, $page, $perPage) : pbLoopGridQuery($lg, 1, $page * $perPage);
            $total += $n;
            foreach ($items as $m) {
                $rows[] = ['source' => $kind, 'model' => $m];
            }
        }
        if ($single) {
            return [$rows, $total];
        }

        if ($orderBy === 'random') {
            shuffle($rows);
        } else {
            $key = fn (array $r) => match ($orderBy) {
                'title' => mb_strtolower((string) ($r['model']->title ?? '')),
                'modified' => (string) ($r['model']->updated_at ?? ''),
                default => (string) (($r['source'] === 'products' || $r['source'] === 'pages') ? $r['model']->created_at : ($r['model']->published_at ?? $r['model']->created_at)),
            };
            usort($rows, fn ($a, $b) => $order === 'asc' ? strcmp($key($a), $key($b)) : strcmp($key($b), $key($a)));
        }

        return [array_slice($rows, ($page - 1) * $perPage, $perPage), $total];
    }

    /**
     * HTML نتایج زنده‌ی یک صفحه (همان چیزی که کشوی زیر فیلد نشان می‌دهد).
     *
     * @param  array<string, mixed>  $s  خروجی settings()
     * @param  string  $bp  d | t | m (اندازه‌ی صفحه‌ی بازدیدکننده ⇒ «آیتم‌ها»ی همان اندازه)
     * @return array{html: string, total: int, pages: int}
     */
    public static function results(array $s, string $term, int $page, string $bp = 'd'): array
    {
        $term = mb_substr(trim($term), 0, self::MAX_TERM);
        if (mb_strlen($term) < (int) ($s['min'] ?? 3)) {
            return ['html' => '', 'total' => 0, 'pages' => 0];
        }
        $pp = array_values((array) ($s['pp'] ?? [6]));
        $perPage = max(1, min(50, (int) ($pp[['d' => 0, 't' => 1, 'm' => 2][$bp] ?? 0] ?? $pp[0] ?? 6)));
        $type = (string) ($s['pg'] ?? 'none');
        $maxPages = $type === 'none' ? 1 : max(1, min(self::MAX_PAGES, (int) ($s['pl'] ?? 5)));
        $page = max(1, min($maxPages, $page));

        [$rows, $total] = self::find($s, $term, $page, $perPage);
        $pages = min($maxPages, (int) ceil($total / $perPage));

        if (! $rows) {
            if (empty($s['nr'])) {
                return ['html' => '', 'total' => 0, 'pages' => 0];
            }
            $tag = MegaMenuWidget::pick($s['nt'] ?? null, self::NO_RESULTS_TAGS, 'div');

            return ['html' => '<' . $tag . ' class="pb-sw__empty">' . e((string) ($s['nm'] ?? self::NO_RESULTS_MSG)) . '</' . $tag . '>', 'total' => 0, 'pages' => 0];
        }

        $tplContainers = self::template((int) ($s['tpl'] ?? 0));
        $css = '';
        $items = '';
        if ($tplContainers !== null) {
            $css = pbBuildResponsiveCss($tplContainers) . pbBuildCustomCss($tplContainers);
            foreach ($rows as $r) {
                $items .= '<div class="pb-sw__item">' . pbRenderContainerList($tplContainers, 1, [], null, $r) . '</div>';
            }
        } else {
            foreach ($rows as $r) {
                $items .= '<div class="pb-sw__item">' . self::row($r) . '</div>';
            }
        }

        $html = ($css !== '' ? '<style>' . $css . '</style>' : '')
            . '<div class="pb-sw__grid' . ($tplContainers !== null ? ' pb-sw__grid--tpl' : '') . '">' . $items . '</div>'
            . self::pagination($s, $page, $pages);

        return ['html' => $html, 'total' => $total, 'pages' => $pages];
    }

    /**
     * ردیف پیش‌فرض بدون الگو: عنوان پیوندی + جزئیات (نویسنده، تاریخ شمسی، ساعت؛ محصول ⇒ قیمت).
     *
     * @param  array{source: string, model: mixed}  $r
     */
    public static function row(array $r): string
    {
        $title = (string) (pbLoopRecordField($r, 'title') ?? '');
        $link = (string) (pbLoopRecordField($r, 'link') ?? '#');
        $m = $r['model'];
        $meta = [];
        if ($r['source'] === 'products') {
            if (($p = pbLoopRecordField($r, 'price')) !== null && $p !== '') {
                $meta[] = $p;
            }
        } else {
            if (in_array($r['source'], ['posts', 'projects'], true) && ($a = pbLoopRecordField($r, 'author')) !== null && $a !== '') {
                $meta[] = $a;
            }
            $at = $r['source'] === 'pages' ? $m->created_at : ($m->published_at ?? $m->created_at);
            if ($at) {
                $meta[] = JalaliDate::format($at);
                $meta[] = JalaliDate::faDigits($at->format('H:i'));
            }
        }

        return '<a class="pb-sw__row" href="' . e($link) . '"><span class="pb-sw__title">' . e($title) . '</span>'
            . ($meta ? '<span class="pb-sw__meta">' . implode('<span class="pb-sw__sep" aria-hidden="true">·</span>', array_map('e', $meta)) . '</span>' : '')
            . '</a>';
    }

    /**
     * صفحه‌بندی داخل کشوی نتایج (دکمه، نه پیوند: صفحه‌ی بازدیدکننده عوض نمی‌شود).
     *
     * @param  array<string, mixed>  $s
     */
    public static function pagination(array $s, int $page, int $pages): string
    {
        $type = (string) ($s['pg'] ?? 'none');
        if ($type === 'none' || $pages < 2) {
            return '';
        }
        $btn = fn (int $p, string $label, string $cls, bool $current = false) => '<button type="button" class="pb-sw__page ' . $cls . '" data-page="' . $p . '"'
            . ($current ? ' aria-current="page" disabled' : '') . '>' . $label . '</button>';
        $out = '';
        $withPrevNext = in_array($type, ['prev_next', 'numbers_prev_next'], true);
        if ($withPrevNext && $page > 1) {
            $out .= $btn($page - 1, e((string) ($s['pv'] ?? 'قبلی')), 'pb-sw__page--prev');
        }
        if ($type === 'numbers' || $type === 'numbers_prev_next') {
            $show = range(1, $pages);
            if (! empty($s['sh']) && $pages > 5) {
                $show = array_values(array_unique(array_filter([1, $page - 1, $page, $page + 1, $pages], fn ($p) => $p >= 1 && $p <= $pages)));
                sort($show);
            }
            $prev = 0;
            foreach ($show as $p) {
                if ($prev && $p - $prev > 1) {
                    $out .= '<span class="pb-sw__dots" aria-hidden="true">…</span>';
                }
                $out .= $btn($p, NestedWidgets::fa($p), 'pb-sw__page--num' . ($p === $page ? ' is-current' : ''), $p === $page);
                $prev = $p;
            }
        }
        if ($withPrevNext && $page < $pages) {
            $out .= $btn($page + 1, e((string) ($s['nx'] ?? 'بعدی')), 'pb-sw__page--next');
        }

        return '<nav class="pb-sw__pages" aria-label="صفحه‌های نتایج">' . $out . '</nav>';
    }

    /**
     * CSS/JS ویجت — یک‌بار در هر صفحه.
     */
    public static function assets(): string
    {
        $attrs = request()->attributes;
        if ($attrs->get('pb_sw_assets')) {
            return '';
        }
        $attrs->set('pb_sw_assets', true);
        $a = fn (string $p) => e(BuilderRuntime::asset($p));

        return '<link rel="stylesheet" href="' . $a('css/artmentor/search.css') . '">'
             . '<script src="' . $a('js/artmentor/search.js') . '" defer></script>';
    }

    // ── داخلی ─────────────────────────────────────────────────────────────

    /**
     * کانتینرهای الگوی آیتم (برگه‌ی loop-item)؛ نبود/خالی ⇒ null (ردیف پیش‌فرض).
     *
     * @return array<int, array<string, mixed>>|null
     */
    private static function template(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        $page = \App\Models\Page::find($id);
        $containers = $page ? (array) ($page->config['containers'] ?? []) : [];

        return $containers ? $containers : null;
    }

    private static function sign(string $payload): string
    {
        return substr(hash_hmac('sha256', 'pb-search|' . $payload, (string) config('app.key')), 0, 32);
    }

    private static function shopActive(): bool
    {
        return ! function_exists('module_active') || module_active('shop');
    }

    private static function hasTemplateType(): bool
    {
        static $has = null;

        return $has ??= Schema::hasColumn('pages', 'template_type');
    }
}
