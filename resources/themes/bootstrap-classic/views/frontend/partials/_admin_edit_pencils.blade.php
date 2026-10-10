{{--
    دکمه‌ی مداد ویرایش کنار هر المان (فقط ادمین؛ در آیفریم پیش‌نمایش پنل نمایش داده نمی‌شود).
    با کلیک، «سفارشی‌سازی قالب بوت‌استرپ» روی همان بخش تنظیمات/استایل باز می‌شود.

    ورودی‌ها:
      $bsEditMap          آرایه‌ی ردیف‌ها: [سلکتور المان، عنوان، id فیلد تنظیمات (یا null)، کلید استایل GSE (یا null)، اختیاری: data-page صفحه‌ی تنظیماتِ همین فیلد اگر با پیش‌فرض فرق دارد]
      $bsEditSettingsPage data-page صفحه‌ی «تنظیمات» پنل برای این صفحه‌ی سایت
    صفحه‌ی «استایل» از پیشوند کلید GSE حدس زده می‌شود (shop-single-/shop-archive-/shop-more-/shop-account-/blog-archive-/blog-single-).
--}}
@if(auth()->check() && auth()->user()->hasAnyRole(['admin', 'super-admin']))
    <style>
        #bsEditLayer { position: absolute; top: 0; left: 0; width: 0; height: 0; z-index: 2500; }
        .bs-edit-pencil { position: absolute; width: 24px; height: 24px; border-radius: 50%; border: 1px solid #1967d2; background: #fff; color: #1967d2; font-size: 15px; display: inline-flex; align-items: center; justify-content: center; opacity: 0; pointer-events: none; cursor: pointer; box-shadow: 0 1px 4px rgba(0,0,0,.3); padding: 0; }
        .bs-edit-pencil.is-hover, .bs-edit-pencil.is-open { opacity: 1; pointer-events: auto; }
        .bs-edit-menu { position: absolute; background: #fff; color: #212529; border-radius: 6px; box-shadow: 0 4px 16px rgba(0,0,0,.25); padding: 4px; min-width: 130px; display: none; font-size: 12px; }
        .bs-edit-menu.is-open { display: block; }
        .bs-edit-menu a { display: block; padding: 5px 10px; color: inherit; text-decoration: none; border-radius: 4px; white-space: nowrap; }
        .bs-edit-menu a:hover { background: #eef3fb; }
    </style>
    <script>
        (function () {
            var IN_PANEL = window.self !== window.top; // داخل آیفریم پیش‌نمایش پنل: به‌جای رفتن به آدرس، پیام به پنل می‌فرستد
            var CUSTOMIZER = @json(url('/admin/themes/bootstrap-classic/customizer'));
            var SETTINGS_PAGE = @json($bsEditSettingsPage);
            var MAP = @json($bsEditMap);
            function stylePage(gse) {
                if (gse.indexOf('shop-single-') === 0) return 'shop-single-styling';
                if (gse.indexOf('shop-more-') === 0) return 'shop-more-styling';
                if (gse.indexOf('shop-account-') === 0) return 'shop-account-page';
                if (gse.indexOf('share-') === 0) return 'general-share-icons';
                if (gse.indexOf('project-archive-') === 0) return 'project-archive-styling';
                if (gse.indexOf('project-single-') === 0) return 'project-single-styling';
                if (gse.indexOf('blog-archive-') === 0) return 'blog-archive-styling';
                if (gse.indexOf('blog-single-') === 0) return 'blog-single-styling';
                return 'shop-archive-styling';
            }
            var layer = document.createElement('div'); layer.id = 'bsEditLayer'; document.body.appendChild(layer);
            var menu = document.createElement('div'); menu.className = 'bs-edit-menu'; layer.appendChild(menu);
            // داخل پنل: پیام به پنل (والد) تا همان‌جا بخش مربوطه باز شود
            function go(page, field, gse) {
                if (IN_PANEL) {
                    window.parent.postMessage({ source: 'pb-edit', page: page, field: field || null, gse: gse || null }, window.location.origin);
                    return;
                }
                window.location.href = url(page, field, gse);
            }
            function url(page, field, gse) {
                var q = '?goto=' + encodeURIComponent(page) + '&preview=' + encodeURIComponent(location.pathname);
                if (field) q += '&field=' + encodeURIComponent(field);
                if (gse) q += '&gse=' + encodeURIComponent(gse);
                return CUSTOMIZER + q;
            }
            var pencils = [];
            var openBtn = null; // مدادی که منوی «تنظیمات/استایل»‌اش الان بازه (باید دیده بمونه)
            MAP.forEach(function (m) {
                var b = document.createElement('button'); b.type = 'button'; b.className = 'bs-edit-pencil';
                b.title = 'ویرایش «' + m[1] + '» در سفارشی‌سازی قالب'; b.innerHTML = '<i class="ti ti-settings"></i>'; b.style.display = 'none';
                // بدون تأخیر/افکت: نمایش و پنهان‌شدن کاملاً آنی. چون مداد الان کاملاً
                // داخل محدوده‌ی خودِ `el` جا می‌گیره، وقتی ماوس از `el` به خودِ مداد
                // می‌ره، مرورگر همون لحظه (قبل از هر repaint) هم mouseleave روی `el`
                // هم mouseenter روی مداد رو صدا می‌زنه — پس toggle آنیِ کلاس این‌جا و
                // توی `place()` هیچ‌وقت باعث چشمک‌زدن نمی‌شه.
                function show() { b.classList.add('is-hover'); }
                function hide() { if (b !== openBtn) b.classList.remove('is-hover'); }
                b.addEventListener('mouseenter', show);
                b.addEventListener('mouseleave', hide);
                b.addEventListener('click', function (e) {
                    e.preventDefault(); e.stopPropagation();
                    if (m[2] && m[3]) {
                        var opening = !menu.classList.contains('is-open') || openBtn !== b;
                        if (openBtn && openBtn !== b) openBtn.classList.remove('is-open');
                        if (opening) {
                            menu.innerHTML = '<a href="' + url(m[4] || SETTINGS_PAGE, m[2], null) + '" data-pg="' + (m[4] || SETTINGS_PAGE) + '" data-f="' + m[2] + '">تنظیمات</a><a href="' + url(stylePage(m[3]), null, m[3]) + '" data-pg="' + stylePage(m[3]) + '" data-g="' + m[3] + '">استایل</a>';
                            // اول باز کن تا عرض واقعی منو قابل اندازه‌گیری باشه (قبل از این، display:none یعنی offsetWidth صفره)
                            menu.classList.add('is-open');
                            var r = b.getBoundingClientRect();
                            // جهت صفحه از خودِ <html dir="..."> خونده می‌شه — نه یک فرض ثابت RTL — تا
                            // اگه بعداً زبان/لوکیل LTR (مثل انگلیسی) اضافه شد، خودکار سمت درست رو بگیره:
                            // RTL ⇒ لبه‌ی راست منو به لبه‌ی راست چرخ‌دنده می‌چسبه (منو به چپ باز می‌شه)؛
                            // LTR ⇒ لبه‌ی چپ منو به لبه‌ی چپ چرخ‌دنده می‌چسبه (منو به راست باز می‌شه).
                            var isRTL = document.documentElement.dir === 'rtl';
                            var menuW = menu.offsetWidth;
                            menu.style.top = (r.bottom + window.scrollY + 4) + 'px';
                            menu.style.left = (isRTL ? (r.right + window.scrollX - menuW) : (r.left + window.scrollX)) + 'px';
                        } else {
                            menu.classList.remove('is-open');
                        }
                        b.classList.toggle('is-open', opening);
                        openBtn = opening ? b : null;
                        return;
                    }
                    if (m[3]) go(stylePage(m[3]), null, m[3]); else go(m[4] || SETTINGS_PAGE, m[2], null);
                });
                layer.appendChild(b); pencils.push([b, m[0], { show: show, hide: hide, boundEl: null }]);
            });
            // کلیک روی «تنظیمات/استایل» داخل منو (داخل پنل با پیام، بیرون پنل با لینک)
            menu.addEventListener('click', function (e) {
                var a = e.target.closest('a'); if (!a) return;
                e.preventDefault(); e.stopPropagation(); menu.classList.remove('is-open');
                if (openBtn) { openBtn.classList.remove('is-open'); openBtn = null; }
                go(a.getAttribute('data-pg'), a.getAttribute('data-f'), a.getAttribute('data-g'));
            });
            document.addEventListener('click', function () {
                menu.classList.remove('is-open');
                if (openBtn) { openBtn.classList.remove('is-open'); openBtn = null; }
            });
            function place() {
                var placed = [];
                pencils.forEach(function (pe) {
                    var el = document.querySelector(pe[1]), b = pe[0], state = pe[2];
                    if (!el || !el.getClientRects().length || getComputedStyle(el).visibility === 'hidden') { b.style.display = 'none'; return; }
                    var r = el.getBoundingClientRect();
                    if (r.width < 8 || r.height < 8) { b.style.display = 'none'; return; }
                    // مداد فقط با هاور روی همین فضا (کادر محدوده‌ی المان هدف) ظاهر می‌شود؛
                    // چون پوزیشنش هم به همین `el` وابسته‌ست، باینداینگ هاور را فقط یک‌بار
                    // روی هر المان واقعی می‌بندیم (المان‌های پویا ممکنه عوض بشن).
                    if (state.boundEl !== el) {
                        state.boundEl = el;
                        el.addEventListener('mouseenter', state.show);
                        el.addEventListener('mouseleave', state.hide);
                    }
                    // طبق درخواست کاربر: مداد داخلِ خودِ محدوده‌ی المان بشینه (نه
                    // بیرون از لبه‌اش)، چسبیده به سمت راستِ همون محدوده — با ۴px
                    // فاصله‌ی داخلی از هر دو لبه‌ی بالا/راست؛ برای المان‌های کوچیک‌تر
                    // از دکمه (۲۴px)، فاصله‌ی داخلی به صفر می‌رسه تا باز هم بیشترین
                    // همپوشانی با خودِ محدوده حفظ بشه.
                    var insetX = Math.max(0, Math.min(4, (r.width - 24) / 2));
                    var insetY = Math.max(0, Math.min(4, (r.height - 24) / 2));
                    var top = r.top + window.scrollY + insetY, left = r.right + window.scrollX - 24 - insetX;
                    // مدادهایی که روی هم می‌افتند (چند المان با گوشه‌ی مشترک) به اندازه‌ی ۲۶px پایین‌تر می‌روند
                    var moved = true, guard = 0;
                    while (moved && guard++ < 12) {
                        moved = false;
                        for (var i = 0; i < placed.length; i++) {
                            if (Math.abs(placed[i][0] - left) < 26 && Math.abs(placed[i][1] - top) < 26) { top += 26; moved = true; break; }
                        }
                    }
                    placed.push([left, top]);
                    b.style.display = ''; b.style.top = top + 'px'; b.style.left = left + 'px';
                });
            }
            place(); window.addEventListener('load', place); window.addEventListener('resize', place); setInterval(place, 700);
        })();
    </script>
@endif
