<?php

namespace Modules\Shop\Payments\ValueObjects;

/**
 * نتیجه تایید پرداخت از درگاه
 */
final class VerifyResponse
{
    private function __construct(
        public readonly bool   $success,
        public readonly string $transactionId,
        public readonly string $refId,
        public readonly string $cardNumber,
        public readonly array  $gatewayData,
        public readonly string $errorMessage,
        public readonly bool   $pending = false,
    ) {}

    public static function success(
        string $transactionId,
        string $refId = '',
        string $cardNumber = '',
        array $gatewayData = [],
    ): self {
        return new self(
            success:       true,
            transactionId: $transactionId,
            refId:         $refId,
            cardNumber:    $cardNumber,
            gatewayData:   $gatewayData,
            errorMessage:  '',
        );
    }

    /**
     * دریافت شد ولی هنوز پرداخت نیست (فیش کارت‌به‌کارت تا تأیید ادمین).
     *
     * `success` عمداً false است: هر کدی که فقط `success` را می‌خواند، این را
     * پرداخت‌شده حساب نمی‌کند. فقط کدی که `pending` را می‌شناسد رفتار خاص دارد.
     */
    public static function pending(array $gatewayData = []): self
    {
        return new self(
            success:       false,
            transactionId: '',
            refId:         '',
            cardNumber:    '',
            gatewayData:   $gatewayData,
            errorMessage:  '',
            pending:       true,
        );
    }

    public static function failure(string $message): self
    {
        return new self(
            success:       false,
            transactionId: '',
            refId:         '',
            cardNumber:    '',
            gatewayData:   [],
            errorMessage:  $message,
        );
    }
}
