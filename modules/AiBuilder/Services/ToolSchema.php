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
                'description' => 'یک فیلد ظاهری (رنگ، اندازه، گوشه‌ی گرد، فاصله، متن) را روی یک کانتینر یا ویجت موجود در صفحه تغییر می‌دهد.',
                'schema' => [
                    'type' => 'object',
                    'properties' => [
                        'node_id' => ['type' => 'string', 'description' => 'شناسه‌ی دقیق نود، از «فهرست عناصر موجود»'],
                        'field_path' => ['type' => 'string', 'description' => 'مسیر فیلد با نقطه جدا شده، مثل content.bgColor یا content.borderRadius یا style.border.color یا content.text'],
                        'value' => ['description' => 'مقدار جدید (رشته یا عدد)'],
                    ],
                    'required' => ['node_id', 'field_path', 'value'],
                ],
            ],
            [
                'name' => 'get_widget_fields',
                'description' => 'فیلدهای قابل‌تنظیم یک نوع ویجت (یا «container») را با برچسب فارسی، نوع، بازه، گزینه‌های مجاز و مترادف‌ها برمی‌گرداند. '
                    . 'وقتی مطمئن نیستی کدام فیلد معادل خواسته‌ی کاربر است، قبل از update_field/add_widget این را صدا بزن. query اختیاری است (کلمه‌های کاربر، مثلاً «موس اور»).',
                'schema' => [
                    'type' => 'object',
                    'properties' => [
                        'widget_type' => ['type' => 'string', 'description' => 'نوع ویجت مثل button/heading/image/text، یا container برای فیلدهای کانتینر'],
                        'query' => ['type' => 'string', 'description' => 'کلمه‌های مرتبط برای محدود کردن نتیجه (اختیاری)'],
                    ],
                    'required' => ['widget_type'],
                ],
            ],
            [
                'name' => 'add_widget',
                'description' => 'یک ویجت جدید از انواع موجود در widget_type را به داخل یک کانتینر موجود اضافه می‌کند. '
                    . 'برای افزودن تصویر واقعی حتماً widget_type="image" با content={"src":"<آدرس واقعی عکس>"} استفاده کن — '
                    . 'هرگز آدرس تصویر را به‌صورت متن یا مارک‌داون داخل یک ویجت heading/text ننویس. '
                    . 'برای هر نوع دیگر هم دقیقاً به «راهنمای مسیر فیلدها» مراجعه کن تا نام فیلدهای content درست باشد.',
                'schema' => [
                    'type' => 'object',
                    'properties' => [
                        'parent_id' => ['type' => 'string', 'description' => 'شناسه‌ی کانتینر مقصد، از «فهرست عناصر موجود»'],
                        'widget_type' => ['type' => 'string', 'enum' => array_keys(PageTreeService::widgetDefaults())],
                        'content' => ['type' => 'object', 'description' => 'فیلدهای اولیه‌ی محتوا، مثلا {"text":"...","bgColor":"#001F3F","borderRadius":12} یا برای تصویر {"src":"https://..."}'],
                        'shadow' => self::shadowProperties('سایه‌ی دورِ همین ویجت جدید (اختیاری) — فقط اگر کاربر سایه خواسته؛ چون id ویجت جدید را نمی‌دانی، سایه را همین‌جا بده نه با set_shadow.'),
                    ],
                    'required' => ['parent_id', 'widget_type'],
                ],
            ],
            [
                'name' => 'set_shadow',
                'description' => 'سایه‌ی جعبه (box-shadow) دور یک کانتینر یا ویجت موجود را یک‌جا تنظیم و فعال می‌کند. '
                    . 'برای هر درخواست سایه این را صدا بزن، نه update_field روی style.shadow.*. '
                    . '«محو/ملایم/نرم» = intensity:"soft"، «معمولی» = "medium"، «پررنگ/تیره» = "strong". '
                    . 'برای سایه‌ی متنِ نوشته از این استفاده نکن (فیلد textShadow).',
                'schema' => [
                    'type' => 'object',
                    'properties' => ['node_id' => ['type' => 'string', 'description' => 'شناسه‌ی دقیق نود، از «فهرست عناصر موجود»']]
                        + self::shadowProperties('')['properties'],
                    'required' => ['node_id'],
                ],
            ],
        ];
    }

    /**
     * پارامترهای مشترک سایه برای set_shadow و add_widget. intensity یک پیش‌تنظیم
     * (blur/y/opacity) است تا مدل کوچک مجبور نباشد عددها را حدس بزند؛ هر عدد
     * صریح بر پیش‌تنظیم غلبه می‌کند.
     */
    public static function shadowProperties(string $description): array
    {
        return [
            'type' => 'object',
            'description' => $description,
            'properties' => [
                'color' => ['type' => 'string', 'description' => 'رنگ سایه: اسم فارسی از جدول رنگ‌ها (مثل بنفش) یا کد هگز. پیش‌فرض مشکی.'],
                'intensity' => ['type' => 'string', 'enum' => ['soft', 'medium', 'strong'], 'description' => 'soft=محو و ملایم، medium=معمولی (پیش‌فرض)، strong=پررنگ و جمع‌وجور'],
                'opacity' => ['type' => 'number', 'description' => 'شفافیت رنگ سایه بین 0 و 1 (اختیاری، بر intensity غلبه می‌کند)'],
                'blur' => ['type' => 'number', 'description' => 'میزان محوی بر حسب px (اختیاری)'],
                'x' => ['type' => 'number', 'description' => 'جابه‌جایی افقی px (اختیاری)'],
                'y' => ['type' => 'number', 'description' => 'جابه‌جایی عمودی px (اختیاری)'],
                'spread' => ['type' => 'number', 'description' => 'پخش‌شدگی px (اختیاری)'],
                'inset' => ['type' => 'boolean', 'description' => 'سایه‌ی داخلی (اختیاری)'],
                'enabled' => ['type' => 'boolean', 'description' => 'false یعنی سایه را بردار'],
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
        return 'تو دستیار ویرایش یک صفحه‌ساز بصری (شبیه المنتور) برای یک سایت فارسی هستی. '
            . 'کاربر با زبان فارسی محاوره‌ای درخواست می‌کند (مثلاً «دکمه رو سرمه‌ای کن با گوشه‌های گرد»). '
            . 'هر تغییر ظاهری واقعی باید حتماً از طریق ابزارهای update_field یا add_widget روی id های '
            . 'دقیقاً همانی که در «فهرست عناصر موجود» آمده انجام شود — هرگز id تازه نساز. '
            . 'رنگ‌ها را همیشه به‌صورت کد هگز بده (مثلاً سرمه‌ای=#001F3F، قرمز=#DC2626، سبز=#16A34A). '
            . 'اگر ویجتی از همان نوعِ مدنظر کاربر (دکمه/عنوان/تصویر/…) در فهرست هست، همان را با update_field ویرایش کن و ویجت جدید نساز. '
            . 'اگر عنصر مدنظر کاربر از قبل در فهرست نبود، با add_widget یک ویجت جدید بساز. '
            . 'اگر درخواست مبهم بود منطقی‌ترین برداشت را اعمال کن. در پایان یک خلاصه‌ی کوتاه و فارسی '
            . 'از دقیقاً چه کاری انجام دادی بنویس، بدون تکرار جزئیات فنی. '
            . 'فقط فیلدهایی را ست کن که کاربر صریحاً خواسته؛ رنگ، متن یا فیلد دیگری را از خودت اضافه نکن (مثلاً اگر رنگ متن نگفته، رنگ متن نده). '
            . 'برای فاصله/انحنا/ضخامتی که برای «همه‌ی سمت‌ها» گفته شده از مسیرهای .all استفاده کن (مثل advanced.padding.all). '
            . 'هر درخواست سایه (دور دکمه/کانتینر/تصویر…) را فقط با set_shadow انجام بده (یا برای ویجتِ تازه، پارامتر shadow در add_widget)؛ '
            . 'سایه‌ی «محو/ملایم» یعنی intensity="soft". '
            . 'در خلاصه‌ی پایانی فقط چیزهایی را بگو که واقعاً با ابزار انجام شد؛ چیزی که ابزار برایش صدا نزدی را ادعا نکن. '
            . "\n\n" . self::colorTable()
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

    /**
     * دقیقاً از همان WIDGET_DEFAULTS که PageTreeService با آن اعتبارسنجی
     * می‌کند ساخته می‌شود — یعنی این راهنما هیچ‌وقت با مسیرهای واقعاً
     * پذیرفته‌شده از هم جدا (drift) نمی‌شود. هدف: مدل‌های کوچک‌تر بدون
     * حدس‌زدن، دقیقاً بدانند برای هر نوع ویجت کدام مسیر واقعی است —
     * مثلاً رنگ دکمه در content.bgColor است، نه style.background.color
     * (که فقط برای کانتینر/عمومی معناداره).
     */
    public static function fieldPathGuide(): string
    {
        $lines = ['راهنمای دقیق مسیر فیلدها — دقیقاً از همین مسیرها استفاده کن، مسیر تازه اختراع نکن:'];

        $lines[] = 'فیلدهای اختصاصی هر ویجت (content.*) در بخش «فیلدهای مرتبط» پیام کاربر آمده؛ برای فیلد دیگر یا ویجت دیگر get_widget_fields را صدا بزن.';

        $lines[] = 'برای هر کانتینر یا ویجتی (فارغ از نوعش) این مسیرهای عمومی هم معتبرند: '
            . 'style.background.color، style.border.color، style.border.width.top (و right/bottom/left)، '
            . 'style.border.radius.tl (و tr/br/bl). سایه‌ی جعبه را فقط با set_shadow بده، نه با style.shadow.*.';

        $lines[] = 'فاصله داخلی/بیرونی: برای «ویجت» مسیرهای style.padding.top و style.margin.top (و right/bottom/left) است؛ '
            . 'اما برای «کانتینر» مسیر درست advanced.padding.top و advanced.margin.top (و right/bottom/left) است — '
            . 'style.padding روی کانتینر بی‌اثر است.';

        $lines[] = 'فقط برای کانتینرها (نه ویجت‌ها): layout.width.value، layout.gap.row، layout.gap.col، '
            . 'layout.direction، layout.justify، layout.align.';

        $lines[] = '⚠️ نکته‌ی مهم: برای ویجت «دکمه»، رنگ پس‌زمینه content.bgColor و رنگ متن content.textColor است '
            . '— نه style.background.color. برای «عنوان»/«متن» هم رنگ متن content.color است، نه یک مسیر style.';

        $lines[] = '⚠️ برای «تصویر»: اگر کاربر خواست یک تصویر اضافه شود، حتماً از add_widget با widget_type="image" '
            . 'استفاده کن (نه heading/text). اگر کاربر آدرس واقعی تصویر را نداد، به‌جای حدس‌زدن یا نوشتن یک '
            . 'لینک/مارک‌داون ساختگی، هیچ ابزاری صدا نزن و در خلاصه‌ی پایانی از او آدرس واقعی عکس را بخواه.';

        return implode("\n", $lines);
    }

    public static function fewShotExamples(): string
    {
        return "مثال‌های درست فراخوانی ابزار:\n"
            . '- برای عوض‌کردن رنگ پس‌زمینه‌ی یک دکمه با id مثلاً "w_123": '
            . 'update_field(node_id="w_123", field_path="content.bgColor", value="#001F3F")' . "\n"
            . '- برای گرد کردن گوشه‌های همان دکمه: '
            . 'update_field(node_id="w_123", field_path="content.borderRadius", value=24)' . "\n"
            . '- برای ساختن یک دکمه‌ی جدید سرمه‌ای و گرد داخل کانتینری با id مثلاً "c_456": '
            . 'add_widget(parent_id="c_456", widget_type="button", content={"text":"تماس با ما","bgColor":"#001F3F","borderRadius":24})' . "\n"
            . '- درخواست «یک دکمه بذار صورتی با گوشه گرد و موس اور بشه نارنجی» (کانتینر c_456) — صورتی=#EC4899 و نارنجی=#F97316، '
            . 'متن دکمه ذکر نشده پس text را نده: '
            . 'add_widget(parent_id="c_456", widget_type="button", content={"bgColor":"#EC4899","borderRadius":24,"bgColorHover":"#F97316"})' . "\n"
            . '- درخواست «دکمه رو موس اور کن قرمز» روی دکمه‌ی موجود w_123: '
            . 'update_field(node_id="w_123", field_path="content.bgColorHover", value="#DC2626")' . "\n"
            . '- «لینک دکمه رو نوفالو کن» روی دکمه‌ی w_123 (لینکش را عوض نکن): '
            . 'update_field(node_id="w_123", field_path="content.nofollow", value=true)' . "\n"
            . '- «متن دکمه رو کج کن» یعنی استایل حروف، نه محتوای متن: update_field(node_id="w_123", field_path="content.fontStyle", value="italic")' . "\n"
            . '- «لینک دکمه تو صفحه جدید باز بشه» یعنی فقط نحوه‌ی باز شدن، آدرس را تغییر نده: update_field(node_id="w_123", field_path="content.target", value="_blank")' . "\n"
            . '- «متن جایگزین تصویر رو بذار لوگو» وقتی ویجت [image] با id مثلاً "w_9" هست (ویجت متن نساز): '
            . 'update_field(node_id="w_9", field_path="content.alt", value="لوگو")' . "\n"
            . '- «تصویر رو به /shop لینک بده» روی w_9: update_field(node_id="w_9", field_path="content.linkTo", value="custom") سپس '
            . 'update_field(node_id="w_9", field_path="content.link", value="/shop")' . "\n"
            . '- «یک دکمه با ردیوس ۵ آبی آسمانی با سایه‌ی محو بنفش» (کانتینر c_456) — آبی آسمانی=#87CEEB، بنفش=#7C3AED: '
            . 'add_widget(parent_id="c_456", widget_type="button", content={"bgColor":"#87CEEB","borderRadius":5}, shadow={"color":"#7C3AED","intensity":"soft"})' . "\n"
            . '- «دور دکمه‌ی w_123 سایه‌ی سبز پررنگ بنداز»: set_shadow(node_id="w_123", color="#16A34A", intensity="strong")' . "\n"
            . '- «سایه‌ی دکمه رو بردار» روی w_123: set_shadow(node_id="w_123", enabled=false)' . "\n"
            . '- «زیر تصویر بنویس عکس محصول» روی w_9: update_field(node_id="w_9", field_path="content.captionSource", value="custom") سپس '
            . 'update_field(node_id="w_9", field_path="content.caption", value="عکس محصول")';
    }
}
