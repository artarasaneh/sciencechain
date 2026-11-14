{{-- سؤالات متداول قابل‌مشاهده (ماژول سئو ‹ تب «اسکیما»، فاز ۴d — تصمیم کاربر: FAQ هم JSON-LD و هم روی صفحه، تا اسکیمای FAQPage
     معتبر باشد). آکاردئون بوت‌استرپ قالب؛ ورودی: $faq ([{q, a}])، $uid، $title (عنوان بلوک)، $qTag (تیتر سؤال، h3..h6). --}}
<section class="bs-seo-faq mt-5" aria-labelledby="{{ $uid }}H">
    <h2 class="h5 mb-3" id="{{ $uid }}H">{{ $title ?? 'سؤالات متداول' }}</h2>
    <div class="accordion" id="{{ $uid }}">
        @foreach($faq as $i => $row)
            <div class="accordion-item">
                <{{ $qTag ?? 'h3' }} class="accordion-header">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#{{ $uid }}-{{ $i }}" aria-expanded="false" aria-controls="{{ $uid }}-{{ $i }}">{{ $row['q'] }}</button>
                </{{ $qTag ?? 'h3' }}>
                <div id="{{ $uid }}-{{ $i }}" class="accordion-collapse collapse" data-bs-parent="#{{ $uid }}">
                    <div class="accordion-body">{!! nl2br(e($row['a'])) !!}</div>
                </div>
            </div>
        @endforeach
    </div>
</section>
