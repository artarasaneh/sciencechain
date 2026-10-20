<?php

use App\Models\User;
use App\Models\Widget;
use App\Models\WidgetItem;
use App\Models\WidgetZone;

/**
 * «ابزارک‌ها» (بوت‌استرپ کاستومایزر، RULES.md ۴.۱۰ map از قبل کامل بود — ۲۰۲۶-۱۰-۱۸ audit) —
 * اولین Pest coverage واقعی مسیرهای ادمین WidgetController/WidgetZoneController/
 * WidgetAssignmentController. تا این audit هیچ تست Feature‌ای این مسیرها را مستقیم صدا
 * نمی‌زد (پنل customizer خودش از همین مسیرها استفاده می‌کند، طبق نقشه‌ی بالای
 * resources/views/admin/themes/bootstrap-customizer/widgets.blade.php).
 *
 * 🐛 باگ واقعی پیدا و رفع شد ضمن audit: WidgetZoneController::update() از همون
 * StoreWidgetZoneRequest ذخیره استفاده می‌کرد که `name` را `required` می‌دانست —
 * فیلد name در فرم ویرایش disabled است (resources/views/admin/widgets/zones/edit.blade.php)
 * پس هیچ‌وقت در درخواست فرستاده نمی‌شد ⇒ هر ذخیره‌ی label/description همیشه با
 * «The name field is required.» رد می‌شد (redirect back، نه حتی ۴۲۲، چون فرم کلاسیک
 * HTML است). رفع شد با UpdateWidgetZoneRequest مستقل (بدون قانون name) — دقیقاً
 * همون الگوی StoreWidgetRequest/UpdateWidgetRequest که از قبل برای Widget وجود داشت.
 */
function wacAdmin($test): User
{
    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');
    $test->actingAs($admin);

    return $admin;
}

// -------------------------------------------------------------------------
// WidgetZoneController
// -------------------------------------------------------------------------

test('creating a zone with a valid name/label succeeds and stores it', function () {
    wacAdmin($this);

    $this->post(route('admin.widget-zones.store'), [
        'name' => 'wac-test-zone', 'label' => 'زون تست', 'description' => 'توضیح',
    ])->assertRedirect(route('admin.widget-zones.index'));

    expect(WidgetZone::where('name', 'wac-test-zone')->exists())->toBeTrue();
});

test('creating a zone rejects an invalid name (uppercase/space) and a duplicate name', function () {
    wacAdmin($this);
    WidgetZone::create(['name' => 'wac-dup', 'label' => 'اول']);

    $this->post(route('admin.widget-zones.store'), ['name' => 'Bad Name!', 'label' => 'x'])
        ->assertSessionHasErrors('name');

    $this->post(route('admin.widget-zones.store'), ['name' => 'wac-dup', 'label' => 'دوم'])
        ->assertSessionHasErrors('name');
});

test('regression (2026-10-18 bug): updating a zone\'s label/description succeeds without sending name', function () {
    wacAdmin($this);
    $zone = WidgetZone::create(['name' => 'wac-edit-zone', 'label' => 'قبل', 'description' => 'قبل']);

    // دقیقاً همون چیزی که فرم واقعی می‌فرسته — بدون کلید name (disabled input)
    $this->put(route('admin.widget-zones.update', $zone), [
        'label' => 'بعد', 'description' => 'بعد',
    ])->assertRedirect(route('admin.widget-zones.index'))->assertSessionDoesntHaveErrors();

    $zone->refresh();
    expect($zone->label)->toBe('بعد')
        ->and($zone->description)->toBe('بعد')
        ->and($zone->name)->toBe('wac-edit-zone'); // دست‌نخورده
});

test('a zone update still rejects an empty label', function () {
    wacAdmin($this);
    $zone = WidgetZone::create(['name' => 'wac-empty-label', 'label' => 'قبل']);

    $this->put(route('admin.widget-zones.update', $zone), ['label' => ''])
        ->assertSessionHasErrors('label');
});

test('destroying a zone removes it', function () {
    wacAdmin($this);
    $zone = WidgetZone::create(['name' => 'wac-destroy-zone', 'label' => 'حذف‌شدنی']);

    $this->delete(route('admin.widget-zones.destroy', $zone))
        ->assertRedirect(route('admin.widget-zones.index'));

    expect(WidgetZone::where('name', 'wac-destroy-zone')->exists())->toBeFalse();
});

// -------------------------------------------------------------------------
// WidgetController
// -------------------------------------------------------------------------

test('creating a widget with a valid type succeeds (JSON)', function () {
    wacAdmin($this);

    $resp = $this->postJson(route('admin.widgets.store'), [
        'title' => 'ویجت تست', 'type' => 'html', 'content' => '<p>سلام</p>', 'is_active' => true,
    ])->assertOk();

    expect($resp->json('success'))->toBeTrue();
    expect(Widget::where('title', 'ویجت تست')->exists())->toBeTrue();
});

test('creating a widget rejects an unknown type', function () {
    wacAdmin($this);

    $this->postJson(route('admin.widgets.store'), ['title' => 'x', 'type' => 'not-a-real-type'])
        ->assertStatus(422)
        ->assertJsonValidationErrors('type');
});

test('updating a widget\'s title/content succeeds', function () {
    wacAdmin($this);
    $widget = Widget::create(['title' => 'قبل', 'type' => 'html', 'content' => 'قبل', 'is_active' => true]);

    $this->putJson(route('admin.widgets.update', $widget), [
        'title' => 'بعد', 'type' => 'html', 'content' => 'بعد',
    ])->assertOk();

    expect($widget->refresh()->title)->toBe('بعد')->and($widget->content)->toBe('بعد');
});

test('destroying a widget deletes it and its items (cascade)', function () {
    wacAdmin($this);
    $widget = Widget::create(['title' => 'حذف‌شدنی', 'type' => 'links', 'is_active' => true]);
    $item = WidgetItem::create(['widget_id' => $widget->id, 'title' => 'آیتم', 'target' => '_self', 'order' => 1]);

    $this->deleteJson(route('admin.widgets.destroy', $widget))->assertOk();

    expect(Widget::find($widget->id))->toBeNull()
        ->and(WidgetItem::find($item->id))->toBeNull();
});

/**
 * ۲۰۲۶-۱۰-۲۰ (تصمیم کاربر، گزینه‌ی «ج» برای «حذف ویجت از یک zone فقط detach می‌کند»): رفتار detach عمداً
 * دست‌نخورده ماند (مثل وردپرس: غیرفعال، نه حذف)؛ فقط این‌جا — لیست عمومی `/admin/widgets` — ویجتی که به
 * هیچ zone وصل نیست یک برچسب «بدون ناحیه» می‌گیرد تا بی‌صدا در لیست گم نشود.
 */
test('a widget attached to no zone shows the "بدون ناحیه" badge; one with a zone does not', function () {
    wacAdmin($this);
    $zone = WidgetZone::firstOrCreate(['name' => 'wac-orphan-zone'], ['label' => 'زون']);
    $orphan = Widget::create(['title' => 'ویجت یتیم تست', 'type' => 'html', 'is_active' => true]);
    $assigned = Widget::create(['title' => 'ویجت وصل تست', 'type' => 'html', 'is_active' => true]);
    $assigned->zones()->attach($zone->name, ['order' => 1]);

    expect($orphan->zones()->count())->toBe(0)->and($assigned->zones()->count())->toBe(1);

    $html = $this->get(route('admin.widgets.index'))->assertOk()->getContent();
    // دقیقاً یک برچسب «بدون ناحیه» در کل لیست — فقط برای ویجت یتیم (ویجت وصل‌شده هیچ‌کدام از برچسب‌های
    // دیگر صفحه را ندارد که این متن را به‌طور تصادفی تولید کند).
    expect(substr_count($html, 'بدون ناحیه'))->toBe(1);
});

test('widget items: store, update, reorder and destroy all work and stay scoped to their own widget', function () {
    wacAdmin($this);
    $widgetA = Widget::create(['title' => 'A', 'type' => 'links', 'is_active' => true]);
    $widgetB = Widget::create(['title' => 'B', 'type' => 'links', 'is_active' => true]);

    $this->postJson(route('admin.widgets.items.store', $widgetA), ['title' => 'آیتم ۱', 'target' => '_blank'])->assertOk();
    $item1 = $widgetA->items()->first();
    $this->postJson(route('admin.widgets.items.store', $widgetA), ['title' => 'آیتم ۲', 'target' => '_self'])->assertOk();
    $item2 = $widgetA->items()->where('title', 'آیتم ۲')->first();

    // ترتیب معکوس
    $this->postJson(route('admin.widgets.items.reorder', $widgetA), ['ids' => [$item2->id, $item1->id]])->assertOk();
    expect($item1->refresh()->order)->toBe(2)->and($item2->refresh()->order)->toBe(1);

    $this->putJson(route('admin.widgets.items.update', [$widgetA, $item1]), ['title' => 'ویرایش‌شده', 'target' => '_self'])
        ->assertOk();
    expect($item1->refresh()->title)->toBe('ویرایش‌شده');

    // آیتمِ widgetA را نمی‌شود از طریق widgetB به‌روزرسانی/حذف کرد
    $this->putJson(route('admin.widgets.items.update', [$widgetB, $item1]), ['title' => 'x', 'target' => '_self'])
        ->assertStatus(404);
    $this->deleteJson(route('admin.widgets.items.destroy', [$widgetB, $item1]))->assertStatus(404);

    $this->deleteJson(route('admin.widgets.items.destroy', [$widgetA, $item1]))->assertOk();
    expect(WidgetItem::find($item1->id))->toBeNull();
});

// -------------------------------------------------------------------------
// WidgetAssignmentController — همون مسیرهایی که پنل customizer «ابزارک‌ها» واقعاً صدا می‌زند
// -------------------------------------------------------------------------

test('panelZones only returns footer-col-*/sidebar/offcanvas zones with their assigned widgets', function () {
    wacAdmin($this);
    WidgetZone::firstOrCreate(['name' => 'footer-col-1'], ['label' => 'ستون ۱']);
    $header = WidgetZone::firstOrCreate(['name' => 'header'], ['label' => 'سربرگ']);
    $widget = Widget::create(['title' => 'ویجت پنل', 'type' => 'html', 'is_active' => true]);
    $header->widgets()->attach($widget->id, ['order' => 1]);

    $resp = $this->getJson(route('admin.widgets.panel.zones'))->assertOk();
    $names = collect($resp->json())->pluck('name');

    expect($names)->toContain('footer-col-1')->not->toContain('header');
});

test('assign attaches a widget to a zone with an incrementing order, unassign detaches it (widget itself stays)', function () {
    wacAdmin($this);
    $zone = WidgetZone::firstOrCreate(['name' => 'footer-col-1'], ['label' => 'ستون ۱']);
    $widget = Widget::create(['title' => 'ویجت الحاقی', 'type' => 'html', 'is_active' => true]);

    $this->postJson(route('admin.zones.assign', $zone), ['widget_id' => $widget->id])->assertOk();
    expect($zone->widgets()->where('widgets.id', $widget->id)->exists())->toBeTrue();

    $this->deleteJson(route('admin.zones.unassign', [$zone, $widget]))->assertOk();
    expect($zone->widgets()->where('widgets.id', $widget->id)->exists())->toBeFalse()
        ->and(Widget::find($widget->id))->not->toBeNull(); // فقط detach، نه حذف ویجت
});

test('toggle-active flips the widget\'s is_active flag', function () {
    wacAdmin($this);
    $widget = Widget::create(['title' => 'سوییچ', 'type' => 'html', 'is_active' => true]);

    $this->postJson(route('admin.widgets.toggle-active', $widget))->assertOk()->assertJson(['is_active' => false]);
    expect($widget->refresh()->is_active)->toBeFalse();
});

test('duplicate copies the widget with its items into the same zone right below the original, without mutating other zones\' order', function () {
    wacAdmin($this);
    $zone = WidgetZone::firstOrCreate(['name' => 'footer-col-1'], ['label' => 'ستون ۱']);
    $other = WidgetZone::firstOrCreate(['name' => 'footer-col-2'], ['label' => 'ستون ۲']);

    $widget = Widget::create(['title' => 'اصلی', 'type' => 'links', 'content' => 'x', 'is_active' => true]);
    WidgetItem::create(['widget_id' => $widget->id, 'title' => 'آیتم', 'target' => '_self', 'order' => 1]);
    $after = Widget::create(['title' => 'بعدی', 'type' => 'html', 'is_active' => true]);

    $zone->widgets()->attach($widget->id, ['order' => 1]);
    $zone->widgets()->attach($after->id, ['order' => 2]);
    $other->widgets()->attach($after->id, ['order' => 1]); // zone دیگر، نباید اثر بگیرد

    $resp = $this->postJson(route('admin.zones.widgets.duplicate', [$zone, $widget]))->assertOk();
    $copyId = $resp->json('widget.id');

    $copy = Widget::find($copyId);
    expect($copy->title)->toBe('اصلی')->and($copy->items)->toHaveCount(1)
        ->and($zone->widgets()->find($copyId)->pivot->order)->toBe(2)
        ->and($zone->widgets()->find($after->id)->pivot->order)->toBe(3)
        ->and($other->widgets()->find($after->id)->pivot->order)->toBe(1); // zone دیگر دست‌نخورده
});
