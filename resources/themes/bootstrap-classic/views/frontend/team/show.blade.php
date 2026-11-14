@extends('frontend.layouts.app')

@section('title', $pageTitle . ' | ' . bs_site_title())

@php
    // نوار «عنوان و راهنمای مسیر» قالب خاموش است (پیش‌فرض) ⇒ نوار اختصاصی «معرفی تیم» مثل سایت قبلی (Botble ‹ Apexa)
    $bsTeamOwnBand = \App\Support\TitleBreadcrumb::type() !== 'title-breadcrumb' && \App\Support\TitleBreadcrumb::customHtml() === '';
    $bsTeamPhoto = $member->photoUrl();
    $bsTeamSocials = $member->filledSocials();
    $bsTeamContent = trim(strip_tags((string) $member->content));
@endphp

@section('page-content')
<style>
    /* صفحه‌ی عضو تیم — هم‌شکل team-details سایت قبلی (۲۰۲۶-۱۱-۱۴) */
    .bs-team-band{background:#CFE2F3;padding:105px 0 110px}
    /* چیدمان «تمام‌عرض» (body.layout-full-width .container) کانتینر را ۱۰۰٪ و بی‌پدینگ می‌کند ⇒ این صفحه همیشه جعبه‌ای */
    html body .bs-team-band .container,html body .container.bs-team-single{max-width:1220px!important;padding-inline:15px!important;margin-inline:auto}
    .bs-team-band-title{font-size:48px;font-weight:400;color:#3E4073;line-height:1.2;margin:0 0 12px}
    .bs-team-band .breadcrumb{margin:0;font-size:14px}
    .bs-team-band .breadcrumb a{color:#3E4073;text-decoration:none}
    .bs-team-band .breadcrumb-item.active{color:#8A8CA8}
    .bs-team-single{padding-top:120px!important;padding-bottom:120px!important}
    .bs-team-s-photo{border-radius:10px;width:100%;height:auto;display:block}
    .bs-team-s-name{font-size:40px;font-weight:600;color:#14176C;line-height:1.25;margin:0 0 10px}
    .bs-team-s-position{display:block;font-size:18px;font-weight:500;color:#F7A400;margin-bottom:20px}
    .bs-team-s-desc,.bs-team-s-content{font-size:16px;color:#3E4073;line-height:1.85}
    .bs-team-s-desc p{margin:0 0 12px}.bs-team-s-desc p:last-child{margin-bottom:0}
    .bs-team-s-info{list-style:none;padding:0;margin:30px 0 0}
    .bs-team-s-info>li{display:flex;align-items:center;gap:10px;font-size:18px;color:#191D88;margin-bottom:15px}
    .bs-team-s-info>li:last-child{margin-bottom:0}
    .bs-team-s-info a{color:#191D88;text-decoration:none}
    .bs-team-s-info a:hover{color:#F7A400}
    .bs-team-s-icon{flex:0 0 40px;width:40px;height:40px;border-radius:50%;background:#ECF6FA;color:#191D88;display:inline-flex;align-items:center;justify-content:center;font-size:16px}
    .bs-team-s-social{width:34px;height:34px;border-radius:50%;border:1px solid #D6E4F0;color:#191D88;display:inline-flex;align-items:center;justify-content:center;font-size:14px}
    .bs-team-s-social:hover{background:#191D88;color:#fff}
    .bs-team-s-content{margin-top:30px}
    .bs-team-s-content h2{font-size:26px;font-weight:600;color:#14176C;margin:36px 0 16px}
    .bs-team-s-content h3{font-size:21px;font-weight:600;color:#14176C;margin:28px 0 12px}
    .bs-team-s-content ul{padding-right:20px;margin:0 0 16px}.bs-team-s-content li{margin-bottom:8px}
    .bs-team-s-content li::marker{color:#F7A400}
    @media (min-width:992px){.bs-team-col-img{flex:0 0 36%;max-width:36%}.bs-team-col-txt{flex:0 0 64%;max-width:64%}}
    @media (max-width:991px){.bs-team-band{padding:70px 0}.bs-team-band-title{font-size:38px}.bs-team-single{padding-top:80px!important;padding-bottom:80px!important}.bs-team-s-name{font-size:32px}}
    @media (max-width:767px){.bs-team-band{padding:48px 0}.bs-team-band-title{font-size:30px}.bs-team-single{padding-top:50px!important;padding-bottom:60px!important}.bs-team-s-name{font-size:26px}.bs-team-s-info>li{font-size:16px}}
</style>
@include('frontend.partials._title_bar', ['bsTbTitle' => $member->name, 'bsTbCrumbs' => [['خانه', url('/')], [$member->name, null]]])
@if($bsTeamOwnBand)
    <section class="bs-team-band">
        <div class="container">
            <div class="bs-team-band-title">معرفی تیم</div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ url('/') }}">خانه</a></li>
                    <li class="breadcrumb-item active" aria-current="page">{{ $member->name }}</li>
                </ol>
            </nav>
        </div>
    </section>
@endif
<div class="container bs-team-single">
    <div class="row g-4 g-lg-5 align-items-center">
        @if($bsTeamPhoto)
            <div class="col-md-5 bs-team-col-img">
                <img src="{{ $bsTeamPhoto }}" alt="{{ $member->name }}" class="bs-team-s-photo" fetchpriority="high">
            </div>
        @endif
        <div class="{{ $bsTeamPhoto ? 'col-md-7 bs-team-col-txt' : 'col-12' }}">
            @php $bsInlineH1Tag = \App\Support\TitleBreadcrumb::inlineTitleTag(); @endphp{{-- سئو: یک h1 در صفحه --}}
            <{{ $bsInlineH1Tag }} class="bs-team-s-name">{{ $member->name }}</{{ $bsInlineH1Tag }}>
            @if($member->position)<span class="bs-team-s-position">{{ $member->position }}</span>@endif
            @if($member->description)<div class="bs-team-s-desc">{!! collect(preg_split('/\R+/u', trim($member->description)))->map(fn ($l) => '<p>' . e(trim($l)) . '</p>')->implode('') !!}</div>@endif
            @if($member->phone || $member->email || $member->address || $member->website || $bsTeamSocials)
                <ul class="bs-team-s-info">
                    @if($member->phone)<li><span class="bs-team-s-icon"><i class="fa-solid fa-phone"></i></span><a href="tel:{{ preg_replace('/[^0-9+]/', '', $member->phone) }}" dir="ltr">{{ $member->phone }}</a></li>@endif
                    @if($member->email)<li><span class="bs-team-s-icon"><i class="fa-regular fa-envelope"></i></span><a href="mailto:{{ $member->email }}">{{ $member->email }}</a></li>@endif
                    @if($member->address)<li><span class="bs-team-s-icon"><i class="fa-solid fa-location-dot"></i></span><span>{{ $member->address }}</span></li>@endif
                    @if($member->website)<li><span class="bs-team-s-icon"><i class="fa-solid fa-globe"></i></span><a href="{{ $member->website }}" target="_blank" rel="noopener" dir="ltr">{{ preg_replace('#^https?://#', '', $member->website) }}</a></li>@endif
                    @if($bsTeamSocials)
                        <li><span class="bs-team-s-icon"><i class="fa-solid fa-share-nodes"></i></span>
                            <span class="d-inline-flex gap-2">
                                @foreach($bsTeamSocials as $key => $link)
                                    <a href="{{ $link }}" target="_blank" rel="noopener" class="bs-team-s-social" aria-label="{{ \App\Models\TeamMember::SOCIALS[$key][0] }}"><i class="{{ \App\Models\TeamMember::SOCIALS[$key][1] }}"></i></a>
                                @endforeach
                            </span>
                        </li>
                    @endif
                </ul>
            @endif
        </div>
    </div>
    @if($bsTeamContent !== '' && $bsTeamContent !== trim((string) $member->description))
        <div class="bs-team-s-content">{!! $member->content !!}</div>
    @endif
</div>
@endsection
