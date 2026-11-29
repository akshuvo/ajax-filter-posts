#!/usr/bin/env node
'use strict';
const assert = require('node:assert/strict');
const { chromium } = require('@playwright/test');
(async () => {
  const browser = await chromium.launch({ headless: true });
  try {
    const page = await browser.newPage({ reducedMotion: 'no-preference' });
    const errors = []; page.on('pageerror', error => errors.push(error.message));
    await page.addInitScript(() => { window.IntersectionObserver = class { observe() {} disconnect() {} }; });
    await page.goto((process.env.GM_TEST_URL || 'http://grid-master.local') + '/gridmaster-v2-demo/');
    const result = await page.evaluate(async () => {
      const active = new Map(); let next = 0, plays = 0, pauses = 0;
      const nativeSet = window.setInterval, nativeClear = window.clearInterval;
      window.setInterval = (callback, delay, ...args) => {
        if (delay < 1500) return nativeSet(callback, delay, ...args);
        const id = 'gm-media-' + ++next; active.set(id, callback); return id;
      };
      window.clearInterval = id => { if (String(id).startsWith('gm-media-')) active.delete(id); else nativeClear(id); };
      HTMLMediaElement.prototype.play = function() { plays++; return Promise.resolve(); };
      HTMLMediaElement.prototype.pause = function() { pauses++; };
      HTMLMediaElement.prototype.load = function() {};
      const slider = document.createElement('section');
      slider.className = 'gm-v2-grid gm-layout-slider'; slider.dataset.gridId = '900011';
      slider.dataset.sliderConfig = JSON.stringify({ autoplay: true, autoplay_speed: 3000, dots: false, pause_on_hover: false });
      slider.innerHTML = '<button class="gm-slider-playpause" type="button">Pause</button><div class="gm-grid-items gm-slider-track"><article class="gm-grid-item gm-slider-slide">First</article><article class="gm-grid-item gm-slider-slide">Second</article></div>';
      slider.style.display = 'none'; document.body.appendChild(slider);
      window.gridmasterInit(slider);
      if (active.size) throw new Error('Initially hidden slider starts autoplay');
      slider.style.display = ''; window.gridmasterInit(slider);
      if (active.size !== 1) throw new Error('Revealed slider does not resume exactly one clock');
      slider.style.display = 'none'; window.gridmasterInit(slider);
      if (active.size) throw new Error('Hidden host refresh retains autoplay clock');
      slider.style.display = ''; window.gridmasterInit(slider);
      slider.querySelector('button').click(); window.gridmasterInit(slider);
      if (active.size) throw new Error('Host refresh overrides explicit pause');
      slider.querySelector('button').click();
      if (active.size !== 1) throw new Error('Explicit restart creates no clock');
      window.gridmasterDestroy(slider);
      if (active.size) throw new Error('Slider teardown retains autoplay clock');
      const reels = document.createElement('section'); reels.className = 'gm-v2-grid gm-layout-reels'; reels.dataset.gridId = '900012'; reels.style.display = 'none';
      reels.innerHTML = '<div class="gm-grid-items gm-reels-track"><article class="gm-grid-item"><div class="gm-card-video-wrap"><video src="about:blank"></video></div></article></div>';
      document.body.appendChild(reels); window.gridmasterInit(reels);
      await new Promise(resolve => setTimeout(resolve, 160));
      if (plays) throw new Error('Hidden reel initial sync plays media');
      reels.style.display = ''; window.gridmasterInit(reels);
      if (plays !== 1) throw new Error('Revealed reel failed to synchronize active media once');
      reels.style.display = 'none'; window.gridmasterInit(reels);
      if (!pauses) throw new Error('Hidden reel did not pause media');
      window.gridmasterDestroy(reels);
      return { hiddenSliderClock: false, revealClock: 1, explicitPausePreserved: true, hiddenReelPlays: 0, revealReelPlays: plays };
    });
    assert.deepEqual(errors, []); console.log('PASS media host lifecycle:', JSON.stringify(result));
  } finally { await browser.close(); }
})().catch(error => { console.error(error.message); process.exitCode = 1; });
