{{-- «عمومی ‹ بارگذاری صفحه» — طبق قانون ۴.۱۰ RULES.md از layouts/app.blade.php جدا شده (عیناً همون متن، همون جای include). نقشه‌ی کامل فایل‌های این بخش: بالای resources/views/admin/themes/bootstrap-customizer/page-loading.blade.php شرط @if(PageLoading::enabled()) در خود layout است: PhpEngine خروجی هر view را ltrim می‌کند، پس partial باید با خودِ <div> شروع شود تا HTML بایت‌به‌بایت یکسان بماند. --}}<div id="bscPageLoading" class="bsc-pl bsc-pl-{{ \App\Support\PageLoading::effect() }}">
        <div class="bsc-pl-loader">
            {{-- ⚠️ Honest Gap (RULES.md ۴.۵، audit «بارگذاری صفحه» —
                 ۲۰۲۶-۱۰-۰۶): نوع «کل دلخواه» (`custom`) هیچ فیلد محتوایی
                 در UI نداره (پنل customizer فقط «افکت»/«نوع»/«تصویر» رو
                 می‌سازه) — پس عمداً هیچی رندر نمی‌شه، نه یک placeholder
                 جعلی. با این نوع انتخاب‌شده، overlay فقط با پس‌زمینه/افکت
                 خودش (از GSE «پس‌زمینه») دیده می‌شه، بدون آیکون/متن داخلش. --}}
            @if(\App\Support\PageLoading::type() === 'image' && \App\Support\PageLoading::image() !== '')<img src="{{ \App\Support\PageLoading::image() }}" alt="">
            @elseif(\App\Support\PageLoading::type() === 'percentage')<span class="bsc-pl-pct">0%</span>
            @elseif(\App\Support\PageLoading::type() === 'image')<span class="bsc-pl-spin"></span>@endif
        </div>
    </div>
    <script>
    (function () {
        var el = document.getElementById('bscPageLoading'); if (!el) return;
        if (window.self !== window.top) { el.classList.add('is-gone'); return; } // داخل آیفریم پیش‌نمایش پنل: فقط با پیش‌نمایش صریح
        var pct = el.querySelector('.bsc-pl-pct'), n = 0, t;
        if (pct) t = setInterval(function () { n = Math.min(90, n + 7); pct.textContent = n + '%'; }, 120);
        function done() { clearInterval(t); if (pct) pct.textContent = '100%'; setTimeout(function () { el.classList.add('is-done'); setTimeout(function () { el.classList.add('is-gone'); }, 900); }, 150); }
        if (document.readyState === 'complete') done(); else window.addEventListener('load', done);
        setTimeout(done, 8000);
    })();
    </script>
