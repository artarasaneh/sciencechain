<?php

namespace Modules\Translation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Translation\Models\TranslationString;
use Modules\Translation\Support\Locales;
use Modules\Translation\Support\Strings;

/**
 * «زبان‌ها ‹ ترجمه‌ی رشته‌ها» — مقدار تنظیمات متنی سایت (عنوان، شعار، متن دکمه‌ها و
 * برچسب‌های قالب/کاستومایزر) در هر زبان.
 *
 * فقط تنظیماتی فهرست می‌شوند که مقدارشان **متن** است و واقعاً روی سایت دیده می‌شوند
 * (کلیدهای عددی/بولی/JSON — یعنی تنظیمات رفتاری — عمداً نمی‌آیند تا یک ترجمه‌ی اشتباه
 * رفتار سایت را عوض نکند).
 */
class StringTranslationController extends Controller
{
    /** حداکثر طول مقداری که «متن قابل ترجمه» حساب می‌شود. */
    private const MAX_LEN = 2000;

    /**
     * کلیدهایی که هرگز ترجمه‌شدنی نیستند (مسیر فایل، رنگ، کد، اسکریپت، …).
     *
     * @var array<int, string>
     */
    private const SKIP_PATTERNS = [
        '_image', '_icon', '_logo', '_color', '_url', '_link', '_script', '_css', '_js',
        '_font', '_id', '_key', '_token', '_secret', '_code', '_html', '_json', '_path',
        '_slug', '_base', '_type', '_mode', '_layout', '_style', '_width', '_height',
    ];

    /**
     * فرم ترجمه‌ی رشته‌ها برای یک زبان.
     *
     * @param  Request  $request
     * @return View
     */
    public function index(Request $request): View
    {
        $locales = Locales::all()->filter(fn ($l) => ! $l->is_default)->values();
        $locale = (string) $request->query('locale', (string) ($locales->first()?->code ?? ''));

        $language = Locales::byCode($locale);
        $search = trim((string) $request->query('q', ''));

        return view('translation::strings', [
            'languages'    => $locales,
            'language'     => $language,
            'search'       => $search,
            'rows'         => $language !== null ? $this->rows($language->code, $search) : [],
            'themeStrings' => $language !== null ? Strings::map($language->code, TranslationString::GROUP_THEME) : [],
        ]);
    }

    /**
     * ذخیره‌ی ترجمه‌ها (مقدار خالی = حذف ترجمه ⇒ برگشت به متن زبان پیش‌فرض).
     *
     * @param  Request  $request
     * @return RedirectResponse
     */
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'locale'  => ['required', 'string', 'max:12'],
            'values'  => ['nullable', 'array'],
            'theme'   => ['nullable', 'array'],
        ]);

        $locale = $data['locale'];
        abort_if(Locales::byCode($locale) === null, 404);
        abort_if($locale === Locales::defaultCode(), 422, 'زبان پیش‌فرض ترجمه نمی‌خواهد؛ مقدارش همان تنظیمات سایت است.');

        foreach ((array) ($data['values'] ?? []) as $key => $value) {
            Strings::put($locale, TranslationString::GROUP_SETTING, (string) $key, is_string($value) ? $value : null);
        }
        foreach ((array) ($data['theme'] ?? []) as $key => $value) {
            Strings::put($locale, TranslationString::GROUP_THEME, (string) $key, is_string($value) ? $value : null);
        }

        return redirect()->route('admin.languages.strings', ['locale' => $locale])
            ->with('success', 'ترجمه‌ی رشته‌ها ذخیره شد.');
    }

    /**
     * ردیف‌های فرم: کلید تنظیم، متن زبان پیش‌فرض و ترجمه‌ی فعلی.
     *
     * @param  string  $locale
     * @param  string  $search
     * @return array<int, array{key: string, group: string, original: string, value: string}>
     */
    private function rows(string $locale, string $search = ''): array
    {
        $translations = Strings::map($locale, TranslationString::GROUP_SETTING);

        $rows = Setting::query()
            ->orderBy('group')->orderBy('key')
            ->get(['key', 'value', 'type', 'group'])
            ->filter(fn (Setting $s) => $this->translatable($s))
            ->when($search !== '', fn ($c) => $c->filter(
                fn (Setting $s) => str_contains($s->key, $search) || str_contains((string) $s->value, $search)
            ))
            ->map(fn (Setting $s) => [
                'key'      => $s->key,
                'group'    => (string) ($s->group ?? ''),
                'original' => (string) $s->value,
                'value'    => $translations[$s->key] ?? '',
            ])
            ->values()
            ->all();

        return $rows;
    }

    /**
     * آیا مقدار این تنظیم یک «متن قابل ترجمه» است؟
     *
     * @param  Setting  $setting
     * @return bool
     */
    private function translatable(Setting $setting): bool
    {
        $value = (string) $setting->value;
        $key = $setting->key;

        if (trim($value) === '' || mb_strlen($value) > self::MAX_LEN) {
            return false;
        }
        if (in_array((string) $setting->type, ['boolean', 'bool', 'integer', 'int', 'json', 'array'], true)) {
            return false;
        }
        // عدد خام، رنگ، آدرس، مسیر فایل یا قطعه‌ی کد ⇒ متن نیست
        if (is_numeric($value) || preg_match('/^#[0-9a-f]{3,8}$/i', $value) || preg_match('#^(https?:)?//#', $value)) {
            return false;
        }
        // HTML یا ساختار داده (JSON) — متن خواندنی نیست
        if (preg_match('/[<>{}\[\]]/', $value)) {
            return false;
        }
        // ایمیل، یا یک توکن تک‌کلمه‌ایِ لاتین بدون فاصله (`default`، `full-width`، `words`) =
        // مقدار فنی/enum، نه متنی که روی سایت خوانده شود
        if (filter_var($value, FILTER_VALIDATE_EMAIL) !== false || preg_match('/^[A-Za-z0-9_.:\/-]+$/', $value)) {
            return false;
        }
        foreach (self::SKIP_PATTERNS as $pattern) {
            if (str_contains($key, $pattern)) {
                return false;
            }
        }
        // متنی که هیچ حرفی ندارد (فقط علامت/عدد) ارزش ترجمه ندارد
        return (bool) preg_match('/\p{L}/u', $value);
    }
}
