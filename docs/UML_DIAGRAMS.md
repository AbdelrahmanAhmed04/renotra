# Rentora UML and Architecture Diagrams

## 1. Modelling note

Rentora is a vanilla JavaScript SPA. Labels such as `CarsPage` and `BookingPage` below refer to modules in `src/pages/`, not React components or object-oriented classes. The class diagram is a conceptual domain model derived from Firestore documents; the production source uses functions and plain objects.

## 2. Use-case diagram

```mermaid
flowchart LR
    Visitor[Visitor]
    Customer[Registered customer]

    subgraph Rentora[Rentora system boundary]
        UC1((View informational pages))
        UC2((Browse published cars))
        UC3((Search, filter and sort))
        UC4((View car details))
        UC5((Prepare booking draft))
        UC6((Register))
        UC7((Log in or reset password))
        UC8((Review booking request))
        UC9((Submit booking request))
        UC10((View profile))
        UC11((View booking history))
        UC12((Cancel requested booking))
        UC13((Log out))
    end

    Visitor --> UC1
    Visitor --> UC2
    Visitor --> UC3
    Visitor --> UC4
    Visitor --> UC5
    Visitor --> UC6
    Visitor --> UC7
    Visitor --> UC8

    Customer --> UC1
    Customer --> UC2
    Customer --> UC3
    Customer --> UC4
    Customer --> UC5
    Customer --> UC8
    Customer --> UC9
    Customer --> UC10
    Customer --> UC11
    Customer --> UC12
    Customer --> UC13

    UC9 -. requires authentication .-> UC7
    UC12 -. applies only to requested status .-> UC11
```

No administrator actor is shown because no administrator role, interface, or client permission exists.

## 3. Activity diagrams

### 3.1 Registration and login

```mermaid
flowchart TD
    A([Open Login or Register]) --> B{Chosen action}
    B -->|Register| C[Enter name, email, phone and password]
    C --> D[Validate fields in mountRegister]
    D --> E{Valid?}
    E -->|No| F[Show inline errors]
    F --> C
    E -->|Yes| G[registerUser]
    G --> H[Firebase Auth creates account]
    H --> I[Update Auth display name]
    I --> J[Create users/uid profile]
    J --> K{Operation succeeded?}
    K -->|No| L[Show friendly authentication error]
    K -->|Yes| M[Navigate to safe redirect or Account]

    B -->|Login| N[Enter email and password]
    N --> O[Validate required fields]
    O --> P{Valid?}
    P -->|No| Q[Show inline errors]
    Q --> N
    P -->|Yes| R[loginUser]
    R --> S{Firebase accepts credentials?}
    S -->|No| L
    S -->|Yes| M
```

### 3.2 Searching and browsing cars

```mermaid
flowchart TD
    A([Open Cars route]) --> B[renderCars shows controls and skeletons]
    B --> C[mountCars calls getPublishedCars]
    C --> D{Firestore query succeeds?}
    D -->|No| E[Show catalogue error and retry]
    D -->|Yes| F[Store results in module variable catalogue]
    F --> G[applyFilters]
    G --> H[Read search, category, price and sort controls]
    H --> I[Filter and sort in browser memory]
    I --> J{Any matches?}
    J -->|No| K[Show empty state and reset action]
    J -->|Yes| L[Map results through carCard]
    L --> M[Replace catalogue result HTML and count]
    K --> N{User resets?}
    N -->|Yes| G
    M --> O{Controls changed?}
    O -->|Yes| G
```

### 3.3 Selecting a car and viewing details

```mermaid
flowchart TD
    A([Click vehicle card]) --> B[Router navigates to /cars/carId]
    B --> C[Router extracts params.id]
    C --> D[renderCarDetails shows skeleton]
    D --> E[mountCarDetails calls getPublishedCar]
    E --> F{Document exists and published?}
    F -->|No| G[Show vehicle-not-found state]
    F -->|Query error| H[Show details-unavailable state]
    F -->|Yes| I[Render image, description, specs, features and price]
    I --> J{User starts request?}
    J -->|Yes| K[Navigate to /booking?car=carId]
    J -->|No| L([Continue browsing])
```

### 3.4 Creating a booking request

```mermaid
flowchart TD
    A([Open /booking with car ID]) --> B[Load published car]
    B --> C{Car available to catalogue?}
    C -->|No| D[Prompt user to choose a car]
    C -->|Yes| E[Load optional profile and session draft]
    E --> F[Display booking form and live summary]
    F --> G[User changes dates]
    G --> H[Calculate UTC rental days and estimate]
    H --> I[User submits form]
    I --> J[Validate contact and dates]
    J --> K{Valid?}
    K -->|No| L[Show field errors]
    L --> F
    K -->|Yes| M[Save draft to sessionStorage]
    M --> N[Navigate to Checkout]
    N --> O[Reload published car and show review]
    O --> P{User authenticated?}
    P -->|No| Q[Redirect to Login with /checkout return path]
    Q --> R{Login succeeds?}
    R -->|No| S[Show authentication error]
    R -->|Yes| O
    P -->|Yes| T[createBooking revalidates dates and re-fetches car]
    T --> U[Calculate snapshot and estimated total]
    U --> V[Firestore rules evaluate write]
    V --> W{Write accepted?}
    W -->|No| X[Show checkout error and re-enable action]
    W -->|Yes| Y[Remove draft and navigate to confirmation ID]
    Y --> Z[Read saved booking and display confirmation]
```

### 3.5 Cancelling a booking

```mermaid
flowchart TD
    A([Open account booking history]) --> B[Protect route and load own bookings]
    B --> C{History query succeeds?}
    C -->|No| D[Show load error]
    C -->|Yes| E[Display booking items]
    E --> F{Booking status is requested?}
    F -->|No| G[Display cancelled status without action]
    F -->|Yes| H[Display Cancel request action]
    H --> I[Open confirmation dialog]
    I --> J{Customer confirms?}
    J -->|No| K[Close dialog with no write]
    J -->|Yes| L[cancelBooking updates status and updatedAt]
    L --> M{Firestore rules accept transition?}
    M -->|No| N[Show cancellation error]
    M -->|Yes| O[Reload history and show success]
```

## 4. Sequence diagrams

### 4.1 Authentication

```mermaid
sequenceDiagram
    actor User
    participant AuthPage as src/pages/auth.js
    participant AuthService as src/services/auth.js
    participant FirebaseAuth as Firebase Authentication
    participant Firestore as Cloud Firestore
    participant Router as Router in src/main.js

    alt Registration
        User->>AuthPage: Submit registration form
        AuthPage->>AuthPage: validateEmail, validatePhone, passwordMessage
        AuthPage->>AuthService: registerUser(values)
        AuthService->>FirebaseAuth: createUserWithEmailAndPassword
        FirebaseAuth-->>AuthService: credential.user
        AuthService->>FirebaseAuth: updateProfile(displayName)
        AuthService->>Firestore: setDoc(users/uid, profile)
        Firestore-->>AuthService: Write result
        AuthService-->>AuthPage: Firebase user
        AuthPage->>Router: navigate(safeRedirect)
    else Login
        User->>AuthPage: Submit email and password
        AuthPage->>AuthService: loginUser(email, password)
        AuthService->>FirebaseAuth: signInWithEmailAndPassword
        FirebaseAuth-->>AuthService: authenticated user or error
        AuthService-->>AuthPage: user or rejected promise
        alt Success
            AuthPage->>Router: navigate(safeRedirect)
        else Failure
            AuthPage->>AuthPage: friendlyAuthError and notice
        end
    end
```

### 4.2 Car retrieval and client-side search

```mermaid
sequenceDiagram
    actor User
    participant CarsPage as src/pages/cars.js
    participant CarsService as src/services/cars.js
    participant Firestore as Cloud Firestore
    participant Card as carCard()

    User->>CarsPage: Open /cars
    CarsPage->>CarsService: getPublishedCars()
    CarsService->>Firestore: Query cars where published=true orderBy sortOrder
    Firestore-->>CarsService: QuerySnapshot
    CarsService-->>CarsPage: Array of car objects
    CarsPage->>CarsPage: Store catalogue, then call applyFilters()
    CarsPage->>Card: carCard(car) for each match
    Card-->>CarsPage: Escaped HTML string
    CarsPage-->>User: Render cards and result count
    User->>CarsPage: Type or change filter/sort
    CarsPage->>CarsPage: Filter in memory without a new Firestore query
    CarsPage-->>User: Replace result HTML
```

### 4.3 Booking creation

```mermaid
sequenceDiagram
    actor Customer
    participant BookingPage as src/pages/booking.js
    participant Session as sessionStorage
    participant BookingService as createBooking()
    participant Firestore as Cloud Firestore
    participant Rules as firestore.rules
    participant Router as Router

    Customer->>BookingPage: Submit valid booking form
    BookingPage->>BookingPage: validateRentalDates and contact validation
    BookingPage->>Session: Save rentoraBookingDraft
    BookingPage->>Router: navigate(/checkout)
    Customer->>BookingPage: Confirm submission
    BookingPage->>BookingService: createBooking(user, draft)
    BookingService->>Firestore: getDoc(cars/carId)
    Firestore-->>BookingService: Current published car
    BookingService->>BookingService: rentalDays and price × days
    BookingService->>Firestore: addDoc(users/uid/bookings, record)
    Firestore->>Rules: Evaluate owner, fields, car snapshot and totals
    alt Accepted
        Rules-->>Firestore: Allow
        Firestore-->>BookingService: DocumentReference
        BookingService-->>BookingPage: Booking ID and record
        BookingPage->>Session: Remove draft
        BookingPage->>Router: navigate(/confirmation?id=...)
    else Rejected or network error
        Rules-->>Firestore: Deny or operation fails
        Firestore-->>BookingService: Rejected promise
        BookingService-->>BookingPage: Error
        BookingPage-->>Customer: Display error notice
    end
```

### 4.4 Booking retrieval

```mermaid
sequenceDiagram
    actor Customer
    participant AccountPage as src/pages/account.js
    participant AuthService as getUserProfile()
    participant BookingService as getUserBookings()
    participant Firestore as Cloud Firestore
    participant Rules as firestore.rules

    Customer->>AccountPage: Open /account/bookings
    AccountPage->>AccountPage: protectAndProfile(context)
    AccountPage->>AuthService: getUserProfile(user.uid)
    AuthService->>Firestore: getDoc(users/uid)
    Firestore->>Rules: Check path UID equals Auth UID
    Firestore-->>AuthService: Profile or denial
    AccountPage->>BookingService: getUserBookings(user.uid)
    BookingService->>Firestore: Query users/uid/bookings by userId, createdAt desc
    Firestore->>Rules: Check path UID equals Auth UID
    Firestore-->>BookingService: Own booking documents
    BookingService-->>AccountPage: Booking array
    AccountPage-->>Customer: Render bookingItem() list or empty/error state
```

### 4.5 Booking cancellation

```mermaid
sequenceDiagram
    actor Customer
    participant AccountPage as src/pages/account.js
    participant Dialog as Native confirmation dialog
    participant BookingService as cancelBooking()
    participant Firestore as Cloud Firestore
    participant Rules as firestore.rules

    Customer->>AccountPage: Click Cancel request
    AccountPage->>Dialog: showModal()
    Customer->>Dialog: Confirm cancellation
    Dialog->>BookingService: cancelBooking(uid, bookingId)
    BookingService->>Firestore: updateDoc(status=cancelled, updatedAt=serverTimestamp)
    Firestore->>Rules: Validate owner and requested-to-cancelled-only change
    alt Allowed
        Rules-->>Firestore: Allow
        Firestore-->>BookingService: Update complete
        BookingService-->>AccountPage: Resolve
        AccountPage->>AccountPage: mountBookings(context)
        AccountPage-->>Customer: Updated history and success notice
    else Denied or failed
        Firestore-->>BookingService: Error
        BookingService-->>AccountPage: Reject
        AccountPage-->>Customer: Error notice
    end
```

## 5. Conceptual class/domain diagram

```mermaid
classDiagram
    class FirebaseAuthUser {
        String uid
        String email
        String displayName
        AuthenticationCredentials managedByFirebase
    }

    class UserProfile {
        String documentId_uid
        String displayName
        String email
        String phone
        Timestamp createdAt
        Timestamp updatedAt
    }

    class Car {
        String documentId
        String brand
        String model
        String name
        Number year
        String category
        String transmission
        Number seats
        String fuelType
        Number luggage
        Number pricePerDay
        String currency
        Boolean featured
        Boolean published
        Number sortOrder
        String description
        String locationLabel
        Array features
        Array images
    }

    class Booking {
        String documentId
        String userId
        String carId
        String carNameSnapshot
        Number dailyRateSnapshot
        String currency
        String pickupDate
        String returnDate
        Number rentalDays
        Number estimatedTotal
        String customerName
        String customerEmail
        String customerPhone
        String pickupLocation
        String status
        Timestamp createdAt
        Timestamp updatedAt
    }

    FirebaseAuthUser "1" --> "0..1" UserProfile : uid identifies
    UserProfile "1" *-- "0..*" Booking : owns as subcollection
    Car "1" <-- "0..*" Booking : referenced and snapshotted
```

`Booking.carId` is a string reference, not a Firestore `DocumentReference`, and Firestore does not enforce a relational foreign key. Rules verify the referenced car during creation.

## 6. Component diagram

```mermaid
flowchart TB
    User[Browser user]

    subgraph Browser[Rentora browser SPA]
        Index[index.html]
        Router[src/main.js custom Router]
        Layout[src/components/layout.js]
        Cards[src/components/carCard.js]
        Pages[src/pages modules]
        Services[src/services modules]
        Utils[src/utils modules]
        Session[sessionStorage]
        Styles[src/styles CSS]

        Index --> Router
        Router --> Pages
        Pages --> Layout
        Pages --> Cards
        Pages --> Services
        Pages --> Utils
        Pages <--> Session
        Styles --> Pages
        Styles --> Layout
        Styles --> Cards
    end

    Auth[Firebase Authentication]
    DB[(Cloud Firestore)]
    Rules[Firestore security rules]
    Hosting[Firebase Hosting]

    User --> Hosting
    Hosting --> Index
    Services <--> Auth
    Services <--> DB
    Rules --> DB
```

There are no Context providers or third-party state-management components. State is held in the URL, DOM controls, a page-module variable, Firebase Auth, `sessionStorage`, and Firestore.

## 7. Deployment architecture

```mermaid
flowchart LR
    Developer[Developer workstation]
    Node[Node.js 22 plus Vite and Firebase CLI]
    Build[Static dist output]
    Hosting[Firebase Hosting]
    Browser[User browser]
    Auth[Firebase Authentication]
    DB[(Cloud Firestore)]
    Emulator[Local Auth and Firestore emulators]

    Developer --> Node
    Node --> Build
    Build --> Hosting
    Hosting --> Browser
    Browser <--> Auth
    Browser <--> DB
    Node <--> Emulator
```

Node.js is a development/build runtime. The production application is browser JavaScript and does not run an Express/Node application server.

