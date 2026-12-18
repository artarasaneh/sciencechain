<?php

namespace Modules\SmsLogin\Providers;

use App\Models\Setting;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Modules\SmsLogin\Contracts\SmsSender;
use Modules\SmsLogin\Http\Middleware\RequireVerifiedContacts;
use Modules\SmsLogin\Services\LogSmsSender;
use Modules\SmsLogin\Services\SmsIrSender;

class SmsLoginServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../Config/config.php', 'sms-login');

        $this->app->singleton(SmsSender::class, function (): SmsSender {
            if ($this->app->environment('local', 'testing') && config('sms-login.driver') === 'log') {
                return new LogSmsSender;
            }

            return new SmsIrSender(
                (string) Setting::get('sms_login_api_key', config('sms-login.smsir.api_key')),
                (int) Setting::get('sms_login_otp_template', config('sms-login.smsir.otp_template')),
                (string) Setting::get('sms_login_otp_parameter', config('sms-login.smsir.otp_parameter')),
            );
        });
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'sms-login');
        Route::middleware('web')->group(__DIR__.'/../Routes/web.php');
        Route::pushMiddlewareToGroup('web', RequireVerifiedContacts::class);
    }
}
