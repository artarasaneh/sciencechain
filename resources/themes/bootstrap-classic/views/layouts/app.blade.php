@php
    // حالت تیره‌ی سراسری قالب (از پنل پیش‌نمایش زنده) — همیشه از Setting
    // خونده می‌شه، ولی روی iframe پیش‌نمایش با postMessage می‌تونه موقتاً
    // (بدون ذخیره) override بشه، پایین‌تر در اسکریپت pbCustomizerPreview.
    $bsDarkMode = filter_var(\App\Models\Setting::get('bootstrap_theme_dark_mode', false), FILTER_VALIDATE_BOOLEAN);
    // «طرح‌بندی» (عمومی ‹ طرح‌بندی در پنل پیش‌نمایش زنده) — یکی از چهار
    // حالت: grid (پیش‌فرض بوت‌استرپ، بدون override)، full-width (صفر
    // فاصله از طرفین)، boxed (قابِ عرض‌محدودِ وسط‌چین، دقیقاً همون رفتار
    // «عرض محتوا: جعبه‌ای»ی کانتینر ArtMentor)، boxed-bordered (فعلاً
    // عیناً boxed — تمایز واقعی‌اش به فضای ویجتِ حاشیه‌ای که هنوز ساخته
    // نشده وابسته است، طبق توضیح صریح کاربر).
    $bsLayoutMode = \App\Models\Setting::get('bootstrap_theme_layout_mode', 'full-width');
    // «عرض سایت» / «نوار کناری چسبان» / «غیرفعال‌سازی واکنشگرا» (عمومی ‹ طرح‌بندی)؛ عرض فقط وقتی ذخیره شده باشد اعمال می‌شود
    $bsSiteWidthRaw = \App\Models\Setting::get('bootstrap_theme_site_width', null);
    $bsSiteWidth = is_numeric($bsSiteWidthRaw) ? max(320, min(3000, (int) $bsSiteWidthRaw)) : 1140;
    $bsSiteWidthOn = is_numeric($bsSiteWidthRaw);
    $bsStickySidebar = filter_var(\App\Models\Setting::get('bootstrap_theme_sticky_sidebar', false), FILTER_VALIDATE_BOOLEAN);
    // «بارگذاری صفحه» و «پیغام کوکی» (عمومی)
    $bsPlOn = filter_var(\App\Models\Setting::get('bootstrap_theme_page_loading_enabled', false), FILTER_VALIDATE_BOOLEAN);
    $bsPlEffect = \App\Models\Setting::get('bootstrap_theme_page_loading_effect', 'fade');
    $bsPlType = \App\Models\Setting::get('bootstrap_theme_page_loading_type', 'image');
    $bsPlImage = (string) \App\Models\Setting::get('bootstrap_theme_page_loading_image', '');
    $bsCookiePos = \App\Models\Setting::get('bootstrap_theme_cookie_notice_position', 'disabled');
    // «سربرگ ‹ چسبان»: تنظیم‌نشده = رفتار قبلی (سربرگ اصلی چسبان)
    $bsStType = \App\Models\Setting::get('bootstrap_theme_sticky_page_type', null);
    $bsStMain = $bsStType === null || in_array($bsStType, ['all-headers', 'topbar-plus-main', 'bottombar-plus-main', 'custom'], true);
    $bsStTop = in_array($bsStType, ['topbar-sticky', 'all-headers', 'topbar-plus-main', 'topbar-plus-bottombar'], true);
    $bsStSmart = filter_var(\App\Models\Setting::get('bootstrap_theme_sticky_page_smart_enabled', false), FILTER_VALIDATE_BOOLEAN);
    // داده‌ی المان‌های نوار سربرگ برای آینه‌ی JS (پیش‌نمایش زنده): سبد و منوها
    try { $bscCartCount = module_active('shop') ? (int) app(\Modules\Shop\Services\CartService::class)->count() : 0; } catch (\Throwable $e) { $bscCartCount = 0; }
    try { $bscWishlistCount = (module_active('shop') && auth()->check()) ? (int) \Modules\Shop\Models\Wishlist::where('user_id', auth()->id())->count() : 0; } catch (\Throwable $e) { $bscWishlistCount = 0; }
    $bscMenus = [];
    foreach (['main_menu', 'second_menu', 'single_page_menu', 'footer', 'mobile_menu', 'custom_menu_2', 'custom_menu_3', 'custom_menu_4', 'custom_menu_5', 'custom_menu_6', 'custom_menu_7', 'custom_menu_8'] as $bscLoc) {
        try { $bscMenus[$bscLoc] = app(\App\Services\MenuService::class)->getByLocation($bscLoc); } catch (\Throwable $e) { $bscMenus[$bscLoc] = []; }
    }
    if (empty($bscMenus['main_menu'])) { $bscMenus['main_menu'] = app(\App\Services\MenuService::class)->defaultMainMenu(); }
    // «افکت‌های شناور منو» (سربرگ ‹ تنظیمات بیشتر)
    $bsMhEff = \App\Models\Setting::get('bootstrap_theme_menu_hover_effect', 'default');
    $bsMdEff = \App\Models\Setting::get('bootstrap_theme_menu_dropdown_effect', 'default');
    $bsMiEff = \App\Models\Setting::get('bootstrap_theme_menu_inner_effect', 'default');
    $bsMo = filter_var(\App\Models\Setting::get('bootstrap_theme_menu_hover_opacity_enabled', false), FILTER_VALIDATE_BOOLEAN);
    $bsMbo = filter_var(\App\Models\Setting::get('bootstrap_theme_menu_hover_bg_overlay_enabled', false), FILTER_VALIDATE_BOOLEAN);
    // «عنوان و راهنمای مسیر»: نوع (نوار/غیرفعال) و موقعیت سربرگ نسبت به نوار
    $bsTbType0 = \App\Models\Setting::get('bootstrap_theme_title_breadcrumb_type', 'default');
    $bsTbHp0 = \App\Models\Setting::get('bootstrap_theme_title_breadcrumb_header_position', 'default');
    $bsNoResponsive = filter_var(\App\Models\Setting::get('bootstrap_theme_disable_responsive', false), FILTER_VALIDATE_BOOLEAN);
    // همون لوگوی واقعی هدر (override قالب یا fallback سراسری) — برای
    // پیش‌نمایش زنده‌ی «نوار بالا ‹ لوگو» لازمه، دقیقاً همون منطق
    // components/theme/header.blade.php.
    try {
        $bsLiveLogoOverride = \App\Models\Setting::get('bootstrap_theme_header_logo_override', '');
        $bsLiveLogoFile = \App\Models\Setting::get('header_logo');
        // لوگوی سراسری بدون override — fallback پیش‌نمایش زنده وقتی override خالی می‌شه
        $bsLiveLogoFallbackUrl = $bsLiveLogoFile ? asset('uploads/branding/' . $bsLiveLogoFile) : null;
        $bsLiveLogoUrl = $bsLiveLogoOverride !== '' ? $bsLiveLogoOverride : $bsLiveLogoFallbackUrl;
    } catch (\Throwable $e) {
        $bsLiveLogoUrl = $bsLiveLogoFallbackUrl = null;
    }
    // لوگوی جایگزین (المان «لوگوی جایگزین»ی نوار بالا) — از همون Setting
    // صفحه‌ی «سربرگ ‹ لوگو» می‌خونه، دقیقاً مثل header.blade.php.
    try {
        $bsLiveLogoAltUrl = \App\Models\Setting::get('bootstrap_theme_header_logo_alt_image', '') ?: null;
    } catch (\Throwable $e) {
        $bsLiveLogoAltUrl = null;
    }
@endphp
<!DOCTYPE html>
<html lang="fa" dir="rtl" data-bs-theme="{{ $bsDarkMode ? 'dark' : 'light' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="{{ $bsNoResponsive ? 'width=' . $bsSiteWidth : 'width=device-width, initial-scale=1' }}">
    <meta name="format-detection" content="telephone=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', bs_site_title())</title>
    @php
        // «عمومی ‹ برچسب‌های سئو و عنوان»: توضیحات/کلیدواژه‌ی پیش‌فرض سراسری — فقط اگر صفحه خودش تگ نداده باشد
        $bsHeadHtml = (string) $__env->yieldPushContent('head');
        $bsSeoOn = filter_var(\App\Models\Setting::get('bootstrap_theme_seo_meta_tags_enabled', true), FILTER_VALIDATE_BOOLEAN);
        $bsSeoDesc = $bsSeoOn ? trim((string) \App\Models\Setting::get('bootstrap_theme_seo_short_description', '')) : '';
        $bsSeoKeys = $bsSeoOn ? implode(', ', array_filter(array_map('trim', preg_split('/[,،\n]+/u', (string) \App\Models\Setting::get('bootstrap_theme_seo_keywords', ''))))) : '';
        $bsPageDesc = preg_match('/<meta name="description" content="([^"]*)"/', $bsHeadHtml, $bsM) ? $bsM[1] : '';
        // توضیح پیش‌فرضِ placeholder پکیج SEOTools = «توضیح ندارد» → با توضیح سراسری جایگزین می‌شود (نه اینکه دو تگ description بیاید)
        $bsUseGlobalDesc = $bsSeoDesc !== '' && ($bsPageDesc === '' || $bsPageDesc === config('seotools.meta.defaults.description'));
        if ($bsUseGlobalDesc && $bsPageDesc !== '') {
            $bsHeadHtml = preg_replace('/<meta name="description" content="[^"]*"\s*\/?>/', '', $bsHeadHtml, 1);
        }
    @endphp
    {!! $bsHeadHtml !!}
    @if($bsUseGlobalDesc)
        <meta name="description" content="{{ $bsSeoDesc }}">
    @endif
    @if($bsSeoKeys !== '' && !str_contains($bsHeadHtml, 'name="keywords"'))
        <meta name="keywords" content="{{ $bsSeoKeys }}">
    @endif

    @php
        // لوگوی هدر (از /admin/settings، سراسری — مستقل از قالب فعال) به‌عنوان
        // favicon هم استفاده می‌شود تا نیازی به یک asset جدید نباشد.
        $bsHeaderLogoFile = \App\Models\Setting::get('header_logo');
        $bsFaviconUrl     = $bsHeaderLogoFile ? asset('uploads/branding/' . $bsHeaderLogoFile) : null;
    @endphp
    @php $bsSiteIcon = trim((string) \App\Models\Setting::get('bootstrap_theme_site_identity_icon', '')); @endphp
    @if($bsSiteIcon !== '')
        <link rel="icon" id="bsFavicon" href="{{ $bsSiteIcon }}">
    @elseif($bsFaviconUrl)
        <link rel="icon" id="bsFavicon" type="image/png" href="{{ $bsFaviconUrl }}">
    @endif

    {{-- Bootstrap 5 (self-hosted، بدون CDN) --}}
    <link rel="stylesheet" href="{{ theme_asset('vendor/bootstrap/css/bootstrap.rtl.min.css') }}">
    <link rel="stylesheet" href="{{ theme_asset('css/theme.css') }}">

    {{-- فونت Vazirmatn + Font Awesome — self-hosted از npm (@fontsource / @fortawesome)،
         همان باندل frontend که قالب RedShop هم استفاده می‌کند --}}
    @vite(['resources/css/frontend.css', 'resources/js/frontend.js'])

    @php
        // رنگ‌ها و فوتر قابل‌تنظیم از پنل پیش‌نمایش زنده‌ی قالب بوت‌استرپ
        $bsPrimary   = \App\Models\Setting::get('bootstrap_theme_primary_color', '#0d6efd');
        $bsSecondary = \App\Models\Setting::get('bootstrap_theme_secondary_color', '#6c757d');
        $bsFooterBg  = \App\Models\Setting::get('bootstrap_theme_footer_bg_color', '#212529');
        // «CSS اضافی» — مقدار خام (بدون escape؛ کنترلر قبل از ذخیره هر
        // «</style» رو حذف می‌کنه، پس چاپ مستقیمش این‌جا امنه) از پنل
        // Customizer. با یک <style> جدا (نه داخل بلوک بالا) چاپ می‌شه تا
        // همیشه آخرین قانون CSS صفحه باشه و روی هر قانون دیگه‌ای (از جمله
        // قوانین رنگ پایه/دوم بالا) غالب بشه — دقیقاً همون اولویتی که
        // «CSS سفارشی» در المنتور/ArtMentor هم داره.
        $bsCustomCss = \App\Models\Setting::get('bootstrap_theme_custom_css', '');
        // پاپ‌آپ عمومی استایل («GSE») — هر هدف یک <style> جدا، قبل از
        // bsCustomCss چاپ می‌شن تا اون همیشه آخرین/بالاترین اولویت رو
        // حفظ کنه (طبق کامنت بالا). فقط هدف‌هایی که واقعاً یک سلکتور CSS
        // مشخص/بی‌ابهام دارن این‌جا لیست شدن؛ «ابزارک‌ها»/«شکل عنوان ۱»/
        // «شکل عنوان ۲» عمداً نیستن: «شکل عنوان ۱/۲» هنوز هیچ مارک‌آپ
        // DOM واقعی‌ای ندارن؛ «ابزارک‌ها» (باکس هر ویجت داخل نوار کناری)
        // فقط یک کلاس مشترک با فوتر دارد (`.site-footer__widget`) که
        // قبلاً به‌عنوان selector مستقل «footer_widgets_widgets_style»
        // استفاده شده — وصل‌کردن «ابزارک‌ها»ی این پاپ‌آپ به همون کلاس
        // باعث اثر ناخواسته روی ابزارک‌های فوتر هم می‌شد؛ طبق تصمیم صریح
        // کاربر (۲۰۲۶-۱۰-۰۴) عمداً دست‌نخورده ماند. «نوار کناری» برخلاف
        // این سه، یک کلاس کاملاً مستقل/بی‌ابهام دارد (`.bs-sbl-col`، خودِ
        // تگ <aside> نوار کناری وبلاگ/پروژه‌ها/جستجو — همیشه در DOM
        // هست، فقط با `d-none` مخفی می‌شه)، پس وصل شد.
        $bsGseSelectors = [
            'global_style'      => 'body',
            'buttons_style'     => '.btn',
            'images_style'      => 'img',
            'hint_text_style'   => '::placeholder',
            'input_text_style'  => 'input, textarea, select',
            'headings_style'    => 'h1, h2, h3, h4, h5, h6',
            'links_style'       => 'a',
            'sidebar_style'     => '.bs-sbl-col',
            // «تایپوگرافی» — منوها/H1..H6/پاراگراف‌ها، هرکدوم یک سلکتور
            // واقعی و بی‌ابهام (بدون هیچ ابهامی، برخلاف «نوار کناری»/
            // «ابزارک‌ها» که هنوز مارک‌آپ واقعی ندارن).
            'menus_style'       => '.navbar-nav .nav-link',
            'h1_style'          => 'h1',
            'h2_style'          => 'h2',
            'h3_style'          => 'h3',
            'h4_style'          => 'h4',
            'h5_style'          => 'h5',
            'h6_style'          => 'h6',
            'paragraphs_style'  => 'p',
            'logo_style'          => '.navbar-brand img',
            'logo_alt_text_style' => '.navbar-brand',
            'topbar_el_logo_slogan_style' => '.bsc-topbar-logo-slogan',
            'page_loading_loader_style' => '.bsc-pl-loader',
            'topbar_el_search_icon_style' => '.bsc-el-search-icon',
            'topbar_el_search_box_style' => '.bsc-el-search-box',
            'topbar_el_search_input_icon_style' => '.bsc-el-search-input-icon',
            'topbar_el_search_input_style' => '.bsc-el-search-input',
            'topbar_el_search_container_style' => '.bsc-el-search',
            'topbar_el_button_icon_style' => '.bsc-el-button-icon',
            'topbar_el_button_box_style' => '.bsc-el-button',
            'topbar_el_shop_cart_container_style' => '.bsc-el-cart',
            'topbar_el_shop_cart_icon_style' => '.bsc-el-cart-icon',
            'topbar_el_shop_cart_title_style' => '.bsc-el-cart-title',
            'topbar_el_shop_cart_count_style' => '.bsc-el-cart-count',
            'footer_widgets_container_style' => '.bs-fw-container',
            'footer_widgets_inner_row_style' => '.bs-fw-inner-row',
            'footer_widgets_widgets_style' => '.bs-fw-col',
            'footer_widgets_titles_style' => '.site-footer .pbc-widget-title',
            'footer_widgets_links_style' => '.site-footer .bs-fw-col a',
            'footer_extra_back_to_top_style' => '.bs-fx-backtotop',
            'footer_extra_container_style' => '.bs-fx',
            'footer_extra_contact_icon_style' => '.bs-fx-contact-icon',
            'footer_extra_contact_style' => '.bs-fx-contact',
            'share_title_style' => '.bs-share-title',
            'share_container_style' => '.bs-share',
            'share_icons_style' => '.bs-share-icon',
            'share_inline_title_style' => '.bs-share-inline-title',
            'page_loading_bg_style' => '.bsc-pl',
            'topbar_el_logo_alt_slogan_style' => '.bsc-topbar-logo-alt-slogan',
            // «فروشگاه ‹ استایل دهی آرشیوی» (آیکون‌های کلی قبل از تک‌تک آیکون‌ها تا اولویت با آیکون خاص باشد)
            'shop_archive_popup_style' => '.bs-arch-popup',
            'shop_archive_cart_mini_popup_style' => '.bs-arch-cart-mini',
            'shop_archive_products_style' => '.bs-arch-product',
            'shop_archive_container_style' => '.bs-arch-container',
            'shop_archive_title_style' => '.bs-arch-title',
            'shop_archive_image_style' => '.bs-arch-image',
            'shop_archive_sale_badge_style' => '.bs-arch-sale-badge',
            'shop_archive_category_style' => '.bs-arch-category',
            'shop_archive_short_description_style' => '.bs-arch-short-desc',
            'shop_archive_new_badge_style' => '.bs-arch-new-badge',
            'shop_archive_price_style' => '.bs-arch-price',
            'shop_archive_rating_style' => '.bs-arch-rating',
            'shop_archive_add_to_cart_style' => '.bs-arch-add',
            'shop_archive_sale_price_style' => '.bs-arch-sale-price',
            'shop_archive_view_toggle_style' => '.bs-arch-view-toggle',
            'shop_archive_result_count_style' => '.bs-arch-result-count',
            'shop_archive_icons_style' => '.bs-arch-icon',
            'shop_archive_wishlist_style' => '.bs-arch-wishlist',
            'shop_archive_quickview_style' => '.bs-arch-quickview',
            'shop_archive_compare_style' => '.bs-arch-compare',
            'shop_archive_category_bar_icon_style' => '.bs-arch-catbar-icon',
            'shop_archive_category_bar_items_style' => '.bs-arch-catbar-item',
            'shop_archive_sale_animation_style' => '.bs-arch-sale-anim',
            'shop_archive_cart_notice_style' => '.bs-arch-cart-notice',
            // «وبلاگ ‹ استایل دهی به آرشیو»
            'blog_archive_container_style' => '.bs-blog-container',
            'blog_archive_posts_style' => '.bs-blog-post',
            'blog_archive_image_style' => '.bs-blog-image',
            'blog_archive_hover_icon_style' => '.bs-blog-hover-icon',
            'blog_archive_package_style' => '.bs-blog-package',
            'blog_archive_title_style' => '.bs-blog-title',
            'blog_archive_pagination_style' => '.bs-blog-pagination .page-link',
            'blog_archive_readmore_style' => '.bs-blog-readmore',
            'blog_archive_readmore_icon_style' => '.bs-blog-readmore-icon',
            'blog_archive_excerpt_style' => '.bs-blog-excerpt',
            'blog_archive_meta_container_style' => '.bs-blog-meta',
            'blog_archive_meta_avatar_style' => '.bs-blog-meta-avatar',
            'blog_archive_meta_title_style' => '.bs-blog-meta-title',
            'blog_archive_meta_date_style' => '.bs-blog-meta-date',
            // «وبلاگ ‹ طرح‌ها برای هر نوشته» (شکل عنوان ۱/۲ عمداً نیستن: مارک‌آپ واقعی ندارن)
            'blog_single_container_style' => '.bs-blog-single',
            'blog_single_title_style' => '.bs-bsg-title',
            'blog_single_title_meta_style' => '.bs-bsg-title-meta',
            'blog_single_image_style' => '.bs-bsg-image',
            'blog_single_meta_style' => '.bs-bsg-meta',
            'blog_single_meta_icon_style' => '.bs-bsg-meta-icon',
            'blog_single_nav_container_style' => '.bs-bsg-nav',
            'blog_single_nav_icons_style' => '.bs-bsg-nav-icon',
            'blog_single_nav_titles_style' => '.bs-bsg-nav-title',
            'blog_single_nav_subtitle_style' => '.bs-bsg-nav-subtitle',
            'blog_single_related_container_style' => '.bs-bsg-related',
            'blog_single_related_title_style' => '.bs-bsg-related-title',
            'blog_single_related_posts_style' => '.bs-bsg-rel-post',
            'blog_single_related_images_style' => '.bs-bsg-rel-image',
            'blog_single_related_titles_style' => '.bs-bsg-rel-title',
            'blog_single_related_meta_style' => '.bs-bsg-rel-meta',
            'blog_single_related_meta_links_style' => '.bs-bsg-rel-meta-link',
            'blog_single_comments_style' => '.bs-bsg-comments',
            // «فروشگاه ‹ طرح‌ها برای هر نوشته» (صفحه‌ی تک محصول)
            'shop_single_inner_column_style' => '.bs-single-info',
            'shop_single_style_container_style' => '.bs-single-container',
            'shop_single_style_title_style' => '.bs-single-title',
            'shop_single_style_image_style' => '.bs-single-image',
            'shop_single_sale_price_style' => '.bs-single-sale-price',
            'shop_single_style_price_style' => '.bs-single-price',
            'shop_single_style_add_to_cart_style' => '.bs-single-add-to-cart',
            'shop_single_variations_style' => '.bs-single-variations',
            'shop_single_meta_links_style' => '.bs-single-meta a',
            'shop_single_right_text_style' => '.bs-single-right-text',
            'shop_single_positive_style' => '.bs-single-positive',
            'shop_single_negative_style' => '.bs-single-negative',
            'shop_single_quantity_input_style' => '.bs-single-qty',
            'shop_single_style_compare_style' => '.bs-single-compare',
            'shop_single_style_wishlist_style' => '.bs-single-wishlist',
            'shop_single_tabs_active_style' => '.bs-single-tabs .nav-link.active',
            'shop_single_tabs_style' => '.bs-single-tabs .nav-link',
            'shop_single_tab_content_style' => '.bs-single-tab-content',
            'shop_single_sticky_add_to_cart_style' => '.bs-single-sticky-cart',
            // «فروشگاه ‹ طرح دهی بیشتر»
            'shop_more_messages_icon_style' => '.bs-msg-icon',
            'shop_more_message_style' => '.bs-msg',
            'shop_more_cart_remove_style' => '.bs-cart-remove',
            'shop_more_payment_coupon_style' => '.bs-pay-coupon',
            'shop_more_cart_images_style' => '.bs-cart-img',
            // «فروشگاه ‹ صفحه حساب کاربری»
            'shop_account_content_style' => '.bs-account-content',
            'shop_account_container_style' => '.bs-account-container',
            'shop_account_user_info_style' => '.bs-account-userinfo',
            'shop_account_pagination_style' => '.bs-account-content .page-link',
            'shop_account_menus_style' => '.bs-account-menu .list-group-item',
            'shop_account_icons_style' => '.bs-account-icon',
        ];
        $bsGseSelectors = array_merge($bsGseSelectors, bs_bar_gse_selectors());
        $bsGseStyles = [];
        foreach ($bsGseSelectors as $bsGseSuffix => $bsGseSelector) {
            $bsGseRaw = \App\Models\Setting::get('bootstrap_theme_' . $bsGseSuffix, '');
            $bsGseStyles[$bsGseSuffix] = $bsGseRaw !== '' ? bs_global_style_css(json_decode($bsGseRaw, true) ?: [], $bsGseSelector) : '';
        }
        // «کدهای دلخواه» (صفحه‌ی جدا از «CSS اضافی» — طبق تأیید صریح
        // کاربر، هر دو مستقل روی سایت اعمال می‌شن، نه جایگزین هم). ترتیب
        // چاپ: این‌جا قبل از bsCustomCss، تا «CSS اضافی» طبق قرارداد
        // مستندشده‌ی بالا همیشه آخرین/بالاترین اولویت بمونه.
        // «فروشگاه ‹ تصاویر محصول»: برش تصاویر بندانگشتی — square = ۱:۱، custom = نسبت W:H، none/خالی = ابعاد اصلی
        $bsImgCrop = \App\Models\Setting::get('bootstrap_theme_shop_images_crop_mode', 'none');
        $bsImgW = max(1, min(20, (int) \App\Models\Setting::get('bootstrap_theme_shop_images_crop_ratio_width', 3)));
        $bsImgH = max(1, min(20, (int) \App\Models\Setting::get('bootstrap_theme_shop_images_crop_ratio_height', 4)));
        $bsThumbRatio = match ($bsImgCrop) { 'square' => '1 / 1', 'custom' => $bsImgW . ' / ' . $bsImgH, default => 'auto' };
        $bsThumbFit = in_array($bsImgCrop, ['square', 'custom'], true) ? 'cover' : 'contain';
        $bsCustomCodesCss = \App\Models\Setting::get('bootstrap_theme_custom_codes_css', '');
        $bsCustomCodesJs = \App\Models\Setting::get('bootstrap_theme_custom_codes_js', '');
        $bsCustomCodesBeforeHead = \App\Models\Setting::get('bootstrap_theme_custom_codes_before_head', '');
        // «اطلاعیه فروشگاه»: نوار متنی سراسری بالای سایت (متن ساده، escape می‌شود)
        $bsNoticeOn = filter_var(\App\Models\Setting::get('bootstrap_theme_shop_notice_enabled', false), FILTER_VALIDATE_BOOLEAN);
        $bsNoticeText = trim((string) \App\Models\Setting::get('bootstrap_theme_shop_notice_text', ''));
        $bsCustomCodesBeforeBody = \App\Models\Setting::get('bootstrap_theme_custom_codes_before_body', '');
    @endphp
    <style>
        /*
         * نکته‌ی مهم برای پیش‌نمایش زنده: هر قانونی که رنگ اصلی/دوم رو
         * می‌خواد، باید از var(--bs-primary)/var(--bs-secondary) استفاده کنه
         * نه مقدار خام PHP — وگرنه وقتی پنل Customizer با postMessage خودِ
         * متغیر رو زنده عوض می‌کنه، این قانون‌ها (چون مقدار رو هاردکد
         * گرفتن، نه reference) اصلاً عوض نمی‌شن. این باگ واقعی توی تست
         * زنده‌ی همین فاز پیدا و رفع شد.
         */
        :root {
            --bs-thumb-ratio: {{ $bsThumbRatio }};
            --bs-thumb-fit: {{ $bsThumbFit }};
            --bs-primary: {{ $bsPrimary }};
            --bs-primary-rgb: {{ implode(',', sscanf($bsPrimary, "#%02x%02x%02x")) }};
            --bs-secondary: {{ $bsSecondary }};
            --bs-secondary-rgb: {{ implode(',', sscanf($bsSecondary, "#%02x%02x%02x")) }};
            --bs-link-color: var(--bs-primary);
            --bs-link-hover-color: var(--bs-primary);
            --bs-footer-bg: {{ $bsFooterBg }};
        }
/* متن کم‌رنگ: به‌جای text-muted (با !important) از opacity استفاده می‌شود تا رنگ کانتینر (GSE) به آن برسد */
.bs-muted { opacity: .65; }
/* لوگو (navbar-brand): به‌جای fw-bold/fs-4 (با !important) — همون مقادیر بوت‌استرپ، بدون !important،
   تا «اندازه/وزن فونت» کاشی GSE «لوگوی جایگزین» (سلکتور .navbar-brand، بعد از این بلوک چاپ می‌شه) غالب بشه */
.bsc-brand { font-weight: 700; font-size: calc(1.275rem + .3vw); }
@media (min-width: 1200px) { .bsc-brand { font-size: 1.5rem; } }
:where(.bs-mutedtxt) { color: var(--bs-secondary-color); } /* مثل text-muted ولی بدون !important تا رنگ «استایل» پنل غالب شود */
.bs-account-content .card { color: inherit; } /* رنگ «محتوا» از کارت‌ها هم عبور کند */
.bs-thumb { aspect-ratio: var(--bs-thumb-ratio, auto); object-fit: var(--bs-thumb-fit, contain); width: 100%; height: auto; }
        .btn-primary { --bs-btn-bg: var(--bs-primary); --bs-btn-border-color: var(--bs-primary); --bs-btn-hover-bg: var(--bs-primary); --bs-btn-hover-border-color: var(--bs-primary); }
        .btn-secondary { --bs-btn-bg: var(--bs-secondary); --bs-btn-border-color: var(--bs-secondary); --bs-btn-hover-bg: var(--bs-secondary); --bs-btn-hover-border-color: var(--bs-secondary); }
        .text-primary { color: var(--bs-primary) !important; }
        .bg-primary { background-color: var(--bs-primary) !important; }
        .site-footer { background-color: var(--bs-footer-bg); }
        body { font-family: 'Vazirmatn', sans-serif; }

        /* «طرح‌بندی» (Capture #82) — رفتار واقعی هر ۴ حالت، طبق توضیح
           دقیق کاربر (نه حدسی):
           - شبکه: پیش‌فرض خودِ بوت‌استرپ (.container با max-width های
             استاندارد) — بدون هیچ override ای، همون چیزی که «قالب رو
             پیش‌فرض بر همون اساس ساختیم».
           - تمام عرض: صفر فاصله از طرفین در همه‌جای سایت — !important
             چون این یک انتخاب سراسری/ساختاریه، نه یک لایه‌ی پیش‌فرضِ
             قابل‌بازنویسی مثل «استایل کلی سایت».
           - جعبه‌ای: عیناً رفتار «عرض محتوا: جعبه‌ای»ی کانتینر ArtMentor
             (max-width + margin:auto وسط‌چین)، همون ۱۱۴۰px پیش‌فرض واقعی
             که آن‌جا هم استفاده شده — این‌بار روی کل صفحه (هدر+محتوا+
             فوتر با هم، در #bsc-layout-wrap)، نه فقط یک کانتینر تنها.
           - جعبه‌ای با حاشیه: فعلاً عیناً جعبه‌ای — طبق توضیح صریح کاربر،
             تمایز واقعی‌اش (فضای حاشیه برای ویجت‌های معین) به یک قابلیت
             هنوز-نساخته وابسته است؛ عمداً حدسی چیزی اضافه نشد. */
        body.layout-full-width .container {
            max-width: 100% !important;
            padding-right: 0 !important;
            padding-left: 0 !important;
        }
        body.layout-boxed #bsc-layout-wrap,
        body.layout-boxed-bordered #bsc-layout-wrap {
            max-width: var(--bsc-site-width, 1140px);
            margin: 0 auto;
            box-shadow: 0 0 32px rgba(0,0,0,.08);
        }
        body.layout-boxed,
        body.layout-boxed-bordered {
            background: #e9ecef;
        }
        /* «آیکون‌های اشتراک‌گذاری» — حالت‌های رنگ */
        .bs-share-icon { width: 36px; height: 36px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; text-decoration: none; transition: background .2s, color .2s; border: 1px solid #dee2e6; color: #6c757d; background: transparent; }
        :where(.bs-share-mode-primary) .bs-share-icon { color: var(--bs-primary); border-color: var(--bs-primary); }
        :where(.bs-share-mode-color) .bs-share-icon { color: var(--bs-share-brand); border-color: var(--bs-share-brand); }
        :where(.bs-share-mode-primary-hover) .bs-share-icon:hover { color: var(--bs-primary); border-color: var(--bs-primary); }
        :where(.bs-share-mode-primary-bg) .bs-share-icon { background: var(--bs-primary); color: #fff; border-color: var(--bs-primary); }
        :where(.bs-share-mode-primary-bg-hover) .bs-share-icon { background: #e9ecef; }
        :where(.bs-share-mode-primary-bg-hover) .bs-share-icon:hover { background: var(--bs-primary); color: #fff; border-color: var(--bs-primary); }
        /* «ثابت (ناوبری موبایل)» */
        .bs-mn { position: fixed; bottom: 0; left: 0; right: 0; z-index: 1040; display: flex; justify-content: space-around; align-items: center; background: var(--bs-body-bg); border-top: 1px solid var(--bs-border-color); padding: .4rem .25rem; }
        .bs-mn[hidden], .bs-mn [hidden] { display: none !important; }
        .bs-mn-link { display: flex; flex-direction: column; align-items: center; gap: 2px; text-decoration: none; color: var(--bs-secondary-color); background: none; border: 0; padding: .25rem .5rem; border-radius: .5rem; font-size: .75rem; }
        .bs-mn-link.is-active { color: var(--bs-primary); }
        .bs-mn-shape .bs-mn-link.is-active { background: rgba(var(--bs-primary-rgb), .12); }
        .bs-mn-icon { font-size: 1.3rem; line-height: 1; }
        .bs-mn-inline { display: none; }
        .bs-mn-link:has(.bs-mn-inline) { flex-direction: row; }
        .bs-mn-link:has(.bs-mn-inline) .bs-mn-inline { display: inline; }
        .bs-mn-inner { position: absolute; bottom: 100%; right: .5rem; left: .5rem; background: var(--bs-body-bg); border: 1px solid var(--bs-border-color); border-radius: .5rem .5rem 0 0; padding: .5rem; display: flex; flex-direction: column; box-shadow: 0 -4px 12px rgba(0,0,0,.12); }
        .bs-mn-inner a { padding: .5rem; text-decoration: none; color: var(--bs-body-color); }
        @media (max-width: 991.98px) { body:has(.bs-mn:not([hidden])) { padding-bottom: 64px; } }
.bs-pat-default { display: contents; }
        .bs-fw-particles { position: absolute; inset: 0; z-index: 0; pointer-events: none; } .bs-fw-particles[hidden] { display: none; }
        .bs-fdiv { line-height: 0; margin-bottom: -1px; } .bs-fdiv-top { position: relative; z-index: 2; }
        .bs-banner { background: var(--bs-primary); color: #fff; }
        .bs-banner[hidden] { display: none !important; }
        .bs-banner-close { filter: invert(1) grayscale(1) brightness(2); }
        /* «سربرگ ‹ تنظیمات بیشتر ‹ افکت‌های شناور منو» */
        :where(.navbar-nav .nav-link, .bsc-el-menu .nav-link) { transition: transform .25s ease, text-shadow .25s ease, opacity .25s ease; }
        body.bs-mh-rotate-up-1 :is(.navbar-nav .nav-link, .bsc-el-menu .nav-link):hover { transform: rotate(-5deg) translateY(-2px); }
        body.bs-mh-rotate-up-2 :is(.navbar-nav .nav-link, .bsc-el-menu .nav-link):hover { transform: rotate(5deg) translateY(-3px); }
        body.bs-mh-rotate-down :is(.navbar-nav .nav-link, .bsc-el-menu .nav-link):hover { transform: rotate(5deg) translateY(2px); }
        body.bs-mh-rotate-right :is(.navbar-nav .nav-link, .bsc-el-menu .nav-link):hover { transform: rotate(8deg); }
        body.bs-mh-rotate-left :is(.navbar-nav .nav-link, .bsc-el-menu .nav-link):hover { transform: rotate(-8deg); }
        body.bs-mh-clock-rotate :is(.navbar-nav .nav-link, .bsc-el-menu .nav-link):hover { transform: rotate(360deg); transition-duration: .7s; }
        body.bs-mh-zoom-in :is(.navbar-nav .nav-link, .bsc-el-menu .nav-link):hover { transform: scale(1.15); }
        body.bs-mh-zoom-out :is(.navbar-nav .nav-link, .bsc-el-menu .nav-link):hover { transform: scale(.9); }
        body.bs-mh-glitch :is(.navbar-nav .nav-link, .bsc-el-menu .nav-link):hover { animation: bsGlitch .35s steps(2) infinite; }
        body.bs-mh-neon :is(.navbar-nav .nav-link, .bsc-el-menu .nav-link):hover { text-shadow: 0 0 6px currentColor, 0 0 14px var(--bs-primary); }
        @keyframes bsGlitch { 0% { transform: translate(0); text-shadow: 2px 0 #f0f, -2px 0 #0ff; } 50% { transform: translate(-2px, 1px); text-shadow: -2px 0 #f0f, 2px 0 #0ff; } 100% { transform: translate(2px, -1px); } }
        body.bs-mo :is(.navbar-nav, .bsc-el-menu):hover .nav-link:not(:hover) { opacity: .45; }
        body.bs-mbo.bs-mbo-on::after { content: ''; position: fixed; inset: 0; background: rgba(0,0,0,.35); z-index: 1000; pointer-events: none; }
        body.bs-mbo .bsc-main-header, body.bs-mbo .bsc-topbar { position: relative; z-index: 1030; }
        @keyframes bsddFadeBottom { from { opacity: 0; transform: translateY(12px); } to { opacity: 1; transform: none; } }
        @keyframes bsddFadeTop { from { opacity: 0; transform: translateY(-12px); } to { opacity: 1; transform: none; } }
        @keyframes bsddFadeRight { from { opacity: 0; transform: translateX(12px); } to { opacity: 1; transform: none; } }
        @keyframes bsddFadeLeft { from { opacity: 0; transform: translateX(-12px); } to { opacity: 1; transform: none; } }
        @keyframes bsddZoomIn { from { opacity: 0; transform: scale(.8); } to { opacity: 1; transform: none; } }
        @keyframes bsddZoomOut { from { opacity: 0; transform: scale(1.2); } to { opacity: 1; transform: none; } }
        @keyframes bsddDiagL { from { opacity: 0; transform: translate(12px, 12px); } to { opacity: 1; transform: none; } }
        @keyframes bsddDiagR { from { opacity: 0; transform: translate(-12px, 12px); } to { opacity: 1; transform: none; } }
        @keyframes bsddOpenBottom { from { opacity: 0; transform: scaleY(0); transform-origin: top; } to { opacity: 1; transform: scaleY(1); transform-origin: top; } }
        @keyframes bsddOpenLeft { from { opacity: 0; transform: scaleX(0); transform-origin: right; } to { opacity: 1; transform: scaleX(1); transform-origin: right; } }
        @keyframes bsddOpenRight { from { opacity: 0; transform: scaleX(0); transform-origin: left; } to { opacity: 1; transform: scaleX(1); transform-origin: left; } }
        @keyframes bsddFade { from { opacity: 0; } to { opacity: 1; } }
        @keyframes bsddCollapse { from { opacity: 0; max-height: 0; overflow: hidden; } to { opacity: 1; max-height: 600px; } }
        body.bs-md-fade-bottom .dropdown-menu.show { animation: bsddFadeBottom .25s ease both; } body.bs-md-fade-top .dropdown-menu.show { animation: bsddFadeTop .25s ease both; }
        body.bs-md-fade-right .dropdown-menu.show { animation: bsddFadeRight .25s ease both; } body.bs-md-fade-left .dropdown-menu.show { animation: bsddFadeLeft .25s ease both; }
        body.bs-md-zoom-in .dropdown-menu.show { animation: bsddZoomIn .25s ease both; } body.bs-md-zoom-out .dropdown-menu.show { animation: bsddZoomOut .25s ease both; }
        body.bs-md-diagonal-left .dropdown-menu.show { animation: bsddDiagL .25s ease both; } body.bs-md-diagonal-right .dropdown-menu.show { animation: bsddDiagR .25s ease both; }
        body.bs-md-open-bottom .dropdown-menu.show { animation: bsddOpenBottom .25s ease both; } body.bs-md-open-left .dropdown-menu.show { animation: bsddOpenLeft .25s ease both; }
        body.bs-md-open-right .dropdown-menu.show { animation: bsddOpenRight .25s ease both; } body.bs-md-fade .dropdown-menu.show { animation: bsddFade .35s ease both; }
        body.bs-md-collapse .dropdown-menu.show { animation: bsddCollapse .3s ease both; }
        body.bs-mi-fade-bottom .dropdown-menu .dropdown-menu.show { animation: bsddFadeBottom .25s ease both; } body.bs-mi-zoom-in .dropdown-menu .dropdown-menu.show { animation: bsddZoomIn .25s ease both; }
        body.bs-mi-fade .dropdown-menu .dropdown-menu.show { animation: bsddFade .35s ease both; }
        /* «عنوان و راهنمای مسیر» — نوار عنوان */
        body.bs-tb-on .bs-tb-inline, body.bs-tb-off .bs-tb-inline { display: none !important; }
        .bs-tb { position: relative; padding: 2.5rem 0; background: var(--bs-tertiary-bg); text-align: center; overflow: hidden; }
        .bs-tb[hidden], .bs-tb [hidden] { display: none !important; }
        .bs-tb-particles { position: absolute; inset: 0; z-index: 0; pointer-events: none; }
        .bs-tb-inner { position: relative; z-index: 1; }
        .bs-tb-title { font-size: 1.75rem; margin: 0 0 .5rem; }
        .bs-tb-br .breadcrumb { justify-content: center; background: none; padding: 0; margin: 0; }
        .bs-tb-sep { padding: 0 .5rem; font-size: .7em; opacity: .7; display: inline-flex; align-items: center; }
        .bs-tb .breadcrumb-item::before { display: none; } .bs-tb .breadcrumb-item + .breadcrumb-item { padding: 0; }
        .bs-tb-l-row .bs-tb-inner { display: flex; justify-content: space-between; align-items: center; gap: 1rem; }
        .bs-tb-l-row .bs-tb-title { margin: 0; } .bs-tb-l-row .bs-tb-br .breadcrumb { justify-content: flex-end; }
        .bs-tb-l-start { text-align: start; } .bs-tb-l-start .bs-tb-br .breadcrumb { justify-content: flex-start; }
        .bs-tb-l-bcleft .bs-tb-br .breadcrumb { justify-content: flex-start; direction: ltr; }
        .bs-tb .bs-fdiv { position: absolute; left: 0; right: 0; bottom: -1px; margin: 0; }
        @media (min-width: 992px) { body.bs-hp-overlay-desktop .bsc-main-header, body.bs-hp-overlay-desktop .bsc-topbar, body.bs-hp-overlay-desktop-tablet .bsc-main-header, body.bs-hp-overlay-desktop-tablet .bsc-topbar { position: absolute !important; left: 0; right: 0; z-index: 1030; background: transparent !important; } body.bs-hp-overlay-desktop .bs-tb, body.bs-hp-overlay-desktop-tablet .bs-tb { padding-top: 7rem; } }
        @media (min-width: 768px) and (max-width: 991.98px) { body.bs-hp-overlay-desktop-tablet .bsc-main-header, body.bs-hp-overlay-desktop-tablet .bsc-topbar { position: absolute !important; left: 0; right: 0; z-index: 1030; background: transparent !important; } body.bs-hp-overlay-desktop-tablet .bs-tb { padding-top: 7rem; } }
        body.bs-hp-overlay-all .bsc-main-header, body.bs-hp-overlay-all .bsc-topbar { position: absolute !important; left: 0; right: 0; z-index: 1030; background: transparent !important; } body.bs-hp-overlay-all .bs-tb { padding-top: 7rem; }
        /* «سربرگ ‹ موبایل» و منوی کشویی موبایل */
        :where(.bs-mm-item) { color: var(--bs-body-color); } :where(.bs-mm-sub) { color: var(--bs-secondary-color); }
        .bs-mm-plain .bs-share-icon { border-color: transparent; }
        .bsc-bar-mobilehdr { border-bottom: 1px solid var(--bs-border-color); }
        /* المان‌های نوار سربرگ/پاورقی: منو، جستجو، دکمه، شبکه‌های اجتماعی، سبد خرید */
        .bsc-el-social-link { color: inherit; text-decoration: none; }
        .bsc-el-divider { display: inline-block; background: currentColor; opacity: .35; }
        .bsc-div-default { width: 1px; height: 20px; }
        .bsc-div-full-height { width: 1px; height: 100%; min-height: 32px; align-self: stretch; }
        .bsc-div-slash { background: none; opacity: .5; }
        .bsc-div-horizontal { width: 24px; height: 1px; }
        .bsc-el-cart-count { font-size: .65rem; }
        .bsc-cnt-top-right, .bsc-cnt-middle-right, .bsc-cnt-bottom-right, .bsc-cnt-top-center, .bsc-cnt-bottom-center { position: absolute; }
        .bsc-cnt-top-right { top: -8px; right: -10px; } .bsc-cnt-middle-right { top: 50%; right: -12px; transform: translateY(-50%); } .bsc-cnt-bottom-right { bottom: -8px; right: -10px; }
        .bsc-cnt-top-center { top: -10px; left: 50%; transform: translateX(-50%); } .bsc-cnt-bottom-center { bottom: -10px; left: 50%; transform: translateX(-50%); }
        .bsc-cnt-default { position: static; }
        /* «پاورقی ‹ تنظیمات بیشتر» — پاورقی ثابت */
        .bs-fx { position: fixed; bottom: 1rem; left: 1rem; z-index: 1030; display: flex; flex-direction: column; gap: .5rem; }
        .bs-fx[hidden], .bs-fx [hidden] { display: none !important; }
        .bs-fx-backtotop, .bs-fx-contact { width: 44px; height: 44px; border-radius: 50%; border: 0; background: var(--bs-primary); color: #fff; display: inline-flex; align-items: center; justify-content: center; text-decoration: none; box-shadow: 0 2px 8px rgba(0,0,0,.25); cursor: pointer; }
        .bs-fx-contact { background: #25d366; }
        /* «سربرگ ‹ چسبان» */
        body.bsc-st-main .bsc-main-header { position: sticky; top: 0; z-index: 1020; }
        body.bsc-st-top .bsc-topbar { position: sticky; top: 0; z-index: 1021; }
        body.bsc-st-smart .bsc-main-header, body.bsc-st-smart .bsc-topbar { transition: transform .3s ease; }
        body.bsc-st-hidden .bsc-main-header, body.bsc-st-hidden .bsc-topbar { transform: translateY(-110%); }
        /* «بارگذاری صفحه» */
        .bsc-pl { position: fixed; inset: 0; z-index: 99999; background: #fff; display: flex; align-items: center; justify-content: center; transition: opacity .6s ease, transform .6s ease, clip-path .7s ease; }
        [data-bs-theme="dark"] .bsc-pl { background: #212529; }
        .bsc-pl-loader img { max-width: 120px; max-height: 120px; }
        .bsc-pl-loader .bsc-pl-pct { font-size: 2rem; font-weight: 700; }
        .bsc-pl-loader .bsc-pl-spin { width: 44px; height: 44px; border: 4px solid rgba(0,0,0,.15); border-top-color: var(--bs-primary, #0d6efd); border-radius: 50%; animation: bscPlSpin .8s linear infinite; }
        @keyframes bscPlSpin { to { transform: rotate(360deg); } }
        .bsc-pl-fade.is-done { opacity: 0; }
        .bsc-pl-bottom.is-done { transform: translateY(100%); }
        .bsc-pl-top.is-done { transform: translateY(-100%); }
        .bsc-pl-left.is-done { transform: translateX(-100%); }
        .bsc-pl-right.is-done { transform: translateX(100%); }
        .bsc-pl-circle.is-done { clip-path: circle(0% at 50% 50%); }
        .bsc-pl-circle { clip-path: circle(150% at 50% 50%); }
        .bsc-pl-center-h.is-done { transform: scaleX(0); }
        .bsc-pl-center-v.is-done { transform: scaleY(0); }
        .bsc-pl-polygon-1 { clip-path: polygon(0 0, 100% 0, 100% 100%, 0 100%); } .bsc-pl-polygon-1.is-done { clip-path: polygon(0 0, 0 0, 0 100%, 0 100%); }
        .bsc-pl-polygon-2 { clip-path: polygon(0 0, 100% 0, 100% 100%, 0 100%); } .bsc-pl-polygon-2.is-done { clip-path: polygon(100% 0, 100% 0, 100% 100%, 100% 100%); }
        .bsc-pl-polygon-3 { clip-path: polygon(0 0, 100% 0, 100% 100%, 0 100%); } .bsc-pl-polygon-3.is-done { clip-path: polygon(50% 0, 50% 0, 50% 100%, 50% 100%); }
        .bsc-pl-polygon-4 { clip-path: polygon(0 0, 100% 0, 100% 100%, 0 100%); } .bsc-pl-polygon-4.is-done { clip-path: polygon(0 100%, 100% 100%, 100% 100%, 0 100%); }
        .bsc-pl-polygon-5 { clip-path: polygon(0 0, 100% 0, 100% 100%, 0 100%); } .bsc-pl-polygon-5.is-done { clip-path: polygon(0 0, 100% 0, 100% 0, 0 0); }
        .bsc-pl.is-gone { display: none; }
        /* «پیغام کوکی» */
        .bsc-cookie { position: fixed; z-index: 9998; max-width: 340px; background: #212529; color: #fff; border-radius: .5rem; padding: .9rem 1rem; box-shadow: 0 4px 20px rgba(0,0,0,.3); font-size: .85rem; margin: 1rem; }
        .bsc-cookie.pos-bottom-left { bottom: 0; left: 0; } .bsc-cookie.pos-bottom-right { bottom: 0; right: 0; }
        .bsc-cookie.pos-bottom-center { bottom: 0; left: 50%; transform: translateX(-50%); }
        .bsc-cookie.pos-top-left { top: 0; left: 0; } .bsc-cookie.pos-top-right { top: 0; right: 0; }
        .bsc-cookie[hidden] { display: none; }
        /* «عرض سایت»: کانتینرهای غیر تمام‌عرض */
        body.bsc-site-width:not(.layout-full-width) .container { max-width: var(--bsc-site-width) !important; }
        /* «نوار کناری چسبان» */
        body.bsc-sticky-sidebar #bsSbMain, body.bsc-sticky-sidebar [data-bs-sidebar] { position: sticky; top: 1rem; align-self: flex-start; }
        /* «غیرفعال‌سازی واکنشگرا»: صفحه همیشه با عرض دسکتاپ */
        body.bsc-no-responsive { min-width: var(--bsc-site-width, 1140px); }

        /* «سربرگ ‹ نوار بالا» — سه ناحیه‌ی چپ/وسط/راست، مستقل از جهت
           RTL کلی سایت (طبق تصمیم کاربر: «چپ»/«راست» یعنی سمت فیزیکی
           صفحه، نه منطقی). خودِ container با direction:ltr «مسطح» می‌شه
           تا ستون ۱=چپ/۲=وسط/۳=راست همیشه درست جا بگیرن؛ هر ناحیه دوباره
           direction:rtl می‌گیره تا متن فارسی داخلش درست چیده بشه. */
        .bsc-topbar {
            display: grid; grid-template-columns: 1fr auto 1fr; align-items: center;
            direction: ltr; padding: 6px 16px; font-size: 13px;
        }
        .bsc-topbar-zone { direction: rtl; display: flex; align-items: center; gap: 12px; }
        .bsc-topbar-left { grid-column: 1; justify-self: start; }
        .bsc-topbar-center { grid-column: 2; justify-self: center; }
        .bsc-topbar-right { grid-column: 3; justify-self: end; }
        .bsc-bar .bsc-topbar-zone:nth-child(1) { grid-column: 1; justify-self: start; }
        .bsc-bar .bsc-topbar-zone:nth-child(2) { grid-column: 2; justify-self: center; }
        .bsc-bar .bsc-topbar-zone:nth-child(3) { grid-column: 3; justify-self: end; }
        .bsc-topbar-el { display: flex; align-items: center; gap: 8px; }
        .bsc-topbar-el-logo img { display: block; }
        /* شعار «لوگو» و «لوگوی جایگزین» یک فیلد با منطق یکسان‌اند (ر.ک. آرشیو)
           ⇒ ظاهر پیش‌فرض یکسان؛ قبلاً فقط کلاس اولی این قانون رو داشت و شعار
           لوگوی جایگزین ۱۳px و تیره رندر می‌شد (باگ پیداشده در audit «متن
           راهنمای لوگو»، ۲۰۲۶-۱۰-۰۶). */
        .bsc-topbar-logo-slogan, .bsc-topbar-logo-alt-slogan { font-size: 12px; color: var(--bs-secondary); }

        /* «ابزارک‌ها» ‹ تنظیمات مشترک هر نمونه‌ی ویجت (پنل «ابزارک‌ها»ی
           سفارشی‌سازی بوت‌استرپ) — هر ۴ سوییچ (پنهان‌کردن عنوان/حذف
           کانتینر/وسط‌چین موبایل/مخفی موبایل) رو یک کلاس مشترک و
           سراسری پوشش می‌ده تا هم رندر واقعی (PHP) هم پیش‌نمایش زنده
           (JS، همین پایین) با هم یکی باشن. «حذف کانتینر» فقط چیدمان
           بصریِ خودِ باکس ویجت رو خنثی می‌کنه، ساختار HTML/عنوان/محتوا
           دست‌نخورده می‌مونه.
           پنهان‌کردن عنوان با toggle مستقیم style="display:none" روی
           .pbc-widget-title انجام می‌شه (هم سمت PHP هم پیش‌نمایش زنده)،
           نه یک کلاس CSS جدا. */
        .pbc-widget-bare {
            background: none !important;
            border: none !important;
            box-shadow: none !important;
            padding: 0 !important;
            margin: 0 !important;
        }
        @media (max-width: 767px) {
            .pbc-widget-center-mobile { text-align: center; }
            .pbc-widget-hide-mobile { display: none !important; }
        }

        /* ویجت «ساعات کاری» — چیدمان پایه‌ی حداقلی (چون بر خلاف
           «درباره ما» هیچ کلاس آماده‌ی خودِ تم‌ای برای این ساختار وجود
           نداشت)؛ هر هدف GSE (کانتینر/خط/چپ/راست/نشان/زیرنویس/آیکون)
           بعداً می‌تونه هر بخشی از این پیش‌فرض رو override کنه. */
        .pbc-hours-list { list-style: none; margin: 0; padding: 0; }
        .pbc-hours-item { display: flex; align-items: center; gap: 8px; padding: 6px 0; }
        .pbc-hours-divider-item { list-style: none; }
        .pbc-hours-line { display: block; height: 1px; background: rgba(0, 0, 0, 0.1); margin: 4px 0; }
        .pbc-hours-right { margin-inline-start: auto; }

        .pbc-fancy-list { list-style: none; margin: 0; padding: 0; }
        .pbc-fancy-list-item { padding: 6px 0; }
        .pbc-fancy-list-link { display: flex; align-items: center; gap: 10px; color: inherit; text-decoration: none; }
        .pbc-fancy-list-text { display: flex; flex-direction: column; }
        .pbc-fancy-list-subtitle { font-size: .85em; opacity: .75; }

        .pbc-cml-list { list-style: none; margin: 0; padding: 0; }
        .pbc-cml-list.pbc-cml-cols-2 { display: grid; grid-template-columns: repeat(2, 1fr); gap: 4px 12px; }
        .pbc-cml-list.pbc-cml-cols-3 { display: grid; grid-template-columns: repeat(3, 1fr); gap: 4px 12px; }
        .pbc-cml-item { padding: 6px 0; }
        .pbc-cml-link { display: flex; align-items: center; gap: 8px; color: inherit; text-decoration: none; }
        @media (max-width: 767px) {
            .pbc-cml-mobile-2col-products .pbc-cml-list { grid-template-columns: repeat(2, 1fr); display: grid; }
        }

        .pbc-posts-list { list-style: none; margin: 0 0 8px; padding: 0; }
        .pbc-posts-list-item { padding: 5px 0; }
        .pbc-posts-list-link { color: inherit; text-decoration: none; }
        .pbc-posts-list-readmore { display: inline-block; font-size: .9em; }

        .pbc-cm-list { list-style: none; margin: 0; padding: 0; }
        .pbc-cm-item { padding: 4px 0; }
        .pbc-cm-link { color: inherit; text-decoration: none; }
        .pbc-cm-horizontal .pbc-cm-list { display: flex; flex-wrap: wrap; gap: 16px; }
        .pbc-cm-horizontal .pbc-cm-item { padding: 0; }
        .pbc-cm-submenu { list-style: none; margin: 4px 0 0 0; padding-inline-start: 14px; }
        .pbc-cm-plain .pbc-cm-list,
        .pbc-cm-plain .pbc-cm-item,
        .pbc-cm-plain .pbc-cm-submenu { list-style: revert; margin: revert; padding: revert; display: revert; gap: revert; }

        .pbc-portfolio-list { list-style: none; margin: 0; padding: 0; display: grid; gap: 12px; }
        .pbc-portfolio-list.pbc-portfolio-cols-2 { grid-template-columns: repeat(2, 1fr); }
        .pbc-portfolio-list.pbc-portfolio-cols-3 { grid-template-columns: repeat(3, 1fr); }
        .pbc-portfolio-thumb { display: block; }
        .pbc-portfolio-thumb img { width: 100%; height: auto; display: block; }
        .pbc-portfolio-title { display: block; margin-top: 6px; color: inherit; text-decoration: none; font-size: .9em; }

        .pbc-auth-box { display: flex; flex-direction: column; gap: 10px; }
        .pbc-auth-tabs { display: flex; gap: 8px; margin-bottom: 4px; }
        .pbc-auth-tabs .pbc-auth-tab { background: none; border: none; padding: 4px 0; cursor: pointer; opacity: .6; }
        .pbc-auth-tabs .pbc-auth-tab.is-active { opacity: 1; font-weight: 700; border-bottom: 2px solid currentColor; }
        .pbc-auth-panel { display: none; flex-direction: column; gap: 10px; }
        .pbc-auth-panel.is-active { display: flex; }
        .pbc-auth-input { width: 100%; padding: 8px 10px; box-sizing: border-box; }
        .pbc-auth-gdpr { display: flex; align-items: flex-start; gap: 6px; font-size: .85em; cursor: pointer; }
        .pbc-auth-btn { cursor: pointer; }
        .pbc-auth-link { background: none; border: none; padding: 0; cursor: pointer; text-decoration: underline; font-size: .85em; }
        .pbc-auth-sublinks { display: flex; justify-content: space-between; gap: 10px; flex-wrap: wrap; }
        .pbc-auth-error { color: #dc3545; font-size: .85em; }
        .pbc-auth-status { color: #198754; font-size: .85em; }
        .pbc-auth-logout-form { display: inline; }

        .pbc-pc-list-wrap { display: flex; flex-direction: column; }
        .pbc-pc-grid .pbc-pc-list-wrap { display: grid; grid-template-columns: repeat(2, 1fr); }
        .pbc-pc-list-2col .pbc-pc-list-wrap { display: grid; grid-template-columns: repeat(2, 1fr); }
        .pbc-pc-list .pbc-pc-item { display: flex; align-items: center; gap: 10px; }
        .pbc-pc-list .pbc-pc-media { flex: 0 0 60px; }
        .pbc-pc-media { position: relative; display: block; }
        .pbc-pc-media img { width: 100%; height: auto; display: block; }
        .pbc-pc-icon { position: absolute; top: 6px; left: 6px; }
        .pbc-pc-overlay { position: absolute; inset: auto 0 0 0; padding: 8px; background: rgba(0,0,0,.5); color: #fff; }
        .pbc-pc-title { display: block; margin-top: 6px; color: inherit; text-decoration: none; }
        .pbc-pc-title-1line { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .pbc-pc-excerpt { margin: 4px 0 0; font-size: .85em; opacity: .8; }
        .pbc-pc-hover-hide-on-hover .pbc-pc-overlay { opacity: 0; transition: opacity .2s; }
        .pbc-pc-hover-hide-on-hover .pbc-pc-media:hover .pbc-pc-overlay { opacity: 1; }
        .pbc-pc-hover-show-on-hover .pbc-pc-overlay { opacity: 0; transition: opacity .2s; }
        .pbc-pc-hover-show-on-hover .pbc-pc-media:hover .pbc-pc-overlay { opacity: 1; }
        .pbc-pc-carousel-wrap { position: relative; display: flex; align-items: center; gap: 8px; }
        .pbc-pc-viewport { overflow: hidden; flex: 1; }
        .pbc-pc-track { display: flex; overflow-x: auto; scroll-snap-type: x mandatory; scrollbar-width: none; }
        .pbc-pc-track::-webkit-scrollbar { display: none; }
        .pbc-pc-track > .pbc-pc-item { scroll-snap-align: start; }
        .pbc-pc-prev, .pbc-pc-next { background: none; border: none; cursor: pointer; flex: none; }
        .pbc-pc-dots { position: absolute; bottom: -20px; left: 0; right: 0; display: flex; justify-content: center; gap: 6px; }
        .pbc-pc-dot { width: 8px; height: 8px; border-radius: 50%; border: none; background: #ccc; cursor: pointer; padding: 0; }
        .pbc-pc-dot.is-active { background: #1967d2; }

        .pbc-gallery-item { position: relative; display: block; }
        .pbc-gallery-item img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .pbc-gallery-overlay {
            position: absolute; inset: 0; display: flex; align-items: center; justify-content: center;
            background: rgba(0,0,0,.35); opacity: 0; transition: opacity .2s;
        }
        .pbc-gallery-item:hover .pbc-gallery-overlay { opacity: 1; }
        .pbc-gallery-icon { color: #fff; font-size: 22px; }
        .pbc-gallery-grid-wrap { display: grid; }
        .pbc-gallery-grid .pbc-gallery-grid-wrap { grid-template-columns: repeat(3, 1fr); }
        .pbc-gallery-justified .pbc-gallery-grid-wrap { display: flex; flex-wrap: wrap; }
        .pbc-gallery-justified .pbc-gallery-grid-wrap .pbc-gallery-item { flex: 1 1 150px; }
        .pbc-gallery-masonry .pbc-gallery-grid-wrap { display: block; column-count: 3; column-gap: 10px; }
        .pbc-gallery-masonry .pbc-gallery-grid-wrap .pbc-gallery-item { break-inside: avoid; margin-bottom: 10px; }
        .pbc-gallery-mosaic .pbc-gallery-grid-wrap,
        .pbc-gallery-mosaic-alt .pbc-gallery-grid-wrap {
            grid-template-columns: repeat(4, 1fr); grid-auto-rows: 90px; grid-auto-flow: dense;
        }
        .pbc-gallery-mosaic .pbc-gallery-grid-wrap .pbc-gallery-item:nth-child(5n+1),
        .pbc-gallery-mosaic-alt .pbc-gallery-grid-wrap .pbc-gallery-item:nth-child(5n+3) {
            grid-column: span 2; grid-row: span 2;
        }
        .pbc-gallery-grid .pbc-gallery-item, .pbc-gallery-mosaic .pbc-gallery-item,
        .pbc-gallery-mosaic-alt .pbc-gallery-item { aspect-ratio: 1; overflow: hidden; }
        {{-- طبق تصریح کاربر («۲ ستونه شدن محصولات در موبایل؟»): پیش‌فرض
             موبایل تک‌ستونه (پشته‌ای) است؛ فقط با فعال‌کردن این توگل به
             ۲ ستون تبدیل می‌شه. --}}
        @media (max-width: 767px) {
            .pbc-gallery-grid .pbc-gallery-grid-wrap,
            .pbc-gallery-mosaic .pbc-gallery-grid-wrap,
            .pbc-gallery-mosaic-alt .pbc-gallery-grid-wrap { grid-template-columns: 1fr; }
            .pbc-gallery-masonry .pbc-gallery-grid-wrap { column-count: 1; }
            .pbc-gallery-mobile-2col.pbc-gallery-grid .pbc-gallery-grid-wrap,
            .pbc-gallery-mobile-2col.pbc-gallery-mosaic .pbc-gallery-grid-wrap,
            .pbc-gallery-mobile-2col.pbc-gallery-mosaic-alt .pbc-gallery-grid-wrap { grid-template-columns: repeat(2, 1fr); }
            .pbc-gallery-mobile-2col.pbc-gallery-masonry .pbc-gallery-grid-wrap { column-count: 2; }
        }
        .pbc-gallery-carousel-wrap { position: relative; display: flex; align-items: center; gap: 8px; }
        .pbc-gallery-viewport { overflow: hidden; flex: 1; }
        .pbc-gallery-track { display: flex; overflow-x: auto; scroll-snap-type: x mandatory; scrollbar-width: none; }
        .pbc-gallery-track::-webkit-scrollbar { display: none; }
        .pbc-gallery-track > div { scroll-snap-align: start; }
        .pbc-gallery-prev, .pbc-gallery-next { background: none; border: none; cursor: pointer; flex: none; }
        .pbc-gallery-dots { position: absolute; bottom: -20px; left: 0; right: 0; display: flex; justify-content: center; gap: 6px; }
        .pbc-gallery-dot { width: 8px; height: 8px; border-radius: 50%; border: none; background: #ccc; cursor: pointer; padding: 0; }
        .pbc-gallery-dot.is-active { background: #1967d2; }

        @yield('extra-styles')
    </style>
    @foreach ($bsGseStyles as $bsGseSuffix => $bsGseCss)
        @if($bsGseCss !== '')
            <style id="bsc-{{ str_replace('_', '-', $bsGseSuffix) }}">{!! $bsGseCss !!}</style>
        @endif
    @endforeach
    @if($bsCustomCodesCss !== '')
        <style id="bsc-custom-codes-css">{!! $bsCustomCodesCss !!}</style>
    @endif
    @if($bsCustomCss !== '')
        <style id="bsc-custom-css">{!! $bsCustomCss !!}</style>
    @endif
    @stack('styles')
    {!! $bsCustomCodesBeforeHead !!}
    @include('frontend.partials._delay_render_core')
    @include('frontend.partials._mega_menu_assets')
    @include('frontend.partials._logo_slogan_assets')
    @include('frontend.partials._offcanvas_widgets_assets')
    @include('frontend.partials._header_search_assets')
    @include('frontend.partials._header_hidden_panel_assets')
    @include('frontend.partials._quick_contact_assets')
</head>
<body class="bs-theme layout-{{ $bsLayoutMode }}{{ $bsSiteWidthOn ? ' bsc-site-width' : '' }}{{ $bsStickySidebar ? ' bsc-sticky-sidebar' : '' }}{{ $bsNoResponsive ? ' bsc-no-responsive' : '' }}{{ $bsStMain ? ' bsc-st-main' : '' }}{{ $bsTbType0 === 'title-breadcrumb' ? ' bs-tb-on' : '' }}{{ $bsTbType0 === 'disabled' ? ' bs-tb-off' : '' }}{{ $bsTbType0 === 'title-breadcrumb' && str_starts_with($bsTbHp0, 'overlay') ? ' bs-hp-' . $bsTbHp0 : '' }}{{ $bsMhEff !== 'default' ? ' bs-mh-' . $bsMhEff : '' }}{{ $bsMdEff !== 'default' ? ' bs-md-' . $bsMdEff : '' }}{{ $bsMiEff !== 'default' ? ' bs-mi-' . $bsMiEff : '' }}{{ $bsMo ? ' bs-mo' : '' }}{{ $bsMbo ? ' bs-mbo' : '' }}{{ $bsStTop ? ' bsc-st-top' : '' }}{{ ($bsStSmart && ($bsStMain || $bsStTop)) ? ' bsc-st-smart' : '' }}" style="--bsc-site-width: {{ $bsSiteWidth }}px">

@if($bsPlOn)
    <div id="bscPageLoading" class="bsc-pl bsc-pl-{{ $bsPlEffect }}">
        <div class="bsc-pl-loader">
            {{-- ⚠️ Honest Gap (RULES.md ۴.۵، audit «بارگذاری صفحه» —
                 ۲۰۲۶-۱۰-۰۶): نوع «کل دلخواه» (`custom`) هیچ فیلد محتوایی
                 در UI نداره (پنل customizer فقط «افکت»/«نوع»/«تصویر» رو
                 می‌سازه) — پس عمداً هیچی رندر نمی‌شه، نه یک placeholder
                 جعلی. با این نوع انتخاب‌شده، overlay فقط با پس‌زمینه/افکت
                 خودش (از GSE «پس‌زمینه») دیده می‌شه، بدون آیکون/متن داخلش. --}}
            @if($bsPlType === 'image' && $bsPlImage !== '')<img src="{{ $bsPlImage }}" alt="">
            @elseif($bsPlType === 'percentage')<span class="bsc-pl-pct">0%</span>
            @elseif($bsPlType === 'image')<span class="bsc-pl-spin"></span>@endif
        </div>
    </div>
    <script>
    (function () {
        var el = document.getElementById('bscPageLoading'); if (!el) return;
        if (window.self !== window.top) { el.classList.add('is-gone'); return; } // داخل آیفریم پیش‌نمایش پنل: فقط با پیش‌نمایش صریح
        var pct = el.querySelector('.bsc-pl-pct'), n = 0, t;
        if (pct) t = setInterval(function () { n = Math.min(90, n + 7); pct.textContent = n + '%'; }, 120);
        function done() { clearInterval(t); if (pct) pct.textContent = '100%'; setTimeout(function () { el.classList.add('is-done'); setTimeout(function () { el.classList.add('is-gone'); }, 900); }, 150); }
        if (document.readyState === 'complete') done(); else window.addEventListener('load', done);
        setTimeout(done, 8000);
    })();
    </script>
@endif
@if($bsCookiePos !== 'disabled')
    <div id="bscCookie" class="bsc-cookie pos-{{ $bsCookiePos }}" hidden>
        <div class="mb-2">برای بهبود تجربه‌ی شما از کوکی‌ها استفاده می‌کنیم. با ادامه‌ی استفاده از سایت با آن موافقت می‌کنید.</div>
        <button type="button" class="btn btn-primary btn-sm" id="bscCookieOk">متوجه شدم</button>
    </div>
    <script>
    (function () {
        var c = document.getElementById('bscCookie'); if (!c) return;
        var ok = false; try { ok = localStorage.getItem('bscCookieOk') === '1'; } catch (e) {}
        if (!ok || window.self !== window.top) c.hidden = false;
        document.getElementById('bscCookieOk').addEventListener('click', function () { c.hidden = true; try { localStorage.setItem('bscCookieOk', '1'); } catch (e) {} });
    })();
    </script>
@endif

<div id="bsc-layout-wrap">
    {{-- اطلاعیه فروشگاه (سراسری) --}}
    <div id="bsShopNotice" class="alert alert-warning text-center rounded-0 mb-0 py-2 small position-relative" role="alert" @if(!($bsNoticeOn && $bsNoticeText !== '')) style="display:none" @endif>
        <span data-bs-notice-text>{!! nl2br(e($bsNoticeText)) !!}</span>
        <button type="button" class="btn-close position-absolute top-50 translate-middle-y" style="inset-inline-end:.75rem;padding:.4rem" aria-label="بستن" data-bs-notice-close></button>
    </div>
    <script>
        (function () {
            var n = document.getElementById('bsShopNotice'); if (!n) return;
            var key = 'bsShopNoticeClosed:' + (n.querySelector('[data-bs-notice-text]').textContent || '').trim();
            try { if (localStorage.getItem(key)) n.setAttribute('data-closed', '1'); } catch (e) {}
            if (n.getAttribute('data-closed') === '1') n.style.display = 'none';
            n.querySelector('[data-bs-notice-close]').addEventListener('click', function () {
                n.style.display = 'none'; n.setAttribute('data-closed', '1');
                try { localStorage.setItem(key, '1'); } catch (e) {}
            });
        })();
    </script>

    <x-theme.header />

    <main>
        @yield('content')
    </main>

    @include('frontend.partials._footer')
</div>

<script src="{{ theme_asset('vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
<script>
var BSC_AUTHED = @json(auth()->check());
var BSC_SHOP_ACTIVE = @json(module_active('shop'));
var BSC_SEARCH_URL = @json(route('search'));
var BSC_CSRF = @json(csrf_token());
var BSC_LOGIN_URL = @json(route('login'));
var BSC_REGISTER_URL = @json(route('register'));
var BSC_FORGOT_URL = @json(route('password.request'));
var BSC_ACCOUNT_URL = @json(\Illuminate\Support\Facades\Route::has('shop.account.dashboard') ? route('shop.account.dashboard') : url('/'));
var BSC_USER_NAME = @json(auth()->check() ? (string) auth()->user()->name : '');
var BSC_AVATAR_URL = @json(auth()->check() ? (string) (auth()->user()->avatar_url ?? '') : '');
var BSC_WISHLIST_URL = @json(\Illuminate\Support\Facades\Route::has('shop.account.wishlist') ? route('shop.account.wishlist') : '#');
var BSC_COMPARE_URL = @json(\Illuminate\Support\Facades\Route::has('shop.compare.index') ? route('shop.compare.index') : '#');
var BSC_WISHLIST_COUNT = @json($bscWishlistCount);
var BSC_PAGE_URL = @json(url('/_bsc/page'));
var BSC_PARTICLES_URL = @json(\Illuminate\Support\Facades\Vite::asset('resources/js/bs-particles.js'));
var BSC_SHAPES_URL = @json(url('/_bsc/shapes'));
var BSC_CART_URL = @json(\Illuminate\Support\Facades\Route::has('shop.cart.index') ? route('shop.cart.index') : '#');
var BSC_CART_COUNT = @json($bscCartCount);
var BSC_SOCIALS = @json(json_decode((string) \App\Models\Setting::get('bootstrap_theme_header_social_networks', '[]'), true) ?: []);
var BSC_MENUS = @json($bscMenus);
var BSC_LOGO_URL = @json($bsLiveLogoUrl);
var BSC_LOGO_FALLBACK_URL = @json($bsLiveLogoFallbackUrl);
var BSC_LOGO_ALT_URL = @json($bsLiveLogoAltUrl);
var BSC_SITE_NAME = @json(bs_site_title());
// پیش‌نمایش زنده‌ی «هویت سایت»: وقتی فیلد خالی می‌شه، باید دقیقاً به همون
// fallback واقعی سمت سرور برگرده (نه به آخرین مقدار نمایش‌داده‌شده) —
// site_name() برای عنوان (آینه‌ی bs_site_title()) و $bsFaviconUrl برای
// آیکون (آینه‌ی شرط فال‌بک favicon بالای همین فایل).
var BSC_GLOBAL_SITE_NAME = @json(site_name());
var BSC_FALLBACK_FAVICON_URL = @json($bsFaviconUrl ?: '');

/* پورت وانیلای bs_global_style_css()/bs_normalize_style_data() از
   app/helpers.php — عیناً همون منطق، برای اینکه پیش‌نمایش زنده‌ی GSE
   بتونه دقیقاً همون CSS ای رو که سمت سرور روی انتشار واقعی تولید
   می‌شه، این‌جا هم سمت کلاینت (بدون round-trip به سرور) بسازه. هر
   تغییری در آینده روی منطق PHP باید این پورت رو هم هم‌زمان به‌روز کنه. */
function bsReadSize(raw, fallbackUnit) {
    if (!raw || typeof raw !== 'object') return null;
    var value = raw.value;
    if (value === '' || value === null || value === undefined) return null;
    var unit = raw.unit || '';
    return value + (unit !== '' ? unit : (fallbackUnit || 'px'));
}
function bsNormalizeStyleData(data) {
    data = data || {};
    ['typography', 'background', 'sizes', 'spacing', 'border', 'shadow', 'display'].forEach(function (section) {
        var sec = data[section];
        if (!sec || typeof sec !== 'object') { data[section] = { normal: {}, hover: {} }; return; }
        if ('normal' in sec || 'hover' in sec) {
            sec.normal = sec.normal || {};
            sec.hover = sec.hover || {};
        } else {
            data[section] = { normal: sec, hover: {} };
        }
    });
    return data;
}
function bsBp(section, field, suffix) {
    if (!section) return null;
    if (suffix === '') return section[field] !== undefined ? section[field] : null;
    var key = field + '_' + suffix;
    if (section[key] !== undefined && section[key] !== null && section[key] !== '') return section[key];
    return section[field] !== undefined ? section[field] : null;
}
function bsBuildDeclsForState(data, state, suffix) {
    var decls = [];
    var typo = (data.typography && data.typography[state]) || {};
    if (typo && Object.keys(typo).length) {
        var color = bsBp(typo, 'color', suffix); if (color) decls.push('color:' + color);
        var fontFamily = bsBp(typo, 'fontFamily', suffix); if (fontFamily) decls.push("font-family:'" + fontFamily + "',Vazirmatn,sans-serif");
        var fontWeight = bsBp(typo, 'fontWeight', suffix); if (fontWeight !== null && fontWeight !== '') decls.push('font-weight:' + fontWeight);
        var fontStyle = bsBp(typo, 'fontStyle', suffix); if (fontStyle) decls.push('font-style:' + fontStyle);
        var textTransform = bsBp(typo, 'textTransform', suffix); if (textTransform) decls.push('text-transform:' + textTransform);
        var align = bsBp(typo, 'align', suffix); if (align) decls.push('text-align:' + align);
        var fontSize = bsReadSize(bsBp(typo, 'fontSize', suffix)); if (fontSize !== null) decls.push('font-size:' + fontSize);
        var lineHeight = bsReadSize(bsBp(typo, 'lineHeight', suffix)); if (lineHeight !== null) decls.push('line-height:' + lineHeight);
        var letterSpacing = bsReadSize(bsBp(typo, 'letterSpacing', suffix)); if (letterSpacing !== null) decls.push('letter-spacing:' + letterSpacing);
    }
    var bg = (data.background && data.background[state]) || {};
    if (bg && Object.keys(bg).length) {
        var image = bsBp(bg, 'image', suffix);
        var gradient = bsBp(bg, 'gradient', suffix);
        var stops = (gradient && Array.isArray(gradient.stops)) ? gradient.stops.filter(function (s) { return s && s.color; }) : [];
        var layers = [];
        if (stops.length === 1) {
            decls.push('background-color:' + stops[0].color);
        } else if (stops.length >= 2) {
            var angle = (gradient && gradient.angle) || 90;
            var stopsCss = stops.map(function (s) { return s.color + ' ' + (s.position || 0) + '%'; }).join(', ');
            layers.push('linear-gradient(' + angle + 'deg, ' + stopsCss + ')');
        }
        if (image) layers.push("url('" + image + "')");
        if (layers.length) decls.push('background-image:' + layers.join(', '));
        var size = bsBp(bg, 'size', suffix); if (size) decls.push('background-size:' + size);
        var mode = bsBp(bg, 'mode', suffix); if (mode) decls.push('background-attachment:' + mode);
        var position = bsBp(bg, 'position', suffix); if (position) decls.push('background-position:' + position);
        var repeat = bsBp(bg, 'repeat', suffix); if (repeat) decls.push('background-repeat:' + repeat);
    }
    var sizes = (data.sizes && data.sizes[state]) || {};
    if (sizes && Object.keys(sizes).length) {
        var width = bsReadSize(bsBp(sizes, 'width', suffix)); if (width !== null) decls.push('width:' + width);
        var height = bsReadSize(bsBp(sizes, 'height', suffix)); if (height !== null) decls.push('height:' + height);
    }
    var spacing = (data.spacing && data.spacing[state]) || {};
    ['padding', 'margin'].forEach(function (spKey) {
        var box = bsBp(spacing, spKey, suffix);
        if (!box || typeof box !== 'object') return;
        var unit = box.unit || 'px';
        ['top', 'right', 'bottom', 'left'].forEach(function (side) {
            var v = box[side];
            if (v !== undefined && v !== null && v !== '') decls.push(spKey + '-' + side + ':' + v + unit);
        });
    });
    var border = (data.border && data.border[state]) || {};
    if (border && Object.keys(border).length) {
        var type = bsBp(border, 'type', suffix);
        if (type && type !== 'none') {
            decls.push('border-style:' + type);
            var color2 = bsBp(border, 'color', suffix);
            decls.push('border-color:' + (color2 || '#e5e7eb'));
            var width2 = bsReadSize(bsBp(border, 'width', suffix));
            decls.push('border-width:' + (width2 !== null ? width2 : '1px'));
        } else if (type === 'none') {
            decls.push('border-style:none');
        }
        var radius = bsReadSize(bsBp(border, 'radius', suffix)); if (radius !== null) decls.push('border-radius:' + radius);
    }
    var shadow = (data.shadow && data.shadow[state]) || {};
    if (shadow && Object.keys(shadow).length) {
        var color3 = bsBp(shadow, 'color', suffix);
        var xv = bsBp(shadow, 'x', suffix), yv = bsBp(shadow, 'y', suffix), blurv = bsBp(shadow, 'blur', suffix), spreadv = bsBp(shadow, 'spread', suffix);
        var hasAny = color3 || (xv !== '' && xv !== null) || (yv !== '' && yv !== null) || (blurv !== '' && blurv !== null) || (spreadv !== '' && spreadv !== null);
        if (hasAny) {
            var inset = bsBp(shadow, 'inset', suffix) ? 'inset ' : '';
            var x = (xv === '' || xv === null || xv === undefined) ? 0 : xv;
            var y = (yv === '' || yv === null || yv === undefined) ? 0 : yv;
            var blur = (blurv === '' || blurv === null || blurv === undefined) ? 0 : blurv;
            var spread = (spreadv === '' || spreadv === null || spreadv === undefined) ? 0 : spreadv;
            decls.push('box-shadow:' + inset + x + 'px ' + y + 'px ' + blur + 'px ' + spread + 'px ' + (color3 || 'rgba(0,0,0,0.1)'));
        }
    }
    var display = (data.display && data.display[state]) || {};
    if (display && Object.keys(display).length) {
        var pos = bsBp(display, 'position', suffix); if (pos) decls.push('position:' + pos);
        var displayVal = bsBp(display, 'display', suffix); if (displayVal) decls.push('display:' + displayVal);
        var floatVal = bsBp(display, 'float', suffix); if (floatVal) decls.push('float:' + floatVal);
        var zIndex = bsBp(display, 'zIndex', suffix); if (zIndex !== null && zIndex !== '') decls.push('z-index:' + zIndex);
        var opacity = bsBp(display, 'opacity', suffix); if (opacity !== null && opacity !== '') decls.push('opacity:' + opacity);
        var rotate = bsBp(display, 'rotate', suffix); if (rotate !== null && rotate !== '') decls.push('transform:rotate(' + rotate + 'deg)');
    }
    return decls;
}
function bsGlobalStyleCssJs(rawData, selector) {
    var data = bsNormalizeStyleData(JSON.parse(JSON.stringify(rawData || {})));
    function renderState(state, pseudo, important) {
        function wrap(decls) {
            return (important ? decls.map(function (d) { return d + ' !important'; }) : decls).join(';');
        }
        var targetSelector = pseudo === '' ? selector : selector.split(',').map(function (s) { return s.trim() + pseudo; }).join(', ');
        var css = '';
        var desktopDecls = bsBuildDeclsForState(data, state, '');
        if (desktopDecls.length) css += targetSelector + '{' + wrap(desktopDecls) + '}\n';
        var tabletDecls = bsBuildDeclsForState(data, state, 'tablet');
        if (tabletDecls.length) css += '@media (max-width:1024px){' + targetSelector + '{' + wrap(tabletDecls) + '}}\n';
        var mobileDecls = bsBuildDeclsForState(data, state, 'mobile');
        if (mobileDecls.length) css += '@media (max-width:767px){' + targetSelector + '{' + wrap(mobileDecls) + '}}\n';
        return css;
    }
    var css = '';
    css += renderState('normal', '', false);
    css += renderState('hover', ':hover', true);
    var customCss = (data.customCss || '').trim();
    if (customCss !== '') css += customCss + '\n';
    return css;
}
// آینه‌ی JS همون $bsGseSelectors بالا — کلید دقیقاً همون draftKey/پسوند
// Setting که پنل Customizer با پیام gse_style می‌فرسته.
var BSC_GSE_SELECTORS = {
    global_style: 'body', buttons_style: '.btn', images_style: 'img',
    hint_text_style: '::placeholder', input_text_style: 'input, textarea, select',
    headings_style: 'h1, h2, h3, h4, h5, h6', links_style: 'a',
    sidebar_style: '.bs-sbl-col',
    menus_style: '.navbar-nav .nav-link',
    h1_style: 'h1', h2_style: 'h2', h3_style: 'h3', h4_style: 'h4', h5_style: 'h5', h6_style: 'h6',
    paragraphs_style: 'p', logo_style: '.navbar-brand img', logo_alt_text_style: '.navbar-brand',
    topbar_el_logo_slogan_style: '.bsc-topbar-logo-slogan',
    share_title_style: '.bs-share-title', share_container_style: '.bs-share', share_icons_style: '.bs-share-icon', share_inline_title_style: '.bs-share-inline-title',
    footer_widgets_container_style: '.bs-fw-container', footer_widgets_inner_row_style: '.bs-fw-inner-row', footer_widgets_widgets_style: '.bs-fw-col',
    footer_widgets_titles_style: '.site-footer .pbc-widget-title', footer_widgets_links_style: '.site-footer .bs-fw-col a',
    footer_extra_back_to_top_style: '.bs-fx-backtotop', footer_extra_container_style: '.bs-fx', footer_extra_contact_icon_style: '.bs-fx-contact-icon', footer_extra_contact_style: '.bs-fx-contact',
    topbar_el_search_icon_style: '.bsc-el-search-icon', topbar_el_search_box_style: '.bsc-el-search-box', topbar_el_search_input_icon_style: '.bsc-el-search-input-icon', topbar_el_search_input_style: '.bsc-el-search-input', topbar_el_search_container_style: '.bsc-el-search', topbar_el_button_icon_style: '.bsc-el-button-icon', topbar_el_button_box_style: '.bsc-el-button', topbar_el_shop_cart_container_style: '.bsc-el-cart', topbar_el_shop_cart_icon_style: '.bsc-el-cart-icon', topbar_el_shop_cart_title_style: '.bsc-el-cart-title', topbar_el_shop_cart_count_style: '.bsc-el-cart-count',
    page_loading_loader_style: '.bsc-pl-loader', page_loading_bg_style: '.bsc-pl',
    topbar_el_logo_alt_slogan_style: '.bsc-topbar-logo-alt-slogan',
    shop_archive_products_style: '.bs-arch-product',
    shop_archive_popup_style: '.bs-arch-popup',
    shop_archive_cart_mini_popup_style: '.bs-arch-cart-mini',
    shop_archive_container_style: '.bs-arch-container',
    shop_archive_title_style: '.bs-arch-title',
    shop_archive_image_style: '.bs-arch-image',
    shop_archive_sale_badge_style: '.bs-arch-sale-badge',
    shop_archive_category_style: '.bs-arch-category',
    shop_archive_short_description_style: '.bs-arch-short-desc',
    shop_archive_new_badge_style: '.bs-arch-new-badge',
    shop_archive_price_style: '.bs-arch-price',
    shop_archive_rating_style: '.bs-arch-rating',
    shop_archive_add_to_cart_style: '.bs-arch-add',
    shop_archive_sale_price_style: '.bs-arch-sale-price',
    shop_archive_view_toggle_style: '.bs-arch-view-toggle',
    shop_archive_result_count_style: '.bs-arch-result-count',
    shop_archive_icons_style: '.bs-arch-icon',
    shop_archive_wishlist_style: '.bs-arch-wishlist',
    shop_archive_quickview_style: '.bs-arch-quickview',
    shop_archive_compare_style: '.bs-arch-compare',
    shop_archive_category_bar_icon_style: '.bs-arch-catbar-icon',
    shop_archive_category_bar_items_style: '.bs-arch-catbar-item',
    shop_archive_sale_animation_style: '.bs-arch-sale-anim',
    shop_archive_cart_notice_style: '.bs-arch-cart-notice',
    shop_single_inner_column_style: '.bs-single-info',
    shop_single_style_container_style: '.bs-single-container',
    shop_single_style_title_style: '.bs-single-title',
    shop_single_style_image_style: '.bs-single-image',
    shop_single_sale_price_style: '.bs-single-sale-price',
    shop_single_style_price_style: '.bs-single-price',
    shop_single_style_add_to_cart_style: '.bs-single-add-to-cart',
    shop_single_variations_style: '.bs-single-variations',
    shop_single_meta_links_style: '.bs-single-meta a',
    shop_single_right_text_style: '.bs-single-right-text',
    shop_single_positive_style: '.bs-single-positive',
    shop_single_negative_style: '.bs-single-negative',
    shop_single_quantity_input_style: '.bs-single-qty',
    shop_single_style_compare_style: '.bs-single-compare',
    shop_single_style_wishlist_style: '.bs-single-wishlist',
    shop_single_tabs_active_style: '.bs-single-tabs .nav-link.active',
    shop_single_tabs_style: '.bs-single-tabs .nav-link',
    shop_single_tab_content_style: '.bs-single-tab-content',
    shop_single_sticky_add_to_cart_style: '.bs-single-sticky-cart',
    shop_more_messages_icon_style: '.bs-msg-icon',
    shop_more_message_style: '.bs-msg',
    shop_more_cart_remove_style: '.bs-cart-remove',
    shop_more_payment_coupon_style: '.bs-pay-coupon',
    shop_more_cart_images_style: '.bs-cart-img',
    shop_account_content_style: '.bs-account-content',
    shop_account_container_style: '.bs-account-container',
    shop_account_user_info_style: '.bs-account-userinfo',
    shop_account_pagination_style: '.bs-account-content .page-link',
    shop_account_menus_style: '.bs-account-menu .list-group-item',
    shop_account_icons_style: '.bs-account-icon',
    // «وبلاگ» — آینه‌ی $bsGseSelectors سمت PHP (بدون این، پیش‌نمایش زنده‌ی کاشی‌های وبلاگ بی‌اثره)
    blog_archive_container_style: '.bs-blog-container',
    blog_archive_posts_style: '.bs-blog-post',
    blog_archive_image_style: '.bs-blog-image',
    blog_archive_hover_icon_style: '.bs-blog-hover-icon',
    blog_archive_package_style: '.bs-blog-package',
    blog_archive_title_style: '.bs-blog-title',
    blog_archive_pagination_style: '.bs-blog-pagination .page-link',
    blog_archive_readmore_style: '.bs-blog-readmore',
    blog_archive_readmore_icon_style: '.bs-blog-readmore-icon',
    blog_archive_excerpt_style: '.bs-blog-excerpt',
    blog_archive_meta_container_style: '.bs-blog-meta',
    blog_archive_meta_avatar_style: '.bs-blog-meta-avatar',
    blog_archive_meta_title_style: '.bs-blog-meta-title',
    blog_archive_meta_date_style: '.bs-blog-meta-date',
    blog_single_container_style: '.bs-blog-single',
    blog_single_title_style: '.bs-bsg-title',
    blog_single_title_meta_style: '.bs-bsg-title-meta',
    blog_single_image_style: '.bs-bsg-image',
    blog_single_meta_style: '.bs-bsg-meta',
    blog_single_meta_icon_style: '.bs-bsg-meta-icon',
    blog_single_nav_container_style: '.bs-bsg-nav',
    blog_single_nav_icons_style: '.bs-bsg-nav-icon',
    blog_single_nav_titles_style: '.bs-bsg-nav-title',
    blog_single_nav_subtitle_style: '.bs-bsg-nav-subtitle',
    blog_single_related_container_style: '.bs-bsg-related',
    blog_single_related_title_style: '.bs-bsg-related-title',
    blog_single_related_posts_style: '.bs-bsg-rel-post',
    blog_single_related_images_style: '.bs-bsg-rel-image',
    blog_single_related_titles_style: '.bs-bsg-rel-title',
    blog_single_related_meta_style: '.bs-bsg-rel-meta',
    blog_single_related_meta_links_style: '.bs-bsg-rel-meta-link',
    blog_single_comments_style: '.bs-bsg-comments',
};
Object.assign(BSC_GSE_SELECTORS, @json(bs_bar_gse_selectors()));
/* پورت وانیلای bs_render_topbar_element() از app/helpers.php — فقط
   المان «لوگو» رندر واقعی داره؛ بقیه‌ی انواع فعلاً چیزی برنمی‌گردونن
   (دقیقاً مثل نسخه‌ی PHP). هر تغییری در آینده روی منطق PHP باید این
   پورت رو هم هم‌زمان به‌روز کنه. */
function bscEscapeHtml(str) {
    var d = document.createElement('div');
    d.textContent = str == null ? '' : String(str);
    return d.innerHTML;
}
/* «نوار کناری» صفحات وبلاگ (ابزارک‌های ناحیه‌ی سایدبار) — آینه‌ی JS bs_sidebar_classes() */
function bscApplyBlogSidebar(opt) {
    var row = document.getElementById('bsBlogRow'); if (!row) return;
    var w = /narrow$/.test(opt) ? 2 : 3, none = 'd-none', c;
    if (opt === 'right' || opt === 'right-narrow') c = ['col-lg-' + (12 - w), 'col-lg-' + w, none];
    else if (opt === 'left' || opt === 'left-narrow') c = ['col-lg-' + (12 - w), none, 'col-lg-' + w];
    else if (opt === 'both' || opt === 'both-narrow') c = ['col-lg-' + (12 - 2 * w), 'col-lg-' + w, 'col-lg-' + w];
    else c = ['col-12', none, none];
    var main = row.querySelector('.bs-sbl-main'), r = row.querySelector('.bs-sbl-right'), l = row.querySelector('.bs-sbl-left');
    if (main) main.className = c[0] + ' bs-sbl-main'; if (r) r.className = c[1] + ' bs-sbl-col bs-sbl-right'; if (l) l.className = c[2] + ' bs-sbl-col bs-sbl-left';
}
function bscMenuLocation(choice) {
    choice = String(choice || '');
    if (choice === 'second') return 'second_menu';
    if (choice === 'single-page') return 'single_page_menu';
    if (choice === 'footer') return 'footer';
    if (choice === 'mobile') return 'mobile_menu';
    if (choice.indexOf('custom-') === 0) return 'custom_menu_' + choice.slice(7);
    return 'main_menu';
}
/* آینه‌ی JS تابع PHP‌ی bs_render_topbar_element() — هر دو باید هم‌زمان تغییر کنند. */
function bscRenderTopbarElement(item, logoUrl, logoAltUrl, siteName) {
    var E = bscEscapeHtml;
    if (!item || ['logo', 'logo-alt', 'menu', 'search', 'button', 'social', 'shop-cart', 'image', 'divider', 'login-popup', 'icon-text', 'icon-subtitle', 'shop-wishlist', 'shop-compare', 'dropdown-content', 'offcanvas-sidebar', 'custom-template', 'custom-shortcode', 'logged-in-avatar', 'language-switcher'].indexOf(item.type) === -1) return '';
    var visibility = item.visibility || 'default';
    if (visibility === 'logged-in' && !BSC_AUTHED) return '';
    if (visibility === 'logged-out' && BSC_AUTHED) return '';
    var gap = item.gap || {}, gapUnit = gap.unit || 'px', gapStyle = '';
    ['top', 'right', 'bottom', 'left'].forEach(function (side) {
        if (gap[side] !== undefined && gap[side] !== '') gapStyle += 'margin-' + side + ':' + gap[side] + gapUnit + ';';
    });
    var wrap = function (cls, inner) { return '<div class="bsc-topbar-el ' + cls + '" style="' + E(gapStyle) + '">' + inner + '</div>'; };
    var type = item.type;
    if (type === 'logo' || type === 'logo-alt') {
        var sizeValue = (item.size && item.size.value !== undefined) ? item.size.value : '';
        var sizeStyle = sizeValue !== '' ? ('height:' + sizeValue + 'px;') : '';
        var slogan = (item.slogan || '').toString().trim();
        var isAlt = type === 'logo-alt';
        var imageUrl = isAlt ? logoAltUrl : logoUrl;
        var textClass = isAlt ? 'bsc-topbar-el-logo-alt-text' : 'bsc-topbar-el-logo-text';
        var sloganClass = isAlt ? 'bsc-topbar-logo-alt-slogan' : 'bsc-topbar-logo-slogan';
        var inner = imageUrl ? '<img src="' + E(imageUrl) + '" style="' + E(sizeStyle) + '" alt="' + E(siteName) + '">' : '<span class="' + textClass + '">' + E(siteName) + '</span>';
        inner += bsLogoSloganHtml(slogan, sloganClass); // «شعار لوگو» — آینه‌ی LogoSlogan::render()
        return wrap(isAlt ? 'bsc-topbar-el-logo-alt' : 'bsc-topbar-el-logo', inner);
    }
    if (type === 'menu') {
        var mi = BSC_MENUS[bscMenuLocation(item.menu)] || [];
        if (!mi.length) mi = BSC_MENUS.main_menu || [];
        var mh = '<ul class="bsc-el-menu navbar-nav flex-row flex-wrap gap-3 mb-0">';
        mi.forEach(function (m) {
            if (m.mega === true && m.children && m.children.length) mh += bsMegaRenderItem(m); // «مگامنو» — آینه‌ی MegaMenu::renderNavItem()
            else if (m.children && m.children.length) {
                mh += '<li class="nav-item dropdown"><a class="nav-link dropdown-toggle" href="' + E(m.url || '#') + '" role="button" data-bs-toggle="dropdown" aria-expanded="false">' + E(m.label || '') + '</a><ul class="dropdown-menu">';
                m.children.forEach(function (c) { mh += '<li><a class="dropdown-item" href="' + E(c.url || '#') + '">' + E(c.label || '') + '</a></li>'; });
                mh += '</ul></li>';
            } else mh += '<li class="nav-item"><a class="nav-link" href="' + E(m.url || '#') + '">' + E(m.label || '') + '</a></li>';
        });
        return wrap('bsc-el-menu-wrap', mh + '</ul>');
    }
    if (type === 'search') {
        var sicon = (item.searchIcon || '').trim() || 'fa-solid fa-magnifying-glass';
        var stitle = (item.searchTitle || '').trim() || 'جستجو...';
        var ssize = item.iconSize && item.iconSize.value !== undefined ? item.iconSize.value : '';
        var form = '<form action="' + E(BSC_SEARCH_URL) + '" method="GET" class="bsc-el-search-box d-flex align-items-center gap-1" role="search"><span class="bsc-el-search-input-icon"><i class="fa-solid fa-magnifying-glass"></i></span><input type="search" name="q" class="form-control form-control-sm bsc-el-search-input" placeholder="' + E(stitle) + '"></form>';
        var st = item.searchType || 'dropdown';
        if (st === 'form-1' || st === 'form-2') return wrap('bsc-el-search', form);
        var sbtn = '<button type="button" class="btn btn-link p-0 bsc-el-search-icon" data-bs-toggle="dropdown" aria-expanded="false"><i class="' + E(sicon) + '"' + (ssize !== '' ? ' style="font-size:' + E(ssize) + 'px"' : '') + '></i></button>';
        return wrap('bsc-el-search', '<div class="dropdown">' + sbtn + '<div class="dropdown-menu p-2" style="min-width:240px">' + bsHeaderSearchDeferred(form) + '</div></div>'); // «فرم جستجوی سربرگ» — آینه‌ی HeaderSearchForm::hidden()
    }
    if (type === 'button') {
        var btext = (item.buttonText || '').trim() || 'دکمه';
        var bicon = (item.buttonIcon || '').trim();
        var bih = bicon ? '<i class="' + E(bicon) + ' bsc-el-button-icon"></i>' : '';
        var after = (item.iconPosition || 'before') === 'after';
        var blink = (item.link || '').trim() || '#';
        return wrap('bsc-el-button-wrap', '<a href="' + E(blink) + '"' + (item.linkNewTab ? ' target="_blank" rel="noopener"' : '') + ' class="btn btn-primary btn-sm bsc-el-button d-inline-flex align-items-center gap-1">' + (after ? '' : bih) + '<span>' + E(btext) + '</span>' + (after ? bih : '') + '</a>');
    }
    if (type === 'social') {
        var links = '';
        (BSC_SOCIALS || []).forEach(function (n) {
            var ih = ((n.type || 'icon') === 'image' && n.image) ? '<img src="' + E(n.image) + '" alt="" style="height:1.2em">' : '<i class="' + E(n.icon || 'fa-brands fa-facebook-f') + '"></i>';
            links += '<a href="' + E(n.link ? n.link : '#') + '" target="_blank" rel="noopener" class="bsc-el-social-link" title="' + E(n.title || '') + '">' + ih + '</a>';
        });
        var box = '<div class="bsc-el-social d-flex gap-2' + (item.socialColumnar ? ' flex-column' : '') + '">' + links + '</div>';
        if (item.socialType === 'dropdown' || item.socialType === 'popup') box = '<div class="dropdown"><button type="button" class="btn btn-link p-0" data-bs-toggle="dropdown" aria-expanded="false"><i class="fa-solid fa-share-nodes"></i></button><div class="dropdown-menu p-2">' + box + '</div></div>';
        return wrap('bsc-el-social-wrap', box);
    }
    var ilink = (item.link || '').trim(), itab = item.linkNewTab ? ' target="_blank" rel="noopener"' : '';
    var ic = function (c) { return c ? '<i class="' + E(c) + '"></i>' : ''; };
    var pageSlot = function (sel) { return String(sel || '').indexOf('page:') === 0 ? String(sel).slice(5) : ''; };
    if (type === 'image') {
        var img = (item.image || '').trim(); if (!img) return '';
        var ih = item.imageSize && item.imageSize.value !== undefined ? item.imageSize.value : '';
        var tg = '<img src="' + E(img) + '" alt="" class="bsc-el-image"' + (ih !== '' ? ' style="height:' + E(ih) + 'px"' : '') + '>';
        return wrap('bsc-el-image-wrap', ilink ? '<a href="' + E(ilink) + '"' + itab + '>' + tg + '</a>' : tg);
    }
    if (type === 'divider') { var dt = item.dividerType || 'default'; return wrap('bsc-el-divider-wrap', '<span class="bsc-el-divider bsc-div-' + E(dt) + '">' + (dt === 'slash' ? '/' : '') + '</span>'); }
    if (type === 'icon-text' || type === 'icon-subtitle') {
        var sb = type === 'icon-subtitle';
        var iic = (item[sb ? 'iconSubtitleIcon' : 'iconTextIcon'] || '').trim(), ititle = (item[sb ? 'iconSubtitleTitle' : 'iconTextTitle'] || '').trim(), isub = sb ? (item.iconSubtitleSubtitle || '').trim() : '';
        if (!iic && !ititle && !isub) return '';
        return wrap('bsc-el-icontext-wrap', '<a href="' + E(ilink || '#') + '"' + itab + ' class="bsc-el-icontext d-inline-flex align-items-center gap-2 text-decoration-none text-reset"><span class="bsc-el-it-icon">' + ic(iic) + '</span><span class="d-flex flex-column"><span class="bsc-el-it-title">' + E(ititle) + '</span>' + (isub ? '<small class="bsc-el-it-sub">' + E(isub) + '</small>' : '') + '</span></a>');
    }
    if (type === 'custom-shortcode') { return item.customShortcodeCode ? wrap('bsc-el-shortcode', item.customShortcodeCode) : ''; }
    if (type === 'custom-template' || type === 'dropdown-content') {
        var isDd = type === 'dropdown-content';
        var pid = pageSlot(item[isDd ? 'dropdownContentSelect' : 'customTemplateSelect']); if (!pid) return '';
        // محتوای برگه بعد از رندر با fetch از /_bsc/page/{id} پر می‌شود (data-bsc-page)
        // «پنل مخفی سربرگ»: این آینه عمداً template/تأخیر نداره (ر.ک. App\Support\HeaderHiddenPanel)
        var slot = '<span data-bsc-page="' + E(pid) + '"></span>';
        if (isDd) return wrap('bsc-el-dd', '<div class="dropdown"><button type="button" class="btn btn-link p-0 bsc-el-dd-icon" data-bs-toggle="dropdown" aria-expanded="false"><i class="' + E((item.dropdownContentIcon || '').trim() || 'fa-solid fa-chevron-down') + '"></i></button><div class="dropdown-menu p-3" style="min-width:260px">' + slot + '</div></div>');
        var tw = item.customTemplateSize && item.customTemplateSize.value !== undefined ? item.customTemplateSize.value : '';
        return wrap('bsc-el-template', '<div' + (tw !== '' ? ' style="width:' + E(tw) + 'px"' : '') + '>' + slot + '</div>');
    }
    if (type === 'offcanvas-sidebar') {
        var oid = 'bscOc' + String(item.id || '').replace(/[^a-z0-9]/gi, '').slice(0, 8);
        var oright = (item.offcanvasSidebarPosition || 'left') === 'right';
        var oul = '<ul class="list-unstyled">'; (BSC_MENUS.main_menu || []).forEach(function (m) { oul += '<li class="mb-1"><a href="' + E(m.url || '#') + '" class="d-block py-2 text-decoration-none fw-semibold">' + E(m.label || '') + '</a></li>'; }); oul += '</ul>';
        return wrap('bsc-el-offcanvas', '<button type="button" class="btn btn-link p-0 bsc-el-oc-icon" data-bs-toggle="offcanvas" data-bs-target="#' + oid + '"><i class="' + E((item.offcanvasSidebarIcon || '').trim() || 'fa-solid fa-bars') + '"></i></button><div class="offcanvas ' + (oright ? 'offcanvas-end' : 'offcanvas-start') + '" tabindex="-1" id="' + oid + '"><div class="offcanvas-header border-bottom"><h5 class="offcanvas-title">منو</h5><button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="بستن"></button></div><div class="offcanvas-body">' + oul + bsOffcanvasWidgetsHtml() + '</div></div>'); // «ابزارک‌های بوم خاموش» — آینه‌ی OffcanvasWidgets::render()
    }
    if (type === 'logged-in-avatar') {
        if (!BSC_AUTHED) return '';
        var asz = parseInt(item.avatarSize && item.avatarSize.value, 10) || 40;
        var ainner = BSC_AVATAR_URL ? '<img src="' + E(BSC_AVATAR_URL) + '" alt="" style="width:' + asz + 'px;height:' + asz + 'px;object-fit:cover;border-radius:50%" class="bsc-el-avatar">' : '<span class="bsc-el-avatar d-inline-flex align-items-center justify-content-center bg-secondary text-white" style="width:' + asz + 'px;height:' + asz + 'px;border-radius:50%">' + E((BSC_USER_NAME || '?').slice(0, 1)) + '</span>';
        return wrap('bsc-el-avatar-wrap', '<a href="' + E(ilink || BSC_ACCOUNT_URL) + '"' + itab + '>' + ainner + '</a>');
    }
    if (type === 'language-switcher') return wrap('bsc-el-lang', '<span class="bsc-el-lang-current">' + E((item.languageTitle || '').trim() || 'فارسی') + '</span>');
    if (type === 'login-popup') {
        if (BSC_AUTHED) return wrap('bsc-el-login-wrap', '<a href="' + E(BSC_ACCOUNT_URL) + '" class="btn btn-outline-primary btn-sm bsc-el-login-btn">' + E((item.afterLoginButtonText || '').trim() || 'حساب کاربری') + '</a>');
        var ltxt = (item.loginButtonText || '').trim() || 'ورود', lic = (item.loginIcon || '').trim(), lih = lic ? '<i class="' + E(lic) + '"></i>' : '', lafter = (item.iconPosition || 'before') === 'after';
        var mid = 'bscLg' + String(item.id || '').replace(/[^a-z0-9]/gi, '').slice(0, 8), lw = item.popupWidth && item.popupWidth.value !== undefined ? item.popupWidth.value : '';
        var llinks = (item.registerEnabled ? '<a href="' + E(BSC_REGISTER_URL) + '" class="small">ثبت‌نام</a> ' : '') + (item.recoveryEnabled ? '<a href="' + E(BSC_FORGOT_URL) + '" class="small">فراموشی رمز عبور</a>' : '');
        var lform = '<form method="POST" action="' + E(BSC_LOGIN_URL) + '"><input type="hidden" name="_token" value="' + E(BSC_CSRF) + '"><input type="hidden" name="redirect_to" value="' + E(item.redirectUrl || '') + '"><div class="mb-2"><input type="email" name="email" class="form-control" placeholder="ایمیل" required></div><div class="mb-3"><input type="password" name="password" class="form-control" placeholder="رمز عبور" required></div><button type="submit" class="btn btn-primary w-100">' + E(ltxt) + '</button></form>' + (llinks ? '<div class="mt-2 d-flex justify-content-between">' + llinks + '</div>' : '');
        var lmodal = '<div class="modal fade" id="' + mid + '" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"' + (lw !== '' ? ' style="max-width:' + E(lw) + 'px"' : '') + '><div class="modal-content"><div class="modal-header"><h5 class="modal-title">' + E(ltxt) + '</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="بستن"></button></div><div class="modal-body">' + lform + '</div></div></div></div>';
        return wrap('bsc-el-login-wrap', '<button type="button" class="btn btn-outline-primary btn-sm bsc-el-login-btn d-inline-flex align-items-center gap-1" data-bs-toggle="modal" data-bs-target="#' + mid + '">' + (lafter ? '' : lih) + '<span>' + E(ltxt) + '</span>' + (lafter ? lih : '') + '</button>' + lmodal);
    }
    if (type === 'shop-wishlist' || type === 'shop-compare') {
        if (!BSC_SHOP_ACTIVE) return '';
        var wl = type === 'shop-wishlist';
        var wic = (item[wl ? 'shopWishlistIcon' : 'shopCompareIcon'] || '').trim() || (wl ? 'fa-regular fa-heart' : 'fa-solid fa-scale-balanced');
        var wt = (item[wl ? 'shopWishlistTitle' : 'shopCompareTitle'] || '').trim();
        var wpos = item.countPosition || 'default', wcnt = wl ? BSC_WISHLIST_COUNT : 0;
        var wb = wpos === 'disabled' ? '' : '<span class="bsc-el-cart-count badge rounded-pill bg-primary bsc-cnt-' + E(wpos) + '" style="' + (wcnt > 0 ? '' : 'display:none') + '">' + wcnt + '</span>';
        return wrap(wl ? 'bsc-el-wishlist-wrap' : 'bsc-el-compare-wrap', '<a href="' + E(wl ? BSC_WISHLIST_URL : BSC_COMPARE_URL) + '" class="bsc-el-cart position-relative text-decoration-none d-inline-flex align-items-center gap-1" title="' + E(item[wl ? 'shopWishlistHint' : 'shopCompareHint'] || '') + '"><i class="' + E(wic) + ' bsc-el-cart-icon"></i>' + (wt ? '<span class="bsc-el-cart-title">' + E(wt) + '</span>' : '') + wb + '</a>');
    }
    // shop-cart
    if (!BSC_SHOP_ACTIVE) return '';
    var cicon = (item.shopCartIcon || '').trim() || 'fa-solid fa-cart-shopping';
    var ctitle = (item.shopCartTitle || '').trim();
    var cpos = item.countPosition || 'default';
    var badge = cpos === 'disabled' ? '' : '<span data-bs-cart-count class="bsc-el-cart-count badge rounded-pill bg-primary bsc-cnt-' + E(cpos) + '" style="' + (BSC_CART_COUNT > 0 ? '' : 'display:none') + '">' + BSC_CART_COUNT + '</span>';
    return wrap('bsc-el-cart-wrap', '<a href="' + E(BSC_CART_URL) + '" class="bsc-el-cart position-relative text-decoration-none d-inline-flex align-items-center gap-1" title="' + E(item.shopCartHint || '') + '"><i class="' + E(cicon) + ' bsc-el-cart-icon"></i>' + (ctitle ? '<span class="bsc-el-cart-title">' + E(ctitle) + '</span>' : '') + badge + '</a>');
}
function bscRenderTopbarZone(zoneEl, items, logoUrl, logoAltUrl, siteName) {
    if (!zoneEl) return;
    var html = '';
    (items || []).forEach(function (item) {
        html += bscRenderTopbarElement(item, logoUrl, logoAltUrl, siteName);
    });
    zoneEl.innerHTML = html;
    // محتوای برگه‌ی «الگوی دلخواه/محتوای کشویی» (پیش‌نمایش زنده)
    Array.prototype.forEach.call(zoneEl.querySelectorAll('[data-bsc-page]'), function (slot) {
        fetch(BSC_PAGE_URL + '/' + encodeURIComponent(slot.getAttribute('data-bsc-page')), { credentials: 'same-origin' }).then(function (r) { return r.text(); }).then(function (t) { slot.innerHTML = t; });
    });
}

/* نوارهای main/bottombar/foottop/footbtm: اگر هنگام بارگذاری خالی بودند، هنگام پیش‌نمایش ساخته می‌شوند */
function bscEnsureBarZone(prefix, zone) {
    var bar = document.querySelector('[data-bsc-bar="' + prefix + '"]');
    if (!bar) {
        bar = document.createElement('div'); bar.className = 'bsc-topbar bsc-bar bsc-bar-' + prefix; bar.setAttribute('data-bsc-bar', prefix);
        ['left', 'center', 'right'].forEach(function (z) { var d = document.createElement('div'); d.className = 'bsc-topbar-zone bsc-' + prefix + '-' + z; bar.appendChild(d); });
        var hdr = document.querySelector('.bsc-main-header'), ft = document.querySelector('footer.site-footer');
        if (prefix === 'main' && hdr) { hdr.insertBefore(bar, hdr.firstChild); }
        else if (prefix === 'mobilehdr' && hdr) { hdr.insertBefore(bar, hdr.firstChild); bar.classList.add('d-lg-none'); }
        else if (prefix === 'bottombar' && hdr) { hdr.parentNode.insertBefore(bar, hdr.nextSibling); }
        else if (prefix === 'foottop' && ft) { ft.parentNode.insertBefore(bar, ft); }
        else if (prefix === 'footbtm' && ft) { ft.parentNode.insertBefore(bar, ft.nextSibling); }
        else { document.body.appendChild(bar); }
    }
    return bar.querySelector('.bsc-' + prefix + '-' + zone);
}
function bscBarVisibility(prefix) {
    if (prefix === 'topbar') return;
    var bar = document.querySelector('[data-bsc-bar="' + prefix + '"]'); if (!bar) return;
    var any = false; bar.querySelectorAll('.bsc-topbar-zone').forEach(function (z) { if (z.children.length) any = true; });
    bar.style.display = any ? '' : 'none';
    if (prefix === 'main') { var nav = document.querySelector('.bsc-main-header nav.navbar'); if (nav) nav.style.display = any ? 'none' : ''; }
    if (prefix === 'mobilehdr') { var nav2 = document.querySelector('.bsc-main-header nav.navbar'); if (nav2) { nav2.classList.toggle('d-none', any); nav2.classList.toggle('d-lg-block', any); } }
}
/* آخرین دیتای زنده‌ی هر ناحیه — چون تغییر لوگو باید بلافاصله توی هر ۳
   ناحیه (نه فقط navbar-brand) هم منعکس بشه، بدون نیاز به یک پیام جدا
   از پنل برای هر ناحیه. */
var bscTopbarZoneData = { topbar_left: [], topbar_center: [], topbar_right: [] };
function bscRerenderTopbarZones() {
    bscRenderTopbarZone(document.querySelector('.bsc-topbar-left'), bscTopbarZoneData.topbar_left, BSC_LOGO_URL, BSC_LOGO_ALT_URL, BSC_SITE_NAME);
    bscRenderTopbarZone(document.querySelector('.bsc-topbar-center'), bscTopbarZoneData.topbar_center, BSC_LOGO_URL, BSC_LOGO_ALT_URL, BSC_SITE_NAME);
    bscRenderTopbarZone(document.querySelector('.bsc-topbar-right'), bscTopbarZoneData.topbar_right, BSC_LOGO_URL, BSC_LOGO_ALT_URL, BSC_SITE_NAME);
}
function bscEnsureLiveStyleTag(id, insertBeforeId) {
    var el = document.getElementById(id);
    if (el) return el;
    el = document.createElement('style');
    el.id = id;
    var before = insertBeforeId ? document.getElementById(insertBeforeId) : null;
    if (before) document.head.insertBefore(el, before); else document.head.appendChild(el);
    return el;
}

/* گوش‌دادن به پیام‌های پیش‌نمایش زنده‌ی پنل Customizer (postMessage) —
   بی‌خطر و بی‌اثر وقتی این صفحه داخل iframe پنل نیست (هیچ پیامی نمی‌رسه).
   فقط استایل زنده رو روی همین بارگذاری صفحه عوض می‌کنه — ذخیره‌ی واقعی
   جدا و فقط با دکمه‌ی «انتشار» پنل انجام می‌شه. ⚠️ کدهای JS دلخواه/
   قبل از بسته‌شدن head و body عمداً پیش‌نمایش زنده نمی‌گیرن — اجرای
   مکرر اسکریپت/تزریق HTML خام روی هر keystroke می‌تونه اثرات جانبی
   جمع‌شونده/غیرقابل‌برگشت داشته باشه (بر خلاف CSS که هر بار کامل
   جایگزین می‌شه، بی‌خطر). */
// ابزارهای سراسری «افزودن به سبد با ای‌جکس»: به‌روزرسانی شمارنده‌ی سبد هدر + پیام شناور (toast)
window.bsSetCartCount = function (n) {
    n = parseInt(n, 10) || 0;
    Array.prototype.forEach.call(document.querySelectorAll('[data-bs-cart-count]'), function (b) { b.textContent = n; b.style.display = n > 0 ? '' : 'none'; });
    Array.prototype.forEach.call(document.querySelectorAll('[data-bs-cart-count-text]'), function (b) { b.textContent = n; });
};
window.bsToast = function (text, ok, linkUrl, linkLabel) {
    var t = document.getElementById('bsToast');
    if (!t) {
        t = document.createElement('div'); t.id = 'bsToast';
        t.style.cssText = 'position:fixed;top:1rem;left:50%;transform:translateX(-50%);z-index:3000;max-width:92vw;';
        document.body.appendChild(t);
    }
    var d = document.createElement('div');
    d.className = 'alert alert-' + (ok ? 'success' : 'danger') + ' shadow d-flex align-items-center gap-3 py-2 mb-2';
    var s = document.createElement('span'); s.textContent = text; d.appendChild(s);
    if (linkUrl) { var a = document.createElement('a'); a.href = linkUrl; a.className = 'fw-semibold text-nowrap'; a.textContent = linkLabel || 'مشاهده سبد'; d.appendChild(a); }
    t.appendChild(d);
    setTimeout(function () { d.remove(); }, 4500);
};
window.addEventListener('message', function (event) {
    if (event.origin !== window.location.origin) return;
    var msg = event.data;
    if (!msg || msg.source !== 'pb-customizer') return;

    var root = document.documentElement;

    if (msg.field === 'primary_color') {
        root.style.setProperty('--bs-primary', msg.value);
        var m = /^#([0-9a-f]{2})([0-9a-f]{2})([0-9a-f]{2})$/i.exec(msg.value);
        if (m) root.style.setProperty('--bs-primary-rgb', parseInt(m[1],16)+','+parseInt(m[2],16)+','+parseInt(m[3],16));
    } else if (msg.field === 'secondary_color') {
        root.style.setProperty('--bs-secondary', msg.value);
        var m2 = /^#([0-9a-f]{2})([0-9a-f]{2})([0-9a-f]{2})$/i.exec(msg.value);
        if (m2) root.style.setProperty('--bs-secondary-rgb', parseInt(m2[1],16)+','+parseInt(m2[2],16)+','+parseInt(m2[3],16));
    } else if (msg.field === 'dark_mode') {
        root.setAttribute('data-bs-theme', msg.value ? 'dark' : 'light');
    } else if (msg.field === 'shop_popup') {
        // پاپ‌آپ‌های نمونه‌ی آرشیو برای دیدن اثر استایل در پنل (تعریف‌شده در shop/index.blade.php)
        if (window.bsShopPopupPreview) window.bsShopPopupPreview(msg.value.type);
    } else if (msg.field === 'shop_notice') {
        // «اطلاعیه فروشگاه» — پیش‌نمایش زنده (بدون ذخیره؛ بستنِ قبلی کاربر نادیده گرفته می‌شود)
        var nb = document.getElementById('bsShopNotice');
        if (nb) {
            var nt = String(msg.value.text || '').trim();
            var nEsc = document.createElement('div'); nEsc.textContent = nt;
            nb.querySelector('[data-bs-notice-text]').innerHTML = nEsc.innerHTML.replace(/\n/g, '<br>');
            nb.style.display = (msg.value.enabled && nt !== '') ? '' : 'none';
        }
    } else if (msg.field === 'shop_images') {
        // «فروشگاه ‹ تصاویر محصول» — آینه‌ی $bsThumbRatio/$bsThumbFit در همین لایوت
        var im = msg.value, rt = document.documentElement.style, cl = function (n) { n = parseInt(n, 10); return isNaN(n) ? 1 : Math.max(1, Math.min(20, n)); };
        rt.setProperty('--bs-thumb-ratio', im.mode === 'square' ? '1 / 1' : (im.mode === 'custom' ? cl(im.w) + ' / ' + cl(im.h) : 'auto'));
        rt.setProperty('--bs-thumb-fit', (im.mode === 'square' || im.mode === 'custom') ? 'cover' : 'contain');
    } else if (msg.field === 'shop_checkout') {
        // «فروشگاه ‹ تسویه‌حساب/سبد» — بدون ذخیره؛ آینه‌ی views تسویه‌حساب و سبد
        var ck = msg.value;
        var stw = document.getElementById('bsCheckoutSteps');
        if (stw && ck.steps) {
            stw.style.display = ck.steps === 'disabled' ? 'none' : '';
            Array.prototype.forEach.call(stw.querySelectorAll('[data-bs-steps]'), function (e) {
                if (e.getAttribute('data-bs-steps') === ck.steps) e.style.removeProperty('display'); else e.style.setProperty('display', 'none', 'important');
            });
        }
        // فیلدهای قابل‌تنظیم: تلفن / نام شرکت / ادامه‌ی آدرس (hidden|optional|required)
        var modeFields = [['bsFieldPhone', ck.phone], ['bsFieldCompany', ck.company], ['bsFieldAddress2', ck.address2]];
        modeFields.forEach(function (mf) {
            var fe = document.getElementById(mf[0]);
            if (!fe || !mf[1]) return;
            fe.style.display = mf[1] === 'hidden' ? 'none' : '';
            var fin = fe.querySelector('input'); if (fin) { fin.required = mf[1] === 'required'; fin.disabled = mf[1] === 'hidden'; }
            var fst = fe.querySelector('.bs-req-star'); if (fst) fst.style.display = (mf[1] === 'required' && ck.highlight) ? '' : 'none';
        });
        Array.prototype.forEach.call(document.querySelectorAll('.bs-req-star'), function (st) {
            if (st.closest('#bsFieldPhone, #bsFieldCompany, #bsFieldAddress2')) return;
            st.style.display = ck.highlight ? '' : 'none';
        });
        var tb = document.getElementById('bsTermsBlock'), pb2 = document.getElementById('bsPrivacyBlock');
        if (tb && ck.termsText !== undefined) {
            var tt = String(ck.termsText || '').trim(), lab = tb.querySelector('[data-bs-terms-label]');
            tb.style.display = tt ? '' : 'none';
            var chk = tb.querySelector('input'); if (chk) chk.required = !!tt;
            if (lab) {
                var esc = document.createElement('div'); esc.textContent = tt;
                var url = (ck.termsUrl !== undefined ? ck.termsUrl : tb.getAttribute('data-terms-url')) || '#';
                lab.innerHTML = esc.innerHTML.replace('[terms]', '<a href="' + url + '" target="_blank" rel="noopener" data-bs-terms-link>قوانین و مقررات</a>');
            }
        }
        // «سیاست حفظ حریم خصوصی صفحه»: عیناً همون الگوی بالا برای [terms] —
        // قبلاً این بلوک فقط متن خام می‌گذاشت، [privacy_policy] هیچ‌وقت به
        // لینک تبدیل نمی‌شد (باگ واقعی، ر.ک. CHANGELOG-ARCHIVE.md).
        if (pb2 && ck.privacyText !== undefined) {
            var pt = String(ck.privacyText || '').trim();
            pb2.style.display = pt ? '' : 'none';
            var pEsc = document.createElement('div'); pEsc.textContent = pt;
            var purl = (ck.privacyUrl !== undefined ? ck.privacyUrl : pb2.getAttribute('data-privacy-url')) || '#';
            pb2.innerHTML = pEsc.innerHTML.replace('[privacy_policy]', '<a href="' + purl + '" target="_blank" rel="noopener" data-bs-privacy-link>سیاست حفظ حریم خصوصی</a>');
        }
        Array.prototype.forEach.call(document.querySelectorAll('[data-bs-checkout-label]'), function (a) { a.textContent = ck.trCheckout || 'تسویه حساب'; });
        var cr = document.getElementById('bsCartRelated'); if (cr) cr.style.display = ck.cartRelated ? '' : 'none';
        Array.prototype.forEach.call(document.querySelectorAll('[data-bs-order-number-wrap]'), function (w) { w.style.display = ck.orderNumber ? '' : 'none'; });
    } else if (msg.field === 'shop_single') {
        // «فروشگاه ‹ تنظیمات برای هر نوشته» — بدون ذخیره، فقط شبیه‌سازی روی DOM (آینه‌ی show.blade.php)
        var sv = msg.value, gal = document.getElementById('bsSingleGallery');
        if (gal && sv.layout) gal.classList.toggle('order-lg-last', sv.layout === 'default');
        var stt = document.getElementById('bsSingleTitle');
        var wantTag = ['h1', 'h2', 'h3', 'h4'].indexOf(sv.titleTag) !== -1 ? sv.titleTag : 'h1';
        if (stt && stt.tagName.toLowerCase() !== wantTag) {
            var ntt = document.createElement(wantTag);
            ntt.id = stt.id; ntt.className = stt.className; ntt.innerHTML = stt.innerHTML;
            stt.parentNode.replaceChild(ntt, stt);
        }
        var rel = document.getElementById('bsSingleRelated'), rg = document.getElementById('bsSingleRelGrid');
        if (rel && sv.relCols) {
            rel.style.display = sv.relCols === 'disabled' ? 'none' : '';
            if (rg && sv.relCols !== 'disabled') rg.style.setProperty('--bs-rel-cols', String(sv.relCols).replace('col-', ''));
        }
        var sbar = document.getElementById('bsStickyBar');
        if (sbar) sbar.style.display = sv.sticky ? '' : 'none';
        if (sv.sidebar) {
            // آینه‌ی $bsSb* در show.blade.php
            var sb = sv.sidebar, has = ['none', 'full-width', 'centered'].indexOf(sb) === -1, nar = /narrow$/.test(sb), lf = sb === 'left' || sb === 'left-narrow';
            var sm2 = document.getElementById('bsSingleMain'), sa = document.getElementById('bsSingleSidebar'), sc = document.getElementById('bsSingleContainer');
            if (sm2) sm2.className = has ? (nar ? 'col-lg-10' : 'col-lg-9') : 'col-12';
            if (sa) sa.className = (nar ? 'col-lg-2' : 'col-lg-3') + (!lf ? ' order-lg-first' : '') + (has ? '' : ' d-none');
            if (sc) { sc.className = sb === 'full-width' ? 'container-fluid px-4 py-4' : 'container py-4'; sc.style.maxWidth = sb === 'centered' ? '960px' : ''; }
        }
        if (sv.more) {
            // آینه‌ی ویژگی‌های گالری/سبد/بلوک‌های محتوایی در show.blade.php
            var sm = sv.more, dis = sm.disabledFeatures || [];
            var pg = document.getElementById('productGallery'), sg = document.getElementById('bsSingleGallery');
            if (pg) { pg.setAttribute('data-zoom', dis.indexOf('hover-zoom') === -1 ? '1' : '0'); pg.setAttribute('data-lightbox', dis.indexOf('lightbox') === -1 ? '1' : '0'); }
            if (sg) sg.setAttribute('data-feat-slider', dis.indexOf('slider') === -1 ? '1' : '0');
            var cf = document.getElementById('bsSingleCartForm');
            if (cf) {
                cf.setAttribute('data-ajax', sm.ajaxAdd ? '1' : '0');
                cf.classList.toggle('d-flex', !!sm.flexAdd); cf.classList.toggle('align-items-center', !!sm.flexAdd); cf.classList.toggle('gap-2', !!sm.flexAdd); cf.classList.toggle('flex-wrap', !!sm.flexAdd);
                var qi = cf.querySelector('[name=quantity]'), qb = cf.querySelector('button[type=submit]');
                if (qi) qi.classList.toggle('mb-2', !sm.flexAdd);
                if (qb) { qb.classList.toggle('flex-grow-1', !!sm.flexAdd); qb.classList.toggle('w-100', !sm.flexAdd); }
            }
            var ga = document.getElementById('bsGenericAfterMeta');
            if (ga) { ga.innerHTML = sm.genericHtml || ''; ga.style.display = (sm.genericHtml || '').trim() ? '' : 'none'; }
            var tb = document.getElementById('bsTrustBadges');
            if (tb) {
                var tt = tb.querySelector('[data-bs-trust-title]'), ti = tb.querySelector('[data-bs-trust-image]');
                tt.textContent = sm.trustTitle || ''; tt.style.display = sm.trustTitle ? '' : 'none';
                if (sm.trustImage) ti.src = sm.trustImage; ti.style.display = sm.trustImage ? '' : 'none';
                tb.style.display = (sm.trustTitle || sm.trustImage) ? '' : 'none';
            }
            var pb = document.getElementById('bsPhoneBox');
            if (pb) pb.style.display = (sm.phoneBox && pb.querySelector('strong').textContent.trim()) ? '' : 'none';
            var lvEl = document.getElementById('bsLiveVisitors');
            if (lvEl && sm.liveVisitors) {
                // «بینندگان زنده» — پیش‌نمایش: تغییر حالت و رندر/ضربان مجدد (اعداد از سرور)
                lvEl.setAttribute('data-mode', sm.liveVisitors);
                if (window.bsLiveRefresh) window.bsLiveRefresh();
            }
            if (sm.priced !== undefined) {
                // «محصول قیمتی یا عددی؟»: قیمت صفر ← پیام استعلام + سبد غیرفعال (فقط محصولاتی که قیمت صفر دارند اثر می‌گیرند)
                Array.prototype.forEach.call(document.querySelectorAll('[data-bs-price-ask]'), function (e) { e.style.display = sm.priced ? 'none' : ''; });
                Array.prototype.forEach.call(document.querySelectorAll('[data-bs-price-row]'), function (e) {
                    var ask = e.parentNode.querySelector('[data-bs-price-ask]');
                    if (ask) { if (sm.priced) e.style.removeProperty('display'); else e.style.setProperty('display', 'none', 'important'); }
                });
                Array.prototype.forEach.call(document.querySelectorAll('[data-bs-cart-btn]'), function (b) { b.disabled = b.getAttribute('data-instock') !== '1' || (b.getAttribute('data-zero') === '1' && !sm.priced); });
            }
            var rv = document.getElementById('bsRecentlyViewed');
            if (rv) rv.style.display = sm.recent ? '' : 'none';
        }
        if (sv.countdownTitle !== undefined) {
            // «شمارش معکوس» — پیش‌نمایش: عنوان؛ اگر حراج فعالی نیست یک نمونه‌ی ۲۴ ساعته نشان داده می‌شود
            var cdEl = document.getElementById('bsCountdown');
            if (cdEl) {
                var cdT = cdEl.querySelector('[data-bs-countdown-title]'); if (cdT) cdT.textContent = String(sv.countdownTitle || '').trim() || 'پایان حراج تا';
                if (!cdEl.getAttribute('data-end')) { cdEl.setAttribute('data-end', String(Date.now() + 86400000)); cdEl.setAttribute('data-sample', '1'); }
                if (cdEl.getAttribute('data-sample') === '1' || cdEl.style.display !== 'none') { cdEl.style.display = ''; if (window.bsCountdownTick) window.bsCountdownTick(); }
            }
        }
        if (sv.tabs) {
            // زبانه‌های محصول (آینه‌ی show.blade.php): چیدمان، چسبان، ارسال و بازگشت (فعال/عنوان/محتوا)
            var tw = document.getElementById('bsTabsWrap'), tn = document.getElementById('bsTabsNav');
            if (tw) tw.classList.toggle('bs-tabs-vertical', sv.tabs.layout === 'vertical');
            if (tw && sv.tabs.icons !== undefined) tw.setAttribute('data-tab-icons', sv.tabs.icons ? '1' : '0');
            if (tn) {
                tn.classList.toggle('justify-content-center', sv.tabs.layout === 'centered');
                tn.classList.toggle('bs-tabs-sticky', !!sv.tabs.sticky);
            }
            var shipLi = document.querySelector('[data-bs-tabitem="shipping"]');
            var shipHas = (sv.tabs.shipContent || '').trim() !== '';
            if (shipLi) shipLi.style.display = (sv.tabs.shipOn && shipHas) ? '' : 'none';
            var shipT = document.querySelector('[data-bs-tab-title]');
            if (shipT && sv.tabs.shipTitle) shipT.textContent = sv.tabs.shipTitle;
            var shipC = document.querySelector('[data-bs-tab-content]');
            if (shipC) shipC.innerHTML = sv.tabs.shipContent || '';
            // «زبانه برند» — فقط اگر محصول واقعاً برند دارد (پنل نمی‌تواند برند بسازد)
            var brLi = document.querySelector('[data-bs-tabitem="brand"]'), brPane = document.getElementById('bsTabBrand');
            if (brLi) brLi.style.display = (sv.tabs.brandOn && brPane && brPane.children.length) ? '' : 'none';
            // «راهنمای اندازه» (متن/HTML)
            var sizeLi = document.querySelector('[data-bs-tabitem="size"]');
            if (sizeLi) sizeLi.style.display = (sv.tabs.sizeOn && sv.tabs.sizeContent !== 'disabled' && String(sv.tabs.sizeHtml || '').trim() !== '') ? '' : 'none';
            var sizeT = document.querySelector('[data-bs-size-title]'); if (sizeT && sv.tabs.sizeTitle) sizeT.textContent = sv.tabs.sizeTitle;
            var sizeC = document.querySelector('[data-bs-size-content]'); if (sizeC) sizeC.innerHTML = sv.tabs.sizeHtml || '';
            // «سوالات متداول» (آکاردئون از لیست پرسش/پاسخ)
            var faqLi = document.querySelector('[data-bs-tabitem="faq"]'), faqList = document.querySelector('[data-bs-faq-list]');
            var faqItems = (sv.tabs.faqItems || []).filter(function (i) { return i && String(i.q || '').trim() !== ''; });
            var faqQ = sv.tabs.faqContent === 'questions';
            if (faqLi) faqLi.style.display = (sv.tabs.faqOn && sv.tabs.faqContent !== 'disabled' && (faqQ || faqItems.length)) ? '' : 'none';
            var faqCust = document.querySelector('[data-bs-faq-customer]'); if (faqCust) faqCust.style.display = faqQ ? '' : 'none';
            if (faqList) faqList.style.display = faqQ ? 'none' : '';
            var faqT = document.querySelector('[data-bs-faq-title]'); if (faqT && sv.tabs.faqTitle) faqT.textContent = sv.tabs.faqTitle;
            if (faqList) {
                faqList.innerHTML = '';
                faqItems.forEach(function (it, n) {
                    var w = document.createElement('div'); w.className = 'accordion-item';
                    var h = document.createElement('h3'); h.className = 'accordion-header';
                    var b = document.createElement('button'); b.type = 'button'; b.className = 'accordion-button collapsed'; b.setAttribute('data-bs-toggle', 'collapse'); b.setAttribute('data-bs-target', '#bsFaq' + n); b.textContent = it.q; h.appendChild(b);
                    var c = document.createElement('div'); c.id = 'bsFaq' + n; c.className = 'accordion-collapse collapse'; c.setAttribute('data-bs-parent', '#bsFaqAccordion');
                    var bd = document.createElement('div'); bd.className = 'accordion-body'; bd.textContent = it.a || ''; bd.style.whiteSpace = 'pre-line'; c.appendChild(bd);
                    w.appendChild(h); w.appendChild(c); faqList.appendChild(w);
                });
            }
        }
    } else if (msg.field === 'shop_archive') {
        // «فروشگاه ‹ تنظیمات بایگانی» — بدون ذخیره، فقط شبیه‌سازی روی DOM
        var sg = document.getElementById('bsShopGrid');
        if (sg) {
            if (msg.value.columns) sg.style.setProperty('--bs-shop-cols', msg.value.columns);
            var pp = parseInt(msg.value.perPage, 10);
            Array.prototype.forEach.call(sg.children, function (it, i) {
                it.style.display = (pp > 0 && i >= pp) ? 'none' : '';
            });
        }
        if (msg.value.sidebar) {
            // آینه‌ی JS منطق $bsSb* در shop/index.blade.php
            var sb = msg.value.sidebar;
            var has = ['none', 'full-width', 'centered'].indexOf(sb) === -1;
            var both = sb === 'both';
            var narrow = /narrow$/.test(sb);
            var left = sb === 'left' || sb === 'left-narrow';
            var elM = document.getElementById('bsSbMain'), elP = document.getElementById('bsSbProducts');
            var elC = document.getElementById('bsSbCats'), elCi = document.getElementById('bsSbCatsInMain');
            var elCt = document.getElementById('bsShopContainer');
            if (elM) elM.className = (narrow ? 'col-lg-2' : 'col-lg-3') + (left ? ' order-lg-last' : '') + (has ? '' : ' d-none');
            if (elP) elP.className = both ? 'col-lg-6' : (has ? (narrow ? 'col-lg-10' : 'col-lg-9') : 'col-12');
            if (elC) elC.className = 'col-lg-3 order-lg-last' + (both ? '' : ' d-none');
            if (elCi) elCi.className = both ? 'd-none' : '';
            if (elCt) {
                elCt.className = sb === 'full-width' ? 'container-fluid px-4 py-4' : 'container py-4';
                elCt.style.maxWidth = sb === 'centered' ? '960px' : '';
            }
        }
        if (msg.value.saleBadge !== undefined || msg.value.newBadgeEnabled !== undefined) {
            // بج‌های حراج/جدید — آینه‌ی $bsSaleBadgeText و شرط بج «جدید» در shop/index.blade.php
            var saleMode = msg.value.saleBadge;
            Array.prototype.forEach.call(document.querySelectorAll('[data-bs-sale-badge]'), function (b) {
                var pct = b.getAttribute('data-bs-sale-badge');
                b.textContent = saleMode === 'percent' ? pct + '%' : (saleMode === 'text-percent' ? 'حراج ' + pct + '%' : pct + '%-');
            });
            var nDays = parseInt(msg.value.newBadgeDays, 10) || 14;
            Array.prototype.forEach.call(document.querySelectorAll('[data-bs-new-badge]'), function (b) {
                var on = !!msg.value.newBadgeEnabled && parseInt(b.getAttribute('data-bs-new-badge'), 10) <= nDays;
                b.style.display = on ? '' : 'none';
            });
        }
        if (msg.value.priced !== undefined) {
            Array.prototype.forEach.call(document.querySelectorAll('[data-bs-price-ask]'), function (e) { e.style.display = msg.value.priced ? 'none' : ''; });
            Array.prototype.forEach.call(document.querySelectorAll('[data-bs-price-row]'), function (e) {
                if (!e.parentNode.querySelector('[data-bs-price-ask]')) return;
                if (msg.value.priced) e.style.removeProperty('display'); else e.style.setProperty('display', 'none', 'important');
            });
            Array.prototype.forEach.call(document.querySelectorAll('[data-bs-buy="cart"]'), function (b) { b.disabled = b.getAttribute('data-zero') === '1' && !msg.value.priced; });
        }
        if (msg.value.cardOpts) {
            // آینه‌ی $bsShortTitle/$bsShortDesc/$bsSubtitle/$bsMobileTwoCol در shop/index.blade.php
            var co = msg.value.cardOpts, cg = document.getElementById('bsShopGrid');
            if (cg) cg.setAttribute('data-mobile-cols', co.mobileTwoCol ? '2' : '1');
            Array.prototype.forEach.call(document.querySelectorAll('[data-bs-card-title]'), function (t) { t.classList.toggle('text-truncate', !!co.shortTitle); });
            Array.prototype.forEach.call(document.querySelectorAll('[data-bs-short-desc]'), function (d) { d.style.display = co.shortDesc ? '' : 'none'; });
            Array.prototype.forEach.call(document.querySelectorAll('[data-bs-subtitle]'), function (d) { var t = co.subtitle === 'brand' ? d.getAttribute('data-brand') : (co.subtitle === 'category' ? d.getAttribute('data-cat') : ''); d.textContent = t || ''; d.style.display = t ? '' : 'none'; });
        }
        if (msg.value.cardIcons) {
            // آینه‌ی آیکون‌ها/بج ناموجود/دکمه‌ی سبد در shop/index.blade.php
            var ci = msg.value.cardIcons, cig = document.getElementById('bsShopGrid');
            if (cig) cig.setAttribute('data-icons-centered', ci.centered ? '1' : '0');
            ['wishlist', 'compare', 'quickview'].forEach(function (k) {
                Array.prototype.forEach.call(document.querySelectorAll('[data-bs-icon="' + k + '"]'), function (e) { e.style.display = ci[k] ? '' : 'none'; });
            });
            Array.prototype.forEach.call(document.querySelectorAll('[data-bs-soldout-badge]'), function (e) { e.style.display = ci.soldOutBadge ? '' : 'none'; if (ci.trSoldOut) e.textContent = ci.trSoldOut; });
            Array.prototype.forEach.call(document.querySelectorAll('[data-bs-buy="soldout"]'), function (e) { if (ci.trSoldOut) e.textContent = ci.trSoldOut; });
            Array.prototype.forEach.call(document.querySelectorAll('[data-bs-quick-label]'), function (e) { if (ci.trQuick) e.title = ci.trQuick; });
            Array.prototype.forEach.call(document.querySelectorAll('[data-bs-buy="soldout"]'), function (e) { e.style.display = ci.hideSoldOutBuy ? 'none' : ''; });
            Array.prototype.forEach.call(document.querySelectorAll('[data-bs-buy-label]'), function (e) { e.textContent = ci.addToCartTitle || 'افزودن به سبد'; });
        }
        if (msg.value.catalog) {
            // «کاتالوگ محصول»: نمای کارت دسته‌ها/محصولات + مرتب‌سازی (آینه‌ی سمت کلاینت روی همین صفحه؛ صفحه‌بندی‌شده‌ها را نمی‌بیند)
            var cg = msg.value.catalog, cards = document.getElementById('bsCatCards'), pw = document.getElementById('bsProductsWrap');
            var isCat = !!document.querySelector('[data-bs-is-category]');
            var mode = isCat ? cg.categoryView : cg.shopView;
            var hasCards = cards && cards.children.length > 0;
            var showCards = hasCards && mode !== 'products', showProducts = !showCards || String(mode).indexOf('products') === 0;
            if (cards) cards.style.display = showCards ? '' : 'none';
            if (pw) pw.style.display = showProducts ? '' : 'none';
            var gridEl = document.getElementById('bsShopGrid'), sortKey = cg.defaultSort || 'default';
            var selEl = document.getElementById('bsSortSelect');
            if (gridEl && !new URLSearchParams(location.search).get('sort')) {
                var items = Array.prototype.slice.call(gridEl.children), n = function (el, k) { return parseFloat(el.getAttribute('data-p-' + k)) || 0; };
                var cmp = {
                    'price-asc': function (a, b) { return n(a, 'price') - n(b, 'price'); },
                    'price-desc': function (a, b) { return n(b, 'price') - n(a, 'price'); },
                    'date-asc': function (a, b) { return n(a, 'date') - n(b, 'date'); },
                    'discount-desc': function (a, b) { return n(b, 'discount') - n(a, 'discount'); },
                    'discount-asc': function (a, b) { return n(a, 'discount') - n(b, 'discount'); },
                    'title-asc': function (a, b) { return String(a.getAttribute('data-p-title')).localeCompare(String(b.getAttribute('data-p-title')), 'fa'); },
                    'title-desc': function (a, b) { return String(b.getAttribute('data-p-title')).localeCompare(String(a.getAttribute('data-p-title')), 'fa'); },
                    'popular': function (a, b) { return (n(b, 'featured') - n(a, 'featured')) || (n(b, 'id') - n(a, 'id')); },
                    'featured': function (a, b) { return (n(b, 'featured') - n(a, 'featured')) || (n(b, 'date') - n(a, 'date')); }
                }[sortKey] || function (a, b) { return n(b, 'date') - n(a, 'date'); };
                items.sort(cmp).forEach(function (el) { gridEl.appendChild(el); });
                if (selEl) selEl.value = (sortKey === 'default') ? 'date-desc' : sortKey;
            }
        }
        if (msg.value.more) {
            // آینه‌ی ابزارک‌ها/شبکه‌لیست/ارسال رایگان/متحرک فروش/توضیحات دسته در shop/index.blade.php
            var mo = msg.value.more;
            if (window.bsApplyWidgetToggle) window.bsApplyWidgetToggle(mo.widgetToggle);
            var vt = document.getElementById('bsViewToggle');
            if (vt) {
                vt.style.display = mo.gridToggle ? '' : 'none';
                if (!mo.gridToggle) {
                    var gg = document.getElementById('bsShopGrid'); if (gg) gg.setAttribute('data-view', 'grid');
                    Array.prototype.forEach.call(vt.querySelectorAll('[data-bs-view]'), function (x) { x.classList.toggle('active', x.getAttribute('data-bs-view') === 'grid'); });
                }
            }
            var fsb = document.getElementById('bsFreeShipBar');
            if (fsb) {
                var hasMin = fsb.querySelector('strong') && fsb.querySelector('strong').textContent.trim() !== '0';
                fsb.style.display = (mo.freeShipOn && hasMin) ? '' : 'none';
                var fst = fsb.querySelector('[data-bs-freeship-title]'); if (fst && mo.freeShipTitle) fst.textContent = mo.freeShipTitle;
            }
            var sa = document.getElementById('bsSaleAnim');
            if (sa) { sa.textContent = mo.saleAnimText || ''; sa.style.display = (mo.saleAnimOn && (mo.saleAnimText || '').trim() !== '') ? '' : 'none'; }
            var dt = document.getElementById('bsCatDescTop'), db = document.getElementById('bsCatDescBottom');
            if (dt && db) {
                var has = dt.textContent.trim() !== '' || db.textContent.trim() !== '';
                var txt = dt.textContent.trim() || db.textContent.trim();
                dt.textContent = txt; db.textContent = txt;
                dt.style.display = (has && !mo.descBelow) ? '' : 'none';
                db.style.display = (has && mo.descBelow) ? '' : 'none';
            }
            var ppWrap = document.getElementById('bsPerPageWrap');
            if (ppWrap) ppWrap.style.display = mo.accordionDropdown ? '' : 'none';
        }
        if (msg.value.imageHover) {
            var hg = document.getElementById('bsShopGrid');
            if (hg) hg.setAttribute('data-hover', msg.value.imageHover);
        }
        if (msg.value.categoryBar) {
            var cbWrap = document.getElementById('bsCatBar');
            if (cbWrap) {
                cbWrap.style.display = msg.value.categoryBar === 'disabled' ? 'none' : '';
                Array.prototype.forEach.call(cbWrap.querySelectorAll('[data-catbar]'), function (v) {
                    if (v.getAttribute('data-catbar') === msg.value.categoryBar) v.style.removeProperty('display');
                    else v.style.setProperty('display', 'none', 'important');
                });
            }
        }
        var bc = document.getElementById('bsShopBreadcrumb');
        // محتوای سفارشی «نوع عنوان» (تصویر/کد کوتاه/برگه) — آینه‌ی $bsShopTitleCustom
        var tBlock = document.getElementById('bsShopTitleBlock');
        var customHtml = '';
        if (msg.value.titleType === 'custom-image' && msg.value.titleImage) {
            customHtml = '<img src="' + String(msg.value.titleImage).replace(/"/g, '&quot;') + '" alt="" class="img-fluid w-100 rounded">';
        } else if (msg.value.titleType === 'custom-shortcode' && msg.value.titleShortcode) {
            customHtml = msg.value.titleShortcode;
        }
        var applyCustom = function (html) {
            if (!tBlock) return;
            tBlock.innerHTML = html;
            tBlock.style.display = html ? '' : 'none';
            if (bc) bc.style.display = (html || msg.value.titleType === 'disabled') ? 'none' : '';
            var st2 = document.getElementById('bsShopTitle');
            if (st2) st2.style.display = (html || msg.value.titleType === 'disabled' || msg.value.titleTag === 'disabled') ? 'none' : '';
        };
        if (msg.value.titleType === 'custom-page-content' && msg.value.titlePage) {
            fetch('?bs_preview_title_page=' + encodeURIComponent(msg.value.titlePage), { credentials: 'same-origin' })
                .then(function (r) { return r.text(); })
                .then(function (t) {
                    var d = new DOMParser().parseFromString(t, 'text/html');
                    var b = d.getElementById('bsShopTitleBlock');
                    applyCustom(b ? b.innerHTML.trim() : '');
                });
        } else {
            applyCustom(customHtml);
        }
        var titleOff = msg.value.titleType === 'disabled' || customHtml !== '' || msg.value.titleType === 'custom-page-content' && !!msg.value.titlePage;
        if (bc && msg.value.titleType !== undefined) bc.style.display = titleOff ? 'none' : '';
        var st = document.getElementById('bsShopTitle');
        if (st && (msg.value.titleTag || titleOff)) {
            if (titleOff || msg.value.titleTag === 'disabled') {
                st.style.display = 'none';
            } else {
                st.style.display = '';
                if (st.tagName.toLowerCase() !== msg.value.titleTag && st.className.indexOf('d-none') === -1) {
                    var nt = document.createElement(msg.value.titleTag);
                    nt.id = st.id; nt.className = st.className; nt.innerHTML = st.innerHTML;
                    st.parentNode.replaceChild(nt, st);
                }
            }
        }
    } else if (msg.field === 'blog_archive') {
        // «وبلاگ ‹ تنظیمات بایگانی» — آینه‌ی JS منطق posts/index.blade.php (بدون ذخیره)
        var bv = msg.value;
        var bBc = document.getElementById('bsBlogBreadcrumb'), bTt = document.getElementById('bsBlogTitle');
        var bBlock = document.getElementById('bsBlogTitleBlock');
        var bCustom = '';
        if (bv.titleType === 'custom-image' && bv.titleImage) {
            bCustom = '<img src="' + String(bv.titleImage).replace(/"/g, '&quot;') + '" alt="" class="img-fluid w-100 rounded">';
        } else if (bv.titleType === 'custom-shortcode' && bv.titleShortcode) {
            bCustom = bv.titleShortcode;
        }
        var bApplyTitle = function (html) {
            var off = bv.titleType === 'disabled' || html !== '';
            if (bBlock) { bBlock.innerHTML = html; bBlock.style.display = html ? '' : 'none'; }
            if (bBc) bBc.style.display = off ? 'none' : '';
            if (bTt) bTt.style.display = off ? 'none' : '';
        };
        if (bv.titleType === 'custom-page-content' && bv.titlePage) {
            fetch('?bs_preview_title_page=' + encodeURIComponent(bv.titlePage), { credentials: 'same-origin' })
                .then(function (r) { return r.text(); })
                .then(function (t) {
                    var d = new DOMParser().parseFromString(t, 'text/html');
                    var b = d.getElementById('bsBlogTitleBlock');
                    bApplyTitle(b ? b.innerHTML.trim() : '');
                });
        } else {
            bApplyTitle(bCustom);
        }
        var bCt = document.getElementById('bsBlogContainer');
        if (bCt && bv.sidebar) {
            bCt.className = (bv.sidebar === 'full-width' ? 'container-fluid px-4 py-4' : 'container py-4') + ' bs-blog-container';
            bscApplyBlogSidebar(bv.sidebar);
            bCt.style.maxWidth = bv.sidebar === 'centered' ? '960px' : '';
        }
        var bGrid = document.getElementById('bsBlogGrid');
        var bPer = parseInt(bv.perPage, 10);
        if (bGrid && bPer > 0) {
            Array.prototype.forEach.call(bGrid.children, function (it, i) { it.style.display = i >= bPer ? 'none' : ''; });
        }
        Array.prototype.forEach.call(document.querySelectorAll('.bs-blog-placeholder'), function (e) { e.style.display = bv.placeholder ? '' : 'none'; });
        var bLen = Math.max(0, parseInt(bv.excerptLen, 10) || 0);
        Array.prototype.forEach.call(document.querySelectorAll('[data-bs-blog-excerpt]'), function (p) {
            var full = p.getAttribute('data-full') || '', txt;
            if (bv.excerptBy === 'chars') txt = full.length > bLen ? full.slice(0, Math.max(0, bLen - 3)).replace(/\s+$/, '') + '...' : full;
            else { var w = full.split(/\s+/).filter(Boolean); txt = w.length > bLen ? w.slice(0, bLen).join(' ') + '...' : full; }
            p.textContent = txt;
            p.style.display = (bLen === 0 || txt === '') ? 'none' : '';
        });
        Array.prototype.forEach.call(document.querySelectorAll('[data-bs-blog-readmore]'), function (e) { e.textContent = (bv.readmoreText || '').trim() || 'ادامه مطلب'; });
        Array.prototype.forEach.call(document.querySelectorAll('[data-bs-blog-readmore-icon]'), function (e) { e.className = (bv.readmoreIcon || 'fa-solid fa-arrow-left') + ' ms-1 bs-blog-readmore-icon'; });
        Array.prototype.forEach.call(document.querySelectorAll('[data-bs-blog-hover-icon]'), function (e) { e.className = bv.hoverIcon || 'fa-solid fa-link'; });
    } else if (msg.field === 'blog_single') {
        // «وبلاگ ‹ تنظیمات برای هر نوشته» — آینه‌ی JS منطق posts/show.blade.php (بدون ذخیره)
        var sv = msg.value, feats = sv.features || [];
        Array.prototype.forEach.call(document.querySelectorAll('[data-bs-sg]'), function (e) {
            if (feats.indexOf(e.getAttribute('data-bs-sg')) === -1) e.style.setProperty('display', 'none', 'important'); else e.style.removeProperty('display');
        });
        var sCt = document.getElementById('bsBlogSingle');
        if (sCt && sv.sidebar) {
            sCt.className = (sv.sidebar === 'full-width' ? 'container-fluid px-4 py-4' : 'container py-4') + ' bs-blog-single';
            bscApplyBlogSidebar(sv.sidebar);
            sCt.style.maxWidth = sv.sidebar === 'full-width' ? '' : '900px';
        }
        var sRel = document.getElementById('bsSgRelated');
        if (sRel) sRel.style.display = sv.relCols === 'none' ? 'none' : '';
        var relCls = { '2': 'col-md-6', '3': 'col-md-4', '4': 'col-md-3' }[sv.relCols] || 'col-md-4';
        Array.prototype.forEach.call(document.querySelectorAll('[data-bs-sg-relcol]'), function (e) { e.className = relCls; });
        var sRt = document.getElementById('bsSgRelatedTitle');
        if (sRt) sRt.textContent = (sv.relTitle || '').trim() || 'نوشته های مرتبط';
    } else if (msg.field === 'blog_search') {
        // «وبلاگ ‹ صفحه جستجو» — آینه‌ی JS منطق search/index.blade.php (بدون ذخیره)
        var srCt = document.getElementById('bsBlogSearch'), srPf = document.getElementById('bsBlogSearchPrefix');
        if (srCt && msg.value.sidebar) {
            srCt.className = msg.value.sidebar === 'full-width' ? 'container-fluid px-4 py-4' : 'container py-4';
            srCt.style.maxWidth = (msg.value.sidebar === 'full-width' || /^(right|left|both)/.test(msg.value.sidebar)) ? '' : '800px';
            bscApplyBlogSidebar(msg.value.sidebar);
        }
        if (srPf) srPf.textContent = (msg.value.prefix || '').trim() || 'نتایج جستجو برای';
    } else if (msg.field === 'custom_css') {
        // یک <style> جدا و مستقل از #bsc-custom-css (که مقدار واقعاً
        // ذخیره‌شده رو داره) — تا پیش‌نمایش زنده هیچ‌وقت اون تگ اصلی رو
        // دستکاری نکنه؛ چون این تگ همیشه بعدش توی <head> میاد، همیشه
        // اولویت بالاتری داره و پیش‌نمایش واقعاً «آخرین حرف» رو می‌زنه.
        bscEnsureLiveStyleTag('pbc-custom-css-live', null).textContent = msg.value || '';
    } else if (msg.field === 'custom_codes_css') {
        // باید قبل از liveCss (پیش‌نمایش CSS اضافی) بیاد، طبق همون
        // اولویت واقعیِ bsc-custom-codes-css/bsc-custom-css روی سایت
        // منتشرشده.
        bscEnsureLiveStyleTag('pbc-custom-codes-css-live', 'pbc-custom-css-live').textContent = msg.value || '';
    } else if (msg.field === 'project_archive') {
        var pj = msg.value || {}, pc = document.getElementById('bsProjContainer');
        var off = pj.titleType === 'disabled';
        var pb = document.getElementById('bsProjBreadcrumb'), pt = document.getElementById('bsProjTitle');
        if (pb) pb.style.display = off ? 'none' : ''; if (pt) pt.style.display = off ? 'none' : '';
        if (pc && pj.sidebar) { pc.className = (pj.sidebar === 'full-width' ? 'container-fluid px-4 py-4' : 'container py-4') + ' bs-proj-container'; pc.style.maxWidth = pj.sidebar === 'centered' ? '960px' : ''; bscApplyBlogSidebar(pj.sidebar); }
        var pg = document.getElementById('bsProjGrid'), pper = parseInt(pj.perPage, 10);
        if (pg && pper > 0) Array.prototype.forEach.call(pg.children, function (it, i) { it.style.display = i >= pper ? 'none' : ''; });
        Array.prototype.forEach.call(document.querySelectorAll('.bs-proj-placeholder'), function (e) { e.style.display = pj.placeholder ? '' : 'none'; });
        var plen = Math.max(0, parseInt(pj.excerptLen, 10) || 0);
        Array.prototype.forEach.call(document.querySelectorAll('[data-bs-proj-excerpt]'), function (p) {
            var full = p.getAttribute('data-full') || '', txt;
            if (pj.excerptBy === 'chars') txt = full.length > plen ? full.slice(0, Math.max(0, plen - 3)).replace(/\s+$/, '') + '...' : full;
            else { var ws = full.split(/\s+/).filter(Boolean); txt = ws.length > plen ? ws.slice(0, plen).join(' ') + '...' : full; }
            p.textContent = txt; p.style.display = (plen === 0 || txt === '') ? 'none' : '';
        });
        Array.prototype.forEach.call(document.querySelectorAll('[data-bs-proj-readmore]'), function (e) { e.textContent = (pj.readmoreText || '').trim() || 'اطلاعات بیشتر'; });
        Array.prototype.forEach.call(document.querySelectorAll('[data-bs-proj-readmore-icon]'), function (e) { e.className = (pj.readmoreIcon || 'fa-solid fa-arrow-left') + ' ms-1 bs-proj-readmore-icon'; });
        Array.prototype.forEach.call(document.querySelectorAll('[data-bs-proj-hover-icon]'), function (e) { e.className = (pj.hoverIcon || 'fa-solid fa-link') + ' bs-proj-icon'; });
    } else if (msg.field === 'project_single') {
        var ps = msg.value || {}, psc = document.getElementById('bsProjSingle');
        if (psc && ps.sidebar) { psc.className = (ps.sidebar === 'full-width' ? 'container-fluid px-4 py-4' : 'container py-4') + ' bs-proj-single'; bscApplyBlogSidebar(ps.sidebar); }
        Array.prototype.forEach.call(document.querySelectorAll('[data-bs-ps]'), function (e) { if ((ps.features || []).indexOf(e.getAttribute('data-bs-ps')) === -1) e.style.setProperty('display', 'none', 'important'); else e.style.removeProperty('display'); });
        var prel = document.getElementById('bsPsRelated'); if (prel) prel.style.display = ps.relatedColumns === 'none' ? 'none' : '';
        var rcls = { '2': 'col-md-6', '3': 'col-md-4', '4': 'col-md-3' }[ps.relatedColumns] || 'col-md-4';
        Array.prototype.forEach.call(document.querySelectorAll('[data-bs-ps-relcol]'), function (c) { c.className = rcls; });
        var prt = document.getElementById('bsPsRelatedTitle'); if (prt) prt.textContent = (ps.relatedTitle || '').trim() || 'پروژه های مرتبط';
    } else if (msg.field === 'site_identity') {
        var siv = msg.value || {}, oldName = BSC_SITE_NAME;
        // 🐛 رفع شد: قبلاً وقتی «عنوان سایت» توی پنل خالی می‌شد، به
        // oldName (آخرین نام نمایش‌داده‌شده) برمی‌گشت، نه به fallback واقعیِ
        // سمت سرور (site_name()) — یعنی خالی کردن فیلد توی پیش‌نمایش هیچ
        // اثری نداشت.
        var newName = (siv.title || '').trim() || BSC_GLOBAL_SITE_NAME;
        if (newName !== oldName) {
            document.title = document.title.split(oldName).join(newName);
            Array.prototype.forEach.call(document.querySelectorAll('.navbar-brand, .bsc-topbar-el-logo-text, .bsc-topbar-el-logo-alt-text'), function (b) { if (!b.querySelector('img') && b.textContent.trim() === oldName) b.textContent = newName; });
            Array.prototype.forEach.call(document.querySelectorAll('h1'), function (h1) { if (h1.textContent.trim() === oldName) h1.textContent = newName; });
            BSC_SITE_NAME = newName;
        }
        // 🐛 رفع شد: قبلاً فقط وقتی tagline غیرخالی بود آپدیت می‌شد — خالی
        // کردنش توی پنل در پیش‌نمایش گم می‌شد (متن قبلی می‌ماند).
        var tg = document.querySelector('.bs-tagline'); if (tg) tg.textContent = (siv.tagline || '').trim();
        // 🐛 رفع شد: قبلاً فقط وقتی icon ست می‌شد favicon آپدیت می‌شد —
        // حذف آیکون در پنل باعث نمی‌شد پیش‌نمایش به favicon واقعیِ fallback
        // (لوگوی هدر، یا هیچ‌کدام) برگردد.
        var fv = document.getElementById('bsFavicon');
        var faviconUrl = siv.icon || BSC_FALLBACK_FAVICON_URL;
        if (faviconUrl) {
            if (!fv) { fv = document.createElement('link'); fv.rel = 'icon'; fv.id = 'bsFavicon'; document.head.appendChild(fv); }
            fv.href = faviconUrl;
        } else if (fv) {
            fv.remove();
        }
    } else if (msg.field === 'title_bar') {
        var tv = msg.value || {}, tbar = document.getElementById('bsTitleBar');
        var tbody = document.body; tbody.classList.toggle('bs-tb-on', tv.type === 'title-breadcrumb'); tbody.classList.toggle('bs-tb-off', tv.type === 'disabled');
        tbody.className = tbody.className.replace(/\bbs-hp-\S+/g, '').replace(/\s+/g, ' ').trim();
        if (tv.type === 'title-breadcrumb' && String(tv.headerPos || '').indexOf('overlay') === 0) tbody.classList.add('bs-hp-' + tv.headerPos);
        if (!tbar) return;
        tbar.hidden = tv.type !== 'title-breadcrumb';
        var LM = { 'default': [1, 1, 'stack'], 'breadcrumb-and-title': [1, 1, 'stack'], 'title-only': [1, 0, 'stack'], 'breadcrumb-only': [0, 1, 'stack'], 'title-above-content': [1, 0, 'start'], 'title-right-breadcrumb-left': [1, 1, 'row'], 'breadcrumb-left': [1, 1, 'bcleft'], 'breadcrumb-title-above-content': [1, 1, 'start'] };
        var lm = LM[tv.location] || LM['default'];
        tbar.className = 'bs-tb bs-tb-l-' + lm[2];
        tbar.querySelector('.bs-tb-row').hidden = !lm[0]; tbar.querySelector('.bs-tb-br').hidden = !(lm[1] && !tv.hideBreadcrumb);
        var tcr = []; try { tcr = JSON.parse(tbar.getAttribute('data-crumbs')); } catch (e) {}
        var thi = (tv.homeIcon || '').trim() || 'fa-solid fa-house', tsi = (tv.sepIcon || '').trim() || 'fa-solid fa-angle-left', th = '';
        tcr.forEach(function (c, i) {
            th += '<li class="breadcrumb-item">' + (i === 0 && tv.homeType === 'icon' ? '<a href="' + bscEscapeHtml(c[1] || '#') + '" class="text-decoration-none"><i class="' + bscEscapeHtml(thi) + '"></i></a>' : (c[1] ? '<a href="' + bscEscapeHtml(c[1]) + '" class="text-decoration-none">' + bscEscapeHtml(c[0]) + '</a>' : '<span>' + bscEscapeHtml(c[0]) + '</span>')) + '</li>';
            if (i < tcr.length - 1) th += '<li class="bs-tb-sep" aria-hidden="true"><i class="' + bscEscapeHtml(tsi) + '"></i></li>';
        });
        tbar.querySelector('.bs-tb-path ol').innerHTML = th;
    } else if (msg.field === 'title_particles') {
        var tpe = document.getElementById('bsTbParticles'); if (!tpe) return;
        var tpv = msg.value || {}; tpe.hidden = !tpv.enabled;
        if (tpv.enabled) window.bscLoadParticles(function () { window.bsParticlesInit(tpe, tpv); });
    } else if (msg.field === 'footer_particles') {
        var pel = document.getElementById('bsFwParticles'); if (!pel) return;
        var pcv = msg.value || {};
        pel.hidden = !pcv.enabled;
        if (pcv.enabled) window.bscLoadParticles(function () { window.bsParticlesInit(pel, pcv); });
    } else if (msg.field === 'footer_divider' || msg.field === 'title_divider') {
        var fd = msg.value || {}, isT = msg.field === 'title_divider', fslot = document.getElementById(isT ? 'bsTbDividerSlot' : 'bsFooterDividerSlot'); if (!fslot) return;
        fetch(BSC_SHAPES_URL, { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (shapes) {
            if (!fd.shape || fd.shape === 'disabled' || !shapes[fd.shape]) { fslot.innerHTML = ''; return; }
            var tt = [], tr2 = fd.transform || 'default';
            if (tr2.indexOf('top') === 0) tt.push('scaleY(-1)'); if (/flip$/.test(tr2)) tt.push('scaleX(-1)');
            var fw = Math.max(1, Math.min(300, parseInt(fd.width, 10) || 100)), fh = Math.max(0, parseInt(fd.height, 10) || 0);
            fslot.innerHTML = '<div id="' + (isT ? 'bsTitleDivider' : 'bsFooterDivider') + '" class="bs-fdiv' + (fd.priorityTop ? ' bs-fdiv-top' : '') + '" style="height:' + fh + 'px;' + (fd.gap ? 'margin-bottom:8px;' : '') + '"><svg viewBox="0 0 1000 100" preserveAspectRatio="none" style="width:' + fw + '%;height:100%;display:block;margin:0 auto;' + (tt.length ? 'transform:' + tt.join(' ') + ';' : '') + '" xmlns="http://www.w3.org/2000/svg"><path d="' + bscEscapeHtml(shapes[fd.shape]) + '" fill="' + bscEscapeHtml(fd.color1 || 'var(--bs-body-bg)') + '"/></svg></div>';
        });
    } else if (msg.field === 'menu_effects') {
        var me = msg.value || {}, mb = document.body;
        mb.className = mb.className.replace(/\bbs-m[hdi]-\S+/g, '').replace(/\s+/g, ' ').trim();
        if (me.hover && me.hover !== 'default') mb.classList.add('bs-mh-' + me.hover);
        if (me.dropdown && me.dropdown !== 'default') mb.classList.add('bs-md-' + me.dropdown);
        if (me.inner && me.inner !== 'default') mb.classList.add('bs-mi-' + me.inner);
        mb.classList.toggle('bs-mo', !!me.opacity); mb.classList.toggle('bs-mbo', !!me.overlay);
    } else if (msg.field === 'header_banner') {
        var bv2 = msg.value || {}, bn = document.getElementById('bsHdrBanner');
        if (bn) {
            var pid2 = String(bv2.select || '').indexOf('page:') === 0 ? String(bv2.select).slice(5) : '', bbody = bn.querySelector('.bs-banner-body');
            var setBanner = function (html, isHtml) {
                if (isHtml) bbody.innerHTML = html; else bbody.textContent = html;
                bn.hidden = !(bbody.textContent.trim() !== '' || (isHtml && html.trim() !== ''));
            };
            var bic = bn.querySelector('.bs-banner-icon'); bic.className = 'bs-banner-icon ' + (bv2.icon || ''); bic.hidden = !bv2.icon;
            bn.querySelector('.bs-banner-close').hidden = !!bv2.always;
            if (pid2) fetch(BSC_PAGE_URL + '/' + encodeURIComponent(pid2), { credentials: 'same-origin' }).then(function (r) { return r.text(); }).then(function (t) { setBanner(t, true); });
            else setBanner((bv2.content || '').trim(), false);
        }
    } else if (msg.field === 'header_pattern' || msg.field === 'footer_pattern') {
        var pk = msg.field === 'header_pattern' ? 'bsHdr' : 'bsFtr', pv2 = msg.value || {};
        var pd = document.getElementById(pk + 'PatDesk'), pm = document.getElementById(pk + 'PatMob'), pw = document.getElementById(pk + 'Default');
        var pid = function (v) { return String(v || '').indexOf('page:') === 0 ? String(v).slice(5) : ''; };
        var fill = function (el, id) { if (!el) return Promise.resolve(false); if (!id) { el.innerHTML = ''; return Promise.resolve(false); } return fetch(BSC_PAGE_URL + '/' + encodeURIComponent(id), { credentials: 'same-origin' }).then(function (r) { return r.text(); }).then(function (t) { el.innerHTML = t; return t.trim() !== ''; }); };
        window.bscPatSeq = window.bscPatSeq || {}; var seq = window.bscPatSeq[pk] = (window.bscPatSeq[pk] || 0) + 1;
        Promise.all([fill(pd, pid(pv2.desktop)), fill(pm, pid(pv2.mobile))]).then(function (r) {
            if (!pw || window.bscPatSeq[pk] !== seq) return; // پاسخ کهنه‌ی درخواست قبلی
            pw.classList.remove('d-none', 'd-lg-none', 'd-lg-block');
            if (r[0] && r[1]) pw.classList.add('d-none'); else if (r[0]) pw.classList.add('d-lg-none'); else if (r[1]) pw.classList.add('d-none', 'd-lg-block');
        });
    } else if (msg.field === 'mobile_nav') {
        var nv = msg.value || {}, nav = document.getElementById('bsMobNav'); if (!nav) return;
        nav.hidden = !nv.enabled; nav.classList.toggle('bs-mn-shape', !!nv.activeShape);
        var nE = function (t) { return bscEscapeHtml(t == null ? '' : t); };
        var nh = '', ni = nv.items || [], nPath = location.pathname.replace(/\/+$/, '');
        var expBtn = '<button type="button" class="bs-mn-link bs-mn-expand" data-bs-mn-expand><span class="bs-mn-icon bs-mn-expand-icon"><i class="' + nE((nv.expandIcon || '').trim() || 'fa-solid fa-bars') + '" style="font-size:' + (Math.max(8, parseInt(nv.expandSize, 10) || 28)) + 'px"></i></span></button>';
        var expPos = Math.max(1, parseInt(nv.expandPos, 10) || 1);
        ni.forEach(function (it, i) {
            if (nv.expand && i + 1 === expPos) nh += expBtn;
            var lk = (it.link || '').trim(), lp2 = '/' + String(lk.replace(/^[a-z]+:\/\/[^/]+/i, '').split(/[?#]/)[0]).replace(/^\/+/, '');
            var act = lk !== '' && lp2.replace(/\/+$/, '') === nPath;
            nh += '<a href="' + nE(lk || '#') + '"' + (it.newTab ? ' target="_blank" rel="noopener"' : '') + ' class="bs-mn-link' + (act ? ' is-active' : '') + '"><span class="bs-mn-icon">' + ((it.type || 'icon') === 'image' && it.image ? '<img src="' + nE(it.image) + '" alt="" style="height:1.4em">' : '<i class="' + nE(it.icon || 'fa-solid fa-house') + '"></i>') + '</span>' + (nv.titleMode !== 'disabled' && (it.title || '').trim() ? '<span class="bs-mn-title bs-mn-' + nE(nv.titleMode) + '">' + nE(it.title) + '</span>' : '') + '</a>';
        });
        if (nv.expand && expPos > ni.length) nh += expBtn;
        nh += '<div class="bs-mn-inner" hidden>' + (nv.inner || []).map(function (x) { return '<a href="' + nE((x.link || '') !== '' ? x.link : '#') + '">' + nE(x.title) + '</a>'; }).join('') + '</div>';
        nav.innerHTML = nh;
    } else if (msg.field === 'mobile_offcanvas') {
        var mv = msg.value || {};
        var mAbove = document.querySelector('.bs-mm-above');
        if (mAbove) { var mS = mAbove.querySelector('.bs-mm-search'), mA = mAbove.querySelector('.bs-mm-account'); if (mS) { if (mv.aboveSearch) mS.style.removeProperty('display'); else mS.style.setProperty('display', 'none', 'important'); } if (mA) mA.style.display = mv.aboveAccount ? '' : 'none'; }
        var mSoc = document.querySelector('.bs-mm-social-wrap'); if (mSoc) mSoc.style.display = mv.belowSocial ? '' : 'none';
        var mBelow = document.querySelector('.bs-mm-below'); if (mBelow) {
            var mm = mv.colorMode && mv.colorMode !== 'default' && mv.colorMode !== 'disabled' ? mv.colorMode : '';
            var mbox = mBelow.querySelector('.bs-mm-social'); if (mbox) { mbox.className = 'bs-mm-social d-flex flex-wrap gap-2 bs-share-mode-' + (mm || 'primary-bg') + (mv.colorMode === 'disabled' ? ' bs-mm-plain' : ''); }
            var mt = mBelow.querySelector('.bs-mm-below-text'); if (mt) mt.textContent = mv.customText || '';
        }
    } else if (msg.field === 'mobile_header_pattern') {
        var mpEl = document.getElementById(msg.value.slot === 'after' ? 'bsMobAfter' : 'bsMobBefore');
        if (mpEl) {
            var mpId = String(msg.value.select || '').indexOf('page:') === 0 ? String(msg.value.select).slice(5) : '';
            if (!mpId) mpEl.innerHTML = ''; else fetch(BSC_PAGE_URL + '/' + encodeURIComponent(mpId), { credentials: 'same-origin' }).then(function (r) { return r.text(); }).then(function (t) { mpEl.innerHTML = t; });
        }
    } else if (msg.field === 'sticky_header') {
        var stv = msg.value || {}, stT = stv.type, sb = document.body;
        sb.classList.toggle('bsc-st-main', stT === null || stT === undefined || ['all-headers', 'topbar-plus-main', 'bottombar-plus-main', 'custom'].indexOf(stT) !== -1);
        sb.classList.toggle('bsc-st-top', ['topbar-sticky', 'all-headers', 'topbar-plus-main', 'topbar-plus-bottombar'].indexOf(stT) !== -1);
        sb.classList.toggle('bsc-st-smart', !!stv.smart && (sb.classList.contains('bsc-st-main') || sb.classList.contains('bsc-st-top')));
        if (!sb.classList.contains('bsc-st-smart')) sb.classList.remove('bsc-st-hidden');
    } else if (msg.field === 'footer_columns') {
        var FW = (function () { var t = 100 / 3, s = 100 / 6; return { 'full': [100], 'half-half': [50, 50], 'two-third-third': [2 * t, t], 'third-two-third': [t, 2 * t], 'three-quarter-quarter': [75, 25], 'quarter-three-quarter': [25, 75], 'third-third-third': [t, t, t], 'quarter-half-quarter': [25, 50, 25], 'half-quarter-quarter': [50, 25, 25], 'quarter-quarter-half': [25, 25, 50], 'four6-one6-one6': [4 * s, s, s], 'one6-four6-one6': [s, 4 * s, s], 'one6-one6-four6': [s, s, 4 * s], 'quarter-x4': [25, 25, 25, 25], 'fifth-x5': [20, 20, 20, 20, 20], 'one6-one6-one6-three6': [s, s, s, 3 * s], 'three6-one6-one6-one6': [3 * s, s, s, s], 'two6-one6-one6-one6-one6': [2 * s, s, s, s, s], 'one6-one6-one6-one6-two6': [s, s, s, s, 2 * s], 'sixth-x6': [s, s, s, s, s, s] }; })();
        var fwCss = ''; (FW[msg.value] || []).forEach(function (w, i) { fwCss += '#bsFooterRow>[data-fw-col="' + i + '"]{flex:0 0 auto;width:' + (Math.round(w * 1000) / 1000) + '%}'; });
        var fwTag = document.getElementById('bsFooterColsCss'); if (fwTag) fwTag.textContent = fwCss ? '@media (min-width:992px){' + fwCss + '}' : '';
    } else if (msg.field === 'footer_extra') {
        var fxv = msg.value || {}, fx = document.getElementById('bsFooterExtra');
        if (fx) {
            fx.hidden = !fxv.enabled;
            var fxc = document.getElementById('bsFxContact'); fxc.hidden = !fxv.link; fxc.setAttribute('href', fxv.link || '#');
            // «تماس سریع»: آینه‌ی جعبه (_quick_contact_assets) — دکمه وقتی لینک یا جعبه هست
            bsQuickContactPreview(fxv.quickContact, function (on) { fxc.hidden = !fxv.link && !on; });
            fxc.querySelector('i').className = (fxv.contactIcon || 'fa-brands fa-whatsapp') + ' bs-fx-contact-icon';
            document.querySelector('#bsFxTop i').className = fxv.topIcon || 'fa-solid fa-chevron-up';
        }
    } else if (msg.field === 'share_icons') {
        var sv2 = msg.value || {}, slot = document.getElementById('bsShareSlot');
        if (!slot) return;
        var SH = { facebook: ['fa-brands fa-facebook-f', '#1877f2', 'فیسبوک'], pinterest: ['fa-brands fa-pinterest-p', '#e60023', 'پینترست'], delicious: ['fa-solid fa-bookmark', '#3399ff', 'دلیشس'], whatsapp: ['fa-brands fa-whatsapp', '#25d366', 'واتساپ'], telegram: ['fa-brands fa-telegram', '#26a5e4', 'تلگرام'], instagram: ['fa-brands fa-instagram', '#e4405f', 'اینستاگرام'], tiktok: ['fa-brands fa-tiktok', '#010101', 'تیک‌تاک'], twitter: ['fa-brands fa-x-twitter', '#000000', 'توییتر'], reddit: ['fa-brands fa-reddit-alien', '#ff4500', 'ردیت'], linkedin: ['fa-brands fa-linkedin-in', '#0a66c2', 'لینکدین'], aparat: ['fa-solid fa-play', '#ed145b', 'آپارات'], youtube: ['fa-brands fa-youtube', '#ff0000', 'یوتیوب'], email: ['fa-regular fa-envelope', '#6c757d', 'ایمیل'], print: ['fa-solid fa-print', '#6c757d', 'چاپ'], shortlink: ['fa-solid fa-link', '#6c757d', 'کپی لینک'] };
        var stype = slot.getAttribute('data-share-type'), sIcons = sv2.icons || [];
        var esc = function (t) { return String(t).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); };
        if ((sv2.types || []).indexOf(stype) === -1 || !sIcons.length) { slot.innerHTML = ''; }
        else {
            var head = (sv2.title || '').trim();
            var html = '<div class="bs-share d-flex flex-wrap align-items-center gap-2 my-4 bs-share-mode-' + esc(sv2.colorMode || 'primary-bg') + '" id="bsShare">';
            if (head) html += '<span class="bs-share-title ' + (sv2.inlineTitle ? 'bs-share-inline-title' : 'w-100 fw-bold') + '">' + esc(head) + '</span>';
            sIcons.forEach(function (k) { if (SH[k]) html += '<a href="#" class="bs-share-icon" title="' + SH[k][2] + '" data-share-key="' + k + '" style="--bs-share-brand: ' + SH[k][1] + '"><i class="' + SH[k][0] + '"></i></a>'; });
            slot.innerHTML = html + '</div>';
        }
    } else if (msg.field === 'page_loading') {
        var pv = msg.value || {}, plEl = document.getElementById('bscPageLoading');
        if (plEl) plEl.remove();
        if (pv.enabled) {
            plEl = document.createElement('div'); plEl.id = 'bscPageLoading'; plEl.className = 'bsc-pl bsc-pl-' + (pv.effect || 'fade');
            var pl = document.createElement('div'); pl.className = 'bsc-pl-loader';
            if (pv.type === 'image') pl.innerHTML = pv.image ? '<img src="' + String(pv.image).replace(/"/g, '&quot;') + '" alt="">' : '<span class="bsc-pl-spin"></span>';
            else if (pv.type === 'percentage') pl.innerHTML = '<span class="bsc-pl-pct">100%</span>';
            plEl.appendChild(pl); document.body.insertBefore(plEl, document.body.firstChild);
            // نمایش کوتاه برای دیدن افکت؛ بعد حذف
            setTimeout(function () { plEl.classList.add('is-done'); setTimeout(function () { plEl.classList.add('is-gone'); }, 900); }, 900);
        }
    } else if (msg.field === 'cookie_notice') {
        var ck = document.getElementById('bscCookie'), cpos = msg.value && msg.value.position;
        if (cpos === 'disabled' || !cpos) { if (ck) ck.hidden = true; }
        else {
            if (!ck) {
                ck = document.createElement('div'); ck.id = 'bscCookie';
                ck.innerHTML = '<div class="mb-2">برای بهبود تجربه‌ی شما از کوکی‌ها استفاده می‌کنیم. با ادامه‌ی استفاده از سایت با آن موافقت می‌کنید.</div><button type="button" class="btn btn-primary btn-sm">متوجه شدم</button>';
                document.body.appendChild(ck);
            }
            ck.className = 'bsc-cookie pos-' + cpos; ck.hidden = false;
        }
    } else if (msg.field === 'layout_extras') {
        var lx = msg.value || {};
        var lw = parseInt(lx.siteWidth, 10);
        if (lw > 0) { document.body.style.setProperty('--bsc-site-width', Math.max(320, Math.min(3000, lw)) + 'px'); document.body.classList.add('bsc-site-width'); }
        document.body.classList.toggle('bsc-sticky-sidebar', !!lx.stickySidebar);
        document.body.classList.toggle('bsc-no-responsive', !!lx.disableResponsive);
    } else if (msg.field === 'layout_mode') {
        document.body.className = document.body.className.replace(/\blayout-\S+/g, '').trim();
        document.body.classList.add('layout-' + msg.value);
    } else if (msg.field === 'header_logo_override') {
        // 🐛 قبلاً با مقدار خالی location.reload() می‌کرد؛ چون بلوک iframe load
        // (bootstrap-customizer.js) همین پیام رو بعد از هر لود دوباره می‌فرسته،
        // وقتی override خالی بود پیش‌نمایش در حلقه‌ی reload بی‌پایان می‌افتاد.
        // حالا fallback واقعی (لوگوی سراسری، وگرنه نام سایت) سمت کلاینت ساخته
        // می‌شه — دقیقاً همون منطق components/theme/header.blade.php.
        var logoUrl = msg.value || BSC_LOGO_FALLBACK_URL;
        var brand = document.querySelector('.navbar-brand');
        if (brand) {
            brand.innerHTML = '';
            if (logoUrl) {
                var img = document.createElement('img');
                img.src = logoUrl;
                img.alt = BSC_SITE_NAME;
                img.style.maxHeight = '44px';
                brand.appendChild(img);
            } else {
                brand.textContent = BSC_SITE_NAME;
            }
        }
        BSC_LOGO_URL = logoUrl || null;
        bscRerenderTopbarZones();
    } else if (msg.field === 'header_logo_alt_image') {
        BSC_LOGO_ALT_URL = msg.value || null;
        bscRerenderTopbarZones();
    } else if (/^(topbar|main|bottombar|mobilehdr|foottop|footbtm)_(left|center|right)$/.test(msg.field)) {
        var zp = msg.field.split('_')[0], zn = msg.field.split('_')[1];
        bscTopbarZoneData[msg.field] = msg.value || [];
        var zoneEl = document.querySelector(zp === 'topbar' ? '.bsc-topbar-' + zn : '.bsc-' + zp + '-' + zn);
        if (!zoneEl && (msg.value || []).length) { zoneEl = bscEnsureBarZone(zp, zn); }
        bscRenderTopbarZone(zoneEl, bscTopbarZoneData[msg.field], BSC_LOGO_URL, BSC_LOGO_ALT_URL, BSC_SITE_NAME);
        bscBarVisibility(zp);
    } else if (msg.field === 'page_404_description') {
        var descEl = document.getElementById('bs404Description');
        if (descEl) descEl.textContent = msg.value || '';
    } else if (msg.field === 'page_404_button_text') {
        var btnEl = document.getElementById('bs404ButtonText');
        if (btnEl) btnEl.textContent = msg.value || '';
    } else if (msg.field === 'gse_style') {
        // کلید معمولی → همون BSC_GSE_SELECTORS ثابت؛ کلید «widget-{id}-
        // {subKey}» (ساخته‌شده توسط پنل «ابزارک‌ها» برای استایل یک بخش
        // خاص — کانتینر/لوگو/محتوا/دکمه/... — از یک نمونه‌ی ویجت واقعی)
        // → سلکتور از data-widget-id همون نمونه + پسوند مخصوص subKey.
        // subKeyهایی که توی این نگاشت نیستن (هنوز ساختار DOM دقیقشون
        // قطعی نشده، مثل «آیکون‌های داخلی») عمداً بی‌اثر می‌مونن — دقیقاً
        // همون «selector:null» ی هدف‌های سراسری مشابه.
        //
        // ⚠️ نگاشت per-type (نه یک نگاشت تخت مشترک): «درباره ما» و
        // «شبکه‌های اجتماعی» هر دو subKey مشترک `icons`/`innerIcons`
        // دارن (چون لیبل/رفتارشون توی WIDGET_GSE_SUBTARGETS سمت JS
        // یکسانه)، ولی سلکتور واقعیِ CSS‌شون کاملاً فرق داره
        // (`.pbc-about-icon-item i` در برابر `.pbc-social-icon`) — یک
        // نگاشت تخت مشترک باعث می‌شد ذخیره‌ی یکی، سلکتور اون یکی رو
        // بی‌صدا override کنه. برای رفع این تداخل، سلکتور بر اساس
        // `data-widget-type` (که هر رندرر واقعی روی ریشه‌ی خودش می‌ذاره)
        // از یک نگاشت دوسطحی خونده می‌شه.
        var isWidget = msg.value.key.indexOf('widget-') === 0;
        var sel;
        if (isWidget) {
            var rest = msg.value.key.slice(7);
            var dashIdx = rest.indexOf('-');
            var wId = dashIdx === -1 ? rest : rest.slice(0, dashIdx);
            var subKey = dashIdx === -1 ? 'container' : rest.slice(dashIdx + 1);
            if (subKey === 'container') {
                // «کانتینر»ِ سراسری (دکمه‌ی مشترک انتهای هر ویجتی) —
                // مستقل از نوع ویجت، همیشه مستقیم روی خودِ
                // [data-widget-id] اثر می‌ذاره؛ بدون suffix.
                sel = '[data-widget-id="' + wId + '"]';
            } else {
                var WIDGET_SUB_SELECTOR_SUFFIX = {
                    about: {
                        logo: ' .pbc-about-logo img', content: ' .pbc-about-content', button: ' .pbc-about-button',
                        icons: ' .pbc-about-icon-item i', socialTitle: ' .pbc-about-icon-title',
                    },
                    hours: {
                        itemBox: ' .pbc-hours-item', line: ' .pbc-hours-line', left: ' .pbc-hours-left', right: ' .pbc-hours-right',
                        badge: ' .pbc-hours-badge', subtitle: ' .pbc-hours-subtitle', icon: ' .pbc-hours-icon',
                    },
                    social: {
                        innerContainer: ' .pbc-social-inner', icons: ' .pbc-social-icon', inlineTitle: ' .pbc-social-icon-title',
                    },
                    'fancy-list': {
                        itemBox: ' .pbc-fancy-list-item', itemTitle: ' .pbc-fancy-list-title',
                        itemSubtitle: ' .pbc-fancy-list-subtitle', icons: ' .pbc-fancy-list-icon i',
                    },
                    'custom-menu-list': {
                        icons: ' .pbc-cml-icon i',
                    },
                    'custom-menu': {
                        menuLinks: ' .pbc-cm-link',
                    },
                    'login-register': {
                        authContainer: ' .pbc-auth-box', authInputs: ' .pbc-auth-input',
                        authButtons: ' .pbc-auth-btn', authLinks: ' .pbc-auth-link',
                    },
                    'post-carousel': {
                        pcOverlay: ' .pbc-pc-overlay', pcIcons: ' .pbc-pc-icon', pcContent: ' .pbc-pc-content',
                        pcTitle: ' .pbc-pc-title', pcDot: ' .pbc-pc-dot', pcPrevIcon: ' .pbc-pc-prev', pcNextIcon: ' .pbc-pc-next',
                    },
                    gallery: {
                        galleryImages: ' .pbc-gallery-item', galleryOverlay: ' .pbc-gallery-overlay', galleryIcon: ' .pbc-gallery-icon',
                    },
                };
                var wEl = document.querySelector('[data-widget-id="' + wId + '"]');
                var wType = wEl ? wEl.getAttribute('data-widget-type') : null;
                var typeMap = wType ? WIDGET_SUB_SELECTOR_SUFFIX[wType] : null;
                sel = (typeMap && subKey in typeMap) ? ('[data-widget-id="' + wId + '"]' + typeMap[subKey]) : null;
            }
        } else {
            sel = BSC_GSE_SELECTORS[msg.value.key];
        }
        if (sel) bscEnsureLiveStyleTag('pbc-live-gse-' + msg.value.key, null).textContent = bsGlobalStyleCssJs(msg.value.data, sel);
    } else if (msg.field === 'widget_title') {
        var wt = document.querySelector('[data-widget-id="' + msg.value.id + '"] .pbc-widget-title');
        if (wt) wt.textContent = msg.value.text || '';
    } else if (msg.field === 'widget_hide_title') {
        var wht = document.querySelector('[data-widget-id="' + msg.value.id + '"] .pbc-widget-title');
        if (wht) wht.style.display = msg.value.hidden ? 'none' : '';
    } else if (msg.field === 'widget_content') {
        var wc = document.querySelector('[data-widget-id="' + msg.value.id + '"] [data-widget-content]');
        if (wc) wc.innerHTML = msg.value.html || '';
    } else if (msg.field === 'widget_remove_container') {
        var wrap = document.querySelector('[data-widget-id="' + msg.value.id + '"]');
        if (wrap) wrap.classList.toggle('pbc-widget-bare', !!msg.value.value);
    } else if (msg.field === 'widget_center_mobile') {
        var wcm = document.querySelector('[data-widget-id="' + msg.value.id + '"]');
        if (wcm) wcm.classList.toggle('pbc-widget-center-mobile', !!msg.value.value);
    } else if (msg.field === 'widget_hide_mobile') {
        var whm = document.querySelector('[data-widget-id="' + msg.value.id + '"]');
        if (whm) whm.classList.toggle('pbc-widget-hide-mobile', !!msg.value.value);
    } else if (msg.field === 'widget_ads_link') {
        var wal = document.querySelector('[data-widget-id="' + msg.value.id + '"] [data-widget-ads-link]');
        if (wal) {
            wal.setAttribute('href', msg.value.link || '#');
            wal.style.pointerEvents = msg.value.link ? '' : 'none';
            wal.style.cursor = msg.value.link ? '' : 'default';
        }
    } else if (msg.field === 'widget_ads_logo') {
        var wago = document.querySelector('[data-widget-id="' + msg.value.id + '"] [data-widget-ads-logo]');
        if (wago) {
            wago.src = msg.value.logo || '';
            wago.style.display = msg.value.logo ? '' : 'none';
        }
    } else if (msg.field === 'widget_ads_content') {
        var wac = document.querySelector('[data-widget-id="' + msg.value.id + '"] [data-widget-ads-content]');
        if (wac) {
            wac.innerHTML = msg.value.html || '';
            wac.style.display = msg.value.html ? '' : 'none';
        }
    } else if (msg.field === 'widget_hours_body') {
        // «ساعات کاری» توضیحات+لیست آیتم‌ها رو با هم، یک‌جا به‌عنوان یک
        // بلوک HTML کامل می‌فرسته (نه فیلد به فیلد) — چون تعداد/ترتیب
        // آیتم‌ها هم می‌تونه عوض بشه، جایگزینیِ کامل innerHTML ساده‌تر و
        // قابل‌اعتمادتر از patch کردن تک‌تک المان‌هاست؛ کلاس‌ها دقیقاً با
        // hours.blade.php یکی‌ان تا سلکتورهای GSE هر دو طرف یکسان اثر کنن.
        var whb = document.querySelector('[data-widget-id="' + msg.value.id + '"] [data-widget-content]');
        if (whb) whb.innerHTML = msg.value.html || '';
    } else if (msg.field === 'widget_social_body') {
        // «شبکه‌های اجتماعی» — عیناً همون الگوی widget_hours_body (کل
        // لیست آیکون‌ها یک‌جا، چون تعداد/ترتیبش هم می‌تونه عوض بشه).
        var wsb = document.querySelector('[data-widget-id="' + msg.value.id + '"] [data-widget-content]');
        if (wsb) wsb.innerHTML = msg.value.html || '';
    } else if (msg.field === 'widget_fancy_list_body') {
        // «لیست شیک» — عیناً همون الگوی widget_hours_body.
        var wflb = document.querySelector('[data-widget-id="' + msg.value.id + '"] [data-widget-content]');
        if (wflb) wflb.innerHTML = msg.value.html || '';
    } else if (msg.field === 'widget_custom_menu_list_body') {
        // «لیست منوی دلخواه» — عیناً همون الگوی widget_hours_body.
        var wcmlb = document.querySelector('[data-widget-id="' + msg.value.id + '"] [data-widget-content]');
        if (wcmlb) wcmlb.innerHTML = msg.value.html || '';
    }
}, false);
</script>

<script>
(function () {
    var last = window.scrollY;
    window.addEventListener('scroll', function () {
        var b = document.body; if (!b.classList.contains('bsc-st-smart')) return;
        var y = window.scrollY;
        b.classList.toggle('bsc-st-hidden', y > last && y > 120);
        last = y;
    }, { passive: true });
})();
</script>
<script>
document.addEventListener('show.bs.dropdown', function () { document.body.classList.add('bs-mbo-on'); });
document.addEventListener('hidden.bs.dropdown', function () { if (!document.querySelector('.dropdown-menu.show')) document.body.classList.remove('bs-mbo-on'); });
</script>
<script>
// «پاورقی ‹ ابزارک‌ها ‹ ذرات»: کتابخانه‌ی ذرات فقط وقتی فعال است بارگذاری می‌شود
window.bscLoadParticles = function (cb) {
    if (window.bsParticlesInit) { cb(); return; }
    if (!document.getElementById('bsParticlesLib')) { var s = document.createElement('script'); s.type = 'module'; s.id = 'bsParticlesLib'; s.src = BSC_PARTICLES_URL; document.head.appendChild(s); }
    window.addEventListener('bsParticlesReady', cb, { once: true });
};
(function () {
    ['bsFwParticles', 'bsTbParticles'].forEach(function (id) {
        var el = document.getElementById(id); if (!el || el.hidden) return;
        var cfg = {}; try { cfg = JSON.parse(el.getAttribute('data-cfg')); } catch (e) {}
        window.bscLoadParticles(function () { window.bsParticlesInit(el, cfg); });
    });
})();
</script>
@include('frontend.partials._mobile_nav')
<script>
document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-bs-mn-expand]'), nav = document.getElementById('bsMobNav'); if (!nav) return;
    var inner = nav.querySelector('.bs-mn-inner');
    if (b) { inner.hidden = !inner.hidden; return; }
    if (inner && !inner.hidden && !e.target.closest('.bs-mn-inner')) inner.hidden = true;
});
</script>
@stack('scripts')
@if($bsCustomCodesJs !== '')
    <script id="bsc-custom-codes-js">{!! $bsCustomCodesJs !!}</script>
@endif
{!! $bsCustomCodesBeforeBody !!}
</body>
</html>
