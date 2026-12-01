#!/usr/bin/env node
'use strict';
// Native disposable Polylang responses + shipped runtime, no owner plugin activation or grid writes.
const assert = require('node:assert/strict');
const fs = require('node:fs'), path = require('node:path');
const { expect } = require('@playwright/test');
const { browserType, browserName } = require('./browser-engine');
const fixturePath = path.resolve(process.argv[2] || '');
const testRoot = path.resolve(__dirname, '../tests/public-contracts');
assert(fixturePath.startsWith(testRoot + '/.native-polylang-') && path.basename(fixturePath) === 'languages.json', 'Only native runner output is accepted');
const fixture = JSON.parse(fs.readFileSync(fixturePath, 'utf8'));
const base = process.env.GM_TEST_URL || 'http://grid-master.local';
(async () => {
  const browser = await browserType.launch({ headless: true });
  try {
    const page = await browser.newPage();
    const errors = [], requests = [];
    let failNext = false;
    page.on('pageerror', error => errors.push(error.message));
    await page.route('**/wp-json/gridmaster/v2/grids/*/render', route => {
      const body = route.request().postDataJSON(); requests.push(body);
      assert.deepEqual(body.language, fixture.contexts[body.language?.code], 'Placement retains native server-issued language integrity');
      if (failNext) { failNext = false; return route.fulfill({ status: 503, contentType: 'application/json', body: JSON.stringify({ message: 'Native language fixture unavailable' }) }); }
      const key = [body.language.code, body.search || '', body.page || 1].join('|');
      assert(fixture.responses[key], 'Recorded native language response: ' + key);
      return route.fulfill({ contentType: 'application/json', body: JSON.stringify(fixture.responses[key]) });
    });
    await page.route(base + '/__gridmaster-language-fixture__*', route => route.fulfill({ contentType: 'text/html', body: '<!doctype html><html lang="en" dir="ltr"><head><meta name="viewport" content="width=device-width, initial-scale=1"></head><body><main>' + fixture.html + '</main></body></html>' }));
    await page.goto(base + '/__gridmaster-language-fixture__?lang=fr&campaign=keep#catalogue');
    await page.addStyleTag({ content: fs.readFileSync(path.resolve(__dirname, '../assets/css/frontend-v2.css'), 'utf8') });
    await page.evaluate(address => { window.gridmasterV2 = { restUrl: address + '/wp-json/gridmaster/v2/' }; }, base);
    await page.addScriptTag({ path: path.resolve(__dirname, '../assets/js/frontend-v2.js') });
    const grids = page.locator('.gm-v2-grid');
    assert.equal(await grids.count(), 2);
    const first = grids.nth(0), sibling = grids.nth(1);
    const search = first.locator('.gm-filter-search'), rtlSearch = sibling.locator('.gm-filter-search');
    await expect(first).toHaveAttribute('lang', 'fr-FR');
    await expect(first).toHaveAttribute('dir', 'ltr');
    await expect(sibling).toHaveAttribute('lang', 'ar');
    await expect(sibling).toHaveAttribute('dir', 'rtl');
    assert.equal(await rtlSearch.evaluate(node => getComputedStyle(node).direction), 'rtl');
    assert.equal(await rtlSearch.evaluate(node => getComputedStyle(node).paddingRight), '34px');
    assert.equal(await search.evaluate(node => getComputedStyle(node).paddingLeft), '34px');
    const rtlIcon = sibling.locator('.gm-search-icon');
    assert.equal(await rtlIcon.evaluate(node => getComputedStyle(node).right), '10px');
    await search.focus(); await expect(search).toBeFocused();
    const untouched = await sibling.locator('.gm-grid-item').allTextContents();
    await first.locator('.gm-page-btn[data-page="2"]').first().click();
    await expect(first.locator('.gm-grid-items')).toContainText('Native second fr');
    await search.fill('second');
    await expect.poll(() => requests.at(-1)?.search).toBe('second');
    await expect(first).not.toHaveClass(/gm-loading/);
    assert.equal(requests.at(-1).page, 1);
    await page.goBack();
    await expect(search).toHaveValue('');
    await expect(first.locator('.gm-grid-items')).toContainText('Native second fr');
    await page.goForward();
    await expect(search).toHaveValue('second');
    await expect(first).not.toHaveClass(/gm-loading/);
    assert.deepEqual(await sibling.locator('.gm-grid-item').allTextContents(), untouched);
    await rtlSearch.fill('missing');
    await expect(sibling.locator('.gm-no-results')).toBeVisible();
    assert.equal(requests.at(-1).language.code, 'ar');
    await sibling.locator('.gm-btn-reset').click();
    await expect(sibling.locator('.gm-grid-items')).toContainText('Native catalogue ar');
    failNext = true;
    const beforeFailure = await first.locator('.gm-grid-item').allTextContents();
    await search.fill('missing');
    await expect(first.locator('.gm-request-error')).toBeVisible();
    assert.deepEqual(await first.locator('.gm-grid-item').allTextContents(), beforeFailure);
    await first.locator('.gm-request-error button').click();
    await expect(first.locator('.gm-no-results')).toBeVisible();
    await first.locator('.gm-btn-reset').click();
    await expect(first.locator('.gm-grid-items')).toContainText('Native catalogue fr');
    const url = new URL(page.url());
    assert.equal(url.searchParams.get('lang'), 'fr'); assert.equal(url.searchParams.get('campaign'), 'keep'); assert.equal(url.hash, '#catalogue');
    await page.setViewportSize({ width: 375, height: 812 });
    for (const input of [search, rtlSearch]) {
      await expect(input).toBeVisible();
      assert(await input.evaluate(node => node.getBoundingClientRect().width <= node.closest('.gm-v2-grid').clientWidth));
    }
    const beforeDestroy = requests.length;
    await rtlSearch.fill('second');
    await sibling.evaluate(node => window.gridmasterDestroy(node));
    await page.waitForTimeout(400);
    assert.equal(requests.length, beforeDestroy, 'Language placement teardown cancels its pending search');
    assert.deepEqual(errors, []);
    console.log(browserName + ': PASS native Polylang recorded responses in browser: independent LTR/RTL semantics/search geometry, signed language, search/paging/history/reset/empty/retry/mobile/teardown. Native host activation/domain/translation-pack certification remains separate.');
  } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
