#!/usr/bin/env node
'use strict';
// Reuse the existing owned database runner; no owner settings or activation changes.
const { execFileSync } = require('node:child_process');
const path = require('node:path');
for (const selection of ['off', 'woocommerce', 'edd', 'wp-job-manager', 'tutor-lms', 'elementor', 'beaver', 'bricks', 'wpbakery', 'widget', 'malformed']) {
  execFileSync(process.execPath, [path.join(__dirname, 'verify-public-contracts.js')], {
    env: { ...process.env, GM_TEST_ADDONS_FIXTURE: selection }, stdio: 'inherit',
  });
}
