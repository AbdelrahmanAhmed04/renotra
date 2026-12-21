# Rentora Firestore Database Design

## 1. Database overview

Rentora uses Cloud Firestore, a document database. It does not use relational tables, SQL joins, or database-enforced foreign keys. The application has two top-level collections and one nested subcollection:

```text
cars/{carId}
users/{uid}
users/{uid}/bookings/{bookingId}
```

Firebase Authentication stores credentials separately. A Firestore user profile contains no password.

## 2. ER-style relationship diagram

```mermaid
erDiagram
    FIREBASE_AUTH_USER ||--o| USER_PROFILE : "uid identifies"
    USER_PROFILE ||--o{ BOOKING : "owns subcollection"
    CAR ||--o{ BOOKING : "carId references and fields snapshot"

    FIREBASE_AUTH_USER {
        string uid PK
        string email
        string displayName
    }

    USER_PROFILE {
        string uid PK
        string displayName
        string email
        string phone
        timestamp createdAt
        timestamp updatedAt
    }

    CAR {
        string carId PK
        string name
        string category
        number pricePerDay
        string currency
        boolean published
        boolean featured
        number sortOrder
    }

    BOOKING {
        string bookingId PK
        string userId
        string carId
        string carNameSnapshot
        number dailyRateSnapshot
        string status
        timestamp createdAt
    }
```

The lines describe application relationships, not Firestore foreign-key constraints. `Booking.carId` and `Booking.userId` are strings. Ownership is primarily enforced by the booking's path and security rules.

## 3. `cars` collection

### 3.1 Path and purpose

- Path: `cars/{carId}`
- Document ID: deterministic slug such as `toyota-corolla-2024`
- Purpose: public, read-only-to-browser vehicle catalogue
- Administrative source: `src/data/cars.js` through `scripts/seedCars.mjs`

### 3.2 Fields

| Field | Firestore type | Required by UI/flow | Purpose |
| --- | --- | --- | --- |
| `brand` | string | Yes | Manufacturer displayed and searched |
| `model` | string | Yes | Model displayed and searched |
| `name` | string | Yes | Full display name and booking snapshot source |
| `year` | number | Yes | Model-year display |
| `category` | string | Yes | Catalogue filter and label; seeded values are economy, sedan, suv, family, premium |
| `transmission` | string | Yes | Card/details specification |
| `seats` | number | Yes | Capacity display |
| `fuelType` | string | Yes | Details specification |
| `luggage` | number | Yes | Luggage capacity display |
| `pricePerDay` | number | Yes | Estimate calculation and rules comparison |
| `currency` | string | Yes | Currency display; current rules require `EGP` for bookings |
| `sortOrder` | number | Yes | Recommended catalogue ordering |
| `featured` | boolean | Yes | Home-page featured selection |
| `published` | boolean | Yes | Public-read eligibility |
| `description` | string | Yes | Details-page copy |
| `features` | array of strings | Yes | Details-page feature list |
| `images` | array of strings | Yes | Public asset paths; first image is used |
| `locationLabel` | string | Optional fallback | Vehicle-area label |
| `updatedAt` | timestamp | Added by seed script | Administrative seed/update timestamp |

### 3.3 Reads and writes

| Operation | Function/file | Notes |
| --- | --- | --- |
| Query all published | `getPublishedCars()` in `src/services/cars.js` | `where('published','==',true)` plus `orderBy('sortOrder','asc')` |
| Select featured | `getFeaturedCars()` | Filters the published array in browser memory |
| Read one published car | `getPublishedCar(id)` | Uses `getDoc`; returns `null` when missing/unpublished |
| Re-read before booking | `createBooking()` in `src/services/bookings.js` | Uses current name/rate/currency rather than trusting session data |
| Upsert inventory | `scripts/seedCars.mjs` | Admin SDK batch with deterministic IDs and merge mode |
| Browser writes | Denied by `firestore.rules` | No customer/admin browser workflow exists |

## 4. `users` collection

### 4.1 Path and purpose

- Path: `users/{uid}`
- Document ID: Firebase Authentication UID
- Purpose: customer profile data used for display and booking-form prefilling

### 4.2 Fields

| Field | Firestore type | Creation rule | Purpose |
| --- | --- | --- | --- |
| `displayName` | string | Non-empty, maximum 80 characters | Customer name |
| `email` | string | Non-empty, maximum 254 characters, must equal Auth token email | Profile contact/identity snapshot |
| `phone` | string | Maximum 24 characters | Booking-form prefill |
| `createdAt` | timestamp | Must equal server request time | Audit creation time |
| `updatedAt` | timestamp | Must equal server request time | Last profile update time |

The rules allow owners to update only `displayName`, `phone`, and `updatedAt`. The inspected frontend does not currently expose profile editing, so this is a permitted data capability without an implemented UI/service workflow.

### 4.3 Reads and writes

| Operation | Function/file | Notes |
| --- | --- | --- |
| Create profile | `registerUser()` in `src/services/auth.js` | Runs after Firebase Auth account creation |
| Read profile | `getUserProfile(uid)` | Used by Account and Booking pages |
| Update profile | No frontend function | Rules permit a limited owner update, but feature is not implemented |
| Delete profile | Denied | No deletion workflow exists |

## 5. `bookings` subcollection

### 5.1 Path and purpose

- Path: `users/{uid}/bookings/{bookingId}`
- Document ID: Firestore auto-generated ID from `addDoc`
- Purpose: persistent owner-private booking-request record
- Initial status: `requested`
- Customer transition: `requested` to `cancelled`

### 5.2 Fields

| Field | Firestore type | Source | Purpose/rule |
| --- | --- | --- | --- |
| `userId` | string | Authenticated user's UID | Must equal path UID and Auth UID |
| `carId` | string | Selected car document ID | Must identify a published car; maximum 100 characters |
| `carNameSnapshot` | string | Current `car.name` | Must equal referenced car name at creation |
| `dailyRateSnapshot` | number | Current `car.pricePerDay` | Must equal referenced car rate |
| `currency` | string | Current `car.currency` | Must match car and equal `EGP` |
| `pickupDate` | string | Booking form | ISO-like `YYYY-MM-DD` format |
| `returnDate` | string | Booking form | Must lexically follow pickup date |
| `rentalDays` | integer | `rentalDays()` | Must be between 1 and 30 |
| `estimatedTotal` | number | Rate multiplied by rental days | Must equal snapshot rate × stored days and remain within bounds |
| `customerName` | string | Booking form/profile | Non-empty, maximum 80 characters |
| `customerEmail` | string | Booking form/profile | Non-empty, maximum 254 characters |
| `customerPhone` | string | Booking form/profile | Non-empty, maximum 24 characters |
| `pickupLocation` | string | Booking form select | Maximum 120 characters |
| `status` | string | Booking service | Must be `requested` on create; may become `cancelled` |
| `createdAt` | timestamp | `serverTimestamp()` | Must equal server request time on creation |
| `updatedAt` | timestamp | `serverTimestamp()` | Creation/update audit timestamp |

### 5.3 Snapshot rationale

`carNameSnapshot`, `dailyRateSnapshot`, and `currency` preserve what was requested even if the catalogue changes later. The booking history therefore does not depend on the current car name or rate for display.

### 5.4 Reads and writes

| Operation | Function/file | Query/write |
| --- | --- | --- |
| Create | `createBooking(user, input)` | `addDoc(collection(db,'users',uid,'bookings'), record)` |
| Read history | `getUserBookings(uid)` | `where('userId','==',uid)` and `orderBy('createdAt','desc')` |
| Read one | `getBooking(uid,id)` | Direct `getDoc` under owner's path |
| Cancel | `cancelBooking(uid,bookingId)` | Updates only `status` and `updatedAt` |
| Delete | No function; denied by rules | History is retained |

## 6. Security-rule access matrix

| Resource | Unauthenticated read | Authenticated owner read | Other-user read | Browser create | Browser update | Browser delete |
| --- | --- | --- | --- | --- | --- | --- |
| Published car | Allowed | Allowed | Allowed | Denied | Denied | Denied |
| Unpublished car | Denied | Denied | Denied | Denied | Denied | Denied |
| `users/{uid}` | Denied | Allowed | Denied | Owner only with exact validated fields | Owner only; name/phone/timestamp fields | Denied |
| `users/{uid}/bookings/{id}` | Denied | Allowed | Denied | Owner only with exact validated record | Owner-only cancellation transition | Denied |
| Any unknown path | Denied | Denied | Denied | Denied | Denied | Denied |

The default rule at the end of `firestore.rules` denies all unmatched reads and writes.

## 7. Indexes

`firestore.indexes.json` defines:

1. Cars collection index: `published ASC`, `sortOrder ASC`.
2. Bookings collection index: `userId ASC`, `createdAt DESC`.

These match `getPublishedCars()` and `getUserBookings()` respectively. Index deployment is required in the Firebase project for production queries.

## 8. Data lifecycle

```mermaid
flowchart LR
    Seed[src/data/cars.js] --> Seeder[scripts/seedCars.mjs]
    Seeder --> Cars[(cars documents)]
    Auth[Firebase Auth registration] --> Profile[(users/uid)]
    Cars --> Draft[Browser booking draft]
    Profile --> Draft
    Draft --> Create[createBooking]
    Create --> Booking[(users/uid/bookings/id)]
    Booking --> Cancel[requested to cancelled update]
    Cancel --> Booking
```

- Catalogue seed is an upsert and does not delete bookings.
- Booking drafts are temporary browser `sessionStorage`, not Firestore data.
- Saved bookings persist until an administrative retention process is introduced; client deletion is denied.

## 9. Integrity and privacy observations

### Verified protections

- Owner UID is checked against the authenticated UID and document path.
- Booking fields are allowlisted and required.
- Name, rate, and currency are checked against the published car.
- Total arithmetic is checked against stored rate and stored day count.
- Server timestamps are required.
- Cross-user reads/updates and car writes are covered by rule tests.
- Passwords remain in Firebase Authentication.

### Known limitations

- Firestore rules do not independently calculate the calendar difference between `pickupDate` and `returnDate`; they trust the bounded `rentalDays` integer supplied by the application.
- Rules do not enforce that pickup is today or later. The frontend does.
- There is no availability calendar, vehicle allocation, transaction, or double-booking prevention.
- There is no automated deletion/retention policy or user account deletion workflow.
- Queries are unpaginated and suitable for the small demonstration dataset rather than an unbounded production workload.
- `customerEmail` is validated for length in rules, not against the Auth token email; this permits a separate contact email by design.

## 10. Example documents

Examples below illustrate shape only; IDs and timestamps are not asserted production values.

```json
// cars/toyota-corolla-2024
{
  "name": "Toyota Corolla",
  "brand": "Toyota",
  "model": "Corolla",
  "year": 2024,
  "category": "sedan",
  "pricePerDay": 2200,
  "currency": "EGP",
  "published": true,
  "featured": true,
  "sortOrder": 4
}
```

```json
// users/{uid}/bookings/{bookingId}
{
  "userId": "{uid}",
  "carId": "toyota-corolla-2024",
  "carNameSnapshot": "Toyota Corolla",
  "dailyRateSnapshot": 2200,
  "currency": "EGP",
  "pickupDate": "2099-06-10",
  "returnDate": "2099-06-13",
  "rentalDays": 3,
  "estimatedTotal": 6600,
  "status": "requested"
}
```

