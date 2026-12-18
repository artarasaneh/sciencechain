<?php

namespace Modules\SmsLogin\Services;

use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Modules\SmsLogin\Contracts\SmsSender;
use RuntimeException;
use Throwable;

class ContactCode
{
    public const TTL = 300;

    public function __construct(private readonly SmsSender $sms) {}

    /** @return array{hash:string,expires:int,attempts:int} */
    public function send(string $channel, string $address, string $ip, ?int $userId): array
    {
        $recipient = hash('sha256', $channel.'|'.$address);
        $limits = [
            'contacts:cooldown:'.$recipient => [1, 60],
            'contacts:recipient:'.$recipient => [10, 86400],
            'contacts:ip:'.$channel.':'.$ip => [30, 3600],
        ];
        if ($userId !== null) {
            $limits['contacts:user:'.$channel.':'.$userId] = [8, 3600];
        }

        foreach ($limits as $key => [$maximum, $decay]) {
            if (RateLimiter::tooManyAttempts($key, $maximum)) {
                throw new RuntimeException('کمی صبر کنید و دوباره کد بگیرید.');
            }
        }
        foreach ($limits as $key => [$maximum, $decay]) {
            RateLimiter::hit($key, $decay);
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        try {
            if ($channel === 'phone') {
                $this->sms->sendOtp($address, $code);
            } else {
                Mail::raw('کد تأیید حساب شما: '.$code, fn ($message) => $message->to($address)->subject('کد تأیید ایمیل'));
            }
        } catch (Throwable) {
            throw new RuntimeException('ارسال کد ممکن نشد. کمی بعد دوباره تلاش کنید.');
        }

        return ['hash' => $this->hash($address, $code), 'expires' => now()->timestamp + self::TTL, 'attempts' => 0];
    }

    public function matches(string $address, string $code, string $hash): bool
    {
        return hash_equals($hash, $this->hash($address, $code));
    }

    private function hash(string $address, string $code): string
    {
        return hash_hmac('sha256', $address.'|'.$code, (string) config('app.key'));
    }
}
