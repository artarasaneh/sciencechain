<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * بیرون کشیدن تصاویر base64 (`data:image/...;base64,…`) از دیتابیس — ۲۰۲۶-۱۲-۰۳.
 *
 * ── چرا ─────────────────────────────────────────────────────────────────────
 * تا ۲۰۲۶-۱۲-۰۳ هر شش فرم Jodit با `insertImageAsBase64URI: true` ساخته می‌شدند و
 * تصویر داخل متن را به‌شکل data-URI در خودِ ستون محتوا می‌نشاندند (آن باگ همان روز
 * رفع شد). همین الگو در بخش‌های قدیمیِ کاستومایزر هم بود (لوگوی سربرگ، تصویر
 * نوارها) که بعداً به آپلود واقعی تبدیل شدند. ولی داده‌ی قدیمی با رفع باگ عوض
 * نمی‌شود: تصویرِ data-URI هیچ آدرس قابل‌ایندکسی ندارد، کش نمی‌شود، و
 * `App\Support\ContentImages` عمداً به `data:` دست نمی‌زند ⇒ هیچ‌وقت
 * `width/height/srcset/loading` نمی‌گیرد. این دستور همان داده‌ی جامانده را
 * به فایل واقعی روی دیسک `public` تبدیل می‌کند و src را جایگزین می‌کند.
 *
 * ── قواعد ایمنی ─────────────────────────────────────────────────────────────
 * - پیش‌فرض **فقط گزارش** (dry-run)؛ نوشتن فقط با `--write`.
 * - فقط چیزی جایگزین می‌شود که واقعاً تصویر باشد: بایت‌ها با
 *   `getimagesizefromstring` بررسی می‌شوند و **پسوند از همان‌جا** گرفته می‌شود،
 *   نه از mime اعلام‌شده در خود data-URI (که می‌تواند دروغ باشد).
 * - تصویر ریز (پیش‌فرض زیر ۱KB) دست نمی‌خورد: معمولاً اسپیسر ۱×۱، آیکون یا
 *   placeholder است و تبدیلش به یک درخواست HTTP اضافه، ضرر خالص است.
 * - SVG عمداً رد می‌شود (`getimagesizefromstring` قبولش نمی‌کند): inline-SVG
 *   اغلب آگاهانه است و فایل‌شدنش هم ابعاد/`srcset` به آن نمی‌دهد.
 * - نام فایل از `sha1` بایت‌هاست ⇒ یک تصویر تکراری در چند ردیف فقط **یک** فایل
 *   می‌سازد، و اجرای دوباره‌ی دستور هیچ فایل جدیدی نمی‌سازد (idempotent).
 *
 * ⚠️ ستون‌های JSON (مثل `pages.config` کاستومایزر/آرت‌منتور) اسلش را فرار می‌دهند
 * (`data:image\/png;base64,…` و خودِ payload هم `\/` دارد)، پس هر دو شکل پیدا و
 * **در همان شکل** جایگزین می‌شوند، وگرنه JSON ردیف خراب می‌شد.
 *
 * آدرس جایگزین عمداً **نسبی** است (`/storage/uploads/…`) نه کامل — همان دلیل
 * `RelocateLegacyImages`: آدرس مطلق با تفاوت http/https و تغییر دامنه می‌شکند.
 */
class ExtractInlineImages extends Command
{
    protected $signature = 'artacms:extract-inline-images
        {--folder=content : پوشه‌ی مقصد داخل uploads/ روی دیسک public}
        {--min-bytes=1024 : تصویر کوچک‌تر از این (بایت، بعد از decode) دست‌نخورده می‌ماند}
        {--write : واقعاً فایل بساز و در دیتابیس بنویس (بدون این فقط گزارش می‌دهد)}';

    protected $description = 'تصاویر base64 جامانده در محتوا/تنظیمات را به فایل واقعی تبدیل می‌کند (پیش‌فرض: فقط گزارش)';

    /**
     * ستون‌هایی که ممکن است HTML یا JSON با تصویر درون‌خطی داشته باشند.
     * هرکدام که روی این نصب نباشد بی‌صدا رد می‌شود (ماژول غیرفعال/نصب‌نشده).
     */
    private const COLUMNS = [
        ['posts', 'content'],
        ['posts', 'excerpt'],
        ['posts', 'builder_data'],
        ['pages', 'content'],
        ['pages', 'config'],
        ['page_elements', 'content'],
        ['page_elements', 'settings'],
        ['widgets', 'content'],
        ['widgets', 'settings'],
        ['settings', 'value'],
        ['categories', 'description'],
        ['tags', 'description'],
        ['products', 'description'],
        ['products', 'short_description'],
        ['product_categories', 'description'],
        ['product_variations', 'description'],
        ['projects', 'content'],
        ['projects', 'excerpt'],
        ['project_categories', 'description'],
        ['team_members', 'content'],
        ['team_members', 'description'],
        ['slides', 'description'],
        ['slideshow_settings', 'value'],
        ['vendors', 'description'],
        ['translation_strings', 'value'],
    ];

    /**
     * data-URI تصویر، در هر دو شکل عادی و فرار‌داده‌ی JSON.
     *
     * 🐛 ۲۰۲۶-۱۲-۰۳: نسخه‌ی اول payload را `((?:[A-Za-z0-9+/=]|\\/|\s)+)` نوشته بود —
     * یعنی یک alternation داخل یک تکرار. روی ردیف واقعی ۲۵۹KB این الگو PCRE را با
     * «JIT stack limit exhausted» می‌انداخت و `preg_match_all` **بی‌صدا false**
     * برمی‌گرداند ⇒ دستور گزارش می‌داد «صفر تصویر» در حالی که سه ردیف داشتند.
     * حالا یک کلاس کاراکتری تکی با کمیت‌سنج possessive (`++`) است: بدون backtracking،
     * بدون JIT stack.
     *
     * بک‌اسلش داخل کلاس هست چون ستون JSON اسلش را فرار می‌دهد (`\/`). عوارضش این است
     * که اگر بلافاصله بعد از payload یک `\"` بیاید، آن بک‌اسلش هم بلعیده می‌شود —
     * برای همین هر تطبیق با `trimRaw()` از بک‌اسلش/فاصله‌ی انتهایی پاک می‌شود.
     */
    private const DATA_URI = '#data:image(?:/|\\\\/)[a-z0-9.+-]+;base64,[A-Za-z0-9+/=\s\\\\]++#i';

    /** پسوند استاندارد از ثابت IMAGETYPE_* که getimagesizefromstring می‌دهد. */
    private const EXTENSIONS = [
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_PNG => 'png',
        IMAGETYPE_GIF => 'gif',
        IMAGETYPE_WEBP => 'webp',
        IMAGETYPE_BMP => 'bmp',
    ];

    public function handle(): int
    {
        $folder = trim((string) $this->option('folder'), '/');
        $minBytes = max(0, (int) $this->option('min-bytes'));
        $write = (bool) $this->option('write');

        if ($folder === '' || ! preg_match('/^[a-z0-9_-]+$/', $folder)) {
            $this->error('نام پوشه فقط می‌تواند شامل حروف کوچک، اعداد، - و _ باشد.');

            return self::FAILURE;
        }

        $this->info($write ? 'حالت نوشتن — فایل ساخته و دیتابیس به‌روز می‌شود.' : 'حالت گزارش (dry-run) — هیچ فایلی ساخته و هیچ ردیفی عوض نمی‌شود.');
        $this->line("  مقصد: /storage/uploads/{$folder}/…    حداقل حجم: {$minBytes} بایت");
        $this->newLine();

        $created = $reused = $skipped = $rows = 0;
        $bytesFreed = 0;
        $skipReasons = [];

        foreach (self::COLUMNS as [$table, $column]) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $column)) {
                continue;
            }

            $matches = DB::table($table)
                ->where($column, 'like', '%data:image%')
                ->get(['id', $column]);

            foreach ($matches as $row) {
                $original = (string) $row->{$column};
                $updated = $original;
                $hits = 0;

                foreach ($this->uniqueDataUris($original) as $raw) {
                    $binary = $this->decode($raw);

                    if ($binary === null) {
                        $skipped++;
                        $skipReasons['base64 نامعتبر'] = ($skipReasons['base64 نامعتبر'] ?? 0) + 1;

                        continue;
                    }

                    $ext = $this->extensionOf($binary);
                    if ($ext === null) {
                        $skipped++;
                        $skipReasons['تصویر بیت‌مپی نیست (مثلاً SVG)'] = ($skipReasons['تصویر بیت‌مپی نیست (مثلاً SVG)'] ?? 0) + 1;

                        continue;
                    }

                    if (strlen($binary) < $minBytes) {
                        $skipped++;
                        $skipReasons['کوچک‌تر از حداقل حجم'] = ($skipReasons['کوچک‌تر از حداقل حجم'] ?? 0) + 1;

                        continue;
                    }

                    $target = 'uploads/' . $folder . '/inline-' . substr(sha1($binary), 0, 16) . '.' . $ext;

                    if (Storage::disk('public')->exists($target)) {
                        $reused++;
                    } else {
                        $created++;
                        if ($write) {
                            Storage::disk('public')->put($target, $binary);
                        }
                    }

                    // در همان شکلی که پیدا شد جایگزین می‌شود (عادی یا فرار‌داده‌ی JSON)
                    $url = '/storage/' . $target;
                    $replacement = str_contains($raw, '\\/') ? str_replace('/', '\\/', $url) : $url;

                    $bytesFreed += (strlen($raw) - strlen($replacement)) * substr_count($updated, $raw);
                    $updated = str_replace($raw, $replacement, $updated);
                    $hits++;
                }

                if ($hits === 0 || $updated === $original) {
                    continue;
                }

                $rows++;
                if ($write) {
                    DB::table($table)->where('id', $row->id)->update([$column => $updated]);
                }
                $this->line(sprintf(
                    '  %s %s#%d — %d تصویر، %s کمتر',
                    $write ? '✓' : '•',
                    "{$table}.{$column}",
                    $row->id,
                    $hits,
                    $this->humanBytes(strlen($original) - strlen($updated))
                ));
            }
        }

        $this->newLine();
        $this->line('  فایل ' . ($write ? 'ساخته‌شده' : 'قابل‌ساخت') . ": {$created}");
        $this->line("  فایل تکراری (از قبل روی دیسک بود): {$reused}");
        $this->line("  رد شده: {$skipped}");
        foreach ($skipReasons as $reason => $count) {
            $this->line("    - {$reason}: {$count}");
        }
        $this->line('  ردیف ' . ($write ? 'به‌روزشده' : 'قابل‌به‌روزرسانی') . ": {$rows}");
        $this->line('  کاهش حجم دیتابیس: ' . $this->humanBytes($bytesFreed));

        if (! $write && $rows > 0) {
            $this->newLine();
            $this->info('  برای اعمال واقعی، همین دستور را با --write بزن.');
        }

        return self::SUCCESS;
    }

    /**
     * data-URIهای یکتای این متن (طولانی‌ترین اول، تا جایگزینی یکی پیشوندِ
     * دیگری را خراب نکند).
     *
     * @return array<int, string>
     */
    private function uniqueDataUris(string $text): array
    {
        if (preg_match_all(self::DATA_URI, $text, $m) === false) {
            // هرگز نباید پیش بیاید (الگو possessive است)، ولی سکوت در برابر خطای PCRE
            // دقیقاً همان باگی بود که نسخه‌ی اول را بی‌اثر کرد — پس بلند فریاد بزن.
            throw new \RuntimeException('PCRE خطا داد: ' . preg_last_error_msg());
        }

        $out = [];
        foreach ($m[0] ?? [] as $raw) {
            $trimmed = $this->trimRaw($raw);
            if ($trimmed !== '') {
                $out[$trimmed] = true;
            }
        }

        $out = array_keys($out);
        usort($out, static fn (string $a, string $b): int => strlen($b) <=> strlen($a));

        return $out;
    }

    /**
     * بک‌اسلش/فاصله‌ی انتهایی را می‌برد: کلاس کاراکتری الگو بک‌اسلش را قبول می‌کند
     * (برای `\/` ستون‌های JSON)، پس یک `\` از `\"` بعد از payload هم تطبیق می‌خورد.
     */
    private function trimRaw(string $raw): string
    {
        return rtrim($raw, "\\ \t\r\n");
    }

    /** بایت‌های تصویر، یا null اگر payload واقعاً base64 معتبر نباشد. */
    private function decode(string $dataUri): ?string
    {
        $payload = substr($dataUri, strpos($dataUri, 'base64,') + 7);
        // `\/` فرار‌داده‌ی JSON و هر فاصله/خط جدیدِ وسط payload
        $payload = preg_replace('/\s+/', '', str_replace('\\/', '/', $payload));

        $binary = base64_decode((string) $payload, true);

        return ($binary === false || $binary === '') ? null : $binary;
    }

    /** پسوند واقعی بر اساس بایت‌ها (نه mime اعلام‌شده)، یا null اگر تصویر نیست. */
    private function extensionOf(string $binary): ?string
    {
        $info = @getimagesizefromstring($binary);

        return ($info === false) ? null : (self::EXTENSIONS[$info[2]] ?? null);
    }

    private function humanBytes(int $bytes): string
    {
        if ($bytes < 1024) {
            return "{$bytes} B";
        }
        if ($bytes < 1_048_576) {
            return round($bytes / 1024, 1) . ' KB';
        }

        return round($bytes / 1_048_576, 1) . ' MB';
    }
}
