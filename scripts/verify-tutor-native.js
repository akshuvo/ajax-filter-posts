#!/usr/bin/env node
'use strict';
// Temporary official package, fresh databases only; never installs/activates on the owner site.
const { execFileSync } = require('node:child_process');
const fs = require('node:fs'), path = require('node:path');
const root = path.resolve(__dirname, '..');
const fixture = fs.mkdtempSync(path.join(root, 'tests/public-contracts/.native-tutor-'));
try {
  const extract = `import urllib.request,zipfile,io,pathlib,sys,stat,hashlib
root=pathlib.Path(sys.argv[1]).resolve()
url='https://downloads.wordpress.org/plugin/tutor.4.1.3.zip'
with urllib.request.urlopen(url,timeout=30) as response: payload=response.read(20*1024*1024+1)
assert len(payload)<=20*1024*1024,'Archive download budget exceeded'
assert hashlib.sha256(payload).hexdigest()=='8d33875095d5e39f0d77ed7cf7e37029a862401ba95e35970325245b2dcc1238','Pinned vendor archive changed; review source evidence before testing'
z=zipfile.ZipFile(io.BytesIO(payload)); entries=z.infolist()
assert len(entries)<=10000 and sum(i.file_size for i in entries)<=80*1024*1024,'Archive extraction budget exceeded'
for entry in entries:
 name=entry.filename
 assert name.startswith('tutor/') and '..' not in pathlib.PurePosixPath(name).parts and '\\\\' not in name,'Unsafe archive entry'
 assert not stat.S_ISLNK(entry.external_attr>>16),'Archive symlinks are unsupported'
 target=(root/name).resolve(); assert target.is_relative_to(root),'Unsafe archive destination'
 if entry.is_dir(): target.mkdir(parents=True,exist_ok=True)
 else:
  target.parent.mkdir(parents=True,exist_ok=True)
  target.write_bytes(z.read(entry))
print('Temporary official Tutor LMS 4.1.3 test package; SHA-256 '+hashlib.sha256(payload).hexdigest())`;
  execFileSync('python3', ['-c', extract, fixture], { stdio: 'inherit' });
  for (const lessonType of ['lesson', 'gm_training_unit']) {
    execFileSync(process.execPath, [path.join(__dirname, 'verify-public-contracts.js')], {
      env: { ...process.env, GM_TEST_TUTOR: 'native', GM_TEST_TUTOR_LESSON_TYPE: lessonType, GM_TEST_TUTOR_COURSE_TYPE: lessonType === 'lesson' ? 'courses' : 'gm_course_catalogue', GM_TEST_TUTOR_NATIVE: path.join(fixture, 'tutor/tutor.php'), ...(process.env.GM_TEST_BROWSER === '1' ? { GM_TEST_TUTOR_BROWSER_JSON: path.join(fixture, 'courses.json') } : {}) }, stdio: 'inherit',
    });
    if (process.env.GM_TEST_BROWSER === '1') {
      for (const script of ['verify-native-course-browser.js', 'verify-course-facets-browser.js', 'verify-instructor-facets-browser.js']) execFileSync(process.execPath, [path.join(__dirname, script), path.join(fixture, 'courses.json')], { env: process.env, stdio: 'inherit' });
    }
  }
} finally {
  fs.rmSync(fixture, { recursive: true });
}
