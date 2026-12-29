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
It schedules reboots and shutdowns for a windows machine, with quick actions, an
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
