# ParkWise

Walk-in parking discovery and management for Zamboanga City. PHP 8.1+, MySQL/MariaDB, no framework.

## Run with XAMPP

1. Place the project in `C:\xampp\htdocs\parkwise`. Start Apache and MySQL.
2. Database
   - `parkwise.sql` is the whole database in one file: every table, the 98 Zamboanga City barangays and the amenity list.
   - Import it: `C:\xampp\mysql\bin\mysql -u root < parkwise.sql` (or phpMyAdmin > Import).
   - To start over, back up first (`C:\xampp\mysql\bin\mysqldump -u root parkwise > backup.sql`), drop the `parkwise`
     database, then import again. Importing does not keep existing data.
3. Local settings go in `config/config.local.php` (git-ignored; create it when you need it). It returns only the values
   that differ from the defaults in `config/app.php`, for example when MySQL is not `root` without a password:

       <?php
       return [
           'db_user' => 'root',
           'db_pass' => '',
           'maptiler_key' => '',
       ];
4. Create the first Super Admin: `C:\xampp\php\php bin/create-admin.php "First Last" you@example.com`
   The first word becomes the first name, the last word the last name, and any words between the middle name.
   Or load demo accounts into an empty database: `C:\xampp\php\php bin/seed-demo.php`
5. Open http://localhost/parkwise/
6. Maps: put a MapTiler key in `config/config.local.php` as `'maptiler_key' => '...'` (free at maptiler.com).
   Without a key, pages show a short notice instead of the map.

## Structure

| Path | Purpose |
|------|---------|
| `public/` | The only web-served folder: front controller, assets, uploaded photos |
| `src/routes.php` | Every page and action with its method and required role |
| `src/core/` | Sessions, CSRF, login, uploads, UI components |
| `src/domain/` | Businesses, vehicle sessions, pricing, guards, reviews, customer accounts |
| `src/controllers/` | One file per role |
| `views/` | Layouts, partials, pages |
| `storage/documents/` | Owner documents, outside the web root |

## Rules worth knowing

- Occupancy is never stored: occupied = active sessions, available = capacity - occupied.
- Each business accepts cars, motorcycles or both (`lot_rates`), each type with its own capacity and rates.
  A full car area never takes motorcycle spaces, and the reverse.
- Entries and exits lock the business row, so simultaneous guards cannot exceed a vehicle type's capacity.
- The rates of the vehicle's type are copied to each visit at entry. Every started hour is charged.
- Recorded fees are calculated at exit. Confirmed payments are those a guard marked as received.
- Drivers never need an account. They browse, save parking in their browser, look up a receipt, and review a paid visit
  with its receipt number and plate number (one review per visit). Failed receipt checks are rate-limited per IP.
- A customer account is optional for drivers (Sign Up). It keeps saved parking on the account, so it follows them to
  every device. Parking saved in the browser moves in at the next page after signing in. The account also adds
  vehicles, parking history, entry and exit alerts, and reviews of a visit from the history without typing the receipt.
- A plate joins a customer account only with the receipt number of a paid visit with that plate, and the history starts
  at that visit (`vehicles.verified_from`). Each plate is on one account at a time. A newer receipt moves it to another
  account, and the previous account is told. So knowing a plate number is not enough to follow a car.
- Accounts: customers (optional, for drivers), owners (an applicant until the Super Admin approves the application),
  guards (created by owners) and the Super Admin.
- Owners apply in two ways: Register Your Business (a new applicant account), or Become an Owner from a customer
  account, which keeps customer access after approval. Each business also needs Super Admin approval.
- Coverage is Zamboanga City: every business belongs to one of the 98 barangays in the `areas` table.
- Amenities come from a fixed list (`amenities`), so Find Parking can filter on them.
- "Report incorrect info" on a business page creates a `lot_reports` row and notifies the Super Admin.
- Reviews have a required overall rating and optional scores for Rates, Security, Space and Flood Safety.

## Tests

The tests run against a separate database whose name ends in `_test`, never the live `parkwise` database.
In Command Prompt, from the project folder:

    C:\xampp\mysql\bin\mysql -u root -e "DROP DATABASE IF EXISTS parkwise_test; CREATE DATABASE parkwise_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
    findstr /v /b /c:"CREATE DATABASE" /c:"USE " parkwise.sql | C:\xampp\mysql\bin\mysql -u root parkwise_test
    set PARKWISE_DB_NAME=parkwise_test
    C:\xampp\php\php bin/seed-demo.php
    C:\xampp\php\php tests/run.php

The second line imports `parkwise.sql` without its `CREATE DATABASE` and `USE` lines, which would otherwise switch to
the live database. The tests change data, so run all five lines again for a fresh start.
