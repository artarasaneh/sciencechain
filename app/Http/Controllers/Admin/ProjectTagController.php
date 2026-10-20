<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProjectTag;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** مدیریت برچسب «پروژه‌ها» — عیناً الگوی `TagController` وبلاگ. */
class ProjectTagController extends Controller
{
    public function index(Request $request): View
    {
        $allowedSorts = ['name', 'created_at', 'projects_count'];
        $sortBy  = in_array($request->get('sort_by'), $allowedSorts, true)
            ? $request->get('sort_by')
            : 'name';
        $sortDir = $request->get('sort_dir') === 'desc' ? 'desc' : 'asc';

        $tags = ProjectTag::withCount('projects')
            ->orderBy($sortBy, $sortDir)
            ->paginate(20)
            ->withQueryString();

        return view('admin.project-tags.index', compact('tags'));
    }

    public function create(): View
    {
        return view('admin.project-tags.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->rules(), $this->messages());

        ProjectTag::create($data);

        return redirect()
            ->route('admin.project-tags.index')
            ->with('success', 'برچسب با موفقیت ایجاد شد.');
    }

    public function edit(ProjectTag $projectTag): View
    {
        return view('admin.project-tags.edit', ['tag' => $projectTag]);
    }

    public function update(Request $request, ProjectTag $projectTag): RedirectResponse
    {
        $data = $request->validate($this->rules($projectTag->id), $this->messages());

        $projectTag->update($data);

        return redirect()
            ->route('admin.project-tags.index')
            ->with('success', 'برچسب با موفقیت به‌روزرسانی شد.');
    }

    /** حذف برچسب (ارتباط pivot به صورت خودکار پاک می‌شود). */
    public function destroy(ProjectTag $projectTag): RedirectResponse
    {
        $projectTag->projects()->detach();
        $projectTag->delete();

        return redirect()
            ->route('admin.project-tags.index')
            ->with('success', 'برچسب با موفقیت حذف شد.');
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(?int $ignoreId = null): array
    {
        return [
            'name'        => ['required', 'string', 'min:2', 'max:50'],
            'slug'        => ['nullable', 'string', 'max:60', Rule::unique('project_tags', 'slug')->ignore($ignoreId)],
            'description' => ['nullable', 'string', 'max:300'],
            'color'       => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function messages(): array
    {
        return [
            'name.required' => 'نام برچسب الزامی است.',
            'name.min'      => 'نام برچسب باید حداقل ۲ کاراکتر باشد.',
            'name.max'      => 'نام برچسب نباید بیشتر از ۵۰ کاراکتر باشد.',
            'slug.unique'   => 'این slug قبلاً استفاده شده است.',
            'color.regex'   => 'رنگ باید در فرمت هگز باشد (مثال: #FF5733).',
        ];
    }
}
