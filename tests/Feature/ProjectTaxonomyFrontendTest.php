<?php

use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\ProjectTag;
use App\Models\Setting;
use App\Models\User;

/**
 * ۲۰۲۶-۱۰-۲۰ (تصمیم کاربر: ساخت کامل taxonomy پروژه‌ها) — صفحات فرانت‌اند جدید
 * `/projects/cat/{slug}` و `/projects/tags/{slug}` + رندر واقعی دسته‌بندی/برچسب در تک‌پروژه،
 * عیناً الگوی CategoryTagArchiveUnificationTest.php (وبلاگ).
 */
function ptfActingAdmin($test): void
{
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');
    $test->actingAs($admin);
}

function ptfCreatePublishedProjects($n, ?int $categoryId = null): \Illuminate\Support\Collection
{
    return collect(range(1, $n))->map(function ($i) use ($categoryId) {
        $project = Project::create([
            'title' => 'پروژه یکسان‌سازی ' . $i,
            'slug' => 'ptf-proj-' . $i . '-' . uniqid(),
            'content' => '<p>محتوای پروژه ' . $i . '</p>',
            'status' => 'published',
            'project_category_id' => $categoryId,
            'published_at' => now()->subMinutes($i),
        ]);
        $project->forceFill(['created_at' => now()->subMinutes($i)])->save();

        return $project;
    });
}

test('a project category page follows the real project-archive sidebar and pattern settings', function () {
    ptfActingAdmin($this);
    $cat = ProjectCategory::create(['name' => 'دسته یکسان‌سازی', 'slug' => 'ptf-cat-' . uniqid()]);
    ptfCreatePublishedProjects(2, $cat->id);

    Setting::set('bootstrap_theme_project_sidebar', 'right');
    Setting::set('bootstrap_theme_project_pattern', 'pattern-3');

    $html = $this->get('/projects/cat/' . $cat->slug)->assertOk()->getContent();
    expect($html)->toContain('<aside class="col-lg-3 bs-sbl-col bs-sbl-right"')
        ->toContain('bs-proj-card-compact');
});

test('a project tag page follows the real project-archive settings and shows the real tag color/description', function () {
    ptfActingAdmin($this);
    $tag = ProjectTag::create(['name' => 'یکسان‌سازی', 'slug' => 'ptf-tag-' . uniqid(), 'color' => '#00aabb', 'description' => 'توضیح واقعی برچسب پروژه']);
    $projects = ptfCreatePublishedProjects(2);
    $projects->each(fn ($p) => $p->tags()->attach($tag->id));

    Setting::set('bootstrap_theme_project_sidebar', 'left');

    $html = $this->get('/projects/tags/' . $tag->slug)->assertOk()->getContent();
    expect($html)->toContain('<aside class="col-lg-3 bs-sbl-col bs-sbl-left"')
        ->toContain('background:#00aabb')->toContain('#یکسان‌سازی')
        ->toContain('توضیح واقعی برچسب پروژه');
});

test('project category description shows above the grid; posts-per-page setting is respected (previously hardcoded)', function () {
    ptfActingAdmin($this);
    $cat = ProjectCategory::create(['name' => 'دسته صفحه‌بندی', 'slug' => 'ptf-page-cat-' . uniqid(), 'description' => 'توضیح واقعی']);
    ptfCreatePublishedProjects(3, $cat->id);

    $html = $this->get('/projects/cat/' . $cat->slug)->assertOk()->getContent();
    expect(strpos($html, 'توضیح واقعی'))->toBeLessThan(strpos($html, 'id="bsProjGrid"'));

    Setting::set('bootstrap_theme_project_posts_per_page', '1');
    $html = $this->get('/projects/cat/' . $cat->slug)->getContent();
    expect(substr_count($html, 'card h-100 border-0 shadow-sm bs-proj-post'))->toBe(1)
        ->and($html)->toContain('page=2')->toContain('page=3');
});

test('an inactive project category 404s; a non-existent project tag 404s', function () {
    ptfActingAdmin($this);
    $cat = ProjectCategory::create(['name' => 'غیرفعال', 'slug' => 'ptf-inactive-' . uniqid(), 'is_active' => false]);

    $this->get('/projects/cat/' . $cat->slug)->assertStatus(404);
    $this->get('/projects/tags/ptf-no-such-tag-' . uniqid())->assertStatus(404);
});

test('a single project page renders its real category link and tags (previously a dead Honest-Gap checkbox)', function () {
    ptfActingAdmin($this);
    $cat = ProjectCategory::create(['name' => 'دسته تک‌پروژه', 'slug' => 'ptf-single-cat-' . uniqid()]);
    $tag = ProjectTag::create(['name' => 'تگ تک‌پروژه', 'slug' => 'ptf-single-tag-' . uniqid(), 'color' => '#123456']);
    $project = ptfCreatePublishedProjects(1, $cat->id)->first();
    $project->tags()->attach($tag->id);

    $html = $this->get('/projects/' . $project->slug)->assertOk()->getContent();
    expect($html)->toContain('data-bs-ps="categories"')->toContain('دسته تک‌پروژه')
        ->toContain('data-bs-ps="tags"')->toContain('background:#123456')->toContain('#تگ تک‌پروژه');

    // توگل «ویژگی‌ها» را خالی کن — واقعاً باید مخفی شوند (نه فقط چک‌باکس بی‌اثر)
    Setting::set('bootstrap_theme_project_single_features', json_encode(['date'], JSON_UNESCAPED_UNICODE));
    $html = $this->get('/projects/' . $project->slug)->getContent();
    expect($html)->toMatch('/data-bs-ps="categories"\s+style="display:none"/')
        ->toMatch('/data-bs-ps="tags"\s+style="display:none"/');
});
