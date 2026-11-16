<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\SettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    /** گروه‌های تنظیمات با کلیدهای پیش‌فرض هر گروه */
    private const GROUPS = ['general', 'seo', 'mail', 'social'];

    public function __construct(private readonly SettingService $settings) {}

    /**
     * نمایش تنظیمات گروه‌بندی‌شده
     */
    public function index(Request $request): View
    {
        $activeGroup = in_array($request->get('group'), self::GROUPS, true)
            ? $request->get('group')
            : 'general';

        // بارگذاری تمام گروه‌ها برای نمایش tab ها
        $grouped = [];
        foreach (self::GROUPS as $group) {
            $grouped[$group] = $this->settings->getGroup($group);
        }

        return view('admin.settings.index', compact('grouped', 'activeGroup'));
    }

    /**
     * ذخیره دسته‌جمعی تنظیمات
     * فقط کلیدهای مجاز (whitelist) ذخیره می‌شوند
     */
    public function update(Request $request): RedirectResponse
    {
        $request->validate([
            'settings'   => ['required', 'array'],
            'settings.*' => ['nullable', 'string', 'max:1000'],
        ], [
            'settings.required' => 'داده‌ای برای ذخیره وجود ندارد.',
            'settings.*.max'    => 'مقدار هر تنظیم نباید بیشتر از ۱۰۰۰ کاراکتر باشد.',
        ]);

        $allowedKeys = $this->allowedKeys();
        $settings    = array_filter(
            $request->input('settings', []),
            fn ($key) => in_array($key, $allowedKeys, true),
            ARRAY_FILTER_USE_KEY,
        );

        $this->settings->bulkUpdate($settings);

        $activeGroup = $request->input('active_group', 'general');

        return redirect()
            ->route('admin.settings.index', ['group' => $activeGroup])
            ->with('success', 'تنظیمات با موفقیت ذخیره شد.');
    }

    /**
     * لیست کلیدهای مجاز برای ذخیره (whitelist برای جلوگیری از mass-assignment)
     *
     * @return array<string>
     */
    private function allowedKeys(): array
    {
        return [
            // general
            'site_name', 'site_description', 'site_logo', 'site_favicon',
            'posts_per_page', 'allow_comments', 'require_comment_approval', 'form_captcha_enabled',
            'maintenance_mode', 'admin_email',

            // seo
            'meta_title_suffix', 'default_meta_description', 'default_meta_keywords',
            'google_analytics_id', 'google_search_console', 'robots_txt',
            'open_graph_image',

            // mail
            'mail_from_name', 'mail_from_address', 'mail_driver',
            'mail_host', 'mail_port', 'mail_username', 'mail_password', 'mail_encryption',

            // social
            'social_twitter', 'social_instagram', 'social_telegram',
            'social_linkedin', 'social_youtube', 'social_github',
        ];
    }
}
