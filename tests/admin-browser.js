'use strict';
const {chromium} = require('playwright');
const {execFileSync} = require('node:child_process');
const assert = require('node:assert/strict');
(async () => {
    const html = execFileSync('php', ['-r', `
        function p($value) { echo htmlspecialchars((string)$value, ENT_QUOTES); }
        function print_unescaped($value) { echo $value; }
        $_ = ['readmeUrl' => '/nextcloud/index.php/apps/shi_re/readme', 'status' => ['auto_update' => false, 'hide_navigation' => true, 'installed' => '1.0'],
            'buildInfo' => ['version' => '0.6.1', 'commit' => str_repeat('a', 40), 'commitDate' => '20.12.2026 13:35:00 UTC', 'modified' => true],
            'messageArea' => true, 'allowDraftDeletion' => false,
            'pdfStatus' => ['checks' => array_fill_keys(['libreoffice', 'java', 'mustang', 'verapdf'], ['version' => '1.0'])]];
        require 'templates/admin.php';
    `], {encoding: 'utf8'});
    const browser = await chromium.launch({executablePath: process.env.CHROMIUM_PATH || '/usr/bin/chromium', headless: true});
    try {
        const page = await browser.newPage(); const errors = [];
        page.on('pageerror', e => errors.push(e.message));
        await page.setContent(html);
        assert.match(await page.locator('#shire-system-admin').textContent(), /ShiRE 0\.6\.1/);
        assert.equal(await page.locator('code[title]').getAttribute('title'), 'a'.repeat(40));
        assert.equal(await page.locator('code[title]').textContent(), 'a'.repeat(12));
        assert.match(await page.locator('#shire-system-admin').textContent(), /Mit lokalen Änderungen/);
        await page.evaluate(() => {
            window.OC = {generateUrl: path => '/nextcloud/index.php' + path, requestToken: 'token'};
            window.calls = []; window.fail = false;
            window.fetch = async (url, options) => {
                calls.push({url, body: JSON.parse(options.body), token: options.headers.requesttoken});
                return {ok: !window.fail, json: async () => ({success: !window.fail, error: 'Speichern fehlgeschlagen'})};
            };
        });
        await page.addScriptTag({path: 'js/admin.js'});
        assert.equal(await page.locator('[data-setting]').count(), 4);
        assert.equal(await page.locator('#myx-pdf-templates, #myx-clear-archive, #myx-invoice-mail').count(), 0);
        assert.equal(await page.locator('.shire-option .shire-option-help').count(), 4);
        assert.equal(await page.locator('.shire-component').nth(1).textContent().then(s => s.trim()), 'LibreOffice 1.0');
        const install = page.locator('#shire-install-validator');
        assert.equal(await install.textContent(), 'manuell aktualisieren');
        await page.locator('[data-setting=auto_update]').check();
        await page.waitForFunction(() => document.getElementById('shire-install-validator').hidden);
        await page.locator('[data-setting=auto_update]').uncheck();
        await page.waitForFunction(() => !document.getElementById('shire-install-validator').hidden);
        await page.evaluate(() => { calls.length = 0; });
        const input = page.locator('[data-setting="allow_draft_deletion"]');
        await input.check(); await page.waitForFunction(() => calls.length === 1);
        assert.deepEqual(await page.evaluate(() => calls[0]), {url: '/nextcloud/index.php/apps/shi_re/admin/draft/settings', body: {allow_draft_deletion: true}, token: 'token'});
        await page.evaluate(() => { window.fail = true; });
        await input.click(); await page.waitForFunction(() => document.getElementById('shire-admin-result').textContent === 'Speichern fehlgeschlagen');
        assert.equal(await input.isChecked(), true, 'Failed change restores checkbox');
        assert.deepEqual(errors, []);
        console.log('Admin browser passed: global interface settings, removed tenant controls, CSRF, failed-save rollback.');
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exit(1); });
