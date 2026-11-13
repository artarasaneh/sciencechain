<?php

use App\Models\Module;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use Modules\Seo\Models\SeoMeta;

/**
 * ۲۰۲۶-۱۱-۱۳ — هم‌خوانی سئو با سایت قبلی (artarasaneh.com):
 * ۱) برچسب‌ها عنوان/توضیحات سئوی اختصاصی دارند (مثل دسته‌بندی‌ها)؛ خالی ⇒ پیش‌فرض قبلی.
 * ۲) متن H1 صفحه‌ی برچسب فقط نام برچسب است («#» با CSS می‌آید، ظاهر بدون تغییر).
 * ۳) بلوک «سؤالات متداول» ماژول سئو عنوان دلخواه و سطح تیتر سؤال (h3..h6) می‌گیرد؛ خالی ⇒ همان قبلی.
 */

beforeEach(function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
});

function sopAdmin(): User
{
    $u = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $u->assignRole('admin');

    return $u;
}

function sopTagWithPost(array $extra = []): Tag
{
    $tag = Tag::create(array_merge(['name' => 'آموزش php', 'slug' => 'sop-tag-' . uniqid()], $extra));
    $post = Post::create(['user_id' => User::factory()->create()->id, 'title' => 'درس اول', 'slug' => 'sop-post-' . uniqid(),
        'content' => '<p>متن</p>', 'status' => 'published', 'published_at' => now()->subDay()]);
    $post->tags()->attach($tag->id);

    return $tag;
}

function sopSeoModule(): void
{
    Module::create(['name' => 'سئو', 'slug' => 'seo', 'version' => '1.0.0', 'status' => 'active', 'path' => base_path('modules/Seo')]);
    foreach (glob(base_path('modules/Seo/Database/Migrations/*.php')) as $m) {
        (require $m)->up();
    }
    app()->register(\Modules\Seo\Providers\SeoServiceProvider::class);
    app('router')->getRoutes()->refreshNameLookups();
}

test('a tag without SEO fields keeps the previous title/description; its H1 text is only the tag name', function () {
    $tag = sopTagWithPost(['color' => '#ff00aa']);
    $html = $this->get('/tag/' . $tag->slug)->assertOk()->getContent();

    expect($html)->toMatch('#<title>برچسب: آموزش php#u')
        ->and($html)->toContain('<meta name="description" content="مطالب با برچسب آموزش php">')
        ->and($html)->toContain('<span class="badge bs-tag-hash" style="background:#ff00aa;">آموزش php</span>')
        ->and($html)->not->toContain('>#آموزش php</span>');
});

test('tag meta_title and meta_description replace the defaults on the tag page', function () {
    $tag = sopTagWithPost(['meta_title' => 'آموزش php [رایگان، جامع و پروژه محور] گام به گام', 'meta_description' => 'دوره جامع آموزش PHP']);
    $html = $this->get('/tag/' . $tag->slug)->assertOk()->getContent();

    expect($html)->toMatch('#<title>آموزش php \[رایگان، جامع و پروژه محور\] گام به گام#u')
        ->and($html)->toContain('<meta name="description" content="دوره جامع آموزش PHP">');
});

test('admin can save and clear tag SEO fields; over-long values are rejected', function () {
    $tag = sopTagWithPost();
    $this->actingAs(sopAdmin())->get(route('admin.tags.edit', $tag))->assertOk()->assertSee('name="meta_title"', false)->assertSee('name="meta_description"', false);
    $this->get(route('admin.tags.create'))->assertOk()->assertSee('name="meta_title"', false);

    $this->put(route('admin.tags.update', $tag), ['name' => $tag->name, 'slug' => $tag->slug, 'meta_title' => 'عنوان', 'meta_description' => 'توضیح'])->assertSessionHasNoErrors();
    expect($tag->fresh()->only(['meta_title', 'meta_description']))->toBe(['meta_title' => 'عنوان', 'meta_description' => 'توضیح']);

    $this->put(route('admin.tags.update', $tag), ['name' => $tag->name, 'slug' => $tag->slug, 'meta_title' => '', 'meta_description' => ''])->assertSessionHasNoErrors();
    expect($tag->fresh()->meta_title)->toBeNull();

    $this->put(route('admin.tags.update', $tag), ['name' => $tag->name, 'slug' => $tag->slug, 'meta_title' => str_repeat('ا', 256)])->assertSessionHasErrors('meta_title');
});

test('with the SEO module title template %title%, a tag shows its own SEO title (and its name when empty)', function () {
    sopSeoModule();
    \App\Models\Setting::set('seo_tpl_tag_title', '%title%');
    $custom = sopTagWithPost(['meta_title' => 'آموزش سالیدیتی [0 تا 100]']);
    $plain = sopTagWithPost(['name' => 'مثال عملی پایتون']);

    expect($this->get('/tag/' . $custom->slug)->getContent())->toMatch('#<title>آموزش سالیدیتی \[0 تا 100\]</title>#u')
        ->and($this->get('/tag/' . $plain->slug)->getContent())->toMatch('#<title>مثال عملی پایتون</title>#u');
});

test('FAQ block: custom title and question heading level are saved from the schema tab and rendered', function () {
    sopSeoModule();
    $post = Post::create(['user_id' => User::factory()->create()->id, 'title' => 'نوشته', 'slug' => 'sop-faq-post',
        'content' => '<p>متن</p>', 'status' => 'published', 'published_at' => now()->subDay()]);
    $base = ['title' => $post->title, 'slug' => $post->slug, 'content' => '<p>متن</p>', 'status' => 'published'];
    $admin = sopAdmin();

    $this->actingAs($admin)->get(route('admin.posts.edit', $post))->assertOk()->assertSee('name="seo[faq_title]"', false)->assertSee('name="seo[faq_heading]"', false);
    $this->put(route('admin.posts.update', $post), $base + ['seo' => ['faq_present' => '1', 'faq_title' => 'شاید برای شما هم سوال باشد که ...', 'faq_heading' => 'h5',
        'faq' => [['q' => 'هزینه چطور محاسبه می شه؟', 'a' => 'پاسخ']]]])->assertSessionHasNoErrors();

    $meta = SeoMeta::where('seoable_type', $post->getMorphClass())->where('seoable_id', $post->id)->first();
    expect($meta->faq_title)->toBe('شاید برای شما هم سوال باشد که ...')->and($meta->faq_heading)->toBe('h5');

    $html = $this->get('/sop-faq-post')->assertOk()->getContent();
    expect($html)->toMatch('#<h2 class="h5 mb-3" id="seoFaq\d+H">شاید برای شما هم سوال باشد که ...</h2>#u')
        ->and($html)->toMatch('#<h5 class="accordion-header">\s*<button[^>]*>هزینه چطور محاسبه می شه؟</button>\s*</h5>#u');
});

test('FAQ block defaults are unchanged when title/heading are empty; an invalid heading falls back to h3', function () {
    sopSeoModule();
    $post = Post::create(['user_id' => User::factory()->create()->id, 'title' => 'نوشته', 'slug' => 'sop-faq-default',
        'content' => '<p>متن</p>', 'status' => 'published', 'published_at' => now()->subDay()]);
    $base = ['title' => $post->title, 'slug' => $post->slug, 'content' => '<p>متن</p>', 'status' => 'published'];

    $this->actingAs(sopAdmin())->put(route('admin.posts.update', $post), $base + ['seo' => ['faq_present' => '1', 'faq_title' => '', 'faq_heading' => 'h1',
        'faq' => [['q' => 'سؤال؟', 'a' => 'پاسخ']]]])->assertSessionHasNoErrors();

    $meta = SeoMeta::where('seoable_type', $post->getMorphClass())->where('seoable_id', $post->id)->first();
    expect($meta->faq_title)->toBeNull()->and($meta->faq_heading)->toBeNull();

    $html = $this->get('/sop-faq-default')->assertOk()->getContent();
    expect($html)->toMatch('#<h2 class="h5 mb-3" id="seoFaq\d+H">سؤالات متداول</h2>#u')
        ->and($html)->toMatch('#<h3 class="accordion-header">#u');
});
