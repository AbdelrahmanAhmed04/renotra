<?php
/**
 * Contact page: project team contact details and coursework market overview.
 */

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';

$pdo = getDbConnection();
$user = getCurrentUser($pdo);

renderPageStart('Contact | Rentora', $user, 'contact');
?>
    <div class="page-hero">
      <div class="container">
        <div class="breadcrumbs">
          <a href="index.php">Home</a>
          <span>/</span>
          <span>Contact</span>
        </div>
        <span class="eyebrow">Contact</span>
        <h1>Questions about the prototype?</h1>
        <p class="lead">Rentora is not an active rental desk. For coursework feedback or project questions, use the demo contact actions below.</p>
      </div>
    </div>

    <div class="section-sm">
      <div class="container contact-grid">
        <div class="contact-card surface">
          <span class="benefit-icon">&#9993;</span>
          <h2>Email the project team</h2>
          <p class="muted">This opens your email app. Replace the example course address in the source before presenting.</p>
          <a href="mailto:rentora.project@example.com?subject=Rentora%20project%20question">rentora.project@example.com</a>
        </div>
        <div class="contact-card surface">
          <span class="benefit-icon">&#9678;</span>
          <h2>Demo market</h2>
          <p class="muted">The catalogue and locations are designed for an Egyptian coursework scenario. Rentora has no physical branch or active support line.</p>
          <a href="about.php">Learn how the prototype works</a>
        </div>
      </div>
    </div>

    <div class="section">
      <div class="container cta-band">
        <h2>Ready to explore the demo fleet?</h2>
        <a class="btn btn-light" href="cars.php">Browse cars &#8594;</a>
      </div>
    </div>
<?php
renderPageEnd(false);
?>
