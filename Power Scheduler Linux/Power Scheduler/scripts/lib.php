<?php
/* Made with Open Code (AI) for the world */
/* ============================================================================
   POWER SCHEDULER - SHARED LIBRARY
   ============================================================================
   This file is used by the web UI (index.php) and by the background
   scheduler (scripts/scheduler.php). It contains:

     - where the data files live (project root / data/)
     - loading and saving the schedules (JSON, protected by a file lock)
     - next-run calculation and due detection
     - running "reboot" or "shutdown" on this Linux machine
     - the activity log and the scheduler heartbeat

   Only two actions exist: "reboot" and "shutdown".
   ============================================================================ */

/* Seconds a missed schedule may still run (server was busy or just started).
   Older one-time entries are marked as "missed" and removed. */
define('PS_GRACE_SECONDS', 600);

/* How many activity entries are kept in data/activity.json. */
define('PS_ACTIVITY_LIMIT', 200);

/* ------------------------------------------------------------------ */
/*  Time zone                                                          */
/* ------------------------------------------------------------------ */
/*  Schedule times must match the clock of the Linux machine, so the    */
/*  system time zone wins over a PHP default of "UTC". You can override */
/*  it with the environment variable POWER_SCHEDULER_TZ (e.g.           */
/*  POWER_SCHEDULER_TZ=Europe/Berlin).                                  */

function ps_timezone_init() {
    $candidates = array();

    $env = getenv('POWER_SCHEDULER_TZ');
    if (is_string($env) && $env !== '') {
        $candidates[] = $env;
    }

    $system = @file_get_contents('/etc/timezone');
    if (is_string($system) && trim($system) !== '') {
        $candidates[] = trim($system);
    }

    $local = @readlink('/etc/localtime');
    if (is_string($local) && preg_match('#zoneinfo/(.+)$#', $local, $m)) {
        $candidates[] = $m[1];
    }

    $valid = timezone_identifiers_list();
    foreach ($candidates as $tz) {
        if (in_array($tz, $valid, true)) {
            date_default_timezone_set($tz);
            return;
        }
    }
}

ps_timezone_init();

/* ------------------------------------------------------------------ */
/*  Paths                                                              */
/* ------------------------------------------------------------------ */

function ps_data_dir() {
    /* scripts/ -> app folder -> project root -> data/ */
    return dirname(__DIR__, 2) . '/data';
}

function ps_schedule_file() {
    return ps_data_dir() . '/schedules.json';
}

function ps_activity_file() {
    return ps_data_dir() . '/activity.json';
}

function ps_lock_file() {
    return ps_data_dir() . '/scheduler.lock';
}

function ps_heartbeat_file() {
    return ps_data_dir() . '/heartbeat';
}

/* Creates the data folder and the two JSON files on first use. */
function ps_ensure_data() {
    $dir = ps_data_dir();
    if (!is_dir($dir)) {
        @mkdir($dir, 0700, true);
    }

    /* The data folder is private. start-server.sh uses router.php, which
       blocks /data/ for the PHP built-in server; Apache/nginx use this
       .htaccess (or an equivalent rule in the server configuration). */
    $ht = $dir . '/.htaccess';
    if (!file_exists($ht)) {
        @file_put_contents($ht, "# Made with Open Code (AI) for the world\n"
            . "# Never serve the scheduler data files directly.\n"
            . "<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n"
            . "<IfModule !mod_authz_core.c>\n    Order deny,allow\n    Deny from all\n</IfModule>\n");
    }

    if (!file_exists(ps_schedule_file())) {
        ps_write_json(ps_schedule_file(), array('reboot' => array(), 'shutdown' => array()));
    }
    if (!file_exists(ps_activity_file())) {
        ps_write_json(ps_activity_file(), array());
    }
}

/* Small helper: write JSON atomically (temp file + rename). */
function ps_write_json($path, $value) {
    $json = json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    if ($json === false) { return false; }
    $tmp = $path . '.tmp';
    $ok = @file_put_contents($tmp, $json . "\n", LOCK_EX);
    if ($ok === false) { return false; }
    @chmod($tmp, 0600);
    return @rename($tmp, $path);
}

/* Runs a callback while holding the shared scheduler lock. */
function ps_with_lock($callback) {
    ps_ensure_data();
    $fh = @fopen(ps_lock_file(), 'c');
    if (!$fh) {
        throw new RuntimeException('Cannot open the scheduler lock file.');
    }
    @chmod(ps_lock_file(), 0600);
    @flock($fh, LOCK_EX);
    try {
        return $callback();
    } finally {
        @flock($fh, LOCK_UN);
        @fclose($fh);
    }
}

/* ------------------------------------------------------------------ */
/*  Schedules                                                          */
/* ------------------------------------------------------------------ */

/* Returns the complete schedule array, always with both action keys. */
function ps_load_schedules() {
    ps_ensure_data();
    $raw = @file_get_contents(ps_schedule_file());
    $data = $raw !== false ? json_decode($raw, true) : null;
    if (!is_array($data)) { $data = array(); }

    $out = array('reboot' => array(), 'shutdown' => array());
    foreach (array('reboot', 'shutdown') as $action) {
        if (!isset($data[$action]) || !is_array($data[$action])) { continue; }
        foreach ($data[$action] as $item) {
            if (!is_array($item)) { continue; }
            $type = isset($item['type']) && $item['type'] === 'weekly' ? 'weekly' : 'once';
            $time = isset($item['time']) ? (string)$item['time'] : '';
            $date = isset($item['date']) ? (string)$item['date'] : '';
            $days = isset($item['days']) && is_array($item['days']) ? array_values(array_map('intval', $item['days'])) : array();
            $days = array_values(array_filter($days, function ($d) { return $d >= 1 && $d <= 7; }));
            sort($days);

            if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $time)) { continue; }
            if ($type === 'once' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) { continue; }
            if ($type === 'weekly' && count($days) === 0) { continue; }

            $out[$action][] = array(
                'id'       => isset($item['id']) && $item['id'] !== '' ? (string)$item['id'] : ps_new_id($action),
                'type'     => $type,
                'date'     => $type === 'once' ? $date : '',
                'time'     => $time,
                'days'     => $type === 'weekly' ? $days : array(),
                'enabled'  => !isset($item['enabled']) || !empty($item['enabled']),
                'created'  => isset($item['created']) ? (int)$item['created'] : time(),
                'last_run' => isset($item['last_run']) && $item['last_run'] !== '' ? (string)$item['last_run'] : null,
            );
        }
    }
    return $out;
}

function ps_save_schedules($data) {
    return ps_write_json(ps_schedule_file(), $data);
}

function ps_new_id($action) {
    return $action . '_' . bin2hex(random_bytes(8));
}

/* Adds one schedule. Returns the new id or an error message string. */
function ps_add_schedule($action, $type, $date, $time, $days) {
    if (!in_array($action, array('reboot', 'shutdown'), true)) {
        return 'invalid.action';
    }
    if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $time)) {
        return 'invalid.time';
    }

    $type = $type === 'weekly' ? 'weekly' : 'once';
    $date = trim((string)$date);

    if ($type === 'once') {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return 'invalid.date';
        }
        $dt = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $date . ' ' . $time);
        if (!$dt || $dt->format('Y-m-d H:i') !== $date . ' ' . $time) {
            return 'invalid.date';
        }
        if ($dt->getTimestamp() <= time()) {
            return 'invalid.past';
        }
        $days = array();
    } else {
        $date = '';
        $days = is_array($days) ? array_values(array_unique(array_map('intval', $days))) : array();
        $days = array_values(array_filter($days, function ($d) { return $d >= 1 && $d <= 7; }));
        sort($days);
        if (count($days) === 0) {
            return 'invalid.days';
        }
    }

    $saved = ps_with_lock(function () use ($action, $type, $date, $time, $days) {
        $data = ps_load_schedules();
        $data[$action][] = array(
            'id'       => ps_new_id($action),
            'type'     => $type,
            'date'     => $date,
            'time'     => $time,
            'days'     => $days,
            'enabled'  => true,
            'created'  => time(),
            'last_run' => null,
        );
        ps_save_schedules($data);
        return $data[$action][count($data[$action]) - 1]['id'];
    });

    return $saved;
}

function ps_delete_schedule($action, $id) {
    if (!in_array($action, array('reboot', 'shutdown'), true)) { return false; }
    return ps_with_lock(function () use ($action, $id) {
        $data = ps_load_schedules();
        $before = count($data[$action]);
        $data[$action] = array_values(array_filter($data[$action], function ($item) use ($id) {
            return $item['id'] !== $id;
        }));
        if (count($data[$action]) !== $before) {
            ps_save_schedules($data);
            return true;
        }
        return false;
    });
}

function ps_toggle_schedule($action, $id) {
    if (!in_array($action, array('reboot', 'shutdown'), true)) { return false; }
    return ps_with_lock(function () use ($action, $id) {
        $data = ps_load_schedules();
        foreach ($data[$action] as $i => $item) {
            if ($item['id'] === $id) {
                $data[$action][$i]['enabled'] = !$item['enabled'];
                ps_save_schedules($data);
                return true;
            }
        }
        return false;
    });
}

/* Unix timestamp of the next run, or null when disabled/impossible. */
function ps_next_run($item, $now = null) {
    if (empty($item['enabled'])) { return null; }
    if ($now === null) { $now = time(); }

    $time = $item['time'];
    list($hour, $minute) = array_map('intval', explode(':', $time));

    if ($item['type'] === 'once') {
        $dt = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $item['date'] . ' ' . $time);
        return $dt ? $dt->getTimestamp() : null;
    }

    $days = isset($item['days']) && is_array($item['days']) ? $item['days'] : array();
    if (count($days) === 0) { return null; }

    $base = (new DateTimeImmutable())->setTimestamp($now);
    for ($offset = 0; $offset <= 7; $offset++) {
        $candidate = $base->modify('+' . $offset . ' days')->setTime($hour, $minute, 0);
        $weekday = (int)$candidate->format('N'); /* 1 = Monday ... 7 = Sunday */
        if (!in_array($weekday, $days, true)) { continue; }
        if ($candidate->getTimestamp() > $now) {
            return $candidate->getTimestamp();
        }
    }
    return null;
}

/* Is this schedule due right now?
   Returns array('due'=>bool, 'missed'=>bool, 'slot'=>timestamp|null). */
function ps_due_state($item, $now = null) {
    if (empty($item['enabled'])) {
        return array('due' => false, 'missed' => false, 'slot' => null);
    }
    if ($now === null) { $now = time(); }

    $time = $item['time'];
    list($hour, $minute) = array_map('intval', explode(':', $time));

    if ($item['type'] === 'once') {
        $dt = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $item['date'] . ' ' . $time);
        if (!$dt) { return array('due' => false, 'missed' => false, 'slot' => null); }
        $slot = $dt->getTimestamp();
        if ($slot > $now) {
            return array('due' => false, 'missed' => false, 'slot' => $slot);
        }
        if (($now - $slot) <= PS_GRACE_SECONDS) {
            return array('due' => true, 'missed' => false, 'slot' => $slot);
        }
        return array('due' => false, 'missed' => true, 'slot' => $slot);
    }

    $days = isset($item['days']) && is_array($item['days']) ? $item['days'] : array();
    $base = (new DateTimeImmutable())->setTimestamp($now);
    $slotDt = $base->setTime($hour, $minute, 0);
    $weekday = (int)$slotDt->format('N');
    if (!in_array($weekday, $days, true)) {
        return array('due' => false, 'missed' => false, 'slot' => null);
    }

    $slot = $slotDt->getTimestamp();
    if ($slot > $now || ($now - $slot) > PS_GRACE_SECONDS) {
        return array('due' => false, 'missed' => false, 'slot' => $slot);
    }

    /* Do not run the same weekly schedule twice on the same day. */
    $slotDay = date('Y-m-d', $slot);
    if (!empty($item['last_run']) && substr((string)$item['last_run'], 0, 10) === $slotDay) {
        return array('due' => false, 'missed' => false, 'slot' => $slot);
    }

    return array('due' => true, 'missed' => false, 'slot' => $slot);
}

/* ------------------------------------------------------------------ */
/*  Running the power action                                           */
/* ------------------------------------------------------------------ */

/* Candidate commands, tried in order. The first existing binary wins. */
function ps_action_commands($action) {
    if ($action === 'reboot') {
        return array(
            array('/sbin/shutdown', '-r', 'now'),
            array('/usr/sbin/shutdown', '-r', 'now'),
            array('/usr/bin/systemctl', 'reboot'),
            array('/bin/systemctl', 'reboot'),
            array('/sbin/reboot'),
            array('/usr/sbin/reboot'),
        );
    }
    return array(
        array('/sbin/shutdown', '-h', 'now'),
        array('/usr/sbin/shutdown', '-h', 'now'),
        array('/usr/bin/systemctl', 'poweroff'),
        array('/bin/systemctl', 'poweroff'),
        array('/sbin/poweroff'),
        array('/usr/sbin/poweroff'),
    );
}

/* Executes the action with proc_open (no shell, no user input).
   Set POWER_SCHEDULER_DRY_RUN=1 to only log what would happen. */
function ps_run_action($action) {
    $chosen = null;
    foreach (ps_action_commands($action) as $cmd) {
        if (is_executable($cmd[0])) {
            $chosen = $cmd;
            break;
        }
    }

    if ($chosen === null) {
        return array(
            'ok'      => false,
            'dry'     => false,
            'command' => '',
            'output'  => 'No reboot/shutdown command found on this system.',
        );
    }

    /* Write the pending-action marker BEFORE anything else happens: the
       dashboard polls it (scripts/power-status.php) and shows the big
       "running" modal the moment a reboot/shutdown starts – manual quick
       action AND automatic schedule both go through this function, so
       both paths are covered by one marker. Must happen before the
       machine starts going down. */
    @file_put_contents(
        ps_data_dir() . '/pending-power.json',
        json_encode(array('action' => $action, 'ts' => time())),
        LOCK_EX
    );

    $label = implode(' ', $chosen);

    if (getenv('POWER_SCHEDULER_DRY_RUN') === '1') {
        return array(
            'ok'      => true,
            'dry'     => true,
            'command' => $label,
            'output'  => 'DRY RUN - would execute: ' . $label,
        );
    }

    if (!function_exists('proc_open')) {
        return array(
            'ok'      => false,
            'dry'     => false,
            'command' => $label,
            'output'  => 'proc_open() is disabled in this PHP installation.',
        );
    }

    $descriptors = array(
        0 => array('pipe', 'r'),
        1 => array('pipe', 'w'),
        2 => array('pipe', 'w'),
    );
    $pipes = array();
    $process = @proc_open($chosen, $descriptors, $pipes);

    if (!is_resource($process)) {
        return array(
            'ok'      => false,
            'dry'     => false,
            'command' => $label,
            'output'  => 'Could not start the command.',
        );
    }

    fclose($pipes[0]);
    $stdout = stream_get_contents($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $code = proc_close($process);

    $output = trim($stdout . "\n" . $stderr);
    return array(
        'ok'      => $code === 0,
        'dry'     => false,
        'command' => $label,
        'output'  => $output !== '' ? $output : ('Exit code ' . $code),
    );
}

/* Describe a schedule for the activity log (English, technical). */
function ps_describe($item) {
    if ($item['type'] === 'weekly') {
        return 'weekly ' . implode(',', $item['days']) . ' at ' . $item['time'];
    }
    return 'once ' . $item['date'] . ' at ' . $item['time'];
}

/* Processes all due schedules once. Returns the handled entries.
   Safe to call from the web UI and from the scheduler daemon. */
function ps_process_due($now = null) {
    if ($now === null) { $now = time(); }
    $handled = array();

    ps_with_lock(function () use ($now, &$handled) {
        $data = ps_load_schedules();
        $changed = false;

        foreach (array('reboot', 'shutdown') as $action) {
            foreach ($data[$action] as $index => $item) {
                $state = ps_due_state($item, $now);

                if ($state['missed']) {
                    $handled[] = array(
                        'action'  => $action,
                        'item'    => $item,
                        'outcome' => 'missed',
                    );
                    unset($data[$action][$index]);
                    $changed = true;
                    continue;
                }

                if (!$state['due']) { continue; }

                $handled[] = array(
                    'action'  => $action,
                    'item'    => $item,
                    'outcome' => 'due',
                );

                if ($item['type'] === 'once') {
                    unset($data[$action][$index]);
                } else {
                    $data[$action][$index]['last_run'] = date('Y-m-d H:i:s', $now);
                }
                $changed = true;
            }
            $data[$action] = array_values($data[$action]);
        }

        if ($changed) { ps_save_schedules($data); }
    });

    /* Execute AFTER the lock is released, so a long shutdown cannot block
       the UI or the next scheduler tick. */
    foreach ($handled as $entry) {
        $action = $entry['action'];
        $item   = $entry['item'];

        if ($entry['outcome'] === 'missed') {
            ps_log_activity($action, 'missed',
                'Missed ' . ps_describe($item) . ' (more than 10 minutes late).',
                'scheduler');
            continue;
        }

        $result = ps_run_action($action);
        if ($result['ok']) {
            ps_log_activity($action, $result['dry'] ? 'dry' : 'ok',
                ($result['dry'] ? 'Dry run: ' : 'Executed ') . ps_describe($item)
                . ($result['output'] !== '' ? ' - ' . $result['output'] : ''),
                'scheduler');
        } else {
            ps_log_activity($action, 'error',
                'Failed to execute ' . ps_describe($item) . ': ' . $result['output'],
                'scheduler');
        }
    }

    return $handled;
}

/* ------------------------------------------------------------------ */
/*  Activity log                                                       */
/* ------------------------------------------------------------------ */

function ps_load_activity($limit = 20, $action = null) {
    ps_ensure_data();
    $raw = @file_get_contents(ps_activity_file());
    $data = $raw !== false ? json_decode($raw, true) : null;
    if (!is_array($data)) { $data = array(); }

    $out = array();
    for ($i = count($data) - 1; $i >= 0; $i--) {
        $entry = $data[$i];
        if (!is_array($entry)) { continue; }
        if ($action !== null && isset($entry['action']) && $entry['action'] !== $action) {
            continue;
        }
        $out[] = $entry;
        if (count($out) >= $limit) { break; }
    }
    return $out;
}

function ps_log_activity($action, $status, $message, $source = 'web') {
    ps_with_lock(function () use ($action, $status, $message, $source) {
        $data = array();
        $raw = @file_get_contents(ps_activity_file());
        $decoded = $raw !== false ? json_decode($raw, true) : null;
        if (is_array($decoded)) { $data = $decoded; }

        $data[] = array(
            'ts'      => time(),
            'action'  => $action,
            'status'  => $status,
            'source'  => $source,
            'message' => $message,
        );
        if (count($data) > PS_ACTIVITY_LIMIT) {
            $data = array_slice($data, -PS_ACTIVITY_LIMIT);
        }
        ps_write_json(ps_activity_file(), $data);
    });
}

/* ------------------------------------------------------------------ */
/*  Scheduler heartbeat + process information                          */
/* ------------------------------------------------------------------ */

function ps_write_heartbeat() {
    ps_ensure_data();
    @file_put_contents(ps_heartbeat_file(), (string)time(), LOCK_EX);
    @chmod(ps_heartbeat_file(), 0600);
}

function ps_scheduler_alive($maxAge = 60) {
    $file = ps_heartbeat_file();
    if (!file_exists($file)) { return false; }
    $last = (int)@file_get_contents($file);
    return $last > 0 && (time() - $last) <= $maxAge;
}

/* true / false, or null when PHP has no posix extension. */
function ps_is_root() {
    if (function_exists('posix_geteuid')) {
        return posix_geteuid() === 0;
    }
    return null;
}
