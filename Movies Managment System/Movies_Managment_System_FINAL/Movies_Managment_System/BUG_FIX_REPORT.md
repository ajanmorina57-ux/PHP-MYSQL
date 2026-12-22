# Movie Management System: debugging and CRUD report

## Frontend stylesheet regression

The shared page header used the relative URL `href="cinema.css"`. On localhost, Apache accepted URLs with extra segments after a PHP filename. For example, opening `home.php/screenings` made Chromium request `home.php/cinema.css`. Apache returned the homepage HTML with HTTP 200 and `Content-Type: text/html`. The browser applied zero stylesheet rules. The nested details route also produced a failed CSS request. These results explain the underlined navigation, visible skip link, and unbounded images. The normal `home.php` URL returned `text/css` and applied its stylesheet during the same investigation.

The shared header now creates a stylesheet path from the application directory and adds the file's modification time to the URL. The Apache rule redirects extra PHP path segments to the standalone page while retaining the query string and HTTP method. This also keeps relative poster paths, navigation links, and form actions pointed at the correct directory.

Catalogue images now fill a fixed ratio frame with `object-fit: cover`. The movie details frame uses `object-fit: contain` so the full poster stays in view. On phones, management tables display labeled fields within each row so the action buttons fit on screen. See the [browser verification](TESTING_REPORT.md#stylesheet-regression-verification).

## Scope and evidence

I reviewed the PHP pages, form handlers, both SQL dumps, and the XAMPP logs for this project. The PHP files pass syntax checks. I did not delete, reset, or alter the contents of the existing database.

The Apache and MariaDB logs contain real requests from **15 December 2026**. They show one failed image upload, later successful movie creation and image delivery, one failed registration caused by a database column mismatch, and 404s for template assets. At the time of this review, XAMPP reports both Apache and MySQL stopped. I could not reconnect to MariaDB or rerun those browser flows, so fixes that depend on the running database are marked unverified.

## 1. Movie creation and image uploads

### Root cause found in the log

At 20:21:25, `addMovie.php` failed at `move_uploaded_file()` with **Permission denied**. The `movie_images` folder was owned by the web workspace user and did not allow the Apache worker to write. The PHP handler had reached the image-saving step; the immediate failure was the destination folder permissions.

The log later shows two `POST addMovie.php` requests returning **302**, followed by a movie details page and an image request returning **200**. That is evidence that movie creation and image delivery succeeded in those later tests. It does not prove they work with the server’s current stopped state.

### Form and handler handoff

The original form used a file input with a normal POST request, and the handler read it from `$_POST`. A file input is sent through `$_FILES`, and the form needs `multipart/form-data`.

**Original pattern:**

```html
<form action="addMovie.php" method="post">
  <input type="file" name="movie_image">
</form>
```

```php
$movie_image = $_POST['movie_image'];
```

**Current pattern:**

```html
<form action="addMovie.php" method="post" enctype="multipart/form-data">
  <input type="file" name="movie_image" accept="image/jpeg,image/png" required>
</form>
```

```php
$image = $_FILES['movie_image'] ?? null;
// Validate upload status, size, and detected image type first.
$movie_image = bin2hex(random_bytes(16)) . '.' . $allowedImages[$imageType];
$imagePath = __DIR__ . '/movie_images/' . $movie_image;

if (!is_writable(__DIR__ . '/movie_images')) {
    http_response_code(500);
    exit('The image folder is not writable by PHP.');
}
if (!move_uploaded_file($image['tmp_name'], $imagePath)) {
    http_response_code(500);
    exit('The image could not be saved.');
}
```

The current form and handler names now agree. The handler also limits images to 5 MB, accepts detected JPG or PNG content, creates a generated filename, and inserts that filename with the other movie fields. `update.php` follows the same checks when replacing a movie image.

### Local folder permission change

The `movie_images` folder now has mode `1733` so the XAMPP web worker can create files while the sticky bit prevents one user from deleting another user’s files. The filesystem rejected ACL changes, and changing the folder group was not permitted in this workspace. This is a local workaround: group or ACL permissions for the actual Apache account are preferable on a machine where those can be configured. I could not verify a new upload after this permission change because Apache is stopped.

## 2. Database mismatch found during registration

At 20:13:11, the log records a registration request returning **HTTP 500** with `Unknown column 'emri' in 'field list'`. The PHP code and both supplied SQL dumps use the `emri` column, so the database used for that request did not match the project schema at that time.

The current PHP schema files do not prove what is in the existing `mms` database. MariaDB is stopped, so I could not inspect `SHOW COLUMNS FROM users` or confirm whether the live table uses another name. Do not import a dump over your existing database to address this. First inspect its columns in phpMyAdmin; if it is an older schema, use a small migration that preserves the rows and aligns the name column with the application.

**Application query and expected schema:**

```php
$sql = "INSERT INTO users(emri, username, email, password, is_admin)
        VALUES (:emri, :username, :email, :password, 'false')";
```

```sql
emri VARCHAR(255) NOT NULL
```

The earlier migration file removes the old confirmation-hash column and adds `bookings.is_approved` if it is missing. It does not rename a user name column. The live column mismatch remains **unverified and unresolved** until the existing database can be inspected.

## 3. Registration and login

The original registration handler hashed both passwords before checking whether the raw fields were blank and did not compare them. It also tried to save `confirm_password` even though confirmation is only needed during registration.

**Original pattern:**

```php
$password = password_hash($_POST['password'], PASSWORD_DEFAULT);
$confirm_password = password_hash($_POST['confirm_password'], PASSWORD_DEFAULT);
if (empty($password) || empty($confirm_password)) { ... }
```

**Current pattern:**

```php
$tempPass = $_POST['password'] ?? '';
$tempConfirm = $_POST['confirm_password'] ?? '';

if ($tempPass === '' || $tempConfirm === '') {
    exit('You have not filled in all the fields.');
}
if ($tempPass !== $tempConfirm) {
    exit('The passwords do not match.');
}
$password = password_hash($tempPass, PASSWORD_DEFAULT);
```

The current handler checks for an existing username or email, assigns every new account the non-admin role, and does not store the confirmation hash. Both SQL dumps now match that schema. The one-time migration is required if the existing `users` table still has the old required `confirm_password` column.

Login continues to use `password_verify()`. On success, it regenerates the session ID. When a guest signs in from a movie details page, the session returns them to that movie so they can continue booking. Logout clears the session and cookie.

## 4. Booking and administrator approval

The original booking insert omitted `is_approved`, even though the column was required. It also accepted request values without checking login, ticket count, movie ID, date, or time.

**Original insert:**

```php
INSERT INTO bookings(user_id, movie_id, nr_tickets, date, time)
VALUES (:user_id, :movie_id, :nr_tickets, :date, :time)
```

**Current insert:**

```php
INSERT INTO bookings(user_id, movie_id, nr_tickets, date, is_approved, time)
VALUES (:user_id, :movie_id, :nr_tickets, :date, 'false', :time)
```

The handler now requires a signed-in user and checks that the movie exists, tickets are a positive integer, the date is a real date that is not in the past, and the time is one of the displayed choices. The “19:00” label and submitted value now match.

Approval, decline, delete, and other data changes now use POST requests with CSRF tokens. Their handlers check administrator permissions themselves; hiding a button in a page is not the permission check. The SQL dumps now both define `is_approved`.

The user reported that booking and administrator approval worked in their test. Apache logs also show those pages were requested successfully. I could not repeat the database writes in this review because MariaDB is stopped.

## 5. Administrator permissions and CRUD requests

Originally, admin links were hidden in some pages, but the write handlers did not verify the session role. Delete, approve, and decline actions also used links with GET requests. A visitor could call those handlers directly.

**Original handler pattern:**

```php
$id = $_GET['id'];
$sql = 'DELETE FROM movies WHERE id = :id';
```

**Current handler pattern:**

```php
include_once('auth.php');
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST'
    || !verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    exit('Invalid delete request.');
}
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
```

The role check is in the handler, so a hidden button is no longer the only protection. POST plus a CSRF token prevents a normal link or another site from triggering the change. Movie and user deletes also stop if bookings still refer to the record; this prevents orphaned bookings that vanish from the `INNER JOIN` booking list. These changes passed PHP syntax checks; live authorization and CRUD requests were not repeated with MariaDB stopped.

## 6. Database text and stored HTML

Movie and user fields were printed into HTML as raw database values. A movie name containing HTML could run in a visitor’s browser.

**Original output:**

```php
<h4><?php echo $movie_data['movie_name']; ?></h4>
```

**Current output:**

```php
<h4><?php echo h($movie_data['movie_name']); ?></h4>
```

`h()` uses `htmlspecialchars()` for HTML output. The same helper is used for movie, user, and booking values, including form values and links. Prepared SQL protects query values; HTML escaping protects the page output. Syntax was checked; stored-script behavior was not browser-tested in this session.

## 7. Other CRUD field checks

The original edit handler trusted the submitted values and updated the movie without checking required fields or the rating range. The current edit handler validates the ID, required text, 255-character database limits, rating from 0 to 10, and any optional image before running its prepared `UPDATE`. User edits now validate the email and lengths and check for username/email duplicates. Registration performs the same duplicate check. These checks prevent ordinary form submissions from creating invalid rows. The supplied SQL dumps do not yet have unique indexes for username/email, so simultaneous requests could still race; add unique indexes only after checking the existing database for duplicates.

## 8. Broken asset and route references

Apache logs showed `/docs/5.1/dist/js/bootstrap.bundle.min.js` and `dashboard.js` returning 404. The first path pointed at a Bootstrap documentation folder that is not part of this app; the second file does not exist in the project.

**Original:**

```html
<script src="/docs/5.1/dist/js/bootstrap.bundle.min.js"></script>
<script src="dashboard.js"></script>
```

**Current:**

```html
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
```

The Bootstrap bundle now uses the same version as the page stylesheet, and nonexistent `dashboard.js` references and missing favicon paths were removed. The home page’s browse and sign-in buttons now point to real page locations. This cleanup is verified by source search only; no live browser request was run after the change.

## 9. Remaining CRUD behavior

- **Create movie:** checks admin permission and CSRF, validates all movie fields, uploads the image, inserts the row, and redirects. A later logged request returned 302 and the new image returned 200.
- **Read movies:** `home.php`, `details.php`, and `list_movies.php` use prepared queries. Movie output is escaped with `h()`; invalid and missing movie IDs now return an error instead of using an empty result.
- **Update movie:** `edit.php` loads a movie by validated ID. `update.php` validates the submitted values and can optionally replace its image.
- **Delete movie:** uses POST and CSRF. It blocks deleting a movie that still has bookings so the booking list does not lose its joined row.
- **Read and update users:** administrator pages validate IDs and escape output. User updates check email format, lengths, and duplicate username/email values.
- **Delete user:** uses POST and CSRF. It blocks deleting the current admin or a user with bookings.
- **Registration/login:** new accounts are non-admin; login verifies hashed passwords. The live schema mismatch described above still needs inspection.

The supplied dumps do not add unique indexes for username/email, so the PHP duplicate checks protect ordinary form submissions but are not a database-level guarantee against simultaneous requests. Adding unique indexes should be done only after checking existing data for duplicates.

## 6. Output and links

Database values are escaped with `h()` before they enter HTML. Admin links are hidden from ordinary users, and handlers still enforce the role. The movie list headings now match the description and quality values.

The XAMPP access log showed requests to `/docs/5.1/dist/js/bootstrap.bundle.min.js` and `dashboard.js` returning 404. The Bootstrap script now uses the matching CDN URL, pages no longer request the missing `dashboard.js`, and the sample `/docs/.../favicons` references were removed. The home page’s browse/sign-in buttons and dashboard link now point to working routes.

The remaining `href="#"` social links and generic contact text are starter-template placeholders, not working features. The search boxes are also display-only; they have no search form or handler.

## Verification summary

| Check | Result |
|---|---|
| PHP syntax (`php -l`) | All 23 project PHP files passed using XAMPP PHP after this review’s final edits. |
| Historical movie upload | One failure confirmed from the PHP log; two later POSTs redirected successfully and an uploaded image was served with HTTP 200. |
| Current upload permission | Folder mode is set for shared write with sticky protection; no live Apache upload could be repeated. |
| MariaDB schema/CRUD | Not tested in this review. XAMPP reports MySQL stopped; starting it requires root access unavailable here. No database rows were changed. |
| Registration schema | Historical HTTP 500 for missing `emri` confirmed; current database schema could not be read. |
| Link cleanup | Missing local Bootstrap and `dashboard.js` references were removed or replaced by static inspection; no live browser run was possible. |

## Files changed in this pass

Movie upload and validation: `addMovie.php`, `update.php`, `movies.php`, `edit.php`, and the `movie_images` folder permissions. Registration and sessions: `register.php`, `index.php`, `login.php`, `loginLogic.php`, `details.php`, and `logout.php`. Broken template assets and routes: `home.php`, `details.php`, `dashboard.php`, `bookings.php`, `list_movies.php`, `movies.php`, `edit.php`, and `editUsers.php`.

## Integrated follow-up: 15 December 2026

This section records the later source review and live HTTP/MariaDB checks. Where it differs from the earlier session notes above, this follow-up is the current result. The browser automation service could not start because its Chromium binary is missing, so these are HTTP integration checks rather than browser visual checks.

### User update omitted the ID binding

**Cause:** `updateUsers.php` prepared an update with `WHERE id = :id`, but did not bind `:id`. PDO could not execute the update with all placeholders supplied.

**Original code:**

```php
$prep = $conn->prepare('UPDATE users SET emri=:emri, username=:username, email=:email WHERE id=:id');
$prep->bindParam(':emri', $emri);
$prep->bindParam(':username', $username);
$prep->bindParam(':email', $email);
$prep->execute();
```

**Corrected code:**

```php
$prep->bindParam(':emri', $emri);
$prep->bindParam(':username', $username);
$prep->bindParam(':email', $email);
$prep->bindParam(':id', $id);
$prep->execute();
```

**Why it works:** Every named placeholder in the SQL now has a bound value. The live HTTP test edited a temporary account and confirmed only the row with that ID changed.

### Booking could use the wrong movie in a second tab

**Cause:** `details.php` saved the selected movie ID in `$_SESSION['movie_id']`; opening another movie detail page overwrote that shared session value before the first tab submitted its form.

**Original code:**

```php
$_SESSION['movie_id'] = $id;
// book.php later read $_SESSION['movie_id']
```

**Corrected code:**

```html
<input type="hidden" name="movie_id" value="<?php echo h($movie_data['id']); ?>">
```

```php
$movie_id = filter_input(INPUT_POST, 'movie_id', FILTER_VALIDATE_INT);
```

The handler checks that the ID is a positive integer and confirms that the movie exists before inserting the booking. Each form now submits the ID of the movie shown on that page. The live HTTP test verified the form field and successfully created a booking for the submitted movie.

### Declined bookings looked pending

**Cause:** `decline.php` set `is_approved` to `'false'`, which is also the value used for a new pending booking.

**Original and corrected statements:**

```php
// Original
UPDATE bookings SET is_approved = 'false' WHERE id = :id

// Corrected
UPDATE bookings SET is_approved = 'declined' WHERE id = :id
```

The existing column is `VARCHAR`, so it supports the distinct value without a migration. The page labels `false`, `true`, and `declined` as Pending, Approved, and Declined. Live HTTP checks confirmed each state transition in MariaDB.

### Booking actions returned to the wrong admin page

**Cause:** Both booking action handlers redirected to the movie list even though the buttons are on the booking management page.

**Original code:**

```php
header('Location: list_movies.php');
```

**Corrected code:**

```php
header('Location: bookings.php');
```

**Why it works:** After approving or declining a booking, the administrator returns to the list where the booking status is shown. The status itself remains saved in the database.

### Replaced or deleted movie posters stayed on disk

**Cause:** Updating a movie’s `movie_image` changed the database row but left the previous image file behind. Deleting a movie removed the row but also left its poster behind.

**Original pattern:**

```php
$prep->execute();
// The old movie_images file was not checked or removed.
```

**Corrected pattern:** After the database update or delete, the handler checks whether another movie row still references the old filename. It removes the local file only when the count is zero and the stored value is a plain filename. If the update query fails, it removes the newly uploaded file instead.

**Why it works:** The database remains the source of truth for whether an image is in use, and path validation prevents a stored value from being treated as an arbitrary filesystem path. The live test replaced and then deleted a temporary poster and confirmed both unused files were removed.

### Database and runtime follow-up

The earlier registration log showed `Unknown column 'emri'`; that was a schema mismatch at the time of the historical request. In this follow-up, the configured `mms` database was inspected read-only through PDO. Its `users.emri`, movie columns, and `bookings.is_approved` columns match the application, and all three tables are auto-incrementing InnoDB tables. The current schema therefore has no missing `emri` column. The original request error is not reproducible against the current database.

Apache and MariaDB processes were both running. `/opt/lampp/lampp status` misleadingly reported MySQL stopped because it could not read its PID file; the running `mysqld` process and successful PDO queries confirmed the service was available.

The integration checks created temporary test accounts, a movie, an image, and a booking through the app’s HTTP handlers, then removed those test records. Final row counts match the starting counts: **4 users, 3 movies, and 1 booking**. Auto-increment counters advanced as expected from the temporary inserts. No existing row was edited or deleted.

The folder `movie_images` remains mode `1733` because this workspace does not permit changing its group/ACL for Apache’s `daemon` worker. This lets the web server save uploads, but the “other” write bit is broader than ideal. A machine administrator should set the folder owner/group to the actual Apache worker account and replace this workaround with group/ACL write access when permitted.

## Session navigation follow-up: 15 December 2026

### Root cause

The home-page link itself was conditional: it shows **My Account** and links to `dashboard.php` only when `$_SESSION['id']` exists. With a fresh guest session, it shows **Sign in** and links to `login.php`. The dashboard also checked for a session ID, but it opened `config.php` before checking access. The logout handler unnecessarily opened the database connection before clearing the session. If the database connection failed, logout could stop before removing the session, leaving the homepage with an active session ID and showing **My Account**. A guest hitting the dashboard during a database outage could also see a database error before the login redirect.

With Apache and MariaDB running, I could not reproduce a stale session after logout using fresh, separate guest and authenticated cookie sessions. Logout worked in that environment. The fixes remove the failure path and make the authentication check run before dashboard database work.

### Original and corrected code

**Original dashboard order:**

```php
include_once('auth.php');
include_once('config.php');

if (empty($_SESSION['id'])) {
    header('Location: login.php');
    exit;
}
```

**Corrected dashboard order:**

```php
include_once('auth.php');
requireLogin();
include_once('config.php');
```

The helper stops guest requests before opening the database connection. Admin-only pages continue to use `requireAdmin()`, which checks login first and then checks `$_SESSION['is_admin']`.

**Original logout dependency:**

```php
session_start();
include_once('config.php');
session_destroy();
$_SESSION = [];
```

**Corrected logout sequence:**

```php
session_start();
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    // Expire the cookie using its configured path and domain.
    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
}
session_destroy();
```

The database include was removed because logout does not query the database. Session values are cleared, the browser cookie is expired, and then the server-side session is destroyed.

### Session verification

Two isolated HTTP cookie sessions were used: one guest session and one authenticated test account. The guest saw **Sign in**, and direct requests to the dashboard and administrator pages redirected to login. The authenticated user saw **My Account**, opened the personal dashboard, and received HTTP 403 on administrator-only movie pages. After logout, the PHP session cookie was expired, the same session saw **Sign in**, and direct dashboard access redirected to login. The temporary test account was deleted after the checks.

The automation environment still lacks Chromium, so these were isolated HTTP session tests rather than a visible browser-window test.

The authentication test submitted no booking. A later read-only check found a new booking for an existing account, so it was preserved. Current live row counts are 4 users, 3 movies, and 2 bookings; there are no temporary `codex_` accounts remaining.

### Current verification status

- All 23 project PHP files passed XAMPP PHP syntax checks after integration.
- Live HTTP/MariaDB checks passed for registration, duplicate registration rejection, login/logout, non-admin denial, user booking history, admin access, movie creation with PNG upload, movie edit with image replacement, user edit, booking creation, approval, decline, safe deletion blocking, movie deletion, and deletion of a separate user without bookings.
- The site served the public homepage, registration, login, and movie detail pages with HTTP 200. Protected admin pages redirected unauthenticated visitors to login; a logged-in ordinary user received HTTP 403 for movie administration.
- The test-created data was cleaned up; table row counts returned to their starting values.
- Desktop/mobile visual rendering is not browser-verified because the available Playwright browser could not launch without Chromium. The CSS contains a mobile breakpoint and reduced-motion handling; those styles were checked in source only.

## Final source scan — 22 December 2026

This pass reviewed the PHP routes, handlers, forms, and SQL files. The table records the original findings. See [the follow-up](#fixes-from-the-final-scan) for their current status.

| Priority | Finding and cause | Suggested correction |
|---|---|---|
| High before sharing the site | The SQL dumps in [database/](database/) are under Apache’s document root and contain sample accounts and password hashes. There is no access rule for the folder in the project. Whether the running server serves these files could not be checked. | Keep dumps and migration files outside the public directory, or deny HTTP access to that directory in Apache. |
| High | [The legacy migration](database/migrate_legacy_schema.sql) drops `users.confirm_password`. Running the whole file to add a missing booking column would also remove that column and its stored values if it exists. | Inspect the live columns first and apply only the necessary change. If an old confirmation column prevents new registrations, make it nullable after checking its definition. No migration was needed on the database inspected during the earlier live pass. |
| Medium | [Booking validation](book.php#L22) rejects past dates but accepts a showtime that has already passed today. It also checks only the minimum ticket count, although the database column has a finite integer range. | Validate the combined date and showtime against the current time in the application timezone. Check ticket count against an explicit upper bound before the insert. |
| Medium | [Registration](register.php#L19), [movie creation](addMovie.php#L16), [movie editing](update.php#L14), [user editing](updateUsers.php#L16), and [booking](book.php#L24) call `trim()` on submitted values before checking their type. A value of the wrong type can produce a PHP error instead of a form validation message. | Check that each text value is a string before trimming it. Return HTTP 400 or a clear validation message for invalid values. |
| Medium | [Session guards](auth.php#L2) trust the ID and role stored at sign-in. [Account deletion](deleteUsers.php#L18) does not invalidate another browser’s existing session, so a deleted account can still be treated as signed in until that session ends. | Check that the account still exists on protected requests and read its current role before allowing admin actions. Keep the initial guest redirect before database work. |
| Medium | The [schema](database/mms.sql) has no unique constraints on usernames or emails and no foreign keys for bookings. The PHP duplicate and booking checks are separate from writes. Two overlapping requests can pass the checks before either write finishes. | Inspect duplicates and orphaned rows first. After reviewing the data, plan unique constraints and foreign keys with restrictive deletion rules. |
| Low | [Registration](index.php#L67), [booking](details.php#L108), [movie forms](movies.php#L95), and [user editing](editUsers.php#L95) reuse `id="floatingInput"` for multiple fields on the same page. This can send label clicks or assistive technology to the wrong field. | Give each control its own ID and use that ID in its matching label’s `for` attribute. Preserve the field’s `name` so PHP still receives the same key. |
| Low | [Sign in](login.php#L74) and [registration](index.php#L89) show “Remember me,” but the checkbox has no submitted name and no PHP handler. | Remove the checkbox until persistent sign-in is implemented. |
| Low | [Approval](approve.php#L19), [decline](decline.php#L19), [user update](updateUsers.php#L35), and [user deletion](deleteUsers.php#L30) can redirect as if an action succeeded even when its ID refers to a record that no longer exists. | Check that the target exists and return a clear missing-record message. An unchanged update can be valid, so zero changed rows alone does not establish that the record is missing. |

### Two examples to keep for your own projects

`trim($_POST['emri'] ?? '')` assumes the submitted value is text. Check the type before calling a string function.

```php
$emri = $_POST['emri'] ?? '';
if (!is_string($emri)) {
    http_response_code(400);
    exit('Enter a valid name.');
}
$emri = trim($emri);
```

The `name` attribute supplies the POST key. The `id` connects the form field to its label.

```html
<label for="register-name">Name</label>
<input id="register-name" name="emri" type="text" required>
```

### Status of the earlier changes

- The cinema theme and layouts, PDO changes, booking status values, and poster handling are recorded in the earlier sections and the learning guides.
- The previous session review found a code path where a database connection failure could interrupt logout. It did not reproduce the user’s exact symptom while the database was healthy. Logout now works without a database connection, and the dashboard checks login before opening one.
- All 23 PHP files passed a fresh XAMPP PHP syntax scan. The configured local Apache address refused connections during this pass, so runtime findings above come from source inspection. See [the testing report](TESTING_REPORT.md) for the earlier live results.

## Fixes from the final scan

| Finding | Change |
|---|---|
| SQL downloads | [Apache access rule](database/.htaccess) denies HTTP access to the database directory. An isolated Apache instance returned 403 for both dumps and both migration scripts. |
| Destructive legacy migration | Removed the column drop. The legacy script adds the booking status column when it is missing. An isolated MariaDB check confirmed that a value in the old confirmation column survives. |
| Past screenings and large ticket counts | The booking handler compares the parsed date and showtime together with the current time. The server and form cap the ticket count at the signed MariaDB integer limit. |
| Wrong form value types | `postText()` checks that submitted text is a string before downstream validation. Invalid values get HTTP 400. |
| Stale sessions | Protected requests check the account and its current role in MariaDB. Guests still redirect before connecting. The homepage and details page also refresh the session before displaying account links. |
| Database integrity | Both fresh install dumps now enforce unique usernames and emails and require bookings to reference existing users and movies. The [existing database migration](database/add_integrity_constraints.sql) includes read-only checks and commented SQL for review. The live schema still needs this migration to enforce those rules. |
| Duplicate field IDs | Each affected label now targets its own input ID. The POST field names stay the same. |
| Inactive checkbox | Removed “Remember me” from both account forms. |
| False success for missing records | Approval, decline, user edits and user deletion return 404 when the target is missing. PDO counts matched rows so saving the same values still succeeds. |

For a protected page, the session ID identifies which row to fetch. The database row supplies the current role. That distinction lets the site recognize ordinary sign-in while rejecting an old session after account deletion or a role change.
