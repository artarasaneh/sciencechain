            {{-- ═══ سطح ۱ — CSS اضافی ═══
                 طبق قانون ۴.۸ RULES.md از bootstrap-customizer.blade.php جدا
                 شده (audit کامل + تست end-to-end، بدون باگ کد — ۲۰۲۶-۱۰-۰۴). --}}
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
