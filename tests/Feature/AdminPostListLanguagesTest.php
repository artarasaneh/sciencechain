<?php

use App\Models\Module;
use App\Models\Post;
use App\Models\User;
use App\Support\AdminListLanguage;
use Illuminate\Support\Facades\Cache;
use Modules\Translation\Models\Language;
use Modules\Translation\Support\AdminListLocale;
use Modules\Translation\Support\ContentDuplicator;
use Modules\Translation\Support\Locales;
use Modules\Translation\Support\PageContext;
use Modules\Translation\Support\Strings;
use Modules\Translation\Support\Translatable;
use Modules\Translation\Support\TranslationLinks;

/**
 * فهرست نوشته‌های ادمین در سایت چندزبانه — ۲۰۲۶-۱۲-۰۷.
 *
 * مثل Polylang/Botble: هر نوشته **یک ردیف**، و یک ستون به ازای هر زبان
 * (✓ زبان خود ردیف، ✎ ویرایش نسخه‌ی موجود، + افزودن ترجمه). پیش‌تر نسخه‌ی فارسی و
 * انگلیسی هر نوشته دو ردیف جدا بودند. زبان فهرست با `?lang=` عوض می‌شود (`all` = همه).
 */
function aplpOn(): void
{
    Cache::forget('active_modules');
    Module::updateOrCreate(
        ['slug' => 'translation'],
        ['name' => 'translation', 'status' => 'active', 'path' => 'modules/Translation', 'activated_at' => now()]
    );
    test()->artisan('migrate', ['--path' => 'modules/Translation/Database/Migrations', '--force' => true]);
    app(\App\Modules\ModuleManager::class)->loadActive();
    app()->register(\Modules\Translation\Providers\TranslationServiceProvider::class, true);
    app('router')->getRoutes()->refreshNameLookups();
    Locales::flush();
    TranslationLinks::flushMemo();
    Strings::flush();
    PageContext::flush();
    Translatable::flush();
}

function aplpEnglish(): void
{
    Language::create([
        'code' => 'en', 'url_prefix' => 'en', 'name' => 'انگلیسی', 'native_name' => 'English',
        'locale' => 'en_US', 'hreflang' => 'en', 'direction' => 'ltr', 'flag' => '🇬🇧',
        'is_default' => false, 'is_active' => true, 'order_column' => 1,
    ]);
    Locales::flush();
}

function aplpAdmin(): User
{
    $user = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $user->assignRole('admin');

    return $user;
}

/** یک نوشته‌ی فارسی + نسخه‌ی انگلیسی پیوندخورده‌اش. */
function aplpPair(User $user): array
{
    $fa = Post::create(['user_id' => $user->id, 'title' => 'نوشته‌ی دوزبانه', 'slug' => 'aplp-' . uniqid(),
        'content' => '<p>متن</p>', 'status' => 'published', 'published_at' => now()->subDay()]);
    $en = ContentDuplicator::translate($fa, 'en');
    $en->update(['title' => 'Bilingual post', 'slug' => 'aplp-en-' . uniqid(), 'status' => 'published']);

    return [$fa, $en];
}

it('shows each post once in the default language, with the English version as a language column', function () {
    aplpOn();
    aplpEnglish();
    $admin = aplpAdmin();
    [$fa, $en] = aplpPair($admin);

    $html = $this->actingAs($admin)->get(route('admin.posts.index'))->assertOk()->getContent();

    // ردیف فارسی هست، ردیف انگلیسی نه — نسخه‌ی انگلیسی فقط به‌صورت پیوند ویرایش در ستون زبان
    expect($html)->toContain('نوشته‌ی دوزبانه')
        ->not->toContain('Bilingual post')
        ->toContain('مجموع 1 پست')
        ->toContain('🇬🇧')
        ->toContain(route('admin.posts.edit', $en))
        ->toContain('aria-label="زبان فهرست"');
});

it('lists the English versions with ?lang=en and every version with ?lang=all', function () {
    aplpOn();
    aplpEnglish();
    $admin = aplpAdmin();
    [$fa, $en] = aplpPair($admin);

    $enHtml = $this->actingAs($admin)->get(route('admin.posts.index', ['lang' => 'en']))->assertOk()->getContent();
    expect($enHtml)->toContain('Bilingual post')
        ->not->toContain('نوشته‌ی دوزبانه')
        ->toContain(route('admin.posts.edit', $fa));   // ستون فارسی ⇒ ویرایش نسخه‌ی فارسی

    $this->actingAs($admin)->get(route('admin.posts.index', ['lang' => 'all']))
        ->assertOk()
        ->assertSee('Bilingual post')
        ->assertSee('نوشته‌ی دوزبانه')
        ->assertSee('مجموع 2 پست');
});

it('offers an add-translation button for a post that has no English version yet', function () {
    aplpOn();
    aplpEnglish();
    $admin = aplpAdmin();
    $post = Post::create(['user_id' => $admin->id, 'title' => 'فقط فارسی', 'slug' => 'aplp-only-' . uniqid(),
        'content' => '<p>متن</p>', 'status' => 'published', 'published_at' => now()->subDay()]);

    $this->actingAs($admin)->get(route('admin.posts.index'))
        ->assertOk()
        ->assertSee('فقط فارسی')
        ->assertSee('افزودن ترجمه‌ی انگلیسی', false)
        ->assertSee(route('admin.translations.store', ['post', $post->getKey(), 'en']), false);

    // همان آدرسی که دکمه‌ی «+» صدا می‌زند ⇒ نسخه‌ی انگلیسی ساخته و به فرمش برده می‌شود
    $this->actingAs($admin)
        ->post(route('admin.translations.store', ['post', $post->getKey(), 'en']))
        ->assertRedirect();
    expect(TranslationLinks::translation($post->fresh(), 'en'))->not->toBeNull();
});

it('falls back to the default language for an unknown ?lang and keeps the language on pagination links', function () {
    aplpOn();
    aplpEnglish();
    $admin = aplpAdmin();
    aplpPair($admin);

    $this->actingAs($admin)->get(route('admin.posts.index', ['lang' => 'xx']))
        ->assertOk()
        ->assertSee('نوشته‌ی دوزبانه')
        ->assertDontSee('Bilingual post');

    // ۱۶ نوشته‌ی انگلیسی ⇒ دو صفحه (۱۵تایی)؛ لینک صفحه‌ی ۲ باید lang=en را نگه دارد
    for ($i = 0; $i < 15; $i++) {
        aplpPair($admin);
    }
    $this->actingAs($admin)->get(route('admin.posts.index', ['lang' => 'en']))
        ->assertOk()
        ->assertSee('lang=en&amp;page=2', false);
});

it('removes the temporary list scope once the listing has run', function () {
    aplpOn();
    aplpEnglish();
    $admin = aplpAdmin();
    aplpPair($admin);

    $this->actingAs($admin)->get(route('admin.posts.index'))->assertOk();

    // scope موقت فقط در طول کوئری فهرست است؛ بعدش هر دو نسخه دوباره دیده می‌شوند
    expect(array_filter(
        array_keys(Post::getAllGlobalScopes()[Post::class] ?? []),
        fn ($id) => str_starts_with((string) $id, AdminListLocale::class)
    ))->toBe([]);
    expect(AdminListLanguage::run(Post::class, fn () => 'ok'))->toBe('ok');
});

it('leaves the post list untouched on a single-language site', function () {
    aplpOn();
    $admin = aplpAdmin();
    Post::create(['user_id' => $admin->id, 'title' => 'تک‌زبانه', 'slug' => 'aplp-single-' . uniqid(),
        'content' => '<p>متن</p>', 'status' => 'published', 'published_at' => now()->subDay()]);

    $this->actingAs($admin)->get(route('admin.posts.index'))
        ->assertOk()
        ->assertSee('تک‌زبانه')
        ->assertDontSee('زبان فهرست')
        ->assertDontSee('artaTranslationPost', false);
});
