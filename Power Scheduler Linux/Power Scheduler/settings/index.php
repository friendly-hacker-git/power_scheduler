<?php
/* Made with Open Code (AI) for the world */
/* ============================================================================
   SETTINGS  (Power Scheduler)
   ============================================================================
   Only users with settings permission may open this page (see
   settings/php-auth-config.php, managed in the "Users" tab).

   Tabs:
     - Users       : login accounts + who may open the settings
     - Server      : network port of the built-in PHP server
     - Access      : switch the web UI between "public" (all interfaces)
                     and "local only" (localhost / 127.0.0.1)
     - Translation : automatic UI translation service

   The page reads the current values from the config files and writes them
   back when you press "Save". The config files are plain PHP, so they stay
   readable and editable by hand.
   ============================================================================ */

/* Access guard FIRST: enforces the "local only" setting ("Access" tab)
   on every request, also under Apache. */
require __DIR__ . '/../scripts/access-guard.php';

require __DIR__ . '/../scripts/php-auth.php';
php_auth_guard_settings();

require __DIR__ . '/../scripts/autotranslate/i18n.php';
require __DIR__ . '/../scripts/lib.php';

/* ------------------------------------------------------------------ */
/*  Helpers                                                            */
/* ------------------------------------------------------------------ */

/* Builds the printed PHP file for the TRANSLATION settings. */
function render_translation_php($engine, $url) {
    $out  = "<?php\n";
    $out .= "/* ============================================================================\n";
    $out .= "   Made with Open Code (AI) for the world\n";
    $out .= "   TRANSLATION ENGINE CONFIG - written by the settings page (settings/index.php)\n";
    $out .= "   ============================================================================ */\n";
    $out .= "/* \$TRANSLATION_ENGINE decides which service translates the UI texts:\n";
    $out .= "      'auto'            -> LibreTranslate if reachable, otherwise\n";
    $out .= "                           MyMemory, then Google Cloud Translate\n";
    $out .= "      'mymemory'        -> always MyMemory (free web service)\n";
    $out .= "      'libretranslate'  -> always the own LibreTranslate server\n";
    $out .= "                           (\$LIBRETRANSLATE_URL)\n";
    $out .= "      'google'          -> always Google Cloud Translate\n";
    $out .= "      'none'            -> no translation (always English)\n";
    $out .= " */\n\n";
    $out .= "\$TRANSLATION_ENGINE = " . var_export($engine, true) . ";\n";
    $out .= "\n";
    $out .= "\$LIBRETRANSLATE_URL = " . var_export($url, true) . ";\n";
    return $out;
}

/* Paths of the config files. */
function auth_config_path() {
    return __DIR__ . '/php-auth-config.php';
}
function server_config_path() {
    return __DIR__ . '/server-config.php';
}

/* Reads the current users and settings permissions. */
function load_auth_config() {
    $AUTH_USERS = array();
    $AUTH_SETTINGS_USERS = array();
    if (is_file(auth_config_path())) {
        include auth_config_path();
    }
    $users = is_array($AUTH_USERS) ? $AUTH_USERS : array();
    $settingsUsers = is_array($AUTH_SETTINGS_USERS) ? $AUTH_SETTINGS_USERS : array();
    return array($users, $settingsUsers);
}

/* Builds the printed PHP file for the USER settings. */
function render_auth_php($users, $settingsUsers, $bypass) {
    $out  = "<?php\n";
    $out .= "/* Made with Open Code (AI) for the world */\n";
    $out .= "/* ============================================================================\n";
    $out .= "   LOGIN CREDENTIALS (written by the settings page, \"Users\" tab)\n";
    $out .= "   ============================================================================\n";
    $out .= "   \$AUTH_USERS          USERNAME => PASSWORD\n";
    $out .= "   \$AUTH_SETTINGS_USERS users who may open the settings page\n";
    $out .= "   ============================================================================ */\n\n";
    $out .= "\$AUTH_USERS = " . var_export($users, true) . ";\n\n";
    $out .= "\$AUTH_SETTINGS_USERS = " . var_export($settingsUsers, true) . ";\n\n";
    $out .= "/* Login shown (false, default) or bypassed (true = the whole page\n";
    $out .= "   opens without any login - \"Access\" tab). */\n";
    $out .= "\$AUTH_BYPASS = " . (!empty($bypass) ? 'true' : 'false') . ";\n";
    return $out;
}

/* Reads the saved port of the built-in PHP server. */
/* Reads the login-bypass flag (true = page opens without any login). */
function load_login_bypass() {
    $AUTH_BYPASS = false;
    if (is_file(auth_config_path())) {
        include auth_config_path();
    }
    return !empty($AUTH_BYPASS);
}

function load_server_port() {
    $SERVER_PORT = 8085;
    if (is_file(server_config_path())) {
        include server_config_path();
    }
    $port = (int)$SERVER_PORT;
    return ($port >= 1 && $port <= 65535) ? $port : 8085;
}

/* Builds the printed PHP file for the SERVER settings. */
function render_server_php($port, $access, $duration) {
    $out  = "<?php\n";
    $out .= "/* Made with Open Code (AI) for the world */\n";
    $out .= "/* ============================================================================\n";
    $out .= "   SERVER SETTINGS (written by the settings page, \"Server\"/\"Access\" tab)\n";
    $out .= "   ============================================================================\n";
    $out .= "   The start-server.sh supervisor reads these values and restarts the\n";
    $out .= "   built-in PHP server when this file changes:\n";
    $out .= "     \$SERVER_PORT   - port of the built-in PHP server\n";
    $out .= "     \$SERVER_ACCESS - 'public' = all interfaces, 'local' = localhost only\n";
    $out .= "   The DASHBOARD reads this value for its reboot countdown:\n";
    $out .= "     \$REBOOT_DURATION - seconds until the page reloads to the login\n";
    $out .= "                       screen after a confirmed reboot (\"Reboot\n";
    $out .= "                       duration\" field on the Server tab)\n";
    $out .= "   ============================================================================ */\n\n";
    $out .= "\$SERVER_PORT = " . (int)$port . ";\n";
    $out .= "\$SERVER_ACCESS = " . ($access === 'local' ? "'local'" : "'public'") . ";\n\n";
    $out .= "/* Reboot duration in SECONDS (default: 300 = 5 minutes). */\n";
    $out .= "\$REBOOT_DURATION = " . (int)$duration . ";\n";
    return $out;
}

/* Reads the saved access mode of the web UI: 'public' or 'local'. */
function load_server_access() {
    $SERVER_ACCESS = 'public';
    if (is_file(server_config_path())) {
        include server_config_path();
    }
    return $SERVER_ACCESS === 'local' ? 'local' : 'public';
}

/* Reads the saved reboot duration in SECONDS (default: 300 = 5 minutes). */
function load_reboot_duration() {
    $REBOOT_DURATION = 300;
    if (is_file(server_config_path())) {
        include server_config_path();
    }
    $dur = (int)$REBOOT_DURATION;
    return ($dur >= 30 && $dur <= 86400) ? $dur : 300;
}

/* Is this port free? The currently used port is always accepted. */
function port_is_available($port) {
    $current = isset($_SERVER['SERVER_PORT']) ? (int)$_SERVER['SERVER_PORT'] : 0;
    if ($port === $current) { return true; }

    $errno = 0;
    $errstr = '';
    $socket = @stream_socket_server('tcp://0.0.0.0:' . $port, $errno, $errstr);
    if ($socket === false) { return false; }
    fclose($socket);
    return true;
}

/* Can this PHP process bind ports below 1024? */
function settings_is_root() {
    if (function_exists('posix_geteuid')) {
        return posix_geteuid() === 0;
    }
    return null;
}

/* Address that opens this settings page on the new port. */
function settings_url_for_port($port) {
    $host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';
    $hostname = $host;
    if (preg_match('/^\[(.+)\](?::\d+)?$/', $host, $m)) {
        $hostname = '[' . $m[1] . ']';
    } elseif (preg_match('/^([^:]+)(?::\d+)?$/', $host, $m)) {
        $hostname = $m[1];
    }

    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $scheme = $https ? 'https' : 'http';
    $portPart = '';
    if (($scheme === 'http' && $port !== 80) || ($scheme === 'https' && $port !== 443)) {
        $portPart = ':' . $port;
    }

    $path = isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '/';
    return $scheme . '://' . $hostname . $portPart . $path . '?tab=server&saved=1';
}

/* Saves text to a file. Returns an error message or '' on success.    */
function save_file($path, $content) {
    if (!is_writable($path) && !is_writable(dirname($path))) {
        return 'The file is not writable: ' . basename($path)
             . ' (check file permissions / chmod).';
    }
    $ok = @file_put_contents($path, $content, LOCK_EX);
    if ($ok === false) {
        return 'Could not write the file: ' . basename($path);
    }
    return '';
}

/* ------------------------------------------------------------------ */
/*  Handle POST (write the config file)                                */
/* ------------------------------------------------------------------ */

$msg = '';
$msgType = '';
$restartUrl = '';
$formTab = 'users';

/* CSRF token for every settings form (same session key as the main page). */
if (empty($_SESSION['ps_csrf'])) {
    $_SESSION['ps_csrf'] = bin2hex(random_bytes(16));
}
$csrf = $_SESSION['ps_csrf'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf']) || !hash_equals($csrf, (string)$_POST['csrf'])) {
        $msg = t('err.csrf');
        $msgType = 'error';
        $action = '';
    } else {
        $action = isset($_POST['action']) ? $_POST['action'] : '';
    }

    if ($action === 'save_users') {
        $formTab = 'users';
        list($oldUsers, $oldSettingsUsers) = load_auth_config();

        $names     = isset($_POST['user_name']) && is_array($_POST['user_name']) ? $_POST['user_name'] : array();
        $passwords = isset($_POST['user_pass']) && is_array($_POST['user_pass']) ? $_POST['user_pass'] : array();
        $allowed   = isset($_POST['user_settings']) && is_array($_POST['user_settings']) ? $_POST['user_settings'] : array();

        $newUsers = array();
        $newSettingsUsers = array();
        $error = '';
        $seen = array();

        foreach ($names as $i => $rawName) {
            $name = trim((string)$rawName);
            $pass = isset($passwords[$i]) ? (string)$passwords[$i] : '';

            if ($name === '') {
                $error = t('err.user.empty');
                break;
            }
            if (isset($seen[$name])) {
                $error = t('err.user.duplicate');
                break;
            }
            $seen[$name] = true;

            /* An empty password on an existing row keeps the old password. */
            if ($pass === '' && isset($oldUsers[$name])) {
                $pass = (string)$oldUsers[$name];
            }
            if ($pass === '') {
                $error = t('err.user.password');
                break;
            }

            $newUsers[$name] = $pass;
            if (in_array($name, $allowed, true)) {
                $newSettingsUsers[$name] = 1;
            }
        }

        if ($error === '' && count($newUsers) === 0) {
            $error = t('err.user.empty');
        }
        if ($error === '' && count($newUsers) === 1) {
            /* The only user always keeps settings access. */
            $only = key($newUsers);
            $newSettingsUsers = array($only => 1);
        }
        if ($error === '' && count($newSettingsUsers) === 0) {
            $error = t('err.user.settings');
        }

        if ($error !== '') {
            $msg = $error;
            $msgType = 'error';
        } else {
            $err = save_file(auth_config_path(), render_auth_php($newUsers, $newSettingsUsers, load_login_bypass()));
            if ($err !== '') {
                $msg = $err;
                $msgType = 'error';
            } else {
                $msg = t('msg.users_saved');
                $msgType = 'ok';
            }
        }
    }

    if ($action === 'save_server') {
        $formTab = 'server';
        $rawPort = isset($_POST['server_port']) ? trim((string)$_POST['server_port']) : '';
        $newPort = preg_match('/^\d{1,5}$/', $rawPort) ? (int)$rawPort : 0;
        $currentPort = load_server_port();

        /* Reboot duration in minutes + seconds (for the dashboard's reboot
           countdown). Invalid or too small values fall back to 5 minutes. */
        $rawMin = isset($_POST['reboot_minutes']) ? trim((string)$_POST['reboot_minutes']) : '';
        $rawSec = isset($_POST['reboot_seconds']) ? trim((string)$_POST['reboot_seconds']) : '';
        $durMin = preg_match('/^\d{1,3}$/', $rawMin) ? (int)$rawMin : -1;
        $durSec = preg_match('/^\d{1,2}$/', $rawSec) ? (int)$rawSec : -1;
        $newDur = ($durMin < 0 || $durSec < 0 || $durSec > 59) ? -1 : $durMin * 60 + $durSec;
        $currentDur = load_reboot_duration();
        if ($newDur >= 0 && $newDur < 30) { $newDur = -1; }
        $error = '';

        if ($newPort < 1 || $newPort > 65535) {
            $error = t('err.port.range');
        } elseif ($newDur < 0) {
            $error = t('err.reboot.duration');
        } elseif ($newPort !== $currentPort && !port_is_available($newPort)) {
            $error = t('err.port.used');
        } elseif ($newPort !== $currentPort && $newPort < 1024 && settings_is_root() === false) {
            $error = t('err.port.root');
        }

        if ($error !== '') {
            $msg = $error;
            $msgType = 'error';
        } elseif ($newPort === $currentPort && $newDur === $currentDur) {
            $msg = t('msg.server_unchanged');
            $msgType = 'ok';
        } else {
            $err = save_file(server_config_path(), render_server_php($newPort, load_server_access(), $newDur >= 30 ? $newDur : $currentDur));
            if ($err !== '') {
                $msg = $err;
                $msgType = 'error';
            } else {
                $restartUrl = settings_url_for_port($newPort);
                $msg = t('msg.server_saved');
                $msgType = 'ok';

                /* The supervisor watches this file and restarts the PHP
                   server. Write it after the response was sent. */
                $restartFile = dirname(__DIR__, 2) . '/data/restart-request';
                register_shutdown_function(function () use ($restartFile) {
                    $dir = dirname($restartFile);
                    if (!is_dir($dir)) { @mkdir($dir, 0770, true); }
                    @file_put_contents($restartFile, (string)time(), LOCK_EX);
                });
            }
        }
    }

    if ($action === 'save_access') {
        $formTab = 'access';
        $newAccess = isset($_POST['access_mode']) && $_POST['access_mode'] === 'local'
            ? 'local' : 'public';
        $currentAccess = load_server_access();
        /* Login bypass belongs to this form as well (radios "Login
           shown / bypassed"). Users stay as they are. */
        $newBypass = isset($_POST['login_mode']) && $_POST['login_mode'] === 'bypass';
        $currentBypass = load_login_bypass();

        $error = '';

        if ($newAccess !== $currentAccess) {
            /* Port + reboot duration stay as they are; only the access
               mode is rewritten. */
            $err = save_file(server_config_path(),
                             render_server_php(load_server_port(), $newAccess, load_reboot_duration()));
            if ($err !== '') { $error = $err; }
        }

        if ($error === '' && $newBypass !== $currentBypass) {
            list($users0, $settingsUsers0) = load_auth_config();
            $err = save_file(auth_config_path(),
                render_auth_php($users0, $settingsUsers0, $newBypass));
            if ($err !== '') { $error = $err; }
        }

        if ($error !== '') {
            $msg = $error;
            $msgType = 'error';
        } elseif ($newAccess === $currentAccess && $newBypass === $currentBypass) {
            $msg = t('msg.access_unchanged');
            $msgType = 'ok';
        } else {
            $msg = t('msg.access_saved');
            $msgType = 'ok';

            /* The supervisor rebinds the built-in PHP server to
               127.0.0.1 (local) or 0.0.0.0 (public) when the ACCESS mode
               changed. Under Apache the access guard in
               scripts/access-guard.php enforces the setting instead. */
            if ($newAccess !== $currentAccess) {
                $restartFile = dirname(__DIR__, 2) . '/data/restart-request';
                register_shutdown_function(function () use ($restartFile) {
                    $dir = dirname($restartFile);
                    if (!is_dir($dir)) { @mkdir($dir, 0770, true); }
                    @file_put_contents($restartFile, (string)time(), LOCK_EX);
                });
            }
        }
    }

    if ($action === 'save_translation') {
        $formTab = 'translation';
        $engine = isset($_POST['translation_engine']) ? $_POST['translation_engine'] : '';
        if (!in_array($engine, array('auto', 'none', 'mymemory', 'libretranslate', 'google'), true)) {
            $engine = 'auto';
        }

        $url = isset($_POST['libretranslate_url']) ? trim($_POST['libretranslate_url']) : '';

        /* "Only LibreTranslate" needs a server address. If it is empty,
           the current server (this page) with port 5000 is used. */
        if ($engine === 'libretranslate' && $url === '') {
            $url = i18n_default_lt_url();
        }
        /* Add the missing "http://" so the address always works. */
        if ($url !== '' && stripos($url, '://') === false) {
            $url = 'http://' . $url;
        }

        /* Invalidate the LibreTranslate availability check (session cache). */
        if (session_status() === PHP_SESSION_NONE) { session_start(); }
        unset($_SESSION['i18n_lt_ok']);

        $err = save_file(__DIR__ . '/translation-config.php', render_translation_php($engine, $url));
        if ($err !== '') {
            $msg = $err;
            $msgType = 'error';
        } else {
            /* The engine config is cached per request. Reload it NOW so the
               page below immediately shows the freshly saved engine. */
            i18n_translation_config(true);
            $msg = t('msg.translation_saved');
            $msgType = 'ok';
        }
    }
}

$tab = isset($_GET['tab']) ? (string)$_GET['tab'] : $formTab;
if (!in_array($tab, array('users', 'server', 'access', 'translation'), true)) {
    $tab = 'users';
}

/* ------------------------------------------------------------------ */
/*  Load the current values for display                                */
/* ------------------------------------------------------------------ */

$trCfg    = i18n_translation_config();
$trEngine = $trCfg['engine'];
$trUrl    = $trCfg['url'];

/* Status of the translation engine for the status bar above the URL field:
   which service is used right now (or the error state). */
$trStatus   = i18n_service_status();
$trServices = array(
    'libretranslate' => t('tr.service.libre'),
    'mymemory'       => t('tr.service.mymemory'),
    'google'         => t('tr.service.google'),
);
/* Reachability of each single service (session-cached) - the JavaScript
   uses it to update the status bar live when another radio is chosen. */
$trReach = array();
foreach (array('libretranslate', 'mymemory', 'google') as $svc) {
    $trReach[$svc] = i18n_service_reachable($svc);
}

/* ----- Users / server values for the three tabs ----- */
list($authUsers, $authSettingsUsers) = load_auth_config();
$serverPort = load_server_port();
$serverAccess = load_server_access();
$serverIsRoot = settings_is_root();
$rebootDuration = load_reboot_duration();
$rebootMin = (int)floor($rebootDuration / 60);
$rebootSec = $rebootDuration % 60;

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && isset($_GET['saved'])) {
    $msg = t('msg.server_saved');
    $msgType = 'ok';
    $tab = 'server';
}

/* Translated texts for the JavaScript tab logic. */
$js_settings = array(
    'userNeedOne'     => t('err.user.empty'),
    'restartUrl'      => $restartUrl,
);

/* Translated texts for the JavaScript part (status bar). */
$js_i18n = array(
    'trStatusNone'      => t('tr.status.none'),
    'trStatusError'     => t('tr.status.error'),
    'trStatusAuto'      => t('tr.status.auto'),
    'trStatusReachable' => t('tr.status.reachable'),
    'trReach'           => $trReach,
    'trServices'        => $trServices,
);
?>
<!DOCTYPE html>
<!-- Made with Open Code (AI) for the world -->
<html lang="<?php echo i18n_html_lang(); ?>" data-theme="dark">
<head>
  <meta charset="UTF-8">
  <base />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?php echo t('page.settings.title'); ?></title>

  <!-- Applies the saved color scheme BEFORE the page is drawn (prevents a quick
       flash of the wrong color). Without a saved choice the browser default applies; the fallback stays "dark". -->
  <script type="text/javascript">
    (function(){
      var theme = localStorage.getItem('theme');
      if (!theme) {
        theme = (window.matchMedia && window.matchMedia('(prefers-color-scheme: light)').matches) ? 'light' : 'dark';
      }
      document.documentElement.setAttribute('data-theme', theme);
    })();
  </script>

  <!-- Favicon block -->

  <!-- Website favicon and icon for website links via ".lnk" file (16x16 pixels, icon format) -->
  <link rel="shortcut icon" href="../../systemdata/images/Favicon/favicon.ico">

  <!-- Further favicon file (32x32 pixels, PNG format) -->
  <link rel="icon" type="image/png" href="../../systemdata/images/Favicon/favicon.png" sizes="32x32">

  <!-- Further, larger favicon file -->
  <link rel="icon" type="image/png" href="../../systemdata/images/Favicon/favicon128.png" sizes="128x128">

  <!-- Further, even larger favicon file -->
  <link rel="icon" type="image/png" href="../../systemdata/images/Favicon/favicon192.png" sizes="192x192">

  <!-- Icon for Apple devices, WhatsApp links, Instagram links, etc. -->
  <link rel="apple-touch-icon" sizes="180x180" href="../../systemdata/images/Favicon/apple-touch-icon.png">

  <!-- Tile colour (background colour) in the Windows menu when the page is linked there -->
  <meta name="msapplication-TileColor" content="#000000">

  <!-- Icon for linking the page in the Windows start menu (tile icon) -->
  <meta name="msapplication-TileImage" content="../../systemdata/images/Favicon/mstile-144x144.png">

  <!-- Icon for other Windows details -->
  <meta name="msapplication-square150x150logo" content="../../systemdata/images/Favicon/mstile-150x150.png">

  <!-- Colour for the browser search bar etc. (preferred for mobile browsers) -->
  <meta name="theme-color" content="#000000">

  <!-- Colour for browsers as above, but specifically for Internet Explorer on Windows Phones -->
  <meta name="msapplication-navbutton-color" content="#000000">

  <!-- Whether browsers (e.g. Chrome on a phone) may add the page to the home screen as a web app -->
  <meta name="mobile-web-app-capable" content="yes">

  <!-- End favicon block -->

  <!-- CSS stuff -->
  <link rel="stylesheet" href="../../systemdata/css/base.layout.css?v=7" type="text/css" media="all" />
  <!-- Settings page styles live in systemdata/css/settings.css (see base.layout.css import) -->
</head>

<body class="no-js tmpl-index html-default layout-1col_3 lang-<?php echo i18n_html_lang(); ?> page-settings">

  <script type="text/javascript">document.body.className=(document.body.className.replace(/(\s|^)no-js(\s|$)/, '$1$2') + ' js').replace(/^\s+|\s+$/g, "");</script>
  <a id="top" class="skiplink-anchor"></a>

  <noscript class="jswarn-global jsremove">
    <div>
      <strong><?php echo t('noscript.1'); ?></strong><br /><?php echo t('noscript.2'); ?>
    </div>
  </noscript>

  <div class="ym-column">
  <div class="ym-col3" role="main">
  <div class="ym-cbox ym-clearfix">
  <div class="ym-contain-fl">
    <a id="content" name="content" class="skiplink-anchor"></a>

    <!-- Header: centered title, back left, gear + theme switch on the right. -->
    <header class="page-header status-header">
      <div class="header-left">
        <a href="../" class="logout-btn back-btn" title="<?php echo t('header.back'); ?>">&larr; <?php echo t('header.back'); ?></a>
        <a href="../scripts/logout.php" class="logout-btn" title="<?php echo t('header.logout'); ?>"><?php echo t('header.logout'); ?></a>
      </div>
      <h1 class="page-title status-title"><?php echo t('page.settings.title'); ?></h1>
      <div class="header-actions">
        <a href="../index.php" class="theme-toggle settings-btn" aria-label="<?php echo t('header.settings.title'); ?>" title="<?php echo t('header.settings.title'); ?>">
          <img class="theme-icon" src="../../systemdata/images/Buttons_etc/gear.svg" alt="" />
        </a>
        <button type="button" id="theme-toggle" class="theme-toggle" aria-label="<?php echo t('header.theme'); ?>">
          <img class="theme-icon theme-moon" src="../../systemdata/images/Buttons_etc/moon.svg" alt="" />
          <img class="theme-icon theme-sun"  src="../../systemdata/images/Buttons_etc/sun.svg"  alt="" />
        </button>
      </div>
    </header>

    <div class="item-page settings-page">

      <?php if ($msg !== '') { ?>
        <div class="notice <?php echo $msgType; ?>"><?php echo htmlspecialchars($msg, ENT_QUOTES, 'UTF-8'); ?></div>
      <?php } ?>

      <?php if ($restartUrl !== '') { ?>
        <div class="notice ok">
          <a href="<?php echo htmlspecialchars($restartUrl, ENT_QUOTES, 'UTF-8'); ?>"><?php echo t('server.open_new'); ?></a>
        </div>
      <?php } ?>

      <nav class="sett-tabs" role="tablist" aria-label="<?php echo t('page.settings.title'); ?>">
        <button type="button" class="sett-tab <?php echo $tab === 'users' ? 'is-active' : ''; ?>" data-sett-tab="users" role="tab" aria-selected="<?php echo $tab === 'users' ? 'true' : 'false'; ?>"><?php echo t('sett.tab.users'); ?></button>
        <button type="button" class="sett-tab <?php echo $tab === 'server' ? 'is-active' : ''; ?>" data-sett-tab="server" role="tab" aria-selected="<?php echo $tab === 'server' ? 'true' : 'false'; ?>"><?php echo t('sett.tab.server'); ?></button>
        <button type="button" class="sett-tab <?php echo $tab === 'access' ? 'is-active' : ''; ?>" data-sett-tab="access" role="tab" aria-selected="<?php echo $tab === 'access' ? 'true' : 'false'; ?>"><?php echo t('sett.tab.access'); ?></button>
        <button type="button" class="sett-tab <?php echo $tab === 'translation' ? 'is-active' : ''; ?>" data-sett-tab="translation" role="tab" aria-selected="<?php echo $tab === 'translation' ? 'true' : 'false'; ?>"><?php echo t('sett.tab.translation'); ?></button>
      </nav>

      <!-- ============================ USERS ============================ -->
      <section class="sett-panel <?php echo $tab === 'users' ? 'is-active' : ''; ?>" data-sett-panel="users">
        <form method="post" action="index.php?tab=users" id="users-form">
          <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8'); ?>" />
          <input type="hidden" name="action" value="save_users" />

          <div class="sett-list" id="user-list">
            <?php foreach ($authUsers as $name => $pass) {
                $canSettings = isset($authSettingsUsers[$name]) || count($authUsers) === 1;
            ?>
            <div class="sett-row" data-user-row>
              <div class="sett-row-head">
                <span class="row-title" data-user-title><?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?></span>
                <div class="row-actions">
                  <button type="button" class="icon-btn danger js-del-user" title="<?php echo t('user.delete'); ?>" <?php echo count($authUsers) === 1 ? 'disabled' : ''; ?>>
                    <img class="icon-delete" src="../../systemdata/images/Buttons_etc/trash.svg" alt="<?php echo t('user.delete'); ?>" />
                  </button>
                </div>
              </div>
              <div class="sett-row-body">
                <div class="field-grid">
                  <div class="field">
                    <label><?php echo t('user.name'); ?></label>
                    <input type="text" name="user_name[]" value="<?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?>" autocomplete="off" />
                  </div>
                  <div class="field">
                    <label><?php echo t('user.password'); ?></label>
                    <input type="password" name="user_pass[]" value="" placeholder="<?php echo t('user.password.keep'); ?>" autocomplete="new-password" />
                  </div>
                </div>
                <div class="field-check">
                  <input type="checkbox" class="js-settings-check" name="user_settings[]" id="us-<?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?>" value="<?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $canSettings ? 'checked' : ''; ?> <?php echo count($authUsers) === 1 ? 'disabled' : ''; ?> />
                  <label for="us-<?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?>"><?php echo t('user.settings'); ?></label>
                </div>
              </div>
            </div>
            <?php } ?>
          </div>

          <button type="button" class="add-row" id="add-user" title="<?php echo t('user.add'); ?>">+</button>
          <p class="sett-hint"><?php echo t('user.hint'); ?></p>

          <div class="save-bar">
            <input type="submit" value="<?php echo t('btn.save.users'); ?>" />
          </div>
        </form>
      </section>

      <!-- ============================ SERVER ============================ -->
      <section class="sett-panel <?php echo $tab === 'server' ? 'is-active' : ''; ?>" data-sett-panel="server">
        <form method="post" action="index.php?tab=server" id="server-form">
          <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8'); ?>" />
          <input type="hidden" name="action" value="save_server" />

          <div class="sett-list">
            <div class="sett-row">
              <div class="sett-row-body">
                <div class="sett-subtitle-row">
                  <label class="sett-subtitle" for="server-port"><?php echo t('server.port'); ?></label>
                </div>
                <p class="sett-hint"><?php echo t('server.port.desc'); ?></p>
                <div class="field">
                  <label for="server-port"><?php echo t('server.port'); ?></label>
                  <input type="number" id="server-port" name="server_port" min="1" max="65535" value="<?php echo (int)$serverPort; ?>" />
                </div>
                <p class="sett-hint"><?php echo t('server.port.restart'); ?></p>

                <div class="sett-subtitle-row">
                  <label class="sett-subtitle" for="reboot-minutes"><?php echo t('server.reboot.duration'); ?></label>
                </div>
                <p class="sett-hint"><?php echo t('server.reboot.desc'); ?></p>
                <div class="field-grid">
                  <div class="field">
                    <label for="reboot-minutes"><?php echo t('server.reboot.minutes'); ?></label>
                    <input type="number" id="reboot-minutes" name="reboot_minutes" min="0" max="600" value="<?php echo (int)$rebootMin; ?>" />
                  </div>
                  <div class="field">
                    <label for="reboot-seconds"><?php echo t('server.reboot.seconds'); ?></label>
                    <input type="number" id="reboot-seconds" name="reboot_seconds" min="0" max="59" value="<?php echo (int)$rebootSec; ?>" />
                  </div>
                </div>
                <p class="sett-hint"><?php echo t('server.reboot.note'); ?></p>
                <p class="sett-hint">
                  <?php echo t('server.port.admin'); ?>:
                  <?php
                  if ($serverIsRoot === true) {
                      echo t('server.root.yes');
                  } elseif ($serverIsRoot === false) {
                      echo t('server.root.no');
                  } else {
                      echo t('server.root.unknown');
                  }
                  ?>
                </p>
              </div>
            </div>
          </div>

          <div class="save-bar">
            <input type="submit" value="<?php echo t('btn.save.server'); ?>" />
          </div>
        </form>
      </section>

      <!-- ============================ ACCESS ============================ -->
      <section class="sett-panel <?php echo $tab === 'access' ? 'is-active' : ''; ?>" data-sett-panel="access">
        <form method="post" action="index.php?tab=access" id="access-form">
          <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8'); ?>" />
          <input type="hidden" name="action" value="save_access" />

          <div class="sett-list">
            <div class="sett-row">
              <div class="sett-row-body">
                <div class="sett-subtitle-row">
                  <label class="sett-subtitle"><?php echo t('access.title'); ?></label>
                </div>
                <p class="sett-hint"><?php echo t('access.intro'); ?></p>

                <label class="tr-radio">
                  <span>
                    <input type="radio" name="access_mode" value="public" <?php echo $serverAccess === 'public' ? 'checked' : ''; ?> />
                    <?php echo t('access.public.label'); ?>
                  </span>
                  <span class="tr-desc"><?php echo t('access.public.desc'); ?></span>
                </label>

                <label class="tr-radio">
                  <span>
                    <input type="radio" name="access_mode" value="local" <?php echo $serverAccess === 'local' ? 'checked' : ''; ?> />
                    <?php echo t('access.local.label'); ?>
                  </span>
                  <span class="tr-desc"><?php echo t('access.local.desc'); ?></span>
                </label>

                <p class="sett-hint"><?php echo t('access.restart.note'); ?></p>

                <div class="sett-subtitle-row" style="margin-top:.8rem">
                  <label class="sett-subtitle"><?php echo t('login.mode.title'); ?></label>
                </div>
                <label class="tr-radio">
                  <span>
                    <input type="radio" name="login_mode" value="login" <?php echo !load_login_bypass() ? 'checked' : ''; ?> />
                    <?php echo t('login.mode.shown'); ?>
                  </span>
                  <span class="tr-desc"><?php echo t('login.mode.shown.desc'); ?></span>
                </label>
                <label class="tr-radio">
                  <span>
                    <input type="radio" name="login_mode" value="bypass" <?php echo load_login_bypass() ? 'checked' : ''; ?> />
                    <?php echo t('login.mode.bypass'); ?>
                  </span>
                  <span class="tr-desc"><?php echo t('login.mode.bypass.desc'); ?></span>
                </label>
                <p class="sett-hint"><?php echo t('login.mode.note'); ?></p>

                <!-- Web-app hint (standard wording): how to use the UI as a
                     web app, locally and from a remote client via SSH. -->
                <details class="sett-details">
                  <summary><?php echo t('access.webapp.summary'); ?></summary>
                  <details class="sett-details-inner">
                    <summary><?php echo t('access.webapp.local.summary'); ?></summary>
                    <ol class="sett-ol">
                      <li><?php echo t('access.webapp.local.step1', array('%port%' => (string)$serverPort)); ?></li>
                      <li><?php echo t('access.webapp.local.step2'); ?></li>
                      <li><?php echo t('access.webapp.local.step3'); ?></li>
                    </ol>
                  </details>
                  <details class="sett-details-inner">
                    <summary><?php echo t('access.webapp.remote.summary'); ?></summary>
                    <ol class="sett-ol">
                      <li><?php echo t('access.webapp.remote.step1', array('%port%' => (string)$serverPort)); ?></li>
                      <li><?php echo t('access.webapp.remote.step2', array('%port%' => (string)$serverPort)); ?></li>
                    </ol>
                  </details>
                </details>
              </div>
            </div>
          </div>

          <div class="save-bar">
            <input type="submit" value="<?php echo t('btn.save.access'); ?>" />
          </div>
        </form>
      </section>

      <!-- ========================= TRANSLATION ========================= -->
      <section class="sett-panel <?php echo $tab === 'translation' ? 'is-active' : ''; ?>" data-sett-panel="translation">
      <form method="post" action="index.php?tab=translation" id="translation-form">
        <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8'); ?>" />
        <input type="hidden" name="action" value="save_translation" />

        <div class="sett-list">

          <div class="sett-row">
            <div class="sett-row-body">

              <!-- The help "?" next to the section heading -->
              <div class="sett-subtitle-row">
                <label class="sett-subtitle"><?php echo t('sett.tab.translation'); ?></label>
                <span class="tr-help" tabindex="0" role="button" aria-label="<?php echo t('tr.help.title'); ?>">
                  ?
                  <span class="tr-tip">
                    <strong><?php echo t('tr.help.title'); ?></strong>
                    <table>
                      <tr>
                        <th></th>
                        <th>LibreTranslate</th>
                        <th>MyMemory</th>
                        <th>Google Cloud Translate</th>
                      </tr>
                      <tr>
                        <td><?php echo t('tr.help.operation'); ?></td>
                        <td><?php echo t('tr.help.operation.libre'); ?></td>
                        <td><?php echo t('tr.help.operation.mymemory'); ?></td>
                        <td><?php echo t('tr.help.operation.google'); ?></td>
                      </tr>
                      <tr>
                        <td><?php echo t('tr.help.limit'); ?></td>
                        <td><?php echo t('tr.help.limit.libre'); ?></td>
                        <td><?php echo t('tr.help.limit.mymemory'); ?></td>
                        <td><?php echo t('tr.help.limit.google'); ?></td>
                      </tr>
                      <tr>
                        <td><?php echo t('tr.help.privacy'); ?></td>
                        <td><?php echo t('tr.help.privacy.libre'); ?></td>
                        <td><?php echo t('tr.help.privacy.mymemory'); ?></td>
                        <td><?php echo t('tr.help.privacy.google'); ?></td>
                      </tr>
                      <tr>
                        <td><?php echo t('tr.help.quality'); ?></td>
                        <td><?php echo t('tr.help.quality.libre'); ?></td>
                        <td><?php echo t('tr.help.quality.mymemory'); ?></td>
                        <td><?php echo t('tr.help.quality.google'); ?></td>
                      </tr>
                      <tr>
                        <td><?php echo t('tr.help.languages'); ?></td>
                        <td><?php echo t('tr.help.languages.libre'); ?></td>
                        <td><?php echo t('tr.help.languages.mymemory'); ?></td>
                        <td><?php echo t('tr.help.languages.google'); ?></td>
                      </tr>
                    </table>
                    <div class="tr-note"><?php echo t('tr.help.none.note'); ?></div>
                  </span>
                </span>
              </div>

              <!-- Service status bar: shows which service is in use, or an
                   error when no service is reachable (the page then falls
                   back to English – same as "No Translation"). -->
              <div class="tr-status <?php
                echo $trStatus['error'] ? 'is-error' : ($trStatus['mode'] === 'none' ? 'is-none' : 'is-ok');
              ?>" id="tr-status-bar">
                <?php
                if ($trStatus['mode'] === 'none') {
                    echo htmlspecialchars(t('tr.status.none'), ENT_QUOTES, 'UTF-8');
                } elseif ($trStatus['error']) {
                    echo htmlspecialchars(t('tr.status.error'), ENT_QUOTES, 'UTF-8');
                } elseif ($trStatus['mode'] === 'auto' && $trStatus['service']) {
                    echo htmlspecialchars(t('tr.status.auto', array('%service%' => $trServices[$trStatus['service']])), ENT_QUOTES, 'UTF-8');
                } elseif ($trStatus['service']) {
                    echo htmlspecialchars(t('tr.status.reachable', array('%service%' => $trServices[$trStatus['service']])), ENT_QUOTES, 'UTF-8');
                }
                ?>
              </div>

              <!-- LibreTranslate address – relevant for "Automatic" and
                   "Only LibreTranslate" (both may use the own server). -->
              <div class="tr-field tr-url-wrap" <?php echo ($trEngine === 'libretranslate' || $trEngine === 'auto') ? '' : 'hidden'; ?>>
                <label for="libretranslate-url"><?php echo t('tr.url.label'); ?></label>
                <?php
                $fieldUrl = $trUrl !== '' ? $trUrl : i18n_default_lt_url();
                ?>
                <input type="text" id="libretranslate-url" name="libretranslate_url"
                       value="<?php echo htmlspecialchars($fieldUrl, ENT_QUOTES, 'UTF-8'); ?>"
                       placeholder="<?php echo htmlspecialchars(i18n_default_lt_url(), ENT_QUOTES, 'UTF-8'); ?>" autocomplete="off" />
              </div>

              <div class="field field-gap">
                <label><?php echo t('tr.choose'); ?></label>
              </div>

              <label class="tr-radio">
                <span>
                  <input type="radio" name="translation_engine" value="auto" <?php echo $trEngine === 'auto' ? 'checked' : ''; ?> />
                  <?php echo t('tr.auto.label'); ?>
                </span>
                <span class="tr-desc"><?php echo t('tr.auto.desc'); ?></span>
              </label>

              <label class="tr-radio">
                <span>
                  <input type="radio" name="translation_engine" value="libretranslate" <?php echo $trEngine === 'libretranslate' ? 'checked' : ''; ?> />
                  <?php echo t('tr.libretranslate.label'); ?>
                </span>
                <span class="tr-desc"><?php echo t('tr.libretranslate.desc'); ?></span>
              </label>

              <label class="tr-radio">
                <span>
                  <input type="radio" name="translation_engine" value="mymemory" <?php echo $trEngine === 'mymemory' ? 'checked' : ''; ?> />
                  <?php echo t('tr.mymemory.label'); ?>
                </span>
                <span class="tr-desc"><?php echo t('tr.mymemory.desc'); ?></span>
              </label>

              <label class="tr-radio">
                <span>
                  <input type="radio" name="translation_engine" value="google" <?php echo $trEngine === 'google' ? 'checked' : ''; ?> />
                  <?php echo t('tr.google.label'); ?>
                </span>
                <span class="tr-desc"><?php echo t('tr.google.desc'); ?></span>
              </label>

              <label class="tr-radio">
                <span>
                  <input type="radio" name="translation_engine" value="none" <?php echo $trEngine === 'none' ? 'checked' : ''; ?> />
                  <?php echo t('tr.none.label'); ?>
                </span>
                <span class="tr-desc"><?php echo t('tr.none.desc'); ?></span>
              </label>

            </div>
          </div>

        </div>

        <div class="save-bar">
          <input type="submit" value="<?php echo t('btn.save.translation'); ?>" />
        </div>
      </form>
      </section>

    </div>

    <!-- Footer -->
    <footer class="page-footer">
      <?php echo t('brand.tagline'); ?>
    </footer>

  </div>
  </div>
  </div>
  </div>
  <!-- IE6 and IE7 column clearing to simulate equal height -->
  <div class="ym-ie-clearing">&nbsp;</div>

  <!-- Colour scheme switch script (dark / light) -->
  <script type="text/javascript">
    (function(){
      var btn = document.getElementById('theme-toggle');
      btn.addEventListener('click', function(){
        var html = document.documentElement;
        var next = (html.getAttribute('data-theme') === 'dark') ? 'light' : 'dark';
        html.setAttribute('data-theme', next);
        localStorage.setItem('theme', next);
      });
    })();
  </script>

  <!-- Settings UI: show/hide the address field, update the status bar and
       keep the "?" help tooltip at the mouse position. -->
  <script type="text/javascript">
    (function(){
      var $ = function(s, r){ return (r || document).querySelector(s); };
      var $$ = function(s, r){ return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

      /* Translated texts for the JavaScript part (provided by PHP). */
      var I18N = <?php echo json_encode($js_i18n); ?>;

      /* The LibreTranslate address matters for "Automatic" and
         "Only LibreTranslate" (both may use the own server). The status bar
         above it shows which service is in use (or the error). */
      var trRadios = $$('input[name="translation_engine"]');
      var trUrlWrap = document.querySelector('.tr-url-wrap');
      var trStatusBar = document.getElementById('tr-status-bar');

      function syncTrStatus(){
        var checked = document.querySelector('input[name="translation_engine"]:checked');
        var val = checked ? checked.value : '';
        var brauchtUrl = (val === 'libretranslate' || val === 'auto');
        if (trUrlWrap) { trUrlWrap.hidden = !brauchtUrl; }

        if (!trStatusBar) { return; }
        if (val === 'none') {
          trStatusBar.className = 'tr-status is-none';
          trStatusBar.textContent = I18N.trStatusNone;
          return;
        }
        /* "Automatic": first reachable service of the fallback chain. */
        if (val === 'auto') {
          var chain = ['libretranslate', 'mymemory', 'google'];
          for (var i = 0; i < chain.length; i++) {
            if (I18N.trReach[chain[i]]) {
              trStatusBar.className = 'tr-status is-ok';
              trStatusBar.textContent = I18N.trStatusAuto.replace('%service%', I18N.trServices[chain[i]]);
              return;
            }
          }
          trStatusBar.className = 'tr-status is-error';
          trStatusBar.textContent = I18N.trStatusError;
          return;
        }
        /* Fixed mode: show whether exactly this service is reachable. */
        if (I18N.trReach[val]) {
          trStatusBar.className = 'tr-status is-ok';
          trStatusBar.textContent = I18N.trStatusReachable.replace('%service%', I18N.trServices[val]);
        } else {
          trStatusBar.className = 'tr-status is-error';
          trStatusBar.textContent = I18N.trStatusError;
        }
      }
      trRadios.forEach(function(r){ r.addEventListener('change', syncTrStatus); });
      syncTrStatus();

      /* ----- Keep the "?" help tooltip at the mouse position ----- */
      /* The tooltip's TOP-LEFT corner sits where the mouse is. Only when it
         would stick out on the right or below, it is nudged back inside. */
      $$('.tr-help').forEach(function(h){
        var tip = h.querySelector('.tr-tip');
        if (!tip) { return; }
        function place(e){
          var x = e.clientX, y = e.clientY;
          /* Keyboard focus has no mouse position -> offer next to the "?". */
          if (!x && !y) {
            var r = h.getBoundingClientRect();
            x = r.left + 10; y = r.top + 10;
          }
          var w  = tip.offsetWidth;
          var hh = tip.offsetHeight;
          var vw = window.innerWidth  || document.documentElement.clientWidth;
          var vh = window.innerHeight || document.documentElement.clientHeight;
          var left = x, top = y;
          if (left + w > vw) { left = Math.max(6, vw - w - 6); }
          if (top + hh > vh) { top  = Math.max(6, vh - hh - 6); }
          tip.style.left = left + 'px';
          tip.style.top  = top + 'px';
        }
        function reset(){
          tip.style.left = '';
          tip.style.top  = '';
        }
        /* The tooltip only becomes visible through the CSS :hover/:focus rule,
           so measure it just after it was shown. */
        h.addEventListener('mouseenter', function(e){ setTimeout(function(){ place(e); }, 0); });
        h.addEventListener('focus',      function(e){ setTimeout(function(){ place(e); }, 0); });
        h.addEventListener('mouseleave', reset);
        h.addEventListener('blur',       reset);
      });
    })();
  </script>

  <!-- Settings tabs + users list + server restart notice. -->
  <script type="text/javascript">
    (function(){
      var I18N = <?php echo json_encode($js_settings); ?>;
      var $  = function(s, r){ return (r || document).querySelector(s); };
      var $$ = function(s, r){ return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

      /* ----- Tabs ----- */
      var tabs = $$('.sett-tab');
      tabs.forEach(function(btn){
        btn.addEventListener('click', function(){
          var t = btn.getAttribute('data-sett-tab');
          tabs.forEach(function(b){
            b.classList.remove('is-active');
            b.setAttribute('aria-selected', 'false');
          });
          btn.classList.add('is-active');
          btn.setAttribute('aria-selected', 'true');
          $$('.sett-panel').forEach(function(p){ p.classList.remove('is-active'); });
          var panel = document.querySelector('[data-sett-panel="' + t + '"]');
          if (panel) { panel.classList.add('is-active'); }
          if (window.history && window.history.replaceState) {
            window.history.replaceState(null, '', 'index.php?tab=' + t);
          }
        });
      });

      /* ----- Users: add / delete rows, keep checkbox value in sync ----- */
      var list = document.getElementById('user-list');
      var addBtn = document.getElementById('add-user');
      var counter = 0;

      function syncUserRows(){
        var rows = $$('[data-user-row]', list);
        var single = rows.length === 1;
        rows.forEach(function(row){
          var del = row.querySelector('.js-del-user');
          var cb  = row.querySelector('.js-settings-check');
          if (del) { del.disabled = single; }
          if (cb) {
            cb.disabled = single;
            if (single) { cb.checked = true; }
          }
        });
      }

      function bindRow(row){
        var name = row.querySelector('input[name="user_name[]"]');
        var cb   = row.querySelector('.js-settings-check');
        var del  = row.querySelector('.js-del-user');
        var title = row.querySelector('[data-user-title]');

        if (name && cb) {
          name.addEventListener('input', function(){
            var v = name.value.trim();
            cb.value = v;
            if (title) { title.textContent = v; }
          });
        }
        if (del) {
          del.addEventListener('click', function(){
            if ($$('[data-user-row]', list).length <= 1) { return; }
            row.remove();
            syncUserRows();
          });
        }
      }

      $$('[data-user-row]', list).forEach(bindRow);

      if (addBtn) {
        addBtn.addEventListener('click', function(){
          counter++;
          var id = 'us-new-' + counter;
          var row = document.createElement('div');
          row.className = 'sett-row';
          row.setAttribute('data-user-row', '');
          row.innerHTML =
            '<div class="sett-row-head">' +
              '<span class="row-title" data-user-title></span>' +
              '<div class="row-actions">' +
                '<button type="button" class="icon-btn danger js-del-user" title="<?php echo t('user.delete'); ?>">' +
                  '<img class="icon-delete" src="../../systemdata/images/Buttons_etc/trash.svg" alt="" />' +
                '</button>' +
              '</div>' +
            '</div>' +
            '<div class="sett-row-body">' +
              '<div class="field-grid">' +
                '<div class="field"><label><?php echo t('user.name'); ?></label>' +
                  '<input type="text" name="user_name[]" value="" autocomplete="off" /></div>' +
                '<div class="field"><label><?php echo t('user.password'); ?></label>' +
                  '<input type="password" name="user_pass[]" value="" autocomplete="new-password" /></div>' +
              '</div>' +
              '<div class="field-check">' +
                '<input type="checkbox" class="js-settings-check" name="user_settings[]" id="' + id + '" value="" />' +
                '<label for="' + id + '"><?php echo t('user.settings'); ?></label>' +
              '</div>' +
            '</div>';
          list.appendChild(row);
          bindRow(row);
          syncUserRows();
          var first = row.querySelector('input[name="user_name[]"]');
          if (first) { first.focus(); }
        });
      }

      syncUserRows();

      /* ----- Server: reload the page on the new port after a save ----- */
      if (I18N.restartUrl) {
        window.setTimeout(function(){
          window.location.href = I18N.restartUrl;
        }, 3000);
      }
    })();
  </script>

</body>
</html>
