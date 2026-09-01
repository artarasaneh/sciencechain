<?php

namespace Modules\Shop\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Shop\Models\Order;

class TrackOrderController extends Controller
{
    /** نمایش فرم پیگیری سفارش */
    public function show(): View
    {
        return view('shop::front.track-order.show');
    }

    /**
     * جستجوی سفارش با شماره سفارش + ایمیل حساب کاربری‌ای که سفارش با آن ثبت شده
     */
    public function track(Request $request): View
    {
        $request->validate([
            'order_number' => ['required', 'string', 'max:30'],
            'email'        => ['required', 'email'],
        ]);

        $order = Order::with(['items'])
            ->where('order_number', $request->string('order_number'))
            ->whereHas('user', fn ($q) => $q->where('email', $request->string('email')))
            ->first();

        if (! $order) {
            return view('shop::front.track-order.show')
                ->with('error', 'سفارشی با این شماره و ایمیل پیدا نشد. لطفاً اطلاعات را بررسی کنید.')
                ->withInput();
        }

        return view('shop::front.track-order.show', compact('order'));
    }
}
