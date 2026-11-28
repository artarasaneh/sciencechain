<?php

namespace Modules\Translation\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Modules\Translation\Support\Locales;
use Modules\Translation\Support\Translatable;
use Modules\Translation\Support\TranslationLinks;

/**
 * «چندزبانگی ‹ وضعیت ترجمه‌ها» — یک جدول «محتوا × زبان» که نشان می‌دهد چه چیزی هنوز ترجمه نشده.
 *
 * چرا لازم بود: تا پیش از این، تنها راه دیدن وضعیت ترجمه‌ی یک محتوا باز کردن فرم خودش بود؛
 * روی سایتی با چند صد نوشته عملاً هیچ دید کلی‌ای وجود نداشت.
 *
 * ردیف‌ها همیشه **زبان پیش‌فرض** هستند (مبدأ ترجمه)، و هر ستون یک زبان دیگر: ترجمه‌ی
 * منتشرشده، پیش‌نویس، یا نبودن ترجمه با دکمه‌ی ساختنش.
 */
class ContentOverviewController extends Controller
{
    /** تعداد ردیف هر صفحه. */
    private const PER_PAGE = 25;

    /**
     * جدول وضعیت ترجمه‌ها.
     *
     * @param  Request  $request
     * @return View
     */
    public function index(Request $request): View
    {
        $types = array_filter(Translatable::available(), fn (array $meta) => $meta['route'] !== null);
        $type = (string) $request->query('type', (string) array_key_first($types));
        if (! isset($types[$type])) {
            $type = (string) array_key_first($types);
        }

        $search = trim((string) $request->query('q', ''));
        $only = (string) $request->query('only', '');   // '' | missing | done

        $rows = [];
        $paginator = null;

        if ($type !== '') {
            /** @var class-string<Model> $class */
            $class = $types[$type]['model'];
            $defaultLocale = Locales::defaultCode();
            // ⚠️ `Schema::hasColumn` هر بار یک کوئری به information_schema می‌زند؛ یک‌بار بیرون
            // از حلقه حساب می‌شود، نه برای هر ردیف
            $titleColumn = $this->titleColumn($class);

            $query = $class::query()->withoutGlobalScopes()
                ->when($search !== '', fn ($q) => $q->where($titleColumn, 'LIKE', '%' . $search . '%'))
                ->whereNotExists(function ($sub) use ($class, $defaultLocale) {
                    // فقط رکوردهای زبان پیش‌فرض: یا هیچ پیوندی ندارند، یا پیوندشان همان زبان است
                    $model = new $class;
                    $sub->selectRaw('1')->from('translation_links')
                        ->whereColumn('translation_links.translatable_id', $model->getTable() . '.' . $model->getKeyName())
                        ->where('translation_links.translatable_type', $model->getMorphClass())
                        ->where('translation_links.locale', '!=', $defaultLocale);
                })
                ->orderByDesc($this->orderColumn($class));

            // ⚠️ فیلتر «ناقص/کامل» باید داخل خودِ کوئری باشد، نه بعد از صفحه‌بندی: وگرنه
            // صفحه‌ی اول می‌تواند خالی به نظر برسد در حالی که نتیجه در صفحات بعدی هست، و
            // شمارش صفحه‌بندی هم با فیلتر نمی‌خواند (باگ دیده‌شده در تأیید زنده ۲۰۲۶-۱۱-۲۶)
            $otherLocales = Locales::all()->pluck('code')->reject(fn ($c) => $c === $defaultLocale)->values();

            if ($only === 'done' && $otherLocales->isNotEmpty()) {
                foreach ($otherLocales as $locale) {
                    $query->whereExists(fn ($sub) => $this->siblingExists($sub, $class, $locale));
                }
            }
            if ($only === 'missing' && $otherLocales->isNotEmpty()) {
                $query->where(function ($q) use ($otherLocales, $class) {
                    foreach ($otherLocales as $locale) {
                        $q->orWhereNotExists(fn ($sub) => $this->siblingExists($sub, $class, $locale));
                    }
                });
            }

            $paginator = $query->paginate(self::PER_PAGE)->withQueryString();
            $families = TranslationLinks::familiesFor($paginator->getCollection());

            foreach ($paginator as $model) {
                $family = $families[$model->getKey()] ?? [];
                $cells = [];

                foreach (Locales::all() as $language) {
                    if ($language->code === $defaultLocale) {
                        continue;
                    }
                    $target = $family[$language->code] ?? null;
                    $cells[$language->code] = [
                        'model'  => $target,
                        'status' => $target === null ? 'missing' : $this->statusOf($target),
                        'edit'   => $target !== null ? Translatable::adminUrlOf($target) : null,
                        'view'   => $target !== null ? Translatable::urlOf($target, $language) : null,
                    ];
                }

                $rows[] = [
                    'model' => $model,
                    'title' => (string) ($model->{$titleColumn} ?? '—'),
                    'edit'  => Translatable::adminUrlOf($model),
                    'cells' => $cells,
                ];
            }
        }

        return view('translation::content-overview', [
            'types'       => $types,
            'type'        => $type,
            'search'      => $search,
            'only'        => $only,
            'rows'        => $rows,
            'paginator'   => $paginator,
            'languages'   => Locales::all()->filter(fn ($l) => $l->code !== Locales::defaultCode())->values(),
            'defaultLang' => Locales::default(),
        ]);
    }

    /**
     * «این رکورد در زبان داده‌شده ترجمه دارد» به‌صورت زیرکوئری همبسته.
     *
     * دو مرحله لازم است: اول پیوندِ خودِ رکورد (برای یافتن گروه ترجمه)، بعد پیوند هم‌گروهی
     * با زبان مقصد. رکورد بدون هیچ پیوندی طبیعتاً ترجمه ندارد.
     *
     * @param  \Illuminate\Database\Query\Builder  $sub
     * @param  class-string<Model>  $class
     * @param  string  $locale
     * @return void
     */
    private function siblingExists($sub, string $class, string $locale): void
    {
        $model = new $class;
        $key = $model->getTable() . '.' . $model->getKeyName();
        $type = $model->getMorphClass();

        $sub->selectRaw('1')
            ->from('translation_links as tl_self')
            ->join('translation_links as tl_other', function ($join) {
                $join->on('tl_other.group_uuid', '=', 'tl_self.group_uuid')
                    ->on('tl_other.translatable_type', '=', 'tl_self.translatable_type');
            })
            ->whereColumn('tl_self.translatable_id', $key)
            ->where('tl_self.translatable_type', $type)
            ->where('tl_other.locale', $locale);
    }

    /**
     * ستون عنوان هر نوع محتوا (نوشته/برگه/محصول «title» دارند، دسته/برچسب «name»).
     *
     * @param  class-string<Model>  $class
     * @return string
     */
    private function titleColumn(string $class): string
    {
        return Schema::hasColumn((new $class)->getTable(), 'title') ? 'title' : 'name';
    }

    /**
     * ستون مرتب‌سازی: تازه‌ترین اول.
     *
     * @param  class-string<Model>  $class
     * @return string
     */
    private function orderColumn(string $class): string
    {
        $model = new $class;

        return Schema::hasColumn($model->getTable(), 'created_at') ? 'created_at' : $model->getKeyName();
    }

    /**
     * وضعیت یک ترجمه: منتشرشده یا پیش‌نویس (نوع‌های بدون ستون status همیشه «منتشرشده»).
     *
     * @param  Model  $model
     * @return string
     */
    private function statusOf(Model $model): string
    {
        $status = $model->status ?? null;

        if ($status === null) {
            return 'published';
        }

        return $status === 'published' ? 'published' : 'draft';
    }
}
