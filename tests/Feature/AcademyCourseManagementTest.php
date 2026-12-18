<?php

use App\Models\Module;
use App\Models\User;
use App\Modules\ModuleManager;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Modules\Academy\Mail\CourseStudentMessage;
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
    $this->course = Course::create(['title' => 'آموزش نمونه', 'slug' => 'manage-sample-course', 'status' => 'published', 'legacy_id' => 80]);
});

it('lists course actions and calculates revenue only from paid and paid legacy orders', function () {
    foreach ([
        ['amount' => 500, 'currency' => 'IRT', 'status' => 'paid'],
        ['amount' => 300, 'currency' => 'IRR', 'status' => 'legacy', 'legacy_status' => 'completed/paid'],
        ['amount' => 400, 'currency' => 'IRR', 'status' => 'legacy', 'legacy_status' => 'cancelled/unpaid'],
        ['amount' => 900, 'currency' => 'IRR', 'status' => 'review'],
    ] as $order) {
        $saved = $this->course->orders()->create(['reference' => (string) Str::uuid(), ...$order]);
        if (isset($order['legacy_status'])) {
            $saved->forceFill(['legacy_status' => $order['legacy_status']])->save();
        }
    }

    $this->actingAs($this->manager)->get(route('admin.academy.courses.index'))->assertOk()
        ->assertSeeInOrder(['شناسه', 'عنوان', 'مدرس', 'قیمت', 'فروش‌ها', 'درآمد', 'تعداد دانشجویان', 'اقدامات'])
        ->assertSeeInOrder(['عدم انتشار', 'ارسال اعلان', 'دانش‌آموزان', 'آمار', 'ارسال پیام', 'ویرایش', 'حذف']);
    $this->get(route('admin.academy.courses.statistics', $this->course))->assertOk()
        ->assertViewHas('course', fn (Course $course) => (int) $course->sales_count === 2 && (int) $course->revenue_rials === 5300);
    $this->get(route('admin.academy.courses.students', $this->course))->assertOk();

    $this->patch(route('admin.academy.courses.publication', $this->course), ['published' => false])->assertRedirect();
    expect($this->course->fresh()->status)->toBe(Course::STATUS_DRAFT);
    $this->patch(route('admin.academy.courses.publication', $this->course), ['published' => true])->assertRedirect();
    expect($this->course->fresh()->isPublished())->toBeTrue();

    $this->delete(route('admin.academy.courses.destroy', $this->course))->assertSessionHas('error');
    expect($this->course->fresh())->not->toBeNull();
    $empty = Course::create(['title' => 'پیش‌نویس', 'slug' => 'empty-preview-course']);
    $this->delete(route('admin.academy.courses.destroy', $empty))->assertRedirect(route('admin.academy.courses.index'));
    expect($empty->fresh())->toBeNull();
});

it('scopes student announcements and queued email to eligible course participants', function () {
    Mail::fake();
    $student = User::factory()->create();
    $expired = User::factory()->create();
    $outsider = User::factory()->create();
    $this->course->enrollments()->create(['user_id' => $student->id, 'source' => 'free', 'started_at' => now()]);
    $this->course->enrollments()->create(['user_id' => $expired->id, 'source' => 'free', 'started_at' => now()->subDays(5), 'expires_at' => now()->subDay()]);
    $announcement = route('admin.academy.courses.send', [$this->course, 'announcement']);
    $email = route('admin.academy.courses.send', [$this->course, 'email']);

    $this->actingAs($outsider)->post($announcement, ['title' => 'غیرمجاز', 'body' => 'نمونه'])->assertRedirect(route('login'));
    $this->actingAs($this->manager)
        ->post($announcement, ['title' => 'اطلاعیهٔ دوره', 'body' => '<img src=x onerror=alert(1)>'])->assertSessionHasNoErrors();
    $this->post($email, ['title' => 'پیام مدرسه', 'body' => 'متن پیام'])->assertSessionHasNoErrors();
    Mail::assertQueued(CourseStudentMessage::class, 1);
    Mail::assertQueued(CourseStudentMessage::class, function (CourseStudentMessage $mail) use ($student): bool {
        $mail->assertSeeInHtml('متن پیام');

        return $mail->hasTo($student->email) && $mail->messageTitle === 'پیام مدرسه';
    });

    $this->actingAs($student)->get(route('academy.account.courses'))->assertOk()
        ->assertSee('اطلاعیهٔ دوره')->assertSee('<img src=x onerror=alert(1)>');
    $this->actingAs($expired)->get(route('academy.account.courses'))->assertOk()->assertDontSee('اطلاعیهٔ دوره');
    $this->actingAs($outsider)->get(route('academy.account.courses'))->assertOk()->assertDontSee('اطلاعیهٔ دوره');
});
