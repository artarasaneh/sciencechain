{{-- ═══ سطح ۳ — عمومی ‹ آیکون‌های اشتراک‌گذاری (Capture #83) ═══
     طبق قانون ۴.۸ RULES.md از bootstrap-customizer.blade.php جدا شده
     (audit کامل + تست end-to-end واقعی، بدون باگ کد در خودِ فیچر —
     چند یافته‌ی اولیه‌ی تستی (تراز، بیرون‌زدگی متن، عنوان GSE، پیش‌نمایش
     زنده) همه با بررسی دقیق‌تر false positive بودن (خطای روش تست خودم،
     نه باگ واقعی) + ۲ تغییر ظاهریِ درخواستی (فونت کوچیک‌تر، فاصله کمتر،
     فقط همین بخش — ۲۰۲۶-۱۰-۰۶). ⚠️ گزارش دومِ کاربر: «X (توئیتر)»/«لینک
     کوتاه» هنوز ۲خطی بودن (ریشه‌ی واقعیِ حس به‌هم‌ریختگی). طبق قانون ۲.۲
     RULES.md (هیچ‌وقت دوخطی نشه؛ ellipsis + `title` کامل روی خودِ
     label) رفع شد — هر `<label>` چک‌لیست حالا `title` با متن کامل داره. --}}
<div class="pbc-page" data-page="general-share-icons">
    <div class="pbc-crumb" data-goto="general"><i class="ti ti-arrow-big-right-lines"></i><span>آیکون‌های اشتراک‌گذاری</span></div>

    <div class="pbc-field">
        <label class="pb-label" style="display:block;margin:0 0 4px;color:#cfd6df;font-size:13px">نوع پست</label>
        <div class="pbc-check-cols">
            <div>
                @foreach(['post' => 'Post', 'product' => 'Product', 'portfolio' => 'Portfolio'] as $ptKey => $ptLabel)
                    <label class="pbc-check-row" title="{{ $ptLabel }}"><span>{{ $ptLabel }}</span><input type="checkbox" class="pbc-checkbox" data-share-post-type="{{ $ptKey }}" {{ in_array($ptKey, $settings['share_post_types']) ? 'checked' : '' }}></label>
                @endforeach
            </div>
            <div>
                @foreach(['page' => 'Page', 'download' => 'Download'] as $ptKey => $ptLabel)
                    <label class="pbc-check-row" title="{{ $ptLabel }}"><span>{{ $ptLabel }}</span><input type="checkbox" class="pbc-checkbox" data-share-post-type="{{ $ptKey }}" {{ in_array($ptKey, $settings['share_post_types']) ? 'checked' : '' }}></label>
                @endforeach
            </div>
        </div>
    </div>

    <div class="pbc-field">
        <label class="pb-label" style="display:block;margin:0 0 4px;color:#cfd6df;font-size:13px">آیکون‌های اشتراک‌گذاری</label>
        <div class="pbc-icons-grid">
            @foreach([
                'facebook' => 'فیسبوک', 'pinterest' => 'پینترست', 'delicious' => 'دلیشس',
                'whatsapp' => 'واتساپ', 'telegram' => 'تلگرام', 'instagram' => 'اینستاگرام',
                'tiktok' => 'تیک‌تاک', 'twitter' => 'X (توئیتر)', 'reddit' => 'ردیت',
                'linkedin' => 'لینکدین', 'aparat' => 'آپارات', 'youtube' => 'یوتیوب',
                'email' => 'ایمیل', 'print' => 'چاپ', 'shortlink' => 'لینک کوتاه',
            ] as $iconKey => $iconLabel)
                <label class="pbc-check-row" title="{{ $iconLabel }}"><span>{{ $iconLabel }}</span><input type="checkbox" class="pbc-checkbox" data-share-icon="{{ $iconKey }}" {{ in_array($iconKey, $settings['share_icons_enabled']) ? 'checked' : '' }}></label>
            @endforeach
        </div>
    </div>

    <div class="pbc-field">
        <div class="pbc-field-label">
            <span>عنوان</span>
            <input type="text" class="pbc-color-hex" id="pbcShareTitle" style="flex:1;max-width:160px" value="{{ $settings['share_title'] }}">
        </div>
    </div>

    <div class="pbc-field">
        <div class="pbc-field-label">
            <span>حالت رنگ</span>
            <select class="pbc-select" id="pbcShareColorMode">
                @foreach([
                    'disabled' => 'غیرفعال', 'primary' => 'رنگ اصلی', 'color' => 'رنگ',
                    'primary-hover' => 'رنگ‌های اصلی در هاور', 'primary-bg' => 'رنگ اصلی پس‌زمینه',
                    'primary-bg-hover' => 'رنگ اصلی پس‌زمینه در هاور',
                ] as $cmVal => $cmLabel)
                    <option value="{{ $cmVal }}" @selected($settings['share_color_mode'] === $cmVal)>{{ $cmLabel }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="pbc-field">
        <div class="pbc-field-label">
            <span>عنوان درون خطی</span>
            <label class="pbc-switch">
                <input type="checkbox" id="pbcShareInlineTitleEnabled" {{ $settings['share_inline_title_enabled'] ? 'checked' : '' }}>
                <span class="pbc-switch-track"></span>
            </label>
        </div>
    </div>

    <div class="pbc-section-bar"><span>طرح</span> <i class="fa-solid fa-palette"></i></div>
    <div class="pbc-grid">
        <div class="pbc-tile" id="pbcOpenShareTitleStyle"><i class="fa-solid fa-heading"></i><span>عنوان</span></div>
        <div class="pbc-tile" id="pbcOpenShareContainerStyle"><i class="fa-regular fa-square"></i><span>کانتینر</span></div>
        <div class="pbc-tile" id="pbcOpenShareIconsStyle"><i class="fa-solid fa-share-nodes"></i><span>آیکون‌ها</span></div>
        <div class="pbc-tile" id="pbcOpenShareInlineTitleStyle" style="{{ $settings['share_inline_title_enabled'] ? '' : 'display:none' }}"><i class="fa-solid fa-text-width"></i><span>عنوان درون خطی</span></div>
    </div>
</div>
