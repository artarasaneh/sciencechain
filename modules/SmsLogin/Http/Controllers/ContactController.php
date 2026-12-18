<?php

namespace Modules\SmsLogin\Http\Controllers;

use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Modules\SmsLogin\Http\Middleware\RequireVerifiedContacts;
use Modules\SmsLogin\Services\ContactCode;
use Modules\SmsLogin\Support\IranMobile;
use RuntimeException;

class ContactController
{
    private const PROOF = 'sms_login.mobile_proof';
    private const CHALLENGE = 'sms_login.contact_challenge';

    public function __construct(private readonly ContactCode $codes) {}

    public function show(Request $request): View|RedirectResponse
    {
        $channel = $this->nextChannel($request);
        if ($channel === null) {
            return $this->finish();
        }

        $entry = $request->session()->get(self::CHALLENGE);
        $pending = $this->validChallenge($request, $channel, $entry) ? $entry['address'] : null;
        $email = $channel === 'email' ? $request->user()?->email : null;

        return view('sms-login::contact', compact('channel', 'pending', 'email'));
    }

    public function send(Request $request): RedirectResponse
    {
        $channel = $this->nextChannel($request);
        if ($channel === null) {
            return $this->finish();
        }

        $request->validate(['address' => ['nullable', 'string', 'max:255']]);
        $address = (string) $request->input('address', '');
        if ($channel === 'phone') {
            $address = IranMobile::normalize($address);
            if ($address === null) {
                return $this->error('شماره موبایل ایران را وارد کنید.');
            }
        } else {
            $address = mb_strtolower(trim($request->user()?->email ?? $address));
            if (! filter_var($address, FILTER_VALIDATE_EMAIL)) {
                return $this->error('ایمیل معتبر را وارد کنید.');
            }
        }

        try {
            $entry = $this->codes->send($channel, $address, $request->ip() ?? '', $request->user()?->id);
        } catch (RuntimeException $exception) {
            return $this->error($exception->getMessage());
        }

        $request->session()->put(self::CHALLENGE, [
            ...$entry, 'channel' => $channel, 'address' => $address,
            'user' => $request->user()?->id, 'proof' => $this->mobileProof($request),
        ]);

        return to_route('sms-login.show');
    }

    public function verify(Request $request): RedirectResponse
    {
        $channel = $this->nextChannel($request);
        if ($channel === null) {
            return $this->finish();
        }

        $data = $request->validate(['code' => ['required', 'string', 'max:20']]);
        $code = IranMobile::latinDigits(trim($data['code']));
        $entry = $request->session()->get(self::CHALLENGE);
        if (! $this->validChallenge($request, $channel, $entry)) {
            return $this->error('کد منقضی شده است. دوباره کد بگیرید.');
        }

        if (! $this->codes->matches($entry['address'], $code, $entry['hash'])) {
            $entry['attempts']++;
            $request->session()->put(self::CHALLENGE, $entry);

            return $this->error('کد واردشده درست نیست.');
        }

        $request->session()->forget(self::CHALLENGE);

        try {
            if ($channel === 'phone') {
                return $this->confirmMobile($request, $entry['address']);
            }

            return $this->confirmEmail($request, $entry['address']);
        } catch (UniqueConstraintViolationException) {
            return $this->error('این شماره یا ایمیل به حساب دیگری متصل است. از مسیر ورود ایمیلی استفاده کنید.');
        }
    }

    public function restart(Request $request): RedirectResponse
    {
        $request->session()->forget(self::CHALLENGE);

        return to_route('sms-login.show');
    }

    private function confirmMobile(Request $request, string $phone): RedirectResponse
    {
        if ($request->user() !== null) {
            $updated = User::query()->whereKey($request->user()->id)
                ->whereNotNull('email_verified_at')->whereNull('verified_mobile')
                ->update(['verified_mobile' => $phone, 'phone' => $phone]);
            $request->user()->refresh();

            return $updated ? $this->finish() : to_route('sms-login.show');
        }

        $owner = User::query()->where('verified_mobile', $phone)->first();
        if ($owner !== null) {
            if (! $owner->isActive() || RequireVerifiedContacts::isStaff($owner)) {
                return $this->error('برای ورود به این حساب از روش ایمیل استفاده کنید.');
            }

            return $this->login($request, $owner);
        }

        $request->session()->regenerate();
        $request->session()->put(self::PROOF, ['phone' => $phone, 'expires' => now()->addMinutes(10)->timestamp]);

        return to_route('sms-login.show');
    }

    private function confirmEmail(Request $request, string $email): RedirectResponse
    {
        if ($request->user() !== null) {
            if (mb_strtolower($request->user()->email) !== $email) {
                return $this->error('ایمیل حساب تغییر کرده است. دوباره کد بگیرید.');
            }
            User::query()->whereKey($request->user()->id)->where('email', $request->user()->email)
                ->whereNull('email_verified_at')->update(['email_verified_at' => now()]);
            $request->user()->refresh();

            return $request->user()->verified_mobile ? $this->finish() : to_route('sms-login.show');
        }

        $phone = $this->mobileProof($request);
        abort_if($phone === null, 403);
        $user = DB::transaction(function () use ($email, $phone): User {
            $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->lockForUpdate()->first();
            if ($user !== null && (! $user->isActive() || RequireVerifiedContacts::isStaff($user)
                || ! $user->hasVerifiedEmail() || ($user->verified_mobile && $user->verified_mobile !== $phone))) {
                throw ValidationException::withMessages([
                    'contact' => 'برای اتصال شماره به این حساب، ابتدا با ایمیل و رمز عبور وارد شوید. اگر رمز را ندارید، آن را بازیابی کنید.',
                ]);
            }

            $user ??= new User(['name' => Str::limit(Str::before($email, '@'), 60, ''), 'email' => $email, 'password' => Str::random(48)]);
            $user->forceFill(['email_verified_at' => $user->email_verified_at ?? now(), 'verified_mobile' => $phone, 'phone' => $phone])->save();

            return $user;
        });

        return $this->login($request, $user);
    }

    private function nextChannel(Request $request): ?string
    {
        $user = $request->user();
        if ($user === null) {
            return $this->mobileProof($request) === null ? 'phone' : 'email';
        }
        // نشست پیش‌نمایش، نشست مدیر برای مشاهده است و اجازهٔ تغییر راه‌های تماس ندارد.
        abort_if($request->session()->hasAny(['academy.instructor_impersonation', 'vendor_impersonation']), 403);

        return match (true) {
            RequireVerifiedContacts::isStaff($user) => null,
            ! $user->hasVerifiedEmail() => 'email',
            ! $user->verified_mobile => 'phone',
            default => null,
        };
    }

    private function validChallenge(Request $request, string $channel, ?array $entry): bool
    {
        return $entry !== null && $entry['channel'] === $channel && $entry['user'] === $request->user()?->id
            && $entry['proof'] === $this->mobileProof($request)
            && $entry['expires'] > now()->timestamp && $entry['attempts'] < 5;
    }

    private function mobileProof(Request $request): ?string
    {
        $proof = $request->session()->get(self::PROOF);

        return $proof && $proof['expires'] > now()->timestamp ? $proof['phone'] : null;
    }

    private function login(Request $request, User $user): RedirectResponse
    {
        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->forget([self::PROOF, self::CHALLENGE]);
        $user->updateLastLogin();

        return $user->hasVerifiedEmail() ? $this->finish() : to_route('sms-login.show');
    }

    private function finish(): RedirectResponse
    {
        if (request()->session()->get('url.intended') === url('/')) {
            request()->session()->forget('url.intended');
        }

        return redirect()->intended(Route::has('academy.orders.index') ? route('academy.orders.index') : url('/'));
    }

    private function error(string $message): RedirectResponse
    {
        return to_route('sms-login.show')->withErrors(['contact' => $message]);
    }
}
