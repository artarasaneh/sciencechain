@extends('admin.layouts.app')

@section('title', 'تنظیمات')
@section('page-title', 'تنظیمات')

@section('content')

@php
    $groups = [
        'general' => 'عمومی',
        'seo'     => 'سئو',
        'mail'    => 'ایمیل',
        'social'  => 'شبکه‌های اجتماعی',
    ];
@endphp

<div class="flex gap-5 items-start">

    {{-- ===================== تب‌های کناری ===================== --}}
    <div class="w-52 flex-shrink-0">
        <nav class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            @foreach($groups as $key => $label)
                <a href="{{ route('admin.settings.index', ['group' => $key]) }}"
                   class="flex items-center gap-3 px-4 py-3 text-sm font-medium border-b border-gray-50 last:border-0 transition
                          {{ $activeGroup === $key
                             ? 'bg-blue-50 text-blue-700 border-r-2 border-r-blue-600'
                             : 'text-gray-600 hover:bg-gray-50' }}">
                    @if($key === 'general')
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                    @elseif($key === 'seo')
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    @elseif($key === 'mail')
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                        </svg>
                    @else
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8h2a2 2 0 012 2v6a2 2 0 01-2 2h-2v4l-4-4H9a1.994 1.994 0 01-1.414-.586m0 0L11 14h4a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2v4l.586-.586z"/>
                        </svg>
                    @endif
                    {{ $label }}
                </a>
            @endforeach
        </nav>
    </div>

    {{-- ===================== محتوای فرم ===================== --}}
    <div class="flex-1">
        <form method="POST" action="{{ route('admin.settings.update') }}">
            @csrf
            <input type="hidden" name="active_group" value="{{ $activeGroup }}">

            {{-- =========== عمومی =========== --}}
            @if($activeGroup === 'general')
                <div class="space-y-4">
                    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                        <h2 class="text-base font-semibold text-gray-800 mb-5">تنظیمات عمومی سایت</h2>
                        <div class="space-y-4">

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">نام سایت</label>
                                    <input type="text" name="settings[site_name]"
                                           value="{{ old('settings.site_name', $grouped['general']['site_name'] ?? '') }}"
                                           class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">ایمیل مدیر</label>
                                    <input type="email" name="settings[admin_email]"
                                           value="{{ old('settings.admin_email', $grouped['general']['admin_email'] ?? '') }}"
                                           class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 ltr">
                                </div>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">توضیحات سایت</label>
                                <textarea name="settings[site_description]" rows="2"
                                          class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 resize-none">{{ old('settings.site_description', $grouped['general']['site_description'] ?? '') }}</textarea>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">تعداد پست در هر صفحه</label>
                                <input type="number" name="settings[posts_per_page]" min="1" max="100"
                                       value="{{ old('settings.posts_per_page', $grouped['general']['posts_per_page'] ?? 10) }}"
                                       class="w-32 border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                        <h3 class="text-sm font-semibold text-gray-700 mb-4">تنظیمات دیدگاه</h3>
                        <div class="space-y-3">
                            <label class="flex items-center gap-3 cursor-pointer">
                                <input type="hidden" name="settings[allow_comments]" value="0">
                                <input type="checkbox" name="settings[allow_comments]" value="1"
                                       class="w-4 h-4 text-blue-600 rounded border-gray-300"
                                       {{ ($grouped['general']['allow_comments'] ?? true) ? 'checked' : '' }}>
                                <div>
                                    <span class="text-sm font-medium text-gray-700">اجازه ثبت دیدگاه</span>
                                    <p class="text-xs text-gray-400">کاربران می‌توانند روی پست‌ها دیدگاه بگذارند</p>
                                </div>
                            </label>

                            <label class="flex items-center gap-3 cursor-pointer">
                                <input type="hidden" name="settings[require_comment_approval]" value="0">
                                <input type="checkbox" name="settings[require_comment_approval]" value="1"
                                       class="w-4 h-4 text-blue-600 rounded border-gray-300"
                                       {{ ($grouped['general']['require_comment_approval'] ?? true) ? 'checked' : '' }}>
                                <div>
                                    <span class="text-sm font-medium text-gray-700">نیاز به تأیید دیدگاه</span>
                                    <p class="text-xs text-gray-400">دیدگاه‌ها قبل از نمایش باید تأیید شوند</p>
                                </div>
                            </label>

                            {{-- ۲۰۲۶-۱۱-۱۶ — کپچای فرم‌ها (App\Support\SpamGuard). پیش‌فرض خاموش:
                                 honeypot و تله‌ی زمانی همیشه فعال و نامرئی‌اند؛ کپچا اصطکاک واقعی دارد. --}}
                            <label class="flex items-center gap-3 cursor-pointer">
                                <input type="hidden" name="settings[form_captcha_enabled]" value="0">
                                <input type="checkbox" name="settings[form_captcha_enabled]" value="1"
                                       class="w-4 h-4 text-blue-600 rounded border-gray-300"
                                       {{ ($grouped['general']['form_captcha_enabled'] ?? false) ? 'checked' : '' }}>
                                <div>
                                    <span class="text-sm font-medium text-gray-700">کپچای فرم‌ها</span>
                                    <p class="text-xs text-gray-400">یک پرسش ساده‌ی ریاضی در فرم دیدگاه و ثبت‌نام. فیلتر نامرئی ضد ربات همیشه فعال است؛ این را وقتی روشن کن که اسپم از آن رد شد</p>
                                </div>
                            </label>

                            <label class="flex items-center gap-3 cursor-pointer">
                                <input type="hidden" name="settings[maintenance_mode]" value="0">
                                <input type="checkbox" name="settings[maintenance_mode]" value="1"
                                       class="w-4 h-4 text-yellow-500 rounded border-gray-300"
                                       {{ ($grouped['general']['maintenance_mode'] ?? false) ? 'checked' : '' }}>
                                <div>
                                    <span class="text-sm font-medium text-gray-700">حالت تعمیر</span>
                                    <p class="text-xs text-gray-400">سایت برای بازدیدکنندگان عادی بسته می‌شود</p>
                                </div>
                            </label>
                        </div>
                    </div>
                </div>

            {{-- =========== سئو =========== --}}
            @elseif($activeGroup === 'seo')
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                    <h2 class="text-base font-semibold text-gray-800 mb-5">تنظیمات سئو</h2>
                    <div class="space-y-4">

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">پسوند عنوان صفحات</label>
                            <input type="text" name="settings[meta_title_suffix]"
                                   value="{{ old('settings.meta_title_suffix', $grouped['seo']['meta_title_suffix'] ?? '') }}"
                                   placeholder="مثال:  | نام سایت"
                                   class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <p class="text-xs text-gray-400 mt-1">به انتهای عنوان تمام صفحات اضافه می‌شود</p>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                توضیحات متا پیش‌فرض
                                <span class="text-gray-400 font-normal text-xs">(۱۶۰ کاراکتر)</span>
                            </label>
                            <textarea name="settings[default_meta_description]" rows="3" maxlength="160"
                                      class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 resize-none">{{ old('settings.default_meta_description', $grouped['seo']['default_meta_description'] ?? '') }}</textarea>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">کلمات کلیدی پیش‌فرض</label>
                            <input type="text" name="settings[default_meta_keywords]"
                                   value="{{ old('settings.default_meta_keywords', $grouped['seo']['default_meta_keywords'] ?? '') }}"
                                   placeholder="جدا شده با ویرگول"
                                   class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Google Analytics ID</label>
                                <input type="text" name="settings[google_analytics_id]"
                                       value="{{ old('settings.google_analytics_id', $grouped['seo']['google_analytics_id'] ?? '') }}"
                                       placeholder="G-XXXXXXXXXX"
                                       class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-blue-500 ltr">
                            </div>
                            @if(! module_active('seo'))
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Google Search Console</label>
                                <input type="text" name="settings[google_search_console]"
                                       value="{{ old('settings.google_search_console', $grouped['seo']['google_search_console'] ?? '') }}"
                                       placeholder="verification token"
                                       class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-blue-500 ltr">
                            </div>
                            @endif
                        </div>

                        {{-- ماژول سئو فعال ⇒ Search Console و robots.txt در صفحه‌ی «سئو ‹ ابزار وبمستر» (همان مقدارهای ذخیره‌شده؛ تصمیم کاربر ۲۰۲۶-۱۱-۰۹) --}}
                        @if(module_active('seo') && \Illuminate\Support\Facades\Route::has('admin.seo.settings'))
                            <p class="text-sm text-gray-600">کد تأیید Google Search Console و محتوای robots.txt به صفحه‌ی
                                <a href="{{ route('admin.seo.settings', ['tab' => 'webmaster']) }}" class="text-blue-600 hover:underline">سئو ‹ ابزار وبمستر</a> منتقل شده‌اند.</p>
                        @else
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">محتوای robots.txt</label>
                            <textarea name="settings[robots_txt]" rows="6"
                                      class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-blue-500 resize-none ltr">{{ old('settings.robots_txt', $grouped['seo']['robots_txt'] ?? "User-agent: *\nAllow: /") }}</textarea>
                        </div>
                        @endif

                    </div>
                </div>

            {{-- =========== ایمیل =========== --}}
            @elseif($activeGroup === 'mail')
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                    <h2 class="text-base font-semibold text-gray-800 mb-5">تنظیمات ایمیل</h2>
                    <div class="space-y-4">

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">نام فرستنده</label>
                                <input type="text" name="settings[mail_from_name]"
                                       value="{{ old('settings.mail_from_name', $grouped['mail']['mail_from_name'] ?? config('app.name')) }}"
                                       class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">آدرس فرستنده</label>
                                <input type="email" name="settings[mail_from_address]"
                                       value="{{ old('settings.mail_from_address', $grouped['mail']['mail_from_address'] ?? '') }}"
                                       class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 ltr">
                            </div>
                        </div>

                        <div class="border-t border-gray-100 pt-4">
                            <h3 class="text-sm font-semibold text-gray-600 mb-3">تنظیمات SMTP</h3>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs text-gray-500 mb-1">Mail Driver</label>
                                    <select name="settings[mail_driver]"
                                            class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                                        @foreach(['smtp', 'sendmail', 'mailgun', 'ses', 'log'] as $driver)
                                            <option value="{{ $driver }}"
                                                    {{ ($grouped['mail']['mail_driver'] ?? 'smtp') === $driver ? 'selected' : '' }}>
                                                {{ $driver }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs text-gray-500 mb-1">Encryption</label>
                                    <select name="settings[mail_encryption]"
                                            class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                                        @foreach(['tls', 'ssl', ''] as $enc)
                                            <option value="{{ $enc }}"
                                                    {{ ($grouped['mail']['mail_encryption'] ?? 'tls') === $enc ? 'selected' : '' }}>
                                                {{ $enc ?: 'بدون رمزنگاری' }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs text-gray-500 mb-1">SMTP Host</label>
                                    <input type="text" name="settings[mail_host]"
                                           value="{{ old('settings.mail_host', $grouped['mail']['mail_host'] ?? '') }}"
                                           placeholder="smtp.example.com"
                                           class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-blue-500 ltr">
                                </div>
                                <div>
                                    <label class="block text-xs text-gray-500 mb-1">SMTP Port</label>
                                    <input type="number" name="settings[mail_port]"
                                           value="{{ old('settings.mail_port', $grouped['mail']['mail_port'] ?? 587) }}"
                                           class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-blue-500 ltr">
                                </div>
                                <div>
                                    <label class="block text-xs text-gray-500 mb-1">SMTP Username</label>
                                    <input type="text" name="settings[mail_username]"
                                           value="{{ old('settings.mail_username', $grouped['mail']['mail_username'] ?? '') }}"
                                           class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-blue-500 ltr">
                                </div>
                                <div>
                                    <label class="block text-xs text-gray-500 mb-1">SMTP Password</label>
                                    <input type="password" name="settings[mail_password]"
                                           value="{{ old('settings.mail_password', $grouped['mail']['mail_password'] ?? '') }}"
                                           placeholder="••••••••"
                                           class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-blue-500 ltr">
                                </div>
                            </div>
                        </div>

                    </div>
                </div>

            {{-- =========== شبکه‌های اجتماعی =========== --}}
            @elseif($activeGroup === 'social')
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                    <h2 class="text-base font-semibold text-gray-800 mb-2">شبکه‌های اجتماعی</h2>
                    {{-- ۲۰۲۶-۱۱-۲۶: تا پیش از این، این آدرس‌ها ذخیره می‌شدند ولی هیچ‌جای سایت
                         خوانده نمی‌شدند. حالا `App\Support\HeaderSocial::networks()` وقتی فهرست
                         کاستومایزر خالی است، همین‌ها را به نوارهای سربرگ/پاورقی و `sameAs` می‌دهد. --}}
                    <p class="text-xs text-gray-500 leading-6 mb-4">
                        این آدرس‌ها در آیکون‌های شبکه‌های اجتماعیِ نوارهای سربرگ و پاورقی نشان داده می‌شوند.
                        اگر در «سفارشی‌سازی قالب ‹ سربرگ ‹ شبکه‌های اجتماعی» فهرست اختصاصی ساخته باشید
                        (با ترتیب، آیکون، تصویر و تولتیپ دلخواه)، آن فهرست اولویت دارد و این آدرس‌ها
                        نادیده گرفته می‌شوند.
                    </p>
                    <div class="space-y-4">

                        @php
                            $socials = [
                                'social_twitter'   => ['Twitter / X', 'https://x.com/username'],
                                'social_instagram'  => ['Instagram',   'https://instagram.com/username'],
                                'social_telegram'   => ['Telegram',    'https://t.me/username'],
                                'social_linkedin'   => ['LinkedIn',    'https://linkedin.com/in/username'],
                                'social_youtube'    => ['YouTube',     'https://youtube.com/@channel'],
                                'social_github'     => ['GitHub',      'https://github.com/username'],
                            ];
                        @endphp

                        @foreach($socials as $key => [$label, $placeholder])
                            <div class="flex items-center gap-3">
                                <label class="w-40 text-sm font-medium text-gray-700 flex-shrink-0">{{ $label }}</label>
                                <input type="url" name="settings[{{ $key }}]"
                                       value="{{ old('settings.' . $key, $grouped['social'][$key] ?? '') }}"
                                       placeholder="{{ $placeholder }}"
                                       class="flex-1 border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 ltr">
                            </div>
                        @endforeach

                    </div>
                </div>
            @endif

            {{-- دکمه ذخیره --}}
            <div class="flex items-center justify-between mt-4 bg-white rounded-xl shadow-sm border border-gray-100 px-5 py-3">
                <p class="text-xs text-gray-400">تغییرات فقط برای گروه «{{ $groups[$activeGroup] }}» ذخیره می‌شود.</p>
                <button type="submit"
                        class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-6 py-2.5 rounded-lg transition">
                    ذخیره تنظیمات
                </button>
            </div>

        </form>
    </div>

</div>

@endsection
