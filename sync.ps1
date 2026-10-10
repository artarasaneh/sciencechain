# ═══════════════════════════════════════════════════════════════════════
#  ArtaCMS — همگام‌سازی لوکال با آخرین نسخه‌ی main (یک دستور، برای همه)
#  اجرا: دوبار کلیک روی sync.bat  — یا در PowerShell:  .\sync.bat
#
#  کارها (فقط چیزی که لازمه):
#   ۱. چک: .env هست، تغییر ذخیره‌نشده‌ای نیست (وگرنه متوقف می‌شه — هیچ کاری خراب نمی‌شه)
#   ۲. git: رفتن به main + گرفتن آخرین نسخه از GitHub (remote با هر اسمی)
#   ۳. composer install  — فقط اگه composer.json/lock عوض شده یا vendor نیست
#   ۴. npm ci            — فقط اگه package.json/lock عوض شده یا node_modules نیست
#                          (ci، نه install: دقیقاً همون نسخه‌های package-lock.json و هرگز خودِ lock رو بازنویسی نمی‌کنه)
#   ۵. npm run build     — فقط اگه فایل‌های front (js/css/blade/vite) عوض شده یا build نیست
#   ۶. php artisan migrate --force  (همیشه؛ اگه چیزی نباشه کاری نمی‌کنه)
#   ۷. php artisan optimize:clear   (همیشه)
# ═══════════════════════════════════════════════════════════════════════
# عمداً Continue (نه Stop): این اسکریپت پر از native command هاست (git/composer/npm/php) که
# هر کدوم ممکنه موفق exit بشن ولی چیزی هم به stderr نوشته باشن (warning/hint/progress) — با
# $ErrorActionPreference='Stop'، PowerShell (مخصوصاً 5.1 ویندوزی) این stderr رو به یک exception
# خام غیرقابل‌فهم تبدیل می‌کنه و اسکریپت رو قبل از رسیدن به چک دستی $LASTEXITCODE می‌ترکونه —
# یعنی دقیقاً همون پیام‌های تمیز فارسی (Fail) که برای این‌ها نوشته شده هیچ‌وقت دیده نمی‌شن.
# همه‌جای این فایل خطا با چک صریح $LASTEXITCODE تشخیص داده می‌شه (نه با تکیه به exception)،
# پس Continue امن است؛ تنها جایی که واقعاً باید throw کنه (Set-Location) صریحاً -ErrorAction Stop گرفته.
$ErrorActionPreference = 'Continue'
try { [Console]::OutputEncoding = [System.Text.Encoding]::UTF8 } catch {}
Set-Location -LiteralPath $PSScriptRoot -ErrorAction Stop

$RepoPattern = 'github\.com[:/]artarasaneh/ArtaCMS(\.git)?$'
$Branch = 'main'

function Step([string]$m) { Write-Host ''; Write-Host "==> $m" -ForegroundColor Cyan }
function Ok([string]$m)   { Write-Host "    OK  $m" -ForegroundColor Green }
function Skip([string]$m) { Write-Host "    --  $m" -ForegroundColor DarkGray }
function Fail([string]$m) { Write-Host ''; Write-Host "XX  $m" -ForegroundColor Red; exit 1 }
function Run([string]$what, [scriptblock]$cmd) {
    & $cmd
    if ($LASTEXITCODE -ne 0) { Fail "$what با خطا تموم شد (کد $LASTEXITCODE). خروجی بالا رو بفرستید." }
}

# ── ۱. پیش‌نیازها ─────────────────────────────────────────────────────────
Step 'بررسی پیش‌نیازها'
foreach ($tool in @('git', 'php', 'npm')) {
    if (-not (Get-Command $tool -ErrorAction SilentlyContinue)) { Fail "$tool پیدا نشد (در PATH نیست)." }
}
if (-not (Test-Path '.env')) { Fail '.env وجود نداره. یک‌بار: copy .env.example .env  و بعد  php artisan key:generate' }

$remote = $null
foreach ($name in (git remote)) {
    $url = (git remote get-url $name).Trim()
    if ($url -match $RepoPattern) { $remote = $name; break }
}
if (-not $remote) { Fail 'هیچ remote ای به github.com/artarasaneh/ArtaCMS وصل نیست. (git remote -v رو بفرستید)' }
Ok "remote: $remote"

$dirty = git status --porcelain --untracked-files=no
# فقط package-lock.json عوض شده (و package.json نه) ⇒ اثر جانبی یک npm install قبلی‌ه (نسخه‌ی npm/سیستم‌عامل
# دیگه lock رو بازنویسی می‌کنه)، نه تغییر عمدی — به نسخه‌ی گیت برمی‌گرده تا همگام‌سازی گیر نکنه.
if ($dirty -and (@($dirty) -join "`n") -match '^\s*M\s+package-lock\.json$') {
    git checkout -- package-lock.json
    if ($LASTEXITCODE -ne 0) { Fail 'برگردوندن package-lock.json نشد.' }
    Ok 'package-lock.json (بازنویسی‌شده توسط npm) به نسخه‌ی گیت برگشت'
    $dirty = git status --porcelain --untracked-files=no
}
if ($dirty) {
    Write-Host ($dirty -join "`n") -ForegroundColor Yellow
    Fail 'این فایل‌ها تغییر ذخیره‌نشده دارن. اول commit کنید (یا git stash) و دوباره اجرا کنید — اسکریپت عمداً دستشون نمی‌زنه.'
}
Ok 'تغییر ذخیره‌نشده‌ای نیست'

# ── ۲. گرفتن آخرین نسخه ──────────────────────────────────────────────────
Step "گرفتن آخرین نسخه‌ی $Branch از GitHub"
Run 'git fetch' { git fetch $remote $Branch }
$current = (git rev-parse --abbrev-ref HEAD).Trim()
if ($current -ne $Branch) {
    Run "رفتن به $Branch" { git checkout $Branch }
    Ok "از برنچ $current به $Branch رفتیم"
}
$old = (git rev-parse HEAD).Trim()
git merge --ff-only "$remote/$Branch" 2>$null | Out-Null
if ($LASTEXITCODE -ne 0) {
    # commit محلیِ push‌نشده روی main هست ⇒ merge معمولی (طبق قانون پروژه: merge، نه rebase)
    git merge --no-edit "$remote/$Branch"
    if ($LASTEXITCODE -ne 0) {
        git merge --abort 2>$null | Out-Null
        Fail 'conflict پیش اومد؛ merge لغو شد و هیچ چیزی تغییر نکرد. خروجی بالا رو بفرستید.'
    }
}
$new = (git rev-parse HEAD).Trim()
if ($old -eq $new) { Ok 'کد از قبل به‌روز بود' }
else {
    Ok 'کامیت‌های جدید:'
    git log --oneline "$old..$new" | ForEach-Object { Write-Host "       $_" }
}
$changed = @()
if ($old -ne $new) { $changed = @(git diff --name-only $old $new) }
function Changed([string]$pattern) { return [bool]($changed | Where-Object { $_ -match $pattern }) }

# ── ۳. composer ──────────────────────────────────────────────────────────
Step 'پکیج‌های PHP (composer)'
if (-not (Test-Path 'vendor/autoload.php') -or (Changed '^composer\.(json|lock)$')) {
    if (Get-Command composer -ErrorAction SilentlyContinue) { Run 'composer install' { composer install --no-interaction } }
    elseif (Test-Path 'composer.phar') { Run 'composer install' { php composer.phar install --no-interaction } }
    else { Fail 'composer پیدا نشد (نه دستور composer، نه فایل composer.phar).' }
    Ok 'composer install انجام شد'
} else { Skip 'تغییری نداشت' }

# ── ۴ و ۵. npm ───────────────────────────────────────────────────────────
Step 'پکیج‌های JS (npm)'
if (-not (Test-Path 'node_modules') -or (Changed '^package(-lock)?\.json$')) {
    Run 'npm ci' { npm ci --no-audit --no-fund }
    Ok 'npm ci انجام شد'
} else { Skip 'تغییری نداشت' }

Step 'ساخت فایل‌های front (npm run build)'
if (-not (Test-Path 'public/build/manifest.json') -or (Changed '^(resources/|modules/[^/]+/Resources/|vite\.config|tailwind\.config|postcss\.config|package(-lock)?\.json$)')) {
    Run 'npm run build' { npm run build }
    Ok 'build انجام شد'
} else { Skip 'تغییری نداشت' }

# ── ۶. دیتابیس ───────────────────────────────────────────────────────────
Step 'دیتابیس (migrate)'
& php artisan migrate --force
if ($LASTEXITCODE -ne 0) { Fail 'migrate نشد. MySQL در XAMPP روشنه؟ تنظیمات DB_* در .env درسته؟' }
Ok 'migrate انجام شد'

# ── ۷. کش ────────────────────────────────────────────────────────────────
Step 'پاک کردن کش‌ها'
Run 'optimize:clear' { php artisan optimize:clear }
Ok 'کش‌ها پاک شد'

# کامیت‌های محلی که هنوز روی GitHub نیستن ⇒ طرف مقابل نمی‌بیندشون
$ahead = [int](git rev-list --count "$remote/$Branch..HEAD").Trim()
if ($ahead -gt 0) {
    Write-Host ''
    Write-Host "!!  $ahead کامیت محلی هنوز روی GitHub نیست (همکارتون نمی‌بینه):" -ForegroundColor Yellow
    git log --oneline "$remote/$Branch..HEAD" | ForEach-Object { Write-Host "       $_" -ForegroundColor Yellow }
    Write-Host "    برای فرستادن:  git push $remote $Branch" -ForegroundColor Yellow
}
Write-Host ''
Write-Host "تموم شد. نسخه‌ی فعلی: $((git log --oneline -1).Trim())" -ForegroundColor Green
