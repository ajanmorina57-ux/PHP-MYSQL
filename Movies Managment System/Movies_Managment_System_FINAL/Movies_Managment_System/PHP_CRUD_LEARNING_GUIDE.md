# PHP and PDO CRUD guide based on this project

This guide follows the style already used in this Movie Management System: procedural PHP, one form page and one handler page, PDO, and PHP mixed with HTML. It adds a safe order for the steps so common form and database bugs are easier to find.

## The pattern you already use

Most features follow this path:

1. A page reads information from MySQL and displays it.
2. An HTML form sends values to a separate PHP handler.
3. The handler reads `$_POST`, validates the values, prepares SQL, binds values, and calls `execute()`.
4. The handler redirects to a page that shows the result.

For example, `movies.php` sends the new movie form to `addMovie.php`; `edit.php` sends changes to `update.php`; and `details.php` sends a booking to `book.php`. Keeping this path in mind makes debugging easier: start at the form's `action`, then follow each value into the handler and the matching database column.

## What goes in each request variable

- `$_GET['id']` is useful for choosing which record to read, such as `edit.php?id=4`.
- `$_POST['movie_name']` is used for values sent by a form that creates or changes a record.
- `$_SESSION['id']` identifies the signed-in user across pages. Do not trust a user ID sent in a hidden form field for ownership; take it from the session.
- `$_FILES['movie_image']` contains an uploaded file. A file input does not arrive as a normal `$_POST` value.

Treat every request value as text from the outside world. Check that it exists and has the type and range your page expects before using it.

## The safe order inside a handler

Keep the steps in this order:

1. Start or check the session and check the user's permission.
2. Confirm the request method and verify its CSRF token for a change.
3. Read the submitted values.
4. Validate the raw values.
5. Prepare SQL and bind values.
6. Execute the query.
7. Redirect and call `exit` so the handler stops.

The order matters. For example, validate the original password before calling `password_hash()`. A hash of an empty password is still a nonempty string, so checking the hash does not tell you whether the user left the field blank.

## Create: insert one row

This is the same PDO shape used by the movie and registration handlers:

```php
$movie_name = trim($_POST['movie_name'] ?? '');
$movie_desc = trim($_POST['movie_desc'] ?? '');
$movie_quality = trim($_POST['movie_quality'] ?? '');
$movie_rating = filter_input(INPUT_POST, 'movie_rating', FILTER_VALIDATE_INT);
$movie_image = $safeImageFileName; // Set after validating and saving the uploaded image.

if ($movie_name === '' || $movie_desc === '' || $movie_quality === '' || $movie_rating === false) {
    exit('Enter all required movie details.');
}

$sql = 'INSERT INTO movies (movie_name, movie_desc, movie_quality, movie_rating, movie_image)
        VALUES (:movie_name, :movie_desc, :movie_quality, :movie_rating, :movie_image)';
$insertMovie = $conn->prepare($sql);
$insertMovie->bindParam(':movie_name', $movie_name);
$insertMovie->bindParam(':movie_desc', $movie_desc);
$insertMovie->bindParam(':movie_quality', $movie_quality);
$insertMovie->bindParam(':movie_rating', $movie_rating);
$insertMovie->bindParam(':movie_image', $movie_image);
$insertMovie->execute();

header('Location: list_movies.php');
exit;
```

Before writing an `INSERT`, compare three things: the form field names, the PHP variables, and the column names. Also check every required table column. In this project, registrations failed on databases where `is_admin` was required but the insert did not provide it. Bookings also need an initial `is_approved` value.

## Read: fetch rows and display them

```php
$sql = 'SELECT id, movie_name, movie_rating FROM movies ORDER BY movie_name';
$selectMovies = $conn->prepare($sql);
$selectMovies->execute();
$movies_data = $selectMovies->fetchAll(PDO::FETCH_ASSOC);
```

Use `fetch()` for one row, such as a movie selected by ID. Check whether it returned a row before using its fields. Use `fetchAll()` for a list. When a query needs a submitted ID, bind it as a value:

```php
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    http_response_code(400);
    exit('A valid ID is required.');
}

$selectMovie = $conn->prepare('SELECT * FROM movies WHERE id = :id');
$selectMovie->bindParam(':id', $id);
$selectMovie->execute();
$movie_data = $selectMovie->fetch(PDO::FETCH_ASSOC);
```

Prepared statements keep a value such as an ID separate from the SQL instructions. They do not escape text when you later print it into HTML.

## Update: change one row by ID

Put the ID in the `WHERE` clause. Avoid changing the primary key as part of an ordinary edit:

```php
$sql = 'UPDATE movies SET movie_name = :movie_name WHERE id = :id';
$updateMovie = $conn->prepare($sql);
$updateMovie->bindParam(':movie_name', $movie_name);
$updateMovie->bindParam(':id', $id);
$updateMovie->execute();
```

Check that the ID is valid and that the user is allowed to edit that row. A `readonly` or hidden ID field only helps the form; a user can change it before sending the request. The handler must still validate it and enforce permission.

## Delete: use POST and protect the action

Deleting changes data, so use a form with `method="post"`, not a link that runs when opened. Include a CSRF token and the record ID:

```html
<form action="delete.php" method="post">
  <input type="hidden" name="csrf_token" value="...">
  <input type="hidden" name="id" value="...">
  <button type="submit">Delete</button>
</form>
```

In the handler, require an administrator, check the token, validate the ID, then run `DELETE FROM movies WHERE id = :id`. Check whether the row has bookings before deleting it. Otherwise a booking may remain in the database but disappear from a page that uses `INNER JOIN`.

## Login and permissions

This project stores login state in `$_SESSION`. After a password passes `password_verify()`, regenerate the session ID and save the user's ID and role. Use `requireLogin()` for signed-in pages and `requireAdmin()` for admin pages and every admin handler. Hiding an admin link is only a display choice; it does not stop someone from requesting the handler directly.

When a form changes data, also verify its CSRF token. This helps ensure that the request came from a form rendered by your own site. The project keeps these small helpers in `auth.php` so the same check is used on multiple pages.

Check access before opening a database connection for a protected page. A guest should get the login redirect even when the database is temporarily unavailable:

```php
session_start();
include_once('auth.php');
requireLogin();
```

`requireLogin()` redirects a guest before connecting, then loads the current user for a signed-in request. A deleted account loses access on its next request.

Logout usually does not need the database. Clear the session values, expire its cookie, and destroy the server-side session. Avoid adding unrelated database work before these steps, because a database error could prevent logout from finishing.

## Show database values safely

Escape values at the point where they enter HTML:

```php
<h2><?php echo h($movie_data['movie_name']); ?></h2>
```

`h()` uses `htmlspecialchars()` for HTML output. Use it for text, attribute values, and IDs printed into links or forms. SQL placeholders protect SQL; `h()` protects HTML. They solve different problems.

## Uploading an image

For a file form, use both `method="post"` and `enctype="multipart/form-data"`. In PHP, read `$_FILES['movie_image']`, check its upload status and size, check its content type, give it a generated filename, and save it with `move_uploaded_file()`. Store only the generated filename in MySQL. Do not assume the browser supplied a safe filename or a real image just because the input says `type="file"`.

## A debugging checklist you can reuse

When a feature fails, trace it in this order:

1. **Find the form:** What are its `action`, `method`, field `name`s, and `enctype`?
2. **Follow one value:** Does that exact field name arrive in `$_POST`, `$_GET`, `$_FILES`, or the session?
3. **Check the handler:** Is the value validated before hashing, saving, or building a query?
4. **Compare the SQL and schema:** Does every column exist? Are required columns supplied? Do the columns and values line up?
5. **Check the result:** Does `fetch()` return a row? Does `execute()` succeed? Is an error hidden or printed too early?
6. **Check the response:** Does the handler redirect after success and stop with `exit`?
7. **Check the output:** Is database text escaped before it becomes HTML?
8. **Check access:** Does the handler itself verify login, role, and CSRF token?

For database work, confirm XAMPP's MariaDB is running and that `config.php` points at the database you imported. The two SQL dumps are aligned with the application. For an older database, inspect its columns first and apply only the needed SQL change. The [legacy migration file](database/migrate_legacy_schema.sql) contains a column drop that removes stored values.

## Three checks that prevent subtle CRUD bugs

### Bind every placeholder

If the SQL contains `:id`, bind it just like the other values. A query can look correct but still fail at `execute()` when one placeholder has no value:

```php
$sql = 'UPDATE users SET emri = :emri WHERE id = :id';
$updateUser = $conn->prepare($sql);
$updateUser->bindParam(':emri', $emri);
$updateUser->bindParam(':id', $id);
$updateUser->execute();
```

Before running a query, compare the names after each colon with the `bindParam()` calls. They should match one-for-one.

### Send the record ID with the form that displays it

Session values are shared by tabs in the same browser. If a form depends on a record ID, submit that ID with the form and validate it in the handler:

```html
<input type="hidden" name="movie_id" value="<?php echo h($movie_data['id']); ?>">
```

```php
$movie_id = filter_input(INPUT_POST, 'movie_id', FILTER_VALIDATE_INT);
if (!$movie_id || $movie_id < 1) {
    http_response_code(400);
    exit('A valid movie ID is required.');
}
```

The hidden field is still editable by the visitor, so the handler must validate it and confirm the referenced row exists. Hidden fields carry data; they do not prove permission.

### Give each booking status a different value

Choose separate stored values for pending, approved, and declined. If both pending and declined use `'false'`, the page cannot tell them apart. This project stores `'false'`, `'true'`, and `'declined'` and converts them into readable labels when displaying the booking.

## Keep uploaded files in step with the rows

An image upload has two parts: the file on disk and its filename in the database. On an edit, save and validate the new file, update the row, then remove the old file only if no other movie uses it. If the database update fails, remove the new file. On delete, remove the poster only after the row is deleted and no remaining movie references that filename. This avoids both broken posters and unused files.

## User-friendly statuses

Keep database values simple, then translate them for the page:

```php
$statusLabel = $status === 'true'
    ? 'Approved'
    : ($status === 'declined' ? 'Declined' : 'Pending');
```

The database value controls the logic. The label helps a person quickly understand the result.
