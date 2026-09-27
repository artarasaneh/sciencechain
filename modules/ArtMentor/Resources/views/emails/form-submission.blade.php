<!DOCTYPE html>
<html dir="rtl" lang="fa">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
    body { font-family: Tahoma, Arial, sans-serif; direction: rtl; background: #f4f4f4; margin: 0; padding: 20px; }
    .container { max-width: 600px; margin: 0 auto; background: #fff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,.1); }
    .header { background: #6366f1; color: #fff; padding: 24px; font-size: 18px; font-weight: bold; }
    .body { padding: 24px; }
    .field { margin-bottom: 16px; border-bottom: 1px solid #f0f0f0; padding-bottom: 14px; }
    .field:last-child { border-bottom: none; }
    .label { font-size: 12px; color: #6b7280; margin-bottom: 4px; }
    .value { font-size: 14px; color: #1e293b; white-space: pre-wrap; word-break: break-word; }
    .footer { background: #f8fafc; padding: 16px 24px; font-size: 12px; color: #9ca3af; text-align: center; }
</style>
</head>
<body>
<div class="container">
    <div class="header">📩 {{ $mailSubject }}</div>
    <div class="body">
        @foreach ($fields as $label => $value)
            <div class="field">
                <div class="label">{{ $label }}</div>
                <div class="value">{{ $value }}</div>
            </div>
        @endforeach
    </div>
    <div class="footer">این ایمیل توسط فرم تماس سایت ارسال شده است.</div>
</div>
</body>
</html>
