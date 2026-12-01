#!/usr/bin/env node
'use strict';
// Actual editor assets with unsaved native capability fixtures; no native web certification.
const assert = require('node:assert/strict');
const fs = require('node:fs'), path = require('node:path');
const { expect } = require('@playwright/test');
const { browserType, browserName } = require('./browser-engine');
const base = process.env.GM_TEST_URL || 'http://grid-master.local';
(async () => {
  const browser = await browserType.launch({ headless: true });
  try {
    const context = await browser.newContext();
    const errors = [], writes = [];
    await context.route('**/wp-json/gridmaster/**', route => {
      const request = route.request();
      if (!['GET', 'HEAD'].includes(request.method()) && !request.url().includes('/preview')) { writes.push(request.url()); return route.abort(); }
      return route.continue();
    });
    const login = await context.newPage(); await login.goto(base + '/wp-admin/?localwp_auto_login=1'); await login.close();
    for (const scenario of ['insert', 'unknown-field']) {
      const page = await context.newPage(); page.on('pageerror', error => errors.push(error.message));
      await page.addInitScript(mode => {
        let initial;
        Object.defineProperty(window, 'gridmasterBuilderData', { configurable: true, get: () => initial, set: value => {
          value.config = { ...value.config, source: { id: 'tutor-lms/courses', schema_version: 1 }, query: { post_type: 'gm_course_catalogue', tutor_difficulty: mode === 'unknown-field' ? 'future-difficulty' : 'all_levels', tutor_instructor: mode === 'unknown-field' ? ['unavailable-saved-instructor'] : '' }, facets: [] };
          value.metadata.sources = value.metadata.sources.map(source => source.id === 'tutor-lms/courses' ? { ...source, post_types: ['gm_course_catalogue'], available: true, reason: '', message: '', capabilities: [...source.capabilities, 'tutor-fields', 'tutor-price', 'tutor-query', 'tutor-difficulty', 'tutor-instructors', 'tutor-instructor-query', 'tutor-instructor'] } : source);
          value.metadata.post_types.push({ name: 'gm_course_catalogue', label: 'Native course fixture', taxonomies: [] });
          if (mode === 'unknown-field') value.block_content = '<!-- wp:gridmaster/card --><!-- wp:gridmaster-pro/tutor-detail {"field":"future-student-state"} /--><!-- /wp:gridmaster/card -->';
          initial = value;
        } });
      }, scenario);
      await page.goto(base + '/wp-admin/admin.php?page=gridmaster-builder');
      await page.getByRole('tab', { name: /Card/ }).click();
      if (scenario === 'insert') {
        await page.locator('.gm-more-blocks-btn').click();
        const card = page.locator('.gm-block-grid-item').filter({ hasText: 'Course Detail' });
        await expect(card).toBeEnabled(); await card.click();
      } else await page.locator('.wp-block-gridmaster-pro-tutor-detail').click();
      const field = page.getByLabel('Course field', { exact: true });
      await expect(field).toHaveValue(scenario === 'insert' ? 'difficulty' : '__unavailable');
      if (scenario === 'unknown-field') {
        assert(await field.locator('option:checked').isDisabled());
        await page.getByRole('tab', { name: /Content/ }).click(); await page.getByRole('tab', { name: /Card/ }).click();
        await page.locator('.wp-block-gridmaster-pro-tutor-detail').click(); await expect(field).toHaveValue('__unavailable');
      }
      await field.selectOption('duration'); await expect(field).toHaveValue('duration');
      const profileLinks = page.getByLabel('Link public instructor profiles', { exact: true });
      await expect(profileLinks).toHaveCount(0);
      await field.selectOption('instructors'); await expect(profileLinks).not.toBeChecked();
      await profileLinks.focus(); await page.keyboard.press('Space'); await expect(profileLinks).toBeChecked();
      await field.selectOption('duration'); await expect(profileLinks).toHaveCount(0);
      await field.selectOption('instructors'); await expect(profileLinks).toBeChecked();
      await expect(page.locator('.wp-block-gridmaster-pro-tutor-detail')).toBeVisible();
      await page.locator('.gm-more-blocks-btn').click();
      const priceCard = page.locator('.gm-block-grid-item').filter({ hasText: 'Course Price' });
      await expect(priceCard).toBeEnabled(); await priceCard.click();
      const regularPrice = page.getByLabel('Show regular price on sale', { exact: true });
      await expect(regularPrice).toBeChecked(); await regularPrice.uncheck();
      await expect(regularPrice).not.toBeChecked();
      await expect(page.locator('.wp-block-gridmaster-pro-tutor-price')).toContainText('Public course price appears in Preview.');
      await page.getByRole('tab', { name: /Content/ }).click();
      const source = page.getByLabel('Content source', { exact: true });
      const difficulty = page.getByLabel('Course difficulty', { exact: true });
      if (scenario === 'unknown-field') {
        await expect(difficulty).toHaveValue('__unavailable');
        await page.getByRole('button', { name: 'Clear fixed course difficulty', exact: true }).click();
        await expect(source).toBeFocused(); await expect(difficulty).toHaveValue('all_levels');
      }
      await difficulty.selectOption('expert'); await expect(difficulty).toHaveValue('expert');
      const instructor = page.getByLabel('Course instructor ID', { exact: true });
      if (scenario === 'unknown-field') {
        await expect(page.getByRole('tabpanel', { name: /Content/ }).getByText('The saved instructor restriction is unavailable. Its value is retained until you change or clear it.', { exact: true })).toBeVisible();
        await expect(instructor).toHaveValue('');
        await page.getByRole('button', { name: 'Clear fixed course instructor', exact: true }).click();
        await expect(instructor).toBeFocused();
        await expect(page.getByRole('tabpanel', { name: /Content/ }).getByText('The saved instructor restriction is unavailable. Its value is retained until you change or clear it.', { exact: true })).toHaveCount(0);
      }
      await instructor.fill('42'); await expect(instructor).toHaveValue('42');
      await page.getByRole('button', { name: 'Clear fixed course instructor', exact: true }).click();
      await expect(instructor).toBeFocused(); await expect(instructor).toHaveValue('');
      await instructor.fill('42');
      await page.getByRole('tab', { name: /Filters/ }).click();
      await page.locator('.gm-add-filter-btn').click();
      await page.getByRole('button', { name: /Course Difficulty \(Pro\)/ }).click();
      await expect(page.getByLabel('Filter Label / Heading', { exact: true })).toHaveValue('Course difficulty');
      await expect(page.getByText(/Visitors choose a native course difficulty within your fixed catalogue rules/)).toBeVisible();
      await page.locator('.gm-add-filter-btn').click();
      await page.getByRole('button', { name: /Course Instructor \(Pro\)/ }).click();
      await expect(page.getByLabel('Filter Label / Heading', { exact: true })).toHaveValue('Course instructor');
      await page.getByRole('tab', { name: /Content/ }).click();
      await source.focus(); await source.selectOption('wordpress/posts');
      const review = page.getByRole('dialog', { name: 'Review content source change' }); await expect(review).toContainText(/Course Detail/); await expect(review).toContainText(/Course Price/); await expect(review).toContainText(/Native course difficulty/); await expect(review).toContainText('Filter unavailable: Course difficulty'); await expect(review).toContainText('Filter unavailable: Course instructor'); await expect(review).toContainText('Native course instructor');
      await page.keyboard.press('Escape'); await expect(source).toBeFocused(); await expect(source).toHaveValue('tutor-lms/courses');
      await page.locator('.gm-blueprints-trigger-btn').click();
      await page.locator('.gm-blueprint-card').filter({ has: page.getByRole('heading', { name: 'Public Course Catalogue', exact: false }) }).getByRole('button', { name: 'Use Blueprint', exact: true }).click();
      await expect(page.getByLabel('Primary Post Type', { exact: true })).toHaveValue('gm_course_catalogue');
      await expect(difficulty).toHaveValue('expert'); await expect(instructor).toHaveValue('42');
      await page.getByRole('tab', { name: /Card/ }).click();
      await expect(page.locator('.wp-block-gridmaster-pro-tutor-detail')).toHaveCount(2);
      await expect(page.locator('.wp-block-gridmaster-read-more')).toContainText('View course details');
      await page.getByRole('tab', { name: /Content/ }).click();
      await page.setViewportSize({ width: 375, height: 812 }); await expect(source).toBeVisible();
      await page.close();
    }
    const visual = await context.newPage(); await visual.setContent('<div class="gm-grid-wrapper" style="width:200px"><div class="gm-pro-field gm-tutor-detail"></div><div class="gm-pro-field gm-tutor-price"></div></div>');
    await visual.addStyleTag({ content: fs.readFileSync(path.resolve(__dirname, '../../gridmaster-pro/assets/css/modules/base.css'), 'utf8') });
    for (const direction of ['ltr', 'rtl']) {
      for (const selector of ['.gm-tutor-detail', '.gm-tutor-price']) assert(await visual.locator(selector).evaluate((node, dir) => { node.parentElement.dir = dir; node.textContent = 'Course'.repeat(150); return node.scrollWidth <= node.parentElement.clientWidth && getComputedStyle(node).direction === dir; }, direction), 'Native course field/price text wraps in a narrow ' + direction + ' card');
    }
    await visual.close(); assert.deepEqual(errors, []); assert.equal(writes.length, 0);
    console.log(browserName + ': PASS actual unsaved course block insertion/inspector, unknown field/rule retention and explicit removal, source review/focus, mobile/RTL wrapping; zero attempted grid writes. Native source metadata is a fixture.');
  } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
