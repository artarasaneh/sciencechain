{{-- جعبه‌ی نویسنده‌ی پایین نوشته (۲۰۲۶-۱۱-۱۴) — فقط وقتی نویسنده از روی ایمیل به عضوی از «تیم» وصل است (TeamMember::forUser).
     معرفی کوتاه اینجا؛ معرفی کامل در صفحه‌ی خود عضو (/teams/{slug}). ورودی: $bsAuthorMember --}}
@if($bsAuthorMember ?? null)
    <style>
        .bs-author-box{display:flex;gap:20px;align-items:flex-start;margin-top:40px;padding:24px;border:1px solid #E3E8F2;border-radius:16px;background:#F7FAFD}
        .bs-author-box-photo{flex:0 0 88px;width:88px;height:88px;border-radius:50%;object-fit:cover;object-position:top;background:#fff}
        .bs-author-box-label{font-size:13px;color:#8A8CA8;margin-bottom:2px}
        .bs-author-box-name{font-size:19px;font-weight:700;color:#14176C;text-decoration:none}
        .bs-author-box-name:hover{color:#F7A400}
        .bs-author-box-pos{font-size:14px;color:#F7A400;font-weight:500;margin:2px 0 8px}
        .bs-author-box-bio{font-size:15px;color:#3E4073;line-height:1.8;margin:0 0 10px}
        .bs-author-box-more{font-size:14px;font-weight:600;color:#191D88;text-decoration:none}
        .bs-author-box-more:hover{color:#F7A400}
        @media (max-width:575px){.bs-author-box{flex-direction:column;align-items:center;text-align:center;padding:20px}}
    </style>
    <aside class="bs-author-box" aria-label="درباره‌ی نویسنده">
        @if($bsAuthorPhoto = $bsAuthorMember->photoUrl())
            <a href="{{ $bsAuthorMember->url() }}" tabindex="-1" aria-hidden="true"><img src="{{ $bsAuthorPhoto }}" alt="{{ $bsAuthorMember->name }}" class="bs-author-box-photo" width="88" height="88" loading="lazy" decoding="async"></a>
        @endif
        <div class="flex-grow-1">
            <div class="bs-author-box-label">درباره‌ی نویسنده</div>
            <a href="{{ $bsAuthorMember->url() }}" class="bs-author-box-name" rel="author">{{ $bsAuthorMember->name }}</a>
            @if($bsAuthorMember->position)<div class="bs-author-box-pos">{{ $bsAuthorMember->position }}</div>@endif
            @if(($bsAuthorBio = $bsAuthorMember->shortBio()) !== '')<p class="bs-author-box-bio">{{ $bsAuthorBio }}</p>@endif
            <a href="{{ $bsAuthorMember->url() }}" class="bs-author-box-more">مشاهده‌ی پروفایل و معرفی کامل <i class="fa-solid fa-arrow-left me-1"></i></a>
        </div>
    </aside>
@endif
