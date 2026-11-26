{{--
    کمکی مشترک برای ارسال POST/DELETE از داخل جعبه‌هایی که **درون فرم اصلیِ** یک رکورد رندر
    می‌شوند (جعبه‌ی ترجمه‌ی محتوا، کارت زبان منو/ابزارک): HTML تودرتو کردن <form> را نمی‌دهد،
    پس فرم موقت در سطح <body> ساخته و ارسال می‌شود. همان الگوی «deletePostForm» فرم نوشته.
--}}
@once
@push('scripts')
<script>
    /**
     * @param {string} url
     * @param {string|null} method  مثل 'DELETE' (برای POST خالی بگذارید)
     * @param {Object<string,string>|null} fields  فیلدهای اضافه‌ی فرم
     */
    function artaTranslationPost(url, method, fields) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = url;
        form.style.display = 'none';

        const add = (name, value) => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = name;
            input.value = value;
            form.appendChild(input);
        };

        add('_token', document.querySelector('meta[name="csrf-token"]')?.content
            || document.querySelector('input[name="_token"]')?.value || '');

        if (method) {
            add('_method', method);
        }
        Object.entries(fields || {}).forEach(([name, value]) => add(name, value));

        document.body.appendChild(form);
        form.submit();
    }
</script>
@endpush
@endonce
