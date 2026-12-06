# Eduno

Eduno is an education management application designed to bring an institution's
administrative and academic information together in one place. It aims to make
everyday work easier to navigate, from setting up an organisation and its
academic structure to managing staff and courses.

The project is under development. The dashboard includes illustrative figures,
not live institutional statistics, and some navigation items are marked as
coming soon.

## What works today

- Account registration with email verification, login, and profile updates.
- Organisation setup, including contact details, opening hours, and a private logo.
- Academic sessions and departments, with search and pagination.
- Courses linked to departments, with private images and brochures.
- Teaching, non-teaching, and contractual employee records, with designations
  and private photos and resumes.
- A bin for departments, courses, designations, and employees, with restore and
  permanent-delete actions.

Organisation setup is required before accessing the management pages. Records
and uploaded files are scoped to the signed-in user.

Student management, payroll, timetables, fees, reports, and inventory are
planned navigation areas rather than complete modules. Password recovery and
Google sign-in are currently presentation templates.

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
