<?php

namespace Modules\Shop\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use Modules\Shop\Models\Address;
use Modules\Shop\Models\LoyaltyPoint;
use Modules\Shop\Models\Order;
use Modules\Shop\Models\ReturnRequest;
use Modules\Shop\Models\Wallet;
use Modules\Shop\Models\Wishlist;

class AccountController extends Controller
{
    /** داشبورد حساب کاربری */
    public function dashboard(): View
    {
        $user = auth()->user();

        $recentOrders = Order::forUser($user->id)
            ->with('items')
            ->latest()
            ->take(5)
            ->get();

        $wallet  = Wallet::where('user_id', $user->id)->first();
        $loyalty = LoyaltyPoint::where('user_id', $user->id)->first();

        // پیش‌نمایش زنده‌ی چند مورد اخیر علاقه‌مندی‌ها — طبق استاندارد
        // رایج (مثل آمازون): داشبورد فقط یک «پیش‌نمایش»، نه کل تعامل
        // (حذف/افزودن به سبد)، که برای آن باید به صفحه‌ی کامل /wishlist رفت.
        $recentWishlist = Wishlist::where('user_id', $user->id)
            ->with('product')
            ->latest('added_at')
            ->take(4)
            ->get();

        $stats = [
            'orders_count'     => Order::forUser($user->id)->count(),
            'wishlist_count'   => Wishlist::where('user_id', $user->id)->count(),
            'wallet_balance'   => $wallet?->balance ?? 0,
            'loyalty_points'   => $loyalty?->points ?? 0,
            'pending_returns'  => ReturnRequest::where('user_id', $user->id)
                ->where('status', ReturnRequest::STATUS_PENDING)->count(),
        ];

        return view('shop::front.account.dashboard', compact('recentOrders', 'stats', 'wallet', 'loyalty', 'recentWishlist'));
    }

    /** لیست آدرس‌ها */
    public function addresses(): View
    {
        $addresses = Address::where('user_id', auth()->id())->latest()->get();

        return view('shop::front.account.addresses', compact('addresses'));
    }

    /** ذخیره آدرس جدید */
    public function storeAddress(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title'         => ['required', 'string', 'max:50'],
            'receiver_name' => ['required', 'string', 'max:100'],
            'phone'         => ['required', 'string', 'max:15'],
            'province'      => ['required', 'string', 'max:60'],
            'city'          => ['required', 'string', 'max:60'],
            'district'      => ['nullable', 'string', 'max:60'],
            'address'       => ['required', 'string', 'max:300'],
            'postal_code'   => ['nullable', 'string', 'max:10'],
        ]);

        $data['user_id'] = auth()->id();
        $address = Address::create($data);

        if ($request->boolean('is_default')) {
            $address->makeDefault();
        }

        return back()->with('success', 'آدرس اضافه شد.');
    }

    /** به‌روزرسانی آدرس */
    public function updateAddress(Request $request, Address $address): RedirectResponse
    {
        abort_if($address->user_id !== auth()->id(), 403);

        $data = $request->validate([
            'title'         => ['required', 'string', 'max:50'],
            'receiver_name' => ['required', 'string', 'max:100'],
            'phone'         => ['required', 'string', 'max:15'],
            'province'      => ['required', 'string', 'max:60'],
            'city'          => ['required', 'string', 'max:60'],
            'district'      => ['nullable', 'string', 'max:60'],
            'address'       => ['required', 'string', 'max:300'],
            'postal_code'   => ['nullable', 'string', 'max:10'],
        ]);

        $address->update($data);

        if ($request->boolean('is_default')) {
            $address->makeDefault();
        }

        return back()->with('success', 'آدرس به‌روزرسانی شد.');
    }

    /** حذف آدرس */
    public function destroyAddress(Address $address): RedirectResponse
    {
        abort_if($address->user_id !== auth()->id(), 403);
        $address->delete();

        return back()->with('success', 'آدرس حذف شد.');
    }

    /** تنظیم آدرس پیش‌فرض */
    public function defaultAddress(Address $address): RedirectResponse
    {
        abort_if($address->user_id !== auth()->id(), 403);
        $address->makeDefault();

        return back()->with('success', 'آدرس پیش‌فرض تنظیم شد.');
    }

    /** صفحه پروفایل */
    public function profile(): View
    {
        return view('shop::front.account.profile', ['user' => auth()->user()]);
    }

    /** به‌روزرسانی پروفایل */
    public function updateProfile(Request $request): RedirectResponse
    {
        $user = auth()->user();

        $data = $request->validate([
            'name'  => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', "unique:users,email,{$user->id}"],
            'phone' => ['nullable', 'string', 'max:15'],
        ]);

        $user->update($data);

        return back()->with('success', 'پروفایل به‌روزرسانی شد.');
    }

    /** تغییر رمز عبور */
    public function updatePassword(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required'],
            'password'         => ['required', 'min:8', 'confirmed'],
        ]);

        $user = auth()->user();

        if (! Hash::check($request->current_password, $user->password)) {
            return back()->withErrors(['current_password' => 'رمز عبور فعلی اشتباه است.']);
        }

        $user->update(['password' => Hash::make($request->password)]);

        return back()->with('success', 'رمز عبور تغییر کرد.');
    }
}
