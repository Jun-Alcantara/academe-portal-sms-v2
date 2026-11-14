---
name: school-user-simulation
description: Run the "open a new school" user simulation on SMS v2. AI agents play a school admin, a registrar, a cashier, a teacher, three parents and a student, use the real app in a browser at human pace with no instructions, and keep patience and frustration diaries. Use when the user asks to run, repeat or re-run the user simulation, the usability test, or "simulate school users".
---

# School user simulation

AI agents role-play real people opening a brand-new school in SMS v2, start to finish, with no instructions on how the app works. The Super Admin is you: you create the school and send the invite. Everyone else is a simulated person in their own browser, with a fake email inbox, a patience score and a frustration level.

The point is the friction: where people get confused, where they repeat themselves, where they give up, and why.

## What is in this folder

| File | What it does |
| --- | --- |
| `scripts/workflow.js` | The simulation itself, run with the Workflow tool. Takes its settings from `args`. |
| `scripts/diary.cjs` | Each person's diary. Scores every action and tells them to stop when patience reaches 0. The point values live at the top of the file. |
| `scripts/inbox.cjs` | Each person's email inbox, read from the log mailer. |
| `scripts/pw.config.json` | Browser settings for `playwright-cli`: points every `*.sms-v2.test` address at this machine (so a new school needs no hosts-file entry) and accepts Herd's certificate. |
| `scripts/summarize.cjs` | Writes `summary.md` for a finished run. |
| `scripts/guard.cjs` | The enforcement. Runs before every tool call a simulated person makes and refuses anything a normal person at a browser could not do. Lets every other caller through untouched. |
| `scripts/check-rules.cjs` | A second net after the run: looks through the agents' transcripts for shortcuts. |
| `../../agents/sim-user.md` | The agent type every simulated person runs as: only Bash and Read, with the guard attached as hooks that run only for this agent. |
| `assets/` | School logo and sample document scans (birth certificates, report cards, photos) the parents upload. |

Finished runs are kept in `.claude/simulation-runs/<date>-<label>/`.

## The people

| Person | Plays | Patience | Device |
| --- | --- | --- | --- |
| Maricel Santos, 52 | School admin and owner, not a "tech person" | 100 | Desktop |
| Joy Dela Cruz, 29 | Registrar | 100 | Desktop |
| Ramon Reyes, 45 | Cashier, distrusts software | 100 | Desktop |
| Liza Mendoza, 38 | Grade 3 adviser | 100 | Desktop |
| Lorna Villanueva, 34 | Mother, Kinder applicant, internet cafe | 40 | Desktop |
| Roberto Garcia, 41 | Father working in Dubai, Grade 3 applicant | 40 | Phone |
| Teresita Bautista, 67 | Grandmother and guardian, Grade 1 applicant | 40 | Desktop |
| Jasmine Torres, 12 | Student applying for herself, Grade 6 | 30 | Phone |

Patience resets at the start of each "day" (each session). Parents' frustration rises 1.5 times as fast as staff.

## The rounds

1. **Admin opens the school.** Day 1: Maricel accepts the invite and does setup. Day 2: she invites staff, enters fees, and tries to open admission and find the parents' link.
2. **Staff join and families apply** (in parallel). Staff accept their invites and look around. Families apply using the link Maricel found, or the school's address if she found none.
3. **Registrar decides.** Joy reviews the applications and enrolls those she accepts.
4. **Follow-ups** (in parallel). Families act on their emails, Ramon records payments, Liza looks for her class.

By default the run **stops after round 1 when Maricel could not open admission**, because nobody after her has anything new to test. Pass `continueIfBlocked: true` to run everyone anyway.

## The rules, and how they are enforced

Earlier runs showed that rules written in the prompt are only requests: agents piped page snapshots through `grep`, ran several browser commands at once, and wrote shell scripts to fill forms in bulk. So the rules are enforced, not asked for.

Every simulated person runs as the `sim-user` agent type (`.claude/agents/sim-user.md`). That agent only has the Bash and Read tools, and `scripts/guard.cjs` is attached to it as hooks. Because the hooks belong to that agent, they never run for the main session or any other agent. The guard also checks the agent type itself and lets anything else through, as a second safety.

Before each tool call, the guard allows exactly one of these, and refuses everything else:

| Allowed | Shape |
| --- | --- |
| One browser action | `playwright-cli -s=sim-<name> <action> [args]`, where the action is open, goto, snapshot, click, dblclick, fill, type, select, check, uncheck, hover, press, upload, drag, go-back, go-forward, reload, screenshot, find, tab-list, tab-select, tab-close, dialog-accept or dialog-dismiss |
| One diary entry | `node <skill>/scripts/diary.cjs <runDir> init\|status <person> ...`, or `log <person>` with a single `<<'EOF'` JSON block |
| One inbox check | `node <skill>/scripts/inbox.cjs <runDir> <email>` |
| Looking at the screen | Read on a screenshot or snapshot file in `.playwright-cli/` |

On top of that:

- No pipes, `&&`, `;`, redirects, loops, `$(...)` or a second line. Quoted text inside a `fill` is fine.
- `open` must use this skill's `pw.config.json` (with `--mobile` allowed). `goto` and `open` only go to addresses the person has already been shown. After each call, the guard's `post` step remembers every address that appeared in an email, a page or a snapshot, in `<runDir>/seen-urls.txt`.
- `upload` only accepts files from `assets/`.
- `eval`, `run-code`, `close`, `list` and other browser commands are refused.

Each refusal goes to `<runDir>/guard.log` with the reason and the call, and the person is told to do what a normal person would instead. The guard reads the current run folder from `.claude/simulation-runs/ACTIVE`.

The other rules (read the page before acting, type one field at a time, stay in character) stay in the prompt, and `check-rules.cjs` looks for slips afterwards.

The diary's event words cost patience: `repetitive` −2, `unclear` −5, `hard_to_read` −3, `hunting` −3, `surprise` −4, `error` −8, `broken_promise` −10 (a button that does not do what it says), `smooth` 0. At patience 0 they stop and report. There is a safety limit of 300 actions per session.

**Changing the guard:** test it by piping sample hook input into it, for example `{"agent_type":"sim-user","tool_name":"Bash","tool_input":{"command":"ls"}}` into `node guard.cjs pre`. An empty output means allowed; a JSON `deny` means refused. A new or renamed agent file only takes effect after Claude Code restarts, and project agent hooks only run once the folder is trusted.

## How to run it

Explain each step to the user in plain words as you go (see their CLAUDE.md). Ask before starting the workflow: which model (default Sonnet), and whether to continue past a blocked admin.

All commands below are for this Windows machine with Herd. `php` only works from PowerShell here, not from Bash. On WSL or Mac, read `SCHOOL_BASE_DOMAIN` from `.env` and use `http://{subdomain}.localhost:8000` addresses instead.

### 1. Pick a fresh school

Every run needs a new school, so earlier runs never get in the way. Pick a name, a web address (subdomain) and an email domain that are not taken. Check with Boost's `database-query`: `SELECT name, subdomain FROM schools`. Past runs used `bagongpagasa`, `bagongumaga` and `bagongliwanag`.

Make the run folder, e.g. `.claude/simulation-runs/2026-11-10-sonnet/`. Then tell the guard about it, and give it the one address the families are handed without seeing it on screen first (the school's own address):

```bash
echo "F:/Herd/sms-v2/.claude/simulation-runs/<run>" > .claude/simulation-runs/ACTIVE
echo "https://<subdomain>.sms-v2.test" > .claude/simulation-runs/<run>/seen-urls.txt
```

Before starting, check the guard is live: run a tiny workflow with one `sim-user` agent asked to run `ls`, and confirm it was refused and a line appeared in `guard.log`. If the Workflow tool says the agent type `sim-user` is not found, Claude Code needs a restart.

### 2. Get the app ready

- **Vite** must be running. Use `preview_start` with the `dev` configuration from `.claude/launch.json`. If pages come back blank with `ERR_CONNECTION_REFUSED` for port 5173, Vite is not running.
- **Mail to the log**, so the inboxes work. Back up `.env` to the run folder, then change only the mailer line. Use `sed` from Bash, never PowerShell's `Set-Content`, which adds a byte-order mark that breaks the first line of `.env`:

  ```bash
  cp .env .claude/simulation-runs/<run>/env.backup
  sed -i 's/^MAIL_MAILER=smtp\r\?$/MAIL_MAILER=log/' .env
  ```

  Then from PowerShell: `php artisan config:clear`.
- **Inbox start point**: write the current size of `storage/logs/laravel.log` to `<runDir>/log-offset.txt`, so only this run's emails show:

  ```bash
  stat -c %s storage/logs/laravel.log > .claude/simulation-runs/<run>/log-offset.txt
  ```

### 3. Create the school as Super Admin

Use `playwright-cli` with this skill's browser config:

```bash
playwright-cli -s=superadmin open --config=.claude/skills/school-user-simulation/scripts/pw.config.json https://admin.sms-v2.test/login
```

Sign in with `SUPER_ADMIN_EMAIL` and `SUPER_ADMIN_PASSWORD` from `.env`, open **Create a school**, fill in the name, web address, prefix and `maricel.santos@<emailDomain>`, upload `assets/school-logo.png` (click **Upload image**, then `playwright-cli -s=superadmin upload <path>`), and create it. Confirm the invite arrived:

```bash
node .claude/skills/school-user-simulation/scripts/inbox.cjs <runDir> maricel.santos@<emailDomain>
```

Close the Super Admin browser afterwards. Close any `sim-*` browsers left from an earlier run (`playwright-cli list`).

### 4. Run the workflow

Call the Workflow tool with `scriptPath` set to this skill's `scripts/workflow.js` and `args` like:

```json
{
  "skillDir": "F:/Herd/sms-v2/.claude/skills/school-user-simulation",
  "runDir": "F:/Herd/sms-v2/.claude/simulation-runs/2026-11-10-sonnet",
  "model": "sonnet",
  "schoolUrl": "https://bagongliwanag.sms-v2.test",
  "schoolName": "Bagong Liwanag Learning Academy",
  "emailDomain": "bagongliwanag.test",
  "continueIfBlocked": false
}
```

Use forward slashes in every path. Expect 30 to 60 minutes when everyone runs.

**While it runs**, the user may ask for a preview. Read the latest lines of `<runDir>/<person>.diary.jsonl`: each line has the screen, the action, the events, patience and frustration, and the person's thought. Only Maricel has a diary until round 2 starts.

### 5. Afterwards

1. Copy the workflow's `journal.jsonl` (in the Transcript dir the Workflow tool printed) into the run folder, along with a copy of `scripts/workflow.js` as it was run.
2. `node .claude/skills/school-user-simulation/scripts/summarize.cjs <runDir> "<one line: model, school, how it ended>"`
3. `node .claude/skills/school-user-simulation/scripts/check-rules.cjs <transcriptDir> <runDir>`, then read each hit before calling it a real break.
4. Put the mail settings back: copy `<runDir>/env.backup` over `.env`, then `php artisan config:clear` from PowerShell. Check `MAIL_MAILER=smtp`.
5. Close every `sim-*` browser, and delete `.claude/simulation-runs/ACTIVE`.
6. Read `<runDir>/guard.log`: every refused attempt is there. Many refusals from one person means they kept trying to cut corners, which is worth reporting next to their results.
7. Tell the user the results in small pieces. If they want a write-up, make an AI Joe document (not a ticket), like "User Simulation 1: Opening a New School (Feedback)".

## Things learned from earlier runs

- **Haiku** gave up early on long, repetitive screens and missed a link that opens in a new tab. **Sonnet without these rules** wrote shell scripts to fill forms in bulk, which no real admin can do. That is why the one-action-per-call rule and the diary exist.
- Herd only answers for addresses in the Windows hosts file. A new school's subdomain is not there, so the browser config maps `*.sms-v2.test` to this machine instead. `curl` needs `--resolve <host>:443:127.0.0.1` for the same reason.
- "Open the form parents see" on the Admission page opens in a new tab. Agents must use `tab-list` and `tab-select` to see it.
- The agents still get the project's CLAUDE.md loaded automatically. Their instructions tell them to ignore it.
- Scoring every repeated field at −2 makes long forms cost a lot quickly. Keep that in mind when reading where someone gave up, or change the numbers in `diary.cjs`.
- As of November 2026, every run so far stopped at fees: setting prices and due dates for every grade level and payment plan before admission can open.

## Not built yet

A second scenario that starts from a school already set up with fees, due dates and admission open, so staff and families can be tested even while the admin's setup is still blocked. It needs a way to prepare that school (through the screens or a seeder) before round 2.
