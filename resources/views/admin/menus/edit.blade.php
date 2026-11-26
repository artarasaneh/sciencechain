@extends('admin.layouts.app')

@section('title', 'ویرایش منو')
@section('page-title', 'ویرایش منو: ' . $menu->name)

@section('content')

@if(session('success'))
    <div class="mb-4 flex items-center gap-2 bg-green-50 border border-green-200 text-green-700 rounded-xl px-4 py-3 text-sm">
        <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
        {{ session('success') }}
    </div>
@endif

<div class="grid grid-cols-1 lg:grid-cols-2 gap-5">

    {{-- ===================== اطلاعات منو ===================== --}}
    <div>
        <h3 class="text-sm font-semibold text-gray-700 mb-3">اطلاعات منو</h3>
        <form method="POST" action="{{ route('admin.menus.update', $menu) }}">
            @csrf @method('PUT')

            <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 space-y-4">
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">نام منو</label>
                    <input type="text" name="name" value="{{ old('name', $menu->name) }}" required
                           class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-300 @error('name') border-red-400 @enderror">
                    @error('name') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">موقعیت (location)</label>
                    <input type="text" name="location" value="{{ old('location', $menu->location) }}" required
                           list="known-locations"
                           class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-blue-300 @error('location') border-red-400 @enderror">
                    <datalist id="known-locations">
                        @foreach($knownLocations as $location)
                            <option value="{{ $location }}">
                        @endforeach
                    </datalist>
                    @error('location') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
            </div>

            <button type="submit"
                    class="mt-3 inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-5 py-2.5 rounded-lg transition">
                ذخیره تغییرات
            </button>
        </form>
    </div>

    {{-- زبان این منو — ماژول چندزبانگی (translation). عمداً **بیرون** از فرم بالا است:
         HTML تودرتو کردن <form> را نمی‌دهد --}}
    @if(module_active('translation') && view()->exists('translation::language-box'))
        @include('translation::language-box', ['model' => $menu, 'type' => 'menu', 'label' => 'منو'])
    @endif

    {{-- ===================== مدیریت آیتم‌های منو ===================== --}}
    {{-- توجه: x-data باید با کوتیشن تک (') باشد نه دوتایی — چون @json() مقادیر
         داخل رشته را با HEX_APOS/HEX_QUOT اسکیپ می‌کند، اما کوتیشن‌های ساختاری
         خود JSON ("key":"value") دست‌نخورده می‌مانند و اگر attribute با کوتیشن
         دوتایی نوشته شود، همان اولین دابل‌کوتیشن مقدار attribute را می‌شکند --}}
    <div x-data='menuItemsManager({{ $menu->id }}, @json($menu->items ?? []), @json($routeOptions), @json($categoryOptions))'
         x-init="init()">
        <div class="flex items-center justify-between mb-3">
            <h3 class="text-sm font-semibold text-gray-700">آیتم‌های منو</h3>
            <span class="text-xs text-gray-400" x-show="saving">در حال ذخیره...</span>
        </div>

        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">

            <p class="text-xs text-gray-400 mb-3">
                برای جابجایی و تودرتو کردن، آیتم‌ها را با نگه‌داشتن دستگیره ⠿ بکشید. حداکثر ۳ سطح پشتیبانی می‌شود.
            </p>

            <ul x-ref="tree" class="space-y-1.5" data-parent-path="[]" data-depth="1"></ul>

            {{-- فرم افزودن/ویرایش آیتم --}}
            <div class="border-t border-gray-100 mt-4 pt-4" x-show="showForm" x-cloak>
                <p class="text-xs font-medium text-gray-600 mb-3" x-text="editingPath ? 'ویرایش آیتم' : 'آیتم جدید'"></p>
                <div class="space-y-3">
                    <input type="text" x-model="form.label" placeholder="برچسب *" data-testid="menu-item-label"
                           class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-300">

                    <select x-model="form.linkType" data-testid="menu-item-link-type" class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-300">
                        <option value="custom">آدرس دلخواه (Custom URL)</option>
                        <option value="route">route داخلی</option>
                        <option value="category">دسته‌بندی</option>
                    </select>

                    <input type="text" x-show="form.linkType === 'custom'" x-cloak x-model="form.url" placeholder="آدرس URL — مثلاً /about یا https://..." data-testid="menu-item-url"
                           class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-300">

                    <select x-show="form.linkType === 'route'" x-cloak x-model="form.routeKey"
                            class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-300">
                        <option value="">— انتخاب کنید —</option>
                        <template x-for="opt in routeOptions" :key="opt.key">
                            <option :value="opt.key" x-text="opt.label"></option>
                        </template>
                    </select>

                    <select x-show="form.linkType === 'category'" x-cloak x-model="form.categoryUrl"
                            class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-300">
                        <option value="">— انتخاب کنید —</option>
                        <template x-for="opt in categoryOptions" :key="opt.url">
                            <option :value="opt.url" x-text="opt.label"></option>
                        </template>
                    </select>

                    {{-- «آیکون» (کلاس فونت‌آیکون self-hosted) و «زیرنویس» آیتم — اختیاری؛ رندر: bs_menu_label_html() --}}
                    <div class="flex items-center gap-2">
                        <i :class="form.icon" class="w-5 text-center text-gray-600"></i>
                        <input type="text" x-model="form.icon" dir="ltr" placeholder="آیکون — مثلاً fa-solid fa-house یا mdi mdi-home" data-testid="menu-item-icon"
                               class="flex-1 rounded-lg border border-gray-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-300">
                    </div>
                    <input type="text" x-model="form.subtitle" placeholder="زیرنویس (اختیاری)" data-testid="menu-item-subtitle"
                           class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-300">

                    {{-- «صفت عنوان» (title) و «کلاس CSS» دلخواه آیتم — اختیاری؛ رندر: bs_menu_link_attrs() --}}
                    <input type="text" x-model="form.title_attr" placeholder="صفت عنوان (title — در هاور لینک دیده می‌شود)" data-testid="menu-item-title-attr"
                           class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-300">
                    <input type="text" x-model="form.css_class" dir="ltr" placeholder="کلاس CSS (روی لینک این آیتم اضافه می‌شود)" data-testid="menu-item-css-class"
                           class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-300">

                    <div class="flex items-center gap-4">
                        <select x-model="form.target" class="rounded-lg border border-gray-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-300">
                            <option value="_self">همان تب</option>
                            <option value="_blank">تب جدید</option>
                        </select>
                        <label class="flex items-center gap-2 text-sm text-gray-700 cursor-pointer">
                            <input type="checkbox" x-model="form.is_active" class="w-4 h-4 rounded text-blue-600">
                            فعال
                        </label>
                    </div>

                    <div class="flex items-center gap-2">
                        <button type="button" @click="saveItem()" data-testid="menu-item-save"
                                class="bg-blue-600 hover:bg-blue-700 text-white text-xs font-medium px-4 py-2 rounded-lg transition">
                            <span x-text="editingPath ? 'بروزرسانی' : 'افزودن'"></span>
                        </button>
                        <button type="button" @click="closeForm()" data-testid="menu-item-cancel" class="text-xs text-gray-500 hover:text-gray-700">انصراف</button>
                    </div>
                </div>
            </div>

            <button type="button" @click="openAddForm([])" x-show="!showForm" data-testid="menu-item-add-root"
                    class="mt-3 inline-flex items-center gap-1 text-sm text-blue-600 hover:underline">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                افزودن آیتم اصلی
            </button>
        </div>
    </div>

</div>

@push('scripts')
<script>
function menuItemsManager(menuId, initialItems, routeOptions, categoryOptions) {
    return {
        menuId,
        items: initialItems ?? [],
        routeOptions: routeOptions ?? [],
        categoryOptions: categoryOptions ?? [],
        csrf: document.querySelector('meta[name=csrf-token]').content,
        sortables: [],
        saving: false,
        showForm: false,
        editingPath: null,
        addingParentPath: null,
        form: { label: '', linkType: 'custom', url: '', routeKey: '', categoryUrl: '', target: '_self', is_active: true, icon: '', subtitle: '', title_attr: '', css_class: '' },

        init() {
            this.render();
        },

        // ---------------------------------------------------------------
        // Path helpers — path = آرایه‌ای از ایندکس‌ها از ریشه تا یک گره
        // ---------------------------------------------------------------
        getNodeByPath(path) {
            let node = null;
            let arr = this.items;
            for (let i = 0; i < path.length; i++) {
                node = arr[path[i]];
                arr = node?.children || [];
            }
            return node;
        },

        arrayFor(parentPath) {
            if (!parentPath || parentPath.length === 0) return this.items;
            const node = this.getNodeByPath(parentPath);
            if (!node.children) node.children = [];
            return node.children;
        },

        escapeHtml(str) {
            const div = document.createElement('div');
            div.textContent = str ?? '';
            return div.innerHTML;
        },

        // ---------------------------------------------------------------
        // Render — درخت را با DOM خام می‌سازیم (نه x-for تودرتو) چون عمق
        // پویا است؛ بعد از هر تغییر دوباره رندر و Sortable دوباره وصل می‌شود
        // ---------------------------------------------------------------
        render() {
            const root = this.$refs.tree;
            root.innerHTML = '';

            if (this.items.length === 0) {
                const empty = document.createElement('li');
                empty.className = 'text-xs text-gray-400 text-center py-3';
                empty.textContent = 'هنوز آیتمی اضافه نشده.';
                root.appendChild(empty);
            }

            this.items.forEach((node, index) => root.appendChild(this.buildNodeElement(node, [index])));

            this.$nextTick(() => this.initSortables());
        },

        buildNodeElement(node, path) {
            const depth = path.length;
            const isActive = node.is_active !== false;

            const li = document.createElement('li');
            li.className = 'menu-node bg-gray-50 rounded-lg px-3 py-2';
            li.dataset.path = JSON.stringify(path);

            const row = document.createElement('div');
            row.className = 'flex items-center gap-2 text-sm';

            const handle = document.createElement('span');
            handle.className = 'drag-handle cursor-move text-gray-400 flex-shrink-0';
            handle.title = 'جابجایی';
            handle.textContent = '⠿';
            row.appendChild(handle);

            const dot = document.createElement('span');
            dot.className = `w-1.5 h-1.5 rounded-full flex-shrink-0 ${isActive ? 'bg-green-400' : 'bg-gray-300'}`;
            row.appendChild(dot);

            const info = document.createElement('div');
            info.className = 'flex-1 min-w-0';
            info.innerHTML = `<span class="font-medium text-gray-800">${this.escapeHtml(node.label)}</span>`
                + `<span class="text-gray-400 text-xs mr-2">${this.escapeHtml(node.url || '')}</span>`
                + (node.target === '_blank' ? '<span class="text-gray-300 text-xs mr-1">(تب جدید)</span>' : '');
            row.appendChild(info);

            row.appendChild(this.makeButton(isActive ? 'غیرفعال کردن' : 'فعال کردن', 'btn-toggle-active text-xs text-gray-500 hover:underline flex-shrink-0', () => this.toggleActive(path)));

            if (depth < 3) {
                row.appendChild(this.makeButton('+ زیرمنو', 'btn-add-child text-xs text-blue-600 hover:underline flex-shrink-0', () => this.openAddForm(path)));
            }

            row.appendChild(this.makeButton('ویرایش', 'btn-edit-item text-xs text-blue-600 hover:underline flex-shrink-0', () => this.openEditForm(path)));
            row.appendChild(this.makeButton('حذف', 'btn-delete-item text-xs text-red-500 hover:underline flex-shrink-0', () => this.deleteNode(path)));

            li.appendChild(row);

            if (depth < 3) {
                const childUl = document.createElement('ul');
                childUl.className = 'children-list mt-2 mr-6 space-y-1.5';
                childUl.dataset.parentPath = JSON.stringify(path);
                childUl.dataset.depth = String(depth + 1);
                (node.children || []).forEach((child, idx) => childUl.appendChild(this.buildNodeElement(child, [...path, idx])));
                li.appendChild(childUl);
            }

            return li;
        },

        makeButton(text, className, onClick) {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = className;
            btn.textContent = text;
            btn.addEventListener('click', onClick);
            return btn;
        },

        // ---------------------------------------------------------------
        // Sortable — همه‌ی <ul> های سطح‌ها یک group مشترک دارند تا هم
        // جابجایی و هم تودرتو کردن (drag بین سطوح) کار کند
        // ---------------------------------------------------------------
        initSortables() {
            this.sortables.forEach((s) => s.destroy());
            this.sortables = [];

            const lists = [this.$refs.tree, ...this.$refs.tree.querySelectorAll('.children-list')];
            lists.forEach((ul) => {
                this.sortables.push(Sortable.create(ul, {
                    group: 'menu-items',
                    handle: '.drag-handle',
                    animation: 150,
                    forceFallback: true,
                    fallbackTolerance: 3,
                    onMove: (evt) => this.handleMove(evt),
                    onEnd: (evt) => this.handleEnd(evt),
                }));
            });
        },

        handleMove(evt) {
            const toDepth = parseInt(evt.to.dataset.depth, 10);
            if (toDepth > 3) return false;

            if (toDepth === 3 && evt.dragged?.dataset?.path) {
                const draggedNode = this.getNodeByPath(JSON.parse(evt.dragged.dataset.path));
                if (draggedNode?.children?.length > 0) return false;
            }

            return true;
        },

        handleEnd(evt) {
            const fromPath = JSON.parse(evt.from.dataset.parentPath);
            const toPath = JSON.parse(evt.to.dataset.parentPath);
            const fromArr = this.arrayFor(fromPath);
            const toArr = this.arrayFor(toPath);

            const [moved] = fromArr.splice(evt.oldIndex, 1);
            toArr.splice(evt.newIndex, 0, moved);

            this.render();
            this.persist();
        },

        // ---------------------------------------------------------------
        // CRUD روی یک گره
        // ---------------------------------------------------------------
        toggleActive(path) {
            const node = this.getNodeByPath(path);
            node.is_active = node.is_active === false;
            this.render();
            this.persist();
        },

        deleteNode(path) {
            if (!confirm('این آیتم (و زیرمنوهایش) حذف شود؟')) return;
            const parentPath = path.slice(0, -1);
            const arr = this.arrayFor(parentPath);
            arr.splice(path[path.length - 1], 1);
            this.render();
            this.persist();
        },

        resetForm() {
            this.form = { label: '', linkType: 'custom', url: '', routeKey: '', categoryUrl: '', target: '_self', is_active: true, icon: '', subtitle: '', title_attr: '', css_class: '' };
        },

        openAddForm(parentPath) {
            this.editingPath = null;
            this.addingParentPath = parentPath;
            this.resetForm();
            this.showForm = true;
        },

        openEditForm(path) {
            const node = this.getNodeByPath(path);
            this.editingPath = path;
            this.addingParentPath = null;

            const routeMatch = this.routeOptions.find((o) => o.url === node.url);
            const categoryMatch = this.categoryOptions.find((o) => o.url === node.url);

            this.form = {
                label: node.label ?? '',
                linkType: routeMatch ? 'route' : (categoryMatch ? 'category' : 'custom'),
                url: (!routeMatch && !categoryMatch) ? (node.url ?? '') : '',
                routeKey: routeMatch ? routeMatch.key : '',
                categoryUrl: categoryMatch ? categoryMatch.url : '',
                target: node.target ?? '_self',
                is_active: node.is_active !== false,
                icon: node.icon ?? '',
                subtitle: node.subtitle ?? '',
                title_attr: node.title_attr ?? '',
                css_class: node.css_class ?? '',
            };
            this.showForm = true;
        },

        closeForm() {
            this.showForm = false;
            this.editingPath = null;
            this.addingParentPath = null;
            this.resetForm();
        },

        saveItem() {
            if (!this.form.label.trim()) return;

            let url = null;
            if (this.form.linkType === 'custom') {
                url = this.form.url.trim() || null;
            } else if (this.form.linkType === 'route') {
                const opt = this.routeOptions.find((o) => o.key === this.form.routeKey);
                url = opt ? opt.url : null;
            } else if (this.form.linkType === 'category') {
                url = this.form.categoryUrl || null;
            }

            const nodeData = {
                label: this.form.label.trim(),
                url,
                target: this.form.target,
                is_active: this.form.is_active,
            };

            // «آیکون»/«زیرنویس»/«صفت عنوان»/«کلاس CSS» فقط وقتی پر هستن (خالی ⇒ کلید حذف می‌شه)
            const icon = (this.form.icon || '').trim(), subtitle = (this.form.subtitle || '').trim();
            const titleAttr = (this.form.title_attr || '').trim(), cssClass = (this.form.css_class || '').trim();
            if (icon) nodeData.icon = icon;
            if (subtitle) nodeData.subtitle = subtitle;
            if (titleAttr) nodeData.title_attr = titleAttr;
            if (cssClass) nodeData.css_class = cssClass;

            if (this.editingPath) {
                const node = this.getNodeByPath(this.editingPath);
                if (!icon) delete node.icon;
                if (!subtitle) delete node.subtitle;
                if (!titleAttr) delete node.title_attr;
                if (!cssClass) delete node.css_class;
                Object.assign(node, nodeData);
            } else {
                nodeData.children = [];
                this.arrayFor(this.addingParentPath ?? []).push(nodeData);
            }

            this.closeForm();
            this.render();
            this.persist();
        },

        // ---------------------------------------------------------------
        // ذخیره‌سازی — کل درخت را با یک درخواست واحد به سرور می‌فرستد
        // ---------------------------------------------------------------
        async persist() {
            this.saving = true;
            try {
                const res = await fetch(`/admin/menus/${this.menuId}/items`, {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                        // بدون این هدر، اگر سرور validation error بدهد (422) بدون
                        // Accept: application/json ممکن است ریدایرکت HTML برگرداند
                        // نه JSON — و res.json() روی HTML خطا می‌دهد (پیام گمراه‌کننده)
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrf,
                    },
                    body: JSON.stringify({ items: this.items }),
                });
                const data = await res.json();
                if (!res.ok || !data.success) {
                    const detail = data?.message || (data?.errors ? Object.values(data.errors).flat().join(' | ') : '');
                    alert('ذخیره‌سازی با خطا مواجه شد.' + (detail ? '\n' + detail : ''));
                }
            } catch (e) {
                alert('ذخیره‌سازی با خطا مواجه شد. (پاسخ سرور قابل خواندن نبود)');
            }
            this.saving = false;
        },
    };
}
</script>
@endpush

@endsection
