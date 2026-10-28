# SMS v2 · workspace notes

SMS v2 is a rebuild of Academe Portal, a multi-school school management system for Philippine schools. The base application now exists and runs; feature work is just starting.

## Use Laravel Boost

This project runs the **Laravel Boost MCP server** (`laravel-boost`, registered in `.mcp.json`). Reach for its tools first:

| Instead of | Use |
| ---------- | --- |
| Guessing a Laravel-ecosystem API, or reading docs for the wrong version | `search-docs`, which reads the docs for the versions actually installed here |
| Raw SQL in tinker, or opening migration files to work out a table | `database-schema`, `database-query` |
| Typing a URL by hand | `get-absolute-url` |
| Guessing why a page misbehaves | `browser-logs` |

The generated Boost rules sit at the bottom of this file, below the `===` line. **Do not hand-edit them.** Run `php artisan boost:update` instead. Everything above that line is ours.

If the `laravel-boost` tools are missing from your session, say so rather than quietly working around them. The server is registered per project and only appears after the session is restarted and the server approved.

## Where the thinking lives

All planning lives in **AI Joe** (project "SMS v2", already linked to this folder).

| Document | What it holds |
| -------- | ------------- |
| Tech Stack & Architecture Decisions | Every decided rule, field and flow. The source of truth. |
| Planning Tracker | Which topics are settled and which are still open |
| Planning Handoff (for the next agent) | How the user likes to work, and where to resume |

**Read the decisions document before building any feature.** When a screen or rule turns out to be unclear or contradictory, raise it with the user and update that document. Never invent the answer and move on.

Those documents are written to stand alone: they explain every design in full, with no references to v1.

## How work is tracked

Work lives on the AI Joe kanban board **"SMS v2"**, flowing `To Do → In Progress → For Testing → Done`.

- Every piece of work gets a ticket before it gets code.
- A ticket has three separate bodies, kept apart: `description` (plain language, no framework vocabulary, because it is for whoever decides this gets built), `technicalNotes` (for whoever builds it; paths relative to the project root), `acceptanceCriteria` (a checklist of outcomes a reviewer can see without reading code).
- Report back on the card: what you built, what you actually checked, and what you could not check.

## The stack

Laravel 13 · Inertia 3 · React 19 with TypeScript · Tailwind 4 · Preline UI 4 · MySQL · spatie/laravel-permission with its teams feature on, `school_id` as the team key.

Repository: `Jun-Alcantara/academe-portal-sms-v2`, private.

### Every address hangs off one base domain

`SCHOOL_BASE_DOMAIN` in `.env`, read only through `config/schools.php`. Nothing else in the codebase may know a host.

**How the app is served depends on the machine**, and each machine's `.env` already says which. Read `SCHOOL_BASE_DOMAIN` there, or use Boost's `get-absolute-url`, before opening a page. Never assume one setup.

| Who | Windows (Herd, `SCHOOL_BASE_DOMAIN=sms-v2.test`) | WSL or Mac (`php artisan serve`, `SCHOOL_BASE_DOMAIN=localhost:8000`) |
| --- | --- | --- |
| Super Admin | `https://admin.sms-v2.test` | `http://admin.localhost:8000` |
| A school | `https://{subdomain}.sms-v2.test` | `http://{subdomain}.localhost:8000` |
| Component showcase | `https://sms-v2.test/component-showcase` | `http://localhost:8000/component-showcase` |

On Windows, Herd serves PHP with nothing to start; Vite still has to be running (`npm run dev`), and the address it is on is written to `public/hot`. On WSL or Mac, both `php artisan serve` (port 8000) and `npm run dev` have to be running. On Windows, port 8000 may belong to another project running in WSL, so a 404 there is not this app.

On the WSL or Mac setup, browsers resolve `*.localhost` themselves, so a school created a moment ago is reachable with nothing to install. Two consequences worth knowing before debugging anything:

- **The first visit to a new subdomain is slow** while the name is looked up, then instant. Not the app.
- **Each address keeps its own session locally**, because browsers refuse a cookie scoped to `.localhost`. Production shares one session across every subdomain, which is why school membership is re-checked on every request in `EnsureUserBelongsToSchool`. That production behaviour can only be exercised in a test, not by hand; see `tests/Feature/SchoolAccessTest.php` and README → Web addresses.

`ResolveSchool` must keep running before `auth`. It is prepended to the middleware priority list in `bootstrap/app.php`, against the **contract** `AuthenticatesRequests`, not Laravel's concrete `Authenticate` class. Naming the class there fails silently.

### Preline needs re-initialising after every page change

Preline's dropdowns, modals and the rest are plain JavaScript, not React. Inertia swaps pages without a full reload, so Preline never sees the new markup and those components silently stop working after the first visit. `resources/js/app.tsx` calls `window.HSStaticMethods.autoInit()` on every navigation to keep them alive. If a Preline component works on first load but not after clicking a link, that listener is where to look.

## The v1 folder

`v1/` is the old Laravel 8 system, kept for **reference only**. Read it to understand how something worked before; never change it. It is its own git repository and is excluded from this one.

## The component showcase is the design reference

**Every screen is built from what is on the component showcase** (`/component-showcase` on the base domain; see the address table above). The shared components live in `resources/js/components/ui/`, and that page shows all of them working, in each of their states.

- Before building a screen, look at what already exists there and reuse it.
- If a screen needs something the set does not have, add it to `components/ui/` **and** to the showcase first, then use it. A component that is not on the showcase is treated as unfinished.
- Never style a screen with one-off colours. Use the named colours (`bg-primary`, `text-foreground`, `bg-card`, `border-border` and the rest) so everything follows the chosen scheme and flips correctly in dark mode. A fixed Tailwind colour such as `bg-gray-50` will stay light when the rest of the page goes dark.
- **SMS v2 is set to the Ocean scheme.** It is set on the `<html>` element in
  `resources/views/app.blade.php`, and the Inertia loading bar in `resources/js/app.tsx`
  is set to Ocean's primary to match. Those two places are what a scheme change touches.
- The light/dark and scheme switches on that page are for trying a look. The choice lasts for that visit only. Changing how SMS v2 actually looks is a code change.
- The route is registered only outside production, so the page 404s on a live site.

### Keep every component small

One component does one job. The showcase only works because each piece can be shown on its own, in every state, without dragging half a screen along with it, so a component that has grown into two stops being showable.

- **Aim for under 150 lines.** Most of the set sits between 16 and 139. Past that, look for the second component hiding inside.
- **More than about six props is usually two components.** The same goes for a prop that only matters when another prop is set.
- **Deeply nested JSX is the tell.** Three levels into one `return` and still going means the inner part wants its own name.
- **Variants belong in a lookup**, not a chain of ternaries in the markup. See the `variants` and `sizes` maps in `Button.tsx`.
- **Share a file only while the pieces are private to it.** `Card` and `Divider` sit together because nothing else pairs them. The moment something imports one on its own, it gets its own file.

`resources/js/components/ui/SearchableSelect.tsx` is the one that already breaks this, at 272 lines: the filtering, the keyboard handling and the panel markup are three jobs in one file. Split it when it next needs changing.

===

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.4. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain—don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.
- Activate the `deploying-to-cloud` skill whenever deploying to Laravel Cloud, configuring Cloud environments or resources, using the Cloud CLI, or troubleshooting Cloud deployments.

=== herd rules ===

# Laravel Herd

- The application is served by Laravel Herd at `https?://[kebab-case-project-dir].test`. Use the `get-absolute-url` tool to generate valid URLs. Never run commands to serve the site. It is always available.
- Use the `herd` CLI to manage services, PHP versions, and sites (e.g. `herd sites`, `herd services:start <service>`, `herd php:list`). Run `herd list` to discover all available commands.

=== inertia-laravel/core rules ===

# Inertia

- Inertia creates fully client-side rendered SPAs without modern SPA complexity, leveraging existing server-side patterns.
- Components live in `resources/js/pages` (unless specified in `vite.config.js`). Use `Inertia::render()` for server-side routing instead of Blade views.
- ALWAYS use `search-docs` tool for version-specific Inertia documentation and updated code examples.
- IMPORTANT: Activate `inertia-react-development` when working with Inertia client-side patterns.

# Inertia v3

- Use all Inertia features from v1, v2, and v3. Check the documentation before making changes to ensure the correct approach.
- New v3 features: standalone HTTP requests (`useHttp` hook), optimistic updates with automatic rollback, layout props (`useLayoutProps` hook), instant visits, simplified SSR via `@inertiajs/vite` plugin, custom exception handling for error pages.
- Carried over from v2: deferred props, infinite scroll, merging props, polling, prefetching, once props, flash data.
- When using deferred props, add an empty state with a pulsing or animated skeleton.
- Axios has been removed. Use the built-in XHR client with interceptors, or install Axios separately if needed.
- `Inertia::lazy()` / `LazyProp` has been removed. Use `Inertia::optional()` instead.
- Prop types (`Inertia::optional()`, `Inertia::defer()`, `Inertia::merge()`) work inside nested arrays with dot-notation paths.
- SSR works automatically in Vite dev mode with `@inertiajs/vite` - no separate Node.js server needed during development.
- Event renames: `invalid` is now `httpException`, `exception` is now `networkError`.
- `router.cancel()` replaced by `router.cancelAll()`.
- The `future` configuration namespace has been removed - all v2 future options are now always enabled.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== phpunit/core rules ===

# PHPUnit

- This project uses PHPUnit. Create tests with `php artisan make:test --phpunit {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/phpunit` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

=== inertia-react/core rules ===

# Inertia + React

- IMPORTANT: Activate `inertia-react-development` when working with Inertia React client-side patterns.

</laravel-boost-guidelines>
