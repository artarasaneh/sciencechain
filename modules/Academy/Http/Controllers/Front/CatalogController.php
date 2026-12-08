<?php

namespace Modules\Academy\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Support\ArchiveSeo;
use App\Support\SeoContext;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Academy\Models\Course;
use Modules\Academy\Models\CourseCategory;
use Modules\Academy\Support\AcademySettings;
use Modules\Academy\Support\CourseCatalog;
use Modules\Academy\Support\CourseSeo;

/**
 * فهرست دوره‌ها و صفحه‌ی هر دسته‌ی دوره.
 */
class CatalogController extends Controller
{
    /**
     * @param  CourseCatalog  $catalog
     * @param  AcademySettings  $settings
     */
    public function __construct(
        private readonly CourseCatalog $catalog,
        private readonly AcademySettings $settings,
    ) {}

    /**
     * همه‌ی دوره‌ها.
     *
     * @param  Request  $request
     * @return View
     */
    public function index(Request $request): View
    {
        $courses = $this->catalog->paginate($request);
        $this->abortIfPastLastPage($courses);

        $title = $this->settings->catalogTitle();
        $crumbs = [['خانه', url('/')], [$title, null]];

        CourseSeo::listing($title, $this->settings->catalogDescription(), $crumbs);
        ArchiveSeo::apply($courses, $title, CourseCatalog::CONTENT_PARAMS);

        return view('academy::front.catalog', [
            'courses'     => $courses,
            'categories'  => $this->categories(),
            'category'    => null,
            'title'       => $title,
            'description' => '',
            'crumbs'      => $crumbs,
            'sort'        => CourseCatalog::sort($request),
        ]);
    }

    /**
     * دوره‌های یک دسته (و زیردسته‌های مستقیمش).
     *
     * @param  Request  $request
     * @param  string  $slug
     * @return View|RedirectResponse
     */
    public function category(Request $request, string $slug): View|RedirectResponse
    {
        $category = CourseCategory::query()->active()->where('slug', $slug)->first()
            ?? CourseCategory::query()->active()->whereRaw('LOWER(slug) = ?', [mb_strtolower($slug)])->firstOrFail();

        // همان دسته با حروف بزرگ/کوچک دیگر: یک آدرس رسمی
        if ($category->slug !== $slug) {
            return redirect()->to(route('academy.category', $category->slug) . $this->queryString($request), 301);
        }

        $courses = $this->catalog->paginate($request, $category);
        $this->abortIfPastLastPage($courses);

        $title = trim((string) $category->meta_title) !== '' ? trim((string) $category->meta_title) : (string) $category->name;
        $catalogTitle = $this->settings->catalogTitle();
        $crumbs = array_values(array_filter([
            ['خانه', url('/')],
            [$catalogTitle, route('academy.catalog')],
            $category->parent ? [(string) $category->parent->name, route('academy.category', $category->parent->slug)] : null,
            [(string) $category->name, null],
        ]));

        CourseSeo::listing($title, trim((string) $category->meta_description) !== '' ? trim((string) $category->meta_description)
            : SeoContext::excerpt($category->description), $crumbs, $category);
        ArchiveSeo::apply($courses, (string) $category->name, CourseCatalog::CONTENT_PARAMS);

        return view('academy::front.catalog', [
            'courses'     => $courses,
            'categories'  => $this->categories($category),
            'category'    => $category,
            'title'       => (string) $category->name,
            'description' => ArchiveSeo::currentPage() >= 2 ? '' : (string) $category->description,
            'crumbs'      => $crumbs,
            'sort'        => CourseCatalog::sort($request),
        ]);
    }

    /**
     * دسته‌های فعال سطح اول برای فهرست کنار صفحه.
     *
     * شمار (`catalog_count`) = دوره‌های منتشرشده‌ی خود دسته و زیردسته‌هایش، همان چیزی که صفحه‌ی دسته
     * نشان می‌دهد. دسته‌ی خالی در فهرست نمی‌آید (بن‌بست است)، جز دسته‌ای که الان باز است؛ صفحه‌اش
     * همچنان در دسترس است.
     *
     * @param  CourseCategory|null  $current
     * @return Collection<int, CourseCategory>
     */
    private function categories(?CourseCategory $current = null): Collection
    {
        $published = fn (Builder $q) => $q->where('status', Course::STATUS_PUBLISHED);

        return CourseCategory::query()->active()->whereNull('parent_id')
            ->withCount(['courses as published_courses_count' => $published])
            ->with(['children' => fn ($q) => $q->withCount(['courses as published_courses_count' => $published])])
            ->orderBy('order_column')->orderBy('name')->get()
            ->each(fn (CourseCategory $c) => $c->setAttribute(
                'catalog_count',
                (int) $c->published_courses_count + (int) $c->children->sum('published_courses_count'),
            ))
            ->filter(fn (CourseCategory $c) => $c->catalog_count > 0
                || ($current !== null && ($current->id === $c->id || $current->parent_id === $c->id)))
            ->values();
    }

    /**
     * صفحه‌ی بعد از آخرین صفحه ۴۰۴ می‌دهد، نه فهرست خالی با کد ۲۰۰ (soft 404).
     *
     * @param  LengthAwarePaginator  $paginator
     * @return void
     */
    private function abortIfPastLastPage(LengthAwarePaginator $paginator): void
    {
        abort_if($paginator->currentPage() > max(1, $paginator->lastPage()), 404);
    }

    /**
     * رشته‌ی پرس‌وجوی فعلی برای redirect (یا '').
     *
     * @param  Request  $request
     * @return string
     */
    private function queryString(Request $request): string
    {
        $query = $request->getQueryString();

        return $query ? '?' . $query : '';
    }
}
