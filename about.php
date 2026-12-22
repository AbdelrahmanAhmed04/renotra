<?php
/**
 * About page: explains the Rentora coursework concept and guiding principles.
 */

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';

$pdo = getDbConnection();
$user = getCurrentUser($pdo);

renderPageStart('About | Rentora', $user, 'about');
?>
    <div class="page-hero">
      <div class="container">
        <div class="breadcrumbs">
          <a href="index.php">Home</a>
          <span>/</span>
          <span>About</span>
        </div>
        <span class="eyebrow">About Rentora</span>
        <h1>A better route begins with clarity.</h1>
        <p class="lead">Rentora is a fictional Egyptian car rental brand created as a university web development project&#8212;and designed with the care of a real service.</p>
      </div>
    </div>

    <div class="section-sm">
      <div class="container split">
        <div>
          <span class="eyebrow">Our idea</span>
          <h2>Car rental without the theatre.</h2>
          <p class="lead">We imagined a service where people can compare useful details, understand an estimate, and send a booking request without pressure.</p>
          <p class="muted">There are no invented discounts, fake availability alerts, or surprise payment fields. The prototype focuses on a trustworthy request flow backed by PHP, MySQL prepared statements, password hashing, and AJAX endpoints.</p>
        </div>
        <div class="split-media">
          <img src="assets/cars/hyundai-elantra.jpg" alt="A modern sedan representing the Rentora fleet" />
        </div>
      </div>
    </div>

    <div class="section">
      <div class="container">
        <div class="section-head">
          <div>
            <span class="eyebrow">What guides us</span>
            <h2>Three principles behind every screen.</h2>
          </div>
        </div>
        <div class="about-statements">
          <div class="statement surface">
            <span class="number">01</span>
            <h3>Be useful</h3>
            <p class="muted">Show specifications, dates, and prices where they help a real decision.</p>
          </div>
          <div class="statement surface">
            <span class="number">02</span>
            <h3>Be honest</h3>
            <p class="muted">Call a request a request, and keep demo limitations visible.</p>
          </div>
          <div class="statement surface">
            <span class="number">03</span>
            <h3>Be welcoming</h3>
            <p class="muted">Make every route accessible, responsive, and easy to understand.</p>
          </div>
        </div>
      </div>
    </div>

    <div class="section-sm">
      <div class="container cta-band">
        <h2>See the idea on the road.</h2>
        <a class="btn btn-light" href="cars.php">Explore our cars &#8594;</a>
      </div>
    </div>
<?php
renderPageEnd(false);
?>
