#!/usr/bin/env node
'use strict';
// Real guest UI, existing demo grids; inactive-vendor rejection, no saved grid writes.
const assert = require('node:assert/strict');
const { chromium } = require('@playwright/test');
const base = process.env.GM_TEST_URL || 'http://grid-master.local';
(async () => {
  const browser = await chromium.launch({ headless: true });
  try {
    const page = await browser.newPage();
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    await page.addInitScript(() => {
      window.IntersectionObserver = class { observe() {} disconnect() {} };
    });
    await page.goto(base + '/gridmaster-v2-demo/?lang=fr&campaign=language-fixture#results');
    assert.equal(await page.locator('.gm-v2-grid').count(), 2);
    const requests = [];
    page.on('request', request => {
      if (/\/grids\/\d+\/render/.test(request.url())) requests.push(request.postDataJSON());
    });
    const contexts = [{ provider: 'wpml', code: 'fr' }, { provider: 'polylang', code: 'ar' }];
    for (let index = 0; index < contexts.length; index++) {
      const root = page.locator('.gm-v2-grid').nth(index);
      const before = await root.locator('.gm-grid-item').count();
      await root.evaluate((node, context) => node.setAttribute('data-language', JSON.stringify(context)), contexts[index]);
      await root.evaluate((node, label) => node.setAttribute('data-runtime-messages', JSON.stringify({ retryText: label })), index === 0 ? 'Réessayer' : 'أعد المحاولة');
      const response = page.waitForResponse(response => /\/grids\/\d+\/render/.test(response.url()));
      await root.locator('.gm-filter-btn:not([data-term-id="0"])').first().click();
      assert.equal((await response).status(), 400, 'Fixture requires absent multilingual dependencies');
      await root.locator('.gm-request-error').waitFor();
      assert.match(await root.locator('.gm-request-error').textContent(), /language.*unavailable|language.*changed/i);
      assert.equal(await root.locator('.gm-grid-item').count(), before, 'Language failure retains existing cards');
      assert.equal(await root.evaluate(node => node.classList.contains('gm-loading')), false);
      assert.equal(await root.locator('.gm-grid-items').evaluate(node => node.style.opacity), '1');
      assert.equal(await root.locator('.gm-request-error button').textContent(), index === 0 ? 'Réessayer' : 'أعد المحاولة');
      assert.deepEqual(requests.at(-1).language, contexts[index]);
    }
    assert.equal(requests.length, 2, 'Each placement submits once');
    const url = new URL(page.url());
    assert.equal(url.searchParams.get('lang'), 'fr');
    assert.equal(url.searchParams.get('campaign'), 'language-fixture');
    assert.equal(url.hash, '#results');
    assert.deepEqual(errors, []);
    console.log('PASS: Chromium independent language payloads, inactive-vendor errors, retained cards/loading recovery and preserved language/campaign URLs (no vendor certification).');
  } finally {
    await browser.close();
  }
})().catch(error => { console.error(error); process.exitCode = 1; });
