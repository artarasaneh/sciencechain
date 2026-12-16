            {{-- ═══ سطح ۳ — فروشگاه ‹ تنظیمات برای هر نوشته ═══

                 ▓▓ نقشه‌ی کامل فایل‌های این بخش (برای هر تغییری فقط همین‌ها) ▓▓
                 ① پنل (ظاهر):         همین فایل
                 ② پنل (رفتار JS):     resources/js/bootstrap-customizer/sections/shop-single-settings.js
                                        (کلیدهای draft + رفتار پنل + repeater سوالات متداول + ارسال
                                        پیش‌نمایش بعد از لود آیفریم — ۲۰۲۶-۱۰-۱۸، طبق تأیید کاربر).
                                        ⚠️ GSE_TARGETS['shop-single-*'] (۱۹ کلید *_style) در
                                        sections/shop-single-styling.js متعلق به زیربخش خواهرِ «طرح‌ها برای هر
                                        نوشته»ست، نه این صفحه — طبق RULES.md ۴.۱۰.۶ آنجا منتقل نشدن (خودِ آن
                                        بخش هم ۲۰۲۶-۱۰-۱۸ جداسازی کامل ۴.۱۰ شد)
                 ③ ذخیره (PHP):         BootstrapCustomizerController — shopSingleSettingsDefaults() /
                                        shopSingleSettingsRules() / applyShopSingleSettings() (داخل همون
                                        کنترلر، طبق RULES.md ۴.۸/۴.۱۰ بند ۳)
                 ④ آپلود تصویر واقعی:   App\Support\ShopSingle::storeTrustBadgesImage() («تصویر کارت‌های
                                        ایمن» — ۲۰۲۶-۱۰-۱۸، جایگزین data-URI قدیمی) + متد کنترلر
                                        uploadShopSingleTrustBadgesImage() + route شوپ-سینگل-تراست-بجز
                 ⑤ رندر آرشیو/تک‌محصول: resources/themes/bootstrap-classic/views/vendor/shop/front/shop/show.blade.php
                                        (مارک‌آپ خودش جدا نشد — قبلاً مستقل/تک‌منظوره، طبق RULES.md ۴.۱۰.۶،
                                        همون استثنایی که برای «فروشگاه ‹ تنظیمات بایگانی» هم اعمال شد)
                 ⑥ پیش‌نمایش زنده‌ی سایت: resources/themes/bootstrap-classic/views/layouts/app.blade.php
                                        (msg.field === 'shop_single')
                 ⑦ تست:                 tests/Feature/CustomizerShopSingleSettingsTest.php،
                                        e2e/customizer-shop-single-settings-fuzz.spec.mjs

                 audit اول (۲۰۲۶-۱۰-۰۳): کامل + تست end-to-end هر ۳۱ فیلد، بدون باگ کد. audit دوم
                 (۲۰۲۶-۱۰-۱۸): 🐛 ۸ فیلد متنی/textarea + ردیف‌های repeater «سوالات متداول» بدون
                 maxlength سمت کلاینت ⇒ کل «انتشار» ۴۲۲ می‌کرد ⇒ رفع شد؛ 🐛 «تصویر کارت‌های ایمن»
                 data-URI قدیمی ⇒ آپلود واقعی؛ + جداسازی کامل RULES.md ۴.۱۰ (ماژول JS مستقل، با تأیید
                 صریح کاربر). جزئیات کامل: CHANGELOG-ARCHIVE.md.

                 «نوارکناری»: عیناً همون $bcBlogSidebarOptions/معماری wireTextGridDropdown که برای
                 «فروشگاه ‹ تنظیمات بایگانی» ساخته شد. «تگ عنوان محصول»: عیناً همون
                 $bcShopTitleTagOptions (تعریف‌شده در bootstrap-customizer.blade.php قبل از @include
                 این partial، چون «تنظیمات بایگانی» هم همون مقادیر رو reuse می‌کنه). ⚠️ «محصول
                 قیمتی/یعدی؟»: متن عکس مرجع در این نقطه فشرده/نامفهوم بود («یعدی» کلمه‌ی فارسی
                 معتبری نیست)؛ به «محصول قیمتی یا عددی؟» تفسیر شد (گزارش می‌شه، حدس کورکورانه
                 نیست). --}}
            <div class="pbc-page" data-page="shop-single-settings">
                <div class="pbc-crumb" data-goto="shop"><i class="ti ti-arrow-big-right-lines"></i><span>فروشگاه - تنظیمات برای هر نوشته</span></div>

                {{-- ۲۰۲۶-۱۲-۰۸ — «قالب تک‌محصول (آرت‌منتور)»: با انتخاب یک برگه‌ی آرت‌منتوری، همه‌ی محصولات با همان برگه
                     نمایش داده می‌شوند (ویجت‌های بخش «محصول»: تصاویر، قیمت، افزودن به سبد، زبانه‌ها، ...) و بقیه‌ی تنظیمات این
                     صفحه فقط برای قالب پیش‌فرض است — جز محتوای زبانه‌های «ارسال و بازگشت/راهنمای اندازه/سوالات متداول» که
                     ویجت «زبانه‌های محصول» هم از همین‌جا می‌خواند. App\Support\ShopTemplateSettings --}}
                @if($settings['shop_single_template_available'])
                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span style="white-space:nowrap">قالب تک‌محصول</span>
                        <select class="pbc-select" id="pbcShopSingleTemplate" style="width:150px">
                            <option value="" @selected($settings['shop_single_template'] === '')>~ پیش‌فرض قالب ~</option>
                            @foreach($settings['shop_single_template_pages'] as $bsTplP)
                                <option value="page:{{ $bsTplP->id }}" @selected($settings['shop_single_template'] === 'page:' . $bsTplP->id)>{{ $bsTplP->title }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                {{-- «ساخت قالب نمونه»: برگه‌ی پیش‌نویس با چیدمان کامل صفحه‌ی محصول (POST builder.product-template.create)
                     می‌سازد، در فهرست بالا انتخابش می‌کند (پیش‌نمایش) و پیوند ویرایش در آرت‌منتور را نشان می‌دهد --}}
                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span style="white-space:nowrap">قالب نمونه</span>
                        <div style="display:flex;align-items:center;justify-content:flex-end;gap:10px;width:150px">
                            <a id="pbcShopSingleTemplateEdit" href="#" target="_blank" rel="noopener" style="display:none;color:#8ab4f8;font-size:12px;white-space:nowrap">ویرایش</a>
                            <button type="button" class="pbc-btn-small" id="pbcShopSingleTemplateCreate" data-url="{{ route('builder.product-template.create') }}" data-edit-base="{{ url('builder') }}">ساخت</button>
                        </div>
                    </div>
                </div>
                @endif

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
                                    <button type="button" class="pbc-sidebar-opt {{ $settings['shop_single_sidebar'] === $bcKey ? 'active' : '' }}" data-shop-single-sidebar="{{ $bcKey }}" data-label="{{ $bcLabel }}" title="{{ $bcLabel }}"><span class="pbc-sidebar-opt-text">{{ $bcLabel }}</span></button>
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
                        <input type="text" class="pb-input" style="width:90px;flex:0 0 90px" id="pbcShopSingleCountdownTitle" maxlength="200" value="{{ $settings['shop_single_countdown_title'] }}">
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
                        <textarea class="pbc-input" rows="3" style="resize:vertical" id="pbcShopSingleGenericContentAfterMeta" maxlength="5000">{{ $settings['shop_single_generic_content_after_meta'] }}</textarea>
                    </div>
                </div>

                {{-- ادامه‌ی «تنظیمات برای هر نوشته» (Capture۱۴۶). «زبانه‌های
                     محصول» طبق تصریح دقیق کاربر: پیشفرض/عمودی/وسط‌چین. --}}
                <div class="pbc-section-bar"><span>بخش اضافی</span> <i class="fa-solid fa-rectangle-list"></i></div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>عنوان کارت‌های ایمن</span>
                        <input type="text" class="pb-input" style="width:90px;flex:0 0 90px" id="pbcShopSingleTrustBadgesTitle" maxlength="200" value="{{ $settings['shop_single_trust_badges_title'] }}">
                    </div>
                </div>

                {{-- «تصویر کارت‌های ایمن»: فایل واقعی روی سرور با کوچک‌سازی خودکار
                     (uploadShopSingleTrustBadgesImage) — نه data-URI با سقف ~۴۵KB. --}}
                <script>window.pbcShopSingleTrustBadgesImageUploadUrl = @json(route('admin.themes.bootstrap.customizer.shop-single-trust-badges-image'));</script>
                <div class="pbc-field">
                    <label class="pb-label" style="display:block;margin:0 0 8px;color:#cfd6df;font-size:13px">تصویر کارت‌های ایمن</label>
                    <div style="display:flex;align-items:center;gap:8px">
                        <button type="button" class="pbc-btn-small" id="pbcShopSingleTrustBadgesImagePick">بارگذاری</button>
                        <input type="file" id="pbcShopSingleTrustBadgesImageFile" accept="image/*" style="display:none">
                        <input type="text" class="pbc-color-hex" id="pbcShopSingleTrustBadgesImageUrl" style="flex:1" maxlength="60000" placeholder="آدرس تصویر" value="{{ $settings['shop_single_trust_badges_image'] }}">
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
                     هرکدوم عنوان+محتوای مستقل. --}}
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
                        <input type="text" class="pb-input" style="width:110px;flex:0 0 110px" id="pbcShopSingleSizeGuideTabTitle" maxlength="200" value="{{ $settings['shop_single_size_guide_tab_title'] }}">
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
                        <textarea class="pbc-input" rows="5" style="resize:vertical" id="pbcShopSingleSizeGuideHtml" maxlength="5000">{{ $settings['shop_single_size_guide_html'] }}</textarea>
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
                        <input type="text" class="pb-input" style="width:110px;flex:0 0 110px" id="pbcShopSingleFaqTabTitle" maxlength="200" value="{{ $settings['shop_single_faq_tab_title'] }}">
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
                        <input type="text" class="pb-input" style="width:110px;flex:0 0 110px" id="pbcShopSingleShippingReturnsTabTitle" maxlength="200" value="{{ $settings['shop_single_shipping_returns_tab_title'] }}">
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label" style="margin-bottom:6px"><span>محتوای زبانه</span></div>
                    <div class="pbc-textarea-card">
                        <textarea class="pbc-input" rows="4" style="resize:vertical" id="pbcShopSingleShippingReturnsContent" maxlength="5000">{{ $settings['shop_single_shipping_returns_content'] }}</textarea>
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
                                    <button type="button" class="pbc-sidebar-opt {{ $settings['shop_single_related_items_columns'] === $bcKey ? 'active' : '' }}" data-shop-single-related-items-columns="{{ $bcKey }}" data-label="{{ $bcLabel }}" title="{{ $bcLabel }}"><span class="pbc-sidebar-opt-text">{{ $bcLabel }}</span></button>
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
