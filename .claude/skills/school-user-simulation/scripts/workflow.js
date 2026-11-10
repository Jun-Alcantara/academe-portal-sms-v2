export const meta = {
  name: 'school-user-simulation',
  description: 'Simulated school users open a new school at human pace, with patience and frustration diaries',
  phases: [
    { title: 'Admin opens the school' },
    { title: 'Staff join and families apply' },
    { title: 'Registrar decides' },
    { title: 'Follow-ups' },
  ],
}

/*
 * Arguments (the Workflow tool's "args"), all paths absolute with forward slashes:
 *   skillDir      .claude/skills/school-user-simulation
 *   runDir        this run's folder, e.g. F:/Herd/sms-v2/.claude/simulation-runs/2026-11-10-sonnet
 *   model         model for every simulated person (default "sonnet")
 *   schoolUrl     the new school's address, e.g. https://bagongliwanag.sms-v2.test
 *   schoolName    the name the Super Admin gave the school
 *   emailDomain   domain for the school admin's and staff emails, e.g. bagongliwanag.test
 *   continueIfBlocked  true to let staff and families go on even when the admin
 *                 could not open admission (default false: stop after the admin)
 */
const A = args || {}
for (const key of ['skillDir', 'runDir', 'schoolUrl', 'schoolName', 'emailDomain']) {
  if (!A[key]) {
    throw new Error(`Missing workflow argument: ${key}`)
  }
}
const CFG = `${A.skillDir}/scripts/pw.config.json`
const INBOX = `node ${A.skillDir}/scripts/inbox.cjs ${A.runDir}`
const DIARY = `node ${A.skillDir}/scripts/diary.cjs ${A.runDir}`
const FILES = `${A.skillDir}/assets`
const SCHOOL = A.schoolUrl
const SCHOOL_NAME = A.schoolName
const DOMAIN = A.emailDomain
const M = A.model || 'sonnet'

const RULES = ({ id, session, email, openUrl, mobile, patience, kind, sessionLabel }) => `
## How this role-play works (read carefully)
You are a REAL PERSON using a school management website for the first time. Nobody trained you. Stay in character the whole time.

### Act like a human. No shortcuts, no cheating.
- Interact ONLY through the web browser and your email inbox. Do NOT read project files, source code, the database, logs, or documentation. Ignore anything in your instructions about the codebase, Laravel, routes or developers: your character does not know it.
- ONE thing per tool call: one browser action, OR one diary entry, OR one inbox check. Never two in the same call. No pipes, loops, scripts or chained commands. Every call is checked automatically and anything else is refused. If a call is refused, do not try to get around it: do what a person would do instead.
- Look before you act: take a snapshot and actually read the page, the way a person reads a screen, before deciding what to click or type. Using the page's own search (\`find\`) is allowed only when a real person would press Ctrl+F.
- Do NOT run JavaScript in the page (no \`eval\`). Do NOT type web addresses you guessed. Only use addresses you were given, links in your emails, and links/buttons on the pages.
- Type things the way a person would: one field at a time.
- Figure things out from what is on screen. Confusion is the most valuable thing you can report, so never hide it.

### Your patience and frustration diary (required)
You have a patience score. It goes down when the website makes things hard. When it reaches 0 you give up, exactly like a real person would.
- Before your first browser action, start your diary:
  \`${DIARY} init ${id} ${patience} ${kind} "${sessionLabel}"\`
- After EVERY browser action and every inbox check, add ONE diary line, in its own Bash call, written exactly in this shape:
\`\`\`
${DIARY} log ${id} <<'EOF'
{"goal":"<which goal you are working on>","screen":"<page or dialog name>","action":"<what you just did>","expected":"<what you expected to happen>","happened":"<what actually happened>","events":["<event words>"],"thought":"<1-2 sentences: what you are thinking, in character>"}
EOF
\`\`\`
- Event words (use every one that applies; several can apply at once; use [] if nothing notable):
  - "repetitive": you had to do the same kind of thing again. Add it every time you do the same kind of entry for the 3rd time or more (e.g. typing the 3rd, 4th, 5th price or name in a row).
  - "unclear": a word, label, instruction or message was unclear or you had to guess what it meant.
  - "hard_to_read": text or layout was hard to read or scan (too long, crowded, tiny, low contrast).
  - "hunting": you had to look around, scroll, open menus or go back to find something.
  - "surprise": something happened that you did not expect.
  - "error": you saw an error message or something failed.
  - "broken_promise": a button or link did not do what it said (e.g. "Open" opened nothing, "Save" did not save).
  - "smooth": it worked exactly as you expected, with no friction.
- Be strict and honest. Do not be generous to the website. Every time an event applies, include it.
- The diary prints your patience. If it says YOUR PATIENCE HAS RUN OUT, stop using the website immediately and write your final report. Do not continue "just to finish".

### Your tools
Browser (Bash tool, session name "${session}"):
- First time only: \`playwright-cli -s=${session} open --config=${CFG}${mobile ? ' --mobile' : ''} ${openUrl}\`
  If it says the browser is already open, run \`playwright-cli -s=${session} snapshot\` to see where you are.
- \`playwright-cli -s=${session} snapshot\` shows the page with element refs like e12. Refs change after the page changes, so snapshot again after each change.
- \`click <ref>\`, \`fill <ref> "<text>"\`, \`type "<text>"\`, \`select <ref> "<option>"\`, \`check <ref>\`, \`press Enter\`, \`go-back\`, \`goto <url>\` (only for links you were given or saw), \`tab-list\` / \`tab-select <n>\` if a new tab opens.
- To attach a file: click the page's upload/choose-file button, then \`playwright-cli -s=${session} upload "<file path>"\`.
- Do NOT close your browser when you finish.
Email inbox: \`${INBOX} ${email}\`. Check it whenever a real person would.

### Final report
When you finish, get stuck, or run out of patience, report honestly and factually (quotes in your character's voice).
`

const FINDINGS = {
  type: 'object',
  properties: {
    persona: { type: 'string' },
    outcome: { type: 'string', enum: ['finished', 'partly', 'not_finished'] },
    gaveUp: { type: 'boolean', description: 'true if your patience ran out' },
    gaveUpAt: { type: 'string', description: 'If you gave up or stopped: the screen and what you were trying to do at that moment' },
    whyStopped: { type: 'string' },
    patienceEnd: { type: 'number' },
    frustrationEnd: { type: 'number' },
    totalActions: { type: 'number' },
    actionsPerGoal: {
      type: 'array',
      items: {
        type: 'object',
        properties: { goal: { type: 'string' }, actions: { type: 'number' }, done: { type: 'boolean' } },
        required: ['goal', 'actions', 'done'],
      },
    },
    wrongTurns: { type: 'number', description: 'How many times you went the wrong way and had to go back' },
    errorsSeen: { type: 'number' },
    easeRating: { type: 'number', description: '1 (very hard) to 10 (very easy): how easy was this overall' },
    confidence: { type: 'number', description: '1 (not sure at all) to 5 (completely sure) that you did things right' },
    summary: { type: 'string', description: 'What you did and how it went, 3-6 sentences' },
    biggestFrustrations: {
      type: 'array',
      items: {
        type: 'object',
        properties: {
          screen: { type: 'string' },
          problem: { type: 'string' },
          severity: { type: 'string', enum: ['blocker', 'major', 'minor'] },
          quote: { type: 'string' },
        },
        required: ['screen', 'problem', 'severity'],
      },
    },
    uiFeedback: { type: 'array', items: { type: 'string' }, description: 'Concrete feedback on screens, wording and layout' },
    bugs: {
      type: 'array',
      items: { type: 'object', properties: { screen: { type: 'string' }, what: { type: 'string' } }, required: ['screen', 'what'] },
    },
    ruleBreaks: { type: 'array', items: { type: 'string' }, description: 'Be honest: any time you broke a role-play rule' },
    facts: {
      type: 'object',
      properties: {
        passwordChosen: { type: 'string' },
        linkForParents: { type: 'string', description: 'The link you would post on the school Facebook page so parents can apply (only if you found one)' },
        admissionOpen: { type: 'boolean', description: 'School admin only: true if the website now says online admission is open to parents' },
        notes: { type: 'string' },
      },
    },
  },
  required: ['persona', 'outcome', 'gaveUp', 'whyStopped', 'patienceEnd', 'frustrationEnd', 'totalActions', 'easeRating', 'confidence', 'summary', 'biggestFrustrations', 'uiFeedback', 'bugs', 'ruleBreaks'],
}

const MARICEL_BIO = `You are Maricel Santos, 52, owner and directress of ${SCHOOL_NAME}, a small private school in Antipolo, Rizal (about 180 learners). You are comfortable with Facebook, Gmail and a little Excel, but you are not a "tech person". Your email is maricel.santos@${DOMAIN}.
What you know about your school (use these when the website asks):
- Levels offered: Nursery, Kinder, Grade 1 to Grade 6. One section per level, except Kinder which has two sections: "Sampaguita" and "Ilang-Ilang". Grade sections are named after Filipino heroes: Grade 1 - Rizal, Grade 2 - Bonifacio, Grade 3 - Mabini, Grade 4 - Luna, Grade 5 - Silang, Grade 6 - Aguinaldo; Nursery - Rosal.
- Next school year is 2027-2028, classes start June 8, 2027 and end March 31, 2028. Grading is by quarters (4 quarters).
- Address: 123 Sumulong Highway, Brgy. Mambugan, Antipolo City, Rizal. Phone 0917 555 0123.
- Tuition per year: Nursery/Kinder PHP 28,000; Grades 1-3 PHP 33,000; Grades 4-6 PHP 36,000. Miscellaneous fee PHP 6,500 for all. Books about PHP 4,000. Parents may pay in full (cash), quarterly, or monthly (10 months, July to April). Siblings get 5% off tuition. Registration/reservation fee PHP 2,000.
- Your staff: Joy Dela Cruz (registrar, joy.delacruz@${DOMAIN}), Ramon Reyes (cashier, ramon.reyes@${DOMAIN}), Liza Mendoza (Grade 3 adviser/teacher, liza.mendoza@${DOMAIN}).
- Your password: SchoolAdmin!2027sim`

phase('Admin opens the school')
log('Maricel (school admin) accepts her invite and sets up the school')
const maricel1 = await agent(`${MARICEL_BIO}

This morning you got an email saying you were invited to set up your school on a new school system. Your goal today: accept the invite, get into the system, and do whatever setup it asks so your school is ready to use. Stop once the system considers your school set up, or you are stuck, or your patience runs out. You will invite staff and set fees in a later session.
${RULES({ id: 'maricel', session: 'sim-maricel', email: `maricel.santos@${DOMAIN}`, openUrl: '<the link from your invite email>', mobile: false, patience: 100, kind: 'staff', sessionLabel: 'Day 1: invite and setup' })}
Start your diary, then check your email inbox.`, { label: 'Maricel: invite + setup', phase: 'Admin opens the school', model: M, schema: FINDINGS, agentType: 'sim-user' })

const maricel2 = await agent(`${MARICEL_BIO}

Yesterday you accepted your invite and did the first setup of your school on this website. Your browser may still be open and signed in (session "sim-maricel"); if not, open ${SCHOOL} and sign in with your password.
How yesterday went: ${maricel1?.summary || 'no notes'}
Your goals today, in this order:
1. Give your three staff (Joy, Ramon, Liza) access to the system, each with the right kind of access for their job.
2. Put in your school fees so parents know what they will pay.
3. Make sure parents can apply for their children online, and find the link you will post on the school's Facebook page.
It is a new day, so your patience starts fresh.
${RULES({ id: 'maricel', session: 'sim-maricel', email: `maricel.santos@${DOMAIN}`, openUrl: SCHOOL, mobile: false, patience: 100, kind: 'staff', sessionLabel: 'Day 2: staff, fees, admission' })}
Start your diary, then take a snapshot to see where you left off.`, { label: 'Maricel: staff, fees, admission', phase: 'Admin opens the school', model: M, schema: FINDINGS, agentType: 'sim-user' })

const parentLink = maricel2?.facts?.linkForParents && maricel2.facts.linkForParents.startsWith('http')
  ? maricel2.facts.linkForParents : SCHOOL
log(`Parents will be given: ${parentLink}`)

if (!maricel2?.facts?.admissionOpen && !A.continueIfBlocked) {
  log('Admission is not open, so families have no form to reach. Stopping after the admin; pass continueIfBlocked: true to go on anyway.')
  return { stoppedEarly: 'admission not open', parentLink, admin: [maricel1, maricel2] }
}

phase('Staff join and families apply')
const STAFF = [
  { key: 'joy', email: `joy.delacruz@${DOMAIN}`, bio: `You are Joy Dela Cruz, 29, the registrar of ${SCHOOL_NAME}. You used to keep enrollment records in Excel and paper folders. You handle applications, admission requirements and enrollment of learners. Pick the password Registrar!2027sim.`, goal: `Your directress Maricel said she gave you access to the new school system. Get into it, then look around and find where you will see and handle the online applications from parents, and where you will enroll learners. Do not decide on any applications yet; just get familiar.` },
  { key: 'ramon', email: `ramon.reyes@${DOMAIN}`, bio: `You are Ramon Reyes, 45, the school cashier. You issue official receipts and record payments in a notebook. You are careful with money and suspicious of software that might make mistakes. Pick the password Cashier!2027sim.`, goal: `Your directress said she gave you access to the new school system. Get into it, then find where you will record parents' payments and check that the school fees in the system look right to you (tuition, misc, payment options).` },
  { key: 'liza', email: `liza.mendoza@${DOMAIN}`, bio: `You are Liza Mendoza, 38, Grade 3 adviser (section Mabini). You use your phone more than a computer. Pick the password Teacher!2027sim.`, goal: `Your directress said she gave you access to the new school system. Get into it and find your class (Grade 3 - Mabini) and your learners, if you can. Say what you would expect to be able to do as a teacher and whether you can.` },
]
const FAMILIES = [
  { key: 'lorna', email: 'lorna.villanueva@mail.test', mobile: false, patience: 40, bio: `You are Lorna Villanueva, 34, a mother who runs a sari-sari store in Antipolo. You are applying for your daughter Ana Marie Villanueva (born March 14, 2022, female) for Kinder for school year 2027-2028. Ana has never been in school. Your husband is Jose Villanueva, tricycle driver, 0918 222 3344. Your number: 0917 111 2233. Home: 45 Purok 3, Brgy. Mambugan, Antipolo City, Rizal. You have scans: ${FILES}/birth-certificate-ana.jpg and ${FILES}/photo-ana.jpg. You are using a laptop at an internet cafe, paying by the hour, and you are a bit impatient.` },
  { key: 'roberto', email: 'roberto.garcia@mail.test', mobile: true, patience: 40, bio: `You are Roberto Garcia, 41, an OFW (electrician) in Dubai, using your phone on your 30-minute lunch break. You are applying for your son Miguel Antonio Garcia (born August 2, 2018, male) for Grade 3 for school year 2027-2028; he is transferring from Mambugan Elementary School (public), where he finished Grade 2 with a general average of 89. His mother is Rowena Garcia (0919 333 4455), who lives with him at 8 Sampaguita St., Brgy. San Roque, Antipolo City, Rizal. Your number: +971 50 123 4567. You have scans on your phone: ${FILES}/birth-certificate-miguel.jpg, ${FILES}/report-card-miguel.jpg, ${FILES}/photo-miguel.jpg. English is fine but you like Taglish.` },
  { key: 'teresita', email: 'teresita.bautista@mail.test', mobile: false, patience: 40, bio: `You are Teresita Bautista, 67, a retired public school teacher and the grandmother and guardian of Paolo Bautista (born January 20, 2020, male). Paolo's parents work abroad, so you take care of him. You are applying for him for Grade 1 for school year 2027-2028; he finished Kinder at Little Lambs Daycare. Your number: 0920 444 5566. Address: 17 Mabini St., Brgy. Dela Paz, Antipolo City, Rizal. You have scans: ${FILES}/birth-certificate-paolo.jpg and ${FILES}/report-card-paolo.jpg. You are slow and careful with computers, read everything twice, and get worried when something is unclear. Paolo's mother is Analyn Bautista (in Japan).` },
  { key: 'jasmine', email: 'carmela.torres@mail.test', mobile: true, patience: 30, bio: `You are Jasmine Torres, 12, a student, filling in the application yourself on your phone because your mom Carmela Torres (0921 555 6677, carmela.torres@mail.test) is busy at work and told you to do it using her email. You want to go to Grade 6 at this school for school year 2027-2028, transferring from Dela Paz Elementary School where you finished Grade 5. Your birthday is May 5, 2015 (female). Address: 22 Rizal Ave., Brgy. Dela Paz, Antipolo City, Rizal. Scans: ${FILES}/birth-certificate-jasmine.jpg, ${FILES}/report-card-jasmine.jpg, ${FILES}/photo-jasmine.jpg. You are quick with phones but skip reading long text, get bored fast, and sometimes you are not sure what to put for "parent" questions.` },
]

const [staffResults, familyResults] = await Promise.all([
  parallel(STAFF.map(s => () => agent(`${s.bio}
Your work email is ${s.email}.
${s.goal}
${RULES({ id: s.key, session: `sim-${s.key}`, email: s.email, openUrl: '<a link from your email>', mobile: false, patience: 100, kind: 'staff', sessionLabel: 'Day 1: getting in' })}
Start your diary, then check your email inbox.`, { label: `Staff: ${s.key}`, phase: 'Staff join and families apply', model: M, schema: FINDINGS, agentType: 'sim-user' }))),
  parallel(FAMILIES.map(f => () => agent(`${f.bio}
Your email is ${f.email}.
You saw on the school's Facebook page that applications for next school year are open, with this link: ${parentLink}
Your goal: apply for the child to ${SCHOOL_NAME}, and make sure the school actually received the application.
${RULES({ id: f.key, session: `sim-${f.key}`, email: f.email, openUrl: parentLink, mobile: f.mobile, patience: f.patience, kind: 'parent', sessionLabel: 'Day 1: applying' })}
Start your diary, then open the link.`, { label: `Family: ${f.key}`, phase: 'Staff join and families apply', model: M, schema: FINDINGS, agentType: 'sim-user' }))),
])

phase('Registrar decides')
const joy = staffResults[0]
const joyReview = await agent(`You are Joy Dela Cruz, 29, registrar of ${SCHOOL_NAME}. Your browser session "sim-joy" may still be open and signed in; your password is ${joy?.facts?.passwordChosen || 'Registrar!2027sim'}; your email is joy.delacruz@${DOMAIN}.
Last time you looked around the system: ${joy?.summary || 'no notes'}
Today: families may have applied online. Review every application properly, the way a careful registrar would: check the details and documents, and decide on each one (accept the complete ones; if one is missing something important, ask the family to fix it rather than rejecting it). Then, for the learners you accepted, get them enrolled for school year 2027-2028 in the right grade and section, if the system lets you.
Report which learners you accepted, sent back, etc. in facts.notes.
${RULES({ id: 'joy', session: 'sim-joy', email: `joy.delacruz@${DOMAIN}`, openUrl: SCHOOL, mobile: false, patience: 100, kind: 'staff', sessionLabel: 'Day 2: review and enroll' })}
Start your diary, then take a snapshot to see where you are.`, { label: 'Joy: review + enroll', phase: 'Registrar decides', model: M, schema: FINDINGS, agentType: 'sim-user' })

phase('Follow-ups')
const ramon = staffResults[1]
const liza = staffResults[2]
const followUps = await parallel([
  ...FAMILIES.map((f, i) => () => agent(`${f.bio}
Your email is ${f.email}. A few days ago you tried to apply online to ${SCHOOL_NAME}. What happened then: ${familyResults[i]?.summary || 'unknown'}
Now check your email for any news from the school, and do whatever the emails ask you to do (for example, set up an account or fix something in the application). If there is nothing, say so and check whether you can see your application's status anywhere. It is a new day, so your patience starts fresh.
${RULES({ id: f.key, session: `sim-${f.key}`, email: f.email, openUrl: SCHOOL, mobile: f.mobile, patience: f.patience, kind: 'parent', sessionLabel: 'Day 3: follow-up' })}
Start your diary, then check your email inbox.`, { label: `Follow-up: ${f.key}`, phase: 'Follow-ups', model: M, schema: FINDINGS, agentType: 'sim-user' })),
  () => agent(`You are Ramon Reyes, 45, cashier of ${SCHOOL_NAME}. Your browser session "sim-ramon" may still be open; password ${ramon?.facts?.passwordChosen || 'Cashier!2027sim'}; email ramon.reyes@${DOMAIN}. Last time: ${ramon?.summary || 'no notes'}
Today, parents of the newly accepted learners came to the school and each paid PHP 5,000 in cash as a downpayment. The registrar's notes: ${joyReview?.facts?.notes || joyReview?.summary || 'unknown'}
Record each of these payments in the system and give each parent a receipt, if you can. Note anything that would make you distrust the totals.
${RULES({ id: 'ramon', session: 'sim-ramon', email: `ramon.reyes@${DOMAIN}`, openUrl: SCHOOL, mobile: false, patience: 100, kind: 'staff', sessionLabel: 'Day 3: collect payments' })}
Start your diary, then take a snapshot to see where you are.`, { label: 'Ramon: collect payments', phase: 'Follow-ups', model: M, schema: FINDINGS, agentType: 'sim-user' }),
  () => agent(`You are Liza Mendoza, 38, Grade 3 adviser (section Mabini) at ${SCHOOL_NAME}. Your browser session "sim-liza" may still be open; password ${liza?.facts?.passwordChosen || 'Teacher!2027sim'}; email liza.mendoza@${DOMAIN}. Last time: ${liza?.summary || 'no notes'}
The registrar says some new learners were enrolled. Check whether you can now see your Grade 3 - Mabini learners and their parents' contact numbers.
${RULES({ id: 'liza', session: 'sim-liza', email: `liza.mendoza@${DOMAIN}`, openUrl: SCHOOL, mobile: false, patience: 100, kind: 'staff', sessionLabel: 'Day 3: class list' })}
Start your diary, then take a snapshot to see where you are.`, { label: 'Liza: class list', phase: 'Follow-ups', model: M, schema: FINDINGS, agentType: 'sim-user' }),
])

return {
  parentLink,
  admin: [maricel1, maricel2],
  staff: staffResults,
  families: familyResults,
  registrarReview: joyReview,
  followUps,
}
