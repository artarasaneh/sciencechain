<?php

namespace Modules\AiBuilder\Console\Commands;

use Illuminate\Console\Command;
use Modules\AiBuilder\Services\IntentParser;
use Modules\AiBuilder\Services\PromptLog;

/**
 * گزارش جمله‌های واقعی ثبت‌شده: چند درصد را پارسر خودش جواب داد، و کدام جمله‌های
 * مدل‌خور (کند) تکرار شده‌اند — همان‌ها اولین کاندیدای قانون جدید پارسر هستند.
 */
class PromptReport extends Command
{
    protected $signature = 'ai-builder:prompts {--top=20 : تعداد جمله‌های پرتکرار}';
    protected $description = 'گزارش جمله‌های واقعی دستیار هوشمند و فهرست آن‌هایی که به مدل رسیده‌اند';

    public function handle(): int
    {
        $file = PromptLog::path();
        if (!is_file($file)) {
            $this->warn("هنوز لاگی نیست: {$file}");
            return self::SUCCESS;
        }
        $rows = array_values(array_filter(array_map(fn ($l) => json_decode($l, true), file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES))));
        $total = count($rows);
        $parser = count(array_filter($rows, fn ($r) => ($r['via'] ?? '') === 'parser'));
        $model = $total - $parser;
        $this->info("کل: {$total} | پارسر (فوری): {$parser} | مدل (کند): {$model}");

        $slow = array_filter($rows, fn ($r) => ($r['via'] ?? '') !== 'parser');
        $avg = $slow ? round(array_sum(array_column($slow, 'ms')) / count($slow) / 1000) : 0;
        $this->line("میانگین زمان مدل: {$avg} ثانیه");

        $counts = [];
        foreach ($slow as $r) {
            $key = IntentParser::normalize($r['prompt']);
            $counts[$key] = ($counts[$key] ?? 0) + 1;
        }
        arsort($counts);
        $this->newLine();
        $this->info('پرتکرارترین جمله‌های مدل‌خور (کاندیدای قانون پارسر):');
        foreach (array_slice($counts, 0, (int) $this->option('top'), true) as $p => $n) {
            $this->line(sprintf('  %3d× %s', $n, $p));
        }
        $failed = array_filter($rows, fn ($r) => ($r['failed'] ?? 0) > 0 || isset($r['error']));
        if ($failed) {
            $this->newLine();
            $this->warn(count($failed) . ' جمله با خطا یا تغییر ناموفق:');
            foreach (array_slice($failed, -10) as $r) {
                $this->line('  - ' . $r['prompt'] . (isset($r['error']) ? '  ⟵ ' . $r['error'] : ''));
            }
        }
        return self::SUCCESS;
    }
}
