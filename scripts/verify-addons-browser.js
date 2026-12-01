#!/usr/bin/env node
'use strict';
const assert = require('node:assert/strict');
const { expect } = require('@playwright/test');
const { browserType, browserName } = require('./browser-engine');
const base = process.env.GM_TEST_URL || 'http://grid-master.local';
(async () => {
  const browser = await browserType.launch({ headless: true });
  try {
    const context = await browser.newContext();
    const page = await context.newPage();
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    // All mutations on the owner are blocked; real handler writes run only in the DB suite.
    let submitted;
    await context.route('**/wp-admin/admin-post.php', async route => {
      assert.equal(route.request().method(), 'POST');
      submitted = new URLSearchParams(route.request().postData());
      await route.fulfill({ status: 204, body: '' });
    });
    await context.route('**/wp-json/gridmaster/**', route => {
      if (!['GET', 'HEAD'].includes(route.request().method()) && !route.request().url().includes('/preview')) return route.abort();
      return route.continue();
    });
    await page.goto(base + '/wp-admin/?localwp_auto_login=1');
    await page.goto(base + '/wp-admin/admin.php?page=gridmaster-addons');
    await expect(page.getByRole('heading', { name: 'GridMaster Addons', exact: true })).toBeVisible();
    assert.equal(await page.locator('.gm-addon-card').count(), 9);
    assert(await page.locator('link[href*="/admin/assets/addons.css"]').count(), 'Addons stylesheet is scoped to this page');
    const tutor = page.getByRole('checkbox', { name: 'Enable Tutor LMS', exact: true });
    const initialTutor = await tutor.isChecked();
    await tutor.focus();
    await page.keyboard.press('Space');
    assert.equal(await tutor.isChecked(), !initialTutor, 'Native checkbox works with Space');
    await page.keyboard.press('Space');
    assert.equal(await tutor.isChecked(), initialTutor, 'Draft toggle is reversible');
    for (const width of [1280, 768, 375, 320]) {
      await page.setViewportSize({ width, height: 900 });
      for (const dir of ['ltr', 'rtl']) {
        await page.locator('.gm-addons-page').evaluate((node, direction) => { node.dir = direction; }, dir);
        const geometry = await page.locator('.gm-addons-page').evaluate(node => {
          const parent = node.getBoundingClientRect();
          return [...node.querySelectorAll('.gm-addon-card')].every(card => {
            const rect = card.getBoundingClientRect();
            return rect.left >= parent.left - 1 && rect.right <= parent.right + 1 && card.scrollWidth <= card.clientWidth + 1;
          });
        });
        assert(geometry, `Cards wrap within the page at ${width}/${dir}`);
      }
    }
    await tutor.check();
    await page.getByRole('button', { name: 'Save addon settings', exact: true }).click();
    await expect.poll(() => !!submitted).toBe(true);
    assert.equal(submitted.get('action'), 'gridmaster_save_addons');
    assert.equal(submitted.get('gm_addons[tutor-lms]'), '1');
    assert(submitted.get('_wpnonce'), 'Form includes its own nonce');

    const editor = await context.newPage();
    editor.on('pageerror', error => errors.push(error.message));
    await editor.addInitScript(() => {
      const disabled = ['edd-price', 'job-detail', 'tutor-detail', 'tutor-price', 'product-price', 'add-to-cart', 'badge', 'product-rating', 'stock-status', 'sale-countdown', 'quick-view', 'product-compare', 'request-quote', 'variation-swatches', 'product-meta', 'action-bar'].map(name => 'gridmaster-pro/' + name);
      let addonData;
      Object.defineProperty(window, 'gridmasterAddonData', { configurable: true, get: () => addonData, set: value => { addonData = { ...value, disabledBlocks: disabled }; } });
      let builderData;
      Object.defineProperty(window, 'gridmasterBuilderData', { configurable: true, get: () => builderData, set: value => {
        value.disabledAddonBlocks = disabled;
        value.config = { ...value.config, source: { id: 'woocommerce/products', schema_version: 1 }, query: { ...value.config.query, post_type: 'product' } };
        value.metadata.sources = value.metadata.sources.map(source => source.id !== 'wordpress/posts' ? { ...source, available: false, capabilities: [], reason: 'addon_disabled', message: 'Enable this integration in GridMaster → Addons. Your saved settings are retained.' } : source);
        value.block_content = '<!-- wp:gridmaster/card --><!-- wp:gridmaster/title /--><!-- wp:gridmaster/featured-image {"wooHoverGalleryImage":true} /--><!-- wp:gridmaster/badge {"badgeType":"sale"} /--><!-- wp:gridmaster-pro/bookmark-button {"provider":"yith"} /--><!-- wp:gridmaster-pro/product-price {"color":"#123456"} /--><!-- wp:gridmaster-pro/tutor-price {"showRegularPrice":false} /--><!-- /wp:gridmaster/card -->';
        builderData = value;
      } });
    });
    await editor.goto(base + '/wp-admin/admin.php?page=gridmaster-builder');
    await editor.locator('.gm-builder-workspace').waitFor();
    const snapshot = await editor.evaluate(() => {
      const disabled = window.gridmasterAddonData.disabledBlocks;
      const parsed = wp.blocks.parse(window.gridmasterBuilderData.block_content);
      return { disabled: disabled.map(name => [name, !!wp.blocks.getBlockType(name)]), serialized: wp.blocks.serialize(parsed), core: !!wp.blocks.getBlockType('gridmaster/title'), generic: !!wp.blocks.getBlockType('gridmaster-pro/card-video') };
    });
    assert(snapshot.disabled.every(([, registered]) => !registered), 'Disabled native editor definitions do not register');
    assert(snapshot.core && snapshot.generic, 'Core and generic Pro definitions remain');
    assert(snapshot.serialized.includes('gridmaster-pro/product-price') && snapshot.serialized.includes('#123456') && snapshot.serialized.includes('gridmaster-pro/tutor-price') && snapshot.serialized.includes('showRegularPrice'), 'Missing block parse/serialize preserves native name and saved attributes');
    await editor.getByRole('tab', { name: /Content/ }).click();
    await expect(editor.locator('.components-notice').filter({ hasText: 'Enable this integration in GridMaster → Addons. Your saved settings are retained.' })).toBeVisible();
    await expect(editor.getByRole('link', { name: 'Manage addons', exact: true })).toHaveAttribute('href', /page=gridmaster-addons/);
    await editor.getByRole('tab', { name: /Card/ }).click();
    await editor.locator('.wp-block-gridmaster-pro-bookmark-button').click();
    const provider = editor.getByLabel('Wishlist Provider', { exact: true });
    await expect(provider).toHaveValue('yith');
    assert(await provider.locator('option:checked').isDisabled(), 'Saved third-party provider is retained but unavailable');
    await expect(editor.getByText('The WooCommerce addon is disabled. Third-party settings are retained; the native bookmark button is used.', { exact: true })).toBeVisible();
    await provider.selectOption('native');
    await expect(provider).toHaveValue('native');
    await editor.locator('.wp-block-gridmaster-badge').click();
    const badgeType = editor.getByLabel('Badge Type', { exact: true });
    await expect(badgeType).toHaveValue('sale');
    assert(await badgeType.locator('option:checked').isDisabled(), 'Saved Woo badge mode remains visible and disabled');
    await editor.locator('.wp-block-gridmaster-featured-image').click();
    await expect(editor.getByLabel('Swap to 2nd Product Gallery Image on Hover (WooCommerce)', { exact: true })).toBeDisabled();
    assert.equal(await editor.locator('.gm-builder-workspace script[src*="addons"]').count(), 0);
    assert.equal(errors.length, 0, errors.join('; '));
    console.log(`PASS addons ${browserName}: actual admin form/styles, nine switches, keyboard, 8 responsive/RTL layouts, intercepted save, disabled editor registry and retained missing-block markup/source notice. Addon POST intercepted; no owner addon/grid writes.`);
  } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
