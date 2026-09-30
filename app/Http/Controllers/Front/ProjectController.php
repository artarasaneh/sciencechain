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
        $perPage = max(1, min(50, (int) Setting::get('bootstrap_theme_project_posts_per_page', 6)));
        $order = Setting::get('bootstrap_theme_project_order', 'default');
        $order = in_array($order, ['asc', 'desc'], true) ? $order : 'desc';
        $by = Setting::get('bootstrap_theme_project_orderby', 'default');
        $q = Project::published();
        match ($by) {
            'title' => $q->orderBy('title', $order),
            'id' => $q->orderBy('id', $order),
            'menu_order' => $q->orderBy('sort_order', $order === 'desc' ? 'desc' : 'asc')->orderByDesc('id'),
            'random' => $q->inRandomOrder(),
            default => $q->orderBy('published_at', $order),
        };
        return view('frontend.projects.index', ['projects' => $q->paginate($perPage)]);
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
        $project = Project::published()->where('slug', $slug)->firstOrFail();
        $related = Project::published()->where('id', '!=', $project->id)->orderByDesc('published_at')->limit(6)->get();
        $prev = Project::published()->where('published_at', '<', $project->published_at)->orderByDesc('published_at')->first();
        $next = Project::published()->where('published_at', '>', $project->published_at)->orderBy('published_at')->first();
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
