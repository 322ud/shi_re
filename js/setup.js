(() => {
  const init = () => {
    'use strict';
    const root = document.getElementById('shire-setup');
    if (!root) return;
    const status = document.getElementById('shire-setup-result');
    const failureStatus = {
        migrate: 'Daten aus Vorversion wurden nicht übernommen.',
        settings: 'Einstellungen wurden nicht gespeichert.',
        assign: 'Nutzerzuordnung wurde nicht geändert.',
        clear_archive: 'Archiv wurde nicht geleert.',
        skip_number: 'Nummer wurde nicht übersprungen.',
        activate_templates: 'Vorlagen wurden nicht aktiviert. Der bisherige Stand bleibt gültig.',
        restore_templates: 'Geltende Vorlagen wurden nicht vollständig wiederhergestellt.',
        search: 'Nutzersuche ist fehlgeschlagen.',
    };
    const flashKey = 'shire-setup-status:' + root.dataset.saveUrl;
    try {
        status.textContent = sessionStorage.getItem(flashKey) || '';
        sessionStorage.removeItem(flashKey);
    } catch (_) { /* Status storage may be unavailable. */ }
    let queue = Promise.resolve();
    let pending = 0;
    function send(data, reload = true) {
        pending++;
        root.querySelectorAll('button').forEach(button => { button.disabled = true; });
        const request = queue.then(() => performSend(data, reload));
        queue = request.catch(() => {});
        return request;
    }
    async function performSend(data, reload) {
        root.querySelectorAll('button').forEach(button => { button.disabled = true; });
        status.textContent = 'Wird verarbeitet …';
        try {
            const response = await fetch(root.dataset.saveUrl, {
                method: 'POST', credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json', requesttoken: OC.requestToken },
                body: JSON.stringify(data),
            });
            if (!(response.headers.get('content-type') || '').includes('application/json')) {
                throw new Error('Keine gültige JSON-Antwort. Bitte App-Update und Routenregistrierung prüfen lassen.');
            }
            const result = await response.json();
            if (result.messages) {
                const log = document.getElementById('shire-setup-log');
                log?.replaceChildren(...result.messages.map(entry => {
                    const li = document.createElement('li'); li.textContent = entry.time + ' ' + entry.message;
                    if (entry.error) li.className = 'shire-message-error';
                    return li;
                }));
                if (log) log.scrollTop = log.scrollHeight;
            }
            if (!response.ok || !result.success) {
                // Keep server details in the log; report only the outcome below it.
                const message = result.messages?.some(entry => entry.error)
                    ? (failureStatus[data.action] || 'Aktion wurde nicht ausgeführt.')
                    : (result.error || 'Speichern fehlgeschlagen.');
                if (['activate_templates', 'restore_templates'].includes(data.action)) {
                    try { sessionStorage.setItem(flashKey, message); } catch (_) {}
                    window.location.reload(); return;
                }
                throw new Error(message);
            }
            status.textContent = 'Gespeichert.';
            if (reload) window.location.reload();
            return result;
        } catch (error) { status.textContent = error.message; }
        finally {
            pending--;
            if (!pending) root.querySelectorAll('button').forEach(button => { button.disabled = false; });
        }
    }
    const settingsForm = document.getElementById('shire-settings');
    settingsForm.addEventListener('submit', event => {
        event.preventDefault();
        settingsForm.querySelector('input[type="email"]').blur();
    });
    settingsForm.querySelectorAll('input').forEach(input => {
        const checkbox = input.type === 'checkbox';
        let saved = checkbox ? input.checked : input.value;
        input.addEventListener(checkbox ? 'change' : 'blur', async () => {
            if (!checkbox) {
                input.value = input.value.trim();
                if (!input.checkValidity()) {
                    status.textContent = 'Bitte eine gültige Mailadresse eingeben.';
                    return;
                }
            }
            const value = checkbox ? input.checked : input.value;
            if (value === saved) return;
            input.disabled = true;
            const result = await send({ action: 'settings', settings: {
                [input.name]: checkbox ? (value ? 'yes' : 'no') : value,
            } }, false);
            if (result) saved = value;
            else if (checkbox) input.checked = saved;
            else input.value = saved;
            input.disabled = false;
        });
    });
    const picker = document.getElementById('shire-user-picker');
    const filter = document.getElementById('shire-user-filter');
    const list = document.getElementById('shire-user-results');
    const assigned = document.getElementById('shire-assigned-users');
    const selected = new Set([...assigned.querySelectorAll('[data-uid]')].map(node => node.dataset.uid));
    let searchVersion = 0;
    async function loadUsers() {
        const version = ++searchVersion;
        const result = await send({ action: 'search', query: filter.value.trim() }, false);
        if (!result || version !== searchVersion) return;
        list.replaceChildren();
        result.users.filter(user => !selected.has(user.uid)).forEach(user => {
            const li = document.createElement('li');
            const button = document.createElement('button');
            button.type = 'button'; button.textContent = user.label + ' (' + user.uid + ')';
            button.addEventListener('click', async () => {
                if (!await send({ action: 'assign', uid: user.uid, enabled: true }, false)) return;
                selected.add(user.uid);
                const chip = document.createElement('span');
                chip.className = 'shire-user-chip'; chip.dataset.uid = user.uid;
                chip.append(document.createTextNode(user.label + ' '));
                const remove = document.createElement('button');
                remove.type = 'button'; remove.textContent = '×'; remove.dataset.removeUser = user.uid;
                remove.setAttribute('aria-label', user.label + ' entfernen');
                chip.append(remove); assigned.append(chip); li.remove();
            });
            li.append(button); list.append(li);
        });
        status.textContent = list.children.length ? 'Sichtbare Nutzer auswählen.' : 'Keine weiteren verfügbaren Nutzer gefunden.';
    }
    picker.addEventListener('toggle', () => { if (picker.open) loadUsers(); });
    let searchTimer;
    filter.addEventListener('input', () => {
        searchVersion++;
        clearTimeout(searchTimer); searchTimer = setTimeout(loadUsers, 250);
    });
    assigned.addEventListener('click', async event => {
        const button = event.target.closest('[data-remove-user]');
        if (!button) return;
        if (!await send({ action: 'assign', uid: button.dataset.removeUser, enabled: false }, false)) return;
        selected.delete(button.dataset.removeUser); button.closest('[data-uid]').remove();
        if (picker.open) loadUsers();
    });
    root.querySelector('[data-action="activate_templates"]')?.addEventListener('click', () => send({action: 'activate_templates'}));
    root.querySelector('[data-action="restore_templates"]')?.addEventListener('click', () => send({action: 'restore_templates'}));
    root.querySelector('[data-action="migrate"]')?.addEventListener('click', () => send({ action: 'migrate' }));
    root.querySelector('[data-action="clear_archive"]')?.addEventListener('click', () => {
        if (window.prompt('Alle Rechnungen dieses Archivs endgültig löschen? Zur Bestätigung „ja“ eingeben.') === 'ja') {
            send({ action: 'clear_archive', confirmation: 'ja' });
        }
    });
    document.getElementById('shire-skip-number').addEventListener('submit', event => {
        event.preventDefault(); send({ action: 'skip_number', number: event.target.elements.number.value.trim() });
    });
  };
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init, {once: true});
  else init();
})();
