<?php
/**
 * Vehicle Details page: displays full specifications, included features, and booking CTA.
 */

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/cars-repo.php';
require_once __DIR__ . '/includes/layout.php';

$pdo = getDbConnection();
$user = getCurrentUser($pdo);
$slug = trim((string) ($_GET['slug'] ?? ''));
$car = getPublishedCarBySlug($pdo, $slug);

if ($car === null) {
    http_response_code(404);
    renderPageStart('Vehicle Not Found | Rentora', $user, 'cars');
?>
    <div class="container state-panel state-panel-lg">
      <span class="eyebrow">Vehicle not found</span>
      <h1>That car isn&#8217;t in the public fleet.</h1>
      <p class="lead lead-centered">It may have been unpublished or the link may be incorrect.</p>
      <div class="inline-actions">
        <a class="btn" href="cars.php">Browse available cars</a>
      </div>
    </div>
<?php
    renderPageEnd(false);
    exit;
}

$image = !empty($car['image_path']) ? (string) $car['image_path'] : 'assets/cars/placeholder.svg';
$bookingUrl = 'booking.php?car=' . rawurlencode((string) $car['slug']);

renderPageStart((string) $car['name'] . ' | Rentora', $user, 'cars');
?>
    <!-- Breadcrumbs -->
    <div class="page-hero">
      <div class="container">
        <div class="breadcrumbs">
          <a href="index.php">Home</a>
          <span>/</span>
          <a href="cars.php">Cars</a>
          <span>/</span>
          <span><?php echo escapeHtml((string) $car['name']); ?></span>
        </div>
      </div>
    </div>

    <!-- Details & Sticky Summary -->
    <div class="container details-layout">
      <div>
        <div class="details-gallery">
          <img src="<?php echo escapeHtml($image); ?>" alt="<?php echo escapeHtml((string) $car['name']); ?>" />
        </div>

        <div class="section-sm">
          <span class="eyebrow">At a glance</span>
          <h2>Built for the way you travel.</h2>
          <p class="lead"><?php echo escapeHtml((string) $car['description']); ?></p>

          <div class="spec-grid">
            <div class="spec-box">
              <span>Transmission</span>
              <strong><?php echo escapeHtml((string) $car['transmission']); ?></strong>
            </div>
            <div class="spec-box">
              <span>Seats</span>
              <strong><?php echo (int) $car['seats']; ?> people</strong>
            </div>
            <div class="spec-box">
              <span>Luggage</span>
              <strong><?php echo (int) $car['luggage']; ?> bags</strong>
            </div>
            <div class="spec-box">
              <span>Fuel</span>
              <strong><?php echo escapeHtml((string) $car['fuel_type']); ?></strong>
            </div>
            <div class="spec-box">
              <span>Model year</span>
              <strong><?php echo (int) $car['model_year']; ?></strong>
            </div>
            <div class="spec-box">
              <span>Category</span>
              <strong><?php echo escapeHtml((string) $car['category_name']); ?></strong>
            </div>
          </div>
        </div>

        <div>
          <span class="eyebrow">Included features</span>
          <h2>Comfort in the details.</h2>
          <ul class="features-list">
<?php foreach ($car['features'] as $feature): ?>
            <li><?php echo escapeHtml((string) $feature); ?></li>
<?php endforeach; ?>
          </ul>
        </div>
      </div>

      <div class="details-panel">
        <span class="pill"><?php echo escapeHtml((string) $car['category_slug']); ?></span>
        <h1><?php echo escapeHtml((string) $car['name']); ?></h1>
        <p class="muted"><?php echo (int) $car['model_year']; ?> &#183; <?php echo escapeHtml((string) $car['location_label']); ?></p>

        <div class="details-price">
          <div class="price"><?php echo formatCurrency((int) $car['price_per_day'], (string) $car['currency']); ?> <small>per day</small></div>
          <p class="small muted details-rate-note">Estimated rate before review</p>
        </div>

        <a class="btn" href="<?php echo escapeHtml($bookingUrl); ?>">Start a booking request</a>
        <a class="btn btn-secondary" href="cars.php">Back to all cars</a>
        <p class="notice details-notice">No payment is taken. Submitting creates a request&#8212;not a guaranteed reservation.</p>
      </div>
    </div>
<?php
renderPageEnd(false);
?>
