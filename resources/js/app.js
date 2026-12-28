// Confirmation avant suppression : <form data-confirm="Texte">
document.addEventListener('submit', (e) => {
    const msg = e.target.dataset.confirm;
    if (msg && !window.confirm(msg)) e.preventDefault();
});

// Aperçu d'une image choisie : <input type="file" data-preview="#id-img">
document.addEventListener('change', (e) => {
    const input = e.target;
    if (!input.matches('input[type=file][data-preview]') || !input.files[0]) return;
    const img = document.querySelector(input.dataset.preview);
    if (img) {
        img.src = URL.createObjectURL(input.files[0]);
        img.hidden = false;
    }
});

// Menu latéral sur mobile
document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-toggle-nav]');
    if (btn) document.getElementById('side').classList.toggle('max-lg:hidden');
});

// Copier un lien : <button data-copy="texte">
document.addEventListener('click', async (e) => {
    const btn = e.target.closest('[data-copy]');
    if (!btn) return;
    await navigator.clipboard.writeText(btn.dataset.copy);
    const old = btn.textContent;
    btn.textContent = 'Copié';
    setTimeout(() => (btn.textContent = old), 1500);
});

// Tableau de prospection : enregistrement automatique cellule par cellule
const sheet = document.querySelector('table.sheet');
if (sheet) {
    const token = sheet.dataset.token;
    const classes = JSON.parse(document.getElementById('status-classes').textContent);
    const send = (url, method, body) => fetch(url, {
        method,
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': token },
        body: body ? JSON.stringify(body) : undefined,
    }).then((r) => (r.ok ? r.json() : Promise.reject(r)));

    const flash = (el, cls) => {
        el.classList.remove('saved', 'failed');
        el.classList.add(cls);
        setTimeout(() => el.classList.remove(cls), cls === 'saved' ? 700 : 3000);
    };

    const save = (field) => {
        const row = field.closest('tr[data-row]');
        if (field.value === field.dataset.prev) return;
        send(row.dataset.url, 'PUT', { [field.name]: field.value || null })
            .then((res) => {
                field.dataset.prev = field.value;
                flash(field, 'saved');
                if (field.name === 'status') {
                    Object.values(classes).forEach((c) => field.classList.remove(...c.split(' ')));
                    field.classList.add(...classes[field.value].split(' '));
                }
                if (res.last_call) row.querySelector('[data-last]').textContent = res.last_call;
                row.querySelector('[data-calls]').textContent = res.calls;
                if (field.name === 'phone') {
                    const tel = row.querySelector('[data-tel]'), wa = row.querySelector('[data-wa]');
                    tel.href = field.value ? 'tel:' + field.value.replace(/[^\d+]/g, '') : '#';
                    tel.classList.toggle('invisible', !field.value);
                    wa.href = res.wa ? 'https://wa.me/' + res.wa : '#';
                    wa.classList.toggle('invisible', !res.wa);
                }
            })
            .catch(() => flash(field, 'failed'));
    };

    const timers = new WeakMap();
    sheet.addEventListener('focusin', (e) => {
        if (e.target.matches('.cell') && e.target.dataset.prev === undefined) e.target.dataset.prev = e.target.value;
    });
    sheet.addEventListener('change', (e) => e.target.matches('.cell') && save(e.target));
    sheet.addEventListener('input', (e) => {
        if (!e.target.matches('input.cell, textarea.cell')) return;
        clearTimeout(timers.get(e.target));
        timers.set(e.target, setTimeout(() => save(e.target), 900));
    });
    // Entrée dans une case = descendre à la même colonne (sauf dans les notes)
    sheet.addEventListener('keydown', (e) => {
        if (e.key !== 'Enter' || !e.target.matches('input.cell')) return;
        e.preventDefault();
        const td = e.target.closest('td'), next = td.parentElement.nextElementSibling;
        next?.children[td.cellIndex]?.querySelector('.cell')?.focus();
    });

    sheet.addEventListener('click', (e) => {
        const call = e.target.closest('[data-call]');
        if (call) {
            const row = call.closest('tr');
            send(call.dataset.call, 'POST').then((res) => {
                row.querySelector('[data-last]').textContent = res.last_call;
                row.querySelector('[data-calls]').textContent = res.calls;
                const sel = row.querySelector('select[name=status]');
                if (sel.value !== res.status) {
                    sel.value = res.status;
                    Object.values(classes).forEach((c) => sel.classList.remove(...c.split(' ')));
                    sel.classList.add(...classes[res.status].split(' '));
                }
            });
        }
        const del = e.target.closest('[data-delete]');
        if (del) {
            const row = del.closest('tr');
            const name = row.querySelector('[name=shop]').value || 'cette ligne';
            if (!window.confirm(`Supprimer ${name} ?`)) return;
            send(del.dataset.delete, 'DELETE').then(() => row.remove());
        }
    });

    document.querySelector('[data-add]')?.addEventListener('click', (e) => {
        send(e.currentTarget.dataset.add, 'POST', {}).then((res) => {
            const body = sheet.querySelector('[data-rows]');
            body.insertAdjacentHTML('afterbegin', res.row);
            document.querySelector('[data-empty]')?.classList.add('hidden');
            body.firstElementChild.querySelector('[name=shop]').focus();
        });
    });
}
