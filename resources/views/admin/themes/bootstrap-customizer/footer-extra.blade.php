{{-- ═══ سطح ۳ — پاورقی ‹ پاورقی (تنظیمات بیشتر) (Capture265) ═══

     ▓▓ نقشه‌ی کامل فایل‌های این بخش (برای هر تغییری فقط همین‌ها) ▓▓
     ① پنل (ظاهر):         resources/views/admin/themes/bootstrap-customizer/footer-extra.blade.php  ← همین فایل
     ② پنل (رفتار JS):     resources/js/bootstrap-customizer/sections/footer-extra.js
                            (registerFooterExtraGseTargets + footerExtraDraft + initFooterExtraSection +
                            initFooterExtraLivePreview/resendFooterExtraPreview)
     ③ ذخیره (PHP):         BootstrapCustomizerController — footerExtraDefaults() / footerExtraRules() /
                            applyFooterExtraSettings() (grep: footerExtra)
     ④ رندر سایت (منطق):   app/Support/FooterExtra.php (enabled/topIcon/link/contactIcon)
     ⑤ رندر سایت (markup):  resources/themes/bootstrap-classic/views/frontend/partials/_footer_extra.blade.php
                            (include شده از frontend/partials/_footer.blade.php)
     ⑥ پیش‌نمایش زنده‌ی سایت: resources/themes/bootstrap-classic/views/frontend/partials/_footer_extra_preview.blade.php
                            (تابع bscFooterExtraPreview — شرط/فراخوانی در listener اصلی layouts/app.blade.php می‌مونه)

     «تماس سریع» این بخش فقط دراپ‌داون انتخاب برگه است؛ خودِ موتور جعبه (محتوا +
     تأخیر رندر + پیش‌نمایش جعبه) از قبل جدا بود و خارج از این کار است:
     App\Support\QuickContactBox + frontend/partials/_quick_contact_assets.blade.php
     (مصرف‌کننده‌ی ثابت `footer_extra_quick_contact_select`؛ دست‌نخورده).

     نقاط اتصال مشترک (چندبخشی — جابه‌جا نشدن، فقط این‌جا ذکر می‌شن):
     - closure مشترک `$renderPatternOptions` (تعریف‌شده بالای @include این فایل در
       bootstrap-customizer.blade.php، برای دراپ‌داون «تماس سریع» همین‌جا هم استفاده می‌شه)؛
     - bootstrap-customizer.js: wirePillToggle() / openIconPicker() (کمکی‌های مشترک، پارامتر می‌گیرن)؛
     - کنترلر: GSE_STYLE_KEYS (footer_extra_*_style)؛
     - سایت: نقشه‌ی PHP سلکتورهای پاپ‌آپ GSE + آبجکت JS BSC_GSE_SELECTORS در layouts/app.blade.php قالب
       (هر دو چندبخشی، کلیدهای footer_extra_*_style توشون هست)؛ CSS `.bs-fx*` در همون لایوت.

     ⚠️ تورفتگی خطوط پایین عمداً همون تورفتگی قبلی داخل bootstrap-customizer.blade.php است
     تا HTML پنل بایت‌به‌بایت یکسان بمونه. --}}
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
                            <button type="button" class="pbc-social-icon-preview" style="text-decoration:none" id="pbcFooterExtraQuickContactEdit" data-edit-url="{{ route('admin.pages.edit', '__ID__') }}" title="ویرایش برگه‌ی تماس سریع"><i class="fa-regular fa-pen-to-square"></i></button>
                        </div>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>لینک مستقیم</span>
                        <input type="text" class="pbc-color-hex" id="pbcFooterExtraDirectLink" dir="ltr" placeholder="#" value="{{ $settings['footer_extra_direct_link'] }}">
                    </div>
                    {{-- (تصمیم کاربر ۲۰۲۶-۱۰-۱۷) فقط آدرس امن — App\Support\FooterExtra::SAFE_LINK_PATTERN؛ فقط وقتی مقدار نامعتبره دیده می‌شه --}}
                    <p class="pbc-field-hint" id="pbcFooterExtraDirectLinkHint" style="display:none">فقط آدرس http(s)، آدرس داخلی (/…)، tel:، mailto:، sms: یا whatsapp: — این مقدار ذخیره نمی‌شود.</p>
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
