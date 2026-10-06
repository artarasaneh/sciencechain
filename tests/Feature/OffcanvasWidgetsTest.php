<?php

use App\Models\Setting;
use App\Models\User;
use App\Models\Widget;
use App\Models\WidgetZone;
use App\Support\OffcanvasWidgets;

/**
 * «ابزارک‌های بوم خاموش»: ناحیه‌ی ابزارک `offcanvas`، رندر داخل پنل المان
 * «نوار کناری بوم خاموش» و جزء «تأخیر رندر» آن.
 */

beforeEach(fn () => OffcanvasWidgets::flush());

/** یک ابزارک html فعال در ناحیه‌ی بوم خاموش. */
function ocWidget(string $html = '<p class="oc-test">سلام بوم</p>'): Widget
{
    $w = Widget::create(['title' => 'تست بوم', 'type' => 'html', 'content' => $html, 'is_active' => true]);
    WidgetZone::where('name', 'offcanvas')->firstOrFail()->widgets()->attach($w->id, ['order' => 1]);

    return $w;
}

/** المان «نوار کناری بوم خاموش» یک نوار. */
function ocElement(): string
{
    return bs_render_topbar_element(['id' => 'oc1', 'type' => 'offcanvas-sidebar', 'gap' => ['top' => '', 'right' => '', 'bottom' => '', 'left' => '', 'unit' => 'px', 'linked' => true]], null, null, 'سایت');
}

function ocAdmin(): User
{
    $u = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $u->assignRole('admin');

    return $u;
}

test('the migration creates the offcanvas widget zone exactly once', function () {
    expect(WidgetZone::where('name', 'offcanvas')->count())->toBe(1)
        ->and(WidgetZone::where('name', 'offcanvas')->value('label'))->toBe('بوم خاموش');

    // idempotent: اجرای دوباره‌ی up() ردیف تکراری نمی‌سازه
    (require database_path('migrations/2026_10_06_000001_add_offcanvas_widget_zone.php'))->up();
    expect(WidgetZone::where('name', 'offcanvas')->count())->toBe(1);
});

test('the customizer widgets panel lists the offcanvas zone', function () {
    $zones = collect($this->actingAs(ocAdmin())->getJson(route('admin.widgets.panel.zones'))->assertOk()->json())->pluck('name');
    expect($zones)->toContain('offcanvas'); // seederها در RefreshDatabase اجرا نمی‌شن ⇒ فقط ناحیه‌ی migration
});

test('no widgets means no widgets block in the panel', function () {
    expect(OffcanvasWidgets::render())->toBe('')
        ->and(ocElement())->not->toContain('bsc-oc-widgets');
});

test('active offcanvas widgets render inside the panel body after the menu', function () {
    ocWidget();
    $html = ocElement();

    expect($html)->toContain('<div class="bsc-oc-widgets">')->toContain('سلام بوم')
        ->and(strpos($html, 'bsc-oc-widgets'))->toBeGreaterThan(strpos($html, '<ul class="list-unstyled">'))
        ->and($html)->not->toContain('bs-oc-tpl');
});

test('inactive widgets are not rendered', function () {
    ocWidget()->update(['is_active' => false]);
    expect(OffcanvasWidgets::render())->toBe('');
});

test('delay-render keeps the widgets inside a template', function () {
    ocWidget();
    Setting::set('bootstrap_theme_speed_delay_offcanvas_widgets', '1');

    expect(OffcanvasWidgets::render())->toStartWith('<div class="bsc-oc-widgets"><template class="bs-oc-tpl">')
        ->toContain('سلام بوم');
});

test('the JS mirror HTML is only sent to admins', function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    ocWidget('<p>admin-only-xyz</p>');

    $guest = $this->get('/')->assertOk()->getContent();
    expect($guest)->toContain('var BSC_OC_WIDGETS_HTML = ""');

    OffcanvasWidgets::flush();
    $admin = $this->actingAs(ocAdmin())->get('/')->assertOk()->getContent();
    expect($admin)->toContain('admin-only-xyz')->not->toContain('var BSC_OC_WIDGETS_HTML = ""');
});
