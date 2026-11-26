<?php

namespace Modules\Translation\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Translation\Support\ContentDuplicator;
use Modules\Translation\Support\Locales;
use Modules\Translation\Support\Translatable;
use Modules\Translation\Support\TranslationLinks;
use RuntimeException;

/**
 * ساخت/جدا کردن/پیوند نسخه‌های زبانی یک محتوا — از «جعبه‌ی زبان‌ها» در فرم هر محتوا.
 */
class TranslationController extends Controller
{
    /**
     * ساخت نسخه‌ی زبان مقصد (کپی کامل محتوا به‌عنوان پیش‌نویس) و رفتن به فرم ویرایشش.
     *
     * @param  string  $type
     * @param  int  $id
     * @param  string  $locale
     * @return RedirectResponse
     */
    public function store(string $type, int $id, string $locale): RedirectResponse
    {
        $source = $this->model($type, $id);

        try {
            $copy = ContentDuplicator::translate($source, $locale);
        } catch (RuntimeException $e) {
            return back()->withErrors(['translation' => $e->getMessage()]);
        }

        $url = Translatable::adminUrlOf($copy);
        $message = 'نسخه‌ی «' . (Locales::byCode($locale)?->name ?? $locale) . '» به‌صورت پیش‌نویس ساخته شد؛ متن‌ها و نامک را ترجمه کنید و منتشرش کنید.';

        return ($url !== null ? redirect()->to($url) : back())->with('success', $message);
    }

    /**
     * جدا کردن یک محتوا از گروه ترجمه‌اش (محتوا پاک نمی‌شود).
     *
     * @param  string  $type
     * @param  int  $id
     * @return RedirectResponse
     */
    public function detach(string $type, int $id): RedirectResponse
    {
        $model = $this->model($type, $id);
        TranslationLinks::detach($model);

        return back()->with('success', 'این محتوا از گروه ترجمه جدا شد (به زبان پیش‌فرض برمی‌گردد).');
    }

    /**
     * پیوند یک محتوای **موجود** به‌عنوان ترجمه‌ی یک محتوای دیگر — برای سایت‌هایی که از قبل
     * نسخه‌ی انگلیسیِ دستی ساخته‌اند و نمی‌خواهند دوباره بسازند.
     *
     * @param  Request  $request
     * @param  string  $type
     * @param  int  $id
     * @param  int  $targetId
     * @return RedirectResponse
     */
    public function link(Request $request, string $type, int $id, int $targetId): RedirectResponse
    {
        $data = $request->validate(['locale' => ['required', 'string', 'max:12']]);
        $locale = $data['locale'];

        if (Locales::byCode($locale) === null) {
            return back()->withErrors(['translation' => 'زبان مقصد فعال نیست.']);
        }

        $source = $this->model($type, $id);
        $target = $this->model($type, $targetId);

        if ($source->getKey() === $target->getKey()) {
            return back()->withErrors(['translation' => 'یک محتوا نمی‌تواند ترجمه‌ی خودش باشد.']);
        }
        if (TranslationLinks::translation($source, $locale) !== null) {
            return back()->withErrors(['translation' => 'این محتوا در این زبان از قبل ترجمه دارد.']);
        }

        $group = TranslationLinks::ensureGroup($source, TranslationLinks::localeOf($source));
        TranslationLinks::attach($target, $locale, $group);

        return back()->with('success', 'محتوای انتخاب‌شده به‌عنوان ترجمه‌ی این محتوا ثبت شد.');
    }

    /**
     * تعیین زبان یک رکورد — برای منو و ابزارک که «ترجمه» نمی‌شوند، فقط به یک زبان تعلق دارند.
     *
     * مقدار خالی = «همه‌ی زبان‌ها» (پیوند زبان برداشته می‌شود) ⇒ همان منوی فعلی سایت در هر
     * زبانی دیده می‌شود. این پیش‌فرضِ امن است و با افزودن زبان دوم چیزی از سایت ناپدید نمی‌شود.
     *
     * @param  Request  $request
     * @param  string  $type
     * @param  int  $id
     * @return RedirectResponse
     */
    public function setLanguage(Request $request, string $type, int $id): RedirectResponse
    {
        $data = $request->validate(['locale' => ['nullable', 'string', 'max:12']]);
        $locale = trim((string) ($data['locale'] ?? ''));

        $model = $this->model($type, $id);

        if ($locale === '') {
            TranslationLinks::detach($model);

            return back()->with('success', 'این مورد دیگر به زبان خاصی محدود نیست و در همه‌ی زبان‌ها دیده می‌شود.');
        }

        $language = Locales::byCode($locale);
        if ($language === null) {
            return back()->withErrors(['translation' => 'زبان انتخاب‌شده فعال نیست.']);
        }

        // منو/ابزارک گروه ترجمه‌ی مشترک لازم ندارد؛ هر کدام فقط زبان خودش را می‌گیرد
        TranslationLinks::attach($model, $language->code, TranslationLinks::groupOf($model));

        return back()->with('success', 'زبان این مورد روی «' . $language->name . '» تنظیم شد.');
    }

    /**
     * یافتن رکورد محتوا بر اساس نوع و شناسه (بدون scope زبان، چون پنل همه‌ی زبان‌ها را می‌بیند).
     *
     * @param  string  $type
     * @param  int  $id
     * @return Model
     */
    private function model(string $type, int $id): Model
    {
        $meta = Translatable::available()[$type] ?? null;
        abort_if($meta === null, 404, 'این نوع محتوا ترجمه‌شدنی نیست.');

        /** @var class-string<Model> $class */
        $class = $meta['model'];
        $model = $class::query()->withoutGlobalScopes()->find($id);

        abort_if($model === null, 404);

        return $model;
    }
}
