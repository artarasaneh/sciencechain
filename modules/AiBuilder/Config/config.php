<?php

// همه‌ی env های ماژول فقط همین‌جا خوانده می‌شوند — بعد از `php artisan config:cache`
// فراخوانی env() خارج از فایل‌های config مقدار null برمی‌گرداند.
return [
    'anthropic_api_key' => env('ANTHROPIC_API_KEY'),
    'ollama_model' => env('AI_BUILDER_OLLAMA_MODEL', 'qwen2.5:7b-instruct'),
    'ollama_timeout' => env('AI_BUILDER_OLLAMA_TIMEOUT', 600),
    'parser' => env('AI_BUILDER_PARSER', true),
    'prompt_log' => env('AI_BUILDER_PROMPT_LOG', true),
    'log_cli' => env('AI_BUILDER_LOG_CLI', false),
];
