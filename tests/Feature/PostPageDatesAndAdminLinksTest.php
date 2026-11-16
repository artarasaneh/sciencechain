<?php

use App\Models\Module;
use App\Models\Page;
use App\Models\Post;
use App\Models\User;
use App\Modules\ModuleManager;
use App\Support\JalaliDate;
use Illuminate\Support\Facades\Cache;

/**
 * تاریخ انتشار/به‌روزرسانی نوشته و برگه + میان‌برهای ادمین — ۲۰۲۶-۱۱-۱۶.
 *
 * ۱. فیلدهای پویای تازه‌ی `updated`/`jupdated` (و منبع تازه‌ی `pages`) در رندرر.
 * ۲. تاریخ انتشار قابل ویرایش در فرم نوشته — عمداً بدون `after:now` چون
 *    مقاله‌های مهاجرت‌شده از وردپرس باید تاریخ گذشته بگیرند.
 * ۳. «ویرایش نوشته» در نوار ادمین فرانت (قبلاً فقط برگه داشت).
 */
beforeEach(function () {
    Cache::forget('active_modules');
    Module::updateOrCreate(
        ['slug' => 'art-mentor'],
        ['name' => 'ArtMentor', 'status' => 'active', 'path' => 'modules/ArtMentor', 'activated_at' => now()]
    );
    app(ModuleManager::class)->loadActive();
    view('artmentor::partials._render_functions')->render();
});

function pdAdmin(): User
{
    $u = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $u->assignRole('admin');

    return $u;
}

function pdPost(array $attrs = []): Post
{
    return Post::create(array_merge([
        'user_id' => User::factory()->create()->id, 'title' => 'نوشته', 'slug' => 'pd-post',
        'content' => '<p>متن</p>', 'status' => 'published', 'published_at' => '2025-08-02 10:00:00',
    ], $attrs));
}

// ─── ۱) فیلدهای پویا ───────────────────────────────────────────────────────

test('a post exposes both its publish date and its update date, in Jalali', function () {
    $post = pdPost();
    $post->forceFill(['updated_at' => '2026-01-20 08:00:00'])->save();
    $rec = ['source' => 'posts', 'model' => $post->fresh()];

    expect(pbLoopRecordField($rec, 'jdate'))->toBe(JalaliDate::format($post->published_at))
        ->and(pbLoopRecordField($rec, 'jupdated'))->toBe(JalaliDate::format($post->fresh()->updated_at))
        ->and(pbLoopRecordField($rec, 'updated'))->toBe('2026/01/20')
        // دو تاریخ باید واقعاً از هم جدا باشند، نه یکی
        ->and(pbLoopRecordField($rec, 'jupdated'))->not->toBe(pbLoopRecordField($rec, 'jdate'));
});

test('a page exposes the same date fields, with created_at as its publish date', function () {
    $page = Page::create(['title' => 'برگه', 'slug' => 'pd-page', 'content' => '', 'status' => 'published']);
    $page->forceFill(['created_at' => '2025-03-01 09:00:00', 'updated_at' => '2026-02-02 09:00:00'])->save();
    $rec = ['source' => 'pages', 'model' => $page->fresh()];

    expect(pbLoopRecordField($rec, 'jdate'))->toBe(JalaliDate::format($page->fresh()->created_at))
        ->and(pbLoopRecordField($rec, 'jupdated'))->toBe(JalaliDate::format($page->fresh()->updated_at))
        ->and(pbLoopRecordField($rec, 'title'))->toBe('برگه')
        ->and(pbLoopRecordField($rec, 'link'))->toBe(route('page.show', 'pd-page'));
});

test('fields a page has no real equivalent for stay empty instead of being faked', function () {
    $page = Page::create(['title' => 'برگه', 'slug' => 'pd-page2', 'content' => '', 'status' => 'published']);
    $rec = ['source' => 'pages', 'model' => $page];

    // قانون ۴.۵ «هانست گپ»
    expect(pbLoopRecordField($rec, 'author'))->toBeIn([null, ''])
        ->and(pbLoopRecordField($rec, 'price'))->toBeIn([null, '']);
});

test('saving a post moves its update date forward but leaves the publish date alone', function () {
    $post = pdPost();
    $publishedBefore = $post->published_at->toDateTimeString();
    $rec = fn () => ['source' => 'posts', 'model' => $post->fresh()];
    $updatedBefore = pbLoopRecordField($rec(), 'jupdated');

    $this->travel(2)->days();
    $post->update(['title' => 'عنوان تازه']);

    expect($post->fresh()->published_at->toDateTimeString())->toBe($publishedBefore)
        ->and(pbLoopRecordField($rec(), 'jupdated'))->not->toBe($updatedBefore);
});

// ─── ۲) تاریخ انتشار قابل ویرایش ───────────────────────────────────────────

test('an admin can set a publish date in the past', function () {
    $post = pdPost();

    $this->actingAs(pdAdmin())->put(route('admin.posts.update', $post), [
        'title' => $post->title, 'slug' => $post->slug, 'content' => $post->content,
        'status' => 'published', 'published_at' => '2019-04-15T12:30',
    ])->assertSessionHasNoErrors();

    expect($post->fresh()->published_at->format('Y-m-d H:i'))->toBe('2019-04-15 12:30');
});

test('an empty publish date leaves the existing one untouched', function () {
    $post = pdPost();

    $this->actingAs(pdAdmin())->put(route('admin.posts.update', $post), [
        'title' => $post->title, 'slug' => $post->slug, 'content' => $post->content,
        'status' => 'published', 'published_at' => '',
    ])->assertSessionHasNoErrors();

    expect($post->fresh()->published_at)->not->toBeNull()
        ->and($post->fresh()->published_at->format('Y-m-d'))->toBe('2025-08-02');
});

test('a nonsense publish date is refused', function () {
    $post = pdPost();

    $this->actingAs(pdAdmin())->put(route('admin.posts.update', $post), [
        'title' => $post->title, 'slug' => $post->slug, 'content' => $post->content,
        'status' => 'published', 'published_at' => 'یک روز قشنگ',
    ])->assertSessionHasErrors('published_at');
});

test('the edit form shows the publish date input and a Jalali hint', function () {
    $post = pdPost();

    $html = $this->actingAs(pdAdmin())->get(route('admin.posts.edit', $post))->assertOk()->getContent();

    expect($html)->toContain('name="published_at"')
        ->toContain(JalaliDate::format($post->published_at))
        ->toContain('آخرین به‌روزرسانی');
});

// ─── ۳) نوار ادمین فرانت ───────────────────────────────────────────────────

test('the front admin bar offers post edit links on a post page', function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $post = pdPost(['slug' => 'pd-bar-post']);

    $html = $this->actingAs(pdAdmin())->get(route('blog.show', $post->slug))->assertOk()->getContent();

    expect($html)->toContain('ویرایش نوشته')
        ->toContain(route('admin.posts.edit', $post))
        ->toContain('دیدگاه‌های این نوشته');
});

test('a plain visitor never sees the admin bar', function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $post = pdPost(['slug' => 'pd-bar-guest']);

    $html = $this->get(route('blog.show', $post->slug))->assertOk()->getContent();

    expect($html)->not->toContain('ویرایش نوشته')->not->toContain('atAdminToolbar');
});
