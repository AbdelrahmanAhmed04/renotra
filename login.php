<?php
/**
 * Login page: authenticates users against MySQL with password_verify() and PHP sessions.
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
$email = '';
$emailError = '';
$passwordError = '';
$authError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $authError = 'Your form session expired. Please try again.';
    } else {
        $emailError = validateEmail($email);
        if ($password === '') {
            $passwordError = 'Enter your password.';
        }

        if ($emailError === '' && $passwordError === '') {
            $stmt = $pdo->prepare(
                'SELECT id, display_name, email, password_hash
                 FROM users
                 WHERE email = :email
                 LIMIT 1'
            );
            $stmt->execute(['email' => strtolower($email)]);
            $userRow = $stmt->fetch();

            if ($userRow && password_verify($password, (string) $userRow['password_hash'])) {
                loginUserSession($userRow);
                header('Location: ' . $redirectTarget);
                exit;
            }

            $authError = 'Email or password is incorrect.';
        }
    }
}

$registerUrl = 'register.php' . ($redirectTarget !== 'account.php' ? '?redirect=' . rawurlencode($redirectTarget) : '');

renderPageStart('Log In | Rentora', null, '', true);
?>
    <div class="auth-page">
      <div class="auth-art">
        <img src="assets/cars/mercedes-c180.jpg" alt="Premium car detail" />
        <div class="auth-art-copy">
          <span class="eyebrow eyebrow-light">Welcome back</span>
          <h1>Your plans, right where you left them.</h1>
        </div>
      </div>

      <div class="auth-panel">
        <div class="auth-panel-inner">
          <a class="brand" href="index.php" title="Rentora home">
            <img class="brand-horizontal" src="assets/brand/logo-horizontal.svg" alt="Rentora" />
          </a>
          <h1 class="auth-heading">Log in</h1>
          <p class="muted">Access your saved booking requests and continue planning.</p>

          <div id="auth-message">
<?php if ($authError !== ''): ?>
            <p class="notice notice-error"><?php echo escapeHtml($authError); ?></p>
<?php endif; ?>
          </div>

          <form class="auth-form" id="login-form" action="login.php" method="post">
            <div class="is-hidden">
              <input type="hidden" name="csrf_token" value="<?php echo escapeHtml($csrfToken); ?>" />
              <input type="hidden" name="redirect" value="<?php echo escapeHtml($redirectTarget); ?>" />
            </div>

            <div class="field">
              <label for="email">Email address</label>
              <input id="email" name="email" type="text" maxlength="254" class="<?php echo $emailError !== '' ? 'is-invalid' : ''; ?>" value="<?php echo escapeHtml($email); ?>" />
              <span class="field-error" id="email-error"><?php echo escapeHtml($emailError); ?></span>
            </div>

            <div class="field password-row">
              <label for="password">Password</label>
              <input id="password" name="password" type="password" class="<?php echo $passwordError !== '' ? 'is-invalid' : ''; ?>" />
              <button class="password-toggle" id="toggle-password" type="button">Show</button>
              <span class="field-error" id="password-error"><?php echo escapeHtml($passwordError); ?></span>
            </div>

            <div>
              <button class="btn" type="submit">Log in</button>
            </div>
          </form>

          <div class="auth-links">
            <a href="reset-password.php">Forgot password?</a>
            <span>New here? <a href="<?php echo escapeHtml($registerUrl); ?>">Create account</a></span>
          </div>
        </div>
      </div>
    </div>
<?php
renderPageEnd(true);
?>
