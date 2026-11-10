// A simulated person's diary: keeps their patience and frustration, and one
// line per action, in <runDir>/<person>.diary.jsonl.
//
// Start of a session (a new "day" resets patience):
//   node diary.cjs <runDir> init <person> <startingPatience> <staff|parent> "<session label>"
// After every action, pipe one JSON object in on stdin:
//   node diary.cjs <runDir> log <person> <<'EOF'
//   {"goal":"..","screen":"..","action":"..","expected":"..","happened":"..","events":["unclear"],"thought":".."}
//   EOF
// Where you stand:
//   node diary.cjs <runDir> status <person>
//
// The scoring lives here, not with the agents, so every person is scored by
// the same rules. Change the numbers in EVENTS to re-tune a future run.
const fs = require('fs');
const path = require('path');

const EVENTS = {
  repetitive: { patience: -2, frustration: 1, means: 'had to do the same kind of thing again' },
  unclear: { patience: -5, frustration: 1, means: 'a word, label or message was unclear' },
  hard_to_read: { patience: -3, frustration: 0.5, means: 'text or layout hard to read or scan' },
  hunting: { patience: -3, frustration: 1, means: 'had to look around or go back to find something' },
  surprise: { patience: -4, frustration: 1, means: 'something happened that you did not expect' },
  error: { patience: -8, frustration: 2, means: 'an error message or a failure' },
  broken_promise: { patience: -10, frustration: 2, means: 'a button or link did not do what it said' },
  smooth: { patience: 0, frustration: -0.5, means: 'it worked as expected with no friction' },
};

// Parents get frustrated faster than staff.
const FRUSTRATION_MULTIPLIER = { staff: 1, parent: 1.5 };
const SAFETY_LIMIT = 300;

const [runDir, cmd, person, ...rest] = process.argv.slice(2);
if (!runDir || !cmd || !person) {
  console.log('Usage: node diary.cjs <runDir> init <person> <patience> <staff|parent> "<session>" | log <person> (JSON on stdin) | status <person>');
  process.exit(1);
}

fs.mkdirSync(runDir, { recursive: true });
const stateFile = path.join(runDir, `${person}.state.json`);
const diaryFile = path.join(runDir, `${person}.diary.jsonl`);
const now = () => new Date().toISOString();
const load = () => JSON.parse(fs.readFileSync(stateFile, 'utf8'));
const save = (s) => fs.writeFileSync(stateFile, JSON.stringify(s, null, 2));
const clamp = (n, lo, hi) => Math.max(lo, Math.min(hi, n));

function statusLine(s) {
  let line = `Patience ${s.patience}/${s.start} · Frustration ${s.frustration}/10 · Actions this session ${s.actions}`;
  if (s.patience <= 0) {
    line += '\n>>> YOUR PATIENCE HAS RUN OUT. Stop using the website now, like a real person would. Write your final report: where you were, what you were trying to do, and why you gave up.';
  } else if (s.actions >= SAFETY_LIMIT) {
    line += `\n>>> Safety limit of ${SAFETY_LIMIT} actions reached. Stop now and write your final report.`;
  }
  return line;
}

if (cmd === 'init') {
  const [start, kind, session] = rest;
  const patience = parseInt(start, 10) || 100;
  const s = { person, kind: kind === 'parent' ? 'parent' : 'staff', session: session || '', start: patience, patience, frustration: 0, actions: 0, startedAt: now() };
  save(s);
  fs.appendFileSync(diaryFile, JSON.stringify({ type: 'session', at: s.startedAt, session: s.session, patience, frustration: 0 }) + '\n');
  console.log(`Diary started for ${person} (${s.session}).\n${statusLine(s)}`);
  console.log('\nEvent words you can use in "events": ' + Object.entries(EVENTS).map(([k, v]) => `${k} (${v.means})`).join('; '));
  process.exit(0);
}

if (!fs.existsSync(stateFile)) {
  console.log(`No diary for ${person} yet. Run: node diary.cjs ${runDir} init ${person} <patience> <staff|parent> "<session>"`);
  process.exit(1);
}

if (cmd === 'status') {
  console.log(statusLine(load()));
  process.exit(0);
}

if (cmd === 'log') {
  let entry;
  try {
    entry = JSON.parse(fs.readFileSync(0, 'utf8').trim());
  } catch (e) {
    console.log('Could not read that diary line. Send one JSON object, e.g. {"goal":"..","screen":"..","action":"..","expected":"..","happened":"..","events":["smooth"],"thought":".."}');
    process.exit(1);
  }
  const s = load();
  const given = Array.isArray(entry.events) ? entry.events : [];
  const events = given.filter((e) => EVENTS[e]);
  const unknown = given.filter((e) => !EVENTS[e]);
  const multiplier = FRUSTRATION_MULTIPLIER[s.kind] || 1;
  const before = { patience: s.patience, frustration: s.frustration };
  for (const e of events) {
    const { patience, frustration } = EVENTS[e];
    s.patience = Math.max(0, s.patience + patience);
    s.frustration = clamp(Math.round((s.frustration + frustration * (frustration > 0 ? multiplier : 1)) * 10) / 10, 0, 10);
  }
  s.actions += 1;
  save(s);
  fs.appendFileSync(
    diaryFile,
    JSON.stringify({
      type: 'action',
      at: now(),
      session: s.session,
      n: s.actions,
      goal: entry.goal || '',
      screen: entry.screen || '',
      action: entry.action || '',
      expected: entry.expected || '',
      happened: entry.happened || '',
      events,
      patienceBefore: before.patience,
      patienceAfter: s.patience,
      frustrationBefore: before.frustration,
      frustrationAfter: s.frustration,
      thought: entry.thought || '',
    }) + '\n',
  );
  if (unknown.length) console.log(`Ignored unknown event words: ${unknown.join(', ')}`);
  console.log(statusLine(s));
  process.exit(0);
}

console.log(`Unknown command ${cmd}`);
process.exit(1);
