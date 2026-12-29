<?php
/* Made with Open Code (AI) for the world */
/* ============================================================================
   POWER SCHEDULER - BACKGROUND SCHEDULER
   ============================================================================
   This small daemon is started by "start-server.sh" together with the web
   server. It checks the schedule file every 20 seconds and runs a due reboot
   or shutdown. It must run as root (or as a user allowed to run shutdown /
   reboot) – the same permissions as the web server.

   Manual test run (does not really reboot or shut down):

       POWER_SCHEDULER_DRY_RUN=1 php scripts/scheduler.php --once

   Options:
       --once      check once, then exit (useful for tests / cron)
       --verbose   print every tick to the terminal
   ============================================================================ */

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    exit("This script can only be started from the command line.\n");
}

require __DIR__ . '/lib.php';

set_time_limit(0);
ignore_user_abort(true);

$once    = in_array('--once', $argv, true);
$verbose = in_array('--verbose', $argv, true);

ps_ensure_data();

$isRoot = ps_is_root();
$rootText = $isRoot === null ? 'unknown' : ($isRoot ? 'yes' : 'no');
echo "Power Scheduler started at " . date('Y-m-d H:i:s') . " (timezone: "
   . date_default_timezone_get() . ", root: " . $rootText . ")\n";

if ($isRoot === false) {
    echo "WARNING: This process is not running as root. reboot/shutdown will"
       . " probably fail. Start start-server.sh with sudo.\n";
}

$running = true;

/* Stop cleanly on Ctrl+C / kill when the pcntl extension is available. */
if (function_exists('pcntl_signal') && function_exists('pcntl_async_signals')) {
    pcntl_async_signals(true);
    $stop = function () use (&$running) { $running = false; };
    pcntl_signal(SIGTERM, $stop);
    pcntl_signal(SIGINT, $stop);
}

do {
    ps_write_heartbeat();

    try {
        $handled = ps_process_due();
        if ($verbose && count($handled) > 0) {
            foreach ($handled as $entry) {
                echo date('Y-m-d H:i:s') . ' ' . $entry['action'] . ' '
                   . $entry['outcome'] . ' (' . ps_describe($entry['item']) . ")\n";
            }
        }
    } catch (Throwable $e) {
        fwrite(STDERR, date('Y-m-d H:i:s') . ' scheduler error: ' . $e->getMessage() . "\n");
    }

    if ($once) { break; }
    sleep(20);
} while ($running);

echo "Power Scheduler stopped at " . date('Y-m-d H:i:s') . "\n";
