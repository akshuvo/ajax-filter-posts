#!/usr/bin/env node
'use strict';

// Real editor assets, unsaved in-memory fixtures only. Grid writes are blocked.
const assert = require('node:assert/strict');
const { expect } = require('@playwright/test');
const { browserType, browserName } = require('./browser-engine');
const base = process.env.GM_TEST_URL || 'http://grid-master.local';
(async () => {
  const browser = await browserType.launch({ headless: true });
  try {
    const context = await browser.newContext({ acceptDownloads: true });
    const page = await context.newPage();
    const errors = [];
    const writes = [];
    page.on('pageerror', error => errors.push(error.message));
    await page.route('**/wp-json/gridmaster/**', route => {
      const request = route.request();
      if (!['GET', 'HEAD'].includes(request.method()) && !request.url().includes('/preview')) {
        writes.push(request.method() + ' ' + new URL(request.url()).pathname);
        return route.abort();
      }
      return route.continue();
    });
    await page.goto(base + '/wp-admin/?localwp_auto_login=1');
    await page.addInitScript(() => {
      let initial;
      Object.defineProperty(window, 'gridmasterBuilderData', {
        configurable: true,
        get: () => initial,
        set: value => {
          value.config = { ...value.config, source: { id: 'wordpress/posts', schema_version: 1 },
            query: { ...value.config.query, post_type: 'post' },
            facets: [{ type: 'search' }, { type: 'woo-price-range', heading: 'Saved price', min_price: 0, max_price: 100 }],
            unknown_premium_fixture: { retain: ['yes'] } };
          initial = value;
        },
      });
    });
    await page.goto(base + '/wp-admin/admin.php?page=gridmaster-builder');
    await page.locator('.gm-builder-workspace').waitFor({ timeout: 10000 }).catch(() => { throw new Error('Fixture editor did not mount: ' + errors.join('; ')); });
    await page.getByRole('tab', { name: /Content/ }).click();
    const source = page.getByLabel('Content source', { exact: true });
    assert.equal(await source.inputValue(), 'wordpress/posts');
    assert(await page.getByText('Filter unavailable: Saved price.', { exact: true }).isVisible());
    await source.focus();
    await source.selectOption('woocommerce/products');
    let modal = page.getByRole('dialog', { name: 'Review content source change' });
    await modal.waitFor();
    const downloadEvent = page.waitForEvent('download');
    await modal.getByRole('button', { name: 'Download original draft', exact: true }).click();
    const download = await downloadEvent;
    const stream = await download.createReadStream();
    const parts = [];
    for await (const part of stream) parts.push(part);
    const backup = JSON.parse(Buffer.concat(parts).toString());
    assert.equal(backup.format, 'gridmaster-grid-v2');
    assert.equal(backup.grid.config.source.id, 'wordpress/posts');
    assert.equal(backup.grid.config.query.post_type, 'post');
    assert.deepEqual(backup.grid.config.unknown_premium_fixture, { retain: ['yes'] });
    assert.equal(backup.grid.config.facets[1].type, 'woo-price-range');
    for (let step = 0; step < 9; step++) {
      await page.keyboard.press('Tab');
      assert(await modal.evaluate(node => node.contains(document.activeElement)), 'Review dialog traps keyboard focus');
    }
    await page.keyboard.press('Escape');
    await modal.waitFor({ state: 'hidden' });
    assert.equal(await source.inputValue(), 'wordpress/posts', 'Escape retains the old source');
    assert(await source.evaluate(node => node === document.activeElement), 'Focus restores to the source selector');
    await page.setViewportSize({ width: 375, height: 812 });
    await source.selectOption('woocommerce/products');
    modal = page.getByRole('dialog', { name: 'Review content source change' });
    const bounds = await modal.boundingBox();
    assert(bounds && bounds.width <= 375, 'Review fits the mobile viewport');
    await modal.getByRole('button', { name: 'Change draft source', exact: true }).click();
    assert.equal(await source.inputValue(), 'woocommerce/products');
    assert.equal(await page.getByLabel('Primary Post Type', { exact: true }).inputValue(), 'product');
    const matching = page.getByLabel('Attribute and price matching', { exact: true });
    assert.equal(await matching.inputValue(), 'parent', 'Legacy product matching is the default');
    await matching.selectOption('variation');
    assert(await page.getByText(/Match one in-stock or backorder child/).isVisible(), 'Strict mode explains its scope and stored-price basis');
    await matching.selectOption('parent');
    await page.getByRole('tab', { name: /Filters/ }).click();
    await page.locator('.gm-add-filter-btn').click();
    assert(await page.getByRole('button', { name: /WooCommerce Price Range Slider/ }).isEnabled());
    for (const scenario of ['inactive', 'unknown']) {
      const fixturePage = await page.context().newPage();
      fixturePage.on('pageerror', error => errors.push(error.stack || error.message));
      await fixturePage.route('**/wp-json/gridmaster/**', route => {
        if (!['GET', 'HEAD'].includes(route.request().method()) && !route.request().url().includes('/preview')) {
          writes.push('fixture grid write');
          return route.abort();
        }
        return route.continue();
      });
      await fixturePage.addInitScript(mode => {
        let initial;
        Object.defineProperty(window, 'gridmasterBuilderData', { configurable: true, get: () => initial, set: value => {
          value.config = { ...value.config, query: { ...value.config.query, post_type: 'product' }, source: { id: mode === 'unknown' ? 'fixture/missing' : 'woocommerce/products', schema_version: 1 } };
          if (mode === 'inactive') value.metadata.sources = value.metadata.sources.map(item => item.id === 'woocommerce/products' ? { ...item, available: false, reason: 'missing_dependency', message: 'Fixture Woo dependency inactive.' } : item);
          initial = value;
        } });
      }, scenario);
      await fixturePage.goto(base + '/wp-admin/admin.php?page=gridmaster-builder');
      await fixturePage.getByRole('tab', { name: /Content/ }).click();
      assert(await fixturePage.getByRole('tabpanel').getByText(scenario === 'inactive' ? 'Fixture Woo dependency inactive.' : 'Restore the source provider or choose an available source. Your saved settings are retained.', { exact: true }).isVisible());
      assert.equal(await fixturePage.getByLabel('Content source', { exact: true }).inputValue(), scenario === 'inactive' ? 'woocommerce/products' : 'fixture/missing', 'Unavailable saved source is not replaced by the first available option');
      await fixturePage.close();
    }
    for (const scenario of ['unavailable-type', 'csv-additional']) {
      const fixturePage = await page.context().newPage();
      fixturePage.on('pageerror', error => errors.push(error.stack || error.message));
      await fixturePage.route('**/wp-json/gridmaster/**', route => {
        if (!['GET', 'HEAD'].includes(route.request().method()) && !route.request().url().includes('/preview')) { writes.push('fixture grid write'); return route.abort(); }
        return route.continue();
      });
      await fixturePage.addInitScript(mode => {
        let initial;
        Object.defineProperty(window, 'gridmasterBuilderData', { configurable: true, get: () => initial, set: value => {
          value.config = { ...value.config, query: { ...value.config.query, post_type: mode === 'unavailable-type' ? ['lesson', 'post', 'fixture_hidden'] : 'post,fixture_hidden' }, source: { id: 'wordpress/posts', schema_version: 1 } };
          value.metadata.post_types = value.metadata.post_types.filter(type => !['lesson', 'fixture_hidden'].includes(type.name));
          initial = value;
        } });
      }, scenario);
      await fixturePage.goto(base + '/wp-admin/admin.php?page=gridmaster-builder');
      await fixturePage.getByRole('tab', { name: /Content/ }).click();
      const primary = fixturePage.getByLabel('Primary Post Type', { exact: true });
      await expect(primary).toHaveValue(scenario === 'unavailable-type' ? 'lesson' : 'post');
      await expect(fixturePage.getByRole('tabpanel').getByText(/Saved post types are unavailable:/)).toBeVisible();
      if (scenario === 'unavailable-type') {
        await expect(primary.locator('option:checked')).toHaveText('Saved post type unavailable: lesson');
        assert(await primary.locator('option:checked').isDisabled());
        await fixturePage.getByRole('tab', { name: /Card/ }).click();
        await fixturePage.getByRole('tab', { name: /Content/ }).click();
        await expect(primary).toHaveValue('lesson');
      }
      await fixturePage.getByRole('button', { name: 'Remove unavailable additional types', exact: true }).click();
      await expect(primary).toBeFocused().catch(error => { throw new Error(error.message + ' scenario=' + scenario + ' errors=' + JSON.stringify(errors)); });
      if (scenario === 'unavailable-type') {
        await expect(fixturePage.getByRole('tabpanel').getByText(/Saved post types are unavailable:/)).toContainText('lesson.');
        await primary.selectOption('post');
      }
      await expect(primary).toHaveValue('post');
      await expect(fixturePage.getByRole('tabpanel').getByText(/Saved post types are unavailable:/)).toHaveCount(0);
      await fixturePage.close();
    }
    for (const scenario of ['tutor-active', 'tutor-inactive']) {
      const fixturePage = await page.context().newPage();
      fixturePage.on('pageerror', error => errors.push(error.stack || error.message));
      await fixturePage.route('**/wp-json/gridmaster/**', route => {
        if (!['GET', 'HEAD'].includes(route.request().method()) && !route.request().url().includes('/preview')) { writes.push('fixture grid write'); return route.abort(); }
        return route.continue();
      });
      await fixturePage.addInitScript(mode => {
        let initial;
        Object.defineProperty(window, 'gridmasterBuilderData', { configurable: true, get: () => initial, set: value => {
          const source = { id: 'tutor-lms/courses', schema_version: 1, label: 'Tutor LMS: public course overviews', post_types: ['gm_course_catalogue'], capabilities: ['wp-query', 'taxonomy', 'search', 'pagination'], available: mode === 'tutor-active', message: mode === 'tutor-active' ? '' : 'Fixture Tutor dependency inactive.' };
          value.metadata.sources = [...value.metadata.sources.filter(item => item.id !== source.id), source];
          value.metadata.post_types = [...value.metadata.post_types, { name: 'gm_course_catalogue', label: 'Native course fixture' }];
          value.config = { ...value.config, facets: [], query: { post_type: mode === 'tutor-active' ? 'post' : 'gm_course_catalogue', ...(mode === 'tutor-inactive' ? { tutor_difficulty: 'expert' } : {}) }, ...(mode === 'tutor-inactive' ? { source: { id: source.id, schema_version: 1 } } : {}) };
          initial = value;
        } });
      }, scenario);
      await fixturePage.goto(base + '/wp-admin/admin.php?page=gridmaster-builder');
      await fixturePage.getByRole('tab', { name: /Content/ }).click();
      const selector = fixturePage.getByLabel('Content source', { exact: true });
      if (scenario === 'tutor-active') {
        await selector.focus(); await selector.selectOption('tutor-lms/courses');
        const review = fixturePage.getByRole('dialog', { name: 'Review content source change' });
        await expect(review).toContainText('gm_course_catalogue');
        await fixturePage.keyboard.press('Escape');
        await expect(selector).toBeFocused(); await expect(selector).toHaveValue('wordpress/posts');
        await selector.selectOption('tutor-lms/courses');
        await review.getByRole('button', { name: 'Change draft source', exact: true }).click();
      } else {
        assert(await selector.locator('option:checked').isDisabled());
        await expect(fixturePage.getByRole('tabpanel').getByText('Fixture Tutor dependency inactive.', { exact: true })).toBeVisible();
        const difficulty = fixturePage.getByLabel('Course difficulty', { exact: true });
        await expect(difficulty).toHaveValue('expert'); await expect(difficulty).toBeDisabled();
        await fixturePage.getByRole('button', { name: 'Clear fixed course difficulty', exact: true }).click();
        await expect(selector).toBeFocused(); await expect(difficulty).toHaveValue('all_levels');
      }
      await expect(selector).toHaveValue('tutor-lms/courses');
      await expect(fixturePage.getByLabel('Primary Post Type', { exact: true })).toHaveValue('gm_course_catalogue');
      await expect(fixturePage.getByRole('tabpanel').getByText(/Public course overviews only\./)).toBeVisible();
      await fixturePage.getByRole('tab', { name: /Card/ }).click();
      await fixturePage.getByRole('tab', { name: /Content/ }).click();
      await expect(selector).toHaveValue('tutor-lms/courses');
      await fixturePage.close();
    }
    assert.equal(writes.length, 0, 'No grid write attempted');
    assert.deepEqual(errors, [], 'No editor JavaScript errors');
    console.log(browserName + ': PASS live unsaved Builder: capability review/download, keyboard/mobile, source/type/Woo, inactive/unknown sources, unavailable saved types/CSV retention/removal/focus, Tutor source review/scope/inactive retention; zero grid writes. Tutor metadata is a fixture, not vendor activation certification.');
  } finally { await browser.close(); }
})().catch(error => { console.error(error.message); process.exitCode = 1; });
