<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\ProjectCategory;
use App\Support\ProjectArchiveSettings;
use Artesaos\SEOTools\Facades\SEOMeta;
use Illuminate\View\View;

/**
 * نمایش پروژه‌های یک دسته‌بندی با slug — عیناً الگوی `Front\CategoryController` (وبلاگ)،
 * یکسان‌سازی ۲۰۲۶-۱۰-۲۰ (تصمیم کاربر: taxonomy کامل پروژه‌ها).
 */
class ProjectCategoryController extends Controller
{
    public function show(string $slug): View
    {
        $category = ProjectCategory::where('slug', $slug)->first();

        abort_if($category === null || ! $category->is_active, 404);

        $projects = ProjectArchiveSettings::orderedQuery($category->projects()->published())
            ->paginate(ProjectArchiveSettings::postsPerPage());

        SEOMeta::setTitle($category->meta_title ?: $category->name);
        SEOMeta::setDescription($category->meta_description ?: "پروژه‌های دسته‌بندی {$category->name}");
        \App\Support\ArchiveSeo::apply($projects, $category->name);
        \App\Support\SeoContext::set('project_category', ['term' => $category->name, 'title' => $category->name, 'has_desc' => trim((string) $category->meta_description) !== '']); // canonical/prev/next/«صفحه N» — سئو فاز ۲

        return view('frontend.project-category.show', compact('category', 'projects'));
    }
}
