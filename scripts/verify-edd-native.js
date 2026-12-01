#!/usr/bin/env node
'use strict';
// Temporary official package, fresh databases only; never installs/activates on the owner site.
const { execFileSync } = require('node:child_process');
const fs = require('node:fs'), path = require('node:path');
const root = path.resolve(__dirname, '..');
const fixture = fs.mkdtempSync(path.join(root, 'tests/public-contracts/.native-edd-'));
try {
  const extract = `import urllib.request,zipfile,io,pathlib,sys,stat,hashlib
root=pathlib.Path(sys.argv[1]).resolve()
url='https://downloads.wordpress.org/plugin/easy-digital-downloads.3.7.3.zip'
with urllib.request.urlopen(url,timeout=30) as response: payload=response.read(20*1024*1024+1)
assert len(payload)<=20*1024*1024,'Archive download budget exceeded'
assert hashlib.sha256(payload).hexdigest()=='0838c8c7bcdb7ca0e7f5df8c5634f190e4046b1ac623005c1e1d2bb82654e6cc','Pinned vendor archive changed; review source evidence before testing'
z=zipfile.ZipFile(io.BytesIO(payload)); entries=z.infolist()
assert len(entries)<=10000 and sum(i.file_size for i in entries)<=80*1024*1024,'Archive extraction budget exceeded'
for entry in entries:
 name=entry.filename
 assert name.startswith('easy-digital-downloads/') and '..' not in pathlib.PurePosixPath(name).parts and '\\\\' not in name,'Unsafe archive entry'
 assert not stat.S_ISLNK(entry.external_attr>>16),'Archive symlinks are unsupported'
 target=(root/name).resolve(); assert target.is_relative_to(root),'Unsafe archive destination'
 if entry.is_dir(): target.mkdir(parents=True,exist_ok=True)
 else:
  target.parent.mkdir(parents=True,exist_ok=True)
  target.write_bytes(z.read(entry))
print('Temporary official EDD 3.7.3 test package; SHA-256 '+hashlib.sha256(payload).hexdigest())`;
  execFileSync('python3', ['-c', extract, fixture], { stdio: 'inherit' });
  execFileSync(process.execPath, [path.join(__dirname, process.env.GM_TEST_TUTOR_PRICING === '1' ? 'verify-tutor-native.js' : 'verify-public-contracts.js')], {
    env: { ...process.env, GM_TEST_EDD: 'native', GM_TEST_EDD_NATIVE: path.join(fixture, 'easy-digital-downloads/easy-digital-downloads.php') }, stdio: 'inherit',
  });
} finally {
  fs.rmSync(fixture, { recursive: true });
}
