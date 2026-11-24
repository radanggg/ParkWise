-- ParkWise MySQL Schema (walk-in parking system, no seed data)
CREATE DATABASE IF NOT EXISTS parkwise CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE parkwise;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(120) NOT NULL,
  email VARCHAR(160) NOT NULL UNIQUE,
  phone VARCHAR(40) DEFAULT NULL,
  password_hash VARCHAR(255) NOT NULL,
  status ENUM('Active','Warned','Suspended','Revoked') NOT NULL DEFAULT 'Active',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE user_roles (
  user_id INT NOT NULL,
  role ENUM('customer','owner','guard','superadmin') NOT NULL,
  PRIMARY KEY (user_id, role),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Walk-in system: individual spaces are not tracked.
-- total_spaces is set by the owner. available_spaces is a running counter:
--   guard records a vehicle in  -> available_spaces - 1
--   guard records a vehicle out -> available_spaces + 1
CREATE TABLE parking_lots (
  id INT AUTO_INCREMENT PRIMARY KEY,
  owner_id INT NOT NULL,
  name VARCHAR(150) NOT NULL,
  owner_display VARCHAR(150) NOT NULL,
  area VARCHAR(100) NOT NULL,
  address VARCHAR(255) NOT NULL,
  hourly_rate DECIMAL(10,2) NOT NULL DEFAULT 25.00,
  total_spaces INT NOT NULL DEFAULT 0,
  available_spaces INT NOT NULL DEFAULT 0,
  rating DECIMAL(3,2) NOT NULL DEFAULT 0.00,
  review_count INT NOT NULL DEFAULT 0,
  distance VARCHAR(30) DEFAULT NULL,
  hours VARCHAR(80) DEFAULT 'Open 24/7',
  amenities VARCHAR(255) DEFAULT NULL,
  image_url VARCHAR(500) NOT NULL,
  is_closed TINYINT(1) NOT NULL DEFAULT 0,
  FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT chk_vacancy CHECK (available_spaces >= 0 AND available_spaces <= total_spaces)
);

CREATE TABLE vehicles (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  make_model VARCHAR(100) NOT NULL,
  plate_number VARCHAR(30) NOT NULL,
  vehicle_type VARCHAR(40) NOT NULL DEFAULT 'Sedan',
  color VARCHAR(40) DEFAULT 'Silver',
  is_default TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATE NOT NULL DEFAULT (CURRENT_DATE),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE favorites (
  user_id INT NOT NULL,
  lot_id INT NOT NULL,
  PRIMARY KEY (user_id, lot_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (lot_id) REFERENCES parking_lots(id) ON DELETE CASCADE
);

CREATE TABLE guards (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT DEFAULT NULL,
  full_name VARCHAR(120) NOT NULL,
  lot_id INT NOT NULL,
  entrance VARCHAR(100) NOT NULL DEFAULT 'Main entrance',
  shift_hours VARCHAR(80) NOT NULL DEFAULT '8 AM - 4 PM',
  status ENUM('Active','Warned','Suspended','Revoked') NOT NULL DEFAULT 'Active',
  FOREIGN KEY (lot_id) REFERENCES parking_lots(id) ON DELETE CASCADE
);

CREATE TABLE parking_sessions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  lot_id INT NOT NULL,
  plate_number VARCHAR(30) NOT NULL,
  session_date VARCHAR(30) NOT NULL,
  time_in VARCHAR(30) NOT NULL,
  time_out VARCHAR(30) DEFAULT NULL,
  started_ts BIGINT NOT NULL,
  hourly_rate DECIMAL(10,2) NOT NULL,
  hours INT DEFAULT NULL,
  total_amount DECIMAL(10,2) DEFAULT NULL,
  status ENUM('Active','Completed') NOT NULL DEFAULT 'Active',
  is_paid TINYINT(1) NOT NULL DEFAULT 0,
  receipt_no VARCHAR(40) DEFAULT NULL,
  recorded_by VARCHAR(120) NOT NULL,
  FOREIGN KEY (lot_id) REFERENCES parking_lots(id) ON DELETE CASCADE
);

CREATE TABLE reviews (
  id INT AUTO_INCREMENT PRIMARY KEY,
  lot_id INT NOT NULL,
  user_id INT DEFAULT NULL,
  reviewer_name VARCHAR(120) NOT NULL,
  rating INT NOT NULL,
  comment TEXT NOT NULL,
  review_date VARCHAR(30) NOT NULL,
  FOREIGN KEY (lot_id) REFERENCES parking_lots(id) ON DELETE CASCADE
);

CREATE TABLE owner_applications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT DEFAULT NULL,
  applicant_name VARCHAR(120) NOT NULL,
  email VARCHAR(160) NOT NULL,
  phone VARCHAR(40) DEFAULT NULL,
  business_name VARCHAR(150) DEFAULT NULL,
  submitted_date VARCHAR(40) NOT NULL,
  status ENUM('Pending','Approved','Rejected') NOT NULL DEFAULT 'Pending',
  rejection_reason TEXT DEFAULT NULL,
  title_matches TINYINT(1) NOT NULL DEFAULT 0
);

CREATE TABLE application_documents (
  id INT AUTO_INCREMENT PRIMARY KEY,
  application_id INT NOT NULL,
  doc_type VARCHAR(60) NOT NULL,
  name_on_doc VARCHAR(120) DEFAULT NULL,
  file_path VARCHAR(255) DEFAULT NULL,
  file_name VARCHAR(255) DEFAULT NULL,
  file_size INT DEFAULT NULL,
  status ENUM('pending','verified','rejected') NOT NULL DEFAULT 'pending',
  reject_reason TEXT DEFAULT NULL,
  FOREIGN KEY (application_id) REFERENCES owner_applications(id) ON DELETE CASCADE
);

CREATE TABLE activity_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  actor VARCHAR(120) NOT NULL,
  action VARCHAR(160) NOT NULL,
  target VARCHAR(160) NOT NULL,
  note TEXT DEFAULT NULL,
  logged_when VARCHAR(60) NOT NULL
);  