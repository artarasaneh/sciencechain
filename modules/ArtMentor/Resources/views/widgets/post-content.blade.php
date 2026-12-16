{{--
    ویجت «محتوای نوشته» (post-content) — رندرر PHP (قانون ۴.۷). با نوشته‌ی جاری ($loopRecord، «قالب تک‌نوشته»)
    متن کامل نوشته؛ بدون آن (دیدن مستقیم برگه‌ی قالب) همان متن نمونه‌ی کانواس. هم‌ارز JS: js/widgets/post-content.js
    متن نوشته HTML خود مدیر است (مثل theme posts/show.blade.php) — عمداً escape نمی‌شود.

    🐛 ۲۰۲۶-۱۱-۱۶ — بهینه‌سازی تصاویر این‌جا جا افتاده بود: `ContentImages::optimize()` در دور
    ۲۰۲۶-۱۱-۱۵ فقط به ویجت‌های `html`/`richtext` و به blade قالب (`frontend/posts/show`) وصل شد،
    ولی هر نوشته‌ای که با آرت‌منتور ساخته شده بدنه‌اش از همین ویجت می‌آید، نه از آن blade. نتیجه:
    هیچ تصویر داخل متن آن مقاله‌ها `width`/`height`/`srcset`/`lazy` نمی‌گرفت.
    کشف از راه خزش زنده: بعد از انتقال موفق ۴۶ تصویر به `/storage/wp-legacy/…` هنوز هیچ صفتی
    اضافه نمی‌شد، در حالی که همان تابع از داخل اپ درست جواب می‌داد — نشانه این بود که تصویر شاخص
    صفحه `alt="تصویر شاخص نوشته"` داشت (ویجت آرت‌منتور) نه عنوان نوشته (blade قالب).
--}}
@php
    $post = (($loopRecord['source'] ?? '') === 'posts') ? ($loopRecord['model'] ?? null) : null;
    // ۲۰۲۶-۱۱-۱۰ — «قالب بایگانی دسته»: همین ویجت توضیحات HTML دسته‌ی جاری را نشان می‌دهد (خالی ⇒ هیچ)
    $pbCat = (($loopRecord['source'] ?? '') === 'post-categories') ? ($loopRecord['model'] ?? null) : null;
    // ۲۰۲۶-۱۱-۱۰ (سئو، کنیبالیزیشن): توضیح دسته فقط روی صفحه‌ی ۱ — صفحه‌ی ۲+ همان مقاله‌ی توضیح را تکرار می‌کرد
    $pbCatPaged = $pbCat && \App\Support\ArchiveSeo::currentPage() >= 2;
    // ۲۰۲۶-۱۲-۰۸ — «قالب تک‌محصول»: توضیحات کامل محصول، یا با «محتوای محصول = توضیح کوتاه» همان خلاصه‌ی کنار
    // قیمت (هم‌ارز ویجت‌های Product Content / Short Description؛ یک ویجت به‌جای دو ویجت تکراری).
    $pbProd = (($loopRecord['source'] ?? '') === 'products') ? ($loopRecord['model'] ?? null) : null;
    $pbProdHtml = $pbProd ? (string) ((($content['productField'] ?? 'description') === 'short') ? $pbProd->short_description : $pbProd->description) : '';
    // توضیح کوتاه در فرم محصول متن ساده است ⇒ سطرها حفظ می‌شوند؛ HTML (اگر دارد) همان‌طور می‌ماند
    if ($pbProd && ($content['productField'] ?? '') === 'short' && $pbProdHtml === strip_tags($pbProdHtml)) {
        // margin:0 ⇒ فاصله‌ی زیر خلاصه فقط همان «فاصله‌ی بیرونی» ویجت است (حاشیه‌ی پیش‌فرض <p> قالب ۱۶px اضافه می‌کرد)
        $pbProdHtml = '<p style="margin:0">' . nl2br(e(trim($pbProdHtml))) . '</p>';
    }
    $sample = '<p>این متن نمونه است؛ روی سایت، متن کامل هر نوشته همین‌جا نمایش داده می‌شود.</p>'
        . '<h2>یک زیرعنوان نمونه</h2><p>پاراگراف دوم برای دیدن فاصله‌ها و رنگ متن.</p>'
        . '<ul><li>بند اول فهرست</li><li>بند دوم فهرست</li></ul><blockquote>یک نقل‌قول نمونه.</blockquote>';
@endphp
@if($pbProd)
    @if(trim(strip_tags($pbProdHtml, '<img><iframe><video>')) !== '')
        <div class="pb-post-content">{!! \App\Support\ContentImages::optimize($pbProdHtml) !!}</div>
    @endif
@elseif($pbCat)
    @if(! $pbCatPaged && trim(strip_tags((string) $pbCat->description, '<img><iframe><video>')) !== '')
        <div class="pb-post-content">{!! \App\Support\ContentImages::optimize($pbCat->description) !!}</div>
    @endif
@else
<div class="pb-post-content">{!! \App\Support\ContentImages::optimize($post ? $post->content : $sample) !!}</div>
@endif
