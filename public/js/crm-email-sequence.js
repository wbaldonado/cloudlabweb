(function () {
    const form = document.getElementById('crmEmailSequenceForm');
    if (!form) return;

    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const mediaUrl = form.dataset.emailMedia || '';
    const mode = document.getElementById('crmEmailSeqMode');
    const stageWrap = document.getElementById('crmEmailSeqStageWrap');
    const stage = document.getElementById('crmEmailSeqStage');
    const contacts = document.getElementById('crmEmailSeqContacts');
    const namePreview = document.getElementById('crmEmailSeqNamePreview');
    const contactInputs = () => Array.from(form.querySelectorAll('input[name="contact_ids[]"]'));
    let lastGreeting = '';

    const selectedContacts = () => {
        const value = mode?.value || 'test';
        return contactInputs().filter((input) => {
            if (value === 'manual') return input.checked;
            if (value === 'test') return input.dataset.test === '1';
            if (value === 'stage') return input.dataset.stage === (stage?.value || '');
            return false;
        }).map((input) => ({
            first: input.dataset.first || '',
            name: input.dataset.name || '',
            company: input.dataset.company || '',
            email: input.dataset.email || '',
        }));
    };

    const greetingFor = (people) => {
        if (people.length === 1) {
            return 'Hola ' + (people[0].name || people[0].first) + ',';
        }
        return 'Hola {{nombre}},';
    };

    const applyDetectedNames = () => {
        const people = selectedContacts();
        const greeting = greetingFor(people);
        form.querySelectorAll('[data-seq-editor]').forEach((editor) => {
            const phase = editor.getAttribute('data-seq-editor');
            let paragraph = editor.querySelector('[data-seq-greeting]');
            if (!paragraph) {
                const first = editor.querySelector('p');
                const text = (first?.textContent || '').replace(/\u00a0/g, ' ').trim();
                if (first && (/^hola\b/i.test(text) || text === '')) {
                    first.setAttribute('data-seq-greeting', '1');
                    paragraph = first;
                }
            }
            if (paragraph && paragraph.dataset.userEdited !== '1') {
                const current = paragraph.textContent.replace(/\u00a0/g, ' ').trim();
                if (current === '' || current === lastGreeting || /^hola(\s+\{\{\s*nombre\s*\}\})?,?$/i.test(current)) {
                    paragraph.textContent = greeting;
                }
            }
            syncBody(phase);
        });
        lastGreeting = greeting;
        if (!namePreview) return;
        if (!people.length) {
            namePreview.textContent = 'Ningún contacto coincide con el filtro. El saludo queda como {{nombre}}.';
            return;
        }
        const names = people.map((person) => person.name || person.first).filter(Boolean);
        namePreview.textContent = people.length === 1
            ? 'Nombre detectado: ' + names[0] + '. El saludo del cuerpo ya lo usa.'
            : 'Nombres detectados: ' + names.join(', ') + '. Cada correo usará el nombre de su destinatario.';
    };

    const syncMode = () => {
        const value = mode?.value || 'test';
        stageWrap?.classList.toggle('d-none', value !== 'stage');
        contactInputs().forEach((input) => {
            const included = value === 'manual'
                ? input.checked
                : (value === 'test' ? input.dataset.test === '1' : input.dataset.stage === (stage?.value || ''));
            input.disabled = value !== 'manual';
            if (value !== 'manual') input.checked = included;
            input.closest('.form-check')?.classList.toggle('text-muted', !included);
        });
        applyDetectedNames();
    };
    const editorFor = (phase) => form.querySelector('[data-seq-editor="' + phase + '"]');
    const bodyFor = (phase) => form.querySelector('[data-seq-body="' + phase + '"]');
    const statusFor = (phase) => form.querySelector('[data-seq-status="' + phase + '"]');

    const setStatus = (phase, message, isError) => {
        const el = statusFor(phase);
        if (!el) return;
        el.textContent = message || '';
        el.className = 'small ' + (isError ? 'text-danger' : 'text-muted');
    };

    const syncBody = (phase) => {
        const editor = editorFor(phase);
        const body = bodyFor(phase);
        if (editor && body) body.value = editor.innerHTML;
    };

    const bodyIsEmpty = (html) => {
        const tmp = document.createElement('div');
        tmp.innerHTML = html || '';
        const text = (tmp.textContent || '').replace(/\u00a0/g, ' ').trim();
        return text === '' && !tmp.querySelector('img');
    };

    const insertImage = (phase, url) => {
        const editor = editorFor(phase);
        if (!editor || !url) return;
        editor.focus();
        const img = document.createElement('img');
        img.src = url;
        img.alt = '';
        img.setAttribute('style', 'max-width: 100%; height: auto');
        const selection = window.getSelection();
        if (selection && selection.rangeCount && editor.contains(selection.anchorNode)) {
            const range = selection.getRangeAt(0);
            range.deleteContents();
            range.insertNode(img);
            range.setStartAfter(img);
            range.collapse(true);
            selection.removeAllRanges();
            selection.addRange(range);
        } else {
            editor.appendChild(img);
        }
        syncBody(phase);
    };

    const uploadImage = async (phase, file) => {
        if (!file) return;
        if (file.size > 8 * 1024 * 1024) {
            setStatus(phase, 'La imagen supera 8 MB.', true);
            return;
        }
        if (!mediaUrl) {
            setStatus(phase, 'No está configurada la subida de imágenes.', true);
            return;
        }
        setStatus(phase, 'Subiendo imagen…');
        const fd = new FormData();
        fd.append('type', 'image');
        fd.append('file', file);
        fd.append('_token', csrf);
        try {
            const response = await fetch(mediaUrl, {
                method: 'POST',
                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
                body: fd,
                credentials: 'same-origin',
            });
            const data = await response.json().catch(() => ({}));
            if (!response.ok || !data.success || !data.url) {
                setStatus(phase, data.message || 'No se pudo subir la imagen.', true);
                return;
            }
            insertImage(phase, data.url);
            setStatus(phase, 'Imagen insertada.');
        } catch (err) {
            setStatus(phase, 'No se pudo subir la imagen.', true);
        }
    };

    form.querySelectorAll('[data-seq-phase]').forEach((phaseEl) => {
        const phase = phaseEl.getAttribute('data-seq-phase');
        const editor = editorFor(phase);
        const imageInput = form.querySelector('[data-seq-image="' + phase + '"]');
        syncBody(phase);

        editor?.addEventListener('input', () => {
            const greeting = editor.querySelector('[data-seq-greeting]');
            if (greeting && document.activeElement && greeting.contains(document.activeElement)) {
                greeting.dataset.userEdited = '1';
            }
            syncBody(phase);
        });
        editor?.addEventListener('paste', (e) => {
            const items = e.clipboardData ? Array.from(e.clipboardData.items) : [];
            const imageItem = items.find((item) => item.type.startsWith('image/'));
            if (imageItem) {
                e.preventDefault();
                uploadImage(phase, imageItem.getAsFile());
                return;
            }
            e.preventDefault();
            const text = e.clipboardData ? e.clipboardData.getData('text/plain') : '';
            document.execCommand('insertText', false, text);
            syncBody(phase);
        });

        phaseEl.querySelectorAll('[data-seq-cmd]').forEach((btn) => {
            btn.addEventListener('mousedown', (e) => e.preventDefault());
            btn.addEventListener('click', () => {
                const cmd = btn.getAttribute('data-seq-cmd');
                editor?.focus();
                if (cmd === 'createLink') {
                    const url = window.prompt('URL del enlace (https://…)', 'https://');
                    if (!url) return;
                    if (!/^(https?:\/\/|mailto:)/i.test(url.trim())) {
                        setStatus(phase, 'El enlace debe empezar por https:// o mailto:.', true);
                        return;
                    }
                    document.execCommand('createLink', false, url.trim());
                } else if (cmd === 'image') {
                    imageInput?.click();
                } else {
                    document.execCommand(cmd, false, null);
                }
                syncBody(phase);
            });
        });

        imageInput?.addEventListener('change', function () {
            const file = this.files && this.files[0];
            this.value = '';
            uploadImage(phase, file);
        });
    });

    const tokenizeGreeting = (html) => {
        const tmp = document.createElement('div');
        tmp.innerHTML = html || '';
        tmp.querySelectorAll('[data-seq-greeting]').forEach((paragraph) => {
            if (paragraph.dataset.userEdited === '1') return;
            paragraph.textContent = 'Hola {{nombre}},';
            paragraph.removeAttribute('data-seq-greeting');
        });
        return tmp.innerHTML;
    };

    form.addEventListener('submit', (e) => {
        for (const phase of ['1', '2', '3']) {
            syncBody(phase);
            const body = bodyFor(phase);
            if (body) body.value = tokenizeGreeting(body.value);
            if (bodyIsEmpty(bodyFor(phase)?.value || '')) {
                e.preventDefault();
                setStatus(phase, 'Escribe el correo o inserta una imagen.', true);
                editorFor(phase)?.focus();
                return;
            }
        }
    });

    mode?.addEventListener('change', syncMode);
    stage?.addEventListener('change', syncMode);
    contactInputs().forEach((input) => input.addEventListener('change', syncMode));
    syncMode();
})();
