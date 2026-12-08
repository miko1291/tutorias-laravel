(() => {
    const allowedTags = new Set(['P', 'DIV', 'BR', 'STRONG', 'B', 'EM', 'I', 'U', 'UL', 'OL', 'LI', 'H3', 'BLOCKQUOTE']);
    const blockedTags = new Set(['SCRIPT', 'STYLE', 'IFRAME', 'OBJECT', 'EMBED', 'SVG', 'MATH']);

    const sanitize = html => {
        if (html && !/<\s*\/?\s*[a-z][^>]*>/i.test(html)) {
            const escaped = html.replaceAll('&', '&amp;').replaceAll('<', '&lt;').replaceAll('>', '&gt;');
            html = `<p>${escaped.replace(/\r\n?|\n/g, '<br>')}</p>`;
        }
        const parsed = new DOMParser().parseFromString(html, 'text/html');
        const cleanNode = node => {
            if (node.nodeType === Node.TEXT_NODE) return document.createTextNode(node.textContent || '');
            if (node.nodeType !== Node.ELEMENT_NODE || blockedTags.has(node.tagName)) return document.createDocumentFragment();
            const fragment = document.createDocumentFragment();
            [...node.childNodes].forEach(child => fragment.append(cleanNode(child)));
            if (!allowedTags.has(node.tagName)) return fragment;
            const element = document.createElement(node.tagName.toLowerCase());
            element.append(fragment);
            return element;
        };
        const result = document.createDocumentFragment();
        [...parsed.body.childNodes].forEach(node => result.append(cleanNode(node)));
        const container = document.createElement('div');
        container.append(result);
        return container.innerHTML;
    };

    document.querySelectorAll('form').forEach(form => {
        const editors = [...form.querySelectorAll('[data-rich-editor]')];
        if (!editors.length) return;

        editors.forEach(editor => {
            const source = editor.querySelector('[data-rich-source]');
            const surface = editor.querySelector('[data-rich-surface]');
            const toolbar = editor.querySelector('.rich-text-editor__toolbar');
            if (!source || !surface || !toolbar) return;

            surface.innerHTML = sanitize(source.value);
            source.required = false;
            source.hidden = true;
            surface.hidden = false;
            toolbar.hidden = false;
            editor.classList.add('is-ready');

            toolbar.addEventListener('mousedown', event => {
                if (event.target.closest('button')) event.preventDefault();
            });
            toolbar.addEventListener('click', event => {
                const button = event.target.closest('button[data-command]');
                if (!button) return;
                surface.focus();
                document.execCommand(button.dataset.command, false, button.dataset.value || null);
                source.value = sanitize(surface.innerHTML);
            });
            surface.addEventListener('input', () => {
                surface.removeAttribute('aria-invalid');
                source.value = sanitize(surface.innerHTML);
            });
            surface.addEventListener('paste', event => {
                event.preventDefault();
                const text = event.clipboardData?.getData('text/plain') || '';
                const escaped = text.replaceAll('&', '&amp;').replaceAll('<', '&lt;').replaceAll('>', '&gt;');
                document.execCommand('insertHTML', false, escaped.replace(/\r\n?|\n/g, '<br>'));
                source.value = sanitize(surface.innerHTML);
            });
        });

        form.addEventListener('submit', event => {
            let firstInvalid = null;
            editors.forEach(editor => {
                const source = editor.querySelector('[data-rich-source]');
                const surface = editor.querySelector('[data-rich-surface]');
                if (!source || !surface || surface.hidden) return;
                source.value = sanitize(surface.innerHTML);
                if (editor.dataset.richRequired === 'true' && !surface.innerText.trim()) firstInvalid ||= surface;
            });
            if (firstInvalid) {
                event.preventDefault();
                firstInvalid.focus();
                firstInvalid.setAttribute('aria-invalid', 'true');
                firstInvalid.closest('.form-group')?.scrollIntoView({behavior: 'smooth', block: 'center'});
            }
        });
    });
})();
