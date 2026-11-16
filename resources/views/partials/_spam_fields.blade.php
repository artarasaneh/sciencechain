{{--
    فیلدهای ضد اسپم — ۲۰۲۶-۱۱-۱۶. منطق در `App\Support\SpamGuard`.

    داخل هر فرم عمومی یک‌بار `@include('partials._spam_fields')`.

    ⚠️ honeypot با `position:absolute` از دید پنهان می‌شود، نه با `display:none`:
    بعضی ربات‌ها فیلدهای `display:none` را رد می‌کنند و تله بی‌اثر می‌شود.
    `tabindex="-1"` و `autocomplete="off"` تا کاربر واقعی با Tab هم رویش نیفتد،
    و `aria-hidden` تا صفحه‌خوان نخواندش.
--}}
@php($pbCaptcha = \App\Support\SpamGuard::captchaEnabled() ? \App\Support\SpamGuard::issueCaptcha() : null)

<div aria-hidden="true" style="position:absolute;left:-9999px;top:auto;width:1px;height:1px;overflow:hidden">
    <label>{{ __('این فیلد را خالی بگذارید') }}
        <input type="text" name="{{ \App\Support\SpamGuard::HONEYPOT }}" value="" tabindex="-1" autocomplete="off">
    </label>
</div>

<input type="hidden" name="{{ \App\Support\SpamGuard::TIMESTAMP }}" value="{{ \App\Support\SpamGuard::timestamp() }}">

@if($pbCaptcha !== null)
    <div class="mb-3">
        <label class="form-label small" for="captcha_answer_{{ $pbCaptcha['id'] }}">
            برای تأیید اینکه ربات نیستید: {{ $pbCaptcha['question'] }}
        </label>
        <input type="hidden" name="captcha_id" value="{{ $pbCaptcha['id'] }}">
        <input type="text" id="captcha_answer_{{ $pbCaptcha['id'] }}" name="captcha_answer"
               class="form-control @error('captcha_answer') is-invalid @enderror"
               inputmode="numeric" autocomplete="off" required style="max-width:160px">
        @error('captcha_answer')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>
@endif
