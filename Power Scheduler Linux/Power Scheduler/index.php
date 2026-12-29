<?php
/* Made with Open Code (AI) for the world */
/* ============================================================================
   POWER SCHEDULER - MAIN PAGE
   ============================================================================
   Two tabs: "Reboot" and "Shutdown".

   Each tab can hold:
     - one-time schedules (date + time)
     - recurring schedules (time + days of the week)

   The background scheduler (scripts/scheduler.php) checks the file every
   20 seconds. This page only reads and writes the schedule file - it never
   reboots or shuts down the machine directly.
   ============================================================================ */

require __DIR__ . '/scripts/access-guard.php';

require __DIR__ . '/scripts/php-auth.php';
php_auth_guard();

require __DIR__ . '/scripts/autotranslate/i18n.php';
require __DIR__ . '/scripts/lib.php';

/* Session: CSRF token + one-time flash message after a POST. */
if (empty($_SESSION['ps_csrf'])) {
    $_SESSION['ps_csrf'] = bin2hex(random_bytes(16));
}

$csrf = $_SESSION['ps_csrf'];

/* ------------------------------------------------------------------ */
/*  Helpers for this page                                              */
/* ------------------------------------------------------------------ */

function ps_redirect($tab) {
    header('Location: index.php?tab=' . ($tab === 'shutdown' ? 'shutdown' : 'reboot'));
    exit;
}

function ps_flash($type, $message) {
    $_SESSION['ps_flash'] = array('type' => $type, 'message' => $message);
}

function ps_take_flash() {
    if (empty($_SESSION['ps_flash'])) { return null; }
    $flash = $_SESSION['ps_flash'];
    unset($_SESSION['ps_flash']);
    return $flash;
}

function ps_next_label($timestamp) {
    if ($timestamp === null) { return t('sched.disabled'); }
    $today    = date('Y-m-d');
    $tomorrow = date('Y-m-d', strtotime('+1 day'));
    $day      = date('Y-m-d', $timestamp);
    if ($day === $today) {
        return t('sched.today') . ' ' . date('H:i', $timestamp);
    }
    if ($day === $tomorrow) {
        return t('sched.tomorrow') . ' ' . date('H:i', $timestamp);
    }
    return date('Y-m-d H:i', $timestamp);
}

function ps_day_list($days) {
    $names = array();
    foreach ($days as $day) {
        $names[] = t('day.' . (int)$day);
    }
    return implode(', ', $names);
}

function ps_schedule_title($item) {
    if ($item['type'] === 'weekly') {
        if (count($item['days']) === 7) {
            return t('sched.everyday') . ' ' . t('sched.at') . ' ' . $item['time'];
        }
        return t('sched.every') . ' ' . ps_day_list($item['days'])
             . ' ' . t('sched.at') . ' ' . $item['time'];
    }
    return t('sched.once_on') . ' ' . $item['date'] . ' ' . t('sched.at') . ' ' . $item['time'];
}

function ps_sort_schedules($items) {
    usort($items, function ($a, $b) {
        $na = ps_next_run($a);
        $nb = ps_next_run($b);
        if ($na === null && $nb === null) { return 0; }
        if ($na === null) { return 1; }
        if ($nb === null) { return -1; }
        return $na <=> $nb;
    });
    return $items;
}

/* ------------------------------------------------------------------ */
/*  POST: add / delete / toggle                                        */
/* ------------------------------------------------------------------ */

$tab = isset($_GET['tab']) && $_GET['tab'] === 'shutdown' ? 'shutdown' : 'reboot';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postedTab = isset($_POST['target']) && $_POST['target'] === 'shutdown' ? 'shutdown' : 'reboot';
    $postedAction = isset($_POST['action']) ? $_POST['action'] : '';

    if (!isset($_POST['csrf']) || !hash_equals($csrf, (string)$_POST['csrf'])) {
        ps_flash('error', t('err.csrf'));
        ps_redirect($postedTab);
    }

    if ($postedAction === 'add') {
        $type = isset($_POST['type']) ? (string)$_POST['type'] : 'once';
        $date = isset($_POST['date']) ? (string)$_POST['date'] : '';
        $time = isset($_POST['time']) ? (string)$_POST['time'] : '';
        $days = isset($_POST['days']) && is_array($_POST['days']) ? $_POST['days'] : array();

        $result = ps_add_schedule($postedTab, $type, $date, $time, $days);
        if (is_string($result)) {
            ps_flash('error', t('err.' . $result));
        } else {
            ps_flash('ok', t('msg.added'));
        }
        ps_redirect($postedTab);
    }

    if ($postedAction === 'delete') {
        $id = isset($_POST['id']) ? (string)$_POST['id'] : '';
        $ok = ps_delete_schedule($postedTab, $id);
        ps_flash($ok ? 'ok' : 'error', $ok ? t('msg.deleted') : t('err.notfound'));
        ps_redirect($postedTab);
    }

    if ($postedAction === 'toggle') {
        $id = isset($_POST['id']) ? (string)$_POST['id'] : '';
        $ok = ps_toggle_schedule($postedTab, $id);
        ps_flash($ok ? 'ok' : 'error', $ok ? t('msg.toggled') : t('err.notfound'));
        ps_redirect($postedTab);
    }

    ps_flash('error', t('err.action'));
    ps_redirect($postedTab);
}

$flash = ps_take_flash();

/* ------------------------------------------------------------------ */
/*  Load data                                                          */
/* ------------------------------------------------------------------ */

$schedules = ps_load_schedules();
$schedules['reboot']   = ps_sort_schedules($schedules['reboot']);
$schedules['shutdown'] = ps_sort_schedules($schedules['shutdown']);

$schedulerAlive = ps_scheduler_alive();
$isRoot         = ps_is_root();
$today          = date('Y-m-d');
$defaultDate    = date('Y-m-d', strtotime('+1 day'));
$timezone       = date_default_timezone_get();

$rootWarning = '';
if ($isRoot === false) {
    $rootWarning = t('sched.status.notroot');
} elseif ($isRoot === null) {
    $rootWarning = t('sched.status.unknown');
}

/* Reboot duration (Server tab of the settings page) for the countdown
   inside the big "running" modal. Default: 300 seconds = 5 minutes. */
$REBOOT_DURATION = 300;
if (is_file(__DIR__ . '/settings/server-config.php')) {
    include __DIR__ . '/settings/server-config.php';
}
$rebootDuration = (int)$REBOOT_DURATION;
if ($rebootDuration < 30 || $rebootDuration > 86400) { $rebootDuration = 300; }

$jsPower = array(
    'titleReboot'   => t('modal.reboot.title'),
    'titleShutdown' => t('modal.shutdown.title'),
    'msgReboot'     => t('modal.reboot.text'),
    'msgShutdown'   => t('modal.shutdown.text'),
    'failed'        => t('power.failed'),
    'runReboot'     => t('power.run.reboot'),
    'runShutdown'   => t('power.run.shutdown'),
    'runReload'     => t('power.run.reload'),
    'rebootSeconds' => $rebootDuration,
);

?>
<!DOCTYPE html>
<!-- Made with Open Code (AI) for the world -->
<html lang="<?php echo i18n_html_lang(); ?>" data-theme="dark">
<head>
  <meta charset="UTF-8">
  <base />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?php echo t('page.scheduler.title'); ?></title>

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
  <link rel="shortcut icon" href="../systemdata/images/Favicon/favicon.ico">

  <!-- Further favicon file (32x32 pixels, PNG format) -->
  <link rel="icon" type="image/png" href="../systemdata/images/Favicon/favicon.png" sizes="32x32">

  <!-- Further, larger favicon file -->
  <link rel="icon" type="image/png" href="../systemdata/images/Favicon/favicon128.png" sizes="128x128">

  <!-- Further, even larger favicon file -->
  <link rel="icon" type="image/png" href="../systemdata/images/Favicon/favicon192.png" sizes="192x192">

  <!-- Icon for Apple devices, WhatsApp links, Instagram links, etc. -->
  <link rel="apple-touch-icon" sizes="180x180" href="../systemdata/images/Favicon/apple-touch-icon.png">

  <!-- Tile colour (background colour) in the Windows menu when the page is linked there -->
  <meta name="msapplication-TileColor" content="#000000">

  <!-- Icon for linking the page in the Windows start menu (tile icon) -->
  <meta name="msapplication-TileImage" content="../systemdata/images/Favicon/mstile-144x144.png">

  <!-- Icon for other Windows details -->
  <meta name="msapplication-square150x150logo" content="../systemdata/images/Favicon/mstile-150x150.png">

  <!-- Colour for the browser search bar etc. (preferred for mobile browsers) -->
  <meta name="theme-color" content="#000000">

  <!-- Colour for browsers as above, but specifically for Internet Explorer on Windows Phones -->
  <meta name="msapplication-navbutton-color" content="#000000">

  <!-- Whether browsers (e.g. Chrome on a phone) may add the page to the home screen as a web app -->
  <meta name="mobile-web-app-capable" content="yes">

  <!-- End favicon block -->

  <!-- CSS stuff -->
  <link rel="stylesheet" href="../systemdata/css/base.layout.css?v=7" type="text/css" media="all" />
</head>

<body class="no-js tmpl-index html-default layout-1col_3 lang-<?php echo i18n_html_lang(); ?> page-scheduler">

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

    <!-- Header: centered title, logout left, quick actions + gear + theme right -->
    <header class="page-header status-header">
      <div class="header-left">
        <?php if (!php_auth_bypass()): ?>
        <a href="scripts/logout.php" class="logout-btn" title="<?php echo t('header.logout'); ?>">&larr; <?php echo t('header.logout'); ?></a>
        <?php endif; ?>
      </div>
      <h1 class="page-title status-title"><?php echo t('page.scheduler.title'); ?></h1>
      <div class="header-actions">
        <button type="button" class="theme-toggle power-btn reboot-btn" data-power="reboot" aria-label="<?php echo t('action.reboot'); ?>" title="<?php echo t('action.reboot'); ?>">
          <img class="theme-icon" src="../systemdata/images/Buttons_etc/reboot.svg" alt="" />
        </button>
        <button type="button" class="theme-toggle power-btn shutdown-btn" data-power="shutdown" aria-label="<?php echo t('action.shutdown'); ?>" title="<?php echo t('action.shutdown'); ?>">
          <img class="theme-icon" src="../systemdata/images/Buttons_etc/power.svg" alt="" />
        </button>
        <?php if (php_auth_can_settings()): ?>
        <a href="settings/index.php" class="theme-toggle settings-btn" aria-label="<?php echo t('header.settings.title'); ?>" title="<?php echo t('header.settings.title'); ?>">
          <img class="theme-icon" src="../systemdata/images/Buttons_etc/gear.svg" alt="" />
        </a>
        <?php endif; ?>
        <button type="button" id="theme-toggle" class="theme-toggle" aria-label="<?php echo t('header.theme'); ?>">
          <img class="theme-icon theme-moon" src="../systemdata/images/Buttons_etc/moon.svg" alt="" />
          <img class="theme-icon theme-sun"  src="../systemdata/images/Buttons_etc/sun.svg"  alt="" />
        </button>
      </div>
    </header>

    <div class="item-page">

      <p class="page-subtitle"><?php echo t('sched.subtitle'); ?></p>
      <p class="sched-security"><?php echo t('sched.security'); ?></p>
      <div class="notice" id="power-result" hidden></div>

      <div class="sched-statusbar">
        <span class="sched-status <?php echo $schedulerAlive ? 'is-ok' : 'is-error'; ?>">
          <span class="sched-dot"></span>
          <?php echo $schedulerAlive ? t('sched.status.running') : t('sched.status.stopped'); ?>
        </span>
        <span class="sched-status <?php echo $isRoot === true ? 'is-ok' : 'is-warn'; ?>">
          <span class="sched-dot"></span>
          <?php
          if ($isRoot === true) {
              echo t('sched.status.root');
          } elseif ($isRoot === false) {
              echo t('sched.status.notroot');
          } else {
              echo t('sched.status.unknown');
          }
          ?>
        </span>
        <span class="sched-time">
          <?php echo t('sched.server_time', array(
              '%time%' => date('H:i'),
              '%tz%'   => $timezone,
          )); ?>
        </span>
      </div>

      <?php if ($flash !== null) { ?>
        <div class="notice <?php echo $flash['type'] === 'ok' ? 'ok' : 'error'; ?>">
          <?php echo htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8'); ?>
        </div>
      <?php } ?>

      <?php if (!$schedulerAlive) { ?>
        <div class="notice error"><?php echo t('sched.warn.stopped'); ?></div>
      <?php } ?>
      <?php if ($isRoot === false) { ?>
        <div class="notice error"><?php echo t('sched.warn.notroot'); ?></div>
      <?php } ?>

      <div class="sched-tabs">
        <button type="button" class="sched-tab js-tab <?php echo $tab === 'reboot' ? 'is-active' : ''; ?>" data-tab="reboot" data-color="reboot"><?php echo t('tab.reboot'); ?></button>
        <button type="button" class="sched-tab js-tab <?php echo $tab === 'shutdown' ? 'is-active' : ''; ?>" data-tab="shutdown" data-color="shutdown"><?php echo t('tab.shutdown'); ?></button>
      </div>

      <?php foreach (array('reboot', 'shutdown') as $action) { ?>
      <div class="sched-panel <?php echo $tab === $action ? 'is-active' : ''; ?>" id="panel-<?php echo $action; ?>">

        <!-- ============================================================
             ADD FORM
             ============================================================ -->
        <form method="post" action="index.php?tab=<?php echo $action; ?>" class="sched-form" data-action-form="<?php echo $action; ?>">
          <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8'); ?>" />
          <input type="hidden" name="action" value="add" />
          <input type="hidden" name="target" value="<?php echo $action; ?>" />

          <div class="sched-form-head">
            <span class="sched-form-title"><?php echo t('sched.add.' . $action); ?></span>
          </div>

          <div class="sched-form-grid">
            <div class="field">
              <label><?php echo t('sched.type'); ?></label>
              <label class="sched-radio">
                <input type="radio" name="type" value="once" checked />
                <?php echo t('sched.once'); ?>
              </label>
              <label class="sched-radio">
                <input type="radio" name="type" value="weekly" />
                <?php echo t('sched.weekly'); ?>
              </label>
            </div>

            <div class="field js-once-fields">
              <label for="<?php echo $action; ?>-date"><?php echo t('sched.date'); ?></label>
              <input type="date" id="<?php echo $action; ?>-date" name="date" value="<?php echo $defaultDate; ?>" min="<?php echo $today; ?>" />
            </div>

            <div class="field">
              <label for="<?php echo $action; ?>-time"><?php echo t('sched.time'); ?></label>
              <input type="time" id="<?php echo $action; ?>-time" name="time" value="03:00" required />
            </div>
          </div>

          <div class="field js-weekly-fields" hidden>
            <label><?php echo t('sched.days'); ?></label>
            <div class="sched-days">
              <?php for ($day = 1; $day <= 7; $day++) { ?>
                <label class="sched-day">
                  <input type="checkbox" name="days[]" value="<?php echo $day; ?>" checked />
                  <?php echo t('day.' . $day); ?>
                </label>
              <?php } ?>
            </div>
          </div>

          <div class="save-bar">
            <input type="submit" value="<?php echo t('sched.add'); ?>" />
          </div>
        </form>

        <!-- ============================================================
             SCHEDULE LIST
             ============================================================ -->
        <h2 class="sched-heading"><?php echo t('sched.heading.' . $action); ?></h2>

        <?php if (count($schedules[$action]) === 0) { ?>
          <p class="sched-empty"><?php echo t('sched.empty'); ?></p>
        <?php } else { ?>
          <div class="sched-list">
            <?php foreach ($schedules[$action] as $item) {
                $next = ps_next_run($item);
            ?>
            <div class="sched-item <?php echo $item['enabled'] ? '' : 'is-disabled'; ?>">
              <div class="sched-item-main">
                <div class="sched-item-title"><?php echo htmlspecialchars(ps_schedule_title($item), ENT_QUOTES, 'UTF-8'); ?></div>
                <div class="sched-item-meta">
                  <?php echo t('sched.next'); ?>:
                  <strong><?php echo htmlspecialchars(ps_next_label($next), ENT_QUOTES, 'UTF-8'); ?></strong>
                  <?php if (!$item['enabled']) { ?>
                    <span class="sched-pill"><?php echo t('sched.disabled'); ?></span>
                  <?php } ?>
                </div>
              </div>
              <div class="sched-item-actions">
                <form method="post" action="index.php?tab=<?php echo $action; ?>">
                  <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8'); ?>" />
                  <input type="hidden" name="action" value="toggle" />
                  <input type="hidden" name="target" value="<?php echo $action; ?>" />
                  <input type="hidden" name="id" value="<?php echo htmlspecialchars($item['id'], ENT_QUOTES, 'UTF-8'); ?>" />
                  <button type="submit" class="mini-btn">
                    <?php echo $item['enabled'] ? t('sched.disable') : t('sched.enable'); ?>
                  </button>
                </form>
                <form method="post" action="index.php?tab=<?php echo $action; ?>" data-confirm="<?php echo t('sched.delete.confirm'); ?>">
                  <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8'); ?>" />
                  <input type="hidden" name="action" value="delete" />
                  <input type="hidden" name="target" value="<?php echo $action; ?>" />
                  <input type="hidden" name="id" value="<?php echo htmlspecialchars($item['id'], ENT_QUOTES, 'UTF-8'); ?>" />
                  <button type="submit" class="mini-btn danger"><?php echo t('sched.delete'); ?></button>
                </form>
              </div>
            </div>
            <?php } ?>
          </div>
        <?php } ?>

        <!-- ============================================================
             RECENT ACTIVITY
             ============================================================ -->
        <h2 class="sched-heading"><?php echo t('sched.activity'); ?></h2>
        <?php $activity = ps_load_activity(12, $action); ?>
        <?php if (count($activity) === 0) { ?>
          <p class="sched-empty"><?php echo t('sched.activity.empty'); ?></p>
        <?php } else { ?>
          <ul class="sched-activity">
            <?php foreach ($activity as $entry) {
                $status = isset($entry['status']) ? $entry['status'] : 'error';
                $statusLabel = t('status.' . $status);
            ?>
            <li class="sched-activity-item">
              <span class="sched-activity-time"><?php echo date('Y-m-d H:i', (int)$entry['ts']); ?></span>
              <span class="sched-badge is-<?php echo htmlspecialchars($status, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8'); ?></span>
              <span class="sched-activity-text"><?php echo htmlspecialchars($entry['message'], ENT_QUOTES, 'UTF-8'); ?></span>
            </li>
            <?php } ?>
          </ul>
        <?php } ?>

        <p class="sched-hint"><?php echo t('sched.hint'); ?></p>

      </div>
      <?php } ?>

      <!-- Footer -->
      <footer class="page-footer">
        <?php echo t('brand.tagline'); ?>
      </footer>

    </div>

  </div>
  </div>
  </div>
  </div>
  <!-- IE6 and IE7 column clearing to simulate equal height -->
  <div class="ym-ie-clearing">&nbsp;</div>

  <!-- Confirmation dialog for the Reboot / Shutdown quick buttons. -->
  <div id="power-modal" class="modal-overlay" hidden>
    <div class="modal-box" role="dialog" aria-modal="true" aria-labelledby="power-modal-title">
      <h2 class="modal-title" id="power-modal-title"></h2>
      <p class="modal-text" id="power-modal-text"></p>
      <div class="modal-actions">
        <input type="button" id="power-confirm" class="ok" value="<?php echo t('btn.yes'); ?>" />
        <input type="button" id="power-cancel" class="danger" value="<?php echo t('btn.cancel'); ?>" />
      </div>
    </div>
  </div>

  <!-- ============================================================
       BIG "RUNNING" MODAL  (shown the moment a reboot or shutdown
       has been triggered – manual quick action OR automatic schedule)
       - Not dismissable: no close button, clicking the edge does
         nothing, Escape does not close it.
       - Takes 50% of the screen width and height.
       - Reboot: shows a countdown at the bottom ("The page reloads
         automatically in mm:ss") and reloads to the LOGIN page when it
         reaches zero (scripts/logout.php ends the session).
       - Shutdown: stays open until the machine goes down.
       ============================================================ -->
  <div id="power-run-modal" class="power-run-overlay" hidden>
    <div class="power-run-box">
      <h2 class="power-run-title" id="power-run-title">…</h2>
      <p class="power-run-countdown" id="power-run-countdown" hidden></p>
    </div>
  </div>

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

  <!-- Tabs, one-time/recurring switch, delete confirmation -->
  <script type="text/javascript">
    (function(){
      var $$ = function(s, r){ return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

      /* ----- Tabs ----- */
      var tabBtns = $$('.js-tab');
      tabBtns.forEach(function(btn){
        btn.addEventListener('click', function(){
          var t = btn.getAttribute('data-tab');
          tabBtns.forEach(function(b){ b.classList.remove('is-active'); });
          btn.classList.add('is-active');
          $$('.sched-panel').forEach(function(p){ p.classList.remove('is-active'); });
          var panel = document.getElementById('panel-' + t);
          if (panel) { panel.classList.add('is-active'); }
          if (window.history && window.history.replaceState) {
            window.history.replaceState(null, '', 'index.php?tab=' + t);
          }
        });
      });

      /* ----- One-time / recurring fields inside each form ----- */
      $$('.sched-form').forEach(function(form){
        var radios = $$('input[name="type"]', form);
        var once   = form.querySelector('.js-once-fields');
        var weekly = form.querySelector('.js-weekly-fields');

        function refresh(){
          var checked = form.querySelector('input[name="type"]:checked');
          var isWeekly = checked && checked.value === 'weekly';
          if (once)   { once.hidden = isWeekly; }
          if (weekly) { weekly.hidden = !isWeekly; }
        }
        radios.forEach(function(r){ r.addEventListener('change', refresh); });
        refresh();
      });

      /* ----- Delete confirmation ----- */
      $$('form[data-confirm]').forEach(function(form){
        form.addEventListener('submit', function(e){
          if (!window.confirm(form.getAttribute('data-confirm'))) {
            e.preventDefault();
          }
        });
      });
    })();
  </script>

  <!-- Quick actions: Reboot / Shutdown with confirmation dialog. -->
  <script type="text/javascript">
    (function(){
      var I18N  = <?php echo json_encode($jsPower); ?>;
      var CSRF  = <?php echo json_encode($csrf); ?>;
      var modal = document.getElementById('power-modal');
      var title = document.getElementById('power-modal-title');
      var text  = document.getElementById('power-modal-text');
      var confirmBtn = document.getElementById('power-confirm');
      var cancelBtn  = document.getElementById('power-cancel');
      var resultBox  = document.getElementById('power-result');
      var pending = null;

      function openModal(action){
        pending = action;
        title.textContent = action === 'reboot' ? I18N.titleReboot : I18N.titleShutdown;
        text.textContent  = action === 'reboot' ? I18N.msgReboot : I18N.msgShutdown;
        modal.hidden = false;
        confirmBtn.focus();
      }

      function closeModal(){
        modal.hidden = true;
        pending = null;
      }

      function showResult(ok, message){
        resultBox.hidden = false;
        resultBox.className = 'notice ' + (ok ? 'ok' : 'error');
        resultBox.textContent = message;
      }

      document.querySelectorAll('[data-power]').forEach(function(btn){
        btn.addEventListener('click', function(){
          openModal(btn.getAttribute('data-power'));
        });
      });

      cancelBtn.addEventListener('click', closeModal);
      modal.addEventListener('click', function(e){
        if (e.target === modal) { closeModal(); }
      });
      document.addEventListener('keydown', function(e){
        if (e.key === 'Escape' && !modal.hidden) { closeModal(); }
      });

      confirmBtn.addEventListener('click', function(){
        var action = pending;
        closeModal();
        if (!action) { return; }

        var body = new URLSearchParams();
        body.set('action', action);
        body.set('csrf', CSRF);

        fetch('scripts/power-action.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
          body: body.toString()
        })
        .then(function(r){ return r.json(); })
        .then(function(data){
          showResult(!!data.ok, data.message || I18N.failed);
          /* Command sent: the big "running" modal appears IMMEDIATELY
             (shutdown: stays until the machine goes down; reboot:
             countdown + reload to the login page). */
          if (data.ok && !data.dry && (action === 'reboot' || action === 'shutdown')) {
            showPowerRun(action);
          }
        })
        .catch(function(){
          showResult(false, I18N.failed);
        });
      });

      /* ----- Big "running" modal (reboot/shutdown has been triggered) -----
         Shown for the MANUAL quick action (above) AND for an AUTOMATIC
         schedule: the scheduler writes data/pending-power.json right
         before it runs the command, the little status endpoint below
         reports it, and this poll picks it up within seconds. */
      var runModal     = document.getElementById('power-run-modal');
      var runTitle     = document.getElementById('power-run-title');
      var runCountdown = document.getElementById('power-run-countdown');
      var countdownIv  = null;

      function fmt(sec) {
        var m = Math.floor(sec / 60);
        var s = sec % 60;
        return m + ':' + (s < 10 ? '0' : '') + s;
      }

      function showPowerRun(action, skipCountdownAt) {
        if (!runModal) { return; }
        runTitle.textContent = (action === 'reboot') ? I18N.runReboot
                                                     : I18N.runShutdown;
        runModal.hidden = false;

        /* Reboot: countdown from the "Reboot duration" setting; when it
           reaches zero the page reloads to the LOGIN screen (logout ends
           the session first, so the user really lands on the login page). */
        if (action === 'reboot') {
          var rest = I18N.rebootSeconds;
          var started = (typeof skipCountdownAt === 'number') ? skipCountdownAt : 0;
          if (started > 0) {
            rest = rest - Math.max(0, Math.floor(Date.now() / 1000) - started);
            if (rest < 0) { rest = 0; }
          }
          runCountdown.hidden = false;
          runCountdown.textContent = I18N.runReload.replace('%time%', fmt(rest));
          if (countdownIv) { clearInterval(countdownIv); }
          countdownIv = setInterval(function(){
            rest = rest - 1;
            if (rest <= 0) {
              clearInterval(countdownIv);
              countdownIv = null;
              window.location.href = 'scripts/logout.php';
              return;
            }
            runCountdown.textContent = I18N.runReload.replace('%time%', fmt(rest));
          }, 1000);
        } else {
          runCountdown.hidden = true;
          if (countdownIv) { clearInterval(countdownIv); countdownIv = null; }
        }
      }

      /* Poll the pending marker: an AUTOMATIC schedule writes it without
         any browser being involved – every open dashboard picks it up
         within seconds. The FIRST poll only REMEMBERS the newest marker
         (a page opened after an action must not replay old history); every
         NEWER marker afterwards opens the modal. */
      var seenMarkerTs = 0;
      var firstPoll = true;

      function pollPowerStatus() {
        if (!runModal || !runModal.hidden) { return; }
        fetch('scripts/power-status.php')
          .then(function(r){ return r.json(); })
          .then(function(d){
            if (!d || !d.pending) { return; }
            if (firstPoll) {
              seenMarkerTs = d.ts || 0;
              firstPoll = false;
              return;
            }
            if ((d.ts || 0) > seenMarkerTs) {
              seenMarkerTs = d.ts || 0;
              showPowerRun(d.action, d.ts);
            }
          })
          .catch(function(){ /* endpoint unreachable (machine going down) */ });
      }
      pollPowerStatus();
      setInterval(pollPowerStatus, 10000);
    })();
  </script>

</body>
</html>
