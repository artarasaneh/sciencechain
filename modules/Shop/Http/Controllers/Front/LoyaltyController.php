<?php

namespace Modules\Shop\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use Illuminate\View\View;
use Modules\Shop\Models\LoyaltyPoint;
use Modules\Shop\Models\LoyaltyTransaction;
use Modules\Shop\Services\LoyaltyService;

class LoyaltyController extends Controller
{
    public function __construct(private readonly LoyaltyService $loyaltyService) {}

    /** صفحه امتیازات */
    public function index(): View
    {
        $userId = auth()->id();

        $loyalty = LoyaltyPoint::firstOrCreate(
            ['user_id' => $userId],
            ['points' => 0, 'total_earned' => 0, 'total_redeemed' => 0],
        );

        $transactions = LoyaltyTransaction::where('user_id', $userId)
            ->latest('id')
            ->paginate(15);

        $pointsValue = $this->loyaltyService->pointsToAmount($loyalty->points);

        return view('shop::front.account.points', compact('loyalty', 'transactions', 'pointsValue'));
    }
}
