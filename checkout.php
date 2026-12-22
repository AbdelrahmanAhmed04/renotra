<?php
/**
 * Checkout Review page (Step 2 of 2): shows all request details with NO payment fields,
 * re-validates on the server, saves to MySQL using prepared statements, and redirects to confirmation.
 */

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/cars-repo.php';
require_once __DIR__ . '/includes/layout.php';

startAppSession();
$pdo = getDbConnection();
$user = getCurrentUser($pdo);
$csrfToken = getCsrfToken();

$draft = $_SESSION['booking_draft'] ?? null;
if (!is_array($draft) || empty($draft['car_slug'])) {
    header('Location: cars.php');
    exit;
}

$car = getPublishedCarBySlug($pdo, (string) $draft['car_slug']);
$location = getPickupLocationById($pdo, (int) ($draft['pickup_location_id'] ?? 0));
if ($car === null || $location === null) {
    unset($_SESSION['booking_draft']);
    header('Location: cars.php');
    exit;
}

$errorMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($user === null) {
        header('Location: login.php?redirect=checkout.php');
        exit;
    }

    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $errorMessage = 'Your session expired. Please click Send booking request again.';
    } else {
        $nameErr = validateFullName((string) ($draft['customer_name'] ?? ''));
        $emailErr = validateEmail((string) ($draft['customer_email'] ?? ''));
        $phoneErr = validateEgyptianPhone((string) ($draft['customer_phone'] ?? ''));
        $dateErr = validateRentalDates((string) ($draft['pickup_date'] ?? ''), (string) ($draft['return_date'] ?? ''));

        if ($nameErr !== '' || $emailErr !== '' || $phoneErr !== '' || $dateErr !== '') {
            $errorMessage = $dateErr ?: ($nameErr ?: ($emailErr ?: $phoneErr));
        } else {
            $booking = createBookingRequest($pdo, $user, $car, $location, $draft);
            unset($_SESSION['booking_draft']);
            header('Location: confirmation.php?ref=' . rawurlencode((string) $booking['reference_code']));
            exit;
        }
    }
}

$days = calculateRentalDays((string) $draft['pickup_date'], (string) $draft['return_date']);
$estimatedTotal = $days * (int) $car['price_per_day'];
$image = !empty($car['image_path']) ? (string) $car['image_path'] : 'assets/cars/placeholder.svg';

renderPageStart('Review Request | Rentora', $user, 'cars');
?>
    <div class="page-hero">
      <div class="container">
        <div class="breadcrumbs">
          <a href="booking.php?car=<?php echo escapeHtml(rawurlencode((string) $car['slug'])); ?>">Booking</a>
          <span>/</span>
          <span>Review</span>
        </div>
        <span class="eyebrow">Step 2 of 2</span>
        <h1>Review before you send.</h1>
        <p class="lead">No payment is collected. Confirming below saves this booking request to your private account.</p>
      </div>
    </div>

    <div class="container booking-layout">
      <div class="form-card surface">
        <h2 class="section-title-md">Request details</h2>
        <div id="checkout-message">
<?php if ($errorMessage !== ''): ?>
          <p class="notice notice-error"><?php echo escapeHtml($errorMessage); ?></p>
<?php endif; ?>
        </div>

        <div class="confirmation-grid review-grid">
          <div>
            <span>Customer</span>
            <strong><?php echo escapeHtml((string) $draft['customer_name']); ?></strong>
          </div>
          <div>
            <span>Contact</span>
            <strong><?php echo escapeHtml((string) $draft['customer_email']); ?></strong><br />
            <small><?php echo escapeHtml((string) $draft['customer_phone']); ?></small>
          </div>
          <div>
            <span>Pickup</span>
            <strong><?php echo escapeHtml(formatDisplayDate((string) $draft['pickup_date'])); ?></strong><br />
            <small><?php echo escapeHtml((string) $location['name']); ?></small>
          </div>
          <div>
            <span>Return</span>
            <strong><?php echo escapeHtml(formatDisplayDate((string) $draft['return_date'])); ?></strong>
          </div>
        </div>

        <p class="notice">By sending, you acknowledge this is an educational booking request&#8212;not a confirmed vehicle reservation.</p>

        <div class="form-actions review-actions">
<?php if ($user !== null): ?>
          <form class="inline-form" action="checkout.php" method="post">
            <div>
              <input type="hidden" name="csrf_token" value="<?php echo escapeHtml($csrfToken); ?>" />
              <button class="btn" type="submit" id="confirm-booking">Send booking request</button>
            </div>
          </form>
<?php else: ?>
          <a class="btn" href="login.php?redirect=checkout.php">Log in to send request</a>
<?php endif; ?>
          <a class="btn btn-secondary" href="booking.php?car=<?php echo escapeHtml(rawurlencode((string) $car['slug'])); ?>">Edit details</a>
        </div>
      </div>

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
            <strong><?php echo (int) $days; ?></strong>
          </div>
          <div class="summary-line summary-total">
            <span>Estimated total</span>
            <strong><?php echo formatCurrency($estimatedTotal, (string) $car['currency']); ?></strong>
          </div>
          <p class="small muted">Estimate only. Availability and final rental terms require manual review.</p>
        </div>
      </div>
    </div>
<?php
renderPageEnd(false);
?>
