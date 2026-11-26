@extends('admin.layouts.app')

@section('title', 'ویرایش ویجت')
@section('page-title', 'ویرایش ویجت: ' . $widget->title)

{{-- Font Awesome از app.js (Vite) بارگذاری می‌شود --}}

@section('content')

@if(session('success'))
    <div class="mb-4 flex items-center gap-2 bg-green-50 border border-green-200 text-green-700 rounded-xl px-4 py-3 text-sm">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
        {{ session('success') }}
    </div>
@endif

<div class="grid grid-cols-1 lg:grid-cols-2 gap-5"
     x-data="{ type: '{{ old('type', $widget->type) }}' }">

    {{-- ===================== اطلاعات ویجت ===================== --}}
    <div>
        <h3 class="text-sm font-semibold text-gray-700 mb-3">اطلاعات ویجت</h3>
        <form method="POST" action="{{ route('admin.widgets.update', $widget) }}">
            @csrf @method('PUT')

            <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 space-y-4">
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">عنوان</label>
                    <input type="text" name="title" value="{{ old('title', $widget->title) }}" required
                           class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-300">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">نوع</label>
                    <select name="type" x-model="type"
                            class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-300">
                        <option value="links"        {{ $widget->type === 'links'        ? 'selected' : '' }}>لیست لینک (links)</option>
                        <option value="menu"         {{ $widget->type === 'menu'         ? 'selected' : '' }}>منو (menu)</option>
                        <option value="text"         {{ $widget->type === 'text'         ? 'selected' : '' }}>متن ساده (text)</option>
                        <option value="html"         {{ $widget->type === 'html'         ? 'selected' : '' }}>HTML آزاد (html)</option>
                        <option value="recent_posts" {{ $widget->type === 'recent_posts' ? 'selected' : '' }}>آخرین مقالات (recent_posts)</option>
                        <option value="social"       {{ $widget->type === 'social'       ? 'selected' : '' }}>شبکه‌های اجتماعی (social)</option>
                    </select>
                </div>

                {{-- ردیف‌های شبکه اجتماعی — فقط برای نوع social --}}
                <div id="social-repeater" x-show="type === 'social'" x-cloak
                     x-data='socialRepeater(@json($widget->type === "social" ? (json_decode($widget->content ?? "[]", true) ?: []) : old("social", [])))'>
                    <label class="block text-xs font-medium text-gray-600 mb-2">ردیف‌های شبکه اجتماعی</label>

                    <ul class="space-y-2 mb-3" x-ref="list" x-init="initSortable($refs.list)">
                        <template x-for="(row, index) in rows" :key="index">
                            <li data-social-row class="flex items-center gap-2 bg-gray-50 rounded-lg px-3 py-2">
                                <span class="drag-handle cursor-move text-gray-400 flex-shrink-0" title="جابجایی">⠿</span>
                                <i class="flex-shrink-0 w-5 text-center text-gray-600" :class="row.icon || 'fa-regular fa-circle-question'"></i>
                                <input type="text" :name="'social[' + index + '][icon]'" x-model="row.icon"
                                       placeholder="کلاس آیکون — مثل fa-brands fa-instagram"
                                       class="flex-1 min-w-0 rounded-lg border border-gray-200 px-2 py-1.5 text-xs">
                                <input type="text" :name="'social[' + index + '][label]'" x-model="row.label"
                                       placeholder="برچسب (اختیاری)"
                                       class="flex-1 min-w-0 rounded-lg border border-gray-200 px-2 py-1.5 text-xs">
                                <input type="text" :name="'social[' + index + '][url]'" x-model="row.url"
                                       placeholder="آدرس URL"
                                       class="flex-1 min-w-0 rounded-lg border border-gray-200 px-2 py-1.5 text-xs">
                                <button type="button" @click="removeRow(index)"
                                        class="text-red-500 hover:text-red-700 text-xs flex-shrink-0">حذف</button>
                            </li>
                        </template>
                        <li x-show="rows.length === 0" class="text-xs text-gray-400 text-center py-2">
                            هنوز ردیفی اضافه نشده.
                        </li>
                    </ul>

                    <button type="button" @click="addRow()"
                            class="text-xs text-blue-600 hover:underline">+ افزودن ردیف</button>
                </div>

                {{-- فیلد محتوا — فقط برای انواع text و html --}}
                <div x-show="type === 'text' || type === 'html'" x-cloak>
                    <label class="block text-xs font-medium text-gray-600 mb-1">
                        <span x-show="type === 'text'">متن</span>
                        <span x-show="type === 'html'">کد HTML</span>
                    </label>
                    <textarea name="content" rows="5"
                              class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-blue-300"
                              >{{ old('content', $widget->content) }}</textarea>
                </div>

                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">ترتیب</label>
                    <input type="number" name="order" value="{{ old('order', $widget->order) }}" min="0"
                           class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-300">
                </div>
                <div class="flex items-center gap-2">
                    <input type="checkbox" name="is_active" id="is_active" value="1"
                           {{ $widget->is_active ? 'checked' : '' }}
                           class="w-4 h-4 rounded text-blue-600">
                    <label for="is_active" class="text-sm text-gray-700">فعال</label>
                </div>
            </div>

            <button type="submit"
                    class="mt-3 inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-5 py-2.5 rounded-lg transition">
                ذخیره تغییرات
            </button>
        </form>
    </div>

    {{-- زبان این ابزارک — ماژول چندزبانگی (translation). عمداً **بیرون** از فرم بالا است:
         HTML تودرتو کردن <form> را نمی‌دهد --}}
    @if(module_active('translation') && view()->exists('translation::language-box'))
        @include('translation::language-box', ['model' => $widget, 'type' => 'widget', 'label' => 'ابزارک'])
    @endif

    {{-- ===================== مدیریت آیتم‌ها — فقط برای links و menu ===================== --}}
    <div x-show="type === 'links' || type === 'menu'" x-cloak
         x-data="widgetItemsManager({{ $widget->id }}, @json($widget->items))">
        <h3 class="text-sm font-semibold text-gray-700 mb-3">آیتم‌های ویجت</h3>

        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">

            {{-- لیست آیتم‌ها --}}
            <ul class="space-y-2 mb-4">
                <template x-for="(item, index) in items" :key="item.id">
                    <li class="flex items-center gap-2 bg-gray-50 rounded-lg px-3 py-2 text-sm">

                        {{-- دکمه‌های جابجایی --}}
                        <div class="flex flex-col gap-0.5 flex-shrink-0">
                            <button type="button" @click="moveUp(index)"
                                    :disabled="index === 0"
                                    class="text-gray-400 hover:text-gray-700 disabled:opacity-25 disabled:cursor-not-allowed leading-none">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 15l7-7 7 7"/>
                                </svg>
                            </button>
                            <button type="button" @click="moveDown(index)"
                                    :disabled="index >= items.length - 1"
                                    class="text-gray-400 hover:text-gray-700 disabled:opacity-25 disabled:cursor-not-allowed leading-none">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/>
                                </svg>
                            </button>
                        </div>

                        {{-- وضعیت فعال --}}
                        <span class="w-1.5 h-1.5 rounded-full flex-shrink-0"
                              :class="item.is_active ? 'bg-green-400' : 'bg-gray-300'"></span>

                        {{-- اطلاعات --}}
                        <div class="flex-1 min-w-0">
                            <span class="font-medium text-gray-800" x-text="item.title"></span>
                            <span class="text-gray-400 text-xs mr-2" x-text="item.url ?? ''"></span>
                            <span class="text-gray-300 text-xs mr-1"
                                  x-show="item.target === '_blank'">(تب جدید)</span>
                        </div>

                        {{-- دکمه‌های عملیات --}}
                        <button type="button" @click="editItem(item)"
                                class="text-xs text-blue-600 hover:underline flex-shrink-0">ویرایش</button>
                        <button type="button" @click="deleteItem(item.id)"
                                class="text-xs text-red-500 hover:underline flex-shrink-0">حذف</button>
                    </li>
                </template>

                <li x-show="items.length === 0" class="text-xs text-gray-400 text-center py-3">
                    هنوز آیتمی اضافه نشده.
                </li>
            </ul>

            {{-- فرم افزودن/ویرایش آیتم --}}
            <div class="border-t border-gray-100 pt-4" x-show="showForm">
                <p class="text-xs font-medium text-gray-600 mb-3" x-text="editingId ? 'ویرایش آیتم' : 'آیتم جدید'"></p>
                <div class="space-y-3">
                    <input type="text" x-model="form.title" placeholder="عنوان لینک *"
                           class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-300">
                    <input type="text" x-model="form.url" placeholder="آدرس URL *"
                           class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-300">
                    <div class="flex items-center gap-4">
                        <select x-model="form.target"
                                class="rounded-lg border border-gray-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-300">
                            <option value="_self">همان تب</option>
                            <option value="_blank">تب جدید</option>
                        </select>
                        <label class="flex items-center gap-2 text-sm text-gray-700 cursor-pointer">
                            <input type="checkbox" x-model="form.is_active" class="w-4 h-4 rounded text-blue-600">
                            فعال
                        </label>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" @click="saveItem"
                                class="bg-blue-600 hover:bg-blue-700 text-white text-xs font-medium px-4 py-2 rounded-lg transition">
                            <span x-text="editingId ? 'بروزرسانی' : 'افزودن'"></span>
                        </button>
                        <button type="button" @click="cancelEdit"
                                class="text-xs text-gray-500 hover:text-gray-700">انصراف</button>
                    </div>
                </div>
            </div>

            <button type="button" @click="showForm = true; editingId = null; resetForm()"
                    x-show="!showForm"
                    class="mt-3 inline-flex items-center gap-1 text-sm text-blue-600 hover:underline">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                افزودن آیتم
            </button>
        </div>
    </div>

    {{-- توضیح برای recent_posts --}}
    <div x-show="type === 'recent_posts'" x-cloak>
        <h3 class="text-sm font-semibold text-gray-700 mb-3">نمایش خودکار</h3>
        <div class="bg-blue-50 border border-blue-100 rounded-xl p-4 text-sm text-blue-700">
            این ویجت به‌صورت خودکار آخرین مقالات سایت را نمایش می‌دهد (پیش‌فرض ۵ مقاله؛ تعداد از «کاستومایزر ‹ ابزارک‌ها» قابل تنظیم است) و نیازی به تنظیم آیتم ندارد.
        </div>
    </div>

    {{-- توضیح برای text و html --}}
    <div x-show="type === 'text' || type === 'html'" x-cloak>
        <h3 class="text-sm font-semibold text-gray-700 mb-3">راهنما</h3>
        <div class="bg-gray-50 border border-gray-100 rounded-xl p-4 text-sm text-gray-600">
            <span x-show="type === 'text'">محتوای متنی در فیلد «متن» وارد کنید. بدون تگ HTML نمایش داده می‌شود.</span>
            <span x-show="type === 'html'">کد HTML کامل وارد کنید. دقت داشته باشید کد مستقیم render می‌شود.</span>
        </div>
    </div>

</div>

@push('scripts')
<script>
function widgetItemsManager(widgetId, initialItems) {
    return {
        widgetId,
        items: initialItems ?? [],
        showForm: false,
        editingId: null,
        form: { title: '', url: '', target: '_self', is_active: true },
        csrf: document.querySelector('meta[name=csrf-token]').content,

        resetForm() {
            this.form = { title: '', url: '', target: '_self', is_active: true };
        },

        editItem(item) {
            this.editingId = item.id;
            this.form = { title: item.title, url: item.url ?? '', target: item.target ?? '_self', is_active: !!item.is_active };
            this.showForm = true;
        },

        cancelEdit() {
            this.showForm = false;
            this.editingId = null;
            this.resetForm();
        },

        async saveItem() {
            if (!this.form.title.trim() || !this.form.url.trim()) return;
            const url = this.editingId
                ? `/admin/widgets/${this.widgetId}/items/${this.editingId}`
                : `/admin/widgets/${this.widgetId}/items`;

            const res = await fetch(url, {
                method: this.editingId ? 'PUT' : 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': this.csrf },
                body: JSON.stringify(this.form),
            });
            const data = await res.json();
            if (data.success) {
                if (this.editingId) {
                    const idx = this.items.findIndex(i => i.id === this.editingId);
                    if (idx !== -1) {
                        const updated = [...this.items];
                        updated[idx] = data.item;
                        this.items = updated;
                    }
                } else {
                    this.items = [...this.items, data.item];
                }
                this.cancelEdit();
            }
        },

        async deleteItem(id) {
            if (!confirm('این آیتم حذف شود؟')) return;
            const res = await fetch(`/admin/widgets/${this.widgetId}/items/${id}`, {
                method: 'DELETE',
                headers: { 'X-CSRF-TOKEN': this.csrf },
            });
            const data = await res.json();
            if (data.success) this.items = this.items.filter(i => i.id !== id);
        },

        async moveUp(index) {
            if (index === 0) return;
            const arr = [...this.items];
            [arr[index - 1], arr[index]] = [arr[index], arr[index - 1]];
            this.items = arr;
            await this.persistOrder();
        },

        async moveDown(index) {
            if (index >= this.items.length - 1) return;
            const arr = [...this.items];
            [arr[index], arr[index + 1]] = [arr[index + 1], arr[index]];
            this.items = arr;
            await this.persistOrder();
        },

        async persistOrder() {
            await fetch(`/admin/widgets/${this.widgetId}/items/reorder`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': this.csrf },
                body: JSON.stringify({ ids: this.items.map(i => i.id) }),
            });
        },
    };
}

function socialRepeater(initialRows) {
    return {
        rows: initialRows ?? [],

        addRow() {
            this.rows.push({ icon: '', label: '', url: '' });
        },

        removeRow(index) {
            this.rows.splice(index, 1);
        },

        initSortable(el) {
            new Sortable(el, {
                handle: '.drag-handle',
                animation: 150,
                forceFallback: true,
                fallbackTolerance: 3,
                onEnd: (evt) => {
                    const moved = this.rows.splice(evt.oldIndex, 1)[0];
                    this.rows.splice(evt.newIndex, 0, moved);
                },
            });
        },
    };
}
</script>
@endpush

@endsection
