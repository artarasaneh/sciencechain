<?php

use App\Models\Module;
use App\Models\Page;
use App\Models\Post;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Modules\Seo\Models\SeoMeta;

/**
 * ماژول سئو — فاز ۴d (۲۰۲۶-۱۱-۰۹): تب «اسکیما» (نوع + FAQ قابل‌مشاهده)، پیشنهاد پیوند داخلی، ویرایش گروهی، درون‌ریزی Yoast/Rank Math.
 */

beforeEach(function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    Module::create(['name' => 'سئو', 'slug' => 'seo', 'version' => '1.0.0', 'status' => 'active', 'path' => base_path('modules/Seo')]);
    foreach (glob(base_path('modules/Seo/Database/Migrations/*.php')) as $m) {
        (require $m)->up();
    }
    app()->register(\Modules\Seo\Providers\SeoServiceProvider::class);
    app('router')->getRoutes()->refreshNameLookups();
});

function d4Admin(): User
{
    $u = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $u->assignRole('admin');

    return $u;
}

/** رکورد seo_meta مستقیم از دیتابیس (نه SeoMeta::for که در حافظه‌ی همان request نگه داشته می‌شود). */
function d4Meta($model): ?SeoMeta
{
    return SeoMeta::where('seoable_type', $model->getMorphClass())->where('seoable_id', $model->getKey())->first();
}

function d4Post(array $extra = []): Post
{
    return Post::create(array_merge(['user_id' => User::factory()->create()->id, 'title' => 'نوشته', 'slug' => 'd4-post',
        'content' => '<p>متن</p>', 'status' => 'published', 'published_at' => now()->subDay()], $extra));
}

test('schema tab: chosen type and FAQ go to JSON-LD and the FAQ is visible on the page; clearing removes both', function () {
    $admin = d4Admin();
    $post = d4Post();
    $base = ['title' => $post->title, 'slug' => $post->slug, 'content' => '<p>متن</p>', 'status' => 'published'];

    $this->actingAs($admin)->get(route('admin.posts.edit', $post))->assertOk()->assertSee('اسکیما')->assertSee('name="seo[schema_type]"', false);
    $this->put(route('admin.posts.update', $post), $base + ['seo' => ['focus_keyword' => '', 'schema_type' => 'Article', 'faq_present' => '1',
        'faq' => [['q' => 'سؤال اول؟', 'a' => "پاسخ\nدو خطی"], ['q' => 'بدون پاسخ', 'a' => '']]]])->assertSessionHasNoErrors();

    $html = $this->get('/d4-post')->assertOk()->getContent();
    preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
    $graph = collect(json_decode($m[1], true)['@graph']);
    expect($graph->pluck('@type')->all())->toContain('Article')->not->toContain('BlogPosting')
        ->and($graph->firstWhere('@type', 'FAQPage')['mainEntity'])->toHaveCount(1)
        ->and($graph->firstWhere('@type', 'FAQPage')['mainEntity'][0]['acceptedAnswer']['text'])->toBe("پاسخ\nدو خطی")
        ->and($html)->toContain('سؤالات متداول')->toContain('سؤال اول؟')->toContain('پاسخ<br />');

    // همه‌ی سؤال‌ها حذف ⇒ بدون FAQ؛ نوع نامعتبر ⇒ پیش‌فرض
    $this->put(route('admin.posts.update', $post), $base + ['seo' => ['schema_type' => 'Hacked', 'faq_present' => '1']])
        ->assertRedirect()->assertSessionHasNoErrors(); // 🐛 بدون هیچ ردیف FAQ قبلاً خطای کلید تعریف‌نشده می‌داد
    expect(d4Meta($post)?->faq)->toBeNull()->and(d4Meta($post)?->schema_type)->toBeNull();
    expect($this->get('/d4-post')->getContent())->not->toContain('سؤالات متداول')->toContain('"BlogPosting"');
});

test('the analyze endpoint suggests related published posts/pages not already linked', function () {
    $post = d4Post(['title' => 'آموزش لاراول مقدماتی']);
    d4Post(['slug' => 'd4-related', 'title' => 'لاراول پیشرفته']);
    d4Post(['slug' => 'd4-linked', 'title' => 'لاراول و ردیس']);
    d4Post(['slug' => 'd4-draft', 'title' => 'لاراول پیش‌نویس', 'status' => 'draft']);

    $res = $this->actingAs(d4Admin())->postJson(route('admin.seo.analyze'), ['type' => 'post', 'id' => $post->id, 'keyword' => 'لاراول',
        'content' => '<p>متن <a href="' . url('/d4-linked') . '">قبلی</a></p>'])->assertOk()->json();
    $urls = collect($res['suggestions'])->pluck('url');
    expect($urls)->toContain(url('/d4-related'))->not->toContain(url('/d4-linked'))->not->toContain(url('/d4-draft'))->not->toContain(url('/d4-post'));
});

test('bulk editor saves only changed rows, recomputes the score and enforces page limits', function () {
    $admin = d4Admin();
    $a = d4Post(['slug' => 'd4-a', 'title' => 'الف']);
    $b = d4Post(['slug' => 'd4-b', 'title' => 'ب', 'meta_title' => 'دست‌نخورده']);
    $this->actingAs($admin)->get(route('admin.seo.bulk'))->assertOk()->assertSee('name="rows[' . $a->id . '][meta_title]"', false);

    $this->post(route('admin.seo.bulk.update'), ['type' => 'post', 'rows' => [
        $a->id => ['changed' => '1', 'meta_title' => 'عنوان جدید', 'meta_description' => 'توضیح', 'focus_keyword' => 'الف', 'noindex' => '1'],
        $b->id => ['changed' => '0', 'meta_title' => 'نباید ذخیره شود'],
    ]])->assertRedirect();
    expect($a->fresh()->meta_title)->toBe('عنوان جدید')->and($b->fresh()->meta_title)->toBe('دست‌نخورده');
    $meta = d4Meta($a);
    expect($meta->focus_keyword)->toBe('الف')->and($meta->robots_noindex)->toBeTrue()->and($meta->score)->toBeInt();

    $page = Page::create(['title' => 'برگه', 'slug' => 'd4-page', 'status' => 'published', 'content' => 'x']);
    $this->post(route('admin.seo.bulk.update'), ['type' => 'page', 'rows' => [$page->id => ['changed' => '1', 'meta_title' => str_repeat('ب', 61)]]])
        ->assertSessionHasErrors();
    expect($page->fresh()->meta_title)->toBeNull();
});

test('WordPress import: preview, then fill only empty fields from Yoast/Rank Math, skipping template variables', function () {
    $persianSlug = 'نوشته-فارسی';
    d4Post(['slug' => 'yoast-post', 'meta_description' => 'توضیح موجود']);
    d4Post(['slug' => $persianSlug]);
    Page::create(['title' => 'برگه', 'slug' => 'rm-page', 'status' => 'published', 'content' => 'x']);
    $meta = fn (string $k, string $v) => '<wp:postmeta><wp:meta_key><![CDATA[' . $k . ']]></wp:meta_key><wp:meta_value><![CDATA[' . $v . ']]></wp:meta_value></wp:postmeta>';
    $item = fn (string $slug, string $type, string $metas) => '<item><title>' . $slug . '</title><wp:post_name><![CDATA[' . $slug . ']]></wp:post_name><wp:post_type><![CDATA[' . $type . ']]></wp:post_type>' . $metas . '</item>';
    $xml = '<?xml version="1.0" encoding="UTF-8"?><rss version="2.0" xmlns:wp="http://wordpress.org/export/1.2/"><channel>'
        . $item('yoast-post', 'post', $meta('_yoast_wpseo_title', 'عنوان یوست') . $meta('_yoast_wpseo_metadesc', 'نباید جایگزین شود')
            . $meta('_yoast_wpseo_focuskw', 'کلمه یوست') . $meta('_yoast_wpseo_meta-robots-noindex', '1'))
        . $item(rawurlencode($persianSlug), 'post', $meta('_yoast_wpseo_title', '%%title%% %%sep%% %%sitename%%') . $meta('_yoast_wpseo_focuskw', 'فارسی'))
        . $item('rm-page', 'page', $meta('rank_math_title', 'عنوان رنک‌مث با طول خیلی خیلی زیاد که از شصت نویسه‌ی برگه بیشتر می‌شود حتماً')
            . $meta('rank_math_focus_keyword', 'اول,دوم') . $meta('rank_math_robots', 'a:1:{i:0;s:7:"noindex";}') . $meta('rank_math_canonical_url', 'javascript:alert(1)'))
        . $item('not-here', 'post', $meta('_yoast_wpseo_title', 'بی‌معادل'))
        . $item('attachment-x', 'attachment', $meta('_yoast_wpseo_title', 'رسانه'))
        . '</channel></rss>';
    $file = UploadedFile::fake()->createWithContent('export.xml', $xml);

    $admin = d4Admin();
    $resp = $this->actingAs($admin)->post(route('admin.seo.import.preview'), ['file' => $file])->assertOk();
    $resp->assertSee('not-here')->assertSee('این نامک این‌جا وجود ندارد', false)->assertDontSee('attachment-x');
    expect(Post::where('slug', 'yoast-post')->value('meta_title'))->toBeNull(); // پیش‌نمایش چیزی را تغییر نمی‌دهد
    preg_match('/name="token" value="([^"]+)"/', $resp->getContent(), $t);

    $this->post(route('admin.seo.import.apply'), ['token' => $t[1]])->assertRedirect()->assertSessionHas('success');
    $yp = Post::where('slug', 'yoast-post')->first();
    expect($yp->meta_title)->toBe('عنوان یوست')->and($yp->meta_description)->toBe('توضیح موجود')
        ->and(d4Meta($yp)->focus_keyword)->toBe('کلمه یوست')->and(d4Meta($yp)->robots_noindex)->toBeTrue();
    $fp = Post::where('slug', $persianSlug)->first();
    expect($fp->meta_title)->toBeNull()->and(d4Meta($fp)->focus_keyword)->toBe('فارسی'); // متغیر قالب رد شد
    $rp = Page::where('slug', 'rm-page')->first();
    expect(mb_strlen($rp->meta_title))->toBe(60)->and(d4Meta($rp)->focus_keyword)->toBe('اول')
        ->and(d4Meta($rp)->robots_noindex)->toBeTrue()->and(d4Meta($rp)->canonical)->toBeNull();

    // توکن مصرف‌شده/نامعتبر
    $this->post(route('admin.seo.import.apply'), ['token' => $t[1]])->assertRedirect(route('admin.seo.import'))->assertSessionHasErrors('file');
    $this->post(route('admin.seo.import.preview'), ['file' => UploadedFile::fake()->createWithContent('x.xml', '<?xml version="1.0"?><root/>')])
        ->assertSessionHasErrors('file');
});
