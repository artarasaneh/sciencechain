<?php

namespace App\Updater;

use RuntimeException;

/**
 * امضای دیجیتال Ed25519 بسته‌های آپدیت (ext-sodium، همراه PHP 7.2+).
 *
 * کلید خصوصی فقط روی سیستم توسعه‌دهنده می‌ماند (خارج از ریپو)؛ کلید عمومی
 * در config/updater.php همراه کد به سایت مشتری می‌رود. فقط بسته‌ای که با
 * کلید خصوصی خودمان امضا شده پذیرفته می‌شود — زیپ دستکاری‌شده یا ساختگی رد
 * می‌شود.
 */
class UpdateSignature
{
    /**
     * ساخت یک جفت کلید جدید.
     *
     * @return array{public: string, secret: string} هر دو base64
     */
    public static function generateKeyPair(): array
    {
        self::ensureSodium();

        $pair = sodium_crypto_sign_keypair();

        return [
            'public' => base64_encode(sodium_crypto_sign_publickey($pair)),
            'secret' => base64_encode(sodium_crypto_sign_secretkey($pair)),
        ];
    }

    /**
     * امضای یک پیام با کلید خصوصی.
     *
     * @param  string  $message
     * @param  string  $secretKeyB64
     * @return string امضای base64
     */
    public static function sign(string $message, string $secretKeyB64): string
    {
        self::ensureSodium();

        $secret = base64_decode(trim($secretKeyB64), true);
        if ($secret === false || strlen($secret) !== SODIUM_CRYPTO_SIGN_SECRETKEYBYTES) {
            throw new RuntimeException('کلید خصوصی امضا نامعتبر است.');
        }

        return base64_encode(sodium_crypto_sign_detached($message, $secret));
    }

    /**
     * تأیید امضا با کلید عمومی.
     *
     * @param  string  $message
     * @param  string  $signatureB64
     * @param  string  $publicKeyB64
     * @return bool
     */
    public static function verify(string $message, string $signatureB64, string $publicKeyB64): bool
    {
        self::ensureSodium();

        $public    = base64_decode(trim($publicKeyB64), true);
        $signature = base64_decode(trim($signatureB64), true);

        if ($public === false || strlen($public) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES) {
            return false;
        }
        if ($signature === false || strlen($signature) !== SODIUM_CRYPTO_SIGN_BYTES) {
            return false;
        }

        return sodium_crypto_sign_verify_detached($signature, $message, $public);
    }

    /**
     * @return void
     */
    private static function ensureSodium(): void
    {
        if (! function_exists('sodium_crypto_sign_detached')) {
            throw new RuntimeException('افزونه‌ی sodium روی PHP این سرور فعال نیست.');
        }
    }
}
