# Rentora Stakeholder Analysis

## 1. Classification

Rentora is an educational prototype, so stakeholders are separated into actual system actors, project stakeholders, potential future actors, and external technical providers. There is no administrator or rental-operator role in the application code.

## 2. Actual system actors

| Stakeholder | Role | Goals and expectations | Main interactions | Interests and concerns | Influence |
| --- | --- | --- | --- | --- | --- |
| Visitor / prospective renter | Unauthenticated public user | Understand the prototype, browse suitable cars, compare estimates, and begin a request | Home search, catalogue filters, car details, booking draft, registration/login | Clear information, responsive UI, no misleading confirmation/payment claims | High influence on usability and public catalogue requirements |
| Registered customer | Authenticated application user | Save a request, retain a private history, and cancel a pending request | Login/logout, profile view, Checkout submission, confirmation, booking dashboard, cancellation | Account security, correct totals, ownership privacy, persistence, understandable status | Highest influence on authentication, booking, privacy, and reliability requirements |

## 3. Project and governance stakeholders

| Stakeholder | Role | Goals and expectations | Main interactions | Interests and concerns | Influence |
| --- | --- | --- | --- | --- | --- |
| Student development/maintenance team | Builds, configures, tests, seeds, deploys, and explains the system | Correct coursework implementation, maintainable source, reproducible setup, demonstrable security | Source modules, Firebase Console/CLI, emulators, tests, seed script, deployment | Technical correctness, secrets management, testability, evaluation readiness | High technical influence |
| University TA / examiner | Evaluates the project rather than operating the application | Evidence that implementation, requirements, architecture, security, and limitations are understood | Deployed demo, source review, documentation, test evidence | Accuracy, traceability, absence of unsupported claims, student understanding | High influence on documentation and acceptance evidence |
| Course/project owner | Defines academic scope and accepts the deliverable; the named individual is not available in the repository | Scope compliance and a complete assessable submission | Requirements review, demonstration, acceptance decision | Schedule, learning outcomes, deliverable quality | High governance influence; identity requires confirmation |

## 4. Potential future actor—not currently implemented

| Stakeholder | Potential role | Likely goals | Current evidence and limitation | Influence if introduced |
| --- | --- | --- | --- | --- |
| Rental operator / catalogue administrator | Maintain fleet, review requests, confirm/reject availability | Manage cars, prices, availability, and request decisions | No role claim, admin UI, admin Auth claims, or client car-write permission exists. Inventory is seeded through a trusted Admin SDK script. | Would introduce major workflow, authorization, audit, and data-model requirements |

This stakeholder must not be shown as a current system actor in use-case diagrams. It is a future possibility only.

## 5. External technical service providers

| Provider | Service supplied | Rentora interaction | Main concerns | Actor classification |
| --- | --- | --- | --- | --- |
| Google Firebase Authentication | Email/password identity, session persistence, password reset | Browser Firebase SDK calls Auth endpoints | Availability, authorized domains, email configuration, account security | External system, not a human user |
| Google Cloud Firestore | Document storage, queries, timestamps, rules enforcement | Browser SDK reads/writes permitted documents; Admin SDK seeds cars | Rules correctness, indexes, availability, read/write usage, data location | External system |
| Firebase Hosting | Verified static deployment and SPA rewrite | Serves `dist/` and routes direct paths to `index.html` | Deployment correctness and service availability | External system |
| Vercel | Alternative static hosting configuration present in `vercel.json` | Can serve the same SPA with a catch-all rewrite | Whether it is an assessed/active target requires confirmation | External system / optional deployment target |
| Google Fonts | Instrument Serif and Manrope font delivery | Browser requests font styles/assets from Google | Network dependency and fallback typography | External content provider |

## 6. Stakeholder-to-requirement influence

| Stakeholder | Most influenced requirements |
| --- | --- |
| Visitor | FR-010–FR-024, FR-030–FR-032; usability/responsiveness/accessibility NFRs |
| Registered customer | FR-001–FR-009, FR-019–FR-029; security, privacy, integrity, reliability NFRs |
| Development team | Maintainability, testing, seeding, deployment, observability, environment configuration |
| TA/examiner | Traceability, accurate scope, repeatable testing, diagrams, presentation clarity |
| Course/project owner | Overall scope, priorities, acceptance criteria, submission quality |
| Firebase providers | Availability, security configuration, quotas, service compatibility |
| Potential operator | No current requirements; would motivate a separately approved future feature set |

## 7. Open stakeholder questions

1. Who is the formally accountable project owner for the submitted version?
2. Is any real rental business associated with the project? The inspected code says it is fictional.
3. Is Firebase Hosting the required submission URL, or is Vercel also expected?
4. Who is authorized to run production catalogue seeding?
5. Who owns user-data retention and deletion decisions if the prototype accepts real accounts?

