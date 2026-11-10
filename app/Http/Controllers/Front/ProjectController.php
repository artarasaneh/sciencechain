<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Setting;
use Illuminate\View\View;

/**
 * «پروژه‌ها» (نمونه‌کار) در سایت — بایگانی و تک‌پروژه؛ تنظیمات از «سفارشی‌سازی قالب ‹ پروژه‌ها».
 */
class ProjectController extends Controller
{
    /**
     * بایگانی پروژه‌ها.
     *
     * @return View
     */
    public function index(): View
    {
        abort_if($this->disabled() || ! view()->exists('frontend.projects.index'), 404); // قالب فعال ممکن است صفحه‌ی پروژه نداشته باشد
        $q = \App\Support\ProjectArchiveSettings::orderedQuery(Project::published());
        $projects = $q->paginate(\App\Support\ProjectArchiveSettings::postsPerPage());
        \App\Support\ArchiveSeo::apply($projects, \App\Support\ProjectArchiveSettings::archiveTitle()); // سئو فاز ۲

        return view('frontend.projects.index', ['projects' => $projects]);
    }

    /**
     * تک‌پروژه.
     *
     * @param string $slug
     * @return View
     */
    public function show(string $slug): View
    {
        abort_if($this->disabled() || ! view()->exists('frontend.projects.show'), 404);
        $project = Project::published()->where('slug', $slug)->with(['category', 'tags'])->firstOrFail();
        $related = Project::published()->where('id', '!=', $project->id)->orderByDesc('published_at')->limit(6)->get();
        $prev = Project::published()->where('published_at', '<', $project->published_at)->orderByDesc('published_at')->first();
        $next = Project::published()->where('published_at', '>', $project->published_at)->orderBy('published_at')->first();
        \App\Support\SeoContext::set('project', ['title' => $project->title, 'excerpt' => \App\Support\SeoContext::excerpt($project->excerpt ?? $project->content ?? ''), 'category' => $project->category?->name]);

        // تک‌پروژه هیچ متای توضیحات/canonical/OG نداشت (فقط عنوان) ⇒ همان الگوی نوشته‌ها (PostController::show)
        $description = trim(mb_substr(trim(preg_replace('/\s+/u', ' ', strip_tags((string) ($project->excerpt ?: $project->content)))), 0, 160));
        $url = route('projects.show', $project->slug);
        \Artesaos\SEOTools\Facades\SEOMeta::setTitle($project->title);
        if ($description !== '') {
            \Artesaos\SEOTools\Facades\SEOMeta::setDescription($description);
            \Artesaos\SEOTools\Facades\OpenGraph::setDescription($description);
        }
        \Artesaos\SEOTools\Facades\SEOMeta::setCanonical($url);
        \Artesaos\SEOTools\Facades\OpenGraph::setTitle($project->title);
        \Artesaos\SEOTools\Facades\OpenGraph::setUrl($url);
        if ($project->featured_image) {
            \Artesaos\SEOTools\Facades\OpenGraph::addImage(asset('storage/' . $project->featured_image));
        }

        return view('frontend.projects.show', compact('project', 'related', 'prev', 'next'));
    }

    /**
     * «غیرفعال کردن پروژه‌ها».
     *
     * @return bool
     */
    private function disabled(): bool
    {
        return filter_var(Setting::get('bootstrap_theme_project_module_disabled', false), FILTER_VALIDATE_BOOLEAN);
    }
}
