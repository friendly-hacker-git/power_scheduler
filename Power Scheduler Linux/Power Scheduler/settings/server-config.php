<?php
/* Made with Open Code (AI) for the world */
/* ============================================================================
   SERVER PORT (written by the settings page, "Server" tab)
   ============================================================================
   The start-server.sh supervisor reads these values and restarts the
   built-in PHP server when this file changes:
     $SERVER_PORT   - port of the built-in PHP server ("Server" tab)
     $SERVER_ACCESS - 'public' = all interfaces, 'local' = localhost only
                     ("Access" tab)
   ============================================================================ */

$SERVER_PORT = 8085;
$SERVER_ACCESS = 'public';

/* Reboot duration in SECONDS: how long the dashboard waits after a
   confirmed reboot before it reloads to the login page ("Reboot
   duration" field on the Server tab, entered in minutes + seconds).
   Default: 300 = 5 minutes. */
$REBOOT_DURATION = 300;
