(() => {
  const init = () => {
    'use strict';
    const root = document.getElementById('shire-setup');
    if (!root) return;
    const status = document.getElementById('shire-setup-result');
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
            if (!response.ok || !result.success) throw new Error(result.error || 'Speichern fehlgeschlagen.');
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
    document.getElementById('shire-user-search').addEventListener('submit', async event => {
        event.preventDefault();
        const list = document.getElementById('shire-user-results');
        list.replaceChildren();
        const result = await send({ action: 'search', query: event.target.elements.query.value.trim() }, false);
        if (!result) return;
        status.textContent = result.users.length ? 'Sichtbare Nutzer:' : 'Keine verfügbaren Nutzer gefunden.';
        result.users.forEach(user => {
            const li = document.createElement('li');
            li.append(document.createTextNode(user.label + ' (' + user.uid + ') '));
            const button = document.createElement('button');
            button.type = 'button'; button.textContent = 'zuordnen';
            button.addEventListener('click', () => send({ action: 'assign', uid: user.uid, enabled: true }));
            li.append(button); list.append(li);
        });
    });
    root.querySelectorAll('[data-remove-user]').forEach(button => button.addEventListener('click', () => {
        send({ action: 'assign', uid: button.dataset.removeUser, enabled: false });
    }));
    root.querySelector('[data-action="migrate"]')?.addEventListener('click', () => send({ action: 'migrate' }));
    root.querySelector('[data-action="clear_archive"]').addEventListener('click', () => {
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
