<?php

namespace Modules\Translation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Modules\Translation\Models\Language;
use Modules\Translation\Models\TranslationLink;
use Modules\Translation\Support\AdminLocale;
use Modules\Translation\Support\LocaleBanner;
use Modules\Translation\Support\Locales;

/**
 * «زبان‌ها» — مدیریت زبان‌های سایت.
 *
 * قواعد محافظتی (برای اینکه یک کلیک اشتباه سئوی سایت را خراب نکند):
 * - زبان پیش‌فرض همیشه پیشوند خالی دارد ⇒ آدرس‌های فعلی سایت هرگز عوض نمی‌شوند.
 * - زبان غیرپیش‌فرض باید پیشوند غیرخالی و یکتا داشته باشد.
 * - زبان پیش‌فرض نه حذف می‌شود و نه غیرفعال.
 * - حذف یک زبان، محتوایش را حذف نمی‌کند؛ فقط پیوندهای زبانش برداشته می‌شوند (محتوا در
 *   پنل می‌ماند تا مدیر خودش تصمیم بگیرد) — هیچ حذف داده‌ی ناخواسته‌ای.
 */
class LanguageController extends Controller
{
    /**
     * فهرست زبان‌ها + فرم افزودن.
     *
     * @param  Request  $request
     * @return View
     */
    public function index(Request $request): View
    {
        return view('translation::languages', [
            'languages'   => Language::query()->orderBy('order_column')->orderBy('id')->get(),
            'counts'      => $this->contentCounts(),
            'editId'      => (int) $request->query('edit', 0),
            'adminLocale' => AdminLocale::current(),
            'localeBanner' => LocaleBanner::enabled(),
        ]);
    }

    /**
     * افزودن زبان تازه.
     *
     * @param  Request  $request
     * @return RedirectResponse
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedData($request);

        Language::create($data + ['order_column' => (int) Language::max('order_column') + 1]);
        Locales::flush();

        return redirect()->route('admin.languages.index')->with('success', 'زبان اضافه شد.');
    }

    /**
     * ویرایش یک زبان.
     *
     * @param  Request  $request
     * @param  Language  $language
     * @return RedirectResponse
     */
    public function update(Request $request, Language $language): RedirectResponse
    {
        $data = $this->validatedData($request, $language);

        // زبان پیش‌فرض همیشه بی‌پیشوند می‌ماند
        if ($language->is_default) {
            $data['url_prefix'] = '';
            $data['is_active'] = true;
        }

        $language->update($data);
        Locales::flush();

        return redirect()->route('admin.languages.index')->with('success', 'زبان ذخیره شد.');
    }

    /**
     * تعیین زبان پیش‌فرض سایت.
     *
     * ⚠️ این کار آدرس‌ها را جابه‌جا می‌کند (زبان پیش‌فرض بی‌پیشوند می‌شود و زبان قبلی پیشوند
     * می‌گیرد)، پس فقط با تأیید صریح مدیر در فرم انجام می‌شود و پیام هشدار دارد.
     *
     * @param  Language  $language
     * @return RedirectResponse
     */
    public function makeDefault(Language $language): RedirectResponse
    {
        if ($language->is_default) {
            return back();
        }

        $previous = Locales::default();

        Language::query()->where('is_default', true)->update(['is_default' => false]);

        // زبان پیش‌فرض قبلی باید پیشوند بگیرد، وگرنه دو زبان بی‌پیشوند می‌شوند
        if ($previous !== null && $previous->getKey() !== $language->getKey() && $previous->url_prefix === '') {
            $previous->forceFill(['url_prefix' => $previous->code])->save();
        }

        $language->forceFill(['is_default' => true, 'is_active' => true, 'url_prefix' => ''])->save();
        Locales::flush();

        return redirect()->route('admin.languages.index')
            ->with('success', 'زبان پیش‌فرض عوض شد. آدرس‌های زبان «' . ($previous?->name ?? '—') . '» از این به بعد پیشوند دارند؛ اگر این سایت قبلاً ایندکس شده، ریدایرکت ۳۰۱ لازم است.');
    }

    /**
     * فعال/غیرفعال کردن یک زبان.
     *
     * @param  Language  $language
     * @return RedirectResponse
     */
    public function toggle(Language $language): RedirectResponse
    {
        if ($language->is_default) {
            return back()->withErrors(['language' => 'زبان پیش‌فرض را نمی‌توان غیرفعال کرد.']);
        }

        $language->forceFill(['is_active' => ! $language->is_active])->save();
        Locales::flush();

        return back()->with('success', $language->is_active ? 'زبان فعال شد.' : 'زبان غیرفعال شد (محتوایش دست‌نخورده می‌ماند).');
    }

    /**
     * حذف یک زبان — محتوا حذف نمی‌شود، فقط پیوندهای زبانش.
     *
     * @param  Language  $language
     * @return RedirectResponse
     */
    public function destroy(Language $language): RedirectResponse
    {
        if ($language->is_default) {
            return back()->withErrors(['language' => 'زبان پیش‌فرض را نمی‌توان حذف کرد.']);
        }

        TranslationLink::query()->where('locale', $language->code)->delete();
        $language->delete();
        Locales::flush();

        return redirect()->route('admin.languages.index')
            ->with('success', 'زبان حذف شد. محتوایی که به این زبان بود پاک نشد؛ در فهرست‌های پنل بدون زبان می‌ماند.');
    }

    /**
     * زبان پنل مدیریت برای همین کاربر (جدا از زبان محتوای سایت).
     *
     * @param  Request  $request
     * @return RedirectResponse
     */
    public function setAdminLocale(Request $request): RedirectResponse
    {
        $data = $request->validate(['locale' => ['required', 'string', 'max:12']]);
        AdminLocale::put($data['locale']);

        return back()->with('success', 'زبان پنل مدیریت ذخیره شد.');
    }

    /**
     * روشن/خاموش کردن بنر «پیشنهاد زبان مرورگر» (۲۰۲۶-۱۱-۲۸).
     *
     * عمداً ریدایرکت خودکار نیست — دلیلش در `Support\LocaleBanner`.
     *
     * @param  Request  $request
     * @return RedirectResponse
     */
    public function setLocaleBanner(Request $request): RedirectResponse
    {
        $data = $request->validate(['enabled' => ['required', 'in:0,1']]);

        Setting::set(LocaleBanner::SETTING, $data['enabled'] === '1' ? '1' : '0');

        return back()->with('success', $data['enabled'] === '1'
            ? 'بنر پیشنهاد زبان روشن شد.'
            : 'بنر پیشنهاد زبان خاموش شد.');
    }

    /**
     * اعتبارسنجی فرم زبان.
     *
     * @param  Request  $request
     * @param  Language|null  $language
     * @return array<string, mixed>
     */
    private function validatedData(Request $request, ?Language $language = null): array
    {
        $id = $language?->getKey();

        $data = $request->validate([
            'code'        => ['required', 'string', 'max:12', 'regex:/^[a-z]{2,3}(-[A-Za-z0-9]{2,8})?$/', Rule::unique('translation_languages', 'code')->ignore($id)],
            'url_prefix'  => ['nullable', 'string', 'max:24', 'regex:/^[a-z0-9-]*$/', Rule::unique('translation_languages', 'url_prefix')->ignore($id)->where(fn ($q) => $q->where('url_prefix', '!=', ''))],
            'name'        => ['required', 'string', 'max:100'],
            'native_name' => ['nullable', 'string', 'max:100'],
            'locale'      => ['nullable', 'string', 'max:24'],
            'hreflang'    => ['nullable', 'string', 'max:24'],
            'direction'   => ['required', 'in:rtl,ltr'],
            'flag'        => ['nullable', 'string', 'max:8'],
            'is_active'   => ['nullable', 'boolean'],
        ], [], [
            'code' => 'کد زبان', 'url_prefix' => 'پیشوند آدرس', 'name' => 'نام زبان',
            'native_name' => 'نام بومی', 'locale' => 'لوکال', 'hreflang' => 'hreflang',
            'direction' => 'جهت نوشتار', 'flag' => 'پرچم',
        ]);

        $isDefault = $language?->is_default ?? false;
        $prefix = trim((string) ($data['url_prefix'] ?? ''), '/');

        // زبان غیرپیش‌فرض بدون پیشوند ⇒ دو زبان روی یک فضای آدرس؛ پیشوند پیش‌فرض = کد زبان
        if (! $isDefault && $prefix === '') {
            $prefix = $data['code'];
        }
        if (\Modules\Translation\Support\LocaleUrl::isExcluded('/' . $prefix)) {
            abort(422, 'این پیشوند با بخش‌های سیستمی سایت (admin/api/…) تداخل دارد.');
        }

        return [
            'code'        => $data['code'],
            'url_prefix'  => $isDefault ? '' : $prefix,
            'name'        => $data['name'],
            'native_name' => $data['native_name'] ?? null,
            'locale'      => $data['locale'] ?? $data['code'],
            'hreflang'    => $data['hreflang'] ?? $data['code'],
            'direction'   => $data['direction'],
            'flag'        => $data['flag'] ?? null,
            'is_active'   => (bool) ($data['is_active'] ?? true),
        ];
    }

    /**
     * تعداد محتوای هر زبان (برای ستون «محتوا» در فهرست زبان‌ها).
     *
     * @return array<string, int>
     */
    private function contentCounts(): array
    {
        return TranslationLink::query()
            ->selectRaw('locale, COUNT(*) as total')
            ->groupBy('locale')
            ->pluck('total', 'locale')
            ->map(fn ($n) => (int) $n)
            ->all();
    }
}
