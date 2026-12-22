<?php
/**
 * Logout handler: destroys the user's PHP session and returns to the home page.
 */

require_once __DIR__ . '/includes/auth.php';

startAppSession();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    header('Location: account.php');
    exit;
}

logoutUserSession();
header('Location: index.php');
exit;
