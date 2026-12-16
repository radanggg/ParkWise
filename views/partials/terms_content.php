<?php /** Terms and Conditions with the Data Privacy Notice. Shown on the Terms page and in the sign-up agreement. */ ?>
<div class="terms">
  <p class="terms-meta">Effective <?= e(date('F j, Y', strtotime(TERMS_EFFECTIVE))) ?></p>
  <p>These Terms and Conditions govern the use of ParkWise, a web platform that shows parking availability, takes reservations and helps parking businesses manage their entrances in Zamboanga City. By creating an account or using ParkWise you agree to them. If you do not agree, do not create an account.</p>

  <h3 id="terms-service">1. The service</h3>
  <p>ParkWise lists parking businesses that the ParkWise administrator has verified. It shows their rates, hours, amenities, reviews and the number of free spaces reported by their guards. ParkWise does not own or operate any parking business. Each business is responsible for its premises, its staff, the vehicles it accepts and the fees it charges.</p>
  <p>Space counts come from entries and exits recorded at each business and can change at any moment. A free space shown on ParkWise is not a promise that a space will be free when you arrive, unless you hold a confirmed reservation.</p>

  <h3 id="terms-accounts">2. Accounts</h3>
  <ul>
    <li>Drivers can browse, save parking on their device, find a receipt and review a visit without an account. A driver account is optional and adds reservations, saved parking on every device, vehicles and parking history.</li>
    <li>Give your real name, a working email address and, where asked, a contact number. Keep your password private. You are responsible for what is done with your account.</li>
    <li>One person, one account. Do not create accounts for other people or use someone else's account.</li>
    <li>The administrator may warn, suspend or revoke an account that breaks these terms, gives false information or harms other users.</li>
  </ul>

  <h3 id="terms-reservations">3. Reservations</h3>
  <ul>
    <li>Reservations need a driver account. You can book from <?= RESERVATION_MIN_AHEAD ?> minutes to <?= RESERVATION_MAX_AHEAD_HOURS ?> hours ahead, at a time the business is open, and hold up to <?= MAX_PENDING_PER_ACCOUNT ?> upcoming reservations at once (one per plate number).</li>
    <li>A reservation holds one space of your vehicle type from <?= RESERVATION_LEAD_MINUTES ?> minutes before your arrival time until the business's grace period ends (5 to 15 minutes after the arrival time).</li>
    <li>You can cancel at no cost before your arrival time, and extend once by <?= RESERVATION_EXTENSION ?> minutes before the hold ends.</li>
    <li>If no guard confirms your arrival by the end of the grace period, the space is released and the reservation counts as a no-show. <?= NO_SHOW_LIMIT ?> no-shows within <?= NO_SHOW_DAYS ?> days pause reservations for <?= NO_SHOW_BLOCK_DAYS ?> days, by account and by plate number.</li>
    <li>No payment is taken when you book. You pay the business's posted rate when you leave. A business that closes or is suspended may cancel upcoming reservations; you are notified in ParkWise.</li>
  </ul>

  <h3 id="terms-fees">4. Parking fees and receipts</h3>
  <p>Fees are set by each business and copied to your visit when the guard records your entry. They are calculated at exit and paid to the business, not to ParkWise. A receipt number is issued when the guard confirms your payment. Questions about a fee are settled with the business.</p>

  <h3 id="terms-reviews">5. Reviews and reports</h3>
  <p>Reviews must describe a real, paid visit and must not contain insults, personal information, advertising or false statements. Reports of incorrect information must be made in good faith. The administrator may remove reviews and close reports that break these rules.</p>

  <h3 id="terms-owners">6. Parking business owners</h3>
  <ul>
    <li>An owner is a customer whose driver's license from sign-up has been verified (Become an Owner). Each parking business then needs its own documents: business name registration (DTI or SEC), the lot's tax declaration, a locational or zoning clearance, a barangay clearance or Mayor's permit, and a Fire Safety Inspection Certificate. Submitting false documents ends the application, the business and the account.</li>
    <li>Owners keep their business details, rates, hours and reservation settings accurate, honour confirmed reservations, and make sure their guards record every entry and exit.</li>
    <li>Owners add their guards by name and contact number, and are responsible for them, for complying with city ordinances and permits, and for the safety of the vehicles they accept. A guard signs in at the gate by choosing the business and typing their name; owners suspend or remove guards who no longer work there.</li>
    <li>A business appears to drivers only after the administrator approves it, and may be suspended if its information or operation puts drivers at risk.</li>
  </ul>

  <h3 id="terms-use">7. Acceptable use</h3>
  <p>Do not misuse ParkWise: no false bookings, no attempts to access other accounts or data, no automated scraping, no interference with the site's security or operation, and no use of plate numbers or other information on ParkWise to track or harass anyone.</p>

  <h3 id="terms-liability">8. Limitation of liability</h3>
  <p>ParkWise is provided as it is. As far as the law allows, ParkWise and its administrators are not liable for loss of or damage to vehicles or belongings, for fees charged by a business, for spaces that are taken when you arrive without a reservation, or for interruptions of the service. Nothing in these terms limits rights you have under Philippine consumer protection law.</p>

  <h3 id="privacy">9. Data Privacy Notice</h3>
  <p>ParkWise processes personal information in line with the Data Privacy Act of 2012 (Republic Act No. 10173).</p>
  <ul>
    <li><b>What we collect:</b> your name, email address, contact number and password (stored only as a secure hash); plate numbers, vehicle types and visit times recorded at parking businesses; reservations, reviews, saved parking and notifications; for customers and owners, their driver's license photos; for owners, each business's details and documents; for guards, their name, contact number and the businesses they work at; and sign-in attempts with IP addresses, kept briefly to protect accounts.</li>
    <li><b>Why:</b> to show availability, run reservations and visits, issue receipts, verify owners, prevent abuse and keep an activity log of important actions.</li>
    <li><b>Who sees it:</b> a business and its guards see the visits and reservations at that business. The administrator reviews owner documents and account status. Documents are stored outside the public website and are shown only to the applicant and the administrator. Records with plate numbers are not shown in the administrator's activity log. ParkWise does not sell personal information.</li>
    <li><b>Plate numbers:</b> a plate joins a driver account only with the receipt of a paid visit with that plate, so knowing a plate number is not enough to follow a car.</li>
    <li><b>Your rights:</b> you can see and correct your profile at any time, turn off notification types, and ask the administrator for access to, correction of or deletion of your personal information, subject to records the businesses must keep.</li>
  </ul>

  <h3 id="terms-changes">10. Changes and contact</h3>
  <p>These terms may be updated. The effective date above shows the latest version, and continued use after a change means you accept it. For questions about these terms or your personal information, contact the ParkWise administrator through your account or the parking business you visited.</p>
</div>
