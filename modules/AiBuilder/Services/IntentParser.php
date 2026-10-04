<?php

namespace Modules\AiBuilder\Services;

/**
 * تحلیل‌گر قطعی (بدون مدل) جمله‌های ساده‌ی فارسی درباره‌ی «دکمه».
 *
 * اصل طراحی: «یا کل جمله را دقیق می‌فهمم، یا هیچ‌چیز را». پس از برداشتن همه‌ی
 * عبارت‌های شناخته‌شده (رنگ، ردیوس، سایه، هاور…)، اگر حتی یک کلمه‌ی ناشناس
 * بماند، parse() مقدار null برمی‌گرداند و کار به مدل می‌رسد. هرگز جمله‌ی نیمه‌فهمیده
 * اعمال نمی‌شود؛ چون یک تغییر اشتباه بی‌صدا بدتر از یک تغییر کند است.
 *
 * فقط ویجت «دکمه» پوشش داده شده؛ برای گسترش، جدول BUTTON_FIELDS را کپی کن.
 */
class IntentParser
{
    /** کلمه‌های بی‌اثر که اگر تنها چیز باقی‌مانده باشند، جمله فهمیده‌شده حساب می‌شود. */
    private const FILLERS = [
        'یک', 'یه', 'دکمه', 'ای', 'بساز', 'بذار', 'بزار', 'بنداز', 'بزن', 'بکن', 'کن', 'کنید', 'اضافه', 'درست', 'ایجاد',
        'بشه', 'باشه', 'بشود', 'باشد', 'شه', 'رو', 'را', 'با', 'و', 'دور', 'دورش', 'دورشو', 'هم', 'که', 'به',
        'رنگ', 'رنگش', 'پس', 'زمینه', 'بک', 'گراند', 'لطفا', 'ی', 'ه', 'ش', 'اش', 'یش',
    ];

    private const INTENSITY_WORDS = [
        'محو' => 'soft', 'ملایم' => 'soft', 'نرم' => 'soft', 'خفیف' => 'soft', 'کمرنگ' => 'soft',
        'پررنگ' => 'strong', 'تیره' => 'strong', 'معمولی' => 'medium',
    ];

    private const NUMBER_WORDS = [
        'صفر' => 0, 'یک' => 1, 'دو' => 2, 'سه' => 3, 'چهار' => 4, 'پنج' => 5, 'شش' => 6, 'هفت' => 7, 'هشت' => 8,
        'نه' => 9, 'ده' => 10, 'پانزده' => 15, 'بیست' => 20, 'سی' => 30, 'چهل' => 40, 'پنجاه' => 50,
    ];

    /** اسم هر نوع عنصر در جمله (برای انتخاب قانون‌ها و هدف). */
    private const TYPE_NOUNS = [
        'button' => ['دکمه'],
        'heading' => ['عنوان', 'تیتر'],
        'container' => ['کانتینر'],
    ];

    /** رنگِ تنها در جمله برای هر نوع، به کدام فیلد می‌رود (دکمه جداگانه مدیریت می‌شود). */
    private const MAIN_COLOR = [
        'heading' => 'content.color',
        'container' => 'style.background.color',
    ];

    /** کلمه‌های بی‌اثر مخصوص هر نوع، علاوه بر FILLERS. */
    private const EXTRA_FILLERS = [
        'heading' => ['عنوان', 'تیتر', 'تگ'],
        'container' => ['کانتینر', 'پشت', 'چیدمان', 'المان', 'المانها', 'آیتم', 'آیتمها', 'ها', 'های', 'چیده', 'باشن', 'بشن'],
    ];

    public static function enabled(): bool
    {
        return filter_var(function_exists('env') ? env('AI_BUILDER_PARSER', true) : true, FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * اگر جمله کاملاً فهمیده شد، تغییرات را روی یک کپی اعمال می‌کند و نتیجه‌ی هم‌شکل
     * با OllamaAgentService::run() را برمی‌گرداند؛ وگرنه null (یعنی: برو سراغ مدل).
     *
     * @return array{containers: array, changes: string[], note: string, via: string}|null
     */
    public static function tryRun(string $prompt, array $containers): ?array
    {
        if (!self::enabled() || ($plan = self::parse($prompt, $containers)) === null) {
            return null;
        }

        $work = $containers;
        $changes = [];
        $outcomes = [];
        $targetId = $plan['target'];

        if ($plan['mode'] === 'create') {
            $content = [];
            foreach ($plan['fields'] as $path => $value) {
                $content[substr($path, strlen('content.'))] = $value;
            }
            $r = PageTreeService::addWidget($work, $plan['parent'], 'button', $content);
            if (!$r['ok']) {
                return null;
            }
            $targetId = $r['new_id'];
            $changes[] = "یک ویجت «button» جدید (id={$targetId}) اضافه شد.";
            $outcomes[] = ['ok' => true, 'description' => end($changes)];
        } else {
            foreach ($plan['fields'] as $path => $value) {
                $r = PageTreeService::setField($work, $targetId, $path, $value);
                if (!$r['ok']) {
                    return null; // هر خطا یعنی پارسر اشتباه فهمیده؛ به مدل بسپار.
                }
                // عددی که setField بی‌صدا به حد مجاز برش داده (مثلاً ۹۹۹ → ۵۰۰) یعنی خواسته‌ی کاربر اجرا نشد.
                if (is_numeric($value) && is_numeric($r['value'] ?? null) && $r['value'] != $value) {
                    return null;
                }
                $changes[] = "فیلد «{$path}» روی عنصر {$targetId} به «" . (is_scalar($r['value'] ?? $value) ? ($r['value'] ?? $value) : json_encode($value)) . '» تغییر کرد.';
                $outcomes[] = ['ok' => true, 'description' => end($changes)];
            }
        }

        if ($plan['shadow'] !== null) {
            $r = PageTreeService::setShadow($work, $targetId, $plan['shadow']);
            if (!$r['ok']) {
                return null;
            }
            $s = $r['value'];
            $changes[] = "سایه‌ی عنصر {$targetId} تنظیم شد: x={$s['x']}، y={$s['y']}، blur={$s['blur']}، رنگ={$s['color']}";
            $outcomes[] = ['ok' => true, 'description' => end($changes)];
        }

        return [
            'containers' => $work,
            'changes' => $changes,
            'note' => ToolExecutor::summarize($outcomes, ''),
            'via' => 'parser',
        ];
    }

    /**
     * @return array{mode: string, target: ?string, parent: ?string, fields: array<string,mixed>, shadow: ?array}|null
     */
    public static function parse(string $prompt, array $containers): ?array
    {
        // دو مقدار تحت‌اللفظیِ امن (مسیر نسبی لینک و شناسه‌ی لاتین) را قبل از ردِ کلیِ اسلش/لاتین بیرون می‌کشیم.
        $literals = [];
        $prompt = self::extractLiterals($prompt, $literals);

        // متن داخل گیومه/آدرس/ایمیل را فقط مدل درست می‌فهمد.
        if (preg_match('/[«»"“”\'\/@]|https?:|www\./u', $prompt)) {
            return null;
        }
        $t = self::normalize($prompt);
        $prompt0 = $t;
        // دقیقاً یک نوع عنصر باید نامبرده شده باشد؛ «عنوان دکمه» (دو نوع) مبهم است و به مدل می‌رود.
        $types = [];
        foreach (self::TYPE_NOUNS as $type => $nouns) {
            if (preg_match('/(?<!\p{L})(?:' . implode('|', $nouns) . ')(?!\p{L})/u', $t)) {
                $types[] = $type;
            }
        }
        if (count($types) !== 1) {
            return null;
        }
        if ($types[0] !== 'button') {
            return $literals ? null : self::parseOther($t, $types[0], $containers);
        }

        $color = self::colorRegex();
        $fields = $literals;
        $shadow = null;
        $hasHover = false;

        // ۱) سایه — اول برداشته می‌شود تا رنگش با رنگ پس‌زمینه قاطی نشود.
        $adj = implode('|', array_map('preg_quote', array_keys(self::INTENSITY_WORDS)));
        $shadowRe = "/(?<!\\p{L})سایه(?:\\s+(?:{$color}|{$adj}|رنگ|ای|به))*(?!\\p{L})/u";
        if (preg_match_all($shadowRe, $t, $m) > 1) {
            return null;
        }
        if (preg_match($shadowRe, $t, $m)) {
            $clause = $m[0];
            $t = str_replace($clause, ' ', $t);
            $colors = self::findColors($clause);
            // «سایه دکمه قرمز»: رنگ بعد از سایه (با یکی-دو کلمه‌ی میانی) مبهم است — سایه یا پس‌زمینه؟
            if (!$colors && preg_match("/(?<!\\p{L})سایه(?:\\s+(?:دکمه|رو|را|ی|ه|ش))*\\s+{$color}/u", $prompt0)) {
                return null;
            }
            $clause = self::stripColors($clause);
            $found = [];
            foreach (self::INTENSITY_WORDS as $w => $level) {
                if (preg_match('/(?<!\p{L})' . preg_quote($w, '/') . '(?!\p{L})/u', $clause)) {
                    $found[$level] = true;
                }
            }
            if (count($colors) > 1 || count($found) > 1) {
                return null;
            }
            $shadow = ['intensity' => array_key_first($found) ?? 'medium'];
            if ($colors) {
                $shadow['color'] = $colors[0];
            }
        }

        // ۲) رنگ هاور دکمه: «موس اور بشه نارنجی».
        $hoverRe = "/(?<!\\p{L})(?:موس|ماوس)\\s*اور(?:\\s+(?:بشه|بشود|که|رنگش|رنگ|باشه|کن|بکن|بزن))*\\s+({$color})(?:\\s+(?:بشه|باشه|کن))?(?!\\p{L})/u";
        if (preg_match($hoverRe, $t, $m)) {
            // «نوشته/متن موس اور قرمز» یعنی هاورِ رنگ متن، نه پس‌زمینه — مبهم است.
            if (preg_match('/(?<!\p{L})(نوشته|متن|فونت|حروف|سایه)(?!\p{L})/u', $prompt)) {
                return null;
            }
            $fields['content.bgColorHover'] = self::hex($m[1]);
            $hasHover = true;
            $t = str_replace($m[0], ' ', $t);
        }

        // ۳) رنگ متن دکمه: «رنگ نوشته‌اش سفید».
        $textRe = "/(?<!\\p{L})(?:رنگ\\s+)?(?:نوشته|متن|فونت)(?:\\s*(?:اش|ش|ی))?(?:\\s+(?:روی|دکمه|رو|را|رنگ|باشه|بشه|کن|بکن))*\\s+({$color})(?:\\s+(?:بشه|باشه|کن))?(?!\\p{L})/u";
        if (preg_match($textRe, $t, $m)) {
            $fields['content.textColor'] = self::hex($m[1]);
            $t = str_replace($m[0], ' ', $t);
        }

        // ۴) ردیوس/گوشه با عدد صریح.
        $words = implode('|', array_keys(self::NUMBER_WORDS));
        $radiusRe = "/(?<!\\p{L})(?:ردیوس|رادیوس|رادیس|گوشه|انحنا)(?:\\s*(?:ها|های|ی|هاش|هایش|اش|ش|گرد|دکمه|حاشیه))*(?:\\s+(?:رو|را|به|بکن|کن|بذار|بزار|بشه|باشه|برابر))*\\s*(\\d{1,3}|{$words})(?:\\s*(?:پیکسل|px|پیکسلی))?(?!\\p{L})/u";
        if (preg_match_all($radiusRe, $t, $m) > 1) {
            return null;
        }
        if (preg_match($radiusRe, $t, $m)) {
            $n = ctype_digit($m[1]) ? (int) $m[1] : self::NUMBER_WORDS[$m[1]];
            if ($n > 100) {
                return null;
            }
            $fields['content.borderRadius'] = $n;
            $t = str_replace($m[0], ' ', $t);
        }

        // ۴ب) استایل نوشته‌ی دکمه: بولد، کج، خط‌زیر، اندازه‌ی فونت.
        if (!self::consumeRules($t, self::rules('button'), $fields)) {
            return null;
        }

        // ۵) هر رنگِ باقی‌مانده = رنگ پس‌زمینه‌ی دکمه (دقیقاً یکی).
        $rest = self::findColors($t);
        if (count($rest) > 1) {
            return null;
        }
        if ($rest) {
            $fields['content.bgColor'] = $rest[0];
            $t = self::stripColors($t);
        }

        // «گرادیان آبی» به رنگ‌های گرادیان نیاز دارد که پارسر نمی‌سازد؛ مدل/کاربر باید جزئیاتش را بدهند.
        if (($fields['content.bgType'] ?? '') === 'gradient' && (isset($fields['content.bgColor']) || isset($fields['content.bgColorHover']))) {
            return null;
        }

        // ۶) هر کلمه‌ی باقی‌مانده باید بی‌اثر باشد؛ وگرنه جمله را کامل نفهمیده‌ایم.
        $left = array_values(array_filter(preg_split('/\s+/u', trim($t)) ?: []));
        foreach ($left as $w) {
            if (!in_array($w, self::FILLERS, true)) {
                return null;
            }
        }
        if (!$fields && $shadow === null) {
            return null;
        }

        // ۷) هدف: ساخت دکمه‌ی جدید یا ویرایش تنها دکمه‌ی موجود.
        $create = (bool) preg_match('/(?<!\p{L})(?:یک|یه)\s+دکمه|دکمه\s*(?:ای)?\s*(?:جدید\s*)?(?:بساز|اضافه|درست|ایجاد|بذار|بزار)|(?<!\p{L})(?:بساز|ایجاد\s+کن|درست\s+کن|اضافه\s+کن)/u', self::normalize($prompt));
        if ($create) {
            $roots = array_values(array_filter($containers, fn ($n) => ($n['type'] ?? 'container') === 'container'));
            if (count($roots) !== 1) {
                return null;
            }
            return ['mode' => 'create', 'target' => null, 'parent' => $roots[0]['id'] ?? null, 'fields' => $fields, 'shadow' => $shadow];
        }

        $buttons = self::collectWidgets($containers, 'button');
        if (count($buttons) !== 1) {
            return null;
        }
        return ['mode' => 'edit', 'target' => $buttons[0], 'parent' => null, 'fields' => $fields, 'shadow' => $shadow];
    }

    /**
     * قانون‌های عبارت‌محور هر نوع: [regex, fn(match): [path => value]].
     * هر قانون فقط وقتی کل عبارتش (نه یک کلمه‌ی تنها) پیدا شود فعال می‌شود.
     */
    private static function rules(string $type): array
    {
        $w = implode('|', array_keys(self::NUMBER_WORDS));
        $num = "(\\d{1,3}|{$w})";
        $px = '(?:\\s*(?:پیکسل|px))?';
        $verb = '(?:\\s+(?:رو|را|به|بکن|کن|بذار|بزار|بشه|باشه|برابر))*';
        $on = '(?:\\s+(?:کن|بشه|باشه|بکن|بشود))?';
        $of = '(?:(?:متن|نوشته|حروف)(?:\\s+ی)?(?:\\s+(?:دکمه|عنوان|تیتر))?(?:\\s+(?:رو|را))?\\s+)?';
        $n = fn (array $m) => ctype_digit($m[1]) ? (int) $m[1] : self::NUMBER_WORDS[$m[1]];

        $text = [
            ["/(?<!\\p{L}){$of}(?:بولد|ضخیم|کلفت(?:\\s*تر)?){$on}(?!\\p{L})/u", fn () => ['content.fontWeight' => 700]],
            ["/(?<!\\p{L}){$of}(?:کج|ایتالیک){$on}(?!\\p{L})/u", fn () => ['content.fontStyle' => 'italic']],
            ["/(?<!\\p{L})(?:زیر(?:ش)?(?:\\s+(?:عنوان|تیتر|دکمه|متن))?\\s+خط\\s+بکش|زیرخط){$on}(?!\\p{L})/u", fn () => ['content.textDecoration' => 'underline']],
            ["/(?<!\\p{L})(?:اندازه\\s+)?(?:فونت|متن|نوشته)(?:\\s+(?:دکمه|عنوان|تیتر))?{$verb}\\s*{$num}{$px}(?!\\p{L})/u", fn ($m) => ['content.fontSize' => $n($m)]],
        ];

        // «گرد» بدون عدد: مقدار پیش‌فرض ۱۶px (دکمه: content.borderRadius، کانتینر: style.border.radius.all).
        $roundRe = "/(?<!\\p{L})گوشه(?:\\s*(?:ها|های|ی|هاش|هایش|اش|ش))*(?:\\s+(?:دکمه|کانتینر))?(?:\\s+(?:رو|را))?\\s+گرد{$on}(?!\\p{L})/u";

        $buttonOnly = [
            ["/(?:(?<!\\p{L})لینک(?:\\s+دکمه)?(?:\\s+(?:رو|را))?\\s+)?(?<!\\p{L})(?:نو\\s*فالو|no\\s*follow){$on}(?!\\p{L})/u", fn () => ['content.nofollow' => true]],
            ["/(?:(?<!\\p{L})لینک(?:\\s+دکمه)?\\s+)?(?:(?:تو|توی|در)\\s+)?(?:تب|پنجره|صفحه)(?:\\s+ی)?\\s+جدید\\s+باز\\s*(?:بشه|شود|کن|بشن|شه)(?!\\p{L})/u", fn () => ['content.target' => '_blank']],
            ["/(?<!\\p{L})گرادیان(?:ی)?{$on}(?!\\p{L})/u", fn () => ['content.bgType' => 'gradient']],
            [$roundRe, fn () => ['content.borderRadius' => 16]],
        ];

        // حروف بزرگ: فقط وقتی صریح باشد («همه بزرگ» یا «آپرکیس»)؛ «حروف را بزرگ کن» تنها مبهم است (اندازه یا حالت حروف؟).
        $caps = '/آپرکیس|اپرکیس|uppercase|همه\\s+بزرگ/u';
        $text[] = ["/(?<!\\p{L})(?:حروف(?:\\s+(?:دکمه|عنوان|تیتر))?(?:\\s+(?:رو|را))?\\s+)?(?:همه\\s+)?بزرگ(?!\\s*تر)(?!\\p{L}){$on}(?:\\s+(?:بشن|باشن))?/u", fn () => ['content.textTransform' => 'uppercase'], $caps];
        $text[] = ["/(?<!\\p{L})(?:آپرکیس|اپرکیس|uppercase)(?!\\p{L})/u", fn () => ['content.textTransform' => 'uppercase']];

        return match ($type) {
            'button' => array_merge($text, $buttonOnly),
            'heading' => array_merge($text, [
                ["/(?<![\\p{L}\\d])h([1-6])(?![\\p{L}\\d])/u", fn ($m) => ['content.tag' => 'h' . $m[1]]],
                ["/(?<!\\p{L})وسط\\s*(?:بچین|چین){$on}(?!\\p{L})/u", fn () => ['content.align' => 'center']],
                ["/(?<!\\p{L})(?:(?:(?:بره|ببر)\\s+)?سمت\\s+راست|راست\\s*(?:بچین|چین))(?!\\p{L})/u", fn () => ['content.align' => 'right']],
                ["/(?<!\\p{L})(?:(?:(?:بره|ببر)\\s+)?سمت\\s+چپ|چپ\\s*(?:بچین|چین))(?!\\p{L})/u", fn () => ['content.align' => 'left']],
            ]),
            'container' => [
                ["/(?<!\\p{L})فاصله\\s+داخلی(?:\\s+کانتینر)?{$verb}\\s*{$num}{$px}(?!\\p{L})/u", fn ($m) => ['advanced.padding.all' => $n($m)]],
                ["/(?<!\\p{L})فاصله\\s+(?:بیرونی|خارجی)(?:\\s+کانتینر)?{$verb}\\s*{$num}{$px}(?!\\p{L})/u", fn ($m) => ['advanced.margin.all' => $n($m)]],
                ["/(?<!\\p{L})فاصله\\s+بین\\s+(?:آیتم|المان)(?:\\s*ها(?:ی)?)?(?:\\s+کانتینر)?{$verb}\\s*{$num}{$px}(?!\\p{L})/u", fn ($m) => ['layout.gap.all' => $n($m)]],
                [$roundRe, fn () => ['style.border.radius.all' => 16]],
                ["/(?<!\\p{L})(?:عمودی|ستونی|زیر\\s+هم)(?!\\p{L})/u", fn () => ['layout.direction' => 'column']],
                ["/(?<!\\p{L})(?:افقی|ردیفی|کنار\\s+هم)(?!\\p{L})/u", fn () => ['layout.direction' => 'row']],
            ],
            default => [],
        };
    }

    /**
     * قانون‌ها را روی متن اعمال و عبارت‌های منطبق را حذف می‌کند. دو قانون که یک فیلد را
     * با مقدار متفاوت بخواهند (تناقض) یعنی جمله را نفهمیده‌ایم → false.
     */
    private static function consumeRules(string &$t, array $rules, array &$fields): bool
    {
        foreach ($rules as $rule) {
            [$re, $fn] = $rule;
            if (isset($rule[2]) && !preg_match($rule[2], $t)) {
                continue;
            }
            if (!preg_match_all($re, $t, $ms, PREG_SET_ORDER)) {
                continue;
            }
            foreach ($ms as $m) {
                foreach ($fn($m) as $path => $val) {
                    if (array_key_exists($path, $fields) && $fields[$path] !== $val) {
                        return false;
                    }
                    $fields[$path] = $val;
                }
            }
            $t = preg_replace($re, ' ', $t);
        }
        return true;
    }

    /** ویرایش «عنوان» و «کانتینر»: فقط ویرایش تنها نمونه‌ی موجود، هرگز ساختن. */
    private static function parseOther(string $t, string $type, array $containers): ?array
    {
        if (preg_match('/(?<!\p{L})(?:بساز|اضافه|ایجاد|درست)(?!\p{L})/u', $t)) {
            return null;
        }
        $fields = [];
        if (!self::consumeRules($t, self::rules($type), $fields)) {
            return null;
        }
        $rest = self::findColors($t);
        if (count($rest) > 1) {
            return null;
        }
        if ($rest) {
            $fields[self::MAIN_COLOR[$type]] = $rest[0];
            $t = self::stripColors($t);
        }
        if (!$fields) {
            return null;
        }
        $allowed = array_merge(self::FILLERS, self::EXTRA_FILLERS[$type]);
        foreach (array_filter(preg_split('/\s+/u', trim($t)) ?: []) as $word) {
            if (!in_array($word, $allowed, true)) {
                return null;
            }
        }
        $ids = $type === 'container' ? self::collectContainers($containers) : self::collectWidgets($containers, $type);
        if (count($ids) !== 1) {
            return null;
        }
        return ['mode' => 'edit', 'target' => $ids[0], 'parent' => null, 'fields' => $fields, 'shadow' => null];
    }

    /** @return string[] */
    private static function collectContainers(array $nodes): array
    {
        $ids = [];
        foreach ($nodes as $n) {
            if (($n['type'] ?? 'container') === 'container') {
                $ids[] = $n['id'];
                if (!empty($n['children']) && is_array($n['children'])) {
                    $ids = array_merge($ids, self::collectContainers($n['children']));
                }
            }
        }
        return $ids;
    }

    /**
     * مسیر نسبی لینک («لینک دکمه رو به /contact بده») و شناسه‌ی لاتین («شناسه دکمه رو bt1 بذار») را
     * از جمله بیرون می‌کشد. فقط مسیر نسبی/لنگر پذیرفته می‌شود (نه http/javascript)، و شناسه
     * از متن اصلی گرفته می‌شود چون normalize() حروف را کوچک می‌کند.
     *
     * @param array<string,string> $out
     */
    private static function extractLiterals(string $prompt, array &$out): string
    {
        $link = '/(?<!\p{L})لینک(?:\s+دکمه)?(?:\s+(?:رو|را))?\s+(?:به\s+)?(\/(?!\/)[A-Za-z0-9_\-\/]*|#[A-Za-z0-9_\-]+)(?:\s+(?:بده|بزار|بذار|کن|بشه|باشه))?/u';
        if (preg_match_all($link, $prompt, $m) === 1) {
            $out['content.url'] = $m[1][0];
            $prompt = preg_replace_callback($link, fn ($x) => str_contains($x[0], 'دکمه') ? ' دکمه ' : ' ', $prompt);
        }
        $id = '/(?<!\p{L})(?:شناسه|آیدی|ایدی)(?:\s+(?:دکمه|css))?(?:\s+(?:رو|را))?\s+([A-Za-z][A-Za-z0-9_\-]{0,40})(?:\s+(?:بده|بزار|بذار|کن|بشه|باشه))?(?![\w\-])/u';
        if (preg_match_all($id, $prompt, $m) === 1) {
            $out['content.id'] = $m[1][0];
            $prompt = preg_replace_callback($id, fn ($x) => str_contains($x[0], 'دکمه') ? ' دکمه ' : ' ', $prompt);
        }
        return $prompt;
    }

    /** ارقام فارسی/عربی → لاتین، یکسان‌سازی ی/ک، حذف نیم‌فاصله و نشانه‌گذاری. */
    public static function normalize(string $s): string
    {
        $s = strtr($s, [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            'ي' => 'ی', 'ك' => 'ک', 'ـ' => '', "\u{200C}" => ' ', "\u{00A0}" => ' ',
        ]);
        $s = preg_replace('/[،,.؛;:!؟?()\[\]]+/u', ' ', $s);
        return trim(preg_replace('/\s+/u', ' ', mb_strtolower($s)));
    }

    /** الگوی یک اسم رنگ (طولانی‌ترین اول، با تحمل فاصله) برای جاسازی در regex. */
    private static function colorRegex(): string
    {
        static $re = null;
        if ($re === null) {
            $names = array_map(fn ($n) => self::normalize($n), array_keys(ToolSchema::COLORS));
            usort($names, fn ($a, $b) => mb_strlen($b) <=> mb_strlen($a));
            $parts = array_map(fn ($n) => implode('\s*', array_map(fn ($w) => preg_quote($w, '/'), explode(' ', $n))), $names);
            $re = '(?:' . implode('|', $parts) . ')';
        }
        return $re;
    }

    /** @return string[] هگزهای رنگ‌های موجود در متن، به ترتیب. */
    private static function findColors(string $t): array
    {
        $c = self::colorRegex();
        preg_match_all("/(?<!\\p{L})({$c})(?!\\p{L})/u", $t, $m);
        return array_map(fn ($name) => self::hex($name), $m[1]);
    }

    private static function stripColors(string $t): string
    {
        $c = self::colorRegex();
        return preg_replace("/(?<!\\p{L})(?:{$c})(?!\\p{L})/u", ' ', $t);
    }

    private static function hex(string $name): string
    {
        return ToolSchema::lookupColor($name) ?? $name;
    }

    /** @return string[] */
    private static function collectWidgets(array $nodes, string $type): array
    {
        $ids = [];
        foreach ($nodes as $n) {
            if (($n['type'] ?? '') === 'widget' && ($n['widget'] ?? '') === $type) {
                $ids[] = $n['id'];
            }
            if (!empty($n['children']) && is_array($n['children'])) {
                $ids = array_merge($ids, self::collectWidgets($n['children'], $type));
            }
        }
        return $ids;
    }
}
