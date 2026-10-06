<?php

use App\Models\Category;
use App\Models\Post;
use App\Models\Setting;
use App\Models\User;

/**
 * «بخش پست‌های مرتبط» (App\Support\RelatedPosts) — تأخیر رندر بخش «نوشته‌های
 * مرتبط» تک‌نوشته تا نزدیک دید/اولین تعامل.
 */

function rpPostUrl(): string
{
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $u = User::factory()->create();
    $cat = Category::create(['name' => 'دسته', 'slug' => 'rp-cat']);
    $mk = fn ($slug, $title, $days) => Post::create(['user_id' => $u->id, 'category_id' => $cat->id, 'title' => $title, 'slug' => $slug,
        'content' => '<p>متن</p>', 'status' => 'published', 'published_at' => now()->subDays($days)]);
    $mk('rp-other', 'RPRELATED نوشته‌ی مرتبط', 2);

    return route('blog.show', $mk('rp-main', 'نوشته‌ی اصلی', 1)->slug);
}

test('without delay related posts render live', function () {
    $html = $this->get(rpPostUrl())->assertOk()->getContent();
    expect($html)->toContain('RPRELATED')->not->toContain('bs-rp-tpl'); // نه template، نه اسکریپت ساخت (template.bs-rp-tpl)
});

test('with delay the related section content sits in a template and the script follows it', function () {
    Setting::set('bootstrap_theme_speed_delay_related_posts', '1');
    $html = $this->get(rpPostUrl())->assertOk()->getContent();

    expect($html)->toMatch('#id="bsSgRelated"\s*><template class="bs-rp-tpl">\s*<h2[^>]*id="bsSgRelatedTitle".*RPRELATED.*</template></div>#s')
        ->and(strpos($html, "querySelectorAll('template.bs-rp-tpl')"))->toBeGreaterThan(strpos($html, 'id="bsSgRelated"'));
});
