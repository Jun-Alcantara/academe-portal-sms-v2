# 2026-11-09-run3-sonnet-human

Sonnet, human-pace rules, school Bagong Liwanag. Stopped by hand after the school admin ran out of patience on Payment plans (Day 2); admission never opened.

`<person>.diary.jsonl` has one line per action: what they did, expected, what happened, events, patience and frustration before and after, and their thought. `journal.jsonl` holds the final reports. `summary.md` is this file.

## Final reports

| Person | Outcome | Gave up | Patience | Frustration | Actions | Ease /10 | Confidence /5 | Why they stopped |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| Maricel Santos | finished | false | 28 | 9 | 57 | 5 | 4 | The system showed 'Bagong Liwanag Learning Academy is now open. Welcome.' and a dashboard. The school counted as set up. |
| Maricel Santos | partly | true | 0 | 10 | 65 | 3 | 4 | Patience hit 0 while typing the 10th month name of the Monthly payment plan on Payment plans. The Monthly plan was never saved, no prices were entered, and admission was never opened. |
| Lorna Villanueva | not_finished | false | 21 | 6 | 1 | 1 | 5 | The link from the school's Facebook page opens only a Sign in page. There is no Apply, Register, Enrol or Forgot password link, so a parent has no way to start an application. |
| Jasmine Torres | not_finished | true | 8 | 7.5 | 2 | 1 | 4 | The link from Facebook opens only a sign-in page for Bagong Liwanag Learning Academy. There is no apply, enroll or sign-up button, so there was nothing to click and I had no password. Patience hit 8/30 after two actions. |
| Teresita Bautista | not_finished | false | 9 | 10 | 3 | 1 | 4 | I could not find any way to apply. The link from Facebook led only to a sign-in page. Patience was at 9/40 and frustration at 10/10, so I stopped before it ran out completely. |
| Roberto Garcia | not_finished | false | 12 | 9 | 2 | 1 | 5 | Dead end: the school link opens only a sign-in page with no way to apply, register or create an account. I had no other address or link to try, so there was nothing further I could do as a parent without guessing. |
| Joy Dela Cruz | finished | false | 95 | 1 | 6 | 9 | 5 | Goal done: I got in and found both places. |
| Liza Mendoza | partly | false | 65 | 8 | 7 | 3 | 4 | I got in, but there is nothing to find. The only page is a Welcome screen, so I stopped and would go back to the directress. |
| Ramon Reyes | partly | false | 76 | 6 | 18 | 6 | 4 | I got in and found where to collect payments, but I found no page showing tuition, misc or payment options, and no students to look at. Nothing on screen told me whether this was missing data or missing permission. |

## jasmine

### Day 1: applying (patience starts at 30)

- #1 **start**: opened link. surprise. Patience 30 → 26, frustration 1.5. _"Why is it a login page? I just want to apply."_
- #2 **Sign in page**: read the page. unclear, broken_promise, hunting. Patience 26 → 8, frustration 7.5. _"I don't have a password. Where do I apply? Nothing here says enroll."_

Ended at action #2 on **Sign in page**: patience 8, frustration 7.5.

## joy

### Day 1: getting in (patience starts at 100)

- #6 **Students in 2027-2028**: clicked Students in menu. unclear. Patience 100 → 95, frustration 1. _"So enrolling seems to start from approving an application, then giving a section. I cannot enroll a walk-in directly here; no button visible. Not deciding anything now. Good enough to report."_

Ended at action #6 on **Students in 2027-2028**: patience 95, frustration 1.

### Day 2: review and enroll (patience starts at 100)

- #2 **Applications**: clicked Applicants in menu. surprise. Patience 100 → 96, frustration 1. _"Task said families may have applied. Maybe the page is old since the browser stayed open. I will reload."_
- #3 **Applications**: reloaded the page. surprise. Patience 96 → 92, frustration 2. _"Maybe no one applied, or a Filters setting hides them. I will check the Filters and my email."_

Ended at action #4 on **Inbox**: patience 92, frustration 2.

## liza

### Day 1: getting in (patience starts at 100)

- #5 **Dashboard**: account created, landed on dashboard, read the page. surprise, hunting, unclear. Patience 100 → 88, frustration 3. _"Where is my class? Only Welcome and one menu item. Let me try my name at the top in case there is more."_
- #6 **Dashboard, name menu**: clicked my name at top. hunting, unclear. Patience 88 → 80, frustration 5. _"Nothing here either. I will tap Dashboard once to see if it is different."_
- #7 **Dashboard**: clicked Dashboard. broken_promise, unclear. Patience 80 → 65, frustration 8. _"There is nothing for a teacher here. I will tell Maam Maricel I cannot see my class."_

Ended at action #7 on **Dashboard**: patience 65, frustration 8.

## lorna

### Day 1: applying (patience starts at 40)

- #1 **Sign in page**: opened the Facebook link and read the page. unclear, surprise, broken_promise. Patience 40 → 21, frustration 6. _"Facebook said applications are open, but this wants a password I do not have. I am paying by the hour. Where do I apply?"_

Ended at action #1 on **Sign in page**: patience 21, frustration 6.

## maricel

### Day 1: invite and setup (patience starts at 100)

- #7 **Step 2 Starting point**: read options. unclear. Patience 100 → 95, frustration 1. _"Mine is a small school, no high school, but there is Nursery. I will pick PH K-12 and hope I can remove the extras and add Nursery."_
- #9 **Step 3 Terms**: read page. hard_to_read. Patience 95 → 92, frustration 1. _"Quarters is what I need. I do not use semesters, so I will remove that set to keep things clean."_
- #13 **Step 4 Grade levels**: read page. unclear, hard_to_read. Patience 92 → 84, frustration 2. _"I do not have high school, so I remove those two. Nursery has to go before Kinder; I will see how."_
- #18 **Step 4 Grade levels**: found remove button for Senior High. repetitive. Patience 84 → 82, frustration 2. _"Click remove."_
- #20 **Step 4 Grade levels**: looked for Kindergarten level box. hunting, unclear. Patience 82 → 74, frustration 4. _"Lowest goes at the top, so Nursery first. I will change this one to Nursery."_
- #24 **Step 5 School year**: read page. unclear. Patience 74 → 69, frustration 3.5. _"Name first: 2027-2028."_
- #26 **Step 5 School year**: clicked Runs from box. hunting. Patience 69 → 66, frustration 4. _"I will try tapping the year to jump instead of clicking Next seven times."_
- #32 **Calendar popup**: tapped year again for the end date. repetitive. Patience 66 → 64, frustration 3. _"Pick 2028."_
- #33 **Calendar popup**: picked 2028. repetitive. Patience 64 → 62, frustration 4. _"Now month March."_
- #34 **Calendar popup**: opened month list. repetitive. Patience 62 → 60, frustration 5. _"Click March."_
- #35 **Calendar popup**: picked March. repetitive. Patience 60 → 58, frustration 6. _"Now find the 31."_
- #37 **Step 5 School year**: range chosen. surprise, smooth. Patience 58 → 54, frustration 6. _"The quarters were done for me. That saves work. Save and continue. Reaching the dates was a lot of clicking though."_
- #43 **Step 6 Sections**: typed Ilang-Ilang. repetitive. Patience 54 → 52, frustration 4.5. _"Grade 1 - Rizal."_
- #44 **Step 6 Sections**: added Grade 1 row. repetitive. Patience 52 → 50, frustration 5.5. _"Type Rizal."_
- #45 **Step 6 Sections**: typed Rizal. repetitive. Patience 50 → 48, frustration 6.5. _"Grade 2 - Bonifacio."_
- #46 **Step 6 Sections**: added Grade 2 row, looked for the box. repetitive. Patience 48 → 46, frustration 7.5. _"Type Bonifacio."_
- #47 **Step 6 Sections**: typed Bonifacio. repetitive. Patience 46 → 44, frustration 8.5. _"Same thing again and again, three clicks per section. Grade 3 - Mabini."_
- #48 **Step 6 Sections**: added Grade 3 row, found box. repetitive. Patience 44 → 42, frustration 9.5. _"Type Mabini."_
- #49 **Step 6 Sections**: typed Mabini. repetitive. Patience 42 → 40, frustration 10. _"I am tired of this. Three more to go: Luna, Silang, Aguinaldo."_
- #50 **Step 6 Sections**: added Grade 4 row, found box. repetitive. Patience 40 → 38, frustration 10. _"Luna."_
- #51 **Step 6 Sections**: typed Luna. repetitive. Patience 38 → 36, frustration 10. _"Grade 5 next."_
- #52 **Step 6 Sections**: added Grade 5 row, found box. repetitive. Patience 36 → 34, frustration 10. _"Silang."_
- #53 **Step 6 Sections**: typed Silang. repetitive. Patience 34 → 32, frustration 10. _"Last one, Grade 6."_
- #54 **Step 6 Sections**: added Grade 6 row, found box. repetitive. Patience 32 → 30, frustration 10. _"Aguinaldo, the last."_
- #55 **Step 6 Sections**: typed Aguinaldo. repetitive. Patience 30 → 28, frustration 10. _"All nine done. Save and continue."_

Ended at action #57 on **Dashboard**: patience 28, frustration 9.

### Day 2: staff, fees, admission (patience starts at 100)

- #7 **Joy's page**: read page, no invite-another button here; going to Staff list. hunting. Patience 100 → 97, frustration 1. _"No 'invite another' button. I'll click Staff."_
- #14 **Ramon's page**: read result. repetitive. Patience 97 → 95, frustration 1. _"Works, same as before. Back to Staff to do Liza."_
- #16 **Invite staff**: empty form open for Liza. repetitive. Patience 95 → 93, frustration 1.5. _"Third time doing the same entries."_
- #17 **Invite staff**: typed Liza's name. repetitive. Patience 93 → 91, frustration 2.5. _"Email."_
- #18 **Invite staff**: typed Liza's email. repetitive. Patience 91 → 89, frustration 3.5. _"Teacher."_
- #19 **Invite staff**: ticked Teacher. repetitive. Patience 89 → 87, frustration 4.5. _"Send."_
- #22 **Fee items**: opened Fee items. unclear, hard_to_read. Patience 87 → 79, frustration 5.5. _"So fee names here, prices somewhere else called Schedule of fees? A bit confusing. 'Groups' - not sure what. I will add Tuition first."_
- #23 **Fee items**: clicked Add a fee item. unclear. Patience 79 → 74, frustration 6.5. _"Fine. Type Tuition. 'Options' is not needed, it says leave empty."_
- #27 **Fee items**: added third blank form. repetitive. Patience 74 → 72, frustration 6. _"Books."_
- #28 **Fee items**: typed Books. repetitive. Patience 72 → 70, frustration 7. _"One more: Registration fee."_
- #29 **Fee items**: added fourth blank form. repetitive. Patience 70 → 68, frustration 8. _"Registration fee."_
- #30 **Fee items**: typed Registration fee. repetitive. Patience 68 → 66, frustration 9. _"Now Save 4 new."_
- #31 **Fee items**: clicked Save 4 new. repetitive, unclear. Patience 66 → 59, frustration 10. _"Names are in but where do I put PHP 28,000? Intro said Schedule of fees. Payment plans might be for monthly/quarterly. Check Payment plans first."_
- #33 **Payment plans**: opened new payment plan form. unclear, hard_to_read. Patience 59 → 51, frustration 10. _"So for Monthly I must type 10 payment names by hand? Ugh. Cash first: name 'Cash in full'."_
- #40 **Payment plans**: typed 2nd quarter. repetitive. Patience 51 → 49, frustration 8. _"Add third."_
- #41 **Payment plans**: added third payment row. repetitive. Patience 49 → 47, frustration 9. _"3rd quarter."_
- #42 **Payment plans**: typed 3rd quarter. repetitive. Patience 47 → 45, frustration 10. _"One more row."_
- #43 **Payment plans**: added fourth payment row. repetitive. Patience 45 → 43, frustration 10. _"4th quarter."_
- #44 **Payment plans**: typed 4th quarter. repetitive. Patience 43 → 41, frustration 10. _"Save these two first before the monthly one, which will need 10 rows."_
- #45 **Payment plans**: clicked Save 2 new. unclear. Patience 41 → 36, frustration 10. _"I hope it is saved. Now the Monthly plan, ten payments. That is a lot of typing."_
- #48 **Payment plans**: typed July. repetitive. Patience 36 → 34, frustration 10. _"Add payment for August."_
- #49 **Payment plans**: added second row. repetitive. Patience 34 → 32, frustration 10. _"August."_
- #50 **Payment plans**: typed August. repetitive. Patience 32 → 30, frustration 10. _"8 more months to go. This is tiring."_
- #51 **Payment plans**: added third row. repetitive. Patience 30 → 28, frustration 10. _"September."_
- #52 **Payment plans**: typed September. repetitive. Patience 28 → 26, frustration 10. _"Seven more. And then I still have to enter prices on a different page and set due dates on another. I am running out of patience."_
- #53 **Payment plans**: added fourth row. repetitive. Patience 26 → 24, frustration 10. _"October."_
- #54 **Payment plans**: typed October. repetitive. Patience 24 → 22, frustration 10. _"Six more months. Continue."_
- #55 **Payment plans**: added fifth row. repetitive. Patience 22 → 20, frustration 10. _"November."_
- #56 **Payment plans**: typed November. repetitive. Patience 20 → 18, frustration 10. _"Five months to go. I keep typing month names; the school already told me the year has terms, and still nothing about prices."_
- #57 **Payment plans**: added sixth row. repetitive. Patience 18 → 16, frustration 10. _"December."_
- #58 **Payment plans**: typed December. repetitive. Patience 16 → 14, frustration 10. _"Four more. Keep going."_
- #59 **Payment plans**: added seventh row. repetitive. Patience 14 → 12, frustration 10. _"January."_
- #60 **Payment plans**: typed January. repetitive. Patience 12 → 10, frustration 10. _"Three more: Feb, March, April. Almost out of energy."_
- #61 **Payment plans**: added eighth row. repetitive. Patience 10 → 8, frustration 10. _"February."_
- #62 **Payment plans**: typed February. repetitive. Patience 8 → 6, frustration 10. _"Two more, then Save."_
- #63 **Payment plans**: added ninth row. repetitive. Patience 6 → 4, frustration 10. _"March."_
- #64 **Payment plans**: typed March. repetitive. Patience 4 → 2, frustration 10. _"One more: April. Then Save."_
- #65 **Payment plans**: added tenth row. repetitive. Patience 2 → 0, frustration 10. _"April, then Save, and I am nearly done with my patience."_

Ended at action #65 on **Payment plans**: patience 0, frustration 10.

## ramon

### Day 1: getting in (patience starts at 100)

- #11 **Collect payment menu**: opened Extra charges submenu. hunting, unclear. Patience 100 → 92, frustration 2. _"Extra charges is for extras, not tuition. Let me try the Payments link."_
- #13 **Payments**: read page. hunting, unclear. Patience 92 → 84, frustration 4. _"Still cannot find where tuition and misc are listed. Maybe it shows up when I choose a student on Collect payment. Going back there."_
- #18 **Collect payment**: searched for a. hunting, unclear. Patience 84 → 76, frustration 6. _"I cannot check the fees as far as I can see. Maybe my account is not allowed to see them, but nothing tells me that. I will report back to the directress."_

Ended at action #18 on **Collect payment**: patience 76, frustration 6.

## roberto

### Day 1: applying (patience starts at 40)

- #1 **Sign in page**: opened the Facebook link and read the page. unclear, broken_promise, surprise. Patience 40 → 21, frustration 6. _"Facebook said applications are open, but this asks me to sign in. I have no account. Where do I apply?"_
- #2 **Email inbox**: checked inbox. unclear, surprise. Patience 21 → 12, frustration 9. _"Wrong school name, similar spelling. I did not apply anywhere yet. This does not help me."_

Ended at action #2 on **Email inbox**: patience 12, frustration 9.

## teresita

### Day 1: applying (patience starts at 40)

- #1 **start**: opened link from Facebook. surprise. Patience 40 → 36, frustration 1.5. _"Why a login page? I have no account. Let me read it."_
- #2 **Sign in page**: read the whole page. unclear, hunting, broken_promise. Patience 36 → 18, frustration 7.5. _"The Facebook post said applications are open but this only lets people with an account sign in. I have no account. Maybe the school emailed me something, let me check my inbox."_
- #3 **Email inbox**: checked inbox. unclear, surprise. Patience 18 → 9, frustration 10. _"This is a different school with a similar name. I do not want to use another school's link. I still do not know how to apply to Bagong Liwanag. I am worried and tired, I will stop."_

Ended at action #3 on **Email inbox**: patience 9, frustration 10.

