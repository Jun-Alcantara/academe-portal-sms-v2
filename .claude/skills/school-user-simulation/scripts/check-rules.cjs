// Checks the simulated people's transcripts for shortcuts they were told not to take.
//
// Usage: node check-rules.cjs <workflowTranscriptDir> [<runDir>]
//
// <workflowTranscriptDir> is the "Transcript dir" the Workflow tool printed
// (it holds agent-*.jsonl and agent-*.meta.json). With <runDir>, the report is
// also written to <runDir>/rule-check.md.
const fs = require('fs');
const path = require('path');

const [dir, runDir] = process.argv.slice(2);
if (!dir) {
  console.log('Usage: node check-rules.cjs <workflowTranscriptDir> [<runDir>]');
  process.exit(1);
}

const CHECKS = [
  { name: 'more than one browser command in one call', test: (c) => (c.match(/playwright-cli/g) || []).length > 1 },
  { name: 'ran JavaScript in the page', test: (c) => /playwright-cli[^\n]*\beval\b/.test(c) },
  { name: 'loop or script file', test: (c) => /\b(for|while)\b[^\n]*\b(do|in)\b|\.sh\b|\.ps1\b|function\s+\w+\s*\(/.test(c) },
  { name: 'read project files, database or logs', test: (c) => /(\bcat|\bgrep|\brg|\bsed|\bhead|\btail|Get-Content)\b[^\n]*(app[\\/]|routes[\\/]|resources[\\/]|database[\\/]|config[\\/]|laravel\.log|\.env\b)|\bartisan\b|\bmysql\b/.test(c) },
  { name: 'searched a snapshot with text tools', test: (c) => /playwright-cli[^\n]*snapshot[^\n]*\|\s*(grep|rg|findstr|Select-String)|\.playwright-cli[\\/][^\n]*\.yml/.test(c) },
];

let report = '# Rule check\n\n';
let total = 0;

for (const f of fs.readdirSync(dir).filter((x) => /^agent-.*\.jsonl$/.test(x))) {
  const metaFile = path.join(dir, f.replace('.jsonl', '.meta.json'));
  const label = fs.existsSync(metaFile) ? JSON.parse(fs.readFileSync(metaFile, 'utf8')).description || f : f;
  const breaks = [];
  let calls = 0;
  for (const line of fs.readFileSync(path.join(dir, f), 'utf8').split('\n')) {
    if (!line.trim()) continue;
    let rec;
    try {
      rec = JSON.parse(line);
    } catch {
      continue;
    }
    const content = rec?.message?.content;
    if (rec.type !== 'assistant' || !Array.isArray(content)) continue;
    for (const block of content) {
      if (block.type !== 'tool_use') continue;
      const cmd = block.input?.command;
      // Looking at a screenshot of the page is looking at the screen, which is allowed.
      const isScreenshot = block.name === 'Read' && /\.playwright-cli[\\/].*\.(png|jpe?g)$/i.test(block.input?.file_path || '');
      if (!isScreenshot && (block.name === 'Read' || block.name === 'Grep' || block.name === 'Glob')) {
        breaks.push({ rule: `used the ${block.name} tool`, cmd: JSON.stringify(block.input).slice(0, 200) });
        continue;
      }
      if (typeof cmd !== 'string') continue;
      calls += 1;
      // The diary heredoc is allowed alongside one browser command, so leave it out of the checks.
      const checked = cmd.replace(/<<'EOF'[\s\S]*?\nEOF/g, '');
      for (const c of CHECKS) {
        if (c.test(checked)) breaks.push({ rule: c.name, cmd: checked.slice(0, 200).replace(/\n/g, ' ⏎ ') });
      }
    }
  }
  total += breaks.length;
  report += `## ${label}\n\n${calls} shell calls, ${breaks.length} possible rule breaks.\n\n`;
  for (const b of breaks) report += `- ${b.rule}: \`${b.cmd}\`\n`;
  report += '\n';
}

report = report.replace('# Rule check\n\n', `# Rule check\n\n${total} possible rule breaks in total. These are pattern matches: read each one before calling it a real break.\n\n`);
if (runDir) {
  fs.writeFileSync(path.join(runDir, 'rule-check.md'), report);
}
console.log(report);
