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
                       . "style=\"width:{$width}%;height:100%;fill:{$color}\">"
                       . "<path d=\"{$path}\"/></svg></div>\n";
        }
        return $result;
    }
}

// ── RESPONSIVE BREAKPOINTS (Phase 5.1/5.4) — single named source, mirrored
// by CANVAS_BREAKPOINTS in resources/js/pagebuilder.js (the editor's own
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
    function pbContainerStyle(array $container, array $parentCtx = []): string {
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

        // MinHeight
        $mhVal  = $l['minHeight']['value'] ?? 0;
        $mhUnit = $l['minHeight']['unit']  ?? 'px';
        if ($mhVal > 0) $css[] = "min-height:{$mhVal}{$mhUnit}";

        // Content width boxed
        if (($l['contentWidth'] ?? 'full') === 'boxed') {
            $maxW  = $l['boxedMaxWidth'] ?? 1200;
            $css[] = "max-width:{$maxW}px";
            $css[] = 'margin-left:auto';
            $css[] = 'margin-right:auto';
        }

        // Background
        $bgType = $bg['type'] ?? 'classic';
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
        if (!empty($r) && (($r['tl'] ?? 0) + ($r['tr'] ?? 0) + ($r['br'] ?? 0) + ($r['bl'] ?? 0)) > 0) {
            $ru    = $r['unit'] ?? 'px';
            $css[] = "border-radius:{$r['tl']}{$ru} {$r['tr']}{$ru} {$r['br']}{$ru} {$r['bl']}{$ru}";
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
        $html     = "<div{$idAttr} class=\"{$allClass}\" data-container-id=\"" . htmlspecialchars($id) . "\">\n";

        switch ($wType) {
            case 'heading':
                $tag    = in_array($content['tag'] ?? 'h2', ['h1','h2','h3','h4','h5','h6']) ? ($content['tag'] ?? 'h2') : 'h2';
                $color  = htmlspecialchars($content['color']      ?? '#1e293b');
                $align  = htmlspecialchars($content['align']      ?? 'right');
                $size   = (int)($content['fontSize']   ?? 32);
                $weight = (int)($content['fontWeight'] ?? 700);
                $text   = htmlspecialchars($content['text'] ?? '');
                $html  .= "<{$tag} style=\"color:{$color};text-align:{$align};font-size:{$size}px;font-weight:{$weight};margin:0\">{$text}</{$tag}>\n";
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

        $inlineStyle = 'position:relative;' . pbContainerStyle($container, $parentCtx);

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

        // Build opening tag
        $allClass = trim('pb-c ' . $cssClass . $hideClasses);
        $html     = '<div';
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
            $innerStyle .= ';display:contents';
        } else {
            $innerStyle .= ';display:flex';
            $innerStyle .= ';flex-direction:'  . ($l['direction'] ?? 'row');
            $innerStyle .= ';justify-content:' . ($l['justify']   ?? 'flex-start');
            $innerStyle .= ';align-items:'     . ($l['align']     ?? 'stretch');
            $innerStyle .= ';flex-wrap:'       . (($l['wrap'] ?? true) ? 'wrap' : 'nowrap');
            $gUnit = $l['gap']['unit'] ?? 'px';
            $gR    = $l['gap']['row']  ?? 0;
            $gC    = $l['gap']['col']  ?? 0;
            $innerStyle .= ";gap:{$gR}{$gUnit} {$gC}{$gUnit}";
        }
        $html      .= "<div style=\"{$innerStyle}\">\n";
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
        $html .= "</div>\n</div>\n";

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

            // Tablet overrides
            $tab = [];
            $wT  = $l['width_tablet'] ?? null;
            if ($wT) $tab[] = "width:{$wT['value']}{$wT['unit']}";
            $mhT = $l['minHeight_tablet'] ?? null;
            if ($mhT && ($mhT['value'] ?? 0) > 0) $tab[] = "min-height:{$mhT['value']}{$mhT['unit']}";
            $pT = pbSpacingLonghand($adv['padding_tablet'] ?? null, 'padding');
            if ($pT !== '') $tab[] = $pT;
            $mT = pbSpacingLonghand($adv['margin_tablet'] ?? null, 'margin');
            if ($mT !== '') $tab[] = $mT;
            if ($tab) $css .= "@media (max-width:" . PB_BREAKPOINT_TABLET . "px){[data-container-id=\"{$id}\"]{" . implode(';', $tab) . "}}\n";

            // Mobile overrides
            $mob = [];
            $wM  = $l['width_mobile'] ?? null;
            if ($wM) $mob[] = "width:{$wM['value']}{$wM['unit']}";
            $mhM = $l['minHeight_mobile'] ?? null;
            if ($mhM && ($mhM['value'] ?? 0) > 0) $mob[] = "min-height:{$mhM['value']}{$mhM['unit']}";
            $pM = pbSpacingLonghand($adv['padding_mobile'] ?? null, 'padding');
            if ($pM !== '') $mob[] = $pM;
            $mM = pbSpacingLonghand($adv['margin_mobile'] ?? null, 'margin');
            if ($mM !== '') $mob[] = $mM;
            if ($mob) $css .= "@media (max-width:" . PB_BREAKPOINT_MOBILE . "px){[data-container-id=\"{$id}\"]{" . implode(';', $mob) . "}}\n";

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
            if (($container['type'] ?? 'container') === 'widget') continue;
            $id  = $container['id'] ?? '';
            $adv = $container['advanced'] ?? [];
            $s   = $container['style']    ?? [];

            // Background hover
            $bgH = $s['backgroundHover'] ?? [];
            if (!empty($bgH['color'])) {
                $css .= "[data-container-id=\"{$id}\"]:hover{background-color:{$bgH['color']};transition:background-color 0.3s ease}\n";
            }

            // Border hover
            $bH = $s['borderHover'] ?? [];
            if (!empty($bH['type']) && $bH['type'] !== 'none') {
                $dur    = (int)($bH['transitionDuration'] ?? 300);
                $bStyle = "border-style:{$bH['type']};border-color:" . ($bH['color'] ?? '#e5e7eb')
                        . ";transition:border {$dur}ms ease";
                $css .= "[data-container-id=\"{$id}\"]:hover{{$bStyle}}\n";
            }

            // Shadow hover
            $shH = $s['shadowHover'] ?? [];
            if (!empty($shH['enabled'])) {
                $inset  = !empty($shH['inset']) ? 'inset ' : '';
                $shadow = "{$inset}{$shH['x']}px {$shH['y']}px {$shH['blur']}px {$shH['spread']}px {$shH['color']}";
                $css   .= "[data-container-id=\"{$id}\"]:hover{box-shadow:{$shadow};transition:box-shadow 0.3s ease}\n";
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
                $css .= "[data-container-id=\"{$id}\"]:hover{transform:" . implode(' ', $ht) . ";transition:transform {$dur}ms ease}\n";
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

$allContainers = $page->config['containers'] ?? [];
$responsiveCss = pbBuildResponsiveCss($allContainers);
$customCss     = pbBuildCustomCss($allContainers);
@endphp
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>{{ $page->title }}</title>
  <link rel="stylesheet" href="{{ asset('css/builder-animations.css') }}">
  <style>
    * { box-sizing: border-box; }
    body { margin: 0; font-family: 'Vazirmatn','Segoe UI',sans-serif; }
    @@media (min-width: 1025px) { .pb-hide-desktop { display:none !important; } }
    @@media (min-width: 768px) and (max-width: 1024px) { .pb-hide-tablet { display:none !important; } }
    @@media (max-width: 767px) { .pb-hide-mobile { display:none !important; } }
    /* RESPONSIVE WIDTH/PADDING/MARGIN OVERRIDES */
    {!! $responsiveCss !!}
    /* HOVER + CUSTOM CSS */
    {!! $customCss !!}
  </style>
</head>
<body>
  @foreach($page->config['containers'] ?? [] as $container)
    {!! renderContainer($container) !!}
  @endforeach

  <!-- Particles + entrance animation runtime (lightweight, public version) -->
  <script src="https://cdn.jsdelivr.net/npm/tsparticles@2/tsparticles.bundle.min.js"></script>
  <script>
    // IntersectionObserver for entrance animations
    document.querySelectorAll('[data-entrance]').forEach(el => {
      const obs = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
          if (entry.isIntersecting) {
            const anim = el.dataset.entrance;
            const duration = el.dataset.entranceDuration || 1000;
            const delay = el.dataset.entranceDelay || 0;
            el.style.animationDuration = duration + 'ms';
            el.style.animationDelay = delay + 'ms';
            el.classList.add('pb-anim-' + anim);
            obs.disconnect();
          }
        });
      }, { threshold: 0.2 });
      obs.observe(el);
    });
    // Block reveal
    document.querySelectorAll('[data-reveal]').forEach(el => {
      const obs = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
          if (entry.isIntersecting) {
            el.classList.add('pb-reveal-active');
            obs.disconnect();
          }
        });
      }, { threshold: 0.2 });
      obs.observe(el);
    });
    // Particles
    document.querySelectorAll('[data-particles]').forEach(el => {
      const cfg = JSON.parse(el.dataset.particles);
      tsParticles.load(el.id, {
        particles: {
          number:  { value: cfg.density },
          color:   { value: cfg.color },
          move:    { speed: cfg.speed },
          opacity: { value: cfg.opacity ?? 1 },
          shape:   { type: cfg.shape || 'circle' },
          size:    { value: { min: cfg.sizeMin ?? 2, max: cfg.sizeMax ?? 5 } }
        },
        background: { color: 'transparent' }
      });
    });
    // Scroll parallax (lightweight)
    const parallaxEls = document.querySelectorAll('[data-parallax]');
    if (parallaxEls.length) {
      window.addEventListener('scroll', () => {
        requestAnimationFrame(() => {
          parallaxEls.forEach(el => {
            const cfg = JSON.parse(el.dataset.parallax);
            const rect = el.getBoundingClientRect();
            const progress = 1 - (rect.top / window.innerHeight);
            const offset = (progress - 0.5) * cfg.speed * 50;
            el.style.transform = cfg.direction === 'horizontal'
              ? `translateX(${offset}px)` : `translateY(${offset}px)`;
          });
        });
      });
    }
  </script>
</body>
</html>
