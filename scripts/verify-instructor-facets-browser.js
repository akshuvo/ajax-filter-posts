#!/usr/bin/env node
'use strict';
// Shipped runtime and real recorded native responses; no owner grids/settings saves.
const assert = require('node:assert/strict');
const fs = require('node:fs'), path = require('node:path');
const { expect } = require('@playwright/test');
const { browserType, browserName } = require('./browser-engine');
const target = path.resolve(process.argv[2] || '');
assert(target.startsWith(path.resolve(__dirname, '../tests/public-contracts') + '/.native-tutor-') && path.basename(target) === 'courses.json');
const fixture = JSON.parse(fs.readFileSync(target, 'utf8')).instructorFilters;
const base = process.env.GM_TEST_URL || 'http://grid-master.local';
(async () => {
  const browser = await browserType.launch({ headless: true });
  try {
    const page = await browser.newPage(), requests = [], errors = [];
    let failCounts = false, failNext = false;
    page.on('pageerror', error => errors.push(error.message));
    await page.route('**/wp-json/gridmaster/v2/grids/*/render', route => {
      const body = route.request().postDataJSON(); requests.push(body);
      if (failNext) { failNext = false; return route.fulfill({ status: 503, contentType: 'application/json', body: '{"message":"Unavailable"}' }); }
      const id = Number(new URL(route.request().url()).pathname.split('/').at(-2));
      const key = [id === fixture.fixed_id ? 'fixed' : 'all', body.meta?.gm_tutor_instructor || '', body.search || ''].join('|');
      assert(fixture.responses[key], 'Recorded native instructor response: ' + key);
      const data = structuredClone(fixture.responses[key]);
      if (failCounts) { failCounts = false; data.tutor_instructor_options = { options: [], unavailable: true, message: 'Instructor choices are unavailable. Clear the filters or try again.' }; }
      return route.fulfill({ contentType: 'application/json', body: JSON.stringify(data) });
    });
    await page.route(base + '/__gridmaster-instructor-controls__*', route => route.fulfill({ contentType: 'text/html', body: '<!doctype html><html lang="en"><head><meta name="viewport" content="width=device-width, initial-scale=1"></head><body>' + fixture.html + '</body></html>' }));
    await page.goto(base + '/__gridmaster-instructor-controls__?campaign=keep#courses');
    for (const file of ['assets/css/frontend-v2.css', '../gridmaster-pro/assets/css/modules/base.css', '../gridmaster-pro/assets/css/modules/facets.css']) await page.addStyleTag({ content: fs.readFileSync(path.resolve(__dirname, '..', file), 'utf8') });
    await page.evaluate(address => { window.gridmasterV2 = { restUrl: address + '/wp-json/gridmaster/v2/' }; }, base);
    await page.addScriptTag({ path: path.resolve(__dirname, '../assets/js/frontend-v2.js') });
    const roots = page.locator('.gm-v2-grid'); await expect(roots).toHaveCount(2);
    const first = roots.nth(0), fixed = roots.nth(1);
    const control = first.getByRole('combobox', { name: 'Course instructor', exact: true });
    const fixedControl = fixed.getByRole('combobox', { name: 'Course instructor', exact: true });
    const waitIdle = () => expect(first).not.toHaveClass(/gm-loading/);
    await expect(control.locator('option')).toHaveText(['Any instructor', 'Ada Instructor (2)', 'Ben Instructor (2)', 'Cara Instructor (2)']);
    await expect(fixedControl.locator('option')).toHaveText(['Any instructor', 'Ada Instructor (2)', 'Ben Instructor (1)']);
    await control.focus(); await control.selectOption(String(fixture.ids.b));
    await expect(first.locator('.gm-grid-items')).toContainText('Instructor query two');
    await expect(control).toBeFocused();
    await expect(first.locator('.gm-active-filter-chip[data-chip-key="gm_tutor_instructor"]')).toContainText('Ben Instructor');
    await expect(fixedControl).toHaveValue(''); await expect(fixed.locator('.gm-grid-items')).not.toContainText('Instructor query two');
    await control.selectOption(String(fixture.ids.c)); await expect(first.locator('.gm-grid-items')).toContainText('Instructor query three');
    await page.goBack(); await expect(control).toHaveValue(String(fixture.ids.b)); await waitIdle();
    await page.goForward(); await expect(control).toHaveValue(String(fixture.ids.c)); await waitIdle();
    await first.locator('.gm-active-filter-chip[data-chip-key="gm_tutor_instructor"]').click(); await expect(control).toHaveValue(''); await waitIdle();
    failNext = true; await control.selectOption(String(fixture.ids.b)); await expect(first.locator('.gm-request-error')).toBeVisible();
    await first.locator('.gm-request-error button').click(); await expect(first.locator('.gm-grid-items')).toContainText('Instructor query two');
    const search = first.locator('.gm-filter-search'); await search.fill('one');
    await expect(control.locator('option')).toHaveText(['Any instructor', 'Ada Instructor (1)', 'Ben Instructor (1)']);
    await first.getByRole('button', { name: 'Reset all filters', exact: true }).click(); await expect(control).toHaveValue(''); await expect(search).toHaveValue(''); await waitIdle();
    failCounts = true; await control.focus(); await control.selectOption(String(fixture.ids.c)); await expect(control).toBeDisabled();
    await expect(first.locator('[data-gm-facet-type="tutor-instructor"] .gm-instructor-status')).toContainText('Instructor choices are unavailable');
    await expect(control.locator('option')).toHaveText(['Any instructor', 'Selected instructor unavailable']);
    await expect(first.locator('.gm-grid-items')).toContainText('Instructor query three');
    const instructorRetry = first.getByRole('button', { name: 'Retry instructor choices', exact: true });
    await expect(instructorRetry).toBeFocused(); const retriesBefore = requests.length;
    await instructorRetry.press('Enter'); await expect(control).toBeEnabled(); await expect(control).toBeFocused();
    assert.equal(requests.length, retriesBefore + 1, 'Instructor keyboard Retry sends one scoped request');
    await expect(control).toHaveValue(String(fixture.ids.c));
    await first.getByRole('button', { name: 'Reset all filters', exact: true }).click(); await expect(control).toBeEnabled(); await waitIdle();
    await fixedControl.selectOption(String(fixture.ids.b)); await expect(fixed.locator('.gm-grid-items')).toContainText('Instructor query one'); await expect(fixed.locator('.gm-grid-items')).not.toContainText('Instructor query two');
    await search.fill('missing'); await expect(first.locator('.gm-no-results')).toBeVisible();
    await expect(first.locator('.gm-instructor-status')).toContainText('No instructors match');
    assert.equal(new URL(page.url()).searchParams.get('campaign'), 'keep'); assert.equal(new URL(page.url()).hash, '#courses');
    await page.setViewportSize({ width: 375, height: 812 });
    for (const dir of ['ltr', 'rtl']) { await page.locator('body').evaluate((node, direction) => node.dir = direction, dir); assert(await control.evaluate(node => node.getBoundingClientRect().width <= node.closest('.gm-v2-grid').clientWidth), 'Instructor controls fit ' + dir); }
    const count = requests.length; await fixed.locator('.gm-filter-search').fill('pending'); await fixed.evaluate(node => window.gridmasterDestroy(node)); await page.waitForTimeout(400);
    assert.equal(requests.length, count); assert.deepEqual(errors, []);
    console.log(browserName + ': PASS native instructor results/counts, fixed AND visitor, sibling search, history/chips, focus, independent grids, request/count failure/recovery, empty/mobile/RTL/teardown.');
  } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
