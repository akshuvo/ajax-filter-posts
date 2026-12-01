#!/usr/bin/env node
'use strict';
// Actual editor assets with an in-memory EDD capability fixture. No vendor certification/writes.
const assert = require('node:assert/strict');
const { chromium, expect } = require('@playwright/test');
const base = process.env.GM_TEST_URL || 'http://grid-master.local';
(async () => {
  const browser = await chromium.launch({ headless: true });
  try {
    const page = await browser.newPage();
    const errors = [], writes = [];
    page.on('pageerror', error => errors.push(error.message));
    await page.route('**/wp-json/gridmaster/**', route => {
      const request = route.request();
      if (!['GET', 'HEAD'].includes(request.method()) && !request.url().includes('/preview')) {
        writes.push(request.url()); return route.abort();
      }
      return route.continue();
    });
    await page.goto(base + '/wp-admin/?localwp_auto_login=1');
    await page.addInitScript(() => {
      let initial;
      Object.defineProperty(window, 'gridmasterBuilderData', { configurable: true, get: () => initial, set: value => {
        value.config = { ...value.config, source: { id: 'edd/downloads', schema_version: 1 }, query: { ...value.config.query, post_type: 'download' }, facets: [] };
        value.metadata.sources = value.metadata.sources.map(source => source.id === 'edd/downloads' ? { ...source, available: true, reason: '', message: '', capabilities: [...source.capabilities, 'edd-fields'] } : source);
        value.metadata.post_types.push({ name: 'download', label: 'Fixture download', taxonomies: [] });
        initial = value;
      } });
    });
    await page.goto(base + '/wp-admin/admin.php?page=gridmaster-builder');
    await page.getByRole('tab', { name: /Card/ }).click();
    await page.locator('.gm-more-blocks-btn').click();
    const eddItem = page.locator('.gm-block-grid-item').filter({ hasText: 'EDD Price' });
    assert(await eddItem.isEnabled(), 'Native EDD capability exposes the card element');
    await eddItem.click();
    const format = page.getByLabel('Variable pricing display', { exact: true });
    await format.waitFor();
    assert.equal(await format.inputValue(), 'range');
    await format.selectOption('native');
    assert.equal(await format.inputValue(), 'native');
    assert(await page.locator('.wp-block-gridmaster-pro-edd-price').count(), 'Actual Gutenberg block is inserted into the card canvas');
    await page.locator('.gm-blueprints-trigger-btn').click();
    await page.locator('.gm-blueprint-card').filter({ has: page.getByRole('heading', { name: 'Digital Downloads Catalogue', exact: false }) }).getByRole('button', { name: 'Use Blueprint', exact: true }).click();
    assert.equal(await page.locator('.wp-block-gridmaster-pro-edd-price').count(), 1, 'Native catalogue starter creates one price element');
    await expect(page.locator('.wp-block-gridmaster-read-more')).toContainText('View details and options');
    await page.getByRole('tab', { name: /Content/ }).click();
    await page.getByLabel('Content source', { exact: true }).selectOption('wordpress/posts');
    const modal = page.getByRole('dialog', { name: 'Review content source change' });
    await modal.waitFor();
    assert.match(await modal.textContent(), /edd-price|EDD Price/i, 'Cross-source review identifies the native card capability');
    await page.keyboard.press('Escape');
    assert.equal(await page.getByLabel('Content source', { exact: true }).inputValue(), 'edd/downloads');
    await page.setViewportSize({ width: 375, height: 812 });
    assert(await page.getByLabel('Content source', { exact: true }).isVisible());
    assert.equal(writes.length, 0);
    assert.deepEqual(errors, []);
    console.log('PASS unsaved EDD editor fixture: source-gated actual block insertion, inspector/default-option state, incompatible-source review/cancel and mobile; zero grid writes, no vendor certification.');
  } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
