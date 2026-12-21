# Rentora Test Plan

## 1. Purpose

This plan verifies the implemented booking-request SPA, Firebase integration, Firestore authorization, responsive behavior, and major failure paths. Test cases below are specifications for execution: their **Actual result** cells are intentionally blank and their status is **Not Tested**.

## 2. Test levels and tools

| Level | Scope | Suggested tooling |
| --- | --- | --- |
| Static analysis | JavaScript quality and obvious defects | ESLint via `npm run lint` |
| Unit | Date arithmetic, validation, layout event binding | Vitest + jsdom via `npm test` |
| Security rules | Firestore authorization and data constraints | Firebase Rules Unit Testing + Firestore emulator |
| Integration | Real Firebase client Auth/Firestore workflow | Auth and Firestore emulators + Vitest |
| System/manual | Routing, content, responsive UI, accessibility, deployed configuration | Modern browsers, DevTools, keyboard, screen reader, axe/Lighthouse |
| Build/deployment | Production bundle and SPA rewrite | Vite build/preview, Firebase Hosting deployment |

## 3. Test environment

- Node.js 22 or newer.
- Java 21 for Firebase emulators.
- Dependencies installed from `package-lock.json`.
- `.env.test` or local emulator configuration targeting `rentora-demo`.
- Auth emulator at `127.0.0.1:9099` and Firestore emulator at `127.0.0.1:8080`.
- Catalogue seeded with `npm run seed:emulator` for manual system tests.
- At least two test users for cross-user authorization checks.
- Representative modern browsers and widths from 320 px through desktop.

Production testing must not use emulator endpoints and must use dedicated non-sensitive test accounts.

## 4. Entry and exit criteria

### Entry criteria

- Dependencies install successfully.
- Firebase project or local emulators are available.
- Rules/index configuration matches the repository.
- Test inventory exists.

### Exit criteria

- All High-priority functional cases have an executed result.
- No unresolved cross-user access, price manipulation, or status-transition defect remains.
- Production build completes and direct-route refresh works.
- Known limitations are accepted or scheduled.

## 5. Functional test cases

| Test ID | Requirement | Preconditions | Test steps | Expected result | Actual result | Status |
| --- | --- | --- | --- | --- | --- | --- |
| TC-001 | FR-001, FR-002 | Emulators/project available; email unused | Open Register; enter valid name, Egyptian phone, email, and password; submit | Auth user and matching `users/{uid}` profile are created; user is redirected |  | Not Tested |
| TC-002 | FR-001 | Register page open | Submit invalid name, email, phone, then weak passwords | Inline errors prevent registration until all values pass validation |  | Not Tested |
| TC-003 | FR-003 | Registered account exists | Open Login; enter valid credentials; submit | Firebase signs user in and safe target/Account opens |  | Not Tested |
| TC-004 | FR-003 | Registered account exists | Submit incorrect password | Friendly error appears; submit action is re-enabled; no session is created |  | Not Tested |
| TC-005 | FR-004 | User is logged in | Refresh `/account` and reopen site in same browser profile | Auth state is restored before protected page rendering |  | Not Tested |
| TC-006 | FR-005, FR-007 | User logged in on Account | Click Log out; then navigate to `/account/bookings` | User returns Home; protected route redirects to Login |  | Not Tested |
| TC-007 | FR-006 | Valid account email; reset enabled | Enter email on Login; click Forgot password | Success notice appears and emulator/production reset action is created |  | Not Tested |
| TC-008 | FR-007 | User signed out | Open `/account?redirect=...`; attempt a protocol-relative redirect input | Login opens; only a safe same-origin path is accepted |  | Not Tested |
| TC-009 | FR-008 | User authenticated with profile | Open `/account` | Own name, email, phone, and UID are displayed |  | Not Tested |
| TC-010 | FR-010 | Published and hidden cars exist | Open `/cars` | Only published cars appear in `sortOrder` sequence |  | Not Tested |
| TC-011 | FR-011 | At least three featured cars exist | Open Home | Up to three published featured cars replace skeletons |  | Not Tested |
| TC-012 | FR-012 | Catalogue loaded | Search by partial brand, model, mixed case, and no-match text | Matching result count/cards update live; no-match state appears |  | Not Tested |
| TC-013 | FR-013, FR-014 | Catalogue loaded | Select category, then maximum price | Every displayed car satisfies both filters |  | Not Tested |
| TC-014 | FR-015 | Catalogue loaded | Choose price ascending, price descending, then name | Cards appear in the selected order without additional catalogue request |  | Not Tested |
| TC-015 | FR-016 | Filters produce zero results | Click empty-state reset and header Reset all | Controls return to defaults and full catalogue returns |  | Not Tested |
| TC-016 | FR-017, FR-018 | Valid published car exists | Open its card/details URL | Correct image, description, specs, features, location, and rate display |  | Not Tested |
| TC-017 | FR-017, FR-031 | Missing and unpublished car IDs available | Open each details URL; separately disconnect Firestore | Not-found state appears for missing/unpublished; unavailable state for query failure |  | Not Tested |
| TC-018 | FR-019, FR-020 | Car exists; optional logged-in profile/search dates | Start request from card/details | Correct car loads; available profile and search/draft values prefill |  | Not Tested |
| TC-019 | FR-021 | Booking form open | Try past pickup, same-day return, return before pickup, and 31-day duration | Each invalid range is rejected with clear date messages |  | Not Tested |
| TC-020 | FR-021 | Booking form open | Try invalid name, email, and phone | Field messages appear and Checkout is not opened |  | Not Tested |
| TC-021 | FR-022 | Booking form open | Change dates across month boundary and compare rate × UTC day count | Days and estimated total update correctly |  | Not Tested |
| TC-022 | FR-023, FR-024 | Valid booking values entered | Submit form; refresh Checkout in same tab | Draft survives and all review fields appear; no payment controls exist |  | Not Tested |
| TC-023 | FR-025 | Guest has valid draft at Checkout | Click final action; log in successfully | Login opens with `/checkout` redirect; draft remains; Checkout returns |  | Not Tested |
| TC-024 | FR-026, FR-027 | Authenticated user; valid draft; car published | Send booking request | Owner booking is saved with snapshots/timestamps and confirmation reads the same ID |  | Not Tested |
| TC-025 | FR-026, NFR-003 | Authenticated user | Attempt crafted writes with changed rate/total, unsupported status, missing/extra fields | Firestore rules reject every manipulated write |  | Not Tested |
| TC-026 | FR-027 | User A and saved booking exist | User A opens confirmation ID; User B attempts the same path/read | User A sees booking; User B cannot read it |  | Not Tested |
| TC-027 | FR-028 | User has multiple dated bookings | Open `/account/bookings` | Only own bookings appear, newest first, with correct snapshots/status |  | Not Tested |
| TC-028 | FR-029 | Own booking status is `requested` | Click Cancel; first keep it; repeat and confirm | First attempt makes no write; confirmed attempt changes status only and retains record |  | Not Tested |
| TC-029 | FR-029, NFR-004 | Cancelled booking exists | Attempt second cancellation, reverse to requested, edit total, or delete | Every illegal transition/write is denied |  | Not Tested |
| TC-030 | FR-030 | Application deployed with rewrite | Navigate internally; use Back/Forward; refresh details/account path; open unknown route | Navigation/history/refresh work and unknown route renders 404 |  | Not Tested |
| TC-031 | FR-031 | Empty catalogue/history and simulated failures available | Exercise pending, empty, permission, and network states | Controlled skeleton/empty/error/retry guidance appears; no blank screen |  | Not Tested |
| TC-032 | FR-032 | Public site available | Open Home, About, Contact, and footer | Educational/request-only scope and example contact status are clear |  | Not Tested |

## 6. Non-functional and security test cases

| Test ID | Requirement | Preconditions | Test steps | Expected result | Actual result | Status |
| --- | --- | --- | --- | --- | --- | --- |
| TC-NF-001 | NFR-001 | Two Auth users and User A records | As User B, read/update User A profile and bookings | All operations are denied |  | Not Tested |
| TC-NF-002 | NFR-002 | Authenticated client | Create car, change published car price, delete car | All browser-client writes are denied |  | Not Tested |
| TC-NF-003 | NFR-005, NFR-019 | Registered account and booking | Inspect Firestore profile/booking and forms | No password or payment-card data is stored/collected |  | Not Tested |
| TC-NF-004 | NFR-007 | Authenticated rules-test context | Submit future/past or inconsistent date/day combinations that satisfy current simple fields | Document current rule limitation; future strengthened rule should deny |  | Not Tested |
| TC-NF-005 | NFR-009 | Site available | Complete core flows using keyboard only; inspect focus order, labels, live messages, dialog; run axe | No blocking keyboard/accessibility issue; defects recorded |  | Not Tested |
| TC-NF-006 | NFR-009 | Reduced-motion OS/browser setting enabled | Navigate and interact | Non-essential animation duration is effectively reduced |  | Not Tested |
| TC-NF-007 | NFR-010 | Responsive browser tools | Test 320, 600, 820, 900, 1050, and desktop widths | No horizontal content loss; navigation/filters/forms reflow and remain operable |  | Not Tested |
| TC-NF-008 | NFR-011 | Dev environment | Stop Firestore during page load and submit; request invalid image | Controlled notices/fallback image appear without uncaught blank UI |  | Not Tested |
| TC-NF-009 | NFR-012, NFR-015 | Dependencies installed | Run lint and production build | Commands complete or defects are recorded with output |  | Not Tested |
| TC-NF-010 | NFR-013 | Java/emulators available | Run unit, rules, and integration scripts | Results are captured; failures block release until assessed |  | Not Tested |
| TC-NF-011 | NFR-014 | Catalogue loaded with network panel open | Type and change all client filters | No Firestore request occurs per filter interaction |  | Not Tested |
| TC-NF-012 | NFR-016 | Large synthetic test dataset | Load catalogue/history and measure reads, latency, memory, rendering | Scalability limitation is measured; pagination requirement refined |  | Not Tested |
| TC-NF-013 | NFR-018 | Defined browser matrix | Execute principal flow on each target browser/device | Supported matrix passes or exceptions are documented |  | Not Tested |
| TC-NF-014 | NFR-020 | Isolated emulator with cars and bookings | Run seed twice; compare records before/after | Same deterministic cars are upserted and bookings remain unchanged |  | Not Tested |

## 7. Existing automated suites

| Command | Intended coverage |
| --- | --- |
| `npm test` | Unit tests for dates, validation, and mobile layout binding |
| `npm run test:rules` | Firestore security-rule suite in temporary emulator |
| `npm run test:integration` | Auth/profile/booking/history/cancellation flow using emulators |
| `npm run lint` | ESLint static checks |
| `npm run build` | Vite production compilation |

This plan does not pre-populate execution results. Record command version, date, environment, output, and defect IDs when tests are run.

## 8. Defect severity guidance

| Severity | Definition | Examples |
| --- | --- | --- |
| Critical | Privacy/security breach or destructive corruption | Cross-user booking access, rules allow car price write |
| High | Core workflow cannot complete or stored total/status is wrong | Registration or booking creation consistently fails |
| Medium | Important feature has workaround or responsive/accessibility block | Filter failure, keyboard-inoperable dialog |
| Low | Cosmetic/content issue without workflow loss | Minor alignment or wording problem |

## 9. Test evidence to retain

- Command output and dependency versions.
- Screenshots for responsive/accessibility/manual cases.
- Emulator rule-test output and relevant denied-operation logs.
- Booking IDs and sanitized Firestore document screenshots.
- Browser/network evidence that production does not target localhost.
- Defect list with severity, reproduction steps, owner, and resolution status.

