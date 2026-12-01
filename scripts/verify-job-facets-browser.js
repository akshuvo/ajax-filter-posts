#!/usr/bin/env node
'use strict';
// Official WPJM's disposable backend produces this temporary HTML/response fixture.
// Browser uses shipped assets with recorded native responses; no owner grid writes.
const assert = require('node:assert/strict');
const fs = require('node:fs'), path = require('node:path');
const { expect } = require('@playwright/test');
const { browserType, browserName } = require('./browser-engine');
const fixturePath = path.resolve(process.argv[2] || '');
const testRoot = path.resolve(__dirname, '../tests/public-contracts');
assert(fixturePath.startsWith(testRoot + '/.native-job-manager-') && path.basename(fixturePath) === 'job-facets.json', 'Only the native runner temporary fixture is accepted');
const fixture = JSON.parse(fs.readFileSync(fixturePath, 'utf8'));
const base = process.env.GM_TEST_URL || 'http://grid-master.local';
(async () => {
  const browser = await browserType.launch({ headless: true });
  try {
    const page = await browser.newPage();
    const requests = [], errors = [];
    let failNext = false;
    page.on('pageerror', error => errors.push(error.message));
    await page.route('**/wp-json/gridmaster/v2/grids/*/render', async route => {
      const body = route.request().postDataJSON(); requests.push(body);
      if (failNext) { failNext = false; return route.fulfill({ status: 503, contentType: 'application/json', body: JSON.stringify({ message: 'Fixture network failure' }) }); }
      const key = [body.meta?.gm_wpjm_remote || '', body.meta?.gm_wpjm_location || '', body.page || 1].join('|');
      assert(fixture.responses[key], 'Browser state has a recorded native response: ' + key);
      return route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify(fixture.responses[key]) });
    });
    // Real local origin for history, intercepted document avoids a second owner-site runtime.
    await page.route(base + '/__gridmaster-native-fixture__*', route => route.fulfill({ contentType: 'text/html', body: '<!doctype html><html><head><meta name="viewport" content="width=device-width, initial-scale=1"></head><body><main>' + fixture.html + '</main></body></html>' }));
    await page.goto(base + '/__gridmaster-native-fixture__?campaign=keep#jobs');
    for (const file of ['../assets/css/frontend-v2.css', '../../gridmaster-pro/assets/css/modules/facets.css']) {
      await page.addStyleTag({ content: fs.readFileSync(path.resolve(__dirname, file), 'utf8') });
    }
    await page.evaluate(address => { window.gridmasterV2 = { restUrl: address + '/wp-json/gridmaster/v2/', loadingText: 'Loading…' }; }, base);
    await page.addScriptTag({ path: path.resolve(__dirname, '../assets/js/frontend-v2.js') });
    const grids = page.locator('.gm-v2-grid');
    assert.equal(await grids.count(), 2);
    const first = grids.nth(0), sibling = grids.nth(1);
    const remote = first.getByRole('combobox', { name: 'Work location', exact: true });
    const location = first.getByRole('textbox', { name: 'Job location', exact: true });
    const siblingCards = await sibling.locator('.gm-grid-item').allTextContents();
    const waitIdle = () => expect(first).not.toHaveClass(/gm-loading/);
    await remote.focus();
    await expect(remote).toBeFocused();
    assert.notEqual(await remote.evaluate(node => getComputedStyle(node).borderStyle), 'none');
    await remote.selectOption('remote'); await waitIdle();
    assert.equal(requests.at(-1).meta.gm_wpjm_remote, 'remote');
    await expect(first.locator('.gm-active-filter-chip[data-chip-key="gm_wpjm_remote"]')).toContainText('Work location: Remote');
    assert.match(await first.locator('.gm-grid-items').textContent(), /Visitor remote-london/, JSON.stringify(requests.at(-1)));
    await location.fill('Paris');
    await expect.poll(() => requests.at(-1)?.meta?.gm_wpjm_location).toBe('Paris'); await waitIdle();
    assert.match(await first.locator('.gm-grid-items').textContent(), /Visitor remote-paris/);
    await expect(first.locator('.gm-active-filter-chip[data-chip-key="gm_wpjm_location"]')).toContainText('Job location: Paris');
    assert.deepEqual(await sibling.locator('.gm-grid-item').allTextContents(), siblingCards);
    assert.equal(await sibling.getByRole('combobox', { name: 'Work location', exact: true }).inputValue(), '');
    await page.goBack();
    await expect(location).toHaveValue(''); await waitIdle();
    await page.goForward();
    await expect(location).toHaveValue('Paris'); await waitIdle();
    await first.locator('.gm-active-filter-chip[data-chip-key="gm_wpjm_location"]').click(); await waitIdle();
    await expect(location).toHaveValue('');
    assert.equal(requests.at(-1).meta.gm_wpjm_remote, 'remote');
    failNext = true;
    const beforeFailure = await first.locator('.gm-grid-item').allTextContents();
    await remote.selectOption('onsite');
    await expect(first.locator('.gm-request-error')).toBeVisible();
    assert.deepEqual(await first.locator('.gm-grid-item').allTextContents(), beforeFailure);
    await first.locator('.gm-request-error button').click(); await waitIdle();
    assert.match(await first.locator('.gm-grid-items').textContent(), /Visitor missing-london/);
    await location.fill('London');
    await first.getByRole('button', { name: 'Reset all filters', exact: true }).click(); await waitIdle();
    const resetCount = requests.length;
    await page.waitForTimeout(400);
    assert.equal(requests.length, resetCount, 'Reset cancels pending location debounce');
    assert.deepEqual(requests.at(-1).meta, {});
    await expect(remote).toHaveValue(''); await expect(location).toHaveValue('');
    assert(page.url().includes('campaign=keep') && page.url().endsWith('#jobs'));
    await page.setViewportSize({ width: 375, height: 812 });
    await expect(remote).toBeVisible(); await expect(location).toBeVisible();
    assert(await location.evaluate(node => node.getBoundingClientRect().width <= node.closest('.gm-v2-grid').clientWidth));
    assert.equal(await location.getAttribute('maxlength'), '200');
    const beforeDestroy = requests.length;
    await location.fill('London');
    await first.evaluate(node => window.gridmasterDestroy(node));
    await page.waitForTimeout(400);
    assert.equal(requests.length, beforeDestroy, 'Teardown cancels pending native location debounce');
    assert.deepEqual(errors, []);
    console.log(browserName + ': PASS native WPJM HTML + recorded native responses in browser: styled keyboard controls, two placements, remote/location, history, chips, reset, retry, mobile and debounce teardown. No owner grid writes or native vendor browser certification.');
  } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
