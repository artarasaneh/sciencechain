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
        .bs-edit-pencil { position: absolute; width: 24px; height: 24px; border-radius: 50%; border: 0; background: #1967d2; color: #fff; font-size: 11px; display: inline-flex; align-items: center; justify-content: center; opacity: .55; cursor: pointer; box-shadow: 0 1px 4px rgba(0,0,0,.3); transition: opacity .15s; padding: 0; }
        .bs-edit-pencil:hover, .bs-edit-pencil.is-open { opacity: 1; }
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
            MAP.forEach(function (m) {
                var b = document.createElement('button'); b.type = 'button'; b.className = 'bs-edit-pencil';
                b.title = 'ویرایش «' + m[1] + '» در سفارشی‌سازی قالب'; b.innerHTML = '<i class="fa-solid fa-pencil"></i>'; b.style.display = 'none';
                b.addEventListener('click', function (e) {
                    e.preventDefault(); e.stopPropagation();
                    if (m[2] && m[3]) {
                        menu.innerHTML = '<a href="' + url(m[4] || SETTINGS_PAGE, m[2], null) + '" data-pg="' + (m[4] || SETTINGS_PAGE) + '" data-f="' + m[2] + '">تنظیمات</a><a href="' + url(stylePage(m[3]), null, m[3]) + '" data-pg="' + stylePage(m[3]) + '" data-g="' + m[3] + '">استایل</a>';
                        var r = b.getBoundingClientRect();
                        menu.style.top = (r.bottom + window.scrollY + 4) + 'px'; menu.style.left = (r.left + window.scrollX) + 'px';
                        menu.classList.toggle('is-open'); return;
                    }
                    if (m[3]) go(stylePage(m[3]), null, m[3]); else go(m[4] || SETTINGS_PAGE, m[2], null);
                });
                layer.appendChild(b); pencils.push([b, m[0]]);
            });
            // کلیک روی «تنظیمات/استایل» داخل منو (داخل پنل با پیام، بیرون پنل با لینک)
            menu.addEventListener('click', function (e) {
                var a = e.target.closest('a'); if (!a) return;
                e.preventDefault(); e.stopPropagation(); menu.classList.remove('is-open');
                go(a.getAttribute('data-pg'), a.getAttribute('data-f'), a.getAttribute('data-g'));
            });
            document.addEventListener('click', function () { menu.classList.remove('is-open'); });
            function place() {
                var placed = [];
                pencils.forEach(function (pe) {
                    var el = document.querySelector(pe[1]), b = pe[0];
                    if (!el || !el.getClientRects().length || getComputedStyle(el).visibility === 'hidden') { b.style.display = 'none'; return; }
                    var r = el.getBoundingClientRect();
                    if (r.width < 8 || r.height < 8) { b.style.display = 'none'; return; }
                    var top = r.top + window.scrollY - 6, left = r.left + window.scrollX - 6;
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
