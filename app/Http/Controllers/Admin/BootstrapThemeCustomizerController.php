<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BootstrapThemeCustomizerController extends Controller
{
    private const DEFAULT_PRIMARY_COLOR   = '#0d6efd';
    private const DEFAULT_FOOTER_BG_COLOR = '#212529';

    /** پنل سفارشی‌سازی قالب «بوت‌استرپ کلاسیک»: رنگ اصلی + رنگ پس‌زمینه فوتر */
    public function edit(): View
    {
        $selected = [
            'primary_color'   => Setting::get('bootstrap_theme_primary_color', self::DEFAULT_PRIMARY_COLOR),
            'footer_bg_color' => Setting::get('bootstrap_theme_footer_bg_color', self::DEFAULT_FOOTER_BG_COLOR),
        ];

        return view('admin.themes.customize-bootstrap', compact('selected'));
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'primary_color'   => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'footer_bg_color' => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ], [
            'primary_color.regex'   => 'رنگ اصلی معتبر نیست.',
            'footer_bg_color.regex' => 'رنگ فوتر معتبر نیست.',
        ]);

        Setting::set('bootstrap_theme_primary_color', strtolower($data['primary_color']));
        Setting::set('bootstrap_theme_footer_bg_color', strtolower($data['footer_bg_color']));

        return redirect()->route('admin.themes.customize.bootstrap')->with('success', 'تغییرات سفارشی‌سازی قالب بوت‌استرپ ذخیره شد.');
    }
}
