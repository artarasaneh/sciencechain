{{-- ═══ کانواس ویرایشگر (iframe) — تنها CSS مخصوص ویرایشگر داخل صفحه‌ی واقعی ═══
     فقط کانتینر خالی و ویجتی که روی سایت چیزی نشان نمی‌دهد (ارتفاع صفر): در ویرایشگر باید
     جای انتخاب/افزودن داشته باشند
     (data-pb-canvas-empty را canvas-frame.js می‌گذارد؛ با «ابزار خاموش» برداشته می‌شود)، جای
     انتخاب‌گر ساختار شناور (data-pb-canvas-picker)، فاصله‌گذار ناحیه‌ی «افزودن کانتینر»
     (<pb-canvas-zone>، inline-style خودش)، و قفل انتخاب متن فقط وسط کشیدن/تغییر عرض.
     بقیه‌ی ابزار ویرایشگر (outline/دکمه‌ها) روی لایه‌ی shadow DOM است و هیچ CSSی در صفحه ندارد. --}}
{{-- CSS کلاس‌های «مخفی در دسکتاپ/تبلت/موبایل»: روی سایت pbHideCssOnce() آن را «یک‌بار در هر
     درخواست» کنار اولین المان مخفی می‌گذارد؛ کانواس هر بخش را در درخواست جدا رندر می‌کند، پس ممکن
     است آن <style> در بخشی بماند که دیگر عوض شده ⇒ همان سه قاعده‌ی ثابت این‌جا همیشه هست (بی‌اثر
     وقتی المان مخفی‌ای نیست — دقیقاً مثل سایت). --}}
<style>@media (min-width:1025px){.pb-hide-desktop{display:none!important}}@media (min-width:768px) and (max-width:1024px){.pb-hide-tablet{display:none!important}}@media (max-width:767px){.pb-hide-mobile{display:none!important}}</style>
<script>document.documentElement.classList.add('pb-canvas');</script>
<style>
  [data-pb-canvas-empty] > .pb-ci { min-height: 80px; }
  .pb-widget[data-pb-canvas-empty] { min-height: 40px; }
  /* پاپ‌آپ (۲۰۲۶-۱۲-۰۹): روی سایت wrapper بی‌اندازه و بیرون از جریان است (کادر تا تریگر پنهان، بعد در <body>)؛
     در ویرایشگر یک جای خالی انتخاب‌شدنی می‌گیرد — کلیک ⇒ کادر باز می‌شود و محتوایش ویرایش می‌شود */
  .pb-widget-popup[data-pb-canvas-empty] { position: relative !important; width: auto !important; height: auto !important; min-width: 160px; overflow: hidden !important; }
  [data-pb-canvas-picker] > .pb-ci { min-height: var(--pb-canvas-picker-h, 170px); }
  /* «محصولات مرتبط» بی‌نتیجه روی سایت با بخشش پنهان است (runtime.css، فقط html:not(.pb-canvas))؛ این‌جا یادداشت */
  [data-pb-related-empty] { display: block !important; padding: 20px; border: 1px dashed #d0d5dd; border-radius: 8px; color: #667085; font-size: 13px; text-align: center; }
  html.pb-canvas-dragging, html.pb-canvas-dragging * { user-select: none !important; -webkit-user-select: none !important; cursor: grabbing !important; }
  html.pb-canvas-resizing, html.pb-canvas-resizing * { user-select: none !important; -webkit-user-select: none !important; cursor: col-resize !important; }
</style>
