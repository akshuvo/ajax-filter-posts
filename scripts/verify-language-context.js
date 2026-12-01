#!/usr/bin/env node
'use strict';
// Disposable real-WordPress databases; vendor APIs are explicitly doubled, never installed.
const { execFileSync } = require('node:child_process');
const path = require('node:path');
for (const provider of ['polylang', 'wpml4', 'wpml5']) {
  for (const restoration of provider === 'polylang' ? ['throw'] : ['throw', 'mismatch']) {
    execFileSync(process.execPath, [path.join(__dirname, 'verify-public-contracts.js')], {
      env: { ...process.env, GM_TEST_LANGUAGE: provider, GM_TEST_LANGUAGE_SCOPE_FAILURE: restoration }, stdio: 'inherit',
    });
  }
}
