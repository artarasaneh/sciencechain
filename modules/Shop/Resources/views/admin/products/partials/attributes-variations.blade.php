{{--
    تب «ویژگی‌ها» + تب «متغیرها» — دقیقاً همان تفکیک ووکامرس:
    در «ویژگی‌ها» از بین ویژگی‌های global (تعریف‌شده در admin/shop/attributes) چند تا
    برای این محصول انتخاب می‌شود + مقادیرشان + اینکه در متغیرها استفاده شود یا نه؛
    در «متغیرها» از ترکیب مقادیرِ ویژگی‌های علامت‌خورده، تنوع‌های واقعی محصول
    (SKU/قیمت/موجودی جدا) ساخته می‌شود.

    ورودی‌ها: $attributes (Collection ProductAttribute با values)، $selectedAttributesData،
    $variationsData — هر دو از ProductController آماده و پاس داده می‌شوند.
--}}
<div class="bg-white rounded-xl shadow-sm border border-gray-100"
     x-data="productAttributesVariations({
        attributes: @js($attributes->map(fn ($a) => [
            'id'    => $a->id,
            'name'  => $a->name,
            'type'  => $a->type,
            'values'=> $a->values->map(fn ($v) => ['id' => $v->id, 'value' => $v->value, 'color_code' => $v->color_code])->values(),
        ])->values()),
        selected: @js($selectedAttributesData),
        variations: @js($variationsData),
     })">

    <div class="flex border-b border-gray-100">
        <button type="button" @click="tab = 'attributes'"
                class="px-4 py-3 text-sm font-medium border-b-2 transition"
                :class="tab === 'attributes' ? 'border-blue-600 text-blue-600' : 'border-transparent text-gray-500'">
            ویژگی‌ها
        </button>
        <button type="button" @click="tab = 'variations'"
                class="px-4 py-3 text-sm font-medium border-b-2 transition"
                :class="tab === 'variations' ? 'border-blue-600 text-blue-600' : 'border-transparent text-gray-500'">
            متغیرها
            <span x-show="variations.length" x-text="'(' + variations.length + ')'" class="text-gray-400"></span>
        </button>
    </div>

    {{-- تب ویژگی‌ها --}}
    <div class="p-5" x-show="tab === 'attributes'">
        @if($attributes->isEmpty())
            <p class="text-xs text-gray-400">
                هنوز هیچ ویژگی‌ای تعریف نشده. اول از
                <a href="{{ route('admin.shop.attributes.index') }}" target="_blank" class="text-blue-600 hover:underline">صفحه‌ی مدیریت ویژگی‌ها</a>
                چند ویژگی (مثل رنگ یا سایز) و مقادیرشان را تعریف کنید.
            </p>
        @else
            <div class="space-y-2">
                <template x-for="attr in attributes" :key="attr.id">
                    <div class="border border-gray-100 rounded-lg p-3">
                        <div class="flex items-center justify-between">
                            <label class="flex items-center gap-2 cursor-pointer flex-1">
                                <input type="checkbox" :checked="!!selected[attr.id]"
                                       @change="toggleAttribute(attr.id, $event.target.checked)"
                                       class="w-4 h-4 text-blue-600 rounded border-gray-300">
                                <span class="text-sm font-medium text-gray-700" x-text="attr.name"></span>
                            </label>
                            <button type="button" x-show="!!selected[attr.id]" @click="selected[attr.id].open = !selected[attr.id].open"
                                    class="text-xs text-gray-400 hover:text-gray-600">
                                <span x-text="selected[attr.id] && selected[attr.id].open ? 'بستن' : 'مقادیر'"></span>
                            </button>
                        </div>

                        <template x-if="selected[attr.id] && selected[attr.id].open">
                            <div class="mt-3 pr-6 space-y-3">
                                <div>
                                    <p class="text-xs text-gray-500 mb-1.5">مقادیر:</p>
                                    <div class="flex flex-wrap gap-1.5">
                                        <template x-for="val in attr.values" :key="val.id">
                                            <label class="flex items-center gap-1 border rounded px-2 py-1 cursor-pointer text-xs transition"
                                                   :class="isValueSelected(attr.id, val.id) ? 'bg-blue-50 border-blue-300 text-blue-700' : 'border-gray-200 text-gray-600'">
                                                <input type="checkbox" class="hidden"
                                                       :checked="isValueSelected(attr.id, val.id)"
                                                       @change="toggleValue(attr.id, val.id); $nextTick(() => generateVariations())">
                                                <span x-show="val.color_code" class="w-3 h-3 rounded-full border border-gray-200 inline-block" :style="'background:' + val.color_code"></span>
                                                <span x-text="val.value"></span>
                                            </label>
                                        </template>
                                        <template x-if="attr.values.length === 0">
                                            <span class="text-xs text-gray-300">این ویژگی هنوز مقداری ندارد.</span>
                                        </template>
                                    </div>
                                </div>
                                <label class="flex items-center gap-2 cursor-pointer">
                                    <input type="checkbox" :checked="!!selected[attr.id].used_for_variations"
                                           @change="selected[attr.id].used_for_variations = $event.target.checked; $nextTick(() => generateVariations())"
                                           class="w-4 h-4 text-blue-600 rounded border-gray-300">
                                    <span class="text-xs text-gray-600">استفاده در متغیرها (Variations)</span>
                                </label>
                                <p x-show="selected[attr.id].used_for_variations" class="text-[11px] text-gray-400">
                                    با هر تغییر مقادیر، ترکیب‌های جدید خودکار در تب «متغیرها» اضافه می‌شوند —
                                    فقط کافیست قیمت/موجودی هرکدام را پر کنید.
                                </p>
                            </div>
                        </template>

                        {{-- فیلدهای مخفی برای ارسال ساختاریافته به سرور --}}
                        <template x-if="!!selected[attr.id]">
                            <div>
                                <input type="hidden" :name="`product_attributes[${attr.id}][enabled]`" value="1">
                                <input type="hidden" :name="`product_attributes[${attr.id}][used_for_variations]`"
                                       :value="selected[attr.id].used_for_variations ? 1 : 0">
                                <template x-for="vid in (selected[attr.id].value_ids || [])" :key="vid">
                                    <input type="hidden" :name="`product_attributes[${attr.id}][value_ids][]`" :value="vid">
                                </template>
                            </div>
                        </template>
                    </div>
                </template>
            </div>
        @endif
    </div>

    {{-- تب متغیرها --}}
    <div class="p-5" x-show="tab === 'variations'">
        <template x-if="variableAttributes.length === 0">
            <p class="text-xs text-gray-400">
                برای ساخت متغیر، در تب «ویژگی‌ها» حداقل یک ویژگی را انتخاب، چند مقدار برایش
                تیک بزنید و «استفاده در متغیرها» را فعال کنید.
            </p>
        </template>

        <div x-show="variableAttributes.length > 0">
            <div class="flex items-center justify-between mb-3">
                <button type="button" @click="generateVariations()"
                        class="text-xs bg-blue-50 text-blue-700 hover:bg-blue-100 px-3 py-1.5 rounded-lg font-medium transition">
                    تولید همه‌ی ترکیب‌ها
                </button>
                <button type="button" @click="addVariationRow()" class="text-xs text-blue-600 hover:text-blue-800">
                    + افزودن دستی
                </button>
            </div>

            {{-- عملیات دسته‌جمعی — فقط روی state محلی (Alpine) اعمال می‌شود، تا
                 «ذخیره تغییرات» زده نشود چیزی واقعاً در دیتابیس تغییر نمی‌کند --}}
            <div x-show="variations.length > 0" class="flex items-center gap-2 mb-3 pb-3 border-b border-gray-100">
                <select x-model="bulkAction" class="border border-gray-200 rounded px-2 py-1.5 text-xs focus:outline-none">
                    <option value="">عملیات دسته‌جمعی روی همه‌ی متغیرها...</option>
                    <option value="set_price">تعیین قیمت برای همه</option>
                    <option value="set_compare_price">تعیین قیمت قبل از تخفیف برای همه</option>
                    <option value="set_in_stock">علامت‌گذاری همه به‌عنوان موجود</option>
                    <option value="set_out_of_stock">علامت‌گذاری همه به‌عنوان ناموجود</option>
                    <option value="enable_all">فعال‌کردن همه</option>
                    <option value="disable_all">غیرفعال‌کردن همه</option>
                    <option value="delete_all">حذف همه‌ی متغیرها</option>
                </select>
                <button type="button" @click="applyBulkAction()"
                        class="text-xs bg-gray-100 hover:bg-gray-200 text-gray-700 px-3 py-1.5 rounded-lg font-medium transition">
                    اعمال
                </button>
            </div>

            <p x-show="variations.length === 0" class="text-xs text-gray-400 mb-3">هنوز هیچ متغیری ساخته نشده.</p>

            <div class="space-y-2">
                <template x-for="(row, index) in variations" :key="row._key">
                    <div class="border border-gray-100 rounded-lg p-3 bg-gray-50 space-y-2">
                        <div class="flex flex-wrap gap-2 items-center">
                            <template x-for="attr in variableAttributes" :key="attr.id">
                                <select :name="`variations[${index}][value_ids][${attr.id}]`"
                                        @change="row.attrValues[attr.id] = $event.target.value"
                                        class="border border-gray-200 rounded px-2 py-1.5 text-xs focus:outline-none">
                                    <option value="" x-text="'— ' + attr.name + ' —'"></option>
                                    <template x-for="val in attr.values" :key="val.id">
                                        <option :value="val.id" :selected="String(row.attrValues[attr.id] ?? '') === String(val.id)" x-text="val.value"></option>
                                    </template>
                                </select>
                            </template>
                            <button type="button" @click="removeVariationRow(index)" class="text-red-400 hover:text-red-600 p-1 mr-auto">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>
                        <div class="flex flex-wrap gap-3 items-center">
                            {{--
                                عکس اختصاصی این متغیر — عمداً از $refs استفاده نشده: چون این بلوک
                                داخل x-for تکرار می‌شود، هر x-ref با یک اسم ثابت (مثلاً «imageInput»)
                                در همه‌ی تکرارها روی یک کلید مشترک در $refs کامپوننت رجیستر می‌شود و
                                فقط آخرین‌ش باقی می‌ماند — یعنی کلیک روی «انتخاب عکس» هر ردیف، عملاً
                                اینپوت فایلِ ردیف دیگری (آخرین ردیف) را باز می‌کرد. به‌جایش با
                                closest/querySelector مستقیم به اینپوت فایل همین ردیف می‌رسیم.
                            --}}
                            <div class="flex items-center gap-2 pb-variation-image-picker">
                                <div @click="window.openMediaPicker({ folder: 'products', onSelect: (file) => { row.previewUrl = file.url; row.pickedPath = file.path; row.removeImage = false; } })"
                                     class="w-12 h-12 rounded-lg border border-gray-200 hover:border-blue-400 overflow-hidden bg-white flex-shrink-0 flex items-center justify-center cursor-pointer transition">
                                    <img x-show="row.previewUrl || (row.existingImageUrl && !row.removeImage)"
                                         :src="row.previewUrl || row.existingImageUrl" class="w-full h-full object-cover">
                                    <svg x-show="!row.previewUrl && (!row.existingImageUrl || row.removeImage)"
                                         class="w-5 h-5 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14M14 8h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                    </svg>
                                </div>
                                <div class="flex flex-col gap-0.5">
                                    <button type="button"
                                            @click="window.openMediaPicker({ folder: 'products', onSelect: (file) => { row.previewUrl = file.url; row.pickedPath = file.path; row.removeImage = false; } })"
                                            class="text-[11px] text-blue-600 hover:text-blue-800 text-right">
                                        انتخاب عکس
                                    </button>
                                    <button type="button" x-show="row.previewUrl || (row.existingImageUrl && !row.removeImage)"
                                            @click="row.previewUrl = null; row.pickedPath = null; row.removeImage = true"
                                            class="text-[11px] text-red-500 hover:text-red-700 text-right">
                                        حذف عکس
                                    </button>
                                </div>
                                <input type="hidden" :name="`variations[${index}][image_path]`" :value="row.pickedPath || ''">
                                <input type="hidden" :name="`variations[${index}][existing_image]`" :value="row.existingImagePath || ''">
                                <input type="hidden" :name="`variations[${index}][remove_image]`" :value="row.removeImage ? 1 : 0">
                            </div>

                            <input type="text" :name="`variations[${index}][sku]`" x-model="row.sku"
                                   placeholder="SKU" class="border border-gray-200 rounded px-2 py-1.5 text-xs w-28 focus:outline-none">
                            <input type="number" :name="`variations[${index}][price]`" x-model="row.price"
                                   placeholder="قیمت" class="border border-gray-200 rounded px-2 py-1.5 text-xs w-24 focus:outline-none">
                            <input type="number" :name="`variations[${index}][compare_price]`" x-model="row.compare_price"
                                   placeholder="قیمت قبل تخفیف" class="border border-gray-200 rounded px-2 py-1.5 text-xs w-28 focus:outline-none">
                            <input type="number" step="0.001" :name="`variations[${index}][weight]`" x-model="row.weight"
                                   placeholder="وزن (kg)" class="border border-gray-200 rounded px-2 py-1.5 text-xs w-24 focus:outline-none">
                            <label class="flex items-center gap-1 text-xs text-gray-500">
                                <input type="checkbox" :name="`variations[${index}][manage_stock]`" value="1" x-model="row.manage_stock" class="w-3.5 h-3.5">
                                مدیریت موجودی
                            </label>
                            <input type="number" x-show="row.manage_stock" :name="`variations[${index}][stock]`" x-model="row.stock"
                                   placeholder="موجودی" class="border border-gray-200 rounded px-2 py-1.5 text-xs w-20 focus:outline-none">
                            <select x-show="!row.manage_stock" :name="`variations[${index}][stock_status]`" x-model="row.stock_status"
                                    class="border border-gray-200 rounded px-2 py-1.5 text-xs focus:outline-none">
                                <option value="in_stock">موجود</option>
                                <option value="out_of_stock">ناموجود</option>
                                <option value="on_backorder">پیش‌سفارش</option>
                            </select>
                            <label class="flex items-center gap-1 text-xs text-gray-500">
                                <input type="checkbox" :name="`variations[${index}][is_default]`" value="1" x-model="row.is_default" class="w-3.5 h-3.5">
                                پیش‌فرض
                            </label>
                            <label class="flex items-center gap-1 text-xs text-gray-500">
                                <input type="checkbox" :name="`variations[${index}][is_active]`" value="1" x-model="row.is_active" class="w-3.5 h-3.5">
                                فعال
                            </label>
                        </div>
                        {{--
                            گالری + توضیحات اختصاصی متغیر. ستون images متغیر یک آرایه است: عضو اول
                            همان «عکس متغیر» بالاست، بقیه همین گالری. در صفحه‌ی محصول، انتخاب این
                            متغیر گالری اصلی را با این عکس‌ها جایگزین و توضیحاتش را نمایش می‌دهد.
                        --}}
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-[11px] text-gray-500">گالری متغیر:</span>
                            <template x-for="(img, gi) in row.gallery" :key="img.path + '-' + gi">
                                <div class="relative w-10 h-10 rounded border border-gray-200 overflow-hidden bg-white">
                                    <img :src="img.url" class="w-full h-full object-cover" alt="">
                                    <button type="button" @click="row.gallery.splice(gi, 1)" title="حذف از گالری"
                                            class="absolute top-0 left-0 w-4 h-4 bg-red-500 text-white text-[10px] leading-4 text-center">×</button>
                                    <input type="hidden" :name="`variations[${index}][gallery_paths][]`" :value="img.path">
                                </div>
                            </template>
                            <button type="button"
                                    @click="window.openMediaPicker({ folder: 'products', multiple: true, onSelect: (files) => { (Array.isArray(files) ? files : [files]).forEach(f => row.gallery.push({ path: f.path, url: f.url })); } })"
                                    class="text-[11px] text-blue-600 hover:text-blue-800">
                                + افزودن به گالری
                            </button>
                        </div>
                        <textarea :name="`variations[${index}][description]`" x-model="row.description" rows="2"
                                  placeholder="توضیحات این متغیر (اختیاری) — در صفحه‌ی محصول بعد از انتخاب همین متغیر نمایش داده می‌شود"
                                  class="w-full border border-gray-200 rounded px-2 py-1.5 text-xs focus:outline-none" style="min-height:52px"></textarea>
                    </div>
                </template>
            </div>
        </div>
    </div>
</div>

@once
    @push('scripts')
    <script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('productAttributesVariations', ({ attributes, selected, variations }) => ({
            tab: 'attributes',
            attributes,
            selected,
            variations,
            bulkAction: '',

            init() {
                // اگر ویژگی‌ای «استفاده در متغیرها» دارد — چه هنوز هیچ متغیری
                // ساخته نشده باشد، چه ردیف‌های متغیر موجود باشند ولی مقدار
                // ویژگی‌شان (مثلاً به‌خاطر یک ذخیره‌ی قدیمی‌تر/ناقص) خالی مانده
                // باشد — خودکار ترکیب‌های گمشده را می‌سازد/به ردیف‌های ناقص
                // اختصاص می‌دهد. generateVariations() خودش idempotent است:
                // به ردیف‌هایی که مقدار درست دارند دست نمی‌زند.
                if (this.variableAttributes.length > 0) {
                    this.generateVariations();
                }
            },

            get variableAttributes() {
                return this.attributes
                    .filter(a => this.selected[a.id] && this.selected[a.id].used_for_variations && (this.selected[a.id].value_ids || []).length > 0)
                    .map(a => ({
                        ...a,
                        values: a.values.filter(v => (this.selected[a.id].value_ids || []).includes(v.id)),
                    }));
            },

            toggleAttribute(id, checked) {
                if (checked) {
                    this.selected[id] = this.selected[id] || { value_ids: [], used_for_variations: false };
                    this.selected[id].open = true;
                } else {
                    delete this.selected[id];
                }
            },
            isValueSelected(attrId, valId) {
                return !!(this.selected[attrId] && (this.selected[attrId].value_ids || []).includes(valId));
            },
            toggleValue(attrId, valId) {
                if (!this.selected[attrId]) return;
                const arr = this.selected[attrId].value_ids || [];
                const idx = arr.indexOf(valId);
                if (idx === -1) arr.push(valId); else arr.splice(idx, 1);
                this.selected[attrId].value_ids = arr;
            },
            // قیمت پیش‌فرض ردیف متغیر جدید = «قیمت» اصلی محصول. بدون این، هر
            // ترکیبی که generateVariations() خودکار (با هر تیک مقدار ویژگی)
            // می‌سازد قیمت خالی دارد و ذخیره‌ی کل فرم با خطای
            // variations.N.price رد می‌شود. قیمت ۰/خالی عمداً کپی نمی‌شود تا
            // متغیری بی‌صدا با قیمت صفر ذخیره نشود (خطای اعتبارسنجی بماند).
            basePrice() {
                const input = (this.$root.closest('form') || document).querySelector('input[name="price"]');
                const value = input ? String(input.value ?? '').trim() : '';
                return Number(value) > 0 ? value : '';
            },
            newRow(attrValues = {}) {
                return {
                    _key: 'v' + Date.now() + Math.random(),
                    sku: '', price: this.basePrice(), compare_price: '', stock: 0, weight: '', is_default: false, is_active: true,
                    manage_stock: false, stock_status: 'in_stock',
                    attrValues,
                    existingImagePath: null, existingImageUrl: null, previewUrl: null, pickedPath: null, removeImage: false,
                    gallery: [], description: '',
                };
            },
            addVariationRow() {
                this.variations.push(this.newRow());
            },
            removeVariationRow(i) {
                this.variations.splice(i, 1);
            },
            applyBulkAction() {
                if (!this.bulkAction || this.variations.length === 0) return;

                switch (this.bulkAction) {
                    case 'set_price': {
                        const val = prompt('قیمت جدید برای همه‌ی متغیرها (تومان):');
                        if (val === null || val === '') break;
                        this.variations.forEach(r => r.price = val);
                        break;
                    }
                    case 'set_compare_price': {
                        const val = prompt('قیمت قبل از تخفیف برای همه‌ی متغیرها (تومان، خالی بگذارید تا حذف شود):');
                        if (val === null) break;
                        this.variations.forEach(r => r.compare_price = val);
                        break;
                    }
                    case 'set_in_stock':
                        this.variations.forEach(r => { r.manage_stock = false; r.stock_status = 'in_stock'; });
                        break;
                    case 'set_out_of_stock':
                        this.variations.forEach(r => { r.manage_stock = false; r.stock_status = 'out_of_stock'; });
                        break;
                    case 'enable_all':
                        this.variations.forEach(r => r.is_active = true);
                        break;
                    case 'disable_all':
                        this.variations.forEach(r => r.is_active = false);
                        break;
                    case 'delete_all':
                        if (confirm('همه‌ی متغیرها حذف شوند؟ (این تغییر فقط با زدن «ذخیره تغییرات» نهایی می‌شود)')) {
                            this.variations = [];
                        }
                        break;
                }

                this.bulkAction = '';
            },
            generateVariations() {
                const attrs = this.variableAttributes;
                if (!attrs.length) return;

                let combos = [{}];
                attrs.forEach(attr => {
                    const next = [];
                    combos.forEach(combo => {
                        attr.values.forEach(v => next.push({ ...combo, [attr.id]: v.id }));
                    });
                    combos = next;
                });

                const signature = combo => attrs.map(a => String(combo[a.id] ?? '')).join('|');
                const isComplete = row => attrs.every(a => {
                    const v = row.attrValues[a.id];
                    return v !== undefined && v !== null && v !== '';
                });

                // ترکیب‌هایی که از قبل توسط یک ردیف کامل (با مقدار واقعی، نه
                // خالی) اشغال شده‌اند را نادیده بگیر — تا این تابع بدون خطر
                // چند بار (هر بار باز شدن صفحه، هر تغییر تیک) اجرا بشه.
                const claimed = new Set(
                    this.variations.filter(isComplete).map(row => signature(row.attrValues))
                );
                const unclaimedCombos = combos.filter(c => !claimed.has(signature(c)));

                // اول: ردیف‌های ناقص موجود (مثلاً از یک ذخیره‌ی قدیمی‌تر که
                // مقدار ویژگی‌شان درست ثبت نشده بود) را با یکی از ترکیب‌های
                // باقی‌مانده پر کن — به‌جای ساختن یک ردیف تکراری جدید.
                this.variations.filter(row => !isComplete(row)).forEach(row => {
                    if (unclaimedCombos.length === 0) return;
                    row.attrValues = unclaimedCombos.shift();
                });

                // هرچه ترکیب باقی مانده (چون ردیف ناقصی برای پرکردن نبود)،
                // یک ردیف جدید برایش بساز.
                unclaimedCombos.forEach(combo => {
                    this.variations.push(this.newRow(combo));
                });
            },
        }));
    });
    </script>
    @endpush
@endonce
