<?php

namespace Modules\AiBuilder\Services;

/**
 * متادیتای دستی و ساخت‌یافته‌ی فیلدهای هر ویجت (برچسب فارسی، نوع، واحد،
 * گزینه‌های مجاز، مترادف‌های محاوره‌ای، وابستگی‌ها) — در field-meta/{widget}.json.
 * widget-defaults.json فقط «اسم و مقدار پیش‌فرض» را می‌داند؛ این لایه
 * «معنا» را اضافه می‌کند. هم‌خوانی این دو با تست Unit کنترل می‌شود تا
 * هیچ‌وقت از هم جدا (drift) نشوند.
 */
class FieldMeta
{
    /** @return array<string, array>|null فیلدهای یک ویجت، یا null اگر متادیتایی برایش نوشته نشده */
    public static function forWidget(string $widgetType): ?array
    {
        static $cache = [];
        if (!array_key_exists($widgetType, $cache)) {
            $file = __DIR__ . '/field-meta/' . basename($widgetType) . '.json';
            $cache[$widgetType] = is_file($file)
                ? (json_decode(file_get_contents($file), true)['fields'] ?? null)
                : null;
        }
        return $cache[$widgetType];
    }

    /** پیشوند مسیر: برای ویجت‌ها «content.»، برای فایل‌هایی با "root": "" (مثل کانتینر) مسیر کامل است. */
    public static function prefix(string $widgetType): string
    {
        $file = __DIR__ . '/field-meta/' . basename($widgetType) . '.json';
        $root = is_file($file) ? (json_decode(file_get_contents($file), true)['root'] ?? 'content') : 'content';
        return $root === '' ? '' : $root . '.';
    }

    /** ویجت‌هایی که متادیتا دارند. */
    public static function widgetsWithMeta(): array
    {
        return array_map(
            fn ($f) => basename($f, '.json'),
            glob(__DIR__ . '/field-meta/*.json') ?: []
        );
    }

    /**
     * ناهماهنگی متادیتا با widget-defaults.json.
     * @return array{missing: string[], extra: string[]} missing = فیلدِ بدون متادیتا، extra = متادیتای بدون فیلد
     */
    public static function drift(string $widgetType): array
    {
        // کانتینر (و هر ورودی با مسیر کامل) پیش‌فرض ویجتی ندارد؛ فقط ویجت‌ها هم‌خوانی می‌شوند.
        if (!isset(PageTreeService::widgetDefaults()[$widgetType])) {
            return ['missing' => [], 'extra' => []];
        }
        $defaults = array_keys(PageTreeService::widgetDefaults()[$widgetType]);
        $meta = array_keys(self::forWidget($widgetType) ?? []);
        return [
            'missing' => array_values(array_diff($defaults, $meta)),
            'extra' => array_values(array_diff($meta, $defaults)),
        ];
    }

    private const STOP_WORDS = ['با', 'رو', 'را', 'که', 'یک', 'بزار', 'بذار', 'بشه', 'بشود', 'کن', 'کنید', 'باشه', 'باشد', 'این', 'اون', 'برای', 'هم', 'از', 'به', 'در', 'و'];

    /**
     * فیلدهای یک ویجت که به $query مربوط‌اند، به‌ترتیب امتیاز.
     * امتیاز ۳ = عبارت کامل برچسب/مترادف داخل درخواست آمده؛ ۱ = یک کلمه‌ی ≥۳ حرفی مشترک.
     * فیلد هاور و فیلدهای وابسته (requires) یک فیلد امتیازدار هم همراهش می‌آیند.
     *
     * @return string[] مسیرهای کلید در متادیتا
     */
    public static function search(string $widgetType, string $query, int $limit = 12): array
    {
        $fields = self::forWidget($widgetType);
        if ($fields === null) {
            return [];
        }
        $q = mb_strtolower(trim($query));
        $words = array_values(array_filter(
            preg_split('/[\s،,.؟?!]+/u', $q) ?: [],
            fn ($w) => mb_strlen($w) >= 3 && !in_array($w, self::STOP_WORDS, true)
        ));

        $scores = [];
        foreach ($fields as $path => $f) {
            $phrases = array_merge([$f['label'] ?? ''], $f['aliases'] ?? []);
            $score = 0;
            foreach ($phrases as $ph) {
                $ph = mb_strtolower($ph);
                if ($ph !== '' && str_contains($q, $ph)) {
                    $score += 3;
                    continue;
                }
                foreach ($words as $w) {
                    if (str_contains($ph, $w)) {
                        $score += 1;
                        break;
                    }
                }
            }
            if ($score > 0) {
                $scores[$path] = $score;
            }
        }
        arsort($scores);
        $picked = array_slice(array_keys($scores), 0, $limit);

        // همراهان: فیلد هاور و وابستگی‌ها
        $extra = [];
        foreach ($picked as $path) {
            if (!empty($fields[$path]['hover']) && isset($fields[$fields[$path]['hover']])) {
                $extra[] = $fields[$path]['hover'];
            }
            foreach (array_keys($fields[$path]['requires'] ?? []) as $dep) {
                if (isset($fields[$dep])) {
                    $extra[] = $dep;
                }
            }
        }
        return array_values(array_unique(array_merge($picked, $extra)));
    }

    /**
     * متن فشرده‌ی فیلدهای یک ویجت برای مدل. بدون $query همه‌ی فیلدها،
     * با $query فقط فیلدهای مرتبط (search).
     */
    public static function render(string $widgetType, ?string $query = null, int $limit = 12): string
    {
        $fields = self::forWidget($widgetType);
        if ($fields === null) {
            return '';
        }
        $paths = ($query === null || $query === '')
            ? array_keys($fields)
            : self::search($widgetType, $query, $limit);

        $prefix = self::prefix($widgetType);
        return implode("\n", array_map(fn ($p) => self::line($p, $fields[$p], $prefix), $paths));
    }

    /**
     * فیلدهای مرتبط با یک درخواست، برای تزریق مستقیم به پیام کاربر (بدون اتکا
     * به اینکه مدل ابزار بخواند). ویجت‌هایی که در درخت هستند یا اسمشان در
     * درخواست آمده؛ کانتینر فقط وقتی اسمش صریحاً در درخواست باشد.
     */
    public static function relevantFor(string $prompt, array $containers, int $perWidget = 10): string
    {
        $inTree = [];
        self::collectWidgetTypes($containers, $inTree);
        $lowerPrompt = mb_strtolower($prompt);

        $blocks = [];
        $mentionedOnly = [];
        foreach (self::widgetsWithMeta() as $widget) {
            $file = json_decode(file_get_contents(__DIR__ . '/field-meta/' . $widget . '.json'), true);
            $mentioned = false;
            foreach ($file['aliases'] ?? [] as $alias) {
                if ($alias !== '' && str_contains($lowerPrompt, mb_strtolower($alias))) {
                    $mentioned = true;
                    break;
                }
            }
            $relevant = $widget === 'container' ? $mentioned : ($mentioned || isset($inTree[$widget]));
            if (!$relevant) {
                continue;
            }
            $text = self::render($widget, $prompt, $perWidget);
            if ($text !== '') {
                // ویجت‌های موجود در درخت اول می‌آیند؛ ویجتی که فقط اسمش در جمله آمده (مثلاً «دکمه» در «متن دکمه‌ی بنر»)
                // نباید فیلدهای ویجت واقعیِ صفحه را پشت سر بیندازد.
                $line = "[{$file['label']} — {$widget}]\n{$text}";
                if (isset($inTree[$widget]) || $widget === 'container') {
                    $blocks[] = $line;
                } else {
                    $mentionedOnly[] = $line;
                }
            }
        }
        // وقتی صفحه ویجت دارد و جمله قصد «ساختنِ» ویجت تازه ندارد، فیلدهای ویجت‌هایی که فقط اسمشان در جمله آمده
        // (مثل «دکمه» در «متن دکمه‌ی بنر») فقط نویز است و مدل کوچک را به فیلد ویجتِ اشتباه می‌کشاند.
        $hasWidgets = (bool) array_diff(array_keys($inTree), ['container']);
        $creates = (bool) preg_match('/(?<!\p{L})(?:بساز|اضافه|ایجاد|درست کن)(?!\p{L})|(?<!\p{L})(?:یک|یه)\s+\p{L}+/u', $prompt);
        if ($hasWidgets && !$creates) {
            $mentionedOnly = [];
        }
        return implode("\n\n", array_merge($blocks, $mentionedOnly));
    }

    /** ویجت‌های درخت که متادیتا ندارند → فقط نام فیلدهای content (کوتاه). */
    public static function plainFieldNamesInTree(array $containers): string
    {
        $types = [];
        self::collectWidgetTypes($containers, $types);
        $lines = [];
        foreach (array_keys($types) as $t) {
            if (self::forWidget($t) === null && isset(PageTreeService::widgetDefaults()[$t])) {
                $lines[] = "- [{$t}]: " . implode('، ', array_map(fn ($k) => "content.{$k}", array_keys(PageTreeService::widgetDefaults()[$t])));
            }
        }
        return implode("\n", $lines);
    }

    private static function collectWidgetTypes(array $nodes, array &$out): void
    {
        foreach ($nodes as $n) {
            if (($n['type'] ?? '') === 'widget' && !empty($n['widget'])) {
                $out[$n['widget']] = true;
            }
            if (!empty($n['children']) && is_array($n['children'])) {
                self::collectWidgetTypes($n['children'], $out);
            }
        }
    }

    /**
     * متادیتای یک مسیر کامل روی یک نود. ویجت: content.X (فقط سطح اول)؛
     * کانتینر: مسیر کامل. برای مسیرهای بی‌متادیتا/عمیق‌تر null.
     */
    public static function lookup(string $nodeKind, ?string $widgetType, string $fieldPath): ?array
    {
        if ($nodeKind === 'widget' && $widgetType !== null) {
            if (!str_starts_with($fieldPath, 'content.')) {
                return null;
            }
            $key = substr($fieldPath, 8);
            return self::forWidget($widgetType)[$key] ?? null;
        }
        return self::forWidget('container')[$fieldPath] ?? null;
    }

    /**
     * اعتبارسنجی + نرمال‌سازی مقدار بر اساس متادیتای فیلد. هدف: مدل کوچک
     * کمی نادقیق بنویسد ولی داده‌ی خراب ذخیره نشود — نام رنگ فارسی به هگز،
     * برچسب فارسی گزینه به مقدارش، عدد خارج بازه به حد مجاز.
     *
     * @return array{ok: bool, value?: mixed, message?: string}
     */
    public static function normalize(array $meta, mixed $value): array
    {
        if ($value === '' || $value === null) {
            return ['ok' => true, 'value' => $value]; // بازنشانی به پیش‌فرض
        }
        $label = $meta['label'] ?? '';
        $type = $meta['type'] ?? 'text';

        switch ($type) {
            case 'color':
                $c = self::normalizeColor($value);
                return $c === null
                    ? ['ok' => false, 'message' => "«{$label}» باید کد رنگ (مثل #EC4899 یا rgba(...)) یا یکی از این اسم‌ها باشد: " . implode('، ', array_keys(ToolSchema::COLORS)) . ' — نه «' . (is_scalar($value) ? $value : 'ساختار') . '».']
                    : ['ok' => true, 'value' => $c];

            case 'number':
                if (!is_numeric($value)) {
                    return ['ok' => false, 'message' => "«{$label}» باید عدد باشد."];
                }
                $n = $value + 0;
                if (isset($meta['min']) && $n < $meta['min']) {
                    $n = $meta['min'];
                }
                if (isset($meta['max']) && $n > $meta['max']) {
                    $n = $meta['max'];
                }
                return ['ok' => true, 'value' => $n];

            case 'bool':
                $b = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
                return $b === null
                    ? ['ok' => false, 'message' => "«{$label}» باید true یا false باشد."]
                    : ['ok' => true, 'value' => $b];

            case 'enum':
                foreach ($meta['options'] ?? [] as $o) {
                    if ((string) $o['value'] === (string) $value || mb_strtolower((string) ($o['label'] ?? '')) === mb_strtolower((string) $value)) {
                        return ['ok' => true, 'value' => $o['value']];
                    }
                }
                $opts = implode('، ', array_map(fn ($o) => ($o['value'] === '' ? "''" : $o['value']) . '=' . $o['label'], $meta['options'] ?? []));
                return ['ok' => false, 'message' => "مقدار «" . (is_scalar($value) ? $value : 'ساختار') . "» برای «{$label}» مجاز نیست. گزینه‌های مجاز: {$opts}"];

            case 'size':
                $units = $meta['units'] ?? ['px'];
                if (is_numeric($value)) {
                    return ['ok' => true, 'value' => ['value' => $value + 0, 'unit' => $units[0]]];
                }
                if (is_array($value) && isset($value['value']) && is_numeric($value['value'])) {
                    $unit = $value['unit'] ?? $units[0];
                    if (!in_array($unit, $units, true)) {
                        return ['ok' => false, 'message' => "واحد «{$unit}» برای «{$label}» مجاز نیست. واحدها: " . implode('/', $units)];
                    }
                    return ['ok' => true, 'value' => ['value' => $value['value'] + 0, 'unit' => $unit]];
                }
                return ['ok' => false, 'message' => "«{$label}» باید به‌شکل {\"value\": عدد, \"unit\": \"px\"} باشد."];

            case 'url':
                $u = trim((string) $value);
                // جلوی javascript:/data:/vbscript: را می‌گیرد؛ آدرس نسبی، #، mailto: و tel: مجازند.
                if (preg_match('/^\s*(javascript|data|vbscript):/i', $u)) {
                    return ['ok' => false, 'message' => "آدرس «{$label}» با این پروتکل مجاز نیست."];
                }
                return ['ok' => true, 'value' => $u];

            default:
                return ['ok' => true, 'value' => $value];
        }
    }

    public static function normalizeColor(mixed $v): ?string
    {
        if (!is_string($v)) {
            return null;
        }
        $v = trim($v);
        if (($named = ToolSchema::lookupColor($v)) !== null) {
            return $named;
        }
        if (preg_match('/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/', $v)) {
            return strtoupper($v);
        }
        if (preg_match('/^(rgba?|hsla?)\(\s*[-0-9.%,\s\/]+\)$/i', $v) || strtolower($v) === 'transparent') {
            return $v;
        }
        return null;
    }

    private static function line(string $path, array $f, string $prefix): string
    {
        $type = $f['type'] ?? 'text';
        $parts = ["{$prefix}{$path} — {$f['label']} [{$type}"];

        if (isset($f['unit'])) {
            $parts[0] .= ", {$f['unit']}";
        }
        if (isset($f['min']) || isset($f['max'])) {
            $parts[0] .= ', ' . ($f['min'] ?? '') . '..' . ($f['max'] ?? '');
        }
        if (!empty($f['units'])) {
            $parts[0] .= ', واحد: ' . implode('/', $f['units']);
        }
        $parts[0] .= ']';

        if (!empty($f['options'])) {
            $opts = array_map(fn ($o) => ($o['value'] === '' ? "''" : $o['value']) . '=' . $o['label'], $f['options']);
            $parts[] = 'گزینه‌ها: ' . implode('، ', $opts);
        }
        if (!empty($f['hover'])) {
            $parts[] = "حالت هاور: {$prefix}{$f['hover']}";
        }
        if (!empty($f['responsive'])) {
            $parts[] = 'ریسپانسیو (پسوند _tablet/_mobile)';
        }
        if (!empty($f['requires'])) {
            $req = [];
            foreach ($f['requires'] as $k => $v) {
                $val = is_array($v) ? implode('|', $v) : (is_bool($v) ? ($v ? 'true' : 'false') : $v);
                $req[] = "{$k}={$val}";
            }
            $parts[] = 'فقط وقتی ' . implode(' و ', $req);
        }
        if (!empty($f['aliases'])) {
            // فقط ۴ مترادف اول در پرامپت؛ جستجوی فیلد (search) همچنان از همه‌ی مترادف‌ها استفاده می‌کند.
            $parts[] = 'یعنی: «' . implode('»، «', array_slice($f['aliases'], 0, 4)) . '»';
        }
        if (!empty($f['note'])) {
            $parts[] = $f['note'];
        }

        return '- ' . implode(' | ', $parts);
    }
}
