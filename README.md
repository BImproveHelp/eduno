<div align="center">

# Eduno

**Education management, in one place.**

Bring your institution's organisation, academics, staff, and resources together
in a single workspace.

[![Visit Eduno](https://img.shields.io/badge/Visit-Eduno-0f172a?style=for-the-badge)](https://educoapp.org)
[![Get started](https://img.shields.io/badge/Get-started-2563eb?style=for-the-badge)](#local-setup)
[![Contribute](https://img.shields.io/badge/Contribute-on_GitHub-4f46e5?style=for-the-badge)](#contributing)

[![Tests](https://github.com/BImproveHelp/eduno/actions/workflows/tests.yml/badge.svg)](https://github.com/BImproveHelp/eduno/actions/workflows/tests.yml)
![PHP](https://img.shields.io/badge/PHP-8.3%2B-777bb4?logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-13-ff2d20?logo=laravel&logoColor=white)
![Livewire](https://img.shields.io/badge/Livewire-4-fb70a9?logo=livewire&logoColor=white)

[Features](#what-works-today) · [Technology](#technology) ·
[Local setup](#local-setup) · [Quality checks](#quality-checks) ·
[Contributing](#contributing)

![Eduno landing page showing the introduction and management area explorer](docs/images/eduno-homepage.png)

<sub>Eduno's public landing page and management structure explorer.</sub>

</div>

> [!NOTE]
> Eduno is under development. Dashboard figures are illustrative, not live
> institutional statistics, and some navigation items are marked as coming soon.

## What works today

- Account registration with email verification, login, and profile updates.
- Organisation setup, including contact details, opening hours, and a private logo.
- Academic sessions and departments, with search and pagination.
- Courses linked to departments, with private images and brochures.
- Teaching, non-teaching, and contractual employee records, with designations
  and private photos and resumes.
- A bin for departments, courses, designations, and employees, with restore and
  permanent-delete actions.
- Hostel management: floors, rooms with individually numbered and priced beds,
  a 3D building view with a 2D floor plan for allocating and vacating beds, and
  a filterable report of beds and residents. Resident Aadhaar and PAN numbers
  are encrypted, and photos and ID cards are stored as private files. Guardian
  details are required only for residents under 18.
- Application settings (profile menu): choose which modules appear in the left
  menu. Pages of unselected modules are hidden and redirect to the settings page
  if opened directly. The dashboard is always shown.
- Help (question-mark button in the icon rail): an overview of Eduno and every
  module, followed by paginated GitHub commits, newest first.

Organisation setup is required before accessing the management pages. Records
and uploaded files are scoped to the signed-in user.

Student management, payroll, timetables, fees, reports, and inventory are
planned navigation areas rather than complete modules. Password recovery and
Google sign-in are currently presentation templates.

## Search engine visibility

- The homepage uses the title, description, and optional social-sharing image
  saved in the superadmin landing settings. It includes canonical, Open Graph,
  Twitter card, and WebSite/SoftwareApplication structured metadata.
- `/sitemap.xml` lists the homepage and public updates page. `/robots.txt`
  advertises that sitemap; both use `APP_URL` for the canonical origin.
- Account, admission forms/status, and authenticated management pages are
  marked `noindex`. Older updates pages are also excluded from indexing.
  Crawler rules are not access controls; authentication still protects records.
- In production, set `APP_URL=https://educoapp.org`, disable debug mode, and
  refresh cached configuration after changing environment settings. Ensure
  HTTP and alternate hosts redirect to the canonical HTTPS origin at the server.
- After deployment, submit `https://educoapp.org/sitemap.xml` in Google Search
  Console and request homepage indexing. Metadata and a sitemap help discovery
  but do not guarantee indexing, ranking, or inclusion in Google's AI Overview.

## Technology

- PHP and Laravel 13
- Livewire 4 and Blade
- Tailwind CSS 4 and Vite
- SQLite by default; other Laravel-supported databases can be configured

## Local setup

### Requirements

- PHP 8.3 or later with the extensions required by Laravel, including GD and
  PDO SQLite for the default database.
- Composer
- Node.js 20.19 or later in the 20.x series, or 22.12 or later, and npm
- Git

### Installation

1. Clone the repository and enter the project directory:

   ```sh
   git clone https://github.com/BImproveHelp/eduno.git
   cd eduno
   ```

2. Install PHP dependencies and create a local environment file:

   ```sh
   composer install
   php -r "file_exists('.env') || copy('.env.example', '.env');"
   ```

3. In `.env`, set the project name and check the application URL:

   ```dotenv
   APP_NAME=Eduno
   APP_URL=http://localhost:8000
   ```

   The example configuration uses SQLite. Create the database file, generate an
   application key, and run migrations:

   ```sh
   php -r "file_exists('database/database.sqlite') || touch('database/database.sqlite');"
   php artisan key:generate
   php artisan migrate
   ```

   If using another database, create it and update the `DB_*` values in `.env`
   before running the migrations.

4. Install frontend dependencies:

   ```sh
   npm install
   ```

5. Start the application and the frontend development server in separate
   terminals:

   ```sh
   php artisan serve
   ```

   ```sh
   npm run dev
   ```

   Open [http://localhost:8000](http://localhost:8000). For compiled assets
   instead of the development server, run `npm run build`.

### Production deployment (including Hostinger)

1. Stop any Vite development server before building. Run `npm ci` and
   `npm run build`, then deploy the complete `public/build` directory, including
   both manifests and all assets. A successful build removes the development-only
   `public/hot` and `public/fonts-manifest.dev.json` files; never upload these files.
   Use `npm run dev` again when returning to local development.
2. On the server, set the environment values:

   ```dotenv
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://educoapp.org
   ```

3. Prefer pointing the domain's document root at the project's `public` directory.
   If shared hosting requires the project root, include both the root `.htaccess`
   and `public/.htaccess`.
4. For an existing deployment, delete any leftover `public/hot` and
   `public/fonts-manifest.dev.json` on the server, even if the uploader does not
   remove deleted repository files. Then run `php artisan optimize:clear` and
   `php artisan config:cache` from the server's project directory. Purge any
   hosting/CDN page cache and hard-refresh the browser.

If the page appears unstyled, inspect its source. CSS and JavaScript URLs should
point to `/build/assets/` on your domain, not `localhost`, `[::1]`, or port `5173`.
Laravel uses `public/hot` to select the development server even when compiled
assets exist and `APP_ENV=production`; changing `.htaccess` alone cannot fix this.

### Waitlist and superadmin

New registrations are saved as pending accounts and redirected to a waitlist
confirmation page. No OTP is sent for new requests. The superadmin Users page
lists pending, active, and inactive accounts in a compact DataTables table with
server-side search, sorting, and pagination. Livewire handles rounded
account-access switches and refreshes without replacing DataTables' managed DOM. Superadmin
pages use Space Grotesk from Google Fonts, downloaded and self-hosted during the build. Rebuild assets with `npm run build` after
deploying these UI changes. Activation marks the email verified; reactivation
preserves the original verification date. Deactivation prevents login and ends
existing user sessions on their next protected request, including Livewire updates. All users remain
listed after status changes. Passwords and OTP values are never exposed.

Run migrations, then provision an administrator from the server terminal:

```sh
php artisan migrate --force
php artisan db:seed --class=SuperAdminSeeder
```

The seeder creates the `admin` username and prompts privately for a unique
password of at least 12 characters. Nothing appears while you type the password;
press Enter, then type it again and press Enter to confirm. The seeder leaves an
existing `admin` account unchanged and is not included in the default `db:seed`
command. Alternatively,
run `php artisan superadmin:create admin` directly. There is no shared default
password. Sign in at `/superadmin/login`. The
dashboard counts anonymous unique browser sessions on the landing, updates, and
registration pages. It stores a keyed hash of the session identifier, not raw
IP addresses or browser fingerprints. Landing settings accept page metadata, an
HTTPS Open Graph image URL, a Google Analytics measurement ID, and a Meta Pixel
ID. They generate only the corresponding standard tags; arbitrary scripts are
not accepted.

### Public landing page

The home route (`/`) presents Eduno's complete management structure, using the
same module navigation as the dashboard in a collapsible, explorer-style tree
rooted at `educoapp.org`. Available pages link into the existing login flow,
while unimplemented features are marked as coming soon. Login is
available at `/login`, and registration remains at `/register`. Signed-in users
can also visit the landing page and return to their dashboard.

The "Built with" section introduces the languages, frameworks, and active UI
libraries. Its bundled technology logos are from [Simple Icons](https://simpleicons.org)
(CC0); they do not require a third-party image service.

The footer links to the public [GitHub repository](https://github.com/BImproveHelp/eduno),
the issue tracker, and `/updates`. The Updates page shows GitHub commits grouped
by date (UTC), newest first, with links to each commit and pagination for older
history. Each page of commits is cached for five minutes. Only changes pushed to
the repository's default branch appear; local, unpushed work does not.

The timeline uses GitHub's public API without requiring a token. On a busy
deployment, set the optional `GITHUB_TOKEN` environment variable to increase the
API rate limit. Keep the token server-side and never commit it. API failures
display an explicit notice with a link to GitHub's commit history.
The footer's metallic chip previews the latest commit without delaying the
landing page render. The clone command on Updates has a copy button with a
Torph-animated confirmation. Both effects respect reduced-motion preferences.

### First sign-in

Register an account, verify the six-digit email code, and then log in. The code
expires after ten minutes. By default, `MAIL_MAILER=log` writes the message to
`storage/logs/laravel.log` rather than sending an email; use the code in that
log for local development or configure a mail transport in `.env` for delivery.
Complete the organisation form to unlock the dashboard and management pages.

Uploaded organisation logos, course attachments, employee photos, and resumes
are stored privately; a public storage link is not required for these files.

## Quality checks

```sh
composer test
```

This runs the formatting check, static analysis, and Laravel tests. Tests use an
in-memory SQLite database, so the PHP SQLite extension must be enabled.

For the UI conventions and more detail about implemented workflows, see the
[design guide](design.md).

## Contributing

Contributions, bug reports, and ideas are welcome. To get started:

1. Browse the [issue tracker](https://github.com/BImproveHelp/eduno/issues) or
   open an issue to discuss a change.
2. Fork the repository, follow the [local setup](#local-setup), and create a
   branch for your work.
3. Run the relevant [quality checks](#quality-checks), then open a
   [pull request](https://github.com/BImproveHelp/eduno/pulls) describing your
   changes.
