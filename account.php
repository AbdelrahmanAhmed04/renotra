<?php
/**
 * Account Profile page (protected): shows the signed-in driver's profile from MySQL.
 */

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';

$pdo = getDbConnection();
$user = requireLogin($pdo, 'account.php');
$csrfToken = getCsrfToken();

$joinedDate = !empty($user['created_at']) ? substr((string) $user['created_at'], 0, 10) : '';

renderPageStart('Your Account | Rentora', $user, 'account');
?>
    <div class="page-hero">
      <div class="container">
        <span class="eyebrow">Your account</span>
        <h1>Good to see you.</h1>
        <p class="lead">Your profile and private booking requests live here.</p>
      </div>
    </div>

    <div class="container account-grid">
<?php echo renderAccountSidebar($user, 'profile', $csrfToken); ?>

      <div class="account-card surface">
        <h2 class="section-title-md">Profile details</h2>
        <p class="muted">These details help prefill a booking request. Passwords are stored securely as salted hashes in MySQL and are never displayed.</p>

        <div class="confirmation-grid profile-grid">
          <div>
            <span>Full name</span>
            <strong><?php echo escapeHtml((string) $user['display_name']); ?></strong>
          </div>
          <div>
            <span>Email</span>
            <strong><?php echo escapeHtml((string) $user['email']); ?></strong>
          </div>
          <div>
            <span>Phone</span>
            <strong><?php echo escapeHtml((string) $user['phone']); ?></strong>
          </div>
          <div>
            <span>Member since</span>
            <strong><?php echo escapeHtml(formatDisplayDate($joinedDate)); ?></strong>
          </div>
          <div>
            <span>Account ID</span>
            <strong class="small break-all">#<?php echo (int) $user['id']; ?></strong>
          </div>
        </div>
      </div>
    </div>
<?php
renderPageEnd(false);
?>
