<?php

namespace Modules\Seo\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Seo\Support\SeoMetaService;

/**
 * چک‌لیست و امتیاز زنده‌ی جعبه‌ی سئو — همان SeoAnalyzer که امتیاز ذخیره‌شده را می‌سازد (یک پیاده‌سازی).
 */
class SeoAnalyzeController extends Controller
{
    /**
     * تحلیل مقادیر فعلی فرم (ذخیره‌نشده).
     *
     * @param  Request  $request
     * @return JsonResponse
     */
    public function analyze(Request $request): JsonResponse
    {
        $data = $request->validate([
            'type'        => ['required', 'in:' . implode(',', array_keys(SeoMetaService::TYPES))],
            'id'          => ['nullable', 'integer'],
            'keyword'     => ['nullable', 'string', 'max:191'],
            'title'       => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:500'],
            'slug'        => ['nullable', 'string', 'max:255'],
            'content'     => ['nullable', 'string', 'max:2000000'],
        ]);
        $class = SeoMetaService::TYPES[$data['type']];
        $model = ! empty($data['id']) ? $class::find($data['id']) : null;
        $model ??= new $class;

        return response()->json(SeoMetaService::analyzeModel($model, $data['keyword'] ?? null, [
            'title'       => $data['title'] ?? null,
            'description' => $data['description'] ?? null,
            'slug'        => $data['slug'] ?? null,
            'content'     => $data['content'] ?? null,
        ]));
    }
}
