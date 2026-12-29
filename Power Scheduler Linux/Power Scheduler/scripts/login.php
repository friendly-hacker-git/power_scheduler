<?php
/* Made with Open Code (AI) for the world */
/* ============================================================================
   LOGIN PAGE
   ============================================================================
   The whole web interface is protected by this PHP session login. The users
   are managed in the settings page ("Users" tab) and stored in
   settings/php-auth-config.php.
   ============================================================================ */

require __DIR__ . '/access-guard.php';

require __DIR__ . '/php-auth.php';
require __DIR__ . '/../settings/php-auth-config.php';
require __DIR__ . '/autotranslate/i18n.php';

/* Already logged in? Then go straight to the scheduler. */
if (!empty($_SESSION['php_auth'])) {
    header('Location: ../index.php');
    exit;
}

$error = '';

/* The permission list is optional – start empty if it is missing. */
$AUTH_SETTINGS_USERS = isset($AUTH_SETTINGS_USERS) ? $AUTH_SETTINGS_USERS : array();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = isset($_POST['user']) ? trim($_POST['user']) : '';
    $pass = isset($_POST['pass']) ? (string)$_POST['pass'] : '';

    if (isset($AUTH_USERS[$user])
        && hash_equals((string)$AUTH_USERS[$user], $pass)) {
        session_regenerate_id(true);
        $_SESSION['php_auth']          = true;
        $_SESSION['php_auth_user']     = $user;
        /* Settings access from the permission list, or automatically when
           this is the only user (otherwise nobody could manage the page). */
        $_SESSION['php_auth_settings'] = isset($AUTH_SETTINGS_USERS[$user])
            || count($AUTH_USERS) === 1;
        header('Location: ../index.php');
        exit;
    }

    $error = t('login.failed');
}
?>
<!DOCTYPE html>
<!-- Made with Open Code (AI) for the world -->
<html lang="<?php echo i18n_html_lang(); ?>" data-theme="dark">
<head>
  <meta charset="UTF-8">
  <base />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?php echo t('login.title'); ?></title>

  <script type="text/javascript">
    (function(){
      var theme = localStorage.getItem('theme');
      if (!theme) {
        theme = (window.matchMedia && window.matchMedia('(prefers-color-scheme: light)').matches) ? 'light' : 'dark';
      }
      document.documentElement.setAttribute('data-theme', theme);
    })();
  </script>

  <link rel="shortcut icon" href="../../systemdata/images/Favicon/favicon.ico">
  <link rel="icon" type="image/png" href="../../systemdata/images/Favicon/favicon.png" sizes="32x32">
  <link rel="icon" type="image/png" href="../../systemdata/images/Favicon/favicon128.png" sizes="128x128">
  <link rel="icon" type="image/png" href="../../systemdata/images/Favicon/favicon192.png" sizes="192x192">
  <link rel="apple-touch-icon" sizes="180x180" href="../../systemdata/images/Favicon/apple-touch-icon.png">
  <meta name="msapplication-TileColor" content="#000000">
  <meta name="msapplication-TileImage" content="../../systemdata/images/Favicon/mstile-144x144.png">
  <meta name="msapplication-square150x150logo" content="../../systemdata/images/Favicon/mstile-150x150.png">
  <meta name="theme-color" content="#000000">
  <meta name="msapplication-navbutton-color" content="#000000">
  <meta name="mobile-web-app-capable" content="yes">

  <link rel="stylesheet" href="../../systemdata/css/base.layout.css?v=7" type="text/css" media="all" />
</head>
<body class="no-js tmpl-index html-default layout-1col_3 lang-<?php echo i18n_html_lang(); ?> page-login">

  <script type="text/javascript">document.body.className=(document.body.className.replace(/(\s|^)no-js(\s|$)/, '$1$2') + ' js').replace(/^\s+|\s+$/g, "");</script>

  <div class="login-overlay">
    <div class="login-box">
      <h2 class="login-title"><?php echo t('login.title'); ?></h2>
      <p class="login-subtitle"><?php echo t('login.subtitle'); ?></p>

      <?php if ($error !== '') { ?>
        <p class="login-error" id="login-error"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
      <?php } ?>

      <form method="post" action="login.php">
        <label class="login-label" for="user"><?php echo t('login.username'); ?></label>
        <input class="login-input" type="text" id="user" name="user" autocomplete="username" autofocus />
        <label class="login-label" for="pass"><?php echo t('login.password'); ?></label>
        <input class="login-input" type="password" id="pass" name="pass" autocomplete="current-password" />
        <input type="submit" value="<?php echo t('login.submit'); ?>" />
      </form>
    </div>
  </div>

  <!-- This page shows no footer, so it gets the watermark. -->
  <div class="corner-watermark"><?php echo t('brand.tagline'); ?></div>

</body>
</html>
