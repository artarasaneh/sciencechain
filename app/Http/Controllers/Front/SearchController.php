<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Repositories\Contracts\PostRepositoryInterface;
use App\Support\BlogSearchSettings;
use Artesaos\SEOTools\Facades\SEOMeta;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

class SearchController extends Controller
{
    public function __construct(private readonly PostRepositoryInterface $postRepository) {}

    /**
     * جستجو در عنوان و محتوای پست‌های منتشرشده؛ با دامنه‌ی ویجت «جستجو»ی آرت‌منتور (pbs) همان رکوردهای نتایج زنده‌ی
     * آن ویجت (نوشته/محصول/برگه/پروژه با فیلترهای «کوئری»اش).
     */
    public function index(Request $request): View
    {
        $keyword = trim($request->get('q', ''));
        $posts   = null;
        $results = null;
        [$scope, $scopeToken] = $this->widgetScope($request);

        if ($scope !== null) {
            // فرم ویجت «جستجو» ⇒ همان منبع/فیلترهای ویجت (Modules\ArtMentor\Support\SearchWidget::pageResults)
            if (mb_strlen($keyword) >= 2) {
                $perPage = BlogSearchSettings::postsPerPage();
                $page = max(1, (int) $request->query('page', 1));
                [$items, $total] = \Modules\ArtMentor\Support\SearchWidget::pageResults($scope, $keyword, $page, $perPage);
                $results = new LengthAwarePaginator($items, $total, $perPage, $page, [
                    'path' => $request->url(),
                    'query' => ['q' => $keyword, 'pbs' => $scopeToken],
                ]);
            }
        } elseif (mb_strlen($keyword) >= 2) {
            // تنظیمات «وبلاگ ‹ صفحه جستجو» (پنل Customizer)
            $posts = $this->postRepository->search(
                $keyword,
                BlogSearchSettings::postsPerPage(),
                BlogSearchSettings::sortBy(),
                BlogSearchSettings::sortOrder()
            );
        }

        $prefix = BlogSearchSettings::titlePrefix();
        SEOMeta::setTitle($keyword ? "{$prefix}: {$keyword}" : 'جستجو');
        SEOMeta::setDescription("نتایج جستجو برای {$keyword}");
        // صفحات جستجو نباید ایندکس شوند
        SEOMeta::addMeta('robots', 'noindex, follow');
        \App\Support\SeoContext::set('search', ['query' => $keyword, 'title' => $keyword]);

        return view('frontend.search.index', compact('keyword', 'posts', 'results', 'scopeToken'));
    }

    /**
     * دامنه‌ی ویجت «جستجو» از پارامتر pbs (توکن امضاشده‌ی همان ویجت)؛ ماژول آرت‌منتور غیرفعال یا توکن نامعتبر ⇒ جستجوی
     * معمول نوشته‌ها.
     *
     * @return array{0: array<string, mixed>|null, 1: string}
     */
    private function widgetScope(Request $request): array
    {
        $token = (string) $request->query('pbs', '');
        if ($token === '' || ! module_active('art-mentor') || ! class_exists(\Modules\ArtMentor\Support\SearchWidget::class)) {
            return [null, ''];
        }
        $scope = \Modules\ArtMentor\Support\SearchWidget::decode($token);

        return $scope !== null ? [$scope, $token] : [null, ''];
    }

    /**
     * highlight کلمه جستجو در متن
     * برای استفاده در view به عنوان helper
     */
    public static function highlight(string $text, string $keyword): string
    {
        if (empty($keyword)) {
            return e($text);
        }

        $escaped = e($text);
        $pattern = '/(' . preg_quote(e($keyword), '/') . ')/ui';

        return preg_replace($pattern, '<mark class="bg-yellow-200 rounded px-0.5">$1</mark>', $escaped);
    }
}
