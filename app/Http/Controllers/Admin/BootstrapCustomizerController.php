<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Models\Page;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * پیش‌نمایش زنده‌ی قالب بوت‌استرپ (مشابه Customizer وردپرس) — فاز ۱:
 * فقط بخش «عمومی ‹ رنگ‌ها و طرح‌ها» واقعاً پیاده‌سازی شده؛ بقیه‌ی منو
 * (طبق اسکرین‌شات‌های کاربر از قالب Xtra) به‌صورت شِل ناوبری placeholder
 * حاضره تا فازهای بعدی روش تکمیل بشه.
 */
class BootstrapCustomizerController extends Controller
{
    private const DEFAULT_PRIMARY_COLOR   = '#0d6efd';
    private const DEFAULT_SECONDARY_COLOR = '#6c757d';

    /**
     * هر هدف پاپ‌آپ عمومی استایل («GSE») یک draftKey مستقل داره — دقیقاً
     * همون کلیدهایی که GSE_TARGETS سمت JS (bootstrap-customizer.js) با
     * خودشون تعریف کرده. یک لیست مرکزی، به‌جای تکرار Setting::get/set
     * برای هرکدوم جدا — همون درسی که از باگ‌های تکرار سه‌گانه‌ی قبلی این
     * پروژه گرفته شد.
     */
    public const GSE_STYLE_KEYS = [
        'global_style', 'buttons_style', 'images_style',
        'hint_text_style', 'input_text_style', 'sidebar_style',
        'widgets_style', 'headings_style', 'links_style',
        'page_loading_loader_style', 'page_loading_bg_style',
        'share_title_style', 'share_container_style', 'share_icons_style', 'share_inline_title_style',
        // «تایپوگرافی» — «کل سایت»/«عنوان‌ها»/«لینک‌ها» بالا reuse می‌شن،
        // این ۸ تا هدف تازه‌ان (منوها + H1..H6 + پاراگراف‌ها).
        'menus_style', 'h1_style', 'h2_style', 'h3_style', 'h4_style', 'h5_style', 'h6_style', 'paragraphs_style',
        // «سربرگ ‹ لوگو» — بخش «طرح».
        'logo_style', 'logo_alt_text_style',
        // «سربرگ ‹ شبکه‌های اجتماعی» — بخش «طرح».
        'social_icons_style', 'social_container_style',
        // «سربرگ ‹ نوار بالا» — بخش «طرح‌های سطر».
        'topbar_row_container_style', 'topbar_row_inner_row_style',
        'topbar_row_left_style', 'topbar_row_right_style', 'topbar_row_center_style',
        // «سربرگ ‹ نوار بالا» — بخش «طرح منو».
        'topbar_menu_container_style', 'topbar_menu_list_style', 'topbar_menu_items_style',
        'topbar_menu_shape_style', 'topbar_menu_subtitle_style', 'topbar_menu_icons_style',
        'topbar_menu_dropdown_style', 'topbar_menu_inner_items_style', 'topbar_menu_indicator_style',
        'topbar_menu_divider_style', 'topbar_menu_inner_indicator_style', 'topbar_menu_level3_style',
        'topbar_menu_megamenu_style', 'topbar_menu_title_style',
        // «سربرگ ‹ نوار بالا» ‹ المان «لوگو» ‹ «طرح شعار».
        'topbar_el_logo_slogan_style',
        // «سربرگ ‹ نوار بالا» ‹ المان «لوگوی جایگزین» ‹ «طرح شعار».
        'topbar_el_logo_alt_slogan_style',
        // «سربرگ ‹ نوار بالا» ‹ المان «تصویر» ‹ «طرح تصویر».
        'topbar_el_image_style',
        // «سربرگ ‹ نوار بالا» ‹ المان «جستجو» (Capture95) ‹ هر ۸ کاشی GSE.
        'topbar_el_search_icon_style',
        'topbar_el_search_box_style',
        'topbar_el_search_input_icon_style',
        'topbar_el_search_input_style',
        'topbar_el_search_category_select_style',
        'topbar_el_search_category_list_style',
        'topbar_el_search_container_style',
        'topbar_el_search_post_icon_style',
        // «سربرگ ‹ نوار بالا» ‹ المان «دکمه» (Capture229).
        'topbar_el_button_icon_style',
        'topbar_el_button_box_style',
        // «سربرگ ‹ نوار بالا» ‹ المان «خط آزاد» (Capture230).
        'topbar_el_divider_style',
        // «سربرگ ‹ نوار بالا» ‹ المان «پاپ‌آپ ورود» (Capture96).
        'topbar_el_login_button_style',
        'topbar_el_login_icon_style',
        'topbar_el_login_container_style',
        'topbar_el_login_inner_content_style',
        'topbar_el_login_forms_style',
        'topbar_el_login_input_style',
        'topbar_el_login_form_title_style',
        'topbar_el_login_buttons_style',
        'topbar_el_login_post_buttons_style',
        'topbar_el_login_links_style',
        // «سربرگ ‹ نوار بالا» ‹ المان «آیکون و متن» (Capture235).
        'topbar_el_icon_text_icon_style',
        'topbar_el_icon_text_title_style',
        // «سربرگ ‹ نوار بالا» ‹ المان «آیکون، متن و زیرنویس» (Capture97).
        'topbar_el_icon_subtitle_container_style',
        'topbar_el_icon_subtitle_title_style',
        'topbar_el_icon_subtitle_subtitle_style',
        'topbar_el_icon_subtitle_icon_style',
        // «سربرگ ‹ نوار بالا» ‹ المان «فروشگاه (سبد خرید)» (Capture238).
        'topbar_el_shop_cart_container_style',
        'topbar_el_shop_cart_icon_style',
        'topbar_el_shop_cart_title_style',
        'topbar_el_shop_cart_count_style',
        'topbar_el_shop_cart_dropdown_style',
        // «سربرگ ‹ نوار بالا» ‹ المان «فروشگاه (علاقمندی‌ها)».
        'topbar_el_shop_wishlist_container_style',
        'topbar_el_shop_wishlist_icon_style',
        'topbar_el_shop_wishlist_title_style',
        'topbar_el_shop_wishlist_count_style',
        'topbar_el_shop_wishlist_dropdown_style',
        // «سربرگ ‹ نوار بالا» ‹ المان «فروشگاه (مقایسه)».
        'topbar_el_shop_compare_container_style',
        'topbar_el_shop_compare_icon_style',
        'topbar_el_shop_compare_title_style',
        'topbar_el_shop_compare_count_style',
        'topbar_el_shop_compare_dropdown_style',
        // «سربرگ ‹ نوار بالا» ‹ المان «محتوای کشویی» (Capture239).
        'topbar_el_dropdown_content_cascade_style',
        'topbar_el_dropdown_content_icon_style',
        // «سربرگ ‹ نوار بالا» ‹ المان «نوار کناری بوم خاموش».
        'topbar_el_offcanvas_sidebar_hidden_style',
        'topbar_el_offcanvas_sidebar_icon_style',
        // «سربرگ ‹ نوار بالا» ‹ المان «آواتار کاربر وارد شده» (Capture243).
        'topbar_el_avatar_style',
        // خودکار — همون 'topbar_*' با پیشوند main
        'main_row_container_style',
        'main_row_inner_row_style',
        'main_row_left_style',
        'main_row_right_style',
        'main_row_center_style',
        'main_menu_container_style',
        'main_menu_list_style',
        'main_menu_items_style',
        'main_menu_shape_style',
        'main_menu_subtitle_style',
        'main_menu_icons_style',
        'main_menu_dropdown_style',
        'main_menu_inner_items_style',
        'main_menu_indicator_style',
        'main_menu_divider_style',
        'main_menu_inner_indicator_style',
        'main_menu_level3_style',
        'main_menu_megamenu_style',
        'main_menu_title_style',
        'main_el_logo_slogan_style',
        'main_el_logo_alt_slogan_style',
        'main_el_image_style',
        'main_el_search_icon_style',
        'main_el_search_box_style',
        'main_el_search_input_icon_style',
        'main_el_search_input_style',
        'main_el_search_category_select_style',
        'main_el_search_category_list_style',
        'main_el_search_container_style',
        'main_el_search_post_icon_style',
        'main_el_button_icon_style',
        'main_el_button_box_style',
        'main_el_divider_style',
        'main_el_login_button_style',
        'main_el_login_icon_style',
        'main_el_login_container_style',
        'main_el_login_inner_content_style',
        'main_el_login_forms_style',
        'main_el_login_input_style',
        'main_el_login_form_title_style',
        'main_el_login_buttons_style',
        'main_el_login_post_buttons_style',
        'main_el_login_links_style',
        'main_el_icon_text_icon_style',
        'main_el_icon_text_title_style',
        'main_el_icon_subtitle_container_style',
        'main_el_icon_subtitle_title_style',
        'main_el_icon_subtitle_subtitle_style',
        'main_el_icon_subtitle_icon_style',
        'main_el_shop_cart_container_style',
        'main_el_shop_cart_icon_style',
        'main_el_shop_cart_title_style',
        'main_el_shop_cart_count_style',
        'main_el_shop_cart_dropdown_style',
        'main_el_shop_wishlist_container_style',
        'main_el_shop_wishlist_icon_style',
        'main_el_shop_wishlist_title_style',
        'main_el_shop_wishlist_count_style',
        'main_el_shop_wishlist_dropdown_style',
        'main_el_shop_compare_container_style',
        'main_el_shop_compare_icon_style',
        'main_el_shop_compare_title_style',
        'main_el_shop_compare_count_style',
        'main_el_shop_compare_dropdown_style',
        'main_el_dropdown_content_cascade_style',
        'main_el_dropdown_content_icon_style',
        'main_el_offcanvas_sidebar_hidden_style',
        'main_el_offcanvas_sidebar_icon_style',
        'main_el_avatar_style',
        // خودکار — همون 'topbar_*' با پیشوند bottombar
        'bottombar_row_container_style',
        'bottombar_row_inner_row_style',
        'bottombar_row_left_style',
        'bottombar_row_right_style',
        'bottombar_row_center_style',
        'bottombar_menu_container_style',
        'bottombar_menu_list_style',
        'bottombar_menu_items_style',
        'bottombar_menu_shape_style',
        'bottombar_menu_subtitle_style',
        'bottombar_menu_icons_style',
        'bottombar_menu_dropdown_style',
        'bottombar_menu_inner_items_style',
        'bottombar_menu_indicator_style',
        'bottombar_menu_divider_style',
        'bottombar_menu_inner_indicator_style',
        'bottombar_menu_level3_style',
        'bottombar_menu_megamenu_style',
        'bottombar_menu_title_style',
        'bottombar_el_logo_slogan_style',
        'bottombar_el_logo_alt_slogan_style',
        'bottombar_el_image_style',
        'bottombar_el_search_icon_style',
        'bottombar_el_search_box_style',
        'bottombar_el_search_input_icon_style',
        'bottombar_el_search_input_style',
        'bottombar_el_search_category_select_style',
        'bottombar_el_search_category_list_style',
        'bottombar_el_search_container_style',
        'bottombar_el_search_post_icon_style',
        'bottombar_el_button_icon_style',
        'bottombar_el_button_box_style',
        'bottombar_el_divider_style',
        'bottombar_el_login_button_style',
        'bottombar_el_login_icon_style',
        'bottombar_el_login_container_style',
        'bottombar_el_login_inner_content_style',
        'bottombar_el_login_forms_style',
        'bottombar_el_login_input_style',
        'bottombar_el_login_form_title_style',
        'bottombar_el_login_buttons_style',
        'bottombar_el_login_post_buttons_style',
        'bottombar_el_login_links_style',
        'bottombar_el_icon_text_icon_style',
        'bottombar_el_icon_text_title_style',
        'bottombar_el_icon_subtitle_container_style',
        'bottombar_el_icon_subtitle_title_style',
        'bottombar_el_icon_subtitle_subtitle_style',
        'bottombar_el_icon_subtitle_icon_style',
        'bottombar_el_shop_cart_container_style',
        'bottombar_el_shop_cart_icon_style',
        'bottombar_el_shop_cart_title_style',
        'bottombar_el_shop_cart_count_style',
        'bottombar_el_shop_cart_dropdown_style',
        'bottombar_el_shop_wishlist_container_style',
        'bottombar_el_shop_wishlist_icon_style',
        'bottombar_el_shop_wishlist_title_style',
        'bottombar_el_shop_wishlist_count_style',
        'bottombar_el_shop_wishlist_dropdown_style',
        'bottombar_el_shop_compare_container_style',
        'bottombar_el_shop_compare_icon_style',
        'bottombar_el_shop_compare_title_style',
        'bottombar_el_shop_compare_count_style',
        'bottombar_el_shop_compare_dropdown_style',
        'bottombar_el_dropdown_content_cascade_style',
        'bottombar_el_dropdown_content_icon_style',
        'bottombar_el_offcanvas_sidebar_hidden_style',
        'bottombar_el_offcanvas_sidebar_icon_style',
        'bottombar_el_avatar_style',
        // «سربرگ ‹ سربرگ (چسبان)» (Capture245).
        'sticky_container_style',
        'sticky_inner_row_style',
        'sticky_mobile_container_style',
        'sticky_mobile_inner_row_style',
        'sticky_menus_style',
        // خودکار — همون 'topbar_*' با پیشوند mobilehdr (سربرگ موبایل)
        'mobilehdr_row_container_style',
        'mobilehdr_row_inner_row_style',
        'mobilehdr_row_left_style',
        'mobilehdr_row_right_style',
        'mobilehdr_row_center_style',
        'mobilehdr_menu_container_style',
        'mobilehdr_menu_list_style',
        'mobilehdr_menu_items_style',
        'mobilehdr_menu_shape_style',
        'mobilehdr_menu_subtitle_style',
        'mobilehdr_menu_icons_style',
        'mobilehdr_menu_dropdown_style',
        'mobilehdr_menu_inner_items_style',
        'mobilehdr_menu_indicator_style',
        'mobilehdr_menu_divider_style',
        'mobilehdr_menu_inner_indicator_style',
        'mobilehdr_menu_level3_style',
        'mobilehdr_menu_megamenu_style',
        'mobilehdr_menu_title_style',
        'mobilehdr_el_logo_slogan_style',
        'mobilehdr_el_logo_alt_slogan_style',
        'mobilehdr_el_image_style',
        'mobilehdr_el_search_icon_style',
        'mobilehdr_el_search_box_style',
        'mobilehdr_el_search_input_icon_style',
        'mobilehdr_el_search_input_style',
        'mobilehdr_el_search_category_select_style',
        'mobilehdr_el_search_category_list_style',
        'mobilehdr_el_search_container_style',
        'mobilehdr_el_search_post_icon_style',
        'mobilehdr_el_button_icon_style',
        'mobilehdr_el_button_box_style',
        'mobilehdr_el_divider_style',
        'mobilehdr_el_login_button_style',
        'mobilehdr_el_login_icon_style',
        'mobilehdr_el_login_container_style',
        'mobilehdr_el_login_inner_content_style',
        'mobilehdr_el_login_forms_style',
        'mobilehdr_el_login_input_style',
        'mobilehdr_el_login_form_title_style',
        'mobilehdr_el_login_buttons_style',
        'mobilehdr_el_login_post_buttons_style',
        'mobilehdr_el_login_links_style',
        'mobilehdr_el_icon_text_icon_style',
        'mobilehdr_el_icon_text_title_style',
        'mobilehdr_el_icon_subtitle_container_style',
        'mobilehdr_el_icon_subtitle_title_style',
        'mobilehdr_el_icon_subtitle_subtitle_style',
        'mobilehdr_el_icon_subtitle_icon_style',
        'mobilehdr_el_shop_cart_container_style',
        'mobilehdr_el_shop_cart_icon_style',
        'mobilehdr_el_shop_cart_title_style',
        'mobilehdr_el_shop_cart_count_style',
        'mobilehdr_el_shop_cart_dropdown_style',
        'mobilehdr_el_shop_wishlist_container_style',
        'mobilehdr_el_shop_wishlist_icon_style',
        'mobilehdr_el_shop_wishlist_title_style',
        'mobilehdr_el_shop_wishlist_count_style',
        'mobilehdr_el_shop_wishlist_dropdown_style',
        'mobilehdr_el_shop_compare_container_style',
        'mobilehdr_el_shop_compare_icon_style',
        'mobilehdr_el_shop_compare_title_style',
        'mobilehdr_el_shop_compare_count_style',
        'mobilehdr_el_shop_compare_dropdown_style',
        'mobilehdr_el_dropdown_content_cascade_style',
        'mobilehdr_el_dropdown_content_icon_style',
        'mobilehdr_el_offcanvas_sidebar_hidden_style',
        'mobilehdr_el_offcanvas_sidebar_icon_style',
        'mobilehdr_el_avatar_style',
        // «سربرگ (موبایل)» ‹ «منوی کشویی Offcanvas بالایی».
        'mobile_above_container_style',
        'mobile_above_account_icon_style',
        'mobile_above_search_input_style',
        'mobile_above_search_icon_style',
        // «سربرگ (موبایل)» ‹ «منوی کشویی Offcanvas زیرین».
        'mobile_below_container_style',
        'mobile_below_text_style',
        'mobile_below_social_style',
        'mobile_below_icons_style',
        // «سربرگ ‹ سربرگ (تنظیمات بیشتر)» (Capture99).
        'header_extra_container_style',
        'header_extra_banner_icon_style',
        'header_extra_banner_top_style',
        // «سربرگ ‹ ثابت (ناوبری موبایل)» (Capture100/101/102).
        'mobile_nav_container_style',
        'mobile_nav_links_style',
        'mobile_nav_icons_style',
        'mobile_nav_title_style',
        'mobile_nav_inner_icon_style',
        'mobile_nav_inner_menu_style',
        'mobile_nav_inner_items_style',
        // «سربرگ ‹ عنوان و راهنمای مسیر» (Capture103).
        'title_breadcrumb_container_style',
        'title_breadcrumb_inner_row_style',
        'title_breadcrumb_title_style',
        'title_breadcrumb_container_br_style',
        'title_breadcrumb_inner_row_br_style',
        'title_breadcrumb_path_style',
        // «عنوان و راهنمای مسیر (جداکننده)» ‹ دکمه‌ی «جداکننده» (Capture104).
        'title_breadcrumb_divider_style',
        // «پاورقی ‹ جداکننده» — ۱۰۰٪ منطبق با بالا.
        'footer_divider_style',
        // «پاورقی (نوار بالا)»/«پاورقی (نوار پائین)» — ۱۰۰٪ منطبق با «سربرگ (نوار بالا)».
        'foottop_row_container_style',
        'foottop_row_inner_row_style',
        'foottop_row_left_style',
        'foottop_row_right_style',
        'foottop_row_center_style',
        'foottop_menu_container_style',
        'foottop_menu_list_style',
        'foottop_menu_items_style',
        'foottop_menu_shape_style',
        'foottop_menu_subtitle_style',
        'foottop_menu_icons_style',
        'foottop_menu_dropdown_style',
        'foottop_menu_inner_items_style',
        'foottop_menu_indicator_style',
        'foottop_menu_divider_style',
        'foottop_menu_inner_indicator_style',
        'foottop_menu_level3_style',
        'foottop_menu_megamenu_style',
        'foottop_menu_title_style',
        'foottop_el_logo_slogan_style',
        'foottop_el_logo_alt_slogan_style',
        'foottop_el_image_style',
        'foottop_el_search_icon_style',
        'foottop_el_search_box_style',
        'foottop_el_search_input_icon_style',
        'foottop_el_search_input_style',
        'foottop_el_search_category_select_style',
        'foottop_el_search_category_list_style',
        'foottop_el_search_container_style',
        'foottop_el_search_post_icon_style',
        'foottop_el_button_icon_style',
        'foottop_el_button_box_style',
        'foottop_el_divider_style',
        'foottop_el_login_button_style',
        'foottop_el_login_icon_style',
        'foottop_el_login_container_style',
        'foottop_el_login_inner_content_style',
        'foottop_el_login_forms_style',
        'foottop_el_login_input_style',
        'foottop_el_login_form_title_style',
        'foottop_el_login_buttons_style',
        'foottop_el_login_post_buttons_style',
        'foottop_el_login_links_style',
        'foottop_el_icon_text_icon_style',
        'foottop_el_icon_text_title_style',
        'foottop_el_icon_subtitle_container_style',
        'foottop_el_icon_subtitle_title_style',
        'foottop_el_icon_subtitle_subtitle_style',
        'foottop_el_icon_subtitle_icon_style',
        'foottop_el_shop_cart_container_style',
        'foottop_el_shop_cart_icon_style',
        'foottop_el_shop_cart_title_style',
        'foottop_el_shop_cart_count_style',
        'foottop_el_shop_cart_dropdown_style',
        'foottop_el_shop_wishlist_container_style',
        'foottop_el_shop_wishlist_icon_style',
        'foottop_el_shop_wishlist_title_style',
        'foottop_el_shop_wishlist_count_style',
        'foottop_el_shop_wishlist_dropdown_style',
        'foottop_el_shop_compare_container_style',
        'foottop_el_shop_compare_icon_style',
        'foottop_el_shop_compare_title_style',
        'foottop_el_shop_compare_count_style',
        'foottop_el_shop_compare_dropdown_style',
        'foottop_el_dropdown_content_cascade_style',
        'foottop_el_dropdown_content_icon_style',
        'foottop_el_offcanvas_sidebar_hidden_style',
        'foottop_el_offcanvas_sidebar_icon_style',
        'foottop_el_avatar_style',
        'footbtm_row_container_style',
        'footbtm_row_inner_row_style',
        'footbtm_row_left_style',
        'footbtm_row_right_style',
        'footbtm_row_center_style',
        'footbtm_menu_container_style',
        'footbtm_menu_list_style',
        'footbtm_menu_items_style',
        'footbtm_menu_shape_style',
        'footbtm_menu_subtitle_style',
        'footbtm_menu_icons_style',
        'footbtm_menu_dropdown_style',
        'footbtm_menu_inner_items_style',
        'footbtm_menu_indicator_style',
        'footbtm_menu_divider_style',
        'footbtm_menu_inner_indicator_style',
        'footbtm_menu_level3_style',
        'footbtm_menu_megamenu_style',
        'footbtm_menu_title_style',
        'footbtm_el_logo_slogan_style',
        'footbtm_el_logo_alt_slogan_style',
        'footbtm_el_image_style',
        'footbtm_el_search_icon_style',
        'footbtm_el_search_box_style',
        'footbtm_el_search_input_icon_style',
        'footbtm_el_search_input_style',
        'footbtm_el_search_category_select_style',
        'footbtm_el_search_category_list_style',
        'footbtm_el_search_container_style',
        'footbtm_el_search_post_icon_style',
        'footbtm_el_button_icon_style',
        'footbtm_el_button_box_style',
        'footbtm_el_divider_style',
        'footbtm_el_login_button_style',
        'footbtm_el_login_icon_style',
        'footbtm_el_login_container_style',
        'footbtm_el_login_inner_content_style',
        'footbtm_el_login_forms_style',
        'footbtm_el_login_input_style',
        'footbtm_el_login_form_title_style',
        'footbtm_el_login_buttons_style',
        'footbtm_el_login_post_buttons_style',
        'footbtm_el_login_links_style',
        'footbtm_el_icon_text_icon_style',
        'footbtm_el_icon_text_title_style',
        'footbtm_el_icon_subtitle_container_style',
        'footbtm_el_icon_subtitle_title_style',
        'footbtm_el_icon_subtitle_subtitle_style',
        'footbtm_el_icon_subtitle_icon_style',
        'footbtm_el_shop_cart_container_style',
        'footbtm_el_shop_cart_icon_style',
        'footbtm_el_shop_cart_title_style',
        'footbtm_el_shop_cart_count_style',
        'footbtm_el_shop_cart_dropdown_style',
        'footbtm_el_shop_wishlist_container_style',
        'footbtm_el_shop_wishlist_icon_style',
        'footbtm_el_shop_wishlist_title_style',
        'footbtm_el_shop_wishlist_count_style',
        'footbtm_el_shop_wishlist_dropdown_style',
        'footbtm_el_shop_compare_container_style',
        'footbtm_el_shop_compare_icon_style',
        'footbtm_el_shop_compare_title_style',
        'footbtm_el_shop_compare_count_style',
        'footbtm_el_shop_compare_dropdown_style',
        'footbtm_el_dropdown_content_cascade_style',
        'footbtm_el_dropdown_content_icon_style',
        'footbtm_el_offcanvas_sidebar_hidden_style',
        'footbtm_el_offcanvas_sidebar_icon_style',
        'footbtm_el_avatar_style',
        // «پاورقی ‹ ابزارک‌ها» (Capture264).
        'footer_widgets_container_style',
        'footer_widgets_inner_row_style',
        'footer_widgets_widgets_style',
        'footer_widgets_titles_style',
        'footer_widgets_links_style',
        // «پاورقی ‹ تنظیمات بیشتر» (Capture265).
        'footer_extra_back_to_top_style',
        'footer_extra_container_style',
        'footer_extra_contact_icon_style',
        'footer_extra_contact_style',
        // «وبلاگ ‹ استایل دهی به آرشیو».
        'blog_archive_container_style',
        'blog_archive_posts_style',
        'blog_archive_image_style',
        'blog_archive_hover_icon_style',
        'blog_archive_package_style',
        'blog_archive_title_style',
        'blog_archive_pagination_style',
        'blog_archive_readmore_style',
        'blog_archive_readmore_icon_style',
        'blog_archive_excerpt_style',
        'blog_archive_meta_container_style',
        'blog_archive_meta_avatar_style',
        'blog_archive_meta_title_style',
        'blog_archive_meta_date_style',
        // «وبلاگ ‹ طرح‌ها برای هر نوشته» — گروه اصلی (بدون هدر).
        'blog_single_container_style',
        'blog_single_title_style',
        'blog_single_title_meta_style',
        'blog_single_image_style',
        'blog_single_meta_style',
        'blog_single_meta_icon_style',
        // «مطالب قبلی و بعدی».
        'blog_single_nav_container_style',
        'blog_single_nav_icons_style',
        'blog_single_nav_titles_style',
        'blog_single_nav_subtitle_style',
        // «نوشته‌های مرتبط و دیدگاه‌ها».
        'blog_single_related_container_style',
        'blog_single_related_title_style',
        'blog_single_related_posts_style',
        'blog_single_related_images_style',
        'blog_single_related_titles_style',
        'blog_single_related_meta_style',
        'blog_single_related_meta_links_style',
        'blog_single_comments_style',
        // «پروژه‌ها ‹ استایل دهی آرشیو».
        'project_archive_container_style',
        'project_archive_posts_style',
        'project_archive_icon_style',
        'project_archive_image_style',
        'project_archive_title_style',
        'project_archive_meta_style',
        'project_archive_readmore_style',
        'project_archive_readmore_icon_style',
        'project_archive_meta_avatar_style',
        'project_archive_meta_author_style',
        'project_archive_meta_date_style',
        'project_archive_excerpt_style',
        // «پروژه‌ها ‹ طرح‌ها برای هر نوشته» — گروه اصلی (بدون هدر).
        'project_single_container_style',
        'project_single_title_style',
        'project_single_date_style',
        'project_single_image_style',
        'project_single_meta_style',
        'project_single_meta_icon_style',
        // «مطالب قبلی و بعدی».
        'project_single_nav_container_style',
        'project_single_nav_icons_style',
        'project_single_nav_titles_style',
        'project_single_nav_subtitle_style',
        // «نوشته‌های مرتبط و دیدگاه‌ها».
        'project_single_related_container_style',
        'project_single_related_title_style',
        'project_single_related_posts_style',
        'project_single_related_images_style',
        'project_single_related_titles_style',
        'project_single_related_meta_style',
        // «فروشگاه ‹ استایل دهی آرشیوی» — گروه اصلی (بدون هدر).
        'shop_archive_products_style',
        'shop_archive_container_style',
        'shop_archive_title_style',
        'shop_archive_image_style',
        'shop_archive_sale_badge_style',
        'shop_archive_category_style',
        'shop_archive_short_description_style',
        'shop_archive_new_badge_style',
        'shop_archive_price_style',
        'shop_archive_rating_style',
        'shop_archive_add_to_cart_style',
        'shop_archive_sale_price_style',
        'shop_archive_view_toggle_style',
        'shop_archive_result_count_style',
        'shop_archive_wishlist_style',
        'shop_archive_icons_style',
        'shop_archive_quickview_style',
        'shop_archive_compare_style',
        // «استایل‌های بیشتر».
        'shop_archive_category_bar_icon_style',
        'shop_archive_category_bar_items_style',
        'shop_archive_sale_animation_style',
        'shop_archive_popup_style',
        'shop_archive_cart_mini_popup_style',
        'shop_archive_cart_notice_style',
        // «فروشگاه ‹ طرح‌ها برای هر نوشته» — گروه اصلی (بدون هدر).
        'shop_single_inner_column_style',
        'shop_single_style_container_style',
        'shop_single_style_title_style',
        'shop_single_style_image_style',
        'shop_single_sale_price_style',
        'shop_single_style_price_style',
        'shop_single_style_add_to_cart_style',
        'shop_single_variations_style',
        'shop_single_meta_links_style',
        'shop_single_right_text_style',
        'shop_single_positive_style',
        'shop_single_negative_style',
        'shop_single_quantity_input_style',
        'shop_single_style_compare_style',
        'shop_single_style_wishlist_style',
        // «استایل‌دهی بیشتر».
        'shop_single_tabs_active_style',
        'shop_single_tabs_style',
        'shop_single_tab_content_style',
        'shop_single_sticky_add_to_cart_style',
        // «فروشگاه ‹ صفحه حساب کاربری» — طبق قانون ۴.۸ RULES.md، چون این
        // زیربخش فقط ۶ کلید GSE است (بدون هیچ settings/rules مستقلی)،
        // طبق تصمیم صریح کاربر این ۶ کلید عمداً همین‌جا در آرایه‌ی مشترک
        // باقی ماندند (نه یک متد خصوصی جدا) — دقیقاً همون تصمیمی که برای
        // کلیدهای استایلی «فروشگاه ‹ طرح‌ها برای هر نوشته» گرفته شد.
        'shop_account_content_style',
        'shop_account_container_style',
        'shop_account_user_info_style',
        'shop_account_pagination_style',
        'shop_account_icons_style',
        'shop_account_menus_style',
        // «فروشگاه ‹ طرح دهی بیشتر» — طبق قانون ۴.۸ RULES.md، چون این
        // زیربخش فقط ۵ کلید GSE است (بدون هیچ settings/rules مستقلی)،
        // طبق همون تصمیمی که برای «فروشگاه ‹ صفحه حساب کاربری» گرفته شد،
        // هیچ متد خصوصی (`shopMoreStylingRules()`/`shopMoreStylingDefaults()`)
        // ساخته نشد — هر ۵ کلید همون‌جا داخل `GSE_STYLE_KEYS` باقی ماندند.
        'shop_more_messages_icon_style',
        'shop_more_message_style',
        'shop_more_cart_remove_style',
        'shop_more_payment_coupon_style',
        'shop_more_cart_images_style',
    ];

    private const HEADER_SOCIAL_HOVER_EFFECTS = [
        'disabled', 'zoom-in', 'zoom-out', 'bottom-to-top', 'top-to-bottom',
        'right-to-left', 'left-to-right', 'rotate', 'shake-infinite', 'blink-infinite',
        'fast-hit', 'rotate-horizontal', 'rotate-vertical',
    ];
    private const HEADER_SOCIAL_COLOR_MODES = ['default', 'primary', 'primary-hover', 'primary-bg', 'primary-bg-hover'];

    // «وبلاگ ‹ تنظیمات بایگانی».
    private const BLOG_ARCHIVE_TITLE_TYPE_OPTIONS = [
        'default', 'disabled', 'title-breadcrumb', 'custom-image', 'custom-shortcode', 'custom-page-content',
    ];
    private const BLOG_ARCHIVE_SIDEBAR_OPTIONS = [
        'default', 'none', 'full-width', 'centered', 'right', 'left',
        'right-narrow', 'left-narrow', 'both', 'both-narrow',
    ];
    private const BLOG_ARCHIVE_PATTERN_OPTIONS = [
        'pattern-1', 'pattern-2', 'pattern-3', 'pattern-4', 'pattern-5',
        'pattern-6', 'pattern-7', 'pattern-8', 'pattern-9', 'pattern-10',
        'pattern-11', 'pattern-12', 'pattern-13', 'pattern-14', 'pattern-15',
    ];
    private const BLOG_ARCHIVE_IMAGE_SIZE_OPTIONS = [
        'default', 'thumbnail', 'medium', 'medium_large', 'large', '1536x1536', '2048x2048',
        'codevz_360_320', 'codevz_600_600', 'codevz_1200_200', 'codevz_1200_500',
        'codevz_600_1000', 'codevz_600_9999',
        'woocommerce_thumbnail', 'woocommerce_single', 'woocommerce_gallery_thumbnail',
    ];
    private const BLOG_ARCHIVE_EXCERPT_BY_OPTIONS = ['words', 'chars'];

    // «وبلاگ ‹ تنظیمات برای هر نوشته». ۲۰۲۶-۱۰-۲۰: «منبع» (تصمیم کاربر) از پنل حذف شد — مفهوم
    // aggregator وردپرسی، مدل Post ستون معادل نداشت، صفر اثر روی سایت (Honest Gap قبلی).
    private const BLOG_SINGLE_FEATURES_OPTIONS = [
        'featured-image', 'author', 'date', 'categories', 'tags', 'prev-next', 'views',
    ];
    private const BLOG_SINGLE_RELATED_COLUMNS_OPTIONS = ['none', '2', '3', '4'];

    // «وبلاگ ‹ صفحه جستجو».
    private const BLOG_SEARCH_SORT_ORDER_OPTIONS = ['default', 'asc', 'desc'];
    private const BLOG_SEARCH_SORT_BY_OPTIONS = ['default', 'date', 'id', 'title', 'random', 'comments'];
    // «پروژه‌ها ‹ تنظیمات بایگانی» — عیناً BLOG_SEARCH_SORT_BY_OPTIONS منهای «comments» (مدل Project رابطه‌ی
    // دیدگاه ندارد؛ گزینه‌ی «دیدگاه‌ها» قبلاً از همان ثابت بازاستفاده می‌شد و خاموش به پیش‌فرض می‌افتاد — رفع ۲۰۲۶-۱۰-۲۰).
    private const PROJECT_ARCHIVE_SORT_BY_OPTIONS = ['default', 'date', 'id', 'title', 'random', 'menu_order'];
    private const HEADER_SOCIAL_HINT_POSITIONS = ['default', 'top', 'bottom', 'right', 'left'];

    // «فروشگاه ‹ تنظیمات بایگانی» (Capture299).
    private const SHOP_ARCHIVE_COLUMNS_OPTIONS = ['2', '3', '4', '5', '6', '8'];
    private const SHOP_ARCHIVE_TITLE_TAG_OPTIONS = ['disabled', 'h1', 'h2', 'h3', 'h4'];
    private const SHOP_ARCHIVE_CATEGORY_BAR_OPTIONS = ['disabled', 'type-1', 'type-2', 'type-3', 'type-4', 'type-5'];
    private const SHOP_ARCHIVE_IMAGE_HOVER_EFFECT_OPTIONS = [
        'disabled', 'zoom-simple', 'fade-slow', 'appear-fast',
        'flip-horizontal', 'flip-vertical', 'fade-up', 'fade-down', 'fade-left',
        'fade-right', 'zoom-in', 'zoom-out', 'blur',
    ];
    private const SHOP_ARCHIVE_WIDGET_TOGGLE_BEHAVIOR_OPTIONS = ['default', 'hide-all', 'open-first'];
    private const SHOP_ARCHIVE_PRODUCT_SUBTITLE_OPTIONS = ['disabled', 'category', 'brand'];
    private const SHOP_ARCHIVE_SALE_BADGE_OPTIONS = ['default', 'percent', 'text-percent'];
    private const SHOP_ARCHIVE_CHECKOUT_STEPS_OPTIONS = ['disabled', 'horizontal', 'vertical'];

    // «فروشگاه ‹ تنظیمات برای هر نوشته».
    private const SHOP_SINGLE_LAYOUT_OPTIONS = ['default', 'reverse'];
    private const SHOP_SINGLE_LIVE_VISITORS_OPTIONS = ['disabled', 'viewers', 'cart-adds'];
    private const SHOP_SINGLE_DISABLE_FEATURES_OPTIONS = ['hover-zoom', 'lightbox', 'slider'];
    private const SHOP_SINGLE_PRODUCT_TABS_LAYOUT_OPTIONS = ['default', 'vertical', 'centered'];
    private const SHOP_SINGLE_SIZE_GUIDE_CONTENT_OPTIONS = ['disabled', 'size-guide-purchase'];
    private const SHOP_SINGLE_FAQ_CONTENT_OPTIONS = ['disabled', 'faq-purchase', 'questions'];
    private const SHOP_SINGLE_RELATED_ITEMS_COLUMNS_OPTIONS = ['disabled', 'col-2', 'col-3', 'col-4', 'col-5', 'col-6'];

    // «فروشگاه ‹ کاتالوگ محصول».
    private const SHOP_CATALOG_SHOP_VIEW_OPTIONS = ['products', 'categories', 'products-categories'];
    private const SHOP_CATALOG_CATEGORY_VIEW_OPTIONS = ['products', 'subcategories', 'products-subcategories'];
    private const SHOP_CATALOG_DEFAULT_SORT_OPTIONS = [
        'default', 'popular', 'featured', 'top-rated', 'relevance',
        'date-desc', 'date-asc', 'price-asc', 'price-desc',
        'discount-desc', 'discount-asc', 'title-asc', 'title-desc',
    ];

    // «فروشگاه ‹ تصاویر محصول».
    private const SHOP_IMAGES_CROP_MODE_OPTIONS = ['square', 'custom', 'none'];

    // «فروشگاه ‹ تسویه حساب».
    private const SHOP_CHECKOUT_FIELD_OPTIONS = ['hidden', 'optional', 'required'];

    private const STICKY_PAGE_TYPE_OPTIONS = [
        'disabled', 'main-sticky', 'topbar-sticky', 'bottombar-sticky', 'all-headers',
        'topbar-plus-main', 'bottombar-plus-main', 'topbar-plus-bottombar', 'custom',
    ];
    private const STICKY_PAGE_MOBILE_TYPE_OPTIONS = ['', 'sticky', 'smart-sticky'];
    // «سربرگ (موبایل)» ‹ «منوی کشویی Offcanvas زیرین» ‹ «حالت رنگ» — ۶
    // گزینه، عمداً یک ثابت جدا از `HEADER_SOCIAL_COLOR_MODES` (که ۵
    // گزینه و بدون «غیرفعال» است) چون این یکی گزینه‌ی «غیرفعال» هم داره.
    private const MOBILE_BELOW_COLOR_MODE_OPTIONS = ['default', 'disabled', 'primary', 'primary-bg', 'primary-hover', 'primary-bg-hover'];

    // «سربرگ ‹ سربرگ (تنظیمات بیشتر)» (Capture99) — سه دراپ‌داون افکت.
    private const MENU_HOVER_EFFECT_OPTIONS = [
        'default', 'rotate-up-1', 'rotate-up-2', 'rotate-down', 'rotate-right',
        'rotate-left', 'clock-rotate', 'zoom-in', 'zoom-out', 'glitch', 'neon',
    ];
    private const MENU_DROPDOWN_EFFECT_OPTIONS = [
        'default', 'fade-bottom', 'fade-top', 'fade-right', 'fade-left',
        'zoom-in', 'zoom-out', 'diagonal-left', 'diagonal-right',
        'open-bottom', 'open-left', 'open-right', 'fade', 'collapse',
    ];
    private const MENU_INNER_EFFECT_OPTIONS = [
        'default', 'fade-bottom', 'fade-top', 'fade-right', 'fade-left',
        'zoom-in', 'zoom-out', 'rotate-in', 'rotate-in-fade',
    ];
    // «ثابت (ناوبری موبایل)» (Capture100).
    private const MOBILE_NAV_ITEMS_TITLE_MODE_OPTIONS = ['disabled', 'block', 'inline'];
    private const MOBILE_NAV_EXPAND_ICON_POSITION_OPTIONS = ['1', '2', '3', '4', '5'];
    // «عنوان و راهنمای مسیر» (Capture103).
    private const TITLE_HEADER_POSITION_OPTIONS = [
        'default', 'before-title', 'after-title',
        'overlay-desktop', 'overlay-desktop-tablet', 'overlay-all',
    ];
    private const TITLE_TYPE_OPTIONS = [
        'default', 'disabled', 'title-breadcrumb',
        'custom-image', 'custom-shortcode', 'custom-page-content',
    ];
    private const TITLE_LOCATION_OPTIONS = [
        'default', 'title-only', 'title-above-content', 'breadcrumb-and-title',
        'title-right-breadcrumb-left', 'breadcrumb-only', 'breadcrumb-left',
        'breadcrumb-title-above-content', 'breadcrumb-plus-title-above',
    ];
    private const TITLE_HOME_TYPE_OPTIONS = ['icon', 'title'];
    private const TITLE_PARTICLES_SHAPE_OPTIONS = ['circle', 'square', 'triangle', 'star', 'polygon', 'line'];
    // «پاورقی ‹ ابزارک‌ها» (Capture264/105) — ۲۰ الگوی چیدمان کسری.
    private const FOOTER_WIDGETS_COLUMNS_OPTIONS = [
        '', 'full', 'half-half', 'two-third-third', 'third-two-third',
        'three-quarter-quarter', 'quarter-three-quarter', 'third-third-third',
        'quarter-half-quarter', 'half-quarter-quarter', 'quarter-quarter-half',
        'four6-one6-one6', 'one6-four6-one6', 'one6-one6-four6', 'quarter-x4',
        'fifth-x5', 'one6-one6-one6-three6', 'three6-one6-one6-one6',
        'two6-one6-one6-one6-one6', 'one6-one6-one6-one6-two6', 'sixth-x6',
    ];
    // «عنوان و راهنمای مسیر (جداکننده)» (Capture259) — ۶۵ کلید واقعی +
    // «disabled»؛ همین لیست، تک‌جا، هم این‌جا برای validation هم توی
    // `resources/js/bootstrap-customizer.js` (شیء `TITLE_DIVIDER_SHAPES`)
    // برای رسم واقعی وجود داره — عمداً دوبار نوشته شده (نه import مشترک)
    // چون این دو فایل runtime کاملاً جدا (PHP در برابر مرورگر) دارن.
    private const TITLE_DIVIDER_OPTIONS = [
        'disabled',
        'small-bump', 'sharp-bump', 'diagonal-rise', 'wave-basin', 'gentle-wave-1', 'gentle-wave-2',
        'flat-curve-1', 'flat-1', 'diagonal-fall', 'flat-2', 'flat-curve-2', 'zigzag-round',
        'zigzag-sharp', 'zigzag-wide', 'flat-3', 'arc-asymmetric', 'fine-teeth', 'flat-4',
        'flat-curve-3', 'tent-peak', 'double-peak', 'rolling-hills', 'jagged-small', 'flat-step-1',
        'layered-hills', 'mountain-range', 'jagged-scallop', 'noise-texture-1', 'wide-arc', 'comb-spikes',
        'flat-step-2', 'three-peaks', 'smooth-arc', 'single-peak', 'smooth-peak', 'smooth-hill',
        'flat-layered', 'skyline-texture', 'flat-wave-1', 'gentle-wave-3', 'camel-1', 'camel-2',
        'mountain-layered', 'flat-5', 'flat-wave-2', 'noise-fine', 'flat-6', 'diagonal-dip-left',
        'torn-step', 'flag-tear', 'flat-7', 'flat-8', 'dashed-edge', 'flat-9', 'diagonal-steep',
        'flat-10', 'flat-11', 'jagged-fine', 'diagonal-fall-2', 'flat-12', 'flat-tiny-wave',
        'flat-13', 'noise-texture-2', 'arc-dip', 'flat-tiny-peak',
    ];
    // «عنوان و راهنمای مسیر (جداکننده)» ‹ تنظیمات همون یک جداکننده‌ی
    // انتخاب‌شده (Capture104).
    private const TITLE_DIVIDER_TRANSFORM_OPTIONS = ['default', 'top', 'top-flip', 'bottom', 'bottom-flip'];


    private const PAGE_LOADING_EFFECTS = [
        'fade', 'bottom', 'top', 'left', 'right', 'circle',
        'center-h', 'center-v', 'polygon-1', 'polygon-2', 'polygon-3', 'polygon-4', 'polygon-5',
    ];
    /** «کل دلخواه» (custom، بدون فیلد محتوایی — overlay خالی) ۲۰۲۶-۱۰-۱۵ حذف شد؛ مقدار قدیمی ⇒ image (PageLoading::type). */
    private const PAGE_LOADING_TYPES = ['image', 'percentage'];

    // «Download» (نوع محتوای افزونه‌ی وردپرسی Easy Digital Downloads — در ArtaCMS وجود ندارد) ۲۰۲۶-۱۰-۱۵ حذف شد.
    private const SHARE_POST_TYPES = ['post', 'product', 'portfolio', 'page'];
    // ۲۰۲۶-۱۰-۱۵ (تصمیم کاربر): اینستاگرام/تیک‌تاک/آپارات/یوتیوب (امکان «اشتراک لینک» از وب ندارند — فقط صفحه‌ی اصلی‌شان
    // باز می‌شد) و Delicious (تعطیل از ۲۰۱۷) حذف شدند؛ `device` = پنجره‌ی اشتراک خودِ گوشی (navigator.share).
    // مقدارهای قدیمیِ ذخیره‌شده در shareIconsDefaults() کنار گذاشته می‌شوند تا انتشار با خطای اعتبارسنجی رد نشود.
    private const SHARE_ICONS = [
        'facebook', 'pinterest', 'whatsapp', 'telegram', 'twitter', 'reddit', 'linkedin', 'email', 'print', 'shortlink', 'device',
    ];
    private const SHARE_COLOR_MODES = ['disabled', 'primary', 'color', 'primary-hover', 'primary-bg', 'primary-bg-hover'];

    /**
     * «تنظیمات صفحه خانه» — دو حالت نمایش صفحه‌ی اول سایت.
     */
    private const HOME_DISPLAY_OPTIONS = ['latest-posts', 'static-page'];

    private const SEO_TAG_OPTIONS = ['h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'div'];

    /**
     * «سرعت و عملکرد» ‹ «اجزای تأخیر رندر» — (کلید => لیبل فارسی)، یک لیست
     * مرکزی به‌جای تکرار.
     */
    public const SPEED_DELAY_TOGGLES = [
        'mega_menu' => 'مگامنو',
        'logo_guide_text' => 'متن راهنمای لوگو',
        'offcanvas_widgets' => 'ابزارک‌های بوم خاموش',
        'header_search_form' => 'فرم جستجوی سربرگ',
        'header_hidden_panel' => 'پنل مخفی سربرگ',
        'footer_widgets' => 'ابزارک های پاورقی',
        'footer_bars' => 'نوارهای بالا و پایین پاورقی',
        'quick_contact_box' => 'جعبه تماس سریع',
        'mobile_sticky_nav' => 'ناوبری ثابت موبایل',
        'post_comments' => 'بخش نظرات پست‌ها',
        'related_posts' => 'بخش پست‌های مرتبط',
        'hidden_product_tabs' => 'تب های مخفی محصولات',
        'page_builder_elements_no_seo' => 'عناصر سازنده صفحه بدون سئو',
    ];

    /**
     * فیلدهای متنی «برچسب سفید» — هرکدام یک جای واقعی در پروژه (App\Support\WhiteLabel).
     * ۱۲ سوییچ «مخفی کردن …»، «تائیده گرفتن ادمین»، «لوگو صفحه خوش آمد گویی» و «توضیحات افزونه»
     * (کپی یک قالب وردپرسی؛ معادلی در ArtaCMS نداشتند) ۲۰۲۶-۱۰-۱۵ حذف شدند — Honest Gap، RULES.md ۴.۵.
     */
    private const WHITE_LABEL_TEXT_FIELDS = [
        'wl_theme_name', 'wl_theme_description',
        'wl_plugin_name',
        'wl_author_name', 'wl_author_link',
    ];
    /** فیلدهای آپلود «برچسب سفید» (آپلود واقعی فایل از ۲۰۲۶-۱۰-۱۹، نه data-URI — App\Support\WhiteLabel::storeMenuIcon/storeThemeImage). */
    private const WHITE_LABEL_IMAGE_FIELDS = ['wl_menu_icon', 'wl_theme_image'];

    public function edit(): View
    {
        // «سربرگ ‹ ثابت (سمت چسبان)» به دستور کاربر کلاً حذف شد (هیچ اثری روی سایت نداشت — ۲۰۲۶-۱۰-۱۶).
        $settings = [];
        // طبق قانون ۴.۸ RULES.md — منطق «رنگ‌ها و طرح‌ها» (عمومی ‹ رنگ‌ها و
        // طرح‌ها) به generalColorsDefaults() منتقل شده.
        $settings = array_merge($settings, $this->generalColorsDefaults());
        // طبق قانون ۴.۸ RULES.md — منطق «طرح‌بندی» (عمومی ‹ طرح‌بندی) به
        // generalLayoutDefaults() منتقل شده.
        $settings = array_merge($settings, $this->generalLayoutDefaults());
        // طبق قانون ۴.۸ RULES.md — منطق «CSS اضافی» به extraCssDefaults()
        // منتقل شده.
        $settings = array_merge($settings, $this->extraCssDefaults());
        // طبق قانون ۴.۸ RULES.md — منطق «صفحه خطا ۴۰۴» به page404Defaults()
        // منتقل شده.
        $settings = array_merge($settings, $this->page404Defaults());
        // طبق قانون ۴.۸ RULES.md — منطق «بارگذاری صفحه» به pageLoadingDefaults()
        // منتقل شده.
        $settings = array_merge($settings, $this->pageLoadingDefaults());
        // طبق قانون ۴.۸ RULES.md — منطق «آیکون‌های اشتراک‌گذاری» به
        // shareIconsDefaults() منتقل شده.
        $settings = array_merge($settings, $this->shareIconsDefaults());
        // طبق قانون ۴.۸ RULES.md — منطق «برچسب سفید» به whiteLabelDefaults()
        // منتقل شده.
        $settings = array_merge($settings, $this->whiteLabelDefaults());
        // طبق قانون ۴.۸ RULES.md — منطق «پیغام کوکی» به
        // cookieNoticeDefaults() منتقل شده.
        $settings = array_merge($settings, $this->cookieNoticeDefaults());
        // طبق قانون ۴.۱۰ RULES.md — منطق «کدهای دلخواه» به customCodesDefaults() منتقل شده.
        $settings = array_merge($settings, $this->customCodesDefaults());
        // طبق قانون ۴.۸ RULES.md — منطق «برچسب‌های سئو و عنوان» به
        // seoLabelsDefaults() منتقل شده.
        $settings = array_merge($settings, $this->seoLabelsDefaults());
        // طبق قانون ۴.۸ RULES.md — منطق «سرعت و عملکرد» به
        // speedPerformanceDefaults() منتقل شده.
        $settings = array_merge($settings, $this->speedPerformanceDefaults());
        // طبق قانون ۴.۱۰ RULES.md — منطق «تایپوگرافی» به typographyDefaults() منتقل شده.
        $settings = array_merge($settings, $this->typographyDefaults());
        // طبق قانون ۴.۸ RULES.md — معادل $settings «سربرگ ‹ لوگو» به
        // headerLogoDefaults() منتقل شده.
        $settings = array_merge($settings, $this->headerLogoDefaults());
        // طبق قانون ۴.۱۰ RULES.md — $settings «سربرگ ‹ سربرگ (الگوی دلخواه)» در headerPatternDefaults().
        $settings = array_merge($settings, $this->headerPatternDefaults());
        // طبق قانون ۴.۱۰ RULES.md — $settings «پاورقی ‹ پاورقی (الگوی دلخواه)» در footerPatternDefaults().
        $settings = array_merge($settings, $this->footerPatternDefaults());
        // طبق قانون ۴.۱۰ RULES.md — $settings «سربرگ ‹ سربرگ (چسبان)» در headerStickyDefaults().
        $settings = array_merge($settings, $this->headerStickyDefaults());
        // طبق قانون ۴.۱۰ RULES.md — $settings «سربرگ ‹ سربرگ (نوار بالا)» در headerTopbarDefaults().
        $settings = array_merge($settings, $this->headerTopbarDefaults());
        // طبق قانون ۴.۱۰ RULES.md — $settings «سربرگ ‹ سربرگ (اصلی)» در headerMainDefaults().
        $settings = array_merge($settings, $this->headerMainDefaults());
        // طبق قانون ۴.۱۰ RULES.md — $settings «سربرگ ‹ سربرگ (نوار پائین)» در headerBottomDefaults().
        $settings = array_merge($settings, $this->headerBottomDefaults());
        // طبق قانون ۴.۱۰ RULES.md — $settings «پاورقی ‹ پاورقی (نوار بالا)» در footerTopDefaults().
        $settings = array_merge($settings, $this->footerTopDefaults());
        // طبق قانون ۴.۱۰ RULES.md — $settings «پاورقی ‹ پاورقی (نوار پائین)» در footerBottomDefaults().
        $settings = array_merge($settings, $this->footerBottomDefaults());
        // طبق قانون ۴.۱۰ RULES.md — $settings «سربرگ ‹ سربرگ (موبایل)» در headerMobileDefaults().
        $settings = array_merge($settings, $this->headerMobileDefaults());
        // طبق قانون ۴.۱۰ RULES.md — $settings «سربرگ ‹ سربرگ (تنظیمات بیشتر)» در headerExtraDefaults().
        $settings = array_merge($settings, $this->headerExtraDefaults());
        // طبق قانون ۴.۱۰ RULES.md — $settings «سربرگ ‹ ثابت (ناوبری موبایل)» در headerMobileNavDefaults().
        $settings = array_merge($settings, $this->headerMobileNavDefaults());
        // طبق قانون ۴.۱۰ RULES.md — $settings «سربرگ ‹ عنوان و راهنمای مسیر» در headerTitleBreadcrumbDefaults().
        $settings = array_merge($settings, $this->headerTitleBreadcrumbDefaults());
        // طبق قانون ۴.۱۰ RULES.md — $settings «سربرگ ‹ عنوان و راهنمای مسیر (جداکننده)» در headerTitleDividerDefaults().
        $settings = array_merge($settings, $this->headerTitleDividerDefaults());
        // طبق قانون ۴.۱۰ RULES.md — $settings «پاورقی ‹ پاورقی (جداکننده)» در footerDividerDefaults().
        $settings = array_merge($settings, $this->footerDividerDefaults());
        // طبق قانون ۴.۱۰ RULES.md — $settings «پاورقی ‹ ابزارک‌ها» در footerWidgetsDefaults().
        $settings = array_merge($settings, $this->footerWidgetsDefaults());
        // طبق قانون ۴.۱۰ RULES.md — $settings «پاورقی ‹ پاورقی (تنظیمات بیشتر)» در footerExtraDefaults().
        $settings = array_merge($settings, $this->footerExtraDefaults());
        // طبق قانون ۴.۱۰ RULES.md — $settings «وبلاگ ‹ تنظیمات بایگانی» در blogArchiveDefaults().
        $settings = array_merge($settings, $this->blogArchiveDefaults());
        // طبق قانون ۴.۱۰ RULES.md — $settings «وبلاگ ‹ تنظیمات برای هر نوشته» در blogSingleSettingsDefaults().
        $settings = array_merge($settings, $this->blogSingleSettingsDefaults());
        // طبق قانون ۴.۱۰ RULES.md — $settings «وبلاگ ‹ صفحه جستجو» در blogSearchDefaults().
        $settings = array_merge($settings, $this->blogSearchDefaults());
        // طبق قانون ۴.۱۰ RULES.md — $settings «پروژه‌ها ‹ تنظیمات بایگانی» در projectArchiveSettingsDefaults().
        $settings = array_merge($settings, $this->projectArchiveSettingsDefaults());
        // طبق قانون ۴.۱۰ RULES.md — $settings «پروژه‌ها ‹ تنظیمات برای هر نوشته» در projectSingleSettingsDefaults().
        $settings = array_merge($settings, $this->projectSingleSettingsDefaults());
        // طبق قانون ۴.۱۰ RULES.md — $settings «پروژه‌ها ‹ طرح‌ها برای هر نوشته» در projectSingleStylingDefaults().
        $settings = array_merge($settings, $this->projectSingleStylingDefaults());
        // طبق قانون ۴.۸ RULES.md — منطق فروشگاه به shopArchiveSettings() منتقل شده.
        $settings = array_merge($settings, $this->shopArchiveSettings());
        // طبق قانون ۴.۸ RULES.md — منطق «هویت سایت» به siteIdentityDefaults() منتقل شده.
        $settings = array_merge($settings, $this->siteIdentityDefaults());
        // طبق قانون ۴.۱۰ RULES.md — $settings «سربرگ ‹ شبکه‌های اجتماعی» در headerSocialDefaults().
        $settings = array_merge($settings, $this->headerSocialDefaults());

        // طبق قانون ۴.۸ RULES.md — منطق «تنظیمات صفحه خانه» به homeSettingsDefaults() منتقل شده.
        $settings = array_merge($settings, $this->homeSettingsDefaults());

        // «ابزارک‌ها ‹ منوی دلخواه» — دراپ‌داون «منو» طبق پاسخ صریح کاربر
        // یک لیست پویا از فهرست‌های واقعیِ جدول `menus` است (نه یک لیست
        // ثابت جای‌گیرنده).
        $settings['custom_menus'] = Menu::orderBy('name')->get(['id', 'name']);

        // «ابزارک‌ها ‹ فیلتر کردن محصولات بر اساس صفت» — دراپ‌داون «خاصیت» = ویژگی‌های
        // واقعی «ویژگی‌های محصول» (جدول ماژول Shop؛ بدون ماژول/جدول ⇒ لیست خالی).
        $settings['product_attributes'] = \Illuminate\Support\Facades\Schema::hasTable('product_attributes')
            ? \Modules\Shop\Models\ProductAttribute::orderBy('order_column')->orderBy('id')->get(['id', 'name'])
            : collect();

        // پاپ‌آپ عمومی استایل («GSE») — هر هدف رشته‌ی JSON خام (یا '{}'
        // وقتی هنوز چیزی ذخیره نشده)، مستقیم به JS پاس داده می‌شه تا
        // خودش parse کنه.
        foreach (self::GSE_STYLE_KEYS as $key) {
            $settings[$key] = Setting::get('bootstrap_theme_' . $key, '{}');
        }

        // «سربرگ ‹ سربرگ (الگوی دلخواه)» — هر ۳ دراپ‌داون (انتخاب سربرگ/
        // تبلت‌وموبایل/چسبان دلخواه) از همون دو گروه واقعی صفحات پر
        // می‌شن: «کتابخانه المنتور» = صفحاتی که واقعاً با آرت‌منتور
        // ساخته شدن (`config` غیرخالی)، منهای دو صفحه‌ی داخلیِ
        // Header/Footer Builder (`__header__`/`__footer__` که برای
        // انتخاب دستی معنی ندارن)؛ «برگه‌ها» = بقیه‌ی صفحات (بدون
        // `config`، یعنی محتوای متنی ساده).
        // «slug» هم اضافه شد (قبلاً فقط id/title) — برای اینکه پیش‌نمایش
        // زنده‌ی «فروشگاه ‹ تسویه حساب» بتونه href واقعی صفحه‌ی انتخاب‌شده
        // (حریم خصوصی/شرایط و ضوابط) رو سمت کلاینت بسازه، بدون round-trip.
        // «status» (۲۰۲۶-۱۰-۱۶، تصمیم کاربر): برگه‌ی پیش‌نویس روی سایت رندر نمی‌شه (PatternPage فقط منتشرشده)
        // ⇒ دراپ‌داون‌ها کنار نامش «(پیش‌نویس)» نشون می‌دن ($renderPatternOptions / renderPatternOptionsJs).
        $settings['header_pattern_pages'] = Page::whereNotNull('config')
            ->whereNotIn('slug', ['__header__', '__footer__'])
            ->orderBy('title')
            ->get(['id', 'title', 'slug', 'status']);
        $settings['header_pattern_plain_pages'] = Page::whereNull('config')
            ->orderBy('title')
            ->get(['id', 'title', 'slug', 'status']);

        return view('admin.themes.bootstrap-customizer', compact('settings'));
    }

    public function update(Request $request): JsonResponse
    {
        $rules = [];
        // طبق قانون ۴.۸ RULES.md — معادل $rules «رنگ‌ها و طرح‌ها» (عمومی ‹
        // رنگ‌ها و طرح‌ها) به generalColorsRules() منتقل شده.
        $rules = array_merge($rules, $this->generalColorsRules());
        // طبق قانون ۴.۸ RULES.md — معادل $rules «طرح‌بندی» (عمومی ‹
        // طرح‌بندی) به generalLayoutRules() منتقل شده.
        $rules = array_merge($rules, $this->generalLayoutRules());
        // طبق قانون ۴.۸ RULES.md — معادل $rules «CSS اضافی» به extraCssRules()
        // منتقل شده.
        $rules = array_merge($rules, $this->extraCssRules());
        // طبق قانون ۴.۸ RULES.md — معادل $rules «صفحه خطا ۴۰۴» به
        // page404Rules() منتقل شده.
        $rules = array_merge($rules, $this->page404Rules());
        // طبق قانون ۴.۸ RULES.md — معادل $rules «بارگذاری صفحه» به
        // pageLoadingRules() منتقل شده.
        $rules = array_merge($rules, $this->pageLoadingRules());
        // طبق قانون ۴.۸ RULES.md — معادل $rules «آیکون‌های اشتراک‌گذاری» به
        // shareIconsRules() منتقل شده.
        $rules = array_merge($rules, $this->shareIconsRules());
        // طبق قانون ۴.۸ RULES.md — معادل $rules «برچسب سفید» به
        // whiteLabelRules() منتقل شده.
        $rules = array_merge($rules, $this->whiteLabelRules());
        // طبق قانون ۴.۸ RULES.md — معادل $rules «پیغام کوکی» به
        // cookieNoticeRules() منتقل شده.
        $rules = array_merge($rules, $this->cookieNoticeRules());
        // طبق قانون ۴.۱۰ RULES.md — معادل $rules «کدهای دلخواه» به customCodesRules() منتقل شده.
        $rules = array_merge($rules, $this->customCodesRules());
        // طبق قانون ۴.۸ RULES.md — معادل $rules «برچسب‌های سئو و عنوان»
        // به seoLabelsRules() منتقل شده.
        $rules = array_merge($rules, $this->seoLabelsRules());
        // طبق قانون ۴.۸ RULES.md — معادل $rules «سرعت و عملکرد» به
        // speedPerformanceRules() منتقل شده.
        $rules = array_merge($rules, $this->speedPerformanceRules());
        // طبق قانون ۴.۸ RULES.md — معادل $rules «تایپوگرافی» به typographyRules() منتقل شده.
        $rules = array_merge($rules, $this->typographyRules());
        // طبق قانون ۴.۸ RULES.md — معادل $rules «سربرگ ‹ لوگو» به
        // headerLogoRules() منتقل شده.
        $rules = array_merge($rules, $this->headerLogoRules());
        // طبق قانون ۴.۱۰ RULES.md — $rules «سربرگ ‹ سربرگ (الگوی دلخواه)» در headerPatternRules().
        $rules = array_merge($rules, $this->headerPatternRules());
        // طبق قانون ۴.۱۰ RULES.md — $rules «پاورقی ‹ پاورقی (الگوی دلخواه)» در footerPatternRules().
        $rules = array_merge($rules, $this->footerPatternRules());
        // طبق قانون ۴.۱۰ RULES.md — $rules «سربرگ ‹ سربرگ (چسبان)» در headerStickyRules().
        $rules = array_merge($rules, $this->headerStickyRules());
        // طبق قانون ۴.۱۰ RULES.md — $rules «سربرگ ‹ سربرگ (نوار بالا)» در headerTopbarRules().
        $rules = array_merge($rules, $this->headerTopbarRules());
        // طبق قانون ۴.۱۰ RULES.md — $rules «سربرگ ‹ سربرگ (اصلی)» در headerMainRules().
        $rules = array_merge($rules, $this->headerMainRules());
        // طبق قانون ۴.۱۰ RULES.md — $rules «سربرگ ‹ سربرگ (نوار پائین)» در headerBottomRules().
        $rules = array_merge($rules, $this->headerBottomRules());
        // طبق قانون ۴.۱۰ RULES.md — $rules «پاورقی ‹ پاورقی (نوار بالا)» در footerTopRules().
        $rules = array_merge($rules, $this->footerTopRules());
        // طبق قانون ۴.۱۰ RULES.md — $rules «پاورقی ‹ پاورقی (نوار پائین)» در footerBottomRules().
        $rules = array_merge($rules, $this->footerBottomRules());
        // طبق قانون ۴.۱۰ RULES.md — $rules «سربرگ ‹ سربرگ (موبایل)» در headerMobileRules().
        $rules = array_merge($rules, $this->headerMobileRules());
        // طبق قانون ۴.۱۰ RULES.md — $rules «سربرگ ‹ سربرگ (تنظیمات بیشتر)» در headerExtraRules().
        $rules = array_merge($rules, $this->headerExtraRules());
        // طبق قانون ۴.۱۰ RULES.md — $rules «سربرگ ‹ ثابت (ناوبری موبایل)» در headerMobileNavRules().
        $rules = array_merge($rules, $this->headerMobileNavRules());
        // طبق قانون ۴.۱۰ RULES.md — $rules «سربرگ ‹ عنوان و راهنمای مسیر» در headerTitleBreadcrumbRules().
        $rules = array_merge($rules, $this->headerTitleBreadcrumbRules());
        // طبق قانون ۴.۱۰ RULES.md — $rules «سربرگ ‹ عنوان و راهنمای مسیر (جداکننده)» در headerTitleDividerRules().
        $rules = array_merge($rules, $this->headerTitleDividerRules());
        // طبق قانون ۴.۱۰ RULES.md — $rules «پاورقی ‹ پاورقی (جداکننده)» در footerDividerRules().
        $rules = array_merge($rules, $this->footerDividerRules());
        // طبق قانون ۴.۱۰ RULES.md — $rules «پاورقی ‹ ابزارک‌ها» در footerWidgetsRules().
        $rules = array_merge($rules, $this->footerWidgetsRules());
        // طبق قانون ۴.۱۰ RULES.md — $rules «پاورقی ‹ پاورقی (تنظیمات بیشتر)» در footerExtraRules().
        $rules = array_merge($rules, $this->footerExtraRules());
        // طبق قانون ۴.۱۰ RULES.md — $rules «وبلاگ ‹ تنظیمات بایگانی» در blogArchiveRules().
        $rules = array_merge($rules, $this->blogArchiveRules());
        // طبق قانون ۴.۱۰ RULES.md — $rules «وبلاگ ‹ تنظیمات برای هر نوشته» در blogSingleSettingsRules().
        $rules = array_merge($rules, $this->blogSingleSettingsRules());
        // طبق قانون ۴.۱۰ RULES.md — $rules «وبلاگ ‹ صفحه جستجو» در blogSearchRules().
        $rules = array_merge($rules, $this->blogSearchRules());
        // طبق قانون ۴.۱۰ RULES.md — $rules «پروژه‌ها ‹ تنظیمات بایگانی» در projectArchiveSettingsRules().
        $rules = array_merge($rules, $this->projectArchiveSettingsRules());
        // طبق قانون ۴.۱۰ RULES.md — $rules «پروژه‌ها ‹ تنظیمات برای هر نوشته» در projectSingleSettingsRules().
        $rules = array_merge($rules, $this->projectSingleSettingsRules());
        // طبق قانون ۴.۱۰ RULES.md — $rules «پروژه‌ها ‹ طرح‌ها برای هر نوشته» در projectSingleStylingRules().
        $rules = array_merge($rules, $this->projectSingleStylingRules());
        // طبق قانون ۴.۸ RULES.md — منطق فروشگاه به shopArchiveRules() منتقل شده.
        $rules = array_merge($rules, $this->shopArchiveRules());
        // طبق قانون ۴.۸ RULES.md — معادل $rules «هویت سایت» به siteIdentityRules() منتقل شده.
        $rules = array_merge($rules, $this->siteIdentityRules());
        // طبق قانون ۴.۱۰ RULES.md — $rules «سربرگ ‹ شبکه‌های اجتماعی» در headerSocialRules().
        $rules = array_merge($rules, $this->headerSocialRules());
        // طبق قانون ۴.۸ RULES.md — معادل $rules «تنظیمات صفحه خانه» به homeSettingsRules() منتقل شده.
        $rules = array_merge($rules, $this->homeSettingsRules());
        // ساختار داخلی هر هدف سمت کلاینت (bootstrap-customizer.js) ساخته
        // می‌شه، دقیقاً مطابق newPartStyleDefault()ی ArtMentor (با
        // normal/hover) — سمت سرور فقط یک JSON معتبر ازش می‌خوایم،
        // اعتبارسنجی فیلد به فیلدش کار bs_global_style_css() است که
        // موقع رندر واقعی صدا زده می‌شه، نه اینجا.
        foreach (self::GSE_STYLE_KEYS as $key) {
            $rules[$key] = ['nullable', 'array'];
        }
        $data = $request->validate($rules);

        // ستون settings.value از نوع TEXT است (~۶۵٬۵۳۵ بایت): فیلدهای آرایه‌ای (آیتم‌های ناوبری موبایل، شبکه‌های اجتماعی،
        // المان‌های نوار سربرگ و…) که تصویر data-URI دارند ممکن است از سقف بگذرند → رد می‌شوند، نه اینکه خاموش truncate/۵۰۰ شوند
        foreach ($data as $key => $value) {
            if (is_array($value) && strlen((string) json_encode($value, JSON_UNESCAPED_UNICODE)) > 60000) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    $key => 'حجم داده‌ی «' . $key . '» بیش از حد مجاز است (معمولاً به‌خاطر تصویر بارگذاری‌شده‌ی بزرگ). از تصویر کوچک‌تر (زیر ۴۰ کیلوبایت) یا آدرس مستقیم استفاده کنید.',
                ]);
            }
        }

        // طبق قانون ۴.۸ RULES.md — منطق واقعیِ ذخیره‌سازی «رنگ‌ها و طرح‌ها»
        // (عمومی ‹ رنگ‌ها و طرح‌ها) به applyGeneralColorsSettings() منتقل شده.
        $this->applyGeneralColorsSettings($data);
        // طبق قانون ۴.۸ RULES.md — منطق واقعیِ ذخیره‌سازی «CSS اضافی» به
        // applyExtraCssSettings() منتقل شده.
        $this->applyExtraCssSettings($data);
        // «فقط تغییرات» (۲۰۲۶-۱۰-۱۶): قبلاً هر کلید طرحِ نیومده با [] بازنویسی (پاک) می‌شد؛ حالا فقط کلیدهای اومده
        foreach (self::GSE_STYLE_KEYS as $key) {
            if (array_key_exists($key, $data)) {
                Setting::set('bootstrap_theme_' . $key, json_encode($data[$key] ?? [], JSON_UNESCAPED_UNICODE));
            }
        }
        // طبق قانون ۴.۸ RULES.md — منطق واقعیِ ذخیره‌سازی «طرح‌بندی» (عمومی ‹
        // طرح‌بندی) به applyGeneralLayoutSettings() منتقل شده.
        $this->applyGeneralLayoutSettings($data);
        // طبق قانون ۴.۸ RULES.md — منطق واقعیِ ذخیره‌سازی «بارگذاری صفحه» به
        // applyPageLoadingSettings() منتقل شده.
        $this->applyPageLoadingSettings($data);
        // طبق قانون ۴.۸ RULES.md — منطق واقعیِ ذخیره‌سازی «صفحه خطا ۴۰۴» به
        // applyPage404Settings() منتقل شده.
        $this->applyPage404Settings($data);
        // طبق قانون ۴.۸ RULES.md — منطق واقعیِ ذخیره‌سازی «آیکون‌های
        // اشتراک‌گذاری» به applyShareIconsSettings() منتقل شده.
        $this->applyShareIconsSettings($data);
        // طبق قانون ۴.۸ RULES.md — منطق واقعیِ ذخیره‌سازی «برچسب سفید» به
        // applyWhiteLabelSettings() منتقل شده (شامل رفع باگ واقعی خالی‌نشدن
        // فیلدهای متنی/تصویری — جزئیات در خودِ متد).
        $this->applyWhiteLabelSettings($data);
        // طبق قانون ۴.۸ RULES.md — منطق واقعیِ ذخیره‌سازی «پیغام کوکی» به
        // applyCookieNoticeSettings() منتقل شده.
        $this->applyCookieNoticeSettings($data);
        // طبق قانون ۴.۱۰ RULES.md — منطق واقعیِ ذخیره‌سازی «کدهای دلخواه» به applyCustomCodesSettings() منتقل شده.
        $this->applyCustomCodesSettings($data);
        // طبق قانون ۴.۸ RULES.md — منطق واقعیِ ذخیره‌سازی «برچسب‌های سئو
        // و عنوان» به applySeoLabelsSettings() منتقل شده (شامل رفع باگ
        // واقعی خالی‌نشدن «توضیحات کوتاه»/«کلید واژه‌ها» — جزئیات در
        // خودِ متد).
        $this->applySeoLabelsSettings($data);
        // طبق قانون ۴.۸ RULES.md — منطق واقعیِ ذخیره‌سازی «سرعت و عملکرد»
        // به applySpeedPerformanceSettings() منتقل شده.
        $this->applySpeedPerformanceSettings($data);
        // طبق قانون ۴.۸ RULES.md — منطق واقعیِ ذخیره‌سازی «تایپوگرافی» به applyTypographySettings() منتقل شده.
        $this->applyTypographySettings($data);
        // طبق قانون ۴.۸ RULES.md — منطق واقعیِ ذخیره‌سازی «سربرگ ‹ لوگو»
        // به applyHeaderLogoSettings() منتقل شده (شامل رفع باگ واقعی
        // خالی‌نشدن «لوگو»/«لوگوی جایگزین» — جزئیات در خودِ متد).
        $this->applyHeaderLogoSettings($data);
        // طبق قانون ۴.۱۰ RULES.md — ذخیره‌ی «سربرگ ‹ سربرگ (الگوی دلخواه)» در applyHeaderPatternSettings().
        $this->applyHeaderPatternSettings($data);
        // طبق قانون ۴.۱۰ RULES.md — ذخیره‌ی «پاورقی ‹ پاورقی (الگوی دلخواه)» در applyFooterPatternSettings().
        $this->applyFooterPatternSettings($data);
        // طبق قانون ۴.۱۰ RULES.md — ذخیره‌ی «سربرگ ‹ سربرگ (چسبان)» در applyHeaderStickySettings().
        $this->applyHeaderStickySettings($data);
        foreach (['header_topbar_left', 'header_topbar_center', 'header_topbar_right', 'header_main_left', 'header_main_center', 'header_main_right', 'header_bottom_left', 'header_bottom_center', 'header_bottom_right', 'mobile_header_left', 'mobile_header_center', 'mobile_header_right', 'footer_top_left', 'footer_top_center', 'footer_top_right', 'footer_bottom_left', 'footer_bottom_center', 'footer_bottom_right'] as $zoneKey) {
            if (isset($data[$zoneKey])) {
                Setting::set('bootstrap_theme_' . $zoneKey, json_encode($data[$zoneKey], JSON_UNESCAPED_UNICODE));
            }
        }
        // طبق قانون ۴.۱۰ RULES.md — ذخیره‌ی «سربرگ ‹ سربرگ (موبایل)» در applyHeaderMobileSettings().
        $this->applyHeaderMobileSettings($data);
        // طبق قانون ۴.۱۰ RULES.md — ذخیره‌ی «سربرگ ‹ سربرگ (تنظیمات بیشتر)» در applyHeaderExtraSettings().
        $this->applyHeaderExtraSettings($data);
        // طبق قانون ۴.۱۰ RULES.md — ذخیره‌ی «سربرگ ‹ ثابت (ناوبری موبایل)» در applyHeaderMobileNavSettings().
        $this->applyHeaderMobileNavSettings($data);
        // طبق قانون ۴.۱۰ RULES.md — ذخیره‌ی «سربرگ ‹ عنوان و راهنمای مسیر» در applyHeaderTitleBreadcrumbSettings().
        $this->applyHeaderTitleBreadcrumbSettings($data);
        // طبق قانون ۴.۱۰ RULES.md — ذخیره‌ی «سربرگ ‹ عنوان و راهنمای مسیر (جداکننده)» در applyHeaderTitleDividerSettings().
        $this->applyHeaderTitleDividerSettings($data);
        // طبق قانون ۴.۱۰ RULES.md — ذخیره‌ی «پاورقی ‹ پاورقی (جداکننده)» در applyFooterDividerSettings().
        $this->applyFooterDividerSettings($data);
        // طبق قانون ۴.۱۰ RULES.md — ذخیره‌ی «پاورقی ‹ ابزارک‌ها» در applyFooterWidgetsSettings().
        $this->applyFooterWidgetsSettings($data);
        // طبق قانون ۴.۱۰ RULES.md — ذخیره‌ی «پاورقی ‹ پاورقی (تنظیمات بیشتر)» در applyFooterExtraSettings().
        $this->applyFooterExtraSettings($data);
        // طبق قانون ۴.۱۰ RULES.md — ذخیره‌ی «وبلاگ ‹ تنظیمات بایگانی» در applyBlogArchiveSettings().
        $this->applyBlogArchiveSettings($data);
        // طبق قانون ۴.۱۰ RULES.md — ذخیره‌ی «وبلاگ ‹ تنظیمات برای هر نوشته» در applyBlogSingleSettings().
        $this->applyBlogSingleSettings($data);
        // طبق قانون ۴.۱۰ RULES.md — ذخیره‌ی «وبلاگ ‹ صفحه جستجو» در applyBlogSearchSettings().
        $this->applyBlogSearchSettings($data);
        // طبق قانون ۴.۱۰ RULES.md — ذخیره‌ی «پروژه‌ها ‹ تنظیمات بایگانی» در applyProjectArchiveSettingsSettings().
        $this->applyProjectArchiveSettingsSettings($data);
        // طبق قانون ۴.۱۰ RULES.md — ذخیره‌ی «پروژه‌ها ‹ تنظیمات برای هر نوشته» در applyProjectSingleSettings().
        $this->applyProjectSingleSettings($data);
        // طبق قانون ۴.۱۰ RULES.md — ذخیره‌ی «پروژه‌ها ‹ طرح‌ها برای هر نوشته» در applyProjectSingleStyling().
        $this->applyProjectSingleStyling($data);
        // طبق قانون ۴.۸ RULES.md — منطق فروشگاه به applyShopArchiveSettings() منتقل شده.
        $this->applyShopArchiveSettings($data);
        // طبق قانون ۴.۸ RULES.md — منطق واقعیِ ذخیره‌سازی «هویت سایت» به applySiteIdentitySettings() منتقل شده.
        $this->applySiteIdentitySettings($data);
        // طبق قانون ۴.۱۰ RULES.md — ذخیره‌ی «سربرگ ‹ شبکه‌های اجتماعی» در applyHeaderSocialSettings().
        $this->applyHeaderSocialSettings($data);
        // طبق قانون ۴.۸ RULES.md — منطق واقعیِ ذخیره‌سازی «تنظیمات صفحه خانه» به applyHomeSettings() منتقل شده.
        $this->applyHomeSettings($data);

        return response()->json(['success' => true, 'message' => 'تغییرات منتشر شد.']);
    }

    /**
     * طبق قانون ۴.۸ RULES.md — منطق «تنظیمات صفحه خانه» (Capture163) در
     * $settings (هدف edit()) به این متد خصوصی استخراج شده — دقیقاً معادل
     * «Reading Settings»ی وردپرس: نمایش صفحه‌ی اول یا آخرین‌نوشته‌ها یا
     * یک برگه‌ی ایستا. چون این پروژه (برخلاف وردپرس) هیچ برگه‌ی
     * seed‌شده‌ای با نام «خانه»/«وبلاگ» نداره، مقدار پیش‌فرض دو دراپ‌داون
     * خالی (`''` = «~ انتخاب ~») می‌مونه — نه یک برگه‌ی جعلی؛ کاربر باید
     * طبق متن راهنمای بالای همین صفحه اول دو برگه‌ی واقعی بسازه، بعد از
     * همین‌جا انتخابشون کنه (audit کامل + تست end-to-end — ۲۰۲۶-۱۰-۰۴).
     */
    private function homeSettingsDefaults(): array
    {
        $settings = [];
        $settings['home_display'] = Setting::get('bootstrap_theme_home_display', 'static-page');
        $settings['home_front_page'] = Setting::get('bootstrap_theme_home_front_page', '');
        $settings['home_posts_page'] = Setting::get('bootstrap_theme_home_posts_page', '');
        // لیست واقعی برگه‌ها برای هر دو دراپ‌داون — یک لیست تخت و مشترک
        // (نه دو گروهِ «کتابخانه المنتور/برگه‌ها» مثل «سربرگ ‹ الگوی
        // دلخواه»، چون اینجا فرقی نمی‌کنه صفحه چطور ساخته شده)؛ صفحات
        // داخلیِ Header/Footer Builder و آیتم‌های لوپ (که برای انتخاب
        // دستیِ کاربر معنی ندارن) از لیست کنار گذاشته می‌شن.
        $settings['home_pages'] = Page::whereNotIn('slug', ['__header__', '__footer__'])
            ->where('slug', 'not like', '\_\_loop-item-%')
            ->orderBy('title')
            ->get(['id', 'title']);
        return $settings;
    }

    /**
     * طبق قانون ۴.۸ RULES.md — معادل $rules «تنظیمات صفحه خانه» (هدف
     * update()). مقدار دراپ‌داون‌ها یا رشته‌ی خالی («انتخاب نشده») یا
     * `page:{id}` (شناسه‌ی واقعی یک برگه)، دقیقاً همون قرارداد
     * `header_pattern_select` (بدون سنتینل `default`، چون اینجا معنی
     * «پیش‌فرض واقعی» نداره — فقط «انتخاب نشده»).
     */
    private function homeSettingsRules(): array
    {
        $rules = [];
        $rules['home_display'] = ['nullable', 'string', 'in:' . implode(',', self::HOME_DISPLAY_OPTIONS)];
        $rules['home_front_page'] = ['nullable', 'string', 'regex:/^(|page:\d+)$/'];
        $rules['home_posts_page'] = ['nullable', 'string', 'regex:/^(|page:\d+)$/'];
        return $rules;
    }

    /**
     * طبق قانون ۴.۸ RULES.md — منطق واقعیِ ذخیره‌سازی (Setting::set)
     * «تنظیمات صفحه خانه» در update().
     */
    private function applyHomeSettings(array $data): void
    {
        if (!empty($data['home_display'])) {
            Setting::set('bootstrap_theme_home_display', $data['home_display']);
        }
        if (array_key_exists('home_front_page', $data)) {
            Setting::set('bootstrap_theme_home_front_page', $data['home_front_page'] ?? '');
        }
        if (array_key_exists('home_posts_page', $data)) {
            Setting::set('bootstrap_theme_home_posts_page', $data['home_posts_page'] ?? '');
        }
    }

    /**
     * طبق قانون ۴.۸ RULES.md — معادل $settings «رنگ‌ها و طرح‌ها» (هدف
     * edit()) به این متد خصوصی استخراج شده. audit کامل + تست end-to-end
     * واقعی (۲۰۲۶-۱۰-۰۴) تأیید کرد «رنگ پایه»/«رنگ دوم»/«حالت تیره» واقعاً
     * روی iframe پیش‌نمایش و سایت منتشرشده اعمال می‌شن (متغیرهای CSS
     * `--bs-primary`/`--bs-secondary` و `data-bs-theme` در
     * `resources/themes/bootstrap-classic/views/layouts/app.blade.php`).
     * ۱۱ کاشی پاپ‌آپ GSE این صفحه («استایل کلی سایت»/«نوار کناری و
     * ابزارک‌ها») از طریق self::GSE_STYLE_KEYS به‌صورت عمومی/مشترک بین
     * همه‌ی بخش‌های این کنترلر مدیریت می‌شن، نه این‌جا (جزئیات کامل در
     * CHANGELOG-ARCHIVE.md).
     */
    private function generalColorsDefaults(): array
    {
        return [
            'primary_color'   => Setting::get('bootstrap_theme_primary_color', self::DEFAULT_PRIMARY_COLOR),
            'secondary_color' => Setting::get('bootstrap_theme_secondary_color', self::DEFAULT_SECONDARY_COLOR),
            // Setting::set() هیچ‌وقت ستون type رو نمی‌نویسه، پس مقدار boolean
            // همیشه به‌صورت رشته‌ی خام ('1'/'0'/'true'/...) برمی‌گرده — باید
            // صریح با filter_var تبدیل بشه، نه اعتماد به cast خودکار مدل.
            'dark_mode'       => filter_var(Setting::get('bootstrap_theme_dark_mode', false), FILTER_VALIDATE_BOOLEAN),
        ];
    }

    /**
     * طبق قانون ۴.۸ RULES.md — معادل $rules «رنگ‌ها و طرح‌ها» (هدف
     * update()).
     */
    private function generalColorsRules(): array
    {
        return [
            // «فقط تغییرات» (۲۰۲۶-۱۰-۱۶): پنل فقط کلیدهای تغییرکرده رو می‌فرسته ⇒ sometimes (اگه بیاد، همون اعتبارسنجی قبلی)
            'primary_color'   => ['sometimes', 'required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'secondary_color' => ['sometimes', 'required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'dark_mode'       => ['sometimes', 'required', 'boolean'],
        ];
    }

    /**
     * طبق قانون ۴.۸ RULES.md — منطق واقعیِ ذخیره‌سازی (Setting::set)
     * «رنگ‌ها و طرح‌ها» در update().
     */
    private function applyGeneralColorsSettings(array $data): void
    {
        if (array_key_exists('primary_color', $data)) {
            Setting::set('bootstrap_theme_primary_color', strtolower($data['primary_color']));
        }
        if (array_key_exists('secondary_color', $data)) {
            Setting::set('bootstrap_theme_secondary_color', strtolower($data['secondary_color']));
        }
        if (array_key_exists('dark_mode', $data)) {
            Setting::set('bootstrap_theme_dark_mode', $data['dark_mode'] ? '1' : '0');
        }
    }

    /**
     * طبق قانون ۴.۸ RULES.md — منطق «طرح‌بندی» (عمومی ‹ طرح‌بندی) در
     * $settings (هدف edit()) به این متد خصوصی استخراج شده. audit کامل +
     * تست end-to-end واقعی (۲۰۲۶-۱۰-۰۴) نشون داد ۴ فیلد (`layout_mode`،
     * `site_width`، `disable_responsive`، `sticky_sidebar`) واقعاً روی
     * HTML/CSS سایت اعمال می‌شن (کلاس‌های body + متغیر CSS
     * `--bsc-site-width`، در `resources/themes/bootstrap-classic/views/
     * layouts/app.blade.php`) — کامنت‌های قدیمی «هنوز پیاده نشده» برای
     * این ۴ تا اشتباه/قدیمی بودن، همین‌جا اصلاح شدن. ۲۰۲۶-۱۰-۱۵: «نوار کناری» واقعی شد (مقدار
     * «~ پیش‌فرض ~» نوار کناری وبلاگ/نوشته/جستجو/پروژه‌ها — App\Support\GeneralLayout::resolveSidebar)؛
     * «عرض موبایل/تبلت» حذف شدند (breakpointهای بوت‌استرپ کامپایل‌شده‌اند و media query متغیر CSS
     * نمی‌پذیرد — هیچ راه واقعی بدون کامپایل دوباره‌ی CSS نیست)؛ «جعبه‌ای با حاشیه» (همیشه عیناً «جعبه‌ای»)
     * حذف شد و مقدار قدیمی‌اش «جعبه‌ای» خوانده می‌شود.
     */
    private function generalLayoutDefaults(): array
    {
        $settings = [];
        $settings['layout_mode'] = \App\Support\GeneralLayout::mode();
        $settings['sidebar_layout'] = \App\Support\GeneralLayout::sidebar();
        $settings['site_width'] = (int) Setting::get('bootstrap_theme_site_width', 1140);
        $settings['disable_responsive'] = filter_var(Setting::get('bootstrap_theme_disable_responsive', false), FILTER_VALIDATE_BOOLEAN);
        $settings['sticky_sidebar'] = filter_var(Setting::get('bootstrap_theme_sticky_sidebar', false), FILTER_VALIDATE_BOOLEAN);
        return $settings;
    }

    /**
     * طبق قانون ۴.۸ RULES.md — معادل $rules «طرح‌بندی» (هدف update()).
     */
    private function generalLayoutRules(): array
    {
        $rules = [];
        $rules['layout_mode'] = ['nullable', 'string', 'in:grid,full-width,boxed'];
        $rules['sidebar_layout'] = ['nullable', 'string', 'in:' . implode(',', \App\Support\GeneralLayout::SIDEBARS)];
        $rules['site_width'] = ['nullable', 'integer', 'min:0'];
        $rules['disable_responsive'] = ['nullable', 'boolean'];
        $rules['sticky_sidebar'] = ['nullable', 'boolean'];
        return $rules;
    }

    /**
     * طبق قانون ۴.۸ RULES.md — منطق واقعیِ ذخیره‌سازی (Setting::set)
     * «طرح‌بندی» در update().
     */
    private function applyGeneralLayoutSettings(array $data): void
    {
        if (!empty($data['layout_mode'])) {
            Setting::set('bootstrap_theme_layout_mode', $data['layout_mode']);
        }
        if (!empty($data['sidebar_layout'])) {
            Setting::set('bootstrap_theme_sidebar_layout', $data['sidebar_layout']);
        }
        if (isset($data['site_width'])) {
            Setting::set('bootstrap_theme_site_width', (string) $data['site_width']);
        }
        if (isset($data['disable_responsive'])) {
            Setting::set('bootstrap_theme_disable_responsive', $data['disable_responsive'] ? '1' : '0');
        }
        if (isset($data['sticky_sidebar'])) {
            Setting::set('bootstrap_theme_sticky_sidebar', $data['sticky_sidebar'] ? '1' : '0');
        }
    }

    /**
     * طبق قانون ۴.۸ RULES.md — منطق «CSS اضافی» در $settings (هدف
     * edit()) به این متد خصوصی استخراج شده (audit کامل + تست end-to-end،
     * بدون باگ کد — ۲۰۲۶-۱۰-۰۴).
     */
    private function extraCssDefaults(): array
    {
        $settings = [];
        $settings['custom_css'] = Setting::get('bootstrap_theme_custom_css', '');
        return $settings;
    }

    /**
     * طبق قانون ۴.۸ RULES.md — معادل $rules «CSS اضافی» (هدف update()).
     */
    private function extraCssRules(): array
    {
        $rules = [];
        $rules['custom_css'] = ['nullable', 'string', 'max:100000'];
        return $rules;
    }

    /**
     * طبق قانون ۴.۸ RULES.md — منطق واقعیِ ذخیره‌سازی (Setting::set)
     * «CSS اضافی» در update().
     */
    private function applyExtraCssSettings(array $data): void
    {
        // کلید نیومده (انتشار «فقط تغییرات») ⇒ دست نخوره؛ اومده و خالی ⇒ پاک (همون رفتار قبلی)
        if (array_key_exists('custom_css', $data)) {
            Setting::set('bootstrap_theme_custom_css', self::sanitizeCustomCss($data['custom_css'] ?? ''));
        }
    }

    /**
     * طبق قانون ۴.۸ RULES.md — منطق «صفحه خطا ۴۰۴» (Capture #198) در
     * $settings (هدف edit()) به این متد خصوصی استخراج شده. برخلاف بقیه‌ی
     * این پنل، این دو فیلد واقعاً به resources/themes/bootstrap-classic/
     * views/errors/404.blade.php وصل شدن (پیش‌فرض‌ها دقیقاً همون متن
     * هاردکدِ قبلی همون فایل، تا فعال‌سازی این تنظیم چیزی رو عوض نکنه
     * مگر کاربر واقعاً چیزی تایپ کنه). «عنوان» فیلد سومِ UI عمداً اینجا
     * نیست — غیرقابل‌ویرایش/بدون Setting است (audit کامل + تست
     * end-to-end واقعی + ۱ باگ واقعی رفع شد: پیش‌نمایش زنده‌ی iframe
     * هیچ‌وقت روی یک ۴۰۴ واقعی نمی‌رفت — ۲۰۲۶-۱۰-۰۶).
     */
    private function page404Defaults(): array
    {
        $settings = [];
        $settings['page_404_description'] = Setting::get('bootstrap_theme_page_404_description', 'ممکن است آدرس اشتباه باشد یا این صفحه حذف شده باشد.');
        $settings['page_404_button_text'] = Setting::get('bootstrap_theme_page_404_button_text', 'بازگشت به صفحه اصلی');
        // «برگه ۴۰۴»: '' = ۴۰۴ پیش‌فرض قالب، `page:{id}` = یک برگه‌ی دلخواه (App\Support\Page404).
        // لیست برگه‌های دراپ‌داون = همان `home_pages` ِ homeSettingsDefaults() (یک کوئری، نه دو تا).
        $settings['page_404_page'] = Setting::get(\App\Support\Page404::SETTING, '');
        return $settings;
    }

    /**
     * طبق قانون ۴.۸ RULES.md — معادل $rules «صفحه خطا ۴۰۴» (هدف update()).
     */
    private function page404Rules(): array
    {
        $rules = [];
        $rules['page_404_description'] = ['nullable', 'string', 'max:1000'];
        $rules['page_404_button_text'] = ['nullable', 'string', 'max:100'];
        $rules['page_404_page'] = ['nullable', 'string', 'regex:/^(|page:\d+)$/'];
        return $rules;
    }

    /**
     * طبق قانون ۴.۸ RULES.md — منطق واقعیِ ذخیره‌سازی (Setting::set)
     * «صفحه خطا ۴۰۴» در update().
     */
    private function applyPage404Settings(array $data): void
    {
        // 🐛 رفع شد (audit «عمومی» ۲۰۲۶-۱۰-۱۵): `isset` → `array_key_exists`؛ میدلور
        // ConvertEmptyStringsToNull رشته‌ی خالی را null می‌کند و فیلد خالی‌شده هیچ‌وقت پاک نمی‌شد.
        if (array_key_exists('page_404_description', $data)) {
            Setting::set('bootstrap_theme_page_404_description', $data['page_404_description']);
        }
        if (array_key_exists('page_404_button_text', $data)) {
            Setting::set('bootstrap_theme_page_404_button_text', $data['page_404_button_text']);
        }
        if (array_key_exists('page_404_page', $data)) {
            Setting::set(\App\Support\Page404::SETTING, $data['page_404_page'] ?? '');
        }
    }

    /**
     * طبق قانون ۴.۸ RULES.md — منطق «بارگذاری صفحه» (Capture #196/#197) در
     * $settings (هدف edit()) به این متد خصوصی استخراج شده. برخلاف کامنت
     * قدیمیِ این بخش («اعمال واقعی هنوز پیاده‌سازی نشده»)، audit
     * ۲۰۲۶-۱۰-۰۶ تأیید کرد این چهار فیلد واقعاً روی سایت منتشرشده اعمال
     * می‌شن (`resources/themes/bootstrap-classic/views/layouts/app.blade.php`،
     * overlay تمام‌صفحه‌ی `#bscPageLoading`) — کامنت قدیمی صرفاً stale
     * بوده، نه یک محدودیت واقعی.
     */
    private function pageLoadingDefaults(): array
    {
        $settings = [];
        $settings['page_loading_enabled'] = filter_var(Setting::get('bootstrap_theme_page_loading_enabled', false), FILTER_VALIDATE_BOOLEAN);
        $settings['page_loading_effect'] = Setting::get('bootstrap_theme_page_loading_effect', 'fade');
        $settings['page_loading_type'] = \App\Support\PageLoading::type();
        $settings['page_loading_image'] = Setting::get('bootstrap_theme_page_loading_image', '');
        return $settings;
    }

    /**
     * طبق قانون ۴.۸ RULES.md — معادل $rules «بارگذاری صفحه» (هدف update()).
     */
    private function pageLoadingRules(): array
    {
        $rules = [];
        $rules['page_loading_enabled'] = ['nullable', 'boolean'];
        $rules['page_loading_effect'] = ['nullable', 'string', 'in:' . implode(',', self::PAGE_LOADING_EFFECTS)];
        $rules['page_loading_type'] = ['nullable', 'string', 'in:' . implode(',', self::PAGE_LOADING_TYPES)];
        // مقدار واقعی، آپلود شده از uploadPageLoadingImage() (App\Support\PageLoading::storeImage —
        // فایل واقعی، نه data-URI از ۲۰۲۶-۱۰-۱۹)؛ کادر آدرس هم یک URL دستی/قدیمی قبول می‌کند —
        // `max:60000` فقط یک سقف سخاوتمندانه برای همین رشته‌ی آدرس است، نه یک سقف data-URI
        // (آن طرحِ قدیمی دیگر وجود ندارد).
        $rules['page_loading_image'] = ['nullable', 'string', 'max:60000'];
        return $rules;
    }

    /**
     * طبق قانون ۴.۸ RULES.md — منطق واقعیِ ذخیره‌سازی (Setting::set)
     * «بارگذاری صفحه» در update().
     */
    private function applyPageLoadingSettings(array $data): void
    {
        if (isset($data['page_loading_enabled'])) {
            Setting::set('bootstrap_theme_page_loading_enabled', $data['page_loading_enabled'] ? '1' : '0');
        }
        if (!empty($data['page_loading_effect'])) {
            Setting::set('bootstrap_theme_page_loading_effect', $data['page_loading_effect']);
        }
        if (!empty($data['page_loading_type'])) {
            Setting::set('bootstrap_theme_page_loading_type', $data['page_loading_type']);
        }
        // 🐛 رفع شد (audit «عمومی» ۲۰۲۶-۱۰-۱۵): `isset` → `array_key_exists`؛ میدلور
        // ConvertEmptyStringsToNull رشته‌ی خالی را null می‌کند و فیلد خالی‌شده هیچ‌وقت پاک نمی‌شد.
        if (array_key_exists('page_loading_image', $data)) {
            Setting::set('bootstrap_theme_page_loading_image', $data['page_loading_image']);
        }
    }

    /**
     * طبق قانون ۴.۸ RULES.md — منطق «آیکون‌های اشتراک‌گذاری» (Capture #83)
     * در $settings (هدف edit()) به این متد خصوصی استخراج شده. برخلاف
     * کامنت قدیمیِ این بخش («اعمال واقعی هنوز پیاده‌سازی نشده»)، audit
     * ۲۰۲۶-۱۰-۰۶ تأیید کرد این فیلدها واقعاً روی سایت منتشرشده اعمال
     * می‌شن (`resources/themes/bootstrap-classic/views/frontend/partials/_share_icons.blade.php`،
     * include شده در پست/برگه/محصول) — کامنت قدیمی صرفاً stale بوده.
     */
    private function shareIconsDefaults(): array
    {
        $settings = [];
        // مقدار قدیمیِ «download» کنار گذاشته می‌شود تا انتشار با خطای اعتبارسنجی رد نشود
        $settings['share_post_types'] = array_values(array_intersect(
            self::decodeArraySetting('bootstrap_theme_share_post_types', ['post', 'product', 'portfolio']),
            self::SHARE_POST_TYPES
        ));
        $settings['share_icons_enabled'] = array_values(array_intersect(
            self::decodeArraySetting('bootstrap_theme_share_icons_enabled', ['facebook', 'pinterest', 'whatsapp', 'email']),
            self::SHARE_ICONS
        ));
        $settings['share_title'] = Setting::get('bootstrap_theme_share_title', '');
        $settings['share_color_mode'] = Setting::get('bootstrap_theme_share_color_mode', 'primary-bg');
        $settings['share_inline_title_enabled'] = filter_var(Setting::get('bootstrap_theme_share_inline_title_enabled', false), FILTER_VALIDATE_BOOLEAN);
        return $settings;
    }

    /**
     * طبق قانون ۴.۸ RULES.md — معادل $rules «آیکون‌های اشتراک‌گذاری» (هدف
     * update()).
     */
    private function shareIconsRules(): array
    {
        $rules = [];
        $rules['share_post_types'] = ['nullable', 'array'];
        $rules['share_post_types.*'] = ['string', 'in:' . implode(',', self::SHARE_POST_TYPES)];
        $rules['share_icons_enabled'] = ['nullable', 'array'];
        $rules['share_icons_enabled.*'] = ['string', 'in:' . implode(',', self::SHARE_ICONS)];
        $rules['share_title'] = ['nullable', 'string', 'max:255'];
        $rules['share_color_mode'] = ['nullable', 'string', 'in:' . implode(',', self::SHARE_COLOR_MODES)];
        $rules['share_inline_title_enabled'] = ['nullable', 'boolean'];
        return $rules;
    }

    /**
     * طبق قانون ۴.۸ RULES.md — منطق واقعیِ ذخیره‌سازی (Setting::set)
     * «آیکون‌های اشتراک‌گذاری» در update().
     */
    private function applyShareIconsSettings(array $data): void
    {
        if (isset($data['share_post_types'])) {
            Setting::set('bootstrap_theme_share_post_types', json_encode(array_values($data['share_post_types']), JSON_UNESCAPED_UNICODE));
        }
        if (isset($data['share_icons_enabled'])) {
            Setting::set('bootstrap_theme_share_icons_enabled', json_encode(array_values($data['share_icons_enabled']), JSON_UNESCAPED_UNICODE));
        }
        // 🐛 رفع شد (audit «عمومی» ۲۰۲۶-۱۰-۱۵): `isset` → `array_key_exists`؛ میدلور
        // ConvertEmptyStringsToNull رشته‌ی خالی را null می‌کند و فیلد خالی‌شده هیچ‌وقت پاک نمی‌شد.
        if (array_key_exists('share_title', $data)) {
            Setting::set('bootstrap_theme_share_title', $data['share_title']);
        }
        if (!empty($data['share_color_mode'])) {
            Setting::set('bootstrap_theme_share_color_mode', $data['share_color_mode']);
        }
        if (isset($data['share_inline_title_enabled'])) {
            Setting::set('bootstrap_theme_share_inline_title_enabled', $data['share_inline_title_enabled'] ? '1' : '0');
        }
    }

    /**
     * طبق قانون ۴.۸ RULES.md — منطق «برچسب سفید» (Capture #83 ادامه) در
     * $settings (هدف edit()) به این متد خصوصی استخراج شده.
     *
     * 🐛 کامنت کهنه‌ی این‌جا (تا ۲۰۲۶-۱۰-۱۹) می‌گفت «هیچ renderer واقعی‌ای
     * این فیلدها رو نمی‌خونه، فقط UI+ذخیره است» — نادرست بود؛ از جایی بعد
     * از ۲۰۲۶-۱۰-۰۶ (دقیقاً کِی مشخص نیست) هر ۷ فیلد واقعاً وصل شدن:
     * App\Support\WhiteLabel::menuIcon()/coreName()/themeCard()/author()
     * به‌ترتیب در admin/layouts/app.blade.php (آیکون منو)،
     * admin/updates/index.blade.php + ShopAnalytics (نام هسته)،
     * admin/themes/index.blade.php (کارت قالب: نام/توضیح/تصویر/سازنده)،
     * و frontend/partials/_footer.blade.php (سازنده‌ی پاورقی سایت). تأیید
     * زنده (نه فقط خواندن کد) در «چک نهایی» ۲۰۲۶-۱۰-۱۹: تست موجود
     * `WhiteLabelTest.php` («admin: menu icon, theme card and core name
     * follow the white label») دقیقاً همین را پوشش می‌دهد و سبز است.
     */
    private function whiteLabelDefaults(): array
    {
        $settings = [];
        foreach (self::WHITE_LABEL_TEXT_FIELDS as $wlKey) {
            $settings[$wlKey] = Setting::get('bootstrap_theme_' . $wlKey, '');
        }
        foreach (self::WHITE_LABEL_IMAGE_FIELDS as $wlKey) {
            $settings[$wlKey] = Setting::get('bootstrap_theme_' . $wlKey, '');
        }
        return $settings;
    }

    /**
     * طبق قانون ۴.۸ RULES.md — معادل $rules «برچسب سفید» (هدف update()).
     */
    private function whiteLabelRules(): array
    {
        $rules = [];
        foreach (self::WHITE_LABEL_TEXT_FIELDS as $wlKey) {
            $rules[$wlKey] = ['nullable', 'string', 'max:255'];
        }
        // فقط http/https — همین لینک در href پاورقی سایت می‌نشیند
        $rules['wl_author_link'][] = 'url:http,https';
        foreach (self::WHITE_LABEL_IMAGE_FIELDS as $wlKey) {
            $rules[$wlKey] = ['nullable', 'string', 'max:60000'];
        }
        return $rules;
    }

    /**
     * طبق قانون ۴.۸ RULES.md — منطق واقعیِ ذخیره‌سازی (Setting::set)
     * «برچسب سفید» در update().
     *
     * 🐛 باگ واقعی پیداشده و رفع‌شده در audit ۲۰۲۶-۱۰-۰۶ (تست end-to-end
     * واقعی، نه فقط خوندن کد): فیلدهای متنی/تصویری قبلاً با
     * `isset($data[$wlKey])` چک می‌شدن. میدلور سراسری لاراول
     * (`ConvertEmptyStringsToNull`) هر رشته‌ی خالی ارسالی رو قبل از
     * اعتبارسنجی به `null` تبدیل می‌کنه؛ قانون `nullable` این `null` رو رد
     * می‌کنه، ولی `isset(null)` همیشه `false` است — یعنی خالی‌کردن هر فیلد
     * متنی/تصویری در UI و ذخیره، عملاً **هیچ‌وقت** مقدار قدیمی رو از DB
     * پاک نمی‌کرد (کلید در $data وجود داشت، فقط مقدارش null بود، و شرط
     * isset رد می‌شد). رفع شد با `array_key_exists` (فقط وجود کلید رو چک
     * می‌کنه، نه اینکه مقدارش null باشه یا نه)؛ چون `Setting::set()` با
     * `(string) $value` خودش `null` رو به `''` تبدیل می‌کنه، پاس‌دادن
     * null مستقیم هم نتیجه‌ی درستی می‌ده. (toggle ها از این باگ مصون
     * بودن — مقدار boolean false هیچ‌وقت توسط این میدلور به null تبدیل
     * نمی‌شه، فقط رشته‌ی خالی تبدیل می‌شه.)
     *
     * ⚠️ همین دقیقاً الگوی `isset($data[$key])` در ده‌ها جای دیگه‌ی همین
     * متد (برای فیلدهای رشته‌ایِ nullable بخش‌های دیگه) هم تکرار شده و
     * احتمالاً همین باگ رو داره — ولی رفع کلی‌شون کاملاً خارج از scope
     * همین کار (برچسب سفید) است؛ اگه لازم شد، باید یک audit/رفع مستقل
     * و سراسری برای کل کنترلر انجام بشه.
     */
    private function applyWhiteLabelSettings(array $data): void
    {
        foreach (self::WHITE_LABEL_TEXT_FIELDS as $wlKey) {
            if (array_key_exists($wlKey, $data)) {
                Setting::set('bootstrap_theme_' . $wlKey, $data[$wlKey]);
            }
        }
        foreach (self::WHITE_LABEL_IMAGE_FIELDS as $wlKey) {
            if (array_key_exists($wlKey, $data)) {
                Setting::set('bootstrap_theme_' . $wlKey, $data[$wlKey]);
            }
        }
    }

    /**
     * «عمومی ‹ کدهای دلخواه» — معادل $settings (هدف edit()). طبق تأیید صریح کاربر، ۴ Setting کاملاً جدا و مستقل از
     * bootstrap_theme_custom_css («CSS اضافی»)؛ هر دو مستقل روی سایت واقعی اعمال می‌شن (App\Support\CustomCodes).
     * نقشه‌ی کامل فایل‌های این بخش: بالای admin/themes/bootstrap-customizer/custom-codes.blade.php
     */
    private function customCodesDefaults(): array
    {
        $settings = [];
        $settings['custom_codes_css'] = Setting::get('bootstrap_theme_custom_codes_css', '');
        $settings['custom_codes_js'] = Setting::get('bootstrap_theme_custom_codes_js', '');
        $settings['custom_codes_before_head'] = Setting::get('bootstrap_theme_custom_codes_before_head', '');
        $settings['custom_codes_before_body'] = Setting::get('bootstrap_theme_custom_codes_before_body', '');
        return $settings;
    }

    /**
     * «عمومی ‹ کدهای دلخواه» — معادل $rules (هدف update()).
     */
    private function customCodesRules(): array
    {
        $rules = [];
        $rules['custom_codes_css'] = ['nullable', 'string', 'max:100000'];
        $rules['custom_codes_js'] = ['nullable', 'string', 'max:100000'];
        $rules['custom_codes_before_head'] = ['nullable', 'string', 'max:100000'];
        $rules['custom_codes_before_body'] = ['nullable', 'string', 'max:100000'];
        return $rules;
    }

    /**
     * «عمومی ‹ کدهای دلخواه» — ذخیره‌ی واقعی در update(). CSS/JS قبل از ذخیره از </style و </script پاک می‌شوند
     * (چاپ خام روی سایت).
     */
    private function applyCustomCodesSettings(array $data): void
    {
        // 🐛 رفع شد (audit «عمومی» ۲۰۲۶-۱۰-۱۵): `isset` → `array_key_exists`؛ میدلور
        // ConvertEmptyStringsToNull رشته‌ی خالی را null می‌کند و فیلد خالی‌شده هیچ‌وقت پاک نمی‌شد.
        if (array_key_exists('custom_codes_css', $data)) {
            Setting::set('bootstrap_theme_custom_codes_css', self::sanitizeCustomCss((string) $data['custom_codes_css']));
        }
        if (array_key_exists('custom_codes_js', $data)) {
            Setting::set('bootstrap_theme_custom_codes_js', str_ireplace('</script', '', (string) $data['custom_codes_js']));
        }
        if (array_key_exists('custom_codes_before_head', $data)) {
            Setting::set('bootstrap_theme_custom_codes_before_head', $data['custom_codes_before_head']);
        }
        if (array_key_exists('custom_codes_before_body', $data)) {
            Setting::set('bootstrap_theme_custom_codes_before_body', $data['custom_codes_before_body']);
        }
    }

    /**
     * «عمومی ‹ پیغام کوکی» — رضایت کوکی GDPR (App\Support\CookieConsent، تصمیم‌های کاربر ۲۰۲۶-۱۰-۱۵).
     * کلیدها با پیشوند `cookie_` (جز `cookie_notice_position` ِ قدیمی که برای سازگاری همان ماند).
     * نقشه‌ی کامل فایل‌ها: بالای admin/themes/bootstrap-customizer/cookie-notice.blade.php
     */
    private function cookieNoticeDefaults(): array
    {
        $c = \App\Support\CookieConsent::settings();
        $settings = ['cookie_notice_position' => $c['position']];
        foreach ($c as $key => $value) {
            if ($key !== 'position') {
                $settings['cookie_' . $key] = $value;
            }
        }
        // آدرس هر برگه برای لینک «بیشتر بدانید» ِ پیش‌نمایش زنده (کلید = مقدار دراپ‌داون) — به draft نمی‌رود
        $settings['cookie_policy_urls'] = Page::whereNotIn('slug', ['__header__', '__footer__'])
            ->where('slug', 'not like', '\_\_loop-item-%')
            ->pluck('slug', 'id')
            ->mapWithKeys(fn ($slug, $id) => ['page:' . $id => route('page.show', $slug)]);

        return $settings;
    }

    /**
     * «پیغام کوکی» — معادل $rules (هدف update()).
     */
    private function cookieNoticeRules(): array
    {
        $rules = [
            'cookie_notice_position' => ['nullable', 'string', 'in:' . implode(',', \App\Support\CookieConsent::POSITIONS)],
            'cookie_days' => ['nullable', 'integer', 'min:1', 'max:' . \App\Support\CookieConsent::MAX_DAYS],
            'cookie_version' => ['nullable', 'integer', 'min:1'],
            'cookie_fab' => ['nullable', 'boolean'],
            'cookie_policy_page' => ['nullable', 'string', 'regex:/^(|page:\d+)$/'],
        ];
        foreach (array_keys(\App\Support\CookieConsent::textDefaults()) as $key) {
            $rules['cookie_' . $key] = ['nullable', 'string', str_ends_with($key, '_desc') || $key === 'text' ? 'max:2000' : 'max:150'];
        }

        return $rules;
    }

    /**
     * «پیغام کوکی» — ذخیره‌ی واقعی در update(). متن خالی‌شده ⇒ دوباره متن پیش‌فرض (نه بنر بی‌متن)؛
     * `array_key_exists` به‌خاطر ConvertEmptyStringsToNull (همان کلاس باگ «برچسب سفید»).
     * (🐛 audit ۲۰۲۶-۱۰-۰۶: پیش‌نمایش زنده با ناوبری آیفریم گم می‌شد — رفعش در JS این بخش است.)
     */
    private function applyCookieNoticeSettings(array $data): void
    {
        if (!empty($data['cookie_notice_position'])) {
            Setting::set('bootstrap_theme_cookie_notice_position', $data['cookie_notice_position']);
        }
        if (isset($data['cookie_days'])) {
            Setting::set('bootstrap_theme_cookie_days', (string) (int) $data['cookie_days']);
        }
        if (isset($data['cookie_version'])) {
            Setting::set('bootstrap_theme_cookie_version', (string) (int) $data['cookie_version']);
        }
        if (isset($data['cookie_fab'])) {
            Setting::set('bootstrap_theme_cookie_fab_enabled', $data['cookie_fab'] ? '1' : '0');
        }
        if (array_key_exists('cookie_policy_page', $data)) {
            Setting::set('bootstrap_theme_cookie_policy_page', $data['cookie_policy_page'] ?? '');
        }
        foreach (\App\Support\CookieConsent::textDefaults() as $key => $default) {
            if (array_key_exists('cookie_' . $key, $data)) {
                $value = trim((string) ($data['cookie_' . $key] ?? ''));
                Setting::set('bootstrap_theme_cookie_' . $key, $value === '' ? $default : $value);
            }
        }
    }

    /**
     * «سربرگ ‹ سربرگ (نوار بالا)» — معادل $settings (هدف edit()): سه ناحیه‌ی کاملاً مستقل
     * (چپ/وسط/راست)، هرکدوم یک repeater آزاد از آیتم‌های `{id, type}`. ذخیره‌ی واقعی در حلقه‌ی
     * مشترک ناحیه‌های همه‌ی نوارها در update() (جابه‌جا نشد).
     * فهرست همه‌ی فایل‌های این بخش: بالای admin/themes/bootstrap-customizer/header-topbar.blade.php
     */
    private function headerTopbarDefaults(): array
    {
        $settings = [];
        $settings['header_topbar_left'] = self::decodeArraySetting('bootstrap_theme_header_topbar_left', []);
        $settings['header_topbar_center'] = self::decodeArraySetting('bootstrap_theme_header_topbar_center', []);
        $settings['header_topbar_right'] = self::decodeArraySetting('bootstrap_theme_header_topbar_right', []);
        return $settings;
    }

    /**
     * «سربرگ ‹ سربرگ (نوار بالا)» — معادل $rules (هدف update()): هر سه ناحیه یک آرایه‌ی آزاد از
     * آیتم‌های `{id, type, ...}`؛ اعتبارسنجی فیلد‌به‌فیلد لازم نیست (مثل GSE_STYLE_KEYS).
     */
    private function headerTopbarRules(): array
    {
        $rules = [];
        $rules['header_topbar_left'] = ['nullable', 'array'];
        $rules['header_topbar_center'] = ['nullable', 'array'];
        $rules['header_topbar_right'] = ['nullable', 'array'];
        return $rules;
    }

    /**
     * «سربرگ ‹ سربرگ (اصلی)» — معادل $settings (هدف edit()): سه ناحیه‌ی چپ/وسط/راست،
     * طبق درخواست صریح کاربر عیناً همون سه ناحیه‌ی «نوار بالا»، با Setting کاملاً مستقل.
     * ذخیره‌ی واقعی در حلقه‌ی مشترک ناحیه‌های همه‌ی نوارها در update() (جابه‌جا نشد).
     * فهرست همه‌ی فایل‌های این بخش: بالای admin/themes/bootstrap-customizer/header-main.blade.php
     */
    private function headerMainDefaults(): array
    {
        $settings = [];
        $settings['header_main_left'] = self::decodeArraySetting('bootstrap_theme_header_main_left', []);
        $settings['header_main_center'] = self::decodeArraySetting('bootstrap_theme_header_main_center', []);
        $settings['header_main_right'] = self::decodeArraySetting('bootstrap_theme_header_main_right', []);
        return $settings;
    }

    /**
     * «سربرگ ‹ سربرگ (اصلی)» — معادل $rules (هدف update()): هر سه ناحیه یک آرایه‌ی
     * آزاد از آیتم‌های `{id, type, ...}`؛ اعتبارسنجی فیلد‌به‌فیلد لازم نیست.
     */
    private function headerMainRules(): array
    {
        $rules = [];
        $rules['header_main_left'] = ['nullable', 'array'];
        $rules['header_main_center'] = ['nullable', 'array'];
        $rules['header_main_right'] = ['nullable', 'array'];
        return $rules;
    }

    /**
     * «سربرگ ‹ سربرگ (نوار پائین)» — معادل $settings (هدف edit()): سه ناحیه‌ی چپ/وسط/راست،
     * طبق درخواست صریح کاربر عیناً همون سه ناحیه‌ی «نوار بالا»، با Setting کاملاً مستقل.
     * ذخیره‌ی واقعی در حلقه‌ی مشترک ناحیه‌های همه‌ی نوارها در update() (جابه‌جا نشد).
     * فهرست همه‌ی فایل‌های این بخش: بالای admin/themes/bootstrap-customizer/header-bottom.blade.php
     */
    private function headerBottomDefaults(): array
    {
        $settings = [];
        $settings['header_bottom_left'] = self::decodeArraySetting('bootstrap_theme_header_bottom_left', []);
        $settings['header_bottom_center'] = self::decodeArraySetting('bootstrap_theme_header_bottom_center', []);
        $settings['header_bottom_right'] = self::decodeArraySetting('bootstrap_theme_header_bottom_right', []);
        return $settings;
    }

    /**
     * «سربرگ ‹ سربرگ (نوار پائین)» — معادل $rules (هدف update()): هر سه ناحیه یک آرایه‌ی
     * آزاد از آیتم‌های `{id, type, ...}`؛ اعتبارسنجی فیلد‌به‌فیلد لازم نیست.
     */
    private function headerBottomRules(): array
    {
        $rules = [];
        $rules['header_bottom_left'] = ['nullable', 'array'];
        $rules['header_bottom_center'] = ['nullable', 'array'];
        $rules['header_bottom_right'] = ['nullable', 'array'];
        return $rules;
    }

    /**
     * «پاورقی ‹ پاورقی (نوار بالا)» — معادل $settings (هدف edit()): سه ناحیه‌ی چپ/وسط/راست،
     * طبق تصریح کاربر ۱۰۰٪ منطبق با «سربرگ (نوار بالا)»، با Setting کاملاً مستقل.
     * ذخیره‌ی واقعی در حلقه‌ی مشترک ناحیه‌های همه‌ی نوارها در update() (جابه‌جا نشد).
     * فهرست همه‌ی فایل‌های این بخش: بالای admin/themes/bootstrap-customizer/footer-top.blade.php
     */
    private function footerTopDefaults(): array
    {
        $settings = [];
        $settings['footer_top_left'] = self::decodeArraySetting('bootstrap_theme_footer_top_left', []);
        $settings['footer_top_center'] = self::decodeArraySetting('bootstrap_theme_footer_top_center', []);
        $settings['footer_top_right'] = self::decodeArraySetting('bootstrap_theme_footer_top_right', []);
        return $settings;
    }

    /**
     * «پاورقی ‹ پاورقی (نوار بالا)» — معادل $rules (هدف update()): هر سه ناحیه یک آرایه‌ی
     * آزاد از آیتم‌های `{id, type, ...}`؛ اعتبارسنجی فیلد‌به‌فیلد لازم نیست.
     */
    private function footerTopRules(): array
    {
        $rules = [];
        $rules['footer_top_left'] = ['nullable', 'array'];
        $rules['footer_top_center'] = ['nullable', 'array'];
        $rules['footer_top_right'] = ['nullable', 'array'];
        return $rules;
    }

    /**
     * «پاورقی ‹ پاورقی (نوار پائین)» — معادل $settings (هدف edit()): سه ناحیه‌ی چپ/وسط/راست،
     * طبق تصریح دقیق کاربر ۱۰۰٪ منطبق با «سربرگ (نوار بالا)»، با Setting کاملاً مستقل.
     * ذخیره‌ی واقعی در حلقه‌ی مشترک ناحیه‌های همه‌ی نوارها در update() (جابه‌جا نشد).
     * فهرست همه‌ی فایل‌های این بخش: بالای admin/themes/bootstrap-customizer/footer-bottom.blade.php
     */
    private function footerBottomDefaults(): array
    {
        $settings = [];
        $settings['footer_bottom_left'] = self::decodeArraySetting('bootstrap_theme_footer_bottom_left', []);
        $settings['footer_bottom_center'] = self::decodeArraySetting('bootstrap_theme_footer_bottom_center', []);
        $settings['footer_bottom_right'] = self::decodeArraySetting('bootstrap_theme_footer_bottom_right', []);
        return $settings;
    }

    /**
     * «پاورقی ‹ پاورقی (نوار پائین)» — معادل $rules (هدف update()): هر سه ناحیه یک آرایه‌ی
     * آزاد از آیتم‌های `{id, type, ...}`؛ اعتبارسنجی فیلد‌به‌فیلد لازم نیست.
     */
    private function footerBottomRules(): array
    {
        $rules = [];
        $rules['footer_bottom_left'] = ['nullable', 'array'];
        $rules['footer_bottom_center'] = ['nullable', 'array'];
        $rules['footer_bottom_right'] = ['nullable', 'array'];
        return $rules;
    }

    /**
     * «پاورقی ‹ ابزارک‌ها» (Capture264/105) — معادل $settings (هدف edit()): ستون‌بندی + ذرات
     * پس‌زمینه‌ی ستون‌های فوتر پیش‌فرض. فهرست همه‌ی فایل‌های این بخش: بالای
     * admin/themes/bootstrap-customizer/footer-widgets.blade.php (grep: footerWidgets)
     */
    private function footerWidgetsDefaults(): array
    {
        $settings = [];
        $settings['footer_widgets_columns'] = Setting::get('bootstrap_theme_footer_widgets_columns', '');
        $settings['footer_widgets_particles_enabled'] = filter_var(Setting::get('bootstrap_theme_footer_widgets_particles_enabled', false), FILTER_VALIDATE_BOOLEAN);
        $settings['footer_widgets_particles_color'] = Setting::get('bootstrap_theme_footer_widgets_particles_color', '');
        $settings['footer_widgets_particles_shape'] = Setting::get('bootstrap_theme_footer_widgets_particles_shape', 'circle');
        $settings['footer_widgets_particles_size_min'] = (int) Setting::get('bootstrap_theme_footer_widgets_particles_size_min', 2);
        $settings['footer_widgets_particles_size_max'] = (int) Setting::get('bootstrap_theme_footer_widgets_particles_size_max', 5);
        $settings['footer_widgets_particles_density'] = (int) Setting::get('bootstrap_theme_footer_widgets_particles_density', 80);
        $settings['footer_widgets_particles_speed'] = (float) Setting::get('bootstrap_theme_footer_widgets_particles_speed', 1);
        $settings['footer_widgets_particles_opacity'] = (float) Setting::get('bootstrap_theme_footer_widgets_particles_opacity', 1);
        return $settings;
    }

    /**
     * «پاورقی ‹ ابزارک‌ها» — معادل $rules (هدف update()). `FOOTER_WIDGETS_COLUMNS_OPTIONS`
     * منحصر به همین بخش (همون‌جا می‌ماند)؛ `TITLE_PARTICLES_SHAPE_OPTIONS` بین این بخش و
     * «عنوان و راهنمای مسیر» مشترک است.
     */
    private function footerWidgetsRules(): array
    {
        $rules = [];
        $rules['footer_widgets_columns'] = ['nullable', 'string', 'in:' . implode(',', self::FOOTER_WIDGETS_COLUMNS_OPTIONS)];
        $rules['footer_widgets_particles_enabled'] = ['nullable', 'boolean'];
        $rules['footer_widgets_particles_color'] = ['nullable', 'string', 'max:50'];
        $rules['footer_widgets_particles_shape'] = ['nullable', 'string', 'in:' . implode(',', self::TITLE_PARTICLES_SHAPE_OPTIONS)];
        $rules['footer_widgets_particles_size_min'] = ['nullable', 'integer', 'min:1', 'max:50'];
        $rules['footer_widgets_particles_size_max'] = ['nullable', 'integer', 'min:1', 'max:50'];
        $rules['footer_widgets_particles_density'] = ['nullable', 'integer', 'min:20', 'max:200'];
        $rules['footer_widgets_particles_speed'] = ['nullable', 'numeric', 'min:0.5', 'max:5'];
        $rules['footer_widgets_particles_opacity'] = ['nullable', 'numeric', 'min:0.1', 'max:1'];
        return $rules;
    }

    /**
     * «پاورقی ‹ ابزارک‌ها» — ذخیره‌ی واقعی (هدف update()).
     */
    private function applyFooterWidgetsSettings(array $data): void
    {
        if (array_key_exists('footer_widgets_columns', $data)) {
            Setting::set('bootstrap_theme_footer_widgets_columns', $data['footer_widgets_columns']);
        }
        if (isset($data['footer_widgets_particles_enabled'])) {
            Setting::set('bootstrap_theme_footer_widgets_particles_enabled', $data['footer_widgets_particles_enabled'] ? '1' : '0');
        }
        if (array_key_exists('footer_widgets_particles_color', $data)) {
            Setting::set('bootstrap_theme_footer_widgets_particles_color', $data['footer_widgets_particles_color']);
        }
        if (isset($data['footer_widgets_particles_shape'])) {
            Setting::set('bootstrap_theme_footer_widgets_particles_shape', $data['footer_widgets_particles_shape']);
        }
        if (isset($data['footer_widgets_particles_size_min'])) {
            Setting::set('bootstrap_theme_footer_widgets_particles_size_min', (string) $data['footer_widgets_particles_size_min']);
        }
        if (isset($data['footer_widgets_particles_size_max'])) {
            Setting::set('bootstrap_theme_footer_widgets_particles_size_max', (string) $data['footer_widgets_particles_size_max']);
        }
        if (isset($data['footer_widgets_particles_density'])) {
            Setting::set('bootstrap_theme_footer_widgets_particles_density', (string) $data['footer_widgets_particles_density']);
        }
        if (isset($data['footer_widgets_particles_speed'])) {
            Setting::set('bootstrap_theme_footer_widgets_particles_speed', (string) $data['footer_widgets_particles_speed']);
        }
        if (isset($data['footer_widgets_particles_opacity'])) {
            Setting::set('bootstrap_theme_footer_widgets_particles_opacity', (string) $data['footer_widgets_particles_opacity']);
        }
    }

    /**
     * «پاورقی ‹ پاورقی (تنظیمات بیشتر)» (Capture265) — معادل $settings (هدف edit()): پاورقی ثابت
     * (بازگشت به بالا + تماس سریع با لینک مستقیم). فهرست همه‌ی فایل‌های این بخش: بالای
     * admin/themes/bootstrap-customizer/footer-extra.blade.php
     */
    private function footerExtraDefaults(): array
    {
        $settings = [];
        $settings['footer_extra_enabled'] = filter_var(Setting::get('bootstrap_theme_footer_extra_enabled', false), FILTER_VALIDATE_BOOLEAN);
        $settings['footer_extra_back_to_top_icon'] = Setting::get('bootstrap_theme_footer_extra_back_to_top_icon', '');
        $settings['footer_extra_quick_contact_select'] = Setting::get('bootstrap_theme_footer_extra_quick_contact_select', 'default');
        // فقط آدرس امن (FooterExtra::link — مقدار قدیمیِ ناامن ⇒ '')؛ پنل و پیش‌نمایش هم href ناامن نمی‌گیرن
        $settings['footer_extra_direct_link'] = \App\Support\FooterExtra::link();
        $settings['footer_extra_contact_icon'] = Setting::get('bootstrap_theme_footer_extra_contact_icon', '');
        return $settings;
    }

    /**
     * «پاورقی ‹ پاورقی (تنظیمات بیشتر)» — معادل $rules (هدف update()).
     */
    private function footerExtraRules(): array
    {
        $rules = [];
        $rules['footer_extra_enabled'] = ['nullable', 'boolean'];
        $rules['footer_extra_back_to_top_icon'] = ['nullable', 'string', 'max:100'];
        $rules['footer_extra_quick_contact_select'] = ['nullable', 'string', 'regex:/^(default|page:\d+)$/'];
        $rules['footer_extra_direct_link'] = ['nullable', 'string', 'max:500', fn ($attr, $v, $fail) => \App\Support\FooterExtra::isSafeLink(trim((string) $v)) ? null : $fail('لینک مستقیم فقط آدرس http(s)، آدرس داخلی، tel:، mailto:، sms: یا whatsapp: می‌تواند باشد.')];
        $rules['footer_extra_contact_icon'] = ['nullable', 'string', 'max:100'];
        return $rules;
    }

    /**
     * «پاورقی ‹ پاورقی (تنظیمات بیشتر)» — ذخیره‌ی واقعی (هدف update()).
     */
    private function applyFooterExtraSettings(array $data): void
    {
        if (isset($data['footer_extra_enabled'])) {
            Setting::set('bootstrap_theme_footer_extra_enabled', $data['footer_extra_enabled'] ? '1' : '0');
        }
        if (array_key_exists('footer_extra_back_to_top_icon', $data)) {
            Setting::set('bootstrap_theme_footer_extra_back_to_top_icon', $data['footer_extra_back_to_top_icon']);
        }
        if (isset($data['footer_extra_quick_contact_select'])) {
            Setting::set('bootstrap_theme_footer_extra_quick_contact_select', $data['footer_extra_quick_contact_select']);
        }
        if (array_key_exists('footer_extra_direct_link', $data)) {
            Setting::set('bootstrap_theme_footer_extra_direct_link', $data['footer_extra_direct_link']);
        }
        if (array_key_exists('footer_extra_contact_icon', $data)) {
            Setting::set('bootstrap_theme_footer_extra_contact_icon', $data['footer_extra_contact_icon']);
        }
    }

    /**
     * «سربرگ ‹ سربرگ (موبایل)» (Capture98) — معادل $settings (هدف edit()): دو دراپ‌داون «قبل/بعد از سربرگ»،
     * سه ناحیه‌ی «اجزای سربرگ موبایل» (نمونه‌ی 'mobilehdr' موتور مشترک نوارها) و ۵ تنظیم منوی کشویی.
     * فهرست همه‌ی فایل‌های این بخش: بالای admin/themes/bootstrap-customizer/header-mobile.blade.php
     */
    private function headerMobileDefaults(): array
    {
        $settings = [];
        // «سربرگ ‹ سربرگ (موبایل)» (Capture98) — دو دراپ‌داون «قبل/بعد
        // از سربرگ» عیناً همون `$renderPatternOptions` صفحه‌ی «الگوی
        // دلخواه» رو reuse می‌کنن؛ سه ناحیه‌ی repeater («اجزای سربرگ
        // موبایل») عیناً کپی «نوار بالا» با zonePrefix مستقل `mobilehdr`.
        $settings['mobile_header_before'] = Setting::get('bootstrap_theme_mobile_header_before', 'default');
        $settings['mobile_header_after'] = Setting::get('bootstrap_theme_mobile_header_after', 'default');
        $settings['mobile_header_left'] = self::decodeArraySetting('bootstrap_theme_mobile_header_left', []);
        $settings['mobile_header_center'] = self::decodeArraySetting('bootstrap_theme_mobile_header_center', []);
        $settings['mobile_header_right'] = self::decodeArraySetting('bootstrap_theme_mobile_header_right', []);
        // «سربرگ (موبایل)» ‹ «منوی کشویی Offcanvas بالایی» — طبق عکس، هر
        // دو پیل پیش‌فرض فعال.
        $settings['mobile_above_search_form_enabled'] = filter_var(Setting::get('bootstrap_theme_mobile_above_search_form_enabled', true), FILTER_VALIDATE_BOOLEAN);
        $settings['mobile_above_account_enabled'] = filter_var(Setting::get('bootstrap_theme_mobile_above_account_enabled', true), FILTER_VALIDATE_BOOLEAN);
        // «سربرگ (موبایل)» ‹ «منوی کشویی Offcanvas زیرین».
        $settings['mobile_below_social_enabled'] = filter_var(Setting::get('bootstrap_theme_mobile_below_social_enabled', true), FILTER_VALIDATE_BOOLEAN);
        $settings['mobile_below_color_mode'] = Setting::get('bootstrap_theme_mobile_below_color_mode', 'default');
        $settings['mobile_below_custom_text'] = Setting::get('bootstrap_theme_mobile_below_custom_text', '© ' . date('Y'));
        return $settings;
    }

    /**
     * «سربرگ ‹ سربرگ (موبایل)» — معادل $rules (هدف update()).
     */
    private function headerMobileRules(): array
    {
        $rules = [];
        $rules['mobile_header_before'] = ['nullable', 'string', 'regex:/^(default|page:\d+)$/'];
        $rules['mobile_header_after'] = ['nullable', 'string', 'regex:/^(default|page:\d+)$/'];
        $rules['mobile_header_left'] = ['nullable', 'array'];
        $rules['mobile_header_center'] = ['nullable', 'array'];
        $rules['mobile_header_right'] = ['nullable', 'array'];
        $rules['mobile_above_search_form_enabled'] = ['nullable', 'boolean'];
        $rules['mobile_above_account_enabled'] = ['nullable', 'boolean'];
        $rules['mobile_below_social_enabled'] = ['nullable', 'boolean'];
        $rules['mobile_below_color_mode'] = ['nullable', 'string', 'in:' . implode(',', self::MOBILE_BELOW_COLOR_MODE_OPTIONS)];
        $rules['mobile_below_custom_text'] = ['nullable', 'string', 'max:500'];
        return $rules;
    }

    /**
     * «سربرگ ‹ سربرگ (موبایل)» — ذخیره (هدف update())؛ عیناً همون شرط‌های قبلی. سه ناحیه در حلقه‌ی
     * مشترک ناحیه‌های همه‌ی نوارها ذخیره می‌شن (درست قبل از این متد، مثل قبل).
     */
    private function applyHeaderMobileSettings(array $data): void
    {
        if (isset($data['mobile_header_before'])) {
            Setting::set('bootstrap_theme_mobile_header_before', $data['mobile_header_before']);
        }
        if (isset($data['mobile_header_after'])) {
            Setting::set('bootstrap_theme_mobile_header_after', $data['mobile_header_after']);
        }
        if (isset($data['mobile_above_search_form_enabled'])) {
            Setting::set('bootstrap_theme_mobile_above_search_form_enabled', $data['mobile_above_search_form_enabled'] ? '1' : '0');
        }
        if (isset($data['mobile_above_account_enabled'])) {
            Setting::set('bootstrap_theme_mobile_above_account_enabled', $data['mobile_above_account_enabled'] ? '1' : '0');
        }
        if (isset($data['mobile_below_social_enabled'])) {
            Setting::set('bootstrap_theme_mobile_below_social_enabled', $data['mobile_below_social_enabled'] ? '1' : '0');
        }
        if (isset($data['mobile_below_color_mode'])) {
            Setting::set('bootstrap_theme_mobile_below_color_mode', $data['mobile_below_color_mode']);
        }
        if (array_key_exists('mobile_below_custom_text', $data)) {
            Setting::set('bootstrap_theme_mobile_below_custom_text', $data['mobile_below_custom_text']);
        }
    }

    /**
     * «سربرگ ‹ سربرگ (تنظیمات بیشتر)» (Capture99) — معادل $settings (هدف edit()): افکت‌های شناور منو،
     * «پیشخوان اضافی سربرگ» و «بنر سربرگ».
     * فهرست همه‌ی فایل‌های این بخش: بالای admin/themes/bootstrap-customizer/header-extra.blade.php
     */
    private function headerExtraDefaults(): array
    {
        $settings = [];
        $settings['menu_hover_bg_overlay_enabled'] = filter_var(Setting::get('bootstrap_theme_menu_hover_bg_overlay_enabled', false), FILTER_VALIDATE_BOOLEAN);
        $settings['menu_hover_opacity_enabled'] = filter_var(Setting::get('bootstrap_theme_menu_hover_opacity_enabled', false), FILTER_VALIDATE_BOOLEAN);
        $settings['menu_hover_effect'] = Setting::get('bootstrap_theme_menu_hover_effect', 'default');
        $settings['menu_dropdown_effect'] = Setting::get('bootstrap_theme_menu_dropdown_effect', 'default');
        $settings['menu_inner_effect'] = Setting::get('bootstrap_theme_menu_inner_effect', 'default');
        $settings['header_extra_dashboard_select'] = Setting::get('bootstrap_theme_header_extra_dashboard_select', 'default');
        $settings['header_banner_select'] = Setting::get('bootstrap_theme_header_banner_select', 'default');
        $settings['header_banner_content'] = Setting::get('bootstrap_theme_header_banner_content', '');
        $settings['header_banner_always_show'] = filter_var(Setting::get('bootstrap_theme_header_banner_always_show', false), FILTER_VALIDATE_BOOLEAN);
        $settings['header_banner_icon'] = Setting::get('bootstrap_theme_header_banner_icon', '');
        return $settings;
    }

    /**
     * «سربرگ ‹ سربرگ (تنظیمات بیشتر)» — معادل $rules (هدف update()).
     */
    private function headerExtraRules(): array
    {
        $rules = [];
        $rules['menu_hover_bg_overlay_enabled'] = ['nullable', 'boolean'];
        $rules['menu_hover_opacity_enabled'] = ['nullable', 'boolean'];
        $rules['menu_hover_effect'] = ['nullable', 'string', 'in:' . implode(',', self::MENU_HOVER_EFFECT_OPTIONS)];
        $rules['menu_dropdown_effect'] = ['nullable', 'string', 'in:' . implode(',', self::MENU_DROPDOWN_EFFECT_OPTIONS)];
        $rules['menu_inner_effect'] = ['nullable', 'string', 'in:' . implode(',', self::MENU_INNER_EFFECT_OPTIONS)];
        $rules['header_extra_dashboard_select'] = ['nullable', 'string', 'regex:/^(default|page:\d+)$/'];
        $rules['header_banner_select'] = ['nullable', 'string', 'regex:/^(default|page:\d+)$/'];
        $rules['header_banner_content'] = ['nullable', 'string', 'max:5000'];
        $rules['header_banner_always_show'] = ['nullable', 'boolean'];
        $rules['header_banner_icon'] = ['nullable', 'string', 'max:100'];
        return $rules;
    }

    /**
     * «سربرگ ‹ سربرگ (تنظیمات بیشتر)» — ذخیره (هدف update())؛ عیناً همون شرط‌های قبلی.
     */
    private function applyHeaderExtraSettings(array $data): void
    {
        if (isset($data['menu_hover_bg_overlay_enabled'])) {
            Setting::set('bootstrap_theme_menu_hover_bg_overlay_enabled', $data['menu_hover_bg_overlay_enabled'] ? '1' : '0');
        }
        if (isset($data['menu_hover_opacity_enabled'])) {
            Setting::set('bootstrap_theme_menu_hover_opacity_enabled', $data['menu_hover_opacity_enabled'] ? '1' : '0');
        }
        if (isset($data['menu_hover_effect'])) {
            Setting::set('bootstrap_theme_menu_hover_effect', $data['menu_hover_effect']);
        }
        if (isset($data['menu_dropdown_effect'])) {
            Setting::set('bootstrap_theme_menu_dropdown_effect', $data['menu_dropdown_effect']);
        }
        if (isset($data['menu_inner_effect'])) {
            Setting::set('bootstrap_theme_menu_inner_effect', $data['menu_inner_effect']);
        }
        if (isset($data['header_extra_dashboard_select'])) {
            Setting::set('bootstrap_theme_header_extra_dashboard_select', $data['header_extra_dashboard_select']);
        }
        if (isset($data['header_banner_select'])) {
            Setting::set('bootstrap_theme_header_banner_select', $data['header_banner_select']);
        }
        if (array_key_exists('header_banner_content', $data)) {
            Setting::set('bootstrap_theme_header_banner_content', $data['header_banner_content']);
        }
        if (isset($data['header_banner_always_show'])) {
            Setting::set('bootstrap_theme_header_banner_always_show', $data['header_banner_always_show'] ? '1' : '0');
        }
        if (array_key_exists('header_banner_icon', $data)) {
            Setting::set('bootstrap_theme_header_banner_icon', $data['header_banner_icon']);
        }
    }

    /**
     * «سربرگ ‹ ثابت (ناوبری موبایل)» (Capture100/101/102) — معادل $settings (هدف edit()).
     * فهرست همه‌ی فایل‌های این بخش: بالای admin/themes/bootstrap-customizer/header-mobile-nav.blade.php
     */
    private function headerMobileNavDefaults(): array
    {
        $settings = [];
        $settings['mobile_nav_enabled'] = filter_var(Setting::get('bootstrap_theme_mobile_nav_enabled', false), FILTER_VALIDATE_BOOLEAN);
        $settings['mobile_nav_items'] = self::decodeArraySetting('bootstrap_theme_mobile_nav_items', []);
        $settings['mobile_nav_items_title_mode'] = Setting::get('bootstrap_theme_mobile_nav_items_title_mode', 'disabled');
        $settings['mobile_nav_active_style_enabled'] = filter_var(Setting::get('bootstrap_theme_mobile_nav_active_style_enabled', false), FILTER_VALIDATE_BOOLEAN);
        $settings['mobile_nav_expand_enabled'] = filter_var(Setting::get('bootstrap_theme_mobile_nav_expand_enabled', false), FILTER_VALIDATE_BOOLEAN);
        $settings['mobile_nav_expand_icon'] = Setting::get('bootstrap_theme_mobile_nav_expand_icon', '');
        $settings['mobile_nav_expand_icon_position'] = Setting::get('bootstrap_theme_mobile_nav_expand_icon_position', '1');
        $settings['mobile_nav_expand_icon_size'] = (int) Setting::get('bootstrap_theme_mobile_nav_expand_icon_size', 28);
        $settings['mobile_nav_inner_menus'] = self::decodeArraySetting('bootstrap_theme_mobile_nav_inner_menus', []);
        return $settings;
    }

    /**
     * «سربرگ ‹ ثابت (ناوبری موبایل)» — معادل $rules (هدف update()): «موارد»/«منوهای داخلی» هر دو آرایه‌ی آزاد
     * از آبجکت‌هان (repeater واقعی).
     */
    private function headerMobileNavRules(): array
    {
        $rules = [];
        $rules['mobile_nav_enabled'] = ['nullable', 'boolean'];
        $rules['mobile_nav_items'] = ['nullable', 'array'];
        $rules['mobile_nav_items_title_mode'] = ['nullable', 'string', 'in:' . implode(',', self::MOBILE_NAV_ITEMS_TITLE_MODE_OPTIONS)];
        $rules['mobile_nav_active_style_enabled'] = ['nullable', 'boolean'];
        $rules['mobile_nav_expand_enabled'] = ['nullable', 'boolean'];
        $rules['mobile_nav_expand_icon'] = ['nullable', 'string', 'max:100'];
        $rules['mobile_nav_expand_icon_position'] = ['nullable', 'string', 'in:' . implode(',', self::MOBILE_NAV_EXPAND_ICON_POSITION_OPTIONS)];
        $rules['mobile_nav_expand_icon_size'] = ['nullable', 'integer', 'min:8', 'max:200'];
        $rules['mobile_nav_inner_menus'] = ['nullable', 'array'];
        return $rules;
    }

    /**
     * «سربرگ ‹ ثابت (ناوبری موبایل)» — ذخیره (هدف update())؛ عیناً همون شرط‌های قبلی.
     */
    private function applyHeaderMobileNavSettings(array $data): void
    {
        if (isset($data['mobile_nav_enabled'])) {
            Setting::set('bootstrap_theme_mobile_nav_enabled', $data['mobile_nav_enabled'] ? '1' : '0');
        }
        if (isset($data['mobile_nav_items'])) {
            Setting::set('bootstrap_theme_mobile_nav_items', json_encode($data['mobile_nav_items'], JSON_UNESCAPED_UNICODE));
        }
        if (isset($data['mobile_nav_items_title_mode'])) {
            Setting::set('bootstrap_theme_mobile_nav_items_title_mode', $data['mobile_nav_items_title_mode']);
        }
        if (isset($data['mobile_nav_active_style_enabled'])) {
            Setting::set('bootstrap_theme_mobile_nav_active_style_enabled', $data['mobile_nav_active_style_enabled'] ? '1' : '0');
        }
        if (isset($data['mobile_nav_expand_enabled'])) {
            Setting::set('bootstrap_theme_mobile_nav_expand_enabled', $data['mobile_nav_expand_enabled'] ? '1' : '0');
        }
        if (array_key_exists('mobile_nav_expand_icon', $data)) {
            Setting::set('bootstrap_theme_mobile_nav_expand_icon', $data['mobile_nav_expand_icon']);
        }
        if (isset($data['mobile_nav_expand_icon_position'])) {
            Setting::set('bootstrap_theme_mobile_nav_expand_icon_position', $data['mobile_nav_expand_icon_position']);
        }
        if (isset($data['mobile_nav_expand_icon_size'])) {
            Setting::set('bootstrap_theme_mobile_nav_expand_icon_size', (string) $data['mobile_nav_expand_icon_size']);
        }
        if (isset($data['mobile_nav_inner_menus'])) {
            Setting::set('bootstrap_theme_mobile_nav_inner_menus', json_encode($data['mobile_nav_inner_menus'], JSON_UNESCAPED_UNICODE));
        }
    }

    /**
     * «سربرگ ‹ عنوان و راهنمای مسیر» (Capture103) — معادل $settings (هدف edit()).
     * فهرست همه‌ی فایل‌های این بخش: بالای admin/themes/bootstrap-customizer/header-title-breadcrumb.blade.php
     */
    private function headerTitleBreadcrumbDefaults(): array
    {
        $settings = [];
        $settings['title_breadcrumb_header_position'] = Setting::get('bootstrap_theme_title_breadcrumb_header_position', 'default');
        $settings['title_breadcrumb_type'] = Setting::get('bootstrap_theme_title_breadcrumb_type', 'default');
        $settings['title_breadcrumb_custom_image'] = (string) Setting::get('bootstrap_theme_title_breadcrumb_custom_image', '');
        $settings['title_breadcrumb_custom_shortcode'] = (string) Setting::get('bootstrap_theme_title_breadcrumb_custom_shortcode', '');
        $settings['title_breadcrumb_custom_page'] = (string) Setting::get('bootstrap_theme_title_breadcrumb_custom_page', 'default');
        $settings['title_breadcrumb_location'] = Setting::get('bootstrap_theme_title_breadcrumb_location', 'default');
        $settings['title_breadcrumb_hide'] = filter_var(Setting::get('bootstrap_theme_title_breadcrumb_hide', false), FILTER_VALIDATE_BOOLEAN);
        $settings['title_breadcrumb_home_type'] = Setting::get('bootstrap_theme_title_breadcrumb_home_type', 'icon');
        $settings['title_breadcrumb_home_icon'] = Setting::get('bootstrap_theme_title_breadcrumb_home_icon', '');
        $settings['title_breadcrumb_separator_icon'] = Setting::get('bootstrap_theme_title_breadcrumb_separator_icon', '');
        $settings['title_breadcrumb_particles_enabled'] = filter_var(Setting::get('bootstrap_theme_title_breadcrumb_particles_enabled', false), FILTER_VALIDATE_BOOLEAN);
        $settings['title_breadcrumb_particles_color'] = Setting::get('bootstrap_theme_title_breadcrumb_particles_color', '');
        $settings['title_breadcrumb_particles_shape'] = Setting::get('bootstrap_theme_title_breadcrumb_particles_shape', 'circle');
        $settings['title_breadcrumb_particles_size_min'] = (int) Setting::get('bootstrap_theme_title_breadcrumb_particles_size_min', 2);
        $settings['title_breadcrumb_particles_size_max'] = (int) Setting::get('bootstrap_theme_title_breadcrumb_particles_size_max', 5);
        $settings['title_breadcrumb_particles_density'] = (int) Setting::get('bootstrap_theme_title_breadcrumb_particles_density', 80);
        $settings['title_breadcrumb_particles_speed'] = (float) Setting::get('bootstrap_theme_title_breadcrumb_particles_speed', 1);
        $settings['title_breadcrumb_particles_opacity'] = (float) Setting::get('bootstrap_theme_title_breadcrumb_particles_opacity', 1);
        return $settings;
    }

    /**
     * «سربرگ ‹ عنوان و راهنمای مسیر» — معادل $rules (هدف update()).
     */
    private function headerTitleBreadcrumbRules(): array
    {
        $rules = [];
        $rules['title_breadcrumb_header_position'] = ['nullable', 'string', 'in:' . implode(',', self::TITLE_HEADER_POSITION_OPTIONS)];
        $rules['title_breadcrumb_type'] = ['nullable', 'string', 'in:' . implode(',', self::TITLE_TYPE_OPTIONS)];
        $rules['title_breadcrumb_custom_image'] = ['nullable', 'string', 'max:2048'];
        $rules['title_breadcrumb_custom_shortcode'] = ['nullable', 'string', 'max:65000'];
        $rules['title_breadcrumb_custom_page'] = ['nullable', 'string', 'regex:/^(default|page:\d+)$/'];
        $rules['title_breadcrumb_location'] = ['nullable', 'string', 'in:' . implode(',', self::TITLE_LOCATION_OPTIONS)];
        $rules['title_breadcrumb_hide'] = ['nullable', 'boolean'];
        $rules['title_breadcrumb_home_type'] = ['nullable', 'string', 'in:' . implode(',', self::TITLE_HOME_TYPE_OPTIONS)];
        $rules['title_breadcrumb_home_icon'] = ['nullable', 'string', 'max:100'];
        $rules['title_breadcrumb_separator_icon'] = ['nullable', 'string', 'max:100'];
        $rules['title_breadcrumb_particles_enabled'] = ['nullable', 'boolean'];
        $rules['title_breadcrumb_particles_color'] = ['nullable', 'string', 'max:50'];
        $rules['title_breadcrumb_particles_shape'] = ['nullable', 'string', 'in:' . implode(',', self::TITLE_PARTICLES_SHAPE_OPTIONS)];
        $rules['title_breadcrumb_particles_size_min'] = ['nullable', 'integer', 'min:1', 'max:50'];
        $rules['title_breadcrumb_particles_size_max'] = ['nullable', 'integer', 'min:1', 'max:50'];
        $rules['title_breadcrumb_particles_density'] = ['nullable', 'integer', 'min:20', 'max:200'];
        $rules['title_breadcrumb_particles_speed'] = ['nullable', 'numeric', 'min:0.5', 'max:5'];
        $rules['title_breadcrumb_particles_opacity'] = ['nullable', 'numeric', 'min:0.1', 'max:1'];
        return $rules;
    }

    /**
     * «سربرگ ‹ عنوان و راهنمای مسیر» — ذخیره (هدف update())؛ عیناً همون شرط‌های قبلی.
     */
    private function applyHeaderTitleBreadcrumbSettings(array $data): void
    {
        if (isset($data['title_breadcrumb_header_position'])) {
            Setting::set('bootstrap_theme_title_breadcrumb_header_position', $data['title_breadcrumb_header_position']);
        }
        if (isset($data['title_breadcrumb_type'])) {
            Setting::set('bootstrap_theme_title_breadcrumb_type', $data['title_breadcrumb_type']);
        }
        // «نوع عنوان» دلخواه — خالی هم ذخیره می‌شه (پاک‌کردن)
        foreach (['title_breadcrumb_custom_image', 'title_breadcrumb_custom_shortcode', 'title_breadcrumb_custom_page'] as $tbKey) {
            if (array_key_exists($tbKey, $data)) {
                Setting::set('bootstrap_theme_' . $tbKey, (string) ($data[$tbKey] ?? ($tbKey === 'title_breadcrumb_custom_page' ? 'default' : '')));
            }
        }
        if (isset($data['title_breadcrumb_location'])) {
            Setting::set('bootstrap_theme_title_breadcrumb_location', $data['title_breadcrumb_location']);
        }
        if (isset($data['title_breadcrumb_hide'])) {
            Setting::set('bootstrap_theme_title_breadcrumb_hide', $data['title_breadcrumb_hide'] ? '1' : '0');
        }
        if (isset($data['title_breadcrumb_home_type'])) {
            Setting::set('bootstrap_theme_title_breadcrumb_home_type', $data['title_breadcrumb_home_type']);
        }
        if (array_key_exists('title_breadcrumb_home_icon', $data)) {
            Setting::set('bootstrap_theme_title_breadcrumb_home_icon', $data['title_breadcrumb_home_icon']);
        }
        if (array_key_exists('title_breadcrumb_separator_icon', $data)) {
            Setting::set('bootstrap_theme_title_breadcrumb_separator_icon', $data['title_breadcrumb_separator_icon']);
        }
        if (isset($data['title_breadcrumb_particles_enabled'])) {
            Setting::set('bootstrap_theme_title_breadcrumb_particles_enabled', $data['title_breadcrumb_particles_enabled'] ? '1' : '0');
        }
        if (array_key_exists('title_breadcrumb_particles_color', $data)) {
            Setting::set('bootstrap_theme_title_breadcrumb_particles_color', $data['title_breadcrumb_particles_color']);
        }
        if (isset($data['title_breadcrumb_particles_shape'])) {
            Setting::set('bootstrap_theme_title_breadcrumb_particles_shape', $data['title_breadcrumb_particles_shape']);
        }
        if (isset($data['title_breadcrumb_particles_size_min'])) {
            Setting::set('bootstrap_theme_title_breadcrumb_particles_size_min', (string) $data['title_breadcrumb_particles_size_min']);
        }
        if (isset($data['title_breadcrumb_particles_size_max'])) {
            Setting::set('bootstrap_theme_title_breadcrumb_particles_size_max', (string) $data['title_breadcrumb_particles_size_max']);
        }
        if (isset($data['title_breadcrumb_particles_density'])) {
            Setting::set('bootstrap_theme_title_breadcrumb_particles_density', (string) $data['title_breadcrumb_particles_density']);
        }
        if (isset($data['title_breadcrumb_particles_speed'])) {
            Setting::set('bootstrap_theme_title_breadcrumb_particles_speed', (string) $data['title_breadcrumb_particles_speed']);
        }
        if (isset($data['title_breadcrumb_particles_opacity'])) {
            Setting::set('bootstrap_theme_title_breadcrumb_particles_opacity', (string) $data['title_breadcrumb_particles_opacity']);
        }
    }

    /**
     * «پاورقی ‹ پاورقی (جداکننده)» — معادل $settings (هدف edit()): ۱۰۰٪ منطبق با «عنوان و راهنمای مسیر
     * (جداکننده)»، فقط Setting namespace مستقل.
     * فهرست همه‌ی فایل‌های این بخش: بالای admin/themes/bootstrap-customizer/footer-divider.blade.php
     */
    private function footerDividerDefaults(): array
    {
        $settings = [];
        $settings['footer_divider'] = Setting::get('bootstrap_theme_footer_divider', 'disabled');
        $settings['footer_divider_transform'] = Setting::get('bootstrap_theme_footer_divider_transform', 'default');
        $settings['footer_divider_width'] = (int) Setting::get('bootstrap_theme_footer_divider_width', 100);
        $settings['footer_divider_height'] = (int) Setting::get('bootstrap_theme_footer_divider_height', 100);
        $settings['footer_divider_height_tablet'] = bs_divider_inherit_value(Setting::get('bootstrap_theme_footer_divider_height_tablet', ''));
        $settings['footer_divider_height_mobile'] = bs_divider_inherit_value(Setting::get('bootstrap_theme_footer_divider_height_mobile', ''));
        $settings['footer_divider_color_1'] = Setting::get('bootstrap_theme_footer_divider_color_1', '');
        $settings['footer_divider_color_2'] = Setting::get('bootstrap_theme_footer_divider_color_2', '');
        $settings['footer_divider_color_3'] = Setting::get('bootstrap_theme_footer_divider_color_3', '');
        $settings['footer_divider_gap_enabled'] = filter_var(Setting::get('bootstrap_theme_footer_divider_gap_enabled', false), FILTER_VALIDATE_BOOLEAN);
        $settings['footer_divider_priority_top'] = filter_var(Setting::get('bootstrap_theme_footer_divider_priority_top', false), FILTER_VALIDATE_BOOLEAN);
        // راهنمای پنل (فقط نمایش): پاورقی ساخته‌شده با آرت‌منتور (`__footer__`) فعاله — همون شرط frontend/partials/_footer.blade.php
        $settings['footer_divider_builder_footer'] = module_active('art-mentor')
            && ! empty(\App\Models\Page::where('slug', '__footer__')->first()?->config['containers']);
        return $settings;
    }

    /**
     * «پاورقی ‹ پاورقی (جداکننده)» — معادل $rules (هدف update()); همون فهرست‌های مشترک TITLE_DIVIDER_*.
     */
    private function footerDividerRules(): array
    {
        $rules = [];
        $rules['footer_divider'] = ['nullable', 'string', 'in:' . implode(',', self::TITLE_DIVIDER_OPTIONS)];
        $rules['footer_divider_transform'] = ['nullable', 'string', 'in:' . implode(',', self::TITLE_DIVIDER_TRANSFORM_OPTIONS)];
        $rules['footer_divider_width'] = ['nullable', 'integer', 'min:10', 'max:200'];
        $rules['footer_divider_height'] = ['nullable', 'integer', 'min:10', 'max:500'];
        $rules['footer_divider_height_tablet'] = ['nullable', 'integer', 'min:10', 'max:500'];
        $rules['footer_divider_height_mobile'] = ['nullable', 'integer', 'min:10', 'max:500'];
        $rules['footer_divider_color_1'] = ['nullable', 'string', 'max:50'];
        $rules['footer_divider_color_2'] = ['nullable', 'string', 'max:50'];
        $rules['footer_divider_color_3'] = ['nullable', 'string', 'max:50'];
        $rules['footer_divider_gap_enabled'] = ['nullable', 'boolean'];
        $rules['footer_divider_priority_top'] = ['nullable', 'boolean'];
        return $rules;
    }

    /**
     * «پاورقی ‹ پاورقی (جداکننده)» — ذخیره‌سازی واقعی در update() (همون نقطه‌ی قبلی).
     */
    private function applyFooterDividerSettings(array $data): void
    {
        if (isset($data['footer_divider'])) {
            Setting::set('bootstrap_theme_footer_divider', $data['footer_divider']);
        }
        if (isset($data['footer_divider_transform'])) {
            Setting::set('bootstrap_theme_footer_divider_transform', $data['footer_divider_transform']);
        }
        if (isset($data['footer_divider_width'])) {
            Setting::set('bootstrap_theme_footer_divider_width', (string) $data['footer_divider_width']);
        }
        if (isset($data['footer_divider_height'])) {
            Setting::set('bootstrap_theme_footer_divider_height', (string) $data['footer_divider_height']);
        }
        if (array_key_exists('footer_divider_height_tablet', $data)) { // null/'' = «خودکار» (ارث از اندازه‌ی بزرگ‌تر)
            Setting::set('bootstrap_theme_footer_divider_height_tablet', (string) $data['footer_divider_height_tablet']);
        }
        if (array_key_exists('footer_divider_height_mobile', $data)) { // null/'' = «خودکار» (ارث از اندازه‌ی بزرگ‌تر)
            Setting::set('bootstrap_theme_footer_divider_height_mobile', (string) $data['footer_divider_height_mobile']);
        }
        if (array_key_exists('footer_divider_color_1', $data)) {
            Setting::set('bootstrap_theme_footer_divider_color_1', $data['footer_divider_color_1']);
        }
        if (array_key_exists('footer_divider_color_2', $data)) {
            Setting::set('bootstrap_theme_footer_divider_color_2', $data['footer_divider_color_2']);
        }
        if (array_key_exists('footer_divider_color_3', $data)) {
            Setting::set('bootstrap_theme_footer_divider_color_3', $data['footer_divider_color_3']);
        }
        if (isset($data['footer_divider_gap_enabled'])) {
            Setting::set('bootstrap_theme_footer_divider_gap_enabled', $data['footer_divider_gap_enabled'] ? '1' : '0');
        }
        if (isset($data['footer_divider_priority_top'])) {
            Setting::set('bootstrap_theme_footer_divider_priority_top', $data['footer_divider_priority_top'] ? '1' : '0');
        }
    }

    /**
     * «سربرگ ‹ عنوان و راهنمای مسیر (جداکننده)» (Capture259) — معادل $settings (هدف edit()).
     * فهرست همه‌ی فایل‌های این بخش: بالای admin/themes/bootstrap-customizer/header-title-breadcrumb-divider.blade.php
     */
    private function headerTitleDividerDefaults(): array
    {
        $settings = [];
        $settings['title_breadcrumb_divider'] = Setting::get('bootstrap_theme_title_breadcrumb_divider', 'disabled');
        $settings['title_breadcrumb_divider_transform'] = Setting::get('bootstrap_theme_title_breadcrumb_divider_transform', 'default');
        $settings['title_breadcrumb_divider_width'] = (int) Setting::get('bootstrap_theme_title_breadcrumb_divider_width', 100);
        $settings['title_breadcrumb_divider_height'] = (int) Setting::get('bootstrap_theme_title_breadcrumb_divider_height', 100);
        $settings['title_breadcrumb_divider_height_tablet'] = bs_divider_inherit_value(Setting::get('bootstrap_theme_title_breadcrumb_divider_height_tablet', ''));
        $settings['title_breadcrumb_divider_height_mobile'] = bs_divider_inherit_value(Setting::get('bootstrap_theme_title_breadcrumb_divider_height_mobile', ''));
        $settings['title_breadcrumb_divider_color_1'] = Setting::get('bootstrap_theme_title_breadcrumb_divider_color_1', '');
        $settings['title_breadcrumb_divider_color_2'] = Setting::get('bootstrap_theme_title_breadcrumb_divider_color_2', '');
        $settings['title_breadcrumb_divider_color_3'] = Setting::get('bootstrap_theme_title_breadcrumb_divider_color_3', '');
        $settings['title_breadcrumb_divider_gap_enabled'] = filter_var(Setting::get('bootstrap_theme_title_breadcrumb_divider_gap_enabled', false), FILTER_VALIDATE_BOOLEAN);
        $settings['title_breadcrumb_divider_priority_top'] = filter_var(Setting::get('bootstrap_theme_title_breadcrumb_divider_priority_top', false), FILTER_VALIDATE_BOOLEAN);
        return $settings;
    }

    /**
     * «سربرگ ‹ عنوان و راهنمای مسیر (جداکننده)» — معادل $rules (هدف update())؛ ثابت‌های TITLE_DIVIDER_*_OPTIONS
     * مشترک با «پاورقی ‹ جداکننده».
     */
    private function headerTitleDividerRules(): array
    {
        $rules = [];
        $rules['title_breadcrumb_divider'] = ['nullable', 'string', 'in:' . implode(',', self::TITLE_DIVIDER_OPTIONS)];
        $rules['title_breadcrumb_divider_transform'] = ['nullable', 'string', 'in:' . implode(',', self::TITLE_DIVIDER_TRANSFORM_OPTIONS)];
        $rules['title_breadcrumb_divider_width'] = ['nullable', 'integer', 'min:10', 'max:200'];
        $rules['title_breadcrumb_divider_height'] = ['nullable', 'integer', 'min:10', 'max:500'];
        $rules['title_breadcrumb_divider_height_tablet'] = ['nullable', 'integer', 'min:10', 'max:500'];
        $rules['title_breadcrumb_divider_height_mobile'] = ['nullable', 'integer', 'min:10', 'max:500'];
        $rules['title_breadcrumb_divider_color_1'] = ['nullable', 'string', 'max:50'];
        $rules['title_breadcrumb_divider_color_2'] = ['nullable', 'string', 'max:50'];
        $rules['title_breadcrumb_divider_color_3'] = ['nullable', 'string', 'max:50'];
        $rules['title_breadcrumb_divider_gap_enabled'] = ['nullable', 'boolean'];
        $rules['title_breadcrumb_divider_priority_top'] = ['nullable', 'boolean'];
        return $rules;
    }

    /**
     * «سربرگ ‹ عنوان و راهنمای مسیر (جداکننده)» — ذخیره (هدف update())؛ عیناً همون شرط‌های قبلی.
     */
    private function applyHeaderTitleDividerSettings(array $data): void
    {
        if (isset($data['title_breadcrumb_divider'])) {
            Setting::set('bootstrap_theme_title_breadcrumb_divider', $data['title_breadcrumb_divider']);
        }
        if (isset($data['title_breadcrumb_divider_transform'])) {
            Setting::set('bootstrap_theme_title_breadcrumb_divider_transform', $data['title_breadcrumb_divider_transform']);
        }
        if (isset($data['title_breadcrumb_divider_width'])) {
            Setting::set('bootstrap_theme_title_breadcrumb_divider_width', (string) $data['title_breadcrumb_divider_width']);
        }
        if (isset($data['title_breadcrumb_divider_height'])) {
            Setting::set('bootstrap_theme_title_breadcrumb_divider_height', (string) $data['title_breadcrumb_divider_height']);
        }
        if (array_key_exists('title_breadcrumb_divider_height_tablet', $data)) { // null/'' = «خودکار» (ارث از اندازه‌ی بزرگ‌تر)
            Setting::set('bootstrap_theme_title_breadcrumb_divider_height_tablet', (string) $data['title_breadcrumb_divider_height_tablet']);
        }
        if (array_key_exists('title_breadcrumb_divider_height_mobile', $data)) { // null/'' = «خودکار» (ارث از اندازه‌ی بزرگ‌تر)
            Setting::set('bootstrap_theme_title_breadcrumb_divider_height_mobile', (string) $data['title_breadcrumb_divider_height_mobile']);
        }
        if (array_key_exists('title_breadcrumb_divider_color_1', $data)) {
            Setting::set('bootstrap_theme_title_breadcrumb_divider_color_1', $data['title_breadcrumb_divider_color_1']);
        }
        if (array_key_exists('title_breadcrumb_divider_color_2', $data)) {
            Setting::set('bootstrap_theme_title_breadcrumb_divider_color_2', $data['title_breadcrumb_divider_color_2']);
        }
        if (array_key_exists('title_breadcrumb_divider_color_3', $data)) {
            Setting::set('bootstrap_theme_title_breadcrumb_divider_color_3', $data['title_breadcrumb_divider_color_3']);
        }
        if (isset($data['title_breadcrumb_divider_gap_enabled'])) {
            Setting::set('bootstrap_theme_title_breadcrumb_divider_gap_enabled', $data['title_breadcrumb_divider_gap_enabled'] ? '1' : '0');
        }
        if (isset($data['title_breadcrumb_divider_priority_top'])) {
            Setting::set('bootstrap_theme_title_breadcrumb_divider_priority_top', $data['title_breadcrumb_divider_priority_top'] ? '1' : '0');
        }
    }

    /**
     * «سربرگ ‹ سربرگ (چسبان)» (Capture245) — معادل $settings (هدف edit()). یک صفحه‌ی کاملاً مستقل و
     * جدا از توگل «سربرگ چسبان»ی «الگوی دلخواه»؛ عمداً کلید متفاوت (`sticky_page_*` نه
     * `header_sticky_*`) تا با اون سه Setting قدیمی تداخل نکنه.
     * فهرست همه‌ی فایل‌های این بخش: بالای admin/themes/bootstrap-customizer/header-sticky.blade.php
     */
    private function headerStickyDefaults(): array
    {
        $settings = [];
        // ذخیره‌نشده = «سربرگ اصلی چسبان» — همون رفتار واقعی سایت (App\Support\HeaderSticky::main()).
        $settings['sticky_page_type'] = Setting::get('bootstrap_theme_sticky_page_type', 'main-sticky');
        $settings['sticky_page_smart_enabled'] = filter_var(Setting::get('bootstrap_theme_sticky_page_smart_enabled', false), FILTER_VALIDATE_BOOLEAN);
        $settings['sticky_page_mobile_type'] = Setting::get('bootstrap_theme_sticky_page_mobile_type', '');
        return $settings;
    }

    /**
     * «سربرگ ‹ سربرگ (چسبان)» — معادل $rules (هدف update()).
     */
    private function headerStickyRules(): array
    {
        $rules = [];
        $rules['sticky_page_type'] = ['nullable', 'string', 'in:' . implode(',', self::STICKY_PAGE_TYPE_OPTIONS)];
        $rules['sticky_page_smart_enabled'] = ['nullable', 'boolean'];
        $rules['sticky_page_mobile_type'] = ['nullable', 'string', 'in:' . implode(',', self::STICKY_PAGE_MOBILE_TYPE_OPTIONS)];
        return $rules;
    }

    /**
     * «سربرگ ‹ سربرگ (چسبان)» — ذخیره (هدف update())؛ عیناً همون شرط‌های قبلی.
     */
    private function applyHeaderStickySettings(array $data): void
    {
        if (isset($data['sticky_page_type'])) {
            Setting::set('bootstrap_theme_sticky_page_type', $data['sticky_page_type']);
        }
        if (isset($data['sticky_page_smart_enabled'])) {
            Setting::set('bootstrap_theme_sticky_page_smart_enabled', $data['sticky_page_smart_enabled'] ? '1' : '0');
        }
        if (array_key_exists('sticky_page_mobile_type', $data)) {
            Setting::set('bootstrap_theme_sticky_page_mobile_type', $data['sticky_page_mobile_type']);
        }
    }

    /**
     * «سربرگ ‹ سربرگ (الگوی دلخواه)» — معادل $settings (هدف edit()): دو دراپ‌داون الگو
     * + «سربرگ چسبان» (سه فیلد). داده‌ی صفحات دراپ‌داون‌ها (header_pattern_pages/
     * header_pattern_plain_pages) مشترک چند بخشه و در خودِ edit() می‌مونه.
     * فهرست همه‌ی فایل‌های این بخش: بالای admin/themes/bootstrap-customizer/header-pattern.blade.php
     */
    private function headerPatternDefaults(): array
    {
        $settings = [];
        $settings['header_pattern_select'] = Setting::get('bootstrap_theme_header_pattern_select', 'default');
        $settings['header_pattern_tablet_mobile'] = Setting::get('bootstrap_theme_header_pattern_tablet_mobile', 'default');
        $settings['header_sticky_enabled'] = filter_var(Setting::get('bootstrap_theme_header_sticky_enabled', false), FILTER_VALIDATE_BOOLEAN);
        $settings['header_sticky_smart'] = filter_var(Setting::get('bootstrap_theme_header_sticky_smart', false), FILTER_VALIDATE_BOOLEAN);
        $settings['header_sticky_custom_select'] = Setting::get('bootstrap_theme_header_sticky_custom_select', 'default');
        return $settings;
    }

    /**
     * «سربرگ ‹ سربرگ (الگوی دلخواه)» — معادل $rules (هدف update()). مقدار یا
     * 'default' یا 'page:{id}' (شناسه‌ی واقعی یک صفحه، از هر دو گروه «کتابخانه
     * المنتور»/«برگه‌ها» — چون هر دو در واقع همون جدول `pages`ان، فقط برای نمایش
     * گروه‌بندی شدن، نیازی به پیشوند جدا نیست).
     */
    private function headerPatternRules(): array
    {
        $rules = [];
        $rules['header_pattern_select'] = ['nullable', 'string', 'regex:/^(default|page:\d+)$/'];
        $rules['header_pattern_tablet_mobile'] = ['nullable', 'string', 'regex:/^(default|page:\d+)$/'];
        $rules['header_sticky_enabled'] = ['nullable', 'boolean'];
        $rules['header_sticky_smart'] = ['nullable', 'boolean'];
        $rules['header_sticky_custom_select'] = ['nullable', 'string', 'regex:/^(default|page:\d+)$/'];
        return $rules;
    }

    /**
     * «سربرگ ‹ سربرگ (الگوی دلخواه)» — ذخیره‌سازی واقعی در update(). (نوشتن
     * سه کلید «سربرگ چسبان» حالا قبل از دو کلید پاورقیه، نه بعدش — کلیدها
     * مستقل‌ان و وضعیت نهایی DB یکسانه، تأیید با dump قبل/بعد.)
     */
    private function applyHeaderPatternSettings(array $data): void
    {
        if (isset($data['header_pattern_select'])) {
            Setting::set('bootstrap_theme_header_pattern_select', $data['header_pattern_select']);
        }
        if (isset($data['header_pattern_tablet_mobile'])) {
            Setting::set('bootstrap_theme_header_pattern_tablet_mobile', $data['header_pattern_tablet_mobile']);
        }
        if (isset($data['header_sticky_enabled'])) {
            Setting::set('bootstrap_theme_header_sticky_enabled', $data['header_sticky_enabled'] ? '1' : '0');
        }
        if (isset($data['header_sticky_smart'])) {
            Setting::set('bootstrap_theme_header_sticky_smart', $data['header_sticky_smart'] ? '1' : '0');
        }
        if (isset($data['header_sticky_custom_select'])) {
            Setting::set('bootstrap_theme_header_sticky_custom_select', $data['header_sticky_custom_select']);
        }
    }

    /**
     * «پاورقی ‹ پاورقی (الگوی دلخواه)» (Capture263) — معادل $settings (هدف edit()): دو دراپ‌داون الگو.
     * داده‌ی صفحات دراپ‌داون‌ها (header_pattern_pages/header_pattern_plain_pages) مشترکه و در edit() می‌مونه.
     * فهرست همه‌ی فایل‌های این بخش: بالای admin/themes/bootstrap-customizer/footer-pattern.blade.php
     */
    private function footerPatternDefaults(): array
    {
        $settings = [];
        $settings['footer_pattern_select'] = Setting::get('bootstrap_theme_footer_pattern_select', 'default');
        $settings['footer_pattern_tablet_mobile'] = Setting::get('bootstrap_theme_footer_pattern_tablet_mobile', 'default');
        return $settings;
    }

    /**
     * «پاورقی ‹ پاورقی (الگوی دلخواه)» — معادل $rules (هدف update()): همون قرارداد 'default' یا 'page:{id}'.
     */
    private function footerPatternRules(): array
    {
        $rules = [];
        $rules['footer_pattern_select'] = ['nullable', 'string', 'regex:/^(default|page:\d+)$/'];
        $rules['footer_pattern_tablet_mobile'] = ['nullable', 'string', 'regex:/^(default|page:\d+)$/'];
        return $rules;
    }

    /**
     * «پاورقی ‹ پاورقی (الگوی دلخواه)» — ذخیره‌سازی واقعی در update() (همون نقطه‌ی قبلی، بعد از سربرگ).
     */
    private function applyFooterPatternSettings(array $data): void
    {
        if (isset($data['footer_pattern_select'])) {
            Setting::set('bootstrap_theme_footer_pattern_select', $data['footer_pattern_select']);
        }
        if (isset($data['footer_pattern_tablet_mobile'])) {
            Setting::set('bootstrap_theme_footer_pattern_tablet_mobile', $data['footer_pattern_tablet_mobile']);
        }
    }

    /**
     * «سربرگ ‹ شبکه‌های اجتماعی» — معادل $settings (هدف edit()).
     * فهرست همه‌ی فایل‌های این بخش: بالای admin/themes/bootstrap-customizer/header-social.blade.php
     */
    private function headerSocialDefaults(): array
    {
        $settings = [];
        $settings['header_social_networks'] = self::decodeArraySetting('bootstrap_theme_header_social_networks', []);
        $settings['header_social_hover_effect'] = Setting::get('bootstrap_theme_header_social_hover_effect', 'disabled');
        $settings['header_social_color_mode'] = Setting::get('bootstrap_theme_header_social_color_mode', 'default');
        $settings['header_social_hint_position'] = Setting::get('bootstrap_theme_header_social_hint_position', 'default');
        return $settings;
    }

    /**
     * «سربرگ ‹ شبکه‌های اجتماعی» — معادل $rules (هدف update()). لیست آیتم‌ها
     * یک آرایه‌ی آزاد از آبجکت‌هاست (repeater واقعی، نه یک لیست ساده‌ی
     * رشته‌ای مثل بقیه‌ی فیلدهای آرایه‌ای این کنترلر)؛ اعتبارسنجی
     * فیلد‌به‌فیلدِ هر آیتم لازم نیست (دقیقاً مثل GSE_STYLE_KEYS، ساختارش
     * سمت کلاینت مدیریت می‌شه، سرور فقط یک آرایه‌ی معتبر می‌خواد).
     */
    private function headerSocialRules(): array
    {
        $rules = [];
        $rules['header_social_networks'] = ['nullable', 'array'];
        $rules['header_social_hover_effect'] = ['nullable', 'string', 'in:' . implode(',', self::HEADER_SOCIAL_HOVER_EFFECTS)];
        $rules['header_social_color_mode'] = ['nullable', 'string', 'in:' . implode(',', self::HEADER_SOCIAL_COLOR_MODES)];
        $rules['header_social_hint_position'] = ['nullable', 'string', 'in:' . implode(',', self::HEADER_SOCIAL_HINT_POSITIONS)];
        return $rules;
    }

    /**
     * «سربرگ ‹ شبکه‌های اجتماعی» — ذخیره‌سازی واقعی در update().
     * (isset برای header_social_networks کافیه: آرایه‌ی خالی [] هم isset
     * حساب می‌شه — حذف همه‌ی آیتم‌ها درست '[]' ذخیره می‌کنه، تست E2E شد.)
     */
    private function applyHeaderSocialSettings(array $data): void
    {
        if (isset($data['header_social_networks'])) {
            Setting::set('bootstrap_theme_header_social_networks', json_encode($data['header_social_networks'], JSON_UNESCAPED_UNICODE));
        }
        if (isset($data['header_social_hover_effect'])) {
            Setting::set('bootstrap_theme_header_social_hover_effect', $data['header_social_hover_effect']);
        }
        if (isset($data['header_social_color_mode'])) {
            Setting::set('bootstrap_theme_header_social_color_mode', $data['header_social_color_mode']);
        }
        if (isset($data['header_social_hint_position'])) {
            Setting::set('bootstrap_theme_header_social_hint_position', $data['header_social_hint_position']);
        }
    }

    /**
     * فهرست همه‌ی فایل‌های این بخش: بالای admin/themes/bootstrap-customizer/header-logo.blade.php
     *
     * طبق قانون ۴.۸ RULES.md — معادل $settings صفحه‌ی «سربرگ ‹ لوگو»
     * (هدف edit()).
     *
     * «لوگو» یک override واقعیه: اگه ست بشه جای لوگوی سراسری سایت
     * (`header_logo`) روی همین قالب می‌شینه (navbar-brand + المان «لوگو»ی
     * نوار بالا)؛ «لوگوی جایگزین» تصویر المان «لوگوی جایگزین»ی نوار بالاست
     * (`bs_render_topbar_element()`). «افکت شیب» (فقط UI+ذخیره، بدون هیچ
     * رندری روی سایت) به دستور کاربر حذف شد (۲۰۲۶-۱۰-۱۶)؛ ردیف‌های قدیمی
     * `bootstrap_theme_header_logo_shape_*` در DB بی‌اثر می‌مونن (حذف داده نه).
     */
    private function headerLogoDefaults(): array
    {
        $settings = [];
        $settings['header_logo_override'] = Setting::get('bootstrap_theme_header_logo_override', '');
        $settings['header_logo_alt_image'] = Setting::get('bootstrap_theme_header_logo_alt_image', '');
        return $settings;
    }

    /**
     * طبق قانون ۴.۸ RULES.md — معادل $rules «سربرگ ‹ لوگو» (هدف update()).
     * مقدار واقعی، آپلود شده از uploadHeaderLogo() (App\Support\HeaderLogo::storeUpload — فایل
     * واقعی، نه data-URI)؛ کادر آدرس هم یک URL دستی/قدیمی قبول می‌کند — `max:60000` فقط یک سقف
     * سخاوتمندانه برای همین رشته‌ی آدرس است، نه یک سقف data-URI (آن طرحِ قدیمی دیگر وجود ندارد).
     */
    private function headerLogoRules(): array
    {
        $rules = [];
        $rules['header_logo_override'] = ['nullable', 'string', 'max:60000'];
        $rules['header_logo_alt_image'] = ['nullable', 'string', 'max:60000'];
        return $rules;
    }

    /**
     * طبق قانون ۴.۸ RULES.md — منطق واقعیِ ذخیره‌سازی «سربرگ ‹ لوگو» در
     * update().
     *
     * 🐛 باگ واقعی پیداشده و رفع‌شده در audit ۲۰۲۶-۱۰-۰۶ (تست end-to-end
     * واقعی): «حذف» لوگو (✕) یا خالی‌کردن «لوگوی جایگزین» و انتشار، مقدار
     * قدیمی رو از DB پاک نمی‌کرد (پیش‌نمایش درست بود، ولی بعد از انتشار
     * لوگوی قدیمی برمی‌گشت) — همون کلاس باگِ «برچسب سفید»: میدلور
     * `ConvertEmptyStringsToNull` رشته‌ی خالی رو null می‌کنه و
     * `isset(null) === false`. رفع با `array_key_exists`؛ `?? ''` هم لازمه
     * چون null ذخیره‌شده شرط `!== ''` هدر رو گول می‌زد و حتی لوگوی سراسری
     * هم نشون داده نمی‌شد.
     */
    private function applyHeaderLogoSettings(array $data): void
    {
        if (array_key_exists('header_logo_override', $data)) {
            Setting::set('bootstrap_theme_header_logo_override', (string) ($data['header_logo_override'] ?? ''));
        }
        if (array_key_exists('header_logo_alt_image', $data)) {
            Setting::set('bootstrap_theme_header_logo_alt_image', (string) ($data['header_logo_alt_image'] ?? ''));
        }
    }

    /**
     * طبق قانون ۴.۸ RULES.md — منطق «برچسب‌های سئو و عنوان» در
     * $settings (هدف edit()) به این متد خصوصی استخراج شده. طبق عکس
     * کاربر، پیش‌فرض تگ‌ها H1/H4/H6 است و سوییچ «متا تگ‌های سئو» برخلاف
     * اکثر سوییچ‌های این پنل پیش‌فرضش فعاله.
     *
     * ۲۰۲۶-۱۰-۱۵: `seo_widgets_title_tag`/`seo_footer_widgets_title_tag` واقعی شدند (تگ عنوان
     * ابزارک‌های نوار کناری/پاورقی — App\Support\SeoLabels::widgetTitleTag، پیش‌فرض h5 = تگ ثابت قبلی)؛
     * `seo_page_title_tag` حذف شد (عنوان صفحه طبق اصول سئو همیشه h1 است؛ p/div برایش ضدالگوست). همچنین
     * `seo_meta_tags_enabled`/`seo_short_description`/`seo_keywords`
     * واقعاً meta description/keywords رو در `<head>` تمِ فعال کنترل
     * می‌کنن (`resources/themes/bootstrap-classic/views/layouts/app.blade.php`)
     * — تأیید شده با تست end-to-end واقعی + یک تست Pest از قبل موجود
     * (`tests/Feature/BootstrapThemeRenderTest.php`).
     */
    private function seoLabelsDefaults(): array
    {
        $settings = [];
        // تگ عنوان ابزارک‌ها — همان مقداری که سایت واقعاً رندر می‌کند (App\Support\SeoLabels::widgetTitleTag)
        $settings['seo_widgets_title_tag'] = \App\Support\SeoLabels::widgetTitleTag('sidebar');
        $settings['seo_footer_widgets_title_tag'] = \App\Support\SeoLabels::widgetTitleTag('footer');
        $settings['seo_meta_tags_enabled'] = filter_var(Setting::get('bootstrap_theme_seo_meta_tags_enabled', true), FILTER_VALIDATE_BOOLEAN);
        $settings['seo_short_description'] = Setting::get('bootstrap_theme_seo_short_description', '');
        $settings['seo_keywords'] = Setting::get('bootstrap_theme_seo_keywords', '');
        return $settings;
    }

    /**
     * طبق قانون ۴.۸ RULES.md — معادل $rules «برچسب‌های سئو و عنوان»
     * (هدف update()).
     */
    private function seoLabelsRules(): array
    {
        $rules = [];
        $rules['seo_widgets_title_tag'] = ['nullable', 'string', 'in:' . implode(',', self::SEO_TAG_OPTIONS)];
        $rules['seo_footer_widgets_title_tag'] = ['nullable', 'string', 'in:' . implode(',', self::SEO_TAG_OPTIONS)];
        $rules['seo_meta_tags_enabled'] = ['nullable', 'boolean'];
        $rules['seo_short_description'] = ['nullable', 'string', 'max:2000'];
        $rules['seo_keywords'] = ['nullable', 'string', 'max:2000'];
        return $rules;
    }

    /**
     * طبق قانون ۴.۸ RULES.md — منطق واقعیِ ذخیره‌سازی «برچسب‌های سئو و
     * عنوان» در update().
     *
     * 🐛 باگ واقعی پیداشده و رفع‌شده در audit ۲۰۲۶-۱۰-۰۶ (تست end-to-end
     * واقعی): خالی‌کردن «توضیحات کوتاه» یا «کلید واژه‌ها» و ذخیره، مقدار
     * قدیمی رو از DB پاک نمی‌کرد — دقیقاً همون کلاس باگِ «برچسب سفید» (میدلور سراسری `ConvertEmptyStringsToNull` رشته‌ی
     * خالی رو قبل از اعتبارسنجی به `null` تبدیل می‌کنه، و
     * `isset($data[$key])` برای `null` همیشه `false` است). رفع شد با
     * `array_key_exists` به‌جای `isset`، همون الگوی تأییدشده‌ی قبلی.
     */
    private function applySeoLabelsSettings(array $data): void
    {
        if (!empty($data['seo_widgets_title_tag'])) {
            Setting::set('bootstrap_theme_seo_widgets_title_tag', $data['seo_widgets_title_tag']);
        }
        if (!empty($data['seo_footer_widgets_title_tag'])) {
            Setting::set('bootstrap_theme_seo_footer_widgets_title_tag', $data['seo_footer_widgets_title_tag']);
        }
        if (isset($data['seo_meta_tags_enabled'])) {
            Setting::set('bootstrap_theme_seo_meta_tags_enabled', $data['seo_meta_tags_enabled'] ? '1' : '0');
        }
        if (array_key_exists('seo_short_description', $data)) {
            Setting::set('bootstrap_theme_seo_short_description', $data['seo_short_description']);
        }
        if (array_key_exists('seo_keywords', $data)) {
            Setting::set('bootstrap_theme_seo_keywords', $data['seo_keywords']);
        }
    }

    /**
     * طبق قانون ۴.۸ RULES.md — منطق «سرعت و عملکرد» در $settings (هدف
     * edit()) به این متد خصوصی استخراج شده. هر ۱۳ سوییچ «اجزای تأخیر
     * رندر» (`SPEED_DELAY_TOGGLES`) + سوییچ «Cache Widgets» پیش‌فرض خاموش.
     *
     * ✅ `speed_delay_mega_menu` واقعی است (۲۰۲۶-۱۰-۰۶): App\Support\MegaMenu
     * محتوای پنل هر مگامنو را داخل <template> می‌گذارد و فقط با اولین تعامل
     * کاربر می‌سازد (frontend/partials/_mega_menu_assets.blade.php). پیش‌نمایش
     * زنده‌ی جدا (قانون ۴.۱) عمداً ندارد: نتیجه‌ی بصری روشن/خاموش یکسان است
     * (فقط DOM اولیه کوچک‌تر می‌شود) — چیزی برای دیدن قبل از «انتشار» نیست.
     *
     * ✅ `speed_delay_logo_guide_text` واقعی است (۲۰۲۶-۱۰-۰۶): App\Support\LogoSlogan
     * text node «شعار لوگو» را تا اولین تعامل نمی‌سازد، ولی جایش را با
     * `::before` نامرئی رزرو می‌کند (بدون CLS). هر دو جزء از هسته‌ی مشترک
     * frontend/partials/_delay_render_core.blade.php استفاده می‌کنند.
     *
     * ✅ `speed_delay_offcanvas_widgets` واقعی است (۲۰۲۶-۱۰-۰۶): ناحیه‌ی ابزارک
     * جدید `offcanvas` (App\Support\OffcanvasWidgets) داخل پنل المان «نوار
     * کناری بوم خاموش»؛ ابزارک‌ها در <template> تا اولین تعامل/باز شدن پنل.
     *
     * ✅ `speed_delay_header_search_form` واقعی است (۲۰۲۶-۱۰-۰۶): فقط فرم‌های
     * مخفی جستجو (کشویی المان «جستجو» + منوی موبایل) در <template> تا اولین
     * تعامل/باز شدن (App\Support\HeaderSearchForm)؛ فرم‌های همیشه-دیده‌شده عمداً نه.
     *
     * ✅ `speed_delay_header_hidden_panel` واقعی است (۲۰۲۶-۱۰-۰۶): محتوای پنل
     * کشویی المان «محتوای کشویی» در <template> تا اولین تعامل/باز شدن
     * (App\Support\HeaderHiddenPanel).
     *
     * ✅ `speed_delay_footer_widgets` واقعی است (۲۰۲۶-۱۰-۰۶): ابزارک‌های ستون‌های
     * فوتر پیش‌فرض در <template> تا نزدیک شدن به دید/اولین تعامل، همیشه
     * بیرون از دید ⇒ بدون CLS (App\Support\FooterWidgets).
     *
     * ✅ `speed_delay_footer_bars` واقعی است (۲۰۲۶-۱۰-۰۶): محتوای ناحیه‌های
     * نوارهای foottop/footbtm با همون رفتار (App\Support\FooterBars)؛ جزء‌های
     * تأخیری المان‌های داخلش با bsDelayRefresh() هسته‌ی مشترک.
     *
     * ✅ `speed_delay_quick_contact_box` واقعی است (۲۰۲۶-۱۰-۰۶): اول خودِ جعبه
     * ساخته شد («پاورقی ‹ تنظیمات بیشتر ‹ تماس سریع» قبلاً فقط UI+ذخیره بود)؛
     * محتوای برگه در <template> تا اولین تعامل/باز شدن (App\Support\QuickContactBox).
     *
     * ✅ `speed_delay_mobile_sticky_nav` واقعی است (۲۰۲۶-۱۰-۰۶): محتوای نوار در
     * <template>؛ صفحه‌ی موبایل ⇒ فوراً پیش از نمایش، دسکتاپ (d-lg-none) ⇒ هرگز؛
     * منوی داخلی «گسترش» تا اولین تعامل (App\Support\MobileStickyNav).
     *
     * ✅ `speed_delay_post_comments` واقعی است (۲۰۲۶-۱۰-۰۶): بخش دیدگاه‌های تک‌نوشته
     * با همون رفتار «ابزارک‌های پاورقی» (نزدیک دید/اولین تعامل)، جز وقتی فرم با
     * خطای اعتبارسنجی برگشته (App\Support\PostComments).
     *
     * ✅ `speed_delay_related_posts` واقعی است (۲۰۲۶-۱۰-۰۶): بخش «نوشته‌های مرتبط»
     * تک‌نوشته با همون رفتار (App\Support\RelatedPosts).
     *
     * ✅ `speed_delay_hidden_product_tabs` واقعی است (۲۰۲۶-۱۰-۰۶): محتوای زبانه‌های
     * غیرفعال صفحه‌ی محصول در <template> تا اولین تعامل/show.bs.tab؛ زبانه‌ی فعال
     * همیشه زنده (App\Support\ProductTabs).
     *
     * ✅ `speed_delay_page_builder_elements_no_seo` واقعی است (۲۰۲۶-۱۰-۰۶): سوییچ
     * دستی «رندر با تأخیر (بدون سئو)» روی هر کانتینر آرت‌منتور؛ فرزندان در
     * <template> تا نزدیک دید/اولین تعامل + راه‌اندازی دوباره‌ی ویجت‌های تعاملی
     * (App\Support\BuilderLazyContainers، pbOnScope/pbInitScope در render.blade.php).
     *
     * ✅ `speed_cache_widgets_enabled` واقعی است (۲۰۲۶-۱۰-۰۶): HTML هر واحد ابزارک
     * (ناحیه / ستون پاورقی / نوار کناری) در کش، با کلید اثرانگشت خودِ ابزارک‌ها +
     * باطل‌شدن با تغییر نوشته/برگه/منو/دسته + TTL؛ ابزارک‌های پویا (ورود - ثبت‌نام،
     * لیست نوشته‌های تصادفی) هرگز (App\Support\WidgetCache).
     *
     * ✅ با این، هر ۱۴ فیلد این بخش اثر واقعی دارن — دیگه Honest Gapی نمونده.
     */
    private function speedPerformanceDefaults(): array
    {
        $settings = [];
        foreach (self::SPEED_DELAY_TOGGLES as $sdKey => $sdLabel) {
            $settings['speed_delay_' . $sdKey] = filter_var(Setting::get('bootstrap_theme_speed_delay_' . $sdKey, false), FILTER_VALIDATE_BOOLEAN);
        }
        $settings['speed_cache_widgets_enabled'] = filter_var(Setting::get('bootstrap_theme_speed_cache_widgets_enabled', false), FILTER_VALIDATE_BOOLEAN);
        return $settings;
    }

    /**
     * طبق قانون ۴.۸ RULES.md — معادل $rules «سرعت و عملکرد» (هدف
     * update()).
     */
    private function speedPerformanceRules(): array
    {
        $rules = [];
        foreach (self::SPEED_DELAY_TOGGLES as $sdKey => $sdLabel) {
            $rules['speed_delay_' . $sdKey] = ['nullable', 'boolean'];
        }
        $rules['speed_cache_widgets_enabled'] = ['nullable', 'boolean'];
        return $rules;
    }

    /**
     * طبق قانون ۴.۸ RULES.md — منطق واقعیِ ذخیره‌سازی «سرعت و عملکرد» در
     * update(). `isset` (نه `array_key_exists`) اینجا عمدی و درسته: همه‌ی
     * ۱۴ فیلد بولی‌ان و JS همیشه true/false واقعیِ JSON می‌فرسته (`isset`
     * برای `false` درسته)؛ `null` فقط یعنی «فرستاده نشده» → مقدار قبلی
     * دست‌نخورده می‌مونه. تست شد هر دو جهت (۰→۱ و ۱→۰) برای هر ۱۴ فیلد.
     */
    private function applySpeedPerformanceSettings(array $data): void
    {
        foreach (self::SPEED_DELAY_TOGGLES as $sdKey => $sdLabel) {
            if (isset($data['speed_delay_' . $sdKey])) {
                Setting::set('bootstrap_theme_speed_delay_' . $sdKey, $data['speed_delay_' . $sdKey] ? '1' : '0');
            }
        }
        if (isset($data['speed_cache_widgets_enabled'])) {
            Setting::set('bootstrap_theme_speed_cache_widgets_enabled', $data['speed_cache_widgets_enabled'] ? '1' : '0');
        }
    }

    /**
     * طبق قانون ۴.۸ RULES.md — منطق «هویت سایت» در $settings (هدف
     * edit()) به این متد خصوصی استخراج شده. طبق تصریح صریح کاربر («هر
     * قالب مجزا است»)، این یک Setting کاملاً مستقل و مخصوص همین قالبه،
     * **نه** site_name/site_description/site_favicon سراسری سایت
     * (audit کامل + تست end-to-end + ۴ باگ واقعی رفع شد — ۲۰۲۶-۱۰-۰۴).
     */
    private function siteIdentityDefaults(): array
    {
        $settings = [];
        $settings['site_identity_title'] = Setting::get('bootstrap_theme_site_identity_title', 'آرتا وان');
        $settings['site_identity_tagline'] = Setting::get('bootstrap_theme_site_identity_tagline', 'رایحه‌ای برای ماندگاری');
        $settings['site_identity_icon'] = Setting::get('bootstrap_theme_site_identity_icon', '');
        return $settings;
    }

    /**
     * طبق قانون ۴.۸ RULES.md — معادل $rules «هویت سایت» (هدف update()).
     */
    private function siteIdentityRules(): array
    {
        $rules = [];
        $rules['site_identity_title'] = ['nullable', 'string', 'max:200'];
        $rules['site_identity_tagline'] = ['nullable', 'string', 'max:300'];
        $rules['site_identity_icon'] = ['nullable', 'string', 'max:60000'];
        return $rules;
    }

    /**
     * طبق قانون ۴.۸ RULES.md — منطق واقعیِ ذخیره‌سازی (Setting::set)
     * «هویت سایت» در update().
     */
    private function applySiteIdentitySettings(array $data): void
    {
        if (array_key_exists('site_identity_title', $data)) {
            Setting::set('bootstrap_theme_site_identity_title', $data['site_identity_title']);
        }
        if (array_key_exists('site_identity_tagline', $data)) {
            Setting::set('bootstrap_theme_site_identity_tagline', $data['site_identity_tagline']);
        }
        if (array_key_exists('site_identity_icon', $data)) {
            Setting::set('bootstrap_theme_site_identity_icon', $data['site_identity_icon']);
        }
    }

    /**
     * طبق قانون ۴.۱۰ RULES.md — $settings «تایپوگرافی» (هدف edit()). منطق در App\Support\CustomFonts.
     */
    private function typographyDefaults(): array
    {
        return [
            'typo_custom_fonts' => \App\Support\CustomFonts::fonts(),
            'typo_editor_fonts' => \App\Support\CustomFonts::editorFonts(),
            'typo_google_fonts_enabled' => \App\Support\CustomFonts::googleEnabled(),
            'typo_google_fonts' => (string) Setting::get('bootstrap_theme_typo_google_fonts', ''),
            'typo_font_families' => \App\Support\CustomFonts::editorFamilies(),
        ];
    }

    /**
     * طبق قانون ۴.۸ RULES.md — $rules «تایپوگرافی» (هدف update()). ۲۰۲۶-۱۰-۱۶: کارت تکی با data-URI (سقف ~۳۰KB، هیچ
     * @font-face روی سایت) ⇒ فهرست واقعی فونت‌ها با آپلود فایل (uploadFont)؛ «فونت ویرایشگر وردپرس» ⇒ «افزودن فونت به
     * Arta CMS»؛ «غیرفعال کردن فونت‌های گوگل» (هیچ فونت گوگلی لود نمی‌شد) ⇒ «بارگذاری فونت‌های گوگل» (opt-in).
     */
    private function typographyRules(): array
    {
        $family = ['nullable', 'string', 'regex:' . \App\Support\CustomFonts::FAMILY_PATTERN];
        $rules = [
            'typo_custom_fonts' => ['nullable', 'array', 'max:50'],
            'typo_custom_fonts.*.family' => $family,
            'typo_custom_fonts.*.weight' => ['nullable', 'in:' . implode(',', \App\Support\CustomFonts::WEIGHTS)],
            'typo_custom_fonts.*.style' => ['nullable', 'in:' . implode(',', \App\Support\CustomFonts::STYLES)],
            'typo_editor_fonts' => ['nullable', 'array', 'max:50'],
            'typo_editor_fonts.*' => $family,
            'typo_google_fonts_enabled' => ['nullable', 'boolean'],
            'typo_google_fonts' => ['nullable', 'string', 'max:2000'],
        ];
        foreach (array_keys(\App\Support\CustomFonts::FORMATS) as $ext) {
            $rules['typo_custom_fonts.*.files.' . $ext] = ['nullable', 'string', 'max:60000', 'regex:' . \App\Support\CustomFonts::URL_PATTERN];
        }

        return $rules;
    }

    /**
     * طبق قانون ۴.۸ RULES.md — ذخیره‌ی «تایپوگرافی» در update(). array_key_exists (نه isset) تا خالی‌کردن واقعاً ذخیره
     * شود (ConvertEmptyStringsToNull).
     */
    private function applyTypographySettings(array $data): void
    {
        if (array_key_exists('typo_custom_fonts', $data)) {
            $fonts = \App\Support\CustomFonts::sanitizeFonts(is_array($data['typo_custom_fonts']) ? $data['typo_custom_fonts'] : []);
            Setting::set('bootstrap_theme_typo_custom_fonts', json_encode($fonts, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        }
        if (array_key_exists('typo_editor_fonts', $data)) {
            $editor = array_values(array_filter(array_map('trim', (array) ($data['typo_editor_fonts'] ?? [])), 'strlen'));
            Setting::set('bootstrap_theme_typo_editor_fonts', json_encode($editor, JSON_UNESCAPED_UNICODE));
        }
        if (isset($data['typo_google_fonts_enabled'])) {
            Setting::set('bootstrap_theme_typo_google_fonts_enabled', $data['typo_google_fonts_enabled'] ? '1' : '0');
        }
        if (array_key_exists('typo_google_fonts', $data)) {
            Setting::set('bootstrap_theme_typo_google_fonts', (string) $data['typo_google_fonts']);
        }
    }

    /**
     * «تایپوگرافی ‹ بارگذاری فونت‌های دلخواه» — آپلود یک فایل فونت (eot/woff2/woff/ttf/otf/svg). پسوند + امضای باینری
     * واقعی فایل چک می‌شود (MIME فونت‌ها در سرورها قابل‌اعتماد نیست)؛ SVG فقط بدون اسکریپت/رویداد.
     */
    public function uploadFont(\Illuminate\Http\Request $request): \Illuminate\Http\JsonResponse
    {
        $exts = array_keys(\App\Support\CustomFonts::FORMATS);
        $request->validate([
            'format' => ['required', 'in:' . implode(',', $exts)],
            'file' => ['required', 'file', 'max:' . \App\Support\CustomFonts::MAX_KB],
        ], [
            'file.max' => 'حجم فایل فونت بیش از حد مجاز است (حداکثر ۲۰ مگابایت).',
            'file.uploaded' => 'بارگذاری فایل ناموفق بود — احتمالاً حجم آن از upload_max_filesize سرور بیشتر است.',
        ]);
        $ext = $request->input('format');
        $file = $request->file('file');
        if (strtolower($file->getClientOriginalExtension()) !== $ext || ! \App\Support\CustomFonts::looksLikeFont($file, $ext)) {
            return response()->json(['message' => 'این فایل یک فونت معتبر ' . strtoupper($ext) . ' نیست.'], 422);
        }

        return response()->json(['url' => \App\Support\CustomFonts::store($file, $ext)]);
    }

    /**
     * «سربرگ ‹ لوگو» — آپلود «لوگو»/«لوگوی جایگزین». به‌جای data-URI داخل DB (سقف قبلی ~۳۰KB)، فایل
     * واقعی در public/uploads/branding ذخیره و در صورت نیاز خودکار کوچک می‌شه (App\Support\HeaderLogo).
     * فهرست همه‌ی فایل‌های این بخش: بالای admin/themes/bootstrap-customizer/header-logo.blade.php
     */
    public function uploadHeaderLogo(Request $request): JsonResponse
    {
        return $this->storeBrandingImage($request, 'لوگو', fn ($file) => \App\Support\HeaderLogo::storeUpload($file));
    }

    /**
     * «سربرگ ‹ شبکه‌های اجتماعی» — آپلود «تصویر» یک آیتم (به‌جای data-URI داخل JSON لیست با سقف ~۳۰KB).
     * فهرست همه‌ی فایل‌های این بخش: بالای admin/themes/bootstrap-customizer/header-social.blade.php
     */
    public function uploadHeaderSocialImage(Request $request): JsonResponse
    {
        return $this->storeBrandingImage($request, 'تصویر', fn ($file) => \App\Support\HeaderSocial::storeImage($file));
    }

    /**
     * «سربرگ ‹ ثابت (ناوبری موبایل)» — آپلود «تصویر» یک آیتم «موارد» (به‌جای data-URI داخل JSON لیست با سقف ~۳۰KB).
     * فهرست همه‌ی فایل‌های این بخش: بالای admin/themes/bootstrap-customizer/header-mobile-nav.blade.php
     */
    public function uploadHeaderMobileNavImage(Request $request): JsonResponse
    {
        return $this->storeBrandingImage($request, 'تصویر', fn ($file) => \App\Support\HeaderMobileNav::storeImage($file));
    }

    /**
     * «سربرگ ‹ عنوان و راهنمای مسیر» — آپلود «نوع عنوان: تصویر دلخواه» با کوچک‌سازی (App\Support\TitleBreadcrumb::storeImage).
     * فهرست همه‌ی فایل‌های این بخش: بالای admin/themes/bootstrap-customizer/header-title-breadcrumb.blade.php
     */
    public function uploadTitleBreadcrumbImage(Request $request): JsonResponse
    {
        return $this->storeBrandingImage($request, 'تصویر', fn ($file) => \App\Support\TitleBreadcrumb::storeImage($file));
    }

    /**
     * «وبلاگ ‹ تنظیمات بایگانی» — آپلود «نوع عنوان: تصویر دلخواه» با کوچک‌سازی (App\Support\BlogArchiveSettings::storeImage).
     * فهرست همه‌ی فایل‌های این بخش: بالای admin/themes/bootstrap-customizer/blog-archive-settings.blade.php
     */
    public function uploadBlogArchiveTitleImage(Request $request): JsonResponse
    {
        return $this->storeBrandingImage($request, 'تصویر', fn ($file) => \App\Support\BlogArchiveSettings::storeImage($file));
    }

    /**
     * «فروشگاه ‹ تنظیمات بایگانی» — آپلود «نوع عنوان: تصویر دلخواه»: فایل واقعی با کوچک‌سازی (BrandingImageUpload، بلندترین
     * ضلع ۱۹۲۰)، نه data-URI با سقف ~۴۰KB (۲۰۲۶-۱۰-۱۷؛ همون روش «وبلاگ ‹ تنظیمات بایگانی»). مقدار data-URI قدیمی همچنان رندر می‌شه.
     */
    public function uploadShopArchiveTitleImage(Request $request): JsonResponse
    {
        return $this->storeBrandingImage($request, 'تصویر', fn ($file) => \App\Support\BrandingImageUpload::store($file, 'shop_title_', 1920, 'تصویر'));
    }

    /**
     * «پروژه‌ها ‹ تنظیمات بایگانی» — آپلود «نوع عنوان: تصویر دلخواه» با کوچک‌سازی (App\Support\ProjectArchiveSettings::storeImage).
     * فهرست همه‌ی فایل‌های این بخش: بالای admin/themes/bootstrap-customizer/project-archive-settings.blade.php
     */
    public function uploadProjectArchiveTitleImage(Request $request): JsonResponse
    {
        return $this->storeBrandingImage($request, 'تصویر', fn ($file) => \App\Support\ProjectArchiveSettings::storeImage($file));
    }

    /**
     * «هویت سایت» — آپلود «نمادک سایت» با کوچک‌سازی (App\Support\SiteIdentity::storeIcon، بلندترین ضلع ۵۱۲).
     * فهرست همه‌ی فایل‌های این بخش: بالای admin/themes/bootstrap-customizer/site-identity.blade.php
     */
    public function uploadSiteIdentityIcon(Request $request): JsonResponse
    {
        return $this->storeBrandingImage($request, 'آیکون', fn ($file) => \App\Support\SiteIdentity::storeIcon($file));
    }

    /**
     * «عمومی ‹ برچسب سفید» — آپلود «آیکون منو» با کوچک‌سازی (App\Support\WhiteLabel::storeMenuIcon، بلندترین ضلع ۲۵۶).
     * فهرست همه‌ی فایل‌های این بخش: بالای admin/themes/bootstrap-customizer/white-label.blade.php
     */
    public function uploadWhiteLabelMenuIcon(Request $request): JsonResponse
    {
        return $this->storeBrandingImage($request, 'آیکون', fn ($file) => \App\Support\WhiteLabel::storeMenuIcon($file));
    }

    /**
     * «عمومی ‹ برچسب سفید» — آپلود «تصویر قالب» با کوچک‌سازی (App\Support\WhiteLabel::storeThemeImage، بلندترین ضلع ۱۲۰۰).
     * فهرست همه‌ی فایل‌های این بخش: بالای admin/themes/bootstrap-customizer/white-label.blade.php
     */
    public function uploadWhiteLabelThemeImage(Request $request): JsonResponse
    {
        return $this->storeBrandingImage($request, 'تصویر', fn ($file) => \App\Support\WhiteLabel::storeThemeImage($file));
    }

    /**
     * «عمومی ‹ بارگذاری صفحه» — آپلود «تصویر» پوشش با کوچک‌سازی (App\Support\PageLoading::storeImage، بلندترین ضلع ۲۵۶).
     * فهرست همه‌ی فایل‌های این بخش: بالای admin/themes/bootstrap-customizer/page-loading.blade.php
     */
    public function uploadPageLoadingImage(Request $request): JsonResponse
    {
        return $this->storeBrandingImage($request, 'تصویر', fn ($file) => \App\Support\PageLoading::storeImage($file));
    }

    /**
     * «فروشگاه ‹ تنظیمات برای هر نوشته» — آپلود «تصویر کارت‌های ایمن» با کوچک‌سازی
     * (App\Support\ShopSingle::storeTrustBadgesImage، بلندترین ضلع ۱۲۰۰) — نه data-URI.
     */
    public function uploadShopSingleTrustBadgesImage(Request $request): JsonResponse
    {
        return $this->storeBrandingImage($request, 'تصویر کارت‌های ایمن', fn ($file) => \App\Support\ShopSingle::storeTrustBadgesImage($file));
    }

    /**
     * اعتبارسنجی مشترک آپلود تصاویر قالب (App\Support\BrandingImageUpload) + پاسخ JSON `{url}` یا ۴۲۲ با پیام فارسی.
     *
     * @param  callable(\Illuminate\Http\UploadedFile): string  $store
     */
    private function storeBrandingImage(Request $request, string $label, callable $store): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'max:' . \App\Support\BrandingImageUpload::MAX_UPLOAD_KB, 'mimes:' . implode(',', \App\Support\BrandingImageUpload::EXTENSIONS)],
        ], [
            'file.max' => 'حجم ' . $label . ' بیش از حد مجاز است (حداکثر ۲۰ مگابایت).',
            'file.mimes' => 'فرمت ' . $label . ' باید png، jpg، webp، gif یا svg باشد.',
            'file.uploaded' => 'بارگذاری فایل ناموفق بود — احتمالاً حجم آن از upload_max_filesize سرور بیشتر است.',
        ]);

        try {
            return response()->json(['url' => $store($request->file('file'))]);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /**
     * این مقدار خام (بدون escape) داخل یک تگ <style> واقعی روی سایت
     * منتشرشده چاپ می‌شه (چون escape کردن HTML entities خودِ CSS رو خراب
     * می‌کنه — مرورگر داخل <style> این entity ها رو decode نمی‌کنه). تنها
     * راه واقعی خروج از یک <style> همون رشته‌ی literal «</style» است؛ CSS
     * معتبر هیچ‌وقت به این رشته نیاز نداره، پس حذفش امنه و چیزی از یک
     * stylesheet واقعی رو خراب نمی‌کنه.
     */
    private static function sanitizeCustomCss(string $css): string
    {
        return str_ireplace('</style', '', $css);
    }

    /**
     * تنظیمات چندمقداری (مثل چک‌باکس‌های نوع پست/آیکون‌های فعال) به شکل
     * JSON array ذخیره می‌شن — این تابع اون رو با یک fallback امن می‌خونه.
     *
     * @param string[] $default
     * @return string[]
     */
    private static function decodeArraySetting(string $key, array $default): array
    {
        $raw = Setting::get($key, null);
        if ($raw === null) {
            return $default;
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : $default;
    }

    /**
     * طبق قانون ۴.۸ RULES.md — منطق «فروشگاه» در $settings (هدف edit())
     * در این کنترلر به این متد خصوصی استخراج شده (بدون انتقال به فایل/کلاس
     * جدا، چون edit()/update() خودشون دو تابع تخت غول‌پیکرن که کل بخش‌های
     * دیگه هم همین‌جا تعریف می‌شن).
     */
    private function shopArchiveSettings(): array
    {
        $settings = [];
        // «فروشگاه ‹ تنظیمات بایگانی» (Capture299) — «نوع عنوان»/«نوارکناری»
        // عیناً از همون دو آرایه‌ی PHP «وبلاگ ‹ تنظیمات بایگانی»
        // ($bcBlogTitleTypeOptions/$bcBlogSidebarOptions) در Blade reuse
        // می‌شن، چون گزینه‌هاشون کلمه‌به‌کلمه یکسانه — دقیقاً همون کاری
        // که «پروژه‌ها» هم قبلاً کرده.
        $settings['shop_archive_title_type'] = Setting::get('bootstrap_theme_shop_archive_title_type', 'default');
        // فیلدهای «تصویر دلخواه»/«کد کوتاه دلخواه»/«محتوای برگه دلخواه» برای «نوع عنوان» فروشگاه
        $settings['shop_archive_title_image'] = Setting::get('bootstrap_theme_shop_archive_title_image', '');
        $settings['shop_archive_title_shortcode'] = Setting::get('bootstrap_theme_shop_archive_title_shortcode', '');
        $settings['shop_archive_title_page'] = Setting::get('bootstrap_theme_shop_archive_title_page', '');
        $settings['shop_archive_sidebar'] = Setting::get('bootstrap_theme_shop_archive_sidebar', 'default');
        $settings['shop_archive_columns'] = Setting::get('bootstrap_theme_shop_archive_columns', '3');
        $settings['shop_archive_products_per_page'] = (int) Setting::get('bootstrap_theme_shop_archive_products_per_page', 9);
        $settings['shop_archive_title_tag'] = Setting::get('bootstrap_theme_shop_archive_title_tag', 'h2');
        $settings['shop_archive_category_bar'] = Setting::get('bootstrap_theme_shop_archive_category_bar', 'type-2');
        $settings['shop_archive_image_hover_effect'] = Setting::get('bootstrap_theme_shop_archive_image_hover_effect', 'appear-fast');
        $settings['shop_archive_widget_toggle_behavior'] = Setting::get('bootstrap_theme_shop_archive_widget_toggle_behavior', 'default');
        // «فروشگاه ‹ تنظیمات بایگانی» — ۴ توگل بدون section-bar، بین
        // «تغییر وضعیت ابزارک‌ها» و بخش «نشان جدید».
        $settings['shop_archive_mobile_two_col'] = filter_var(Setting::get('bootstrap_theme_shop_archive_mobile_two_col', false), FILTER_VALIDATE_BOOLEAN);
        $settings['shop_archive_description_below'] = filter_var(Setting::get('bootstrap_theme_shop_archive_description_below', false), FILTER_VALIDATE_BOOLEAN);
        $settings['shop_archive_accordion_dropdown'] = filter_var(Setting::get('bootstrap_theme_shop_archive_accordion_dropdown', false), FILTER_VALIDATE_BOOLEAN);
        $settings['shop_archive_grid_display_change'] = filter_var(Setting::get('bootstrap_theme_shop_archive_grid_display_change', false), FILTER_VALIDATE_BOOLEAN);
        // «فروشگاه ‹ تنظیمات بایگانی» — بخش «نشان جدید».
        $settings['shop_archive_new_badge_enabled'] = filter_var(Setting::get('bootstrap_theme_shop_archive_new_badge_enabled', true), FILTER_VALIDATE_BOOLEAN);
        $settings['shop_archive_new_badge_days'] = (int) Setting::get('bootstrap_theme_shop_archive_new_badge_days', 14);
        // «فروشگاه ‹ تنظیمات بایگانی» — بخش «عنوان و توضیحات».
        $settings['shop_archive_short_title_enabled'] = filter_var(Setting::get('bootstrap_theme_shop_archive_short_title_enabled', false), FILTER_VALIDATE_BOOLEAN);
        $settings['shop_archive_short_description_enabled'] = filter_var(Setting::get('bootstrap_theme_shop_archive_short_description_enabled', false), FILTER_VALIDATE_BOOLEAN);
        $settings['shop_archive_cart_notice_enabled'] = filter_var(Setting::get('bootstrap_theme_shop_archive_cart_notice_enabled', true), FILTER_VALIDATE_BOOLEAN);
        $settings['shop_archive_product_subtitle'] = Setting::get('bootstrap_theme_shop_archive_product_subtitle', 'category');
        $settings['shop_archive_add_to_cart_title'] = Setting::get('bootstrap_theme_shop_archive_add_to_cart_title', '');
        // «فروشگاه ‹ تنظیمات بایگانی» — بخش «آیکون‌های هاور».
        $settings['shop_archive_wishlist_icon_enabled'] = filter_var(Setting::get('bootstrap_theme_shop_archive_wishlist_icon_enabled', true), FILTER_VALIDATE_BOOLEAN);
        $settings['shop_archive_compare_icon_enabled'] = filter_var(Setting::get('bootstrap_theme_shop_archive_compare_icon_enabled', true), FILTER_VALIDATE_BOOLEAN);
        $settings['shop_archive_quickview_icon_enabled'] = filter_var(Setting::get('bootstrap_theme_shop_archive_quickview_icon_enabled', true), FILTER_VALIDATE_BOOLEAN);
        $settings['shop_archive_hover_icons_centered'] = filter_var(Setting::get('bootstrap_theme_shop_archive_hover_icons_centered', false), FILTER_VALIDATE_BOOLEAN);
        // «فروشگاه ‹ تنظیمات بایگانی» — بخش «تنظیمات فروش».
        $settings['shop_archive_sale_animation_enabled'] = filter_var(Setting::get('bootstrap_theme_shop_archive_sale_animation_enabled', true), FILTER_VALIDATE_BOOLEAN);
        $settings['shop_archive_sale_animation_text'] = Setting::get('bootstrap_theme_shop_archive_sale_animation_text', '');
        $settings['shop_archive_sale_badge'] = Setting::get('bootstrap_theme_shop_archive_sale_badge', 'text-percent');
        // «فروشگاه ‹ تنظیمات بایگانی» — بخش «فروخته شده».
        $settings['shop_archive_sold_out_badge_enabled'] = filter_var(Setting::get('bootstrap_theme_shop_archive_sold_out_badge_enabled', true), FILTER_VALIDATE_BOOLEAN);
        $settings['shop_archive_hide_sold_out_purchase'] = filter_var(Setting::get('bootstrap_theme_shop_archive_hide_sold_out_purchase', false), FILTER_VALIDATE_BOOLEAN);
        // «فروشگاه ‹ تنظیمات بایگانی» — بخش «نسخه حساب و پرداخت».
        $settings['shop_archive_cart_order_number_enabled'] = filter_var(Setting::get('bootstrap_theme_shop_archive_cart_order_number_enabled', true), FILTER_VALIDATE_BOOLEAN);
        $settings['shop_archive_cart_related_products_enabled'] = filter_var(Setting::get('bootstrap_theme_shop_archive_cart_related_products_enabled', true), FILTER_VALIDATE_BOOLEAN);
        $settings['shop_archive_free_shipping_bar_enabled'] = filter_var(Setting::get('bootstrap_theme_shop_archive_free_shipping_bar_enabled', false), FILTER_VALIDATE_BOOLEAN);
        $settings['shop_archive_checkout_steps'] = Setting::get('bootstrap_theme_shop_archive_checkout_steps', 'horizontal');
        // «فروشگاه ‹ تنظیمات بایگانی» — بخش «ترجمه».
        $settings['shop_archive_translate_sold_out'] = Setting::get('bootstrap_theme_shop_archive_translate_sold_out', 'فروخته شده');
        $settings['shop_archive_translate_quickview'] = Setting::get('bootstrap_theme_shop_archive_translate_quickview', 'نمای سریع');
        $settings['shop_archive_translate_free_shipping'] = Setting::get('bootstrap_theme_shop_archive_translate_free_shipping', 'ارسال رایگان');
        $settings['shop_archive_translate_checkout'] = Setting::get('bootstrap_theme_shop_archive_translate_checkout', 'تسویه حساب');
        // طبق قانون ۴.۸ RULES.md — منطق «فروشگاه ‹ تنظیمات برای هر نوشته»
        // (audit کامل + تست end-to-end هر ۳۱ فیلد — ۲۰۲۶-۱۰-۰۳) به
        // shopSingleSettingsDefaults() منتقل شده.
        $settings = array_merge($settings, $this->shopSingleSettingsDefaults());
        // طبق قانون ۴.۸ RULES.md — منطق «فروشگاه ‹ اطلاعیه فروشگاه» (audit
        // کامل + تست end-to-end هر ۲ فیلد، بدون باگ کد — ۲۰۲۶-۱۰-۰۳) به
        // shopNoticeDefaults() منتقل شده.
        $settings = array_merge($settings, $this->shopNoticeDefaults());
        // طبق قانون ۴.۸ RULES.md — منطق «فروشگاه ‹ کاتالوگ محصول» به
        // shopCatalogDefaults() منتقل شده.
        $settings = array_merge($settings, $this->shopCatalogDefaults());
        // طبق قانون ۴.۸ RULES.md — منطق «فروشگاه ‹ تصاویر محصول» (audit
        // کامل + تست end-to-end هر ۳ فیلد، بدون باگ کد — ۲۰۲۶-۱۰-۰۳) به
        // shopImagesDefaults() منتقل شده.
        $settings = array_merge($settings, $this->shopImagesDefaults());
        // طبق قانون ۴.۸ RULES.md — منطق «فروشگاه ‹ تسویه حساب» به
        // shopCheckoutDefaults() منتقل شده.
        $settings = array_merge($settings, $this->shopCheckoutDefaults());
        return $settings;
    }

    /**
     * طبق قانون ۴.۸ RULES.md — منطق «فروشگاه ‹ تنظیمات برای هر نوشته» در
     * $settings (هدف edit()) به این متد خصوصی استخراج شده (audit کامل +
     * تست end-to-end هر ۳۱ فیلد، بدون باگ کد — ۲۰۲۶-۱۰-۰۳).
     */
    private function shopSingleSettingsDefaults(): array
    {
        $settings = [];
        // ۲۰۲۶-۱۲-۰۸ — «قالب تک‌محصول (آرت‌منتور)»: هم‌ارز blog_single_template (App\Support\ShopTemplateSettings)
        $settings['shop_single_template'] = (string) Setting::get(\App\Support\ShopTemplateSettings::SINGLE_KEY, '');
        $settings['shop_single_template_available'] = module_active('art-mentor') && \Illuminate\Support\Facades\Route::has('builder.product-template.create');
        $settings['shop_single_template_pages'] = $settings['shop_single_template_available']
            ? Page::whereNotIn('slug', ['__header__', '__footer__'])->whereNotNull('config')->orderBy('title')->get(['id', 'title'])
            : collect();
        // «نوارکناری» عیناً از همون $bcBlogSidebarOptions در Blade reuse
        // می‌شه، ولی پیش‌فرض واقعیش برخلاف بقیه (که 'default' بود) اینجا
        // 'none'ه. «تگ عنوان محصول» عیناً همون SHOP_ARCHIVE_TITLE_TAG_OPTIONS
        // رو reuse می‌کنه (مقادیر کلمه‌به‌کلمه یکسان).
        $settings['shop_single_sidebar'] = Setting::get('bootstrap_theme_shop_single_sidebar', 'none');
        $settings['shop_single_layout'] = Setting::get('bootstrap_theme_shop_single_layout', 'reverse');
        $settings['shop_single_title_tag'] = Setting::get('bootstrap_theme_shop_single_title_tag', 'disabled');
        $settings['shop_single_live_visitors'] = Setting::get('bootstrap_theme_shop_single_live_visitors', 'cart-adds');
        $settings['shop_single_countdown_title'] = Setting::get('bootstrap_theme_shop_single_countdown_title', '');
        $settings['shop_single_disable_features'] = self::decodeArraySetting('bootstrap_theme_shop_single_disable_features', []);
        // «راهنمای اندازه» صفحه‌ی محصول: متن/HTML دلخواه
        $settings['shop_single_size_guide_html'] = Setting::get('bootstrap_theme_shop_single_size_guide_html', '');
        // «سوالات متداول» صفحه‌ی محصول: لیست پرسش/پاسخ [{q,a}]
        $settings['shop_single_faq_items'] = self::decodeArraySetting('bootstrap_theme_shop_single_faq_items', []);
        $settings['shop_single_priced_or_numeric'] = filter_var(Setting::get('bootstrap_theme_shop_single_priced_or_numeric', true), FILTER_VALIDATE_BOOLEAN);
        $settings['shop_single_flexbox_add_to_cart'] = filter_var(Setting::get('bootstrap_theme_shop_single_flexbox_add_to_cart', true), FILTER_VALIDATE_BOOLEAN);
        $settings['shop_single_ajax_add_to_cart'] = filter_var(Setting::get('bootstrap_theme_shop_single_ajax_add_to_cart', false), FILTER_VALIDATE_BOOLEAN);
        $settings['shop_single_sticky_add_to_cart'] = filter_var(Setting::get('bootstrap_theme_shop_single_sticky_add_to_cart', false), FILTER_VALIDATE_BOOLEAN);
        $settings['shop_single_generic_content_after_meta'] = Setting::get('bootstrap_theme_shop_single_generic_content_after_meta', '');
        $settings['shop_single_trust_badges_title'] = Setting::get('bootstrap_theme_shop_single_trust_badges_title', '');
        $settings['shop_single_trust_badges_image'] = Setting::get('bootstrap_theme_shop_single_trust_badges_image', '');
        $settings['shop_single_phone_help_box'] = filter_var(Setting::get('bootstrap_theme_shop_single_phone_help_box', false), FILTER_VALIDATE_BOOLEAN);
        $settings['shop_single_product_tabs_layout'] = Setting::get('bootstrap_theme_shop_single_product_tabs_layout', 'default');
        $settings['shop_single_sticky_tabs'] = filter_var(Setting::get('bootstrap_theme_shop_single_sticky_tabs', false), FILTER_VALIDATE_BOOLEAN);
        $settings['shop_single_tab_icon_toggle'] = filter_var(Setting::get('bootstrap_theme_shop_single_tab_icon_toggle', false), FILTER_VALIDATE_BOOLEAN);
        $settings['shop_single_brand_tab'] = filter_var(Setting::get('bootstrap_theme_shop_single_brand_tab', false), FILTER_VALIDATE_BOOLEAN);
        $settings['shop_single_size_guide_tab'] = filter_var(Setting::get('bootstrap_theme_shop_single_size_guide_tab', true), FILTER_VALIDATE_BOOLEAN);
        $settings['shop_single_size_guide_tab_title'] = Setting::get('bootstrap_theme_shop_single_size_guide_tab_title', 'راهنمای اندازه گیری');
        $settings['shop_single_size_guide_content'] = Setting::get('bootstrap_theme_shop_single_size_guide_content', 'size-guide-purchase');
        $settings['shop_single_faq_tab'] = filter_var(Setting::get('bootstrap_theme_shop_single_faq_tab', true), FILTER_VALIDATE_BOOLEAN);
        $settings['shop_single_faq_tab_title'] = Setting::get('bootstrap_theme_shop_single_faq_tab_title', 'سوالات متداول');
        $settings['shop_single_faq_content'] = Setting::get('bootstrap_theme_shop_single_faq_content', 'faq-purchase');
        $settings['shop_single_shipping_returns_tab'] = filter_var(Setting::get('bootstrap_theme_shop_single_shipping_returns_tab', true), FILTER_VALIDATE_BOOLEAN);
        $settings['shop_single_shipping_returns_tab_title'] = Setting::get('bootstrap_theme_shop_single_shipping_returns_tab_title', 'ارسال و بازگردانی');
        $settings['shop_single_shipping_returns_content'] = Setting::get('bootstrap_theme_shop_single_shipping_returns_content', '<h2 class="section_title">حمل و نقل</h2>');
        $settings['shop_single_related_items_columns'] = Setting::get('bootstrap_theme_shop_single_related_items_columns', 'col-4');
        $settings['shop_single_recently_viewed'] = filter_var(Setting::get('bootstrap_theme_shop_single_recently_viewed', true), FILTER_VALIDATE_BOOLEAN);
        return $settings;
    }

    /**
     * طبق قانون ۴.۸ RULES.md — منطق «فروشگاه ‹ اطلاعیه فروشگاه» در
     * $settings (هدف edit()) به این متد خصوصی استخراج شده (audit کامل +
     * تست end-to-end هر ۲ فیلد، بدون باگ کد — ۲۰۲۶-۱۰-۰۳).
     */
    private function shopNoticeDefaults(): array
    {
        $settings = [];
        // پیش‌فرض غیرفعال (نمایش یک بنر سراسری روی کل سایت باید انتخاب
        // آگاهانه‌ی ادمین باشه، نه پیش‌فرض).
        $settings['shop_notice_enabled'] = filter_var(Setting::get('bootstrap_theme_shop_notice_enabled', false), FILTER_VALIDATE_BOOLEAN);
        $settings['shop_notice_text'] = Setting::get('bootstrap_theme_shop_notice_text', 'این یک وب‌سایت دمو است و با هدف تست ساخته شده است و هیچ‌یک از محصولات موجود در سایت برای فروش نیست و امکان خرید از این سایت وجود ندارد.');
        return $settings;
    }

    /**
     * طبق قانون ۴.۸ RULES.md — منطق «فروشگاه ‹ کاتالوگ محصول» در
     * $settings (هدف edit()) به این متد خصوصی استخراج شده (audit کامل +
     * تست end-to-end هر ۳ فیلد، بدون باگ کد — ۲۰۲۶-۱۰-۰۳).
     */
    private function shopCatalogDefaults(): array
    {
        $settings = [];
        $settings['shop_catalog_shop_view'] = Setting::get('bootstrap_theme_shop_catalog_shop_view', 'products');
        $settings['shop_catalog_category_view'] = Setting::get('bootstrap_theme_shop_catalog_category_view', 'products');
        $settings['shop_catalog_default_sort'] = Setting::get('bootstrap_theme_shop_catalog_default_sort', 'default');
        return $settings;
    }

    /**
     * طبق قانون ۴.۸ RULES.md — منطق «فروشگاه ‹ تصاویر محصول» در
     * $settings (هدف edit()) به این متد خصوصی استخراج شده (audit کامل +
     * تست end-to-end هر ۳ فیلد، بدون باگ کد — ۲۰۲۶-۱۰-۰۳). پیش‌فرض «باز
     * نشده» (مطابق عکس مرجع، تنها گزینه‌ای که از قبل انتخاب‌شده نشون
     * داده شده بود).
     */
    private function shopImagesDefaults(): array
    {
        $settings = [];
        $settings['shop_images_crop_mode'] = Setting::get('bootstrap_theme_shop_images_crop_mode', 'none');
        $settings['shop_images_crop_ratio_width'] = (int) Setting::get('bootstrap_theme_shop_images_crop_ratio_width', 3);
        $settings['shop_images_crop_ratio_height'] = (int) Setting::get('bootstrap_theme_shop_images_crop_ratio_height', 4);
        return $settings;
    }

    /**
     * طبق قانون ۴.۸ RULES.md — منطق «فروشگاه ‹ تسویه حساب» در $settings
     * (هدف edit()) به این متد خصوصی استخراج شده (audit کامل + تست
     * end-to-end هر ۸ فیلد + یک باگ واقعی رفع شد — ۲۰۲۶-۱۰-۰۳). پیش‌فرض‌ها
     * دقیقاً طبق عکس مرجع (نام‌شرکت/ادامه‌آدرس=دلخواه، تلفن=الزامی،
     * برجسته‌کردن ستاره=فعال).
     */
    private function shopCheckoutDefaults(): array
    {
        $settings = [];
        $settings['shop_checkout_field_company'] = Setting::get('bootstrap_theme_shop_checkout_field_company', 'optional');
        $settings['shop_checkout_field_address2'] = Setting::get('bootstrap_theme_shop_checkout_field_address2', 'optional');
        $settings['shop_checkout_field_phone'] = Setting::get('bootstrap_theme_shop_checkout_field_phone', 'required');
        $settings['shop_checkout_highlight_required'] = filter_var(Setting::get('bootstrap_theme_shop_checkout_highlight_required', true), FILTER_VALIDATE_BOOLEAN);
        $settings['shop_checkout_privacy_page'] = Setting::get('bootstrap_theme_shop_checkout_privacy_page', 'default');
        $settings['shop_checkout_terms_page'] = Setting::get('bootstrap_theme_shop_checkout_terms_page', 'default');
        $settings['shop_checkout_privacy_text'] = Setting::get('bootstrap_theme_shop_checkout_privacy_text', 'اطلاعات شخصی شما برای پردازش سفارش و پشتیبانی از تجربه شما در سراسر این سایت و همچنین برای اهدافی که در [privacy_policy] ذکر شده است استفاده می‌شود.');
        $settings['shop_checkout_terms_text'] = Setting::get('bootstrap_theme_shop_checkout_terms_text', 'من [terms] سایت را خوانده‌ام و آن را می‌پذیرم.');
        return $settings;
    }

    /**
     * طبق قانون ۴.۸ RULES.md — معادل $rules فروشگاه (هدف update()).
     */
    private function shopArchiveRules(): array
    {
        $rules = [];
        $rules['shop_archive_title_type'] = ['nullable', 'string', 'in:' . implode(',', self::BLOG_ARCHIVE_TITLE_TYPE_OPTIONS)];
        $rules['shop_archive_title_image'] = ['nullable', 'string', 'max:60000'];
        $rules['shop_archive_title_shortcode'] = ['nullable', 'string', 'max:20000'];
        $rules['shop_archive_title_page'] = ['nullable', 'string', 'max:20'];
        $rules['shop_archive_sidebar'] = ['nullable', 'string', 'in:' . implode(',', self::BLOG_ARCHIVE_SIDEBAR_OPTIONS)];
        $rules['shop_archive_columns'] = ['nullable', 'string', 'in:' . implode(',', self::SHOP_ARCHIVE_COLUMNS_OPTIONS)];
        $rules['shop_archive_products_per_page'] = ['nullable', 'integer', 'min:1', 'max:50'];
        $rules['shop_archive_title_tag'] = ['nullable', 'string', 'in:' . implode(',', self::SHOP_ARCHIVE_TITLE_TAG_OPTIONS)];
        $rules['shop_archive_category_bar'] = ['nullable', 'string', 'in:' . implode(',', self::SHOP_ARCHIVE_CATEGORY_BAR_OPTIONS)];
        $rules['shop_archive_image_hover_effect'] = ['nullable', 'string', 'in:' . implode(',', self::SHOP_ARCHIVE_IMAGE_HOVER_EFFECT_OPTIONS)];
        $rules['shop_archive_widget_toggle_behavior'] = ['nullable', 'string', 'in:' . implode(',', self::SHOP_ARCHIVE_WIDGET_TOGGLE_BEHAVIOR_OPTIONS)];
        $rules['shop_archive_mobile_two_col'] = ['nullable', 'boolean'];
        $rules['shop_archive_description_below'] = ['nullable', 'boolean'];
        $rules['shop_archive_accordion_dropdown'] = ['nullable', 'boolean'];
        $rules['shop_archive_grid_display_change'] = ['nullable', 'boolean'];
        $rules['shop_archive_new_badge_enabled'] = ['nullable', 'boolean'];
        $rules['shop_archive_new_badge_days'] = ['nullable', 'integer', 'min:1', 'max:365'];
        $rules['shop_archive_short_title_enabled'] = ['nullable', 'boolean'];
        $rules['shop_archive_short_description_enabled'] = ['nullable', 'boolean'];
        $rules['shop_archive_cart_notice_enabled'] = ['nullable', 'boolean'];
        $rules['shop_archive_product_subtitle'] = ['nullable', 'string', 'in:' . implode(',', self::SHOP_ARCHIVE_PRODUCT_SUBTITLE_OPTIONS)];
        $rules['shop_archive_add_to_cart_title'] = ['nullable', 'string', 'max:100'];
        $rules['shop_archive_wishlist_icon_enabled'] = ['nullable', 'boolean'];
        $rules['shop_archive_hover_icons_centered'] = ['nullable', 'boolean'];
        $rules['shop_archive_compare_icon_enabled'] = ['nullable', 'boolean'];
        $rules['shop_archive_quickview_icon_enabled'] = ['nullable', 'boolean'];
        $rules['shop_archive_sale_animation_enabled'] = ['nullable', 'boolean'];
        $rules['shop_archive_sale_animation_text'] = ['nullable', 'string', 'max:200'];
        $rules['shop_archive_sale_badge'] = ['nullable', 'string', 'in:' . implode(',', self::SHOP_ARCHIVE_SALE_BADGE_OPTIONS)];
        $rules['shop_archive_sold_out_badge_enabled'] = ['nullable', 'boolean'];
        $rules['shop_archive_hide_sold_out_purchase'] = ['nullable', 'boolean'];
        $rules['shop_archive_cart_order_number_enabled'] = ['nullable', 'boolean'];
        $rules['shop_archive_cart_related_products_enabled'] = ['nullable', 'boolean'];
        $rules['shop_archive_free_shipping_bar_enabled'] = ['nullable', 'boolean'];
        $rules['shop_archive_checkout_steps'] = ['nullable', 'string', 'in:' . implode(',', self::SHOP_ARCHIVE_CHECKOUT_STEPS_OPTIONS)];
        $rules['shop_archive_translate_sold_out'] = ['nullable', 'string', 'max:100'];
        $rules['shop_archive_translate_quickview'] = ['nullable', 'string', 'max:100'];
        $rules['shop_archive_translate_free_shipping'] = ['nullable', 'string', 'max:100'];
        $rules['shop_archive_translate_checkout'] = ['nullable', 'string', 'max:100'];
        // طبق قانون ۴.۸ RULES.md — منطق «فروشگاه ‹ تنظیمات برای هر نوشته»
        // به shopSingleSettingsRules() منتقل شده.
        $rules = array_merge($rules, $this->shopSingleSettingsRules());
        // طبق قانون ۴.۸ RULES.md — منطق «فروشگاه ‹ اطلاعیه فروشگاه» به
        // shopNoticeRules() منتقل شده.
        $rules = array_merge($rules, $this->shopNoticeRules());
        // طبق قانون ۴.۸ RULES.md — منطق «فروشگاه ‹ کاتالوگ محصول» به
        // shopCatalogRules() منتقل شده.
        $rules = array_merge($rules, $this->shopCatalogRules());
        // طبق قانون ۴.۸ RULES.md — منطق «فروشگاه ‹ تصاویر محصول» به
        // shopImagesRules() منتقل شده.
        $rules = array_merge($rules, $this->shopImagesRules());
        // طبق قانون ۴.۸ RULES.md — منطق «فروشگاه ‹ تسویه حساب» به
        // shopCheckoutRules() منتقل شده.
        $rules = array_merge($rules, $this->shopCheckoutRules());
        return $rules;
    }

    /**
     * طبق قانون ۴.۸ RULES.md — معادل $rules «فروشگاه ‹ تنظیمات برای هر
     * نوشته» (هدف update()) به این متد خصوصی استخراج شده.
     */
    private function shopSingleSettingsRules(): array
    {
        $rules = [];
        $rules['shop_single_template'] = ['nullable', 'string', 'regex:/^(|page:\d+)$/'];
        $rules['shop_single_sidebar'] = ['nullable', 'string', 'in:' . implode(',', self::BLOG_ARCHIVE_SIDEBAR_OPTIONS)];
        $rules['shop_single_layout'] = ['nullable', 'string', 'in:' . implode(',', self::SHOP_SINGLE_LAYOUT_OPTIONS)];
        $rules['shop_single_title_tag'] = ['nullable', 'string', 'in:' . implode(',', self::SHOP_ARCHIVE_TITLE_TAG_OPTIONS)];
        $rules['shop_single_live_visitors'] = ['nullable', 'string', 'in:' . implode(',', self::SHOP_SINGLE_LIVE_VISITORS_OPTIONS)];
        $rules['shop_single_countdown_title'] = ['nullable', 'string', 'max:200'];
        $rules['shop_single_disable_features'] = ['nullable', 'array'];
        $rules['shop_single_size_guide_html'] = ['nullable', 'string', 'max:5000'];
        $rules['shop_single_faq_items'] = ['nullable', 'array', 'max:50'];
        // 🐛 رفع‌شده ۲۰۲۶-۱۰-۱۹ (چک نهایی): قبلاً required بود ⇒ اضافه‌کردن یک ردیف خالی («+ افزودن سوال»)
        // بدون پر کردن سؤال، کل «انتشار» (حتی فیلدهای بی‌ربط دیگر) را ۴۲۲ می‌کرد. nullable (عیناً مثل
        // typo_custom_fonts.*.family مشابه) — رندر سایت (shop/show.blade.php) از قبل ردیف‌های q خالی را
        // فیلتر می‌کند، پس رفتار نمایشی تغییر نمی‌کند.
        $rules['shop_single_faq_items.*.q'] = ['nullable', 'string', 'max:200'];
        $rules['shop_single_faq_items.*.a'] = ['nullable', 'string', 'max:2000'];
        $rules['shop_single_priced_or_numeric'] = ['nullable', 'boolean'];
        $rules['shop_single_flexbox_add_to_cart'] = ['nullable', 'boolean'];
        $rules['shop_single_ajax_add_to_cart'] = ['nullable', 'boolean'];
        $rules['shop_single_sticky_add_to_cart'] = ['nullable', 'boolean'];
        $rules['shop_single_generic_content_after_meta'] = ['nullable', 'string', 'max:5000'];
        $rules['shop_single_trust_badges_title'] = ['nullable', 'string', 'max:200'];
        $rules['shop_single_trust_badges_image'] = ['nullable', 'string', 'max:60000'];
        $rules['shop_single_phone_help_box'] = ['nullable', 'boolean'];
        $rules['shop_single_product_tabs_layout'] = ['nullable', 'string', 'in:' . implode(',', self::SHOP_SINGLE_PRODUCT_TABS_LAYOUT_OPTIONS)];
        $rules['shop_single_sticky_tabs'] = ['nullable', 'boolean'];
        $rules['shop_single_tab_icon_toggle'] = ['nullable', 'boolean'];
        $rules['shop_single_brand_tab'] = ['nullable', 'boolean'];
        $rules['shop_single_size_guide_tab'] = ['nullable', 'boolean'];
        $rules['shop_single_size_guide_tab_title'] = ['nullable', 'string', 'max:200'];
        $rules['shop_single_size_guide_content'] = ['nullable', 'string', 'in:' . implode(',', self::SHOP_SINGLE_SIZE_GUIDE_CONTENT_OPTIONS)];
        $rules['shop_single_faq_tab'] = ['nullable', 'boolean'];
        $rules['shop_single_faq_tab_title'] = ['nullable', 'string', 'max:200'];
        $rules['shop_single_faq_content'] = ['nullable', 'string', 'in:' . implode(',', self::SHOP_SINGLE_FAQ_CONTENT_OPTIONS)];
        $rules['shop_single_shipping_returns_tab'] = ['nullable', 'boolean'];
        $rules['shop_single_shipping_returns_tab_title'] = ['nullable', 'string', 'max:200'];
        $rules['shop_single_shipping_returns_content'] = ['nullable', 'string', 'max:5000'];
        $rules['shop_single_related_items_columns'] = ['nullable', 'string', 'in:' . implode(',', self::SHOP_SINGLE_RELATED_ITEMS_COLUMNS_OPTIONS)];
        $rules['shop_single_recently_viewed'] = ['nullable', 'boolean'];
        return $rules;
    }

    /**
     * طبق قانون ۴.۸ RULES.md — معادل $rules «فروشگاه ‹ اطلاعیه فروشگاه»
     * (هدف update()) به این متد خصوصی استخراج شده.
     */
    private function shopNoticeRules(): array
    {
        $rules = [];
        $rules['shop_notice_enabled'] = ['nullable', 'boolean'];
        $rules['shop_notice_text'] = ['nullable', 'string', 'max:2000'];
        return $rules;
    }

    /**
     * طبق قانون ۴.۸ RULES.md — معادل $rules «فروشگاه ‹ کاتالوگ محصول»
     * (هدف update()) به این متد خصوصی استخراج شده.
     */
    private function shopCatalogRules(): array
    {
        $rules = [];
        $rules['shop_catalog_shop_view'] = ['nullable', 'string', 'in:' . implode(',', self::SHOP_CATALOG_SHOP_VIEW_OPTIONS)];
        $rules['shop_catalog_category_view'] = ['nullable', 'string', 'in:' . implode(',', self::SHOP_CATALOG_CATEGORY_VIEW_OPTIONS)];
        $rules['shop_catalog_default_sort'] = ['nullable', 'string', 'in:' . implode(',', self::SHOP_CATALOG_DEFAULT_SORT_OPTIONS)];
        return $rules;
    }

    /**
     * طبق قانون ۴.۸ RULES.md — معادل $rules «فروشگاه ‹ تصاویر محصول»
     * (هدف update()) به این متد خصوصی استخراج شده. طبق درخواست صریح
     * کاربر، این رادیوها رفتار toggle دارن (کلیک دوم روی گزینه‌ی
     * انتخاب‌شده تیکش رو پاک می‌کنه) — پس رشته‌ی خالی («هیچ‌کدوم انتخاب
     * نشده») هم یک مقدار معتبر و قابل‌ذخیره‌ست.
     */
    private function shopImagesRules(): array
    {
        $rules = [];
        $rules['shop_images_crop_mode'] = ['nullable', 'string', 'in:,' . implode(',', self::SHOP_IMAGES_CROP_MODE_OPTIONS)];
        $rules['shop_images_crop_ratio_width'] = ['nullable', 'integer', 'min:1', 'max:20'];
        $rules['shop_images_crop_ratio_height'] = ['nullable', 'integer', 'min:1', 'max:20'];
        return $rules;
    }

    /**
     * طبق قانون ۴.۸ RULES.md — معادل $rules «فروشگاه ‹ تسویه حساب» (هدف
     * update()) به این متد خصوصی استخراج شده.
     */
    private function shopCheckoutRules(): array
    {
        $rules = [];
        $rules['shop_checkout_field_company'] = ['nullable', 'string', 'in:' . implode(',', self::SHOP_CHECKOUT_FIELD_OPTIONS)];
        $rules['shop_checkout_field_address2'] = ['nullable', 'string', 'in:' . implode(',', self::SHOP_CHECKOUT_FIELD_OPTIONS)];
        $rules['shop_checkout_field_phone'] = ['nullable', 'string', 'in:' . implode(',', self::SHOP_CHECKOUT_FIELD_OPTIONS)];
        $rules['shop_checkout_highlight_required'] = ['nullable', 'boolean'];
        $rules['shop_checkout_privacy_page'] = ['nullable', 'string', 'regex:/^(default|page:\d+)$/'];
        $rules['shop_checkout_terms_page'] = ['nullable', 'string', 'regex:/^(default|page:\d+)$/'];
        $rules['shop_checkout_privacy_text'] = ['nullable', 'string', 'max:2000'];
        $rules['shop_checkout_terms_text'] = ['nullable', 'string', 'max:2000'];
        return $rules;
    }

    /**
     * طبق قانون ۴.۸ RULES.md — منطق واقعیِ ذخیره‌سازی (Setting::set) فروشگاه
     * در update()، استخراج‌شده از همون تابع.
     */
    private function applyShopArchiveSettings(array $data): void
    {
        if (isset($data['shop_archive_title_type'])) {
            Setting::set('bootstrap_theme_shop_archive_title_type', $data['shop_archive_title_type']);
        }
        // array_key_exists نه isset — این سه فیلد متن/انتخاب آزادن و باید
        // بشه خالی‌شون کرد؛ میدل‌ور سراسری ConvertEmptyStringsToNull مقدار
        // '' فرم رو قبل از رسیدن به اینجا null می‌کنه، و isset() روی null
        // همیشه false برمی‌گردونه — یعنی با isset() هیچ‌وقت نمی‌شد این
        // فیلدها رو بعد از یک‌بار مقداردهی به حالت خالی/پیش‌فرض برگردوند.
        if (array_key_exists('shop_archive_title_image', $data)) {
            Setting::set('bootstrap_theme_shop_archive_title_image', $data['shop_archive_title_image'] ?? '');
        }
        if (array_key_exists('shop_archive_title_shortcode', $data)) {
            Setting::set('bootstrap_theme_shop_archive_title_shortcode', $data['shop_archive_title_shortcode'] ?? '');
        }
        if (array_key_exists('shop_archive_title_page', $data)) {
            Setting::set('bootstrap_theme_shop_archive_title_page', $data['shop_archive_title_page'] ?? '');
        }
        if (isset($data['shop_archive_sidebar'])) {
            Setting::set('bootstrap_theme_shop_archive_sidebar', $data['shop_archive_sidebar']);
        }
        if (isset($data['shop_archive_columns'])) {
            Setting::set('bootstrap_theme_shop_archive_columns', $data['shop_archive_columns']);
        }
        if (isset($data['shop_archive_products_per_page'])) {
            Setting::set('bootstrap_theme_shop_archive_products_per_page', (string) $data['shop_archive_products_per_page']);
        }
        if (isset($data['shop_archive_title_tag'])) {
            Setting::set('bootstrap_theme_shop_archive_title_tag', $data['shop_archive_title_tag']);
        }
        if (isset($data['shop_archive_category_bar'])) {
            Setting::set('bootstrap_theme_shop_archive_category_bar', $data['shop_archive_category_bar']);
        }
        if (isset($data['shop_archive_image_hover_effect'])) {
            Setting::set('bootstrap_theme_shop_archive_image_hover_effect', $data['shop_archive_image_hover_effect']);
        }
        if (isset($data['shop_archive_widget_toggle_behavior'])) {
            Setting::set('bootstrap_theme_shop_archive_widget_toggle_behavior', $data['shop_archive_widget_toggle_behavior']);
        }
        if (isset($data['shop_archive_mobile_two_col'])) {
            Setting::set('bootstrap_theme_shop_archive_mobile_two_col', $data['shop_archive_mobile_two_col'] ? '1' : '0');
        }
        if (isset($data['shop_archive_description_below'])) {
            Setting::set('bootstrap_theme_shop_archive_description_below', $data['shop_archive_description_below'] ? '1' : '0');
        }
        if (isset($data['shop_archive_accordion_dropdown'])) {
            Setting::set('bootstrap_theme_shop_archive_accordion_dropdown', $data['shop_archive_accordion_dropdown'] ? '1' : '0');
        }
        if (isset($data['shop_archive_grid_display_change'])) {
            Setting::set('bootstrap_theme_shop_archive_grid_display_change', $data['shop_archive_grid_display_change'] ? '1' : '0');
        }
        if (isset($data['shop_archive_new_badge_enabled'])) {
            Setting::set('bootstrap_theme_shop_archive_new_badge_enabled', $data['shop_archive_new_badge_enabled'] ? '1' : '0');
        }
        if (isset($data['shop_archive_new_badge_days'])) {
            Setting::set('bootstrap_theme_shop_archive_new_badge_days', (string) $data['shop_archive_new_badge_days']);
        }
        if (isset($data['shop_archive_short_title_enabled'])) {
            Setting::set('bootstrap_theme_shop_archive_short_title_enabled', $data['shop_archive_short_title_enabled'] ? '1' : '0');
        }
        if (isset($data['shop_archive_short_description_enabled'])) {
            Setting::set('bootstrap_theme_shop_archive_short_description_enabled', $data['shop_archive_short_description_enabled'] ? '1' : '0');
        }
        if (isset($data['shop_archive_cart_notice_enabled'])) {
            Setting::set('bootstrap_theme_shop_archive_cart_notice_enabled', $data['shop_archive_cart_notice_enabled'] ? '1' : '0');
        }
        if (isset($data['shop_archive_product_subtitle'])) {
            Setting::set('bootstrap_theme_shop_archive_product_subtitle', $data['shop_archive_product_subtitle']);
        }
        if (array_key_exists('shop_archive_add_to_cart_title', $data)) {
            Setting::set('bootstrap_theme_shop_archive_add_to_cart_title', $data['shop_archive_add_to_cart_title']);
        }
        if (isset($data['shop_archive_wishlist_icon_enabled'])) {
            Setting::set('bootstrap_theme_shop_archive_wishlist_icon_enabled', $data['shop_archive_wishlist_icon_enabled'] ? '1' : '0');
        }
        if (isset($data['shop_archive_hover_icons_centered'])) {
            Setting::set('bootstrap_theme_shop_archive_hover_icons_centered', $data['shop_archive_hover_icons_centered'] ? '1' : '0');
        }
        if (isset($data['shop_archive_compare_icon_enabled'])) {
            Setting::set('bootstrap_theme_shop_archive_compare_icon_enabled', $data['shop_archive_compare_icon_enabled'] ? '1' : '0');
        }
        if (isset($data['shop_archive_quickview_icon_enabled'])) {
            Setting::set('bootstrap_theme_shop_archive_quickview_icon_enabled', $data['shop_archive_quickview_icon_enabled'] ? '1' : '0');
        }
        if (isset($data['shop_archive_sale_animation_enabled'])) {
            Setting::set('bootstrap_theme_shop_archive_sale_animation_enabled', $data['shop_archive_sale_animation_enabled'] ? '1' : '0');
        }
        if (array_key_exists('shop_archive_sale_animation_text', $data)) {
            Setting::set('bootstrap_theme_shop_archive_sale_animation_text', $data['shop_archive_sale_animation_text']);
        }
        if (isset($data['shop_archive_sale_badge'])) {
            Setting::set('bootstrap_theme_shop_archive_sale_badge', $data['shop_archive_sale_badge']);
        }
        if (isset($data['shop_archive_sold_out_badge_enabled'])) {
            Setting::set('bootstrap_theme_shop_archive_sold_out_badge_enabled', $data['shop_archive_sold_out_badge_enabled'] ? '1' : '0');
        }
        if (isset($data['shop_archive_hide_sold_out_purchase'])) {
            Setting::set('bootstrap_theme_shop_archive_hide_sold_out_purchase', $data['shop_archive_hide_sold_out_purchase'] ? '1' : '0');
        }
        if (isset($data['shop_archive_cart_order_number_enabled'])) {
            Setting::set('bootstrap_theme_shop_archive_cart_order_number_enabled', $data['shop_archive_cart_order_number_enabled'] ? '1' : '0');
        }
        if (isset($data['shop_archive_cart_related_products_enabled'])) {
            Setting::set('bootstrap_theme_shop_archive_cart_related_products_enabled', $data['shop_archive_cart_related_products_enabled'] ? '1' : '0');
        }
        if (isset($data['shop_archive_free_shipping_bar_enabled'])) {
            Setting::set('bootstrap_theme_shop_archive_free_shipping_bar_enabled', $data['shop_archive_free_shipping_bar_enabled'] ? '1' : '0');
        }
        if (isset($data['shop_archive_checkout_steps'])) {
            Setting::set('bootstrap_theme_shop_archive_checkout_steps', $data['shop_archive_checkout_steps']);
        }
        if (array_key_exists('shop_archive_translate_sold_out', $data)) {
            Setting::set('bootstrap_theme_shop_archive_translate_sold_out', $data['shop_archive_translate_sold_out']);
        }
        if (array_key_exists('shop_archive_translate_quickview', $data)) {
            Setting::set('bootstrap_theme_shop_archive_translate_quickview', $data['shop_archive_translate_quickview']);
        }
        if (array_key_exists('shop_archive_translate_free_shipping', $data)) {
            Setting::set('bootstrap_theme_shop_archive_translate_free_shipping', $data['shop_archive_translate_free_shipping']);
        }
        if (array_key_exists('shop_archive_translate_checkout', $data)) {
            Setting::set('bootstrap_theme_shop_archive_translate_checkout', $data['shop_archive_translate_checkout']);
        }
        // طبق قانون ۴.۸ RULES.md — منطق «فروشگاه ‹ تنظیمات برای هر نوشته»
        // به applyShopSingleSettings() منتقل شده.
        $this->applyShopSingleSettings($data);
        // طبق قانون ۴.۸ RULES.md — منطق «فروشگاه ‹ اطلاعیه فروشگاه» به
        // applyShopNoticeSettings() منتقل شده.
        $this->applyShopNoticeSettings($data);
        // طبق قانون ۴.۸ RULES.md — منطق «فروشگاه ‹ کاتالوگ محصول» به
        // applyShopCatalogSettings() منتقل شده.
        $this->applyShopCatalogSettings($data);
        // طبق قانون ۴.۸ RULES.md — منطق «فروشگاه ‹ تصاویر محصول» به
        // applyShopImagesSettings() منتقل شده.
        $this->applyShopImagesSettings($data);
        // طبق قانون ۴.۸ RULES.md — منطق «فروشگاه ‹ تسویه حساب» به
        // applyShopCheckoutSettings() منتقل شده.
        $this->applyShopCheckoutSettings($data);
    }

    /**
     * طبق قانون ۴.۸ RULES.md — منطق واقعیِ ذخیره‌سازی (Setting::set)
     * «فروشگاه ‹ تنظیمات برای هر نوشته» در update()، استخراج‌شده از
     * applyShopArchiveSettings(). همون قانون array_key_exists (نه isset)
     * روی فیلدهای متن/انتخاب آزاد رعایت شده تا خالی‌کردنشون بعد از اولین
     * مقداردهی واقعاً ممکن بمونه.
     */
    private function applyShopSingleSettings(array $data): void
    {
        if (array_key_exists('shop_single_template', $data)) {
            Setting::set(\App\Support\ShopTemplateSettings::SINGLE_KEY, $data['shop_single_template'] ?? '');
        }
        if (isset($data['shop_single_sidebar'])) {
            Setting::set('bootstrap_theme_shop_single_sidebar', $data['shop_single_sidebar']);
        }
        if (isset($data['shop_single_layout'])) {
            Setting::set('bootstrap_theme_shop_single_layout', $data['shop_single_layout']);
        }
        if (isset($data['shop_single_title_tag'])) {
            Setting::set('bootstrap_theme_shop_single_title_tag', $data['shop_single_title_tag']);
        }
        if (isset($data['shop_single_live_visitors'])) {
            Setting::set('bootstrap_theme_shop_single_live_visitors', $data['shop_single_live_visitors']);
        }
        if (array_key_exists('shop_single_countdown_title', $data)) {
            Setting::set('bootstrap_theme_shop_single_countdown_title', $data['shop_single_countdown_title']);
        }
        if (array_key_exists('shop_single_size_guide_html', $data)) {
            Setting::set('bootstrap_theme_shop_single_size_guide_html', (string) $data['shop_single_size_guide_html']);
        }
        if (isset($data['shop_single_faq_items'])) {
            $faq = array_values(array_map(fn ($i) => ['q' => trim((string) ($i['q'] ?? '')), 'a' => trim((string) ($i['a'] ?? ''))], $data['shop_single_faq_items']));
            Setting::set('bootstrap_theme_shop_single_faq_items', json_encode($faq, JSON_UNESCAPED_UNICODE));
        }
        if (isset($data['shop_single_disable_features'])) {
            Setting::set('bootstrap_theme_shop_single_disable_features', json_encode(array_values($data['shop_single_disable_features']), JSON_UNESCAPED_UNICODE));
        }
        if (isset($data['shop_single_priced_or_numeric'])) {
            Setting::set('bootstrap_theme_shop_single_priced_or_numeric', $data['shop_single_priced_or_numeric'] ? '1' : '0');
        }
        if (isset($data['shop_single_flexbox_add_to_cart'])) {
            Setting::set('bootstrap_theme_shop_single_flexbox_add_to_cart', $data['shop_single_flexbox_add_to_cart'] ? '1' : '0');
        }
        if (isset($data['shop_single_ajax_add_to_cart'])) {
            Setting::set('bootstrap_theme_shop_single_ajax_add_to_cart', $data['shop_single_ajax_add_to_cart'] ? '1' : '0');
        }
        if (isset($data['shop_single_sticky_add_to_cart'])) {
            Setting::set('bootstrap_theme_shop_single_sticky_add_to_cart', $data['shop_single_sticky_add_to_cart'] ? '1' : '0');
        }
        if (array_key_exists('shop_single_generic_content_after_meta', $data)) {
            Setting::set('bootstrap_theme_shop_single_generic_content_after_meta', $data['shop_single_generic_content_after_meta']);
        }
        if (array_key_exists('shop_single_trust_badges_title', $data)) {
            Setting::set('bootstrap_theme_shop_single_trust_badges_title', $data['shop_single_trust_badges_title']);
        }
        if (array_key_exists('shop_single_trust_badges_image', $data)) {
            Setting::set('bootstrap_theme_shop_single_trust_badges_image', $data['shop_single_trust_badges_image']);
        }
        if (isset($data['shop_single_phone_help_box'])) {
            Setting::set('bootstrap_theme_shop_single_phone_help_box', $data['shop_single_phone_help_box'] ? '1' : '0');
        }
        if (isset($data['shop_single_product_tabs_layout'])) {
            Setting::set('bootstrap_theme_shop_single_product_tabs_layout', $data['shop_single_product_tabs_layout']);
        }
        if (isset($data['shop_single_sticky_tabs'])) {
            Setting::set('bootstrap_theme_shop_single_sticky_tabs', $data['shop_single_sticky_tabs'] ? '1' : '0');
        }
        if (isset($data['shop_single_tab_icon_toggle'])) {
            Setting::set('bootstrap_theme_shop_single_tab_icon_toggle', $data['shop_single_tab_icon_toggle'] ? '1' : '0');
        }
        if (isset($data['shop_single_brand_tab'])) {
            Setting::set('bootstrap_theme_shop_single_brand_tab', $data['shop_single_brand_tab'] ? '1' : '0');
        }
        if (isset($data['shop_single_size_guide_tab'])) {
            Setting::set('bootstrap_theme_shop_single_size_guide_tab', $data['shop_single_size_guide_tab'] ? '1' : '0');
        }
        if (array_key_exists('shop_single_size_guide_tab_title', $data)) {
            Setting::set('bootstrap_theme_shop_single_size_guide_tab_title', $data['shop_single_size_guide_tab_title']);
        }
        if (isset($data['shop_single_size_guide_content'])) {
            Setting::set('bootstrap_theme_shop_single_size_guide_content', $data['shop_single_size_guide_content']);
        }
        if (isset($data['shop_single_faq_tab'])) {
            Setting::set('bootstrap_theme_shop_single_faq_tab', $data['shop_single_faq_tab'] ? '1' : '0');
        }
        if (array_key_exists('shop_single_faq_tab_title', $data)) {
            Setting::set('bootstrap_theme_shop_single_faq_tab_title', $data['shop_single_faq_tab_title']);
        }
        if (isset($data['shop_single_faq_content'])) {
            Setting::set('bootstrap_theme_shop_single_faq_content', $data['shop_single_faq_content']);
        }
        if (isset($data['shop_single_shipping_returns_tab'])) {
            Setting::set('bootstrap_theme_shop_single_shipping_returns_tab', $data['shop_single_shipping_returns_tab'] ? '1' : '0');
        }
        if (array_key_exists('shop_single_shipping_returns_tab_title', $data)) {
            Setting::set('bootstrap_theme_shop_single_shipping_returns_tab_title', $data['shop_single_shipping_returns_tab_title']);
        }
        if (array_key_exists('shop_single_shipping_returns_content', $data)) {
            Setting::set('bootstrap_theme_shop_single_shipping_returns_content', $data['shop_single_shipping_returns_content']);
        }
        if (isset($data['shop_single_related_items_columns'])) {
            Setting::set('bootstrap_theme_shop_single_related_items_columns', $data['shop_single_related_items_columns']);
        }
        if (isset($data['shop_single_recently_viewed'])) {
            Setting::set('bootstrap_theme_shop_single_recently_viewed', $data['shop_single_recently_viewed'] ? '1' : '0');
        }
    }

    /**
     * طبق قانون ۴.۸ RULES.md — منطق واقعیِ ذخیره‌سازی (Setting::set)
     * «فروشگاه ‹ اطلاعیه فروشگاه» در update()، استخراج‌شده از
     * applyShopArchiveSettings().
     */
    private function applyShopNoticeSettings(array $data): void
    {
        if (isset($data['shop_notice_enabled'])) {
            Setting::set('bootstrap_theme_shop_notice_enabled', $data['shop_notice_enabled'] ? '1' : '0');
        }
        if (array_key_exists('shop_notice_text', $data)) {
            Setting::set('bootstrap_theme_shop_notice_text', $data['shop_notice_text']);
        }
    }

    /**
     * طبق قانون ۴.۸ RULES.md — منطق واقعیِ ذخیره‌سازی (Setting::set)
     * «فروشگاه ‹ کاتالوگ محصول» در update()، استخراج‌شده از همون تابع.
     */
    private function applyShopCatalogSettings(array $data): void
    {
        if (isset($data['shop_catalog_shop_view'])) {
            Setting::set('bootstrap_theme_shop_catalog_shop_view', $data['shop_catalog_shop_view']);
        }
        if (isset($data['shop_catalog_category_view'])) {
            Setting::set('bootstrap_theme_shop_catalog_category_view', $data['shop_catalog_category_view']);
        }
        if (isset($data['shop_catalog_default_sort'])) {
            Setting::set('bootstrap_theme_shop_catalog_default_sort', $data['shop_catalog_default_sort']);
        }
    }

    /**
     * طبق قانون ۴.۸ RULES.md — منطق واقعیِ ذخیره‌سازی (Setting::set)
     * «فروشگاه ‹ تصاویر محصول» در update()، استخراج‌شده از همون تابع.
     * 🐛 array_key_exists نه isset: میدل‌ور پیش‌فرض پروژه رشته‌ی خالی رو
     * به null تبدیل می‌کنه (ConvertEmptyStringsToNull) — یعنی حالت
     * «هیچ گزینه‌ای انتخاب نشده» (toggle-off) همیشه به null می‌رسه، و
     * isset() برای null همیشه false برمی‌گردونه (ذخیره بی‌صدا رد
     * می‌شد). Setting::set با (string) null → '' درست کار می‌کنه.
     */
    private function applyShopImagesSettings(array $data): void
    {
        if (array_key_exists('shop_images_crop_mode', $data)) {
            Setting::set('bootstrap_theme_shop_images_crop_mode', $data['shop_images_crop_mode']);
        }
        if (isset($data['shop_images_crop_ratio_width'])) {
            Setting::set('bootstrap_theme_shop_images_crop_ratio_width', $data['shop_images_crop_ratio_width']);
        }
        if (isset($data['shop_images_crop_ratio_height'])) {
            Setting::set('bootstrap_theme_shop_images_crop_ratio_height', $data['shop_images_crop_ratio_height']);
        }
    }

    /**
     * طبق قانون ۴.۸ RULES.md — منطق واقعیِ ذخیره‌سازی (Setting::set)
     * «فروشگاه ‹ تسویه حساب» در update()، استخراج‌شده از همون تابع.
     */
    private function applyShopCheckoutSettings(array $data): void
    {
        if (isset($data['shop_checkout_field_company'])) {
            Setting::set('bootstrap_theme_shop_checkout_field_company', $data['shop_checkout_field_company']);
        }
        if (isset($data['shop_checkout_field_address2'])) {
            Setting::set('bootstrap_theme_shop_checkout_field_address2', $data['shop_checkout_field_address2']);
        }
        if (isset($data['shop_checkout_field_phone'])) {
            Setting::set('bootstrap_theme_shop_checkout_field_phone', $data['shop_checkout_field_phone']);
        }
        if (isset($data['shop_checkout_highlight_required'])) {
            Setting::set('bootstrap_theme_shop_checkout_highlight_required', $data['shop_checkout_highlight_required'] ? '1' : '0');
        }
        if (isset($data['shop_checkout_privacy_page'])) {
            Setting::set('bootstrap_theme_shop_checkout_privacy_page', $data['shop_checkout_privacy_page']);
        }
        if (isset($data['shop_checkout_terms_page'])) {
            Setting::set('bootstrap_theme_shop_checkout_terms_page', $data['shop_checkout_terms_page']);
        }
        if (array_key_exists('shop_checkout_privacy_text', $data)) {
            Setting::set('bootstrap_theme_shop_checkout_privacy_text', $data['shop_checkout_privacy_text']);
        }
        if (array_key_exists('shop_checkout_terms_text', $data)) {
            Setting::set('bootstrap_theme_shop_checkout_terms_text', $data['shop_checkout_terms_text']);
        }
    }

    /**
     * طبق قانون ۴.۱۰ RULES.md — معادل $settings «وبلاگ ‹ تنظیمات بایگانی» (هدف edit()).
     * فهرست کامل فایل‌های این بخش: بالای
     * resources/views/admin/themes/bootstrap-customizer/blog-archive-settings.blade.php
     */
    private function blogArchiveDefaults(): array
    {
        $settings = [];
        $settings['blog_archive_title_type'] = Setting::get('bootstrap_theme_blog_archive_title_type', 'default');
        $settings['blog_archive_template'] = Setting::get('bootstrap_theme_blog_archive_template', '');
        $settings['blog_archive_template_pages'] = module_active('art-mentor')
            ? Page::whereNotIn('slug', ['__header__', '__footer__'])->whereNotNull('config')->orderBy('title')->get(['id', 'title'])
            : collect();
        $settings['blog_archive_sidebar'] = Setting::get('bootstrap_theme_blog_archive_sidebar', 'default');
        $settings['blog_archive_title_image'] = Setting::get('bootstrap_theme_blog_archive_title_image', '');
        $settings['blog_archive_title_shortcode'] = Setting::get('bootstrap_theme_blog_archive_title_shortcode', '');
        $settings['blog_archive_title_page'] = Setting::get('bootstrap_theme_blog_archive_title_page', '');
        $settings['blog_archive_pattern'] = Setting::get('bootstrap_theme_blog_archive_pattern', '');
        $settings['blog_archive_description_after'] = filter_var(Setting::get('bootstrap_theme_blog_archive_description_after', false), FILTER_VALIDATE_BOOLEAN);
        $settings['blog_archive_placeholder_enabled'] = filter_var(Setting::get('bootstrap_theme_blog_archive_placeholder_enabled', true), FILTER_VALIDATE_BOOLEAN);
        $settings['blog_archive_dual_image_height'] = filter_var(Setting::get('bootstrap_theme_blog_archive_dual_image_height', true), FILTER_VALIDATE_BOOLEAN);
        $settings['blog_archive_image_size'] = Setting::get('bootstrap_theme_blog_archive_image_size', 'default');
        $settings['blog_archive_posts_per_page'] = (int) Setting::get('bootstrap_theme_blog_archive_posts_per_page', 4);
        $settings['blog_archive_excerpt_by'] = Setting::get('bootstrap_theme_blog_archive_excerpt_by', 'words');
        $settings['blog_archive_excerpt_length'] = (int) Setting::get('bootstrap_theme_blog_archive_excerpt_length', 20);
        $settings['blog_archive_readmore_text'] = Setting::get('bootstrap_theme_blog_archive_readmore_text', 'ادامه مطلب');
        $settings['blog_archive_readmore_icon'] = Setting::get('bootstrap_theme_blog_archive_readmore_icon', '');
        $settings['blog_archive_hover_icon'] = Setting::get('bootstrap_theme_blog_archive_hover_icon', '');
        return $settings;
    }

    /**
     * طبق قانون ۴.۱۰ RULES.md — معادل $rules «وبلاگ ‹ تنظیمات بایگانی» (هدف update()).
     * BLOG_ARCHIVE_TITLE_TYPE_OPTIONS/BLOG_ARCHIVE_SIDEBAR_OPTIONS/BLOG_ARCHIVE_PATTERN_OPTIONS/
     * BLOG_ARCHIVE_IMAGE_SIZE_OPTIONS/BLOG_ARCHIVE_EXCERPT_BY_OPTIONS بین این بخش و «وبلاگ ‹ تنظیمات
     * برای هر نوشته»/«وبلاگ ‹ صفحه جستجو»/«پروژه‌ها»/«فروشگاه ‹ تنظیمات بایگانی» مشترک‌اند — طبق RULES.md
     * ۴.۱۰.۶ دست‌نخورده می‌مونن (همون‌جای قبلی، بالای کلاس).
     */
    private function blogArchiveRules(): array
    {
        $rules = [];
        $rules['blog_archive_title_type'] = ['nullable', 'string', 'in:' . implode(',', self::BLOG_ARCHIVE_TITLE_TYPE_OPTIONS)];
        $rules['blog_archive_template'] = ['nullable', 'string', 'regex:/^(|page:\d+)$/'];
        $rules['blog_archive_sidebar'] = ['nullable', 'string', 'in:' . implode(',', self::BLOG_ARCHIVE_SIDEBAR_OPTIONS)];
        $rules['blog_archive_title_image'] = ['nullable', 'string', 'max:60000'];
        $rules['blog_archive_title_shortcode'] = ['nullable', 'string', 'max:20000'];
        $rules['blog_archive_title_page'] = ['nullable', 'string', 'max:20'];
        $rules['blog_archive_pattern'] = ['nullable', 'string', 'in:' . implode(',', self::BLOG_ARCHIVE_PATTERN_OPTIONS)];
        $rules['blog_archive_description_after'] = ['nullable', 'boolean'];
        $rules['blog_archive_placeholder_enabled'] = ['nullable', 'boolean'];
        $rules['blog_archive_dual_image_height'] = ['nullable', 'boolean'];
        $rules['blog_archive_image_size'] = ['nullable', 'string', 'in:' . implode(',', self::BLOG_ARCHIVE_IMAGE_SIZE_OPTIONS)];
        $rules['blog_archive_posts_per_page'] = ['nullable', 'integer', 'min:1', 'max:50'];
        $rules['blog_archive_excerpt_by'] = ['nullable', 'string', 'in:' . implode(',', self::BLOG_ARCHIVE_EXCERPT_BY_OPTIONS)];
        $rules['blog_archive_excerpt_length'] = ['nullable', 'integer', 'min:0', 'max:200'];
        $rules['blog_archive_readmore_text'] = ['nullable', 'string', 'max:100'];
        $rules['blog_archive_readmore_icon'] = ['nullable', 'string', 'max:100'];
        $rules['blog_archive_hover_icon'] = ['nullable', 'string', 'max:100'];
        return $rules;
    }

    /**
     * طبق قانون ۴.۱۰ RULES.md — منطق واقعیِ ذخیره‌سازی «وبلاگ ‹ تنظیمات بایگانی» در update().
     */
    private function applyBlogArchiveSettings(array $data): void
    {
        if (isset($data['blog_archive_title_type'])) {
            Setting::set('bootstrap_theme_blog_archive_title_type', $data['blog_archive_title_type']);
        }
        if (array_key_exists('blog_archive_template', $data)) {
            Setting::set('bootstrap_theme_blog_archive_template', $data['blog_archive_template'] ?? '');
        }
        foreach (['image', 'shortcode', 'page'] as $bcBlogTitleKey) {
            if (array_key_exists('blog_archive_title_' . $bcBlogTitleKey, $data)) {
                Setting::set('bootstrap_theme_blog_archive_title_' . $bcBlogTitleKey, (string) $data['blog_archive_title_' . $bcBlogTitleKey]);
            }
        }
        if (isset($data['blog_archive_sidebar'])) {
            Setting::set('bootstrap_theme_blog_archive_sidebar', $data['blog_archive_sidebar']);
        }
        if (array_key_exists('blog_archive_pattern', $data)) {
            Setting::set('bootstrap_theme_blog_archive_pattern', $data['blog_archive_pattern']);
        }
        if (isset($data['blog_archive_description_after'])) {
            Setting::set('bootstrap_theme_blog_archive_description_after', $data['blog_archive_description_after'] ? '1' : '0');
        }
        if (isset($data['blog_archive_placeholder_enabled'])) {
            Setting::set('bootstrap_theme_blog_archive_placeholder_enabled', $data['blog_archive_placeholder_enabled'] ? '1' : '0');
        }
        if (isset($data['blog_archive_dual_image_height'])) {
            Setting::set('bootstrap_theme_blog_archive_dual_image_height', $data['blog_archive_dual_image_height'] ? '1' : '0');
        }
        if (isset($data['blog_archive_image_size'])) {
            Setting::set('bootstrap_theme_blog_archive_image_size', $data['blog_archive_image_size']);
        }
        if (isset($data['blog_archive_posts_per_page'])) {
            Setting::set('bootstrap_theme_blog_archive_posts_per_page', (string) $data['blog_archive_posts_per_page']);
        }
        if (isset($data['blog_archive_excerpt_by'])) {
            Setting::set('bootstrap_theme_blog_archive_excerpt_by', $data['blog_archive_excerpt_by']);
        }
        if (isset($data['blog_archive_excerpt_length'])) {
            Setting::set('bootstrap_theme_blog_archive_excerpt_length', (string) $data['blog_archive_excerpt_length']);
        }
        if (array_key_exists('blog_archive_readmore_text', $data)) {
            Setting::set('bootstrap_theme_blog_archive_readmore_text', $data['blog_archive_readmore_text']);
        }
        if (array_key_exists('blog_archive_readmore_icon', $data)) {
            Setting::set('bootstrap_theme_blog_archive_readmore_icon', $data['blog_archive_readmore_icon']);
        }
        if (array_key_exists('blog_archive_hover_icon', $data)) {
            Setting::set('bootstrap_theme_blog_archive_hover_icon', $data['blog_archive_hover_icon']);
        }
    }

    /**
     * طبق قانون ۴.۱۰ RULES.md — معادل $settings «پروژه‌ها ‹ تنظیمات بایگانی» (هدف edit()).
     * فهرست کامل فایل‌های این بخش: بالای
     * resources/views/admin/themes/bootstrap-customizer/project-archive-settings.blade.php
     */
    private function projectArchiveSettingsDefaults(): array
    {
        $settings = [];
        $settings['project_module_disabled'] = filter_var(Setting::get('bootstrap_theme_project_module_disabled', false), FILTER_VALIDATE_BOOLEAN);
        $settings['project_slug'] = Setting::get('bootstrap_theme_project_slug', 'projects');
        $settings['project_archive_title'] = Setting::get('bootstrap_theme_project_archive_title', 'پروژه ها');
        $settings['project_category_slug'] = Setting::get('bootstrap_theme_project_category_slug', 'projects/cat');
        $settings['project_category_title'] = Setting::get('bootstrap_theme_project_category_title', 'دسته بندی ها');
        $settings['project_tag_slug'] = Setting::get('bootstrap_theme_project_tag_slug', 'projects/tags');
        $settings['project_tag_title'] = Setting::get('bootstrap_theme_project_tag_title', 'برچسب ها');
        $settings['project_title_type'] = Setting::get('bootstrap_theme_project_title_type', 'default');
        $settings['project_title_image'] = Setting::get('bootstrap_theme_project_title_image', '');
        $settings['project_title_shortcode'] = Setting::get('bootstrap_theme_project_title_shortcode', '');
        $settings['project_title_page'] = Setting::get('bootstrap_theme_project_title_page', '');
        $settings['project_sidebar'] = Setting::get('bootstrap_theme_project_sidebar', 'default');
        $settings['project_pattern'] = Setting::get('bootstrap_theme_project_pattern', '');
        $settings['project_archive_description'] = Setting::get('bootstrap_theme_project_archive_description', '');
        $settings['project_archive_description_after'] = filter_var(Setting::get('bootstrap_theme_project_archive_description_after', false), FILTER_VALIDATE_BOOLEAN);
        $settings['project_placeholder_enabled'] = filter_var(Setting::get('bootstrap_theme_project_placeholder_enabled', true), FILTER_VALIDATE_BOOLEAN);
        $settings['project_dual_image_height'] = filter_var(Setting::get('bootstrap_theme_project_dual_image_height', true), FILTER_VALIDATE_BOOLEAN);
        $settings['project_posts_per_page'] = (int) Setting::get('bootstrap_theme_project_posts_per_page', 6);
        $settings['project_order'] = Setting::get('bootstrap_theme_project_order', 'default');
        $settings['project_orderby'] = Setting::get('bootstrap_theme_project_orderby', 'default');
        $settings['project_excerpt_length'] = (int) Setting::get('bootstrap_theme_project_excerpt_length', 20);
        $settings['project_excerpt_by'] = Setting::get('bootstrap_theme_project_excerpt_by', 'words');
        $settings['project_readmore_text'] = Setting::get('bootstrap_theme_project_readmore_text', 'اطلاعات بیشتر');
        $settings['project_readmore_icon'] = Setting::get('bootstrap_theme_project_readmore_icon', '');
        $settings['project_hover_icon'] = Setting::get('bootstrap_theme_project_hover_icon', '');
        return $settings;
    }

    /**
     * طبق قانون ۴.۱۰ RULES.md — معادل $rules «پروژه‌ها ‹ تنظیمات بایگانی» (هدف update()).
     */
    private function projectArchiveSettingsRules(): array
    {
        $rules = [];
        $rules['project_module_disabled'] = ['nullable', 'boolean'];
        $rules['project_slug'] = ['nullable', 'string', 'max:200'];
        $rules['project_archive_title'] = ['nullable', 'string', 'max:200'];
        $rules['project_category_slug'] = ['nullable', 'string', 'max:200'];
        $rules['project_category_title'] = ['nullable', 'string', 'max:200'];
        $rules['project_tag_slug'] = ['nullable', 'string', 'max:200'];
        $rules['project_tag_title'] = ['nullable', 'string', 'max:200'];
        $rules['project_title_type'] = ['nullable', 'string', 'in:' . implode(',', self::BLOG_ARCHIVE_TITLE_TYPE_OPTIONS)];
        $rules['project_title_image'] = ['nullable', 'string', 'max:60000'];
        $rules['project_title_shortcode'] = ['nullable', 'string', 'max:20000'];
        $rules['project_title_page'] = ['nullable', 'string', 'max:20'];
        $rules['project_sidebar'] = ['nullable', 'string', 'in:' . implode(',', self::BLOG_ARCHIVE_SIDEBAR_OPTIONS)];
        $rules['project_pattern'] = ['nullable', 'string', 'in:' . implode(',', self::BLOG_ARCHIVE_PATTERN_OPTIONS)];
        $rules['project_archive_description'] = ['nullable', 'string', 'max:2000'];
        $rules['project_archive_description_after'] = ['nullable', 'boolean'];
        $rules['project_placeholder_enabled'] = ['nullable', 'boolean'];
        $rules['project_dual_image_height'] = ['nullable', 'boolean'];
        $rules['project_posts_per_page'] = ['nullable', 'integer', 'min:1', 'max:50'];
        $rules['project_order'] = ['nullable', 'string', 'in:' . implode(',', self::BLOG_SEARCH_SORT_ORDER_OPTIONS)];
        $rules['project_orderby'] = ['nullable', 'string', 'in:' . implode(',', self::PROJECT_ARCHIVE_SORT_BY_OPTIONS)];
        $rules['project_excerpt_length'] = ['nullable', 'integer', 'min:0', 'max:200'];
        $rules['project_excerpt_by'] = ['nullable', 'string', 'in:' . implode(',', self::BLOG_ARCHIVE_EXCERPT_BY_OPTIONS)];
        $rules['project_readmore_text'] = ['nullable', 'string', 'max:100'];
        $rules['project_readmore_icon'] = ['nullable', 'string', 'max:100'];
        $rules['project_hover_icon'] = ['nullable', 'string', 'max:100'];
        return $rules;
    }

    /**
     * طبق قانون ۴.۱۰ RULES.md — منطق واقعیِ ذخیره‌سازی «پروژه‌ها ‹ تنظیمات بایگانی» در update().
     */
    private function applyProjectArchiveSettingsSettings(array $data): void
    {
        if (isset($data['project_module_disabled'])) {
            Setting::set('bootstrap_theme_project_module_disabled', $data['project_module_disabled'] ? '1' : '0');
        }
        if (array_key_exists('project_slug', $data)) {
            Setting::set('bootstrap_theme_project_slug', $data['project_slug']);
        }
        if (array_key_exists('project_archive_title', $data)) {
            Setting::set('bootstrap_theme_project_archive_title', $data['project_archive_title']);
        }
        if (array_key_exists('project_category_slug', $data)) {
            Setting::set('bootstrap_theme_project_category_slug', $data['project_category_slug']);
        }
        if (array_key_exists('project_category_title', $data)) {
            Setting::set('bootstrap_theme_project_category_title', $data['project_category_title']);
        }
        if (array_key_exists('project_tag_slug', $data)) {
            Setting::set('bootstrap_theme_project_tag_slug', $data['project_tag_slug']);
        }
        if (array_key_exists('project_tag_title', $data)) {
            Setting::set('bootstrap_theme_project_tag_title', $data['project_tag_title']);
        }
        if (isset($data['project_title_type'])) {
            Setting::set('bootstrap_theme_project_title_type', $data['project_title_type']);
        }
        foreach (['image', 'shortcode', 'page'] as $bcProjTitleKey) {
            if (array_key_exists('project_title_' . $bcProjTitleKey, $data)) {
                Setting::set('bootstrap_theme_project_title_' . $bcProjTitleKey, (string) $data['project_title_' . $bcProjTitleKey]);
            }
        }
        if (isset($data['project_sidebar'])) {
            Setting::set('bootstrap_theme_project_sidebar', $data['project_sidebar']);
        }
        if (array_key_exists('project_pattern', $data)) {
            Setting::set('bootstrap_theme_project_pattern', $data['project_pattern']);
        }
        if (array_key_exists('project_archive_description', $data)) {
            Setting::set('bootstrap_theme_project_archive_description', $data['project_archive_description']);
        }
        if (isset($data['project_archive_description_after'])) {
            Setting::set('bootstrap_theme_project_archive_description_after', $data['project_archive_description_after'] ? '1' : '0');
        }
        if (isset($data['project_placeholder_enabled'])) {
            Setting::set('bootstrap_theme_project_placeholder_enabled', $data['project_placeholder_enabled'] ? '1' : '0');
        }
        if (isset($data['project_dual_image_height'])) {
            Setting::set('bootstrap_theme_project_dual_image_height', $data['project_dual_image_height'] ? '1' : '0');
        }
        if (isset($data['project_posts_per_page'])) {
            Setting::set('bootstrap_theme_project_posts_per_page', (string) $data['project_posts_per_page']);
        }
        if (isset($data['project_order'])) {
            Setting::set('bootstrap_theme_project_order', $data['project_order']);
        }
        if (isset($data['project_orderby'])) {
            Setting::set('bootstrap_theme_project_orderby', $data['project_orderby']);
        }
        if (isset($data['project_excerpt_length'])) {
            Setting::set('bootstrap_theme_project_excerpt_length', (string) $data['project_excerpt_length']);
        }
        if (isset($data['project_excerpt_by'])) {
            Setting::set('bootstrap_theme_project_excerpt_by', $data['project_excerpt_by']);
        }
        if (array_key_exists('project_readmore_text', $data)) {
            Setting::set('bootstrap_theme_project_readmore_text', $data['project_readmore_text']);
        }
        if (array_key_exists('project_readmore_icon', $data)) {
            Setting::set('bootstrap_theme_project_readmore_icon', $data['project_readmore_icon']);
        }
        if (array_key_exists('project_hover_icon', $data)) {
            Setting::set('bootstrap_theme_project_hover_icon', $data['project_hover_icon']);
        }
    }

    /**
     * طبق قانون ۴.۱۰ RULES.md — معادل $settings «وبلاگ ‹ تنظیمات برای هر نوشته» (هدف edit()).
     * فهرست کامل فایل‌های این بخش: بالای
     * resources/views/admin/themes/bootstrap-customizer/blog-single-settings.blade.php
     */
    private function blogSingleSettingsDefaults(): array
    {
        $settings = [];
        $settings['blog_single_sidebar'] = Setting::get('bootstrap_theme_blog_single_sidebar', 'default');
        $settings['blog_single_features'] = self::decodeArraySetting('bootstrap_theme_blog_single_features', ['featured-image', 'author', 'date', 'categories', 'tags', 'prev-next']);
        $settings['blog_single_title_meta_enabled'] = filter_var(Setting::get('bootstrap_theme_blog_single_title_meta_enabled', false), FILTER_VALIDATE_BOOLEAN);
        $settings['blog_single_meta_block_enabled'] = filter_var(Setting::get('bootstrap_theme_blog_single_meta_block_enabled', false), FILTER_VALIDATE_BOOLEAN);
        $settings['blog_single_related_columns'] = Setting::get('bootstrap_theme_blog_single_related_columns', '3');
        $settings['blog_single_related_image_size'] = Setting::get('bootstrap_theme_blog_single_related_image_size', 'default');
        $settings['blog_single_related_title'] = Setting::get('bootstrap_theme_blog_single_related_title', 'نوشته های مرتبط');
        $settings['blog_single_template'] = Setting::get('bootstrap_theme_blog_single_template', '');
        $settings['blog_single_template_pages'] = module_active('art-mentor')
            ? Page::whereNotIn('slug', ['__header__', '__footer__'])->whereNotNull('config')->orderBy('title')->get(['id', 'title'])
            : collect();
        return $settings;
    }

    /**
     * طبق قانون ۴.۱۰ RULES.md — معادل $rules «وبلاگ ‹ تنظیمات برای هر نوشته» (هدف update()).
     * BLOG_ARCHIVE_SIDEBAR_OPTIONS/BLOG_ARCHIVE_IMAGE_SIZE_OPTIONS/BLOG_SINGLE_RELATED_COLUMNS_OPTIONS
     * چندبخشی‌اند («پروژه‌ها»/«صفحه جستجو»/«تنظیمات بایگانی» هم استفاده می‌کنن) — طبق RULES.md ۴.۱۰.۶
     * دست‌نخورده می‌مونن (همون‌جای قبلی، بالای کلاس).
     */
    private function blogSingleSettingsRules(): array
    {
        $rules = [];
        $rules['blog_single_sidebar'] = ['nullable', 'string', 'in:' . implode(',', self::BLOG_ARCHIVE_SIDEBAR_OPTIONS)];
        $rules['blog_single_features'] = ['nullable', 'array'];
        $rules['blog_single_title_meta_enabled'] = ['nullable', 'boolean'];
        $rules['blog_single_meta_block_enabled'] = ['nullable', 'boolean'];
        $rules['blog_single_related_columns'] = ['nullable', 'string', 'in:' . implode(',', self::BLOG_SINGLE_RELATED_COLUMNS_OPTIONS)];
        $rules['blog_single_related_image_size'] = ['nullable', 'string', 'in:' . implode(',', self::BLOG_ARCHIVE_IMAGE_SIZE_OPTIONS)];
        $rules['blog_single_related_title'] = ['nullable', 'string', 'max:200'];
        $rules['blog_single_template'] = ['nullable', 'string', 'regex:/^(|page:\d+)$/'];
        return $rules;
    }

    /**
     * طبق قانون ۴.۱۰ RULES.md — منطق واقعیِ ذخیره‌سازی «وبلاگ ‹ تنظیمات برای هر نوشته» در update().
     */
    private function applyBlogSingleSettings(array $data): void
    {
        if (isset($data['blog_single_sidebar'])) {
            Setting::set('bootstrap_theme_blog_single_sidebar', $data['blog_single_sidebar']);
        }
        if (isset($data['blog_single_features'])) {
            Setting::set('bootstrap_theme_blog_single_features', json_encode(array_values($data['blog_single_features']), JSON_UNESCAPED_UNICODE));
        }
        if (isset($data['blog_single_title_meta_enabled'])) {
            Setting::set('bootstrap_theme_blog_single_title_meta_enabled', $data['blog_single_title_meta_enabled'] ? '1' : '0');
        }
        if (isset($data['blog_single_meta_block_enabled'])) {
            Setting::set('bootstrap_theme_blog_single_meta_block_enabled', $data['blog_single_meta_block_enabled'] ? '1' : '0');
        }
        if (isset($data['blog_single_related_columns'])) {
            Setting::set('bootstrap_theme_blog_single_related_columns', $data['blog_single_related_columns']);
        }
        if (array_key_exists('blog_single_template', $data)) {
            Setting::set('bootstrap_theme_blog_single_template', $data['blog_single_template'] ?? '');
        }
        if (isset($data['blog_single_related_image_size'])) {
            Setting::set('bootstrap_theme_blog_single_related_image_size', $data['blog_single_related_image_size']);
        }
        if (array_key_exists('blog_single_related_title', $data)) {
            Setting::set('bootstrap_theme_blog_single_related_title', $data['blog_single_related_title']);
        }
    }

    /**
     * طبق قانون ۴.۱۰ RULES.md — معادل $settings «پروژه‌ها ‹ تنظیمات برای هر نوشته» (هدف edit()).
     * عیناً معماری «وبلاگ ‹ تنظیمات برای هر نوشته»، با ۲ تفاوت طبق عکس مرجع کاربر: «منبع» از
     * لیست ویژگی‌ها حذفه (۷ نه ۸ آیتم)، و بخش «نوشته‌های مرتبط» فیلد «اندازه تصاویر» نداره.
     * فهرست کامل فایل‌های این بخش: بالای
     * resources/views/admin/themes/bootstrap-customizer/project-single-settings.blade.php
     */
    private function projectSingleSettingsDefaults(): array
    {
        $settings = [];
        $settings['project_single_sidebar'] = Setting::get('bootstrap_theme_project_single_sidebar', 'default');
        // 🐛 رفع شد: پیش‌فرض قبلاً فقط ['date', 'categories', 'tags'] بود، ولی 'author'/'featured-image'/
        // 'prev-next' در رندر واقعی (projects/show.blade.php) هیچ‌وقت toggle نمی‌شدن — همیشه نشون داده
        // می‌شدن، مستقل از این پیش‌فرض. با رفع آن باگ (فعال‌سازی toggle واقعی برای این سه مورد)، این
        // پیش‌فرض هم باید همین سه را شامل شود تا رفتار بصری نصب‌های بدون Setting ذخیره‌شده دقیقاً مثل
        // قبل بماند (RULES.md ۴.۱۰: جداسازی/باگ‌فیکس رفتار موجود را عوض نمی‌کند).
        $settings['project_single_features'] = self::decodeArraySetting('bootstrap_theme_project_single_features', ['date', 'categories', 'tags', 'author', 'featured-image', 'prev-next']);
        $settings['project_single_title_meta_enabled'] = filter_var(Setting::get('bootstrap_theme_project_single_title_meta_enabled', false), FILTER_VALIDATE_BOOLEAN);
        $settings['project_single_meta_block_enabled'] = filter_var(Setting::get('bootstrap_theme_project_single_meta_block_enabled', false), FILTER_VALIDATE_BOOLEAN);
        $settings['project_single_related_columns'] = Setting::get('bootstrap_theme_project_single_related_columns', '3');
        $settings['project_single_related_title'] = Setting::get('bootstrap_theme_project_single_related_title', 'پروژه های مرتبط');
        return $settings;
    }

    /**
     * طبق قانون ۴.۱۰ RULES.md — معادل $rules «پروژه‌ها ‹ تنظیمات برای هر نوشته» (هدف update()).
     * BLOG_ARCHIVE_SIDEBAR_OPTIONS/BLOG_SINGLE_RELATED_COLUMNS_OPTIONS چندبخشی‌اند («وبلاگ ‹
     * تنظیمات برای هر نوشته» هم استفاده می‌کنه) — طبق RULES.md ۴.۱۰.۶ دست‌نخورده می‌مونن
     * (همون‌جای قبلی، بالای کلاس).
     */
    private function projectSingleSettingsRules(): array
    {
        $rules = [];
        $rules['project_single_sidebar'] = ['nullable', 'string', 'in:' . implode(',', self::BLOG_ARCHIVE_SIDEBAR_OPTIONS)];
        $rules['project_single_features'] = ['nullable', 'array'];
        $rules['project_single_title_meta_enabled'] = ['nullable', 'boolean'];
        $rules['project_single_meta_block_enabled'] = ['nullable', 'boolean'];
        $rules['project_single_related_columns'] = ['nullable', 'string', 'in:' . implode(',', self::BLOG_SINGLE_RELATED_COLUMNS_OPTIONS)];
        $rules['project_single_related_title'] = ['nullable', 'string', 'max:200'];
        return $rules;
    }

    /**
     * طبق قانون ۴.۱۰ RULES.md — منطق واقعیِ ذخیره‌سازی «پروژه‌ها ‹ تنظیمات برای هر نوشته» در update().
     */
    private function applyProjectSingleSettings(array $data): void
    {
        if (isset($data['project_single_sidebar'])) {
            Setting::set('bootstrap_theme_project_single_sidebar', $data['project_single_sidebar']);
        }
        if (isset($data['project_single_features'])) {
            Setting::set('bootstrap_theme_project_single_features', json_encode(array_values($data['project_single_features']), JSON_UNESCAPED_UNICODE));
        }
        if (isset($data['project_single_title_meta_enabled'])) {
            Setting::set('bootstrap_theme_project_single_title_meta_enabled', $data['project_single_title_meta_enabled'] ? '1' : '0');
        }
        if (isset($data['project_single_meta_block_enabled'])) {
            Setting::set('bootstrap_theme_project_single_meta_block_enabled', $data['project_single_meta_block_enabled'] ? '1' : '0');
        }
        if (isset($data['project_single_related_columns'])) {
            Setting::set('bootstrap_theme_project_single_related_columns', $data['project_single_related_columns']);
        }
        if (array_key_exists('project_single_related_title', $data)) {
            Setting::set('bootstrap_theme_project_single_related_title', $data['project_single_related_title']);
        }
    }

    /**
     * طبق قانون ۴.۱۰ RULES.md — معادل $settings «پروژه‌ها ‹ طرح‌ها برای هر نوشته» (هدف edit()).
     * فقط توگل مادر «طرح نوشته‌های تکی»؛ ۲۰ کلید project_single_*_style از قبل در GSE_STYLE_KEYS
     * مشترک کنترلر ذخیره/بازخوانی می‌شن (طبق RULES.md ۴.۱۰.۶ دست‌نخورده موندن). فهرست کامل فایل‌های
     * این بخش: بالای resources/views/admin/themes/bootstrap-customizer/project-single-styling.blade.php
     */
    private function projectSingleStylingDefaults(): array
    {
        $settings = [];
        $settings['project_single_style_enabled'] = filter_var(Setting::get('bootstrap_theme_project_single_style_enabled', false), FILTER_VALIDATE_BOOLEAN);
        return $settings;
    }

    /**
     * طبق قانون ۴.۱۰ RULES.md — معادل $rules «پروژه‌ها ‹ طرح‌ها برای هر نوشته» (هدف update()).
     */
    private function projectSingleStylingRules(): array
    {
        $rules = [];
        $rules['project_single_style_enabled'] = ['nullable', 'boolean'];
        return $rules;
    }

    /**
     * طبق قانون ۴.۱۰ RULES.md — منطق واقعیِ ذخیره‌سازی «پروژه‌ها ‹ طرح‌ها برای هر نوشته» در update().
     */
    private function applyProjectSingleStyling(array $data): void
    {
        if (isset($data['project_single_style_enabled'])) {
            Setting::set('bootstrap_theme_project_single_style_enabled', $data['project_single_style_enabled'] ? '1' : '0');
        }
    }

    /**
     * طبق قانون ۴.۱۰ RULES.md — معادل $settings «وبلاگ ‹ صفحه جستجو» (هدف edit()).
     * فهرست کامل فایل‌های این بخش: بالای
     * resources/views/admin/themes/bootstrap-customizer/blog-search.blade.php
     */
    private function blogSearchDefaults(): array
    {
        $settings = [];
        $settings['blog_search_sidebar'] = Setting::get('bootstrap_theme_blog_search_sidebar', 'default');
        $settings['blog_search_title_prefix'] = Setting::get('bootstrap_theme_blog_search_title_prefix', 'نتایج جستجو برای');
        $settings['blog_search_post_types'] = Setting::get('bootstrap_theme_blog_search_post_types', '');
        $settings['blog_search_posts_per_page'] = (int) Setting::get('bootstrap_theme_blog_search_posts_per_page', 4);
        $settings['blog_search_sort_order'] = Setting::get('bootstrap_theme_blog_search_sort_order', 'default');
        $settings['blog_search_sort_by'] = Setting::get('bootstrap_theme_blog_search_sort_by', 'default');
        return $settings;
    }

    /**
     * طبق قانون ۴.۱۰ RULES.md — معادل $rules «وبلاگ ‹ صفحه جستجو» (هدف update()).
     * BLOG_ARCHIVE_SIDEBAR_OPTIONS با «وبلاگ ‹ تنظیمات بایگانی»/«وبلاگ ‹ تنظیمات برای هر نوشته»/
     * «پروژه‌ها»/«فروشگاه ‹ تنظیمات بایگانی» مشترک است — طبق RULES.md ۴.۱۰.۶ دست‌نخورده می‌ماند
     * (همون‌جای قبلی، بالای کلاس).
     */
    private function blogSearchRules(): array
    {
        $rules = [];
        $rules['blog_search_sidebar'] = ['nullable', 'string', 'in:' . implode(',', self::BLOG_ARCHIVE_SIDEBAR_OPTIONS)];
        $rules['blog_search_title_prefix'] = ['nullable', 'string', 'max:200'];
        $rules['blog_search_post_types'] = ['nullable', 'string', 'max:500'];
        $rules['blog_search_posts_per_page'] = ['nullable', 'integer', 'min:1', 'max:50'];
        $rules['blog_search_sort_order'] = ['nullable', 'string', 'in:' . implode(',', self::BLOG_SEARCH_SORT_ORDER_OPTIONS)];
        $rules['blog_search_sort_by'] = ['nullable', 'string', 'in:' . implode(',', self::BLOG_SEARCH_SORT_BY_OPTIONS)];
        return $rules;
    }

    /**
     * طبق قانون ۴.۱۰ RULES.md — منطق واقعیِ ذخیره‌سازی «وبلاگ ‹ صفحه جستجو» در update().
     */
    private function applyBlogSearchSettings(array $data): void
    {
        if (isset($data['blog_search_sidebar'])) {
            Setting::set('bootstrap_theme_blog_search_sidebar', $data['blog_search_sidebar']);
        }
        if (array_key_exists('blog_search_title_prefix', $data)) {
            Setting::set('bootstrap_theme_blog_search_title_prefix', $data['blog_search_title_prefix']);
        }
        if (array_key_exists('blog_search_post_types', $data)) {
            Setting::set('bootstrap_theme_blog_search_post_types', $data['blog_search_post_types']);
        }
        if (isset($data['blog_search_posts_per_page'])) {
            Setting::set('bootstrap_theme_blog_search_posts_per_page', (string) $data['blog_search_posts_per_page']);
        }
        if (isset($data['blog_search_sort_order'])) {
            Setting::set('bootstrap_theme_blog_search_sort_order', $data['blog_search_sort_order']);
        }
        if (isset($data['blog_search_sort_by'])) {
            Setting::set('bootstrap_theme_blog_search_sort_by', $data['blog_search_sort_by']);
        }
    }
}
