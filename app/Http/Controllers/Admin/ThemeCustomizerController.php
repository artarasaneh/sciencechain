<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ThemeCustomizerController extends Controller
{
    /** رنگ پیش‌فرض اصلی/دوم تم default-shop — دقیقاً همان رنگی که خودِ تم از اول داشت */
    private const DEFAULT_PRIMARY_COLOR   = '#e52727';
    private const DEFAULT_SECONDARY_COLOR = '#333333';

    /** پنل سفارشی‌سازی قالب: انتخاب حالت هدر/فوتر/صفحه‌ی اول + رنگ اصلی/دوم */
    public function edit(): View
    {
        $headerVariants = config('theme.header_variants', []);
        $footerVariants = config('theme.footer_variants', []);
        $homeVariants   = config('theme.home_variants', []);

        $selected = [
            'header' => Setting::get('theme_header_variant', array_key_first($headerVariants)),
            'footer' => Setting::get('theme_footer_variant', array_key_first($footerVariants)),
            'home'   => Setting::get('theme_home_variant', array_key_first($homeVariants)),
            'primary_color'   => Setting::get('theme_primary_color', self::DEFAULT_PRIMARY_COLOR),
            'secondary_color' => Setting::get('theme_secondary_color', self::DEFAULT_SECONDARY_COLOR),
        ];

        return view('admin.themes.customize', compact(
            'headerVariants', 'footerVariants', 'homeVariants', 'selected'
        ));
    }

    /**
     * ذخیره‌ی انتخاب کاربر — از فرم POST معمولی به AJAX/JSON تغییر کرد
     * (عیناً الگوی BootstrapCustomizerController::update())، چون این
     * صفحه از ۲۰۲۶-۰۹-۱۲ به شِل «پیش‌نمایش زنده» (پنل تیره + iframe +
     * دکمه‌ی «انتشار») بازطراحی شد و دیگر فرم را با submit معمولی ارسال
     * نمی‌کند.
     */
    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'header_variant'  => ['required', 'string', 'in:' . implode(',', array_keys(config('theme.header_variants', [])))],
            'footer_variant'  => ['required', 'string', 'in:' . implode(',', array_keys(config('theme.footer_variants', [])))],
            'home_variant'    => ['required', 'string', 'in:' . implode(',', array_keys(config('theme.home_variants', [])))],
            'primary_color'   => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'secondary_color' => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ], [
            'primary_color.regex'   => 'رنگ اصلی معتبر نیست.',
            'secondary_color.regex' => 'رنگ دوم معتبر نیست.',
        ]);

        Setting::set('theme_header_variant', $data['header_variant']);
        Setting::set('theme_footer_variant', $data['footer_variant']);
        Setting::set('theme_home_variant', $data['home_variant']);
        Setting::set('theme_primary_color', strtolower($data['primary_color']));
        Setting::set('theme_secondary_color', strtolower($data['secondary_color']));

        return response()->json(['success' => true, 'message' => 'تغییرات منتشر شد.']);
    }
}
