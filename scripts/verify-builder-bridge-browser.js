#!/usr/bin/env node
'use strict';
// Shared host-event/observer contract on real DOM; synthetic host hooks are not vendor certification.
const assert = require('node:assert/strict');
const path = require('node:path');
const { browserType, browserName } = require('./browser-engine');
(async () => {
  const browser = await browserType.launch({ headless: true });
  try {
    const page = await browser.newPage();
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    await page.addInitScript(() => {
      window.IntersectionObserver = class { observe() {} disconnect() {} };
    });
    await page.goto((process.env.GM_TEST_URL || 'http://grid-master.local') + '/gridmaster-v2-demo/');
    await page.evaluate(() => {
      const root = document.querySelector('.gm-v2-grid');
      const canvas = document.createElement('section');
      canvas.className = 'elementor'; canvas.dataset.elementorId = 'gm-fixture';
      root.parentElement.insertBefore(canvas, root); canvas.appendChild(root);
      const fixture = window.__gmBridgeFixture = { root, canvas, actions: [], init: [], destroyed: [], observed: [], requests: 0 };
      const nativeInit = window.gridmasterInit, nativeDestroy = window.gridmasterDestroy;
      window.gridmasterInit = node => { fixture.init.push(node); nativeInit(node); };
      window.gridmasterDestroy = node => { fixture.destroyed.push(node); nativeDestroy(node); };
      window.elementorFrontend = { hooks: { addAction: (name, callback) => fixture.actions.push({ name, callback }) } };
      const NativeObserver = window.MutationObserver;
      window.MutationObserver = class extends NativeObserver {
        observe(node, options) { fixture.observed.push(node); return super.observe(node, options); }
      };
      window.fetch = (url) => { if (String(url).includes('/render')) fixture.requests++; return new Promise(() => {}); };
    });
    await page.addScriptTag({ path: path.resolve(__dirname, '../assets/integrations/builder-preview.js') });
    await page.addScriptTag({ path: path.resolve(__dirname, '../assets/integrations/builder-preview.js') });
    const result = await page.evaluate(async () => {
      const f = window.__gmBridgeFixture;
      window.dispatchEvent(new Event('elementor/frontend/init'));
      if (window.jQuery) window.jQuery(window).trigger('elementor/frontend/init');
      if (f.actions.length !== 1) throw new Error('Repeated script/host readiness registered duplicate Elementor hooks');
      if (f.observed.some(node => node === document.body || node === document.documentElement)) throw new Error('Bridge installed a document-wide observer');
      if (!f.observed.includes(f.canvas)) throw new Error('Actual fixture canvas was not observed');
      f.init.length = 0;
      f.actions[0].callback({ 0: f.canvas });
      if (f.init.length !== 1 || f.init[0] !== f.canvas) throw new Error('Elementor callback ignored its placement root');
      f.init.length = 0;
      f.root.remove();
      await new Promise(resolve => setTimeout(resolve, 20));
      if (!f.destroyed.includes(f.root)) throw new Error('Canvas removal did not tear down the removed placement');
      f.root.querySelector('.gm-filter-btn:not([data-term-id="0"])').click();
      if (f.requests) throw new Error('Removed canvas control retained its controller');
      const replacement = f.root.cloneNode(true);
      f.canvas.appendChild(replacement);
      await new Promise(resolve => setTimeout(resolve, 160));
      if (f.init.length !== 1 || f.init[0] !== replacement) throw new Error('Added grid was not initialized once within its placement');
      const ignored = document.createElement('p'); ignored.textContent = 'Unrelated editor decoration';
      f.canvas.appendChild(ignored);
      await new Promise(resolve => setTimeout(resolve, 140));
      if (f.init.length !== 1) throw new Error('Non-grid mutations triggered grid initialization');
      const link = document.createElement('a'); link.href = 'https://example.invalid/purchase';
      const wrapper = document.createElement('div'); wrapper.className = 'gm-builder-preview-wrapper'; wrapper.appendChild(link); f.canvas.appendChild(wrapper);
      if (link.dispatchEvent(new MouseEvent('click', { bubbles: true, cancelable: true }))) throw new Error('Canvas card navigation was not intercepted');
      window.gridmasterDestroy(f.canvas);
      return { hostHookRegistrations: f.actions.length, observedCanvases: f.observed.length, scopedMounts: f.init.length };
    });
    assert.deepEqual(errors, []);
    console.log(browserName + ': PASS shared builder bridge:', JSON.stringify(result));
  } finally { await browser.close(); }
})().catch(error => { console.error(error.message); process.exitCode = 1; });
