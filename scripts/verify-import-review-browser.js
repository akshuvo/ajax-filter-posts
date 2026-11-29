#!/usr/bin/env node
'use strict';
const assert = require('node:assert/strict');
const { chromium } = require('@playwright/test');
(async () => {
  const browser = await chromium.launch({ headless: true });
  try {
    const page = await browser.newPage();
    const errors = [], blockedImports = [];
    page.on('pageerror', error => errors.push(error.message));
    await page.route('**/wp-json/gridmaster/**', async route => {
      const request = route.request();
      if (request.method() === 'POST' && /\/grids\/import(?:\?|$)/.test(request.url())) {
        blockedImports.push(request.postDataJSON());
        await new Promise(resolve => setTimeout(resolve, 300));
        return route.fulfill({ status: 503, contentType: 'application/json', body: JSON.stringify({ message: 'Fixture blocked the import write.' }) });
      }
      if (!['GET', 'HEAD'].includes(request.method()) && !/\/grids\/import\/validate(?:\?|$)/.test(request.url())) return route.abort();
      return route.continue();
    });
    const base = process.env.GM_TEST_URL || 'http://grid-master.local';
    await page.goto(base + '/wp-admin/?localwp_auto_login=1');
    await page.goto(base + '/wp-admin/admin.php?page=gridmaster');
    const trigger = page.locator('#gm-import-grid-trigger'); await trigger.click();
    const modal = page.locator('#gm-import-modal'), text = page.getByLabel('Grid definition JSON', { exact: true });
    const review = page.getByRole('button', { name: 'Review compatibility', exact: true });
    const submit = page.getByRole('button', { name: 'Import Grid', exact: true });
    const status = page.locator('#gm-import-status');
    await text.waitFor(); assert(await submit.isDisabled());
    assert(await text.evaluate(node => node === document.activeElement));
    await text.fill('{broken'); await review.click(); await status.getByText('Invalid JSON syntax.', { exact: true }).waitFor();
    await text.fill(JSON.stringify({ grid: { config: 'unreadable config', block_content: [] } })); await review.click();
    await status.getByText('Some entries cannot be preserved by import. Correct their configuration or card data and review again.', { exact: true }).waitFor();
    assert(await submit.isDisabled(), 'Malformed definitions cannot be mistaken for preserved dependency backups');
    const payload = { format: 'gridmaster-grid-v2', schema_version: 2, grid: { title: 'Unsaved import fixture', config: { source: { id: 'missing/browser-fixture', schema_version: 1 }, unknown_premium: { keep: 'retained' } }, block_content: '<!-- wp:missing/card /-->' } };
    await text.fill(JSON.stringify(payload)); await review.click();
    await page.locator('#gm-import-issues li').first().waitFor();
    await submit.waitFor({ state: 'visible' }); assert(await submit.isEnabled()); assert.equal(blockedImports.length, 0);
    assert.equal(await text.inputValue(), JSON.stringify(payload), 'Review preserves original unknown premium/source data');
    const close = page.getByRole('button', { name: 'Close modal', exact: true });
    await close.focus(); await page.keyboard.press('Shift+Tab'); assert(await submit.evaluate(node => node === document.activeElement));
    await text.fill(JSON.stringify({ ...payload, grid: { ...payload.grid, title: 'Changed unsaved fixture' } })); assert(await submit.isDisabled());
    await page.evaluate(() => {
      const nativeFetch = window.fetch; window.__gmReviewFixture = { hold: true, aborted: 0 };
      window.fetch = (url, options) => {
        if (String(url).includes('/import/validate') && window.__gmReviewFixture.hold) return new Promise((resolve, reject) => options.signal.addEventListener('abort', () => { window.__gmReviewFixture.aborted++; reject(new DOMException('Canceled', 'AbortError')); }, { once: true }));
        return nativeFetch(url, options);
      };
    });
    await review.click(); await page.getByRole('button', { name: 'Reviewing compatibility…', exact: true }).waitFor();
    await text.fill(JSON.stringify(payload)); await page.waitForFunction(() => window.__gmReviewFixture.aborted === 1);
    await review.click(); await page.getByRole('button', { name: 'Reviewing compatibility…', exact: true }).waitFor();
    await page.keyboard.press('Escape'); assert.equal(await modal.getAttribute('aria-hidden'), 'true');
    assert(await trigger.evaluate(node => node === document.activeElement));
    await page.waitForFunction(() => window.__gmReviewFixture.aborted === 2);
    await page.evaluate(() => { window.__gmReviewFixture.hold = false; });
    await trigger.click(); await review.click(); await page.locator('#gm-import-issues li').first().waitFor();
    await submit.click(); await status.getByText('Importing… Wait for the result before closing.', { exact: true }).waitFor();
    await page.keyboard.press('Escape'); assert.equal(await modal.getAttribute('aria-hidden'), 'false', 'Pending write is never presented as canceled');
    await status.getByText('Fixture blocked the import write.', { exact: true }).waitFor();
    assert.equal(blockedImports.length, 1); assert.deepEqual(blockedImports[0], payload); assert(await submit.isDisabled());
    await page.locator('#gm-import-file').setInputFiles({ name: 'oversized.json', mimeType: 'application/json', buffer: Buffer.alloc(5 * 1024 * 1024 + 1, 32) });
    await status.getByText('Choose JSON no larger than 5 MiB.', { exact: true }).waitFor(); assert.equal(await text.inputValue(), '');
    await page.evaluate(() => {
      window.__gmReaderOriginal = FileReader.prototype.readAsText;
      FileReader.prototype.readAsText = function() { queueMicrotask(() => this.dispatchEvent(new Event('error'))); };
    });
    await page.locator('#gm-import-file').setInputFiles({ name: 'unreadable.json', mimeType: 'application/json', buffer: Buffer.from('{}') });
    await status.getByText('The file could not be read. Try again or paste the JSON.', { exact: true }).waitFor();
    assert(await review.isEnabled()); assert(await submit.isDisabled());
    await page.evaluate(() => { FileReader.prototype.readAsText = window.__gmReaderOriginal; });
    await page.setViewportSize({ width: 375, height: 812 });
    await page.locator('#gm-import-file').setInputFiles({ name: 'fixture.json', mimeType: 'application/json', buffer: Buffer.from(JSON.stringify({ grid: { config: {}, block_content: '<!-- wp:gridmaster/title /-->' } })) });
    await page.waitForFunction(() => document.querySelector('#gm-import-json-text').value.includes('gridmaster/title'));
    await review.click(); await status.getByText('No missing dependencies were detected. Choose Import Grid to create the grids.', { exact: true }).waitFor();
    assert(await submit.isEnabled());
    await page.evaluate(() => {
      const nativeFetch = window.fetch, nativeSetTimeout = window.setTimeout;
      window.fetch = (url, options) => {
        if (/\/grids\/import$/.test(String(url))) return new Promise((resolve, reject) => options.signal.addEventListener('abort', () => reject(new DOMException('Timed out', 'AbortError')), { once: true }));
        return nativeFetch(url, options);
      };
      window.setTimeout = (callback, delay, ...args) => { if (delay === 30000) window.__gmWriteTimeout = callback; return nativeSetTimeout(callback, delay, ...args); };
    });
    await submit.click(); await status.getByText('Importing… Wait for the result before closing.', { exact: true }).waitFor();
    await page.evaluate(() => window.__gmWriteTimeout());
    await status.getByText('The import result could not be confirmed. Check All Grids before retrying to avoid duplicates.', { exact: true }).waitFor();
    assert(await submit.isDisabled()); await close.click();
    assert.deepEqual(errors, []);
    console.log('PASS portable review: real read-only dependency/native checks, retained JSON, malformed/large/file/mobile, edit/close abort, focus trap/restore and honest blocked write; zero owner grids imported');
  } finally { await browser.close(); }
})().catch(error => { console.error(error.message); process.exitCode = 1; });
