---
name: school-user-simulation
description: Run the "open a new school" user simulation on SMS v2. AI agents play a school admin, a registrar, a cashier, a teacher, a guardian and a student, use the real app in a browser at human pace with no instructions, and keep patience and frustration diaries. Use when the user asks to run, repeat or re-run the user simulation, the usability test, or "simulate school users".
---

# School user simulation

The simulation lives outside this repository, in **`F:\Herd\sms-simulation`**, so the people in it can never pick up anything about the code. Each person is a separate `claude -p` run started from their own empty folder, with no CLAUDE.md, memory, skills, MCP servers or git. They only get their role file and the shared "how you use the website" sheet.

You are the Super Admin: you create the school, which sends Maricel her invite. Everyone else is simulated.

## What is where

| Path in `F:\Herd\sms-simulation` | What it is |
| --- | --- |
| `roles/<person>.md` | Who each person is, what they know, their goal per day. The user reads and edits these. |
| `kit/how-you-work.md` | The browser, diary and email rules every person gets. |
| `kit/people.json` | Each person's email, starting patience, staff or family, phone or computer. |
| `kit/guard.cjs` | Checks every call a person makes. One browser action, diary line or email check per call; a diary line after every action; only addresses they were shown; nothing after patience hits 0; the page seen only as screenshots. Refusals go to `guard.log`. |
| `kit/diary.cjs` | Scores patience and frustration from the events each person logs. Tune the numbers here. |
| `kit/prepare.cjs`, `simulate.cjs`, `finish.cjs` | Before, during and after a run. |
| `runs/<run>/` | Everything from one run. |

## How to run it

Explain each step to the user in plain words as you go, in small pieces (see their CLAUDE.md). Ask before starting which model to use (default Sonnet).

1. **Pick a school that does not exist yet.** Check with Boost's `database-query`: `SELECT name, subdomain FROM schools`. Past runs used `bagongpagasa`, `bagongumaga`, `bagongliwanag`.
2. **Vite must be running**: `preview_start` with the `dev` configuration.
3. **Prepare:**
   ```bash
   node F:/Herd/sms-simulation/kit/prepare.cjs <subdomain> "<School name>" sonnet
   ```
   It makes the run folder, switches the app's mail to the log (backing up `.env`), and prints what to type next.
4. **Create the school as Super Admin** with `playwright-cli`, using the kit's browser settings:
   ```bash
   playwright-cli -s=superadmin open --config=F:/Herd/sms-simulation/kit/pw.config.json https://admin.sms-v2.test/login
   ```
   Sign in with `SUPER_ADMIN_EMAIL` and `SUPER_ADMIN_PASSWORD` from `.env`. Create the school with the name, web address and admin email that `prepare` printed, and upload the logo it names. Check Maricel's invite arrived with the inbox command it printed, then close the `superadmin` browser.
5. **Start everyone**, in the background (it takes 30 to 90 minutes):
   ```bash
   node F:/Herd/sms-simulation/kit/simulate.cjs <runDir>
   ```
   It runs Maricel's two days, stops if admission is not open, then the staff and families. `--start-at <step>` resumes from a step; `--continue-if-closed` keeps going without admission.
6. **While it runs**, `<runDir>/progress.log` says who is on, and `<runDir>/<person>.diary.jsonl` has every action with its thought, patience and frustration.
7. **Afterwards:**
   ```bash
   node F:/Herd/sms-simulation/kit/finish.cjs <runDir>
   ```
   It puts the mail settings back, closes the browsers, and writes `summary.md` and `rule-check.md`. Read `guard.log` too: many refusals from one person means they kept trying to cut corners.
8. **Tell the user the results in small pieces.** If they want a write-up, make an AI Joe document, not a ticket.

## Things learned from earlier runs

- **People see the page only as a screenshot**, the way a person sees a screen. They click by position (`mousemove <x> <y>`, `mousedown`, `mouseup`) and type with `type` and `press`. `snapshot`, `find`, `click <ref>`, `fill` and the rest are refused. A snapshot's text is not what is on screen: a date box lists `2027-06-08` where the screen shows `06/08/2027`, and people who read snapshots kept typing dates in the wrong order. Their screenshot is always `homes/<person>/.playwright-cli/screen.png`; that and `zoom.png` beside it are the only files they may open. Staff at a computer get a 1440 by 900 screen (`kit/pw.config.json`, at twice the pixel density); phone users get the emulated phone (`kit/pw.mobile.json` with `--mobile`). To read small or faint text they can lean in with `node kit/zoom.cjs <runDir> <person> <x> <y>`, which saves the quarter of the screen around that spot, twice as big and sharp, to `zoom.png`; it is only looking, so it needs no diary line.

- Agents started as subagents of this session still see CLAUDE.md, memory, git status and the MCP tool list, even with `omitClaudeMd`. That is why each person is its own `claude -p` run from an empty folder.
- Herd only answers for addresses in the Windows hosts file, so the kit's browser settings map `*.sms-v2.test` to this machine. `curl` needs `--resolve <host>:443:127.0.0.1` for the same reason.
- "Open the form parents see" on the Admission page opens in a new tab.
- As of November 2026, every run stopped at fees: setting prices and due dates for every grade level and payment plan before admission can open. The school's sign-in page also has no link to apply.
- The records of the first three runs are in `.claude/simulation-runs/` in this repository.
