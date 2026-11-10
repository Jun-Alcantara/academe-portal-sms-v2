// The guard for simulated people: runs before (and after) each of their tool
// calls and refuses anything a normal person in a browser could not do.
//
// Hook usage (stdin is the hook's JSON input):
//   node guard.cjs pre    PreToolUse: allow or refuse the call
//   node guard.cjs post   PostToolUse: remember every web address the person was shown
//
// It only ever acts on the simulated-user agent. Any other caller, including
// the main session, is let straight through, so it can never block you.
//
// What a simulated person may do, one per call, nothing chained:
//   - one browser action:  playwright-cli -s=sim-<name> <action> [args]
//   - a diary entry:       node <skill>/scripts/diary.cjs <runDir> init|log|status <person> ...
//   - an inbox check:      node <skill>/scripts/inbox.cjs <runDir> <email>
//   - look at the screen:  Read on a screenshot or page snapshot in .playwright-cli/
// "goto" and "open" are only allowed to addresses the person has already been
// shown (in an email, on a page, or in their instructions).
//
// Refusals are written to <runDir>/guard.log. The active run folder is read
// from .claude/simulation-runs/ACTIVE (one line: the run folder's path).
const fs = require('fs');
const path = require('path');

const SIM_AGENT_TYPE = 'sim-user';
const PROJECT = path.resolve(__dirname, '../../../..');
const SKILL = path.resolve(__dirname, '..');
const ACTIVE = path.join(PROJECT, '.claude/simulation-runs/ACTIVE');

const BROWSER_ACTIONS = new Set([
  'open', 'goto', 'snapshot', 'click', 'dblclick', 'fill', 'type', 'select', 'check', 'uncheck',
  'hover', 'press', 'upload', 'drag', 'go-back', 'go-forward', 'reload', 'screenshot', 'find',
  'tab-list', 'tab-select', 'tab-close', 'dialog-accept', 'dialog-dismiss',
]);

const mode = process.argv[2];
let input = {};
try {
  input = JSON.parse(fs.readFileSync(0, 'utf8') || '{}');
} catch {
  process.exit(0);
}

// Only the simulated people are guarded. Without an agent type, this is not one of them.
const agentType = input.agent_type || input.agentType || '';
if (agentType !== SIM_AGENT_TYPE) {
  process.exit(0);
}

const runDir = fs.existsSync(ACTIVE) ? fs.readFileSync(ACTIVE, 'utf8').trim() : '';
const norm = (p) => path.resolve(String(p).replace(/^\/([a-z])\//i, '$1:/')).toLowerCase();
const seenFile = runDir ? path.join(runDir, 'seen-urls.txt') : '';

function seenUrls() {
  return seenFile && fs.existsSync(seenFile)
    ? new Set(fs.readFileSync(seenFile, 'utf8').split('\n').map((u) => u.trim()).filter(Boolean))
    : new Set();
}

function remember(text) {
  if (!seenFile || !text) return;
  const found = String(text).match(/https?:\/\/[^\s"'<>()\[\]`]+/g) || [];
  if (!found.length) return;
  const seen = seenUrls();
  const fresh = [...new Set(found.map((u) => u.replace(/[.,;:]+$/, '')))].filter((u) => !seen.has(u));
  if (fresh.length) fs.appendFileSync(seenFile, fresh.join('\n') + '\n');
}

function refuse(reason) {
  const who = input.agent_id || input.agentId || '';
  if (runDir) {
    const cmd = input.tool_input?.command || JSON.stringify(input.tool_input || {});
    fs.appendFileSync(
      path.join(runDir, 'guard.log'),
      JSON.stringify({ at: new Date().toISOString(), agent: who, tool: input.tool_name, refused: reason, call: String(cmd).slice(0, 500) }) + '\n',
    );
  }
  process.stdout.write(JSON.stringify({
    hookSpecificOutput: {
      hookEventName: 'PreToolUse',
      permissionDecision: 'deny',
      permissionDecisionReason: `Not allowed in this role-play: ${reason}. You are a normal person using a web browser. Do one browser action, one diary entry, or one inbox check per call, nothing else.`,
    },
  }));
  process.exit(0);
}

// Splits a command line into words, honouring quotes. Returns null if it holds
// anything a shell would treat as more than one plain command.
function words(line) {
  const out = [];
  let cur = '';
  let quote = null;
  let started = false;
  for (let i = 0; i < line.length; i += 1) {
    const ch = line[i];
    if (quote) {
      if (ch === '\\' && quote === '"' && i + 1 < line.length) {
        cur += line[++i];
      } else if (ch === quote) {
        quote = null;
      } else {
        if (quote === '"' && (ch === '$' || ch === '`')) return null;
        cur += ch;
      }
      continue;
    }
    if (ch === '"' || ch === "'") {
      quote = ch;
      started = true;
      continue;
    }
    if (/\s/.test(ch)) {
      if (started) out.push(cur);
      cur = '';
      started = false;
      continue;
    }
    if (/[|;&<>`$(){}*?\\!#~]/.test(ch)) return null;
    cur += ch;
    started = true;
  }
  if (quote) return null;
  if (started) out.push(cur);
  return out;
}

// Every piece of text in a tool's response, however it is nested.
function texts(value) {
  if (typeof value === 'string') return [value];
  if (Array.isArray(value)) return value.flatMap(texts);
  if (value && typeof value === 'object') return Object.values(value).flatMap(texts);
  return [];
}

if (mode === 'post') {
  remember(texts(input.tool_response).join('\n'));
  process.exit(0);
}

if (mode !== 'pre') process.exit(0);

const tool = input.tool_name;
const ti = input.tool_input || {};

if (tool === 'Read') {
  const file = norm(ti.file_path || '');
  const screenDir = norm(path.join(PROJECT, '.playwright-cli'));
  if (file.startsWith(screenDir + path.sep) && /\.(png|jpe?g|yml|yaml)$/.test(file)) process.exit(0);
  refuse('reading files other than a picture or snapshot of the page');
}

if (tool !== 'Bash') {
  refuse(`using the ${tool} tool`);
}

const command = String(ti.command || '').trim();

// A diary entry: the one place a heredoc is allowed, and only in this exact shape.
const diaryLog = command.match(/^node\s+(\S+)\s+(\S+)\s+log\s+([a-z0-9_-]+)\s+<<'EOF'\n([\s\S]*)\nEOF$/i);
if (diaryLog) {
  if (norm(diaryLog[1]) !== norm(path.join(SKILL, 'scripts/diary.cjs'))) refuse('running a script other than the diary');
  try {
    JSON.parse(diaryLog[4]);
  } catch {
    refuse('a diary entry that is not one JSON object');
  }
  process.exit(0);
}

if (command.includes('\n')) refuse('more than one command in one call');
const w = words(command);
if (!w) refuse('pipes, chained commands, redirects or shell tricks');
if (!w.length) refuse('an empty command');

if (w[0] === 'node') {
  const script = w[1] ? norm(w[1]) : '';
  if (script === norm(path.join(SKILL, 'scripts/diary.cjs')) && ['init', 'status'].includes(w[3])) process.exit(0);
  if (script === norm(path.join(SKILL, 'scripts/inbox.cjs')) && w.length === 4) process.exit(0);
  refuse('running scripts other than your diary and inbox');
}

if (w[0] !== 'playwright-cli') refuse(`running "${w[0]}"`);

const session = w[1] || '';
if (!/^-s=sim-[a-z0-9-]+$/.test(session)) refuse('a browser command without your own sim- session');
const action = w[2] || '';
if (!BROWSER_ACTIONS.has(action)) refuse(`the browser command "${action}"`);

if (action === 'open') {
  const flags = w.slice(3).filter((a) => a.startsWith('--'));
  const config = flags.find((f) => f.startsWith('--config='));
  if (!config || norm(config.slice(9)) !== norm(path.join(SKILL, 'scripts/pw.config.json'))) refuse('opening the browser without the simulation settings');
  if (flags.some((f) => f !== config && f !== '--mobile')) refuse('extra browser settings');
}

if (action === 'goto' || action === 'open') {
  const url = w.slice(3).find((a) => /^https?:\/\//.test(a));
  if (action === 'goto' && !url) refuse('going to something that is not a web address');
  if (url && !seenUrls().has(url)) refuse(`going to an address you have not been shown (${url})`);
}

if (action === 'upload') {
  const assets = norm(path.join(SKILL, 'assets'));
  for (const f of w.slice(3)) {
    if (!norm(f).startsWith(assets + path.sep)) refuse('uploading a file that is not one of your own documents');
  }
}

process.exit(0);
