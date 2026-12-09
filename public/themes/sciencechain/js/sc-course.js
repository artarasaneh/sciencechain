/*
 * صفحه‌ی دوره‌ی قالب ساینس‌چین (vendor/academy/front/course): پخش جلسه‌ها در همان صفحه، بدون رفتن به صفحه‌ی جدا.
 * درخواست صاحب سایت ۲۰۲۶-۱۲-۰۹: «هر فایلی که کلیک می‌شود و قرار است پخش شود در همان صفحه‌ی اصلی دوره پخش شود».
 *
 * - هر جلسه‌ی باز (پیش‌نمایش، یا همه برای ثبت‌نام‌شده) یک <details data-sc-lesson> است. باز شدنش نشانی امضاشده‌ی فایل را
 *   همان لحظه از مسیر academy.learn هسته می‌گیرد (X-Requested-With ⇒ ویوی learn قالب فقط JSON می‌دهد؛ کنترلر هسته
 *   دسترسی را می‌سنجد). پس نشانی فایل در HTML صفحه نیست و کش صفحه‌ی مهمان هم آن را نگه نمی‌دارد.
 * - جای پخش هر ۱۵ ثانیه، با توقف و با بستن صفحه ذخیره می‌شود و از همان‌جا ادامه پیدا می‌کند (همان رفتار صفحه‌ی learn هسته).
 * - دانشجو با «تمام شد» جلسه را تمام‌شده علامت می‌زند (academy.lesson.complete) و جلسه‌ی بعد همین‌جا باز می‌شود.
 * - #lesson-{id} در آدرس (پیوند «دوره‌های من»، ریدایرکت آدرس learn قدیمی، پیوند درون صفحه) همان جلسه را باز می‌کند؛ پیوندهای
 *   data-sc-open («ادامه‌ی یادگیری»، «تماشای جلسه‌های رایگان») هم همین‌طور، با پخش.
 * - هم‌زمان فقط یک ویدیو پخش می‌شود (ویدیوی معرفی هم حساب است).
 * - چیدمان صفحه (از ۲۰۲۶-۱۲-۰۹ مثل roocket.ir): «توضیحات» بلند کوتاه می‌شود و «ادامه‌ی مطلب» می‌گیرد (بی‌JS کامل دیده
 *   می‌شود)، نوار بخش‌ها بخشِ دیده‌شده را پررنگ می‌کند، و باز شدن یک جلسه فصلِ آکاردئونی‌اش را هم باز می‌کند.
 */
(function () {
    'use strict';

    // ── «ادامه‌ی مطلب» توضیحات ──
    (function () {
        var body = document.querySelector('[data-sc-clamp]');
        var btn = document.querySelector('[data-sc-more]');
        if (!body || !btn) { return; }
        var limit = 460; // متن کوتاه‌تر از این کامل می‌ماند
        var label = btn.querySelector('span');
        function check() {
            if (btn.hidden && body.scrollHeight > limit) {
                body.classList.add('is-clamped');
                btn.hidden = false;
            }
        }
        btn.addEventListener('click', function () {
            var open = btn.getAttribute('aria-expanded') !== 'true';
            body.classList.toggle('is-clamped', !open);
            btn.setAttribute('aria-expanded', open ? 'true' : 'false');
            if (label) { label.textContent = open ? 'بستن توضیحات' : 'ادامه‌ی مطلب'; }
            var section = body.closest('section');
            if (!open && section && section.getBoundingClientRect().top < 0) { section.scrollIntoView({ block: 'start' }); }
        });
        check();
        window.addEventListener('load', check); // تصویرهای بی‌اندازه بعداً ارتفاع را بالا می‌برند
    })();

    // ── نوار بخش‌ها: بخشی که بالای صفحه است پررنگ می‌شود ──
    (function () {
        var nav = document.querySelector('[data-sc-nav]');
        if (!nav) { return; }
        var links = Array.prototype.slice.call(nav.querySelectorAll('a[href^="#"]'));
        var items = links.map(function (a) { return { link: a, target: document.getElementById(a.getAttribute('href').slice(1)) }; })
            .filter(function (it) { return it.target; });
        if (!items.length) { return; }
        var ticking = false;
        function update() {
            ticking = false;
            var edge = nav.getBoundingClientRect().bottom + 24;
            var active = items[0];
            items.forEach(function (it) { if (it.target.getBoundingClientRect().top <= edge) { active = it; } });
            items.forEach(function (it) {
                it.link.classList.toggle('is-active', it === active);
                if (it === active) { it.link.setAttribute('aria-current', 'true'); } else { it.link.removeAttribute('aria-current'); }
            });
        }
        window.addEventListener('scroll', function () {
            if (!ticking) { ticking = true; window.requestAnimationFrame(update); }
        }, { passive: true });
        update();
    })();

    var root = document.querySelector('[data-sc-lessons]');
    if (!root || !window.fetch) { return; }

    var tokenEl = document.querySelector('meta[name="csrf-token"]');
    var token = tokenEl ? tokenEl.content : '';
    var faDigits = '۰۱۲۳۴۵۶۷۸۹';

    function fa(n) { return String(n).replace(/\d/g, function (d) { return faDigits[d]; }); }

    function el(tag, cls, text) {
        var e = document.createElement(tag);
        if (cls) { e.className = cls; }
        if (text) { e.textContent = text; }
        return e;
    }

    function post(url, data, manual) {
        var body = new FormData();
        Object.keys(data).forEach(function (k) { body.append(k, data[k]); });
        var opts = { method: 'POST', body: body, credentials: 'same-origin',
            headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } };
        if (manual) { opts.redirect = 'manual'; } else { opts.keepalive = true; }
        return fetch(url, opts);
    }

    // فقط یک ویدیو در حال پخش (رخداد play حباب نمی‌زند؛ در فاز capture گرفته می‌شود)
    document.addEventListener('play', function (e) {
        if (!e.target || e.target.tagName !== 'VIDEO') { return; }
        document.querySelectorAll('.sc-cp video').forEach(function (v) {
            if (v !== e.target && !v.paused) { v.pause(); }
        });
    }, true);

    function watchPosition(video, saveUrl, start) {
        if (start > 5) {
            video.addEventListener('loadedmetadata', function () {
                if (start < video.duration - 5) { video.currentTime = start; }
            }, { once: true });
        }
        if (!saveUrl) { return; }
        var started = false; // تا پخش نشده، جای قبلی با صفر رونویسی نشود
        var last = -1;
        var timer = null;
        function save() {
            if (!started) { return; }
            var s = Math.floor(video.currentTime || 0);
            if (s === last) { return; }
            last = s;
            post(saveUrl, { seconds: String(s) }, false).catch(function () {});
        }
        video.addEventListener('play', function () {
            started = true;
            if (!timer) { timer = setInterval(save, 15000); }
        });
        video.addEventListener('pause', function () { clearInterval(timer); timer = null; save(); });
        window.addEventListener('pagehide', save);
    }

    function message(box, text, link) {
        box.className = 'sc-lesson-player is-message';
        box.textContent = '';
        box.appendChild(el('p', 'sc-lesson-msg', text));
        if (link) { box.appendChild(link); }
        box.hidden = false;
    }

    function renderMedia(details, data, autoplay) {
        var box = details.querySelector('.sc-lesson-player');
        if (!data.src) { box.hidden = true; box.textContent = ''; return; }
        if (!data.playable) {
            // مثل صفحه‌ی learn هسته: فایلی که مرورگر پخش نمی‌کند (یا جلسه‌ی «فایل») لینک دانلود می‌گیرد
            var dl = el('a', 'sc-btn sc-btn-outline sc-btn-sm', 'دانلود فایل جلسه');
            dl.href = data.src;
            dl.rel = 'nofollow';
            message(box, data.type === 'file' ? 'فایل این جلسه:' : 'این فایل در مرورگر پخش نمی‌شود؛ دانلودش کنید.', dl);
            return;
        }
        box.className = 'sc-lesson-player is-video';
        box.textContent = '';
        var video = document.createElement('video');
        video.controls = true;
        video.preload = 'metadata';
        video.setAttribute('playsinline', '');
        video.setAttribute('controlslist', 'nodownload');
        video.src = data.src;
        box.appendChild(video);
        box.hidden = false;
        watchPosition(video, data.saveUrl, data.position || 0);
        details.scVideo = video;
        if (autoplay) {
            var p = video.play();
            if (p && p.catch) { p.catch(function () {}); } // مرورگر پخش خودکار را رد کرد: دکمه‌ی پخش خود ویدیو
        }
    }

    function updateProgress() {
        var total = parseInt(root.getAttribute('data-total') || '0', 10);
        var bar = document.querySelector('[data-sc-progress-bar]');
        var label = document.querySelector('[data-sc-progress-label]');
        if (!total || !bar) { return; }
        // همان فرمول ProgressService هسته: intdiv(تمام‌شده × ۱۰۰، کل جلسه‌های منتشرشده)
        var percent = Math.floor(root.querySelectorAll('.sc-lesson.is-done').length * 100 / total);
        bar.style.width = percent + '%';
        if (bar.parentNode) { bar.parentNode.setAttribute('aria-valuenow', String(percent)); }
        if (label) { label.textContent = fa(percent) + '٪'; }
    }

    function markDone(li) {
        li.classList.add('is-done');
        if (li.querySelector('.sc-lesson-done')) { return; }
        var title = li.querySelector('.sc-lesson-title');
        var done = el('span', 'sc-lesson-done');
        done.title = 'تمام شده';
        done.innerHTML = '<i class="fa-solid fa-circle-check" aria-hidden="true"></i><span class="visually-hidden">تمام شده</span>';
        if (title) { title.insertAdjacentElement('afterend', done); }
    }

    function renderTools(details, data) {
        var tools = details.querySelector('.sc-lesson-tools');
        if (!tools) { return; }
        tools.textContent = '';
        if (data.completeUrl && !data.done) {
            var btn = el('button', 'sc-btn sc-btn-primary sc-btn-sm', data.next ? 'تمام شد، جلسه‌ی بعد' : 'تمام شد');
            btn.type = 'button';
            btn.addEventListener('click', function () {
                btn.disabled = true;
                post(data.completeUrl, {}, true).then(function (r) {
                    // کنترلر هسته بعد از ثبت به صفحه‌ی جلسه‌ی بعد ریدایرکت می‌کند؛ همان ریدایرکت یعنی ثبت شد
                    if (!(r.type === 'opaqueredirect' || r.ok)) { throw r; }
                    data.done = true;
                    markDone(details.closest('.sc-lesson'));
                    updateProgress();
                    renderTools(details, data);
                    if (data.next) { openLesson(data.next, true, true); }
                }).catch(function () {
                    btn.disabled = false;
                    tools.appendChild(el('span', 'sc-lesson-msg', 'ذخیره نشد؛ دوباره امتحان کنید.'));
                });
            });
            tools.appendChild(btn);
        } else if (data.done && data.completeUrl) {
            tools.appendChild(el('span', 'sc-lesson-donebadge', 'تمام شده'));
        }
        if (data.next && (data.done || !data.completeUrl)) {
            var next = el('a', 'sc-btn sc-btn-outline sc-btn-sm', 'جلسه‌ی بعد');
            next.href = '#lesson-' + data.next;
            next.setAttribute('data-sc-open', String(data.next));
            tools.appendChild(next);
        }
        tools.hidden = !tools.firstChild;
    }

    function load(details, autoplay) {
        var state = details.getAttribute('data-sc-state');
        if (state === 'ready') {
            if (autoplay && details.scVideo && details.scVideo.paused) { details.scVideo.play().catch(function () {}); }
            return;
        }
        if (state === 'loading') { return; }
        details.setAttribute('data-sc-state', 'loading');
        var box = details.querySelector('.sc-lesson-player');
        box.className = 'sc-lesson-player is-loading';
        box.innerHTML = '<span class="sc-lesson-spinner" aria-hidden="true"></span><span class="visually-hidden">در حال آماده‌سازی جلسه</span>';
        box.hidden = false;

        fetch(details.getAttribute('data-url'), {
            credentials: 'same-origin',
            redirect: 'manual', // ریدایرکت (مهمان ⇐ ورود، بی‌ثبت‌نام ⇐ صفحه‌ی دوره) یعنی دسترسی نیست
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
        }).then(function (r) {
            if (!r.ok) { throw r; }
            return r.text();
        }).then(function (text) {
            var data = JSON.parse(text);
            renderMedia(details, data, autoplay);
            renderTools(details, data);
            details.setAttribute('data-sc-state', 'ready');
        }).catch(function () {
            details.removeAttribute('data-sc-state');
            var guest = root.getAttribute('data-auth') !== '1';
            var login = null;
            if (guest && root.getAttribute('data-login-url')) {
                login = el('a', 'sc-btn sc-btn-outline sc-btn-sm', 'ورود');
                login.href = root.getAttribute('data-login-url');
            }
            message(box, guest ? 'برای دیدن این جلسه وارد حساب خود شوید.' : 'این جلسه باز نشد؛ صفحه را دوباره باز کنید.', login);
        });
    }

    function openLesson(id, autoplay, scroll) {
        var li = document.getElementById('lesson-' + id);
        if (!li) { return; }
        var chapter = li.closest('details.sc-chapter');
        if (chapter && !chapter.open) { chapter.open = true; } // پیش از اسکرول، تا ردیف جا داشته باشد
        var details = li.querySelector('details[data-sc-lesson]');
        if (scroll) { li.scrollIntoView({ behavior: 'smooth', block: 'start' }); }
        if (!details) { return; }
        if (details.open) { load(details, autoplay); return; }
        details.setAttribute('data-sc-autoplay', autoplay ? '1' : '0');
        details.open = true; // رخداد toggle ⇐ load
    }

    root.querySelectorAll('details[data-sc-lesson]').forEach(function (details) {
        details.addEventListener('toggle', function () {
            if (details.open) {
                var autoplay = details.getAttribute('data-sc-autoplay') !== '0';
                details.removeAttribute('data-sc-autoplay');
                load(details, autoplay);
                if (history.replaceState) { history.replaceState(null, '', '#lesson-' + details.getAttribute('data-sc-lesson')); }
            } else if (details.scVideo && !details.scVideo.paused) {
                details.scVideo.pause();
            }
        });
    });

    // بستن فصل، ویدیوی درحال پخشِ درونش را متوقف می‌کند (جلسه باز می‌ماند ولی دیده نمی‌شود)
    root.querySelectorAll('details.sc-chapter').forEach(function (chapter) {
        chapter.addEventListener('toggle', function () {
            if (chapter.open) { return; }
            chapter.querySelectorAll('video').forEach(function (v) { if (!v.paused) { v.pause(); } });
        });
    });

    document.addEventListener('click', function (e) {
        var link = e.target && e.target.closest ? e.target.closest('a[data-sc-open]') : null;
        if (!link) { return; }
        e.preventDefault();
        openLesson(link.getAttribute('data-sc-open'), true, true);
    });

    // #lesson-{id}: هنگام باز شدن صفحه، و اگر نشانی همین صفحه با #lesson دیگری باز شد (بدون بارگذاری دوباره)
    function fromHash(scroll) {
        var hash = /^#lesson-(\d+)$/.exec(window.location.hash);
        if (hash) { openLesson(hash[1], false, scroll); }
    }
    window.addEventListener('hashchange', function () { fromHash(false); });
    fromHash(true);
})();
