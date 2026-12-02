-- ParkWise migration 003: Zamboanga City barangays, parking type, an amenity checklist and "report incorrect info".
-- BACK UP FIRST:  mysqldump -u root parkwise > parkwise_backup.sql
-- Run ONCE, after 002:  mysql -u root parkwise < database/migrations/003_areas_amenities_reports.sql
--
-- parking_lots.area (free text) becomes parking_lots.area_id (a barangay). Existing area names that are not
-- Zamboanga City barangays are kept as their own rows in `areas`, so no business loses its area.
-- parking_lots.amenities (free text) becomes rows in lot_amenities. Text that matches no amenity is appended
-- to the business description, so nothing is lost.
SET time_zone = '+08:00';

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

-- Keep any area already typed by owners
INSERT IGNORE INTO areas (name) SELECT DISTINCT TRIM(area) FROM parking_lots WHERE TRIM(area) <> '';

ALTER TABLE parking_lots ADD area_id INT DEFAULT NULL AFTER name;
UPDATE parking_lots l JOIN areas a ON a.name = TRIM(l.area) SET l.area_id = a.id;
ALTER TABLE parking_lots
  MODIFY area_id INT NOT NULL,
  DROP COLUMN area,
  ADD KEY idx_lots_area (area_id),
  ADD CONSTRAINT fk_lots_area FOREIGN KEY (area_id) REFERENCES areas(id);

-- What kind of facility the business is; shown on its details page
ALTER TABLE parking_lots ADD lot_type ENUM('Parking Lot','Parking Building','Basement','Street Parking') NOT NULL DEFAULT 'Parking Lot' AFTER area_id;

CREATE TABLE amenities (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(30) NOT NULL,
  name VARCHAR(60) NOT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  UNIQUE KEY uq_amenity_code (code)
) ENGINE=InnoDB;

INSERT INTO amenities (code, name, sort_order) VALUES
('covered', 'Covered Parking', 1), ('cctv', 'CCTV', 2), ('security', 'Security Guard', 3), ('well_lit', 'Well-Lit', 4),
('pwd', 'PWD Accessible', 5), ('motorcycle', 'Motorcycle Parking', 6), ('restroom', 'Restroom', 7), ('ev', 'EV Charging', 8);

CREATE TABLE lot_amenities (
  lot_id INT NOT NULL,
  amenity_id INT NOT NULL,
  PRIMARY KEY (lot_id, amenity_id),
  KEY idx_lot_amenities_amenity (amenity_id),
  CONSTRAINT fk_la_lot FOREIGN KEY (lot_id) REFERENCES parking_lots(id) ON DELETE CASCADE,
  CONSTRAINT fk_la_amenity FOREIGN KEY (amenity_id) REFERENCES amenities(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT IGNORE INTO lot_amenities (lot_id, amenity_id)
SELECT l.id, a.id FROM parking_lots l JOIN amenities a ON l.amenities IS NOT NULL AND (
     (a.code = 'covered' AND (l.amenities LIKE '%covered%' OR l.amenities LIKE '%roof%' OR l.amenities LIKE '%shade%' OR l.amenities LIKE '%basement%'))
  OR (a.code = 'cctv' AND l.amenities LIKE '%cctv%')
  OR (a.code = 'security' AND (l.amenities LIKE '%guard%' OR l.amenities LIKE '%security%'))
  OR (a.code = 'well_lit' AND (l.amenities LIKE '%lit%' OR l.amenities LIKE '%light%'))
  OR (a.code = 'pwd' AND (l.amenities LIKE '%pwd%' OR l.amenities LIKE '%accessib%' OR l.amenities LIKE '%wheelchair%'))
  OR (a.code = 'motorcycle' AND (l.amenities LIKE '%motor%' OR l.amenities LIKE '%bike%'))
  OR (a.code = 'restroom' AND (l.amenities LIKE '%restroom%' OR l.amenities LIKE '%toilet%' OR l.amenities LIKE '%comfort room%'))
  OR (a.code = 'ev' AND (l.amenities LIKE '%ev %' OR l.amenities LIKE '%electric%' OR l.amenities LIKE '%charg%')));

UPDATE parking_lots l SET description = CONCAT_WS('\n\n', NULLIF(l.description, ''), CONCAT('Amenities: ', l.amenities))
WHERE l.amenities IS NOT NULL AND TRIM(l.amenities) <> '' AND NOT EXISTS (SELECT 1 FROM lot_amenities x WHERE x.lot_id = l.id);

ALTER TABLE parking_lots DROP COLUMN amenities;

-- Corrections sent by customers about a business's details
CREATE TABLE lot_reports (
  id INT AUTO_INCREMENT PRIMARY KEY,
  lot_id INT NOT NULL,
  user_id INT DEFAULT NULL,
  reporter_name VARCHAR(185) NOT NULL,
  topic ENUM('Rates','Hours','Location','Amenities','Contact','Closed','Other') NOT NULL,
  details TEXT NOT NULL,
  status ENUM('Open','Resolved') NOT NULL DEFAULT 'Open',
  resolution_note TEXT DEFAULT NULL,
  resolved_by INT DEFAULT NULL,
  resolved_at DATETIME DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_reports_status (status, created_at),
  KEY idx_reports_lot (lot_id),
  CONSTRAINT fk_reports_lot FOREIGN KEY (lot_id) REFERENCES parking_lots(id) ON DELETE CASCADE,
  CONSTRAINT fk_reports_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_reports_admin FOREIGN KEY (resolved_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;
