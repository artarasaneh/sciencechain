@php
// ── SHAPE DIVIDER SVG PATHS ───────────────────────────────────────────────
if (!function_exists('pbShapeDividers')) {
    function pbShapeDividers(array $container): string {
        $paths = [
            'wave'          => 'M0,50 C150,100 350,0 500,50 C650,100 850,0 1000,50 L1000,100 L0,100 Z',
            'curve'         => 'M0,100 C250,0 750,0 1000,100 Z',
            'drops'         => 'M0,100 L0,60 Q25,30 50,60 Q75,30 100,60 Q125,30 150,60 Q175,30 200,60 Q225,30 250,60 Q275,30 300,60 Q325,30 350,60 Q375,30 400,60 Q425,30 450,60 Q475,30 500,60 Q525,30 550,60 Q575,30 600,60 Q625,30 650,60 Q675,30 700,60 Q725,30 750,60 Q775,30 800,60 Q825,30 850,60 Q875,30 900,60 Q925,30 950,60 Q975,30 1000,60 L1000,100 Z',
            'triangles'     => 'M0,100 L50,0 L100,100 L150,0 L200,100 L250,0 L300,100 L350,0 L400,100 L450,0 L500,100 L550,0 L600,100 L650,0 L700,100 L750,0 L800,100 L850,0 L900,100 L950,0 L1000,100 Z',
            'clouds'        => 'M0,100 L0,70 Q50,30 100,70 Q150,30 200,70 Q250,30 300,70 Q350,30 400,70 Q450,30 500,70 Q550,30 600,70 Q650,30 700,70 Q750,30 800,70 Q850,30 900,70 Q950,30 1000,70 L1000,100 Z',
            'mountains'     => 'M0,100 L0,80 L100,20 L200,65 L300,10 L400,55 L500,25 L600,70 L700,15 L800,50 L900,30 L1000,60 L1000,100 Z',
            'split'         => 'M0,0 L1000,100 L0,100 Z',
            'tilt'          => 'M0,100 L1000,0 L1000,100 Z',
            'arrow'         => 'M0,0 L500,100 L1000,0 Z',
            'pyramids'      => 'M0,100 L125,0 L250,100 L375,0 L500,100 L625,0 L750,100 L875,0 L1000,100 Z',
            'waves-pattern' => 'M0,70 C200,100 400,40 600,70 C800,100 900,50 1000,70 L1000,100 L0,100 Z',
        ];
        $dividers = $container['style']['shapeDividers'] ?? [];
        $result   = '';
        foreach (['top', 'bottom'] as $position) {
            $cfg  = $dividers[$position] ?? [];
            $type = $cfg['type'] ?? 'none';
            if ($type === 'none' || empty($paths[$type])) continue;
            $posStyle  = $position === 'top' ? 'top:0' : 'bottom:0';
            $transform = !empty($cfg['flip']) ? 'scaleX(-1)' : 'none';
            $zIndex    = !empty($cfg['front']) ? 2 : 0;
            $height    = (int)($cfg['height'] ?? 100);
            $width     = (int)($cfg['width']  ?? 100);
            $color     = htmlspecialchars($cfg['color'] ?? '#ffffff', ENT_QUOTES);
            $path      = $paths[$type];
            $result   .= "<div style=\"position:absolute;left:0;right:0;{$posStyle};height:{$height}px;"
                       . "width:100%;overflow:hidden;z-index:{$zIndex};transform:{$transform};line-height:0\">"
                       . "<svg viewBox=\"0 0 1000 100\" preserveAspectRatio=\"none\" "
                       . "style=\"display:block;margin:0 auto;width:{$width}%;height:100%;fill:{$color}\">"
                       . "<path d=\"{$path}\"/></svg></div>\n";
        }
        return $result;
    }
}

// ── RESPONSIVE BREAKPOINTS (Phase 5.1/5.4) — single named source, mirrored
// by CANVAS_BREAKPOINTS in modules/ArtMentor/Resources/js/pagebuilder.js (the editor's own
// canvas-resize constant). PHP and JS can't literally share one constant
// across languages; keep these two values in sync by convention. ────────
if (!defined('PB_BREAKPOINT_TABLET')) define('PB_BREAKPOINT_TABLET', 1024);
if (!defined('PB_BREAKPOINT_MOBILE')) define('PB_BREAKPOINT_MOBILE', 767);

// ── SPACING LONGHAND HELPER ───────────────────────────────────────────────
// Phase 4 gave containers empty-string padding/margin sides by default and
// fixed the JS-side style generator to emit independent longhand properties
// per side instead of one shorthand (a single empty side makes a shorthand
// like "margin:10px px px px" invalid CSS, silently dropping the WHOLE
// declaration — including sides the user DID set). This is the same fix,
// PHP-side, shared by both the desktop and the tablet/mobile emitters below
// — the desktop emitter had never been fixed and was serving broken CSS to
// real site visitors for any container created after Phase 4.
if (!function_exists('pbSpacingLonghand')) {
    function pbSpacingLonghand(?array $vals, string $prop): string {
        if (!$vals || !isset($vals['unit'])) return '';
        $unit = $vals['unit'];
        $out  = [];
        foreach (['top', 'right', 'bottom', 'left'] as $side) {
            $v = $vals[$side] ?? '';
            if ($v === '' || $v === null) continue;
            $out[] = "{$prop}-{$side}:{$v}{$unit}";
        }
        return implode(';', $out);
    }
}

// ── INLINE STYLE GENERATOR ────────────────────────────────────────────────
if (!function_exists('pbContainerStyle')) {
    function pbContainerStyle(array $container, array $parentCtx = [], int $depth = 0): string {
        $l   = $container['layout']   ?? [];
        $s   = $container['style']    ?? [];
        $adv = $container['advanced'] ?? [];
        $bg  = $s['background']       ?? [];
        $css = [];

        // Layout props (flex/grid) are on the inner children wrapper, not here
        $css[] = 'display:block';

        // Width — adjust for parent's gap when inside a flex-row
        $wVal  = $l['width']['value'] ?? 100;
        $wUnit = $l['width']['unit']  ?? '%';
        if (!empty($parentCtx) && $wUnit === '%') {
            $gapCol   = $parentCtx['gapCol']   ?? 0;
            $siblings = $parentCtx['siblings']  ?? 1;
            if ($siblings > 1 && $gapCol > 0) {
                $deduction = ($siblings - 1) * $gapCol / $siblings;
                $css[] = "width:calc({$wVal}% - " . round($deduction, 1) . "px)";
            } else {
                $css[] = "width:{$wVal}{$wUnit}";
            }
        } else {
            $css[] = "width:{$wVal}{$wUnit}";
        }

        // Background — $bgType/$hasVisibleBg computed early so the height
        // block below can use them.
        $bgType = $bg['type'] ?? 'classic';
        $hasVisibleBg = (in_array($bgType, ['classic', 'color'], true) && !empty($bg['color']))
            || ($bgType === 'image' && !empty($bg['image']['src']))
            || ($bgType === 'gradient' && !empty($bg['gradient']['stops']));

        // Height type / MinHeight
        $heightType = $l['heightType'] ?? 'default';
        if ($heightType === 'fit-to-screen') {
            $css[] = 'min-height:100vh';
        } else {
            $mhVal  = $l['minHeight']['value'] ?? 0;
            $mhUnit = $l['minHeight']['unit']  ?? 'px';
            if ($mhVal > 0) {
                $css[] = "min-height:{$mhVal}{$mhUnit}";
            } elseif (empty($container['children']) && $hasVisibleBg) {
                // A container with a real background but no widgets and no
                // explicit min-height would otherwise collapse to 0px on the
                // published site — the background is applied correctly but
                // has nothing to paint onto, so it's invisible even though
                // it "worked". 60px matches the placeholder height the
                // editor canvas already gives an empty container
                // (.pb-children-area.empty / .empty-nested in index.blade.php)
                // purely for editing convenience — reusing the same number
                // here means a colored empty container actually looks the
                // same on the live site as it did in the editor, instead of
                // vanishing to a sliver. Containers with real content (any
                // child) get their height from that content as normal; this
                // fallback only fires for a background-only, truly empty one.
                $css[] = 'min-height:60px';
            }
        }
        if (in_array($bgType, ['classic', 'color'], true) && !empty($bg['color'])) {
            $css[] = 'background-color:' . $bg['color'];
        } elseif ($bgType === 'image' && !empty($bg['image']['src'])) {
            $img   = $bg['image'];
            $css[] = "background-image:url('" . addslashes($img['src']) . "')";
            $css[] = 'background-position:'   . ($img['position']   ?? 'center center');
            $css[] = 'background-size:'       . ($img['size']       ?? 'cover');
            $css[] = 'background-repeat:'     . ($img['repeat']     ?? 'no-repeat');
            $css[] = 'background-attachment:' . ($img['attachment'] ?? 'scroll');
        } elseif ($bgType === 'gradient') {
            $g     = $bg['gradient'] ?? [];
            $stops = implode(', ', array_map(
                fn ($st) => ($st['color'] ?? '#000') . ' ' . ($st['position'] ?? 0) . '%',
                $g['stops'] ?? []
            ));
            $css[] = (($g['type'] ?? 'linear') === 'linear')
                ? "background-image:linear-gradient(" . ($g['angle'] ?? 135) . "deg,{$stops})"
                : "background-image:radial-gradient(circle,{$stops})";
        } elseif ($bgType === 'video') {
            $css[] = 'overflow:hidden';
        }

        // Global container background fallback
        $gc = $s['globalColors'] ?? [];
        if (!empty($gc['containerBg']) && in_array($bgType, ['classic', 'color'], true) && empty($bg['color'])) {
            $css[] = 'background-color:' . $gc['containerBg'];
        }

        // Border
        $b     = $s['border'] ?? [];
        $bType = $b['type']   ?? 'none';
        if ($bType !== 'none') {
            $css[] = 'border-style:'        . $bType;
            $css[] = 'border-color:'        . ($b['color']           ?? '#e5e7eb');
            $css[] = 'border-top-width:'    . ($b['width']['top']    ?? 1) . 'px';
            $css[] = 'border-right-width:'  . ($b['width']['right']  ?? 1) . 'px';
            $css[] = 'border-bottom-width:' . ($b['width']['bottom'] ?? 1) . 'px';
            $css[] = 'border-left-width:'   . ($b['width']['left']   ?? 1) . 'px';
        }
        $r = $b['radius'] ?? [];
        if (!empty($r)) {
            // مقادیر خالی ('') روی گوشه‌های تنظیم‌نشده باید 0 حساب بشن — نه
            // فقط null/missing، چون پیش‌فرض جدید فیلدهای radius خالی است نه 0
            $rtl = ($r['tl'] ?? '') !== '' ? $r['tl'] : 0;
            $rtr = ($r['tr'] ?? '') !== '' ? $r['tr'] : 0;
            $rbr = ($r['br'] ?? '') !== '' ? $r['br'] : 0;
            $rbl = ($r['bl'] ?? '') !== '' ? $r['bl'] : 0;
            if (($rtl + $rtr + $rbr + $rbl) > 0) {
                $ru    = $r['unit'] ?? 'px';
                $css[] = "border-radius:{$rtl}{$ru} {$rtr}{$ru} {$rbr}{$ru} {$rbl}{$ru}";
            }
        }

        // Shadow
        $sh = $s['shadow'] ?? [];
        if (!empty($sh['enabled'])) {
            $inset = !empty($sh['inset']) ? 'inset ' : '';
            $css[] = "box-shadow:{$inset}{$sh['x']}px {$sh['y']}px {$sh['blur']}px {$sh['spread']}px {$sh['color']}";
        }

        // Spacing desktop — longhand per side, skipping empty ones (see
        // pbSpacingLonghand() above).
        $mCss = pbSpacingLonghand($adv['margin'] ?? null, 'margin');
        if ($mCss !== '') $css[] = $mCss;
        $pCss = pbSpacingLonghand($adv['padding'] ?? null, 'padding');
        if ($pCss !== '') $css[] = $pCss;

        // Content width boxed — MUST come after the margin block above, same
        // reason as the stretch-row block below: margin-left/-right here
        // (the "auto" that centers the box) used to run BEFORE the general
        // margin block, so a container with any real (even zero)
        // advanced.margin-left/-right value silently overwrote just one side
        // of the centering — e.g. margin-left:auto got replaced by
        // margin-left:0px while margin-right:auto survived, so the box never
        // shifted left to center and all the leftover space piled up on the
        // right instead, making the whole page look left-anchored with the
        // right side empty. 1140px matches real Elementor's own default
        // boxed content width (Site Settings > Layout > Content Width).
        if (($l['contentWidth'] ?? 'full') === 'boxed' && empty($l['stretchRows'])) {
            $maxW  = $l['boxedMaxWidth'] ?? 1140;
            $css[] = "max-width:{$maxW}px";
            $css[] = 'margin-left:auto';
            $css[] = 'margin-right:auto';
        }

        // Stretch row — MUST come after the margin block above, not before:
        // $css is joined into one style="" string, and when a property is
        // declared twice in the same style attribute, CSS takes the LAST
        // one. This used to run before the margin block, so a container
        // with its own real (even zero) advanced.margin-left/-right value
        // silently overwrote the viewport-breakout margin-left/-right below
        // with e.g. "margin-left:0px" — canceling the stretch on whichever
        // side(s) the margin happened to specify, producing an asymmetric,
        // overflowing box instead of a clean full-bleed row. Horizontal
        // margin is exactly what "stretch to viewport edge" means to
        // override, so running this block last (letting it always win) is
        // correct — top/bottom margin from the block above is untouched.
        if (!empty($l['stretchRows']) && $depth === 0) {
            // var(--pb-vw100), not literal 100vw — 100vw is defined
            // relative to the initial containing block, which on most
            // browsers INCLUDES the vertical scrollbar's width, while
            // document.documentElement.clientWidth (and every plain %
            // value elsewhere on this page) excludes it. Using raw 100vw
            // here left a several-px gap between this "full-bleed" row and
            // the real edge of the page on both sides — invisible on its
            // own, but enough to push a border-radius corner completely
            // off-screen. render.blade.php sets --pb-vw100 in <head> (with
            // 100vw as the graceful no-JS fallback) to the true, scrollbar-
            // excluded width.
            $css[] = 'width:var(--pb-vw100,100vw)';
            $css[] = 'margin-left:calc((100% - var(--pb-vw100,100vw)) / 2)';
            $css[] = 'margin-right:calc((100% - var(--pb-vw100,100vw)) / 2)';
            $css[] = 'max-width:none';
            $css[] = 'position:relative';
        }

        // Align-self
        $alignSelf = $adv['alignSelf'] ?? 'auto';
        if ($alignSelf !== 'auto') $css[] = 'align-self:' . $alignSelf;

        // Order
        if (!empty($adv['order'])) $css[] = 'order:' . (int)$adv['order'];

        // Flex-size
        $flexSize = $adv['flexSize'] ?? 'default';
        if      ($flexSize === 'grow')   $css[] = 'flex:1 1 auto';
        elseif  ($flexSize === 'shrink') $css[] = 'flex:0 1 auto';
        elseif  ($flexSize === 'none')   $css[] = 'flex:0 0 auto';
        elseif  ($flexSize === 'custom' && !empty($adv['flexCustom'])) {
            $fc    = $adv['flexCustom'];
            $css[] = "flex:{$fc['grow']} {$fc['shrink']} {$fc['basis']}";
        }

        // Position
        $pos = $adv['position'] ?? 'default';
        if ($pos !== 'default') {
            $css[] = 'position:' . $pos;
            if ($pos === 'sticky') $css[] = 'top:' . ($adv['stickyOffset'] ?? 0) . 'px';
        }

        // Z-index
        $zi = $adv['zIndex'] ?? 0;
        if ($zi !== 0 && $zi !== '') $css[] = 'z-index:' . (int)$zi;

        // Overflow
        if (($adv['overflow'] ?? '') === 'hidden') $css[] = 'overflow:hidden';

        // Transform
        $tr         = $adv['transform'] ?? [];
        $transforms = [];
        if (!empty($tr['rotate']))                          $transforms[] = "rotate({$tr['rotate']}deg)";
        if (!empty($tr['rotateX']))                         $transforms[] = "rotateX({$tr['rotateX']}deg)";
        if (!empty($tr['rotateY']))                         $transforms[] = "rotateY({$tr['rotateY']}deg)";
        if (!empty($tr['skewX']))                           $transforms[] = "skewX({$tr['skewX']}deg)";
        if (!empty($tr['skewY']))                           $transforms[] = "skewY({$tr['skewY']}deg)";
        if (($tr['scaleX'] ?? 1) != 1 || ($tr['scaleY'] ?? 1) != 1)
            $transforms[] = "scale({$tr['scaleX']},{$tr['scaleY']})";
        if (!empty($tr['offsetX']) || !empty($tr['offsetY']))
            $transforms[] = "translate(" . ($tr['offsetX'] ?? 0) . "px," . ($tr['offsetY'] ?? 0) . "px)";
        if (!empty($tr['flipH'])) $transforms[] = 'scaleX(-1)';
        if (!empty($tr['flipV'])) $transforms[] = 'scaleY(-1)';
        if ($transforms) $css[] = 'transform:' . implode(' ', $transforms);

        return implode(';', array_filter($css));
    }
}

// ── WIDGET RENDERER ───────────────────────────────────────────────────────
if (!function_exists('pbRenderWidget')) {
    function pbRenderWidget(array $widget): string {
        $wType    = $widget['widget']   ?? 'html';
        $content  = $widget['content']  ?? [];
        $adv      = $widget['advanced'] ?? [];
        $id       = $widget['id']       ?? '';
        $cssId    = $adv['cssId']       ?? '';
        $cssClass = $adv['cssClass']    ?? '';

        $hideClasses = '';
        if (!empty($adv['hideDesktop'])) $hideClasses .= ' pb-hide-desktop';
        if (!empty($adv['hideTablet']))  $hideClasses .= ' pb-hide-tablet';
        if (!empty($adv['hideMobile']))  $hideClasses .= ' pb-hide-mobile';

        $idAttr   = $cssId ? ' id="' . htmlspecialchars($cssId) . '"' : '';
        $allClass = trim('pb-widget ' . $cssClass . $hideClasses);

        // اعمال padding و margin ویجت از widget.style (مانند generateWidgetStyle در JS)
        $wStyle    = $widget['style'] ?? [];
        $wPadCss   = pbSpacingLonghand($wStyle['padding'] ?? null, 'padding');
        $wMarCss   = pbSpacingLonghand($wStyle['margin']  ?? null, 'margin');

        // Border + Shadow (heading's Advanced tab, 3rd item) — same field
        // shapes/logic as renderContainer()'s own border+shadow block above,
        // just applied to $wStyle (widget.style) instead of the container's
        // $s. Only heading exposes UI for these right now, but reading them
        // generically off any widget's style.border/.shadow costs nothing
        // for widgets that don't (they're just absent/type:'none').
        $wBorderCss = [];
        $wb = $wStyle['border'] ?? [];
        $wbType = $wb['type'] ?? 'none';
        if ($wbType !== 'none') {
            $wBorderCss[] = 'border-style:'        . $wbType;
            $wBorderCss[] = 'border-color:'        . ($wb['color']           ?? '#e5e7eb');
            $wBorderCss[] = 'border-top-width:'    . ($wb['width']['top']    ?? 0) . 'px';
            $wBorderCss[] = 'border-right-width:'  . ($wb['width']['right']  ?? 0) . 'px';
            $wBorderCss[] = 'border-bottom-width:' . ($wb['width']['bottom'] ?? 0) . 'px';
            $wBorderCss[] = 'border-left-width:'   . ($wb['width']['left']   ?? 0) . 'px';
        }
        $wr = $wb['radius'] ?? [];
        if (!empty($wr)) {
            $wrtl = ($wr['tl'] ?? '') !== '' ? $wr['tl'] : 0;
            $wrtr = ($wr['tr'] ?? '') !== '' ? $wr['tr'] : 0;
            $wrbr = ($wr['br'] ?? '') !== '' ? $wr['br'] : 0;
            $wrbl = ($wr['bl'] ?? '') !== '' ? $wr['bl'] : 0;
            if (($wrtl + $wrtr + $wrbr + $wrbl) > 0) {
                $wru = $wr['unit'] ?? 'px';
                $wBorderCss[] = "border-radius:{$wrtl}{$wru} {$wrtr}{$wru} {$wrbr}{$wru} {$wrbl}{$wru}";
            }
        }
        $wsh = $wStyle['shadow'] ?? [];
        if (!empty($wsh['enabled'])) {
            $wInset = !empty($wsh['inset']) ? 'inset ' : '';
            $wBorderCss[] = "box-shadow:{$wInset}" . ($wsh['x'] ?? 0) . 'px ' . ($wsh['y'] ?? 4) . 'px ' . ($wsh['blur'] ?? 16) . 'px ' . ($wsh['spread'] ?? 0) . 'px ' . ($wsh['color'] ?? 'rgba(0,0,0,0.1)');
        }

        $wInline   = implode(';', array_filter([$wMarCss, $wPadCss, implode(';', $wBorderCss)]));
        $styleAttr = $wInline ? ' style="' . $wInline . '"' : '';

        $html     = "<div{$idAttr} class=\"{$allClass}\"{$styleAttr} data-container-id=\"" . htmlspecialchars($id) . "\">\n";

        switch ($wType) {
            case 'heading':
                $tag    = in_array($content['tag'] ?? 'h2', ['h1','h2','h3','h4','h5','h6']) ? ($content['tag'] ?? 'h2') : 'h2';
                // empty color = no inline color at all, so the heading inherits
                // the theme's own text color via normal CSS cascade.
                $color  = $content['color'] ?? '';
                $align  = htmlspecialchars($content['align']      ?? 'right');
                $weight = (int)($content['fontWeight'] ?? 700);
                $text   = htmlspecialchars($content['text'] ?? '');

                // fontSize/lineHeight/letterSpacing/wordSpacing are {value,unit}
                // arrays (matching the editor's Style-tab sliders); fontSize
                // also accepts a lone number for pre-{value,unit} legacy data.
                // ⚠️ always ?? for possibly-missing array keys here, never ?: —
                // this exact class of bug (Elvis operator on an undefined key,
                // escalated to a fatal 500 by this app's error handler) already
                // bit BUG-06's grid renderer once; repeated it here with
                // $raw['unit'] on data missing that key entirely (e.g. the
                // editor UI can produce {value:X} with no unit when starting
                // from legacy non-array data) until this fix.
                $readSize = function ($field, string $fallbackUnit) use ($content) {
                    $raw = $content[$field] ?? null;
                    if (is_array($raw)) {
                        $value = $raw['value'] ?? '';
                        if ($value === '' || $value === null) return null;
                        $unit = $raw['unit'] ?? '';
                        return $value . ($unit !== '' ? $unit : $fallbackUnit);
                    }
                    return is_numeric($raw) ? $raw . $fallbackUnit : null;
                };
                $size          = $readSize('fontSize', 'px') ?? '32px';
                $lineHeightCss = $readSize('lineHeight', 'px');
                $letterSpacingCss = $readSize('letterSpacing', 'px');
                $wordSpacingCss   = $readSize('wordSpacing', 'px');

                $hStyle = "text-align:{$align};font-size:{$size};font-weight:{$weight};margin:0";
                if ($color !== '') $hStyle = "color:" . htmlspecialchars($color) . ";" . $hStyle;
                if (!empty($content['fontFamily']))      $hStyle .= ";font-family:'" . htmlspecialchars($content['fontFamily']) . "',Vazirmatn,sans-serif";
                if (!empty($content['textTransform']))  $hStyle .= ';text-transform:' . htmlspecialchars($content['textTransform']);
                if (!empty($content['fontStyle']))       $hStyle .= ';font-style:' . htmlspecialchars($content['fontStyle']);
                if (!empty($content['textDecoration']))  $hStyle .= ';text-decoration:' . htmlspecialchars($content['textDecoration']);
                if ($lineHeightCss !== null)    $hStyle .= ';line-height:' . htmlspecialchars($lineHeightCss);
                if ($letterSpacingCss !== null) $hStyle .= ';letter-spacing:' . htmlspecialchars($letterSpacingCss);
                if ($wordSpacingCss !== null)   $hStyle .= ';word-spacing:' . htmlspecialchars($wordSpacingCss);
                if (!empty($content['blendMode']))       $hStyle .= ';mix-blend-mode:' . htmlspecialchars($content['blendMode']);
                $hShadow = $content['textShadow'] ?? null;
                if (!empty($hShadow['enabled'])) {
                    $hStyle .= ';text-shadow:' . (int)($hShadow['offsetX'] ?? 0) . 'px ' . (int)($hShadow['offsetY'] ?? 0) . 'px '
                             . (int)($hShadow['blur'] ?? 0) . 'px ' . htmlspecialchars($hShadow['color'] ?? 'rgba(0,0,0,0.3)');
                }

                $html  .= "<{$tag} style=\"{$hStyle}\">{$text}</{$tag}>\n";
                break;

            case 'text':
                $color = htmlspecialchars($content['color']      ?? '#374151');
                $align = htmlspecialchars($content['align']      ?? 'right');
                $size  = (int)($content['fontSize']   ?? 16);
                $lh    = number_format((float)($content['lineHeight'] ?? 1.8), 1);
                $text  = nl2br(htmlspecialchars($content['text'] ?? ''));
                $html .= "<p style=\"color:{$color};text-align:{$align};font-size:{$size}px;line-height:{$lh};margin:0\">{$text}</p>\n";
                break;

            case 'html':
                $html .= ($content['html'] ?? '') . "\n";
                break;

            case 'richtext':
                // محتوای HTML ذخیره‌شده توسط TinyMCE را مستقیماً رندر می‌کنیم
                // توجه: محتوا قبلاً توسط TinyMCE sanitize شده است
                $rtHtml = $content['html'] ?? '';
                if ($rtHtml !== '') {
                    $html .= "<div class=\"pb-richtext\" style=\"direction:rtl;text-align:right;line-height:1.8;font-family:Vazirmatn,Tahoma,sans-serif\">"
                           . $rtHtml
                           . "</div>\n";
                }
                break;

            case 'button':
                $btnText = htmlspecialchars($content['text']         ?? 'کلیک کنید');
                $url     = htmlspecialchars($content['url']          ?? '#');
                $target  = htmlspecialchars($content['target']       ?? '_self');
                $align   = htmlspecialchars($content['align']        ?? 'center');
                $bg      = htmlspecialchars($content['bgColor']      ?? '#6366f1');
                $tc      = htmlspecialchars($content['textColor']    ?? '#ffffff');
                $px      = (int)($content['paddingX']     ?? 24);
                $py      = (int)($content['paddingY']     ?? 12);
                $radius  = (int)($content['borderRadius'] ?? 8);
                $size    = (int)($content['fontSize']     ?? 14);
                $html   .= "<div style=\"text-align:{$align}\">"
                         . "<a href=\"{$url}\" target=\"{$target}\" "
                         . "style=\"display:inline-block;background:{$bg};color:{$tc};"
                         . "padding:{$py}px {$px}px;border-radius:{$radius}px;"
                         . "font-size:{$size}px;text-decoration:none;font-weight:600\">{$btnText}</a></div>\n";
                break;

            case 'image':
                $src    = $content['src']        ?? '';
                $alt    = htmlspecialchars($content['alt']        ?? '');
                $align  = htmlspecialchars($content['align']      ?? 'center');
                $width  = htmlspecialchars($content['width']      ?? '100%');
                $link   = $content['link']       ?? '';
                $lTarget = htmlspecialchars($content['linkTarget'] ?? '_self');
                if ($src) {
                    $imgTag = '<img src="' . htmlspecialchars($src) . "\" alt=\"{$alt}\""
                            . " style=\"max-width:{$width};height:auto;display:inline-block\">";
                    if ($link) {
                        $html .= "<div style=\"text-align:{$align}\">"
                               . '<a href="' . htmlspecialchars($link) . "\" target=\"{$lTarget}\">{$imgTag}</a></div>\n";
                    } else {
                        $html .= "<div style=\"text-align:{$align}\">{$imgTag}</div>\n";
                    }
                }
                break;

            case 'video':
                $src      = $content['src']      ?? '';
                $vType    = $content['type']     ?? 'url';
                $align    = htmlspecialchars($content['align']    ?? 'center');
                $width    = htmlspecialchars($content['width']    ?? '100%');
                $autoplay = !empty($content['autoplay']);
                $loop     = !empty($content['loop']);
                $muted    = !empty($content['muted']) || $autoplay;
                $controls = ($content['controls'] ?? true) !== false;
                if ($src) {
                    $html .= "<div style=\"text-align:{$align}\">";
                    if ($vType === 'youtube') {
                        preg_match(
                            '/(?:youtu\.be\/|youtube\.com\/(?:watch\?v=|embed\/|shorts\/))([A-Za-z0-9_-]{11})/',
                            $src,
                            $m
                        );
                        if (!empty($m[1])) {
                            $params = [];
                            if ($autoplay) $params[] = 'autoplay=1';
                            if ($loop)     $params[] = 'loop=1&playlist=' . $m[1];
                            if ($muted)    $params[] = 'mute=1';
                            $qs       = $params ? '?' . implode('&', $params) : '';
                            $embedUrl = htmlspecialchars('https://www.youtube.com/embed/' . $m[1] . $qs);
                            $html .= "<iframe src=\"{$embedUrl}\""
                                   . " style=\"width:{$width};height:315px;border:0;border-radius:6px\""
                                   . " allowfullscreen loading=\"lazy\"></iframe>";
                        }
                    } else {
                        $attrs  = $autoplay ? ' autoplay'  : '';
                        $attrs .= $loop     ? ' loop'      : '';
                        $attrs .= $muted    ? ' muted'     : '';
                        $attrs .= $controls ? ' controls'  : '';
                        $attrs .= ' playsinline';
                        $html  .= "<video{$attrs} style=\"max-width:{$width};height:auto\">"
                               .  '<source src="' . htmlspecialchars($src) . '">'
                               .  "</video>";
                    }
                    $html .= "</div>\n";
                }
                break;

            case 'divider':
                $color  = htmlspecialchars($content['color']     ?? '#e5e7eb');
                $thick  = (int)($content['thickness'] ?? 1);
                $dStyle = htmlspecialchars($content['style']     ?? 'solid');
                $width  = htmlspecialchars($content['width']     ?? '100%');
                $align  = $content['align'] ?? 'center';
                $margin = $align === 'right' ? '0 0 0 auto' : ($align === 'left' ? '0 auto 0 0' : '0 auto');
                $html  .= "<div style=\"padding:8px\">"
                        . "<hr style=\"border:none;border-top:{$thick}px {$dStyle} {$color};"
                        . "width:{$width};margin:{$margin};display:block\">"
                        . "</div>\n";
                break;

            case 'spacer':
                $height = (int)($content['height'] ?? 40);
                $html  .= "<div style=\"height:{$height}px\"></div>\n";
                break;

            case 'icon':
                $iconClass = htmlspecialchars($content['icon']   ?? 'fa-solid fa-star');
                $iconColor = htmlspecialchars($content['color']  ?? '#6366f1');
                $iconSize  = (int)($content['size']  ?? 48);
                $align     = htmlspecialchars($content['align']  ?? 'center');
                $link      = $content['link'] ?? '';
                $lTarget   = htmlspecialchars($content['linkTarget'] ?? '_self');
                $iconTag   = "<i class=\"{$iconClass}\" style=\"font-size:{$iconSize}px;color:{$iconColor}\"></i>";
                if ($link) $iconTag = '<a href="' . htmlspecialchars($link) . "\" target=\"{$lTarget}\">{$iconTag}</a>";
                $html .= "<div style=\"text-align:{$align};padding:12px\">{$iconTag}</div>\n";
                break;

            case 'alert':
                $alertType  = $content['type']  ?? 'info';
                $alertTitle = htmlspecialchars($content['title'] ?? 'توجه');
                $alertText  = htmlspecialchars($content['text']  ?? '');
                $alertCfg   = [
                    'info'    => ['bg'=>'#eff6ff','border'=>'#3b82f6','text'=>'#1d4ed8','icon'=>'fa-solid fa-circle-info'],
                    'success' => ['bg'=>'#f0fdf4','border'=>'#22c55e','text'=>'#15803d','icon'=>'fa-solid fa-circle-check'],
                    'warning' => ['bg'=>'#fffbeb','border'=>'#f59e0b','text'=>'#b45309','icon'=>'fa-solid fa-triangle-exclamation'],
                    'danger'  => ['bg'=>'#fef2f2','border'=>'#ef4444','text'=>'#b91c1c','icon'=>'fa-solid fa-circle-xmark'],
                ];
                $cfg = $alertCfg[$alertType] ?? $alertCfg['info'];
                $dismissBtn = !empty($content['dismissible'])
                    ? "<button onclick=\"this.closest('.pb-alert').remove()\" style=\"margin-right:auto;background:none;border:none;cursor:pointer;color:{$cfg['text']};font-size:18px;line-height:1;padding:0\">&times;</button>"
                    : '';
                $html .= "<div class=\"pb-alert\" style=\"background:{$cfg['bg']};border-right:4px solid {$cfg['border']};border-radius:6px;padding:12px 16px;display:flex;gap:10px;align-items:flex-start\">"
                       . "<i class=\"{$cfg['icon']}\" style=\"color:{$cfg['border']};font-size:16px;margin-top:2px\"></i>"
                       . "<div style=\"flex:1\"><div style=\"font-weight:700;color:{$cfg['text']};font-size:14px\">{$alertTitle}</div>"
                       . "<div style=\"color:{$cfg['text']};font-size:13px;margin-top:4px;opacity:.85\">{$alertText}</div></div>"
                       . $dismissBtn . "</div>\n";
                break;

            case 'star-rating':
                $rating   = (float)($content['rating']   ?? 4);
                $maxStars = (int)($content['maxStars']   ?? 5);
                $color    = htmlspecialchars($content['color']    ?? '#f59e0b');
                $size     = (int)($content['size']    ?? 24);
                $align    = htmlspecialchars($content['align']    ?? 'right');
                $label    = htmlspecialchars($content['label']    ?? '');
                $labelPos = $content['labelPos'] ?? 'right';
                $stars = '';
                for ($i = 0; $i < $maxStars; $i++) {
                    $cls = $i < $rating ? 'fa-solid fa-star' : 'fa-regular fa-star';
                    $clr = $i < $rating ? $color : '#d1d5db';
                    $stars .= "<i class=\"{$cls}\" style=\"color:{$clr};font-size:{$size}px\"></i>";
                }
                $justify = $align === 'left' ? 'flex-start' : ($align === 'right' ? 'flex-end' : 'center');
                $labelHtml = $label ? "<span style=\"font-size:13px;color:#6b7280\">{$label}</span>" : '';
                $inner = ($labelPos === 'left' && $label ? $labelHtml : '') . $stars . ($labelPos !== 'left' && $label ? $labelHtml : '');
                $html .= "<div style=\"display:flex;align-items:center;gap:8px;justify-content:{$justify};padding:8px\">{$inner}</div>\n";
                break;

            case 'counter':
                $number   = (int)($content['number']   ?? 0);
                $prefix   = htmlspecialchars($content['prefix']   ?? '');
                $suffix   = htmlspecialchars($content['suffix']   ?? '');
                $title    = htmlspecialchars($content['title']    ?? '');
                $color    = htmlspecialchars($content['color']    ?? '#6366f1');
                $tColor   = htmlspecialchars($content['titleColor'] ?? '#374151');
                $fSize    = (int)($content['fontSize'] ?? 48);
                $tfSize   = (int)($content['titleFontSize'] ?? 16);
                $align    = htmlspecialchars($content['align']    ?? 'center');
                $duration = (int)($content['duration'] ?? 2000);
                $counterId = 'counter_' . substr(str_replace([' ','.'], '_', $id), 0, 20);
                $html .= "<div style=\"text-align:{$align};padding:12px\">"
                       . "<div id=\"{$counterId}\" data-target=\"{$number}\" data-duration=\"{$duration}\""
                       . " style=\"font-size:{$fSize}px;font-weight:700;color:{$color}\">{$prefix}{$number}{$suffix}</div>"
                       . ($title ? "<div style=\"font-size:{$tfSize}px;color:{$tColor};margin-top:6px\">{$title}</div>" : '')
                       . "</div>\n";
                break;

            case 'audio':
                $src      = $content['src']      ?? '';
                $controls = ($content['controls']  ?? true) !== false;
                $autoplay = !empty($content['autoplay']);
                $loop     = !empty($content['loop']);
                $width    = htmlspecialchars($content['width'] ?? '100%');
                if ($src) {
                    $attrs  = $controls ? ' controls' : '';
                    $attrs .= $autoplay ? ' autoplay' : '';
                    $attrs .= $loop    ? ' loop' : '';
                    $html  .= "<div style=\"padding:8px\"><audio{$attrs} style=\"width:{$width}\">"
                           .  '<source src="' . htmlspecialchars($src) . '">'
                           .  "</audio></div>\n";
                }
                break;

            case 'menu-anchor':
                $anchorId = htmlspecialchars($content['anchorId'] ?? $id);
                $html .= "<div id=\"{$anchorId}\" style=\"position:absolute;top:-80px\"></div>\n";
                break;

            case 'image-box':
                $src      = $content['src']       ?? '';
                $alt      = htmlspecialchars($content['alt']       ?? '');
                $title    = htmlspecialchars($content['title']     ?? '');
                $text     = htmlspecialchars($content['text']      ?? '');
                $tag      = in_array($content['titleTag'] ?? 'h3', ['h1','h2','h3','h4','h5','h6']) ? ($content['titleTag'] ?? 'h3') : 'h3';
                $imgWidth = htmlspecialchars($content['imgWidth']  ?? '100%');
                $imgPos   = $content['imgPos'] ?? 'top';
                $align    = htmlspecialchars($content['align']     ?? 'center');
                $tColor   = htmlspecialchars($content['titleColor'] ?? '#1e293b');
                $txColor  = htmlspecialchars($content['textColor']  ?? '#6b7280');
                $tSize    = (int)($content['titleSize'] ?? 20);
                $txSize   = (int)($content['textSize']  ?? 14);
                $link     = $content['link'] ?? '';
                $lTarget  = htmlspecialchars($content['linkTarget'] ?? '_self');
                $imgTag   = $src ? "<img src=\"" . htmlspecialchars($src) . "\" alt=\"{$alt}\" style=\"max-width:{$imgWidth};border-radius:6px;display:block\">" : '';
                $textContent = "<{$tag} style=\"font-size:{$tSize}px;font-weight:700;color:{$tColor};margin:0 0 8px\">{$title}</{$tag}>"
                             . "<p style=\"font-size:{$txSize}px;color:{$txColor};margin:0\">{$text}</p>";
                if (in_array($imgPos, ['left', 'right'], true) && $imgTag) {
                    $flexDir = $imgPos === 'right' ? 'row-reverse' : 'row';
                    $inner = "<div style=\"display:flex;gap:14px;align-items:center;flex-direction:{$flexDir}\">"
                           . "<div style=\"flex-shrink:0\">{$imgTag}</div>"
                           . "<div>{$textContent}</div>"
                           . "</div>";
                } else {
                    $imgStyle = $imgTag ? str_replace('display:block', 'display:block;margin-left:auto;margin-right:auto;margin-bottom:10px', $imgTag) : '';
                    $inner = $imgStyle . $textContent;
                }
                if ($link) $inner = '<a href="' . htmlspecialchars($link) . "\" target=\"{$lTarget}\" style=\"text-decoration:none\">{$inner}</a>";
                $html .= "<div style=\"text-align:{$align};padding:12px\">{$inner}</div>\n";
                break;

            case 'icon-box':
                $icon      = htmlspecialchars($content['icon']      ?? 'fa-solid fa-rocket');
                $iconColor = htmlspecialchars($content['iconColor'] ?? '#6366f1');
                $iconSize  = (int)($content['iconSize'] ?? 40);
                $iconBg    = htmlspecialchars($content['iconBg']    ?? '');
                $iconBgR   = (int)($content['iconBgRadius'] ?? 50);
                $title     = htmlspecialchars($content['title']     ?? '');
                $text      = htmlspecialchars($content['text']      ?? '');
                $tag       = in_array($content['titleTag'] ?? 'h3', ['h1','h2','h3','h4','h5','h6']) ? ($content['titleTag'] ?? 'h3') : 'h3';
                $tColor    = htmlspecialchars($content['titleColor'] ?? '#1e293b');
                $txColor   = htmlspecialchars($content['textColor']  ?? '#6b7280');
                $tSize     = (int)($content['titleSize'] ?? 20);
                $txSize    = (int)($content['textSize']  ?? 14);
                $align     = htmlspecialchars($content['align']     ?? 'center');
                $link      = $content['link'] ?? '';
                $lTarget   = htmlspecialchars($content['linkTarget'] ?? '_self');
                $iconStyle = "font-size:{$iconSize}px;color:{$iconColor}";
                if ($iconBg) $iconStyle .= ";background:{$iconBg};padding:12px;border-radius:{$iconBgR}%";
                $inner = "<div style=\"margin-bottom:12px\"><i class=\"{$icon}\" style=\"{$iconStyle}\"></i></div>"
                       . "<{$tag} style=\"font-size:{$tSize}px;font-weight:700;color:{$tColor};margin:0 0 8px\">{$title}</{$tag}>"
                       . "<p style=\"font-size:{$txSize}px;color:{$txColor};margin:0\">{$text}</p>";
                if ($link) $inner = '<a href="' . htmlspecialchars($link) . "\" target=\"{$lTarget}\" style=\"text-decoration:none\">{$inner}</a>";
                $html .= "<div style=\"text-align:{$align};padding:12px\">{$inner}</div>\n";
                break;

            case 'icon-list':
                $items    = $content['items']    ?? [];
                $iconSize = (int)($content['iconSize'] ?? 16);
                $textSize = (int)($content['textSize'] ?? 14);
                $txColor  = htmlspecialchars($content['textColor']  ?? '#374151');
                $spacing  = (int)($content['spacing'] ?? 10);
                $divider  = !empty($content['divider']);
                $divClr   = htmlspecialchars($content['dividerColor'] ?? '#e5e7eb');
                $rows = '';
                foreach ($items as $idx => $item) {
                    $iIcon  = htmlspecialchars($item['icon']  ?? 'fa-solid fa-check');
                    $iColor = htmlspecialchars($item['color'] ?? '#6366f1');
                    $iText  = htmlspecialchars($item['text']  ?? '');
                    $border = ($divider && $idx < count($items) - 1) ? ";border-bottom:1px solid {$divClr}" : '';
                    $rows .= "<div style=\"display:flex;align-items:center;gap:8px;padding:{$spacing}px 0{$border}\">"
                           . "<i class=\"{$iIcon}\" style=\"color:{$iColor};font-size:{$iconSize}px;min-width:{$iconSize}px\"></i>"
                           . "<span style=\"font-size:{$textSize}px;color:{$txColor}\">{$iText}</span>"
                           . "</div>";
                }
                $html .= "<div style=\"padding:8px\">{$rows}</div>\n";
                break;

            case 'progress-bar':
                $items     = $content['items']      ?? [];
                $height    = (int)($content['height']    ?? 12);
                $radius    = (int)($content['borderRadius'] ?? 6);
                $bgColor   = htmlspecialchars($content['bgColor']    ?? '#e5e7eb');
                $labelClr  = htmlspecialchars($content['labelColor'] ?? '#374151');
                $labelSize = (int)($content['labelSize'] ?? 13);
                $showPct   = ($content['showPercent'] ?? true) !== false;
                $bars = '';
                foreach ($items as $item) {
                    $label    = htmlspecialchars($item['label'] ?? '');
                    $value    = min(100, max(0, (int)($item['value'] ?? 0)));
                    $barColor = htmlspecialchars($item['color'] ?? '#6366f1');
                    $pctHtml  = $showPct ? "<span style=\"font-size:{$labelSize}px;color:{$barColor};font-weight:600\">{$value}%</span>" : '';
                    $bars .= "<div style=\"margin-bottom:12px\">"
                           . "<div style=\"display:flex;justify-content:space-between;margin-bottom:5px\">"
                           . "<span style=\"font-size:{$labelSize}px;color:{$labelClr};font-weight:600\">{$label}</span>{$pctHtml}</div>"
                           . "<div style=\"background:{$bgColor};border-radius:{$radius}px;height:{$height}px;overflow:hidden\">"
                           . "<div style=\"width:{$value}%;height:100%;background:{$barColor};border-radius:{$radius}px\"></div>"
                           . "</div></div>";
                }
                $html .= "<div style=\"padding:8px\">{$bars}</div>\n";
                break;

            case 'testimonial':
                $tText    = htmlspecialchars($content['text']        ?? '');
                $tName    = htmlspecialchars($content['name']        ?? '');
                $tRole    = htmlspecialchars($content['role']        ?? '');
                $tAvatar  = htmlspecialchars($content['avatar']      ?? '');
                $tRating  = (int)($content['rating']   ?? 5);
                $showR    = ($content['showRating'] ?? true) !== false;
                $tAlign   = htmlspecialchars($content['align']       ?? 'center');
                $tBg      = htmlspecialchars($content['bgColor']     ?? '#f8fafc');
                $tBorder  = htmlspecialchars($content['borderColor'] ?? '#e2e8f0');
                $tTxtClr  = htmlspecialchars($content['textColor']   ?? '#374151');
                $tNameClr = htmlspecialchars($content['nameColor']   ?? '#1e293b');
                $tRoleClr = htmlspecialchars($content['roleColor']   ?? '#6b7280');
                $starsHtml = '';
                if ($showR) {
                    for ($i = 0; $i < 5; $i++) {
                        $cls = $i < $tRating ? 'fa-solid fa-star' : 'fa-regular fa-star';
                        $clr = $i < $tRating ? '#f59e0b' : '#d1d5db';
                        $starsHtml .= "<i class=\"{$cls}\" style=\"color:{$clr};font-size:14px\"></i>";
                    }
                    $starsHtml = "<div style=\"margin-bottom:10px\">{$starsHtml}</div>";
                }
                $avatarHtml = $tAvatar
                    ? "<div style=\"margin-bottom:10px\"><img src=\"{$tAvatar}\" alt=\"{$tName}\" style=\"width:56px;height:56px;border-radius:50%;object-fit:cover;border:2px solid #e5e7eb\"></div>"
                    : '';
                $html .= "<div style=\"background:{$tBg};border:1px solid {$tBorder};border-radius:10px;padding:20px;text-align:{$tAlign}\">"
                       . "<div style=\"font-size:32px;color:#94a3b8;margin-bottom:8px\">&#8220;</div>"
                       . "<p style=\"color:{$tTxtClr};font-size:15px;line-height:1.7;margin:0 0 12px\">{$tText}</p>"
                       . $starsHtml
                       . $avatarHtml
                       . "<div style=\"font-weight:700;color:{$tNameClr};font-size:14px\">{$tName}</div>"
                       . "<div style=\"color:{$tRoleClr};font-size:12px;margin-top:3px\">{$tRole}</div>"
                       . "</div>\n";
                break;

            case 'social-icons':
                $items    = $content['items']  ?? [];
                $size     = (int)($content['size']    ?? 36);
                $spacing  = (int)($content['spacing'] ?? 8);
                $style    = $content['style']  ?? 'filled';
                $align    = $content['align']  ?? 'center';
                $radius   = (int)($content['borderRadius'] ?? 8);
                $justify  = $align === 'left' ? 'flex-start' : ($align === 'right' ? 'flex-end' : 'center');
                $iconMap  = ['instagram'=>'fa-brands fa-instagram','telegram'=>'fa-brands fa-telegram','whatsapp'=>'fa-brands fa-whatsapp','twitter'=>'fa-brands fa-x-twitter','facebook'=>'fa-brands fa-facebook-f','linkedin'=>'fa-brands fa-linkedin-in','youtube'=>'fa-brands fa-youtube','github'=>'fa-brands fa-github'];
                $icons = '';
                foreach ($items as $item) {
                    $platform  = $item['platform'] ?? 'instagram';
                    $url       = htmlspecialchars($item['url']   ?? '#');
                    $itemColor = htmlspecialchars($item['color'] ?? '#6366f1');
                    $faIcon    = $iconMap[$platform] ?? 'fa-brands fa-instagram';
                    if ($style === 'filled') {
                        $bgStyle  = "background:{$itemColor}";
                        $borderSt = ';border:none';
                        $textClr  = '#fff';
                    } elseif ($style === 'outline') {
                        $bgStyle  = 'background:transparent';
                        $borderSt = ";border:2px solid {$itemColor}";
                        $textClr  = $itemColor;
                    } else {
                        // minimal — icon only
                        $bgStyle  = 'background:transparent';
                        $borderSt = ';border:none';
                        $textClr  = $itemColor;
                    }
                    $icons .= "<a href=\"{$url}\" style=\"display:inline-flex;align-items:center;justify-content:center;width:{$size}px;height:{$size}px;{$bgStyle}{$borderSt};border-radius:{$radius}px;color:{$textClr};text-decoration:none\">"
                            . "<i class=\"{$faIcon}\" style=\"font-size:" . (int)round($size * .45) . "px\"></i></a>";
                }
                $html .= "<div style=\"display:flex;gap:{$spacing}px;flex-wrap:wrap;justify-content:{$justify};padding:8px\">{$icons}</div>\n";
                break;

            case 'google-map':
                $embedUrl = $content['embedUrl'] ?? '';
                $height   = (int)($content['height'] ?? 350);
                $address  = htmlspecialchars($content['address'] ?? '');
                if ($embedUrl) {
                    $html .= "<div style=\"overflow:hidden;border-radius:8px\">"
                           . "<iframe src=\"" . htmlspecialchars($embedUrl) . "\" width=\"100%\" height=\"{$height}\" style=\"border:0\" allowfullscreen loading=\"lazy\" referrerpolicy=\"no-referrer-when-downgrade\"></iframe>"
                           . "</div>\n";
                } elseif ($address) {
                    $qAddress = urlencode($address);
                    $html .= "<div style=\"overflow:hidden;border-radius:8px\">"
                           . "<iframe src=\"https://maps.google.com/maps?q={$qAddress}&output=embed\" width=\"100%\" height=\"{$height}\" style=\"border:0\" allowfullscreen loading=\"lazy\"></iframe>"
                           . "</div>\n";
                }
                break;

            case 'tabs':
                $items      = $content['items']       ?? [];
                $activeIdx  = (int)($content['activeTab']     ?? 0);
                $tabBg      = htmlspecialchars($content['tabBg']       ?? '#f1f5f9');
                $activeTabBg  = htmlspecialchars($content['activeTabBg']  ?? '#6366f1');
                $activeTabClr = htmlspecialchars($content['activeTabColor'] ?? '#ffffff');
                $tabColor   = htmlspecialchars($content['tabColor']    ?? '#374151');
                $contentBg  = htmlspecialchars($content['contentBg']   ?? '#ffffff');
                $radius     = (int)($content['borderRadius'] ?? 8);
                $tabUid     = 'tabs_' . substr($id, 0, 12);
                $tabBtns = $tabContents = '';
                foreach ($items as $i => $item) {
                    $lbl     = htmlspecialchars($item['label']   ?? "تب " . ($i + 1));
                    $cnt     = $item['content'] ?? '';
                    $isActive = $i === $activeIdx;
                    $tabBtns .= "<button onclick=\"pbSwitchTab('{$tabUid}', {$i}, this)\" data-tab=\"{$i}\""
                              . " data-active-bg=\"{$activeTabBg}\" data-inactive-bg=\"{$tabBg}\""
                              . " data-active-color=\"{$activeTabClr}\" data-inactive-color=\"{$tabColor}\""
                              . " data-active-weight=\"700\" data-inactive-weight=\"500\""
                              . " style=\"padding:8px 16px;cursor:pointer;border:none;background:".($isActive?$activeTabBg:$tabBg).";color:".($isActive?$activeTabClr:$tabColor).";border-radius:{$radius}px {$radius}px 0 0;font-size:13px;font-weight:".($isActive?700:500)."\">"
                              . $lbl . "</button>";
                    $tabContents .= "<div id=\"{$tabUid}_content_{$i}\" style=\"display:".($isActive?'block':'none').";padding:14px;font-size:14px;color:#374151\">{$cnt}</div>";
                }
                $html .= "<div style=\"font-family:inherit\">"
                       . "<div style=\"display:flex;gap:4px;flex-wrap:wrap\">{$tabBtns}</div>"
                       . "<div style=\"background:{$contentBg};border:1px solid {$activeTabBg};border-radius:0 {$radius}px {$radius}px {$radius}px;overflow:hidden\">{$tabContents}</div>"
                       . "</div>\n";
                break;

            case 'accordion':
                $items     = $content['items']     ?? [];
                $openFirst = ($content['openFirst'] ?? true) !== false;
                $iconOpen  = htmlspecialchars($content['iconOpen']   ?? 'fa-solid fa-minus');
                $iconClose = htmlspecialchars($content['iconClosed'] ?? 'fa-solid fa-plus');
                $hBg       = htmlspecialchars($content['headerBg']   ?? '#f8fafc');
                $hColor    = htmlspecialchars($content['headerColor'] ?? '#1e293b');
                $cBg       = htmlspecialchars($content['contentBg']  ?? '#ffffff');
                $cColor    = htmlspecialchars($content['contentColor'] ?? '#374151');
                $bColor    = htmlspecialchars($content['borderColor'] ?? '#e5e7eb');
                $radius    = (int)($content['borderRadius'] ?? 8);
                $accUid    = 'acc_' . substr($id, 0, 12);
                $rows = '';
                foreach ($items as $idx => $item) {
                    $isOpen   = $idx === 0 && $openFirst;
                    $title    = htmlspecialchars($item['title']   ?? '');
                    $cnt      = $item['content'] ?? '';
                    $rows .= "<div style=\"border-bottom:1px solid {$bColor}\">"
                           . "<div onclick=\"pbToggleAcc('{$accUid}_{$idx}',this)\" style=\"background:{$hBg};padding:12px 16px;font-size:14px;font-weight:600;color:{$hColor};cursor:pointer;display:flex;justify-content:space-between;align-items:center;user-select:none\">"
                           . "<span>{$title}</span>"
                           . "<i class=\"" . ($isOpen ? $iconOpen : $iconClose) . "\" style=\"font-size:12px;color:#6b7280\" data-icon-open=\"{$iconOpen}\" data-icon-close=\"{$iconClose}\"></i>"
                           . "</div>"
                           . "<div id=\"{$accUid}_{$idx}\" style=\"background:{$cBg};display:" . ($isOpen ? 'block' : 'none') . ";padding:12px 16px;font-size:13px;color:{$cColor}\">{$cnt}</div>"
                           . "</div>";
                }
                $html .= "<div style=\"border:1px solid {$bColor};border-radius:{$radius}px;overflow:hidden\">{$rows}</div>\n";
                break;

            case 'countdown':
                $targetDate = $content['targetDate'] ?? '';
                $targetTime = $content['targetTime'] ?? '23:59';
                $title      = htmlspecialchars($content['title']    ?? '');
                $bgColor    = htmlspecialchars($content['bgColor']  ?? '#6366f1');
                $textColor  = htmlspecialchars($content['textColor'] ?? '#ffffff');
                $labelColor = htmlspecialchars($content['labelColor'] ?? 'rgba(255,255,255,0.8)');
                $digitSize  = (int)($content['digitSize']  ?? 42);
                $labelSize  = (int)($content['labelSize']  ?? 12);
                $gap        = (int)($content['gap']        ?? 12);
                $radius     = (int)($content['borderRadius'] ?? 12);
                $cdUid      = 'cd_' . substr($id, 0, 12);
                $targetISO  = $targetDate ? $targetDate . 'T' . $targetTime . ':00' : '';
                $labels     = ['days'=>'روز','hours'=>'ساعت','minutes'=>'دقیقه','seconds'=>'ثانیه'];
                $blocks = '';
                foreach ($labels as $key => $lbl) {
                    $blocks .= "<div id=\"{$cdUid}_{$key}\" style=\"background:{$bgColor};color:{$textColor};border-radius:{$radius}px;padding:12px 16px;text-align:center;min-width:70px\">"
                             . "<div class=\"cd-digit\" style=\"font-size:{$digitSize}px;font-weight:700;line-height:1\">00</div>"
                             . "<div style=\"font-size:{$labelSize}px;color:{$labelColor};margin-top:4px\">{$lbl}</div>"
                             . "</div>";
                }
                $html .= ($title ? "<div style=\"text-align:center;font-size:16px;font-weight:600;margin-bottom:12px;color:#374151\">{$title}</div>" : '')
                       . "<div id=\"{$cdUid}\" data-target=\"{$targetISO}\" style=\"display:flex;gap:{$gap}px;justify-content:center;flex-wrap:wrap\">{$blocks}</div>\n";
                break;

            case 'image-gallery':
                $images  = $content['images']       ?? [];
                $columns = (int)($content['columns'] ?? 3);
                $gap     = (int)($content['gap']     ?? 12);
                $radius  = (int)($content['borderRadius'] ?? 8);
                $imgH    = (int)($content['imgHeight'] ?? 200);
                $lightbox = ($content['lightbox'] ?? true) !== false;
                if (empty($images)) break;
                $items = '';
                foreach ($images as $img) {
                    $src = htmlspecialchars($img['src'] ?? $img ?? '');
                    $alt = htmlspecialchars($img['alt'] ?? '');
                    if (!$src) continue;
                    $wrap = $lightbox ? "<a href=\"{$src}\" data-lightbox=\"gallery_{$id}\" data-title=\"{$alt}\">" : '';
                    $wrapEnd = $lightbox ? '</a>' : '';
                    $items .= "<div style=\"overflow:hidden;border-radius:{$radius}px;height:{$imgH}px\">"
                            . $wrap
                            . "<img src=\"{$src}\" alt=\"{$alt}\" loading=\"lazy\" style=\"width:100%;height:100%;object-fit:cover;display:block;transition:transform .3s\">"
                            . $wrapEnd . "</div>";
                }
                $html .= "<div style=\"display:grid;grid-template-columns:repeat({$columns},1fr);gap:{$gap}px\">{$items}</div>\n";
                break;

            case 'image-carousel':
                $carImgs     = $content['images']       ?? [];
                $carHeight   = (int)($content['height']       ?? 300);
                $carRadius   = (int)($content['borderRadius'] ?? 8);
                $carFit      = in_array($content['objectFit'] ?? 'cover', ['cover','contain','fill']) ? $content['objectFit'] : 'cover';
                $carAutoplay = ($content['autoplay'] ?? true) !== false;
                $carInterval = max(500, (int)($content['interval'] ?? 3000));
                $carArrows   = ($content['showArrows'] ?? true) !== false;
                $carDots     = ($content['showDots']   ?? true) !== false;
                $carUid      = 'car_' . substr($id, 0, 12);
                if (empty($carImgs)) break;
                $slides = '';
                foreach ($carImgs as $i => $ci) {
                    $src = htmlspecialchars($ci['src'] ?? $ci ?? '');
                    if (!$src) continue;
                    $slides .= "<img src=\"{$src}\" alt=\"" . htmlspecialchars($ci['alt'] ?? '') . "\" loading=\"lazy\""
                             . " style=\"position:absolute;inset:0;width:100%;height:100%;object-fit:{$carFit};transition:opacity .4s;opacity:" . ($i === 0 ? '1' : '0') . "\""
                             . " data-slide=\"{$i}\">";
                }
                $arrowsHtml = '';
                if ($carArrows) {
                    $arrowsHtml = "<button onclick=\"pbCarPrev('{$carUid}')\" style=\"position:absolute;right:10px;top:50%;transform:translateY(-50%);background:rgba(0,0,0,.45);color:#fff;border:none;border-radius:50%;width:36px;height:36px;cursor:pointer;font-size:15px;display:flex;align-items:center;justify-content:center;z-index:2\"><i class='fa-solid fa-chevron-right'></i></button>"
                               . "<button onclick=\"pbCarNext('{$carUid}')\" style=\"position:absolute;left:10px;top:50%;transform:translateY(-50%);background:rgba(0,0,0,.45);color:#fff;border:none;border-radius:50%;width:36px;height:36px;cursor:pointer;font-size:15px;display:flex;align-items:center;justify-content:center;z-index:2\"><i class='fa-solid fa-chevron-left'></i></button>";
                }
                $dotsHtml = '';
                if ($carDots) {
                    $dotItems = '';
                    foreach ($carImgs as $di => $dc) {
                        $dotItems .= "<button onclick=\"pbCarGo('{$carUid}',{$di})\" id=\"{$carUid}_dot_{$di}\" style=\"width:9px;height:9px;border-radius:50%;border:none;cursor:pointer;transition:background .2s;background:" . ($di === 0 ? '#fff' : 'rgba(255,255,255,.5)') . "\"></button>";
                    }
                    $dotsHtml = "<div style=\"position:absolute;bottom:10px;left:50%;transform:translateX(-50%);display:flex;gap:6px;z-index:2\">{$dotItems}</div>";
                }
                $carCount = count($carImgs);
                $html .= "<div id=\"{$carUid}\" data-count=\"{$carCount}\" data-autoplay=\"" . ($carAutoplay?'1':'0') . "\" data-interval=\"{$carInterval}\" data-current=\"0\""
                       . " style=\"position:relative;border-radius:{$carRadius}px;overflow:hidden;height:{$carHeight}px;background:#f1f5f9\">"
                       . $slides . $arrowsHtml . $dotsHtml
                       . "</div>\n";
                break;

            case 'toggle':
                $togItems  = $content['items']       ?? [];
                $iconOpen  = htmlspecialchars($content['iconOpen']    ?? 'fa-solid fa-minus');
                $iconClose = htmlspecialchars($content['iconClosed']  ?? 'fa-solid fa-plus');
                $hBg       = htmlspecialchars($content['headerBg']    ?? '#f8fafc');
                $hColor    = htmlspecialchars($content['headerColor'] ?? '#1e293b');
                $cBg       = htmlspecialchars($content['contentBg']   ?? '#ffffff');
                $cColor    = htmlspecialchars($content['contentColor'] ?? '#374151');
                $bColor    = htmlspecialchars($content['borderColor'] ?? '#e5e7eb');
                $radius    = (int)($content['borderRadius'] ?? 8);
                $togUid    = 'tog_' . substr($id, 0, 12);
                $rows = '';
                foreach ($togItems as $idx => $item) {
                    $title = htmlspecialchars($item['title']   ?? '');
                    $cnt   = $item['content'] ?? '';
                    $rows .= "<div style=\"border-bottom:1px solid {$bColor}\">"
                           . "<div onclick=\"pbToggleItem('{$togUid}_{$idx}',this)\" style=\"background:{$hBg};padding:12px 16px;font-size:14px;font-weight:600;color:{$hColor};cursor:pointer;display:flex;justify-content:space-between;align-items:center;user-select:none\">"
                           . "<span>{$title}</span>"
                           . "<i class=\"{$iconClose}\" style=\"font-size:12px;color:#6b7280\" data-icon-open=\"{$iconOpen}\" data-icon-close=\"{$iconClose}\"></i>"
                           . "</div>"
                           . "<div id=\"{$togUid}_{$idx}\" style=\"background:{$cBg};display:none;padding:12px 16px;font-size:13px;color:{$cColor}\">{$cnt}</div>"
                           . "</div>";
                }
                $html .= "<div style=\"border:1px solid {$bColor};border-radius:{$radius}px;overflow:hidden\">{$rows}</div>\n";
                break;

            case 'read-more':
                $rmPreview  = htmlspecialchars($content['previewText'] ?? '');
                $rmFull     = htmlspecialchars($content['fullText']    ?? '');
                $rmBtn      = htmlspecialchars($content['btnText']     ?? 'بیشتر بخوانید');
                $rmLess     = htmlspecialchars($content['lessText']    ?? 'کمتر');
                $rmBtnClr   = htmlspecialchars($content['btnColor']    ?? '#6366f1');
                $rmBtnTxt   = htmlspecialchars($content['btnTextColor'] ?? '#ffffff');
                $rmTxtClr   = htmlspecialchars($content['textColor']   ?? '#374151');
                $rmFontSize = (int)($content['fontSize'] ?? 14);
                $rmAlign    = in_array($content['align'] ?? 'right', ['right','center','left']) ? $content['align'] : 'right';
                $rmBtnAlign = in_array($content['btnAlign'] ?? 'right', ['right','center','left']) ? $content['btnAlign'] : 'right';
                $rmUid      = 'rm_' . substr($id, 0, 12);
                $html .= "<div>"
                       . "<div id=\"{$rmUid}_preview\" style=\"font-size:{$rmFontSize}px;color:{$rmTxtClr};text-align:{$rmAlign};margin-bottom:8px;line-height:1.7\">{$rmPreview}</div>"
                       . "<div id=\"{$rmUid}_full\" style=\"font-size:{$rmFontSize}px;color:{$rmTxtClr};text-align:{$rmAlign};margin-bottom:8px;line-height:1.7;display:none\">{$rmFull}</div>"
                       . "<div style=\"text-align:{$rmBtnAlign}\">"
                       . "<button id=\"{$rmUid}_btn\" onclick=\"pbToggleReadMore('{$rmUid}')\" data-more=\"{$rmBtn}\" data-less=\"{$rmLess}\""
                       . " style=\"background:{$rmBtnClr};color:{$rmBtnTxt};border:none;border-radius:6px;padding:8px 20px;font-size:13px;cursor:pointer\">{$rmBtn}</button>"
                       . "</div></div>\n";
                break;

            // ── المان‌های مطالب ───────────────────────────────────────────
            case 'posts-grid':
                $pgCount      = max(1, min((int)($content['count']     ?? 6), 24));
                $pgColumns    = max(1, min((int)($content['columns']   ?? 3), 6));
                $pgOrderBy    = $content['orderBy']   ?? 'latest';
                $pgCatSlug    = trim($content['category'] ?? '');
                $pgShowImg    = ($content['showImage']    ?? true) !== false;
                $pgShowExc    = ($content['showExcerpt']  ?? true) !== false;
                $pgShowDate   = ($content['showDate']     ?? true) !== false;
                $pgShowCat    = ($content['showCategory'] ?? true) !== false;
                $pgShowAuth   = !empty($content['showAuthor']);
                $pgBtnText    = htmlspecialchars($content['btnText']   ?? 'بیشتر بخوانید');
                $pgTitle      = htmlspecialchars($content['title']     ?? '');
                $pgCardBg     = htmlspecialchars($content['cardBg']    ?? '#ffffff');
                $pgCardRadius = (int)($content['cardRadius'] ?? 10);

                // کوئری مطالب از دیتابیس
                $pgQuery = \App\Models\Post::published()->with(['category', 'user']);
                if ($pgCatSlug) {
                    $pgCat = \App\Models\Category::where('slug', $pgCatSlug)->first();
                    if ($pgCat) $pgQuery->where('category_id', $pgCat->id);
                }
                if ($pgOrderBy === 'popular')  $pgQuery->orderByDesc('view_count');
                elseif ($pgOrderBy === 'featured') $pgQuery->where('is_featured', true)->orderByDesc('published_at');
                else $pgQuery->orderByDesc('published_at');
                $pgPosts = $pgQuery->limit($pgCount)->get();
                if ($pgPosts->isEmpty()) break;

                if ($pgTitle) {
                    $html .= "<h2 style=\"font-size:22px;font-weight:700;color:#1e293b;margin:0 0 20px;text-align:right\">{$pgTitle}</h2>\n";
                }
                $html .= "<div style=\"display:grid;grid-template-columns:repeat({$pgColumns},1fr);gap:20px\">\n";
                foreach ($pgPosts as $pgPost) {
                    $pgUrl    = route('blog.show', $pgPost->slug);
                    $pgImgHtml = '';
                    if ($pgShowImg) {
                        if ($pgPost->featured_image) {
                            $pgImgUrl  = asset('storage/' . $pgPost->featured_image);
                            $pgImgHtml = "<a href=\"{$pgUrl}\" style=\"display:block;overflow:hidden;height:180px\">"
                                       . "<img src=\"{$pgImgUrl}\" alt=\"" . htmlspecialchars($pgPost->title) . "\" loading=\"lazy\""
                                       . " style=\"width:100%;height:100%;object-fit:cover;display:block\"></a>";
                        } else {
                            $pgImgHtml = "<div style=\"background:#f1f5f9;height:180px;display:flex;align-items:center;justify-content:center\">"
                                       . "<i class=\"fa-regular fa-image\" style=\"font-size:32px;color:#94a3b8\"></i></div>";
                        }
                    }
                    $pgCatHtml = '';
                    if ($pgShowCat && $pgPost->category) {
                        $pgCatUrl  = route('category.show', $pgPost->category->slug);
                        $pgCatHtml = "<a href=\"{$pgCatUrl}\" style=\"font-size:12px;color:#6366f1;text-decoration:none;font-weight:600\">"
                                   . htmlspecialchars($pgPost->category->name) . "</a>";
                    }
                    $pgDateHtml = '';
                    if ($pgShowDate && $pgPost->published_at) {
                        $pgDateHtml = "<div style=\"font-size:11px;color:#94a3b8;margin-top:4px\">"
                                    . $pgPost->published_at->format('Y/m/d') . "</div>";
                    }
                    $pgExcHtml = '';
                    if ($pgShowExc && $pgPost->excerpt) {
                        $pgExcHtml = "<div style=\"font-size:13px;color:#6b7280;line-height:1.7;margin-top:6px\">"
                                   . htmlspecialchars(\Illuminate\Support\Str::limit($pgPost->excerpt, 80)) . "</div>";
                    }
                    $pgAuthHtml = '';
                    if ($pgShowAuth && $pgPost->user) {
                        $pgAuthHtml = "<div style=\"font-size:11px;color:#6b7280;margin-top:4px\">"
                                    . htmlspecialchars($pgPost->user->name) . "</div>";
                    }
                    $html .= "<div style=\"border:1px solid #e2e8f0;border-radius:{$pgCardRadius}px;overflow:hidden;background:{$pgCardBg}\">"
                           . $pgImgHtml
                           . "<div style=\"padding:14px\">"
                           . ($pgCatHtml   ? "<div style=\"margin-bottom:5px\">{$pgCatHtml}</div>" : '')
                           . "<a href=\"{$pgUrl}\" style=\"text-decoration:none\">"
                           . "<div style=\"font-size:15px;font-weight:700;color:#1e293b;line-height:1.5\">" . htmlspecialchars($pgPost->title) . "</div>"
                           . "</a>"
                           . $pgDateHtml . $pgAuthHtml . $pgExcHtml
                           . "<a href=\"{$pgUrl}\" style=\"display:inline-block;margin-top:10px;font-size:12px;color:#6366f1;font-weight:600\">{$pgBtnText} &larr;</a>"
                           . "</div></div>\n";
                }
                $html .= "</div>\n";
                break;

            case 'posts-list':
                $plCount    = max(1, min((int)($content['count']     ?? 5), 20));
                $plOrderBy  = $content['orderBy']   ?? 'latest';
                $plCatSlug  = trim($content['category'] ?? '');
                $plShowImg  = ($content['showImage']    ?? true) !== false;
                $plShowExc  = ($content['showExcerpt']  ?? true) !== false;
                $plShowDate = ($content['showDate']     ?? true) !== false;
                $plShowCat  = ($content['showCategory'] ?? true) !== false;
                $plShowAuth = !empty($content['showAuthor']);
                $plDivider  = ($content['divider'] ?? true) !== false;
                $plImgW     = (int)($content['imageWidth'] ?? 120);
                $plImgH     = (int)($content['imgHeight']  ?? 90);

                $plQuery = \App\Models\Post::published()->with(['category', 'user']);
                if ($plCatSlug) {
                    $plCatM = \App\Models\Category::where('slug', $plCatSlug)->first();
                    if ($plCatM) $plQuery->where('category_id', $plCatM->id);
                }
                if ($plOrderBy === 'popular')  $plQuery->orderByDesc('view_count');
                elseif ($plOrderBy === 'featured') $plQuery->where('is_featured', true)->orderByDesc('published_at');
                else $plQuery->orderByDesc('published_at');
                $plPosts = $plQuery->limit($plCount)->get();
                if ($plPosts->isEmpty()) break;

                $html .= "<div>\n";
                foreach ($plPosts as $idx => $plPost) {
                    $plUrl       = route('blog.show', $plPost->slug);
                    $plBorder    = ($plDivider && $idx < $plPosts->count() - 1) ? 'border-bottom:1px solid #f1f5f9' : '';
                    $plImgHtml   = '';
                    if ($plShowImg) {
                        if ($plPost->featured_image) {
                            $plImgSrc  = asset('storage/' . $plPost->featured_image);
                            $plImgHtml = "<a href=\"{$plUrl}\" style=\"display:block;flex-shrink:0;width:{$plImgW}px;height:{$plImgH}px;overflow:hidden;border-radius:6px\">"
                                       . "<img src=\"{$plImgSrc}\" alt=\"" . htmlspecialchars($plPost->title) . "\" loading=\"lazy\""
                                       . " style=\"width:100%;height:100%;object-fit:cover;display:block\"></a>";
                        } else {
                            $plImgHtml = "<div style=\"flex-shrink:0;width:{$plImgW}px;height:{$plImgH}px;background:#f1f5f9;border-radius:6px;"
                                       . "display:flex;align-items:center;justify-content:center\">"
                                       . "<i class=\"fa-regular fa-image\" style=\"font-size:20px;color:#94a3b8\"></i></div>";
                        }
                    }
                    $plCatHtml  = '';
                    if ($plShowCat && $plPost->category) {
                        $plCatUrl  = route('category.show', $plPost->category->slug);
                        $plCatHtml = "<a href=\"{$plCatUrl}\" style=\"font-size:11px;color:#6366f1;text-decoration:none;font-weight:600;display:block;margin-bottom:3px\">"
                                   . htmlspecialchars($plPost->category->name) . "</a>";
                    }
                    $plDateHtml  = '';
                    if ($plShowDate && $plPost->published_at) {
                        $plDateHtml = "<div style=\"font-size:10px;color:#94a3b8;margin-top:3px\">"
                                    . $plPost->published_at->format('Y/m/d') . "</div>";
                    }
                    $plExcHtml   = '';
                    if ($plShowExc && $plPost->excerpt) {
                        $plExcHtml = "<div style=\"font-size:12px;color:#6b7280;line-height:1.6;margin-top:3px\">"
                                   . htmlspecialchars(\Illuminate\Support\Str::limit($plPost->excerpt, 70)) . "</div>";
                    }
                    $html .= "<div style=\"display:flex;gap:12px;align-items:flex-start;padding:12px 0;{$plBorder}\">"
                           . $plImgHtml
                           . "<div style=\"flex:1;min-width:0\">"
                           . $plCatHtml
                           . "<a href=\"{$plUrl}\" style=\"text-decoration:none\">"
                           . "<div style=\"font-size:14px;font-weight:700;color:#1e293b;line-height:1.4\">" . htmlspecialchars($plPost->title) . "</div>"
                           . "</a>"
                           . $plDateHtml . $plExcHtml
                           . "</div></div>\n";
                }
                $html .= "</div>\n";
                break;

            // ── المان‌های محصولات ─────────────────────────────────────────
            case 'products-grid':
                $prCount     = max(1, min((int)($content['count']    ?? 8), 24));
                $prColumns   = max(1, min((int)($content['columns']  ?? 4), 6));
                $prOrderBy   = $content['orderBy']  ?? 'latest';
                $prCatId     = (int)($content['category'] ?? 0);
                $prShowImg   = ($content['showImage']       ?? true) !== false;
                $prShowPrice = ($content['showPrice']       ?? true) !== false;
                $prShowCmp   = ($content['showComparePrice'] ?? true) !== false;
                $prShowCart  = ($content['showAddToCart']   ?? true) !== false;
                $prTitle     = htmlspecialchars($content['title']    ?? '');
                $prCardBg    = htmlspecialchars($content['cardBg']   ?? '#ffffff');
                $prCardRad   = (int)($content['cardRadius'] ?? 10);

                // استفاده از مدل ماژول Shop که رابطه categories() و mainImage صحیح دارد
                $prQuery = \Modules\Shop\Models\Product::with('mainImage')->published();
                if ($prCatId > 0) {
                    $prQuery->whereHas('categories', fn ($q) => $q->where('product_categories.id', $prCatId));
                }
                if ($prOrderBy === 'price_asc')  $prQuery->orderBy('price', 'asc');
                elseif ($prOrderBy === 'price_desc') $prQuery->orderBy('price', 'desc');
                elseif ($prOrderBy === 'featured')   $prQuery->where('is_featured', true)->orderByDesc('created_at');
                else $prQuery->orderByDesc('created_at');
                $prProducts = $prQuery->limit($prCount)->get();
                if ($prProducts->isEmpty()) break;

                if ($prTitle) {
                    $html .= "<h2 style=\"font-size:22px;font-weight:700;color:#1e293b;margin:0 0 20px;text-align:right\">{$prTitle}</h2>\n";
                }
                $html .= "<div style=\"display:grid;grid-template-columns:repeat({$prColumns},1fr);gap:16px\">\n";
                foreach ($prProducts as $prProd) {
                    $prUrl     = route('shop.show', $prProd->slug);
                    $prImgHtml = '';
                    if ($prShowImg) {
                        $prImgPath = $prProd->mainImage->image_path ?? null;
                        if ($prImgPath) {
                            $prImgSrc  = asset('storage/' . $prImgPath);
                            $prImgHtml = "<a href=\"{$prUrl}\" style=\"display:block;overflow:hidden;height:200px\">"
                                       . "<img src=\"{$prImgSrc}\" alt=\"" . htmlspecialchars($prProd->title) . "\" loading=\"lazy\""
                                       . " style=\"width:100%;height:100%;object-fit:cover;display:block\"></a>";
                        } else {
                            $prImgHtml = "<div style=\"background:#f1f5f9;height:200px;display:flex;align-items:center;justify-content:center\">"
                                       . "<i class=\"fa-solid fa-box\" style=\"font-size:32px;color:#94a3b8\"></i></div>";
                        }
                    }
                    $prPriceHtml = '';
                    if ($prShowPrice) {
                        $prCmpHtml = '';
                        if ($prShowCmp && $prProd->compare_price && $prProd->compare_price > $prProd->price) {
                            $prCmpHtml = "<span style=\"font-size:11px;color:#94a3b8;text-decoration:line-through;margin-right:6px\">"
                                       . number_format($prProd->compare_price) . " تومان</span>";
                        }
                        $prPriceHtml = "<div style=\"margin-top:6px\">{$prCmpHtml}"
                                     . "<span style=\"font-size:14px;color:#6366f1;font-weight:700\">"
                                     . number_format($prProd->price) . " تومان</span></div>";
                    }
                    $prCartHtml = '';
                    if ($prShowCart) {
                        $prCartHtml = "<a href=\"{$prUrl}\" style=\"display:block;margin-top:10px;background:#6366f1;color:#fff;border-radius:6px;"
                                    . "padding:8px;text-align:center;font-size:12px;text-decoration:none;font-weight:600\">افزودن به سبد خرید</a>";
                    }
                    $html .= "<div style=\"border:1px solid #e2e8f0;border-radius:{$prCardRad}px;overflow:hidden;background:{$prCardBg}\">"
                           . $prImgHtml
                           . "<div style=\"padding:12px\">"
                           . "<a href=\"{$prUrl}\" style=\"text-decoration:none\">"
                           . "<div style=\"font-size:14px;font-weight:700;color:#1e293b;line-height:1.4\">" . htmlspecialchars($prProd->title) . "</div>"
                           . "</a>"
                           . $prPriceHtml . $prCartHtml
                           . "</div></div>\n";
                }
                $html .= "</div>\n";
                break;

            case 'product-categories':
                $pcCount     = max(1, min((int)($content['count']   ?? 6), 24));
                $pcColumns   = max(1, min((int)($content['columns'] ?? 3), 6));
                $pcParentOnly = ($content['parentOnly'] ?? true) !== false;
                $pcShowCount = ($content['showCount'] ?? true) !== false;
                $pcShowIcon  = ($content['showIcon']  ?? true) !== false;
                $pcTitle     = htmlspecialchars($content['title'] ?? '');

                $pcQuery = \App\Models\ProductCategory::withCount('products');
                if ($pcParentOnly) $pcQuery->whereNull('parent_id');
                $pcCats = $pcQuery->orderBy('name')->limit($pcCount)->get();
                if ($pcCats->isEmpty()) break;

                if ($pcTitle) {
                    $html .= "<h2 style=\"font-size:22px;font-weight:700;color:#1e293b;margin:0 0 20px;text-align:right\">{$pcTitle}</h2>\n";
                }
                $html .= "<div style=\"display:grid;grid-template-columns:repeat({$pcColumns},1fr);gap:16px\">\n";
                foreach ($pcCats as $pcCat) {
                    $pcUrl = route('shop.index', ['category' => $pcCat->slug]);
                    $pcIconHtml = '';
                    if ($pcShowIcon) {
                        $pcIconHtml = "<div style=\"background:#eef2ff;width:52px;height:52px;border-radius:50%;"
                                    . "display:flex;align-items:center;justify-content:center;margin:0 auto 10px\">"
                                    . "<i class=\"fa-solid fa-tag\" style=\"color:#6366f1;font-size:20px\"></i></div>";
                    }
                    $pcCountHtml = '';
                    if ($pcShowCount) {
                        $pcCountHtml = "<div style=\"font-size:12px;color:#6b7280;margin-top:4px\">"
                                     . "{$pcCat->products_count} محصول</div>";
                    }
                    $html .= "<a href=\"{$pcUrl}\" style=\"display:block;border:1px solid #e2e8f0;border-radius:10px;"
                           . "text-align:center;padding:16px;text-decoration:none;background:#fff;transition:box-shadow .2s\">"
                           . $pcIconHtml
                           . "<div style=\"font-size:14px;font-weight:700;color:#1e293b\">" . htmlspecialchars($pcCat->name) . "</div>"
                           . $pcCountHtml
                           . "</a>\n";
                }
                $html .= "</div>\n";
                break;

            case 'toc':
                $tocTitle    = $content['title']       ?? 'فهرست مطالب';
                $tocShowT    = !isset($content['showTitle']) || !empty($content['showTitle']);
                $tocLevels   = $content['levels']      ?? ['h2','h3'];
                $tocStyle    = $content['style']       ?? 'bullets';
                $tocSticky   = !empty($content['sticky']);
                $tocStickyT  = (int)($content['stickyTop']  ?? 20);
                $tocBg       = $content['bgColor']     ?? '#f8fafc';
                $tocRadius   = (int)($content['borderRadius'] ?? 8);
                $tocPad      = (int)($content['padding']     ?? 16);
                $tocTitleC   = $content['titleColor']  ?? '#1e293b';
                $tocTitleSz  = (int)($content['titleSize']   ?? 16);
                $tocLinkC    = $content['linkColor']   ?? '#374151';
                $tocActiveC  = $content['activeColor'] ?? '#6366f1';
                $tocBorderL  = !isset($content['borderLeft']) || !empty($content['borderLeft']);
                $tocBorderC  = $content['borderColor'] ?? '#6366f1';
                $tocIndentH3 = !isset($content['indentH3'])  || !empty($content['indentH3']);
                $tocIndentH4 = !isset($content['indentH4'])  || !empty($content['indentH4']);
                $tocUid      = 'toc_' . ($widget['id'] ?? uniqid());
                $levelsJson  = json_encode(array_values(array_filter($tocLevels)));

                $stickyStyle  = $tocSticky  ? "position:sticky;top:{$tocStickyT}px;" : '';
                $borderStyle  = $tocBorderL ? "border-right:3px solid {$tocBorderC};" : '';

                $html .= "<div class=\"pb-widget-toc\" id=\"{$tocUid}\" style=\"background:{$tocBg};border-radius:{$tocRadius}px;padding:{$tocPad}px;{$stickyStyle}{$borderStyle}font-family:Vazirmatn,Tahoma,sans-serif;direction:rtl\">"
                       . ($tocShowT ? "<div style=\"font-size:{$tocTitleSz}px;font-weight:700;color:{$tocTitleC};margin-bottom:10px;padding-bottom:8px;border-bottom:1px solid #e5e7eb\">" . htmlspecialchars($tocTitle) . "</div>" : '')
                       . "<nav id=\"{$tocUid}_nav\"></nav>"
                       . "<script>"
                       . "(function(){"
                       . "var uid='" . $tocUid . "';"
                       . "var levels=" . $levelsJson . ";"
                       . "var linkColor='" . $tocLinkC . "';"
                       . "var activeColor='" . $tocActiveC . "';"
                       . "var tocStyle='" . $tocStyle . "';"
                       . "var indentH3=" . ($tocIndentH3 ? 'true' : 'false') . ";"
                       . "var indentH4=" . ($tocIndentH4 ? 'true' : 'false') . ";"
                       . "var counter=0;"
                       . "function buildToc(){"
                       . "var nav=document.getElementById(uid+'_nav');"
                       . "if(!nav)return;"
                       . "var sel=levels.join(',');"
                       . "var allH=Array.from(document.querySelectorAll(sel));"
                       . "var self=document.getElementById(uid);"
                       . "var headings=allH.filter(function(h){return !h.closest('header')&&!h.closest('nav')&&!h.closest('.site__header')&&!(self&&self.contains(h));});"
                       . "if(!headings.length){nav.innerHTML='<div style=\"color:#9ca3af;font-size:13px;padding:4px 8px\">عنوانی در صفحه یافت نشد</div>';return;}"
                       . "var html='';"
                       . "headings.forEach(function(h,i){"
                       . "if(!h.id){h.id='toc-h-'+(++counter);}"
                       . "var tag=h.tagName.toLowerCase();"
                       . "var indent='';"
                       . "if(tag==='h3'&&indentH3)indent='padding-right:14px;';"
                       . "if(tag==='h4'&&indentH4)indent='padding-right:28px;';"
                       . "var prefix=tocStyle==='bullets'?'• ':tocStyle==='numbers'?(i+1)+'. ':'';"
                       . "html+='<a href=\"#'+h.id+'\" data-toc-h=\"'+h.id+'\" style=\"display:block;'+indent+'padding:5px 8px;font-size:13px;color:'+linkColor+';text-decoration:none;border-radius:5px;line-height:1.5\">'+prefix+h.textContent+'</a>';"
                       . "});"
                       . "nav.innerHTML=html;"
                       . "nav.querySelectorAll('a[data-toc-h]').forEach(function(a){"
                       . "a.addEventListener('click',function(e){e.preventDefault();var t=document.getElementById(this.dataset.tocH);if(t)t.scrollIntoView({behavior:'smooth',block:'start'});});"
                       . "a.addEventListener('mouseenter',function(){if(!this.classList.contains('toc-active')){this.style.color=activeColor;this.style.background='rgba(99,102,241,0.07)';}});"
                       . "a.addEventListener('mouseleave',function(){if(!this.classList.contains('toc-active')){this.style.color=linkColor;this.style.background='';}});"
                       . "});"
                       . "}"
                       . "function updateActive(){"
                       . "var nav=document.getElementById(uid+'_nav');if(!nav)return;"
                       . "var links=nav.querySelectorAll('a[data-toc-h]');var active=null;"
                       . "links.forEach(function(a){var el=document.getElementById(a.dataset.tocH);if(el&&el.getBoundingClientRect().top<=100)active=a;});"
                       . "links.forEach(function(a){if(a===active){a.style.color=activeColor;a.style.background='rgba(99,102,241,0.07)';a.classList.add('toc-active');}else{a.style.color=linkColor;a.style.background='';a.classList.remove('toc-active');}});"
                       . "}"
                       . "if(document.readyState==='loading'){document.addEventListener('DOMContentLoaded',buildToc);}else{buildToc();}"
                       . "window.addEventListener('scroll',updateActive,{passive:true});"
                       . "})();"
                       . "<\/script>"
                       . "</div>";
                break;

            case 'form':
                $fields      = $content['fields']      ?? [];
                $submitText  = $content['submitText']   ?? 'ارسال پیام';
                $submitBg    = $content['submitBg']     ?? '#6366f1';
                $submitColor = $content['submitColor']  ?? '#ffffff';
                $submitAlign = $content['submitAlign']  ?? 'right';
                $inputBg     = $content['inputBg']      ?? '#ffffff';
                $inputBorder = $content['inputBorderColor'] ?? '#e5e7eb';
                $inputRadius = (int)($content['inputRadius'] ?? 8);
                $labelColor  = $content['labelColor']   ?? '#374151';
                $labelSize   = (int)($content['labelSize'] ?? 14);
                $inputSize   = (int)($content['inputSize'] ?? 14);
                $successMsg  = $content['successMsg']   ?? 'پیام شما با موفقیت ارسال شد.';
                $errorMsg    = $content['errorMsg']     ?? 'خطایی رخ داد. لطفاً دوباره تلاش کنید.';
                $toEmail     = $content['toEmail']      ?? '';
                $subject     = $content['subject']      ?? 'پیام جدید از فرم تماس';
                $widgetId    = $widget['id'] ?? uniqid('form_');

                $inputStyle = "width:100%;padding:8px 12px;border:1px solid {$inputBorder};border-radius:{$inputRadius}px;font-size:{$inputSize}px;background:{$inputBg};box-sizing:border-box;font-family:Vazirmatn,Tahoma,sans-serif;direction:rtl";

                $html .= "<div class=\"pb-widget-form\" style=\"direction:rtl;font-family:Vazirmatn,Tahoma,sans-serif\">"
                       . "<div class=\"pb-form-success\" id=\"success_{$widgetId}\" style=\"display:none;background:#f0fdf4;border:1px solid #86efac;border-radius:8px;padding:14px;margin-bottom:12px;color:#166534\">" . htmlspecialchars($successMsg) . "</div>"
                       . "<div class=\"pb-form-error\" id=\"error_{$widgetId}\" style=\"display:none;background:#fef2f2;border:1px solid #fca5a5;border-radius:8px;padding:14px;margin-bottom:12px;color:#991b1b\">" . htmlspecialchars($errorMsg) . "</div>"
                       . "<form id=\"form_{$widgetId}\" data-widget-id=\"" . htmlspecialchars($widgetId) . "\" onsubmit=\"pbFormSubmit(event,'" . htmlspecialchars($widgetId) . "')\">";

                foreach ($fields as $field) {
                    $type  = $field['type']        ?? 'text';
                    $label = $field['label']        ?? '';
                    $name  = $field['name']         ?? 'field';
                    $ph    = $field['placeholder']  ?? '';
                    $req   = !empty($field['required']) ? 'required' : '';

                    $html .= "<div style=\"margin-bottom:14px\">"
                           . "<label style=\"display:block;font-size:{$labelSize}px;color:{$labelColor};margin-bottom:4px;font-weight:500\">" . htmlspecialchars($label) . ($req ? ' <span style="color:#ef4444">*</span>' : '') . "</label>";

                    if ($type === 'textarea') {
                        $rows = (int)($field['rows'] ?? 5);
                        $html .= "<textarea name=\"" . htmlspecialchars($name) . "\" placeholder=\"" . htmlspecialchars($ph) . "\" rows=\"{$rows}\" {$req} style=\"{$inputStyle};resize:vertical\"></textarea>";
                    } elseif ($type === 'select' && !empty($field['options'])) {
                        $html .= "<select name=\"" . htmlspecialchars($name) . "\" {$req} style=\"{$inputStyle}\">";
                        foreach (explode("\n", $field['options'] ?? '') as $opt) {
                            $opt = trim($opt);
                            if ($opt) $html .= "<option value=\"" . htmlspecialchars($opt) . "\">" . htmlspecialchars($opt) . "</option>";
                        }
                        $html .= "</select>";
                    } else {
                        $html .= "<input type=\"" . htmlspecialchars($type) . "\" name=\"" . htmlspecialchars($name) . "\" placeholder=\"" . htmlspecialchars($ph) . "\" {$req} style=\"{$inputStyle}\">";
                    }
                    $html .= "</div>";
                }

                $html .= "<input type=\"hidden\" name=\"_widget_id\" value=\"" . htmlspecialchars($widgetId) . "\">"
                       . "<input type=\"hidden\" name=\"_to_email\" value=\"" . htmlspecialchars($toEmail) . "\">"
                       . "<input type=\"hidden\" name=\"_subject\" value=\"" . htmlspecialchars($subject) . "\">"
                       . "<div style=\"text-align:{$submitAlign};margin-top:8px\">"
                       . "<button type=\"submit\" style=\"background:{$submitBg};color:{$submitColor};border:none;border-radius:6px;padding:10px 28px;font-size:14px;cursor:pointer;font-family:inherit\">" . htmlspecialchars($submitText) . "</button>"
                       . "</div>"
                       . "</form></div>";
                break;

            case 'cta':
                $ctaTitle    = $content['title']        ?? 'آماده شروع هستید؟';
                $ctaSubtitle = $content['subtitle']     ?? 'همین امروز با ما تماس بگیرید.';
                $ctaBtnText  = $content['btnText']      ?? 'شروع کنید';
                $ctaBtnUrl   = $content['btnUrl']       ?? '#';
                $ctaBtnBg    = $content['btnBg']        ?? '#6366f1';
                $ctaBtnColor = $content['btnColor']     ?? '#ffffff';
                $ctaAlign    = $content['align']        ?? 'center';
                $ctaBgType   = $content['bgType']       ?? 'color';
                $ctaBgColor  = $content['bgColor']      ?? '#1e293b';
                $ctaBgImage  = $content['bgImage']      ?? '';
                $ctaOverlay  = (float)($content['overlay'] ?? 0.4);
                $ctaOverlayC = $content['overlayColor'] ?? '#000000';
                $ctaTitleC   = $content['titleColor']   ?? '#ffffff';
                $ctaSubC     = $content['subtitleColor']?? '#94a3b8';
                $ctaTitleSz  = (int)($content['titleSize'] ?? 30);
                $ctaSubSz    = (int)($content['subtitleSize'] ?? 16);
                $ctaPad      = (int)($content['padding'] ?? 60);
                $ctaRadius   = (int)($content['borderRadius'] ?? 12);

                $ctaBgStyle = $ctaBgType === 'image' && $ctaBgImage
                    ? "background-image:url(" . htmlspecialchars($ctaBgImage) . ");background-size:cover;background-position:center;background-color:{$ctaBgColor}"
                    : "background:{$ctaBgColor}";

                $ctaOverlayHtml = '';
                if ($ctaBgType === 'image' && $ctaBgImage) {
                    $ctaOverlayHtml = "<div style=\"position:absolute;inset:0;background:{$ctaOverlayC};opacity:{$ctaOverlay};pointer-events:none\"></div>";
                }

                $html .= "<div class=\"pb-widget-cta\" style=\"position:relative;overflow:hidden;border-radius:{$ctaRadius}px;{$ctaBgStyle};padding:{$ctaPad}px 40px;text-align:{$ctaAlign}\">"
                       . $ctaOverlayHtml
                       . "<div style=\"position:relative;z-index:1\">"
                       . "<h2 style=\"color:{$ctaTitleC};font-size:{$ctaTitleSz}px;font-weight:700;margin:0 0 12px;font-family:Vazirmatn,Tahoma,sans-serif\">" . htmlspecialchars($ctaTitle) . "</h2>"
                       . "<p style=\"color:{$ctaSubC};font-size:{$ctaSubSz}px;margin:0 0 24px;font-family:Vazirmatn,Tahoma,sans-serif\">" . htmlspecialchars($ctaSubtitle) . "</p>"
                       . "<a href=\"" . htmlspecialchars($ctaBtnUrl) . "\" style=\"display:inline-block;background:{$ctaBtnBg};color:{$ctaBtnColor};padding:12px 32px;border-radius:8px;font-size:16px;font-weight:600;text-decoration:none;font-family:Vazirmatn,Tahoma,sans-serif\">" . htmlspecialchars($ctaBtnText) . "</a>"
                       . "</div>"
                       . "</div>";
                break;

            case 'price-table':
                $ptPlans       = $content['plans']        ?? [];
                $ptCurrency    = $content['currency']     ?? 'تومان';
                $ptFeatLabel   = $content['featuredLabel']?? 'پرطرفدار';
                $ptFeatBg      = $content['featuredBg']   ?? '#6366f1';
                $ptFeatColor   = $content['featuredColor']?? '#ffffff';
                $ptCheckColor  = $content['checkColor']   ?? '#10b981';
                $ptCrossColor  = $content['crossColor']   ?? '#ef4444';
                $ptCardBg      = $content['cardBg']       ?? '#ffffff';
                $ptCardBorder  = $content['cardBorderColor'] ?? '#e5e7eb';
                $ptRadius      = (int)($content['borderRadius'] ?? 12);
                $ptGap         = (int)($content['gap'] ?? 20);

                $html .= "<div class=\"pb-widget-price-table\" style=\"display:flex;gap:{$ptGap}px;flex-wrap:wrap;direction:rtl;font-family:Vazirmatn,Tahoma,sans-serif;align-items:stretch\">";

                foreach ($ptPlans as $plan) {
                    $isFeat   = !empty($plan['featured']);
                    $planBg   = $isFeat ? $ptFeatBg : $ptCardBg;
                    $planBdr  = $isFeat ? $ptFeatBg : $ptCardBorder;
                    $planText = $isFeat ? $ptFeatColor : '#1e293b';
                    $planSub  = $isFeat ? 'rgba(255,255,255,0.7)' : '#6b7280';

                    $html .= "<div style=\"flex:1;min-width:200px;border:2px solid {$planBdr};border-radius:{$ptRadius}px;background:{$planBg};padding:24px;position:relative\">";

                    if ($isFeat && $ptFeatLabel) {
                        $html .= "<div style=\"position:absolute;top:-14px;right:50%;transform:translateX(50%);background:{$ptFeatBg};color:#fff;font-size:11px;padding:3px 14px;border-radius:20px;white-space:nowrap;border:2px solid #fff\">" . htmlspecialchars($ptFeatLabel) . "</div>";
                    }

                    $html .= "<div style=\"font-size:16px;font-weight:700;color:{$planText};margin-bottom:6px\">" . htmlspecialchars($plan['name'] ?? '') . "</div>"
                           . "<div style=\"font-size:28px;font-weight:800;color:{$planText};margin-bottom:4px\">"
                           . htmlspecialchars($plan['price'] ?? '')
                           . "<span style=\"font-size:13px;font-weight:400;color:{$planSub}\"> {$ptCurrency} / " . htmlspecialchars($plan['period'] ?? 'ماهانه') . "</span>"
                           . "</div>"
                           . "<div style=\"border-top:1px solid rgba(128,128,128,0.2);margin:14px 0\"></div>";

                    foreach ($plan['features'] ?? [] as $feat) {
                        $ok = !empty($feat['ok']);
                        $color = $ok ? $ptCheckColor : $ptCrossColor;
                        $opacity = $ok ? '1' : '0.5';
                        $html .= "<div style=\"display:flex;align-items:center;gap:8px;margin-bottom:8px;opacity:{$opacity}\">"
                               . "<span style=\"font-size:14px;color:{$color};font-weight:700\">" . ($ok ? '✓' : '✕') . "</span>"
                               . "<span style=\"font-size:13px;color:" . ($isFeat ? 'rgba(255,255,255,0.85)' : '#374151') . "\">" . htmlspecialchars($feat['text'] ?? '') . "</span>"
                               . "</div>";
                    }

                    $btnStyle = $isFeat
                        ? "background:rgba(255,255,255,0.15);color:#fff;border:2px solid rgba(255,255,255,0.4)"
                        : "background:#6366f1;color:#fff;border:none";
                    $html .= "<a href=\"" . htmlspecialchars($plan['btnUrl'] ?? '#') . "\" style=\"display:block;margin-top:16px;text-align:center;padding:10px 0;border-radius:8px;font-size:13px;font-weight:600;text-decoration:none;{$btnStyle}\">" . htmlspecialchars($plan['btnText'] ?? 'شروع کنید') . "</a>"
                           . "</div>";
                }

                $html .= "</div>";
                break;

            case 'testimonial-carousel':
                $tcItems      = $content['items']       ?? [];
                $tcAutoplay   = !empty($content['autoplay']);
                $tcInterval   = (int)($content['interval'] ?? 4000);
                $tcArrows     = !empty($content['showArrows']);
                $tcDots       = !empty($content['showDots']);
                $tcRating     = !empty($content['showRating']);
                $tcAvatar     = !empty($content['showAvatar']);
                $tcBg         = $content['bgColor']     ?? '#f8fafc';
                $tcCardBg     = $content['cardBg']      ?? '#ffffff';
                $tcTextColor  = $content['textColor']   ?? '#374151';
                $tcNameColor  = $content['nameColor']   ?? '#1e293b';
                $tcRoleColor  = $content['roleColor']   ?? '#6b7280';
                $tcStarColor  = $content['starColor']   ?? '#f59e0b';
                $tcRadius     = (int)($content['borderRadius'] ?? 12);
                $tcShadow     = !empty($content['cardShadow']);
                $tcUid        = 'tc_' . ($widget['id'] ?? uniqid());

                $tcItemsJson  = json_encode($tcItems, JSON_UNESCAPED_UNICODE);
                $tcAutoStr    = $tcAutoplay ? 'true' : 'false';
                $tcArrowStr   = $tcArrows   ? 'true' : 'false';
                $tcDotStr     = $tcDots     ? 'true' : 'false';
                $tcRatStr     = $tcRating   ? 'true' : 'false';
                $tcAvaStr     = $tcAvatar   ? 'true' : 'false';
                $tcShadowStr  = $tcShadow   ? 'box-shadow:0 4px 20px rgba(0,0,0,0.08)' : '';

                $html .= "<div class=\"pb-widget-testimonial-carousel\" id=\"{$tcUid}\" style=\"background:{$tcBg};border-radius:{$tcRadius}px;padding:24px;direction:rtl;font-family:Vazirmatn,Tahoma,sans-serif\">"
                       . "<div id=\"{$tcUid}_card\" style=\"background:{$tcCardBg};border-radius:{$tcRadius}px;padding:24px;{$tcShadowStr}\"></div>"
                       . "<div id=\"{$tcUid}_nav\" style=\"display:flex;justify-content:space-between;align-items:center;margin-top:14px\"></div>"
                       . "<script>"
                       . "(function(){"
                       . "var items=" . $tcItemsJson . ";"
                       . "var idx=0,timer=null;"
                       . "var card=document.getElementById('" . $tcUid . "_card');"
                       . "var nav=document.getElementById('" . $tcUid . "_nav');"
                       . "if(!items.length||!card)return;"
                       . "function stars(r){"
                       . "var s='';for(var i=1;i<=5;i++){s+='<span style=\"color:'+(i<=r?'" . $tcStarColor . "':'#d1d5db')+'\">★</span>';}return s;"
                       . "}"
                       . "function render(){"
                       . "var it=items[idx];"
                       . "var html='';"
                       . ($tcRating ? "html+='<div style=\"margin-bottom:10px\">'+stars(it.rating||5)+'</div>';" : '')
                       . "html+='<p style=\"color:" . $tcTextColor . ";font-size:14px;line-height:1.7;margin:0 0 14px\">'+(it.text||'')+'</p>';"
                       . "html+='<div style=\"display:flex;align-items:center;gap:10px\">';"
                       . ($tcAvatar ? "if(it.avatar){html+='<img src=\"'+it.avatar+'\" style=\"width:40px;height:40px;border-radius:50%;object-fit:cover\">';}else{html+='<div style=\"width:40px;height:40px;border-radius:50%;background:#e5e7eb;display:flex;align-items:center;justify-content:center;font-size:14px;color:#9ca3af\">👤</div>';}" : '')
                       . "html+='<div><div style=\"font-weight:600;font-size:14px;color:" . $tcNameColor . "\">'+(it.name||'')+'</div><div style=\"font-size:12px;color:" . $tcRoleColor . "\">'+(it.role||'')+'</div></div>';"
                       . "html+='</div>';"
                       . "card.innerHTML=html;"
                       . "renderNav();"
                       . "}"
                       . "function renderNav(){"
                       . "var n='';"
                       . ($tcArrows ? "n+='<button onclick=\"prev()\" style=\"background:rgba(0,0,0,.07);border:none;border-radius:50%;width:32px;height:32px;cursor:pointer;font-size:16px\">‹</button>';" : "n+='<span></span>';")
                       . ($tcDots ? "n+='<div style=\"display:flex;gap:6px\">';for(var d=0;d<items.length;d++){n+='<button onclick=\"go('+d+')\" style=\"width:8px;height:8px;border-radius:50%;border:none;cursor:pointer;background:'+(d===idx?'#6366f1':'#d1d5db')+'\"></button>';}n+='</div>';" : "n+='<span></span>';")
                       . ($tcArrows ? "n+='<button onclick=\"next()\" style=\"background:rgba(0,0,0,.07);border:none;border-radius:50%;width:32px;height:32px;cursor:pointer;font-size:16px\">›</button>';" : "n+='<span></span>';")
                       . "nav.innerHTML=n;"
                       . "}"
                       . "window.next=function(){idx=(idx+1)%items.length;render();};"
                       . "window.prev=function(){idx=(idx-1+items.length)%items.length;render();};"
                       . "window.go=function(i){idx=i;render();};"
                       . "render();"
                       . ($tcAutoplay ? "timer=setInterval(function(){idx=(idx+1)%items.length;render();},{$tcInterval});" : '')
                       . "})();"
                       . "<\/script>"
                       . "</div>";
                break;

            // ── Header Widgets ────────────────────────────────────────────────────
            case 'site-logo':
                $logoUrl       = $content['logoUrl']       ?? '';
                $logoAlt       = htmlspecialchars($content['alt']  ?? 'لوگوی سایت', ENT_QUOTES);
                $logoWidth     = (int)($content['width']   ?? 140);
                $showSiteName  = !empty($content['showSiteName']);
                $siteNameColor = $content['siteNameColor'] ?? '#1e293b';

                // fallback: use site logo from settings if not explicitly set
                if (empty($logoUrl)) {
                    try {
                        $logoUrl = \App\Models\Setting::get('site_logo', '');
                    } catch (\Throwable $e) {
                        $logoUrl = '';
                    }
                }

                // Elementor-style Home/Custom/None link control. Old data
                // (saved before this field existed) has no linkType — its
                // old free-text $content['link'] default was always '/',
                // which is what 'home' resolves to anyway, so treating
                // missing linkType as 'home' is a safe, visually-identical
                // upgrade path.
                $linkType = $content['linkType'] ?? 'home';
                $logoLink = match ($linkType) {
                    'none'   => null,
                    'custom' => htmlspecialchars($content['link'] ?? '/', ENT_QUOTES),
                    default  => htmlspecialchars(url('/'), ENT_QUOTES),
                };

                if (!empty($logoUrl)) {
                    $img = "<img src=\"" . htmlspecialchars($logoUrl, ENT_QUOTES) . "\""
                         . " alt=\"{$logoAlt}\" style=\"width:{$logoWidth}px;max-height:70px;object-fit:contain\">";
                    $html .= $logoLink !== null ? "<a href=\"{$logoLink}\" style=\"display:inline-block\">{$img}</a>" : $img;
                } elseif ($showSiteName) {
                    $siteName = htmlspecialchars(config('app.name', 'سایت'), ENT_QUOTES);
                    $nameEl = "<span style=\"font-size:22px;font-weight:700;color:{$siteNameColor}\">{$siteName}</span>";
                    $html .= $logoLink !== null ? "<a href=\"{$logoLink}\" style=\"text-decoration:none\">{$nameEl}</a>" : $nameEl;
                }
                break;

            case 'nav-menu':
                $menuSlug   = $content['menuSlug']   ?? '';
                $direction  = $content['direction']  ?? 'horizontal';
                $linkColor  = $content['linkColor']  ?? '#1e293b';
                $hoverColor = $content['hoverColor'] ?? '#6366f1';
                $fontSize   = (int)($content['fontSize'] ?? 14);
                $fontWeight = (int)($content['fontWeight'] ?? 500);
                $gap        = (int)($content['gap'] ?? 24);

                $flexDir   = $direction === 'vertical' ? 'column' : 'row';
                $menuItems = collect();
                if ($menuSlug) {
                    try {
                        // جستجو اول با location (فیلد اصلی)، سپس fallback به name
                        $menuModel = \App\Models\Menu::where('location', $menuSlug)->first()
                                  ?? \App\Models\Menu::where('name', $menuSlug)->first();
                        if ($menuModel) {
                            $menuItems = collect($menuModel->items ?? []);
                        }
                    } catch (\Throwable $e) {
                        $menuItems = collect();
                    }
                }

                $html .= "<nav style=\"display:flex;flex-direction:{$flexDir};gap:{$gap}px;align-items:center;flex-wrap:wrap;list-style:none;margin:0;padding:0\">";
                if ($menuItems->isNotEmpty()) {
                    foreach ($menuItems as $item) {
                        $label = htmlspecialchars($item['label'] ?? $item['title'] ?? '', ENT_QUOTES);
                        $url   = htmlspecialchars($item['url']   ?? $item['href']  ?? '#', ENT_QUOTES);
                        $html .= "<a href=\"{$url}\" style=\"color:{$linkColor};font-size:{$fontSize}px;font-weight:{$fontWeight};text-decoration:none;white-space:nowrap;transition:color .2s\""
                               . " onmouseover=\"this.style.color='{$hoverColor}'\" onmouseout=\"this.style.color='{$linkColor}'\">"
                               . $label . "</a>";
                    }
                } else {
                    $html .= "<span style=\"font-size:{$fontSize}px;color:#94a3b8\">منو انتخاب نشده</span>";
                }
                $html .= "</nav>";
                break;

            case 'search-bar':
                $placeholder  = htmlspecialchars($content['placeholder'] ?? 'جستجو کنید...', ENT_QUOTES);
                $action       = htmlspecialchars($content['action']      ?? '/search',       ENT_QUOTES);
                $paramName    = htmlspecialchars($content['paramName']   ?? 'q',             ENT_QUOTES);
                $sbBg         = $content['bgColor']      ?? '#f1f5f9';
                $sbIconColor  = $content['iconColor']    ?? '#6366f1';
                $sbWidth      = $content['width']        ?? '100%';
                $sbRadius     = (int)($content['borderRadius'] ?? 8);

                $html .= "<form action=\"{$action}\" method=\"GET\" style=\"display:flex;align-items:center;background:{$sbBg};border-radius:{$sbRadius}px;padding:8px 12px;width:{$sbWidth};border:1px solid #e2e8f0\">"
                       . "<button type=\"submit\" style=\"background:none;border:none;padding:0;margin-left:8px;cursor:pointer;flex-shrink:0\">"
                       . "<i class=\"fa-solid fa-magnifying-glass\" style=\"color:{$sbIconColor};font-size:16px\"></i>"
                       . "</button>"
                       . "<input type=\"text\" name=\"{$paramName}\" placeholder=\"{$placeholder}\""
                       . " style=\"border:none;background:transparent;outline:none;font-size:14px;color:#374151;flex:1;font-family:Vazirmatn,Tahoma,sans-serif;direction:rtl\">"
                       . "</form>";
                break;

            case 'header-cart':
                $cartUrl   = htmlspecialchars($content['cartUrl']   ?? '/cart', ENT_QUOTES);
                $iconColor = $content['iconColor']  ?? '#1e293b';
                $badgeColor= $content['badgeColor'] ?? '#6366f1';
                $iconSize  = (int)($content['iconSize'] ?? 22);
                $showLabel = !empty($content['showLabel']);

                // try to get real cart count
                $cartCount = 0;
                try {
                    $cartSvc   = app(\Modules\Shop\Services\CartService::class);
                    $cartCount = $cartSvc->count();
                } catch (\Throwable $e) {}

                $labelHtml  = $showLabel ? "<span style=\"font-size:13px;font-weight:500;color:{$iconColor}\">سبد خرید</span>" : '';
                $badgeHtml  = "<span class=\"js-cart-count\" style=\"position:absolute;top:-4px;right:-6px;background:{$badgeColor};color:#fff;border-radius:50%;min-width:18px;height:18px;font-size:10px;display:flex;align-items:center;justify-content:center;font-weight:700;padding:0 3px\">"
                            . ($cartCount ?: '') . "</span>";

                $html .= "<a href=\"{$cartUrl}\" style=\"display:inline-flex;align-items:center;gap:6px;text-decoration:none;position:relative;padding:4px\">"
                       . $labelHtml
                       . "<span style=\"position:relative\">"
                       . "<i class=\"fa-solid fa-cart-shopping\" style=\"font-size:{$iconSize}px;color:{$iconColor}\"></i>"
                       . $badgeHtml
                       . "</span>"
                       . "</a>";
                break;

            case 'header-button':
                $btnText    = htmlspecialchars($content['text']   ?? 'تماس با ما', ENT_QUOTES);
                $btnUrl     = htmlspecialchars($content['url']    ?? '#',           ENT_QUOTES);
                $btnTarget  = htmlspecialchars($content['target'] ?? '_self',       ENT_QUOTES);
                $btnBg      = $content['bgColor']    ?? '#6366f1';
                $btnTc      = $content['textColor']  ?? '#ffffff';
                $btnFs      = (int)($content['fontSize']     ?? 14);
                $btnRadius  = (int)($content['borderRadius'] ?? 8);
                $btnPx      = (int)($content['paddingX']     ?? 20);
                $btnPy      = (int)($content['paddingY']     ?? 10);
                $btnIcon    = $content['icon'] ?? '';
                $iconHtml   = $btnIcon ? "<i class=\"" . htmlspecialchars($btnIcon, ENT_QUOTES) . "\" style=\"margin-left:6px\"></i>" : '';

                $html .= "<a href=\"{$btnUrl}\" target=\"{$btnTarget}\""
                       . " style=\"display:inline-flex;align-items:center;justify-content:center;background:{$btnBg};color:{$btnTc};padding:{$btnPy}px {$btnPx}px;border-radius:{$btnRadius}px;font-size:{$btnFs}px;font-weight:600;text-decoration:none;transition:opacity .2s\""
                       . " onmouseover=\"this.style.opacity='.85'\" onmouseout=\"this.style.opacity='1'\">"
                       . $iconHtml . $btnText . "</a>";
                break;
        }

        $html .= "</div>\n";
        return $html;
    }
}

// ── MAIN RECURSIVE CONTAINER RENDERER ────────────────────────────────────
if (!function_exists('renderContainer')) {
    function renderContainer(array $container, int $depth = 0, array $parentCtx = []): string {
        $maxDepth = config('builder.max_nesting_depth', 10);
        if ($depth > $maxDepth) {
            return '<!-- max nesting depth (' . $maxDepth . ') reached -->';
        }

        // Conditional display
        $condDisplay = $container['advanced']['conditionalDisplay'] ?? [];
        if (!empty($condDisplay['enabled'])) {
            foreach ($condDisplay['rules'] ?? [] as $rule) {
                if (($rule['type'] ?? '') === 'auth') {
                    $wantAuth = filter_var($rule['value'] ?? true, FILTER_VALIDATE_BOOLEAN);
                    if (auth()->check() !== $wantAuth) return '';
                }
            }
        }

        // Widget short-circuit
        if (($container['type'] ?? 'container') === 'widget') {
            return pbRenderWidget($container);
        }

        $id       = $container['id']       ?? '';
        $adv      = $container['advanced'] ?? [];
        $s        = $container['style']    ?? [];
        $l        = $container['layout']   ?? [];
        $cssId    = $adv['cssId']          ?? '';
        $cssClass = $adv['cssClass']       ?? '';

        // Responsive hide classes
        $hideClasses = '';
        if (!empty($adv['hideDesktop'])) $hideClasses .= ' pb-hide-desktop';
        if (!empty($adv['hideTablet']))  $hideClasses .= ' pb-hide-tablet';
        if (!empty($adv['hideMobile']))  $hideClasses .= ' pb-hide-mobile';

        $inlineStyle = 'position:relative;' . pbContainerStyle($container, $parentCtx, $depth);

        // Custom attributes (Phase 7.3): the designer types the full
        // attribute name themselves (one `key|value` per line in the
        // textarea), so the stored key is used verbatim — no `data-` prefix
        // added here.
        $customDataAttrs = '';
        foreach ($adv['customAttributes'] ?? [] as $attr) {
            if (!empty($attr['key'])) {
                $customDataAttrs .= ' ' . htmlspecialchars($attr['key'])
                                 . '="' . htmlspecialchars($attr['value'] ?? '') . '"';
            }
        }

        // Entrance animation data attributes
        $entranceAttrs = '';
        $entrance = ($adv['motionEffects'] ?? [])['entrance'] ?? [];
        if (!empty($entrance['animation']) && $entrance['animation'] !== 'none') {
            $entranceAttrs  = ' data-entrance="' . htmlspecialchars($entrance['animation']) . '"';
            $entranceAttrs .= ' data-entrance-duration="' . (int)($entrance['duration'] ?? 1000) . '"';
            $entranceAttrs .= ' data-entrance-delay="' . (int)($entrance['delay'] ?? 0) . '"';
        }

        // Scroll parallax data attribute
        $parallaxAttrs = '';
        $scroll = ($adv['motionEffects'] ?? [])['scroll'] ?? [];
        if (!empty($scroll['enabled'])) {
            $pJson         = json_encode(['speed' => $scroll['speed'] ?? 4, 'direction' => $scroll['direction'] ?? 'vertical']);
            $parallaxAttrs = " data-parallax='" . htmlspecialchars($pJson, ENT_QUOTES) . "'";
        }

        // Build opening tag — use htmlTag (Elementor-parity)
        $validTags = ['div', 'section', 'article', 'main', 'header', 'footer', 'aside'];
        $htmlTag   = in_array($l['htmlTag'] ?? 'div', $validTags, true) ? ($l['htmlTag'] ?? 'div') : 'div';
        $allClass  = trim('pb-c ' . $cssClass . $hideClasses);
        $html      = '<' . $htmlTag;
        if ($cssId) $html .= ' id="' . htmlspecialchars($cssId) . '"';
        $html .= ' data-container-id="' . htmlspecialchars($id) . '"';
        $html .= ' class="' . $allClass . '"';
        $html .= ' style="' . $inlineStyle . '"';
        $html .= $customDataAttrs . $entranceAttrs . $parallaxAttrs;
        $html .= ">\n";

        // Video background
        $bg = $s['background'] ?? [];
        if (($bg['type'] ?? '') === 'video' && !empty($bg['video']['url'])) {
            $poster = htmlspecialchars($bg['video']['fallbackImage'] ?? '');
            $src    = htmlspecialchars($bg['video']['url']);
            $html  .= "<video autoplay muted loop playsinline poster=\"{$poster}\""
                    . " style=\"position:absolute;inset:0;width:100%;height:100%;object-fit:cover;z-index:0\">"
                    . "<source src=\"{$src}\" type=\"video/mp4\"></video>\n";
        }

        // Overlay
        $overlay = $s['overlay'] ?? [];
        if (!empty($overlay['enabled'])) {
            $oOpacity = number_format((float)($overlay['opacity'] ?? 50) / 100, 2);
            $oType    = $overlay['type'] ?? 'color';
            if ($oType === 'gradient') {
                $og    = $overlay['gradient'] ?? [];
                $stops = implode(', ', array_map(
                    fn ($st) => ($st['color'] ?? '#000') . ' ' . ($st['position'] ?? 0) . '%',
                    $og['stops'] ?? []
                ));
                $obg = (($og['type'] ?? 'linear') === 'linear')
                    ? "linear-gradient(" . ($og['angle'] ?? 135) . "deg,{$stops})"
                    : "radial-gradient(circle,{$stops})";
                $overlayStyle = "background:{$obg};opacity:{$oOpacity}";
            } elseif ($oType === 'image' && !empty($overlay['image']['src'])) {
                $oImg         = $overlay['image'];
                $oImgSrc      = htmlspecialchars($oImg['src']);
                $oImgPosition = htmlspecialchars($oImg['position']   ?? 'center center');
                $oImgSize     = htmlspecialchars($oImg['size']       ?? 'cover');
                $oImgRepeat   = htmlspecialchars($oImg['repeat']     ?? 'no-repeat');
                $oImgAttach   = htmlspecialchars($oImg['attachment'] ?? 'scroll');
                $overlayStyle = "background-image:url('{$oImgSrc}');background-position:{$oImgPosition};"
                              . "background-size:{$oImgSize};background-repeat:{$oImgRepeat};"
                              . "background-attachment:{$oImgAttach};opacity:{$oOpacity}";
            } else {
                $oColor       = htmlspecialchars($overlay['color'] ?? 'rgba(0,0,0,0.5)');
                $overlayStyle = "background:{$oColor};opacity:{$oOpacity}";
            }
            $html .= "<div style=\"position:absolute;inset:0;pointer-events:none;z-index:1;{$overlayStyle}\"></div>\n";
        }

        // Shape dividers
        $html .= pbShapeDividers($container);

        // Block reveal
        $blockReveal = $adv['blockReveal'] ?? [];
        if (!empty($blockReveal['enabled'])) {
            $revealType  = htmlspecialchars($blockReveal['type']  ?? 'reveal-left');
            $revealColor = htmlspecialchars($blockReveal['color'] ?? '#6366f1');
            $html .= "<div class=\"{$revealType}\" data-reveal"
                   . " style=\"background-color:{$revealColor}\"></div>\n";
        }

        // Particles
        $particles = $adv['particles'] ?? [];
        if (!empty($particles['enabled'])) {
            $pData = htmlspecialchars(json_encode($particles), ENT_QUOTES);
            $html .= "<div id=\"particles-" . htmlspecialchars($id) . "\""
                   . " data-particles='{$pData}'"
                   . " style=\"position:absolute;inset:0;z-index:0;pointer-events:none;overflow:hidden\"></div>\n";
        }

        // Inner children wrapper — carries the flex/grid layout
        $isGrid     = ($l['containerType'] ?? 'flex') === 'grid';
        $innerStyle = 'position:relative;z-index:2;width:100%';
        if ($isGrid) {
            // Mirrors childrenAreaStyle()'s grid branch in pagebuilder.js
            // (canvas editor) — this was previously just 'display:contents'
            // (no grid CSS at all), so any grid container looked right in
            // the editor but rendered with zero grid layout on the live site.
            $gCols        = $l['gridCols'] ?? 3;
            $gRows        = $l['gridRowsCount'] ?? 2;
            $gRowGap      = $l['gridRowGap'] ?? '' ?: '0px';
            $gColGap      = $l['gridColGap'] ?? '' ?: '0px';
            $gColTemplate = $l['gridColTemplate'] ?? '' ?: ('repeat(' . $gCols . ',1fr)');
            $innerStyle .= ';display:grid';
            $innerStyle .= ";grid-template-columns:{$gColTemplate}";
            $innerStyle .= ";grid-template-rows:repeat({$gRows},1fr)";
            $innerStyle .= ";gap:{$gRowGap} {$gColGap}";
            if (!empty($l['gridAutoFlow']))     $innerStyle .= ";grid-auto-flow:{$l['gridAutoFlow']}";
            if (!empty($l['gridJustifyItems'])) $innerStyle .= ";justify-items:{$l['gridJustifyItems']}";
            if (!empty($l['gridAlignItems']))   $innerStyle .= ";align-items:{$l['gridAlignItems']}";
        } else {
            $innerStyle .= ';display:flex';
            $innerStyle .= ';flex-direction:'  . ($l['direction'] ?? 'row');
            $innerStyle .= ';justify-content:' . ($l['justify']   ?? 'flex-start');
            $innerStyle .= ';align-items:'     . ($l['align']     ?? 'stretch');
            // Real Elementor's default is No Wrap (mirrors childrenAreaStyle()
            // in pagebuilder.js — see the note there).
            $innerStyle .= ';flex-wrap:'       . (($l['wrap'] ?? false) ? 'wrap' : 'nowrap');
            $gUnit = $l['gap']['unit'] ?? 'px';
            $gR    = $l['gap']['row']  ?? 0;
            $gC    = $l['gap']['col']  ?? 0;
            $innerStyle .= ";gap:{$gR}{$gUnit} {$gC}{$gUnit}";
            // Align content (when wrap=true, Elementor-parity)
            $ac = $l['alignContent'] ?? 'normal';
            if ($ac && $ac !== 'normal') $innerStyle .= ";align-content:{$ac}";
        }
        if (!empty($l['stretchRows']) && ($l['contentWidth'] ?? 'full') === 'boxed') {
            $maxW = $l['boxedMaxWidth'] ?? 1140;
            $innerStyle .= ";max-width:{$maxW}px;margin-left:auto;margin-right:auto";
        }
        $html      .= "<div class=\"pb-ci\" style=\"{$innerStyle}\">\n";
        $childCtx = [];
        if (!$isGrid && ($l['direction'] ?? 'row') === 'row') {
            $gapCol   = (int)($l['gap']['col'] ?? 0);
            $gapUnit  = $l['gap']['unit'] ?? 'px';
            $siblings = count($container['children'] ?? []);
            if ($siblings > 1 && $gapCol > 0 && $gapUnit === 'px') {
                $childCtx = ['gapCol' => $gapCol, 'siblings' => $siblings];
            }
        }
        foreach ($container['children'] ?? [] as $child) {
            $html .= renderContainer($child, $depth + 1, $childCtx);
        }
        $html .= "</div>\n</{$htmlTag}>\n";

        return $html;
    }
}

// ── RESPONSIVE CSS GENERATOR (Part C) ────────────────────────────────────
if (!function_exists('pbBuildResponsiveCss')) {
    function pbBuildResponsiveCss(array $containers): string {
        $css = '';
        foreach ($containers as $container) {
            if (($container['type'] ?? 'container') === 'widget') continue;
            $id  = $container['id'] ?? '';
            $l   = $container['layout']   ?? [];
            $adv = $container['advanced'] ?? [];

            // ⚠️ !important on every declaration below, same reason as the
            // hover CSS generator (pbBuildCustomCss): the desktop value of
            // width/min-height/padding/margin/flex-direction/justify-content/
            // align-items/flex-wrap/gap/align-content is always written as an
            // INLINE style="" attribute (pbContainerStyle() / the .pb-ci
            // wrapper below), which unconditionally beats a non-!important
            // external media-query rule regardless of viewport match — so
            // without !important, these breakpoint overrides were syntactically
            // correct but never visually applied at any screen size (confirmed
            // live: at a matching viewport, getComputedStyle() still showed the
            // desktop value).
            // Each $decls entry may itself be a compound "a:1;b:2" string
            // (pbSpacingLonghand returns 4 longhand sides joined by ';' as a
            // single array element) — split before appending !important so
            // every side gets it, not just the last one in the string.
            $important = function (array $decls): string {
                $all = [];
                foreach ($decls as $d) {
                    foreach (explode(';', $d) as $piece) {
                        $piece = trim($piece);
                        if ($piece !== '') $all[] = $piece . ' !important';
                    }
                }
                return implode(';', $all);
            };

            // Tablet overrides — outer container
            $tab = [];
            $wT  = $l['width_tablet'] ?? null;
            if ($wT) $tab[] = "width:{$wT['value']}{$wT['unit']}";
            $mhT = $l['minHeight_tablet'] ?? null;
            if ($mhT && ($mhT['value'] ?? 0) > 0) $tab[] = "min-height:{$mhT['value']}{$mhT['unit']}";
            $pT = pbSpacingLonghand($adv['padding_tablet'] ?? null, 'padding');
            if ($pT !== '') $tab[] = $pT;
            $mT = pbSpacingLonghand($adv['margin_tablet'] ?? null, 'margin');
            if ($mT !== '') $tab[] = $mT;
            if ($tab) $css .= "@media (max-width:" . PB_BREAKPOINT_TABLET . "px){[data-container-id=\"{$id}\"]{" . $important($tab) . "}}\n";

            // Tablet overrides — inner flex wrapper (.pb-ci) — Elementor-parity responsive flex
            $tabInner = [];
            $dirT  = $l['direction_tablet']    ?? null;
            if ($dirT !== null)  $tabInner[] = "flex-direction:{$dirT}";
            $jusT  = $l['justify_tablet']      ?? null;
            if ($jusT !== null)  $tabInner[] = "justify-content:{$jusT}";
            $aliT  = $l['align_tablet']        ?? null;
            if ($aliT !== null)  $tabInner[] = "align-items:{$aliT}";
            $wrapT = $l['wrap_tablet']         ?? null;
            if ($wrapT !== null) $tabInner[] = "flex-wrap:" . ($wrapT ? 'wrap' : 'nowrap');
            $gapT  = $l['gap_tablet']          ?? null;
            if ($gapT !== null) {
                $gU = $gapT['unit'] ?? 'px';
                $tabInner[] = "gap:{$gapT['row']}{$gU} {$gapT['col']}{$gU}";
            }
            $acT = $l['alignContent_tablet'] ?? null;
            if ($acT !== null && $acT !== 'normal') $tabInner[] = "align-content:{$acT}";
            if ($tabInner) $css .= "@media (max-width:" . PB_BREAKPOINT_TABLET . "px){[data-container-id=\"{$id}\"] .pb-ci{" . $important($tabInner) . "}}\n";

            // Mobile overrides — outer container
            $mob = [];
            $wM  = $l['width_mobile'] ?? null;
            if ($wM) $mob[] = "width:{$wM['value']}{$wM['unit']}";
            $mhM = $l['minHeight_mobile'] ?? null;
            if ($mhM && ($mhM['value'] ?? 0) > 0) $mob[] = "min-height:{$mhM['value']}{$mhM['unit']}";
            $pM = pbSpacingLonghand($adv['padding_mobile'] ?? null, 'padding');
            if ($pM !== '') $mob[] = $pM;
            $mM = pbSpacingLonghand($adv['margin_mobile'] ?? null, 'margin');
            if ($mM !== '') $mob[] = $mM;
            if ($mob) $css .= "@media (max-width:" . PB_BREAKPOINT_MOBILE . "px){[data-container-id=\"{$id}\"]{" . $important($mob) . "}}\n";

            // Mobile overrides — inner flex wrapper (.pb-ci) — Elementor-parity responsive flex
            $mobInner = [];
            $dirM  = $l['direction_mobile']    ?? null;
            if ($dirM !== null)  $mobInner[] = "flex-direction:{$dirM}";
            $jusM  = $l['justify_mobile']      ?? null;
            if ($jusM !== null)  $mobInner[] = "justify-content:{$jusM}";
            $aliM  = $l['align_mobile']        ?? null;
            if ($aliM !== null)  $mobInner[] = "align-items:{$aliM}";
            $wrapM = $l['wrap_mobile']         ?? null;
            if ($wrapM !== null) $mobInner[] = "flex-wrap:" . ($wrapM ? 'wrap' : 'nowrap');
            $gapM  = $l['gap_mobile']          ?? null;
            if ($gapM !== null) {
                $gU = $gapM['unit'] ?? 'px';
                $mobInner[] = "gap:{$gapM['row']}{$gU} {$gapM['col']}{$gU}";
            }
            $acM = $l['alignContent_mobile'] ?? null;
            if ($acM !== null && $acM !== 'normal') $mobInner[] = "align-content:{$acM}";
            if ($mobInner) $css .= "@media (max-width:" . PB_BREAKPOINT_MOBILE . "px){[data-container-id=\"{$id}\"] .pb-ci{" . $important($mobInner) . "}}\n";

            if (!empty($container['children'])) {
                $css .= pbBuildResponsiveCss($container['children']);
            }
        }
        return $css;
    }
}

// ── HOVER + CUSTOM CSS GENERATOR (Part D) ────────────────────────────────
if (!function_exists('pbBuildCustomCss')) {
    function pbBuildCustomCss(array $containers): string {
        $css = '';
        foreach ($containers as $container) {
            // Widgets used to be skipped entirely here — real :hover CSS for
            // any widget-level hover field (heading's border/shadow hover,
            // Advanced tab item 3) was generated nowhere, so the data saved
            // correctly but nothing ever happened when a visitor's mouse
            // actually moved over the widget. Every field this loop reads is
            // ??-guarded, so a widget (no backgroundHover/transformHover/
            // children) just contributes nothing for whichever fields it
            // doesn't have — safe to process both types the same way.
            $id  = $container['id'] ?? '';
            $adv = $container['advanced'] ?? [];
            $s   = $container['style']    ?? [];

            // Background hover
            // ⚠️ !important is required on every declaration below: the
            // NORMAL state of these same properties (background-color,
            // border-*, box-shadow, transform) is always written as an
            // INLINE style="" attribute on this same element (pbContainerStyle()
            // / pbRenderWidget()). Per CSS cascade rules, an inline style
            // always wins over a non-!important external stylesheet rule —
            // regardless of selector specificity or :hover matching — so
            // without !important here, hover CSS was syntactically correct
            // but visually inert (confirmed live: an external, non-!important
            // rule targeting this exact element left getComputedStyle()
            // completely unchanged; adding !important to the same rule made
            // it apply immediately).
            $bgH = $s['backgroundHover'] ?? [];
            if (!empty($bgH['color'])) {
                $css .= "[data-container-id=\"{$id}\"]:hover{background-color:{$bgH['color']} !important;transition:background-color 0.3s ease}\n";
            }

            // Border hover — two pre-existing gaps fixed here: this rule only
            // ever emitted border-style/border-color, never border-width or
            // border-radius, so a hover border configured with a different
            // thickness OR curvature than the normal state silently kept the
            // normal value on :hover. Longhand per-side, same as the normal
            // border block above.
            $bH = $s['borderHover'] ?? [];
            if (!empty($bH['type']) && $bH['type'] !== 'none') {
                $dur  = (int)($bH['transitionDuration'] ?? 300);
                $bhW  = $bH['width'] ?? [];
                $bStyle = "border-style:{$bH['type']} !important;border-color:" . ($bH['color'] ?? '#e5e7eb') . ' !important'
                        . ";border-top-width:"    . ($bhW['top']    ?? 1) . 'px !important'
                        . ";border-right-width:"  . ($bhW['right']  ?? 1) . 'px !important'
                        . ";border-bottom-width:" . ($bhW['bottom'] ?? 1) . 'px !important'
                        . ";border-left-width:"   . ($bhW['left']   ?? 1) . 'px !important';
                $bhR = $bH['radius'] ?? [];
                if (!empty($bhR)) {
                    $bhRtl = ($bhR['tl'] ?? '') !== '' ? $bhR['tl'] : 0;
                    $bhRtr = ($bhR['tr'] ?? '') !== '' ? $bhR['tr'] : 0;
                    $bhRbr = ($bhR['br'] ?? '') !== '' ? $bhR['br'] : 0;
                    $bhRbl = ($bhR['bl'] ?? '') !== '' ? $bhR['bl'] : 0;
                    $bhRu  = $bhR['unit'] ?? 'px';
                    $bStyle .= ";border-radius:{$bhRtl}{$bhRu} {$bhRtr}{$bhRu} {$bhRbr}{$bhRu} {$bhRbl}{$bhRu} !important";
                }
                $bStyle .= ";transition:border {$dur}ms ease";
                $css .= "[data-container-id=\"{$id}\"]:hover{{$bStyle}}\n";
            }

            // Shadow hover
            $shH = $s['shadowHover'] ?? [];
            if (!empty($shH['enabled'])) {
                $inset  = !empty($shH['inset']) ? 'inset ' : '';
                $shadow = "{$inset}{$shH['x']}px {$shH['y']}px {$shH['blur']}px {$shH['spread']}px {$shH['color']}";
                $css   .= "[data-container-id=\"{$id}\"]:hover{box-shadow:{$shadow} !important;transition:box-shadow 0.3s ease}\n";
            }

            // Global link color
            $gc = $s['globalColors'] ?? [];
            if (!empty($gc['linkColor'])) {
                $css .= "[data-container-id=\"{$id}\"] a{color:{$gc['linkColor']}}\n";
            }

            // Hover transform
            $th = $adv['transformHover'] ?? [];
            $ht = [];
            if (!empty($th['rotate']))                         $ht[] = "rotate({$th['rotate']}deg)";
            if (!empty($th['rotateX']))                        $ht[] = "rotateX({$th['rotateX']}deg)";
            if (!empty($th['rotateY']))                        $ht[] = "rotateY({$th['rotateY']}deg)";
            if (!empty($th['skewX']))                          $ht[] = "skewX({$th['skewX']}deg)";
            if (!empty($th['skewY']))                          $ht[] = "skewY({$th['skewY']}deg)";
            if (($th['scaleX'] ?? 1) != 1 || ($th['scaleY'] ?? 1) != 1) $ht[] = "scale({$th['scaleX']},{$th['scaleY']})";
            if (!empty($th['flipH'])) $ht[] = 'scaleX(-1)';
            if (!empty($th['flipV'])) $ht[] = 'scaleY(-1)';
            if ($ht) {
                $dur = (int)($th['transitionDuration'] ?? 300);
                $css .= "[data-container-id=\"{$id}\"]:hover{transform:" . implode(' ', $ht) . " !important;transition:transform {$dur}ms ease}\n";
            }

            // Custom CSS (selector keyword → data-container-id selector)
            $customCssField = trim($adv['customCss'] ?? '');
            if ($customCssField) {
                $css .= str_replace('selector', "[data-container-id=\"{$id}\"]", $customCssField) . "\n";
            }

            if (!empty($container['children'])) {
                $css .= pbBuildCustomCss($container['children']);
            }
        }
        return $css;
    }
}
@endphp
