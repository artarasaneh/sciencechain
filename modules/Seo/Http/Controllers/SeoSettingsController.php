<?php

namespace Modules\Seo\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Seo\Support\SeoSettings;

/**
 * صفحه‌ی «سئو» ماژول (فاز ۴b): قالب عنوان/توضیحات، نوع‌های نقشه‌ی سایت، ابزار وبمستر (robots.txt + کدهای تأیید).
 */
class SeoSettingsController extends Controller
{
    /**
     * فرم تنظیمات.
     *
     * @return View
     */
    public function edit(): View
    {
        $types = SeoSettings::TYPES;
        if (! module_active('shop')) {
            unset($types['product'], $types['shop']);
        }
        $sitemapTypes = SeoSettings::sitemapTypeLabels(); // نوع‌های هسته + نوع‌های ماژول‌های فعال
        if (! module_active('shop')) {
            unset($sitemapTypes['products'], $sitemapTypes['product-categories']);
        }

        return view('seo::settings', [
            'types'        => $types,
            'sitemapTypes' => $sitemapTypes,
            'enabled'      => SeoSettings::sitemapTypes(),
            'robotsTxt'    => (string) Setting::get('robots_txt', ''),
        ]);
    }

    /**
     * ذخیره.
     *
     * @param  Request  $request
     * @return RedirectResponse
     */
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'separator'           => ['required', 'in:' . implode(',', SeoSettings::SEPARATORS)],
            'tpl'                 => ['nullable', 'array'],
            'tpl.*.title'         => ['nullable', 'string', 'max:255'],
            'tpl.*.desc'          => ['nullable', 'string', 'max:500'],
            'sitemap'             => ['nullable', 'array'],
            'sitemap.*'           => ['string', 'in:' . implode(',', array_keys(SeoSettings::sitemapTypeLabels()))],
            'robots_txt'          => ['nullable', 'string', 'max:5000'],
            'google_verification' => ['nullable', 'string', 'max:300'],
            'bing_verification'   => ['nullable', 'string', 'max:300'],
            'yandex_verification' => ['nullable', 'string', 'max:300'],
            // ⚠️ بدون این قانون، validate() کلید را دور می‌ریزد و فیلد هرگز ذخیره نمی‌شود
            // (باگ واقعی: کاربر متن را می‌نوشت، ذخیره می‌کرد و کادر خالی برمی‌گشت).
            // عمداً بدون max: متن معرفی سقف ندارد و ستون settings.value به LONGTEXT عریض شده است.
            'llms_intro'          => ['nullable', 'string'],
        ], [
            'separator.in' => 'جداکننده‌ی انتخاب‌شده معتبر نیست.',
            'tpl.*.title.max' => 'قالب عنوان حداکثر ۲۵۵ نویسه است.',
            'tpl.*.desc.max' => 'قالب توضیحات حداکثر ۵۰۰ نویسه است.',
        ]);
        // نوع‌های غایب از فرم (فروشگاه غیرفعال) تیک ذخیره‌شده‌ی قبلی‌شان حفظ شود
        $hidden = module_active('shop') ? [] : array_values(array_intersect(['products', 'product-categories'], SeoSettings::sitemapTypes()));
        $data['sitemap'] = array_merge($data['sitemap'] ?? [], $hidden);
        SeoSettings::save($data);
        \App\Http\Controllers\Front\SitemapController::flushCache();

        return redirect()->route('admin.seo.settings', ['tab' => $request->input('tab', 'titles')])->with('success', 'تنظیمات سئو ذخیره شد.');
    }
}
