#!/usr/bin/env node
'use strict';
// Actual Builder assets, unsaved source metadata fixture; no WPJM runtime certification.
const assert = require('node:assert/strict');
const { chromium, expect } = require('@playwright/test');
const base = process.env.GM_TEST_URL || 'http://grid-master.local';
(async () => {
  const browser = await chromium.launch({ headless: true });
  try {
    const context = await browser.newContext();
    const errors = [], writes = [];
    await context.route('**/wp-json/gridmaster/**', route => {
      const request = route.request();
      if (!['GET', 'HEAD'].includes(request.method()) && !request.url().includes('/preview')) {
        writes.push(request.url()); return route.abort();
      }
      return route.continue();
    });
    const login = await context.newPage();
    await login.goto(base + '/wp-admin/?localwp_auto_login=1');
    await login.close();
    for (const mode of ['available-fixture', 'inactive', 'unknown-field']) {
      const page = await context.newPage();
      page.on('pageerror', error => errors.push(error.message));
      await page.addInitScript(scenario => {
        let initial;
        Object.defineProperty(window, 'gridmasterBuilderData', { configurable: true, get: () => initial, set: value => {
          value.config = { ...value.config, source: { id: scenario === 'inactive' ? 'wp-job-manager/open-jobs' : 'wordpress/posts', schema_version: 1 }, query: { ...value.config.query, post_type: scenario === 'inactive' ? 'job_listing' : 'post', tax_query: [], job_remote: scenario === 'inactive' ? 'onsite' : 'hybrid', job_location: scenario === 'inactive' ? 'Saved Tokyo' : '' }, facets: [] };
          if (scenario === 'unknown-field') {
            value.config.source.id = 'wp-job-manager/open-jobs'; value.config.query.post_type = 'job_listing'; value.config.query.job_remote = 'all';
            value.block_content = '<!-- wp:gridmaster/card --><!-- wp:gridmaster-pro/job-detail {"field":"future-deadline"} /--><!-- /wp:gridmaster/card -->';
          }
          if (scenario !== 'inactive') {
            value.metadata.sources = value.metadata.sources.map(source => source.id === 'wp-job-manager/open-jobs' ? { ...source, available: true, reason: '', message: '', capabilities: [...source.capabilities, 'job-fields', 'job-query', 'job-remote', 'job-location'] } : source);
            value.metadata.post_types.push({ name: 'job_listing', label: 'Fixture jobs', taxonomies: ['job_listing_type'] });
            value.metadata.taxonomies.push({ name: 'job_listing_type', label: 'Fixture job types', post_types: ['job_listing'] });
          }
          initial = value;
        } });
      }, mode);
      await page.goto(base + '/wp-admin/admin.php?page=gridmaster-builder');
      if (mode === 'unknown-field') {
        await page.locator('.wp-block-gridmaster-pro-job-detail').click();
        const unknownField = page.getByLabel('Job field', { exact: true });
        await expect(unknownField).toHaveValue('__unavailable');
        await page.getByRole('tab', { name: /Content/ }).click();
        await page.getByRole('tab', { name: /Card/ }).click();
        await page.locator('.wp-block-gridmaster-pro-job-detail').click();
        await expect(unknownField).toHaveValue('__unavailable');
        await unknownField.selectOption('closing-date');
        await expect(unknownField).toHaveValue('closing-date');
        await page.close(); continue;
      }
      await page.locator('.gm-blueprints-trigger-btn').click();
      const jobBlueprint = page.locator('.gm-blueprint-card').filter({ has: page.getByRole('heading', { name: 'Open Jobs Directory', exact: false }) });
      assert(await jobBlueprint.getByRole('button').isDisabled(), 'Missing or not-yet-selected native source cannot be applied through a starter');
      await page.keyboard.press('Escape');
      await page.getByRole('tab', { name: /Content/ }).click();
      const source = page.getByLabel('Content source', { exact: true });
      if (mode === 'inactive') {
        assert.equal(await source.inputValue(), 'wp-job-manager/open-jobs');
        assert(await page.getByRole('tabpanel').getByText('The required plugin is inactive or unavailable.', { exact: true }).isVisible());
        assert.equal(await page.getByLabel('Work location', { exact: true }).inputValue(), 'onsite');
        assert(await page.getByLabel('Work location', { exact: true }).isDisabled());
        assert.equal(await page.getByLabel('Job location contains', { exact: true }).inputValue(), 'Saved Tokyo');
        assert(await page.getByLabel('Job location contains', { exact: true }).isDisabled());
        await page.getByRole('button', { name: 'Clear fixed job restrictions', exact: true }).click();
        await expect(source).toBeFocused();
        assert.equal(await page.getByLabel('Work location', { exact: true }).inputValue(), 'all');
        assert.equal(await page.getByLabel('Job location contains', { exact: true }).inputValue(), '');
      } else {
        assert.equal(await page.getByLabel('Work location', { exact: true }).inputValue(), '__unavailable');
        await page.getByRole('button', { name: 'Clear fixed job restrictions', exact: true }).click();
        await expect(source).toBeFocused();
        assert.equal(await page.getByLabel('Work location', { exact: true }).count(), 0);
        await source.focus();
        await source.selectOption('wp-job-manager/open-jobs');
        const dialog = page.getByRole('dialog', { name: 'Review content source change' });
        await dialog.waitFor();
        await page.keyboard.press('Escape');
        assert.equal(await source.inputValue(), 'wordpress/posts');
        await expect(source).toBeFocused();
        await source.selectOption('wp-job-manager/open-jobs');
        await page.getByRole('dialog').getByRole('button', { name: 'Change draft source', exact: true }).click();
        assert.equal(await source.inputValue(), 'wp-job-manager/open-jobs');
        assert.equal(await page.getByLabel('Primary Post Type', { exact: true }).inputValue(), 'job_listing');
        await page.getByLabel('Work location', { exact: true }).selectOption('remote');
        await page.getByLabel('Job location contains', { exact: true }).fill('London');
        assert.equal(await page.getByLabel('Work location', { exact: true }).inputValue(), 'remote');
        await page.getByRole('tab', { name: /Card/ }).click();
        await page.locator('.gm-more-blocks-btn').click();
        await page.locator('.gm-block-grid-item').filter({ hasText: 'Job Detail' }).click();
        const field = page.getByLabel('Job field', { exact: true });
        assert.equal(await field.inputValue(), 'company');
        await field.selectOption('salary');
        assert.equal(await field.inputValue(), 'salary');
        await field.selectOption('closing-date');
        assert.equal(await field.inputValue(), 'closing-date');
        assert(await page.locator('.wp-block-gridmaster-pro-job-detail').count());
        await page.getByRole('tab', { name: /Content/ }).click();
        await source.focus();
        await source.selectOption('wordpress/posts');
        const incompatible = page.getByRole('dialog', { name: 'Review content source change' });
        await incompatible.waitFor();
        assert.match(await incompatible.textContent(), /Native job restrictions/);
        assert.match(await incompatible.textContent(), /job-detail|Job Detail/);
        await page.keyboard.press('Escape');
        await expect(source).toBeFocused();
        assert.equal(await page.getByLabel('Work location', { exact: true }).inputValue(), 'remote');
        await page.getByRole('tab', { name: /Filters/ }).click();
        await page.locator('.gm-add-filter-btn').click();
        assert(await page.locator('.gm-facet-picker-item').filter({ hasText: 'Category Tabs' }).isEnabled());
        assert(await page.getByRole('button', { name: /WooCommerce Price Range Slider/ }).isDisabled());
        await page.getByRole('button', { name: /Job Remote \/ On-site/ }).click();
        assert.equal(await page.getByLabel('Filter Label / Heading', { exact: true }).inputValue(), 'Work location');
        await page.locator('.gm-add-filter-btn').click();
        await page.getByRole('button', { name: /Job Location Search/ }).click();
        assert.equal(await page.getByLabel('Filter Label / Heading', { exact: true }).inputValue(), 'Job location');
        await page.getByRole('tab', { name: /Content/ }).click();
        await page.setViewportSize({ width: 375, height: 812 });
        assert(await source.isVisible());
        assert.equal(await page.getByLabel('Job location contains', { exact: true }).inputValue(), 'London');
        await page.setViewportSize({ width: 1280, height: 800 });
        await page.locator('.gm-blueprints-trigger-btn').click();
        await page.locator('.gm-blueprint-card').filter({ has: page.getByRole('heading', { name: 'Open Jobs Directory', exact: false }) }).getByRole('button', { name: 'Use Blueprint', exact: true }).click();
        assert.equal(await page.getByLabel('Work location', { exact: true }).inputValue(), 'remote', 'Native starter preserves fixed remote restrictions');
        assert.equal(await page.getByLabel('Job location contains', { exact: true }).inputValue(), 'London', 'Native starter preserves fixed location restrictions');
        await page.getByRole('tab', { name: /Card/ }).click();
        assert.equal(await page.locator('.wp-block-gridmaster-pro-job-detail').count(), 4, 'Native starter creates company, location, salary and closing-date elements');
        await page.getByRole('tab', { name: /Content/ }).click();
        await source.selectOption('wordpress/posts');
        assert.match(await page.getByRole('dialog').textContent(), /Filter unavailable: Work location/);
        assert.match(await page.getByRole('dialog').textContent(), /Filter unavailable: Job location/);
        await page.getByRole('dialog').getByRole('button', { name: 'Change draft source', exact: true }).click();
        assert.equal(await page.getByLabel('Job location contains', { exact: true }).inputValue(), 'London');
        assert(await page.getByLabel('Job location contains', { exact: true }).isDisabled());
        await page.getByRole('button', { name: 'Clear fixed job restrictions', exact: true }).click();
        await expect(source).toBeFocused();
        assert.equal(await page.getByLabel('Job location contains', { exact: true }).count(), 0, 'Explicit removal closes the retained-rules panel on an unrelated source');
      }
      await page.close();
    }
    const visual = await context.newPage();
    await visual.goto(base + '/');
    await visual.addStyleTag({ url: base + '/wp-content/plugins/gridmaster-pro/assets/css/modules/base.css' });
    await visual.setViewportSize({ width: 375, height: 812 });
    const wrapped = await visual.evaluate(() => {
      return ['ltr', 'rtl'].every(direction => {
        const root = document.createElement('div'); root.className = 'gm-grid-wrapper'; root.style.width = '200px'; root.dir = direction;
        const field = document.createElement('div'); field.className = 'gm-pro-field gm-job-detail'; field.textContent = (direction === 'rtl' ? 'شركة' : 'Company').repeat(150);
        root.appendChild(field); document.body.appendChild(root);
        const fits = field.scrollWidth <= root.clientWidth && getComputedStyle(field).direction === direction; root.remove(); return fits;
      });
    });
    assert(wrapped, 'Long literal native text wraps within narrow cards using the shipped CSS');
    await visual.close();
    assert.deepEqual(errors, []);
    assert.equal(writes.length, 0);
    console.log('PASS unsaved WPJM Builder fixture: source review/cancel/focus, job post type, fixed remote/location controls, native block insertion/inspector, taxonomy versus commerce controls, mobile/long text and actual inactive dependency; zero grid writes, no vendor runtime certification.');
  } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
