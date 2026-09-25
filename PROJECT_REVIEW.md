# Project review and security changes

Reviewed September 25, 2026.

## What the system does

This is a Laravel 12 / PHP application with Blade templates, Tailwind, Vite, and a configured MySQL database. The code and sample content call it Restfood; the project folder is Dingdangs_Cafe. Branding is partly editable through the CMS, but some messages, report filenames, and sample content still use Restfood.

The public website has a menu with item details, offers, chef profiles, gallery, reservations, and moderated reviews. The operations console includes users, roles and permissions, employees, QR attendance, attendance corrections, payroll and PDF payslips, CSV reports, media uploads, website settings, notifications, and activity logs. This is a restaurant website and staff-management application; I did not find an ordering, payment-processing, or stock-management module.

Useful existing foundations include password hashing, session regeneration at login, CSRF middleware, rate limits on public submissions, server-side validation, parameterized Eloquent queries, permission checks on admin routes, and audit records. These reduce risk but do not prove that the entire system is secure.

Review scope: project inventory, application routes/controllers, middleware, request validation, models/schema patterns, services, templates and JavaScript, relevant configuration, uploads, dependency audits, automated tests, and local Apache HTTP checks. Third-party dependency source was not exhaustively audited. This was not an external penetration test or a visual review of every admin screen.

## Broken images: confirmed cause and fix

The existing storage junction correctly points `public/storage` to `storage/app/public`. The helper previously generated image paths using `APP_URL=http://localhost`, resulting in `/storage/...`. XAMPP serves this project at `/Dingdangs_Cafe/public`, so those paths pointed outside the application.

HTTP evidence:

- Old URL for a real menu upload: `http://localhost/storage/menu/items/6MOCZma8DQnKcxoi0YdMeYhyOZCSVhv6dwqSVpGb.jpg` returned 404.
- Correct URL under `/Dingdangs_Cafe/public/storage/` returned 200.
- The homepage and menu returned 200 after the fix; both local homepage image URLs checked returned 200.

`app/helpers.php` now uses `asset('storage/'.$path)`, preserving the current request's base path. It also normalizes an existing `storage/` prefix and rejects traversal and unsupported URL schemes. This follows Laravel's documented [public storage URL pattern](https://laravel.com/docs/12.x/filesystem#the-public-disk).

A read-only check of image fields in menu items/categories, offers, chefs, gallery, employees, reviews, media, and website sections found four local references and nine external references, with no missing local files. That count excludes settings fields and does not verify external image availability. External images still require their hosting service and an internet connection.

The gallery edit form omitted `is_active`, while its controller treated that omission as false. Editing metadata could therefore remove an image from the public gallery. Metadata edits now preserve its visibility. Previously hidden records were not bulk-reactivated because some may have been intentionally hidden.

## Security changes applied

| Area | Change |
| --- | --- |
| XAMPP project directory | Added a root `.htaccess` that allows only the public directory and prevents browsing the project source, environment, logs, and database dump. Local `.env`, dump, and log requests now return 403. |
| Public uploads | SVG uploads are rejected; raster images are validated. Public upload Apache rules block executable/active file types and directory listing. Existing public SVG files would be blocked by these rules. |
| Attendance QR codes | New QR files use private storage and database IDs as filenames. QR display, download, and badge printing use authenticated employee-management routes. Existing public QR files were moved to `storage/app/private/legacy-qr-codes`; tokens were preserved. A missing private QR is rebuilt without silently changing its token. |
| Role escalation | A user/role manager cannot grant permissions they do not hold or manage a more privileged role. Non-super-admin users cannot manage the super-admin role or its accounts. |
| Public registration | The customer role cannot be assigned permissions through the role editor; built-in roles cannot be deleted. New registrations require at least 12 characters. |
| Password/session handling | Enabled Laravel's authenticated-session password-hash check. Password changes rotate remember tokens. Old sessions are rejected after a reset. Active customers can change a temporary password without dashboard access. |
| Demo seeding | Demo seeding is restricted to local/testing environments; reseeding no longer overwrites existing users with known demo passwords. Existing account passwords were not changed. |
| CMS links | Public hero and social links reject script and unsafe URL schemes when rendered. Social URLs are limited to HTTP/HTTPS on input. |
| CSV downloads | Untrusted formula-like text is escaped. Fixed the response type declarations so streamed CSV downloads work. |
| Response headers | Added MIME-sniffing, framing, referrer, and limited CSP protections; admin and attendance responses use no-store caching. This CSP is intentionally limited and does not eliminate every XSS risk. |
| Employee identifiers | New/edited identifiers are restricted to ASCII letters, digits, dashes, and underscores to avoid unsafe filename values. |

Apache `.htaccess` protection depends on Apache honoring overrides. Other web servers need equivalent configuration. The preferred deployment is still a virtual host whose document root is this project's `public` directory.

## Verification

- `php artisan test`: 18 tests passed, 56 assertions, using an isolated in-memory SQLite database.
- Added regression coverage for subfolder image paths, unsafe links, SVG rejection, private QR files, privilege escalation, customer permissions, CSV downloads/formulas, password changes, session invalidation, gallery visibility, and headers.
- `php artisan view:cache`: passed.
- `composer audit --no-interaction --format=json`: no reported advisories or abandoned packages.
- `npm.cmd audit --json`: zero reported vulnerabilities.
- Apache confirmed the old image URL returns 404, the corrected image URL returns 200, and sensitive project paths and legacy public QR paths return 403.

Dependency audit results describe the advisory databases at scan time, not a guarantee against undisclosed vulnerabilities. Tests did not alter the configured MySQL database. No dependency upgrades, destructive migrations, account-password resets, or payroll-data changes were performed.

## Remaining deployment and product decisions

1. **Production configuration:** the current environment remains `local` with debug enabled. Before exposing it publicly, use `APP_ENV=production`, `APP_DEBUG=false`, HTTPS, `SESSION_SECURE_COOKIE=true`, and a dedicated least-privilege database account. Set `APP_URL` to the actual deployment URL, including the subfolder if applicable. For the verified XAMPP Apache URL, that is `http://localhost/Dingdangs_Cafe/public`; for `artisan serve`, it is `http://localhost:8000`. Clear/rebuild Laravel's configuration cache after configuration changes. Do not enable secure-only cookies on plain HTTP localhost.
2. **Existing credentials:** change or disable all demo accounts before public deployment. The seeder fix does not change existing passwords. If this installation was previously reachable from an untrusted network, investigate access logs and assess rotation of exposed credentials and attendance tokens; exposure history was not established in this review.
3. **Attendance trust:** QR possession is still enough to submit attendance. A copied badge can be reused remotely. Decide whether the business needs an authenticated kiosk, staff login, or an on-site network restriction. Private QR storage prevents public enumeration but does not prove physical presence.
4. **Concurrency:** attendance scans and reservation capacity checks can race under simultaneous requests. Unique attendance rows do not serialize time-in/time-out transitions. These workflows need transactional locking and concurrency tests on the deployed MySQL version.
5. **Payroll correctness:** basic pay currently counts only attended days, then subtracts recorded absence days again. This may double-deduct absences depending on intended policy. Work schedules, nonrecurring allowances/deductions, attendance corrections, and payroll approval concurrency need business-rule review before relying on real payroll amounts. No payroll formulas were changed without that policy context.
6. **Permission scope:** dashboard access shows cross-module summaries and recent activity; `reports.view` includes payroll and employee reporting. Confirm that everyone granted these permissions is allowed to see that data. Employee photos remain on the public upload disk.
7. **External resources:** external images and CDN scripts still depend on third parties. Self-host important production assets if offline availability and tighter content-security controls are required.
8. **Operations:** configure backups and restore testing, TLS, logging/monitoring, and the Laravel scheduler. There is no Git repository in this folder, so these edits are local and have not been committed.

The image-path bug is repaired and the verified security weaknesses listed above were hardened. Production readiness still depends on the remaining configuration and workflow decisions.
