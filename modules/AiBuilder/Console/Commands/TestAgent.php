<?php

namespace Modules\AiBuilder\Console\Commands;

use Illuminate\Console\Command;
use Modules\AiBuilder\Services\ClaudeAgentService;
use Modules\AiBuilder\Services\IntentParser;
use Modules\AiBuilder\Services\OllamaAgentService;
use Modules\AiBuilder\Services\TestFixtures;

/**
 * اجرای مجموعه‌ی ثابت ۳۰ جمله‌ی محاوره‌ای (TestFixtures) روی دستیار هوشمند
 * و گزارش درصد موفقیت — تا هر تغییر روی ToolSchema/FieldMeta/PageTreeService
 * با یک عدد قابل‌مقایسه سنجیده شود، نه فقط با چند جمله‌ی دستی در چت.
 */
class TestAgent extends Command
{
    protected $signature = 'ai-builder:test
        {--provider=ollama : claude یا ollama یا parser (فقط تحلیل‌گر قطعی، بدون مدل)}
        {--only= : فقط مواردی که id‌شان شامل این رشته است}
        {--limit= : فقط N مورد اول}';

    protected $description = 'اجرای مجموعه‌ی ثابت جملات محاوره‌ای روی دستیار هوشمند Arta Builder و گزارش درصد موفقیت';

    public function handle(): int
    {
        $provider = $this->option('provider');
        $parserOnly = $provider === 'parser';
        $agent = $parserOnly ? null : ($provider === 'claude' ? app(ClaudeAgentService::class) : app(OllamaAgentService::class));
        $skipped = 0;
        $timeouts = 0;

        $cases = TestFixtures::cases();
        if ($only = $this->option('only')) {
            $cases = array_values(array_filter($cases, fn ($c) => str_contains($c['id'], $only)));
        }
        if ($limit = $this->option('limit')) {
            $cases = array_slice($cases, 0, (int) $limit);
        }

        $this->info("اجرا با provider={$provider} — " . count($cases) . ' مورد');
        $this->newLine();

        $pass = 0;
        $fail = 0;
        $failures = [];

        foreach ($cases as $case) {
            $tree = ($case['tree'])();
            $t0 = microtime(true);
            try {
                if ($parserOnly) {
                    $result = IntentParser::tryRun($case['prompt'], $tree);
                    if ($result === null) {
                        $skipped++; // پارسر نفهمید → در حالت واقعی به مدل می‌رسد
                        $this->line("⏭️  {$case['id']}: به مدل واگذار شد");
                        continue;
                    }
                } else {
                    $result = $agent->run($case['prompt'], $tree);
                }
                $out = $result['containers'];
            } catch (\Throwable $e) {
                $fail++;
                $failures[] = "{$case['id']}: exception — {$e->getMessage()}";
                $this->line("❌ {$case['id']}: خطای اجرا — {$e->getMessage()}");
                // دو timeout پشت‌سرهم یعنی مدل/سخت‌افزار جواب نمی‌دهد؛ ادامه فقط ساعت‌ها وقت می‌سوزاند.
                $timeouts = str_contains($e->getMessage(), 'cURL error 28') ? $timeouts + 1 : 0;
                if ($timeouts >= 2) {
                    $this->error('دو timeout پشت‌سرهم — اجرا متوقف شد. مدل کوچک‌تر بگذار یا AI_BUILDER_OLLAMA_TIMEOUT را بالا ببر.');
                    break;
                }
                continue;
            }
            $timeouts = 0;
            $dt = round(microtime(true) - $t0);

            $verdict = ($case['assert'])($out);
            if ($verdict === true) {
                $pass++;
                $this->line("✅ {$case['id']} ({$dt}s)");
            } else {
                $fail++;
                $failures[] = "{$case['id']}: {$verdict}";
                $this->line("❌ {$case['id']} ({$dt}s): {$verdict}");
                foreach (($result['changes'] ?? []) as $ch) {
                    $this->line('     ↳ ' . $ch);
                }
                if (empty($result['changes'])) {
                    $this->line('     ↳ (بدون تغییر) ' . ($result['note'] ?? ''));
                }
            }
        }

        $total = $pass + $fail;
        $rate = $total ? round($pass / $total * 100) : 0;
        $this->newLine();
        $this->info("نتیجه: {$pass}/{$total} ({$rate}٪)" . ($parserOnly ? " — {$skipped} مورد به مدل واگذار می‌شود (نه خطا)" : ''));

        if ($failures) {
            $this->warn('شکست‌ها:');
            foreach ($failures as $f) {
                $this->line('  - ' . $f);
            }
        }

        return $fail === 0 ? self::SUCCESS : self::FAILURE;
    }
}
