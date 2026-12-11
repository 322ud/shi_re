'use strict';
const {chromium} = require('playwright');
const assert = require('node:assert/strict');
const path = require('node:path');
const fs = require('node:fs');
(async () => {
    const browser = await chromium.launch({executablePath: process.env.CHROMIUM_PATH || '/usr/bin/chromium', headless: true});
    try {
        const page = await browser.newPage();
        const errors = [];
        page.on('pageerror', error => errors.push(error.message));
        await page.setContent('<div id="myx-input"></div><div id="myx-output"></div>');
        await page.evaluate(() => { window.ShiRE = {}; });
        for (const file of ['js/dom.js', 'js/calc.js', 'js/draft.js', 'js/views/form.js']) {
            await page.addScriptTag({path: path.resolve(file)});
        }
        await page.addStyleTag({path: path.resolve('css/style.css')});
        await page.evaluate(() => {
            const ns = window.ShiRE;
            ns.state = {typeCode: '380', ramID: '2026-1', todayText: '12.11.2026',
                seller: {name: 'Aussteller', iban: 'DE123', vatId: 'DE987654321'},
                invoiceData: {buyer: {}, items: [{name: 'Leistung', quantity: 0, unitPrice: 100}], vatRate: 19, expenses: []}};
            ns.createXmlInvoice = () => {};
            ns.closeApp = () => { window.closeAppCalled = true; };
            ns.post = async path => {
                window.cancelPath = path;
                if (window.cancelFails) throw new Error('Entwurf konnte nicht gelöscht werden.');
            };
            ns.showInvoiceForm();
        });
        assert.equal(await page.evaluate(() => document.activeElement.name), 'buyer.reference');
        assert.equal(await page.evaluate(() => window.ShiRE.defaultInvoiceData({}).items[0].quantity), 0);
        assert.equal(await page.locator('.myx-seller, .myx-parties h2').count(), 0);
        assert.ok(!(await page.locator('#myx-input').textContent()).includes('DE987654321'));
        assert.equal(await page.locator('.myx-vat-text').textContent(), 'MwSt (19 %)');
        assert.equal(await page.locator('.myx-grand-total-spacer').textContent(), 'Summe');
        const closeButton = page.getByRole('button', {name: 'ShiRE schließen', exact: true});
        assert.equal(await closeButton.isVisible(), true);
        const archiveBounds = await page.getByRole('button', {name: 'Archiv', exact: true}).boundingBox();
        const closeBounds = await closeButton.boundingBox();
        assert.ok(closeBounds.x >= archiveBounds.x + archiveBounds.width);
        assert.equal(closeBounds.y, archiveBounds.y);
        await page.evaluate(() => { window.cancelFails = true; });
        await closeButton.click();
        assert.equal(await page.evaluate(() => Boolean(window.closeAppCalled)), false);
        assert.equal(await closeButton.isEnabled(), true);
        await page.evaluate(() => { window.cancelFails = false; });
        await closeButton.click();
        assert.equal(await page.evaluate(() => window.cancelPath), '/en16931/cancel');
        assert.equal(await page.evaluate(() => window.closeAppCalled), true);
        const fields = ['buyer.reference', 'item.description', 'item.quantity'];
        const background = field => field.evaluate(el => getComputedStyle(el).backgroundColor);
        const color = field => field.evaluate(el => getComputedStyle(el).color);
        assert.equal(await color(page.locator('[name="item.quantity"]')), 'rgb(204, 0, 0)', 'Zero hours are red');
        for (const name of fields) {
            const field = page.locator(`[name="${name}"]`);
            await field.fill('');
            assert.equal(await color(field), 'rgb(204, 0, 0)', 'Empty field text is red');
            assert.notEqual(await background(field), 'rgb(252, 228, 236)', 'No pink background');
            assert.equal(await field.evaluate(el => getComputedStyle(el, '::placeholder').color), 'rgb(204, 0, 0)');
            await field.fill(name === 'item.quantity' ? '2' : 'Eingabe');
            assert.notEqual(await color(field), 'rgb(204, 0, 0)', 'Filled field stays neutral');
            await field.fill('');
            assert.equal(await color(field), 'rgb(204, 0, 0)', 'Clearing restores red');
        }
        await page.locator('[name="buyer.reference"]').focus();
        for (const name of ['item.description']) {
            await page.keyboard.press('Tab');
            assert.equal(await page.evaluate(() => document.activeElement.name), name);
        }
        await page.keyboard.press('Tab');
        assert.equal(await page.evaluate(() => document.activeElement.textContent), 'Rechnung erstellen');
        for (const name of ['item.description', 'buyer.reference']) {
            await page.keyboard.press('Shift+Tab');
            assert.equal(await page.evaluate(() => document.activeElement.name), name);
        }
        for (const name of ['item.name', 'buyer.name', 'buyer.street', 'buyer.postcode', 'buyer.city', 'buyer.country', 'buyer.reference', 'item.description']) {
            const field = page.locator(`[name="${name}"]`);
            await field.fill('A');
            const short = (await field.boundingBox()).width;
            await field.fill('Längerer Inhalt zum Prüfen');
            assert.ok((await field.boundingBox()).width > short, name + ' grows');
            await field.fill('A');
            assert.ok((await field.boundingBox()).width <= short + 1, name + ' shrinks');
        }
        await page.locator('[name="item.name"]').fill('Beratung & Prüfung');
        assert.equal(await page.evaluate(() => window.ShiRE.collectFormData().items[0].name), 'Beratung & Prüfung');
        for (const [key, value] of Object.entries({postcode: 'VA 23223', city: 'Midlothian', country: 'US'})) {
            await page.locator(`[name="buyer.${key}"]`).fill(value);
        }
        const postcode = await page.locator('[name="buyer.postcode"]').boundingBox();
        const city = await page.locator('[name="buyer.city"]').boundingBox();
        const country = await page.locator('[name="buyer.country"]').boundingBox();
        assert.ok(city.x - postcode.x - postcode.width <= 4, 'Single space after postcode');
        assert.ok(country.x - city.x - city.width <= 5, 'Only slash before country');
        assert.equal(city.y, postcode.y);
        assert.equal(country.y, city.y);
        // Mimic host typography that cannot reliably be measured with canvas.font.
        await page.addStyleTag({content: '#myx-invoice-form input, #myx-invoice-form textarea { font-family: sans-serif; letter-spacing: 0.6px; }'});
        for (const name of ['buyer.reference', 'item.description']) {
            const field = page.locator(`[name="${name}"]`);
            await field.fill('');
            assert.ok(await field.evaluate(el => {
                const style = getComputedStyle(el, '::placeholder');
                const probe = document.createElement('span');
                probe.textContent = el.placeholder;
                Object.assign(probe.style, {fontFamily: style.fontFamily, fontSize: style.fontSize, letterSpacing: style.letterSpacing, whiteSpace: 'pre'});
                document.body.appendChild(probe);
                const fits = el.clientWidth >= probe.getBoundingClientRect().width;
                probe.remove();
                return fits;
            }), name + ' placeholder fits');
        }
        const lefts = await page.locator('[name="buyer.name"], [name="buyer.street"], [name="buyer.postcode"], [name="buyer.reference"], [name="item.description"]').evaluateAll(fields => fields.map(el => el.getBoundingClientRect().x + parseFloat(getComputedStyle(el).paddingLeft)));
        assert.ok(Math.max(...lefts) - Math.min(...lefts) < 1, 'Text starts at the same left edge');
        const xml = fs.readFileSync(path.resolve('config/XRechnung.xml'), 'utf8');
        const vatId = await page.evaluate(xml => window.ShiRE.parseArchivedInvoice(xml).seller.vatId, xml);
        assert.ok(vatId && xml.includes(vatId), 'Archive reads VAT registration with VA scheme');
        await page.evaluate(() => {
            window.ShiRE.state.archiveDraft = true;
            window.ShiRE.showInvoiceForm();
        });
        assert.equal(await page.locator('.myx-seller, .myx-parties h2').count(), 0);
        assert.equal(await page.locator('[name="buyer.name"]').getAttribute('readonly'), '');
        await page.evaluate(() => { window.ShiRE.state.archiveDraft = false; });
        const cancellationXml = fs.readFileSync(path.resolve('config/Storno.xml'), 'utf8');
        await page.evaluate(xml => {
            const ns = window.ShiRE;
            Object.assign(ns.state, ns.parseArchivedInvoice(xml));
            ns.state.ramID = '26 202';
            ns.state.todayText = '17.11.2026';
            ns.state.cancellationFilename = '26 201.xml';
            ns.state.invoiceData.items[0].description = 'Entwicklungsleistung';
            ns.state.validationActive = false;
            ns.createXmlInvoice = () => { window.cancellationCreated = true; };
            ns.showInvoiceForm();
        }, cancellationXml);
        assert.ok((await page.locator('h1').textContent()).startsWith('neue Storno-Rechnung'));
        assert.equal(await page.locator('[name="item.name"]').getAttribute('readonly'), '');
        assert.equal(await page.locator('[name="item.quantity"]').count(), 0);
        assert.equal(await page.locator('.myx-seller, .myx-parties h2').count(), 0);
        assert.deepEqual(await page.locator('.myx-actions button:visible').allTextContents(), ['Storno-Rechnung erstellen', 'neue Rechnung', 'ShiRE schließen']);
        assert.equal(await page.locator('#myx-invoice-form input:not([readonly]), #myx-invoice-form textarea:not([readonly])').count(), 2);
        assert.equal(await page.locator('[name="item.description"]').inputValue(), 'Entwicklungsleistung');
        assert.equal(await page.locator('.myx-grand-total').textContent(), '-119,00 €');
        assert.equal(await page.locator('.myx-cancellation-reference').textContent(), 'aus 26 000: ');
        assert.equal(await page.locator('.myx-cancellation-reference input, .myx-cancellation-reference textarea').count(), 0);
        assert.equal(await page.locator('[name="basisTotal"]').inputValue(), '-100,00');
        await page.locator('[name="basisTotal"]').fill('-12,50');
        await page.locator('[name="item.description"]').fill('Teilbetrag');
        assert.equal(await page.locator('.myx-vat-total').textContent(), '-2,38 €');
        assert.equal(await page.locator('.myx-grand-total').textContent(), '-14,88 €');
        assert.equal(await page.evaluate(() => window.ShiRE.collectFormData().basisTotal), '-12,50');
        assert.equal(await page.evaluate(() => window.ShiRE.collectFormData().items[0].description), 'Teilbetrag');
        assert.equal(await page.locator('.myx-cancellation-reference').textContent(), 'aus 26 000: ');
        await page.locator('[name="basisTotal"]').fill('12,50');
        assert.equal(await page.getByRole('button', {name: 'Storno-Rechnung erstellen', exact: true}).isDisabled(), true);
        await page.locator('[name="basisTotal"]').fill('-12,50');
        await page.getByRole('button', {name: 'Storno-Rechnung erstellen', exact: true}).click();
        assert.equal(await page.evaluate(() => window.cancellationCreated), true);
        await page.evaluate(() => {
            window.closeAppCalled = false;
            window.ShiRE.stopHeartbeat = () => { window.heartbeatStopped = true; };
            window.ShiRE.startInvoice = async () => { window.newInvoiceStarted = true; };
        });
        await page.evaluate(() => { window.cancelFails = true; });
        await page.getByRole('button', {name: 'neue Rechnung', exact: true}).click();
        assert.equal(await page.evaluate(() => Boolean(window.newInvoiceStarted)), false);
        assert.equal(await page.getByRole('button', {name: 'neue Rechnung', exact: true}).isEnabled(), true);
        await page.evaluate(() => { window.cancelFails = false; });
        await page.getByRole('button', {name: 'neue Rechnung', exact: true}).click();
        assert.equal(await page.evaluate(() => window.newInvoiceStarted && window.heartbeatStopped), true);
        assert.equal(await page.evaluate(() => window.cancelPath), '/en16931/cancel');
        await page.getByRole('button', {name: 'ShiRE schließen', exact: true}).click();
        assert.equal(await page.evaluate(() => window.closeAppCalled), true);

        assert.deepEqual(errors, []);
        console.log('Invoice form browser: hidden issuer in invoice views, red empty inputs and zero hours, forward/reverse tab order and archived VAT ID passed.');
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exit(1); });
