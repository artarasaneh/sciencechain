            {{-- ═══ سطح ۳ — فروشگاه ‹ کاتالوگ محصول ═══
                 طبق قانون ۴.۸ RULES.md به یک partial مستقل منتقل شده —
                 audit کامل + تست end-to-end هر ۳ فیلد (بدون باگ کد)،
                 ۲۰۲۶-۱۰-۰۳. این صفحه هیچ کاشی GSE ندارد (فقط ۳ دراپ‌داون
                 ساده‌ی settings)، پس برخلاف بخش‌های دیگر این قانون، چیزی
                 برای استخراج به ماژول JS جدا (`GSE_TARGETS`) وجود ندارد —
                 دقیقاً برعکس «فروشگاه ‹ صفحه حساب کاربری» که فقط GSE
                 داشت و هیچ فیلد settings مستقلی نداشت. --}}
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
