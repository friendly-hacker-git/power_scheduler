Made with Open Code (AI) for the world

# Building the system packages

This folder builds the three package formats from the files in this project.
The output is written to `../packages/`.

## Build tools

- `dpkg-deb` (Debian package)
- `rpmbuild` (Fedora package)
- `bsdtar` from libarchive (Arch package)
- `zstd`, `gzip`, `tar`, `php` and `sha256sum`

Debian / Ubuntu:

```bash
sudo apt install dpkg-dev rpm libarchive-tools zstd php-cli
```

Fedora:

```bash
sudo dnf install dpkg rpm-build libarchive zstd php-cli
```

Arch Linux:

```bash
sudo pacman -S dpkg rpm-tools libarchive zstd php
```

## Build

```bash
./packaging/build.sh
```

The script creates a temporary staging tree and removes it afterwards. It does
not need root rights and does not install anything on the build machine.

Optional tool overrides:

```bash
BSDTAR=/path/to/bsdtar RPMBUILD=/path/to/rpmbuild ./packaging/build.sh
```

## Output

```text
packages/
├── Power Scheduler Debian.deb
├── Power Scheduler Ubuntu.deb
├── Power Scheduler Fedora.rpm
├── Power Scheduler Arch.pkg.tar.zst
├── README.md
├── LICENSE
└── SHA256SUMS
```

The packages are unsigned. Sign them with your own repository key before
publishing them through a package repository.

## Package layout

| Path | Purpose |
| ---- | ------- |
| `/opt/power-scheduler` | application and web files |
| `/usr/lib/systemd/system/power-scheduler.service` | root service |
| `/etc/power-scheduler` | login, server and translation configuration |
| `/var/lib/power-scheduler` | schedules, activity log and heartbeat |
| `/usr/share/power-scheduler` | package helper and default configuration |
| `/usr/share/doc/power-scheduler` | README and copyright |
| `/usr/share/licenses/power-scheduler` | CC0 license |

The application uses symlinks so that its settings page can keep writing the
same relative paths:

- `/opt/power-scheduler/data` → `/var/lib/power-scheduler`
- `/opt/power-scheduler/Power Scheduler/settings/php-auth-config.php` → `/etc/power-scheduler/php-auth-config.php`
- `/opt/power-scheduler/Power Scheduler/settings/server-config.php` → `/etc/power-scheduler/server-config.php`
- `/opt/power-scheduler/Power Scheduler/settings/translation-config.php` → `/etc/power-scheduler/translation-config.php`

Configuration and data are intentionally not package-owned files. They are
created from the defaults on first installation, so a package upgrade never
overwrites users, passwords, ports or schedules.

## Version

The version is defined in `build.sh` (`VERSION` and `RELEASE`). Update both
values together and rebuild all four packages.

## The "Made with Open Code (AI)" standard

This project belongs to a family of projects that are all released **for the
world**: made with **Open Code (AI)** and **@FriendlyHacker** as co-author (a
synonym). Every project in this family follows the same self-imposed standard.
That is why they are modular and can be combined with each other at any time.
