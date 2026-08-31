<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ThemeCustomizerController extends Controller
{
    /** پنل سفارشی‌سازی قالب: انتخاب حالت هدر/فوتر/صفحه‌ی اول */
    public function edit(): View
    {
        $headerVariants = config('theme.header_variants', []);
        $footerVariants = config('theme.footer_variants', []);
        $homeVariants   = config('theme.home_variants', []);

        $selected = [
            'header' => Setting::get('theme_header_variant', array_key_first($headerVariants)),
            'footer' => Setting::get('theme_footer_variant', array_key_first($footerVariants)),
            'home'   => Setting::get('theme_home_variant', array_key_first($homeVariants)),
        ];

        return view('admin.themes.customize', compact(
            'headerVariants', 'footerVariants', 'homeVariants', 'selected'
        ));
    }

    /** ذخیره‌ی انتخاب کاربر */
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'header_variant' => ['required', 'string', 'in:' . implode(',', array_keys(config('theme.header_variants', [])))],
            'footer_variant' => ['required', 'string', 'in:' . implode(',', array_keys(config('theme.footer_variants', [])))],
            'home_variant'   => ['required', 'string', 'in:' . implode(',', array_keys(config('theme.home_variants', [])))],
        ]);

        Setting::set('theme_header_variant', $data['header_variant']);
        Setting::set('theme_footer_variant', $data['footer_variant']);
        Setting::set('theme_home_variant', $data['home_variant']);

        return redirect()->route('admin.themes.customize')->with('success', 'تغییرات سفارشی‌سازی قالب ذخیره شد.');
    }
}
