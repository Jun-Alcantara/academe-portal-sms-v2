# SMS v2

A multi-school school management system (Academe Portal) for Philippine schools.

Every technical decision behind this app is written down in the AI Joe document
**"SMS v2 — Tech Stack & Architecture Decisions"**. Read it before changing
anything structural, and update it when a decision changes.

## Stack

| Layer               | Choice                    |
| ------------------- | ------------------------- |
| Backend             | Laravel 13                |
| Frontend bridge     | Inertia.js 3              |
| UI framework        | React 19 with TypeScript  |
| Styling             | Tailwind CSS 4            |
| Components          | Preline UI 4              |
| Database            | MySQL 8                   |
| Roles & permissions | spatie/laravel-permission |

## What you need

| Tool     | Version      | Notes |
| -------- | ------------ | ----- |
| PHP      | 8.3 or newer |       |
| Composer | 2.x          |       |
| Node.js  | 20 or newer  |       |
| MySQL    | 8.x          |       |

The app is served by `php artisan serve` on **port 8000**. Laravel Herd works
too, but nothing here depends on it — see *Web addresses* below, which is the
one part of the setup worth reading before you start.

## Install

1. **Get the code** and `cd` into it.

2. **Install the dependencies:**

   ```bash
   composer install
   npm install
   ```

3. **Create your env file and app key:**

   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. **Start MySQL** and create the database:

   ```sql
   CREATE DATABASE sms_v2 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

5. **Fill in your database details** in `.env`. They are already set to the
   usual local values except the password, which is yours to fill in:

   ```
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=sms_v2
   DB_USERNAME=root
   DB_PASSWORD=
   ```

6. **Create the tables:**

   ```bash
   php artisan migrate
   ```

7. **Link the storage folder** so uploaded files are reachable:

   ```bash
   php artisan storage:link
   ```

   Skip this and no school can be created at all — a school needs a logo, and
   the upload has nowhere to go.

8. **Create the first Super Admin.** Fill in `SUPER_ADMIN_NAME`,
   `SUPER_ADMIN_EMAIL` and `SUPER_ADMIN_PASSWORD` in `.env`, then:

   ```bash
   php artisan db:seed --class=SuperAdminSeeder
   ```

   There is no sign-up page anywhere in SMS v2, so this is the only way in.
   Running it twice is safe: an account with that email is left alone.

9. **Add the ready-made school setups:**

   ```bash
   php artisan db:seed --class=SetupTemplateSeeder
   ```

   These are what a school admin is offered on the second step of setup —
   "PH K-12" and anything the Super Admin adds later. Without them the only
   choice is to start from scratch and type out every grade level by hand.
   Running it twice is safe: a template that is already there is left alone,
   edits and all.

10. **Start the frontend build** and leave it running:

    ```bash
    npm run dev
    ```

11. **Start the app** in another terminal:

    ```bash
    php artisan serve
    ```

12. Open **http://admin.localhost:8000/login** and sign in as the Super Admin.

## Day-to-day commands

| Command               | What it does                                      |
| --------------------- | ------------------------------------------------- |
| `php artisan serve`   | Serve the app on port 8000 — keep it running      |
| `npm run dev`         | Vite dev server with hot reload — keep it running |
| `npm run build`       | Build the assets for production                   |
| `npm run types`       | Type-check the TypeScript, no output files        |
| `php artisan migrate` | Apply new migrations                              |
| `php artisan test`    | Run the test suite                                |

## Things worth knowing

### Web addresses

Every address hangs off one base domain, set by `SCHOOL_BASE_DOMAIN` in `.env`
and read only through `config/schools.php`. Nothing else in the codebase knows
a host, which is what makes moving between local and production a settings
change.

| Who | Where |
| --- | ----- |
| Super Admin | `http://admin.localhost:8000` |
| A school | `http://<its-subdomain>.localhost:8000` |
| The component showcase | `http://localhost:8000/component-showcase` |

**There is nothing to install and no hosts file to edit.** Browsers resolve
anything ending in `.localhost` to your own machine by themselves, so a school
created a minute ago is reachable straight away — which is exactly how it
behaves in production, where a wildcard DNS record does the same job.

Two things will catch you out:

- **The first visit to a new subdomain is slow**, sometimes several seconds,
  while the browser works the name out. Every visit after that is instant.
  This is not the app being slow.
- **Each address keeps its own session.** Browsers refuse a cookie scoped to
  `.localhost`, so signing in at `admin.localhost` does not sign you in at
  `mpnhs.localhost`. Production shares one session across every subdomain
  (`SESSION_DOMAIN=.academeportal.com`), which is why staff membership of a
  school is re-checked on *every* request rather than once at sign-in.

  That check cannot be tried by hand locally — you simply arrive signed out —
  so it is covered by `tests/Feature/SchoolAccessTest.php` instead. If you do
  want to exercise shared sessions in a browser, set:

  ```
  SCHOOL_BASE_DOMAIN=127.0.0.1.nip.io:8000
  SESSION_DOMAIN=.127.0.0.1.nip.io
  ```

  `nip.io` resolves `anything.127.0.0.1.nip.io` to your machine, and being a
  real multi-label domain, cookies behave normally on it. It needs an internet
  connection, which is why it is not the default.

### Preline needs re-initialising after every page change

Preline's dropdowns, modals and the rest are plain JavaScript, not React.
Inertia swaps pages without a full browser reload, so Preline never sees the new
markup and those components silently stop working after the first visit.

`resources/js/app.tsx` handles this by calling
`window.HSStaticMethods.autoInit()` on every Inertia navigation. If you add a
Preline component and it works on first load but not after clicking a link,
that listener is the place to look.

### Roles are per school

`spatie/laravel-permission` is installed with its **teams** feature switched on
and `school_id` as the team key. One team is one school, so each school keeps
its own roles without seeing anyone else's.

### The `v1/` folder

`v1/` is the old Laravel 8 system, kept for reference only. Nothing in this app
reads from it and nothing should be changed in it.

### The component showcase

**http://localhost:8000/component-showcase** is the design reference for the whole
project. Every shared component lives in `resources/js/components/ui/` and is on
display there, working, in each of its states.

Build screens from what is on that page. If a screen needs something that is not
there, add it to `components/ui/` and to the showcase first, then use it — a
component that is not on the showcase is treated as unfinished.

The page carries switches for light/dark and for the eight colour schemes. They
are for trying a look: the choice lasts for that visit only and nothing is
saved. Changing how SMS v2 actually looks is a code change.

The route is registered only outside production, so the page 404s on a live
site. It is a workbench, not a feature.
