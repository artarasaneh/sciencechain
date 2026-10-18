            {{-- ═══ سطح ۳ — فروشگاه ‹ تسویه حساب ═══

                 ▓▓ نقشه‌ی کامل فایل‌های این بخش (برای هر تغییری فقط همین‌ها) ▓▓
                 ① پنل (ظاهر):         همین فایل
                 ② پنل (رفتار JS):     resources/js/bootstrap-customizer/sections/shop-checkout.js
                                        (کلیدهای draft + رفتار پنل + تابع پیش‌نمایش shop_checkout؛
                                        ⚠️ این تابع مشترک چندبخشی است — sections/shop-archive-settings.js
                                        هم آن را به‌عنوان وابستگی پارامتری می‌گیرد، چون ۴ فیلد «نسخه
                                        حساب و پرداخت» آن بخش هم از همین payload رد می‌شن)
                 ③ ذخیره (PHP):         BootstrapCustomizerController — shopCheckoutDefaults() /
                                        shopCheckoutRules() / applyShopCheckoutSettings() (داخل همون
                                        کنترلر، طبق RULES.md ۴.۱۰ بند ۳، از ۲۰۲۶-۱۰-۰۳ از قبل جدا بود؛
                                        هر سه از داخل متدهای shopArchiveSettings()/shopArchiveRules()/
                                        applyShopArchiveSettings() صدا زده می‌شن، نه مستقیم از edit()/
                                        update() — همین زنجیره‌ی قبلی دست‌نخورده ماند)
                 ④ رندر روی سایت:       modules/Shop/Http/Controllers/Front/CheckoutController.php +
                                        resources/themes/bootstrap-classic/views/vendor/shop/front/checkout/
                                        step-address.blade.php (فیلدهای نام شرکت/آدرس/تلفن + ستاره‌ی
                                        اجباری) و step-review.blade.php (لینک واقعی حریم خصوصی/شرایط)؛
                                        پیش‌نمایش زنده‌ی سمت سایت → شاخه‌ی listener
                                        msg.field==='shop_checkout' در layouts/app.blade.php
                 نقاط اتصال مشترک (فقط یک خط، دست نزن): @include همین فایل در bootstrap-customizer.blade.php؛
                 import/draft-spread/wrapper/init-call در همون نقطه‌ی قبلی در bootstrap-customizer.js؛
                 شاخه‌ی ویژه‌ی auto-navigate iframe («مهم‌ترین قسمت این بخش»، طبق تصریح کاربر) در تابع
                 مشترک سوییچ صفحات bootstrap-customizer.js — مشترک چندبخشی (صفحه خطا ۴۰۴ هم دارد)،
                 دست نخورد.

                 audit کامل RULES.md ۴.۱۰ انجام شد (۲۰۲۶-۱۰-۱۸، docs/CUSTOMIZER-AUDIT-PROMPT.md): سمت JS
                 (که قبلاً هنوز داخل مونولیت بود، چون این بخش GSE نداشت و قانون قدیمی‌تر ۴.۸ فقط GSE را
                 پوشش می‌داد) به sections/shop-checkout.js منتقل شد، بدون تغییر منطق — شامل باگ
                 `[privacy_policy]` که قبلاً در ۲۰۲۶-۱۰-۰۳ رفع شده بود. 🐛 باگ تازه‌ی این جلسه: هر دو
                 textarea («متن حریم خصوصی»/«متن شرایط و ضوابط») بدون `maxlength` سمت کلاینت بودن
                 (قانون سرور هر دو `max:2000`) ⇒ کل «انتشار» ۴۲۲ می‌کرد ⇒ `maxlength="2000"` اضافه شد.
                 جزئیات کامل در CHANGELOG-ARCHIVE.md. --}}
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
                                    <button type="button" class="pbc-sidebar-opt {{ $settings['shop_checkout_field_company'] === $bcKey ? 'active' : '' }}" data-shop-checkout-company="{{ $bcKey }}" data-label="{{ $bcLabel }}" title="{{ $bcLabel }}"><span class="pbc-sidebar-opt-text">{{ $bcLabel }}</span></button>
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
                                    <button type="button" class="pbc-sidebar-opt {{ $settings['shop_checkout_field_address2'] === $bcKey ? 'active' : '' }}" data-shop-checkout-address2="{{ $bcKey }}" data-label="{{ $bcLabel }}" title="{{ $bcLabel }}"><span class="pbc-sidebar-opt-text">{{ $bcLabel }}</span></button>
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
                                    <button type="button" class="pbc-sidebar-opt {{ $settings['shop_checkout_field_phone'] === $bcKey ? 'active' : '' }}" data-shop-checkout-phone="{{ $bcKey }}" data-label="{{ $bcLabel }}" title="{{ $bcLabel }}"><span class="pbc-sidebar-opt-text">{{ $bcLabel }}</span></button>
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
                        <textarea class="pbc-input" rows="4" style="resize:vertical" id="pbcShopCheckoutPrivacyText" maxlength="2000">{{ $settings['shop_checkout_privacy_text'] }}</textarea>
                    </div>
                </div>

                <div class="pbc-section-title">شرایط و ضوابط</div>
                <p style="margin:0 16px 8px;font-size:11.5px;color:#8b96a5;line-height:1.8">به‌صورت دلخواه، متنی را در کادر زیر اضافه کنید تا مشتریان بدانند که باید قوانین سایت شما را بپذیرند.</p>
                <div class="pbc-field">
                    <div class="pbc-textarea-card">
                        <textarea class="pbc-input" rows="3" style="resize:vertical" id="pbcShopCheckoutTermsText" maxlength="2000">{{ $settings['shop_checkout_terms_text'] }}</textarea>
                    </div>
                </div>
            </div>
