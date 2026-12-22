# Rentora — Software & System Documentation

This document describes the architecture, stakeholders, requirements, UML diagrams, database design, and Windows setup for the **Rentora** car-rental booking-request web application. Every diagram and section matches the actual PHP, MySQL, XHTML 1.0 Strict, CSS, and JavaScript implementation in this repository.

---

## 1. Project Overview

**Rentora** is an educational car-rental booking-request prototype tailored to the Egyptian market (Cairo, Giza, New Cairo, Sheikh Zayed City, and Alexandria). Visitors can browse a 14-vehicle fleet, inspect specifications, filter live without page reloads, register or sign in, submit a 1–30 day booking request with an upfront EGP estimate, review their request, and view or cancel pending requests in their private account history.

Rentora intentionally simulates a **request-based** workflow: no payment card details are collected, and requests require manual review rather than guaranteeing live fleet availability.

---

## 2. Stakeholders

| Stakeholder | Role / Interest | Key Interactions with Rentora |
|---|---|---|
| **Guest Visitor** | Explores available vehicles and checks estimated daily/trip costs before deciding to register. | Views `index.php`, filters `cars.php` (JSON AJAX), inspects `car-details.php` or XML Quick Specs (`api/car-xml.php`), drafts a request on `booking.php`, and views `about.php` / `contact.php`. |
| **Registered Driver (Customer)** | Wants a private account to submit booking requests, review saved details, and cancel pending requests. | Registers (`register.php`), logs in (`login.php`), resets password (`reset-password.php`), confirms requests (`checkout.php`), views `confirmation.php`, and manages history (`account.php`, `my-bookings.php`). |
| **Fleet Administrator / Developer** | Maintains the MySQL vehicle catalog, categories, pickup locations, and application codebase. | Imports and updates `database/rentora.sql` in phpMyAdmin, configures `config/database.php`, and maintains PHP/JS/CSS modules. |
| **Teaching Assistant / Course Evaluator** | Assesses code quality, XHTML 1.0 Strict compliance, CSS/JS separation, regex validation, JSON & XML AJAX, PHP/MySQL security, and documentation accuracy. | Reviews source files, tests live forms and AJAX endpoints on XAMPP, validates markup, and inspects prepared statements and password hashing. |

---

## 3. Functional Requirements

| ID | Requirement | Implementing Files |
|---|---|---|
| **FR-01** | Display home page with hero banner, category/date quick search, 3 featured vehicles from MySQL, benefits, and 3-step guide. | `index.php`, `includes/cars-repo.php` (`getFeaturedCars`) |
| **FR-02** | Browse all published vehicles with live search by name, category filter, maximum daily price filter, sort order, and reset. | `cars.php`, `api/cars.php`, `assets/js/cars.js` |
| **FR-03** | Fetch and display a single vehicle's specifications and included features on demand via XML AJAX without reloading the page. | `api/car-xml.php`, `assets/js/ajax.js`, `assets/js/cars.js` |
| **FR-04** | Display a dedicated vehicle details page showing image, description, 6 technical specs, feature list, and booking button. | `car-details.php`, `includes/cars-repo.php` (`getPublishedCarBySlug`) |
| **FR-05** | Allow drivers to select pickup location, pickup date, and return date (1–30 days), view live EGP estimates, and preserve draft details across login. | `booking.php`, `assets/js/booking.js`, `$_SESSION['booking_draft']` |
| **FR-06** | Provide a no-payment checkout review step before saving the booking request to MySQL and redirecting to a confirmation page. | `checkout.php`, `confirmation.php`, `includes/cars-repo.php` (`createBookingRequest`) |
| **FR-07** | Allow users to register with full name, email, Egyptian mobile number, and password, storing salted password hashes in MySQL. | `register.php`, `includes/validation.php`, `includes/auth.php` |
| **FR-08** | Allow registered users to log in, reset their password locally (verifying email + registered mobile number), and log out cleanly. | `login.php`, `reset-password.php`, `logout.php` |
| **FR-09** | Provide protected profile and booking-history pages where users can view only their own requests and cancel `requested` bookings. | `account.php`, `my-bookings.php`, `includes/auth.php` (`requireLogin`) |
| **FR-10** | Validate all user input (names, emails, Egyptian phones, passwords, ISO dates) with regular expressions on both client and server. | `assets/js/validation.js`, `includes/validation.php` |
| **FR-11** | Provide About, Contact, and 404 Not Found pages. | `about.php`, `contact.php`, `404.php` |

---

## 4. Non-Functional Requirements

| ID | Category | Specification |
|---|---|---|
| **NFR-01** | **Markup Standards** | All rendered pages use valid **XHTML 1.0 Strict** (`<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Strict//EN" ...>`), lowercase self-closed tags, strict nesting, comments, and **zero inline CSS**. |
| **NFR-02** | **Styling & Responsiveness** | Presentation is separated into external CSS files (`assets/css/base.css`, `assets/css/pages.css`) using element, class, ID, and combinator selectors, responsive across desktop, tablet (`<=1050px`, `<=820px`), and mobile (`<=640px`, `<=600px`). |
| **NFR-03** | **Modularity** | JavaScript is organized into separate `.js` files (`validation.js`, `ajax.js`, `app.js`, `cars.js`, `booking.js`) containing small reusable functions with explicit parameters and return values. |
| **NFR-04** | **Safe AJAX Parsing** | JSON is parsed via `JSON.parse()` and XML via `xhr.responseXML` / `DOMParser`. `eval()` and `new Function()` are never used. DOM updates avoid `innerHTML` to prevent XSS. |
| **NFR-05** | **Database Security** | All SQL operations use native PDO prepared statements (`PDO::ATTR_EMULATE_PREPARES => false`). Passwords are hashed with `password_hash()` and verified with `password_verify()`. |
| **NFR-06** | **Session & Form Security** | Sessions use `HttpOnly` + `SameSite=Lax` cookies and regenerate session IDs on login (`session_regenerate_id(true)`). State-changing `POST` forms verify CSRF tokens with `hash_equals()`. |
| **NFR-07** | **Secret Management** | Local database credentials live in `config/database.php`, which is excluded in `.gitignore`. Only `config/database.example.php` is committed to GitHub. |
| **NFR-08** | **Cross-Browser Support** | Standard XHTML, CSS3, and ES5-compatible `XMLHttpRequest` scripts work consistently in Chrome, Microsoft Edge, Firefox, and Safari. |

---

## 5. UML Use Case Diagram

```mermaid
flowchart LR
    Guest["Guest Visitor"]
    Driver["Registered Driver"]

    subgraph RentoraSystem["Rentora Web Application (PHP + MySQL)"]
        UC1(["Browse & Filter Fleet (JSON AJAX)"])
        UC2(["View Quick Specs (XML AJAX)"])
        UC3(["View Car Details"])
        UC4(["Fill Booking Draft & Estimate"])
        UC5(["Register Account"])
        UC6(["Log In / Reset Password"])
        UC7(["Review & Submit Booking Request"])
        UC8(["View Confirmation & Booking History"])
        UC9(["Cancel Pending Request"])
        UC10(["Log Out"])
    end

    Guest --> UC1
    Guest --> UC2
    Guest --> UC3
    Guest --> UC4
    Guest --> UC5
    Guest --> UC6

    Driver --> UC1
    Driver --> UC2
    Driver --> UC3
    Driver --> UC4
    Driver --> UC6
    Driver --> UC7
    Driver --> UC8
    Driver --> UC9
    Driver --> UC10
```

---

## 6. UML Class Diagram

The class diagram below models the 6 MySQL domain entities alongside the PHP and JavaScript helper modules that operate on them.

```mermaid
classDiagram
    class User {
        +int id
        +string display_name
        +string email
        +string phone
        +string password_hash
        +timestamp created_at
        +timestamp updated_at
    }

    class Category {
        +int id
        +string slug
        +string name
    }

    class Car {
        +int id
        +string slug
        +int category_id
        +string brand
        +string model
        +string name
        +int model_year
        +string transmission
        +int seats
        +string fuel_type
        +int luggage
        +int price_per_day
        +string currency
        +int sort_order
        +bool featured
        +bool published
        +string description
        +string image_path
        +string location_label
    }

    class CarFeature {
        +int id
        +int car_id
        +string feature_name
    }

    class PickupLocation {
        +int id
        +string name
    }

    class Booking {
        +int id
        +string reference_code
        +int user_id
        +int car_id
        +int pickup_location_id
        +string car_name_snapshot
        +int daily_rate_snapshot
        +string currency
        +date pickup_date
        +date return_date
        +int rental_days
        +int estimated_total
        +string customer_name
        +string customer_email
        +string customer_phone
        +string status
        +timestamp created_at
        +timestamp updated_at
    }

    class CarsRepository {
        +getCategories(pdo) array
        +getPickupLocations(pdo) array
        +getFeaturedCars(pdo, limit) array
        +searchPublishedCars(pdo, search, categorySlug, maxPrice, sort) array
        +getPublishedCarBySlug(pdo, slug) array
        +createBookingRequest(pdo, user, car, location, input) array
        +getUserBookings(pdo, userId) array
        +getUserBookingByReference(pdo, userId, referenceCode) array
        +cancelUserBooking(pdo, userId, referenceCode) bool
    }

    class ValidationHelper {
        +validateFullName(name) string
        +validateEmail(email) string
        +validateEgyptianPhone(phone) string
        +validatePassword(password) string
        +calculateRentalDays(pickup, returnDate) int
        +validateRentalDates(pickup, returnDate) string
        +escapeHtml(value) string
    }

    class AuthHelper {
        +startAppSession() void
        +getCsrfToken() string
        +verifyCsrfToken(token) bool
        +getCurrentUser(pdo) array
        +loginUserSession(user) void
        +logoutUserSession() void
        +requireLogin(pdo, redirectPath) array
    }

    class AjaxClient {
        +requestJson(url, onSuccess, onError) void
        +requestXml(url, onSuccess, onError) void
        +getXmlText(parentNode, tagName) string
    }

    Category "1" --> "0..*" Car : classifies
    Car "1" *-- "0..*" CarFeature : has
    User "1" --> "0..*" Booking : submits
    Car "1" --> "0..*" Booking : referenced by
    PickupLocation "1" --> "0..*" Booking : pickup point
    CarsRepository ..> Car : queries
    CarsRepository ..> Booking : reads and writes
    CarsRepository ..> ValidationHelper : uses
    AuthHelper ..> User : authenticates
```

---

## 7. UML Sequence Diagrams

### 7.1 Live Fleet Filtering (JSON AJAX) & Quick Specs Preview (XML AJAX)

```mermaid
sequenceDiagram
    actor User
    participant Browser as "cars.php + cars.js"
    participant Ajax as "ajax.js (XMLHttpRequest)"
    participant JsonApi as "api/cars.php"
    participant XmlApi as "api/car-xml.php"
    participant Repo as "includes/cars-repo.php"
    participant DB as "MySQL (rentora)"

    User->>Browser: Changes category, price, sort, or types search
    Browser->>Ajax: requestJson("api/cars.php?...")
    Ajax->>JsonApi: GET /api/cars.php
    JsonApi->>Repo: searchPublishedCars(pdo, search, category, maxPrice, sort)
    Repo->>DB: Prepared SELECT JOIN categories
    DB-->>Repo: Matching car rows
    Repo-->>JsonApi: Array of cars
    JsonApi-->>Ajax: 200 OK (application/json)
    Ajax->>Ajax: JSON.parse(responseText)
    Ajax-->>Browser: Parsed JSON object
    Browser-->>User: Renders updated .car-grid via DOM API

    User->>Browser: Clicks "Quick specs (XML)" on a car card
    Browser->>Ajax: requestXml("api/car-xml.php?slug=...")
    Ajax->>XmlApi: GET /api/car-xml.php?slug=...
    XmlApi->>XmlApi: Validate slug with regex /^[a-z0-9-]+$/
    XmlApi->>Repo: getPublishedCarBySlug(pdo, slug)
    Repo->>DB: Prepared SELECT car + car_features
    DB-->>Repo: Car details and features
    Repo-->>XmlApi: Car array
    XmlApi-->>Ajax: 200 OK (application/xml via DOMDocument)
    Ajax->>Ajax: Read responseXML / DOMParser (no eval)
    Ajax-->>Browser: XML Document
    Browser-->>User: Displays #xml-preview-container panel
```

### 7.2 Two-Step Booking Request & Confirmation

```mermaid
sequenceDiagram
    actor Driver
    participant Form as "booking.php + booking.js"
    participant Checkout as "checkout.php"
    participant Val as "includes/validation.php"
    participant Repo as "includes/cars-repo.php"
    participant DB as "MySQL (rentora)"
    participant Confirm as "confirmation.php"

    Driver->>Form: Fills name, email, phone, location, dates
    Form->>Form: booking.js updates #summary-days & #summary-total
    Driver->>Form: Submits booking form
    Form->>Form: RentoraValidation checks fields with regex
    Form->>Checkout: POST booking.php (validates CSRF + regex)
    Note over Form,Checkout: Stores $_SESSION['booking_draft'] and redirects to checkout.php
    Checkout-->>Driver: Displays Step 2 Review (no payment fields)

    Driver->>Checkout: Clicks "Send booking request" (POST)
    Checkout->>Val: Re-validates draft fields & dates on server
    Checkout->>Repo: createBookingRequest(pdo, user, car, location, draft)
    Repo->>Repo: Recalculates rental_days & estimated_total server-side
    Repo->>DB: Prepared INSERT INTO bookings (status = 'requested')
    DB-->>Repo: Saved booking row
    Checkout-->>Driver: Redirects to confirmation.php?ref=RNT-...

    Driver->>Confirm: GET confirmation.php?ref=RNT-...
    Confirm->>Repo: getUserBookingByReference(pdo, userId, ref)
    Repo->>DB: Prepared SELECT WHERE user_id = :uid AND reference_code = :ref
    DB-->>Confirm: Booking record
    Confirm-->>Driver: Displays saved reference and summary
```

---

## 8. Database ER Diagram & Schema

The MySQL database (`rentora`, `utf8mb4_unicode_ci`) consists of **6 related InnoDB tables** defined in `database/rentora.sql`:

```mermaid
erDiagram
    categories ||--o{ cars : "categorizes"
    cars ||--o{ car_features : "includes"
    users ||--o{ bookings : "creates"
    cars ||--o{ bookings : "booked in"
    pickup_locations ||--o{ bookings : "pickup at"

    categories {
        INT id PK
        VARCHAR slug UK
        VARCHAR name
    }

    pickup_locations {
        INT id PK
        VARCHAR name UK
    }

    cars {
        INT id PK
        VARCHAR slug UK
        INT category_id FK
        VARCHAR brand
        VARCHAR model
        VARCHAR name
        SMALLINT model_year
        VARCHAR transmission
        TINYINT seats
        VARCHAR fuel_type
        TINYINT luggage
        INT price_per_day
        CHAR currency
        INT sort_order
        TINYINT featured
        TINYINT published
        TEXT description
        VARCHAR image_path
        VARCHAR location_label
    }

    car_features {
        INT id PK
        INT car_id FK
        VARCHAR feature_name
    }

    users {
        INT id PK
        VARCHAR display_name
        VARCHAR email UK
        VARCHAR phone
        VARCHAR password_hash
        TIMESTAMP created_at
        TIMESTAMP updated_at
    }

    bookings {
        INT id PK
        VARCHAR reference_code UK
        INT user_id FK
        INT car_id FK
        INT pickup_location_id FK
        VARCHAR car_name_snapshot
        INT daily_rate_snapshot
        CHAR currency
        DATE pickup_date
        DATE return_date
        TINYINT rental_days
        INT estimated_total
        VARCHAR customer_name
        VARCHAR customer_email
        VARCHAR customer_phone
        ENUM status
        TIMESTAMP created_at
        TIMESTAMP updated_at
    }
```

### Design Highlights
- **Price & Name Snapshots (`bookings`):** `car_name_snapshot` and `daily_rate_snapshot` preserve the vehicle name and daily price at the moment the request was submitted, even if catalog prices change later.
- **Referential Integrity:** Foreign keys use `ON DELETE RESTRICT` on `categories`, `users`, `cars`, and `pickup_locations` (protecting booking history) and `ON DELETE CASCADE` on `car_features`.

---

## 9. How to Run & Verify on Windows (XAMPP)

1. Start **Apache** and **MySQL** in **XAMPP Control Panel**.
2. Open **http://localhost/phpmyadmin**, click **Import**, select `database/rentora.sql`, and click **Import** to create `rentora` with all 6 tables and 14 seeded cars.
3. Ensure `config/database.php` exists (copied from `config/database.example.php`).
4. Copy the project folder to `C:\xampp\htdocs\rentora`:
   ```powershell
   robocopy "C:\Users\lenovo\Downloads\renotra-main" "C:\xampp\htdocs\rentora" /MIR /XD .git
   ```
5. Open **http://localhost/rentora/** in your browser.

---

## 10. Teaching Assistant (TA) Quick Explanation Guide

- **Why XHTML 1.0 Strict?** Every page uses `includes/layout.php` to emit the XHTML 1.0 Strict DOCTYPE and `xmlns`, lowercase tags, self-closed empty tags (`<br />`, `<img />`, `<input />`), valid `<div>`-based layout (no HTML5-only tags or attributes), and zero inline `style="..."` attributes.
- **How are CSS selectors used?** `assets/css/base.css` and `assets/css/pages.css` combine element selectors (`body`, `img`, `h1`), class selectors (`.car-card`, `.btn`, `.modal-overlay`), ID selectors (`#main-content`, `#site-nav`, `#filters`, `#catalogue-results`, `#booking-form`), and combinators (`.site-nav a`, `.form-card > h2`, `.step + .step`, `.field input.is-invalid ~ .field-error`).
- **How does dual validation work?** Client-side JavaScript (`assets/js/validation.js`) checks names, emails, Egyptian phones (`010/011/012/015`), passwords, and `YYYY-MM-DD` dates with regex before submitting; PHP (`includes/validation.php`) runs the exact same regex checks on the server so disabled JS or crafted POST requests cannot bypass validation.
- **Where are JSON and XML AJAX used?** On `cars.php`, typing in search or changing filters calls `api/cars.php` and parses **JSON** via `JSON.parse()`. Clicking **Quick specs (XML)** on any car card calls `api/car-xml.php` and parses **XML** via `xhr.responseXML` / `DOMParser`. Neither uses `eval()`.
- **How is the database secured?** All SQL queries use PDO prepared statements (`includes/cars-repo.php`, `includes/auth.php`), passwords are stored using `password_hash()` and checked with `password_verify()`, and `config/database.php` is gitignored so credentials stay off GitHub.
