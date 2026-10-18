            {{-- ═══ سطح ۳ — فروشگاه ‹ تنظیمات بایگانی (Capture299) ═══

                 ▓▓ نقشه‌ی کامل فایل‌های این بخش (برای هر تغییری فقط همین‌ها) ▓▓
                 این نقشه فقط برای بلوک data-page="shop-archive-settings" (همین بلوک) است؛
                 بلوک خواهر data-page="shop-archive-styling" پایین‌تر در همین فایل و فایل
                 resources/js/bootstrap-customizer/gse-targets-shop-archive.js کاملاً جدا و
                 خارج از این نقشه‌اند (جداسازی مستقل خودشان، هنوز انجام نشده).
                 ① پنل (ظاهر):         همین فایل — بلوک data-page="shop-archive-settings"
                 ② پنل (رفتار JS):     resources/js/bootstrap-customizer/sections/shop-archive-settings.js
                                        (کلیدهای draft + رفتار پنل + ارسال پیش‌نمایش بعد از لود آیفریم)
                 ③ ذخیره (PHP):         BootstrapCustomizerController — shopArchiveSettings() / shopArchiveRules() /
                                        applyShopArchiveSettings() (طبق RULES.md ۴.۸ داخل همون کنترلر —
                                        grep: shopArchive؛ این سه متد همچنان کل منوی سطح‌بالای «فروشگاه» را هم
                                        پوشش می‌دهند، نه فقط این زیربخش)
                 ④ مقادیر محاسبه‌ای سایت: app/Support/ShopArchive.php
                 ⑤ رندر آرشیو فروشگاه:  resources/themes/bootstrap-classic/views/vendor/shop/front/shop/index.blade.php
                                        (مارک‌آپ خودش جدا نشد — این فایل خودش قبلاً مستقل/تک‌منظوره‌ست و علاوه‌براین
                                        با تنظیمات «شوپ ‹ کاتالوگ محصول»/«شوپ ‹ تنظیمات برای هر نوشته» (خارج از scope)
                                        تنگاتنگ هم‌بافته — همون استثنای RULES.md ۴.۱۰.۶ که برای «وبلاگ ‹ تنظیمات
                                        بایگانی» هم به کار رفت)
                 ⑥ پیش‌نمایش زنده‌ی سایت: resources/themes/bootstrap-classic/views/frontend/partials/_shop_archive_settings_preview.blade.php
                 ⑦ تست:                 tests/Feature/CustomizerShopArchiveSettingsTest.php
                 نقاط اتصال مشترک (فقط یک خط، معمولاً دست نزن): @include همین فایل در
                 bootstrap-customizer.blade.php؛ import/صدا زدن در bootstrap-customizer.js؛ @include ⑥
                 در layouts/app.blade.php قالب + شاخه‌ی msg.field === 'shop_archive' در همون listener.
                 ⚠️ دست‌نخورده (چندبخشی/مشترک یا خارج از scope، طبق RULES.md ۴.۱۰.۶):
                 GSE_TARGETS['shop-archive-*']/shop_archive_*_style («فروشگاه ‹ استایل دهی آرشیوی»،
                 زیربخش خواهر)؛ ۴ فیلد «نسخه حساب و پرداخت»
                 (cart_order_number_enabled/cart_related_products_enabled/checkout_steps/translate_checkout)
                 که پیش‌نمایششان همچنان با sendShopCheckoutPreview («فروشگاه ‹ تسویه‌حساب»، هنوز جدا
                 نشده) می‌رود؛ shop_single_priced_or_numeric/shop_catalog_shop_view/category_view/
                 default_sort که در payload پیش‌نمایش این بخش خوانده می‌شوند ولی مالک بخش‌های خواهر
                 دیگرند؛ ثابت‌های کنترلر BLOG_ARCHIVE_TITLE_TYPE_OPTIONS/BLOG_ARCHIVE_SIDEBAR_OPTIONS
                 (reuse از «وبلاگ ‹ تنظیمات بایگانی»، طبق تصمیم کاربر زیر).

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
                    // $bcShopTitleTagOptions این‌جا تعریف نمی‌شه — توسط بوت‌استرپ-
                    // کاستومایزر.blade.php قبل از @include تعریف شده، چون «فروشگاه ‹
                    // تنظیمات برای هر نوشته» (خارج از این partial) هم دقیقاً همون
                    // مقادیر رو دوباره استفاده می‌کنه (طبق RULES.md ۴.۸، این partial
                    // کل اسکوپ $settings/متغیرهای @php قبل از @include رو به ارث می‌بره).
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
                                    <button type="button" class="pbc-sidebar-opt {{ $settings['shop_archive_title_type'] === $bcKey ? 'active' : '' }}" data-shop-title-type="{{ $bcKey }}" data-label="{{ $bcLabel }}" title="{{ $bcLabel }}"><span class="pbc-sidebar-opt-text">{{ $bcLabel }}</span></button>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>

                {{-- «تصویر دلخواه»: فایل واقعی روی سرور با کوچک‌سازی خودکار (uploadShopArchiveTitleImage) — نه data-URI با سقف ~۴۰KB --}}
                <script>window.pbcShopTitleImageUploadUrl = @json(route('admin.themes.bootstrap.customizer.shop-title-image'));</script>
                <div class="pbc-field" id="pbcShopTitleImageField" style="{{ $settings['shop_archive_title_type'] === 'custom-image' ? '' : 'display:none' }}">
                    <div style="display:flex;align-items:center;gap:8px">
                        <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea;white-space:nowrap">تصویر</label>
                        <button type="button" class="pbc-btn-small" id="pbcShopTitleImagePick">بارگذاری</button>
                        <input type="file" id="pbcShopTitleImageFile" accept="image/*" style="display:none">
                        <input type="text" class="pbc-color-hex" id="pbcShopTitleImageUrl" style="flex:1" placeholder="آدرس تصویر" value="{{ $settings['shop_archive_title_image'] }}">
                    </div>
                </div>

                <div class="pbc-field" id="pbcShopTitleShortcodeField" style="{{ $settings['shop_archive_title_type'] === 'custom-shortcode' ? '' : 'display:none' }}">
                    <div style="display:flex;align-items:center;gap:8px">
                        <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea;white-space:nowrap">کد کوتاه</label>
                        <input type="text" class="pbc-color-hex" id="pbcShopTitleShortcode" style="flex:1" maxlength="20000" placeholder="HTML یا کد کوتاه" value="{{ $settings['shop_archive_title_shortcode'] }}">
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
                                    <button type="button" class="pbc-sidebar-opt {{ $settings['shop_archive_sidebar'] === $bcKey ? 'active' : '' }}" data-shop-sidebar="{{ $bcKey }}" data-label="{{ $bcLabel }}" title="{{ $bcLabel }}"><span class="pbc-sidebar-opt-text">{{ $bcLabel }}</span></button>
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
                                    <button type="button" class="pbc-sidebar-opt {{ $settings['shop_archive_columns'] === $bcKey ? 'active' : '' }}" data-shop-columns="{{ $bcKey }}" data-label="{{ $bcLabel }}" title="{{ $bcLabel }}"><span class="pbc-sidebar-opt-text">{{ $bcLabel }}</span></button>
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
                        <input type="text" class="pb-input" style="width:90px;flex:0 0 90px" id="pbcShopAddToCartTitle" maxlength="100" value="{{ $settings['shop_archive_add_to_cart_title'] }}">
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
                        <input type="text" class="pb-input" style="width:160px" id="pbcShopSaleAnimationText" maxlength="200" value="{{ $settings['shop_archive_sale_animation_text'] }}">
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
                            <input type="text" class="pb-input" style="width:100%" id="pbcShopTranslateSoldOut" maxlength="100" value="{{ $settings['shop_archive_translate_sold_out'] }}">
                        </div>
                        <div>
                            <span style="display:block;font-size:12px;color:#cfd6df;margin-bottom:6px">نمای سریع</span>
                            <input type="text" class="pb-input" style="width:100%" id="pbcShopTranslateQuickview" maxlength="100" value="{{ $settings['shop_archive_translate_quickview'] }}">
                        </div>
                    </div>
                </div>

                <div class="pbc-field">
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
                        <div>
                            <span style="display:block;font-size:12px;color:#cfd6df;margin-bottom:6px">ارسال رایگان</span>
                            <input type="text" class="pb-input" style="width:100%" id="pbcShopTranslateFreeShipping" maxlength="100" value="{{ $settings['shop_archive_translate_free_shipping'] }}">
                        </div>
                        <div>
                            <span style="display:block;font-size:12px;color:#cfd6df;margin-bottom:6px">تسویه حساب</span>
                            <input type="text" class="pb-input" style="width:100%" id="pbcShopTranslateCheckout" maxlength="100" value="{{ $settings['shop_archive_translate_checkout'] }}">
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
