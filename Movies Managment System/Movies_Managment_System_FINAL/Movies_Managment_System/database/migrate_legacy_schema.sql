-- Select the correct MMS database and inspect its existing columns first.
-- If users.confirm_password still exists and is required, review its type
-- with SHOW CREATE TABLE users and make it nullable separately.
-- Leave any saved values in that column intact.
ALTER TABLE bookings ADD COLUMN IF NOT EXISTS is_approved VARCHAR(255) NOT NULL DEFAULT 'false';
