{{-- ═══ سطح ۲ — «فهرست‌ها» — روی سیستم واقعی Menu کار می‌کنه ═══

     ▓▓ نقشه‌ی کامل فایل‌های این بخش (برای هر تغییری فقط همین‌ها) ▓▓
     ① پنل (ظاهر):     resources/views/admin/themes/bootstrap-customizer/menus.blade.php  ← همین فایل
                        (سه data-page: menus / menus-locations / menus-editor + پاپ‌آپ «افزودن موارد»)
     ② پنل (رفتار JS): resources/js/bootstrap-customizer/sections/menus.js
                        (menusPanel + همه‌ی توابع menus* + پاپ‌آپ افزودن موارد؛ menusEscapeHtml از همین
                        فایل export و توسط بخش «ابزارک‌ها» هم reuse می‌شه — قبل از حذفش grep کن)
     ③ مگامنو (per-item): resources/js/customizer/menu-mega.js (از قبل جدا — دست نزن مگه خودش کار بشه)
     ④ ذخیره/اعتبارسنجی (PHP): این بخش هیچ Setting بوت‌استرپی ندارد — مستقیم AJAX روی
                        MenuController واقعی (namespace admin.menus.*) + app/Http/Requests/UpdateMenuItemsRequest.php
                        (طبق تصمیم صریح کاربر؛ ر.ک. توضیح پایین‌تر). BootstrapCustomizerController دست‌نخورده.
     ⑤ رندر لینک/برچسب روی سایت: app/helpers.php → bs_menu_label_html()/bs_menu_link_attrs()/bs_bar_menu_child_html()،
                        app/Support/MegaMenu.php، resources/themes/bootstrap-classic/views/components/theme/header.blade.php
     ⑥ آینه‌ی JS همون رندر (فقط برای پیش‌نمایش المان «منو» نوارهای سربرگ/پاورقی، نه خودِ این پنل که
                        مستقیم با reload آیفریم کار می‌کنه): resources/themes/bootstrap-classic/views/layouts/app.blade.php
                        (bscMenuLabelHtml/bscMenuLinkAttrs/bscBarMenuChildHtml) +
                        resources/themes/bootstrap-classic/views/frontend/partials/_mega_menu_assets.blade.php (bsMegaRenderItem)
     ⑦ تست:            tests/Feature/MenuItemIconSubtitleTest.php، MegaMenuTest.php، MenuItemLinkAttrsTest.php،
                        MenuThirdLevelRenderTest.php
     نقاط اتصال مشترک (فقط یک خط): @include همین فایل در bootstrap-customizer.blade.php؛ import/صدا زدن
     initMenusSection() در bootstrap-customizer.js.

     طبق تصمیم صریح کاربر («روی همون سیستم واقعی منو کار کنه»)، این
     صفحه هیچ Setting بوت‌استرپی نداره — داده از AJAX روی همون Menu/MenuController واقعی
     میاد (نه server-render اولیه‌ی PHP مثل بقیه‌ی این فایل)، چون منو
     واقعاً CRUD داره، نه یک مقدار کیفی ساده.
     ✅ audit دوم (۲۰۲۶-۱۰-۱۷): باگ باز «سطح سوم منو» رفع شد (components/theme/header.blade.php +
     layouts/app.blade.php — جزئیات بالای آن فایل‌ها)؛ «برچسب»/«آدرس URL»/«صفت عنوان»/«کلاس CSS»/«زیرنویس»
     در sections/menus.js حالا maxlength دارند. جزئیات کامل: CHANGELOG-ARCHIVE.md زیر همین عنوان. --}}
<div class="pbc-page" data-page="menus">
    <div class="pbc-crumb" data-goto="root"><i class="ti ti-arrow-big-right-lines"></i><span>فهرست‌ها</span></div>

    {{-- طبق درخواست صریح کاربر: چرخ‌دنده‌ی «نمایش خصوصیات
         پیشرفته فهرست» به‌جای آیکون تزئینیِ قبلی (fa-list) روی
         همین نوار سطح اول نشسته — نه بعد از وارد شدن به یک
         فهرست خاص، چون این تنظیم سراسری/مشترکه، نه مخصوص یک
         فهرست. `position:relative` روی خودِ نوار (نه یک اسپن
         کوچیک دور دکمه) تا پاپ‌آپ از لبه‌ی پنل ۳۰۰px بیرون
         نزنه — همون رفعِ باگِ قبلی این فایل. --}}
    <div class="pbc-section-bar" style="position:relative">
        <span>فهرست‌ها</span>
        <button type="button" id="pbcMenusEditorGearBtn" style="background:none;border:none;color:#4d94ff;cursor:pointer;font-size:13px;padding:0;line-height:1" title="نمایش خصوصیات پیشرفته فهرست"><i class="fa-solid fa-gear"></i></button>
        <div id="pbcMenusEditorGearMenu" class="pbc-layout-menu" style="width:240px;left:0;right:auto;top:100%;padding:12px;text-align:right">
            <div style="font-size:12.5px;font-weight:700;color:#dfe4ea;margin-bottom:8px">نمایش خصوصیات پیشرفته فهرست</div>
            <div id="pbcMenusEditorAdvancedToggles" style="display:flex;flex-direction:column;gap:4px"></div>
        </div>
    </div>
    <div id="pbcMenusList"></div>

    <div class="pbc-field">
        <button type="button" class="pbc-btn-small" id="pbcMenusCreateToggle" style="width:100%;text-align:center">ایجاد فهرست جدید</button>
        <div id="pbcMenusCreateForm" style="display:none;margin-top:10px">
            <input type="text" class="pb-input" id="pbcMenusCreateName" placeholder="نام فهرست" style="width:100%;margin-bottom:8px">
            <select class="pbc-select" id="pbcMenusCreateLocation" style="width:100%;margin-bottom:8px"></select>
            <div style="display:flex;gap:8px">
                <button type="button" class="pbc-btn-small" id="pbcMenusCreateSubmit">ایجاد</button>
                <button type="button" class="pbc-btn-small" id="pbcMenusCreateCancel">انصراف</button>
            </div>
            <p id="pbcMenusCreateError" style="color:#e74c3c;font-size:11px;margin-top:6px;display:none"></p>
        </div>
    </div>

    <div class="pbc-section-bar"><span>مکان‌های فهرست</span> <i class="fa-solid fa-location-dot"></i></div>
    <p class="pbc-field-hint" id="pbcMenusLocationsSummary" style="margin:0 16px 8px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"></p>
    <div class="pbc-field">
        <a href="javascript:void(0)" id="pbcMenusViewAllLocations" style="color:#4d94ff;font-size:12.5px;display:flex;align-items:center;justify-content:space-between;text-decoration:none">
            <span>مشاهده همه مکان‌ها</span> <i class="fa-solid fa-chevron-left"></i>
        </a>
    </div>
</div>

{{-- ═══ سطح ۳ — فهرست‌ها ‹ مکان‌ها (نمای پیشرفته) ═══
     هر دراپ‌داون، لیست کامل منوهای واقعی رو نشون می‌ده؛
     انتخاب یک منو یعنی AJAX واقعی به `admin.menus.update`
     (تغییر location همون منو) — طبق قید واقعی دیتابیس
     (unique)، اگه مکان قبلاً به یک منوی دیگه اختصاص داشته
     باشه، خطای واقعی سرور نمایش داده می‌شه (بدون هیچ منطق
     swap ابداعی). --}}
<div class="pbc-page" data-page="menus-locations">
    <div class="pbc-crumb" data-goto="menus"><i class="ti ti-arrow-big-right-lines"></i><span>فهرست‌ها - مکان‌ها</span></div>
    <div id="pbcMenusLocationsBody"></div>
</div>

{{-- ═══ سطح ۳ — فهرست‌ها ‹ ویرایشگر ═══
     پورت وانیلا-جاوااسکریپتِ کامل `menuItemsManager()`ی
     Alpine (`resources/views/admin/menus/edit.blade.php`) —
     همون درخت/Sortable/CRUD، روی همون داده‌ی واقعی. --}}
<div class="pbc-page" data-page="menus-editor">
    <div class="pbc-crumb" data-goto="menus"><i class="ti ti-arrow-big-right-lines"></i><span id="pbcMenusEditorCrumb">فهرست‌ها - ویرایش</span></div>

    <div class="pbc-field">
        <div class="pbc-field-label" style="margin-bottom:6px">
            <span>نام فهرست</span>
        </div>
        <input type="text" class="pb-input" id="pbcMenusEditorName" style="width:100%">
    </div>

    {{-- ترتیب طبق ویدیوی مرجع کاربر: آیتم‌های موجود بلافاصله
         زیر نام فهرست دیده می‌شن، بعد دکمه‌ی افزودن، بعد
         مکان‌ها (این‌بار به‌صورت لیست inline رادیویی — نه یک
         ناوبری به صفحه‌ی جدا)، بعد تنظیمات فهرست. --}}
    <ul id="pbcMenusEditorTree" style="list-style:none;margin:0;padding:0 16px 16px;display:flex;flex-direction:column;gap:6px"></ul>
    <p class="pbc-info-note" id="pbcMenusEditorEmpty" style="display:none">هنوز آیتمی اضافه نشده.</p>

    <div class="pbc-field">
        <button type="button" class="pbc-btn-small" id="pbcMenusEditorAddItemsBtn" style="width:100%;text-align:center">✕ افزودن موارد</button>
    </div>

    <div class="pbc-section-bar"><span>مکان‌های فهرست</span> <i class="fa-solid fa-location-dot"></i></div>
    <p class="pbc-info-note">اینجا جایی است که این فهرست ظاهر می‌شود. اگر می‌خواهید آن را تغییر دهید، مکان دیگری را انتخاب کنید.</p>
    <div class="pbc-field">
        <div id="pbcMenusEditorLocationList" style="display:flex;flex-direction:column;gap:2px"></div>
        <p id="pbcMenusEditorLocationError" style="color:#e74c3c;font-size:11px;margin-top:6px;display:none"></p>
    </div>

    <div class="pbc-section-bar"><span>تنظیمات فهرست</span> <i class="fa-solid fa-sliders"></i></div>
    <div class="pbc-field">
        <label style="display:flex;align-items:center;gap:6px;font-size:12px;color:#cfd6df;cursor:pointer">
            <input type="checkbox" class="pbc-checkbox" id="pbcMenusEditorAutoAddTopPages">
            افزودن خودکار برگه‌های رده‌بالا به این فهرست
        </label>
    </div>
    <div class="pbc-field" style="display:flex;align-items:center;justify-content:space-between">
        <span id="pbcMenusEditorSaving" style="font-size:11px;color:#9aa4b2;display:none">در حال ذخیره...</span>
        <a href="javascript:void(0)" id="pbcMenusEditorDelete" style="color:#e74c3c;font-size:12px;text-decoration:none">پاک کردن فهرست</a>
    </div>
</div>

{{-- ═══ پاپ‌آپ «افزودن موارد» به یک آیتم فهرست ═══ --}}
<div class="pbc-menu-picker-overlay" id="pbcMenuPickerOverlay">
    <div class="pbc-menu-picker-card">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px">
            <strong style="font-size:13px;color:#dfe4ea">افزودن موارد</strong>
            <button type="button" id="pbcMenuPickerClose" style="background:none;border:none;color:#9aa4b2;cursor:pointer;font-size:16px">✕</button>
        </div>
        {{-- جستجوی سراسریِ گروه‌ها — فقط عنوان هر آکاردئون رو
             فیلتر می‌کنه (عیناً همون الگوی اثبات‌شده‌ی جستجوی
             پنل «لیست المان‌ها»)، نه یک جستجوی متقاطعِ همه‌ی
             محتوا؛ برای پیدا کردن سریع «کدوم گروه» بین این
             همه گروه واقعی کافیه. --}}
        <input type="text" class="pb-input" id="pbcMenuPickerGroupSearch" placeholder="جستجوی گزینه‌های فهرست..." style="width:100%;margin-bottom:8px">
        <div style="border:1px solid #333e4d;border-radius:8px;padding:10px;margin-bottom:6px">
            <label class="pb-label" style="display:block;font-size:11.5px;margin-bottom:6px">پیوند دلخواه</label>
            <input type="text" class="pb-input" id="pbcMenuPickerCustomLabel" placeholder="عنوان" style="width:100%;margin-bottom:6px">
            <input type="text" class="pb-input" id="pbcMenuPickerCustomUrl" placeholder="آدرس URL" dir="ltr" style="width:100%;margin-bottom:6px">
            <button type="button" class="pbc-btn-small" id="pbcMenuPickerCustomAdd" style="width:100%;text-align:center">افزودن به فهرست</button>
        </div>
        <div id="pbcMenuPickerGroups">
            <div class="pbc-menu-picker-accordion-head" data-picker-group data-picker-section="pages">برگه‌ها <i class="fa-solid fa-chevron-down"></i></div>
            <div class="pbc-menu-picker-accordion-body" id="pbcMenuPickerPagesBody">
                <div style="display:flex;gap:6px;margin-bottom:6px">
                    <input type="text" class="pb-input" id="pbcMenuPickerPagesSearch" placeholder="جستجوی برگه..." style="flex:1">
                    <button type="button" class="pbc-btn-small" id="pbcMenuPickerPagesSearchBtn" style="flex:none;padding:0 10px"><i class="fa-solid fa-magnifying-glass"></i></button>
                </div>
                <div id="pbcMenuPickerPagesList" style="max-height:160px;overflow-y:auto"></div>
                <button type="button" class="pbc-btn-small" id="pbcMenuPickerPagesAdd" style="width:100%;text-align:center;margin-top:6px">افزودن به فهرست</button>
            </div>
            <div class="pbc-menu-picker-accordion-head" data-picker-group data-picker-section="posts">نوشته‌ها <i class="fa-solid fa-chevron-down"></i></div>
            <div class="pbc-menu-picker-accordion-body" id="pbcMenuPickerPostsBody">
                <div style="display:flex;gap:6px;margin-bottom:6px">
                    <input type="text" class="pb-input" id="pbcMenuPickerPostsSearch" placeholder="جستجوی نوشته..." style="flex:1">
                    <button type="button" class="pbc-btn-small" id="pbcMenuPickerPostsSearchBtn" style="flex:none;padding:0 10px"><i class="fa-solid fa-magnifying-glass"></i></button>
                </div>
                <div id="pbcMenuPickerPostsList" style="max-height:160px;overflow-y:auto"></div>
                <button type="button" class="pbc-btn-small" id="pbcMenuPickerPostsAdd" style="width:100%;text-align:center;margin-top:6px">افزودن به فهرست</button>
            </div>
            <div class="pbc-menu-picker-accordion-head" data-picker-group data-picker-section="products">محصولات <i class="fa-solid fa-chevron-down"></i></div>
            <div class="pbc-menu-picker-accordion-body" id="pbcMenuPickerProductsBody">
                <div style="display:flex;gap:6px;margin-bottom:6px">
                    <input type="text" class="pb-input" id="pbcMenuPickerProductsSearch" placeholder="جستجوی محصول..." style="flex:1">
                    <button type="button" class="pbc-btn-small" id="pbcMenuPickerProductsSearchBtn" style="flex:none;padding:0 10px"><i class="fa-solid fa-magnifying-glass"></i></button>
                </div>
                <div id="pbcMenuPickerProductsList" style="max-height:160px;overflow-y:auto"></div>
                <button type="button" class="pbc-btn-small" id="pbcMenuPickerProductsAdd" style="width:100%;text-align:center;margin-top:6px">افزودن به فهرست</button>
            </div>
            <div class="pbc-menu-picker-accordion-head" data-picker-group data-picker-section="categories">دسته‌ها <i class="fa-solid fa-chevron-down"></i></div>
            <div class="pbc-menu-picker-accordion-body" id="pbcMenuPickerCategoriesBody">
                <div style="display:flex;gap:6px;margin-bottom:6px">
                    <input type="text" class="pb-input" id="pbcMenuPickerCategoriesSearch" placeholder="جستجوی دسته..." style="flex:1">
                    <button type="button" class="pbc-btn-small" id="pbcMenuPickerCategoriesSearchBtn" style="flex:none;padding:0 10px"><i class="fa-solid fa-magnifying-glass"></i></button>
                </div>
                <div id="pbcMenuPickerCategoriesList" style="max-height:160px;overflow-y:auto"></div>
                <button type="button" class="pbc-btn-small" id="pbcMenuPickerCategoriesAdd" style="width:100%;text-align:center;margin-top:6px">افزودن به فهرست</button>
            </div>
            <div class="pbc-menu-picker-accordion-head" data-picker-group data-picker-section="tags">برچسب‌ها <i class="fa-solid fa-chevron-down"></i></div>
            <div class="pbc-menu-picker-accordion-body" id="pbcMenuPickerTagsBody">
                <div style="display:flex;gap:6px;margin-bottom:6px">
                    <input type="text" class="pb-input" id="pbcMenuPickerTagsSearch" placeholder="جستجوی برچسب..." style="flex:1">
                    <button type="button" class="pbc-btn-small" id="pbcMenuPickerTagsSearchBtn" style="flex:none;padding:0 10px"><i class="fa-solid fa-magnifying-glass"></i></button>
                </div>
                <div id="pbcMenuPickerTagsList" style="max-height:160px;overflow-y:auto"></div>
                <button type="button" class="pbc-btn-small" id="pbcMenuPickerTagsAdd" style="width:100%;text-align:center;margin-top:6px">افزودن به فهرست</button>
            </div>
            <div class="pbc-menu-picker-accordion-head" data-picker-group data-picker-section="productCategories">دسته‌بندی محصولات <i class="fa-solid fa-chevron-down"></i></div>
            <div class="pbc-menu-picker-accordion-body" id="pbcMenuPickerProductCategoriesBody">
                <div style="display:flex;gap:6px;margin-bottom:6px">
                    <input type="text" class="pb-input" id="pbcMenuPickerProductCategoriesSearch" placeholder="جستجوی دسته‌بندی..." style="flex:1">
                    <button type="button" class="pbc-btn-small" id="pbcMenuPickerProductCategoriesSearchBtn" style="flex:none;padding:0 10px"><i class="fa-solid fa-magnifying-glass"></i></button>
                </div>
                <div id="pbcMenuPickerProductCategoriesList" style="max-height:160px;overflow-y:auto"></div>
                <button type="button" class="pbc-btn-small" id="pbcMenuPickerProductCategoriesAdd" style="width:100%;text-align:center;margin-top:6px">افزودن به فهرست</button>
            </div>
            <div class="pbc-menu-picker-accordion-head" data-picker-group data-picker-section="productTags">برچسب‌های محصولات <i class="fa-solid fa-chevron-down"></i></div>
            <div class="pbc-menu-picker-accordion-body" id="pbcMenuPickerProductTagsBody">
                <div style="display:flex;gap:6px;margin-bottom:6px">
                    <input type="text" class="pb-input" id="pbcMenuPickerProductTagsSearch" placeholder="جستجوی برچسب..." style="flex:1">
                    <button type="button" class="pbc-btn-small" id="pbcMenuPickerProductTagsSearchBtn" style="flex:none;padding:0 10px"><i class="fa-solid fa-magnifying-glass"></i></button>
                </div>
                <div id="pbcMenuPickerProductTagsList" style="max-height:160px;overflow-y:auto"></div>
                <button type="button" class="pbc-btn-small" id="pbcMenuPickerProductTagsAdd" style="width:100%;text-align:center;margin-top:6px">افزودن به فهرست</button>
            </div>
            <div class="pbc-menu-picker-accordion-head" data-picker-group data-picker-section="routes">پیوندهای میانبر سایت <i class="fa-solid fa-chevron-down"></i></div>
            <div class="pbc-menu-picker-accordion-body" id="pbcMenuPickerRoutesBody">
                <div style="display:flex;gap:6px;margin-bottom:6px">
                    <input type="text" class="pb-input" id="pbcMenuPickerRoutesSearch" placeholder="جستجوی پیوند..." style="flex:1">
                    <button type="button" class="pbc-btn-small" id="pbcMenuPickerRoutesSearchBtn" style="flex:none;padding:0 10px"><i class="fa-solid fa-magnifying-glass"></i></button>
                </div>
                <div id="pbcMenuPickerRoutesList" style="max-height:160px;overflow-y:auto"></div>
                <button type="button" class="pbc-btn-small" id="pbcMenuPickerRoutesAdd" style="width:100%;text-align:center;margin-top:6px">افزودن به فهرست</button>
            </div>
        </div>
        <p class="pbc-info-note" id="pbcMenuPickerGroupEmpty" style="display:none">هیچ گروهی با این عبارت پیدا نشد.</p>
    </div>
</div>
