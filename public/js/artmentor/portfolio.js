/* ═══ runtime ویجت «نمونه کار» آرت‌منتور (portfolio) — بازسازی رفتار ویجت Portfolio المنتور پرو ═══
   رندرر PHP: modules/ArtMentor/Resources/views/widgets/portfolio.blade.php (همان کلاس‌های elementor-portfolio*).
   مصرف‌کننده‌ها: سایت (از partials/_runtime_scripts.blade.php، با pbOnScope) و کانواس ویرایشگر
   (index.blade.php؛ pagebuilder.js بعد از هر پیش‌نمایش window.pbPortfolioInit(root) را صدا می‌زند).

   رفتارهایی که عیناً از هندلرهای Posts/Portfolio المنتور منتقل شده‌اند:
   - fitImages: در حالت «نسبت آیتم»، اگر نسبت تصویر از نسبت قاب کمتر باشد، کلاس elementor-fit-height
     می‌گیرد تا تصویر قاب را از ارتفاع پر کند.
   - فیلتر: آیتم‌های بیرون‌رونده scale3d(0.2,0.2,1) + محو، آیتم‌های مانده در ۴۵۰ms با translate3d به
     خانه‌ی تازه سُر می‌خورند (تکنیک FLIP خودِ المنتور)، بعد آیتم‌های بیرون‌رونده display:none می‌شوند.
   - آیتم‌های «شبح» (elementor-portfolio-ghost-item) خانه‌های خالی ردیف آخر را پر می‌کنند.
   - Masonry: همان الگوریتم elementorModules.utils.Masonry (کشیدن هر آیتم به بالا با margin-top منفی).
   تنها تفاوت آگاهانه: تعداد ستون و فاصله‌ی ردیف از CSS محاسبه‌شده‌ی گرید خوانده می‌شود (نه از تنظیمات
   دستگاه) — نتیجه یکی است و با breakpointهای خودِ آرت‌منتور هم‌خوان می‌ماند. */
(function () {
  'use strict';
  if (window.pbPortfolioInit) return;

  var TRANSITION = 450; // getDefaultSettings().transitionDuration در هندلر Portfolio المنتور
  var ACTIVE = 'elementor-active';
  var GHOST = 'elementor-portfolio-ghost-item';
  var instances = [];

  function isRtl(el) {
    return getComputedStyle(el).direction === 'rtl';
  }
  // معادل سلکتور ':visible' جی‌کوئری که هندلر المنتور استفاده می‌کند
  function visible(el) {
    return !!(el.offsetWidth || el.offsetHeight || el.getClientRects().length);
  }
  function px(v) {
    var n = parseFloat(v);
    return isNaN(n) ? 0 : n;
  }

  function Portfolio(root) {
    this.root = root;
    this.container = root.querySelector('.elementor-portfolio');
    this.posts = Array.prototype.slice.call(this.container.querySelectorAll('.elementor-post'));
    this.buttons = Array.prototype.slice.call(root.querySelectorAll('.elementor-portfolio__filter'));
    this.masonry = root.getAttribute('data-masonry') === '1';
    this.hasRatio = !this.masonry && root.getAttribute('data-ratio') !== null && root.getAttribute('data-ratio') !== '';
    this.colsCount = 1;
    this.init();
  }

  Portfolio.prototype.init = function () {
    var self = this;
    this.buttons.forEach(function (b) {
      b.addEventListener('click', function () { self.setFilter(b.getAttribute('data-filter')); });
      b.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); self.setFilter(b.getAttribute('data-filter')); }
      });
    });
    this.posts.forEach(function (p) {
      var img = p.querySelector('.elementor-post__thumbnail img');
      if (img && !img.complete) img.addEventListener('load', function () { self.fitImage(p); self.scheduleMasonry(); });
    });
    this.fitImages();
    this.setColsCount();
    this.filterItems('__all');
    this.arrangeGrid();
    this.runMasonry();
  };

  // ── posts handler: fitImages / fitImage ──
  Portfolio.prototype.fitImages = function () {
    this.container.classList.toggle('elementor-has-item-ratio', this.hasRatio);
    if (!this.hasRatio) return;
    var self = this;
    this.posts.forEach(function (p) { self.fitImage(p); });
  };
  Portfolio.prototype.fitImage = function (post) {
    if (!this.hasRatio) return;
    var thumb = post.querySelector('.elementor-post__thumbnail');
    var img = thumb && thumb.querySelector('img');
    if (!img || !img.naturalWidth || !thumb.offsetWidth) return;
    var parentRatio = thumb.offsetHeight / thumb.offsetWidth;
    var imageRatio = img.naturalHeight / img.naturalWidth;
    thumb.classList.toggle('elementor-fit-height', imageRatio < parentRatio);
  };

  Portfolio.prototype.setColsCount = function () {
    var cols = getComputedStyle(this.container).gridTemplateColumns;
    var n = cols && cols !== 'none' ? cols.trim().split(/\s+/).length : 1;
    this.colsCount = Math.max(1, n);
  };
  Portfolio.prototype.rowGap = function () {
    return px(getComputedStyle(this.container).rowGap);
  };
  Portfolio.prototype.columnGap = function () {
    return px(getComputedStyle(this.container).columnGap);
  };

  // ── portfolio handler: getOffset ──
  Portfolio.prototype.getOffset = function (index, itemWidth, itemHeight) {
    var cols = this.colsCount;
    return {
      start: (itemWidth + this.columnGap()) * (index % cols),
      top: (itemHeight + this.rowGap()) * Math.floor(index / cols)
    };
  };

  Portfolio.prototype.filterItems = function (term) {
    if (term === '__all') {
      this.posts.forEach(function (p) { p.classList.add(ACTIVE); });
      return;
    }
    var cls = 'elementor-filter-' + term;
    this.posts.forEach(function (p) { p.classList.toggle(ACTIVE, p.classList.contains(cls)); });
  };

  Portfolio.prototype.shownPosts = function () {
    return this.posts.filter(visible);
  };

  Portfolio.prototype.removeExtraGhostItems = function () {
    var shown = this.shownPosts().length;
    var empty = (this.colsCount - (shown % this.colsCount)) % this.colsCount;
    var ghosts = this.container.querySelectorAll('.' + GHOST);
    for (var i = empty; i < ghosts.length; i++) ghosts[i].remove();
  };
  Portfolio.prototype.handleEmptyColumns = function () {
    this.removeExtraGhostItems();
    var shown = this.shownPosts().length;
    var ghosts = this.container.querySelectorAll('.' + GHOST).length;
    var empty = (this.colsCount - ((shown + ghosts) % this.colsCount)) % this.colsCount;
    for (var i = 0; i < empty; i++) {
      var g = document.createElement('div');
      g.className = 'elementor-portfolio-item ' + GHOST;
      this.container.appendChild(g);
    }
  };

  Portfolio.prototype.showItems = function (items) {
    items.forEach(function (p) { p.style.display = ''; });
    setTimeout(function () { items.forEach(function (p) { p.style.opacity = 1; }); });
  };
  Portfolio.prototype.hideItems = function (items) {
    items.forEach(function (p) { p.style.display = 'none'; });
  };

  // ── portfolio handler: arrangeGrid (انیمیشن فیلتر) ──
  Portfolio.prototype.arrangeGrid = function () {
    var self = this;
    var all = this.posts;
    var active = all.filter(function (p) { return p.classList.contains(ACTIVE); });
    var inactive = all.filter(function (p) { return !p.classList.contains(ACTIVE); });
    var shown = all.filter(visible);
    var activeOrShown = all.filter(function (p) { return active.indexOf(p) > -1 || shown.indexOf(p) > -1; });
    var activeShown = active.filter(function (p) { return shown.indexOf(p) > -1; });
    var activeHidden = active.filter(function (p) { return shown.indexOf(p) === -1; });
    var inactiveShown = inactive.filter(function (p) { return shown.indexOf(p) > -1; });
    var itemWidth = shown.length ? shown[0].offsetWidth : 0;
    var itemHeight = shown.length ? shown[0].offsetHeight : 0;
    var rtl = isRtl(this.container);

    all.forEach(function (p) { p.style.transitionDuration = TRANSITION + 'ms'; });
    this.showItems(activeHidden);
    this.handleEmptyColumns();

    if (this.masonry) {
      this.hideItems(inactiveShown);
      this.showItems(activeHidden);
      this.handleEmptyColumns();
      this.runMasonry();
      return;
    }

    inactiveShown.forEach(function (p) {
      p.style.opacity = 0;
      p.style.transform = 'scale3d(0.2, 0.2, 1)';
    });

    activeShown.forEach(function (p) {
      var current = self.getOffset(activeOrShown.indexOf(p), itemWidth, itemHeight);
      var required = self.getOffset(shown.indexOf(p), itemWidth, itemHeight);
      if (current.start === required.start && current.top === required.top) return;
      required.start -= current.start;
      required.top -= current.top;
      if (rtl) required.start *= -1;
      p.style.transitionDuration = '';
      p.style.transform = 'translate3d(' + required.start + 'px, ' + required.top + 'px, 0)';
    });

    setTimeout(function () {
      active.forEach(function (p) {
        var current = self.getOffset(activeOrShown.indexOf(p), itemWidth, itemHeight);
        var required = self.getOffset(active.indexOf(p), itemWidth, itemHeight);
        p.style.transitionDuration = TRANSITION + 'ms';
        required.start -= current.start;
        required.top -= current.top;
        if (rtl) required.start *= -1;
        setTimeout(function () {
          p.style.transform = 'translate3d(' + required.start + 'px, ' + required.top + 'px, 0)';
        });
      });
    });

    setTimeout(function () {
      self.hideItems(inactiveShown);
      active.forEach(function (p) {
        p.style.transitionDuration = '';
        p.style.transform = 'translate3d(0px, 0px, 0)';
      });
      self.handleEmptyColumns();
    }, TRANSITION);
  };

  Portfolio.prototype.activeFilterButton = function (filter) {
    this.buttons.forEach(function (b) {
      var on = b.getAttribute('data-filter') === String(filter);
      b.classList.toggle(ACTIVE, on);
      b.setAttribute('aria-pressed', on ? 'true' : 'false');
    });
  };
  Portfolio.prototype.setFilter = function (filter) {
    this.activeFilterButton(filter);
    this.filterItems(filter);
    this.arrangeGrid();
  };

  // ── posts handler: runMasonry + elementorModules.utils.Masonry.run ──
  Portfolio.prototype.runMasonry = function () {
    var posts = this.posts;
    posts.forEach(function (p) { p.style.marginTop = ''; });
    this.setColsCount();
    var cols = this.colsCount;
    var hasMasonry = this.masonry && cols >= 2;
    this.container.classList.toggle('elementor-posts-masonry', hasMasonry);
    if (!hasMasonry) return;
    var vsb = this.rowGap();
    var items = posts.filter(visible);
    var heights = [];
    var containerTop = this.container.getBoundingClientRect().top;
    items.forEach(function (item, index) {
      var row = Math.floor(index / cols);
      var itemHeight = item.getBoundingClientRect().height + vsb;
      if (row) {
        var col = index % cols;
        var pull = item.getBoundingClientRect().top - containerTop - heights[col];
        pull -= px(getComputedStyle(item).marginTop);
        pull *= -1;
        item.style.marginTop = pull + 'px';
        heights[col] += itemHeight;
      } else {
        heights.push(itemHeight);
      }
    });
  };
  Portfolio.prototype.scheduleMasonry = function () {
    if (!this.masonry) return;
    var self = this;
    cancelAnimationFrame(this._raf);
    this._raf = requestAnimationFrame(function () { self.runMasonry(); });
  };

  // ── onWindowResize: fitImages + runMasonry + refreshGrid ──
  Portfolio.prototype.onResize = function () {
    if (!this.root.isConnected) return;
    this.fitImages();
    this.setColsCount();
    this.arrangeGrid();
    this.runMasonry();
  };

  function init(root) {
    if (!root || root.__pbPortfolio || !root.querySelector('.elementor-portfolio')) return;
    root.__pbPortfolio = new Portfolio(root);
    instances.push(root.__pbPortfolio);
  }

  var resizeRaf = 0;
  window.addEventListener('resize', function () {
    cancelAnimationFrame(resizeRaf);
    resizeRaf = requestAnimationFrame(function () {
      instances = instances.filter(function (i) { return i.root.isConnected; });
      instances.forEach(function (i) { i.onResize(); });
    });
  });

  /** کانواس ویرایشگر (یا هر محتوای دیرآمده): همه‌ی نمونه‌کارهای داخل root را راه بینداز. */
  window.pbPortfolioInit = function (root) {
    root = root || document;
    if (root.matches && root.matches('[data-pb-portfolio]')) init(root);
    Array.prototype.forEach.call(root.querySelectorAll('[data-pb-portfolio]'), init);
  };

  if (window.pbOnScope) {
    window.pbOnScope(function (scan) { Array.prototype.forEach.call(scan('[data-pb-portfolio]'), init); });
  } else if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () { window.pbPortfolioInit(document); });
  } else {
    window.pbPortfolioInit(document);
  }
})();
