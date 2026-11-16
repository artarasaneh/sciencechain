<?php

use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use App\Support\DemoCommentContent;

/**
 * دستور `artacms:seed-comments` — ساخت دیدگاه‌های ساختگی.
 *
 * نکته‌ی طراحی تست: چیزی که باید قفل شود «قراردادهای ایمنی» دستور است، نه
 * متنِ دیدگاه‌ها — یعنی dry-run بودنِ پیش‌فرض، نشانه‌دار بودنِ ردیف‌ها، جدا
 * ماندن از دیدگاه‌های واقعی، و اینکه هیچ تاریخی قبل از انتشار نوشته نیفتد.
 */
function sdcPost(string $slug, ?string $publishedAt = null): Post
{
    $user = User::factory()->create();

    return Post::create([
        'user_id'        => $user->id,
        'title'          => 'نوشته ' . $slug,
        'slug'           => $slug,
        'content'        => '<p>متن</p>',
        'status'         => 'published',
        'is_commentable' => false,
        'published_at'   => $publishedAt ?? now()->subYear(),
    ]);
}

test('dry-run is the default and writes nothing', function () {
    sdcPost('sdc-a');

    $this->artisan('artacms:seed-comments')->assertSuccessful();

    expect(Comment::count())->toBe(0);
});

test('with --write it creates between min and max comments per post', function () {
    sdcPost('sdc-a');
    sdcPost('sdc-b');

    $this->artisan('artacms:seed-comments', ['--write' => true, '--min' => 2, '--max' => 2, '--reply-chance' => 0])
        ->assertSuccessful();

    expect(Comment::whereNull('parent_id')->count())->toBe(4);
});

test('every seeded row is guest, pending by default and carries the marker ip', function () {
    sdcPost('sdc-a');

    $this->artisan('artacms:seed-comments', ['--write' => true, '--min' => 3, '--max' => 3])->assertSuccessful();

    Comment::all()->each(function (Comment $c) {
        expect($c->user_id)->toBeNull()
            // ۲۰۲۶-۱۱-۱۶ (تصمیم کاربر): پیش‌فرض `pending` شد تا چیزی بدون تأیید مدیر منتشر نشود
            ->and($c->status)->toBe('pending')
            ->and($c->ip_address)->toStartWith(DemoCommentContent::MARKER_PREFIX)
            ->and($c->author_email)->toEndWith('@example.com')
            ->and($c->content)->not->toContain('<');
    });
});

test('no comment date falls before published_at plus days-after', function () {
    $post = sdcPost('sdc-a', now()->subDays(100)->toDateTimeString());

    $this->artisan('artacms:seed-comments', ['--write' => true, '--min' => 5, '--max' => 5, '--days-after' => 10])
        ->assertSuccessful();

    $floor = $post->published_at->copy()->addDays(10);

    Comment::whereNull('parent_id')->get()->each(
        fn (Comment $c) => expect($c->created_at->greaterThanOrEqualTo($floor))->toBeTrue()
            ->and($c->created_at->lessThanOrEqualTo(now()))->toBeTrue()
    );
});

test('a reply is always dated after its parent', function () {
    sdcPost('sdc-a', now()->subDays(200)->toDateTimeString());

    $this->artisan('artacms:seed-comments', ['--write' => true, '--min' => 5, '--max' => 5, '--reply-chance' => 100])
        ->assertSuccessful();

    $replies = Comment::whereNotNull('parent_id')->with('parent')->get();

    expect($replies)->not->toBeEmpty();

    $replies->each(fn (Comment $r) => expect($r->created_at->greaterThan($r->parent->created_at))->toBeTrue());
});

test('posts that already have comments are skipped unless --with-existing', function () {
    $post = sdcPost('sdc-a');
    Comment::create(['post_id' => $post->id, 'content' => 'دیدگاه واقعی', 'status' => 'approved']);

    $this->artisan('artacms:seed-comments', ['--write' => true, '--reply-chance' => 0])->assertSuccessful();
    expect(Comment::count())->toBe(1);

    $this->artisan('artacms:seed-comments', ['--write' => true, '--with-existing' => true, '--min' => 2, '--max' => 2, '--reply-chance' => 0])
        ->assertSuccessful();
    expect(Comment::count())->toBe(3);
});

test('--purge removes only seeded rows and leaves real ones untouched', function () {
    $post = sdcPost('sdc-a');
    Comment::create(['post_id' => $post->id, 'content' => 'دیدگاه واقعی وردپرس', 'status' => 'approved']);

    $this->artisan('artacms:seed-comments', ['--write' => true, '--with-existing' => true, '--min' => 4, '--max' => 4, '--reply-chance' => 0])
        ->assertSuccessful();
    expect(Comment::count())->toBeGreaterThan(1);

    // بدون --write فقط گزارش می‌دهد
    $this->artisan('artacms:seed-comments', ['--purge' => true])->assertSuccessful();
    expect(Comment::count())->toBeGreaterThan(1);

    $this->artisan('artacms:seed-comments', ['--purge' => true, '--write' => true])->assertSuccessful();

    expect(Comment::withTrashed()->count())->toBe(1)
        ->and(Comment::first()->content)->toBe('دیدگاه واقعی وردپرس');
});

test('--enable-commentable flips the column on target posts', function () {
    sdcPost('sdc-a');

    $this->artisan('artacms:seed-comments', ['--write' => true, '--enable-commentable' => true])->assertSuccessful();

    expect(Post::where('slug', 'sdc-a')->value('is_commentable'))->toBeTruthy();
});

test('--slug narrows the run to the named posts', function () {
    sdcPost('sdc-a');
    sdcPost('sdc-b');

    $this->artisan('artacms:seed-comments', ['--write' => true, '--slug' => ['sdc-b'], '--min' => 1, '--max' => 1, '--reply-chance' => 0])
        ->assertSuccessful();

    expect(Comment::count())->toBe(1)
        ->and(Comment::first()->post->slug)->toBe('sdc-b');
});

test('a post published today gets no comment', function () {
    sdcPost('sdc-fresh', now()->toDateTimeString());

    $this->artisan('artacms:seed-comments', ['--write' => true, '--days-after' => 3])->assertSuccessful();

    expect(Comment::count())->toBe(0);
});

/**
 * ─── ‎--pages‎ (۲۰۲۶-۱۱-۱۶) ─────────────────────────────────────────────────
 */
function sdcPage(string $slug, string $status = 'published'): \App\Models\Page
{
    $page = \App\Models\Page::create([
        'title' => 'برگه ' . $slug, 'slug' => $slug, 'content' => '',
        'status' => $status, 'is_commentable' => false,
    ]);

    // برگه `published_at` ندارد و مبنای تاریخ دیدگاه `created_at` است؛ برگه‌ی
    // همین الان ساخته‌شده در پنجره‌ی --days-after نمی‌افتد و عمداً رد می‌شود.
    $page->forceFill(['created_at' => now()->subYear()])->save();

    return $page->fresh();
}

test('--pages writes page_id and leaves post_id null', function () {
    sdcPage('sdc-p1');
    sdcPost('sdc-a');   // نوشته نباید دست بخورد

    $this->artisan('artacms:seed-comments', ['--pages' => true, '--write' => true, '--min' => 2, '--max' => 2, '--reply-chance' => 0])
        ->assertSuccessful();

    expect(Comment::count())->toBe(2);

    Comment::all()->each(fn (Comment $c) => expect($c->page_id)->not->toBeNull()->and($c->post_id)->toBeNull());
});

test('without --pages no page gets a comment', function () {
    sdcPage('sdc-p1');
    sdcPost('sdc-a');

    $this->artisan('artacms:seed-comments', ['--write' => true, '--reply-chance' => 0])->assertSuccessful();

    expect(Comment::whereNotNull('page_id')->count())->toBe(0)
        ->and(Comment::whereNotNull('post_id')->count())->toBeGreaterThan(0);
});

test('a draft page is never seeded', function () {
    sdcPage('sdc-draft', 'draft');

    $this->artisan('artacms:seed-comments', ['--pages' => true, '--write' => true])->assertSuccessful();

    expect(Comment::count())->toBe(0);
});

test('--purge clears seeded page comments too', function () {
    sdcPage('sdc-p1');
    sdcPost('sdc-a');

    $this->artisan('artacms:seed-comments', ['--pages' => true, '--write' => true, '--reply-chance' => 0])->assertSuccessful();
    $this->artisan('artacms:seed-comments', ['--write' => true, '--reply-chance' => 0])->assertSuccessful();
    expect(Comment::count())->toBeGreaterThan(1);

    $this->artisan('artacms:seed-comments', ['--purge' => true, '--write' => true])->assertSuccessful();

    expect(Comment::withTrashed()->count())->toBe(0);
});

test('--enable-commentable flips pages.is_commentable as well', function () {
    sdcPage('sdc-p1');

    $this->artisan('artacms:seed-comments', ['--pages' => true, '--write' => true, '--enable-commentable' => true])
        ->assertSuccessful();

    expect(\App\Models\Page::where('slug', 'sdc-p1')->value('is_commentable'))->toBeTruthy();
});

test('--status=approved brings back the old behaviour', function () {
    sdcPost('sdc-a');

    $this->artisan('artacms:seed-comments', ['--write' => true, '--min' => 2, '--max' => 2, '--status' => 'approved'])
        ->assertSuccessful();

    expect(Comment::where('status', 'approved')->count())->toBeGreaterThan(0)
        ->and(Comment::where('status', 'pending')->count())->toBe(0);
});

test('an invalid --status is refused instead of writing a broken value', function () {
    sdcPost('sdc-a');

    $this->artisan('artacms:seed-comments', ['--write' => true, '--status' => 'published'])->assertFailed();

    expect(Comment::count())->toBe(0);
});
