# Hostel Allotment Request (BCSL504, Assignment 2, Question 3)

Siri V (4GW24CS101), Computer Science and Engineering, GSSS Institute of Engineering and Technology for Women, Mysuru.

## Overview
A student fills in student, guardian and hostel details. jQuery shows the fee as choices change. PHP validates the data again and displays an allotment request slip. **This is an academic demonstration with sample fees, not a booking service. Use fictional details.** No data is stored and there is no database or login.

## Folder structure
    Assignment-2-Hostel/
      index.php                 Application form
      submit.php                Server validation and request slip
      config.php                Option lists and shared PHP functions
      css/style.css             Screen, mobile and print styles
      js/script.js              Ajax, fee calculation, validation
      js/jquery-3.7.1.min.js    jQuery library (local copy, works offline)
      data/fees.json            Fee catalogue used by both JavaScript and PHP
      README.md

## Run in XAMPP (Windows)
1. Install XAMPP with PHP 8.
2. Extract the ZIP and copy the folder to `C:/xampp/htdocs/`, so that `C:/xampp/htdocs/Assignment-2-Hostel/index.php` exists (avoid a doubled folder).
3. Open the XAMPP Control Panel and click **Start** beside Apache. MySQL is not needed.
4. Open `http://localhost/Assignment-2-Hostel/` in a browser. If Apache uses port 8080, use `http://localhost:8080/Assignment-2-Hostel/`.
5. To edit, open the folder in VS Code. Do not double-click index.php or use Live Server, as neither runs PHP.

Without XAMPP, if PHP is installed: run `php -S localhost:8000` inside the folder.

## Deploy (after faculty approval)
1. Choose a host that supports PHP 8.
2. In its file manager or with FTP, upload the folder contents to the public web directory (often `htdocs` or `public_html`).
3. Keep the folder structure, select PHP 8, and turn on HTTPS.
4. Open the URL and repeat the test cases.

GitHub Pages and static Netlify hosting cannot run PHP.

## How each technology is used
- **HTML5:** semantic sections, fieldsets, labels and input types (email, tel, date, password).
- **CSS3:** external stylesheet with grid layout, media queries for mobiles and print rules for the slip.
- **JavaScript:** validation rules, date comparison and Indian number format (`toLocaleString('en-IN')`).
- **jQuery 3.7.1:** selects elements, handles change, submit and reset events, and updates the fee table.
- **Ajax:** `$.getJSON('data/fees.json')` loads fees without reloading the page. Submit stays disabled if this fails.
- **PHP:** builds the form options, receives the POST request, validates it, recalculates the fee from fees.json, creates a reference with `random_bytes()` and prints the slip. Output is escaped with `htmlspecialchars()`.

The form itself is a normal POST (not Ajax). Passwords are checked, discarded and never shown.

## Form fields and validation (checked in both browser and PHP)
| Field (name) | Type | Rule |
|---|---|---|
| full_name, guardian_name | text | Required; 2 to 60 letters, spaces, . ' - |
| usn | text | Pattern like 4GW24CS101 |
| email | email | Required, valid format |
| mobile, guardian_mobile | tel | 10 digits starting 6 to 9 |
| password | password | At least 8 characters |
| confirm_password | password | Must match password |
| dob | date | Real past date, from 1900 |
| department, year, relationship | select | Required, listed value only |
| address | textarea | 10 to 300 characters |
| room_type | select | single, double or triple |
| mess | radio | veg, nonveg or none |
| facilities[] | checkbox | Optional; laundry only |
| joining_date | date | Today or later |
| declaration | checkbox | Must be ticked |

PHP also rejects missing keys, arrays in single-value fields, invalid options and non-POST requests.

## Sample annual fees
Single Rs. 60,000; Double Rs. 45,000; Triple Rs. 35,000; Vegetarian Rs. 20,000; Non-vegetarian Rs. 25,000; Without mess Rs. 0; Laundry Rs. 3,000.

## Manual test cases
Base valid data: Asha Rao, 4GW24CS101, asha@example.com, 9876543210, password Demo@1234, a past birth date, joining today.

| # | Input | Expected result |
|---|---|---|
| 1 | Base data, Single, Non-veg, Laundry | Slip, total Rs. 88,000 |
| 2 | Triple, Without mess, no laundry | Slip, total Rs. 35,000 |
| 3 | Double, Veg, Laundry | Slip, total Rs. 68,000 |
| 4 | Submit an empty form | Inline errors, no submission |
| 5 | Mobile 12345 | Mobile error |
| 6 | USN ABC123 | USN error |
| 7 | Email asha@ | Email error |
| 8 | Password abc, or different confirmation | Password error |
| 9 | Joining date yesterday, or birth date today | Date error |
| 10 | Declaration not ticked | Declaration error |
| 11 | Correct an invalid field | Its error disappears |
| 12 | Click Reset | Fields, errors and fee cleared (Rs. 0) |
| 13 | Open submit.php directly | "Request not accepted" (status 405) |
| 14 | Rename fees.json and reload | Server message, no form. Rename it back |
| 15 | In DevTools, block data/fees.json and reload | Ajax error, Submit disabled |
| 16 | In DevTools, change a room option value to "free" and submit | PHP rejects it |
| 17 | Address `<script>alert(1)</script>` | Shown as plain text on the slip |

## Compliance checklist
- [x] HTML5, external CSS3, vanilla JavaScript, jQuery 3.7.1, getJSON(), PHP 8 style backend
- [x] All student, guardian and hostel fields, grouped, with Submit and Reset
- [x] Inline client validation and independent server validation
- [x] Instant itemized fee in Indian format from data/fees.json
- [x] POST to submit.php, safe handling of missing or array values, escaped output
- [x] Secure random reference, "Pending approval" status, Print and Back buttons
- [x] No password display, no storage, demonstration notices
- [x] Responsive and print CSS; no database (optional in the assignment)

## Screenshots needed for the report
1. Empty form (desktop)
2. Inline validation errors
3. Filled form with fee summary (passwords are masked)
4. Allotment request slip
5. Print preview
6. PHP rejection page
7. Mobile view
8. VS Code folder structure and XAMPP with Apache running
9. Hosted page with its URL visible (after deployment)
