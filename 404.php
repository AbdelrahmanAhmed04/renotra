<?php
/**
 * 404 Not Found page.
 */

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';

http_response_code(404);
$pdo = getDbConnection();
$user = getCurrentUser($pdo);

renderPageStart('Page Not Found | Rentora', $user);
?>
    <div class="not-found">
      <div>
        <div class="not-found-code">404</div>
        <h1 class="not-found-title">This road ends here.</h1>
        <p class="lead">The page may have moved, or the address might be incomplete.</p>
        <div class="inline-actions">
          <a class="btn" href="index.php">Return home</a>
          <a class="btn btn-secondary" href="cars.php">Browse cars</a>
        </div>
      </div>
    </div>
<?php
renderPageEnd(false);
?>
