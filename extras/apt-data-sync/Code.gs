/**
 * APT data sync (Google Apps Script)
 *
 * Pulls statistics from the ASEANstats API into one Google Sheet, laid out for the
 * ASEAN Plus Three (11 ASEAN members + China, Japan, Korea). The API has no "ASEAN+3"
 * group, so the 14 countries are listed here.
 *
 * What the API can and cannot give (checked against the live API):
 *   - ASEAN member states: the headline indicators (population, GDP, trade, FDI, visitors ...).
 *   - China, Japan, Korea: only as ASEAN's partners, i.e. trade with ASEAN, investment into
 *     ASEAN and visitors to ASEAN. Their own national figures are NOT in the API, so those
 *     cells in "Country profile" are yellow and are filled in by hand. The script never
 *     overwrites them.
 *
 * The script only reads from ASEANstats and only writes to its own spreadsheet.
 * Setup: see README.md. Run "setup" once.
 */

var CONFIG = {
  apiBase: 'https://api.aseanstats.org/api/v1',
  perMemberTrade: false,   // true adds each member's goods trade with CN/JP/KR (30 more calls). ASEAN total is always loaded
  yearsBack: 6,            // how many years of flows to keep (latest year back)
  pauseMs: 900,            // pause between API calls. The API allows 100 requests a minute; a sync uses about 15 (45 with perMemberTrade)
  maxAttempts: 3,          // tries for one API call
  runHour: 3               // the daily check runs around this hour (spreadsheet time zone)
};

// The 14 APT countries (11 ASEAN members + China, Japan, Korea). Code = ASEANstats / ISO code. apiName = how the basic indicators name it.
var AMS = [
  { code: 'BN', name: 'Brunei Darussalam' }, { code: 'KH', name: 'Cambodia' },
  { code: 'ID', name: 'Indonesia' }, { code: 'LA', name: 'Lao PDR' },
  { code: 'MY', name: 'Malaysia' }, { code: 'MM', name: 'Myanmar' },
  { code: 'PH', name: 'Philippines' }, { code: 'SG', name: 'Singapore' },
  { code: 'TH', name: 'Thailand' }, { code: 'VN', name: 'Viet Nam' },
  { code: 'TL', name: 'Timor-Leste' }   // the 11th member; the APT home page counts 11 ASEAN Member States
];
var PLUS3 = [
  { code: 'CN', name: 'China' }, { code: 'JP', name: 'Japan' }, { code: 'KR', name: 'Republic of Korea' }
];

// Indicators of the headline table: [API field, column title, can be added up across countries]
var INDICATORS = [
  ['total_area_sqkm', 'Total area (sq km)', true],
  ['population_thousand', 'Population (thousand)', true],
  ['population_growth_rate_pct', 'Population growth (%)', false],
  ['population_density_per_sqkm', 'Population density (per sq km)', false],
  ['unemployment_rate_pct', 'Unemployment rate (%)', false],
  ['inflation_rate_avg_pct', 'Inflation, average (%)', false],
  ['gdp_current_prices_usd_billion', 'GDP, current prices (USD billion)', true],
  ['gdp_annual_growth_rate_pct', 'GDP growth (%)', false],
  ['gdp_per_capita_usd', 'GDP per capita (USD)', false],
  ['exports_goods_usd_million', 'Exports of goods (USD million)', true],
  ['imports_goods_usd_million', 'Imports of goods (USD million)', true],
  ['trade_goods_balance_usd_million', 'Goods trade balance (USD million)', true],
  ['exports_services_usd_million', 'Exports of services (USD million)', true],
  ['imports_services_usd_million', 'Imports of services (USD million)', true],
  ['trade_services_balance_usd_million', 'Services trade balance (USD million)', true],
  ['fdi_inward_flows_usd_million', 'Inward FDI flows (USD million)', true],
  ['visitor_arrivals_million', 'Visitor arrivals (million)', true]
];

var TAB = {
  profile: 'Country profile', trade: 'Trade in goods', fdi: 'FDI from partners',
  visitors: 'Visitors from partners', readme: 'Read me', log: 'Log'
};

// Fixed layout of "Country profile" so the hand-typed rows never move.
var P = { header: 2, firstAms: 3 };
P.firstPlus3 = P.firstAms + AMS.length;            // first row after the members
P.total = P.firstPlus3 + PLUS3.length;             // row 16
P.counted = P.total + 1;                           // row 17
P.asean = P.total + 2;                             // row 18
P.lastCountry = P.total - 1;                       // row 15
P.cols = 4 + INDICATORS.length + 1;                // Country, Code, Group, Year, indicators..., Source

/* ---------------------------------------------------------------- setup */

/** Run once. Creates the spreadsheet, checks the token, does the first sync, starts the daily timer. */
function setup() {
  if (!prop_('ASEANSTATS_TOKEN')) {
    throw new Error('Add the script property ASEANSTATS_TOKEN first (Project Settings, Script properties).');
  }
  var props = PropertiesService.getScriptProperties();
  if (!props.getProperty('SHEET_ID')) {
    var ss = SpreadsheetApp.create('APT data (ASEANstats)');
    props.setProperty('SHEET_ID', ss.getId());
    ss.getSheets()[0].setName(TAB.profile);
  }
  var ping = api_('/ping');
  if (!ping || ping.status !== 'ok') throw new Error('The ASEANstats API did not answer "ok" to /ping.');
  prepareSheets_();
  installTrigger();
  syncAll();
  Logger.log('Spreadsheet: ' + SpreadsheetApp.openById(prop_('SHEET_ID')).getUrl());
}

/** Starts the daily check (replaces any earlier one). */
function installTrigger() {
  ScriptApp.getProjectTriggers().forEach(function (t) {
    if (t.getHandlerFunction() === 'syncIfChanged') ScriptApp.deleteTrigger(t);
  });
  ScriptApp.newTrigger('syncIfChanged').timeBased().everyDays(1).atHour(CONFIG.runHour).create();
}

/** Stops the daily check. */
function stopSync() {
  ScriptApp.getProjectTriggers().forEach(function (t) {
    if (t.getHandlerFunction() === 'syncIfChanged') ScriptApp.deleteTrigger(t);
  });
}

/** Read-only check of the token and the connection. */
function testConnection() {
  var r = api_('/metadata/datasets');
  Logger.log(r.data.map(function (d) { return d.slug + ' (updated ' + d.data_last_updated + ')'; }).join('\n'));
}

/* ---------------------------------------------------------------- sync */

/** Daily timer: syncs only when ASEANstats says some dataset changed since the last sync. */
function syncIfChanged() {
  var stamp = datasetStamp_();
  if (stamp && stamp === prop_('LAST_STAMP')) { return; }
  syncAll();
}

/** Pulls everything now. */
function syncAll() {
  var lock = LockService.getScriptLock();
  if (!lock.tryLock(10000)) { return; }
  try {
    var ss = SpreadsheetApp.openById(prop_('SHEET_ID'));
    prepareSheets_();
    var stamp = datasetStamp_();
    var parts = [
      ['profile', syncProfile_], ['trade', syncTrade_], ['fdi', syncFdi_], ['visitors', syncVisitors_]
    ];
    var problems = [];
    ISSUES_ = [];
    var latest = null;
    parts.forEach(function (p) {
      try {
        var r = p[1](ss, latest);
        if (p[0] === 'profile') { latest = r; }
        log_('ok', TAB[p[0]]);
      } catch (e) {
        problems.push(TAB[p[0]] + ': ' + e.message);
        log_('error', TAB[p[0]] + ': ' + e.message);
      }
    });
    ISSUES_.forEach(function (m) { problems.push('skipped: ' + m); log_('error', 'skipped: ' + m); });
    if (problems.length) {
      notify_('APT data sync: ' + problems.length + ' problem(s)', problems.join('\n'));
    } else {
      PropertiesService.getScriptProperties().setProperty('LAST_STAMP', stamp || '');
    }
  } finally {
    lock.releaseLock();
  }
}

/** Headline table. Returns the latest data year. */
function syncProfile_(ss) {
  var sh = ss.getSheetByName(TAB.profile);
  var res = api_('/basic-indicators/ams');
  var rows = res.data || [];
  var byName = {};
  rows.forEach(function (r) { byName[r.country] = r; });
  var year = '';
  rows.forEach(function (r) { if (r.data_year) year = String(r.data_year); });

  var stamp = 'Source: ASEANstats API, basic indicators, ' + year + '. Synced ' + now_(ss) + '. ' +
    'Yellow cells are typed by hand and are never overwritten.';
  sh.getRange(1, 1).setValue(stamp);
  var head = ['Country', 'Code', 'Group', 'Year'].concat(INDICATORS.map(function (i) { return i[1]; }), ['Source']);
  sh.getRange(P.header, 1, 1, head.length).setValues([head]).setFontWeight('bold');

  // ASEAN members: written every run
  var amsRows = AMS.map(function (c) {
    var r = byName[c.name];
    return [c.name, c.code, 'ASEAN member'].concat([r ? r.data_year : ''],
      INDICATORS.map(function (i) { return r ? num_(r[i[0]]) : ''; }), [r ? 'ASEANstats' : 'missing in API']);
  });
  sh.getRange(P.firstAms, 1, amsRows.length, P.cols).setValues(amsRows);

  // China, Japan, Korea: only the label columns; the value cells belong to the person editing
  var labels = PLUS3.map(function (c) { return [c.name, c.code, 'Plus Three (type by hand)']; });
  sh.getRange(P.firstPlus3, 1, labels.length, 3).setValues(labels);
  sh.getRange(P.firstPlus3, 4, PLUS3.length, P.cols - 3).setBackground('#fff2cc');

  // totals: only for figures that can be added up, and a count so gaps are visible
  var sumRow = ['APT total (sum of the rows above)', '', 'calculated', ''];
  var cntRow = ['Countries counted in the total', '', 'calculated', ''];
  INDICATORS.forEach(function (ind, k) {
    var col = colLetter_(5 + k);
    sumRow.push(ind[2] ? '=SUM(' + col + P.firstAms + ':' + col + P.lastCountry + ')' : '');
    cntRow.push(ind[2] ? '=COUNT(' + col + P.firstAms + ':' + col + P.lastCountry + ')' : '');
  });
  sumRow.push('calculated'); cntRow.push('calculated');
  sh.getRange(P.total, 1, 1, P.cols).setValues([sumRow]).setFontWeight('bold');
  sh.getRange(P.counted, 1, 1, P.cols).setValues([cntRow]);

  var asean = byName['ASEAN'];
  var aseanRow = ['ASEAN as published (for comparison)', '00', 'ASEANstats aggregate', asean ? asean.data_year : ''].concat(
    INDICATORS.map(function (i) { return asean ? num_(asean[i[0]]) : ''; }), ['ASEANstats']);
  sh.getRange(P.asean, 1, 1, P.cols).setValues([aseanRow]);
  return year ? Number(year) : null;
}

/** ASEAN and each member's goods trade with China, Japan and Korea (totals, all products). */
function syncTrade_(ss, latest) {
  var issuesBefore = ISSUES_.length;
  var sh = ss.getSheetByName(TAB.trade);
  var years = yearList_(latest);
  var reporters = [{ code: '00', name: 'ASEAN' }].concat(CONFIG.perMemberTrade ? AMS : []);
  var out = [];
  reporters.forEach(function (rep) {
    PLUS3.forEach(function (pt) {
      var res = tryApi_(rep.name + ' / ' + pt.name, '/trade/goods', 'POST', {
        reporter: rep.code, partner: pt.code, years: years, frequency: 'A', period: ['Annual'],
        commodity: 'HS2', commodityCode: ['00']
      });
      (res.data || []).forEach(function (r) {
        out.push([rep.name, pt.name, r.year, String(r.flow).toLowerCase(), Math.round(Number(r.value) / 1e4) / 1e2]);
      });
    });
  });
  // one row per reporter, partner and year: exports, imports, total, balance (USD million)
  var merged = {};
  out.forEach(function (o) {
    var k = o[0] + '|' + o[1] + '|' + o[2];
    var m = merged[k] || (merged[k] = { rep: o[0], pt: o[1], year: o[2], x: '', m: '' });
    if (o[3] === 'export') m.x = o[4]; else if (o[3] === 'import') m.m = o[4];
  });
  var table = Object.keys(merged).map(function (k) {
    var m = merged[k];
    var both = m.x !== '' && m.m !== '';
    return [m.rep, m.pt, m.year, m.x, m.m, both ? round2_(m.x + m.m) : '', both ? round2_(m.x - m.m) : ''];
  }).sort(function (a, b) { return a[0] < b[0] ? -1 : a[0] > b[0] ? 1 : a[1] < b[1] ? -1 : a[1] > b[1] ? 1 : b[2] - a[2]; });
  writeTable_(sh, 'Source: ASEANstats API, merchandise trade (IMTS), all products, USD million. Synced ' + now_(ss) + '.',
    ['Reporter', 'Partner', 'Year', 'Exports to partner', 'Imports from partner', 'Total trade', 'Balance'], table, issuesBefore);
}

/** Investment into ASEAN and into each member from China, Japan and Korea. */
function syncFdi_(ss, latest) {
  var issuesBefore = ISSUES_.length;
  var sh = ss.getSheetByName(TAB.fdi);
  var years = yearList_(latest);
  var table = [];
  PLUS3.forEach(function (pt) {
    // each member as host
    var res = tryApi_('FDI hosts / ' + pt.name, '/fdi/query', 'GET', { indicator: 'FDI.BY.HOS.SRC.INW', source_country: pt.code, 'years[]': years });
    (res.data || []).forEach(function (r) {
      var host = amsName_(r.host_country_code);
      if (host) table.push([host, pt.name, r.year, num_(r.value), r.flag || '']);   // hosts that are not APT members are left out
    });
    // ASEAN as a whole
    var all = tryApi_('FDI ASEAN total / ' + pt.name, '/fdi/query', 'GET', { indicator: 'FDI.AMS.DES.INF.TOT', host_country: '00', source_country: pt.code, 'years[]': years });
    (all.data || []).forEach(function (r) {
      table.push(['ASEAN (total)', pt.name, r.year, num_(r.value), r.flag || '']);
    });
  });
  table.sort(function (a, b) { return a[0] < b[0] ? -1 : a[0] > b[0] ? 1 : a[1] < b[1] ? -1 : a[1] > b[1] ? 1 : b[2] - a[2]; });
  writeTable_(sh, 'Source: ASEANstats API, inward FDI flows by source country, USD million. Flag P = preliminary. Synced ' + now_(ss) + '.',
    ['Host', 'Source country', 'Year', 'Inward FDI flow (USD million)', 'Flag'], table, issuesBefore);
}

/** Visitors to each ASEAN member from China, Japan and Korea. */
function syncVisitors_(ss, latest) {
  var issuesBefore = ISSUES_.length;
  var sh = ss.getSheetByName(TAB.visitors);
  var years = yearList_(latest);
  var table = [];
  PLUS3.forEach(function (pt) {
    var res = tryApi_('Visitors / ' + pt.name, '/tourism/visitors', 'GET', { country_origin: pt.code, 'years[]': years });
    (res.data || []).forEach(function (r) {
      table.push([r.destination, pt.name, r.year, num_(r.arrivals)]);
    });
  });
  table.sort(function (a, b) { return a[0] < b[0] ? -1 : a[0] > b[0] ? 1 : a[1] < b[1] ? -1 : a[1] > b[1] ? 1 : b[2] - a[2]; });
  writeTable_(sh, 'Source: ASEANstats API, visitor arrivals by country of origin, persons. Synced ' + now_(ss) + '.',
    ['Destination', 'Origin', 'Year', 'Visitor arrivals'], table, issuesBefore);
}

/* ---------------------------------------------------------------- sheets */

function prepareSheets_() {
  var ss = SpreadsheetApp.openById(prop_('SHEET_ID'));
  [TAB.profile, TAB.trade, TAB.fdi, TAB.visitors, TAB.readme, TAB.log].forEach(function (n) {
    if (!ss.getSheetByName(n)) ss.insertSheet(n);
  });
  var ex = ss.getSheetByName('Sheet1');
  if (ex && ss.getSheets().length > 1 && ex.getLastRow() === 0) { try { ss.deleteSheet(ex); } catch (e) { /* fine */ } }
  var rd = ss.getSheetByName(TAB.readme);
  if (rd.getLastRow() === 0) {
    var lines = [
      ['APT data (ASEANstats)'],
      ['This spreadsheet is filled by the "APT data sync" script. It reads from the ASEANstats API and never writes to it.'],
      ['ASEAN Plus Three here means the 10 ASEAN member states plus China, Japan and Korea. The API has no such group, so it is defined in the script.'],
      [''],
      ['Country profile: ASEAN members come from the API. China, Japan and Korea are not in the API as countries, so their yellow cells are typed by hand and are never overwritten.'],
      ['Type values in the unit shown in the column heading: population in thousand, GDP in USD billion, goods trade and FDI in USD million, visitors in million. The website shows them converted.'],
      ['The APT total adds up only the filled rows. Check "Countries counted" before using a total: it is 14 only when every row is filled.'],
      ['Trade in goods, FDI from partners, Visitors from partners: these are ASEAN\'s flows with China, Japan and Korea, replaced on each sync.'],
      ['Timor-Leste is counted as the 11th ASEAN member, as on the APT home page. The ASEAN row at the bottom of Country profile is the figure ASEANstats publishes, which can differ slightly from the sum of the member rows.'],
      ['Preliminary figures are marked "P" in the FDI tab. Growth rates, density and per-capita figures cannot be added up, so they have no total.']
    ];
    rd.getRange(1, 1, lines.length, 1).setValues(lines);
  }
}

function writeTable_(sh, note, head, rows, issuesBefore) {
  var mine = ISSUES_.slice(issuesBefore || 0);
  if (!rows.length && mine.length) { throw new Error('nothing came back, old data kept. ' + mine.join('; ')); }
  if (mine.length) { note += ' NOT LOADED this time (will retry): ' + mine.map(function (m) { return m.split(' (')[0]; }).join(', ') + '.'; }
  sh.clearContents();
  sh.getRange(1, 1).setValue(note);
  sh.getRange(2, 1, 1, head.length).setValues([head]).setFontWeight('bold');
  if (rows.length) sh.getRange(3, 1, rows.length, head.length).setValues(rows);
}

/* ---------------------------------------------------------------- API */

function api_(path, method, params) {
  var token = prop_('ASEANSTATS_TOKEN');
  method = method || 'GET';
  var url = CONFIG.apiBase + path;
  var opt = { method: method.toLowerCase(), muteHttpExceptions: true, headers: { Authorization: 'Bearer ' + token, Accept: 'application/json' } };
  if (method === 'GET' && params) { url += '?' + query_(params); }
  if (method === 'POST') { opt.contentType = 'application/json'; opt.payload = JSON.stringify(params || {}); }
  var last = '';
  for (var attempt = 1; attempt <= CONFIG.maxAttempts; attempt++) {
    Utilities.sleep(CONFIG.pauseMs);
    var resp;
    try { resp = UrlFetchApp.fetch(url, opt); } catch (e) { last = e.message; Utilities.sleep(1500 * attempt); continue; }
    var code = resp.getResponseCode(), text = resp.getContentText();
    if (code === 200) {
      try { return JSON.parse(text); } catch (e2) { throw new Error('Not JSON from ' + path); }
    }
    if (code === 202) throw new Error(path + ' answered 202 (the request is too large and became an export job)');
    if (code === 401 || code === 403) throw new Error('The token was refused (' + code + '). Check ASEANSTATS_TOKEN.');
    if (code === 422) throw new Error(path + ' rejected the request: ' + text.slice(0, 300));
    last = code + ' ' + text.slice(0, 160);
    if (code === 429) { Utilities.sleep(65000); continue; }   // 100 requests per minute: wait for the next window
    if (code >= 500) { Utilities.sleep(3000 * attempt); continue; }
    break;
  }
  throw new Error(path + ' failed: ' + last);
}

function query_(params) {
  var parts = [];
  Object.keys(params).forEach(function (k) {
    var v = params[k];
    if (Array.isArray(v)) v.forEach(function (x) { parts.push(encodeURIComponent(k) + '=' + encodeURIComponent(x)); });
    else if (v !== null && v !== undefined && v !== '') parts.push(encodeURIComponent(k) + '=' + encodeURIComponent(v));
  });
  return parts.join('&');
}

/** Like api_ but a failure is remembered and skipped, so one bad combination does not lose the whole tab. */
function tryApi_(label, path, method, params) {
  try { return api_(path, method, params); }
  catch (e) {
    if (/token was refused/.test(e.message)) throw e;      // no point carrying on
    ISSUES_.push(label + ' (' + e.message.slice(0, 120) + ')');
    return { data: [] };
  }
}
var ISSUES_ = [];

/** A short text that changes whenever any dataset is updated at ASEANstats. */
function datasetStamp_() {
  try {
    return (api_('/metadata/datasets').data || []).map(function (d) { return d.slug + ':' + d.data_last_updated; }).join('|');
  } catch (e) { return ''; }
}

/* ---------------------------------------------------------------- helpers */

function prop_(k) { return PropertiesService.getScriptProperties().getProperty(k); }
function num_(v) { if (v === null || v === undefined || v === '') return ''; var n = Number(v); return isNaN(n) ? '' : Math.round(n * 10000) / 10000; }
function round2_(n) { return Math.round(n * 100) / 100; }
function yearList_(latest) {
  var end = latest || (new Date()).getFullYear() - 1, out = [];
  for (var y = end - CONFIG.yearsBack + 1; y <= end; y++) out.push(y);
  return out;
}
function amsName_(code) { for (var i = 0; i < AMS.length; i++) { if (AMS[i].code === code) return AMS[i].name; } return ''; }
function chunks_(arr, n) { var out = []; for (var i = 0; i < arr.length; i += n) out.push(arr.slice(i, i + n)); return out; }
function colLetter_(n) { var s = ''; while (n > 0) { var m = (n - 1) % 26; s = String.fromCharCode(65 + m) + s; n = Math.floor((n - 1) / 26); } return s; }
function now_(ss) { return Utilities.formatDate(new Date(), ss.getSpreadsheetTimeZone(), 'yyyy-MM-dd'); }
function log_(level, message) {
  try {
    var ss = SpreadsheetApp.openById(prop_('SHEET_ID')), sh = ss.getSheetByName(TAB.log) || ss.insertSheet(TAB.log);
    sh.appendRow([new Date().toISOString(), level, message]);
  } catch (e) { /* logging must never stop a sync */ }
}
function notify_(subject, body) {
  var to = prop_('NOTIFY_EMAIL');
  if (to) { try { MailApp.sendEmail(to, subject, body); } catch (e) { log_('error', 'mail: ' + e.message); } }
}
