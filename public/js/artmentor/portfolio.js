/* ═══ runtime ویجت «نمونه کار» آرت‌منتور (portfolio) ═══
   رندرر PHP: modules/ArtMentor/Resources/views/widgets/portfolio.blade.php (کلاس‌های pb-portfolio__*).
   مصرف‌کننده‌ها: سایت (از partials/_runtime_scripts.blade.php، با pbOnScope) و کانواس ویرایشگر
   (index.blade.php؛ pagebuilder.js بعد از هر پیش‌نمایش window.pbPortfolioInit(root) را صدا می‌زند).

   ۲۰۲۶-۱۲-۰۸ از صفر نوشته شد (نسخه‌ی قبلی منطق هندلر Portfolio المنتور پرو را منتقل کرده بود).
   - فیلتر: هر آیتم در data-terms شناسه‌ی ترم‌هایش را دارد. در حالت «نسبت آیتم» جابه‌جایی با FLIP
     و Web Animations API متحرک می‌شود: آیتم‌های مانده از جای قبلی به جای تازه سُر می‌خورند، آیتم‌های
     تازه از ۲۰٪ اندازه و شفاف بزرگ می‌شوند، و از آیتم‌های بیرون‌رونده یک کپی بی‌اثر در همان جا
     کوچک و محو می‌شود (۴۵۰ms، ease-in-out). prefers-reduced-motion ⇒ بی‌انیمیشن.
   - مَیسونری (وقتی ستون‌های دستگاه فعلی ≥ ۲): آیتم‌ها absolute می‌شوند؛ ستون هر آیتم = ترتیبش در
     گرید (اندیس ٪ ستون‌ها)، عرض و جای ستون‌ها از خودِ گرید (grid-template-columns و column-gap
     محاسبه‌شده) خوانده می‌شود، پس breakpointهای CSS همان‌طور که هستند فرمان می‌دهند. با بارگذاری
     تصویر و تغییر عرض (ResizeObserver) دوباره چیده می‌شود. فیلتر در این حالت بی‌انیمیشن است. */
(function () {
  'use strict';
  if (window.pbPortfolioInit) return;

  var DURATION = 450;
  var EASING = 'ease-in-out';
  var ALL = '__all';

  function toArray(list) {
    return Array.prototype.slice.call(list);
  }
  function num(v) {
    var n = parseFloat(v);
    return isNaN(n) ? 0 : n;
  }
  function reducedMotion() {
    return !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
  }
  function canAnimate(el) {
    return typeof el.animate === 'function';
  }

  /** @param {HTMLElement} root  عنصر [data-pb-portfolio] */
  function Portfolio(root) {
    this.root = root;
    this.grid = root.querySelector('.pb-portfolio__grid');
    this.items = toArray(this.grid.querySelectorAll('.pb-portfolio__item'));
    this.buttons = toArray(root.querySelectorAll('.pb-portfolio__filter'));
    this.masonry = root.getAttribute('data-masonry') === '1';
    this.filter = ALL;
    this.running = [];   // انیمیشن‌های در جریان (برای قطع با کلیک بعدی)
    this.leaving = [];   // کپی‌های در حال محو آیتم‌های بیرون‌رونده
    this.holdTimer = 0;
    this.frame = 0;
    this.lastWidth = -1;
    this.bind();
    this.layout();
  }

  Portfolio.prototype.bind = function () {
    var self = this;
    this.buttons.forEach(function (btn) {
      btn.addEventListener('click', function () { self.select(btn.getAttribute('data-filter')); });
      btn.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' || e.key === ' ') {
          e.preventDefault();
          self.select(btn.getAttribute('data-filter'));
        }
      });
    });
    if (!this.masonry) return;
    this.items.forEach(function (item) {
      var img = item.querySelector('img');
      if (img && !img.complete) img.addEventListener('load', function () { self.schedule(); });
    });
    if (window.ResizeObserver) {
      this.observer = new ResizeObserver(function () {
        if (!self.root.isConnected) { self.observer.disconnect(); return; }
        if (self.grid.clientWidth !== self.lastWidth) self.schedule();
      });
      this.observer.observe(this.grid);
    }
  };

  /** آیا آیتم با فیلتر فعلی جور است؟ */
  Portfolio.prototype.matches = function (item, filter) {
    if (filter === ALL) return true;
    var terms = (item.getAttribute('data-terms') || '').split(' ');
    return terms.indexOf(String(filter)) !== -1;
  };
  Portfolio.prototype.isShown = function (item) {
    return !item.classList.contains('is-hidden');
  };

  Portfolio.prototype.select = function (filter) {
    filter = filter === null ? ALL : String(filter);
    this.buttons.forEach(function (btn) {
      var on = btn.getAttribute('data-filter') === filter;
      btn.classList.toggle('is-active', on);
      btn.setAttribute('aria-pressed', on ? 'true' : 'false');
    });
    if (filter === this.filter) return;
    this.filter = filter;

    var self = this;
    var animate = !this.masonryActive() && !reducedMotion() && canAnimate(this.grid);
    var before = {};

    if (animate) {
      // وضعیت دیداری فعلی (حتی وسط یک انیمیشن قبلی) قبل از قطع آن
      this.items.forEach(function (item, i) {
        if (!self.isShown(item)) return;
        var cs = getComputedStyle(item);
        before[i] = { transform: cs.transform, opacity: cs.opacity };
      });
    }
    this.stop();

    var gridBox = this.grid.getBoundingClientRect();
    if (animate) {
      this.items.forEach(function (item, i) {
        if (before[i]) before[i].rect = item.getBoundingClientRect();
      });
    }

    var staying = [], entering = [], exiting = [];
    this.items.forEach(function (item, i) {
      var was = self.isShown(item);
      var will = self.matches(item, filter);
      if (was && will) staying.push(i);
      else if (!was && will) entering.push(i);
      else if (was && !will) exiting.push(i);
      item.classList.toggle('is-hidden', !will);
    });

    if (!animate) {
      this.layout();
      return;
    }

    // ارتفاع گرید تا پایان انیمیشن کم نمی‌شود تا کپی‌های بیرون‌رونده روی محتوای زیر نیفتند
    this.grid.style.minHeight = gridBox.height + 'px';
    var timing = { duration: DURATION, easing: EASING };

    staying.forEach(function (i) {
      var item = self.items[i], b = before[i];
      var now = item.getBoundingClientRect();
      var dx = b.rect.left - now.left, dy = b.rect.top - now.top;
      var from = 'translate(' + dx + 'px,' + dy + 'px)' + (b.transform && b.transform !== 'none' ? ' ' + b.transform : '');
      if (!dx && !dy && from.indexOf('matrix') === -1 && num(b.opacity) >= 1) return;
      self.running.push(item.animate([
        { transform: from, opacity: b.opacity },
        { transform: 'none', opacity: 1 }
      ], timing));
    });

    entering.forEach(function (i) {
      self.running.push(self.items[i].animate([
        { transform: 'scale(0.2)', opacity: 0 },
        { transform: 'none', opacity: 1 }
      ], timing));
    });

    exiting.forEach(function (i) {
      var item = self.items[i], b = before[i];
      var ghost = item.cloneNode(true);
      ghost.classList.remove('is-hidden');
      ghost.setAttribute('aria-hidden', 'true');
      ghost.setAttribute('inert', '');
      ghost.style.cssText = 'position:absolute;margin:0;pointer-events:none;'
        + 'left:' + (b.rect.left - gridBox.left) + 'px;top:' + (b.rect.top - gridBox.top) + 'px;'
        + 'width:' + b.rect.width + 'px;height:' + b.rect.height + 'px';
      // اول گرید ⇒ زیر آیتم‌های مانده رنگ می‌خورد
      self.grid.insertBefore(ghost, self.grid.firstChild);
      self.leaving.push(ghost);
      var start = b.transform && b.transform !== 'none' ? b.transform : 'none';
      var anim = ghost.animate([
        { transform: start, opacity: b.opacity },
        { transform: 'scale(0.2)', opacity: 0 }
      ], { duration: DURATION, easing: EASING, fill: 'forwards' });
      anim.onfinish = function () { ghost.remove(); };
      self.running.push(anim);
    });

    this.holdTimer = setTimeout(function () {
      self.grid.style.minHeight = '';
      self.leaving.forEach(function (g) { g.remove(); });
      self.leaving = [];
      self.running = [];
    }, DURATION);
  };

  /** انیمیشن نیمه‌کاره را قطع کن تا کلیک بعدی از وضعیت فعلی شروع شود. */
  Portfolio.prototype.stop = function () {
    clearTimeout(this.holdTimer);
    this.running.forEach(function (a) { try { a.cancel(); } catch (e) { /* قبلاً تمام شده */ } });
    this.running = [];
    this.leaving.forEach(function (g) { g.remove(); });
    this.leaving = [];
    this.grid.style.minHeight = '';
  };

  /** تعداد و عرض ستون‌های فعلی، از خودِ گرید (همان breakpointهای CSS). */
  Portfolio.prototype.tracks = function () {
    var value = getComputedStyle(this.grid).gridTemplateColumns || '';
    if (value === 'none') return [];
    return value.trim().split(/\s+/).map(num).filter(function (w) { return w > 0; });
  };
  Portfolio.prototype.masonryActive = function () {
    return this.masonry && this.tracks().length >= 2;
  };

  Portfolio.prototype.schedule = function () {
    var self = this;
    cancelAnimationFrame(this.frame);
    this.frame = requestAnimationFrame(function () { self.layout(); });
  };

  /** چیدمان مَیسونری (یا برگرداندن جریان عادی گرید وقتی لازم نیست). */
  Portfolio.prototype.layout = function () {
    if (!this.root.isConnected) return;
    var grid = this.grid;
    var tracks = this.masonry ? this.tracks() : [];
    this.lastWidth = grid.clientWidth;

    if (tracks.length < 2) {
      if (grid.classList.contains('is-masonry')) {
        grid.classList.remove('is-masonry');
        grid.style.height = '';
        this.items.forEach(function (item) {
          item.style.left = item.style.right = item.style.top = item.style.width = '';
        });
      }
      return;
    }

    var cs = getComputedStyle(grid);
    var colGap = num(cs.columnGap), rowGap = num(cs.rowGap);
    var side = cs.direction === 'rtl' ? 'right' : 'left';
    var other = side === 'right' ? 'left' : 'right';
    var offsets = [], x = 0;
    tracks.forEach(function (w) { offsets.push(x); x += w + colGap; });

    grid.classList.add('is-masonry');
    var shown = this.items.filter(this.isShown);
    // گذر اول: عرض و ستون (یک reflow)، گذر دوم: خواندن ارتفاع‌ها، گذر سوم: نوشتن top
    shown.forEach(function (item, i) {
      var col = i % tracks.length;
      item.style.width = tracks[col] + 'px';
      item.style[side] = offsets[col] + 'px';
      item.style[other] = '';
    });
    var heights = shown.map(function (item) { return item.getBoundingClientRect().height; });
    var columns = tracks.map(function () { return 0; });
    shown.forEach(function (item, i) {
      var col = i % tracks.length;
      item.style.top = columns[col] + 'px';
      columns[col] += heights[i] + rowGap;
    });
    var tallest = Math.max.apply(null, columns);
    grid.style.height = (shown.length ? Math.max(0, tallest - rowGap) : 0) + 'px';
  };

  function init(root) {
    if (!root || root.__pbPortfolio || !root.querySelector('.pb-portfolio__grid')) return;
    root.__pbPortfolio = new Portfolio(root);
    if (!window.ResizeObserver && root.__pbPortfolio.masonry) fallback.push(root.__pbPortfolio);
  }

  // مرورگر بدون ResizeObserver: چیدمان مَیسونری با resize پنجره
  var fallback = [];
  window.addEventListener('resize', function () {
    fallback = fallback.filter(function (p) { return p.root.isConnected; });
    fallback.forEach(function (p) { p.schedule(); });
  });

  /** کانواس ویرایشگر (یا هر محتوای دیرآمده): همه‌ی نمونه‌کارهای داخل root را راه بینداز. */
  window.pbPortfolioInit = function (root) {
    root = root || document;
    if (root.matches && root.matches('[data-pb-portfolio]')) init(root);
    toArray(root.querySelectorAll('[data-pb-portfolio]')).forEach(init);
  };

  if (window.pbOnScope) {
    window.pbOnScope(function (scan) { toArray(scan('[data-pb-portfolio]')).forEach(init); });
  } else if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () { window.pbPortfolioInit(document); });
  } else {
    window.pbPortfolioInit(document);
  }
})();
