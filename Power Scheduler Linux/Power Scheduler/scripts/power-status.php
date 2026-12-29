<?php
/* Made with Open Code (AI) for the world */
/* ============================================================================
   POWER-STATUS (Power Scheduler)
   ============================================================================
   Small JSON endpoint for the dashboard: it reports whether a reboot or
   shutdown has just been triggered (manual quick action OR automatic
   schedule – both write data/pending-power.json inside ps_run_action()
   BEFORE the machine goes down).

   Call:   power-status.php          (GET, needs a logged-in session)
   Answer: {"pending":false}
        or {"pending":true,"action":"reboot","ts":1795000000}

   A marker counts as pending for 15 minutes after it was written; older
   markers are ignored (the machine is back long before that).
   ============================================================================ */

require __DIR__ . '/php-auth.php';
php_auth_guard();

require __DIR__ . '/lib.php';

header('Content-Type: application/json; charset=utf-8');

$pending = false;
$action  = '';
$ts      = 0;

$markerFile = ps_data_dir() . '/pending-power.json';
if (is_file($markerFile)) {
    $marker = json_decode((string)@file_get_contents($markerFile), true);
    if (is_array($marker)
        && isset($marker['action'], $marker['ts'])
        && in_array($marker['action'], array('reboot', 'shutdown'), true)
        && (time() - (int)$marker['ts']) <= 900) {
        $pending = true;
        $action  = (string)$marker['action'];
        $ts      = (int)$marker['ts'];
    }
}

echo json_encode(array(
    'pending' => $pending,
    'action'  => $action,
    'ts'      => $ts,
));
