#!/usr/bin/env node
'use strict';
const assert = require('node:assert/strict');
const path = require('node:path');
const { chromium } = require('@playwright/test');
(async () => {
  const browser = await chromium.launch({ headless: true });
  try {
    const page = await browser.newPage();
    const errors = []; page.on('pageerror', error => errors.push(error.message));
    await page.addInitScript(() => { window.IntersectionObserver = class { observe() {} disconnect() {} }; });
    await page.goto((process.env.GM_TEST_URL || 'http://grid-master.local') + '/gridmaster-v2-demo/');
    assert.equal(await page.locator('script[src*="modules/countdown.js"]').count(), 0, 'Fixture starts without a previously loaded countdown module');
    await page.evaluate(() => {
      const f = window.__gmCountdownFixture = { intervals: new Map(), next: 0, starts: 0 };
      const nativeSet = window.setInterval, nativeClear = window.clearInterval;
      window.setInterval = (callback, delay, ...args) => {
        if (delay !== 1000) return nativeSet(callback, delay, ...args);
        const id = ++f.next; f.starts++; f.intervals.set(id, callback); return 'gm-fixture-' + id;
      };
      window.clearInterval = id => { if (String(id).startsWith('gm-fixture-')) f.intervals.delete(Number(id.split('-').pop())); else nativeClear(id); };
      f.make = seconds => {
        const grid = document.querySelector('.gm-v2-grid').cloneNode(true);
        grid.querySelectorAll('.gm-sale-countdown').forEach(node => node.remove());
        const timer = document.createElement('div'); timer.className = 'gm-sale-countdown'; timer.dataset.saleEnd = String(Math.floor(Date.now() / 1000) + seconds); timer.dataset.expiredMsg = '<Expired safely>';
        timer.innerHTML = '<span class="gm-cd-days"></span><span class="gm-cd-hours"></span><span class="gm-cd-mins"></span><span class="gm-cd-secs"></span>';
        grid.appendChild(timer); document.body.appendChild(grid); return { grid, timer };
      };
    });
    await page.addScriptTag({ path: path.resolve(__dirname, '../../gridmaster-pro/assets/js/modules/countdown.js') });
    await page.waitForTimeout(100);
    const result = await page.evaluate(() => {
      const f = window.__gmCountdownFixture;
      const first = f.make(3600), sibling = f.make(7200);
      window.gridmasterInit(first.grid); window.gridmasterInit(first.grid); window.gridmasterInit(sibling.grid);
      if (f.intervals.size !== 1 || f.starts !== 1) throw new Error('Repeated placements created duplicate ticking clocks');
      if (!window.jQuery(first.timer).data('gm-timer-active')) throw new Error('Mounted placement did not initialize its countdown');
      window.gridmasterDestroy(first.grid);
      if (window.jQuery(first.timer).data('gm-timer-active')) throw new Error('Destroyed placement retained timer state');
      if (!window.jQuery(sibling.timer).data('gm-timer-active') || f.intervals.size !== 1) throw new Error('Destroy affected sibling countdown');
      sibling.grid.remove(); [...f.intervals.values()].forEach(tick => tick());
      if (f.intervals.size || window.jQuery(sibling.timer).data('gm-timer-active')) throw new Error('Disconnected legacy placement retained clock/state');
      const expired = f.make(-60); window.gridmasterInit(expired.grid);
      if (f.intervals.size || expired.timer.textContent !== '<Expired safely>' || expired.timer.querySelector('expired')) throw new Error('Expired initial value leaked a clock or unsafe HTML');
      window.gridmasterInit(first.grid);
      if (f.intervals.size !== 1 || !window.jQuery(first.timer).data('gm-timer-active')) throw new Error('Remounted placement did not restart its countdown');
      window.gridmasterDestroy(first.grid); window.gridmasterDestroy(expired.grid);
      return { sharedClock: true, siblingIsolation: true, expiredInitialClock: false, detachedCleanup: true, remount: true };
    });
    assert.deepEqual(errors, []); console.log('PASS Pro countdown lifecycle:', JSON.stringify(result));
  } finally { await browser.close(); }
})().catch(error => { console.error(error.message); process.exitCode = 1; });
