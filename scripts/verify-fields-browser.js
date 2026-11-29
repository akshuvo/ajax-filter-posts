#!/usr/bin/env node
'use strict';

// Unsaved editor fixtures; allow validation/preview only, block every grid mutation.
const assert = require('node:assert/strict');
const { chromium } = require('@playwright/test');
const base = process.env.GM_TEST_URL || 'http://grid-master.local';
(async () => {
  const browser = await chromium.launch({ headless: true });
  try {
    const context = await browser.newContext();
    const page = await context.newPage();
    const errors = [], writes = [];
    page.on('pageerror', error => errors.push(error.message));
    await page.route('**/wp-json/gridmaster/**', route => {
      const req = route.request();
      if (!['GET', 'HEAD'].includes(req.method()) && !/\/(?:preview(?:\/render)?|fields\/validate)(?:\?|$)/.test(req.url())) {
        writes.push(req.url()); return route.abort();
      }
      return route.continue();
    });
    await page.goto(base + '/wp-admin/?localwp_auto_login=1');
    await page.goto(base + '/wp-admin/admin.php?page=gridmaster-builder');
    await page.getByRole('tab', { name: /Content/ }).click();
    await page.getByRole('button', { name: 'Add published field', exact: true }).click();
    await page.getByLabel('Field label', { exact: true }).fill('Browser field');
    await page.getByLabel('Public storage key', { exact: true }).fill('_private');
    await page.getByRole('button', { name: 'Publish field to this grid', exact: true }).click();
    await page.getByText('The published field mapping is unavailable.', { exact: true }).first().waitFor();
    await page.getByLabel('Public storage key', { exact: true }).fill('gm_browser_missing');
    await page.getByLabel('Missing value fallback', { exact: true }).fill('Published fallback fixture');
    await page.getByRole('button', { name: 'Publish field to this grid', exact: true }).click();
    await page.getByRole('button', { name: 'Edit field', exact: true }).waitFor();
    await page.getByRole('tab', { name: /Card/ }).click();
    await page.locator('.gm-more-blocks-btn').click();
    await page.locator('.gm-block-grid-item').filter({ hasText: 'Custom Field / Meta' }).click();
    await page.getByLabel('Published field', { exact: true }).waitFor();
    await page.getByLabel('Published field', { exact: true }).selectOption('field-1');
    assert.equal(await page.getByLabel('Published field', { exact: true }).inputValue(), 'field-1');
    assert(await page.getByLabel('Published field', { exact: true }).locator('option', { hasText: 'Browser field' }).count());
    await page.locator('.gm-preview-trigger-btn').click();
    await page.frameLocator('.gm-preview-iframe').getByText('Published fallback fixture', { exact: true }).first().waitFor();
    const previewFrame = page.frames().find(frame => frame.parentFrame());
    const purchasePrevented = await previewFrame.evaluate(() => {
      const link = document.createElement('a');
      link.href = 'https://gridmaster-preview.invalid/?add-to-cart=1';
      link.className = 'add_to_cart_button ajax_add_to_cart';
      document.body.appendChild(link);
      const canceled = !link.dispatchEvent(new MouseEvent('click', { bubbles: true, cancelable: true }));
      link.remove();
      return canceled;
    });
    assert(purchasePrevented, 'Preview purchase clicks are intercepted before navigation or Woo handlers');
    await page.keyboard.press('Escape');
    const settingsToggle = page.getByRole('button', { name: 'Toggle Settings Panel', exact: true });
    if ((await settingsToggle.getAttribute('aria-pressed')) !== 'true') await settingsToggle.click();
    await page.getByRole('tab', { name: /Content/ }).click();
    await page.getByRole('button', { name: 'Unpublish field', exact: true }).click();
    await page.getByRole('tab', { name: /Card/ }).click();
    await page.locator('.wp-block-gridmaster-post-meta').last().click();
    assert.equal(await page.getByLabel('Published field', { exact: true }).inputValue(), 'field-1', 'Removing a mapping retains the saved card reference');
    assert(await page.getByLabel('Published field', { exact: true }).locator('option:checked').isDisabled());
    await page.setViewportSize({ width: 375, height: 812 });
    await page.getByRole('tab', { name: /Content/ }).click();
    await page.getByRole('button', { name: 'Add published field', exact: true }).click();
    assert(await page.getByLabel('Field label', { exact: true }).isVisible());
    await page.getByRole('button', { name: 'Cancel field changes', exact: true }).click();
    assert.equal(writes.length, 0);
    assert.deepEqual(errors, []);
    console.log('PASS live unsaved fields: protected-key validation, publication, actual block insertion/picker, server preview fallback, unpublication/reference retention and mobile form; zero grid writes');
  } finally { await browser.close(); }
})().catch(error => { console.error(error.message); process.exitCode = 1; });
