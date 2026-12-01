#!/usr/bin/env node
'use strict';

// Read-only smoke check of the existing local demo pages. No builder saves or plugin changes.
const assert = require('node:assert/strict');
const { browserType, browserName } = require('./browser-engine');
const base = process.env.GM_TEST_URL || 'http://grid-master.local';
(async () => {
  const browser = await browserType.launch({ headless: true });
  try {
    const page = await browser.newPage();
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    await page.goto(base + '/gridmaster-v2-demo/');
    const grids = page.locator('.gm-v2-grid');
    assert.equal(await grids.count(), 2, 'Existing two-grid demo fixture');
    const first = grids.nth(0);
    const other = grids.nth(1);
    const otherCards = await other.locator('.gm-grid-item').evaluateAll(items => items.map(item => item.dataset.postId));
    const id = await first.getAttribute('data-grid-id');
    const endpoint = '/grids/' + id + '/render';
    const option = first.locator('.gm-filter-btn:not([data-term-id="0"])').first();
    const response = page.waitForResponse(res => res.url().includes(endpoint) && res.request().method() === 'POST');
    await option.click();
    assert.equal((await response).status(), 200, 'Configured public filter request');
    await page.waitForFunction(() => !document.querySelector('.gm-v2-grid.gm-loading'));
    assert.deepEqual(await other.locator('.gm-grid-item').evaluateAll(items => items.map(item => item.dataset.postId)), otherCards, 'Sibling grid stays unchanged');
    const status = await page.evaluate(async endpoint => {
      const res = await fetch(window.gridmasterV2.restUrl + endpoint, {
        method: 'POST', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ meta: { _gm_private: 'guess' } }),
      });
      return res.status;
    }, 'grids/' + id + '/render');
    assert.equal(status, 400, 'Unconfigured/protected public state rejected live');
    const beforeFailure = await first.locator('.gm-grid-item').count();
    await page.route('**' + endpoint, route => route.fulfill({ status: 503, contentType: 'application/json', body: JSON.stringify({ message: 'Fixture network failure' }) }));
    const failed = page.waitForResponse(res => res.url().includes(endpoint) && res.status() === 503);
    await first.locator('.gm-filter-btn[data-term-id="0"]').first().click();
    await failed;
    await first.locator('.gm-request-error').waitFor({ state: 'visible' });
    assert.equal(await first.locator('.gm-grid-item').count(), beforeFailure, 'Failed request preserves existing cards');
    await page.unroute('**' + endpoint);
    const retried = page.waitForResponse(res => res.url().includes(endpoint) && res.status() === 200);
    await option.click();
    await retried;
    await page.route('**' + endpoint, async route => {
      const response = await route.fetch();
      const data = await response.json();
      data.facet_counts = {};
      data.facet_counts_unavailable = ['category'];
      data.facet_count_notice = 'Fixture counts unavailable';
      await route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify(data) });
    });
    await first.locator('.gm-filter-btn[data-term-id="0"]').first().click();
    await first.locator('.gm-facet-count-notice').waitFor({ state: 'visible' });
    assert.equal(await first.locator('.gm-facet-count-notice').evaluate(node => getComputedStyle(node).borderStyle), 'solid', 'Count notice uses the scoped frontend styling');
    assert.equal(await first.locator('.gm-term-count:visible').count(), 0, 'Unavailable counts hide stale totals');
    await page.unroute('**' + endpoint);
    const recovered = page.waitForResponse(res => res.url().includes(endpoint) && res.status() === 200);
    await option.click();
    await recovered;
    await first.locator('.gm-facet-count-notice').waitFor({ state: 'hidden' });
    for (const pathname of ['/woo-grids/', '/451-2/']) {
      await page.goto(base + pathname);
      const ids = await page.locator('.gm-v2-grid[id], .gm-v2-grid [id]').evaluateAll(nodes => nodes.map(node => node.id));
      assert.equal(new Set(ids).size, ids.length, pathname + ': unique grid/control IDs');
      assert((await page.locator('.gm-grid-item').count()) > 0, pathname + ': cards render');
      await page.setViewportSize({ width: 375, height: 812 });
      assert(await page.locator('.gm-v2-grid').first().isVisible(), pathname + ': mobile grid visible');
      await page.setViewportSize({ width: 1280, height: 900 });
    }
    await page.goto(base + '/gridmaster-v2-demo/?gm_g18_1_meta__gm_private=guess&gm_g19_1_state=1&campaign=keep');
    const reset = page.locator('[role="alert"] a').first();
    await reset.waitFor();
    const resetUrl = await reset.getAttribute('href');
    assert(resetUrl.includes('campaign=keep') && resetUrl.includes('gm_g19_1_state=1') && !resetUrl.includes('gm_g18_1_meta'), 'Initial invalid state has a reset link that preserves sibling and unrelated parameters');
    await reset.click();
    assert.equal(await page.locator('.gm-v2-grid').count(), 2, 'Initial state recovers without changing saved grids');
    assert.deepEqual(errors, [], 'No uncaught browser errors');
    console.log(browserName + ': PASS live guest: filtering, grid isolation, invalid state, failed request/card preservation, retry, count outage/recovery, repeated IDs, Woo and mobile smoke');
  } finally {
    await browser.close();
  }
})().catch(error => { console.error(error.message); process.exitCode = 1; });
