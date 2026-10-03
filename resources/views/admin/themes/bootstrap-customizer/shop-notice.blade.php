            {{-- ═══ سطح ۳ — فروشگاه ‹ اطلاعیه فروشگاه ═══
                 طبق قانون ۴.۸ RULES.md از bootstrap-customizer.blade.php جدا
                 شده (audit کامل + تست end-to-end هر ۲ فیلد، بدون باگ کد —
                 ۲۰۲۶-۱۰-۰۳). --}}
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
