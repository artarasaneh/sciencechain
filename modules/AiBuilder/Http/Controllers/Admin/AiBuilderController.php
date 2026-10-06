<?php

namespace Modules\AiBuilder\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Page;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\AiBuilder\Services\ClaudeAgentService;
use Modules\AiBuilder\Services\OllamaAgentService;
use Modules\AiBuilder\Support\Settings;

class AiBuilderController extends Controller
{
    public function index(): View
    {
        $pages = Page::whereNotNull('config')
            ->orderByDesc('updated_at')
            ->get(['id', 'slug', 'title']);

        return view('aibuilder::admin.index', compact('pages'));
    }

    public function preview(Request $request): JsonResponse
    {
        $data = $request->validate([
            'page_id' => 'required|integer|exists:pages,id',
            'prompt' => 'required|string|max:1000',
            'provider' => 'nullable|string|in:claude,ollama',
        ]);

        $page = Page::findOrFail($data['page_id']);
        $containers = $page->config['containers'] ?? [];

        if (empty($containers)) {
            return response()->json([
                'ok' => false,
                'message' => 'این صفحه هنوز هیچ محتوایی در آرت‌منتور ندارد.',
            ], 422);
        }

        // کپی عمیق و ایزوله — دیتای واقعی صفحه تا کلیک «اعمال تغییرات» دست‌نخورده می‌ماند
        $working = json_decode(json_encode($containers), true) ?: [];

        $provider = $data['provider'] ?? (Settings::get('anthropic_api_key') ? 'claude' : 'ollama');

        try {
            $agent = $provider === 'ollama' ? app(OllamaAgentService::class) : app(ClaudeAgentService::class);
            $result = $agent->run($data['prompt'], $working);
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => 'خطا در ارتباط با هوش مصنوعی: ' . $e->getMessage(),
            ], 500);
        }

        return response()->json([
            'ok' => true,
            'changes' => $result['changes'],
            'note' => $result['note'],
            'containers' => $result['containers'],
        ]);
    }

    /**
     * برای استفاده‌ی زنده‌ی داخل خودِ ویرایشگر ArtMentor (تب «دستیار هوشمند»):
     * درخت containers مستقیماً از حافظه‌ی مرورگر (نه دیتابیس) گرفته می‌شود،
     * روی همان کپی تغییر اعمال و برگردانده می‌شود — بدون هیچ خواندن/نوشتن
     * روی Page. اینجا هیچ وابستگی‌ای به ArtMentor وجود ندارد؛ فقط یک آرایه
     * می‌گیرد و یک آرایه برمی‌گرداند.
     */
    public function agent(Request $request): JsonResponse
    {
        $data = $request->validate([
            'prompt' => 'required|string|max:1000',
            'containers' => 'required|array',
            'provider' => 'nullable|string|in:claude,ollama',
        ]);

        $provider = $data['provider'] ?? (Settings::get('anthropic_api_key') ? 'claude' : 'ollama');

        try {
            $agent = $provider === 'ollama' ? app(OllamaAgentService::class) : app(ClaudeAgentService::class);
            $result = $agent->run($data['prompt'], $data['containers']);
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => 'خطا در ارتباط با هوش مصنوعی: ' . $e->getMessage(),
            ], 500);
        }

        return response()->json([
            'ok' => true,
            'changes' => $result['changes'],
            'note' => $result['note'],
            'containers' => $result['containers'],
        ]);
    }

    public function apply(Request $request): JsonResponse
    {
        $data = $request->validate([
            'page_id' => 'required|integer|exists:pages,id',
            'containers' => 'required|array',
        ]);

        $page = Page::findOrFail($data['page_id']);
        $config = $page->config ?? [];
        $config['containers'] = $data['containers'];
        $page->config = $config;
        $page->save();

        return response()->json(['ok' => true]);
    }
}
