<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>سفارشی‌سازی زنده — بوت‌استرپ کلاسیک</title>
    {{-- Font Awesome + فونت Vazirmatn — self-hosted، از همون باندل ادمین --}}
    <script>
        window.pbcUpdateUrl = @json(route('admin.themes.bootstrap.customizer.update'));
        window.pbcAdminMenusUrl = @json(route('admin.menus.index'));
        {{-- «فروشگاه ‹ تسویه حساب»: طبق تصریح صریح کاربر («مهم‌ترین قسمت
             این بخشه»)، باز شدن این صفحه باید iframe پیش‌نمایش رو خودکار
             به همین URL واقعی (گام اول تسویه‌حساب) ببره — چون هیچ‌کدوم از
             فیلدهای این صفحه توی صفحه‌ی اصلی سایت دیده نمی‌شن. --}}
        window.pbcShopCheckoutUrl = @json(Route::has('shop.checkout.address') ? route('shop.checkout.address') : null);
        {{-- «فهرست‌ها» — طبق تصمیم صریح کاربر («روی همون سیستم واقعی منو
             کار کنه»)، این بخش هیچ Setting بوت‌استرپی نداره؛ این ۴ URL
             مستقیم به همون Menu/MenuController واقعی وصل می‌شن. --}}
        window.pbcMenusPanelDataUrl = @json(route('admin.menus.panel.data'));
        window.pbcMenusPanelShowUrlTemplate = @json(route('admin.menus.panel.show', ['menu' => '__ID__']));
        window.pbcMenusPagesSearchUrl = @json(route('admin.menus.panel.pages-search'));
        window.pbcMenusPostsSearchUrl = @json(route('admin.menus.panel.posts-search'));
        window.pbcMenusProductsSearchUrl = @json(route('admin.menus.panel.products-search'));
        window.pbcMenusStoreUrl = @json(route('admin.menus.store'));
        window.pbcMenusUpdateUrlTemplate = @json(route('admin.menus.update', ['menu' => '__ID__']));
        window.pbcMenusDestroyUrlTemplate = @json(route('admin.menus.destroy', ['menu' => '__ID__']));
        window.pbcMenusItemsUpdateUrlTemplate = @json(route('admin.menus.items.update', ['menu' => '__ID__']));
        window.pbcMenusAutoAddUrlTemplate = @json(route('admin.menus.panel.auto-add', ['menu' => '__ID__']));
        window.pbcWidgetsPanelZonesUrl = @json(route('admin.widgets.panel.zones'));
        window.pbcWidgetsStoreUrl = @json(route('admin.widgets.store'));
        window.pbcWidgetsToggleActiveUrlTemplate = @json(route('admin.widgets.toggle-active', ['widget' => '__ID__']));
        window.pbcWidgetsDuplicateUrlTemplate = @json(route('admin.zones.widgets.duplicate', ['zone' => '__ZONE__', 'widget' => '__ID__']));
        window.pbcWidgetsAssignUrlTemplate = @json(route('admin.zones.assign', ['zone' => '__ZONE__']));
        window.pbcWidgetsUnassignUrlTemplate = @json(route('admin.zones.unassign', ['zone' => '__ZONE__', 'widget' => '__ID__']));
        window.pbcWidgetsUpdateUrlTemplate = @json(route('admin.widgets.update', ['widget' => '__ID__']));
        window.pbcWidgetsDestroyUrlTemplate = @json(route('admin.widgets.destroy', ['widget' => '__ID__']));
        {{-- «سربرگ ‹ نوار بالا» ‹ المان «محتوای کشویی» (Capture239) — طبق
             تصریح کاربر، دراپ‌داون «محتوا» عیناً همون رفتار «انتخاب سربرگ»ی
             صفحه‌ی «سربرگ (الگوی دلخواه)» رو داره (همون دو گروه واقعی
             صفحات از دیتابیس)؛ چون این فیلد داخل یک قالب JS داینامیک
             رندر می‌شه نه Blade مستقیم، همون دو لیست هم به‌عنوان window
             var در دسترس JS گذاشته شدن. --}}
        window.pbcHeaderPatternPages = @json($settings['header_pattern_pages']);
        window.pbcHeaderPatternPlainPages = @json($settings['header_pattern_plain_pages']);
        {{-- «ابزارک‌ها ‹ منوی دلخواه» — لیست واقعیِ جدول menus. --}}
        window.pbcCustomMenus = @json($settings['custom_menus']);
        window.pbcInitialCustomCss = @json($settings['custom_css']);
        window.pbcInitialCustomCodesCss = @json($settings['custom_codes_css']);
        window.pbcInitialCustomCodesJs = @json($settings['custom_codes_js']);
        window.pbcInitialCustomCodesBeforeHead = @json($settings['custom_codes_before_head']);
        window.pbcInitialCustomCodesBeforeBody = @json($settings['custom_codes_before_body']);
        {{-- هر هدف پاپ‌آپ عمومی استایل («GSE») یک window.pbcInitial<PascalKey>
             می‌گیره — دقیقاً همون نامی که gseInitialWindowVar() سمت JS از
             روی draftKey می‌سازه، تا اضافه‌شدن هدف جدید فقط نیاز به یک
             خط در GSE_STYLE_KEYS (کنترلر) + GSE_TARGETS (JS) داشته باشه،
             نه سه‌جای جدا. --}}
        @foreach (\App\Http\Controllers\Admin\BootstrapCustomizerController::GSE_STYLE_KEYS as $gseKey)
            window.pbcInitial{{ str_replace('_', '', ucwords($gseKey, '_')) }} = @json($settings[$gseKey]);
        @endforeach
        window.pbcInitialLayoutMode = @json($settings['layout_mode']);
        window.pbcInitialSidebarLayout = @json($settings['sidebar_layout']);
        window.pbcInitialHeaderStickySide = @json($settings['header_sticky_side']);
        window.pbcInitialTitleParticlesColor = @json($settings['title_breadcrumb_particles_color']);
        window.pbcInitialTitleHeaderPos = @json($settings['title_breadcrumb_header_position']);
        window.pbcInitialTitleType = @json($settings['title_breadcrumb_type']);
        window.pbcInitialTitleDivider = @json($settings['title_breadcrumb_divider']);
        window.pbcInitialTitleDividerColor1 = @json($settings['title_breadcrumb_divider_color_1']);
        window.pbcInitialTitleDividerColor2 = @json($settings['title_breadcrumb_divider_color_2']);
        window.pbcInitialTitleDividerColor3 = @json($settings['title_breadcrumb_divider_color_3']);
        window.pbcInitialTitleDividerWidth = @json($settings['title_breadcrumb_divider_width']);
        window.pbcInitialTitleDividerHeight = @json($settings['title_breadcrumb_divider_height']);
        window.pbcInitialTitleDividerHeightTablet = @json($settings['title_breadcrumb_divider_height_tablet']);
        window.pbcInitialTitleDividerHeightMobile = @json($settings['title_breadcrumb_divider_height_mobile']);
        window.pbcInitialFooterDivider = @json($settings['footer_divider']);
        window.pbcInitialFooterDividerColor1 = @json($settings['footer_divider_color_1']);
        window.pbcInitialFooterDividerColor2 = @json($settings['footer_divider_color_2']);
        window.pbcInitialFooterDividerColor3 = @json($settings['footer_divider_color_3']);
        window.pbcInitialFooterDividerWidth = @json($settings['footer_divider_width']);
        window.pbcInitialFooterDividerHeight = @json($settings['footer_divider_height']);
        window.pbcInitialFooterDividerHeightTablet = @json($settings['footer_divider_height_tablet']);
        window.pbcInitialFooterDividerHeightMobile = @json($settings['footer_divider_height_mobile']);
        window.pbcInitialFooterWidgetsParticlesColor = @json($settings['footer_widgets_particles_color']);
        window.pbcInitialBlogTitleType = @json($settings['blog_archive_title_type']);
        window.pbcInitialBlogSidebar = @json($settings['blog_archive_sidebar']);
        window.pbcInitialBlogPattern = @json($settings['blog_archive_pattern']);
        window.pbcInitialBlogSingleSidebar = @json($settings['blog_single_sidebar']);
        window.pbcInitialBlogSingleRelatedColumns = @json($settings['blog_single_related_columns']);
        window.pbcInitialBlogSearchSidebar = @json($settings['blog_search_sidebar']);
        window.pbcInitialProjectTitleType = @json($settings['project_title_type']);
        window.pbcInitialProjectSidebar = @json($settings['project_sidebar']);
        window.pbcInitialProjectPattern = @json($settings['project_pattern']);
        window.pbcInitialProjectSingleSidebar = @json($settings['project_single_sidebar']);
        window.pbcInitialProjectSingleRelatedColumns = @json($settings['project_single_related_columns']);
        window.pbcInitialShopTitleType = @json($settings['shop_archive_title_type']);
        window.pbcInitialShopSidebar = @json($settings['shop_archive_sidebar']);
        window.pbcInitialShopColumns = @json($settings['shop_archive_columns']);
        window.pbcInitialShopSingleSidebar = @json($settings['shop_single_sidebar']);
        window.pbcInitialShopSingleRelatedItemsColumns = @json($settings['shop_single_related_items_columns']);
        window.pbcInitialShopSingleFaqItems = @json($settings['shop_single_faq_items']);
        window.pbcInitialShopCatalogShopView = @json($settings['shop_catalog_shop_view']);
        window.pbcInitialShopCatalogCategoryView = @json($settings['shop_catalog_category_view']);
        window.pbcInitialShopCatalogDefaultSort = @json($settings['shop_catalog_default_sort']);
        window.pbcInitialShopCheckoutCompany = @json($settings['shop_checkout_field_company']);
        window.pbcInitialShopCheckoutAddress2 = @json($settings['shop_checkout_field_address2']);
        window.pbcInitialShopCheckoutPhone = @json($settings['shop_checkout_field_phone']);
        window.pbcInitialShopCheckoutPrivacyPage = @json($settings['shop_checkout_privacy_page']);
        window.pbcInitialShopCheckoutTermsPage = @json($settings['shop_checkout_terms_page']);
        window.pbcInitialSiteWidth = @json($settings['site_width']);
        window.pbcInitialMobileWidth = @json($settings['mobile_width']);
        window.pbcInitialTabletWidth = @json($settings['tablet_width']);
        window.pbcInitialDisableResponsive = @json($settings['disable_responsive']);
        window.pbcInitialStickySidebar = @json($settings['sticky_sidebar']);
        window.pbcInitialPageLoadingEnabled = @json($settings['page_loading_enabled']);
        window.pbcInitialPageLoadingEffect = @json($settings['page_loading_effect']);
        window.pbcInitialPageLoadingType = @json($settings['page_loading_type']);
        window.pbcInitialPageLoadingImage = @json($settings['page_loading_image']);
        window.pbcInitialPage404Description = @json($settings['page_404_description']);
        window.pbcInitialPage404ButtonText = @json($settings['page_404_button_text']);
        window.pbcInitialShareTitle = @json($settings['share_title']);
        window.pbcInitialShareColorMode = @json($settings['share_color_mode']);
        window.pbcInitialShareInlineTitleEnabled = @json($settings['share_inline_title_enabled']);
        window.pbcInitialMagicMouseType = @json($settings['magic_mouse_type']);
        {{-- «سربرگ ‹ شبکه‌های اجتماعی» — لیست آیتم‌ها یک آرایه‌ی آبجکته
             (نه یک مقدار اسکالر ساده)، پس بر خلاف بقیه‌ی فیلدهای این
             صفحه که مستقیم از DOM خونده می‌شن، این یکی نیاز به یک
             window var واقعی داره. --}}
        window.pbcInitialHeaderSocialNetworks = @json($settings['header_social_networks']);
        window.pbcInitialMobileNavItems = @json($settings['mobile_nav_items']);
        window.pbcInitialMobileNavInner = @json($settings['mobile_nav_inner_menus']);
        window.pbcInitialMobileNavExpandIconSize = @json($settings['mobile_nav_expand_icon_size']);
        window.pbcInitialHeaderTopbarLeft = @json($settings['header_topbar_left']);
        window.pbcInitialHeaderTopbarCenter = @json($settings['header_topbar_center']);
        window.pbcInitialHeaderTopbarRight = @json($settings['header_topbar_right']);
        {{-- «سربرگ (اصلی)»/«سربرگ (نوار پائین)» — کپی ۱۰۰٪ «سربرگ (نوار
             بالا)» طبق درخواست صریح کاربر، با Setting مستقل. --}}
        window.pbcInitialHeaderMainLeft = @json($settings['header_main_left']);
        window.pbcInitialHeaderMainCenter = @json($settings['header_main_center']);
        window.pbcInitialHeaderMainRight = @json($settings['header_main_right']);
        window.pbcInitialHeaderBottomLeft = @json($settings['header_bottom_left']);
        window.pbcInitialHeaderBottomCenter = @json($settings['header_bottom_center']);
        window.pbcInitialHeaderBottomRight = @json($settings['header_bottom_right']);
        {{-- «پاورقی (نوار بالا)»/«پاورقی (نوار پائین)» — ۱۰۰٪ منطبق با
             «سربرگ (نوار بالا)»، zonePrefix مستقل `foottop`/`footbtm`. --}}
        window.pbcInitialFooterTopLeft = @json($settings['footer_top_left']);
        window.pbcInitialFooterTopCenter = @json($settings['footer_top_center']);
        window.pbcInitialFooterTopRight = @json($settings['footer_top_right']);
        window.pbcInitialFooterBottomLeft = @json($settings['footer_bottom_left']);
        window.pbcInitialFooterBottomCenter = @json($settings['footer_bottom_center']);
        window.pbcInitialFooterBottomRight = @json($settings['footer_bottom_right']);
        {{-- «سربرگ (موبایل)» ‹ «اجزای سربرگ موبایل» — عیناً کپی سه ناحیه‌ی
             «نوار بالا»، با zonePrefix مستقل `mobilehdr`. --}}
        window.pbcBarGseSelectors = @json(bs_bar_gse_selectors());
        window.pbcPvBlog = '/blog';
        window.pbcPvBlogPost = @json('/' . (optional(\App\Models\Post::published()->latest('published_at')->first())->slug ?? ''));
        window.pbcPvSearch = '/search?q=a';
        window.pbcPvProjects = @json('/' . (trim((string) \App\Models\Setting::get('bootstrap_theme_project_slug', 'projects'), '/') ?: 'projects'));
        window.pbcPvProject = @json(optional(\App\Models\Project::published()->latest('published_at')->first())->slug ? '/' . (trim((string) \App\Models\Setting::get('bootstrap_theme_project_slug', 'projects'), '/') ?: 'projects') . '/' . \App\Models\Project::published()->latest('published_at')->first()->slug : '/projects');
        window.pbcInitialMobileHeaderLeft = @json($settings['mobile_header_left']);
        window.pbcInitialMobileHeaderCenter = @json($settings['mobile_header_center']);
        window.pbcInitialMobileHeaderRight = @json($settings['mobile_header_right']);
        window.pbcInitialMm1InnerRingColor = @json($settings['mm1_inner_ring_color']);
        window.pbcInitialMm1OuterCircleColor = @json($settings['mm1_outer_circle_color']);
        window.pbcInitialMm1HoverColor = @json($settings['mm1_hover_color']);
        @foreach (\App\Http\Controllers\Admin\BootstrapCustomizerController::MAGIC_MOUSE_SIMPLE_TYPES as $mmN => $mmColorCount)
            window.pbcInitialMm{{ $mmN }}Color1 = @json($settings['mm' . $mmN . '_color_1']);
            window.pbcInitialMm{{ $mmN }}Color2 = @json($settings['mm' . $mmN . '_color_2']);
        @endforeach
    </script>
    @vite(['resources/js/app.js', 'resources/js/bootstrap-customizer.js'])
    <style>
        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; height: 100%; font-family: 'Vazirmatn', Tahoma, sans-serif; }
        /* 🐛 رفع باگ قدیمی (نه چیز جدید): مرورگرها به‌صورت پیش‌فرض
           عناصر فرم (button/select/input/textarea) رو از font-family
           والدشون ارث نمی‌برن — یک فونت پیش‌فرض خودِ مرورگر (نزدیک به
           Arial) نشون می‌دن، مگر صریح override بشه. این باعث می‌شد کل
           دکمه‌های این صفحه (حتی «انتشار» که از قبل بود) هیچ‌وقت واقعاً
           Vazirmatn نشون ندن، با اینکه body درست تنظیم شده بود. */
        button, select, input, textarea { font-family: inherit; }
        body { display: flex; overflow: hidden; background: #eef1f4; text-align: right; }

        /* ═══ ناحیه پیش‌نمایش (سمت چپ، چون پنل تنظیمات — اولین فرزند DOM — در RTL سمت راست می‌شینه) ═══ */
        .pbc-preview-wrap {
            flex: 1 1 auto;
            display: flex;
            align-items: stretch;
            justify-content: center;
            background: #dfe3e7;
            padding: 0;
            transition: padding .25s;
        }
        .pbc-preview-wrap.is-tablet { padding: 24px; }
        .pbc-preview-wrap.is-mobile { padding: 24px; }
        #pbc-preview {
            width: 100%;
            height: 100%;
            border: 0;
            background: #fff;
            transition: width .25s, box-shadow .25s;
        }
        .pbc-preview-wrap.is-tablet #pbc-preview { max-width: 820px; box-shadow: 0 0 0 1px #c7ccd1, 0 10px 30px rgba(0,0,0,.15); }
        .pbc-preview-wrap.is-mobile #pbc-preview { max-width: 400px; box-shadow: 0 0 0 1px #c7ccd1, 0 10px 30px rgba(0,0,0,.15); }

        /* ═══ پنل سمت راست ═══ */
        /* عرض ۳۰۰px دقیقاً همون عرضِ #pb-left-panel در ArtMentor
           (modules/ArtMentor/Resources/views/index.blade.php) است —
           طبق درخواست صریح کاربر برای یکسان‌بودن عرض ناحیه‌ی سفارشی‌سازی
           با پنل تنظیمات Arta Builder؛ breakpoint ≤1024px هم عیناً همون
           260px ArtMentor است. */
        {{-- 🐛 رفع باگ ریشه‌ای واقعی (۲۰۲۶-۰۹-۱۳): با `flex:0 0 300px` تنها،
             چون `min-width` پیش‌فرضِ هر آیتم فلکس `auto`ست (نه `0`)، مرورگر
             یک «حداقل خودکار» بر اساس min-content فرزندهای پنل محاسبه
             می‌کنه که می‌تونه از ۳۰۰px بزرگ‌تر باشه و flex-basis رو
             override کنه — حتی با flex-shrink:0. `min-width:0` این کف
             خودکار رو صفر می‌کنه تا پنل **واقعاً و همیشه** دقیقاً ۳۰۰px
             بمونه، فارغ از این‌که هر محتوای آینده‌ای (هر عرض/فیلدی) چقدر
             پهن باشه — رفع در سطح ریشه، نه رفع مورد‌به‌مورد هر فیلد. --}}
        .pbc-panel {
            flex: 0 0 300px;
            min-width: 0;
            display: flex;
            flex-direction: column;
            background: #1b2430;
            color: #e6e9ee;
            height: 100%;
        }
        @media (max-width: 1024px) { .pbc-panel { flex: 0 0 260px; } }
        .pbc-topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 12px 16px;
            border-bottom: 1px solid #2b3542;
            flex: none;
        }
        .pbc-topbar .pbc-title { font-weight: 700; font-size: 14px; }
        .pbc-btn-close {
            background: transparent; border: none; color: #9aa4b2; font-size: 18px;
            cursor: pointer; line-height: 1; padding: 4px;
        }
        .pbc-btn-close:hover { color: #fff; }
        .pbc-btn-publish {
            background: #0d6efd; color: #fff; border: none; border-radius: 6px;
            padding: 7px 16px; font-size: 13px; font-weight: 600; cursor: pointer;
        }
        .pbc-btn-publish:hover { background: #0b5ed7; }
        .pbc-btn-publish:disabled { opacity: .6; cursor: default; }

        .pbc-status {
            padding: 10px 16px; font-size: 12px; color: #9aa4b2; border-bottom: 1px solid #2b3542; flex: none;
        }
        .pbc-status strong { color: #fff; display: block; font-size: 13px; margin-top: 2px; }

        .pbc-body { flex: 1 1 auto; overflow-y: auto; }

        /* هر «صفحه»ی منو یک لایه‌ست؛ فقط لایه‌ی فعال دیده می‌شه */
        .pbc-page { display: none; }
        .pbc-page.is-active { display: block; }

        {{-- طبق درخواست کاربر: رنگ/شکل/دیزاین دقیقاً مثل «.pbc-section-bar»
             (نوار آبی برجسته‌ی «استایل کلی سایت»/«نوار کناری و ابزارک‌ها»)
             — یعنی هم آیکون بازگشت هم نام بخش فعلی (که داریم ویرایشش
             می‌کنیم) به همون آبی مشخصه‌ی این پروژه رنگ می‌گیرن. --}}
        .pbc-crumb {
            display: flex; align-items: center; gap: 10px;
            margin: 16px 16px 10px; padding: 10px 14px;
            background: #142a4a; border: 1px solid #1f3f68; border-radius: 8px;
            cursor: pointer; color: #4d94ff;
        }
        .pbc-crumb:hover { background: #17325a; }
        .pbc-crumb i { font-size: 14px; color: #4d94ff; }
        .pbc-crumb span { font-weight: 700; font-size: 13px; color: #4d94ff; }

        .pbc-row {
            display: flex; align-items: center; justify-content: space-between;
            padding: 13px 16px; border-bottom: 1px solid #232d3a; cursor: pointer;
            font-size: 13.5px; color: #dfe4ea;
        }
        .pbc-row:hover { background: #222d3b; }
        .pbc-row .pbc-chevron { color: #6b7686; font-size: 12px; }
        .pbc-row.is-disabled { color: #6b7686; cursor: default; }
        .pbc-row.is-disabled:hover { background: transparent; }

        .pbc-section-title {
            padding: 12px 16px 6px; font-size: 11px; font-weight: 700; color: #4d94ff;
            letter-spacing: .3px;
        }
        /* رنگ نوار بخش‌ها — از کهربایی/امبر (طرح اولیه‌ی الهام‌گرفته از
           Xtratheme) به آبی accent خودِ ArtMentor (#1967d2) تغییر کرد،
           طبق درخواست صریح کاربر برای نزدیک‌کردن این صفحه به رنگ‌بندی
           آرت‌منتور — دقیقاً همون هگزی که در قانون «UI / رنگ‌بندی» بالای
           CLAUDE.md ثبت شده. */
        .pbc-section-bar {
            display: flex; align-items: center; justify-content: space-between;
            margin: 16px 16px 10px; padding: 10px 14px;
            background: #142a4a; border: 1px solid #1f3f68; border-radius: 8px;
            color: #4d94ff; font-weight: 700; font-size: 13px;
        }
        .pbc-section-bar i { font-size: 13px; }

        /* کاشی‌های «استایل کلی سایت»/«نوار کناری و ابزارک‌ها» — طبق
           درخواست کاربر: آیکون+متن هم‌ردیف (نه ستونی) و حدود یک‌سوم
           کوتاه‌تر از ارتفاع قبلی (padding از ۱۶px عمودی به ۱۰px). چون
           صفحه dir="rtl" است، ترتیب <i> قبل از <span> در HTML یعنی آیکون
           خودکار سمت راست و متن سمت چپش می‌شینه — نیازی به row-reverse نیست. */
        {{-- 🐛 رفع باگ واقعی (۲۰۲۶-۰۹-۱۳): `1fr 1fr` یک حداقل ضمنیِ
             `auto` داره — یعنی وقتی محتوای یک `.pbc-tile` (برچسب بلند)
             از سهم واقعیِ ۱fr بزرگ‌تر باشه، کل گرید (و در نتیجه کل پنل
             ۳۰۰px) رو کشش می‌ده، با اینکه `.pbc-tile span:last-child`
             خودش `text-overflow:ellipsis` داره — چون این ellipsis فقط
             رندر بصریه، روی محاسبه‌ی min-content سایز ستون گرید اثر
             نداره. `minmax(0,1fr)` این حداقل ضمنی رو صفر می‌کنه تا
             ستون‌ها همیشه دقیقاً نصف‌نصف بمونن و ellipsis واقعاً کار کنه. --}}
        .pbc-grid { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 8px; padding: 0 16px 16px; }
        .pbc-tile {
            display: flex; flex-direction: row; align-items: center; gap: 8px;
            background: #232d3a; border-radius: 8px; padding: 10px 12px;
            cursor: pointer; font-size: 12.5px; color: #cfd6df; text-align: right;
            border: 2px solid transparent;
        }
        .pbc-tile:hover { background: #2b3644; color: #fff; }
        .pbc-tile i { font-size: 17px; color: #8a94a3; flex: none; }
        .pbc-tile:hover i { color: #4d94ff; }
        {{-- ⚠️ قانون دائمی («ثابت بودن ارتفاع دکمه‌ها») — ۲۰۲۶-۰۹-۱۳:
             هیچ دکمه/کاشی‌ای هرگز نباید با متن بلند ارتفاعش زیاد بشه؛
             متن تا جایی که جا می‌شه نشون داده می‌شه، بقیه‌ش «…» می‌شه،
             و تایتل کامل روی hover (attribute `title`) در دسترسه. مستند
             کامل در CLAUDE.md. --}}
        .pbc-tile span:last-child { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; min-width: 0; flex: 1; }
        {{-- نسخه‌ی حاشیه‌دار — طبق درخواست کاربر برای کاشی‌های GSE المان
             «جستجو» (آیکون/جستجو/آیکون داخل ورودی/ورودی/کانتینر/آیکون
             پست‌ها)؛ عمداً یک کلاس جدا از `.pbc-tile` پایه، نه تغییر
             سراسری، چون کاربر فقط همین ۶ کاشی رو خواسته بود. --}}
        .pbc-tile-bordered { border-color: #445064; }
        /* کاشی‌هایی مثل «جعبه‌ای» که خودشون مستقیم یک تنظیم رو toggle
           می‌کنن (نه فقط باز کردن یک پاپ‌آپ) — کادر آبی یعنی «همین الان
           فعاله»، دقیقاً همون زبان بصری انتخاب در «طرح‌بندی»/«نوار کناری». */
        .pbc-tile.active { border-color: #1967d2; color: #fff; }
        .pbc-tile.active i { color: #1967d2; }

        .pbc-kit-box { margin: 0 16px 16px; padding: 14px; background: #232d3a; border-radius: 8px; }
        .pbc-btn-add {
            display: flex; align-items: center; justify-content: center; gap: 6px;
            width: 100%; margin-top: 10px; background: #2b3644; border: 1px dashed #445064;
            color: #cfd6df; border-radius: 6px; padding: 9px; font-size: 13px; cursor: pointer;
        }
        .pbc-btn-add:hover { background: #333f4f; color: #fff; }

        .pbc-field { padding: 14px 16px; border-bottom: 1px solid #232d3a; }
        .pbc-field-label { display: flex; align-items: center; justify-content: space-between; margin-bottom: 8px; font-size: 13px; color: #cfd6df; }
        .pbc-field-label span { display: inline-flex; align-items: center; gap: 6px; }
        .pbc-field-hint { font-size: 11px; color: #6b7686; margin-top: 4px; }

        .pbc-color-row { display: flex; align-items: center; gap: 8px; }
        .pbc-color-swatch {
            width: 32px; height: 32px; border-radius: 6px; border: 2px solid #333e4d;
            padding: 0; cursor: pointer; background: none;
        }
        {{-- «ماوس جادویی ‹ نوع ۱»: باکس رنگ اختیاری (بدون مقدار پیش‌فرض) —
             طبق عکس مرجع با یک الگوی شطرنجی (نه خط قرمز مورب GSE، نه
             پرشدگی تخت رنگ اصلی/دوم) نشون داده می‌شه که «هیچ رنگی ست
             نشده»؛ با انتخاب رنگ، پس‌زمینه به همون رنگ solid تبدیل می‌شه. --}}
        .pbc-color-swatch-optional {
            width: 32px; height: 32px; border-radius: 6px; border: 2px solid #333e4d;
            padding: 0; cursor: pointer;
            background-image: repeating-conic-gradient(#4a4a4a 0% 25%, #2a2a2a 0% 50%);
            background-size: 10px 10px;
        }
        .pbc-color-hex {
            flex: 1; background: #232d3a; border: 1px solid #333e4d; color: #fff;
            border-radius: 6px; padding: 6px 10px; font-size: 12px; direction: ltr; text-align: left;
        }
        .pbc-select {
            background: #232d3a; border: 1px solid #333e4d; color: #fff;
            border-radius: 6px; padding: 6px 10px; font-size: 12px; cursor: pointer; font-family: inherit;
        }
        .pbc-btn-small {
            flex-shrink: 0; background: #2b3644; border: 1px solid #445064; color: #cfd6df;
            border-radius: 6px; padding: 6px 14px; font-size: 12px; cursor: pointer; font-family: inherit;
        }
        .pbc-btn-small:hover { background: #333f4f; color: #fff; }
        {{-- «آیکون‌های اشتراک‌گذاری» (Capture #83): چک‌باکس ساده با رنگ
             تِم (accent-color نیتیو مرورگر، بدون نیاز به مارک‌آپ سفارشی)
             + ردیف label+چک‌باکس یک‌خطی (لیبل راست، چک‌باکس چپ) که در
             گرید‌های ۲/۳-ستونه استفاده می‌شه. --}}
        .pbc-checkbox { width: 18px; height: 18px; accent-color: #1967d2; cursor: pointer; flex-shrink: 0; }
        .pbc-check-row { display: flex; align-items: center; justify-content: space-between; gap: 8px; padding: 6px 0; font-size: 12.5px; color: #dfe4ea; }
        .pbc-check-cols { display: flex; gap: 24px; }
        .pbc-check-cols > div { flex: 1; }
        .pbc-icons-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 4px 20px; }
        {{-- «تایپوگرافی»: کاشی‌های H1..H6 به‌جای آیکون فونت‌اوسام، یک
             برچسب متنی کوچیک (مثل عکس مرجع) دارن. --}}
        .pbc-tile-htag {
            display: inline-flex; align-items: center; justify-content: center;
            width: 22px; height: 16px; font-size: 9px; font-weight: 700;
            border: 1px solid #445064; border-radius: 3px; color: #8a94a3; flex: none;
        }
        .pbc-tile:hover .pbc-tile-htag { color: #4d94ff; border-color: #4d94ff; }
        {{-- کارت «افزودن فونت» («بارگذاری فونت‌های دلخواه»/«افزودن فونت
             به ویرایشگر وردپرس») — یک هدر تیره با آیکون‌های کوچیک (بستن/
             کپی/جمع‌کردن/جابه‌جایی، عیناً عکس مرجع)؛ فقط بستن و جمع‌کردن
             واقعاً واصل‌ان (کپی/جابه‌جایی روی یک آیتم تکی معنی نداره،
             صرفاً تزئینی موندن — طبق عکس مرجع). --}}
        .pbc-font-card { margin: 0 16px 14px; background: #232d3a; border: 1px solid #333e4d; border-radius: 8px; overflow: hidden; }
        .pbc-font-card-header { display: flex; align-items: center; justify-content: space-between; padding: 8px 12px; background: #2b3644; }
        .pbc-font-card-header span { font-size: 11.5px; color: #9aa4b2; }
        .pbc-font-card-header-icons { display: flex; align-items: center; gap: 10px; }
        .pbc-font-card-header-icons button { background: none; border: none; color: #8a94a3; cursor: pointer; font-size: 12px; padding: 0; }
        .pbc-font-card-header-icons button:hover { color: #fff; }
        .pbc-font-card-body { padding: 14px; }
        {{-- «سربرگ ‹ شبکه‌های اجتماعی» — ردیف جمع‌شده‌ی هر آیتم repeater
             (×/کپی راست، عنوان وسط با ellipsis طبق قانون دائمی «ثابت
             بودن ارتفاع دکمه‌ها»، فلش‌باز‌کردن+دستگیره‌ی درگ چپ). --}}
        .pbc-social-row { display: flex; align-items: center; gap: 8px; margin: 0 0 8px; padding: 8px 10px; background: #232d3a; border: 1px solid #333e4d; border-radius: 8px; }
        .pbc-social-row button { background: none; border: none; color: #8a94a3; cursor: pointer; font-size: 12px; padding: 0; flex: none; }
        .pbc-social-row button:hover { color: #fff; }
        .pbc-social-row-title { flex: 1; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: 12.5px; color: #dfe4ea; cursor: pointer; }
        .pbc-social-drag-handle { cursor: move !important; }
        .pbc-social-icon-preview {
            width: 32px; height: 32px; border-radius: 6px; background: #2b3644; border: 1px solid #445064;
            color: #fff; font-size: 14px; display: flex; align-items: center; justify-content: center;
            cursor: pointer; flex: none; padding: 0;
        }
        {{-- انتخاب‌گر عمومی کتابخانه‌ی آیکون — پورت وانیلای مودال واقعی
             انتخاب‌گر آیکون ArtMentor (کارت سفید روی زمینه‌ی تیره‌ی
             تمام‌صفحه، نه پنل تیره‌ی این پنل). 🐛 نسخه‌ی اول یک دراپ‌داون
             ۱۵تاییِ `position:absolute` بود که *داخل* `.pbc-font-card`
             (با `overflow:hidden`) رندر می‌شد — نزدیک پایین کارت کلیپ/
             غیرقابل‌کلیک می‌شد. این نسخه یک اورلی تمام‌صفحه‌ی مستقله،
             از هیچ overflow ای اثر نمی‌گیره. --}}
        .pbc-icon-picker-overlay {
            display: none; position: fixed; inset: 0; z-index: 100020;
            align-items: center; justify-content: center; background: rgba(0,0,0,.6);
        }
        .pbc-icon-picker-overlay.is-open { display: flex; }
        .pbc-icon-picker-card {
            background: #fff; border-radius: 16px; width: 720px; max-width: 96vw; height: 80vh;
            display: flex; flex-direction: column; overflow: hidden; box-shadow: 0 24px 64px rgba(0,0,0,.28);
            direction: rtl;
        }
        .pbc-icon-picker-header {
            display: flex; align-items: center; justify-content: space-between; padding: 16px 20px;
            border-bottom: 1px solid #e5e7eb; flex-shrink: 0; font-weight: 700; font-size: 15px; color: #1e293b;
        }
        .pbc-icon-picker-header span { display: flex; align-items: center; gap: 8px; }
        .pbc-icon-picker-header i:first-child { color: #1967d2; }
        .pbc-icon-picker-header button { background: none; border: none; cursor: pointer; padding: 6px; color: #6b7280; border-radius: 6px; font-size: 16px; }
        .pbc-icon-picker-header button:hover { background: #f1f5f9; }
        .pbc-icon-picker-toolbar { padding: 12px 16px; border-bottom: 1px solid #f1f5f9; flex-shrink: 0; background: #fafafa; }
        {{-- 🐛 نسخه‌ی اول این باکس جستجو از کلاس `.pbc-select` (که برای
             `<select>` طراحی شده: `cursor:pointer` + آیکون فلش
             دراپ‌داون پس‌زمینه) استفاده می‌کرد — روی یک `<input>` متنی،
             این باعث می‌شد نشانگر ماوس همیشه دست باشه (نه I-beam) و
             ظاهرش شبیه یک دراپ‌داون غیرقابل‌تایپ به‌نظر برسه، نه یک
             باکس جستجوی واقعی؛ از دید کاربر دقیقاً «کلیک/تایپ کار
             نمی‌کنه» بود، با اینکه فوکوس/تایپ در عمل کار می‌کرد. کلاس
             مستقل با `cursor:text` صریح رفعش کرد. --}}
        .pbc-icon-picker-search {
            width: 100%; padding: 8px 28px 8px 10px; border: 1px solid #e5e7eb; border-radius: 8px;
            font-size: 13px; outline: none; direction: rtl; box-sizing: border-box;
            color: #1e293b; background: #fff; cursor: text; font-family: inherit;
        }
        .pbc-icon-picker-search:focus { border-color: #1967d2; box-shadow: 0 0 0 2px rgba(25,103,210,0.15); }
        .pbc-icon-picker-chips { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 10px; }
        .pbc-icon-picker-chips button {
            padding: 5px 12px; border-radius: 999px; border: 1px solid #e5e7eb; background: #fff;
            color: #475569; font-size: 11.5px; cursor: pointer; font-family: inherit;
        }
        .pbc-icon-picker-chips button.active { background: #1967d2; border-color: #1967d2; color: #fff; }
        .pbc-icon-picker-grid {
            flex: 1; overflow-y: auto; padding: 12px 16px;
            display: grid; grid-template-columns: repeat(auto-fill, minmax(72px, 1fr)); gap: 4px; align-content: start;
        }
        .pbc-icon-picker-grid button {
            display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 5px;
            padding: 10px 4px; border: 1px solid transparent; border-radius: 8px; background: transparent;
            cursor: pointer; min-height: 64px; font-family: inherit;
        }
        .pbc-icon-picker-grid button:hover { background: #f1f5f9; border-color: #1967d2; }
        .pbc-icon-picker-grid button i { font-size: 20px; color: #374151; }
        .pbc-icon-picker-grid button span {
            font-size: 9px; color: #94a3b8; text-align: center; line-height: 1.2; max-width: 68px;
            overflow: hidden; text-overflow: ellipsis; white-space: nowrap;
        }

        /* toggle switch */
        .pbc-switch { position: relative; display: inline-block; width: 40px; height: 22px; flex: none; }
        .pbc-switch input { opacity: 0; width: 0; height: 0; }
        .pbc-switch-track {
            position: absolute; inset: 0; background: #333e4d; border-radius: 999px; cursor: pointer; transition: .2s;
        }
        .pbc-switch-track::before {
            content: ''; position: absolute; width: 16px; height: 16px; right: 3px; top: 3px;
            background: #fff; border-radius: 50%; transition: .2s;
        }
        .pbc-switch input:checked + .pbc-switch-track { background: #0d6efd; }
        .pbc-switch input:checked + .pbc-switch-track::before { transform: translateX(-18px); }

        .pbc-placeholder-note {
            margin: 16px; padding: 16px; background: #232d3a; border-radius: 8px;
            font-size: 12.5px; color: #9aa4b2; line-height: 1.9; text-align: center;
        }
        {{-- طبق درخواست کاربر: همون کادر یادداشت، ولی با کادر آبی دورش
             (قابل‌دیدن‌تر) — نسخه‌ی مستقل، نه تغییر خودِ `.pbc-placeholder-note`
             مشترک (که هنوز چند صفحه‌ی دیگه ازش استفاده می‌کنن). --}}
        .pbc-info-note {
            margin: 16px; padding: 16px; background: #142a4a; border: 1px solid #1f3f68;
            border-radius: 8px; font-size: 12.5px; color: #cfe0ff; line-height: 1.9; text-align: center;
        }
        {{-- «برچسب سفید» (Capture #83 ادامه): همون کادر، نسخه‌ی هشدار
             (قرمز/نارنجی، طبق متن «هشدار:» عکس) — نه آبیِ اطلاع‌رسانی. --}}
        .pbc-warning-note {
            margin: 16px; padding: 16px; background: #3a1f1f; border: 1px solid #5c2b2b;
            border-radius: 8px; font-size: 12.5px; color: #ffb3b3; line-height: 1.9; text-align: center;
        }
        {{-- «تنظیمات صفحه خانه» (Capture163): دو ردیفِ باکس‌مانندِ رادیویی
             («آخرین نوشته‌های شما»/«برگه ایستا») — طبق عکس مرجع، دایره‌ی
             انتخاب سمت راستِ باکس، متن سمت چپش. باکسِ حالت انتخاب‌شده با
             `:has()` کادر آبی/پس‌زمینه‌ی تیره‌ترِ متمایز می‌گیره. --}}
        .pbc-home-radio-row {
            display: flex; align-items: center; gap: 8px; padding: 10px 12px;
            margin-bottom: 8px; border: 1px solid #2b3542; border-radius: 8px;
            cursor: pointer; font-size: 12.5px; color: #dfe4ea; background: #1b2430;
        }
        .pbc-home-radio-row:hover { border-color: #445064; }
        .pbc-home-radio-row:has(input:checked) { border-color: #1967d2; background: #16233a; }
        .pbc-home-radio-row input[type="radio"] { width: 16px; height: 16px; accent-color: #1967d2; cursor: pointer; flex-shrink: 0; }
        {{-- «فروشگاه ‹ تصاویر محصول»: متن توضیح کوچیک زیر هر ردیف رادیویی —
             همون رنگ/سایز خاکستریِ توضیحات مشترک این پنل (مثل «کاتالوگ محصول»)،
             فقط این‌بار به‌عنوان یک کلاس مستقل تا سه‌بار تکرار نشه. --}}
        .pbc-radio-desc { margin: -4px 0 12px; padding: 0 12px; font-size: 11.5px; color: #8b96a5; line-height: 1.8; text-align: center; }
        .pbc-add-page-link { display: inline-block; margin-top: 6px; font-size: 11.5px; color: #4d94ff; text-decoration: none; }
        .pbc-add-page-link:hover { text-decoration: underline; }

        .pbc-devices {
            flex: none; display: flex; align-items: center; justify-content: center; gap: 6px;
            padding: 10px; border-top: 1px solid #2b3542;
        }
        .pbc-device-btn {
            background: transparent; border: none; color: #8a94a3; font-size: 16px;
            padding: 8px 14px; border-radius: 6px; cursor: pointer;
        }
        .pbc-device-btn:hover { color: #fff; }
        .pbc-device-btn.is-active { background: #232d3a; color: #fff; }

        /* ═══ پاپ‌آپ رنگ واقعی (پورت‌شده از openColorPicker در ArtMentor) ═══ */
        .pbc-cp {
            display: none; position: fixed; z-index: 100010; width: 272px;
            background: #fff; border-radius: 10px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.28), 0 2px 8px rgba(0,0,0,0.15);
            direction: ltr; user-select: none; overflow: hidden;
        }
        .pbc-cp-header { display: flex; align-items: center; justify-content: space-between; padding: 9px 12px 8px; border-bottom: 1px solid #f1f5f9; }
        .pbc-cp-title { font-size: 12px; font-weight: 600; color: #374151; direction: rtl; }
        .pbc-cp-tools { display: flex; gap: 2px; }
        .pbc-cp-tools button { width: 27px; height: 27px; border: none; background: transparent; border-radius: 5px; cursor: pointer; color: #9ca3af; font-size: 12px; display: flex; align-items: center; justify-content: center; padding: 0; }
        .pbc-cp-tools button:hover { background: #f3f4f6; color: #374151; }
        .pbc-cp-gradient { width: 100%; height: 190px; position: relative; cursor: crosshair; display: block; }
        .pbc-cp-dot { position: absolute; width: 14px; height: 14px; border-radius: 50%; border: 2.5px solid #fff; box-shadow: 0 0 0 1px rgba(0,0,0,0.25), 0 1px 4px rgba(0,0,0,0.3); transform: translate(-50%,-50%); pointer-events: none; }
        .pbc-cp-sliders-row { display: flex; align-items: center; gap: 10px; padding: 10px 12px 6px; }
        .pbc-cp-preview-dot { width: 28px; height: 28px; border-radius: 50%; flex-shrink: 0; border: 1px solid rgba(0,0,0,0.12); }
        .pbc-cp-sliders { flex: 1; display: flex; flex-direction: column; gap: 9px; }
        .pbc-cp-slider-wrap { position: relative; height: 13px; border-radius: 7px; overflow: hidden; border: 1px solid rgba(0,0,0,0.07); }
        .pbc-cp-hue-wrap { background: linear-gradient(to right,#f00 0%,#ff0 17%,#0f0 33%,#0ff 50%,#00f 67%,#f0f 83%,#f00 100%); }
        .pbc-cp-alpha-bg { background-image: repeating-conic-gradient(#ccc 0% 25%, transparent 0% 50%); background-size: 6px 6px; position: absolute; inset: 0; }
        .pbc-cp-alpha-fg { position: absolute; inset: 0; }
        input[type=range].pbc-cp-slider { -webkit-appearance: none; appearance: none; position: absolute; inset: 0; width: 100%; height: 100%; background: transparent; cursor: pointer; border: none; outline: none; padding: 0; margin: 0; }
        input[type=range].pbc-cp-slider::-webkit-slider-thumb { -webkit-appearance: none; width: 15px; height: 15px; border-radius: 50%; background: #fff; border: 2px solid #fff; box-shadow: 0 0 0 1px rgba(0,0,0,0.25), 0 1px 4px rgba(0,0,0,0.25); cursor: pointer; }
        .pbc-cp-format-row { display: flex; align-items: center; gap: 6px; padding: 0 12px 10px; }
        .pbc-cp-format-tabs { display: flex; border: 1px solid #e5e7eb; border-radius: 6px; overflow: hidden; flex-shrink: 0; }
        .pbc-cp-format-tabs button { padding: 4px 7px; font-size: 10px; font-weight: 600; background: #fff; border: none; cursor: pointer; color: #9ca3af; letter-spacing: 0.3px; }
        .pbc-cp-format-tabs button.active { background: #f3f4f6; color: #374151; }
        .pbc-cp-format-tabs button:hover:not(.active) { background: #f9fafb; }
        .pbc-cp-hex-input { flex: 1; height: 30px; border: 1px solid #e5e7eb; border-radius: 6px; padding: 0 8px; font-size: 12px; font-family: monospace; color: #374151; letter-spacing: 0.5px; outline: none; }
        .pbc-cp-hex-input:focus { border-color: #0d6efd; box-shadow: 0 0 0 2px rgba(13,110,253,0.15); }
        .pbc-cp-swatches { display: none; flex-wrap: wrap; gap: 5px; padding: 8px 12px 11px; border-top: 1px solid #f1f5f9; }
        .pbc-cp-swatch { width: 21px; height: 21px; border-radius: 4px; cursor: pointer; border: 1px solid rgba(0,0,0,0.1); transition: transform 0.1s; }
        .pbc-cp-swatch:hover { transform: scale(1.2); }

        /* دکمه‌ی سواچ رنگ الان یک <button> واقعیه (نه <input type=color>) تا
           پاپ‌آپ بالا رو باز کنه؛ ظاهرش دقیقاً همون مربع رنگی قبلی */
        button.pbc-color-swatch { display: inline-block; }

        /* ═══ صفحه‌ی «CSS اضافی» ═══ */
        .pbc-css-editor-wrap { margin: 0 16px 16px; border: 1px solid #333e4d; border-radius: 8px; overflow: hidden; }
        .pbc-css-editor-wrap .CodeMirror { direction: ltr; font-size: 13px; }

        /* 🐛 رفع باگ گزارش‌شده: کادر متنی «محتوا»ی «سربرگ (تنظیمات
           بیشتر)» بدون هیچ `.pbc-field` والدی رندر می‌شد، پس هیچ padding
           کناری‌ای نداشت و مستقیم به دیوارهای پنل می‌چسبید. طبق پیشنهاد
           کاربر، همون قاب/کادر بوردردار «CSS اضافی» رو گرفت (بدون
           CodeMirror — این‌جا یک textarea ساده‌ی معمولیه)، با ارتفاع
           پیش‌فرض کوتاه‌تر و همچنان قابل تغییر اندازه با دستگیره‌ی
           کشیدن (`resize:vertical`).
           🐛 کشف جانبیِ دوم (حین همین رفع): کلاس `pbc-input` که این
           textarea (و `#pbcMobileBelowCustomText`ی مشابه) داشت، هیچ‌جای
           این فایل تعریف نشده (تایپوی `pb-input`ی قدیمی آرت‌منتور) —
           پس این‌ها فقط ظاهر پیش‌فرض سفید/سیاه مرورگر رو داشتن، نه رنگ
           تیره‌ی این پنل. این‌جا با override مستقیم رنگ‌های استاندارد
           تیره‌ی همین فایل (`#232d3a`/`#333e4d`/`#fff`، همون‌هایی که
           `.pbc-select`/`.pbc-color-hex` دارن) رفع شد؛ `#pbcMobileBelowCustomText`ی
           صفحه‌ی «سربرگ (موبایل)» هم بعد از تأیید صریح کاربر با همین
           کلاس `.pbc-textarea-card` رفع شد (پایین‌تر همین فایل). */
        .pbc-textarea-card { border: 1px solid #333e4d; border-radius: 8px; overflow: hidden; }
        .pbc-textarea-card textarea {
            display: block; width: 100%; border: none; border-radius: 0; min-height: 56px;
            background: #232d3a; color: #fff; padding: 8px 10px; font-size: 12px; font-family: inherit; outline: none;
        }

        /* ═══ پاپ‌آپ «استایل کلی سایت» — پورت مستقیم (همون کلاس‌ها، عیناً
           همون مقادیر) از پاپ‌آپ عمومی partStyleEditor در
           modules/ArtMentor/Resources/views/index.blade.php، طبق درخواست
           صریح کاربر «۱۰۰٪ شبیه»؛ چون این پاپ‌آپ خودش یک کارت سفیدِ روشنه
           (نه بخشی از پنل تیره‌ی بیرونی)، رنگ‌های این کلاس‌ها هم عیناً
           نسخه‌ی روشن اصلی‌ان، نه رنگ‌های تیره‌ی .pbc-panel. */
        .pb-accordion-header {
            display: flex; justify-content: space-between; align-items: center;
            padding: 10px 16px; cursor: pointer; font-size: 13px; font-weight: 500;
            color: #555555; border-bottom: 1px solid #e6e9ec; background: #f9f9f9;
            user-select: none;
        }
        .pb-accordion-header:hover { background: #efefef; }
        .pb-accordion-body { padding: 12px 16px; border-bottom: 1px solid #e6e9ec; background: #ffffff; }
        .pb-label { display: block; font-size: 11px; color: #555555; margin-bottom: 4px; font-weight: 500; }
        .pb-input {
            width: 100%; height: 25px; padding: 0 10px; border: 1px solid #d5d8dc; border-radius: 6px;
            font-size: 12px; font-family: inherit; outline: none; transition: border-color 0.15s;
            background: #ffffff; color: #555555;
        }
        .pb-input:focus { border-color: #9b9b9b; box-shadow: 0 0 0 2px rgba(155,155,155,0.15); }
        .pb-input::placeholder { color: #aaaaaa; opacity: 1; }
        .pb-select:hover { border-color: #1967d2; }
        .pb-select {
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24'%3E%3Cpath fill='%236b7280' d='M7 10l5 5 5-5z'/%3E%3C/svg%3E");
            background-repeat: no-repeat; background-position: left 8px center;
            padding-left: 28px; cursor: pointer;
        }
        .pb-slider { -webkit-appearance:none; appearance:none; width:100%; height:3px; background:#d5d8dc; border-radius:2px; outline:none; cursor:pointer; }
        .pb-slider::-webkit-slider-thumb { -webkit-appearance:none; appearance:none; width:14px; height:14px; background:#555555; border-radius:50%; cursor:pointer; border:2px solid #fff; box-shadow:0 1px 3px rgba(0,0,0,0.2); }
        .pb-slider::-moz-range-thumb { width:14px; height:14px; background:#555555; border-radius:50%; cursor:pointer; border:2px solid #fff; box-shadow:0 1px 3px rgba(0,0,0,0.2); }
        .pb-color-preview {
            width: 24px; height: 24px; border-radius: 5px; cursor: pointer;
            flex-shrink: 0; padding: 0; border: 1px solid #e5e7eb;
            background-color: transparent;
            background-image: linear-gradient(to top right, transparent calc(50% - 1px), #ef4444 calc(50% - 1px), #ef4444 calc(50% + 1px), transparent calc(50% + 1px));
            position: relative; overflow: hidden;
        }
        .pb-color-preview-sm {
            width: 24px; height: 24px; border-radius: 5px; cursor: pointer;
            flex-shrink: 0; padding: 0; border: 1px solid #e5e7eb;
            background-color: transparent;
            background-image: linear-gradient(to top right, transparent calc(50% - 1px), #ef4444 calc(50% - 1px), #ef4444 calc(50% + 1px), transparent calc(50% + 1px));
            overflow: hidden;
        }
        .pb-link-btn {
            width: 25px; height: 25px; flex-shrink: 0; display: flex; align-items: center;
            justify-content: center; padding: 0; border: none; border-radius: 4px;
            background: transparent; color: #9ca3af; cursor: pointer; font-size: 11px; transition: all 0.15s;
        }
        .pb-link-btn:hover { background: #f1f5f9; }
        .pb-link-btn.active { background: #1967d2; color: #ffffff; }
        .pb-link-btn.active:hover { background: #1557b0; }
        .pb-btn-group { display: flex; border: 1px solid #d5d8dc; border-radius: 6px; overflow: hidden; }
        .pb-btn-group button {
            flex: 1; padding: 6px 4px; border: none; background: #f9f9f9; cursor: pointer;
            font-size: 11px; color: #555555; border-right: 1px solid #d5d8dc;
            transition: all 0.15s; font-family: inherit;
        }
        .pb-btn-group button:last-child { border-right: none; }
        .pb-btn-group button:hover { background: #e5e7eb; color: #555555; }
        .pb-btn-group button.active { background: #1967d2; color: #fff; }
        {{-- توگل تک‌دکمه‌ای «فعال/غیرفعال» (Capture95، «جستجو») — برخلاف
             `.pb-btn-group` (دو دکمه‌ی همیشه‌حاضر) یا `.pbc-switch`
             (پیل کوچیک بدون متن)، این یک دکمه‌ی تکی با متن حالت داخل
             خودشه؛ رنگ فعال طبق قانون رنگ‌بندی پروژه آبی (#1967d2) است،
             نه نارنجیِ عکس مرجع. --}}
        .pbc-toggle-pill {
            display: inline-flex; align-items: center; justify-content: center;
            min-width: 64px; height: 26px; padding: 0 12px; border-radius: 13px; border: none;
            font-size: 11.5px; font-weight: 700; cursor: pointer; color: #fff;
            background: #4b5563; font-family: inherit;
        }
        .pbc-toggle-pill.is-active { background: #1967d2; }
        {{-- «ابزارک‌ها» ‹ ویرایشگر متن/HTML (Capture124) — تب دیداری/کد
             تک‌بندی، عیناً هم‌رنگ بقیه‌ی پنل. --}}
        .pbc-rt-tab { background:#232d3a;border:1px solid #333e4d;color:#9aa4b2;font-size:11px;padding:4px 12px;border-radius:6px;cursor:pointer;font-family:inherit; }
        .pbc-rt-tab.is-active { background:#1967d2;color:#fff;border-color:#1967d2; }
        .pbc-rt-toolbar { display:flex;align-items:center;gap:2px;background:#182029;border:1px solid #333e4d;border-radius:6px 6px 0 0;padding:6px 8px; }
        .pbc-rt-toolbar button { background:none;border:none;color:#9aa4b2;cursor:pointer;font-size:13px;padding:4px 7px;border-radius:4px; }
        .pbc-rt-toolbar button:hover { background:#232d3a;color:#dfe4ea; }
        .pbc-rt-visual, .pbc-rt-code {
            width:100%; min-height:130px; background:#141a22; border:1px solid #333e4d; border-top:none;
            border-radius:0 0 6px 6px; color:#dfe4ea; font-size:12.5px; padding:10px; box-sizing:border-box;
        }
        .pbc-rt-code { font-family:monospace; resize:vertical; }
        .pbc-widget-editor-node { background:#1b232f; border:1px solid #2a3444; border-radius:8px; padding:12px; margin-bottom:6px; }
        {{-- ردیف‌های سوییچ/کانتینرِ ویرایشگر ابزارک — عمداً بدون padding
             افقیِ خودشون (`.pbc-widget-editor-node` این‌رو از قبل داره)
             تا لیبل/دکمه کل عرض واقعی رو بگیرن، نه یک نوار باریک وسط‌چین
             با فضای خالیِ بلااستفاده دو طرفش. --}}
        .pbc-widget-toggle-row { display:flex; align-items:center; justify-content:space-between; padding:7px 0; border-bottom:1px solid #232d3a; }
        .pbc-widget-toggle-row:last-child { border-bottom:none; }
        .pbc-toggle-pill-sm { min-width:42px; height:20px; padding:0 8px; font-size:10px; border-radius:10px; }
        .pbc-social-icon-preview-sm { width:24px; height:24px; font-size:11px; border-radius:5px; }
        {{-- انتخاب‌گر تصویریِ «طرح‌بندی» — کلاس عمومی و مشترک، اولین‌بار
             برای «پست‌ها و چرخ‌و‌فلک» ساخته شد، الان برای «گالری» هم
             دوباره استفاده می‌شه (و هر ویجت آینده‌ای با همین نیاز). حالت
             انتخاب‌شده کادر آبی می‌گیره (طبق تصریح دقیق کاربر: «عکس در
             حالت انتخاب‌شده و انتخاب‌نشده باید متفاوت باشد»). --}}
        .pbc-layout-tile-grid { display:grid; grid-template-columns:1fr 1fr; gap:8px; padding:10px 0; }
        .pbc-layout-tile-grid.pbc-layout-tile-grid-3col { grid-template-columns:1fr 1fr 1fr; }
        .pbc-layout-tile {
            display:flex; align-items:center; justify-content:center; padding:8px;
            background:#232d3a; border:2px solid #333e4d; border-radius:8px; cursor:pointer;
        }
        .pbc-layout-tile:hover { border-color:#4b5768; }
        .pbc-layout-tile.is-active { border-color:#1967d2; background:#1c2b40; }
        .pbc-layout-tile svg { display:block; }
        {{-- ردیف‌های فشرده‌ی دکمه‌ی سبک (طرح) وقتی تعدادشون زیاده (مثل ۷
             هدف «ساعات کاری») — فاصله‌ی عمودی کمتر + فونت لیبل محسوسا
             ریزتر از ۱۱px استاندارد، ولی هنوز کاملا خوانا. --}}
        .pbc-gse-trigger-row { padding:4px 0 !important; }
        .pbc-gse-trigger-row > label { font-size:9.5px !important; }
        .pb-field { margin-bottom: 12px; }
        .pb-part-bp-row { display:flex; align-items:center; gap:2px; }
        .pb-part-bp-btn { width:28px; height:28px; border:none; background:transparent; border-radius:5px; cursor:pointer; padding:0; color:#9ca3af; display:flex; align-items:center; justify-content:center; font-size:16px; }
        .pb-part-bp-btn i { font-family:'tabler-icons' !important; }
        .pb-part-bp-btn:hover { color:#1967d2; }
        .pb-part-bp-btn.active { color:#1967d2; }
        .pb-state-tabs { display: flex; gap: 4px; }
        .pb-state-tabs button { flex: 1; padding: 6px; border: 1px solid #e5e7eb; background: #fff; color: #6b7280; border-radius: 6px; font-size: 11px; cursor: pointer; font-family: inherit; transition: all 0.15s; }
        .pb-state-tabs button.active { background: #1967d2; color: #fff; border-color: #1967d2; }

        /* ═══ چیدمان داخلی پاپ‌آپ «استایل کلی سایت» (اسکلت overlay/کارت
           عیناً inline-style مرجع partStyleEditor، فقط این‌جا با یک کلاس
           سراسری toggle می‌شه، نه x-if) ═══ */
        #gseOverlay { position:fixed; inset:0; z-index:99999; display:none; align-items:center; justify-content:center; background:rgba(0,0,0,.6); }
        #gseOverlay.is-open { display:flex; }
        #gseCard { background:#fff; border-radius:16px; width:420px; max-width:96vw; max-height:88vh; display:flex; flex-direction:column; overflow:hidden; box-shadow:0 24px 64px rgba(0,0,0,.28); }

        /* ═══ منوی «طرح‌بندی» — دراپ‌داون لنگرشده به دکمه (Capture #82) ═══
           طبق قانون همیشگی/دائمی تک‌خطی: هر ۴ گزینه روی یک ردیف واحد، نه
           گرید ۲×۲ (اشتباه راند قبلی — عکس مرجع هم همه‌ی ۴ تا رو یک‌جا،
           در یک ردیف، نشون می‌داد). */
        .pbc-layout-menu {
            display: none; position: absolute; top: 100%; left: 0; margin-top: 6px;
            background: #232d3a; border: 1px solid #333e4d; border-radius: 10px;
            padding: 10px; box-shadow: 0 8px 24px rgba(0,0,0,.3); z-index: 30; width: 320px;
        }
        .pbc-layout-menu.is-open { display: block; }
        .pbc-layout-grid { display: flex; gap: 6px; }
        .pbc-layout-opt {
            flex: 1; min-width: 0;
            display: flex; flex-direction: column; align-items: center; gap: 6px;
            background: #1b2430; border: 2px solid transparent; border-radius: 8px;
            padding: 10px 4px; cursor: pointer; color: #cfd6df; font-size: 10px; text-align: center;
        }
        .pbc-layout-opt:hover { background: #2b3644; color: #fff; }
        .pbc-layout-opt i { font-size: 20px; color: #8a94a3; }
        .pbc-layout-opt:hover i { color: #4d94ff; }
        .pbc-layout-opt.active { border-color: #1967d2; color: #fff; }
        .pbc-layout-opt.active i { color: #1967d2; }

        /* ═══ منوی «نوار کناری» (Capture #83) — ۶ دکمه‌ی متن‌خالص، ۳تاـ۳تا
           در دو ردیف با تراز ستونی (CSS grid خودش این تراز رو تضمین
           می‌کنه)، نه یک ردیف تک مثل «طرح‌بندی» بالا — طبق توضیح صریح
           کاربر برای این فیلد به‌خصوص. ═══ */
        .pbc-sidebar-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; }
        .pbc-sidebar-opt {
            background: #1b2430; border: 2px solid transparent; border-radius: 8px;
            padding: 10px 6px; cursor: pointer; color: #cfd6df; font-size: 11px; text-align: center;
        }
        .pbc-sidebar-opt:hover { background: #2b3644; color: #fff; }
        .pbc-sidebar-opt.active { border-color: #1967d2; color: #fff; }

        /* 🐛 رفع باگ واقعی («فروشگاه ‹ تنظیمات بایگانی»، گزارش کاربر):
           `.pbc-layout-menu` پیش‌فرض `left:0` نسبت به یک wrapper کوچیک
           دور خودِ دکمه لنگر می‌شد (نه کل ردیف) — چون اون دکمه (طبق
           چیدمان `justify-content:space-between`) نزدیک لبه‌ی داخلیِ
           ردیفه، یک منوی با عرض ثابت (۳۲۰px) که از همون‌جا به‌سمت راست
           گسترش پیدا می‌کرد، از لبه‌ی راستِ پنل ۳۰۰px بیرون می‌زد —
           دقیقاً همون کلاس باگیِ قبلاً مستندشده‌ی «جداکننده». رفع: این
           کلاس مودیفایر رو کنار `pbc-layout-menu` بذار **و** `position:
           relative` رو از دور دکمه به دور کل ردیفِ فیلد منتقل کن (نه
           فقط دور دکمه) — این‌جوری منو دقیقاً هم‌عرضِ ردیف (که خودش
           همیشه داخل پنله) می‌مونه، فارغ از اینکه دکمه‌ی لنگر کجای ردیف
           باشه. */
        .pbc-menu-centered { left: 0; right: 0; width: auto; }

        /* 🐛 رفع باگ واقعی («فروشگاه ‹ تنظیمات بایگانی»، گزارش کاربر):
           لیبل‌های خیلی بلند (مثلاً «مخفی کردن خرید محصولات فروخته‌شده؟»)
           وقتی کنترل هم‌ردیف‌شون (toggle/input) فضای کافی نمی‌ذاره، به
           دو خط می‌شکستن — نقض قانون تک‌خطی. عیناً همون الگوی اثبات‌شده‌ی
           «ثابت بودن ارتفاع دکمه‌ها»ی `.pbc-tile`: متن با ellipsis بریده
           می‌شه، متن کامل با `title` روی خودِ اسپن به‌شکل تولتیپ مرورگر
           در دسترس می‌مونه — هیچ اطلاعاتی گم نمی‌شه. */
        .pbc-label-ellipsis { display: block !important; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; min-width: 0; flex: 1; }

        /* ═══ منوی «عنوان و راهنمای مسیر (جداکننده)» (Capture259) — ۶۶
           کاشی (۶۵ شکل واقعی + «غیرفعال»)، ۴تاـ۴تا، پنل اسکرول‌شونده.
           رنگ حالت فعال طبق قانون همیشگی پروژه آبی برنده، نه نارنجیِ
           عکس مرجع.
           🐛 رفع باگ واقعی (گزارش کاربر): `position:relative` قبلاً فقط
           دور خودِ دکمه (~۷۵px عرض) بود، نه کل ردیف — پس منوی ۳۲۰px
           نسبت به یک لنگر ~۷۵پیکسلیِ چسبیده به لبه‌ی چپِ ردیف باز
           می‌شد و ۵۰+ پیکسل از سمت راست پنل (۳۰۰px) بیرون می‌زد، دقیقاً
           همون «کادرها از سمت راست دیده نمی‌شن». رفع شد با انتقال
           `position:relative` به کل ردیف (نه فقط دکمه) + `left:0;
           right:0` (به‌جای عرض ثابت) تا منو دقیقاً هم‌عرض خودِ ردیف
           بشه — امن برای هر عرض پنلی، بدون عدد جادویی. اسکرول هم به یک
           `<div>` داخلیِ جدا منتقل شد تا اسکرول‌بار داخل padding خودش
           بمونه، نه روی لبه‌ی کاشی‌ها. ═══ */
        .pbc-divider-menu { left: 0; right: 0; width: auto; padding: 0; overflow: visible; }
        .pbc-divider-scroll { max-height: 380px; overflow-y: auto; padding: 10px; }
        .pbc-divider-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; }
        .pbc-divider-tile {
            background: #fff; border: 2px solid transparent; border-radius: 8px;
            padding: 4px; cursor: pointer; overflow: hidden;
        }
        .pbc-divider-tile svg { width: 100%; height: 30px; display: block; fill: #1967d2; }
        .pbc-divider-tile.is-disabled-tile { display: flex; align-items: center; justify-content: center; height: 30px; background: #f1f3f6; }
        .pbc-divider-tile.is-disabled-tile i { font-size: 17px; color: #475569; }
        .pbc-divider-tile:hover { border-color: #4d94ff; }
        .pbc-divider-tile.active { border-color: #1967d2; }

        /* ═══ منوی «وبلاگ ‹ تنظیمات بایگانی» ‹ «الگو» (Capture108) — ۱۵
           کاشیِ mockup صفحه‌ی ژنریک (مستطیل‌های خاکستری، بدون معنای
           معنایی خاص هرکدوم — فقط شماره‌گذاری «الگو ۱» تا «الگو ۱۵»،
           چون عکس مرجع هیچ اسم/توضیح متنی برای هر آیکون نداد). عیناً
           همون مکانیزم پاپ‌آپ اسکرول‌شونده‌ی «جداکننده» (`.pbc-divider-menu`/
           `.pbc-divider-scroll`) reuse شد، فقط با یک گرید/تایل جدید
           (پس‌زمینه‌ی سفید + مستطیل‌های خاکستری، به‌جای مسیر SVG رنگی). ═══ */
        .pbc-pattern-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; }
        .pbc-pattern-tile {
            background: #fff; border: 2px solid transparent; border-radius: 8px;
            padding: 4px; cursor: pointer; overflow: hidden;
        }
        .pbc-pattern-tile svg { width: 100%; height: 46px; display: block; }
        .pbc-pattern-tile span { display: block; font-size: 9px; color: #64748b; text-align: center; margin-top: 2px; }
        .pbc-pattern-tile:hover { border-color: #4d94ff; }
        .pbc-pattern-tile.active { border-color: #1967d2; }

        /* ═══ پنل «فهرست‌ها» — روی سیستم واقعی Menu/MenuService کار می‌کنه
           (تصمیم صریح کاربر)، نه یک Setting بوت‌استرپی. ═══ */
        .pbc-menu-row {
            display: flex; align-items: center; justify-content: space-between; gap: 8px;
            background: #232d3a; border: 1px solid #333e4d; border-radius: 8px;
            padding: 10px 12px; margin: 0 16px 8px; cursor: pointer; font-size: 12.5px; color: #dfe4ea;
        }
        .pbc-menu-row:hover { border-color: #4d94ff; }
        .pbc-menu-row small { display: block; color: #9aa4b2; font-size: 10.5px; margin-top: 2px; }
        .pbc-menu-node { background: #1b2430; border: 1px solid #333e4d; border-radius: 8px; padding: 8px 10px; }
        .pbc-menu-node-row { display: flex; align-items: center; gap: 8px; font-size: 12px; }
        .pbc-menu-node-handle { cursor: move; color: #6b7684; flex-shrink: 0; }
        .pbc-menu-node-dot { width: 7px; height: 7px; border-radius: 50%; flex-shrink: 0; background: #3fb950; }
        .pbc-menu-node-dot.is-inactive { background: #6b7684; }
        .pbc-menu-node-info { flex: 1; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; color: #dfe4ea; }
        .pbc-menu-node-info small { color: #6b7684; margin-right: 6px; }
        {{-- طبق درخواست صریح کاربر: به‌جای متن (که فضای زیادی می‌گرفت و
             خوندن اسم/محتوای آیتم رو سخت می‌کرد)، آیکون‌های کوچیک و
             خوانا — همیشه با هاور آبی (accent اصلی پروژه)، دکمه‌ی حذف
             idle هم قرمز. --}}
        {{-- طبق درخواست صریح کاربر: خودِ ۴ آیکون به هم نزدیک‌تر از فاصله‌ی
             عمومی ردیف (handle/dot/info) — دکمه‌ی حذف (آخرین بچه، پس در
             RTL سمت چپِ کل ردیف) سرجاش می‌مونه، بقیه بهش نزدیک می‌شن. --}}
        .pbc-menu-node-actions { display: flex; align-items: center; gap: 2px; flex-shrink: 0; }
        .pbc-menu-node-btn { background: none; border: none; color: #9aa4b2; font-size: 15px; line-height: 1; cursor: pointer; flex-shrink: 0; padding: 2px; }
        .pbc-menu-node-btn:hover { color: #1967d2; }
        .pbc-menu-node-btn.is-danger { color: #e74c3c; }
        .pbc-menu-node-btn.is-danger:hover { color: #1967d2; }
        .pbc-menu-children { list-style: none; margin: 8px 0 0; padding: 0; margin-right: 20px; display: flex; flex-direction: column; gap: 6px; }
        .pbc-menu-edit-form { margin-top: 8px; padding-top: 8px; border-top: 1px dashed #333e4d; display: flex; flex-direction: column; gap: 6px; }
        .pbc-menu-picker-overlay {
            display: none; position: fixed; inset: 0; background: rgba(0,0,0,.5); z-index: 200;
            align-items: center; justify-content: center;
        }
        .pbc-menu-picker-overlay.is-open { display: flex; }
        .pbc-menu-picker-card {
            width: 340px; max-height: 80vh; overflow-y: auto; background: #1b2430; border: 1px solid #333e4d;
            border-radius: 10px; padding: 14px;
        }
        .pbc-menu-picker-accordion-head {
            display: flex; align-items: center; justify-content: space-between; cursor: pointer;
            padding: 8px 0; color: #dfe4ea; font-size: 12.5px; font-weight: 700; border-top: 1px solid #333e4d;
        }
        .pbc-menu-picker-accordion-body { display: none; padding: 4px 0 10px; }
        .pbc-menu-picker-accordion-body.is-open { display: block; }
        .pbc-menu-picker-check-row {
            display: flex; align-items: center; justify-content: space-between; gap: 8px;
            padding: 5px 0; font-size: 12px; color: #cfd6df;
        }
    </style>
</head>
<body>

    <aside class="pbc-panel">
        <div class="pbc-topbar">
            <a href="{{ route('admin.themes.index') }}" class="pbc-btn-close" title="بازگشت به لیست قالب‌ها">✕</a>
            <span class="pbc-title">سفارشی‌سازی قالب بوت‌استرپ کلاسیک</span>
            <button type="button" class="pbc-btn-publish" id="pbcPublishBtn">انتشار</button>
        </div>

        <div class="pbc-status">
            تغییرات فقط پس از «انتشار» روی سایت واقعی ذخیره می‌شن — تا آن زمان فقط همین پیش‌نمایش را می‌بینید.
        </div>

        <div class="pbc-body">

            {{-- ═══ سطح ۱ — منوی اصلی ═══ --}}
            <div class="pbc-page is-active" data-page="root">
                <div class="pbc-row" data-goto="general">عمومی <span class="pbc-chevron"><i class="ti ti-caret-left"></i></span></div>
                <div class="pbc-row" data-goto="typography">تایپوگرافی <span class="pbc-chevron"><i class="ti ti-caret-left"></i></span></div>
                <div class="pbc-row" data-goto="header">سربرگ <span class="pbc-chevron"><i class="ti ti-caret-left"></i></span></div>
                <div class="pbc-row" data-goto="footer">پاورقی <span class="pbc-chevron"><i class="ti ti-caret-left"></i></span></div>
                <div class="pbc-row" data-goto="blog">وبلاگ <span class="pbc-chevron"><i class="ti ti-caret-left"></i></span></div>
                <div class="pbc-row" data-goto="project">پروژه‌ها <span class="pbc-chevron"><i class="ti ti-caret-left"></i></span></div>
                <div class="pbc-row" data-goto="site-identity">هویت سایت <span class="pbc-chevron"><i class="ti ti-caret-left"></i></span></div>
                <div class="pbc-row" data-goto="menus">فهرست‌ها <span class="pbc-chevron"><i class="ti ti-caret-left"></i></span></div>
                <div class="pbc-row" data-goto="shop">فروشگاه <span class="pbc-chevron"><i class="ti ti-caret-left"></i></span></div>
                <div class="pbc-row" data-goto="widgets">ابزارک‌ها <span class="pbc-chevron"><i class="ti ti-caret-left"></i></span></div>
                <div class="pbc-row" data-goto="home-settings">تنظیمات برگه خانه <span class="pbc-chevron"><i class="ti ti-caret-left"></i></span></div>
                <div class="pbc-row" data-goto="extra-css">CSS اضافی <span class="pbc-chevron"><i class="ti ti-caret-left"></i></span></div>
                <div class="pbc-row is-disabled" data-goto="placeholder" data-placeholder-title="پشتیبان‌گیری / بازیابی">پشتیبان‌گیری / بازیابی <span class="pbc-chevron"><i class="ti ti-caret-left"></i></span></div>
            </div>

            {{-- ═══ سطح ۲ — سربرگ ═══
                 فقط شِل ناوبری — هر ۱۳ ردیف فعلاً placeholder صادقانه‌ان،
                 طبق درخواست کاربر («به ترتیب اقدام کنیم و بسازیم») با
                 اسکرین‌شات‌های بعدی یکی‌یکی محتوای واقعی می‌گیرن —
                 دقیقاً همون روش «شِل کامل اول، محتوا بعداً» که «عمومی»
                 هم باهاش شروع شد. --}}
            <div class="pbc-page" data-page="header">
                <div class="pbc-crumb" data-goto="root"><i class="ti ti-arrow-big-right-lines"></i><span>سربرگ</span></div>
                <div class="pbc-row" data-goto="header-logo">لوگو <span class="pbc-chevron"><i class="ti ti-caret-left"></i></span></div>
                <div class="pbc-row" data-goto="header-social">شبکه‌های اجتماعی <span class="pbc-chevron"><i class="ti ti-caret-left"></i></span></div>
                <div class="pbc-row" data-goto="header-pattern">سربرگ (الگوی دلخواه) <span class="pbc-chevron"><i class="ti ti-caret-left"></i></span></div>
                <div class="pbc-row" data-goto="header-topbar">سربرگ (نوار بالا) <span class="pbc-chevron"><i class="ti ti-caret-left"></i></span></div>
                <div class="pbc-row" data-goto="header-main">سربرگ (اصلی) <span class="pbc-chevron"><i class="ti ti-caret-left"></i></span></div>
                <div class="pbc-row" data-goto="header-bottom">سربرگ (نوار پائین) <span class="pbc-chevron"><i class="ti ti-caret-left"></i></span></div>
                <div class="pbc-row" data-goto="header-sticky">سربرگ (چسبان) <span class="pbc-chevron"><i class="ti ti-caret-left"></i></span></div>
                <div class="pbc-row" data-goto="header-mobile">سربرگ (موبایل) <span class="pbc-chevron"><i class="ti ti-caret-left"></i></span></div>
                <div class="pbc-row" data-goto="header-extra">سربرگ (تنظیمات بیشتر) <span class="pbc-chevron"><i class="ti ti-caret-left"></i></span></div>
                <div class="pbc-row" data-goto="header-fixed-mobile-nav">ثابت (ناوبری موبایل) <span class="pbc-chevron"><i class="ti ti-caret-left"></i></span></div>
                <div class="pbc-row" data-goto="header-sticky-side">ثابت (سمت چسبان) <span class="pbc-chevron"><i class="ti ti-caret-left"></i></span></div>
                <div class="pbc-row" data-goto="header-title-breadcrumb">عنوان و راهنمای مسیر <span class="pbc-chevron"><i class="ti ti-caret-left"></i></span></div>
                <div class="pbc-row" data-goto="header-title-breadcrumb-divider">عنوان و راهنمای مسیر (جداکننده) <span class="pbc-chevron"><i class="ti ti-caret-left"></i></span></div>
            </div>

            {{-- ═══ سطح ۲ — پاورقی ═══
                 هر ۶ ردیف طبق درخواست صریح کاربر، اکثراً reuse مستقیم از
                 معماری همتای «سربرگ»ِ همین فایل (زونPrefix جدید برای
                 «نوار بالا»/«نوار پائین»، دیکشنری جداکننده‌ی مستقل با
                 Setting جدا برای «جداکننده»). --}}
            <div class="pbc-page" data-page="footer">
                <div class="pbc-crumb" data-goto="root"><i class="ti ti-arrow-big-right-lines"></i><span>پاورقی</span></div>
                <div class="pbc-row" data-goto="footer-pattern">پاورقی (الگوی دلخواه) <span class="pbc-chevron"><i class="ti ti-caret-left"></i></span></div>
                <div class="pbc-row" data-goto="footer-divider">پاورقی (جداکننده) <span class="pbc-chevron"><i class="ti ti-caret-left"></i></span></div>
                <div class="pbc-row" data-goto="footer-top">پاورقی (نوار بالا) <span class="pbc-chevron"><i class="ti ti-caret-left"></i></span></div>
                <div class="pbc-row" data-goto="footer-widgets">پاورقی (ابزارک‌ها) <span class="pbc-chevron"><i class="ti ti-caret-left"></i></span></div>
                <div class="pbc-row" data-goto="footer-bottom">پاورقی (نوار پائین) <span class="pbc-chevron"><i class="ti ti-caret-left"></i></span></div>
                <div class="pbc-row" data-goto="footer-extra">پاورقی (تنظیمات بیشتر) <span class="pbc-chevron"><i class="ti ti-caret-left"></i></span></div>
            </div>

            {{-- ═══ سطح ۲ — وبلاگ ═══
                 فقط ۲ ردیف، طبق تصریح دقیق کاربر. --}}
            <div class="pbc-page" data-page="blog">
                <div class="pbc-crumb" data-goto="root"><i class="ti ti-arrow-big-right-lines"></i><span>وبلاگ</span></div>
                <div class="pbc-row" data-goto="blog-archive-settings">تنظیمات بایگانی <span class="pbc-chevron"><i class="ti ti-caret-left"></i></span></div>
                <div class="pbc-row" data-goto="blog-archive-styling">استایل دهی به آرشیو <span class="pbc-chevron"><i class="ti ti-caret-left"></i></span></div>
                <div class="pbc-row" data-goto="blog-single-settings">تنظیمات برای هر نوشته <span class="pbc-chevron"><i class="ti ti-caret-left"></i></span></div>
                <div class="pbc-row" data-goto="blog-single-styling">طرح‌ها برای هر نوشته <span class="pbc-chevron"><i class="ti ti-caret-left"></i></span></div>
                <div class="pbc-row" data-goto="blog-search">صفحه جستجو <span class="pbc-chevron"><i class="ti ti-caret-left"></i></span></div>
            </div>

            {{-- ═══ سطح ۳ — وبلاگ ‹ تنظیمات بایگانی ═══
                 «نوع عنوان»/«نوارکناری»: عیناً همون معماری متن‌محور
                 `wireTextGridDropdown` (سربرگ ‹ عنوان و راهنمای مسیر) —
                 دو Setting کاملاً جدا و مستقل، فقط همون تابع دوباره صدا
                 زده می‌شه. «الگو»: انتخاب‌گر ۱۵کاشی‌ی جدید (mockup
                 صفحه‌ی ژنریک، بدون معنای معنایی خاص هرکدوم — عکس مرجع
                 هیچ اسمی نداد، شماره‌گذاری «الگو ۱..۱۵» گزارش می‌شه).
                 «اندازه تصویر»: لیست دقیق Capture109 با ترجمه‌های
                 صریح کاربر. --}}
            <div class="pbc-page" data-page="blog-archive-settings">
                <div class="pbc-crumb" data-goto="blog"><i class="ti ti-arrow-big-right-lines"></i><span>وبلاگ - تنظیمات بایگانی</span></div>

                @php
                    $bcBlogTitleTypeOptions = [
                        'default' => '~ پیش‌فرض ~',
                        'disabled' => 'غیرفعال',
                        'title-breadcrumb' => 'عنوان و راهنمای مسیر',
                        'custom-image' => 'تصویر دلخواه',
                        'custom-shortcode' => 'کد کوتاه دلخواه',
                        'custom-page-content' => 'محتوای برگه دلخواه',
                    ];
                    $bcBlogSidebarOptions = [
                        'default' => '~ پیش‌فرض ~',
                        'none' => 'بدون نوار کناری',
                        'full-width' => 'عرض کامل',
                        'centered' => 'وسط چین',
                        'right' => 'نوار کناری راست',
                        'left' => 'نوار کناری چپ',
                        'right-narrow' => 'نوار کناری کوچک راست',
                        'left-narrow' => 'نوار کناری کوچک چپ',
                        'both' => 'نوار کناری دو طرف',
                        'both-narrow' => 'نوار کناری کوچک دو طرف',
                    ];
                    $bcBlogImageSizeOptions = [
                        'default' => '~ پیش‌فرض ~',
                        'thumbnail' => 'تصویر بند انگشتی',
                        'medium' => 'متوسط',
                        'medium_large' => 'متوسط، بزرگ',
                        'large' => 'بزرگ',
                        '1536x1536' => '1536x1536',
                        '2048x2048' => '2048x2048',
                        'codevz_360_320' => 'codevz_360_320',
                        'codevz_600_600' => 'codevz_600_600',
                        'codevz_1200_200' => 'codevz_1200_200',
                        'codevz_1200_500' => 'codevz_1200_500',
                        'codevz_600_1000' => 'codevz_600_1000',
                        'codevz_600_9999' => 'codevz_600_9999',
                        'woocommerce_thumbnail' => 'تصویر بندانگشتی art-shop',
                        'woocommerce_single' => 'تک محصول art-shop',
                        'woocommerce_gallery_thumbnail' => 'تصویر بندانگشتی گالری art-shop',
                    ];
                @endphp

                <div class="pbc-field">
                    <div style="display:flex;align-items:center;justify-content:space-between">
                        <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">نوع عنوان</label>
                        <div style="position:relative">
                            <button type="button" id="pbcBlogTitleTypeBtn" style="display:flex;align-items:center;gap:6px;background:#232d3a;border:1px solid #333e4d;border-radius:6px;padding:6px 10px;color:#dfe4ea;cursor:pointer;font-size:12px">
                                <i class="ti ti-browser" aria-hidden="true"></i>
                                <span id="pbcBlogTitleTypeBtnLabel">{{ $bcBlogTitleTypeOptions[$settings['blog_archive_title_type']] }}</span>
                            </button>
                            <div id="pbcBlogTitleTypeMenu" class="pbc-layout-menu" style="width:280px">
                                <div class="pbc-sidebar-grid">
                                    @foreach ($bcBlogTitleTypeOptions as $bcKey => $bcLabel)
                                        <button type="button" class="pbc-sidebar-opt {{ $settings['blog_archive_title_type'] === $bcKey ? 'active' : '' }}" data-blog-title-type="{{ $bcKey }}" data-label="{{ $bcLabel }}">{{ $bcLabel }}</button>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="pbc-field" id="pbcBlogTitleImageField" style="{{ $settings['blog_archive_title_type'] === 'custom-image' ? '' : 'display:none' }}">
                    <div style="display:flex;align-items:center;gap:8px">
                        <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea;white-space:nowrap">تصویر</label>
                        <button type="button" class="pbc-btn-small" id="pbcBlogTitleImagePick">بارگذاری</button>
                        <input type="file" id="pbcBlogTitleImageFile" accept="image/*" style="display:none">
                        <input type="text" class="pbc-color-hex" id="pbcBlogTitleImageUrl" style="flex:1" placeholder="آدرس تصویر" value="{{ $settings['blog_archive_title_image'] }}">
                    </div>
                    <p class="pbc-field-hint">بارگذاری مستقیم تا حدود ۴۰ کیلوبایت؛ برای تصویر بزرگ‌تر آدرس مستقیم بگذارید.</p>
                </div>

                <div class="pbc-field" id="pbcBlogTitleShortcodeField" style="{{ $settings['blog_archive_title_type'] === 'custom-shortcode' ? '' : 'display:none' }}">
                    <div style="display:flex;align-items:center;gap:8px">
                        <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea;white-space:nowrap">کد کوتاه</label>
                        <input type="text" class="pbc-color-hex" id="pbcBlogTitleShortcode" style="flex:1" placeholder="HTML یا کد کوتاه" value="{{ $settings['blog_archive_title_shortcode'] }}">
                    </div>
                </div>

                <div class="pbc-field" id="pbcBlogTitlePageField" style="{{ $settings['blog_archive_title_type'] === 'custom-page-content' ? '' : 'display:none' }}">
                    <div style="display:flex;align-items:center;justify-content:space-between">
                        <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">برگه</label>
                        <select class="pbc-select" id="pbcBlogTitlePage">
                            <option value="">— انتخاب کنید —</option>
                            @foreach ($settings['home_pages'] as $bcPg)
                                <option value="{{ $bcPg->id }}" {{ (string) $settings['blog_archive_title_page'] === (string) $bcPg->id ? 'selected' : '' }}>{{ $bcPg->title }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="pbc-field">
                    <div style="display:flex;align-items:center;justify-content:space-between">
                        <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">نوارکناری</label>
                        <div style="position:relative">
                            <button type="button" id="pbcBlogSidebarBtn" style="display:flex;align-items:center;gap:6px;background:#232d3a;border:1px solid #333e4d;border-radius:6px;padding:6px 10px;color:#dfe4ea;cursor:pointer;font-size:12px">
                                <i class="ti ti-layout-sidebar" aria-hidden="true"></i>
                                <span id="pbcBlogSidebarBtnLabel">{{ $bcBlogSidebarOptions[$settings['blog_archive_sidebar']] }}</span>
                            </button>
                            <div id="pbcBlogSidebarMenu" class="pbc-layout-menu" style="width:300px">
                                <div class="pbc-sidebar-grid">
                                    @foreach ($bcBlogSidebarOptions as $bcKey => $bcLabel)
                                        <button type="button" class="pbc-sidebar-opt {{ $settings['blog_archive_sidebar'] === $bcKey ? 'active' : '' }}" data-blog-sidebar="{{ $bcKey }}" data-label="{{ $bcLabel }}">{{ $bcLabel }}</button>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="pbc-field">
                    <div style="display:flex;align-items:center;justify-content:space-between">
                        <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">الگو</label>
                        <div style="position:relative">
                            <button type="button" id="pbcBlogPatternBtn" style="display:flex;align-items:center;gap:6px;background:#232d3a;border:1px solid #333e4d;border-radius:6px;padding:6px 10px;color:#dfe4ea;cursor:pointer;font-size:12px">
                                <i class="ti ti-layout-grid" aria-hidden="true"></i>
                                <span id="pbcBlogPatternBtnLabel">~ انتخاب ~</span>
                            </button>
                            <div id="pbcBlogPatternMenu" class="pbc-layout-menu pbc-divider-menu" style="width:300px">
                                <div class="pbc-divider-scroll">
                                    <div class="pbc-pattern-grid" id="pbcBlogPatternGrid"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>توضیحات بعدی</span>
                        <button type="button" class="pbc-toggle-pill {{ $settings['blog_archive_description_after'] ? 'is-active' : '' }}" id="pbcBlogDescriptionAfter">{{ $settings['blog_archive_description_after'] ? 'فعال' : 'غیرفعال' }}</button>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>نگهدارنده</span>
                        <button type="button" class="pbc-toggle-pill {{ $settings['blog_archive_placeholder_enabled'] ? 'is-active' : '' }}" id="pbcBlogPlaceholderEnabled">{{ $settings['blog_archive_placeholder_enabled'] ? 'فعال' : 'غیرفعال' }}</button>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>ارتفاع تصاویر دوتایی</span>
                        <button type="button" class="pbc-toggle-pill {{ $settings['blog_archive_dual_image_height'] ? 'is-active' : '' }}" id="pbcBlogDualImageHeight">{{ $settings['blog_archive_dual_image_height'] ? 'فعال' : 'غیرفعال' }}</button>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>اندازه تصویر</span>
                        <select class="pbc-select" id="pbcBlogImageSize">
                            @foreach ($bcBlogImageSizeOptions as $bcKey => $bcLabel)
                                <option value="{{ $bcKey }}" {{ $settings['blog_archive_image_size'] === $bcKey ? 'selected' : '' }}>{{ $bcLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="pbc-field">
                    <div style="display:flex;align-items:center;justify-content:space-between">
                        <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">تعداد پست ها در هر صفحه</label>
                        <input type="number" class="pb-input" style="width:64px" min="1" max="50" step="1" id="pbcBlogPostsPerPageNum" value="{{ $settings['blog_archive_posts_per_page'] }}">
                    </div>
                    <input type="range" style="width:100%;margin-top:8px" min="1" max="20" step="1" id="pbcBlogPostsPerPageRange" value="{{ $settings['blog_archive_posts_per_page'] }}">
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>گزیده ای توسط</span>
                        <select class="pbc-select" id="pbcBlogExcerptBy">
                            <option value="words" {{ $settings['blog_archive_excerpt_by'] === 'words' ? 'selected' : '' }}>کلمات</option>
                            <option value="chars" {{ $settings['blog_archive_excerpt_by'] === 'chars' ? 'selected' : '' }}>حروف</option>
                        </select>
                    </div>
                </div>

                <div class="pbc-field">
                    <div style="display:flex;align-items:center;justify-content:space-between">
                        <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">چکیده</label>
                        <input type="number" class="pb-input" style="width:64px" min="0" max="200" step="1" id="pbcBlogExcerptLengthNum" value="{{ $settings['blog_archive_excerpt_length'] }}">
                    </div>
                    <input type="range" style="width:100%;margin-top:8px" min="0" max="100" step="1" id="pbcBlogExcerptLengthRange" value="{{ $settings['blog_archive_excerpt_length'] }}">
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>ادامه مطلب</span>
                        <input type="text" class="pb-input" style="width:160px" id="pbcBlogReadmoreText" value="{{ $settings['blog_archive_readmore_text'] }}">
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>ادامه مطلب</span>
                        <button type="button" class="pbc-social-icon-preview" id="pbcBlogReadmoreIconPick" data-icon="{{ $settings['blog_archive_readmore_icon'] }}"><i class="{{ $settings['blog_archive_readmore_icon'] ?: 'fa-solid fa-arrow-left' }}"></i></button>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>آیکون هاور</span>
                        <button type="button" class="pbc-social-icon-preview" id="pbcBlogHoverIconPick" data-icon="{{ $settings['blog_archive_hover_icon'] }}"><i class="{{ $settings['blog_archive_hover_icon'] ?: 'fa-solid fa-link' }}"></i></button>
                    </div>
                </div>
            </div>

            {{-- ═══ سطح ۳ — وبلاگ ‹ استایل دهی به آرشیو (Capture269) ═══
                 ۱۰ کاشی گروه اصلی + ۴ کاشی گروه «متا نوشته‌ها». طبق
                 تصریح دقیق کاربر، «کانتینر»/«چکیده» (گروه اصلی) و هر ۴
                 کاشی «متا نوشته‌ها» بدون تب شناور؛ بقیه با تب شناور.
                 ⚠️ یک تفسیر گزارش‌شده: متن کاربر «آیکون تماس» رو در
                 لیست ۱۰تایی گروه اصلی آورد — این پایین‌تر هیچ فیلد
                 «تماس»ی توی همین صفحه نداره (کپی‌پیستِ اسم از پیام
                 قبلی «پاورقی ‹ تنظیمات بیشتر»)؛ چون خودِ این صفحه یک
                 فیلد واقعی «آیکون هاور» داره که تا این لحظه بدون کاشی
                 استایل مونده بود، جایگزین منطقی همون شد. --}}
            <div class="pbc-page" data-page="blog-archive-styling">
                <div class="pbc-crumb" data-goto="blog"><i class="ti ti-arrow-big-right-lines"></i><span>وبلاگ - استایل دهی به آرشیو</span></div>

                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="blog-archive-container"><i class="fa-solid fa-square"></i><span>کانتینر</span></div>
                    <div class="pbc-tile" data-gse-open="blog-archive-posts"><i class="fa-regular fa-file-lines"></i><span>نوشته‌ها</span></div>
                    <div class="pbc-tile" data-gse-open="blog-archive-image"><i class="fa-regular fa-image"></i><span>تصویر</span></div>
                    <div class="pbc-tile" data-gse-open="blog-archive-hover-icon"><i class="fa-solid fa-link"></i><span>آیکون هاور</span></div>
                    <div class="pbc-tile" data-gse-open="blog-archive-package"><i class="fa-solid fa-box"></i><span>بسته بندی</span></div>
                    <div class="pbc-tile" data-gse-open="blog-archive-title"><i class="fa-solid fa-heading"></i><span>عنوان</span></div>
                    <div class="pbc-tile" data-gse-open="blog-archive-pagination"><i class="fa-solid fa-table-cells"></i><span>صفحه بندی</span></div>
                    <div class="pbc-tile" data-gse-open="blog-archive-readmore"><i class="fa-solid fa-arrow-left"></i><span>ادامه مطلب</span></div>
                    <div class="pbc-tile" data-gse-open="blog-archive-readmore-icon"><i class="fa-regular fa-hand-pointer"></i><span>آیکون ادامه مطلب</span></div>
                    <div class="pbc-tile" data-gse-open="blog-archive-excerpt"><i class="fa-regular fa-file-word"></i><span>چکیده</span></div>
                </div>

                <div class="pbc-section-bar"><span>متا نوشته‌ها</span> <i class="fa-solid fa-tag"></i></div>
                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="blog-archive-meta-container"><i class="fa-solid fa-square"></i><span>کانتینر</span></div>
                    <div class="pbc-tile" data-gse-open="blog-archive-meta-avatar"><i class="fa-regular fa-user"></i><span>آواتار</span></div>
                    <div class="pbc-tile" data-gse-open="blog-archive-meta-title"><i class="fa-solid fa-heading"></i><span>عنوان</span></div>
                    <div class="pbc-tile" data-gse-open="blog-archive-meta-date"><i class="fa-regular fa-calendar"></i><span>تاریخ</span></div>
                </div>
            </div>

            {{-- ═══ سطح ۳ — وبلاگ ‹ تنظیمات برای هر نوشته (Capture110) ═══
                 «نوارکناری»: عیناً همون تابع `wireTextGridDropdown` و ۱۰
                 گزینه‌ی «وبلاگ ‹ تنظیمات بایگانی»، این‌بار با Setting
                 مستقل (`blog_single_sidebar`، نه `blog_archive_sidebar`).
                 «ویژگی‌ها»: عیناً همون الگوی `.pbc-check-cols`/
                 `.pbc-check-row` که برای «آیکون‌های اشتراک‌گذاری ‹ نوع
                 پست» ساخته شده. «نوشته‌های مرتبط» (تعداد ستون): چون فقط
                 ۴ گزینه‌ی متنی ساده‌ست، دوباره از `wireTextGridDropdown`
                 استفاده شد. --}}
            <div class="pbc-page" data-page="blog-single-settings">
                <div class="pbc-crumb" data-goto="blog"><i class="ti ti-arrow-big-right-lines"></i><span>وبلاگ - تنظیمات برای هر نوشته</span></div>

                @php
                    $bcBlogSingleRelatedColumnsOptions = [
                        'none' => 'هیچکدام',
                        '2' => '۲ ستون',
                        '3' => '۳ ستون',
                        '4' => '۴ ستون',
                    ];
                    $bcBlogSingleFeaturesCol1 = ['featured-image' => 'تصویر نوشته', 'author' => 'نویسنده', 'categories' => 'دسته بندی ها', 'prev-next' => 'مطالب قبلی و بعدی'];
                    $bcBlogSingleFeaturesCol2 = ['source' => 'منبع', 'date' => 'تاریخ', 'tags' => 'برچسب ها', 'views' => 'بازدید پست'];
                @endphp

                <div class="pbc-field">
                    <div style="display:flex;align-items:center;justify-content:space-between">
                        <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">نوارکناری</label>
                        <div style="position:relative">
                            <button type="button" id="pbcBlogSingleSidebarBtn" style="display:flex;align-items:center;gap:6px;background:#232d3a;border:1px solid #333e4d;border-radius:6px;padding:6px 10px;color:#dfe4ea;cursor:pointer;font-size:12px">
                                <i class="ti ti-layout-sidebar" aria-hidden="true"></i>
                                <span id="pbcBlogSingleSidebarBtnLabel">{{ $bcBlogSidebarOptions[$settings['blog_single_sidebar']] }}</span>
                            </button>
                            <div id="pbcBlogSingleSidebarMenu" class="pbc-layout-menu" style="width:300px">
                                <div class="pbc-sidebar-grid">
                                    @foreach ($bcBlogSidebarOptions as $bcKey => $bcLabel)
                                        <button type="button" class="pbc-sidebar-opt {{ $settings['blog_single_sidebar'] === $bcKey ? 'active' : '' }}" data-blog-single-sidebar="{{ $bcKey }}" data-label="{{ $bcLabel }}">{{ $bcLabel }}</button>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="pbc-field">
                    <label class="pb-label" style="display:block;margin:0 0 4px;color:#cfd6df;font-size:13px">ویژگی ها</label>
                    <div class="pbc-check-cols">
                        <div>
                            @foreach($bcBlogSingleFeaturesCol1 as $bfKey => $bfLabel)
                                <label class="pbc-check-row"><span>{{ $bfLabel }}</span><input type="checkbox" class="pbc-checkbox" data-blog-single-feature="{{ $bfKey }}" {{ in_array($bfKey, $settings['blog_single_features']) ? 'checked' : '' }}></label>
                            @endforeach
                        </div>
                        <div>
                            @foreach($bcBlogSingleFeaturesCol2 as $bfKey => $bfLabel)
                                <label class="pbc-check-row"><span>{{ $bfLabel }}</span><input type="checkbox" class="pbc-checkbox" data-blog-single-feature="{{ $bfKey }}" {{ in_array($bfKey, $settings['blog_single_features']) ? 'checked' : '' }}></label>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>عنوان متا پست</span>
                        <button type="button" class="pbc-toggle-pill {{ $settings['blog_single_title_meta_enabled'] ? 'is-active' : '' }}" id="pbcBlogSingleTitleMetaEnabled">{{ $settings['blog_single_title_meta_enabled'] ? 'فعال' : 'غیرفعال' }}</button>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>بلوک متا پست</span>
                        <button type="button" class="pbc-toggle-pill {{ $settings['blog_single_meta_block_enabled'] ? 'is-active' : '' }}" id="pbcBlogSingleMetaBlockEnabled">{{ $settings['blog_single_meta_block_enabled'] ? 'فعال' : 'غیرفعال' }}</button>
                    </div>
                </div>

                <div class="pbc-section-bar"><span>نوشته های مرتبط</span> <i class="fa-solid fa-link"></i></div>

                <div class="pbc-field">
                    <div style="display:flex;align-items:center;justify-content:space-between">
                        <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">نوشته های مرتبط</label>
                        <div style="position:relative">
                            <button type="button" id="pbcBlogSingleRelatedColumnsBtn" style="display:flex;align-items:center;gap:6px;background:#232d3a;border:1px solid #333e4d;border-radius:6px;padding:6px 10px;color:#dfe4ea;cursor:pointer;font-size:12px">
                                <i class="ti ti-columns" aria-hidden="true"></i>
                                <span id="pbcBlogSingleRelatedColumnsBtnLabel">{{ $bcBlogSingleRelatedColumnsOptions[$settings['blog_single_related_columns']] }}</span>
                            </button>
                            <div id="pbcBlogSingleRelatedColumnsMenu" class="pbc-layout-menu" style="width:220px">
                                <div class="pbc-sidebar-grid">
                                    @foreach ($bcBlogSingleRelatedColumnsOptions as $bcKey => $bcLabel)
                                        <button type="button" class="pbc-sidebar-opt {{ $settings['blog_single_related_columns'] === $bcKey ? 'active' : '' }}" data-blog-single-related-columns="{{ $bcKey }}" data-label="{{ $bcLabel }}">{{ $bcLabel }}</button>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>اندازه تصاویر مرتبط</span>
                        <select class="pbc-select" id="pbcBlogSingleRelatedImageSize">
                            @foreach ($bcBlogImageSizeOptions as $bcKey => $bcLabel)
                                <option value="{{ $bcKey }}" {{ $settings['blog_single_related_image_size'] === $bcKey ? 'selected' : '' }}>{{ $bcLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>عنوان نوشته های مرتبط</span>
                        <input type="text" class="pb-input" style="width:160px" id="pbcBlogSingleRelatedTitle" value="{{ $settings['blog_single_related_title'] }}">
                    </div>
                </div>
            </div>

            {{-- ═══ سطح ۳ — وبلاگ ‹ طرح‌ها برای هر نوشته (Capture111) ═══
                 ۲۰ کاشی GSE در ۳ گروه — گروه اصلی بدون هدر (۶ کاشی)،
                 «مطالب قبلی و بعدی» (۴ کاشی)، «نوشته‌های مرتبط و
                 دیدگاه‌ها» (۱۰ کاشی) — طبق تصریح دقیق کاربر برای
                 hover-state هر کاشی. --}}
            <div class="pbc-page" data-page="blog-single-styling">
                <div class="pbc-crumb" data-goto="blog"><i class="ti ti-arrow-big-right-lines"></i><span>وبلاگ - طرح‌ها برای هر نوشته</span></div>

                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="blog-single-container"><i class="fa-solid fa-square"></i><span>کانتینر</span></div>
                    <div class="pbc-tile" data-gse-open="blog-single-title"><i class="fa-solid fa-heading"></i><span>عنوان</span></div>
                    <div class="pbc-tile" data-gse-open="blog-single-title-meta"><i class="fa-regular fa-clock"></i><span>متای عنوان</span></div>
                    <div class="pbc-tile" data-gse-open="blog-single-image"><i class="fa-regular fa-image"></i><span>تصویر</span></div>
                    <div class="pbc-tile" data-gse-open="blog-single-meta"><i class="fa-solid fa-table-cells"></i><span>متا</span></div>
                    <div class="pbc-tile" data-gse-open="blog-single-meta-icon"><i class="fa-regular fa-hand-pointer"></i><span>آیکون متا</span></div>
                </div>

                <div class="pbc-section-bar"><span>مطالب قبلی و بعدی</span> <i class="fa-solid fa-arrows-left-right"></i></div>
                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="blog-single-nav-container"><i class="fa-solid fa-square"></i><span>کانتینر</span></div>
                    <div class="pbc-tile" data-gse-open="blog-single-nav-icons"><i class="fa-solid fa-arrows-left-right"></i><span>آیکون ها</span></div>
                    <div class="pbc-tile" data-gse-open="blog-single-nav-titles"><i class="fa-solid fa-heading"></i><span>عنوان ها</span></div>
                    <div class="pbc-tile" data-gse-open="blog-single-nav-subtitle"><i class="fa-solid fa-grip-lines"></i><span>عنوان فرعی</span></div>
                </div>

                <div class="pbc-section-bar"><span>نوشته های مرتبط و دیدگاه ها</span> <i class="fa-solid fa-comments"></i></div>
                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="blog-single-related-container"><i class="fa-solid fa-square"></i><span>کانتینر</span></div>
                    <div class="pbc-tile" data-gse-open="blog-single-related-title"><i class="fa-solid fa-heading"></i><span>عنوان</span></div>
                    <div class="pbc-tile" data-gse-open="blog-single-related-heading-shape-1"><i class="fa-solid fa-shapes"></i><span>شکل عنوان ۱</span></div>
                    <div class="pbc-tile" data-gse-open="blog-single-related-heading-shape-2"><i class="fa-solid fa-shapes"></i><span>شکل عنوان ۲</span></div>
                    <div class="pbc-tile" data-gse-open="blog-single-related-posts"><i class="fa-regular fa-file-lines"></i><span>نوشته ها</span></div>
                    <div class="pbc-tile" data-gse-open="blog-single-related-images"><i class="fa-regular fa-image"></i><span>تصاویر</span></div>
                    <div class="pbc-tile" data-gse-open="blog-single-related-titles"><i class="fa-solid fa-heading"></i><span>عنوان ها</span></div>
                    <div class="pbc-tile" data-gse-open="blog-single-related-meta"><i class="fa-solid fa-table-cells"></i><span>متا</span></div>
                    <div class="pbc-tile" data-gse-open="blog-single-related-meta-links"><i class="fa-solid fa-link"></i><span>لینک های متا</span></div>
                    <div class="pbc-tile" data-gse-open="blog-single-comments"><i class="fa-solid fa-comments"></i><span>دیدگاه ها</span></div>
                </div>
            </div>

            {{-- ═══ سطح ۳ — وبلاگ ‹ صفحه جستجو (Capture112) ═══
                 «نوارکناری»: همون تابع `wireTextGridDropdown`، Setting
                 مستقل `blog_search_sidebar`. «تعداد پست در هر صفحه»:
                 عکس مرجع اسلایدر نشون داد (عیناً الگوی «تنظیمات
                 بایگانی») با اینکه متن کاربر «باکس متنی» نوشت — تصمیم
                 گزارش‌شده: چون تصویر صریح‌تر و هم‌راستا با فیلد مشابه
                 خودِ همین منوعه، عدد+اسلایدر انتخاب شد. --}}
            <div class="pbc-page" data-page="blog-search">
                <div class="pbc-crumb" data-goto="blog"><i class="ti ti-arrow-big-right-lines"></i><span>وبلاگ - صفحه جستجو</span></div>

                <div class="pbc-field">
                    <div style="display:flex;align-items:center;justify-content:space-between">
                        <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">نوارکناری</label>
                        <div style="position:relative">
                            <button type="button" id="pbcBlogSearchSidebarBtn" style="display:flex;align-items:center;gap:6px;background:#232d3a;border:1px solid #333e4d;border-radius:6px;padding:6px 10px;color:#dfe4ea;cursor:pointer;font-size:12px">
                                <i class="ti ti-layout-sidebar" aria-hidden="true"></i>
                                <span id="pbcBlogSearchSidebarBtnLabel">{{ $bcBlogSidebarOptions[$settings['blog_search_sidebar']] }}</span>
                            </button>
                            <div id="pbcBlogSearchSidebarMenu" class="pbc-layout-menu" style="width:300px">
                                <div class="pbc-sidebar-grid">
                                    @foreach ($bcBlogSidebarOptions as $bcKey => $bcLabel)
                                        <button type="button" class="pbc-sidebar-opt {{ $settings['blog_search_sidebar'] === $bcKey ? 'active' : '' }}" data-blog-search-sidebar="{{ $bcKey }}" data-label="{{ $bcLabel }}">{{ $bcLabel }}</button>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>پیشوند عنوان</span>
                        <input type="text" class="pb-input" style="width:160px" id="pbcBlogSearchTitlePrefix" value="{{ $settings['blog_search_title_prefix'] }}">
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>پست تایپ ها</span>
                        <input type="text" class="pb-input" style="width:160px" id="pbcBlogSearchPostTypes" value="{{ $settings['blog_search_post_types'] }}">
                    </div>
                </div>

                <div class="pbc-field">
                    <div style="display:flex;align-items:center;justify-content:space-between">
                        <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">تعداد پست در هر صفحه</label>
                        <input type="number" class="pb-input" style="width:64px" min="1" max="50" step="1" id="pbcBlogSearchPostsPerPageNum" value="{{ $settings['blog_search_posts_per_page'] }}">
                    </div>
                    <input type="range" style="width:100%;margin-top:8px" min="1" max="20" step="1" id="pbcBlogSearchPostsPerPageRange" value="{{ $settings['blog_search_posts_per_page'] }}">
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>مرتب سازی پست ها</span>
                        <select class="pbc-select" id="pbcBlogSearchSortOrder">
                            <option value="default" {{ $settings['blog_search_sort_order'] === 'default' ? 'selected' : '' }}>~ پیش‌فرض ~</option>
                            <option value="asc" {{ $settings['blog_search_sort_order'] === 'asc' ? 'selected' : '' }}>صعودی</option>
                            <option value="desc" {{ $settings['blog_search_sort_order'] === 'desc' ? 'selected' : '' }}>نزولی</option>
                        </select>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>مرتب با</span>
                        <select class="pbc-select" id="pbcBlogSearchSortBy">
                            <option value="default" {{ $settings['blog_search_sort_by'] === 'default' ? 'selected' : '' }}>~ پیش‌فرض ~</option>
                            <option value="date" {{ $settings['blog_search_sort_by'] === 'date' ? 'selected' : '' }}>تاریخ</option>
                            <option value="id" {{ $settings['blog_search_sort_by'] === 'id' ? 'selected' : '' }}>شناسه</option>
                            <option value="title" {{ $settings['blog_search_sort_by'] === 'title' ? 'selected' : '' }}>عنوان</option>
                            <option value="random" {{ $settings['blog_search_sort_by'] === 'random' ? 'selected' : '' }}>تصادفی</option>
                            <option value="menu_order" {{ $settings['blog_search_sort_by'] === 'menu_order' ? 'selected' : '' }}>ترتیب منو</option>
                            <option value="comments" {{ $settings['blog_search_sort_by'] === 'comments' ? 'selected' : '' }}>دیدگاه ها</option>
                        </select>
                    </div>
                </div>
            </div>

            {{-- ═══ سطح ۲ — پروژه‌ها ═══
                 با اضافه‌شدن «استایل دهی آرشیو»، این منو هم (مثل
                 «وبلاگ») یک شِل ۲ردیفه شد — قبلاً «تنظیمات بایگانی»
                 مستقیم زیر root بود، الان زیر همین شِل اومد. --}}
            <div class="pbc-page" data-page="project">
                <div class="pbc-crumb" data-goto="root"><i class="ti ti-arrow-big-right-lines"></i><span>پروژه‌ها</span></div>
                <div class="pbc-row" data-goto="project-archive-settings">تنظیمات بایگانی <span class="pbc-chevron"><i class="ti ti-caret-left"></i></span></div>
                <div class="pbc-row" data-goto="project-archive-styling">استایل دهی آرشیو <span class="pbc-chevron"><i class="ti ti-caret-left"></i></span></div>
                <div class="pbc-row" data-goto="project-single-settings">تنظیمات برای هر نوشته <span class="pbc-chevron"><i class="ti ti-caret-left"></i></span></div>
                <div class="pbc-row" data-goto="project-single-styling">طرح‌ها برای هر نوشته <span class="pbc-chevron"><i class="ti ti-caret-left"></i></span></div>
            </div>

            {{-- ═══ سطح ۳ — پروژه‌ها ‹ تنظیمات بایگانی (Capture272-275) ═══
                 بخش پایینی این صفحه سنگین از فیلدهای «وبلاگ ‹ تنظیمات
                 بایگانی»/«صفحه جستجو» reuse می‌کنه (همون dropdownهای
                 متن‌محور، همون انتخاب‌گر ۱۵کاشیِ «الگو» — طبق تصریح
                 کاربر «توضیحات کافی آن در قسمت وبلاگ گفته شده»)، هرکدوم
                 با Setting کاملاً مستقل (`project_*`). --}}
            <div class="pbc-page" data-page="project-archive-settings">
                <div class="pbc-crumb" data-goto="project"><i class="ti ti-arrow-big-right-lines"></i><span>پروژه‌ها - تنظیمات بایگانی</span></div>

                <p class="pbc-info-note">پس از تغییر نامک، گزینه‌ها را ذخیره کنید، سپس یک بار دیگر از طریق داشبورد → تنظیمات → پیوند یکتا، آن را ذخیره کنید</p>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>غیرفعال کردن پروژه ها</span>
                        <button type="button" class="pbc-toggle-pill {{ $settings['project_module_disabled'] ? 'is-active' : '' }}" id="pbcProjectModuleDisabled">{{ $settings['project_module_disabled'] ? 'فعال' : 'غیرفعال' }}</button>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>نامک</span>
                        <input type="text" class="pb-input" style="width:160px" dir="ltr" id="pbcProjectSlug" value="{{ $settings['project_slug'] }}">
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>عنوان بایگانی ها</span>
                        <input type="text" class="pb-input" style="width:160px" id="pbcProjectArchiveTitle" value="{{ $settings['project_archive_title'] }}">
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>نامک دسته بندی</span>
                        <input type="text" class="pb-input" style="width:160px" dir="ltr" id="pbcProjectCategorySlug" value="{{ $settings['project_category_slug'] }}">
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>عنوان دسته بندی</span>
                        <input type="text" class="pb-input" style="width:160px" id="pbcProjectCategoryTitle" value="{{ $settings['project_category_title'] }}">
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>نامک برچسب ها</span>
                        <input type="text" class="pb-input" style="width:160px" dir="ltr" id="pbcProjectTagSlug" value="{{ $settings['project_tag_slug'] }}">
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>عنوان برچسب ها</span>
                        <input type="text" class="pb-input" style="width:160px" id="pbcProjectTagTitle" value="{{ $settings['project_tag_title'] }}">
                    </div>
                </div>

                <div class="pbc-section-bar"><span>پروژه ها تنظیمات</span> <i class="fa-solid fa-sliders"></i></div>

                <div class="pbc-field">
                    <div style="display:flex;align-items:center;justify-content:space-between">
                        <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">نوع عنوان</label>
                        <div style="position:relative">
                            <button type="button" id="pbcProjectTitleTypeBtn" style="display:flex;align-items:center;gap:6px;background:#232d3a;border:1px solid #333e4d;border-radius:6px;padding:6px 10px;color:#dfe4ea;cursor:pointer;font-size:12px">
                                <i class="ti ti-browser" aria-hidden="true"></i>
                                <span id="pbcProjectTitleTypeBtnLabel">{{ $bcBlogTitleTypeOptions[$settings['project_title_type']] }}</span>
                            </button>
                            <div id="pbcProjectTitleTypeMenu" class="pbc-layout-menu" style="width:280px">
                                <div class="pbc-sidebar-grid">
                                    @foreach ($bcBlogTitleTypeOptions as $bcKey => $bcLabel)
                                        <button type="button" class="pbc-sidebar-opt {{ $settings['project_title_type'] === $bcKey ? 'active' : '' }}" data-project-title-type="{{ $bcKey }}" data-label="{{ $bcLabel }}">{{ $bcLabel }}</button>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="pbc-field">
                    <div style="display:flex;align-items:center;justify-content:space-between">
                        <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">نوارکناری</label>
                        <div style="position:relative">
                            <button type="button" id="pbcProjectSidebarBtn" style="display:flex;align-items:center;gap:6px;background:#232d3a;border:1px solid #333e4d;border-radius:6px;padding:6px 10px;color:#dfe4ea;cursor:pointer;font-size:12px">
                                <i class="ti ti-layout-sidebar" aria-hidden="true"></i>
                                <span id="pbcProjectSidebarBtnLabel">{{ $bcBlogSidebarOptions[$settings['project_sidebar']] }}</span>
                            </button>
                            <div id="pbcProjectSidebarMenu" class="pbc-layout-menu" style="width:300px">
                                <div class="pbc-sidebar-grid">
                                    @foreach ($bcBlogSidebarOptions as $bcKey => $bcLabel)
                                        <button type="button" class="pbc-sidebar-opt {{ $settings['project_sidebar'] === $bcKey ? 'active' : '' }}" data-project-sidebar="{{ $bcKey }}" data-label="{{ $bcLabel }}">{{ $bcLabel }}</button>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="pbc-field">
                    <div style="display:flex;align-items:center;justify-content:space-between">
                        <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">الگو</label>
                        <div style="position:relative">
                            <button type="button" id="pbcProjectPatternBtn" style="display:flex;align-items:center;gap:6px;background:#232d3a;border:1px solid #333e4d;border-radius:6px;padding:6px 10px;color:#dfe4ea;cursor:pointer;font-size:12px">
                                <i class="ti ti-layout-grid" aria-hidden="true"></i>
                                <span id="pbcProjectPatternBtnLabel">~ انتخاب ~</span>
                            </button>
                            <div id="pbcProjectPatternMenu" class="pbc-layout-menu pbc-divider-menu" style="width:300px">
                                <div class="pbc-divider-scroll">
                                    <div class="pbc-pattern-grid" id="pbcProjectPatternGrid"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label" style="margin-bottom:6px"><span>توضیحات بایگانی</span></div>
                    <div class="pbc-textarea-card">
                        <textarea class="pbc-input" rows="3" style="resize:vertical" id="pbcProjectArchiveDescription">{{ $settings['project_archive_description'] }}</textarea>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>نگهدارنده</span>
                        <button type="button" class="pbc-toggle-pill {{ $settings['project_placeholder_enabled'] ? 'is-active' : '' }}" id="pbcProjectPlaceholderEnabled">{{ $settings['project_placeholder_enabled'] ? 'فعال' : 'غیرفعال' }}</button>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>ارتفاع تصویر ۲ تایی</span>
                        <button type="button" class="pbc-toggle-pill {{ $settings['project_dual_image_height'] ? 'is-active' : '' }}" id="pbcProjectDualImageHeight">{{ $settings['project_dual_image_height'] ? 'فعال' : 'غیرفعال' }}</button>
                    </div>
                </div>

                <div class="pbc-field">
                    <div style="display:flex;align-items:center;justify-content:space-between">
                        <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">تعداد پست ها در هر صفحه</label>
                        <input type="number" class="pb-input" style="width:64px" min="1" max="50" step="1" id="pbcProjectPostsPerPageNum" value="{{ $settings['project_posts_per_page'] }}">
                    </div>
                    <input type="range" style="width:100%;margin-top:8px" min="1" max="20" step="1" id="pbcProjectPostsPerPageRange" value="{{ $settings['project_posts_per_page'] }}">
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>ترتیب</span>
                        <select class="pbc-select" id="pbcProjectOrder">
                            <option value="default" {{ $settings['project_order'] === 'default' ? 'selected' : '' }}>~ پیش‌فرض ~</option>
                            <option value="asc" {{ $settings['project_order'] === 'asc' ? 'selected' : '' }}>صعودی</option>
                            <option value="desc" {{ $settings['project_order'] === 'desc' ? 'selected' : '' }}>نزولی</option>
                        </select>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>ترتیب نمایش</span>
                        <select class="pbc-select" id="pbcProjectOrderby">
                            <option value="default" {{ $settings['project_orderby'] === 'default' ? 'selected' : '' }}>~ پیش‌فرض ~</option>
                            <option value="date" {{ $settings['project_orderby'] === 'date' ? 'selected' : '' }}>تاریخ</option>
                            <option value="id" {{ $settings['project_orderby'] === 'id' ? 'selected' : '' }}>شناسه</option>
                            <option value="title" {{ $settings['project_orderby'] === 'title' ? 'selected' : '' }}>عنوان</option>
                            <option value="random" {{ $settings['project_orderby'] === 'random' ? 'selected' : '' }}>تصادفی</option>
                            <option value="menu_order" {{ $settings['project_orderby'] === 'menu_order' ? 'selected' : '' }}>ترتیب منو</option>
                            <option value="comments" {{ $settings['project_orderby'] === 'comments' ? 'selected' : '' }}>دیدگاه ها</option>
                        </select>
                    </div>
                </div>

                <div class="pbc-field">
                    <div style="display:flex;align-items:center;justify-content:space-between">
                        <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">چکیده</label>
                        <input type="number" class="pb-input" style="width:64px" min="0" max="200" step="1" id="pbcProjectExcerptLengthNum" value="{{ $settings['project_excerpt_length'] }}">
                    </div>
                    <input type="range" style="width:100%;margin-top:8px" min="0" max="100" step="1" id="pbcProjectExcerptLengthRange" value="{{ $settings['project_excerpt_length'] }}">
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>شمارش چکیده</span>
                        <select class="pbc-select" id="pbcProjectExcerptBy">
                            <option value="words" {{ $settings['project_excerpt_by'] === 'words' ? 'selected' : '' }}>کلمات</option>
                            <option value="chars" {{ $settings['project_excerpt_by'] === 'chars' ? 'selected' : '' }}>حروف</option>
                        </select>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>ادامه مطلب</span>
                        <input type="text" class="pb-input" style="width:160px" id="pbcProjectReadmoreText" value="{{ $settings['project_readmore_text'] }}">
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>آیکون ادامه مطلب</span>
                        <button type="button" class="pbc-social-icon-preview" id="pbcProjectReadmoreIconPick" data-icon="{{ $settings['project_readmore_icon'] }}"><i class="{{ $settings['project_readmore_icon'] ?: 'fa-solid fa-angle-left' }}"></i></button>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>آیکون هاور</span>
                        <button type="button" class="pbc-social-icon-preview" id="pbcProjectHoverIconPick" data-icon="{{ $settings['project_hover_icon'] }}"><i class="{{ $settings['project_hover_icon'] ?: 'fa-solid fa-link' }}"></i></button>
                    </div>
                </div>
            </div>

            {{-- ═══ سطح ۳ — پروژه‌ها ‹ استایل دهی آرشیو (Capture276) ═══
                 ۱۲ کاشی GSE، طبق تصریح دقیق کاربر برای هر کدوم. دومین
                 «آیکون» (بلافاصله بعد از «ادامه مطلب») طبق همون قرارداد
                 پیش‌ترِ «وبلاگ ‹ استایل دهی به آرشیو» به «آیکون ادامه
                 مطلب» نام‌گذاری شد (نه یک «آیکون» دوم گنگ) — گزارش‌شده،
                 نه حدس کورکورانه، چون این پروژه دقیقاً همون جفت
                 «ادامه‌مطلب»/«آیکون‌ادامه‌مطلب» رو قبلاً برای وبلاگ داشت. --}}
            <div class="pbc-page" data-page="project-archive-styling">
                <div class="pbc-crumb" data-goto="project"><i class="ti ti-arrow-big-right-lines"></i><span>پروژه‌ها - استایل دهی آرشیو</span></div>

                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="project-archive-container"><i class="fa-solid fa-square"></i><span>کانتینر</span></div>
                    <div class="pbc-tile" data-gse-open="project-archive-posts"><i class="fa-regular fa-file-lines"></i><span>نوشته ها</span></div>
                    <div class="pbc-tile" data-gse-open="project-archive-icon"><i class="fa-regular fa-star"></i><span>آیکون</span></div>
                    <div class="pbc-tile" data-gse-open="project-archive-image"><i class="fa-regular fa-image"></i><span>تصویر</span></div>
                    <div class="pbc-tile" data-gse-open="project-archive-title"><i class="fa-solid fa-heading"></i><span>عنوان</span></div>
                    <div class="pbc-tile" data-gse-open="project-archive-meta"><i class="fa-solid fa-table-cells"></i><span>متا</span></div>
                    <div class="pbc-tile" data-gse-open="project-archive-readmore"><i class="fa-solid fa-angle-left"></i><span>ادامه مطلب</span></div>
                    <div class="pbc-tile" data-gse-open="project-archive-readmore-icon"><i class="fa-regular fa-hand-pointer"></i><span>آیکون ادامه مطلب</span></div>
                    <div class="pbc-tile" data-gse-open="project-archive-meta-avatar"><i class="fa-regular fa-user"></i><span>آواتار</span></div>
                    <div class="pbc-tile" data-gse-open="project-archive-meta-author"><i class="fa-regular fa-user"></i><span>نویسنده</span></div>
                    <div class="pbc-tile" data-gse-open="project-archive-meta-date"><i class="fa-regular fa-calendar"></i><span>تاریخ</span></div>
                    <div class="pbc-tile" data-gse-open="project-archive-excerpt"><i class="fa-regular fa-file-word"></i><span>چکیده</span></div>
                </div>
            </div>

            {{-- ═══ سطح ۳ — پروژه‌ها ‹ تنظیمات برای هر نوشته (Capture113) ═══
                 عیناً معماری «وبلاگ ‹ تنظیمات برای هر نوشته» — همون
                 `wireTextGridDropdown`/`.pbc-check-cols` — با ۲ تفاوت
                 دقیق طبق عکس مرجع: (۱) «ویژگی‌ها» فقط ۷ آیتمه، بدون
                 «منبع» (که فقط برای وبلاگ معنی داشت)، و پیش‌فرض
                 تیک‌خورده‌ها فقط تاریخ/دسته‌بندی‌ها/برچسب‌هان — نه ۶ مورد
                 مثل وبلاگ. (۲) بخش «نوشته‌های مرتبط» اینجا فقط ۲ فیلد
                 داره (ستون‌ها + عنوان)، بدون «اندازه تصاویر مرتبط». --}}
            <div class="pbc-page" data-page="project-single-settings">
                <div class="pbc-crumb" data-goto="project"><i class="ti ti-arrow-big-right-lines"></i><span>پروژه‌ها - تنظیمات برای هر نوشته</span></div>

                @php
                    $bcProjectSingleFeaturesCol1 = ['author' => 'نویسنده', 'categories' => 'دسته بندی ها', 'prev-next' => 'مطالب قبلی و بعدی'];
                    $bcProjectSingleFeaturesCol2 = ['featured-image' => 'تصویر نوشته', 'date' => 'تاریخ', 'tags' => 'برچسب ها', 'views' => 'بازدید پست'];
                @endphp

                <div class="pbc-field">
                    <div style="display:flex;align-items:center;justify-content:space-between">
                        <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">نوارکناری</label>
                        <div style="position:relative">
                            <button type="button" id="pbcProjectSingleSidebarBtn" style="display:flex;align-items:center;gap:6px;background:#232d3a;border:1px solid #333e4d;border-radius:6px;padding:6px 10px;color:#dfe4ea;cursor:pointer;font-size:12px">
                                <i class="ti ti-layout-sidebar" aria-hidden="true"></i>
                                <span id="pbcProjectSingleSidebarBtnLabel">{{ $bcBlogSidebarOptions[$settings['project_single_sidebar']] }}</span>
                            </button>
                            <div id="pbcProjectSingleSidebarMenu" class="pbc-layout-menu" style="width:300px">
                                <div class="pbc-sidebar-grid">
                                    @foreach ($bcBlogSidebarOptions as $bcKey => $bcLabel)
                                        <button type="button" class="pbc-sidebar-opt {{ $settings['project_single_sidebar'] === $bcKey ? 'active' : '' }}" data-project-single-sidebar="{{ $bcKey }}" data-label="{{ $bcLabel }}">{{ $bcLabel }}</button>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="pbc-field">
                    <label class="pb-label" style="display:block;margin:0 0 4px;color:#cfd6df;font-size:13px">ویژگی ها</label>
                    <div class="pbc-check-cols">
                        <div>
                            @foreach($bcProjectSingleFeaturesCol1 as $bfKey => $bfLabel)
                                <label class="pbc-check-row"><span>{{ $bfLabel }}</span><input type="checkbox" class="pbc-checkbox" data-project-single-feature="{{ $bfKey }}" {{ in_array($bfKey, $settings['project_single_features']) ? 'checked' : '' }}></label>
                            @endforeach
                        </div>
                        <div>
                            @foreach($bcProjectSingleFeaturesCol2 as $bfKey => $bfLabel)
                                <label class="pbc-check-row"><span>{{ $bfLabel }}</span><input type="checkbox" class="pbc-checkbox" data-project-single-feature="{{ $bfKey }}" {{ in_array($bfKey, $settings['project_single_features']) ? 'checked' : '' }}></label>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>عنوان متا پست</span>
                        <button type="button" class="pbc-toggle-pill {{ $settings['project_single_title_meta_enabled'] ? 'is-active' : '' }}" id="pbcProjectSingleTitleMetaEnabled">{{ $settings['project_single_title_meta_enabled'] ? 'فعال' : 'غیرفعال' }}</button>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>بلوک متا پست</span>
                        <button type="button" class="pbc-toggle-pill {{ $settings['project_single_meta_block_enabled'] ? 'is-active' : '' }}" id="pbcProjectSingleMetaBlockEnabled">{{ $settings['project_single_meta_block_enabled'] ? 'فعال' : 'غیرفعال' }}</button>
                    </div>
                </div>

                <div class="pbc-section-bar"><span>نوشته های مرتبط</span> <i class="fa-solid fa-link"></i></div>

                <div class="pbc-field">
                    <div style="display:flex;align-items:center;justify-content:space-between">
                        <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">نوشته های مرتبط</label>
                        <div style="position:relative">
                            <button type="button" id="pbcProjectSingleRelatedColumnsBtn" style="display:flex;align-items:center;gap:6px;background:#232d3a;border:1px solid #333e4d;border-radius:6px;padding:6px 10px;color:#dfe4ea;cursor:pointer;font-size:12px">
                                <i class="ti ti-columns" aria-hidden="true"></i>
                                <span id="pbcProjectSingleRelatedColumnsBtnLabel">{{ $bcBlogSingleRelatedColumnsOptions[$settings['project_single_related_columns']] }}</span>
                            </button>
                            <div id="pbcProjectSingleRelatedColumnsMenu" class="pbc-layout-menu" style="width:220px">
                                <div class="pbc-sidebar-grid">
                                    @foreach ($bcBlogSingleRelatedColumnsOptions as $bcKey => $bcLabel)
                                        <button type="button" class="pbc-sidebar-opt {{ $settings['project_single_related_columns'] === $bcKey ? 'active' : '' }}" data-project-single-related-columns="{{ $bcKey }}" data-label="{{ $bcLabel }}">{{ $bcLabel }}</button>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>عنوان نوشته های مرتبط</span>
                        <input type="text" class="pb-input" style="width:160px" id="pbcProjectSingleRelatedTitle" value="{{ $settings['project_single_related_title'] }}">
                    </div>
                </div>
            </div>

            {{-- ═══ سطح ۳ — پروژه‌ها ‹ طرح‌ها برای هر نوشته (Capture114) ═══
                 عیناً معماری «وبلاگ ‹ طرح‌ها برای هر نوشته» (۳ گروه، ۲۰
                 کاشی)، با یک تفاوت: کل بدنه پشت یک توگل مادر («طرح
                 نوشته‌های تکی») مخفی/نمایانه — طبق تصریح کاربر («در
                 صورت فعال بودن، گزینه‌ها را نمایش می‌دهد»)، عیناً همون
                 الگوی توگل-مادرِ «سربرگ ‹ ثابت (ناوبری موبایل)».
                 گروه اصلی نسبت به وبلاگ یک تفاوت داره: «متای عنوان»
                 با «تاریخ» جایگزین شده (طبق عکس/متن مرجع این پیام). --}}
            <div class="pbc-page" data-page="project-single-styling">
                <div class="pbc-crumb" data-goto="project"><i class="ti ti-arrow-big-right-lines"></i><span>پروژه‌ها - طرح‌ها برای هر نوشته</span></div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>طرح نوشته های تکی</span>
                        <button type="button" class="pbc-toggle-pill {{ $settings['project_single_style_enabled'] ? 'is-active' : '' }}" id="pbcProjectSingleStyleEnabled">{{ $settings['project_single_style_enabled'] ? 'فعال' : 'غیرفعال' }}</button>
                    </div>
                </div>

                <div id="pbcProjectSingleStyleBody" style="{{ $settings['project_single_style_enabled'] ? '' : 'display:none' }}">
                    <div class="pbc-grid">
                        <div class="pbc-tile" data-gse-open="project-single-container"><i class="fa-solid fa-square"></i><span>کانتینر</span></div>
                        <div class="pbc-tile" data-gse-open="project-single-title"><i class="fa-solid fa-heading"></i><span>عنوان</span></div>
                        <div class="pbc-tile" data-gse-open="project-single-date"><i class="fa-regular fa-calendar"></i><span>تاریخ</span></div>
                        <div class="pbc-tile" data-gse-open="project-single-image"><i class="fa-regular fa-image"></i><span>تصویر</span></div>
                        <div class="pbc-tile" data-gse-open="project-single-meta"><i class="fa-solid fa-table-cells"></i><span>متا</span></div>
                        <div class="pbc-tile" data-gse-open="project-single-meta-icon"><i class="fa-regular fa-hand-pointer"></i><span>آیکون متا</span></div>
                    </div>

                    <div class="pbc-section-bar"><span>مطالب قبلی و بعدی</span> <i class="fa-solid fa-arrows-left-right"></i></div>
                    <div class="pbc-grid">
                        <div class="pbc-tile" data-gse-open="project-single-nav-container"><i class="fa-solid fa-square"></i><span>کانتینر</span></div>
                        <div class="pbc-tile" data-gse-open="project-single-nav-icons"><i class="fa-solid fa-arrows-left-right"></i><span>آیکون ها</span></div>
                        <div class="pbc-tile" data-gse-open="project-single-nav-titles"><i class="fa-solid fa-heading"></i><span>عنوان ها</span></div>
                        <div class="pbc-tile" data-gse-open="project-single-nav-subtitle"><i class="fa-solid fa-grip-lines"></i><span>عنوان فرعی</span></div>
                    </div>

                    <div class="pbc-section-bar"><span>نوشته های مرتبط و دیدگاه ها</span> <i class="fa-solid fa-comments"></i></div>
                    <div class="pbc-grid">
                        <div class="pbc-tile" data-gse-open="project-single-related-container"><i class="fa-solid fa-square"></i><span>کانتینر</span></div>
                        <div class="pbc-tile" data-gse-open="project-single-related-title"><i class="fa-solid fa-heading"></i><span>عنوان</span></div>
                        <div class="pbc-tile" data-gse-open="project-single-related-heading-shape-1"><i class="fa-solid fa-shapes"></i><span>شکل عنوان ۱</span></div>
                        <div class="pbc-tile" data-gse-open="project-single-related-heading-shape-2"><i class="fa-solid fa-shapes"></i><span>شکل عنوان ۲</span></div>
                        <div class="pbc-tile" data-gse-open="project-single-related-posts"><i class="fa-regular fa-file-lines"></i><span>نوشته ها</span></div>
                        <div class="pbc-tile" data-gse-open="project-single-related-images"><i class="fa-regular fa-image"></i><span>تصاویر</span></div>
                        <div class="pbc-tile" data-gse-open="project-single-related-titles"><i class="fa-solid fa-heading"></i><span>عنوان ها</span></div>
                        <div class="pbc-tile" data-gse-open="project-single-related-meta"><i class="fa-solid fa-table-cells"></i><span>متا</span></div>
                        <div class="pbc-tile" data-gse-open="project-single-related-meta-links"><i class="fa-solid fa-link"></i><span>لینک های متا</span></div>
                        <div class="pbc-tile" data-gse-open="project-single-comments"><i class="fa-solid fa-comments"></i><span>دیدگاه ها</span></div>
                    </div>
                </div>
            </div>

            {{-- ═══ سطح ۲ — هویت سایت (Capture277) ═══
                 طبق پاسخ صریح کاربر به فورک معماری («هر قالب مجزا
                 است»)، این یک Setting کاملاً مستقل و مخصوص همین قالبه —
                 **نه** site_name/site_description/site_favicon سراسری
                 سایت. «نمادک سایت»: عیناً همون الگوی پیش‌نمایش+حذف+
                 بارگذاریِ «سربرگ ‹ لوگو» reuse شد (باکس پیش‌نمایش +
                 دکمه‌ی گرد قرمز ✕)، با این تفاوت که **بدون** `sendPreview`
                 — چون این فیلد (برخلاف لوگوی سربرگ) هیچ اثر واقعی روی
                 سایت نداره، فقط UI+ذخیره. --}}
            <div class="pbc-page" data-page="site-identity">
                <div class="pbc-crumb" data-goto="root"><i class="ti ti-arrow-big-right-lines"></i><span>هویت سایت</span></div>

                <div class="pbc-field">
                    <div class="pbc-field-label" style="margin-bottom:6px"><span>عنوان سایت</span></div>
                    <input type="text" class="pb-input" style="width:100%" id="pbcSiteIdentityTitle" value="{{ $settings['site_identity_title'] }}">
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label" style="margin-bottom:6px"><span>معرفی کوتاه</span></div>
                    <input type="text" class="pb-input" style="width:100%" id="pbcSiteIdentityTagline" value="{{ $settings['site_identity_tagline'] }}">
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label" style="margin-bottom:6px"><span>نمادک سایت</span></div>
                    <div id="pbcSiteIdentityIconPreview" style="position:relative;margin:0 0 10px;{{ $settings['site_identity_icon'] ? '' : 'display:none' }}">
                        <img id="pbcSiteIdentityIconPreviewImg" src="{{ $settings['site_identity_icon'] }}" style="max-width:120px;border-radius:6px;display:block">
                        <button type="button" id="pbcSiteIdentityIconRemove" title="حذف" style="position:absolute;top:6px;left:6px;width:22px;height:22px;border-radius:50%;background:#e74c3c;color:#fff;border:none;cursor:pointer;font-size:12px;line-height:1;padding:0">✕</button>
                    </div>
                    <div style="display:flex;gap:8px;align-items:center">
                        <button type="button" class="pbc-btn-small" id="pbcSiteIdentityIconPick">{{ $settings['site_identity_icon'] ? 'تغییر تصویر' : 'انتخاب آیکون سایت' }}</button>
                        <input type="file" id="pbcSiteIdentityIconFile" accept="image/*" style="display:none">
                        <input type="text" id="pbcSiteIdentityIconUrl" style="display:none" value="{{ $settings['site_identity_icon'] }}">
                    </div>
                </div>

                <p class="pbc-info-note">آیکون سایت همان چیزی است که در برگه‌های مرورگر، نوارهای نشانه‌گذاری و در برنامه‌های موبایل روی صفحه‌ی نمایش مشاهده می‌شود. باید مربع شکل باشد، حداقل ۵۱۲ در ۵۱۲ پیکسل باشد.</p>
            </div>

            {{-- ═══ سطح ۲ — «فهرست‌ها» — روی سیستم واقعی Menu کار می‌کنه ═══
                 طبق تصمیم صریح کاربر («روی همون سیستم واقعی منو کار
                 کنه»)، این صفحه هیچ Setting بوت‌استرپی نداره — داده از
                 AJAX روی همون Menu/MenuController واقعی میاد (نه
                 server-render اولیه‌ی PHP مثل بقیه‌ی این فایل)، چون منو
                 واقعاً CRUD داره، نه یک مقدار کیفی ساده. --}}
            <div class="pbc-page" data-page="menus">
                <div class="pbc-crumb" data-goto="root"><i class="ti ti-arrow-big-right-lines"></i><span>فهرست‌ها</span></div>

                {{-- طبق درخواست صریح کاربر: چرخ‌دنده‌ی «نمایش خصوصیات
                     پیشرفته فهرست» به‌جای آیکون تزئینیِ قبلی (fa-list) روی
                     همین نوار سطح اول نشسته — نه بعد از وارد شدن به یک
                     فهرست خاص، چون این تنظیم سراسری/مشترکه، نه مخصوص یک
                     فهرست. `position:relative` روی خودِ نوار (نه یک اسپن
                     کوچیک دور دکمه) تا پاپ‌آپ از لبه‌ی پنل ۳۰۰px بیرون
                     نزنه — همون رفعِ باگِ قبلی این فایل. --}}
                <div class="pbc-section-bar" style="position:relative">
                    <span>فهرست‌ها</span>
                    <button type="button" id="pbcMenusEditorGearBtn" style="background:none;border:none;color:#4d94ff;cursor:pointer;font-size:13px;padding:0;line-height:1" title="نمایش خصوصیات پیشرفته فهرست"><i class="fa-solid fa-gear"></i></button>
                    <div id="pbcMenusEditorGearMenu" class="pbc-layout-menu" style="width:240px;left:0;right:auto;top:100%;padding:12px;text-align:right">
                        <div style="font-size:12.5px;font-weight:700;color:#dfe4ea;margin-bottom:8px">نمایش خصوصیات پیشرفته فهرست</div>
                        <div id="pbcMenusEditorAdvancedToggles" style="display:flex;flex-direction:column;gap:4px"></div>
                    </div>
                </div>
                <div id="pbcMenusList"></div>

                <div class="pbc-field">
                    <button type="button" class="pbc-btn-small" id="pbcMenusCreateToggle" style="width:100%;text-align:center">ایجاد فهرست جدید</button>
                    <div id="pbcMenusCreateForm" style="display:none;margin-top:10px">
                        <input type="text" class="pb-input" id="pbcMenusCreateName" placeholder="نام فهرست" style="width:100%;margin-bottom:8px">
                        <select class="pbc-select" id="pbcMenusCreateLocation" style="width:100%;margin-bottom:8px"></select>
                        <div style="display:flex;gap:8px">
                            <button type="button" class="pbc-btn-small" id="pbcMenusCreateSubmit">ایجاد</button>
                            <button type="button" class="pbc-btn-small" id="pbcMenusCreateCancel">انصراف</button>
                        </div>
                        <p id="pbcMenusCreateError" style="color:#e74c3c;font-size:11px;margin-top:6px;display:none"></p>
                    </div>
                </div>

                <div class="pbc-section-bar"><span>مکان‌های فهرست</span> <i class="fa-solid fa-location-dot"></i></div>
                <p class="pbc-field-hint" id="pbcMenusLocationsSummary" style="margin:0 16px 8px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"></p>
                <div class="pbc-field">
                    <a href="javascript:void(0)" id="pbcMenusViewAllLocations" style="color:#4d94ff;font-size:12.5px;display:flex;align-items:center;justify-content:space-between;text-decoration:none">
                        <span>مشاهده همه مکان‌ها</span> <i class="fa-solid fa-chevron-left"></i>
                    </a>
                </div>
            </div>

            {{-- ═══ سطح ۳ — فهرست‌ها ‹ مکان‌ها (نمای پیشرفته) ═══
                 هر دراپ‌داون، لیست کامل منوهای واقعی رو نشون می‌ده؛
                 انتخاب یک منو یعنی AJAX واقعی به `admin.menus.update`
                 (تغییر location همون منو) — طبق قید واقعی دیتابیس
                 (unique)، اگه مکان قبلاً به یک منوی دیگه اختصاص داشته
                 باشه، خطای واقعی سرور نمایش داده می‌شه (بدون هیچ منطق
                 swap ابداعی). --}}
            <div class="pbc-page" data-page="menus-locations">
                <div class="pbc-crumb" data-goto="menus"><i class="ti ti-arrow-big-right-lines"></i><span>فهرست‌ها - مکان‌ها</span></div>
                <div id="pbcMenusLocationsBody"></div>
            </div>

            {{-- ═══ سطح ۳ — فهرست‌ها ‹ ویرایشگر ═══
                 پورت وانیلا-جاوااسکریپتِ کامل `menuItemsManager()`ی
                 Alpine (`resources/views/admin/menus/edit.blade.php`) —
                 همون درخت/Sortable/CRUD، روی همون داده‌ی واقعی. --}}
            <div class="pbc-page" data-page="menus-editor">
                <div class="pbc-crumb" data-goto="menus"><i class="ti ti-arrow-big-right-lines"></i><span id="pbcMenusEditorCrumb">فهرست‌ها - ویرایش</span></div>

                <div class="pbc-field">
                    <div class="pbc-field-label" style="margin-bottom:6px">
                        <span>نام فهرست</span>
                    </div>
                    <input type="text" class="pb-input" id="pbcMenusEditorName" style="width:100%">
                </div>

                {{-- ترتیب طبق ویدیوی مرجع کاربر: آیتم‌های موجود بلافاصله
                     زیر نام فهرست دیده می‌شن، بعد دکمه‌ی افزودن، بعد
                     مکان‌ها (این‌بار به‌صورت لیست inline رادیویی — نه یک
                     ناوبری به صفحه‌ی جدا)، بعد تنظیمات فهرست. --}}
                <ul id="pbcMenusEditorTree" style="list-style:none;margin:0;padding:0 16px 16px;display:flex;flex-direction:column;gap:6px"></ul>
                <p class="pbc-info-note" id="pbcMenusEditorEmpty" style="display:none">هنوز آیتمی اضافه نشده.</p>

                <div class="pbc-field">
                    <button type="button" class="pbc-btn-small" id="pbcMenusEditorAddItemsBtn" style="width:100%;text-align:center">✕ افزودن موارد</button>
                </div>

                <div class="pbc-section-bar"><span>مکان‌های فهرست</span> <i class="fa-solid fa-location-dot"></i></div>
                <p class="pbc-info-note">اینجا جایی است که این فهرست ظاهر می‌شود. اگر می‌خواهید آن را تغییر دهید، مکان دیگری را انتخاب کنید.</p>
                <div class="pbc-field">
                    <div id="pbcMenusEditorLocationList" style="display:flex;flex-direction:column;gap:2px"></div>
                    <p id="pbcMenusEditorLocationError" style="color:#e74c3c;font-size:11px;margin-top:6px;display:none"></p>
                </div>

                <div class="pbc-section-bar"><span>تنظیمات فهرست</span> <i class="fa-solid fa-sliders"></i></div>
                <div class="pbc-field">
                    <label style="display:flex;align-items:center;gap:6px;font-size:12px;color:#cfd6df;cursor:pointer">
                        <input type="checkbox" class="pbc-checkbox" id="pbcMenusEditorAutoAddTopPages">
                        افزودن خودکار برگه‌های رده‌بالا به این فهرست
                    </label>
                </div>
                <div class="pbc-field" style="display:flex;align-items:center;justify-content:space-between">
                    <span id="pbcMenusEditorSaving" style="font-size:11px;color:#9aa4b2;display:none">در حال ذخیره...</span>
                    <a href="javascript:void(0)" id="pbcMenusEditorDelete" style="color:#e74c3c;font-size:12px;text-decoration:none">پاک کردن فهرست</a>
                </div>
            </div>

            {{-- ═══ پاپ‌آپ «افزودن موارد» به یک آیتم فهرست ═══ --}}
            <div class="pbc-menu-picker-overlay" id="pbcMenuPickerOverlay">
                <div class="pbc-menu-picker-card">
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px">
                        <strong style="font-size:13px;color:#dfe4ea">افزودن موارد</strong>
                        <button type="button" id="pbcMenuPickerClose" style="background:none;border:none;color:#9aa4b2;cursor:pointer;font-size:16px">✕</button>
                    </div>
                    {{-- جستجوی سراسریِ گروه‌ها — فقط عنوان هر آکاردئون رو
                         فیلتر می‌کنه (عیناً همون الگوی اثبات‌شده‌ی جستجوی
                         پنل «لیست المان‌ها»)، نه یک جستجوی متقاطعِ همه‌ی
                         محتوا؛ برای پیدا کردن سریع «کدوم گروه» بین این
                         همه گروه واقعی کافیه. --}}
                    <input type="text" class="pb-input" id="pbcMenuPickerGroupSearch" placeholder="جستجوی گزینه‌های فهرست..." style="width:100%;margin-bottom:8px">
                    <div style="border:1px solid #333e4d;border-radius:8px;padding:10px;margin-bottom:6px">
                        <label class="pb-label" style="display:block;font-size:11.5px;margin-bottom:6px">پیوند دلخواه</label>
                        <input type="text" class="pb-input" id="pbcMenuPickerCustomLabel" placeholder="عنوان" style="width:100%;margin-bottom:6px">
                        <input type="text" class="pb-input" id="pbcMenuPickerCustomUrl" placeholder="آدرس URL" dir="ltr" style="width:100%;margin-bottom:6px">
                        <button type="button" class="pbc-btn-small" id="pbcMenuPickerCustomAdd" style="width:100%;text-align:center">افزودن به فهرست</button>
                    </div>
                    <div id="pbcMenuPickerGroups">
                        <div class="pbc-menu-picker-accordion-head" data-picker-group data-picker-section="pages">برگه‌ها <i class="fa-solid fa-chevron-down"></i></div>
                        <div class="pbc-menu-picker-accordion-body" id="pbcMenuPickerPagesBody">
                            <div style="display:flex;gap:6px;margin-bottom:6px">
                                <input type="text" class="pb-input" id="pbcMenuPickerPagesSearch" placeholder="جستجوی برگه..." style="flex:1">
                                <button type="button" class="pbc-btn-small" id="pbcMenuPickerPagesSearchBtn" style="flex:none;padding:0 10px"><i class="fa-solid fa-magnifying-glass"></i></button>
                            </div>
                            <div id="pbcMenuPickerPagesList" style="max-height:160px;overflow-y:auto"></div>
                            <button type="button" class="pbc-btn-small" id="pbcMenuPickerPagesAdd" style="width:100%;text-align:center;margin-top:6px">افزودن به فهرست</button>
                        </div>
                        <div class="pbc-menu-picker-accordion-head" data-picker-group data-picker-section="posts">نوشته‌ها <i class="fa-solid fa-chevron-down"></i></div>
                        <div class="pbc-menu-picker-accordion-body" id="pbcMenuPickerPostsBody">
                            <div style="display:flex;gap:6px;margin-bottom:6px">
                                <input type="text" class="pb-input" id="pbcMenuPickerPostsSearch" placeholder="جستجوی نوشته..." style="flex:1">
                                <button type="button" class="pbc-btn-small" id="pbcMenuPickerPostsSearchBtn" style="flex:none;padding:0 10px"><i class="fa-solid fa-magnifying-glass"></i></button>
                            </div>
                            <div id="pbcMenuPickerPostsList" style="max-height:160px;overflow-y:auto"></div>
                            <button type="button" class="pbc-btn-small" id="pbcMenuPickerPostsAdd" style="width:100%;text-align:center;margin-top:6px">افزودن به فهرست</button>
                        </div>
                        <div class="pbc-menu-picker-accordion-head" data-picker-group data-picker-section="products">محصولات <i class="fa-solid fa-chevron-down"></i></div>
                        <div class="pbc-menu-picker-accordion-body" id="pbcMenuPickerProductsBody">
                            <div style="display:flex;gap:6px;margin-bottom:6px">
                                <input type="text" class="pb-input" id="pbcMenuPickerProductsSearch" placeholder="جستجوی محصول..." style="flex:1">
                                <button type="button" class="pbc-btn-small" id="pbcMenuPickerProductsSearchBtn" style="flex:none;padding:0 10px"><i class="fa-solid fa-magnifying-glass"></i></button>
                            </div>
                            <div id="pbcMenuPickerProductsList" style="max-height:160px;overflow-y:auto"></div>
                            <button type="button" class="pbc-btn-small" id="pbcMenuPickerProductsAdd" style="width:100%;text-align:center;margin-top:6px">افزودن به فهرست</button>
                        </div>
                        <div class="pbc-menu-picker-accordion-head" data-picker-group data-picker-section="categories">دسته‌ها <i class="fa-solid fa-chevron-down"></i></div>
                        <div class="pbc-menu-picker-accordion-body" id="pbcMenuPickerCategoriesBody">
                            <div style="display:flex;gap:6px;margin-bottom:6px">
                                <input type="text" class="pb-input" id="pbcMenuPickerCategoriesSearch" placeholder="جستجوی دسته..." style="flex:1">
                                <button type="button" class="pbc-btn-small" id="pbcMenuPickerCategoriesSearchBtn" style="flex:none;padding:0 10px"><i class="fa-solid fa-magnifying-glass"></i></button>
                            </div>
                            <div id="pbcMenuPickerCategoriesList" style="max-height:160px;overflow-y:auto"></div>
                            <button type="button" class="pbc-btn-small" id="pbcMenuPickerCategoriesAdd" style="width:100%;text-align:center;margin-top:6px">افزودن به فهرست</button>
                        </div>
                        <div class="pbc-menu-picker-accordion-head" data-picker-group data-picker-section="tags">برچسب‌ها <i class="fa-solid fa-chevron-down"></i></div>
                        <div class="pbc-menu-picker-accordion-body" id="pbcMenuPickerTagsBody">
                            <div style="display:flex;gap:6px;margin-bottom:6px">
                                <input type="text" class="pb-input" id="pbcMenuPickerTagsSearch" placeholder="جستجوی برچسب..." style="flex:1">
                                <button type="button" class="pbc-btn-small" id="pbcMenuPickerTagsSearchBtn" style="flex:none;padding:0 10px"><i class="fa-solid fa-magnifying-glass"></i></button>
                            </div>
                            <div id="pbcMenuPickerTagsList" style="max-height:160px;overflow-y:auto"></div>
                            <button type="button" class="pbc-btn-small" id="pbcMenuPickerTagsAdd" style="width:100%;text-align:center;margin-top:6px">افزودن به فهرست</button>
                        </div>
                        <div class="pbc-menu-picker-accordion-head" data-picker-group data-picker-section="productCategories">دسته‌بندی محصولات <i class="fa-solid fa-chevron-down"></i></div>
                        <div class="pbc-menu-picker-accordion-body" id="pbcMenuPickerProductCategoriesBody">
                            <div style="display:flex;gap:6px;margin-bottom:6px">
                                <input type="text" class="pb-input" id="pbcMenuPickerProductCategoriesSearch" placeholder="جستجوی دسته‌بندی..." style="flex:1">
                                <button type="button" class="pbc-btn-small" id="pbcMenuPickerProductCategoriesSearchBtn" style="flex:none;padding:0 10px"><i class="fa-solid fa-magnifying-glass"></i></button>
                            </div>
                            <div id="pbcMenuPickerProductCategoriesList" style="max-height:160px;overflow-y:auto"></div>
                            <button type="button" class="pbc-btn-small" id="pbcMenuPickerProductCategoriesAdd" style="width:100%;text-align:center;margin-top:6px">افزودن به فهرست</button>
                        </div>
                        <div class="pbc-menu-picker-accordion-head" data-picker-group data-picker-section="productTags">برچسب‌های محصولات <i class="fa-solid fa-chevron-down"></i></div>
                        <div class="pbc-menu-picker-accordion-body" id="pbcMenuPickerProductTagsBody">
                            <div style="display:flex;gap:6px;margin-bottom:6px">
                                <input type="text" class="pb-input" id="pbcMenuPickerProductTagsSearch" placeholder="جستجوی برچسب..." style="flex:1">
                                <button type="button" class="pbc-btn-small" id="pbcMenuPickerProductTagsSearchBtn" style="flex:none;padding:0 10px"><i class="fa-solid fa-magnifying-glass"></i></button>
                            </div>
                            <div id="pbcMenuPickerProductTagsList" style="max-height:160px;overflow-y:auto"></div>
                            <button type="button" class="pbc-btn-small" id="pbcMenuPickerProductTagsAdd" style="width:100%;text-align:center;margin-top:6px">افزودن به فهرست</button>
                        </div>
                        <div class="pbc-menu-picker-accordion-head" data-picker-group data-picker-section="routes">پیوندهای میانبر سایت <i class="fa-solid fa-chevron-down"></i></div>
                        <div class="pbc-menu-picker-accordion-body" id="pbcMenuPickerRoutesBody">
                            <div style="display:flex;gap:6px;margin-bottom:6px">
                                <input type="text" class="pb-input" id="pbcMenuPickerRoutesSearch" placeholder="جستجوی پیوند..." style="flex:1">
                                <button type="button" class="pbc-btn-small" id="pbcMenuPickerRoutesSearchBtn" style="flex:none;padding:0 10px"><i class="fa-solid fa-magnifying-glass"></i></button>
                            </div>
                            <div id="pbcMenuPickerRoutesList" style="max-height:160px;overflow-y:auto"></div>
                            <button type="button" class="pbc-btn-small" id="pbcMenuPickerRoutesAdd" style="width:100%;text-align:center;margin-top:6px">افزودن به فهرست</button>
                        </div>
                    </div>
                    <p class="pbc-info-note" id="pbcMenuPickerGroupEmpty" style="display:none">هیچ گروهی با این عبارت پیدا نشد.</p>
                </div>
            </div>

            {{-- ═══ سطح ۲ — فروشگاه ═══
                 طبق Capture292: ۱۰ ردیف. «Archive Settings»/«Archive
                 Styling» طبق دستور صریح کاربر ترجمه شدن به «تنظیمات
                 بایگانی»/«استایل دهی آرشیوی». دو ردیف بعدی («تنظیمات یرای
                 هر نوشته»/«طرح ها یرای هر نوشته» در عکس) یک تایپوی
                 واضح («یرای» به‌جای «برای») داشتن — با همون املای درستِ
                 «برای» که خواهرهای دقیقاً هم‌ساختارشون («وبلاگ»/«پروژه‌ها»
                 ‹ تنظیمات/طرح‌ها برای هر نوشته) در همین پنل دارن، تصحیح
                 شدن؛ تصحیح گزارش می‌شه، حدس معنایی نبود. فقط شِل ناوبری —
                 هر ۱۰ ردیف فعلاً یک صفحه‌ی خالی (فقط breadcrumb) دارن،
                 منتظر محتوای واقعی هرکدوم طبق پیام بعدی کاربر — دقیقاً
                 همون روش «شِل کامل اول، محتوا بعداً» که «سربرگ»/«پاورقی»/
                 «وبلاگ» هم باهاش شروع شدن. --}}
            <div class="pbc-page" data-page="shop">
                <div class="pbc-crumb" data-goto="root"><i class="ti ti-arrow-big-right-lines"></i><span>فروشگاه</span></div>
                <div class="pbc-row" data-goto="shop-archive-settings">تنظیمات بایگانی <span class="pbc-chevron"><i class="ti ti-caret-left"></i></span></div>
                <div class="pbc-row" data-goto="shop-archive-styling">استایل دهی آرشیوی <span class="pbc-chevron"><i class="ti ti-caret-left"></i></span></div>
                <div class="pbc-row" data-goto="shop-single-settings">تنظیمات برای هر نوشته <span class="pbc-chevron"><i class="ti ti-caret-left"></i></span></div>
                <div class="pbc-row" data-goto="shop-single-styling">طرح‌ها برای هر نوشته <span class="pbc-chevron"><i class="ti ti-caret-left"></i></span></div>
                <div class="pbc-row" data-goto="shop-account-page">صفحه حساب کاربری <span class="pbc-chevron"><i class="ti ti-caret-left"></i></span></div>
                <div class="pbc-row" data-goto="shop-more-styling">طرح دهی بیشتر <span class="pbc-chevron"><i class="ti ti-caret-left"></i></span></div>
                <div class="pbc-row" data-goto="shop-notice">اطلاعیه فروشگاه <span class="pbc-chevron"><i class="ti ti-caret-left"></i></span></div>
                <div class="pbc-row" data-goto="shop-catalog">کاتالوگ محصول <span class="pbc-chevron"><i class="ti ti-caret-left"></i></span></div>
                <div class="pbc-row" data-goto="shop-images">تصاویر محصول <span class="pbc-chevron"><i class="ti ti-caret-left"></i></span></div>
                <div class="pbc-row" data-goto="shop-checkout">تسویه حساب <span class="pbc-chevron"><i class="ti ti-caret-left"></i></span></div>
            </div>

            {{-- ═══ سطح ۳ — فروشگاه ‹ تنظیمات بایگانی (Capture299) ═══
                 «نوع عنوان»/«نوارکناری»: عیناً همون دو آرایه‌ی PHP «وبلاگ ‹
                 تنظیمات بایگانی» ($bcBlogTitleTypeOptions/
                 $bcBlogSidebarOptions) reuse شدن — دقیقاً همون کاری که
                 «پروژه‌ها» هم قبلاً کرده، چون گزینه‌هاشون کلمه‌به‌کلمه
                 یکسانه. بقیه‌ی ۶ دراپ‌داون طبق مقادیر دقیق کاربر
                 (Capture299) ساخته شدن. --}}
            <div class="pbc-page" data-page="shop-archive-settings">
                <div class="pbc-crumb" data-goto="shop"><i class="ti ti-arrow-big-right-lines"></i><span>فروشگاه - تنظیمات بایگانی</span></div>

                @php
                    $bcShopColumnsOptions = [
                        '2' => '2 ستونی',
                        '3' => '3 ستونی',
                        '4' => '4 ستونی',
                        '5' => '5 ستونی',
                        '6' => '6 ستونی',
                        '8' => '8 ستونی',
                    ];
                    $bcShopTitleTagOptions = [
                        'disabled' => 'غیرفعال',
                        'h1' => 'H1',
                        'h2' => 'H2',
                        'h3' => 'H3',
                        'h4' => 'H4',
                    ];
                    $bcShopCategoryBarOptions = [
                        'disabled' => 'غیرفعال',
                        'type-1' => 'نوع 1',
                        'type-2' => 'نوع 2',
                        'type-3' => 'نوع 3',
                        'type-4' => 'نوع 4',
                        'type-5' => 'نوع 5',
                    ];
                    $bcShopImageHoverEffectOptions = [
                        'default' => 'پیشفرض',
                        'disabled' => 'غیرفعال',
                        'zoom-simple' => 'زوم ساده',
                        'fade-slow' => 'محو شدن کند',
                        'appear-fast' => 'ظاهر شدن سریع',
                        'flip-horizontal' => 'چرخیدن افقی',
                        'flip-vertical' => 'چرخیدن عمودی',
                        'fade-up' => 'محو شدن به بالا',
                        'fade-down' => 'محو شدن به پائین',
                        'fade-left' => 'محو شدن به چپ',
                        'fade-right' => 'محو شدن به راست',
                        'zoom-in' => 'بزرگ نمایی',
                        'zoom-out' => 'کوچک نمایی',
                        'blur' => 'تار شدن',
                    ];
                    $bcShopWidgetToggleBehaviorOptions = [
                        'default' => '~ پیش‌فرض ~',
                        'hide-all' => 'همه ویجت‌ها را مخفی کنید',
                        'open-first' => 'اولین ابزارک را باز کنید',
                    ];
                @endphp

                <div class="pbc-field">
                    <div style="display:flex;align-items:center;justify-content:space-between;position:relative">
                        <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">نوع عنوان</label>
                        <button type="button" id="pbcShopTitleTypeBtn" style="display:flex;align-items:center;gap:6px;background:#232d3a;border:1px solid #333e4d;border-radius:6px;padding:6px 10px;color:#dfe4ea;cursor:pointer;font-size:12px">
                            <i class="ti ti-browser" aria-hidden="true"></i>
                            <span id="pbcShopTitleTypeBtnLabel">{{ $bcBlogTitleTypeOptions[$settings['shop_archive_title_type']] }}</span>
                        </button>
                        <div id="pbcShopTitleTypeMenu" class="pbc-layout-menu pbc-menu-centered">
                            <div class="pbc-sidebar-grid">
                                @foreach ($bcBlogTitleTypeOptions as $bcKey => $bcLabel)
                                    <button type="button" class="pbc-sidebar-opt {{ $settings['shop_archive_title_type'] === $bcKey ? 'active' : '' }}" data-shop-title-type="{{ $bcKey }}" data-label="{{ $bcLabel }}">{{ $bcLabel }}</button>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>

                <div class="pbc-field" id="pbcShopTitleImageField" style="{{ $settings['shop_archive_title_type'] === 'custom-image' ? '' : 'display:none' }}">
                    <div style="display:flex;align-items:center;gap:8px">
                        <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea;white-space:nowrap">تصویر</label>
                        <button type="button" class="pbc-btn-small" id="pbcShopTitleImagePick">بارگذاری</button>
                        <input type="file" id="pbcShopTitleImageFile" accept="image/*" style="display:none">
                        <input type="text" class="pbc-color-hex" id="pbcShopTitleImageUrl" style="flex:1" placeholder="آدرس تصویر" value="{{ $settings['shop_archive_title_image'] }}">
                    </div>
                    <p class="pbc-field-hint">بارگذاری مستقیم تا حدود ۴۰ کیلوبایت؛ برای تصویر بزرگ‌تر آدرس مستقیم بگذارید.</p>
                </div>

                <div class="pbc-field" id="pbcShopTitleShortcodeField" style="{{ $settings['shop_archive_title_type'] === 'custom-shortcode' ? '' : 'display:none' }}">
                    <div style="display:flex;align-items:center;gap:8px">
                        <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea;white-space:nowrap">کد کوتاه</label>
                        <input type="text" class="pbc-color-hex" id="pbcShopTitleShortcode" style="flex:1" placeholder="HTML یا کد کوتاه" value="{{ $settings['shop_archive_title_shortcode'] }}">
                    </div>
                </div>

                <div class="pbc-field" id="pbcShopTitlePageField" style="{{ $settings['shop_archive_title_type'] === 'custom-page-content' ? '' : 'display:none' }}">
                    <div style="display:flex;align-items:center;justify-content:space-between">
                        <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">برگه</label>
                        <select class="pbc-select" id="pbcShopTitlePage">
                            <option value="">— انتخاب کنید —</option>
                            @foreach ($settings['home_pages'] as $bcPg)
                                <option value="{{ $bcPg->id }}" {{ (string) $settings['shop_archive_title_page'] === (string) $bcPg->id ? 'selected' : '' }}>{{ $bcPg->title }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="pbc-field">
                    <div style="display:flex;align-items:center;justify-content:space-between;position:relative">
                        <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">نوارکناری</label>
                        <button type="button" id="pbcShopSidebarBtn" style="display:flex;align-items:center;gap:6px;background:#232d3a;border:1px solid #333e4d;border-radius:6px;padding:6px 10px;color:#dfe4ea;cursor:pointer;font-size:12px">
                            <i class="ti ti-layout-sidebar" aria-hidden="true"></i>
                            <span id="pbcShopSidebarBtnLabel">{{ $bcBlogSidebarOptions[$settings['shop_archive_sidebar']] }}</span>
                        </button>
                        <div id="pbcShopSidebarMenu" class="pbc-layout-menu pbc-menu-centered">
                            <div class="pbc-sidebar-grid">
                                @foreach ($bcBlogSidebarOptions as $bcKey => $bcLabel)
                                    <button type="button" class="pbc-sidebar-opt {{ $settings['shop_archive_sidebar'] === $bcKey ? 'active' : '' }}" data-shop-sidebar="{{ $bcKey }}" data-label="{{ $bcLabel }}">{{ $bcLabel }}</button>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>

                <div class="pbc-field">
                    <div style="display:flex;align-items:center;justify-content:space-between;position:relative">
                        <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">تعداد ستون‌های فروشگاه</label>
                        <button type="button" id="pbcShopColumnsBtn" style="display:flex;align-items:center;gap:6px;background:#232d3a;border:1px solid #333e4d;border-radius:6px;padding:6px 10px;color:#dfe4ea;cursor:pointer;font-size:12px">
                            <i class="ti ti-columns" aria-hidden="true"></i>
                            <span id="pbcShopColumnsBtnLabel">{{ $bcShopColumnsOptions[$settings['shop_archive_columns']] }}</span>
                        </button>
                        <div id="pbcShopColumnsMenu" class="pbc-layout-menu pbc-menu-centered">
                            <div class="pbc-sidebar-grid">
                                @foreach ($bcShopColumnsOptions as $bcKey => $bcLabel)
                                    <button type="button" class="pbc-sidebar-opt {{ $settings['shop_archive_columns'] === $bcKey ? 'active' : '' }}" data-shop-columns="{{ $bcKey }}" data-label="{{ $bcLabel }}">{{ $bcLabel }}</button>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>

                <div class="pbc-field">
                    <div style="display:flex;align-items:center;justify-content:space-between">
                        <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">تعداد محصولات</label>
                        <input type="number" class="pb-input" style="width:64px" min="1" max="50" step="1" id="pbcShopProductsPerPageNum" value="{{ $settings['shop_archive_products_per_page'] }}">
                    </div>
                    <input type="range" style="width:100%;margin-top:8px" min="1" max="20" step="1" id="pbcShopProductsPerPageRange" value="{{ $settings['shop_archive_products_per_page'] }}">
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>تگ عنوان فروشگاه</span>
                        <select class="pbc-select" id="pbcShopTitleTag">
                            @foreach ($bcShopTitleTagOptions as $bcKey => $bcLabel)
                                <option value="{{ $bcKey }}" {{ $settings['shop_archive_title_tag'] === $bcKey ? 'selected' : '' }}>{{ $bcLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>نوار دسته‌بندی‌ها</span>
                        <select class="pbc-select" id="pbcShopCategoryBar">
                            @foreach ($bcShopCategoryBarOptions as $bcKey => $bcLabel)
                                <option value="{{ $bcKey }}" {{ $settings['shop_archive_category_bar'] === $bcKey ? 'selected' : '' }}>{{ $bcLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>تصویر شناور</span>
                        <select class="pbc-select" id="pbcShopImageHoverEffect">
                            @foreach ($bcShopImageHoverEffectOptions as $bcKey => $bcLabel)
                                <option value="{{ $bcKey }}" {{ $settings['shop_archive_image_hover_effect'] === $bcKey ? 'selected' : '' }}>{{ $bcLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>تغییر وضعیت ابزارک‌ها</span>
                        <select class="pbc-select" id="pbcShopWidgetToggleBehavior">
                            @foreach ($bcShopWidgetToggleBehaviorOptions as $bcKey => $bcLabel)
                                <option value="{{ $bcKey }}" {{ $settings['shop_archive_widget_toggle_behavior'] === $bcKey ? 'selected' : '' }}>{{ $bcLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                @php
                    $bcShopProductSubtitleOptions = [
                        'disabled' => 'غیرفعال',
                        'category' => 'دسته‌بندی',
                        'brand' => 'برند',
                    ];
                    $bcShopSaleBadgeOptions = [
                        'default' => 'پیشفرض',
                        'percent' => 'درصد',
                        'text-percent' => 'متن + درصد',
                    ];
                    $bcShopCheckoutStepsOptions = [
                        'disabled' => 'غیرفعال',
                        'horizontal' => 'افقی',
                        'vertical' => 'عمودی',
                    ];
                @endphp

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>دو ستونه شدن در موبایل</span>
                        <button type="button" class="pbc-toggle-pill {{ $settings['shop_archive_mobile_two_col'] ? 'is-active' : '' }}" id="pbcShopMobileTwoCol">{{ $settings['shop_archive_mobile_two_col'] ? 'فعال' : 'غیرفعال' }}</button>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>توضیحات زیر</span>
                        <button type="button" class="pbc-toggle-pill {{ $settings['shop_archive_description_below'] ? 'is-active' : '' }}" id="pbcShopDescriptionBelow">{{ $settings['shop_archive_description_below'] ? 'فعال' : 'غیرفعال' }}</button>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>کشویی شمارش</span>
                        <button type="button" class="pbc-toggle-pill {{ $settings['shop_archive_accordion_dropdown'] ? 'is-active' : '' }}" id="pbcShopAccordionDropdown">{{ $settings['shop_archive_accordion_dropdown'] ? 'فعال' : 'غیرفعال' }}</button>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>تغییر نمایش به حالت شبکه‌ای</span>
                        <button type="button" class="pbc-toggle-pill {{ $settings['shop_archive_grid_display_change'] ? 'is-active' : '' }}" id="pbcShopGridDisplayChange">{{ $settings['shop_archive_grid_display_change'] ? 'فعال' : 'غیرفعال' }}</button>
                    </div>
                </div>

                <div class="pbc-section-bar"><span>نشان جدید</span> <i class="fa-solid fa-certificate"></i></div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>نشان جدید</span>
                        <button type="button" class="pbc-toggle-pill {{ $settings['shop_archive_new_badge_enabled'] ? 'is-active' : '' }}" id="pbcShopNewBadgeEnabled">{{ $settings['shop_archive_new_badge_enabled'] ? 'فعال' : 'غیرفعال' }}</button>
                    </div>
                </div>

                <div class="pbc-field">
                    <div style="display:flex;align-items:center;justify-content:space-between">
                        <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">روزهای نشان جدید</label>
                        <input type="number" class="pb-input" style="width:64px" min="1" max="365" step="1" id="pbcShopNewBadgeDaysNum" value="{{ $settings['shop_archive_new_badge_days'] }}">
                    </div>
                    <input type="range" style="width:100%;margin-top:8px" min="1" max="90" step="1" id="pbcShopNewBadgeDaysRange" value="{{ $settings['shop_archive_new_badge_days'] }}">
                </div>

                <div class="pbc-section-bar"><span>عنوان و توضیحات</span> <i class="fa-solid fa-heading"></i></div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>عنوان کوتاه محصولات؟</span>
                        <button type="button" class="pbc-toggle-pill {{ $settings['shop_archive_short_title_enabled'] ? 'is-active' : '' }}" id="pbcShopShortTitleEnabled">{{ $settings['shop_archive_short_title_enabled'] ? 'فعال' : 'غیرفعال' }}</button>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>توضیح کوتاه؟</span>
                        <button type="button" class="pbc-toggle-pill {{ $settings['shop_archive_short_description_enabled'] ? 'is-active' : '' }}" id="pbcShopShortDescriptionEnabled">{{ $settings['shop_archive_short_description_enabled'] ? 'فعال' : 'غیرفعال' }}</button>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>اعلان سبد خرید؟</span>
                        <button type="button" class="pbc-toggle-pill {{ $settings['shop_archive_cart_notice_enabled'] ? 'is-active' : '' }}" id="pbcShopCartNoticeEnabled">{{ $settings['shop_archive_cart_notice_enabled'] ? 'فعال' : 'غیرفعال' }}</button>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>زیرعنوان محصولات</span>
                        <select class="pbc-select" id="pbcShopProductSubtitle">
                            @foreach ($bcShopProductSubtitleOptions as $bcKey => $bcLabel)
                                <option value="{{ $bcKey }}" {{ $settings['shop_archive_product_subtitle'] === $bcKey ? 'selected' : '' }}>{{ $bcLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span class="pbc-label-ellipsis" title="عنوان افزودن به سبد">عنوان افزودن به سبد</span>
                        <input type="text" class="pb-input" style="width:90px;flex:0 0 90px" id="pbcShopAddToCartTitle" value="{{ $settings['shop_archive_add_to_cart_title'] }}">
                    </div>
                </div>

                <div class="pbc-section-bar"><span>آیکون‌های هاور</span> <i class="fa-solid fa-icons"></i></div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>علاقه‌مندی‌ها</span>
                        <button type="button" class="pbc-toggle-pill {{ $settings['shop_archive_wishlist_icon_enabled'] ? 'is-active' : '' }}" id="pbcShopWishlistIconEnabled">{{ $settings['shop_archive_wishlist_icon_enabled'] ? 'فعال' : 'غیرفعال' }}</button>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>مقایسه</span>
                        <button type="button" class="pbc-toggle-pill {{ $settings['shop_archive_compare_icon_enabled'] ? 'is-active' : '' }}" id="pbcShopCompareIconEnabled">{{ $settings['shop_archive_compare_icon_enabled'] ? 'فعال' : 'غیرفعال' }}</button>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>نمای سریع</span>
                        <button type="button" class="pbc-toggle-pill {{ $settings['shop_archive_quickview_icon_enabled'] ? 'is-active' : '' }}" id="pbcShopQuickviewIconEnabled">{{ $settings['shop_archive_quickview_icon_enabled'] ? 'فعال' : 'غیرفعال' }}</button>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>حالت وسط چین</span>
                        <button type="button" class="pbc-toggle-pill {{ $settings['shop_archive_hover_icons_centered'] ? 'is-active' : '' }}" id="pbcShopHoverIconsCentered">{{ $settings['shop_archive_hover_icons_centered'] ? 'فعال' : 'غیرفعال' }}</button>
                    </div>
                </div>

                <div class="pbc-section-bar"><span>تنظیمات فروش</span> <i class="fa-solid fa-bell"></i></div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>متحرک فروش؟</span>
                        <button type="button" class="pbc-toggle-pill {{ $settings['shop_archive_sale_animation_enabled'] ? 'is-active' : '' }}" id="pbcShopSaleAnimationEnabled">{{ $settings['shop_archive_sale_animation_enabled'] ? 'فعال' : 'غیرفعال' }}</button>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>متن متحرک</span>
                        <input type="text" class="pb-input" style="width:160px" id="pbcShopSaleAnimationText" value="{{ $settings['shop_archive_sale_animation_text'] }}">
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>نشان فروش</span>
                        <select class="pbc-select" id="pbcShopSaleBadge">
                            @foreach ($bcShopSaleBadgeOptions as $bcKey => $bcLabel)
                                <option value="{{ $bcKey }}" {{ $settings['shop_archive_sale_badge'] === $bcKey ? 'selected' : '' }}>{{ $bcLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="pbc-section-bar"><span>فروخته شده</span> <i class="fa-solid fa-ban"></i></div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>نشان فروخته شده</span>
                        <button type="button" class="pbc-toggle-pill {{ $settings['shop_archive_sold_out_badge_enabled'] ? 'is-active' : '' }}" id="pbcShopSoldOutBadgeEnabled">{{ $settings['shop_archive_sold_out_badge_enabled'] ? 'فعال' : 'غیرفعال' }}</button>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span class="pbc-label-ellipsis" title="مخفی کردن خرید محصولات فروخته‌شده؟">مخفی کردن خرید محصولات فروخته‌شده؟</span>
                        <button type="button" class="pbc-toggle-pill {{ $settings['shop_archive_hide_sold_out_purchase'] ? 'is-active' : '' }}" id="pbcShopHideSoldOutPurchase">{{ $settings['shop_archive_hide_sold_out_purchase'] ? 'فعال' : 'غیرفعال' }}</button>
                    </div>
                </div>

                <div class="pbc-section-bar"><span>نسخه حساب و پرداخت</span> <i class="fa-solid fa-credit-card"></i></div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>نمایش شماره سفارش در سبد خرید</span>
                        <button type="button" class="pbc-toggle-pill {{ $settings['shop_archive_cart_order_number_enabled'] ? 'is-active' : '' }}" id="pbcShopCartOrderNumberEnabled">{{ $settings['shop_archive_cart_order_number_enabled'] ? 'فعال' : 'غیرفعال' }}</button>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>محصولات مرتبط با سبد خرید؟</span>
                        <button type="button" class="pbc-toggle-pill {{ $settings['shop_archive_cart_related_products_enabled'] ? 'is-active' : '' }}" id="pbcShopCartRelatedProductsEnabled">{{ $settings['shop_archive_cart_related_products_enabled'] ? 'فعال' : 'غیرفعال' }}</button>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>نوار ارسال رایگان</span>
                        <button type="button" class="pbc-toggle-pill {{ $settings['shop_archive_free_shipping_bar_enabled'] ? 'is-active' : '' }}" id="pbcShopFreeShippingBarEnabled">{{ $settings['shop_archive_free_shipping_bar_enabled'] ? 'فعال' : 'غیرفعال' }}</button>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>مراحل پرداخت</span>
                        <select class="pbc-select" id="pbcShopCheckoutSteps">
                            @foreach ($bcShopCheckoutStepsOptions as $bcKey => $bcLabel)
                                <option value="{{ $bcKey }}" {{ $settings['shop_archive_checkout_steps'] === $bcKey ? 'selected' : '' }}>{{ $bcLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- «ترجمه» — طبق تصریح دقیق کاربر، این بخش برخلاف بقیه‌ی
                     پنل از قانون تک‌خطی پیروی نمی‌کنه؛ عکس مرجع دقیقاً
                     یک گرید ۲ستونه نشون می‌داد: دو لیبل هم‌ردیف، دو باکس
                     زیرشون (هم‌ردیف با هم، نه با لیبل‌ها) — دو بار
                     تکرار. هر ستون داخلی خودش عمودی (لیبل روی باکس)
                     چیده شده، ولی چون دو ستون کنار همن، از نمای بیرون
                     دقیقاً «۲ لیبل یک ردیف، ۲ باکس ردیف بعد» دیده می‌شه.
                     فیلد «فروخته شده (Slug لاتین)» که قبلاً حدسی اضافه
                     شده بود، چون فقط ۴ آیتم (نه ۵) در عکس بود، حذف شد. --}}
                <div class="pbc-section-bar"><span>ترجمه</span> <i class="fa-solid fa-language"></i></div>

                <div class="pbc-field">
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
                        <div>
                            <span style="display:block;font-size:12px;color:#cfd6df;margin-bottom:6px">فروخته شده</span>
                            <input type="text" class="pb-input" style="width:100%" id="pbcShopTranslateSoldOut" value="{{ $settings['shop_archive_translate_sold_out'] }}">
                        </div>
                        <div>
                            <span style="display:block;font-size:12px;color:#cfd6df;margin-bottom:6px">نمای سریع</span>
                            <input type="text" class="pb-input" style="width:100%" id="pbcShopTranslateQuickview" value="{{ $settings['shop_archive_translate_quickview'] }}">
                        </div>
                    </div>
                </div>

                <div class="pbc-field">
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
                        <div>
                            <span style="display:block;font-size:12px;color:#cfd6df;margin-bottom:6px">ارسال رایگان</span>
                            <input type="text" class="pb-input" style="width:100%" id="pbcShopTranslateFreeShipping" value="{{ $settings['shop_archive_translate_free_shipping'] }}">
                        </div>
                        <div>
                            <span style="display:block;font-size:12px;color:#cfd6df;margin-bottom:6px">تسویه حساب</span>
                            <input type="text" class="pb-input" style="width:100%" id="pbcShopTranslateCheckout" value="{{ $settings['shop_archive_translate_checkout'] }}">
                        </div>
                    </div>
                </div>
            </div>
            {{-- ═══ سطح ۳ — فروشگاه ‹ استایل دهی آرشیوی ═══
                 عیناً معماری «وبلاگ/پروژه‌ها ‹ استایل دهی آرشیو» — هر ۲۴
                 کاشی از همون پاپ‌آپ عمومی GSE استفاده می‌کنن (چیزی جدید
                 اختراع نشده، فقط `data-gse-open` با کلید مستقل شوپ)؛
                 `.pbc-tile span:last-child` خودش (قانون سراسری «ثابت
                 بودن ارتفاع دکمه‌ها») برچسب‌های بلند رو با ellipsis
                 مدیریت می‌کنه، برای همین `title` روی هر کاشی گذاشته شد. --}}
            <div class="pbc-page" data-page="shop-archive-styling">
                <div class="pbc-crumb" data-goto="shop"><i class="ti ti-arrow-big-right-lines"></i><span>فروشگاه - استایل دهی آرشیوی</span></div>

                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="shop-archive-products" title="محصولات"><i class="fa-solid fa-cube"></i><span>محصولات</span></div>
                    <div class="pbc-tile" data-gse-open="shop-archive-container" title="کانتینر"><i class="fa-solid fa-square"></i><span>کانتینر</span></div>
                    <div class="pbc-tile" data-gse-open="shop-archive-title" title="عنوان"><i class="fa-solid fa-heading"></i><span>عنوان</span></div>
                    <div class="pbc-tile" data-gse-open="shop-archive-image" title="تصویر"><i class="fa-regular fa-image"></i><span>تصویر</span></div>
                    <div class="pbc-tile" data-gse-open="shop-archive-sale-badge" title="نشان حراجی"><i class="fa-solid fa-percent"></i><span>نشان حراجی</span></div>
                    <div class="pbc-tile" data-gse-open="shop-archive-category" title="دسته‌بندی"><i class="fa-solid fa-tag"></i><span>دسته‌بندی</span></div>
                    <div class="pbc-tile" data-gse-open="shop-archive-short-description" title="توضیحات کوتاه"><i class="fa-regular fa-file-lines"></i><span>توضیحات کوتاه</span></div>
                    <div class="pbc-tile" data-gse-open="shop-archive-new-badge" title="نشان جدید"><i class="fa-solid fa-certificate"></i><span>نشان جدید</span></div>
                    <div class="pbc-tile" data-gse-open="shop-archive-price" title="قیمت"><i class="fa-solid fa-dollar-sign"></i><span>قیمت</span></div>
                    <div class="pbc-tile" data-gse-open="shop-archive-rating" title="ستاره‌ها"><i class="fa-solid fa-star"></i><span>ستاره‌ها</span></div>
                    <div class="pbc-tile" data-gse-open="shop-archive-add-to-cart" title="افزودن به سبد"><i class="fa-solid fa-cart-plus"></i><span>افزودن به سبد</span></div>
                    <div class="pbc-tile" data-gse-open="shop-archive-sale-price" title="قیمت - حراج"><i class="fa-solid fa-sack-dollar"></i><span>قیمت - حراج</span></div>
                    <div class="pbc-tile" data-gse-open="shop-archive-view-toggle" title="تغییر نمایش به حالت شبکه‌ای"><i class="fa-solid fa-table-cells-large"></i><span>تغییر نمایش به حالت شبکه‌ای</span></div>
                    <div class="pbc-tile" data-gse-open="shop-archive-result-count" title="تعداد نتایج"><i class="fa-solid fa-list-ol"></i><span>تعداد نتایج</span></div>
                    <div class="pbc-tile" data-gse-open="shop-archive-wishlist" title="علاقمندی‌ها"><i class="fa-regular fa-heart"></i><span>علاقمندی‌ها</span></div>
                    <div class="pbc-tile" data-gse-open="shop-archive-icons" title="آیکون‌ها"><i class="fa-solid fa-icons"></i><span>آیکون‌ها</span></div>
                    <div class="pbc-tile" data-gse-open="shop-archive-quickview" title="نمایش سریع"><i class="fa-regular fa-eye"></i><span>نمایش سریع</span></div>
                    <div class="pbc-tile" data-gse-open="shop-archive-compare" title="مقایسه"><i class="fa-solid fa-code-compare"></i><span>مقایسه</span></div>
                </div>

                <div class="pbc-section-bar"><span>استایل‌های بیشتر</span> <i class="fa-solid fa-paintbrush"></i></div>
                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="shop-archive-category-bar-icon" title="آیکون نوار دسته‌بندی"><i class="fa-solid fa-shapes"></i><span>آیکون نوار دسته‌بندی</span></div>
                    <div class="pbc-tile" data-gse-open="shop-archive-category-bar-items" title="موارد نوار دسته‌بندی"><i class="fa-solid fa-list"></i><span>موارد نوار دسته‌بندی</span></div>
                    <div class="pbc-tile" data-gse-open="shop-archive-sale-animation" title="متحرک فروش"><i class="fa-solid fa-bolt"></i><span>متحرک فروش</span></div>
                    <div class="pbc-tile" data-gse-open="shop-archive-popup" title="پاپ آپ"><i class="fa-solid fa-window-restore"></i><span>پاپ آپ</span></div>
                    <div class="pbc-tile" data-gse-open="shop-archive-cart-mini-popup" title="سبد خرید کوچک پاپ‌آپ"><i class="fa-solid fa-cart-shopping"></i><span>سبد خرید کوچک پاپ‌آپ</span></div>
                    <div class="pbc-tile" data-gse-open="shop-archive-cart-notice" title="اعلان سبد خرید"><i class="fa-solid fa-bell"></i><span>اعلان سبد خرید</span></div>
                </div>
            </div>
            {{-- ═══ سطح ۳ — فروشگاه ‹ تنظیمات برای هر نوشته (اولین بخش) ═══
                 «نوارکناری»: عیناً همون $bcBlogSidebarOptions/معماری
                 wireTextGridDropdown که برای «فروشگاه ‹ تنظیمات
                 بایگانی» ساخته شد — طبق تصریح دقیق کاربر («قبلاً ساختیم
                 و کاملاً شبیه آن»). «تگ عنوان محصول»: عیناً همون
                 $bcShopTitleTagOptions (تعریف‌شده در بخش «تنظیمات
                 بایگانی») — مقادیر کلمه‌به‌کلمه یکسانه، بدون تعریف
                 دوباره. ⚠️ «محصول قیمتی/یعدی؟»: متن عکس مرجع در این
                 نقطه فشرده/نامفهوم بود («یعدی» کلمه‌ی فارسی معتبری
                 نیست)؛ به «محصول قیمتی یا عددی؟» تفسیر شد (گزارش می‌شه،
                 حدس کورکورانه نیست) — منتظر تأیید/تصحیح کاربر. --}}
            <div class="pbc-page" data-page="shop-single-settings">
                <div class="pbc-crumb" data-goto="shop"><i class="ti ti-arrow-big-right-lines"></i><span>فروشگاه - تنظیمات برای هر نوشته</span></div>

                @php
                    $bcShopSingleLayoutOptions = [
                        'default' => 'پیش‌فرض',
                        'reverse' => 'معکوس',
                    ];
                    $bcShopSingleLiveVisitorsOptions = [
                        'disabled' => 'غیرفعال',
                        'viewers' => 'تعداد بینندگان محصول را نشان می‌دهد',
                        'cart-adds' => 'نشان می‌دهد که چند نفر محصول را به سبد خرید خود اضافه کرده‌اند',
                    ];
                    $bcShopSingleDisableFeaturesOptions = [
                        'hover-zoom' => 'غیرفعال بزرگنمایی در هاور',
                        'lightbox' => 'غیرفعال لایت باکس',
                        'slider' => 'غیرفعال اسلایدر',
                    ];
                @endphp

                <div class="pbc-field">
                    <div style="display:flex;align-items:center;justify-content:space-between;position:relative">
                        <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">نوارکناری</label>
                        <button type="button" id="pbcShopSingleSidebarBtn" style="display:flex;align-items:center;gap:6px;background:#232d3a;border:1px solid #333e4d;border-radius:6px;padding:6px 10px;color:#dfe4ea;cursor:pointer;font-size:12px">
                            <i class="ti ti-layout-sidebar" aria-hidden="true"></i>
                            <span id="pbcShopSingleSidebarBtnLabel">{{ $bcBlogSidebarOptions[$settings['shop_single_sidebar']] }}</span>
                        </button>
                        <div id="pbcShopSingleSidebarMenu" class="pbc-layout-menu pbc-menu-centered">
                            <div class="pbc-sidebar-grid">
                                @foreach ($bcBlogSidebarOptions as $bcKey => $bcLabel)
                                    <button type="button" class="pbc-sidebar-opt {{ $settings['shop_single_sidebar'] === $bcKey ? 'active' : '' }}" data-shop-single-sidebar="{{ $bcKey }}" data-label="{{ $bcLabel }}">{{ $bcLabel }}</button>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>نوشته تکی</span>
                        <select class="pbc-select" id="pbcShopSingleLayout">
                            @foreach ($bcShopSingleLayoutOptions as $bcKey => $bcLabel)
                                <option value="{{ $bcKey }}" {{ $settings['shop_single_layout'] === $bcKey ? 'selected' : '' }}>{{ $bcLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>تگ عنوان محصول</span>
                        <select class="pbc-select" id="pbcShopSingleTitleTag">
                            @foreach ($bcShopTitleTagOptions as $bcKey => $bcLabel)
                                <option value="{{ $bcKey }}" {{ $settings['shop_single_title_tag'] === $bcKey ? 'selected' : '' }}>{{ $bcLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span class="pbc-label-ellipsis" title="بازدیدکنندگان زنده">بازدیدکنندگان زنده</span>
                        <select class="pbc-select" id="pbcShopSingleLiveVisitors" style="max-width:110px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;flex:0 0 110px" title="{{ $bcShopSingleLiveVisitorsOptions[$settings['shop_single_live_visitors']] }}">
                            @foreach ($bcShopSingleLiveVisitorsOptions as $bcKey => $bcLabel)
                                <option value="{{ $bcKey }}" {{ $settings['shop_single_live_visitors'] === $bcKey ? 'selected' : '' }}>{{ $bcLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span class="pbc-label-ellipsis" title="عنوان شمارش معکوس">عنوان شمارش معکوس</span>
                        <input type="text" class="pb-input" style="width:90px;flex:0 0 90px" id="pbcShopSingleCountdownTitle" value="{{ $settings['shop_single_countdown_title'] }}">
                    </div>
                </div>

                <div class="pbc-field">
                    <label class="pb-label" style="display:block;margin:0 0 4px;color:#cfd6df;font-size:13px">غیرفعال کردن ویژگی‌های ویژه‌ها</label>
                    @foreach ($bcShopSingleDisableFeaturesOptions as $bfKey => $bfLabel)
                        <label class="pbc-check-row"><span>{{ $bfLabel }}</span><input type="checkbox" class="pbc-checkbox" data-shop-single-disable-feature="{{ $bfKey }}" {{ in_array($bfKey, $settings['shop_single_disable_features']) ? 'checked' : '' }}></label>
                    @endforeach
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>محصول قیمتی یا عددی؟</span>
                        <button type="button" class="pbc-toggle-pill {{ $settings['shop_single_priced_or_numeric'] ? 'is-active' : '' }}" id="pbcShopSinglePricedOrNumeric">{{ $settings['shop_single_priced_or_numeric'] ? 'فعال' : 'غیرفعال' }}</button>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>افزودن به سبد خرید با فلکس‌باکس</span>
                        <button type="button" class="pbc-toggle-pill {{ $settings['shop_single_flexbox_add_to_cart'] ? 'is-active' : '' }}" id="pbcShopSingleFlexboxAddToCart">{{ $settings['shop_single_flexbox_add_to_cart'] ? 'فعال' : 'غیرفعال' }}</button>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>افزودن به سبد خرید با ای‌جکس</span>
                        <button type="button" class="pbc-toggle-pill {{ $settings['shop_single_ajax_add_to_cart'] ? 'is-active' : '' }}" id="pbcShopSingleAjaxAddToCart">{{ $settings['shop_single_ajax_add_to_cart'] ? 'فعال' : 'غیرفعال' }}</button>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>چسباندن به سبد خرید اضافه شود؟</span>
                        <button type="button" class="pbc-toggle-pill {{ $settings['shop_single_sticky_add_to_cart'] ? 'is-active' : '' }}" id="pbcShopSingleStickyAddToCart">{{ $settings['shop_single_sticky_add_to_cart'] ? 'فعال' : 'غیرفعال' }}</button>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label" style="margin-bottom:6px"><span>محتوای عمومی پس از متای محصول</span></div>
                    <div class="pbc-textarea-card">
                        <textarea class="pbc-input" rows="3" style="resize:vertical" id="pbcShopSingleGenericContentAfterMeta">{{ $settings['shop_single_generic_content_after_meta'] }}</textarea>
                    </div>
                </div>

                {{-- ادامه‌ی «تنظیمات برای هر نوشته» (Capture۱۴۶). «زبانه‌های
                     محصول» طبق تصریح دقیق کاربر: پیشفرض/عمودی/وسط‌چین. --}}
                <div class="pbc-section-bar"><span>بخش اضافی</span> <i class="fa-solid fa-rectangle-list"></i></div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>عنوان کارت‌های ایمن</span>
                        <input type="text" class="pb-input" style="width:90px;flex:0 0 90px" id="pbcShopSingleTrustBadgesTitle" value="{{ $settings['shop_single_trust_badges_title'] }}">
                    </div>
                </div>

                <div class="pbc-field">
                    <label class="pb-label" style="display:block;margin:0 0 8px;color:#cfd6df;font-size:13px">تصویر کارت‌های ایمن</label>
                    <div style="display:flex;align-items:center;gap:8px">
                        <button type="button" class="pbc-btn-small" id="pbcShopSingleTrustBadgesImagePick">بارگذاری</button>
                        <input type="file" id="pbcShopSingleTrustBadgesImageFile" accept="image/*" style="display:none">
                        <input type="text" class="pbc-color-hex" id="pbcShopSingleTrustBadgesImageUrl" style="flex:1" placeholder="آدرس تصویر" value="{{ $settings['shop_single_trust_badges_image'] }}">
                    </div>
                </div>

                <div class="pbc-section-bar"><span>جعبه کمک تلفنی</span> <i class="fa-solid fa-phone"></i></div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>جعبه کمک تلفنی</span>
                        <button type="button" class="pbc-toggle-pill {{ $settings['shop_single_phone_help_box'] ? 'is-active' : '' }}" id="pbcShopSinglePhoneHelpBox">{{ $settings['shop_single_phone_help_box'] ? 'فعال' : 'غیرفعال' }}</button>
                    </div>
                </div>

                <div class="pbc-section-bar"><span>زبانه های محصول</span> <i class="fa-solid fa-table-cells"></i></div>

                @php
                    $bcShopSingleProductTabsLayoutOptions = [
                        'default' => '~ پیشفرض ~',
                        'vertical' => 'عمودی',
                        'centered' => 'وسط چین',
                    ];
                @endphp

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>زبانه های محصول</span>
                        <select class="pbc-select" id="pbcShopSingleProductTabsLayout">
                            @foreach ($bcShopSingleProductTabsLayoutOptions as $bcKey => $bcLabel)
                                <option value="{{ $bcKey }}" {{ $settings['shop_single_product_tabs_layout'] === $bcKey ? 'selected' : '' }}>{{ $bcLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>زبانه های چسبان؟</span>
                        <button type="button" class="pbc-toggle-pill {{ $settings['shop_single_sticky_tabs'] ? 'is-active' : '' }}" id="pbcShopSingleStickyTabs">{{ $settings['shop_single_sticky_tabs'] ? 'فعال' : 'غیرفعال' }}</button>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>تعویض آیکون در تب‌ها؟</span>
                        <button type="button" class="pbc-toggle-pill {{ $settings['shop_single_tab_icon_toggle'] ? 'is-active' : '' }}" id="pbcShopSingleTabIconToggle">{{ $settings['shop_single_tab_icon_toggle'] ? 'فعال' : 'غیرفعال' }}</button>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>زبانه برند؟</span>
                        <button type="button" class="pbc-toggle-pill {{ $settings['shop_single_brand_tab'] ? 'is-active' : '' }}" id="pbcShopSingleBrandTab">{{ $settings['shop_single_brand_tab'] ? 'فعال' : 'غیرفعال' }}</button>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>زبانه راهنمای اندازه؟</span>
                        <button type="button" class="pbc-toggle-pill {{ $settings['shop_single_size_guide_tab'] ? 'is-active' : '' }}" id="pbcShopSingleSizeGuideTab">{{ $settings['shop_single_size_guide_tab'] ? 'فعال' : 'غیرفعال' }}</button>
                    </div>
                </div>

                {{-- ادامه‌ی «تنظیمات برای هر نوشته» (Capture۳۰۳) — سه زبانه
                     (راهنمای اندازه/سوالات متداول/ارسال و بازگردانی)،
                     هرکدوم عنوان+محتوای مستقل. «محتوای زبانه»ی زبانه‌ی
                     «ارسال و بازگردانی» طبق عکس یک textarea خام (نه
                     دراپ‌داون) بود — مقدار پیش‌فرضش (یک قطعه HTML فشرده/
                     نیمه‌ناخوانا در عکس، شامل یک ناهماهنگی تگ h2/h3) عیناً
                     همون‌طور که خونده شد ثبت شد؛ گزارش می‌شه، ممکنه نیاز
                     به تصحیح داشته باشه. --}}
                @php
                    $bcShopSizeGuideContentOptions = [
                        'disabled' => 'غیرفعال',
                        'size-guide-purchase' => 'راهنمای اندازه گیری و خرید',
                    ];
                    $bcShopFaqContentOptions = [
                        'disabled' => 'غیرفعال',
                        'faq-purchase' => 'سوالات متداول خرید',
                        'questions' => 'سوالات',
                    ];
                    $bcShopRelatedItemsColumnsOptions = [
                        'disabled' => 'غیرفعال',
                        'col-2' => '۲ ستونی',
                        'col-3' => '۳ ستونی',
                        'col-4' => '۴ ستونی',
                        'col-5' => '۵ ستونی',
                        'col-6' => '۶ ستونی',
                    ];
                @endphp

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>عنوان زبانه</span>
                        <input type="text" class="pb-input" style="width:110px;flex:0 0 110px" id="pbcShopSingleSizeGuideTabTitle" value="{{ $settings['shop_single_size_guide_tab_title'] }}">
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>محتوای اندازه</span>
                        <select class="pbc-select" id="pbcShopSingleSizeGuideContent">
                            @foreach ($bcShopSizeGuideContentOptions as $bcKey => $bcLabel)
                                <option value="{{ $bcKey }}" {{ $settings['shop_single_size_guide_content'] === $bcKey ? 'selected' : '' }}>{{ $bcLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label" style="margin-bottom:6px"><span>متن راهنمای اندازه (HTML مجاز)</span></div>
                    <div class="pbc-textarea-card">
                        <textarea class="pbc-input" rows="5" style="resize:vertical" id="pbcShopSingleSizeGuideHtml">{{ $settings['shop_single_size_guide_html'] }}</textarea>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>زبانه سوالات متداول؟</span>
                        <button type="button" class="pbc-toggle-pill {{ $settings['shop_single_faq_tab'] ? 'is-active' : '' }}" id="pbcShopSingleFaqTab">{{ $settings['shop_single_faq_tab'] ? 'فعال' : 'غیرفعال' }}</button>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>عنوان زبانه</span>
                        <input type="text" class="pb-input" style="width:110px;flex:0 0 110px" id="pbcShopSingleFaqTabTitle" value="{{ $settings['shop_single_faq_tab_title'] }}">
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>محتوای زبانه</span>
                        <select class="pbc-select" id="pbcShopSingleFaqContent">
                            @foreach ($bcShopFaqContentOptions as $bcKey => $bcLabel)
                                <option value="{{ $bcKey }}" {{ $settings['shop_single_faq_content'] === $bcKey ? 'selected' : '' }}>{{ $bcLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-hint" style="margin:0 0 6px">پرسش و پاسخ‌ها (در تب نمایش داده می‌شوند):</div>
                    <div id="pbcShopSingleFaqItems"></div>
                    <button type="button" class="pbc-btn-small" id="pbcShopSingleFaqAdd" style="width:100%;text-align:center;margin-top:6px">+ افزودن پرسش</button>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>ارسال و بازگردانی؟</span>
                        <button type="button" class="pbc-toggle-pill {{ $settings['shop_single_shipping_returns_tab'] ? 'is-active' : '' }}" id="pbcShopSingleShippingReturnsTab">{{ $settings['shop_single_shipping_returns_tab'] ? 'فعال' : 'غیرفعال' }}</button>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>عنوان زبانه</span>
                        <input type="text" class="pb-input" style="width:110px;flex:0 0 110px" id="pbcShopSingleShippingReturnsTabTitle" value="{{ $settings['shop_single_shipping_returns_tab_title'] }}">
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label" style="margin-bottom:6px"><span>محتوای زبانه</span></div>
                    <div class="pbc-textarea-card">
                        <textarea class="pbc-input" rows="4" style="resize:vertical" id="pbcShopSingleShippingReturnsContent">{{ $settings['shop_single_shipping_returns_content'] }}</textarea>
                    </div>
                </div>

                <div class="pbc-section-bar"><span>تنظیمات بیشتر</span> <i class="fa-solid fa-gauge-high"></i></div>

                <div class="pbc-field">
                    <div style="display:flex;align-items:center;justify-content:space-between;position:relative">
                        <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">موارد مرتبط</label>
                        <button type="button" id="pbcShopSingleRelatedItemsColumnsBtn" style="display:flex;align-items:center;gap:6px;background:#232d3a;border:1px solid #333e4d;border-radius:6px;padding:6px 10px;color:#dfe4ea;cursor:pointer;font-size:12px">
                            <i class="ti ti-columns" aria-hidden="true"></i>
                            <span id="pbcShopSingleRelatedItemsColumnsBtnLabel">{{ $bcShopRelatedItemsColumnsOptions[$settings['shop_single_related_items_columns']] }}</span>
                        </button>
                        <div id="pbcShopSingleRelatedItemsColumnsMenu" class="pbc-layout-menu pbc-menu-centered">
                            <div class="pbc-sidebar-grid">
                                @foreach ($bcShopRelatedItemsColumnsOptions as $bcKey => $bcLabel)
                                    <button type="button" class="pbc-sidebar-opt {{ $settings['shop_single_related_items_columns'] === $bcKey ? 'active' : '' }}" data-shop-single-related-items-columns="{{ $bcKey }}" data-label="{{ $bcLabel }}">{{ $bcLabel }}</button>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>اخیراً مشاهده شده</span>
                        <button type="button" class="pbc-toggle-pill {{ $settings['shop_single_recently_viewed'] ? 'is-active' : '' }}" id="pbcShopSingleRecentlyViewed">{{ $settings['shop_single_recently_viewed'] ? 'فعال' : 'غیرفعال' }}</button>
                    </div>
                </div>
            </div>
            {{-- ═══ سطح ۳ — فروشگاه ‹ طرح‌ها برای هر نوشته ═══
                 عیناً معماری «فروشگاه ‹ استایل دهی آرشیوی» — هر ۱۹ کاشی
                 از همون پاپ‌آپ عمومی GSE استفاده می‌کنن، با کلیدهای
                 کاملاً مستقل (shop-single-*)، طبق تصریح کاربر («رفتارش
                 باید روی همین بخش اثرگذاری داشته باشه»). --}}
            <div class="pbc-page" data-page="shop-single-styling">
                <div class="pbc-crumb" data-goto="shop"><i class="ti ti-arrow-big-right-lines"></i><span>فروشگاه - طرح‌ها برای هر نوشته</span></div>

                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="shop-single-inner-column" title="ستون داخلی"><i class="fa-solid fa-table-columns"></i><span>ستون داخلی</span></div>
                    <div class="pbc-tile" data-gse-open="shop-single-style-container" title="کانتینر"><i class="fa-solid fa-square"></i><span>کانتینر</span></div>
                    <div class="pbc-tile" data-gse-open="shop-single-style-title" title="عنوان"><i class="fa-solid fa-heading"></i><span>عنوان</span></div>
                    <div class="pbc-tile" data-gse-open="shop-single-style-image" title="تصویر"><i class="fa-regular fa-image"></i><span>تصویر</span></div>
                    <div class="pbc-tile" data-gse-open="shop-single-sale-price" title="قیمت - حراج"><i class="fa-solid fa-sack-dollar"></i><span>قیمت - حراج</span></div>
                    <div class="pbc-tile" data-gse-open="shop-single-style-price" title="قیمت"><i class="fa-solid fa-dollar-sign"></i><span>قیمت</span></div>
                    <div class="pbc-tile" data-gse-open="shop-single-style-add-to-cart" title="افزودن به سبد"><i class="fa-solid fa-cart-plus"></i><span>افزودن به سبد</span></div>
                    <div class="pbc-tile" data-gse-open="shop-single-variations" title="متغیرها"><i class="fa-solid fa-sliders"></i><span>متغیرها</span></div>
                    <div class="pbc-tile" data-gse-open="shop-single-meta-links" title="لینک های متا"><i class="fa-solid fa-link"></i><span>لینک های متا</span></div>
                    <div class="pbc-tile" data-gse-open="shop-single-right-text" title="متن راست"><i class="fa-solid fa-align-right"></i><span>متن راست</span></div>
                    <div class="pbc-tile" data-gse-open="shop-single-positive" title="مثبت"><i class="fa-solid fa-plus"></i><span>مثبت</span></div>
                    <div class="pbc-tile" data-gse-open="shop-single-negative" title="منفی"><i class="fa-solid fa-minus"></i><span>منفی</span></div>
                    <div class="pbc-tile" data-gse-open="shop-single-quantity-input" title="ورودی تعداد"><i class="fa-solid fa-hashtag"></i><span>ورودی تعداد</span></div>
                    <div class="pbc-tile" data-gse-open="shop-single-style-compare" title="مقایسه"><i class="fa-solid fa-code-compare"></i><span>مقایسه</span></div>
                    <div class="pbc-tile" data-gse-open="shop-single-style-wishlist" title="علاقمندی ها"><i class="fa-regular fa-heart"></i><span>علاقمندی ها</span></div>
                </div>

                <div class="pbc-section-bar"><span>استایل‌دهی بیشتر</span> <i class="fa-solid fa-paintbrush"></i></div>
                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="shop-single-tabs-active" title="زبانه فعال"><i class="fa-solid fa-check"></i><span>زبانه فعال</span></div>
                    <div class="pbc-tile" data-gse-open="shop-single-tabs" title="زبانه ها"><i class="fa-solid fa-table-cells"></i><span>زبانه ها</span></div>
                    <div class="pbc-tile" data-gse-open="shop-single-tab-content" title="محتوا زبانه"><i class="fa-regular fa-file-lines"></i><span>محتوا زبانه</span></div>
                    <div class="pbc-tile" data-gse-open="shop-single-sticky-add-to-cart" title="افزودن به سبد خرید"><i class="fa-solid fa-cart-shopping"></i><span>افزودن به سبد خرید</span></div>
                </div>
            </div>
            {{-- ═══ سطح ۳ — فروشگاه ‹ صفحه حساب کاربری ═══
                 عیناً معماری صفحات استایل قبلی، کلیدهای مستقل. «User
                 info» طبق تصریح کاربر به «اطلاعات کاربر» ترجمه شد. --}}
            <div class="pbc-page" data-page="shop-account-page">
                <div class="pbc-crumb" data-goto="shop"><i class="ti ti-arrow-big-right-lines"></i><span>فروشگاه - صفحه حساب کاربری</span></div>

                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="shop-account-content" title="محتوا"><i class="fa-regular fa-file-lines"></i><span>محتوا</span></div>
                    <div class="pbc-tile" data-gse-open="shop-account-container" title="کانتینر"><i class="fa-solid fa-square"></i><span>کانتینر</span></div>
                    <div class="pbc-tile" data-gse-open="shop-account-user-info" title="اطلاعات کاربر"><i class="fa-regular fa-user"></i><span>اطلاعات کاربر</span></div>
                    <div class="pbc-tile" data-gse-open="shop-account-pagination" title="صفحه‌بندی"><i class="fa-solid fa-table-cells"></i><span>صفحه‌بندی</span></div>
                    <div class="pbc-tile" data-gse-open="shop-account-icons" title="آیکون‌ها"><i class="fa-solid fa-icons"></i><span>آیکون‌ها</span></div>
                    <div class="pbc-tile" data-gse-open="shop-account-menus" title="منوها"><i class="fa-solid fa-bars"></i><span>منوها</span></div>
                </div>
            </div>
            {{-- ═══ سطح ۳ — فروشگاه ‹ طرح دهی بیشتر ═══
                 عیناً معماری صفحات استایل قبلی، کلیدهای مستقل. سه نام
                 انگلیسی طبق دستور کاربر ترجمه شدن؛ «کوپن پرداخت» تفسیر
                 گزارش‌شده‌ست (متن فشرده‌ی عکس بین «کوپن»/«کوین» مبهم بود). --}}
            <div class="pbc-page" data-page="shop-more-styling">
                <div class="pbc-crumb" data-goto="shop"><i class="ti ti-arrow-big-right-lines"></i><span>فروشگاه - طرح دهی بیشتر</span></div>

                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="shop-more-messages-icon" title="آیکون پیام‌ها"><i class="fa-regular fa-comment-dots"></i><span>آیکون پیام‌ها</span></div>
                    <div class="pbc-tile" data-gse-open="shop-more-message" title="پیغام"><i class="fa-solid fa-message"></i><span>پیغام</span></div>
                    <div class="pbc-tile" data-gse-open="shop-more-cart-remove" title="حذف از سبد خرید"><i class="fa-solid fa-trash-can"></i><span>حذف از سبد خرید</span></div>
                    <div class="pbc-tile" data-gse-open="shop-more-payment-coupon" title="کوپن پرداخت"><i class="fa-solid fa-ticket"></i><span>کوپن پرداخت</span></div>
                    <div class="pbc-tile" data-gse-open="shop-more-cart-images" title="تصاویر سبد خرید"><i class="fa-regular fa-images"></i><span>تصاویر سبد خرید</span></div>
                </div>
            </div>
            <div class="pbc-page" data-page="shop-notice">
                <div class="pbc-crumb" data-goto="shop"><i class="ti ti-arrow-big-right-lines"></i><span>فروشگاه - اطلاعیه فروشگاه</span></div>

                <p class="pbc-info-note"><strong>اعلان فروشگاه</strong><br>اگر فعال شود، این متن در سراسر سایت نمایش داده خواهد شد. می‌توانید از آن برای نشان دادن رویدادها یا تبلیغات به بازدیدکنندگان استفاده کنید.</p>

                <div class="pbc-field">
                    <div class="pbc-textarea-card">
                        <textarea class="pbc-input" rows="3" style="resize:vertical" id="pbcShopNoticeText">{{ $settings['shop_notice_text'] }}</textarea>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>اطلاعیه فروشگاه فعال شود</span>
                        <button type="button" class="pbc-toggle-pill {{ $settings['shop_notice_enabled'] ? 'is-active' : '' }}" id="pbcShopNoticeEnabled">{{ $settings['shop_notice_enabled'] ? 'فعال' : 'غیرفعال' }}</button>
                    </div>
                </div>
            </div>
            <div class="pbc-page" data-page="shop-catalog">
                <div class="pbc-crumb" data-goto="shop"><i class="ti ti-arrow-big-right-lines"></i><span>فروشگاه - کاتالوگ محصول</span></div>

                @php
                    $bcShopCatalogShopViewOptions = [
                        'products' => 'نمایش محصولات',
                        'categories' => 'نمایش دسته‌ها',
                        'products-categories' => 'نمایش محصولات و دسته‌ها',
                    ];
                    $bcShopCatalogCategoryViewOptions = [
                        'products' => 'نمایش محصولات',
                        'subcategories' => 'نمایش زیردسته‌ها',
                        'products-subcategories' => 'نمایش محصولات و زیردسته‌ها',
                    ];
                    $bcShopCatalogDefaultSortOptions = [
                        'default' => 'پیش‌فرض',
                        'popular' => 'محبوب',
                        'featured' => 'ویژه',
                        'top-rated' => 'امتیاز بالا',
                        'relevance' => 'ارتباط',
                        'date-desc' => 'مرتب‌سازی بر اساس آخرین',
                        'date-asc' => 'مرتب‌سازی بر اساس قدیمی‌ترین',
                        'price-asc' => 'قیمت کم به زیاد',
                        'price-desc' => 'قیمت زیاد به کم',
                        'discount-desc' => 'بیشترین تخفیف',
                        'discount-asc' => 'کمترین تخفیف',
                        'title-asc' => 'به ترتیب حروف الفبا از اول به آخر',
                        'title-desc' => 'به ترتیب حروف الفبا از آخر به اول',
                    ];
                @endphp

                <div class="pbc-field">
                    <div class="pbc-field-label" style="margin-bottom:2px"><span style="font-weight:700">نمای برگه فروش</span></div>
                    <p style="margin:0 0 8px;font-size:11.5px;color:#8b96a5;line-height:1.8">انتخاب کنید در برگه اصلی فروشگاه چه مواردی نمایش داده شود.</p>
                    <div style="position:relative">
                        <button type="button" id="pbcShopCatalogShopViewBtn" style="display:flex;align-items:center;justify-content:center;gap:6px;width:100%;background:#232d3a;border:1px solid #333e4d;border-radius:6px;padding:8px 10px;color:#dfe4ea;cursor:pointer;font-size:12px">
                            <span id="pbcShopCatalogShopViewBtnLabel">{{ $bcShopCatalogShopViewOptions[$settings['shop_catalog_shop_view']] }}</span>
                            <i class="fa-solid fa-chevron-down" style="font-size:10px" aria-hidden="true"></i>
                        </button>
                        <div id="pbcShopCatalogShopViewMenu" class="pbc-layout-menu pbc-menu-centered">
                            <div class="pbc-sidebar-grid">
                                @foreach ($bcShopCatalogShopViewOptions as $bcKey => $bcLabel)
                                    <button type="button" class="pbc-sidebar-opt {{ $settings['shop_catalog_shop_view'] === $bcKey ? 'active' : '' }}" data-shop-catalog-shop-view="{{ $bcKey }}" data-label="{{ $bcLabel }}">{{ $bcLabel }}</button>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label" style="margin-bottom:2px"><span style="font-weight:700">نمایش دسته</span></div>
                    <p style="margin:0 0 8px;font-size:11.5px;color:#8b96a5;line-height:1.8">انتخاب کنید در صفحه دسته‌بندی محصولات چه مواردی نمایش داده شود.</p>
                    <div style="position:relative">
                        <button type="button" id="pbcShopCatalogCategoryViewBtn" style="display:flex;align-items:center;justify-content:center;gap:6px;width:100%;background:#232d3a;border:1px solid #333e4d;border-radius:6px;padding:8px 10px;color:#dfe4ea;cursor:pointer;font-size:12px">
                            <span id="pbcShopCatalogCategoryViewBtnLabel">{{ $bcShopCatalogCategoryViewOptions[$settings['shop_catalog_category_view']] }}</span>
                            <i class="fa-solid fa-chevron-down" style="font-size:10px" aria-hidden="true"></i>
                        </button>
                        <div id="pbcShopCatalogCategoryViewMenu" class="pbc-layout-menu pbc-menu-centered">
                            <div class="pbc-sidebar-grid">
                                @foreach ($bcShopCatalogCategoryViewOptions as $bcKey => $bcLabel)
                                    <button type="button" class="pbc-sidebar-opt {{ $settings['shop_catalog_category_view'] === $bcKey ? 'active' : '' }}" data-shop-catalog-category-view="{{ $bcKey }}" data-label="{{ $bcLabel }}">{{ $bcLabel }}</button>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label" style="margin-bottom:2px"><span style="font-weight:700">مرتب‌سازی پیشفرض محصولات</span></div>
                    <p style="margin:0 0 8px;font-size:11.5px;color:#8b96a5;line-height:1.8">محصولات به صورت پیشفرض به چه ترتیبی نمایش داده شوند؟</p>
                    <div style="position:relative">
                        <button type="button" id="pbcShopCatalogDefaultSortBtn" style="display:flex;align-items:center;justify-content:center;gap:6px;width:100%;background:#232d3a;border:1px solid #333e4d;border-radius:6px;padding:8px 10px;color:#dfe4ea;cursor:pointer;font-size:12px">
                            <span id="pbcShopCatalogDefaultSortBtnLabel">{{ $bcShopCatalogDefaultSortOptions[$settings['shop_catalog_default_sort']] }}</span>
                            <i class="fa-solid fa-chevron-down" style="font-size:10px" aria-hidden="true"></i>
                        </button>
                        <div id="pbcShopCatalogDefaultSortMenu" class="pbc-layout-menu pbc-menu-centered">
                            <div class="pbc-sidebar-grid">
                                @foreach ($bcShopCatalogDefaultSortOptions as $bcKey => $bcLabel)
                                    <button type="button" class="pbc-sidebar-opt {{ $settings['shop_catalog_default_sort'] === $bcKey ? 'active' : '' }}" data-shop-catalog-default-sort="{{ $bcKey }}" data-label="{{ $bcLabel }}">{{ $bcLabel }}</button>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="pbc-page" data-page="shop-images">
                <div class="pbc-crumb" data-goto="shop"><i class="ti ti-arrow-big-right-lines"></i><span>فروشگاه - تصاویر محصول</span></div>

                <p class="pbc-info-note">پس از انتشار تغییرات خود، اندازه تصاویر جدید به‌طور خودکار تولید می‌شوند.</p>

                <div class="pbc-section-title">برش خودکار تصاویر بندانگشتی (cropping)</div>
                <div style="padding:0 16px 12px">
                    <label class="pbc-home-radio-row">
                        <span>1:1</span>
                        <input type="radio" name="pbcShopImagesCropRadio" value="square" id="pbcShopImagesCropSquare" {{ $settings['shop_images_crop_mode'] === 'square' ? 'checked' : '' }}>
                    </label>
                    <p class="pbc-radio-desc">به‌صورت مربعی بریده می‌شوند</p>

                    <label class="pbc-home-radio-row">
                        <span>سفارشی‌سازی</span>
                        <input type="radio" name="pbcShopImagesCropRadio" value="custom" id="pbcShopImagesCropCustom" {{ $settings['shop_images_crop_mode'] === 'custom' ? 'checked' : '' }}>
                    </label>
                    <p class="pbc-radio-desc">تصاویر به ابعاد دلخواه بریده شود</p>
                    <div style="display:flex;align-items:center;justify-content:center;gap:8px;margin:-4px 0 14px">
                        <input type="number" class="pbc-color-hex" id="pbcShopImagesCropWidth" min="1" max="20" value="{{ $settings['shop_images_crop_ratio_width'] }}" style="width:56px;text-align:center" {{ $settings['shop_images_crop_mode'] === 'custom' ? '' : 'disabled' }}>
                        <span style="color:#8b96a5;font-size:12px">:</span>
                        <input type="number" class="pbc-color-hex" id="pbcShopImagesCropHeight" min="1" max="20" value="{{ $settings['shop_images_crop_ratio_height'] }}" style="width:56px;text-align:center" {{ $settings['shop_images_crop_mode'] === 'custom' ? '' : 'disabled' }}>
                    </div>

                    <label class="pbc-home-radio-row">
                        <span>باز نشده</span>
                        <input type="radio" name="pbcShopImagesCropRadio" value="none" id="pbcShopImagesCropNone" {{ $settings['shop_images_crop_mode'] === 'none' ? 'checked' : '' }}>
                    </label>
                    <p class="pbc-radio-desc" style="margin-bottom:0">تصاویر به شکل همان ابعادی که آپلود شده‌اند نمایش داده شوند</p>
                </div>
            </div>
            <div class="pbc-page" data-page="shop-checkout">
                <div class="pbc-crumb" data-goto="shop"><i class="ti ti-arrow-big-right-lines"></i><span>فروشگاه - تسویه حساب</span></div>

                <p class="pbc-info-note">این گزینه به شما اجازه می‌دهد ظاهر صفحه تسویه حساب فروشگاه را تغییر دهید</p>

                @php
                    $bcShopCheckoutFieldOptions = ['hidden' => 'پنهان', 'optional' => 'دلخواه', 'required' => 'الزامی'];
                @endphp

                <div class="pbc-field">
                    <div style="display:flex;align-items:center;justify-content:space-between;position:relative">
                        <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">فیلد نام شرکت</label>
                        <button type="button" id="pbcShopCheckoutCompanyBtn" style="display:flex;align-items:center;gap:6px;background:#232d3a;border:1px solid #333e4d;border-radius:6px;padding:6px 10px;color:#dfe4ea;cursor:pointer;font-size:12px">
                            <i class="fa-solid fa-chevron-down" style="font-size:10px" aria-hidden="true"></i>
                            <span id="pbcShopCheckoutCompanyBtnLabel">{{ $bcShopCheckoutFieldOptions[$settings['shop_checkout_field_company']] }}</span>
                        </button>
                        <div id="pbcShopCheckoutCompanyMenu" class="pbc-layout-menu pbc-menu-centered">
                            <div class="pbc-sidebar-grid">
                                @foreach ($bcShopCheckoutFieldOptions as $bcKey => $bcLabel)
                                    <button type="button" class="pbc-sidebar-opt {{ $settings['shop_checkout_field_company'] === $bcKey ? 'active' : '' }}" data-shop-checkout-company="{{ $bcKey }}" data-label="{{ $bcLabel }}">{{ $bcLabel }}</button>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>

                <div class="pbc-field">
                    <div style="display:flex;align-items:center;justify-content:space-between;position:relative">
                        <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">فیلد ادامۀ آدرس</label>
                        <button type="button" id="pbcShopCheckoutAddress2Btn" style="display:flex;align-items:center;gap:6px;background:#232d3a;border:1px solid #333e4d;border-radius:6px;padding:6px 10px;color:#dfe4ea;cursor:pointer;font-size:12px">
                            <i class="fa-solid fa-chevron-down" style="font-size:10px" aria-hidden="true"></i>
                            <span id="pbcShopCheckoutAddress2BtnLabel">{{ $bcShopCheckoutFieldOptions[$settings['shop_checkout_field_address2']] }}</span>
                        </button>
                        <div id="pbcShopCheckoutAddress2Menu" class="pbc-layout-menu pbc-menu-centered">
                            <div class="pbc-sidebar-grid">
                                @foreach ($bcShopCheckoutFieldOptions as $bcKey => $bcLabel)
                                    <button type="button" class="pbc-sidebar-opt {{ $settings['shop_checkout_field_address2'] === $bcKey ? 'active' : '' }}" data-shop-checkout-address2="{{ $bcKey }}" data-label="{{ $bcLabel }}">{{ $bcLabel }}</button>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>

                <div class="pbc-field">
                    <div style="display:flex;align-items:center;justify-content:space-between;position:relative">
                        <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">فیلد تلفن</label>
                        <button type="button" id="pbcShopCheckoutPhoneBtn" style="display:flex;align-items:center;gap:6px;background:#232d3a;border:1px solid #333e4d;border-radius:6px;padding:6px 10px;color:#dfe4ea;cursor:pointer;font-size:12px">
                            <i class="fa-solid fa-chevron-down" style="font-size:10px" aria-hidden="true"></i>
                            <span id="pbcShopCheckoutPhoneBtnLabel">{{ $bcShopCheckoutFieldOptions[$settings['shop_checkout_field_phone']] }}</span>
                        </button>
                        <div id="pbcShopCheckoutPhoneMenu" class="pbc-layout-menu pbc-menu-centered">
                            <div class="pbc-sidebar-grid">
                                @foreach ($bcShopCheckoutFieldOptions as $bcKey => $bcLabel)
                                    <button type="button" class="pbc-sidebar-opt {{ $settings['shop_checkout_field_phone'] === $bcKey ? 'active' : '' }}" data-shop-checkout-phone="{{ $bcKey }}" data-label="{{ $bcLabel }}">{{ $bcLabel }}</button>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>

                <div class="pbc-field">
                    <label class="pbc-check-row" style="cursor:pointer">
                        <span>برجسته کردن فیلدهای ضروری با ستاره</span>
                        <input type="checkbox" class="pbc-checkbox" id="pbcShopCheckoutHighlightRequired" {{ $settings['shop_checkout_highlight_required'] ? 'checked' : '' }}>
                    </label>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label" style="margin-bottom:2px"><span style="font-weight:700">سیاست حفظ حریم خصوصی صفحه</span></div>
                    <select class="pbc-select" style="width:100%" id="pbcShopCheckoutPrivacyPage"></select>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label" style="margin-bottom:2px"><span style="font-weight:700">شرایط و ضوابط صفحه</span></div>
                    <select class="pbc-select" style="width:100%" id="pbcShopCheckoutTermsPage"></select>
                </div>

                <div class="pbc-section-title">سیاست حفظ حریم خصوصی</div>
                <p style="margin:0 16px 8px;font-size:11.5px;color:#8b96a5;line-height:1.8">در صورت تمایل یک متن در مورد سیاست حفظ حریم خصوصی فروشگاه خود برای نمایش در هنگام پرداخت اضافه کنید.</p>
                <div class="pbc-field">
                    <div class="pbc-textarea-card">
                        <textarea class="pbc-input" rows="4" style="resize:vertical" id="pbcShopCheckoutPrivacyText">{{ $settings['shop_checkout_privacy_text'] }}</textarea>
                    </div>
                </div>

                <div class="pbc-section-title">شرایط و ضوابط</div>
                <p style="margin:0 16px 8px;font-size:11.5px;color:#8b96a5;line-height:1.8">به‌صورت دلخواه، متنی را در کادر زیر اضافه کنید تا مشتریان بدانند که باید قوانین سایت شما را بپذیرند.</p>
                <div class="pbc-field">
                    <div class="pbc-textarea-card">
                        <textarea class="pbc-input" rows="3" style="resize:vertical" id="pbcShopCheckoutTermsText">{{ $settings['shop_checkout_terms_text'] }}</textarea>
                    </div>
                </div>
            </div>

            {{-- ═══ سطح ۲ — ابزارک‌ها ‹ لیست zoneهای واقعی ═══
                 روی همون سیستم واقعیِ Widget/WidgetZone کار می‌کنه (نه
                 یک Setting تزئینی) — دقیقاً همون تصمیم معماری «فهرست‌ها».
                 فعلاً فقط zoneهای واقعیِ فوتر (footer-col-1/2/3)، چون
                 فقط همین‌ها توی عکس/فیلم مرجع دیده شدن؛ zoneهای دیگه
                 (sidebar/header/footer-social) هم واقعاً وجود دارن ولی
                 چون مرجعی براشون دیده نشده، عمداً اضافه نشدن. --}}
            <div class="pbc-page" data-page="widgets">
                <div class="pbc-crumb" data-goto="root"><i class="ti ti-arrow-big-right-lines"></i><span>ابزارک‌ها</span></div>
                <div class="pbc-section-bar"><span>ابزارک‌ها</span> <i class="fa-solid fa-shapes"></i></div>
                <div id="pbcWidgetsZoneList"></div>
            </div>

            {{-- ═══ سطح ۳ — ابزارک‌ها ‹ یک zone خاص (پاورقی ۱/۲/۳) ═══ --}}
            <div class="pbc-page" data-page="widgets-zone">
                <div class="pbc-crumb" data-goto="widgets"><i class="ti ti-arrow-big-right-lines"></i><span id="pbcWidgetsZoneCrumb">ابزارک‌ها - ...</span></div>

                <p class="pbc-info-note" id="pbcWidgetsZoneIntro">افزودن ابزارک در این قسمت برای نمایش در ... است.</p>

                <ul id="pbcWidgetsZoneList2" style="list-style:none;margin:0;padding:0 16px 10px;display:flex;flex-direction:column;gap:6px"></ul>

                <div class="pbc-field">
                    <button type="button" class="pbc-btn-small" id="pbcWidgetsAddBtn" style="width:100%;text-align:center">+ اضافه کردن ابزارک</button>
                </div>
            </div>

            {{-- ═══ پاپ‌آپ «افزودن ابزارک» — کاتالوگ کامل انواع ابزارک ═══
                 طبق تصریح کاربر: فقط ۸ آیتم (از ۵۲ تا) روی نوع واقعیِ
                 دارای رندر واقعی (menu/social/html/text/recent_posts)
                 نشسته‌ن؛ بقیه فقط UI/ظاهری‌ان (کلیک روشون صادقانه می‌گه
                 «هنوز پیاده‌سازی نشده»، نه این‌که چیزی جعل کنه) — طبق
                 پاسخ صریح کاربر («حتی ظاهر رو هم بسازی مشکلی نیست»). --}}
            <div class="pbc-menu-picker-overlay" id="pbcWidgetPickerOverlay">
                <div class="pbc-menu-picker-card">
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px">
                        <strong style="font-size:13px;color:#dfe4ea">افزودن ابزارک</strong>
                        <button type="button" id="pbcWidgetPickerClose" style="background:none;border:none;color:#9aa4b2;cursor:pointer;font-size:16px">✕</button>
                    </div>
                    <input type="text" class="pb-input" id="pbcWidgetPickerSearch" placeholder="جستجوی ابزارک‌ها..." style="width:100%;margin-bottom:8px">
                    <div id="pbcWidgetPickerList" style="max-height:60vh;overflow-y:auto"></div>
                    <p class="pbc-info-note" id="pbcWidgetPickerEmpty" style="display:none">هیچ ابزارکی با این عبارت پیدا نشد.</p>
                </div>
            </div>

            {{-- ═══ سطح ۳ — سربرگ ‹ لوگو (Capture #215/#216) ═══
                 «لوگو» یک override واقعیه (تصمیم صریح کاربر، ۲۰۲۶-۰۹-۱۳):
                 اگه ست بشه، جای لوگوی سراسری سایت روی همین قالب می‌شینه.
                 «متن راهنما»ی مرجع طبق دستور صریح کاربر کلاً حذف شد.
                 «افکت شیب»: فعلاً فقط UI+ذخیره؛ دو دراپ‌داونش («تغییر
                 اندازه»/«تایش») فعلاً فقط یک گزینه دارن، منتظر
                 اسکرین‌شات بعدی برای بقیه‌ی گزینه‌ها. --}}
            <div class="pbc-page" data-page="header-logo">
                <div class="pbc-crumb" data-goto="header"><i class="ti ti-arrow-big-right-lines"></i><span>لوگو</span></div>

                <div class="pbc-field">
                    <div id="pbcHeaderLogoPreview" style="position:relative;margin:0 0 10px;{{ $settings['header_logo_override'] ? '' : 'display:none' }}">
                        <img id="pbcHeaderLogoPreviewImg" src="{{ $settings['header_logo_override'] }}" style="max-width:100%;border-radius:6px;display:block">
                        <button type="button" id="pbcHeaderLogoRemove" title="حذف" style="position:absolute;top:6px;left:6px;width:22px;height:22px;border-radius:50%;background:#e74c3c;color:#fff;border:none;cursor:pointer;font-size:12px;line-height:1;padding:0">✕</button>
                    </div>
                    <div style="display:flex;align-items:center;gap:8px">
                        <button type="button" class="pbc-btn-small" id="pbcHeaderLogoPick">بارگذاری</button>
                        <input type="file" id="pbcHeaderLogoFile" accept="image/*" style="display:none">
                        <input type="text" class="pbc-color-hex" id="pbcHeaderLogoUrl" style="flex:1" placeholder="آدرس لوگو" value="{{ $settings['header_logo_override'] }}">
                    </div>
                    <p class="pbc-field-hint">خالی‌گذاشتن یعنی از لوگوی پیش‌فرض/سراسری سایت استفاده بشه.</p>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>لوگوی جایگزین</span>
                    </div>
                    <div style="display:flex;align-items:center;gap:8px">
                        <button type="button" class="pbc-btn-small" id="pbcHeaderLogoAltPick">بارگذاری</button>
                        <input type="file" id="pbcHeaderLogoAltFile" accept="image/*" style="display:none">
                        <input type="text" class="pbc-color-hex" id="pbcHeaderLogoAltUrl" style="flex:1" value="{{ $settings['header_logo_alt_image'] }}">
                    </div>
                </div>

                <div class="pbc-section-bar"><span>افکت شیب</span> <i class="fa-solid fa-wand-magic-sparkles"></i></div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>افکت شیب</span>
                        <div style="display:flex;align-items:center;gap:8px">
                            <span id="pbcHeaderLogoShapeStateText" style="font-size:11.5px;color:#9aa4b2">{{ $settings['header_logo_shape_effect_enabled'] ? 'فعال' : 'غیرفعال' }}</span>
                            <label class="pbc-switch">
                                <input type="checkbox" id="pbcHeaderLogoShapeEnabled" {{ $settings['header_logo_shape_effect_enabled'] ? 'checked' : '' }}>
                                <span class="pbc-switch-track"></span>
                            </label>
                        </div>
                    </div>
                </div>

                <div id="pbcHeaderLogoShapeFields" style="{{ $settings['header_logo_shape_effect_enabled'] ? '' : 'display:none' }}">
                    <div class="pbc-field">
                        <div class="pbc-field-label">
                            <span>تغییر اندازه</span>
                            <select class="pbc-select" id="pbcHeaderLogoShapeResize">
                                @foreach (['disabled' => '~ غیرفعال ~', '0.9' => '0.9', '1' => '1', '1.1' => '1.1'] as $rzVal => $rzLabel)
                                    <option value="{{ $rzVal }}" {{ $settings['header_logo_shape_resize'] === $rzVal ? 'selected' : '' }}>{{ $rzLabel }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="pbc-field">
                        <div class="pbc-field-label">
                            <span>تایش</span>
                            <select class="pbc-select" id="pbcHeaderLogoShapeTayesh">
                                @foreach (['disabled' => '~ غیرفعال ~', '0.8' => '0.8', '0.9' => '0.9', '1' => '1', '1.1' => '1.1', '1.2' => '1.2'] as $tyVal => $tyLabel)
                                    <option value="{{ $tyVal }}" {{ $settings['header_logo_shape_tayesh'] === $tyVal ? 'selected' : '' }}>{{ $tyLabel }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <div class="pbc-section-bar"><span>طرح</span> <i class="fa-solid fa-pen-nib"></i></div>
                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="logo"><i class="fa-regular fa-image"></i><span>لوگو</span></div>
                    <div class="pbc-tile" data-gse-open="logo-alt-text" title="لوگوی جایگزین"><i class="fa-regular fa-folder-open"></i><span>لوگوی جایگزین</span></div>
                </div>
            </div>

            {{-- ═══ سطح ۳ — سربرگ ‹ شبکه‌های اجتماعی (Capture #217/#218/#219) ═══
                 اولین repeater واقعیِ چندآیتمی این پنل — لیست کاملاً
                 داینامیک با JS ساخته می‌شه (`#pbcSocialList` خالی شروع
                 می‌شه)، نه با یک @foreach سمت سرور، چون add/remove/
                 duplicate/collapse/drag همه باید بدون رفرش صفحه کار کنن. --}}
            <div class="pbc-page" data-page="header-social">
                <div class="pbc-crumb" data-goto="header"><i class="ti ti-arrow-big-right-lines"></i><span>شبکه‌های اجتماعی</span></div>

                <div class="pbc-field">
                    <div id="pbcSocialList"></div>
                    <button type="button" class="pbc-btn-add" id="pbcSocialAddBtn"><i class="fa-solid fa-plus"></i> افزودن</button>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>آیکون‌ها در هاور</span>
                        <select class="pbc-select" id="pbcSocialHoverEffect">
                            @foreach ([
                                'disabled' => '~ غیرفعال ~', 'zoom-in' => 'بزرگ نمایی', 'zoom-out' => 'کوچک نمایی',
                                'bottom-to-top' => 'پائین به بالا', 'top-to-bottom' => 'بالا به پائین',
                                'right-to-left' => 'راست به چپ', 'left-to-right' => 'چپ به راست', 'rotate' => 'چرخش',
                                'shake-infinite' => 'لرزش بی‌نهایت', 'blink-infinite' => 'چشمک‌زن بی‌نهایت',
                                'fast-hit' => 'ضربه سریع', 'rotate-horizontal' => 'چرخیدن افقی', 'rotate-vertical' => 'چرخیدن عمودی',
                            ] as $hvVal => $hvLabel)
                                <option value="{{ $hvVal }}" {{ $settings['header_social_hover_effect'] === $hvVal ? 'selected' : '' }}>{{ $hvLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>حالت رنگ</span>
                        <select class="pbc-select" id="pbcSocialColorMode">
                            @foreach ([
                                'default' => '~ پیش‌فرض ~', 'primary' => 'رنگ اصلی', 'primary-hover' => 'رنگ‌های اصلی در هاور',
                                'primary-bg' => 'رنگ اصلی پس‌زمینه', 'primary-bg-hover' => 'رنگ اصلی پس‌زمینه در هاور',
                            ] as $cmVal => $cmLabel)
                                <option value="{{ $cmVal }}" {{ $settings['header_social_color_mode'] === $cmVal ? 'selected' : '' }}>{{ $cmLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>متن راهنما</span>
                        <select class="pbc-select" id="pbcSocialHintPosition">
                            @foreach (['default' => '~ پیش‌فرض ~', 'top' => 'بالا', 'bottom' => 'پائین', 'right' => 'راست', 'left' => 'چپ'] as $hpVal => $hpLabel)
                                <option value="{{ $hpVal }}" {{ $settings['header_social_hint_position'] === $hpVal ? 'selected' : '' }}>{{ $hpLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                    <p class="pbc-field-hint">در حالت پیش‌فرض، نام شبکه اجتماعی پائین آیکون نوشته می‌شود.</p>
                </div>

                <div class="pbc-section-bar"><span>طرح</span> <i class="fa-solid fa-pen-nib"></i></div>
                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="social-icons"><i class="fa-solid fa-share-nodes"></i><span>آیکون‌ها</span></div>
                    <div class="pbc-tile" data-gse-open="social-container"><i class="fa-regular fa-image"></i><span>کانتینر</span></div>
                </div>
            </div>

            {{-- ═══ سطح ۳ — سربرگ ‹ سربرگ (الگوی دلخواه) (Capture #220) ═══
                 هر ۳ دراپ‌داون («انتخاب سربرگ»، «تبلت و موبایل»، «چسبان
                 دلخواه») واقعاً از دیتابیس پر می‌شن — نه لیست ثابت: گروه
                 «کتابخانه المنتور» = صفحاتی که واقعاً با آرت‌منتور ساخته
                 شدن (`config` غیرخالی، منهای دو صفحه‌ی داخلی Header/
                 Footer Builder)، گروه «برگه‌ها» = بقیه‌ی صفحات (محتوای
                 متنی ساده، بدون `config`). مقدار ذخیره‌شده یا 'default'
                 یا 'page:{id}'. یک closure مشترک (`$renderPatternOptions`)
                 از تکرار سه‌باره‌ی این منطق جلوگیری می‌کنه. --}}
            @php
                $renderPatternOptions = function ($currentValue) use ($settings) {
                    $html = '<option value="default"' . ($currentValue === 'default' ? ' selected' : '') . '>~ پیش‌فرض ~</option>';
                    $html .= '<optgroup label="کتابخانه المنتور">';
                    foreach ($settings['header_pattern_pages'] as $p) {
                        $val = 'page:' . $p->id;
                        $html .= '<option value="' . $val . '"' . ($currentValue === $val ? ' selected' : '') . '>' . e($p->title) . '</option>';
                    }
                    $html .= '</optgroup><optgroup label="برگه‌ها">';
                    foreach ($settings['header_pattern_plain_pages'] as $p) {
                        $val = 'page:' . $p->id;
                        $html .= '<option value="' . $val . '"' . ($currentValue === $val ? ' selected' : '') . '>' . e($p->title) . '</option>';
                    }
                    $html .= '</optgroup>';
                    return $html;
                };
            @endphp
            <div class="pbc-page" data-page="header-pattern">
                <div class="pbc-crumb" data-goto="header"><i class="ti ti-arrow-big-right-lines"></i><span>سربرگ - الگوی دلخواه</span></div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>انتخاب سربرگ</span>
                        <select class="pbc-select" id="pbcHeaderPatternSelect">{!! $renderPatternOptions($settings['header_pattern_select']) !!}</select>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>تبلت و موبایل</span>
                        <select class="pbc-select" id="pbcHeaderPatternTabletMobile">{!! $renderPatternOptions($settings['header_pattern_tablet_mobile']) !!}</select>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>سربرگ چسبان</span>
                        <label class="pbc-switch">
                            <input type="checkbox" id="pbcHeaderStickyEnabled" {{ $settings['header_sticky_enabled'] ? 'checked' : '' }}>
                            <span class="pbc-switch-track"></span>
                        </label>
                    </div>
                </div>

                <div id="pbcHeaderStickyFields" style="{{ $settings['header_sticky_enabled'] ? '' : 'display:none' }}">
                    <div class="pbc-field">
                        <div class="pbc-field-label">
                            <span>چسبان هوشمند</span>
                            <label class="pbc-switch">
                                <input type="checkbox" id="pbcHeaderStickySmart" {{ $settings['header_sticky_smart'] ? 'checked' : '' }}>
                                <span class="pbc-switch-track"></span>
                            </label>
                        </div>
                    </div>
                    <div class="pbc-field">
                        <div class="pbc-field-label">
                            <span>چسبان دلخواه</span>
                            <select class="pbc-select" id="pbcHeaderStickyCustomSelect">{!! $renderPatternOptions($settings['header_sticky_custom_select']) !!}</select>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ═══ سطح ۳ — پاورقی ‹ الگوی دلخواه (Capture263) ═══
                 طبق تصریح دقیق کاربر: فقط ۲ دکمه، هر دو عیناً همون
                 closure `$renderPatternOptions`ی «سربرگ ‹ الگوی دلخواه»
                 رو reuse می‌کنن — بدون بخش «سربرگ چسبان» که اونجا بود. --}}
            <div class="pbc-page" data-page="footer-pattern">
                <div class="pbc-crumb" data-goto="footer"><i class="ti ti-arrow-big-right-lines"></i><span>پاورقی - الگوی دلخواه</span></div>
                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>انتخاب پاورقی</span>
                        <select class="pbc-select" id="pbcFooterPatternSelect">{!! $renderPatternOptions($settings['footer_pattern_select']) !!}</select>
                    </div>
                </div>
                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>تبلت و موبایل</span>
                        <select class="pbc-select" id="pbcFooterPatternTabletMobile">{!! $renderPatternOptions($settings['footer_pattern_tablet_mobile']) !!}</select>
                    </div>
                </div>
            </div>

            {{-- ═══ سطح ۳ — سربرگ ‹ نوار بالا (Capture #93/#94) ═══
                 سه ناحیه‌ی کاملاً مستقل (چپ/وسط/راست)، هرکدوم یک
                 repeater واقعی از «المان»ها — با `createElementZoneRepeater`
                 عمومی توی JS ساخته می‌شن، این‌جا فقط سه container خالی
                 لازمه (دقیقاً مثل الگوی `#pbcSocialList`). --}}
            <div class="pbc-page" data-page="header-topbar">
                <div class="pbc-crumb" data-goto="header"><i class="ti ti-arrow-big-right-lines"></i><span>سربرگ - نوار بالا</span></div>

                <div class="pbc-section-bar"><span>عناصر</span> <i class="fa-solid fa-table-cells"></i></div>

                <div class="pbc-field">
                    <div id="pbcTopbarLeftList"></div>
                    <button type="button" class="pbc-btn-add" id="pbcTopbarLeftAddBtn"><i class="fa-solid fa-plus"></i> افزودن المان به سمت چپ</button>
                </div>

                <div class="pbc-field">
                    <div id="pbcTopbarCenterList"></div>
                    <button type="button" class="pbc-btn-add" id="pbcTopbarCenterAddBtn"><i class="fa-solid fa-plus"></i> افزودن المان به ناحیه وسط</button>
                </div>

                <div class="pbc-field">
                    <div id="pbcTopbarRightList"></div>
                    <button type="button" class="pbc-btn-add" id="pbcTopbarRightAddBtn"><i class="fa-solid fa-plus"></i> افزودن المان به سمت راست</button>
                </div>

                {{-- ⚠️ فقط «کانتینر» دستور صریح داره (بدون تب شناور)؛ چهار
                     کاشی دیگه بدون اطلاعات مرجع، پیش‌فرض «بدون هاور»
                     گرفتن — در پایان این کار از کاربر عکس مرجع خواسته شد. --}}
                <div class="pbc-section-bar"><span>طرح‌های سطر</span> <i class="fa-solid fa-pen-nib"></i></div>
                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="topbar-row-inner-row"><i class="fa-solid fa-table-columns"></i><span>ردیف داخلی</span></div>
                    <div class="pbc-tile" data-gse-open="topbar-row-container"><i class="fa-regular fa-square"></i><span>کانتینر</span></div>
                    <div class="pbc-tile" data-gse-open="topbar-row-center"><i class="fa-solid fa-align-center"></i><span>وسط چین</span></div>
                    <div class="pbc-tile" data-gse-open="topbar-row-left"><i class="fa-solid fa-align-left"></i><span>چپ</span></div>
                    <div class="pbc-tile" data-gse-open="topbar-row-right"><i class="fa-solid fa-align-right"></i><span>راست</span></div>
                </div>

                {{-- ⚠️ فقط «منوها»/«زیرنویس»/«آیکون‌ها»/«منوهای داخلی» دستور
                     صریح «با تب شناور» دارن؛ «شاخص»/«جداکننده منو»/«شاخص
                     داخلی» بدون اطلاعات مرجع، پیش‌فرض «بدون هاور» گرفتن —
                     در پایان این کار از کاربر عکس مرجع خواسته شد. --}}
                <div class="pbc-section-bar"><span>طرح منو</span> <i class="fa-solid fa-pen-nib"></i></div>
                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="topbar-menu-list"><i class="fa-solid fa-list"></i><span>لیست منوها</span></div>
                    <div class="pbc-tile" data-gse-open="topbar-menu-container"><i class="fa-regular fa-square"></i><span>کانتینر</span></div>
                    <div class="pbc-tile" data-gse-open="topbar-menu-shape"><i class="fa-solid fa-shapes"></i><span>شکل</span></div>
                    <div class="pbc-tile" data-gse-open="topbar-menu-items"><i class="fa-solid fa-bars"></i><span>منوها</span></div>
                    <div class="pbc-tile" data-gse-open="topbar-menu-icons"><i class="fa-regular fa-image"></i><span>آیکون‌ها</span></div>
                    <div class="pbc-tile" data-gse-open="topbar-menu-subtitle"><i class="fa-solid fa-heading"></i><span>زیرنویس</span></div>
                    <div class="pbc-tile" data-gse-open="topbar-menu-inner-items"><i class="fa-solid fa-list-ul"></i><span>منوهای داخلی</span></div>
                    <div class="pbc-tile" data-gse-open="topbar-menu-dropdown"><i class="fa-solid fa-caret-down"></i><span>آبشاری</span></div>
                    <div class="pbc-tile" data-gse-open="topbar-menu-divider"><i class="fa-solid fa-grip-lines-vertical"></i><span>جداکننده منو</span></div>
                    <div class="pbc-tile" data-gse-open="topbar-menu-indicator"><i class="fa-solid fa-location-dot"></i><span>شاخص</span></div>
                    <div class="pbc-tile" data-gse-open="topbar-menu-inner-indicator"><i class="fa-solid fa-location-dot"></i><span>شاخص داخلی</span></div>
                    <div class="pbc-tile" data-gse-open="topbar-menu-level3"><i class="fa-solid fa-layer-group"></i><span>سطح سوم</span></div>
                    <div class="pbc-tile" data-gse-open="topbar-menu-megamenu"><i class="fa-solid fa-table-cells-large"></i><span>مگامنو</span></div>
                    <div class="pbc-tile" data-gse-open="topbar-menu-title"><i class="fa-solid fa-heading"></i><span>عنوان</span></div>
                </div>
            </div>

            <div class="pbc-page" data-page="header-main">
                <div class="pbc-crumb" data-goto="header"><i class="ti ti-arrow-big-right-lines"></i><span>سربرگ - اصلی</span></div>

                <div class="pbc-section-bar"><span>عناصر</span> <i class="fa-solid fa-table-cells"></i></div>

                <div class="pbc-field">
                    <div id="pbcHeaderMainLeftList"></div>
                    <button type="button" class="pbc-btn-add" id="pbcHeaderMainLeftAddBtn"><i class="fa-solid fa-plus"></i> افزودن المان به سمت چپ</button>
                </div>

                <div class="pbc-field">
                    <div id="pbcHeaderMainCenterList"></div>
                    <button type="button" class="pbc-btn-add" id="pbcHeaderMainCenterAddBtn"><i class="fa-solid fa-plus"></i> افزودن المان به ناحیه وسط</button>
                </div>

                <div class="pbc-field">
                    <div id="pbcHeaderMainRightList"></div>
                    <button type="button" class="pbc-btn-add" id="pbcHeaderMainRightAddBtn"><i class="fa-solid fa-plus"></i> افزودن المان به سمت راست</button>
                </div>

                {{-- ⚠️ فقط «کانتینر» دستور صریح داره (بدون تب شناور)؛ چهار
                     کاشی دیگه بدون اطلاعات مرجع، پیش‌فرض «بدون هاور»
                     گرفتن — در پایان این کار از کاربر عکس مرجع خواسته شد. --}}
                <div class="pbc-section-bar"><span>طرح‌های سطر</span> <i class="fa-solid fa-pen-nib"></i></div>
                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="main-row-inner-row"><i class="fa-solid fa-table-columns"></i><span>ردیف داخلی</span></div>
                    <div class="pbc-tile" data-gse-open="main-row-container"><i class="fa-regular fa-square"></i><span>کانتینر</span></div>
                    <div class="pbc-tile" data-gse-open="main-row-center"><i class="fa-solid fa-align-center"></i><span>وسط چین</span></div>
                    <div class="pbc-tile" data-gse-open="main-row-left"><i class="fa-solid fa-align-left"></i><span>چپ</span></div>
                    <div class="pbc-tile" data-gse-open="main-row-right"><i class="fa-solid fa-align-right"></i><span>راست</span></div>
                </div>

                {{-- ⚠️ فقط «منوها»/«زیرنویس»/«آیکون‌ها»/«منوهای داخلی» دستور
                     صریح «با تب شناور» دارن؛ «شاخص»/«جداکننده منو»/«شاخص
                     داخلی» بدون اطلاعات مرجع، پیش‌فرض «بدون هاور» گرفتن —
                     در پایان این کار از کاربر عکس مرجع خواسته شد. --}}
                <div class="pbc-section-bar"><span>طرح منو</span> <i class="fa-solid fa-pen-nib"></i></div>
                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="main-menu-list"><i class="fa-solid fa-list"></i><span>لیست منوها</span></div>
                    <div class="pbc-tile" data-gse-open="main-menu-container"><i class="fa-regular fa-square"></i><span>کانتینر</span></div>
                    <div class="pbc-tile" data-gse-open="main-menu-shape"><i class="fa-solid fa-shapes"></i><span>شکل</span></div>
                    <div class="pbc-tile" data-gse-open="main-menu-items"><i class="fa-solid fa-bars"></i><span>منوها</span></div>
                    <div class="pbc-tile" data-gse-open="main-menu-icons"><i class="fa-regular fa-image"></i><span>آیکون‌ها</span></div>
                    <div class="pbc-tile" data-gse-open="main-menu-subtitle"><i class="fa-solid fa-heading"></i><span>زیرنویس</span></div>
                    <div class="pbc-tile" data-gse-open="main-menu-inner-items"><i class="fa-solid fa-list-ul"></i><span>منوهای داخلی</span></div>
                    <div class="pbc-tile" data-gse-open="main-menu-dropdown"><i class="fa-solid fa-caret-down"></i><span>آبشاری</span></div>
                    <div class="pbc-tile" data-gse-open="main-menu-divider"><i class="fa-solid fa-grip-lines-vertical"></i><span>جداکننده منو</span></div>
                    <div class="pbc-tile" data-gse-open="main-menu-indicator"><i class="fa-solid fa-location-dot"></i><span>شاخص</span></div>
                    <div class="pbc-tile" data-gse-open="main-menu-inner-indicator"><i class="fa-solid fa-location-dot"></i><span>شاخص داخلی</span></div>
                    <div class="pbc-tile" data-gse-open="main-menu-level3"><i class="fa-solid fa-layer-group"></i><span>سطح سوم</span></div>
                    <div class="pbc-tile" data-gse-open="main-menu-megamenu"><i class="fa-solid fa-table-cells-large"></i><span>مگامنو</span></div>
                    <div class="pbc-tile" data-gse-open="main-menu-title"><i class="fa-solid fa-heading"></i><span>عنوان</span></div>
                </div>
            </div>

            <div class="pbc-page" data-page="header-bottom">
                <div class="pbc-crumb" data-goto="header"><i class="ti ti-arrow-big-right-lines"></i><span>سربرگ - نوار پائین</span></div>

                <div class="pbc-section-bar"><span>عناصر</span> <i class="fa-solid fa-table-cells"></i></div>

                <div class="pbc-field">
                    <div id="pbcHeaderBottomLeftList"></div>
                    <button type="button" class="pbc-btn-add" id="pbcHeaderBottomLeftAddBtn"><i class="fa-solid fa-plus"></i> افزودن المان به سمت چپ</button>
                </div>

                <div class="pbc-field">
                    <div id="pbcHeaderBottomCenterList"></div>
                    <button type="button" class="pbc-btn-add" id="pbcHeaderBottomCenterAddBtn"><i class="fa-solid fa-plus"></i> افزودن المان به ناحیه وسط</button>
                </div>

                <div class="pbc-field">
                    <div id="pbcHeaderBottomRightList"></div>
                    <button type="button" class="pbc-btn-add" id="pbcHeaderBottomRightAddBtn"><i class="fa-solid fa-plus"></i> افزودن المان به سمت راست</button>
                </div>

                {{-- ⚠️ فقط «کانتینر» دستور صریح داره (بدون تب شناور)؛ چهار
                     کاشی دیگه بدون اطلاعات مرجع، پیش‌فرض «بدون هاور»
                     گرفتن — در پایان این کار از کاربر عکس مرجع خواسته شد. --}}
                <div class="pbc-section-bar"><span>طرح‌های سطر</span> <i class="fa-solid fa-pen-nib"></i></div>
                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="bottombar-row-inner-row"><i class="fa-solid fa-table-columns"></i><span>ردیف داخلی</span></div>
                    <div class="pbc-tile" data-gse-open="bottombar-row-container"><i class="fa-regular fa-square"></i><span>کانتینر</span></div>
                    <div class="pbc-tile" data-gse-open="bottombar-row-center"><i class="fa-solid fa-align-center"></i><span>وسط چین</span></div>
                    <div class="pbc-tile" data-gse-open="bottombar-row-left"><i class="fa-solid fa-align-left"></i><span>چپ</span></div>
                    <div class="pbc-tile" data-gse-open="bottombar-row-right"><i class="fa-solid fa-align-right"></i><span>راست</span></div>
                </div>

                {{-- ⚠️ فقط «منوها»/«زیرنویس»/«آیکون‌ها»/«منوهای داخلی» دستور
                     صریح «با تب شناور» دارن؛ «شاخص»/«جداکننده منو»/«شاخص
                     داخلی» بدون اطلاعات مرجع، پیش‌فرض «بدون هاور» گرفتن —
                     در پایان این کار از کاربر عکس مرجع خواسته شد. --}}
                <div class="pbc-section-bar"><span>طرح منو</span> <i class="fa-solid fa-pen-nib"></i></div>
                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="bottombar-menu-list"><i class="fa-solid fa-list"></i><span>لیست منوها</span></div>
                    <div class="pbc-tile" data-gse-open="bottombar-menu-container"><i class="fa-regular fa-square"></i><span>کانتینر</span></div>
                    <div class="pbc-tile" data-gse-open="bottombar-menu-shape"><i class="fa-solid fa-shapes"></i><span>شکل</span></div>
                    <div class="pbc-tile" data-gse-open="bottombar-menu-items"><i class="fa-solid fa-bars"></i><span>منوها</span></div>
                    <div class="pbc-tile" data-gse-open="bottombar-menu-icons"><i class="fa-regular fa-image"></i><span>آیکون‌ها</span></div>
                    <div class="pbc-tile" data-gse-open="bottombar-menu-subtitle"><i class="fa-solid fa-heading"></i><span>زیرنویس</span></div>
                    <div class="pbc-tile" data-gse-open="bottombar-menu-inner-items"><i class="fa-solid fa-list-ul"></i><span>منوهای داخلی</span></div>
                    <div class="pbc-tile" data-gse-open="bottombar-menu-dropdown"><i class="fa-solid fa-caret-down"></i><span>آبشاری</span></div>
                    <div class="pbc-tile" data-gse-open="bottombar-menu-divider"><i class="fa-solid fa-grip-lines-vertical"></i><span>جداکننده منو</span></div>
                    <div class="pbc-tile" data-gse-open="bottombar-menu-indicator"><i class="fa-solid fa-location-dot"></i><span>شاخص</span></div>
                    <div class="pbc-tile" data-gse-open="bottombar-menu-inner-indicator"><i class="fa-solid fa-location-dot"></i><span>شاخص داخلی</span></div>
                    <div class="pbc-tile" data-gse-open="bottombar-menu-level3"><i class="fa-solid fa-layer-group"></i><span>سطح سوم</span></div>
                    <div class="pbc-tile" data-gse-open="bottombar-menu-megamenu"><i class="fa-solid fa-table-cells-large"></i><span>مگامنو</span></div>
                    <div class="pbc-tile" data-gse-open="bottombar-menu-title"><i class="fa-solid fa-heading"></i><span>عنوان</span></div>
                </div>
            </div>
            <div class="pbc-page" data-page="footer-top">
                <div class="pbc-crumb" data-goto="footer"><i class="ti ti-arrow-big-right-lines"></i><span>پاورقی - نوار بالا</span></div>

                <div class="pbc-section-bar"><span>عناصر</span> <i class="fa-solid fa-table-cells"></i></div>

                <div class="pbc-field">
                    <div id="pbcFooterTopLeftList"></div>
                    <button type="button" class="pbc-btn-add" id="pbcFooterTopLeftAddBtn"><i class="fa-solid fa-plus"></i> افزودن المان به سمت چپ</button>
                </div>

                <div class="pbc-field">
                    <div id="pbcFooterTopCenterList"></div>
                    <button type="button" class="pbc-btn-add" id="pbcFooterTopCenterAddBtn"><i class="fa-solid fa-plus"></i> افزودن المان به ناحیه وسط</button>
                </div>

                <div class="pbc-field">
                    <div id="pbcFooterTopRightList"></div>
                    <button type="button" class="pbc-btn-add" id="pbcFooterTopRightAddBtn"><i class="fa-solid fa-plus"></i> افزودن المان به سمت راست</button>
                </div>

                {{-- ⚠️ فقط «کانتینر» دستور صریح داره (بدون تب شناور)؛ چهار
                     کاشی دیگه بدون اطلاعات مرجع، پیش‌فرض «بدون هاور»
                     گرفتن — در پایان این کار از کاربر عکس مرجع خواسته شد. --}}
                <div class="pbc-section-bar"><span>طرح‌های سطر</span> <i class="fa-solid fa-pen-nib"></i></div>
                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="foottop-row-inner-row"><i class="fa-solid fa-table-columns"></i><span>ردیف داخلی</span></div>
                    <div class="pbc-tile" data-gse-open="foottop-row-container"><i class="fa-regular fa-square"></i><span>کانتینر</span></div>
                    <div class="pbc-tile" data-gse-open="foottop-row-center"><i class="fa-solid fa-align-center"></i><span>وسط چین</span></div>
                    <div class="pbc-tile" data-gse-open="foottop-row-left"><i class="fa-solid fa-align-left"></i><span>چپ</span></div>
                    <div class="pbc-tile" data-gse-open="foottop-row-right"><i class="fa-solid fa-align-right"></i><span>راست</span></div>
                </div>

                {{-- ⚠️ فقط «منوها»/«زیرنویس»/«آیکون‌ها»/«منوهای داخلی» دستور
                     صریح «با تب شناور» دارن؛ «شاخص»/«جداکننده منو»/«شاخص
                     داخلی» بدون اطلاعات مرجع، پیش‌فرض «بدون هاور» گرفتن —
                     در پایان این کار از کاربر عکس مرجع خواسته شد. --}}
                <div class="pbc-section-bar"><span>طرح منو</span> <i class="fa-solid fa-pen-nib"></i></div>
                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="foottop-menu-list"><i class="fa-solid fa-list"></i><span>لیست منوها</span></div>
                    <div class="pbc-tile" data-gse-open="foottop-menu-container"><i class="fa-regular fa-square"></i><span>کانتینر</span></div>
                    <div class="pbc-tile" data-gse-open="foottop-menu-shape"><i class="fa-solid fa-shapes"></i><span>شکل</span></div>
                    <div class="pbc-tile" data-gse-open="foottop-menu-items"><i class="fa-solid fa-bars"></i><span>منوها</span></div>
                    <div class="pbc-tile" data-gse-open="foottop-menu-icons"><i class="fa-regular fa-image"></i><span>آیکون‌ها</span></div>
                    <div class="pbc-tile" data-gse-open="foottop-menu-subtitle"><i class="fa-solid fa-heading"></i><span>زیرنویس</span></div>
                    <div class="pbc-tile" data-gse-open="foottop-menu-inner-items"><i class="fa-solid fa-list-ul"></i><span>منوهای داخلی</span></div>
                    <div class="pbc-tile" data-gse-open="foottop-menu-dropdown"><i class="fa-solid fa-caret-down"></i><span>آبشاری</span></div>
                    <div class="pbc-tile" data-gse-open="foottop-menu-divider"><i class="fa-solid fa-grip-lines-vertical"></i><span>جداکننده منو</span></div>
                    <div class="pbc-tile" data-gse-open="foottop-menu-indicator"><i class="fa-solid fa-location-dot"></i><span>شاخص</span></div>
                    <div class="pbc-tile" data-gse-open="foottop-menu-inner-indicator"><i class="fa-solid fa-location-dot"></i><span>شاخص داخلی</span></div>
                    <div class="pbc-tile" data-gse-open="foottop-menu-level3"><i class="fa-solid fa-layer-group"></i><span>سطح سوم</span></div>
                    <div class="pbc-tile" data-gse-open="foottop-menu-megamenu"><i class="fa-solid fa-table-cells-large"></i><span>مگامنو</span></div>
                    <div class="pbc-tile" data-gse-open="foottop-menu-title"><i class="fa-solid fa-heading"></i><span>عنوان</span></div>
                </div>
            </div>
            <div class="pbc-page" data-page="footer-bottom">
                <div class="pbc-crumb" data-goto="footer"><i class="ti ti-arrow-big-right-lines"></i><span>پاورقی - نوار پائین</span></div>

                <div class="pbc-section-bar"><span>عناصر</span> <i class="fa-solid fa-table-cells"></i></div>

                <div class="pbc-field">
                    <div id="pbcFooterBottomLeftList"></div>
                    <button type="button" class="pbc-btn-add" id="pbcFooterBottomLeftAddBtn"><i class="fa-solid fa-plus"></i> افزودن المان به سمت چپ</button>
                </div>

                <div class="pbc-field">
                    <div id="pbcFooterBottomCenterList"></div>
                    <button type="button" class="pbc-btn-add" id="pbcFooterBottomCenterAddBtn"><i class="fa-solid fa-plus"></i> افزودن المان به ناحیه وسط</button>
                </div>

                <div class="pbc-field">
                    <div id="pbcFooterBottomRightList"></div>
                    <button type="button" class="pbc-btn-add" id="pbcFooterBottomRightAddBtn"><i class="fa-solid fa-plus"></i> افزودن المان به سمت راست</button>
                </div>

                {{-- ⚠️ فقط «کانتینر» دستور صریح داره (بدون تب شناور)؛ چهار
                     کاشی دیگه بدون اطلاعات مرجع، پیش‌فرض «بدون هاور»
                     گرفتن — در پایان این کار از کاربر عکس مرجع خواسته شد. --}}
                <div class="pbc-section-bar"><span>طرح‌های سطر</span> <i class="fa-solid fa-pen-nib"></i></div>
                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="footbtm-row-inner-row"><i class="fa-solid fa-table-columns"></i><span>ردیف داخلی</span></div>
                    <div class="pbc-tile" data-gse-open="footbtm-row-container"><i class="fa-regular fa-square"></i><span>کانتینر</span></div>
                    <div class="pbc-tile" data-gse-open="footbtm-row-center"><i class="fa-solid fa-align-center"></i><span>وسط چین</span></div>
                    <div class="pbc-tile" data-gse-open="footbtm-row-left"><i class="fa-solid fa-align-left"></i><span>چپ</span></div>
                    <div class="pbc-tile" data-gse-open="footbtm-row-right"><i class="fa-solid fa-align-right"></i><span>راست</span></div>
                </div>

                {{-- ⚠️ فقط «منوها»/«زیرنویس»/«آیکون‌ها»/«منوهای داخلی» دستور
                     صریح «با تب شناور» دارن؛ «شاخص»/«جداکننده منو»/«شاخص
                     داخلی» بدون اطلاعات مرجع، پیش‌فرض «بدون هاور» گرفتن —
                     در پایان این کار از کاربر عکس مرجع خواسته شد. --}}
                <div class="pbc-section-bar"><span>طرح منو</span> <i class="fa-solid fa-pen-nib"></i></div>
                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="footbtm-menu-list"><i class="fa-solid fa-list"></i><span>لیست منوها</span></div>
                    <div class="pbc-tile" data-gse-open="footbtm-menu-container"><i class="fa-regular fa-square"></i><span>کانتینر</span></div>
                    <div class="pbc-tile" data-gse-open="footbtm-menu-shape"><i class="fa-solid fa-shapes"></i><span>شکل</span></div>
                    <div class="pbc-tile" data-gse-open="footbtm-menu-items"><i class="fa-solid fa-bars"></i><span>منوها</span></div>
                    <div class="pbc-tile" data-gse-open="footbtm-menu-icons"><i class="fa-regular fa-image"></i><span>آیکون‌ها</span></div>
                    <div class="pbc-tile" data-gse-open="footbtm-menu-subtitle"><i class="fa-solid fa-heading"></i><span>زیرنویس</span></div>
                    <div class="pbc-tile" data-gse-open="footbtm-menu-inner-items"><i class="fa-solid fa-list-ul"></i><span>منوهای داخلی</span></div>
                    <div class="pbc-tile" data-gse-open="footbtm-menu-dropdown"><i class="fa-solid fa-caret-down"></i><span>آبشاری</span></div>
                    <div class="pbc-tile" data-gse-open="footbtm-menu-divider"><i class="fa-solid fa-grip-lines-vertical"></i><span>جداکننده منو</span></div>
                    <div class="pbc-tile" data-gse-open="footbtm-menu-indicator"><i class="fa-solid fa-location-dot"></i><span>شاخص</span></div>
                    <div class="pbc-tile" data-gse-open="footbtm-menu-inner-indicator"><i class="fa-solid fa-location-dot"></i><span>شاخص داخلی</span></div>
                    <div class="pbc-tile" data-gse-open="footbtm-menu-level3"><i class="fa-solid fa-layer-group"></i><span>سطح سوم</span></div>
                    <div class="pbc-tile" data-gse-open="footbtm-menu-megamenu"><i class="fa-solid fa-table-cells-large"></i><span>مگامنو</span></div>
                    <div class="pbc-tile" data-gse-open="footbtm-menu-title"><i class="fa-solid fa-heading"></i><span>عنوان</span></div>
                </div>
            </div>

            {{-- ═══ سطح ۳ — پاورقی ‹ ابزارک‌ها (Capture264/105) ═══
                 «ستون‌ها»: ۲۰ الگوی چیدمان کسری (از عکس ۱۰۵) + پیش‌فرض
                 «~ انتخاب ~»؛ ۷ کاشی GSE (فقط «لینک» با هاور)؛ «ذرات»
                 عیناً پورت‌شده از همون بخش «عنوان و راهنمای مسیر». --}}
            @php
                $bcFooterWidgetsColumnsOptions = [
                    '' => '~ انتخاب ~',
                    'full' => '۱/۱',
                    'half-half' => '۱/۲ ۱/۲',
                    'two-third-third' => '۲/۳ ۱/۳',
                    'third-two-third' => '۱/۳ ۲/۳',
                    'three-quarter-quarter' => '۳/۴ ۱/۴',
                    'quarter-three-quarter' => '۱/۴ ۳/۴',
                    'third-third-third' => '۱/۳ ۱/۳ ۱/۳',
                    'quarter-half-quarter' => '۱/۴ ۲/۴ ۱/۴',
                    'half-quarter-quarter' => '۲/۴ ۱/۴ ۱/۴',
                    'quarter-quarter-half' => '۱/۴ ۱/۴ ۲/۴',
                    'four6-one6-one6' => '۴/۶ ۱/۶ ۱/۶',
                    'one6-four6-one6' => '۱/۶ ۴/۶ ۱/۶',
                    'one6-one6-four6' => '۱/۶ ۱/۶ ۴/۶',
                    'quarter-x4' => '۱/۴ ۱/۴ ۱/۴ ۱/۴',
                    'fifth-x5' => '۱/۵ ۱/۵ ۱/۵ ۱/۵ ۱/۵',
                    'one6-one6-one6-three6' => '۱/۶ ۱/۶ ۱/۶ ۳/۶',
                    'three6-one6-one6-one6' => '۳/۶ ۱/۶ ۱/۶ ۱/۶',
                    'two6-one6-one6-one6-one6' => '۲/۶ ۱/۶ ۱/۶ ۱/۶ ۱/۶',
                    'one6-one6-one6-one6-two6' => '۱/۶ ۱/۶ ۱/۶ ۱/۶ ۲/۶',
                    'sixth-x6' => '۱/۶ ۱/۶ ۱/۶ ۱/۶ ۱/۶ ۱/۶',
                ];
            @endphp
            <div class="pbc-page" data-page="footer-widgets">
                <div class="pbc-crumb" data-goto="footer"><i class="ti ti-arrow-big-right-lines"></i><span>پاورقی - ابزارک‌ها</span></div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>ستون‌ها</span>
                        <select class="pbc-select" id="pbcFooterWidgetsColumns">
                            @foreach ($bcFooterWidgetsColumnsOptions as $fwVal => $fwLabel)
                                <option value="{{ $fwVal }}" {{ $settings['footer_widgets_columns'] === $fwVal ? 'selected' : '' }}>{{ $fwLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="footer-widgets-container"><i class="fa-regular fa-square"></i><span>کانتینر</span></div>
                    <div class="pbc-tile" data-gse-open="footer-widgets-inner-row"><i class="fa-solid fa-grip-lines"></i><span>ردیف داخلی</span></div>
                    <div class="pbc-tile" data-gse-open="footer-widgets-widgets"><i class="fa-solid fa-table-cells"></i><span>ابزارک‌ها</span></div>
                    <div class="pbc-tile" data-gse-open="footer-widgets-titles"><i class="fa-solid fa-heading"></i><span>عنوان‌ها</span></div>
                    <div class="pbc-tile" data-gse-open="footer-widgets-heading-shape-1"><i class="fa-solid fa-shapes"></i><span>شکل عنوان ۱</span></div>
                    <div class="pbc-tile" data-gse-open="footer-widgets-heading-shape-2"><i class="fa-solid fa-shapes"></i><span>شکل عنوان ۲</span></div>
                    <div class="pbc-tile" data-gse-open="footer-widgets-links"><i class="fa-solid fa-link"></i><span>لینک‌ها</span></div>
                </div>

                <div class="pbc-section-bar"><span>ذرات</span> <i class="fa-solid fa-snowflake"></i></div>
                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>ذرات؟</span>
                        <button type="button" class="pbc-toggle-pill {{ $settings['footer_widgets_particles_enabled'] ? 'is-active' : '' }}" id="pbcFooterWidgetsParticlesEnabled">{{ $settings['footer_widgets_particles_enabled'] ? 'فعال' : 'غیرفعال' }}</button>
                    </div>
                </div>
                <div id="pbcFooterWidgetsParticlesBody" style="{{ $settings['footer_widgets_particles_enabled'] ? '' : 'display:none' }}">
                    <div class="pbc-field">
                        <div class="pbc-field-label">
                            <span>رنگ ذرات</span>
                            <button type="button" class="pbc-color-swatch-optional" id="pbcFooterWidgetsParticlesColorSwatch"></button>
                        </div>
                    </div>
                    <div class="pbc-field">
                        <div class="pbc-field-label">
                            <span>شکل ذرات</span>
                            <select class="pbc-select" id="pbcFooterWidgetsParticlesShape">
                                @foreach (['circle'=>'دایره','square'=>'مربع','triangle'=>'مثلث','star'=>'ستاره','polygon'=>'چندضلعی','line'=>'خط'] as $shVal => $shLabel)
                                    <option value="{{ $shVal }}" {{ ($settings['footer_widgets_particles_shape'] ?? 'circle') === $shVal ? 'selected' : '' }}>{{ $shLabel }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="pbc-field">
                        <div class="pbc-field-label">
                            <span>اندازه ذرات (px)</span>
                            <div style="display:flex;gap:6px;flex:0 0 140px">
                                <input type="number" class="pbc-color-hex" min="1" max="50" step="1" placeholder="حداقل" id="pbcFooterWidgetsParticlesSizeMin" value="{{ $settings['footer_widgets_particles_size_min'] ?? 2 }}">
                                <input type="number" class="pbc-color-hex" min="1" max="50" step="1" placeholder="حداکثر" id="pbcFooterWidgetsParticlesSizeMax" value="{{ $settings['footer_widgets_particles_size_max'] ?? 5 }}">
                            </div>
                        </div>
                    </div>
                    <div class="pbc-field">
                        <div style="display:flex;align-items:center;justify-content:space-between">
                            <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">تراکم</label>
                            <input type="number" class="pb-input" style="width:64px" min="20" max="200" step="1" id="pbcFooterWidgetsParticlesDensityNum" value="{{ $settings['footer_widgets_particles_density'] ?? 80 }}">
                        </div>
                        <input type="range" style="width:100%;margin-top:8px" min="20" max="200" step="1" id="pbcFooterWidgetsParticlesDensityRange" value="{{ $settings['footer_widgets_particles_density'] ?? 80 }}">
                    </div>
                    <div class="pbc-field">
                        <div style="display:flex;align-items:center;justify-content:space-between">
                            <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">سرعت</label>
                            <input type="number" class="pb-input" style="width:64px" min="0.5" max="5" step="0.5" id="pbcFooterWidgetsParticlesSpeedNum" value="{{ $settings['footer_widgets_particles_speed'] ?? 1 }}">
                        </div>
                        <input type="range" style="width:100%;margin-top:8px" min="0.5" max="5" step="0.5" id="pbcFooterWidgetsParticlesSpeedRange" value="{{ $settings['footer_widgets_particles_speed'] ?? 1 }}">
                    </div>
                    <div class="pbc-field">
                        <div style="display:flex;align-items:center;justify-content:space-between">
                            <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">شفافیت</label>
                            <input type="number" class="pb-input" style="width:64px" min="0.1" max="1" step="0.05" id="pbcFooterWidgetsParticlesOpacityNum" value="{{ $settings['footer_widgets_particles_opacity'] ?? 1 }}">
                        </div>
                        <input type="range" style="width:100%;margin-top:8px" min="0.1" max="1" step="0.05" id="pbcFooterWidgetsParticlesOpacityRange" value="{{ $settings['footer_widgets_particles_opacity'] ?? 1 }}">
                    </div>
                </div>
            </div>

            {{-- ═══ سطح ۳ — پاورقی ‹ تنظیمات بیشتر (Capture265) ═══ --}}
            <div class="pbc-page" data-page="footer-extra">
                <div class="pbc-crumb" data-goto="footer"><i class="ti ti-arrow-big-right-lines"></i><span>پاورقی - تنظیمات بیشتر</span></div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>پاورقی ثابت</span>
                        <button type="button" class="pbc-toggle-pill {{ $settings['footer_extra_enabled'] ? 'is-active' : '' }}" id="pbcFooterExtraEnabled">{{ $settings['footer_extra_enabled'] ? 'فعال' : 'غیرفعال' }}</button>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>بازگشت به بالا</span>
                        <button type="button" class="pbc-social-icon-preview" id="pbcFooterExtraBackToTopIconPick" data-icon="{{ $settings['footer_extra_back_to_top_icon'] }}"><i class="{{ $settings['footer_extra_back_to_top_icon'] ?: 'fa-solid fa-chevron-up' }}"></i></button>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>تماس سریع</span>
                        <div style="display:flex;gap:6px">
                            <select class="pbc-select" id="pbcFooterExtraQuickContactSelect">{!! $renderPatternOptions($settings['footer_extra_quick_contact_select']) !!}</select>
                            <button type="button" class="pbc-social-icon-preview" style="text-decoration:none" title="ویرایش تماس سریع (فعلاً تزئینی)"><i class="fa-regular fa-pen-to-square"></i></button>
                        </div>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>لینک مستقیم</span>
                        <input type="text" class="pbc-color-hex" id="pbcFooterExtraDirectLink" dir="ltr" placeholder="#" value="{{ $settings['footer_extra_direct_link'] }}">
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>آیکون تماس</span>
                        <button type="button" class="pbc-social-icon-preview" id="pbcFooterExtraContactIconPick" data-icon="{{ $settings['footer_extra_contact_icon'] }}"><i class="{{ $settings['footer_extra_contact_icon'] ?: 'fa-brands fa-whatsapp' }}"></i></button>
                    </div>
                </div>

                <div class="pbc-section-bar"><span>طرح</span> <i class="fa-solid fa-swatchbook"></i></div>
                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="footer-extra-back-to-top"><i class="fa-solid fa-chevron-up"></i><span>بازگشت به بالا</span></div>
                    <div class="pbc-tile" data-gse-open="footer-extra-container"><i class="fa-regular fa-square"></i><span>پاورقی</span></div>
                    <div class="pbc-tile" data-gse-open="footer-extra-contact-icon"><i class="fa-brands fa-whatsapp"></i><span>آیکون تماس</span></div>
                    <div class="pbc-tile" data-gse-open="footer-extra-contact"><i class="fa-solid fa-phone"></i><span>تماس</span></div>
                </div>
            </div>

            {{-- ═══ سطح ۳ — سربرگ ‹ سربرگ (چسبان) (Capture245) ═══
                 یک صفحه‌ی کاملاً مستقل و جدا از سه Setting قدیمی‌تر
                 «سربرگ چسبان»ی داخل «الگوی دلخواه» بالا (`header_sticky_*`)
                 — عمداً کلید متفاوت (`sticky_page_*`) تا تداخل نکنن. --}}
            <div class="pbc-page" data-page="header-sticky">
                <div class="pbc-crumb" data-goto="header"><i class="ti ti-arrow-big-right-lines"></i><span>سربرگ - چسبان</span></div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>نوع</span>
                        <select class="pbc-select" id="pbcStickyPageType">
                            <option value="disabled" {{ $settings['sticky_page_type'] === 'disabled' ? 'selected' : '' }}>غیرفعال</option>
                            <option value="topbar-sticky" {{ $settings['sticky_page_type'] === 'topbar-sticky' ? 'selected' : '' }}>نوار بالا چسبان</option>
                            <option value="bottombar-sticky" {{ $settings['sticky_page_type'] === 'bottombar-sticky' ? 'selected' : '' }}>نوار پائین چسبان</option>
                            <option value="all-headers" {{ $settings['sticky_page_type'] === 'all-headers' ? 'selected' : '' }}>همه سربرگ‌ها</option>
                            <option value="topbar-plus-main" {{ $settings['sticky_page_type'] === 'topbar-plus-main' ? 'selected' : '' }}>نوار بالا سربرگ + سربرگ</option>
                            <option value="bottombar-plus-main" {{ $settings['sticky_page_type'] === 'bottombar-plus-main' ? 'selected' : '' }}>نوار پائین سربرگ + سربرگ</option>
                            <option value="topbar-plus-bottombar" {{ $settings['sticky_page_type'] === 'topbar-plus-bottombar' ? 'selected' : '' }}>نوار بالا سربرگ + نوار پائین سربرگ</option>
                            <option value="custom" {{ $settings['sticky_page_type'] === 'custom' ? 'selected' : '' }}>ساخت سربرگ چسبان دلخواه</option>
                        </select>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>چسبان هوشمند</span>
                        <button type="button" class="pbc-toggle-pill {{ $settings['sticky_page_smart_enabled'] ? 'is-active' : '' }}" id="pbcStickyPageSmartEnabled">{{ $settings['sticky_page_smart_enabled'] ? 'فعال' : 'غیرفعال' }}</button>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>موبایل چسبان</span>
                        <select class="pbc-select" id="pbcStickyPageMobileType">
                            <option value="" {{ $settings['sticky_page_mobile_type'] === '' ? 'selected' : '' }}>~ انتخاب ~</option>
                            <option value="sticky" {{ $settings['sticky_page_mobile_type'] === 'sticky' ? 'selected' : '' }}>چسبان</option>
                            <option value="smart-sticky" {{ $settings['sticky_page_mobile_type'] === 'smart-sticky' ? 'selected' : '' }}>چسبان هوشمند</option>
                        </select>
                    </div>
                </div>

                <div class="pbc-section-bar"><span>طرح</span> <i class="fa-solid fa-pen-nib"></i></div>
                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="sticky-inner-row"><i class="fa-solid fa-table-columns"></i><span>ردیف داخلی</span></div>
                    <div class="pbc-tile" data-gse-open="sticky-container"><i class="fa-regular fa-square"></i><span>کانتینر</span></div>
                </div>
                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="sticky-mobile-inner-row"><i class="fa-solid fa-mobile-screen"></i><span>ردیف داخلی موبایل</span></div>
                    <div class="pbc-tile" data-gse-open="sticky-mobile-container"><i class="fa-solid fa-mobile"></i><span>کانتینر موبایل</span></div>
                </div>
                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="sticky-menus"><i class="fa-solid fa-bars"></i><span>منوها</span></div>
                </div>
            </div>

            {{-- ═══ سطح ۳ — سربرگ ‹ سربرگ (موبایل) (Capture98) ═══
                 «قبل/بعد از سربرگ» عیناً `$renderPatternOptions` بالا رو
                 reuse می‌کنن؛ سه ناحیه‌ی «اجزای سربرگ موبایل» عیناً کپی
                 «نوار بالا» با zonePrefix مستقل `mobilehdr` (در JS). --}}
            <div class="pbc-page" data-page="header-mobile">
                <div class="pbc-crumb" data-goto="header"><i class="ti ti-arrow-big-right-lines"></i><span>سربرگ - موبایل</span></div>

                <div style="display:flex;gap:10px;margin-bottom:12px">
                    <div style="flex:1">
                        <div class="pbc-field-hint" style="margin:0 0 4px">قبل از سربرگ</div>
                        <select class="pbc-select" style="width:100%" id="pbcMobileHeaderBefore">{!! $renderPatternOptions($settings['mobile_header_before']) !!}</select>
                    </div>
                    <div style="flex:1">
                        <div class="pbc-field-hint" style="margin:0 0 4px">بعد از سربرگ</div>
                        <select class="pbc-select" style="width:100%" id="pbcMobileHeaderAfter">{!! $renderPatternOptions($settings['mobile_header_after']) !!}</select>
                    </div>
                </div>

                <div class="pbc-section-bar"><span>اجزای سربرگ موبایل</span> <i class="fa-solid fa-mobile-screen-button"></i></div>

                <div class="pbc-field">
                    <div id="pbcMobileHeaderLeftList"></div>
                    <button type="button" class="pbc-btn-add" id="pbcMobileHeaderLeftAddBtn"><i class="fa-solid fa-plus"></i> افزودن چپ</button>
                </div>

                <div class="pbc-field">
                    <div id="pbcMobileHeaderCenterList"></div>
                    <button type="button" class="pbc-btn-add" id="pbcMobileHeaderCenterAddBtn"><i class="fa-solid fa-plus"></i> افزودن وسط چین</button>
                </div>

                <div class="pbc-field">
                    <div id="pbcMobileHeaderRightList"></div>
                    <button type="button" class="pbc-btn-add" id="pbcMobileHeaderRightAddBtn"><i class="fa-solid fa-plus"></i> افزودن راست</button>
                </div>

                <div class="pbc-section-bar"><span>طرح های سطر</span> <i class="fa-solid fa-pen-nib"></i></div>
                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="mobilehdr-row-inner-row"><i class="fa-solid fa-table-columns"></i><span>ردیف داخلی</span></div>
                    <div class="pbc-tile" data-gse-open="mobilehdr-row-container"><i class="fa-regular fa-square"></i><span>کانتینر</span></div>
                </div>
                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="mobilehdr-row-left"><i class="fa-solid fa-align-left"></i><span>چپ‌چین</span></div>
                    <div class="pbc-tile" data-gse-open="mobilehdr-row-right"><i class="fa-solid fa-align-right"></i><span>راست‌چین</span></div>
                </div>
                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="mobilehdr-row-center"><i class="fa-solid fa-align-center"></i><span>وسط‌چین</span></div>
                </div>

                <div class="pbc-section-bar"><span>طرح منو</span> <i class="fa-solid fa-pen-nib"></i></div>
                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="mobilehdr-menu-list"><i class="fa-solid fa-list"></i><span>لیست منوها</span></div>
                    <div class="pbc-tile" data-gse-open="mobilehdr-menu-container"><i class="fa-regular fa-square"></i><span>کانتینر</span></div>
                    <div class="pbc-tile" data-gse-open="mobilehdr-menu-shape"><i class="fa-solid fa-shapes"></i><span>شکل</span></div>
                    <div class="pbc-tile" data-gse-open="mobilehdr-menu-items"><i class="fa-solid fa-bars"></i><span>منوها</span></div>
                    <div class="pbc-tile" data-gse-open="mobilehdr-menu-icons"><i class="fa-regular fa-image"></i><span>آیکون‌ها</span></div>
                    <div class="pbc-tile" data-gse-open="mobilehdr-menu-subtitle"><i class="fa-solid fa-heading"></i><span>زیرنویس</span></div>
                    <div class="pbc-tile" data-gse-open="mobilehdr-menu-inner-items"><i class="fa-solid fa-list-ul"></i><span>منوهای داخلی</span></div>
                    <div class="pbc-tile" data-gse-open="mobilehdr-menu-dropdown"><i class="fa-solid fa-caret-down"></i><span>آبشاری</span></div>
                    <div class="pbc-tile" data-gse-open="mobilehdr-menu-divider"><i class="fa-solid fa-grip-lines-vertical"></i><span>جداکننده منو</span></div>
                    <div class="pbc-tile" data-gse-open="mobilehdr-menu-indicator"><i class="fa-solid fa-location-dot"></i><span>شاخص</span></div>
                    <div class="pbc-tile" data-gse-open="mobilehdr-menu-inner-indicator"><i class="fa-solid fa-location-dot"></i><span>شاخص داخلی</span></div>
                    <div class="pbc-tile" data-gse-open="mobilehdr-menu-level3"><i class="fa-solid fa-layer-group"></i><span>سطح سوم</span></div>
                    <div class="pbc-tile" data-gse-open="mobilehdr-menu-megamenu"><i class="fa-solid fa-table-cells-large"></i><span>مگامنو</span></div>
                    <div class="pbc-tile" data-gse-open="mobilehdr-menu-title"><i class="fa-solid fa-heading"></i><span>عنوان</span></div>
                </div>

                <div class="pbc-section-bar"><span>منوی کشویی Offcanvas بالایی</span> <i class="fa-solid fa-window-restore"></i></div>
                <div style="display:flex;gap:10px;margin-bottom:12px">
                    <div style="flex:1">
                        <div class="pbc-field-hint" style="margin:0 0 4px">فرم جستجو</div>
                        <button type="button" class="pbc-toggle-pill {{ $settings['mobile_above_search_form_enabled'] ? 'is-active' : '' }}" style="width:100%" id="pbcMobileAboveSearchFormEnabled">{{ $settings['mobile_above_search_form_enabled'] ? 'فعال' : 'غیرفعال' }}</button>
                    </div>
                    <div style="flex:1">
                        <div class="pbc-field-hint" style="margin:0 0 4px">حساب کاربری</div>
                        <button type="button" class="pbc-toggle-pill {{ $settings['mobile_above_account_enabled'] ? 'is-active' : '' }}" style="width:100%" id="pbcMobileAboveAccountEnabled">{{ $settings['mobile_above_account_enabled'] ? 'فعال' : 'غیرفعال' }}</button>
                    </div>
                </div>
                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="mobile-above-container"><i class="fa-regular fa-square"></i><span>کانتینر</span></div>
                    <div class="pbc-tile" data-gse-open="mobile-above-account-icon"><i class="fa-regular fa-user"></i><span>تصویر یا آیکون حساب کاربری</span></div>
                </div>
                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="mobile-above-search-input"><i class="fa-regular fa-square"></i><span>ورودی جستجو</span></div>
                    <div class="pbc-tile" data-gse-open="mobile-above-search-icon"><i class="fa-solid fa-magnifying-glass"></i><span>آیکون جستجو</span></div>
                </div>

                <div class="pbc-section-bar"><span>منوی کشویی Offcanvas زیرین</span> <i class="fa-solid fa-window-restore"></i></div>
                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>شبکه‌های اجتماعی</span>
                        <button type="button" class="pbc-toggle-pill {{ $settings['mobile_below_social_enabled'] ? 'is-active' : '' }}" id="pbcMobileBelowSocialEnabled">{{ $settings['mobile_below_social_enabled'] ? 'فعال' : 'غیرفعال' }}</button>
                    </div>
                </div>
                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>حالت رنگ</span>
                        <select class="pbc-select" id="pbcMobileBelowColorMode">
                            <option value="default" {{ $settings['mobile_below_color_mode'] === 'default' ? 'selected' : '' }}>پیش‌فرض</option>
                            <option value="disabled" {{ $settings['mobile_below_color_mode'] === 'disabled' ? 'selected' : '' }}>غیرفعال</option>
                            <option value="primary" {{ $settings['mobile_below_color_mode'] === 'primary' ? 'selected' : '' }}>رنگ اصلی</option>
                            <option value="primary-bg" {{ $settings['mobile_below_color_mode'] === 'primary-bg' ? 'selected' : '' }}>رنگ اصلی پس‌زمینه</option>
                            <option value="primary-hover" {{ $settings['mobile_below_color_mode'] === 'primary-hover' ? 'selected' : '' }}>رنگ‌های اصلی در هاور</option>
                            <option value="primary-bg-hover" {{ $settings['mobile_below_color_mode'] === 'primary-bg-hover' ? 'selected' : '' }}>رنگ‌های اصلی پس‌زمینه در هاور</option>
                        </select>
                    </div>
                </div>
                <div class="pbc-field">
                    <div class="pbc-field-label" style="margin-bottom:6px"><span>متن دلخواه</span></div>
                    <div class="pbc-textarea-card">
                        <textarea class="pbc-input" rows="3" style="resize:vertical" id="pbcMobileBelowCustomText">{{ $settings['mobile_below_custom_text'] }}</textarea>
                    </div>
                </div>
                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="mobile-below-container"><i class="fa-regular fa-square"></i><span>کانتینر</span></div>
                    <div class="pbc-tile" data-gse-open="mobile-below-text-style"><i class="fa-solid fa-font"></i><span>طرح متن</span></div>
                </div>
                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="mobile-below-social"><i class="fa-solid fa-share-nodes"></i><span>شبکه‌های اجتماعی</span></div>
                    <div class="pbc-tile" data-gse-open="mobile-below-icons"><i class="fa-regular fa-image"></i><span>آیکون‌ها</span></div>
                </div>
            </div>

            {{-- ═══ سطح ۳ — سربرگ ‹ سربرگ (تنظیمات بیشتر) (Capture99) ═══
                 «پیشخوان اضافی سربرگ»/«بنر بالا» عیناً `$renderPatternOptions`
                 بالا رو reuse می‌کنن. --}}
            <div class="pbc-page" data-page="header-extra">
                <div class="pbc-crumb" data-goto="header"><i class="ti ti-arrow-big-right-lines"></i><span>سربرگ - تنظیمات بیشتر</span></div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>کانتینر سربرگ</span>
                        <button type="button" class="pbc-social-icon-preview" data-gse-open="header-extra-container" title="کانتینر سربرگ"><i class="fa-regular fa-square"></i></button>
                    </div>
                </div>

                <div class="pbc-section-bar"><span>افکت‌های شناور منو</span> <i class="fa-solid fa-wand-magic-sparkles"></i></div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>پوشش پس‌زمینه برای منوی کشویی</span>
                        <button type="button" class="pbc-toggle-pill {{ $settings['menu_hover_bg_overlay_enabled'] ? 'is-active' : '' }}" id="pbcMenuHoverBgOverlayEnabled">{{ $settings['menu_hover_bg_overlay_enabled'] ? 'فعال' : 'غیرفعال' }}</button>
                    </div>
                </div>
                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>شفافیت منوها هنگام هاور</span>
                        <button type="button" class="pbc-toggle-pill {{ $settings['menu_hover_opacity_enabled'] ? 'is-active' : '' }}" id="pbcMenuHoverOpacityEnabled">{{ $settings['menu_hover_opacity_enabled'] ? 'فعال' : 'غیرفعال' }}</button>
                    </div>
                </div>
                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>افکت شناور</span>
                        <select class="pbc-select" id="pbcMenuHoverEffect">
                            <option value="default" {{ $settings['menu_hover_effect'] === 'default' ? 'selected' : '' }}>پیش‌فرض</option>
                            <option value="rotate-up-1" {{ $settings['menu_hover_effect'] === 'rotate-up-1' ? 'selected' : '' }}>چرخش به بالا نوع ۱</option>
                            <option value="rotate-up-2" {{ $settings['menu_hover_effect'] === 'rotate-up-2' ? 'selected' : '' }}>چرخش به بالا نوع ۲</option>
                            <option value="rotate-down" {{ $settings['menu_hover_effect'] === 'rotate-down' ? 'selected' : '' }}>چرخش به پائین</option>
                            <option value="rotate-right" {{ $settings['menu_hover_effect'] === 'rotate-right' ? 'selected' : '' }}>چرخش به راست</option>
                            <option value="rotate-left" {{ $settings['menu_hover_effect'] === 'rotate-left' ? 'selected' : '' }}>چرخش به چپ</option>
                            <option value="clock-rotate" {{ $settings['menu_hover_effect'] === 'clock-rotate' ? 'selected' : '' }}>چرخش عقربه‌ای</option>
                            <option value="zoom-in" {{ $settings['menu_hover_effect'] === 'zoom-in' ? 'selected' : '' }}>بزرگ‌نمایی</option>
                            <option value="zoom-out" {{ $settings['menu_hover_effect'] === 'zoom-out' ? 'selected' : '' }}>کوچک‌نمایی</option>
                            <option value="glitch" {{ $settings['menu_hover_effect'] === 'glitch' ? 'selected' : '' }}>اختلال فنی</option>
                            <option value="neon" {{ $settings['menu_hover_effect'] === 'neon' ? 'selected' : '' }}>نئون</option>
                        </select>
                    </div>
                </div>
                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>افکت کشویی</span>
                        <select class="pbc-select" id="pbcMenuDropdownEffect">
                            <option value="default" {{ $settings['menu_dropdown_effect'] === 'default' ? 'selected' : '' }}>پیش‌فرض</option>
                            <option value="fade-bottom" {{ $settings['menu_dropdown_effect'] === 'fade-bottom' ? 'selected' : '' }}>نمایش تدریجی از پایین</option>
                            <option value="fade-top" {{ $settings['menu_dropdown_effect'] === 'fade-top' ? 'selected' : '' }}>نمایش تدریجی از بالا</option>
                            <option value="fade-right" {{ $settings['menu_dropdown_effect'] === 'fade-right' ? 'selected' : '' }}>نمایش تدریجی از راست</option>
                            <option value="fade-left" {{ $settings['menu_dropdown_effect'] === 'fade-left' ? 'selected' : '' }}>نمایش تدریجی از چپ</option>
                            <option value="zoom-in" {{ $settings['menu_dropdown_effect'] === 'zoom-in' ? 'selected' : '' }}>بزرگ‌نمایی</option>
                            <option value="zoom-out" {{ $settings['menu_dropdown_effect'] === 'zoom-out' ? 'selected' : '' }}>کوچک‌نمایی</option>
                            <option value="diagonal-left" {{ $settings['menu_dropdown_effect'] === 'diagonal-left' ? 'selected' : '' }}>حرکت مورب به چپ</option>
                            <option value="diagonal-right" {{ $settings['menu_dropdown_effect'] === 'diagonal-right' ? 'selected' : '' }}>حرکت مورب به راست</option>
                            <option value="open-bottom" {{ $settings['menu_dropdown_effect'] === 'open-bottom' ? 'selected' : '' }}>باز شدن از پائین</option>
                            <option value="open-left" {{ $settings['menu_dropdown_effect'] === 'open-left' ? 'selected' : '' }}>باز شدن به چپ</option>
                            <option value="open-right" {{ $settings['menu_dropdown_effect'] === 'open-right' ? 'selected' : '' }}>باز شدن به راست</option>
                            <option value="fade" {{ $settings['menu_dropdown_effect'] === 'fade' ? 'selected' : '' }}>نمایش تدریجی همراه با محو</option>
                            <option value="collapse" {{ $settings['menu_dropdown_effect'] === 'collapse' ? 'selected' : '' }}>جمع کردن</option>
                        </select>
                    </div>
                </div>
                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>افکت منوهای داخلی</span>
                        <select class="pbc-select" id="pbcMenuInnerEffect">
                            <option value="default" {{ $settings['menu_inner_effect'] === 'default' ? 'selected' : '' }}>پیش‌فرض</option>
                            <option value="fade-bottom" {{ $settings['menu_inner_effect'] === 'fade-bottom' ? 'selected' : '' }}>نمایش تدریجی از پایین</option>
                            <option value="fade-top" {{ $settings['menu_inner_effect'] === 'fade-top' ? 'selected' : '' }}>نمایش تدریجی از بالا</option>
                            <option value="fade-right" {{ $settings['menu_inner_effect'] === 'fade-right' ? 'selected' : '' }}>نمایش تدریجی از راست</option>
                            <option value="fade-left" {{ $settings['menu_inner_effect'] === 'fade-left' ? 'selected' : '' }}>نمایش تدریجی از چپ</option>
                            <option value="zoom-in" {{ $settings['menu_inner_effect'] === 'zoom-in' ? 'selected' : '' }}>بزرگ‌نمایی</option>
                            <option value="zoom-out" {{ $settings['menu_inner_effect'] === 'zoom-out' ? 'selected' : '' }}>کوچک‌نمایی</option>
                            <option value="rotate-in" {{ $settings['menu_inner_effect'] === 'rotate-in' ? 'selected' : '' }}>چرخش به داخل</option>
                            <option value="rotate-in-fade" {{ $settings['menu_inner_effect'] === 'rotate-in-fade' ? 'selected' : '' }}>چرخش به داخل با افکت محو</option>
                        </select>
                    </div>
                </div>

                <div class="pbc-section-bar"><span>پیشخوان اضافی سربرگ</span> <i class="fa-solid fa-table-cells-large"></i></div>
                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>پیشخوان اضافی سربرگ</span>
                        <select class="pbc-select" id="pbcHeaderExtraDashboardSelect">{!! $renderPatternOptions($settings['header_extra_dashboard_select']) !!}</select>
                    </div>
                </div>

                <div class="pbc-section-bar"><span>بنر سربرگ</span> <i class="fa-solid fa-rectangle-ad"></i></div>
                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>بنر بالا</span>
                        <div style="display:flex;gap:6px">
                            <select class="pbc-select" id="pbcHeaderBannerSelect">{!! $renderPatternOptions($settings['header_banner_select']) !!}</select>
                            <button type="button" class="pbc-social-icon-preview" style="text-decoration:none" title="ویرایش بنر (فعلاً تزئینی)"><i class="fa-regular fa-pen-to-square"></i></button>
                        </div>
                    </div>
                </div>
                <div class="pbc-field">
                    <div class="pbc-field-label" style="margin-bottom:6px"><span>محتوا</span></div>
                    <div class="pbc-textarea-card">
                        <textarea class="pbc-input" rows="3" style="resize:vertical" id="pbcHeaderBannerContent">{{ $settings['header_banner_content'] }}</textarea>
                    </div>
                </div>
                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>همیشه نمایش داده شود؟</span>
                        <button type="button" class="pbc-toggle-pill {{ $settings['header_banner_always_show'] ? 'is-active' : '' }}" id="pbcHeaderBannerAlwaysShow">{{ $settings['header_banner_always_show'] ? 'فعال' : 'غیرفعال' }}</button>
                    </div>
                </div>
                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>آیکون</span>
                        <button type="button" class="pbc-social-icon-preview" id="pbcHeaderBannerIconPick" data-icon="{{ $settings['header_banner_icon'] }}"><i class="{{ $settings['header_banner_icon'] ?: 'fa-regular fa-image' }}"></i></button>
                    </div>
                </div>
                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="header-extra-banner-icon"><i class="fa-regular fa-image"></i><span>آیکون</span></div>
                    <div class="pbc-tile" data-gse-open="header-extra-banner-top"><i class="fa-solid fa-rectangle-ad"></i><span>بنر بالا</span></div>
                </div>
            </div>

            {{-- ═══ سطح ۳ — سربرگ ‹ ثابت (ناوبری موبایل) (Capture100/101/102) ═══
                 «موارد» و «منوهای داخلی» هر دو repeaterِ داینامیک JS‌ان
                 (لیست خالی شروع می‌شه)، عیناً همون معماری `#pbcSocialList`. --}}
            <div class="pbc-page" data-page="header-fixed-mobile-nav">
                <div class="pbc-crumb" data-goto="header"><i class="ti ti-arrow-big-right-lines"></i><span>ثابت - ناوبری موبایل</span></div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>منو ثابت موبایل</span>
                        <button type="button" class="pbc-toggle-pill {{ $settings['mobile_nav_enabled'] ? 'is-active' : '' }}" id="pbcMobileNavEnabled">{{ $settings['mobile_nav_enabled'] ? 'فعال' : 'غیرفعال' }}</button>
                    </div>
                </div>

                <div id="pbcMobileNavBody" style="{{ $settings['mobile_nav_enabled'] ? '' : 'display:none' }}">
                    <div class="pbc-field">
                        <div id="pbcMobileNavItemsList"></div>
                        <button type="button" class="pbc-btn-add" id="pbcMobileNavItemsAddBtn"><i class="fa-solid fa-plus"></i> افزودن</button>
                    </div>

                    <div class="pbc-field">
                        <div class="pbc-field-label">
                            <span>عنوان آیتم‌ها</span>
                            <select class="pbc-select" id="pbcMobileNavItemsTitleMode">
                                <option value="disabled" {{ $settings['mobile_nav_items_title_mode'] === 'disabled' ? 'selected' : '' }}>غیرفعال</option>
                                <option value="block" {{ $settings['mobile_nav_items_title_mode'] === 'block' ? 'selected' : '' }}>بلوک</option>
                                <option value="inline" {{ $settings['mobile_nav_items_title_mode'] === 'inline' ? 'selected' : '' }}>درون خط</option>
                            </select>
                        </div>
                    </div>

                    <div class="pbc-field">
                        <div class="pbc-field-label">
                            <span>شکل منوی فعال</span>
                            <button type="button" class="pbc-toggle-pill {{ $settings['mobile_nav_active_style_enabled'] ? 'is-active' : '' }}" id="pbcMobileNavActiveStyleEnabled">{{ $settings['mobile_nav_active_style_enabled'] ? 'فعال' : 'غیرفعال' }}</button>
                        </div>
                    </div>

                    <div class="pbc-grid">
                        <div class="pbc-tile" data-gse-open="mobile-nav-links"><i class="fa-solid fa-link"></i><span>لینک‌ها</span></div>
                        <div class="pbc-tile" data-gse-open="mobile-nav-container"><i class="fa-regular fa-square"></i><span>کانتینر</span></div>
                        <div class="pbc-tile" data-gse-open="mobile-nav-icons"><i class="fa-regular fa-image"></i><span>آیکون‌ها</span></div>
                        <div class="pbc-tile" data-gse-open="mobile-nav-title"><i class="fa-solid fa-heading"></i><span>عنوان</span></div>
                    </div>

                    <div class="pbc-section-bar"><span>منوی ویژه‌ی قابل گسترش</span> <i class="fa-solid fa-bars"></i></div>

                    <div class="pbc-field">
                        <div class="pbc-field-label">
                            <span>منوی بزرگ‌شونده</span>
                            <button type="button" class="pbc-toggle-pill {{ $settings['mobile_nav_expand_enabled'] ? 'is-active' : '' }}" id="pbcMobileNavExpandEnabled">{{ $settings['mobile_nav_expand_enabled'] ? 'فعال' : 'غیرفعال' }}</button>
                        </div>
                    </div>

                    <div id="pbcMobileNavExpandBody" style="{{ $settings['mobile_nav_expand_enabled'] ? '' : 'display:none' }}">
                        <div class="pbc-field">
                            <div class="pbc-field-label">
                                <span>آیکون</span>
                                <button type="button" class="pbc-social-icon-preview" id="pbcMobileNavExpandIconPick" data-icon="{{ $settings['mobile_nav_expand_icon'] }}"><i class="{{ $settings['mobile_nav_expand_icon'] ?: 'fa-regular fa-image' }}"></i></button>
                            </div>
                        </div>
                        <div class="pbc-field">
                            <div class="pbc-field-label">
                                <span>مکان قرار گرفتن آیکون</span>
                                <select class="pbc-select" id="pbcMobileNavExpandIconPosition">
                                    @foreach ([1,2,3,4,5] as $posN)
                                        <option value="{{ $posN }}" {{ (string) $settings['mobile_nav_expand_icon_position'] === (string) $posN ? 'selected' : '' }}>{{ $posN }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        {{-- ⚠️ تفسیر گزارش‌شده: عکس مرجع یک ردیف عدد+اسلایدر بدون
                             لیبل واضح بعد از «مکان قرار گرفتن آیکون» نشون می‌داد؛
                             با توجه به موقعیت و شکل (دقیقاً الگوی همیشگیِ
                             عدد+اسلایدر برای فیلدهای اندازه)، «اندازه آیکون»
                             تفسیر شد — صریحاً توسط کاربر تأیید نشده. --}}
                        <div class="pbc-field">
                            <div style="display:flex;align-items:center;justify-content:space-between">
                                <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">اندازه آیکون</label>
                                <input type="number" class="pb-input" id="pbcMobileNavExpandIconSizeNum" style="width:70px;flex:none" min="8">
                            </div>
                            <input type="range" class="pb-slider" id="pbcMobileNavExpandIconSizeRange" min="8" max="80" step="1" style="width:100%;margin-top:8px">
                        </div>
                    </div>

                    <div class="pbc-field">
                        <div id="pbcMobileNavInnerList"></div>
                        <button type="button" class="pbc-btn-add" id="pbcMobileNavInnerAddBtn"><i class="fa-solid fa-plus"></i> افزودن</button>
                    </div>

                    <div class="pbc-grid">
                        <div class="pbc-tile" data-gse-open="mobile-nav-inner-icon"><i class="fa-regular fa-image"></i><span>آیکون</span></div>
                        <div class="pbc-tile" data-gse-open="mobile-nav-inner-menu"><i class="fa-solid fa-bars"></i><span>منو</span></div>
                        <div class="pbc-tile" data-gse-open="mobile-nav-inner-items"><i class="fa-solid fa-list"></i><span>موارد منو</span></div>
                    </div>
                </div>
            </div>

            {{-- ═══ سطح ۳ — سربرگ ‹ ثابت (سمت چسبان) (Capture256) ═══
                 عیناً همون الگوی دراپ‌داون لنگرشده‌ی «طرح‌بندی»
                 (`.pbc-layout-menu`/`.pbc-layout-opt`)، این‌بار با ۳
                 گزینه (غیرفعال/چپ/راست) به‌جای ۴. --}}
            <div class="pbc-page" data-page="header-sticky-side">
                <div class="pbc-crumb" data-goto="header"><i class="ti ti-arrow-big-right-lines"></i><span>ثابت - سمت چسبان</span></div>
                @php
                    $bcStickySideOptions = [
                        'disabled' => ['label' => '~ غیرفعال ~', 'icon' => 'mdi mdi-eye-off-outline'],
                        'left' => ['label' => 'چپ', 'icon' => 'mdi mdi-page-layout-sidebar-left'],
                        'right' => ['label' => 'راست', 'icon' => 'mdi mdi-page-layout-sidebar-right'],
                    ];
                    $bcCurrentStickySide = $settings['header_sticky_side'] ?? 'disabled';
                @endphp
                <div class="pbc-field">
                    <div style="display:flex;align-items:center;justify-content:space-between">
                        <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">سمت ثابت</label>
                        <div style="position:relative">
                            <button type="button" id="pbcStickySideBtn" style="display:flex;align-items:center;gap:6px;background:#232d3a;border:1px solid #333e4d;border-radius:6px;padding:6px 10px;color:#dfe4ea;cursor:pointer;font-size:12px">
                                <i class="{{ $bcStickySideOptions[$bcCurrentStickySide]['icon'] }}" id="pbcStickySideBtnIcon" aria-hidden="true"></i>
                                <span id="pbcStickySideBtnLabel">{{ $bcStickySideOptions[$bcCurrentStickySide]['label'] }}</span>
                            </button>
                            <div id="pbcStickySideMenu" class="pbc-layout-menu">
                                <div class="pbc-layout-grid">
                                    @foreach ($bcStickySideOptions as $bcKey => $bcOpt)
                                        <button type="button" class="pbc-layout-opt {{ $bcCurrentStickySide === $bcKey ? 'active' : '' }}" data-sticky-side="{{ $bcKey }}" data-icon="{{ $bcOpt['icon'] }}" data-label="{{ $bcOpt['label'] }}">
                                            <i class="{{ $bcOpt['icon'] }}" aria-hidden="true"></i><span>{{ $bcOpt['label'] }}</span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ═══ سطح ۳ — سربرگ ‹ عنوان و راهنمای مسیر (Capture103) ═══
                 دو دراپ‌داون متن‌محور (۶ گزینه، ۳تاـ۳تا) عیناً همون
                 معماری «نوار کناری» بالا (`.pbc-sidebar-grid`)؛ بخش
                 «ذرات» عیناً پورت‌شده از همون «ذرات پس‌زمینه»ی تب
                 پیشرفته‌ی کانتینر آرت‌منتور (رنج‌ها/پیش‌فرض‌های یکسان)،
                 این‌بار به‌عنوان یک فیلد مستقل سطح-صفحه. --}}
            <div class="pbc-page" data-page="header-title-breadcrumb">
                <div class="pbc-crumb" data-goto="header"><i class="ti ti-arrow-big-right-lines"></i><span>عنوان و راهنمای مسیر</span></div>
                @php
                    $bcTitleHeaderPosOptions = [
                        'default' => 'پیش‌فرض',
                        'before-title' => 'سربرگ قبل از عنوان',
                        'after-title' => 'سربرگ بعد از عنوان',
                        'overlay-desktop' => 'پوشش در صفحات دسکتاپ',
                        'overlay-desktop-tablet' => 'پوشش در صفحات دسکتاپ و تبلت',
                        'overlay-all' => 'پوشش در همه صفحات نمایش',
                    ];
                    $bcCurrentTitleHeaderPos = $settings['title_breadcrumb_header_position'] ?? 'default';
                    $bcTitleTypeOptions = [
                        'default' => 'پیش‌فرض',
                        'disabled' => 'غیرفعال',
                        'title-breadcrumb' => 'عنوان و راهنمای مسیر',
                        'custom-image' => 'تصویر دلخواه',
                        'custom-shortcode' => 'کد کوتاه دلخواه',
                        'custom-page-content' => 'محتوای برگه دلخواه',
                    ];
                    $bcCurrentTitleType = $settings['title_breadcrumb_type'] ?? 'default';
                    $bcTitleLocationOptions = [
                        'default' => 'پیش‌فرض',
                        'title-only' => 'فقط عنوان',
                        'title-above-content' => 'عنوان در بالای محتوا',
                        'breadcrumb-and-title' => 'راهنمای مسیر و عنوان',
                        'title-right-breadcrumb-left' => 'عنوان راست و راهنمای مسیر چپ',
                        'breadcrumb-only' => 'راهنمای مسیر',
                        'breadcrumb-left' => 'راهنمای مسیر در سمت چپ',
                        'breadcrumb-title-above-content' => 'راهنمای مسیر و عنوان در بالای مطالب',
                        'breadcrumb-plus-title-above' => 'راهنمای مسیر + عنوان مطالب در بالا',
                    ];
                @endphp

                <div class="pbc-field">
                    <div style="display:flex;align-items:center;justify-content:space-between">
                        <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">موقعیت سربرگ</label>
                        <div style="position:relative">
                            <button type="button" id="pbcTitleHeaderPosBtn" style="display:flex;align-items:center;gap:6px;background:#232d3a;border:1px solid #333e4d;border-radius:6px;padding:6px 10px;color:#dfe4ea;cursor:pointer;font-size:12px">
                                <i class="ti ti-browser" aria-hidden="true"></i>
                                <span id="pbcTitleHeaderPosBtnLabel">{{ $bcTitleHeaderPosOptions[$bcCurrentTitleHeaderPos] }}</span>
                            </button>
                            <div id="pbcTitleHeaderPosMenu" class="pbc-layout-menu" style="width:280px">
                                <div class="pbc-sidebar-grid">
                                    @foreach ($bcTitleHeaderPosOptions as $bcKey => $bcLabel)
                                        <button type="button" class="pbc-sidebar-opt {{ $bcCurrentTitleHeaderPos === $bcKey ? 'active' : '' }}" data-title-header-pos="{{ $bcKey }}" data-label="{{ $bcLabel }}">{{ $bcLabel }}</button>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="pbc-field">
                    <div style="display:flex;align-items:center;justify-content:space-between">
                        <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">نوع عنوان</label>
                        <div style="position:relative">
                            <button type="button" id="pbcTitleTypeBtn" style="display:flex;align-items:center;gap:6px;background:#232d3a;border:1px solid #333e4d;border-radius:6px;padding:6px 10px;color:#dfe4ea;cursor:pointer;font-size:12px">
                                <i class="ti ti-heading" aria-hidden="true"></i>
                                <span id="pbcTitleTypeBtnLabel">{{ $bcTitleTypeOptions[$bcCurrentTitleType] }}</span>
                            </button>
                            <div id="pbcTitleTypeMenu" class="pbc-layout-menu" style="width:280px">
                                <div class="pbc-sidebar-grid">
                                    @foreach ($bcTitleTypeOptions as $bcKey => $bcLabel)
                                        <button type="button" class="pbc-sidebar-opt {{ $bcCurrentTitleType === $bcKey ? 'active' : '' }}" data-title-type="{{ $bcKey }}" data-label="{{ $bcLabel }}">{{ $bcLabel }}</button>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>مکان</span>
                        <select class="pbc-select" id="pbcTitleLocation">
                            @foreach ($bcTitleLocationOptions as $tlVal => $tlLabel)
                                <option value="{{ $tlVal }}" {{ ($settings['title_breadcrumb_location'] ?? 'default') === $tlVal ? 'selected' : '' }}>{{ $tlLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>مخفی کردن راهنمای مسیر</span>
                        <button type="button" class="pbc-toggle-pill {{ $settings['title_breadcrumb_hide'] ? 'is-active' : '' }}" id="pbcTitleHideBreadcrumb">{{ $settings['title_breadcrumb_hide'] ? 'فعال' : 'غیرفعال' }}</button>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>نوع صفحه اصلی</span>
                        <select class="pbc-select" id="pbcTitleHomeType">
                            <option value="icon" {{ ($settings['title_breadcrumb_home_type'] ?? 'icon') === 'icon' ? 'selected' : '' }}>آیکون</option>
                            <option value="title" {{ ($settings['title_breadcrumb_home_type'] ?? 'icon') === 'title' ? 'selected' : '' }}>عنوان</option>
                        </select>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>آیکون</span>
                        <button type="button" class="pbc-social-icon-preview" id="pbcTitleHomeIconPick" data-icon="{{ $settings['title_breadcrumb_home_icon'] }}"><i class="{{ $settings['title_breadcrumb_home_icon'] ?: 'fa-solid fa-house' }}"></i></button>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>جداکننده منو</span>
                        <button type="button" class="pbc-social-icon-preview" id="pbcTitleSeparatorIconPick" data-icon="{{ $settings['title_breadcrumb_separator_icon'] }}"><i class="{{ $settings['title_breadcrumb_separator_icon'] ?: 'fa-solid fa-chevron-left' }}"></i></button>
                    </div>
                </div>

                <div class="pbc-section-bar"><span>طرح‌ها</span> <i class="fa-solid fa-swatchbook"></i></div>
                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="title-breadcrumb-container"><i class="fa-regular fa-square"></i><span>کانتینر</span></div>
                    <div class="pbc-tile" data-gse-open="title-breadcrumb-inner-row"><i class="fa-solid fa-grip-lines"></i><span>ردیف داخلی</span></div>
                    <div class="pbc-tile" data-gse-open="title-breadcrumb-title"><i class="fa-solid fa-heading"></i><span>عنوان</span></div>
                    <div class="pbc-tile" data-gse-open="title-breadcrumb-container-br"><i class="fa-regular fa-square"></i><span>کانتینر BR</span></div>
                    <div class="pbc-tile" data-gse-open="title-breadcrumb-inner-row-br"><i class="fa-solid fa-grip-lines"></i><span>ردیف داخلی BR</span></div>
                    <div class="pbc-tile" data-gse-open="title-breadcrumb-path"><i class="fa-solid fa-signs-post"></i><span>راهنمای مسیر</span></div>
                </div>

                <div class="pbc-section-bar"><span>ذرات</span> <i class="fa-solid fa-snowflake"></i></div>
                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>ذرات؟</span>
                        <button type="button" class="pbc-toggle-pill {{ $settings['title_breadcrumb_particles_enabled'] ? 'is-active' : '' }}" id="pbcTitleParticlesEnabled">{{ $settings['title_breadcrumb_particles_enabled'] ? 'فعال' : 'غیرفعال' }}</button>
                    </div>
                </div>
                <div id="pbcTitleParticlesBody" style="{{ $settings['title_breadcrumb_particles_enabled'] ? '' : 'display:none' }}">
                    <div class="pbc-field">
                        <div class="pbc-field-label">
                            <span>رنگ ذرات</span>
                            <button type="button" class="pbc-color-swatch-optional" id="pbcTitleParticlesColorSwatch"></button>
                        </div>
                    </div>
                    <div class="pbc-field">
                        <div class="pbc-field-label">
                            <span>شکل ذرات</span>
                            <select class="pbc-select" id="pbcTitleParticlesShape">
                                @foreach (['circle'=>'دایره','square'=>'مربع','triangle'=>'مثلث','star'=>'ستاره','polygon'=>'چندضلعی','line'=>'خط'] as $shVal => $shLabel)
                                    <option value="{{ $shVal }}" {{ ($settings['title_breadcrumb_particles_shape'] ?? 'circle') === $shVal ? 'selected' : '' }}>{{ $shLabel }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="pbc-field">
                        <div class="pbc-field-label">
                            <span>اندازه ذرات (px)</span>
                            <div style="display:flex;gap:6px;flex:0 0 140px">
                                <input type="number" class="pbc-color-hex" min="1" max="50" step="1" placeholder="حداقل" id="pbcTitleParticlesSizeMin" value="{{ $settings['title_breadcrumb_particles_size_min'] ?? 2 }}">
                                <input type="number" class="pbc-color-hex" min="1" max="50" step="1" placeholder="حداکثر" id="pbcTitleParticlesSizeMax" value="{{ $settings['title_breadcrumb_particles_size_max'] ?? 5 }}">
                            </div>
                        </div>
                    </div>
                    <div class="pbc-field">
                        <div style="display:flex;align-items:center;justify-content:space-between">
                            <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">تراکم</label>
                            <input type="number" class="pb-input" style="width:64px" min="20" max="200" step="1" id="pbcTitleParticlesDensityNum" value="{{ $settings['title_breadcrumb_particles_density'] ?? 80 }}">
                        </div>
                        <input type="range" style="width:100%;margin-top:8px" min="20" max="200" step="1" id="pbcTitleParticlesDensityRange" value="{{ $settings['title_breadcrumb_particles_density'] ?? 80 }}">
                    </div>
                    <div class="pbc-field">
                        <div style="display:flex;align-items:center;justify-content:space-between">
                            <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">سرعت</label>
                            <input type="number" class="pb-input" style="width:64px" min="0.5" max="5" step="0.5" id="pbcTitleParticlesSpeedNum" value="{{ $settings['title_breadcrumb_particles_speed'] ?? 1 }}">
                        </div>
                        <input type="range" style="width:100%;margin-top:8px" min="0.5" max="5" step="0.5" id="pbcTitleParticlesSpeedRange" value="{{ $settings['title_breadcrumb_particles_speed'] ?? 1 }}">
                    </div>
                    <div class="pbc-field">
                        <div style="display:flex;align-items:center;justify-content:space-between">
                            <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">شفافیت</label>
                            <input type="number" class="pb-input" style="width:64px" min="0.1" max="1" step="0.05" id="pbcTitleParticlesOpacityNum" value="{{ $settings['title_breadcrumb_particles_opacity'] ?? 1 }}">
                        </div>
                        <input type="range" style="width:100%;margin-top:8px" min="0.1" max="1" step="0.05" id="pbcTitleParticlesOpacityRange" value="{{ $settings['title_breadcrumb_particles_opacity'] ?? 1 }}">
                    </div>
                </div>
            </div>

            {{-- ═══ سطح ۳ — سربرگ ‹ عنوان و راهنمای مسیر (جداکننده) (Capture259) ═══
                 ۶۶ کاشی (۶۵ شکل واقعی از `TITLE_DIVIDER_SHAPES` + یک
                 «غیرفعال») — گرید فقط سمت JS ساخته می‌شه (عیناً الگوی
                 `renderIconPickerGrid`)، چون داده‌ی مسیرهای SVG سمت JS
                 زندگی می‌کنه. --}}
            <div class="pbc-page" data-page="header-title-breadcrumb-divider">
                <div class="pbc-crumb" data-goto="header"><i class="ti ti-arrow-big-right-lines"></i><span>عنوان و راهنمای مسیر - جداکننده</span></div>
                <div class="pbc-field">
                    <div style="display:flex;align-items:center;justify-content:space-between;position:relative">
                        <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">جداکننده</label>
                        <button type="button" id="pbcTitleDividerBtn" style="display:flex;align-items:center;gap:6px;background:#232d3a;border:1px solid #333e4d;border-radius:6px;padding:6px 10px;color:#dfe4ea;cursor:pointer;font-size:12px">
                            <span id="pbcTitleDividerBtnIcon" style="display:inline-flex;align-items:center"><i class="mdi mdi-eye-off-outline" aria-hidden="true"></i></span>
                            <span id="pbcTitleDividerBtnLabel">غیرفعال</span>
                        </button>
                        <div id="pbcTitleDividerMenu" class="pbc-layout-menu pbc-divider-menu">
                            <div class="pbc-divider-scroll">
                                <div class="pbc-divider-grid" id="pbcTitleDividerGrid"></div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- تنظیمات همون یک جداکننده‌ی انتخاب‌شده (Capture104) — فقط
                     وقتی یک شکل واقعی (نه «غیرفعال») انتخاب شده باشه نمایان
                     می‌شه؛ طبق تأیید صریح کاربر بعد از یک دور سؤال‌وجواب. --}}
                <div id="pbcTitleDividerSettingsBody" style="display:none">
                    <div class="pbc-field">
                        <div class="pbc-field-label">
                            <span>تبدیل</span>
                            <select class="pbc-select" id="pbcTitleDividerTransform">
                                <option value="default" {{ ($settings['title_breadcrumb_divider_transform'] ?? 'default') === 'default' ? 'selected' : '' }}>انتخاب</option>
                                <option value="top" {{ ($settings['title_breadcrumb_divider_transform'] ?? 'default') === 'top' ? 'selected' : '' }}>بالا</option>
                                <option value="top-flip" {{ ($settings['title_breadcrumb_divider_transform'] ?? 'default') === 'top-flip' ? 'selected' : '' }}>بالا قرینه افقی</option>
                                <option value="bottom" {{ ($settings['title_breadcrumb_divider_transform'] ?? 'default') === 'bottom' ? 'selected' : '' }}>پائین</option>
                                <option value="bottom-flip" {{ ($settings['title_breadcrumb_divider_transform'] ?? 'default') === 'bottom-flip' ? 'selected' : '' }}>پائین قرینه افقی</option>
                            </select>
                        </div>
                    </div>
                    <div class="pbc-field">
                        <div style="display:flex;align-items:center;justify-content:space-between">
                            <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">عرض</label>
                            <input type="number" class="pb-input" id="pbcTitleDividerWidthNum" style="width:70px;flex:none" min="10">
                        </div>
                        <input type="range" class="pb-slider" id="pbcTitleDividerWidthRange" min="10" max="200" step="1" style="width:100%;margin-top:8px">
                    </div>
                    <div class="pbc-field">
                        <div style="display:flex;align-items:center;justify-content:space-between">
                            <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">ارتفاع</label>
                            <input type="number" class="pb-input" id="pbcTitleDividerHeightNum" style="width:70px;flex:none" min="10">
                        </div>
                        <input type="range" class="pb-slider" id="pbcTitleDividerHeightRange" min="10" max="500" step="1" style="width:100%;margin-top:8px">
                    </div>
                    <div class="pbc-field">
                        <div style="display:flex;align-items:center;justify-content:space-between">
                            <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">ارتفاع در تبلت</label>
                            <input type="number" class="pb-input" id="pbcTitleDividerHeightTabletNum" style="width:70px;flex:none" min="10">
                        </div>
                        <input type="range" class="pb-slider" id="pbcTitleDividerHeightTabletRange" min="10" max="500" step="1" style="width:100%;margin-top:8px">
                    </div>
                    <div class="pbc-field">
                        <div style="display:flex;align-items:center;justify-content:space-between">
                            <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">ارتفاع در موبایل</label>
                            <input type="number" class="pb-input" id="pbcTitleDividerHeightMobileNum" style="width:70px;flex:none" min="10">
                        </div>
                        <input type="range" class="pb-slider" id="pbcTitleDividerHeightMobileRange" min="10" max="500" step="1" style="width:100%;margin-top:8px">
                    </div>
                    <div class="pbc-field">
                        <div class="pbc-field-label">
                            <span>رنگ ۱</span>
                            <button type="button" class="pbc-color-swatch-optional" id="pbcTitleDividerColor1"></button>
                        </div>
                    </div>
                    <div class="pbc-field">
                        <div class="pbc-field-label">
                            <span>رنگ ۲</span>
                            <button type="button" class="pbc-color-swatch-optional" id="pbcTitleDividerColor2"></button>
                        </div>
                    </div>
                    <div class="pbc-field">
                        <div class="pbc-field-label">
                            <span>رنگ ۳</span>
                            <button type="button" class="pbc-color-swatch-optional" id="pbcTitleDividerColor3"></button>
                        </div>
                    </div>
                    <div class="pbc-field">
                        <div class="pbc-field-label">
                            <span>با فاصله؟</span>
                            <button type="button" class="pbc-toggle-pill {{ $settings['title_breadcrumb_divider_gap_enabled'] ? 'is-active' : '' }}" id="pbcTitleDividerGapEnabled">{{ $settings['title_breadcrumb_divider_gap_enabled'] ? 'فعال' : 'غیرفعال' }}</button>
                        </div>
                    </div>
                    <div class="pbc-field">
                        <div class="pbc-field-label">
                            <span>اولویت بالا؟</span>
                            <button type="button" class="pbc-toggle-pill {{ $settings['title_breadcrumb_divider_priority_top'] ? 'is-active' : '' }}" id="pbcTitleDividerPriorityTop">{{ $settings['title_breadcrumb_divider_priority_top'] ? 'فعال' : 'غیرفعال' }}</button>
                        </div>
                    </div>
                    <div class="pbc-field">
                        <div class="pbc-field-label">
                            <span>جداکننده</span>
                            <button type="button" class="pbc-social-icon-preview" data-gse-open="title-breadcrumb-divider-style" title="جداکننده"><i class="fa-regular fa-square"></i></button>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ═══ سطح ۳ — پاورقی ‹ جداکننده (Capture259) ═══
                 ۱۰۰٪ منطبق با «عنوان و راهنمای مسیر (جداکننده)» طبق
                 تصریح دقیق کاربر — همون ۶۶ کاشی از `TITLE_DIVIDER_SHAPES`
                 مشترک (نه دیکشنری جدا) + همون پنل تنظیمات ۹فیلدی، فقط
                 با Setting namespace مستقل (`footer_divider_*`). --}}
            <div class="pbc-page" data-page="footer-divider">
                <div class="pbc-crumb" data-goto="footer"><i class="ti ti-arrow-big-right-lines"></i><span>پاورقی - جداکننده</span></div>
                <div class="pbc-field">
                    <div style="display:flex;align-items:center;justify-content:space-between;position:relative">
                        <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">جداکننده</label>
                        <button type="button" id="pbcFooterDividerBtn" style="display:flex;align-items:center;gap:6px;background:#232d3a;border:1px solid #333e4d;border-radius:6px;padding:6px 10px;color:#dfe4ea;cursor:pointer;font-size:12px">
                            <span id="pbcFooterDividerBtnIcon" style="display:inline-flex;align-items:center"><i class="mdi mdi-eye-off-outline" aria-hidden="true"></i></span>
                            <span id="pbcFooterDividerBtnLabel">غیرفعال</span>
                        </button>
                        <div id="pbcFooterDividerMenu" class="pbc-layout-menu pbc-divider-menu">
                            <div class="pbc-divider-scroll">
                                <div class="pbc-divider-grid" id="pbcFooterDividerGrid"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div id="pbcFooterDividerSettingsBody" style="display:none">
                    <div class="pbc-field">
                        <div class="pbc-field-label">
                            <span>تبدیل</span>
                            <select class="pbc-select" id="pbcFooterDividerTransform">
                                <option value="default" {{ ($settings['footer_divider_transform'] ?? 'default') === 'default' ? 'selected' : '' }}>انتخاب</option>
                                <option value="top" {{ ($settings['footer_divider_transform'] ?? 'default') === 'top' ? 'selected' : '' }}>بالا</option>
                                <option value="top-flip" {{ ($settings['footer_divider_transform'] ?? 'default') === 'top-flip' ? 'selected' : '' }}>بالا قرینه افقی</option>
                                <option value="bottom" {{ ($settings['footer_divider_transform'] ?? 'default') === 'bottom' ? 'selected' : '' }}>پائین</option>
                                <option value="bottom-flip" {{ ($settings['footer_divider_transform'] ?? 'default') === 'bottom-flip' ? 'selected' : '' }}>پائین قرینه افقی</option>
                            </select>
                        </div>
                    </div>
                    <div class="pbc-field">
                        <div style="display:flex;align-items:center;justify-content:space-between">
                            <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">عرض</label>
                            <input type="number" class="pb-input" id="pbcFooterDividerWidthNum" style="width:70px;flex:none" min="10">
                        </div>
                        <input type="range" class="pb-slider" id="pbcFooterDividerWidthRange" min="10" max="200" step="1" style="width:100%;margin-top:8px">
                    </div>
                    <div class="pbc-field">
                        <div style="display:flex;align-items:center;justify-content:space-between">
                            <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">ارتفاع</label>
                            <input type="number" class="pb-input" id="pbcFooterDividerHeightNum" style="width:70px;flex:none" min="10">
                        </div>
                        <input type="range" class="pb-slider" id="pbcFooterDividerHeightRange" min="10" max="500" step="1" style="width:100%;margin-top:8px">
                    </div>
                    <div class="pbc-field">
                        <div style="display:flex;align-items:center;justify-content:space-between">
                            <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">ارتفاع در تبلت</label>
                            <input type="number" class="pb-input" id="pbcFooterDividerHeightTabletNum" style="width:70px;flex:none" min="10">
                        </div>
                        <input type="range" class="pb-slider" id="pbcFooterDividerHeightTabletRange" min="10" max="500" step="1" style="width:100%;margin-top:8px">
                    </div>
                    <div class="pbc-field">
                        <div style="display:flex;align-items:center;justify-content:space-between">
                            <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">ارتفاع در موبایل</label>
                            <input type="number" class="pb-input" id="pbcFooterDividerHeightMobileNum" style="width:70px;flex:none" min="10">
                        </div>
                        <input type="range" class="pb-slider" id="pbcFooterDividerHeightMobileRange" min="10" max="500" step="1" style="width:100%;margin-top:8px">
                    </div>
                    <div class="pbc-field">
                        <div class="pbc-field-label">
                            <span>رنگ ۱</span>
                            <button type="button" class="pbc-color-swatch-optional" id="pbcFooterDividerColor1"></button>
                        </div>
                    </div>
                    <div class="pbc-field">
                        <div class="pbc-field-label">
                            <span>رنگ ۲</span>
                            <button type="button" class="pbc-color-swatch-optional" id="pbcFooterDividerColor2"></button>
                        </div>
                    </div>
                    <div class="pbc-field">
                        <div class="pbc-field-label">
                            <span>رنگ ۳</span>
                            <button type="button" class="pbc-color-swatch-optional" id="pbcFooterDividerColor3"></button>
                        </div>
                    </div>
                    <div class="pbc-field">
                        <div class="pbc-field-label">
                            <span>با فاصله؟</span>
                            <button type="button" class="pbc-toggle-pill {{ $settings['footer_divider_gap_enabled'] ? 'is-active' : '' }}" id="pbcFooterDividerGapEnabled">{{ $settings['footer_divider_gap_enabled'] ? 'فعال' : 'غیرفعال' }}</button>
                        </div>
                    </div>
                    <div class="pbc-field">
                        <div class="pbc-field-label">
                            <span>اولویت بالا؟</span>
                            <button type="button" class="pbc-toggle-pill {{ $settings['footer_divider_priority_top'] ? 'is-active' : '' }}" id="pbcFooterDividerPriorityTop">{{ $settings['footer_divider_priority_top'] ? 'فعال' : 'غیرفعال' }}</button>
                        </div>
                    </div>
                    <div class="pbc-field">
                        <div class="pbc-field-label">
                            <span>جداکننده</span>
                            <button type="button" class="pbc-social-icon-preview" data-gse-open="footer-divider-style" title="جداکننده"><i class="fa-regular fa-square"></i></button>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ═══ سطح ۲ — عمومی ═══ --}}
            <div class="pbc-page" data-page="general">
                <div class="pbc-crumb" data-goto="root"><i class="ti ti-arrow-big-right-lines"></i><span>عمومی</span></div>
                <div class="pbc-row" data-goto="general-layout">طرح‌بندی <span class="pbc-chevron"><i class="ti ti-caret-left"></i></span></div>
                <div class="pbc-row" data-goto="general-colors">رنگ‌ها و طرح‌ها <span class="pbc-chevron"><i class="ti ti-caret-left"></i></span></div>
                <div class="pbc-row" data-goto="general-page-loading">بارگذاری صفحه <span class="pbc-chevron"><i class="ti ti-caret-left"></i></span></div>
                <div class="pbc-row" data-goto="general-404">صفحه خطا ۴۰۴ <span class="pbc-chevron"><i class="ti ti-caret-left"></i></span></div>
                <div class="pbc-row" data-goto="general-share-icons">آیکون‌های اشتراک‌گذاری <span class="pbc-chevron"><i class="ti ti-caret-left"></i></span></div>
                <div class="pbc-row" data-goto="general-white-label">برچسب سفید <span class="pbc-chevron"><i class="ti ti-caret-left"></i></span></div>
                <div class="pbc-row" data-goto="general-magic-mouse">ماوس جادویی <span class="pbc-chevron"><i class="ti ti-caret-left"></i></span></div>
                <div class="pbc-row" data-goto="general-cookie-notice">پیغام کوکی <span class="pbc-chevron"><i class="ti ti-caret-left"></i></span></div>
                <div class="pbc-row" data-goto="general-custom-codes">کدهای دلخواه <span class="pbc-chevron"><i class="ti ti-caret-left"></i></span></div>
                <div class="pbc-row" data-goto="general-seo-labels">برچسب‌های سئو و عنوان <span class="pbc-chevron"><i class="ti ti-caret-left"></i></span></div>
                <div class="pbc-row" data-goto="general-speed">سرعت و عملکرد <span class="pbc-chevron"><i class="ti ti-caret-left"></i></span></div>
            </div>

            {{-- ═══ سطح ۳ — عمومی ‹ طرح‌بندی (Capture #82) ═══
                 فقط انتخاب‌گر + ذخیره‌ی حالت طرح‌بندی همین‌جا ساخته شد؛
                 اعمال واقعی این حالت روی HTML/CSS سایت (مثلاً واقعاً
                 محتوا رو داخل یک قاب جعبه‌ای بپیچه) عمداً به قدم بعدی
                 همین بخش موکول شد — طبق درخواست صریح کاربر. --}}
            <div class="pbc-page" data-page="general-layout">
                <div class="pbc-crumb" data-goto="general"><i class="ti ti-arrow-big-right-lines"></i><span>طرح‌بندی</span></div>
                @php
                    $bcLayoutOptions = [
                        'grid' => 'شبکه',
                        'full-width' => 'تمام عرض',
                        'boxed' => 'جعبه‌ای',
                        'boxed-bordered' => 'جعبه‌ای با حاشیه',
                    ];
                    $bcCurrentLayout = $settings['layout_mode'] ?? 'full-width';
                @endphp
                <div class="pbc-field">
                    <div style="display:flex;align-items:center;justify-content:space-between">
                        <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">طرح‌بندی</label>
                        <div style="position:relative">
                            <button type="button" id="pbcLayoutBtn" style="display:flex;align-items:center;gap:6px;background:#232d3a;border:1px solid #333e4d;border-radius:6px;padding:6px 10px;color:#dfe4ea;cursor:pointer;font-size:12px">
                                <i class="ti ti-device-imac" aria-hidden="true"></i>
                                <span id="pbcLayoutBtnLabel">{{ $bcLayoutOptions[$bcCurrentLayout] }}</span>
                            </button>
                            <div id="pbcLayoutMenu" class="pbc-layout-menu">
                                <div class="pbc-layout-grid">
                                    @foreach ($bcLayoutOptions as $bcKey => $bcLabel)
                                        <button type="button" class="pbc-layout-opt {{ $bcCurrentLayout === $bcKey ? 'active' : '' }}" data-layout="{{ $bcKey }}" data-label="{{ $bcLabel }}">
                                            <i class="ti ti-device-imac" aria-hidden="true"></i><span>{{ $bcLabel }}</span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ═══ خط دوم — نوار کناری (Capture #83) ═══
                     فقط انتخاب‌گر + ذخیره؛ اعمال واقعی روی HTML سایت
                     (کشیدن واقعی نوار کناری از ماژول ابزارک‌ها) به قدم
                     بعدی موکول شد. برخلاف «طرح‌بندی» بالا (۴ گزینه، یک
                     ردیف، آیکون+متن‌زیرش)، این‌جا طبق توضیح صریح کاربر
                     ۶ گزینه‌ی متن‌خالص، ۳تاـ۳تا در دو ردیف (نه یک ردیف
                     ۶تایی) — تصمیم آگاهانه‌ی خودِ کاربر، نه نقض قانون
                     تک‌خطی (که مخصوص هم‌خط‌بودنِ لیبل+کنترلِ خودِ فیلده،
                     نه شکل داخلی گرید گزینه‌ها). --}}
                @php
                    $bcSidebarOptions = [
                        'none' => 'بدون نوار کناری',
                        'full-width' => 'عرض کامل',
                        'centered' => 'حالت وسط‌چین',
                        'right' => 'نوار کناری راست',
                        'left' => 'نوار کناری چپ',
                        'both' => 'نوار کناری دو طرف',
                    ];
                    $bcCurrentSidebar = $settings['sidebar_layout'] ?? 'none';
                @endphp
                <div class="pbc-field">
                    <div style="display:flex;align-items:center;justify-content:space-between">
                        <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">نوار کناری</label>
                        <div style="position:relative">
                            <button type="button" id="pbcSidebarBtn" style="display:flex;align-items:center;gap:6px;background:#232d3a;border:1px solid #333e4d;border-radius:6px;padding:6px 10px;color:#dfe4ea;cursor:pointer;font-size:12px">
                                <i class="ti ti-layout-sidebar" aria-hidden="true"></i>
                                <span id="pbcSidebarBtnLabel">{{ $bcSidebarOptions[$bcCurrentSidebar] }}</span>
                            </button>
                            <div id="pbcSidebarMenu" class="pbc-layout-menu" style="width:280px">
                                <div class="pbc-sidebar-grid">
                                    @foreach ($bcSidebarOptions as $bcKey => $bcLabel)
                                        <button type="button" class="pbc-sidebar-opt {{ $bcCurrentSidebar === $bcKey ? 'active' : '' }}" data-sidebar="{{ $bcKey }}" data-label="{{ $bcLabel }}">{{ $bcLabel }}</button>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- خط سوم — عرض سایت/موبایل/تبلت + دو سوییچ (Capture #83
                     ادامه). فقط انتخاب/ذخیره؛ اعمال واقعی این عددها روی
                     breakpoint های واقعی CSS سایت به قدم بعدی موکول شد. --}}
                <div class="pbc-field">
                    <div style="display:flex;align-items:center;justify-content:space-between">
                        <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">عرض سایت</label>
                        <input type="number" class="pb-input" id="pbcSiteWidthNum" style="width:70px;flex:none" min="0">
                    </div>
                    <input type="range" class="pb-slider" id="pbcSiteWidthRange" min="960" max="1920" step="10" style="width:100%;margin-top:8px">
                </div>

                <div class="pbc-field" style="display:flex;gap:14px">
                    <div style="flex:1;min-width:0">
                        <label class="pb-label" style="margin:0 0 6px;font-size:13px;color:#dfe4ea">عرض موبایل</label>
                        <input type="number" class="pb-input" id="pbcMobileWidthNum" style="width:100%" min="0">
                        <input type="range" class="pb-slider" id="pbcMobileWidthRange" min="320" max="768" step="1" style="width:100%;margin-top:8px">
                    </div>
                    <div style="flex:1;min-width:0">
                        <label class="pb-label" style="margin:0 0 6px;font-size:13px;color:#dfe4ea">عرض تبلت</label>
                        <input type="number" class="pb-input" id="pbcTabletWidthNum" style="width:100%" min="0">
                        <input type="range" class="pb-slider" id="pbcTabletWidthRange" min="768" max="1200" step="1" style="width:100%;margin-top:8px">
                    </div>
                </div>

                <div class="pbc-field" style="display:flex;align-items:center;justify-content:space-between">
                    <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">غیرفعال‌سازی واکنشگرا</label>
                    <div class="pb-btn-group" id="pbcDisableResponsiveGroup" style="width:auto">
                        <button type="button" data-val="1">فعال</button>
                        <button type="button" class="active" data-val="0">غیرفعال</button>
                    </div>
                </div>

                <div class="pbc-field" style="display:flex;align-items:center;justify-content:space-between">
                    <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">نوار کناری چسبان</label>
                    <div class="pb-btn-group" id="pbcStickySidebarGroup" style="width:auto">
                        <button type="button" data-val="1">فعال</button>
                        <button type="button" class="active" data-val="0">غیرفعال</button>
                    </div>
                </div>
            </div>

            {{-- ═══ سطح ۳ — عمومی ‹ رنگ‌ها و طرح‌ها (تنها بخش واقعاً فعال این فاز) ═══ --}}
            <div class="pbc-page" data-page="general-colors">
                <div class="pbc-crumb" data-goto="general"><i class="ti ti-arrow-big-right-lines"></i><span>رنگ‌ها و طرح‌ها</span></div>

                {{-- رنگ پایه — یک‌خطی (لیبل راست، سواچ+هگزا چپ)، عیناً همون
                     الگوی موجودِ خودِ این پنل (`.pbc-field-label`، مثل
                     «حالت تیره» زیرش) — نه یک ردیف مشترک با «رنگ دوم».
                     باکس هگزا با یک عرض ثابت کوچک (نه `flex:1`) تا فضای
                     خالیِ قبلی حذف بشه، بدون اینکه عرض کلِ پنل (قفل‌شده
                     روی ۳۰۰px، برابر عرض آرت‌منتور) اصلاً دست بخوره. --}}
                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>رنگ پایه</span>
                        <div style="display:flex;align-items:center;gap:6px">
                            <button type="button" class="pbc-color-swatch" id="pbcPrimaryPicker" title="انتخاب رنگ پایه"></button>
                            <input type="text" class="pbc-color-hex" id="pbcPrimaryHex" value="{{ $settings['primary_color'] }}" maxlength="7" style="flex:none;width:76px">
                        </div>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>رنگ دوم</span>
                        <div style="display:flex;align-items:center;gap:6px">
                            <button type="button" class="pbc-color-swatch" id="pbcSecondaryPicker" title="انتخاب رنگ دوم"></button>
                            <input type="text" class="pbc-color-hex" id="pbcSecondaryHex" value="{{ $settings['secondary_color'] }}" maxlength="7" style="flex:none;width:76px">
                        </div>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>حالت تیره</span>
                        <label class="pbc-switch">
                            <input type="checkbox" id="pbcDarkMode" {{ $settings['dark_mode'] ? 'checked' : '' }}>
                            <span class="pbc-switch-track"></span>
                        </label>
                    </div>
                    <div class="pbc-field-hint">فعال‌شدن، کل سایت را برای همه‌ی بازدیدکننده‌ها تیره می‌کند (نه فقط خودتان).</div>
                </div>

                <div class="pbc-section-bar"><span>استایل کلی سایت</span> <i class="fa-solid fa-palette"></i></div>
                <div class="pbc-grid">
                    <div class="pbc-tile" id="pbcOpenWholeSiteStyle"><i class="ti ti-app-window"></i><span>کل سایت</span></div>
                    <div class="pbc-tile {{ ($settings['layout_mode'] ?? 'full-width') === 'boxed' ? 'active' : '' }}" id="pbcSetBoxedLayout" title="فعال‌سازی حالت جعبه‌ای (همون گزینه‌ی «جعبه‌ای» در طرح‌بندی)"><i class="fa-regular fa-square"></i><span>جعبه‌ای</span></div>
                    <div class="pbc-tile" id="pbcOpenButtonsStyle"><i class="fa-regular fa-square-minus"></i><span>دکمه‌ها</span></div>
                    <div class="pbc-tile" id="pbcOpenImagesStyle"><i class="fa-regular fa-image"></i><span>تصاویر</span></div>
                    <div class="pbc-tile" id="pbcOpenHintTextStyle"><i class="fa-regular fa-square-check"></i><span>متن راهنماها</span></div>
                    <div class="pbc-tile" id="pbcOpenInputTextStyle"><i class="fa-solid fa-keyboard"></i><span>متن ورودی</span></div>
                </div>

                <div class="pbc-section-bar"><span>نوار کناری و ابزارک‌ها</span> <i class="fa-solid fa-palette"></i></div>
                <div class="pbc-grid">
                    <div class="pbc-tile" id="pbcOpenSidebarStyle"><i class="fa-solid fa-table-columns"></i><span>نوارکناری</span></div>
                    <div class="pbc-tile" id="pbcOpenWidgetsStyle"><i class="fa-solid fa-table-cells-large"></i><span>ابزارک‌ها</span></div>
                    <div class="pbc-tile" id="pbcOpenHeadingsStyle"><i class="fa-solid fa-heading"></i><span>عنوان‌ها</span></div>
                    <div class="pbc-tile" id="pbcOpenLinksStyle"><i class="fa-solid fa-link"></i><span>لینک‌ها</span></div>
                    <div class="pbc-tile" id="pbcOpenHeadingShape1Style"><i class="fa-regular fa-square-check"></i><span>شکل عنوان ۱</span></div>
                    <div class="pbc-tile" id="pbcOpenHeadingShape2Style"><i class="fa-regular fa-square-check"></i><span>شکل عنوان ۲</span></div>
                </div>

                <div class="pbc-section-bar"><span>طرح کیت دلخواه</span> <i class="fa-solid fa-palette"></i></div>
                <div class="pbc-kit-box">
                    <div class="pbc-field-label">
                        <span>افزودن طرح کیت دلخواه</span>
                    </div>
                    <p class="pbc-field-hint">بعد از افزودن، تنظیمات را ذخیره کنید و صفحه را بارگذاری مجدد کنید.</p>
                    <button type="button" class="pbc-btn-add" data-goto="placeholder" data-placeholder-title="طرح کیت دلخواه">
                        <i class="fa-solid fa-plus"></i> افزودن
                    </button>
                </div>
            </div>

            {{-- ═══ سطح ۳ — عمومی ‹ بارگذاری صفحه (Capture #196/#197) ═══
                 حالت پیش‌فرض: فقط سوییچ (خاموش) — Capture #196. با فعال
                 شدن سوییچ، افکت/نوع/تصویر + بخش «طرح» (دو کاشی: بارگذاری
                 صفحه/پس‌زمینه، هر دو همون پاپ‌آپ عمومی GSE رو بدون تب
                 هاور می‌گیرن، طبق تأیید صریح کاربر) نمایان می‌شن —
                 Capture #197. فیلد «تصویر» فقط وقتی «نوع» روی «تصویر»ه
                 نشون داده می‌شه. --}}
            <div class="pbc-page" data-page="general-page-loading">
                <div class="pbc-crumb" data-goto="general"><i class="ti ti-arrow-big-right-lines"></i><span>بارگذاری صفحه</span></div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>بارگذاری صفحه</span>
                        <label class="pbc-switch">
                            <input type="checkbox" id="pbcPageLoadingEnabled" {{ $settings['page_loading_enabled'] ? 'checked' : '' }}>
                            <span class="pbc-switch-track"></span>
                        </label>
                    </div>
                </div>

                <div id="pbcPageLoadingFields" style="{{ $settings['page_loading_enabled'] ? '' : 'display:none' }}">
                    <div class="pbc-field">
                        <div class="pbc-field-label">
                            <span>افکت</span>
                            <select class="pbc-select" id="pbcPageLoadingEffect">
                                @foreach([
                                    'fade' => 'محو شدن', 'bottom' => 'پائین', 'top' => 'بالا',
                                    'left' => 'چپ', 'right' => 'راست', 'circle' => 'دایره',
                                    'center-h' => 'وسط افقی', 'center-v' => 'وسط عمودی',
                                    'polygon-1' => 'چند ضلعی ۱', 'polygon-2' => 'چند ضلعی ۲',
                                    'polygon-3' => 'چند ضلعی ۳', 'polygon-4' => 'چند ضلعی ۴',
                                    'polygon-5' => 'چند ضلعی ۵',
                                ] as $effectVal => $effectLabel)
                                    <option value="{{ $effectVal }}" @selected($settings['page_loading_effect'] === $effectVal)>{{ $effectLabel }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="pbc-field">
                        <div class="pbc-field-label">
                            <span>نوع</span>
                            <select class="pbc-select" id="pbcPageLoadingType">
                                @foreach(['image' => 'تصویر', 'percentage' => 'درصد', 'custom' => 'کل دلخواه'] as $typeVal => $typeLabel)
                                    <option value="{{ $typeVal }}" @selected($settings['page_loading_type'] === $typeVal)>{{ $typeLabel }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    {{-- این صفحه‌ی مستقل media picker واقعی آرت‌منتور رو نداره
                         (همون محدودیت مستندشده‌ی فیلد «تصویر پس‌زمینه»‌ی
                         پاپ‌آپ GSE) — به‌جاش «بارگذاری» یک `<input type=file>`
                         واقعی رو باز می‌کنه و فایل انتخابی رو با FileReader
                         به data-URI تبدیل می‌کنه (بدون نیاز به endpoint سرور
                         جدید) — برای گرافیک‌های کوچیک بارگذاری (اسپینر/آیکون)
                         کاملاً واقعی و کاربردیه، نه صرفاً نمایشی. --}}
                    <div class="pbc-field" id="pbcPageLoadingImageField" style="{{ $settings['page_loading_type'] === 'image' ? '' : 'display:none' }}">
                        <label class="pb-label" style="display:block;margin:0 0 8px;color:#cfd6df;font-size:13px">تصویر</label>
                        <div style="display:flex;align-items:center;gap:8px">
                            <button type="button" class="pbc-btn-small" id="pbcPageLoadingImagePick">بارگذاری</button>
                            <input type="file" id="pbcPageLoadingImageFile" accept="image/*" style="display:none">
                            <input type="text" class="pbc-color-hex" id="pbcPageLoadingImageUrl" style="flex:1" placeholder="آدرس تصویر" value="{{ $settings['page_loading_image'] }}">
                        </div>
                    </div>

                    <div class="pbc-section-bar"><span>طرح</span> <i class="fa-solid fa-palette"></i></div>
                    <div class="pbc-grid">
                        <div class="pbc-tile" id="pbcOpenPageLoadingLoaderStyle"><i class="fa-solid fa-spinner"></i><span>بارگذاری صفحه</span></div>
                        <div class="pbc-tile" id="pbcOpenPageLoadingBgStyle"><i class="fa-regular fa-square"></i><span>پس‌زمینه</span></div>
                    </div>
                </div>
            </div>

            {{-- ═══ سطح ۳ — عمومی ‹ صفحه خطا ۴۰۴ (Capture #198) ═══
                 یادداشت راهنما (طبق مرجع Xtra — توضیح در بالای همین فایل
                 که مکانیزم واقعی این پروژه فرق داره، همچنان صادقه) +
                 ۳ فیلد واقعی: «عنوان» (غیرقابل‌ویرایش، همیشه ۴۰۴ — دقیقاً
                 مثل مرجع که این باکس رو غیرفعال/خاکستری نشون می‌داد)،
                 «توضیحات» و «دکمه» که این‌بار برخلاف نوار کناری/ابزارک‌ها
                 واقعاً به `errors/404.blade.php` همین قالب وصل شدن (چون
                 اون فایل از قبل وجود داره و متن/دکمه‌اش قبلاً هاردکد بود). --}}
            <div class="pbc-page" data-page="general-404">
                <div class="pbc-crumb" data-goto="general"><i class="ti ti-arrow-big-right-lines"></i><span>صفحه خطا ۴۰۴</span></div>
                <p class="pbc-info-note">
                    برای استفاده از یک صفحه ۴۰۴ سفارشی، صفحه جدیدی با عنوان
                    «۴۰۴» و نامک (slug) «page-404» ایجاد کنید و آن را به
                    صورت پیش‌نویس ذخیره نمایید.
                </p>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>عنوان</span>
                        <input type="text" class="pbc-color-hex" value="۴۰۴" disabled style="flex:none;width:90px;text-align:center;opacity:.6;cursor:not-allowed">
                    </div>
                </div>

                <div class="pbc-field">
                    <label class="pb-label" style="display:block;margin:0 0 8px;color:#cfd6df;font-size:13px">توضیحات</label>
                    <textarea class="pbc-color-hex" id="pbc404Description" rows="3" style="width:100%;resize:vertical;text-align:right;min-height:70px">{{ $settings['page_404_description'] }}</textarea>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>دکمه</span>
                        <input type="text" class="pbc-color-hex" id="pbc404ButtonText" style="flex:1;max-width:160px" value="{{ $settings['page_404_button_text'] }}">
                    </div>
                </div>
            </div>

            {{-- ═══ سطح ۳ — عمومی ‹ آیکون‌های اشتراک‌گذاری (Capture #83) ═══ --}}
            <div class="pbc-page" data-page="general-share-icons">
                <div class="pbc-crumb" data-goto="general"><i class="ti ti-arrow-big-right-lines"></i><span>آیکون‌های اشتراک‌گذاری</span></div>

                <div class="pbc-field">
                    <label class="pb-label" style="display:block;margin:0 0 4px;color:#cfd6df;font-size:13px">نوع پست</label>
                    <div class="pbc-check-cols">
                        <div>
                            @foreach(['post' => 'Post', 'product' => 'Product', 'portfolio' => 'Portfolio'] as $ptKey => $ptLabel)
                                <label class="pbc-check-row"><span>{{ $ptLabel }}</span><input type="checkbox" class="pbc-checkbox" data-share-post-type="{{ $ptKey }}" {{ in_array($ptKey, $settings['share_post_types']) ? 'checked' : '' }}></label>
                            @endforeach
                        </div>
                        <div>
                            @foreach(['page' => 'Page', 'download' => 'Download'] as $ptKey => $ptLabel)
                                <label class="pbc-check-row"><span>{{ $ptLabel }}</span><input type="checkbox" class="pbc-checkbox" data-share-post-type="{{ $ptKey }}" {{ in_array($ptKey, $settings['share_post_types']) ? 'checked' : '' }}></label>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="pbc-field">
                    <label class="pb-label" style="display:block;margin:0 0 4px;color:#cfd6df;font-size:13px">آیکون‌های اشتراک‌گذاری</label>
                    <div class="pbc-icons-grid">
                        @foreach([
                            'facebook' => 'فیسبوک', 'pinterest' => 'پینترست', 'delicious' => 'دلیشس',
                            'whatsapp' => 'واتساپ', 'telegram' => 'تلگرام', 'instagram' => 'اینستاگرام',
                            'tiktok' => 'تیک‌تاک', 'twitter' => 'X (توئیتر)', 'reddit' => 'ردیت',
                            'linkedin' => 'لینکدین', 'aparat' => 'آپارات', 'youtube' => 'یوتیوب',
                            'email' => 'ایمیل', 'print' => 'چاپ', 'shortlink' => 'لینک کوتاه',
                        ] as $iconKey => $iconLabel)
                            <label class="pbc-check-row"><span>{{ $iconLabel }}</span><input type="checkbox" class="pbc-checkbox" data-share-icon="{{ $iconKey }}" {{ in_array($iconKey, $settings['share_icons_enabled']) ? 'checked' : '' }}></label>
                        @endforeach
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>عنوان</span>
                        <input type="text" class="pbc-color-hex" id="pbcShareTitle" style="flex:1;max-width:160px" value="{{ $settings['share_title'] }}">
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>حالت رنگ</span>
                        <select class="pbc-select" id="pbcShareColorMode">
                            @foreach([
                                'disabled' => 'غیرفعال', 'primary' => 'رنگ اصلی', 'color' => 'رنگ',
                                'primary-hover' => 'رنگ‌های اصلی در هاور', 'primary-bg' => 'رنگ اصلی پس‌زمینه',
                                'primary-bg-hover' => 'رنگ اصلی پس‌زمینه در هاور',
                            ] as $cmVal => $cmLabel)
                                <option value="{{ $cmVal }}" @selected($settings['share_color_mode'] === $cmVal)>{{ $cmLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>عنوان درون خطی</span>
                        <label class="pbc-switch">
                            <input type="checkbox" id="pbcShareInlineTitleEnabled" {{ $settings['share_inline_title_enabled'] ? 'checked' : '' }}>
                            <span class="pbc-switch-track"></span>
                        </label>
                    </div>
                </div>

                <div class="pbc-section-bar"><span>طرح</span> <i class="fa-solid fa-palette"></i></div>
                <div class="pbc-grid">
                    <div class="pbc-tile" id="pbcOpenShareTitleStyle"><i class="fa-solid fa-heading"></i><span>عنوان</span></div>
                    <div class="pbc-tile" id="pbcOpenShareContainerStyle"><i class="fa-regular fa-square"></i><span>کانتینر</span></div>
                    <div class="pbc-tile" id="pbcOpenShareIconsStyle"><i class="fa-solid fa-share-nodes"></i><span>آیکون‌ها</span></div>
                    <div class="pbc-tile" id="pbcOpenShareInlineTitleStyle" style="{{ $settings['share_inline_title_enabled'] ? '' : 'display:none' }}"><i class="fa-solid fa-text-width"></i><span>عنوان درون خطی</span></div>
                </div>
            </div>

            {{-- ═══ سطح ۳ — عمومی ‹ برچسب سفید (Capture #83 ادامه) ═══
                 فقط UI+ذخیره؛ اعمال واقعی (مخفی‌کردن واقعی منوها/ویدیوهای
                 پنل ادمین) خارج از scope همین کار — طبق توضیح بالای همین
                 فایل. علامت سوال هم طبق قانون سراسری این پنل حذف شد. --}}
            <div class="pbc-page" data-page="general-white-label">
                <div class="pbc-crumb" data-goto="general"><i class="ti ti-arrow-big-right-lines"></i><span>برچسب سفید</span></div>

                <div class="pbc-field">
                    <label class="pb-label" style="display:block;margin:0 0 4px;color:#cfd6df;font-size:13px">غیرفعال کردن ویژگی‌ها</label>
                    @foreach (\App\Http\Controllers\Admin\BootstrapCustomizerController::WHITE_LABEL_TOGGLES as $wlKey => $wlLabel)
                        <div class="pbc-field-label" style="margin-bottom:0;padding:6px 0">
                            <span>{{ $wlLabel }}</span>
                            <label class="pbc-switch">
                                <input type="checkbox" data-wl-toggle="{{ $wlKey }}" {{ $settings['wl_' . $wlKey] ? 'checked' : '' }}>
                                <span class="pbc-switch-track"></span>
                            </label>
                        </div>
                    @endforeach
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>تائیده گرفتن ادمین</span>
                        <label class="pbc-switch">
                            <input type="checkbox" id="pbcWlAdminConfirmation" {{ $settings['wl_admin_confirmation_enabled'] ? 'checked' : '' }}>
                            <span class="pbc-switch-track"></span>
                        </label>
                    </div>
                </div>

                <div class="pbc-field">
                    <label class="pb-label" style="display:block;margin:0 0 8px;color:#cfd6df;font-size:13px">آیکون منو</label>
                    <div style="display:flex;align-items:center;gap:8px">
                        <button type="button" class="pbc-btn-small" id="pbcWlMenuIconPick">بارگذاری</button>
                        <input type="file" id="pbcWlMenuIconFile" accept="image/*" style="display:none">
                        <input type="text" class="pbc-color-hex" id="pbcWlMenuIconUrl" style="flex:1" value="{{ $settings['wl_menu_icon'] }}">
                    </div>
                </div>

                <div class="pbc-field">
                    <label class="pb-label" style="display:block;margin:0 0 8px;color:#cfd6df;font-size:13px">لوگو صفحه خوش آمد گویی</label>
                    <div style="display:flex;align-items:center;gap:8px">
                        <button type="button" class="pbc-btn-small" id="pbcWlWelcomeLogoPick">بارگذاری</button>
                        <input type="file" id="pbcWlWelcomeLogoFile" accept="image/*" style="display:none">
                        <input type="text" class="pbc-color-hex" id="pbcWlWelcomeLogoUrl" style="flex:1" value="{{ $settings['wl_welcome_logo'] }}">
                    </div>
                </div>

                <p class="pbc-warning-note">هشدار: اگر تنظیمات زیر را تغییر دهید، فایل style.css در چایلدتم ریست و بازنویسی خواهد شد.</p>

                <div class="pbc-field">
                    <label class="pb-label" style="display:block;margin:0 0 8px;color:#cfd6df;font-size:13px">نام قالب</label>
                    <input type="text" class="pbc-color-hex" id="pbcWlThemeName" style="width:100%" value="{{ $settings['wl_theme_name'] }}">
                </div>

                <div class="pbc-field">
                    <label class="pb-label" style="display:block;margin:0 0 8px;color:#cfd6df;font-size:13px">توضیحات</label>
                    <input type="text" class="pbc-color-hex" id="pbcWlThemeDescription" style="width:100%" value="{{ $settings['wl_theme_description'] }}">
                </div>

                <div class="pbc-field">
                    <label class="pb-label" style="display:block;margin:0 0 8px;color:#cfd6df;font-size:13px">تصویر قالب</label>
                    <div style="display:flex;align-items:center;gap:8px">
                        <button type="button" class="pbc-btn-small" id="pbcWlThemeImagePick">بارگذاری</button>
                        <input type="file" id="pbcWlThemeImageFile" accept="image/*" style="display:none">
                        <input type="text" class="pbc-color-hex" id="pbcWlThemeImageUrl" style="flex:1" value="{{ $settings['wl_theme_image'] }}">
                    </div>
                </div>

                <div class="pbc-section-bar"><span>جزئیات افزونه هسته</span> <i class="fa-solid fa-plug"></i></div>

                <div class="pbc-field">
                    <label class="pb-label" style="display:block;margin:0 0 8px;color:#cfd6df;font-size:13px">نام</label>
                    <input type="text" class="pbc-color-hex" id="pbcWlPluginName" style="width:100%" value="{{ $settings['wl_plugin_name'] }}">
                </div>

                <div class="pbc-field">
                    <label class="pb-label" style="display:block;margin:0 0 8px;color:#cfd6df;font-size:13px">توضیحات</label>
                    <input type="text" class="pbc-color-hex" id="pbcWlPluginDescription" style="width:100%" value="{{ $settings['wl_plugin_description'] }}">
                </div>

                <div class="pbc-section-bar"><span>نویسنده و لینک</span> <i class="fa-solid fa-user"></i></div>

                <div class="pbc-field">
                    <label class="pb-label" style="display:block;margin:0 0 8px;color:#cfd6df;font-size:13px">نام</label>
                    <input type="text" class="pbc-color-hex" id="pbcWlAuthorName" style="width:100%" value="{{ $settings['wl_author_name'] }}">
                </div>

                <div class="pbc-field">
                    <label class="pb-label" style="display:block;margin:0 0 8px;color:#cfd6df;font-size:13px">لینک</label>
                    <input type="text" class="pbc-color-hex" id="pbcWlAuthorLink" style="width:100%;direction:ltr;text-align:left" value="{{ $settings['wl_author_link'] }}">
                </div>
            </div>

            {{-- ═══ سطح ۳ — عمومی ‹ ماوس جادویی (Capture — «شکل اولیه») ═══
                 طبق تصریح کاربر: این فقط «شکل اولیه»‌ست — فقط دراپ‌داون
                 (غیرفعال + ۷ نوع)، پیش‌فرض غیرفعال. هر «نوع» توضیحات/
                 دسترسی‌های انحصاری خودش رو داره که با انتخاب، پنجره‌ی
                 مخصوص خودش باز می‌شه — ولی محتوای اون ۷ پنجره هنوز توسط
                 کاربر مشخص نشده، پس فقط انتخاب/ذخیره + یک یادداشت صادقانه
                 («این بخش هنوز...») وقتی نوعی غیر از غیرفعال انتخاب بشه. --}}
            <div class="pbc-page" data-page="general-magic-mouse">
                <div class="pbc-crumb" data-goto="general"><i class="ti ti-arrow-big-right-lines"></i><span>ماوس جادویی</span></div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>ماوس جادویی</span>
                        <select class="pbc-select" id="pbcMagicMouseType">
                            <option value="disabled" @selected($settings['magic_mouse_type'] === 'disabled')>~ غیرفعال ~</option>
                            @for ($i = 1; $i <= 7; $i++)
                                <option value="type-{{ $i }}" @selected($settings['magic_mouse_type'] === 'type-' . $i)>نوع {{ $i }}</option>
                            @endfor
                        </select>
                    </div>
                </div>

                {{-- برای نوع‌های ۲ تا ۷ که کاربر هنوز اسکرین‌شاتشون رو
                     نفرستاده، همون یادداشت صادقانه‌ی قبلی. --}}
                {{-- هر ۷ نوع الان محتوای واقعی دارن، پس این یادداشت
                     همیشه مخفیه — عنصر رو حذف نکردم چون اگه در آینده
                     نوع جدیدی (فرضاً نوع ۸) بدون محتوا اضافه بشه، همون
                     مکانیزم قبلی (در JS) دوباره به‌کارش می‌گیره. --}}
                <p class="pbc-placeholder-note" id="pbcMagicMouseNote" style="display:none">
                    تنظیمات اختصاصی این نوع طبق اسکرین‌شات بعدی شما ساخته می‌شه.
                </p>

                {{-- ═══ «ماوس جادویی ‹ نوع ۱» — محتوای واقعی، طبق عکس مرجع ═══ --}}
                <div id="pbcMagicMouseType1Panel" style="{{ $settings['magic_mouse_type'] === 'type-1' ? '' : 'display:none' }}">
                    <div class="pbc-field">
                        <div class="pbc-field-label">
                            <span>مخفی کردن نشانگر پیش‌فرض</span>
                            <label class="pbc-switch">
                                <input type="checkbox" id="pbcMm1HideDefaultCursor" {{ $settings['mm1_hide_default_cursor'] ? 'checked' : '' }}>
                                <span class="pbc-switch-track"></span>
                            </label>
                        </div>
                    </div>

                    <div class="pbc-field">
                        <div class="pbc-field-label">
                            <span>رنگ معکوس</span>
                            <label class="pbc-switch">
                                <input type="checkbox" id="pbcMm1InverseColor" {{ $settings['mm1_inverse_color'] ? 'checked' : '' }}>
                                <span class="pbc-switch-track"></span>
                            </label>
                        </div>
                    </div>

                    <div class="pbc-field">
                        <label class="pb-label" style="display:flex;align-items:center;gap:4px;margin:0 0 4px;color:#6b7686;font-size:11px"><i class="fa-solid fa-circle" style="font-size:5px"></i> آخرین روشن است</label>
                        <div class="pbc-check-cols">
                            <div>
                                @foreach([
                                    'logo' => 'لوگو', 'buttons' => 'دکمه‌ها', 'header-buttons' => 'دکمه‌های سربرگ',
                                    'menu-icon' => 'آیکون منو', 'cart-icon' => 'آیکون سبد خرید', 'compare-icon' => 'آیکون مقایسه',
                                    'back-to-top-icon' => 'آیکون بازگشت به بالا', 'carousel-arrow' => 'پیکان چرخ فلک',
                                ] as $elKey => $elLabel)
                                    <label class="pbc-check-row"><span>{{ $elLabel }}</span><input type="checkbox" class="pbc-checkbox" data-mm1-element="{{ $elKey }}" {{ in_array($elKey, $settings['mm1_elements']) ? 'checked' : '' }}></label>
                                @endforeach
                            </div>
                            <div>
                                @foreach([
                                    'all-links' => 'همه پیوندها', 'social-networks' => 'شبکه‌های اجتماعی', 'menu-items' => 'موارد منو',
                                    'search-icon' => 'آیکون جستجو', 'wishlist-icon' => 'آیکون علاقمندی‌ها',
                                    'quick-contact' => 'تماس سریع', 'custom-class' => 'کلاس دلخواه',
                                ] as $elKey => $elLabel)
                                    <label class="pbc-check-row"><span>{{ $elLabel }}</span><input type="checkbox" class="pbc-checkbox" data-mm1-element="{{ $elKey }}" {{ in_array($elKey, $settings['mm1_elements']) ? 'checked' : '' }}></label>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div class="pbc-field">
                        <div class="pbc-field-label">
                            <span>حلقه داخلی</span>
                            <button type="button" class="pbc-color-swatch-optional" id="pbcMm1InnerRingColor"></button>
                        </div>
                    </div>
                    <div class="pbc-field">
                        <div class="pbc-field-label">
                            <span>دایره بیرونی</span>
                            <button type="button" class="pbc-color-swatch-optional" id="pbcMm1OuterCircleColor"></button>
                        </div>
                    </div>
                    <div class="pbc-field">
                        <div class="pbc-field-label">
                            <span>در هاور</span>
                            <button type="button" class="pbc-color-swatch-optional" id="pbcMm1HoverColor"></button>
                        </div>
                    </div>

                    <div class="pbc-field">
                        <div class="pbc-check-cols">
                            <div><label class="pbc-check-row"><span>دایره بیرونی</span><input type="checkbox" class="pbc-checkbox" id="pbcMm1OuterCircleEnabled" {{ $settings['mm1_outer_circle_enabled'] ? 'checked' : '' }}></label></div>
                            <div><label class="pbc-check-row"><span>حلقه داخلی</span><input type="checkbox" class="pbc-checkbox" id="pbcMm1InnerRingEnabled" {{ $settings['mm1_inner_ring_enabled'] ? 'checked' : '' }}></label></div>
                        </div>
                        <div class="pbc-check-cols" style="margin-top:4px">
                            <div></div>
                            <div><label class="pbc-check-row"><span>در هاور</span><input type="checkbox" class="pbc-checkbox" id="pbcMm1HoverEnabled" {{ $settings['mm1_hover_enabled'] ? 'checked' : '' }}></label></div>
                        </div>
                    </div>
                </div>

                {{-- «ماوس جادویی ‹ نوع‌های ساده» (۲،۳،۴،۵،۶،۷) — طبق عکس‌های
                     ۸۷/۸۸/۸۹ کاربر: همه یک سوییچ «مخفی کردن نشانگر
                     پیش‌فرض» دارن، ولی تعداد باکس رنگشون فرق می‌کنه
                     (نوع۴=۰، نوع۷=۱، بقیه=۲) — یک حلقه‌ی مشترک با تعداد
                     رنگ پویا از `MAGIC_MOUSE_SIMPLE_TYPES`، نه ۶ بلوک
                     تکراری. --}}
                @foreach (\App\Http\Controllers\Admin\BootstrapCustomizerController::MAGIC_MOUSE_SIMPLE_TYPES as $mmN => $mmColorCount)
                    <div id="pbcMagicMouseType{{ $mmN }}Panel" style="{{ $settings['magic_mouse_type'] === 'type-' . $mmN ? '' : 'display:none' }}">
                        <div class="pbc-field">
                            <div class="pbc-field-label">
                                <span>مخفی کردن نشانگر پیش‌فرض</span>
                                <label class="pbc-switch">
                                    <input type="checkbox" id="pbcMm{{ $mmN }}HideDefaultCursor" {{ $settings['mm' . $mmN . '_hide_default_cursor'] ? 'checked' : '' }}>
                                    <span class="pbc-switch-track"></span>
                                </label>
                            </div>
                        </div>
                        @for ($mmC = 1; $mmC <= $mmColorCount; $mmC++)
                            <div class="pbc-field">
                                <div class="pbc-field-label">
                                    <span>رنگ {{ $mmC }}</span>
                                    <button type="button" class="pbc-color-swatch-optional" id="pbcMm{{ $mmN }}Color{{ $mmC }}"></button>
                                </div>
                            </div>
                        @endfor
                    </div>
                @endforeach
            </div>

            {{-- ═══ سطح ۳ — عمومی ‹ پیغام کوکی ═══
                 طبق عکس کاربر: فقط یک دراپ‌داون (غیرفعال + ۵ موقعیت)،
                 پیش‌فرض غیرفعال. علامت سوال طبق قانون سراسری این پنل حذف
                 شد. --}}
            <div class="pbc-page" data-page="general-cookie-notice">
                <div class="pbc-crumb" data-goto="general"><i class="ti ti-arrow-big-right-lines"></i><span>پیغام کوکی</span></div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>پیغام کوکی</span>
                        <select class="pbc-select" id="pbcCookieNoticePosition">
                            @foreach([
                                'disabled' => '~ غیرفعال ~', 'bottom-left' => 'پایین چپ', 'bottom-center' => 'پایین وسط',
                                'bottom-right' => 'پایین راست', 'top-left' => 'بالا چپ', 'top-right' => 'بالا راست',
                            ] as $cnVal => $cnLabel)
                                <option value="{{ $cnVal }}" @selected($settings['cookie_notice_position'] === $cnVal)>{{ $cnLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <p class="pbc-placeholder-note" id="pbcCookieNoticeNote" style="{{ $settings['cookie_notice_position'] === 'disabled' ? 'display:none' : '' }}">
                    تنظیمات اختصاصی متن/دکمه‌ی پیغام کوکی طبق اسکرین‌شات بعدی شما ساخته می‌شه.
                </p>
            </div>

            {{-- ═══ سطح ۳ — عمومی ‹ کدهای دلخواه ═══
                 ⚠️ طبق تأیید صریح کاربر (چون این پروژه از قبل یک صفحه‌ی
                 مستقل و کاملاً فعال «CSS اضافی» با پیش‌نمایش زنده داره):
                 هر ۴ فیلد این صفحه Setting کاملاً جدا و مستقل از
                 `bootstrap_theme_custom_css`ی «CSS اضافی» هستن — هر دو
                 مستقل روی سایت واقعی اعمال می‌شن (نه جایگزین هم). --}}
            <div class="pbc-page" data-page="general-custom-codes">
                <div class="pbc-crumb" data-goto="general"><i class="ti ti-arrow-big-right-lines"></i><span>کدهای دلخواه</span></div>

                <p class="pbc-info-note">بروزرسانی‌های CSS های سفارشی به‌صورت زنده — سایر گزینه‌ها نیاز به ذخیره و بستن دارند.</p>

                <div class="pbc-field">
                    <label class="pb-label" style="display:block;margin:0 0 8px;color:#cfd6df;font-size:13px">کد CSS دلخواه</label>
                    <textarea class="pbc-color-hex" id="pbcCustomCodesCss" rows="6" style="width:100%;resize:vertical;text-align:left;direction:ltr;font-family:monospace;min-height:110px">{{ $settings['custom_codes_css'] }}</textarea>
                </div>

                <div class="pbc-field">
                    <label class="pb-label" style="display:block;margin:0 0 8px;color:#cfd6df;font-size:13px">کد JS دلخواه</label>
                    <textarea class="pbc-color-hex" id="pbcCustomCodesJs" rows="6" style="width:100%;resize:vertical;text-align:left;direction:ltr;font-family:monospace;min-height:110px">{{ $settings['custom_codes_js'] }}</textarea>
                </div>

                <div class="pbc-field">
                    <label class="pb-label" style="display:block;margin:0 0 8px;color:#cfd6df;font-size:13px">قبل از بسته شدن تگ &lt;/head&gt;</label>
                    <textarea class="pbc-color-hex" id="pbcCustomCodesBeforeHead" rows="6" style="width:100%;resize:vertical;text-align:left;direction:ltr;font-family:monospace;min-height:110px">{{ $settings['custom_codes_before_head'] }}</textarea>
                </div>

                <div class="pbc-field">
                    <label class="pb-label" style="display:block;margin:0 0 8px;color:#cfd6df;font-size:13px">قبل از بسته شدن تگ &lt;/body&gt;</label>
                    <textarea class="pbc-color-hex" id="pbcCustomCodesBeforeBody" rows="6" style="width:100%;resize:vertical;text-align:left;direction:ltr;font-family:monospace;min-height:110px">{{ $settings['custom_codes_before_body'] }}</textarea>
                </div>
            </div>

            {{-- ═══ سطح ۳ — عمومی ‹ برچسب‌های سئو و عنوان ═══
                 طبق عکس کاربر: ۳ دراپ‌داون تگ HTML + سوییچ «متا تگ‌های
                 سئو» (پیش‌فرض **فعال**، برخلاف اکثر سوییچ‌های این پنل) +
                 دو textarea که فقط وقتی سوییچ فعاله نشون داده می‌شن.
                 علامت سوال طبق قانون سراسری این پنل حذف شد. --}}
            @php
                $seoTagOptions = ['h1' => 'H1', 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4', 'h5' => 'H5', 'h6' => 'H6', 'p' => 'P', 'div' => 'Div'];
            @endphp
            <div class="pbc-page" data-page="general-seo-labels">
                <div class="pbc-crumb" data-goto="general"><i class="ti ti-arrow-big-right-lines"></i><span>برچسب‌های سئو و عنوان</span></div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>عنوان صفحه</span>
                        <select class="pbc-select" id="pbcSeoPageTitleTag">
                            @foreach($seoTagOptions as $stVal => $stLabel)
                                <option value="{{ $stVal }}" @selected($settings['seo_page_title_tag'] === $stVal)>{{ $stLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>عنوان ابزارک‌ها</span>
                        <select class="pbc-select" id="pbcSeoWidgetsTitleTag">
                            @foreach($seoTagOptions as $stVal => $stLabel)
                                <option value="{{ $stVal }}" @selected($settings['seo_widgets_title_tag'] === $stVal)>{{ $stLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>عنوان ابزارک‌های فوتر</span>
                        <select class="pbc-select" id="pbcSeoFooterWidgetsTitleTag">
                            @foreach($seoTagOptions as $stVal => $stLabel)
                                <option value="{{ $stVal }}" @selected($settings['seo_footer_widgets_title_tag'] === $stVal)>{{ $stLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>متا تگ‌های سئو</span>
                        <label class="pbc-switch">
                            <input type="checkbox" id="pbcSeoMetaTagsEnabled" {{ $settings['seo_meta_tags_enabled'] ? 'checked' : '' }}>
                            <span class="pbc-switch-track"></span>
                        </label>
                    </div>
                </div>

                <div id="pbcSeoMetaFields" style="{{ $settings['seo_meta_tags_enabled'] ? '' : 'display:none' }}">
                    <div class="pbc-field">
                        <label class="pb-label" style="display:block;margin:0 0 8px;color:#cfd6df;font-size:13px">توضیحات کوتاه</label>
                        <textarea class="pbc-color-hex" id="pbcSeoShortDescription" rows="4" style="width:100%;resize:vertical;min-height:80px">{{ $settings['seo_short_description'] }}</textarea>
                    </div>
                    <div class="pbc-field">
                        <label class="pb-label" style="display:block;margin:0 0 8px;color:#cfd6df;font-size:13px">کلید واژه‌ها</label>
                        <textarea class="pbc-color-hex" id="pbcSeoKeywords" rows="4" style="width:100%;resize:vertical;min-height:80px">{{ $settings['seo_keywords'] }}</textarea>
                    </div>
                </div>
            </div>

            {{-- ═══ سطح ۳ — عمومی ‹ سرعت و عملکرد ═══
                 طبق تصریح کاربر: کادر طلایی مرجع در واقع ۳ پاراگراف
                 هشدار داره (نه فقط متن کوتاهی که در عکس دیده می‌شه) —
                 با همون سبک `.pbc-warning-note` که تا الان برای اخطارها
                 استفاده کردیم (نه `.pbc-info-note` آبی). --}}
            <div class="pbc-page" data-page="general-speed">
                <div class="pbc-crumb" data-goto="general"><i class="ti ti-arrow-big-right-lines"></i><span>سرعت و عملکرد</span></div>

                <p class="pbc-warning-note">
                    با فعال کردن اجزای تأخیر رندر، سرعت وب‌سایت خود را بهبود بخشید. این بهینه‌سازی‌ها از بارگذاری عناصر سنگین DOM تا زمان تعامل کاربر جلوگیری می‌کنند تا حجم صفحه و اندازه DOM مرورگر کاهش یابد.
                    <br><br>
                    ⚠️ توجه: برخی از عناصر سازنده صفحه یا سایر افزونه‌هایی که به رندر استاندارد DOM متکی هستند، ممکن است با قالب‌های تأخیر رندر تداخل داشته باشند. پس از فعال‌سازی، صفحات خود را آزمایش کنید تا از سازگاری کامل آنها اطمینان حاصل شود.
                    <br><br>
                    ⚠️ هشدار: اگر هر عنصری حاوی محتوای مهم سئو (مانند عناوین، متن، فهرست‌ها یا تصاویر) است، آن فیلد گزینه را غیرفعال نگه دارید.
                </p>

                <div class="pbc-field">
                    <label class="pb-label" style="display:block;margin:0 0 4px;color:#cfd6df;font-size:13px">اجزای تأخیر رندر</label>
                    <p class="pbc-field-hint" style="margin:0 0 8px">برای عملکرد بهینه، همه گزینه‌ها را فعال نگه دارید.</p>
                    @foreach (\App\Http\Controllers\Admin\BootstrapCustomizerController::SPEED_DELAY_TOGGLES as $sdKey => $sdLabel)
                        <label class="pbc-check-row"><span>{{ $sdLabel }}</span><input type="checkbox" class="pbc-checkbox" data-speed-delay-toggle="{{ $sdKey }}" {{ $settings['speed_delay_' . $sdKey] ? 'checked' : '' }}></label>
                    @endforeach
                </div>

                <div class="pbc-section-bar"><span>تنظیمات بیشتر</span> <i class="fa-solid fa-gauge-high"></i></div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>Cache Widgets</span>
                        <label class="pbc-switch">
                            <input type="checkbox" id="pbcSpeedCacheWidgetsEnabled" {{ $settings['speed_cache_widgets_enabled'] ? 'checked' : '' }}>
                            <span class="pbc-switch-track"></span>
                        </label>
                    </div>
                </div>
            </div>

            {{-- ═══ سطح ۱ — تایپوگرافی ═══
                 «کل سایت»/«عنوان‌ها»/«لینک‌ها» همون هدف‌های موجود GSE رو
                 reuse می‌کنن (روی `data-gse-open`، نه id تکراری —
                 توضیح در GSE_TARGETS جاوااسکریپت). ۸ کاشی دیگه
                 (منوها/H1..H6/پاراگراف‌ها) هدف‌های تازه‌ان، هرکدوم با
                 سلکتور واقعی و بی‌ابهام. دو کارت «افزودن فونت» فقط
                 UI+ذخیره‌ی یک آیتم تکی هستن (نه repeater چندتایی — عکس
                 مرجع فقط یک کارت «در حال افزودن» نشون داد). --}}
            <div class="pbc-page" data-page="typography">
                <div class="pbc-crumb" data-goto="root"><i class="ti ti-arrow-big-right-lines"></i><span>تایپوگرافی</span></div>

                <div class="pbc-info-note">در اینجا می‌توانید خانواده فونت و سبک‌ تایپوگرافی را شخصی‌سازی کنید.</div>

                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="whole-site"><i class="ti ti-app-window"></i><span>کل سایت</span></div>
                    <div class="pbc-tile" id="pbcOpenMenusStyle"><i class="fa-solid fa-bars"></i><span>منوها</span></div>
                    <div class="pbc-tile" data-gse-open="headings"><i class="fa-solid fa-heading"></i><span>عنوان‌ها</span></div>
                    <div class="pbc-tile" id="pbcOpenH1Style"><span class="pbc-tile-htag">H1</span><span>H1</span></div>
                    <div class="pbc-tile" id="pbcOpenH2Style"><span class="pbc-tile-htag">H2</span><span>H2</span></div>
                    <div class="pbc-tile" id="pbcOpenH3Style"><span class="pbc-tile-htag">H3</span><span>H3</span></div>
                    <div class="pbc-tile" id="pbcOpenH4Style"><span class="pbc-tile-htag">H4</span><span>H4</span></div>
                    <div class="pbc-tile" id="pbcOpenH5Style"><span class="pbc-tile-htag">H5</span><span>H5</span></div>
                    <div class="pbc-tile" id="pbcOpenH6Style"><span class="pbc-tile-htag">H6</span><span>H6</span></div>
                    <div class="pbc-tile" id="pbcOpenParagraphsStyle"><i class="fa-solid fa-paragraph"></i><span>پاراگراف‌ها</span></div>
                    <div class="pbc-tile" data-gse-open="links"><i class="fa-solid fa-link"></i><span>لینک‌ها</span></div>
                </div>

                <div class="pbc-section-bar"><span>افزودن فونت‌های دلخواه</span> <i class="fa-solid fa-pen-nib"></i></div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>بارگذاری فونت‌های دلخواه</span>
                        <button type="button" class="pbc-btn-small" id="pbcTypoAddCustomFontBtn"><i class="fa-solid fa-plus"></i> افزودن</button>
                    </div>
                </div>
                <div class="pbc-font-card" id="pbcTypoCustomFontCard" style="display:none">
                    <div class="pbc-font-card-header">
                        <span>در حال افزودن</span>
                        <div class="pbc-font-card-header-icons">
                            <button type="button" id="pbcTypoCustomFontClose" title="بستن"><i class="fa-solid fa-xmark"></i></button>
                            <button type="button" title="کپی"><i class="fa-regular fa-copy"></i></button>
                            <button type="button" id="pbcTypoCustomFontCollapse" title="جمع‌کردن"><i class="fa-solid fa-chevron-up"></i></button>
                            <button type="button" title="جابه‌جایی"><i class="fa-solid fa-bars"></i></button>
                        </div>
                    </div>
                    <div class="pbc-font-card-body" id="pbcTypoCustomFontBody">
                        <div class="pbc-field-label" style="margin-bottom:10px">
                            <span>نام CSS فونت</span>
                            <input type="text" class="pbc-color-hex" id="pbcTypoFontName" style="flex:1;max-width:160px" value="{{ $settings['typo_custom_font_name'] }}">
                        </div>
                        @foreach ([
                            ['fmt' => 'otf', 'accept' => '.otf'],
                            ['fmt' => 'ttf', 'accept' => '.ttf'],
                            ['fmt' => 'woff', 'accept' => '.woff'],
                            ['fmt' => 'woff2', 'accept' => '.woff2'],
                            ['fmt' => 'svg', 'accept' => '.svg'],
                        ] as $ff)
                            @php $ffPascal = ucfirst($ff['fmt']); @endphp
                            <div class="pbc-field-label" style="margin-bottom:10px">
                                <span>{{ $ff['fmt'] }}</span>
                                <div style="display:flex;align-items:center;gap:6px;flex:1;max-width:190px;margin-right:10px">
                                    <button type="button" class="pbc-btn-small" id="pbcTypoFont{{ $ffPascal }}Pick">بارگذاری</button>
                                    <input type="file" id="pbcTypoFont{{ $ffPascal }}File" accept="{{ $ff['accept'] }}" style="display:none">
                                    <input type="text" class="pbc-color-hex" id="pbcTypoFont{{ $ffPascal }}Url" style="flex:1;min-width:0" placeholder="فایلی انتخاب نشده" value="{{ $settings['typo_custom_font_' . $ff['fmt']] }}">
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>افزودن فونت به ویرایشگر وردپرس</span>
                        <button type="button" class="pbc-btn-small" id="pbcTypoAddWpFontBtn"><i class="fa-solid fa-plus"></i> افزودن</button>
                    </div>
                </div>
                <div class="pbc-font-card" id="pbcTypoWpFontCard" style="display:none">
                    <div class="pbc-font-card-header">
                        <span>در حال افزودن</span>
                        <div class="pbc-font-card-header-icons">
                            <button type="button" id="pbcTypoWpFontClose" title="بستن"><i class="fa-solid fa-xmark"></i></button>
                            <button type="button" title="کپی"><i class="fa-regular fa-copy"></i></button>
                            <button type="button" id="pbcTypoWpFontCollapse" title="جمع‌کردن"><i class="fa-solid fa-chevron-up"></i></button>
                            <button type="button" title="جابه‌جایی"><i class="fa-solid fa-bars"></i></button>
                        </div>
                    </div>
                    <div class="pbc-font-card-body" id="pbcTypoWpFontBody">
                        <div class="pbc-field-label">
                            <span>خانواده فونت</span>
                            <div style="display:flex;align-items:center;gap:6px;flex:1;max-width:190px;margin-right:10px">
                                <span class="pbc-btn-small" style="cursor:default"><i class="fa-regular fa-folder-open"></i></span>
                                <input type="text" class="pbc-color-hex" id="pbcTypoWpFontFamily" style="flex:1;min-width:0" value="{{ $settings['typo_wp_editor_font_family'] }}">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="pbc-section-bar"><span>تنظیمات بیشتر</span> <i class="fa-solid fa-font"></i></div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>غیرفعال کردن فونت‌های گوگل</span>
                        <label class="pbc-switch">
                            <input type="checkbox" id="pbcTypoDisableGoogleFonts" {{ $settings['typo_disable_google_fonts'] ? 'checked' : '' }}>
                            <span class="pbc-switch-track"></span>
                        </label>
                    </div>
                </div>
            </div>

            {{-- ═══ سطح ۱ — تنظیمات صفحه خانه (Capture163) ═══
                 دقیقاً معادل «Reading Settings»ی وردپرس. برخلاف وردپرس
                 (که با دو برگه‌ی seed‌شده‌ی «خانه»/«وبلاگ» نصب می‌شه)، این
                 پروژه چنین برگه‌های پیش‌فرضی نداره — پس دو دراپ‌داون
                 پیش‌فرضشون خالی («~ انتخاب ~») می‌مونه، نه یک برگه‌ی جعلی؛
                 متن راهنمای بالا هم دقیقاً همین پیش‌نیاز رو توضیح می‌ده
                 («ابتدا نیاز به ایجاد دو برگه دارید»). --}}
            @php
                $renderHomePageOptions = function ($currentValue) use ($settings) {
                    $html = '<option value=""' . ($currentValue === '' ? ' selected' : '') . '>~ انتخاب ~</option>';
                    foreach ($settings['home_pages'] as $p) {
                        $val = 'page:' . $p->id;
                        $html .= '<option value="' . $val . '"' . ($currentValue === $val ? ' selected' : '') . '>' . e($p->title) . '</option>';
                    }
                    return $html;
                };
            @endphp
            <div class="pbc-page" data-page="home-settings">
                <div class="pbc-crumb" data-goto="root"><i class="ti ti-arrow-big-right-lines"></i><span>تنظیمات صفحه خانه</span></div>

                <p class="pbc-info-note">
                    می‌توانید انتخاب کنید که چه چیزی در صفحه خانه سایت‌تان نمایش
                    داده شود. آن می‌تواند نوشته‌ها در ترتیب زمانی معکوس (بلاگ
                    کلاسیک)، یا برگه ایستا/ثابت باشد. برای تنظیم یک صفحه خانه
                    ایستا، ابتدا نیاز به ایجاد دو برگه دارید. یکی صفحه خانه
                    خواهد شد، و دیگری جایی که نوشته‌های شما نمایش داده خواهد شد.
                </p>

                <div class="pbc-section-title">صفحه اصلی شما نمایش داده می‌شود</div>
                <div style="padding:0 16px 12px">
                    <label class="pbc-home-radio-row">
                        <input type="radio" name="pbcHomeDisplayRadio" value="latest-posts" {{ $settings['home_display'] === 'latest-posts' ? 'checked' : '' }}>
                        <span>آخرین نوشته‌های شما</span>
                    </label>
                    <label class="pbc-home-radio-row">
                        <input type="radio" name="pbcHomeDisplayRadio" value="static-page" {{ $settings['home_display'] === 'static-page' ? 'checked' : '' }}>
                        <span>برگه ایستا</span>
                    </label>
                </div>

                <div id="pbcHomeStaticFields" style="{{ $settings['home_display'] === 'static-page' ? '' : 'display:none' }}">
                    <div class="pbc-field">
                        <div class="pbc-field-label">
                            <span>صفحه نخست</span>
                            <select class="pbc-select" id="pbcHomeFrontPageSelect">{!! $renderHomePageOptions($settings['home_front_page']) !!}</select>
                        </div>
                        <a href="{{ route('admin.pages.create') }}" target="_blank" rel="noopener" class="pbc-add-page-link">+ افزودن برگه جدید</a>
                    </div>
                    <div class="pbc-field">
                        <div class="pbc-field-label">
                            <span>برگه نوشته‌ها</span>
                            <select class="pbc-select" id="pbcHomePostsPageSelect">{!! $renderHomePageOptions($settings['home_posts_page']) !!}</select>
                        </div>
                        <a href="{{ route('admin.pages.create') }}" target="_blank" rel="noopener" class="pbc-add-page-link">+ افزودن برگه جدید</a>
                    </div>
                </div>
            </div>

            {{-- ═══ سطح ۱ — CSS اضافی ═══ --}}
            <div class="pbc-page" data-page="extra-css">
                <div class="pbc-crumb" data-goto="root"><i class="ti ti-arrow-big-right-lines"></i><span>CSS اضافی</span></div>
                <p class="pbc-field-hint" style="padding:0 16px 10px">
                    این کدها مستقیماً به تمام صفحات قالب بوت‌استرپ اضافه می‌شن —
                    نیازی به تگ &lt;style&gt; نیست، فقط خودِ قوانین CSS رو بنویسید.
                </p>
                <div class="pbc-css-editor-wrap">
                    <textarea id="pbcCustomCssTextarea">{{ $settings['custom_css'] }}</textarea>
                </div>
            </div>

            {{-- ═══ صفحه‌ی placeholder برای هر بخش هنوز-نساخته ═══ --}}
            <div class="pbc-page" data-page="placeholder">
                <div class="pbc-crumb" id="pbcPlaceholderBack"><i class="ti ti-arrow-big-right-lines"></i><span id="pbcPlaceholderTitle"></span></div>
                <p class="pbc-placeholder-note">این بخش هنوز طبق اسکرین‌شات‌های بعدی شما ساخته می‌شه.</p>
            </div>

        </div>

        <div class="pbc-devices">
            <button type="button" class="pbc-device-btn is-active" data-device="desktop" title="دسکتاپ"><i class="ti ti-device-imac"></i></button>
            <button type="button" class="pbc-device-btn" data-device="tablet" title="تبلت"><i class="ti ti-device-tablet"></i></button>
            <button type="button" class="pbc-device-btn" data-device="mobile" title="موبایل"><i class="ti ti-device-mobile"></i></button>
        </div>
    </aside>

    <div class="pbc-preview-wrap" id="pbcPreviewWrap">
        <iframe id="pbc-preview" src="{{ url('/') }}" title="پیش‌نمایش زنده"></iframe>
    </div>

    {{-- ═══ پاپ‌آپ «استایل کلی سایت» — پورت مستقیم و ۱۰۰٪ شبیه به پاپ‌آپ
         عمومی partStyleEditor در ArtMentor (کد آن پورت شد، نه بازسازی)،
         با ۲ تفاوتِ خواسته‌شده‌ی صریح کاربر: بدون تب «شناور» (هاور) و بدون
         بخش «نمایش و موقعیت» (که فقط برای یک المان مشخص معنی داره، نه
         کل بدنه‌ی سایت). چون این صفحه Alpine ندارد، باز/بسته/رندر با
         وانیلا جاوااسکریپت در resources/js/bootstrap-customizer.js انجام
         می‌شود — همان معماری مستقلِ خودِ این صفحه. ═══ --}}
    <div id="gseOverlay">
        <div id="gseCard">
            <div id="gseHeader" style="display:flex;align-items:center;justify-content:space-between;padding:10px 18px;border-bottom:1px solid #e5e7eb;flex-shrink:0;background:#fff;cursor:move">
                {{-- هدف‌هایی بدون حالت هاور («کل سایت»/«تصاویر») فقط یک
                     عنوان ساده نشون می‌دن؛ هدف‌هایی با هاور («دکمه‌ها») به‌جاش
                     همون جفت‌دکمه‌ی عادی/شناور رو نشون می‌دن — عیناً پاپ‌آپ
                     محصولات حرفه‌ای آرت‌منتور (پاسخ دکمه‌ی «عادی» همیشه اسمِ
                     خودِ هدفه، نه یک متن ثابت). --}}
                <span id="gseTitle" style="font-size:13px;font-weight:700;color:#1e293b">استایل کلی سایت</span>
                <div class="pb-state-tabs" id="gseStateTabs" style="display:none;flex:1;max-width:200px;margin-inline-end:12px">
                    <button type="button" data-gse-state-btn="normal" id="gseStateNormalBtn"></button>
                    <button type="button" data-gse-state-btn="hover" id="gseStateHoverBtn">شناور</button>
                </div>
                <div style="display:flex;align-items:center;gap:6px">
                    <div class="pb-part-bp-row">
                        <button type="button" class="pb-part-bp-btn is-active" data-gse-bp="desktop" title="دسکتاپ"><i class="ti ti-device-desktop" aria-hidden="true"></i></button>
                        <button type="button" class="pb-part-bp-btn" data-gse-bp="tablet" title="تبلت"><i class="ti ti-device-ipad-horizontal" aria-hidden="true"></i></button>
                        <button type="button" class="pb-part-bp-btn" data-gse-bp="mobile" title="موبایل"><i class="ti ti-device-mobile" aria-hidden="true"></i></button>
                    </div>
                    {{-- «پاپ‌آپ ID» (Capture253) — فقط برای هدف‌های idPopup:true
                         و فقط تا وقتی به حالت کامل سوییچ نشده، نمایان می‌شه. --}}
                    <div id="gseIdPopupHeaderExtra" style="display:none;align-items:center;gap:4px">
                        <button type="button" id="gseIdPopupResetBtn" style="background:none;border:none;cursor:pointer;padding:6px;color:#6b7280;border-radius:6px;line-height:1" title="بازنشانی">
                            <i class="fa-solid fa-arrows-rotate" style="font-size:15px" aria-hidden="true"></i>
                        </button>
                        <button type="button" id="gseIdPopupEyeBtn" style="background:none;border:none;cursor:pointer;padding:6px;color:#6b7280;border-radius:6px;line-height:1" title="فعال‌سازی استایل کامل">
                            <i class="fa-regular fa-eye" style="font-size:15px" aria-hidden="true"></i>
                        </button>
                    </div>
                    <button type="button" id="gseCloseBtn" style="background:none;border:none;cursor:pointer;padding:6px;color:#6b7280;border-radius:6px;line-height:1" title="بستن">
                        <i class="fa-solid fa-xmark" style="font-size:18px" aria-hidden="true"></i>
                    </button>
                </div>
            </div>

            {{-- «پاپ‌آپ ID» (Capture253) — حالت اولیه‌ی ساده‌ی هدف‌های
                 idPopup:true (شاخص/جداکننده‌منو/شاخص‌داخلی). دقیقاً کپیِ
                 اولین ردیف آکاردئون «تایپوگرافی» (رنگ+اندازه‌فونت+نوع‌فونت
                 — بدون دکمه‌ی فولدر انتخاب فونت نصب‌شده، طبق ساده‌سازیِ
                 گزارش‌شده) + کل آکاردئون «فضای فاصله» (پدینگ/مارجین) —
                 عمداً همون `data-gse-*` attribute ها، تا مستقیم روی همون
                 داده‌ی `typography.color/fontSize/fontFamily` و
                 `spacing.padding/margin` بشینه (نه یک ساختار داده‌ی جدا). --}}
            <div id="gseIdSimplePanel" style="display:none;padding:6px 18px 18px">
                <textarea class="pb-input" rows="2" style="width:100%;resize:vertical;margin-bottom:10px" placeholder="متن دلخواه شاخص" data-gse-field="customText"></textarea>
                <div class="pbc-field-label" style="margin-bottom:14px">
                    <span>آیکون دلخواه</span>
                    <button type="button" id="gseIdCustomIconBtn" style="width:32px;height:32px;border:1px solid #e5e7eb;border-radius:6px;background:#fff;color:#6b7280;cursor:pointer;display:flex;align-items:center;justify-content:center"><i class="fa-regular fa-image"></i></button>
                </div>
                <div class="pb-accordion-header" data-gse-accordion="idPopupCustomize">
                    <span>تغییرپذیری</span><span class="gse-chevron">▲</span>
                </div>
                <div class="pb-accordion-body" data-gse-body="idPopupCustomize" style="display:block">
                    <div style="display:flex;align-items:flex-start;gap:8px;margin-bottom:4px">
                        <div style="width:32px;flex-shrink:0">
                            <label class="pb-label" style="margin:0 0 4px;font-size:10px;text-align:center">رنگ</label>
                            <button type="button" class="pb-color-preview pb-color-preview-sm" style="margin:0 auto" data-gse-color="typography.color"></button>
                        </div>
                        <div style="width:64px;flex-shrink:0">
                            <label class="pb-label" style="margin:0 0 4px;font-size:10px">اندازه فونت</label>
                            <input type="number" class="pb-input" style="width:100%;padding:2px 4px;font-size:11px;height:24px" min="0" data-gse-size-num="typography.fontSize">
                        </div>
                        <div style="flex:1;min-width:0">
                            <label class="pb-label" style="margin:0 0 4px;font-size:10px">نوع فونت</label>
                            <input type="text" class="pb-input" placeholder="اسم فونت را تایپ کنید" data-gse-field="typography.fontFamily">
                        </div>
                    </div>
                </div>
                <div class="pb-accordion-header" data-gse-accordion="idPopupSpacing" style="margin-top:8px">
                    <span>فضا و فاصله</span><span class="gse-chevron">▲</span>
                </div>
                <div class="pb-accordion-body" data-gse-body="idPopupSpacing" style="display:block">
                    <div class="pb-field gse-spacing-row" data-gse-spacing="padding" style="display:flex;align-items:center;justify-content:space-between;gap:10px">
                        <div style="text-align:right;flex-shrink:0">
                            <label class="pb-label" style="margin:0">پدینگ</label>
                            <div style="font-size:10px;color:#9ca3af;margin-top:2px">فضای خالی داخلی</div>
                        </div>
                        <div style="display:flex;align-items:flex-start;gap:6px">
                            <div style="width:58px;flex-shrink:0"><div style="display:flex;align-items:center;gap:3px;margin-bottom:4px"><i class="mdi mdi-chevron-up" style="font-size:12px;color:#9ca3af" aria-hidden="true"></i><input type="number" class="pb-input" min="0" style="width:100%;padding:2px 4px;font-size:11px;height:24px" data-gse-spacing-side="top"></div><input type="range" class="pb-slider" min="0" max="200" style="width:100%" data-gse-spacing-range-side="top"></div>
                            <div style="width:58px;flex-shrink:0"><div style="display:flex;align-items:center;gap:3px;margin-bottom:4px"><i class="mdi mdi-chevron-right" style="font-size:12px;color:#9ca3af" aria-hidden="true"></i><input type="number" class="pb-input" min="0" style="width:100%;padding:2px 4px;font-size:11px;height:24px" data-gse-spacing-side="right"></div><input type="range" class="pb-slider" min="0" max="200" style="width:100%" data-gse-spacing-range-side="right"></div>
                            <div style="width:58px;flex-shrink:0"><div style="display:flex;align-items:center;gap:3px;margin-bottom:4px"><i class="mdi mdi-chevron-down" style="font-size:12px;color:#9ca3af" aria-hidden="true"></i><input type="number" class="pb-input" min="0" style="width:100%;padding:2px 4px;font-size:11px;height:24px" data-gse-spacing-side="bottom"></div><input type="range" class="pb-slider" min="0" max="200" style="width:100%" data-gse-spacing-range-side="bottom"></div>
                            <div style="width:58px;flex-shrink:0"><div style="display:flex;align-items:center;gap:3px;margin-bottom:4px"><i class="mdi mdi-chevron-left" style="font-size:12px;color:#9ca3af" aria-hidden="true"></i><input type="number" class="pb-input" min="0" style="width:100%;padding:2px 4px;font-size:11px;height:24px" data-gse-spacing-side="left"></div><input type="range" class="pb-slider" min="0" max="200" style="width:100%" data-gse-spacing-range-side="left"></div>
                            <button class="pb-link-btn" data-gse-spacing-link title="اتصال/جدا کردن"><i class="mdi mdi-vector-link" aria-hidden="true"></i></button>
                        </div>
                    </div>
                    <div class="pb-field gse-spacing-row" data-gse-spacing="margin" style="display:flex;align-items:center;justify-content:space-between;gap:10px;margin-top:8px">
                        <div style="text-align:right;flex-shrink:0">
                            <label class="pb-label" style="margin:0">حاشیه</label>
                            <div style="font-size:10px;color:#9ca3af;margin-top:2px">فضای خالی خارجی</div>
                        </div>
                        <div style="display:flex;align-items:flex-start;gap:6px">
                            <div style="width:58px;flex-shrink:0"><div style="display:flex;align-items:center;gap:3px;margin-bottom:4px"><i class="mdi mdi-chevron-up" style="font-size:12px;color:#9ca3af" aria-hidden="true"></i><input type="number" class="pb-input" min="0" style="width:100%;padding:2px 4px;font-size:11px;height:24px" data-gse-spacing-side="top"></div><input type="range" class="pb-slider" min="0" max="200" style="width:100%" data-gse-spacing-range-side="top"></div>
                            <div style="width:58px;flex-shrink:0"><div style="display:flex;align-items:center;gap:3px;margin-bottom:4px"><i class="mdi mdi-chevron-right" style="font-size:12px;color:#9ca3af" aria-hidden="true"></i><input type="number" class="pb-input" min="0" style="width:100%;padding:2px 4px;font-size:11px;height:24px" data-gse-spacing-side="right"></div><input type="range" class="pb-slider" min="0" max="200" style="width:100%" data-gse-spacing-range-side="right"></div>
                            <div style="width:58px;flex-shrink:0"><div style="display:flex;align-items:center;gap:3px;margin-bottom:4px"><i class="mdi mdi-chevron-down" style="font-size:12px;color:#9ca3af" aria-hidden="true"></i><input type="number" class="pb-input" min="0" style="width:100%;padding:2px 4px;font-size:11px;height:24px" data-gse-spacing-side="bottom"></div><input type="range" class="pb-slider" min="0" max="200" style="width:100%" data-gse-spacing-range-side="bottom"></div>
                            <div style="width:58px;flex-shrink:0"><div style="display:flex;align-items:center;gap:3px;margin-bottom:4px"><i class="mdi mdi-chevron-left" style="font-size:12px;color:#9ca3af" aria-hidden="true"></i><input type="number" class="pb-input" min="0" style="width:100%;padding:2px 4px;font-size:11px;height:24px" data-gse-spacing-side="left"></div><input type="range" class="pb-slider" min="0" max="200" style="width:100%" data-gse-spacing-range-side="left"></div>
                            <button class="pb-link-btn" data-gse-spacing-link title="اتصال/جدا کردن"><i class="mdi mdi-vector-link" aria-hidden="true"></i></button>
                        </div>
                    </div>
                </div>
            </div>

            <div id="gseAccordionsWrap" style="flex:1;overflow-y:auto;padding:6px 18px 18px">

                {{-- ۱. تایپوگرافی --}}
                <div class="pb-accordion-header" data-gse-accordion="typography">
                    <span>تایپوگرافی</span><span class="gse-chevron">▼</span>
                </div>
                <div class="pb-accordion-body" data-gse-body="typography" style="display:none">
                    <div style="display:flex;align-items:flex-start;gap:8px;margin-bottom:4px">
                        <div style="width:32px;flex-shrink:0">
                            <label class="pb-label" style="margin:0 0 4px;font-size:10px;text-align:center">رنگ</label>
                            <button type="button" class="pb-color-preview pb-color-preview-sm" style="margin:0 auto" data-gse-color="typography.color"></button>
                        </div>
                        <div style="width:64px;flex-shrink:0">
                            <label class="pb-label" style="margin:0 0 4px;font-size:10px">اندازه فونت</label>
                            <input type="number" class="pb-input" style="width:100%;padding:2px 4px;font-size:11px;height:24px" min="0" data-gse-size-num="typography.fontSize">
                        </div>
                        <div style="flex:1;min-width:0">
                            <label class="pb-label" style="margin:0 0 4px;font-size:10px">نوع فونت</label>
                            <input type="text" class="pb-input" placeholder="اسم فونت را تایپ کنید" data-gse-field="typography.fontFamily">
                        </div>
                        <div style="flex-shrink:0;position:relative">
                            <label class="pb-label" style="margin:0 0 4px;font-size:10px;visibility:hidden">.</label>
                            <button type="button" title="انتخاب از فهرست فونت‌های نصب‌شده" id="gseFontMenuBtn" style="width:26px;height:26px;border:1px solid #e5e7eb;border-radius:6px;background:#fff;color:#6b7280;cursor:pointer;display:flex;align-items:center;justify-content:center">
                                <i class="mdi mdi-folder-open-outline" aria-hidden="true"></i>
                            </button>
                            <div id="gseFontMenu" style="display:none;position:absolute;top:100%;left:0;margin-top:4px;background:#fff;border:1px solid #e5e7eb;border-radius:8px;box-shadow:0 8px 24px rgba(0,0,0,.12);z-index:20;min-width:160px;max-height:220px;overflow-y:auto;padding:4px"></div>
                        </div>
                    </div>
                    <div style="padding:0 2px">
                        <input type="range" class="pb-slider" min="0" max="200" style="width:100%" data-gse-size-range="typography.fontSize">
                    </div>
                    <div style="text-align:center;margin:2px 0 6px">
                        <button type="button" id="gseTypoAdvToggle" style="background:none;border:none;cursor:pointer;color:#9ca3af;padding:2px">
                            <i class="mdi mdi-chevron-down" aria-hidden="true"></i>
                        </button>
                    </div>
                    <div id="gseTypoAdv" style="display:none">
                        <div style="display:grid;grid-template-columns:repeat(6,1fr);gap:4px;margin-bottom:6px">
                            <button type="button" class="gse-typo-icon" data-gse-typo-icon="align" title="تراز" style="height:32px;border:1px solid #e5e7eb;border-radius:6px;background:#fff;color:#6b7280;cursor:pointer"><i class="mdi mdi-format-align-center" aria-hidden="true"></i></button>
                            <button type="button" class="gse-typo-icon" data-gse-typo-icon="fontWeight" title="وزن فونت" style="height:32px;border:1px solid #e5e7eb;border-radius:6px;background:#fff;color:#6b7280;cursor:pointer"><i class="mdi mdi-format-bold" aria-hidden="true"></i></button>
                            <button type="button" class="gse-typo-icon" data-gse-typo-icon="fontStyle" title="سبک فونت" style="height:32px;border:1px solid #e5e7eb;border-radius:6px;background:#fff;color:#6b7280;cursor:pointer"><i class="mdi mdi-format-italic" aria-hidden="true"></i></button>
                            <button type="button" class="gse-typo-icon" data-gse-typo-icon="textTransform" title="تبدیل حروف" style="height:32px;border:1px solid #e5e7eb;border-radius:6px;background:#fff;color:#6b7280;cursor:pointer"><i class="mdi mdi-format-letter-case" aria-hidden="true"></i></button>
                            <button type="button" class="gse-typo-icon" data-gse-typo-icon="lineHeight" title="ارتفاع خط" style="height:32px;border:1px solid #e5e7eb;border-radius:6px;background:#fff;color:#6b7280;cursor:pointer"><i class="mdi mdi-format-line-spacing" aria-hidden="true"></i></button>
                            <button type="button" class="gse-typo-icon" data-gse-typo-icon="letterSpacing" title="فاصله حروف" style="height:32px;border:1px solid #e5e7eb;border-radius:6px;background:#fff;color:#6b7280;cursor:pointer"><i class="mdi mdi-format-letter-spacing" aria-hidden="true"></i></button>
                        </div>
                        <div id="gseTypoAlign" class="pb-btn-group gse-typo-panel" style="display:none;margin-bottom:8px">
                            <button type="button" data-gse-btn="typography.align" data-gse-val="">هیچ</button>
                            <button type="button" data-gse-btn="typography.align" data-gse-val="left">چپ</button>
                            <button type="button" data-gse-btn="typography.align" data-gse-val="right">راست</button>
                            <button type="button" data-gse-btn="typography.align" data-gse-val="center">وسط</button>
                            <button type="button" data-gse-btn="typography.align" data-gse-val="justify">تراز</button>
                        </div>
                        <select id="gseTypoWeight" class="pb-input pb-select gse-typo-panel" style="display:none;width:100%;margin-bottom:8px" data-gse-select="typography.fontWeight">
                            <option value="">هیچ</option>
                            <option value="100">۱۰۰ | نازک</option>
                            <option value="200">۲۰۰ | خیلی سبک</option>
                            <option value="300">۳۰۰ | سبک</option>
                            <option value="400">۴۰۰ | عادی</option>
                            <option value="500">۵۰۰ | متوسط</option>
                            <option value="600">۶۰۰ | نیمه ضخیم</option>
                            <option value="700">۷۰۰ | ضخیم</option>
                            <option value="800">۸۰۰ | خیلی ضخیم</option>
                            <option value="900">۹۰۰ | شدیداً ضخیم</option>
                        </select>
                        <div id="gseTypoFontStyle" class="pb-btn-group gse-typo-panel" style="display:none;margin-bottom:8px">
                            <button type="button" data-gse-btn="typography.fontStyle" data-gse-val="">پیش‌فرض</button>
                            <button type="button" data-gse-btn="typography.fontStyle" data-gse-val="italic">کج</button>
                            <button type="button" data-gse-btn="typography.fontStyle" data-gse-val="oblique">مورب</button>
                        </div>
                        <div id="gseTypoTransform" class="pb-btn-group gse-typo-panel" style="display:none;margin-bottom:8px">
                            <button type="button" data-gse-btn="typography.textTransform" data-gse-val="">هیچ</button>
                            <button type="button" data-gse-btn="typography.textTransform" data-gse-val="uppercase">حروف بزرگ</button>
                            <button type="button" data-gse-btn="typography.textTransform" data-gse-val="lowercase">حروف کوچک</button>
                            <button type="button" data-gse-btn="typography.textTransform" data-gse-val="capitalize">اول بزرگ</button>
                        </div>
                        <div id="gseTypoLineHeight" class="gse-typo-panel" style="display:none;align-items:center;gap:6px;margin-bottom:8px">
                            <input type="range" class="pb-slider" min="0" max="100" step="0.1" style="flex:1" data-gse-size-range="typography.lineHeight">
                            <input type="number" class="pb-input" step="0.1" style="width:56px;padding:2px 4px;font-size:11px;height:24px" data-gse-size-num="typography.lineHeight">
                        </div>
                        <div id="gseTypoLetterSpacing" class="gse-typo-panel" style="display:none;align-items:center;gap:6px;margin-bottom:8px">
                            <input type="range" class="pb-slider" min="0" max="50" step="0.1" style="flex:1" data-gse-size-range="typography.letterSpacing">
                            <input type="number" class="pb-input" step="0.1" style="width:56px;padding:2px 4px;font-size:11px;height:24px" data-gse-size-num="typography.letterSpacing">
                        </div>
                    </div>
                </div>

                {{-- ۲. پس‌زمینه — طبق محدودیت این صفحه (بدون کتابخانه‌ی رسانه‌ی
                     ArtMentor)، «تصویر» با یک باکس آدرس ساده جایگزین شده،
                     نه دکمه‌ی مرور رسانه — تنها ساده‌سازی آگاهانه‌ی این پورت. --}}
                <div class="pb-accordion-header" data-gse-accordion="background" style="margin-top:8px">
                    <span>پس‌زمینه</span><span class="gse-chevron">▼</span>
                </div>
                <div class="pb-accordion-body" data-gse-body="background" style="display:none">
                    <div style="display:flex;align-items:flex-start;gap:8px;margin-bottom:4px">
                        <div style="flex:1;min-width:0">
                            <label class="pb-label" style="margin:0 0 4px;font-size:10px">آدرس تصویر</label>
                            <input type="text" class="pb-input" placeholder="https://…" data-gse-field="background.image">
                        </div>
                        <div style="flex-shrink:0">
                            <label class="pb-label" style="margin:0 0 4px;font-size:10px;text-align:center">رنگ</label>
                            <div style="display:flex;gap:4px">
                                <button type="button" class="pb-color-preview pb-color-preview-sm" data-gse-color="background.gradient.stops.0.color"></button>
                                <button type="button" class="pb-color-preview pb-color-preview-sm" data-gse-color="background.gradient.stops.1.color"></button>
                                <button type="button" class="pb-color-preview pb-color-preview-sm" data-gse-color="background.gradient.stops.2.color"></button>
                            </div>
                        </div>
                    </div>
                    <div style="text-align:center;margin:2px 0 6px">
                        <button type="button" id="gseBgAdvToggle" style="background:none;border:none;cursor:pointer;color:#9ca3af;padding:2px">
                            <i class="mdi mdi-chevron-down" aria-hidden="true"></i>
                        </button>
                    </div>
                    <div id="gseBgAdv" style="display:none;grid-template-columns:repeat(6,1fr);gap:6px">
                        <div>
                            <label class="pb-label" style="margin:0 0 4px;font-size:10px;text-align:center">Angle</label>
                            <input type="number" class="pb-input" style="width:100%;padding:2px 4px;font-size:11px;height:24px;text-align:center" min="0" max="360" data-gse-field="background.gradient.angle">
                        </div>
                        <div>
                            <label class="pb-label" style="margin:0 0 4px;font-size:10px;text-align:center">Size</label>
                            <select class="pb-input pb-select" style="width:100%;padding:2px;font-size:11px;height:24px" data-gse-select="background.size">
                                <option value="">~</option><option value="cover">cover</option><option value="contain">contain</option>
                            </select>
                        </div>
                        <div>
                            <label class="pb-label" style="margin:0 0 4px;font-size:10px;text-align:center">Mode</label>
                            <select class="pb-input pb-select" style="width:100%;padding:2px;font-size:11px;height:24px" data-gse-select="background.mode">
                                <option value="">~</option><option value="scroll">scroll</option><option value="fixed">fixed</option>
                            </select>
                        </div>
                        <div>
                            <label class="pb-label" style="margin:0 0 4px;font-size:10px;text-align:center">Position</label>
                            <select class="pb-input pb-select" style="width:100%;padding:2px;font-size:11px;height:24px" data-gse-select="background.position">
                                <option value="">~</option><option value="left top">left top</option><option value="center center">center center</option><option value="right bottom">right bottom</option>
                            </select>
                        </div>
                        <div>
                            <label class="pb-label" style="margin:0 0 4px;font-size:10px;text-align:center">Repeat</label>
                            <select class="pb-input pb-select" style="width:100%;padding:2px;font-size:11px;height:24px" data-gse-select="background.repeat">
                                <option value="">~</option><option value="repeat">Repeat</option><option value="no-repeat">No Repeat</option>
                            </select>
                        </div>
                        <div>
                            <label class="pb-label" style="margin:0 0 4px;font-size:10px;text-align:center">Priority</label>
                            <select class="pb-input pb-select" style="width:100%;padding:2px;font-size:11px;height:24px" data-gse-select="background.priority">
                                <option value="">~</option><option value="color">رنگ</option><option value="image">تصویر</option>
                            </select>
                        </div>
                    </div>
                </div>

                {{-- ۳. اندازه‌ها --}}
                <div class="pb-accordion-header" data-gse-accordion="sizes" style="margin-top:8px">
                    <span>اندازه‌ها</span><span class="gse-chevron">▼</span>
                </div>
                <div class="pb-accordion-body" data-gse-body="sizes" style="display:none">
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:10px">
                        <label class="pb-label" style="margin:0;white-space:nowrap;flex-shrink:0">طول و عرض</label>
                        <div style="display:flex;align-items:center;gap:10px">
                            <div style="width:78px;flex-shrink:0">
                                <div style="display:flex;align-items:center;gap:4px;margin-bottom:4px">
                                    <i class="mdi mdi-arrow-expand-horizontal" style="font-size:13px;color:#9ca3af" aria-hidden="true"></i>
                                    <input type="number" class="pb-input" min="0" style="width:100%;padding:2px 4px;font-size:11px;height:24px" data-gse-size-num="sizes.width">
                                </div>
                                <input type="range" class="pb-slider" min="0" max="1000" style="width:100%" data-gse-size-range="sizes.width">
                            </div>
                            <div style="width:78px;flex-shrink:0">
                                <div style="display:flex;align-items:center;gap:4px;margin-bottom:4px">
                                    <i class="mdi mdi-arrow-expand-vertical" style="font-size:13px;color:#9ca3af" aria-hidden="true"></i>
                                    <input type="number" class="pb-input" min="0" style="width:100%;padding:2px 4px;font-size:11px;height:24px" data-gse-size-num="sizes.height">
                                </div>
                                <input type="range" class="pb-slider" min="0" max="1000" style="width:100%" data-gse-size-range="sizes.height">
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ۴. فضای فاصله --}}
                <div class="pb-accordion-header" data-gse-accordion="spacing" style="margin-top:8px">
                    <span>فضای فاصله</span><span class="gse-chevron">▼</span>
                </div>
                <div class="pb-accordion-body" data-gse-body="spacing" style="display:none">
                    <div class="pb-field gse-spacing-row" data-gse-spacing="padding" style="display:flex;align-items:center;justify-content:space-between;gap:10px">
                        <div style="text-align:right;flex-shrink:0">
                            <label class="pb-label" style="margin:0">پدینگ</label>
                            <div style="font-size:10px;color:#9ca3af;margin-top:2px">فضای خالی داخلی</div>
                        </div>
                        <div style="display:flex;align-items:flex-start;gap:6px">
                            <div style="width:58px;flex-shrink:0"><div style="display:flex;align-items:center;gap:3px;margin-bottom:4px"><i class="mdi mdi-chevron-up" style="font-size:12px;color:#9ca3af" aria-hidden="true"></i><input type="number" class="pb-input" min="0" style="width:100%;padding:2px 4px;font-size:11px;height:24px" data-gse-spacing-side="top"></div><input type="range" class="pb-slider" min="0" max="200" style="width:100%" data-gse-spacing-range-side="top"></div>
                            <div style="width:58px;flex-shrink:0"><div style="display:flex;align-items:center;gap:3px;margin-bottom:4px"><i class="mdi mdi-chevron-right" style="font-size:12px;color:#9ca3af" aria-hidden="true"></i><input type="number" class="pb-input" min="0" style="width:100%;padding:2px 4px;font-size:11px;height:24px" data-gse-spacing-side="right"></div><input type="range" class="pb-slider" min="0" max="200" style="width:100%" data-gse-spacing-range-side="right"></div>
                            <div style="width:58px;flex-shrink:0"><div style="display:flex;align-items:center;gap:3px;margin-bottom:4px"><i class="mdi mdi-chevron-down" style="font-size:12px;color:#9ca3af" aria-hidden="true"></i><input type="number" class="pb-input" min="0" style="width:100%;padding:2px 4px;font-size:11px;height:24px" data-gse-spacing-side="bottom"></div><input type="range" class="pb-slider" min="0" max="200" style="width:100%" data-gse-spacing-range-side="bottom"></div>
                            <div style="width:58px;flex-shrink:0"><div style="display:flex;align-items:center;gap:3px;margin-bottom:4px"><i class="mdi mdi-chevron-left" style="font-size:12px;color:#9ca3af" aria-hidden="true"></i><input type="number" class="pb-input" min="0" style="width:100%;padding:2px 4px;font-size:11px;height:24px" data-gse-spacing-side="left"></div><input type="range" class="pb-slider" min="0" max="200" style="width:100%" data-gse-spacing-range-side="left"></div>
                            <button class="pb-link-btn" data-gse-spacing-link title="اتصال/جدا کردن"><i class="mdi mdi-vector-link" aria-hidden="true"></i></button>
                        </div>
                    </div>
                    <div class="pb-field gse-spacing-row" data-gse-spacing="margin" style="display:flex;align-items:center;justify-content:space-between;gap:10px;margin-top:8px">
                        <div style="text-align:right;flex-shrink:0">
                            <label class="pb-label" style="margin:0">مارجین</label>
                            <div style="font-size:10px;color:#9ca3af;margin-top:2px">فضای خالی خارجی</div>
                        </div>
                        <div style="display:flex;align-items:flex-start;gap:6px">
                            <div style="width:58px;flex-shrink:0"><div style="display:flex;align-items:center;gap:3px;margin-bottom:4px"><i class="mdi mdi-chevron-up" style="font-size:12px;color:#9ca3af" aria-hidden="true"></i><input type="number" class="pb-input" min="0" style="width:100%;padding:2px 4px;font-size:11px;height:24px" data-gse-spacing-side="top"></div><input type="range" class="pb-slider" min="0" max="200" style="width:100%" data-gse-spacing-range-side="top"></div>
                            <div style="width:58px;flex-shrink:0"><div style="display:flex;align-items:center;gap:3px;margin-bottom:4px"><i class="mdi mdi-chevron-right" style="font-size:12px;color:#9ca3af" aria-hidden="true"></i><input type="number" class="pb-input" min="0" style="width:100%;padding:2px 4px;font-size:11px;height:24px" data-gse-spacing-side="right"></div><input type="range" class="pb-slider" min="0" max="200" style="width:100%" data-gse-spacing-range-side="right"></div>
                            <div style="width:58px;flex-shrink:0"><div style="display:flex;align-items:center;gap:3px;margin-bottom:4px"><i class="mdi mdi-chevron-down" style="font-size:12px;color:#9ca3af" aria-hidden="true"></i><input type="number" class="pb-input" min="0" style="width:100%;padding:2px 4px;font-size:11px;height:24px" data-gse-spacing-side="bottom"></div><input type="range" class="pb-slider" min="0" max="200" style="width:100%" data-gse-spacing-range-side="bottom"></div>
                            <div style="width:58px;flex-shrink:0"><div style="display:flex;align-items:center;gap:3px;margin-bottom:4px"><i class="mdi mdi-chevron-left" style="font-size:12px;color:#9ca3af" aria-hidden="true"></i><input type="number" class="pb-input" min="0" style="width:100%;padding:2px 4px;font-size:11px;height:24px" data-gse-spacing-side="left"></div><input type="range" class="pb-slider" min="0" max="200" style="width:100%" data-gse-spacing-range-side="left"></div>
                            <button class="pb-link-btn" data-gse-spacing-link title="اتصال/جدا کردن"><i class="mdi mdi-vector-link" aria-hidden="true"></i></button>
                        </div>
                    </div>
                </div>

                {{-- ۵. حاشیه --}}
                <div class="pb-accordion-header" data-gse-accordion="border" style="margin-top:8px">
                    <span>حاشیه</span><span class="gse-chevron">▼</span>
                </div>
                <div class="pb-accordion-body" data-gse-body="border" style="display:none">
                    <div class="pb-field" style="display:flex;align-items:flex-start;gap:18px">
                        <div style="display:flex;align-items:center;gap:8px;width:170px;flex-shrink:0">
                            <label class="pb-label" style="margin:0;width:44px;flex-shrink:0;white-space:nowrap">طرح</label>
                            <select class="pb-input pb-select" style="width:auto;min-width:118px;flex-shrink:0" data-gse-select="border.type">
                                <option value="">پیش‌فرض</option>
                                <option value="solid">رنگ ثابت</option>
                                <option value="dotted">نقطه‌چین</option>
                                <option value="dashed">خط‌چین</option>
                                <option value="double">دوبل</option>
                                <option value="none">هیچکدام</option>
                            </select>
                        </div>
                        <div style="display:flex;align-items:flex-start;gap:8px">
                            <label class="pb-label" style="margin:0;width:36px;flex-shrink:0;white-space:nowrap">شعاع</label>
                            <div style="width:88px;flex-shrink:0">
                                <input type="number" class="pb-input" min="0" style="width:100%;padding:2px 4px;font-size:11px;height:24px;margin-bottom:4px" data-gse-size-num="border.radius">
                                <input type="range" class="pb-slider" min="0" max="200" style="width:100%" data-gse-size-range="border.radius">
                            </div>
                        </div>
                    </div>
                    <div class="pb-field" style="display:flex;align-items:flex-start;gap:18px;margin-top:6px">
                        <div style="display:flex;align-items:center;gap:8px;width:170px;flex-shrink:0">
                            <label class="pb-label" style="margin:0;width:44px;flex-shrink:0;white-space:nowrap">رنگ</label>
                            <button type="button" class="pb-color-preview" data-gse-color="border.color"></button>
                        </div>
                        <div style="display:flex;align-items:flex-start;gap:8px">
                            <label class="pb-label" style="margin:0;width:36px;flex-shrink:0;white-space:nowrap">ضخامت</label>
                            <div style="width:88px;flex-shrink:0">
                                <input type="number" class="pb-input" min="0" style="width:100%;padding:2px 4px;font-size:11px;height:24px;margin-bottom:4px" data-gse-size-num="border.width">
                                <input type="range" class="pb-slider" min="0" max="30" style="width:100%" data-gse-size-range="border.width">
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ۶. سایه جعبه --}}
                <div class="pb-accordion-header" data-gse-accordion="shadow" style="margin-top:8px">
                    <span>سایه جعبه</span><span class="gse-chevron">▼</span>
                </div>
                <div class="pb-accordion-body" data-gse-body="shadow" style="display:none">
                    <div style="display:flex;align-items:flex-start;gap:8px;margin-bottom:8px">
                        <div style="width:32px;flex-shrink:0">
                            <label class="pb-label" style="margin:0 0 4px;font-size:10px;text-align:center">رنگ</label>
                            <button type="button" class="pb-color-preview" style="margin:0 auto" data-gse-color="shadow.color"></button>
                        </div>
                        <div style="width:66px;flex-shrink:0">
                            <label class="pb-label" style="margin:0 0 4px;font-size:10px;text-align:center">گسترش</label>
                            <input type="number" class="pb-input" style="width:100%;padding:2px 4px;font-size:11px;height:24px;margin-bottom:4px" data-gse-plain="shadow.spread">
                            <input type="range" class="pb-slider" min="0" max="100" style="width:100%" data-gse-plain-range="shadow.spread">
                        </div>
                        <div style="width:66px;flex-shrink:0">
                            <label class="pb-label" style="margin:0 0 4px;font-size:10px;text-align:center">بلور</label>
                            <input type="number" class="pb-input" style="width:100%;padding:2px 4px;font-size:11px;height:24px;margin-bottom:4px" data-gse-plain="shadow.blur">
                            <input type="range" class="pb-slider" min="0" max="100" style="width:100%" data-gse-plain-range="shadow.blur">
                        </div>
                        <div style="width:66px;flex-shrink:0">
                            <label class="pb-label" style="margin:0 0 4px;font-size:10px;text-align:center">Y</label>
                            <input type="number" class="pb-input" style="width:100%;padding:2px 4px;font-size:11px;height:24px;margin-bottom:4px" data-gse-plain="shadow.y">
                            <input type="range" class="pb-slider" min="-100" max="100" style="width:100%" data-gse-plain-range="shadow.y">
                        </div>
                        <div style="width:66px;flex-shrink:0">
                            <label class="pb-label" style="margin:0 0 4px;font-size:10px;text-align:center">X</label>
                            <input type="number" class="pb-input" style="width:100%;padding:2px 4px;font-size:11px;height:24px;margin-bottom:4px" data-gse-plain="shadow.x">
                            <input type="range" class="pb-slider" min="-100" max="100" style="width:100%" data-gse-plain-range="shadow.x">
                        </div>
                    </div>
                    <div class="pb-field" style="display:flex;align-items:center;gap:8px">
                        <label class="pb-label" style="margin:0;width:44px;flex-shrink:0;white-space:nowrap">Inset</label>
                        <input type="checkbox" data-gse-checkbox="shadow.inset">
                    </div>
                </div>

                {{-- ۷. نمایش و موقعیت — فقط برای هدف‌هایی که hasDisplay دارن
                     (دکمه‌ها/تصاویر، نه کل سایت) نمایش داده می‌شه؛ عیناً
                     پورت‌شده از partStyleEditor آرت‌منتور (مکان/نمایش/شناور/
                     z-index/شفافیت/چرخش، همون رنج‌های اسلایدر مستندشده در
                     مرجع: چرخش -۳۶۰ تا ۳۶۰، شفافیت ۰ تا ۱ با گام ۰.۰۱). --}}
                <div id="gseDisplaySection">
                    <div class="pb-accordion-header" data-gse-accordion="display" style="margin-top:8px">
                        <span>نمایش و موقعیت</span><span class="gse-chevron">▼</span>
                    </div>
                    <div class="pb-accordion-body" data-gse-body="display" style="display:none">
                        <div style="display:flex;align-items:flex-start;gap:6px">
                            <div style="width:56px;flex-shrink:0">
                                <label class="pb-label" style="margin:0 0 4px;font-size:10px;display:block;text-align:center">مکان</label>
                                <select class="pb-input pb-select" style="width:100%;padding:0 2px;font-size:10px;height:24px" data-gse-select="display.position">
                                    <option value="">-</option>
                                    <option value="static">استاتیک</option>
                                    <option value="relative">وابسته</option>
                                    <option value="absolute">مطلق</option>
                                </select>
                            </div>
                            <div style="width:56px;flex-shrink:0">
                                <label class="pb-label" style="margin:0 0 4px;font-size:10px;display:block;text-align:center">نمایش</label>
                                <select class="pb-input pb-select" style="width:100%;padding:0 2px;font-size:10px;height:24px" data-gse-select="display.display">
                                    <option value="">-</option>
                                    <option value="none">هیچکدام</option>
                                    <option value="block">بلوک</option>
                                    <option value="inline">درون خط</option>
                                    <option value="inline-block">بلوک درون خطی</option>
                                    <option value="flex">فلکس</option>
                                    <option value="table">جدول</option>
                                    <option value="list-item">مورد لیست</option>
                                </select>
                            </div>
                            <div style="width:56px;flex-shrink:0">
                                <label class="pb-label" style="margin:0 0 4px;font-size:10px;display:block;text-align:center">شناور</label>
                                <select class="pb-input pb-select" style="width:100%;padding:0 2px;font-size:10px;height:24px" data-gse-select="display.float">
                                    <option value="">-</option>
                                    <option value="none">هیچکدام</option>
                                    <option value="left">چپ</option>
                                    <option value="right">راست</option>
                                </select>
                            </div>
                            <div style="width:56px;flex-shrink:0">
                                <label class="pb-label" style="margin:0 0 4px;font-size:10px;display:block;text-align:center">z-index</label>
                                <select class="pb-input pb-select" style="width:100%;padding:0 2px;font-size:10px;height:24px" data-gse-select="display.zIndex">
                                    <option value="">-</option>
                                    @foreach(['-2','-1','0','1','2','3','4','5','6','7','8','9','10','99','999','9999'] as $zv)
                                        <option value="{{ $zv }}">{{ $zv }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div style="width:56px;flex-shrink:0">
                                <label class="pb-label" style="margin:0 0 4px;font-size:10px;display:block;text-align:center">شفافیت</label>
                                <input type="number" class="pb-input" min="0" max="1" step="0.01" style="width:100%;padding:2px 4px;font-size:11px;height:24px;margin-bottom:4px" data-gse-plain="display.opacity">
                                <input type="range" class="pb-slider" min="0" max="1" step="0.01" style="width:100%" data-gse-plain-range="display.opacity">
                            </div>
                            <div style="width:56px;flex-shrink:0">
                                <label class="pb-label" style="margin:0 0 4px;font-size:10px;display:block;text-align:center">چرخش</label>
                                <div style="position:relative">
                                    <span style="position:absolute;top:1px;left:3px;font-size:9px;color:#9ca3af;pointer-events:none;line-height:1">°</span>
                                    <input type="number" class="pb-input" style="width:100%;padding:2px 4px 2px 13px;font-size:11px;height:24px;margin-bottom:4px" data-gse-plain="display.rotate">
                                </div>
                                <input type="range" class="pb-slider" min="-360" max="360" style="width:100%" data-gse-plain-range="display.rotate">
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ۸. CSS دلخواه --}}
                <div class="pb-accordion-header" data-gse-accordion="customCss" style="margin-top:8px">
                    <span>CSS دلخواه</span><span class="gse-chevron">▼</span>
                </div>
                <div class="pb-accordion-body" data-gse-body="customCss" style="display:none">
                    <textarea class="pb-input" rows="6" placeholder="selector { property: value; }"
                              style="resize:vertical;font-family:monospace;font-size:11px;min-height:120px"
                              data-gse-field="customCss"></textarea>
                </div>

            </div>
        </div>
    </div>
    <!-- /GLOBAL STYLE EDITOR MODAL -->

    {{-- ═══ انتخاب‌گر عمومی کتابخانه‌ی آیکون (Font Awesome) ═══
         طبق درخواست صریح کاربر («فونت‌هایی که روی آرت‌منتور داریم رو
         اینجا هم بیاریم») — پورت وانیلای همون مودال واقعی انتخاب‌گر
         آیکون ArtMentor (index.blade.php، `iconPicker.open`)، عیناً همون
         اسکلت بصری: زمینه‌ی تیره‌ی تمام‌صفحه + کارت سفید با هدر/جستجو/
         دسته‌بندی/گرید اسکرول‌شونده. یک نمونه‌ی مشترک برای کل صفحه —
         هر فیلد آیکونی (فعلاً فقط «شبکه‌های اجتماعی») با `openIconPicker`
         بازش می‌کنه. --}}
    <div id="pbcIconPickerOverlay" class="pbc-icon-picker-overlay">
        <div class="pbc-icon-picker-card">
            <div class="pbc-icon-picker-header">
                <span><i class="fa-solid fa-icons"></i> انتخاب آیکون</span>
                <button type="button" id="pbcIconPickerClose" title="بستن"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <div class="pbc-icon-picker-toolbar">
                <div style="position:relative">
                    <i class="fa-solid fa-magnifying-glass" style="position:absolute;right:10px;top:50%;transform:translateY(-50%);color:#9ca3af;font-size:12px;pointer-events:none"></i>
                    <input type="text" id="pbcIconPickerSearch" class="pbc-icon-picker-search" placeholder="جستجوی آیکون (مثال: star, home, user)...">
                </div>
                <div id="pbcIconPickerChips" class="pbc-icon-picker-chips"></div>
            </div>
            <div id="pbcIconPickerGrid" class="pbc-icon-picker-grid"></div>
        </div>
    </div>

    {{-- «ابزارک‌ها» ‹ ویرایشگر «متن»/«درباره ما»/«تبلیغات ساده» ‹ دکمه‌ی
         «بارگذاری»/«افزودن رسانه» — از همون پیکر مشترک رسانه‌ی کل پنل
         ادمین استفاده می‌کنه (Alpine.js از قبل روی این صفحه فعاله چون
         app.js آن را استارت می‌کند)، نه یک مکانیزم آپلود جدا.

         🐛 باگ واقعی پیدا و رفع شد (۲۰۲۶-۰۹-۱۹): این صفحه (بر خلاف بقیه‌ی
         پنل ادمین) هرگز resources/css/app.css (باندل Tailwind) رو با
         @vite لود نمی‌کنه — چون کل صفحه با CSS دستی/`.pbc-*` ساخته شده،
         نه Tailwind. ولی _media-picker.blade.php (که یک partial مشترکه،
         عمداً دست‌نخورده موند تا رفتارش توی بقیه‌ی پنل ادمین — که واقعا
         Tailwind داره — خراب نشه) کاملاً با کلاس‌های Tailwind ساخته شده؛
         بدون Tailwind، هیچ‌کدوم از استایل‌هاش (پاپ‌آپ تمام‌صفحه، گرید
         مربعیِ ثابت‌اندازه، تب‌های فعال/غیرفعال، باکس جستجو) اعمال
         نمی‌شد — دقیقاً همون «وحشتناک و خراب» که کاربر گزارش داد.
         راه‌حل امن (به‌جای لود کل Tailwind که Preflight‌ش می‌تونست ده‌ها
         عنصر دستی‌سبک‌شده‌ی این صفحه رو بهم بریزه): یک بازتولید دستیِ
         دقیقِ همون کلاس‌های Tailویند که این‌یک partial واقعاً استفاده
         می‌کنه، scope‌شده زیر #pbcMediaPickerScope — بدون هیچ اثری روی
         بقیه‌ی صفحه یا خودِ partial مشترک. --}}
    <style>
        #pbcMediaPickerScope .fixed { position: fixed; }
        #pbcMediaPickerScope .absolute { position: absolute; }
        #pbcMediaPickerScope .relative { position: relative; }
        #pbcMediaPickerScope .inset-0 { inset: 0; }
        #pbcMediaPickerScope .z-\[9999\] { z-index: 9999; }
        #pbcMediaPickerScope .flex { display: flex; }
        #pbcMediaPickerScope .flex-1 { flex: 1 1 0%; }
        #pbcMediaPickerScope .flex-col { flex-direction: column; }
        #pbcMediaPickerScope .items-center { align-items: center; }
        #pbcMediaPickerScope .justify-center { justify-content: center; }
        #pbcMediaPickerScope .justify-between { justify-content: space-between; }
        #pbcMediaPickerScope .gap-1 { gap: 4px; }
        #pbcMediaPickerScope .gap-2 { gap: 8px; }
        #pbcMediaPickerScope .p-4 { padding: 16px; }
        #pbcMediaPickerScope .p-5 { padding: 20px; }
        #pbcMediaPickerScope .px-3 { padding-left: 12px; padding-right: 12px; }
        #pbcMediaPickerScope .px-4 { padding-left: 16px; padding-right: 16px; }
        #pbcMediaPickerScope .px-5 { padding-left: 20px; padding-right: 20px; }
        #pbcMediaPickerScope .py-1\.5 { padding-top: 6px; padding-bottom: 6px; }
        #pbcMediaPickerScope .py-2 { padding-top: 8px; padding-bottom: 8px; }
        #pbcMediaPickerScope .py-3 { padding-top: 12px; padding-bottom: 12px; }
        #pbcMediaPickerScope .py-10 { padding-top: 40px; padding-bottom: 40px; }
        #pbcMediaPickerScope .pt-3 { padding-top: 12px; }
        #pbcMediaPickerScope .mb-4 { margin-bottom: 16px; }
        #pbcMediaPickerScope .mt-1 { margin-top: 4px; }
        #pbcMediaPickerScope .mt-2 { margin-top: 8px; }
        #pbcMediaPickerScope .mt-4 { margin-top: 16px; }
        #pbcMediaPickerScope .w-full { width: 100%; }
        #pbcMediaPickerScope .w-4 { width: 16px; }
        #pbcMediaPickerScope .w-5 { width: 20px; }
        #pbcMediaPickerScope .h-full { height: 100%; }
        #pbcMediaPickerScope .h-4 { height: 16px; }
        #pbcMediaPickerScope .h-5 { height: 20px; }
        #pbcMediaPickerScope .h-40 { height: 160px; }
        #pbcMediaPickerScope .max-w-3xl { max-width: 768px; }
        #pbcMediaPickerScope .max-h-\[85vh\] { max-height: 85vh; }
        #pbcMediaPickerScope .aspect-square { aspect-ratio: 1 / 1; }
        #pbcMediaPickerScope .overflow-hidden { overflow: hidden; }
        #pbcMediaPickerScope .overflow-y-auto { overflow-y: auto; }
        #pbcMediaPickerScope .rounded-lg { border-radius: 8px; }
        #pbcMediaPickerScope .rounded-xl { border-radius: 12px; }
        #pbcMediaPickerScope .rounded-full { border-radius: 9999px; }
        #pbcMediaPickerScope .border { border: 1px solid #e5e7eb; }
        #pbcMediaPickerScope .border-2 { border-width: 2px; border-style: solid; }
        #pbcMediaPickerScope .border-b { border-bottom-width: 1px; border-bottom-style: solid; }
        #pbcMediaPickerScope .border-t { border-top-width: 1px; border-top-style: solid; }
        #pbcMediaPickerScope .border-dashed { border-style: dashed; }
        #pbcMediaPickerScope .border-gray-100 { border-color: #f3f4f6; }
        #pbcMediaPickerScope .border-gray-200 { border-color: #e5e7eb; }
        #pbcMediaPickerScope .border-blue-500 { border-color: #3b82f6; }
        #pbcMediaPickerScope .hover\:border-blue-400:hover { border-color: #60a5fa; }
        #pbcMediaPickerScope .ring-2.ring-blue-200 { box-shadow: 0 0 0 2px #bfdbfe; }
        #pbcMediaPickerScope .bg-white { background-color: #ffffff; }
        #pbcMediaPickerScope .bg-black\/50 { background-color: rgba(0, 0, 0, .5); }
        #pbcMediaPickerScope .bg-blue-50 { background-color: #eff6ff; }
        #pbcMediaPickerScope .bg-blue-500 { background-color: #3b82f6; }
        #pbcMediaPickerScope .bg-blue-600 { background-color: #2563eb; }
        #pbcMediaPickerScope .hover\:bg-blue-700:hover { background-color: #1d4ed8; }
        #pbcMediaPickerScope .hover\:bg-gray-50:hover { background-color: #f9fafb; }
        #pbcMediaPickerScope .text-white { color: #ffffff; }
        #pbcMediaPickerScope .text-gray-400 { color: #9ca3af; }
        #pbcMediaPickerScope .hover\:text-gray-600:hover { color: #4b5563; }
        #pbcMediaPickerScope .text-gray-500 { color: #6b7280; }
        #pbcMediaPickerScope .text-gray-800 { color: #1f2937; }
        #pbcMediaPickerScope .text-blue-600 { color: #2563eb; }
        #pbcMediaPickerScope .hover\:text-blue-800:hover { color: #1e40af; }
        #pbcMediaPickerScope .text-blue-700 { color: #1d4ed8; }
        #pbcMediaPickerScope .text-red-500 { color: #ef4444; }
        #pbcMediaPickerScope .text-sm { font-size: 14px; line-height: 20px; }
        #pbcMediaPickerScope .text-xs { font-size: 12px; line-height: 16px; }
        #pbcMediaPickerScope .text-\[10px\] { font-size: 10px; }
        #pbcMediaPickerScope .font-medium { font-weight: 500; }
        #pbcMediaPickerScope .font-semibold { font-weight: 600; }
        #pbcMediaPickerScope .text-center { text-align: center; }
        #pbcMediaPickerScope .cursor-pointer { cursor: pointer; }
        #pbcMediaPickerScope .pointer-events-none { pointer-events: none; }
        #pbcMediaPickerScope .opacity-60 { opacity: .6; }
        #pbcMediaPickerScope .disabled\:opacity-40:disabled { opacity: .4; }
        #pbcMediaPickerScope .disabled\:opacity-50:disabled { opacity: .5; }
        #pbcMediaPickerScope .disabled\:cursor-not-allowed:disabled { cursor: not-allowed; }
        #pbcMediaPickerScope .shadow-xl { box-shadow: 0 20px 25px -5px rgba(0,0,0,.1), 0 8px 10px -6px rgba(0,0,0,.1); }
        #pbcMediaPickerScope .transition { transition: all .15s ease; }
        #pbcMediaPickerScope .hidden { display: none; }
        #pbcMediaPickerScope .grid { display: grid; }
        #pbcMediaPickerScope .grid-cols-3 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        @media (min-width: 640px) { #pbcMediaPickerScope .sm\:grid-cols-4 { grid-template-columns: repeat(4, minmax(0, 1fr)); } }
        @media (min-width: 768px) { #pbcMediaPickerScope .md\:grid-cols-6 { grid-template-columns: repeat(6, minmax(0, 1fr)); } }
        #pbcMediaPickerScope .object-cover { object-fit: cover; }
        #pbcMediaPickerScope .top-1 { top: 4px; }
        #pbcMediaPickerScope .right-1 { right: 4px; }
        #pbcMediaPickerScope .focus\:outline-none:focus { outline: none; }
        #pbcMediaPickerScope .focus\:ring-2.focus\:ring-blue-500:focus { box-shadow: 0 0 0 2px #3b82f6; }
        #pbcMediaPickerScope button { background: none; border: none; cursor: pointer; font-family: inherit; }
        #pbcMediaPickerScope input, #pbcMediaPickerScope label { font-family: inherit; color: #1f2937; }
        #pbcMediaPickerScope * { box-sizing: border-box; }
    </style>
    <div id="pbcMediaPickerScope">
        @include('admin.partials._media-picker')
    </div>

</body>
</html>
