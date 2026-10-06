<?php

namespace Modules\AiBuilder\Services;

use Illuminate\Support\Facades\Http;
use Modules\AiBuilder\Support\Settings;

/**
 * همان قرارداد ClaudeAgentService (run($prompt, $containers): {containers,
 * changes, note}) ولی روی یک نمونه‌ی Ollama لوکال — بدون هیچ هزینه‌ی API،
 * بدون نیاز به اینترنت. از /api/chat با پارامتر tools (فرمت
 * OpenAI-compatible که Ollama پیاده‌سازی کرده) استفاده می‌کند.
 */
class OllamaAgentService
{
    private const MAX_TURNS = 6;

    private readonly string $model;

    public function __construct(
        private readonly string $baseUrl = 'http://127.0.0.1:11434',
        ?string $model = null,
    ) {
        // ⚠️ تست شد: qwen2.5:14b-instruct روی این مک (بدون GPU) فقط
        // ~۱.۷ توکن/ثانیه تولید می‌کنه (در برابر ~۵.۲ توکن/ثانیه‌ی 7B) —
        // یک درخواست ساده حتی بعد از ۱۰ دقیقه تموم نشد. مدل ۱۴B دانلود
        // شده و آماده‌ست، ولی روی این سخت‌افزار عملاً غیرقابل‌استفاده‌ست؛
        // وقتی روی سروری با رم/CPU بیشتر مستقر شد، همین یک مقدار
        // (AI_BUILDER_OLLAMA_MODEL در .env) رو به qwen2.5:14b-instruct
        // عوض کن — نیازی به تغییر کد نیست.
        $this->model = $model ?? Settings::get('ollama_model', 'qwen2.5:7b-instruct');
    }

    public function run(string $prompt, array $containers): array
    {
        $t0 = microtime(true);
        try {
            // جمله‌های ساده را بدون مدل (قطعی، فوری، بدون هزینه) انجام بده؛ فقط اگر کل جمله فهمیده شد.
            $result = IntentParser::tryRun($prompt, $containers) ?? $this->runModel($prompt, $containers);
        } catch (\Throwable $e) {
            PromptLog::record($prompt, null, $t0, $e->getMessage());
            throw $e;
        }
        PromptLog::record($prompt, $result, $t0);
        return $result;
    }

    private function runModel(string $prompt, array $containers): array
    {
        ToolExecutor::resetGuards();

        $messages = [
            ['role' => 'system', 'content' => ToolSchema::systemPrompt()],
            ['role' => 'user', 'content' => ToolSchema::userMessage($prompt, $containers)],
        ];

        $changes = [];
        $outcomes = [];
        $emptyRetries = 0;

        for ($turn = 0; $turn < self::MAX_TURNS; $turn++) {
            // با num_ctx بزرگ‌تر، پردازش اولیه‌ی پرامپت روی CPU این سیستم به‌طور
            // محسوسی کندتر می‌شه — timeout قبلی (۱۸۰ ثانیه) واقعاً کم بود.
            $response = Http::timeout((int) Settings::get('ollama_timeout', 600))->post("{$this->baseUrl}/api/chat", [
                'model' => $this->model,
                'messages' => $messages,
                'tools' => ToolSchema::forOllama(),
                'stream' => false,
                // دمای پایین = رفتار قابل‌پیش‌بینی‌تر و پایبندتر به مسیرهای
                // فیلد گفته‌شده در راهنما — نه خلاقیت متنی، اینجا دقت مهم‌تره.
                // num_ctx: پیش‌فرض Ollama برای این مدل (~۲۰۵۰ توکن) خیلی
                // کمتر از حجم واقعی پرامپت ماست (راهنمای ۳۴ ویجت + تعریف
                // ابزارها + خلاصه‌ی درخت) — بدون این مقدار، Ollama بی‌صدا
                // اول پرامپت رو truncate می‌کنه (دیده شد در لاگ سرور) و
                // مدل عملاً یک ورودی ناقص/بی‌معنی می‌بینه، پس هیچ ابزاری
                // صدا نمی‌زنه. Qwen2.5-7B تا ۳۲k کانتکست واقعی پشتیبانی
                // می‌کنه؛ ۸۱۹۲ برای این کاربرد کاملاً کافیه.
                'options' => ['temperature' => 0.2, 'num_ctx' => 8192],
            ]);

            if ($response->failed()) {
                throw new \RuntimeException(
                    'اتصال به مدل لوکال Ollama برقرار نشد — مطمئن شو که با دستور «ollama serve» روشن است. جزئیات: '
                    . $response->body()
                );
            }

            $data = $response->json();
            $message = $data['message'] ?? [];
            $toolCalls = $message['tool_calls'] ?? [];

            // Ollama گاهی خروجی ناقص ابزار را دور می‌ریزد و پاسخ کاملاً خالی برمی‌گرداند
            // (دیده شد: ۷۳ توکن تولید، content و tool_calls هر دو خالی). دو بار دوباره تلاش کن.
            if (empty($toolCalls) && trim((string) ($message['content'] ?? '')) === '' && $emptyRetries < 2 && !$changes) {
                $emptyRetries++;
                $messages[] = ['role' => 'user', 'content' => 'پاسخت خالی بود. لطفاً همین درخواست را حتماً با فراخوانی ابزار مناسب (add_widget یا update_field) انجام بده.'];
                continue;
            }

            if (empty($toolCalls)) {
                return [
                    'containers' => $containers,
                    'changes' => $changes,
                    'note' => ToolExecutor::summarize($outcomes, trim((string) ($message['content'] ?? '')) ?: 'تغییری اعمال نشد.'),
                ];
            }

            $messages[] = $message;

            foreach ($toolCalls as $call) {
                $name = $call['function']['name'] ?? '';
                $args = $call['function']['arguments'] ?? [];
                if (is_string($args)) {
                    $decoded = json_decode($args, true);
                    $args = is_array($decoded) ? $decoded : [];
                }

                $outcome = ToolExecutor::run($name, $args, $containers);
                if (empty($outcome['read'])) {
                    $outcomes[] = $outcome;
                    $changes[] = ($outcome['ok'] ? '' : '⚠️ ') . $outcome['description'];
                }

                $toolMessage = [
                    'role' => 'tool',
                    'content' => $outcome['output'] ?? ($outcome['ok'] ? 'انجام شد.' : ('خطا: ' . $outcome['description'])),
                ];
                if (isset($call['id'])) {
                    $toolMessage['tool_call_id'] = $call['id'];
                }
                $messages[] = $toolMessage;
            }
        }

        return [
            'containers' => $containers,
            'changes' => $changes,
            'note' => 'به حداکثر تعداد مراحل مجاز رسیدیم؛ تغییرات انجام‌شده تا این لحظه اعمال شدند.',
        ];
    }
}
