<?php
/**
 * دروازه‌ی دانلود ماژول آموزش ArtaCMS — روی هاستی که فایل جلسه‌ها رویش است، نه روی سایت.
 *
 * نصب (Apache یا LiteSpeed، از جمله cPanel):
 *   ۱. این فایل را کنار پوشه‌های فایل‌ها در ریشه‌ی همان دامنه بگذار (مثلاً public_html/gate.php).
 *   ۲. محتوای htaccess.txt را به ابتدای .htaccess همان ریشه اضافه کن.
 *   ۳. کلید امضای پنل سایت (آموزش ‹ تنظیمات) را در ARTA_GATE_SECRET پایین بگذار.
 *   ۴. فقط بعد از این سه قدم، امضا را در پنل سایت روشن کن.
 * nginx: README ماژول.
 *
 * ⚠️ از لحظه‌ی نصب، هر لینک بدون امضا (از جمله لینک‌های سایت قدیمی) رد می‌شود؛ روز تعویض نصب کن.
 *
 * الگوریتم امضا عیناً همان Modules\Academy\Support\MediaSignature است. عمداً با PHP 7.0 به بالا
 * سازگار نوشته شده چون نسخه‌ی PHP هاست فایل معلوم نیست.
 */

// ─── تنظیمات ────────────────────────────────────────────────────────────────
// کلید امضا، دقیقاً همان مقدار پنل سایت. خالی = همه‌ی درخواست‌ها رد می‌شوند.
if (! defined('ARTA_GATE_SECRET')) {
    define('ARTA_GATE_SECRET', '');
}

/**
 * پسوندهایی که دروازه سرو می‌کند و نوع محتوایشان. هر پسوندی که اینجا نیست، حتی با امضا، رد می‌شود.
 *
 * @return array<string, string>
 */
function arta_gate_types()
{
    return array(
        'mp4' => 'video/mp4', 'm4v' => 'video/mp4', 'webm' => 'video/webm', 'mov' => 'video/quicktime',
        'mkv' => 'video/x-matroska', 'wmv' => 'video/x-ms-wmv', 'avi' => 'video/x-msvideo',
        'mp3' => 'audio/mpeg', 'm4a' => 'audio/mp4', 'pdf' => 'application/pdf',
        'zip' => 'application/zip', 'rar' => 'application/vnd.rar',
    );
}

/**
 * امضای یک مسیر تا یک زمان انقضا.
 *
 * @param  string  $path
 * @param  int  $expires
 * @param  string  $secret
 * @return string
 */
function arta_gate_signature($path, $expires, $secret)
{
    $mac = hash_hmac('sha256', rawurldecode($path) . '|' . $expires, $secret, true);

    return rtrim(strtr(base64_encode($mac), '+/', '-_'), '=');
}

/**
 * آیا امضا معتبر و منقضی‌نشده است؟
 *
 * @param  string  $path
 * @param  string  $expires
 * @param  string  $signature
 * @param  string  $secret
 * @param  int  $now
 * @return bool
 */
function arta_gate_valid($path, $expires, $signature, $secret, $now)
{
    if ($secret === '' || $signature === '' || ! ctype_digit($expires) || (int) $expires < $now) {
        return false;
    }

    return hash_equals(arta_gate_signature($path, (int) $expires, $secret), $signature);
}

/**
 * محدوده‌ی درخواستی از هدر Range (فقط یک بازه)، یا null اگر نامعتبر/خارج از فایل است.
 *
 * @param  string  $header  مقدار هدر Range؛ خالی یعنی کل فایل
 * @param  int  $size
 * @return array{0: int, 1: int}|null
 */
function arta_gate_range($header, $size)
{
    if ($header === '') {
        return array(0, $size - 1);
    }
    if (! preg_match('/^bytes=(\d*)-(\d*)$/', trim($header), $m) || ($m[1] === '' && $m[2] === '')) {
        return null;
    }
    if ($m[1] === '') {
        $length = min((int) $m[2], $size);
        $start = $size - $length;
        $end = $size - 1;
    } else {
        $start = (int) $m[1];
        $end = $m[2] === '' ? $size - 1 : min((int) $m[2], $size - 1);
    }

    return ($start > $end || $start >= $size) ? null : array($start, $end);
}

// اجرای خط فرمان (تست‌ها) فقط توابع را تعریف می‌کند
if (PHP_SAPI === 'cli') {
    return;
}

// امضا روی مسیرِ یک‌بار رمزگشایی‌شده است (درون arta_gate_signature)؛ مسیر خام به آن داده می‌شود
$rawPath = (string) parse_url(isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '/', PHP_URL_PATH);
$requestPath = rawurldecode($rawPath);
$expiresParam = isset($_GET['e']) ? (string) $_GET['e'] : '';
$signatureParam = isset($_GET['s']) ? (string) $_GET['s'] : '';

header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');

if (! arta_gate_valid($rawPath, $expiresParam, $signatureParam, ARTA_GATE_SECRET, time())) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Link expired or invalid.';
    exit;
}

if (strpos($requestPath, "\0") !== false) {
    http_response_code(404);
    exit;
}
$root = realpath(__DIR__);
$file = realpath(__DIR__ . $requestPath);
$types = arta_gate_types();
$ext = $file === false ? '' : strtolower(pathinfo($file, PATHINFO_EXTENSION));
if ($root === false || $file === false || strpos($file, $root . DIRECTORY_SEPARATOR) !== 0 || ! is_file($file) || ! isset($types[$ext])) {
    http_response_code(404);
    exit;
}

$size = (int) filesize($file);
$range = arta_gate_range(isset($_SERVER['HTTP_RANGE']) ? (string) $_SERVER['HTTP_RANGE'] : '', $size);
header('Accept-Ranges: bytes');
if ($range === null) {
    http_response_code(416);
    header('Content-Range: bytes */' . $size);
    exit;
}
list($start, $end) = $range;
if (isset($_SERVER['HTTP_RANGE'])) {
    http_response_code(206);
    header('Content-Range: bytes ' . $start . '-' . $end . '/' . $size);
}
header('Content-Type: ' . $types[$ext]);
header('Content-Length: ' . ($end - $start + 1));
if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'HEAD') {
    exit;
}

@set_time_limit(0);
while (ob_get_level() > 0) {
    ob_end_clean();
}
$handle = fopen($file, 'rb');
fseek($handle, $start);
$left = $end - $start + 1;
while ($left > 0 && ! feof($handle) && ! connection_aborted()) {
    $chunk = fread($handle, (int) min(1048576, $left));
    if ($chunk === false || $chunk === '') {
        break;
    }
    echo $chunk;
    flush();
    $left -= strlen($chunk);
}
fclose($handle);
