<?php
/* Made with Open Code (AI) for the world */
/* ============================================================================
   I18N / LANGUAGE SYSTEM  (Power Scheduler)
   ============================================================================
   Every visible text lives in this ONE file ("translation strings").

   How it works:
     1. The browser's language is read from "Accept-Language".
     2. English (en) and German (de) are maintained by hand in the two
        tables $I18N_EN and $I18N_DE below.
     3. Every other language is translated automatically – through a
        translation engine that you choose in the settings page
        ("Translation engine" tab):
           - "Automatic"          : LibreTranslate if reachable, otherwise
                                    MyMemory, then Google Cloud Translate.
           - "Only MyMemory"      : always MyMemory (free web service).
           - "Only LibreTranslate": always your own LibreTranslate server
                                    (the URL is stored in translation-config.php).
           - "Only Google Cloud Translate": always the Google web service.
           - "No Translation"     : the interface always stays English – fastest
                                    and most friendly to the server.
        The result is cached in the folder "i18n-cache/<lang>.php", so every
        language is translated only once (first time it is requested).
     4. If the automatic translation fails, everything falls back to English
        (= the "No Translation" behaviour).

   The string table below contains the main page (reboot / shutdown) and the
   settings page. Add new keys here when you add more pages (English first,
   then German).

Use in the pages:   require .../scripts/autotranslate/i18n.php;
                        echo t('page.settings.title');
   ============================================================================ */

/* ------------------------------------------------------------------ */
/*  English strings (the base – also used as the fallback language).   */
/* ------------------------------------------------------------------ */

$I18N_EN = array(

    /* Branding line (is translated on purpose – see AGENTS.md decision). */
    'brand.tagline'             => 'Made with Open Code (AI) for the world',

    /* Shared / all pages */
    'noscript.1'                => 'JavaScript seems to be disabled in your browser.',
    'noscript.2'                => 'You must enable JavaScript to use all functions on this website.',
    'header.back'               => 'Back',
    'header.settings.title'     => 'Settings',
    'header.theme'              => 'Switch color scheme',

    /* Main page (index.php) */
    'page.scheduler.title'      => 'Power Scheduler',
    'sched.subtitle'            => 'Schedule reboots and shutdowns for this Linux machine.',
    'sched.security'            => 'Password protected – change the default login under Settings → Users. Only run this on a trusted home network and never expose it directly to the internet.',
    'tab.reboot'                => 'Reboot',
    'tab.shutdown'              => 'Shutdown',
    'sched.add.reboot'          => 'Add reboot schedule',
    'sched.add.shutdown'        => 'Add shutdown schedule',
    'sched.add'                 => 'Add schedule',
    'sched.type'                => 'Type',
    'sched.once'                => 'One-time',
    'sched.weekly'              => 'Recurring',
    'sched.date'                => 'Date',
    'sched.time'                => 'Time',
    'sched.days'                => 'Days',
    'day.1'                     => 'Mon',
    'day.2'                     => 'Tue',
    'day.3'                     => 'Wed',
    'day.4'                     => 'Thu',
    'day.5'                     => 'Fri',
    'day.6'                     => 'Sat',
    'day.7'                     => 'Sun',
    'sched.heading.reboot'      => 'Scheduled reboots',
    'sched.heading.shutdown'    => 'Scheduled shutdowns',
    'sched.empty'               => 'No schedules yet.',
    'sched.next'                => 'Next run',
    'sched.disabled'            => 'Disabled',
    'sched.enable'              => 'Enable',
    'sched.disable'             => 'Disable',
    'sched.delete'              => 'Delete',
    'sched.delete.confirm'      => 'Really delete this schedule?',
    'sched.once_on'             => 'Once on',
    'sched.every'               => 'Every',
    'sched.everyday'            => 'Every day',
    'sched.at'                  => 'at',
    'sched.today'               => 'Today',
    'sched.tomorrow'            => 'Tomorrow',
    'sched.activity'            => 'Recent activity',
    'sched.activity.empty'      => 'No activity yet.',
    'sched.hint'                => 'A one-time schedule that is more than 10 minutes late is skipped.',
    'sched.status.running'      => 'Scheduler is running',
    'sched.status.stopped'      => 'Scheduler is NOT running',
    'sched.status.root'         => 'Running as root',
    'sched.status.notroot'      => 'Not running as root',
    'sched.status.unknown'      => 'Permission status unknown',
    'sched.server_time'         => 'Server time: %time% (%tz%)',
    'sched.warn.stopped'        => 'The background scheduler is not running. Schedules will not execute. Start the tool with start-server.sh (it starts both).',
    'sched.warn.notroot'        => 'The tool is not running as root. reboot and shutdown will probably fail. Start start-server.sh with sudo.',
    'msg.added'                 => 'Schedule added.',
    'msg.deleted'               => 'Schedule deleted.',
    'msg.toggled'               => 'Schedule updated.',
    'err.csrf'                  => 'Security check failed. Please try again.',
    'err.action'                => 'Unknown action.',
    'err.invalid.action'        => 'Invalid action.',
    'err.invalid.time'          => 'Please enter a valid time (HH:MM).',
    'err.invalid.date'          => 'Please enter a valid date.',
    'err.invalid.past'          => 'The chosen date and time are in the past.',
    'err.invalid.days'          => 'Please select at least one weekday.',
    'err.notfound'              => 'Schedule not found.',
    'status.ok'                 => 'OK',
    'status.error'              => 'Error',
    'status.missed'             => 'Missed',
    'status.dry'                => 'Dry run',

    /* Login + header quick actions */
    'header.logout'             => 'Logout',
    'action.reboot'             => 'Reboot now',
    'action.shutdown'           => 'Shut down now',
    'modal.reboot.title'        => 'Reboot this machine?',
    'modal.reboot.text'         => 'The machine will reboot immediately. Unsaved work will be lost.',
    'modal.shutdown.title'      => 'Shut down this machine?',
    'modal.shutdown.text'       => 'The machine will shut down immediately. You can only start it again locally.',
    'btn.yes'                   => 'Yes',
    'btn.cancel'                => 'Cancel',
    'power.sent.reboot'         => 'Reboot command sent.',
    'power.sent.shutdown'       => 'Shutdown command sent.',
    'power.dry'                 => '(Dry run - no command was executed.)',
    'power.failed'              => 'Could not send the command.',

    /* Big "running" modal after a confirmed reboot/shutdown (dashboard) */
    'power.run.reboot'          => 'The device is being restarted',
    'power.run.shutdown'        => 'Shutdown is being executed',
    'power.run.reload'          => 'The page reloads automatically in %time%',

    /* "Reboot duration" field on the Server tab */
    'server.reboot.duration'    => 'Reboot duration',
    'server.reboot.desc'        => 'How long the dashboard waits after a confirmed reboot before it reloads to the login page. Adjust this to the device you use (minutes + seconds).',
    'server.reboot.minutes'     => 'Minutes',
    'server.reboot.seconds'     => 'Seconds',
    'server.reboot.note'        => 'At least 30 seconds, at most 600 minutes. Default: 5 minutes.',
    'err.reboot.duration'       => 'Please enter a reboot duration of at least 30 seconds (max. 600 minutes).',

    /* Login page (scripts/login.php) */
    'login.title'               => 'Power Scheduler',
    'login.subtitle'            => 'Sign in to manage reboots and shutdowns.',
    'login.username'            => 'Username',
    'login.password'            => 'Password',
    'login.submit'              => 'Sign in',
    'login.failed'              => 'Wrong username or password.',

    /* Settings page (settings/index.php) */
    'page.settings.title'       => 'Settings',
    'sett.tab.users'            => 'Users',
    'sett.tab.server'           => 'Server',
    'sett.tab.translation'      => 'Translation engine',

    /* Users tab */
    'user.add'                  => 'Add user',
    'user.delete'               => 'Delete user',
    'user.name'                 => 'Username',
    'user.password'             => 'Password',
    'user.password.keep'        => 'Leave empty to keep the current password',
    'user.settings'             => 'May open the settings page',
    'user.hint'                 => 'The last remaining user always keeps settings access. Passwords are stored in settings/php-auth-config.php.',
    'btn.save.users'            => 'Save users',
    'msg.users_saved'           => 'Users saved.',
    'err.user.empty'            => 'Please enter a username.',
    'err.user.duplicate'        => 'Usernames must be unique.',
    'err.user.password'         => 'Please enter a password for the new user.',
    'err.user.settings'         => 'At least one user must be allowed to open the settings page.',

    /* Server tab */
    'server.port'               => 'Network port',
    'server.port.desc'          => 'Port of the built-in web server. Default: 8085.',
    'server.port.restart'       => 'Saving restarts the server automatically and opens the page on the new port.',
    'server.port.admin'         => 'Ports below 1024 need administrator rights',
    'server.root.yes'           => 'yes, this server runs with administrator rights.',
    'server.root.no'            => 'no, use a port of 1024 or higher.',
    'server.root.unknown'       => 'unknown.',
    'server.open_new'           => 'Open the page on the new port',
    'btn.save.server'           => 'Save server settings',
    'msg.server_saved'          => 'Server settings saved. The server restarts now.',
    'msg.server_unchanged'      => 'The port is unchanged.',
    'err.port.range'            => 'Please enter a port between 1 and 65535.',
    'err.port.used'             => 'This port is already in use.',
    'err.port.root'             => 'Ports below 1024 need administrator rights.',

    /* Access tab (public network vs. local only) */
    'sett.tab.access'           => 'Access',
    'access.title'              => 'Access to the web UI',
    'access.intro'              => 'Choose whether the web UI may be opened from the network or only from this machine. Recommended for insecure networks or when you use the page as a local app.',
    'access.public.label'       => 'Public',
    'access.public.desc'        => 'All interfaces. Every client in the network can open the page.',
    'access.local.label'       => 'Local only',
    'access.local.desc'        => 'Only localhost / 127.0.0.1 may open the page.',
    'access.restart.note'       => 'After a change the built-in PHP server restarts automatically (binding 127.0.0.1 or 0.0.0.0). Under Apache the PHP access guard enforces the setting.',
    'access.webapp.summary'     => 'Use as a web app in the application launcher',
    'access.webapp.local.summary' => 'On the local machine',
    'access.webapp.local.step1' => 'Open the page via localhost:%port% in the browser.',
    'access.webapp.local.step2' => 'Choose "Webapps" in the application launcher.',
    'access.webapp.local.step3' => 'Add the page as a web app.',
    'access.webapp.remote.summary' => 'On a remote client',
    'access.webapp.remote.step1' => 'Enter the following in your terminal on the remote client: ssh -L %port%:localhost:%port% user@your-servers-ip',
    'access.webapp.remote.step2' => 'Open the address in the browser: localhost:%port%',
        /* Login shown / bypassed (Access tab) */
    'login.mode.title'       => 'Login',
    'login.mode.shown'       => 'Show login',
    'login.mode.shown.desc'  => 'Default. Every visit asks for the login first.',
    'login.mode.bypass'      => 'Bypass login',
    'login.mode.bypass.desc' => 'No login: dashboard AND settings open directly.',
    'login.mode.note'        => 'Only for a trusted home network - ideally together with "Local only".',

'btn.save.access'           => 'Save access settings',
    'msg.access_saved'          => 'Access settings saved. The server restarts now.',
    'msg.access_unchanged'      => 'Nothing to change - this access mode is already active.',
    'btn.save.translation'      => 'Save translation settings',
    'msg.translation_saved'     => 'Translation settings saved.',

    /* Translation engine tab */
    'tr.auto.label'             => 'Automatic (recommended)',
    'tr.auto.desc'              => 'Use LibreTranslate if it is available, otherwise MyMemory, then Google Cloud Translate.',
    'tr.choose'                 => 'Choose a translation service:',
    'tr.mymemory.label'         => 'Only MyMemory',
    'tr.mymemory.desc'          => 'Always use the free MyMemory web service.',
    'tr.libretranslate.label'   => 'Only LibreTranslate',
    'tr.libretranslate.desc'    => 'Always use your own LibreTranslate server.',
    'tr.google.label'           => 'Only Google Cloud Translate',
    'tr.google.desc'            => 'Always use the Google Cloud Translate web service.',
    'tr.none.label'             => 'No Translation',
    'tr.none.desc'              => 'Only english. Resource friendly and very fast.',
    'tr.url.label'              => 'LibreTranslate address (URL)',
    'tr.status.none'            => 'no auto translation active',
    'tr.status.error'           => 'Error! No service available!',
    'tr.status.auto'            => 'Currently used: %service%',
    'tr.status.reachable'       => '%service% is reachable.',
    'tr.service.libre'          => 'LibreTranslate',
    'tr.service.mymemory'       => 'MyMemory',
    'tr.service.google'         => 'Google Cloud Translate',
    'tr.help.title'             => 'Which translation service is right for you?',
    'tr.help.operation'         => 'Operation',
    'tr.help.limit'             => 'Limit',
    'tr.help.privacy'           => 'Privacy',
    'tr.help.quality'           => 'Quality',
    'tr.help.languages'         => 'Languages',
    'tr.help.operation.mymemory'    => 'External web service (runs on the Internet)',
    'tr.help.operation.libre'       => 'Self-hosted (runs on your own server / device)',
    'tr.help.operation.google'      => 'External web service (run by Google)',
    'tr.help.limit.mymemory'        => 'Anonymously about 5000 characters per day, then the page falls back to English',
    'tr.help.limit.libre'           => 'No limits',
    'tr.help.limit.google'          => 'No strict limits (same free interface as the Google Translate widget)',
    'tr.help.privacy.mymemory'      => 'The small UI texts are sent to a public service',
    'tr.help.privacy.libre'         => 'Everything stays on your own machine',
    'tr.help.privacy.google'        => 'The small UI texts go to Google servers',
    'tr.help.quality.mymemory'      => 'Good, sometimes clumsy on longer sentences',
    'tr.help.quality.libre'         => 'Good (Argos Translate), depends on the language pair',
    'tr.help.quality.google'        => 'Very good, natural translations',
    'tr.help.languages.mymemory'    => 'Almost every language in the world',
    'tr.help.languages.libre'       => 'Only the language pairs you installed',
    'tr.help.languages.google'      => 'Almost every language in the world',
    'tr.help.none.note'          => 'No Translation: the interface always stays English. No external service is contacted.',
);

/* ------------------------------------------------------------------ */
/*  German strings (maintained by hand).                               */
/* ------------------------------------------------------------------ */

$I18N_DE = array(

    'brand.tagline'             => 'Mit Open Code (KI) für die Welt gebaut',

    'noscript.1'                => 'JavaScript scheint in deinem Browser deaktiviert zu sein.',
    'noscript.2'                => 'Du musst JavaScript aktivieren, um alle Funktionen dieser Website zu nutzen.',
    'header.back'               => 'Zurück',
    'header.settings.title'     => 'Einstellungen',
    'header.theme'              => 'Farbschema wechseln',

    'page.scheduler.title'      => 'Power Scheduler',
    'sched.subtitle'            => 'Neustarts und Herunterfahren für diesen Linux-Rechner planen.',
    'sched.security'            => 'Passwortgeschützt – den Standard-Login unter Einstellungen → Benutzer ändern. Nur in einem vertrauenswürdigen Heimnetz betreiben und niemals direkt ins Internet stellen.',
    'tab.reboot'                => 'Neustart',
    'tab.shutdown'              => 'Herunterfahren',
    'sched.add.reboot'          => 'Neustart planen',
    'sched.add.shutdown'        => 'Herunterfahren planen',
    'sched.add'                 => 'Zeitplan hinzufügen',
    'sched.type'                => 'Art',
    'sched.once'                => 'Einmalig',
    'sched.weekly'              => 'Regelmäßig',
    'sched.date'                => 'Datum',
    'sched.time'                => 'Uhrzeit',
    'sched.days'                => 'Wochentage',
    'day.1'                     => 'Mo',
    'day.2'                     => 'Di',
    'day.3'                     => 'Mi',
    'day.4'                     => 'Do',
    'day.5'                     => 'Fr',
    'day.6'                     => 'Sa',
    'day.7'                     => 'So',
    'sched.heading.reboot'      => 'Geplante Neustarts',
    'sched.heading.shutdown'    => 'Geplantes Herunterfahren',
    'sched.empty'               => 'Noch keine Zeitpläne.',
    'sched.next'                => 'Nächste Ausführung',
    'sched.disabled'            => 'Deaktiviert',
    'sched.enable'              => 'Aktivieren',
    'sched.disable'             => 'Deaktivieren',
    'sched.delete'              => 'Löschen',
    'sched.delete.confirm'      => 'Diesen Zeitplan wirklich löschen?',
    'sched.once_on'             => 'Einmalig am',
    'sched.every'               => 'Wöchentlich:',
    'sched.everyday'            => 'Jeden Tag',
    'sched.at'                  => 'um',
    'sched.today'               => 'Heute',
    'sched.tomorrow'            => 'Morgen',
    'sched.activity'            => 'Letzte Aktivitäten',
    'sched.activity.empty'      => 'Noch keine Aktivitäten.',
    'sched.hint'                => 'Ein einmaliger Zeitplan, der mehr als 10 Minuten zu spät ist, wird übersprungen.',
    'sched.status.running'      => 'Scheduler läuft',
    'sched.status.stopped'      => 'Scheduler läuft NICHT',
    'sched.status.root'         => 'Läuft als root',
    'sched.status.notroot'      => 'Läuft nicht als root',
    'sched.status.unknown'      => 'Berechtigungsstatus unbekannt',
    'sched.server_time'         => 'Serverzeit: %time% (%tz%)',
    'sched.warn.stopped'        => 'Der Hintergrund-Scheduler läuft nicht. Zeitpläne werden nicht ausgeführt. Starte das Tool mit start-server.sh (startet beides).',
    'sched.warn.notroot'        => 'Das Tool läuft nicht als root. Neustart und Herunterfahren schlagen wahrscheinlich fehl. Starte start-server.sh mit sudo.',
    'msg.added'                 => 'Zeitplan hinzugefügt.',
    'msg.deleted'               => 'Zeitplan gelöscht.',
    'msg.toggled'               => 'Zeitplan aktualisiert.',
    'err.csrf'                  => 'Sicherheitsprüfung fehlgeschlagen. Bitte erneut versuchen.',
    'err.action'                => 'Unbekannte Aktion.',
    'err.invalid.action'        => 'Ungültige Aktion.',
    'err.invalid.time'          => 'Bitte eine gültige Uhrzeit eingeben (HH:MM).',
    'err.invalid.date'          => 'Bitte ein gültiges Datum eingeben.',
    'err.invalid.past'          => 'Datum und Uhrzeit liegen in der Vergangenheit.',
    'err.invalid.days'          => 'Bitte mindestens einen Wochentag auswählen.',
    'err.notfound'              => 'Zeitplan nicht gefunden.',
    'status.ok'                 => 'OK',
    'status.error'              => 'Fehler',
    'status.missed'             => 'Verpasst',
    'status.dry'                => 'Testlauf',

    'header.logout'             => 'Abmelden',
    'action.reboot'             => 'Jetzt neu starten',
    'action.shutdown'           => 'Jetzt herunterfahren',
    'modal.reboot.title'        => 'Diesen Rechner neu starten?',
    'modal.reboot.text'         => 'Der Rechner startet sofort neu. Nicht gespeicherte Arbeit geht verloren.',
    'modal.shutdown.title'      => 'Diesen Rechner herunterfahren?',
    'modal.shutdown.text'       => 'Der Rechner fährt sofort herunter. Du kannst ihn nur vor Ort wieder einschalten.',
    'btn.yes'                   => 'Ja',
    'btn.cancel'                => 'Abbrechen',
    'power.sent.reboot'         => 'Neustart-Befehl gesendet.',
    'power.sent.shutdown'       => 'Herunterfahren-Befehl gesendet.',
    'power.dry'                 => '(Testlauf - es wurde kein Befehl ausgeführt.)',
    'power.failed'              => 'Der Befehl konnte nicht gesendet werden.',

    /* Großes „läuft“-Modal nach bestätigtem Neustart/Herunterfahren (Dashboard) */
    'power.run.reboot'          => 'Gerät wird neu gestartet',
    'power.run.shutdown'        => 'Herunterfahren wird ausgeführt',
    'power.run.reload'          => 'Seite wird in %time% automatisch neu geladen',

    /* Feld „Reboot-Dauer“ im Server-Tab */
    'server.reboot.duration'    => 'Reboot-Dauer',
    'server.reboot.desc'        => 'Wie lange das Dashboard nach einem bestätigten Neustart wartet, bis es zur Anmeldeseite neu lädt. Passe die Dauer an das Gerät an, das du nutzt (Minuten + Sekunden).',
    'server.reboot.minutes'     => 'Minuten',
    'server.reboot.seconds'     => 'Sekunden',
    'server.reboot.note'        => 'Mindestens 30 Sekunden, höchstens 600 Minuten. Standard: 5 Minuten.',
    'err.reboot.duration'       => 'Bitte eine Reboot-Dauer von mindestens 30 Sekunden eingeben (maximal 600 Minuten).',

    'login.title'               => 'Power Scheduler',
    'login.subtitle'            => 'Anmelden, um Neustarts und Herunterfahren zu verwalten.',
    'login.username'            => 'Benutzername',
    'login.password'            => 'Passwort',
    'login.submit'              => 'Anmelden',
    'login.failed'              => 'Benutzername oder Passwort ist falsch.',

    'page.settings.title'       => 'Einstellungen',
    'sett.tab.users'            => 'Benutzer',
    'sett.tab.server'           => 'Server',
    'sett.tab.translation'      => 'Übersetzungs-Engine',

    'user.add'                  => 'Benutzer hinzufügen',
    'user.delete'               => 'Benutzer löschen',
    'user.name'                 => 'Benutzername',
    'user.password'             => 'Passwort',
    'user.password.keep'        => 'Leer lassen, um das aktuelle Passwort zu behalten',
    'user.settings'             => 'Darf die Einstellungen öffnen',
    'user.hint'                 => 'Der letzte verbleibende Benutzer behält immer den Einstellungszugriff. Passwörter stehen in settings/php-auth-config.php.',
    'btn.save.users'            => 'Benutzer speichern',
    'msg.users_saved'           => 'Benutzer gespeichert.',
    'err.user.empty'            => 'Bitte einen Benutzernamen eingeben.',
    'err.user.duplicate'        => 'Benutzernamen müssen eindeutig sein.',
    'err.user.password'         => 'Bitte ein Passwort für den neuen Benutzer eingeben.',
    'err.user.settings'         => 'Mindestens ein Benutzer muss die Einstellungen öffnen dürfen.',

    'server.port'               => 'Netzwerk-Port',
    'server.port.desc'          => 'Port des eingebauten Webservers. Standard: 8085.',
    'server.port.restart'       => 'Beim Speichern startet der Server automatisch neu und öffnet die Seite auf dem neuen Port.',
    'server.port.admin'         => 'Ports unter 1024 brauchen Administratorrechte',
    'server.root.yes'           => 'ja, dieser Server läuft mit Administratorrechten.',
    'server.root.no'            => 'nein, bitte einen Port ab 1024 verwenden.',
    'server.root.unknown'       => 'unbekannt.',
    'server.open_new'           => 'Seite auf dem neuen Port öffnen',
    'btn.save.server'           => 'Servereinstellungen speichern',
    'msg.server_saved'          => 'Servereinstellungen gespeichert. Der Server startet jetzt neu.',
    'msg.server_unchanged'      => 'Der Port ist unverändert.',
    'err.port.range'            => 'Bitte einen Port zwischen 1 und 65535 eingeben.',
    'err.port.used'             => 'Dieser Port wird bereits verwendet.',
    'err.port.root'             => 'Ports unter 1024 brauchen Administratorrechte.',

    /* Zugriffs-Tab (öffentliches Netz vs. nur lokal) */
    'sett.tab.access'           => 'Zugriff',
    'access.title'              => 'Zugriff auf das Web-UI',
    'access.intro'              => 'Wähle, ob das Web-UI aus dem Netzwerk oder nur von diesem Rechner aus geöffnet werden darf. Empfohlen für unsichere Netze oder wenn du die Seite als lokale App nutzt.',
    'access.public.label'       => 'Öffentlich',
    'access.public.desc'        => 'Alle Interfaces. Jeder Client im Netzwerk kann die Seite öffnen.',
    'access.local.label'       => 'Nur lokal',
    'access.local.desc'        => 'Nur localhost / 127.0.0.1 darf die Seite öffnen.',
    'access.restart.note'       => 'Nach einer Änderung startet der eingebaute PHP-Server automatisch neu (Bindung 127.0.0.1 bzw. 0.0.0.0). Unter Apache setzt der PHP-Zugriffsschutz die Einstellung durch.',
    'access.webapp.summary'     => 'Als Web-App im Appstarter nutzen',
    'access.webapp.local.summary' => 'Auf dem lokalen Rechner',
    'access.webapp.local.step1' => 'Seite via localhost:%port% im Browser öffnen.',
    'access.webapp.local.step2' => 'Im Appstarter „Webapps“ wählen.',
    'access.webapp.local.step3' => 'Seite als Webapp hinzufügen.',
    'access.webapp.remote.summary' => 'Auf entferntem Client',
    'access.webapp.remote.step1' => 'Gebe folgendes in dein Terminal im entfernten Client ein: ssh -L %port%:localhost:%port% user@your-servers-ip',
    'access.webapp.remote.step2' => 'Adresse im Browser öffnen: localhost:%port%',
        /* Login anzeigen / umgehen (Zugriffs-Tab) */
    'login.mode.title'       => 'Anmeldung',
    'login.mode.shown'       => 'Anmeldung anzeigen',
    'login.mode.shown.desc'  => 'Standard. Jeder Besuch fragt zuerst nach der Anmeldung.',
    'login.mode.bypass'      => 'Anmeldung umgehen',
    'login.mode.bypass.desc' => 'Keine Anmeldung: Dashboard UND Einstellungen öffnen direkt.',
    'login.mode.note'        => 'Nur für ein vertrautes Heimnetz – idealerweise zusammen mit „Nur lokal“.',

'btn.save.access'           => 'Zugriffseinstellungen speichern',
    'msg.access_saved'          => 'Zugriffseinstellungen gespeichert. Der Server startet jetzt neu.',
    'msg.access_unchanged'      => 'Nichts zu ändern – dieser Zugriffsmodus ist bereits aktiv.',
    'btn.save.translation'      => 'Übersetzungseinstellungen speichern',
    'msg.translation_saved'     => 'Übersetzungseinstellungen gespeichert.',

    'tr.auto.label'             => 'Automatisch (empfohlen)',
    'tr.auto.desc'              => 'LibreTranslate nutzen, falls verfügbar, sonst MyMemory, dann Google Cloud Translate.',
    'tr.choose'                 => 'Übersetzungsdienst wählen:',
    'tr.mymemory.label'         => 'Nur MyMemory',
    'tr.mymemory.desc'          => 'Immer den kostenlosen MyMemory-Webdienst nutzen.',
    'tr.libretranslate.label'   => 'Nur LibreTranslate',
    'tr.libretranslate.desc'    => 'Immer den eigenen LibreTranslate-Server nutzen.',
    'tr.google.label'           => 'Nur Google Cloud Translate',
    'tr.google.desc'            => 'Immer den Google-Cloud-Translate-Webdienst nutzen.',
    'tr.none.label'             => 'Keine Übersetzung',
    'tr.none.desc'              => 'Nur Englisch. Ressourcenschonend und sehr schnell.',
    'tr.url.label'              => 'LibreTranslate-Adresse (URL)',
    'tr.status.none'            => 'keine automatische Übersetzung aktiv',
    'tr.status.error'           => 'Fehler! Kein Dienst verfügbar!',
    'tr.status.auto'            => 'Aktuell genutzt: %service%',
    'tr.status.reachable'       => '%service% ist erreichbar.',
    'tr.service.libre'          => 'LibreTranslate',
    'tr.service.mymemory'       => 'MyMemory',
    'tr.service.google'         => 'Google Cloud Translate',
    'tr.help.title'             => 'Welcher Übersetzungsdienst passt zu dir?',
    'tr.help.operation'         => 'Betrieb',
    'tr.help.limit'             => 'Limit',
    'tr.help.privacy'           => 'Datenschutz',
    'tr.help.quality'           => 'Qualität',
    'tr.help.languages'         => 'Anzahl Sprachen',
    'tr.help.operation.mymemory'   => 'Externer Webdienst (läuft im Internet)',
    'tr.help.operation.libre'      => 'Selbst betrieben (läuft auf deinem eigenen Server / Gerät)',
    'tr.help.operation.google'     => 'Externer Webdienst (läuft bei Google)',
    'tr.help.limit.mymemory'       => 'Anonym ca. 5000 Zeichen pro Tag, danach fällt die Seite auf Englisch zurück',
    'tr.help.limit.libre'          => 'Keine Limits',
    'tr.help.limit.google'         => 'Keine strengen Limits (gleiche freie Schnittstelle wie das Google-Translate-Widget)',
    'tr.help.privacy.mymemory'     => 'Die kleinen UI-Texte werden an einen öffentlichen Dienst gesendet',
    'tr.help.privacy.libre'        => 'Alles bleibt auf deiner eigenen Maschine',
    'tr.help.privacy.google'       => 'Die kleinen UI-Texte gehen an Google-Server',
    'tr.help.quality.mymemory'     => 'Gut, bei längeren Sätzen manchmal holprig',
    'tr.help.quality.libre'        => 'Gut (Argos Translate), abhängig vom Sprachpaar',
    'tr.help.quality.google'       => 'Sehr gut, natürliche Übersetzungen',
    'tr.help.languages.mymemory'   => 'Fast jede Sprache der Welt',
    'tr.help.languages.libre'      => 'Nur die Sprachpaare, die du installiert hast',
    'tr.help.languages.google'     => 'Fast jede Sprache der Welt',
    'tr.help.none.note'          => 'Keine Übersetzung: Die Oberfläche bleibt englisch. Es wird kein externer Dienst kontaktiert.',
);

/* ------------------------------------------------------------------ */
/*  Language detection (from the browser's "Accept-Language" header).  */
/* ------------------------------------------------------------------ */

function i18n_lang() {
    $header = isset($_SERVER['HTTP_ACCEPT_LANGUAGE']) ? $_SERVER['HTTP_ACCEPT_LANGUAGE'] : '';
    if ($header === '') { return 'en'; }

    $best   = 'en';
    $bestQ  = 0.0;

    foreach (explode(',', $header) as $part) {
        $part = trim($part);
        if ($part === '') { continue; }

        $bits = explode(';', $part);
        $tag  = strtolower(trim($bits[0]));
        $q    = 1.0;

        if (isset($bits[1])) {
            $qbit = trim($bits[1]);
            if (stripos($qbit, 'q=') === 0) {
                $q = floatval(substr($qbit, 2));
            }
        }
        if ($tag === '*') { continue; }

        /* Reduce "de-DE", "pt-BR", ... to the main language ("de", "pt"). */
        $lang = (strlen($tag) >= 2) ? substr($tag, 0, 2) : $tag;

        if ($q > $bestQ) { $bestQ = $q; $best = $lang; }
    }

    return ($best !== '') ? $best : 'en';
}

/* ------------------------------------------------------------------ */
/*  Translation engine selection (from the settings page).             */
/* ------------------------------------------------------------------ */

/* $reload = true re-reads the config file and refreshes the cache. The
   settings page calls this right after it saved a new engine, so the page
   shows the freshly saved value immediately (not a cached old one). */
function i18n_translation_config($reload = false) {
    static $cfg = null;
    if ($cfg !== null && !$reload) { return $cfg; }

    $engine = 'auto';
    $url    = '';
    $file   = __DIR__ . '/../../settings/translation-config.php';

    if (file_exists($file)) {
        include $file;

        if (isset($TRANSLATION_ENGINE) && in_array($TRANSLATION_ENGINE, array('auto', 'none', 'mymemory', 'libretranslate', 'google'), true)) {
            $engine = $TRANSLATION_ENGINE;
        }
        if (isset($LIBRETRANSLATE_URL)) {
            $url = trim((string)$LIBRETRANSLATE_URL);
        }
    }

    $cfg = array('engine' => $engine, 'url' => $url);
    return $cfg;
}

/* Returns a usable URL with a scheme ("http://" is added if missing). */
function i18n_full_url($url) {
    $url = trim((string)$url);
    if ($url === '') { return ''; }
    if (stripos($url, '://') === false) { $url = 'http://' . $url; }
    return rtrim($url, '/');
}

/* The current host is pre-filled as the default LibreTranslate address */
/* (the common setup: LibreTranslate and this page run on the same box). */
function i18n_default_lt_url() {
    $host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';
    /* Strip a possible port like ":8080" from the host. */
    $host = preg_replace('/:\d+$/', '', $host);
    return 'http://' . $host . ':5000';
}

/* Is LibreTranslate reachable? The check result is cached in the session */
/* for a few minutes so it is not run on every single page view. */
function i18n_lt_available() {
    if (session_status() === PHP_SESSION_NONE) { session_start(); }

    $now   = time();
    $c     = isset($_SESSION['i18n_lt_ok']) ? $_SESSION['i18n_lt_ok'] : null;
    /* "OK" stays cached 30 minutes (the check is slow when the service
       throttles); a FAILURE is re-checked after only 2 minutes, so a
       temporary spike is not reported as an ongoing outage for long
       (the "no service available" message). */
    $ttl   = ($c && !empty($c['ok'])) ? 1800 : 120;
    if ($c && ($now - $c['t']) < $ttl) {
        return !empty($c['ok']);
    }

    $cfg = i18n_translation_config();
    $url = i18n_full_url($cfg['url']);
    if ($url === '') { $url = 'http://localhost:5000'; }

    /* LibreTranslate answers on "/languages" with a JSON list. */
    $res  = i18n_http_get($url . '/languages');
    $ok   = false;
    if ($res['ok']) {
        $j = json_decode($res['body'], true);
        $ok = is_array($j);
    }

    $_SESSION['i18n_lt_ok'] = array('t' => $now, 'ok' => $ok);
    return $ok;
}

/* Is MyMemory reachable? Same caching trick: a tiny real query also proves
   that the service really answers. Result is cached in the session. */
function i18n_mymemory_available() {
    if (session_status() === PHP_SESSION_NONE) { session_start(); }

    $now   = time();
    $c     = isset($_SESSION['i18n_mm_ok']) ? $_SESSION['i18n_mm_ok'] : null;
    $ttl   = ($c && !empty($c['ok'])) ? 1800 : 120;
    if ($c && ($now - $c['t']) < $ttl) {
        return !empty($c['ok']);
    }

    $url = 'https://api.mymemory.translated.net/get?q=Hello&langpair=en|de';
    $res = i18n_http_get($url);
    $ok  = false;
    if ($res['ok']) {
        $j  = json_decode($res['body'], true);
        $ok = isset($j['responseData']['translatedText']);
    }

    $_SESSION['i18n_mm_ok'] = array('t' => $now, 'ok' => $ok);
    return $ok;
}

/* Is Google Cloud Translate reachable? Cache in the session like the
   other two checks. A tiny query also proves the endpoint really works. */
function i18n_google_available() {
    if (session_status() === PHP_SESSION_NONE) { session_start(); }

    $now   = time();
    $c     = isset($_SESSION['i18n_gg_ok']) ? $_SESSION['i18n_gg_ok'] : null;
    $ttl   = ($c && !empty($c['ok'])) ? 1800 : 120;
    if ($c && ($now - $c['t']) < $ttl) {
        return !empty($c['ok']);
    }

    $url = 'https://translate.googleapis.com/translate_a/single?client=gtx&sl=en&tl=de&dt=t&q=Hello';
    $res = i18n_http_get($url);
    $ok  = false;
    if ($res['ok']) {
        $j  = json_decode($res['body'], true);
        $ok = is_array($j) && isset($j[0][0][0]);
    }

    $_SESSION['i18n_gg_ok'] = array('t' => $now, 'ok' => $ok);
    return $ok;
}

/* Is a single engine reachable? Central helper used by the status bar. */
function i18n_service_reachable($svc) {
    if ($svc === 'libretranslate') { return i18n_lt_available(); }
    if ($svc === 'mymemory')       { return i18n_mymemory_available(); }
    if ($svc === 'google')         { return i18n_google_available(); }
    return false;
}

/* Status for the translation-tab status bar:
     mode    – the configured engine (auto / libretranslate / mymemory /
               google / none)
     service – which service is currently in use (null on error / none)
     error   – true when no service is available and the page falls back
               to English                                           */
function i18n_service_status() {
    $cfg   = i18n_translation_config();
    $mode  = $cfg['engine'];

    /* "No Translation": nothing is active. */
    if ($mode === 'none') {
        return array('mode' => 'none', 'service' => null, 'error' => false);
    }

    /* "Automatic": show the first reachable service of the fallback chain. */
    if ($mode === 'auto') {
        foreach (array('libretranslate', 'mymemory', 'google') as $svc) {
            if (i18n_service_reachable($svc)) {
                return array('mode' => 'auto', 'service' => $svc, 'error' => false);
            }
        }
        return array('mode' => 'auto', 'service' => null, 'error' => true);
    }

    /* Fixed mode: show whether exactly THIS service is reachable. */
    $ok = i18n_service_reachable($mode);
    return array('mode' => $mode, 'service' => $ok ? $mode : null, 'error' => !$ok);
}

/* Decides which engine to use for the automatic translations. */
function i18n_detect_engine() {
    $cfg = i18n_translation_config();

    if ($cfg['engine'] === 'none')          { return 'none'; }
    if ($cfg['engine'] === 'mymemory')      { return 'mymemory'; }
    if ($cfg['engine'] === 'libretranslate'){ return 'libretranslate'; }
    if ($cfg['engine'] === 'google')        { return 'google'; }

    /* "auto" (default): LibreTranslate if reachable, otherwise MyMemory.
       If none of the engines can be reached, the pages automatically fall
       back to "none" (English only – see i18n_translate_one + i18n_strings). */
    return i18n_lt_available() ? 'libretranslate' : 'mymemory';
}

/* ------------------------------------------------------------------ */
/*  Small HTTP helpers (try cURL, fall back to file_get_contents).     */
/* ------------------------------------------------------------------ */

function i18n_http_get($url) {
    /* A browser-like user agent: some services answer politely only to
       a recognisable client (Google returns HTTP 429 to curl without
       one, even from browsers it stays stricter). */
    $ua = 'Mozilla/5.0 (X11; Linux x86_64) Gecko/20100101 Firefox/128.0';
    /* 20 sec per request. MyMemory is fast when it wants to be, but it
       also throttles and then needs 15 sec and more – a shorter limit
       cuts the answer off and wrongly reports "no service available".
       A dead service fails fast via the 3 sec connect timeout, and
       failures are re-checked after just 2 minutes (see the
       *_available functions). */
    $to = 20;

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => $to,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_USERAGENT      => $ua,
        ));
        $body    = curl_exec($ch);
        $status  = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err     = curl_error($ch);
        curl_close($ch);
        return array('ok' => ($err === '' && $status >= 200 && $status < 300), 'body' => $body === false ? '' : $body);
    }

    $ctx = stream_context_create(array('http' => array(
        'method'        => 'GET',
        'header'        => 'User-Agent: ' . $ua . "\r\n",
        'timeout'       => $to,
        'ignore_errors' => true,
    )));
    $body = @file_get_contents($url, false, $ctx);
    return array('ok'  => ($body !== false),
                 'body'=> ($body === false ? '' : $body));
}

function i18n_http_post_json($url, $payload) {
    $data = json_encode($payload);
    $ua   = 'Mozilla/5.0 (X11; Linux x86_64) Gecko/20100101 Firefox/128.0';

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 8,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_USERAGENT      => $ua,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $data,
            CURLOPT_HTTPHEADER     => array(
                'Content-Type: application/json',
                'Content-Length: ' . strlen($data),
            ),
        ));
        $body   = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err    = curl_error($ch);
        curl_close($ch);
        return array('ok' => ($err === '' && $status >= 200 && $status < 300), 'body' => $body === false ? '' : $body);
    }

    $ctx = stream_context_create(array('http' => array(
        'method'        => 'POST',
        'header'        => "Content-Type: application/json\r\nUser-Agent: " . $ua . "\r\nContent-Length: " . strlen($data) . "\r\n",
        'content'       => $data,
        'timeout'       => 8,
        'ignore_errors' => true,
    )));
    $body = @file_get_contents($url, false, $ctx);
    return array('ok'  => ($body !== false),
                 'body'=> ($body === false ? '' : $body));
}

/* ------------------------------------------------------------------ */
/*  The two translation engines.                                       */
/*  (Always from English "en" into the target language.)               */
/* ------------------------------------------------------------------ */

function i18n_translate_libretranslate($text, $target, $ltUrl) {
    $res = i18n_http_post_json($ltUrl . '/translate', array(
        'q'      => $text,
        'source' => 'en',
        'target' => $target,
        'format' => 'text',
    ));
    if (!$res['ok']) { return null; }

    $j = json_decode($res['body'], true);
    if (isset($j['translatedText']) && $j['translatedText'] !== '') {
        return (string)$j['translatedText'];
    }
    return null;
}

function i18n_translate_mymemory($text, $target) {
    $url  = 'https://api.mymemory.translated.net/get'
          . '?q='  . rawurlencode($text)
          . '&langpair=en|' . rawurlencode($target);
    $res = i18n_http_get($url);
    if (!$res['ok']) { return null; }

    $j = json_decode($res['body'], true);
    /* MyMemory says "no result / limit reached": responseData is missing. */
    if (isset($j['responseData']['translatedText'])) {
        $t = trim((string)$j['responseData']['translatedText']);
        if ($t !== '') { return $t; }
    }
    return null;
}

/* Google Cloud Translate as the LAST fallback. It uses the same free
   interface as the Google Translate widget (no account, no API key). */
function i18n_translate_google($text, $target) {
    $url  = 'https://translate.googleapis.com/translate_a/single'
          . '?client=gtx&sl=en&tl=' . rawurlencode($target)
          . '&dt=t&q=' . rawurlencode($text);
    $res = i18n_http_get($url);
    if (!$res['ok']) { return null; }

    $j = json_decode($res['body'], true);
    /* The answer is nested: [[ ["translated", "original", ...], ... ], ... ]. */
    if (isset($j[0][0][0])) {
        $t = trim((string)$j[0][0][0]);
        if ($t !== '') { return $t; }
    }
    return null;
}

/* One text through the currently selected engine. */
/* Fallback chain so a translation almost always gets through:
   LibreTranslate -> MyMemory -> Google Cloud Translate.
   (MyMemory not available -> Google; see scripts/autotranslate/i18n.php.) */
function i18n_translate_one($text, $target) {
    $engine = i18n_detect_engine();
    $cfg    = i18n_translation_config();

    /* "No Translation": nothing to translate – the caller uses the English
       table directly (see i18n_strings). This is also the automatic fallback
       when every engine above failed. */
    if ($engine === 'none') { return null; }

    if ($engine === 'libretranslate') {
        $ltUrl = i18n_full_url($cfg['url']);
        if ($ltUrl === '') { $ltUrl = 'http://localhost:5000'; }
        $one = i18n_translate_libretranslate($text, $target, $ltUrl);
        if ($one !== null) { return $one; }
    }

    if ($engine !== 'google') {
        $one = i18n_translate_mymemory($text, $target);
        if ($one !== null) { return $one; }
    }

    return i18n_translate_google($text, $target);
}

/* ------------------------------------------------------------------ */
/*  Caching: one PHP file per language in "i18n-cache/".               */
/* ------------------------------------------------------------------ */

function i18n_cache_path($lang) {
    return __DIR__ . '/i18n-cache/' . preg_replace('/[^a-z0-9]/', '', $lang) . '.php';
}

function i18n_cache_write($lang, $strings) {
    $dir  = __DIR__ . '/i18n-cache';
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    $php  = "<?php\n/* Made with Open Code (AI) for the world - translation cache ($lang). */\nreturn " . var_export($strings, true) . ";\n";
    return @file_put_contents(i18n_cache_path($lang), $php, LOCK_EX) !== false;
}

/* ------------------------------------------------------------------ */
/*  The main lookup: return the translated table for the current page. */
/* ------------------------------------------------------------------ */

function i18n_strings() {
    static $cache = null;
    if ($cache !== null) { return $cache; }

    global $I18N_EN, $I18N_DE;

    $lang = i18n_lang();

    if ($lang === 'en') { return $cache = $I18N_EN; }
    if ($lang === 'de') { return $cache = $I18N_DE; }

    /* "No Translation" selected -> English only (fast, no external service).
       The same happens automatically in "auto" mode once every engine fails
       (the 3-failure rule below returns the English table = "none"). */
    if (i18n_detect_engine() === 'none') { return $cache = $I18N_EN; }

    /* 1st choice: a cached translation (if it already exists). */
    $path = i18n_cache_path($lang);
    if (file_exists($path)) {
        $loc = include $path;
        if (is_array($loc)) { return $cache = $loc; }
    }

    /* 2nd choice: translate all strings now (once per language). */
    $translated = array();
    $failures   = 0;

    foreach ($I18N_EN as $key => $enText) {
        $one = i18n_translate_one($enText, $lang);
        if ($one === null) {
            /* Give up early after a few failures -> English fallback. */
            $failures++;
            if ($failures >= 3) { return $cache = $I18N_EN; }
            $translated[$key] = $enText;
            continue;
        }
        $translated[$key] = $one;
    }

    i18n_cache_write($lang, $translated);
    return $cache = $translated;
}

/* The short translation helper used everywhere in the pages.          */
function t($key, $args = array()) {
    global $I18N_EN;
    $s = i18n_strings();

    $value = isset($s[$key]) ? $s[$key]
           : (isset($I18N_EN[$key]) ? $I18N_EN[$key] : $key);

    if (!empty($args)) {
        $value = strtr($value, $args);
    }
    return $value;
}

/* Returns the current language for the <html lang="..."> attribute.    */
function i18n_html_lang() {
    return i18n_lang();
}
