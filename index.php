<?php
/**
 * Home page: hero, quick search form, featured cars from MySQL, benefits, and guide.
 */

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/cars-repo.php';
require_once __DIR__ . '/includes/layout.php';

$pdo = getDbConnection();
$user = getCurrentUser($pdo);
$categories = getCategories($pdo);
$featuredCars = getFeaturedCars($pdo, 3);

$today = todayIsoDate();
$defaultPickup = addDaysToIsoDate($today, 1);
$defaultReturn = addDaysToIsoDate($today, 4);

renderPageStart('Rentora — Drive your way', $user, 'home');
?>
    <!-- Home Hero Section -->
    <div class="home-hero">
      <img class="hero-photo" src="assets/cars/toyota-corolla.jpg" alt="A modern car ready for an Egyptian road journey" />
      <div class="container hero-inner">
        <div class="hero-copy">
          <span class="eyebrow">Car rental requests, made simple</span>
          <h1>More road.<br /><span class="hero-italic">Less routine.</span></h1>
          <p>Choose a car that fits the way you move&#8212;then send a clear, no-payment booking request in minutes.</p>
          <div class="hero-actions">
            <a class="btn" href="cars.php">Explore the fleet &#8594;</a>
            <a class="btn btn-secondary" href="about.php">Meet Rentora</a>
          </div>
          <p class="hero-note">Educational demo &#183; Prices in EGP &#183; Requests require review</p>
        </div>
      </div>
    </div>

    <!-- Quick Search Bar -->
    <div class="container quick-search">
      <form id="quick-search-form" action="cars.php" method="get">
        <div class="field">
          <label for="quick-category">What do you need?</label>
          <select id="quick-category" name="category">
            <option value="">Any vehicle</option>
<?php foreach ($categories as $category): ?>
            <option value="<?php echo escapeHtml((string) $category['slug']); ?>"><?php echo escapeHtml((string) $category['name']); ?></option>
<?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label for="quick-pickup">Pickup (YYYY-MM-DD)</label>
          <input id="quick-pickup" name="pickup" type="text" maxlength="10" value="<?php echo escapeHtml($defaultPickup); ?>" />
          <span class="field-error" id="quick-pickup-error"></span>
        </div>
        <div class="field">
          <label for="quick-return">Return (YYYY-MM-DD)</label>
          <input id="quick-return" name="return" type="text" maxlength="10" value="<?php echo escapeHtml($defaultReturn); ?>" />
          <span class="field-error" id="quick-return-error"></span>
        </div>
        <div>
          <button class="btn" type="submit">Search cars &#8594;</button>
        </div>
      </form>
    </div>

    <!-- Featured Fleet -->
    <div class="section">
      <div class="container">
        <div class="section-head">
          <div>
            <span class="eyebrow">Selected for the road</span>
            <h2>Popular ways to get moving</h2>
          </div>
          <a class="text-link" href="cars.php">See all cars &#8594;</a>
        </div>
        <div id="featured-cars">
<?php if (count($featuredCars) > 0): ?>
          <div class="car-grid">
<?php foreach ($featuredCars as $car): ?>
<?php echo renderCarCard($car); ?>
<?php endforeach; ?>
          </div>
<?php else: ?>
          <div class="state-panel surface">
            <h2>Fleet arriving soon</h2>
            <p class="muted">Import database/rentora.sql in phpMyAdmin to see featured vehicles.</p>
          </div>
<?php endif; ?>
        </div>
      </div>
    </div>

    <!-- Benefits Section -->
    <div class="section benefits">
      <div class="container benefits-grid">
        <div class="benefits-intro">
          <span class="eyebrow">Why Rentora</span>
          <h2>Clear at every turn.</h2>
          <p class="muted">A booking-request experience built around transparent estimates and useful choices.</p>
        </div>
        <div class="benefit">
          <span class="benefit-icon">&#10003;</span>
          <h3>Private by design</h3>
          <p>Your requests sit inside your own password-protected PHP and MySQL account.</p>
        </div>
        <div class="benefit">
          <span class="benefit-icon">&#9719;</span>
          <h3>Upfront estimates</h3>
          <p>See the daily rate, rental days, and estimated total before sending.</p>
        </div>
        <div class="benefit">
          <span class="benefit-icon">&#9678;</span>
          <h3>Local choices</h3>
          <p>Practical pickup areas across Cairo, Giza, and Alexandria.</p>
        </div>
      </div>
    </div>

    <!-- How It Works -->
    <div class="section">
      <div class="container">
        <div class="section-head">
          <div>
            <span class="eyebrow">How it works</span>
            <h2>From shortlist to request in three steps.</h2>
          </div>
        </div>
        <div class="steps">
          <div class="step">
            <h3>Find your fit</h3>
            <p class="muted">Search and filter a varied fleet by category, price, and specifications.</p>
          </div>
          <div class="step">
            <h3>Choose your dates</h3>
            <p class="muted">Pick 1&#8211;30 calendar days and see the estimate update immediately.</p>
          </div>
          <div class="step">
            <h3>Review and send</h3>
            <p class="muted">Sign in, check every detail, and save a real request to your account.</p>
          </div>
        </div>
      </div>
    </div>

    <!-- About Preview -->
    <div class="section">
      <div class="container split">
        <div class="split-media">
          <img src="assets/cars/kia-sportage.jpg" alt="SUV on the road" />
        </div>
        <div>
          <span class="eyebrow">A student-built Egyptian prototype</span>
          <h2>Designed for real journeys, honest about the demo.</h2>
          <p class="lead">Rentora imagines a calmer way to plan car hire: meaningful information, clean choices, and no fake countdowns or surprise checkout forms.</p>
          <p class="muted">This course project uses PHP, MySQL, XHTML 1.0 Strict, CSS, JavaScript, and AJAX (JSON and XML) to demonstrate a complete user journey. It does not process payments or guarantee vehicle availability.</p>
          <a class="text-link" href="about.php">Read our approach &#8594;</a>
        </div>
      </div>
    </div>

    <!-- Call to Action Band -->
    <div class="section-sm">
      <div class="container cta-band">
        <h2>Your next route starts with the right car.</h2>
        <a class="btn btn-light" href="cars.php">Browse the fleet &#8594;</a>
      </div>
    </div>
<?php
renderPageEnd(false);
?>
