<?php

use App\Models\Module;
use App\Models\User;
use App\Modules\ModuleManager;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Modules\Academy\Models\Course;
use Modules\SmsLogin\Contracts\SmsSender;

beforeEach(function () {
    $this->withoutVite();
    Cache::forget('active_modules');
    foreach (['sms-login' => 'SmsLogin', 'academy' => 'Academy'] as $slug => $path) {
        Module::updateOrCreate(['slug' => $slug], ['name' => $path, 'status' => 'active', 'path' => 'modules/'.$path]);
        foreach (glob(base_path('modules/'.$path.'/Database/Migrations/*.php')) as $file) {
            (require $file)->up();
        }
    }
    app(ModuleManager::class)->loadActive();
    app('router')->getRoutes()->refreshNameLookups();

    $this->sms = new class implements SmsSender {
        public array $codes = [];

        public function sendOtp(string $phone, string $code): void
        {
            $this->codes[$phone] = $code;
        }

        public function sendNotice(string $phone, string $template, array $tokens): void {}
    };
    $this->app->instance(SmsSender::class, $this->sms);
});

it('verifies ownership of a historical email before opening the same account and exposing its purchases', function () {
    $owner = User::factory()->create(['phone' => '09123450001']);
    $unrelated = User::factory()->create();
    $course = Course::create(['title' => 'دورهٔ خرید قبلی', 'slug' => 'previous-purchase', 'status' => 'published', 'duration_minutes' => 135]);
    $foreign = Course::create(['title' => 'دورهٔ خرید شخص دیگر', 'slug' => 'foreign-purchase', 'status' => 'published']);
    foreach ([[$owner, $course], [$unrelated, $foreign]] as [$user, $item]) {
        $item->orders()->create(['user_id' => $user->id, 'status' => 'paid', 'amount' => 3000, 'currency' => 'IRR', 'reference' => (string) Str::uuid()]);
    }
    $phone = '09123450002';
    $this->get(route('login'))->assertOk()->assertSee('ورود با شماره موبایل');
    $this->post(route('sms-login.send'), ['address' => $phone])->assertRedirect(route('sms-login.show'));
    $this->post(route('sms-login.verify'), ['code' => $this->sms->codes[$phone]])->assertRedirect(route('sms-login.show'));
    $this->assertGuest();

    $emailCode = null;
    Mail::shouldReceive('raw')->once()->withArgs(function (string $body, Closure $address) use (&$emailCode) {
        preg_match('/[0-9]{6}/', $body, $parts);
        $emailCode = $parts[0];

        return true;
    });
    $this->post(route('sms-login.send'), ['address' => $owner->email])->assertRedirect(route('sms-login.show'));
    $this->assertGuest();
    $this->post(route('sms-login.verify'), ['code' => 'wrong'])->assertSessionHasErrors('contact');
    $this->assertGuest();
    $this->post(route('sms-login.verify'), ['code' => $emailCode])->assertRedirect();
    $this->assertAuthenticatedAs($owner);
    expect($owner->fresh()->verified_mobile)->toBe($phone);
    $this->get(route('academy.orders.index'))->assertOk()->assertSee('دورهٔ خرید قبلی')
        ->assertSee('۲:۱۵')->assertDontSee('دورهٔ خرید شخص دیگر');
});

it('requires email sign-ins to verify even previously imported mobile numbers across the site', function () {
    $phone = '09123450003';
    $owner = User::factory()->create(['phone' => $phone]);
    $this->post(route('login'), ['email' => $owner->email, 'password' => 'password'])->assertRedirect();
    $this->get(url('/'))->assertRedirect(route('sms-login.show'));
    $this->get(route('academy.orders.index'))->assertRedirect(route('sms-login.show'));
    $this->post(route('sms-login.send'), ['address' => $phone])->assertRedirect(route('sms-login.show'));
    expect($owner->fresh()->verified_mobile)->toBeNull();
    $this->post(route('sms-login.verify'), ['code' => $this->sms->codes[$phone]])->assertRedirect(route('academy.orders.index'));
    expect($owner->fresh()->verified_mobile)->toBe($phone);
    $this->get(route('academy.orders.index'))->assertOk();
});

it('does not use a raw imported mobile as an account credential or mark an unverified existing email as verified through guest sign-in', function () {
    $phone = '09123450004';
    $owner = User::factory()->unverified()->create(['phone' => $phone]);
    $this->post(route('sms-login.send'), ['address' => $phone]);
    $this->post(route('sms-login.verify'), ['code' => $this->sms->codes[$phone]]);
    $this->assertGuest();

    $code = null;
    Mail::shouldReceive('raw')->once()->withArgs(function (string $body, Closure $address) use (&$code) {
        preg_match('/[0-9]{6}/', $body, $parts);
        $code = $parts[0];

        return true;
    });
    $this->post(route('sms-login.send'), ['address' => $owner->email]);
    $this->post(route('sms-login.verify'), ['code' => $code])->assertSessionHasErrors('contact');
    $this->assertGuest();
    expect($owner->fresh()->email_verified_at)->toBeNull()->and($owner->fresh()->verified_mobile)->toBeNull();
});
