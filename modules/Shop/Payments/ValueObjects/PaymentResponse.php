<?php

namespace Modules\Shop\Payments\ValueObjects;

/**
 * نتیجه شروع پرداخت — ریدایرکت یا خطا
 */
final class PaymentResponse
{
    private function __construct(
        public readonly bool   $success,
        public readonly string $redirectUrl,
        public readonly string $authority,
        public readonly string $errorMessage,
    ) {}

    public static function success(string $redirectUrl, string $authority = ''): self
    {
        return new self(
            success:      true,
            redirectUrl:  $redirectUrl,
            authority:    $authority,
            errorMessage: '',
        );
    }

    public static function failure(string $message): self
    {
        return new self(
            success:      false,
            redirectUrl:  '',
            authority:    '',
            errorMessage: $message,
        );
    }
}
