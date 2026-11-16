<?php

use App\Models\Comment;
use App\Models\Module;
use App\Models\Page;
use App\Models\Post;
use App\Models\Setting;
use App\Models\User;
use App\Modules\ModuleManager;
use Illuminate\Support\Facades\Cache;

/**
 * ویجت «دیدگاه‌ها»ی آرت‌منتور — رندرر PHP.
 *
 * طبق RULES.md ۴.۲ دو مسیر جدا تست می‌شوند: خودِ ویو (واحد) و مسیر واقعیِ
 * «قالب تک‌نوشته» از راه HTTP — چون رندر آرت‌منتور و blade قالب دو پیاده‌سازی
 * جدا هستند و همین واگرایی اصلاً باعث ساخته‌شدن این ویجت شد.
 */
beforeEach(function () {
    Cache::forget('active_modules');
    Module::updateOrCreate(
        ['slug' => 'art-mentor'],
        ['name' => 'ArtMentor', 'status' => 'active', 'path' => 'modules/ArtMentor', 'activated_at' => now()]
    );
    app(ModuleManager::class)->loadActive();
    view('artmentor::partials._render_functions')->render();
});

function cwPost(bool $commentable = true): Post
{
    return Post::create([
        'user_id'        => User::factory()->create()->id,
        'title'          => 'نوشته‌ی تست دیدگاه',
        'slug'           => 'cw-post',
        'content'        => '<p>متن</p>',
        'status'         => 'published',
        'is_commentable' => $commentable,
        'published_at'   => now()->subYear(),
    ]);
}

function cwComment(Post $post, string $text, ?string $name = null, ?int $parent = null, ?string $at = null): Comment
{
    $c = new Comment([
        'post_id'     => $post->id,
        'parent_id'   => $parent,
        'author_name' => $name ?? 'مهمان تست',
        'content'     => $text,
        'status'      => 'approved',
    ]);

    if ($at !== null) {
        $c->created_at = $at;
        $c->updated_at = $at;
    }

    $c->save();

    return $c;
}

function cwRender(?Post $post, array $content = []): string
{
    // عمداً از خودِ dispatch رندرر می‌رود (case 'comments')، نه صدا زدن مستقیم ویو
    return pbRenderWidget(
        ['id' => 'w_cw', 'type' => 'widget', 'widget' => 'comments', 'content' => $content, 'style' => [], 'advanced' => []],
        null,
        $post ? ['source' => 'posts', 'model' => $post] : null,
    );
}

test('it lists approved comments with name and a Jalali date', function () {
    $post = cwPost();
    cwComment($post, 'دیدگاه اول', 'شهاب موسوی', null, '2025-08-02 10:30:00');

    $html = cwRender($post);

    expect($html)->toContain('شهاب موسوی')
        ->toContain('دیدگاه اول')
        ->toContain('۱۴۰۴/۰۵/۱۱')   // شمسی با ارقام فارسی
        ->not->toContain('2025/08/02');
});

test('pending and spam comments never show', function () {
    $post = cwPost();
    cwComment($post, 'تأییدشده');
    Comment::create(['post_id' => $post->id, 'author_name' => 'ن', 'content' => 'در انتظار', 'status' => 'pending']);
    Comment::create(['post_id' => $post->id, 'author_name' => 'ن', 'content' => 'اسپم', 'status' => 'spam']);

    $html = cwRender($post);

    expect($html)->toContain('تأییدشده')->not->toContain('در انتظار')->not->toContain('اسپم');
});

test('the count in the heading is the real total, not the limited list', function () {
    $post = cwPost();
    foreach (range(1, 5) as $i) {
        cwComment($post, "دیدگاه شماره {$i}");
    }

    $html = cwRender($post, ['limit' => 2]);

    expect($html)->toContain('(۵)')
        ->and(substr_count($html, 'دیدگاه شماره '))->toBe(2);
});

test('order newest/oldest actually flips the list', function () {
    $post = cwPost();
    cwComment($post, 'قدیمی', 'الف', null, '2025-01-01 00:00:00');
    cwComment($post, 'جدید', 'ب', null, '2025-12-01 00:00:00');

    $newest = cwRender($post, ['order' => 'newest']);
    $oldest = cwRender($post, ['order' => 'oldest']);

    expect(strpos($newest, 'جدید'))->toBeLessThan(strpos($newest, 'قدیمی'))
        ->and(strpos($oldest, 'قدیمی'))->toBeLessThan(strpos($oldest, 'جدید'));
});

test('showAvatar and showReplies switch their parts off', function () {
    $post   = cwPost();
    $parent = cwComment($post, 'دیدگاه والد');
    cwComment($post, 'متن پاسخ', 'پاسخ‌دهنده', $parent->id);

    expect(cwRender($post))->toContain('متن پاسخ')->toContain('width:44px;height:44px')
        ->and(cwRender($post, ['showReplies' => false]))->not->toContain('متن پاسخ')
        ->and(cwRender($post, ['showAvatar' => false]))->not->toContain('width:44px;height:44px');
});

test('the heading and its count can be turned off', function () {
    $post = cwPost();
    cwComment($post, 'یک دیدگاه');

    expect(cwRender($post, ['title' => 'نظرات شما']))->toContain('نظرات شما')
        ->and(cwRender($post, ['showCount' => false]))->not->toContain('(۱)')
        ->and(cwRender($post, ['showTitle' => false]))->not->toContain('دیدگاه‌ها<');
});

test('WordPress HTML in a comment is not shown as literal tags', function () {
    $post = cwPost();
    cwComment($post, '<p>خط اول</p><p>خط دوم</p>');

    $html = cwRender($post);

    expect($html)->toContain('خط اول')->toContain('خط دوم')
        ->not->toContain('&lt;p&gt;');
});

test('a script tag in a comment is neutralised', function () {
    $post = cwPost();
    cwComment($post, 'سلام <script>alert(1)</script> خداحافظ');

    $html = cwRender($post);

    expect($html)->not->toContain('<script>alert(1)</script>')
        ->and($html)->toContain('سلام');
});

test('with no post in the loop it renders the editor sample', function () {
    expect(cwRender(null))->toContain('دیدگاه نمونه');
});

test('a post with no comments shows the empty line', function () {
    expect(cwRender(cwPost()))->toContain('هنوز دیدگاهی ثبت نشده');
});

test('the form appears for a signed-in user and only when the post is commentable', function () {
    $post = cwPost();

    $this->actingAs(User::factory()->create());
    expect(cwRender($post))->toContain(route('comments.store'))->toContain('<form');

    $post->update(['is_commentable' => false]);
    expect(cwRender($post))->not->toContain('<form');
});

test('a guest is asked to sign in instead of getting the form', function () {
    expect(cwRender(cwPost()))->toContain('وارد حساب کاربری')->not->toContain('<form');
});

/**
 * RULES.md ۴.۲ — چرخه‌ی واقعی: برگه‌ی قالب در DB ⇒ درخواست HTTP به آدرس نوشته.
 * همان مسیری که روی سایت اجرا می‌شود (PostController ⇒ artmentor::single-post).
 */
test('through the real single-post template the comments reach the published page', function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');

    $post = cwPost();
    cwComment($post, 'دیدگاه روی صفحه‌ی واقعی', 'نازنین قاسمی');

    $page = Page::create([
        'title'  => 'قالب تک‌نوشته تست',
        'slug'   => 'cw-template',
        'status' => 'published',
        'config' => ['containers' => [[
            'id' => 'c_cw', 'type' => 'container', 'children' => [
                ['id' => 'w_cw', 'type' => 'widget', 'widget' => 'comments', 'content' => []],
            ],
        ]]],
    ]);

    Setting::set('bootstrap_theme_blog_single_template', 'page:' . $page->id);

    $html = $this->get(route('blog.show', $post->slug))->assertOk()->getContent();

    expect($html)->toContain('دیدگاه روی صفحه‌ی واقعی')
        ->toContain('نازنین قاسمی')
        ->toContain('bs-bsg-comments');
})->skip(
    fn () => ! \Illuminate\Support\Facades\Schema::hasColumn('pages', 'config'),
    'ستون pages.config در هیچ migration‌ای نیست (واگرایی اسکیمای ثبت‌شده در CLAUDE.md) ⇒ روی DB تست وجود ندارد؛ این مسیر دستی روی arta_site تأیید شد.'
);

/**
 * سمت ویرایشگر (کانواس) — RULES.md ۴.۲ می‌گوید رندرر PHP و JS دو پیاده‌سازی جدا هستند،
 * پس وجود واقعی ویجت در پنل المان‌ها و پنل تنظیمات هم باید قفل شود، نه فقط رندر سایت.
 * (رفتار خود کانواس: modules/ArtMentor/Resources/js/widgets/comments.js)
 */
test('the widget is wired into the editor: element tile and settings panel', function () {
    // پنل تنظیمات واقعاً کامپایل و رندر می‌شود (نه فقط «فایل وجود دارد»)
    $panel = view('artmentor::partials.widget-settings.comments')->render();

    expect($panel)->toContain("selected.widget === 'comments'")
        ->toContain('selected.content.showTitle')
        ->toContain('selected.content.title')
        ->toContain('selected.content.showCount')
        ->toContain('selected.content.limit')
        ->toContain('selected.content.order')
        ->toContain('selected.content.showAvatar')
        ->toContain('selected.content.showReplies');

    // کاشی کشیدن-و-رها + اتصال پنل در ویرایشگر (مسیر HTTP ویرایشگر در تست
    // در دسترس نیست: روت‌های ماژول موقع boot ثبت می‌شوند و جدول modules با
    // RefreshDatabase خالی است؛ این مسیر دستی روی arta_site تأیید شد)
    $editor = file_get_contents(base_path('modules/ArtMentor/Resources/views/index.blade.php'));

    expect($editor)->toContain('data-widget-type="comments"')
        ->toContain("@include('artmentor::partials.widget-settings.comments')");
});

/**
 * ─── دیدگاه برای برگه‌ها (۲۰۲۶-۱۱-۱۶) ───────────────────────────────────────
 *
 * ستون افزایشی `comments.page_id` (تصمیم کاربر؛ دلیلش در migration). برگه عمداً
 * از `request()->attributes` می‌آید نه `$loopRecord` — چون source تازه در
 * loopRecord روی ۶۴ برگه‌ی زنده‌ی آرت‌منتور اثر می‌گذاشت.
 */
function cwPage(bool $commentable = false): Page
{
    return Page::create([
        'title'          => 'برگه‌ی تست دیدگاه',
        'slug'           => 'cw-page',
        'content'        => '',
        'status'         => 'published',
        'is_commentable' => $commentable,
    ]);
}

function cwRenderPage(Page $page, array $content = []): string
{
    request()->attributes->set('pb_current_page', $page);

    try {
        return pbRenderWidget(
            ['id' => 'w_cwp', 'type' => 'widget', 'widget' => 'comments', 'content' => $content, 'style' => [], 'advanced' => []],
            null,
            null,
        );
    } finally {
        request()->attributes->remove('pb_current_page');
    }
}

test('a page comment is stored on page_id and never on post_id', function () {
    $page = cwPage();
    Comment::create(['page_id' => $page->id, 'author_name' => 'سارا نجفی', 'content' => 'دیدگاه برگه', 'status' => 'approved']);

    $row = Comment::first();

    expect($row->post_id)->toBeNull()
        ->and($row->page_id)->toBe($page->id)
        ->and($row->page->slug)->toBe('cw-page')
        ->and($page->comments()->count())->toBe(1);
});

test('the widget renders the comments of the current page', function () {
    $page = cwPage();
    Comment::create(['page_id' => $page->id, 'author_name' => 'سارا نجفی', 'content' => 'دیدگاه روی برگه', 'status' => 'approved']);

    expect(cwRenderPage($page))->toContain('دیدگاه روی برگه')->toContain('سارا نجفی')->toContain('(۱)');
});

test('post comments and page comments never leak into each other', function () {
    $post = cwPost();
    $page = cwPage();
    cwComment($post, 'فقط مال نوشته');
    Comment::create(['page_id' => $page->id, 'author_name' => 'ن', 'content' => 'فقط مال برگه', 'status' => 'approved']);

    expect(cwRender($post))->toContain('فقط مال نوشته')->not->toContain('فقط مال برگه')
        ->and(cwRenderPage($page))->toContain('فقط مال برگه')->not->toContain('فقط مال نوشته');
});

test('the page form follows pages.is_commentable, which defaults to off', function () {
    $this->actingAs(User::factory()->create());

    expect(cwPage()->is_commentable)->toBeFalsy()
        ->and(cwRenderPage(cwPage()))->not->toContain('<form');

    $page = Page::first();
    $page->update(['is_commentable' => true]);

    expect(cwRenderPage($page->fresh()))->toContain('<form')->toContain('name="page_id"');
});

test('with neither a post nor a page it still falls back to the sample', function () {
    expect(cwRender(null))->toContain('دیدگاه نمونه');
});
