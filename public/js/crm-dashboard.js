(function () {
    'use strict';

    if (window.__crmDashboardJs) return;
    window.__crmDashboardJs = true;

    const root = document.getElementById('crmDashboard');
    if (!root) return;

    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const headers = {
        'X-CSRF-TOKEN': csrf,
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
    };

    const stores = {
        contact: root.dataset.contactStore,
        company: root.dataset.companyStore,
        deal: root.dataset.dealStore,
        activity: root.dataset.activityStore,
    };

    const modals = {
        contact: document.getElementById('contactModal'),
        company: document.getElementById('companyModal'),
        deal: document.getElementById('dealModal'),
        activity: document.getElementById('activityModal'),
    };

    const forms = {
        contact: document.getElementById('crmContactForm'),
        company: document.getElementById('crmCompanyForm'),
        deal: document.getElementById('crmDealForm'),
        activity: document.getElementById('crmActivityForm'),
    };

    const titles = {
        contact: document.getElementById('contactModalTitle'),
        company: document.getElementById('companyModalTitle'),
        deal: document.getElementById('dealModalTitle'),
        activity: document.getElementById('activityModalTitle'),
    };

    const errorBoxes = {
        contact: document.getElementById('crmContactFormErrors'),
        company: document.getElementById('crmCompanyFormErrors'),
        deal: document.getElementById('crmDealFormErrors'),
        activity: document.getElementById('crmActivityFormErrors'),
        email: document.getElementById('crmEmailFormErrors'),
    };

    const emailForm = document.getElementById('crmEmailForm');
    const emailModal = document.getElementById('emailModal');
    const emailEditor = document.getElementById('crmEmailEditor');
    const emailBodyField = document.getElementById('crmEmailBody');
    const emailImageInput = document.getElementById('crmEmailImage');
    const emailMediaStatus = document.getElementById('crmEmailMediaStatus');
    let emailSendUrl = '';
    let emailHtmlMode = false;
    let emailContact = { name: '', first_name: '', company: '', email: '' };
    let emailAutoGreeting = '';

    function setEmailContact(contact) {
        emailContact = {
            name: contact?.name || '',
            first_name: contact?.first_name || '',
            company: contact?.company || '',
            email: contact?.email || '',
        };
    }

    function personalizeEmailText(text, escapeValues) {
        const values = {
            name: emailContact.name || '',
            first_name: emailContact.first_name || '',
            company: emailContact.company || '',
            email: emailContact.email || '',
        };
        let out = String(text || '');
        Object.keys(values).forEach((key) => {
            const value = escapeValues ? escapeHtml(values[key]) : values[key];
            out = out.split(`{{${key}}}`).join(value).split(`{{ ${key} }}`).join(value);
        });
        return out;
    }

    function restoreEmailPlaceholders(text) {
        let out = String(text || '');
        const pairs = [
            [emailContact.name, '{{name}}'],
            [emailContact.company, '{{company}}'],
            [emailContact.email, '{{email}}'],
            [emailContact.first_name, '{{first_name}}'],
        ];
        pairs.forEach(([value, token]) => {
            if (!value) return;
            out = out.split(value).join(token);
            const escaped = escapeHtml(value);
            if (escaped !== value) out = out.split(escaped).join(token);
        });
        return out;
    }

    function defaultEmailGreeting() {
        const first = emailContact.first_name || emailContact.name || '';
        let html = first ? `<p>Hola ${escapeHtml(first)},</p>` : '';
        if (emailContact.company) html += `<p>${escapeHtml(emailContact.company)}</p>`;
        return html;
    }

    function applyDefaultEmailGreeting() {
        emailAutoGreeting = defaultEmailGreeting();
        if (!emailAutoGreeting) return;
        applyEmailHtml(emailAutoGreeting, false);
    }

    function insertContactField(key) {
        const value = emailContact[key] || '';
        if (!value) {
            setEmailTemplateStatus('Ese dato no está en la ficha del contacto.', true);
            return;
        }
        if (emailHtmlMode) {
            const source = emailHtmlSource();
            if (!source) return;
            const start = source.selectionStart ?? source.value.length;
            const end = source.selectionEnd ?? source.value.length;
            source.value = source.value.slice(0, start) + value + source.value.slice(end);
            const preview = document.getElementById('crmEmailHtmlPreview');
            if (preview) preview.innerHTML = source.value;
            syncEmailBody();
            return;
        }
        emailEditor?.focus();
        document.execCommand('insertText', false, value);
        syncEmailBody();
    }

    function emailHtmlSource() {
        return document.getElementById('crmEmailHtmlSource');
    }

    function currentEmailHtml() {
        if (emailHtmlMode) {
            return (emailHtmlSource()?.value || '').trim();
        }
        return (emailEditor?.innerHTML || '').trim();
    }

    function looksLikeHtmlTemplate(html) {
        return /<(table|style|html|body)\b/i.test(html || '');
    }

    function setEmailHtmlMode(enabled) {
        emailHtmlMode = !!enabled;
        const visual = document.getElementById('crmEmailVisualWrap');
        const preview = document.getElementById('crmEmailHtmlPreview');
        const visualBtn = document.getElementById('crmEmailModeVisual');
        const htmlBtn = document.getElementById('crmEmailModeHtml');
        visual?.classList.toggle('d-none', emailHtmlMode);
        preview?.classList.toggle('d-none', !emailHtmlMode);
        visualBtn?.classList.toggle('active', !emailHtmlMode);
        htmlBtn?.classList.toggle('active', emailHtmlMode);
        if (emailHtmlMode && preview) {
            preview.innerHTML = currentEmailHtml();
        }
        syncEmailBody();
    }

    function syncEmailBody() {
        if (!emailBodyField) return;
        emailBodyField.value = currentEmailHtml();
    }

    function emailEditorIsEmpty() {
        const html = currentEmailHtml();
        const tmp = document.createElement('div');
        tmp.innerHTML = html;
        const text = (tmp.textContent || '').replace(/\u00a0/g, ' ').trim();
        return text === '' && !tmp.querySelector('img') && !/<table\b/i.test(html);
    }

    function setEmailMediaStatus(message, isError) {
        if (!emailMediaStatus) return;
        emailMediaStatus.textContent = message || '';
        emailMediaStatus.className = 'small ' + (isError ? 'text-danger' : 'text-muted');
    }

    function insertEmailImage(url) {
        if (!emailEditor || !url) return;
        emailEditor.focus();
        const img = document.createElement('img');
        img.src = url;
        img.alt = '';
        img.setAttribute('style', 'max-width: 100%; height: auto');
        const selection = window.getSelection();
        if (selection && selection.rangeCount && emailEditor.contains(selection.anchorNode)) {
            const range = selection.getRangeAt(0);
            range.deleteContents();
            range.insertNode(img);
            range.setStartAfter(img);
            range.collapse(true);
            selection.removeAllRanges();
            selection.addRange(range);
        } else {
            emailEditor.appendChild(img);
        }
        syncEmailBody();
    }

    async function uploadEmailImage(file) {
        if (!file) return;
        if (file.size > 8 * 1024 * 1024) {
            setEmailMediaStatus('La imagen supera 8 MB.', true);
            return;
        }
        const mediaUrl = root.dataset.emailMedia;
        if (!mediaUrl) {
            setEmailMediaStatus('No está configurada la subida de imágenes.', true);
            return;
        }
        setEmailMediaStatus('Subiendo imagen…');
        const fd = new FormData();
        fd.append('type', 'image');
        fd.append('file', file);
        fd.append('_token', csrf);
        try {
            const response = await fetch(mediaUrl, {
                method: 'POST',
                headers,
                body: fd,
                credentials: 'same-origin',
            });
            const data = await response.json().catch(() => ({}));
            if (!response.ok || !data.success || !data.url) {
                setEmailMediaStatus(data.message || 'No se pudo subir la imagen.', true);
                return;
            }
            insertEmailImage(data.url);
            setEmailMediaStatus('Imagen insertada.');
        } catch (err) {
            setEmailMediaStatus('No se pudo subir la imagen.', true);
        }
    }

    if (emailEditor) {
        emailEditor.addEventListener('input', syncEmailBody);
        emailEditor.addEventListener('paste', function (e) {
            const items = e.clipboardData ? Array.from(e.clipboardData.items) : [];
            const imageItem = items.find((item) => item.type.startsWith('image/'));
            if (imageItem) {
                e.preventDefault();
                uploadEmailImage(imageItem.getAsFile());
                return;
            }
            e.preventDefault();
            const text = e.clipboardData ? e.clipboardData.getData('text/plain') : '';
            document.execCommand('insertText', false, text);
        });
    }

    document.querySelectorAll('[data-crm-email-cmd]').forEach((btn) => {
        btn.addEventListener('mousedown', (e) => e.preventDefault());
        btn.addEventListener('click', () => {
            const cmd = btn.getAttribute('data-crm-email-cmd');
            if (!emailEditor) return;
            emailEditor.focus();
            if (cmd === 'createLink') {
                const url = window.prompt('URL del enlace (https://…)', 'https://');
                if (!url) return;
                if (!/^(https?:\/\/|mailto:)/i.test(url.trim())) {
                    setEmailMediaStatus('El enlace debe empezar por https:// o mailto:.', true);
                    return;
                }
                document.execCommand('createLink', false, url.trim());
            } else if (cmd === 'image') {
                emailImageInput?.click();
            } else {
                document.execCommand(cmd, false, null);
            }
            syncEmailBody();
        });
    });

    emailImageInput?.addEventListener('change', function () {
        const file = this.files && this.files[0];
        this.value = '';
        uploadEmailImage(file);
    });

    const contactFields = ['first_name', 'last_name', 'email', 'phone', 'job_title', 'lifecycle_stage', 'company_id', 'owner_id', 'lead_source', 'source_detail', 'notes'];
    const companyFields = ['name', 'industry', 'website', 'phone', 'address', 'city', 'state', 'country', 'zip_code', 'description'];
    const dealFields = ['title', 'amount', 'currency', 'probability', 'stage', 'lost_reason', 'owner_id', 'expected_close_date', 'exchange_rate_snapshot', 'external_invoice_ref', 'company_id', 'contact_id', 'description'];
    const activityFields = ['title', 'type', 'status', 'due_date', 'company_id', 'contact_id', 'notes'];

    const fieldMap = { contact: contactFields, company: companyFields, deal: dealFields, activity: activityFields };

    const titleCreate = {
        contact: 'Nuevo contacto',
        company: 'Nueva empresa',
        deal: 'Nueva oportunidad',
        activity: 'Nueva actividad',
    };

    const titleEdit = {
        contact: 'Editar contacto',
        company: 'Editar empresa',
        deal: 'Editar oportunidad',
        activity: 'Editar actividad',
    };

    function getModal(type) {
        return bootstrap.Modal.getOrCreateInstance(modals[type]);
    }

    function clearErrors(type) {
        const box = errorBoxes[type];
        if (!box) return;
        box.classList.add('d-none');
        box.innerHTML = '';
    }

    function showErrors(type, payload) {
        const box = errorBoxes[type];
        if (!box) return;
        const messages = payload.errors
            ? Object.values(payload.errors).flat().join('<br>')
            : (payload.message || 'No se pudo guardar.');
        box.innerHTML = messages;
        box.classList.remove('d-none');
    }

    function setMethod(form, method) {
        let input = form.querySelector('input[name="_method"]');
        if (method === 'POST') {
            if (input) input.remove();
            return;
        }
        if (!input) {
            input = document.createElement('input');
            input.type = 'hidden';
            input.name = '_method';
            form.appendChild(input);
        }
        input.value = method;
    }

    function fillForm(type, data) {
        const form = forms[type];
        const fields = fieldMap[type];
        fields.forEach((name) => {
            const el = form.querySelector(`[name="${name}"]`);
            if (!el) return;
            const value = data[name] ?? '';
            el.value = value === null ? '' : value;
        });
        if (type === 'contact') {
            const test = form.querySelector('[name="is_test"]');
            if (test) test.checked = Boolean(data.is_test);
        }
    }

    function openCreate(type) {
        const form = forms[type];
        form.reset();
        clearErrors(type);
        setMethod(form, 'POST');
        form.action = stores[type];
        titles[type].textContent = titleCreate[type];
        getModal(type).show();
    }

    function openEdit(type, data) {
        const form = forms[type];
        form.reset();
        clearErrors(type);
        fillForm(type, data);
        setMethod(form, 'PUT');
        form.action = data.update_url;
        titles[type].textContent = titleEdit[type];
        getModal(type).show();
    }

    function flash(message) {
        const el = document.getElementById('crmFlash');
        if (!el) return;
        el.textContent = message;
        el.classList.remove('d-none');
        setTimeout(() => el.classList.add('d-none'), 4000);
    }

    function bumpStat(id, delta) {
        const el = document.getElementById(id);
        if (!el) return;
        const num = parseInt(el.textContent.replace(/\D/g, ''), 10) || 0;
        el.textContent = String(num + delta);
    }

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function attrJson(obj) {
        return JSON.stringify(obj).replace(/&/g, '&amp;').replace(/'/g, '&#39;').replace(/</g, '\\u003c');
    }

    function fmtDate(iso) {
        if (!iso) return '—';
        const m = /^(\d{4})-(\d{2})-(\d{2})/.exec(String(iso));
        return m ? `${m[3]}/${m[2]}/${m[1]}` : escapeHtml(iso);
    }

    function isPastDate(iso) {
        if (!iso) return false;
        const today = new Date();
        const todayIso = `${today.getFullYear()}-${String(today.getMonth() + 1).padStart(2, '0')}-${String(today.getDate()).padStart(2, '0')}`;
        return String(iso).slice(0, 10) < todayIso;
    }

    function iconBtn(cls, title, attrs, icon) {
        return `<button type="button" class="crm-icon-btn ${cls}" title="${title}" aria-label="${title}" ${attrs}><i class="bi ${icon}"></i></button>`;
    }

    function contactRowHtml(c) {
        const payload = attrJson(c);
        const email = c.email
            ? `<a href="mailto:${escapeHtml(c.email)}" class="crm-link" title="${escapeHtml(c.email)}">${escapeHtml(c.email)}</a>`
            : '<span class="text-muted">—</span>';
        const phone = c.phone
            ? `<a href="tel:${escapeHtml(String(c.phone).replace(/\s+/g, ''))}" class="crm-link">${escapeHtml(c.phone)}</a>`
            : '<span class="text-muted">—</span>';
        const emailBtn = c.send_email_url
            ? iconBtn('', 'Enviar correo', `data-crm-email data-crm-email-url="${escapeHtml(c.send_email_url)}" data-crm-email-context="${escapeHtml(c.send_email_context_url || '')}" data-crm-email-to="${escapeHtml(c.email)}" data-crm-email-name="${escapeHtml(c.full_name)}" data-crm-email-company="${escapeHtml(c.company || '')}"`, 'bi-envelope')
            : '';
        const job = c.job_title ? `<div class="crm-cell-sub">${escapeHtml(c.job_title)}</div>` : '';
        // Campaign counters are computed server-side on page load; a contact that was just
        // created/edited via AJAX keeps whatever the existing row already showed.
        const existingCell = document.querySelector(`[data-crm-contact-row="${c.id}"] [data-crm-campaign-cell]`);
        const campaignCell = existingCell ? existingCell.innerHTML : '<span class="text-muted">—</span>';
        return `
            <tr data-crm-contact-row="${c.id}">
                <td class="crm-select-col">
                    <input type="checkbox" class="form-check-input" name="ids[]" data-crm-select="contact" value="${c.id}" aria-label="Seleccionar ${escapeHtml(c.full_name)}">
                </td>
                <td class="crm-cell-primary"><div class="crm-cell-title">${escapeHtml(c.full_name)}</div>${job}</td>
                <td class="crm-cell-truncate" title="${escapeHtml(c.company || '')}">${escapeHtml(c.company || '—')}</td>
                <td><span class="crm-badge ${escapeHtml(c.stage_class)}">${escapeHtml(c.stage_label)}</span></td>
                <td class="crm-cell-truncate">${email}</td>
                <td class="crm-nowrap">${phone}</td>
                <td class="crm-nowrap" data-crm-campaign-cell>${campaignCell}</td>
                <td class="text-end">
                    <div class="crm-actions">
                        ${emailBtn}
                        ${iconBtn('', 'Editar', `data-crm-edit="contact" data-crm-payload='${payload}'`, 'bi-pencil')}
                        ${iconBtn('crm-icon-btn--danger', 'Eliminar', `data-crm-delete="contact" data-crm-url="${escapeHtml(c.destroy_url)}" data-crm-id="${c.id}"`, 'bi-trash')}
                    </div>
                </td>
            </tr>`;
    }

    function companyItemHtml(co) {
        const payload = attrJson(co);
        const website = co.website
            ? `<div class="crm-cell-sub"><a href="${escapeHtml(co.website)}" target="_blank" rel="noopener" class="crm-link">${escapeHtml(String(co.website).replace(/^https?:\/\//i, ''))}</a></div>`
            : '';
        return `
            <tr data-crm-company-row="${co.id}">
                <td class="crm-select-col">
                    <input type="checkbox" class="form-check-input" name="ids[]" data-crm-select="company" value="${co.id}" aria-label="Seleccionar ${escapeHtml(co.name)}">
                </td>
                <td class="crm-cell-primary"><div class="crm-cell-title">${escapeHtml(co.name)}</div>${website}</td>
                <td class="crm-cell-truncate" title="${escapeHtml(co.industry || '')}">${escapeHtml(co.industry || '—')}</td>
                <td class="crm-nowrap">${escapeHtml(co.city || '—')}</td>
                <td class="crm-nowrap">${escapeHtml(co.country || '—')}</td>
                <td class="crm-nowrap">${escapeHtml(co.phone || '—')}</td>
                <td class="text-end">
                    <div class="crm-actions">
                        ${iconBtn('', 'Editar', `data-crm-edit="company" data-crm-payload='${payload}'`, 'bi-pencil')}
                        ${iconBtn('crm-icon-btn--danger', 'Eliminar', `data-crm-delete="company" data-crm-url="${escapeHtml(co.destroy_url)}" data-crm-id="${co.id}"`, 'bi-trash')}
                    </div>
                </td>
            </tr>`;
    }

    const activityTypeIcons = { email: 'bi-envelope', meeting: 'bi-camera-video', call: 'bi-telephone', task: 'bi-check2-square' };

    function activityCardHtml(a) {
        const payload = attrJson(a);
        const state = a.status === 'completed' ? 'completed' : 'pending';
        const overdue = state === 'pending' && isPastDate(a.due_date);
        const notes = a.notes
            ? `<div class="crm-cell-sub crm-cell-truncate" title="${escapeHtml(a.notes)}">${escapeHtml(String(a.notes).slice(0, 90))}</div>`
            : '';
        const flag = overdue ? '<span class="crm-date-flag">Vencida</span>' : '';
        return `
            <tr data-crm-activity-row="${a.id}" data-crm-state="${state}" class="${state === 'completed' ? 'crm-row-muted' : ''}">
                <td class="crm-cell-primary"><div class="crm-cell-title">${escapeHtml(a.title)}</div>${notes}</td>
                <td><span class="crm-type-chip"><i class="bi ${activityTypeIcons[a.type] || 'bi-check2-square'}"></i> ${escapeHtml(a.type_label)}</span></td>
                <td class="crm-cell-truncate" title="${escapeHtml(a.meta)}">${escapeHtml(a.meta)}</td>
                <td class="crm-nowrap ${overdue ? 'crm-date--overdue' : ''}">${fmtDate(a.due_date)} ${flag}</td>
                <td><span class="crm-badge crm-status--${escapeHtml(a.status)} crm-activity-status">${escapeHtml(a.status_label)}</span></td>
                <td class="text-end">
                    <div class="crm-actions">
                        ${iconBtn('', 'Editar', `data-crm-edit="activity" data-crm-payload='${payload}'`, 'bi-pencil')}
                        ${iconBtn('crm-icon-btn--danger', 'Eliminar', `data-crm-delete="activity" data-crm-url="${escapeHtml(a.destroy_url)}" data-crm-id="${a.id}"`, 'bi-trash')}
                    </div>
                </td>
            </tr>`;
    }

    /* ---------- Tabs + client-side filters ---------- */

    const filterState = { deals: 'open', activities: 'pending' };

    function applyFilter(group) {
        const target = root.querySelector(`[data-crm-filter-target="${group}"]`);
        if (!target) return;
        const mode = filterState[group];
        let visible = 0;
        target.querySelectorAll('tr[data-crm-state]').forEach((row) => {
            const show = mode === 'all' || row.dataset.crmState === mode;
            row.classList.toggle('d-none', !show);
            if (show) visible += 1;
        });
        const emptyRow = target.querySelector(`[data-crm-filter-empty="${group}"]`);
        if (emptyRow) emptyRow.classList.toggle('d-none', visible > 0);
        const foot = root.querySelector(`[data-crm-filter-foot="${group}"]`);
        if (foot) foot.classList.toggle('d-none', mode !== 'open');
        root.querySelectorAll(`[data-crm-filter-group="${group}"] [data-crm-filter]`).forEach((btn) => {
            btn.classList.toggle('active', btn.dataset.crmFilter === mode);
        });
    }

    root.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-crm-filter]');
        if (!btn) return;
        const group = btn.closest('[data-crm-filter-group]')?.dataset.crmFilterGroup;
        if (!group) return;
        filterState[group] = btn.dataset.crmFilter;
        applyFilter(group);
    });

    function activateTab(name) {
        const btn = root.querySelector(`[data-crm-tab="${name}"]`);
        if (!btn || typeof bootstrap === 'undefined') return;
        bootstrap.Tab.getOrCreateInstance(btn).show();
    }

    (function initTabs() {
        const hash = (window.location.hash || '').replace('#', '');
        if (hash && root.querySelector(`[data-crm-tab="${hash}"]`)) {
            activateTab(hash);
        }
        root.querySelectorAll('[data-crm-tab]').forEach((btn) => {
            btn.addEventListener('shown.bs.tab', () => {
                if (window.history.replaceState) {
                    window.history.replaceState(null, '', `#${btn.dataset.crmTab}`);
                }
            });
        });
    })();

    function upsertContact(c) {
        const tbody = document.getElementById('crmContactsTableBody');
        const existing = tbody.querySelector(`[data-crm-contact-row="${c.id}"]`);
        const html = contactRowHtml(c);
        if (existing) {
            existing.outerHTML = html;
        } else {
            document.getElementById('crmContactsEmpty')?.remove();
            tbody.insertAdjacentHTML('afterbegin', html);
            bumpStat('crmStatContacts', 1);
            bumpStat('crmTabCountContacts', 1);
            const total = (parseInt(root.dataset.contactsTotal || '0', 10) || 0) + 1;
            root.dataset.contactsTotal = String(total);
        }
        updateContactBulkBar();
    }

    function upsertCompany(co) {
        const list = document.getElementById('crmCompaniesTableBody');
        if (!list) return;
        const existing = list.querySelector(`[data-crm-company-row="${co.id}"]`);
        const html = companyItemHtml(co);
        if (existing) {
            existing.outerHTML = html;
        } else {
            document.getElementById('crmCompaniesEmpty')?.remove();
            list.insertAdjacentHTML('afterbegin', html);
            bumpStat('crmStatCompanies', 1);
            bumpStat('crmTabCountCompanies', 1);
            const total = (parseInt(root.dataset.companiesTotal || '0', 10) || 0) + 1;
            root.dataset.companiesTotal = String(total);
        }
        refreshCompanySelects(co);
        updateCompanyBulkBar();
    }

    function refreshCompanySelects(co) {
        document.querySelectorAll('select[name="company_id"]').forEach((select) => {
            let opt = select.querySelector(`option[value="${co.id}"]`);
            if (!opt) {
                opt = document.createElement('option');
                opt.value = co.id;
                select.appendChild(opt);
            }
            opt.textContent = co.name;
        });
    }

    function refreshContactSelects(c) {
        document.querySelectorAll('select[name="contact_id"]').forEach((select) => {
            let opt = select.querySelector(`option[value="${c.id}"]`);
            if (!opt) {
                opt = document.createElement('option');
                opt.value = c.id;
                select.appendChild(opt);
            }
            opt.textContent = c.full_name;
        });
    }

    function upsertActivity(a) {
        const list = document.getElementById('crmActivitiesList');
        const existing = list.querySelector(`[data-crm-activity-row="${a.id}"]`);
        const html = activityCardHtml(a);
        const isPending = a.status !== 'completed';
        if (existing) {
            const wasPending = existing.dataset.crmState === 'pending';
            existing.outerHTML = html;
            if (wasPending && !isPending) {
                bumpStat('crmStatPending', -1);
                bumpStat('crmTabCountActivities', -1);
                bumpStat('crmActivitiesPendingCount', -1);
            } else if (!wasPending && isPending) {
                bumpStat('crmStatPending', 1);
                bumpStat('crmTabCountActivities', 1);
                bumpStat('crmActivitiesPendingCount', 1);
            }
        } else {
            document.getElementById('crmActivitiesEmpty')?.remove();
            list.insertAdjacentHTML('afterbegin', html);
            if (isPending) {
                bumpStat('crmStatPending', 1);
                bumpStat('crmTabCountActivities', 1);
                bumpStat('crmActivitiesPendingCount', 1);
            }
        }
        applyFilter('activities');
    }

    async function submitForm(type) {
        const form = forms[type];
        clearErrors(type);
        const submitBtn = form.querySelector('[type="submit"]');
        if (submitBtn) submitBtn.disabled = true;

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers,
                body: new FormData(form),
            });
            const raw = await response.text();
            let data = {};
            try {
                data = raw ? JSON.parse(raw) : {};
            } catch (parseErr) {
                showErrors(type, {
                    message: response.status === 419
                        ? 'Sesión expirada. Recarga la página e intenta de nuevo.'
                        : `No se pudo guardar (HTTP ${response.status}). Recarga la página e intenta de nuevo.`,
                });
                return;
            }

            if (!response.ok) {
                showErrors(type, data);
                return;
            }

            getModal(type).hide();
            flash(data.message || 'Guardado correctamente.');

            if (type === 'contact') {
                upsertContact(data.contact);
                refreshContactSelects(data.contact);
            } else if (type === 'company') {
                upsertCompany(data.company);
            } else if (type === 'deal') {
                window.location.reload();
                return;
            } else if (type === 'activity') {
                upsertActivity(data.activity);
            }
        } catch (err) {
            showErrors(type, { message: 'Error de conexión. Intenta de nuevo.' });
        } finally {
            if (submitBtn) submitBtn.disabled = false;
        }
    }

    let contactsSelectAllMatching = false;

    function contactCheckboxes() {
        return [...document.querySelectorAll('[data-crm-select="contact"]')];
    }

    function companyCheckboxes() {
        return [...document.querySelectorAll('[data-crm-select="company"]')];
    }

    function setChecked(boxes, checked) {
        boxes.forEach((box) => { box.checked = checked; });
    }

    function selectedIds(type) {
        return [...document.querySelectorAll(`[data-crm-select="${type}"]:checked`)].map((el) => el.value);
    }

    function updateSelectAllState(selectAll, boxes) {
        if (!selectAll) return;
        selectAll.disabled = boxes.length === 0;
        selectAll.checked = boxes.length > 0 && boxes.every((box) => box.checked);
        selectAll.indeterminate = boxes.some((box) => box.checked) && !selectAll.checked;
    }

    function updateContactBulkBar() {
        const boxes = contactCheckboxes();
        const checked = boxes.filter((box) => box.checked);
        const total = parseInt(root.dataset.contactsTotal || '0', 10) || 0;
        const count = contactsSelectAllMatching ? total : checked.length;

        updateSelectAllState(document.getElementById('crmSelectAllContacts'), boxes);

        const countEl = document.getElementById('crmContactsSelectedCount');
        if (countEl) {
            countEl.textContent = count === 0
                ? 'Ningún contacto seleccionado'
                : (count === 1 ? '1 contacto seleccionado' : `${count} contactos seleccionados`);
        }

        const matchingBtn = document.getElementById('crmSelectAllMatchingContacts');
        if (matchingBtn) {
            const showMatching = !contactsSelectAllMatching && total > 0;
            matchingBtn.textContent = `Seleccionar todos (${total})`;
            matchingBtn.classList.toggle('d-none', !showMatching);
            matchingBtn.disabled = total === 0;
        }

        const matchingNote = document.getElementById('crmContactsMatchingNote');
        if (matchingNote) {
            matchingNote.classList.toggle('d-none', !contactsSelectAllMatching);
        }

        const deleteBtn = document.getElementById('crmDeleteSelectedContacts');
        if (deleteBtn) {
            deleteBtn.disabled = count === 0;
            deleteBtn.textContent = count <= 1 ? 'Eliminar seleccionados' : `Eliminar ${count} contactos`;
        }
    }

    function updateCompanyBulkBar() {
        const boxes = companyCheckboxes();
        const count = boxes.filter((box) => box.checked).length;

        updateSelectAllState(document.getElementById('crmSelectAllCompanies'), boxes);

        const deleteBtn = document.getElementById('crmDeleteSelectedCompanies');
        if (deleteBtn) {
            deleteBtn.disabled = count === 0;
            deleteBtn.textContent = count <= 1 ? 'Eliminar seleccionadas' : `Eliminar ${count} empresas`;
        }
    }

    async function bulkDelete(type) {
        const isContact = type === 'contact';
        const url = isContact ? root.dataset.contactBulkDestroy : root.dataset.companyBulkDestroy;
        const allMatching = isContact && contactsSelectAllMatching;
        const ids = selectedIds(type);
        const total = isContact ? (parseInt(root.dataset.contactsTotal || '0', 10) || 0) : companyCheckboxes().length;
        const count = allMatching ? total : ids.length;
        const noun = isContact
            ? (count === 1 ? 'contacto' : 'contactos')
            : (count === 1 ? 'empresa' : 'empresas');

        if (!url || count === 0) return;
        if (!confirm(`¿Eliminar ${count} ${noun}? Esta acción no se puede deshacer.`)) return;

        const body = new FormData();
        body.append('_token', csrf);
        if (allMatching || (!isContact && count === companyCheckboxes().length && count > 0)) {
            body.append('all', '1');
            if (isContact) {
                const q = (root.dataset.contactsQ || '').trim();
                const stage = (root.dataset.contactsStage || '').trim();
                if (q) body.append('q', q);
                if (stage) body.append('stage', stage);
            }
        } else {
            ids.forEach((id) => body.append('ids[]', id));
        }

        const deleteBtn = document.getElementById(isContact ? 'crmDeleteSelectedContacts' : 'crmDeleteSelectedCompanies');
        if (deleteBtn) deleteBtn.disabled = true;

        try {
            const response = await fetch(url, { method: 'POST', headers, body, credentials: 'same-origin' });
            const data = await response.json().catch(() => ({}));
            if (!response.ok) {
                let msg = data.message || 'No se pudo eliminar la selección.';
                if (data.errors) {
                    const list = Object.values(data.errors).flat();
                    if (list.length) msg = list.join('\n');
                }
                alert(msg);
                return;
            }
            flash(data.message || 'Eliminados.');
            window.location.reload();
        } catch (err) {
            alert('Error de conexión.');
        } finally {
            if (deleteBtn) deleteBtn.disabled = false;
        }
    }

    async function deleteEntity(type, url, id) {
        if (!confirm('¿Eliminar este registro? Esta acción no se puede deshacer.')) return;

        try {
            const body = new FormData();
            body.append('_method', 'DELETE');
            body.append('_token', csrf);

            const response = await fetch(url, { method: 'POST', headers, body });
            const data = await response.json();

            if (!response.ok) {
                alert(data.message || 'No se pudo eliminar.');
                return;
            }

            flash(data.message || 'Eliminado.');

            if (type === 'contact') {
                document.querySelector(`[data-crm-contact-row="${id}"]`)?.remove();
                bumpStat('crmStatContacts', -1);
                bumpStat('crmTabCountContacts', -1);
                const total = Math.max(0, (parseInt(root.dataset.contactsTotal || '0', 10) || 0) - 1);
                root.dataset.contactsTotal = String(total);
                contactsSelectAllMatching = false;
                updateContactBulkBar();
            } else if (type === 'company') {
                document.querySelector(`[data-crm-company-row="${id}"]`)?.remove();
                bumpStat('crmStatCompanies', -1);
                bumpStat('crmTabCountCompanies', -1);
                const total = Math.max(0, (parseInt(root.dataset.companiesTotal || '0', 10) || 0) - 1);
                root.dataset.companiesTotal = String(total);
                updateCompanyBulkBar();
            } else if (type === 'deal') {
                window.location.reload();
            } else if (type === 'activity') {
                const row = document.querySelector(`[data-crm-activity-row="${id}"]`);
                const wasPending = row?.dataset.crmState === 'pending';
                row?.remove();
                if (wasPending) {
                    bumpStat('crmStatPending', -1);
                    bumpStat('crmTabCountActivities', -1);
                    bumpStat('crmActivitiesPendingCount', -1);
                }
                applyFilter('activities');
            }
        } catch (err) {
            alert('Error de conexión.');
        }
    }

    function setEmailTemplateStatus(message, isError) {
        const el = document.getElementById('crmEmailTemplateStatus');
        if (!el) return;
        el.textContent = message || '';
        el.className = 'small mt-1 ' + (isError ? 'text-danger' : 'text-muted');
    }

    async function loadEmailTemplates(selectedId) {
        const select = document.getElementById('crmEmailTemplateSelect');
        const listUrl = root.dataset.emailTemplates;
        if (!select || !listUrl) return;
        try {
            const response = await fetch(listUrl, { headers, credentials: 'same-origin' });
            const data = await response.json().catch(() => ({}));
            const templates = Array.isArray(data.templates) ? data.templates : [];
            select.innerHTML = '<option value="">Sin plantilla</option>';
            templates.forEach((template) => {
                const option = document.createElement('option');
                option.value = String(template.id);
                option.textContent = template.name;
                select.appendChild(option);
            });
            if (selectedId) select.value = String(selectedId);
        } catch (err) {
            setEmailTemplateStatus('No se pudieron cargar las plantillas.', true);
        }
    }

    async function openEmailModal(url, contextUrl, to, name, company) {
        if (!emailForm || !emailModal) return;
        emailSendUrl = url;
        emailForm.reset();
        if (emailEditor) emailEditor.innerHTML = '';
        if (emailBodyField) emailBodyField.value = '';
        if (emailHtmlSource()) emailHtmlSource().value = '';
        const htmlFile = document.getElementById('crmEmailHtmlFile');
        if (htmlFile) htmlFile.value = '';
        setEmailHtmlMode(false);
        setEmailMediaStatus('');
        setEmailTemplateStatus('');
        clearErrors('email');
        document.getElementById('crmEmailContactName').value = name || '';
        document.getElementById('crmEmailCompany').value = company || '';
        document.getElementById('crmEmailTo').value = to || '';
        document.getElementById('emailModalTitle').textContent = name ? `Email a ${name}` : 'Enviar correo';
        setEmailContact({
            name: name || '',
            first_name: (name || '').split(' ')[0] || '',
            company: company || '',
            email: to || '',
        });
        applyDefaultEmailGreeting();
        bootstrap.Modal.getOrCreateInstance(emailModal).show();
        loadEmailTemplates();

        if (!contextUrl) return;
        try {
            const response = await fetch(contextUrl, { headers, credentials: 'same-origin' });
            const data = await response.json().catch(() => ({}));
            if (!response.ok || !data.contact) return;
            const contact = data.contact;
            document.getElementById('crmEmailContactName').value = contact.name || '';
            document.getElementById('crmEmailCompany').value = contact.company || '';
            document.getElementById('crmEmailTo').value = contact.email || '';
            document.getElementById('emailModalTitle').textContent = contact.name ? `Email a ${contact.name}` : 'Enviar correo';
            setEmailContact(contact);
            if (emailEditorIsEmpty() || currentEmailHtml() === emailAutoGreeting) {
                applyDefaultEmailGreeting();
            }
        } catch (err) {
            setEmailTemplateStatus('No se pudieron leer el contacto y la empresa desde la base de datos.', true);
        }
    }

    async function applyEmailTemplate() {
        const select = document.getElementById('crmEmailTemplateSelect');
        const listUrl = root.dataset.emailTemplates;
        const id = select?.value || '';
        if (!id || !listUrl) {
            setEmailTemplateStatus('Selecciona una plantilla para usarla.', true);
            return;
        }
        try {
            const response = await fetch(`${listUrl}/${id}`, { headers, credentials: 'same-origin' });
            const data = await response.json().catch(() => ({}));
            if (!response.ok || !data.template) {
                setEmailTemplateStatus(data.message || 'No se pudo cargar la plantilla.', true);
                return;
            }
            const subject = document.getElementById('crmEmailSubject');
            if (subject) subject.value = personalizeEmailText(data.template.subject || '', false);
            applyEmailHtml(personalizeEmailText(data.template.body || '', true), false);
            const nameField = document.getElementById('crmEmailTemplateName');
            if (nameField) nameField.value = data.template.name || '';
            setEmailTemplateStatus(`Plantilla "${data.template.name}" cargada.`);
        } catch (err) {
            setEmailTemplateStatus('No se pudo cargar la plantilla.', true);
        }
    }

    function applyEmailHtml(html, announce) {
        const source = emailHtmlSource();
        if (source) source.value = html || '';
        if (emailEditor) emailEditor.innerHTML = html || '';
        setEmailHtmlMode(looksLikeHtmlTemplate(html));
        if (announce) {
            setEmailTemplateStatus('Plantilla HTML cargada. Puedes guardarla para reutilizarla.');
        }
    }

    async function previewEmailHtml(raw) {
        const previewUrl = root.dataset.emailTemplatePreview;
        if (!previewUrl) {
            applyEmailHtml(raw, true);
            return;
        }
        const response = await fetch(previewUrl, {
            method: 'POST',
            headers: { ...headers, 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({ body: raw }),
        });
        const data = await response.json().catch(() => ({}));
        if (!response.ok || !data.success) {
            throw new Error(data.message || 'No se pudo leer la plantilla HTML.');
        }
        applyEmailHtml(personalizeEmailText(data.body || '', true), true);
    }

    async function applyHtmlTemplate() {
        const file = document.getElementById('crmEmailHtmlFile')?.files?.[0];
        let raw = (emailHtmlSource()?.value || '').trim();
        try {
            if (file) {
                raw = (await file.text()).trim();
                if (emailHtmlSource()) emailHtmlSource().value = raw;
                const nameField = document.getElementById('crmEmailTemplateName');
                if (nameField && !nameField.value.trim()) {
                    nameField.value = file.name.replace(/\.(html|htm)$/i, '');
                }
            }
            if (!raw) {
                setEmailTemplateStatus('Sube un archivo .html o pega el código HTML.', true);
                return;
            }
            await previewEmailHtml(raw);
        } catch (err) {
            setEmailTemplateStatus(err.message || 'No se pudo cargar la plantilla HTML.', true);
        }
    }

    async function saveEmailTemplate() {
        const listUrl = root.dataset.emailTemplates;
        const name = (document.getElementById('crmEmailTemplateName')?.value || '').trim();
        const subject = document.getElementById('crmEmailSubject')?.value || '';
        syncEmailBody();
        if (!listUrl) return;
        if (!name) {
            setEmailTemplateStatus('Escribe un nombre para la plantilla.', true);
            return;
        }
        if (emailEditorIsEmpty()) {
            setEmailTemplateStatus('La plantilla necesita un mensaje o una imagen.', true);
            return;
        }
        try {
            const response = await fetch(listUrl, {
                method: 'POST',
                headers: { ...headers, 'Content-Type': 'application/json' },
                credentials: 'same-origin',
                body: JSON.stringify({
                    name,
                    subject: restoreEmailPlaceholders(subject),
                    body: restoreEmailPlaceholders(emailBodyField?.value || ''),
                }),
            });
            const data = await response.json().catch(() => ({}));
            if (!response.ok || !data.success) {
                const firstError = data.errors ? Object.values(data.errors).flat()[0] : '';
                setEmailTemplateStatus(firstError || data.message || 'No se pudo guardar la plantilla.', true);
                return;
            }
            await loadEmailTemplates(data.template?.id);
            setEmailTemplateStatus(data.message || 'Plantilla guardada.');
        } catch (err) {
            setEmailTemplateStatus('No se pudo guardar la plantilla.', true);
        }
    }

    async function deleteEmailTemplate() {
        const select = document.getElementById('crmEmailTemplateSelect');
        const listUrl = root.dataset.emailTemplates;
        const id = select?.value || '';
        if (!id || !listUrl) {
            setEmailTemplateStatus('Selecciona una plantilla para eliminarla.', true);
            return;
        }
        if (!window.confirm('¿Eliminar esta plantilla?')) return;
        try {
            const response = await fetch(`${listUrl}/${id}`, {
                method: 'DELETE',
                headers,
                credentials: 'same-origin',
            });
            const data = await response.json().catch(() => ({}));
            if (!response.ok || !data.success) {
                setEmailTemplateStatus(data.message || 'No se pudo eliminar la plantilla.', true);
                return;
            }
            await loadEmailTemplates();
            setEmailTemplateStatus(data.message || 'Plantilla eliminada.');
        } catch (err) {
            setEmailTemplateStatus('No se pudo eliminar la plantilla.', true);
        }
    }

    async function submitEmailForm(e) {
        e.preventDefault();
        if (!emailSendUrl) return;
        clearErrors('email');
        syncEmailBody();
        if (emailEditorIsEmpty()) {
            showErrors('email', { message: 'Escribe el mensaje o inserta una imagen.' });
            return;
        }
        const submitBtn = document.getElementById('crmEmailSubmit');
        if (submitBtn) submitBtn.disabled = true;

        const body = new FormData(emailForm);

        try {
            const response = await fetch(emailSendUrl, {
                method: 'POST',
                headers,
                body,
                credentials: 'same-origin',
            });
            const raw = await response.text();
            let data = {};
            try {
                data = raw ? JSON.parse(raw) : {};
            } catch (parseErr) {
                const hint = response.status === 419
                    ? 'Sesión expirada. Recarga la página e intenta de nuevo.'
                    : response.status === 404
                        ? 'Ruta de email no encontrada. Sube routes/web.php y ejecuta php artisan route:clear.'
                        : `El servidor respondió HTTP ${response.status} (no JSON). Revisa MAIL_* en .env y storage/logs/laravel.log.`;
                showErrors('email', { message: hint });
                return;
            }
            if (!response.ok) {
                showErrors('email', data);
                return;
            }
            bootstrap.Modal.getInstance(emailModal)?.hide();
            flash(data.message || 'Correo enviado.');
            window.location.reload();
        } catch (err) {
            showErrors('email', {
                message: 'No se pudo contactar al servidor (red/CSP). Recarga la página. Si persiste, revisa APP_URL y que uses https.',
            });
        } finally {
            if (submitBtn) submitBtn.disabled = false;
        }
    }

    // ---- Campaign history per contact ----
    const historyModalEl = document.getElementById('campaignHistoryModal');
    const historyModal = historyModalEl && window.bootstrap ? new bootstrap.Modal(historyModalEl) : null;

    function historyRowHtml(item) {
        const campaign = item.campaign_url
            ? `<a href="${escapeHtml(item.campaign_url)}" class="fw-semibold text-decoration-none text-reset">${escapeHtml(item.campaign)}</a>`
            : `<span class="fw-semibold">${escapeHtml(item.campaign)}</span>`;
        const subject = item.subject ? `<div class="small text-muted">${escapeHtml(item.subject)}</div>` : '';
        const opened = item.opened_at
            ? `<span class="text-success"><i class="bi bi-envelope-open"></i> ${item.open_count}</span><div class="small text-muted">${escapeHtml(item.opened_at)}</div>`
            : '<span class="text-muted">—</span>';
        const clicked = item.clicked_at
            ? `<span class="text-primary"><i class="bi bi-cursor"></i> ${item.click_count}</span><div class="small text-muted">${escapeHtml(item.clicked_at)}</div>`
            : '<span class="text-muted">—</span>';
        const detail = item.error
            ? `<span class="small text-danger" title="${escapeHtml(item.error)}">${escapeHtml(item.error)}</span>`
            : (item.campaign_url ? `<a href="${escapeHtml(item.campaign_url)}" class="btn btn-sm btn-outline-secondary">Ver campaña</a>` : '');
        return `
            <tr>
                <td>${campaign}${subject}</td>
                <td><span class="badge ${escapeHtml(item.status_class)}">${escapeHtml(item.status_label)}</span></td>
                <td class="text-nowrap">${escapeHtml(item.sent_at || '—')}</td>
                <td class="text-nowrap">${opened}</td>
                <td class="text-nowrap">${clicked}</td>
                <td class="text-end">${detail}</td>
            </tr>`;
    }

    async function openCampaignHistory(url, name) {
        if (!historyModal) return;
        const title = document.getElementById('campaignHistoryTitle');
        const subtitle = document.getElementById('campaignHistorySubtitle');
        const summary = document.getElementById('campaignHistorySummary');
        const status = document.getElementById('campaignHistoryStatus');
        const wrap = document.getElementById('campaignHistoryTableWrap');
        const body = document.getElementById('campaignHistoryBody');

        if (title) title.textContent = `Campañas de ${name || 'contacto'}`;
        if (subtitle) subtitle.textContent = '';
        if (summary) summary.innerHTML = '';
        if (body) body.innerHTML = '';
        if (wrap) wrap.classList.add('d-none');
        if (status) {
            status.textContent = 'Cargando…';
            status.classList.remove('d-none', 'text-danger');
        }
        historyModal.show();

        try {
            const res = await fetch(url, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
            const data = await res.json();
            if (!res.ok || !data.success) {
                throw new Error(data.message || 'No se pudo cargar el historial.');
            }

            if (subtitle) subtitle.textContent = data.contact?.email || '';
            if (summary) {
                const s = data.summary || {};
                summary.innerHTML = `
                    <div class="crm-history-stat"><span class="crm-history-stat-value">${s.total ?? 0}</span><span class="crm-history-stat-label">Campañas</span></div>
                    <div class="crm-history-stat"><span class="crm-history-stat-value">${s.sent ?? 0}</span><span class="crm-history-stat-label">Enviadas</span></div>
                    <div class="crm-history-stat"><span class="crm-history-stat-value text-success">${s.opened ?? 0}</span><span class="crm-history-stat-label">Abiertas</span></div>
                    <div class="crm-history-stat"><span class="crm-history-stat-value text-primary">${s.clicked ?? 0}</span><span class="crm-history-stat-label">Con clic</span></div>`;
            }

            const items = Array.isArray(data.items) ? data.items : [];
            if (items.length === 0) {
                if (status) status.textContent = 'Este contacto no ha recibido campañas.';
                return;
            }

            if (body) body.innerHTML = items.map(historyRowHtml).join('');
            if (status) status.classList.add('d-none');
            if (wrap) wrap.classList.remove('d-none');
        } catch (err) {
            if (status) {
                status.textContent = err.message || 'No se pudo cargar el historial.';
                status.classList.add('text-danger');
            }
        }
    }

    const whatsappModalEl = document.getElementById('whatsappHistoryModal');
    const whatsappModal = whatsappModalEl && window.bootstrap ? new bootstrap.Modal(whatsappModalEl) : null;

    async function openWhatsAppHistory(url, name) {
        if (!whatsappModal || !url) return;
        const title = document.getElementById('whatsappHistoryTitle');
        const subtitle = document.getElementById('whatsappHistorySubtitle');
        const status = document.getElementById('whatsappHistoryStatus');
        const list = document.getElementById('whatsappHistoryList');
        if (title) title.textContent = `WhatsApp de ${name || 'contacto'}`;
        if (subtitle) subtitle.textContent = '';
        if (list) {
            list.innerHTML = '';
            list.classList.add('d-none');
        }
        if (status) {
            status.textContent = 'Cargando…';
            status.classList.remove('d-none', 'text-danger');
        }
        whatsappModal.show();

        try {
            const res = await fetch(url, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
            const data = await res.json();
            if (!res.ok || !data.success) {
                throw new Error(data.message || 'No se pudo cargar WhatsApp.');
            }
            if (subtitle) subtitle.textContent = data.contact?.phone || '';
            const items = Array.isArray(data.items) ? data.items : [];
            if (status) status.classList.add('d-none');
            if (list) {
                list.classList.remove('d-none');
                list.innerHTML = items.length
                    ? items.map((item) => `
                        <div class="crm-whatsapp-bubble ${item.direction === 'inbound' ? 'crm-whatsapp-bubble--in' : 'crm-whatsapp-bubble--out'}">
                            <div>${escapeHtml(item.body || '')}</div>
                            <div class="crm-whatsapp-bubble-meta">${item.direction === 'inbound' ? 'Recibido' : 'Enviado'} · ${escapeHtml(item.received_at || '')}</div>
                        </div>`).join('')
                    : '<div class="text-muted">Este contacto todavía no ha escrito por WhatsApp.</div>';
            }
        } catch (err) {
            if (status) {
                status.textContent = err.message || 'No se pudo cargar WhatsApp.';
                status.classList.add('text-danger');
            }
        }
    }

    const timelineModalEl = document.getElementById('timelineHistoryModal');
    const timelineModal = timelineModalEl && window.bootstrap ? new bootstrap.Modal(timelineModalEl) : null;

    async function openTimelineHistory(url, name) {
        if (!timelineModal || !url) return;
        const title = document.getElementById('timelineHistoryTitle');
        const status = document.getElementById('timelineHistoryStatus');
        const list = document.getElementById('timelineHistoryList');
        if (title) title.textContent = `Historial de ${name || 'registro'}`;
        if (list) {
            list.innerHTML = '';
            list.classList.add('d-none');
        }
        if (status) {
            status.textContent = 'Cargando…';
            status.classList.remove('d-none', 'text-danger');
        }
        timelineModal.show();

        try {
            const res = await fetch(url, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
            const data = await res.json();
            if (!res.ok || !data.success) {
                throw new Error(data.message || 'No se pudo cargar el historial.');
            }
            const items = Array.isArray(data.items) ? data.items : [];
            if (status) status.classList.add('d-none');
            if (list) {
                list.classList.remove('d-none');
                list.innerHTML = items.length
                    ? items.map((item) => `
                        <li class="crm-timeline-item">
                            <div class="crm-timeline-title">${escapeHtml(item.title || item.event_type || '')}</div>
                            <div class="crm-timeline-meta">${escapeHtml(item.occurred_at || '')} · ${escapeHtml(item.event_type || '')}</div>
                        </li>`).join('')
                    : '<li class="text-muted">Todavía no hay eventos en el historial.</li>';
            }
        } catch (err) {
            if (status) {
                status.textContent = err.message || 'No se pudo cargar el historial.';
                status.classList.add('text-danger');
            }
        }
    }

    root.addEventListener('click', (e) => {
        const historyBtn = e.target.closest('[data-crm-campaigns]');
        if (historyBtn) {
            openCampaignHistory(historyBtn.dataset.crmCampaignsUrl, historyBtn.dataset.crmCampaignsName);
            return;
        }

        const whatsappBtn = e.target.closest('[data-crm-whatsapp]');
        if (whatsappBtn) {
            openWhatsAppHistory(whatsappBtn.dataset.crmWhatsappUrl, whatsappBtn.dataset.crmWhatsappName);
            return;
        }

        const shareBtn = e.target.closest('[data-crm-share]');
        if (shareBtn) {
            openContentShare(shareBtn.dataset.crmShareUrl, shareBtn.dataset.crmShareName);
            return;
        }

        const timelineBtn = e.target.closest('[data-crm-timeline]');
        if (timelineBtn) {
            openTimelineHistory(timelineBtn.dataset.crmTimelineUrl, timelineBtn.dataset.crmTimelineName);
            return;
        }

        const emailBtn = e.target.closest('[data-crm-email]');
        if (emailBtn) {
            openEmailModal(
                emailBtn.dataset.crmEmailUrl,
                emailBtn.dataset.crmEmailContext,
                emailBtn.dataset.crmEmailTo,
                emailBtn.dataset.crmEmailName,
                emailBtn.dataset.crmEmailCompany
            );
            return;
        }

        const openBtn = e.target.closest('[data-crm-open]');
        if (openBtn) {
            openCreate(openBtn.dataset.crmOpen);
            return;
        }

        const editBtn = e.target.closest('[data-crm-edit]');
        if (editBtn) {
            try {
                openEdit(editBtn.dataset.crmEdit, JSON.parse(editBtn.dataset.crmPayload));
            } catch (err) {
                console.error(err);
            }
            return;
        }

        const deleteBtn = e.target.closest('[data-crm-delete]');
        if (deleteBtn) {
            deleteEntity(deleteBtn.dataset.crmDelete, deleteBtn.dataset.crmUrl, deleteBtn.dataset.crmId);
        }
    });


    if (emailForm) {
        emailForm.addEventListener('submit', submitEmailForm);
    }
    document.getElementById('crmEmailTemplateLoad')?.addEventListener('click', applyEmailTemplate);
    document.getElementById('crmEmailTemplateSave')?.addEventListener('click', saveEmailTemplate);
    document.getElementById('crmEmailTemplateDelete')?.addEventListener('click', deleteEmailTemplate);
    document.getElementById('crmEmailHtmlApply')?.addEventListener('click', applyHtmlTemplate);
    document.getElementById('crmEmailHtmlFile')?.addEventListener('change', applyHtmlTemplate);
    document.getElementById('crmEmailModeHtml')?.addEventListener('click', () => {
        const source = emailHtmlSource();
        if (source && !emailHtmlMode) source.value = emailEditor?.innerHTML || source.value;
        setEmailHtmlMode(true);
    });
    document.getElementById('crmEmailModeVisual')?.addEventListener('click', () => {
        const html = emailHtmlSource()?.value || '';
        if (looksLikeHtmlTemplate(html)) {
            setEmailTemplateStatus('Esta plantilla HTML se edita en modo HTML para no perder tablas ni estilos.');
            setEmailHtmlMode(true);
            return;
        }
        if (emailEditor) emailEditor.innerHTML = html;
        setEmailHtmlMode(false);
    });
    document.querySelectorAll('[data-crm-email-insert]').forEach((btn) => {
        btn.addEventListener('click', () => insertContactField(btn.getAttribute('data-crm-email-insert')));
    });
    document.getElementById('crmEmailHtmlSource')?.addEventListener('input', () => {
        if (emailHtmlMode) {
            const preview = document.getElementById('crmEmailHtmlPreview');
            if (preview) preview.innerHTML = emailHtmlSource()?.value || '';
            syncEmailBody();
        }
    });

    const importForm = document.getElementById('crmImportForm');
    const importCommitBtn = document.getElementById('crmImportCommit');
    const importPreview = document.getElementById('crmImportPreview');
    const importTokenField = document.getElementById('crmImportToken');

    function resetImportPreview() {
        if (importPreview) importPreview.classList.add('d-none');
        if (importTokenField) importTokenField.value = '';
        if (importCommitBtn) importCommitBtn.classList.add('d-none');
        const submitBtn = document.getElementById('crmImportSubmit');
        if (submitBtn) submitBtn.classList.remove('d-none');
    }

    if (importForm) {
        importForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const errBox = document.getElementById('crmImportFormErrors');
            const okBox = document.getElementById('crmImportFormResult');
            const submitBtn = document.getElementById('crmImportSubmit');
            const type = document.getElementById('crmImportType')?.value || 'companies';
            if (errBox) {
                errBox.classList.add('d-none');
                errBox.innerHTML = '';
            }
            if (okBox) {
                okBox.classList.add('d-none');
                okBox.innerHTML = '';
            }
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Revisando…';
            }

            try {
                const previewUrl = type === 'contacts'
                    ? (root.getAttribute('data-import-preview') || importForm.action)
                    : importForm.action;
                const res = await fetch(previewUrl, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrf,
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: new FormData(importForm),
                    credentials: 'same-origin',
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok || data.success === false) {
                    let msg = data.message || 'No se pudo importar el archivo.';
                    if (data.errors) {
                        const list = Object.values(data.errors).flat();
                        if (list.length) msg = list.join('<br>');
                    }
                    if (Array.isArray(data.errors) && data.errors.length && typeof data.errors[0] === 'string') {
                        msg += '<br><br>' + data.errors.slice(0, 8).join('<br>');
                    }
                    if (errBox) {
                        errBox.innerHTML = msg;
                        errBox.classList.remove('d-none');
                    }
                    return;
                }

                if (data.preview) {
                    const summary = data.summary || {};
                    const summaryBox = document.getElementById('crmImportPreviewSummary');
                    const list = document.getElementById('crmImportPreviewList');
                    if (summaryBox) {
                        summaryBox.textContent = data.message || '';
                    }
                    if (list) {
                        list.innerHTML = (data.sample || []).map((row) => (
                            `<li><strong>${escapeHtml(row.email || 'sin email')}</strong> · ${escapeHtml(row.status)}${row.reason ? ' · ' + escapeHtml(row.reason) : ''}</li>`
                        )).join('');
                    }
                    if (importPreview) importPreview.classList.remove('d-none');
                    if (importTokenField) importTokenField.value = data.import_token || '';
                    if (submitBtn) submitBtn.classList.add('d-none');
                    if (importCommitBtn) importCommitBtn.classList.remove('d-none');
                    if (okBox) {
                        okBox.innerHTML = 'Revisa el resumen y confirma la importación.';
                        okBox.classList.remove('d-none');
                    }
                    return;
                }

                let detail = data.message || 'Importación completada.';
                if (Array.isArray(data.errors) && data.errors.length) {
                    detail += '<br><small class="text-muted">Avisos:<br>' + data.errors.slice(0, 8).join('<br>') + '</small>';
                }
                if (okBox) {
                    okBox.innerHTML = detail;
                    okBox.classList.remove('d-none');
                }
                flash(data.message || 'Importación completada.');
                setTimeout(() => window.location.reload(), 1500);
            } catch (err) {
                if (errBox) {
                    errBox.textContent = 'Error de red o tiempo de espera. Para archivos grandes use: php artisan crm:import-csv ruta/archivo.csv --type=companies';
                    errBox.classList.remove('d-none');
                }
            } finally {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = '<i class="bi bi-upload"></i> Importar';
                }
            }
        });
    }

    if (importCommitBtn) {
        importCommitBtn.addEventListener('click', async () => {
            const errBox = document.getElementById('crmImportFormErrors');
            const okBox = document.getElementById('crmImportFormResult');
            const token = importTokenField?.value || '';
            const action = document.getElementById('crmImportDuplicateAction')?.value || 'skip';
            if (!token) return;
            importCommitBtn.disabled = true;
            try {
                const body = new FormData();
                body.append('import_token', token);
                body.append('duplicate_action', action);
                const res = await fetch(root.getAttribute('data-import-commit'), {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrf,
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body,
                    credentials: 'same-origin',
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok || data.success === false) {
                    if (errBox) {
                        errBox.textContent = data.message || 'No se pudo confirmar la importación.';
                        errBox.classList.remove('d-none');
                    }
                    return;
                }
                if (okBox) {
                    okBox.textContent = data.message || 'Importación completada.';
                    okBox.classList.remove('d-none');
                }
                flash(data.message || 'Importación completada.');
                setTimeout(() => window.location.reload(), 1500);
            } catch (err) {
                if (errBox) {
                    errBox.textContent = 'Error de red al confirmar la importación.';
                    errBox.classList.remove('d-none');
                }
            } finally {
                importCommitBtn.disabled = false;
            }
        });
    }

    document.getElementById('crmImportModal')?.addEventListener('hidden.bs.modal', resetImportPreview);

    const kanban = document.getElementById('crmKanban');
    const lostModalEl = document.getElementById('lostReasonModal');
    const lostModal = lostModalEl && window.bootstrap ? new bootstrap.Modal(lostModalEl) : null;
    let pendingLost = null;

    async function moveDealStage(url, stage, lostReason) {
        const body = new FormData();
        body.append('_method', 'PATCH');
        body.append('stage', stage);
        if (lostReason) body.append('lost_reason', lostReason);
        const res = await fetch(url, {
            method: 'POST',
            headers,
            body,
            credentials: 'same-origin',
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok || data.success === false) {
            throw new Error(data.message || (data.errors && Object.values(data.errors).flat()[0]) || 'No se pudo cambiar la etapa.');
        }
        return data;
    }

    if (kanban) {
        let dragged = null;
        kanban.addEventListener('dragstart', (e) => {
            const card = e.target.closest('.crm-kanban-card');
            if (!card) return;
            dragged = card;
            e.dataTransfer.setData('text/plain', card.dataset.crmDealId || '');
        });
        kanban.querySelectorAll('.crm-kanban-col').forEach((col) => {
            col.addEventListener('dragover', (e) => {
                e.preventDefault();
                col.classList.add('is-drop');
            });
            col.addEventListener('dragleave', () => col.classList.remove('is-drop'));
            col.addEventListener('drop', async (e) => {
                e.preventDefault();
                col.classList.remove('is-drop');
                if (!dragged) return;
                const stage = col.dataset.crmKanbanStage;
                const url = dragged.dataset.crmStageUrl;
                if (!stage || !url) return;
                if (stage === 'lost') {
                    pendingLost = { url, card: dragged, col };
                    const input = document.getElementById('crmLostReasonInput');
                    if (input) input.value = '';
                    lostModal?.show();
                    return;
                }
                try {
                    await moveDealStage(url, stage);
                    col.querySelector('.crm-kanban-list')?.appendChild(dragged);
                    flash('Etapa actualizada.');
                } catch (err) {
                    flash(err.message || 'No se pudo mover la oportunidad.');
                }
            });
        });
    }

    document.getElementById('crmLostReasonConfirm')?.addEventListener('click', async () => {
        const reason = document.getElementById('crmLostReasonInput')?.value.trim() || '';
        if (!pendingLost || !reason) {
            flash('Indica el motivo de pérdida.');
            return;
        }
        try {
            await moveDealStage(pendingLost.url, 'lost', reason);
            pendingLost.col.querySelector('.crm-kanban-list')?.appendChild(pendingLost.card);
            lostModal?.hide();
            flash('Oportunidad marcada como perdida.');
        } catch (err) {
            flash(err.message || 'No se pudo marcar como perdida.');
        } finally {
            pendingLost = null;
        }
    });

    const quoteModalEl = document.getElementById('quoteModal');
    const quoteModal = quoteModalEl && window.bootstrap ? new bootstrap.Modal(quoteModalEl) : null;
    let quoteStoreUrl = '';

    async function openQuoteModal(btn) {
        if (!quoteModal) return;
        quoteStoreUrl = btn.dataset.crmQuotesStore || '';
        const currency = btn.dataset.crmCurrency || 'USD';
        const currencyField = document.getElementById('crmQuoteCurrency');
        const taxField = document.getElementById('crmQuoteTaxRate');
        const descriptionField = document.getElementById('crmQuoteDescription');
        const priceField = document.querySelector('#crmQuoteForm [name="unit_price"]');
        if (currencyField) currencyField.value = currency;
        if (taxField) taxField.value = currency === 'COP' ? '0.19' : '0';
        if (descriptionField && !descriptionField.value.trim()) {
            descriptionField.value = btn.dataset.crmDealTitle || '';
        }
        if (priceField && (!priceField.value || Number(priceField.value) === 0) && btn.dataset.crmDealAmount) {
            priceField.value = btn.dataset.crmDealAmount;
        }
        const existing = document.getElementById('quoteExisting');
        if (existing) existing.innerHTML = 'Cargando cotizaciones…';
        quoteModal.show();
        try {
            const res = await fetch(btn.dataset.crmQuotesUrl, { headers });
            const data = await res.json();
            const quotes = Array.isArray(data.quotes) ? data.quotes : [];
            if (existing) {
                existing.innerHTML = quotes.length
                    ? quotes.map((quote) => `
                        <div class="d-flex justify-content-between align-items-center border rounded p-2 mb-2">
                            <div><strong>${escapeHtml(quote.quote_number)}</strong> · ${escapeHtml(quote.currency)} ${Number(quote.grand_total).toFixed(2)} · ${escapeHtml(quote.status)}</div>
                            <div class="d-flex gap-2">
                                <a class="btn btn-sm btn-outline-dark" href="${quote.pdf_url}" target="_blank" rel="noopener">PDF</a>
                                <button type="button" class="btn btn-sm btn-dark" data-crm-quote-send="${quote.send_url}">Enviar</button>
                            </div>
                        </div>`).join('')
                    : '<div class="text-muted">Todavía no hay cotizaciones.</div>';
            }
        } catch (err) {
            if (existing) existing.textContent = 'No se pudieron cargar las cotizaciones.';
        }
    }

    document.getElementById('crmQuoteSubmit')?.addEventListener('click', async () => {
        const form = document.getElementById('crmQuoteForm');
        const errBox = document.getElementById('crmQuoteFormErrors');
        const okBox = document.getElementById('crmQuoteFormResult');
        if (!form || !quoteStoreUrl) return;
        const description = (form.querySelector('[name="item_description"]')?.value || '').trim();
        const quantity = form.querySelector('[name="quantity"]')?.value || '1';
        const unitPrice = form.querySelector('[name="unit_price"]')?.value || '0';
        if (!description) {
            if (errBox) {
                errBox.textContent = 'Escribe la descripción del ítem.';
                errBox.classList.remove('d-none');
            }
            return;
        }
        const body = new FormData();
        body.append('currency', form.querySelector('[name="currency"]')?.value || 'USD');
        body.append('discount_total', form.querySelector('[name="discount_total"]')?.value || '0');
        body.append('tax_rate', form.querySelector('[name="tax_rate"]')?.value || '0');
        body.append('items[0][description]', description);
        body.append('items[0][quantity]', quantity);
        body.append('items[0][unit_price]', unitPrice);
        try {
            const res = await fetch(quoteStoreUrl, { method: 'POST', headers, body, credentials: 'same-origin' });
            const data = await res.json().catch(() => ({}));
            if (!res.ok || data.success === false) {
                const firstError = data.errors ? Object.values(data.errors).flat()[0] : '';
                throw new Error(firstError || data.message || 'No se pudo crear la cotización.');
            }
            if (okBox) {
                okBox.textContent = data.message || 'Cotización creada.';
                okBox.classList.remove('d-none');
            }
            if (errBox) errBox.classList.add('d-none');
        } catch (err) {
            if (errBox) {
                errBox.textContent = err.message;
                errBox.classList.remove('d-none');
            }
        }
    });

    document.getElementById('quoteExisting')?.addEventListener('click', async (e) => {
        const btn = e.target.closest('[data-crm-quote-send]');
        if (!btn) return;
        try {
            const res = await fetch(btn.dataset.crmQuoteSend, { method: 'POST', headers, credentials: 'same-origin' });
            const data = await res.json().catch(() => ({}));
            flash(data.message || (res.ok ? 'Cotización enviada.' : 'No se pudo enviar.'));
        } catch (err) {
            flash('No se pudo enviar la cotización.');
        }
    });

    root.addEventListener('click', (e) => {
        const quoteBtn = e.target.closest('[data-crm-quote]');
        if (quoteBtn) {
            openQuoteModal(quoteBtn);
        }
    });

    const shareModalEl = document.getElementById('contentShareModal');
    const shareModal = shareModalEl && window.bootstrap ? new bootstrap.Modal(shareModalEl) : null;
    let shareUrl = '';

    async function openContentShare(url, name) {
        if (!shareModal || !url) return;
        shareUrl = url;
        const subtitle = document.getElementById('contentShareSubtitle');
        const select = document.getElementById('contentShareSelect');
        const result = document.getElementById('contentShareResult');
        if (subtitle) subtitle.textContent = name || '';
        if (result) result.classList.add('d-none');
        if (select) select.innerHTML = '<option value="">Cargando…</option>';
        shareModal.show();
        try {
            const res = await fetch(root.dataset.contentLibrary, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
            const data = await res.json();
            const items = Array.isArray(data.items) ? data.items : [];
            if (select) {
                select.innerHTML = items.length
                    ? items.map((item) => `<option value="${escapeHtml(item.type)}:${item.id}">${escapeHtml(item.type)} · ${escapeHtml(item.title || '')}</option>`).join('')
                    : '<option value="">No hay contenido publicado</option>';
            }
        } catch (err) {
            if (select) select.innerHTML = '<option value="">No se pudo cargar el contenido</option>';
        }
    }

    document.getElementById('contentShareGenerate')?.addEventListener('click', async () => {
        const select = document.getElementById('contentShareSelect');
        const value = select?.value || '';
        if (!shareUrl || !value.includes(':')) return;
        const [type, id] = value.split(':');
        const body = new FormData();
        body.append('_token', csrf);
        body.append('type', type);
        body.append('id', id);
        try {
            const res = await fetch(shareUrl, { method: 'POST', headers, body, credentials: 'same-origin' });
            const data = await res.json().catch(() => ({}));
            if (!res.ok || !data.success) {
                alert(data.message || 'No se pudo generar el enlace.');
                return;
            }
            const result = document.getElementById('contentShareResult');
            const input = document.getElementById('contentShareUrl');
            if (input) input.value = data.url || '';
            if (result) result.classList.remove('d-none');
            if (navigator.clipboard && data.url) {
                navigator.clipboard.writeText(data.url).catch(() => {});
            }
            flash(data.message || 'Enlace listo.');
        } catch (err) {
            alert('Error de conexión.');
        }
    });

    function selectedContactPayload() {
        const body = new FormData();
        body.append('_token', csrf);
        const allMatching = typeof contactsSelectAllMatching !== 'undefined' && contactsSelectAllMatching;
        if (allMatching) {
            body.append('all', '1');
            const q = (root.dataset.contactsQ || '').trim();
            const stage = (root.dataset.contactsStage || '').trim();
            if (q) body.append('q', q);
            if (stage) body.append('stage', stage);
        } else {
            selectedIds('contact').forEach((id) => body.append('ids[]', id));
        }
        return body;
    }

    document.getElementById('crmBulkStageApply')?.addEventListener('click', async () => {
        const stage = document.getElementById('crmBulkStage')?.value || '';
        if (!stage) return alert('Elige un estado.');
        const body = selectedContactPayload();
        body.append('lifecycle_stage', stage);
        const res = await fetch(root.dataset.bulkStage, { method: 'POST', headers, body, credentials: 'same-origin' });
        const data = await res.json().catch(() => ({}));
        if (!res.ok) return alert(data.message || 'No se pudo cambiar el estado.');
        flash(data.message || 'Estado actualizado.');
        window.location.reload();
    });

    document.getElementById('crmBulkSequenceApply')?.addEventListener('click', async () => {
        const sequenceId = document.getElementById('crmBulkSequence')?.value || '';
        if (!sequenceId) return alert('Elige una secuencia.');
        const body = selectedContactPayload();
        body.append('sequence_id', sequenceId);
        const res = await fetch(root.dataset.sequenceEnroll, { method: 'POST', headers, body, credentials: 'same-origin' });
        const data = await res.json().catch(() => ({}));
        if (!res.ok) return alert(data.message || 'No se pudo inscribir.');
        flash(data.message || 'Contactos inscritos.');
        window.location.reload();
    });

    document.getElementById('crmBulkExport')?.addEventListener('click', async () => {
        const body = selectedContactPayload();
        const res = await fetch(root.dataset.bulkExport, { method: 'POST', headers, body, credentials: 'same-origin' });
        if (!res.ok) {
            const data = await res.json().catch(() => ({}));
            return alert(data.message || 'No se pudo exportar.');
        }
        const blob = await res.blob();
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = 'contactos-crm.csv';
        link.click();
        URL.revokeObjectURL(url);
    });

    const emailSeqForm = document.getElementById('crmEmailSequenceForm');
    const emailSeqMode = document.getElementById('crmEmailSeqMode');
    const emailSeqStage = document.getElementById('crmEmailSeqStageWrap');
    const emailSeqContacts = document.getElementById('crmEmailSeqContacts');
    const syncEmailSeqMode = () => {
        const mode = emailSeqMode?.value || 'test';
        emailSeqStage?.classList.toggle('d-none', mode !== 'stage');
        emailSeqContacts?.classList.toggle('d-none', mode !== 'manual');
    };
    emailSeqMode?.addEventListener('change', syncEmailSeqMode);
    syncEmailSeqMode();

    emailSeqForm?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const form = e.currentTarget;
        const body = new FormData(form);
        body.append('_token', csrf);
        body.set('activate', e.submitter?.value === '1' ? '1' : '0');
        const res = await fetch(root.dataset.emailSequenceStore, { method: 'POST', headers, body, credentials: 'same-origin' });
        const data = await res.json().catch(() => ({}));
        if (!res.ok) return alert(data.message || Object.values(data.errors || {})[0]?.[0] || 'No se pudo crear la secuencia.');
        flash(data.message || 'Secuencia creada.');
        window.location.href = data.url || window.location.href;
    });

    document.getElementById('crmSequenceForm')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const form = e.currentTarget;
        const body = new FormData(form);
        body.append('_token', csrf);
        const step2 = form.querySelector('[name="steps[1][template_id]"]');
        if (step2 && !step2.value) {
            body.delete('steps[1][template_id]');
            body.delete('steps[1][delay_hours]');
            body.delete('steps[1][condition]');
        }
        const res = await fetch(root.dataset.sequenceStore, { method: 'POST', headers, body, credentials: 'same-origin' });
        const data = await res.json().catch(() => ({}));
        if (!res.ok) return alert(data.message || 'No se pudo crear la secuencia.');
        flash(data.message || 'Secuencia creada.');
        window.location.reload();
    });

    let activeWaPhone = '';
    let activeWaContactId = '';

    async function loadWaThread(phone, contactId, name) {
        activeWaPhone = phone || '';
        activeWaContactId = contactId || '';
        const title = document.getElementById('crmWaThreadName');
        const phoneEl = document.getElementById('crmWaThreadPhone');
        const bodyEl = document.getElementById('crmWaThreadBody');
        const leadBtn = document.getElementById('crmWaCreateLead');
        if (title) title.textContent = name || 'Conversación';
        if (phoneEl) phoneEl.textContent = phone || '';
        if (leadBtn) leadBtn.classList.toggle('d-none', Boolean(contactId));
        if (bodyEl) bodyEl.innerHTML = '<div class="text-muted">Cargando…</div>';
        const params = new URLSearchParams();
        if (phone) params.set('phone', phone);
        if (contactId) params.set('contact_id', contactId);
        try {
            const res = await fetch(`${root.dataset.whatsappThread}?${params.toString()}`, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
            const data = await res.json();
            const items = Array.isArray(data.items) ? data.items : [];
            if (bodyEl) {
                bodyEl.innerHTML = items.length
                    ? items.map((item) => `
                        <div class="crm-whatsapp-bubble ${item.direction === 'inbound' ? 'crm-whatsapp-bubble--in' : 'crm-whatsapp-bubble--out'}">
                            <div>${escapeHtml(item.body || '')}</div>
                            <div class="crm-whatsapp-bubble-meta">${item.direction === 'inbound' ? 'Recibido' : 'Enviado'} · ${escapeHtml(item.received_at || '')}${item.status ? ' · ' + escapeHtml(item.status) : ''}</div>
                        </div>`).join('')
                    : '<div class="text-muted">Sin mensajes.</div>';
            }
        } catch (err) {
            if (bodyEl) bodyEl.innerHTML = '<div class="text-danger">No se pudo cargar el chat.</div>';
        }
    }

    document.getElementById('crmWaList')?.addEventListener('click', (e) => {
        const item = e.target.closest('[data-crm-wa-thread]');
        if (!item) return;
        document.querySelectorAll('[data-crm-wa-thread]').forEach((el) => el.classList.remove('active'));
        item.classList.add('active');
        loadWaThread(item.dataset.phone, item.dataset.contactId, item.dataset.name);
    });

    document.getElementById('crmWaCreateLead')?.addEventListener('click', async () => {
        if (!activeWaPhone) return;
        const body = new FormData();
        body.append('_token', csrf);
        body.append('phone', activeWaPhone);
        const res = await fetch(root.dataset.whatsappLead, { method: 'POST', headers, body, credentials: 'same-origin' });
        const data = await res.json().catch(() => ({}));
        if (!res.ok) return alert(data.message || 'No se pudo crear el lead.');
        flash(data.message || 'Lead creado.');
        window.location.reload();
    });

    document.getElementById('crmWaCompose')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (!activeWaPhone) return alert('Selecciona una conversación.');
        const template = (document.getElementById('crmWaTemplate')?.value || document.getElementById('crmWaTemplateCustom')?.value || '').trim();
        const text = (document.getElementById('crmWaBody')?.value || '').trim();
        const body = new FormData();
        body.append('_token', csrf);
        body.append('phone', activeWaPhone);
        if (template) body.append('template', template);
        if (text) body.append('body', text);
        const res = await fetch(root.dataset.whatsappSend, { method: 'POST', headers, body, credentials: 'same-origin' });
        const data = await res.json().catch(() => ({}));
        if (!res.ok) return alert(data.message || 'No se pudo enviar.');
        flash(data.message || 'Mensaje enviado.');
        loadWaThread(activeWaPhone, activeWaContactId, document.getElementById('crmWaThreadName')?.textContent || '');
    });

    updateContactBulkBar();
    updateCompanyBulkBar();

    Object.keys(forms).forEach((type) => {
        const form = forms[type];
        if (!form) return;
        form.addEventListener('submit', (e) => {
            e.preventDefault();
            submitForm(type);
        });
    });
})();
