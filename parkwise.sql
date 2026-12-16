SET NAMES utf8mb4;
CREATE DATABASE IF NOT EXISTS parkwise CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE parkwise;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  first_name VARCHAR(60) NOT NULL,
  middle_name VARCHAR(60) DEFAULT NULL,
  last_name VARCHAR(60) NOT NULL,
  -- Filled in by the database from the name parts; used wherever a name is displayed.
  full_name VARCHAR(185) GENERATED ALWAYS AS (CONCAT_WS(' ', first_name, NULLIF(middle_name, ''), NULLIF(last_name, ''))) STORED,
  -- NULL for guards added by an owner: they sign in at the gate with the business and their name.
  email VARCHAR(160) DEFAULT NULL,
  phone VARCHAR(40) DEFAULT NULL,
  password_hash VARCHAR(255) NOT NULL,
  status ENUM('Active','Warned','Suspended','Revoked','Deactivated') NOT NULL DEFAULT 'Active',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  status_reason TEXT DEFAULT NULL,
  -- The user deactivated the account themselves: the status to restore when they sign in again.
  reactivate_as ENUM('Active','Warned') DEFAULT NULL,
  must_change_password TINYINT(1) NOT NULL DEFAULT 0,
  session_version INT NOT NULL DEFAULT 1,
  last_login_at DATETIME DEFAULT NULL,
  -- When the person agreed to the Terms and Conditions at sign-up. NULL for accounts created by ParkWise or an owner.
  terms_accepted_at DATETIME DEFAULT NULL,
  -- Set when the person confirmed their email with a code. Sign-up accounts cannot sign in before that.
  email_verified_at DATETIME DEFAULT NULL,
  -- Profile picture (file in storage/documents). Guards take it with the camera before they can use the gate terminal.
  photo VARCHAR(255) DEFAULT NULL,
  -- Customers' identity, given at sign-up and checked by the Super Admin. Files are in storage/documents.
  -- Front and back of each card, taken with the camera at sign-up (accounts from before December 16, 2026 have only the front).
  id_type VARCHAR(40) DEFAULT NULL,
  id_file VARCHAR(255) DEFAULT NULL,
  id_file_back VARCHAR(255) DEFAULT NULL,
  license_no VARCHAR(30) DEFAULT NULL,
  license_file VARCHAR(255) DEFAULT NULL,
  license_file_back VARCHAR(255) DEFAULT NULL,
  id_status ENUM('none','pending','verified','rejected') NOT NULL DEFAULT 'none',
  id_note TEXT DEFAULT NULL,
  UNIQUE KEY email (email)
) ENGINE=InnoDB;

CREATE TABLE user_roles (
  user_id INT NOT NULL,
  -- applicant: registered a business, waiting for Super Admin approval; becomes owner when approved
  -- customer: driver account; a customer who applies keeps this role and gains owner when approved
  role ENUM('applicant','owner','guard','superadmin','customer') NOT NULL,
  PRIMARY KEY (user_id, role),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE login_attempts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(160) NOT NULL,
  ip_address VARCHAR(45) NOT NULL,
  attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_login_email (email, attempted_at),
  KEY idx_login_ip (ip_address, attempted_at)
) ENGINE=InnoDB;

-- One-time codes sent by email: confirm a new account's email, or reset a forgotten password. Only a hash is kept.
CREATE TABLE email_codes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT DEFAULT NULL,
  email VARCHAR(160) NOT NULL,
  purpose ENUM('verify','reset') NOT NULL,
  code_hash VARCHAR(255) NOT NULL,
  attempts TINYINT NOT NULL DEFAULT 0,
  expires_at DATETIME NOT NULL,
  used_at DATETIME DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_codes_email (email, purpose, created_at),
  CONSTRAINT fk_codes_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Zamboanga City barangays. Every parking business belongs to one.
CREATE TABLE areas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  city VARCHAR(60) NOT NULL DEFAULT 'Zamboanga City',
  UNIQUE KEY uq_area (city, name)
) ENGINE=InnoDB;

-- The 98 barangays of Zamboanga City
INSERT INTO areas (name) VALUES
('Arena Blanco'), ('Ayala'), ('Baliwasan'), ('Baluno'), ('Boalan'), ('Bolong'), ('Buenavista'), ('Bunguiao'),
('Busay (Sacol Island)'), ('Cabaluay'), ('Cabatangan'), ('Cacao'), ('Calabasa'), ('Calarian'), ('Camino Nuevo'), ('Campo Islam'),
('Canelar'), ('Capisan'), ('Cawit'), ('Culianan'), ('Curuan'), ('Dita'), ('Divisoria'), ('Dulian (Upper Bunguiao)'),
('Dulian (Upper Pasonanca)'), ('Guisao'), ('Guiwan'), ('Kasanyangan'), ('La Paz'), ('Labuan'), ('Lamisahan'), ('Landang Gua'),
('Landang Laum'), ('Lanzones'), ('Lapakan'), ('Latuan (Curuan)'), ('Licomo'), ('Limaong'), ('Limpapa'), ('Lubigan'),
('Lumayang'), ('Lumbangan'), ('Lunzuran'), ('Maasin'), ('Malagutay'), ('Mampang'), ('Manalipa'), ('Mangusu'),
('Manicahan'), ('Mariki'), ('Mercedes'), ('Muti'), ('Pamucutan'), ('Pangapuyan'), ('Panubigan'), ('Pasilmanta (Sacol Island)'),
('Pasobolong'), ('Pasonanca'), ('Patalon'), ('Putik'), ('Quiniput'), ('Recodo'), ('Rio Hondo'), ('Salaan'),
('San Jose Cawa-Cawa'), ('San Jose Gusu'), ('San Roque'), ('Sangali'), ('Santa Barbara'), ('Santa Catalina'), ('Santa Maria'), ('Santo Niño'),
('Sibulao (Caruan)'), ('Sinubung'), ('Sinunoc'), ('Tagasilay'), ('Taguiti'), ('Talabaan'), ('Talisayan'), ('Talon-Talon'),
('Taluksangay'), ('Tetuan'), ('Tictapul'), ('Tigbalabag'), ('Tigtabon'), ('Tolosa'), ('Tugbungan'), ('Tulungatung'),
('Tumaga'), ('Tumalutab'), ('Tumitus'), ('Victoria'), ('Vitali'), ('Zambowood'), ('Zone I (Poblacion)'), ('Zone II (Poblacion)'),
('Zone III (Poblacion)'), ('Zone IV (Poblacion)');

CREATE TABLE parking_lots (
  id INT AUTO_INCREMENT PRIMARY KEY,
  owner_id INT NOT NULL,
  name VARCHAR(150) NOT NULL,
  area_id INT NOT NULL,
  lot_type ENUM('Parking Lot','Parking Building','Basement','Street Parking') NOT NULL DEFAULT 'Parking Lot',
  address VARCHAR(255) NOT NULL,
  is_closed TINYINT(1) NOT NULL DEFAULT 0,
  description TEXT DEFAULT NULL,
  contact_phone VARCHAR(40) DEFAULT NULL,
  latitude DECIMAL(10,7) DEFAULT NULL,
  longitude DECIMAL(10,7) DEFAULT NULL,
  -- Free minutes before any fee; applies to every vehicle type. Capacity and rates are in lot_rates.
  grace_minutes INT NOT NULL DEFAULT 0,
  -- Reservations: minutes a reserved space waits after the arrival time (5 to 15), and the fee added to the bill of a
  -- reserved visit at exit. How many spaces of each vehicle type can be reserved is lot_rates.reserve_slots.
  reservation_grace TINYINT NOT NULL DEFAULT 10,
  reservation_fee DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  -- The gates of the business, one per line; a guard's post is one of them
  entrances VARCHAR(255) NOT NULL DEFAULT 'Main entrance',
  is_24h TINYINT(1) NOT NULL DEFAULT 1,
  opens_at TIME DEFAULT NULL,
  closes_at TIME DEFAULT NULL,
  open_days VARCHAR(27) NOT NULL DEFAULT 'Mon,Tue,Wed,Thu,Fri,Sat,Sun',
  approval_status ENUM('Pending','Approved','Rejected','Suspended') NOT NULL DEFAULT 'Pending',
  approval_note TEXT DEFAULT NULL,
  -- Set when the owner removes the business: it leaves every list, but its visits, receipts and reviews stay.
  removed_at DATETIME DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_lots_owner (owner_id),
  KEY idx_lots_approval (approval_status),
  KEY idx_lots_area (area_id),
  CONSTRAINT fk_lots_owner FOREIGN KEY (owner_id) REFERENCES users(id),
  CONSTRAINT fk_lots_area FOREIGN KEY (area_id) REFERENCES areas(id),
  CONSTRAINT chk_grace CHECK (grace_minutes >= 0),
  CONSTRAINT chk_reservation_rules CHECK (reservation_grace BETWEEN 5 AND 15 AND reservation_fee >= 0)
) ENGINE=InnoDB;

-- Vehicle types a business accepts, each with its own capacity and rates. Copied onto each visit at entry.
-- reserve_slots: how many of the type's spaces customers may reserve at once (0: no reservations for that type).
CREATE TABLE lot_rates (
  lot_id INT NOT NULL,
  vehicle_type ENUM('Car','Motorcycle') NOT NULL,
  capacity INT NOT NULL,
  initial_fee DECIMAL(10,2) NOT NULL,
  initial_hours INT NOT NULL DEFAULT 1,
  hourly_rate DECIMAL(10,2) NOT NULL,
  daily_max DECIMAL(10,2) DEFAULT NULL,
  reserve_slots INT NOT NULL DEFAULT 0,
  PRIMARY KEY (lot_id, vehicle_type),
  CONSTRAINT fk_rates_lot FOREIGN KEY (lot_id) REFERENCES parking_lots(id) ON DELETE CASCADE,
  CONSTRAINT chk_rate_values CHECK (capacity >= 1 AND initial_fee >= 0 AND hourly_rate >= 0 AND initial_hours >= 1 AND (daily_max IS NULL OR daily_max >= 0) AND reserve_slots BETWEEN 0 AND capacity)
) ENGINE=InnoDB;

-- Fixed amenity checklist shown on business pages and used by the Find Parking filters
CREATE TABLE amenities (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(30) NOT NULL,
  name VARCHAR(60) NOT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  UNIQUE KEY uq_amenity_code (code)
) ENGINE=InnoDB;

INSERT INTO amenities (code, name, sort_order) VALUES
('covered', 'Covered Parking', 1), ('cctv', 'CCTV', 2), ('security', 'Security Guard', 3), ('well_lit', 'Well-Lit', 4),
('pwd', 'PWD Accessible', 5), ('restroom', 'Restroom', 7), ('ev', 'EV Charging', 8);

CREATE TABLE lot_amenities (
  lot_id INT NOT NULL,
  amenity_id INT NOT NULL,
  PRIMARY KEY (lot_id, amenity_id),
  KEY idx_lot_amenities_amenity (amenity_id),
  CONSTRAINT fk_la_lot FOREIGN KEY (lot_id) REFERENCES parking_lots(id) ON DELETE CASCADE,
  CONSTRAINT fk_la_amenity FOREIGN KEY (amenity_id) REFERENCES amenities(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE lot_images (
  id INT AUTO_INCREMENT PRIMARY KEY,
  lot_id INT NOT NULL,
  path VARCHAR(500) NOT NULL,
  is_cover TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_images_lot (lot_id),
  CONSTRAINT fk_images_lot FOREIGN KEY (lot_id) REFERENCES parking_lots(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Each business proves that its lot belongs to the owner and that it may operate: verified by the Super Admin before approval.
CREATE TABLE lot_documents (
  id INT AUTO_INCREMENT PRIMARY KEY,
  lot_id INT NOT NULL,
  doc_type VARCHAR(60) NOT NULL,
  file_path VARCHAR(255) NOT NULL,
  file_name VARCHAR(255) DEFAULT NULL,
  file_size INT DEFAULT NULL,
  status ENUM('pending','verified','rejected') NOT NULL DEFAULT 'pending',
  reject_reason TEXT DEFAULT NULL,
  uploaded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  reviewed_by INT DEFAULT NULL,
  reviewed_at DATETIME DEFAULT NULL,
  UNIQUE KEY uq_lot_doc (lot_id, doc_type),
  CONSTRAINT fk_lotdoc_lot FOREIGN KEY (lot_id) REFERENCES parking_lots(id) ON DELETE CASCADE,
  CONSTRAINT fk_lotdoc_admin FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;



-- Many-to-many: a guard can work for several businesses, including businesses of different owners.
CREATE TABLE guard_assignments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  guard_id INT NOT NULL,
  lot_id INT NOT NULL,
  entrance VARCHAR(100) NOT NULL DEFAULT 'Main entrance',
  duty ENUM('Entrance','Exit','Both') NOT NULL DEFAULT 'Both' COMMENT 'What the guard handles at the post: vehicles coming in, going out, or both',
  -- Working days and hours; an end at or before the start runs past midnight. A guard's shifts never overlap.
  shift_days SET('Mon','Tue','Wed','Thu','Fri','Sat','Sun') NOT NULL DEFAULT 'Mon,Tue,Wed,Thu,Fri',
  shift_start TIME NOT NULL DEFAULT '08:00:00',
  shift_end TIME NOT NULL DEFAULT '16:00:00',
  status ENUM('Active','Suspended','Removed') NOT NULL DEFAULT 'Active',
  -- A suspension for a set time ends by itself; NULL while suspended means until the owner reinstates
  suspended_until DATETIME DEFAULT NULL,
  gate_pin VARCHAR(255) DEFAULT NULL COMMENT 'Hash of the PIN the owner set for signing in at this business''s gate',
  pin_failures TINYINT UNSIGNED NOT NULL DEFAULT 0,
  pin_locked_until DATETIME DEFAULT NULL COMMENT 'Five wrong PINs in a row lock the gate sign-in for 15 minutes',
  last_active_at DATETIME DEFAULT NULL COMMENT 'Last page the guard opened at this gate; NULL once they sign out',
  assigned_by INT DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_guard_lot (guard_id, lot_id),
  KEY idx_assign_lot (lot_id, status),
  CONSTRAINT fk_assign_guard FOREIGN KEY (guard_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_assign_lot FOREIGN KEY (lot_id) REFERENCES parking_lots(id) ON DELETE CASCADE,
  CONSTRAINT fk_assign_by FOREIGN KEY (assigned_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- One row per vehicle visit. Rates are copied at entry so later price changes never alter a running visit.
-- active_plate is NULL unless the visit is Active, so the unique key blocks a second active visit per business.
CREATE TABLE parking_sessions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  lot_id INT NOT NULL,
  plate_number VARCHAR(30) NOT NULL,
  vehicle_type ENUM('Car','Motorcycle') NOT NULL DEFAULT 'Car',
  time_in DATETIME NOT NULL,
  time_out DATETIME DEFAULT NULL,
  hourly_rate DECIMAL(10,2) NOT NULL,
  hours INT DEFAULT NULL,
  total_amount DECIMAL(10,2) DEFAULT NULL,
  status ENUM('Active','Completed','Voided') NOT NULL DEFAULT 'Active',
  is_paid TINYINT(1) NOT NULL DEFAULT 0,
  receipt_no VARCHAR(40) DEFAULT NULL,
  recorded_by VARCHAR(185) NOT NULL,
  plate_key VARCHAR(20) NOT NULL,
  initial_hours INT NOT NULL DEFAULT 1,
  initial_fee DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  grace_minutes INT NOT NULL DEFAULT 0,
  daily_max DECIMAL(10,2) DEFAULT NULL,
  -- The fee of the reservation this visit came from, added to total_amount at exit
  reservation_fee DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  paid_at DATETIME DEFAULT NULL,
  payment_method ENUM('Cash','GCash') DEFAULT NULL,
  amount_received DECIMAL(10,2) DEFAULT NULL COMMENT 'Cash handed over, to work out the change',
  guard_in_id INT DEFAULT NULL,
  guard_out_id INT DEFAULT NULL,
  recorded_out_by VARCHAR(185) DEFAULT NULL,
  void_reason VARCHAR(255) DEFAULT NULL,
  active_plate VARCHAR(20) GENERATED ALWAYS AS (IF(status = 'Active', plate_key, NULL)) STORED,
  UNIQUE KEY uq_active_vehicle (lot_id, active_plate),
  UNIQUE KEY uq_receipt (receipt_no),
  KEY idx_sessions_status (lot_id, status),
  KEY idx_sessions_in (lot_id, time_in),
  KEY idx_sessions_out (lot_id, time_out),
  KEY idx_sessions_plate (plate_key),
  CONSTRAINT fk_sessions_lot FOREIGN KEY (lot_id) REFERENCES parking_lots(id),
  CONSTRAINT fk_sessions_guard_in FOREIGN KEY (guard_in_id) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_sessions_guard_out FOREIGN KEY (guard_out_id) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT chk_times CHECK (time_out IS NULL OR time_out >= time_in)
) ENGINE=InnoDB;

-- Reservations. A customer books a space for an arrival time; spaces are counted, not numbered. A Pending
-- reservation takes one space of its vehicle type from 60 minutes before arrival until expires_at (arrival time +
-- grace period + a one-time extension). The guard confirms the arrival, which records the visit (session_id).
-- Not confirmed by expires_at: No-show, and the space is free again. active_plate is NULL unless Pending, so the
-- unique key allows one pending reservation per plate.
CREATE TABLE reservations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(12) NOT NULL,
  user_id INT DEFAULT NULL,
  lot_id INT NOT NULL,
  vehicle_type ENUM('Car','Motorcycle') NOT NULL DEFAULT 'Car',
  plate_number VARCHAR(30) NOT NULL,
  plate_key VARCHAR(20) NOT NULL,
  first_name VARCHAR(60) NOT NULL,
  middle_name VARCHAR(60) DEFAULT NULL,
  last_name VARCHAR(60) NOT NULL,
  phone VARCHAR(40) NOT NULL,
  arrival_at DATETIME NOT NULL,
  -- Copied from the business at booking, so a later change never shortens a reservation or raises its fee
  grace_minutes TINYINT NOT NULL,
  reservation_fee DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  extended_min TINYINT NOT NULL DEFAULT 0,
  expires_at DATETIME NOT NULL,
  status ENUM('Pending','Confirmed','Completed','Cancelled','No-show') NOT NULL DEFAULT 'Pending',
  session_id INT DEFAULT NULL,
  confirmed_by INT DEFAULT NULL,
  confirmed_at DATETIME DEFAULT NULL,
  cancelled_at DATETIME DEFAULT NULL,
  reminded_at DATETIME DEFAULT NULL,
  -- When the guards of the business were told that the driver's arrival time has started
  guards_notified_at DATETIME DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  active_plate VARCHAR(20) GENERATED ALWAYS AS (IF(status = 'Pending', plate_key, NULL)) STORED,
  UNIQUE KEY uq_reservation_code (code),
  UNIQUE KEY uq_reservation_plate (active_plate),
  UNIQUE KEY uq_reservation_session (session_id),
  KEY idx_res_due (status, expires_at),
  KEY idx_res_lot (lot_id, status, arrival_at),
  KEY idx_res_plate (plate_key, status),
  KEY idx_res_user (user_id, status),
  CONSTRAINT fk_res_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_res_lot FOREIGN KEY (lot_id) REFERENCES parking_lots(id) ON DELETE CASCADE,
  CONSTRAINT fk_res_session FOREIGN KEY (session_id) REFERENCES parking_sessions(id) ON DELETE SET NULL,
  CONSTRAINT fk_res_guard FOREIGN KEY (confirmed_by) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT chk_res_times CHECK (expires_at > arrival_at)
) ENGINE=InnoDB;

-- A customer's vehicles. A plate joins an account with the receipt number of a paid visit, and that account's
-- parking history starts at that visit (verified_from), so nobody can follow a car by typing its plate number.
-- A plate is on one account at a time: a newer receipt moves it to the account that shows it.
CREATE TABLE vehicles (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  plate_number VARCHAR(30) NOT NULL,
  plate_key VARCHAR(20) NOT NULL,
  vehicle_type ENUM('Car','Motorcycle') NOT NULL DEFAULT 'Car',
  make_model VARCHAR(100) DEFAULT NULL,
  color VARCHAR(40) DEFAULT NULL,
  is_default TINYINT(1) NOT NULL DEFAULT 0,
  verified_from DATETIME NOT NULL,
  -- How it joined the account: the receipt of a paid visit (checked at once), or its OR/CR
  -- (official receipt and certificate of registration) checked by the Super Admin
  proof ENUM('receipt','orcr') NOT NULL DEFAULT 'receipt',
  -- Only verified vehicles show visits in the parking history
  status ENUM('verified','pending','rejected') NOT NULL DEFAULT 'verified',
  orcr_file VARCHAR(255) DEFAULT NULL,
  -- Optional: the registered owner's letter allowing this customer to use the vehicle
  auth_letter_file VARCHAR(255) DEFAULT NULL,
  review_note VARCHAR(255) DEFAULT NULL,
  reviewed_at DATETIME DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_vehicle_plate (plate_key),
  KEY idx_vehicles_user (user_id),
  KEY idx_vehicles_status (status),
  CONSTRAINT fk_vehicles_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- A person asks the Super Admin to change the name on their account (the name must match their ID, so they cannot
-- edit it themselves). A supporting document is required; on approval the new name replaces the old one.
CREATE TABLE name_change_requests (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  first_name VARCHAR(60) NOT NULL,
  middle_name VARCHAR(60) DEFAULT NULL,
  last_name VARCHAR(60) NOT NULL,
  -- The name on the account when the request was sent
  old_name VARCHAR(185) NOT NULL,
  reason VARCHAR(500) NOT NULL,
  document_type VARCHAR(60) NOT NULL,
  document_file VARCHAR(255) NOT NULL,
  status ENUM('Pending','Approved','Rejected','Cancelled') NOT NULL DEFAULT 'Pending',
  review_note VARCHAR(255) DEFAULT NULL,
  reviewed_by INT DEFAULT NULL,
  reviewed_at DATETIME DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_name_requests_user (user_id, status),
  KEY idx_name_requests_status (status, created_at),
  CONSTRAINT fk_name_requests_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_name_requests_reviewer FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Changes an owner asks for on a published business (name, location, entrances, slots, rates, reservations, hours).
-- They apply only when the administrator approves. Contact number and amenities change directly.
CREATE TABLE lot_change_requests (
  id INT AUTO_INCREMENT PRIMARY KEY,
  lot_id INT NOT NULL,
  requested_by INT DEFAULT NULL,
  -- The full submitted details (validate_lot_input), applied as they are on approval
  details LONGTEXT NOT NULL,
  -- What differs from the business when it was asked: [label, before, after] rows shown to both sides
  summary LONGTEXT NOT NULL,
  status ENUM('Pending','Approved','Rejected','Cancelled') NOT NULL DEFAULT 'Pending',
  review_note VARCHAR(300) DEFAULT NULL,
  reviewed_by INT DEFAULT NULL,
  reviewed_at DATETIME DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_lot_changes_lot (lot_id, status),
  KEY idx_lot_changes_status (status, created_at),
  CONSTRAINT fk_lot_changes_lot FOREIGN KEY (lot_id) REFERENCES parking_lots(id) ON DELETE CASCADE,
  CONSTRAINT fk_lot_changes_owner FOREIGN KEY (requested_by) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_lot_changes_reviewer FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Saved parking of customer accounts. Guests keep theirs in the browser instead.
CREATE TABLE favorites (
  user_id INT NOT NULL,
  lot_id INT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, lot_id),
  KEY idx_favorites_lot (lot_id),
  CONSTRAINT fk_favorites_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_favorites_lot FOREIGN KEY (lot_id) REFERENCES parking_lots(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE reviews (
  id INT AUTO_INCREMENT PRIMARY KEY,
  lot_id INT NOT NULL,
  -- The paid visit being reviewed: guests prove it with the receipt number and plate number,
  -- customers pick it from their parking history
  session_id INT NOT NULL,
  -- The customer who wrote it; NULL for a guest's receipt review
  user_id INT DEFAULT NULL,
  reviewer_name VARCHAR(120) NOT NULL,
  rating INT NOT NULL,
  -- Optional scores, 1 to 5: rates, security, space and flood safety
  rating_rates TINYINT DEFAULT NULL,
  rating_security TINYINT DEFAULT NULL,
  rating_space TINYINT DEFAULT NULL,
  rating_flooding TINYINT DEFAULT NULL,
  comment TEXT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_review_session (session_id),
  KEY idx_reviews_lot (lot_id),
  KEY idx_reviews_user (user_id),
  CONSTRAINT fk_reviews_lot FOREIGN KEY (lot_id) REFERENCES parking_lots(id) ON DELETE CASCADE,
  CONSTRAINT fk_reviews_session FOREIGN KEY (session_id) REFERENCES parking_sessions(id) ON DELETE CASCADE,
  CONSTRAINT fk_reviews_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT chk_rating CHECK (rating BETWEEN 1 AND 5),
  CONSTRAINT chk_category_ratings CHECK (
    (rating_rates IS NULL OR rating_rates BETWEEN 1 AND 5) AND (rating_security IS NULL OR rating_security BETWEEN 1 AND 5)
    AND (rating_space IS NULL OR rating_space BETWEEN 1 AND 5) AND (rating_flooding IS NULL OR rating_flooding BETWEEN 1 AND 5))
) ENGINE=InnoDB;

CREATE TABLE owner_applications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT DEFAULT NULL,
  applicant_name VARCHAR(185) NOT NULL,
  email VARCHAR(160) NOT NULL,
  phone VARCHAR(40) DEFAULT NULL,
  status ENUM('Pending','Approved','Rejected') NOT NULL DEFAULT 'Pending',
  rejection_reason TEXT DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_app_status (status),
  CONSTRAINT fk_app_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;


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
  -- parking: entry and exit alerts for a customer's vehicles; reservation: booking, reminder, release
  category ENUM('account','approval','business','review','parking','reservation') NOT NULL,
  title VARCHAR(160) NOT NULL,
  body VARCHAR(400) DEFAULT NULL,
  link VARCHAR(255) DEFAULT NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_notif_user (user_id, is_read, created_at),
  CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- A row means the user switched that category off.
CREATE TABLE notification_opt_outs (
  user_id INT NOT NULL,
  category ENUM('business','review','parking') NOT NULL,
  PRIMARY KEY (user_id, category),
  CONSTRAINT fk_optout_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE activity_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  actor VARCHAR(185) NOT NULL,
  action VARCHAR(160) NOT NULL,
  target VARCHAR(160) NOT NULL,
  note TEXT DEFAULT NULL,
  category ENUM('account','approval','business','guard','parking','review','reservation') NOT NULL DEFAULT 'account',
  actor_id INT DEFAULT NULL,
  target_user_id INT DEFAULT NULL,
  lot_id INT DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_logs_created (created_at),
  KEY idx_logs_actor (actor_id),
  KEY idx_logs_lot (lot_id)
) ENGINE=InnoDB;

-- Corrections anyone can send about a business's details (no account needed)
CREATE TABLE lot_reports (
  id INT AUTO_INCREMENT PRIMARY KEY,
  lot_id INT NOT NULL,
  reporter_name VARCHAR(185) NOT NULL,
  ip_address VARCHAR(45) NOT NULL DEFAULT '',
  topic ENUM('Rates','Hours','Location','Amenities','Contact','Closed','Other') NOT NULL,
  details TEXT NOT NULL,
  status ENUM('Open','Resolved') NOT NULL DEFAULT 'Open',
  resolution_note TEXT DEFAULT NULL,
  resolved_by INT DEFAULT NULL,
  resolved_at DATETIME DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_reports_status (status, created_at),
  KEY idx_reports_lot (lot_id),
  KEY idx_reports_ip (ip_address, created_at),
  CONSTRAINT fk_reports_lot FOREIGN KEY (lot_id) REFERENCES parking_lots(id) ON DELETE CASCADE,
  CONSTRAINT fk_reports_admin FOREIGN KEY (resolved_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;
