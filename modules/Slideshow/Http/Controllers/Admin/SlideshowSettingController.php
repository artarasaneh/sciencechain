<?php

namespace Modules\Slideshow\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SlideshowSettingController extends Controller
{
    /**
     * نمایش صفحه تنظیمات ماژول
     */
    public function index(): View
    {
        $settings = DB::table('slideshow_settings')->pluck('value', 'key');

        return view('slideshow::admin.settings', compact('settings'));
    }

    /**
     * نصب ماژول (is_installed = 1)
     */
    public function install(): RedirectResponse
    {
        $this->setSetting('is_installed', '1');

        return redirect()->route('admin.slideshow.settings')
            ->with('success', 'ماژول اسلایدشو با موفقیت نصب شد.');
    }

    /**
     * حذف نصب ماژول (is_installed = 0) — اسلایدها حذف نمی‌شوند
     */
    public function uninstall(): RedirectResponse
    {
        $this->setSetting('is_installed', '0');

        return redirect()->route('admin.slideshow.settings')
            ->with('success', 'ماژول اسلایدشو غیرفعال شد. اسلایدها حفظ شدند.');
    }

    /**
     * ذخیره تنظیمات نمایش
     */
    public function update(Request $request): RedirectResponse
    {
        $request->validate([
            'interval'        => 'required|integer|min:1000|max:30000',
            'overlay_color'   => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'overlay_opacity' => 'required|integer|min:0|max:100',
        ], [
            'overlay_color.regex' => 'رنگ لایه معتبر نیست.',
        ]);

        $this->setSetting('autoplay',    $request->boolean('autoplay') ? '1' : '0');
        $this->setSetting('interval',    (string) $request->integer('interval', 5000));
        $this->setSetting('show_arrows', $request->boolean('show_arrows') ? '1' : '0');
        $this->setSetting('show_dots',   $request->boolean('show_dots') ? '1' : '0');
        $this->setSetting('overlay_color',   strtolower($request->string('overlay_color')));
        $this->setSetting('overlay_opacity', (string) $request->integer('overlay_opacity', 52));

        return redirect()->route('admin.slideshow.settings')
            ->with('success', 'تنظیمات با موفقیت ذخیره شد.');
    }

    /** upsert یک مقدار در جدول تنظیمات */
    private function setSetting(string $key, string $value): void
    {
        DB::table('slideshow_settings')->updateOrInsert(
            ['key' => $key],
            ['value' => $value, 'updated_at' => now()]
        );
    }
}
