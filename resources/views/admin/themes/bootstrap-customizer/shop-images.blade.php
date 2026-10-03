            {{-- ═══ سطح ۳ — فروشگاه ‹ تصاویر محصول ═══
                 طبق قانون ۴.۸ RULES.md به یک partial مستقل منتقل شده —
                 audit کامل + تست end-to-end هر ۳ فیلد (بدون باگ کد)،
                 ۲۰۲۶-۱۰-۰۳. این صفحه هیچ کاشی GSE ندارد (فقط ۳ رادیو +
                 ۲ باکس عدد settings)، پس درست مثل «کاتالوگ محصول»/
                 «اطلاعیه فروشگاه»، چیزی برای استخراج به ماژول JS جدا
                 (`GSE_TARGETS`) وجود ندارد. --}}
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
