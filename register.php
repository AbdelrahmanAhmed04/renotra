<?php
/**
 * Registration page: validates user input with regex, hashes password with password_hash(),
 * inserts user via prepared statement, and starts an authenticated session.
 */

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';

$pdo = getDbConnection();
$currentUser = getCurrentUser($pdo);
$redirectTarget = safeRedirectPath($_POST['redirect'] ?? ($_GET['redirect'] ?? null), 'account.php');

if ($currentUser !== null) {
    header('Location: ' . $redirectTarget);
    exit;
}

$csrfToken = getCsrfToken();
$values = [
    'display_name' => '',
    'email' => '',
    'phone' => '',
];
$errors = [
    'name' => '',
    'email' => '',
    'phone' => '',
    'password' => '',
];
$authError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $values['display_name'] = trim((string) ($_POST['display_name'] ?? ''));
    $values['email'] = trim((string) ($_POST['email'] ?? ''));
    $values['phone'] = trim((string) ($_POST['phone'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $authError = 'Your form session expired. Please try again.';
    } else {
        $errors['name'] = validateFullName($values['display_name']);
        $errors['email'] = validateEmail($values['email']);
        $errors['phone'] = validateEgyptianPhone($values['phone']);
        $errors['password'] = validatePassword($password);

        if (implode('', $errors) === '') {
            $normalizedEmail = strtolower($values['email']);
            $checkStmt = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
            $checkStmt->execute(['email' => $normalizedEmail]);

            if ($checkStmt->fetch()) {
                $authError = 'An account already uses this email address.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $insertStmt = $pdo->prepare(
                    'INSERT INTO users (display_name, email, phone, password_hash)
                     VALUES (:display_name, :email, :phone, :password_hash)'
                );
                $insertStmt->execute([
                    'display_name' => $values['display_name'],
                    'email' => $normalizedEmail,
                    'phone' => $values['phone'],
                    'password_hash' => $hash,
                ]);

                $newUser = [
                    'id' => (int) $pdo->lastInsertId(),
                    'display_name' => $values['display_name'],
                ];
                loginUserSession($newUser);
                header('Location: ' . $redirectTarget);
                exit;
            }
        }
    }
}

$loginUrl = 'login.php' . ($redirectTarget !== 'account.php' ? '?redirect=' . rawurlencode($redirectTarget) : '');

renderPageStart('Create Account | Rentora', null, '', true);
?>
    <div class="auth-page">
      <div class="auth-art">
        <img src="assets/cars/kia-sportage.jpg" alt="Car ready for a journey" />
        <div class="auth-art-copy">
          <span class="eyebrow eyebrow-light">Join Rentora</span>
          <h1>One account. Every journey in view.</h1>
        </div>
      </div>

      <div class="auth-panel">
        <div class="auth-panel-inner">
          <a class="brand" href="index.php" title="Rentora home">
            <img class="brand-horizontal" src="assets/brand/logo-horizontal.svg" alt="Rentora" />
          </a>
          <h1 class="auth-heading">Create account</h1>
          <p class="muted">Register to submit and manage your demo booking requests.</p>

          <div id="auth-message">
<?php if ($authError !== ''): ?>
            <p class="notice notice-error"><?php echo escapeHtml($authError); ?></p>
<?php endif; ?>
          </div>

          <form class="auth-form" id="register-form" action="register.php" method="post">
            <div class="is-hidden">
              <input type="hidden" name="csrf_token" value="<?php echo escapeHtml($csrfToken); ?>" />
              <input type="hidden" name="redirect" value="<?php echo escapeHtml($redirectTarget); ?>" />
            </div>

            <div class="field">
              <label for="displayName">Full name</label>
              <input id="displayName" name="display_name" type="text" maxlength="80" class="<?php echo $errors['name'] !== '' ? 'is-invalid' : ''; ?>" value="<?php echo escapeHtml($values['display_name']); ?>" />
              <span class="field-error" id="name-error"><?php echo escapeHtml($errors['name']); ?></span>
            </div>

            <div class="field">
              <label for="email">Email address</label>
              <input id="email" name="email" type="text" maxlength="254" class="<?php echo $errors['email'] !== '' ? 'is-invalid' : ''; ?>" value="<?php echo escapeHtml($values['email']); ?>" />
              <span class="field-error" id="email-error"><?php echo escapeHtml($errors['email']); ?></span>
            </div>

            <div class="field">
              <label for="phone">Egyptian mobile number</label>
              <input id="phone" name="phone" type="text" maxlength="24" class="<?php echo $errors['phone'] !== '' ? 'is-invalid' : ''; ?>" value="<?php echo escapeHtml($values['phone']); ?>" />
              <span class="field-hint">Example: 010 1234 5678</span>
              <span class="field-error" id="phone-error"><?php echo escapeHtml($errors['phone']); ?></span>
            </div>

            <div class="field password-row">
              <label for="password">Password</label>
              <input id="password" name="password" type="password" class="<?php echo $errors['password'] !== '' ? 'is-invalid' : ''; ?>" />
              <button class="password-toggle" id="toggle-password" type="button">Show</button>
              <span class="field-hint">At least 8 characters with 1 letter and 1 number</span>
              <span class="field-error" id="password-error"><?php echo escapeHtml($errors['password']); ?></span>
            </div>

            <div>
              <button class="btn" type="submit">Create my account</button>
            </div>
          </form>

          <div class="auth-links">
            <span>Already registered? <a href="<?php echo escapeHtml($loginUrl); ?>">Log in</a></span>
          </div>
        </div>
      </div>
    </div>
<?php
renderPageEnd(true);
?>
