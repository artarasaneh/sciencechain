<?php

use App\Models\Comment;
use App\Models\Post;
use App\Models\Setting;
use App\Models\User;

/**
 * «بخش نظرات پست‌ها» (App\Support\PostComments) — تأخیر رندر بخش دیدگاه‌های
 * تک‌نوشته تا نزدیک دید/اولین تعامل؛ جز وقتی فرم با خطا برگشته.
 */

function pcPostUrl(): string
{
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $u = User::factory()->create();
    $post = Post::create(['user_id' => $u->id, 'title' => 'نوشته‌ی تست', 'slug' => 'pc-test', 'content' => '<p>متن</p>',
        'status' => 'published', 'is_commentable' => true, 'published_at' => now()->subDay()]);
    Comment::create(['post_id' => $post->id, 'user_id' => $u->id, 'content' => 'PCCOMMENT دیدگاه تأییدشده', 'status' => 'approved']);

    return route('blog.show', $post->slug);
}

test('without delay comments render live', function () {
    $html = $this->get(pcPostUrl())->assertOk()->getContent();
    expect($html)->toContain('PCCOMMENT')->not->toContain('bs-cm-tpl')->not->toContain("getElementById('bsPostComments')");
});

test('with delay the comments section content sits in a template and the script follows it', function () {
    Setting::set('bootstrap_theme_speed_delay_post_comments', '1');
    $html = $this->get(pcPostUrl())->assertOk()->getContent();

    expect($html)->toMatch('#<div class="mt-5 bs-bsg-comments" id="bsPostComments"><template class="bs-cm-tpl">.*PCCOMMENT.*</template></div>#s')
        ->and(strpos($html, "getElementById('bsPostComments')"))->toBeGreaterThan(strpos($html, 'id="bsPostComments"'));
});

test('with delay but a returned validation error the section is not deferred', function () {
    Setting::set('bootstrap_theme_speed_delay_post_comments', '1');
    $url = pcPostUrl();
    $html = $this->actingAs(User::factory()->create())->withSession(['errors' => (new \Illuminate\Support\ViewErrorBag)->put('default', new \Illuminate\Support\MessageBag(['content' => ['کوتاهه']]))])
        ->get($url)->assertOk()->getContent();

    expect($html)->toContain('PCCOMMENT')->toContain('کوتاهه')->not->toContain('bs-cm-tpl');
});
