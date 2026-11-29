#!/usr/bin/env node
'use strict';
// Existing native Site Health screen; no settings changes or clipboard permission needed.
const assert = require('node:assert/strict');
const { chromium } = require('@playwright/test');
(async () => {
  const browser = await chromium.launch({ headless: true });
  try {
    const page = await browser.newPage();
    const errors = []; page.on('pageerror', error => errors.push(error.message));
    const base = process.env.GM_TEST_URL || 'http://grid-master.local';
    await page.goto(base + '/wp-admin/?localwp_auto_login=1');
    await page.goto(base + '/wp-admin/site-health.php?tab=debug');
    const section = page.getByRole('button', { name: 'GridMaster', exact: true });
    await section.waitFor(); await section.focus(); await page.keyboard.press('Enter');
    assert.equal(await section.getAttribute('aria-expanded'), 'true');
    const panel = page.locator('#' + await section.getAttribute('aria-controls'));
    assert(await panel.getByText('scoped-mount-destroy-v1', { exact: true }).isVisible());
    const copied = await page.locator('.copy-button').getAttribute('data-clipboard-text');
    const group = copied.match(/### gridmaster ###\s*([\s\S]*?)(?=###|`\s*$)/);
    assert(group && group[1].includes('WP_Query') && group[1].includes('free_version:'));
    assert(!/https?:|\/Users\/|SELECT\s|license_key|customer_email|nonce:/i.test(group[1]));
    await page.keyboard.press('Space'); assert.equal(await section.getAttribute('aria-expanded'), 'false');
    await page.setViewportSize({ width: 375, height: 812 }); await section.click();
    assert(await panel.getByText('scoped-mount-destroy-v1', { exact: true }).isVisible());
    assert.deepEqual(errors, []);
    console.log('PASS native Site Health diagnostics: manager section, keyboard expand/collapse, scoped copy text, mobile; no settings changed');
  } finally { await browser.close(); }
})().catch(error => { console.error(error.message); process.exitCode = 1; });
