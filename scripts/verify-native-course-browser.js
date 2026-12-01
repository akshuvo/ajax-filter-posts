#!/usr/bin/env node
'use strict';
// Real native Tutor server output, shipped runtime/CSS; no native plugin web activation.
const assert = require('node:assert/strict');
const fs = require('node:fs'), path = require('node:path');
const { expect } = require('@playwright/test');
const { browserType, browserName } = require('./browser-engine');
const fixturePath = path.resolve(process.argv[2] || '');
const testRoot = path.resolve(__dirname, '../tests/public-contracts');
assert(fixturePath.startsWith(testRoot + '/.native-tutor-') && path.basename(fixturePath) === 'courses.json', 'Only native runner output is accepted');
const fixture = JSON.parse(fs.readFileSync(fixturePath, 'utf8'));
const base = process.env.GM_TEST_URL || 'http://grid-master.local';
(async () => {
  const browser = await browserType.launch({ headless: true });
  try {
    const page = await browser.newPage();
    const errors = [], requests = [];
    let failNext = false;
    page.on('pageerror', error => errors.push(error.message));
    await page.route('**/wp-json/gridmaster/v2/grids/*/render', route => {
      const body = route.request().postDataJSON(); requests.push(body);
      if (failNext) { failNext = false; return route.fulfill({ status: 503, contentType: 'application/json', body: JSON.stringify({ message: 'Native course fixture unavailable' }) }); }
      const key = [body.search || '', body.page || 1].join('|');
      assert(fixture.responses[key], 'Recorded native course response: ' + key);
      return route.fulfill({ contentType: 'application/json', body: JSON.stringify(fixture.responses[key]) });
    });
    await page.route(base + '/__gridmaster-course-fixture__*', route => route.fulfill({ contentType: 'text/html', body: '<!doctype html><html lang="en"><head><meta name="viewport" content="width=device-width, initial-scale=1"></head><body><main>' + fixture.html + '</main></body></html>' }));
    await page.goto(base + '/__gridmaster-course-fixture__?campaign=keep#courses');
    for (const file of ['assets/css/frontend-v2.css', '../gridmaster-pro/assets/css/modules/base.css']) await page.addStyleTag({ content: fs.readFileSync(path.resolve(__dirname, '..', file), 'utf8') });
    await page.evaluate(address => { window.gridmasterV2 = { restUrl: address + '/wp-json/gridmaster/v2/' }; }, base);
    await page.addScriptTag({ path: path.resolve(__dirname, '../assets/js/frontend-v2.js') });
    const roots = page.locator('.gm-v2-grid'); await expect(roots).toHaveCount(2);
    const first = roots.nth(0), sibling = roots.nth(1);
    await expect(first.locator('.gm-tutor-detail-difficulty')).toHaveText('Beginner');
    await expect(first.locator('.gm-tutor-price')).toHaveText('Free');
    await expect(first.locator('.gm-tutor-detail-duration')).toHaveText('2 hours 15 minutes');
    const untouched = await sibling.locator('.gm-grid-items').textContent();
    const search = first.locator('.gm-filter-search'); await search.focus(); await expect(search).toBeFocused();
    await first.locator('.gm-page-btn[data-page="2"]').first().click();
    await expect(first.locator('.gm-tutor-detail-difficulty')).toHaveText('Expert');
    await expect(first.locator('.gm-tutor-detail-duration')).toHaveText('1 hour');
    await expect(first.locator('.gm-tutor-price')).toContainText('$79.00');
    await expect(first.locator('.gm-tutor-price del')).toHaveText('$99.00');
    await search.fill('paid');
    await expect.poll(() => requests.at(-1)?.search).toBe('paid');
    await expect(first).not.toHaveClass(/gm-loading/);
    assert.equal(requests.at(-1).page, 1);
    await page.goBack(); await expect(search).toHaveValue('');
    await expect(first.locator('.gm-tutor-detail-difficulty')).toHaveText('Expert');
    await page.goForward(); await expect(search).toHaveValue('paid');
    await expect(first).not.toHaveClass(/gm-loading/);
    failNext = true;
    await search.fill('missing');
    await expect(first.locator('.gm-request-error')).toBeVisible();
    await expect(first.locator('.gm-tutor-detail-difficulty')).toHaveText('Expert');
    await first.locator('.gm-request-error button').click();
    await expect(first.locator('.gm-no-results')).toBeVisible();
    await first.locator('.gm-btn-reset').click();
    await expect(first.locator('.gm-tutor-detail-difficulty')).toHaveText('Beginner');
    await expect(first.locator('.gm-tutor-price')).toHaveText('Free');
    assert.equal(await sibling.locator('.gm-grid-items').textContent(), untouched);
    const location = new URL(page.url()); assert.equal(location.searchParams.get('campaign'), 'keep'); assert.equal(location.hash, '#courses');
    await page.setViewportSize({ width: 375, height: 812 });
    await expect(first.locator('.gm-tutor-detail-duration')).toBeVisible();
    assert(await first.locator('.gm-tutor-detail-duration').evaluate(node => node.scrollWidth <= node.closest('.gm-grid-item').clientWidth));
    const count = requests.length;
    await sibling.locator('.gm-filter-search').fill('paid');
    await sibling.evaluate(node => window.gridmasterDestroy(node)); await page.waitForTimeout(400);
    assert.equal(requests.length, count, 'Course teardown cancels pending search without touching its sibling');
    if (fixture.linkedPriceHtml) {
      await page.locator('main').evaluate((node, html) => node.innerHTML = html, fixture.linkedPriceHtml);
      const prices = page.locator('.gm-tutor-price'); await expect(prices).toHaveCount(2);
      for (const price of await prices.all()) { await expect(price).toContainText('$81.00'); await expect(price.locator('del')).toContainText('$101.00'); }
      for (const direction of ['ltr', 'rtl']) {
        await page.locator('main').evaluate((node, dir) => node.dir = dir, direction);
        for (const price of await prices.all()) assert(await price.evaluate(node => node.scrollWidth <= node.closest('.gm-grid-item').clientWidth + 1), 'Native linked money fits a narrow ' + direction + ' card');
      }
    }
    if (fixture.linkedEDDHtml) {
      await page.locator('main').evaluate((node, html) => node.innerHTML = html, fixture.linkedEDDHtml);
      const prices = page.locator('.gm-tutor-price'); await expect(prices).toHaveCount(2);
      for (const price of await prices.all()) { await expect(price).toHaveText('$5.00'); assert.equal(await price.locator('[id^="edd_price_"]').count(), 0); }
      assert.equal(await page.locator('main').getByText('PRIVATE_PRICE', { exact: false }).count(), 0);
      for (const direction of ['ltr', 'rtl']) {
        await page.locator('main').evaluate((node, dir) => node.dir = dir, direction);
        for (const price of await prices.all()) assert(await price.evaluate(node => node.scrollWidth <= node.closest('.gm-grid-item').clientWidth + 1 && !!node.querySelector('bdi')), 'Native EDD price stays isolated and fits a narrow ' + direction + ' card');
      }
    }
    if (fixture.instructorHtml) {
      await page.locator('main').evaluate((node, html) => node.innerHTML = html, fixture.instructorHtml);
      const fields = page.locator('.gm-tutor-detail-instructors'); await expect(fields).toHaveCount(2);
      await expect(fields.nth(0).getByRole('list')).toBeVisible();
      await expect(fields.nth(0).getByRole('listitem')).toHaveCount(3);
      await expect(fields.nth(1).getByRole('listitem')).toHaveCount(3);
      await expect(fields.nth(0).getByRole('link')).toHaveCount(3);
      await expect(fields.nth(1).getByRole('link')).toHaveCount(0);
      const author = fields.nth(0).getByRole('link', { name: 'Public course author', exact: true });
      await expect(author).toHaveAttribute('href', /\/profile\/gm-instructor-primary\?view=instructor$/);
      await page.keyboard.press('Tab'); await author.focus(); await expect(author).toBeFocused();
      assert(await author.evaluate(node => getComputedStyle(node).outlineStyle !== 'none'), 'Instructor links have a visible keyboard focus outline');
      assert.equal(await page.locator('main').getByText('INSTRUCTOR_PRIVATE', { exact: false }).count(), 0);
      for (const direction of ['ltr', 'rtl']) {
        await page.locator('main').evaluate((node, dir) => node.dir = dir, direction);
        for (const field of await fields.all()) assert(await field.evaluate(node => node.scrollWidth <= node.closest('.gm-grid-item').clientWidth + 1 && node.querySelectorAll('bdi').length === 3), 'Instructor list wraps and isolates names in a narrow ' + direction + ' card');
      }
    }
    assert.deepEqual(errors, []);
    console.log(browserName + ': PASS native Tutor recorded responses: public fields/prices, public instructor names/profile links and optional linked Woo/EDD amounts, independent placements, paging/search/history/reset/empty/retry/mobile/teardown. No native activation/payment/learning web certification.');
  } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
