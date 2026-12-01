#!/usr/bin/env node
'use strict';
// Real disposable WordPress databases; public vendor APIs are explicit models.
const { execFileSync } = require('node:child_process');
const path = require('node:path');
for (const version of ['2.4.12', '3.0.0']) {
  execFileSync(process.execPath, [path.join(__dirname, 'verify-public-contracts.js')], {
    env: { ...process.env, GM_TEST_WPJM: '1', GM_TEST_WPJM_VERSION: version }, stdio: 'inherit',
  });
}
