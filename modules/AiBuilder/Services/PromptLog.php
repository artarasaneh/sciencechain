<?php

namespace Modules\AiBuilder\Services;

/**
 * ثبت جمله‌های واقعی کاربر (فقط متن جمله + نتیجه، نه درخت صفحه) در یک فایل JSONL،
 * تا قانون‌های IntentParser از روی استفاده‌ی واقعی نوشته شود، نه حدس.
 * در حالت کنسول (تست/artisan) چیزی ثبت نمی‌شود تا لاگ با فیکسچرها آلوده نشود.
 */
class PromptLog
{
    public static function path(): string
    {
        return (function_exists('storage_path') ? storage_path('logs') : sys_get_temp_dir()) . '/ai-builder-prompts.jsonl';
    }

    /** @param array|null $result خروجی run() یا null اگر استثنا رخ داد */
    public static function record(string $prompt, ?array $result, float $startedAt, ?string $error = null): void
    {
        if (!filter_var(function_exists('env') ? env('AI_BUILDER_PROMPT_LOG', true) : true, FILTER_VALIDATE_BOOLEAN)) {
            return;
        }
        if (PHP_SAPI === 'cli' && !filter_var(getenv('AI_BUILDER_LOG_CLI') ?: false, FILTER_VALIDATE_BOOLEAN)) {
            return;
        }
        $changes = $result['changes'] ?? [];
        $failed = count(array_filter($changes, fn ($c) => str_starts_with((string) $c, '⚠️')));
        $row = [
            'ts' => date('c'),
            'via' => $result['via'] ?? 'model',
            'prompt' => mb_substr($prompt, 0, 500),
            'ok' => count($changes) - $failed,
            'failed' => $failed,
            'ms' => (int) round((microtime(true) - $startedAt) * 1000),
        ];
        if ($error !== null) {
            $row['error'] = mb_substr($error, 0, 200);
        }
        @file_put_contents(self::path(), json_encode($row, JSON_UNESCAPED_UNICODE) . "\n", FILE_APPEND | LOCK_EX);
    }
}
