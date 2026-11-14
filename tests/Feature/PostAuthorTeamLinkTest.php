<?php

use App\Models\Post;
use App\Models\TeamMember;
use App\Models\User;

/**
 * نویسنده‌ی نوشته ⇒ عضو «تیم» از روی ایمیل (۲۰۲۶-۱۱-۱۴): جعبه‌ی نویسنده (عکس + معرفی کوتاه + پیوند پروفایل)،
 * نام پیوندی و author.url در JSON-LD.
 */

beforeEach(fn () => app(\App\Services\ThemeService::class)->activate('bootstrap-classic'));

function patlPost(User $u): Post
{
    return Post::create(['user_id' => $u->id, 'title' => 'آموزش سئو برای مبتدی‌ها', 'slug' => 'seo-basics',
        'content' => '<p>متن</p>', 'status' => 'published', 'published_at' => now()->subDay()]);
}

test('author linked by account email gets an author box, a linked name and author.url', function () {
    $u = User::factory()->create(['name' => 'سعیده بیات', 'email' => 'Saeedeh@Example.com']);
    TeamMember::create(['name' => 'خانم سعیده بیات', 'slug' => 'saeedeh', 'position' => 'متخصص سئو', 'status' => 'published',
        'user_email' => 'saeedeh@example.com', 'short_bio' => 'معرفی کوتاه سئو', 'description' => 'معرفی کامل و طولانی']);
    patlPost($u);

    $html = $this->get('/seo-basics')->assertOk()->getContent();

    expect($html)->toContain('class="bs-author-box"')->toContain('معرفی کوتاه سئو')->not->toContain('معرفی کامل و طولانی')
        ->toContain('href="' . url('/teams/saeedeh') . '" class="text-reset" rel="author"')
        ->toContain('"url":"' . url('/teams/saeedeh') . '"')
        ->toContain('"jobTitle":"متخصص سئو"');
    $this->get('/teams/saeedeh')->assertOk()->assertSee('معرفی کامل و طولانی');
});

test('without a matching team member (or a draft one) the post shows no author box', function () {
    $u = User::factory()->create(['email' => 'nobody@example.com']);
    TeamMember::create(['name' => 'پیش‌نویس', 'slug' => 'draft-m', 'status' => 'draft', 'user_email' => 'nobody@example.com']);
    patlPost($u);

    $html = $this->get('/seo-basics')->assertOk()->getContent();

    expect($html)->not->toContain('class="bs-author-box"')->not->toContain('rel="author"');
});

test('short bio falls back to the start of the profile description', function () {
    $m = new TeamMember(['description' => str_repeat('الف ', 120)]);

    expect(mb_strlen($m->shortBio()))->toBeLessThanOrEqual(201)->and($m->shortBio())->toEndWith('…');
});
