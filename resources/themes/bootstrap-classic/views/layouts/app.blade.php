@php
    // حالت تیره‌ی سراسری قالب (از پنل پیش‌نمایش زنده) — همیشه از Setting
    // خونده می‌شه، ولی روی iframe پیش‌نمایش با postMessage می‌تونه موقتاً
    // (بدون ذخیره) override بشه، پایین‌تر در اسکریپت pbCustomizerPreview.
    $bsDarkMode = \App\Support\GeneralColors::darkMode();
    // «طرح‌بندی» (عمومی ‹ طرح‌بندی در پنل پیش‌نمایش زنده) — یکی از سه
    // حالت: grid (پیش‌فرض بوت‌استرپ، بدون override)، full-width (صفر
    // فاصله از طرفین)، boxed (قابِ عرض‌محدودِ وسط‌چین، دقیقاً همون رفتار
    // «عرض محتوا: جعبه‌ای»ی کانتینر ArtMentor).
    $bsLayoutMode = \App\Support\GeneralLayout::mode();
    // «عرض سایت» / «نوار کناری چسبان» / «غیرفعال‌سازی واکنشگرا» (عمومی ‹ طرح‌بندی) — طبق قانون ۴.۱۰ RULES.md در App\Support\GeneralLayout
    $bsSiteWidth = \App\Support\GeneralLayout::siteWidth();
    $bsSiteWidthOn = \App\Support\GeneralLayout::siteWidthOn();
    $bsStickySidebar = \App\Support\GeneralLayout::stickySidebar();
    // «بارگذاری صفحه» (عمومی): طبق قانون ۴.۱۰ RULES.md — App\Support\PageLoading + frontend/partials/_page_loading*.blade.php
    // «پیغام کوکی»: frontend/partials/_cookie_consent.blade.php
    // «سربرگ ‹ چسبان»: طبق قانون ۴.۱۰ RULES.md — App\Support\HeaderSticky (کلاس‌های <body> پایین)
    // داده‌ی المان‌های نوار سربرگ برای آینه‌ی JS (پیش‌نمایش زنده): سبد و منوها
    try { $bscCartCount = module_active('shop') ? (int) app(\Modules\Shop\Services\CartService::class)->count() : 0; } catch (\Throwable $e) { $bscCartCount = 0; }
    try { $bscWishlistCount = (module_active('shop') && auth()->check()) ? (int) \Modules\Shop\Models\Wishlist::where('user_id', auth()->id())->count() : 0; } catch (\Throwable $e) { $bscWishlistCount = 0; }
    // متن/آیکون دلخواه «جداکننده منو»/«شاخص»/«شاخص داخلی» هر نوار (آینه‌ی پیش‌نمایش؛ bs_bar_menu_extras)
    $bscBarMenuExtras = [];
    foreach (['topbar', 'main', 'bottombar', 'mobilehdr', 'foottop', 'footbtm'] as $bscBp) {
        $bscBarMenuExtras[$bscBp] = bs_bar_menu_extras($bscBp);
    }
    $bscMenus = [];
    foreach (['main_menu', 'second_menu', 'single_page_menu', 'footer', 'mobile_menu', 'custom_menu_2', 'custom_menu_3', 'custom_menu_4', 'custom_menu_5', 'custom_menu_6', 'custom_menu_7', 'custom_menu_8'] as $bscLoc) {
        try { $bscMenus[$bscLoc] = app(\App\Services\MenuService::class)->getByLocation($bscLoc); } catch (\Throwable $e) { $bscMenus[$bscLoc] = []; }
    }
    if (empty($bscMenus['main_menu'])) { $bscMenus['main_menu'] = app(\App\Services\MenuService::class)->defaultMainMenu(); }
    // «افکت‌های شناور منو» (سربرگ ‹ تنظیمات بیشتر): طبق قانون ۴.۱۰ RULES.md — App\Support\HeaderExtra::bodyClasses()
    // «عنوان و راهنمای مسیر»: نوع (نوار/غیرفعال) و موقعیت سربرگ نسبت به نوار — طبق قانون ۴.۱۰ RULES.md در App\Support\TitleBreadcrumb::bodyClasses()
    $bsNoResponsive = \App\Support\GeneralLayout::noResponsive();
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
        $bsSeoDesc = \App\Support\SeoLabels::description();
        $bsSeoKeys = \App\Support\SeoLabels::keywords();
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
        $bsPrimary   = \App\Support\GeneralColors::primary();
        $bsSecondary = \App\Support\GeneralColors::secondary();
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
        // مشخص/بی‌ابهام دارن این‌جا لیست شدن. «ابزارک‌ها» (۲۰۲۶-۱۰-۱۵) = باکس هر ابزارک فقط داخل
        // نوار کناری (`:where(.bs-sbl-col) [data-widget-id]` — ابزارک‌های پاورقی بیرون از آن‌اند؛ `:where`
        // تا «کانتینر» اختصاصی هر ابزارک غالب بماند). «شکل عنوان ۱/۲» (بدون مارک‌آپ) حذف شدند.
        $bsGseSelectors = [
            'global_style'      => 'body',
            'buttons_style'     => '.btn',
            'images_style'      => 'img',
            'hint_text_style'   => '::placeholder',
            'input_text_style'  => 'input, textarea, select',
            'headings_style'    => \App\Support\Typography::headingsSelector(), // «تایپوگرافی» — App\Support\Typography (🐛 کلاس‌های .hN بوت‌استرپ)
            'links_style'       => 'a',
            'sidebar_style'     => '.bs-sbl-col',
            'widgets_style'     => ':where(.bs-sbl-col) [data-widget-id]',
            // «تایپوگرافی» — منوها/H1..H6/پاراگراف‌ها، هرکدوم یک سلکتور
            // واقعی و بی‌ابهام (بدون هیچ ابهامی، برخلاف «نوار کناری»/
            // «ابزارک‌ها» که هنوز مارک‌آپ واقعی ندارن).
            'menus_style'       => '.navbar-nav .nav-link',
            'h1_style'          => \App\Support\Typography::headingSelector(1),
            'h2_style'          => \App\Support\Typography::headingSelector(2),
            'h3_style'          => \App\Support\Typography::headingSelector(3),
            'h4_style'          => \App\Support\Typography::headingSelector(4),
            'h5_style'          => \App\Support\Typography::headingSelector(5),
            'h6_style'          => \App\Support\Typography::headingSelector(6),
            'paragraphs_style'  => 'p',
            'logo_style'          => '.navbar-brand img, .bsc-topbar-el-logo img',
            'logo_alt_text_style' => '.bsc-topbar-el-logo-alt img',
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
            // «سربرگ ‹ شبکه‌های اجتماعی» — نوار بالا + منوی موبایل (تصمیم کاربر ۲۰۲۶-۱۰-۰۶)
            'social_icons_style' => '.bsc-el-social-link, .bs-mm-social .bs-share-icon',
            'social_container_style' => '.bsc-el-social, .bs-mm-social',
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
            // «پروژه‌ها ‹ طرح‌ها برای هر نوشته» — سلکتورها عیناً از bsEditMap همون صفحه در
            // projects/show.blade.php (ground truth موجود). ۴ کلید عمداً اینجا نیستن (شکل عنوان
            // ۱/۲: عیناً همون گپ platform-wide خواهر وبلاگی‌اش؛ لینک‌های متا/دیدگاه‌ها: مدل
            // Project اصلاً دسته‌بندی/سیستم دیدگاه ندارد) — جزئیات کامل در sections/project-single-styling.js
            'project_single_container_style' => '#bsProjSingle',
            'project_single_title_style' => '.bs-proj-s-title',
            'project_single_date_style' => '.bs-proj-s-date',
            'project_single_image_style' => '.bs-proj-s-image',
            'project_single_meta_style' => '.bs-proj-s-meta',
            'project_single_meta_icon_style' => '.bs-proj-s-meta-icon',
            'project_single_nav_container_style' => '.bs-proj-s-nav',
            'project_single_nav_icons_style' => '.bs-proj-s-nav-icon',
            'project_single_nav_titles_style' => '.bs-proj-s-nav-title',
            'project_single_nav_subtitle_style' => '.bs-proj-s-nav-subtitle',
            'project_single_related_container_style' => '#bsPsRelated',
            'project_single_related_title_style' => '#bsPsRelatedTitle',
            'project_single_related_posts_style' => '.bs-proj-s-rel-post',
            'project_single_related_images_style' => '.bs-proj-s-rel-image',
            'project_single_related_titles_style' => '.bs-proj-s-rel-title',
            'project_single_related_meta_style' => '.bs-proj-s-rel-meta',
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
        $bsGseSelectors = array_merge($bsGseSelectors, bs_bar_gse_selectors(), \App\Support\HeaderSticky::gseSelectors());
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
        // «اطلاعیه فروشگاه»: نوار متنی سراسری بالای سایت (متن ساده، escape می‌شود)
        $bsNoticeOn = filter_var(\App\Models\Setting::get('bootstrap_theme_shop_notice_enabled', false), FILTER_VALIDATE_BOOLEAN);
        $bsNoticeText = trim((string) \App\Models\Setting::get('bootstrap_theme_shop_notice_text', ''));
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
/* لوگو (navbar-brand): به‌جای fw-bold/fs-4 (با !important) — همون مقادیر بوت‌استرپ، بدون !important
   (کاشی GSE «لوگوی جایگزین» از ۲۰۲۶-۱۰-۱۶ دیگه .navbar-brand نیست — تصویر المان «لوگوی جایگزین»ه) */
.bsc-brand { font-weight: 700; font-size: calc(1.275rem + .3vw); }
@media (min-width: 1200px) { .bsc-brand { font-size: 1.5rem; } }
:where(.bs-mutedtxt) { color: var(--bs-secondary-color); } /* مثل text-muted ولی بدون !important تا رنگ «استایل» پنل غالب شود */
.bs-account-content .card { color: inherit; } /* رنگ «محتوا» از کارت‌ها هم عبور کند */
.bs-thumb { aspect-ratio: var(--bs-thumb-ratio, auto); object-fit: var(--bs-thumb-fit, contain); width: 100%; height: auto; }
/* «وبلاگ ‹ تنظیمات برای هر نوشته» ‹ «بلوک متا پست»: ردیف افقی → ستون عمودی، طبق اسکرین‌شات مرجع کاربر (۲۰۲۶-۱۰-۱۰) */
.bs-bsg-meta-block { flex-direction: column; align-items: flex-start !important; }
        .btn-primary { --bs-btn-bg: var(--bs-primary); --bs-btn-border-color: var(--bs-primary); --bs-btn-hover-bg: var(--bs-primary); --bs-btn-hover-border-color: var(--bs-primary); }
        .btn-secondary { --bs-btn-bg: var(--bs-secondary); --bs-btn-border-color: var(--bs-secondary); --bs-btn-hover-bg: var(--bs-secondary); --bs-btn-hover-border-color: var(--bs-secondary); }
        .text-primary { color: var(--bs-primary) !important; }
        .bg-primary { background-color: var(--bs-primary) !important; }
        .site-footer { background-color: var(--bs-footer-bg); }
        body { font-family: 'Vazirmatn', sans-serif; }

        @include('frontend.partials._general_layout_styles')
        @include('frontend.partials._share_icons_styles')
        @include('frontend.partials._header_mobile_nav_styles')
.bs-pat-default { display: contents; }
        .bs-fw-particles { position: absolute; inset: 0; z-index: 0; pointer-events: none; } .bs-fw-particles[hidden] { display: none; }
        .bs-fdiv { line-height: 0; margin-bottom: -1px; overflow: hidden; } .bs-fdiv-top { position: relative; z-index: 2; }
        /* «پاورقی ‹ جداکننده» روی لبه‌ی بالای <footer> (مدل Elementor): پاورقی stacking context می‌شه تا شکل (z-index:-1) بالای
           پس‌زمینه‌ی پاورقی و زیر محتوا رنگ بشه؛ «اولویت بالا؟» ⇒ بالای محتوا */
        .site-footer:has(> .bs-fdiv-edge > .bs-fdiv) { position: relative; isolation: isolate; }
        .bs-fdiv-edge { position: absolute; top: -1px; left: 0; right: 0; z-index: -1; pointer-events: none; overflow: hidden; }
        .bs-fdiv-edge:has(> .bs-fdiv-top) { z-index: 2; }
        /* «پاورقی ‹ نوار بالا/پائین» همرنگ پاورقی (تصمیم کاربر ۲۰۲۶-۱۰-۱۷) — :where تا کاشی‌های GSE «کانتینر/ردیف داخلی» همیشه
           غالب باشن. رنگ متن از حالت رنگی data-bs-theme (App\Support\FooterBars::theme) */
        :where(.bsc-bar-foottop, .bsc-bar-footbtm) { background-color: var(--bs-footer-bg); color: var(--bs-body-color); }
        /* پاورقی چسبیده به ته پنجره در صفحه‌های کوتاه (sticky footer، تصمیم کاربر ۲۰۲۶-۱۰-۱۷): بسته‌بندی صفحه حداقل یک پنجره
           (منهای نوار ادمین سراسری و نوار ناوبری موبایل که بیرون از اون فضا می‌گیرن) و <main> فضای خالی رو پر می‌کنه. */
        #bsc-layout-wrap { display: flex; flex-direction: column; min-height: calc(100vh - var(--bsc-admin-bar, 0px)); }
        #bsc-layout-wrap > main { flex: 1 0 auto; }
        @media (max-width: 991.98px) { body:has(.bs-mn:not([hidden])) #bsc-layout-wrap { min-height: calc(100vh - var(--bsc-admin-bar, 0px) - var(--bs-mn-h, 64px)); } }
        /* «پاورقی ‹ ابزارک‌ها ‹ ستون‌ها»: خونه‌ی خالی جای خودش رو نگه می‌داره (App\Support\FooterWidgetsLayout::slots)، جز موبایل که
           ستون‌ها زیر هم‌ان و خونه‌ی خالی فقط فاصله‌ی ۲۴px (gy-4) اضافه می‌ساخت */
        @media (max-width: 767.98px) { #bsFooterRow > .bs-fw-col[data-fw-empty] { display: none; } }
        @include('frontend.partials._header_extra_styles')
        @include('frontend.partials._header_title_breadcrumb_styles')
        /* «سربرگ ‹ موبایل» و منوی کشویی موبایل */
        :where(.bs-mm-item) { color: var(--bs-body-color); } :where(.bs-mm-sub) { color: var(--bs-secondary-color); }
        .bs-mm-plain .bs-share-icon { border-color: transparent; }
        .bsc-bar-mobilehdr { border-bottom: 1px solid var(--bs-border-color); }
        /* المان‌های نوار سربرگ/پاورقی: منو، جستجو، دکمه، شبکه‌های اجتماعی، سبد خرید */
        .bsc-el-social-link { color: inherit; text-decoration: none; }
@include('frontend.partials._header_social_styles')
        .bsc-el-divider { display: inline-block; background: currentColor; opacity: .35; }
        /* «آیکون»/«زیرنویس» آیتم‌های منو (bs_menu_label_html) */
        .bs-menu-icon { margin-inline-end: .4em; }
        .bs-menu-label { display: inline-flex; flex-direction: column; vertical-align: middle; line-height: 1.25; }
        .bs-menu-sub { font-size: .72em; font-weight: 400; opacity: .7; }
        /* منوی نوارها: «جداکننده منو» دلخواه، «شاخص»/«شاخص داخلی» دلخواه به‌جای فلش، «شکل» پشت آیتم هاور/صفحه‌ی فعلی */
        .bsc-el-menu-sep { display: flex; align-items: center; opacity: .5; }
        /* المان «جستجو»: دسته‌ها، نتایج زنده، تمام صفحه (App\Support\HeaderSearchForm) */
        .bsc-el-search-box { position: relative; }
        .bsc-el-search-cat { width: auto; max-width: 150px; flex: none; }
        .bsc-el-search-results { top: 100%; inset-inline-start: 0; width: 100%; min-width: 280px; max-height: 360px; overflow-y: auto; margin-top: 4px; }
        .bsc-el-search-results .bsc-el-search-result { white-space: normal; }
        .bsc-el-search-thumb { width: 36px; height: 36px; object-fit: cover; border-radius: 4px; flex: none; }
        .bsc-el-search-post-icon { width: 36px; text-align: center; font-size: 18px; opacity: .6; flex: none; }
        .bsc-el-search-full-inner { max-width: 720px; }
        .bsc-el-search-full .bsc-el-search-input { font-size: 1.25rem; padding: .6rem 1rem; }
        .bsc-el-menu.bsc-ind-custom .nav-link.dropdown-toggle::after, .bsc-el-menu.bsc-inner-ind-custom .bsc-el-sub-toggle::after { display: none; }
        .bsc-el-menu .bs-menu-ind { margin-inline-start: .35em; font-size: .8em; }
        .bsc-el-menu > .nav-item > .nav-link { position: relative; z-index: 0; }
        .bsc-el-menu > .nav-item > .nav-link::before { content: ""; position: absolute; inset: 0; z-index: -1; opacity: 0; transition: opacity .2s; pointer-events: none; }
        .bsc-el-menu > .nav-item > .nav-link:hover::before, .bsc-el-menu > .nav-item > .nav-link[aria-current="page"]::before, .bsc-el-menu > .nav-item > .nav-link.show::before { opacity: 1; }
        /* «سبد خرید کشویی» المان سبد خرید نوارها (App\Support\BarMiniCart) */
        .bsc-el-cart-dropdown { width: 300px; max-width: 90vw; }
        .bsc-mc-list { max-height: 320px; overflow-y: auto; }
        .bsc-mc-item + .bsc-mc-item { border-top: 1px solid rgba(0,0,0,.08); }
        .bsc-mc-img { width: 48px; height: 48px; object-fit: cover; border-radius: 6px; flex: none; background: #f1f5f9; }
        .bsc-mc-body { min-width: 0; flex: 1; }
        /* «سطح سوم» المان «منو» نوارها (bs_bar_menu_child_html): منوی کناری با هاور/فوکوس، سمت پایان (RTL ⇒ چپ) */
        .bsc-el-sub { position: relative; }
        .bsc-el-sub-toggle { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
        .bsc-el-sub-toggle::after { transform: rotate(90deg); }
        .bsc-el-menu .bsc-el-level3 { position: absolute; top: 0; inset-inline-start: 100%; margin: 0; } /* navbar-nav منوی آبشاری رو static می‌کنه */
        .bsc-el-sub:hover > .bsc-el-level3, .bsc-el-sub:focus-within > .bsc-el-level3 { display: block; }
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
        /* «بازگشت به بالا» فقط بعد از ۳۰۰px اسکرول (تصمیم کاربر ۲۰۲۶-۱۰-۱۷، روش مرسوم) — جاش می‌مونه تا دکمه‌ی تماس بالاش
           جابه‌جا نشه؛ visibility ⇒ پنهانش با Tab هم فوکوس نمی‌گیره. کلاس .bs-fx-scrolled: frontend/partials/_footer_extra.blade.php */
        .bs-fx-backtotop { transition: opacity .2s, visibility .2s; }
        .bs-fx:not(.bs-fx-scrolled) .bs-fx-backtotop { opacity: 0; visibility: hidden; pointer-events: none; }
        @include('frontend.partials._header_sticky_styles')
        @include('frontend.partials._page_loading_styles')
        /* «پیغام کوکی» — CSS در frontend/partials/_cookie_consent.blade.php */
        @include('frontend.partials._general_layout_width_styles')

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
        /* 🐛 «سربرگ ‹ نوار بالا»: سه ناحیه همیشه رندر می‌شن (ظرف پیش‌نمایش زنده) ولی وقتی هیچ‌کدوم المانی ندارن، padding
           همین نوار یک نوار خالی ۱۲px بالای همه‌ی صفحه‌ها می‌ساخت (با رنگ کاشی «کانتینر»، رنگی). با اولین المان (سایت یا
           پیش‌نمایش) خودکار ظاهر می‌شه. بقیه‌ی نوارها وقتی خالی‌ان اصلاً رندر نمی‌شن (bs_render_bar) / bscBarVisibility. */
        .bsc-topbar:not(.bsc-bar):not(:has(> .bsc-topbar-zone > *)) { display: none; }
        /* 🐛 «سربرگ ‹ سربرگ (اصلی)» + «سربرگ (موبایل)» هر دو با المان ⇒ سربرگ دوتایی بود: دسکتاپ نوار اصلی + navbar پیش‌فرض
           (کلاس d-lg-block با !important بر style="display:none" غلبه می‌کرد)، موبایل نوار موبایل + نوار اصلی (دو لوگو، دو
           دکمه‌ی منو). قاعده (همون bscBarVisibility پیش‌نمایش): نوار اصلی با المان جای navbar رو می‌گیره؛ زیر lg، نوار موبایل
           با المان جای همه رو. با :has هم روی سایت هم پیش‌نمایش زنده یکسان. */
        .bsc-main-header:has(> .bsc-bar-main .bsc-topbar-zone > *) > nav.navbar { display: none !important; }
        @media (max-width: 991.98px) {
            .bsc-main-header:has(.bsc-bar-mobilehdr .bsc-topbar-zone > *) > :is(.bsc-bar-main, .bsc-main-toggler) { display: none !important; }
            /* «سربرگ ‹ سربرگ (نوار پائین)» (تصمیم کاربر ۲۰۲۶-۱۰-۱۶): زیر lg، سربرگ موبایلِ دارای المان جای نوار پائین رو هم می‌گیره */
            #bsHdrDefault:has(.bsc-bar-mobilehdr .bsc-topbar-zone > *) > .bsc-bar-bottombar { display: none !important; }
        }
        /* دکمه‌ی منوی هر نوار فقط وقتی همون نوار المان داره (نوار در پیش‌نمایش خالی بشه ⇒ دکمه‌ش هم نره کنار دکمه‌ی navbar) */
        .bsc-main-header:not(:has(> .bsc-bar-main .bsc-topbar-zone > *)) > .bsc-main-toggler,
        .bsc-mob-wrap:not(:has(.bsc-topbar-zone > *)) { display: none !important; }
        .bsc-topbar-left { grid-column: 1; justify-self: start; }
        .bsc-topbar-center { grid-column: 2; justify-self: center; }
        .bsc-topbar-right { grid-column: 3; justify-self: end; }
        .bsc-bar .bsc-topbar-zone:nth-child(1) { grid-column: 1; justify-self: start; }
        .bsc-bar .bsc-topbar-zone:nth-child(2) { grid-column: 2; justify-self: center; }
        .bsc-bar .bsc-topbar-zone:nth-child(3) { grid-column: 3; justify-self: end; }
        .bsc-topbar-el { display: flex; align-items: center; gap: 8px; }
        .bsc-topbar-el-logo img { display: block; }
        /* «سربرگ ‹ لوگو» (تصمیم صریح کاربر، ۲۰۲۶-۱۰-۱۶): المان لوگو/لوگوی جایگزین بدون «اندازه» ⇒ حداکثر
           ارتفاع ۴۴px، همون سقف navbar-brand (قبلاً اندازه‌ی واقعی فایل، که با آپلود واقعی تا ۸۰۰px می‌شد).
           specificity صفر ⇒ «اندازه» (inline) و کاشی GSE «طرح» همیشه غالب‌اند. */
        :where(.bsc-topbar-el-logo, .bsc-topbar-el-logo-alt) > img:where(:not([style*="height"])) { max-height: 44px; width: auto; }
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
    @if(\App\Support\CustomCodes::css() !== '')
        <style id="bsc-custom-codes-css">{!! \App\Support\CustomCodes::css() !!}</style>
    @endif
    @if($bsCustomCss !== '')
        <style id="bsc-custom-css">{!! $bsCustomCss !!}</style>
    @endif
    @stack('styles')
    {!! \App\Support\CustomCodes::beforeHead() !!}
    {{-- «تایپوگرافی» — @font-face فونت‌های دلخواه + فونت‌های گوگل (اگر روشن) — App\Support\CustomFonts --}}
    {!! \App\Support\CustomFonts::headHtml() !!}
    @include('frontend.partials._cookie_consent_head')
    @include('frontend.partials._delay_render_core')
    @include('frontend.partials._mega_menu_assets')
    @include('frontend.partials._logo_slogan_assets')
    @include('frontend.partials._offcanvas_widgets_assets')
    @include('frontend.partials._header_search_assets')
    @include('frontend.partials._header_hidden_panel_assets')
    @include('frontend.partials._quick_contact_assets')
</head>
<body class="bs-theme layout-{{ $bsLayoutMode }}{{ $bsSiteWidthOn ? ' bsc-site-width' : '' }}{{ $bsStickySidebar ? ' bsc-sticky-sidebar' : '' }}{{ $bsNoResponsive ? ' bsc-no-responsive' : '' }}{{ \App\Support\HeaderSticky::mainClass() }}{{ \App\Support\TitleBreadcrumb::bodyClasses() }}{{ \App\Support\HeaderExtra::bodyClasses() }}{{ \App\Support\HeaderSticky::topClass() }}{{ \App\Support\HeaderSticky::botClass() }}{{ \App\Support\HeaderSticky::smartClass() }}{{ \App\Support\HeaderSticky::mobileClass() }}{{ \App\Support\HeaderSocial::bodyClasses() }}" style="--bsc-site-width: {{ $bsSiteWidth }}px">

@if(\App\Support\PageLoading::enabled())
    @include('frontend.partials._page_loading')
@endif
{{-- «عمومی ‹ پیغام کوکی» — رضایت کوکی GDPR (App\Support\CookieConsent) --}}
@include('frontend.partials._cookie_consent')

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
/* المان «جستجو» نوارها — آینه‌ی App\Support\HeaderSearchForm (فقط محصولات/دسته‌ها/ایجکس/پرطرفدارها) */
var BSC_SHOP_SEARCH_URL = @json(function_exists('module_active') && module_active('shop') && \Illuminate\Support\Facades\Route::has('shop.index') ? route('shop.index') : '');
var BSC_SEARCH_CATS = @json(\App\Support\HeaderSearchForm::categories());
var BSC_SEARCH_LIVE_URL = @json(route('bsc.search'));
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
var BSC_COMPARE_COUNT = @json(\App\Support\BarMiniCart::compareCount()); // 🐛 قبلاً شمارنده‌ی «مقایسه» همیشه ۰ بود
var BSC_PAGE_URL = @json(url('/_bsc/page'));
var BSC_FOOTER_THEME = @json(\App\Support\FooterBars::theme()); // حالت رنگی نوارهای بالا/پائین پاورقی (آینه‌ی FooterBars::render)
var BSC_PARTICLES_URL = @json(\Illuminate\Support\Facades\Vite::asset('resources/js/bs-particles.js'));
var BSC_SHAPES_URL = @json(url('/_bsc/shapes'));
@include('frontend.partials._builder_runtime_preview')
var BSC_CART_URL = @json(\Illuminate\Support\Facades\Route::has('shop.cart.index') ? route('shop.cart.index') : '#');
/* «سبد خرید کشویی» (App\Support\BarMiniCart): محتوای همه‌ی مینی‌سبدهای نوارها رو از سرور تازه کن —
   با هر بار باز شدن (بعد از «افزودن به سبد» با AJAX کهنه نمونه) و در پیش‌نمایش زنده بعد از ساخت المان */
var BSC_MINI_CART_URL = @json(route('bsc.mini-cart'));
function bscMiniCartRefresh() {
    // هر نوع (cart / wishlist / compare) یک درخواست، همه‌ی جعبه‌های همون نوع با هم
    var kinds = {};
    document.querySelectorAll('[data-bsc-mini-cart]').forEach(function (b) { var k = b.getAttribute('data-bsc-mini-cart') || 'cart'; (kinds[k] = kinds[k] || []).push(b); });
    Object.keys(kinds).forEach(function (k) {
        fetch(BSC_MINI_CART_URL + '?kind=' + encodeURIComponent(k), { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.ok ? r.text() : null; })
            .then(function (html) { if (html !== null) kinds[k].forEach(function (b) { b.innerHTML = html; }); })
            .catch(function () {});
    });
}
document.addEventListener('show.bs.dropdown', function (e) { if (e.target.closest && e.target.closest('.bsc-el-cart-dd')) bscMiniCartRefresh(); });
/* «جستجو ایجکس؟» المان جستجوی نوارها — نتایج زنده زیر ورودی (App\Support\HeaderSearchForm::results، /_bsc/search) */
(function () {
    var timer = null, seq = 0;
    function liveForm(el) { return el && el.closest ? el.closest('form[data-bsc-live]') : null; }
    function run(form) {
        var box = form.querySelector('.bsc-el-search-results'), q = (form.querySelector('input[name="q"]').value || '').trim();
        if (!box) return;
        if (q.length < 2) { box.classList.remove('show'); box.innerHTML = ''; return; }
        var cat = form.querySelector('select[name="category"]'), my = ++seq;
        var url = BSC_SEARCH_LIVE_URL + '?q=' + encodeURIComponent(q) + '&p=' + form.getAttribute('data-products') + '&n=' + form.getAttribute('data-count') + '&ni=' + form.getAttribute('data-noimg') + '&ph=' + encodeURIComponent(form.getAttribute('data-ph') || '') + (cat && cat.value ? '&category=' + encodeURIComponent(cat.value) : '');
        fetch(url, { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.ok ? r.text() : ''; })
            .then(function (html) { if (my !== seq) return; box.innerHTML = html; box.classList.toggle('show', html !== ''); })
            .catch(function () {});
    }
    document.addEventListener('input', function (e) { var f = liveForm(e.target); if (!f || e.target.name !== 'q') return; clearTimeout(timer); timer = setTimeout(function () { run(f); }, 250); });
    document.addEventListener('change', function (e) { var f = liveForm(e.target); if (f && e.target.name === 'category') run(f); });
    document.addEventListener('click', function (e) { document.querySelectorAll('.bsc-el-search-results.show').forEach(function (b) { if (!b.closest('form').contains(e.target)) b.classList.remove('show'); }); });
})();
var BSC_CART_COUNT = @json($bscCartCount);
@include('frontend.partials._header_social_preview')
@include('frontend.partials._header_custom_sticky_preview')
var BSC_MENUS = @json($bscMenus);
@include('frontend.partials._header_logo_preview')
@include('frontend.partials._general_colors_preview')
@include('frontend.partials._general_layout_preview')
@include('frontend.partials._page_loading_preview')
@include('frontend.partials._page_404_preview')
@include('frontend.partials._share_icons_preview')
@include('frontend.partials._custom_codes_preview')
@include('frontend.partials._white_label_preview')
@include('frontend.partials._seo_labels_preview')
@include('frontend.partials._typography_preview')
@include('frontend.partials._header_sticky_preview')
@include('frontend.partials._header_mobile_preview')
@include('frontend.partials._header_extra_preview')
@include('frontend.partials._header_mobile_nav_preview')
@include('frontend.partials._header_title_breadcrumb_preview')
@include('frontend.partials._footer_widgets_preview')
@include('frontend.partials._footer_extra_preview')
@include('frontend.partials._blog_archive_settings_preview')
@include('frontend.partials._blog_single_settings_preview')
@include('frontend.partials._project_archive_settings_preview')
@include('frontend.partials._project_single_settings_preview')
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
/** فهرست سلکتور جداشده با کاماهای سطح بالا — آینه‌ی JS bs_split_selector_list (app/helpers.php). */
function bscSplitSelectorList(sel) {
    var out = [], depth = 0, buf = '';
    String(sel).split('').forEach(function (ch) {
        if (ch === '(') depth++; else if (ch === ')') depth--;
        if (ch === ',' && depth === 0) { out.push(buf.trim()); buf = ''; } else buf += ch;
    });
    if (buf.trim() !== '') out.push(buf.trim());
    return out;
}
function bsGlobalStyleCssJs(rawData, selector) {
    var data = bsNormalizeStyleData(JSON.parse(JSON.stringify(rawData || {})));
    function renderState(state, pseudo, important) {
        function wrap(decls) {
            return (important ? decls.map(function (d) { return d + ' !important'; }) : decls).join(';');
        }
        // فقط کاماهای سطح بالا (نه داخل :is(...)/:not(...)) — آینه‌ی bs_split_selector_list
        var targetSelector = pseudo === '' ? selector : bscSplitSelectorList(selector).map(function (s) { return s + pseudo; }).join(', ');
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
    sidebar_style: '.bs-sbl-col', widgets_style: ':where(.bs-sbl-col) [data-widget-id]',
    menus_style: '.navbar-nav .nav-link',
    h1_style: 'h1', h2_style: 'h2', h3_style: 'h3', h4_style: 'h4', h5_style: 'h5', h6_style: 'h6',
    paragraphs_style: 'p', logo_style: '.navbar-brand img, .bsc-topbar-el-logo img', logo_alt_text_style: '.bsc-topbar-el-logo-alt img',
    topbar_el_logo_slogan_style: '.bsc-topbar-logo-slogan',
    share_title_style: '.bs-share-title', share_container_style: '.bs-share', share_icons_style: '.bs-share-icon', social_icons_style: '.bsc-el-social-link, .bs-mm-social .bs-share-icon', social_container_style: '.bsc-el-social, .bs-mm-social', share_inline_title_style: '.bs-share-inline-title',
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
    project_single_container_style: '#bsProjSingle',
    project_single_title_style: '.bs-proj-s-title',
    project_single_date_style: '.bs-proj-s-date',
    project_single_image_style: '.bs-proj-s-image',
    project_single_meta_style: '.bs-proj-s-meta',
    project_single_meta_icon_style: '.bs-proj-s-meta-icon',
    project_single_nav_container_style: '.bs-proj-s-nav',
    project_single_nav_icons_style: '.bs-proj-s-nav-icon',
    project_single_nav_titles_style: '.bs-proj-s-nav-title',
    project_single_nav_subtitle_style: '.bs-proj-s-nav-subtitle',
    project_single_related_container_style: '#bsPsRelated',
    project_single_related_title_style: '#bsPsRelatedTitle',
    project_single_related_posts_style: '.bs-proj-s-rel-post',
    project_single_related_images_style: '.bs-proj-s-rel-image',
    project_single_related_titles_style: '.bs-proj-s-rel-title',
    project_single_related_meta_style: '.bs-proj-s-rel-meta',
};
Object.assign(BSC_GSE_SELECTORS, @json(\App\Support\Typography::gseSelectors())); // «تایپوگرافی» — عنوان‌ها/H1..H6 (App\Support\Typography)
Object.assign(BSC_GSE_SELECTORS, @json(bs_bar_gse_selectors()));
Object.assign(BSC_GSE_SELECTORS, @json(\App\Support\HeaderSticky::gseSelectors())); // «سربرگ ‹ سربرگ (چسبان)» ‹ کاشی‌های «طرح»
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
/* «وبلاگ ‹ صفحه جستجو» — آینه‌ی JS منطق search/index.blade.php (بدون ذخیره)؛ تابع جدا تا «~ پیش‌فرض ~» با
   bscSbResolve دوباره‌اجراپذیر باشد. */
function bscBlogSearchPreview(sr) {
    sr = bscSbResolve(sr, bscBlogSearchPreview);
    var srCt = document.getElementById('bsBlogSearch'), srPf = document.getElementById('bsBlogSearchPrefix');
    if (srCt && sr.sidebar) {
        srCt.className = sr.sidebar === 'full-width' ? 'container-fluid px-4 py-4' : 'container py-4';
        srCt.style.maxWidth = (sr.sidebar === 'full-width' || /^(right|left|both)/.test(sr.sidebar)) ? '' : '800px';
        bscApplyBlogSidebar(sr.sidebar);
    }
    if (srPf) srPf.textContent = (sr.prefix || '').trim() || 'نتایج جستجو برای';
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
/* آینه‌ی bs_bar_menu_extras() + همون ساختار رندر PHP منوی نوارها: جداکننده بین آیتم‌های سطح ۱، متن/آیکون
   دلخواه «شاخص» (دکمه‌های آبشاری و مگامنو) و «شاخص داخلی» (زیرمنوهای دارای سطح سوم) — روی DOM موجود */
var BSC_BAR_MENU_EXTRAS = @json($bscBarMenuExtras);
function bscApplyBarMenuExtras(prefix, root) {
    var x = BSC_BAR_MENU_EXTRAS[prefix] || { divider: '', indicator: '', inner: '' };
    var scope = root || (prefix === 'topbar' ? document.querySelector('.bsc-topbar:not(.bsc-bar)') : document.querySelector('[data-bsc-bar="' + prefix + '"]'));
    if (!scope) return;
    scope.querySelectorAll('ul.bsc-el-menu').forEach(function (ul) {
        ul.querySelectorAll('.bsc-el-menu-sep, .bs-menu-ind').forEach(function (n) { n.remove(); });
        ul.classList.remove('bsc-ind-custom', 'bsc-inner-ind-custom');
        if (x.indicator) ul.classList.add('bsc-ind-custom');
        if (x.inner) ul.classList.add('bsc-inner-ind-custom');
        var tops = Array.prototype.filter.call(ul.children, function (li) { return li.tagName === 'LI'; });
        if (x.divider) tops.slice(1).forEach(function (li) { li.insertAdjacentHTML('beforebegin', '<li class="bsc-el-menu-sep" aria-hidden="true">' + x.divider + '</li>'); });
        if (x.indicator) tops.forEach(function (li) { var a = li.querySelector(':scope > a.nav-link.dropdown-toggle'); if (a) a.insertAdjacentHTML('beforeend', '<span class="bs-menu-ind">' + x.indicator + '</span>'); });
        if (x.inner) ul.querySelectorAll('a.bsc-el-sub-toggle').forEach(function (a) { a.insertAdjacentHTML('beforeend', '<span class="bs-menu-ind">' + x.inner + '</span>'); });
    });
}
/* آینه‌ی bs_menu_is_current(): آیتم صفحه‌ی فعلی (برای «شکل» آیتم فعال) */
function bscMenuIsCurrent(url) {
    if (!url || url === '#') return false;
    try { var u = new URL(url, location.href); return u.host === location.host && u.pathname.replace(/^\/+|\/+$/g, '') === location.pathname.replace(/^\/+|\/+$/g, ''); } catch (e) { return false; }
}
/* آینه‌ی bs_menu_label_html() (app/helpers.php): برچسب آیتم منو + «آیکون»/«زیرنویس» اختیاری خودِ آیتم */
function bscMenuLabelHtml(m) {
    var E = function (v) { return String(v == null ? '' : v).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#039;'); };
    var icon = String(m.icon || '').trim(), sub = String(m.subtitle || '').trim();
    return (icon ? '<i class="' + E(icon) + ' bs-menu-icon" aria-hidden="true"></i>' : '') + (sub ? '<span class="bs-menu-label">' + E(m.label || '') + '<small class="bs-menu-sub">' + E(sub) + '</small></span>' : E(m.label || ''));
}
/* آینه‌ی bs_menu_link_attrs() (app/helpers.php): target/rel + صفت عنوان + کلاس CSS دلخواه آیتم منو */
function bscMenuLinkAttrs(m, baseClass) {
    var E = function (v) { return String(v == null ? '' : v).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#039;'); };
    var custom = String((m && m.css_class) || '').trim();
    var cls = (String(baseClass || '').trim() + (custom !== '' ? ' ' + custom : '')).trim();
    var html = cls !== '' ? ' class="' + E(cls) + '"' : '';
    if (m && m.target === '_blank') html += ' target="_blank" rel="noopener noreferrer"';
    var title = String((m && m.title_attr) || '').trim();
    if (title !== '') html += ' title="' + E(title) + '"';
    return html;
}
/* آینه‌ی bs_bar_menu_child_html() (app/helpers.php): زیرمنوی المان «منو» + «سطح سوم» و «شاخص داخلی» */
function bscBarMenuChildHtml(c) {
    var E = function (v) { return String(v == null ? '' : v).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#039;'); };
    var a = '<a href="' + E(c.url || '#') + '"' + bscMenuLinkAttrs(c, 'dropdown-item') + '>' + bscMenuLabelHtml(c) + '</a>';
    if (!c.children || !c.children.length) return '<li>' + a + '</li>';
    var h = '<li class="bsc-el-sub"><a href="' + E(c.url || '#') + '"' + bscMenuLinkAttrs(c, 'dropdown-item dropdown-toggle bsc-el-sub-toggle') + '>' + bscMenuLabelHtml(c) + '</a><ul class="dropdown-menu bsc-el-level3">';
    c.children.forEach(function (g) { g = g || {}; h += '<li><a href="' + E(g.url || '#') + '"' + bscMenuLinkAttrs(g, 'dropdown-item') + '>' + bscMenuLabelHtml(g) + '</a></li>'; });
    return h + '</ul></li>';
}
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
    // «لوگوی جایگزین» بی‌تصویر ⇒ فقط راهنمای مدیر، وگرنه هیچی (آینه‌ی bs_render_topbar_element)
    if (type === 'logo-alt' && !logoAltUrl) return BSC_LOGO_ALT_HINT ? wrap('bsc-topbar-el-logo-alt', '<span class="bsc-topbar-el-logo-alt-text">' + E(BSC_LOGO_ALT_HINT) + '</span>') : '';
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
                mh += '<li class="nav-item dropdown"><a href="' + E(m.url || '#') + '"' + bscMenuLinkAttrs(m, 'nav-link dropdown-toggle') + ' role="button" data-bs-toggle="dropdown" aria-expanded="false">' + bscMenuLabelHtml(m) + '</a><ul class="dropdown-menu">';
                m.children.forEach(function (c) { mh += bscBarMenuChildHtml(c || {}); });
                mh += '</ul></li>';
            } else mh += '<li class="nav-item"><a href="' + E(m.url || '#') + '"' + bscMenuLinkAttrs(m, 'nav-link') + (bscMenuIsCurrent(m.url) ? ' aria-current="page"' : '') + '>' + bscMenuLabelHtml(m) + '</a></li>';
        });
        return wrap('bsc-el-menu-wrap', mh + '</ul>');
    }
    if (type === 'search') {
        var sicon = (item.searchIcon || '').trim() || 'fa-solid fa-magnifying-glass';
        var stitle = (item.searchTitle || '').trim() || 'جستجو...';
        var ssize = item.iconSize && item.iconSize.value !== undefined ? item.iconSize.value : '';
        // آینه‌ی HeaderSearchForm::elementForm()/trending()
        var sProd = (item.onlyProducts === undefined || item.onlyProducts === null ? true : !!item.onlyProducts) && !!BSC_SHOP_SEARCH_URL;
        var sAjax = item.ajaxSearch === undefined || item.ajaxSearch === null ? true : !!item.ajaxSearch;
        var sAction = sProd ? BSC_SHOP_SEARCH_URL : BSC_SEARCH_URL;
        var sCat = '';
        if (sProd && (item.categorySelect === undefined || item.categorySelect === null ? true : !!item.categorySelect) && BSC_SEARCH_CATS.length) {
            sCat = '<select name="category" class="form-select form-select-sm bsc-el-search-cat" aria-label="دسته‌بندی"><option value="">همه‌ی دسته‌ها</option>';
            BSC_SEARCH_CATS.forEach(function (c) { sCat += '<option value="' + E(c.slug) + '">' + E(c.name) + '</option>'; });
            sCat += '</select>';
        }
        var sCount = parseInt(item.ajaxCount, 10) || 0; sCount = sCount > 0 ? Math.min(sCount, 20) : 5;
        var sLive = sAjax ? ' data-bsc-live="1" data-products="' + (sProd ? '1' : '0') + '" data-count="' + sCount + '" data-noimg="' + (item.noImage ? '1' : '0') + '" data-ph="' + E(String(item.placeholderIcon || '').trim()) + '"' : '';
        var form = '<form action="' + E(sAction) + '" method="GET" class="bsc-el-search-box d-flex align-items-center gap-1" role="search"' + sLive + '><span class="bsc-el-search-input-icon"><i class="fa-solid fa-magnifying-glass"></i></span>' + sCat + '<input type="search" name="q" class="form-control form-control-sm bsc-el-search-input" placeholder="' + E(stitle) + '"' + (sAjax ? ' autocomplete="off"' : '') + '>' + (sAjax ? '<div class="dropdown-menu bsc-el-search-results"></div>' : '') + '</form>';
        var st = item.searchType || 'dropdown';
        if (st === 'form-1' || st === 'form-2') return wrap('bsc-el-search', form);
        var sTerms = String(item.trendItems || '').replace(/،/g, ',').split(',').map(function (t) { return t.trim(); }).filter(Boolean), sTrend = '';
        if (sTerms.length) {
            var rawEnc = function (v) { return encodeURIComponent(v).replace(/[!'()*]/g, function (c) { return '%' + c.charCodeAt(0).toString(16).toUpperCase(); }); };
            sTrend = '<div class="bsc-el-search-trend d-flex flex-wrap align-items-center gap-2 mt-2"><span class="bsc-el-search-trend-title small text-muted">' + E(String(item.trendTitle || '').trim() || 'جستجوهای پرطرفدار') + '</span>';
            sTerms.forEach(function (t) { sTrend += '<a class="bsc-el-search-trend-item ' + (item.trendingStyling ? 'btn btn-sm btn-light rounded-pill' : 'small') + '" href="' + E(sAction + '?q=' + rawEnc(t)) + '">' + E(t) + '</a>'; });
            sTrend += '</div>';
        }
        var sIconHtml = '<i class="' + E(sicon) + '"' + (ssize !== '' ? ' style="font-size:' + E(ssize) + 'px"' : '') + '></i>';
        if (st === 'fullscreen') {
            var mid = 'bscSearchFull-' + String(item.id || 'x').replace(/[^A-Za-z0-9_-]/g, '');
            return wrap('bsc-el-search', '<button type="button" class="btn btn-link p-0 bsc-el-search-icon" data-bs-toggle="modal" data-bs-target="#' + mid + '">' + sIconHtml + '</button>'
                + '<div class="modal fade bsc-el-search-full" id="' + mid + '" tabindex="-1" aria-label="جستجو" aria-hidden="true"><div class="modal-dialog modal-fullscreen"><div class="modal-content">'
                + '<div class="modal-header border-0"><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="بستن"></button></div>'
                + '<div class="modal-body d-flex align-items-center justify-content-center"><div class="bsc-el-search-full-inner w-100">' + bsHeaderSearchDeferred(form + sTrend) + '</div></div>'
                + '</div></div></div>');
        }
        var sbtn = '<button type="button" class="btn btn-link p-0 bsc-el-search-icon" data-bs-toggle="dropdown" aria-expanded="false">' + sIconHtml + '</button>';
        return wrap('bsc-el-search', '<div class="dropdown">' + sbtn + '<div class="dropdown-menu p-2" style="min-width:240px">' + bsHeaderSearchDeferred(form + sTrend) + '</div></div>'); // «فرم جستجوی سربرگ» — آینه‌ی HeaderSearchForm::hidden()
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
            links += '<a' + (n.link ? ' href="' + E(n.link) + '" target="_blank" rel="noopener"' : '') + ' class="bsc-el-social-link" title="' + E(n.title || '') + '"' + (n.title ? ' aria-label="' + E(n.title) + '"' : '') + '>' + ih + '</a>'; // بدون لینک ⇒ بدون href (کلیک بی‌اثر)؛ aria-label = عنوان (آینه‌ی helpers)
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
        var wpos = item.countPosition || 'default', wcnt = wl ? BSC_WISHLIST_COUNT : BSC_COMPARE_COUNT;
        var wb = wpos === 'disabled' ? '' : '<span class="bsc-el-cart-count badge rounded-pill bg-primary bsc-cnt-' + E(wpos) + '" style="' + (wcnt > 0 ? '' : 'display:none') + '">' + wcnt + '</span>';
        var whref = E(wl ? BSC_WISHLIST_URL : BSC_COMPARE_URL), whint = E(item[wl ? 'shopWishlistHint' : 'shopCompareHint'] || '');
        var winner = '<i class="' + E(wic) + ' bsc-el-cart-icon"></i>' + (wt ? '<span class="bsc-el-cart-title">' + E(wt) + '</span>' : '') + wb;
        if ((item[wl ? 'shopWishlistDisplay' : 'shopCompareDisplay'] || 'link') === 'dropdown') {
            // «نمایش: کشویی» — محتوا از /_bsc/mini-cart?kind=… (همون App\Support\BarMiniCart سایت)
            setTimeout(bscMiniCartRefresh, 0);
            return wrap(wl ? 'bsc-el-wishlist-wrap' : 'bsc-el-compare-wrap', '<div class="dropdown bsc-el-cart-dd"><a href="' + whref + '" class="bsc-el-cart position-relative text-decoration-none d-inline-flex align-items-center gap-1" title="' + whint + '" role="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false">' + winner + '</a><div class="dropdown-menu dropdown-menu-end p-3 bsc-el-cart-dropdown" data-bsc-mini-cart="' + (wl ? 'wishlist' : 'compare') + '"></div></div>');
        }
        return wrap(wl ? 'bsc-el-wishlist-wrap' : 'bsc-el-compare-wrap', '<a href="' + whref + '" class="bsc-el-cart position-relative text-decoration-none d-inline-flex align-items-center gap-1" title="' + whint + '">' + winner + '</a>');
    }
    // shop-cart
    if (!BSC_SHOP_ACTIVE) return '';
    var cicon = (item.shopCartIcon || '').trim() || 'fa-solid fa-cart-shopping';
    var ctitle = (item.shopCartTitle || '').trim();
    var cpos = item.countPosition || 'default';
    var badge = cpos === 'disabled' ? '' : '<span data-bs-cart-count class="bsc-el-cart-count badge rounded-pill bg-primary bsc-cnt-' + E(cpos) + '" style="' + (BSC_CART_COUNT > 0 ? '' : 'display:none') + '">' + BSC_CART_COUNT + '</span>';
    var cinner = '<i class="' + E(cicon) + ' bsc-el-cart-icon"></i>' + (ctitle ? '<span class="bsc-el-cart-title">' + E(ctitle) + '</span>' : '') + badge;
    if ((item.shopCartDisplay || 'link') === 'dropdown') {
        // «نمایش: کشویی» — محتوای منو از /_bsc/mini-cart (همون App\Support\BarMiniCart سایت)، با bscMiniCartRefresh
        setTimeout(bscMiniCartRefresh, 0);
        return wrap('bsc-el-cart-wrap', '<div class="dropdown bsc-el-cart-dd"><a href="' + E(BSC_CART_URL) + '" class="bsc-el-cart position-relative text-decoration-none d-inline-flex align-items-center gap-1" title="' + E(item.shopCartHint || '') + '" role="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false">' + cinner + '</a><div class="dropdown-menu dropdown-menu-end p-3 bsc-el-cart-dropdown" data-bsc-mini-cart></div></div>');
    }
    return wrap('bsc-el-cart-wrap', '<a href="' + E(BSC_CART_URL) + '" class="bsc-el-cart position-relative text-decoration-none d-inline-flex align-items-center gap-1" title="' + E(item.shopCartHint || '') + '">' + cinner + '</a>');
}
/* «پاورقی ‹ الگوی دلخواه»: محتوای الگو داخل نشانه‌ی <footer> (contentinfo) — آینه‌ی bs_pattern_footer_landmark() در app/helpers.php */
function bscFooterLandmark(html) {
    return html.trim() === '' || /<footer[\s>]/i.test(html) ? html : '<footer class="bs-pat-footer">' + html + '</footer>';
}
function bscRenderTopbarZone(zoneEl, items, logoUrl, logoAltUrl, siteName) {
    if (!zoneEl) return;
    var html = '';
    (items || []).forEach(function (item) {
        html += bscRenderTopbarElement(item, logoUrl, logoAltUrl, siteName);
    });
    zoneEl.innerHTML = html;
    // «جداکننده منو»/«شاخص»/«شاخص داخلی» دلخواه همین نوار — آینه‌ی رندر PHP (bs_bar_menu_extras)
    var zBar = zoneEl.closest('[data-bsc-bar]');
    bscApplyBarMenuExtras(zBar ? zBar.getAttribute('data-bsc-bar') : 'topbar', zoneEl);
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
        if (prefix === 'foottop' || prefix === 'footbtm') bar.setAttribute('data-bs-theme', BSC_FOOTER_THEME);
        ['left', 'center', 'right'].forEach(function (z) { var d = document.createElement('div'); d.className = 'bsc-topbar-zone bsc-' + prefix + '-' + z; bar.appendChild(d); });
        var hdr = document.querySelector('.bsc-main-header'), ft = document.querySelector('footer.site-footer');
        // 🐛 قبلاً نوار ساخته‌شده در پیش‌نمایش دکمه‌ی منوی موبایل نداشت (سایت داره) ⇒ همون markup رندر سرور
        // (components/theme/header.blade.php): نوار اصلی + .bsc-main-toggler، نوار موبایل داخل .bsc-mob-wrap با دکمه‌ی خودش
        var bscTog = function (cls) { var t = document.createElement('button'); t.type = 'button'; t.className = 'navbar-toggler ' + cls; t.setAttribute('data-bs-toggle', 'offcanvas'); t.setAttribute('data-bs-target', '#bsMobileMenu'); t.setAttribute('aria-controls', 'bsMobileMenu'); t.setAttribute('aria-label', 'باز کردن منو'); t.innerHTML = '<span class="navbar-toggler-icon"></span>'; return t; };
        if (prefix === 'main' && hdr) { hdr.insertBefore(bar, hdr.firstChild); hdr.insertBefore(bscTog('d-lg-none m-2 bsc-main-toggler'), bar.nextSibling); }
        else if (prefix === 'mobilehdr' && hdr) { var mw = document.createElement('div'); mw.className = 'd-lg-none d-flex align-items-center bsc-mob-wrap'; bar.classList.add('flex-grow-1'); mw.appendChild(bar); mw.appendChild(bscTog('m-2')); hdr.insertBefore(mw, hdr.firstChild); }
        // همون جای رندر واقعی (components/theme/header.blade.php): بعد از #bsMobAfter، نه بلافاصله بعد از <header>
        else if (prefix === 'bottombar' && hdr) { var mobAfter = document.getElementById('bsMobAfter'), anchor = mobAfter || hdr; anchor.parentNode.insertBefore(bar, anchor.nextSibling); }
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
/* آخرین دیتای زنده‌ی هر ناحیه — چون تغییر لوگو باید بلافاصله توی همه‌ی
   ناحیه‌ها (نه فقط navbar-brand) هم منعکس بشه، بدون نیاز به یک پیام جدا
   از پنل برای هر ناحیه.
   🐛 قبلاً فقط ۳ ناحیه‌ی «نوار بالا» دوباره رندر می‌شد؛ المان «لوگو»/«لوگوی
   جایگزین» (و «شبکه‌های اجتماعی») داخل نوارهای اصلی/پائین/موبایل/پاورقی با
   تغییر زنده‌ی لوگو عوض نمی‌شد. حالا هر ناحیه‌ای که دیتاش از پنل رسیده دوباره
   رندر می‌شه؛ ناحیه‌ای که هنوز دیتا نگرفته دست نمی‌خوره (قبلاً با [] اولیه
   محتوای رندر سرور «نوار بالا» تا رسیدن پیام‌های ناحیه پاک می‌شد). */
var bscTopbarZoneData = {};
/* types (اختیاری): فقط ناحیه‌هایی که المانی از این نوع‌ها دارن دوباره رندر می‌شن — وگرنه هر
   کلید‌زدن در عنوان یک شبکه‌ی اجتماعی همه‌ی نوارها رو از نو می‌ساخت (و برگه‌های «الگوی دلخواه»
   داخلشون رو دوباره fetch می‌کرد). */
function bscRerenderTopbarZones(types) {
    Object.keys(bscTopbarZoneData).forEach(function (f) {
        if (types && !(bscTopbarZoneData[f] || []).some(function (it) { return it && types.indexOf(it.type) !== -1; })) return;
        var zp = f.split('_')[0], zn = f.split('_')[1];
        bscRenderTopbarZone(document.querySelector(zp === 'topbar' ? '.bsc-topbar-' + zn : '.bsc-' + zp + '-' + zn), bscTopbarZoneData[f], BSC_LOGO_URL, BSC_LOGO_ALT_URL, BSC_SITE_NAME);
    });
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
        bscGeneralColorsPreview(msg.field, msg.value); // «عمومی ‹ رنگ‌ها و طرح‌ها» — frontend/partials/_general_colors_preview.blade.php
    } else if (msg.field === 'secondary_color') {
        bscGeneralColorsPreview(msg.field, msg.value); // «عمومی ‹ رنگ‌ها و طرح‌ها» — frontend/partials/_general_colors_preview.blade.php
    } else if (msg.field === 'dark_mode') {
        bscGeneralColorsPreview(msg.field, msg.value); // «عمومی ‹ رنگ‌ها و طرح‌ها» — frontend/partials/_general_colors_preview.blade.php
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
        // «وبلاگ ‹ تنظیمات بایگانی» — frontend/partials/_blog_archive_settings_preview.blade.php
        bscBlogArchiveSettingsPreview(msg.value);
    } else if (msg.field === 'blog_single') {
        // «وبلاگ ‹ تنظیمات برای هر نوشته» — frontend/partials/_blog_single_settings_preview.blade.php
        bscBlogSinglePreview(msg.value);
    } else if (msg.field === 'blog_search') {
        bscBlogSearchPreview(msg.value);
    } else if (msg.field === 'custom_css') {
        // یک <style> جدا و مستقل از #bsc-custom-css (که مقدار واقعاً
        // ذخیره‌شده رو داره) — تا پیش‌نمایش زنده هیچ‌وقت اون تگ اصلی رو
        // دستکاری نکنه؛ چون این تگ همیشه بعدش توی <head> میاد، همیشه
        // اولویت بالاتری داره و پیش‌نمایش واقعاً «آخرین حرف» رو می‌زنه.
        bscEnsureLiveStyleTag('pbc-custom-css-live', null).textContent = msg.value || '';
    } else if (msg.field === 'custom_codes_css') {
        bscCustomCodesPreview(msg.field, msg.value); // «عمومی ‹ کدهای دلخواه» — frontend/partials/_custom_codes_preview.blade.php
    } else if (msg.field === 'project_archive') {
        // «پروژه‌ها ‹ تنظیمات بایگانی» — frontend/partials/_project_archive_settings_preview.blade.php
        bscProjectArchiveSettingsPreview(msg.value);
    } else if (msg.field === 'project_single') {
        // «پروژه‌ها ‹ تنظیمات برای هر نوشته» — frontend/partials/_project_single_settings_preview.blade.php
        bscProjectSingleSettingsPreview(msg.value);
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
        bscTitleBarPreview(msg.value);
    } else if (msg.field === 'title_particles') {
        bscTitleParticlesPreview(msg.value);
    } else if (msg.field === 'footer_particles') {
        bscFooterWidgetsParticlesPreview(msg.value);
    } else if (msg.field === 'footer_divider' || msg.field === 'title_divider') {
        var fd = msg.value || {}, isT = msg.field === 'title_divider', fslot = document.getElementById(isT ? 'bsTbDividerSlot' : 'bsFooterDividerSlot'); if (!fslot) return;
        fetch(BSC_SHAPES_URL, { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (shapes) {
            if (!fd.shape || fd.shape === 'disabled' || !shapes[fd.shape]) { fslot.innerHTML = ''; return; }
            var tt = [], tr2 = fd.transform || 'default';
            // پاورقی روی لبه‌ی بالای <footer> (edge 'top' در bs_divider_html): پیش‌فرض قرینه‌ی عمودی، «پائین» برش می‌گردونه
            if (isT ? tr2.indexOf('top') === 0 : tr2.indexOf('bottom') !== 0) tt.push('scaleY(-1)'); if (/flip$/.test(tr2)) tt.push('scaleX(-1)');
            var fw = Math.max(1, Math.min(300, parseInt(fd.width, 10) || 100)), fh = Math.max(0, parseInt(fd.height, 10) || 0);
            // ارتفاع تبلت/موبایل + لایه‌های پشتیِ «رنگ ۲»/«رنگ ۳» — آینه‌ی bs_divider_html/bs_divider_responsive_css (app/helpers.php)
            // تبلت/موبایل خالی = «خودکار» (ارث از اندازه‌ی بزرگ‌تر) — آینه‌ی bs_divider_inherit_value
            var finh = function (v, up) { return v == null || String(v).trim() === '' ? up : Math.max(0, parseInt(v, 10) || 0); };
            var fht = finh(fd.heightTablet, fh), fhm = finh(fd.heightMobile, fht);
            var fid = isT ? 'bsTitleDivider' : 'bsFooterDivider', fpath = bscEscapeHtml(shapes[fd.shape]);
            // آینه‌ی bs_divider_html: رنگ پیش‌فرض = رنگ صفحه (بخش همسایه)؛ عرض > ۱۰۰٪ ⇒ حاشیه‌ی منفی مساوی (بدون اسکرول افقی)
            var fdef = 'var(--bs-body-bg)', fmx = fw > 100 ? (100 - fw) / 2 + '%' : 'auto';
            var flayer = function (c, k) { return c ? '<path d="' + fpath + '" fill="' + bscEscapeHtml(c) + '" transform="scale(1,' + k + ')"/>' : ''; };
            var fcss = (fht !== fh ? '@media (max-width:1024px){#' + fid + '{height:' + fht + 'px!important}}' : '') + (fhm !== fht ? '@media (max-width:767px){#' + fid + '{height:' + fhm + 'px!important}}' : '');
            fslot.innerHTML = '<div id="' + fid + '" class="bs-fdiv' + (fd.priorityTop ? ' bs-fdiv-top' : '') + '" style="height:' + fh + 'px;' + (fd.gap ? (isT ? 'margin-bottom:8px;' : 'margin-top:8px;') : '') + '"><svg viewBox="0 0 1000 100" preserveAspectRatio="none" style="width:' + fw + '%;height:100%;display:block;margin:0 ' + fmx + ';' + (tt.length ? 'transform:' + tt.join(' ') + ';' : '') + '" xmlns="http://www.w3.org/2000/svg">' + flayer(fd.color3, '0.7') + flayer(fd.color2, '0.85') + '<path d="' + fpath + '" fill="' + bscEscapeHtml(fd.color1 || fdef) + '"/></svg></div>' + (fcss ? '<style>' + fcss + '</style>' : '');
        });
    } else if (msg.field === 'menu_effects') {
        bscHeaderExtraMenuEffectsPreview(msg.value);
    } else if (msg.field === 'header_banner') {
        bscHeaderExtraBannerPreview(msg.value);
    } else if (msg.field === 'header_dashboard') {
        bscHeaderExtraDashboardPreview(msg.value);
    } else if (msg.field === 'header_pattern' || msg.field === 'footer_pattern') {
        var pk = msg.field === 'header_pattern' ? 'bsHdr' : 'bsFtr', pv2 = msg.value || {};
        var pd = document.getElementById(pk + 'PatDesk'), pm = document.getElementById(pk + 'PatMob'), pw = document.getElementById(pk + 'Default');
        var pid = function (v) { return String(v || '').indexOf('page:') === 0 ? String(v).slice(5) : ''; };
        // 🐛 پاسخ کهنه (تغییر سریع پشت‌هم، مثلاً با کلیدهای جهت روی دراپ‌داون) قبلاً محتوای جدیدتر رو بازنویسی می‌کرد ⇒ چک seq قبل از نوشتن
        var fill = function (el, id) { if (!el) return Promise.resolve(false); if (!id) { el.innerHTML = ''; return Promise.resolve(false); } return fetch(BSC_PAGE_URL + '/' + encodeURIComponent(id), { credentials: 'same-origin' }).then(function (r) { return r.text(); }).then(function (t) { if (window.bscPatSeq[pk] !== seq) return false; el.innerHTML = pk === 'bsFtr' ? bscFooterLandmark(t) : t; return t.trim() !== ''; }); };
        window.bscPatSeq = window.bscPatSeq || {}; var seq = window.bscPatSeq[pk] = (window.bscPatSeq[pk] || 0) + 1;
        // یک برگه برای هر دو ⇒ یک بار رندر، #…PatDesk بدون کلاس نقطه‌شکست (آینه‌ی components/theme/header.blade.php و
        // frontend/partials/_footer.blade.php؛ idهای تکراری)
        var same = pid(pv2.desktop) !== '' && pid(pv2.desktop) === pid(pv2.mobile);
        Promise.all([fill(pd, pid(pv2.desktop)), fill(pm, same ? '' : pid(pv2.mobile))]).then(function (r) {
            if (!pw || window.bscPatSeq[pk] !== seq) return; // پاسخ کهنه‌ی درخواست قبلی
            if (pd) { pd.classList.toggle('d-none', !same); pd.classList.toggle('d-lg-block', !same); }
            if (same) r[1] = r[0];
            pw.classList.remove('d-none', 'd-lg-none', 'd-lg-block');
            if (r[0] && r[1]) pw.classList.add('d-none'); else if (r[0]) pw.classList.add('d-lg-none'); else if (r[1]) pw.classList.add('d-none', 'd-lg-block');
        });
    } else if (msg.field === 'mobile_nav') {
        bscHeaderMobileNavPreview(msg.value);
    } else if (msg.field === 'mobile_offcanvas') {
        bscHeaderMobileOffcanvasPreview(msg.value);
    } else if (msg.field === 'mobile_header_pattern') {
        bscHeaderMobilePatternPreview(msg.value);
    } else if (msg.field === 'sticky_header') {
        bscHeaderStickyPagePreview(msg.value);
    } else if (msg.field === 'footer_columns') {
        bscFooterWidgetsColumnsPreview(msg.value);
    } else if (msg.field === 'footer_extra') {
        // «پاورقی ‹ پاورقی (تنظیمات بیشتر)» — frontend/partials/_footer_extra_preview.blade.php
        bscFooterExtraPreview(msg.value);
    } else if (msg.field === 'share_icons') {
        bscShareIconsPreview(msg.field, msg.value); // «عمومی ‹ آیکون‌های اشتراک‌گذاری» — frontend/partials/_share_icons_preview.blade.php
    } else if (msg.field === 'page_loading') {
        bscPageLoadingPreview(msg.field, msg.value); // «عمومی ‹ بارگذاری صفحه» — frontend/partials/_page_loading_preview.blade.php
    } else if (msg.field === 'cookie_notice') {
        // «عمومی ‹ پیغام کوکی» — frontend/partials/_cookie_consent.blade.php
        if (window.bscCookiePreview) window.bscCookiePreview(msg.value);
    } else if (msg.field === 'layout_extras') {
        bscGeneralLayoutPreview(msg.field, msg.value); // «عمومی ‹ طرح‌بندی» — frontend/partials/_general_layout_preview.blade.php
    } else if (msg.field === 'layout_mode') {
        bscGeneralLayoutPreview(msg.field, msg.value); // «عمومی ‹ طرح‌بندی» — frontend/partials/_general_layout_preview.blade.php
    } else if (msg.field === 'typo_fonts') {
        bscTypographyFontsPreview(msg.value); // «تایپوگرافی» (فونت‌ها) — frontend/partials/_typography_preview.blade.php
    } else if (msg.field === 'seo_widget_title_tag') {
        bscSeoWidgetTitleTagPreview(msg.value); // «عمومی ‹ برچسب‌های سئو و عنوان» — frontend/partials/_seo_labels_preview.blade.php
    } else if (msg.field === 'layout_sidebar') {
        bscGeneralLayoutPreview(msg.field, msg.value); // «عمومی ‹ طرح‌بندی ‹ نوار کناری» — frontend/partials/_general_layout_preview.blade.php
    } else if (msg.field === 'header_logo_override') {
        // «سربرگ ‹ لوگو» — frontend/partials/_header_logo_preview.blade.php
        bscHeaderLogoPreview(msg.value);
    } else if (msg.field === 'header_logo_alt_image') {
        bscHeaderLogoAltPreview(msg.value);
    } else if (msg.field === 'header_social_networks') {
        // «سربرگ ‹ شبکه‌های اجتماعی» — frontend/partials/_header_social_preview.blade.php
        bscHeaderSocialPreview(msg.value);
    } else if (msg.field === 'header_sticky') {
        // «سربرگ ‹ سربرگ (الگوی دلخواه)» ‹ سربرگ چسبان دلخواه — frontend/partials/_header_custom_sticky_preview.blade.php
        bscHeaderStickyPreview(msg.value);
    } else if (msg.field === 'header_social_style') {
        bscHeaderSocialStylePreview(msg.value);
    } else if (/^(topbar|main|bottombar|mobilehdr|foottop|footbtm)_(left|center|right)$/.test(msg.field)) {
        var zp = msg.field.split('_')[0], zn = msg.field.split('_')[1];
        bscTopbarZoneData[msg.field] = msg.value || [];
        var zoneEl = document.querySelector(zp === 'topbar' ? '.bsc-topbar-' + zn : '.bsc-' + zp + '-' + zn);
        if (!zoneEl && (msg.value || []).length) { zoneEl = bscEnsureBarZone(zp, zn); }
        bscRenderTopbarZone(zoneEl, bscTopbarZoneData[msg.field], BSC_LOGO_URL, BSC_LOGO_ALT_URL, BSC_SITE_NAME);
        bscBarVisibility(zp);
    } else if (msg.field === 'wl_author') {
        bscWhiteLabelPreview(msg.field, msg.value); // «عمومی ‹ برچسب سفید» — frontend/partials/_white_label_preview.blade.php
    } else if (msg.field === 'page_404_description') {
        bscPage404Preview(msg.field, msg.value); // «عمومی ‹ صفحه خطا ۴۰۴» — frontend/partials/_page_404_preview.blade.php
    } else if (msg.field === 'page_404_button_text') {
        bscPage404Preview(msg.field, msg.value); // «عمومی ‹ صفحه خطا ۴۰۴» — frontend/partials/_page_404_preview.blade.php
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
        // متن/آیکون دلخواه پاپ‌آپ ID «جداکننده منو»/«شاخص»/«شاخص داخلی» ⇒ همون لحظه روی منوهای همون نوار
        var bmx = /^(topbar|main|bottombar|mobilehdr|foottop|footbtm)_menu_(divider|indicator|inner_indicator)_style$/.exec(msg.value.key);
        if (bmx) {
            var bd = msg.value.data || {}, bE = function (v) { return String(v == null ? '' : v).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#039;'); };
            var bIcon = String(bd.customIcon || '').trim(), bText = String(bd.customText || '').trim();
            BSC_BAR_MENU_EXTRAS[bmx[1]] = BSC_BAR_MENU_EXTRAS[bmx[1]] || { divider: '', indicator: '', inner: '' };
            BSC_BAR_MENU_EXTRAS[bmx[1]][bmx[2] === 'inner_indicator' ? 'inner' : bmx[2]] = (bIcon ? '<i class="' + bE(bIcon) + '" aria-hidden="true"></i>' : '') + bE(bText);
            bscApplyBarMenuExtras(bmx[1]);
        }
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

@include('frontend.partials._header_sticky_scroll')
@include('frontend.partials._header_extra_scripts')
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
@include('frontend.partials._header_mobile_nav_scripts')
@include('frontend.partials._header_title_breadcrumb_scripts')
{{-- runtime تعاملی آرت‌منتور برای الگوها/پاورقی آرت‌منتوری این صفحه (فقط وقتی لازمه) — app/Support/BuilderRuntime.php --}}
{!! \App\Support\BuilderRuntime::tail() !!}
@stack('scripts')
@if(\App\Support\CustomCodes::js() !== '')
    <script id="bsc-custom-codes-js">{!! \App\Support\CustomCodes::js() !!}</script>
@endif
{!! \App\Support\CustomCodes::beforeBody() !!}
</body>
</html>
