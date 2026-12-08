<?php

namespace App\Auth;

use App\Support\LegacyPasswords;
use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Auth\Authenticatable as UserContract;

/**
 * همان EloquentUserProvider لاراول، به‌اضافه‌ی ورود با هش وردپرسی و تبدیلش به bcrypt — ۲۰۲۶-۱۲-۰۷.
 *
 * جای درایور داخلی `eloquent` در AppServiceProvider ثبت می‌شود، پس config/auth.php هیچ سایتی دست
 * نمی‌خورد و برای هش bcrypt (همه‌ی کاربران عادی) رفتار همان رفتار خود لاراول است.
 *
 * تبدیل به bcrypt از مسیر خود لاراول انجام می‌شود: `SessionGuard::attempt()` بعد از ورود موفق
 * `rehashPasswordIfRequired()` را صدا می‌زند (کلید `hashing.rehash_on_login`، پیش‌فرض روشن). اگر سایتی
 * آن کلید را خاموش کند، ورود همچنان کار می‌کند ولی هش وردپرسی سر جایش می‌ماند.
 */
class LegacyAwareUserProvider extends EloquentUserProvider
{
    /**
     * رمز را با هش ذخیره‌شده می‌سنجد: هش وردپرسی با LegacyPasswords، بقیه با هَشر لاراول.
     *
     * @param  \Illuminate\Contracts\Auth\Authenticatable  $user
     * @param  array  $credentials
     * @return bool
     */
    public function validateCredentials(UserContract $user, #[\SensitiveParameter] array $credentials)
    {
        $hashed = $user->getAuthPassword();

        if (is_string($hashed) && LegacyPasswords::isLegacy($hashed)) {
            $plain = $credentials['password'] ?? null;

            return is_string($plain) && LegacyPasswords::check($plain, $hashed);
        }

        return parent::validateCredentials($user, $credentials);
    }

    /**
     * هش وردپرسی را بعد از ورود موفق به bcrypt می‌برد؛ از رمز trim‌شده، همان شکلی که وردپرس هش کرده بود.
     *
     * @param  \Illuminate\Contracts\Auth\Authenticatable  $user
     * @param  array  $credentials
     * @param  bool  $force
     * @return void
     */
    public function rehashPasswordIfRequired(UserContract $user, #[\SensitiveParameter] array $credentials, bool $force = false)
    {
        $hashed = $user->getAuthPassword();

        if (! is_string($hashed) || ! LegacyPasswords::isLegacy($hashed)) {
            parent::rehashPasswordIfRequired($user, $credentials, $force);

            return;
        }

        $user->forceFill([
            $user->getAuthPasswordName() => $this->hasher->make(LegacyPasswords::normalize((string) $credentials['password'])),
        ])->save();
    }
}
