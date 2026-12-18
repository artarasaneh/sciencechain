{{--
    جعبه‌ی سئوی فرم نوشته/برگه (ماژول سئو، فاز ۴a — ۲۰۲۶-۱۱-۰۹). جای کارت «تنظیمات SEO» هسته در همان مکان (تصمیم کاربر:
    کارت با تب — «عمومی / پیشرفته / شبکه‌های اجتماعی»، نشان امتیاز در سربرگ). هر فیلد یک خط: لیبل راست، کنترل چپ (RULES.md ۲.۱).
    ورودی‌ها: $model (Post|Page|null در فرم ساخت)، $type ('post'|'page').
    - عنوان/توضیحات سئو همان ستون‌های meta_title/meta_description مدل‌اند (name بدون پیشوند ⇒ کنترلر هسته ذخیره می‌کند).
    - بقیه زیر seo[...] ⇒ SeoServiceProvider (رویداد saved).
    - چک‌لیست/امتیاز زنده: POST admin/seo/analyze (همان SeoAnalyzer امتیاز ذخیره‌شده — یک پیاده‌سازی).
--}}
@php
    $seoModel = $model ?? null;
    $seoMeta = $seoModel ? \Modules\Seo\Models\SeoMeta::for($seoModel) : null;
    $seoUrlTpl = route(match ($type) {
        'post' => 'blog.show',
        'course' => 'academy.course',
        default => 'page.show',
    }, '__SLUG__');
    $seoOgImage = old('seo.og_image', $seoMeta?->og_image);
    $seoMaxTitle = $type === 'post' ? 255 : 60;
    $seoMaxDesc = $type === 'post' ? 255 : 160;
    $seoInput = 'w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500';
    $seoRow = 'flex items-center gap-3';
    $seoLabel = 'w-36 shrink-0 text-xs text-gray-600 truncate';
@endphp
<div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5" id="seoBox"
     x-data="seoBox({ analyzeUrl: @js(route('admin.seo.analyze')), csrf: @js(csrf_token()), type: @js($type), id: @js($seoModel?->getKey()),
                     urlTpl: @js($seoUrlTpl), siteTitle: @js(bs_site_title()), score: @js($seoMeta?->score) })">
    <div class="flex items-center justify-between mb-4">
        <h3 class="text-sm font-semibold text-gray-700">سئو</h3>
        <span class="text-xs font-semibold px-2.5 py-1 rounded-full whitespace-nowrap"
              :class="{ 'bg-green-100 text-green-700': level() === 'good', 'bg-amber-100 text-amber-700': level() === 'ok', 'bg-red-100 text-red-700': level() === 'bad', 'bg-gray-100 text-gray-500': level() === 'none' }"
              x-text="score === null ? '— / ۱۰۰' : fa(score) + ' / ۱۰۰'"></span>
    </div>

    <div class="flex gap-1 border-b border-gray-100 mb-4 text-sm">
        @foreach(['general' => 'عمومی', 'advanced' => 'پیشرفته', 'social' => 'شبکه‌های اجتماعی', 'schema' => 'اسکیما'] as $seoTab => $seoTabLabel)
            <button type="button" @click="tab = '{{ $seoTab }}'" title="{{ $seoTabLabel }}"
                    class="px-3 py-2 -mb-px border-b-2 whitespace-nowrap"
                    :class="tab === '{{ $seoTab }}' ? 'border-blue-600 text-blue-600 font-medium' : 'border-transparent text-gray-500 hover:text-gray-700'">{{ $seoTabLabel }}</button>
        @endforeach
    </div>

    {{-- ── عمومی ── --}}
    <div x-show="tab === 'general'" class="space-y-3">
        <div class="border border-gray-200 rounded-lg p-3 bg-gray-50" dir="rtl">
            <div class="text-xs text-gray-500 mb-1">پیش‌نمایش گوگل</div>
            <div class="text-xs text-gray-600 truncate text-right" dir="ltr" x-text="snippetUrl()"></div>
            <div class="text-[#1a0dab] text-base leading-snug truncate" x-text="snippetTitle()"></div>
            <div class="text-xs text-gray-600 leading-relaxed line-clamp-2" x-text="snippetDesc()"></div>
        </div>
        <div class="{{ $seoRow }}">
            <label for="seoKeyword" class="{{ $seoLabel }}" title="کلمه کلیدی کانونی">کلمه کلیدی کانونی</label>
            <input type="text" id="seoKeyword" name="seo[focus_keyword]" maxlength="191" class="{{ $seoInput }}" x-model="keyword"
                   value="{{ old('seo.focus_keyword', $seoMeta?->focus_keyword) }}" x-init="keyword = $el.value">
        </div>
        <div class="{{ $seoRow }}">
            <label for="metaTitle" class="{{ $seoLabel }}" title="عنوان سئو">عنوان سئو <span class="text-gray-400" x-text="metaTitle.length + '/60'"></span></label>
            <input type="text" id="metaTitle" name="meta_title" maxlength="{{ $seoMaxTitle }}" class="{{ $seoInput }}" x-model="metaTitle"
                   value="{{ old('meta_title', $seoModel?->meta_title) }}" x-init="metaTitle = $el.value" placeholder="{{ $type === 'course' ? 'خالی = عنوان دوره' : 'خالی = عنوان محتوا' }}">
        </div>
        <div class="{{ $seoRow }}">
            <label for="metaDesc" class="{{ $seoLabel }}" title="توضیحات سئو">توضیحات سئو <span class="text-gray-400" x-text="metaDesc.length + '/160'"></span></label>
            <textarea id="metaDesc" name="meta_description" maxlength="{{ $seoMaxDesc }}" rows="3" class="{{ $seoInput }} resize-none" style="min-height:4.75rem"
                      x-model="metaDesc" x-init="metaDesc = $el.value">{{ old('meta_description', $seoModel?->meta_description) }}</textarea>
        </div>
        @if($type === 'post')
            {{-- «کلمات کلیدی» (meta keywords) — گوگل نادیده می‌گیرد؛ در جعبه‌ی سئو نمایش داده نمی‌شود ولی مقدار قبلی حفظ می‌شود --}}
            <input type="hidden" name="meta_keywords" value="{{ old('meta_keywords', $seoModel?->meta_keywords) }}">
        @endif

        <div class="pt-2">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-semibold text-gray-600">تحلیل محتوا</span>
                <span class="text-xs text-gray-400" x-show="loading">در حال بررسی…</span>
            </div>
            <template x-for="group in groups" :key="group.id">
                <div class="mb-2" x-show="checks.some(c => c.group === group.id)">
                    <div class="text-xs text-gray-400 mb-1" x-text="group.label"></div>
                    <ul class="space-y-1">
                        <template x-for="c in checks.filter(c => c.group === group.id)" :key="c.id">
                            <li class="flex items-start gap-2 text-xs" :data-seo-check="c.id" :data-status="c.status">
                                <span class="w-4 shrink-0 text-center font-bold"
                                      :class="{ 'text-green-600': c.status === 'pass', 'text-amber-500': c.status === 'warn', 'text-red-500': c.status === 'fail' }"
                                      x-text="c.status === 'pass' ? '✔' : (c.status === 'warn' ? '!' : '✖')"></span>
                                <span class="text-gray-700" x-text="c.text"></span>
                            </li>
                        </template>
                    </ul>
                </div>
            </template>
        </div>
        {{-- فاز ۴d: پیشنهاد پیوند داخلی (از همان تحلیل زنده) --}}
        <div class="pt-2" x-show="suggestions.length">
            <div class="text-xs font-semibold text-gray-600 mb-2">پیشنهاد پیوند داخلی</div>
            <ul class="space-y-1">
                <template x-for="sg in suggestions" :key="sg.url">
                    <li class="flex items-center gap-2 text-xs" data-seo-suggestion>
                        <span class="shrink-0 text-gray-400" x-text="sg.type"></span>
                        <a :href="sg.url" target="_blank" class="text-blue-600 hover:underline truncate" :title="sg.title" x-text="sg.title"></a>
                        <button type="button" class="mr-auto shrink-0 text-gray-500 hover:text-blue-600 whitespace-nowrap" title="کپی آدرس" @click="copy(sg.url)" x-text="copied === sg.url ? 'کپی شد' : 'کپی آدرس'"></button>
                    </li>
                </template>
            </ul>
        </div>
    </div>

    {{-- ── پیشرفته ── --}}
    <div x-show="tab === 'advanced'" style="display:none" class="space-y-3">
        <div class="{{ $seoRow }}">
            <label for="seoCanonical" class="{{ $seoLabel }}" title="آدرس canonical">آدرس canonical</label>
            <input type="text" id="seoCanonical" name="seo[canonical]" maxlength="500" class="{{ $seoInput }} ltr" dir="ltr"
                   value="{{ old('seo.canonical', $seoMeta?->canonical) }}" placeholder="خالی = خودکار (آدرس همین صفحه)">
        </div>
        <div class="{{ $seoRow }}">
            <label for="seoNoindex" class="{{ $seoLabel }}" title="ایندکس نشود (noindex)">ایندکس نشود (noindex)</label>
            <input type="hidden" name="seo[robots_noindex]" value="0">
            <input type="checkbox" id="seoNoindex" name="seo[robots_noindex]" value="1" class="rounded" @checked(old('seo.robots_noindex', $seoMeta?->robots_noindex))>
        </div>
        <div class="{{ $seoRow }}">
            <label for="seoNofollow" class="{{ $seoLabel }}" title="پیوندها دنبال نشوند (nofollow)">پیوندها دنبال نشوند (nofollow)</label>
            <input type="hidden" name="seo[robots_nofollow]" value="0">
            <input type="checkbox" id="seoNofollow" name="seo[robots_nofollow]" value="1" class="rounded" @checked(old('seo.robots_nofollow', $seoMeta?->robots_nofollow))>
        </div>
        <p class="text-xs text-gray-400">صفحه‌ی noindex از نقشه‌ی سایت هم حذف می‌شود.</p>
    </div>

    {{-- ── شبکه‌های اجتماعی ── --}}
    <div x-show="tab === 'social'" style="display:none" class="space-y-3">
        <div class="{{ $seoRow }}">
            <label for="seoOgTitle" class="{{ $seoLabel }}" title="عنوان در شبکه‌های اجتماعی">عنوان</label>
            <input type="text" id="seoOgTitle" name="seo[og_title]" maxlength="191" class="{{ $seoInput }}"
                   value="{{ old('seo.og_title', $seoMeta?->og_title) }}" placeholder="خالی = عنوان سئو">
        </div>
        <div class="{{ $seoRow }}">
            <label for="seoOgDesc" class="{{ $seoLabel }}" title="توضیحات در شبکه‌های اجتماعی">توضیحات</label>
            <textarea id="seoOgDesc" name="seo[og_description]" maxlength="300" rows="3" class="{{ $seoInput }} resize-none" style="min-height:4.75rem"
                      placeholder="خالی = توضیحات سئو">{{ old('seo.og_description', $seoMeta?->og_description) }}</textarea>
        </div>
        <div class="{{ $seoRow }}">
            <span class="{{ $seoLabel }}" title="تصویر در شبکه‌های اجتماعی">تصویر</span>
            <div class="flex-1 flex items-center gap-2">
                <img id="seoOgPreview" src="{{ $seoOgImage ? Storage::url($seoOgImage) : '' }}" alt="" class="w-16 h-10 object-cover rounded border border-gray-200 {{ $seoOgImage ? '' : 'hidden' }}">
                <button type="button" class="text-xs border border-gray-300 rounded-lg px-3 py-1.5 hover:bg-gray-50 whitespace-nowrap" title="انتخاب از رسانه"
                        onclick="window.openMediaPicker({ folder: 'seo', type: 'raster-image', onSelect: function (f) { document.getElementById('seoOgImage').value = f.path; var p = document.getElementById('seoOgPreview'); p.src = f.url; p.classList.remove('hidden'); } })">انتخاب از رسانه</button>
                <button type="button" class="text-xs text-red-500 hover:underline whitespace-nowrap" title="حذف تصویر"
                        onclick="document.getElementById('seoOgImage').value = ''; document.getElementById('seoOgPreview').classList.add('hidden');">حذف</button>
                <input type="hidden" id="seoOgImage" name="seo[og_image]" value="{{ $seoOgImage }}">
            </div>
        </div>
        <p class="text-xs text-gray-400">خالی = تصویر شاخص (و اگر نیست، لوگوی سایت).</p>
    </div>

    {{-- ── اسکیما (فاز ۴d) — تصمیم کاربر: نوع + سؤالات متداول (بدون HowTo)؛ FAQ روی صفحه هم نمایش داده می‌شود ── --}}
    <div x-show="tab === 'schema'" style="display:none" class="space-y-3"
         x-data="{ faq: @js(old('seo.faq', $seoMeta?->faq ?? [])) }">
        @if($type !== 'course')
        <div class="{{ $seoRow }}">
            <label for="seoSchemaType" class="{{ $seoLabel }}" title="نوع محتوا (schema.org)">نوع محتوا</label>
            <select id="seoSchemaType" name="seo[schema_type]" class="{{ $seoInput }} pr-3 pl-9 bg-[left_0.5rem_center]">
                @foreach(\Modules\Seo\Models\SeoMeta::SCHEMA_TYPES[$type === 'page' ? 'page' : 'post'] as $seoStK => $seoStL)
                    <option value="{{ $seoStK }}" @selected(old('seo.schema_type', $seoMeta?->schema_type ?? '') === $seoStK)>{{ $seoStL }}</option>
                @endforeach
            </select>
        </div>
        @endif
        <input type="hidden" name="seo[faq_present]" value="1">
        {{-- عنوان بلوک + سطح تیتر سؤال‌ها (۲۰۲۶-۱۱-۱۳) — خالی = «سؤالات متداول» و h3 --}}
        <div class="{{ $seoRow }}">
            <label for="seoFaqTitle" class="{{ $seoLabel }}" title="عنوان بلوک سؤالات متداول روی صفحه (h2)">عنوان بلوک</label>
            <input type="text" id="seoFaqTitle" name="seo[faq_title]" value="{{ old('seo.faq_title', $seoMeta?->faq_title ?? '') }}" maxlength="191" placeholder="سؤالات متداول" class="{{ $seoInput }}">
        </div>
        <div class="{{ $seoRow }}">
            <label for="seoFaqHeading" class="{{ $seoLabel }}" title="سطح تیتر هر سؤال روی صفحه">تیتر سؤال‌ها</label>
            <select id="seoFaqHeading" name="seo[faq_heading]" class="{{ $seoInput }} pr-3 pl-9 bg-[left_0.5rem_center]">
                @foreach(\Modules\Seo\Models\SeoMeta::FAQ_HEADINGS as $seoFh)
                    <option value="{{ $seoFh }}" @selected(old('seo.faq_heading', $seoMeta?->faq_heading ?? 'h3') === $seoFh)>{{ strtoupper($seoFh) }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex items-center justify-between pt-2">
            <span class="text-xs font-semibold text-gray-600">سؤالات متداول (FAQ)</span>
            <button type="button" class="text-xs text-blue-600 hover:underline whitespace-nowrap" title="افزودن سؤال"
                    x-show="faq.length < {{ \Modules\Seo\Models\SeoMeta::FAQ_MAX }}" @click="faq.push({ q: '', a: '' })">+ افزودن سؤال</button>
        </div>
        <template x-for="(row, i) in faq" :key="i">
            <div class="border border-gray-100 rounded-lg p-3 space-y-2 bg-gray-50" data-seo-faq-row>
                <div class="{{ $seoRow }}">
                    <label class="{{ $seoLabel }}" :for="'seoFaqQ' + i" x-text="'سؤال ' + (i + 1)"></label>
                    <input type="text" :id="'seoFaqQ' + i" :name="'seo[faq][' + i + '][q]'" x-model="row.q" maxlength="300" class="{{ $seoInput }}">
                    <button type="button" class="text-xs text-red-500 hover:underline whitespace-nowrap" title="حذف سؤال" @click="faq.splice(i, 1)">حذف</button>
                </div>
                <div class="{{ $seoRow }}">
                    <label class="{{ $seoLabel }}" :for="'seoFaqA' + i">پاسخ</label>
                    <textarea :id="'seoFaqA' + i" :name="'seo[faq][' + i + '][a]'" x-model="row.a" maxlength="3000" rows="3" class="{{ $seoInput }} resize-y" style="min-height:4.75rem"></textarea>
                </div>
            </div>
        </template>
        <p class="text-xs text-gray-400">سؤال‌ها به‌صورت یک بلوک «سؤالات متداول» انتهای محتوا هم نمایش داده می‌شوند (شرط گوگل برای اسکیمای FAQ). ردیف بدون پاسخ ذخیره نمی‌شود.</p>
    </div>
</div>

@once
@push('scripts')
<script>
/**
 * جعبه‌ی سئو — پیش‌نمایش گوگل + تحلیل زنده (هر ۲ ثانیه اگر فرم عوض شده بود، از سرور). منطق تحلیل فقط سمت سرور است.
 */
function seoBox(cfg) {
    return {
        tab: 'general', keyword: '', metaTitle: '', metaDesc: '', score: cfg.score, checks: [], suggestions: [], copied: '', loading: false, lastSig: '',
        groups: [{ id: 'basic', label: 'پایه' }, { id: 'extra', label: 'اضافی' }, { id: 'readability', label: 'عنوان، توضیحات و خوانایی' }],
        init() { this.$nextTick(() => this.analyze()); setInterval(() => this.analyze(), 2000); },
        field(name) { var el = document.querySelector('[name="' + name + '"]'); return el ? el.value : ''; },
        content() { var el = document.getElementById(cfg.type === 'course' ? 'course-body' : 'content'); return el ? el.value : ''; },
        copy(url) { (navigator.clipboard ? navigator.clipboard.writeText(url) : Promise.reject()).then(() => { this.copied = url; setTimeout(() => this.copied = '', 1500); }).catch(() => window.prompt('آدرس:', url)); },
        fa(n) { return String(n).replace(/\d/g, d => '۰۱۲۳۴۵۶۷۸۹'[d]); },
        level() { return this.score === null || this.score === undefined ? 'none' : (this.score >= 80 ? 'good' : (this.score >= 50 ? 'ok' : 'bad')); },
        snippetUrl() { var slug = this.field('slug') || '…'; return cfg.urlTpl.replace('__SLUG__', slug).replace(/^https?:\/\//, '').replace(/\//g, ' › '); },
        snippetTitle() { var t = (this.metaTitle || this.field('title') || '').trim(); return (t ? t + ' | ' : '') + cfg.siteTitle; },
        snippetDesc() {
            if (this.metaDesc.trim()) return this.metaDesc.trim();
            var ex = this.field('excerpt');
            if (ex.trim()) return (cfg.type === 'course' ? new DOMParser().parseFromString(ex, 'text/html').body.textContent : ex).trim().slice(0, 160);
            var d = document.createElement('div'); d.innerHTML = this.content(); return (d.textContent || '').replace(/\s+/g, ' ').trim().slice(0, 160) || 'توضیحاتی وارد نشده است.';
        },
        analyze() {
            var body = { type: cfg.type, id: cfg.id, keyword: this.keyword, title: this.metaTitle || this.field('title'), description: this.metaDesc, slug: this.field('slug'), content: this.content() };
            var sig = JSON.stringify(body);
            if (sig === this.lastSig || this.loading) return;
            this.lastSig = sig; this.loading = true;
            fetch(cfg.analyzeUrl, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': cfg.csrf }, body: sig })
                .then(r => r.ok ? r.json() : null)
                .then(d => { if (d) { this.score = d.score; this.checks = d.checks; this.suggestions = d.suggestions || []; } })
                .catch(() => {})
                .finally(() => { this.loading = false; });
        },
    };
}
</script>
@endpush
@endonce
