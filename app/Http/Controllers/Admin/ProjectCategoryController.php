<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProjectCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * مدیریت دسته‌بندی «پروژه‌ها» — عیناً الگوی `TagController` ادمین (مستقیم Eloquent، بدون
 * repository)؛ برخلاف `CategoryController` وبلاگ، منطق والد/circular-reference ندارد چون
 * دسته‌بندی پروژه‌ها تخت است (تصمیم کاربر ۲۰۲۶-۱۰-۲۰).
 */
class ProjectCategoryController extends Controller
{
    /**
     * لیست دسته‌بندی‌ها با تعداد پروژه‌ی هر کدام.
     */
    public function index(Request $request): View
    {
        $allowedSorts = ['name', 'order_column', 'created_at', 'projects_count'];
        $sortBy  = in_array($request->get('sort_by'), $allowedSorts, true)
            ? $request->get('sort_by')
            : 'order_column';
        $sortDir = $request->get('sort_dir') === 'desc' ? 'desc' : 'asc';

        $categories = ProjectCategory::withCount('projects')
            ->orderBy($sortBy, $sortDir)
            ->paginate(20)
            ->withQueryString();

        return view('admin.project-categories.index', compact('categories'));
    }

    public function create(): View
    {
        return view('admin.project-categories.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->rules(), $this->messages());

        ProjectCategory::create($data);

        return redirect()
            ->route('admin.project-categories.index')
            ->with('success', 'دسته‌بندی با موفقیت ایجاد شد.');
    }

    public function edit(ProjectCategory $projectCategory): View
    {
        return view('admin.project-categories.edit', ['category' => $projectCategory]);
    }

    public function update(Request $request, ProjectCategory $projectCategory): RedirectResponse
    {
        $data = $request->validate($this->rules($projectCategory->id), $this->messages());

        $projectCategory->update($data);

        return redirect()
            ->route('admin.project-categories.index')
            ->with('success', 'دسته‌بندی با موفقیت به‌روزرسانی شد.');
    }

    /**
     * حذف دسته‌بندی — اگر پروژه‌ی فعال داشته باشد حذف نمی‌شود (عیناً `CategoryController` وبلاگ).
     */
    public function destroy(ProjectCategory $projectCategory): RedirectResponse
    {
        $projectCount = $projectCategory->projects()->count();
        if ($projectCount > 0) {
            return back()->withErrors([
                'delete' => "این دسته‌بندی دارای {$projectCount} پروژه است. ابتدا پروژه‌ها را به دسته دیگری منتقل کنید.",
            ]);
        }

        $projectCategory->delete();

        return redirect()
            ->route('admin.project-categories.index')
            ->with('success', 'دسته‌بندی با موفقیت حذف شد.');
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(?int $ignoreId = null): array
    {
        return [
            'name'        => ['required', 'string', 'min:2', 'max:100'],
            'slug'        => ['nullable', 'string', 'max:120', Rule::unique('project_categories', 'slug')->ignore($ignoreId)],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active'   => ['nullable', 'boolean'],
            'order_column' => ['nullable', 'integer', 'min:0'],
            'meta_title'       => ['nullable', 'string', 'max:60'],
            'meta_description' => ['nullable', 'string', 'max:160'],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function messages(): array
    {
        return [
            'name.required'     => 'نام دسته‌بندی الزامی است.',
            'name.min'          => 'نام دسته‌بندی باید حداقل ۲ کاراکتر باشد.',
            'name.max'          => 'نام دسته‌بندی نباید بیشتر از ۱۰۰ کاراکتر باشد.',
            'slug.unique'       => 'این slug قبلاً استفاده شده است.',
            'slug.max'          => 'slug نباید بیشتر از ۱۲۰ کاراکتر باشد.',
            'order_column.integer' => 'ترتیب باید عدد صحیح باشد.',
            'meta_title.max'       => 'عنوان SEO نباید بیشتر از ۶۰ کاراکتر باشد.',
            'meta_description.max' => 'توضیحات SEO نباید بیشتر از ۱۶۰ کاراکتر باشد.',
        ];
    }
}
