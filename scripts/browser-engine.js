'use strict';
// Existing Playwright dependency only; no installation or browser launch on import.
const engines = require('@playwright/test');
const allowed = ['chromium', 'firefox', 'webkit'];
const browserName = process.env.GM_TEST_BROWSER_ENGINE || 'chromium';
if (!allowed.includes(browserName)) throw new Error('GM_TEST_BROWSER_ENGINE must be chromium, firefox or webkit');
module.exports = { browserName, browserType: engines[browserName], allowed };
