<?php

use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\ProjectTag;
use App\Models\User;

/**
 * ۲۰۲۶-۱۰-۲۰ (تصمیم کاربر: ساخت کامل taxonomy پروژه‌ها) — اولین Pest coverage مسیرهای ادمین
 * ProjectCategoryController/ProjectTagController، عیناً الگوی WidgetAdminCrudTest.php/تست‌های
 * ادمین Category/Tag وبلاگ.
 */
function ptacAdmin($test): User
{
    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');
    $test->actingAs($admin);

    return $admin;
}

// -------------------------------------------------------------------------
// ProjectCategoryController
// -------------------------------------------------------------------------

test('creating a project category with a valid name succeeds and stores it', function () {
    ptacAdmin($this);

    $this->post(route('admin.project-categories.store'), ['name' => 'طراحی وب'])
        ->assertRedirect(route('admin.project-categories.index'));

    expect(ProjectCategory::where('name', 'طراحی وب')->exists())->toBeTrue();
});

test('creating a project category rejects a duplicate slug', function () {
    ptacAdmin($this);
    ProjectCategory::create(['name' => 'اول', 'slug' => 'ptac-dup']);

    $this->post(route('admin.project-categories.store'), ['name' => 'دوم', 'slug' => 'ptac-dup'])
        ->assertSessionHasErrors('slug');
});

test('updating a project category succeeds; route-model binding resolves the multi-word param', function () {
    ptacAdmin($this);
    $cat = ProjectCategory::create(['name' => 'قبل']);

    $this->put(route('admin.project-categories.update', $cat), ['name' => 'بعد'])
        ->assertRedirect(route('admin.project-categories.index'));

    expect($cat->refresh()->name)->toBe('بعد');
});

test('a project category with an active project cannot be destroyed', function () {
    ptacAdmin($this);
    $cat = ProjectCategory::create(['name' => 'دسته با پروژه']);
    Project::create(['title' => 'پروژه تست', 'slug' => 'ptac-proj-' . uniqid(), 'status' => 'published', 'project_category_id' => $cat->id]);

    $this->delete(route('admin.project-categories.destroy', $cat))->assertSessionHasErrors('delete');
    expect(ProjectCategory::find($cat->id))->not->toBeNull();
});

test('a project category with no projects is destroyed', function () {
    ptacAdmin($this);
    $cat = ProjectCategory::create(['name' => 'دسته خالی']);

    $this->delete(route('admin.project-categories.destroy', $cat))->assertRedirect(route('admin.project-categories.index'));
    expect(ProjectCategory::find($cat->id))->toBeNull();
});

// -------------------------------------------------------------------------
// ProjectTagController
// -------------------------------------------------------------------------

test('creating a project tag with a valid color succeeds', function () {
    ptacAdmin($this);

    $this->post(route('admin.project-tags.store'), ['name' => 'React', 'color' => '#61dafb'])
        ->assertRedirect(route('admin.project-tags.index'));

    expect(ProjectTag::where('name', 'React')->first()->color)->toBe('#61dafb');
});

test('creating a project tag rejects an invalid color format', function () {
    ptacAdmin($this);

    $this->post(route('admin.project-tags.store'), ['name' => 'Vue', 'color' => 'blue'])
        ->assertSessionHasErrors('color');
});

test('destroying a project tag detaches it from projects first', function () {
    ptacAdmin($this);
    $tag = ProjectTag::create(['name' => 'حذف‌شدنی']);
    $project = Project::create(['title' => 'پ', 'slug' => 'ptac-proj2-' . uniqid(), 'status' => 'published']);
    $project->tags()->attach($tag->id);

    $this->delete(route('admin.project-tags.destroy', $tag))->assertRedirect(route('admin.project-tags.index'));
    expect(ProjectTag::find($tag->id))->toBeNull()
        ->and($project->tags()->count())->toBe(0);
});

// -------------------------------------------------------------------------
// ProjectController ‹ category/tags assignment
// -------------------------------------------------------------------------

test('creating a project with a category and tags persists both relations', function () {
    ptacAdmin($this);
    $cat = ProjectCategory::create(['name' => 'موبایل']);
    $tag1 = ProjectTag::create(['name' => 'Flutter']);
    $tag2 = ProjectTag::create(['name' => 'iOS']);

    $this->post(route('admin.projects.store'), [
        'title' => 'اپ موبایل', 'status' => 'published',
        'project_category_id' => $cat->id, 'tags' => [$tag1->id, $tag2->id],
    ])->assertRedirect();

    $project = Project::where('title', 'اپ موبایل')->first();
    expect($project->project_category_id)->toBe($cat->id)
        ->and($project->tags->pluck('id')->sort()->values()->all())->toBe([$tag1->id, $tag2->id]);
});

test('updating a project replaces its tags via sync (not append)', function () {
    ptacAdmin($this);
    $tag1 = ProjectTag::create(['name' => 'قدیمی']);
    $tag2 = ProjectTag::create(['name' => 'جدید']);
    $project = Project::create(['title' => 'پ۲', 'slug' => 'ptac-proj3-' . uniqid(), 'status' => 'published']);
    $project->tags()->attach($tag1->id);

    $this->put(route('admin.projects.update', $project), [
        'title' => 'پ۲', 'status' => 'published', 'tags' => [$tag2->id],
    ])->assertRedirect();

    expect($project->tags()->pluck('project_tags.id')->all())->toBe([$tag2->id]);
});

test('the project edit form shows real categories/tags options and pre-selects the current ones', function () {
    ptacAdmin($this);
    $cat = ProjectCategory::create(['name' => 'گرافیک']);
    $tag = ProjectTag::create(['name' => 'Logo', 'color' => '#ff0000']);
    $project = Project::create(['title' => 'طرح لوگو', 'slug' => 'ptac-proj4-' . uniqid(), 'status' => 'published', 'project_category_id' => $cat->id]);
    $project->tags()->attach($tag->id);

    $html = $this->get(route('admin.projects.edit', $project))->assertOk()->getContent();
    expect($html)->toContain('گرافیک')->toContain('Logo')
        ->toContain('value="' . $cat->id . '" selected')
        ->toContain('value="' . $tag->id . '"')->toContain('checked');
});
