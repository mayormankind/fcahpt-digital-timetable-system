<?php
// Admin logout. Ends the admin session and returns to the student home
// page. The old logout links pointed at index.php without ending the
// session, so anyone could go back to admin.php afterwards.
require_once __DIR__ . '/config.php';

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}
session_destroy();
header('Location: ../index.php');
exit;
