<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\ProjectTag;
use App\Support\ProjectArchiveSettings;
use Artesaos\SEOTools\Facades\SEOMeta;
use Illuminate\View\View;

/**
 * نمایش پروژه‌های یک برچسب با slug — عیناً الگوی `Front\TagController` (وبلاگ)،
 * یکسان‌سازی ۲۰۲۶-۱۰-۲۰ (تصمیم کاربر: taxonomy کامل پروژه‌ها).
 */
class ProjectTagController extends Controller
{
    public function show(string $slug): View
    {
        $tag = ProjectTag::where('slug', $slug)->firstOrFail();

        $projects = ProjectArchiveSettings::orderedQuery(
            Project::published()->whereHas('tags', fn ($q) => $q->where('project_tags.id', $tag->id))
        )->paginate(ProjectArchiveSettings::postsPerPage());

        SEOMeta::setTitle("برچسب: {$tag->name}");
        SEOMeta::setDescription("پروژه‌های با برچسب {$tag->name}");
        \App\Support\ArchiveSeo::apply($projects, $tag->name);
        \App\Support\SeoContext::set('project_tag', ['term' => $tag->name, 'title' => $tag->name]); // canonical/prev/next/«صفحه N» — سئو فاز ۲

        return view('frontend.project-tag.show', compact('tag', 'projects'));
    }
}
