-- ParkWise migration 001: upgrades the original schema (f58dc19) to the current one.
-- BACK UP FIRST:  mysqldump -u root parkwise > parkwise_backup.sql
-- Run ONCE. MySQL/MariaDB DDL cannot be rolled back. Select the database when running:
--   mysql -u root parkwise < database/migrations/001_system_upgrade.sql
SET time_zone = '+08:00';

-- users
ALTER TABLE users
  ADD status_reason TEXT DEFAULT NULL,
  ADD must_change_password TINYINT(1) NOT NULL DEFAULT 0,
  ADD session_version INT NOT NULL DEFAULT 1,
  ADD last_login_at DATETIME DEFAULT NULL;

CREATE TABLE login_attempts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(160) NOT NULL,
  ip_address VARCHAR(45) NOT NULL,
  attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_login_email (email, attempted_at),
  KEY idx_login_ip (ip_address, attempted_at)
) ENGINE=InnoDB;

-- parking_lots: stored counters become derived values; pricing, hours, map and approval are added
CREATE TABLE lot_images (
  id INT AUTO_INCREMENT PRIMARY KEY,
  lot_id INT NOT NULL,
  path VARCHAR(500) NOT NULL,
  is_cover TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_images_lot (lot_id),
  CONSTRAINT fk_images_lot FOREIGN KEY (lot_id) REFERENCES parking_lots(id) ON DELETE CASCADE
) ENGINE=InnoDB;
INSERT INTO lot_images (lot_id, path, is_cover) SELECT id, image_url, 1 FROM parking_lots WHERE image_url <> '';

ALTER TABLE parking_lots DROP FOREIGN KEY parking_lots_ibfk_1;
ALTER TABLE parking_lots DROP CONSTRAINT chk_vacancy;
ALTER TABLE parking_lots
  ADD description TEXT DEFAULT NULL,
  ADD contact_phone VARCHAR(40) DEFAULT NULL,
  ADD latitude DECIMAL(10,7) DEFAULT NULL,
  ADD longitude DECIMAL(10,7) DEFAULT NULL,
  ADD initial_hours INT NOT NULL DEFAULT 1,
  ADD initial_fee DECIMAL(10,2) NOT NULL DEFAULT 25.00,
  ADD grace_minutes INT NOT NULL DEFAULT 0,
  ADD daily_max DECIMAL(10,2) DEFAULT NULL,
  ADD is_24h TINYINT(1) NOT NULL DEFAULT 1,
  ADD opens_at TIME DEFAULT NULL,
  ADD closes_at TIME DEFAULT NULL,
  ADD open_days VARCHAR(27) NOT NULL DEFAULT 'Mon,Tue,Wed,Thu,Fri,Sat,Sun',
  ADD approval_status ENUM('Pending','Approved','Rejected','Suspended') NOT NULL DEFAULT 'Pending',
  ADD approval_note TEXT DEFAULT NULL,
  ADD created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  ADD updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;
-- Existing businesses were already live, and the first hour keeps costing one hourly rate.
UPDATE parking_lots SET initial_fee = hourly_rate, approval_status = 'Approved';
-- Keep the old free-text hours so owners can re-enter them as a schedule.
UPDATE parking_lots SET description = CONCAT('Operating hours: ', hours)
  WHERE hours IS NOT NULL AND hours <> '' AND hours <> 'Open 24/7';
ALTER TABLE parking_lots
  DROP COLUMN owner_display, DROP COLUMN available_spaces, DROP COLUMN rating, DROP COLUMN review_count,
  DROP COLUMN distance, DROP COLUMN hours, DROP COLUMN image_url,
  DROP KEY owner_id, ADD KEY idx_lots_owner (owner_id), ADD KEY idx_lots_approval (approval_status),
  ADD CONSTRAINT fk_lots_owner FOREIGN KEY (owner_id) REFERENCES users(id),
  ADD CONSTRAINT chk_capacity CHECK (total_spaces >= 0),
  ADD CONSTRAINT chk_rates CHECK (hourly_rate >= 0 AND initial_fee >= 0 AND initial_hours >= 1 AND grace_minutes >= 0);

-- vehicles: one account per plate (the earliest registration wins)
ALTER TABLE vehicles
  MODIFY created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  ADD plate_key VARCHAR(20) NOT NULL DEFAULT '';
UPDATE vehicles SET plate_key = LEFT(UPPER(REPLACE(REPLACE(plate_number, ' ', ''), '-', '')), 20);
DELETE v FROM vehicles v JOIN vehicles older ON older.plate_key = v.plate_key AND older.id < v.id;
ALTER TABLE vehicles MODIFY plate_key VARCHAR(20) NOT NULL, ADD UNIQUE KEY uq_vehicle_plate (plate_key);

-- guards: a single lot per guard becomes a many-to-many assignment
CREATE TABLE guard_assignments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  guard_id INT NOT NULL,
  lot_id INT NOT NULL,
  entrance VARCHAR(100) NOT NULL DEFAULT 'Main entrance',
  shift_hours VARCHAR(80) NOT NULL DEFAULT '8 AM - 4 PM',
  status ENUM('Active','Suspended','Removed') NOT NULL DEFAULT 'Active',
  assigned_by INT DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_guard_lot (guard_id, lot_id),
  KEY idx_assign_lot (lot_id, status),
  CONSTRAINT fk_assign_guard FOREIGN KEY (guard_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_assign_lot FOREIGN KEY (lot_id) REFERENCES parking_lots(id) ON DELETE CASCADE,
  CONSTRAINT fk_assign_by FOREIGN KEY (assigned_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;
INSERT IGNORE INTO guard_assignments (guard_id, lot_id, entrance, shift_hours, status)
  SELECT g.user_id, g.lot_id, g.entrance, g.shift_hours, IF(g.status IN ('Suspended','Revoked'), 'Suspended', 'Active')
  FROM guards g JOIN users u ON u.id = g.user_id;
-- Guards without a login cannot be converted. The old table is kept for reference; drop it when no longer needed.
RENAME TABLE guards TO legacy_guards;

-- parking_sessions: text dates become DATETIME, rates are copied per visit, duplicates are blocked
ALTER TABLE parking_sessions DROP FOREIGN KEY parking_sessions_ibfk_1;
ALTER TABLE parking_sessions
  CHANGE time_in time_in_text VARCHAR(30),
  CHANGE time_out time_out_text VARCHAR(30),
  MODIFY status ENUM('Active','Completed','Voided') NOT NULL DEFAULT 'Active';
ALTER TABLE parking_sessions
  ADD time_in DATETIME DEFAULT NULL AFTER plate_number,
  ADD time_out DATETIME DEFAULT NULL AFTER time_in,
  ADD plate_key VARCHAR(20) NOT NULL DEFAULT '',
  ADD initial_hours INT NOT NULL DEFAULT 1,
  ADD initial_fee DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  ADD grace_minutes INT NOT NULL DEFAULT 0,
  ADD daily_max DECIMAL(10,2) DEFAULT NULL,
  ADD paid_at DATETIME DEFAULT NULL,
  ADD guard_in_id INT DEFAULT NULL,
  ADD guard_out_id INT DEFAULT NULL,
  ADD recorded_out_by VARCHAR(120) DEFAULT NULL,
  ADD void_reason VARCHAR(255) DEFAULT NULL;
UPDATE parking_sessions SET time_in = FROM_UNIXTIME(started_ts), initial_fee = hourly_rate,
  plate_key = LEFT(UPPER(REPLACE(REPLACE(plate_number, ' ', ''), '-', '')), 20);
-- The time-out text has no date, so it is placed inside the last billed hour.
UPDATE parking_sessions
  SET time_out = TIMESTAMP(DATE(time_in + INTERVAL GREATEST(COALESCE(hours, 1) - 1, 0) HOUR), TIME(STR_TO_DATE(time_out_text, '%h:%i %p')))
  WHERE status = 'Completed' AND time_out_text IS NOT NULL AND time_out_text <> '';
UPDATE parking_sessions SET time_out = time_out + INTERVAL 1 DAY
  WHERE time_out IS NOT NULL AND time_out < time_in + INTERVAL GREATEST(COALESCE(hours, 1) - 1, 0) HOUR - INTERVAL 1 MINUTE;
UPDATE parking_sessions SET time_out = GREATEST(COALESCE(time_out, time_in + INTERVAL COALESCE(hours, 1) HOUR), time_in)
  WHERE status = 'Completed';
UPDATE parking_sessions SET paid_at = time_out, recorded_out_by = recorded_by WHERE is_paid = 1;
UPDATE parking_sessions SET receipt_no = NULL WHERE is_paid = 0;
UPDATE parking_sessions SET receipt_no = CONCAT('PW-', DATE_FORMAT(time_in, '%Y%m%d'), '-', LPAD(id, 6, '0')) WHERE is_paid = 1;
-- Void older duplicate active rows so the unique key can be added.
UPDATE parking_sessions s JOIN parking_sessions newer
  ON newer.lot_id = s.lot_id AND newer.plate_key = s.plate_key AND newer.status = 'Active' AND newer.id > s.id
  SET s.status = 'Voided', s.void_reason = 'Duplicate active record found during migration'
  WHERE s.status = 'Active';
ALTER TABLE parking_sessions
  DROP COLUMN session_date, DROP COLUMN time_in_text, DROP COLUMN time_out_text, DROP COLUMN started_ts,
  MODIFY time_in DATETIME NOT NULL,
  MODIFY plate_key VARCHAR(20) NOT NULL,
  ADD active_plate VARCHAR(20) GENERATED ALWAYS AS (IF(status = 'Active', plate_key, NULL)) STORED,
  DROP KEY lot_id,
  ADD UNIQUE KEY uq_active_vehicle (lot_id, active_plate),
  ADD UNIQUE KEY uq_receipt (receipt_no),
  ADD KEY idx_sessions_status (lot_id, status),
  ADD KEY idx_sessions_in (lot_id, time_in),
  ADD KEY idx_sessions_out (lot_id, time_out),
  ADD KEY idx_sessions_plate (plate_key);
ALTER TABLE parking_sessions
  ADD CONSTRAINT fk_sessions_lot FOREIGN KEY (lot_id) REFERENCES parking_lots(id),
  ADD CONSTRAINT fk_sessions_guard_in FOREIGN KEY (guard_in_id) REFERENCES users(id) ON DELETE SET NULL,
  ADD CONSTRAINT fk_sessions_guard_out FOREIGN KEY (guard_out_id) REFERENCES users(id) ON DELETE SET NULL,
  ADD CONSTRAINT chk_times CHECK (time_out IS NULL OR time_out >= time_in);

-- reviews
UPDATE reviews r LEFT JOIN users u ON u.id = r.user_id SET r.user_id = NULL WHERE u.id IS NULL;
DELETE r FROM reviews r JOIN reviews newer ON newer.lot_id = r.lot_id AND newer.user_id = r.user_id AND newer.id > r.id;
UPDATE reviews SET rating = LEAST(5, GREATEST(1, rating));
ALTER TABLE reviews ADD created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;
UPDATE reviews SET created_at = COALESCE(STR_TO_DATE(review_date, '%m/%d/%Y'), created_at);
ALTER TABLE reviews DROP FOREIGN KEY reviews_ibfk_1;
ALTER TABLE reviews DROP COLUMN review_date, DROP KEY lot_id, ADD UNIQUE KEY uq_review (lot_id, user_id);
ALTER TABLE reviews
  ADD CONSTRAINT fk_reviews_lot FOREIGN KEY (lot_id) REFERENCES parking_lots(id) ON DELETE CASCADE,
  ADD CONSTRAINT fk_reviews_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
  ADD CONSTRAINT chk_rating CHECK (rating BETWEEN 1 AND 5);

-- applications and approvals
UPDATE owner_applications a LEFT JOIN users u ON u.id = a.user_id SET a.user_id = NULL WHERE u.id IS NULL;
ALTER TABLE owner_applications ADD created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;
UPDATE owner_applications SET created_at = COALESCE(STR_TO_DATE(submitted_date, '%b %e, %Y'), created_at);
ALTER TABLE owner_applications DROP COLUMN submitted_date, ADD KEY idx_app_status (status),
  ADD CONSTRAINT fk_app_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL;

CREATE TABLE approval_records (
  id INT AUTO_INCREMENT PRIMARY KEY,
  subject_type ENUM('owner_application','business') NOT NULL,
  subject_id INT NOT NULL,
  subject_name VARCHAR(160) NOT NULL,
  decision VARCHAR(30) NOT NULL,
  reason TEXT DEFAULT NULL,
  admin_id INT DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_approval_subject (subject_type, subject_id),
  CONSTRAINT fk_approval_admin FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE notifications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  category ENUM('account','approval','parking','business','review') NOT NULL,
  title VARCHAR(160) NOT NULL,
  body VARCHAR(400) DEFAULT NULL,
  link VARCHAR(255) DEFAULT NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_notif_user (user_id, is_read, created_at),
  CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE notification_opt_outs (
  user_id INT NOT NULL,
  category ENUM('parking','business','review') NOT NULL,
  PRIMARY KEY (user_id, category),
  CONSTRAINT fk_optout_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- activity logs
ALTER TABLE activity_logs
  ADD category ENUM('account','approval','business','guard','parking','review') NOT NULL DEFAULT 'account',
  ADD actor_id INT DEFAULT NULL,
  ADD target_user_id INT DEFAULT NULL,
  ADD lot_id INT DEFAULT NULL,
  ADD created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  ADD KEY idx_logs_created (created_at),
  ADD KEY idx_logs_actor (actor_id),
  ADD KEY idx_logs_lot (lot_id);
UPDATE activity_logs SET note = CONCAT(COALESCE(note, ''), ' [originally logged ', logged_when, ']'),
  category = IF(action LIKE 'Vehicle%' OR action LIKE 'Bill%', 'parking', 'account');
ALTER TABLE activity_logs DROP COLUMN logged_when;
