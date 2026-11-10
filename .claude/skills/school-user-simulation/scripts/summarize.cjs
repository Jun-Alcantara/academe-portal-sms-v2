// Turns a run's diaries and final reports into summary.md, for reading later.
//
// Usage: node summarize.cjs <runDir> ["<one-line description of the run>"]
//
// Reads <runDir>/<person>.diary.jsonl and, if present, <runDir>/journal.jsonl
// (the workflow's own record, copied in after the run).
const fs = require('fs');
const path = require('path');

const [runDir, description] = process.argv.slice(2);
if (!runDir) {
  console.log('Usage: node summarize.cjs <runDir> ["<description>"]');
  process.exit(1);
}

const read = (f) => fs.readFileSync(path.join(runDir, f), 'utf8').trim().split('\n').filter(Boolean).map((l) => JSON.parse(l));
const people = fs.readdirSync(runDir).filter((f) => f.endsWith('.diary.jsonl')).map((f) => f.split('.')[0]);

let out = `# ${path.basename(runDir)}\n\n${description ? description + '\n\n' : ''}`;
out += '`<person>.diary.jsonl` has one line per action: what they did, expected, what happened, events, patience and frustration before and after, and their thought. `journal.jsonl` holds the final reports. `summary.md` is this file.\n\n';

if (fs.existsSync(path.join(runDir, 'journal.jsonl'))) {
  const results = read('journal.jsonl').filter((e) => e.type === 'result' && e.result);
  out += '## Final reports\n\n| Person | Outcome | Gave up | Patience | Frustration | Actions | Ease /10 | Confidence /5 | Why they stopped |\n| --- | --- | --- | --- | --- | --- | --- | --- | --- |\n';
  for (const r of results) {
    const x = typeof r.result === 'string' ? JSON.parse(r.result) : r.result;
    if (!x || !x.persona) continue;
    const cell = (v) => String(v ?? '').replace(/\|/g, '/').replace(/\n/g, ' ');
    out += `| ${cell(x.persona.split(',')[0])} | ${cell(x.outcome)} | ${cell(x.gaveUp)} | ${cell(x.patienceEnd)} | ${cell(x.frustrationEnd)} | ${cell(x.totalActions)} | ${cell(x.easeRating)} | ${cell(x.confidence)} | ${cell(x.whyStopped)} |\n`;
  }
  out += '\n';
}

for (const p of people) {
  const lines = read(`${p}.diary.jsonl`);
  out += `## ${p}\n`;
  let lastOfSession = null;
  const flush = () => {
    if (lastOfSession) {
      out += `\nEnded at action #${lastOfSession.n} on **${lastOfSession.screen}**: patience ${lastOfSession.patienceAfter}, frustration ${lastOfSession.frustrationAfter}.\n`;
    }
  };
  for (const e of lines) {
    if (e.type === 'session') {
      flush();
      lastOfSession = null;
      out += `\n### ${e.session} (patience starts at ${e.patience})\n\n`;
      continue;
    }
    lastOfSession = e;
    const notable = e.events.some((ev) => ev !== 'smooth');
    if (notable) {
      out += `- #${e.n} **${e.screen}**: ${e.action}. ${e.events.join(', ')}. Patience ${e.patienceBefore} → ${e.patienceAfter}, frustration ${e.frustrationAfter}. _"${e.thought}"_\n`;
    }
  }
  flush();
  out += '\n';
}

fs.writeFileSync(path.join(runDir, 'summary.md'), out);
console.log(`Wrote ${path.join(runDir, 'summary.md')} (${people.length} people).`);
