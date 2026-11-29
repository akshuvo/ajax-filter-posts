#!/usr/bin/env node
'use strict';

// Boots the existing WordPress core against a newly created, disposable database.
// Never boots wp-load.php or activates plugins in the owner's database.
const { execFileSync } = require('node:child_process');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');
const root = path.resolve(__dirname, '..');
const core = path.resolve(root, '../../..');
const env = { ...process.env, GM_TEST_CORE: core };
env.GM_TEST_EXPECT_HOME = process.env.GM_TEST_URL || 'http://grid-master.local';
env.GM_TEST_TABLE_PREFIX = execFileSync('wp', ['--path=' + core, 'config', 'get', 'table_prefix', '--type=variable'], { encoding: 'utf8' }).trim();
for (const key of ['DB_NAME', 'DB_USER', 'DB_PASSWORD', 'DB_HOST']) {
  env[`GM_TEST_${key}`] = execFileSync('wp', ['--path=' + core, 'config', 'get', key], { encoding: 'utf8' }).replace(/\r?\n$/, '');
}
if (env.GM_TEST_DB_HOST === 'localhost') {
  const local = path.join(os.homedir(), 'Library/Application Support/Local/run');
  env.GM_TEST_SOCKETS = fs.existsSync(local)
    ? JSON.stringify(fs.readdirSync(local).map(id => path.join(local, id, 'mysql/mysqld.sock')).filter(file => fs.existsSync(file)))
    : '[]';
}
const modes = ['free', 'paired', 'reverse', 'pro-only'];
if (process.env.GM_TEST_WOO === '1') modes.push('woo-free', 'woo-paired');
for (const mode of modes) {
  execFileSync('php', [path.join(root, 'tests/public-contracts/run.php'), mode], {
    env, stdio: ['ignore', 'inherit', 'inherit'],
  });
}
