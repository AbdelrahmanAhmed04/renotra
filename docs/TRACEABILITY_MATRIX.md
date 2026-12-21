# Rentora Requirements Traceability Matrix

## 1. Functional traceability

| Requirement | Short description | Page/component | Source file | Principal function(s) | Test or verification method |
| --- | --- | --- | --- | --- | --- |
| FR-001 | Register validated user | Register page | `src/pages/auth.js`; `src/utils/validation.js` | `mountRegister`, `validateEmail`, `validatePhone`, `passwordMessage` | Integration flow plus invalid-input manual cases |
| FR-002 | Create Firestore profile | Registration service | `src/services/auth.js` | `registerUser` | `tests/integration/booking-flow.test.js`; own-profile rules test |
| FR-003 | Email/password login | Login page/service | `src/pages/auth.js`; `src/services/auth.js` | `mountLogin`, `loginUser` | Integration flow and invalid-credential manual test |
| FR-004 | Restore persisted auth | Application startup | `src/main.js`; `src/services/firebase.js`; `src/services/auth.js` | `waitForInitialAuth`, `observeAuth`, `setPersistence` | Register/login, refresh protected route, verify user remains authenticated |
| FR-005 | Logout | Account navigation | `src/pages/account.js`; `src/services/auth.js` | `bindAccount`, `logoutUser` | Manual logout then revisit account route |
| FR-006 | Password reset | Login page/service | `src/pages/auth.js`; `src/services/auth.js` | `mountLogin`, `resetPassword` | Emulator reset-link check or configured production email test |
| FR-007 | Protect account routes and redirect | Account pages | `src/pages/account.js`; `src/pages/auth.js` | `protectAndProfile`, `safeRedirect` | Open account signed out; verify safe return and reject external redirect |
| FR-008 | Display own profile | Account page | `src/pages/account.js`; `src/services/auth.js` | `mountAccount`, `getUserProfile` | Integration profile assertion plus manual UI check |
| FR-009 | Edit profile | None | No UI/service implementation; limited rule exists in `firestore.rules` | None | Confirm absence; status is Not implemented |
| FR-010 | Query published cars | Cars page/service | `src/pages/cars.js`; `src/services/cars.js` | `mountCars`, `getPublishedCars` | Rules public/hidden test; seeded catalogue manual check |
| FR-011 | Featured cars on Home | Home/cards/service | `src/pages/home.js`; `src/components/carCard.js`; `src/services/cars.js` | `mountHome`, `getFeaturedCars`, `carCard` | Seed catalogue, open Home, verify maximum three featured records |
| FR-012 | Name search | Cars page | `src/pages/cars.js` | `applyFilters` | Search by brand/model/name and verify count/cards |
| FR-013 | Category filter | Cars page | `src/pages/cars.js` | `mountCars`, `applyFilters` | Select each category; open Home category URL |
| FR-014 | Maximum-price filter | Cars page | `src/pages/cars.js` | `applyFilters` | Select price ceilings and compare displayed rates |
| FR-015 | Sort results | Cars page | `src/pages/cars.js` | `applyFilters` | Verify ascending/descending/name order |
| FR-016 | Reset and empty recovery | Cars page | `src/pages/cars.js` | `resetFilters`, `applyFilters` | Force zero matches then reset |
| FR-017 | Fetch selected car by route ID | Details page/service/router | `src/main.js`; `src/pages/carDetails.js`; `src/services/cars.js` | `Router.render`, `mountCarDetails`, `getPublishedCar` | Open valid, missing, and unpublished IDs |
| FR-018 | Display car details | Details page | `src/pages/carDetails.js` | `mountCarDetails` | Compare rendered values to seeded Firestore document |
| FR-019 | Direct booking workflow | Card/details/booking | `src/components/carCard.js`; `src/pages/carDetails.js`; `src/pages/booking.js` | `carCard`, `mountBooking` | Start request from a car and inspect `?car=` URL |
| FR-020 | Prefill booking values | Booking page/services | `src/pages/booking.js`; `src/services/auth.js` | `mountBooking`, `getUserProfile` | Search dates, sign in, open booking, verify available prefill |
| FR-021 | Validate booking input/dates | Booking page/utilities | `src/pages/booking.js`; `src/utils/dates.js`; `src/utils/validation.js` | `mountBooking`, `validateRentalDates` | `tests/unit/dates.test.js`; invalid phone/email/name manual tests |
| FR-022 | Live rental estimate | Booking page/date utility | `src/pages/booking.js`; `src/utils/dates.js`; `src/utils/format.js` | `summary`, `update` closure, `rentalDays` | Unit date tests and manual rate × days comparison |
| FR-023 | Persist draft in session | Booking page | `src/pages/booking.js` | `mountBooking` submit handler | Submit valid form, refresh Checkout in same tab |
| FR-024 | Review without payment | Checkout page | `src/pages/booking.js` | `mountCheckout`, `summary` | Inspect review fields and confirm no payment controls |
| FR-025 | Require login for submission | Checkout/auth | `src/pages/booking.js`; `src/pages/auth.js` | `mountCheckout`, `safeRedirect` | Guest confirmation redirects to Login and returns to Checkout |
| FR-026 | Create owner booking with snapshots | Booking service | `src/services/bookings.js` | `createBooking` | Integration test; rules valid create and manipulation tests |
| FR-027 | Read saved confirmation | Confirmation page/service | `src/pages/booking.js`; `src/services/bookings.js` | `mountConfirmation`, `getBooking` | Integration record read plus invalid/cross-user ID checks |
| FR-028 | Display own history | Account page/service | `src/pages/account.js`; `src/services/bookings.js` | `mountBookings`, `getUserBookings`, `bookingItem` | Integration history assertion; cross-user rules test |
| FR-029 | Cancel requested booking | Account page/service/rules | `src/pages/account.js`; `src/services/bookings.js`; `firestore.rules` | `mountBookings`, `cancelBooking` | Integration cancellation; transition/immutable-field rules tests |
| FR-030 | SPA navigation/history/refresh/404 | Router/layout/hosting | `src/main.js`; `src/components/layout.js`; `firebase.json`; `vercel.json` | `Router.navigate`, `Router.bindLinks`, `Router.render` | Back/Forward, direct route refresh, unknown route manual tests |
| FR-031 | Async UI states | Pages/cards/router | `src/pages/*.js`; `src/components/carCard.js`; `src/main.js` | `loadingCards`, page mount error branches, router catch | Disconnect emulator/network; empty catalogue/history; invalid ID |
| FR-032 | Informational prototype pages | Static/Home/layout | `src/pages/home.js`; `src/pages/static.js`; `src/components/layout.js` | `renderHome`, `renderAbout`, `renderContact`, `footer` | Manual content and route review |

## 2. Non-functional traceability

| Requirement | Category | Implementation evidence | Verification |
| --- | --- | --- | --- |
| NFR-001 | Owner authorization | `isOwner(uid)` and nested rules in `firestore.rules` | Cross-user profile/booking rules tests |
| NFR-002 | Catalogue write protection | `allow create, update, delete: if false` for cars | Unauthorized car-write rules tests |
| NFR-003 | Booking creation validation | `validBookingCreate(uid)` | Valid create, price manipulation, unsupported status tests |
| NFR-004 | Cancellation-only update | Booking update rule and `cancelBooking` | Allowed cancel, immutable-field, reverse-transition tests |
| NFR-005 | Credential privacy | Firebase Auth service; no password field in Firestore schemas | Source/schema inspection |
| NFR-006 | Snapshot integrity | `createBooking` re-fetch and calculation | Integration test and rules manipulation tests |
| NFR-007 | Independent date consistency | Not present in current rules | Crafted inconsistent date/day request should expose limitation |
| NFR-008 | Usability states | Labels, field errors, notices, skeletons, empty/error branches | Manual task-based usability review |
| NFR-009 | Accessibility | Skip link, focus styles, semantic forms, ARIA, live regions, reduced motion | `tests/unit/layout.test.js` plus axe/keyboard/screen-reader audit |
| NFR-010 | Responsiveness | Breakpoints in `base.css` and `pages.css`; 320 px minimum | Responsive browser/device matrix |
| NFR-011 | Reliability | Page-level `try/catch`, fallbacks, router catch, image fallback | Network/failure injection scenarios |
| NFR-012 | Maintainability | ES-module separation and `eslint.config.js` | Run `npm run lint`; architecture review |
| NFR-013 | Testability | Unit, rules, and integration suites under `tests/` | Run `npm test`, `npm run test:rules`, `npm run test:integration` |
| NFR-014 | Filter performance | One initial query; `applyFilters` uses module array | Browser network observation during typing |
| NFR-015 | Production build | Vite scripts in `package.json` | Run `npm run build`; no numeric SLA claimed |
| NFR-016 | Pagination scalability | No pagination/cursors in current queries | Large-dataset review; status Proposed |
| NFR-017 | Availability | Firebase managed services and hosted SPA | Provider/deployment monitoring; offline test |
| NFR-018 | Compatibility | Standards-based modern browser APIs | Defined cross-browser matrix |
| NFR-019 | Privacy/minimization | Profile/contact/request fields; no payment fields | Form/schema inspection and privacy review |
| NFR-020 | Seed recoverability | Deterministic merge batch and explicit production guard | Controlled repeated seed execution |

## 3. Existing automated-test coverage summary

| Test file | Covered area |
| --- | --- |
| `tests/unit/dates.test.js` | UTC day calculation, reversed/overlong dates, date addition |
| `tests/unit/validation.test.js` | Email, Egyptian phone normalization/validation, password shape |
| `tests/unit/layout.test.js` | Idempotent mobile-menu event binding and open/close state |
| `tests/rules/firestore.rules.test.js` | Published/hidden reads, car writes, profile ownership, booking ownership, tampering, cancellation |
| `tests/integration/booking-flow.test.js` | Registration, profile, logout/login, booking create/read/history/cancel against emulators |

The existence of a test is not a claim that it was executed for this documentation task. Execution evidence should be recorded separately in the test report or CI output.

