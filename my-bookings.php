<?php
/**
 * My Bookings page (protected): lists the user's booking requests from MySQL
 * and handles one-way cancellation (requested -> cancelled).
 */

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/cars-repo.php';
require_once __DIR__ . '/includes/layout.php';

$pdo = getDbConnection();
$user = requireLogin($pdo, 'my-bookings.php');
$csrfToken = getCsrfToken();

$feedbackHtml = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $feedbackHtml = '<p class="notice notice-error account-feedback">Your session expired. Please refresh and try again.</p>';
    } else {
        $ref = trim((string) ($_POST['reference_code'] ?? ''));
        if (cancelUserBooking($pdo, (int) $user['id'], $ref)) {
            $feedbackHtml = '<p class="notice notice-success account-feedback">The booking request was cancelled and remains in your history.</p>';
        } else {
            $feedbackHtml = '<p class="notice notice-error account-feedback">The request could not be cancelled. Refresh and try again.</p>';
        }
    }
}

$bookings = getUserBookings($pdo, (int) $user['id']);

renderPageStart('Your Booking Requests | Rentora', $user, 'account');
?>
    <div class="page-hero">
      <div class="container">
        <span class="eyebrow">Your account</span>
        <h1>Booking requests.</h1>
        <p class="lead">Every request shown here is loaded securely from your MySQL account history.</p>
      </div>
    </div>

    <div class="container account-grid">
<?php echo renderAccountSidebar($user, 'bookings', $csrfToken); ?>

      <div>
        <div id="account-message"><?php echo $feedbackHtml; ?></div>
        <div id="bookings-list">
<?php if (count($bookings) > 0): ?>
          <div class="booking-list">
<?php foreach ($bookings as $booking): ?>
<?php
    $createdIso = substr((string) ($booking['created_at'] ?? ''), 0, 10);
    $statusClass = ($booking['status'] === 'cancelled') ? 'status-cancelled' : 'status-requested';
?>
            <div class="booking-item surface">
              <div class="booking-top">
                <div>
                  <h3><?php echo escapeHtml((string) $booking['car_name_snapshot']); ?></h3>
                  <p class="small muted">Reference: <?php echo escapeHtml((string) $booking['reference_code']); ?> &#183; Created <?php echo escapeHtml(formatDisplayDate($createdIso)); ?> &#183; Pickup: <?php echo escapeHtml((string) $booking['pickup_location_name']); ?></p>
                </div>
                <span class="pill <?php echo escapeHtml($statusClass); ?>"><?php echo escapeHtml((string) $booking['status']); ?></span>
              </div>

              <div class="booking-meta">
                <div>
                  <span>Pickup</span>
                  <strong><?php echo escapeHtml(formatDisplayDate((string) $booking['pickup_date'])); ?></strong>
                </div>
                <div>
                  <span>Return</span>
                  <strong><?php echo escapeHtml(formatDisplayDate((string) $booking['return_date'])); ?></strong>
                </div>
                <div>
                  <span>Duration</span>
                  <strong><?php echo (int) $booking['rental_days']; ?> days</strong>
                </div>
                <div>
                  <span>Estimate</span>
                  <strong><?php echo formatCurrency((int) $booking['estimated_total'], (string) $booking['currency']); ?></strong>
                </div>
              </div>

<?php if ($booking['status'] === 'requested'): ?>
              <form class="cancel-form" action="my-bookings.php" method="post">
                <div>
                  <input type="hidden" name="csrf_token" value="<?php echo escapeHtml($csrfToken); ?>" />
                  <input type="hidden" name="action" value="cancel" />
                  <input type="hidden" name="reference_code" value="<?php echo escapeHtml((string) $booking['reference_code']); ?>" />
                  <button class="btn btn-danger btn-sm js-cancel-trigger" type="submit">Cancel request</button>
                </div>
              </form>
<?php else: ?>
              <p class="small muted no-margin">This request has been cancelled.</p>
<?php endif; ?>
            </div>
<?php endforeach; ?>
          </div>
<?php else: ?>
          <div class="state-panel surface">
            <h2>No booking requests yet</h2>
            <p class="muted">When you send your first request, it will appear here.</p>
            <div class="inline-actions">
              <a class="btn" href="cars.php">Find a car</a>
            </div>
          </div>
<?php endif; ?>
        </div>
      </div>
    </div>

    <!-- XHTML 1.0 Strict Confirmation Modal Overlay (enhanced by JS in Step 4) -->
    <div id="cancel-modal" class="modal-overlay">
      <div class="confirm-dialog">
        <div class="confirm-dialog-mark">!</div>
        <h2 id="cancel-dialog-title">Cancel this request?</h2>
        <p>This changes its status permanently. The vehicle, dates, and price snapshot will remain in your history.</p>
        <div class="confirm-dialog-actions">
          <button class="btn btn-danger" type="button" id="confirm-cancel">Cancel request</button>
          <button class="btn btn-secondary" type="button" id="keep-booking">Keep request</button>
        </div>
      </div>
    </div>
<?php
renderPageEnd(false);
?>
