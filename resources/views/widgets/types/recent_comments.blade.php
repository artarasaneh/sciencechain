@php
    // برای type=recent_comments، `content` دقیقاً همون الگوی content-JSON
    // است — فقط یک فیلد (`count`، طبق عکس ۱۴۶).
    $rc = json_decode($widget->content ?? '{}', true) ?: [];
    $count = (int) ($rc['count'] ?? 5);
    if ($count < 1 || $count > 50) $count = 5;

    // فقط دیدگاه‌های تأییدشده؛ دیدگاهی که پستش حذف شده (soft-delete) رو هم
    // کنار می‌ذاریم — طبق RULES.md ۴.۵ (Honest Gap) به‌جای لینک شکسته هیچی
    // بهتر از یک خروجی جعلیه.
    $comments = \App\Models\Comment::approved()
        ->whereHas('post')
        ->with('post:id,title,slug')
        ->latest()
        ->limit($count)
        ->get(['id', 'post_id', 'author_name', 'created_at']);

    $pbcClasses = ['site-footer__widget', 'footer-recent-comments'];
    if ($pbcRemoveContainer ?? false) $pbcClasses[] = 'pbc-widget-bare';
    if ($pbcCenterMobile ?? false) $pbcClasses[] = 'pbc-widget-center-mobile';
    if ($pbcHideMobile ?? false) $pbcClasses[] = 'pbc-widget-hide-mobile';
@endphp
<div class="{{ implode(' ', $pbcClasses) }}" data-widget-id="{{ $widget->id }}" data-widget-type="recent_comments">
    <{{ $pbcTitleTag ?? 'h5' }} class="footer-contacts__title pbc-widget-title h5" @if($pbcHideTitle ?? false) style="display:none" @endif>{{ $widget->title }}</{{ $pbcTitleTag ?? 'h5' }}>

    @if($comments->isNotEmpty())
        <ul class="footer-links__list" data-widget-content>
            @foreach($comments as $comment)
                <li class="footer-links__item pbc-recent-comment-item">
                    <a href="{{ route('blog.show', $comment->post->slug) }}" class="footer-links__link">
                        {{ $comment->author_name }} در {{ Str::limit($comment->post->title, 30) }}
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
</div>
@if(! empty($pbcContainerCss))
    <style>{!! $pbcContainerCss !!}</style>
@endif
