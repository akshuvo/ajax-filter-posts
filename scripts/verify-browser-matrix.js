#!/usr/bin/env node
'use strict';
// Optional temporary browser binaries; no npm changes, global installs or WP activation.
const fs = require('node:fs'), path = require('node:path');
const { execFileSync } = require('node:child_process');
const { allowed } = require('./browser-engine');
const root = path.resolve(__dirname, '..');
const selected = [...new Set((process.env.GM_TEST_BROWSER_ENGINES || allowed.join(',')).split(',').map(value => value.trim()))];
if (!selected.length || selected.some(value => !allowed.includes(value))) throw new Error('Choose only chromium, firefox and/or webkit');
const temporary = process.env.GM_TEST_DOWNLOAD_BROWSERS === '1' ? fs.mkdtempSync(path.join(root, 'tests/public-contracts/.browser-engines-')) : null;
const env = { ...process.env };
const failures = [];
try {
  if (temporary) {
    env.PLAYWRIGHT_BROWSERS_PATH = temporary; env.PLAYWRIGHT_SKIP_BROWSER_GC = '1';
    env.TMPDIR = path.join(temporary, 'profiles'); fs.mkdirSync(env.TMPDIR, { mode: 0o700 });
  }
  if (temporary) {
    const cli = path.join(path.dirname(require.resolve('@playwright/test/package.json')), 'cli.js');
    execFileSync(process.execPath, [cli, 'install', '--no-remove', '--no-progress', ...selected], { env, stdio: 'inherit' });
  }
  for (const engine of selected) {
    const scoped = { ...env, GM_TEST_BROWSER_ENGINE: engine };
    console.log('Browser matrix: ' + engine + ' / Playwright ' + require('@playwright/test/package.json').version);
    try {
      execFileSync(process.execPath, ['-e', "require('./scripts/browser-engine').browserType.launch({headless:true}).then(async browser=>{console.log('Engine version: '+browser.version());await browser.close();}).catch(error=>{console.error(error.message);process.exitCode=1;})"], { cwd: root, env: scoped, stdio: 'inherit' });
    } catch (error) { failures.push(engine + ': launch'); continue; }
    for (const script of ['verify-theme-browser.js', 'verify-public-browser.js', 'verify-builder-bridge-browser.js', 'verify-source-browser.js']) {
      try { execFileSync(process.execPath, [path.join(__dirname, script)], { env: scoped, stdio: 'inherit' }); }
      catch (error) { failures.push(engine + ': ' + script); }
    }
    if (process.env.GM_TEST_NATIVE_BROWSERS === '1') {
      for (const script of ['verify-polylang-native.js', 'verify-job-manager-native.js']) {
        try { execFileSync(process.execPath, [path.join(__dirname, script)], { env: { ...scoped, GM_TEST_BROWSER: '1' }, stdio: 'inherit' }); }
        catch (error) { failures.push(engine + ': ' + script); }
      }
    }
  }
} finally {
  if (temporary) fs.rmSync(temporary, { recursive: true });
}
if (failures.length) { console.error('Browser matrix failures: ' + failures.join('; ')); process.exitCode = 1; }
