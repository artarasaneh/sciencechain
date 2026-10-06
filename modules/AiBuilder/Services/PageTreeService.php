<?php

namespace Modules\AiBuilder\Services;

/**
 * ابزار عمومی و بی‌خطر برای خواندن/ویرایش درخت containers یک Page.
 * فقط از طریق دیتای config صفحات کار می‌کند؛ هیچ فایلی از ArtMentor
 * را نمی‌خواند/نمی‌نویسد. هر تغییر روی یک whitelist محدود از مسیرهای
 * فیلد (رنگ/اندازه/فاصله/گوشه‌گرد/متن) مجاز است (advanced فقط margin/padding — نه customCss/cssId) تا ساختار صفحه
 * (id/type/children) هرگز از طریق این مسیر دستکاری نشود.
 */
class PageTreeService
{
    private const ALLOWED_FIELD_REGEX =
        '/^(content\.[a-zA-Z0-9_]+(\.[a-zA-Z0-9_]+)?|style\.[a-zA-Z0-9_]+(\.[a-zA-Z0-9_]+){0,2}|layout\.[a-zA-Z0-9_]+(\.[a-zA-Z0-9_]+){0,2}|advanced\.(margin|padding)(_tablet|_mobile)?\.(top|right|bottom|left|unit|all))$/';

    /**
     * پیش‌فرض‌های واقعیِ محتوای هر نوع ویجت — یک عکس‌فوریِ استخراج‌شده
     * (نه حدسی/دستی) از defaultWidget() در modules/ArtMentor/Resources/js/pagebuilder.js
     * در widget-defaults.json کنار همین فایل نگه داشته می‌شود، تا نام/شکل
     * دقیق فیلدهای هر ویجت با چیزی که ArtMentor واقعاً می‌سازد یکی بماند.
     * عمداً فقط ویجت‌های محتوای ایستا شامل شدند — ویجت‌های داده‌محور/پرس‌وجو
     * (products, products-pro, posts-grid, products-grid, product-categories)
     * و عناصر ساختاری/تکی سایت (site-logo, nav-menu, search-bar, menu-anchor,
     * header-button, header-cart, cart-menu, add-to-cart) عمداً از این لیست
     * بیرون ماندند — این‌ها یا دیتای واقعی از دیتابیس می‌خوانند یا عناصر
     * منحصربه‌فرد ناوبری/سایت‌اند، نه چیزی که با یک درخواست فارسی معنی داشته
     * باشد که «یک نمونه‌ی دیگرش» ساخته شود.
     */
    public static function widgetDefaults(): array
    {
        static $cache = null;
        if ($cache === null) {
            $json = file_get_contents(__DIR__ . '/widget-defaults.json');
            $cache = json_decode($json, true) ?: [];
        }
        return $cache;
    }

    private const WIDGET_BASE_STYLE = [
        'background' => ['type' => 'color', 'color' => ''],
        'border' => ['type' => 'none', 'width' => ['top' => 0, 'right' => 0, 'bottom' => 0, 'left' => 0, 'linked' => true], 'color' => '#e5e7eb', 'radius' => ['tl' => '', 'tr' => '', 'br' => '', 'bl' => '', 'unit' => 'px', 'linked' => true]],
        'shadow' => ['enabled' => false, 'x' => '', 'y' => '', 'blur' => '', 'spread' => '', 'color' => 'rgba(0,0,0,0.1)', 'inset' => false],
        'padding' => ['top' => '', 'right' => '', 'bottom' => '', 'left' => '', 'unit' => 'px', 'linked' => true],
        'margin' => ['top' => 0, 'right' => 0, 'bottom' => 0, 'left' => 0, 'unit' => 'px', 'linked' => true],
    ];

    /** خلاصه‌ی متنی و فشرده از درخت، برای دادن context به مدل. */
    public static function summarize(array $containers, int $maxLines = 400): string
    {
        $lines = [];
        self::walkSummary($containers, 0, $lines);
        if (count($lines) > $maxLines) {
            $lines = array_slice($lines, 0, $maxLines);
            $lines[] = '... (خلاصه به‌خاطر حجم زیاد کوتاه شد)';
        }
        return implode("\n", $lines);
    }

    private static function walkSummary(array $nodes, int $depth, array &$lines): void
    {
        $indent = str_repeat('  ', $depth);
        foreach ($nodes as $node) {
            $id = $node['id'] ?? '?';
            if (($node['type'] ?? 'container') === 'widget') {
                $widget = $node['widget'] ?? '?';
                $preview = self::previewContent($node['content'] ?? []);
                $lines[] = "{$indent}- ویجت [{$widget}] id={$id} {$preview}";
            } else {
                $childCount = is_array($node['children'] ?? null) ? count($node['children']) : 0;
                $lines[] = "{$indent}- کانتینر id={$id} ({$childCount} فرزند)";
                if ($childCount > 0) {
                    self::walkSummary($node['children'], $depth + 1, $lines);
                }
            }
        }
    }

    private static function previewContent(array $content): string
    {
        $keys = ['text', 'bgColor', 'textColor', 'color'];
        $parts = [];
        foreach ($keys as $key) {
            if (isset($content[$key]) && $content[$key] !== '') {
                $val = is_string($content[$key]) ? mb_substr($content[$key], 0, 24) : json_encode($content[$key]);
                $parts[] = "{$key}={$val}";
            }
        }
        return $parts ? '(' . implode(', ', $parts) . ')' : '';
    }

    /** جستجوی recursive یک نود بر اساس id — با رفرنس تا قابل ویرایش باشد. */
    private static function &findNodeRef(array &$nodes, string $id): ?array
    {
        $null = null;
        foreach ($nodes as &$node) {
            if (($node['id'] ?? null) === $id) {
                return $node;
            }
            if (!empty($node['children']) && is_array($node['children'])) {
                $found = &self::findNodeRef($node['children'], $id);
                if ($found !== null) {
                    return $found;
                }
            }
        }
        unset($node);
        return $null;
    }

    public static function setField(array &$containers, string $nodeId, string $fieldPath, mixed $value): array
    {
        if ($nodeId === '' || $fieldPath === '') {
            return ['ok' => false, 'message' => 'شناسه یا مسیر فیلد خالی است.'];
        }
        if (!preg_match(self::ALLOWED_FIELD_REGEX, $fieldPath)) {
            return ['ok' => false, 'message' => "مسیر فیلد مجاز نیست: {$fieldPath}"];
        }
        if (!self::isSafeValue($value)) {
            return ['ok' => false, 'message' => 'مقدار ارسالی نامعتبر است.'];
        }

        $node = &self::findNodeRef($containers, $nodeId);
        if ($node === null) {
            return ['ok' => false, 'message' => "شناسه‌ی «{$nodeId}» در صفحه پیدا نشد."];
        }

        // اعتبارسنجی معنایی (نه فقط شکل مسیر): برای content.* روی یک ویجت،
        // مطمئن شو اسم فیلد واقعاً جزو فیلدهای شناخته‌شده‌ی همون نوع ویجته.
        // بدون این چک، یک اسم قلابیِ ساخته‌شده توسط مدل (مخصوصاً مدل‌های
        // کوچیک‌تر) فقط چون از نظر شکل رشته مجاز بود بی‌صدا قبول می‌شد و
        // هیچ‌وقت توسط رندرر خونده نمی‌شد — یعنی درخواست کاربر بی‌اثر
        // می‌موند بدون اینکه هیچ خطایی برگرده. الان به‌جای قبول ساکت، پیام
        // خطا دقیقاً فیلدهای واقعی رو لیست می‌کنه تا مدل تو نوبت بعدی خودش
        // رو تصحیح کنه.
        if (($node['type'] ?? 'container') === 'widget' && str_starts_with($fieldPath, 'content.')) {
            $widgetType = $node['widget'] ?? null;
            $key = explode('.', $fieldPath)[1] ?? '';
            $known = self::widgetDefaults()[$widgetType] ?? null;
            if ($known !== null && !array_key_exists($key, $known)) {
                $validFields = implode('، ', array_map(fn ($k) => "content.{$k}", array_keys($known)));
                return [
                    'ok' => false,
                    'message' => "فیلد «{$fieldPath}» برای ویجت «{$widgetType}» وجود ندارد. فیلدهای واقعی این ویجت: {$validFields}",
                ];
            }
        }

        // مسیر .all: یک مقدار روی هر ۴ سمت/گوشه (فاصله، ضخامت حاشیه، انحنا) — تا مدل
        // کوچک مجبور نباشد چهار فراخوانی جدا بزند و فقط یکی را جا نیندازد.
        if (preg_match('/^(.*\.(padding|margin|width|radius|gap))\.all$/', $fieldPath, $m)) {
            $sides = $m[2] === 'radius' ? ['tl', 'tr', 'br', 'bl'] : ($m[2] === 'gap' ? ['row', 'col'] : ['top', 'right', 'bottom', 'left']);
            $kind = ($node['type'] ?? 'container') === 'widget' ? 'widget' : 'container';
            $meta = FieldMeta::lookup($kind, $node['widget'] ?? null, $fieldPath);
            if ($meta !== null) {
                $checked = FieldMeta::normalize($meta, $value);
                if (!$checked['ok']) {
                    return ['ok' => false, 'message' => $checked['message']];
                }
                $value = $checked['value'];
            }
            foreach ($sides as $side) {
                $r = self::setField($containers, $nodeId, "{$m[1]}.{$side}", $value);
                if (!$r['ok']) {
                    return $r;
                }
            }
            return ['ok' => true, 'value' => $value];
        }

        // اعتبارسنجی/نرمال‌سازی مقدار بر اساس متادیتا (نوع، بازه، گزینه‌ها، آدرس امن).
        $meta = FieldMeta::lookup(($node['type'] ?? 'container') === 'widget' ? 'widget' : 'container', $node['widget'] ?? null, $fieldPath);
        if ($meta !== null) {
            $checked = FieldMeta::normalize($meta, $value);
            if (!$checked['ok']) {
                return ['ok' => false, 'message' => $checked['message']];
            }
            $value = $checked['value'];
        }

        // فیلد رنگیِ بدون متادیتا (مثل style.border.color): اسم فارسی رنگ را سرور به هگز تبدیل می‌کند
        // تا مدل مجبور نباشد جدول رنگ را حفظ کند (و پرامپت کوتاه بماند).
        if ($meta === null && is_string($value) && preg_match('/(^|\.)[a-zA-Z]*[cC]olor$/', $fieldPath)) {
            $value = self::colorNameToHex($value);
        }

        $keys = explode('.', $fieldPath);
        $cursor = &$node;
        $last = array_pop($keys);
        foreach ($keys as $key) {
            if (!isset($cursor[$key]) || !is_array($cursor[$key])) {
                $cursor[$key] = [];
            }
            $cursor = &$cursor[$key];
        }
        $cursor[$last] = $value;

        // فاصله‌ی «۳۰» بدون ذکر ردیف/ستون یعنی هر دو؛ اگر سمت دیگر هنوز خالی است هم‌مقدارش کن.
        if (preg_match('/^layout\.gap\.(row|col)$/', $fieldPath, $g)) {
            $other = $g[1] === 'row' ? 'col' : 'row';
            if (empty($node['layout']['gap'][$other])) {
                $node['layout']['gap'][$other] = $value;
            }
        }
        // هر فیلد سایه‌ی جعبه (غیر از خودِ enabled) اگر مقدار واقعی گرفت، سایه را هم فعال کن —
        // بدون enabled=true رندرر چیزی نمی‌کشد و درخواست کاربر بی‌صدا بی‌اثر می‌ماند.
        if (preg_match('/^style\.shadow\.(x|y|blur|spread|color)$/', $fieldPath) && $value !== '' && $value !== null) {
            $node['style']['shadow']['enabled'] = true;
        }
        // رنگ پس‌زمینه بدون نوع پس‌زمینه نمایش داده نمی‌شود.
        if ($fieldPath === 'style.background.color' && empty($node['style']['background']['type'])) {
            $node['style']['background']['type'] = 'color';
        }

        return ['ok' => true, 'value' => $value];
    }

    public static function addWidget(array &$containers, string $parentId, string $widgetType, array $contentOverrides = []): array
    {
        $defaults = self::widgetDefaults();
        if (!isset($defaults[$widgetType])) {
            return ['ok' => false, 'message' => "نوع ویجت «{$widgetType}» پشتیبانی نمی‌شود."];
        }
        if (!self::isSafeValue($contentOverrides)) {
            return ['ok' => false, 'message' => 'محتوای اولیه‌ی نامعتبر.'];
        }

        // همان اعتبارسنجی معنایی setField: کلید ساختگی (مثل hoverColor که مدل
        // در تست واقعی ساخت) نباید بی‌صدا در content بنشیند و بی‌اثر بماند.
        $unknown = array_values(array_diff(array_keys($contentOverrides), array_keys($defaults[$widgetType])));
        if ($unknown) {
            $validFields = implode('، ', array_keys($defaults[$widgetType]));
            return [
                'ok' => false,
                'message' => 'فیلد(های) ' . implode('، ', $unknown) . " برای ویجت «{$widgetType}» وجود ندارد. فیلدهای واقعی: {$validFields}",
            ];
        }

        $metaFields = FieldMeta::forWidget($widgetType) ?? [];
        foreach ($contentOverrides as $key => $val) {
            // متن خالی/نال از سمت مدل نباید مقدار پیش‌فرض ویجت را پاک کند.
            if ($val === '' || $val === null) {
                unset($contentOverrides[$key]);
                continue;
            }
            if (!isset($metaFields[$key]) && is_string($val) && preg_match('/[cC]olor/', (string) $key)) {
                $contentOverrides[$key] = self::colorNameToHex($val);
            }
            if (isset($metaFields[$key])) {
                $checked = FieldMeta::normalize($metaFields[$key], $val);
                if (!$checked['ok']) {
                    return ['ok' => false, 'message' => $checked['message']];
                }
                $contentOverrides[$key] = $checked['value'];
            }
        }

        $parent = &self::findNodeRef($containers, $parentId);
        if ($parent === null) {
            return ['ok' => false, 'message' => "کانتینر «{$parentId}» پیدا نشد."];
        }
        if (($parent['type'] ?? 'container') !== 'container') {
            return ['ok' => false, 'message' => 'ویجت فقط داخل یک کانتینر قابل افزودن است؛ parent_id باید شناسه‌ی یک کانتینر باشد. برای تغییر خودِ ویجت (مثل کپشن تصویر) update_field بزن، نه add_widget.'];
        }

        $content = array_merge($defaults[$widgetType], $contentOverrides);
        $newId = 'w_' . now()->timestamp . '_' . substr(bin2hex(random_bytes(4)), 0, 6);

        $widget = [
            'id' => $newId,
            'type' => 'widget',
            'widget' => $widgetType,
            'content' => $content,
            'style' => self::WIDGET_BASE_STYLE,
            'advanced' => ['cssId' => '', 'cssClass' => '', 'customCss' => '', 'hideDesktop' => false, 'hideTablet' => false, 'hideMobile' => false],
        ];

        if (!isset($parent['children']) || !is_array($parent['children'])) {
            $parent['children'] = [];
        }
        $parent['children'][] = $widget;

        return ['ok' => true, 'new_id' => $newId, 'content' => $contentOverrides];
    }

    /** اسم رنگ فارسی → هگز؛ هر چیز دیگر (هگز، rgba، ...) دست‌نخورده. */
    private static function colorNameToHex(string $v): string
    {
        return ToolSchema::lookupColor($v) ?? $v;
    }

    /** پیش‌تنظیم‌های سایه: blur/y بر حسب px، opacity بین 0 و 1. */
    public const SHADOW_PRESETS = [
        'soft' => ['blur' => 24, 'y' => 6, 'opacity' => 0.3],
        'medium' => ['blur' => 14, 'y' => 4, 'opacity' => 0.45],
        'strong' => ['blur' => 8, 'y' => 4, 'opacity' => 0.7],
    ];

    /**
     * سایه‌ی جعبه را روی یک کانتینر/ویجت یک‌جا فعال و تنظیم می‌کند (مدل کوچک
     * مجبور نیست enabled/color/blur/y را در چهار فراخوانی جدا بزند). عددهای
     * صریح بر پیش‌تنظیم intensity غلبه می‌کنند؛ رنگ بدون آلفا با opacity پیش‌تنظیم
     * به rgba تبدیل می‌شود تا «محو» واقعاً کم‌رنگ باشد.
     *
     * @param array{color?:mixed,intensity?:mixed,opacity?:mixed,blur?:mixed,x?:mixed,y?:mixed,spread?:mixed,inset?:mixed,enabled?:mixed} $opts
     */
    public static function setShadow(array &$containers, string $nodeId, array $opts): array
    {
        $node = &self::findNodeRef($containers, $nodeId);
        if ($node === null) {
            return ['ok' => false, 'message' => "شناسه‌ی «{$nodeId}» در صفحه پیدا نشد."];
        }
        if (!isset($node['style']) || !is_array($node['style'])) {
            $node['style'] = [];
        }
        $shadow = is_array($node['style']['shadow'] ?? null) ? $node['style']['shadow'] : self::WIDGET_BASE_STYLE['shadow'];

        if (array_key_exists('enabled', $opts) && filter_var($opts['enabled'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) === false) {
            $shadow['enabled'] = false;
            $node['style']['shadow'] = $shadow;
            return ['ok' => true, 'value' => $shadow, 'off' => true];
        }

        $intensity = (string) ($opts['intensity'] ?? 'medium');
        $preset = self::SHADOW_PRESETS[$intensity] ?? null;
        if ($preset === null) {
            return ['ok' => false, 'message' => "intensity «{$intensity}» مجاز نیست. گزینه‌ها: soft (محو)، medium، strong."];
        }

        $nums = [];
        foreach (['blur' => [0, 200], 'x' => [-200, 200], 'y' => [-200, 200], 'spread' => [-100, 100]] as $k => [$min, $max]) {
            $raw = $opts[$k] ?? null;
            if ($raw === null || $raw === '') {
                $nums[$k] = $preset[$k] ?? 0;
                continue;
            }
            if (!is_numeric($raw)) {
                return ['ok' => false, 'message' => "«{$k}» باید عدد باشد."];
            }
            $nums[$k] = max($min, min($max, $raw + 0));
        }

        $opacity = $preset['opacity'];
        if (isset($opts['opacity']) && $opts['opacity'] !== '') {
            if (!is_numeric($opts['opacity'])) {
                return ['ok' => false, 'message' => 'opacity باید عدد بین 0 و 1 باشد.'];
            }
            $opacity = $opts['opacity'] + 0;
            if ($opacity > 1) { // «۳۰» یعنی ۳۰٪
                $opacity /= 100;
            }
        }

        $rawColor = $opts['color'] ?? '#000000';
        $color = FieldMeta::normalizeColor(is_string($rawColor) && trim($rawColor) !== '' ? $rawColor : '#000000');
        if ($color === null) {
            return ['ok' => false, 'message' => 'رنگ سایه باید اسم رنگ از جدول (مثل بنفش) یا کد هگز (مثل #7C3AED) باشد، نه «' . (is_scalar($rawColor) ? $rawColor : 'ساختار') . '».'];
        }
        // رنگ کاربر که خودش آلفا دارد (rgba/هگز ۸رقمی) و opacity صریح نداده، دست‌نخورده می‌ماند.
        $userAlpha = preg_match('/^rgba\(/i', $color) || preg_match('/^#[0-9a-fA-F]{8}$/', $color);
        $explicitOpacity = isset($opts['opacity']) && $opts['opacity'] !== '';
        if (!$userAlpha || $explicitOpacity) {
            $color = ToolSchema::withAlpha($color, (float) $opacity) ?? $color;
        }

        $shadow = array_merge($shadow, [
            'enabled' => true,
            'x' => $nums['x'], 'y' => $nums['y'], 'blur' => $nums['blur'], 'spread' => $nums['spread'],
            'color' => $color,
            'inset' => filter_var($opts['inset'] ?? false, FILTER_VALIDATE_BOOLEAN),
        ]);
        $node['style']['shadow'] = $shadow;

        return ['ok' => true, 'value' => $shadow];
    }

    private static function isSafeValue(mixed $value, int $depth = 0): bool
    {
        // عمق ۳ (نه ۱) عمداً — ویجت‌هایی مثل tabs/accordion/form/price-table
        // آرایه‌ای از آبجکت‌های تخت (items/fields/plans) دارند؛ این محتوا
        // فقط داخل content می‌نشیند (نه type/children ساختاری)، پس عمق
        // بیشتر ریسک واقعی ندارد، فقط اجازه می‌دهد این شکل رد نشود.
        if ($depth > 3) {
            return false;
        }
        if (is_string($value) || is_int($value) || is_float($value) || is_bool($value) || $value === null) {
            return true;
        }
        if (is_array($value)) {
            foreach ($value as $v) {
                if (!self::isSafeValue($v, $depth + 1)) {
                    return false;
                }
            }
            return true;
        }
        return false;
    }
}
