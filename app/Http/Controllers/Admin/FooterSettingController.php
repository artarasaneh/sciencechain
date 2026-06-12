<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\FooterSettingRequest;
use App\Models\Setting;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class FooterSettingController extends Controller
{
    /**
     * نمایش فرم تنظیمات فوتر با مقادیر فعلی
     */
    public function index(): View
    {
        $settings = [
            'logo'          => Setting::get('footer_logo'),
            'description'   => Setting::get('footer_description'),
            'email'         => Setting::get('footer_email'),
            'phone'         => Setting::get('footer_phone'),
            'address'       => Setting::get('footer_address'),
            'working_hours' => Setting::get('footer_working_hours'),
        ];

        return view('admin.settings.footer', compact('settings'));
    }

    /**
     * ذخیره تنظیمات فوتر
     */
    public function update(FooterSettingRequest $request): RedirectResponse
    {
        // آپلود لوگو در صورت وجود
        if ($request->hasFile('footer_logo')) {
            $path = $request->file('footer_logo')->store('footer', 'public');
            Setting::set('footer_logo', $path);
        }

        Setting::set('footer_description',   $request->input('footer_description', ''));
        Setting::set('footer_email',          $request->input('footer_email', ''));
        Setting::set('footer_phone',          $request->input('footer_phone', ''));
        Setting::set('footer_address',        $request->input('footer_address', ''));
        Setting::set('footer_working_hours',  $request->input('footer_working_hours', ''));

        return redirect()
            ->route('admin.settings.footer')
            ->with('success', 'تنظیمات فوتر با موفقیت ذخیره شد.');
    }
}
