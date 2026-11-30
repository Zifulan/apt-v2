/**
 * APT uptime monitor (Google Apps Script).
 *
 * Checks the sites below every 5 minutes from Google's servers and emails you
 * when one goes down and when it's back, with the time and how long it lasted.
 * Each outage is written to a Google Sheet ("APT uptime log") in your Drive.
 * It also warns when a page shows gambling-spam text (signs of a hacked site).
 *
 * Setup (once): paste this file into a new project at script.google.com,
 * check CONFIG, choose "setup" in the toolbar and press Run, then allow the
 * permissions. Stop: run "stopMonitor". See README.md.
 */

var CONFIG = {
  // The sites to watch. keyword (optional): text that must be on the page.
  // Watching another .asean site too shows whether an outage was server-wide.
  sites: [
    { name: 'ASEAN Plus Three', url: 'https://aseanplusthree.asean.org/', keyword: '' },
    { name: 'East Asia Summit', url: 'https://eastasiasummit.asean.org/', keyword: '' }
  ],
  // Who gets the emails. Empty: the Google account that runs the script.
  email: '',
  // Minutes between checks: 1, 5, 10, 15 or 30.
  everyMinutes: 5,
  // Failed checks in a row before "down" is emailed (2 = about 10 minutes at
  // 5-minute checks). Avoids emails about a single slow answer.
  failuresBeforeAlert: 2,
  // Words that should never appear on these sites: hacked sites often show
  // gambling spam (to search engines, sometimes to everyone).
  spamWords: ['slot gacor', 'situs slot', 'togel', 'judi online', 'casino online', 'ovo88', 'maxwin', 'sbobet', 'game online resmi']
};

/* ---------- Setup ---------- */

/** Run once: starts the checks, creates the log sheet, sends a test email. */
function setup() {
  stopMonitor();
  ScriptApp.newTrigger('checkSites').timeBased().everyMinutes(CONFIG.everyMinutes).create();
  var sheet = logSheet_();
  var results = CONFIG.sites.map(checkOne_);
  var lines = results.map(function (r) { return '- ' + r.site.name + ': ' + (r.down ? 'DOWN (' + r.reason + ')' : 'up (' + r.detail + ')'); });
  MailApp.sendEmail(recipient_(), 'APT uptime monitor is on',
    'The monitor checks these sites every ' + CONFIG.everyMinutes + ' minutes:\n\n' + lines.join('\n') +
    '\n\nYou get an email when a site goes down and when it is back. The log: ' + sheet.getParent().getUrl() +
    '\n\nTo stop it, run "stopMonitor" in the script.');
}

/** Stops the checks (the log sheet stays). */
function stopMonitor() {
  ScriptApp.getProjectTriggers().forEach(function (t) {
    if (t.getHandlerFunction() === 'checkSites') {
      ScriptApp.deleteTrigger(t);
    }
  });
}

/* ---------- The check (every few minutes) ---------- */

function checkSites() {
  var props = PropertiesService.getScriptProperties();
  var state = JSON.parse(props.getProperty('state') || '{}');
  var now = new Date();
  var before = JSON.parse(JSON.stringify(state)); // as it was before this check
  var results = CONFIG.sites.map(checkOne_);
  var downNow = results.filter(function (r) { return r.down; }).map(function (r) { return r.site.name; });

  results.forEach(function (r) {
    var s = state[r.site.url] || { status: 'up', fails: 0, since: now.getTime(), spam: '' };
    if (r.down) {
      s.fails += 1;
      if (1 === s.fails) {
        s.firstFail = now.getTime();
        s.reason = r.reason;
      }
      if ('up' === s.status && s.fails >= CONFIG.failuresBeforeAlert) {
        s.status = 'down';
        s.since = s.firstFail;
        var others = downNow.filter(function (n) { return n !== r.site.name; });
        var scope = others.length ? 'Also down: ' + others.join(', ') + '. Likely the server (all sites on it), not one site.'
          : (CONFIG.sites.length > 1 ? 'The other watched sites are up: likely this site only.' : '');
        MailApp.sendEmail(recipient_(), 'DOWN: ' + r.site.name,
          r.site.name + ' (' + r.site.url + ') is down since ' + fmt_(new Date(s.since)) + '.\n\nReason: ' + s.reason + '\n' + scope +
          '\n\nYou will get another email when it is back.');
      }
    } else {
      if ('down' === s.status) {
        var mins = Math.round((now.getTime() - s.since) / 60000);
        logSheet_().appendRow([r.site.name, new Date(s.since), now, mins, s.reason, downNowAt_(before, s.since, r.site.url)]);
        MailApp.sendEmail(recipient_(), 'UP again: ' + r.site.name,
          r.site.name + ' is back since ' + fmt_(now) + ', after about ' + duration_(mins) + ' (down since ' + fmt_(new Date(s.since)) + ').\n\nReason it was down: ' + s.reason);
        s.since = now.getTime();
      }
      s.status = 'up';
      s.fails = 0;
      s.reason = '';
    }
    // Spam text: one email when it appears, one when it's gone.
    if (r.spam && r.spam !== s.spam) {
      MailApp.sendEmail(recipient_(), 'Spam text on ' + r.site.name + ': possible hack',
        'The page at ' + r.site.url + ' contains "' + r.spam + '".\n\nHacked sites often show gambling spam, sometimes only to search engines and robots. ' +
        'Ask the site\'s administrator or IT to check it. In Google, search  site:' + host_(r.site.url) + ' ' + r.spam + '  to see what Google has picked up.');
    } else if (!r.spam && s.spam && !r.down) {
      MailApp.sendEmail(recipient_(), 'Spam text gone: ' + r.site.name, 'The page at ' + r.site.url + ' no longer contains "' + s.spam + '".');
    }
    if (!r.down) {
      s.spam = r.spam;
    }
    state[r.site.url] = s;
  });
  props.setProperty('state', JSON.stringify(state));
}

/** One site: { site, down, reason, detail, spam }. */
function checkOne_(site) {
  var started = Date.now();
  var res;
  try {
    res = UrlFetchApp.fetch(site.url, { muteHttpExceptions: true, followRedirects: true, validateHttpsCertificates: true });
  } catch (e) {
    return { site: site, down: true, reason: 'no answer (' + String(e.message || e).slice(0, 120) + ')', detail: '', spam: '' };
  }
  var code = res.getResponseCode();
  var body = '';
  try {
    body = res.getContentText();
  } catch (e2) {
    body = '';
  }
  var secs = ((Date.now() - started) / 1000).toFixed(1) + ' s';
  var lower = body.toLowerCase();
  var spam = '';
  CONFIG.spamWords.some(function (w) {
    if (w && lower.indexOf(w.toLowerCase()) !== -1) {
      spam = w;
      return true;
    }
    return false;
  });
  var out = { site: site, down: false, reason: '', detail: 'HTTP ' + code + ', ' + secs, spam: spam };

  if (code >= 500) {
    out.down = true;
    out.reason = 'HTTP ' + code + (code === 502 || code === 503 || code === 504 ? ' (the server behind the firewall did not answer)' : ' (server error)');
  } else if (lower.indexOf('error establishing a database connection') !== -1) {
    out.down = true;
    out.reason = 'database connection error';
  } else if (code >= 400 && code !== 403 && code !== 429) {
    out.down = true;
    out.reason = 'HTTP ' + code;
  } else if (code === 403 || code === 429 || /sucuri|cloudproxy|access denied - sucuri/.test(lower) && lower.indexOf('<body') !== -1 && body.length < 20000) {
    // The firewall answered for the site (blocked or challenged the check):
    // the site can't be judged this time, so it isn't counted as down.
    out.detail = 'the firewall answered (HTTP ' + code + '), site not checked this time';
  } else if (site.keyword && body.indexOf(site.keyword) === -1) {
    out.down = true;
    out.reason = 'the page does not contain "' + site.keyword + '"';
  }
  return out;
}

/* ---------- Helpers ---------- */

function logSheet_() {
  var props = PropertiesService.getScriptProperties();
  var id = props.getProperty('sheetId');
  var ss = null;
  if (id) {
    try {
      ss = SpreadsheetApp.openById(id);
    } catch (e) {
      ss = null; // deleted: make a new one
    }
  }
  if (!ss) {
    ss = SpreadsheetApp.create('APT uptime log');
    ss.getSheets()[0].appendRow(['Site', 'Down since', 'Back at', 'Minutes', 'Reason', 'Other sites down at the time']);
    ss.getSheets()[0].setFrozenRows(1);
    props.setProperty('sheetId', ss.getId());
  }
  return ss.getSheets()[0];
}

/** The other sites that were down when this outage started. */
function downNowAt_(state, since, url) {
  return Object.keys(state).filter(function (u) {
    var s = state[u];
    return u !== url && 'down' === s.status && Math.abs(s.since - since) < 30 * 60000;
  }).map(function (u) {
    var site = CONFIG.sites.filter(function (x) { return x.url === u; })[0];
    return site ? site.name : u;
  }).join(', ');
}

function recipient_() {
  return CONFIG.email || Session.getEffectiveUser().getEmail();
}

function fmt_(d) {
  return Utilities.formatDate(d, Session.getScriptTimeZone(), 'EEE d MMM yyyy, HH:mm');
}

function duration_(mins) {
  return mins < 60 ? mins + ' minutes' : Math.floor(mins / 60) + ' h ' + (mins % 60) + ' min';
}

function host_(url) {
  return url.replace(/^https?:\/\//, '').replace(/\/.*$/, '');
}
