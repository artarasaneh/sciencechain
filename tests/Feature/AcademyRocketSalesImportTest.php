<?php

use App\Models\Module;
use App\Models\User;
use App\Modules\ModuleManager;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Modules\Academy\Models\Course;
use Modules\Academy\Models\CourseCertificate;
use Modules\Academy\Models\CourseEnrollment;
use Modules\Academy\Models\CourseLesson;
use Modules\Academy\Models\LegacyMap;
use Modules\Academy\Models\LegacyRecord;
use Modules\Academy\Models\LessonProgress;
use Modules\Shop\Events\OrderPlaced;
use Modules\Shop\Events\PaymentSucceeded;
use Modules\Shop\Models\Order;
use Modules\Shop\Models\Payment;
use Spatie\Permission\Models\Role;
use Tests\Support\RocketSource;

/**
 * واردکننده‌ی Rocket LMS، بخش‌های سفارش، فروش، پیشرفت و گواهی (۲۰۲۶-۱۲-۰۷).
 */
beforeEach(function () {
    Cache::forget('active_modules');
    foreach ([['shop', 'modules/Shop'], ['academy', 'modules/Academy']] as [$slug, $path]) {
        Module::updateOrCreate(['slug' => $slug], ['name' => $slug, 'status' => 'active', 'path' => $path, 'activated_at' => now()]);
    }
    if (! Schema::hasTable('products')) {
        $this->artisan('migrate', ['--path' => 'modules/Shop/Database/Migrations', '--force' => true]);
        app(Kernel::class)->setArtisan(null);
    }
    foreach (glob(base_path('modules/Academy/Database/Migrations/*.php')) as $file) {
        (require $file)->up();
    }
    app(ModuleManager::class)->loadActive();
    Role::findOrCreate('subscriber', 'web');
    config(['shop.currency' => 'IRT', 'app.timezone' => 'Asia/Tehran']);
    RocketSource::boot();
    RocketSource::catalog();
    RocketSource::insert('users', [
        ['id' => 20, 'full_name' => 'دانشجو', 'email' => 'student@example.test', 'password' => Hash::make('x')],
        ['id' => 21, 'full_name' => 'دانشجوی دوم', 'email' => 'second@example.test', 'password' => Hash::make('x')],
    ]);
});

afterEach(function () {
    foreach (glob(sys_get_temp_dir() . '/rks-*') ?: [] as $path) {
        File::delete($path);
    }
});

/** فهرست نمونه‌های نصب Rocket: فروش ۹۰ و سفارش ۹۰. */
function rksDemoFile(): string
{
    $file = sys_get_temp_dir() . '/rks-' . uniqid() . '.csv';
    File::put($file, "entity,id,reason\nsale,90,demo\norder,90,demo\n");

    return $file;
}

function rksImport(string $only, array $options = []): Illuminate\Testing\PendingCommand
{
    return test()->artisan('academy:import-rocket', $options + ['--connection' => RocketSource::CONNECTION, '--only' => $only, '--skip-sales' => rksDemoFile()]);
}

/** سفارش‌ها و فروش‌های نمونه با همه‌ی حالت‌ها. */
function rksSales(): void
{
    RocketSource::insert('orders', [
        ['id' => 1, 'user_id' => 20, 'status' => 'paid', 'payment_method' => 'payment_channel', 'amount' => 1500000, 'total_amount' => 1500000, 'created_at' => 1735700000],
        ['id' => 2, 'user_id' => 21, 'status' => 'pending', 'amount' => 1500000, 'total_amount' => 1500000],
        ['id' => 3, 'user_id' => 99, 'status' => 'fail', 'payment_method' => 'payment_channel', 'amount' => 20000, 'total_amount' => 20000],
        ['id' => 90, 'user_id' => 20, 'status' => 'paid', 'payment_method' => 'credit', 'amount' => 22, 'total_amount' => 22, 'created_at' => 1620000000],
    ]);
    RocketSource::insert('order_items', [
        ['id' => 1, 'order_id' => 1, 'webinar_id' => 100, 'amount' => 1500000, 'total_amount' => 1500000],
        ['id' => 2, 'order_id' => 2, 'webinar_id' => 100, 'amount' => 1500000, 'total_amount' => 1500000],
        ['id' => 3, 'order_id' => 3, 'product_id' => 7, 'amount' => 20000, 'total_amount' => 20000],
        ['id' => 90, 'order_id' => 90, 'webinar_id' => 555, 'amount' => 22, 'total_amount' => 22],
    ]);
    RocketSource::insert('sales', [
        ['id' => 1, 'buyer_id' => 20, 'order_id' => 1, 'webinar_id' => 100, 'payment_method' => 'payment_channel', 'total_amount' => 1500000, 'created_at' => 1735700000],
        ['id' => 2, 'buyer_id' => 20, 'webinar_id' => 101, 'total_amount' => 0, 'created_at' => 1735000000],
        ['id' => 3, 'buyer_id' => 21, 'webinar_id' => 101, 'manual_added' => 1, 'created_at' => 1626118607],
        ['id' => 4, 'buyer_id' => 21, 'webinar_id' => 100, 'total_amount' => 0, 'refund_at' => 1736000000],
        ['id' => 5, 'buyer_id' => 21, 'type' => 'meeting', 'webinar_id' => null],
        ['id' => 6, 'buyer_id' => 99, 'webinar_id' => 100],
        ['id' => 90, 'buyer_id' => 20, 'webinar_id' => 555, 'total_amount' => 22, 'created_at' => 1620000000],
    ]);
}

it('turns paid, abandoned and failed orders into silent historical orders and archives the demo ones', function () {
    Event::fake([OrderPlaced::class, PaymentSucceeded::class]);
    Mail::fake();
    rksSales();

    rksImport('catalog,users,orders')->assertSuccessful();

    $paid = Order::query()->where('order_number', 'RL-1')->first();
    $course = Course::query()->where('legacy_id', 100)->first();
    expect($paid->status)->toBe(Order::STATUS_COMPLETED)
        ->and($paid->payment_status)->toBe(Order::PAYMENT_PAID)
        ->and((int) $paid->total)->toBe(150000)
        ->and($paid->created_at->timestamp)->toBe(1735700000)
        ->and($paid->user_id)->toBe(LegacyMap::localId('rocketlms', 'user', 20))
        ->and($paid->items->sole()->product_id)->toBe($course->product_id)
        ->and(Payment::query()->where('payment_ref', 'RL-1')->value('status'))->toBe(Payment::STATUS_COMPLETED);

    $abandoned = Order::query()->where('order_number', 'RL-2')->first();
    $failed = Order::query()->where('order_number', 'RL-3')->first();
    expect($abandoned->status)->toBe(Order::STATUS_CANCELLED)
        ->and($abandoned->cancelled_reason)->toContain('رها شد')
        ->and($failed->user_id)->toBeNull()
        ->and($failed->items->sole()->product_snapshot['title'])->toContain('محصول فروشگاه')
        ->and(Payment::query()->count())->toBe(1)
        ->and(Order::query()->where('order_number', 'RL-90')->exists())->toBeFalse()
        ->and(LegacyRecord::query()->where('entity', 'order')->where('legacy_id', 90)->value('payload')['items'])->toHaveCount(1);

    Event::assertNotDispatched(OrderPlaced::class);
    Event::assertNotDispatched(PaymentSucceeded::class);
    Mail::assertNothingOutgoing();
});

it('turns sales into enrollments with Rocket access rules and archives what cannot be enrolled', function () {
    rksSales();

    rksImport('catalog,users,orders,sales')->assertSuccessful();

    $student = LegacyMap::localId('rocketlms', 'user', 20);
    $second = LegacyMap::localId('rocketlms', 'user', 21);
    $paidCourse = Course::query()->where('legacy_id', 100)->first();
    $freeCourse = Course::query()->where('legacy_id', 101)->first();

    $purchase = CourseEnrollment::query()->where('user_id', $student)->where('course_id', $paidCourse->id)->sole();
    expect($purchase->source)->toBe(CourseEnrollment::SOURCE_PURCHASE)
        ->and($purchase->order_id)->toBe(Order::query()->where('order_number', 'RL-1')->value('id'))
        ->and($purchase->amount_paid)->toBe(150000)
        ->and($purchase->expires_at)->toBeNull()
        ->and($purchase->legacy_sale_id)->toBe(1);

    $free = CourseEnrollment::query()->where('user_id', $student)->where('course_id', $freeCourse->id)->sole();
    expect($free->source)->toBe(CourseEnrollment::SOURCE_FREE)
        ->and($free->expires_at->timestamp)->toBe(1735000000 + 50 * 86400);

    $manual = CourseEnrollment::query()->where('user_id', $second)->where('course_id', $freeCourse->id)->sole();
    expect($manual->source)->toBe(CourseEnrollment::SOURCE_MANUAL)
        ->and($manual->expires_at)->toBeNull()
        ->and(CourseEnrollment::query()->where('user_id', $second)->where('course_id', $paidCourse->id)->exists())->toBeFalse()
        ->and(CourseEnrollment::query()->count())->toBe(3)
        ->and(LegacyRecord::query()->where('entity', 'sale')->pluck('legacy_id')->sort()->values()->all())->toBe([4, 5, 6, 90]);

    // دامپ تازه‌تر: فروش ۲ مسترد شده ⇐ ثبت‌نامش لغو؛ بقیه بی‌تغییر
    DB::connection(RocketSource::CONNECTION)->table('sales')->where('id', 2)->update(['refund_at' => 1736500000]);
    rksImport('orders,sales')->assertSuccessful();

    expect($free->refresh()->revoked_at)->not->toBeNull()
        ->and($purchase->refresh()->revoked_at)->toBeNull()
        ->and(CourseEnrollment::query()->count())->toBe(3)
        ->and(Order::query()->count())->toBe(3);
});

it('imports watched lessons with progress dated by the last lesson, and certificates with their printed code', function () {
    rksSales();
    // ۵۰۰۰ و ۵۰۰۳ منتشرشده‌اند؛ ۵۰۰۱ پیش‌نویس است و دیرتر دیده شده
    RocketSource::insert('course_learning', [
        ['id' => 1, 'user_id' => 20, 'file_id' => 5000, 'created_at' => 1735800000],
        ['id' => 2, 'user_id' => 20, 'file_id' => 5003, 'created_at' => 1735850000],
        ['id' => 3, 'user_id' => 20, 'file_id' => 5001, 'created_at' => 1735900000],
        ['id' => 4, 'user_id' => 20, 'text_lesson_id' => 3],
        ['id' => 5, 'user_id' => 99, 'file_id' => 5000],
    ]);
    RocketSource::insert('certificates', [
        ['id' => 12, 'student_id' => 20, 'webinar_id' => 100, 'created_at' => 1735950000],
        ['id' => 13, 'student_id' => 20, 'quiz_id' => 4, 'type' => 'quiz'],
        ['id' => 14, 'student_id' => 99, 'webinar_id' => 100],
    ]);

    rksImport('catalog,users,orders,sales,progress,certificates')->assertSuccessful();

    $student = User::query()->find(LegacyMap::localId('rocketlms', 'user', 20));
    $course = Course::query()->where('legacy_id', 100)->first();
    $enrollment = CourseEnrollment::query()->where('user_id', $student->id)->where('course_id', $course->id)->sole();
    expect(LessonProgress::query()->count())->toBe(3)
        ->and($enrollment->progress_percent)->toBe(100)
        ->and($enrollment->completed_at->timestamp)->toBe(1735850000)
        ->and($enrollment->last_lesson_id)->toBe(CourseLesson::query()->where('legacy_id', 5003)->value('id'));

    $certificate = CourseCertificate::findByCode('12');
    expect($certificate)->not->toBeNull()
        ->and($certificate->user_id)->toBe($student->id)
        ->and($certificate->issued_at->timestamp)->toBe(1735950000)
        ->and($certificate->snapshot)->toBe(['student_name' => 'دانشجو', 'course_title' => 'آموزش پی‌اچ‌پی'])
        ->and(strlen($certificate->code))->toBeGreaterThan(4)
        ->and(CourseCertificate::query()->count())->toBe(1)
        ->and(LegacyRecord::query()->where('entity', 'certificate')->count())->toBe(2);

    rksImport('progress,certificates')->assertSuccessful();
    expect(LessonProgress::query()->count())->toBe(3)
        ->and($enrollment->refresh()->completed_at->timestamp)->toBe(1735850000)
        ->and(CourseCertificate::query()->count())->toBe(1)
        ->and(CourseCertificate::query()->value('code'))->toBe($certificate->code);
});

it('writes nothing on a dry run but still reports what it would do', function () {
    rksSales();
    RocketSource::insert('course_learning', [['id' => 1, 'user_id' => 20, 'file_id' => 5000]]);
    RocketSource::insert('certificates', [['id' => 12, 'student_id' => 20, 'webinar_id' => 100]]);

    rksImport('catalog,users,orders,sales,progress,certificates', ['--dry-run' => true])
        ->expectsOutputToContain('خرید با درگاه')
        ->assertSuccessful();

    expect(Order::query()->count())->toBe(0)
        ->and(Payment::query()->count())->toBe(0)
        ->and(CourseEnrollment::query()->count())->toBe(0)
        ->and(LessonProgress::query()->count())->toBe(0)
        ->and(CourseCertificate::query()->count())->toBe(0)
        ->and(LegacyRecord::query()->count())->toBe(0)
        ->and(User::query()->count())->toBe(0);
});

it('refuses a malformed demo list before writing', function () {
    $bad = sys_get_temp_dir() . '/rks-' . uniqid() . '.csv';
    File::put($bad, "entity,id\nrefund,4\n");

    test()->artisan('academy:import-rocket', ['--connection' => RocketSource::CONNECTION, '--only' => 'sales', '--skip-sales' => $bad])
        ->expectsOutputToContain('--skip-sales')->assertFailed();

    expect(CourseEnrollment::query()->count())->toBe(0);
});
