@extends('admin.layouts.app')

{{--
    به‌روزرسانی سیستم — آپلود بسته‌ی زیپ امضاشده و اجرای مرحله‌ای آپدیت.
    نقشه‌ی فایل‌ها: app/Http/Controllers/Admin/SystemUpdateController.php،
    app/Updater/*، config/updater.php، docs/UPDATER.md
--}}

@section('title', 'به‌روزرسانی سیستم')
@section('page-title', 'به‌روزرسانی سیستم')

@php
    use App\Http\Controllers\Admin\SystemUpdateController;
    use App\Models\SystemUpdate;

    $badge = fn (string $status) => match ($status) {
        SystemUpdate::COMPLETED   => 'bg-green-50 text-green-700',
        SystemUpdate::FAILED      => 'bg-gray-50 text-gray-500',
        SystemUpdate::ROLLED_BACK => 'bg-red-50 text-red-600',
        SystemUpdate::READY       => 'bg-blue-50 text-blue-700',
        default                   => 'bg-yellow-50 text-yellow-700',
    };
    $dot = fn (string $status) => match ($status) {
        SystemUpdate::COMPLETED   => 'bg-green-500',
        SystemUpdate::FAILED      => 'bg-gray-300',
        SystemUpdate::ROLLED_BACK => 'bg-red-500',
        SystemUpdate::READY       => 'bg-blue-500',
        default                   => 'bg-yellow-400',
    };
    $requirementsOk = collect($requirements)->every(fn ($r) => $r['ok']);
@endphp

@section('content')

<div class="mb-5">
    <p class="text-sm text-gray-500">فایل زیپ آپدیت {{ \App\Support\WhiteLabel::coreName() }} را اینجا بارگذاری کنید. محصولات، سفارش‌ها، تنظیمات، دیزاین و تصاویر سایت دست‌نخورده می‌مانند؛ قبل از هر تغییر از دیتابیس پشتیبان گرفته می‌شود.</p>
</div>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-5 mb-5">

    {{-- نسخه‌ی فعلی + پیش‌نیازها --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 flex flex-col gap-4">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 bg-blue-50 rounded-lg flex items-center justify-center flex-shrink-0">
                <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                </svg>
            </div>
            <div>
                <h3 class="font-semibold text-gray-800 text-sm">نسخه‌ی نصب‌شده</h3>
                <span class="text-xs text-gray-400 font-mono">{{ \App\Support\WhiteLabel::coreName() }} v{{ $currentVersion }}</span>
            </div>
        </div>

        <div class="flex flex-col gap-2 pt-1 border-t border-gray-50">
            @foreach($requirements as $req)
                <div class="flex items-center justify-between gap-3 text-xs">
                    <span class="text-gray-500">{{ $req['label'] }}</span>
                    <span class="inline-flex items-center gap-1 font-medium {{ $req['ok'] ? 'text-green-700' : 'text-red-600' }}">
                        <span class="w-1.5 h-1.5 rounded-full {{ $req['ok'] ? 'bg-green-500' : 'bg-red-500' }}"></span>
                        <span dir="ltr">{{ $req['value'] }}</span>
                    </span>
                </div>
            @endforeach
        </div>
    </div>

    {{-- بارگذاری / آپدیت آماده / در حال اجرا --}}
    <div class="xl:col-span-2 bg-white rounded-xl shadow-sm border border-gray-100 p-5 flex flex-col gap-4">

        @if($active)
            <div x-data="systemUpdater(@js([
                    'status'    => $active->status,
                    'label'     => SystemUpdateController::statusLabel($active->status),
                    'log'       => $active->log,
                    'startUrl'  => route('admin.system-update.start', $active),
                    'stepUrl'   => route('admin.system-update.step', $active),
                    'autoRun'   => $active->isRunning(),
                ]))" x-init="init()" class="flex flex-col gap-4">

                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 class="font-semibold text-gray-800 text-sm">آپدیت به نسخه‌ی {{ $active->to_version }}</h3>
                        <span class="text-xs text-gray-400"><span class="font-mono" dir="ltr">v{{ $active->from_version }} → v{{ $active->to_version }}</span> · {{ number_format($active->file_count) }} فایل</span>
                    </div>
                    <span class="flex-shrink-0 inline-flex items-center gap-1 bg-blue-50 text-blue-700 text-xs font-medium px-2.5 py-1 rounded-full">
                        <span class="w-1.5 h-1.5 bg-blue-500 rounded-full"></span>
                        <span x-text="label"></span>
                    </span>
                </div>

                @if(! empty($active->notes))
                    <div class="bg-gray-50 rounded-lg p-3">
                        <p class="text-xs font-medium text-gray-600 mb-1.5">تغییرات این نسخه:</p>
                        <ul class="list-disc pr-5 text-xs text-gray-500 leading-relaxed space-y-0.5">
                            @foreach($active->notes as $note)
                                <li>{{ $note }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                {{-- نوار پیشرفت --}}
                <div x-show="status !== 'ready'" x-cloak class="flex flex-col gap-2">
                    <div class="w-full h-2 bg-gray-100 rounded-full overflow-hidden">
                        <div class="h-2 bg-blue-600 rounded-full transition-all duration-300" :style="`width:${percent}%`"></div>
                    </div>
                    <div class="flex items-center justify-between text-xs text-gray-500">
                        <span x-text="label"></span>
                        <span dir="ltr" x-text="percent + '%'"></span>
                    </div>
                    <p x-show="running" class="text-xs text-yellow-700 bg-yellow-50 rounded-lg px-3 py-2">
                        سایت در حالت تعمیر است. تا پایان این مراحل صفحه را نبندید؛ اگر بسته شد، با باز کردن دوباره‌ی همین صفحه ادامه پیدا می‌کند.
                    </p>
                </div>

                <pre x-show="log" x-cloak x-text="log" class="text-xs text-gray-600 bg-gray-50 rounded-lg p-3 max-h-64 overflow-auto whitespace-pre-wrap leading-relaxed text-start" dir="rtl" style="unicode-bidi:plaintext"></pre>

                <p x-show="message" x-cloak x-text="message" class="text-xs text-red-600"></p>

                {{-- دکمه‌ها --}}
                <div class="flex flex-wrap gap-2 pt-1 border-t border-gray-50" x-show="status === 'ready'">
                    <button type="button" @click="begin()" :disabled="busy"
                            class="flex items-center gap-1.5 bg-blue-600 hover:bg-blue-700 disabled:opacity-60 text-white text-xs font-medium px-3 py-1.5 rounded-lg transition">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                        </svg>
                        شروع به‌روزرسانی
                    </button>

                    <form method="POST" action="{{ route('admin.system-update.cancel', $active) }}">
                        @csrf
                        <button type="submit"
                                class="flex items-center gap-1.5 border border-red-200 hover:bg-red-50 text-red-600 text-xs font-medium px-3 py-1.5 rounded-lg transition">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                            لغو
                        </button>
                    </form>
                </div>

                <div class="flex flex-wrap gap-2 pt-1 border-t border-gray-50" x-show="finished" x-cloak>
                    <a href="{{ route('admin.system-update.index') }}"
                       class="flex items-center gap-1.5 border border-gray-200 hover:bg-gray-50 text-gray-600 text-xs font-medium px-3 py-1.5 rounded-lg transition">
                        بازگشت
                    </a>
                </div>
            </div>
        @else
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-blue-50 rounded-lg flex items-center justify-center flex-shrink-0">
                    <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/>
                    </svg>
                </div>
                <div>
                    <h3 class="font-semibold text-gray-800 text-sm">بارگذاری بسته‌ی آپدیت</h3>
                    <span class="text-xs text-gray-400">فقط فایل رسمی <span class="font-mono" dir="ltr">artacms-update-X.Y.Z.zip</span> پذیرفته می‌شود (امضای دیجیتال بررسی می‌شود).</span>
                </div>
            </div>

            <div x-data="packageUploader(@js([
                    'url'        => route('admin.system-update.upload'),
                    'chunkBytes' => SystemUpdateController::chunkBytes(),
                ]))" class="flex flex-col gap-3 pt-1 border-t border-gray-50">
                <div class="flex items-center justify-between gap-3">
                    <label for="package" class="text-xs font-medium text-gray-600 flex-shrink-0">فایل زیپ</label>
                    <input id="package" type="file" accept=".zip" x-ref="file" :disabled="uploading"
                           @change="message = ''"
                           class="min-w-0 text-xs text-gray-600 file:ml-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-medium file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                </div>

                <div x-show="uploading" x-cloak class="flex flex-col gap-1.5">
                    <div class="w-full h-2 bg-gray-100 rounded-full overflow-hidden">
                        <div class="h-2 bg-blue-600 rounded-full transition-all duration-300" :style="`width:${percent}%`"></div>
                    </div>
                    <div class="flex items-center justify-between text-xs text-gray-500">
                        <span x-text="percent < 100 ? 'در حال بارگذاری...' : 'در حال بررسی امضا و فایل‌های بسته...'"></span>
                        <span dir="ltr" x-text="percent + '%'"></span>
                    </div>
                </div>

                <p x-show="message" x-cloak x-text="message" class="text-xs text-red-600"></p>

                <div class="flex flex-wrap gap-2">
                    <button type="button" @click="upload()" :disabled="uploading || {{ $requirementsOk ? 'false' : 'true' }}"
                            class="flex items-center gap-1.5 bg-blue-600 hover:bg-blue-700 disabled:opacity-60 text-white text-xs font-medium px-3 py-1.5 rounded-lg transition">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                        </svg>
                        بررسی بسته
                    </button>
                    @unless($requirementsOk)
                        <span class="text-xs text-red-600 self-center">پیش‌نیازهای قرمز را برطرف کنید.</span>
                    @endunless
                </div>
            </div>
        @endif
    </div>
</div>

{{-- تاریخچه --}}
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="px-5 py-3 border-b border-gray-50">
        <h3 class="font-semibold text-gray-800 text-sm">تاریخچه‌ی به‌روزرسانی‌ها</h3>
    </div>

    @if($history->isEmpty())
        <p class="text-gray-400 text-sm text-center py-10">هنوز آپدیتی نصب نشده است.</p>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead class="bg-gray-50 text-gray-500">
                    <tr>
                        <th class="text-right font-medium px-5 py-2">نسخه</th>
                        <th class="text-right font-medium px-5 py-2">وضعیت</th>
                        <th class="text-right font-medium px-5 py-2">تاریخ</th>
                        <th class="text-right font-medium px-5 py-2">پشتیبان دیتابیس</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @foreach($history as $item)
                        <tr>
                            <td class="px-5 py-2.5 whitespace-nowrap"><span class="font-mono text-gray-700" dir="ltr">v{{ $item->from_version }} → v{{ $item->to_version }}</span></td>
                            <td class="px-5 py-2.5 whitespace-nowrap">
                                <span class="inline-flex items-center gap-1 text-xs font-medium px-2.5 py-1 rounded-full {{ $badge($item->status) }}"
                                      @if($item->error) title="{{ $item->error }}" @endif>
                                    <span class="w-1.5 h-1.5 rounded-full {{ $dot($item->status) }}"></span>
                                    {{ SystemUpdateController::statusLabel($item->status) }}
                                </span>
                            </td>
                            <td class="px-5 py-2.5 text-gray-500 whitespace-nowrap" dir="ltr">{{ $item->created_at?->format('Y/m/d H:i') }}</td>
                            <td class="px-5 py-2.5 whitespace-nowrap">
                                @if(is_file($item->workPath('backup/database.sql')))
                                    <a href="{{ route('admin.system-update.backup', $item) }}" class="text-blue-600 hover:underline">دانلود</a>
                                @else
                                    <span class="text-gray-300">—</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

@endsection

@push('scripts')
<script>
    /**
     * اجرای مرحله‌ای آپدیت: هر درخواست یک تکه‌ی کوتاه از کار را انجام می‌دهد
     * (برای max_execution_time هاست اشتراکی) و صفحه تا پایان تکرار می‌کند.
     */
    /**
     * بارگذاری تکه‌ای بسته — هر تکه کوچک‌تر از upload_max_filesize هاست.
     */
    function packageUploader(cfg) {
        return {
            uploading: false,
            percent: 0,
            message: '',

            async upload() {
                const file = this.$refs.file.files[0];
                if (!file) {
                    this.message = 'فایل زیپ آپدیت را انتخاب کنید.';
                    return;
                }

                this.uploading = true;
                this.message = '';
                this.percent = 0;

                const total = Math.max(1, Math.ceil(file.size / cfg.chunkBytes));
                const id = Array.from(crypto.getRandomValues(new Uint8Array(16)), b => b.toString(16).padStart(2, '0')).join('');

                try {
                    for (let i = 0; i < total; i++) {
                        const form = new FormData();
                        form.append('upload_id', id);
                        form.append('index', i);
                        form.append('total', total);
                        form.append('chunk', file.slice(i * cfg.chunkBytes, (i + 1) * cfg.chunkBytes), 'chunk');

                        const res = await fetch(cfg.url, {
                            method: 'POST',
                            body: form,
                            headers: {
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                                'Accept': 'application/json',
                            },
                        });
                        const data = await res.json().catch(() => ({}));
                        if (!res.ok) {
                            const firstError = data.errors ? Object.values(data.errors)[0][0] : null;
                            throw new Error(firstError || data.message || ('خطای سرور: ' + res.status));
                        }

                        this.percent = Math.round(((i + 1) / total) * 100);
                        if (data.done) {
                            window.location.reload();
                            return;
                        }
                    }
                } catch (e) {
                    this.message = e.message;
                    this.uploading = false;
                }
            },
        };
    }

    function systemUpdater(cfg) {
        return {
            status: cfg.status,
            label: cfg.label,
            log: cfg.log || '',
            percent: 0,
            running: cfg.autoRun,
            finished: false,
            busy: false,
            message: '',

            init() {
                if (cfg.autoRun) {
                    this.loop();
                }
            },

            async post(url) {
                const res = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json',
                    },
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok) {
                    throw new Error(data.message || ('خطای سرور: ' + res.status));
                }
                return data;
            },

            apply(data) {
                this.status = data.status;
                this.label = data.label;
                this.log = data.log || '';
                this.running = data.running;
                if (typeof data.percent === 'number') {
                    this.percent = data.percent;
                }
            },

            async begin() {
                if (!confirm('سایت تا پایان آپدیت در حالت تعمیر قرار می‌گیرد. شروع شود؟')) {
                    return;
                }
                this.busy = true;
                this.message = '';
                try {
                    this.apply(await this.post(cfg.startUrl));
                    this.loop();
                } catch (e) {
                    this.message = e.message;
                    this.busy = false;
                }
            },

            async loop() {
                let failures = 0;
                while (true) {
                    try {
                        const data = await this.post(cfg.stepUrl);
                        failures = 0;
                        this.apply(data);
                        if (data.done) {
                            break;
                        }
                        if (data.busy) {
                            await new Promise(r => setTimeout(r, 1500));
                        }
                    } catch (e) {
                        // قطعی شبکه/تایم‌اوت هاست — تکرار؛ موتور آپدیت از همان نقطه ادامه می‌دهد
                        failures++;
                        this.message = 'ارتباط با سرور قطع شد، تلاش دوباره... (' + failures + ')';
                        if (failures >= 10) {
                            this.message = 'ارتباط با سرور برقرار نشد. صفحه را دوباره باز کنید تا آپدیت ادامه پیدا کند.';
                            return;
                        }
                        await new Promise(r => setTimeout(r, 3000));
                    }
                }
                this.message = '';
                this.percent = 100;
                this.finished = true;
            },
        };
    }
</script>
@endpush
