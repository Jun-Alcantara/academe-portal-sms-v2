// A simulated person's email inbox, read from the log mailer.
// Prints every email sent to one address since the run started.
//
// Usage: node inbox.cjs <runDir> <email address>
//
// <runDir>/log-offset.txt holds the size of storage/logs/laravel.log when the
// run began, so emails from earlier runs are never shown.
const fs = require('fs');
const path = require('path');

const [runDir, rawAddress] = process.argv.slice(2);
const address = (rawAddress || '').toLowerCase().trim();
if (!runDir || !address) {
  console.log('Usage: node inbox.cjs <runDir> <your email address>');
  process.exit(1);
}

const logFile = path.resolve(__dirname, '../../../../storage/logs/laravel.log');
const offsetFile = path.join(runDir, 'log-offset.txt');
const start = fs.existsSync(offsetFile) ? parseInt(fs.readFileSync(offsetFile, 'utf8'), 10) || 0 : 0;

const all = fs.existsSync(logFile) ? fs.readFileSync(logFile) : Buffer.alloc(0);
const text = all.subarray(Math.min(start, all.length)).toString('utf8');

// Each log entry starts with "[YYYY-MM-DD HH:MM:SS] env.LEVEL:".
const entries = text.split(/\n(?=\[\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2})/);

function decodeQP(s) {
  return s.replace(/=\r?\n/g, '').replace(/=([0-9A-F]{2})/gi, (_, h) => String.fromCharCode(parseInt(h, 16)));
}

function decodeHeader(v) {
  return v.replace(/=\?utf-8\?Q\?([^?]*)\?=/gi, (_, s) => decodeQP(s.replace(/_/g, ' ')));
}

const part = (entry, type) =>
  entry.match(new RegExp(`Content-Type: text\\/${type}[^\\n]*\\n(?:Content-Transfer-Encoding: ([^\\n]+)\\n)?\\s*\\n([\\s\\S]*?)(?:\\n--[_\\w=.-]+|$)`, 'i'));

const mails = [];
for (const entry of entries) {
  if (!/\bSubject:/i.test(entry) || !/\bTo:/i.test(entry)) continue;
  const toLine = (entry.match(/^To:\s*(.+)$/im) || [])[1] || '';
  if (!toLine.toLowerCase().includes(address)) continue;

  const time = (entry.match(/^\[([^\]]+)\]/) || [])[1] || '';
  const subject = decodeHeader((entry.match(/^Subject:\s*(.+)$/im) || [])[1] || '').trim();
  const from = decodeHeader((entry.match(/^From:\s*(.+)$/im) || [])[1] || '').trim();

  // Prefer the text part; fall back to stripping the HTML part.
  let body = '';
  const plain = part(entry, 'plain');
  const html = part(entry, 'html');
  if (plain) {
    body = /quoted/i.test(plain[1] || '') ? decodeQP(plain[2]) : plain[2];
  } else if (html) {
    let h = /quoted/i.test(html[1] || '') ? decodeQP(html[2]) : html[2];
    const links = [...h.matchAll(/href="([^"]+)"/g)].map((m) => m[1]);
    h = h
      .replace(/<style[\s\S]*?<\/style>/gi, '')
      .replace(/<[^>]+>/g, ' ')
      .replace(/&nbsp;/g, ' ')
      .replace(/&amp;/g, '&')
      .replace(/[ \t]+/g, ' ')
      .replace(/\n\s*\n+/g, '\n');
    body = h.trim() + (links.length ? '\n\nLinks in this email:\n' + [...new Set(links)].join('\n') : '');
  } else {
    // A plain Mail::raw message has no MIME parts: the body follows the headers.
    body = entry.split(/\r?\n\r?\n/).slice(1).join('\n\n');
  }
  mails.push({ time, from, subject, body: body.trim() });
}

if (!mails.length) {
  console.log(`Inbox for ${address}: no emails yet.`);
} else {
  console.log(`Inbox for ${address}: ${mails.length} email(s), oldest first.\n`);
  mails.forEach((m, i) => {
    console.log(`===== Email ${i + 1} =====\nReceived: ${m.time}\nFrom: ${m.from}\nSubject: ${m.subject}\n\n${m.body}\n`);
  });
}
