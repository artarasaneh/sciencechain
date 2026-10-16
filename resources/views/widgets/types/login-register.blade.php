@php
    // برای type=login-register، `content` دقیقاً همون الگوی content-JSON
    // است. برخلاف اکثر ابزارک‌های این خانواده، این‌بار پروژه واقعاً یک
    // سیستم احراز هویت کامل و فعال داره — همون route های واقعی
    // (`login`/`register`/`password.email`/`logout`) که صفحات واقعی
    // `auth/login.blade.php`/`auth/register.blade.php`/
    // `auth/forgot-password.blade.php` هم استفاده می‌کنن — پس این ویجت
    // واقعاً فرم‌های POST واقعی با CSRF/اعتبارسنجی/خطای واقعی می‌سازه،
    // نه فقط UI+ذخیره.
    $lr = json_decode($widget->content ?? '{}', true) ?: [];
    $loginEnabled = array_key_exists('loginEnabled', $lr) ? (bool) $lr['loginEnabled'] : true;
    $registerEnabled = (bool) ($lr['registerEnabled'] ?? false);
    $resetEnabled = (bool) ($lr['resetEnabled'] ?? false);
    $showForAdmin = (bool) ($lr['showForAdmin'] ?? false);

    $gdprText = $lr['gdprText'] ?? '';
    $gdprError = $lr['gdprError'] ?? 'برای ادامه باید با قوانین موافقت کنید.';
    $usernameLabel = $lr['usernameLabel'] ?? 'نام کاربری یا ایمیل';
    $passwordLabel = $lr['passwordLabel'] ?? 'کلمه عبور';
    $yourEmailLabel = $lr['yourEmailLabel'] ?? 'ایمیل شما';
    $emailLabel = $lr['emailLabel'] ?? 'ایمیل';
    $loginButtonText = $lr['loginButtonText'] ?? 'ورود';
    $registerButtonText = $lr['registerButtonText'] ?? 'عضویت';
    $resetButtonText = $lr['resetButtonText'] ?? 'بازیابی رمز عبور';
    $customLoginLink = $lr['customLoginLink'] ?? '';
    $forgotPasswordLink = $lr['forgotPasswordLink'] ?? '';
    $registerLink = $lr['registerLink'] ?? '';
    $logoutText = $lr['logoutText'] ?? 'خروج';

    $pbcClasses = ['site-footer__widget', 'footer-login-register'];
    if ($pbcRemoveContainer ?? false) $pbcClasses[] = 'pbc-widget-bare';
    if ($pbcCenterMobile ?? false) $pbcClasses[] = 'pbc-widget-center-mobile';
    if ($pbcHideMobile ?? false) $pbcClasses[] = 'pbc-widget-hide-mobile';

    // تعیین اولین تب پیش‌فرض (اولین حالت فعال، طبق ترتیب ورود/ثبت‌نام/بازیابی)
    $panels = [];
    if ($loginEnabled) $panels[] = 'login';
    if ($registerEnabled) $panels[] = 'register';
    if ($resetEnabled) $panels[] = 'reset';
    $defaultPanel = $panels[0] ?? null;

    $registerErrors = $errors->getBag('register');
@endphp
<div class="{{ implode(' ', $pbcClasses) }}" data-widget-id="{{ $widget->id }}" data-widget-type="login-register">
    <{{ $pbcTitleTag ?? 'h5' }} class="footer-contacts__title pbc-widget-title h5" @if($pbcHideTitle ?? false) style="display:none" @endif>{{ $widget->title }}</{{ $pbcTitleTag ?? 'h5' }}>

    <div data-widget-content>
        @if(auth()->check() && ! $showForAdmin)
            {{-- طبق تصریح گزارش‌شده: بازدیدکننده‌ی وارد‌شده به‌جای فرم،
                 فقط لینک خروج واقعی رو می‌بینه (مگر «نمایش فرم برای مدیر؟» فعال باشه). --}}
            <form method="POST" action="{{ route('logout') }}" class="pbc-auth-logout-form">
                @csrf
                <button type="submit" class="pbc-auth-link pbc-auth-logout-link">{{ $logoutText }}</button>
            </form>
        @elseif($defaultPanel)
            <div class="pbc-auth-box">
                @if(count($panels) > 1)
                    <div class="pbc-auth-tabs">
                        @if($loginEnabled)
                            <button type="button" class="pbc-auth-link pbc-auth-tab is-active" data-pbc-auth-tab="login" onclick="pbcAuthSwitchTab({{ $widget->id }},'login')">{{ $loginButtonText }}</button>
                        @endif
                        @if($registerEnabled)
                            <button type="button" class="pbc-auth-link pbc-auth-tab{{ $loginEnabled ? '' : ' is-active' }}" data-pbc-auth-tab="register" onclick="pbcAuthSwitchTab({{ $widget->id }},'register')">{{ $registerButtonText }}</button>
                        @endif
                        @if($resetEnabled)
                            <button type="button" class="pbc-auth-link pbc-auth-tab{{ ($loginEnabled || $registerEnabled) ? '' : ' is-active' }}" data-pbc-auth-tab="reset" onclick="pbcAuthSwitchTab({{ $widget->id }},'reset')">{{ $resetButtonText }}</button>
                        @endif
                    </div>
                @endif

                @if($errors->any() && ! $errors->getBag('register')->any())
                    <div class="pbc-auth-error">{{ $errors->first() }}</div>
                @endif
                @if(session('status'))
                    <div class="pbc-auth-status">{{ session('status') }}</div>
                @endif

                @if($loginEnabled)
                    <form method="POST" action="{{ route('login') }}" class="pbc-auth-panel pbc-auth-panel-login{{ $defaultPanel === 'login' ? ' is-active' : '' }}" data-pbc-auth-panel="login">
                        @csrf
                        <input type="text" name="email" class="pbc-auth-input" placeholder="{{ $usernameLabel }}" value="{{ old('email') }}" autocomplete="username">
                        <input type="password" name="password" class="pbc-auth-input" placeholder="{{ $passwordLabel }}" autocomplete="current-password">
                        @if($gdprText)
                            <label class="pbc-auth-gdpr"><input type="checkbox" class="pbc-auth-gdpr-check" data-pbc-gdpr-error="{{ $gdprError }}"> {{ $gdprText }}</label>
                        @endif
                        <button type="submit" class="pbc-auth-btn">{{ $loginButtonText }}</button>
                        <div class="pbc-auth-sublinks">
                            @if($resetEnabled)
                                <button type="button" class="pbc-auth-link" onclick="pbcAuthSwitchTab({{ $widget->id }},'reset')">رمز عبور را فراموش کرده‌اید؟</button>
                            @else
                                <a href="{{ $forgotPasswordLink ?: route('password.request') }}" class="pbc-auth-link">رمز عبور را فراموش کرده‌اید؟</a>
                            @endif
                            @if($registerEnabled)
                                <button type="button" class="pbc-auth-link" onclick="pbcAuthSwitchTab({{ $widget->id }},'register')">ثبت‌نام</button>
                            @else
                                <a href="{{ $registerLink ?: route('register') }}" class="pbc-auth-link">ثبت‌نام</a>
                            @endif
                        </div>
                    </form>
                @endif

                @if($registerEnabled)
                    <form method="POST" action="{{ route('register') }}" class="pbc-auth-panel pbc-auth-panel-register{{ $defaultPanel === 'register' && ! $loginEnabled ? ' is-active' : '' }}" data-pbc-auth-panel="register">
                        @csrf
                        <input type="text" name="name" class="pbc-auth-input" placeholder="نام و نام خانوادگی" value="{{ old('name') }}" autocomplete="name">
                        <input type="text" name="email" class="pbc-auth-input" placeholder="{{ $emailLabel }}" value="{{ old('email') }}" autocomplete="username">
                        <input type="password" name="password" class="pbc-auth-input" placeholder="{{ $passwordLabel }}" autocomplete="new-password">
                        <input type="password" name="password_confirmation" class="pbc-auth-input" placeholder="تکرار {{ $passwordLabel }}" autocomplete="new-password">
                        @if($gdprText)
                            <label class="pbc-auth-gdpr"><input type="checkbox" class="pbc-auth-gdpr-check" data-pbc-gdpr-error="{{ $gdprError }}"> {{ $gdprText }}</label>
                        @endif
                        @if($registerErrors->any())
                            <div class="pbc-auth-error">{{ $registerErrors->first() }}</div>
                        @endif
                        <button type="submit" class="pbc-auth-btn">{{ $registerButtonText }}</button>
                        <div class="pbc-auth-sublinks">
                            @if($loginEnabled)
                                <button type="button" class="pbc-auth-link" onclick="pbcAuthSwitchTab({{ $widget->id }},'login')">قبلاً ثبت‌نام کرده‌اید؟ ورود</button>
                            @else
                                <a href="{{ $customLoginLink ?: route('login') }}" class="pbc-auth-link">قبلاً ثبت‌نام کرده‌اید؟ ورود</a>
                            @endif
                        </div>
                    </form>
                @endif

                @if($resetEnabled)
                    <form method="POST" action="{{ route('password.email') }}" class="pbc-auth-panel pbc-auth-panel-reset{{ $defaultPanel === 'reset' && ! $loginEnabled && ! $registerEnabled ? ' is-active' : '' }}" data-pbc-auth-panel="reset">
                        @csrf
                        <input type="text" name="email" class="pbc-auth-input" placeholder="{{ $yourEmailLabel }}" value="{{ old('email') }}" autocomplete="username">
                        <button type="submit" class="pbc-auth-btn">{{ $resetButtonText }}</button>
                        @if($loginEnabled)
                            <div class="pbc-auth-sublinks">
                                <button type="button" class="pbc-auth-link" onclick="pbcAuthSwitchTab({{ $widget->id }},'login')">بازگشت به ورود</button>
                            </div>
                        @endif
                    </form>
                @endif
            </div>
        @endif
    </div>
</div>
@if(! empty($pbcContainerCss))
    <style>{!! $pbcContainerCss !!}</style>
@endif
@php
    $settings = $widget->settings ?? [];
    $styles = $settings['stylesByTarget'] ?? [];
    $containerCssX = ! empty($styles['authContainer'])
        ? bs_global_style_css($styles['authContainer'], '[data-widget-id="' . $widget->id . '"] .pbc-auth-box')
        : '';
    $inputsCss = ! empty($styles['authInputs'])
        ? bs_global_style_css($styles['authInputs'], '[data-widget-id="' . $widget->id . '"] .pbc-auth-input')
        : '';
    $buttonsCss = ! empty($styles['authButtons'])
        ? bs_global_style_css($styles['authButtons'], '[data-widget-id="' . $widget->id . '"] .pbc-auth-btn')
        : '';
    $linksCss = ! empty($styles['authLinks'])
        ? bs_global_style_css($styles['authLinks'], '[data-widget-id="' . $widget->id . '"] .pbc-auth-link')
        : '';
@endphp
@if($containerCssX)
    <style>{!! $containerCssX !!}</style>
@endif
@if($inputsCss)
    <style>{!! $inputsCss !!}</style>
@endif
@if($buttonsCss)
    <style>{!! $buttonsCss !!}</style>
@endif
@if($linksCss)
    <style>{!! $linksCss !!}</style>
@endif
@once
    <script>
        if (!window.pbcAuthSwitchTab) {
            window.pbcAuthSwitchTab = function (widgetId, tab) {
                var box = document.querySelector('[data-widget-id="' + widgetId + '"] .pbc-auth-box');
                if (!box) return;
                box.querySelectorAll('[data-pbc-auth-tab]').forEach(function (btn) {
                    btn.classList.toggle('is-active', btn.getAttribute('data-pbc-auth-tab') === tab);
                });
                box.querySelectorAll('[data-pbc-auth-panel]').forEach(function (panel) {
                    panel.classList.toggle('is-active', panel.getAttribute('data-pbc-auth-panel') === tab);
                });
            };
            document.addEventListener('submit', function (e) {
                var form = e.target;
                if (!form.classList || !form.classList.contains('pbc-auth-panel')) return;
                var gdpr = form.querySelector('.pbc-auth-gdpr-check');
                if (gdpr && !gdpr.checked) {
                    e.preventDefault();
                    var msg = form.querySelector('.pbc-auth-gdpr-runtime-error');
                    if (!msg) {
                        msg = document.createElement('div');
                        msg.className = 'pbc-auth-error pbc-auth-gdpr-runtime-error';
                        gdpr.closest('.pbc-auth-gdpr').insertAdjacentElement('afterend', msg);
                    }
                    msg.textContent = gdpr.getAttribute('data-pbc-gdpr-error') || 'برای ادامه باید با قوانین موافقت کنید.';
                }
            });
        }
    </script>
@endonce
