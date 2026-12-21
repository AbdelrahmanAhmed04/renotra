# Rentora Software Requirements Specification

## 1. Document control

| Item | Value |
| --- | --- |
| System | Rentora car-rental booking-request web application |
| Document type | Software Requirements Specification (SRS) |
| Evidence base | Repository source, Firebase configuration/rules, automated tests, and deployed homepage response |
| Deployment checked | `https://rentora-1f394.web.app/` returned HTTP 200 with the Rentora application shell |
| Architecture | Vite-built vanilla JavaScript single-page application (SPA) with Firebase Authentication and Cloud Firestore |
| Important correction | The implementation does **not** use React, React Router, Context, or a custom Node.js server |

## 2. Purpose and scope

Rentora is an educational web application that lets visitors inspect a published vehicle catalogue and lets authenticated users submit and manage booking **requests**. It demonstrates client-side routing, Firebase email/password authentication, Firestore persistence, owner-scoped access rules, responsive design, validation, and automated testing.

The application does not confirm reservations, check real-time availability, collect payments, allocate vehicles, create rental contracts, or provide an administrator interface. These are deliberate scope exclusions rather than implemented capabilities.

## 3. Product context

### 3.1 Runtime model

The production artefact is a static browser application. Vite uses Node.js during development and build time, but the deployed code runs in the browser. Browser modules communicate directly with Firebase Authentication and Firestore through the Firebase client SDK. Firebase Hosting serves `dist/` and rewrites application routes to `index.html`.

### 3.2 Principal modules

| Layer | Primary files | Responsibility |
| --- | --- | --- |
| Entry and routing | `index.html`, `src/main.js` | Mount point, custom History API router, route selection, render/mount lifecycle |
| Shared presentation | `src/components/layout.js`, `src/components/carCard.js` | Header, footer, mobile menu, shared vehicle cards |
| Route pages | `src/pages/*.js` | Page HTML, event handlers, loading/error/empty states |
| Data access | `src/services/*.js` | Firebase initialization and Auth/Firestore operations |
| Business utilities | `src/utils/*.js` | Dates, validation, formatting, escaping, icons |
| Persistent data | Cloud Firestore | Published cars, user profiles, booking subcollections |
| Authorization | `firestore.rules` | Published-only catalogue reads and owner-only profile/booking access |
| Presentation | `src/styles/base.css`, `src/styles/pages.css` | Design system, responsive page layouts, focus and reduced-motion rules |

## 4. Users and operating environment

### 4.1 User classes

- **Visitor:** browses public vehicles, searches and filters, views details, and prepares a booking draft.
- **Registered customer:** has all visitor capabilities and can persist, view, and cancel their own booking requests.
- **Development/maintenance team:** configures, tests, deploys, and seeds the catalogue through trusted tooling. This is not an in-application administrator role.

### 4.2 Environment and dependencies

- Modern browser with JavaScript, ES modules, History API, `sessionStorage`, and native `<dialog>` support.
- Firebase Authentication with Email/Password enabled.
- Cloud Firestore with the repository rules and indexes deployed.
- Firebase Hosting for the verified deployment; a Vercel SPA rewrite is also configured.
- Node.js 22+ and Java 21 are development prerequisites for Vite, tests, Firebase CLI, and emulators.

## 5. Functional requirements

Status values describe the inspected implementation, not future intent.

### 5.1 Registration and authentication

| ID | Requirement | Primary actor | Preconditions | Expected outcome | Priority | Status |
| --- | --- | --- | --- | --- | --- | --- |
| FR-001 | The system shall register a user with full name, email, Egyptian mobile number, and password after client-side validation. | Visitor | Firebase is configured; email is not already registered | Firebase Auth account is created | High | Implemented |
| FR-002 | The system shall create a Firestore profile at `users/{uid}` after successful registration. | Newly registered user | FR-001 succeeds | Profile contains name, Auth email, phone, and server timestamps | High | Implemented |
| FR-003 | The system shall authenticate a registered user using email and password. | Registered customer | Valid account exists | Firebase session is established and the user is redirected | High | Implemented |
| FR-004 | The system shall restore the authenticated session before the initial page render. | Registered customer | A persisted Firebase session exists | `auth.currentUser` is available to the initial route | High | Implemented |
| FR-005 | The system shall allow an authenticated user to log out from the account area. | Registered customer | User is authenticated | Firebase session ends and Home is rendered | High | Implemented |
| FR-006 | The system shall request a Firebase password-reset email for a syntactically valid email address. | Visitor/customer | Firebase is configured | Firebase accepts the reset request or a friendly error is shown | Medium | Implemented; delivery depends on Firebase configuration |
| FR-007 | The system shall redirect unauthenticated access to account routes to Login and preserve a safe local redirect path. | Visitor | Account route is requested | User is sent to Login and can return after authentication | High | Implemented |

### 5.2 Account management

| ID | Requirement | Primary actor | Preconditions | Expected outcome | Priority | Status |
| --- | --- | --- | --- | --- | --- | --- |
| FR-008 | The system shall display the authenticated user's profile name, email, phone, and UID. | Registered customer | User is authenticated; profile may exist | Own profile information is shown | Medium | Implemented |
| FR-009 | The system shall allow users to edit their profile. | Registered customer | User is authenticated | Updated profile would be persisted | Low | Not implemented; rules allow limited updates but no UI/service workflow exists |

### 5.3 Car browsing, search, and details

| ID | Requirement | Primary actor | Preconditions | Expected outcome | Priority | Status |
| --- | --- | --- | --- | --- | --- | --- |
| FR-010 | The system shall retrieve only cars whose Firestore `published` field is `true`, ordered by `sortOrder`. | Visitor | Firestore is reachable and indexed | Public catalogue is displayed | High | Implemented |
| FR-011 | The system shall display up to three featured published cars on Home. | Visitor | Published catalogue contains featured cars | Featured cards replace loading skeletons | Medium | Implemented |
| FR-012 | The system shall filter the loaded catalogue by case-insensitive brand, model, or name text. | Visitor | Catalogue is loaded | Matching cards and result count update in the browser | High | Implemented |
| FR-013 | The system shall filter the loaded catalogue by category. | Visitor | Catalogue is loaded | Only selected-category cars remain | High | Implemented |
| FR-014 | The system shall filter the loaded catalogue by maximum daily price. | Visitor | Catalogue is loaded | Only cars at or below the selected price remain | Medium | Implemented |
| FR-015 | The system shall sort catalogue results by recommended order, ascending/descending price, or name. | Visitor | Catalogue is loaded | Result order updates without a new Firestore query | Medium | Implemented |
| FR-016 | The system shall reset catalogue filters and display an empty-result recovery action. | Visitor | Filters are present | Controls return to defaults and results are recalculated | Medium | Implemented |
| FR-017 | The system shall retrieve a selected published car using the ID captured from `/cars/{id}`. | Visitor | Route contains a car ID | Details are shown or a not-found/error state is rendered | High | Implemented |
| FR-018 | The system shall display the selected car's image, name, year, category, location, description, specifications, features, and daily rate. | Visitor | FR-017 returns a published car | Vehicle decision information is visible | High | Implemented |

### 5.4 Booking request creation

| ID | Requirement | Primary actor | Preconditions | Expected outcome | Priority | Status |
| --- | --- | --- | --- | --- | --- | --- |
| FR-019 | The system shall start a direct booking-request workflow for a selected car; it shall not use a shopping cart. | Visitor | A published car is selected | `/booking?car={id}` loads the corresponding car | High | Implemented |
| FR-020 | The system shall prefill customer fields from the authenticated profile when available and reuse saved search/draft dates. | Visitor/customer | Profile or session data exists | Booking form contains available prior values | Medium | Implemented |
| FR-021 | The system shall validate name, email, Egyptian phone number, pickup date, return date, chronological order, and a maximum 30-day duration before review. | Visitor/customer | Booking form is displayed | Invalid input is rejected with field messages | High | Implemented |
| FR-022 | The system shall update rental-day count and estimated total when booking dates change. | Visitor/customer | Selected car and dates are available | Summary displays `pricePerDay × rentalDays` | High | Implemented |
| FR-023 | The system shall store a validated, unsubmitted booking draft in `sessionStorage`. | Visitor/customer | FR-021 succeeds | Draft survives same-tab navigation/refresh and Checkout opens | High | Implemented |
| FR-024 | The system shall present a review page without payment fields before final submission. | Visitor/customer | A draft and published car exist | Customer can review or edit the request | High | Implemented |
| FR-025 | The system shall require authentication before final booking submission and return the user to Checkout after login. | Visitor | Draft exists; user is not authenticated | Login route receives a safe `/checkout` redirect | High | Implemented |
| FR-026 | The system shall re-fetch the published car, revalidate dates, calculate the authoritative client-side estimate, and save a request under `users/{uid}/bookings/{bookingId}`. | Registered customer | Valid draft; authenticated user; car remains published | Firestore creates an owner-scoped `requested` booking | High | Implemented |
| FR-027 | The system shall display confirmation only after retrieving the newly saved booking by its ID. | Registered customer | Booking write succeeded | Confirmation shows reference, vehicle, dates, and estimate | High | Implemented |

### 5.5 Booking management and general navigation

| ID | Requirement | Primary actor | Preconditions | Expected outcome | Priority | Status |
| --- | --- | --- | --- | --- | --- | --- |
| FR-028 | The system shall list the authenticated user's booking requests in descending creation order. | Registered customer | User is authenticated | Own booking history, status, dates, duration, and estimate are shown | High | Implemented |
| FR-029 | The system shall allow a `requested` booking to transition to `cancelled` after explicit confirmation without deleting its history. | Registered customer | Own booking has `requested` status | Only `status` and `updatedAt` change | High | Implemented |
| FR-030 | The system shall provide SPA navigation, Back/Forward support, active navigation state, direct-route refresh support, and a 404 page. | All users | JavaScript is enabled; hosting rewrite is deployed | Internal navigation works without full reload and unknown routes show 404 | High | Implemented |
| FR-031 | The system shall show loading, empty, invalid-record, and recoverable error states for asynchronous catalogue/account workflows. | All users | Async operation is pending, empty, or fails | Appropriate state or retry guidance is visible | Medium | Implemented |
| FR-032 | The system shall provide Home, About, and Contact informational content that identifies Rentora as an educational prototype. | All users | Route is accessible | Scope and limitations are communicated | Low | Implemented |

## 6. Non-functional requirements

| ID | Category | Requirement and rationale | Measurement or verification | Status |
| --- | --- | --- | --- | --- |
| NFR-001 | Security | Firestore shall deny access by default and permit profile/booking reads only when `request.auth.uid` equals the path UID. | Rules inspection and cross-user emulator tests | Implemented |
| NFR-002 | Security | Browser clients shall not create, update, or delete catalogue cars. | Attempt car writes through client context | Implemented |
| NFR-003 | Security | Booking creation shall use an exact field allowlist, published car values, EGP currency, bounded totals/days, `requested` status, and server timestamps. | Rules inspection and manipulation tests | Implemented |
| NFR-004 | Security | Booking updates shall allow only `requested → cancelled` plus `updatedAt`; deletion shall be denied. | Rules tests for legal/illegal transitions | Implemented |
| NFR-005 | Security/privacy | Passwords shall be managed by Firebase Authentication and shall not be stored in Firestore. | Inspect profile schema and Auth service | Implemented |
| NFR-006 | Data integrity | The client shall re-fetch the selected published car and calculate stored name/rate/currency snapshots before writing. | Integration test and service inspection | Implemented |
| NFR-007 | Data integrity | Security rules should independently verify that `rentalDays` equals the difference between stored dates and that pickup is not in the past. | Submit a crafted client write with inconsistent dates/days | Proposed; current rules validate format/order/bounds but not this cross-field date calculation |
| NFR-008 | Usability | Forms shall provide labels, inline validation, loading/disabled states, clear estimates, and error/empty states. | Keyboard/manual task walkthrough | Implemented |
| NFR-009 | Accessibility | The interface shall provide semantic landmarks, visible focus, skip link, ARIA labels/live regions, keyboard-operable controls, and reduced-motion support. | Automated accessibility scan plus keyboard/screen-reader review | Partially implemented; code evidence exists but no formal audit is recorded |
| NFR-010 | Responsiveness | Layout and navigation shall adapt at the documented CSS breakpoints down to a 320 px minimum body width. | Test representative widths including 320, 600, 820, 900, 1050 px | Implemented in CSS; device matrix verification remains manual |
| NFR-011 | Reliability | Failed Firestore operations and missing records shall produce controlled UI states rather than an unhandled blank page. | Disconnect emulator/network and request invalid IDs | Implemented for principal flows; not every low-level failure has a dedicated recovery action |
| NFR-012 | Maintainability | UI, pages, Firebase services, and utilities shall remain separated into ES modules and pass configured lint checks. | Inspect imports; run `npm run lint` | Implemented structurally; execution result is environment-dependent |
| NFR-013 | Testability | Date, validation, mobile navigation, rules, and complete Auth/booking flow shall have automated tests. | Inspect `tests/`; run documented test commands | Implemented test assets; results are not asserted by this document |
| NFR-014 | Performance | Search/filter/sort shall operate on the already-loaded catalogue without a network request per keystroke. | Observe network traffic while filtering | Implemented |
| NFR-015 | Performance | Production assets shall be minified by Vite; no response-time threshold is claimed without measurement. | Run `npm run build` and inspect output | Implemented build process; quantitative target not specified |
| NFR-016 | Scalability | Catalogue/history queries should support pagination when data volume exceeds the small demonstration dataset. | Seed a large dataset and inspect query/read behavior | Proposed; current queries load all matching documents |
| NFR-017 | Availability | The deployed SPA depends on Firebase Hosting/Auth/Firestore availability; no independent SLA or offline mode is implemented. | Provider monitoring and offline test | Partially implemented through managed hosting; no application-level offline guarantee |
| NFR-018 | Compatibility | The application shall target modern browsers supporting ES modules, History API, `sessionStorage`, and native `<dialog>`. | Execute a defined browser compatibility matrix | Partially implemented; no formal matrix is recorded |
| NFR-019 | Privacy | Only necessary profile/contact/request fields shall be stored; payment-card data shall not be collected. | Inspect forms and Firestore records | Implemented; a formal privacy/retention policy is not present |
| NFR-020 | Recoverability | Inventory seeding shall be deterministic, idempotent, explicitly guarded in production, and shall not delete bookings. | Inspect/run `scripts/seedCars.mjs` against a controlled project | Implemented |

## 7. Business rules and constraints

1. Only published cars are readable by public browser clients.
2. The browser cannot administer catalogue documents.
3. Booking requests are limited by the application to 1–30 calendar days.
4. Stored currency is EGP and the estimate equals daily rate multiplied by stored rental days.
5. New bookings begin with `requested` status.
6. The only customer status transition is `requested` to `cancelled`.
7. Cancellation retains the booking record.
8. Booking name/rate/currency are snapshots of the selected car at request time.
9. Final submission requires Firebase authentication.
10. A request is not a confirmed reservation, and no payment is collected.

## 8. Data and interface requirements

The detailed Firestore schema is specified in `DATABASE_DESIGN.md`. The application exposes no custom REST API. Its external interfaces are the Firebase JavaScript SDK, Firebase Authentication, Cloud Firestore, Google Fonts, and static hosting.

## 9. Explicit exclusions and missing capabilities

| Capability | Evidence-based status |
| --- | --- |
| Shopping cart | Not implemented; direct one-car request flow is used |
| Payment processing | Not implemented; no payment fields or gateway |
| Real-time availability/double-booking prevention | Not implemented |
| Reservation confirmation/approval | Not implemented; status cannot become `confirmed` through client rules |
| Administrator/operator portal | Not implemented |
| Customer profile editing | Not implemented in the UI/service layer |
| Vehicle handover, insurance, contracts, refunds | Not implemented |
| Email/SMS booking notifications | Not implemented |
| Analytics, maps, or third-party rental APIs | Not implemented |

## 10. Assumptions requiring project-team confirmation

1. Whether the university team should be named as a formal project owner in submitted documents.
2. Whether Firebase Hosting is the sole assessed deployment target or Vercel is also in scope.
3. Whether the example contact email must be replaced before evaluation.
4. Whether production password-reset email templates and authorized domains have been manually verified.
5. Whether a privacy/retention statement is required for coursework submission.
6. Which browsers and devices form the formal acceptance matrix.

## 11. Examiner-style documentation quality review

### Review checklist

| # | Examiner question | Assessment |
| --- | --- | --- |
| 1 | Are the requirements clear, complete, and testable? | Yes for the inspected scope. Each requirement uses a unique ID, observable outcome, status, and verification path. Production-only operations still require team confirmation. |
| 2 | Are stakeholders correctly identified? | Yes. Visitors and registered customers are actual actors; the student team and examiner are project stakeholders; Firebase/Vercel are providers; a rental operator is explicitly potential rather than implemented. |
| 3 | Are functional and non-functional requirements separated? | Yes. SRS Sections 5 and 6 separate behavior from quality constraints and verification criteria. |
| 4 | Do UML diagrams accurately represent the implementation? | Yes after source comparison and Mermaid syntax validation. They use page/service function names and explicitly state that the project is not React or class-based. |
| 5 | Are relationships and workflows consistent across diagrams? | Yes. Registration creates Auth plus profile data; booking uses one selected car, session draft, authenticated write, owner path, confirmation read, and one-way cancellation throughout. |
| 6 | Does the database documentation match Firestore? | Yes. The three actual paths, field types, snapshots, queries, indexes, rules, and lack of relational foreign keys are documented. |
| 7 | Is the architecture explained clearly? | Yes. Browser runtime, custom router, render/mount lifecycle, state locations, Firebase services, Hosting, and Node.js build-time role are separated. |
| 8 | Are there contradictions or unsupported assumptions? | No known contradiction remains. Unverified production behavior and organizational ownership are labelled as requiring confirmation rather than asserted. |
| 9 | Are important requirements missing? | No requirement from the inspected implementation is known to be absent. Production features such as availability, payment, administration, retention, and pagination are explicitly excluded or proposed. |
| 10 | Could a student use this documentation to explain the entire system? | Yes. `PROJECT_OVERVIEW.md` provides a short presentation path, while the SRS, diagrams, database design, traceability matrix, and test plan provide supporting depth. |

### Strengths

- Requirements are testable, uniquely identified, and tied to inspected behavior.
- Implemented, partial, proposed, and excluded capabilities are separated.
- The architecture is accurately described as vanilla JavaScript rather than React.
- Authentication, Firestore paths, security rules, and request status transitions are consistent across documents.
- The test plan and traceability matrix connect requirements to source functions and verification methods.

### Weaknesses and recommended improvements

1. **No formal product owner/operator is identified.** Confirm stakeholder names and decision authority.
2. **No measured performance targets exist.** Record repeatable page-load and query measurements before adding numeric NFRs.
3. **Accessibility is code-informed but not audited.** Run axe/Lighthouse and a keyboard/screen-reader checklist.
4. **Browser compatibility is unspecified.** Define and execute a browser/device matrix.
5. **Rules do not independently derive rental duration from the two dates.** Consider trusted server logic or stronger validation before production use.
6. **No availability transaction exists.** A real rental product would require inventory calendars and atomic conflict prevention.
7. **No administrator workflow exists.** Keep it explicitly out of scope or specify it as a future subsystem.
8. **No data-retention/privacy policy exists.** Define retention, deletion, and data-subject procedures if real users are introduced.
9. **The current catalogue and history queries are unpaginated.** Add cursors if data volume becomes material.
10. **Deployment verification is limited.** The homepage response was confirmed, but production Auth, Firestore writes, reset email, and cross-user behavior require authorized manual acceptance testing.

