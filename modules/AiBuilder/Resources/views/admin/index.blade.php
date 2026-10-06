@extends('admin.layouts.app')

@section('title', 'دستیار هوشمند صفحه‌ساز')
@section('page-title', 'دستیار هوشمند صفحه‌ساز')

@section('content')
<div class="max-w-3xl mx-auto space-y-6" x-data="aiBuilder()">
    <div class="bg-white rounded-lg shadow p-6 space-y-4">
        <p class="text-sm text-gray-500">
            یک صفحه‌ی ساخته‌شده با آرت‌منتور را انتخاب کن، درخواستت را به فارسی ساده بنویس
            (مثلاً «یک دکمه سرمه‌ای با گوشه‌های گرد در پایین این صفحه بساز» یا «رنگ پس‌زمینه دکمه اول رو قرمز کن»)،
            و پیش‌نمایش تغییرات را قبل از اعمال واقعی ببین.
        </p>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">صفحه</label>
            <select x-model="pageId" class="w-full border rounded-md px-3 py-2">
                <option value="">-- انتخاب صفحه --</option>
                @foreach($pages as $page)
                    <option value="{{ $page->id }}">{{ $page->title ?: $page->slug }} (#{{ $page->id }})</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">درخواست</label>
            <textarea x-model="prompt" rows="3" class="w-full border rounded-md px-3 py-2"
                placeholder="مثلاً: یک دکمه سرمه‌ای با گوشه‌های گرد در فوتر بساز"></textarea>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">موتور هوش مصنوعی</label>
            <div class="flex gap-4 text-sm">
                <label class="flex items-center gap-2">
                    <input type="radio" x-model="provider" value="claude"> Claude (ابری، نیاز به کلید API)
                </label>
                <label class="flex items-center gap-2">
                    <input type="radio" x-model="provider" value="ollama"> مدل لوکال (Ollama / Qwen2.5، رایگان)
                </label>
            </div>
        </div>

        <button @click="doPreview()" :disabled="loading || !pageId || !prompt"
            class="bg-indigo-600 text-white px-4 py-2 rounded-md disabled:opacity-50">
            <span x-show="!loading">پیش‌نمایش تغییرات</span>
            <span x-show="loading">در حال پردازش...</span>
        </button>

        <p x-show="error" x-text="error" class="text-sm text-red-600"></p>
    </div>

    <div class="bg-white rounded-lg shadow p-6 space-y-4" x-show="result">
        <h3 class="font-bold text-gray-800">خلاصه‌ی تغییرات پیشنهادی</h3>
        <ul class="list-disc pr-5 text-sm text-gray-700 space-y-1">
            <template x-for="c in changes" :key="c">
                <li x-text="c"></li>
            </template>
        </ul>
        <p class="text-sm text-gray-600 border-t pt-3" x-text="note"></p>

        <div class="flex gap-3 pt-2">
            <button @click="doApply()" :disabled="applying"
                class="bg-green-600 text-white px-4 py-2 rounded-md disabled:opacity-50">
                <span x-show="!applying">اعمال تغییرات روی صفحه</span>
                <span x-show="applying">در حال ذخیره...</span>
            </button>
            <button @click="reset()" class="bg-gray-100 text-gray-700 px-4 py-2 rounded-md">
                لغو
            </button>
        </div>
        <p x-show="applied" class="text-sm text-green-700">
            تغییرات ذخیره شد. برای دیدن نتیجه‌ی نهایی، همین صفحه را در آرت‌منتور باز کن.
        </p>
    </div>
</div>

<script>
function aiBuilder() {
    return {
        pageId: '',
        prompt: '',
        provider: 'ollama',
        loading: false,
        applying: false,
        applied: false,
        error: '',
        result: null,
        changes: [],
        note: '',
        containers: null,

        async doPreview() {
            this.loading = true;
            this.error = '';
            this.applied = false;
            this.result = null;
            try {
                const res = await fetch('{{ route('admin.ai-builder.preview') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify({ page_id: this.pageId, prompt: this.prompt, provider: this.provider }),
                });
                const data = await res.json();
                if (!data.ok) {
                    this.error = data.message || 'خطای نامشخص';
                    return;
                }
                this.changes = data.changes;
                this.note = data.note;
                this.containers = data.containers;
                this.result = true;
            } catch (e) {
                this.error = 'خطا در ارتباط با سرور.';
            } finally {
                this.loading = false;
            }
        },

        async doApply() {
            this.applying = true;
            try {
                const res = await fetch('{{ route('admin.ai-builder.apply') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify({ page_id: this.pageId, containers: this.containers }),
                });
                const data = await res.json();
                if (data.ok) {
                    this.applied = true;
                } else {
                    this.error = data.message || 'خطا در ذخیره‌سازی';
                }
            } catch (e) {
                this.error = 'خطا در ارتباط با سرور.';
            } finally {
                this.applying = false;
            }
        },

        reset() {
            this.result = null;
            this.changes = [];
            this.note = '';
            this.containers = null;
            this.applied = false;
        },
    };
}
</script>
@endsection
