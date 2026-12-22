# Movie Management System: code review

## Scope

The folder contains `database/mms.sql` and three JPEG files in `movie_images/`. It does not contain PHP pages, JavaScript, CSS, or application configuration, so application flows, authentication, booking logic, and image path handling cannot be verified from this folder.

## Confirmed import blockers

1. **The booking seed row is malformed** — [`database/mms.sql`](database/mms.sql#L40-L42). The values tuple is missing a comma between `2` and `'E Hane'`, and the `INSERT` is missing its terminating semicolon. The dump cannot be imported as written. The value `'E Hane'` is also suspicious for a `date` field; if it is a weekday label, it should not be treated as a booking date.

2. **Movie image names are unquoted** — [`database/mms.sql`](database/mms.sql#L60-L64). Values such as `zgjoi.jpg` are bare identifiers rather than SQL string values. They should be quoted. As written, MariaDB reports an unknown-column error if it reaches those values.

3. **The movie seed statement is left open** — [`database/mms.sql`](database/mms.sql#L60-L65). The final movie row ends with a comma, and the statement has no semicolon before the next section. This makes the dump syntactically invalid even after quoting image names.

These errors can cause an import to stop before the tables and seed data are fully restored. Depending on the import tool's error handling, earlier table creation may have happened already, leaving a partial database that looks usable but is incomplete.

## Data and behavior risks in the schema

- **Username is stored as an integer** — [`database/mms.sql`](database/mms.sql#L71-L79). Usernames are usually text. Numeric usernames, leading zeroes, and names containing letters cannot be represented correctly by this column.
- **Password confirmation is persisted** — [`database/mms.sql`](database/mms.sql#L76-L78). `confirm_password` should be checked during registration and discarded; storing it duplicates sensitive data. The dump does not reveal whether `password` is hashed, so password handling in application code remains unverified.
- **Booking date and approval are free-form text** — [`database/mms.sql`](database/mms.sql#L30-L38). `date`, `time`, and `is_approved` accept arbitrary strings. Invalid dates/times and inconsistent approval values (for example `true`, `1`, or `approved`) can be stored and misread by the application.
- **Booking references are not enforced** — [`database/mms.sql`](database/mms.sql#L30-L38), [`database/mms.sql`](database/mms.sql#L86-L101). `user_id` and `movie_id` have no foreign keys, so bookings can point to nonexistent users or movies. The booking seed row also references IDs without any matching user seed row.
- **No validation constraints for ticket count or rating** — [`database/mms.sql`](database/mms.sql#L30-L38), [`database/mms.sql`](database/mms.sql#L51-L58). Zero/negative ticket counts and out-of-range ratings can be stored unless application code blocks them.
- **Descriptions may be truncated** — [`database/mms.sql`](database/mms.sql#L51-L58). `movie_desc` is limited to 255 characters, while the provided descriptions are longer. Strict SQL modes may reject inserts; permissive modes may truncate them.

## Missing evidence

No application source files are present in this folder, so this review cannot confirm whether the system uses prepared statements, safely renders user input, hashes passwords, checks authorization, validates bookings, handles failed database connections, or correctly locates the images. These need a source-code review once the PHP application files are available.
