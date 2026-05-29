<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Repositories\Contracts\CategoryRepositoryInterface;
use App\Repositories\Contracts\PostRepositoryInterface;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __construct(
        private readonly PostRepositoryInterface $postRepository,
        private readonly CategoryRepositoryInterface $categoryRepository,
    ) {}

    /**
     * صفحه اصلی سایت
     */
    public function index(): View
    {
        $latestPosts   = $this->postRepository->getPublished(6);
        $popularPosts  = $this->postRepository->getPopular(5);
        $topCategories = $this->categoryRepository->getWithPostCount()->take(5);

        return view('frontend.home', compact('latestPosts', 'popularPosts', 'topCategories'));
    }
}
