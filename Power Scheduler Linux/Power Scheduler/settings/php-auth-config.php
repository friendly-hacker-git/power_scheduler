<?php
/* Made with Open Code (AI) for the world */
/* ============================================================================
   LOGIN CREDENTIALS (written by the settings page, "Users" tab)
   ============================================================================
   $AUTH_USERS          USERNAME => PASSWORD
   $AUTH_SETTINGS_USERS users who may open the settings page
   ============================================================================ */

$AUTH_USERS = array (
  'admin' => 'admin',
);

$AUTH_SETTINGS_USERS = array (
  'admin' => 1,
);

/* LOGIN SHOWN / BYPASSED (settings page, "Access" tab):
   false = the login is shown (default - the page is protected),
   true  = the login is bypassed: dashboard AND settings open WITHOUT
           any login. Only use this on a trusted home network -
           ideally together with the "local only" access mode. */
$AUTH_BYPASS = false;
