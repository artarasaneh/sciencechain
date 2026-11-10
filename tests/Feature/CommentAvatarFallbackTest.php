<?php

use App\Models\Comment;
use App\Models\Post;
use App\Models\User;

/**
 * دیدگاهِ کاربر بدون آواتار <img src=""> چاپ می‌کرد ⇒ مرورگر خودِ صفحه را دوباره درخواست می‌کرد
 * (پیدا‌شده ضمن انتقال artarasaneh.com، ۲۰۲۶-۱۱-۱۰).
 */

test('comment without avatar renders an initial instead of an empty img src', function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $u = User::factory()->create(['avatar' => null]);
    $post = Post::create(['user_id' => $u->id, 'title' => 'نوشته', 'slug' => 'av-test', 'content' => '<p>متن</p>',
        'status' => 'published', 'is_commentable' => true, 'published_at' => now()->subDay()]);
    Comment::create(['post_id' => $post->id, 'author_name' => 'مریم', 'content' => 'AVCOMMENT', 'status' => 'approved']);

    $html = $this->get(route('blog.show', $post->slug))->assertOk()->getContent();

    expect($html)->toContain('AVCOMMENT')->not->toContain('src=""');
});
