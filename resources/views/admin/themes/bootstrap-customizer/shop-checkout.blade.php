            {{-- ═══ سطح ۳ — فروشگاه ‹ تسویه حساب ═══
                 طبق قانون ۴.۸ RULES.md از bootstrap-customizer.blade.php جدا
                 شده (audit کامل + تست end-to-end هر ۸ فیلد + یک باگ واقعی
                 رفع شد: [privacy_policy] هیچ‌وقت جایگزین نمی‌شد و
                 shop_checkout_privacy_page اصلاً مصرف نمی‌شد — ۲۰۲۶-۱۰-۰۳).
                 بدون GSE/JS — این بخش هیچ کلید GSE_TARGETS ندارد (مثل
                 shop-notice/shop-catalog/shop-images). --}}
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
