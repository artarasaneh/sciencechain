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
                : implode(', ', array_map(fn ($s) => trim($s) . $pseudo, explode(',', $selector)));

            $css = '';
            $desktopDecls = $buildDeclsForState($state, '');
            if ($desktopDecls) {
                $css .= $targetSelector . '{' . $wrap($desktopDecls) . "}\n";
            }
            $tabletDecls = $buildDeclsForState($state, 'tablet');
            if ($tabletDecls) {
                $css .= '@media (max-width:1024px){' . $targetSelector . '{' . $wrap($tabletDecls) . "}}\n";
            }
            $mobileDecls = $buildDeclsForState($state, 'mobile');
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

if (! function_exists('bs_render_topbar_element')) {
    /**
     * «سربرگ ‹ نوار بالا» — رندر واقعی یک آیتم «المان» (فعلاً فقط نوع
     * «لوگو» پیاده‌سازی شده؛ بقیه‌ی ۱۹ نوع هنوز فیلد ندارن، پس چیزی
     * رندر نمی‌شه — نه شکسته، فقط خالی، طبق همون روش «قدم به قدم»).
     * لوگوی نمایش‌داده‌شده عیناً همون لوگوی واقعیِ هدر سایت (override یا
     * سراسری) است — این المان یک فایل آپلودی جدا نداره.
     *
     * @param array<string,mixed> $item
     */
    function bs_render_topbar_element(array $item, ?string $logoUrl, ?string $logoAltUrl, string $siteName): string
    {
        $type = $item['type'] ?? '';
        if ($type !== 'logo' && $type !== 'logo-alt') {
            return '';
        }

        // «قابلیت نمایش» — تنها فیلد این المان که واقعاً یک اثر سمت سرور
        // داره (بر خلاف «در حالت چسبان»/«اندازه در چسبان» که به مکانیزم
        // چسبان‌شدنِ هنوز-نساخته‌ی سربرگ وابسته‌ان، طبق گزارش قبلی).
        $visibility = $item['visibility'] ?? 'default';
        if ($visibility === 'logged-in' && ! auth()->check()) {
            return '';
        }
        if ($visibility === 'logged-out' && auth()->check()) {
            return '';
        }

        $sizeValue = $item['size']['value'] ?? '';
        $sizeStyle = $sizeValue !== '' ? 'height:' . $sizeValue . 'px;' : '';

        $gap = $item['gap'] ?? [];
        $gapUnit = $gap['unit'] ?? 'px';
        $gapStyle = '';
        foreach (['top', 'right', 'bottom', 'left'] as $side) {
            if (($gap[$side] ?? '') !== '') {
                $gapStyle .= 'margin-' . $side . ':' . $gap[$side] . $gapUnit . ';';
            }
        }

        $slogan = trim((string) ($item['slogan'] ?? ''));

        // «لوگو» تصویرش رو از لوگوی واقعی سربرگ (override قالب یا سراسری)
        // می‌گیره؛ «لوگوی جایگزین» طبق تصمیم صریح کاربر (۲۰۲۶-۰۹-۱۳) از
        // همون Setting «لوگوی جایگزین»ی صفحه‌ی «سربرگ ‹ لوگو»
        // (`header_logo_alt_image`) می‌خونه — نه یک آپلود مستقل جدید.
        $isAlt      = $type === 'logo-alt';
        $imageUrl   = $isAlt ? $logoAltUrl : $logoUrl;
        $wrapClass  = $isAlt ? 'bsc-topbar-el-logo-alt' : 'bsc-topbar-el-logo';
        $textClass  = $isAlt ? 'bsc-topbar-el-logo-alt-text' : 'bsc-topbar-el-logo-text';
        $sloganClass = $isAlt ? 'bsc-topbar-logo-alt-slogan' : 'bsc-topbar-logo-slogan';

        $html = '<div class="bsc-topbar-el ' . $wrapClass . '" style="' . e($gapStyle) . '">';
        if ($imageUrl) {
            $html .= '<img src="' . e($imageUrl) . '" style="' . e($sizeStyle) . '" alt="' . e($siteName) . '">';
        } else {
            $html .= '<span class="' . $textClass . '">' . e($siteName) . '</span>';
        }
        if ($slogan !== '') {
            $html .= '<span class="' . $sloganClass . '">' . e($slogan) . '</span>';
        }
        $html .= '</div>';

        return $html;
    }
}


if (! function_exists('bs_footer_column_widths')) {
    /**
     * «پاورقی ‹ ابزارک‌ها ‹ ستون‌ها» — عرض درصدی هر ستون بر اساس کلید انتخابی پنل.
     * آینه‌ی JS: BSC_FOOTER_COLS در layouts/app.blade.php (هر دو باید هم‌زمان تغییر کنند).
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
