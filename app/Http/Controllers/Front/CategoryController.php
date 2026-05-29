<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Repositories\Contracts\CategoryRepositoryInterface;
use App\Repositories\Contracts\PostRepositoryInterface;
use Artesaos\SEOTools\Facades\SEOMeta;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function __construct(
        private readonly CategoryRepositoryInterface $categoryRepository,
        private readonly PostRepositoryInterface $postRepository,
    ) {}

    /**
     * نمایش پست‌های یک دسته‌بندی با slug
     */
    public function show(string $slug): View
    {
        $category = $this->categoryRepository->findBySlug($slug);

        abort_if($category === null || ! $category->is_active, 404);

        $posts = $this->postRepository->getByCategory($category->id, 12);

        SEOMeta::setTitle($category->meta_title ?: $category->name);
        SEOMeta::setDescription($category->meta_description ?: "مطالب دسته‌بندی {$category->name}");

        return view('frontend.category.show', compact('category', 'posts'));
    }
}
