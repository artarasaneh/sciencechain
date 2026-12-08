<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use App\Support\UserMerge\UserMerger;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Attempt to authenticate the request's credentials.
     *
     * حساب غیرفعال (is_active = false) با رمز درست هم وارد نمی‌شود. callback فقط بعد از رمز درست
     * اجرا می‌شود، پس پیام «حساب غیرفعال است» فقط به کسی می‌رسد که رمز را می‌داند؛ رمز غلط همان
     * پیام عمومی را می‌گیرد. شکست هر دو در شمارنده‌ی محدودیت تلاش حساب می‌شود. حسابی که با
     * `users:merge` در حساب دیگری ادغام شده پیام خودش را می‌گیرد (۲۰۲۶-۱۲-۰۸): «با حساب دیگرت وارد شو»،
     * نه «با پشتیبانی تماس بگیر تا فعال شود» — فعال‌کردنش فقط یک حساب خالی را باز می‌کرد.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $inactive = false;
        $merged = false;

        $authenticated = Auth::attemptWhen(
            $this->only('email', 'password'),
            function (Authenticatable $user) use (&$inactive, &$merged): bool {
                $inactive = $user instanceof User && ! $user->isActive();
                $merged = $inactive && UserMerger::mergedInto($user) !== null;

                return ! $inactive;
            },
            $this->boolean('remember')
        );

        if (! $authenticated) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'email' => trans($merged ? 'auth.merged' : ($inactive ? 'auth.inactive' : 'auth.failed')),
            ]);
        }

        RateLimiter::clear($this->throttleKey());
    }

    /**
     * Ensure the login request is not rate limited.
     *
     * @throws ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Get the rate limiting throttle key for the request.
     */
    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->string('email')).'|'.$this->ip());
    }
}
