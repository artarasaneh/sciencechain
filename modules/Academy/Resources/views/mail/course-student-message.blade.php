<!doctype html>
<html lang="fa" dir="rtl">
<body>
    <h1>{{ $messageTitle }}</h1>
    <p>{{ $courseTitle }}</p>
    <div style="white-space: pre-line">{{ $messageBody }}</div>
    @if($courseUrl)
        <p><a href="{{ $courseUrl }}">مشاهدهٔ دوره</a></p>
    @endif
</body>
</html>
