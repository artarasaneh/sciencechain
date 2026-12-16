<?php

namespace Modules\Shop\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Shop\Services\WalletService;

class WalletController extends Controller
{
    public function __construct(private readonly WalletService $walletService) {}

    /** صفحه کیف پول */
    public function index(): View
    {
        $userId       = auth()->id();
        $wallet       = $this->walletService->getOrCreate($userId);
        $transactions = $this->walletService->getTransactions($userId);

        return view('shop::front.account.wallet', compact('wallet', 'transactions'));
    }

    /** فرم شارژ کیف پول */
    public function chargeForm(): View
    {
        return view('shop::front.account.wallet-charge');
    }

    /**
     * پردازش شارژ — در محیط واقعی به درگاه پرداخت ردایرکت می‌شود
     * اینجا برای نمایش، مستقیم شارژ می‌کنیم
     */
    public function charge(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:10000', 'max:50000000'],
        ]);

        // در پروژه واقعی: رد به PaymentController با gateway و بازگشت
        $this->walletService->charge(
            userId:      auth()->id(),
            amount:      $data['amount'],
            description: 'شارژ مستقیم کیف پول',
        );

        return redirect()->route('shop.account.wallet')
            ->with('success', \App\Support\Price::number($data['amount']) . ' تومان به کیف پول شما اضافه شد.');
    }
}
