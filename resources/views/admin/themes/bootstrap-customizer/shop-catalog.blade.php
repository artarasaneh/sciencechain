            {{-- ═══ سطح ۳ — فروشگاه ‹ کاتالوگ محصول ═══

                 ▓▓ نقشه‌ی کامل فایل‌های این بخش (برای هر تغییری فقط همین‌ها) ▓▓
                 ① پنل (ظاهر):         همین فایل
                 ② پنل (رفتار JS):     resources/js/bootstrap-customizer/sections/shop-catalog.js
                                        (کلیدهای draft + رفتار پنل هر ۳ دراپ‌داون — این بخش resend
                                        مستقل ندارد، پیش‌نمایشش از sendShopArchivePreview در
                                        sections/shop-archive-settings.js می‌رود، کلید catalog)
                 ③ ذخیره (PHP):         BootstrapCustomizerController — shopCatalogDefaults() /
                                        shopCatalogRules() / applyShopCatalogSettings() (داخل همون
                                        کنترلر، طبق RULES.md ۴.۱۰ بند ۳، از ۲۰۲۶-۱۰-۰۳ از قبل جدا بود)
                 ④ رندر روی سایت:       modules/Shop/Http/Controllers/Front/ShopController.php (ORDER BY
                                        واقعی مرتب‌سازی + نمایش/عدم‌نمایش دسته/محصول) +
                                        resources/themes/bootstrap-classic/views/vendor/shop/front/shop/index.blade.php؛
                                        پیش‌نمایش زنده‌ی سمت سایت → شاخه‌ی listener
                                        msg.field==='shop_archive' در layouts/app.blade.php (کلید catalog)
                 نقاط اتصال مشترک (فقط یک خط، دست نزن): @include همین فایل در bootstrap-customizer.blade.php؛
                 import/draft-spread/init-call در همون نقطه‌ی قبلی در bootstrap-customizer.js.

                 audit کامل RULES.md ۴.۱۰ انجام شد (۲۰۲۶-۱۰-۱۸، docs/CUSTOMIZER-AUDIT-PROMPT.md): سمت JS
                 (که قبلاً هنوز داخل مونولیت بود، چون این بخش GSE نداشت و قانون قدیمی‌تر ۴.۸ فقط GSE را
                 پوشش می‌داد) به sections/shop-catalog.js منتقل شد، بدون تغییر رفتار. صفر باگ کد جدید —
                 audit اول (۲۰۲۶-۱۰-۰۳) هر ۱۳+۳+۳ گزینه را end-to-end تست کرده بود، بدون باگ. جزئیات کامل
                 در CHANGELOG-ARCHIVE.md. --}}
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
                                    <button type="button" class="pbc-sidebar-opt {{ $settings['shop_catalog_shop_view'] === $bcKey ? 'active' : '' }}" data-shop-catalog-shop-view="{{ $bcKey }}" data-label="{{ $bcLabel }}" title="{{ $bcLabel }}"><span class="pbc-sidebar-opt-text">{{ $bcLabel }}</span></button>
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
                                    <button type="button" class="pbc-sidebar-opt {{ $settings['shop_catalog_category_view'] === $bcKey ? 'active' : '' }}" data-shop-catalog-category-view="{{ $bcKey }}" data-label="{{ $bcLabel }}" title="{{ $bcLabel }}"><span class="pbc-sidebar-opt-text">{{ $bcLabel }}</span></button>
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
                                    <button type="button" class="pbc-sidebar-opt {{ $settings['shop_catalog_default_sort'] === $bcKey ? 'active' : '' }}" data-shop-catalog-default-sort="{{ $bcKey }}" data-label="{{ $bcLabel }}" title="{{ $bcLabel }}"><span class="pbc-sidebar-opt-text">{{ $bcLabel }}</span></button>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>
