@extends('admin.layouts.app')

@section('title', 'رسانه‌ها')
@section('page-title', 'رسانه‌ها')

@section('content')

<div x-data="mediaManager()" x-init="init()">

    {{-- ===================== هدر + آپلود ===================== --}}
    <div class="flex items-center justify-between mb-5">
        <p class="text-sm text-gray-500">
            مجموع {{ number_format($total) }} فایل
        </p>
        <button @click="showUpload = !showUpload"
                class="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-4 py-2 rounded-lg transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
            </svg>
            آپلود تصویر
        </button>
    </div>

    {{-- ===================== پنل آپلود ===================== --}}
    <div x-show="showUpload" x-transition class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 mb-5">
        <h3 class="text-sm font-semibold text-gray-700 mb-4">آپلود تصویر جدید</h3>

        {{-- Drop zone --}}
        <div class="border-2 border-dashed border-gray-200 rounded-xl p-8 text-center hover:border-blue-400 transition cursor-pointer mb-4"
             @click="$refs.fileInput.click()"
             @dragover.prevent="dragOver = true"
             @dragleave.prevent="dragOver = false"
             @drop.prevent="handleDrop($event)"
             :class="dragOver ? 'border-blue-400 bg-blue-50' : ''">
            <svg class="w-10 h-10 text-gray-300 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
            </svg>
            <p class="text-sm text-gray-500">کلیک کنید یا تصویر را بکشید و رها کنید</p>
            <p class="text-xs text-gray-400 mt-1">JPG، PNG، GIF، WebP — حداکثر ۵ مگابایت</p>
            <input type="file" x-ref="fileInput" accept="image/*" multiple class="hidden"
                   @change="handleFiles($event.target.files)">
        </div>

        {{-- انتخاب پوشه --}}
        <div class="flex items-center gap-3 mb-4">
            <label class="text-sm text-gray-600 flex-shrink-0">پوشه مقصد:</label>
            <input type="text" x-model="uploadFolder" placeholder="general"
                   class="w-48 border border-gray-200 rounded-lg px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 ltr">
            <p class="text-xs text-gray-400">فقط حروف کوچک، اعداد، - و _</p>
        </div>

        {{-- صف آپلود --}}
        <template x-if="queue.length > 0">
            <div class="space-y-2">
                <template x-for="(item, index) in queue" :key="index">
                    <div class="flex items-center gap-3 p-2 bg-gray-50 rounded-lg">
                        <img :src="item.preview" class="w-10 h-10 rounded object-cover flex-shrink-0" alt="">
                        <div class="flex-1 min-w-0">
                            <p class="text-xs font-medium text-gray-700 truncate" x-text="item.name"></p>
                            <div class="w-full bg-gray-200 rounded-full h-1.5 mt-1">
                                <div class="bg-blue-600 h-1.5 rounded-full transition-all"
                                     :style="{ width: item.progress + '%' }"></div>
                            </div>
                        </div>
                        <div class="flex-shrink-0 text-xs" :class="{
                            'text-gray-400': item.status === 'waiting',
                            'text-blue-600': item.status === 'uploading',
                            'text-green-600': item.status === 'done',
                            'text-red-600': item.status === 'error',
                        }">
                            <span x-show="item.status === 'waiting'">در انتظار</span>
                            <span x-show="item.status === 'uploading'">در حال آپلود...</span>
                            <span x-show="item.status === 'done'">✓ آپلود شد</span>
                            <span x-show="item.status === 'error'" x-text="item.error"></span>
                        </div>
                    </div>
                </template>

                <div class="flex gap-2 pt-2">
                    <button type="button" @click="uploadAll()"
                            :disabled="uploading"
                            class="bg-blue-600 hover:bg-blue-700 disabled:opacity-50 text-white text-sm font-medium px-4 py-2 rounded-lg transition">
                        <span x-show="!uploading">آپلود همه</span>
                        <span x-show="uploading">در حال آپلود...</span>
                    </button>
                    <button type="button" @click="queue = []"
                            class="border border-gray-300 hover:bg-gray-50 text-gray-700 text-sm px-4 py-2 rounded-lg transition">
                        پاک کردن
                    </button>
                </div>
            </div>
        </template>

        <div x-show="uploadSuccess" x-transition
             class="mt-3 flex items-center gap-2 text-green-700 bg-green-50 border border-green-200 rounded-lg px-4 py-2 text-sm">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            فایل‌ها با موفقیت آپلود شدند.
            <a href="{{ route('admin.media.index') }}" class="font-medium underline">بارگذاری مجدد</a>
        </div>
    </div>

    {{-- ===================== فیلتر پوشه ===================== --}}
    @if($folders->isNotEmpty())
        <div class="flex items-center gap-2 mb-4 overflow-x-auto pb-1">
            <a href="{{ route('admin.media.index') }}"
               class="flex-shrink-0 text-sm px-3 py-1.5 rounded-lg border transition
                      {{ !$folder ? 'bg-blue-600 text-white border-blue-600' : 'bg-white text-gray-600 border-gray-200 hover:border-blue-400' }}">
                همه
            </a>
            @foreach($folders as $f)
                <a href="{{ route('admin.media.index', ['folder' => $f]) }}"
                   class="flex-shrink-0 text-sm px-3 py-1.5 rounded-lg border transition
                          {{ $folder === $f ? 'bg-blue-600 text-white border-blue-600' : 'bg-white text-gray-600 border-gray-200 hover:border-blue-400' }}">
                    {{ $f }}
                </a>
            @endforeach
        </div>
    @endif

    {{-- ===================== گرید فایل‌ها ===================== --}}
    @if($paginated->isEmpty())
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 py-16 text-center">
            <svg class="w-16 h-16 text-gray-200 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
            </svg>
            <p class="text-gray-400 text-sm">فایلی آپلود نشده است</p>
            <button @click="showUpload = true"
                    class="mt-3 text-blue-600 hover:underline text-sm">اولین فایل را آپلود کنید</button>
        </div>
    @else
        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-3">
            @foreach($paginated as $file)
                @php
                    $isImage = in_array($file['extension'], ['jpg','jpeg','png','gif','webp']);
                @endphp
                <div class="group bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden hover:shadow-md transition">
                    {{-- تصویر --}}
                    <div class="relative aspect-square bg-gray-50 overflow-hidden">
                        @if($isImage)
                            <img src="{{ $file['url'] }}" alt="{{ $file['name'] }}"
                                 class="w-full h-full object-cover">
                        @else
                            <div class="w-full h-full flex items-center justify-center">
                                <svg class="w-10 h-10 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                                </svg>
                            </div>
                        @endif

                        {{-- overlay عملیات --}}
                        <div class="absolute inset-0 bg-black bg-opacity-0 group-hover:bg-opacity-40 transition flex items-center justify-center opacity-0 group-hover:opacity-100">
                            <div class="flex gap-1">
                                {{-- کپی URL --}}
                                <button type="button"
                                        onclick="navigator.clipboard.writeText('{{ $file['url'] }}').then(() => this.title = 'کپی شد!')"
                                        title="کپی URL"
                                        class="w-8 h-8 rounded-lg bg-white text-gray-700 hover:bg-blue-600 hover:text-white flex items-center justify-center transition">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                                    </svg>
                                </button>
                                {{-- باز کردن --}}
                                <a href="{{ $file['url'] }}" target="_blank"
                                   title="مشاهده"
                                   class="w-8 h-8 rounded-lg bg-white text-gray-700 hover:bg-blue-600 hover:text-white flex items-center justify-center transition">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                                    </svg>
                                </a>
                                {{-- حذف --}}
                                <form method="POST"
                                      action="{{ route('admin.media.destroy', ['medium' => $file['name']]) }}"
                                      onsubmit="return confirm('فایل «{{ $file['name'] }}» حذف شود؟')">
                                    @csrf @method('DELETE')
                                    <input type="hidden" name="path" value="{{ $file['path'] }}">
                                    <button type="submit"
                                            title="حذف"
                                            class="w-8 h-8 rounded-lg bg-white text-gray-700 hover:bg-red-600 hover:text-white flex items-center justify-center transition">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                        </svg>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    {{-- اطلاعات --}}
                    <div class="p-2">
                        <p class="text-xs text-gray-700 truncate font-medium" title="{{ $file['name'] }}">
                            {{ $file['name'] }}
                        </p>
                        <p class="text-xs text-gray-400">{{ $file['size_human'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    {{-- ===================== صفحه‌بندی دستی ===================== --}}
    @php
        $totalPages = (int) ceil($total / $perPage);
    @endphp
    @if($totalPages > 1)
        <div class="flex items-center justify-center gap-1 mt-6">
            @if($currentPage > 1)
                <a href="{{ request()->fullUrlWithQuery(['page' => $currentPage - 1]) }}"
                   class="px-3 py-2 text-sm border border-gray-200 rounded-lg hover:bg-gray-50 transition">
                    قبلی
                </a>
            @endif

            @for($i = max(1, $currentPage - 2); $i <= min($totalPages, $currentPage + 2); $i++)
                <a href="{{ request()->fullUrlWithQuery(['page' => $i]) }}"
                   class="px-3 py-2 text-sm border rounded-lg transition
                          {{ $i === $currentPage ? 'bg-blue-600 text-white border-blue-600' : 'border-gray-200 hover:bg-gray-50' }}">
                    {{ $i }}
                </a>
            @endfor

            @if($currentPage < $totalPages)
                <a href="{{ request()->fullUrlWithQuery(['page' => $currentPage + 1]) }}"
                   class="px-3 py-2 text-sm border border-gray-200 rounded-lg hover:bg-gray-50 transition">
                    بعدی
                </a>
            @endif
        </div>
    @endif

</div>

@endsection

@push('scripts')
<script>
function mediaManager() {
    return {
        showUpload: false,
        dragOver: false,
        uploading: false,
        uploadSuccess: false,
        uploadFolder: '{{ request('folder', 'general') }}',
        queue: [],

        init() {
            // اگر پنل آپلود باز بود
        },

        handleFiles(files) {
            Array.from(files).forEach(file => {
                const reader = new FileReader();
                reader.onload = e => {
                    this.queue.push({
                        file,
                        name: file.name,
                        preview: e.target.result,
                        progress: 0,
                        status: 'waiting',
                        error: '',
                    });
                };
                reader.readAsDataURL(file);
            });
            this.showUpload = true;
        },

        handleDrop(event) {
            this.dragOver = false;
            this.handleFiles(event.dataTransfer.files);
        },

        async uploadAll() {
            this.uploading = true;
            this.uploadSuccess = false;

            for (let item of this.queue) {
                if (item.status === 'done') continue;

                item.status = 'uploading';

                const formData = new FormData();
                formData.append('file', item.file);
                formData.append('folder', this.uploadFolder || 'general');
                formData.append('_token', '{{ csrf_token() }}');

                try {
                    const response = await fetch('{{ route('admin.media.store') }}', {
                        method: 'POST',
                        body: formData,
                    });
                    const result = await response.json();

                    if (result.success) {
                        item.status = 'done';
                        item.progress = 100;
                    } else {
                        item.status = 'error';
                        item.error = result.message || 'خطا در آپلود';
                    }
                } catch (err) {
                    item.status = 'error';
                    item.error = 'خطای شبکه';
                }
            }

            this.uploading = false;
            const allDone = this.queue.every(i => i.status === 'done');
            if (allDone) {
                this.uploadSuccess = true;
            }
        },
    };
}
</script>
@endpush
