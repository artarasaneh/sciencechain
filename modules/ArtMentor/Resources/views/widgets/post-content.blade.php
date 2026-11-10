{{--
    ویجت «محتوای نوشته» (post-content) — رندرر PHP (قانون ۴.۷). با نوشته‌ی جاری ($loopRecord، «قالب تک‌نوشته»)
    متن کامل نوشته؛ بدون آن (دیدن مستقیم برگه‌ی قالب) همان متن نمونه‌ی کانواس. هم‌ارز JS: js/widgets/post-content.js
    متن نوشته HTML خود مدیر است (مثل theme posts/show.blade.php) — عمداً escape نمی‌شود.
--}}
@php
    $post = (($loopRecord['source'] ?? '') === 'posts') ? ($loopRecord['model'] ?? null) : null;
    // ۲۰۲۶-۱۱-۱۰ — «قالب بایگانی دسته»: همین ویجت توضیحات HTML دسته‌ی جاری را نشان می‌دهد (خالی ⇒ هیچ)
    $pbCat = (($loopRecord['source'] ?? '') === 'post-categories') ? ($loopRecord['model'] ?? null) : null;
    // ۲۰۲۶-۱۱-۱۰ (سئو، کنیبالیزیشن): توضیح دسته فقط روی صفحه‌ی ۱ — صفحه‌ی ۲+ همان مقاله‌ی توضیح را تکرار می‌کرد
    $pbCatPaged = $pbCat && \App\Support\ArchiveSeo::currentPage() >= 2;
    $sample = '<p>این متن نمونه است؛ روی سایت، متن کامل هر نوشته همین‌جا نمایش داده می‌شود.</p>'
        . '<h2>یک زیرعنوان نمونه</h2><p>پاراگراف دوم برای دیدن فاصله‌ها و رنگ متن.</p>'
        . '<ul><li>بند اول فهرست</li><li>بند دوم فهرست</li></ul><blockquote>یک نقل‌قول نمونه.</blockquote>';
@endphp
@if($pbCat)
    @if(! $pbCatPaged && trim(strip_tags((string) $pbCat->description, '<img><iframe><video>')) !== '')
        <div class="pb-post-content">{!! $pbCat->description !!}</div>
    @endif
@else
<div class="pb-post-content">{!! $post ? $post->content : $sample !!}</div>
@endif
