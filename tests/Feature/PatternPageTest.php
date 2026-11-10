<?php

use App\Models\Module;
use App\Models\Page;
use App\Models\Setting;
use App\Support\PatternPage;

/**
 * App\Support\PatternPage — موتور مشترک «برگه به‌عنوان الگو» (دراپ‌داون‌های الگوی دلخواه + /_bsc/page/{id}).
 * 🐛 برگه‌های آرت‌منتوری (گروه «کتابخانه المنتور») قبلاً چون فقط `content` خونده می‌شد هیچی نشون نمی‌دادن.
 */

beforeEach(function () {
    view()->addNamespace('artmentor', base_path('modules/ArtMentor/Resources/views'));
    // ستون pages.config مال migration خودِ ماژول آرت‌منتوره (در DB تست اجرا نمی‌شه)
    if (! \Illuminate\Support\Facades\Schema::hasColumn('pages', 'config')) {
        \Illuminate\Support\Facades\Schema::table('pages', fn ($t) => $t->json('config')->nullable());
    }
});

function ppActivateArtMentor(): void
{
    Module::create(['name' => 'ArtMentor', 'slug' => 'art-mentor', 'version' => '1.0.0', 'status' => 'active', 'path' => base_path('modules/ArtMentor')]);
}

function ppBuilderPage(string $status = 'published'): Page
{
    return Page::create(['title' => 'الگوی آرت‌منتور', 'slug' => 'pp-builder-' . $status, 'status' => $status, 'content' => '',
        'config' => ['version' => '1.0', 'containers' => [['id' => 'c_pp', 'type' => 'container', 'layout' => [], 'style' => [], 'advanced' => [],
            'children' => [['id' => 'w_pp', 'type' => 'widget', 'widget' => 'html', 'content' => ['html' => '<p>PPBUILDER</p>'], 'style' => [], 'advanced' => []]]]]]]);
}

test('a plain page returns its content unchanged and unpublished or missing pages return nothing', function () {
    $plain = Page::create(['title' => 'ساده', 'slug' => 'pp-plain', 'status' => 'published', 'content' => '<section>PPPLAIN</section>']);
    $draft = Page::create(['title' => 'پیش‌نویس', 'slug' => 'pp-draft', 'status' => 'draft', 'content' => 'DRAFT']);

    expect(PatternPage::html($plain->id))->toBe('<section>PPPLAIN</section>')
        ->and(PatternPage::html($draft->id))->toBe('')
        ->and(PatternPage::html(999999))->toBe('')
        ->and(PatternPage::fromValue('default'))->toBe('')
        ->and(PatternPage::fromValue('page:' . $plain->id))->toBe('<section>PPPLAIN</section>');
});

test('an ArtMentor page renders its containers when the module is active', function () {
    ppActivateArtMentor();
    $page = ppBuilderPage();

    expect(PatternPage::html($page->id))->toContain('data-container-id="c_pp"')->toContain('PPBUILDER');

    // همه‌ی مصرف‌کننده‌ها از همین موتور می‌خونن: الگوی پاورقی + endpoint پیش‌نمایش زنده
    Setting::set('bootstrap_theme_footer_pattern_select', 'page:' . $page->id);
    expect(bs_pattern_html('footer_pattern_select'))->toContain('PPBUILDER');
    $this->get('/_bsc/page/' . $page->id)->assertOk()->assertSee('PPBUILDER', false);
});

test('an ArtMentor page falls back to its content when the module is inactive', function () {
    $page = ppBuilderPage();

    expect(PatternPage::html($page->id))->toBe('');
});

test('an ArtMentor pattern brings the interactive runtime once, wrapped with its page id', function () {
    ppActivateArtMentor();
    $page = ppBuilderPage();

    expect(\App\Support\BuilderRuntime::tail())->toBe(''); // هنوز بلوکی رندر نشده

    $first = PatternPage::html($page->id);
    $second = PatternPage::html($page->id);
    expect($first)->toContain('id="pb-runtime-css"')->toContain('<div data-pb-page="' . $page->id . '">')
        ->and($second)->not->toContain('id="pb-runtime-css"')->toContain('data-pb-page="' . $page->id . '"');

    $tail = \App\Support\BuilderRuntime::tail();
    expect($tail)->toContain('js/artmentor/runtime-core.js?v=')->toContain('js/artmentor/runtime-widgets.js?v=')->toContain('window.pbWidgetPageUrl')
        ->toContain('new MutationObserver')->toContain('PB_DEFAULT_PAGE = null');
});

test('a full ArtMentor page keeps its own runtime and gets no duplicate', function () {
    ppActivateArtMentor();
    $page = ppBuilderPage();

    \App\Support\BuilderRuntime::markPageRuntime();
    expect(PatternPage::html($page->id))->not->toContain('pb-runtime-css')
        ->and(\App\Support\BuilderRuntime::tail())->toBe('');
});

test('the live preview runtime endpoint serves the full runtime only with the module active', function () {
    $this->get('/_bsc/builder-runtime')->assertNotFound();
    ppActivateArtMentor();
    $this->get('/_bsc/builder-runtime')->assertOk()->assertSee('window.pbInitScope', false);
});
