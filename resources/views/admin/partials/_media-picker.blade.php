{{--
    پیکر مشترک رسانه — یک مودال واحد که از هر فرمی در کل پنل ادمین با تابع
    سراسری window.openMediaPicker({...}) باز می‌شه؛ اجازه می‌ده کاربر یا از
    کتابخانه‌ی رسانه‌ی موجود (Storage::disk('public') → پوشه‌ی uploads/)
    انتخاب کنه یا یک فایل جدید آپلود کنه — دقیقاً همون درخواست کاربر: «رسانه
    که قبلاً کار شده باز بشه، از همونجا یا انتخاب یا آپلود جدید».

    عمداً هیچ <form> ای اینجا نیست (آپلود با fetch/FormData انجام می‌شه، نه
    submit فرم) — چون این partial یک‌بار در layout سراسری ادمین (بیرون از
    هر فرم صفحه) رندر می‌شه، هر <form> واقعی اینجا ریسک همون باگ «فرم تودرتو»
    که قبلاً در ویرایش محصول پیدا و رفع شد رو تکرار می‌کرد.

    استفاده (از هر جای پنل ادمین):
        window.openMediaPicker({
            folder: 'products',        // پوشه‌ی مقصد آپلود جدید (اختیاری، پیش‌فرض general)
            multiple: false,           // اجازه‌ی انتخاب چندتایی
            type: 'image',             // اختیاری: 'image' (پیش‌فرض)، 'audio' یا 'video'
            onSelect: function (fileOrFiles) { ... }  // {path,url,name} یا آرایه‌ای از همون در حالت multiple
        });

    `type: 'audio'`/`type: 'video'` (additive، ابزارک‌های «صوت»/«فیلم»
    بوت‌استرپ کاستومایزر، RULES.md ۴.۱۰): همون مودال/تب‌ها/آپلود، فقط
    کتابخانه‌ی فایل‌های صوتی/ویدیویی لیست می‌کنه و آپلود
    mp3/wav/ogg/m4a/flac/aac یا mp4/webm/ogg قبول می‌کنه؛ چون پیش‌نمایش
    صوتی/ویدیویی به‌جای thumbnail تصویری، هر تایل کتابخانه به‌جای `<img>`
    یک آیکون+نام فایل نشون می‌ده. رفتار/UI حالت `type: 'image'` (پیش‌فرض،
    بدون پاس این پارامتر) کاملاً دست‌نخورده می‌مونه.
--}}
<div x-data="mediaPickerModal()"
     x-on:open-media-picker.window="openFor($event.detail)"
     x-show="open"
     class="fixed inset-0 z-[9999] flex items-center justify-center p-4"
     style="display:none">
    <div class="absolute inset-0 bg-black/50" @click="close()"></div>

    <div class="relative bg-white rounded-xl shadow-xl w-full max-w-3xl max-h-[85vh] flex flex-col overflow-hidden">
        {{-- هدر --}}
        <div class="flex items-center justify-between px-5 py-3 border-b border-gray-100">
            <h3 class="text-sm font-semibold text-gray-800" x-text="type === 'audio' ? 'انتخاب صوت' : (type === 'video' ? 'انتخاب فیلم' : 'انتخاب تصویر')"></h3>
            <button type="button" @click="close()" class="text-gray-400 hover:text-gray-600">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        {{-- تب‌ها --}}
        <div class="flex items-center gap-1 px-5 pt-3">
            <button type="button" @click="tab = 'library'"
                    :class="tab === 'library' ? 'bg-blue-50 text-blue-700' : 'text-gray-500 hover:bg-gray-50'"
                    class="text-sm font-medium px-3 py-1.5 rounded-lg transition">کتابخانه رسانه</button>
            <button type="button" @click="tab = 'upload'"
                    :class="tab === 'upload' ? 'bg-blue-50 text-blue-700' : 'text-gray-500 hover:bg-gray-50'"
                    class="text-sm font-medium px-3 py-1.5 rounded-lg transition">آپلود جدید</button>
        </div>

        {{-- بدنه --}}
        <div class="flex-1 overflow-y-auto p-5">

            {{-- کتابخانه --}}
            <template x-if="tab === 'library'">
                <div>
                    <input type="text" x-model="search" @input.debounce.400ms="loadFiles()"
                           placeholder="جستجوی نام فایل..."
                           class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm mb-4 focus:outline-none focus:ring-2 focus:ring-blue-500">

                    <template x-if="loading">
                        <p class="text-sm text-gray-400 text-center py-10">در حال بارگذاری...</p>
                    </template>

                    <template x-if="!loading && files.length === 0">
                        <p class="text-sm text-gray-400 text-center py-10" x-text="type === 'audio' ? 'فایل صوتی پیدا نشد.' : (type === 'video' ? 'فایل ویدیویی پیدا نشد.' : 'تصویری پیدا نشد.')"></p>
                    </template>

                    <div class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-6 gap-2" x-show="!loading">
                        <template x-for="file in files" :key="file.path">
                            <button type="button" @click="toggleOrPick(file)" :title="file.name"
                                    class="relative aspect-square rounded-lg overflow-hidden border-2 hover:border-blue-400 transition"
                                    :class="isPicked(file) ? 'border-blue-500 ring-2 ring-blue-200' : 'border-gray-100'">
                                <template x-if="type === 'audio'">
                                    <div class="w-full h-full flex flex-col items-center justify-center gap-1 bg-gray-50 px-1">
                                        <i class="fa-solid fa-music text-gray-400 text-lg"></i>
                                        <span class="text-[10px] text-gray-500 w-full text-center truncate" x-text="file.name"></span>
                                    </div>
                                </template>
                                <template x-if="type === 'video'">
                                    <div class="w-full h-full flex flex-col items-center justify-center gap-1 bg-gray-50 px-1">
                                        <i class="fa-solid fa-film text-gray-400 text-lg"></i>
                                        <span class="text-[10px] text-gray-500 w-full text-center truncate" x-text="file.name"></span>
                                    </div>
                                </template>
                                <template x-if="type === 'image' || type === 'raster-image'">
                                    <img :src="file.url" :alt="file.name" class="w-full h-full object-cover">
                                </template>
                                <template x-if="isPicked(file)">
                                    <span class="absolute top-1 right-1 bg-blue-500 text-white rounded-full w-4 h-4 flex items-center justify-center text-[10px]">✓</span>
                                </template>
                            </button>
                        </template>
                    </div>

                    <template x-if="!loading && hasMore">
                        <div class="text-center mt-4">
                            <button type="button" @click="loadFiles(true)" :disabled="loadingMore"
                                    class="text-sm text-blue-600 hover:text-blue-800 disabled:opacity-50 font-medium">
                                <span x-text="loadingMore ? 'در حال بارگذاری...' : 'بارگذاری بیشتر'"></span>
                            </button>
                        </div>
                    </template>
                </div>
            </template>

            {{-- آپلود جدید --}}
            <template x-if="tab === 'upload'">
                <div>
                    <label class="flex flex-col items-center justify-center w-full h-40 border-2 border-dashed border-gray-200 rounded-lg cursor-pointer hover:border-blue-400 transition"
                           :class="uploading ? 'pointer-events-none opacity-60' : ''">
                        <span class="text-sm text-gray-500" x-text="uploading ? 'در حال آپلود...' : 'برای انتخاب فایل کلیک کنید'"></span>
                        <span class="text-xs text-gray-400 mt-1" x-text="type === 'audio' ? 'mp3، wav، ogg، m4a، flac، aac — حداکثر ۲۰ مگابایت' : (type === 'video' ? 'mp4، webm، ogg — حداکثر ۱۰۰ مگابایت' : 'jpg، png، gif، webp — حداکثر ۵ مگابایت')"></span>
                        <input type="file" :accept="type === 'audio' ? 'audio/mpeg,audio/wav,audio/ogg,audio/mp4,audio/x-m4a,audio/flac,audio/aac' : (type === 'video' ? 'video/mp4,video/webm,video/ogg' : 'image/jpeg,image/png,image/gif,image/webp')"
                               :multiple="multiple" class="hidden" @change="handleUpload($event)">
                    </label>
                    <template x-if="uploadError">
                        <p class="text-xs text-red-500 mt-2" x-text="uploadError"></p>
                    </template>

                    <template x-if="multiple && picked.length">
                        <div class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-6 gap-2 mt-4">
                            <template x-for="file in picked" :key="file.path">
                                <div class="relative aspect-square rounded-lg overflow-hidden border-2 border-blue-500">
                                    <template x-if="type === 'audio'">
                                        <div class="w-full h-full flex flex-col items-center justify-center gap-1 bg-gray-50 px-1">
                                            <i class="fa-solid fa-music text-gray-400 text-lg"></i>
                                            <span class="text-[10px] text-gray-500 w-full text-center truncate" x-text="file.name"></span>
                                        </div>
                                    </template>
                                    <template x-if="type === 'video'">
                                        <div class="w-full h-full flex flex-col items-center justify-center gap-1 bg-gray-50 px-1">
                                            <i class="fa-solid fa-film text-gray-400 text-lg"></i>
                                            <span class="text-[10px] text-gray-500 w-full text-center truncate" x-text="file.name"></span>
                                        </div>
                                    </template>
                                    <template x-if="type === 'image' || type === 'raster-image'">
                                        <img :src="file.url" :alt="file.name" class="w-full h-full object-cover">
                                    </template>
                                </div>
                            </template>
                        </div>
                    </template>
                </div>
            </template>

        </div>

        {{-- فوتر — فقط برای حالت چندتایی، انتخاب تکی بلافاصله با کلیک بسته می‌شه --}}
        <template x-if="multiple">
            <div class="flex items-center justify-between px-5 py-3 border-t border-gray-100">
                <span class="text-xs text-gray-400" x-text="picked.length + ' مورد انتخاب شده'"></span>
                <button type="button" @click="confirmMultiple()"
                        :disabled="picked.length === 0"
                        class="bg-blue-600 hover:bg-blue-700 disabled:opacity-40 disabled:cursor-not-allowed text-white text-sm font-medium px-4 py-2 rounded-lg transition">
                    افزودن
                </button>
            </div>
        </template>
    </div>
</div>

<script>
function mediaPickerModal() {
    return {
        open: false,
        tab: 'library',
        files: [],
        picked: [],
        search: '',
        loading: false,
        loadingMore: false,
        hasMore: false,
        page: 1,
        uploading: false,
        uploadError: '',
        multiple: false,
        folder: 'general',
        type: 'image',
        onSelect: null,

        openFor(detail) {
            this.multiple    = !!detail.multiple;
            this.folder      = detail.folder || 'general';
            this.type        = ['audio', 'video', 'raster-image'].includes(detail.type) ? detail.type : 'image';
            this.onSelect    = typeof detail.onSelect === 'function' ? detail.onSelect : null;
            this.picked      = [];
            this.search      = '';
            this.uploadError = '';
            this.tab         = 'library';
            this.open        = true;
            this.loadFiles();
        },

        close() {
            this.open = false;
        },

        /**
         * append=false: جستجو/باز شدن مودال — از صفحه‌ی ۱ شروع می‌کنه و
         * لیست رو جایگزین می‌کنه. append=true: دکمه‌ی «بارگذاری بیشتر» —
         * صفحه‌ی بعدی رو می‌گیره و به انتهای لیست فعلی اضافه می‌کنه.
         */
        async loadFiles(append = false) {
            if (append) {
                this.page += 1;
                this.loadingMore = true;
            } else {
                this.page = 1;
                this.loading = true;
            }

            try {
                const params = new URLSearchParams({ page: this.page, type: this.type });
                if (this.search) params.set('search', this.search);

                const res = await fetch(@js($mediaPickerUrl ?? route('admin.media.picker')) + '?' + params.toString(), { headers: { 'Accept': 'application/json' } });
                const data = await res.json();
                this.files   = append ? this.files.concat(data.files || []) : (data.files || []);
                this.hasMore = !!data.has_more;
            } catch (e) {
                if (!append) this.files = [];
            }

            this.loading     = false;
            this.loadingMore = false;
        },

        isPicked(file) {
            return this.picked.some(f => f.path === file.path);
        },

        toggleOrPick(file) {
            if (!this.multiple) {
                this.finish(file);
                return;
            }
            if (this.isPicked(file)) {
                this.picked = this.picked.filter(f => f.path !== file.path);
            } else {
                this.picked.push(file);
            }
        },

        confirmMultiple() {
            if (this.picked.length === 0) return;
            this.finish(this.picked);
        },

        async handleUpload(event) {
            const inputFiles = Array.from(event.target.files || []);
            if (inputFiles.length === 0) return;

            this.uploading   = true;
            this.uploadError = '';

            for (const file of inputFiles) {
                const fd = new FormData();
                fd.append('file', file);
                fd.append('folder', this.folder);
                fd.append('type', this.type);

                try {
                    const res = await fetch(@js($mediaUploadUrl ?? route('admin.media.store')), {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            'Accept': 'application/json',
                        },
                        body: fd,
                    });
                    const data = await res.json();

                    if (!data.success) {
                        this.uploadError = Object.values(data.errors || {}).flat()[0] || data.message || 'خطا در آپلود تصویر.';
                        continue;
                    }

                    const uploaded = { path: data.path, url: data.url, name: data.path.split('/').pop() };

                    if (this.multiple) {
                        this.picked.push(uploaded);
                    } else {
                        this.uploading = false;
                        this.finish(uploaded);
                        return;
                    }
                } catch (e) {
                    this.uploadError = 'خطا در ارتباط با سرور.';
                }
            }

            this.uploading = false;
            event.target.value = '';
        },

        finish(result) {
            if (this.onSelect) {
                this.onSelect(result);
            }
            this.close();
        },
    };
}

/**
 * تابع سراسری برای باز کردن پیکر رسانه از هر جای پنل ادمین — از یک
 * onclick ساده یا هر تابع JS دیگه صدا زده می‌شه، بدون نیاز به دسترسی
 * مستقیم به state کامپوننت Alpine مودال.
 */
window.openMediaPicker = function (options) {
    window.dispatchEvent(new CustomEvent('open-media-picker', { detail: options || {} }));
};
</script>
