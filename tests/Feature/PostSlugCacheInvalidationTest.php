<?php

use App\Models\Post;
use App\Models\User;
use App\Repositories\EloquentPostRepository;
use Illuminate\Support\Facades\Cache;

/**
 * 🐛 باگ واقعی (۲۰۲۶-۱۱-۱۴): EloquentPostRepository::findBySlug() نوشته را یک ساعت زیر
 * «posts.slug.{slug}» کش می‌کند، ولی باطل‌سازی فقط داخل متدهای create/update/delete همان
 * ریپازیتوری بود. هر ذخیره‌ای که از ریپازیتوری نگذرد (ذخیره‌ی مستقیم مدل، ذخیره از آرت‌منتور،
 * تغییر گروهی وضعیت) تا یک ساعت نسخه‌ی قدیمی را به بازدیدکننده نشان می‌داد.
 * رفع: رخداد saved/deleted خودِ مدل Post — تنها جایی که «هر» مسیر ذخیره از آن می‌گذرد.
 */
beforeEach(fn () => app(\App\Services\ThemeService::class)->activate('bootstrap-classic'));

function pscPost(): Post
{
    return Post::create([
        'user_id' => User::factory()->create()->id,
        'title' => 'عنوان اول', 'slug' => 'cache-bug', 'content' => '<p>متن</p>',
        'status' => 'published', 'published_at' => now()->subDay(),
    ]);
}

test('a direct model save (bypassing the repository) invalidates the slug cache', function () {
    $post = pscPost();
    $repo = app(EloquentPostRepository::class);

    // کش را با مقدار قدیمی گرم کن — همان کاری که یک بازدید از سایت می‌کند
    expect($repo->findBySlug('cache-bug')->title)->toBe('عنوان اول');
    expect(Cache::has('posts.slug.cache-bug'))->toBeTrue();

    // ذخیره‌ی مستقیم مدل، بدون عبور از ریپازیتوری
    $post->update(['title' => 'عنوان دوم']);

    expect(Cache::has('posts.slug.cache-bug'))->toBeFalse();
    expect($repo->findBySlug('cache-bug')->title)->toBe('عنوان دوم');
});

test('the visitor-facing post page shows the new title right after a direct save', function () {
    $post = pscPost();
    $this->get('/cache-bug')->assertOk()->assertSee('عنوان اول');

    $post->update(['title' => 'عنوان تازه']);

    $this->get('/cache-bug')->assertOk()->assertSee('عنوان تازه')->assertDontSee('عنوان اول');
});

test('changing the slug clears the old key too, so the old URL leaves nothing stale behind', function () {
    $post = pscPost();
    app(EloquentPostRepository::class)->findBySlug('cache-bug');
    expect(Cache::has('posts.slug.cache-bug'))->toBeTrue();

    $post->update(['slug' => 'cache-bug-new']);

    expect(Cache::has('posts.slug.cache-bug'))->toBeFalse();
    expect(app(EloquentPostRepository::class)->findBySlug('cache-bug'))->toBeNull();
    expect(app(EloquentPostRepository::class)->findBySlug('cache-bug-new'))->not->toBeNull();
});

test('deleting a post clears its slug cache', function () {
    $post = pscPost();
    app(EloquentPostRepository::class)->findBySlug('cache-bug');

    $post->delete();

    expect(Cache::has('posts.slug.cache-bug'))->toBeFalse();
});
