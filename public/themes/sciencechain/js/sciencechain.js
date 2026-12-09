/*
 * قالب ساینس‌چین — نقطه‌های اسلایدرهای صفحه‌ی اول ([data-sc-carousel]).
 * اسلایدر خودش CSS خالص است (scroll-snap)؛ این فایل فقط نقطه‌ها را می‌سازد و با اسکرول هم‌گام می‌کند.
 * در RTL، scrollLeft از ۰ به منفی می‌رود (Chrome/Firefox/Safari امروزی)، پس با قدرمطلق کار می‌کنیم.
 * بدون JS اسلایدر همچنان با لمس/اسکرول افقی کار می‌کند و فقط نقطه‌ها نیستند.
 */
(function () {
    'use strict';

    function setup(root) {
        var track = root.querySelector('.sc-carousel-track');
        var dots = root.querySelector('.sc-carousel-dots');
        if (!track || !dots) return;

        var rtl = getComputedStyle(track).direction === 'rtl';
        var pages = 0;

        function pageCount() {
            var w = track.clientWidth;
            if (!w) return 0;
            return Math.max(1, Math.ceil(track.scrollWidth / w - 0.1)); // ۵ کارت با ۴ در هر نما = ۲ صفحه
        }

        function current() {
            var max = track.scrollWidth - track.clientWidth;
            if (max <= 0) return 0;
            var pos = Math.abs(track.scrollLeft);
            return Math.min(pages - 1, Math.round((pos / max) * (pages - 1)));
        }

        function mark() {
            var i = current();
            Array.prototype.forEach.call(dots.children, function (b, n) {
                b.setAttribute('aria-current', n === i ? 'true' : 'false');
            });
        }

        function build() {
            var n = pageCount();
            if (n === pages) { mark(); return; }
            pages = n;
            dots.innerHTML = '';
            if (n < 2) return;
            for (var i = 0; i < n; i++) {
                var b = document.createElement('button');
                b.type = 'button';
                b.tabIndex = -1; // کاربر صفحه‌کلید با Tab روی خود کارت‌ها جلو می‌رود
                b.setAttribute('aria-label', 'صفحه ' + (i + 1));
                b.addEventListener('click', (function (page) {
                    return function () {
                        var max = track.scrollWidth - track.clientWidth;
                        var target = pages > 1 ? (max * page) / (pages - 1) : 0;
                        track.scrollTo({ left: rtl ? -target : target, behavior: 'smooth' });
                    };
                })(i));
                dots.appendChild(b);
            }
            mark();
        }

        var ticking = false;
        track.addEventListener('scroll', function () {
            if (ticking) return;
            ticking = true;
            requestAnimationFrame(function () { ticking = false; mark(); });
        }, { passive: true });

        if ('ResizeObserver' in window) {
            new ResizeObserver(build).observe(track);
        } else {
            window.addEventListener('resize', build);
        }
        build();
    }

    function init() {
        Array.prototype.forEach.call(document.querySelectorAll('[data-sc-carousel]'), setup);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
