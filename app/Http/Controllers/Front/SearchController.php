<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Repositories\Contracts\PostRepositoryInterface;
use Artesaos\SEOTools\Facades\SEOMeta;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SearchController extends Controller
{
    public function __construct(private readonly PostRepositoryInterface $postRepository) {}

    /**
     * جستجو در عنوان و محتوای پست‌های منتشرشده
     */
    public function index(Request $request): View
    {
        $keyword = trim($request->get('q', ''));
        $posts   = null;

        if (mb_strlen($keyword) >= 2) {
            $posts = $this->postRepository->search($keyword, 12);
        }

        SEOMeta::setTitle($keyword ? "نتایج جستجو برای: {$keyword}" : 'جستجو');
        SEOMeta::setDescription("نتایج جستجو برای {$keyword}");
        // صفحات جستجو نباید ایندکس شوند
        SEOMeta::addMeta('robots', 'noindex, follow');

        return view('frontend.search.index', compact('keyword', 'posts'));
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
