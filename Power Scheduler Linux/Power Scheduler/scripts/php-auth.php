<?php
/* Made with Open Code (AI) for the world */
/* ============================================================================
   PHP LOGIN GUARD (session based)
   ============================================================================
   Include this file in every page that must be protected.

   - Not logged in  -> redirect to scripts/login.php
   - Logged in      -> normal page access
   - Settings page  -> additionally needs the settings permission of the user
                       (see settings/php-auth-config.php)

   The login users and the settings permission are managed in the settings
   page ("Users" tab). They are stored as plain PHP in
   settings/php-auth-config.php, so the file stays readable and editable by
   hand. Keep that file private.
   ============================================================================ */

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(array(
        'httponly' => true,
        'samesite' => 'Lax',
    ));
    session_start();
}

/* Login page URL, relative to the script that was called.
   Works from the app folder, from scripts/ and from settings/. */
function php_auth_login_url() {
    $dir  = dirname($_SERVER['SCRIPT_NAME']);
    $base = basename($dir);

    if ($base === 'scripts') {
        return $dir . '/login.php';
    }
    if ($base === 'settings') {
        return rtrim(dirname($dir), '/') . '/scripts/login.php';
    }
    return rtrim($dir, '/') . '/scripts/login.php';
}

/* Main app page (index.php), no matter where the current script lives. */
function php_auth_main_url() {
    $dir  = dirname($_SERVER['SCRIPT_NAME']);
    $base = basename($dir);

    if ($base === 'scripts' || $base === 'settings') {
        return rtrim(dirname($dir), '/') . '/index.php';
    }
    return rtrim($dir, '/') . '/index.php';
}

/* Re-read the current users/permissions. This keeps existing sessions in
   sync after the settings page changed the user list:
   - a deleted user is logged out immediately
   - a removed settings permission takes effect on the next request */
function php_auth_refresh_permissions() {
    if (empty($_SESSION['php_auth'])) { return; }

    $file = __DIR__ . '/../settings/php-auth-config.php';
    $AUTH_USERS = array();
    $AUTH_SETTINGS_USERS = array();
    if (is_file($file)) {
        include $file;
    }
    $users = is_array($AUTH_USERS) ? $AUTH_USERS : array();
    $settingsUsers = is_array($AUTH_SETTINGS_USERS) ? $AUTH_SETTINGS_USERS : array();

    $user = isset($_SESSION['php_auth_user']) ? (string)$_SESSION['php_auth_user'] : '';
    if ($user === '' || !isset($users[$user])) {
        $_SESSION = array();
        session_destroy();
        header('Location: ' . php_auth_login_url());
        exit;
    }

    $_SESSION['php_auth_settings'] = isset($settingsUsers[$user])
        || count($users) === 1;
}

/* Normal login guard: every logged-in user may open the page. */

/* Reads the login-bypass flag from the config file ("Access" tab of the
   settings page). true = the whole page opens WITHOUT any login. */
function php_auth_bypass() {
    $AUTH_BYPASS = false;
    if (is_file(__DIR__ . '/../settings/php-auth-config.php')) {
        include __DIR__ . '/../settings/php-auth-config.php';
    }
    return !empty($AUTH_BYPASS);
}

function php_auth_guard() {
    if (php_auth_bypass()) { return; }
    if (empty($_SESSION['php_auth'])) {
        header('Location: ' . php_auth_login_url());
        exit;
    }
    php_auth_refresh_permissions();
}

/* May the logged-in user open the settings page? */
function php_auth_can_settings() {
    if (php_auth_bypass()) { return true; }
    return !empty($_SESSION['php_auth']) && !empty($_SESSION['php_auth_settings']);
}

/* Settings guard: login + settings permission. */
function php_auth_guard_settings() {
    if (php_auth_bypass()) { return; }
    if (empty($_SESSION['php_auth'])) {
        header('Location: ' . php_auth_login_url());
        exit;
    }
    php_auth_refresh_permissions();
    if (empty($_SESSION['php_auth_settings'])) {
        header('Location: ' . php_auth_main_url());
        exit;
    }
}
