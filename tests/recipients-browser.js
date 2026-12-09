'use strict';
const {chromium} = require('playwright');
const assert = require('node:assert/strict');
const path = require('node:path');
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
        await page.evaluate(async () => {
            const ns = window.ShiRE;
            ns.state = {};
            ns.releasePdfDownload = ns.startHeartbeat = ns.createXmlInvoice = () => {};
            ns.todayDE = () => '01.12.2026';
            window.recipients = [];
            ns.post = async () => ({ramID: '2026-1', seed: {typeCode: '380', buyer: {name: 'XML Empfänger', address: 'XML Straße'}}, recipients: window.recipients});
            await ns.startInvoice();
        });
        const name = page.locator('[name="buyer.name"]');
        assert.equal(await name.inputValue(), 'XML Empfänger');
        await name.press('ArrowDown');
        assert.equal(await name.inputValue(), 'XML Empfänger');
        await page.evaluate(async () => {
            window.recipients = [
                {name: 'Alpha GmbH', street: 'Straße 1', postcode: '12345', city: 'Berlin', country: 'DE'},
                {name: 'Zeta GmbH', street: 'Straße 2', postcode: '54321', city: 'Bonn', country: 'DE'},
                {name: 'Anna Privat', street: 'Rue 3', postcode: '75001', city: 'Paris', country: 'FR'},
            ];
            await window.ShiRE.startInvoice();
        });
        assert.equal(await name.inputValue(), 'Alpha GmbH');
        await name.press('ArrowUp');
        assert.equal(await name.inputValue(), 'Alpha GmbH');
        await page.locator('[name="buyer.reference"]').fill('AZ 123');
        await page.locator('[name="buyer.reference"]').press('ArrowDown');
        assert.equal(await name.inputValue(), 'Alpha GmbH');
        await page.locator('[name="buyer.city"]').press('ArrowDown');
        assert.equal(await name.inputValue(), 'Zeta GmbH');
        await name.press('ArrowDown');
        assert.equal(await name.inputValue(), 'Anna Privat');
        assert.equal(await page.locator('[name="buyer.country"]').inputValue(), 'FR');
        assert.equal(await page.locator('[name="buyer.reference"]').inputValue(), 'AZ 123');
        assert.equal(await page.evaluate(() => window.ShiRE.state.invoiceData.buyer.street), 'Rue 3');
        await name.press('ArrowDown');
        assert.equal(await name.inputValue(), 'Anna Privat');
        await name.press('ArrowUp');
        await page.evaluate(() => window.ShiRE.showInvoiceForm());
        assert.equal(await name.inputValue(), 'Zeta GmbH');
        await page.evaluate(() => { window.ShiRE.state.archiveDraft = {}; window.ShiRE.showInvoiceForm(); });
        await name.press('ArrowDown');
        assert.equal(await name.inputValue(), 'Zeta GmbH');
        await page.evaluate(async () => { window.recipients = []; await window.ShiRE.startInvoice(); });
        assert.equal(await name.inputValue(), 'XML Empfänger');
        assert.deepEqual(errors, []);
        console.log('Recipient browser tests passed.');
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
