<?php

namespace Modules\Seo\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Seo\Models\SeoMeta;
use Modules\Seo\Support\SeoMetaService;

/**
 * «سئو ‹ ویرایش گروهی» (ماژول سئو فاز ۴d): عنوان/توضیحات سئو، کلمه کلیدی و noindex چند نوشته/برگه در یک جدول؛ فقط ردیف‌های
 * تغییرکرده ذخیره می‌شوند و امتیازشان دوباره حساب می‌شود.
 */
class SeoBulkController extends Controller
{
    /** سقف طول عنوان/توضیحات — همان قانون فرم‌های هسته (برگه ۶۰/۱۶۰، نوشته ۲۵۵/۲۵۵). */
    private const LIMITS = ['post' => [255, 255], 'page' => [60, 160]];

    /**
     * جدول.
     *
     * @param  Request  $request
     * @return View
     */
    public function index(Request $request): View
    {
        $type = $request->query('type') === 'page' ? 'page' : 'post';
        $class = SeoMetaService::TYPES[$type];
        $q = trim((string) $request->query('q', ''));
        $items = $class::query()
            ->when($type === 'page', fn ($w) => $w->whereRaw("substr(slug, 1, 2) <> '__'"))
            ->when($q !== '', fn ($w) => $w->where('title', 'like', '%' . $q . '%'))
            ->orderByDesc('id')->paginate(25, ['id', 'title', 'slug', 'status', 'meta_title', 'meta_description'])->withQueryString();
        $metas = SeoMeta::where('seoable_type', (new $class)->getMorphClass())->whereIn('seoable_id', collect($items->items())->pluck('id'))
            ->get()->keyBy('seoable_id');

        return view('seo::bulk', ['type' => $type, 'items' => $items, 'metas' => $metas, 'q' => $q, 'limits' => self::LIMITS[$type]]);
    }

    /**
     * ذخیره‌ی ردیف‌های تغییرکرده.
     *
     * @param  Request  $request
     * @return RedirectResponse
     */
    public function update(Request $request): RedirectResponse
    {
        $type = $request->input('type') === 'page' ? 'page' : 'post';
        $class = SeoMetaService::TYPES[$type];
        [$maxTitle, $maxDesc] = self::LIMITS[$type];
        $saved = 0;
        $errors = [];
        foreach ((array) $request->input('rows', []) as $id => $row) {
            if (empty($row['changed']) || ! ($model = $class::find((int) $id))) {
                continue;
            }
            $title = trim(strip_tags((string) ($row['meta_title'] ?? '')));
            $desc = trim(strip_tags((string) ($row['meta_description'] ?? '')));
            if (mb_strlen($title) > $maxTitle || mb_strlen($desc) > $maxDesc) {
                $errors[] = '«' . $model->title . '»: عنوان حداکثر ' . $maxTitle . ' و توضیحات حداکثر ' . $maxDesc . ' نویسه.';
                continue;
            }
            $model->update(['meta_title' => $title !== '' ? $title : null, 'meta_description' => $desc !== '' ? $desc : null]);
            $meta = SeoMeta::firstOrNew(['seoable_type' => $model->getMorphClass(), 'seoable_id' => $model->getKey()]);
            $kw = trim(strip_tags((string) ($row['focus_keyword'] ?? '')));
            $meta->focus_keyword = $kw !== '' ? mb_substr($kw, 0, 191) : null;
            $meta->robots_noindex = ! empty($row['noindex']);
            $meta->score = SeoMetaService::analyzeModel($model->refresh(), $meta->focus_keyword)['score'];
            $meta->save();
            $saved++;
        }

        return back()->with('success', $saved . ' ردیف ذخیره شد.')->withErrors($errors);
    }
}
