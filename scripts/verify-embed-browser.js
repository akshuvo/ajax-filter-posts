#!/usr/bin/env node
'use strict';
// Actual registered block + native BlockEditorProvider/BlockList, in unsaved memory only.
const assert = require('node:assert/strict');
const { chromium } = require('@playwright/test');
(async () => {
  const browser = await chromium.launch({ headless: true });
  try {
    const page = await browser.newPage();
    const errors = [], writes = [];
    page.on('pageerror', error => errors.push(error.message));
    await page.route('**/wp-json/gridmaster/**', route => {
      const request = route.request();
      if (!['GET', 'HEAD'].includes(request.method()) && !/\/(?:preview(?:\/render)?|fields\/validate)(?:\?|$)/.test(request.url())) {
        writes.push(request.url()); return route.abort();
      }
      return route.continue();
    });
    const base = process.env.GM_TEST_URL || 'http://grid-master.local';
    await page.goto(base + '/wp-admin/?localwp_auto_login=1');
    await page.goto(base + '/wp-admin/admin.php?page=gridmaster-builder');
    await page.evaluate(() => {
      const f = window.__gmEmbedFixture = { requests: [], aborted: [], initialized: [], destroyed: [] };
      const init = window.gridmasterInit, destroy = window.gridmasterDestroy;
      window.gridmasterInit = root => { f.initialized.push(root); if (init) init(root); };
      window.gridmasterDestroy = root => { f.destroyed.push(root); if (destroy) destroy(root); };
      wp.apiFetch.use((options, next) => {
        if (!String(options.path || '').includes('/embed-preview')) return next(options);
        f.requests.push(options);
        if (String(options.path).includes('/900000')) return new Promise((resolve, reject) => {
          options.signal.addEventListener('abort', () => { f.aborted.push(options.path); reject(new DOMException('Canceled', 'AbortError')); }, { once: true });
        });
        return next(options);
      });
      const host = document.createElement('div'); host.id = 'gm-native-embed-fixture';
      host.style.cssText = 'position:fixed;inset:0;background:white;overflow:auto;z-index:999999'; document.body.appendChild(host);
      const choices = [{ value: 18 }];
      f.gridId = Number(choices[0].value);
      f.reactRoot = wp.element.createRoot(host);
      function Fixture() {
        const [blocks, setBlocks] = wp.element.useState([wp.blocks.createBlock('gridmaster/grid', { gridId: f.gridId }), wp.blocks.createBlock('gridmaster/grid', { gridId: f.gridId })]);
        f.changeFirst = gridId => setBlocks(current => current.map((block, index) => index ? block : { ...block, attributes: { ...block.attributes, gridId } }));
        return wp.element.createElement(wp.blockEditor.BlockEditorProvider, { value: blocks, onInput: setBlocks, onChange: setBlocks, settings: { allowedBlockTypes: ['gridmaster/grid'] } }, wp.element.createElement(wp.blockEditor.BlockList));
      }
      f.reactRoot.render(wp.element.createElement(Fixture));
    });
    await page.locator('#gm-native-embed-fixture .gm-v2-grid').nth(1).waitFor();
    await page.waitForFunction(() => window.__gmEmbedFixture.initialized.length >= 2);
    const duplicateIds = await page.evaluate(() => {
      const ids = [...document.querySelectorAll('#gm-native-embed-fixture [id]')].map(node => node.id);
      return ids.filter((id, index) => ids.indexOf(id) !== index);
    });
    assert.deepEqual(duplicateIds, [], 'Repeated REST previews require unique generated DOM/control IDs');
    await page.evaluate(() => window.__gmEmbedFixture.changeFirst(9000001));
    await page.waitForFunction(() => window.__gmEmbedFixture.requests.some(request => request.path.includes('/9000001/')));
    await page.evaluate(() => window.__gmEmbedFixture.changeFirst(9000002));
    await page.waitForFunction(() => window.__gmEmbedFixture.aborted.some(path => path.includes('/9000001/')));
    await page.evaluate(() => window.__gmEmbedFixture.changeFirst(window.__gmEmbedFixture.gridId));
    await page.waitForFunction(() => window.__gmEmbedFixture.aborted.length === 2);
    await page.waitForFunction(() => window.__gmEmbedFixture.requests.filter(request => request.path.includes('/' + window.__gmEmbedFixture.gridId + '/')).length >= 3);
    await page.waitForTimeout(250);
    const result = await page.evaluate(() => {
      const f = window.__gmEmbedFixture;
      f.reactRoot.unmount();
      if (!f.initialized.every(root => root && root.classList.contains('gm-live-embed-preview'))) throw new Error('Native block initialized an unrelated document/sibling');
      if (f.destroyed.length < 3) throw new Error('Replaced/unmounted native preview retained controllers');
      if (document.querySelector('#gm-native-embed-fixture .components-notice.is-error')) throw new Error('Aborted preview displayed an error');
      return { abortedRequests: f.aborted.length, scopedInitializations: f.initialized.length, destroyedPlacements: f.destroyed.length };
    });
    const initBeforeIframe = await page.evaluate(() => window.__gmEmbedFixture.initialized.length);
    await page.evaluate(() => {
      const iframe = document.createElement('iframe'); iframe.id = 'gm-native-iframe-fixture'; document.body.appendChild(iframe);
      const root = wp.element.createRoot(iframe.contentDocument.body); window.__gmEmbedFixture.iframeRoot = root;
      const block = wp.blocks.createBlock('gridmaster/grid', { gridId: window.__gmEmbedFixture.gridId });
      root.render(wp.element.createElement(wp.blockEditor.BlockEditorProvider, { value: [block], onInput: () => {}, onChange: () => {}, settings: { allowedBlockTypes: ['gridmaster/grid'] } }, wp.element.createElement(wp.blockEditor.BlockList)));
    });
    await page.frameLocator('#gm-native-iframe-fixture').locator('.gm-v2-grid').waitFor();
    await page.waitForFunction(() => document.querySelector('#gm-native-iframe-fixture').contentDocument.querySelector('link[rel="stylesheet"]'));
    await page.waitForTimeout(100);
    assert.equal(await page.evaluate(() => window.__gmEmbedFixture.initialized.length), initBeforeIframe, 'Iframe without runtime remains styled/static; parent runtime never owns foreign elements');
    await page.evaluate(() => window.__gmEmbedFixture.iframeRoot.unmount());
    assert.equal(writes.length, 0); assert.deepEqual(errors, []);
    console.log('PASS native unsaved Gutenberg embeds:', JSON.stringify(result), '; zero owner writes');
  } finally { await browser.close(); }
})().catch(error => { console.error(error.message); process.exitCode = 1; });
