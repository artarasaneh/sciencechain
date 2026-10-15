{{-- «عمومی ‹ آیکون‌های اشتراک‌گذاری» — طبق قانون ۴.۱۰ RULES.md از layouts/app.blade.php جدا شده (عیناً همون متن، همون جای include). نقشه‌ی کامل فایل‌های این بخش: بالای resources/views/admin/themes/bootstrap-customizer/share-icons.blade.php --}}/* «آیکون‌های اشتراک‌گذاری» — حالت‌های رنگ */
        .bs-share-icon { width: 36px; height: 36px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; text-decoration: none; transition: background .2s, color .2s; border: 1px solid #dee2e6; color: #6c757d; background: transparent; }
        :where(.bs-share-mode-primary) .bs-share-icon { color: var(--bs-primary); border-color: var(--bs-primary); }
        :where(.bs-share-mode-color) .bs-share-icon { color: var(--bs-share-brand); border-color: var(--bs-share-brand); }
        :where(.bs-share-mode-primary-hover) .bs-share-icon:hover { color: var(--bs-primary); border-color: var(--bs-primary); }
        :where(.bs-share-mode-primary-bg) .bs-share-icon { background: var(--bs-primary); color: #fff; border-color: var(--bs-primary); }
        :where(.bs-share-mode-primary-bg-hover) .bs-share-icon { background: #e9ecef; }
        :where(.bs-share-mode-primary-bg-hover) .bs-share-icon:hover { background: var(--bs-primary); color: #fff; border-color: var(--bs-primary); }
