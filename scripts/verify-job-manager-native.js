#!/usr/bin/env node
'use strict';
// Temporary official package, fresh databases only; never installs/activates on the owner site.
const { execFileSync } = require('node:child_process');
const fs = require('node:fs'), path = require('node:path');
const root = path.resolve(__dirname, '..');
const fixture = fs.mkdtempSync(path.join(root, 'tests/public-contracts/.native-job-manager-'));
try {
  const extract = `import urllib.request,zipfile,io,pathlib,sys,stat,hashlib
root=pathlib.Path(sys.argv[1]).resolve()
url='https://downloads.wordpress.org/plugin/wp-job-manager.2.4.12.zip'
with urllib.request.urlopen(url,timeout=30) as response: payload=response.read(20*1024*1024+1)
assert len(payload)<=20*1024*1024,'Archive download budget exceeded'
assert hashlib.sha256(payload).hexdigest()=='f6f22e890b5e46e89c4fe18458a69dc26ff6954285594644507a61ecc44a0c2f','Pinned vendor archive changed; review source evidence before testing'
z=zipfile.ZipFile(io.BytesIO(payload)); entries=z.infolist()
assert len(entries)<=10000 and sum(i.file_size for i in entries)<=80*1024*1024,'Archive extraction budget exceeded'
for entry in entries:
 name=entry.filename
 assert name.startswith('wp-job-manager/') and '..' not in pathlib.PurePosixPath(name).parts and '\\\\' not in name,'Unsafe archive entry'
 assert not stat.S_ISLNK(entry.external_attr>>16),'Archive symlinks are unsupported'
 target=(root/name).resolve(); assert target.is_relative_to(root),'Unsafe archive destination'
 if entry.is_dir(): target.mkdir(parents=True,exist_ok=True)
 else:
  target.parent.mkdir(parents=True,exist_ok=True)
  target.write_bytes(z.read(entry))
print('Temporary official WPJM 2.4.12 test package; SHA-256 '+hashlib.sha256(payload).hexdigest())`;
  execFileSync('python3', ['-c', extract, fixture], { stdio: 'inherit' });
  execFileSync(process.execPath, [path.join(__dirname, 'verify-public-contracts.js')], {
    env: { ...process.env, GM_TEST_WPJM: 'native', GM_TEST_WPJM_NATIVE: path.join(fixture, 'wp-job-manager/wp-job-manager.php'), GM_TEST_JOB_BROWSER_FIXTURE: process.env.GM_TEST_BROWSER === '1' ? path.join(fixture, 'job-facets.json') : '' }, stdio: 'inherit',
  });
  if (process.env.GM_TEST_BROWSER === '1') execFileSync(process.execPath, [path.join(__dirname, 'verify-job-facets-browser.js'), path.join(fixture, 'job-facets.json')], { stdio: 'inherit' });
} finally {
  fs.rmSync(fixture, { recursive: true });
}
