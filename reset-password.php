<?php
/**
 * Local Password Reset page for XAMPP demo:
 * Verifies registered email + Egyptian mobile number, validates new password with regex,
 * and updates password_hash using a prepared statement.
 */

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';

$pdo = getDbConnection();
$currentUser = getCurrentUser($pdo);
if ($currentUser !== null) {
    header('Location: account.php');
    exit;
}

$csrfToken = getCsrfToken();
$email = '';
$phone = '';
$errors = [
    'email' => '',
    'phone' => '',
    'password' => '',
];
$noticeHtml = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string) ($_POST['email'] ?? ''));
    $phone = trim((string) ($_POST['phone'] ?? ''));
    $newPassword = (string) ($_POST['new_password'] ?? '');

    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $noticeHtml = '<p class="notice notice-error">Your form session expired. Please try again.</p>';
    } else {
        $errors['email'] = validateEmail($email);
        $errors['phone'] = validateEgyptianPhone($phone);
        $errors['password'] = validatePassword($newPassword);

        if (implode('', $errors) === '') {
            $stmt = $pdo->prepare('SELECT id, phone FROM users WHERE email = :email LIMIT 1');
            $stmt->execute(['email' => strtolower($email)]);
            $userRow = $stmt->fetch();

            if ($userRow && normalizePhone((string) $userRow['phone']) === normalizePhone($phone)) {
                $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
                $updateStmt = $pdo->prepare('UPDATE users SET password_hash = :hash WHERE id = :id');
                $updateStmt->execute([
                    'hash' => $newHash,
                    'id' => (int) $userRow['id'],
                ]);
                $noticeHtml = '<p class="notice notice-success">Your password has been updated. You can now <a href="login.php">log in</a>.</p>';
                $email = '';
                $phone = '';
            } else {
                $noticeHtml = '<p class="notice notice-error">We could not match that email address and mobile number.</p>';
            }
        }
    }
}

renderPageStart('Reset Password | Rentora', null, '', true);
?>
    <div class="auth-page">
      <div class="auth-art">
        <img src="assets/cars/mercedes-c180.jpg" alt="Premium car detail" />
        <div class="auth-art-copy">
          <span class="eyebrow eyebrow-light">Account recovery</span>
          <h1>Set a fresh password in seconds.</h1>
        </div>
      </div>

      <div class="auth-panel">
        <div class="auth-panel-inner">
          <a class="brand" href="index.php" title="Rentora home">
            <img class="brand-horizontal" src="assets/brand/logo-horizontal.svg" alt="Rentora" />
          </a>
          <h1 class="auth-heading">Reset password</h1>
          <p class="muted">Local XAMPP demo recovery: verify your registered email and Egyptian mobile number to set a new password.</p>

          <div id="auth-message"><?php echo $noticeHtml; ?></div>

          <form class="auth-form" id="reset-form" action="reset-password.php" method="post">
            <div class="is-hidden">
              <input type="hidden" name="csrf_token" value="<?php echo escapeHtml($csrfToken); ?>" />
            </div>

            <div class="field">
              <label for="email">Registered email address</label>
              <input id="email" name="email" type="text" maxlength="254" class="<?php echo $errors['email'] !== '' ? 'is-invalid' : ''; ?>" value="<?php echo escapeHtml($email); ?>" />
              <span class="field-error" id="email-error"><?php echo escapeHtml($errors['email']); ?></span>
            </div>

            <div class="field">
              <label for="phone">Registered Egyptian mobile number</label>
              <input id="phone" name="phone" type="text" maxlength="24" class="<?php echo $errors['phone'] !== '' ? 'is-invalid' : ''; ?>" value="<?php echo escapeHtml($phone); ?>" />
              <span class="field-error" id="phone-error"><?php echo escapeHtml($errors['phone']); ?></span>
            </div>

            <div class="field password-row">
              <label for="password">New password</label>
              <input id="password" name="new_password" type="password" class="<?php echo $errors['password'] !== '' ? 'is-invalid' : ''; ?>" />
              <button class="password-toggle" id="toggle-password" type="button">Show</button>
              <span class="field-hint">At least 8 characters with 1 letter and 1 number</span>
              <span class="field-error" id="password-error"><?php echo escapeHtml($errors['password']); ?></span>
            </div>

            <div>
              <button class="btn" type="submit">Update password</button>
            </div>
          </form>

          <div class="auth-links">
            <a href="login.php">Back to log in</a>
            <a href="register.php">Create account</a>
          </div>
        </div>
      </div>
    </div>
<?php
renderPageEnd(true);
?>
