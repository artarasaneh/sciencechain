<?php

namespace Modules\Seo\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Modules\Seo\Models\Seo404Log;
use Modules\Seo\Models\SeoRedirect;
use Modules\Seo\Support\RedirectService;
use Modules\Seo\Support\SeoAnalyzer;

/**
 * «سئو ‹ ریدایرکت‌ها» و «سئو ‹ خطاهای ۴۰۴» (ماژول سئو فاز ۴c؛ ویرایش/فعال‌سازی/درون‌ریزی CSV — ۲۰۲۶-۱۱-۱۴).
 */
class SeoRedirectController extends Controller
{
    /**
     * لیست ریدایرکت‌ها + فرم افزودن (پیش‌پر از ?source= لاگ ۴۰۴).
     *
     * @param  Request  $request
     * @return View
     */
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $redirects = SeoRedirect::query()
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('source', 'like', '%' . $q . '%')->orWhere('target', 'like', '%' . $q . '%')))
            ->orderByDesc('id')->paginate(30)->withQueryString();

        return view('seo::redirects', [
            'redirects' => $redirects,
            'q'         => $q,
            'prefill'   => (string) $request->query('source', ''),
            'editId'    => (int) $request->query('edit', 0),
        ]);
    }

    /**
     * افزودن ریدایرکت.
     *
     * @param  Request  $request
     * @return RedirectResponse
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        [$source, $target, $errors] = $this->clean($data);
        if ($errors) {
            return back()->withErrors($errors)->withInput();
        }

        SeoRedirect::create(['source' => $source, 'match_type' => $data['match_type'], 'target' => $target, 'status_code' => (int) $data['status_code']]);
        Seo404Log::where('path_hash', sha1($source))->delete(); // این آدرس دیگر ۴۰۴ نیست

        return redirect()->route('admin.seo.redirects')->with('success', 'ریدایرکت اضافه شد.');
    }

    /**
     * ویرایش یک ریدایرکت ثبت‌شده (مبدأ، مقصد، نوع تطبیق و کد ۳۰۱↔۳۰۲).
     *
     * @param  Request  $request
     * @param  SeoRedirect  $redirect
     * @return RedirectResponse
     */
    public function update(Request $request, SeoRedirect $redirect): RedirectResponse
    {
        $data = $this->validated($request);
        [$source, $target, $errors] = $this->clean($data, $redirect->id);
        if ($errors) {
            return back()->withErrors($errors)->withInput()->with('editId', $redirect->id);
        }

        // ویرایش دستی ⇒ دیگر «خودکار» نیست (کاربر خودش مقصد را تعیین کرده است)
        $redirect->update(['source' => $source, 'match_type' => $data['match_type'], 'target' => $target,
            'status_code' => (int) $data['status_code'], 'is_auto' => false]);
        Seo404Log::where('path_hash', sha1($source))->delete();

        return redirect()->route('admin.seo.redirects')->with('success', 'ریدایرکت ویرایش شد.');
    }

    /**
     * فعال/غیرفعال کردن یک ریدایرکت (بدون حذف آن).
     *
     * @param  SeoRedirect  $redirect
     * @return RedirectResponse
     */
    public function toggle(SeoRedirect $redirect): RedirectResponse
    {
        $redirect->update(['is_active' => ! $redirect->is_active]);

        return back()->with('success', $redirect->is_active ? 'ریدایرکت فعال شد.' : 'ریدایرکت غیرفعال شد.');
    }

    /**
     * درون‌ریزی گروهی از CSV. هر خط: مبدأ،مقصد[،کد[،نوع]] — کد پیش‌فرض 301، نوع پیش‌فرض exact.
     * سطر عنوان (اگر باشد) نادیده گرفته می‌شود؛ مبدأ تکراری بازنویسی نمی‌شود و «رد شد» شمارش می‌گردد.
     *
     * @param  Request  $request
     * @return RedirectResponse
     */
    public function import(Request $request): RedirectResponse
    {
        $request->validate(['file' => ['required', 'file', 'max:2048']], [
            'file.required' => 'فایل CSV را انتخاب کنید.',
            'file.max'      => 'حجم فایل باید حداکثر ۲ مگابایت باشد.',
        ]);

        $handle = @fopen($request->file('file')->getRealPath(), 'r');
        if ($handle === false) {
            return back()->withErrors(['file' => 'فایل خوانده نشد.']);
        }

        $added = $skipped = 0;
        $first = true;
        while (($row = fgetcsv($handle)) !== false) {
            $row = array_map(fn ($c) => trim((string) $c), $row);
            // BOM فایل‌های اکسل فارسی
            if ($first) {
                $first = false;
                $row[0] = preg_replace('/^\xEF\xBB\xBF/', '', $row[0]) ?? $row[0];
                if (in_array(mb_strtolower($row[0]), ['source', 'from', 'مبدأ', 'مبدا'], true)) {
                    continue;
                }
            }
            if (($row[0] ?? '') === '') {
                continue;
            }
            $code = (int) ($row[2] ?? 301) ?: 301;
            $data = [
                'source'      => $row[0],
                'target'      => $row[1] ?? '',
                'status_code' => array_key_exists($code, SeoRedirect::CODES) ? $code : 301,
                'match_type'  => ($row[3] ?? '') === 'prefix' ? 'prefix' : 'exact',
            ];
            [$source, $target, $errors] = $this->clean($data);
            if ($errors || ($data['status_code'] !== 410 && $target === '')) {
                $skipped++;

                continue;
            }
            SeoRedirect::create(['source' => $source, 'match_type' => $data['match_type'], 'target' => $target, 'status_code' => $data['status_code']]);
            Seo404Log::where('path_hash', sha1($source))->delete();
            $added++;
        }
        fclose($handle);

        return redirect()->route('admin.seo.redirects')
            ->with('success', 'درون‌ریزی شد: ' . SeoAnalyzer::fa($added) . ' ریدایرکت افزوده شد، ' . SeoAnalyzer::fa($skipped) . ' سطر رد شد.');
    }

    /**
     * اعتبارسنجی فرم افزودن/ویرایش.
     *
     * @param  Request  $request
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'source'      => ['required', 'string', 'max:500'],
            'match_type'  => ['required', Rule::in(array_keys(SeoRedirect::MATCH_TYPES))],
            'status_code' => ['required', 'integer', Rule::in(array_keys(SeoRedirect::CODES))],
            'target'      => ['nullable', 'string', 'max:1000', 'required_unless:status_code,410'],
        ], [
            'source.required'        => 'آدرس مبدأ را وارد کنید.',
            'target.required_unless' => 'آدرس مقصد را وارد کنید (فقط برای 410 خالی می‌ماند).',
        ]);
    }

    /**
     * یکسان‌سازی مبدأ/مقصد + بررسی‌های مشترک افزودن و ویرایش (صفحه‌ی اصلی، ادمین، تکراری، حلقه).
     *
     * @param  array<string, mixed>  $data
     * @param  ?int  $ignoreId  شناسه‌ی ردیفی که در بررسی «تکراری» نادیده گرفته می‌شود (ویرایش خودش)
     * @return array{0: string, 1: ?string, 2: array<string, string>}
     */
    private function clean(array $data, ?int $ignoreId = null): array
    {
        $source = RedirectService::normalize((string) $data['source']);
        $target = (int) $data['status_code'] === 410 ? null : trim((string) ($data['target'] ?? ''));

        $errors = [];
        if ($source === '/' || str_starts_with($source, '/admin')) {
            $errors['source'] = 'صفحه‌ی اصلی و آدرس‌های پنل مدیریت را نمی‌شود ریدایرکت کرد.';
        } elseif (SeoRedirect::where('source_hash', sha1($source))->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            $errors['source'] = 'برای این آدرس مبدأ قبلاً ریدایرکت ثبت شده است.';
        }
        if ($target !== null && $target !== '') {
            if (! preg_match('#^(https?://[^\s<>"]+|/(?!/)[^\s<>"]*)$#i', $target)) {
                $errors['target'] = 'مقصد باید با «/» شروع شود یا یک آدرس کامل http(s) باشد.';
            } elseif (RedirectService::isInternal($target) && RedirectService::normalize($target) === $source) {
                $errors['target'] = 'مبدأ و مقصد یکسان‌اند (حلقه‌ی بی‌پایان).';
            }
        }

        return [$source, $target, $errors];
    }

    /**
     * حذف ریدایرکت.
     *
     * @param  SeoRedirect  $redirect
     * @return RedirectResponse
     */
    public function destroy(SeoRedirect $redirect): RedirectResponse
    {
        $redirect->delete();

        return back()->with('success', 'ریدایرکت حذف شد.');
    }

    /**
     * لاگ ۴۰۴ (پربازدیدترین اول).
     *
     * @return View
     */
    public function notFound(Request $request): View
    {
        // «اسکن ربات» پیش‌فرض نمایش داده نمی‌شود: روی سایت واقعی دوسوم ردیف‌ها اسکن دنبال بک‌دور بود
        $tab     = $request->query('tab') === 'probe' ? 'probe' : 'real';
        $hasFlag = \Illuminate\Support\Facades\Schema::hasColumn('seo_404_logs', 'is_probe');

        $logs = Seo404Log::query()
            ->when($hasFlag, fn ($q) => $q->where('is_probe', $tab === 'probe'))
            ->orderByDesc('hits')->orderByDesc('last_seen_at')->paginate(50)->withQueryString();

        return view('seo::not-found', [
            'logs'       => $logs,
            'limit'      => RedirectService::LOG_LIMIT,
            'probeLimit' => RedirectService::PROBE_LIMIT,
            'tab'        => $tab,
            'hasFlag'    => $hasFlag,
            'realCount'  => $hasFlag ? Seo404Log::where('is_probe', false)->count() : Seo404Log::count(),
            'probeCount' => $hasFlag ? Seo404Log::where('is_probe', true)->count() : 0,
        ]);
    }

    /**
     * حذف یک ردیف لاگ ۴۰۴.
     *
     * @param  Seo404Log  $log
     * @return RedirectResponse
     */
    public function destroyLog(Seo404Log $log): RedirectResponse
    {
        $log->delete();

        return back()->with('success', 'ردیف حذف شد.');
    }

    /**
     * پاک‌کردن کل لاگ ۴۰۴.
     *
     * @return RedirectResponse
     */
    public function clearLogs(Request $request): RedirectResponse
    {
        $only = $request->input('only');
        if ($only === 'probe' && \Illuminate\Support\Facades\Schema::hasColumn('seo_404_logs', 'is_probe')) {
            $n = Seo404Log::where('is_probe', true)->delete();

            return back()->with('success', SeoAnalyzer::fa($n) . ' اسکن ربات پاک شد (لینک‌های واقعی دست‌نخورده‌اند).');
        }
        Seo404Log::query()->delete();

        return back()->with('success', 'لاگ خطاهای ۴۰۴ پاک شد.');
    }
}
