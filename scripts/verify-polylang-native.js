#!/usr/bin/env node
'use strict';
// Temporary official package, fresh databases only; never installs/activates on the owner site.
const { execFileSync } = require('node:child_process');
const fs = require('node:fs'), path = require('node:path');
const root = path.resolve(__dirname, '..');
const fixture = fs.mkdtempSync(path.join(root, 'tests/public-contracts/.native-polylang-'));
try {
  const extract = `import urllib.request,zipfile,io,pathlib,sys,stat,hashlib
root=pathlib.Path(sys.argv[1]).resolve()
url='https://downloads.wordpress.org/plugin/polylang.3.9.2.zip'
with urllib.request.urlopen(url,timeout=30) as response: payload=response.read(20*1024*1024+1)
assert len(payload)<=20*1024*1024,'Archive download budget exceeded'
assert hashlib.sha256(payload).hexdigest()=='90d695711f642efd942d9b7ce25698827b7332a7b26222dfd21719c300e5f9cb','Pinned vendor archive changed; review source evidence before testing'
z=zipfile.ZipFile(io.BytesIO(payload)); entries=z.infolist()
assert len(entries)<=10000 and sum(i.file_size for i in entries)<=80*1024*1024,'Archive extraction budget exceeded'
for entry in entries:
 name=entry.filename
 assert name.startswith('polylang/') and '..' not in pathlib.PurePosixPath(name).parts and '\\\\' not in name,'Unsafe archive entry'
 assert not stat.S_ISLNK(entry.external_attr>>16),'Archive symlinks are unsupported'
 target=(root/name).resolve(); assert target.is_relative_to(root),'Unsafe archive destination'
 if entry.is_dir(): target.mkdir(parents=True,exist_ok=True)
 else:
  target.parent.mkdir(parents=True,exist_ok=True)
  target.write_bytes(z.read(entry))
print('Temporary official Polylang 3.9.2 test package; SHA-256 '+hashlib.sha256(payload).hexdigest())`;
  execFileSync('python3', ['-c', extract, fixture], { stdio: 'inherit' });
  for (const context of ['frontend', 'rest']) {
    execFileSync(process.execPath, [path.join(__dirname, 'verify-public-contracts.js')], {
      env: { ...process.env, GM_TEST_LANGUAGE: 'polylang-native', GM_TEST_POLYLANG_CONTEXT: context, GM_TEST_POLYLANG_NATIVE: path.join(fixture, 'polylang/polylang.php'), GM_TEST_LANGUAGE_BROWSER_FIXTURE: process.env.GM_TEST_BROWSER === '1' ? path.join(fixture, 'languages.json') : '' }, stdio: 'inherit',
    });
    if (process.env.GM_TEST_BROWSER === '1') execFileSync(process.execPath, [path.join(__dirname, 'verify-native-language-browser.js'), path.join(fixture, 'languages.json')], { stdio: 'inherit' });
  }
} finally {
  fs.rmSync(fixture, { recursive: true });
}
