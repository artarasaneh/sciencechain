<?php

/**
 * پیام‌های اعتبارسنجی فارسی — ۲۰۲۶-۱۱-۲۶.
 *
 * چرا ساخته شد: این فایل اصلاً وجود نداشت (باگ باز از ۲۰۲۶-۱۰-۱۳)، پس لاراول به پیام‌های
 * انگلیسیِ پیش‌فرضِ خودش برمی‌گشت و مدیر سایت در فرم‌های پنل «The title field is required.»
 * می‌دید. با ماژول چندزبانگی این مهم‌تر هم شد: هر زبان باید فایل پیام خودش را داشته باشد
 * (`lang/en/...` لازم نیست — نسخه‌ی انگلیسیِ خودِ لاراول همان است).
 *
 * فهرست کلیدها دقیقاً هم‌اندازه‌ی
 * `vendor/laravel/framework/src/Illuminate/Translation/lang/en/validation.php` لاراول ۱۱ است؛
 * با ارتقای لاراول، کلیدهای تازه را از همان فایل اضافه کنید (کلید نبودن = برگشت به انگلیسی).
 *
 * `attributes` نام فارسی فیلدهای پرکاربرد این پروژه است تا پیام‌ها طبیعی خوانده شوند
 * («فیلد عنوان الزامی است» نه «فیلد title الزامی است»).
 */

return [

    'accepted' => 'فیلد :attribute باید پذیرفته شود.',
    'accepted_if' => 'فیلد :attribute وقتی :other برابر :value است باید پذیرفته شود.',
    'active_url' => 'فیلد :attribute باید یک آدرس معتبر باشد.',
    'after' => 'فیلد :attribute باید تاریخی بعد از :date باشد.',
    'after_or_equal' => 'فیلد :attribute باید تاریخی برابر یا بعد از :date باشد.',
    'alpha' => 'فیلد :attribute باید فقط شامل حروف باشد.',
    'alpha_dash' => 'فیلد :attribute باید فقط شامل حروف، عدد، خط تیره و زیرخط باشد.',
    'alpha_num' => 'فیلد :attribute باید فقط شامل حروف و عدد باشد.',
    'array' => 'فیلد :attribute باید یک آرایه باشد.',
    'ascii' => 'فیلد :attribute باید فقط شامل حروف و نمادهای تک‌بایتی باشد.',
    'before' => 'فیلد :attribute باید تاریخی قبل از :date باشد.',
    'before_or_equal' => 'فیلد :attribute باید تاریخی برابر یا قبل از :date باشد.',
    'between' => [
        'array' => 'فیلد :attribute باید بین :min تا :max آیتم داشته باشد.',
        'file' => 'حجم فیلد :attribute باید بین :min تا :max کیلوبایت باشد.',
        'numeric' => 'فیلد :attribute باید بین :min تا :max باشد.',
        'string' => 'طول فیلد :attribute باید بین :min تا :max نویسه باشد.',
    ],
    'boolean' => 'فیلد :attribute باید درست یا نادرست باشد.',
    'can' => 'فیلد :attribute شامل مقداری غیرمجاز است.',
    'confirmed' => 'تکرار فیلد :attribute با خودش یکی نیست.',
    'contains' => 'فیلد :attribute مقدار لازم را ندارد.',
    'current_password' => 'رمز عبور درست نیست.',
    'date' => 'فیلد :attribute باید یک تاریخ معتبر باشد.',
    'date_equals' => 'فیلد :attribute باید تاریخی برابر :date باشد.',
    'date_format' => 'فیلد :attribute باید با قالب :format بخواند.',
    'decimal' => 'فیلد :attribute باید :decimal رقم اعشار داشته باشد.',
    'declined' => 'فیلد :attribute باید رد شود.',
    'declined_if' => 'فیلد :attribute وقتی :other برابر :value است باید رد شود.',
    'different' => 'فیلد :attribute و :other باید متفاوت باشند.',
    'digits' => 'فیلد :attribute باید :digits رقم باشد.',
    'digits_between' => 'فیلد :attribute باید بین :min تا :max رقم باشد.',
    'dimensions' => 'ابعاد تصویر فیلد :attribute مجاز نیست.',
    'distinct' => 'فیلد :attribute مقدار تکراری دارد.',
    'doesnt_end_with' => 'فیلد :attribute نباید با یکی از این‌ها تمام شود: :values.',
    'doesnt_start_with' => 'فیلد :attribute نباید با یکی از این‌ها شروع شود: :values.',
    'email' => 'فیلد :attribute باید یک نشانی ایمیل معتبر باشد.',
    'ends_with' => 'فیلد :attribute باید با یکی از این‌ها تمام شود: :values.',
    'enum' => 'مقدار انتخاب‌شده برای :attribute معتبر نیست.',
    'exists' => 'مقدار انتخاب‌شده برای :attribute معتبر نیست.',
    'extensions' => 'فیلد :attribute باید یکی از این پسوندها را داشته باشد: :values.',
    'file' => 'فیلد :attribute باید یک فایل باشد.',
    'filled' => 'فیلد :attribute نباید خالی باشد.',
    'gt' => [
        'array' => 'فیلد :attribute باید بیش از :value آیتم داشته باشد.',
        'file' => 'حجم فیلد :attribute باید بیشتر از :value کیلوبایت باشد.',
        'numeric' => 'فیلد :attribute باید بزرگ‌تر از :value باشد.',
        'string' => 'طول فیلد :attribute باید بیشتر از :value نویسه باشد.',
    ],
    'gte' => [
        'array' => 'فیلد :attribute باید :value آیتم یا بیشتر داشته باشد.',
        'file' => 'حجم فیلد :attribute باید :value کیلوبایت یا بیشتر باشد.',
        'numeric' => 'فیلد :attribute باید بزرگ‌تر یا برابر :value باشد.',
        'string' => 'طول فیلد :attribute باید :value نویسه یا بیشتر باشد.',
    ],
    'hex_color' => 'فیلد :attribute باید یک رنگ معتبر (hex) باشد.',
    'image' => 'فیلد :attribute باید یک تصویر باشد.',
    'in' => 'مقدار انتخاب‌شده برای :attribute معتبر نیست.',
    'in_array' => 'فیلد :attribute در :other وجود ندارد.',
    'integer' => 'فیلد :attribute باید عدد صحیح باشد.',
    'ip' => 'فیلد :attribute باید یک نشانی IP معتبر باشد.',
    'ipv4' => 'فیلد :attribute باید یک نشانی IPv4 معتبر باشد.',
    'ipv6' => 'فیلد :attribute باید یک نشانی IPv6 معتبر باشد.',
    'json' => 'فیلد :attribute باید یک رشته‌ی JSON معتبر باشد.',
    'list' => 'فیلد :attribute باید یک فهرست باشد.',
    'lowercase' => 'فیلد :attribute باید با حروف کوچک باشد.',
    'lt' => [
        'array' => 'فیلد :attribute باید کمتر از :value آیتم داشته باشد.',
        'file' => 'حجم فیلد :attribute باید کمتر از :value کیلوبایت باشد.',
        'numeric' => 'فیلد :attribute باید کوچک‌تر از :value باشد.',
        'string' => 'طول فیلد :attribute باید کمتر از :value نویسه باشد.',
    ],
    'lte' => [
        'array' => 'فیلد :attribute نباید بیش از :value آیتم داشته باشد.',
        'file' => 'حجم فیلد :attribute باید :value کیلوبایت یا کمتر باشد.',
        'numeric' => 'فیلد :attribute باید کوچک‌تر یا برابر :value باشد.',
        'string' => 'طول فیلد :attribute باید :value نویسه یا کمتر باشد.',
    ],
    'mac_address' => 'فیلد :attribute باید یک نشانی MAC معتبر باشد.',
    'max' => [
        'array' => 'فیلد :attribute نباید بیش از :max آیتم داشته باشد.',
        'file' => 'حجم فیلد :attribute نباید بیشتر از :max کیلوبایت باشد.',
        'numeric' => 'فیلد :attribute نباید بزرگ‌تر از :max باشد.',
        'string' => 'طول فیلد :attribute نباید بیشتر از :max نویسه باشد.',
    ],
    'max_digits' => 'فیلد :attribute نباید بیش از :max رقم داشته باشد.',
    'mimes' => 'فیلد :attribute باید فایلی از نوع :values باشد.',
    'mimetypes' => 'فیلد :attribute باید فایلی از نوع :values باشد.',
    'min' => [
        'array' => 'فیلد :attribute باید دست‌کم :min آیتم داشته باشد.',
        'file' => 'حجم فیلد :attribute باید دست‌کم :min کیلوبایت باشد.',
        'numeric' => 'فیلد :attribute باید دست‌کم :min باشد.',
        'string' => 'طول فیلد :attribute باید دست‌کم :min نویسه باشد.',
    ],
    'min_digits' => 'فیلد :attribute باید دست‌کم :min رقم داشته باشد.',
    'missing' => 'فیلد :attribute نباید فرستاده شود.',
    'missing_if' => 'فیلد :attribute وقتی :other برابر :value است نباید فرستاده شود.',
    'missing_unless' => 'فیلد :attribute جز وقتی :other برابر :value است نباید فرستاده شود.',
    'missing_with' => 'فیلد :attribute وقتی :values هست نباید فرستاده شود.',
    'missing_with_all' => 'فیلد :attribute وقتی همه‌ی :values هستند نباید فرستاده شود.',
    'multiple_of' => 'فیلد :attribute باید مضربی از :value باشد.',
    'not_in' => 'مقدار انتخاب‌شده برای :attribute معتبر نیست.',
    'not_regex' => 'قالب فیلد :attribute معتبر نیست.',
    'numeric' => 'فیلد :attribute باید عدد باشد.',
    'password' => [
        'letters' => 'فیلد :attribute باید دست‌کم یک حرف داشته باشد.',
        'mixed' => 'فیلد :attribute باید دست‌کم یک حرف بزرگ و یک حرف کوچک داشته باشد.',
        'numbers' => 'فیلد :attribute باید دست‌کم یک عدد داشته باشد.',
        'symbols' => 'فیلد :attribute باید دست‌کم یک نماد داشته باشد.',
        'uncompromised' => 'فیلد :attribute در یک نشت اطلاعات دیده شده است؛ مقدار دیگری انتخاب کنید.',
    ],
    'present' => 'فیلد :attribute باید فرستاده شود.',
    'present_if' => 'فیلد :attribute وقتی :other برابر :value است باید فرستاده شود.',
    'present_unless' => 'فیلد :attribute جز وقتی :other برابر :value است باید فرستاده شود.',
    'present_with' => 'فیلد :attribute وقتی :values هست باید فرستاده شود.',
    'present_with_all' => 'فیلد :attribute وقتی همه‌ی :values هستند باید فرستاده شود.',
    'prohibited' => 'فیلد :attribute مجاز نیست.',
    'prohibited_if' => 'فیلد :attribute وقتی :other برابر :value است مجاز نیست.',
    'prohibited_if_accepted' => 'فیلد :attribute وقتی :other پذیرفته شده است مجاز نیست.',
    'prohibited_if_declined' => 'فیلد :attribute وقتی :other رد شده است مجاز نیست.',
    'prohibited_unless' => 'فیلد :attribute جز وقتی :other یکی از :values باشد مجاز نیست.',
    'prohibits' => 'فیلد :attribute باعث می‌شود :other مجاز نباشد.',
    'regex' => 'قالب فیلد :attribute معتبر نیست.',
    'required' => 'فیلد :attribute الزامی است.',
    'required_array_keys' => 'فیلد :attribute باید شامل این کلیدها باشد: :values.',
    'required_if' => 'فیلد :attribute وقتی :other برابر :value است الزامی است.',
    'required_if_accepted' => 'فیلد :attribute وقتی :other پذیرفته شده است الزامی است.',
    'required_if_declined' => 'فیلد :attribute وقتی :other رد شده است الزامی است.',
    'required_unless' => 'فیلد :attribute جز وقتی :other یکی از :values باشد الزامی است.',
    'required_with' => 'فیلد :attribute وقتی :values هست الزامی است.',
    'required_with_all' => 'فیلد :attribute وقتی همه‌ی :values هستند الزامی است.',
    'required_without' => 'فیلد :attribute وقتی :values نیست الزامی است.',
    'required_without_all' => 'فیلد :attribute وقتی هیچ‌کدام از :values نیستند الزامی است.',
    'same' => 'فیلد :attribute و :other باید یکی باشند.',
    'size' => [
        'array' => 'فیلد :attribute باید :size آیتم داشته باشد.',
        'file' => 'حجم فیلد :attribute باید :size کیلوبایت باشد.',
        'numeric' => 'فیلد :attribute باید برابر :size باشد.',
        'string' => 'طول فیلد :attribute باید :size نویسه باشد.',
    ],
    'starts_with' => 'فیلد :attribute باید با یکی از این‌ها شروع شود: :values.',
    'string' => 'فیلد :attribute باید متن باشد.',
    'timezone' => 'فیلد :attribute باید یک منطقه‌ی زمانی معتبر باشد.',
    'unique' => 'این :attribute قبلاً ثبت شده است.',
    'uploaded' => 'بارگذاری فیلد :attribute انجام نشد.',
    'uppercase' => 'فیلد :attribute باید با حروف بزرگ باشد.',
    'url' => 'فیلد :attribute باید یک آدرس معتبر باشد.',
    'ulid' => 'فیلد :attribute باید یک ULID معتبر باشد.',
    'uuid' => 'فیلد :attribute باید یک UUID معتبر باشد.',

    /*
    |--------------------------------------------------------------------------
    | پیام‌های اختصاصی هر فیلد
    |--------------------------------------------------------------------------
    |
    | قالب: 'نام-فیلد.نام-قانون' => 'پیام'. برای پیام‌هایی که فقط در یک فرم معنی دارند،
    | به‌جای این فایل از آرگومان سوم `validate()` در همان کنترلر استفاده کنید.
    |
    */

    'custom' => [
        'attribute-name' => [
            'rule-name' => 'پیام دلخواه',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | نام فارسی فیلدها
    |--------------------------------------------------------------------------
    |
    | فیلدهای پرکاربرد فرم‌های این پروژه (نوشته، برگه، محصول، دسته، ابزارک، تنظیمات).
    | فیلد تازه‌ای که به فرم‌ها اضافه می‌شود، یک ردیف اینجا هم بگیرد.
    |
    */

    'attributes' => [
        'barcode' => 'بارکد',
        'brand_id' => 'برند',
        'category_id' => 'دسته‌بندی',
        'category_ids' => 'دسته‌بندی‌ها',
        'code' => 'کد',
        'compare_price' => 'قیمت پیش از تخفیف',
        'content' => 'محتوا',
        'cost_price' => 'قیمت تمام‌شده',
        'description' => 'توضیحات',
        'direction' => 'جهت نوشتار',
        'email' => 'ایمیل',
        'excerpt' => 'چکیده',
        'featured_image' => 'تصویر شاخص',
        'flag' => 'پرچم',
        'hreflang' => 'hreflang',
        'images' => 'تصاویر',
        'is_active' => 'فعال بودن',
        'is_commentable' => 'امکان دیدگاه',
        'is_downloadable' => 'دانلودی بودن',
        'is_featured' => 'ویژه بودن',
        'items' => 'آیتم‌ها',
        'label' => 'برچسب',
        'locale' => 'لوکال',
        'location' => 'موقعیت',
        'manage_stock' => 'مدیریت موجودی',
        'meta_description' => 'توضیحات سئو',
        'meta_keywords' => 'کلمات کلیدی سئو',
        'meta_title' => 'عنوان سئو',
        'name' => 'نام',
        'native_name' => 'نام بومی',
        'order' => 'ترتیب',
        'order_column' => 'ترتیب',
        'parent_id' => 'والد',
        'password' => 'رمز عبور',
        'password_confirmation' => 'تکرار رمز عبور',
        'price' => 'قیمت',
        'published_at' => 'تاریخ انتشار',
        'scheduled_at' => 'زمان‌بندی انتشار',
        'settings' => 'تنظیمات',
        'short_description' => 'توضیح کوتاه',
        'sku' => 'کد کالا',
        'slug' => 'نامک',
        'status' => 'وضعیت',
        'stock' => 'موجودی',
        'stock_status' => 'وضعیت موجودی',
        'tag_names' => 'برچسب‌ها',
        'tags' => 'برچسب‌ها',
        'target' => 'نحوه‌ی باز شدن',
        'template' => 'قالب',
        'title' => 'عنوان',
        'type' => 'نوع',
        'url' => 'آدرس',
        'url_prefix' => 'پیشوند آدرس',
        'user_id' => 'کاربر',
        'variations' => 'متغیرها',
        'weight' => 'وزن',
    ],

];
