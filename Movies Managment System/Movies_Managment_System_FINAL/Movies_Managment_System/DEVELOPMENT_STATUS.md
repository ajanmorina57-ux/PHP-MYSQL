# Development status

See [the project history](PROJECT_HISTORY.md) for a summary of all changes and the phpMyAdmin steps for fresh and existing databases.

## Follow-up to the final scan

The [nine findings](BUG_FIX_REPORT.md#fixes-from-the-final-scan) have application, configuration, or SQL fixes. The existing database still needs the reviewed integrity migration to enforce unique account fields and booking references. Both fresh SQL dumps include these constraints. The temporary server checks used disposable databases.

## Source review — 22 December 2026

The [final source scan](BUG_FIX_REPORT.md#final-source-scan--22-december-2026) records the issues found before the follow-up fixes above.

All 23 PHP files passed lint in that pass. The local Apache connection was unavailable at that point. The later disposable environment checks are listed in the [testing report](TESTING_REPORT.md#follow-up-verification).

## Current state

The existing procedural PHP Movie Management System has been updated and reviewed without replacing the project or resetting its database. It keeps PDO, prepared statements, separate form and handler pages, sessions, Bootstrap, and plain CSS.

The two parallel work streams are integrated:

- The presentation pass adds an original cinema-inspired theme, responsive page styles, consistent cards/forms/tables, status badges, empty states, and clearer navigation.
- The PHP pass fixes user update binding, booking movie selection across tabs, decline status, and safe image file cleanup. It also checked the earlier registration schema report against the live MariaDB schema.

## Features checked through live HTTP and MariaDB

- Registration, duplicate rejection, login, and logout.
- Separate guest/authenticated session navigation, direct guest redirects, and admin role denials.
- Administrator access and denial of movie management to an ordinary user.
- Customer booking history and administrator movie/booking views.
- Movie creation with a PNG upload, movie editing with image replacement, and movie deletion.
- Booking creation, approval, decline, and preventing movie deletion while bookings exist.
- Updating a user and deleting a separate user who has no bookings.
- Image cleanup when replacing or deleting a movie.

All temporary records were removed. The earlier CRUD integration run started and ended with 4 users, 3 movies, and 1 booking. A later read-only check found another booking for an existing account, which was preserved. The database auto-increment values advanced because temporary rows were inserted during those tests.

## Visual work

`cinema.css` and the shared `views/` templates apply the charcoal and red theme to the catalogue, booking, account, and admin pages. The public home page uses a local cinema image and the existing movie posters. The workspace shares navigation, responsive tables, form controls, empty states, and readable booking statuses.

The stylesheet regression on nested PHP URLs is fixed. The shared header now loads the stylesheet from the application directory, and Apache redirects extra URL segments while keeping the query string. Chromium confirmed that the stylesheet applied on the live localhost public routes. Authenticated layouts and form workflows passed against disposable data. See the [regression checks](TESTING_REPORT.md#stylesheet-regression-verification).

## Database state

`config.php` points to the local `mms` database on `localhost` as the XAMPP `root` user with a blank password. Read-only inspection confirmed that the live `users`, `movies`, and `bookings` tables have the columns used by the app. In particular, `users.emri` and `bookings.is_approved` exist. No migration or destructive SQL was applied.

The previously inspected live tables lacked foreign keys and unique indexes for usernames and emails. Fresh installs now include them. For the existing database, use the [read-only migration checks](database/add_integrity_constraints.sql) before reviewing whether to apply the optional DDL.

## Remaining limitations

- The `movie_images` directory uses mode `1733` as a local workaround because this workspace cannot change the directory group or ACL for Apache's `daemon` process. This grants broader write access than ideal; configure owner/group or ACL permissions on a system where those changes are allowed.
- The admin navigation's former search field was removed because it had no search handler. Search is not currently a feature.
- `config.php` uses local XAMPP default credentials and is suitable only for this local school setup; a deployed server should use a dedicated database account.

## Documentation

- [`BUG_FIX_REPORT.md`](BUG_FIX_REPORT.md) explains the root causes, original and corrected code, and test evidence.
- [`PHP_CRUD_LEARNING_GUIDE.md`](PHP_CRUD_LEARNING_GUIDE.md) covers the procedural PDO patterns used here.
- [`CSS_LEARNING_GUIDE.md`](CSS_LEARNING_GUIDE.md) explains the new visual styles with examples.
- [`TESTING_REPORT.md`](TESTING_REPORT.md) lists the executed checks and browser/database limitations.
