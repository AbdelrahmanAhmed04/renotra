# Rentora — Car Rental Request Website

Rentora is an educational car-rental booking-request web application designed for Egypt and built for a university **Network and Web Programming** course.

It uses **XHTML 1.0 Strict**, **external responsive CSS**, **separate modular JavaScript files**, **AJAX with both JSON and XML** (safely parsed without `eval`), **PHP 8+**, and **MySQL (XAMPP)** with **PDO prepared statements** and **`password_hash()`** authentication.

> **Coursework Disclaimer:** Rentora is a student prototype. Submitting a booking request saves a real record in MySQL for your account, but does **not** process payments or guarantee real-world vehicle availability.

---

## Key Features

- **Home & Quick Search (`index.php`)** — Responsive landing page, category/date quick search bar with regex validation, featured fleet loaded from MySQL, benefits, and 3-step guide.
- **Fleet Catalogue with Live JSON & XML AJAX (`cars.php`)** — Search by car name, filter by category and maximum daily price, and sort results live without reloading the page using **JSON AJAX** (`api/cars.php`). Click **Quick specs (XML)** on any car card to load full vehicle details and features via **XML AJAX** (`api/car-xml.php`).
- **Car Details (`car-details.php`)** — Full specifications, included features from `car_features`, daily rate in EGP, and booking link.
- **Two-Step Booking Request (`booking.php` & `checkout.php`)** — Live rental day and total estimate calculation in JavaScript, client-side + server-side regex validation (name, email, Egyptian mobile number, YYYY-MM-DD dates up to 30 days), session draft preservation, and a review page with no payment fields.
- **Booking Confirmation (`confirmation.php`)** — Reads the newly saved booking record from MySQL using its unique reference code (`RNT-YYYYMMDD-XXXX`).
- **User Accounts (`register.php`, `login.php`, `reset-password.php`, `logout.php`, `account.php`, `my-bookings.php`)** — Secure registration with `password_hash()`, login with `password_verify()`, local XAMPP password reset (verifying email + registered phone number), protected profile page, booking history, and one-way request cancellation (`requested` -> `cancelled`).
- **Static & Error Pages (`about.php`, `contact.php`, `404.php`)** — Project overview, demo contact action, and 404 handler.

---

## Project Structure

```text
rentora/
├── index.php                  # Home page & quick search
├── cars.php                   # Fleet catalogue (JSON + XML AJAX)
├── car-details.php            # Vehicle details & features
├── booking.php                # Step 1: Booking form & live estimate
├── checkout.php               # Step 2: Review request (no payment)
├── confirmation.php           # Saved booking confirmation
├── login.php                  # User login
├── register.php               # User registration
├── reset-password.php         # Local XAMPP password reset
├── logout.php                 # Session logout handler
├── account.php                # Protected user profile
├── my-bookings.php            # Protected booking history & cancel
├── about.php                  # About the project
├── contact.php                # Contact page
├── 404.php                    # 404 Not Found page
├── api/
│   ├── cars.php               # AJAX JSON endpoint (filtered fleet)
│   └── car-xml.php            # AJAX XML endpoint (single car specs)
├── config/
│   ├── database.example.php   # Safe template committed to Git
│   └── database.php           # Local DB credentials (gitignored)
├── database/
│   └── rentora.sql            # MySQL schema (6 tables) + 14 seeded cars
├── includes/
│   ├── db.php                 # PDO connection helper
│   ├── validation.php         # Server-side regex validation & UTC dates
│   ├── auth.php               # Sessions, CSRF tokens & login guards
│   ├── cars-repo.php          # Prepared-statement MySQL queries
│   └── layout.php             # Shared XHTML 1.0 Strict header & footer
├── assets/
│   ├── brand/                 # SVG logos & favicon
│   ├── cars/                  # 14 car photos + fallback SVG
│   ├── css/
│   │   ├── base.css           # Global design system & responsive shell
│   │   └── pages.css          # Page layouts, modal, & XML preview styles
│   └── js/
│       ├── validation.js      # Client-side regex & date helpers
│       ├── ajax.js            # Safe XMLHttpRequest JSON & XML helpers
│       ├── app.js             # Menu, password toggle, auth checks, modal
│       ├── cars.js            # Live JSON filtering & XML quick preview
│       └── booking.js         # Live price estimate & booking validation
└── docs/
    └── DOCUMENTATION.md       # Stakeholders, FR/NFR, UML & DB diagrams
```

---

## How to Run on Windows (XAMPP)

### 1. Prerequisites
- Install **XAMPP for Windows** (Apache + MySQL + PHP 8+).

### 2. Start Apache & MySQL
1. Open **XAMPP Control Panel**.
2. Click **Start** next to **Apache** and **MySQL** until both turn green.

### 3. Import the MySQL Database
1. Click **Admin** next to **MySQL** (or open `http://localhost/phpmyadmin`).
2. Click the **Import** tab at the top.
3. Click **Choose File** and select `database/rentora.sql`.
4. Click **Import** (or **Go**) at the bottom.
5. Confirm the **`rentora`** database appears with 6 tables (`categories`, `pickup_locations`, `cars`, `car_features`, `users`, `bookings`) and 14 rows in `cars`.

### 4. Configure Database Credentials
- Copy `config/database.example.php` to `config/database.php` (already set up for default XAMPP: host `127.0.0.1`, database `rentora`, user `root`, empty password).
- `config/database.php` is listed in `.gitignore` so secrets are never pushed to GitHub.

### 5. Deploy to XAMPP and Open in Browser
Copy the project folder into `C:\xampp\htdocs\rentora` (for example in PowerShell):

```powershell
robocopy "C:\Users\lenovo\Downloads\renotra-main" "C:\xampp\htdocs\rentora" /MIR /XD .git
```

Then open **http://localhost/rentora/** in Chrome, Edge, or Firefox.

---

## Quick Verification Checks

- **JSON AJAX Endpoint:** `http://localhost/rentora/api/cars.php?category=suv`
- **XML AJAX Endpoint:** `http://localhost/rentora/api/car-xml.php?slug=nissan-sunny-2024`
- **W3C XHTML 1.0 Strict Validation:** Open any page in your browser, press `Ctrl + U` (View Source), copy the HTML, and paste it into the **Validate by Direct Input** tab at https://validator.w3.org/.
- **PHP Syntax Check (PowerShell):**
  ```powershell
  Get-ChildItem "C:\xampp\htdocs\rentora" -Recurse -Filter *.php | ForEach-Object { C:\xampp\php\php.exe -l $_.FullName }
  ```

---

## Security Notes

- **No Secrets in Git:** `config/database.php` is excluded via `.gitignore`. Only `config/database.example.php` is committed.
- **SQL Injection Prevention:** All MySQL queries in `includes/cars-repo.php`, `includes/auth.php`, `login.php`, `register.php`, and `reset-password.php` use PDO prepared statements (`ATTR_EMULATE_PREPARES => false`).
- **Password Security:** Passwords are hashed using `password_hash($password, PASSWORD_DEFAULT)` and verified with `password_verify()`.
- **XSS & Safe AJAX Parsing:** All PHP HTML output escapes user data with `escapeHtml()`. Client-side JavaScript parses JSON with `JSON.parse()` and XML with `responseXML` / `DOMParser` (never `eval()`), and updates the DOM using `createElement()` and `textContent`.
- **CSRF Protection:** All `POST` forms verify a per-session `csrf_token` via `hash_equals()`.

See [docs/DOCUMENTATION.md](docs/DOCUMENTATION.md) for full system documentation, UML diagrams, ER diagram, and TA explanation notes.
