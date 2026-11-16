<?php

use App\Models\Comment;
use App\Models\Page;
use App\Models\Post;
use App\Models\User;

/**
 * `Front\CommentController::store()` — ارسال دیدگاه برای نوشته و (از ۲۰۲۶-۱۱-۱۶) برگه.
 *
 * دقیقاً یکی از `post_id`/`page_id` باید بیاید؛ هر دو با هم رد می‌شود (درخواست
 * مبهم است و انتخاب خودسرانه‌ی یکی بدتر از خطا دادن است).
 */
function csPage(bool $commentable = true, string $status = 'published'): Page
{
    return Page::create([
        'title' => 'برگه', 'slug' => 'cs-page-' . uniqid(), 'content' => '',
        'status' => $status, 'is_commentable' => $commentable,
    ]);
}

function csPost(bool $commentable = true): Post
{
    return Post::create([
        'user_id' => User::factory()->create()->id, 'title' => 'نوشته', 'slug' => 'cs-post-' . uniqid(),
        'content' => 'x', 'status' => 'published', 'is_commentable' => $commentable, 'published_at' => now()->subDay(),
    ]);
}

beforeEach(fn () => $this->actingAs(User::factory()->create()));

test('a comment on a page is stored as pending on page_id', function () {
    $page = csPage();

    $this->post(route('comments.store'), ['page_id' => $page->id, 'content' => 'دیدگاه برگه‌ی من'])
        ->assertRedirect();

    $c = Comment::first();

    expect($c->page_id)->toBe($page->id)
        ->and($c->post_id)->toBeNull()
        ->and($c->status)->toBe('pending');
});

test('a comment on a post still works and lands on post_id', function () {
    $post = csPost();

    $this->post(route('comments.store'), ['post_id' => $post->id, 'content' => 'دیدگاه نوشته‌ی من'])
        ->assertRedirect();

    expect(Comment::first()->post_id)->toBe($post->id)
        ->and(Comment::first()->page_id)->toBeNull();
});

test('sending neither post_id nor page_id fails validation', function () {
    $this->post(route('comments.store'), ['content' => 'بدون هدف'])
        ->assertSessionHasErrors(['post_id', 'page_id']);

    expect(Comment::count())->toBe(0);
});

test('sending both is refused instead of silently picking one', function () {
    $this->post(route('comments.store'), [
        'post_id' => csPost()->id, 'page_id' => csPage()->id, 'content' => 'هر دو با هم',
    ])->assertSessionHasErrors('content');

    expect(Comment::count())->toBe(0);
});

test('a page with comments switched off is refused', function () {
    $this->post(route('comments.store'), ['page_id' => csPage(commentable: false)->id, 'content' => 'نباید ثبت شود'])
        ->assertSessionHasErrors('content');

    expect(Comment::count())->toBe(0);
});

test('a draft page is refused even when commentable', function () {
    $this->post(route('comments.store'), ['page_id' => csPage(status: 'draft')->id, 'content' => 'نباید ثبت شود'])
        ->assertSessionHasErrors('content');

    expect(Comment::count())->toBe(0);
});

test('a reply must belong to the same page', function () {
    $pageA = csPage();
    $pageB = csPage();
    $onB   = Comment::create(['page_id' => $pageB->id, 'author_name' => 'ن', 'content' => 'روی برگه‌ی ب', 'status' => 'approved']);

    $this->post(route('comments.store'), ['page_id' => $pageA->id, 'parent_id' => $onB->id, 'content' => 'پاسخ اشتباه'])
        ->assertSessionHasErrors('content');

    expect(Comment::count())->toBe(1);
});

test('a guest cannot post at all', function () {
    auth()->logout();

    $this->post(route('comments.store'), ['page_id' => csPage()->id, 'content' => 'مهمان'])
        ->assertRedirect(route('login'));

    expect(Comment::count())->toBe(0);
});
