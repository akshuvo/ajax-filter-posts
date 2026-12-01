#!/usr/bin/env node
'use strict';
// Real disposable WordPress databases and explicit EDD API doubles, no plugin install.
const { execFileSync } = require('node:child_process');
const path = require('node:path');
for (const version of ['3.7.3', '4.0.0']) {
  execFileSync(process.execPath, [path.join(__dirname, 'verify-public-contracts.js')], {
    env: { ...process.env, GM_TEST_EDD: '1', GM_TEST_EDD_VERSION: version }, stdio: 'inherit',
  });
}
