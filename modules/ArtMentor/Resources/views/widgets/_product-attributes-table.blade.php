{{-- جدول «اطلاعات تکمیلی» — مشترک بین ویجت product-attributes و زبانه‌ی هم‌نام در product-tabs. ورودی: $rows، $uid?، $striped --}}
<table class="pb-pa{{ ($striped ?? true) ? ' pb-pa--striped' : '' }}" @if(!empty($uid)) id="{{ $uid }}" @endif>
    <tbody>
        @foreach ($rows as [$label, $value])
            <tr><th scope="row">{{ $label }}</th><td>{{ $value }}</td></tr>
        @endforeach
    </tbody>
</table>
