{{--
    توابع مشترک ویجت‌های «محصول» آرت‌منتور (قالب تک‌محصول، ۲۰۲۶-۱۲-۰۸) — قانون ۴.۷.
    هر ویجت product-*.blade.php این فایل را include می‌کند؛ توابع با function_exists یک‌بار تعریف می‌شوند.
    نقشه‌ی کامل قابلیت: Modules\ArtMentor\Support\ProductTemplate.

    - CSS پایه‌ی همه‌ی ویجت‌ها در public/css/artmentor/product.css و رفتارشان در public/js/artmentor/product.js است؛
      اولین ویجت محصولِ هر درخواست هر دو را می‌آورد (pbProductAssets). این‌طوری در صفحه‌ی محصول، آیتم‌های
      «شبکه حلقه»ی محصولات، کانواس ویرایشگر و هر جای دیگر بدون شرط اضافه در layout کار می‌کنند.
    - هر کنترل استایل پنل ⇒ یک قاعده با شناسه‌ی همان ویجت (pbProductStyle)، با @media واقعی (کانواس iframe است).
--}}
@php
    if (!function_exists('pbProductSize')) {
        /** مقدار {value,unit} ⇒ «12px»؛ خالی/نامعتبر ⇒ null. */
        function pbProductSize($v, string $defUnit = 'px'): ?string {
            if (is_numeric($v)) return ((float) $v) . $defUnit;
            if (!is_array($v)) return null;
            $val = $v['value'] ?? ($v['size'] ?? '');
            if ($val === '' || $val === null || !is_numeric($val)) return null;
            $unit = preg_match('/^(px|em|rem|%|vw|vh)$/', (string) ($v['unit'] ?? '')) ? $v['unit'] : $defUnit;
            return ((float) $val) . $unit;
        }
    }
    if (!function_exists('pbProductColor')) {
        /** رنگ امن برای CSS؛ خالی/نامعتبر ⇒ null. */
        function pbProductColor($v): ?string {
            $v = trim((string) ($v ?? ''));
            return ($v !== '' && preg_match('/^[#a-zA-Z0-9(),.%\s-]+$/', $v)) ? $v : null;
        }
    }
    if (!function_exists('pbProductTypo')) {
        /** تایپوگرافی (شکل _typography_field) ⇒ [دسکتاپ، تبلت، موبایل] از اعلان‌های CSS. */
        function pbProductTypo($t): array {
            $t = is_array($t) ? $t : [];
            $out = [[], [], []];
            if (!empty($t['fontFamily']) && preg_match('/^[\w\s-]+$/u', (string) $t['fontFamily'])) {
                $out[0][] = "font-family:'" . $t['fontFamily'] . "',Vazirmatn,sans-serif";
            }
            if (($t['fontWeight'] ?? '') !== '' && is_numeric($t['fontWeight'])) $out[0][] = 'font-weight:' . (int) $t['fontWeight'];
            foreach (['textTransform' => 'text-transform', 'fontStyle' => 'font-style', 'textDecoration' => 'text-decoration'] as $k => $prop) {
                if (!empty($t[$k]) && preg_match('/^[a-z-]+$/', (string) $t[$k])) $out[0][] = $prop . ':' . $t[$k];
            }
            foreach (['' => 0, '_tablet' => 1, '_mobile' => 2] as $sfx => $i) {
                foreach (['fontSize' => 'font-size', 'lineHeight' => 'line-height', 'letterSpacing' => 'letter-spacing', 'wordSpacing' => 'word-spacing'] as $k => $prop) {
                    $s = pbProductSize($t[$k . $sfx] ?? null);
                    if ($s !== null) $out[$i][] = $prop . ':' . $s;
                }
            }
            return $out;
        }
    }
    if (!function_exists('pbProductStyle')) {
        /**
         * قواعد CSS اختصاصی یک نمونه‌ی ویجت ⇒ تگ <style> (یا '' وقتی قاعده‌ای نیست).
         *
         * @param  array  $bp  [[[selector, [decl…]]…] دسکتاپ، …تبلت، …موبایل]
         */
        function pbProductStyle(array $bp): string {
            $emit = function (array $rules): string {
                $s = '';
                foreach ($rules as [$selector, $decls]) {
                    if ($decls) $s .= $selector . '{' . implode(';', $decls) . '}';
                }
                return $s;
            };
            $css = $emit($bp[0] ?? []);
            if ($t = $emit($bp[1] ?? [])) $css .= '@media (max-width:' . PB_BREAKPOINT_TABLET . 'px){' . $t . '}';
            if ($t = $emit($bp[2] ?? [])) $css .= '@media (max-width:' . PB_BREAKPOINT_MOBILE . 'px){' . $t . '}';
            return $css === '' ? '' : '<style>' . $css . '</style>';
        }
    }
    if (!function_exists('pbProductTypoRules')) {
        /** تایپوگرافی را به سه breakpoint قواعد اضافه می‌کند. */
        function pbProductTypoRules(array &$bp, string $selector, $typo): void {
            foreach (pbProductTypo($typo) as $i => $decls) {
                if ($decls) $bp[$i][] = [$selector, $decls];
            }
        }
    }
    if (!function_exists('pbProductAlign')) {
        /**
         * «تراز» ریسپانسیو (الگوی رسمی ۳.۴ RULES.md: راست/وسط/چپ/کشیده) ⇒ [دسکتاپ، تبلت، موبایل]، هر کدام '' یا
         * right|center|left|justify. مقدار ''ِ تبلت/موبایل یعنی ارث از breakpoint بزرگ‌تر (CSS جدایی لازم ندارد).
         * نام‌های منطقی قدیمیِ پیش‌نویس (start/end/stretch) هم پذیرفته می‌شوند.
         */
        function pbProductAlign(array $c, string $key = 'align'): array {
            $legacy = ['start' => 'right', 'end' => 'left', 'stretch' => 'justify'];
            $out = [];
            foreach (['', '_tablet', '_mobile'] as $sfx) {
                $v = (string) ($c[$key . $sfx] ?? '');
                $v = $legacy[$v] ?? $v;
                $out[] = in_array($v, ['right', 'center', 'left', 'justify'], true) ? $v : '';
            }
            return $out;
        }
    }
    if (!function_exists('pbProductAssets')) {
        /** CSS و JS ویجت‌های محصول — فقط اولین بار در هر درخواست (بعدی‌ها ''). */
        function pbProductAssets(): string {
            $attrs = request()->attributes;
            if ($attrs->get('pb_product_assets')) return '';
            $attrs->set('pb_product_assets', true);
            return '<link rel="stylesheet" href="' . e(\App\Support\BuilderRuntime::asset('css/artmentor/product.css')) . '">'
                 . '<script src="' . e(\App\Support\BuilderRuntime::asset('js/artmentor/product.js')) . '" defer></script>';
        }
    }
    if (!function_exists('pbProductWid')) {
        /** شناسه‌ی امن DOM برای نمونه‌ی ویجت. */
        function pbProductWid(array $widget, string $prefix): string {
            $wid = preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($widget['id'] ?? '')) ?: substr(md5(json_encode($widget)), 0, 8);
            return $prefix . $wid;
        }
    }
    if (!function_exists('pbProductFa')) {
        /** ارقام فارسی (اعداد شمارشی و امتیاز). */
        function pbProductFa($n): string {
            return \App\Support\JalaliDate::faDigits((string) $n);
        }
    }
    if (!function_exists('pbProductStars')) {
        /**
         * ستاره‌های امتیاز: لایه‌ی خالی + لایه‌ی پر به عرض درصد امتیاز (از سمت شروع خط ⇒ در RTL از راست).
         * برای صفحه‌خوان یک تصویر با برچسب «امتیاز ۴٫۵ از ۵».
         */
        function pbProductStars(float $avg, string $extraClass = ''): string {
            $avg = max(0, min(5, $avg));
            $star = '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 2.6l2.82 5.9 6.48.79-4.78 4.47 1.23 6.42L12 17.02l-5.75 3.16 1.23-6.42L2.7 9.29l6.48-.79z"/></svg>';
            $row = str_repeat($star, 5);
            $label = 'امتیاز ' . pbProductFa(rtrim(rtrim(number_format($avg, 1, '٫', ''), '0'), '٫')) . ' از ۵';
            return '<span class="pb-stars' . ($extraClass !== '' ? ' ' . $extraClass : '') . '" role="img" aria-label="' . e($label) . '">'
                 . '<span class="pb-stars__base">' . $row . '</span>'
                 . '<span class="pb-stars__fill" style="width:' . round($avg / 5 * 100, 2) . '%">' . $row . '</span>'
                 . '</span>';
        }
    }
    if (!function_exists('pbProductEmpty')) {
        /** وقتی محصولی برای نمایش نیست (ماژول فروشگاه خاموش/بدون محصول منتشرشده). */
        function pbProductEmpty(string $what): string {
            return '<div class="pb-product-empty">' . e($what) . ' — محصول منتشرشده‌ای برای نمایش پیدا نشد.</div>';
        }
    }
@endphp
