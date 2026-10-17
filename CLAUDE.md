# SMS v2 — workspace notes

SMS v2 is a rebuild of a multi-school school management system (Academe Portal) for Philippine schools. We are still in **planning**; no v2 code exists yet.

- `v1/` is the old Laravel 8 system. Use it only to understand how things worked before. It has its own `CLAUDE.md`.
- All planning lives in **AI Joe** (project "SMS v2", already linked to this folder). Before doing anything, read the AI Joe document **"SMS v2 — Planning Handoff (for the next agent)"**. It explains how the user likes to work, the rules for writing the documents, and where to resume.
  - Decisions: "SMS v2 — Tech Stack & Architecture Decisions"
  - Status: "SMS v2 — Planning Tracker"

## Next step after planning: clickable prototype

Decided 2026-10-17. Before designing the database or writing real code, the user wants to **see the screens and click through the flows**, so each user story can be checked visually.

- Build a **clickable prototype**: real-looking screens with **fake data**. Nothing needs to work behind the screens; the goal is to see the general flow with UI.
- Build it in the real stack (**React + TypeScript + Tailwind + Preline UI**, via Inertia/Laravel or a plain Vite app) so screens can be reused later.
- Do it **one flow at a time**, starting with:
  1. Parent fills in the online admission form (picks school year, payment plan).
  2. Staff review and approve the applicant.
  3. Staff enroll the student (pick section; fees are created).
  4. Cashier records a payment.
- Follow the decisions document for every screen's fields and rules. When a screen shows a gap or a confusing step, raise it with the user and update the decisions document.
- Planning can continue alongside (Student records is still in progress), but the prototype is the next big piece of work.
