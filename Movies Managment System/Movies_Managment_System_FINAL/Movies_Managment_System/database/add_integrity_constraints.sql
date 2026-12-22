-- For an existing installation. Select the intended database first.
-- Run these read-only queries before planning the ALTER statements.
SELECT username, COUNT(*) AS copies FROM users GROUP BY username HAVING COUNT(*) > 1;
SELECT email, COUNT(*) AS copies FROM users GROUP BY email HAVING COUNT(*) > 1;
SELECT bookings.id FROM bookings
LEFT JOIN users ON users.id = bookings.user_id
LEFT JOIN movies ON movies.id = bookings.movie_id
WHERE users.id IS NULL OR movies.id IS NULL;

-- Review all results and the current indexes and foreign keys.
-- Use these statements only after all three queries return zero rows
-- and the equivalent constraints do not already exist. Run in maintenance
-- time because the changes can lock tables and MariaDB commits DDL separately.
-- ALTER TABLE users
--   ADD UNIQUE KEY uq_users_username (username),
--   ADD UNIQUE KEY uq_users_email (email);
-- ALTER TABLE bookings
--   ADD CONSTRAINT fk_bookings_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE RESTRICT,
--   ADD CONSTRAINT fk_bookings_movie FOREIGN KEY (movie_id) REFERENCES movies (id) ON DELETE RESTRICT;
