{{--
    ویجت «محتوای نوشته» (post-content) — رندرر PHP (قانون ۴.۷). با نوشته‌ی جاری ($loopRecord، «قالب تک‌نوشته»)
    متن کامل نوشته؛ بدون آن (دیدن مستقیم برگه‌ی قالب) همان متن نمونه‌ی کانواس. هم‌ارز JS: js/widgets/post-content.js
    متن نوشته HTML خود مدیر است (مثل theme posts/show.blade.php) — عمداً escape نمی‌شود.
--}}
@php
    $post = (($loopRecord['source'] ?? '') === 'posts') ? ($loopRecord['model'] ?? null) : null;
    $sample = '<p>این متن نمونه است؛ روی سایت، متن کامل هر نوشته همین‌جا نمایش داده می‌شود.</p>'
        . '<h2>یک زیرعنوان نمونه</h2><p>پاراگراف دوم برای دیدن فاصله‌ها و رنگ متن.</p>'
        . '<ul><li>بند اول فهرست</li><li>بند دوم فهرست</li></ul><blockquote>یک نقل‌قول نمونه.</blockquote>';
@endphp
<div class="pb-post-content">{!! $post ? $post->content : $sample !!}</div>
