// Runs Code.gs against imitations of Google's services and the REAL ASEANstats API.
// Usage: node run-tests.js   (needs network access to api.aseanstats.org with a valid token injected)
const vm = require('vm'), fs = require('fs'), cp = require('child_process'), os = require('os'), path = require('path');
const tmp = fs.mkdtempSync(path.join(os.tmpdir(), 'aptds-'));
let pass = 0, fail = 0;
const ok = (c, l) => { if (c) { pass++; console.log('  PASS  ' + l); } else { fail++; console.log('  FAIL  ' + l); } };

class Range { constructor(sh, r, c, nr, nc) { Object.assign(this, { sh, r, c, nr: nr || 1, nc: nc || 1 }); }
  getValues() { const out = []; for (let i = 0; i < this.nr; i++) { const row = []; for (let j = 0; j < this.nc; j++) { const v = (this.sh.data[this.r - 1 + i] || [])[this.c - 1 + j]; row.push(v === undefined ? '' : v); } out.push(row); } return out; }
  setValues(v) { v.forEach((row, i) => row.forEach((val, j) => this.sh.set(this.r + i, this.c + j, val))); return this; }
  setValue(v) { this.sh.set(this.r, this.c, v); return this; }
  setBackground(bg) { for (let i = 0; i < this.nr; i++) for (let j = 0; j < this.nc; j++) this.sh.bg[(this.r + i) + ',' + (this.c + j)] = bg; return this; }
  setFontWeight() { return this; } }
class Sheet { constructor(ss, name) { this.ss = ss; this.name = name; this.data = []; this.bg = {}; }
  set(r, c, v) { while (this.data.length < r) this.data.push([]); const row = this.data[r - 1]; while (row.length < c) row.push(''); row[c - 1] = v; }
  getLastRow() { return this.data.filter(r => r.some(x => x !== '')).length ? this.data.length : 0; } setName(n) { this.name = n; }
  clearContents() { this.data = []; return this; }
  getRange(r, c, nr, nc) { return new Range(this, r, c, nr, nc); } appendRow(row) { this.data.push(row.slice()); } }
class Spreadsheet { constructor(name) { this.id = 's1'; this.name = name; this.sheets = [new Sheet(this, 'Sheet1')]; }
  getId() { return this.id; } getSpreadsheetTimeZone() { return 'Asia/Jakarta'; } getUrl() { return 'https://docs.example/' + this.id; } getSheets() { return this.sheets; }
  getSheetByName(n) { return this.sheets.find(s => s.name === n) || null; } insertSheet(n) { const s = new Sheet(this, n); this.sheets.push(s); return s; }
  deleteSheet(s) { this.sheets = this.sheets.filter(x => x !== s); } }
let theSs = null;
const SpreadsheetApp = { create: n => (theSs = new Spreadsheet(n)), openById: () => theSs };
const store = { ASEANSTATS_TOKEN: 'proxy-injected', NOTIFY_EMAIL: 'me@example.org' };
const PropertiesService = { getScriptProperties: () => ({ getProperty: k => (k in store ? store[k] : null), setProperty: (k, v) => { store[k] = String(v); } }) };
const triggers = [];
const ScriptApp = { getProjectTriggers: () => triggers.slice(), deleteTrigger: t => triggers.splice(triggers.indexOf(t), 1),
  newTrigger: h => { const t = { h, getHandlerFunction: () => h }; const b = { timeBased: () => b, everyDays: () => b, atHour: () => b, create: () => { triggers.push(t); return t; } }; return b; } };
const emails = [];
const Utilities = { sleep: () => {}, formatDate: (d, tz) => new Intl.DateTimeFormat('en-CA', { timeZone: tz, year: 'numeric', month: '2-digit', day: '2-digit' }).format(d) };
const LockService = { getScriptLock: () => ({ tryLock: () => true, releaseLock: () => {} }) };
const MailApp = { sendEmail: (to, subj, body) => emails.push({ to, subj, body }) };
let mode = 'live', calls = 0;
// Responses are recorded on the first run (paced, well under the API's 100 requests a minute) and replayed afterwards.
const CACHE = path.join(__dirname, 'fixtures.json');
const cache = fs.existsSync(CACHE) ? JSON.parse(fs.readFileSync(CACHE, 'utf8')) : {};
let lastLive = 0;
const UrlFetchApp = { fetch(url, o) {
  calls++;
  if (mode === 'down') throw new Error('Exception: Address unavailable: ' + url);
  o = o || {}; const out = path.join(tmp, 'o' + calls); const args = ['-sS', '-m', '120', '-X', (o.method || 'get').toUpperCase(), '-o', out, '-w', '%{http_code}'];
  Object.entries(o.headers || {}).forEach(([k, v]) => args.push('-H', k + ': ' + v));
  if (o.contentType) args.push('-H', 'Content-Type: ' + o.contentType);
  if (typeof o.payload === 'string') { const f = out + '.in'; fs.writeFileSync(f, o.payload); args.push('--data-binary', '@' + f); }
  args.push(url);
  const key = (o.method || 'get') + ' ' + url + ' ' + (o.payload || '');
  let code, text;
  if (cache[key]) { code = cache[key][0]; text = cache[key][1]; }
  else {
    const wait = 1000 - (Date.now() - lastLive); if (wait > 0) cp.spawnSync('sleep', [String(wait / 1000)]);
    const r = cp.spawnSync('curl', args, { encoding: 'utf8' }); lastLive = Date.now(); code = Number(r.stdout) || 0;
    if (!code) throw new Error('Exception: could not reach ' + url);
    text = fs.existsSync(out) ? fs.readFileSync(out, 'utf8') : '';
    if (code === 200) { cache[key] = [code, text]; fs.writeFileSync(CACHE, JSON.stringify(cache)); }
  }
  return { getResponseCode: () => mode === 'badtoken' ? 401 : code, getContentText: () => text };
} };
const sandbox = { SpreadsheetApp, PropertiesService, ScriptApp, Utilities, LockService, MailApp, UrlFetchApp, Logger: { log: () => {} }, console };
vm.createContext(sandbox);
vm.runInContext(fs.readFileSync(path.join(__dirname, '..', 'Code.gs'), 'utf8'), sandbox);
const run = f => vm.runInContext(f, sandbox);
const sh = n => theSs.getSheetByName(n);
const col = (s, c) => s.data.slice(2).map(r => r[c]);

(async () => {
  console.log('setup without token');
  const saved = store.ASEANSTATS_TOKEN; delete store.ASEANSTATS_TOKEN;
  let err = ''; try { run('setup()'); } catch (e) { err = e.message; }
  ok(/ASEANSTATS_TOKEN/.test(err), 'setup refuses without the token');
  store.ASEANSTATS_TOKEN = saved;

  console.log('first setup against the live API');
  run('setup()');
  ok(!!store.SHEET_ID, 'spreadsheet created');
  ok(triggers.length === 1 && triggers[0].h === 'syncIfChanged', 'one daily trigger');
  const names = theSs.sheets.map(s => s.name);
  ok(['Country profile', 'Trade in goods', 'FDI from partners', 'Visitors from partners', 'Read me', 'Log'].every(n => names.includes(n)), 'all tabs exist: ' + names.join(', '));
  ok(!names.includes('Sheet1'), 'default empty tab removed');

  const prof = sh('Country profile');
  const amsRows = prof.data.slice(2, 13);
  ok(amsRows.map(r => r[1]).join() === 'BN,KH,ID,LA,MY,MM,PH,SG,TH,VN,TL', '11 ASEAN members in order, Timor-Leste last');
  ok(amsRows.every(r => r[3] !== '' && r[4] !== ''), 'every member has year and area');
  const id = amsRows[2];
  ok(id[0] === 'Indonesia' && id[5] > 200000 && id[5] < 400000, 'Indonesia population plausible (' + id[5] + ' thousand)');
  ok(prof.data.slice(13, 16).map(r => r[1]).join() === 'CN,JP,KR', 'China, Japan, Korea rows present');
  ok(prof.data.slice(13, 16).every(r => r.slice(3, 21).every(x => x === '' || x === undefined)), 'their value cells are empty');
  ok(prof.bg['14,4'] === '#fff2cc' && prof.bg['16,21'] === '#fff2cc', 'their cells are yellow');
  ok(prof.data[16][4] === '=SUM(E3:E16)' && prof.data[17][4] === '=COUNT(E3:E16)', 'total and count formulas');
  ok(prof.data[16][6] === '' , 'no total for a growth rate');
  ok(/ASEAN/.test(prof.data[18][0]) && prof.data[18][5] > 600000, 'ASEAN published row (pop ' + prof.data[18][5] + ')');

  const tr = sh('Trade in goods');
  ok(tr.data.length > 15, 'trade rows: ' + (tr.data.length - 2));
  const asCn = tr.data.filter(r => r[0] === 'ASEAN' && r[1] === 'China' && r[2] === 2023)[0];
  ok(asCn && Math.abs(asCn[3] - 287677.87) < 5 && Math.abs(asCn[4] - 410651.63) < 5, 'ASEAN-China 2023 matches the earlier raw call: ' + JSON.stringify(asCn));
  ok(asCn && Math.abs(asCn[5] - (asCn[3] + asCn[4])) < 0.02 && Math.abs(asCn[6] - (asCn[3] - asCn[4])) < 0.02, 'total and balance are right');
  ok(new Set(tr.data.slice(2).map(r => r[0])).size === 1, 'default: ASEAN total only');
  ok(new Set(tr.data.slice(2).map(r => r[1])).size === 3, 'partners: CN, JP, KR');

  const fdi = sh('FDI from partners');
  ok(fdi.data.length > 40, 'FDI rows: ' + (fdi.data.length - 2));
  const j = fdi.data.filter(r => r[0] === 'ASEAN (total)' && r[1] === 'Japan' && r[2] === 2023)[0];
  ok(j && Math.abs(j[3] - 10221.0311) < 0.01, 'Japan to ASEAN 2023 = 10221.03 (matches earlier call): ' + JSON.stringify(j));
  const hosts = new Set(fdi.data.slice(2).map(r => r[0]));
  ok(hosts.has('Singapore') && hosts.has('Indonesia') && hosts.has('Viet Nam') && hosts.has('Lao PDR') && hosts.has('Timor-Leste') && !hosts.has('Timor Leste'), 'member hosts named consistently, Timor-Leste included: ' + [...hosts].join(', '));

  const vis = sh('Visitors from partners');
  const v = vis.data.filter(r => r[0] === 'Cambodia' && r[1] === 'China' && r[2] === 2024)[0];
  ok(v && v[3] === 848952, 'China to Cambodia 2024 = 848952 (matches earlier call)');
  ok(new Set(vis.data.slice(2).map(r => r[1])).size === 3, 'origins: CN, JP, KR');

  console.log('hand-typed values survive a sync');
  prof.set(14, 5, 1411750); prof.set(14, 21, 'National Bureau of Statistics');
  const before = JSON.stringify(prof.data.slice(13, 16));
  mode = 'live'; delete store.LAST_STAMP; run('syncAll()');
  const after = JSON.stringify(sh('Country profile').data.slice(13, 16));
  ok(before === after && sh('Country profile').data[13][4] === 1411750, 'China row untouched after a second sync');
  ok(store.LAST_STAMP && store.LAST_STAMP.length > 20, 'dataset stamp stored');

  console.log('daily check');
  const c0 = calls; run('syncIfChanged()');
  ok(calls - c0 <= 3, 'nothing changed: only the cheap stamp check ran (' + (calls - c0) + ' calls)');

  console.log('failures');
  mode = 'down'; delete store.LAST_STAMP; const rowsBefore = sh('Trade in goods').data.length;
  run('syncAll()');
  ok(emails.length === 1 && /problem/.test(emails[0].subj), 'an email is sent when everything fails: ' + (emails[0] && emails[0].subj));
  ok(sh('Trade in goods').data.length === rowsBefore, 'old data stays when the API is down');
  ok(!store.LAST_STAMP, 'no stamp saved after failure, so it retries tomorrow');
  mode = 'badtoken'; emails.length = 0; run('syncAll()');
  ok(emails.length === 1 && /token was refused/.test(emails[0].body), 'a refused token is reported clearly');
  mode = 'live';
  run('stopSync()'); ok(triggers.length === 0, 'stopSync removes the trigger');

  if (process.env.DUMP_DIR) { // writes each tab as a CSV, in the shape of Google's "publish to web" files
    const csv = v => { v = String(v); return /[",\n]/.test(v) ? '"' + v.replace(/"/g, '""') + '"' : v; };
    fs.mkdirSync(process.env.DUMP_DIR, { recursive: true });
    theSs.sheets.forEach(s => fs.writeFileSync(path.join(process.env.DUMP_DIR, s.name.toLowerCase().replace(/[^a-z]+/g, '-') + '.csv'), s.data.map(r => r.map(csv).join(',')).join('\n') + '\n'));
  }
  console.log('\n' + pass + ' passed, ' + fail + ' failed');
  process.exit(fail ? 1 : 0);
})();
