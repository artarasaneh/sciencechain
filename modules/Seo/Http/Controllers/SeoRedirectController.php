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

/**
 * «سئو ‹ ریدایرکت‌ها» و «سئو ‹ خطاهای ۴۰۴» (ماژول سئو فاز ۴c).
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

        return view('seo::redirects', ['redirects' => $redirects, 'q' => $q, 'prefill' => (string) $request->query('source', '')]);
    }

    /**
     * افزودن ریدایرکت.
     *
     * @param  Request  $request
     * @return RedirectResponse
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'source'      => ['required', 'string', 'max:500'],
            'match_type'  => ['required', Rule::in(array_keys(SeoRedirect::MATCH_TYPES))],
            'status_code' => ['required', 'integer', Rule::in(array_keys(SeoRedirect::CODES))],
            'target'      => ['nullable', 'string', 'max:1000', 'required_unless:status_code,410'],
        ], [
            'source.required'        => 'آدرس مبدأ را وارد کنید.',
            'target.required_unless' => 'آدرس مقصد را وارد کنید (فقط برای 410 خالی می‌ماند).',
        ]);
        $source = RedirectService::normalize($data['source']);
        $target = (int) $data['status_code'] === 410 ? null : trim((string) $data['target']);

        $errors = [];
        if ($source === '/' || str_starts_with($source, '/admin')) {
            $errors['source'] = 'صفحه‌ی اصلی و آدرس‌های پنل مدیریت را نمی‌شود ریدایرکت کرد.';
        } elseif (SeoRedirect::where('source_hash', sha1($source))->exists()) {
            $errors['source'] = 'برای این آدرس مبدأ قبلاً ریدایرکت ثبت شده است.';
        }
        if ($target !== null) {
            if (! preg_match('#^(https?://[^\s<>"]+|/(?!/)[^\s<>"]*)$#i', $target)) {
                $errors['target'] = 'مقصد باید با «/» شروع شود یا یک آدرس کامل http(s) باشد.';
            } elseif (RedirectService::isInternal($target) && RedirectService::normalize($target) === $source) {
                $errors['target'] = 'مبدأ و مقصد یکسان‌اند (حلقه‌ی بی‌پایان).';
            }
        }
        if ($errors) {
            return back()->withErrors($errors)->withInput();
        }

        SeoRedirect::create(['source' => $source, 'match_type' => $data['match_type'], 'target' => $target, 'status_code' => (int) $data['status_code']]);
        Seo404Log::where('path_hash', sha1($source))->delete(); // این آدرس دیگر ۴۰۴ نیست

        return redirect()->route('admin.seo.redirects')->with('success', 'ریدایرکت اضافه شد.');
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
    public function notFound(): View
    {
        return view('seo::not-found', ['logs' => Seo404Log::orderByDesc('hits')->orderByDesc('last_seen_at')->paginate(50), 'limit' => RedirectService::LOG_LIMIT]);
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
    public function clearLogs(): RedirectResponse
    {
        Seo404Log::query()->delete();

        return back()->with('success', 'لاگ خطاهای ۴۰۴ پاک شد.');
    }
}
