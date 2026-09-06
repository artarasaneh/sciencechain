<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\FooterSettingRequest;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class FooterSettingController extends Controller
{
    /**
     * پوشه‌ای که لوگوها در آن ذخیره می‌شوند — مستقیم زیر public/، نه
     * storage/app/public، چون هاست اشتراکی SSH ندارد و symlink می‌تواند
     * از کار بیفتد (همان الگوی موجود در ماژول‌های Slideshow/FlashSale)
     */
    private const LOGO_DIR = 'uploads/branding';

    /**
     * نمایش فرم تنظیمات فوتر با مقادیر فعلی
     */
    public function index(): View
    {
        $settings = [
            'header_logo'   => Setting::get('header_logo'),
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
        $this->handleLogo($request, 'header_logo');
        $this->handleLogo($request, 'footer_logo');

        Setting::set('footer_description',   $request->input('footer_description', ''));
        Setting::set('footer_email',          $request->input('footer_email', ''));
        Setting::set('footer_phone',          $request->input('footer_phone', ''));
        Setting::set('footer_address',        $request->input('footer_address', ''));
        Setting::set('footer_working_hours',  $request->input('footer_working_hours', ''));

        return redirect()
            ->route('admin.settings.footer')
            ->with('success', 'تنظیمات فوتر با موفقیت ذخیره شد.');
    }

    /**
     * آپلود، جایگزینی یا حذف یک لوگو (header_logo یا footer_logo)
     */
    private function handleLogo(FooterSettingRequest $request, string $key): void
    {
        if ($request->boolean('remove_' . $key)) {
            $this->deleteLogoFile(Setting::get($key));
            Setting::set($key, '');

            return;
        }

        if (! $request->hasFile($key)) {
            return;
        }

        $this->deleteLogoFile(Setting::get($key));

        $file     = $request->file($key);
        $filename = $key . '_' . time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
        $dest     = real_public_path(self::LOGO_DIR);

        if (! is_dir($dest)) {
            mkdir($dest, 0775, true);
        }

        $file->move($dest, $filename);

        Setting::set($key, $filename);
    }

    /**
     * حذف فیزیکی فایل لوگوی قبلی از دیسک (در صورت وجود)
     */
    private function deleteLogoFile(?string $filename): void
    {
        if (! $filename) {
            return;
        }

        $path = real_public_path(self::LOGO_DIR . '/' . $filename);

        if (file_exists($path)) {
            unlink($path);
        }
    }
}
