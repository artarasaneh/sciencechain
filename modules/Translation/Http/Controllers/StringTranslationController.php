<?php

namespace Modules\Translation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Modules\Translation\Models\TranslationString;
use Modules\Translation\Support\Locales;
use Modules\Translation\Support\AdminUiTranslator;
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

    /** سقف ردیف‌های «پنل مدیریت» در یک صفحه (فهرست کامل می‌تواند هزار ردیف باشد). */
    private const ADMIN_UI_LIMIT = 150;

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
            'adminUi'      => $language !== null ? $this->adminUiRows($language->code, $search, $request->query('only') === 'missing') : [],
            'adminUiStats' => $language !== null ? $this->adminUiStats($language->code) : ['total' => 0, 'missing' => 0],
            'onlyMissing'  => $request->query('only') === 'missing',
            'adminUiLimit' => self::ADMIN_UI_LIMIT,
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
            'locale'   => ['required', 'string', 'max:12'],
            'values'   => ['nullable', 'array'],
            'theme'    => ['nullable', 'array'],
            'admin_ui' => ['nullable', 'array'],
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
        // رابط پنل: مقدار خالی ردیف را حذف نمی‌کند (ردیف خالی همان «هنوز ترجمه نشده» است و باید
        // در فهرست بماند) ⇒ به‌جای Strings::put مستقیم به‌روزرسانی می‌شود
        foreach ((array) ($data['admin_ui'] ?? []) as $key => $value) {
            TranslationString::query()->updateOrCreate(
                ['locale' => $locale, 'group' => AdminUiTranslator::GROUP, 'key' => (string) $key],
                ['value' => is_string($value) && trim($value) !== '' ? $value : null]
            );
        }
        Strings::flush();
        AdminUiTranslator::flush();

        return redirect()->route('admin.languages.strings', ['locale' => $locale])
            ->with('success', 'ترجمه‌ی رشته‌ها ذخیره شد.');
    }


    /**
     * خروجی CSV ترجمه‌های یک زبان — ۲۰۲۶-۱۱-۲۸.
     *
     * ستون‌ها: `group,key,original,translation`. ستون `original` فقط برای **خواندنِ** مترجم است
     * (در ورود نادیده گرفته می‌شود؛ اگر متن زبان پیش‌فرض عوض شود نباید روی کلید اثر بگذارد).
     *
     * BOM عمداً نوشته می‌شود: بدون آن Excel فارسی فایل UTF-8 را خراب نشان می‌دهد.
     *
     * @param  Request  $request
     * @return StreamedResponse
     */
    public function export(Request $request): StreamedResponse
    {
        $locale = (string) $request->query('locale', '');
        $language = Locales::byCode($locale);
        abort_if($language === null, 404);
        abort_if($locale === Locales::defaultCode(), 422, 'زبان پیش‌فرض ترجمه ندارد؛ مقدارش همان تنظیمات سایت است.');

        $rows = $this->exportRows($locale);
        $name = 'arta-strings-' . $locale . '-' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM برای Excel
            fputcsv($out, ['group', 'key', 'original', 'translation']);
            foreach ($rows as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=utf-8']);
    }

    /**
     * ورود CSV: فقط کلیدهای شناخته‌شده اعمال می‌شوند و بقیه گزارش می‌شوند (بدون ساختن کلید
     * جعلی در جدول ترجمه‌ها).
     *
     * @param  Request  $request
     * @return RedirectResponse
     */
    public function import(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'locale' => ['required', 'string', 'max:12'],
            'file'   => ['required', 'file', 'max:4096', 'mimetypes:text/plain,text/csv,application/csv,application/vnd.ms-excel,text/tab-separated-values'],
        ]);

        $locale = $data['locale'];
        abort_if(Locales::byCode($locale) === null, 404);
        abort_if($locale === Locales::defaultCode(), 422, 'زبان پیش‌فرض ترجمه نمی‌خواهد.');

        $result = $this->applyCsv($locale, $request->file('file')->getRealPath());

        Strings::flush();
        AdminUiTranslator::flush();

        $message = "ورود CSV: {$result['imported']} ترجمه ذخیره شد";
        if ($result['cleared'] > 0) {
            $message .= "، {$result['cleared']} ترجمه خالی شد";
        }
        if ($result['skipped'] > 0) {
            $message .= "، {$result['skipped']} ردیف نادیده گرفته شد (کلید ناشناخته یا گروه نامعتبر)";
        }

        return redirect()->route('admin.languages.strings', ['locale' => $locale])->with('success', $message . '.');
    }

    /**
     * ردیف‌های خروجی CSV (هر سه گروه، به همان ترتیب صفحه).
     *
     * @param  string  $locale
     * @return array<int, array<int, string>>
     */
    private function exportRows(string $locale): array
    {
        $out = [];

        foreach ($this->rows($locale) as $row) {
            $out[] = [TranslationString::GROUP_SETTING, $row['key'], $row['original'], $row['value']];
        }

        $themeSaved = Strings::map($locale, TranslationString::GROUP_THEME);
        foreach ($this->themeKeys() as $key) {
            $out[] = [TranslationString::GROUP_THEME, $key, $key, $themeSaved[$key] ?? ''];
        }

        $seed = AdminUiTranslator::seed($locale);
        $savedUi = Strings::map($locale, AdminUiTranslator::GROUP);
        $uiKeys = array_values(array_unique(array_merge(array_keys($savedUi), array_keys($seed))));
        sort($uiKeys);
        foreach ($uiKeys as $key) {
            $out[] = [AdminUiTranslator::GROUP, $key, $key, $savedUi[$key] ?? ($seed[$key] ?? '')];
        }

        return $out;
    }

    /**
     * اعمال یک فایل CSV روی ترجمه‌های یک زبان.
     *
     * @param  string  $locale
     * @param  string  $path
     * @return array{imported: int, cleared: int, skipped: int}
     */
    private function applyCsv(string $locale, string $path): array
    {
        $allowed = [
            TranslationString::GROUP_SETTING => array_column($this->rows($locale), 'key'),
            TranslationString::GROUP_THEME   => $this->themeKeys(),
            AdminUiTranslator::GROUP         => array_values(array_unique(array_merge(
                array_keys(Strings::map($locale, AdminUiTranslator::GROUP)),
                array_keys(AdminUiTranslator::seed($locale))
            ))),
        ];
        $allowed = array_map(fn (array $keys) => array_fill_keys($keys, true), $allowed);

        $imported = $cleared = $skipped = 0;
        $handle = fopen($path, 'r');
        if ($handle === false) {
            return ['imported' => 0, 'cleared' => 0, 'skipped' => 0];
        }

        $delimiter = $this->sniffDelimiter($path);
        $first = true;

        while (($cells = fgetcsv($handle, 0, $delimiter)) !== false) {
            if ($cells === [null] || $cells === []) {
                continue;
            }
            $cells = array_map(fn ($c) => is_string($c) ? trim($c) : '', $cells);
            if ($first) {
                $first = false;
                // سرستون (با یا بدون BOM) رد می‌شود؛ فایل بدون سرستون هم کار می‌کند
                if (strtolower(ltrim($cells[0] ?? '', "\xEF\xBB\xBF")) === 'group') {
                    continue;
                }
                $cells[0] = ltrim($cells[0] ?? '', "\xEF\xBB\xBF");
            }

            $group = $cells[0] ?? '';
            $key = $cells[1] ?? '';
            $value = $cells[3] ?? '';

            if ($key === '' || ! isset($allowed[$group][$key])) {
                $skipped++;
                continue;
            }

            if ($group === AdminUiTranslator::GROUP) {
                // رابط پنل: ردیف خالی حذف نمی‌شود (باید در فهرست «ترجمه‌نشده‌ها» بماند)
                TranslationString::query()->updateOrCreate(
                    ['locale' => $locale, 'group' => AdminUiTranslator::GROUP, 'key' => $key],
                    ['value' => $value !== '' ? $value : null]
                );
            } else {
                Strings::put($locale, $group, $key, $value !== '' ? $value : null);
            }

            $value !== '' ? $imported++ : $cleared++;
        }
        fclose($handle);

        return ['imported' => $imported, 'cleared' => $cleared, 'skipped' => $skipped];
    }

    /**
     * کلیدهای شناخته‌شده‌ی «متن ثابت قالب»: هر کلیدی که در هر زبانی یک‌بار ذخیره شده باشد.
     *
     * منبع دیگری ندارد — این رشته‌ها با `t_string()` در قالب صدا زده می‌شوند و تا یک‌بار
     * ذخیره نشوند هیچ‌جا ثبت نیستند. پس ورود CSV هم فقط همین‌ها را می‌پذیرد (کلید جعلی ساخته
     * نمی‌شود).
     *
     * @return array<int, string>
     */
    private function themeKeys(): array
    {
        $keys = TranslationString::query()
            ->where('group', TranslationString::GROUP_THEME)
            ->distinct()->orderBy('key')->pluck('key')->all();

        return array_values(array_unique(array_map('strval', $keys)));
    }

    /**
     * جداکننده‌ی CSV: Excel فارسی/اروپایی اغلب `;` می‌نویسد.
     *
     * @param  string  $path
     * @return string
     */
    private function sniffDelimiter(string $path): string
    {
        $line = (string) @file_get_contents($path, false, null, 0, 2048);
        $line = strtok($line, "\n") ?: '';

        return substr_count($line, ';') > substr_count($line, ',') ? ';' : ',';
    }

    /**
     * ردیف‌های «رابط پنل مدیریت»: متن فارسیِ دیده‌شده روی صفحه ⇒ ترجمه‌ی فعلی.
     *
     * منبع: رشته‌هایی که `AdminUiTranslator` حین باز شدن صفحه‌های پنل ثبت کرده + ترجمه‌های
     * پیش‌فرضِ همراه ماژول. (ترجمه‌ی ذخیره‌شده بر پیش‌فرض اولویت دارد.)
     *
     * @param  string  $locale
     * @param  string  $search
     * @param  bool  $onlyMissing
     * @return array<int, array{key: string, value: string, seeded: bool}>
     */
    private function adminUiRows(string $locale, string $search, bool $onlyMissing): array
    {
        $seed = AdminUiTranslator::seed($locale);
        $saved = Strings::map($locale, AdminUiTranslator::GROUP);

        $keys = array_values(array_unique(array_merge(array_keys($saved), array_keys($seed))));
        sort($keys);

        $rows = [];
        foreach ($keys as $key) {
            $value = $saved[$key] ?? '';
            $seeded = $value === '' && isset($seed[$key]);
            if ($onlyMissing && ($value !== '' || $seeded)) {
                continue;
            }
            if ($search !== '' && ! str_contains($key, $search) && ! str_contains($value, $search)) {
                continue;
            }
            $rows[] = ['key' => $key, 'value' => $value !== '' ? $value : ($seed[$key] ?? ''), 'seeded' => $seeded];
            if (count($rows) >= self::ADMIN_UI_LIMIT) {
                break;
            }
        }

        return $rows;
    }

    /**
     * شمارش رشته‌های رابط پنل: کل و ترجمه‌نشده.
     *
     * @param  string  $locale
     * @return array{total: int, missing: int}
     */
    private function adminUiStats(string $locale): array
    {
        $seed = AdminUiTranslator::seed($locale);
        $saved = Strings::map($locale, AdminUiTranslator::GROUP);
        $all = array_unique(array_merge(array_keys($saved), array_keys($seed)));

        $missing = 0;
        foreach ($all as $key) {
            if (($saved[$key] ?? '') === '' && ! isset($seed[$key])) {
                $missing++;
            }
        }

        return ['total' => count($all), 'missing' => $missing];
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
