#!/usr/bin/env node
'use strict';
const assert = require('node:assert/strict');
const fs = require('node:fs'), path = require('node:path');
const { expect } = require('@playwright/test');
const { browserType, browserName } = require('./browser-engine');
const target = path.resolve(process.argv[2] || '');
assert(target.startsWith(path.resolve(__dirname, '../tests/public-contracts') + '/.native-tutor-') && path.basename(target) === 'courses.json');
const fixture = JSON.parse(fs.readFileSync(target, 'utf8')).difficulty;
const base = process.env.GM_TEST_URL || 'http://grid-master.local';
(async () => {
  const browser = await browserType.launch({ headless: true });
  try {
    const page = await browser.newPage(), requests = [], errors = [];
    let failNext = false;
    page.on('pageerror', error => errors.push(error.message));
    await page.route('**/wp-json/gridmaster/v2/grids/*/render', route => {
      const body = route.request().postDataJSON(); requests.push(body);
      if (failNext) { failNext = false; return route.fulfill({ status: 503, contentType: 'application/json', body: '{"message":"Fixture unavailable"}' }); }
      const id = Number(new URL(route.request().url()).pathname.split('/').at(-2));
      const key = [id === fixture.fixed_id ? 'fixed' : 'all', body.meta?.gm_tutor_difficulty || ''].join('|');
      assert(fixture.responses[key], 'Recorded native course control response: ' + key);
      return route.fulfill({ contentType: 'application/json', body: JSON.stringify(fixture.responses[key]) });
    });
    await page.route(base + '/__gridmaster-course-controls__*', route => route.fulfill({ contentType: 'text/html', body: '<!doctype html><html><head><meta name="viewport" content="width=device-width, initial-scale=1"></head><body>' + fixture.html + '</body></html>' }));
    await page.goto(base + '/__gridmaster-course-controls__?campaign=keep#courses');
    for (const file of ['assets/css/frontend-v2.css', '../gridmaster-pro/assets/css/modules/base.css', '../gridmaster-pro/assets/css/modules/facets.css']) await page.addStyleTag({ content: fs.readFileSync(path.resolve(__dirname, '..', file), 'utf8') });
    await page.evaluate(address => { window.gridmasterV2 = { restUrl: address + '/wp-json/gridmaster/v2/' }; }, base);
    await page.addScriptTag({ path: path.resolve(__dirname, '../assets/js/frontend-v2.js') });
    const roots = page.locator('.gm-v2-grid'); await expect(roots).toHaveCount(2);
    const first = roots.nth(0), fixed = roots.nth(1);
    const control = first.getByRole('combobox', { name: 'Course difficulty', exact: true });
    const fixedControl = fixed.getByRole('combobox', { name: 'Course difficulty', exact: true });
    await control.focus(); await expect(control).toBeFocused();
    assert.notEqual(await control.evaluate(node => getComputedStyle(node).borderStyle), 'none');
    const waitIdle = () => expect(first).not.toHaveClass(/gm-loading/);
    await control.selectOption('expert'); await expect(first.locator('.gm-grid-items')).toContainText('Course catalogue paid');
    await expect(first.locator('.gm-active-filter-chip[data-chip-key="gm_tutor_difficulty"]')).toContainText('Course difficulty: Expert');
    await expect(fixed.locator('.gm-grid-items')).toContainText('Course catalogue free'); await expect(fixedControl).toHaveValue('');
    await control.selectOption('beginner'); await expect(first.locator('.gm-grid-items')).toContainText('Course catalogue free');
    await page.goBack(); await expect(control).toHaveValue('expert'); await expect(first.locator('.gm-grid-items')).toContainText('Course catalogue paid');
    await page.goForward(); await expect(control).toHaveValue('beginner'); await waitIdle();
    await first.locator('.gm-active-filter-chip[data-chip-key="gm_tutor_difficulty"]').click(); await expect(control).toHaveValue(''); await waitIdle();
    failNext = true; await control.selectOption('expert'); await expect(first.locator('.gm-request-error')).toBeVisible();
    await expect(first.locator('.gm-grid-items')).toContainText('Course catalogue free');
    await first.locator('.gm-request-error button').click(); await expect(first.locator('.gm-grid-items')).toContainText('Course catalogue paid');
    await fixedControl.selectOption('expert'); await expect(fixed.locator('.gm-no-results')).toBeVisible();
    const reset = fixed.getByRole('button', { name: 'Reset all filters', exact: true });
    await expect(fixed).not.toHaveClass(/gm-loading/); await expect(reset).toBeEnabled();
    const beforeReset = requests.length;
    await reset.focus(); await expect(reset).toBeFocused(); await reset.press('Enter');
    await expect(fixedControl).toHaveValue(''); await expect(fixed.locator('.gm-grid-items')).toContainText('Course catalogue free');
    assert.equal(requests.length, beforeReset + 1, 'Keyboard Reset after Active Filters makes one request');
    const beforeClear = requests.length;
    await first.locator('.gm-clear-all-filters').click(); await expect(control).toHaveValue(''); await waitIdle();
    assert.equal(requests.length, beforeClear + 1, 'Clear All has one scoped request');
    assert.equal(new URL(page.url()).searchParams.get('campaign'), 'keep'); assert.equal(new URL(page.url()).hash, '#courses');
    await page.setViewportSize({ width: 375, height: 812 }); await expect(control).toBeVisible(); await expect(fixedControl).toBeVisible();
    assert(await control.evaluate(node => node.getBoundingClientRect().width <= node.closest('.gm-v2-grid').clientWidth));
    const count = requests.length; const search = fixed.locator('.gm-filter-search'); await search.fill('pending'); await fixed.evaluate(node => window.gridmasterDestroy(node)); await page.waitForTimeout(400);
    assert.equal(requests.length, count, 'Course filter teardown cancels pending work'); assert.deepEqual(errors, []);
    console.log(browserName + ': PASS native course visitor replay: scoped exact level, fixed AND visitor, accessible styled selects, independent grids, history/chips/reset/retry/empty/mobile/teardown. No native web activation certification.');
  } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
