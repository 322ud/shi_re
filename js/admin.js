(() => {
  const init = () => {
    'use strict';
    const root = document.getElementById('shire-system-admin');
    if (!root) return;
    const output = document.getElementById('shire-admin-result');
    async function post(path, body) {
        const response = await fetch(OC.generateUrl('/apps/shi_re' + path), {
            method: 'POST', headers: { 'Content-Type': 'application/json', requesttoken: OC.requestToken },
            body: JSON.stringify(body),
        });
        const data = await response.json();
        if (!response.ok || !data.success) throw new Error(data.error || 'Aktion fehlgeschlagen.');
        return data;
    }
    root.querySelectorAll('[data-setting]').forEach(input => input.addEventListener('change', async () => {
        input.disabled = true;
        const key = input.dataset.setting;
        const path = key === 'allow_draft_deletion' ? '/admin/draft/settings' : '/admin/validator/settings';
        try { await post(path, { [key]: input.checked }); output.textContent = 'Gespeichert.';
            if (key === 'auto_update') {
                const install = document.getElementById('shire-install-validator');
                install.hidden = install.dataset.installed === 'yes' && input.checked;
            } }
        catch (error) { input.checked = !input.checked; output.textContent = error.message; }
        finally { input.disabled = false; }
    }));
    document.getElementById('shire-install-validator').addEventListener('click', async event => {
        event.target.disabled = true; output.textContent = 'INValidator wird eingerichtet …';
        try { await post('/admin/validator/install', {}); window.location.reload(); }
        catch (error) { output.textContent = error.message; }
        finally { event.target.disabled = false; }
    });
    document.getElementById('shire-check-system').addEventListener('click', () => window.location.reload());
  };
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init, {once: true});
  else init();
})();
