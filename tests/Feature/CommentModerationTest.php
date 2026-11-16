<?php

use App\Models\Comment;
use App\Models\Page;
use App\Models\Post;
use App\Models\Setting;
use App\Models\User;
use App\Support\CommentSettings;

/**
 * تعدیل دیدگاه‌ها — ۲۰۲۶-۱۱-۱۶.
 *
 * ۱) 🐛 دو تیک «اجازه ارسال دیدگاه» و «نیاز به تأیید دیدگاه» در صفحه‌ی تنظیمات
 *    ادمین وجود داشتند و ذخیره می‌شدند ولی هیچ کدی آن‌ها را نمی‌خواند.
 * ۲) پنل ادمین عملیات گروهی نداشت ⇒ تأیید یک دسته‌ی بزرگ عملاً ممکن نبود.
 */
function cmPost(): Post
{
    return Post::create([
        'user_id' => User::factory()->create()->id, 'title' => 'ن', 'slug' => 'cm-post-' . uniqid(),
        'content' => 'x', 'status' => 'published', 'is_commentable' => true, 'published_at' => now()->subDay(),
    ]);
}

function cmPage(): Page
{
    return Page::create([
        'title' => 'ب', 'slug' => 'cm-page-' . uniqid(), 'content' => '',
        'status' => 'published', 'is_commentable' => true,
    ]);
}

function cmAdmin(): User
{
    $u = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $u->assignRole('admin');

    return $u;
}

// ─── تنظیمات ────────────────────────────────────────────────────────────────

test('by default comments are allowed and need approval', function () {
    expect(CommentSettings::allowed())->toBeTrue()
        ->and(CommentSettings::needsApproval())->toBeTrue()
        ->and(CommentSettings::initialStatus())->toBe('pending');
});

test('turning off allow_comments refuses the submission', function () {
    Setting::set('allow_comments', '0');

    $this->actingAs(User::factory()->create())
        ->post(route('comments.store'), ['post_id' => cmPost()->id, 'content' => 'نباید ثبت شود'])
        ->assertSessionHasErrors('content');

    expect(Comment::count())->toBe(0);
});

test('turning off require_comment_approval publishes a new comment straight away', function () {
    Setting::set('require_comment_approval', '0');

    expect(CommentSettings::initialStatus())->toBe('approved');

    $this->actingAs(User::factory()->create())
        ->post(route('comments.store'), ['post_id' => cmPost()->id, 'content' => 'باید مستقیم منتشر شود']);

    expect(Comment::first()->status)->toBe('approved');
});

test('with approval on, a new comment waits as pending', function () {
    Setting::set('require_comment_approval', '1');

    $this->actingAs(User::factory()->create())
        ->post(route('comments.store'), ['post_id' => cmPost()->id, 'content' => 'باید منتظر بماند']);

    expect(Comment::first()->status)->toBe('pending');
});

test('the legacy comment_moderation key is still honoured as a fallback', function () {
    // سایت‌هایی که با سیدر قدیمی بالا آمده‌اند و مدیرشان صفحه‌ی تنظیمات را ذخیره نکرده
    Setting::set('comment_moderation', '0');

    expect(CommentSettings::needsApproval())->toBeFalse();

    // ولی کلید رسمی همیشه اولویت دارد
    Setting::set('require_comment_approval', '1');

    expect(CommentSettings::needsApproval())->toBeTrue();
});

// ─── عملیات گروهی ───────────────────────────────────────────────────────────

test('bulk approve changes only the selected rows', function () {
    $post = cmPost();
    $a = Comment::create(['post_id' => $post->id, 'author_name' => 'a', 'content' => 'یک', 'status' => 'pending']);
    $b = Comment::create(['post_id' => $post->id, 'author_name' => 'b', 'content' => 'دو', 'status' => 'pending']);

    $this->actingAs(cmAdmin())
        ->post(route('admin.comments.bulk'), ['action' => 'approve', 'ids' => [$a->id]])
        ->assertRedirect();

    expect($a->fresh()->status)->toBe('approved')
        ->and($b->fresh()->status)->toBe('pending');
});

test('all=1 applies to every row matching the current filter, not just one page', function () {
    $post = cmPost();
    foreach (range(1, 25) as $i) {
        Comment::create(['post_id' => $post->id, 'author_name' => 'n', 'content' => "متن {$i}", 'status' => 'pending']);
    }
    $spam = Comment::create(['post_id' => $post->id, 'author_name' => 'n', 'content' => 'اسپم', 'status' => 'spam']);

    $this->actingAs(cmAdmin())
        ->post(route('admin.comments.bulk'), ['action' => 'approve', 'all' => 1, 'status' => 'pending'])
        ->assertRedirect();

    expect(Comment::where('status', 'approved')->count())->toBe(25)
        ->and($spam->fresh()->status)->toBe('spam');
});

test('the type filter separates page comments from post comments', function () {
    $onPost = Comment::create(['post_id' => cmPost()->id, 'author_name' => 'n', 'content' => 'نوشته', 'status' => 'pending']);
    $onPage = Comment::create(['page_id' => cmPage()->id, 'author_name' => 'n', 'content' => 'برگه', 'status' => 'pending']);

    $this->actingAs(cmAdmin())
        ->post(route('admin.comments.bulk'), ['action' => 'approve', 'all' => 1, 'type' => 'pages']);

    expect($onPage->fresh()->status)->toBe('approved')
        ->and($onPost->fresh()->status)->toBe('pending');
});

test('bulk delete soft-deletes and bulk pending sends rows back to the queue', function () {
    $post = cmPost();
    $a = Comment::create(['post_id' => $post->id, 'author_name' => 'a', 'content' => 'یک', 'status' => 'approved']);
    $b = Comment::create(['post_id' => $post->id, 'author_name' => 'b', 'content' => 'دو', 'status' => 'approved']);

    $admin = cmAdmin();

    $this->actingAs($admin)->post(route('admin.comments.bulk'), ['action' => 'pending', 'ids' => [$a->id]]);
    expect($a->fresh()->status)->toBe('pending');

    $this->actingAs($admin)->post(route('admin.comments.bulk'), ['action' => 'delete', 'ids' => [$b->id]]);
    expect(Comment::find($b->id))->toBeNull()
        ->and(Comment::withTrashed()->find($b->id))->not->toBeNull();
});

test('an empty selection does nothing instead of hitting every row', function () {
    $c = Comment::create(['post_id' => cmPost()->id, 'author_name' => 'n', 'content' => 'دست‌نخورده', 'status' => 'pending']);

    $this->actingAs(cmAdmin())->post(route('admin.comments.bulk'), ['action' => 'approve'])->assertRedirect();

    expect($c->fresh()->status)->toBe('pending');
});

test('a non-admin cannot run bulk actions', function () {
    $c = Comment::create(['post_id' => cmPost()->id, 'author_name' => 'n', 'content' => 'دست‌نخورده', 'status' => 'pending']);

    $this->actingAs(User::factory()->create())
        ->post(route('admin.comments.bulk'), ['action' => 'approve', 'ids' => [$c->id]]);

    expect($c->fresh()->status)->toBe('pending');
});

/**
 * 🐛 از سایت زنده (۲۰۲۶-۱۱-۱۶): دیدگاه گروهی تأیید می‌شد ولی بازدیدکننده تا ۶ ساعت
 * (TTL کش صفحه‌ی مهمان) همان صفحه‌ی قدیمی را می‌دید. علت: باطل‌سازی کش به رخدادهای
 * Eloquent وصل است و update/delete گروهیِ query builder هیچ رخداد مدلی شلیک نمی‌کند.
 */
test('a bulk action invalidates the guest page cache', function () {
    $post = cmPost();
    $c = Comment::create(['post_id' => $post->id, 'author_name' => 'n', 'content' => 'م', 'status' => 'pending']);

    $before = \App\Support\PageCache::version();

    $this->actingAs(cmAdmin())->post(route('admin.comments.bulk'), ['action' => 'approve', 'ids' => [$c->id]]);

    expect(\App\Support\PageCache::version())->toBeGreaterThan($before);
});

test('a bulk delete invalidates it too', function () {
    $c = Comment::create(['post_id' => cmPost()->id, 'author_name' => 'n', 'content' => 'م', 'status' => 'approved']);

    $before = \App\Support\PageCache::version();

    $this->actingAs(cmAdmin())->post(route('admin.comments.bulk'), ['action' => 'delete', 'ids' => [$c->id]]);

    expect(\App\Support\PageCache::version())->toBeGreaterThan($before);
});

test('a filter that matches nothing reports it instead of claiming success', function () {
    $this->actingAs(cmAdmin())
        ->post(route('admin.comments.bulk'), ['action' => 'approve', 'all' => 1, 'status' => 'spam'])
        ->assertSessionHas('error');
});
