<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * انتقال آدرس تصاویر بازمانده‌ی وردپرس (`/wp-content/uploads/…`) به دیسک `storage` — ۲۰۲۶-۱۱-۱۵.
 *
 * ── چرا ─────────────────────────────────────────────────────────────────────
 * خزش کامل ۱۰۰۶ آدرس سایت نشان داد ۵۰ تصویر بیرون از دیسک `storage` سرو می‌شوند
 * (۴۶ تا زیر `public/wp-content/uploads/` روی همان سرور). این‌ها نه `width`/`height`
 * می‌گیرند نه نسخه‌ی WebP، چون `App\Support\ImageAttrs` فقط دیسک `storage` را می‌شناسد.
 *
 * ── قاعده‌ی ایمنی ───────────────────────────────────────────────────────────
 * یک آدرس **فقط وقتی** بازنویسی می‌شود که فایل مقصدش همین الان روی دیسک باشد. پس
 * اگر هنوز فایل‌ها را کپی نکرده‌ای، هیچ آدرسی دست نمی‌خورد و سایت نمی‌شکند؛ می‌توانی
 * پوشه‌به‌پوشه کپی کنی و هر بار دستور را دوباره بزنی.
 *
 * پیش‌فرض **فقط گزارش** است (dry-run). نوشتن در دیتابیس فقط با `--write`.
 *
 * ⚠️ ستون‌های JSON (مثل `pages.config`) آدرس را با اسلش فرار‌داده ذخیره می‌کنند
 * (`https:\/\/…`)، پس هر دو شکل جایگزین می‌شوند.
 *
 * آدرس خروجی عمداً **نسبی** است (`/storage/…`) نه کامل: بخش بزرگی از باگ‌های تصویر
 * همین سایت از تفاوت http/https در آدرس‌های مطلق آمد.
 */
class RelocateLegacyImages extends Command
{
    protected $signature = 'artacms:relocate-legacy-images
        {--prefix=wp-legacy : پوشه‌ی مقصد داخل دیسک storage}
        {--source=wp-content/uploads : پوشه‌ی مبدأ (نسبت به ریشه‌ی سایت)}
        {--write : واقعاً در دیتابیس بنویس (بدون این فقط گزارش می‌دهد)}';

    protected $description = 'آدرس تصاویر بازمانده‌ی وردپرس را به دیسک storage منتقل می‌کند (پیش‌فرض: فقط گزارش)';

    /** ستون‌هایی که ممکن است HTML یا JSON محتوا داشته باشند. */
    private const COLUMNS = [
        ['posts', 'content'],
        ['posts', 'excerpt'],
        ['pages', 'content'],
        ['pages', 'config'],
        ['page_elements', 'content'],
        ['page_elements', 'settings'],
        ['widgets', 'content'],
        ['categories', 'description'],
        ['tags', 'description'],
        ['settings', 'value'],
    ];

    public function handle(): int
    {
        $source = trim((string) $this->option('source'), '/');
        $prefix = trim((string) $this->option('prefix'), '/');
        $write = (bool) $this->option('write');

        $this->info($write ? 'حالت نوشتن — دیتابیس تغییر می‌کند.' : 'حالت گزارش (dry-run) — هیچ تغییری در دیتابیس نمی‌دهد.');
        $this->line("  مبدأ: /{$source}/…    مقصد: /storage/{$prefix}/…");
        $this->newLine();

        $ready = $missing = $rows = 0;
        $missingList = [];

        foreach (self::COLUMNS as [$table, $column]) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $column)) {
                continue;
            }

            // 🐛 ۲۰۲۶-۱۱-۱۵ (تست پیدایش کرد): جستجو باید **هر دو شکل** را بگیرد — ستون‌های
            // JSON مسیر را با اسلش فرار‌داده ذخیره می‌کنند (`wp-content\/uploads`)، پس
            // جستجوی ساده با شکل عادی هیچ‌وقت آن ردیف‌ها را پیدا نمی‌کرد.
            $matches = DB::table($table)
                ->where($column, 'like', '%' . $source . '%')
                ->orWhere($column, 'like', '%' . str_replace('/', '\\/', $source) . '%')
                ->get(['id', $column]);

            foreach ($matches as $row) {
                $original = (string) $row->{$column};
                $updated = $original;

                foreach ($this->pathsIn($original, $source) as $relative) {
                    $target = $prefix . '/' . $relative;
                    if (! Storage::disk('public')->exists($target)) {
                        $missing++;
                        $missingList[$relative] = true;

                        continue;
                    }
                    $ready++;
                    $updated = $this->rewrite($updated, $source, $relative, $prefix);
                }

                if ($updated === $original) {
                    continue;
                }
                $rows++;
                if ($write) {
                    DB::table($table)->where('id', $row->id)->update([$column => $updated]);
                }
                $this->line(sprintf('  %s %s#%d', $write ? '✓' : '•', "{$table}.{$column}", $row->id));
            }
        }

        $this->newLine();
        $this->line("  آدرس آماده (فایلش روی دیسک هست): {$ready}");
        $this->line('  آدرس بدون فایل مقصد (دست‌نخورده): ' . $missing . ' (' . count($missingList) . ' فایل یکتا)');
        $this->line('  ردیف ' . ($write ? 'به‌روزشده' : 'قابل‌به‌روزرسانی') . ": {$rows}");

        if ($missingList !== []) {
            $this->newLine();
            $this->warn('  این فایل‌ها هنوز در storage نیستند — اول کپی‌شان کن، بعد دستور را دوباره بزن:');
            foreach (array_slice(array_keys($missingList), 0, 20) as $f) {
                $this->line("    {$prefix}/{$f}");
            }
            if (count($missingList) > 20) {
                $this->line('    … و ' . (count($missingList) - 20) . ' فایل دیگر');
            }
        }

        if (! $write && $rows > 0) {
            $this->newLine();
            $this->info('  برای اعمال واقعی، همین دستور را با --write بزن.');
        }

        return self::SUCCESS;
    }

    /**
     * مسیرهای نسبیِ زیر پوشه‌ی مبدأ که در این متن آمده‌اند (بدون تکرار).
     *
     * @return array<int, string>
     */
    private function pathsIn(string $text, string $source): array
    {
        // هم شکل عادی، هم شکل فرار‌داده‌ی JSON (`\/`)
        $plain = preg_quote($source, '#');
        $escaped = str_replace('/', '\\\\/', $plain);
        $pattern = '#(?:' . $plain . '|' . $escaped . ')((?:/|\\\\/)[A-Za-z0-9._\\-/\\\\]+?\\.(?:jpe?g|png|gif|webp|avif|svg))#i';

        preg_match_all($pattern, $text, $m);

        $out = [];
        foreach ($m[1] ?? [] as $hit) {
            $clean = ltrim(str_replace('\\/', '/', $hit), '/');
            if ($clean !== '' && ! str_contains($clean, '..')) {
                $out[$clean] = true;
            }
        }

        return array_keys($out);
    }

    /**
     * یک مسیر را در هر دو شکل (عادی و فرار‌داده‌ی JSON) و با هر پیشوندی
     * (نسبی یا آدرس کامل با هر طرحی) به `/storage/{prefix}/…` بازنویسی می‌کند.
     */
    private function rewrite(string $text, string $source, string $relative, string $prefix): string
    {
        $newPlain = '/storage/' . $prefix . '/' . $relative;
        $newEscaped = str_replace('/', '\\/', $newPlain);

        // آدرس مطلق با هر طرح و هر دامنه‌ای که به همین مسیر ختم شود، و شکل نسبی
        $text = preg_replace(
            '#https?://[^"\'\\s<>)]*?/' . preg_quote($source . '/' . $relative, '#') . '#i',
            $newPlain,
            $text
        );
        $text = str_replace('/' . $source . '/' . $relative, $newPlain, $text);

        // همان دو حالت، در ستون‌های JSON با اسلش فرار‌داده
        $escSource = str_replace('/', '\\/', $source . '/' . $relative);
        $text = preg_replace(
            '#https?:\\\\/\\\\/[^"\'\\s<>)]*?\\\\/' . preg_quote($escSource, '#') . '#i',
            $newEscaped,
            $text
        );

        return str_replace('\\/' . $escSource, $newEscaped, $text);
    }
}
