{{--
    اتصال ویرایشگر Jodit به کتابخانه‌ی رسانه — ۲۰۲۶-۱۲-۰۳.

    ── مسئله ───────────────────────────────────────────────────────────────────
    هر شش فرم نوشته/برگه/محصول با `uploader: { insertImageAsBase64URI: true }`
    ساخته می‌شدند: هر تصویری که داخل متن آپلود/کشیده/پیست می‌شد به‌صورت
    `<img src="data:image/png;base64,...">` **داخل ستون content دیتابیس** ذخیره
    می‌شد. یعنی تصویر نه فایل مستقلی داشت، نه آدرسی که گوگل ایندکس کند، نه کشِ
    مرورگر، نه `srcset`/`width`/`height` (چون `App\Support\ContentImages` عمداً
    به `data:` دست نمی‌زند — ابعادش را نمی‌داند)، و حجم HTML صفحه چند برابر
    می‌شد. دقیقاً همان چیزی که کاربر گزارش کرد: «به سئو آسیب می‌زند».

    ── راه‌حل ──────────────────────────────────────────────────────────────────
    ۱. `window.ArtaJodit.uploader` — آپلود واقعی روی سرور (همان endpoint
       `admin.media.store` که پیکر مشترک رسانه هم از آن استفاده می‌کند)، پس
       کشیدن/پیست‌کردن تصویر هم فایل می‌سازد نه base64. نتیجه در ویرایشگر یک
       `<img src="/storage/uploads/...">` ساده است؛ `width/height/srcset/lazy`
       را `ContentImages::optimize()` لحظه‌ی رندر اضافه می‌کند (صفت دستی را
       هرگز بازنویسی نمی‌کند، پس این‌جا عمداً هیچ `width` اینلاین نمی‌گذاریم —
       برخلاف `defaultHandlerSuccess` پیش‌فرض Jodit که `width: 300px` می‌چسباند).
    ۲. دکمه‌ی `artaImage` — جای دکمه‌ی `image` خود Jodit (پاپ‌آپ «Drop image or
       click») می‌نشیند و همان **پیکر مشترک رسانه**ی پنل را باز می‌کند
       (`admin.partials._media-picker`): هم کتابخانه‌ی رسانه‌ی موجود، هم آپلود
       جدید — خواسته‌ی صریح کاربر.

    آدرس درج‌شده عمداً **ریشه‌نسبی** (`/storage/...`) است نه کامل: محتوا با
    تغییر دامنه/طرح (http↔https) نمی‌شکند. `ImageAttrs::relativePath()` هر دو
    شکل را می‌فهمد، ولی ذخیره‌ی نسبی امن‌تر است.

    این فایل از `_jodit-assets.blade.php` لود می‌شود (یعنی هر شش فرم)، بلافاصله
    بعد از `jodit.min.js` و قبل از `Jodit.make(...)` که در `@push('scripts')` است.
--}}
<script>
(function () {
    if (typeof Jodit === 'undefined') { return; }

    var UPLOAD_URL = @json(route('admin.media.store'));
    var FOLDER     = 'content';

    /** توکن CSRF از متای layout ادمین. */
    function csrfToken() {
        var meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.content : '';
    }

    /** آدرس کامل همین سایت ⇒ ریشه‌نسبی؛ آدرس بیرونی ⇒ دست‌نخورده. */
    function relativeUrl(url) {
        var u = String(url || '');
        if (u.indexOf(window.location.origin + '/') === 0) {
            return u.slice(window.location.origin.length);
        }
        return u;
    }

    /** تگ img مینیمال — بدون width اینلاین (ر.ک. توضیح بالای فایل). */
    function imgTag(url) {
        return '<img src="' + relativeUrl(url).replace(/"/g, '&quot;') + '" alt="">';
    }

    window.ArtaJodit = {
        imgTag: imgTag,
        uploadFolder: FOLDER,

        /** پیکربندی uploader — در هر شش فرم به‌جای insertImageAsBase64URI. */
        uploader: {
            url: UPLOAD_URL,
            insertImageAsBase64URI: false,
            imagesExtensions: ['jpg', 'jpeg', 'png', 'gif', 'webp'],
            method: 'POST',
            format: 'json',
            withCredentials: true,
            headers: { 'X-CSRF-TOKEN': csrfToken(), 'Accept': 'application/json' },
            data: { folder: FOLDER },

            isSuccess: function (resp) {
                return !!(resp && resp.success);
            },

            getMessage: function (resp) {
                if (resp && resp.message) { return resp.message; }
                if (resp && resp.errors) {
                    var first = Object.keys(resp.errors)[0];
                    if (first) { return [].concat(resp.errors[first])[0]; }
                }
                return 'آپلود تصویر ناموفق بود.';
            },

            // پاسخ MediaController::store — تکی (`url`) یا چندتایی (`files`).
            process: function (resp) {
                var files = (resp && resp.files && resp.files.length)
                    ? resp.files
                    : ((resp && resp.url) ? [resp.url] : []);

                return {
                    files: files,
                    isImages: files.map(function () { return true; }),
                    baseurl: '',
                    path: '',
                    error: 0,
                    msg: ''
                };
            },

            defaultHandlerSuccess: function (data) {
                var editor = this.j || this;
                (data.files || []).forEach(function (url) {
                    editor.s.insertHTML(imgTag(url));
                });
            },

            error: function (e) {
                this.j.e.fire('errorMessage', (e && e.message) ? e.message : 'آپلود تصویر ناموفق بود.', 'error', 4000);
            }
        }
    };

    /**
     * دکمه‌ی «درج تصویر» — پیکر مشترک رسانه را باز می‌کند.
     *
     * انتخاب ویرایشگر با `s.save()` به‌شکل نشانه‌ی DOM ذخیره می‌شود چون مودال
     * پیکر فوکوس را می‌گیرد و بدون آن تصویر ته متن می‌افتد.
     */
    Jodit.defaultOptions.controls.artaImage = {
        name: 'artaImage',
        icon: 'image',
        tooltip: 'درج تصویر از رسانه',
        exec: function (editor) {
            if (typeof window.openMediaPicker !== 'function') { return; }

            editor.s.focus();
            editor.s.save();

            window.openMediaPicker({
                folder: FOLDER,
                multiple: true,
                type: 'image',
                onSelect: function (files) {
                    var list = Array.isArray(files) ? files : [files];
                    editor.s.focus();
                    editor.s.restore();
                    list.forEach(function (file) {
                        editor.s.insertHTML(imgTag(file.url));
                    });
                }
            });
        }
    };
})();
</script>
