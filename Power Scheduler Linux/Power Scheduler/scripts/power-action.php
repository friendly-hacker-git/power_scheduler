<?php
/* Made with Open Code (AI) for the world */
/* ============================================================================
   QUICK ACTION ENDPOINT
   ============================================================================
   Called by the Reboot / Shutdown buttons in the header of the main page.

   Requires:
     - a valid login session
     - a valid CSRF token from the main page

   Returns JSON: { "ok": true|false, "message": "..." }
   ============================================================================ */

require __DIR__ . '/access-guard.php';

require __DIR__ . '/php-auth.php';
php_auth_guard();

require __DIR__ . '/autotranslate/i18n.php';
require __DIR__ . '/lib.php';

header('Content-Type: application/json; charset=utf-8');

function power_json($ok, $message) {
    echo json_encode(array('ok' => $ok, 'message' => $message));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    power_json(false, t('power.failed'));
}

$action = isset($_POST['action']) ? (string)$_POST['action'] : '';
$csrf   = isset($_POST['csrf']) ? (string)$_POST['csrf'] : '';

if ($action !== 'reboot' && $action !== 'shutdown') {
    http_response_code(400);
    power_json(false, t('power.failed'));
}

if (empty($_SESSION['ps_csrf']) || !hash_equals($_SESSION['ps_csrf'], $csrf)) {
    http_response_code(403);
    power_json(false, t('err.csrf'));
}

$result = ps_run_action($action);

if ($result['ok']) {
    ps_log_activity($action, $result['dry'] ? 'dry' : 'ok',
        $result['dry'] ? $result['output'] : t('power.sent.' . $action), 'web');
    $message = t('power.sent.' . $action);
    if ($result['dry']) {
        $message .= ' ' . t('power.dry');
    }
    /* "dry" tells the dashboard that this was ONLY a test run: the big
       "running" modal then stays away (nothing really shuts down). */
    echo json_encode(array('ok' => true, 'message' => $message, 'dry' => (bool)$result['dry']));
    exit;
}

ps_log_activity($action, 'error', $result['output'], 'web');
power_json(false, t('power.failed') . ' ' . $result['output']);
