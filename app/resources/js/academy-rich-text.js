let editorScript;
let observer;
const mounted = new Map();

function loadEditor(source) {
    if (window.tinymce) {
        return Promise.resolve(window.tinymce);
    }

    editorScript ??= new Promise((resolve, reject) => {
        const script = document.createElement('script');
        script.src = source;
        script.addEventListener('load', () => resolve(window.tinymce), { once: true });
        script.addEventListener('error', reject, { once: true });
        document.head.append(script);
    });

    return editorScript;
}

async function mountEditor(field) {
    if (mounted.has(field) || field.closest('fieldset:disabled')) {
        return;
    }

    const plain = field.querySelector('[data-rich-text-plain]');
    const html = field.querySelector('[data-rich-text-html]');
    const target = field.querySelector('[data-rich-text-editor]');
    const label = field.querySelector('label');
    const state = { editor: null, submit: null };
    mounted.set(field, state);

    try {
        const tinymce = await loadEditor(field.dataset.editorSource);
        if (mounted.get(field) !== state || !field.isConnected) {
            return;
        }

        const escaped = document.createElement('div');
        escaped.textContent = plain.value;
        target.value = html.value || escaped.innerHTML.replace(/\r?\n/g, '<br>');
        const dark = document.body.classList.contains('dark');
        await tinymce.init({
            target,
            base_url: new URL('.', field.dataset.editorSource).href,
            suffix: '.min',
            license_key: 'gpl',
            menubar: false,
            promotion: false,
            branding: false,
            plugins: 'lists link autoresize',
            toolbar: 'blocks | bold italic underline | bullist numlist | blockquote link | undo redo',
            toolbar_mode: 'wrap',
            block_formats: 'Paragraph=p;Heading 2=h2;Heading 3=h3;Heading 4=h4',
            valid_elements: 'p,br,strong,b,em,i,u,s,h2,h3,h4,ul,ol,li,blockquote,code,pre,a[href|title]',
            link_target_list: false,
            convert_urls: false,
            width: '100%',
            min_height: plain.rows > 5 ? 280 : 210,
            max_height: 520,
            skin: dark ? 'oxide-dark' : 'oxide',
            content_css: dark ? 'dark' : 'default',
            content_style: 'body { font: 15px/1.6 system-ui, sans-serif; margin: 14px 16px; }',
            iframe_aria_text: label.textContent.trim(),
            add_form_submit_trigger: false,
            add_unload_trigger: false,
            setup(editor) {
                state.editor = editor;
                editor.on('init', () => {
                    if (!field.isConnected || mounted.get(field) !== state) {
                        editor.remove();
                        return;
                    }

                    plain.hidden = true;
                    html.disabled = false;
                    label.htmlFor = target.id;
                    state.submit = (event) => {
                        const value = editor.getContent({ format: 'text' }).trim();
                        if (value.length > plain.maxLength) {
                            event.preventDefault();
                            editor.focus();
                            editor.notificationManager.open({
                                type: 'warning',
                                text: 'Use at most ' + plain.maxLength.toLocaleString() + ' characters.',
                            });
                            return;
                        }

                        plain.value = value;
                        html.value = editor.getContent();
                    };
                    plain.form?.addEventListener('submit', state.submit, true);
                });
            },
        });
    } catch {
        state.editor?.remove();
        plain.hidden = false;
        html.disabled = true;
    }
}

function observeEditors() {
    observer?.disconnect();
    observer = new IntersectionObserver((entries) => {
        for (const { target, isIntersecting } of entries) {
            if (isIntersecting) {
                observer.unobserve(target);
                void mountEditor(target);
            }
        }
    }, { rootMargin: '120px' });

    document.querySelectorAll('[data-rich-text]').forEach((field) => observer.observe(field));
}

document.addEventListener('livewire:navigating', () => {
    observer?.disconnect();
    for (const [field, state] of mounted) {
        field.querySelector('[data-rich-text-plain]').form?.removeEventListener('submit', state.submit, true);
        state.editor?.remove();
    }
    mounted.clear();
});

document.addEventListener('livewire:navigated', observeEditors);
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', observeEditors, { once: true });
} else {
    observeEditors();
}
