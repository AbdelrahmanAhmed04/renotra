<?php
/**
 * Session management, CSRF protection, and login guard helpers.
 */

require_once __DIR__ . '/validation.php';

/**
 * Start the PHP session once with secure cookie flags.
 */
function startAppSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/**
 * Get or create the per-session CSRF token for forms.
 */
function getCsrfToken(): string
{
    startAppSession();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify a submitted CSRF token against the session token.
 */
function verifyCsrfToken(?string $token): bool
{
    startAppSession();
    if (empty($_SESSION['csrf_token']) || $token === null || $token === '') {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Fetch the currently signed-in user from MySQL without ever selecting password_hash.
 */
function getCurrentUser(PDO $pdo): ?array
{
    startAppSession();
    if (empty($_SESSION['user_id'])) {
        return null;
    }

    $stmt = $pdo->prepare(
        'SELECT id, display_name, email, phone, created_at
         FROM users
         WHERE id = :id
         LIMIT 1'
    );
    $stmt->execute(['id' => (int) $_SESSION['user_id']]);
    $user = $stmt->fetch();

    if (!$user) {
        unset($_SESSION['user_id'], $_SESSION['display_name']);
        return null;
    }

    return $user;
}

/**
 * Store user identity in session and regenerate the session ID to prevent fixation.
 */
function loginUserSession(array $user): void
{
    startAppSession();
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['display_name'] = (string) $user['display_name'];
}

/**
 * Clear session data and cookie when logging out.
 */
function logoutUserSession(): void
{
    startAppSession();
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $params['path'],
            'domain' => $params['domain'],
            'secure' => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => $params['samesite'] ?? 'Lax',
        ]);
    }

    session_destroy();
}

/**
 * Allow only local relative .php redirect paths (prevents open redirects).
 */
function safeRedirectPath(?string $target, string $fallback = 'account.php'): string
{
    if ($target === null || $target === '') {
        return $fallback;
    }
    if (preg_match('/^[a-z0-9-]+\.php(?:\?[a-zA-Z0-9_=&%-]*)?$/', $target)) {
        return $target;
    }
    return $fallback;
}

/**
 * Redirect unauthenticated visitors to login.php and return the logged-in user row.
 */
function requireLogin(PDO $pdo, string $redirectPath = 'account.php'): array
{
    $user = getCurrentUser($pdo);
    if ($user === null) {
        $safe = safeRedirectPath($redirectPath, 'account.php');
        header('Location: login.php?redirect=' . rawurlencode($safe));
        exit;
    }
    return $user;
}
