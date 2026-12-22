# Movie Management System project history

This is the handover for the existing school project. The app uses procedural PHP, PDO and `bindParam()`, separate form and handler files, sessions, and plain CSS.

## Dark cinema redesign

The current interface uses one plain stylesheet and shared PHP view templates. It brings the public catalogue, movie details, booking, account forms, and admin workspace into a common dark theme. The Bootstrap and template script references from the previous frontend were removed. The existing queries, schema, sessions, and form destinations carry the same application behavior, with shared presentation for errors. See the [browser verification](TESTING_REPORT.md#dark-cinema-redesign) and the [CSS guide](CSS_LEARNING_GUIDE.md#current-dark-cinema-theme).

## Stylesheet repair on localhost

The redesign later appeared unstyled on nested PHP URLs. For example, Chromium opened `home.php/screenings` and resolved the relative stylesheet URL to `home.php/cinema.css`. Apache returned the homepage HTML with HTTP 200. Chromium applied zero CSS rules, which explained the plain navigation links, permanently visible skip link, and unbounded images.

- [The shared page header](views/head.php) builds the stylesheet URL from the application's directory and adds the CSS file's modification time as a version.
- [The Apache rewrite rule](.htaccess) sends extra PHP URL segments back to the standalone page with a temporary HTTP 307 redirect. This preserves the query string and HTTP method and keeps relative image URLs, links, and form actions pointed at the correct directory.
- [The shared stylesheet](cinema.css) gives catalogue posters a fixed ratio and crops them with `object-fit: cover`. The detail page uses `object-fit: contain` to show the full poster. On phones, management rows display labeled fields and keep action buttons visible.

Chromium verified that the actual localhost public routes loaded HTTP 200 `text/css` with cache disabled. A separate local Apache and disposable MariaDB setup covered 15 page states at 320, 390, 768, and 1440 pixels. Desktop and phone screenshots were reviewed, the skip link worked with the keyboard, and the form workflows passed again. See the [regression test details](TESTING_REPORT.md#stylesheet-regression-verification).

## What changed

| Area | Original problem | What changed |
|---|---|---|
| Movie creation | The upload form and handler did not agree on how to send the poster. An Apache log also recorded a write permission error. | The form uses `multipart/form-data`, and the handler reads `$_FILES`, checks size and detected image type, and saves the file under a generated name. The database stores the filename. |
| Movie editing and deletion | An unsuccessful update could leave a new upload behind. Replacing or deleting a movie could leave its old poster on disk. | Movie handlers check the target record, clean up a new upload if the update fails, and remove old posters after a successful change if no movie still references them. A movie with bookings stays in place. |
| Registration | Confirmation was checked after hashing, and a past request failed because its database lacked the expected `users.emri` column. | Registration compares the original password fields first, hashes the password, checks for duplicate account details, and assigns the ordinary user role. Read-only inspection later confirmed that the connected database had `emri`. |
| Login and logout | The dashboard connected to MariaDB before checking whether the visitor was signed in. Logout also depended on that connection and could stop before clearing the session. | Guests redirect to login before a database connection. Successful login verifies the hash and regenerates the session ID. Logout clears session data, expires the cookie, and destroys the session independently of MariaDB. |
| Account and admin access | The site relied on the ID and role stored at sign-in, which could become stale if an account was deleted or its role changed. | Protected requests fetch the current account and role. A deleted account loses access on its next request. The homepage shows **Sign in** for guests and **My Account** for signed-in users. |
| User editing and deletion | The update query used `:id` without binding it, and some admin operations reported success for missing records. | The handler binds `:id`. Missing targets return HTTP 404. PDO counts matched rows so saving unchanged information still succeeds. The existing checks protect the current admin account and users with bookings. |
| Ticket booking | Opening a movie in another tab could overwrite the selected movie ID in the session. The date check also allowed a showtime that had already passed today. | Each booking form submits its own movie ID. The handler validates the movie, ticket count, date, and allowed showtime. It checks the combined screening date and time and gets booking ownership from the signed-in session. |
| Booking decisions | Declined and pending bookings both used `'false'`. Approval and decline sent admins back to the movie list. | New bookings use `'false'`, approvals use `'true'`, and declines use `'declined'`. The interface shows Pending, Approved, or Declined. Both actions return to the booking list, and a missing booking gives HTTP 404. Old `'false'` records cannot reveal whether they were originally pending or declined. |
| Form and output handling | Some handlers assumed submitted values were plain text. Repeated HTML IDs pointed labels at the wrong fields, and the “Remember me” checkbox had no handler. | Text inputs are checked before trimming or validation. Labels have unique matching IDs, and the unused checkbox was removed. The app uses CSRF checks for record changes and escapes database text before printing it in HTML. |
| Navigation and visual design | The Bootstrap starter pages contained placeholder controls and broken script links. | The earlier design pass added shared cinema styles, poster cards, clearer forms and tables, empty states, and status badges. Broken local asset references and inactive template controls were removed. |
| Database files and integrity | SQL files sat inside the web directory, the legacy script could drop confirmation data, and the schema lacked rules for duplicates and dangling bookings. | Apache denies web requests to `database/`. The legacy script adds the booking status column when needed and preserves confirmation data. Both fresh SQL dumps enforce unique usernames and emails and require bookings to reference a real user and movie. |

The [bug fix report](BUG_FIX_REPORT.md) gives the original and corrected code, root causes, and the full review history.

## Verification

| Check | Evidence |
|---|---|
| PHP syntax | All 29 PHP files, including the shared views, passed XAMPP PHP lint after the stylesheet repair. |
| Earlier live HTTP and MariaDB checks | Registration, duplicate rejection, sign-in and logout, admin access, movie creation with PNG upload, poster replacement, user editing, bookings, approval, decline, and protected deletion passed. Temporary test records were cleaned up. |
| Final bug fixes | Disposable PHP and MariaDB services verified guest redirects, role changes and deleted accounts, invalid text input, past showtimes, ticket bounds, valid future bookings, unchanged saves, missing targets, and restrictive deletes. Both updated SQL dumps imported with the new constraints. The legacy migration preserved an existing confirmation value. |
| Apache protection | An isolated Apache instance returned HTTP 403 for the SQL dumps and migration files and served the public stylesheet. |
| Remaining database work | The integrity migration has not been applied to the user's existing database. See the redesign section above for the latest browser checks. |

The exact cause of the originally reported **My Account** symptom was not reproduced during the earlier healthy database session tests. The review found and fixed a logout failure path caused by its unnecessary database dependency.

See the [testing report](TESTING_REPORT.md) for the scope of each run.

## Which SQL to use in phpMyAdmin

### If you already have movies, bookings, or accounts

1. Select the existing **mms** database in phpMyAdmin.
2. Open **SQL** and run the first three `SELECT` statements in [add_integrity_constraints.sql](database/add_integrity_constraints.sql). They check for duplicate usernames, duplicate emails, and bookings with a missing user or movie.
3. If any query returns rows, inspect those records before attempting the schema changes. The checks do not modify records.
4. If all three return zero rows, check the existing definitions with `SHOW CREATE TABLE users;` and `SHOW CREATE TABLE bookings;`. If equivalent constraints are already present, skip the corresponding change.
5. To apply a missing constraint, back up the database, then copy the corresponding commented `ALTER TABLE` statement into the SQL tab and remove its leading `--` comments before running it. Run the two statements separately. They add rules to the existing tables.

### If you are starting with an empty database

Create and select an empty **mms** database. Open **Import** and choose [mms.sql](database/mms.sql). A fresh import already includes the integrity constraints. Keep the existing database and use the migration above if you already have records you want to preserve.

## What to remember for the next PHP project

- Follow the field from HTML `name` to `$_POST` to the SQL placeholder. A unique HTML `id` also connects the field to its label.
- Check types and permissions before changing data. A hidden form field can identify a record, while the session and database determine who can act on it.
- Bind every named SQL placeholder, including the ID in the `WHERE` clause. Escape values when printing HTML.
- Treat an uploaded file and its database reference as two parts of one operation. Check whether a file is still used before removing it.
- Use database constraints where tables depend on one another. A check in PHP can give a friendly message, and MariaDB can enforce the same rule across requests.

Continue with the [PHP CRUD learning guide](PHP_CRUD_LEARNING_GUIDE.md), [CSS learning guide](CSS_LEARNING_GUIDE.md), or [development status](DEVELOPMENT_STATUS.md).
