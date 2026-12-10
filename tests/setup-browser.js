'use strict';
const {chromium} = require('playwright');
const {execFileSync} = require('node:child_process');
const assert = require('node:assert/strict');
(async () => {
    const html = execFileSync('php', ['-r', `
        function p($value) { echo htmlspecialchars((string)$value, ENT_QUOTES); }
        $_ = ['readmeUrl' => '/nextcloud/index.php/apps/shi_re/readme', 'helpDocument' => 'master', 'saveUrl' => '/nextcloud/index.php/apps/shi_re/setup', 'appUrl' => '/nextcloud/index.php/apps/shi_re/',
            'settings' => ['validation_enabled' => 'yes', 'pdf_enabled' => 'yes', 'xml_embedding' => 'yes', 'pdf_validation' => 'yes', 'invoice_mail_enabled' => 'no', 'invoice_mail_recipient' => ''],
            'templateStatus' => ['checked' => '2026-12-10', 'changed' => true, 'error' => 'XRechnung: invalid', 'rows' => [['name' => 'XRechnung.xml', 'source' => 'Eigene Vorlage', 'date' => 'nicht bekannt', 'changed' => true]]],
            'messages' => [['time' => '2026-12-10', 'message' => '<b>Prüffehler</b>', 'error' => true]],
            'configUrl' => '/nextcloud/index.php/apps/files/?dir=/ShiRE/Config', 'nextNumber' => '26 043',
            'slaves' => ['carol'], 'migrationAvailable' => true, 'folder' => 'ShiRE', 'archiveStatus' => 'leer', 'archiveHasEntries' => false, 'archiveUrl' => '/nextcloud/index.php/apps/files/?dir=/ShiRE/Archiv', 'systemMailEnabled' => true];
        require 'templates/setup.php';
    `], {encoding: 'utf8'});
    const browser = await chromium.launch({executablePath: process.env.CHROMIUM_PATH || '/usr/bin/chromium', headless: true});
    try {
        const page = await browser.newPage(); const errors = [];
        page.on('pageerror', e => errors.push(e.message));
        await page.setContent(html);
        await page.addStyleTag({path: 'css/setup.css'});
        await page.addStyleTag({path: 'css/readme.css'});
        assert.equal(await page.locator('#shire-setup').evaluate(el => getComputedStyle(el).backgroundColor), 'rgb(255, 255, 255)');
        assert.equal(await page.locator('#shire-setup').evaluate(el => getComputedStyle(el).overflowY), 'hidden');
        assert.equal(await page.locator('#shire-settings .shire-option-help').count(), 6);
        assert.equal(await page.locator('#shire-setup-main').evaluate(el => getComputedStyle(el).overflowY), 'auto');
        assert.equal(await page.locator('#shire-setup-messages h3, #shire-setup-messages a').count(), 0);
        assert.equal(await page.locator('#shire-setup-main > :last-child').textContent(), 'Rechnung erstellen');
        const messagesBefore = await page.locator('#shire-setup-messages').boundingBox();
        await page.locator('#shire-setup-main').evaluate(el => { el.scrollTop = el.scrollHeight; });
        assert.deepEqual(await page.locator('#shire-setup-messages').boundingBox(), messagesBefore, 'Messages stay fixed while main content scrolls');
        assert.equal(messagesBefore.height, 160);


        assert.equal(await page.locator('#shire-setup-log b').count(), 0, 'Log content is escaped');
        assert.equal(await page.locator('#shire-template-status [data-action=restore_templates]').count(), 1, 'Restore belongs to main template area');
        assert.equal(await page.locator('#shire-setup-messages button').count(), 0);
        assert.equal(await page.locator('[data-action=activate_templates]').count(), 1);
        assert.equal(await page.locator('#shire-template-status th').count(), 3);
        assert.equal(await page.locator('#shire-template-status th').last().textContent(), '');
        assert.equal(await page.locator('#shire-skip-number input').inputValue(), '26 043');
        assert.equal(await page.getByRole('link', {name: 'Config', exact: true}).getAttribute('target'), '_blank');
        const help = page.getByRole('link', {name: 'Master-Anleitung (neues Fenster)', exact: true});
        assert.equal(await help.getAttribute('href'), '/nextcloud/index.php/apps/shi_re/readme?document=master#h-einrichtung-offnen');
        assert.equal(await help.locator('svg circle').count(), 2, 'Help uses the existing circled-i icon');
        await page.evaluate(() => {
            window.OC = {requestToken: 'token'}; window.calls = []; window.nonJson = false;
            window.fetch = async (url, options) => {
                calls.push({url, body: JSON.parse(options.body), token: options.headers.requesttoken});
                return {ok: true, headers: {get: () => window.nonJson ? 'text/html' : 'application/json'},
                    json: async () => ({success: true, users: [{uid: 'dave', label: '<b>Dave</b>'}]})};
            };
        });
        await page.addScriptTag({path: 'js/setup.js'});
        await page.locator('[name=pdf_enabled]').uncheck();
        await page.waitForFunction(() => calls.length === 1);
        assert.equal(await page.evaluate(() => calls[0].body.settings.pdf_enabled), 'no');
        assert.equal(await page.evaluate(() => calls[0].token), 'token');
        assert.equal(await page.evaluate(() => calls[0].url), '/nextcloud/index.php/apps/shi_re/setup');
        assert.equal(await page.locator('#shire-settings button').count(), 0);
        assert.deepEqual(await page.evaluate(() => calls[0].body.settings), {pdf_enabled: 'no'});
        const email = page.locator('[name=invoice_mail_recipient]');
        await email.fill('billing@example.org');
        assert.equal(await page.evaluate(() => calls.length), 1, 'Typing does not save');
        await email.blur();
        await page.waitForFunction(() => calls.length === 2);
        assert.deepEqual(await page.evaluate(() => calls[1].body.settings), {invoice_mail_recipient: 'billing@example.org'});
        await email.fill('invalid'); await email.blur();
        assert.equal(await page.evaluate(() => calls.length), 2, 'Invalid email is not saved');
        await email.fill(''); await email.blur();
        await page.waitForFunction(() => calls.length === 3);
        assert.equal(await page.evaluate(() => calls[2].body.settings.invoice_mail_recipient), '');
        // Hold one response while changing a second switch: both must be saved.
        await page.evaluate(() => {
            const original = window.fetch;
            window.fetch = async (...args) => {
                const result = await original(...args);
                if (window.hold) { window.hold = false; await new Promise(resolve => { window.release = resolve; }); }
                return result;
            };
            window.hold = true;
        });
        await page.locator('[name=validation_enabled]').uncheck();
        await page.waitForFunction(() => !!window.release);
        await page.locator('[name=xml_embedding]').uncheck();
        assert.equal(await page.evaluate(() => calls.length), 4);
        await page.evaluate(() => window.release());
        await page.waitForFunction(() => calls.length === 5);
        assert.deepEqual(await page.evaluate(() => calls.slice(3).map(call => call.body.settings)),
            [{validation_enabled: 'no'}, {xml_embedding: 'no'}]);
        await page.locator('#shire-user-picker summary').click();
        await page.waitForSelector('#shire-user-results button');
        assert.equal(await page.locator('#shire-user-results b').count(), 0, 'Search names are escaped');
        await page.locator('#shire-user-results button').click();
        await page.waitForFunction(() => !!document.querySelector('[data-uid="dave"]'));
        await page.locator('[data-remove-user="dave"]').click();
        await page.waitForFunction(() => !document.querySelector('[data-uid="dave"]'));
        await page.waitForSelector('#shire-user-results button');
        assert.equal(await page.locator('[data-action=clear_archive]').count(), 0);
        assert.equal(await page.getByRole('link', {name: 'Archiv öffnen'}).getAttribute('target'), '_blank');
        assert.ok((await page.getByRole('link', {name: 'Archiv öffnen'}).getAttribute('href')).includes('/ShiRE/Archiv'));
        await page.evaluate(() => {
            window.originalFetch = window.fetch;
            window.fetch = async () => ({ok: false, headers: {get: () => 'application/json'},
                json: async () => ({success: false, error: 'Übernahme-Konflikt: XRechnung.xml existiert mit anderem Inhalt.',
                    messages: [{time: '2026-12-10', error: true, message: 'Bisherige Daten übernehmen: Übernahme-Konflikt: XRechnung.xml existiert mit anderem Inhalt.'}]})});
        });
        await page.locator('[data-action=migrate]').click();
        await page.waitForFunction(() => document.getElementById('shire-setup-result').textContent === 'Daten aus Vorversion wurden nicht übernommen.');
        assert.equal(await page.locator('#shire-setup-log li').count(), 1);
        assert.ok((await page.locator('#shire-setup-log').textContent()).includes('Übernahme-Konflikt'));
        await page.evaluate(() => { window.fetch = window.originalFetch; });
        await page.evaluate(() => { window.nonJson = true; });
        await page.locator('[name=pdf_enabled]').click();
        await page.waitForFunction(() => document.getElementById('shire-setup-result').textContent.includes('Keine gültige JSON-Antwort'));
        assert.equal(await page.locator('[name=pdf_enabled]').isChecked(), false, 'Failed save restores the switch');
        assert.equal(await page.getByRole('link', {name: 'Rechnung erstellen', exact: true}).getAttribute('href'), '/nextcloud/index.php/apps/shi_re/');
        // Exercise the real form's setup button, including draft cancellation before navigation.
        await page.evaluate(() => {
            document.body.innerHTML = '<div id="myx-root" data-setup-url="#setup"></div><div class="myx-actions"><button>ShiRE schließen</button></div>';
            window.ShiRE = {button: (label, action) => {const b = document.createElement('button'); b.textContent = label; b.addEventListener('click', action); return b;}, post: async path => {window.cancelled = path;}};
        });
        await page.addScriptTag({path: 'js/views/form.js'}); await page.addStyleTag({path: 'css/style.css'});
        await page.evaluate(() => ShiRE.appendSetupButton(document.querySelector('.myx-actions')));
        const setup = page.getByRole('button', {name: 'Einrichtung', exact: true});
        assert.equal(await setup.evaluate(el => getComputedStyle(el).marginLeft), '32px');
        assert.equal(await setup.evaluate(el => getComputedStyle(el).color), 'rgb(176, 0, 32)');
        await setup.click(); await page.waitForFunction(() => window.cancelled === '/en16931/cancel');
        await page.evaluate(() => {document.getElementById('myx-root').dataset.setupUrl = ''; document.querySelector('.myx-actions').replaceChildren(); ShiRE.appendSetupButton(document.querySelector('.myx-actions'));});
        assert.equal(await page.getByRole('button', {name: 'Einrichtung'}).count(), 0, 'Slaves have no setup button');
        assert.deepEqual(errors, []);
        console.log('Setup browser passed: scoped settings, CSRF, search escaping, non-JSON errors, navigation and red master-only button.');
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exit(1); });
