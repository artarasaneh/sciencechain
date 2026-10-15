{{-- «عمومی ‹ بارگذاری صفحه» — طبق قانون ۴.۱۰ RULES.md از layouts/app.blade.php جدا شده (عیناً همون متن، همون جای include). نقشه‌ی کامل فایل‌های این بخش: بالای resources/views/admin/themes/bootstrap-customizer/page-loading.blade.php --}}/* «بارگذاری صفحه» */
        .bsc-pl { position: fixed; inset: 0; z-index: 99999; background: #fff; display: flex; align-items: center; justify-content: center; transition: opacity .6s ease, transform .6s ease, clip-path .7s ease; }
        [data-bs-theme="dark"] .bsc-pl { background: #212529; }
        .bsc-pl-loader img { max-width: 120px; max-height: 120px; }
        .bsc-pl-loader .bsc-pl-pct { font-size: 2rem; font-weight: 700; }
        .bsc-pl-loader .bsc-pl-spin { width: 44px; height: 44px; border: 4px solid rgba(0,0,0,.15); border-top-color: var(--bs-primary, #0d6efd); border-radius: 50%; animation: bscPlSpin .8s linear infinite; }
        @keyframes bscPlSpin { to { transform: rotate(360deg); } }
        .bsc-pl-fade.is-done { opacity: 0; }
        .bsc-pl-bottom.is-done { transform: translateY(100%); }
        .bsc-pl-top.is-done { transform: translateY(-100%); }
        .bsc-pl-left.is-done { transform: translateX(-100%); }
        .bsc-pl-right.is-done { transform: translateX(100%); }
        .bsc-pl-circle.is-done { clip-path: circle(0% at 50% 50%); }
        .bsc-pl-circle { clip-path: circle(150% at 50% 50%); }
        .bsc-pl-center-h.is-done { transform: scaleX(0); }
        .bsc-pl-center-v.is-done { transform: scaleY(0); }
        .bsc-pl-polygon-1 { clip-path: polygon(0 0, 100% 0, 100% 100%, 0 100%); } .bsc-pl-polygon-1.is-done { clip-path: polygon(0 0, 0 0, 0 100%, 0 100%); }
        .bsc-pl-polygon-2 { clip-path: polygon(0 0, 100% 0, 100% 100%, 0 100%); } .bsc-pl-polygon-2.is-done { clip-path: polygon(100% 0, 100% 0, 100% 100%, 100% 100%); }
        .bsc-pl-polygon-3 { clip-path: polygon(0 0, 100% 0, 100% 100%, 0 100%); } .bsc-pl-polygon-3.is-done { clip-path: polygon(50% 0, 50% 0, 50% 100%, 50% 100%); }
        .bsc-pl-polygon-4 { clip-path: polygon(0 0, 100% 0, 100% 100%, 0 100%); } .bsc-pl-polygon-4.is-done { clip-path: polygon(0 100%, 100% 100%, 100% 100%, 0 100%); }
        .bsc-pl-polygon-5 { clip-path: polygon(0 0, 100% 0, 100% 100%, 0 100%); } .bsc-pl-polygon-5.is-done { clip-path: polygon(0 0, 100% 0, 100% 0, 0 0); }
        .bsc-pl.is-gone { display: none; }
