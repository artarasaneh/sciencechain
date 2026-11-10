/* ═══ runtime آرت‌منتور — هسته (pbOnScope/pbInitScope، انیمیشن ورود، ذرات، ...) ═══
   منبع: همین فایل (استاتیک، با ?v=filemtime در کش مرورگر). قبلاً inline در _runtime_scripts.blade.php بود و در HTML هر صفحه تکرار می‌شد
   (۲۰۲۶-۱۱-۱۰، کاهش حجم HTML). مقادیر پویا (routeها، شناسه‌ی برگه، CSRF، آدرس ذرات) inline در window.PB_* می‌مانند. */
window.pbLoadParticles = window.pbLoadParticles || function (cb) {
  if (window.pbParticlesLoad) { cb(); return; }
  window.addEventListener('bsParticlesReady', cb, { once: true });
  if (!document.getElementById('bsParticlesLib')) {
    var s = document.createElement('script'); s.type = 'module'; s.id = 'bsParticlesLib';
    s.src = window.PB_PARTICLES_URL;
    document.head.appendChild(s);
  }
};
// ── «سرعت و عملکرد ‹ عناصر سازنده صفحه بدون سئو» (۲۰۲۶-۱۰-۰۶) ──────────
// هر اسکن اولیه‌ی این runtime (پیدا کردن ویجت‌ها/کانتینرها و بستن
// listener/تایمر/موقعیت اولیه) با pbOnScope ثبت می‌شه: یک‌بار همین الان
// روی کل سند، و دوباره با pbInitScope(root) فقط روی فرزندان یک کانتینرِ
// «رندر با تأخیر» که بعداً از <template> ساخته می‌شن — بدون اجرای دوباره
// روی ویجت‌هایی که قبلاً راه‌اندازی شدن (listener/تایمر تکراری).
window.pbScopeInits = window.pbScopeInits || [];
window.pbOnScope = function (init) {
  window.pbScopeInits.push(init);
  init(function (sel) { return document.querySelectorAll(sel); });
};
window.pbInitScope = function (root) {
  // کانتینرِ تأخیریِ تودرتو که زودتر از والدش ساخته و راه‌اندازی شده
  // (data-pb-scoped خودش) از اسکن والد کنار گذاشته می‌شه ⇒ هیچ‌وقت دوبار.
  root.setAttribute('data-pb-scoped', '');
  var scan = function (sel) {
    var list = Array.prototype.filter.call(root.querySelectorAll(sel), function (el) {
      return el.closest('[data-pb-scoped]') === root;
    });
    if (root.matches && root.matches(sel)) list.unshift(root);
    return list;
  };
  window.pbScopeInits.forEach(function (init) { init(scan); });
};
// IntersectionObserver for entrance animations
// 🐛 ۲۰۲۶-۱۱-۰۸ — المان بلندتر از ۵ برابر صفحه (مثلاً ستون متن بلند روی موبایل) هیچ‌وقت به ۲۰٪ دیده‌شدن
// نمی‌رسید ⇒ انیمیشن هرگز اجرا نمی‌شد و با «ظهور نرم» (پیش‌فرض پنهان) کل محتوا نامرئی می‌ماند.
// حالا: ۲۰٪ خودِ المان یا ۲۰٪ ارتفاع صفحه، هر کدام زودتر.
pbOnScope(function (scan) { scan('[data-entrance]').forEach(el => {
  const obs = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (entry.isIntersecting && (entry.intersectionRatio >= 0.2 || entry.intersectionRect.height >= window.innerHeight * 0.2)) {
        const anim = el.dataset.entrance;
        const duration = el.dataset.entranceDuration || 1000;
        const delay = el.dataset.entranceDelay || 0;
        el.style.animationDuration = duration + 'ms';
        el.style.animationDelay = delay + 'ms';
        el.classList.add('pb-anim-' + anim);
        obs.disconnect();
      }
    });
  }, { threshold: [0, 0.02, 0.05, 0.1, 0.2] });
  obs.observe(el);
}); });
// Block reveal
pbOnScope(function (scan) { scan('[data-reveal]').forEach(el => {
  const obs = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        el.classList.add('pb-reveal-active');
        obs.disconnect();
      }
    });
  }, { threshold: 0.2 });
  obs.observe(el);
}); });
// Particles
pbOnScope(function (scan) { const pEls = scan('[data-particles]'); if (!pEls.length) return; window.pbLoadParticles(function () { pEls.forEach(el => {
  const cfg = JSON.parse(el.dataset.particles);
  window.pbParticlesLoad(el.id, {
    particles: {
      number:  { value: cfg.density },
      color:   { value: cfg.color },
      move:    { speed: cfg.speed },
      opacity: { value: cfg.opacity ?? 1 },
      shape:   { type: cfg.shape || 'circle' },
      size:    { value: { min: cfg.sizeMin ?? 2, max: cfg.sizeMax ?? 5 } }
    },
    background: { color: 'transparent' }
  });
}); }); });
// Scroll parallax (lightweight)
pbOnScope(function (scan) {
const parallaxEls = scan('[data-parallax]');
if (parallaxEls.length) {
  window.addEventListener('scroll', () => {
    requestAnimationFrame(() => {
      parallaxEls.forEach(el => {
        const cfg = JSON.parse(el.dataset.parallax);
        const rect = el.getBoundingClientRect();
        const progress = 1 - (rect.top / window.innerHeight);
        const offset = (progress - 0.5) * cfg.speed * 50;
        el.style.transform = cfg.direction === 'horizontal'
          ? `translateX(${offset}px)` : `translateY(${offset}px)`;
      });
    });
  });
}
});
