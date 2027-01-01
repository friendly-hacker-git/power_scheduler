# Power Scheduler

Made with Open Code (AI) for the world
Scheduled power control from one project: the **Linux** systemd boot
scheduler (power-scheduler.service, finished) and the **Windows**
shutdown scheduler (early alpha).

## Status overview
| Subproject | Status | Version |
| --- | --- | --- |
| Power Scheduler Linux | Finished | 1.0.0 |
| Shutdown Scheduler Windows | Early Alpha | 1.0.1 |

---

<!-- merged subproject readme: Power Scheduler Linux -->

# Power Scheduler for Linux

Made with Open Code (AI) for the world

> **Status: Finished** - version 1.0.0. The system edition runs as a
> systemd boot service and passed its live smoke tests (HTTP 200/302);
> only long-term field reports are still pending.


*This Program has* **NO COPYRIGHT** *protection and is* **FREE TO USE** *for*
*everyone!*
*Feel free to use it however you want!*

*But think of: Supporting* **this original** *and committing code to it for*
*making it better will make* **EVERYBODY** *profit.*
*To copy and improve this program just for yourself is fine too but egoistic.*





This is a small web tool for Linux Servers (like your own Linux home server) that schedules reboots and
shutdowns – one-time or recurring.

Did you ever want to run your server only on demand via Wake on LAN?
Did you ever miss the power scheduler function that most NAS from e.g. Synology or any other brand is shipped
with on your own server?
Did you ever experience problems with your servers remote hosting functionality but were too far away to easily
go over to your server and simply reboot it?
Did you ever have a very small test server that needed to be rebooted over and over again over time but didn't want
to do all of it by hand every single time?
Did you ever wanted to do some energy saving power management for your server so it only runs when ever you need
and is only running when you wake it up and only for a specific amount of time?

Then this tool is for you!
This tool brings you the power management you know from most NAS right to your server! Well, at least the
functionality for automatic reboots and shutdowns or one time reboots and one time shutdowns.


You can also use this tool as a local only web-app on your own PC!


This edition installs as a systemd
service with permanent root rights and starts automatically at boot.

The interface is **password protected** and has two schedule tabs:

- **Reboot** – schedule restarts
- **Shutdown** – schedule power-offs

The header also has **Reboot now** and **Shut down now** quick buttons, each
with a confirmation dialog.

Each tab accepts:

- **One-time** schedules (date + time)
- **Recurring** schedules (time + days of the week)

A tiny background process checks the schedule every 20 seconds and runs the
action through the system's normal `shutdown` / `reboot` command.

## Supported packages

Prebuilt packages are included in the `packages/` folder:

| System      | Package file |
| ----------- | ------------ |
| Debian      | `Power_Scheduler_Debian.deb` |
| Ubuntu      | `Power_Scheduler_Ubuntu.deb` |
| Fedora      | `Power_Scheduler_Fedora.rpm` |
| Arch Linux  | `Power_Scheduler_Arch.pkg.tar.zst` |

The Debian and Ubuntu files use the same package format. They are labelled
separately so the download is clear; install only one of them.

## Installation

1. Download or copy the package for your distribution.
2. Install it with the package manager:

   Debian:

   ```bash
   sudo apt install "./Power_Scheduler_Debian.deb"
   ```

   Ubuntu:

   ```bash
   sudo apt install "./Power_Scheduler_Ubuntu.deb"
   ```

   Fedora:

   ```bash
   sudo dnf install "./Power_Scheduler_Fedora.rpm"
   ```

   Arch Linux:

   ```bash
   sudo pacman -U "Power_Scheduler_Arch.pkg.tar.zst"
   ```

3. The package:

   - installs the application to `/opt/power-scheduler`,
   - creates `/etc/power-scheduler` with the login, server and translation
     configuration,
   - creates the private data folder `/var/lib/power-scheduler`,
   - uses the standard login `admin` / `admin`,
   - installs and enables `power-scheduler.service`,
   - starts the service immediately.

4. Open the shown address:

   ```text
   http://<server-ip>:8085/
   ```

5. Log in with `admin` / `admin` (standard login, workspace standard since
   2026-11-10 - no random passwords, so the login always works after a GUI
   install too).

6. **Change the password immediately** in **Settings → Users**.

The packages depend on PHP CLI, the PHP curl extension, CA certificates and
systemd. The package manager installs them from the configured repositories.

## Default port

The default port is **8085** (not 8080, which is commonly used by other
services). It can be changed later in **Settings → Server**. A port below 1024
is possible because the service runs as root.

If another program already uses port 8085, the service cannot start. The
package prints a warning; check it with:

```bash
journalctl -u power-scheduler
```

## Root service (on purpose)

`power-scheduler.service` runs as `root` and is enabled at boot. This is
required because:

- `reboot` and `shutdown` need root rights,
- the configured port may be below 1024.

The packages install all files root-owned and keep the login and server config
files at mode `0600`. The data folder is mode `0700`.

This is a privileged administration tool. Run it only on a trusted home
network, never expose it directly to the internet, and change the initial
password immediately.

## Service commands

```bash
systemctl status power-scheduler
systemctl restart power-scheduler
systemctl stop power-scheduler
systemctl start power-scheduler
journalctl -u power-scheduler -f
```

The service starts the PHP web server and the background scheduler together.
Changing the port in the settings page restarts only the web server child; the
scheduler keeps running.

## Updating

Install the newer package over the old one with the same command. Existing
configuration, users, password, port and schedule data are kept.

## Uninstalling

Debian / Ubuntu:

```bash
sudo apt remove power-scheduler
```

`sudo apt purge power-scheduler` additionally removes `/etc/power-scheduler`,
`/var/lib/power-scheduler` and the initial password file.

Fedora:

```bash
sudo dnf remove power-scheduler
```

Arch Linux:

```bash
sudo pacman -R power-scheduler
```

On Fedora and Arch the configuration and data folders are kept on purpose.
Remove them manually only if they are no longer needed:

```bash
sudo rm -rf /etc/power-scheduler /var/lib/power-scheduler
sudo rm -f /root/power-scheduler-initial-password.txt
```

## Firewall

If a firewall is active, allow TCP port 8085, for example with UFW
(`sudo ufw allow 8085/tcp`) or firewalld
(`sudo firewall-cmd --permanent --add-port=8085/tcp`). For Arch, use your own
firewall configuration.

## Features

- Login with users managed in the settings page
- Two clearly separated tabs for reboot and shutdown
- One-time and weekly schedules (Monday–Sunday, "every day" is one click)
- Reboot / shutdown quick buttons in the header, with confirmation
- Enable / disable every schedule without deleting it
- Short activity log per tab (last 12 entries)
- Live status bar: scheduler running? root permissions? server time?
- Change the network port in the settings page; the server restarts itself
- Correct local time: the system time zone of the Linux machine is used
- Automatic UI translation (English / German tables, other languages through
  the selected translation service) with a settings page
- Dark / light theme, saved in the browser
- Data stored as plain, readable JSON in `/var/lib/power-scheduler`
- No database, no external service for the scheduler itself
- systemd service with automatic start at boot

## Requirements

- Linux with a running systemd system
- PHP 7.4 or newer with the CLI (`php-cli`)
- PHP curl extension (for automatic translation)
- Root rights for the package installation (via `sudo`)

The packages declare PHP CLI, the PHP curl extension, CA certificates and
systemd as dependencies, so the package manager installs them.

## How it works

```text
/opt/power-scheduler/
├── start-server.sh          # supervisor: web server + scheduler
├── router.php               # blocks /data/ for the PHP built-in server
├── Power Scheduler/         # web application
│   └── settings/            # config symlinks to /etc/power-scheduler
├── systemdata/              # CSS and images
├── project_infos/           # docs and preview
└── data -> /var/lib/power-scheduler

/etc/power-scheduler/        # users, port, translation (mode 0600)
/var/lib/power-scheduler/    # schedules, log, heartbeat (mode 0700)
```

`power-scheduler.service` starts `start-server.sh` as root. The script starts:

- the PHP built-in web server on the configured port,
- `Power Scheduler/scripts/scheduler.php` (checks due schedules every 20 s),
- a supervisor loop that restarts the web server after a port change.

The web UI only reads and writes `/var/lib/power-scheduler/schedules.json`. The scheduler process
runs due actions; a closed browser cannot trigger a scheduled action. The two
header quick buttons call the protected `scripts/power-action.php` endpoint
after a confirmation dialog.

Important details:

- A one-time schedule is removed after it has run.
- A weekly schedule remembers its last run and does not run twice on the
  same day.
- A schedule that is more than **10 minutes late** (for example because the
  server was off) is treated as missed.
- A schedule runs at most once per due slot.
- If a scheduled command fails, the reason is written to the activity log.

The time zone is taken from `/etc/timezone` (or `/etc/localtime`). You can
override it in the service file if needed:

```ini
[Service]
Environment=POWER_SCHEDULER_TZ=Europe/Berlin
```

Run `systemctl daemon-reload` and `systemctl restart power-scheduler` after
editing the unit.

## Settings

Users with settings permission see a gear icon that opens the settings page.
It has three tabs:

- **Users** – add, rename and delete login accounts; choose who may open the
  settings page. The last remaining user always keeps settings access.
- **Server** – change the network port. Saving restarts the web server on the
  new port automatically.
- **Translation engine** – Automatic (LibreTranslate → MyMemory → Google
  Cloud Translate), a single service, or No Translation (English only).

Users and settings permissions are stored in
`/etc/power-scheduler/php-auth-config.php`.
The port is stored in `/etc/power-scheduler/server-config.php`.
The translation engine and LibreTranslate URL are stored in
`/etc/power-scheduler/translation-config.php`.

## Security

The web interface requires a login. The service can reboot or shut down the
machine, so:

- Change the generated password immediately in **Settings → Users**.
- Run it only in a trusted home network.
- Never expose it directly to the internet.
- Use a firewall or a reverse proxy with authentication for remote access.
- The service runs as root on purpose; treat `/opt/power-scheduler` as a
  privileged administration tool.
- Settings saves and the quick actions are CSRF-protected; the session cookie
  is `HttpOnly` with `SameSite=Lax`.

The schedule data is private on disk:

- `router.php` blocks `/data/` for the built-in PHP server.
- `/var/lib/power-scheduler/.htaccess` blocks it on Apache.
- `/var/lib/power-scheduler` is mode `0700` and root-owned.

## Project files

| File / folder                         | Purpose |
| ------------------------------------- | ------- |
| `packages/`                           | Prebuilt Debian, Ubuntu, Fedora and Arch packages |
| `packaging/`                          | Package build script, defaults and package metadata |
| `systemd/power-scheduler.service`     | Root service, enabled at boot |
| `index.html`                          | Redirect to `Power Scheduler/` |
| `start-server.sh`                     | Web server + scheduler supervisor |
| `router.php`                          | Router and `/data/` protection |
| `Power Scheduler/index.php`           | Main page |
| `Power Scheduler/scripts/`            | Login, auth, scheduler, power endpoint |
| `Power Scheduler/settings/`           | Settings page and config symlinks |
| `systemdata/`                         | CSS and images |
| `project_infos/`                      | README, LICENSE (CC0), preview |

## Notes and limits

- Linux and systemd only.
- No monthly schedules (weekly + one-time only).
- Users can log in and use the scheduler, or additionally manage settings.
- If the scheduler is not running, schedules are not executed – the page
  shows a clear warning.
- A one-time schedule that fails is not retried automatically.

## The "Made with Open Code (AI)" standard

This project belongs to a family of projects that are all released
**for the world**: made with **Open Code (AI)** and **@FriendlyHacker**
as co-author (a synonym). Every project in this family follows the same
self-imposed standard – identical layout, base styles, script and structure
rules. That is why they are **modular**: they can be combined with each other
at any time and without much effort, for example by copying single files,
styles or whole pages from one project into another.

## License

Released under **CC0 1.0 Universal** – no rights reserved, free to use.
See `LICENSE` in this folder.

---

<!-- merged subproject readme: Shutdown Scheduler Windows -->

# Shutdown Scheduler (Windows)

Made with Open Code (AI) for the world

> **Status: Early Alpha, Testing needed, Bug reports welcome, Commits appreciated**


*This Program has* **NO COPYRIGHT** *protection and is* **FREE TO USE** *for*
*everyone!*
*Feel free to use it however you want!*

*But think of: Supporting* **this original** *and committing code to it for*
*making it better will make* **EVERYBODY** *profit.*
*To copy and improve this program just for yourself is fine too but egoistic.*



This is a Windows port of the Power Scheduler for Linux.
It schedules reboots and shutdowns for a Windows machine, with quick actions, an
activity log and the "reboot duration" countdown - everything the Linux
version does, rebuilt as a native WinForms application.

## Languages

The whole UI is crafted in **45 languages**: every European language
(including British English) plus Russian, Hindi, Chinese, Japanese and
Korean. The language follows the Windows display language automatically;
a `language` entry in the config (e.g. `"language": "de-DE"`) overrides
it. English is always the fallback.

## Features

- **Schedules**: one-time (date + time) or recurring (weekdays + time),
  separate lists for reboots and shutdowns, enable/disable/delete,
  "next run" preview. A one-time schedule that is more than 10 minutes
  late is skipped (same rule as the Linux version).
- **Background scheduler**: a runspace thread checks the clock every
  20 seconds; the config is re-read on every pass, so GUI changes apply
  within seconds. Optional boot start via Task Scheduler (highest
  rights, no UAC prompt at logon).
- **Quick actions**: "Reboot now" / "Shut down now" with a confirmation
  dialog (shutdown.exe /r|/s /t 0).
- **Big "running" modal**: after a confirmed action a not-dismissable
  window with 50 % of the screen size appears - shutdown stays open
  until the machine goes down; reboot shows a countdown (the "reboot
  duration" setting, default 5:00, at least 30 s, minutes + seconds)
  and reloads the window clean at zero.
- **Activity log**: the last 50 entries (time, action, status, source).
- **Installer**: Start menu shortcut, optional desktop shortcut,
  firewall exceptions, uninstaller registered in "Apps & features".

## Files

| File | Purpose |
| --- | --- |
| `ShutdownScheduler.ps1` | Launcher (asks for administrator rights itself) |
| `windowsscheduler/lang/strings.ps1` | Language tables: 45 languages (all European + ru/hi/zh/ja/ko), English fallback |
| `windowsscheduler/Core.ps1` | Config, schedules, power actions, activity, scheduler thread, autostart |
| `windowsscheduler/Gui.ps1` | WinForms window (schedules / activity / settings + run modal) |
| `make-exe.ps1` | Builds `Shutdown Scheduler.exe` (ps2exe, admin flag, no console) |
| `install.ps1` | Installer (Start menu, optional desktop, firewall, uninstall entry) |
| `uninstall.ps1` | Uninstaller (keeps the data by default, `-RemoveData` deletes them) |

Data: `%ProgramData%\ShutdownScheduler` (schedules.json, activity.json,
state.json).

## Usage

```powershell
powershell -ExecutionPolicy Bypass -File .\ShutdownScheduler.ps1
# or after building the EXE: just double-click "Shutdown Scheduler.exe"

# Build the EXE (one-time: Install-Module ps2exe -Scope CurrentUser)
powershell -ExecutionPolicy Bypass -File .\make-exe.ps1

# Install with Start menu entry
powershell -ExecutionPolicy Bypass -File .\install.ps1 -DesktopShortcut
```

## The "Made with Open Code (AI)" standard

Projects by author Open Code (AI) with co-author @FriendlyHacker follow
this self-imposed standardized norm and are therefore easily combinable:
every file starts with the "Made with Open Code (AI) for the world"
branding line, the project ships a CC0 license, GUIs follow the
package standards (installer + uninstaller, firewall exception,
self-signed code signing certificate per project) and the layout stays
modular like in the sibling projects.

## License

CC0 1.0 Universal - see `LICENSE`. Author: Open Code (AI) with
@FriendlyHacker.

---
