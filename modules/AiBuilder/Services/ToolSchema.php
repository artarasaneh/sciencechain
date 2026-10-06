<?php

namespace Modules\AiBuilder\Services;

/**
 * تعریف مشترک ابزارها (update_field/add_widget) — provider-agnostic، بعد
 * برای هر ارائه‌دهنده (Claude/Ollama) به فرمت خودش تبدیل می‌شود تا منطق
 * ابزار یک‌بار نوشته و در دو مسیر مستقل استفاده شود.
 */
class ToolSchema
{
    public static function raw(): array
    {
        return [
            [
                'name' => 'update_field',
                'description' => 'یک فیلد ظاهری (رنگ، اندازه، گوشه‌ی گرد، فاصله، متن) را روی یک کانتینر یا ویجت موجود تغییر می‌دهد.',
                'schema' => [
                    'type' => 'object',
                    'properties' => [
                        'node_id' => ['type' => 'string', 'description' => 'شناسه از «فهرست عناصر موجود»'],
                        'field_path' => ['type' => 'string', 'description' => 'مسیر فیلد، مثل content.bgColor'],
                        'value' => ['description' => 'مقدار جدید (رشته یا عدد)'],
                    ],
                    'required' => ['node_id', 'field_path', 'value'],
                ],
            ],
            [
                'name' => 'get_widget_fields',
                'description' => 'فیلدهای قابل‌تنظیم یک نوع ویجت (یا container) را برمی‌گرداند؛ فقط وقتی مطمئن نیستی کدام فیلد درست است. query اختیاری است.',
                'schema' => [
                    'type' => 'object',
                    'properties' => [
                        'widget_type' => ['type' => 'string'],
                        'query' => ['type' => 'string', 'description' => 'کلمه‌های مرتبط (اختیاری)'],
                    ],
                    'required' => ['widget_type'],
                ],
            ],
            [
                'name' => 'add_widget',
                'description' => 'ویجت جدید داخل یک کانتینر موجود می‌سازد. تصویر: widget_type="image" با content={"src":"آدرس واقعی"} — آدرس را هرگز داخل heading/text ننویس. '
                    . 'سایه‌ی ویجت جدید را در shadow بده (id ویجت جدید را نمی‌دانی).',
                'schema' => [
                    'type' => 'object',
                    'properties' => [
                        'parent_id' => ['type' => 'string', 'description' => 'شناسه‌ی کانتینر مقصد'],
                        'widget_type' => ['type' => 'string', 'enum' => array_keys(PageTreeService::widgetDefaults())],
                        'content' => ['type' => 'object', 'description' => 'مثل {"text":"...","bgColor":"آبی","borderRadius":12}'],
                        'shadow' => self::shadowProperties(),
                    ],
                    'required' => ['parent_id', 'widget_type'],
                ],
            ],
            [
                'name' => 'set_shadow',
                'description' => 'سایه‌ی جعبه (box-shadow) دور یک عنصر موجود را یک‌جا تنظیم می‌کند. برای هر سایه‌ی جعبه فقط این؛ برای سایه‌ی نوشته textShadow.',
                'schema' => [
                    'type' => 'object',
                    'properties' => ['node_id' => ['type' => 'string']] + self::shadowProperties()['properties'],
                    'required' => ['node_id'],
                ],
            ],
        ];
    }

    /**
     * پارامترهای مشترک سایه (set_shadow و add_widget). intensity یک پیش‌تنظیم
     * blur/y/opacity است تا مدل کوچک عدد حدس نزند؛ عدد صریح بر آن غلبه می‌کند.
     */
    public static function shadowProperties(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'color' => ['type' => 'string', 'description' => 'اسم رنگ فارسی یا هگز (پیش‌فرض مشکی)'],
                'intensity' => ['type' => 'string', 'enum' => ['soft', 'medium', 'strong'], 'description' => 'soft=محو/ملایم، medium=معمولی، strong=پررنگ'],
                'opacity' => ['type' => 'number', 'description' => '0..1'],
                'blur' => ['type' => 'number'],
                'x' => ['type' => 'number'],
                'y' => ['type' => 'number'],
                'spread' => ['type' => 'number'],
                'inset' => ['type' => 'boolean'],
                'enabled' => ['type' => 'boolean', 'description' => 'false = برداشتن سایه'],
            ],
        ];
    }

    /** فرمت Anthropic — camelCase، کلید inputSchema */
    public static function forClaude(): array
    {
        return array_map(fn (array $t) => [
            'name' => $t['name'],
            'description' => $t['description'],
            'inputSchema' => $t['schema'],
        ], self::raw());
    }

    /** فرمت OpenAI-compatible — همان چیزی که Ollama's /api/chat می‌خواهد */
    public static function forOllama(): array
    {
        return array_map(fn (array $t) => [
            'type' => 'function',
            'function' => [
                'name' => $t['name'],
                'description' => $t['description'],
                'parameters' => $t['schema'],
            ],
        ], self::raw());
    }

    public static function systemPrompt(): string
    {
        return 'تو دستیار ویرایش یک صفحه‌ساز بصری (شبیه المنتور) برای سایت فارسی هستی. کاربر محاوره‌ای می‌گوید (مثلاً «دکمه رو سرمه‌ای کن»). '
            . 'هر تغییر باید با ابزار (update_field، add_widget، set_shadow) و idهای «فهرست عناصر موجود» انجام شود؛ id نساز. '
            . 'رنگ را به‌صورت اسم فارسی (آبی آسمانی، بنفش، قرمز…) یا هگز بده؛ سرور تبدیل می‌کند. '
            . 'اگر ویجتی از همان نوع در فهرست هست، همان را ویرایش کن؛ فقط اگر نبود یا کاربر «بساز» گفت add_widget بزن. '
            . 'فقط فیلدهایی را ست کن که کاربر صریح خواسته؛ چیز اضافه نده. درخواست مبهم: منطقی‌ترین برداشت. '
            . 'هر سایه‌ی دور عنصر فقط با set_shadow (یا shadow در add_widget)؛ «محو/ملایم» = intensity soft. '
            . 'فاصله/انحنا/ضخامتِ «همه‌ی سمت‌ها» با مسیر .all (مثل advanced.padding.all). '
            . 'اگر کاربر عدد صریح گفت همان را بگذار (حتی با «بزرگ‌تر کن»). فیلد بولی: «بشه/فعال» = true، «نشه/نکن/غیرفعال» = false (نه رشته‌ی خالی). '
            . 'در پایان یک خلاصه‌ی کوتاه فارسی از کاری که واقعاً با ابزار انجام شد بنویس.'
            . "\n\n" . self::fieldPathGuide()
            . "\n\n" . self::fewShotExamples();
    }

    /**
     * پیام کاربر برای مدل: درخواست + فهرست عناصر + فیلدهای مرتبط. فیلدهای مرتبط
     * سمت سرور انتخاب و تزریق می‌شوند تا مدل کوچک لوکال مجبور نباشد حتماً
     * ابزار get_widget_fields را صدا بزند.
     */
    public static function userMessage(string $prompt, array $containers): string
    {
        $msg = "درخواست کاربر:\n{$prompt}\n\nفهرست عناصر موجود در این صفحه:\n" . PageTreeService::summarize($containers);
        $fields = FieldMeta::relevantFor($prompt, $containers);
        if ($fields !== '') {
            $msg .= "\n\nفیلدهای مرتبط با این درخواست (فقط از همین مسیرها و مقدارهای مجاز استفاده کن؛ برای فیلدهای دیگر get_widget_fields را صدا بزن):\n{$fields}";
        }
        $names = FieldMeta::plainFieldNamesInTree($containers);
        if ($names !== '') {
            $msg .= "\n\nفیلدهای content ویجت‌های موجودِ بدون متادیتا:\n{$names}";
        }
        return $msg;
    }

    /** نام رنگ‌های محاوره‌ای فارسی → هگز ثابت، تا خروجی بین اجراها یکسان بماند. */
    public const COLORS = [
        'صورتی' => '#EC4899', 'صورتی کمرنگ' => '#F9A8D4', 'سرخابی' => '#DB2777',
        'نارنجی' => '#F97316', 'قرمز' => '#DC2626', 'زرد' => '#FACC15',
        'سبز' => '#16A34A', 'سبز روشن' => '#4ADE80', 'آبی' => '#2563EB',
        'آبی روشن' => '#38BDF8', 'سرمه‌ای' => '#001F3F', 'بنفش' => '#7C3AED',
        'سفید' => '#FFFFFF', 'مشکی' => '#000000', 'طوسی' => '#6B7280',
        'خاکستری' => '#9CA3AF', 'قهوه‌ای' => '#92400E', 'طلایی' => '#D4AF37',
        'فیروزه‌ای' => '#14B8A6', 'زرشکی' => '#9F1239',
        'آبی آسمانی' => '#87CEEB', 'آسمانی' => '#87CEEB', 'آبی تیره' => '#1E3A8A',
        'بنفش کمرنگ' => '#C4B5FD', 'یاسی' => '#A78BFA', 'بنفش تیره' => '#5B21B6',
        'سبز تیره' => '#166534', 'نقره‌ای' => '#C0C0C0',
    ];

    /** حذف نیم‌فاصله/فاصله و یکسان‌سازی ی و ک عربی، تا «آبی‌آسمانی» و «آبی آسمانی» یکی شوند. */
    public static function normalizeColorName(string $name): string
    {
        $name = strtr($name, ['ي' => 'ی', 'ك' => 'ک', "\u{200C}" => '', ' ' => '', "\u{00A0}" => '']);
        return mb_strtolower(trim($name));
    }

    /** اسم رنگ فارسی (با تحمل نیم‌فاصله/فاصله) → هگز، یا null اگر در جدول نبود. */
    public static function lookupColor(string $name): ?string
    {
        static $map = null;
        if ($map === null) {
            $map = [];
            foreach (self::COLORS as $k => $hex) {
                $map[self::normalizeColorName($k)] = $hex;
            }
        }
        return $map[self::normalizeColorName($name)] ?? null;
    }

    /**
     * هگز/rgb(a) → rgba(r,g,b,alpha). برای ورودی نامعتبر null برمی‌گرداند.
     * اگر ورودی از قبل آلفا داشته باشد، با $alpha جایگزین می‌شود.
     */
    public static function withAlpha(string $color, float $alpha): ?string
    {
        $alpha = max(0.0, min(1.0, $alpha));
        $a = rtrim(rtrim(number_format($alpha, 2, '.', ''), '0'), '.');
        $a = $a === '' ? '0' : $a;
        $color = trim($color);
        if (preg_match('/^#([0-9a-fA-F]{3})$/', $color, $m)) {
            [$r, $g, $b] = array_map(fn ($c) => hexdec($c . $c), str_split($m[1]));
        } elseif (preg_match('/^#([0-9a-fA-F]{6})([0-9a-fA-F]{2})?$/', $color, $m)) {
            [$r, $g, $b] = array_map('hexdec', str_split($m[1], 2));
        } elseif (preg_match('/^rgba?\(\s*(\d{1,3})\s*,\s*(\d{1,3})\s*,\s*(\d{1,3})\s*(?:,[^)]*)?\)$/i', $color, $m)) {
            [$r, $g, $b] = [(int) $m[1], (int) $m[2], (int) $m[3]];
        } else {
            return null;
        }
        return "rgba({$r},{$g},{$b},{$a})";
    }

    public static function colorTable(): string
    {
        $pairs = [];
        foreach (self::COLORS as $name => $hex) {
            $pairs[] = "{$name}={$hex}";
        }
        return 'جدول ثابت رنگ‌ها — همیشه دقیقاً همین هگزها را بده و رنگ را با رنگ دیگری اشتباه نگیر: '
            . implode('، ', $pairs) . '.';
    }

    public static function fieldPathGuide(): string
    {
        return implode("\n", [
            'مسیرها (مسیر نساز؛ فیلدهای اختصاصی هر ویجت در «فیلدهای مرتبط» پیام کاربر است، برای بقیه get_widget_fields):',
            '- همه‌ی عناصر: style.background.color، style.border.color، style.border.width.top (right/bottom/left)، style.border.radius.tl (tr/br/bl).',
            '- فاصله ویجت: style.padding.top / style.margin.top؛ فاصله کانتینر: advanced.padding.top / advanced.margin.top (style.padding روی کانتینر بی‌اثر است).',
            '- فقط کانتینر: layout.width.value، layout.gap.row، layout.gap.col، layout.direction، layout.justify، layout.align.',
            '- دکمه: رنگ پس‌زمینه content.bgColor و رنگ متن content.textColor (نه style.background). عنوان/متن: content.color.',
            '- تصویر: add_widget با widget_type="image"؛ اگر کاربر آدرس واقعی نداد، ابزار صدا نزن و آدرس را بپرس.',
        ]);
    }

    public static function fewShotExamples(): string
    {
        return "مثال‌ها:\n"
            . '- رنگ دکمه‌ی w_1 سرمه‌ای: update_field(node_id="w_1", field_path="content.bgColor", value="سرمه‌ای")' . "\n"
            . '- «دکمه رو موس اور کن قرمز»: update_field(node_id="w_1", field_path="content.bgColorHover", value="قرمز")' . "\n"
            . '- «گوشه‌ها ۲۴»: update_field(node_id="w_1", field_path="content.borderRadius", value=24)' . "\n"
            . '- «دکمه‌ی صورتی گرد» (کانتینر c_1): add_widget(parent_id="c_1", widget_type="button", content={"bgColor":"صورتی","borderRadius":24})' . "\n"
            . '- «دکمه‌ی آبی آسمانی با سایه‌ی محو بنفش» (کانتینر c_1): add_widget(parent_id="c_1", widget_type="button", content={"bgColor":"آبی آسمانی"}, shadow={"color":"بنفش","intensity":"soft"})' . "\n"
            . '- «دور دکمه‌ی w_1 سایه‌ی سبز پررنگ»: set_shadow(node_id="w_1", color="سبز", intensity="strong")' . "\n"
            . '- «زیر تصویر w_9 بنویس عکس محصول» (ویجت متن نساز): update_field(node_id="w_9", field_path="content.captionSource", value="custom") سپس update_field(node_id="w_9", field_path="content.caption", value="عکس محصول")' . "\n"
            . '- «لینک تصویر w_9 به /shop»: update_field(node_id="w_9", field_path="content.linkTo", value="custom") سپس update_field(node_id="w_9", field_path="content.link", value="/shop")';
    }
}
