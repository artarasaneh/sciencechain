{{--
    یک دیدگاه در صفحه‌ی نوشته (frontend/posts/show قالب ساینس‌چین). ورودی: $scCmt، $scAuthorId (نویسنده‌ی نوشته)،
    $scReplies (فقط دیدگاه سطح اول پاسخ‌هایش را نشان می‌دهد؛ هسته یک سطح پاسخ دارد).
    آواتار فقط اگر کاربر واقعاً تصویر داده؛ avatar_url بی‌تصویر به ui-avatars.com می‌رود (درخواست بیرونی برای هر بازدید)،
    پس به‌جایش حرف اول نام.
--}}
@php
    $scCu = $scCmt->user;
    $scCn = $scCu?->display_name ?: ($scCu?->name ?: ($scCmt->author_name ?: 'کاربر'));
@endphp
<li class="sc-cmt">
    <div class="sc-cmt-head">
        @if($scCu?->avatar)
            <img src="{{ \Illuminate\Support\Facades\Storage::url($scCu->avatar) }}" alt="" width="40" height="40" loading="lazy" decoding="async" class="sc-cmt-avatar">
        @else
            <span class="sc-cmt-avatar" aria-hidden="true">{{ mb_substr(trim($scCn), 0, 1) }}</span>
        @endif
        <div class="sc-cmt-who">
            <strong class="sc-cmt-name">{{ $scCn }}</strong>
            @if($scCmt->user_id && (int) $scCmt->user_id === (int) $scAuthorId)<span class="sc-cmt-badge">نویسنده</span>@endif
            @if($scCmt->created_at)<time class="sc-cmt-date" datetime="{{ $scCmt->created_at->toIso8601String() }}">{{ \App\Support\JalaliDate::format($scCmt->created_at) }}</time>@endif
        </div>
    </div>
    <p class="sc-cmt-text">{{ $scCmt->content }}</p>
    @if(($scReplies ?? false) && $scCmt->replies->isNotEmpty())
        <ul class="sc-cmts sc-cmt-replies">
            @foreach($scCmt->replies as $scReply)
                @include('frontend.partials.sc._comment', ['scCmt' => $scReply, 'scAuthorId' => $scAuthorId, 'scReplies' => false])
            @endforeach
        </ul>
    @endif
</li>
