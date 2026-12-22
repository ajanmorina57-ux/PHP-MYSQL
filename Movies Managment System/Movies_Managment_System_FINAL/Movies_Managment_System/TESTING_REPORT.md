# Testing report

## Stylesheet regression verification

- Before the fix, Chromium on the actual localhost XAMPP site showed zero applied CSS rules on nested PHP URLs. The stylesheet request was served as HTML. With the browser cache disabled after the fix, both the ordinary and nested public routes loaded HTTP 200 `text/css` and applied the stylesheet.
- A separate localhost XAMPP Apache instance with disposable MariaDB data checked 15 page states across 320, 390, 768, and 1440 pixels. Each page was loaded through a nested URL first to verify the redirect and preserved query string. Checks covered the stylesheet URL and parsed rules, navigation, keyboard access to the skip link, image loading and poster sizing, and horizontal page overflow.
- Desktop and phone screenshots were captured. Visual review identified excess mobile space above admin content and off-screen table actions. The final layout keeps admin navigation compact and stacks labeled table fields on phones.
- Registration, login, logout, poster upload and replacement, movie and user edits and deletion, booking, approvals, declines, and role restrictions passed the browser regression checks. PHP lint passed for all 29 files. The authenticated tests used disposable data.

## Dark cinema redesign

- Chromium checked all ten page templates, including guest, customer, and administrator views, plus empty bookings and a missing movie error. Widths of 320, 390, 768, and 1440 pixels passed document overflow, form label, and image loading checks. Desktop and phone screenshots were reviewed.
- Browser form checks passed for registration, password mismatch, sign-in success and failure, ticket booking, approval and decline, user edit, poster upload and replacement, movie deletion, blocked user deletion with a booking, user deletion, and logout. Guest redirects and customer access restrictions also passed.
- All 29 PHP files passed lint. Checked contrast pairs for body copy, secondary text, controls, errors, and status labels met a 4.5:1 ratio or better.

Verification used a temporary app copy with a disposable MariaDB database. The live installation was not used for these tests.

## Follow-up verification

- XAMPP PHP lint passed for all 23 PHP files.
- Both SQL dumps imported into disposable MariaDB databases with the new unique indexes and foreign keys. The legacy migration preserved an existing confirmation value.
- PHP and MariaDB HTTP checks passed for guest redirects, sign-in, ordinary and administrator permissions, invalid form value rejection, past screenings including an earlier time on the same day, the ticket count limit, and successful future booking.
- Missing admin action targets returned 404. Repeating an approval or decline and saving an unchanged user edit succeeded. A user with bookings could not be deleted. Deleting a test user after removing its test booking ended dashboard access in that session. A role change restricted an existing admin session, and logout continued to work.
- A separate Apache instance served the public stylesheet and returned 403 for each SQL file in the protected database directory.

These checks used temporary services. The user's live database was not changed. Visual browser checks were outside this follow-up.

## Final scan — 22 December 2026

| Check | Result |
|---|---|
| Syntax | All 23 application PHP files passed the XAMPP PHP syntax check. |
| Source | Reviewed auth and admin guards, forms and handlers, CRUD, poster handling, booking states and SQL files. See the [open findings](BUG_FIX_REPORT.md#final-source-scan--22-december-2026). |
| Live web requests | The connection to Apache on `127.0.0.1:80` was refused, so guest redirects, movie details and dump accessibility could not be retested during this scan. |
| Browser and database | Browser and MariaDB integration checks were not repeated during this documentation pass. The results below come from the earlier live checks. |

**Test date:** 15 December 2026  
**Application:** local XAMPP Apache/PHP with MariaDB database `mms`

## Environment

- Apache served the application over HTTP.
- The XAMPP status script printed a MySQL PID-file permission warning, but process inspection showed XAMPP `mysqld` running. A read-only PDO connection confirmed MariaDB was available.
- The browser automation runtime could not launch because Chromium was not installed at the path it expects. Tests below used HTTP requests and MariaDB queries; they were not real browser or screenshot tests.
- Live schema inspection showed `users`, `movies`, and `bookings` match the application fields. The database contained 4 users, 3 movies, and 1 booking before testing.

## Passed checks

| Area | Result |
|---|---|
| PHP syntax | All 23 PHP files passed XAMPP PHP `-l`. |
| Public pages | Homepage, register, login, and movie details returned HTTP 200. |
| Authentication | Temporary account registration and login succeeded; logout redirected to login and the signed-out session could not access the dashboard. |
| Registration rules | New accounts received the non-admin role; duplicate username/email registration was rejected. |
| Permissions | An ordinary account received HTTP 403 for admin movie management. A temporary admin could open admin pages. |
| Separate session states | Guest and authenticated sessions used separate cookie jars. Guest homepage/direct requests and post-logout requests redirected to login; the authenticated user reached the dashboard and could not open admin-only movie pages. |
| Logout | Logout expired the PHP session cookie, and the same session then saw the guest navigation link. |
| User CRUD | Temporary user update succeeded with the `:id` binding; admin deletion of a separate user without bookings succeeded. |
| Movie CRUD | Admin created a movie with a PNG image, edited the movie and replaced the image, then deleted it after removing its test booking. |
| Image handling | Upload created a poster file. Replacing and deleting test movie records removed unreferenced poster files. |
| Booking | Form submitted its own movie ID; the handler created a pending booking for the correct movie. |
| Approval status | Admin action changed Pending to Approved, then Declined. Declined is distinct from pending; each action redirects back to the booking list. |
| Safe deletion | Deleting a movie with a booking returned HTTP 409 and left the movie intact. |
| Database cleanup | Temporary users, movie, booking, and poster files were cleaned up. Final row counts returned to 4 users, 3 movies, and 1 booking. |
| Source references | Inert admin search controls, stale Hugo metadata, and old local `dashboard.js`/Bootstrap docs script paths were removed from the views. |

## Not verified

- Desktop and mobile visual appearance, interactive navigation collapse, keyboard focus appearance, and reduced-motion behavior were not checked in a rendered browser. The responsive CSS is present, but source inspection cannot establish visual quality at a given viewport.
- Real image upload was exercised over HTTP, not through a browser file picker.
- Session checks used isolated HTTP cookie sessions. A visible browser-window session test remains unavailable because Chromium is missing from the browser automation runtime.

## Live database note after the session checks

The earlier CRUD integration run started and ended with 4 users, 3 movies, and 1 booking. A later read-only check during this session task found 4 users, 3 movies, and 2 bookings. The additional booking belongs to an existing account; the session tests did not submit a booking, and I left this row untouched. There are no temporary `codex_` test accounts left in the database.
- Because tests inserted temporary rows, MariaDB's `AUTO_INCREMENT` counters advanced. Existing table rows were unchanged, and final row counts matched the starting counts.
- The movie image directory's owner/group/ACL could not be narrowed in this workspace; it remains mode `1733` to permit Apache uploads.

## How to repeat a manual browser check

1. Start XAMPP Apache and MariaDB.
2. Open `http://localhost/PHP-MYSQL/PHP-MYSQL/Movies%20Managment%20System/Movies_Managment_System_FINAL/Movies_Managment_System/home.php`.
3. Inspect the homepage at desktop width and a phone width around 390 CSS pixels.
4. Register a disposable account, sign in, book one of the sample movies, and confirm the status in the booking page.
5. Sign in as an administrator to add/edit a movie and test the approval/decline buttons.
6. Remove only the disposable records after testing.

Do not import a full SQL dump over the existing `mms` database to repeat these checks.
