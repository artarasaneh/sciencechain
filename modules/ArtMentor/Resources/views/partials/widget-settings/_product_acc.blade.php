{{--
    سرآکاردئون تب استایل ویجت‌های محصول — همان الگوی پنل‌های دیگر (هدر + ▲/▼). کلید باید در activeSidebarSections و
    ACCORDION_GROUPS (pagebuilder.js) ثبت باشد تا قانون ۳.۱ (فقط یک آکاردئون باز) رعایت شود.
      $key   — کلید آکاردئون
      $title — عنوان
--}}
<div class="pb-accordion-header" @click="toggleSection('{{ $key }}')">
    <span>{{ $title }}</span>
    <span x-text="activeSidebarSections.{{ $key }} ? '▲' : '▼'"></span>
</div>
