<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * امضا و تایید HMAC-SHA256 — دقیقاً هم‌راستا با HmacSignatureService سمت TouchVitrine.
 */
class Touchvers_HMAC
{
    public static function sign(string $body, string $secret): string
    {
        return hash_hmac('sha256', $body, $secret);
    }

    public static function verify(string $body, ?string $signature, string $secret): bool
    {
        if (empty($signature) || empty($secret)) {
            return false;
        }

        return hash_equals(self::sign($body, $secret), $signature);
    }
}
