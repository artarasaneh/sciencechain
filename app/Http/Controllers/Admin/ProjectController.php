<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Project;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * مدیریت پروژه‌ها (نمونه‌کار) — ایجاد/ویرایش/حذف.
 */
class ProjectController extends Controller
{
    /**
     * لیست پروژه‌ها.
     *
     * @return View
     */
    public function index(): View
    {
        return view('admin.projects.index', ['projects' => Project::orderByDesc('id')->paginate(20)]);
    }

    /**
     * فرم ایجاد.
     *
     * @return View
     */
    public function create(): View
    {
        return view('admin.projects.form', ['project' => new Project(['status' => 'published'])]);
    }

    /**
     * ذخیره‌ی پروژه‌ی جدید.
     *
     * @param Request $request
     * @return RedirectResponse
     */
    public function store(Request $request): RedirectResponse
    {
        $project = Project::create($this->data($request, new Project()));
        return redirect()->route('admin.projects.edit', $project)->with('success', 'پروژه ایجاد شد.');
    }

    /**
     * فرم ویرایش.
     *
     * @param Project $project
     * @return View
     */
    public function edit(Project $project): View
    {
        return view('admin.projects.form', compact('project'));
    }

    /**
     * ذخیره‌ی ویرایش.
     *
     * @param Request $request
     * @param Project $project
     * @return RedirectResponse
     */
    public function update(Request $request, Project $project): RedirectResponse
    {
        $project->update($this->data($request, $project));
        return back()->with('success', 'پروژه ذخیره شد.');
    }

    /**
     * حذف.
     *
     * @param Project $project
     * @return RedirectResponse
     */
    public function destroy(Project $project): RedirectResponse
    {
        if ($project->featured_image) {
            Storage::disk('public')->delete($project->featured_image);
        }
        $project->delete();
        return redirect()->route('admin.projects.index')->with('success', 'پروژه حذف شد.');
    }

    /**
     * اعتبارسنجی و آماده‌سازی داده‌ی ذخیره.
     *
     * @param Request $request
     * @param Project $project
     * @return array<string,mixed>
     */
    private function data(Request $request, Project $project): array
    {
        $v = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'unique:projects,slug,' . ($project->id ?? 'NULL')],
            'excerpt' => ['nullable', 'string', 'max:1000'],
            'content' => ['nullable', 'string'],
            'status' => ['required', 'in:draft,published'],
            'published_at' => ['nullable', 'date'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'featured_image' => ['nullable', 'image', 'max:2048'],
        ], [
            // سقف PHP روی این هاست‌ها معمولاً ۲ مگابایت است؛ پیام خطای «failed to upload» مبهم بود
            'featured_image.uploaded' => 'بارگذاری تصویر ناموفق بود؛ حداکثر حجم مجاز ۲ مگابایت است.',
            'featured_image.max' => 'حجم تصویر نباید بیشتر از ۲ مگابایت باشد.',
            'featured_image.image' => 'فایل انتخاب‌شده تصویر معتبر نیست (JPG/PNG/GIF/WebP).',
        ]);
        $slug = trim((string) ($v['slug'] ?? ''));
        $slug = $slug !== '' ? Str::slug($slug, '-', null) ?: $slug : (Str::slug($v['title'], '-', null) ?: 'project-' . time());
        $data = [
            'title' => $v['title'], 'slug' => $slug, 'excerpt' => $v['excerpt'] ?? null, 'content' => $v['content'] ?? null,
            'status' => $v['status'], 'published_at' => $v['published_at'] ?? now(), 'sort_order' => (int) ($v['sort_order'] ?? 0),
            'user_id' => $project->user_id ?? auth()->id(),
        ];
        if ($request->hasFile('featured_image')) {
            if ($project->featured_image) {
                Storage::disk('public')->delete($project->featured_image);
            }
            $data['featured_image'] = $request->file('featured_image')->store('projects', 'public');
        }
        return $data;
    }
}
