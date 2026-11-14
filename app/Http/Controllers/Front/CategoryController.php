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
     * نمایش پست‌های یک دسته‌بندی با slug. ۲۰۲۶-۱۰-۲۰ (تصمیم کاربر، یکسان‌سازی): «تعداد پست‌ها در هر
     * صفحه» هم مثل /blog از تنظیمات «وبلاگ ‹ تنظیمات بایگانی» می‌آید (قبلاً ۱۲ کدشده بود).
     */
    public function show(string $slug): View
    {
        $category = $this->categoryRepository->findBySlug($slug);

        abort_if($category === null || ! $category->is_active, 404);

        $posts = $this->postRepository->getByCategory($category->id, \App\Support\BlogArchiveSettings::postsPerPage());

        SEOMeta::setTitle($category->meta_title ?: $category->name);
        SEOMeta::setDescription($category->meta_description ?: "مطالب دسته‌بندی {$category->name}");
        \App\Support\ArchiveSeo::apply($posts, $category->name);
        \App\Support\SeoContext::set('category', ['term' => $category->name, 'title' => $category->name, 'excerpt' => \App\Support\SeoContext::excerpt($category->description ?? ''), 'has_desc' => trim((string) $category->meta_description) !== '']); // canonical/prev/next/«صفحه N» — سئو فاز ۲

        // ۲۰۲۶-۱۱-۱۰ — «قالب بایگانی دسته (آرت‌منتور)»: ویجت‌های پویا (عنوان/«محتوای نوشته» = توضیحات دسته) از
        // $loopRecord و ویجت «نوشته‌ها» با «نوشته‌های دسته‌ی جاری» از request attribute همین دسته را می‌خوانند.
        $templatePage = $this->archiveTemplatePage();
        if ($templatePage !== null) {
            request()->attributes->set('pb_current_category', $category);
            request()->attributes->set('pb_archive_per_page', \App\Support\BlogArchiveSettings::postsPerPage());

            return view('artmentor::category-archive', ['page' => $templatePage, 'category' => $category]);
        }

        return view('frontend.category.show', compact('category', 'posts'));
    }

    /**
     * برگه‌ی «قالب بایگانی دسته» (فقط وقتی آرت‌منتور فعال است و برگه واقعاً محتوای آرت‌منتوری دارد).
     */
    private function archiveTemplatePage(): ?\App\Models\Page
    {
        $id = \App\Support\BlogArchiveSettings::templatePageId();
        if ($id === null || ! module_active('art-mentor') || ! view()->exists('artmentor::category-archive')) {
            return null;
        }
        $page = \App\Models\Page::find($id);

        return ($page && ! empty($page->config['containers'])) ? $page : null;
    }
}
