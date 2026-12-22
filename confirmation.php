<?php
/**
 * Confirmation page: reads the real saved booking from MySQL for the signed-in owner.
 */

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/cars-repo.php';
require_once __DIR__ . '/includes/layout.php';

$pdo = getDbConnection();
$user = requireLogin($pdo, 'my-bookings.php');
$ref = trim((string) ($_GET['ref'] ?? ''));
$booking = getUserBookingByReference($pdo, (int) $user['id'], $ref);

renderPageStart('Request Received | Rentora', $user, 'cars');

if ($booking === null):
?>
    <div class="container state-panel state-panel-lg">
      <h1>Request not found</h1>
      <p class="lead lead-centered">Only a saved request in your account can appear here.</p>
      <div class="inline-actions">
        <a class="btn" href="my-bookings.php">View my bookings</a>
      </div>
    </div>
<?php
else:
?>
    <div class="confirmation">
      <div class="container">
        <div class="confirmation-mark">&#10003;</div>
        <span class="eyebrow">Request received</span>
        <h1>Your request is safely saved.</h1>
        <p class="lead lead-centered">This is not a confirmed vehicle reservation. In a real service, a team member would review availability and contact you.</p>

        <div class="confirmation-card surface">
          <div class="confirmation-grid">
            <div>
              <span>Reference</span>
              <strong><?php echo escapeHtml((string) $booking['reference_code']); ?></strong>
            </div>
            <div>
              <span>Vehicle</span>
              <strong><?php echo escapeHtml((string) $booking['car_name_snapshot']); ?></strong>
            </div>
            <div>
              <span>Dates</span>
              <strong><?php echo escapeHtml(formatDisplayDate((string) $booking['pickup_date'])); ?> &#8211; <?php echo escapeHtml(formatDisplayDate((string) $booking['return_date'])); ?></strong>
            </div>
            <div>
              <span>Pickup location</span>
              <strong><?php echo escapeHtml((string) $booking['pickup_location_name']); ?></strong>
            </div>
            <div>
              <span>Duration</span>
              <strong><?php echo (int) $booking['rental_days']; ?> days</strong>
            </div>
            <div>
              <span>Estimated total</span>
              <strong><?php echo formatCurrency((int) $booking['estimated_total'], (string) $booking['currency']); ?></strong>
            </div>
          </div>
        </div>

        <div class="inline-actions">
          <a class="btn" href="my-bookings.php">View my booking requests</a>
          <a class="btn btn-secondary" href="cars.php">Browse more cars</a>
        </div>
      </div>
    </div>
<?php
endif;

renderPageEnd(false);
?>
