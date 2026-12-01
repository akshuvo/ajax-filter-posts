#!/usr/bin/env node
'use strict';
// Existing Storefront fixture plus synthetic reset/RTL/container stress; no theme switching.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { firefox, webkit } = require('@playwright/test');
const { browserType, browserName } = require('./browser-engine');
(async () => {
  const browser = await browserType.launch({ headless: true });
  try {
    const page = await browser.newPage({ reducedMotion: 'reduce' });
    const errors = []; page.on('pageerror', error => errors.push(error.message));
    await page.addInitScript(() => { window.IntersectionObserver = class { observe() {} disconnect() {} }; });
    await page.goto((process.env.GM_TEST_URL || 'http://grid-master.local') + '/gridmaster-v2-demo/');
    for (const width of [1280, 768, 375, 320]) {
      await page.setViewportSize({ width, height: 900 });
      assert(await page.locator('.gm-v2-grid').first().isVisible());
      assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1), 'Existing Storefront page overflow at ' + width);
    }
    const original = await page.locator('.gm-v2-grid').first().evaluate(node => node.outerHTML);
    // Separate DOM with a realistic global reset; compare an unrelated form before/after plugin CSS.
    const isolated = await browser.newPage({ reducedMotion: 'reduce' });
    await isolated.setContent('<!doctype html><html><head><style>*{box-sizing:border-box}body{margin:0;font:16px/1.5 sans-serif}button,input,select{font:inherit;border:2px solid #777;border-radius:0}button{background:#ddd;color:#222}img{max-width:100%;height:auto}</style></head><body><form id="outside"><button>Outside button</button><input aria-label="Outside field"></form><main id="fixture"></main></body></html>');
    const outsideStyle = () => isolated.locator('#outside button, #outside input').evaluateAll(nodes => nodes.map(node => { const s = getComputedStyle(node); return [s.color, s.backgroundColor, s.border, s.padding, s.fontSize, s.width, s.height]; }));
    const before = await outsideStyle();
    await isolated.addStyleTag({ content: fs.readFileSync(path.resolve(__dirname, '../assets/css/frontend-v2.css'), 'utf8') });
    assert.deepEqual(await outsideStyle(), before, 'Frontend CSS changes no unrelated form styles');
    await isolated.locator('#fixture').evaluate((host, html) => { host.innerHTML = html; }, original);
    let measurements = 0;
    for (const width of [1280, 768, 375, 320]) {
      await isolated.setViewportSize({ width, height: 900 });
      for (const direction of ['ltr', 'rtl']) {
        const measured = await isolated.evaluate(direction => {
          document.documentElement.dir = direction;
          const grid = document.querySelector('.gm-v2-grid');
          const bounds = grid.getBoundingClientRect();
          const items = grid.querySelector('.gm-grid-items').getBoundingClientRect();
          return { rootOverflow: grid.scrollWidth - grid.clientWidth, pageOverflow: document.documentElement.scrollWidth - innerWidth, itemsOverflow: items.right - bounds.right, cardCount: grid.querySelectorAll('.gm-grid-item').length };
        }, direction);
        assert(measured.cardCount > 0);
        assert(measured.pageOverflow <= 1 && measured.rootOverflow <= 1 && measured.itemsOverflow <= 1, JSON.stringify({ width, direction, ...measured }));
        measurements++;
      }
    }
    // Viewport columns remain authored. Record the constrained-host geometry without overriding settings.
    await isolated.setViewportSize({ width: 1280, height: 900 });
    const constrained = await isolated.evaluate(() => {
      const host = document.querySelector('#fixture'); host.style.width = '340px';
      const grid = host.querySelector('.gm-v2-grid');
      return { width: grid.clientWidth, scrollWidth: grid.scrollWidth, columns: getComputedStyle(grid.querySelector('.gm-grid-items')).gridTemplateColumns };
    });
    assert(constrained.scrollWidth <= constrained.width + 1, 'Constrained embed has no horizontal overflow');
    assert.deepEqual(errors, []);
    console.log(browserName + ': PASS CSS scope/reset + Storefront markup geometry:', JSON.stringify({ version: browser.version(), viewportDirectionCases: measurements, constrained, firefoxAvailable: fs.existsSync(firefox.executablePath()), webkitAvailable: fs.existsSync(webkit.executablePath()) }));
  } finally { await browser.close(); }
})().catch(error => { console.error(error.message); process.exitCode = 1; });
