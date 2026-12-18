<?php

use App\Models\Module;
use App\Models\TeamMember;
use App\Models\User;
use App\Modules\ModuleManager;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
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

    $this->manager = User::factory()->create();
    $this->manager->assignRole(Role::findOrCreate('admin', 'web'));
    $this->teacher = User::factory()->create();
    $this->member = TeamMember::create(['name' => 'مدرس نمونه', 'slug' => 'instructor-dashboard']);
    DB::table('academy_instructors')->insert(['team_member_id' => $this->member->id, 'user_id' => $this->teacher->id]);
    $this->course = Course::create(['title' => 'دورهٔ نمونه', 'slug' => 'instructor-dashboard-course', 'instructor_id' => $this->member->id, 'status' => 'published', 'access_days' => 10]);
    $this->buyer = User::factory()->create(['name' => 'دانشجوی خود مدرس']);
});

it('creates an owned draft and restricts orders and students to the current instructor', function () {
    $foreign = Course::create(['title' => 'دورهٔ مدرس دیگر', 'slug' => 'foreign-dashboard-course']);
    $foreignBuyer = User::factory()->create(['name' => 'دانشجوی مدرس دیگر']);
    $this->course->enrollments()->create(['user_id' => $this->buyer->id, 'source' => 'manual', 'started_at' => now()]);
    $foreign->enrollments()->create(['user_id' => $foreignBuyer->id, 'source' => 'manual', 'started_at' => now()]);
    foreach ([[$this->course, $this->buyer], [$foreign, $foreignBuyer]] as [$course, $buyer]) {
        $course->orders()->create(['reference' => (string) Str::uuid(), 'user_id' => $buyer->id,
            'amount' => 500, 'currency' => 'IRR', 'status' => 'review', 'receipt' => 'private/review.pdf']);
    }

    $this->actingAs($foreignBuyer)->get(route('academy.instructor.students.index'))->assertNotFound();
    $this->actingAs($this->teacher)->get(route('academy.instructor.courses.create'))->assertOk()
        ->assertSee('ساخت پیش‌نویس دوره')->assertSee(route('academy.instructor.courses.store'));
    $this->get(route('academy.instructor.media.draft-picker'))->assertOk();
    $this->post(route('academy.instructor.courses.store'), [
        'title' => 'پیش‌نویس مدرس', 'slug' => 'teacher-created-draft', 'price' => 2500, 'is_free' => 0,
        'body' => '<p>توضیحات پیش‌نویس</p>', 'status' => 'published', 'instructor_id' => 999,
    ])->assertSessionHasNoErrors();
    $draft = Course::where('slug', 'teacher-created-draft')->sole();
    expect($draft->status)->toBe(Course::STATUS_DRAFT)->and($draft->instructor_id)->toBe($this->member->id)
        ->and($draft->price)->toBe(2500);
    $this->get(route('academy.instructor.orders.index'))->assertOk()->assertSee($this->buyer->name)
        ->assertDontSee($foreignBuyer->name)->assertDontSee('private/review.pdf');
    $this->get(route('academy.instructor.students.index'))->assertOk()->assertSee($this->buyer->name)->assertDontSee($foreignBuyer->name);
});

it('summarizes the instructor’s paid sales by month and shows only their recent orders', function () {
    $this->travelTo(now()->startOfMonth()->addDays(10));

    $foreign = Course::create(['title' => 'دورهٔ خارج از پیشخوان', 'slug' => 'foreign-sales-course']);
    $createOrder = function (Course $course, string $status, int $amount, string $currency, $createdAt, $paidAt = null) {
        $order = $course->orders()->make([
            'reference' => (string) Str::uuid(), 'user_id' => $this->buyer->id,
            'status' => $status, 'currency' => $currency, 'amount' => $amount, 'paid_at' => $paidAt,
        ]);
        $order->created_at = $createdAt;
        $order->save();

        return $order;
    };

    $createOrder($this->course, 'paid', 100, 'IRT', now()->subMonth(), now());
    $createOrder($this->course, 'legacy', 200, 'IRR', now()->subMonth())
        ->forceFill(['legacy_status' => 'completed/paid'])->save();
    $createOrder($this->course, 'cancelled', 5000, 'IRR', now(), now());
    $createOrder($this->course, 'paid', 7000, 'IRR', now()->subMonths(12), now()->subMonths(12));
    $createOrder($foreign, 'paid', 8000, 'IRR', now(), now());

    $response = $this->actingAs($this->teacher)->get(route('academy.instructor.index'))
        ->assertOk()->assertSee('فروش ماهانه')->assertSee('آخرین سفارش‌ها')
        ->assertSee($this->course->title)->assertDontSee($foreign->title);

    $months = $response->viewData('monthlySales')->pluck('amount');
    expect($months)->toHaveCount(12)->and($months->sum())->toBe(1200)
        ->and($months[10])->toBe(200)->and($months[11])->toBe(1000);
});
