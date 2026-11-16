{{--
    ویجت «دیدگاه‌ها» (comments) — رندرر PHP (قانون ۴.۷) — ۲۰۲۶-۱۱-۱۶.

    ── چرا ساخته شد ────────────────────────────────────────────────────────────
    همه‌ی نوشته‌های سایت از «قالب تک‌نوشته»ی آرت‌منتور رندر می‌شوند
    (`bootstrap_theme_blog_single_template`)، نه از `frontend/posts/show.blade.php`.
    بخش دیدگاه‌ها فقط در آن blade بود ⇒ روی سایت اصلاً دیده نمی‌شد. این ویجت همان
    بخش را به آرت‌منتور می‌آورد.

    ── طرح ─────────────────────────────────────────────────────────────────────
    عیناً طرح تأییدشده‌ی قالب (تصمیم کاربر، ۲۰۲۶-۱۱-۱۶): آواتار ۴۴px (نبود تصویر ⇒
    حرف اول نام)، نام پررنگ + تاریخ ریز در یک خط، پاسخ‌ها با تورفتگی و خط کناری.
    تفاوت عمدی با قالب: تاریخ **شمسی با ارقام فارسی** (تصمیم کاربر) — هم‌خوان با
    ویجت‌های «تاریخ»/«زمان مطالعه»ی همین قالب که از `JalaliDate` استفاده می‌کنند.

    ── ⚠️ تفاوت دوم با قالب: متن دیدگاه ───────────────────────────────────────
    قالب با `{{ }}` خام escape می‌کند. ۱۱ دیدگاه مهاجرت‌شده از وردپرس محتوایشان
    HTML است (`<p>…</p>`) ⇒ آنجا تگ‌ها به‌صورت متن دیده می‌شوند (باگ واقعی، گزارش‌شده).
    اینجا اول تگ‌ها به خط جدید تبدیل و سپس حذف می‌شوند و خروجی خودمان escape می‌شود
    ⇒ نه تگ لو می‌رود، نه HTMLِ کاربر اجرا می‌شود (دیدگاه از فرم عمومی می‌آید).

    بدون نوشته‌ی جاری (دیدن مستقیم برگه‌ی قالب در ویرایشگر) نمونه نشان داده می‌شود.
    هم‌ارز JS کانواس: js/widgets/comments.js
--}}
@php
    // هدف این ویجت: نوشته‌ی جاری («قالب تک‌نوشته») یا — ۲۰۲۶-۱۱-۱۶ — برگه‌ی جاری.
    // برگه عمداً از `request()->attributes` می‌آید نه از `$loopRecord`: اضافه‌کردن یک
    // source تازه به loopRecord روی ۶۴ برگه‌ی زنده‌ی آرت‌منتور اثر می‌گذاشت (هر ویجتی
    // که `dynamicSource` ست‌شده دارد شروع می‌کرد به lookup پویا و متن ثابتش خالی می‌شد).
    // همان الگوی `ResponsiveImage::$spentMs` که به request()->attributes منتقل شد.
    $pbCmPost = (($loopRecord['source'] ?? '') === 'posts') ? ($loopRecord['model'] ?? null) : null;
    $pbCmPage = $pbCmPost === null ? request()->attributes->get('pb_current_page') : null;
    $pbCmOwner = $pbCmPost ?? $pbCmPage;
    $pbCmKey   = $pbCmPost !== null ? 'post_id' : 'page_id';

    $pbCmTitle     = trim((string) ($content['title'] ?? 'دیدگاه‌ها'));
    $pbCmShowTitle = ($content['showTitle']   ?? true) ? true : false;
    $pbCmShowCount = ($content['showCount']   ?? true) ? true : false;
    $pbCmLimit     = max(0, (int) ($content['limit'] ?? 0));
    $pbCmOrder     = ($content['order']       ?? 'newest') === 'oldest' ? 'asc' : 'desc';
    $pbCmAvatar    = ($content['showAvatar']  ?? true) ? true : false;
    $pbCmReplies   = ($content['showReplies'] ?? true) ? true : false;

    /** متن دیدگاه: تگ‌ها ⇒ خط جدید ⇒ حذف ⇒ escape خودمان (توضیح بالا). */
    $pbCmText = function ($raw): string {
        $s = preg_replace('#<br\s*/?>#iu', "\n", (string) $raw);
        $s = preg_replace('#</p\s*>#iu', "\n\n", (string) $s);
        $s = html_entity_decode(strip_tags((string) $s), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return nl2br(e(trim(preg_replace('/\n{3,}/u', "\n\n", (string) $s))));
    };

    /** «۱۴۰۵/۰۸/۱۱ ۱۴:۳۰» */
    $pbCmDate = function ($dt): string {
        return $dt
            ? \App\Support\JalaliDate::format($dt) . ' ' . \App\Support\JalaliDate::faDigits($dt->format('H:i'))
            : '';
    };

    if ($pbCmOwner) {
        // کوئری مستقل از eager-loadِ PostController، چون ترتیب/سقف از تنظیمات همین ویجت می‌آید
        $pbCmQuery = \App\Models\Comment::query()
            ->where($pbCmKey, $pbCmOwner->id)
            ->where('status', 'approved')
            ->whereNull('parent_id')
            ->with(['user:id,name,display_name,avatar'])
            ->orderBy('created_at', $pbCmOrder);

        if ($pbCmReplies) {
            $pbCmQuery->with(['replies' => fn ($r) => $r->where('status', 'approved')
                ->with('user:id,name,display_name,avatar')->orderBy('created_at')]);
        }

        $pbCmTotal = \App\Models\Comment::where($pbCmKey, $pbCmOwner->id)->where('status', 'approved')->count();

        if ($pbCmLimit > 0) {
            $pbCmQuery->limit($pbCmLimit);
        }

        $pbCmList = $pbCmQuery->get();
    } else {
        // نمونه‌ی ویرایشگر (هم‌ارز SAMPLE در نسخه‌ی JS)
        $pbCmTotal = 2;
        $pbCmList  = collect([
            (object) ['author_name' => 'شهاب موسوی', 'user' => null, 'created_at' => now()->subDays(9),
                'content' => 'این یک دیدگاه نمونه است؛ روی سایت، دیدگاه‌های واقعی همین نوشته اینجا می‌آیند.',
                'replies' => collect([(object) ['author_name' => 'آیدا رضایی', 'user' => null,
                    'created_at' => now()->subDays(8), 'content' => 'و این هم یک پاسخ نمونه است.']])],
            (object) ['author_name' => 'رضا صادقی', 'user' => null, 'created_at' => now()->subDays(21),
                'content' => 'دیدگاه نمونه‌ی دوم برای دیدن فاصله‌ها و اندازه‌ی فونت.', 'replies' => collect()],
        ]);
    }

    /** نام نمایشی (کاربر ثبت‌شده ⇒ نام نمایشی‌اش، وگرنه نام مهمان). */
    $pbCmName = fn ($c) => $c->user->display_name ?? $c->user->name ?? $c->author_name ?? 'مهمان';
@endphp

<div class="pb-comments bs-bsg-comments" id="bsPostComments">
    @if($pbCmShowTitle && $pbCmTitle !== '')
        <h2 class="h5 border-bottom pb-2 mb-4">{{ $pbCmTitle }}@if($pbCmShowCount) ({{ \App\Support\JalaliDate::faDigits((string) $pbCmTotal) }})@endif</h2>
    @endif

    @forelse($pbCmList as $pbCmItem)
        <div class="d-flex gap-3 mb-4">
            @if($pbCmAvatar)
                @if(! empty($pbCmItem->user?->avatar_url))
                    <img src="{{ $pbCmItem->user->avatar_url }}" alt="{{ $pbCmName($pbCmItem) }}" width="44" height="44" loading="lazy" decoding="async" class="rounded-circle" style="object-fit:cover;" onerror="this.style.display='none'">
                @else
                    <span class="rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0 bg-light text-secondary fw-bold" style="width:44px;height:44px" aria-hidden="true">{{ mb_substr(trim((string) $pbCmName($pbCmItem)), 0, 1) ?: '?' }}</span>
                @endif
            @endif
            <div class="flex-grow-1">
                <div class="d-flex align-items-center gap-2 mb-1">
                    <strong>{{ $pbCmName($pbCmItem) }}</strong>
                    <span class="small text-muted">{{ $pbCmDate($pbCmItem->created_at) }}</span>
                </div>
                <p class="mb-0">{!! $pbCmText($pbCmItem->content) !!}</p>

                @if($pbCmReplies)
                    @foreach(($pbCmItem->replies ?? collect()) as $pbCmReply)
                        <div class="d-flex gap-3 mt-3 ms-4 border-start ps-3">
                            <div class="flex-grow-1">
                                <div class="d-flex align-items-center gap-2 mb-1">
                                    <strong class="small">{{ $pbCmName($pbCmReply) }}</strong>
                                    <span class="small text-muted">{{ $pbCmDate($pbCmReply->created_at) }}</span>
                                </div>
                                <p class="mb-0 small">{!! $pbCmText($pbCmReply->content) !!}</p>
                            </div>
                        </div>
                    @endforeach
                @endif
            </div>
        </div>
    @empty
        <p class="text-muted">هنوز دیدگاهی ثبت نشده — اولین نفر باشید.</p>
    @endforelse

    {{-- فرم ارسال (تصمیم کاربر: لیست + فرم). route('comments.store') میدل‌ور auth دارد.
         برگه: `pages.is_commentable` پیش‌فرض false است، پس برگه‌های موجود بعد از آپدیت
         ناگهان فرم نمی‌گیرند (قانون ۴.۱۱.۲). --}}
    @if($pbCmOwner && $pbCmOwner->is_commentable && \App\Support\CommentSettings::allowed())
        @auth
            <form action="{{ route('comments.store') }}" method="POST" class="mt-4">
                @csrf
                @include('partials._spam_fields')
                <input type="hidden" name="{{ $pbCmKey }}" value="{{ $pbCmOwner->id }}">
                {{-- 🐛 ۲۰۲۶-۱۱-۱۶ (تست گرفت): `@error` به `$errors` تکیه می‌کند که فقط میدل‌ور
                     `web` به ویو share می‌کند. این ویجت از `pbRenderWidget()` رندر می‌شود و می‌تواند
                     بیرون از آن زمینه هم صدا زده شود ⇒ «Undefined variable $errors» = ۵۰۰ واقعی.
                     قالب Blade قدیمی این مشکل را نداشت چون همیشه داخل یک درخواست web بود. --}}
                @php($pbCmErr = isset($errors) && $errors->has('content') ? $errors->first('content') : null)
                <div class="mb-3">
                    <label class="form-label small">دیدگاه شما</label>
                    <textarea name="content" class="form-control {{ $pbCmErr ? 'is-invalid' : '' }}" rows="4" required minlength="5"></textarea>
                    @if($pbCmErr)
                        <div class="invalid-feedback">{{ $pbCmErr }}</div>
                    @endif
                </div>
                <button type="submit" class="btn btn-primary">ارسال دیدگاه</button>
            </form>
        @else
            <div class="alert alert-light border small">
                برای ارسال دیدگاه، ابتدا <a href="{{ route('login') }}">وارد حساب کاربری</a> شوید.
            </div>
        @endauth
    @endif
</div>
