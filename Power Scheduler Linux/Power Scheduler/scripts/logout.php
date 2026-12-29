<?php
/* Made with Open Code (AI) for the world */
/* ============================================================================
   LOGOUT
   ============================================================================
   Ends the PHP session and returns to the login page.
   ============================================================================ */

require __DIR__ . '/access-guard.php';

require __DIR__ . '/php-auth.php';

$_SESSION = array();

if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}

session_destroy();

header('Location: login.php');
exit;
