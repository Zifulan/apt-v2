// Runs Code.gs against imitations of Google's services (Drive, Sheets, web requests) and a
// fake Gemini, talking to a REAL WordPress that has the APT Draft Gateway plugin.
//
// Usage: node run-tests.js <wp-site-dir> <wp-cli.phar> <wp-base-url> <drafter-app-password> <test.pdf>
const vm = require('vm'), fs = require('fs'), cp = require('child_process'), os = require('os'), path = require('path');
const [siteDir, wpcli, baseUrl, drafterPw, basePdf] = process.argv.slice(2);
const tmp = fs.mkdtempSync(path.join(os.tmpdir(), 'aptdp-'));
let pass = 0, fail = 0;
const ok = (cond, label) => { if (cond) { pass++; console.log('  PASS  ' + label); } else { fail++; console.log('  FAIL  ' + label); } };
const wp = (...args) => cp.execFileSync('php', [wpcli, '--allow-root', ...args], { cwd: siteDir, encoding: 'utf8', stdio: ['ignore', 'pipe', 'ignore'] }).trim();

/* ---------- imitations of the Google services ---------- */
const noop = () => new Proxy(function () {}, { get: (t, p) => (p === 'then' ? undefined : noop()), apply: () => noop() });
class Blob { constructor(bytes, name, ct) { this.bytes = Buffer.from(bytes); this.name = name; this.ct = ct || 'application/pdf'; }
  getBytes() { return this.bytes; } getName() { return this.name; } setName(n) { this.name = n; return this; } getContentType() { return this.ct; } }
let idc = 0;
const files = {}, folders = {};
class File { constructor(name, bytes, folder) { this.id = 'f' + (++idc); this.name = name; this.bytes = Buffer.from(bytes); this.folder = folder; files[this.id] = this; folder.files.push(this); }
  getId() { return this.id; } getName() { return this.name; } getSize() { return this.bytes.length; } getBlob() { return new Blob(this.bytes, this.name); }
  moveTo(dest) { this.folder.files = this.folder.files.filter(f => f !== this); this.folder = dest; dest.files.push(this); return this; } }
class Folder { constructor(name) { this.id = 'd' + (++idc); this.name = name; this.files = []; folders[this.id] = this; }
  getId() { return this.id; } createFolder(n) { return new Folder(n); }
  getFilesByType(mt) { const list = this.files.slice(); let i = 0; return { hasNext: () => i < list.length, next: () => list[i++] }; } }
const DriveApp = { createFolder: n => new Folder(n), getFolderById: id => folders[id], getFileById: id => { if (!files[id]) throw new Error('no file'); return files[id]; } };

class Range { constructor(sh, r, c, nr, nc) { Object.assign(this, { sh, r, c, nr: nr || 1, nc: nc || 1 }); }
  getValues() { const out = []; for (let i = 0; i < this.nr; i++) { const row = []; for (let j = 0; j < this.nc; j++) { const v = (this.sh.data[this.r - 1 + i] || [])[this.c - 1 + j]; row.push(v === undefined ? '' : v); } out.push(row); } return out; }
  setValues(v) { v.forEach((row, i) => row.forEach((val, j) => this.sh.set(this.r + i, this.c + j, val))); return this; }
  setValue(v) { this.sh.set(this.r, this.c, v); return this; }
  clearContent() { for (let i = 0; i < this.nr; i++) for (let j = 0; j < this.nc; j++) this.sh.set(this.r + i, this.c + j, ''); return this; }
  setNumberFormat() { return this; } setFontWeight() { return this; } setBackground() { return this; } setDataValidation() { return this; } }
class Sheet { constructor(ss, name) { this.ss = ss; this.name = name; this.data = []; }
  set(r, c, v) { while (this.data.length < r) this.data.push([]); const row = this.data[r - 1]; while (row.length < c) row.push(''); row[c - 1] = v; }
  getLastRow() { return this.data.length; } setName(n) { this.name = n; } setFrozenRows() {} getParent() { return this.ss; }
  getRange(r, c, nr, nc) { return new Range(this, r, c, nr, nc); } appendRow(row) { this.data.push(row.slice()); } }
const spreadsheets = {};
class Spreadsheet { constructor(name) { this.id = 's' + (++idc); this.name = name; this.sheets = [new Sheet(this, 'Sheet1')]; spreadsheets[this.id] = this; files[this.id] = { moveTo() {} }; }
  getId() { return this.id; } getSpreadsheetTimeZone() { return 'Asia/Jakarta'; } getUrl() { return 'https://docs.example/' + this.id; } getSheets() { return this.sheets; }
  getSheetByName(n) { return this.sheets.find(s => s.name === n) || null; } insertSheet(n) { const s = new Sheet(this, n); this.sheets.push(s); return s; } }
const SpreadsheetApp = { create: n => new Spreadsheet(n), openById: id => spreadsheets[id], newDataValidation: () => noop() };

const propStore = {};
const PropertiesService = { getScriptProperties: () => ({ getProperty: k => (k in propStore ? propStore[k] : null), setProperty: (k, v) => { propStore[k] = String(v); } }) };
const triggers = [];
const ScriptApp = { getProjectTriggers: () => triggers.slice(), deleteTrigger: t => { triggers.splice(triggers.indexOf(t), 1); },
  newTrigger: h => { const t = { h, getHandlerFunction: () => h }; const b = { timeBased: () => b, everyMinutes: () => b, create: () => { triggers.push(t); return t; } }; return b; } };
const emails = [];
const Utilities = { base64Encode: b => Buffer.from(b).toString('base64'), getUuid: () => cp.execSync('cat /proc/sys/kernel/random/uuid', { encoding: 'utf8' }).trim(), sleep: () => {},
  computeDigest: (alg, bytes) => Array.from(require('crypto').createHash('sha256').update(Buffer.from(bytes)).digest()).map(b => (b > 127 ? b - 256 : b)),
  DigestAlgorithm: { SHA_256: 'SHA_256' }, formatDate: (d, tz, f) => new Intl.DateTimeFormat('en-CA', { timeZone: tz, year: 'numeric', month: '2-digit', day: '2-digit' }).format(d) };
const LockService = { getScriptLock: () => ({ tryLock: () => true, releaseLock: () => {} }) };
const MailApp = { sendEmail: (to, subj, body) => emails.push({ to, subj, body }) };
let netDown = false;
const UrlFetchApp = { fetch(url, o) {
  if (netDown) throw new Error('Exception: Address unavailable: ' + url);
  o = o || {}; const out = path.join(tmp, 'out-' + (++idc)); const args = ['-sS', '-m', '120', '-X', (o.method || 'get').toUpperCase(), '-o', out, '-w', '%{http_code}'];
  Object.entries(o.headers || {}).forEach(([k, v]) => args.push('-H', k + ': ' + v));
  if (o.contentType) args.push('-H', 'Content-Type: ' + o.contentType);
  const p = o.payload;
  if (typeof p === 'string') { const f = out + '.in'; fs.writeFileSync(f, p); args.push('--data-binary', '@' + f); }
  else if (p) Object.entries(p).forEach(([k, v]) => { if (v instanceof Blob) { const f = out + '.' + k; fs.writeFileSync(f, v.bytes); args.push('-F', k + '=@' + f + ';filename=' + v.name + ';type=' + v.ct); } else args.push('--form-string', k + '=' + v); });
  args.push(url);
  const r = cp.spawnSync('curl', args, { encoding: 'utf8' });
  const code = Number(r.stdout) || 0;
  if (code === 0) throw new Error('Exception: could not reach ' + url);
  const text = fs.existsSync(out) ? fs.readFileSync(out, 'utf8') : '';
  return { getResponseCode: () => code, getContentText: () => text };
} };
const sandbox = { DriveApp, SpreadsheetApp, PropertiesService, ScriptApp, Utilities, LockService, MailApp, UrlFetchApp, Logger: { log: () => {} }, MimeType: { PDF: 'application/pdf' }, console };
vm.createContext(sandbox);
vm.runInContext(fs.readFileSync(path.join(__dirname, '..', 'Code.gs'), 'utf8'), sandbox);
const run = f => vm.runInContext(f + '()', sandbox);

/* ---------- test PDFs: the same real PDF plus a marker the fake Gemini reads ---------- */
const basePdfBytes = fs.readFileSync(basePdf);
const RUN = Date.now(); // every run uses new file contents, so the website does not see them as duplicates of an earlier run
const makePdf = (doc, extra) => Buffer.concat([basePdfBytes, Buffer.from('\n%% DOC:' + doc + (extra || '') + ' RUN:' + RUN + '\n')]);
const rows = () => { const sh = spreadsheets[propStore.SHEET_ID].getSheetByName('Drafts'); return sh.data.slice(1).map(r => { const o = {}; vm.runInContext('COLS', sandbox).forEach((n, i) => o[n] = r[i]); return o; }); };
const rowOf = file => rows().find(r => r.File === file);
const setCell = (file, col, val) => { const sh = spreadsheets[propStore.SHEET_ID].getSheetByName('Drafts'); const i = sh.data.findIndex(r => r[1] === file); sh.set(i + 1, vm.runInContext('C', sandbox)[col] + 1, val); };

/* ---------- the tests ---------- */
Object.assign(propStore, { GEMINI_API_KEY: 'test-key', GEMINI_BASE: 'http://127.0.0.1:8097/v1beta', WP_BASE_URL: baseUrl, WP_USER: 'drafter', WP_APP_PASSWORD: drafterPw, NOTIFY_EMAIL: 'me@example.org' });

console.log('\n1. setup');
run('setup');
ok(propStore.INBOX_ID && propStore.PROCESSED_ID && propStore.ERRORS_ID && propStore.SHEET_ID, 'folders and sheet were created');
const catRows = spreadsheets[propStore.SHEET_ID].getSheetByName('Categories').data;
ok(catRows.length > 5 && catRows.some(r => r[0] === 41), 'the website\'s categories were loaded (' + (catRows.length - 1) + ')');
ok(triggers.length === 2, 'two timers were installed');
const logText = JSON.stringify(spreadsheets[propStore.SHEET_ID].getSheetByName('Log').data);
ok(/Website accepts the account/.test(logText), 'the website accepted the pipeline account');

console.log('\n2. PDFs arrive in the Inbox');
const inbox = folders[propStore.INBOX_ID];
const pdfs = { '27th-summit.pdf': makePdf('summit27'), 'amaf.pdf': makePdf('fenced'), 'unreadable.pdf': makePdf('garbage'), 'chairs-29th.pdf': makePdf('flaky'), 'month-only.pdf': makePdf('baddate'), 'copy-of-27th.pdf': makePdf('summit27') };
Object.entries(pdfs).forEach(([n, b]) => new File(n, b, inbox));
CONFIGMAX: vm.runInContext('CONFIG.maxPerRun = 10', sandbox);
run('processInbox');
const r27 = rowOf('27th-summit.pdf');
ok(r27 && r27.Status === 'review' && r27['Category ID'] === 41 && r27.Date === '2024-10-10' && r27.City === 'Vientiane', 'a normal statement becomes a "review" row with category, date and city');
ok(r27 && /in Vientiane, Lao PDR/.test(r27.Evidence), 'the evidence quotes are in the row');
ok(r27 && r27.Category === 'Statements > Summit Level Statements' || (r27 && /Level Statements/.test(r27.Category)), 'the category path is filled in (' + (r27 && r27.Category) + ')');
const rf = rowOf('amaf.pdf');
ok(rf && rf.Status === 'review' && rf['Category ID'] === '' && /not in the list/.test(rf['Needs review']), 'an id that is not in the list is dropped and flagged (JSON inside a code fence was read)');
const rg = rowOf('unreadable.pdf');
ok(rg && rg.Status === 'error' && /usable JSON/.test(rg.Message), 'an answer without JSON becomes an "error" row');
const rk = rowOf('chairs-29th.pdf');
ok(rk && rk.Status === 'review' && rk['Category ID'] === 41, 'a rate-limit answer (429) was retried and then worked');
const rb = rowOf('month-only.pdf');
ok(rb && rb.Date === '' && /not a full day/.test(rb['Needs review']), 'a month-only date is blanked and flagged');
const rd = rowOf('copy-of-27th.pdf');
ok(rd && rd.Status === 'duplicate', 'the same file twice is marked "duplicate"');
ok(folders[propStore.PROCESSED_ID].files.length === 4 && folders[propStore.ERRORS_ID].files.length === 2 && inbox.files.length === 0, 'files were moved: 4 processed, 2 in Errors, Inbox empty');
ok(emails.some(e => /ready to check/.test(e.body)), 'one "ready to check" email was sent');

console.log('\n3. nothing is created before a person approves');
const before = Number(wp('post', 'list', '--post_status=any', '--format=count'));
run('createDrafts');
ok(Number(wp('post', 'list', '--post_status=any', '--format=count')) === before, 'no website post was created from "review" rows');

console.log('\n4. a person checks the rows and approves');
setCell('27th-summit.pdf', 'Title', 'ASEAN Plus Three Leaders’ Statement on Strengthening the Connectivity of Regional Supply Chains (checked)');
setCell('27th-summit.pdf', 'Status', 'approved');
setCell('chairs-29th.pdf', 'Status', 'approved');
setCell('amaf.pdf', 'Status', 'approved');          // no category: must be refused
setCell('month-only.pdf', 'Date', '2025-05-05'); setCell('month-only.pdf', 'Status', 'approved');
run('createDrafts');
const c27 = rowOf('27th-summit.pdf');
ok(c27.Status === 'created' && c27['Post ID'] > 0 && /post.php/.test(c27['Edit link']), 'approved row -> created, with post id and edit link');
const id27 = c27['Post ID'];
ok(wp('post', 'get', String(id27), '--field=post_status') === 'draft', 'the website post is a DRAFT');
ok(/\(checked\)$/.test(wp('post', 'get', String(id27), '--field=post_title')), 'the draft has the title the person edited, not the model\'s first answer');
ok(wp('post', 'get', String(id27), '--field=post_date') === '2024-10-10 12:00:00', 'the post date is the meeting date');
ok(wp('post', 'term', 'list', String(id27), 'category', '--field=term_id') === '41', 'the category is set');
ok(/Vientiane/.test(wp('post', 'term', 'list', String(id27), 'mec_location', '--field=name')), 'the place is set');
ok(wp('post', 'list', '--post_type=attachment', '--post_parent=' + id27, '--format=count') === '1', 'the PDF is attached');
ok(/Draft pipeline notes|evidence/.test(wp('post', 'meta', 'get', String(id27), '_apt_dg_notes')), 'the evidence is stored with the draft');
const ck = rowOf('chairs-29th.pdf');
ok(ck.Status === 'created', 'a second approved row was created too');
const ra = rowOf('amaf.pdf');
ok(ra.Status === 'error' && /Pick a category/.test(ra.Message), 'an approved row with no category is refused with a clear message');
const rbb = rowOf('month-only.pdf');
ok(rbb.Status === 'created' && wp('post', 'get', String(rbb['Post ID']), '--field=post_date') === '2025-05-05 12:00:00', 'a date a person typed in the sheet is used');
ok(emails.some(e => /draft\(s\) were created/.test(e.body)), 'a "drafts created" email was sent');

console.log('\n5. running it again changes nothing');
const countNow = Number(wp('post', 'list', '--post_status=any', '--format=count'));
run('createDrafts'); run('processInbox');
ok(Number(wp('post', 'list', '--post_status=any', '--format=count')) === countNow, 'no extra posts');

console.log('\n6. the same PDF returns later');
new File('27th-again.pdf', pdfs['27th-summit.pdf'], inbox); run('processInbox');
ok(rowOf('27th-again.pdf').Status === 'duplicate', 'caught by the file fingerprint in the sheet');
// and a PDF the website already has but the sheet does not know about (the sheet was lost):
const lost = new File('known-to-website.pdf', pdfs['27th-summit.pdf'], inbox); void lost;

console.log('\n7. failures on the website side');
const s2 = rowOf('amaf.pdf'); void s2;
setCell('amaf.pdf', 'Category ID', 41); setCell('amaf.pdf', 'Status', 'approved');
propStore.WP_APP_PASSWORD = 'wrong-password';
run('createDrafts');
ok(rowOf('amaf.pdf').Status === 'error' && /HTTP 401/.test(rowOf('amaf.pdf').Message), 'a wrong password gives a clear "error" (HTTP 401), not a retry loop');
propStore.WP_APP_PASSWORD = drafterPw;
setCell('amaf.pdf', 'Status', 'approved'); setCell('amaf.pdf', 'Message', '');
netDown = true;
for (let i = 0; i < 4; i++) run('createDrafts');
ok(rowOf('amaf.pdf').Status === 'error' && /Gave up after 3/.test(rowOf('amaf.pdf').Message), 'a website that cannot be reached is tried 3 times, then marked "error"');
netDown = false;
setCell('amaf.pdf', 'Status', 'approved'); setCell('amaf.pdf', 'Message', '');
run('createDrafts');
ok(rowOf('amaf.pdf').Status === 'created', 'after the site is back, setting the row to "approved" again works');

console.log('\n7b. Sheets turned a typed date into a real date cell (midnight in Jakarta, which is the day before in UTC)');
new File('typed-date.pdf', makePdf('flaky', ' typed'), inbox); run('processInbox');
setCell('typed-date.pdf', 'Date', new Date('2025-05-06T00:00:00+07:00')); setCell('typed-date.pdf', 'Category ID', 41); setCell('typed-date.pdf', 'Status', 'approved');
run('createDrafts');
const rtd = rowOf('typed-date.pdf');
ok(rtd.Status === 'created' && wp('post', 'get', String(rtd['Post ID']), '--field=post_date') === '2025-05-06 12:00:00', 'the day does not shift (2025-05-06, not 2025-05-05)');

console.log('\n8. rows a person rejects or leaves alone');
setCell('month-only.pdf', 'Status', 'rejected');
const n2 = Number(wp('post', 'list', '--post_status=any', '--format=count')); run('createDrafts');
ok(Number(wp('post', 'list', '--post_status=any', '--format=count')) === n2, '"rejected" rows are never sent');

console.log('\nRESULT: ' + pass + ' passed, ' + fail + ' failed');
process.exit(fail ? 1 : 0);
