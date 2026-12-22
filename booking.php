<?php
/**
 * Booking Request page (Step 1 of 2): validates driver info & rental dates with regex,
 * stores the draft in PHP session, and redirects to checkout.php.
 */

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/cars-repo.php';
require_once __DIR__ . '/includes/layout.php';

startAppSession();
$pdo = getDbConnection();
$user = getCurrentUser($pdo);
$csrfToken = getCsrfToken();

$savedDraft = $_SESSION['booking_draft'] ?? [];
$searchDates = $_SESSION['search_dates'] ?? [];

$carSlug = trim((string) ($_POST['car_slug'] ?? $_GET['car'] ?? ($savedDraft['car_slug'] ?? '')));
$car = getPublishedCarBySlug($pdo, $carSlug);

if ($car === null) {
    renderPageStart('Choose a Car | Rentora', $user, 'cars');
?>
    <div class="container state-panel state-panel-lg">
      <h1>Choose a car first</h1>
      <p class="lead lead-centered">A published vehicle is needed before a booking request can begin.</p>
      <div class="inline-actions">
        <a class="btn" href="cars.php">Browse cars</a>
      </div>
    </div>
<?php
    renderPageEnd(false);
    exit;
}

$locations = getPickupLocations($pdo);
$today = todayIsoDate();
$draftForCar = (isset($savedDraft['car_slug']) && $savedDraft['car_slug'] === $car['slug']) ? $savedDraft : [];

$values = [
    'customer_name' => (string) ($draftForCar['customer_name'] ?? ($user['display_name'] ?? '')),
    'customer_email' => (string) ($draftForCar['customer_email'] ?? ($user['email'] ?? '')),
    'customer_phone' => (string) ($draftForCar['customer_phone'] ?? ($user['phone'] ?? '')),
    'pickup_location_id' => (int) ($draftForCar['pickup_location_id'] ?? ($locations[0]['id'] ?? 0)),
    'pickup_date' => (string) ($_GET['pickup'] ?? $draftForCar['pickup_date'] ?? $searchDates['pickup_date'] ?? addDaysToIsoDate($today, 1)),
    'return_date' => (string) ($_GET['return'] ?? $draftForCar['return_date'] ?? $searchDates['return_date'] ?? ''),
];

if ($values['return_date'] === '') {
    $values['return_date'] = validateIsoDate($values['pickup_date'])
        ? addDaysToIsoDate($values['pickup_date'], 3)
        : addDaysToIsoDate($today, 4);
}

$errors = [
    'customer_name' => '',
    'customer_email' => '',
    'customer_phone' => '',
    'pickup_location_id' => '',
    'pickup_date' => '',
    'return_date' => '',
];
$generalError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $generalError = 'Your form session expired. Please submit again.';
    } else {
        $values['customer_name'] = trim((string) ($_POST['customer_name'] ?? ''));
        $values['customer_email'] = trim((string) ($_POST['customer_email'] ?? ''));
        $values['customer_phone'] = trim((string) ($_POST['customer_phone'] ?? ''));
        $values['pickup_location_id'] = (int) ($_POST['pickup_location_id'] ?? 0);
        $values['pickup_date'] = trim((string) ($_POST['pickup_date'] ?? ''));
        $values['return_date'] = trim((string) ($_POST['return_date'] ?? ''));

        $errors['customer_name'] = validateFullName($values['customer_name']);
        $errors['customer_email'] = validateEmail($values['customer_email']);
        $errors['customer_phone'] = validateEgyptianPhone($values['customer_phone']);

        $location = getPickupLocationById($pdo, $values['pickup_location_id']);
        if ($location === null) {
            $errors['pickup_location_id'] = 'Choose a valid Egyptian pickup location.';
        }

        $dateError = validateRentalDates($values['pickup_date'], $values['return_date']);
        if ($dateError !== '') {
            $errors['pickup_date'] = $dateError;
            $errors['return_date'] = $dateError;
        }

        if (implode('', $errors) === '') {
            $_SESSION['booking_draft'] = [
                'car_slug' => (string) $car['slug'],
                'customer_name' => $values['customer_name'],
                'customer_email' => strtolower($values['customer_email']),
                'customer_phone' => $values['customer_phone'],
                'pickup_location_id' => (int) $location['id'],
                'pickup_date' => $values['pickup_date'],
                'return_date' => $values['return_date'],
            ];
            header('Location: checkout.php');
            exit;
        }
    }
}

$days = calculateRentalDays($values['pickup_date'], $values['return_date']);
$validDays = ($days >= 1 && $days <= MAX_RENTAL_DAYS) ? $days : 0;
$estimatedTotal = $validDays * (int) $car['price_per_day'];
$image = !empty($car['image_path']) ? (string) $car['image_path'] : 'assets/cars/placeholder.svg';

renderPageStart('Booking Request | Rentora', $user, 'cars');
?>
    <div class="page-hero">
      <div class="container">
        <div class="breadcrumbs">
          <a href="cars.php">Cars</a>
          <span>/</span>
          <span>Booking request</span>
        </div>
        <span class="eyebrow">Step 1 of 2</span>
        <h1>Plan your request.</h1>
        <p class="lead">Tell us when and where. You&#8217;ll review everything before it is saved.</p>
      </div>
    </div>

    <div class="container booking-layout">
      <!-- Booking Form -->
      <div class="form-card surface">
        <h2 class="section-title-md">Driver &amp; journey</h2>
        <div id="booking-message">
<?php if ($generalError !== ''): ?>
          <p class="notice notice-error"><?php echo escapeHtml($generalError); ?></p>
<?php endif; ?>
        </div>

        <form id="booking-form" action="booking.php?car=<?php echo escapeHtml(rawurlencode((string) $car['slug'])); ?>" method="post">
          <div class="is-hidden">
            <input type="hidden" name="csrf_token" value="<?php echo escapeHtml($csrfToken); ?>" />
            <input type="hidden" name="car_slug" value="<?php echo escapeHtml((string) $car['slug']); ?>" />
            <input id="daily-rate-value" type="hidden" value="<?php echo (int) $car['price_per_day']; ?>" />
            <input id="currency-value" type="hidden" value="<?php echo escapeHtml((string) $car['currency']); ?>" />
          </div>

          <div class="form-grid">
            <div class="field">
              <label for="customerName">Full name</label>
              <input id="customerName" name="customer_name" type="text" maxlength="80" class="<?php echo $errors['customer_name'] !== '' ? 'is-invalid' : ''; ?>" value="<?php echo escapeHtml($values['customer_name']); ?>" />
              <span class="field-error" id="customerName-error"><?php echo escapeHtml($errors['customer_name']); ?></span>
            </div>

            <div class="field">
              <label for="customerEmail">Contact email</label>
              <input id="customerEmail" name="customer_email" type="text" maxlength="254" class="<?php echo $errors['customer_email'] !== '' ? 'is-invalid' : ''; ?>" value="<?php echo escapeHtml($values['customer_email']); ?>" />
              <span class="field-error" id="customerEmail-error"><?php echo escapeHtml($errors['customer_email']); ?></span>
            </div>

            <div class="field">
              <label for="customerPhone">Egyptian mobile number</label>
              <input id="customerPhone" name="customer_phone" type="text" maxlength="24" class="<?php echo $errors['customer_phone'] !== '' ? 'is-invalid' : ''; ?>" value="<?php echo escapeHtml($values['customer_phone']); ?>" />
              <span class="field-hint">Example: 010 1234 5678</span>
              <span class="field-error" id="customerPhone-error"><?php echo escapeHtml($errors['customer_phone']); ?></span>
            </div>

            <div class="field">
              <label for="pickupLocation">Preferred pickup</label>
              <select id="pickupLocation" name="pickup_location_id" class="<?php echo $errors['pickup_location_id'] !== '' ? 'is-invalid' : ''; ?>">
<?php foreach ($locations as $loc): ?>
                <option value="<?php echo (int) $loc['id']; ?>"<?php echo $values['pickup_location_id'] === (int) $loc['id'] ? ' selected="selected"' : ''; ?>><?php echo escapeHtml((string) $loc['name']); ?></option>
<?php endforeach; ?>
              </select>
              <span class="field-error" id="pickupLocation-error"><?php echo escapeHtml($errors['pickup_location_id']); ?></span>
            </div>

            <div class="field">
              <label for="pickupDate">Pickup date (YYYY-MM-DD)</label>
              <input id="pickupDate" name="pickup_date" type="text" maxlength="10" class="<?php echo $errors['pickup_date'] !== '' ? 'is-invalid' : ''; ?>" value="<?php echo escapeHtml($values['pickup_date']); ?>" />
              <span class="field-error" id="pickupDate-error"><?php echo escapeHtml($errors['pickup_date']); ?></span>
            </div>

            <div class="field">
              <label for="returnDate">Return date (YYYY-MM-DD)</label>
              <input id="returnDate" name="return_date" type="text" maxlength="10" class="<?php echo $errors['return_date'] !== '' ? 'is-invalid' : ''; ?>" value="<?php echo escapeHtml($values['return_date']); ?>" />
              <span class="field-error" id="returnDate-error"><?php echo escapeHtml($errors['return_date']); ?></span>
            </div>

            <div class="span-2 notice">Rentals are limited to 1&#8211;30 calendar days. This prototype calculates an estimate and saves a request; it does not check live availability or collect payment.</div>

            <div class="span-2 form-actions">
              <button class="btn" type="submit">Review request</button>
              <a class="btn btn-secondary" href="car-details.php?slug=<?php echo escapeHtml(rawurlencode((string) $car['slug'])); ?>">Back to car</a>
            </div>
          </div>
        </form>
      </div>

      <!-- Sticky Summary Card -->
      <div class="summary-card surface">
        <div class="summary-image">
          <img src="<?php echo escapeHtml($image); ?>" alt="<?php echo escapeHtml((string) $car['name']); ?>" />
        </div>
        <div class="summary-body">
          <span class="pill"><?php echo escapeHtml((string) $car['category_slug']); ?></span>
          <h2 class="summary-car-title"><?php echo escapeHtml((string) $car['name']); ?></h2>
          <div class="summary-line">
            <span>Daily rate</span>
            <strong><?php echo formatCurrency((int) $car['price_per_day'], (string) $car['currency']); ?></strong>
          </div>
          <div class="summary-line">
            <span>Rental days</span>
            <strong id="summary-days"><?php echo $validDays > 0 ? (string) $validDays : '&#8212;'; ?></strong>
          </div>
          <div class="summary-line summary-total">
            <span>Estimated total</span>
            <strong id="summary-total"><?php echo $validDays > 0 ? formatCurrency($estimatedTotal, (string) $car['currency']) : '&#8212;'; ?></strong>
          </div>
          <p class="small muted">Estimate only. Availability and final rental terms require manual review.</p>
        </div>
      </div>
    </div>
<?php
renderPageEnd(false, [
    'assets/js/validation.js',
    'assets/js/app.js',
    'assets/js/booking.js',
]);
?>
