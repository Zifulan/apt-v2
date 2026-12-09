/**
 * APT draft pipeline (Google Apps Script)
 *
 * A statement PDF dropped into a Google Drive folder becomes a DRAFT post on
 * the website, after a person has checked the details:
 *
 *   Drive "Inbox" folder ──> Gemini suggests the details ──> Google Sheet
 *        (you drop a PDF)      (title, date, place, category)   (you check, set "approved")
 *                                                                      │
 *        website: a DRAFT with the PDF attached  <── APT Draft Gateway plugin
 *
 * Nothing is ever published by this script. A person opens the draft on the
 * website, checks it, and presses Publish.
 *
 * Only PUBLIC documents may be used while the free Gemini tier is in use.
 * Setup: see README.md. Run "setup" once.
 */

var CONFIG = {
  maxPerRun: 5,                  // PDFs read per run (keeps a run well under the 6 minute limit)
  maxDraftsPerRun: 10,           // drafts created per run
  maxPdfBytes: 18 * 1024 * 1024, // Gemini takes about 20 MB per request
  maxAttempts: 3,                // tries for a draft before it is marked "error"
  defaultModel: 'gemini-4-hydrogen',
  geminiBase: 'https://generativelanguage.googleapis.com/v1beta',
  everyMinutes: 15
};

var SHEETS = { drafts: 'Drafts', categories: 'Categories', log: 'Log' };

// Columns of the "Drafts" sheet, in order. Edit the yellow ones before approving.
var COLS = ['Status', 'File', 'Title', 'Category ID', 'Category', 'Date', 'City', 'Country', 'Short name',
  'Meeting', 'Level', 'Pillar', 'Evidence', 'Needs review', 'Post ID', 'Edit link', 'Message',
  'Row ID', 'File ID', 'SHA256', 'Added'];
var C = {};
COLS.forEach(function (name, i) { C[name] = i; });

var STATUS = { review: 'review', approved: 'approved', rejected: 'rejected', created: 'created', duplicate: 'duplicate', error: 'error' };

/* ---------------------------------------------------------------- setup */

/** Run once. Creates the folders and the sheet, loads the categories, tests the website, starts the timers. */
function setup() {
  var missing = ['GEMINI_API_KEY', 'WP_BASE_URL', 'WP_USER', 'WP_APP_PASSWORD'].filter(function (k) { return !prop_(k); });
  if (missing.length) {
    throw new Error('Add these Script properties first (Project Settings, Script properties): ' + missing.join(', '));
  }
  var props = PropertiesService.getScriptProperties();
  if (!props.getProperty('INBOX_ID')) {
    var root = DriveApp.createFolder('APT drafts');
    props.setProperty('ROOT_ID', root.getId());
    props.setProperty('INBOX_ID', root.createFolder('Inbox').getId());
    props.setProperty('PROCESSED_ID', root.createFolder('Processed').getId());
    props.setProperty('ERRORS_ID', root.createFolder('Errors').getId());
  }
  if (!props.getProperty('SHEET_ID')) {
    var ss = SpreadsheetApp.create('APT draft pipeline');
    props.setProperty('SHEET_ID', ss.getId());
    var drafts = ss.getSheets()[0];
    drafts.setName(SHEETS.drafts);
    drafts.getRange(1, 1, 1, COLS.length).setValues([COLS]);
    ss.insertSheet(SHEETS.categories);
    ss.insertSheet(SHEETS.log);
    formatSheets_(ss);
    try { DriveApp.getFileById(ss.getId()).moveTo(DriveApp.getFolderById(props.getProperty('ROOT_ID'))); } catch (e) { /* stays in My Drive */ }
  }
  refreshCategories();
  testConnection();
  installTriggers();
  var url = sheet_(SHEETS.drafts).getParent().getUrl();
  log_('setup', 'Done. Drop PDFs in the Drive folder "APT drafts / Inbox". The sheet: ' + url);
  Logger.log('Sheet: ' + url);
}

/** Makes the header readable and the Status column a drop-down. */
function formatSheets_(ss) {
  try {
    var d = ss.getSheetByName(SHEETS.drafts);
    d.getRange(1, 1, 1, COLS.length).setFontWeight('bold');
    d.setFrozenRows(1);
    var rule = SpreadsheetApp.newDataValidation().requireValueInList(Object.keys(STATUS).map(function (k) { return STATUS[k]; }), true).build();
    d.getRange(2, 1, 1000, 1).setDataValidation(rule);
    d.getRange(2, C['Date'] + 1, 1000, 1).setNumberFormat('@'); // keep dates as text: Sheets would turn 2024-10-10 into a date cell
    // The columns a person is expected to check or change
    [C['Title'], C['Category ID'], C['Date'], C['City'], C['Country'], C['Short name']].forEach(function (i) {
      d.getRange(1, i + 1).setBackground('#fff2cc');
    });
    ss.getSheetByName(SHEETS.categories).getRange(1, 1, 1, 5).setValues([['ID', 'Path', 'Name', 'Parent ID', 'Posts']]).setFontWeight('bold');
    ss.getSheetByName(SHEETS.log).getRange(1, 1, 1, 3).setValues([['Time', 'Step', 'Message']]).setFontWeight('bold');
  } catch (e) { /* formatting is a convenience only */ }
}

/** (Re)starts the two timers. */
function installTriggers() {
  ScriptApp.getProjectTriggers().forEach(function (t) {
    var h = t.getHandlerFunction();
    if (h === 'processInbox' || h === 'createDrafts') { ScriptApp.deleteTrigger(t); }
  });
  ScriptApp.newTrigger('processInbox').timeBased().everyMinutes(CONFIG.everyMinutes).create();
  ScriptApp.newTrigger('createDrafts').timeBased().everyMinutes(CONFIG.everyMinutes).create();
}

/** Switches the pipeline off: removes the two timers. Nothing else is deleted. */
function stopPipeline() {
  ScriptApp.getProjectTriggers().forEach(function (t) {
    var h = t.getHandlerFunction();
    if (h === 'processInbox' || h === 'createDrafts') { ScriptApp.deleteTrigger(t); }
  });
}

/** Checks that the website accepts this account. */
function testConnection() {
  var res = wp_('/wp-json/apt-draft/v1/health', { method: 'get' });
  if (res.code !== 200) {
    throw new Error('The website said HTTP ' + res.code + ': ' + String(res.text).slice(0, 200) +
      '. Check WP_BASE_URL, WP_USER and WP_APP_PASSWORD, and that the APT Draft Gateway plugin is active.');
  }
  log_('connection', 'Website accepts the account: ' + res.text);
  return res.text;
}

/* ------------------------------------------------------------ categories */

/** Copies the website's category list (public) into the "Categories" sheet. */
function refreshCategories() {
  var all = [];
  for (var page = 1; page <= 10; page++) {
    var res = UrlFetchApp.fetch(prop_('WP_BASE_URL') + '/wp-json/wp/v2/categories?per_page=100&page=' + page + '&_fields=id,name,parent,count', { muteHttpExceptions: true });
    if (res.getResponseCode() !== 200) { break; }
    var batch = JSON.parse(res.getContentText());
    all = all.concat(batch);
    if (batch.length < 100) { break; }
  }
  if (!all.length) { throw new Error('Could not read the website\'s categories.'); }
  var byId = {};
  all.forEach(function (c) { byId[c.id] = c; });
  var pathOf = function (c) {
    var parts = [], seen = 0;
    while (c && seen++ < 8) { parts.unshift(decode_(c.name)); c = byId[c.parent]; }
    return parts.join(' > ');
  };
  var rows = all.map(function (c) { return [c.id, pathOf(c), decode_(c.name), c.parent, c.count]; })
    .sort(function (a, b) { return String(a[1]).localeCompare(String(b[1])); });
  var sh = sheet_(SHEETS.categories);
  if (sh.getLastRow() > 1) { sh.getRange(2, 1, sh.getLastRow() - 1, 5).clearContent(); }
  sh.getRange(2, 1, rows.length, 5).setValues(rows);
  log_('categories', rows.length + ' categories loaded');
  return rows.length;
}

function decode_(s) {
  return String(s).replace(/&nbsp;/g, ' ').replace(/&amp;/g, '&').replace(/&#8217;/g, '’').replace(/&#038;/g, '&');
}

/** Map of id -> path from the sheet. */
function categoryMap_() {
  var sh = sheet_(SHEETS.categories), map = {};
  if (sh.getLastRow() < 2) { return map; }
  sh.getRange(2, 1, sh.getLastRow() - 1, 2).getValues().forEach(function (r) { map[String(r[0])] = r[1]; });
  return map;
}

/* ------------------------------------------------------------ step 1: PDFs -> suggestions */

/** Reads new PDFs from the Inbox, asks Gemini for the details, and adds a "review" row for each. */
function processInbox() {
  var lock = LockService.getScriptLock();
  if (!lock.tryLock(30000)) { return; }
  try {
    var inbox = DriveApp.getFolderById(prop_('INBOX_ID'));
    var processed = DriveApp.getFolderById(prop_('PROCESSED_ID'));
    var errors = DriveApp.getFolderById(prop_('ERRORS_ID'));
    var files = inbox.getFilesByType(MimeType.PDF);
    var done = 0, added = 0;
    while (files.hasNext() && done < CONFIG.maxPerRun) {
      var file = files.next();
      done++;
      var name = file.getName();
      try {
        if (file.getSize() > CONFIG.maxPdfBytes) { throw new Error('The PDF is larger than ' + Math.round(CONFIG.maxPdfBytes / 1048576) + ' MB.'); }
        var blob = file.getBlob();
        var sha = sha256_(blob.getBytes());
        var dupRow = findRowBy_(C['SHA256'], sha);
        if (dupRow) {
          appendRow_({ 'Status': STATUS.duplicate, 'File': name, 'File ID': file.getId(), 'SHA256': sha, 'Message': 'Same file as row ' + dupRow + '.' });
          file.moveTo(errors);
          continue;
        }
        var s = askGemini_(blob);
        appendRow_({
          'Status': STATUS.review, 'File': name, 'Title': s.title, 'Category ID': s.category_id === null ? '' : s.category_id,
          'Category': s.category_id === null ? '' : (categoryMap_()[String(s.category_id)] || ''),
          'Date': s.meeting_date || '', 'City': s.place_city || '', 'Country': s.place_country || '', 'Short name': s.short_name || '',
          'Meeting': [s.meeting_name, s.document_type].filter(String).join(' | '), 'Level': s.level || '', 'Pillar': s.pillar || '',
          'Evidence': evidenceText_(s), 'Needs review': (s.needs_review || []).join('; '),
          'Message': s.category_reason || '', 'File ID': file.getId(), 'SHA256': sha
        });
        added++;
        file.moveTo(processed);
      } catch (e) {
        appendRow_({ 'Status': STATUS.error, 'File': name, 'File ID': file.getId(), 'Message': String(e.message || e).slice(0, 400) });
        file.moveTo(errors);
        log_('processInbox', name + ': ' + e.message);
      }
      Utilities.sleep(1500); // stay inside the free tier's per-minute limit
    }
    if (added) { notify_(added + ' statement PDF(s) are ready to check: ' + sheet_(SHEETS.drafts).getParent().getUrl()); }
  } finally {
    lock.releaseLock();
  }
}

function evidenceText_(s) {
  var e = s.evidence || {};
  return ['date: ' + (e.date_quote || '-'), 'place: ' + (e.place_quote || '-'), 'meeting: ' + (e.meeting_quote || '-')].join(' | ');
}

/* ---- Gemini */

var SYSTEM_PROMPT_ = [
  'You extract catalogue details from ONE official ASEAN Plus Three document (a statement, declaration, joint press statement or similar).',
  '',
  'Rules:',
  '- Use only what the document says. Never guess. If something is not stated, use null.',
  '- "title_printed": the title exactly as printed. "title": the same words in normal capitalisation (not ALL CAPITALS): capitalise the main words, keep small words (of, the, on, and, for, in) in lower case except the first word, keep acronyms such as APT and ASEAN in capitals.',
  '- Write "ASEAN Plus Three" in full and "the Republic of Korea" in full in text you write yourself.',
  '- Dates as YYYY-MM-DD. If the document gives a range of days, use the LAST day. If only a month or year is given, use YYYY-MM or YYYY.',
  '- "level": summit, ministerial, senior_officials or other. "pillar": political_security, economic, socio_cultural or other. Use "other" when unclear.',
  '- "document_type": joint_statement, leaders_statement, chairmans_statement, joint_press_statement, declaration, work_plan, agreement, report, overview or other.',
  '- "short_name": only for a Leaders\' statement or declaration on a topic: the topic words as a short label, for example "Maritime Trade And Logistics Connectivity". Otherwise null.',
  '- "category_id": choose ONE id from the category list below, the most specific category that matches the meeting series or level (a Leaders\' or Chair\'s statement of an APT Summit goes to "Summit Level Statements"; a ministerial meeting goes to its own meeting category, for example AMAF+3). Use null if nothing clearly matches, and say why in "category_reason". Never invent an id.',
  '- "evidence": copy the exact words from the document that support the date, the place and the meeting, a short quote each. If there is no quote, use null for the value.',
  '- "needs_review": list anything you are unsure about, in a few words each.',
  '',
  'Return ONLY a JSON object with these keys: title_printed, title, document_type, meeting_name, meeting_number, short_name, meeting_date, place_city, place_country, level, pillar, category_id, category_reason, evidence (object with date_quote, place_quote, meeting_quote), needs_review (array of strings).'
].join('\n');

function buildSystemPrompt_() {
  var map = categoryMap_();
  var lines = Object.keys(map).map(function (id) { return id + ' | ' + map[id]; });
  return SYSTEM_PROMPT_ + '\n\nCategory list (id | path):\n' + lines.join('\n');
}

/** Sends the PDF to Gemini and returns the cleaned suggestion object. Retries on busy or rate-limit answers. */
function askGemini_(blob) {
  var model = prop_('MODEL') || CONFIG.defaultModel;
  var base = prop_('GEMINI_BASE') || CONFIG.geminiBase;
  var body = {
    systemInstruction: { parts: [{ text: buildSystemPrompt_() }] },
    contents: [{ role: 'user', parts: [
      { inlineData: { mimeType: 'application/pdf', data: Utilities.base64Encode(blob.getBytes()) } },
      { text: 'Extract the metadata.' }
    ] }],
    generationConfig: { responseMimeType: 'application/json' }
  };
  var opts = { method: 'post', contentType: 'application/json', headers: { 'x-goog-api-key': prop_('GEMINI_API_KEY') }, payload: JSON.stringify(body), muteHttpExceptions: true };
  var res, code, wait = 4000;
  for (var attempt = 1; attempt <= 4; attempt++) {
    res = UrlFetchApp.fetch(base + '/models/' + model + ':generateContent', opts);
    code = res.getResponseCode();
    if (code === 200) { break; }
    if (code === 429 || code >= 500) { Utilities.sleep(wait); wait *= 2; continue; }
    break;
  }
  if (code !== 200) { throw new Error('Gemini answered HTTP ' + code + ': ' + res.getContentText().slice(0, 200)); }
  var data = JSON.parse(res.getContentText());
  if (data.promptFeedback && data.promptFeedback.blockReason) { throw new Error('Gemini blocked the request: ' + data.promptFeedback.blockReason); }
  var parts = (data.candidates && data.candidates[0] && data.candidates[0].content && data.candidates[0].content.parts) || [];
  var text = parts.map(function (p) { return p.text || ''; }).join('');
  return cleanSuggestion_(parseJson_(text));
}

/** The model's text as an object (tolerates a ```json fence). */
function parseJson_(text) {
  var t = String(text).trim().replace(/^```(?:json)?\s*/i, '').replace(/\s*```$/, '');
  try { return JSON.parse(t); } catch (e) {
    var a = t.indexOf('{'), b = t.lastIndexOf('}');
    if (a >= 0 && b > a) { try { return JSON.parse(t.slice(a, b + 1)); } catch (e2) { /* fall through */ } }
    throw new Error('Gemini did not return usable JSON.');
  }
}

/** Keeps only what the sheet and the website can use, and never trusts an id that is not in the list. */
function cleanSuggestion_(o) {
  var s = {
    title: str_(o.title) || str_(o.title_printed), document_type: str_(o.document_type), meeting_name: str_(o.meeting_name),
    short_name: str_(o.short_name), meeting_date: str_(o.meeting_date), place_city: str_(o.place_city), place_country: str_(o.place_country),
    level: str_(o.level), pillar: str_(o.pillar), category_reason: str_(o.category_reason),
    evidence: o.evidence && typeof o.evidence === 'object' ? o.evidence : {},
    needs_review: Array.isArray(o.needs_review) ? o.needs_review.map(String) : [], category_id: null
  };
  if (!s.title) { throw new Error('Gemini found no title.'); }
  var id = o.category_id === null || o.category_id === undefined || o.category_id === '' ? null : String(o.category_id).replace(/\D/g, '');
  if (id && categoryMap_()[id]) { s.category_id = Number(id); }
  else if (id) { s.needs_review.push('category id ' + id + ' is not in the list'); }
  if (s.meeting_date && !/^\d{4}-\d{2}-\d{2}$/.test(s.meeting_date)) {
    s.needs_review.push('date "' + s.meeting_date + '" is not a full day');
    s.meeting_date = '';
  }
  return s;
}

function str_(v) { return v === null || v === undefined ? '' : String(v).trim(); }

/* ------------------------------------------------------------ step 2: approved rows -> website drafts */

/** Creates a website draft for every row a person has set to "approved". */
function createDrafts() {
  var lock = LockService.getScriptLock();
  if (!lock.tryLock(30000)) { return; }
  try {
    var sh = sheet_(SHEETS.drafts);
    var last = sh.getLastRow();
    if (last < 2) { return; }
    var data = sh.getRange(2, 1, last - 1, COLS.length).getValues();
    var made = 0, tried = 0;
    for (var i = 0; i < data.length && tried < CONFIG.maxDraftsPerRun; i++) {
      var row = data[i];
      if (String(row[C['Status']]).toLowerCase() !== STATUS.approved) { continue; }
      tried++;
      var rowNum = i + 2;
      var out = sendDraft_(row);
      var upd = {};
      if (out.kind === 'created') { upd = { 'Status': STATUS.created, 'Post ID': out.postId, 'Edit link': out.editLink, 'Message': 'Draft created.' + (out.warnings.length ? ' ' + out.warnings.join(' ') : '') }; made++; }
      else if (out.kind === 'duplicate') { upd = { 'Status': STATUS.duplicate, 'Post ID': out.postId || '', 'Edit link': out.editLink || '', 'Message': 'The website already has a post for this PDF.' }; }
      else if (out.kind === 'retry') {
        var n = attemptNumber_(row[C['Message']]) + 1;
        upd = n > CONFIG.maxAttempts ? { 'Status': STATUS.error, 'Message': 'Gave up after ' + CONFIG.maxAttempts + ' tries: ' + out.message }
          : { 'Message': 'attempt ' + n + ': ' + out.message };
      } else { upd = { 'Status': STATUS.error, 'Message': out.message }; }
      Object.keys(upd).forEach(function (k) { sh.getRange(rowNum, C[k] + 1).setValue(upd[k]); });
      Utilities.sleep(1000);
    }
    if (made) { notify_(made + ' draft(s) were created on the website. Open Posts, Drafts to check and publish.'); }
  } finally {
    lock.releaseLock();
  }
}

function attemptNumber_(message) {
  var m = /attempt (\d+)/.exec(String(message));
  return m ? Number(m[1]) : 0;
}

/** Sends one approved row. Uses what is in the sheet (what the person checked), not the model's first answer. */
function sendDraft_(row) {
  var title = str_(row[C['Title']]), cat = Number(String(row[C['Category ID']]).replace(/\D/g, ''));
  if (!title) { return { kind: 'error', message: 'The title is empty.' }; }
  if (!cat || !categoryMap_()[String(cat)]) { return { kind: 'error', message: 'Pick a category: the Category ID is empty or not in the Categories sheet.' }; }
  var date = dateText_(row[C['Date']]);
  var fileId = str_(row[C['File ID']]);
  var blob;
  try { blob = DriveApp.getFileById(fileId).getBlob(); } catch (e) { return { kind: 'error', message: 'The PDF is no longer in Drive.' }; }
  var meta = {
    title: title, category_id: cat, date: date, short_name: str_(row[C['Short name']]),
    place_city: str_(row[C['City']]), place_country: str_(row[C['Country']]),
    notes: { evidence: str_(row[C['Evidence']]), needs_review: str_(row[C['Needs review']]), meeting: str_(row[C['Meeting']]), level: str_(row[C['Level']]), pillar: str_(row[C['Pillar']]), checked_in_sheet_row: str_(row[C['Row ID']]) }
  };
  var res;
  try {
    res = wp_('/wp-json/apt-draft/v1/drafts', { method: 'post', payload: { meta: JSON.stringify(meta), pdf: blob.setName(str_(row[C['File']]) || blob.getName()) } });
  } catch (e) { return { kind: 'retry', message: String(e.message || e).slice(0, 200) }; }
  var body = {};
  try { body = JSON.parse(res.text); } catch (e) { /* not JSON */ }
  if (res.code === 200 && body.ok) { return { kind: 'created', postId: body.post_id, editLink: body.edit_link, warnings: body.warnings || [] }; }
  if (res.code === 409) { return { kind: 'duplicate', postId: body.data && body.data.existing_post_id, editLink: body.data && body.data.edit_link }; }
  if (res.code === 429 || res.code >= 500 || res.code === 0) { return { kind: 'retry', message: 'HTTP ' + res.code + ' ' + (body.message || '') }; }
  return { kind: 'error', message: 'HTTP ' + res.code + ': ' + (body.message || String(res.text).slice(0, 160)) };
}

/** The Date cell as YYYY-MM-DD, whether the sheet kept it as text or as a date. */
function dateText_(v) {
  if (Object.prototype.toString.call(v) === '[object Date]' && !isNaN(v)) {
    var tz = SpreadsheetApp.openById(prop_('SHEET_ID')).getSpreadsheetTimeZone();
    return Utilities.formatDate(v, tz, 'yyyy-MM-dd'); // a date cell is midnight in the spreadsheet's time zone
  }
  return str_(v);
}

/* ------------------------------------------------------------ helpers */

function prop_(k) { return PropertiesService.getScriptProperties().getProperty(k); }

function sheet_(name) { return SpreadsheetApp.openById(prop_('SHEET_ID')).getSheetByName(name); }

/** Calls the website with the pipeline account. */
function wp_(path, o) {
  var auth = 'Basic ' + Utilities.base64Encode(prop_('WP_USER') + ':' + prop_('WP_APP_PASSWORD'));
  var opts = { method: o.method || 'get', headers: { 'Authorization': auth }, muteHttpExceptions: true };
  if (o.payload) { opts.payload = o.payload; }
  var res = UrlFetchApp.fetch(prop_('WP_BASE_URL').replace(/\/+$/, '') + path, opts);
  return { code: res.getResponseCode(), text: res.getContentText() };
}

function sha256_(bytes) {
  return Utilities.computeDigest(Utilities.DigestAlgorithm.SHA_256, bytes)
    .map(function (b) { return ('0' + (b < 0 ? b + 256 : b).toString(16)).slice(-2); }).join('');
}

/** Sheet row number (2 and up) whose column holds value, or 0. */
function findRowBy_(colIndex, value) {
  var sh = sheet_(SHEETS.drafts), last = sh.getLastRow();
  if (last < 2) { return 0; }
  var vals = sh.getRange(2, colIndex + 1, last - 1, 1).getValues();
  for (var i = 0; i < vals.length; i++) { if (String(vals[i][0]) === value) { return i + 2; } }
  return 0;
}

function appendRow_(fields) {
  var row = COLS.map(function () { return ''; });
  fields['Row ID'] = Utilities.getUuid();
  fields['Added'] = new Date();
  Object.keys(fields).forEach(function (k) { row[C[k]] = fields[k]; });
  sheet_(SHEETS.drafts).appendRow(row);
}

function log_(step, message) {
  try { sheet_(SHEETS.log).appendRow([new Date(), step, String(message).slice(0, 500)]); } catch (e) { /* logging never stops the work */ }
}

/** One short email, only if NOTIFY_EMAIL is set in the Script properties. */
function notify_(text) {
  var to = prop_('NOTIFY_EMAIL');
  if (to) { try { MailApp.sendEmail(to, 'APT draft pipeline', text); } catch (e) { /* ignore */ } }
}
