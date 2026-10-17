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

| Tool     | Version        | Notes                                          |
| -------- | -------------- | ---------------------------------------------- |
| PHP      | 8.3 or newer   | Laravel Herd ships this                        |
| Composer | 2.x            | Laravel Herd ships this                        |
| Node.js  | 20 or newer    |                                                |
| MySQL    | 8.x            | Herd Pro ships it; on free Herd use DBngin     |

On Windows this project is developed with [Laravel Herd](https://herd.laravel.com/).
Herd serves any folder under its parked directory at `http://<folder>.test`, so
this one is reachable at **http://sms-v2.test**.

## Install

1. **Get the code** into your Herd folder (e.g. `F:\Herd\sms-v2`).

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

7. **Start the frontend build** and leave it running:

   ```bash
   npm run dev
   ```

8. Open **http://sms-v2.test**. You should see the "Base installation is
   running" page.

## Day-to-day commands

| Command         | What it does                                      |
| --------------- | ------------------------------------------------- |
| `npm run dev`   | Vite dev server with hot reload — keep it running |
| `npm run build` | Build the assets for production                   |
| `npm run types` | Type-check the TypeScript, no output files        |
| `php artisan migrate` | Apply new migrations                        |

## Things worth knowing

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

**http://sms-v2.test/component-showcase** is the design reference for the whole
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
