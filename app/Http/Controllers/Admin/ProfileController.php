<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\MediaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function __construct(private readonly MediaService $mediaService) {}

    /**
     * فرم ویرایش پروفایل کاربر جاری
     */
    public function edit(Request $request): View
    {
        $user = $request->user();

        return view('admin.profile.edit', compact('user'));
    }

    /**
     * به‌روزرسانی پروفایل کاربر جاری
     * رمز عبور تغییر نمی‌کند مگر اینکه current_password صحیح وارد شود
     */
    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'display_name'     => ['nullable', 'string', 'max:100'],
            'bio'              => ['nullable', 'string', 'max:500'],
            'phone'            => ['nullable', 'string', 'max:20'],
            'avatar'           => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'current_password' => ['nullable', 'required_with:new_password', 'string'],
            'new_password'     => ['nullable', 'confirmed', Password::min(8)->letters()->numbers()],
        ], [
            'display_name.max'         => 'نام نمایشی نباید بیشتر از ۱۰۰ کاراکتر باشد.',
            'bio.max'                  => 'بیوگرافی نباید بیشتر از ۵۰۰ کاراکتر باشد.',
            'phone.max'                => 'شماره تلفن نباید بیشتر از ۲۰ کاراکتر باشد.',
            'avatar.image'             => 'فایل آپلودی باید تصویر باشد.',
            'avatar.max'               => 'حجم تصویر نباید بیشتر از ۲ مگابایت باشد.',
            'current_password.required_with' => 'برای تغییر رمز، رمز فعلی الزامی است.',
            'new_password.confirmed'   => 'تکرار رمز جدید مطابقت ندارد.',
        ]);

        $updateData = [
            'display_name' => $data['display_name'] ?? $user->display_name,
            'bio'          => $data['bio'] ?? null,
            'phone'        => $data['phone'] ?? null,
        ];

        // آپلود آواتار جدید و حذف قدیمی
        if ($request->hasFile('avatar')) {
            if ($user->avatar) {
                $this->mediaService->deleteImage($user->avatar);
            }
            $uploaded            = $this->mediaService->uploadImage($request->file('avatar'), 'avatars');
            $updateData['avatar'] = $uploaded['original'];
        }

        // تغییر رمز — فقط در صورت صحت رمز فعلی
        if (! empty($data['new_password'])) {
            if (! Hash::check($data['current_password'] ?? '', $user->password)) {
                return back()
                    ->withInput()
                    ->withErrors(['current_password' => 'رمز عبور فعلی اشتباه است.']);
            }

            $updateData['password'] = Hash::make($data['new_password']);
        }

        $user->update($updateData);

        return redirect()
            ->route('admin.profile.edit')
            ->with('success', 'پروفایل با موفقیت به‌روزرسانی شد.');
    }
}
