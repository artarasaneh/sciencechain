<?php

namespace Modules\AiBuilder\Services;

use Anthropic\Client;
use Anthropic\Messages\ToolUseBlock;
use Modules\AiBuilder\Support\Settings;

/**
 * حلقه‌ی دستی tool-use روی Claude API — درخواست فارسی کاربر را به
 * فراخوانی‌های update_field/add_widget روی درخت containers یک Page
 * تبدیل می‌کند. کاملاً مستقل: فقط با PageTreeService/ToolExecutor (که
 * خودشان فقط روی یک آرایه‌ی PHP کار می‌کنند) در ارتباط است.
 */
class ClaudeAgentService
{
    private const MODEL = 'claude-sonnet-5';
    private const MAX_TURNS = 6;

    /**
     * @param array $containers درخت containers که مستقیماً (by reference) ویرایش می‌شود
     * @return array{containers: array, changes: string[], note: string}
     */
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
        $apiKey = Settings::get('anthropic_api_key');
        if (empty($apiKey)) {
            throw new \RuntimeException('کلید ANTHROPIC_API_KEY در فایل .env تنظیم نشده است.');
        }

        $client = new Client(apiKey: $apiKey);

        $system = [[
            'type' => 'text',
            'text' => ToolSchema::systemPrompt(),
        ]];

        $messages = [[
            'role' => 'user',
            'content' => ToolSchema::userMessage($prompt, $containers),
        ]];

        $changes = [];
        $outcomes = [];

        for ($turn = 0; $turn < self::MAX_TURNS; $turn++) {
            $response = $client->messages->create(
                model: self::MODEL,
                maxTokens: 2000,
                temperature: 0.2,
                system: $system,
                tools: ToolSchema::forClaude(),
                messages: $messages,
            );

            if ($response->stopReason !== 'tool_use') {
                return [
                    'containers' => $containers,
                    'changes' => $changes,
                    'note' => ToolExecutor::summarize($outcomes, $this->extractText($response)),
                ];
            }

            $toolResults = [];
            foreach ($response->content as $block) {
                if ($block instanceof ToolUseBlock) {
                    $outcome = ToolExecutor::run($block->name, $block->input, $containers);
                    if (empty($outcome['read'])) {
                        $outcomes[] = $outcome;
                        $changes[] = ($outcome['ok'] ? '' : '⚠️ ') . $outcome['description'];
                    }
                    $toolResults[] = [
                        'type' => 'tool_result',
                        'toolUseID' => $block->id,
                        'content' => $outcome['output'] ?? ($outcome['ok'] ? 'انجام شد.' : ('خطا: ' . $outcome['description'])),
                    ];
                }
            }

            $messages[] = ['role' => 'assistant', 'content' => $response->content];
            $messages[] = ['role' => 'user', 'content' => $toolResults];
        }

        return [
            'containers' => $containers,
            'changes' => $changes,
            'note' => 'به حداکثر تعداد مراحل مجاز رسیدیم؛ تغییرات انجام‌شده تا این لحظه اعمال شدند.',
        ];
    }

    private function extractText(mixed $response): string
    {
        $text = '';
        foreach ($response->content as $block) {
            if ($block->type === 'text') {
                $text .= $block->text;
            }
        }
        return $text !== '' ? $text : 'تغییری اعمال نشد.';
    }
}
