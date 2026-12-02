-- ParkWise migration 002: separate first, middle and last names.
-- full_name stays, but becomes a generated column, so every screen and report keeps working.
-- BACK UP FIRST:  mysqldump -u root parkwise > parkwise_backup.sql
-- Run ONCE:       mysql -u root parkwise < database/migrations/002_split_user_names.sql
--
-- Existing names are split on spaces: the first word becomes the first name, the last word the last name,
-- and any words in between the middle name. A one-word name becomes the first name with an empty last name.
-- Review the result with: SELECT id, first_name, middle_name, last_name FROM users;

ALTER TABLE users
  ADD first_name VARCHAR(60) NOT NULL DEFAULT '' AFTER id,
  ADD middle_name VARCHAR(60) DEFAULT NULL AFTER first_name,
  ADD last_name VARCHAR(60) NOT NULL DEFAULT '' AFTER middle_name;

UPDATE users SET full_name = TRIM(REGEXP_REPLACE(full_name, '\\s+', ' '));
UPDATE users SET
  first_name = LEFT(SUBSTRING_INDEX(full_name, ' ', 1), 60),
  last_name = IF(LOCATE(' ', full_name) > 0, LEFT(SUBSTRING_INDEX(full_name, ' ', -1), 60), ''),
  middle_name = NULLIF(LEFT(TRIM(SUBSTRING(full_name,
      CHAR_LENGTH(SUBSTRING_INDEX(full_name, ' ', 1)) + 2,
      GREATEST(CHAR_LENGTH(full_name) - CHAR_LENGTH(SUBSTRING_INDEX(full_name, ' ', 1)) - CHAR_LENGTH(SUBSTRING_INDEX(full_name, ' ', -1)) - 2, 0))), 60), '');

ALTER TABLE users
  ALTER first_name DROP DEFAULT,
  ALTER last_name DROP DEFAULT,
  DROP COLUMN full_name,
  ADD full_name VARCHAR(185) GENERATED ALWAYS AS (CONCAT_WS(' ', first_name, NULLIF(middle_name, ''), NULLIF(last_name, ''))) STORED AFTER last_name;
