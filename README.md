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
   Or load demo data: `C:\xampp\php\php bin/seed-demo.php`. It adds demo accounts (all `@parkwise.test`, password
   `Parkwise123`), businesses, guards, documents and 30 days of visits next to what the database already holds, and
   never changes existing accounts or businesses. It loads everything or nothing, and runs once.
5. Open http://localhost/parkwise/
6. Maps: put a MapTiler key in `config/config.local.php` as `'maptiler_key' => '...'` (free at maptiler.com).
   Without a key, pages show a short notice instead of the map.
7. Optional: schedule `bin/release-reservations.php` every minute (Windows Task Scheduler:
   `C:\xampp\php\php.exe C:\xampp\htdocs\parkwise\bin\release-reservations.php`). Every page request already
   releases no-shows and sends arrival reminders; the task does it on time when nobody is using the site.

## Structure

| Path | Purpose |
|------|---------|
| `public/` | The only web-served folder: front controller, assets, uploaded photos |
| `src/routes.php` | Every page and action with its method and required role |
| `src/core/` | Sessions, CSRF, login, uploads, UI components |
| `src/domain/` | Businesses, vehicle sessions, pricing, guards, reviews, customer accounts, reservations |
| `src/controllers/` | One file per role |
| `views/` | Layouts, partials, pages |
| `storage/documents/` | Owner documents, outside the web root |

## Rules worth knowing

- Occupancy is never stored: occupied = active sessions, reserved = reservations holding a space right now,
  available = capacity - occupied - reserved.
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
- Accounts: customers (optional, for drivers), owners (customers whose Become an Owner application was approved),
  guards (added by owners) and the Super Admin.
- Owners start as customers. Become an Owner asks for a valid government ID, and the Super Admin confirms that the
  name on it matches the account. The owner keeps customer access. There is no separate owner registration: the old
  `?r=register` address leads to sign-up.
- Each parking business needs its own documents (`lot_documents`): a land title or deed of sale in the owner's name,
  and the business permit. The owner attaches them in the Add Parking Business pop-up, and can replace them under
  the business's Documents tab. The Super Admin verifies both, confirming that the name on the title matches the
  owner, before Approve is available. A rejected document goes back to the owner with the reason.
- Guards have no email or password. An owner adds a guard to a business by name and contact number, and can add
  any number of guards. The same name and contact number added by another owner is the same person, so one guard
  can work at businesses of different owners. At one business, every guard's name must be different.
- A guard signs in with Parking Guard on the sign-in page by choosing the business and typing their name. ParkWise
  checks for an active guard with that name there (`find_gate_guard()`). The session opens only that business's
  guard terminal: no profile, no other business, and none of the person's other roles. Failed tries are rate-limited.
  Anyone who knows a guard's name and business can open that terminal, so owners should suspend or remove guards
  who leave.
- Coverage is Zamboanga City: every business belongs to one of the 98 barangays in the `areas` table.
- Amenities come from a fixed list (`amenities`), so Find Parking can filter on them.
- "Report incorrect info" on a business page creates a `lot_reports` row and notifies the Super Admin.
- Reviews have a required overall rating and optional scores for Rates, Security, Space and Flood Safety.

### Reservations

- A reservation holds a count, not a numbered space: one space of its vehicle type, from 60 minutes before the
  arrival time until the grace period ends (`expires_at`). While it holds, walk-ins get one space fewer.
- Customers book from a business page, 15 minutes to 24 hours ahead, at a time the business is open. Booking needs a
  customer account; guests see Reserve a Space and are sent to sign in. Owners cannot book at their own business.
- Owners set two values per business: the reservable share (0-100% of each vehicle type's capacity that may be held
  at the same time; 0 turns reservations off) and the grace period (5-15 minutes after the arrival time).
- One upcoming reservation per plate (enforced by a unique key), at most 2 per account. Codes look like `PW-7K3Q9`.
- At the gate the guard finds the reservation by code or plate (Reservations tab) and confirms the arrival, or simply
  records the reserved plate as an entry. Either way the entry is linked and the reservation is Confirmed; the exit
  makes it Completed. A reserved car may use its own held space, never one held for another customer.
- Customers can cancel before the arrival time and extend once by 10 minutes before the hold ends. A reminder goes
  out 10 minutes before arrival. A reservation not confirmed by `expires_at` stops holding at once and becomes a
  No-show. 3 no-shows in 30 days, by plate or by account, pause reservations for 7 days.
- Closing a business, an admin suspending it, or suspending the owner's or the customer's account cancels the
  upcoming reservations it affects and notifies the customers. No payment is taken when booking.
- Reservation logs contain plate numbers, so like vehicle logs they are shown to the business owner, not in the
  Super Admin's activity log.

### Interface

- Signed-in accounts use a sidebar that shows only icons and expands while pointed at. The button at the top left
  keeps it open (remembered in the `pw_sidebar` cookie). On phones it opens as a drawer.
- Guests see Find Parking, business pages and Find My Receipt with the public header. A signed-in user sees the same
  pages inside their account, with the sidebar. Their Find Parking is a full-page map with a floating search and
  results panel, their upcoming reservations, and Reserve buttons.
- Notifications appear only in the bell menu in the top bar (the latest 15). Unread ones are blue with a dot, read
  ones green with a check. Opening one marks it read; it can also be marked read on its own, or all at once.
- A confirmation modal asks before booking, cancelling or extending a reservation, confirming an arrival, signing
  out, sending a report of incorrect info and resolving a report (`confirm_attrs()` in `src/core/components.php`).
- The landing page has four parts:
  - a hero with crossfading photos, a search and live figures
  - a line map of Zamboanga City with the barangay list beside it
  - verified parking businesses
  - the owner application
- The line map comes from `src/data/zamboanga_map.php`. It holds the city's coastline, its limits and a point for each
  barangay, all generated from OpenStreetMap data, so the page credits OpenStreetMap contributors. Business pins
  use each business's own map location.
- The Terms and Conditions, with the Data Privacy Notice, are at `?r=terms` and in `views/partials/terms_content.php`.
  Signing up requires ticking the agreement, then confirming the details in a modal.
  `users.terms_accepted_at` records when the person agreed. Change `TERMS_EFFECTIVE` in `src/core/auth.php` when the
  terms change.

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
The demo data includes sample business documents, written to `storage/documents` as `demo-*.pdf`. Delete those
files afterwards if the live site does not use the demo data.
