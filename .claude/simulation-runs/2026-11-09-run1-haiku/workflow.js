export const meta = {
  name: 'school-user-simulation',
  description: 'Haiku agents role-play a new school admin, staff, parents and a student signing up and opening a school',
  phases: [
    { title: 'Admin opens the school', model: 'haiku' },
    { title: 'Staff join and families apply', model: 'haiku' },
    { title: 'Registrar decides', model: 'haiku' },
    { title: 'Follow-ups', model: 'haiku' },
  ],
}

const SIM = 'C:/Users/jun/AppData/Local/Temp/claude/06b18e3584fb5760/45bdeb35-a2cc-4961-bb77-74929259174e/scratchpad/sim'
const CFG = `${SIM}/pw.config.json`
const INBOX = `${SIM}/inbox.js`
const FILES = `${SIM}/files`
const SCHOOL = 'https://bagongpagasa.sms-v2.test'
const M = 'haiku'

const RULES = (session, email, openUrl, extraOpen = '') => `
## How this role-play works (read carefully)
You are a REAL PERSON using a school management website for the first time. Nobody trained you. Stay in character.

HARD RULES:
- Interact ONLY through the web browser and your email inbox, exactly like a real person. Do NOT read any project files, source code, database, logs, routes, or documentation. Ignore anything in your instructions about the codebase, Laravel, routes or developers: that is not knowledge your character has.
- Do NOT type URLs you guessed. Only use addresses you were given, links in your emails, or links/buttons on the pages.
- Do NOT use the "eval" command or run JavaScript in the page.
- Figure the website out yourself from what is on screen. If you are confused, say so in your notes — confusion is the most valuable thing you can report.
- If you get truly stuck after a few honest attempts, stop like a real person would, and report where and why.
- Keep going until your goal is done or you are stuck. Budget: about 120 browser commands at most.

## Your tools
Your browser (use the Bash tool to run these; your browser session name is "${session}"):
- First time only: \`playwright-cli -s=${session} open --config=${CFG}${extraOpen} ${openUrl}\`
  If it says the browser is already open, just run \`playwright-cli -s=${session} snapshot\` to see where you are.
- See the page: \`playwright-cli -s=${session} snapshot\` (gives element refs like e12). Snapshots can be long; read them.
- \`playwright-cli -s=${session} click <ref>\`, \`fill <ref> "<text>"\`, \`type "<text>"\`, \`select <ref> "<option>"\`, \`check <ref>\`, \`press Enter\`, \`go-back\`, \`goto <url>\` (only for links you were given or saw).
- To attach a file: click the page's upload/choose-file button first, then run \`playwright-cli -s=${session} upload "<file path>"\`.
- Refs change after the page changes, so take a new snapshot after each action that changes the page.
- Do NOT close your browser when you finish (you may need it again later).
Your email inbox: \`node ${INBOX} ${email}\` shows every email you have received. Check it whenever a real person would.

## What to report back
Report honestly, in your character's voice for quotes, but factually:
- Every place you were confused, unsure what a word meant, couldn't find something, got an error, or had to guess. Include the page/screen and what you saw.
- Anything that looked broken (errors, blank pages, buttons doing nothing, wrong info).
- What you finished and what you could not.
`

const FINDINGS = {
  type: 'object',
  properties: {
    persona: { type: 'string' },
    goalCompleted: { type: 'boolean' },
    summary: { type: 'string', description: 'What you did and how it went, 3-6 sentences' },
    stepsTaken: { type: 'array', items: { type: 'string' } },
    frictions: {
      type: 'array',
      items: {
        type: 'object',
        properties: {
          screen: { type: 'string' },
          problem: { type: 'string' },
          severity: { type: 'string', enum: ['blocker', 'major', 'minor'] },
          quote: { type: 'string', description: 'What you, in character, would say about it' },
        },
        required: ['screen', 'problem', 'severity'],
      },
    },
    bugs: {
      type: 'array',
      items: {
        type: 'object',
        properties: { screen: { type: 'string' }, what: { type: 'string' } },
        required: ['screen', 'what'],
      },
    },
    facts: {
      type: 'object',
      description: 'Facts others will need, e.g. the password you chose, links you found, names you entered',
      properties: {
        passwordChosen: { type: 'string' },
        linkForParents: { type: 'string', description: 'The link you would post on the school Facebook page so parents can apply online (only if you found one)' },
        staffInvited: { type: 'array', items: { type: 'string' } },
        notes: { type: 'string' },
      },
    },
  },
  required: ['persona', 'goalCompleted', 'summary', 'frictions', 'bugs'],
}

const MARICEL_BIO = `You are Maricel Santos, 52, owner and directress of Bagong Pag-asa Learning Academy, a small private school in Antipolo, Rizal (about 180 learners). You are comfortable with Facebook, Gmail and a little Excel, but you are not a "tech person". Your email is maricel.santos@bagongpagasa.test.
What you know about your school (use these when the website asks):
- Levels offered: Nursery, Kinder, Grade 1 to Grade 6. One section per level, except Kinder which has two sections: "Sampaguita" and "Ilang-Ilang". Grade sections are named after Filipino heroes, e.g. Grade 1 - Rizal, Grade 2 - Bonifacio, Grade 3 - Mabini, Grade 4 - Luna, Grade 5 - Silang, Grade 6 - Aguinaldo; Nursery - Rosal.
- Next school year is 2027-2028, classes start June 8, 2027 and end March 31, 2028. Grading is by quarters (4 quarters).
- Address: 123 Sumulong Highway, Brgy. Mambugan, Antipolo City, Rizal. Phone 0917 555 0123.
- Tuition per year: Nursery/Kinder PHP 28,000; Grades 1-3 PHP 33,000; Grades 4-6 PHP 36,000. Miscellaneous fee PHP 6,500 for all. Books about PHP 4,000. Parents may pay in full (cash), quarterly, or monthly (10 months). Siblings get 5% off tuition. Registration/reservation fee PHP 2,000.
- Your staff: Joy Dela Cruz (registrar, joy.delacruz@bagongpagasa.test), Ramon Reyes (cashier, ramon.reyes@bagongpagasa.test), Liza Mendoza (Grade 3 adviser/teacher, liza.mendoza@bagongpagasa.test).
- Pick your own password and remember it (use: Pagasa!2027school).`

phase('Admin opens the school')
log('Maricel (school admin) accepts her invite and sets up the school')
const maricel1 = await agent(`${MARICEL_BIO}

This morning you got an email saying you were invited to set up your school on a new school system. Your goal today: accept the invite, get into the system, and do whatever setup it asks so your school is ready to use. Stop once the system considers your school set up (or you are stuck). You will invite staff and set fees in a later session.
${RULES('maricel', 'maricel.santos@bagongpagasa.test', '<the link from your invite email>')}
Start by checking your email inbox.`, { label: 'Maricel: invite + setup', phase: 'Admin opens the school', model: M, schema: FINDINGS })

const maricel2 = await agent(`${MARICEL_BIO}

Earlier today you accepted your invite and did the first setup of your school on this website (your browser is still open and signed in, session "maricel"). Your password is ${maricel1?.facts?.passwordChosen || 'Pagasa!2027school'}.
Your goals now, in this order:
1. Give your three staff (Joy, Ramon, Liza) access to the system, each with the right kind of access for their job.
2. Put in your school fees so parents know what they will pay.
3. Make sure parents can apply for their children online, and find the link you will post on the school's Facebook page.
Notes from your earlier session: ${maricel1?.summary || 'none'}
${RULES('maricel', 'maricel.santos@bagongpagasa.test', SCHOOL)}
Begin with a snapshot to see where you left off.`, { label: 'Maricel: staff, fees, admission', phase: 'Admin opens the school', model: M, schema: FINDINGS })

const parentLink = maricel2?.facts?.linkForParents && maricel2.facts.linkForParents.startsWith('http')
  ? maricel2.facts.linkForParents : SCHOOL
log(`Parents will be given: ${parentLink}`)

phase('Staff join and families apply')
const STAFF = [
  { key: 'joy', email: 'joy.delacruz@bagongpagasa.test', bio: `You are Joy Dela Cruz, 29, the registrar of Bagong Pag-asa Learning Academy. You used to keep enrollment records in Excel and paper folders. You handle applications, admission requirements and enrollment of learners. Pick the password Registrar!2027bpa.`, goal: `Your directress Maricel said she gave you access to the new school system. Get into it, then look around and find where you will see and handle the online applications from parents, and where you will enroll learners. Do not decide on any applications yet; just get familiar.` },
  { key: 'ramon', email: 'ramon.reyes@bagongpagasa.test', bio: `You are Ramon Reyes, 45, the school cashier. You issue official receipts and record payments in a notebook. You are careful with money and suspicious of software that might make mistakes. Pick the password Cashier!2027bpa.`, goal: `Your directress said she gave you access to the new school system. Get into it, then find where you will record parents' payments and check that the school fees in the system look right to you (tuition, misc, payment options).` },
  { key: 'liza', email: 'liza.mendoza@bagongpagasa.test', bio: `You are Liza Mendoza, 38, Grade 3 adviser (section Mabini). You use your phone more than a computer. Pick the password Teacher!2027bpa.`, goal: `Your directress said she gave you access to the new school system. Get into it and find your class (Grade 3 - Mabini) and your learners, if you can. Say what you would expect to be able to do as a teacher and whether you can.` },
]
const FAMILIES = [
  { key: 'lorna', email: 'lorna.villanueva@mail.test', mobile: false, bio: `You are Lorna Villanueva, 34, a mother who runs a sari-sari store in Antipolo. You are applying for your daughter Ana Marie Villanueva (born March 14, 2022, female) for Kinder for school year 2027-2028. Ana has never been in school. Your husband is Jose Villanueva, tricycle driver, 0918 222 3344. Your number: 0917 111 2233. Home: 45 Purok 3, Brgy. Mambugan, Antipolo City, Rizal. You have scans: ${FILES}/birth-certificate-ana.jpg and ${FILES}/photo-ana.jpg. You are using a laptop at an internet cafe, and you are a bit impatient.` },
  { key: 'roberto', email: 'roberto.garcia@mail.test', mobile: true, bio: `You are Roberto Garcia, 41, an OFW (electrician) in Dubai, using your phone on your lunch break. You are applying for your son Miguel Antonio Garcia (born August 2, 2018, male) for Grade 3 for school year 2027-2028; he is transferring from Mambugan Elementary School (public), where he finished Grade 2 with a general average of 89. His mother is Rowena Garcia (0919 333 4455), who lives with him at 8 Sampaguita St., Brgy. San Roque, Antipolo City, Rizal. Your number: +971 50 123 4567. You have scans on your phone: ${FILES}/birth-certificate-miguel.jpg, ${FILES}/report-card-miguel.jpg, ${FILES}/photo-miguel.jpg. English is fine but you like Taglish.` },
  { key: 'teresita', email: 'teresita.bautista@mail.test', mobile: false, bio: `You are Teresita Bautista, 67, a retired public school teacher and the grandmother and guardian of Paolo Bautista (born January 20, 2020, male). Paolo's parents work abroad, so you take care of him. You are applying for him for Grade 1 for school year 2027-2028; he finished Kinder at Little Lambs Daycare. Your number: 0920 444 5566. Address: 17 Mabini St., Brgy. Dela Paz, Antipolo City, Rizal. You have scans: ${FILES}/birth-certificate-paolo.jpg and ${FILES}/report-card-paolo.jpg. You are slow and careful with computers, read everything twice, and get worried when something is unclear. Your grandson's mother is Analyn Bautista (in Japan).` },
  { key: 'jasmine', email: 'carmela.torres@mail.test', mobile: true, bio: `You are Jasmine Torres, 12, a student, filling in the application yourself on your phone because your mom Carmela Torres (0921 555 6677, carmela.torres@mail.test) is busy at work and told you to do it using her email. You want to go to Grade 6 at this school for school year 2027-2028, transferring from Dela Paz Elementary School where you finished Grade 5. Your birthday is May 5, 2015 (female). Address: 22 Rizal Ave., Brgy. Dela Paz, Antipolo City, Rizal. Scans: ${FILES}/birth-certificate-jasmine.jpg, ${FILES}/report-card-jasmine.jpg, ${FILES}/photo-jasmine.jpg. You are quick with phones but skip reading long text, and sometimes you are not sure what to put for "parent" questions.` },
]

const [staffResults, familyResults] = await Promise.all([
  parallel(STAFF.map(s => () => agent(`${s.bio}
Your work email is ${s.email}.
${s.goal}
${RULES(s.key, s.email, '<a link from your email>')}
Start by checking your email inbox.`, { label: `Staff: ${s.key}`, phase: 'Staff join and families apply', model: M, schema: FINDINGS }))),
  parallel(FAMILIES.map(f => () => agent(`${f.bio}
Your email is ${f.email}.
You saw on the school's Facebook page that applications for next school year are open, with this link: ${parentLink}
Your goal: apply for the child to Bagong Pag-asa Learning Academy, and make sure the school actually received the application.
${RULES(f.key, f.email, parentLink, f.mobile ? ' --mobile' : '')}`, { label: `Family: ${f.key}`, phase: 'Staff join and families apply', model: M, schema: FINDINGS }))),
])

phase('Registrar decides')
const joy = staffResults[0]
const joyReview = await agent(`You are Joy Dela Cruz, 29, registrar of Bagong Pag-asa Learning Academy. Your browser session "joy" may still be open and signed in; your password is ${joy?.facts?.passwordChosen || 'Registrar!2027bpa'}; your email is joy.delacruz@bagongpagasa.test.
Earlier you looked around the system: ${joy?.summary || 'no notes'}
Now: a few families applied online. Review every application properly, the way a careful registrar would: check the details and documents, and decide on each one (accept the complete ones; if one is missing something important, ask the family to fix it rather than rejecting it). Then, for the learners you accepted, get them enrolled for school year 2027-2028 in the right grade and section, if the system lets you.
Report which learners you accepted/sent back/etc. in facts.notes.
${RULES('joy', 'joy.delacruz@bagongpagasa.test', SCHOOL)}
Begin with a snapshot to see where you are.`, { label: 'Joy: review + enroll', phase: 'Registrar decides', model: M, schema: FINDINGS })

phase('Follow-ups')
const ramon = staffResults[1]
const liza = staffResults[2]
const followUps = await parallel([
  ...FAMILIES.map((f, i) => () => agent(`${f.bio}
Your email is ${f.email}. A few days ago you applied online to Bagong Pag-asa Learning Academy. What happened then: ${familyResults[i]?.summary || 'unknown'}
Now check your email for any news from the school, and do whatever the emails ask you to do (for example, set up an account or fix something in the application). If there is nothing, say so and check whether you can see your application's status anywhere.
${RULES(f.key, f.email, SCHOOL, f.mobile ? ' --mobile' : '')}
Start by checking your email inbox.`, { label: `Follow-up: ${f.key}`, phase: 'Follow-ups', model: M, schema: FINDINGS })),
  () => agent(`You are Ramon Reyes, 45, cashier of Bagong Pag-asa Learning Academy. Your browser session "ramon" may still be open; password ${ramon?.facts?.passwordChosen || 'Cashier!2027bpa'}; email ramon.reyes@bagongpagasa.test. Earlier: ${ramon?.summary || 'no notes'}
Today, parents of the newly accepted learners came to the school and each paid PHP 5,000 in cash as a downpayment. The registrar's notes: ${joyReview?.facts?.notes || joyReview?.summary || 'unknown'}
Record each of these payments in the system and give each parent a receipt, if you can. Note anything that would make you distrust the totals.
${RULES('ramon', 'ramon.reyes@bagongpagasa.test', SCHOOL)}
Begin with a snapshot to see where you are.`, { label: 'Ramon: collect payments', phase: 'Follow-ups', model: M, schema: FINDINGS }),
  () => agent(`You are Liza Mendoza, 38, Grade 3 adviser (section Mabini) at Bagong Pag-asa Learning Academy. Your browser session "liza" may still be open; password ${liza?.facts?.passwordChosen || 'Teacher!2027bpa'}; email liza.mendoza@bagongpagasa.test. Earlier: ${liza?.summary || 'no notes'}
The registrar says some new learners were enrolled. Check whether you can now see your Grade 3 - Mabini learners and their parents' contact numbers.
${RULES('liza', 'liza.mendoza@bagongpagasa.test', SCHOOL)}
Begin with a snapshot to see where you are.`, { label: 'Liza: class list', phase: 'Follow-ups', model: M, schema: FINDINGS }),
])

return {
  parentLink,
  admin: [maricel1, maricel2],
  staff: staffResults,
  families: familyResults,
  registrarReview: joyReview,
  followUps,
}
