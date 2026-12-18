@once
    <link rel="stylesheet" href="{{ asset('vendor/jodit/jodit.min.css') }}">
    <script src="{{ asset('vendor/jodit/jodit.min.js') }}" defer></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const editor = document.querySelector('#academy-course');

            const initializeEditors = (scope) => {
                if (!window.Jodit) return;

                scope.querySelectorAll('textarea[data-academy-rich]').forEach((textarea) => {
                    if (textarea.dataset.initialized || textarea.closest('details:not([open])')) return;

                    const jodit = Jodit.make(textarea, {
                        direction: 'rtl',
                        height: textarea.rows <= 2 ? 140 : 230,
                        buttons: 'paragraph,bold,italic,underline,strikethrough,ul,ol,link,table,undo,redo',
                        showCharsCounter: false,
                        showWordsCounter: false,
                        showXPathInStatusbar: false,
                    });
                    textarea.dataset.initialized = 'true';
                    const initialValue = jodit.value;
                    textarea.form.addEventListener('submit', () => {
                        const value = jodit.value;
                        // Keep the original stored representation when only other fields changed.
                        if (value === initialValue && !textarea.hasAttribute('data-academy-retry')) {
                            textarea.disabled = true;
                        } else {
                            textarea.value = value;
                        }
                    });
                });
            };

            editor.addEventListener('toggle', (event) => {
                if (event.target instanceof HTMLDetailsElement && event.target.open) initializeEditors(event.target);
            }, true);
            initializeEditors(editor);

            editor.querySelectorAll('[data-academy-image]').forEach((group) => {
                const button = group.querySelector('[data-academy-image-picker]');
                button.addEventListener('click', () => window.openMediaPicker({
                    folder: 'academy',
                    type: 'raster-image',
                    onSelect: (file) => {
                        group.querySelector('input').value = file.path;
                        const preview = group.querySelector('img');
                        preview.src = file.url;
                        preview.hidden = false;
                    },
                }));
            });

            editor.querySelectorAll('[data-academy-media]').forEach((group) => {
                const source = group.querySelector('select');
                const type = source.form.elements.type;
                const sync = () => {
                    const upload = source.querySelector('option[value="upload"]');
                    upload.disabled = !!type && type.value !== 'video';
                    if (upload.disabled && source.value === 'upload') source.value = 'keep';

                    group.querySelectorAll('[data-academy-source]').forEach((row) => {
                        const visible = row.dataset.academySource === source.value;
                        const input = row.querySelector('input');
                        row.hidden = !visible;
                        input.disabled = !visible;
                        input.required = visible;
                    });
                    group.querySelectorAll('[data-academy-current]').forEach((row) => {
                        row.hidden = source.value !== 'keep';
                    });
                };

                source.addEventListener('change', sync);
                type?.addEventListener('change', sync);
                sync();
            });
        });
    </script>
@endonce
