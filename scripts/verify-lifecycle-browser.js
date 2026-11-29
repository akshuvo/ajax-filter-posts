#!/usr/bin/env node
'use strict';
// Uses the existing demo DOM. Requests are held in browser memory; no grid writes/cart actions.
const assert = require('node:assert/strict');
const { chromium } = require('@playwright/test');
const base = process.env.GM_TEST_URL || 'http://grid-master.local';
(async () => {
  const browser = await chromium.launch({ headless: true });
  try {
    const page = await browser.newPage();
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    // Keep unrelated infinite sentinels from auto-paging while the fixture moves its sibling.
    await page.addInitScript(() => {
      window.__gmFixtureObservers = [];
      window.IntersectionObserver = class {
        constructor() { this.active = false; window.__gmFixtureObservers.push(this); }
        observe() { this.active = true; }
        disconnect() { this.active = false; }
      };
    });
    await page.goto(base + '/gridmaster-v2-demo/');
    const result = await page.evaluate(async () => {
      const delay = ms => new Promise(resolve => setTimeout(resolve, ms));
      const roots = [...document.querySelectorAll('.gm-v2-grid')];
      if (roots.length !== 2) throw new Error('Two-grid fixture unavailable');
      const [root, sibling] = roots;
      const placement = root.parentElement;
      const original = root.innerHTML;
      const namespace = root.dataset.urlNamespace;
      const calls = [];
      const nativeFetch = window.fetch;
      window.fetch = (url, options) => {
        if (!String(url).includes('/render')) return nativeFetch(url, options);
        const call = { url, aborted: false };
        calls.push(call);
        return new Promise((resolve, reject) => {
          options.signal.addEventListener('abort', () => {
            call.aborted = true;
            reject(new DOMException('Aborted fixture', 'AbortError'));
          }, { once: true });
        });
      };
      const click = node => node.querySelector('.gm-filter-btn:not([data-term-id="0"])').click();
      root.remove();
      window.gridmasterInit();
      click(root);
      await delay(20);
      if (calls.length) throw new Error('Detached controller still submits requests after host replacement');
      if (typeof window.gridmasterDestroy !== 'function') throw new Error('Scoped destroy API missing');
      placement.appendChild(root);
      for (let index = 0; index < 5; index++) window.gridmasterInit(root);
      click(root);
      if (calls.length !== 1) throw new Error('Repeated initialization duplicated listeners or missed the root itself');
      window.gridmasterDestroy(root);
      if (!calls[0].aborted) throw new Error('Destroy did not abort a pending request');
      click(root);
      if (calls.length !== 1) throw new Error('Destroy retained filter listeners');
      root.innerHTML = original;
      window.gridmasterInit(root);
      const search = root.querySelector('.gm-search-input');
      if (search) { search.value = 'pending fixture'; search.dispatchEvent(new Event('input', { bubbles: true })); }
      window.gridmasterDestroy(root);
      await delay(400);
      if (calls.length !== 1) throw new Error('Destroy did not cancel a pending debounce');
      window.gridmasterInit(root);
      const detachedControls = root.querySelector('.gm-filters-wrap');
      root.innerHTML = original;
      window.gridmasterInit(root);
      click(detachedControls);
      if (calls.length !== 1) throw new Error('In-place replacement retained old control listeners');
      click(root);
      if (calls.length !== 2) throw new Error('In-place replacement did not initialize new controls once');
      window.gridmasterDestroy(root);
      click(sibling);
      if (calls.length !== 3) throw new Error('Scoped teardown affected its sibling');
      window.gridmasterDestroy(sibling);
      if (window.__gmFixtureObservers.some(observer => observer.active)) throw new Error('Destroy retained an intersection observer');
      if (calls.some(call => !call.aborted)) throw new Error('A destroyed request remains live');
      window.gridmasterInit(root);
      if (root.dataset.urlNamespace !== namespace) throw new Error('Remount changed the existing namespace');
      const names = [...root.querySelectorAll('.gm-filter-radio')].map(input => input.name);
      if (names.some(name => (name.match(/--g\d+_\d+/g) || []).length > 1)) throw new Error('Radio namespace suffixes accumulated');
      window.gridmasterDestroy(root);
      return { scenarios: 9, requests: calls.length };
    });
    assert.deepEqual(errors, []);
    console.log('PASS live lifecycle:', JSON.stringify(result));
  } finally { await browser.close(); }
})().catch(error => { console.error(error.message); process.exitCode = 1; });
