@extends('frontend.layouts.app')

@section('title', $pageTitle . ' | ' . bs_site_title())

@section('page-content')
@include('frontend.partials._title_bar', ['bsTbTitle' => $member->name, 'bsTbCrumbs' => [['خانه', url('/')], [$member->name, null]]])
<div class="container py-5 bs-team-single">
    <nav aria-label="breadcrumb" class="mb-3 bs-tb-inline">
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="{{ url('/') }}" class="text-decoration-none">خانه</a></li>
            <li class="breadcrumb-item active">{{ $member->name }}</li>
        </ol>
    </nav>
    <div class="row g-4 g-lg-5 align-items-center">
        @if($photo = $member->photoUrl())
            <div class="col-md-5 col-lg-4">
                <img src="{{ $photo }}" alt="{{ $member->name }}" class="img-fluid w-100 rounded-4 bs-team-s-photo" fetchpriority="high">
            </div>
        @endif
        <div class="{{ $photo ? 'col-md-7 col-lg-8' : 'col-12' }}">
            @php $bsInlineH1Tag = \App\Support\TitleBreadcrumb::inlineTitleTag(); @endphp{{-- سئو: یک h1 در صفحه --}}
            <{{ $bsInlineH1Tag }} class="h2 mb-2 bs-team-s-name">{{ $member->name }}</{{ $bsInlineH1Tag }}>
            @if($member->position)<div class="mb-3 fw-semibold bs-team-s-position" style="color:#F89E52">{{ $member->position }}</div>@endif
            @if($member->description)<p class="lh-lg bs-team-s-desc">{{ $member->description }}</p>@endif
            @php $socials = $member->filledSocials(); @endphp
            @if($member->phone || $member->email || $member->address || $member->website || $socials)
                <ul class="list-unstyled d-flex flex-column gap-2 mt-4 mb-0 bs-team-s-info">
                    @if($member->phone)<li><i class="fa-solid fa-phone ms-2 bs-team-s-icon"></i><a href="tel:{{ preg_replace('/[^0-9+]/', '', $member->phone) }}" class="text-decoration-none" dir="ltr">{{ $member->phone }}</a></li>@endif
                    @if($member->email)<li><i class="fa-solid fa-envelope ms-2 bs-team-s-icon"></i><a href="mailto:{{ $member->email }}" class="text-decoration-none">{{ $member->email }}</a></li>@endif
                    @if($member->address)<li><i class="fa-solid fa-location-dot ms-2 bs-team-s-icon"></i>{{ $member->address }}</li>@endif
                    @if($member->website)<li><i class="fa-solid fa-globe ms-2 bs-team-s-icon"></i><a href="{{ $member->website }}" target="_blank" rel="noopener" class="text-decoration-none" dir="ltr">{{ preg_replace('#^https?://#', '', $member->website) }}</a></li>@endif
                    @if($socials)
                        <li class="d-flex align-items-center gap-2 mt-1">
                            @foreach($socials as $key => $link)
                                <a href="{{ $link }}" target="_blank" rel="noopener" class="bs-team-s-social" aria-label="{{ \App\Models\TeamMember::SOCIALS[$key][0] }}"><i class="{{ \App\Models\TeamMember::SOCIALS[$key][1] }}"></i></a>
                            @endforeach
                        </li>
                    @endif
                </ul>
            @endif
        </div>
    </div>
    @if(trim(strip_tags((string) $member->content)) !== '' && trim(strip_tags((string) $member->content)) !== trim((string) $member->description))
        <div class="fs-6 lh-lg mt-5 bs-team-s-content">{!! $member->content !!}</div>
    @endif
</div>
@endsection
