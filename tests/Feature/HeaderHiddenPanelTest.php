<?php

use App\Models\Page;
use App\Models\Setting;
use App\Support\HeaderHiddenPanel;

/**
 * «پنل مخفی سربرگ» (المان «محتوای کشویی») — App\Support\HeaderHiddenPanel.
 */

function hpEl(string $sel, string $type = 'dropdown-content'): string
{
    $key = $type === 'dropdown-content' ? 'dropdownContentSelect' : 'customTemplateSelect';

    return bs_render_topbar_element(['id' => 'd', 'type' => $type, $key => $sel,
        'gap' => ['top' => '', 'right' => '', 'bottom' => '', 'left' => '', 'unit' => 'px', 'linked' => true]], null, null, 'سایت');
}

function hpPage(): Page
{
    return Page::create(['title' => 'پنل', 'slug' => 'hp-test', 'status' => 'published', 'content' => '<p class="hp-x">محتوای پنل</p><img src="/x.png">']);
}

test('without delay the panel content is live', function () {
    $p = hpPage();
    expect(hpEl('page:' . $p->id))->toContain('style="min-width:260px"><p class="hp-x">محتوای پنل</p>')
        ->not->toContain('bs-hp-tpl');
});

test('with delay the dropdown panel content (including images) is inside a template', function () {
    $p = hpPage();
    Setting::set('bootstrap_theme_speed_delay_header_hidden_panel', '1');

    expect(hpEl('page:' . $p->id))->toContain('style="min-width:260px"><template class="bs-hp-tpl"><p class="hp-x">محتوای پنل</p><img src="/x.png"></template></div>');
});

test('the always-visible custom-template element is never deferred', function () {
    $p = hpPage();
    Setting::set('bootstrap_theme_speed_delay_header_hidden_panel', '1');

    expect(hpEl('page:' . $p->id, 'custom-template'))->toContain('محتوای پنل')->not->toContain('bs-hp-tpl');
});

test('no selected or unpublished page renders nothing', function () {
    $p = hpPage();
    $p->update(['status' => 'draft']);
    Setting::set('bootstrap_theme_speed_delay_header_hidden_panel', '1');

    expect(hpEl('default'))->toBe('')->and(hpEl('page:' . $p->id))->toBe('');
});
