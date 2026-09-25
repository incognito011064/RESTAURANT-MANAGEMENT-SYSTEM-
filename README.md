# Restfood

Restfood is a database-backed Laravel 12 restaurant management system for XAMPP. It includes a public luxury restaurant website, role-based operations console, menu/CMS content management, reservations, reviews, employees, QR attendance, payroll, reporting, media, and audit logging.

## Requirements

- XAMPP with Apache, MySQL, PHP 8.2+
- Composer
- Node.js 20+ and npm
- PHP extensions: `pdo_mysql`, `mbstring`, `fileinfo`, `gd`, and `dom`

Laravel 12 is used because PHP 8.2 is installed. Laravel 13 requires PHP 8.3+.

## XAMPP Setup

1. Install XAMPP and open the XAMPP Control Panel.
2. Start **Apache** and **MySQL**.
3. Open `http://localhost/phpmyadmin`.
4. Create a database named `restfood_db` using `utf8mb4_unicode_ci` collation.
5. Open this project at `C:\xampp\htdocs\Dingdangs_Cafe`.
6. Copy `.env.example` to `.env` if `.env` does not exist.
7. Confirm the database values in `.env`:

```env
APP_NAME=Restfood
APP_URL=http://localhost
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=restfood_db
DB_USERNAME=root
DB_PASSWORD=
GOOGLE_MAPS_API_KEY=
```

> **Maps (optional):** The location pin-picker in **Admin → Website CMS → Location** and the
> public "Get directions" map use **Google Maps** when `GOOGLE_MAPS_API_KEY` is set, and
> show a Google Maps configuration message when it is blank.
> To enable Google Maps, get a key from the [Google Cloud Console](https://console.cloud.google.com),
> enable the **Maps JavaScript API** and the **Places API**, and put your key in `.env`:
>
> ```
> GOOGLE_MAPS_API_KEY=AIza...
> ```
>
> With Google Maps active, search a place in the box (Places autocomplete) then **click or drag**
> the marker on the map to pin the exact location.

8. Install PHP dependencies:

```bash
composer install
php artisan key:generate
```

9. Install and build frontend assets:

```bash
npm install
npm run build
```

10. Create the public upload link and database tables:

```bash
php artisan migrate
php artisan db:seed
php artisan storage:link
```

11. Run the app with either Apache or Laravel's local server:

```bash
php artisan serve
```

12. Open the public website at `http://localhost:8000` when using `artisan serve`, or `http://localhost/Dingdangs_Cafe/public` through XAMPP Apache.
13. Open the operations console at `/admin`.

For automatic offer expiry during development, run `php artisan schedule:work`. Production should run Laravel's scheduler every minute.

## Default Accounts

The seeder creates:

- Administrator: `admin@restfood.test` / `password`
- Manager: `manager@restfood.test` / `password`
- HR/Payroll: `hr@restfood.test` / `password`
- Employee: `employee@restfood.test` / `password`
- Guest: `guest@restfood.test` / `password`

The administrator is flagged with `must_change_password` and is forced through the secure password-change screen after the first login. Change all seeded passwords before using the system outside development.

## Main Architecture

- `app/Models`: normalized Eloquent models and relationships for access, people, attendance, payroll, reservations, menu, offers, reviews, media, CMS, and audit data.
- `app/Http/Controllers`: public and permission-scoped admin request handlers.
- `app/Http/Requests`: validation for authentication, reservations, menu, offers, employees, and reviews.
- `app/Services/AttendanceService.php`: server-side QR attendance rules, duplicate prevention, late/early/overtime calculation.
- `app/Services/PayrollService.php`: payroll generation directly from attendance, rates, allowances, and deductions.
- `app/Services/QrCodeService.php`: SVG QR generation using `endroid/qr-code`.
- `app/Services/ActivityLogger.php`: immutable-style audit records for important actions.
- `database/migrations/2026_08_28_120000_create_restfood_tables.php`: domain schema and foreign keys.
- `database/seeders/DatabaseSeeder.php`: realistic sample content and default roles/permissions.
- `resources/views/public`: database-driven public site.
- `resources/views/admin`: responsive dark operations console.
- `resources/css/app.css` and `resources/js/app.js`: shared design tokens, interactions, modals, lightbox, scroll reveal, and mobile navigation.

## Feature Flow

- Employees receive a unique QR token; a camera or manual scan records time in/out through `AttendanceService`.
- Attendance corrections require a reason and create an `attendance_corrections` record plus `activity_logs` record.
- Payroll periods calculate basic pay, overtime, allowances, bonuses, absence deductions, late deductions, and net pay. Approved records cannot be edited and payslips download as PDF through `mpdf/mpdf`.
- Menu categories and items are stored in `menu_categories` and `menu_items`; only active/available records appear publicly.
- Reservation and review submissions are validated, persisted, and create staff notifications.
- `website_sections`, `website_settings`, `restaurant_settings`, and `social_links` drive hero content, theme colors, contact/location data, navigation branding, and SEO metadata.
- All admin modules are protected by `auth` and database-backed permission middleware. Users, roles, and permissions are not hard-coded into individual CRUD actions.

## Verification

Run the automated test suite:

```bash
php artisan test
```

The feature tests cover database-driven home rendering, reservation creation and notifications, forced admin password change, customer authorization, and QR attendance duplicate protection. `php artisan view:cache` and `npm run build` are useful deployment checks.

## Optional SQLite Smoke Test

MySQL remains the configured production/local driver. If MySQL is temporarily unavailable, Laravel can still be smoke-tested with SQLite:

```bash
php -r "touch('database/database.sqlite');"
$env:DB_CONNECTION='sqlite'
php artisan migrate:fresh --database=sqlite --force
php artisan db:seed --database=sqlite --force
```

## Review and hardening

See [PROJECT_REVIEW.md](PROJECT_REVIEW.md) for the image-path fix, security changes, validation results, and remaining deployment requirements. Demo seeding now runs only in local/testing environments and preserves existing user passwords. Attendance QR files now live in private storage and are served through authorized admin routes.
