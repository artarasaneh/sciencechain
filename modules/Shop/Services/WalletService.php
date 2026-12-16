<?php

namespace Modules\Shop\Services;

use Illuminate\Support\Facades\DB;
use Modules\Shop\Models\Wallet;
use Modules\Shop\Models\WalletTransaction;

class WalletService
{
    /**
     * کیف پول کاربر را برمی‌گرداند — اگر نداشت می‌سازد
     */
    public function getOrCreate(int $userId): Wallet
    {
        return Wallet::firstOrCreate(
            ['user_id' => $userId],
            ['balance' => 0, 'total_earned' => 0, 'total_spent' => 0],
        );
    }

    /**
     * موجودی فعلی (تومان)
     */
    public function getBalance(int $userId): int
    {
        return $this->getOrCreate($userId)->balance;
    }

    /**
     * شارژ کیف پول
     *
     * @throws \RuntimeException
     */
    public function charge(
        int $userId,
        int $amount,
        string $description = 'شارژ کیف پول',
        ?string $referenceType = null,
        ?int $referenceId = null,
    ): WalletTransaction {
        if ($amount <= 0) {
            throw new \RuntimeException('مبلغ شارژ باید بیشتر از صفر باشد.');
        }

        return DB::transaction(function () use ($userId, $amount, $description, $referenceType, $referenceId) {
            $wallet = Wallet::lockForUpdate()->where('user_id', $userId)->firstOrCreate(
                ['user_id' => $userId],
                ['balance' => 0, 'total_earned' => 0, 'total_spent' => 0],
            );

            $wallet->increment('balance', $amount);
            $wallet->increment('total_earned', $amount);

            return WalletTransaction::create([
                'wallet_id'      => $wallet->id,
                'type'           => 'credit',
                'amount'         => $amount,
                'balance_after'  => $wallet->balance,
                'description'    => $description,
                'reference_type' => $referenceType,
                'reference_id'   => $referenceId,
                'created_at'     => now(),
            ]);
        });
    }

    /**
     * کسر از کیف پول
     *
     * @throws \RuntimeException اگر موجودی کافی نباشد
     */
    public function deduct(
        int $userId,
        int $amount,
        string $description = 'پرداخت از کیف پول',
        ?string $referenceType = null,
        ?int $referenceId = null,
    ): WalletTransaction {
        if ($amount <= 0) {
            throw new \RuntimeException('مبلغ برداشت باید بیشتر از صفر باشد.');
        }

        return DB::transaction(function () use ($userId, $amount, $description, $referenceType, $referenceId) {
            $wallet = Wallet::lockForUpdate()->where('user_id', $userId)->firstOrFail();

            if ($wallet->balance < $amount) {
                throw new \RuntimeException(
                    "موجودی کافی نیست. موجودی فعلی: " . \App\Support\Price::number($wallet->balance) . " تومان"
                );
            }

            $wallet->decrement('balance', $amount);
            $wallet->increment('total_spent', $amount);

            return WalletTransaction::create([
                'wallet_id'      => $wallet->id,
                'type'           => 'debit',
                'amount'         => $amount,
                'balance_after'  => $wallet->balance,
                'description'    => $description,
                'reference_type' => $referenceType,
                'reference_id'   => $referenceId,
                'created_at'     => now(),
            ]);
        });
    }

    /**
     * آیا موجودی کافی دارد؟
     */
    public function hasSufficientBalance(int $userId, int $amount): bool
    {
        return $this->getBalance($userId) >= $amount;
    }

    /**
     * تاریخچه تراکنش‌ها
     *
     * @return \Illuminate\Pagination\LengthAwarePaginator<WalletTransaction>
     */
    public function getTransactions(int $userId, int $perPage = 20)
    {
        $wallet = $this->getOrCreate($userId);

        return $wallet->transactions()->paginate($perPage);
    }
}
