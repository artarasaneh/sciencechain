<?php

if (! function_exists('theme_asset')) {
    /**
     * URL صحیح یک asset از قالب فعال را برمی‌گرداند.
     *
     * @param string $path   مسیر نسبی به پوشه assets قالب (مثلاً 'css/style.rtl.css')
     */
    function theme_asset(string $path): string
    {
        return app(\App\Services\ThemeService::class)->asset($path);
    }
}

if (! function_exists('module_active')) {
    /**
     * آیا ماژول داده‌شده (بر اساس slug) هم‌اکنون فعال است؟ — فاز ۰۸،
     * برای گارد کردن جاهایی از core که به route()های یک ماژول وابسته‌اند
     * (مثلاً هدر/فوتر که به route('shop.*') نیاز دارند) بدون فعال بودن
     * تضمینی آن ماژول.
     *
     * @param string $slug   نام ماژول (مثلاً 'shop', 'aggregator')
     */
    function module_active(string $slug): bool
    {
        return app(\App\Modules\ModuleManager::class)->isActive($slug);
    }
}

if (! function_exists('real_public_path')) {
    /**
     * مسیر واقعیِ ریشه‌ی وب سرور — نه public_path()/storage_path() خامِ لاراول.
     *
     * روی هاست اشتراکی این پروژه، ریشه‌ی وب (public_html) از پوشه‌ی کد
     * لاراول (public_html/artacms) جداست، پس public_path() به یک پوشه‌ی
     * داخلی و غیرقابل‌دسترس از اینترنت اشاره می‌کنه — و چون هاست SSH نداره،
     * symlink پوشه‌ی storage هم قابل‌اعتماد نیست. $_SERVER['DOCUMENT_ROOT']
     * همیشه (چه لوکال با php artisan serve، چه روی هر هاستی) دقیقاً همون
     * ریشه‌ی واقعیِ وب رو می‌ده، بدون نیاز به دونستن مسیر مطلق سرور از قبل.
     *
     * فقط داخل یک درخواست واقعی HTTP معتبره؛ در کانتکست artisan/queue/seeder
     * (که DOCUMENT_ROOT وجود نداره) به public_path() برمی‌گرده.
     */
    function real_public_path(string $path = ''): string
    {
        $docRoot = rtrim((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''), '/');
        $base    = ($docRoot !== '' && is_dir($docRoot)) ? $docRoot : public_path();

        return $path !== '' ? $base . '/' . ltrim($path, '/') : $base;
    }
}

if (! function_exists('site_name')) {
    /**
     * نام سایت — از تنظیمات عمومی ادمین («تنظیمات» > نام سایت، Setting:
     * site_name)، با fallback به APP_NAME (.env) وقتی هنوز چیزی توی
     * ادمین تنظیم نشده. هیچ‌جای frontend نباید مستقیم config('app.name')
     * رو برای نمایش عمومی بخونه — این تابع تنها منبعیه که ادمین می‌تونه
     * از پنل تغییرش بده.
     */
    function site_name(): string
    {
        return \App\Models\Setting::get('site_name') ?: config('app.name');
    }
}

if (! function_exists('module_path')) {
    /**
     * مسیر کامل پوشه یک ماژول را برمی‌گرداند.
     *
     * @param string $slug   نام ماژول (مثلاً 'shop')
     * @param string $path   مسیر داخلی نسبت به پوشه ماژول
     */
    function module_path(string $slug, string $path = ''): string
    {
        $studly   = \Illuminate\Support\Str::studly($slug);
        $basePath = base_path("modules/{$studly}");

        return $path ? $basePath . '/' . ltrim($path, '/') : $basePath;
    }
}

if (! function_exists('bs_split_selector_list')) {
    /**
     * فهرست سلکتور را فقط روی کاماهای سطح بالا جدا می‌کند (نه کاماهای داخل :is(...)/:not(...)) — برای افزودن
     * pseudo (مثل :hover) به هر تکه. آینه‌ی JS: bscSplitSelectorList در layouts/app.blade.php.
     *
     * @return array<int, string>
     */
    function bs_split_selector_list(string $selector): array
    {
        $out = [];
        $depth = 0;
        $buf = '';
        foreach (str_split($selector) as $ch) {
            if ($ch === '(') {
                $depth++;
            } elseif ($ch === ')') {
                $depth--;
            }
            if ($ch === ',' && $depth === 0) {
                $out[] = trim($buf);
                $buf = '';
            } else {
                $buf .= $ch;
            }
        }
        if (trim($buf) !== '') {
            $out[] = trim($buf);
        }

        return $out;
    }
}

if (! function_exists('bs_global_style_css')) {
    /**
     * CSS واقعی پاپ‌آپ عمومی استایل («GSE» در بوت‌استرپ کاستومایزر،
     * پورت‌شده از پاپ‌آپ عمومی partStyleEditor در ArtMentor) — برای هر سه
     * هدف («کل سایت»/«دکمه‌ها»/«تصاویر») با همین یک تابع، فقط $selector
     * فرق می‌کنه. حالت عادی بدون !important چاپ می‌شه (تا هر استایل
     * دستی‌تر، مثلاً یک ویجت خاص که با خودِ Arta Builder روی یک صفحه
     * ویرایش شده، طبیعتاً روی این لایه غالب بمونه — دقیقاً همون رفتاری که
     * کاربر برای «کل سایت» توضیح داد)؛ حالت هاور با !important روی هر
     * declaration چاپ می‌شه (طبق کانوانسیون تثبیت‌شده‌ی خودِ همین پروژه
     * برای CSS هاور — چون selector های `:hover` باید مطمئناً رفتار
     * پیش‌فرض/هاورِ خودِ بوت‌استرپ رو override کنن).
     *
     * @param array<string,mixed> $data هر بخش (typography/background/sizes/
     *                                  spacing/border/shadow/display) زیرش
     *                                  دو کلید normal/hover داره (دقیقاً
     *                                  شکل newPartStyleDefault()ی ArtMentor)،
     *                                  به‌علاوه‌ی کلیدهای ریسپانسیو خواهر با
     *                                  پسوند _tablet/_mobile (کانوانسیون
     *                                  getResponsiveField/setResponsiveField).
     *                                  دیتای قدیمی/تخت («کل سایت» قبل از
     *                                  اضافه‌شدن حالت هاور/normal-hover) هم
     *                                  با bs_normalize_style_data() پشتیبانی
     *                                  می‌شه — به‌عنوان state «عادی» حساب
     *                                  می‌شه، نه گم/نادیده گرفته.
     * @param string $selector سلکتور CSS هدف — `body` برای «کل سایت»،
     *                         `.btn` برای «دکمه‌ها»، `img` برای «تصاویر».
     */
    function bs_normalize_style_data(array $data): array
    {
        foreach (['typography', 'background', 'sizes', 'spacing', 'border', 'shadow', 'display'] as $section) {
            if (!isset($data[$section]) || !is_array($data[$section])) {
                $data[$section] = ['normal' => [], 'hover' => []];
                continue;
            }
            if (array_key_exists('normal', $data[$section]) || array_key_exists('hover', $data[$section])) {
                $data[$section]['normal'] = $data[$section]['normal'] ?? [];
                $data[$section]['hover'] = $data[$section]['hover'] ?? [];
            } else {
                // شکل قدیمی/تخت (قبل از پشتیبانی نرمال/هاور) — کل بخش
                // همون state «عادی» حساب می‌شه، نه گم/نادیده گرفته می‌شه.
                $data[$section] = ['normal' => $data[$section], 'hover' => []];
            }
        }
        return $data;
    }

    function bs_global_style_css(array $data, string $selector = 'body'): string
    {
        $data = bs_normalize_style_data($data);

        $readSize = function (?array $raw, string $fallbackUnit = 'px') {
            if (!is_array($raw)) return null;
            $value = $raw['value'] ?? '';
            if ($value === '' || $value === null) return null;
            $unit = $raw['unit'] ?? '';
            return $value . ($unit !== '' ? $unit : $fallbackUnit);
        };

        // یک بخش (typography/background/...) رو برای یک breakpoint خاص
        // می‌خونه — دسکتاپ مستقیم از کلید اصلی، تبلت/موبایل با fallback
        // به مقدار دسکتاپ وقتی خودِ آن breakpoint هیچ override ای نداره
        // (عیناً منطق getResponsiveField در pagebuilder.js).
        $bp = function (array $section, string $field, string $suffix) {
            if ($suffix === '') return $section[$field] ?? null;
            $key = $field . '_' . $suffix;
            return array_key_exists($key, $section) && $section[$key] !== null && $section[$key] !== ''
                ? $section[$key]
                : ($section[$field] ?? null);
        };

        $buildDeclsForState = function (string $state, string $suffix) use ($data, $readSize, $bp) {
            $decls = [];

            $typo = $data['typography'][$state] ?? [];
            if ($typo) {
                $color = $bp($typo, 'color', $suffix);
                if ($color) $decls[] = 'color:' . $color;
                $fontFamily = $bp($typo, 'fontFamily', $suffix);
                if ($fontFamily) $decls[] = "font-family:'" . $fontFamily . "',Vazirmatn,sans-serif";
                $fontWeight = $bp($typo, 'fontWeight', $suffix);
                if ($fontWeight !== null && $fontWeight !== '') $decls[] = 'font-weight:' . $fontWeight;
                $fontStyle = $bp($typo, 'fontStyle', $suffix);
                if ($fontStyle) $decls[] = 'font-style:' . $fontStyle;
                $textTransform = $bp($typo, 'textTransform', $suffix);
                if ($textTransform) $decls[] = 'text-transform:' . $textTransform;
                $align = $bp($typo, 'align', $suffix);
                if ($align) $decls[] = 'text-align:' . $align;
                $fontSize = $readSize($bp($typo, 'fontSize', $suffix));
                if ($fontSize !== null) $decls[] = 'font-size:' . $fontSize;
                $lineHeight = $readSize($bp($typo, 'lineHeight', $suffix));
                if ($lineHeight !== null) $decls[] = 'line-height:' . $lineHeight;
                $letterSpacing = $readSize($bp($typo, 'letterSpacing', $suffix));
                if ($letterSpacing !== null) $decls[] = 'letter-spacing:' . $letterSpacing;
            }

            $bg = $data['background'][$state] ?? [];
            if ($bg) {
                $image = $bp($bg, 'image', $suffix);
                $gradient = $bp($bg, 'gradient', $suffix);
                $stops = is_array($gradient) ? array_values(array_filter($gradient['stops'] ?? [], fn ($s) => !empty($s['color']))) : [];
                $layers = [];
                if (count($stops) === 1) {
                    $decls[] = 'background-color:' . $stops[0]['color'];
                } elseif (count($stops) >= 2) {
                    $angle = $gradient['angle'] ?? 90;
                    $stopsCss = implode(', ', array_map(fn ($s) => $s['color'] . ' ' . ($s['position'] ?? 0) . '%', $stops));
                    $layers[] = "linear-gradient({$angle}deg, {$stopsCss})";
                }
                if ($image) $layers[] = "url('" . $image . "')";
                if ($layers) $decls[] = 'background-image:' . implode(', ', $layers);
                $size = $bp($bg, 'size', $suffix);
                if ($size) $decls[] = 'background-size:' . $size;
                $mode = $bp($bg, 'mode', $suffix);
                if ($mode) $decls[] = 'background-attachment:' . $mode;
                $position = $bp($bg, 'position', $suffix);
                if ($position) $decls[] = 'background-position:' . $position;
                $repeat = $bp($bg, 'repeat', $suffix);
                if ($repeat) $decls[] = 'background-repeat:' . $repeat;
            }

            $sizes = $data['sizes'][$state] ?? [];
            if ($sizes) {
                $width = $readSize($bp($sizes, 'width', $suffix));
                if ($width !== null) $decls[] = 'width:' . $width;
                $height = $readSize($bp($sizes, 'height', $suffix));
                if ($height !== null) $decls[] = 'height:' . $height;
            }

            $spacing = $data['spacing'][$state] ?? [];
            foreach (['padding', 'margin'] as $spKey) {
                $box = $bp($spacing, $spKey, $suffix);
                if (!is_array($box)) continue;
                $unit = $box['unit'] ?? 'px';
                $sides = [];
                foreach (['top', 'right', 'bottom', 'left'] as $side) {
                    $sides[$side] = ($box[$side] ?? '') !== '' ? $box[$side] . $unit : null;
                }
                foreach ($sides as $side => $val) {
                    if ($val !== null) $decls[] = "{$spKey}-{$side}:{$val}";
                }
            }

            $border = $data['border'][$state] ?? [];
            if ($border) {
                $type = $bp($border, 'type', $suffix);
                if ($type && $type !== 'none') {
                    $decls[] = 'border-style:' . $type;
                    $color = $bp($border, 'color', $suffix);
                    $decls[] = 'border-color:' . ($color ?: '#e5e7eb');
                    $width = $readSize($bp($border, 'width', $suffix));
                    $decls[] = 'border-width:' . ($width ?? '1px');
                } elseif ($type === 'none') {
                    $decls[] = 'border-style:none';
                }
                $radius = $readSize($bp($border, 'radius', $suffix));
                if ($radius !== null) $decls[] = 'border-radius:' . $radius;
            }

            $shadow = $data['shadow'][$state] ?? [];
            if ($shadow) {
                $color = $bp($shadow, 'color', $suffix);
                $xv = $bp($shadow, 'x', $suffix);
                $yv = $bp($shadow, 'y', $suffix);
                $blurv = $bp($shadow, 'blur', $suffix);
                $spreadv = $bp($shadow, 'spread', $suffix);
                $hasAny = $color || ($xv !== '' && $xv !== null) || ($yv !== '' && $yv !== null)
                    || ($blurv !== '' && $blurv !== null) || ($spreadv !== '' && $spreadv !== null);
                if ($hasAny) {
                    $inset = $bp($shadow, 'inset', $suffix) ? 'inset ' : '';
                    $x = ($xv === '' || $xv === null) ? 0 : $xv;
                    $y = ($yv === '' || $yv === null) ? 0 : $yv;
                    $blur = ($blurv === '' || $blurv === null) ? 0 : $blurv;
                    $spread = ($spreadv === '' || $spreadv === null) ? 0 : $spreadv;
                    $decls[] = "box-shadow:{$inset}{$x}px {$y}px {$blur}px {$spread}px " . ($color ?: 'rgba(0,0,0,0.1)');
                }
            }

            // «نمایش و موقعیت» — فقط برای هدف‌هایی که این بخش رو در UI
            // نشون می‌دن (دکمه‌ها/تصاویر) مقدار واقعی داره؛ برای «کل سایت»
            // همیشه خالی می‌مونه، پس چیزی تولید نمی‌شه.
            $display = $data['display'][$state] ?? [];
            if ($display) {
                $position = $bp($display, 'position', $suffix);
                if ($position) $decls[] = 'position:' . $position;
                $displayVal = $bp($display, 'display', $suffix);
                if ($displayVal) $decls[] = 'display:' . $displayVal;
                $float = $bp($display, 'float', $suffix);
                if ($float) $decls[] = 'float:' . $float;
                $zIndex = $bp($display, 'zIndex', $suffix);
                if ($zIndex !== null && $zIndex !== '') $decls[] = 'z-index:' . $zIndex;
                $opacity = $bp($display, 'opacity', $suffix);
                if ($opacity !== null && $opacity !== '') $decls[] = 'opacity:' . $opacity;
                $rotate = $bp($display, 'rotate', $suffix);
                if ($rotate !== null && $rotate !== '') $decls[] = 'transform:rotate(' . $rotate . 'deg)';
            }

            return $decls;
        };

        // یک state (عادی/هاور) رو برای هر ۳ breakpoint می‌سازه؛ حالت هاور
        // با !important روی هر declaration (طبق کانوانسیون هاور همین
        // پروژه)، حالت عادی بدون — همون‌طور که در docblock بالا توضیح
        // داده شد.
        $renderState = function (string $state, string $pseudo, bool $important) use ($buildDeclsForState, $selector) {
            $wrap = fn (array $decls) => implode(';', $important
                ? array_map(fn ($d) => $d . ' !important', $decls)
                : $decls);
            // برای سلکتورهای چندتکه‌ی جدا با کاما (مثل «input, textarea,
            // select») pseudo باید روی **هر تکه** جدا اضافه بشه، نه فقط
            // انتهای کل رشته — وگرنه `input, textarea, select:hover`
            // یعنی «input یا textarea یا select:hover»، نه «هرکدوم روی
            // هاور»؛ یک باگ واقعی که با تست end-to-end پیدا شد.
            $targetSelector = $pseudo === ''
                ? $selector
                : implode(', ', array_map(fn ($s) => $s . $pseudo, bs_split_selector_list($selector)));

            $css = '';
            $desktopDecls = $buildDeclsForState($state, '');
            if ($desktopDecls) {
                $css .= $targetSelector . '{' . $wrap($desktopDecls) . "}\n";
            }
            // 🐛 (تصمیم کاربر ۲۰۲۶-۱۰-۱۷) قبلاً تبلت/موبایل همیشه کل declarationها رو دوباره می‌نوشتن (fallback به دسکتاپ)
            // ⇒ هر کاشی با مقدار یکسان سه بار همون CSS. حالا فقط خاصیتی که با مقدارِ از قبل مؤثر در همون عرض فرق داره:
            // تبلت در برابر دسکتاپ، موبایل در برابر دسکتاپ+تبلت (هر دو rule زیر ۷۶۷px هم اعمال می‌شن). نتیجه‌ی آبشار CSS در
            // هر سه عرض دقیقاً همون قبلیه.
            $propsOf = function (array $decls): ?array {
                $map = [];
                foreach ($decls as $d) {
                    $prop = (string) strstr($d, ':', true);
                    if (isset($map[$prop])) {
                        return null; // خاصیت تکراری در یک لیست ⇒ بدون حذف (همون خروجی قبلی، امن)
                    }
                    $map[$prop] = $d;
                }
                return $map;
            };
            $newOnly = function (array $decls, ?array $effective) use ($propsOf): array {
                $own = $propsOf($decls);
                if ($own === null || $effective === null) {
                    return $decls;
                }
                return array_values(array_filter($own, fn ($d, $prop) => ($effective[$prop] ?? null) !== $d, ARRAY_FILTER_USE_BOTH));
            };
            $deskMap = $propsOf($desktopDecls);
            $tabletAll = $buildDeclsForState($state, 'tablet');
            $tabletDecls = $newOnly($tabletAll, $deskMap);
            if ($tabletDecls) {
                $css .= '@media (max-width:1024px){' . $targetSelector . '{' . $wrap($tabletDecls) . "}}\n";
            }
            $tabletMap = $propsOf($tabletDecls);
            $mobileDecls = $newOnly($buildDeclsForState($state, 'mobile'), $deskMap === null || $tabletMap === null ? null : array_merge($deskMap, $tabletMap));
            if ($mobileDecls) {
                $css .= '@media (max-width:767px){' . $targetSelector . '{' . $wrap($mobileDecls) . "}}\n";
            }
            return $css;
        };

        $css = '';
        $css .= $renderState('normal', '', false);
        $css .= $renderState('hover', ':hover', true);

        $customCss = trim((string) ($data['customCss'] ?? ''));
        if ($customCss !== '') {
            $css .= $customCss . "\n";
        }

        return $css;
    }
}

if (! function_exists('bs_menu_location_for')) {
    /**
     * نگاشت گزینه‌ی «منو»ی المان نوار سربرگ به مکان (location) منوهای سیستم.
     * آینه‌ی JS: BSC_MENUS در layouts/app.blade.php (کلیدها همین مکان‌ها).
     */
    function bs_menu_location_for(string $choice): string
    {
        return match (true) {
            $choice === 'second' => 'second_menu',
            $choice === 'single-page' => 'single_page_menu',
            $choice === 'footer' => 'footer',
            $choice === 'mobile' => 'mobile_menu',
            str_starts_with($choice, 'custom-') => 'custom_menu_' . substr($choice, 7),
            default => 'main_menu',
        };
    }
}

if (! function_exists('bs_render_topbar_element')) {
    /**
     * رندر واقعی یک آیتم «المان» نوار سربرگ/پاورقی (همه‌ی ۶ ناحیه‌ی سربرگ/پاورقی از همین تابع).
     * انواع پیاده‌شده: لوگو، لوگوی جایگزین، منو، جستجو، دکمه، شبکه‌های اجتماعی، فروشگاه (سبد خرید).
     * بقیه‌ی انواع هنوز رندر نمی‌شوند (خالی). آینه‌ی JS: bscRenderTopbarElement در layouts/app.blade.php —
     * هر دو باید هم‌زمان تغییر کنند.
     *
     * @param array<string,mixed> $item
     */
    function bs_render_topbar_element(array $item, ?string $logoUrl, ?string $logoAltUrl, string $siteName, string $zonePrefix = 'topbar'): string
    {
        $type = $item['type'] ?? '';
        if (! in_array($type, ['logo', 'logo-alt', 'menu', 'search', 'button', 'social', 'shop-cart', 'image', 'divider', 'login-popup', 'icon-text', 'icon-subtitle', 'shop-wishlist', 'shop-compare', 'dropdown-content', 'offcanvas-sidebar', 'custom-template', 'custom-shortcode', 'logged-in-avatar', 'language-switcher'], true)) {
            return '';
        }

        // «قابلیت نمایش»
        $visibility = $item['visibility'] ?? 'default';
        if ($visibility === 'logged-in' && ! auth()->check()) {
            return '';
        }
        if ($visibility === 'logged-out' && auth()->check()) {
            return '';
        }

        $gap = $item['gap'] ?? [];
        $gapUnit = $gap['unit'] ?? 'px';
        $gapStyle = '';
        foreach (['top', 'right', 'bottom', 'left'] as $side) {
            if (($gap[$side] ?? '') !== '') {
                $gapStyle .= 'margin-' . $side . ':' . $gap[$side] . $gapUnit . ';';
            }
        }
        $wrap = fn (string $cls, string $inner): string => '<div class="bsc-topbar-el ' . $cls . '" style="' . e($gapStyle) . '">' . $inner . '</div>';

        if ($type === 'logo-alt' && ! $logoAltUrl) {
            // «لوگوی جایگزین» (تصمیم صریح کاربر، ۲۰۲۶-۱۰-۱۶): تا تصویری آپلود نشه هیچ اثری نداره — نه نام سایت، نه شعار؛
            // فقط مدیر سایت یک راهنما می‌بینه (App\Support\HeaderLogo::showAltHint). آینه‌ی JS: bscRenderTopbarElement()
            return \App\Support\HeaderLogo::showAltHint()
                ? $wrap('bsc-topbar-el-logo-alt', '<span class="bsc-topbar-el-logo-alt-text">' . e(\App\Support\HeaderLogo::ALT_HINT) . '</span>')
                : '';
        }
        if ($type === 'logo' || $type === 'logo-alt') {
            $sizeValue = $item['size']['value'] ?? '';
            $sizeStyle = $sizeValue !== '' ? 'height:' . $sizeValue . 'px;' : '';
            $slogan = trim((string) ($item['slogan'] ?? ''));
            $isAlt      = $type === 'logo-alt';
            $imageUrl   = $isAlt ? $logoAltUrl : $logoUrl;
            $wrapClass  = $isAlt ? 'bsc-topbar-el-logo-alt' : 'bsc-topbar-el-logo';
            $textClass  = $isAlt ? 'bsc-topbar-el-logo-alt-text' : 'bsc-topbar-el-logo-text';
            $sloganClass = $isAlt ? 'bsc-topbar-logo-alt-slogan' : 'bsc-topbar-logo-slogan';
            $inner = $imageUrl
                ? '<img src="' . e($imageUrl) . '" style="' . e($sizeStyle) . '" alt="' . e($siteName) . '">'
                : '<span class="' . $textClass . '">' . e($siteName) . '</span>';
            // «شعار لوگو» — منبع واحد رندر + تأخیر «متن راهنمای لوگو»؛ آینه‌ی JS: bsLogoSloganHtml()
            $inner .= \App\Support\LogoSlogan::render($slogan, $sloganClass);
            return $wrap($wrapClass, $inner);
        }

        if ($type === 'menu') {
            $items = app(\App\Services\MenuService::class)->getByLocation(bs_menu_location_for((string) ($item['menu'] ?? '')));
            if (empty($items)) {
                $items = app(\App\Services\MenuService::class)->defaultMainMenu();
            }
            // «جداکننده منو»/«شاخص»/«شاخص داخلی» با متن/آیکون دلخواه پاپ‌آپ ID همین نوار (bs_bar_menu_extras)؛
            // آینه‌ی JS: bscApplyBarMenuExtras() در layouts/app.blade.php قالب (همون ساختار روی DOM)
            $x = bs_bar_menu_extras($zonePrefix);
            $ind = $x['indicator'] !== '' ? '<span class="bs-menu-ind">' . $x['indicator'] . '</span>' : '';
            $html = '<ul class="bsc-el-menu navbar-nav flex-row flex-wrap gap-3 mb-0' . ($ind !== '' ? ' bsc-ind-custom' : '') . ($x['inner'] !== '' ? ' bsc-inner-ind-custom' : '') . '">';
            $first = true;
            foreach ($items as $m) {
                if (! $first && $x['divider'] !== '') {
                    $html .= '<li class="bsc-el-menu-sep" aria-hidden="true">' . $x['divider'] . '</li>';
                }
                $first = false;
                $url = e($m['url'] ?? '#');
                if (\App\Support\MegaMenu::isMega($m)) {
                    // «مگامنو» — منبع واحد رندر؛ آینه‌ی JS: bsMegaRenderItem()
                    $mega = \App\Support\MegaMenu::renderNavItem($m);
                    $html .= $ind !== '' ? (string) preg_replace('~</a>~', $ind . '</a>', $mega, 1) : $mega;
                } elseif (! empty($m['children'])) {
                    $html .= '<li class="nav-item dropdown"><a href="' . $url . '"' . bs_menu_link_attrs($m, 'nav-link dropdown-toggle') . ' role="button" data-bs-toggle="dropdown" aria-expanded="false">' . bs_menu_label_html($m) . $ind . '</a><ul class="dropdown-menu">';
                    foreach ($m['children'] as $c) {
                        $html .= bs_bar_menu_child_html(is_array($c) ? $c : [], $x['inner']);
                    }
                    $html .= '</ul></li>';
                } else {
                    // «شکل» — آیتم صفحه‌ی فعلی aria-current می‌گیره (شکلش مثل هاور دیده می‌شه)
                    $html .= '<li class="nav-item"><a href="' . $url . '"' . bs_menu_link_attrs($m, 'nav-link') . (bs_menu_is_current($m['url'] ?? null) ? ' aria-current="page"' : '') . '>' . bs_menu_label_html($m) . '</a></li>';
                }
            }
            return $wrap('bsc-el-menu-wrap', $html . '</ul>');
        }

        if ($type === 'search') {
            $icon = trim((string) ($item['searchIcon'] ?? '')) ?: 'fa-solid fa-magnifying-glass';
            $size = $item['iconSize']['value'] ?? '';
            // «فرم جستجوی سربرگ» — منبع واحد؛ آینه‌ی JS: bsHeaderSearchDeferred()
            $form = \App\Support\HeaderSearchForm::elementForm($item);
            $st = $item['searchType'] ?? 'dropdown';
            if ($st === 'form-1' || $st === 'form-2') {
                return $wrap('bsc-el-search', $form);
            }
            $trend = \App\Support\HeaderSearchForm::trending($item);
            $iconHtml = '<i class="' . e($icon) . '"' . ($size !== '' ? ' style="font-size:' . e((string) $size) . 'px"' : '') . '></i>';
            if ($st === 'fullscreen') {
                // «تمام صفحه» — قبلاً مثل «آبشاری» رندر می‌شد؛ حالا مودال تمام‌صفحه‌ی بوت‌استرپ
                $mid = 'bscSearchFull-' . preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($item['id'] ?? 'x'));
                return $wrap('bsc-el-search', '<button type="button" class="btn btn-link p-0 bsc-el-search-icon" data-bs-toggle="modal" data-bs-target="#' . $mid . '">' . $iconHtml . '</button>'
                    . '<div class="modal fade bsc-el-search-full" id="' . $mid . '" tabindex="-1" aria-label="جستجو" aria-hidden="true"><div class="modal-dialog modal-fullscreen"><div class="modal-content">'
                    . '<div class="modal-header border-0"><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="بستن"></button></div>'
                    . '<div class="modal-body d-flex align-items-center justify-content-center"><div class="bsc-el-search-full-inner w-100">' . \App\Support\HeaderSearchForm::hidden($form . $trend) . '</div></div>'
                    . '</div></div></div>');
            }
            $btn = '<button type="button" class="btn btn-link p-0 bsc-el-search-icon" data-bs-toggle="dropdown" aria-expanded="false">' . $iconHtml . '</button>';
            return $wrap('bsc-el-search', '<div class="dropdown">' . $btn . '<div class="dropdown-menu p-2" style="min-width:240px">' . \App\Support\HeaderSearchForm::hidden($form . $trend) . '</div></div>');
        }

        if ($type === 'button') {
            $text = trim((string) ($item['buttonText'] ?? '')) ?: 'دکمه';
            $icon = trim((string) ($item['buttonIcon'] ?? ''));
            $iconHtml = $icon !== '' ? '<i class="' . e($icon) . ' bsc-el-button-icon"></i>' : '';
            $after = ($item['iconPosition'] ?? 'before') === 'after';
            $link = trim((string) ($item['link'] ?? '')) ?: '#';
            $tab = ! empty($item['linkNewTab']) ? ' target="_blank" rel="noopener"' : '';
            return $wrap('bsc-el-button-wrap', '<a href="' . e($link) . '"' . $tab . ' class="btn btn-primary btn-sm bsc-el-button d-inline-flex align-items-center gap-1">' . ($after ? '' : $iconHtml) . '<span>' . e($text) . '</span>' . ($after ? $iconHtml : '') . '</a>');
        }

        if ($type === 'social') {
            $nets = \App\Support\HeaderSocial::networks();
            $links = '';
            foreach (is_array($nets) ? $nets : [] as $n) {
                $inner = (($n['type'] ?? 'icon') === 'image' && ! empty($n['image']))
                    ? '<img src="' . e($n['image']) . '" alt="" style="height:1.2em">'
                    : '<i class="' . e($n['icon'] ?? 'fa-brands fa-facebook-f') . '"></i>';
                // 🐛 بدون «لینک» ⇒ آیکون نمایش داده می‌شه ولی کلیکش هیچ رفتاری نداره (بدون href/target — تصمیم کاربر؛
                // قبلاً href="#" target=_blank یک تب تکراری از همین صفحه باز می‌کرد)
                $nLink = (string) ($n['link'] ?? '');
                // دسترس‌پذیری (۲۰۲۶-۱۱-۱۵): aria-label از قبل بود ولی **فقط** وقتی ادمین
                // «متن راهنما» را پر کرده بود؛ با راهنمای خالی، پیوند آیکونی هیچ نامی
                // نداشت. حالا نام از کلاس آیکون استنتاج می‌شود (SocialLabels::forIcon)
                // تا هیچ حالتی بی‌نام نماند.
                $nAria = trim((string) ($n['title'] ?? '')) !== ''
                    ? (string) $n['title']
                    : \App\Support\SocialLabels::forIcon($n['icon'] ?? '');
                $links .= '<a' . ($nLink !== '' ? ' href="' . e($nLink) . '" target="_blank" rel="noopener"' : '') . ' class="bsc-el-social-link" title="' . e($n['title'] ?? '') . '" aria-label="' . e($nAria) . '">' . $inner . '</a>';
            }
            $col = ! empty($item['socialColumnar']) ? ' flex-column' : '';
            $box = '<div class="bsc-el-social d-flex gap-2' . $col . '">' . $links . '</div>';
            // 'popup' (گزینه‌ی حذف‌شده‌ی پنل، ۲۰۲۶-۱۰-۱۶) برای داده‌ی قدیمی همچنان مثل «آبشاری» رندر می‌شه
            if (in_array($item['socialType'] ?? 'static', ['dropdown', 'popup'], true)) {
                // دکمه‌ی بازکننده هم فقط یک آیکون داشت ⇒ بی‌نام برای صفحه‌خوان (۲۰۲۶-۱۱-۱۵)
                $box = '<div class="dropdown"><button type="button" class="btn btn-link p-0" data-bs-toggle="dropdown" aria-expanded="false" aria-label="شبکه‌های اجتماعی"><i class="fa-solid fa-share-nodes" aria-hidden="true"></i></button><div class="dropdown-menu p-2">' . $box . '</div></div>';
            }
            return $wrap('bsc-el-social-wrap', $box);
        }

        $link = trim((string) ($item['link'] ?? ''));
        $tab = ! empty($item['linkNewTab']) ? ' target="_blank" rel="noopener"' : '';
        $ic = fn (string $c): string => $c !== '' ? '<i class="' . e($c) . '"></i>' : '';
        $pageHtml = function (string $sel): string {
            if (! str_starts_with($sel, 'page:')) {
                return '';
            }
            return \App\Support\PatternPage::html((int) substr($sel, 5)); // برگه‌ی ساده یا آرت‌منتوری
        };

        if ($type === 'image') {
            $img = trim((string) ($item['image'] ?? ''));
            if ($img === '') {
                return '';
            }
            $h = $item['imageSize']['value'] ?? '';
            $tag = '<img src="' . e($img) . '" alt="" class="bsc-el-image"' . ($h !== '' ? ' style="height:' . e((string) $h) . 'px"' : '') . '>';
            return $wrap('bsc-el-image-wrap', $link !== '' ? '<a href="' . e($link) . '"' . $tab . '>' . $tag . '</a>' : $tag);
        }
        if ($type === 'divider') {
            $dt = $item['dividerType'] ?? 'default';
            return $wrap('bsc-el-divider-wrap', '<span class="bsc-el-divider bsc-div-' . e($dt) . '">' . ($dt === 'slash' ? '/' : '') . '</span>');
        }
        if ($type === 'icon-text' || $type === 'icon-subtitle') {
            $sub = $type === 'icon-subtitle';
            $icon = trim((string) ($item[$sub ? 'iconSubtitleIcon' : 'iconTextIcon'] ?? ''));
            $title = trim((string) ($item[$sub ? 'iconSubtitleTitle' : 'iconTextTitle'] ?? ''));
            $subtitle = $sub ? trim((string) ($item['iconSubtitleSubtitle'] ?? '')) : '';
            if ($icon === '' && $title === '' && $subtitle === '') {
                return '';
            }
            $body = '<span class="bsc-el-it-icon">' . $ic($icon) . '</span><span class="d-flex flex-column"><span class="bsc-el-it-title">' . e($title) . '</span>' . ($subtitle !== '' ? '<small class="bsc-el-it-sub">' . e($subtitle) . '</small>' : '') . '</span>';
            return $wrap('bsc-el-icontext-wrap', '<a href="' . e($link !== '' ? $link : '#') . '"' . $tab . ' class="bsc-el-icontext d-inline-flex align-items-center gap-2 text-decoration-none text-reset">' . $body . '</a>');
        }
        if ($type === 'custom-shortcode') {
            $code = (string) ($item['customShortcodeCode'] ?? '');
            return $code === '' ? '' : $wrap('bsc-el-shortcode', $code);
        }
        if ($type === 'custom-template' || $type === 'dropdown-content') {
            $isDd = $type === 'dropdown-content';
            $sel = (string) ($item[$isDd ? 'dropdownContentSelect' : 'customTemplateSelect'] ?? 'default');
            $content = $pageHtml($sel);
            if ($content === '') {
                return '';
            }
            if ($isDd) {
                $icon = trim((string) ($item['dropdownContentIcon'] ?? '')) ?: 'fa-solid fa-chevron-down';
                return $wrap('bsc-el-dd', '<div class="dropdown"><button type="button" class="btn btn-link p-0 bsc-el-dd-icon" data-bs-toggle="dropdown" aria-expanded="false"><i class="' . e($icon) . '"></i></button><div class="dropdown-menu p-3" style="min-width:260px">' . \App\Support\HeaderHiddenPanel::content($content) . '</div></div>'); // «پنل مخفی سربرگ» — تأخیر رندر
            }
            $w = $item['customTemplateSize']['value'] ?? '';
            return $wrap('bsc-el-template', '<div' . ($w !== '' ? ' style="width:' . e((string) $w) . 'px"' : '') . '>' . $content . '</div>');
        }
        if ($type === 'offcanvas-sidebar') {
            $icon = trim((string) ($item['offcanvasSidebarIcon'] ?? '')) ?: 'fa-solid fa-bars';
            $right = ($item['offcanvasSidebarPosition'] ?? 'left') === 'right';
            $oid = 'bscOc' . substr(md5((string) ($item['id'] ?? mt_rand())), 0, 8);
            $menu = app(\App\Services\MenuService::class)->getByLocation('main_menu') ?: app(\App\Services\MenuService::class)->defaultMainMenu();
            $ul = '<ul class="list-unstyled">';
            foreach ($menu as $m) {
                $ul .= '<li class="mb-1"><a href="' . e($m['url'] ?? '#') . '" class="d-block py-2 text-decoration-none fw-semibold">' . e($m['label'] ?? '') . '</a></li>';
            }
            $ul .= '</ul>';
            return $wrap('bsc-el-offcanvas', '<button type="button" class="btn btn-link p-0 bsc-el-oc-icon" data-bs-toggle="offcanvas" data-bs-target="#' . $oid . '"><i class="' . e($icon) . '"></i></button><div class="offcanvas ' . ($right ? 'offcanvas-end' : 'offcanvas-start') . '" tabindex="-1" id="' . $oid . '"><div class="offcanvas-header border-bottom"><h5 class="offcanvas-title">منو</h5><button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="بستن"></button></div><div class="offcanvas-body">' . $ul . \App\Support\OffcanvasWidgets::render() . '</div></div>'); // «ابزارک‌های بوم خاموش» — منبع واحد؛ آینه‌ی JS: bsOffcanvasWidgetsHtml()
        }
        if ($type === 'logged-in-avatar') {
            if (! auth()->check()) {
                return '';
            }
            $u = auth()->user();
            $size = (int) ($item['avatarSize']['value'] ?? 40) ?: 40;
            $url = (string) ($u->avatar_url ?? '');
            $inner = $url !== ''
                ? '<img src="' . e($url) . '" alt="" style="width:' . $size . 'px;height:' . $size . 'px;object-fit:cover;border-radius:50%" class="bsc-el-avatar">'
                : '<span class="bsc-el-avatar d-inline-flex align-items-center justify-content-center bg-secondary text-white" style="width:' . $size . 'px;height:' . $size . 'px;border-radius:50%">' . e(mb_substr((string) ($u->name ?? '?'), 0, 1)) . '</span>';
            $href = $link !== '' ? $link : (\Illuminate\Support\Facades\Route::has('shop.account.dashboard') ? route('shop.account.dashboard') : '#');
            return $wrap('bsc-el-avatar-wrap', '<a href="' . e($href) . '"' . $tab . '>' . $inner . '</a>');
        }
        if ($type === 'language-switcher') {
            // ماژول چندزبانگی فعال و بیش از یک زبان ⇒ سوییچر واقعی (فهرست زبان‌ها + لینک ترجمه‌ی
            // همین صفحه). وگرنه عیناً همان نشانِ ثابت قبلی می‌ماند تا سایت‌های موجود تغییری نکنند
            // (قانون ۴.۵: بدون ماژول، سوییچری در کار نیست و نباید فهرست جعلی ساخت).
            if (class_exists(\Modules\Translation\Support\BarSwitcher::class)
                && module_active('translation')
                && \Modules\Translation\Support\BarSwitcher::available()
                && ($langHtml = \Modules\Translation\Support\BarSwitcher::html($item)) !== '') {
                return $wrap('bsc-el-lang', $langHtml);
            }

            $title = trim((string) ($item['languageTitle'] ?? '')) ?: 'فارسی';
            return $wrap('bsc-el-lang', '<span class="bsc-el-lang-current">' . e($title) . '</span>');
        }
        if ($type === 'login-popup') {
            if (auth()->check()) {
                $txt = trim((string) ($item['afterLoginButtonText'] ?? '')) ?: 'حساب کاربری';
                $href = \Illuminate\Support\Facades\Route::has('shop.account.dashboard') ? route('shop.account.dashboard') : url('/');
                return $wrap('bsc-el-login-wrap', '<a href="' . e($href) . '" class="btn btn-outline-primary btn-sm bsc-el-login-btn">' . e($txt) . '</a>');
            }
            $txt = trim((string) ($item['loginButtonText'] ?? '')) ?: 'ورود';
            $icon = trim((string) ($item['loginIcon'] ?? ''));
            $after = ($item['iconPosition'] ?? 'before') === 'after';
            $iconHtml = $icon !== '' ? '<i class="' . e($icon) . '"></i>' : '';
            $mid = 'bscLg' . substr(md5((string) ($item['id'] ?? mt_rand())), 0, 8);
            $w = $item['popupWidth']['value'] ?? '';
            $links = '';
            if (! empty($item['registerEnabled'])) {
                $links .= '<a href="' . e(route('register')) . '" class="small">ثبت‌نام</a> ';
            }
            if (! empty($item['recoveryEnabled'])) {
                $links .= '<a href="' . e(route('password.request')) . '" class="small">فراموشی رمز عبور</a>';
            }
            $form = '<form method="POST" action="' . e(route('login')) . '"><input type="hidden" name="_token" value="' . e(csrf_token()) . '">'
                . '<input type="hidden" name="redirect_to" value="' . e((string) ($item['redirectUrl'] ?? '')) . '">'
                . '<div class="mb-2"><input type="email" name="email" class="form-control" placeholder="ایمیل" required></div>'
                . '<div class="mb-3"><input type="password" name="password" class="form-control" placeholder="رمز عبور" required></div>'
                . '<button type="submit" class="btn btn-primary w-100">' . e($txt) . '</button></form>' . ($links !== '' ? '<div class="mt-2 d-flex justify-content-between">' . $links . '</div>' : '');
            $modal = '<div class="modal fade" id="' . $mid . '" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"' . ($w !== '' ? ' style="max-width:' . e((string) $w) . 'px"' : '') . '><div class="modal-content"><div class="modal-header"><h5 class="modal-title">' . e($txt) . '</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="بستن"></button></div><div class="modal-body">' . $form . '</div></div></div></div>';
            return $wrap('bsc-el-login-wrap', '<button type="button" class="btn btn-outline-primary btn-sm bsc-el-login-btn d-inline-flex align-items-center gap-1" data-bs-toggle="modal" data-bs-target="#' . $mid . '">' . ($after ? '' : $iconHtml) . '<span>' . e($txt) . '</span>' . ($after ? $iconHtml : '') . '</button>' . $modal);
        }
        if ($type === 'shop-wishlist' || $type === 'shop-compare') {
            if (! function_exists('module_active') || ! module_active('shop')) {
                return '';
            }
            $wl = $type === 'shop-wishlist';
            $icon = trim((string) ($item[$wl ? 'shopWishlistIcon' : 'shopCompareIcon'] ?? '')) ?: ($wl ? 'fa-regular fa-heart' : 'fa-solid fa-scale-balanced');
            $title = trim((string) ($item[$wl ? 'shopWishlistTitle' : 'shopCompareTitle'] ?? ''));
            $hint = (string) ($item[$wl ? 'shopWishlistHint' : 'shopCompareHint'] ?? '');
            // 🐛 شمارنده‌ی «مقایسه» قبلاً همیشه ۰ بود (فقط علاقمندی‌ها شمرده می‌شد) ⇒ تعداد لیست مقایسه‌ی نشست
            $cnt = $wl ? 0 : \App\Support\BarMiniCart::compareCount();
            if ($wl && auth()->check()) {
                try {
                    $cnt = (int) \Modules\Shop\Models\Wishlist::where('user_id', auth()->id())->count();
                } catch (\Throwable $e) {
                    $cnt = 0;
                }
            }
            $pos = $item['countPosition'] ?? 'default';
            $badge = $pos === 'disabled' ? '' : '<span class="bsc-el-cart-count badge rounded-pill bg-primary bsc-cnt-' . e($pos) . '" style="' . ($cnt > 0 ? '' : 'display:none') . '">' . $cnt . '</span>';
            $href = $wl ? route('shop.account.wishlist') : route('shop.compare.index');
            $inner = '<i class="' . e($icon) . ' bsc-el-cart-icon"></i>' . ($title !== '' ? '<span class="bsc-el-cart-title">' . e($title) . '</span>' : '') . $badge;
            if (($item[$wl ? 'shopWishlistDisplay' : 'shopCompareDisplay'] ?? 'link') === 'dropdown') {
                // «نمایش: کشویی» — همون موتور مینی‌سبد (App\Support\BarMiniCart)؛ آینه‌ی JS در bscRenderTopbarElement
                $kind = $wl ? 'wishlist' : 'compare';
                return $wrap($wl ? 'bsc-el-wishlist-wrap' : 'bsc-el-compare-wrap', '<div class="dropdown bsc-el-cart-dd"><a href="' . e($href) . '" class="bsc-el-cart position-relative text-decoration-none d-inline-flex align-items-center gap-1" title="' . e($hint) . '" role="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false">' . $inner . '</a><div class="dropdown-menu dropdown-menu-end p-3 bsc-el-cart-dropdown" data-bsc-mini-cart="' . $kind . '">' . \App\Support\BarMiniCart::html($kind) . '</div></div>');
            }
            return $wrap($wl ? 'bsc-el-wishlist-wrap' : 'bsc-el-compare-wrap', '<a href="' . e($href) . '" class="bsc-el-cart position-relative text-decoration-none d-inline-flex align-items-center gap-1" title="' . e($hint) . '">' . $inner . '</a>');
        }

        // shop-cart
        if (! function_exists('module_active') || ! module_active('shop')) {
            return '';
        }
        try {
            $count = (int) app(\Modules\Shop\Services\CartService::class)->count();
        } catch (\Throwable $e) {
            $count = 0;
        }
        $icon = trim((string) ($item['shopCartIcon'] ?? '')) ?: 'fa-solid fa-cart-shopping';
        $title = trim((string) ($item['shopCartTitle'] ?? ''));
        $pos = $item['countPosition'] ?? 'default';
        $badge = $pos === 'disabled' ? '' : '<span data-bs-cart-count class="bsc-el-cart-count badge rounded-pill bg-primary bsc-cnt-' . e($pos) . '" style="' . ($count > 0 ? '' : 'display:none') . '">' . $count . '</span>';
        $inner = '<i class="' . e($icon) . ' bsc-el-cart-icon"></i>' . ($title !== '' ? '<span class="bsc-el-cart-title">' . e($title) . '</span>' : '') . $badge;
        $hint = e((string) ($item['shopCartHint'] ?? ''));
        if (($item['shopCartDisplay'] ?? 'link') === 'dropdown') {
            // «نمایش: کشویی» — مینی‌سبد (App\Support\BarMiniCart)؛ آینه‌ی JS در bscRenderTopbarElement
            return $wrap('bsc-el-cart-wrap', '<div class="dropdown bsc-el-cart-dd"><a href="' . e(route('shop.cart.index')) . '" class="bsc-el-cart position-relative text-decoration-none d-inline-flex align-items-center gap-1" title="' . $hint . '" role="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false">' . $inner . '</a><div class="dropdown-menu dropdown-menu-end p-3 bsc-el-cart-dropdown" data-bsc-mini-cart>' . \App\Support\BarMiniCart::inner() . '</div></div>');
        }
        return $wrap('bsc-el-cart-wrap', '<a href="' . e(route('shop.cart.index')) . '" class="bsc-el-cart position-relative text-decoration-none d-inline-flex align-items-center gap-1" title="' . $hint . '">' . $inner . '</a>');
    }
}

if (! function_exists('bs_menu_label_html')) {
    /**
     * برچسب یک آیتم منو با «آیکون» و «زیرنویس» اختیاریِ خودِ آیتم (ویرایشگر «فهرست‌ها»/ادمین منوها).
     * بدون آیکون/زیرنویس دقیقاً همون e(label) قبلی (خروجی منوهای فعلی بایت‌به‌بایت یکسان).
     * مصرف: المان «منو» نوارها، منوی اصلی و منوی کشویی موبایل سربرگ، دکمه‌ی مگامنو.
     * آینه‌ی JS: bscMenuLabelHtml() در layouts/app.blade.php قالب.
     *
     * @param  array<string, mixed>  $m
     */
    function bs_menu_label_html(array $m): string
    {
        $label = e((string) ($m['label'] ?? ''));
        $icon = trim((string) ($m['icon'] ?? ''));
        $sub = trim((string) ($m['subtitle'] ?? ''));
        $html = $icon !== '' ? '<i class="' . e($icon) . ' bs-menu-icon" aria-hidden="true"></i>' : '';

        return $html . ($sub !== '' ? '<span class="bs-menu-label">' . $label . '<small class="bs-menu-sub">' . e($sub) . '</small></span>' : $label);
    }
}

if (! function_exists('bs_menu_link_attrs')) {
    /**
     * attributeهای <a> یک آیتم منو: کلاس پایه + «کلاس CSS» دلخواه آیتم
     * (ادغام‌شده)، «هدف پیوند: تب جدید» (target/rel)، «صفت عنوان» دلخواه —
     * نقطه‌ی واحد برای همه‌ی رندررهای منو (نوار اصلی/موبایل سربرگ، مگامنو،
     * المان «منو» نوارهای سربرگ/پاورقی). همیشه بعد از href درج می‌شود (نه
     * قبلش) — بدون هیچ‌کدوم از سه فیلد دلخواه، خروجی دقیقاً class="$baseClass"
     * (بدون target/title). آینه‌ی JS: bscMenuLinkAttrs() در layouts/app.blade.php قالب.
     *
     * @param  array<string, mixed>  $m
     */
    function bs_menu_link_attrs(array $m, string $baseClass = ''): string
    {
        $custom = trim((string) ($m['css_class'] ?? ''));
        $class = trim($baseClass . ($custom !== '' ? ' ' . $custom : ''));
        $html = $class !== '' ? ' class="' . e($class) . '"' : '';

        if (($m['target'] ?? '_self') === '_blank') {
            $html .= ' target="_blank" rel="noopener noreferrer"';
        }

        $title = trim((string) ($m['title_attr'] ?? ''));
        if ($title !== '') {
            $html .= ' title="' . e($title) . '"';
        }

        return $html;
    }
}

if (! function_exists('bs_bar_menu_extras')) {
    /**
     * متن/آیکون دلخواه «پاپ‌آپ ID» کاشی‌های «جداکننده منو»/«شاخص»/«شاخص داخلی» یک نوار (customText/customIcon
     * ذخیره‌شده در همون کلید GSE)؛ HTML امن هر کدوم یا '' (پیش‌فرض: بدون جداکننده، فلش پیش‌فرض بوت‌استرپ).
     *
     * @return array{divider: string, indicator: string, inner: string}
     */
    function bs_bar_menu_extras(string $zonePrefix): array
    {
        $out = [];
        foreach (['divider' => 'divider', 'indicator' => 'indicator', 'inner' => 'inner_indicator'] as $k => $suffix) {
            $d = json_decode((string) \App\Models\Setting::get('bootstrap_theme_' . $zonePrefix . '_menu_' . $suffix . '_style', ''), true);
            $icon = is_array($d) ? trim((string) ($d['customIcon'] ?? '')) : '';
            $text = is_array($d) ? trim((string) ($d['customText'] ?? '')) : '';
            $out[$k] = ($icon !== '' ? '<i class="' . e($icon) . '" aria-hidden="true"></i>' : '') . e($text);
        }

        return $out;
    }
}

if (! function_exists('bs_menu_is_current')) {
    /**
     * آیا آدرس آیتم منو همون صفحه‌ی فعلیه (مسیر، بدون دامنه/کوئری) — برای «شکل» آیتم فعال (aria-current).
     */
    function bs_menu_is_current(?string $url): bool
    {
        if ($url === null || $url === '' || $url === '#') {
            return false;
        }
        $host = parse_url($url, PHP_URL_HOST);
        if ($host !== null && $host !== request()->getHost()) {
            return false;
        }

        return trim((string) parse_url($url, PHP_URL_PATH), '/') === trim(request()->getPathInfo(), '/');
    }
}

if (! function_exists('bs_bar_menu_child_html')) {
    /**
     * یک آیتم زیرمنوی المان «منو» نوارها. آیتمی که خودش زیرمنو داره «سطح سوم» رو به‌صورت منوی کناری
     * (.bsc-el-level3، باز با هاور/فوکوس) با «شاخص داخلی» (.bsc-el-sub-toggle) می‌سازه؛ آیتم ساده عیناً همون
     * خروجی قبلی. آینه‌ی JS: bscBarMenuChildHtml() در layouts/app.blade.php قالب.
     *
     * @param  array<string, mixed>  $c
     */
    function bs_bar_menu_child_html(array $c, string $innerInd = ''): string
    {
        $link = '<a href="' . e($c['url'] ?? '#') . '"' . bs_menu_link_attrs($c, 'dropdown-item') . '>' . bs_menu_label_html($c) . '</a>';
        if (empty($c['children']) || ! is_array($c['children'])) {
            return '<li>' . $link . '</li>';
        }
        $html = '<li class="bsc-el-sub"><a href="' . e($c['url'] ?? '#') . '"' . bs_menu_link_attrs($c, 'dropdown-item dropdown-toggle bsc-el-sub-toggle') . '>' . bs_menu_label_html($c) . ($innerInd !== '' ? '<span class="bs-menu-ind">' . $innerInd . '</span>' : '') . '</a><ul class="dropdown-menu bsc-el-level3">';
        foreach ($c['children'] as $g) {
            $gArr = is_array($g) ? $g : [];
            $html .= '<li><a href="' . e($gArr['url'] ?? '#') . '"' . bs_menu_link_attrs($gArr, 'dropdown-item') . '>' . bs_menu_label_html($gArr) . '</a></li>';
        }

        return $html . '</ul></li>';
    }
}

if (! function_exists('bs_render_bar')) {
    /**
     * نوار المان‌ها (سه ناحیه‌ی چپ/وسط/راست) برای «سربرگ (اصلی/نوار پائین)» و «پاورقی (بالا/پائین)».
     * وقتی هر سه ناحیه خالی باشد رشته‌ی خالی برمی‌گرداند. آینه‌ی JS: bscRenderBar در layouts/app.blade.php.
     *
     * @param string $settingBase مثل header_main / header_bottom / footer_top / footer_bottom
     * @param string $zonePrefix  پیشوند کلاس ناحیه‌ها (main / bottombar / foottop / footbtm)
     * @param bool   $deferZones  محتوای هر ناحیه داخل <template class="bs-fb-tpl"> — فقط
     *                            از App\Support\FooterBars («سرعت و عملکرد ‹ نوارهای بالا و پایین پاورقی»)
     */
    function bs_render_bar(string $settingBase, string $zonePrefix, bool $deferZones = false): string
    {
        // «سربرگ ‹ لوگو» — منبع واحد آدرس لوگوها (قبلاً کپی همین منطق این‌جا بود)
        $logoUrl = \App\Support\HeaderLogo::url();
        $logoAltUrl = \App\Support\HeaderLogo::altUrl();
        $zones = [];
        $any = false;
        foreach (['left', 'center', 'right'] as $z) {
            $items = json_decode((string) \App\Models\Setting::get('bootstrap_theme_' . $settingBase . '_' . $z, '[]'), true);
            $items = is_array($items) ? $items : [];
            $any = $any || $items !== [];
            $html = '';
            foreach ($items as $it) {
                // 🐛 قبلاً site_name() بود — ولی نوار بالا (header.blade.php) و پیش‌نمایش زنده
                // (BSC_SITE_NAME) از bs_site_title() (عنوان «هویت سایت»، وگرنه site_name()) استفاده
                // می‌کنن؛ لوگوی متنی بقیه‌ی نوارها روی سایت با پیش‌نمایش فرق داشت.
                $html .= bs_render_topbar_element(is_array($it) ? $it : [], $logoUrl, $logoAltUrl, bs_site_title(), $zonePrefix);
            }
            $zones[$z] = $html;
        }
        if (! $any) {
            return '';
        }
        $out = '<div class="bsc-topbar bsc-bar bsc-bar-' . e($zonePrefix) . '" data-bsc-bar="' . e($zonePrefix) . '">';
        foreach ($zones as $z => $html) {
            if ($deferZones && $html !== '') {
                $html = '<template class="bs-fb-tpl">' . $html . '</template>';
            }
            $out .= '<div class="bsc-topbar-zone bsc-' . e($zonePrefix) . '-' . $z . '">' . $html . '</div>';
        }
        return $out . '</div>';
    }
}

if (! function_exists('bs_bar_gse_selectors')) {
    /**
     * سلکتور کاشی‌های استایل (GSE) «المان‌ها/طرح سطر/طرح منو» برای هر ۶ نوار سربرگ/پاورقی/موبایل.
     * کلید = {prefix}_{suffix}؛ سلکتور به همان نوار محدود می‌شود تا استایل یک نوار روی نوار دیگر نشت نکند.
     * آینه‌ی JS: از همین تابع به BSC_GSE_SELECTORS تزریق می‌شود (layouts/app.blade.php).
     *
     * @return array<string,string>
     */
    function bs_bar_gse_selectors(): array
    {
        $rel = [
            'el_logo_slogan_style' => ' .bsc-topbar-logo-slogan', 'el_logo_alt_slogan_style' => ' .bsc-topbar-logo-alt-slogan',
            'el_image_style' => ' .bsc-el-image',
            'el_search_icon_style' => ' .bsc-el-search-icon', 'el_search_box_style' => ' .bsc-el-search-box',
            'el_search_input_icon_style' => ' .bsc-el-search-input-icon', 'el_search_input_style' => ' .bsc-el-search-input',
            'el_search_container_style' => ' .bsc-el-search',
            // «انتخاب دسته‌بندی»/«فهرست دسته‌بندی‌ها»/«آیکون پست‌ها» (HeaderSearchForm؛ قبلاً بدون عنصر)
            'el_search_category_select_style' => ' .bsc-el-search-cat', 'el_search_category_list_style' => ' .bsc-el-search-cat option',
            'el_search_post_icon_style' => ' .bsc-el-search-post-icon',
            'el_button_icon_style' => ' .bsc-el-button-icon', 'el_button_box_style' => ' .bsc-el-button',
            'el_divider_style' => ' .bsc-el-divider',
            'el_login_button_style' => ' .bsc-el-login-btn', 'el_login_icon_style' => ' .bsc-el-login-btn i',
            'el_login_container_style' => ' .bsc-el-login-wrap', 'el_login_inner_content_style' => ' .bsc-el-login-wrap .modal-body',
            'el_login_forms_style' => ' .bsc-el-login-wrap .modal-body form', 'el_login_input_style' => ' .bsc-el-login-wrap .modal-body .form-control',
            'el_login_form_title_style' => ' .bsc-el-login-wrap .modal-title', 'el_login_buttons_style' => ' .bsc-el-login-wrap .modal-body .btn',
            'el_login_post_buttons_style' => ' .bsc-el-login-wrap > a.btn', 'el_login_links_style' => ' .bsc-el-login-wrap .modal-body a',
            'el_icon_text_icon_style' => ' .bsc-el-it-icon', 'el_icon_text_title_style' => ' .bsc-el-it-title',
            'el_icon_subtitle_container_style' => ' .bsc-el-icontext', 'el_icon_subtitle_title_style' => ' .bsc-el-it-title',
            'el_icon_subtitle_subtitle_style' => ' .bsc-el-it-sub', 'el_icon_subtitle_icon_style' => ' .bsc-el-it-icon',
            'el_shop_cart_container_style' => ' .bsc-el-cart-wrap .bsc-el-cart', 'el_shop_cart_icon_style' => ' .bsc-el-cart-wrap .bsc-el-cart-icon',
            'el_shop_cart_title_style' => ' .bsc-el-cart-wrap .bsc-el-cart-title', 'el_shop_cart_dropdown_style' => ' .bsc-el-cart-wrap .bsc-el-cart-dropdown', 'el_shop_cart_count_style' => ' .bsc-el-cart-wrap .bsc-el-cart-count',
            'el_shop_wishlist_container_style' => ' .bsc-el-wishlist-wrap .bsc-el-cart', 'el_shop_wishlist_icon_style' => ' .bsc-el-wishlist-wrap .bsc-el-cart-icon',
            'el_shop_wishlist_title_style' => ' .bsc-el-wishlist-wrap .bsc-el-cart-title', 'el_shop_wishlist_dropdown_style' => ' .bsc-el-wishlist-wrap .bsc-el-cart-dropdown', 'el_shop_wishlist_count_style' => ' .bsc-el-wishlist-wrap .bsc-el-cart-count',
            'el_shop_compare_container_style' => ' .bsc-el-compare-wrap .bsc-el-cart', 'el_shop_compare_icon_style' => ' .bsc-el-compare-wrap .bsc-el-cart-icon',
            'el_shop_compare_title_style' => ' .bsc-el-compare-wrap .bsc-el-cart-title', 'el_shop_compare_dropdown_style' => ' .bsc-el-compare-wrap .bsc-el-cart-dropdown', 'el_shop_compare_count_style' => ' .bsc-el-compare-wrap .bsc-el-cart-count',
            'el_dropdown_content_cascade_style' => ' .bsc-el-dd .dropdown-menu', 'el_dropdown_content_icon_style' => ' .bsc-el-dd-icon',
            'el_offcanvas_sidebar_hidden_style' => ' .bsc-el-offcanvas .offcanvas', 'el_offcanvas_sidebar_icon_style' => ' .bsc-el-oc-icon',
            'el_avatar_style' => ' .bsc-el-avatar',
            'menu_container_style' => ' .bsc-el-menu-wrap', 'menu_list_style' => ' .bsc-el-menu', 'menu_items_style' => ' .bsc-el-menu .nav-link',
            'menu_dropdown_style' => ' .bsc-el-menu .dropdown-menu', 'menu_inner_items_style' => ' .bsc-el-menu .dropdown-item',
            // 🐛 این سه کاشی «طرح منو» قبلاً selector نداشتن ⇒ فقط UI+ذخیره بودن (نه سایت، نه پیش‌نمایش زنده).
            // فقط کاشی‌هایی که عنصر واقعی در منوی المان دارن: «مگامنو» = پنل مگامنو (App\Support\MegaMenu)،
            // «عنوان» = عنوان ستون‌های مگامنو (تنها عنوانِ داخل منو)، «شاخص» = فلش آبشاری آیتم‌های والد.
            'menu_megamenu_style' => ' .bsc-el-menu .bs-mega-menu', 'menu_title_style' => ' .bsc-el-menu .bs-mega-title',
            'menu_indicator_style' => ' .bsc-el-menu .nav-link.dropdown-toggle::after, {SCOPE} .bsc-el-menu .nav-link.dropdown-toggle .bs-menu-ind',
            // «جداکننده منو» = جداکننده‌ی بین آیتم‌های سطح ۱ (فقط وقتی متن/آیکون دلخواه داره)؛ «شکل» = لایه‌ی پشت آیتم‌ها
            // که روی هاور و آیتم صفحه‌ی فعلی دیده می‌شه
            'menu_divider_style' => ' .bsc-el-menu .bsc-el-menu-sep', 'menu_shape_style' => ' .bsc-el-menu > .nav-item > .nav-link::before',
            // «سطح سوم» = منوی کناری زیرمنوها، «شاخص داخلی» = فلش آیتم‌های زیرمنویی که سطح سوم دارن (bs_bar_menu_child_html)
            // «آیکون‌ها»/«زیرنویس» = آیکون و زیرنویس خودِ آیتم‌های منو (bs_menu_label_html)
            'menu_icons_style' => ' .bsc-el-menu .bs-menu-icon', 'menu_subtitle_style' => ' .bsc-el-menu .bs-menu-sub',
            'menu_level3_style' => ' .bsc-el-menu .bsc-el-level3', 'menu_inner_indicator_style' => ' .bsc-el-menu .bsc-el-sub-toggle::after, {SCOPE} .bsc-el-menu .bsc-el-sub-toggle .bs-menu-ind',
        ];
        $out = [];
        foreach (['topbar', 'main', 'bottombar', 'mobilehdr', 'foottop', 'footbtm'] as $p) {
            $scope = $p === 'topbar' ? '.bsc-topbar:not(.bsc-bar)' : '.bsc-bar-' . $p;
            $zone = fn (string $z): string => $p === 'topbar' ? '.bsc-topbar-' . $z : '.bsc-' . $p . '-' . $z;
            $out[$p . '_row_container_style'] = $scope;
            $out[$p . '_row_inner_row_style'] = $scope;
            $out[$p . '_row_left_style'] = $zone('left');
            $out[$p . '_row_center_style'] = $zone('center');
            $out[$p . '_row_right_style'] = $zone('right');
            foreach ($rel as $k => $sel) {
                // {SCOPE}: سلکتورهای چندتایی (با کاما) هر بخش هم به همون نوار محدود بشن
                $out[$p . '_' . $k] = $scope . str_replace('{SCOPE}', $scope, $sel);
            }
        }
        // «سربرگ ‹ موبایل»: «طرح منو» = منوی کشویی Offcanvas موبایل؛ «منوی کشویی بالایی/زیرین» = بخش‌های داخل همان Offcanvas
        $out += [];
        $out['mobilehdr_menu_container_style'] = '#bsMobileMenu';
        $out['mobilehdr_menu_list_style'] = '#bsMobileMenu .bs-mm-list';
        $out['mobilehdr_menu_items_style'] = '#bsMobileMenu .bs-mm-item';
        $out['mobilehdr_menu_inner_items_style'] = '#bsMobileMenu .bs-mm-sub';
        $out['mobilehdr_menu_title_style'] = '#bsMobileMenu .offcanvas-title';
        $out['mobilehdr_menu_megamenu_style'] = '#bsMobileMenu .bs-mm-mega';
        $out['title_breadcrumb_container_style'] = '.bs-tb';
        $out['title_breadcrumb_inner_row_style'] = '.bs-tb-row';
        $out['title_breadcrumb_title_style'] = '.bs-tb-title';
        $out['title_breadcrumb_container_br_style'] = '.bs-tb-br';
        $out['title_breadcrumb_inner_row_br_style'] = '.bs-tb-br-row';
        $out['title_breadcrumb_path_style'] = '.bs-tb-path';
        $out['title_breadcrumb_divider_style'] = '#bsTitleDivider';
        // 🐛 «پاورقی ‹ پاورقی (جداکننده)» ‹ کاشی «جداکننده»: قبلاً selector نداشت ⇒ فقط UI+ذخیره بود (همتای بالا).
        $out['footer_divider_style'] = '#bsFooterDivider';
        $out['header_extra_container_style'] = '.bsc-main-header';
        $out['header_extra_banner_icon_style'] = '.bs-banner-icon';
        $out['header_extra_banner_top_style'] = '.bs-banner';
        $out['mobile_nav_container_style'] = '.bs-mn';
        $out['mobile_nav_links_style'] = '.bs-mn-link';
        $out['mobile_nav_icons_style'] = '.bs-mn-icon';
        $out['mobile_nav_title_style'] = '.bs-mn-title';
        $out['mobile_nav_inner_icon_style'] = '.bs-mn-expand-icon';
        $out['mobile_nav_inner_menu_style'] = '.bs-mn-inner';
        $out['mobile_nav_inner_items_style'] = '.bs-mn-inner a';
        // «پروژه‌ها» (بایگانی/تک‌پروژه)
        $out += [
            'project_archive_container_style' => '.bs-proj-container', 'project_archive_posts_style' => '.bs-proj-post',
            'project_archive_icon_style' => '.bs-proj-icon', 'project_archive_image_style' => '.bs-proj-image',
            'project_archive_title_style' => '.bs-proj-title', 'project_archive_meta_style' => '.bs-proj-meta',
            'project_archive_readmore_style' => '.bs-proj-readmore', 'project_archive_readmore_icon_style' => '.bs-proj-readmore-icon',
            'project_archive_meta_avatar_style' => '.bs-proj-meta-avatar', 'project_archive_meta_author_style' => '.bs-proj-meta-author',
            'project_archive_meta_date_style' => '.bs-proj-meta-date', 'project_archive_excerpt_style' => '.bs-proj-excerpt',
            'project_single_container_style' => '.bs-proj-single', 'project_single_title_style' => '.bs-proj-s-title',
            'project_single_date_style' => '.bs-proj-s-date', 'project_single_image_style' => '.bs-proj-s-image',
            'project_single_meta_style' => '.bs-proj-s-meta', 'project_single_meta_icon_style' => '.bs-proj-s-meta-icon',
            'project_single_nav_container_style' => '.bs-proj-s-nav', 'project_single_nav_icons_style' => '.bs-proj-s-nav-icon',
            'project_single_nav_titles_style' => '.bs-proj-s-nav-title', 'project_single_nav_subtitle_style' => '.bs-proj-s-nav-subtitle',
            'project_single_related_container_style' => '.bs-proj-s-related', 'project_single_related_title_style' => '.bs-proj-s-related-title',
            'project_single_related_posts_style' => '.bs-proj-s-rel-post', 'project_single_related_images_style' => '.bs-proj-s-rel-image',
            'project_single_related_titles_style' => '.bs-proj-s-rel-title', 'project_single_related_meta_style' => '.bs-proj-s-rel-meta',
        ];
        $out['mobile_above_container_style'] = '.bs-mm-above';
        $out['mobile_above_account_icon_style'] = '.bs-mm-account-icon';
        $out['mobile_above_search_input_style'] = '.bs-mm-search input';
        $out['mobile_above_search_icon_style'] = '.bs-mm-search .bs-mm-search-icon';
        $out['mobile_below_container_style'] = '.bs-mm-below';
        $out['mobile_below_text_style'] = '.bs-mm-below-text';
        $out['mobile_below_social_style'] = '.bs-mm-social';
        $out['mobile_below_icons_style'] = '.bs-mm-social .bs-share-icon i';
        return $out;
    }
}


if (! function_exists('bs_pattern_html')) {
    /**
     * «الگوی دلخواه» سربرگ/پاورقی: محتوای برگه‌ی منتشرشده‌ی انتخاب‌شده ('page:ID')، وگرنه رشته‌ی خالی (= پیش‌فرض).
     */
    function bs_pattern_html(string $settingKey): string
    {
        $v = (string) \App\Models\Setting::get('bootstrap_theme_' . $settingKey, 'default');
        return \App\Support\PatternPage::fromValue($v); // برگه‌ی ساده یا آرت‌منتوری
    }
}

if (! function_exists('bs_pattern_footer_landmark')) {
    /**
     * «پاورقی ‹ الگوی دلخواه»: محتوای الگو داخل نشانه‌ی معنایی <footer> (نقش contentinfo برای صفحه‌خوان/موتور
     * جستجو، همون نقشی که <footer class="site-footer"> پاورقی پیش‌فرض داره). خالی ⇒ خالی (بدون landmark خالی)؛
     * محتوایی که خودش <footer> داره ⇒ دست‌نخورده (footer تودرتو طبق HTML مجاز نیست).
     * آینه‌ی JS: bscFooterLandmark در layouts/app.blade.php قالب.
     */
    function bs_pattern_footer_landmark(string $html): string
    {
        return trim($html) === '' || preg_match('/<footer[\s>]/i', $html) ? $html : '<footer class="bs-pat-footer">' . $html . '</footer>';
    }
}

if (! function_exists('bs_pattern_classes')) {
    /**
     * کلاس‌های نمایش/پنهان‌سازی نسخه‌ی پیش‌فرض بر اساس اینکه الگوی دسکتاپ/موبایل داریم یا نه.
     * آینه‌ی JS: bscApplyPattern در layouts/app.blade.php.
     */
    function bs_pattern_classes(bool $hasDesk, bool $hasMob): string
    {
        return match (true) {
            $hasDesk && $hasMob => 'd-none',
            $hasDesk => 'd-lg-none',
            $hasMob => 'd-none d-lg-block',
            default => '',
        };
    }
}


if (! function_exists('bs_divider_html')) {
    /**
     * «جداکننده‌ی شکل» (SVG) — موتور مشترک «پاورقی ‹ جداکننده» و «سربرگ ‹ عنوان و راهنمای مسیر (جداکننده)».
     * وقتی «غیرفعال» است رشته‌ی خالی. ارتفاع تبلت/موبایل با @media (max-width:1024px / 767px، همون نقاط شکست GSE)
     * فقط وقتی با ارتفاعِ اندازه‌ی بزرگ‌تر فرق دارن؛ «رنگ ۲»/«رنگ ۳» = لایه‌های پشتیِ همون شکل (scale عمودی ۰٫۸۵/۰٫۷،
     * تصمیم کاربر ۲۰۲۶-۱۰-۰۸)، فقط وقتی پر هستن — خالی ⇒ همون خروجی تک‌لایه‌ی قبلی.
     * آینه‌ی JS: پیام footer_divider/title_divider در layouts/app.blade.php (مسیر شکل‌ها از /_bsc/shapes).
     * $defaultFill = رنگ شکل وقتی «رنگ ۱» خالیه (رنگ بخش همسایه، مدل Elementor).
     * $edge = لبه‌ای که شکل روش می‌نشینه: 'bottom' (نوار عنوان: پر بودن پائین شکل، «تبدیل: بالا» قرینه‌ی عمودی) یا
     * 'top' (پاورقی، تصمیم کاربر ۲۰۲۶-۱۰-۱۶: روی لبه‌ی بالای خودِ <footer> مثل Elementor ⇒ پیش‌فرض قرینه‌ی عمودی تا رنگ صفحه
     * از بالا وارد پاورقی بشه، «تبدیل: پائین» برش می‌گردونه؛ «با فاصله؟» ⇒ شکل ۸px پائین‌تر از لبه).
     */
    function bs_divider_html(string $prefix, string $id = 'bsFooterDivider', string $cls = 'bs-fdiv', string $defaultFill = 'var(--bs-body-bg)', string $edge = 'bottom'): string
    {
        $shape = (string) \App\Models\Setting::get('bootstrap_theme_' . $prefix, 'disabled');
        static $shapes = null;
        $shapes ??= json_decode((string) @file_get_contents(resource_path('data/divider-shapes.json')), true) ?: [];
        if ($shape === 'disabled' || ! isset($shapes[$shape])) {
            return '';
        }
        $g = fn (string $k, $d) => \App\Models\Setting::get('bootstrap_theme_' . $prefix . '_' . $k, $d);
        $tr = (string) $g('transform', 'default');
        $w = max(1, min(300, (int) $g('width', 100)));
        $hh = max(0, (int) $g('height', 100));
        // تبلت/موبایل خالی = «خودکار» (تصمیم کاربر ۲۰۲۶-۱۰-۱۶، مدل Elementor): ارث از اندازه‌ی بزرگ‌تر — همون منطق پنل و
        // پیش‌نمایش (bs_divider_inherit_value). قبلاً پنل ۱۰۰ نشون می‌داد و رندر ارث می‌برد.
        $ht = bs_divider_inherit_value($g('height_tablet', ''));
        $ht = $ht === '' ? $hh : max(0, $ht);
        $hm = bs_divider_inherit_value($g('height_mobile', ''));
        $hm = $hm === '' ? $ht : max(0, $hm);
        $c1 = trim((string) $g('color_1', ''));
        $c2 = trim((string) $g('color_2', ''));
        $c3 = trim((string) $g('color_3', ''));
        $gap = filter_var($g('gap_enabled', false), FILTER_VALIDATE_BOOLEAN);
        $top = filter_var($g('priority_top', false), FILTER_VALIDATE_BOOLEAN);
        $t = [];
        if ($edge === 'top' ? ! str_starts_with($tr, 'bottom') : str_starts_with($tr, 'top')) {
            $t[] = 'scaleY(-1)';
        }
        if (str_ends_with($tr, 'flip')) {
            $t[] = 'scaleX(-1)';
        }
        // 🐛 عرض بیشتر از ۱۰۰٪ قبلاً با margin:auto از سمت چپ بیرون می‌زد و کل صفحه اسکرول افقی می‌گرفت (در RTL صفحه
        // جابه‌جا می‌شد) ⇒ حاشیه‌ی منفی مساوی دو طرف (درصد از عرض والد) تا وسط بمونه + overflow:hidden روی .bs-fdiv.
        $mx = $w > 100 ? (100 - $w) / 2 . '%' : 'auto';
        return '<div id="' . e($id) . '" class="' . e($cls) . ($top ? ' bs-fdiv-top' : '') . '" style="height:' . $hh . 'px;' . ($gap ? ($edge === 'top' ? 'margin-top:8px;' : 'margin-bottom:8px;') : '') . '">'
            . '<svg viewBox="0 0 1000 100" preserveAspectRatio="none" style="width:' . $w . '%;height:100%;display:block;margin:0 ' . $mx . ';' . ($t ? 'transform:' . implode(' ', $t) . ';' : '') . '" xmlns="http://www.w3.org/2000/svg">'
            . ($c3 !== '' ? '<path d="' . e($shapes[$shape]) . '" fill="' . e($c3) . '" transform="scale(1,0.7)"/>' : '')
            . ($c2 !== '' ? '<path d="' . e($shapes[$shape]) . '" fill="' . e($c2) . '" transform="scale(1,0.85)"/>' : '')
            . '<path d="' . e($shapes[$shape]) . '" fill="' . e($c1 !== '' ? $c1 : $defaultFill) . '"/></svg></div>'
            . bs_divider_responsive_css($id, $hh, $ht, $hm);
    }
}

if (! function_exists('bs_divider_inherit_value')) {
    /**
     * ارتفاع تبلت/موبایل جداکننده‌ها: '' (یا null) = «خودکار» (ارث از اندازه‌ی بزرگ‌تر)، وگرنه عدد صحیح ذخیره‌شده.
     */
    function bs_divider_inherit_value(mixed $v): int|string
    {
        return $v === null || trim((string) $v) === '' ? '' : (int) $v;
    }
}

if (! function_exists('bs_divider_responsive_css')) {
    /**
     * ارتفاع تبلت/موبایل جداکننده — <style> فقط وقتی مقدار با اندازه‌ی بزرگ‌ترِ قبلی فرق داره (!important چون
     * ارتفاع دسکتاپ inline است). آینه‌ی JS: bscDividerResponsiveCss در layouts/app.blade.php.
     */
    function bs_divider_responsive_css(string $id, int $hh, int $ht, int $hm): string
    {
        $css = ($ht !== $hh ? '@media (max-width:1024px){#' . $id . '{height:' . $ht . 'px!important}}' : '')
            . ($hm !== $ht ? '@media (max-width:767px){#' . $id . '{height:' . $hm . 'px!important}}' : '');

        return $css !== '' ? '<style>' . $css . '</style>' : '';
    }
}

if (! function_exists('bs_footer_column_widths')) {
    /**
     * «پاورقی ‹ ابزارک‌ها ‹ ستون‌ها» — عرض درصدی هر ستون بر اساس کلید انتخابی پنل.
     * آینه‌ی JS: پیام footer_columns در layouts/app.blade.php (هر دو باید هم‌زمان تغییر کنند).
     *
     * @return array<int,float>
     */
    function bs_footer_column_widths(string $key): array
    {
        $t = 100 / 3; $s = 100 / 6;
        return [
            'full' => [100], 'half-half' => [50, 50],
            'two-third-third' => [2 * $t, $t], 'third-two-third' => [$t, 2 * $t],
            'three-quarter-quarter' => [75, 25], 'quarter-three-quarter' => [25, 75],
            'third-third-third' => [$t, $t, $t], 'quarter-half-quarter' => [25, 50, 25],
            'half-quarter-quarter' => [50, 25, 25], 'quarter-quarter-half' => [25, 25, 50],
            'four6-one6-one6' => [4 * $s, $s, $s], 'one6-four6-one6' => [$s, 4 * $s, $s], 'one6-one6-four6' => [$s, $s, 4 * $s],
            'quarter-x4' => [25, 25, 25, 25], 'fifth-x5' => [20, 20, 20, 20, 20],
            'one6-one6-one6-three6' => [$s, $s, $s, 3 * $s], 'three6-one6-one6-one6' => [3 * $s, $s, $s, $s],
            'two6-one6-one6-one6-one6' => [2 * $s, $s, $s, $s, $s], 'one6-one6-one6-one6-two6' => [$s, $s, $s, $s, 2 * $s],
            'sixth-x6' => [$s, $s, $s, $s, $s, $s],
        ][$key] ?? [];
    }
}

if (! function_exists('bs_site_title')) {
    /**
     * عنوان سایت در قالب بوت‌استرپ: مقدار «هویت سایت ‹ عنوان سایت» اگر ذخیره شده باشد، وگرنه نام سایت.
     * آینه‌ی JS: پیام site_identity در layouts/app.blade.php. منطق واقعی: App\Support\SiteIdentity
     * (طبق RULES.md ۴.۱۰؛ این تابع سراسری فقط delegate می‌کند تا callerهای موجود نشکنند).
     */
    function bs_site_title(): string
    {
        return \App\Support\SiteIdentity::title();
    }
}


if (! function_exists('bs_site_tagline')) {
    /**
     * «هویت سایت ‹ معرفی کوتاه» در قالب بوت‌استرپ (خالی اگر ذخیره نشده باشد).
     * منطق واقعی: App\Support\SiteIdentity (طبق RULES.md ۴.۱۰).
     */
    function bs_site_tagline(): string
    {
        return \App\Support\SiteIdentity::tagline();
    }
}

if (! function_exists('bs_sidebar_classes')) {
    /**
     * «نوار کناری» صفحات وبلاگ: کلاس ستون‌ها بر اساس گزینه‌ی پنل. ترتیب DOM در RTL: [راست][اصلی][چپ].
     * آینه‌ی JS: BSC_SB در layouts/app.blade.php (پیام blog_sidebar).
     *
     * @return array{main:string,right:string,left:string,active:bool}
     */
    function bs_sidebar_classes(string $opt): array
    {
        $w = str_ends_with($opt, 'narrow') ? 2 : 3;
        $none = 'd-none';
        return match (true) {
            in_array($opt, ['right', 'right-narrow'], true) => ['main' => 'col-lg-' . (12 - $w), 'right' => 'col-lg-' . $w, 'left' => $none, 'active' => true],
            in_array($opt, ['left', 'left-narrow'], true) => ['main' => 'col-lg-' . (12 - $w), 'right' => $none, 'left' => 'col-lg-' . $w, 'active' => true],
            in_array($opt, ['both', 'both-narrow'], true) => ['main' => 'col-lg-' . (12 - 2 * $w), 'right' => 'col-lg-' . $w, 'left' => 'col-lg-' . $w, 'active' => true],
            default => ['main' => 'col-12', 'right' => $none, 'left' => $none, 'active' => false],
        };
    }
}


if (! function_exists('bs_is_light_color')) {
    /**
     * آیا رنگ (hex سه یا شش‌رقمی) روشن است؟ برای انتخاب رنگ متن روی پس‌زمینه (پاورقی). رنگ نامعتبر = تیره.
     */
    function bs_is_light_color(string $color): bool
    {
        $c = ltrim(trim($color), '#');
        if (strlen($c) === 3) {
            $c = $c[0] . $c[0] . $c[1] . $c[1] . $c[2] . $c[2];
        }
        if (! preg_match('/^[0-9a-fA-F]{6}$/', $c)) {
            return false;
        }
        [$r, $g, $b] = [hexdec(substr($c, 0, 2)), hexdec(substr($c, 2, 2)), hexdec(substr($c, 4, 2))];
        return (0.299 * $r + 0.587 * $g + 0.114 * $b) / 255 > 0.6;
    }
}
