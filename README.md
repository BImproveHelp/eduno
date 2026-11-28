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
