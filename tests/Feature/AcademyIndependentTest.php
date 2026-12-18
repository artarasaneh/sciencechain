<?php

use App\Models\Module;
use App\Models\TeamMember;
use App\Models\User;
use App\Modules\ModuleManager;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Modules\Academy\Models\AcademyOrder;
use Modules\Academy\Models\Course;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->withoutVite();
    Cache::forget('active_modules');
    Module::updateOrCreate(['slug' => 'academy'], ['name' => 'Academy', 'status' => 'active', 'path' => 'modules/Academy']);
    foreach (glob(base_path('modules/Academy/Database/Migrations/*.php')) as $file) {
        (require $file)->up();
    }
    app(ModuleManager::class)->loadActive();
    app('router')->getRoutes()->refreshNameLookups();
    config(['academy-commerce.bank_card' => '0000-0000-0000-0000']);
    Storage::fake('local');
});

it('buys a course without Shop and grants access only after the receipt is approved', function () {
    expect(module_active('shop'))->toBeFalse()->and(Route::has('shop.cart.index'))->toBeFalse();
    $manager = User::factory()->create();
    $manager->assignRole(Role::findOrCreate('admin', 'web'));
    $buyer = User::factory()->create();
    $this->actingAs($manager)->post(route('admin.academy.courses.store'), [
        'title' => 'دورهٔ خرید آزمایشی', 'slug' => 'independent-test', 'status' => 'published',
        'is_free' => 0, 'price' => 25000,
    ])->assertSessionHasNoErrors();
    $course = Course::where('slug', 'independent-test')->sole();
    $lesson = $course->lessons()->create(['title' => 'جلسهٔ پولی', 'type' => 'text', 'body' => 'متن جلسه', 'status' => 'published']);

    $this->actingAs($buyer)->post(route('academy.buy', $course->slug))->assertRedirect();
    $order = AcademyOrder::query()->sole();
    $this->post(route('academy.buy', $course->slug))->assertRedirect(route('academy.orders.show', $order));
    $this->get(route('academy.orders.show', $order))->assertOk()->assertSee('ارسال رسید');
    $this->get(route('academy.learn', [$course->slug, $lesson->id]))->assertRedirect(route('academy.course', $course->slug));
    $this->post(route('academy.orders.submit', $order), [
        'receipt' => UploadedFile::fake()->image('receipt.png'),
    ])->assertSessionHasNoErrors();
    expect($order->fresh()->status)->toBe('review');
    $this->get(route('admin.academy.orders.receipt', $order))->assertRedirect(route('login'));

    $this->actingAs($manager)->get(route('admin.academy.orders.index'))->assertOk();
    $this->post(route('admin.academy.orders.approve', $order))->assertRedirect();
    $this->post(route('admin.academy.orders.approve', $order))->assertRedirect();
    expect($order->fresh()->status)->toBe('paid')->and($course->enrollments()->sole()->amount_paid)->toBe(25000);
    $this->actingAs($buyer)->get(route('academy.learn', [$course->slug, $lesson->id]))->assertOk()->assertSee('متن جلسه');
});

it('gives an explicitly linked instructor access only to their own course', function () {
    $manager = User::factory()->create();
    $manager->assignRole(Role::findOrCreate('admin', 'web'));
    $teacher = User::factory()->create();
    $member = TeamMember::create(['name' => 'مدرس نمونه', 'slug' => 'sample-teacher']);
    $own = Course::create(['title' => 'دورهٔ مدرس نمونه', 'slug' => 'owned', 'instructor_id' => $member->id]);
    $foreign = Course::create(['title' => 'دورهٔ دیگر', 'slug' => 'unowned']);
    $this->actingAs($manager)->get(route('admin.academy.instructors.index'))->assertOk();
    $this->patch(route('admin.academy.instructors.update', $member), ['email' => $teacher->email])->assertSessionHasNoErrors();
    $this->actingAs($teacher)->get(route('academy.instructor.index'))->assertOk()->assertSee($own->title)->assertDontSee($foreign->title);
    $this->get(route('academy.instructor.courses.edit', $own))->assertOk();
    $payload = ['title' => 'فصل جدید', 'sort' => 1, 'is_published' => 1];
    $this->post(route('academy.instructor.sections.store', $foreign), $payload)->assertNotFound();
    $this->post(route('academy.instructor.sections.store', $own), $payload)->assertSessionHasNoErrors();
    expect($own->sections()->count())->toBe(1);
});

it('links an imported instructor only when both the legacy identity and account email agree', function () {
    $teacher = User::factory()->create();
    $member = TeamMember::create(['name' => 'مدرس واردشده', 'slug' => 'imported-teacher', 'user_email' => 'different@example.test']);
    Course::create(['title' => 'دورهٔ واردشده', 'slug' => 'imported', 'instructor_id' => $member->id]);
    \Illuminate\Support\Facades\DB::table('academy_legacy_map')->insert([
        ['source' => 'rocketlms', 'entity' => 'instructor', 'legacy_id' => 28, 'local_id' => $member->id],
        ['source' => 'rocketlms', 'entity' => 'user', 'legacy_id' => 28, 'local_id' => $teacher->id],
    ]);
    $migration = require base_path('modules/Academy/Database/Migrations/2026_12_18_100002_link_verified_legacy_instructors.php');
    $migration->up();
    expect(\Modules\Academy\Support\InstructorAccess::memberId($teacher))->toBeNull();

    $member->update(['user_email' => $teacher->email]);
    $migration->up();
    $migration->up();

    expect(\Modules\Academy\Support\InstructorAccess::memberId($teacher))->toBe($member->id)
        ->and(\Illuminate\Support\Facades\DB::table('academy_instructors')->count())->toBe(1);
});

it('filters and sorts Academy orders while retaining filters on pagination links', function () {
    $manager = User::factory()->create();
    $manager->assignRole(Role::findOrCreate('admin', 'web'));
    $buyer = User::factory()->create(['email' => 'distinct-buyer@example.test']);
    $course = Course::create(['title' => 'دورهٔ فیلتر', 'slug' => 'filter-course']);
    $other = Course::create(['title' => 'دورهٔ دیگر', 'slug' => 'unfiltered-course']);
    $order = function (Course $subject, string $status, string $date, int $amount, string $currency = 'IRT') use ($buyer): AcademyOrder {
        $order = AcademyOrder::create([
            'reference' => (string) \Illuminate\Support\Str::uuid(), 'course_id' => $subject->id,
            'user_id' => $buyer->id, 'amount' => $amount, 'currency' => $currency, 'status' => $status,
        ]);
        $order->forceFill(['created_at' => $date])->save();

        return $order;
    };
    $first = $order($course, 'review', '2026-12-17 23:59:59', 120000, 'IRR');
    $second = $order($course, 'review', '2026-12-17 08:00:00', 15000);
    $differentCourse = $order($other, 'review', '2026-12-17 08:00:00', 5000);
    $differentStatus = $order($course, 'paid', '2026-12-17 08:00:00', 5000);
    $outsideDate = $order($course, 'review', '2026-12-18 00:00:00', 5000);

    $response = $this->actingAs($manager)->get(route('admin.academy.orders.index', [
        'q' => $buyer->email, 'course' => $course->id, 'status' => 'review',
        'from' => '2026-12-17', 'to' => '2026-12-17', 'sort' => 'highest',
    ]))->assertOk();
    $response->assertSeeInOrder([$second->reference, $first->reference])
        ->assertDontSee($differentCourse->reference)->assertDontSee($differentStatus->reference)->assertDontSee($outsideDate->reference)
        ->assertViewHas('orders', fn ($orders) => str_contains($orders->url(2), 'status=review'));

    $this->get(route('admin.academy.orders.index', ['q' => '%']))->assertOk()
        ->assertSee('سفارشی با این فیلترها پیدا نشد.');
});

it('filters and exports the instructor directory with consistent account and paid order data', function () {
    $manager = User::factory()->create();
    $manager->assignRole(Role::findOrCreate('admin', 'web'));
    $account = User::factory()->create([
        'email' => 'directory-teacher@example.test', 'is_active' => true, 'created_at' => '2025-03-08 23:59:59',
    ]);
    $disabled = User::factory()->create(['is_active' => false]);
    $member = TeamMember::create(['name' => '=مدرس CSV', 'slug' => 'directory-teacher', 'phone' => '09123456789']);
    $inactive = TeamMember::create(['name' => 'مدرس غیرفعال آزمایش', 'slug' => 'directory-inactive']);
    TeamMember::create(['name' => 'مدرس مستقل آزمایش', 'slug' => 'directory-unlinked']);
    \Illuminate\Support\Facades\DB::table('academy_instructors')->insert([
        ['user_id' => $account->id, 'team_member_id' => $member->id],
        ['user_id' => $disabled->id, 'team_member_id' => $inactive->id],
    ]);
    $course = Course::create(['title' => 'دورهٔ نمونه', 'slug' => 'directory-course', 'instructor_id' => $member->id]);
    foreach (['paid', 'review'] as $status) {
        $course->orders()->create(['reference' => (string) \Illuminate\Support\Str::uuid(), 'user_id' => $account->id,
            'amount' => 1300, 'currency' => 'IRT', 'status' => $status]);
    }

    $index = route('admin.academy.instructors.index');
    $filters = ['q' => '09123456789', 'status' => 'active', 'from' => '2025-03-08', 'to' => '2025-03-08', 'sort' => 'sales'];
    $export = route('admin.academy.instructors.export', $filters);
    $this->actingAs($account)->get($export)->assertRedirect(route('login'));
    $this->actingAs($manager)->get($index.'?'.http_build_query($filters))->assertOk()
        ->assertViewHas('counts', fn (array $totals) => $totals == ['total' => 3, 'active' => 1, 'unlinked' => 1, 'inactive' => 1])
        ->assertViewHas('members', function ($members) use ($member): bool {
            $row = $members->sole();

            return $row->is($member) && (int) $row->sales_count === 1 && (int) $row->purchases_count === 1
                && (int) $row->sales_rials === 13000 && (int) $row->purchases_rials === 13000;
        });
    $csv = $this->get($export)->assertOk()->assertDownload('academy-instructors.csv')->streamedContent();
    expect($csv)->toStartWith("\xEF\xBB\xBF")
        ->toContain("'=مدرس CSV", "'09123456789", 'directory-teacher@example.test')
        ->not->toContain($inactive->name);
    $this->get(route('admin.academy.instructors.access', $member))->assertOk()->assertSee($account->email);
    $this->patch(route('admin.academy.instructors.update', $member))->assertSessionHasNoErrors();
    $this->get($index.'?status=unlinked')->assertOk()->assertSee($member->name)->assertDontSee($inactive->name);
});
